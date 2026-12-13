<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Modulos\Tramites\Backend\Modelos\TramiteDato;
use Carbon\Carbon;

class RptTramitesControlador extends ReporteControlador
{
    private function getQuery()
    {
        $query = TramiteDato::join('TRAMITES', 'TRAMITES.TRAM_ID', '=', 'TRAMITESDATOS.TRAM_ID')
            ->join('TRAMITESRADICADOS', 'TRAMITESRADICADOS.TRRA_ID', '=', 'TRAMITESDATOS.TRRA_ID')
            ->join('TRAMITESFASES', 'TRAMITESFASES.TRFA_ID', '=', 'TRAMITESDATOS.TRFA_ID')
            ->join('TRAMITESCAMPOS', 'TRAMITESCAMPOS.TRCA_ID', '=', 'TRAMITESDATOS.TRCA_ID')
            ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'TRAMITESRADICADOS.TERC_ID')
            ->select([
                'TRAMITESRADICADOS.TRRA_ID AS CODIGO',
                'TRAM_NOMBRE AS TRAMITE',
                'TRAM_AREA AS AREA',
                'TERC_IDENTIFICACION AS IDENTIFICACION',
                'TERC_NOMBRE AS NOMBRE',
                'TRCA_LABEL AS PREGUNTA',
                'TRDA_VALOR AS RESPUESTA',
                'TRRA_FECHACREADO AS FECHA_CREADO',
                'TRRA_CREADOPOR AS CREADO_POR',
            ])
            ->orderBy('TRAMITESRADICADOS.TRRA_ID', 'DESC')
            ->orderBy('TRAMITESCAMPOS.TRCA_ID', 'ASC');

        return $query;
    }

    /**
     * @return Json
     */
    public function detailTramites($columnChart, $columnType)
    {
        $query = $this->getQuery();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('TRRA_FECHACREADO', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('TRRA_FECHACREADO', '<=', Carbon::parse($this->data['fchaHasta']));
        }

        return $this->buildJson($query, $columnChart);
    }
}
