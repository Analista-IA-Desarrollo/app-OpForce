<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\Selector;
use App\Models\SelectorOpcion;
use Illuminate\Support\Arr;
use Yajra\DataTables\Facades\DataTables;

class SelectorControlador extends Controller
{
    protected $route = 'app.selectores';

    protected $vista = 'nucleo::configuracion.selectores';

    protected $class = Selector::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $query = Selector::select([
            'SELE_ID',
            'SELE_NAME',
            'SELE_LABEL',
            'SELE_TEXTHELP',
        ])->withCount('opciones');

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) {
                return parent::buttonEdit($row);
            })
            ->make(true);
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $selector = Selector::with('opciones')->findOrFail($id);

        return view($this->vista('edit'), compact('selector') + $this->getArrays());
    }

    /**
     * Creación y modificación de opciones.
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function afterSave($model, $data)
    {
        $data = Arr::except($data, ['_method', '_token', 'SELE_NAME', 'SELE_LABEL', 'SELE_TEXTHELP']);

        foreach ($data as $key => $values) {
            if (is_numeric($key)) {
                SelectorOpcion::find($key)->update($values);
            } else {
                SelectorOpcion::create($values + ['SELE_ID' => $model->SELE_ID]);
            }
        }

        return $model;
    }
}
