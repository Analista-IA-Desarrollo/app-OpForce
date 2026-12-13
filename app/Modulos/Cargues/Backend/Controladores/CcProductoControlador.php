<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcProducto;
use Yajra\DataTables\Facades\DataTables;

class CcProductoControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.productos';

    protected $vista = 'cargues::productos';

    protected $class = CcProducto::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = CcProducto::select([
            'PROD_ID',
            'PROD_NOMBRE',
            'PROD_DESCRIPCION',
            'PROD_TEMPERATURA_OBJETIVO',
            'PROD_ESTADO',
            'PROD_OBSERVACIONES',
            'PROD_CREADOPOR',
            'PROD_FECHACREADO',
            'PROD_MODIFICADOPOR',
            'PROD_FECHAMODIFICADO',

        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'PROD_NOMBRE', ! $trash);
            }, false)
            ->make(true);
    }

    /**
     * Construye arrays para usarlos en los selects.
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
        $producto = CcProducto::findOrFail($id);

        return view($this->vista('edit'), compact('producto') + $this->getArrays());
    }
}
