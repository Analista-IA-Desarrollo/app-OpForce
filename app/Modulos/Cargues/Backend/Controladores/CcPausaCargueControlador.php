<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcCargue;
use App\Modulos\Cargues\Backend\Modelos\CcCargueAuxiliar;
use App\Modulos\Cargues\Backend\Modelos\CcPausaCargue;
use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcVehiculo;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;

class CcPausaCargueControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.pausas-cargues';

    protected $vista = 'cargues::pausas-cargues';

    protected $class = CcPausaCargue::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $arrVehiPorCargue = CcCargue::pluck(
            'VEHI_ID',
            'CARG_ID'
        )->toArray();

        $arrTerceroPorCargue = CcCargue::pluck(
            'TERC_ID',
            'CARG_ID'
        )->toArray();

        $arrVehiculos = CcVehiculo::pluck(
            'VEHI_PLACA',
            'VEHI_ID'
        )->toArray();

        $arrTerceros = Tercero::pluck(
            'TERC_NOMBRE',
            'TERC_ID'
        )->toArray();

        $arrPlantas = CcPlanta::pluck(
            'PLNT_NOMBRE',
            'PLNT_ID'
        )->toArray();

        $arrPlantaPorVehiculo = CcVehiculo::pluck(
            'PLNT_ID',
            'VEHI_ID'
        )->toArray();

        $arrAuxiliaresPorCargue = CcCargueAuxiliar::where(
            'CAUX_ESTADO',
            'ACTIVO'
        )->get()->groupBy('CARG_ID');

        $query = CcPausaCargue::select([
            'CPAU_ID',
            'CARG_ID',
            'VEHI_ID',
            'CPAU_FECHAHORAINICIO',
            'CPAU_FECHAHORAFIN',
            'CPAU_MINUTOS',
            'CPAU_CAUSA',
            'CPAU_OBSERVACIONES',
            'CPAU_ERRORCARGUE',
            'CPAU_CREADOPOR',
            'CPAU_FECHACREADO',
            'CPAU_MODIFICADOPOR',
            'CPAU_FECHAMODIFICADO',

        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        PlantaAccessServicio::aplicarEnQueryPorCargueOVacio($query);

        return DataTables::eloquent($query)

    // Cargue
            ->editColumn('CARG_ID', function ($row) {
                return $row->CARG_ID;
            })

   // Vehículo
            ->addColumn('VEHICULO', function ($row) use (
                $arrVehiPorCargue,
                $arrVehiculos
            ) {
                /*
     * Pausa manual:
     * utiliza directamente el VEHI_ID guardado en la pausa.
     */
                $vehiculoId = $row->VEHI_ID;

                /*
     * Pausa creada desde el Monitor:
     * conserva la lógica actual basada en CARG_ID.
     */
                if (! $vehiculoId && $row->CARG_ID) {
                    $vehiculoId = $arrVehiPorCargue[$row->CARG_ID] ?? null;
                }

                return $arrVehiculos[$vehiculoId] ?? '-';
            })

    // Planta
            ->addColumn('PLANTA', function ($row) use (
                $arrVehiPorCargue,
                $arrPlantaPorVehiculo,
                $arrPlantas
            ) {
                /*
     * Pausa manual:
     * toma directamente el vehículo de la pausa.
     */
                $vehiculoId = $row->VEHI_ID;

                /*
     * Pausa del Monitor:
     * conserva la lógica actual basada en el cargue.
     */
                if (! $vehiculoId && $row->CARG_ID) {
                    $vehiculoId = $arrVehiPorCargue[$row->CARG_ID] ?? null;
                }

                if (! $vehiculoId) {
                    return '-';
                }

                $plantaId = $arrPlantaPorVehiculo[$vehiculoId] ?? null;

                return $arrPlantas[$plantaId] ?? '-';
            })

    // Responsable
            ->addColumn('RESPONSABLE', function ($row) use (
                $arrTerceroPorCargue,
                $arrTerceros
            ) {
                $terceroId = $arrTerceroPorCargue[$row->CARG_ID] ?? null;

                if (! $terceroId) {
                    return '-';
                }

                return $arrTerceros[$terceroId] ?? '-';
            })

    // Auxiliares
            ->addColumn('AUXILIARES', function ($row) use (
                $arrAuxiliaresPorCargue,
                $arrTerceros
            ) {
                $auxiliares = $arrAuxiliaresPorCargue[$row->CARG_ID] ?? collect();

                if ($auxiliares->isEmpty()) {
                    return '-';
                }

                return $auxiliares
                    ->pluck('TERC_ID')
                    ->map(function ($terceroId) use ($arrTerceros) {
                        return $arrTerceros[$terceroId] ?? null;
                    })
                    ->filter()
                    ->implode(', ');
            })
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash
                    ? parent::buttonRestore($row, $model)
                    : parent::buttonEdit($row))
                    .$this->buttonDelete($row, 'CPAU_ID', ! $trash);
            }, false)
            ->make(true);

    }

    /**
     * Inicia una pausa para un cargue.
     *
     * @return JsonResponse
     */
    public function pausar(Request $request)
    {
        $request->validate([
            'CARG_ID' => ['required', 'numeric'],
            'CPAU_CAUSA' => ['required', 'string', 'max:100'],
            'CPAU_OBSERVACIONES' => ['nullable', 'string', 'max:300'],
        ]);

        $causasPermitidas = array_values(array_unique(array_merge(
            ...array_values(self::causasPausaAgrupadas())
        )));

        if (! in_array($request->CPAU_CAUSA, $causasPermitidas, true)) {
            return response()->json([
                'ok' => false,
                'message' => 'La causa seleccionada no es válida.',
            ], 422);
        }

        $cargue = CcCargue::find($request->CARG_ID);

        if (! $cargue) {
            return response()->json([
                'ok' => false,
                'message' => 'El cargue no existe.',
            ], 404);
        }

        if (! PlantaAccessServicio::puedeVerMuelle($cargue->MUEL_ID)) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes permiso para este cargue.',
            ], 403);
        }

        /*
         * El cargue debe haber iniciado.
         */
        if (! $cargue->CARG_HORAINICIOCARGUE) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede pausar un cargue que todavía no ha iniciado.',
            ], 422);
        }

        /*
         * Un cargue finalizado no puede pausarse.
         */
        if ($cargue->CARG_HORAFINCARGUE) {

            $ahora = Carbon::now();

            $finCargue = Carbon::parse(
                $cargue->CARG_HORAFINCARGUE
            );

            if ($ahora->gte($finCargue)) {

                return response()->json([
                    'ok' => false,
                    'message' => 'No se puede pausar un cargue que ya finalizó.',
                ], 422);

            }
        }
        /*
         * Verificar que no exista una pausa abierta.
         */
        $pausaActiva = CcPausaCargue::where('CARG_ID', $cargue->CARG_ID)
            ->whereNull('CPAU_FECHAHORAFIN')
            ->first();

        if ($pausaActiva) {
            return response()->json([
                'ok' => false,
                'message' => 'El cargue ya tiene una pausa activa.',
            ], 422);
        }

        /*
         * Registrar inicio de la pausa.
         */
        $ahora = Carbon::now();

        $pausa = CcPausaCargue::create([
            'CARG_ID' => $cargue->CARG_ID,
            'CPAU_FECHAHORAINICIO' => $ahora,
            'CPAU_FECHAHORAFIN' => null,
            'CPAU_MINUTOS' => null,
            'CPAU_CAUSA' => $request->CPAU_CAUSA,
            'CPAU_OBSERVACIONES' => $request->CPAU_OBSERVACIONES,
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'El cargue fue pausado correctamente.',
            'pausa' => [
                'CPAU_ID' => $pausa->CPAU_ID,
                'CARG_ID' => $pausa->CARG_ID,
                'CPAU_CAUSA' => $pausa->CPAU_CAUSA,
                'CPAU_FECHAHORAINICIO' => $pausa->CPAU_FECHAHORAINICIO,
            ],
        ]);
    }

    /**
     * Finaliza la pausa activa de un cargue.
     *
     * @return JsonResponse
     */
    public function reanudar(Request $request)
    {
        $request->validate([
            'CARG_ID' => ['required', 'numeric'],
        ]);

        $cargue = CcCargue::find($request->CARG_ID);

        if (! $cargue) {
            return response()->json([
                'ok' => false,
                'message' => 'El cargue no existe.',
            ], 404);
        }

        if (! PlantaAccessServicio::puedeVerMuelle($cargue->MUEL_ID)) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes permiso para este cargue.',
            ], 403);
        }

        /*
         * Buscar la pausa actualmente abierta.
         */
        $pausa = CcPausaCargue::where('CARG_ID', $cargue->CARG_ID)
            ->whereNull('CPAU_FECHAHORAFIN')
            ->orderByDesc('CPAU_FECHAHORAINICIO')
            ->first();

        if (! $pausa) {
            return response()->json([
                'ok' => false,
                'message' => 'El cargue no tiene una pausa activa.',
            ], 422);
        }

        $inicio = Carbon::parse($pausa->CPAU_FECHAHORAINICIO);
        $fin = Carbon::now();

        if ($fin->lt($inicio)) {
            return response()->json([
                'ok' => false,
                'message' => 'La hora de reanudación no puede ser anterior al inicio de la pausa.',
            ], 422);
        }

        $minutos = (int) round(
            $inicio->diffInSeconds($fin) / 60
        );

        $pausa->CPAU_FECHAHORAFIN = $fin;
        $pausa->CPAU_MINUTOS = $minutos;
        $pausa->save();

        return response()->json([
            'ok' => true,
            'message' => 'El cargue fue reanudado correctamente.',
            'pausa' => [
                'CPAU_ID' => $pausa->CPAU_ID,
                'CARG_ID' => $pausa->CARG_ID,
                'CPAU_CAUSA' => $pausa->CPAU_CAUSA,
                'CPAU_FECHAHORAINICIO' => $pausa->CPAU_FECHAHORAINICIO,
                'CPAU_FECHAHORAFIN' => $pausa->CPAU_FECHAHORAFIN,
                'CPAU_MINUTOS' => $pausa->CPAU_MINUTOS,
            ],
        ]);
    }

    /**
     * Construye arrays para usarlos en los selects.
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrCargues = CcCargue::get()
            ->pluck('CARG_ID', 'CARG_ID')
            ->toArray();

        $arrVehiculos = CcVehiculo::orderBy('VEHI_PLACA')
            ->pluck('VEHI_PLACA', 'VEHI_ID')
            ->toArray();

        $arrCausasPausa = self::causasPausaAgrupadas();

        return compact('arrCargues', 'arrVehiculos', 'arrCausasPausa')
            + ['route' => $this->route];
    }

    /**
     * Lista de causas de pausa, agrupada igual que en el Monitor
     * (Causa del tiempo muerto / Tiempo Stand By), para usarla tanto
     * en el <select> del formulario como en la validación del AJAX
     * del Monitor.
     *
     * @return array
     */
    protected static function causasPausaAgrupadas()
    {
        return [
            'Causa del tiempo muerto' => [
                'Reproceso en cargue' => 'Reproceso en cargue',
                'Falla mecánica equipos' => 'Falla mecánica equipos',
                'Problema en báscula' => 'Problema en báscula',
                'Problema logístico' => 'Problema logístico',
                'Espera de vehículo' => 'Espera de vehículo',
                'Descanso programado Sanimax' => 'Descanso programado Sanimax',
                'Otro' => 'Otro',
            ],
            'Tiempo Stand By' => [
                'Clima (lluvia)' => 'Clima (lluvia)',
                'Disponibilidad de equipos' => 'Disponibilidad de equipos',
                'Falla de Programación' => 'Falla de Programación',
                'Daño Locativo' => 'Daño Locativo',
                'Otro' => 'Otro',
            ],
        ];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $pausacargue = CcPausaCargue::findOrFail($id);

        abort_unless($this->puedeVerCargueOVacio($pausacargue->CARG_ID), 403, 'No tienes permiso para ver/editar este registro.');

        return view($this->vista('edit'), compact('pausacargue') + $this->getArrays());
    }

    public function store()
    {
        abort_unless($this->puedeVerCargueOVacio(request()->input('CARG_ID')), 403, 'No tienes permiso para crear registros en ese cargue.');

        return parent::store();
    }

    public function update($id)
    {
        $pausacargue = CcPausaCargue::findOrFail($id);

        abort_unless($this->puedeVerCargueOVacio($pausacargue->CARG_ID), 403, 'No tienes permiso para editar este registro.');
        abort_unless($this->puedeVerCargueOVacio(request()->input('CARG_ID')), 403, 'No tienes permiso para mover este registro.');

        return parent::update($id);
    }

    public function destroy($id)
    {
        $pausacargue = CcPausaCargue::findOrFail($id);

        abort_unless($this->puedeVerCargueOVacio($pausacargue->CARG_ID), 403, 'No tienes permiso para eliminar este registro.');

        return parent::destroy($id);
    }

    /**
     * Igual que PlantaAccessService::puedeVerCargue(), pero permite
     * siempre una Pausa de Cargue SIN Cargue asociado (CARG_ID vacio),
     * ya que el sistema permite registrar Pausas manuales cuando aun
     * no ha llegado el vehiculo y por tanto no existe Cargue, caso en
     * el que no aplica ninguna restriccion por Planta.
     *
     * @param  int|string|null  $cargId
     * @return bool
     */
    protected function puedeVerCargueOVacio($cargId)
    {
        if (empty($cargId)) {
            return true;
        }

        return PlantaAccessServicio::puedeVerCargue($cargId);
    }

    /**
     * Calcula los minutos de la pausa antes de guardar.
     *
     * @param  mixed  $model
     * @return mixed
     */
    protected function beforeSave($model)
    {
        if (filled($model->CPAU_FECHAHORAINICIO)) {
            $model->CPAU_FECHAHORAINICIO = Carbon::parse($model->CPAU_FECHAHORAINICIO)->format('Y-m-d H:i:s');
        }
        if (filled($model->CPAU_FECHAHORAFIN)) {
            $model->CPAU_FECHAHORAFIN = Carbon::parse($model->CPAU_FECHAHORAFIN)->format('Y-m-d H:i:s');
        }

        if (
            $model->CPAU_FECHAHORAINICIO &&
            $model->CPAU_FECHAHORAFIN
        ) {
            $inicio = Carbon::parse($model->CPAU_FECHAHORAINICIO);
            $fin = Carbon::parse($model->CPAU_FECHAHORAFIN);

            $model->CPAU_MINUTOS = (int) round(
                $inicio->diffInSeconds($fin) / 60
            );
        } else {
            $model->CPAU_MINUTOS = null;
        }

        return parent::beforeSave($model);
    }
}
