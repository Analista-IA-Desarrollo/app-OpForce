<?php

namespace App\Modulos\Facturacion\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Facturacion\Backend\Modelos\Prefactura;
use App\Modulos\Facturacion\Backend\Modelos\PrefacturaLote;
use App\Modulos\Facturacion\Backend\Servicios\ServiciosPrefacturaServicio;
use App\Nucleo\Backend\Modelos\Cliente;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class PrefacturaLoteControlador extends Controller
{
    protected $route = 'prefacturacion.lotes';

    protected $vista = 'facturacion::prefacturacion.lotes';

    protected $class = PrefacturaLote::class;

    public function __construct()
    {
        $this->nameClass = 'prefactura';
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

        $query = PrefacturaLote::select([
            'PFLO_ID',
            'PFLO_FECHADESDE',
            'PFLO_FECHAHASTA',
            'PFLO_CREADOPOR',
        ])->withCount('prefacturas')
            ->withSum('prefacturas as prefacturas_sum_valorventa', 'PRFA_SUMVALORVENTA');

        return DataTables::eloquent($query)
            ->editColumn('prefacturas_sum_valorventa', '<span class="text-left">$ {{format_number($prefacturas_sum_valorventa)}}</span>')
            ->addColumn('action', function ($row) use ($trash) {
                return $this->buttonEdit($row).$this->buttonDelete($row, 'PFLO_ID', ! $trash);
            })
            ->rawColumns(['prefacturas_sum_valorventa', 'action'])
            ->make();
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($lote = null)
    {
        $arrClientes = model_to_array(Cliente::class, 'CLIE_NOMBRECOMERCIAL');

        if (isset($lote)) {
            // $fecha = $lote->PFLO_FECHADESDE->format('Y-m-d');
            $clientes = $lote->clientes->pluck('CLIE_ID');
        } else {
            $fecha = null;
            $clientes = collect();
        }

        return compact('clientes', 'arrClientes') + ['route' => $this->route];
    }

    /**
     * Retorna clientes y totales para el rango de fecha suministrado
     *
     * @return Response
     */
    public function search($id = 0)
    {
        $req = $this->getRequest();

        $validator = Validator::make($req, PrefacturaLote::rules($id) + [
            'clientes' => ['required', 'array'],
        ], [
            'PFLO_FECHADESDE.required' => 'Escriba la Fecha inicio del lote.',
            'PFLO_FECHADESDE.date' => 'La Fecha inicio no es una fecha válida.',
            'PFLO_FECHAHASTA.required' => 'Escriba la Fecha fin del lote.',
            'PFLO_FECHAHASTA.date' => 'La Fecha fin no es una fecha válida.',
            'PFLO_FECHAHASTA.after' => 'La Fecha fin debe ser posterior a la Fecha inicio.',
            'clientes.required' => 'Marque al menos un cliente.',
            'clientes.array' => 'Marque al menos un cliente.',
        ]);

        if ($validator->passes()) {
            $data = $this->getApuntamientos($req);

            $resp = count($data) > 0
                ? ['status' => 'OK', 'data' => $data, 'avisos' => $this->avisosServicios]
                : ['status' => 'ERR', 'msg' => 'No hay nada por facturar entre esas fechas para los clientes marcados: ni apuntamientos sin prefacturar ni servicios de bodega. Revise las fechas o los clientes.'];

            return response()->json($resp);
        } else {
            // Retornar un JSON con la misma estructura pero indicando errores
            return response()->json([
                'status' => 'ERR',
                'msg' => 'No se pudo consultar. Revise lo siguiente:',
                'errors' => $validator->errors(),
            ], 422); // Código HTTP 422 para errores de validación
        }
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $lote = PrefacturaLote::with([
            'prefacturas.cliente',
            'prefacturas.contrato',
            'clientes',
        ])->findOrFail($id);

        return view($this->vista('edit'), compact('lote') + $this->getArrays($lote));
    }

    /**
     * Funcion para sobrecarga y realizar funciones adicionales después de crear o modificar el modelo.
     * Ej: Crear relaciones.
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function afterSave($model, $data)
    {
        $apuntamientos = $this->getApuntamientos($data);

        foreach ($apuntamientos as $apunt) {
            // try {
            Prefactura::create([
                'PFLO_ID' => $model->PFLO_ID,
                'CLIE_ID' => $apunt->CLIE_ID,
                'CLCO_ID' => $apunt->CLCO_ID,
            ]);
            // } catch (\Exception $e) {
            //    Log::info('Apuntamientos modificados: ' . $countMod);
            // }
        }

        return $model;
    }

    /**
     * Al finalizar creación o actualización, redirige a la vista.
     *
     * @param  Model  $model
     * @return Response
     */
    protected function redirect($model, $route = null)
    {
        if (str_contains(url()->previous(), '/lotes/')) {
            return redirect()->route('prefacturacion.lotes.edit', $model->PFLO_ID)->send();
        } elseif (! isset($route)) {
            $route = $this->route.'.index';
        }

        return redirect()->route($route)->send();
    }

    /**
     * Obtener clientes y sus contratos que tienen apuntamientos en el rango de fecha
     *
     * @param  Model
     * @return Model $model
     */
    private function getApuntamientos($req)
    {
        $query = Apuntamiento::join('ORDENESRECURSOS as orre', 'orre.ORRE_ID', 'APUNTAMIENTOS.ORRE_ID')
            ->join('ORDENESSERVICIOS as orse', 'orse.ORSE_ID', 'orre.ORSE_ID')
            ->join('CLIENTES as c', 'c.CLIE_ID', 'orse.CLIE_ID')
            ->leftJoin('CLIENTESCONTRATOS as cc', 'cc.CLCO_ID', 'orse.CLCO_ID')
            ->whereBetween('APUN_FECHA', [$req['PFLO_FECHADESDE'], $req['PFLO_FECHAHASTA']])
            ->whereIn('c.CLIE_ID', $req['clientes'])
            ->whereNull('PRFA_ID') // No debe tener prefactura
            ->select([
                'c.CLIE_ID',
                'c.CLIE_NOMBRECOMERCIAL as cliente',
                'cc.CLCO_ID',
                'cc.CLCO_CODIGO as contrato',
                \DB::raw('count(*) as count'),
                \DB::raw('sum("APUN_VALORVENTA") as total'),
            ])
            ->groupBy([
                'c.CLIE_ID',
                'cliente',
                'cc.CLCO_ID',
                'contrato',
            ])
            ->havingRaw('sum("APUN_VALORVENTA") > 0');

        return $this->conServicios($query->get(), $req);
    }

    /**
     * Suma los servicios de otros módulos (bodega de Indega) por cliente, sin contrato: van en la misma prefactura
     * que los apuntamientos sin contrato de ese cliente, o en una prefactura propia si no tiene apuntamientos.
     */
    /** Avisos de los servicios de bodega de la última consulta (lo que no se cobra y por qué). */
    private array $avisosServicios = [];

    private function conServicios($filas, $req)
    {
        $servicios = ServiciosPrefacturaServicio::porFacturar((array) $req['clientes'], $req['PFLO_FECHADESDE'], $req['PFLO_FECHAHASTA']);
        $this->avisosServicios = $servicios['avisos'];
        $totales = ServiciosPrefacturaServicio::totalesPorCliente($servicios['lineas']);
        if (! $totales) {
            return $filas;
        }
        $nombres = Cliente::whereIn('CLIE_ID', array_keys($totales))->pluck('CLIE_NOMBRECOMERCIAL', 'CLIE_ID');
        foreach ($totales as $clieId => $t) {
            $fila = $filas->first(fn ($f) => (int) $f->CLIE_ID === $clieId && $f->CLCO_ID === null);
            if (! $fila) {
                $fila = (object) ['CLIE_ID' => $clieId, 'cliente' => $nombres[$clieId] ?? $clieId, 'CLCO_ID' => null, 'contrato' => null, 'count' => 0, 'total' => 0];
                $filas->push($fila);
            }
            $fila->count = (int) $fila->count + $t['count'];
            $fila->total = round((float) $fila->total + $t['total'], 2);
            $fila->detalle = 'Incluye servicios de bodega: $ '.number_format($t['total'], 0, ',', '.');
        }

        return $filas->values();
    }
}
