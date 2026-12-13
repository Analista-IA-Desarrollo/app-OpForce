<?php

namespace App\Modulos\Inventario\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Inventario\Backend\Modelos\Bodega;
use App\Nucleo\Backend\Modelos\Empleador;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\Facades\DataTables;

class BodegaControlador extends Controller
{
    protected $route = 'cnfg-dotacion.bodegas';

    protected $vista = 'inventario::bodegas';

    protected $class = Bodega::class;

    public function __construct()
    {
        parent::__construct();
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

        $query = Bodega::join('EMPLEADORES', 'EMPLEADORES.EMPL_ID', '=', 'BODEGAS.EMPL_ID')
            ->select([
                'BODE_ID',
                'BODE_NOMBRE',
                'EMPLEADORES.EMPL_NOMBRECOMERCIAL',
                'BODE_OBSERVACIONES',
                'BODE_PERMITESALIDAS',
                'BODE_CREADOPOR',
                'BODE_MODIFICADOPOR',
            ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'BODE_NOMBRE', ! $trash);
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

        return compact('arrEmpleadores') + ['route' => $this->route];
    }

    /**
     * Busca las bodegas que tienen disponibilidad de un producto. Requiere id por parámetro.
     *
     * @return JsonResponse
     */
    public function getByProduct()
    {
        $idProd = request()->get('id');

        $arrBodegas = Bodega::whereHas('inventarios', function ($q) use ($idProd) {
            $q->whereHas('producto', function ($q2) use ($idProd) {
                $q2->where('PROD_ID', $idProd);
            })->whereIn('INVE_ESTADO', ['ACTIVO', 'CONFIRMADA']);
        })
            ->select(['BODE_ID', 'BODE_NOMBRE'])
            ->get();

        return response()->json($arrBodegas);
    }
}
