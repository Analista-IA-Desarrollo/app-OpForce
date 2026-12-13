<?php

namespace App\Modulos\Activos\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Activos\Backend\Modelos\ActivoGrupo;
use Yajra\DataTables\Facades\DataTables;

class ActivoGrupoControlador extends Controller
{
    protected $route = 'cnfg-activosfijos.activosgrupos';

    protected $vista = 'activos::activosgrupos';

    protected $class = ActivoGrupo::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = ActivoGrupo::select([
            'ACGR_ID',
            'ACGR_CODIGO',
            'ACGR_DESCRIPCION',
            'ACGR_CREADOPOR',
            'ACGR_FECHACREADO',
        ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'ACGR_DESCRIPCION', ! $trash);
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
        return ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $activogrupo = ActivoGrupo::findOrFail($id);

        return view($this->vista('edit'), compact('activogrupo') + $this->getArrays());
    }
}
