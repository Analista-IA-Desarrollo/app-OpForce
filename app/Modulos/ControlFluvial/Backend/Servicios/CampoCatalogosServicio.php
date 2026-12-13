<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

use Illuminate\Support\Facades\DB;

/**
 * Lo que la app de campo necesita además del mapa para abrir una jornada sin señal:
 * lanchas (selector TIFL_EMBARCACION, el mismo de TIEMPOS_FLUVIALES), tripulación (usuarios con rol
 * patrón / auxiliar fluvial), último horómetro conocido de cada lancha y los catálogos de conteo y novedades.
 * Va dentro del paquete offline (api/paquete); su firma entra en el ETag.
 */
class CampoCatalogosServicio
{
    public static function datos(): array
    {
        return [
            'lanchas' => static::lanchas(),
            'tripulantes' => static::tripulantes(),
            'categorias' => collect(config('control_fluvial.categorias'))->map(fn ($c, $k) => ['clave' => $k, 'nombre' => $c[0], 'corto' => $c[1], 'icono' => $c[2]])->values()->all(),
            'novedades' => config('control_fluvial.novedades'),
            'gravedades' => config('control_fluvial.gravedades'),
        ];
    }

    /** [{codigo, nombre, horometro}] */
    public static function lanchas(): array
    {
        try {
            $opciones = DB::table('SELECTORES_OPCIONES')->join('SELECTORES', 'SELECTORES.SELE_ID', '=', 'SELECTORES_OPCIONES.SELE_ID')
                ->where('SELE_NAME', 'TIFL_EMBARCACION')->orderBy('SEOP_TEXT')->pluck('SEOP_TEXT', 'SEOP_VALUE')->all();
        } catch (\Throwable) {
            $opciones = [];
        }
        $horometros = static::horometros();

        return collect($opciones)->map(fn ($texto, $codigo) => [
            'codigo' => (string) $codigo, 'nombre' => (string) $texto, 'horometro' => $horometros[mb_strtoupper((string) $codigo)] ?? null,
        ])->values()->all();
    }

    /** Último horómetro conocido por lancha: el mayor entre TIEMPOS_FLUVIALES y las jornadas de campo. */
    /**
     * TIFL_METRICA_ACTUAL es texto: número con punto o coma decimal. Solo se toman los que son número válido
     * (así un dato raro no tumba la consulta).
     */
    public const SQL_HOROMETRO = '(case when replace(trim("TIFL_METRICA_ACTUAL"), \',\', \'.\') ~ \'^[0-9]+(\\.[0-9]+){0,1}$\' then replace(trim("TIFL_METRICA_ACTUAL"), \',\', \'.\')::numeric end)';

    public static function horometros(): array
    {
        $r = [];
        try {
            foreach (DB::table('TIEMPOS_FLUVIALES')->whereNull('TIFL_FECHAELIMINADO')
                ->selectRaw('upper("TIFL_EMBARCACION") as l, max('.self::SQL_HOROMETRO.') as h')
                ->groupBy('l')->get() as $x) {
                $r[$x->l] = (float) $x->h;
            }
        } catch (\Throwable) {
            // tabla o datos raros: sin horómetro de referencia
        }
        try {
            foreach (DB::table('FLU_JORNADAS')->whereNull('JORN_FECHAELIMINADO')
                ->selectRaw('upper("JORN_LANCHA") as l, max(greatest(coalesce("JORN_HOROMETROFIN", 0), coalesce("JORN_HOROMETROINI", 0))) as h')
                ->groupBy('l')->get() as $x) {
                $r[$x->l] = max($r[$x->l] ?? 0, (float) $x->h);
            }
        } catch (\Throwable) {
        }

        return array_map(fn ($h) => $h > 0 ? round($h, 1) : null, $r);
    }

    /** [{id, nombre, usuario, rol}] de quienes tienen rol de tripulación. */
    public static function tripulantes(): array
    {
        $roles = config('control_fluvial.roles_tripulacion');
        try {
            return DB::table('users')
                ->join('model_has_roles', function ($j) {
                    $j->on('model_has_roles.model_id', '=', 'users.id')->where('model_has_roles.model_type', 'like', '%User');
                })
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->whereIn('roles.name', array_keys($roles))
                ->orderBy('users.name')
                ->get(['users.id', 'users.name', 'users.username', 'roles.name as rol'])
                ->unique('id')
                ->map(fn ($u) => ['id' => (int) $u->id, 'nombre' => $u->name ?: $u->username, 'usuario' => $u->username, 'rol' => $roles[$u->rol] ?? $u->rol])
                ->values()->all();
        } catch (\Throwable) {
            return [];
        }
    }
}
