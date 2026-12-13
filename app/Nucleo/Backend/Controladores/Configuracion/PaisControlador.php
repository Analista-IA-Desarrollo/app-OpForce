<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Modelos\Pais;
use Yajra\DataTables\Facades\DataTables;

class PaisControlador extends Controller
{
    protected $route = 'cnfg-geograficos.paises';

    protected $vista = 'nucleo::configuracion.paises';

    protected $class = Pais::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Pais::select([
            'PAIS_ID',
            'PAIS_CODIGO',
            'PAIS_ISO2',
            'PAIS_ISO3',
            'PAIS_NOMBRE',
            'PAIS_ENABLED',
            'PAIS_FECHACREADO',
            'PAIS_CREADOPOR',
            'PAIS_FECHAMODIFICADO',
            'PAIS_FECHAELIMINADO',
        ])->withCount('departamentos');

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'PAIS_NOMBRE', ! $trash);
            }, false)
            ->setRowClass(function ($model) {
                return $model->PAIS_ENABLED ? '' : 'danger';
            })
            ->make(true);
    }
}
