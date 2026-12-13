<?php

namespace App\Modulos\Inventario\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Inventario\Backend\Modelos\ProductoCategoria;
use Yajra\DataTables\Facades\DataTables;

class ProductoCategoriaControlador extends Controller
{
    protected $route = 'cnfg-dotacion.productoscategorias';

    protected $vista = 'inventario::productoscategorias';

    protected $class = ProductoCategoria::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = ProductoCategoria::select([
            'PRCA_ID',
            'PRCA_DESCRIPCION',
            'PRCA_ICON',
            'PRCA_COLOR',
            'PRCA_SINSTOCK',
            'PRCA_PERMITESALIDAS',
            'PRCA_OBSERVACIONES',
            'PRCA_CREADOPOR',
            'PRCA_MODIFICADOPOR',
        ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).$this->buttonDelete($row, 'PRCA_DESCRIPCION', ! $trash);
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
        $productocategoria = ProductoCategoria::findOrFail($id);

        return view($this->vista('edit'), compact('categoria') + $this->getArrays());
    }

    /**
     * Actualiza un registro en la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function update($id)
    {
        parent::updateModel($id);
    }

    /**
     * Elimina un registro de la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        parent::destroyModel($id);
    }
}
