<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcCargue;
use App\Modulos\Cargues\Backend\Modelos\CcNovedad;
use App\Modulos\Cargues\Backend\Modelos\CcNovedadAuxiliar;
use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcTerceroPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcVehiculo;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Carbon\Carbon;
use Yajra\DataTables\Facades\DataTables;

class CcNovedadControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.novedades';

    protected $vista = 'cargues::novedades';

    protected $class = CcNovedad::class;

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

        $arrAuxiliares = Tercero::get()
            ->mapWithKeys(function ($tercero) {
                return [
                    $tercero->TERC_ID => $tercero->TERC_NOMBRE,
                ];
            })
            ->toArray();

        $arrAuxiliaresPorNovedad = CcNovedadAuxiliar::query()
            ->join(
                'TERCEROS',
                'TERCEROS.TERC_ID',
                '=',
                'CC_NOVEDADES_AUXILIARES.TERC_ID'
            )
            ->select([
                'CC_NOVEDADES_AUXILIARES.NOVE_ID',
                'TERCEROS.TERC_NOMBRE',
            ])
            ->orderBy('CC_NOVEDADES_AUXILIARES.NOVA_ID')
            ->get()
            ->groupBy('NOVE_ID')
            ->map(function ($auxiliares) {
                return $auxiliares
                    ->pluck('TERC_NOMBRE')
                    ->values()
                    ->toArray();
            })
            ->toArray();

        $arrPlantas = CcPlanta::pluck(
            'PLNT_NOMBRE',
            'PLNT_ID'
        )->toArray();

        $arrPlantaAuxiliar = CcTerceroPlanta::where(
            'CTP_ESTADO',
            'ACTIVO'
        )
            ->get()
            ->mapWithKeys(function ($registro) {
                return [
                    $registro->TERC_ID => $registro->PLNT_ID,
                ];
            })
            ->toArray();

        $query = CcNovedad::select([
            'NOVE_ID',
            'CARG_ID',
            'VEHI_ID',
            'TERC_ID',
            'NOVE_TIPO',
            'NOVE_DESCRIPCION',
            'NOVE_FECHA',
            'NOVE_HORAINICIO',
            'NOVE_HORAFIN',
            'NOVE_CREADOPOR',
            'NOVE_FECHACREADO',
            'NOVE_MODIFICADOPOR',
            'NOVE_FECHAMODIFICADO',
        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        // Una Novedad puede o no estar ligada a un Cargue: se restringe
        // por la planta del Vehículo, que siempre está presente.
        PlantaAccessServicio::aplicarEnQueryPorVehiculo($query);

        return DataTables::eloquent($query)

            ->addColumn('PLNT_ID', function ($row) use (

                $arrPlantaAuxiliar,
                $arrPlantas
            ) {
                if (empty($row->TERC_ID)) {
                    return '-';
                }

                $plntId = $arrPlantaAuxiliar[
                    $row->TERC_ID
                ] ?? null;

                if (! $plntId) {
                    return '-';
                }

                return $arrPlantas[$plntId] ?? '-';
            })

            ->addColumn('VEHICULO', function ($row) {

                if (empty($row->VEHI_ID)) {
                    return '-';
                }

                $vehiculo = CcVehiculo::find($row->VEHI_ID);

                return $vehiculo
                    ? $vehiculo->VEHI_PLACA
                    : '-';
            })

            ->editColumn('TERC_ID', function ($row) use (
                $arrAuxiliares,
                $arrAuxiliaresPorNovedad
            ) {
                $auxiliares =
                    $arrAuxiliaresPorNovedad[$row->NOVE_ID]
                    ?? [];

                if (! empty($auxiliares)) {
                    return implode('<br>', $auxiliares);
                }

                if (empty($row->TERC_ID)) {
                    return '-';
                }

                return $arrAuxiliares[$row->TERC_ID]
                    ?? $row->TERC_ID;
            })

            ->editColumn('CARG_ID', function ($row) use (
                $arrCargues
            ) {
                if (empty($row->CARG_ID)) {
                    return 'Standby / Sin cargue';
                }

                return $arrCargues[$row->CARG_ID]
                    ?? $row->CARG_ID;
            })

            ->editColumn('NOVE_HORAINICIO', function ($row) {
                return $row->NOVE_HORAINICIO
                    ? substr($row->NOVE_HORAINICIO, 0, 5)
                    : '-';
            })

            ->editColumn('NOVE_HORAFIN', function ($row) {
                return $row->NOVE_HORAFIN
                    ? substr($row->NOVE_HORAFIN, 0, 5)
                    : '-';
            })

            ->addColumn('NOVE_MINUTOS', function ($row) {

                if (! $row->NOVE_HORAINICIO || ! $row->NOVE_FECHA) {
                    return '-';
                }

                $inicio = Carbon::parse(
                    $row->NOVE_FECHA.' '.$row->NOVE_HORAINICIO
                );

                if (! $row->NOVE_HORAFIN) {

                    $fin = Carbon::now();

                    if ($fin->lt($inicio)) {
                        return '0 min';
                    }

                } else {

                    $fin = Carbon::parse(
                        $row->NOVE_FECHA.' '.$row->NOVE_HORAFIN
                    );
                }

                $minutos = (int) floor(
                    $inicio->diffInSeconds($fin) / 60
                );

                return $minutos.' min';
            })

            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash
                    ? parent::buttonRestore($row, $model)
                    : parent::buttonEdit($row))
                    .$this->buttonDelete($row, 'NOVE_ID', ! $trash);
            }, false)
            ->rawColumns([
                'TERC_ID',
                'action',
            ])
            ->make(true);
    }

    public function monitor()
    {
        $novedades = CcNovedad::with('vehiculo')
            ->whereNull('CARG_ID')
            ->whereNotNull('NOVE_HORAINICIO')
            ->orderByDesc('NOVE_FECHA')
            ->orderByDesc('NOVE_HORAINICIO')
            ->get();

        /*
         * ==========================================================
         * AUXILIARES
         * ==========================================================
         */

        $arrAuxiliares = Tercero::get()
            ->mapWithKeys(function ($tercero) {
                return [
                    $tercero->TERC_ID => $tercero->TERC_NOMBRE,
                ];
            })
            ->toArray();

        /*
         * ==========================================================
         * PLANTAS
         * ==========================================================
         */

        $arrPlantas = CcPlanta::pluck(
            'PLNT_NOMBRE',
            'PLNT_ID'
        )->toArray();

        /*
         * ==========================================================
         * RELACIÓN AUXILIAR → PLANTA
         * ==========================================================
         */

        $arrPlantaAuxiliar = CcTerceroPlanta::where(
            'CTP_ESTADO',
            'ACTIVO'
        )
            ->get()
            ->mapWithKeys(function ($registro) {
                return [
                    $registro->TERC_ID => $registro->PLNT_ID,
                ];
            })
            ->toArray();

        /*
         * ==========================================================
         * CALCULAR INFORMACIÓN DEL STANDBY
         * ==========================================================
         */

        foreach ($novedades as $novedad) {
            /*
             * Vehículo
             */
            $novedad->vehiculo_placa = $novedad->vehiculo
                ? $novedad->vehiculo->VEHI_PLACA
                : '-';

            /*
             * Auxiliar
             */

            if ($novedad->TERC_ID) {

                $novedad->auxiliar_nombre =
                    $arrAuxiliares[$novedad->TERC_ID]
                    ?? '-';

            } else {

                $novedad->auxiliar_nombre = '-';

            }

            /*
             * Planta
             */

            $plntId = null;

            if ($novedad->TERC_ID) {

                $plntId =
                    $arrPlantaAuxiliar[$novedad->TERC_ID]
                    ?? null;

            }

            $novedad->planta_nombre =
                $plntId
                    ? ($arrPlantas[$plntId] ?? '-')
                    : '-';

            /*
             * Tiempo de Standby
             */

            $inicio = Carbon::parse(
                $novedad->NOVE_FECHA.
                ' '.
                $novedad->NOVE_HORAINICIO
            );

            if ($novedad->NOVE_HORAFIN) {

                $fin = Carbon::parse(
                    $novedad->NOVE_FECHA.
                    ' '.
                    $novedad->NOVE_HORAFIN
                );

                $minutos = (int) floor(
                    $inicio->diffInSeconds($fin) / 60
                );

                $novedad->standby_en_curso = false;

            } else {

                $fin = Carbon::now();

                if ($fin->lt($inicio)) {

                    $minutos = 0;

                } else {

                    $minutos = (int) floor(
                        $inicio->diffInSeconds($fin) / 60
                    );

                }

                $novedad->standby_en_curso = true;

            }

            $novedad->tiempo_standby = $minutos;
        }

        return view($this->vista('monitor'), [
            'route' => $this->route,
            'novedades' => $novedades,
        ]);
    }

    public function finalizarStandby($id)
    {
        $novedad = CcNovedad::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerVehiculo($novedad->VEHI_ID), 403, 'No tienes permiso para esta novedad.');

        if ($novedad->CARG_ID !== null) {
            return response()->json([
                'ok' => false,
                'message' => 'Esta novedad está asociada a un cargue y no puede finalizarse desde el Monitor.',
            ], 422);
        }

        if (! $novedad->NOVE_HORAINICIO) {
            return response()->json([
                'ok' => false,
                'message' => 'La novedad no tiene hora de inicio.',
            ], 422);
        }

        if ($novedad->NOVE_HORAFIN) {
            return response()->json([
                'ok' => false,
                'message' => 'Esta novedad ya fue finalizada.',
            ], 422);
        }

        $novedad->NOVE_HORAFIN = Carbon::now()->format('H:i:s');
        $novedad->save();

        return response()->json([
            'ok' => true,
            'message' => 'La novedad fue finalizada correctamente.',
        ]);
    }

    public function auxiliaresPorPlanta()
    {
        $plntId = request()->get('id');

        if (! $plntId) {
            return response()->json([]);
        }

        $tercerosIds = CcTerceroPlanta::where(
            'PLNT_ID',
            $plntId
        )
            ->where('CTP_ESTADO', 'ACTIVO')
            ->pluck('TERC_ID');

        $auxiliares = Tercero::whereIn(
            'TERC_ID',
            $tercerosIds
        )
            ->orderBy('TERC_NOMBRE')
            ->get()
            ->map(function ($tercero) {

                return [
                    'TERC_ID' => $tercero->TERC_ID,
                    'TERC_NOMBRE' => $tercero->TERC_NOMBRE,
                ];

            })
            ->values();

        return response()->json($auxiliares);
    }

    /**
     * Construye arrays para usarlos en los selects.
     *
     * @return array
     */
    protected function afterSave($model, $data)
    {
        $auxiliares = $data['AUXILIARES'] ?? [];

        $auxiliares = array_values(
            array_unique(
                array_map('intval', $auxiliares)
            )
        );

        if (count($auxiliares) < 1 || count($auxiliares) > 12) {
            throw new \Exception(
                'La novedad debe tener entre 1 y 12 auxiliares.'
            );
        }

        /*
         * Guardamos el primer auxiliar en TERC_ID
         * para mantener compatibilidad con los registros
         * y lógica anterior del sistema.
         */
        $model->TERC_ID = $auxiliares[0];

        if (isset($data['VEHI_ID']) && $data['VEHI_ID'] !== '') {
            $model->VEHI_ID = $data['VEHI_ID'];
        }

        /*
         * Si la novedad ya tenía auxiliares, los reemplazamos.
         */
        CcNovedadAuxiliar::where(
            'NOVE_ID',
            $model->NOVE_ID
        )->delete();

        foreach ($auxiliares as $terceroId) {
            CcNovedadAuxiliar::create([
                'NOVE_ID' => $model->NOVE_ID,
                'TERC_ID' => $terceroId,
            ]);
        }

        /*
         * Guardamos TERC_ID de compatibilidad.
         */
        $model->save();

        return $model;
    }

    protected function getArrays($model = null)
    {
        /*
         * ==========================================================
         * VEHÍCULOS
         * ==========================================================
         */

        $vehiculos = CcVehiculo::get([
            'VEHI_ID',
            'VEHI_PLACA',
            'VEHI_TIPO',
            'PLNT_ID',
        ]);

        $arrVehiculos = $vehiculos
            ->pluck(
                'VEHI_PLACA',
                'VEHI_ID'
            )
            ->toArray();

        $tiposVehiculos = $vehiculos
            ->pluck(
                'VEHI_TIPO',
                'VEHI_ID'
            )
            ->toArray();

        $plantasPorVehiculo = $vehiculos
            ->pluck(
                'PLNT_ID',
                'VEHI_ID'
            )
            ->toArray();

        /*
         * ==========================================================
         * CARGUES
         * ==========================================================
         */

        $arrCargues = CcCargue::get()
            ->mapWithKeys(function ($cargue) {

                return [
                    $cargue->CARG_ID => 'Cargue #'.$cargue->CARG_ID,
                ];

            })
            ->toArray();

        /*
         * ==========================================================
         * PLANTAS
         * ==========================================================
         */

        $arrPlantas = CcPlanta::query()
            ->where(
                'PLNT_ESTADO',
                'ACTIVO'
            )
            ->orderBy('PLNT_NOMBRE')
            ->pluck(
                'PLNT_NOMBRE',
                'PLNT_ID'
            )
            ->toArray();

        /*
         * ==========================================================
         * AUXILIARES POR PLANTA
         * MISMA LÓGICA UTILIZADA EN CARGUES
         * ==========================================================
         */

        $auxiliaresPorPlanta = CcTerceroPlanta::query()
            ->where(
                'CTP_ESTADO',
                'ACTIVO'
            )
            ->join(
                'TERCEROS',
                'TERCEROS.TERC_ID',
                '=',
                'CC_TERCEROS_PLANTAS.TERC_ID'
            )
            ->orderBy(
                'TERCEROS.TERC_NOMBRE'
            )
            ->get([
                'CC_TERCEROS_PLANTAS.PLNT_ID',
                'CC_TERCEROS_PLANTAS.TERC_ID',
                'TERCEROS.TERC_NOMBRE',
            ])
            ->groupBy('PLNT_ID')
            ->map(function ($auxiliares) {

                return $auxiliares
                    ->pluck(
                        'TERC_NOMBRE',
                        'TERC_ID'
                    )
                    ->toArray();

            })
            ->toArray();

        /*
         * ==========================================================
         * AUXILIARES SELECCIONADOS
         * ==========================================================
         */

        $arrAuxiliares = [];

        $plantaSeleccionada = null;

        $auxiliaresSeleccionados = [];

        if ($model) {

            $auxiliaresSeleccionados =
                CcNovedadAuxiliar::where(
                    'NOVE_ID',
                    $model->NOVE_ID
                )
                    ->pluck(
                        'TERC_ID'
                    )
                    ->toArray();

            /*
             * Compatibilidad con novedades antiguas
             * que solamente tenían TERC_ID.
             */

            if (
                empty($auxiliaresSeleccionados) &&
                $model->TERC_ID
            ) {

                $auxiliaresSeleccionados = [
                    $model->TERC_ID,
                ];
            }

            /*
             * Determinar planta del auxiliar.
             */

            $asignacion =
                CcTerceroPlanta::whereIn(
                    'TERC_ID',
                    $auxiliaresSeleccionados
                )
                    ->where(
                        'CTP_ESTADO',
                        'ACTIVO'
                    )
                    ->first();

            if ($asignacion) {

                $plantaSeleccionada =
                    $asignacion->PLNT_ID;

                $arrAuxiliares =
                    $auxiliaresPorPlanta[
                        $plantaSeleccionada
                    ] ?? [];
            }
        }

        return compact(
            'arrCargues',
            'arrVehiculos',
            'arrPlantas',
            'arrAuxiliares',
            'plantaSeleccionada',
            'auxiliaresPorPlanta',
            'auxiliaresSeleccionados',
            'tiposVehiculos',
            'plantasPorVehiculo'
        ) + [
            'route' => $this->route,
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
        $novedad = CcNovedad::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerVehiculo($novedad->VEHI_ID), 403, 'No tienes permiso para ver/editar este registro.');

        return view($this->vista('edit'),
            compact('novedad') + $this->getArrays($novedad)
        );
    }

    public function store()
    {
        abort_unless(PlantaAccessServicio::puedeVerVehiculo(request()->input('VEHI_ID')), 403, 'No tienes permiso para crear registros en esa planta.');

        return parent::store();
    }

    public function update($id)
    {
        $novedad = CcNovedad::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerVehiculo($novedad->VEHI_ID), 403, 'No tienes permiso para editar este registro.');
        abort_unless(PlantaAccessServicio::puedeVerVehiculo(request()->input('VEHI_ID')), 403, 'No tienes permiso para mover este registro.');

        return parent::update($id);
    }

    public function destroy($id)
    {
        $novedad = CcNovedad::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerVehiculo($novedad->VEHI_ID), 403, 'No tienes permiso para eliminar este registro.');

        return parent::destroy($id);
    }
}
