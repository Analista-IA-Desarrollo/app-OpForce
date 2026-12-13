<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcAsistenciaJornadaCargue;
use App\Modulos\Cargues\Backend\Modelos\CcCargue;
use App\Modulos\Cargues\Backend\Modelos\CcCargueAuxiliar;
use App\Modulos\Cargues\Backend\Modelos\CcMuelle;
use App\Modulos\Cargues\Backend\Modelos\CcPausaCargue;
use App\Modulos\Cargues\Backend\Modelos\CcVehiculo;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Carbon\Carbon;

class CcMonitorCarguesControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.monitor';

    protected $vista = 'cargues::monitor';

    public function index($trash = false)
    {
        return view('cargues::monitor.index');
    }

    public function data()
    {
        $hoy = date('Y-m-d');

        $asistencias = PlantaAccessServicio::aplicarEnQuery(
            CcAsistenciaJornadaCargue::whereDate('CASI_FECHA', $hoy)
                ->whereNotNull('CASI_HORAENTRADA')
                ->whereNull('CASI_HORASALIDA')
        )->get();

        $arrMuelles = CcMuelle::get()
            ->pluck('MUEL_NOMBRE', 'MUEL_ID')
            ->toArray();

        $arrVehiculos = CcVehiculo::get()
            ->pluck('VEHI_PLACA', 'VEHI_ID')
            ->toArray();

        $arrTerceros = Tercero::get()
            ->pluck('TERC_NOMBRE', 'TERC_ID')
            ->toArray();

        $cargues = PlantaAccessServicio::aplicarEnQueryPorMuelle(
            CcCargue::whereDate('CARG_FECHA', $hoy)
                ->where('CARG_ESTADO', 'ACTIVO')
        )->get();

        $auxiliares = CcCargueAuxiliar::get();

        $alertasAsistencia = [];

        $ahora = Carbon::now();

        foreach ($asistencias as $asistencia) {

            $entrada = Carbon::parse(
                $asistencia->CASI_FECHA.' '.$asistencia->CASI_HORAENTRADA
            );

            $minutosTranscurridos = $entrada->diffInMinutes($ahora, false);

            if ($minutosTranscurridos >= 705) {

                $alertasAsistencia[] = [
                    'CASI_ID' => $asistencia->CASI_ID,
                    'TERC_ID' => $asistencia->TERC_ID,
                    'TERC_NOMBRE' => $arrTerceros[$asistencia->TERC_ID]
                        ?? $asistencia->TERC_ID,
                    'CARG_ID' => $asistencia->CARG_ID,
                    'CASI_HORAENTRADA' => $asistencia->CASI_HORAENTRADA,
                    'MINUTOS_TRANSCURRIDOS' => $minutosTranscurridos,
                    'ESTADO' => 'ALERTA_EXCESO',
                ];
            }
        }

        // Obtener todas las pausas de los cargues
        $pausas = CcPausaCargue::get();

        $cargues = $cargues->map(function ($cargue) use (
            $arrMuelles,
            $arrVehiculos,
            $arrTerceros,
            $auxiliares,
            $pausas
        ) {

            /*
             * ==========================================================
             * AUXILIARES
             * ==========================================================
             */

            $auxiliaresCargue = $auxiliares
                ->where('CARG_ID', $cargue->CARG_ID)
                ->where('CAUX_ESTADO', 'ACTIVO')
                ->values();

            /*
             * ==========================================================
             * ESTADO OPERATIVO
             * ==========================================================
             */

            $estadoOperativo = 'PENDIENTE';

            $inicio = $cargue->CARG_HORAINICIOCARGUE
                ? Carbon::parse($cargue->CARG_HORAINICIOCARGUE)
                : null;

            $fin = $cargue->CARG_HORAFINCARGUE
                ? Carbon::parse($cargue->CARG_HORAFINCARGUE)
                : null;

            $ahora = Carbon::now();

            if ($inicio) {

                // Todavía no ha llegado la hora de inicio
                if ($ahora->lt($inicio)) {

                    $estadoOperativo = 'PENDIENTE';

                    // Ya inició y todavía no tiene hora de finalización
                } elseif (! $fin) {

                    $estadoOperativo = 'EN CARGUE';

                    // Tiene hora de finalización y todavía está dentro del intervalo
                } elseif ($ahora->lt($fin)) {

                    $estadoOperativo = 'EN CARGUE';

                    // Ya pasó la hora de finalización
                } else {

                    $estadoOperativo = 'FINALIZADO';
                }
            }

            /*
 * ==========================================================
 * PAUSAS DEL CARGUE
 * ==========================================================
 */

            $pausasCargue = $pausas
                ->where('CARG_ID', $cargue->CARG_ID)
                ->values();

            $totalPausas = $pausasCargue->count();

            /*
             * Buscar la pausa actualmente abierta.
             */
            $pausaActiva = $pausasCargue
                ->whereNull('CPAU_FECHAHORAFIN')
                ->sortByDesc('CPAU_FECHAHORAINICIO')
                ->first();

            $minutosPausados = 0;

            /*
             * Minutos de pausas ya finalizadas.
             */
            foreach ($pausasCargue as $pausa) {

                if (
                    $pausa->CPAU_FECHAHORAINICIO &&
                    $pausa->CPAU_FECHAHORAFIN
                ) {

                    $inicioPausa = Carbon::parse(
                        $pausa->CPAU_FECHAHORAINICIO
                    );

                    $finPausa = Carbon::parse(
                        $pausa->CPAU_FECHAHORAFIN
                    );

                    $minutosPausados += max(
                        0,
                        $inicioPausa->diffInMinutes($finPausa)
                    );
                }
            }

            /*
             * Si existe una pausa activa, calculamos temporalmente
             * cuánto tiempo lleva pausado.
             */
            $minutosPausaActiva = 0;

            if ($pausaActiva) {

                $inicioPausaActiva = Carbon::parse(
                    $pausaActiva->CPAU_FECHAHORAINICIO
                );

                $minutosPausaActiva = max(
                    0,
                    $inicioPausaActiva->diffInMinutes($ahora)
                );

                $minutosPausados += $minutosPausaActiva;
            }

            /*
             * Si hay pausa abierta, el estado operativo es PAUSADO.
             */
            if (
                $pausaActiva &&
                $inicio &&
                ! $fin
            ) {
                $estadoOperativo = 'PAUSADO';
            }

            /*
             * ==========================================================
             * DURACIÓN DEL CARGUE
             * ==========================================================
             */

            /*
 * ==========================================================
 * DURACIÓN DEL CARGUE
 * ==========================================================
 */

            $tiempoTotal = 0;
            $tiempoEfectivo = 0;

            if ($inicio) {

                /*
                 * Si finalizó:
                 * usamos la hora real de finalización.
                 *
                 * Si está pausado:
                 * congelamos el reloj en el momento de la pausa.
                 *
                 * Si está en cargue:
                 * usamos la hora actual.
                 */
                if ($fin) {

                    $finCalculo = $fin;

                } elseif ($pausaActiva) {

                    $finCalculo = Carbon::parse(
                        $pausaActiva->CPAU_FECHAHORAINICIO
                    );

                } else {

                    $finCalculo = $ahora;
                }

                $tiempoTotal = max(
                    0,
                    $inicio->diffInMinutes($finCalculo)
                );

                /*
                 * Las pausas que ya terminaron se descuentan.
                 *
                 * La pausa activa NO se descuenta aquí porque
                 * ya congelamos el reloj en su hora de inicio.
                 */
                $minutosPausasFinalizadas = $minutosPausados
                    - $minutosPausaActiva;

                $tiempoEfectivo = max(
                    0,
                    $tiempoTotal - $minutosPausasFinalizadas
                );
            }
            /*
             * ==========================================================
             * RESPUESTA
             * ==========================================================
             */

            return [
                'CARG_ID' => $cargue->CARG_ID,

                'MUEL_ID' => $cargue->MUEL_ID,
                'MUEL_NOMBRE' => $arrMuelles[$cargue->MUEL_ID]
                    ?? $cargue->MUEL_ID,

                'VEHI_ID' => $cargue->VEHI_ID,
                'VEHI_PLACA' => $arrVehiculos[$cargue->VEHI_ID]
                    ?? $cargue->VEHI_ID,

                'TERC_ID' => $cargue->TERC_ID,
                'TERC_NOMBRE' => $arrTerceros[$cargue->TERC_ID]
                    ?? $cargue->TERC_ID,

                'CARG_BULTOS_PACTADOS' => $cargue->CARG_BULTOS_PACTADOS,

                'CARG_BULTOS_REALES' => $cargue->CARG_BULTOS_REALES,

                'CARG_BULTOS_FALTANTES' => $cargue->CARG_BULTOS_FALTANTES,

                'CARG_BULTOS_SOBRANTES' => $cargue->CARG_BULTOS_SOBRANTES,

                'CARG_HORAINICIOCARGUE' => $cargue->CARG_HORAINICIOCARGUE,

                'CARG_HORAFINCARGUE' => $cargue->CARG_HORAFINCARGUE,

                'CARG_ESTADO' => $cargue->CARG_ESTADO,

                'ESTADO_OPERATIVO' => $estadoOperativo,

                /*
 * PAUSAS
 */
                'TOTAL_PAUSAS' => $totalPausas,

                'MINUTOS_PAUSADOS' => $minutosPausados,

                'MINUTOS_PAUSA_ACTIVA' => $minutosPausaActiva,

                'PAUSA_ACTIVA' => $pausaActiva ? true : false,

                'PAUSA_ID' => $pausaActiva
                    ? $pausaActiva->CPAU_ID
                    : null,

                'PAUSA_CAUSA' => $pausaActiva
                    ? $pausaActiva->CPAU_CAUSA
                    : null,

                'PAUSA_FECHAHORAINICIO' => $pausaActiva
                    ? $pausaActiva->CPAU_FECHAHORAINICIO
                    : null,

                'TIEMPO_TOTAL' => $tiempoTotal,

                'TIEMPO_EFECTIVO' => $tiempoEfectivo,

                /*
                 * AUXILIARES
                 */
                'AUXILIARES' => $auxiliaresCargue
                    ->map(function ($auxiliar) use ($arrTerceros) {

                        return [
                            'CAUX_ID' => $auxiliar->CAUX_ID,

                            'TERC_ID' => $auxiliar->TERC_ID,

                            'TERC_NOMBRE' => $arrTerceros[$auxiliar->TERC_ID]
                                ?? $auxiliar->TERC_ID,

                            'CAUX_ESTADO' => $auxiliar->CAUX_ESTADO,

                            'CAUX_OBSERVACIONES' => $auxiliar->CAUX_OBSERVACIONES,
                        ];

                    })
                    ->values(),

                'TOTAL_AUXILIARES' => $auxiliaresCargue->count(),
            ];
        })->values();

        /*
         * ==============================================================
         * TOTALES GENERALES
         * ==============================================================
         */

        $totalPausas = $cargues->sum('TOTAL_PAUSAS');

        $totalMinutosPausados = $cargues->sum('MINUTOS_PAUSADOS');

        return response()->json([
            'ok' => true,

            'fecha' => $hoy,

            'total_cargues' => $cargues->count(),

            'total_pausas' => $totalPausas,

            'total_minutos_pausados' => $totalMinutosPausados,

            'alertas_asistencia' => $alertasAsistencia,

            'cargues' => $cargues,
        ]);
    }
}
