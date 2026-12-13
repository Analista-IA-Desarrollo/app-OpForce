<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Modelos\UnidadMedida;
use Yajra\DataTables\Facades\DataTables;

class UnidadMedidaControlador extends Controller
{
    protected $route = 'cnfg-parametrizaciones.unidadesmedida';

    protected $vista = 'nucleo::configuracion.unidades-medida';

    protected $class = UnidadMedida::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = UnidadMedida::select([
            'UNME_ID',
            'UNME_DESCRIPCION',
            'UNME_SIGLA',
            'UNME_TIPO',
            'UNME_COLOR',
            'UNME_OBSERVACIONES',
            'UNME_CREADOPOR',
            'UNME_FECHACREADO',
            'UNME_MODIFICADOPOR',
            'UNME_FECHAMODIFICADO',
        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'UNME_DESCRIPCION', ! $trash);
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
        $arrTipos = getGlobalParameterToArrayCombine('TIPOS_UNIDADES', null);

        return compact('arrTipos') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $unidad = UnidadMedida::findOrFail($id);

        return view($this->vista('edit'), compact('unidad') + $this->getArrays());
    }
}
