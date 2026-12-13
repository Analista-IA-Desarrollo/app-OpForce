<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

use App\Modulos\ControlFluvial\Backend\Modelos\Capa;
use App\Modulos\ControlFluvial\Backend\Modelos\Ruta;
use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * El paquete único de datos del mapa: zonas, rutas, capas, parámetros y `version`.
 * Lo usan la oficina (control-fluvial/mapa/datos, con ETag) y la app de campo (paquete offline).
 *
 * `version()` es una firma del contenido en una sola consulta (md5 de las filas; las capas por CAPA_VERSION): cambia
 * en cuanto se crea/edita una zona, una ruta o su secuencia, una capa o un parámetro.
 */
class MapaDatosServicio
{
    /** Alcance: 'activas' (campo: solo ACTIVA) o 'todas' (oficina: todas las vigentes). */
    public static function version(string $alcance = 'activas'): string
    {
        // Firma del contenido (no de las fechas: dos cambios en el mismo segundo también cuentan).
        // md5 del texto de cada fila (sin las geometrías pesadas de las capas, que llevan su CAPA_VERSION).
        $fila = DB::selectOne(<<<'SQL'
            select
              (select coalesce(md5(string_agg(z::text, '|' order by z."ZONA_ID")), '') from "FLU_ZONAS" z) || ':' ||
              (select coalesce(md5(string_agg(r::text, '|' order by r."RUTA_ID")), '') from "FLU_RUTAS" r) || ':' ||
              (select coalesce(md5(string_agg(rz::text, '|' order by rz."RUZO_ID")), '') from "FLU_RUTA_ZONAS" rz) || ':' ||
              (select coalesce(string_agg(c."CAPA_ID" || '.' || c."CAPA_VERSION" || '.' || coalesce(c."CAPA_FECHAELIMINADO"::text, ''), ',' order by c."CAPA_ID"), '') from "FLU_CAPAS" c) || ':' ||
              (select coalesce(md5(string_agg(p."PARA_CLAVE" || '=' || p."PARA_VALOR", ',' order by p."PARA_CLAVE")), '') from "FLU_PARAMETROS" p) as v
            SQL);

        return substr(md5($alcance.'|'.$fila->v.'|'.static::VERSION_FORMATO), 0, 16);
    }

    /** Sube si cambia la forma del JSON (obliga a los celulares a refrescar). */
    public const VERSION_FORMATO = 1;

    /** El paquete completo (cacheado por versión). */
    public static function paquete(string $alcance = 'activas', ?string $version = null): array
    {
        $version ??= static::version($alcance);

        return Cache::remember('cf.mapa.'.$alcance.'.'.$version, now()->addHours(12), fn () => static::construir($alcance, $version));
    }

    protected static function construir(string $alcance, string $version): array
    {
        $zonas = Zona::query()->vigentes()
            ->when($alcance === 'activas', fn ($q) => $q->where('ZONA_ESTADO', 'ACTIVA'))
            ->orderBy('ZONA_ORDEN')->orderBy('ZONA_NOMBRE')->get();
        $rutas = Ruta::query()->vigentes()->with('paradas')
            ->when($alcance === 'activas', fn ($q) => $q->where('RUTA_ACTIVA', true))
            ->orderBy('RUTA_CODIGO')->orderBy('RUTA_NOMBRE')->get();
        $capas = Capa::query()->whereNull('CAPA_FECHAELIMINADO')->orderBy('CAPA_ORDEN')->get();

        return [
            'version' => $version,
            'generado' => now()->toIso8601String(),
            'zonas' => $zonas->map->paraMapa()->values()->all(),
            'rutas' => $rutas->map->paraMapa()->values()->all(),
            'capas' => $capas->map->paraMapa()->values()->all(),
            'parametros' => ParametrosServicio::todos(),
            'catalogos' => [
                'margenes' => config('control_fluvial.margenes'), 'tipos' => config('control_fluvial.tipos'),
                'estados' => config('control_fluvial.estados'), 'colores' => config('control_fluvial.colores_estado'),
            ],
            'teselas' => config('control_fluvial.teselas'),
        ];
    }
}
