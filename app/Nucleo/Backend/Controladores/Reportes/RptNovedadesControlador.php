<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Modulos\Cargues\Backend\Modelos\CcNovedad;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RptNovedadesControlador extends ReporteControlador
{
    private function getQueryNovedades()
    {
        $query = CcNovedad::query()
            ->select([
                'CC_NOVEDADES.NOVE_ID AS NOVE_ID',

                DB::raw('
                    COALESCE("P"."PLNT_NOMBRE", \'-\') AS "PLANTA"
                '),

                DB::raw('
                    COALESCE("T"."TERC_NOMBRE", \'-\') AS "AUXILIAR"
                '),

                DB::raw('
                    CASE
                        WHEN "CC_NOVEDADES"."CARG_ID" IS NULL
                        THEN \'Standby / Sin cargue\'
                        ELSE \'Cargue #\' || "CC_NOVEDADES"."CARG_ID"::text
                    END AS "CARGUE"
                '),

                'CC_NOVEDADES.NOVE_TIPO AS TIPO_NOVEDAD',

                'CC_NOVEDADES.NOVE_DESCRIPCION AS DESCRIPCION',

                'CC_NOVEDADES.NOVE_FECHA AS FECHA',

                DB::raw('
                    CASE
                        WHEN "CC_NOVEDADES"."NOVE_HORAINICIO" IS NOT NULL
                        THEN TO_CHAR(
                            "CC_NOVEDADES"."NOVE_HORAINICIO",
                            \'HH24:MI\'
                        )
                        ELSE \'-\'
                    END AS "HORA_INICIO"
                '),

                DB::raw('
                    CASE
                        WHEN "CC_NOVEDADES"."NOVE_HORAFIN" IS NOT NULL
                        THEN TO_CHAR(
                            "CC_NOVEDADES"."NOVE_HORAFIN",
                            \'HH24:MI\'
                        )
                        ELSE \'-\'
                    END AS "HORA_FIN"
                '),

                DB::raw('
                    CASE

                        WHEN "CC_NOVEDADES"."NOVE_HORAINICIO" IS NULL
                        THEN \'-\'

                        WHEN "CC_NOVEDADES"."NOVE_HORAFIN" IS NOT NULL
                        THEN
                            FLOOR(
                                EXTRACT(
                                    EPOCH FROM (
                                        (
                                            "CC_NOVEDADES"."NOVE_FECHA"
                                            + "CC_NOVEDADES"."NOVE_HORAFIN"
                                        )
                                        -
                                        (
                                            "CC_NOVEDADES"."NOVE_FECHA"
                                            + "CC_NOVEDADES"."NOVE_HORAINICIO"
                                        )
                                    )
                                ) / 60
                            )::INTEGER::TEXT
                            || \' min\'

                        ELSE
                            GREATEST(
                                FLOOR(
                                    EXTRACT(
                                        EPOCH FROM (
                                            NOW()
                                            -
                                            (
                                                "CC_NOVEDADES"."NOVE_FECHA"
                                                + "CC_NOVEDADES"."NOVE_HORAINICIO"
                                            )
                                        )
                                    ) / 60
                                ),
                                0
                            )::INTEGER::TEXT
                            || \' min\'

                    END AS "TIEMPO_STANDBY"
                '),

                DB::raw('
                    CASE
                        WHEN "CC_NOVEDADES"."NOVE_HORAINICIO" IS NOT NULL
                             AND "CC_NOVEDADES"."NOVE_HORAFIN" IS NULL
                        THEN \'EN CURSO\'

                        WHEN "CC_NOVEDADES"."NOVE_HORAFIN" IS NOT NULL
                        THEN \'FINALIZADA\'

                        ELSE \'SIN HORARIO\'
                    END AS "ESTADO"
                '),

                'CC_NOVEDADES.NOVE_CREADOPOR AS CREADO',

                'CC_NOVEDADES.NOVE_FECHACREADO AS FECHA_CREADO',

                'CC_NOVEDADES.NOVE_MODIFICADOPOR AS MODIFICADO_POR',

                'CC_NOVEDADES.NOVE_FECHAMODIFICADO AS FECHA_MODIFICADO',
            ])

            /*
             * AUXILIAR
             */
            ->leftJoin(
                'TERCEROS as T',
                'T.TERC_ID',
                '=',
                'CC_NOVEDADES.TERC_ID'
            )

            /*
             * AUXILIAR → PLANTA
             */
            ->leftJoinSub(
                DB::table('CC_TERCEROS_PLANTAS as CTP')
                    ->select([
                        'CTP.TERC_ID',
                        DB::raw(
                            'MAX("CTP"."PLNT_ID") AS "PLNT_ID"'
                        ),
                    ])
                    ->where(
                        'CTP.CTP_ESTADO',
                        'ACTIVO'
                    )
                    ->whereNull(
                        'CTP.CTPL_FECHAELIMINADO'
                    )
                    ->groupBy(
                        'CTP.TERC_ID'
                    ),
                'CTP',
                function ($join) {
                    $join->on(
                        'CTP.TERC_ID',
                        '=',
                        'CC_NOVEDADES.TERC_ID'
                    );
                }
            )

            /*
             * PLANTA
             */
            ->leftJoin(
                'CC_PLANTAS as P',
                'P.PLNT_ID',
                '=',
                'CTP.PLNT_ID'
            )

            /*
             * SOLO NOVEDADES ACTIVAS
             */
            ->whereNull(
                'CC_NOVEDADES.NOVE_FECHAELIMINADO'
            )

            ->orderByDesc(
                'CC_NOVEDADES.NOVE_FECHA'
            )

            ->orderByDesc(
                'CC_NOVEDADES.NOVE_HORAINICIO'
            );

        return $query;
    }

    public function novedades($columnChart, $columnType)
    {
        $query = $this->getQueryNovedades();

        /*
         * FECHA DESDE
         */
        if (
            isset($this->data['fchaDesde'])
            && $this->data['fchaDesde']
        ) {
            $query->whereDate(
                'CC_NOVEDADES.NOVE_FECHA',
                '>=',
                Carbon::parse(
                    $this->data['fchaDesde']
                )
            );
        }

        /*
         * FECHA HASTA
         */
        if (
            isset($this->data['fchaHasta'])
            && $this->data['fchaHasta']
        ) {
            $query->whereDate(
                'CC_NOVEDADES.NOVE_FECHA',
                '<=',
                Carbon::parse(
                    $this->data['fchaHasta']
                )
            );
        }

        return $this->buildJson(
            $query,
            $columnChart
        );
    }
}
