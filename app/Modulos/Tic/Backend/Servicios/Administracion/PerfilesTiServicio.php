<?php

namespace App\Modulos\Tic\Backend\Servicios\Administracion;

use App\Models\User;
use App\Modulos\Tic\Backend\Modelos\PerfilTi;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\CostoCasoServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\PermissionRegistrar;

/**
 * «Usuarios y roles» de la Plataforma TI (§3.13, §1.7): el rol TI es un rol de spatie (ti-admin, ti-equipo,
 * ti-gerencia, ti-solicitante) y la línea, el costo hora y «activo» viven en TIC_PERFILES. «Inactivo» no
 * desactiva el usuario de OpForce: solo lo saca de asignación, avisos y listas.
 */
class PerfilesTiServicio
{
    /** Rol de la Plataforma TI → rol de spatie. */
    public const ROLES = ['Admin' => 'ti-admin', 'Equipo' => 'ti-equipo', 'Gerencia' => 'ti-gerencia', 'Solicitante' => 'ti-solicitante'];

    /** Personas con rol TI o perfil TI. */
    public function listar(): Collection
    {
        $roles = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->whereIn('roles.name', array_values(self::ROLES))->where('model_has_roles.model_type', User::class)
            ->get(['model_has_roles.model_id', 'roles.name'])->groupBy('model_id');
        $perfiles = PerfilTi::all()->keyBy('USER_ID');
        $ids = $roles->keys()->merge($perfiles->keys())->unique()->all();
        $rolDe = array_flip(self::ROLES);

        return DB::table('users')->whereIn('id', $ids)->orderBy('name')->get(['id', 'name', 'email', 'username', 'USER_FECHAELIMINADO'])
            ->map(function ($u) use ($roles, $perfiles, $rolDe) {
                $nombres = collect($roles[$u->id] ?? [])->pluck('name')->all();
                $rol = 'Solicitante';
                foreach (['ti-admin', 'ti-equipo', 'ti-gerencia'] as $r) {
                    if (in_array($r, $nombres, true)) {
                        $rol = $rolDe[$r];
                        break;
                    }
                }
                $p = $perfiles[$u->id] ?? null;

                return (object) ['id' => $u->id, 'nombre' => $u->name, 'correo' => $u->email, 'usuario' => $u->username, 'rol' => $nombres ? $rol : '—',
                    'linea' => $p?->TIPF_LINEA, 'costoHora' => $p?->TIPF_COSTOHORA, 'activo' => $p ? (bool) $p->TIPF_ACTIVO : true, 'retirado' => (bool) $u->USER_FECHAELIMINADO];
            });
    }

    /** Usuarios de OpForce que se pueden agregar (sin rol TI todavía). */
    public function candidatos(): Collection
    {
        return DB::table('users')->whereNull('USER_FECHAELIMINADO')->orderBy('name')->get(['id', 'name', 'email']);
    }

    public function guardar(array $d): User
    {
        $u = User::find((int) ($d['user_id'] ?? 0));
        if (! $u) {
            throw ValidationException::withMessages(['user_id' => 'Elige el usuario de OpForce.']);
        }
        $rol = (string) ($d['rol'] ?? '');
        if (! isset(self::ROLES[$rol])) {
            throw ValidationException::withMessages(['rol' => 'Elige el rol: Admin, Equipo, Gerencia o Solicitante.']);
        }
        $costo = trim((string) ($d['costo_hora'] ?? ''));
        $costo = $costo === '' ? 0.0 : Texto::numero($costo);
        if ($costo < 0) {
            throw ValidationException::withMessages(['costo_hora' => 'El costo por hora no puede ser negativo.']);
        }
        DB::transaction(function () use ($u, $rol, $d, $costo) {
            foreach (self::ROLES as $r) {
                if ($u->hasRole($r)) {
                    $u->removeRole($r);
                }
            }
            $u->assignRole(self::ROLES[$rol]);
            $p = PerfilTi::withTrashed()->firstOrNew(['USER_ID' => $u->id]);
            if ($p->trashed()) {
                $p->restore();
            }
            $p->fill(['TIPF_LINEA' => mb_substr(trim((string) ($d['linea'] ?? '')), 0, 150) ?: null, 'TIPF_COSTOHORA' => round($costo, 2),
                'TIPF_ACTIVO' => in_array($d['activo'] ?? '1', ['1', 1, true, 'on', 'Sí', 'SI'], true)])->save();
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $u;
    }

    /** Quita los roles TI y el perfil. No se puede consigo mismo. */
    public function quitar(int $userId, int $yo): void
    {
        if ($userId === $yo) {
            throw ValidationException::withMessages(['user_id' => 'No puedes eliminar tu propio usuario.']);
        }
        $u = User::findOrFail($userId);
        DB::transaction(function () use ($u) {
            foreach (self::ROLES as $r) {
                if ($u->hasRole($r)) {
                    $u->removeRole($r);
                }
            }
            PerfilTi::where('USER_ID', $u->id)->delete();
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * actualizarCostoHora_ (gs:1078-1095): para cada Admin/Equipo, Σ costo mensual de los colaboradores del presupuesto
     * del año con el mismo nombre (o enlazados por USER_ID) / horas_mes.
     */
    public function costoHoraDesdePresupuesto(): array
    {
        $anio = (int) ConfiguracionTiServicio::get('anio_presupuesto', date('Y'));
        $colab = DB::table('TIC_PRESUPUESTO_NOMINA')->whereNull('TPNO_FECHAELIMINADO')->where('TPNO_ANIO', $anio)->get(['TPNO_NOMBRE', 'TPNO_COSTOMENSUAL', 'USER_ID']);
        if ($colab->isEmpty()) {
            throw ValidationException::withMessages(['presupuesto' => 'Primero carga el presupuesto de '.$anio.' en Presupuesto → Cargar presupuesto.']);
        }
        $hm = (float) ConfiguracionTiServicio::get('horas_mes', 182) ?: 182;
        $res = ['actualizados' => [], 'sinCoincidencia' => [], 'horasMes' => $hm, 'anio' => $anio];
        foreach ($this->listar()->whereIn('rol', ['Admin', 'Equipo']) as $u) {
            $total = 0.0;
            $n = 0;
            foreach ($colab as $c) {
                if (($c->USER_ID && (int) $c->USER_ID === $u->id) || (! $c->USER_ID && CostoCasoServicio::mismoNombre($u->nombre, $c->TPNO_NOMBRE))) {
                    $total += (float) $c->TPNO_COSTOMENSUAL;
                    $n++;
                }
            }
            if (! $n) {
                $res['sinCoincidencia'][] = $u->nombre;

                continue;
            }
            $ch = round($total / $hm, 2);
            $p = PerfilTi::withTrashed()->firstOrNew(['USER_ID' => $u->id]);
            if ($p->trashed()) {
                $p->restore();
            }
            $p->fill(['TIPF_COSTOHORA' => $ch])->save();
            $res['actualizados'][] = ['nombre' => $u->nombre, 'costoHora' => $ch];
        }

        return $res;
    }
}
