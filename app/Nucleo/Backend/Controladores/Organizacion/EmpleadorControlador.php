<?php

namespace App\Nucleo\Backend\Controladores\Organizacion;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modulos\Personal\Backend\Modelos\Grupo;
use App\Modulos\Personal\Backend\Modelos\Turno;
use App\Nucleo\Backend\Modelos\Ciudad;
use App\Nucleo\Backend\Modelos\Empleador;
use App\Nucleo\Backend\Modelos\Gerencia;

class EmpleadorControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.empleadores';

    protected $vista = 'nucleo::organizacion.empleadores';

    protected $class = Empleador::class;

    /**
     * Muestra una lista de los registros.
     *
     * @return Response
     */
    public function index($trash = false)
    {
        $empleadores = Empleador::with([
            'ciudad_expedicion',
            'ciudad_domicilio',
            'gerencias',
        ])->get();

        return view($this->vista('index'), compact('empleadores'));
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrCiudades = Ciudad::join('DEPARTAMENTOS', 'DEPARTAMENTOS.DEPA_ID', '=', 'CIUDADES.DEPA_ID')
            ->select([
                'CIUDADES.CIUD_ID',
                expression_concat([
                    'CIUD_NOMBRE',
                    'DEPA_NOMBRE',
                ], 'CIUDAD_DEPART', null, ' - '),
            ])->get();
        $arrCiudades = model_to_array($arrCiudades, 'CIUDAD_DEPART');
        $arrGerencias = model_to_array(Gerencia::class, 'GERE_DESCRIPCION');
        $arrTurnos = model_to_array(Turno::class, 'TURN_DESCRIPCION');
        $arrGrupos = model_to_array(Grupo::class, 'GRUP_DESCRIPCION');

        $arrUsuarios = model_to_array(User::class, 'username');

        return compact('arrCiudades', 'arrGerencias', 'arrTurnos', 'arrGrupos', 'arrUsuarios') + ['route' => $this->route];
    }

    /**
     * Elimina un registro de la base de datos.
     *
     * @param  int  $EMPL_ID
     * @return Response
     */
    public function getSignature($EMPL_ID)
    {
        return storage_path('public/signatures/'.$EMPL_ID.'jpg');
    }
}
