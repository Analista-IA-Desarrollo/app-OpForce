<?php

namespace App\Modulos\Activos\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Activos\Backend\Modelos\ActivoLocacion;
use App\Nucleo\Backend\Modelos\Ciudad;
use Yajra\DataTables\Facades\DataTables;

class ActivoLocacionControlador extends Controller
{
    protected $route = 'cnfg-activosfijos.activoslocaciones';

    protected $vista = 'activos::activoslocaciones';

    protected $class = ActivoLocacion::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = ActivoLocacion::join('CIUDADES', 'CIUDADES.CIUD_ID', '=', 'ACTIVOS_LOCACIONES.CIUD_ID')
            ->select([
                'ACLO_ID',
                'ACLO_CODIGO',
                'ACLO_DESCRIPCION',
                'CIUDADES.CIUD_NOMBRE',
                'ACLO_CREADOPOR',
                'ACLO_FECHACREADO',
            ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'ACLO_DESCRIPCION', ! $trash);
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
        $arrCiudades = model_to_array(Ciudad::withDpto()->get(), 'CIUD_NOMBRE');

        return compact('arrCiudades') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $activolocacion = ActivoLocacion::findOrFail($id);

        return view($this->vista('edit'), compact('activolocacion') + $this->getArrays());
    }
}
