<?php

namespace App\Modulos\Inventario\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Inventario\Backend\Modelos\Bodega;
use App\Modulos\Inventario\Backend\Modelos\Inventario;
use App\Modulos\Inventario\Backend\Modelos\Producto;
use App\Modulos\Inventario\Backend\Modelos\TallaDotacion;
use App\Nucleo\Backend\Modelos\Proveedor;
use Yajra\DataTables\Facades\DataTables;

class InventarioControlador extends Controller
{
    protected $route = 'cnfg-dotacion.inventarios';

    protected $vista = 'inventario::inventarios';

    protected $class = Inventario::class;

    public function __construct()
    {
        parent::__construct();
        $this->middleware('permission:'.$this->nameClass.'-delete', ['only' => ['destroy', 'destroyModelAjax']]);
    }

    /**
     * Muestra una lista de los registros.
     *
     * @return Response
     */
    public function index($trash = false)
    {
        $canDeleteMul = (\Auth::user()->hasRole(['compras', 'compras-admin', 'admin'])) ? true : false;

        return view($this->vista('index'), ['route' => $this->route, 'trash' => $trash, 'canDeleteMul' => $canDeleteMul]);
    }

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Inventario::join('BODEGAS', 'BODEGAS.BODE_ID', '=', 'INVENTARIOS.BODE_ID')
            ->join('PRODUCTOS', 'PRODUCTOS.PROD_ID', '=', 'INVENTARIOS.PROD_ID')
            ->join('TALLASDOTACIONES', 'TALLASDOTACIONES.TADO_ID', '=', 'INVENTARIOS.TADO_ID')
            ->join('PROVEEDORES', 'PROVEEDORES.PROV_ID', '=', 'INVENTARIOS.PROV_ID')
            ->select([
                'INVE_ID',
                'BODE_NOMBRE',
                'PROD_DESCRIPCION',
                'PROD_CODIGOSAP',
                'TADO_NOMBRE',
                'PROV_NOMBRECOMERCIAL',
                'INVE_TIPOMOVIMIENTO',
                'INVE_CANTIDAD',
                'INVE_VALORTOTAL',
                'INVE_FECHAPROCESO',
                'INVE_ESTADO',
                'INVE_OBSERVACIONES',
                'INVE_CREADOPOR',
            ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        if (\Auth::user()->hasRole('salidas')) {
            $query = $query->where('BODE_OBSERVACIONES', 'like', '%'.\Auth::user()->cedula.'%');
            // ->whereIn('INVE_ESTADO', ['POR CONFIRMAR']);
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : $this->buttonEdit($row)).
                        $this->buttonDelete($row, 'INVE_ID', ! $trash);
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
        $arrBodegas = model_to_array(Bodega::class, 'BODE_NOMBRE');

        $primaryKey = 'PROV_ID';
        $columnName = 'PROV_DATOS';
        $sqlConcatNombreCompleto = expression_concat(array_merge(['PROV_NIT'], ['PROV_RAZONSOCIAL']), $columnName, 'PROVEEDORES', ' - ');
        $arrProveedores = Proveedor::orderBy('PROVEEDORES.'.$primaryKey)
            ->select(['PROVEEDORES.'.$primaryKey, $sqlConcatNombreCompleto])
            ->get();
        $arrProveedores = model_to_array($arrProveedores, $columnName, $primaryKey);

        $primaryKey = 'PROD_ID';
        $columnName = 'PROD_DATOS';
        $sqlConcatNombreCompleto = expression_concat(array_merge(['PROD_CODIGOSAP'], ['PROD_DESCRIPCION']), $columnName, 'PRODUCTOS', ' - ');
        $arrProductos = Producto::orderBy('PRODUCTOS.'.$primaryKey)
            ->select(['PRODUCTOS.'.$primaryKey, $sqlConcatNombreCompleto])
            ->get();
        $arrProductos = model_to_array($arrProductos, $columnName, $primaryKey);

        $arrTallas = model_to_array(TallaDotacion::class, 'TADO_NOMBRE');
        $arrTiposMovimientos = getGlobalParameterToArrayCombine('TIPOS_MOVIMIENTOS_INVENTARIO', 'ENTRADA');

        $hasSalidaInventarios = \Auth::user()->hasRole('salidas');

        return compact('arrBodegas', 'arrProveedores', 'arrProductos', 'arrTiposMovimientos', 'arrTallas', 'hasSalidaInventarios') + ['route' => $this->route];
    }

    protected function buttonDelete($model, $modelDescrip = null, $softDelete = true, $id = null, $routeParams = [])
    {
        if (\Auth::user()->hasRole('salidas') && $model->INVE_ESTADO == 'CONFIRMADA') {
            return '';
        }

        return parent::buttonDelete($model, $modelDescrip, $softDelete, $id, $routeParams);

    }

    /**
     * Botón para editar el registro.
     *
     * @return string
     */
    protected function buttonEdit($model, $routeParams = [])
    {
        if (\Auth::user()->hasRole('salidas') && $model->INVE_ESTADO == 'CONFIRMADA') {
            return '';
        }

        return parent::buttonEdit($model);
    }
}
