<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcCargue;
use App\Modulos\Cargues\Backend\Modelos\CcCargueAuxiliar;
use App\Modulos\Cargues\Backend\Modelos\CcMuelle;
use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcTerceroPlanta;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class CcCargueAuxiliarControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.cargues-auxiliares';

    protected $vista = 'cargues::cargues-auxiliares';

    protected $class = CcCargueAuxiliar::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $arrCargues = CcCargue::get()
            ->mapWithKeys(function ($cargue) {
                return [
                    $cargue->CARG_ID => 'Cargue #'.$cargue->CARG_ID,
                ];
            })
            ->toArray();

        $arrTerceros = Tercero::getArrSelect();
        $arrPlantas = CcPlanta::get()
            ->pluck('PLNT_NOMBRE', 'PLNT_ID')
            ->toArray();

        $arrPlantaPorTercero = CcTerceroPlanta::query()
            ->where('CTP_ESTADO', 'ACTIVO')
            ->get([
                'TERC_ID',
                'PLNT_ID',
            ])
            ->groupBy('TERC_ID')
            ->map(function ($registros) {
                return $registros->first()->PLNT_ID;
            })
            ->toArray();

        $query = CcCargueAuxiliar::select([
            'CAUX_ID',
            'CARG_ID',
            'TERC_ID',
            'CAUX_ESTADO',
            'CAUX_OBSERVACIONES',
            'CAUX_CREADOPOR',
            'CAUX_FECHACREADO',
            'CAUX_MODIFICADOPOR',
            'CAUX_FECHAMODIFICADO',

        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        PlantaAccessServicio::aplicarEnQueryPorCargue($query);

        return DataTables::eloquent($query)

         // Mostrar del cargue
            ->editColumn('CARG_ID', function ($row) use ($arrCargues) {
                return $arrCargues[$row->CARG_ID] ?? $row->CARG_ID;
            })

         // Mostrar nombre del tercero
            ->editColumn('TERC_ID', function ($row) use ($arrTerceros) {
                return $arrTerceros[$row->TERC_ID] ?? $row->TERC_ID;
            })
            ->addColumn('PLANTA', function ($row) use (
                $arrPlantaPorTercero,
                $arrPlantas
            ) {
                $plantaId = $arrPlantaPorTercero[$row->TERC_ID] ?? null;

                if (! $plantaId) {
                    return 'Sin planta';
                }

                return $arrPlantas[$plantaId] ?? 'Sin planta';
            })

            // --- Filtros de columna ---

            ->filterColumn('CARG_ID', function ($query, $keyword) use ($arrCargues) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = array_keys(array_filter($arrCargues, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('CARG_ID', $ids);
            })

            ->filterColumn('TERC_ID', function ($query, $keyword) use ($arrTerceros) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = array_keys(array_filter($arrTerceros, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('TERC_ID', $ids);
            })

            ->filterColumn('PLANTA', function ($query, $keyword) use ($arrPlantaPorTercero, $arrPlantas) {
                $keywordLower = mb_strtolower(trim($keyword));
                $plantaIdsMatch = array_keys(array_filter($arrPlantas, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $terceroIdsMatch = array_keys(array_filter($arrPlantaPorTercero, function ($plantaId) use ($plantaIdsMatch) {
                    return in_array($plantaId, $plantaIdsMatch);
                }));
                $query->whereIn('TERC_ID', $terceroIdsMatch);
            })

            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                    $this->buttonDelete($row, 'CAUX_ID', ! $trash);
            }, false)
            ->make(true);

    }

    /**
     * Construye arrays para usarlos en los selects.
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $plantaIdsPermitidos = PlantaAccessServicio::plantaIdsPermitidos();

        $arrCargues = CcCargue::get()
            ->mapWithKeys(function ($cargue) {
                return [
                    $cargue->CARG_ID => 'Cargue #'.$cargue->CARG_ID,
                ];
            })
            ->toArray();

        if ($plantaIdsPermitidos !== null) {
            $muelleIdsPermitidos = CcMuelle::whereIn('PLNT_ID', $plantaIdsPermitidos)->pluck('MUEL_ID');
            $cargIdsPermitidos = CcCargue::whereIn('MUEL_ID', $muelleIdsPermitidos)->pluck('CARG_ID')->flip();
            $arrCargues = array_intersect_key($arrCargues, $cargIdsPermitidos->toArray());
        }

        $arrTerceros = Tercero::getArrSelect();

        $arrPlantas = CcPlanta::query()
            ->where('PLNT_ESTADO', 'ACTIVO')
            ->when($plantaIdsPermitidos, function ($q, $ids) {
                $q->whereIn('PLNT_ID', $ids);
            })
            ->pluck('PLNT_NOMBRE', 'PLNT_ID')
            ->toArray();

        return compact('arrCargues', 'arrTerceros', 'arrPlantas')
            + ['route' => $this->route];
    }

    public function store()
    {
        abort_unless(PlantaAccessServicio::puedeVerCargue(request()->input('CARG_ID')), 403, 'No tienes permiso para crear registros en ese cargue.');

        return parent::store();
    }

    public function update($id)
    {
        $cargueauxiliar = CcCargueAuxiliar::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerCargue($cargueauxiliar->CARG_ID), 403, 'No tienes permiso para editar este registro.');
        abort_unless(PlantaAccessServicio::puedeVerCargue(request()->input('CARG_ID')), 403, 'No tienes permiso para mover este registro a ese cargue.');

        return parent::update($id);
    }

    public function destroy($id)
    {
        $cargueauxiliar = CcCargueAuxiliar::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerCargue($cargueauxiliar->CARG_ID), 403, 'No tienes permiso para eliminar este registro.');

        return parent::destroy($id);
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $cargueauxiliar = CcCargueAuxiliar::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerCargue($cargueauxiliar->CARG_ID), 403, 'No tienes permiso para ver/editar este registro.');

        $plantaId = CcTerceroPlanta::query()
            ->where('TERC_ID', $cargueauxiliar->TERC_ID)
            ->where('CTP_ESTADO', 'ACTIVO')
            ->value('PLNT_ID');

        return view($this->vista('edit'),
            compact('cargueauxiliar', 'plantaId') + $this->getArrays()
        );
    }

    /**
     * Retorna los auxiliares activos pertenecientes a una planta.
     */
    public function auxiliaresPorPlanta()
    {
        $plantaId = request()->get('id');

        if (! $plantaId || ! PlantaAccessServicio::puedeVerPlanta($plantaId)) {
            return response()->json([]);
        }

        $auxiliares = CcTerceroPlanta::query()
            ->where('PLNT_ID', $plantaId)
            ->where('CTP_ESTADO', 'ACTIVO')
            ->whereHas('tercero')
            ->with('tercero')
            ->get()
            ->map(function ($registro) {
                return [
                    'TERC_ID' => $registro->TERC_ID,
                    'TERC_NOMBRE' => $registro->tercero->TERC_NOMBRE,
                ];
            })
            ->values();

        return response()->json($auxiliares);
    }

    /**
     * Retorna los auxiliares activos de la planta
     * a la que pertenece el cargue seleccionado.
     */
    public function auxiliaresPorCargue()
    {
        $cargueId = request()->get('id');

        if (! $cargueId || ! PlantaAccessServicio::puedeVerCargue($cargueId)) {
            return response()->json([]);
        }

        // Obtener los auxiliares activos que actualmente
        // están asignados al cargue.
        $auxiliaresCargue = CcCargueAuxiliar::query()
            ->where('CARG_ID', $cargueId)
            ->where('CAUX_ESTADO', 'ACTIVO')
            ->pluck('TERC_ID')
            ->toArray();

        if (empty($auxiliaresCargue)) {
            return response()->json([]);
        }

        // Determinar la planta a partir de los auxiliares
        // que pertenecen al cargue.
        $plantas = CcTerceroPlanta::query()
            ->where('CTP_ESTADO', 'ACTIVO')
            ->whereIn('TERC_ID', $auxiliaresCargue)
            ->pluck('PLNT_ID')
            ->unique()
            ->values()
            ->toArray();

        // Un cargue debe corresponder a una sola planta.
        if (count($plantas) !== 1) {
            return response()->json([]);
        }

        $plantaId = $plantas[0];

        // Obtener TODOS los auxiliares activos
        // pertenecientes a esa planta.
        $auxiliares = CcTerceroPlanta::query()
            ->where('PLNT_ID', $plantaId)
            ->where('CTP_ESTADO', 'ACTIVO')
            ->whereHas('tercero')
            ->with('tercero')
            ->get()
            ->map(function ($registro) {
                return [
                    'TERC_ID' => $registro->TERC_ID,
                    'TERC_NOMBRE' => $registro->tercero->TERC_NOMBRE,
                ];
            })
            ->values();

        return response()->json($auxiliares);
    }

    /**
     * Transfiere un auxiliar de un cargue a otro.
     */
    public function transferir(Request $request)
    {
        $request->validate([
            'CAUX_ID' => ['required', 'numeric'],
            'CARG_ID_DESTINO' => ['required', 'numeric'],
            'JUSTIFICACION' => ['required', 'string', 'max:300'],
        ]);

        $auxiliar = CcCargueAuxiliar::findOrFail($request->CAUX_ID);

        // Validar que la asignación actual esté activa
        if ($auxiliar->CAUX_ESTADO !== 'ACTIVO') {
            return response()->json([
                'ok' => false,
                'message' => 'El auxiliar seleccionado no tiene una asignación activa.',
            ], 422);
        }

        // Cargue origen
        $cargueOrigen = CcCargue::findOrFail($auxiliar->CARG_ID);

        // Cargue destino
        $cargueDestino = CcCargue::findOrFail($request->CARG_ID_DESTINO);

        if (! PlantaAccessServicio::puedeVerMuelle($cargueOrigen->MUEL_ID) || ! PlantaAccessServicio::puedeVerMuelle($cargueDestino->MUEL_ID)) {
            return response()->json([
                'ok' => false,
                'message' => 'No tienes permiso para transferir auxiliares entre estos cargues.',
            ], 403);
        }

        // No permitir transferir al mismo cargue
        if ($cargueOrigen->CARG_ID == $cargueDestino->CARG_ID) {
            return response()->json([
                'ok' => false,
                'message' => 'El cargue destino debe ser diferente al cargue origen.',
            ], 422);
        }

        // El cargue destino debe estar activo
        if ($cargueDestino->CARG_ESTADO !== 'ACTIVO') {
            return response()->json([
                'ok' => false,
                'message' => 'El cargue destino no está activo.',
            ], 422);
        }

        /*
         * ==========================================================
         * VALIDAR PLANTA DEL AUXILIAR Y PLANTA DEL CARGUE DESTINO
         * ==========================================================
         *
         * El auxiliar solo puede transferirse dentro de la misma planta.
         * El muelle puede ser diferente.
         */

        // Planta actual del auxiliar
        $plantaAuxiliar = CcTerceroPlanta::query()
            ->where('TERC_ID', $auxiliar->TERC_ID)
            ->where('CTP_ESTADO', 'ACTIVO')
            ->value('PLNT_ID');

        if (! $plantaAuxiliar) {
            return response()->json([
                'ok' => false,
                'message' => 'El auxiliar no tiene una planta activa asociada.',
            ], 422);
        }

        // Auxiliares activos que pertenecen al cargue destino
        $tercerosDestino = CcCargueAuxiliar::query()
            ->where('CARG_ID', $cargueDestino->CARG_ID)
            ->where('CAUX_ESTADO', 'ACTIVO')
            ->pluck('TERC_ID')
            ->toArray();

        if (empty($tercerosDestino)) {
            return response()->json([
                'ok' => false,
                'message' => 'No fue posible determinar la planta del cargue destino.',
            ], 422);
        }

        // Planta del cargue destino
        $plantasDestino = CcTerceroPlanta::query()
            ->where('CTP_ESTADO', 'ACTIVO')
            ->whereIn('TERC_ID', $tercerosDestino)
            ->pluck('PLNT_ID')
            ->unique()
            ->values();

        if ($plantasDestino->count() !== 1) {
            return response()->json([
                'ok' => false,
                'message' => 'No fue posible determinar una única planta para el cargue destino.',
            ], 422);
        }

        $plantaDestino = $plantasDestino->first();

        // No permitir transferencia entre plantas diferentes
        if ((int) $plantaAuxiliar !== (int) $plantaDestino) {
            return response()->json([
                'ok' => false,
                'message' => 'No se puede transferir el auxiliar entre plantas diferentes.',
            ], 422);
        }

        /*
         * ==========================================================
         * EVITAR DUPLICAR EL AUXILIAR EN EL CARGUE DESTINO
         * ==========================================================
         */

        $yaExisteEnDestino = CcCargueAuxiliar::query()
            ->where('CARG_ID', $cargueDestino->CARG_ID)
            ->where('TERC_ID', $auxiliar->TERC_ID)
            ->where('CAUX_ESTADO', 'ACTIVO')
            ->exists();

        if ($yaExisteEnDestino) {
            return response()->json([
                'ok' => false,
                'message' => 'El auxiliar ya está asignado al cargue destino.',
            ], 422);
        }

        /*
         * ==========================================================
         * VALIDAR OTRAS ASIGNACIONES OPERATIVAMENTE ACTIVAS
         * ==========================================================
         *
         * Los registros históricos pueden seguir teniendo
         * CAUX_ESTADO = ACTIVO.
         *
         * Solo bloqueamos si el otro cargue está actualmente
         * en operación según sus horas de inicio y fin.
         */

        $ahora = Carbon::now();

        $otrasAsignaciones = CcCargueAuxiliar::query()
            ->where('TERC_ID', $auxiliar->TERC_ID)
            ->where('CAUX_ESTADO', 'ACTIVO')
            ->where('CAUX_ID', '<>', $auxiliar->CAUX_ID)
            ->get();

        foreach ($otrasAsignaciones as $otraAsignacion) {

            $otroCargue = CcCargue::find($otraAsignacion->CARG_ID);

            if (! $otroCargue) {
                continue;
            }

            $inicioOtro = $otroCargue->CARG_HORAINICIOCARGUE
                ? Carbon::parse($otroCargue->CARG_HORAINICIOCARGUE)
                : null;

            $finOtro = $otroCargue->CARG_HORAFINCARGUE
                ? Carbon::parse($otroCargue->CARG_HORAFINCARGUE)
                : null;

            $estaOperativamenteActivo = false;

            if ($inicioOtro && $ahora->gte($inicioOtro)) {

                // Ya inició y todavía no tiene hora de finalización
                if (! $finOtro) {
                    $estaOperativamenteActivo = true;
                }

                // Ya inició pero todavía no llega a la hora de finalización
                elseif ($ahora->lt($finOtro)) {
                    $estaOperativamenteActivo = true;
                }
            }

            if ($estaOperativamenteActivo) {
                return response()->json([
                    'ok' => false,
                    'message' => 'El auxiliar ya se encuentra trabajando en el cargue #'.
                        $otroCargue->CARG_ID.
                        '. Debe finalizar o liberar esa asignación antes de transferirlo.',
                ], 422);
            }
        }

        DB::beginTransaction();

        try {

            /*
             * Cerramos la asignación anterior.
             */
            $auxiliar->CAUX_OBSERVACIONES =
                'TRANSFERENCIA AL CARGUE #'.$cargueDestino->CARG_ID.
                '. Justificación: '.$request->JUSTIFICACION;

            $auxiliar->CAUX_ESTADO = 'INACTIVO';

            $auxiliar->save();

            /*
             * Creamos la nueva asignación.
             */
            $nuevaAsignacion = new CcCargueAuxiliar;

            $nuevaAsignacion->CARG_ID = $cargueDestino->CARG_ID;
            $nuevaAsignacion->TERC_ID = $auxiliar->TERC_ID;
            $nuevaAsignacion->CAUX_ESTADO = 'ACTIVO';

            $nuevaAsignacion->CAUX_OBSERVACIONES =
                'TRANSFERENCIA DESDE CARGUE #'.$cargueOrigen->CARG_ID.
                '. Justificación: '.$request->JUSTIFICACION;

            $nuevaAsignacion->save();

            DB::commit();

            return response()->json([
                'ok' => true,
                'message' => 'Auxiliar transferido correctamente del cargue #'.
                    $cargueOrigen->CARG_ID.
                    ' al cargue #'.
                    $cargueDestino->CARG_ID,
                'CAUX_ID' => $nuevaAsignacion->CAUX_ID,
            ]);

        } catch (\Throwable $e) {

            DB::rollBack();

            return response()->json([
                'ok' => false,
                'message' => 'No fue posible realizar la transferencia.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
