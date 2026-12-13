<?php

namespace App\Modulos\Transporte\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Modulos\Transporte\Backend\Modelos\Preoperacional;
use App\Modulos\Transporte\Backend\Modelos\Vehiculo;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class PreoperacionalControlador extends Controller
{
    protected $route = 'cnfg-parametrizaciones.preoperacionales';

    protected $vista = 'transporte::preoperacionales';

    protected $class = Preoperacional::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Preoperacional::select([
            'PREO_ID',
            'PREO_RUTA',
            'VEHICULOS.VEHI_PLACA as VEHI_PLACA',
            'VEHICULOS.VEHI_CAPACIDAD',
            'TERCEROS.TERC_NOMBRE as TERC_NOMBRE',
            'PREO_FECHA',
            'PREO_HORAINICIORUTA',
            'PREO_HORAFINRUTA',
            'PREO_KMINICIAL',
            'PREO_KMFINAL',
            'PREO_KMRECORRIDO',
            'PREO_CANTIDADOCUPANTES',
            'PREO_PORCENTAJEOCUPACION',
            'PREO_OBSERVACIONES',
            'PREO_CREADOPOR',
            'PREO_FECHACREADO',
            'PREO_MODIFICADOPOR',
            'PREO_FECHAMODIFICADO',

        ])->join('VEHICULOS', 'VEHICULOS.VEHI_ID', '=', 'PREOPERACIONALES.VEHI_ID')
            ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'PREOPERACIONALES.TERC_ID');

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        $user = \Auth::guard('web')->user();
        $hasRoleEmpl = $user->hasRole(['empleado']);
        if ($hasRoleEmpl) {
            $query = $query->where('PREO_CREADOPOR', $user->username);
        }

        return DataTables::eloquent($query)
            ->filterColumn('VEHI_PLACA', function ($query, $keyword) {
                $query->whereRaw(
                    'UPPER("VEHICULOS"."VEHI_PLACA") LIKE UPPER(?)',
                    ["%{$keyword}%"]
                );
            })
            ->filterColumn('TERC_NOMBRE', function ($query, $keyword) {
                $query->whereRaw(
                    'UPPER("TERCEROS"."TERC_NOMBRE") LIKE UPPER(?)',
                    ["%{$keyword}%"]
                );
            })
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'PREO_ID', ! $trash);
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
        $arrTipoIncidentes = getGlobalParameterToArrayCombine('TIPOS_INCIDENTES', '');

        $arrGravedad = [
            'LEVE' => 'LEVE',
            'MEDIA' => 'MEDIA',
            'BAJA' => 'BAJA',
        ];

        $arrRutas = getGlobalParameterToArrayCombine('RUTAS_PREOPERACIONALES', '');

        $arrVehiculos = model_to_array(Vehiculo::class, 'VEHI_PLACA');
        $arrConductores = model_to_array(Tercero::class, 'TERC_NOMBRE');

        return compact('arrVehiculos', 'arrConductores', 'arrGravedad', 'arrRutas', 'arrTipoIncidentes') + ['route' => $this->route];

    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $preoperacional = Preoperacional::findOrFail($id);

        return view($this->vista('edit'), compact('preoperacional') + $this->getArrays());
    }

    protected function beforeSave($model)
    {
        // BUSCAR CAPACIDAD DEL VEHICULO 15052026
        $vehiculo = Vehiculo::select('VEHI_CAPACIDAD')
            ->find($model->VEHI_ID);

        $ocupantes = (int) ($model->PREO_CANTIDADOCUPANTES ?? 0);

        if ($vehiculo && $ocupantes > $vehiculo->VEHI_CAPACIDAD) {

            throw ValidationException::withMessages([
                'PREO_CANTIDADOCUPANTES' => 'No puede exceder la capacidad del vehículo ('.
                    $vehiculo->VEHI_CAPACIDAD.').',
            ]);
        }

        // CALCULOS
        $this->setKmRecorrido($model);
        $this->setPorcentajeOcupacion($model);

        return $model;
    }

    // Calculo kilometros recorridos
    private function setKmRecorrido($model)
    {
        $kmInicial = (float) $model->PREO_KMINICIAL;
        $kmFinal = (float) $model->PREO_KMFINAL;
        if (! is_null($model->PREO_KMINICIAL) && ! is_null($model->PREO_KMFINAL) && $kmFinal >= $kmInicial) {
            $model->PREO_KMRECORRIDO = $kmFinal - $kmInicial;

            return $model;
        }
    }

    // Calculo porcenteje ocupacion
    private function setPorcentajeOcupacion($model)
    {
        $vehiculo = Vehiculo::select('VEHI_CAPACIDAD')->find($model->VEHI_ID);
        $ocupantes = (int) ($model->PREO_CANTIDADOCUPANTES ?? 0);

        // busca la capacidad del vehiculo
        if ($vehiculo && $vehiculo->VEHI_CAPACIDAD > 0) {
            $porcentaje = ($ocupantes / $vehiculo->VEHI_CAPACIDAD) * 100;
            // $model->PREO_PORCENTAJEOCUPACION = round($porcentaje, 2);
            $model->PREO_PORCENTAJEOCUPACION = min(100, round($porcentaje, 2));
        } else {
            $model->PREO_PORCENTAJEOCUPACION = 0;
        }

        return $model;

    }

    public function monitor()
    {
        return view($this->vista('monitor'), [
            'route' => $this->route,
            'trash' => false,
        ]);
    }

    public function monitorData()
    {
        $hoy = now()->toDateString();
        $metaMinutos = 90;
        $ahora = now();

        $rows = Preoperacional::select([
            'PREOPERACIONALES.PREO_ID',
            'PREOPERACIONALES.PREO_RUTA',
            'PREOPERACIONALES.PREO_FECHA',
            'PREOPERACIONALES.PREO_HORAINICIORUTA',
            'PREOPERACIONALES.PREO_HORAFINRUTA',
            'PREOPERACIONALES.PREO_KMINICIAL',
            'PREOPERACIONALES.PREO_KMFINAL',
            'PREOPERACIONALES.PREO_KMRECORRIDO',
            'PREOPERACIONALES.PREO_CANTIDADOCUPANTES',
            'PREOPERACIONALES.PREO_PORCENTAJEOCUPACION',
            'PREOPERACIONALES.PREO_OBSERVACIONES',
            'VEHICULOS.VEHI_PLACA as VEHI_PLACA',
            'TERCEROS.TERC_NOMBRE as TERC_NOMBRE',
        ])
            ->join('VEHICULOS', 'VEHICULOS.VEHI_ID', '=', 'PREOPERACIONALES.VEHI_ID')
            ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'PREOPERACIONALES.TERC_ID')
            ->whereDate('PREOPERACIONALES.PREO_FECHA', $hoy)
            ->orderByRaw('CASE WHEN "PREOPERACIONALES"."PREO_KMFINAL" IS NULL THEN 0 ELSE 1 END')
            ->orderBy('PREOPERACIONALES.PREO_HORAINICIORUTA')
            ->get();

        $rutas = $rows->map(function ($row) use ($metaMinutos, $ahora) {
            $inicio = Carbon::parse($row->PREO_FECHA.' '.$row->PREO_HORAINICIORUTA);

            $abierta = is_null($row->PREO_KMFINAL);
            $programada = $abierta && $inicio->greaterThan($ahora);
            $enOperacion = $abierta && $inicio->lessThanOrEqualTo($ahora);

            $fin = null;

            if (! $abierta && ! empty($row->PREO_HORAFINRUTA)) {
                $fin = Carbon::parse($row->PREO_FECHA.' '.$row->PREO_HORAFINRUTA);
            }

            $segundos = 0;
            $segundosParaInicio = 0;

            if ($enOperacion) {
                $segundos = max(0, $ahora->timestamp - $inicio->timestamp);
            }

            if ($programada) {
                $segundosParaInicio = max(0, $inicio->timestamp - $ahora->timestamp);
            }

            if (! $abierta && $fin) {
                $segundos = max(0, $fin->timestamp - $inicio->timestamp);
            }

            $minutos = floor($segundos / 60);

            $nivel = 'ok';

            if ($programada) {
                $nivel = 'scheduled';
            } elseif ($minutos > $metaMinutos) {
                $nivel = 'danger';
            } elseif ($minutos > ($metaMinutos * 0.8)) {
                $nivel = 'warning';
            }

            $porcentajeMeta = 0;

            if ($metaMinutos > 0) {
                $porcentajeMeta = round(($minutos / $metaMinutos) * 100);
            }

            $porcentajeMeta = min(100, max(0, $porcentajeMeta));

            if ($programada) {
                $estado = 'PROGRAMADA';
            } elseif ($enOperacion) {
                $estado = 'EN OPERACIÓN';
            } else {
                $estado = 'CERRADA';
            }

            return [
                'id' => $row->PREO_ID,
                'ruta' => $row->PREO_RUTA,
                'placa' => $row->VEHI_PLACA,
                'conductor' => $row->TERC_NOMBRE,
                'fecha' => $row->PREO_FECHA,
                'hora_inicio' => $row->PREO_HORAINICIORUTA,
                'hora_fin' => $row->PREO_HORAFINRUTA,
                'km_inicial' => $row->PREO_KMINICIAL,
                'km_final' => $row->PREO_KMFINAL,
                'km_recorrido' => $row->PREO_KMRECORRIDO,
                'ocupantes' => $row->PREO_CANTIDADOCUPANTES,
                'ocupacion' => $row->PREO_PORCENTAJEOCUPACION,
                'observaciones' => $row->PREO_OBSERVACIONES,

                'abierta' => $abierta,
                'programada' => $programada,
                'en_operacion' => $enOperacion,
                'cerrada' => ! $abierta,

                'estado' => $estado,
                'segundos' => $segundos,
                'segundos_para_inicio' => $segundosParaInicio,
                'minutos' => $minutos,
                'nivel' => $nivel,
                'porcentaje_meta' => $porcentajeMeta,

                'inicio_iso' => $inicio->toIso8601String(),
                'fin_iso' => $fin ? $fin->toIso8601String() : null,
                'ahora_iso' => $ahora->toIso8601String(),
            ];
        })->values();

        $abiertas = $rutas->where('abierta', true);
        $enOperacion = $rutas->where('en_operacion', true);
        $programadas = $rutas->where('programada', true);
        $cerradas = $rutas->where('cerrada', true);

        return response()->json([
            'meta_minutos' => $metaMinutos,
            'generado_en' => now()->format('Y-m-d H:i:s'),
            'resumen' => [
                'total' => $rutas->count(),
                'abiertas' => $abiertas->count(),
                'en_operacion' => $enOperacion->count(),
                'programadas' => $programadas->count(),
                'cerradas' => $cerradas->count(),
                'tiempo_promedio_abiertas' => round((float) ($enOperacion->avg('minutos') ?? 0), 1),
                'ocupacion_promedio' => round((float) ($rutas->avg('ocupacion') ?? 0), 1),
            ],
            'rutas' => $rutas,
        ]);
    }
}
