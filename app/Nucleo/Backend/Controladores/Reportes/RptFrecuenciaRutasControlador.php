<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Modulos\Cargues\Backend\Modelos\CcCargue;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class RptFrecuenciaRutasControlador extends ReporteControlador
{
    private function getQueryFrecuencia()
    {
        $query = CcCargue::select([

            DB::raw("
                TO_CHAR(
                    \"CC_CARGUES\".\"CARG_FECHA\",
                    'YYYY-MM'
                ) AS MES
            "),

            'CC_VEHICULOS.VEHI_PLACA AS PLACA',

            DB::raw('
                COUNT(
                    DISTINCT "CC_CARGUES"."CARG_ID"
                ) AS TOTAL_VIAJES
            '),
        ])
            ->join(
                'CC_VEHICULOS',
                'CC_VEHICULOS.VEHI_ID',
                '=',
                'CC_CARGUES.VEHI_ID'
            )
            ->whereNull(
                'CC_CARGUES.CARG_FECHAELIMINADO'
            )
            ->groupBy(
                DB::raw("
                TO_CHAR(
                    \"CC_CARGUES\".\"CARG_FECHA\",
                    'YYYY-MM'
                )
            "),
                'CC_VEHICULOS.VEHI_PLACA'
            )
            ->orderByRaw('MES ASC')
            ->orderByRaw('TOTAL_VIAJES DESC');

        return $query;
    }

    public function frecuenciaRutas($columnChart, $columnType)
    {
        $query = $this->getQueryFrecuencia();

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
