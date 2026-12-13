<?php

namespace App\Nucleo\Backend\Controladores\Organizacion;

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Modelos\UnidadNegocio;
use Yajra\DataTables\Facades\DataTables;

class UnidadNegocioControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.unidadesnegocios';

    protected $vista = 'nucleo::organizacion.unidades-negocio';

    protected $class = UnidadNegocio::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = UnidadNegocio::select([
            'UNNE_ID',
            'UNNE_DESCRIPCION',
            'UNNE_COLOR',
            'UNNE_OBSERVACIONES',
            'UNNE_FECHACREADO',
        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'UNNE_DESCRIPCION', ! $trash);
            }, false)
            ->make(true);
    }
}
