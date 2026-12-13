<?php

namespace App\Modulos\Transporte\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Modulos\Personal\Backend\Modelos\Turno;
use App\Modulos\Transporte\Backend\Modelos\TransporteSecundario;
use App\Modulos\Transporte\Backend\Servicios\CargueT2\CargueT2Servicio;
use App\Nucleo\Backend\Modelos\Empleador;
use Yajra\DataTables\Facades\DataTables;

class TransporteSecundarioControlador extends Controller
{
    protected $route = 'gestion-operativa.transportessecundarios';

    protected $vista = 'transporte::servicios';

    protected $class = TransporteSecundario::class;

    public function __construct()
    {
        parent::__construct();
        $this->middleware('permission:'.$this->nameClass.'-delete', ['only' => ['destroy', 'destroyModelAjax']]);
        // Auditoría 2026-12: cargar, reiniciar el día y limpiar rutas solo pedían «auth»
        $this->middleware('permission:'.$this->nameClass.'-index,web', ['only' => ['load']]);
        $this->middleware('permission:'.$this->nameClass.'-edit|'.$this->nameClass.'-create,web', ['only' => ['reiniciar', 'limpiarRuta']]);
        // Versión anterior del Control de rutas (control-anterior): mismos permisos que la pantalla nueva.
        $this->middleware('permission:'.$this->nameClass.'-index|'.$this->nameClass.'-edit,web', ['only' => ['control']]);
    }

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $model = new $this->class;

        $query = TransporteSecundario::select([
            'TRSE_ID',
            'TRSE_RUTA',
            'TRSE_ANDEN',
            'TRSE_FECHA_INICIO',
            'TRSE_FECHA_FIN',
            'TRSE_CREADOPOR',
            'TRSE_FECHACREADO',
            'TRSE_MODIFICADOPOR',
            'TRSE_FECHAMODIFICADO',
        ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) {
                return $this->buttonEdit($row).
                        $this->buttonDelete($row, 'TRSE_ID', false);
            })
            ->make(true);
    }

    /**
     * Muestra una lista de los registros con softDelete apagado.
     *
     * @return Response
     */
    public function index($trash = true)
    {
        return view($this->vista('index'), ['route' => $this->route, 'trash' => $trash]);
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrEmpleadores = model_to_array(Empleador::class, 'EMPL_NOMBRECOMERCIAL');
        $arrTurnos = array_values(model_to_array(Turno::class, 'TURN_CODIGO'));
        $arrOrigenes = getGlobalParameterToArray('ORIGENES_DESTINOS_FEMSA', 'NINGUNO');

        $column = expression_concat(['TERC_IDENTIFICACION', 'TERC_NOMBRE'], 'TERCERO', null, ' - ');
        $filters = [['TERC_ACTIVO', true]];
        $arrTerceros = model_to_array(Tercero::class, $column, $filters);

        return compact('arrEmpleadores', 'arrTurnos', 'arrOrigenes', 'arrTerceros') + parent::getArrays();
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $t2 = TransporteSecundario::findOrFail($id);

        return view($this->vista('edit'), compact('t2') + $this->getArrays());
    }

    /**
     * Carga varias rutas para cada andén mediante Excel.
     *
     * @return Response
     */
    public function load()
    {
        $data = $this->getRequest(['except' => ['#', 'row', 'only_update', 'force_create', '_token']]);

        $fail = false;
        $code = 200;
        $msg = '';
        $id = [];

        if (! count($data)) {
            return response()->json([
                'status' => 'ERR',
                'alerts' => $msg,
                'msg' => 'No se recibieron datos.',
                'csrfToken' => csrf_token(),
            ]);
        }

        // Procesar los datos recibidos
        foreach ($data as $anden => $ruta) {
            $data = [
                'TRSE_RUTA' => $ruta,
                'TRSE_ANDEN' => $anden,
                'TRSE_FECHA_CARGUE' => today(),
            ];

            $validator = $this->validateRules($data);

            if ($validator->passes()) {
                $t2 = TransporteSecundario::create($data);
                $msg .= 'Ruta '.$ruta.' registrada exitosamente. ';
                $id[] = $t2->getKey();
            } else {
                $fail = true;
                $msg .= 'Ruta '.$ruta.' no guardada ('.$validator->errors()->first().'). ';
            }
        }

        return response()->json([
            'status' => $fail ? 'ERR' : 'OK',
            'alerts' => $msg,
            'msg' => $msg,
            'id' => $id,
            'csrfToken' => csrf_token(),
        ]);
    }

    /**
     * Versión anterior del Control de rutas (ruta «control-anterior»). La pantalla de hoy es
     * CargueT2Controlador@pantalla (ruta «control»). Ya no vacía el tablero de 14:00 a 18:01.
     *
     * @return Response
     */
    public function control()
    {
        $fecha = convert_to_date(request()->get('fecha')) ?? today(); // SE CAMBIO 24/06/2026

        $t2 = $this->getDataControl($fecha);

        $stats = $this->getStats($t2);

        $monitor = $this->getMonitorData($fecha);

        $esperado = $this->getExpectedProgress(
            $monitor['total']
        );

        $cumple =
            $monitor['ptgDespachadas']
            >=
            $esperado['porcentaje'];

        $fecha = $fecha->format('Y-m-d');

        return view($this->vista('control'),
            compact(
                'fecha',
                't2',
                'stats',
                'monitor',
                'esperado',
                'cumple'
            )
            + $this->getArrays()
        );
    }

    /**
     * @param  int  $id
     * @return Response
     */
    public function getDataControl($fecha)
    {
        /* $t2 = TransporteSecundario::whereDate('TRSE_FECHA_CARGUE', $fecha)
             ->orderBy('TRSE_ANDEN')
             ->orderBy('TRSE_ID', 'asc')
             ->orderBy('TRSE_FECHA_FIN', 'desc')
             ->orderBy('TRSE_FECHA_INICIO')
             ->get()
             ->groupBy('TRSE_ANDEN');

         return $t2;*/

        return TransporteSecundario::whereDate('TRSE_FECHA_CARGUE', $fecha)
            ->orderBy('TRSE_ANDEN')
            ->orderBy('TRSE_ID', 'asc')
            ->orderBy('TRSE_FECHA_FIN', 'desc')
            ->orderBy('TRSE_FECHA_INICIO')
            ->get()
            ->groupBy('TRSE_ANDEN');
    }

    /**
     * Realiza el cálculo de las estadísticas de cada andén.
     *
     * @param  Collect <TransporteSecundario>  $groupRutas
     */
    private function getStats($groupRutas): array
    {
        // Obtener la cantidad máxima de elementos en los grupos
        $stats = [
            'maxGroupRutas' => 0, // Inicia el máximo como 0
            'andenes' => [],
        ];
        foreach ($groupRutas as $anden => $rutas) {
            $count = $rutas->count();
            $finalizadas = $rutas->filter(fn ($ruta) => $ruta->TRSE_FECHA_FIN !== null)->count();

            $stats['maxGroupRutas'] = max($stats['maxGroupRutas'], $count);

            $stats['andenes'][$anden] = [
                'ptg' => $count > 0 ? ($finalizadas / $count) * 100 : 0, // Manejo de divisiones por 0
                'count' => $count,
                'finished' => $finalizadas,
            ];
        }

        return $stats;
    }

    private function getMonitorData($fecha): array // SE AGREGO ESTO 24/06/2026
    {

        $rutas = TransporteSecundario::whereDate(
            'TRSE_FECHA_CARGUE',
            $fecha
        )->get();

        $total = $rutas->count();

        $despachadas = $rutas
            ->whereNotNull('TRSE_FECHA_FIN')
            ->count();

        $proceso = $rutas
            ->filter(function ($r) {
                return ! empty($r->TRSE_FECHA_INICIO)
                    && empty($r->TRSE_FECHA_FIN);
            })
            ->count();

        $sinIniciar = $rutas
            ->whereNull('TRSE_FECHA_INICIO')
            ->count();

        return [
            'total' => $total,
            'despachadas' => $despachadas,
            'proceso' => $proceso,
            'sinIniciar' => $sinIniciar,

            'ptgDespachadas' => $total > 0 ? round(($despachadas / $total) * 100, 1) : 0,

            'ptgProceso' => $total > 0 ? round(($proceso / $total) * 100, 1) : 0,

            'ptgSinIniciar' => $total > 0 ? round(($sinIniciar / $total) * 100, 1) : 0,
        ];
    }

    private function getExpectedProgress($totalRutas): array // SE AGREGO ESTO 24/06/2026
    {
        $now = now();

        $inicio = $now->copy()->setTime(22, 0);

        if ($now->hour < 6) {
            $inicio->subDay();
        }

        $fin = $inicio->copy()->addHours(8);

        if ($now <= $inicio) {
            $porcentajeEsperado = 0;
        } elseif ($now >= $fin) {
            $porcentajeEsperado = 100;
        } else {

            $totalMinutos =
                $inicio->diffInMinutes($fin);

            $transcurridos =
                $inicio->diffInMinutes($now);

            $porcentajeEsperado =
                ($transcurridos / $totalMinutos) * 100;
        }

        return [
            'porcentaje' => round($porcentajeEsperado, 1),

            'rutasEsperadas' => round(
                ($porcentajeEsperado / 100) * $totalRutas,
                1
            ),
        ];
    }

    // El «truco» de vaciar el tablero de 14:00 a 18:01 (tableroDebeEstarVacio) se quitó en dic-2026:
    // el día se crea solo desde la configuración base del Cargue T2 y la fecha la da el selector.

    /**
     * Al finalizar creación o actualización, redirige a la vista.
     *
     * @param  Model  $model
     * @return Response
     */
    protected function redirect($model, $route = null)
    {
        if (request()->has('TRSE_FECHA_FIN')) {
            // $route = $this->route.'.control';

            return redirect()->back()->send();
        }

        return parent::redirect($model, $route);
    }

    /**
     * Reinicia la operación del día.
     *
     * Mantiene las rutas cargadas...
     */
    public function reiniciar()
    {
        $fecha = convert_to_date(request('fecha')) ?? today();

        // Pasa por el servicio del Cargue T2 para que quede en el historial.
        CargueT2Servicio::reiniciar($fecha->format('Y-m-d'));

        return response()->json([
            'status' => 'OK',
            'msg' => 'Operación reiniciada correctamente.',
        ]);
    }

    /**
     * Limpia una ruta individual.
     *
     * @param  int  $id
     * @return Response
     */
    public function limpiarRuta($id)
    {
        $ruta = TransporteSecundario::findOrFail($id);

        // Pasa por el servicio del Cargue T2 para que quede en el historial.
        CargueT2Servicio::limpiarRuta($ruta->TRSE_FECHA_CARGUE->format('Y-m-d'), $ruta->TRSE_RUTA);

        return response()->json([
            'status' => 'OK',
            'msg' => 'La ruta fue limpiada correctamente.',
            'reload' => true,
        ]);

    }

    /**
     * Elimina un registro en la base de datos. Con softDelete apagado.
     *
     * @param  int  $id
     * @param  bool  $softDelete
     * @param  string  $redirect
     * @return Response
     */
    protected function destroyModel($id, $softDelete = false, $redirect = null)
    {
        $softDelete = false;
        parent::destroyModel($id, $softDelete, $redirect);
    }
}
