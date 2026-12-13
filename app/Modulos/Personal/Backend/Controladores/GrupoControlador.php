<?php

namespace App\Modulos\Personal\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Personal\Backend\Modelos\Grupo;
use App\Nucleo\Backend\Modelos\Empleador;

class GrupoControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.grupos';

    protected $vista = 'personal::grupos';

    protected $class = Grupo::class;

    /**
     * Muestra una lista de los registros.
     *
     * @return Response
     */
    public function index($trash = false)
    {
        $grupos = Grupo::all();

        return view($this->vista('index'), compact('grupos'));
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrEmpleadores = model_to_array(Empleador::class, 'EMPL_RAZONSOCIAL');

        return compact('arrEmpleadores') + ['route' => $this->route];
    }
}
