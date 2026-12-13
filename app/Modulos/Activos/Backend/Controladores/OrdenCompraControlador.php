<?php

namespace App\Modulos\Activos\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Activos\Backend\Modelos\OrdenCompra;
use App\Nucleo\Backend\Modelos\Empleador;
use App\Nucleo\Backend\Modelos\Proveedor;
use Carbon\Carbon;
use PDF;
use Yajra\DataTables\Facades\DataTables;

class OrdenCompraControlador extends Controller
{
    protected $route = 'cnfg-activosfijos.ordenescompras';

    protected $vista = 'activos::ordenescompras';

    protected $class = OrdenCompra::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = OrdenCompra::leftJoin('ORDENES_TRABAJOS', 'ORDENES_TRABAJOS.ORTR_ID', '=', 'ORDENES_COMPRAS.ORTR_ID')
            ->join('PROVEEDORES', 'PROVEEDORES.PROV_ID', '=', 'ORDENES_COMPRAS.PROV_ID')
            ->select([
                'ORCO_ID',
                'ORCO_FECHAAUTORIZADO',
                'ORCO_VALOR',
                'PROV_NOMBRECOMERCIAL',
                'ORCO_OBSERVACIONES',
                'ORCO_CREADOPOR',
                'ORCO_FECHACREADO',
            ])->whereNull('ORDENES_COMPRAS.ORTR_ID');

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'ORCO_ID', ! $trash).
                        $this->buttonOrdenCompra($row);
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
        $arrEmpleadores = model_to_array(Empleador::class, 'EMPL_NOMBRECOMERCIAL');
        $arrProveedores = model_to_array(Proveedor::class, 'PROV_NOMBRECOMERCIAL');

        return compact('arrEmpleadores', 'arrProveedores') + ['route' => $this->route];
    }

    /**
     * Guarda el registro nuevo en la base de datos.
     *
     * @return Response
     */
    public function store()
    {
        $this->addData();
        parent::storeModel();
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $ordencompra = OrdenCompra::findOrFail($id);

        return view($this->vista('edit'), compact('ordencompra') + $this->getArrays());
    }

    /**
     * Actualiza un registro en la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function update($id)
    {
        $this->addData();
        parent::updateModel($id);
    }

    /**
     * Setear los datos del modelo antes de guardar
     *
     * @param  void
     * @return void
     */
    protected function addData()
    {
        request()->merge([
            'ORCO_FECHAAUTORIZADO' => Carbon::now(),
            'USER_ID' => \Auth::guard('web')->user()->id,
        ]);
    }

    /**
     * Contruye el botón para generar el PDF de la orden de compra.
     *
     * @return Html|string
     */
    private function buttonOrdenCompra($model)
    {
        return parent::button($model, 'cnfg-activosfijos.ordenescompras.build', 'Generar Orden de Compra', 'primary', 'fas fa-file-pdf');
    }

    public function buildPdf(OrdenCompra $ordencompra)
    {
        Carbon::setLocale('es');
        $today = Carbon::today();
        $empleador = (isset($ordencompra->ordentrabajo)) ? $ordencompra->ordentrabajo->activoficha->empleador : $ordencompra->empleador;

        $view = 'activos::ordenescompras.ordencompra';
        $pdf = PDF::loadView($view, compact('ordencompra', 'today', 'empleador'))
            ->setPaper('letter', 'portrait');

        $pdf->output();
        $dom_pdf = $pdf->getDomPDF();

        $canvas = $dom_pdf->get_canvas();
        $canvas->page_text(50, 760, 'Pág {PAGE_NUM} de {PAGE_COUNT}', null, 10, [0, 0, 0]);

        return $pdf->download('OrdenCompra_'.$ordencompra->ORCO_ID.'_'.$today.'.pdf');

    }
}
