<?php

namespace App\Modulos\Personal\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Personal\Backend\Modelos\Cargo;
use Yajra\DataTables\Facades\DataTables;

class CargoControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.cargos';

    protected $vista = 'personal::cargos';

    protected $class = Cargo::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Cargo::select([
            'CARG_ID',
            'CARG_DESCRIPCION',
            'CARG_MANEJAPERSONAL',
            'CARG_COLOR',
            'CARG_OBSERVACIONES',
            'CARG_CREADOPOR',
            'CARG_FECHACREADO',
            'CARG_MODIFICADOPOR',
            'CARG_FECHAMODIFICADO',
        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->editColumn('CARG_MANEJAPERSONAL', function ($row) {
                return $row->CARG_MANEJAPERSONAL ? 'SI' : 'NO';
            })
            ->filterColumn('CARG_MANEJAPERSONAL', function ($query, $keyword) {
                $filter = mb_strtoupper($keyword) === 'SI';
                $query->where('CARG_MANEJAPERSONAL', $filter);
            })
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'CARG_DESCRIPCION', ! $trash);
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
}
