<?php

namespace App\Modulos\Personal\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Personal\Backend\Modelos\Periodo;

class PeriodoControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.periodos';

    protected $vista = 'personal::periodos';

    protected $class = Periodo::class;

    /**
     * Muestra una lista de los registros.
     *
     * @return Response
     */
    public function index($trash = false)
    {
        $periodos = Periodo::all();

        return view($this->vista('index'), compact('periodos'));
    }
}
