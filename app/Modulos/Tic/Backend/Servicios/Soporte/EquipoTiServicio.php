<?php

namespace App\Modulos\Tic\Backend\Servicios\Soporte;

use Illuminate\Support\Facades\DB;

/**
 * Personas del equipo de TI para la mesa: Admin y Equipo (roles ti-admin / ti-equipo) que no estén marcados como
 * inactivos en TIC_PERFILES (TIPF_ACTIVO = false los saca de asignación, avisos y listas, §1.7).
 * Gerencia: ti-gerencia. Se memoriza por petición.
 */
class EquipoTiServicio
{
    protected static ?array $cache = null;

    public static function olvidar(): void
    {
        self::$cache = null;
    }

    /** @return array<int,array{id:int,nombre:string,correo:string,rol:string,linea:string,costoHora:float}> por id */
    public static function todos(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $orden = ['ti-admin' => 'Admin', 'ti-equipo' => 'Equipo', 'ti-gerencia' => 'Gerencia'];
        $filas = DB::table('model_has_roles as m')->join('roles as r', 'r.id', '=', 'm.role_id')
            ->join('users as u', 'u.id', '=', 'm.model_id')
            ->leftJoin('TIC_PERFILES as p', function ($j) {
                $j->on('p.USER_ID', '=', 'u.id')->whereNull('p.TIPF_FECHAELIMINADO');
            })
            ->whereIn('r.name', array_keys($orden))->where('m.model_type', 'App\Models\User')->whereNull('u.USER_FECHAELIMINADO')
            ->get(['u.id', 'u.name', 'u.email', 'r.name as rol', 'p.TIPF_ACTIVO', 'p.TIPF_LINEA', 'p.TIPF_COSTOHORA']);
        $out = [];
        foreach ($filas as $f) {
            if ($f->TIPF_ACTIVO === false || $f->TIPF_ACTIVO === 0 || $f->TIPF_ACTIVO === '0') {
                continue;
            }
            $rol = $orden[$f->rol];
            $rango = ['Admin' => 0, 'Equipo' => 1, 'Gerencia' => 2];
            $previo = $out[$f->id]['rol'] ?? null;
            if ($previo && $rango[$previo] <= $rango[$rol]) {
                continue; // se queda el rol más alto (Admin > Equipo > Gerencia)
            }
            $out[(int) $f->id] = ['id' => (int) $f->id, 'nombre' => (string) $f->name, 'correo' => mb_strtolower((string) $f->email), 'rol' => $rol,
                'linea' => (string) $f->TIPF_LINEA, 'costoHora' => (float) $f->TIPF_COSTOHORA];
        }
        uasort($out, fn ($a, $b) => strcasecmp($a['nombre'], $b['nombre']));

        return self::$cache = $out;
    }

    /** Admin y Equipo: quienes atienden casos. */
    public static function tecnicos(): array
    {
        return array_filter(self::todos(), fn ($u) => in_array($u['rol'], ['Admin', 'Equipo'], true));
    }

    public static function porRol(array $roles): array
    {
        return array_filter(self::todos(), fn ($u) => in_array($u['rol'], $roles, true));
    }

    public static function correos(array $roles): array
    {
        return array_values(array_unique(array_column(self::porRol($roles), 'correo')));
    }

    public static function esTecnico(?int $id): bool
    {
        return $id && isset(self::tecnicos()[$id]);
    }

    public static function costoHora(?int $id): float
    {
        if (! $id) {
            return 0.0;
        }
        if (isset(self::todos()[$id])) {
            return self::todos()[$id]['costoHora'];
        }

        return (float) DB::table('TIC_PERFILES')->where('USER_ID', $id)->whereNull('TIPF_FECHAELIMINADO')->value('TIPF_COSTOHORA');
    }

    /** Nombre de un usuario (aunque ya no esté en el equipo). */
    public static function nombre(?int $id, ?string $correo = null): string
    {
        if ($id && isset(self::todos()[$id])) {
            return self::todos()[$id]['nombre'];
        }
        if ($id) {
            $n = DB::table('users')->where('id', $id)->value('name');
            if ($n) {
                return (string) $n;
            }
        }

        return $correo ? explode('@', $correo)[0] : '';
    }
}
