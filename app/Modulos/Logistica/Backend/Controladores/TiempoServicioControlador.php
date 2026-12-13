<?php

namespace App\Modulos\Logistica\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Models\Selector;
use App\Modulos\Logistica\Backend\Eventos\TiempoServicioSaved;
use App\Modulos\Logistica\Backend\Modelos\TiempoServicio;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Modulos\Personal\Backend\Modelos\Turno;
use App\Nucleo\Backend\Modelos\Empleador;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Yajra\DataTables\Facades\DataTables;

class TiempoServicioControlador extends Controller
{
    protected $route = 'gestion-operativa.tiemposservicios';

    protected $vista = 'logistica::tiempos-servicio';

    protected $class = TiempoServicio::class;

    public function __construct()
    {
        parent::__construct();
        // Auditoría 2026-12: guardar y leer tiempos por id solo pedían «auth»
        $this->middleware('permission:'.$this->nameClass.'-edit|'.$this->nameClass.'-create,web', ['only' => ['saveData']]);
        $this->middleware('permission:'.$this->nameClass.'-index,web', ['only' => ['readData']]);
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

        $query = TiempoServicio::join('EMPLEADORES', 'EMPLEADORES.EMPL_ID', '=', 'TIEMPOSSERVICIOS.EMPL_ID')
            ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'TIEMPOSSERVICIOS.TERC_ID')
            ->select([
                'TISE_ID',
                'EMPLEADORES.EMPL_NOMBRECOMERCIAL',
                'TERCEROS.TERC_IDENTIFICACION',
                'TISE_TURNO',
                'TISE_FECHAMEDICION',
                'TISE_INICIOJORNADA',
                'TISE_ANDEN',
                'TISE_VEHICULO',
                'TISE_PROCESO',
                'TISE_ORIGEN',
                'TISE_DESTINO',
                'TISE_FINJORNADA',
                'TISE_METRICA',
                'TISE_PROGRESO',
                'TISE_CALIFICACION',
                'TISE_CREADOPOR',
                'TISE_FECHACREADO',
                'TISE_MODIFICADOPOR',
                'TISE_FECHAMODIFICADO',
            ])->addSelectsText();

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'TISE_ID', ! $trash);
            }, false)
            ->setRowClass(function ($model) {
                return $model->TISE_CALIFICACION == 'OK' ? '' : 'danger';
            })
            ->make(true);
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrEmpleadores = model_to_array(Empleador::getEmpleadoresUser(), 'EMPL_NOMBRECOMERCIAL');
        // $arrGrupos = model_to_array(Grupo::class, 'GRUP_DESCRIPCION');
        $arrTurnos = array_values(model_to_array(Turno::class, 'TURN_CODIGO'));
        $arrOrigenes = getGlobalParameterToArray('ORIGENES_DESTINOS_FEMSA', 'NINGUNO');

        $tiempoLimite = (int) getGlobalParameter('META_MINUTOS_FEMSA', 60);

        $arrTerceros = Tercero::getArrSelect();

        $arrTiposProcesos = Selector::getOptions('TISE_TIPO_PROCESO');
        $arrTiposTransportes = Selector::getOptions('TISE_TIPO_TRANSPORTE');

        return compact('arrEmpleadores', 'arrTiposProcesos', 'arrTiposTransportes', 'arrTurnos', 'arrOrigenes', 'arrTerceros', 'tiempoLimite') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $tiempoServicio = TiempoServicio::findOrFail($id);

        return view($this->vista('edit'), compact('tiempoServicio') + $this->getArrays());
    }

    /**
     * Gestión de Control de Tiempos
     *
     * @return Response
     */
    public function create($trash = false)
    {
        return view($this->vista('create'), $this->getArrays());
    }

    public function saveData()
    {
        $data = request()->get('data');

        $code = 500;
        $msg = '';
        $id = [];

        // Procesar los datos recibidos
        foreach ($data as $row) {
            $existsRow = (str_contains($row['id'], '_'));
            $auxTiempoServ = ($existsRow) ? TiempoServicio::where('TISE_ID', explode('_', $row['id'])[1])->first() : null;
            $TERC_ID = ($existsRow) ? explode('_', $row['id'])[0] : $row['id'];

            $auxTiempoServAux = TiempoServicio::where('EMPL_ID', $row['company'])
                ->where('TERC_ID', $TERC_ID)
                ->where('TISE_TURNO', $row['turn'])
                ->where('TISE_ANDEN', $row['anden'])
                ->where('TISE_VEHICULO', $row['vehiculo'])
                ->where('TISE_FECHAMEDICION', $row['workDate'])
                ->where('TISE_INICIOJORNADA', $row['startTime'])
                ->first();

            $data = [
                'EMPL_ID' => $row['company'],
                'TERC_ID' => $TERC_ID,
                'TISE_TURNO' => $row['turn'],
                'TISE_FECHAMEDICION' => $row['workDate'],
                'TISE_INICIOJORNADA' => $row['startTime'],
                'TISE_ANDEN' => strtoupper($row['anden']),
                'TISE_VEHICULO' => strtoupper($row['vehiculo']),
                'TISE_PROCESO' => $row['proceso'],
                'TISE_TIPO_PROCESO' => $row['tipoproceso'],
                'TISE_TIPO_TRANSPORTE' => $row['tipotransporte'],
                'TISE_ORIGEN' => $row['origen'],
                'TISE_DESTINO' => $row['destino'],
                'TISE_FINJORNADA' => $row['stopTime'],
                'TISE_METRICA' => ($row['stopTime'] != null) ? str_replace(' mins', '', $row['timeDifference']) : null,
                'TISE_PROGRESO' => ($row['stopTime'] != null) ? round($row['progress'], 2) : null,
                'TISE_CALIFICACION' => ($row['stopTime'] != null) ? $row['calif'] : null,
            ];

            if (($existsRow && $auxTiempoServ) || $auxTiempoServAux) {
                $TISE_ID = (isset($auxTiempoServ->TISE_ID)) ? $auxTiempoServ->TISE_ID : $auxTiempoServAux->TISE_ID;

                $tiempoServicio = TiempoServicio::findOrFail($TISE_ID);
                $tiempoServicio->update($data);
                $code = 200;
                $msg = 'datos actualizados de forma correcta.';
                $id[] = $tiempoServicio->getKey();

            } elseif ($row['turn'] != '' && $row['anden'] != '' && $row['vehiculo'] != '' & $row['startTime'] != '') {

                $tiempoServicio = TiempoServicio::create($data);
                $code = 200;
                $msg = 'datos guardados de forma correcta.';
                $id[] = $tiempoServicio->getKey();

            }
        }

        try {
            event(new TiempoServicioSaved($tiempoServicio));
        } catch (\Exception $e) {
            \Log::error('Error al emitir evento de broadcasting: '.$e->getMessage());
        }

        return response()->json([
            'status' => 'OK',
            'data' => ['code' => $code, 'message' => $msg, 'id' => $id],
        ]);
    }

    public function readData($filter)
    {
        $query = TiempoServicio::join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'TIEMPOSSERVICIOS.TERC_ID')
            ->select([
                'TISE_ID',
                'EMPL_ID',
                'TERCEROS.TERC_ID',
                'TERCEROS.TERC_IDENTIFICACION',
                'TERCEROS.TERC_NOMBRE',
                'TISE_TURNO',
                'TISE_FECHAMEDICION',
                'TISE_INICIOJORNADA',
                'TISE_ANDEN',
                'TISE_VEHICULO',
                'TISE_PROCESO',
                'TISE_ORIGEN',
                'TISE_DESTINO',
                'TISE_FINJORNADA',
                'TISE_METRICA',
                'TISE_PROGRESO',
                'TISE_CALIFICACION',
                'TISE_TIPO_PROCESO',
                'TISE_TIPO_TRANSPORTE',
            ])
            ->orderByRaw('"TISE_FINJORNADA" IS NOT NULL') // Poner los NULL primero
            ->orderBy('TISE_FECHAMEDICION', 'asc')
            ->orderBy('TISE_INICIOJORNADA', 'asc');

        if ($filter === 'active') {
            $query->where(function (Builder $q) {
                $q->whereNull('TISE_FINJORNADA')
                    ->orWhere('TISE_FECHAMEDICION', Carbon::today());
            });
        } else {
            $query->where('TISE_FECHAMEDICION', $filter);
        }

        $result = response()->json($query->get()->toArray());

        return response()->json([
            'status' => 'OK',
            'data' => $result,
        ]);
    }
}
