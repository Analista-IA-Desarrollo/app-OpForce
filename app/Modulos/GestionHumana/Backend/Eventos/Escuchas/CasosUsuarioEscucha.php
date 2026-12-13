<?php

namespace App\Modulos\GestionHumana\Backend\Eventos\Escuchas;

use App\Models\User;
use App\Modulos\GestionHumana\Backend\Catalogos\SolicitudesTiCatalogo as Cat;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Modulos\Tic\Backend\Eventos\CasoCerrado;
use App\Modulos\Tic\Backend\Eventos\CasoResuelto;
use App\Modulos\Tic\Backend\Modelos\Solicitud;
use App\Modulos\Tic\Backend\Servicios\Importacion\ImportadorPlataformaTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\CasosUsuarioServicio;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\DB;

/**
 * Efecto de una solicitud de usuario en la persona cuando TI resuelve (o se cierra) su caso de la mesa de ayuda:
 *  - ingreso: el tercero queda activo; si su usuario de OpForce no tiene correo real (…@sinemail.com), toma el correo que
 *    creó TI; y ese correo queda activo en TIC_DIRECTORIO enlazado al tercero;
 *  - retiro: el tercero queda inactivo (TERC_ACTIVO = false) y su correo inactivo en TIC_DIRECTORIO. No se borra nada.
 * No hace nada si TI rechazó la solicitud o si el efecto ya se aplicó (Resuelto y luego Cerrado). Se registra en
 * GestionHumanaProveedor. Corre después de confirmar el caso (CasosServicio::disparar); un error no rompe el caso.
 */
class CasosUsuarioEscucha
{
    public function subscribe(Dispatcher $events): array
    {
        return [CasoResuelto::class => 'resuelto', CasoCerrado::class => 'cerrado'];
    }

    public function resuelto(CasoResuelto $e): void
    {
        $this->aplicar($e->caso);
    }

    public function cerrado(CasoCerrado $e): void
    {
        $this->aplicar($e->caso);
    }

    public function aplicar(Solicitud $caso): void
    {
        $s = Solicitud::query()->find($caso->TISO_ID);
        if (! $s || ! CasosUsuarioServicio::es($s) || ! $s->TERC_ID) {
            return;
        }
        $d = (array) $s->TISO_DATOS;
        if (! empty($d['efecto_aplicado']) || in_array($d['resultado'] ?? '', ['rechazada', 'anulada'], true)) {
            return;
        }
        DB::transaction(function () use ($s, $d) {
            $this->efecto($s, $d);
            $d['resultado'] ??= 'completada';
            $d['efecto_aplicado'] = now()->format('Y-m-d H:i:s');
            Solicitud::query()->whereKey($s->TISO_ID)->update(['TISO_DATOS' => json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        });
    }

    /**
     * El correo del usuario se escribe primero y luego se pasa al tercero, porque TerceroObserver::updated copia el correo
     * del tercero al usuario (si no se pasara, lo dejaría vacío).
     */
    protected function efecto(Solicitud $s, array $d): void
    {
        $t = Tercero::withTrashed()->find($s->TERC_ID);
        if (! $t) {
            return;
        }
        $ingreso = Cat::esIngreso($d['tipo'] ?? null);
        $correo = mb_strtolower(trim((string) ($ingreso ? ($d['correo_asignado'] ?? '') : ($d['correo_actual'] ?? ''))));
        $u = User::query()->where('cedula', $t->TERC_IDENTIFICACION)->first();
        if ($u && $ingreso && $correo !== '' && ! Cat::correoReal($u->email)
            && ! User::query()->whereRaw('lower(email) = ?', [$correo])->where('id', '!=', $u->id)->exists()) {
            $u->email = $correo;
            $u->save();
        }
        if ((bool) $t->TERC_ACTIVO !== $ingreso || $t->trashed()) {
            if ($t->trashed()) {
                $t->restore();
            }
            $t->fill(['TERC_ACTIVO' => $ingreso, 'email' => $u?->email])->save();
        }
        $this->directorio($t, $ingreso, $correo, (string) ($d['empresa'] ?? ''), (string) ($d['nombre'] ?? $t->TERC_NOMBRE));
    }

    /** TIC_DIRECTORIO: ingreso = el correo creado queda activo y enlazado al tercero; retiro = sus correos quedan inactivos. */
    protected function directorio(Tercero $t, bool $ingreso, string $correo, string $empresa, string $nombre): void
    {
        $ahora = now();
        $quien = mb_substr((string) (auth()->user()?->username ?? 'SYSTEM'), 0, 255);
        if ($ingreso) {
            if ($correo === '' || ! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                return;
            }
            $datos = ['TIDI_NOMBRE' => mb_substr($nombre, 0, 150), 'TIDI_CLAVE' => mb_substr(ImportadorPlataformaTiServicio::claveNombre($nombre), 0, 150),
                'TIDI_EMPRESA' => $empresa !== '' ? mb_substr($empresa, 0, 80) : null, 'EMPL_ID' => ConfiguracionTiServicio::emplId($empresa),
                'TIDI_ACTIVO' => true, 'TERC_ID' => (int) $t->TERC_ID, 'TIDI_FECHAELIMINADO' => null];
            if (DB::table('TIC_DIRECTORIO')->where('TIDI_CORREO', $correo)->exists()) {
                DB::table('TIC_DIRECTORIO')->where('TIDI_CORREO', $correo)->update($datos + ['TIDI_MODIFICADOPOR' => $quien, 'TIDI_FECHAMODIFICADO' => $ahora]);
            } else {
                DB::table('TIC_DIRECTORIO')->insert($datos + ['TIDI_CORREO' => $correo, 'TIDI_CREADOPOR' => $quien, 'TIDI_FECHACREADO' => $ahora]);
            }

            return;
        }
        DB::table('TIC_DIRECTORIO')->where('TIDI_ACTIVO', true)
            ->where(fn ($q) => $q->where('TERC_ID', $t->TERC_ID)->when($correo !== '', fn ($w) => $w->orWhere('TIDI_CORREO', $correo)))
            ->update(['TIDI_ACTIVO' => false, 'TERC_ID' => $t->TERC_ID, 'TIDI_MODIFICADOPOR' => $quien, 'TIDI_FECHAMODIFICADO' => $ahora]);
    }
}
