<?php

namespace App\Nucleo\Backend\Controladores\Organizacion;

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Modelos\Empleador;
use App\Nucleo\Backend\Modelos\Gerencia;

class GerenciaControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.gerencias';

    protected $vista = 'nucleo::organizacion.gerencias';

    protected $class = Gerencia::class;

    /**
     * Muestra una lista de los registros.
     *
     * @return Response
     */
    public function index($trash = false)
    {
        $gerencias = Gerencia::all();

        return view($this->vista('index'), compact('gerencias'));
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
