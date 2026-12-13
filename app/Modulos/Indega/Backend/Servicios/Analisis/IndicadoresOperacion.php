<?php

namespace App\Modulos\Indega\Backend\Servicios\Analisis;

use App\Modulos\Indega\Backend\Modelos\Auditoria;
use App\Modulos\Indega\Backend\Modelos\Bloqueo;
use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Cita;
use App\Modulos\Indega\Backend\Modelos\Devolucion;
use App\Modulos\Indega\Backend\Modelos\EquipoUso;
use App\Modulos\Indega\Backend\Modelos\Manifiesto;
use App\Modulos\Indega\Backend\Modelos\MovimientoEnvase;
use App\Modulos\Indega\Backend\Servicios\Despacho\AuditoriaServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\BloqueosServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ConfiguracionServicio;
use App\Modulos\Indega\Backend\Servicios\Planeacion\CapacidadServicio;
use App\Modulos\Indega\Backend\Servicios\Retornos\DevolucionesServicio;
use Illuminate\Support\Carbon;

/**
 * Indicadores del día completo (lo que se mide en cada pieza del tablero), para el mismo periodo que eligen
 * Indicadores y Reportes: cumplimiento de citas, tiempo en patio y en puerta, cargue, auditoría, devoluciones,
 * envases, bloqueos, equipos y planeado vs real. Complementa al Motor (marbetes), no lo reemplaza.
 */
class IndicadoresOperacion
{
    public function __construct(protected CapacidadServicio $capacidad) {}

    protected static function prom(array $xs): ?float
    {
        return $xs ? round(array_sum($xs) / count($xs), 1) : null;
    }

    public function calcular(Bodega $b, int $desdeMs, int $hastaMs): array
    {
        $d = Carbon::createFromTimestampMs($desdeMs);
        $h = Carbon::createFromTimestampMs($hastaMs);
        $tol = (int) ConfiguracionServicio::param($b, 'citaToleranciaMin');

        // Citas y patio
        $citas = Cita::where('BODE_ID', $b->BODE_ID)->whereBetween('CITA_FECHA', [$d->toDateString(), $h->toDateString()])->get();
        $conHora = $citas->filter(fn ($c) => $c->CITA_INICIO && $c->CITA_LLEGADAAT && ! $c->CITA_SINCITA);
        $desfases = $conHora->map(fn ($c) => ($c->CITA_LLEGADAAT->getTimestamp() - $c->CITA_INICIO->getTimestamp()) / 60)->values()->all();
        $aTiempo = count(array_filter($desfases, fn ($x) => abs($x) <= $tol));
        $patio = $citas->filter(fn ($c) => $c->CITA_LLEGADAAT && $c->CITA_PUERTAAT)->map(fn ($c) => max(0, $c->CITA_PUERTAAT->getTimestamp() - $c->CITA_LLEGADAAT->getTimestamp()) / 60)->values()->all();
        $usoPuerta = $citas->filter(fn ($c) => $c->CITA_PUERTA && $c->CITA_PUERTAAT)->groupBy('CITA_PUERTA')->map->count()->all();

        // Manifiestos y cargue
        $manis = Manifiesto::where('BODE_ID', $b->BODE_ID)->where('MANI_ESTADO', 'cerrado')->whereBetween('MANI_CARGUEFIN', [$d, $h])->withCount('pallets')->get();
        $cargue = $manis->filter(fn ($m) => $m->MANI_CARGUEINICIO)->map(fn ($m) => max(1, $m->MANI_CARGUEFIN->getTimestamp() - $m->MANI_CARGUEINICIO->getTimestamp()) / 60)->values()->all();
        $puertaMin = $citas->filter(fn ($c) => $c->CITA_PUERTAAT && $c->CITA_SALIDAAT)->map(fn ($c) => max(0, $c->CITA_SALIDAAT->getTimestamp() - $c->CITA_PUERTAAT->getTimestamp()) / 60)->values()->all();
        $salidas = $citas->filter(fn ($c) => $c->CITA_SALIDAAT && $c->CITA_SALIDAAT->between($d, $h));
        $conManifiesto = Manifiesto::where('BODE_ID', $b->BODE_ID)->where('MANI_ESTADO', 'cerrado')->whereIn('MANI_CAMION', $salidas->pluck('CITA_CAMION')->filter())->pluck('MANI_CAMION')->flip();
        $sinManifiesto = $salidas->filter(fn ($c) => ! $c->CITA_CAMION || ! isset($conManifiesto[$c->CITA_CAMION]))->count();
        $minCargue = array_sum($cargue);

        // Auditoría
        $aud = Auditoria::where('BODE_ID', $b->BODE_ID)->whereBetween('AUDI_FECHA', [$d, $h])->get();
        $errTipos = [];
        foreach ($aud->where('AUDI_RESULTADO', 'error') as $a) {
            foreach ($a->AUDI_ERRORES ?? [] as $e) {
                $errTipos[$e['tipo']] = ($errTipos[$e['tipo']] ?? 0) + 1;
            }
        }

        // Devoluciones y envases
        $dev = Devolucion::where('BODE_ID', $b->BODE_ID)->whereBetween('DEVO_FECHA', [$d, $h])->get();
        $devUnd = (int) $dev->sum('DEVO_CANTIDAD');
        $env = MovimientoEnvase::where('BODE_ID', $b->BODE_ID)->whereBetween('ENVA_FECHA', [$d, $h])->get();
        $sal = (int) $env->where('ENVA_MOVIMIENTO', 'salida')->sum('ENVA_CANTIDAD');
        $ret = (int) $env->where('ENVA_MOVIMIENTO', 'retorno')->sum('ENVA_CANTIDAD');

        // Bloqueos (horas bloqueadas dentro del periodo)
        $bloq = Bloqueo::where('BODE_ID', $b->BODE_ID)->where('BLOQ_DESDE', '<=', $h)->where(fn ($q) => $q->whereNull('BLOQ_HASTA')->orWhere('BLOQ_HASTA', '>=', $d))->get();
        $horasBloq = $bloq->sum(fn ($x) => max(0, min($h->getTimestamp(), ($x->BLOQ_HASTA ?? now())->getTimestamp()) - max($d->getTimestamp(), $x->BLOQ_DESDE->getTimestamp())) / 3600);

        // Equipos
        $usos = EquipoUso::whereHas('equipo', fn ($q) => $q->where('BODE_ID', $b->BODE_ID))->whereBetween('EQUS_INICIO', [$d, $h])->get();

        return [
            'citas' => ['total' => $citas->whereNotIn('CITA_ESTADO', ['cancelada'])->count(), 'conHora' => $conHora->count(), 'aTiempo' => $aTiempo,
                'cumplimiento' => $conHora->count() ? (int) round($aTiempo / $conHora->count() * 100) : null,
                'retrasoProm' => self::prom(array_values(array_filter($desfases, fn ($x) => $x > $tol))), 'sinCita' => $citas->where('CITA_SINCITA', true)->count(),
                'noLlegaron' => $citas->where('CITA_ESTADO', 'no_llego')->count(), 'usoPuerta' => $usoPuerta, 'toleranciaMin' => $tol],
            'patio' => ['tiempoProm' => self::prom($patio), 'tiempoMax' => $patio ? round(max($patio), 1) : null, 'tiempoPuertaProm' => self::prom($puertaMin)],
            'cargue' => ['camiones' => $manis->count(), 'tiempoProm' => self::prom($cargue), 'pallets' => (int) $manis->sum('pallets_count'),
                'palletsHora' => $minCargue > 0 ? round($manis->sum('pallets_count') / ($minCargue / 60), 1) : null, 'salidasSinManifiesto' => $sinManifiesto,
                'parciales' => $manis->where('MANI_PARCIAL', true)->count()],
            'auditoria' => ['auditados' => $aud->count(), 'conError' => $aud->where('AUDI_RESULTADO', 'error')->count(),
                'pctError' => $aud->count() ? (int) round($aud->where('AUDI_RESULTADO', 'error')->count() / $aud->count() * 100) : null, 'porTipo' => $errTipos],
            'devoluciones' => ['lineas' => $dev->count(), 'unidades' => $devUnd, 'porMotivo' => $dev->groupBy('DEVO_MOTIVO')->map(fn ($g) => (int) $g->sum('DEVO_CANTIDAD'))->all(),
                'pctErrorBodega' => $devUnd ? (int) round($dev->where('DEVO_MOTIVO', 'error_despacho')->sum('DEVO_CANTIDAD') / $devUnd * 100) : null],
            'envases' => ['salieron' => $sal, 'volvieron' => $ret, 'tasaRetorno' => $sal ? (int) round($ret / $sal * 100) : null, 'saldo' => $sal - $ret + (int) $env->where('ENVA_MOVIMIENTO', 'ajuste')->sum('ENVA_CANTIDAD')],
            'bloqueos' => ['total' => $bloq->count(), 'activos' => $bloq->whereNull('BLOQ_HASTA')->count(), 'horas' => round($horasBloq, 1),
                'porCategoria' => $bloq->groupBy('BLOQ_CATEGORIA')->map->count()->all()],
            'equipos' => ['horasUso' => round((float) $usos->sum('EQUS_HORAS'), 1), 'fallas' => $usos->whereNotNull('EQUS_FALLA')->count()],
            'planeacion' => $this->capacidad->planeadoVsReal($b, $d, $h),
            // Para pintar: nombres de los motivos/errores/categorías y umbrales de la bodega.
            'etiquetas' => ['motivos' => DevolucionesServicio::MOTIVOS, 'errores' => AuditoriaServicio::ERRORES, 'categorias' => BloqueosServicio::CATEGORIAS],
            'metas' => ['patioAlertaMin' => (int) ConfiguracionServicio::param($b, 'patioAlertaMin')],
        ];
    }
}
