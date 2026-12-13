<?php

namespace App\Modulos\Personal\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Facturacion\Backend\Modelos\ClienteContrato;
use App\Modulos\Personal\Backend\Modelos\TarifaTercero;
use App\Modulos\Personal\Backend\Modelos\TarifaTerceroCliente;
use App\Modulos\Personal\Backend\Modelos\TarifaTerceroGrupo;
use App\Nucleo\Backend\Modelos\Cliente;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;

class TarifaTerceroControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.tarifasterceros';

    protected $vista = 'personal::tarifas-terceros';

    protected $class = TarifaTerceroGrupo::class;

    public function __construct()
    {
        $this->nameClass = 'tarifatercero';
        parent::__construct();
        // Auditoría 2026-12: show y getTarifas solo tenían «auth». getTarifas lo usa también el
        // formulario de Apuntamientos (Agrícola), por eso admite sus permisos de crear/editar.
        $this->middleware('permission:tarifatercero-index,web', ['only' => ['show']]);
        $this->middleware('permission:tarifatercero-index|apuntamiento-create|apuntamiento-edit,web', ['only' => ['getTarifas']]);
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

        $query = TarifaTerceroGrupo::select([
            'TATG_ID',
            'TATG_CODIGO',
            'TATG_OBSERVACIONES',
            'TATG_CREADOPOR',
            'TATG_FECHACREADO',
            'TATG_MODIFICADOPOR',
            \DB::raw('CASE WHEN "TATG_MODIFICADOPOR" IS NULL THEN NULL ELSE "TATG_FECHAMODIFICADO" END as "TATG_FECHAMODIFICADO"'),
        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return parent::buttonShow($row).
                    ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                    $this->buttonDelete($row, 'TATG_CODIGO', ! $trash);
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
     * Vista para mostrar el modelo
     *
     * @return View
     */
    public function show($id)
    {
        $tarifaGrupo = TarifaTerceroGrupo::with([
            'tarifas',
            'tarifasclientes',
            'tarifasclientes.cliente',
            'tarifasclientes.contrato',
        ])->findOrFail($id);

        $arrClientes = model_to_array(Cliente::class, 'CLIE_NOMBRECOMERCIAL');
        $arrContratos = model_to_array(ClienteContrato::class, 'CLCO_CODIGO');
        $arrJornadas = TarifaTercero::TIPOSJORNADA;

        return view($this->vista('show'), compact('tarifaGrupo', 'arrClientes', 'arrContratos', 'arrJornadas') + $this->getArrays());
    }

    /**
     * Obtiene los datos recibidos por request, convierte a mayúsculas y elimina los input vacíos
     *
     * @return array
     */
    protected function getRequest($opts = [])
    {
        $data = parent::getRequest($opts);

        if (isset($data['model'])) {
            $this->class = match ($data['model']) {
                'CLIENTE' => TarifaTerceroCliente::class,
                'TARIFA' => TarifaTercero::class,
            };
        }
        if (! isset($data['CLCO_ID'])) {
            $data['CLCO_ID'] = null;
        }

        return $data;
    }

    /**
     * Retorna json con la lista de tarifas de tercero para el cliente.
     *
     * @param  string  $fecha
     * @param  int  $clienteId
     * @param  int  $contratoId
     * @return Response
     */
    public function getTarifas($fecha, $clienteId, $contratoId = null)
    {
        $fecha = Carbon::parse($fecha);
        $jornada = getTypeDay($fecha);
        $arrTarifaTerceroCl = TarifaTercero::getTarifas($clienteId, $contratoId, $jornada);

        return response()->json([
            'status' => 'OK',
            'data' => $arrTarifaTerceroCl,
        ]);
    }
}
