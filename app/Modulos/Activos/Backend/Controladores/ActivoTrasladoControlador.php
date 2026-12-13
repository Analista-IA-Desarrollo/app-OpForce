<?php

namespace App\Modulos\Activos\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Activos\Backend\Modelos\ActivoLocacion;
use App\Modulos\Activos\Backend\Modelos\ActivoTraslado;
use Yajra\DataTables\Facades\DataTables;

class ActivoTrasladoControlador extends Controller
{
    protected $route = 'cnfg-activosfijos.activostraslados';

    protected $vista = 'activos::activostraslados';

    protected $class = ActivoTraslado::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = ActivoTraslado::join('ACTIVOS_FICHAS', 'ACTIVOS_FICHAS.ACFI_ID', '=', 'ACTIVOS_TRASLADOS.ACFI_ID')
            ->join('ACTIVOS_GRUPOS', 'ACTIVOS_GRUPOS.ACGR_ID', '=', 'ACTIVOS_FICHAS.ACGR_ID')
            ->join('ACTIVOS_LOCACIONES', 'ACTIVOS_LOCACIONES.ACLO_ID', '=', 'ACTIVOS_FICHAS.ACLO_ID')
            ->join('ACTIVOS_LOCACIONES as LOC', 'LOC.ACLO_ID', '=', 'ACTIVOS_TRASLADOS.ACLO_ID')
            ->join('users', 'users.id', '=', 'ACTIVOS_TRASLADOS.USER_ID')
            ->select([
                'ACTR_ID',
                'ACFI_DESCRIPCION',
                'ACGR_DESCRIPCION',
                'ACTIVOS_LOCACIONES.ACLO_DESCRIPCION',
                'LOC.ACLO_DESCRIPCION',
                'users.name',
                'ACTR_FECHADESDE',
                'ACTR_FECHAHASTA',
                'ACTR_ESTADO',
                'ACTR_FECHADECISION',
                'ACTR_OBSERVACIONES',
                'ACTR_CREADOPOR',
                'ACTR_FECHACREADO',
            ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'ACTR_ID', ! $trash);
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
        $arrActivosFichas = model_to_array(ActivoFicha::class, 'ACFI_DESCRIPCION');
        $arrActivosLocaciones = model_to_array(ActivoLocacion::class, 'ACLO_DESCRIPCION');

        return compact('arrActivosFichas', 'arrActivosLocaciones') + ['route' => $this->route];
    }

    /**
     * Guarda el registro nuevo en la base de datos.
     *
     * @return Response
     */
    public function store()
    {
        $this->addData();
        parent::storeModel();
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $activotraslado = ActivoTraslado::findOrFail($id);

        return view($this->vista('edit'), compact('activotraslado') + $this->getArrays());
    }

    /**
     * Actualiza un registro en la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function update($id)
    {
        $this->addData();
        parent::updateModel($id);
    }

    /**
     * Setear los datos del modelo antes de guardar
     *
     * @param  void
     * @return void
     */
    protected function addData()
    {
        request()->merge([
            'USER_ID' => \Auth()->user()->id,
        ]);
    }

    /**
     * Valida datos antes de guardar el registro
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function beforeSave($model)
    {
        $actionMethod = request()->route()->getActionMethod();
        $data = request()->all();

        if ($actionMethod == 'store') {
            $thereInProcess = (ActivoTraslado::where('ACFI_ID', $model->ACFI_ID)
                ->where('ACTR_ESTADO', 'EN PROCESO')->count() > 0);

            if ($thereInProcess) {
                flash_modal('Hay solicitudes de traslado pendientes por resolver.', 'warning');

                return redirect()->back()->withInput($data)->send();
            }
        }

        return $model;
    }
}
