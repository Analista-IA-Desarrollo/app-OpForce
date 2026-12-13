<?php

namespace App\Modulos\Inventario\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Inventario\Backend\Modelos\Bodega;
use App\Modulos\Inventario\Backend\Modelos\Inventario;
use App\Modulos\Inventario\Backend\Modelos\Producto;
use App\Modulos\Inventario\Backend\Modelos\Salida;
use App\Modulos\Inventario\Backend\Modelos\Subbodega;
use App\Modulos\Inventario\Backend\Modelos\TallaDotacion;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Carbon\Carbon;
use PDF;
use Yajra\DataTables\Facades\DataTables;

class SalidaControlador extends Controller
{
    protected $route = 'cnfg-dotacion.salidas';

    protected $vista = 'inventario::salidas';

    protected $class = Salida::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Salida::join('BODEGAS', 'BODEGAS.BODE_ID', '=', 'SALIDAS.BODE_ID')
            ->join('PRODUCTOS', 'PRODUCTOS.PROD_ID', '=', 'SALIDAS.PROD_ID')
            ->join('TALLASDOTACIONES', 'TALLASDOTACIONES.TADO_ID', '=', 'SALIDAS.TADO_ID')
            ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'SALIDAS.TERC_ID')
            ->select([
                'SALI_ID',
                'BODEGAS.BODE_NOMBRE',
                'TERCEROS.TERC_ID',
                'TERCEROS.TERC_IDENTIFICACION',
                'TERCEROS.TERC_NOMBRE',
                'PRODUCTOS.PROD_DESCRIPCION',
                'PRODUCTOS.PROD_CODIGOSAP',
                'TALLASDOTACIONES.TADO_NOMBRE',
                'SALI_CANTIDAD',
                'SALI_FECHAPROCESO',
                'SALI_OBSERVACIONES',
                'SALI_CREADOPOR',
            ]);

        if (\Auth::user()->hasRole('salidas')) {
            $query = $query->where('BODE_OBSERVACIONES', 'like', '%'.\Auth::user()->cedula.'%');
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'SALI_ID', ! $trash).
                        $this->buttonSoporteSalida($row);
            }, false)
            ->make(true);
    }

    /**
     * Contruye el botón para generar un soporte de salida de inventario.
     *
     * @return Html|string
     */
    private function buttonSoporteSalida($model)
    {
        return parent::button($model, 'cnfg-dotacion.soportes.build', 'Generar Soporte', 'primary', 'fas fa-file-pdf');
    }

    public function buildPdf($id)
    {
        Carbon::setLocale('es');
        $today = Carbon::today();

        $salida = Salida::with(['bodega.empleador', 'tercero'])
            ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'SALIDAS.TERC_ID')
            ->where('SALIDAS.SALI_ID', $id)
            ->firstOrFail();

        $empleador = $salida->bodega->empleador;
        $tercero = $salida->tercero;
        $salidas = Salida::with('producto', 'talla')
            ->where('TERC_ID', $salida->TERC_ID)
            ->where('SALI_FECHAPROCESO', $salida->SALI_FECHAPROCESO)
            ->get();

        $view = 'inventario::salidas.soportes.formato';

        $pdf = PDF::loadView($view, compact('empleador', 'tercero', 'today', 'salidas', 'salida'))
            ->setPaper('letter', 'portrait');

        $pdf->output();
        $dom_pdf = $pdf->getDomPDF();

        $canvas = $dom_pdf->get_canvas();
        $canvas->page_text(50, 770, 'Pág {PAGE_NUM} de {PAGE_COUNT}', null, 10, [0, 0, 0]);

        return $pdf->stream('SalidaInventario_'.$tercero->TERC_IDENTIFICACION.'_'.$tercero->TERC_ID.'_'.$today.'.pdf');
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $primaryKey = 'BODE_ID';
        $columnName = 'BODE_DATOS';
        $sqlConcatNombreCompleto = expression_concat(array_merge(['BODE_ID'], ['BODE_NOMBRE']), $columnName, 'BODEGAS', ' - ');

        $arrBodegasSuper = Bodega::orderBy('BODEGAS.'.$primaryKey)
            ->select(['BODEGAS.'.$primaryKey, $sqlConcatNombreCompleto])
            ->where('BODE_OBSERVACIONES', 'like', '%'.\Auth::user()->cedula.'%')
            ->where('BODE_PERMITESALIDAS', true)
            ->get();
        $arrBodegasSuper = model_to_array($arrBodegasSuper, $columnName, $primaryKey);

        $arrBodegas = model_to_array(Bodega::class, 'BODE_NOMBRE');
        if (\Auth::user()->hasRole('salidas') && ! \Auth::user()->hasRole('admin')) {
            $arrBodegas = $arrBodegasSuper;
        }

        $primaryKey = 'PROD_ID';
        $columnName = 'PROD_DATOS';
        $sqlConcatNombreCompleto = expression_concat(array_merge(['PROD_CODIGOSAP'], ['PROD_DESCRIPCION']), $columnName, 'PRODUCTOS', ' - ');
        $arrProductos = Producto::orderBy('PRODUCTOS.'.$primaryKey)
            ->select(['PRODUCTOS.'.$primaryKey, $sqlConcatNombreCompleto]);

        if (\Auth::user()->hasRole('salidas') && ! \Auth::user()->hasRole('admin')) {
            $arrProductos = $arrProductos->join('PRODUCTOS_CATEGORIAS', 'PRODUCTOS_CATEGORIAS.PRCA_ID', '=', 'PRODUCTOS.PRCA_ID')
                ->where('PRCA_PERMITESALIDAS', true);
        }
        $arrProductos = $arrProductos->get();

        $arrProductos = model_to_array($arrProductos, $columnName, $primaryKey);
        $arrTallas = model_to_array(TallaDotacion::class, 'TADO_NOMBRE');

        $column = expression_concat(['TERC_IDENTIFICACION', 'TERC_NOMBRE'], 'TERCERO');
        $arrTerceros = model_to_array(Tercero::class, $column, 'TERC_ID');

        $arrSubbodegas = model_to_array(Subbodega::class, 'SUBB_NOMBRE');

        return compact('arrBodegas', 'arrProductos', 'arrTallas', 'arrTerceros', 'arrSubbodegas') + ['route' => $this->route];
    }

    /**
     * Guarda el registro nuevo en la base de datos.
     *
     * @return Response
     */
    public function store()
    {
        try {
            self::storeModel();
        } catch (\Exception $e) {
            if (! request()->ajax()) {
                flash_modal($e->getMessage(), 'danger');

                return redirect()->back()->withInput();
            }
        }
    }

    /**
     * Actualiza un registro en la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function update($id)
    {
        try {
            self::updateModel($id);
        } catch (\Exception $e) {
            if (! request()->ajax()) {
                flash_modal($e->getMessage(), 'danger');

                return redirect()->back()->withInput();
            }
        }
    }
}
