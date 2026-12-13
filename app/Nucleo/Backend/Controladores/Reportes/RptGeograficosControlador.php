<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Nucleo\Backend\Modelos\Departamento;

class RptGeograficosControlador extends ReporteControlador
{
    private function getQuery()
    {
        $query = Departamento::select([
            'DEPA_ID',
            'DEPA_NOMBRE as Departamento',
        ])->withCount('ciudades');

        return $query;
    }

    /**
     * @return Json
     */
    public function getDeptCiudades()
    {
        $query = $this->getQuery();

        return $this->buildJson($query, 'Departamento', ['DEPA_ID']);
    }
}
