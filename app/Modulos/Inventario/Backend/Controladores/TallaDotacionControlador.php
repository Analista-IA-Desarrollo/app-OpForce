<?php

namespace App\Modulos\Inventario\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Inventario\Backend\Modelos\TallaDotacion;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\Facades\DataTables;

class TallaDotacionControlador extends Controller
{
    protected $route = 'cnfg-dotacion.tallasdotaciones';

    protected $vista = 'inventario::tallasdotaciones';

    protected $class = TallaDotacion::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = TallaDotacion::select([
            'TADO_ID',
            'TADO_NOMBRE',
            'TADO_OBSERVACIONES',
            'TADO_CREADOPOR',
            'TADO_MODIFICADOPOR',
        ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'TADO_NOMBRE', ! $trash);
            }, false)
            ->make(true);
    }

    /**
     * Busca las tallas que tienen disponibilidad en el inventario para el producto y bodega seleccionado. Requiere id por parámetro con los valores para producto y bodega.
     *
     * @return JsonResponse
     */
    public function getByProductBodega()
    {
        $ids = explode(',', (string) request()->get('id'));
        if (count($ids) !== 2 || ! ctype_digit($ids[0]) || ! ctype_digit($ids[1])) {
            return response()->json([]);
        }
        [$idProd, $idBod] = $ids;

        $arrTallas = TallaDotacion::whereHas('inventarios', function ($qInv) use ($idBod, $idProd) {
            $qInv->whereIn('INVE_ESTADO', ['ACTIVO', 'CONFIRMADA'])
                ->whereHas('bodega', function ($qBod) use ($idBod) {
                    $qBod->where('BODE_ID', $idBod);
                })
                ->whereHas('producto', function ($qProd) use ($idProd) {
                    $qProd->where('PROD_ID', $idProd);
                });
        })
            ->select(['TADO_ID', 'TADO_NOMBRE'])
            ->get();

        return response()->json($arrTallas);
    }
}
