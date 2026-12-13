<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Modulos\Logistica\Backend\Modelos\TiempoServicio;
use Carbon\Carbon;

class RptTiemposServiciosControlador extends ReporteControlador
{
    private function getQuery()
    {
        $query = TiempoServicio::join('EMPLEADORES', 'EMPLEADORES.EMPL_ID', '=', 'TIEMPOSSERVICIOS.EMPL_ID')
            ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'TIEMPOSSERVICIOS.TERC_ID')
            ->select([
                'TISE_ID',
                'EMPLEADORES.EMPL_NOMBRECOMERCIAL',
                'TERCEROS.TERC_IDENTIFICACION',
                'TISE_TURNO',
                'TISE_FECHAMEDICION',
                'TISE_INICIOJORNADA',
                'TISE_ANDEN',
                'TISE_VEHICULO',
                'TISE_PROCESO',
                'TISE_ORIGEN',
                'TISE_DESTINO',
                'TISE_FINJORNADA',
                'TISE_METRICA',
                'TISE_PROGRESO',
                'TISE_CALIFICACION',
                'TISE_CREADOPOR',
                'TISE_FECHACREADO',
                'TISE_MODIFICADOPOR',
                'TISE_FECHAMODIFICADO',
            ])->orderBy('TISE_FECHAMEDICION', 'DESC');

        return $query;
    }

    /**
     * @return Json
     */
    public function tiemposServicios($columnChart, $columnType)
    {
        $query = $this->getQuery();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('TIEMPOSSERVICIOS.TISE_FECHAMEDICION', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('TIEMPOSSERVICIOS.TISE_FECHAMEDICION', '<=', Carbon::parse($this->data['fchaHasta']));
        }

        return $this->buildJson($query, $columnChart);
    }
}
