<?php

namespace App\Modulos\Personal\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Personal\Backend\Modelos\Turno;
use App\Nucleo\Backend\Modelos\Empleador;

class TurnoControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.turnos';

    protected $vista = 'personal::turnos';

    protected $class = Turno::class;

    /**
     * Muestra una lista de los registros.
     *
     * @return Response
     */
    public function index($trash = false)
    {
        $turnos = Turno::all();

        return view($this->vista('index'), compact('turnos'));
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrEmpleadores = model_to_array(Empleador::class, 'EMPL_RAZONSOCIAL');

        $arrTipoTurnos = [
            'OPERATIVO' => 'OPERATIVO',
            'ADMINISTRATIVO' => 'ADMINISTRATIVO',
        ];

        return compact('arrEmpleadores', 'arrTipoTurnos') + ['route' => $this->route];
    }
}
