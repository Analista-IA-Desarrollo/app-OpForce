<?php

namespace App\Modulos\Personal\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Personal\Backend\Modelos\Periodo;
use App\Modulos\Personal\Backend\Modelos\PeriodoNomina;

class PeriodoNominaControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.periodosnominas';

    protected $vista = 'personal::periodos-nomina';

    protected $class = PeriodoNomina::class;

    /**
     * Muestra una lista de los registros.
     *
     * @return Response
     */
    public function index($trash = false)
    {
        $periodosnominas = PeriodoNomina::with('periodo')->get();

        return view($this->vista('index'), compact('periodosnominas'));
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrPeriodos = model_to_array(Periodo::class, 'PERI_DESCRIPCION');

        return compact('arrPeriodos') + ['route' => $this->route];
    }
}
