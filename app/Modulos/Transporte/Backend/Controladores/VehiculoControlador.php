<?php

namespace App\Modulos\Transporte\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Fuentes;
use App\Modulos\Transporte\Backend\Modelos\Vehiculo;
use Yajra\DataTables\Facades\DataTables;

class VehiculoControlador extends Controller
{
    protected $route = 'cnfg-parametrizaciones.vehiculos';

    protected $vista = 'transporte::vehiculos';

    protected $class = Vehiculo::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Vehiculo::select([
            'VEHI_ID',
            'VEHI_TIPO',
            'VEHI_PLACA',
            'VEHI_DESCRIPCION',
            'VEHI_CAPACIDAD',
            'VEHI_OBSERVACIONES',
            'VEHI_CREADOPOR',
            'VEHI_FECHACREADO',
            'VEHI_MODIFICADOPOR',
            'VEHI_FECHAMODIFICADO',

        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'VEHI_DESCRIPCION', ! $trash);
            }, false)
            ->make(true);
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrTipos = getGlobalParameterToArrayCombine('TIPOS_VEHICULOS', null);
        // Mantenimiento: equipos que se miden en km para enlazar el vehículo con su hoja de vida.
        $arrEquiposMtto = class_exists(Fuentes::class)
            ? Fuentes::equiposConMedidor('KM') : [];

        return compact('arrTipos', 'arrEquiposMtto') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $vehiculo = Vehiculo::findOrFail($id);

        return view($this->vista('edit'), compact('vehiculo') + $this->getArrays());
    }
}
