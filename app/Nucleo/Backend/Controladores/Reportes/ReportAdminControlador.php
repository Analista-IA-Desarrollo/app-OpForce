<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Nucleo\Backend\Modelos\Report;
use Yajra\DataTables\Facades\DataTables;

class ReportAdminControlador extends Controller
{
    protected $route = 'reportes.admin';

    protected $vista = 'nucleo::reportes.admin';

    protected $class = Report::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = $this->class::select([
            'REPO_ID',
            'REPO_NAME',
            'REPO_TITLE',
            'REPO_TAG',
            'REPO_CHART_COLUMN',
            'REPO_FILTERREQUIRED',
            'REPO_ENABLE',
            'REPO_CONTROLLER',
            'REPO_CREADOPOR', 'REPO_FECHACREADO',
        ])
            ->withCount('roles');

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'REPO_TITLE', ! $trash);
            }, false)
            ->editColumn('REPO_FILTERREQUIRED', function ($row) {
                return $row->REPO_FILTERREQUIRED ? 'SI' : 'NO';
            })
            ->editColumn('REPO_ENABLE', function ($row) {
                return $row->REPO_ENABLE ? 'SI' : 'NO';
            })
            ->setRowClass(function ($row) {
                return $row->REPO_ENABLE ? '' : 'danger';
            })
            ->make(true);
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrTags = model_to_array(Report::class, 'REPO_TAG', 'REPO_TAG');
        $arrRoles = model_to_array(Role::class, 'display_name');

        return compact('arrTags', 'arrRoles') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $model_id
     * @return Response
     */
    public function edit($model_id)
    {
        $reporte = $this->class::findOrFail($model_id);

        return view($this->vista('edit'), compact('reporte') + $this->getArrays());
    }

    /**
     * Actualiza un registro en la base de datos.
     *
     * @param  int  $model_id
     * @return Response
     */
    public function update($model_id)
    {
        parent::updateModel($model_id);
    }

    /**
     * Elimina un registro de la base de datos.
     *
     * @param  int  $model_id
     * @return Response
     */
    public function destroy($model_id)
    {
        parent::destroyModel($model_id);
    }
}
