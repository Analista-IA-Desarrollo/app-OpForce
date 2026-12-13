<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Indicadores de mantenimiento sobre las OT, sus insumos y órdenes de compra:
 * costos por equipo y mes, disponibilidad, MTBF/MTTR, cumplimiento del plan,
 * vida útil consumida y vencimiento de documentos.
 *
 * Costo de una OT = mano de obra + materiales, donde materiales = el mayor entre la
 * suma de sus insumos y la de sus órdenes de compra (las OC salen de los insumos; así
 * no se cuenta dos veces). Fecha de la OT = cierre, o ejecución, o estimada.
 *
 * $filtros comunes: desde, hasta (por defecto, del 1 de enero a hoy), acfi_id (int|int[]),
 * acgr_id (int|int[]), mtti_id, area (clave de Alertas::AREAS).
 */
class ReportesServicio
{
    /** Costo total en un periodo (para el tablero). */
    public static function costoTotal($desde, $hasta, ?array $acfiIds = null): float
    {
        if ($acfiIds !== null && ! $acfiIds) {
            return 0.0;
        }

        return (float) static::ots(['desde' => $desde, 'hasta' => $hasta] + ($acfiIds !== null ? ['acfi_id' => $acfiIds] : []))->sum('total');
    }

    /** Costos por equipo, por mes y por tipo de OT. */
    public static function costos(array $filtros = []): array
    {
        $ots = static::ots($filtros);
        $equipos = static::equipos($filtros)->keyBy('ACFI_ID');
        $porEquipo = $ots->groupBy('ACFI_ID')->map(function ($g, $id) use ($equipos) {
            $e = $equipos[$id] ?? null;

            return [
                'acfi_id' => (int) $id, 'codigo' => $e->ACFI_CODIGO ?? null, 'equipo' => $e->ACFI_DESCRIPCION ?? null, 'grupo' => $e->ACGR_DESCRIPCION ?? null,
                'ots' => $g->count(), 'materiales' => round($g->sum('materiales'), 2), 'mano_obra' => round($g->sum('mano'), 2), 'total' => round($g->sum('total'), 2),
                'preventivo' => round($g->whereIn('tipo', ['PREVENTIVO', 'INSPECCION', 'LEGAL'])->sum('total'), 2),
                'correctivo' => round($g->where('tipo', 'CORRECTIVO')->sum('total'), 2),
            ];
        })->sortByDesc('total')->values();
        $porMes = $ots->groupBy(fn ($o) => substr($o->fecha, 0, 7))->map(fn ($g, $mes) => [
            'mes' => $mes, 'ots' => $g->count(), 'materiales' => round($g->sum('materiales'), 2), 'mano_obra' => round($g->sum('mano'), 2), 'total' => round($g->sum('total'), 2),
        ])->sortKeys()->values();
        $porGrupo = $porEquipo->groupBy('grupo')->map(fn ($g, $k) => ['grupo' => $k ?: 'SIN GRUPO', 'total' => round($g->sum('total'), 2), 'equipos' => $g->count()])->sortByDesc('total')->values();

        return [
            'total' => round($ots->sum('total'), 2),
            'por_equipo' => $porEquipo->all(),
            'por_mes' => $porMes->all(),
            'por_grupo' => $porGrupo->all(),
            'por_tipo' => $ots->groupBy('tipo')->map(fn ($g) => round($g->sum('total'), 2))->all(),
        ];
    }

    /**
     * Disponibilidad = 1 − horas de parada / horas calendario del periodo.
     * Las horas de parada salen de ORTR_HORASPARADA (si falta en una OT cerrada correctiva, cierre − creación).
     */
    public static function disponibilidad(array $filtros = []): array
    {
        [$desde, $hasta] = static::periodo($filtros);
        $horas = max(1, $desde->diffInHours($hasta->copy()->endOfDay()));
        $paradas = static::ots($filtros)->groupBy('ACFI_ID')->map(fn ($g) => $g->sum('parada'));

        return static::equipos($filtros)->map(function ($e) use ($paradas, $horas) {
            $p = (float) ($paradas[$e->ACFI_ID] ?? 0);

            return ['acfi_id' => $e->ACFI_ID, 'codigo' => $e->ACFI_CODIGO, 'equipo' => $e->ACFI_DESCRIPCION, 'grupo' => $e->ACGR_DESCRIPCION,
                'horas_parada' => round($p, 2), 'horas_periodo' => $horas, 'disponibilidad' => round(max(0, 1 - $p / $horas) * 100, 2),
                'estado_operativo' => $e->ACFI_ESTADOOPERATIVO];
        })->values()->all();
    }

    /**
     * MTBF (tiempo medio entre fallas) = horas de operación del periodo / número de fallas (OT correctivas);
     * horas de operación = uso del horómetro en el periodo, o horas calendario si el equipo no lleva horómetro.
     * MTTR (tiempo medio de reparación) = promedio de horas de parada de las correctivas.
     */
    public static function mtbfMttr(array $filtros = []): array
    {
        [$desde, $hasta] = static::periodo($filtros);
        $calendario = max(1, $desde->diffInHours($hasta->copy()->endOfDay()));
        $correctivas = static::ots($filtros)->where('tipo', 'CORRECTIVO')->groupBy('ACFI_ID');

        return static::equipos($filtros)->map(function ($e) use ($correctivas, $desde, $hasta, $calendario) {
            $g = $correctivas[$e->ACFI_ID] ?? collect();
            $medidor = $e->ACFI_MEDIDOR ?: ($e->MTTI_MEDIDOR ?: ($e->ACGR_MEDIDOR ?: 'NINGUNO'));
            $operacion = $medidor === 'HORAS' ? static::uso($e->ACFI_ID, $desde, $hasta) : null;
            $operacion ??= $calendario;
            $n = $g->count();

            return ['acfi_id' => $e->ACFI_ID, 'codigo' => $e->ACFI_CODIGO, 'equipo' => $e->ACFI_DESCRIPCION, 'grupo' => $e->ACGR_DESCRIPCION,
                'fallas' => $n, 'horas_operacion' => round($operacion, 2),
                'mtbf' => $n ? round($operacion / $n, 2) : null,
                'mttr' => $n ? round($g->avg('parada'), 2) : null];
        })->values()->all();
    }

    /** Cumplimiento: OT de rutinas con fecha en el periodo, cerradas y cerradas a tiempo; y el semáforo actual. */
    public static function cumplimiento(array $filtros = []): array
    {
        [$desde, $hasta] = static::periodo($filtros);
        $ids = static::equipos($filtros)->pluck('ACFI_ID');
        $ots = DB::table('ORDENES_TRABAJOS')->whereNull('ORTR_FECHAELIMINADO')->whereIn('ACFI_ID', $ids)->whereNotNull('MTPL_ID')
            ->whereBetween('ORTR_FECHAESTIMADA', [$desde->toDateString(), $hasta->toDateString()])
            ->get(['ORTR_ID', 'ORTR_FECHAESTIMADA', 'ORTR_FECHACIERRE', 'ORTR_ESTADO']);
        $prog = $ots->count();
        $cerradas = $ots->whereNotNull('ORTR_FECHACIERRE');
        $aTiempo = $cerradas->filter(fn ($o) => substr($o->ORTR_FECHACIERRE, 0, 10) <= Carbon::parse($o->ORTR_FECHAESTIMADA)->addDays(3)->toDateString())->count();
        $estados = DB::table('MTTO_PROGRAMACION as r')->join('MTTO_PLANES as p', 'p.MTPL_ID', '=', 'r.MTPL_ID')
            ->whereIn('r.ACFI_ID', $ids)->where('p.MTPL_ACTIVO', true)->whereNull('p.MTPL_FECHAELIMINADO')
            ->select('r.MTPR_ESTADO', DB::raw('count(*) as n'))->groupBy('r.MTPR_ESTADO')->pluck('n', 'MTPR_ESTADO')->all();
        $total = array_sum($estados);

        return [
            'programadas' => $prog, 'cerradas' => $cerradas->count(), 'a_tiempo' => $aTiempo,
            'cumplimiento' => $prog ? round($cerradas->count() / $prog * 100, 2) : null,
            'oportunidad' => $cerradas->count() ? round($aTiempo / $cerradas->count() * 100, 2) : null,
            'estados' => $estados,
            'al_dia_pct' => $total ? round((($estados['AL DIA'] ?? 0) + ($estados['PROXIMO'] ?? 0)) / $total * 100, 2) : null,
        ];
    }

    /** Vida útil consumida: años desde la compra frente a la vida útil, y horas/km frente a la vida del tipo. */
    public static function vidaUtil(array $filtros = []): array
    {
        $hoy = ProgramadorServicio::hoy();

        return static::equipos($filtros)->map(function ($e) use ($hoy) {
            $vida = $e->ACFI_VIDAUTIL ?: $e->MTTI_VIDAUTIL;
            $anios = $e->ACFI_FECHACOMPRA ? round(Carbon::parse($e->ACFI_FECHACOMPRA)->diffInDays($hoy) / 365.25, 2) : null;
            $pctAnios = $vida && $anios !== null ? round($anios / $vida * 100, 2) : null;
            $pctUso = $e->MTTI_VIDAUTILHORAS && $e->ACFI_LECTURAACTUAL !== null ? round($e->ACFI_LECTURAACTUAL / $e->MTTI_VIDAUTILHORAS * 100, 2) : null;

            return ['acfi_id' => $e->ACFI_ID, 'codigo' => $e->ACFI_CODIGO, 'equipo' => $e->ACFI_DESCRIPCION, 'grupo' => $e->ACGR_DESCRIPCION,
                'anios' => $anios, 'vida_anios' => $vida, 'pct_anios' => $pctAnios,
                'lectura' => $e->ACFI_LECTURAACTUAL !== null ? (float) $e->ACFI_LECTURAACTUAL : null, 'vida_uso' => $e->MTTI_VIDAUTILHORAS,
                'pct_uso' => $pctUso, 'pct' => max($pctAnios ?? 0, $pctUso ?? 0) ?: null];
        })->sortByDesc('pct')->values()->all();
    }

    /** Documentos (SOAT, técnico-mecánica, matrícula…) vencidos o que vencen en los próximos N días. */
    public static function documentos(int $dias = 60, array $filtros = []): array
    {
        $hoy = ProgramadorServicio::hoy();
        $ids = static::equipos($filtros)->pluck('ACFI_ID');

        return DB::table('ACTIVOSFICHAS_DOCUMENTOS as d')->join('ACTIVOS_FICHAS as f', 'f.ACFI_ID', '=', 'd.ACFI_ID')
            ->leftJoin('DOCUMENTOS as t', 't.DOCU_ID', '=', 'd.DOCU_ID')
            ->whereNull('d.ACFD_FECHAELIMINADO')->whereNotNull('d.ACFD_FECHAVENCIMIENTO')->whereIn('d.ACFI_ID', $ids)
            ->where('d.ACFD_FECHAVENCIMIENTO', '<=', $hoy->copy()->addDays($dias)->toDateString())
            ->orderBy('d.ACFD_FECHAVENCIMIENTO')
            ->get(['d.ACFD_ID', 'd.ACFI_ID', 'f.ACFI_CODIGO', 'f.ACFI_DESCRIPCION', 't.DOCU_TIPO', 'd.ACFD_FECHAVENCIMIENTO'])
            ->map(fn ($d) => ['acfd_id' => $d->ACFD_ID, 'acfi_id' => $d->ACFI_ID, 'codigo' => $d->ACFI_CODIGO, 'equipo' => $d->ACFI_DESCRIPCION,
                'documento' => $d->DOCU_TIPO, 'vence' => $d->ACFD_FECHAVENCIMIENTO,
                'dias' => (int) $hoy->diffInDays(Carbon::parse($d->ACFD_FECHAVENCIMIENTO), false)])->all();
    }

    /** Indicadores de la hoja de vida de un equipo (desde la compra o el primer registro). */
    public static function indicadoresEquipo(int $acfiId, array $filtros = []): array
    {
        $e = static::equipos(['acfi_id' => $acfiId])->first();
        if (! $e) {
            return [];
        }
        $desde = $filtros['desde'] ?? ($e->ACFI_FECHACOMPRA ?: $e->ACFI_FECHACREADO);
        $f = ['acfi_id' => $acfiId, 'desde' => $desde, 'hasta' => $filtros['hasta'] ?? null];
        $ots = static::ots($f);
        [$d, $h] = static::periodo($f);
        $medidor = $e->ACFI_MEDIDOR ?: ($e->MTTI_MEDIDOR ?: ($e->ACGR_MEDIDOR ?: 'NINGUNO'));
        $uso = $medidor !== 'NINGUNO' ? static::uso($acfiId, $d, $h) : null;
        $total = round($ots->sum('total'), 2);
        $disp = static::disponibilidad($f)[0] ?? null;
        $mt = static::mtbfMttr($f)[0] ?? null;
        $vida = static::vidaUtil(['acfi_id' => $acfiId])[0] ?? null;

        return [
            'costo_total' => $total,
            'costo_preventivo' => round($ots->whereIn('tipo', ['PREVENTIVO', 'INSPECCION', 'LEGAL'])->sum('total'), 2),
            'costo_correctivo' => round($ots->where('tipo', 'CORRECTIVO')->sum('total'), 2),
            'ots' => $ots->count(), 'ots_correctivas' => $ots->where('tipo', 'CORRECTIVO')->count(),
            'medidor' => $medidor, 'uso' => $uso,
            'costo_por_unidad' => $uso ? round($total / $uso, 2) : null, // por hora o por km
            'disponibilidad' => $disp['disponibilidad'] ?? null,
            'mtbf' => $mt['mtbf'] ?? null, 'mttr' => $mt['mttr'] ?? null,
            'vida_util_pct' => $vida['pct'] ?? null, 'vida' => $vida,
        ];
    }

    /** Uso del medidor en el periodo (máx − mín de las lecturas válidas). */
    public static function uso(int $acfiId, $desde, $hasta): ?float
    {
        $r = DB::table('MTTO_LECTURAS')->where('ACFI_ID', $acfiId)->where('MTLE_ESTADO', 'VALIDA')
            ->whereBetween('MTLE_FECHA', [Carbon::parse($desde)->startOfDay(), Carbon::parse($hasta)->endOfDay()])
            ->selectRaw('MAX("MTLE_VALOR") as mx, MIN("MTLE_VALOR") as mn, COUNT(*) as n')->first();

        return $r && $r->n > 1 ? round((float) $r->mx - (float) $r->mn, 2) : null;
    }

    /* ----------------------------------------------------------- consultas */

    /** OT del periodo con sus costos: ORTR_ID, ACFI_ID, tipo, fecha, mano, materiales, total, parada. */
    public static function ots(array $filtros = []): Collection
    {
        [$desde, $hasta] = static::periodo($filtros);
        $ids = static::equipos($filtros)->pluck('ACFI_ID');
        if ($ids->isEmpty()) {
            return collect();
        }
        $ins = DB::table('MANTENIMIENTOS_INSUMOS')->whereNull('MAIN_FECHAELIMINADO')
            ->selectRaw('"ORTR_ID", SUM(COALESCE("MAIN_VALORTOTAL", "MAIN_VALORUNITARIO" * "MAIN_CANTIDAD", 0)) as v')->groupBy('ORTR_ID');
        $oc = DB::table('ORDENES_COMPRAS')->whereNull('ORCO_FECHAELIMINADO')->selectRaw('"ORTR_ID", SUM(COALESCE("ORCO_VALOR", 0)) as v')->groupBy('ORTR_ID');
        $fecha = 'COALESCE(o."ORTR_FECHACIERRE"::date, o."ORTR_FECHAEJECUCION", o."ORTR_FECHAESTIMADA")';

        return DB::table('ORDENES_TRABAJOS as o')
            ->leftJoinSub($ins, 'i', 'i.ORTR_ID', '=', 'o.ORTR_ID')
            ->leftJoinSub($oc, 'c', 'c.ORTR_ID', '=', 'o.ORTR_ID')
            ->whereNull('o.ORTR_FECHAELIMINADO')->where('o.ORTR_ESTADO', '<>', 'RECHAZADA')
            ->whereIn('o.ACFI_ID', $ids)
            ->whereRaw("$fecha between ? and ?", [$desde->toDateString(), $hasta->toDateString()])
            ->selectRaw("o.\"ORTR_ID\", o.\"ACFI_ID\", o.\"ORTR_TIPO\" as tipo, $fecha::text as fecha, o.\"ORTR_FECHACIERRE\" as cierre,
                COALESCE(o.\"ORTR_COSTOMANOOBRA\", 0) as mano, GREATEST(COALESCE(i.v, 0), COALESCE(c.v, 0)) as materiales,
                COALESCE(o.\"ORTR_HORASPARADA\", CASE WHEN o.\"ORTR_TIPO\" = 'CORRECTIVO' AND o.\"ORTR_FECHACIERRE\" IS NOT NULL
                    THEN EXTRACT(EPOCH FROM (o.\"ORTR_FECHACIERRE\" - o.\"ORTR_FECHACREADO\")) / 3600 ELSE 0 END) as parada")
            ->get()
            ->map(function ($o) {
                $o->mano = (float) $o->mano;
                $o->materiales = (float) $o->materiales;
                $o->parada = max(0, (float) $o->parada);
                $o->total = $o->mano + $o->materiales;

                return $o;
            });
    }

    /** Equipos de mantenimiento según filtros, con grupo, tipo y medidores. */
    public static function equipos(array $filtros = []): Collection
    {
        $grupos = null;
        if (! empty($filtros['area'])) {
            $grupos = AlertasServicio::gruposDeArea($filtros['area']);
        }
        if (! empty($filtros['acgr_id'])) {
            $grupos = array_map('intval', (array) $filtros['acgr_id']);
        }

        return DB::table('ACTIVOS_FICHAS as f')
            ->leftJoin('ACTIVOS_GRUPOS as g', 'g.ACGR_ID', '=', 'f.ACGR_ID')
            ->leftJoin('MTTO_TIPOS as t', 't.MTTI_ID', '=', 'f.MTTI_ID')
            ->whereNull('f.ACFI_FECHAELIMINADO')
            ->where(fn ($q) => EquiposServicio::sinTecnologia($q, 'f.ACGR_ID')) // los equipos de TI son de Infraestructura
            ->when(empty($filtros['acfi_id']), fn ($q) => $q->where(fn ($w) => $w->whereNotNull('f.MTTI_ID')
                ->orWhereExists(fn ($s) => $s->select(DB::raw(1))->from('MTTO_PLANES as p')->whereColumn('p.ACFI_ID', 'f.ACFI_ID')->whereNull('p.MTPL_FECHAELIMINADO'))))
            ->when(! empty($filtros['acfi_id']), fn ($q) => $q->whereIn('f.ACFI_ID', (array) $filtros['acfi_id']))
            ->when($grupos !== null, fn ($q) => $q->whereIn('f.ACGR_ID', $grupos))
            ->when(! empty($filtros['mtti_id']), fn ($q) => $q->where('f.MTTI_ID', $filtros['mtti_id']))
            ->orderBy('f.ACFI_CODIGO')
            ->get(['f.ACFI_ID', 'f.ACFI_CODIGO', 'f.ACFI_DESCRIPCION', 'f.ACFI_FECHACOMPRA', 'f.ACFI_FECHACREADO', 'f.ACFI_VIDAUTIL', 'f.ACFI_MEDIDOR',
                'f.ACFI_LECTURAACTUAL', 'f.ACFI_ESTADOOPERATIVO', 'f.ACGR_ID', 'g.ACGR_DESCRIPCION', 'g.ACGR_MEDIDOR', 'f.MTTI_ID', 't.MTTI_NOMBRE',
                't.MTTI_MEDIDOR', 't.MTTI_VIDAUTIL', 't.MTTI_VIDAUTILHORAS']);
    }

    /** @return array{0:Carbon,1:Carbon} */
    public static function periodo(array $filtros): array
    {
        $hoy = ProgramadorServicio::hoy();
        $desde = ! empty($filtros['desde']) ? Carbon::parse($filtros['desde'])->startOfDay() : $hoy->copy()->startOfYear();
        $hasta = ! empty($filtros['hasta']) ? Carbon::parse($filtros['hasta'])->startOfDay() : $hoy->copy();
        if ($hasta->lt($desde)) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return [$desde, $hasta];
    }
}
