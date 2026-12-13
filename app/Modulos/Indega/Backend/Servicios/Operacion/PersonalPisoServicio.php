<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Models\User;
use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Illuminate\Support\Facades\DB;

/**
 * Alta, cambios y baja del personal de piso, reutilizando lo que ya hace OpForce:
 *  - la persona es un TERCERO (si la cédula no existe se crea);
 *  - al crear el tercero, TerceroObserver ya le crea su usuario de OpForce (usuario = cédula);
 *  - aquí solo se le agrega el rol «indega-piso» y se vincula (USER_ID).
 * Una persona solo puede estar en una bodega (regla de la app original: cédula única).
 */
class PersonalPisoServicio
{
    public function registrar(Bodega $b, array $d, ?Actor $actor = null): Personal
    {
        $actor ??= Actor::actual();
        $cedula = trim((string) $d['cedula']);
        $p = DB::transaction(function () use ($b, $d, $cedula) {
            $tercero = Tercero::withTrashed()->where('TERC_IDENTIFICACION', $cedula)->first();
            if ($tercero?->trashed()) {
                $tercero->restore();
            }
            if (! $tercero) {
                $tercero = Tercero::create(['TERC_IDENTIFICACION' => $cedula, 'TERC_NOMBRE' => mb_strtoupper(trim($d['nombre'])), 'TERC_ACTIVO' => true]);
            }
            $existente = Personal::where('TERC_ID', $tercero->TERC_ID)->first();
            if ($existente) {
                throw new \DomainException("Ya existe alguien del equipo con la cédula {$cedula} en la bodega «{$existente->bodega?->BODE_NOMBRE}» ({$existente->nombre}). Una persona no puede estar en dos bodegas.");
            }
            $usuario = $this->usuarioDePiso($tercero);

            return Personal::create([
                'BODE_ID' => $b->BODE_ID, 'TERC_ID' => $tercero->TERC_ID, 'USER_ID' => $usuario?->id,
                'PERS_ROL' => $d['rol'] ?? 'armador', 'PERS_COLOR' => $d['color'] ?? Personal::COLORES[array_rand(Personal::COLORES)],
                'PERS_COSTOHORA' => $d['costoHora'] ?? null, 'PERS_FAMILIASSUPERVISA' => $d['familiasSupervisa'] ?? null, 'PERS_ACTIVO' => true,
            ]);
        });
        BitacoraServicio::registrar($b->BODE_ID, 'armador_created', "{$p->nombre} se agregó al equipo", ['persona' => $p->PERS_ID, 'personaNombre' => $p->nombre], $actor);
        TiempoReal::avisar($b->BODE_ID, 'personal');

        return $p;
    }

    public function actualizar(Personal $p, array $d): Personal
    {
        $p->fill(array_filter([
            'PERS_ROL' => $d['rol'] ?? null,
            'PERS_COLOR' => $d['color'] ?? null,
            'PERS_COSTOHORA' => array_key_exists('costoHora', $d) ? $d['costoHora'] : null,
            'PERS_FAMILIASSUPERVISA' => $d['familiasSupervisa'] ?? null,
            'PERS_ACTIVO' => $d['activo'] ?? null,
        ], fn ($v) => $v !== null));
        if (! empty($d['nombre']) && $p->tercero && $p->tercero->TERC_NOMBRE !== mb_strtoupper($d['nombre'])) {
            // TerceroObserver copia el correo al usuario al actualizar: se le pasa el que ya tiene.
            $correo = User::where('cedula', $p->tercero->TERC_IDENTIFICACION)->value('email');
            $p->tercero->update(['TERC_NOMBRE' => mb_strtoupper(trim($d['nombre'])), 'email' => $correo]);
        }
        if (! $p->esArmador()) {
            $p->FAMI_ID = null;
        }
        $p->save();
        TiempoReal::avisar($p->BODE_ID, 'personal');

        return $p;
    }

    /** Baja: no se borra el tercero ni su historial; se retira del equipo y pierde el acceso a la app de piso. */
    public function retirar(Personal $p, ?Actor $actor = null): void
    {
        if (Marbete::where('PERS_ID', $p->PERS_ID)->where('MARB_ESTADO', 'active')->exists()) {
            throw new \DomainException("{$p->nombre} tiene un marbete en curso. Que lo termine o desasígnalo antes de retirarlo.");
        }
        $nombre = $p->nombre;
        $p->usuario?->removeRole('indega-piso');
        $p->delete();
        BitacoraServicio::registrar($p->BODE_ID, 'armador_deleted', "{$nombre} se eliminó del equipo", ['persona' => $p->PERS_ID, 'personaNombre' => $nombre], $actor);
        TiempoReal::avisar($p->BODE_ID, 'personal');
    }

    /** Usuario de OpForce de la persona (lo crea TerceroObserver) con el rol de piso. */
    public function usuarioDePiso(Tercero $t): ?User
    {
        $u = User::where('cedula', $t->TERC_IDENTIFICACION)->first();
        if (! $u) {
            return null;
        }
        if (! $u->hasRole('indega-piso')) {
            $u->assignRole('indega-piso');
        }
        // Entran con su cédula: no se les pide cambiar una contraseña que no usan.
        if (! $u->password_changed_at) {
            $u->password_changed_at = now();
            $u->save();
        }

        return $u;
    }

    /**
     * ¿Se puede entrar a este usuario solo con la cédula? Solo si su único acceso es la app de piso:
     * a alguien con más permisos en OpForce se le pide su contraseña normal.
     */
    public static function soloPiso(User $u): bool
    {
        return $u->getRoleNames()->diff(['indega-piso', 'empleado'])->isEmpty();
    }
}
