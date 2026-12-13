<?php

namespace App\Modulos\Facturacion\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Facturacion\Backend\Modelos\ClienteContrato;
use App\Nucleo\Backend\Modelos\Cliente;
use Yajra\DataTables\Facades\DataTables;

class ClienteContratoControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.clientescontratos';

    protected $vista = 'facturacion::contratos';

    protected $class = ClienteContrato::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = ClienteContrato::join('CLIENTES', 'CLIENTES.CLIE_ID', '=', 'CLIENTESCONTRATOS.CLIE_ID')
            ->select([
                'CLCO_ID',
                'CLIENTES.CLIE_NOMBRECOMERCIAL',
                'CLCO_CODIGO',
                'CLCO_FECHACELEBRACION',
                'CLCO_FECHAINICIO',
                'CLCO_FECHAFIN',
                'CLCO_OBSERVACIONES',
                'CLCO_CREADOPOR',
                'CLCO_FECHACREADO',
                'CLCO_MODIFICADOPOR',
                \DB::raw('CASE WHEN "CLCO_MODIFICADOPOR" IS NULL THEN NULL ELSE "CLCO_FECHAMODIFICADO" END as "CLCO_FECHAMODIFICADO"'),
            ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'CLCO_CODIGO', ! $trash);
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
        $arrClientes = model_to_array(Cliente::class, 'CLIE_RAZONSOCIAL');

        return compact('arrClientes') + ['route' => $this->route];
    }
}
