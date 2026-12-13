<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Modulos\Transporte\Backend\Modelos\Preoperacional;
use App\Modulos\Transporte\Backend\Modelos\Tanqueo;
use Carbon\Carbon;

class RptTiemposOperativosControlador extends ReporteControlador
{
    private function getQueryRutas()
    {
        $query = Preoperacional::select([
            'PREO_ID AS CODIGO',
            'VEHICULOS.VEHI_PLACA AS PLACA',
            'VEHICULOS.VEHI_DESCRIPCION AS VEHICULO',
            'VEHICULOS.VEHI_CAPACIDAD AS CAPACIDAD',
            'TERCEROS.TERC_NOMBRE as NOMBRE',
            'PREO_FECHA AS FECHA',
            'PREO_HORAINICIORUTA AS HORA_INICIO',
            'PREO_HORAFINRUTA AS HORA_FIN',
            'PREO_KMINICIAL AS KM_INICIAL',
            'PREO_KMFINAL AS KM_FINAL',
            'PREO_KMRECORRIDO AS KM_RECORRIDO',
            'PREO_CANTIDADOCUPANTES AS OCUPANTES',
            'PREO_PORCENTAJEOCUPACION AS PORCENTAJE_OCUPACION',
            'PREO_OBSERVACIONES AS OBSERVACIONES',
            'PREO_CREADOPOR AS CREADO_POR',
            'PREO_FECHACREADO AS FECHA_CREADO',
            'PREO_MODIFICADOPOR AS MODIFICADO_POR',
            'PREO_FECHAMODIFICADO AS FECHA_MODIFICADO',

        ])
            ->join('VEHICULOS', 'VEHICULOS.VEHI_ID', '=', 'PREOPERACIONALES.VEHI_ID')
            ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'PREOPERACIONALES.TERC_ID')
            ->orderBy('PREO_ID', 'DESC');

        return $query;
    }

    private function getQueryTanqueos()
    {
        $query = Tanqueo::select([
            'TANQ_ID AS CODIGO',
            'VEHICULOS.VEHI_PLACA AS PLACA',
            'VEHICULOS.VEHI_DESCRIPCION AS VEHICULO',
            'TANQ_FECHAHORA AS FECHA_HORA',
            'TANQ_KMACTUAL AS KM_ACTUAL',
            'TANQ_KMANTERIOR AS KM_ANTERIOR',
            'TANQ_VALOR AS VALOR',
            'TANQ_GALONES AS GALONES',
            'TANQ_GALONESPROMEDIO AS GALONES_PROMEDIO',
            'TANQ_OBSERVACIONES AS OBSERVACIONES',
            'TANQ_CREADOPOR AS CREADO_POR',
            'TANQ_FECHACREADO AS FECHA_CREADO',
            'TANQ_MODIFICADOPOR AS MODIFICADO_POR',
            'TANQ_FECHAMODIFICADO AS FECHA_MODIFICADO',
        ])
            ->join('VEHICULOS', 'VEHICULOS.VEHI_ID', '=', 'TANQUEOS.VEHI_ID')
            ->orderBy('TANQ_ID', 'DESC');

        return $query;
    }

    /**
     * @return Json
     */
    public function tiemposRutas($columnChart, $columnType)
    {
        $query = $this->getQueryRutas();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('PREOPERACIONALES.PREO_FECHA', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('PREOPERACIONALES.PREO_FECHA', '<=', Carbon::parse($this->data['fchaHasta']));
        }

        return $this->buildJson($query, $columnChart);
    }

    /**
     * @return Json
     */
    public function tanqueos($columnChart, $columnType)
    {
        $query = $this->getQueryTanqueos();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('TANQUEOS.TANQ_FECHAHORA', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('TANQUEOS.TANQ_FECHAHORA', '<=', Carbon::parse($this->data['fchaHasta']));
        }

        return $this->buildJson($query, $columnChart);
    }
}
