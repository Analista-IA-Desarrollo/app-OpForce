<?php

namespace App\Modulos\Facturacion\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Agricola\Backend\Modelos\Recurso;
use App\Modulos\Agricola\Backend\Modelos\Servicio;
use App\Modulos\Facturacion\Backend\Modelos\ClienteContrato;
use App\Modulos\Facturacion\Backend\Modelos\Tarifa;
use App\Modulos\Personal\Backend\Modelos\Cargo;
use App\Nucleo\Backend\Modelos\Cliente;
use App\Nucleo\Backend\Modelos\UnidadMedida;
use App\Nucleo\Backend\Modelos\Zona;
use Yajra\DataTables\Facades\DataTables;

class TarifaControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.tarifas';

    protected $vista = 'facturacion::tarifas';

    protected $class = Tarifa::class;

    public function __construct()
    {
        parent::__construct();
        $this->middleware('permission:'.$this->nameClass.'-delete', ['only' => ['destroy', 'destroyModelAjax']]);
    }

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $model = new $this->class;

        $query = Tarifa::leftJoin('CARGOS', 'CARGOS.CARG_ID', '=', 'TARIFAS.CARG_ID')
            ->leftJoin('RECURSOS', 'RECURSOS.RECU_ID', '=', 'TARIFAS.RECU_ID')
            ->join('CLIENTES', 'CLIENTES.CLIE_ID', '=', 'TARIFAS.CLIE_ID')
            ->leftJoin('CLIENTESCONTRATOS', 'CLIENTESCONTRATOS.CLCO_ID', '=', 'TARIFAS.CLCO_ID')
            ->join('UNIDADES_MEDIDA', 'UNIDADES_MEDIDA.UNME_ID', '=', 'TARIFAS.UNME_ID')
            ->leftJoin('ZONAS', 'ZONAS.ZONA_ID', '=', 'TARIFAS.ZONA_ID')
            ->join('SERVICIOS', 'SERVICIOS.SERV_ID', '=', 'TARIFAS.SERV_ID')
            ->select([
                'TARI_ID',
                'CARGOS.CARG_DESCRIPCION',
                'RECURSOS.RECU_DESCRIPCION',
                'RECURSOS.RECU_TIPO',
                'CLIENTES.CLIE_RAZONSOCIAL',
                'CLIENTESCONTRATOS.CLCO_CODIGO',
                'UNIDADES_MEDIDA.UNME_DESCRIPCION',
                'ZONAS.ZONA_DESCRIPCION',
                'SERVICIOS.SERV_DESCRIPCION',
                'TARI_UNIDAD',
                'TARI_VALOREMPLEADO',
                'TARI_VALORCOSTO',
                'TARI_VALORVENTA',
                'TARI_CREADOPOR',
                'TARI_FECHACREADO',
                'TARI_MODIFICADOPOR',
                'TARI_FECHAMODIFICADO',
            ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) {
                return parent::buttonEdit($row).
                        $this->buttonDelete($row, 'TARI_ID', false);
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
        $arrCargos = model_to_array(Cargo::class, 'CARG_DESCRIPCION');

        $arrRecursos = [];
        foreach (model_to_array(Recurso::class, ['RECU_TIPO', 'RECU_DESCRIPCION']) as $i => $value) {
            $key = explode('-', $value['RECU_TIPO']);
            $arrRecursos[$key[0]][$i] = $value['RECU_DESCRIPCION'];
        }

        $arrClientes = model_to_array(Cliente::class, 'CLIE_RAZONSOCIAL');
        $arrContrato = model_to_array(ClienteContrato::class, 'CLCO_CODIGO', [['CLIE_ID', isset($model) ? $model->CLIE_ID : 0]]);

        $arrUnidades = model_to_array(UnidadMedida::class, 'UNME_DESCRIPCION');
        $arrZonas = model_to_array(Zona::class, 'ZONA_DESCRIPCION', [['CLIE_ID', isset($model) ? $model->CLIE_ID : 0]]);
        $arrServicios = model_to_array(Servicio::class, 'SERV_DESCRIPCION');

        return compact('arrCargos', 'arrRecursos', 'arrClientes', 'arrContrato', 'arrUnidades', 'arrZonas', 'arrServicios') + ['route' => $this->route];
    }

    /**
     * Elimina un registro de la base de datos. Con softDelete apagado
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
        parent::destroyModel($id, $softDelete = false);
    }
}
