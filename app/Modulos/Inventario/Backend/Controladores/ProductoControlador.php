<?php

namespace App\Modulos\Inventario\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ValidarArchivosSubidos;
use App\Modulos\Inventario\Backend\Modelos\Producto;
use App\Modulos\Inventario\Backend\Modelos\ProductoCategoria;
use File;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class ProductoControlador extends Controller
{
    protected $route = 'cnfg-dotacion.productos';

    protected $vista = 'inventario::productos';

    protected $class = Producto::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Producto::with('categoria')
            ->select([
                'PROD_ID',
                'PROD_DESCRIPCION',
                'PROD_CODIGOSAP',
                'PROD_ESTADO',
                'PROD_PRECIO',
                'PROD_IMAGEN',
                'PRCA_ID',
                'PROD_OBSERVACIONES',
                'PROD_CREADOPOR',
                'PROD_MODIFICADOPOR',
            ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).$this->buttonDelete($row, 'PROD_DESCRIPCION', ! $trash);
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
        $arrProductoCategorias = model_to_array(ProductoCategoria::class, 'PRCA_DESCRIPCION');

        return compact('arrProductoCategorias') + ['route' => $this->route];
    }

    /**
     * {@inheritDoc}
     */
    protected function beforeSave($producto)
    {
        $field = 'PROD_IMAGEN';
        if ($file = request()->file($field)) {
            $path = public_path('fotos/productos');
            // Nombre seguro: sin rutas ni caracteres raros de la descripción
            $filename = (Str::slug((string) $producto->PROD_DESCRIPCION) ?: 'producto').'-'.Str::lower(Str::random(6)).'.'.ValidarArchivosSubidos::extensionSegura($file, ['jpg', 'jpeg', 'png', 'webp']);
            $file->move($path, $filename);
            $producto->$field = $filename;
        }

        return $producto;
    }

    /**
     * Descarga Imagen.
     *
     * @return Response
     */
    public function downloadFile(Producto $producto)
    {
        return \Response::download(asset('fotos/productos/'.$producto->PROD_IMAGEN));
    }

    public function eliminarFotoProducto()
    {
        $id = request()->get('PROD_ID');
        $productoold = Producto::findOrFail($id);

        $path = 'fotos/productos/';
        $filename = $path.$productoold->PROD_IMAGEN;

        if (File::exists(public_path($filename))) {
            File::delete(public_path($filename));
            $productoold->PROD_IMAGEN = null;
            $productoold->save();
            flash_alert('La imagen del producto ha sido eliminada.', 'success');
        } else {
            flash_alert('No existe imagen para el producto.', 'warning');
        }

        return redirect()->back()->withInput(request()->all())->send();
    }
}
