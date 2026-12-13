<?php

namespace App\Modulos\Inventario\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Inventario\Backend\Modelos\Bodega;
use App\Modulos\Inventario\Backend\Modelos\Subbodega;
use Yajra\DataTables\Facades\DataTables;

class SubbodegaControlador extends Controller
{
    protected $route = 'cnfg-dotacion.subbodegas';

    protected $vista = 'inventario::subbodegas';

    protected $class = Subbodega::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Subbodega::join('BODEGAS', 'BODEGAS.BODE_ID', '=', 'SUBBODEGAS.BODE_ID')
            ->select([
                'SUBB_ID',
                'SUBB_NOMBRE',
                'BODEGAS.BODE_NOMBRE',
                'SUBB_OBSERVACIONES',
                'SUBB_CREADOPOR',
                'SUBB_MODIFICADOPOR',
            ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'SUBB_NOMBRE', ! $trash);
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

        return compact('arrBodegas') + ['route' => $this->route];
    }
}
