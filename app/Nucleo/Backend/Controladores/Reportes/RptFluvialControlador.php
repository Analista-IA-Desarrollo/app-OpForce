<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvial;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvialIndisponibilidad;
use Carbon\Carbon;

class RptFluvialControlador extends ReporteControlador
{
    private function getQueryTiemposFluviales()
    {
        $query = TiempoFluvial::join('EMPLEADORES', 'EMPLEADORES.EMPL_ID', '=', 'TIEMPOS_FLUVIALES.EMPL_ID')
            ->join('SELECTORES_OPCIONES as EM', 'EM.SEOP_VALUE', '=', 'TIEMPOS_FLUVIALES.TIFL_EMBARCACION')
            ->join('SELECTORES_OPCIONES as RU', 'RU.SEOP_VALUE', '=', 'TIEMPOS_FLUVIALES.TIFL_RUTA')
            ->select([
                'TIFL_ID AS CODIGO',
                'TIFL_FECHA_INICIO AS FECHA_RUTA',
                'EM.SEOP_TEXT AS EMBARCACION',
                'RU.SEOP_TEXT AS RUTA',
                'TIFL_PERSONAS AS PERSONAS_CANTIDAD',
                'TIFL_SEMOVIENTES AS SEMOVIENTES_CANTIDAD',
                'TIFL_MOTOS AS MOTOS_CANTIDAD',
                'TIFL_REMESAS AS REMESAS_KG',
                'TIFL_AGRICOLAS AS AGRICOLAS_KG',
                'TIFL_CONSTRUCCION AS CONSTRUCCION_KG',
                'TIFL_METRICA_ANTERIOR AS HOROMETRO_INICIAL',
                'TIFL_METRICA_ACTUAL AS HOROMETRO_FINAL',
                \DB::raw('("TIFL_METRICA_ACTUAL"::NUMERIC - "TIFL_METRICA_ANTERIOR"::NUMERIC) AS "HORAS_OPERATIVAS"'),
                'TIFL_FECHACREADO AS FECHA_CREADO',
                'TIFL_CREADOPOR AS CREADO_POR',
            ])->whereNull('TIFL_FECHAELIMINADO');

        return $query;
    }

    private function getQueryIndisponibilidadesFluviales()
    {
        $query = TiempoFluvialIndisponibilidad::join('SELECTORES_OPCIONES as EM', 'EM.SEOP_VALUE', '=', 'TIEMPOS_FLUVIALES_INDISPO.TIFL_EMBARCACION')
            ->leftJoin('SELECTORES_OPCIONES as CI', 'CI.SEOP_VALUE', '=', 'TIEMPOS_FLUVIALES_INDISPO.TIFL_CAUSAL_INDISPONIBILIDAD')
            ->leftJoin('SELECTORES_OPCIONES as CM', 'CM.SEOP_VALUE', '=', 'TIEMPOS_FLUVIALES_INDISPO.TIFL_CAUSAL_MANTENIMIENTO')
            ->select([
                'TIFL_ID AS CODIGO',
                'TIFL_FECHA_INICIO AS FECHA_DESDE',
                'TIFL_FECHA_FIN AS FECHA_HASTA',
                \DB::raw('ROUND(EXTRACT(EPOCH FROM ("TIFL_FECHA_FIN" - "TIFL_FECHA_INICIO"))::NUMERIC / 3600, 0) AS "HORAS_INDISPONIBILIDAD"'),
                'EM.SEOP_TEXT AS EMBARCACION',
                'CI.SEOP_TEXT AS CAUSA_INDISPONIBILIDAD',
                'CM.SEOP_TEXT AS CAUSA_MANTENIMIENTO',
                'TIFL_OBSERVACIONES AS OBSERVACIONES',
                'TIFL_FECHACREADO AS FECHA_CREADO',
                'TIFL_CREADOPOR AS CREADO_POR',
            ])->whereNull('TIFL_FECHAELIMINADO');

        return $query;
    }

    /**
     * @return Json
     */
    public function detailTiemposFluviales($columnChart, $columnType)
    {
        $query = $this->getQueryTiemposFluviales();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('TIEMPOS_FLUVIALES.TIFL_FECHA_INICIO', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('TIEMPOS_FLUVIALES.TIFL_FECHA_INICIO', '<=', Carbon::parse($this->data['fchaHasta']));
        }

        return $this->buildJson($query, $columnChart);
    }

    /**
     * @return Json
     */
    public function detailIndisponibilidadesFluviales($columnChart, $columnType)
    {
        $query = $this->getQueryIndisponibilidadesFluviales();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('TIEMPOS_FLUVIALES_INDISPO.TIFL_FECHA_INICIO', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('TIEMPOS_FLUVIALES_INDISPO.TIFL_FECHA_INICIO', '<=', Carbon::parse($this->data['fchaHasta']));
        }

        return $this->buildJson($query, $columnChart);
    }

    /**
     * @return Json
     */
    public function summaryTiemposFluviales($columnChart, $columnType)
    {
        $query = TiempoFluvial::join('EMPLEADORES', 'EMPLEADORES.EMPL_ID', '=', 'TIEMPOS_FLUVIALES.EMPL_ID')
            ->join('SELECTORES_OPCIONES as EM', 'EM.SEOP_VALUE', '=', 'TIEMPOS_FLUVIALES.TIFL_EMBARCACION')
            ->join('SELECTORES_OPCIONES as RU', 'RU.SEOP_VALUE', '=', 'TIEMPOS_FLUVIALES.TIFL_RUTA')
            ->select([
                'EM.SEOP_TEXT AS EMBARCACION',
                'RU.SEOP_TEXT AS RUTA',
                \DB::raw('SUM("TIFL_PERSONAS") AS "PERSONAS_CANTIDAD"'),
                \DB::raw('SUM("TIFL_SEMOVIENTES") AS "SEMOVIENTES_CANTIDAD"'),
                \DB::raw('SUM("TIFL_MOTOS") AS "MOTOS_CANTIDAD"'),
                \DB::raw('SUM("TIFL_REMESAS") AS "REMESAS_KG"'),
                \DB::raw('SUM("TIFL_AGRICOLAS") AS "AGRICOLAS_KG"'),
                \DB::raw('SUM("TIFL_CONSTRUCCION") AS "CONSTRUCCION_KG"'),
                \DB::raw('MIN("TIFL_METRICA_ANTERIOR"::NUMERIC) AS "HOROMETRO_INICIAL"'),
                \DB::raw('MAX("TIFL_METRICA_ACTUAL"::NUMERIC) AS "HOROMETRO_FINAL"'),
            ])
            ->whereNull('TIFL_FECHAELIMINADO')
            ->groupBy('EM.SEOP_TEXT', 'RU.SEOP_TEXT');

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('TIEMPOS_FLUVIALES.TIFL_FECHA_INICIO', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('TIEMPOS_FLUVIALES.TIFL_FECHA_INICIO', '<=', Carbon::parse($this->data['fchaHasta']));
        }

        return $this->buildJson($query, $columnChart);
    }
}
