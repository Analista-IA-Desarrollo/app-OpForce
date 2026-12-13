<?php

namespace App\Modulos\Tic\Backend\Servicios\Indicadores;

use App\Modulos\Tic\Backend\Servicios\Motor\DatosPlataformaServicio;
use Illuminate\Support\Facades\DB;

/**
 * Lee una sola vez por solicitud los datos de la plataforma (DatosPlataformaServicio de la fase 1) y arma el
 * KpiServicio. Agrega lo que el motor no trae y estas pantallas necesitan: la descripción de los casos (para
 * «qué se repite») y los nombres de las personas que ya no tienen perfil TI activo.
 */
final class FuenteIndicadores
{
    private static ?KpiServicio $kpi = null;

    public static function kpi(): KpiServicio
    {
        if (self::$kpi === null) {
            $datos = DatosPlataformaServicio::paraKpi();
            $desc = DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO')->selectRaw('"TISO_ID" as id, substr("TISO_DESCRIPCION", 1, 300) as d')->pluck('d', 'id')->all();
            foreach ($datos['casos'] as &$c) {
                $c['Descripcion'] = (string) ($desc[$c['_id']] ?? '');
            }
            unset($c);
            self::$kpi = new KpiServicio($datos);
        }

        return self::$kpi;
    }

    /** Para pruebas: obliga a releer la base. */
    public static function olvidar(): void
    {
        self::$kpi = null;
    }

    /** Correo => nombre de los usuarios de OpForce que aparecen como responsables (aunque ya no estén activos). */
    public static function nombres(array $correos): array
    {
        $correos = array_values(array_unique(array_filter(array_map(fn ($c) => mb_strtolower((string) $c), $correos))));
        if (! $correos) {
            return [];
        }
        $out = [];
        foreach (array_chunk($correos, 500) as $lote) {
            foreach (DB::table('users')->whereIn(DB::raw('lower(email)'), $lote)->get(['email', 'name']) as $u) {
                $out[mb_strtolower($u->email)] = (string) $u->name;
            }
        }

        return $out;
    }

    /** Responsables de casos y tareas de los datos cargados. */
    public static function correosResponsables(array $datos): array
    {
        return array_merge(array_column($datos['casos'] ?? [], 'Responsable'), array_column($datos['tareas'] ?? [], 'Responsable'));
    }
}
