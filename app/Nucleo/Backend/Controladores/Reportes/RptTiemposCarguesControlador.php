<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Modulos\Cargues\Backend\Modelos\CcCargue;
use Illuminate\Support\Facades\DB;

class RptTiemposCarguesControlador extends ReporteControlador
{
    /**
     * Reporte 1:
     * Tiempos Totales por Vehículo
     */
    public function tiemposCargues($columnChart = null, $chartType = null)
    {
        $fchaDesde = request()->get('fchaDesde');
        $fchaHasta = request()->get('fchaHasta');

        $query = CcCargue::select([
            'CC_CARGUES.CARG_ID AS CARGUE',
            'CC_PLANTAS.PLNT_NOMBRE AS PLANTA',
            'CC_CARGUES.CARG_FECHA AS FECHA',
            'CC_VEHICULOS.VEHI_PLACA AS PLACA',
            'CC_MUELLES.MUEL_NOMBRE AS MUELLE',
            'CC_CARGUES.CARG_HORAINICIOCARGUE AS HORA_INICIO',
            'CC_CARGUES.CARG_HORAFINCARGUE AS HORA_FIN',

            DB::raw('
                CASE
                    WHEN "CC_CARGUES"."CARG_HORAFINCARGUE" IS NOT NULL
                    THEN ROUND(
                        EXTRACT(
                            EPOCH FROM (
                                "CC_CARGUES"."CARG_HORAFINCARGUE"
                                -
                                "CC_CARGUES"."CARG_HORAINICIOCARGUE"
                            )
                        ) / 60
                    )
                    ELSE NULL
                END AS DURACION_TOTAL
            '),

            DB::raw('
                (
                    SELECT COUNT(*)
                    FROM "CC_PAUSAS_CARGUES"
                    WHERE "CC_PAUSAS_CARGUES"."CARG_ID"
                        = "CC_CARGUES"."CARG_ID"
                ) AS TOTAL_PAUSAS
            '),

            DB::raw('
                (
                    SELECT COALESCE(SUM("CC_PAUSAS_CARGUES"."CPAU_MINUTOS"), 0)
                    FROM "CC_PAUSAS_CARGUES"
                    WHERE "CC_PAUSAS_CARGUES"."CARG_ID"
                        = "CC_CARGUES"."CARG_ID"
                ) AS MINUTOS_PAUSADOS
            '),

            DB::raw('
    CASE
        WHEN "CC_CARGUES"."CARG_HORAFINCARGUE" IS NOT NULL
        THEN GREATEST(
            ROUND(
                (
                    EXTRACT(
                        EPOCH FROM (
                            "CC_CARGUES"."CARG_HORAFINCARGUE"
                            -
                            "CC_CARGUES"."CARG_HORAINICIOCARGUE"
                        )
                    ) / 60
                )
                -
                (
                    SELECT COALESCE(
                        SUM("CC_PAUSAS_CARGUES"."CPAU_MINUTOS"),
                        0
                    )
                    FROM "CC_PAUSAS_CARGUES"
                    WHERE "CC_PAUSAS_CARGUES"."CARG_ID"
                        = "CC_CARGUES"."CARG_ID"
                )
            ),
            0
        )
        ELSE NULL
    END AS TIEMPO_EFECTIVO
'),
            DB::raw("
                (
                    SELECT STRING_AGG(
                        \"CC_PAUSAS_CARGUES\".\"CPAU_CAUSA\",
                        ', '
                        ORDER BY \"CC_PAUSAS_CARGUES\".\"CPAU_ID\"
                    )
                    FROM \"CC_PAUSAS_CARGUES\"
                    WHERE \"CC_PAUSAS_CARGUES\".\"CARG_ID\"
                        = \"CC_CARGUES\".\"CARG_ID\"
                ) AS CAUSAS_PARADA
            "),
            DB::raw("
                (
                    SELECT STRING_AGG(DISTINCT tipo_pausa, ', ' ORDER BY tipo_pausa)
                    FROM (
                        SELECT
                            CASE
                                WHEN \"CC_PAUSAS_CARGUES\".\"CPAU_CAUSA\" IN (
                                    'Clima (lluvia)',
                                    'Disponibilidad de equipos',
                                    'Falla de Programación',
                                    'Daño Locativo'
                                ) THEN 'Tiempo Stand By'
                                WHEN \"CC_PAUSAS_CARGUES\".\"CPAU_CAUSA\" IN (
                                    'Reproceso en cargue',
                                    'Falla mecánica equipos',
                                    'Problema en báscula',
                                    'Problema logístico',
                                    'Espera de vehículo',
                                    'Descanso programado Sanimax'
                                ) THEN 'Causa del tiempo muerto'
                                ELSE 'Otro (sin clasificar)'
                            END AS tipo_pausa
                        FROM \"CC_PAUSAS_CARGUES\"
                        WHERE \"CC_PAUSAS_CARGUES\".\"CARG_ID\"
                            = \"CC_CARGUES\".\"CARG_ID\"
                    ) sub_tipo_pausa
                ) AS TIPO_PAUSA
            "),
            DB::raw("
    (
        SELECT STRING_AGG(
            COALESCE(\"CC_PAUSAS_CARGUES\".\"CPAU_OBSERVACIONES\", ''),
            ' | '
            ORDER BY \"CC_PAUSAS_CARGUES\".\"CPAU_ID\"
        )
        FROM \"CC_PAUSAS_CARGUES\"
        WHERE \"CC_PAUSAS_CARGUES\".\"CARG_ID\"
            = \"CC_CARGUES\".\"CARG_ID\"
    ) AS OBSERVACIONES_PAUSA
"),
            DB::raw("
    (
        SELECT STRING_AGG(
            CONCAT(
                'Inicio: ',
                TO_CHAR(
                    \"CC_PAUSAS_CARGUES\".\"CPAU_FECHAHORAINICIO\",
                    'HH24:MI'
                ),
                ' - Fin: ',
                COALESCE(
                    TO_CHAR(
                        \"CC_PAUSAS_CARGUES\".\"CPAU_FECHAHORAFIN\",
                        'HH24:MI'
                    ),
                    'ACTIVA'
                ),
                ' - Minutos: ',
                COALESCE(
                    \"CC_PAUSAS_CARGUES\".\"CPAU_MINUTOS\"::text,
                    'ACTIVA'
                )
            ),
            ' | '
            ORDER BY \"CC_PAUSAS_CARGUES\".\"CPAU_ID\"
        )
        FROM \"CC_PAUSAS_CARGUES\"
        WHERE \"CC_PAUSAS_CARGUES\".\"CARG_ID\"
            = \"CC_CARGUES\".\"CARG_ID\"
    ) AS DETALLE_PAUSAS
"),
        ])
            ->join(
                'CC_VEHICULOS',
                'CC_VEHICULOS.VEHI_ID',
                '=',
                'CC_CARGUES.VEHI_ID'
            )
            ->join(
                'CC_MUELLES',
                'CC_MUELLES.MUEL_ID',
                '=',
                'CC_CARGUES.MUEL_ID'
            )
            ->leftJoin(
                'CC_PLANTAS',
                'CC_PLANTAS.PLNT_ID',
                '=',
                'CC_MUELLES.PLNT_ID'
            );

        /*
         * Filtro desde
         */
        if ($fchaDesde) {
            $query->whereDate(
                'CC_CARGUES.CARG_FECHA',
                '>=',
                $fchaDesde
            );
        }

        /*
         * Filtro hasta
         */
        if ($fchaHasta) {
            $query->whereDate(
                'CC_CARGUES.CARG_FECHA',
                '<=',
                $fchaHasta
            );
        }

        $query->orderByDesc('CC_CARGUES.CARG_ID');

        return $this->buildJson(
            $query,
            $columnChart
        );
    }
}
