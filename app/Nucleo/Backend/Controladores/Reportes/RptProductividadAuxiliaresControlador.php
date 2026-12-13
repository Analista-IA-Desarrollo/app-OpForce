<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Modulos\Cargues\Backend\Modelos\CcCargueAuxiliar;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RptProductividadAuxiliaresControlador extends ReporteControlador
{
    private function getQueryProductividad()
    {
        /*
         * Primero obtenemos una relación única AUXILIAR + CARGUE.
         *
         * Esto evita que un mismo CARG_ID se sume varias veces
         * cuando existen varios registros históricos en
         * CC_CARGUES_AUXILIARES.
         */
        $auxiliaresCargues = DB::table('CC_CARGUES_AUXILIARES')
            ->select([
                'TERC_ID',
                'CARG_ID',
            ])
            ->whereNull('CAUX_FECHAELIMINADO')
            ->distinct();

        $query = CcCargueAuxiliar::withoutGlobalScopes()
            ->fromSub($auxiliaresCargues, 'CA')
            ->select([

                'CA.TERC_ID AS TERC_ID',

                'T.TERC_NOMBRE AS AUXILIAR',

                'CC_CARGUES.CARG_FECHA AS FECHA',

                'P.PLNT_NOMBRE AS PLANTA',

                DB::raw('
                COUNT(DISTINCT "CA"."CARG_ID")
                AS TOTAL_CARGUES
            '),

                DB::raw('
                COALESCE(
                    SUM("CC_CARGUES"."CARG_PESO_REAL_KG"),
                    0
                ) AS KG_REALES
            '),

                /*
                  * Transferencias.
                  */
                /*
 * Transferencias.
 */
                DB::raw('
    (
        SELECT STRING_AGG(
            CONCAT(
                COALESCE(MO."MUEL_NOMBRE", \'ORIGEN\'),
                \' → \',
                COALESCE(MD."MUEL_NOMBRE", \'DESTINO\'),
                \' | \',
                CAUX."CAUX_OBSERVACIONES"
            ),
            \' || \'
            ORDER BY CAUX."CAUX_ID"
        )
        FROM "CC_CARGUES_AUXILIARES" CAUX

        INNER JOIN "CC_CARGUES" CD
            ON CD."CARG_ID" = CAUX."CARG_ID"

        LEFT JOIN "CC_MUELLES" MD
            ON MD."MUEL_ID" = CD."MUEL_ID"

        LEFT JOIN "CC_CARGUES" CO
            ON CO."CARG_ID" = CAST(
                SUBSTRING(
                    CAUX."CAUX_OBSERVACIONES"
                    FROM \'TRANSFERENCIA DESDE CARGUE #([0-9]+)\'
                ) AS INTEGER
            )

        LEFT JOIN "CC_MUELLES" MO
            ON MO."MUEL_ID" = CO."MUEL_ID"

        WHERE CAUX."TERC_ID" = "CA"."TERC_ID"

        AND CAUX."CAUX_FECHAELIMINADO" IS NULL

        AND CAUX."CAUX_OBSERVACIONES" LIKE
            \'TRANSFERENCIA DESDE CARGUE #%\'

        AND CD."CARG_FECHA" = "CC_CARGUES"."CARG_FECHA"
    ) AS TRANSFERENCIAS
'),

                /*
                  * Horas efectivas:
                  *
                  * duración del cargue
                  * MENOS
                  * minutos de pausas.
                  *
                  * Ahora cada CARG_ID entra una sola vez
                  * por auxiliar.
                  */
                DB::raw('
    ROUND(
        COALESCE(
            SUM(
                CASE
                    WHEN "CC_CARGUES"."CARG_HORAFINCARGUE" IS NOT NULL
                         AND "CC_CARGUES"."CARG_HORAINICIOCARGUE" IS NOT NULL
                         AND "CC_CARGUES"."CARG_HORAFINCARGUE"
                             >= "CC_CARGUES"."CARG_HORAINICIOCARGUE"
                    THEN
                        GREATEST(
                            (
                                EXTRACT(
                                    EPOCH FROM (
                                        "CC_CARGUES"."CARG_HORAFINCARGUE"
                                        - "CC_CARGUES"."CARG_HORAINICIOCARGUE"
                                    )
                                ) / 3600
                            )
                            -
                            (
                                COALESCE(
                                    (
                                        SELECT SUM(
                                            "CC_PAUSAS_CARGUES"."CPAU_MINUTOS"
                                        )
                                        FROM "CC_PAUSAS_CARGUES"
                                        WHERE "CC_PAUSAS_CARGUES"."CARG_ID" =
                                              "CC_CARGUES"."CARG_ID"
                                    ),
                                    0
                                ) / 60.0
                            ),
                            0
                        )
                    ELSE 0
                END
            ),
            0
        ),
        2
    ) AS HORAS_EFECTIVAS
'),
                /*
                  * Productividad:
                  *
                  * KG reales / horas efectivas.
                  *
                  * Se redondea a 2 decimales.
                  */
                DB::raw('
                CASE
                    WHEN
                        COALESCE(
                            SUM(
                                CASE
                                    WHEN "CC_CARGUES"."CARG_HORAFINCARGUE" IS NOT NULL
                                         AND "CC_CARGUES"."CARG_HORAINICIOCARGUE" IS NOT NULL
                                         AND "CC_CARGUES"."CARG_HORAFINCARGUE"
                                             >= "CC_CARGUES"."CARG_HORAINICIOCARGUE"
                                    THEN
                                        GREATEST(
                                            (
                                                EXTRACT(
                                                    EPOCH FROM (
                                                        "CC_CARGUES"."CARG_HORAFINCARGUE"
                                                        - "CC_CARGUES"."CARG_HORAINICIOCARGUE"
                                                    )
                                                ) / 3600
                                            )
                                            -
                                            (
                                                COALESCE(
                                                    (
                                                        SELECT SUM(
                                                            "CC_PAUSAS_CARGUES"."CPAU_MINUTOS"
                                                        )
                                                        FROM "CC_PAUSAS_CARGUES"
                                                        WHERE "CC_PAUSAS_CARGUES"."CARG_ID" =
                                                              "CC_CARGUES"."CARG_ID"
                                                    ),
                                                    0
                                                ) / 60.0
                                            ),
                                            0
                                        )
                                    ELSE 0
                                END
                            ),
                            0
                        ) > 0
                    THEN
                        ROUND(
                            COALESCE(
                                SUM("CC_CARGUES"."CARG_PESO_REAL_KG"),
                                0
                            )
                            /
                            COALESCE(
                                SUM(
                                    CASE
                                        WHEN "CC_CARGUES"."CARG_HORAFINCARGUE" IS NOT NULL
                                             AND "CC_CARGUES"."CARG_HORAINICIOCARGUE" IS NOT NULL
                                             AND "CC_CARGUES"."CARG_HORAFINCARGUE"
                                                 >= "CC_CARGUES"."CARG_HORAINICIOCARGUE"
                                        THEN
                                            GREATEST(
                                                (
                                                    EXTRACT(
                                                        EPOCH FROM (
                                                            "CC_CARGUES"."CARG_HORAFINCARGUE"
                                                            - "CC_CARGUES"."CARG_HORAINICIOCARGUE"
                                                        )
                                                    ) / 3600
                                                )
                                                -
                                                (
                                                    COALESCE(
                                                        (
                                                            SELECT SUM(
                                                                "CC_PAUSAS_CARGUES"."CPAU_MINUTOS"
                                                            )
                                                            FROM "CC_PAUSAS_CARGUES"
                                                            WHERE "CC_PAUSAS_CARGUES"."CARG_ID" =
                                                                  "CC_CARGUES"."CARG_ID"
                                                        ),
                                                        0
                                                    ) / 60.0
                                                ),
                                                0
                                            )
                                        ELSE 0
                                    END
                                ),
                                0
                            ),
                            2
                        )
                    ELSE 0
                END AS KG_POR_HORA
            '),
            ])
            ->join(
                'CC_CARGUES',
                'CC_CARGUES.CARG_ID',
                '=',
                'CA.CARG_ID'
            )
            ->join(
                'TERCEROS as T',
                'T.TERC_ID',
                '=',
                'CA.TERC_ID'
            )
            ->joinSub(
                DB::table('CC_TERCEROS_PLANTAS as CTP')
                    ->select([
                        'CTP.TERC_ID',
                        'CTP.PLNT_ID',
                    ])
                    ->whereNull('CTP.CTPL_FECHAELIMINADO')
                    ->where('CTP.CTP_ESTADO', 'ACTIVO')
                    ->groupBy(
                        'CTP.TERC_ID',
                        'CTP.PLNT_ID'
                    ),
                'CTP',
                function ($join) {
                    $join->on(
                        'CTP.TERC_ID',
                        '=',
                        'CA.TERC_ID'
                    );
                }
            )
            ->join(
                'CC_PLANTAS as P',
                'P.PLNT_ID',
                '=',
                'CTP.PLNT_ID'
            )
            ->whereNull('CC_CARGUES.CARG_FECHAELIMINADO')
            ->groupBy(
                'CA.TERC_ID',
                'T.TERC_NOMBRE',
                'CC_CARGUES.CARG_FECHA',
                'P.PLNT_NOMBRE'
            )
            ->orderByRaw('KG_POR_HORA DESC');

        return $query;
    }

    public function productividadAuxiliares($columnChart, $columnType)
    {
        $query = $this->getQueryProductividad();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate(
                'CC_CARGUES.CARG_FECHA',
                '>=',
                Carbon::parse($this->data['fchaDesde'])
            );
        }

        if (isset($this->data['fchaHasta'])) {
            $query->whereDate(
                'CC_CARGUES.CARG_FECHA',
                '<=',
                Carbon::parse($this->data['fchaHasta'])
            );
        }

        return $this->buildJson($query, $columnChart);
    }
}
