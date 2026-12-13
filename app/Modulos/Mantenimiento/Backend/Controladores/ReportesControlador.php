<?php

namespace App\Modulos\Mantenimiento\Backend\Controladores;

use App\Modulos\Mantenimiento\Backend\Controladores\Concerns\Consultas;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Mantenimiento · Reportes: costos por equipo/grupo/mes, cumplimiento del plan, disponibilidad
 * y MTBF/MTTR, vida útil consumida y documentos por vencer. Exporta a Excel y PDF.
 *
 * Definiciones (las mismas en pantalla, Excel y PDF):
 *  - Costo = repuestos (o sus compras) + mano de obra de las OT cerradas en el periodo.
 *  - Cumplimiento = OT preventivas/inspección/legales cerradas a tiempo (hasta su fecha estimada + 3 días)
 *    sobre las que vencían en el periodo.
 *  - Disponibilidad = 1 − horas de parada / horas calendario del periodo.
 *  - MTTR = horas de parada de correctivas / número de correctivas. MTBF = horas de uso (horómetro) u horas
 *    calendario / número de correctivas.
 */
class ReportesControlador extends Controller
{
    use Consultas;

    public function index(Request $request)
    {
        if (! $this->listo()) {
            return view('mantenimiento::reportes.index', ['listo' => false] + $this->comunes());
        }

        return view('mantenimiento::reportes.index', ['listo' => true] + $this->datos($request) + ['grupos' => $this->grupos()] + $this->comunes());
    }

    public function pdf(Request $request)
    {
        $d = $this->datos($request);
        $pdf = Pdf::loadView('mantenimiento::reportes.pdf', $d + $this->comunes())->setPaper('letter', 'landscape');

        return $pdf->stream('Mantenimiento_'.$d['desde']->format('Ymd').'_'.$d['hasta']->format('Ymd').'.pdf');
    }

    public function excel(Request $request)
    {
        $d = $this->datos($request);
        $libro = new Spreadsheet;
        $libro->getProperties()->setCreator('EcoGestion')->setTitle('Reporte de mantenimiento');
        $hojas = [
            'Costos por equipo' => [['Código', 'Equipo', 'Tipo', 'Grupo', 'OT', 'Repuestos', 'Mano de obra', 'Total', 'Uso', 'Costo por uso'],
                $d['costoEquipos']->map(fn ($r) => [$r->codigo, $r->nombre, $r->tipo, $r->grupo, $r->ots, $r->repuestos, $r->mano, $r->total, $r->uso, $r->costoUso])],
            'Costos por mes' => [['Mes', 'Repuestos', 'Mano de obra', 'Total', 'OT cerradas'], $d['costoMeses']->map(fn ($r) => [$r->mes, $r->repuestos, $r->mano, $r->total, $r->ots])],
            'Costos por grupo' => [['Grupo', 'Equipos', 'OT', 'Total'], $d['costoGrupos']->map(fn ($r) => [$r->grupo, $r->equipos, $r->ots, $r->total])],
            'Cumplimiento' => [['Código', 'Equipo', 'Rutina', 'Vencía', 'Cerrada', 'A tiempo'], $d['cumplimiento']['filas']->map(fn ($r) => [$r->codigo, $r->equipo, $r->rutina, $r->vence, $r->cierre, $r->aTiempo === null ? 'Pendiente' : ($r->aTiempo ? 'Sí' : 'No')])],
            'Disponibilidad' => [['Código', 'Equipo', 'Correctivas', 'Horas parada', 'Disponibilidad %', 'MTTR h', 'MTBF h'], $d['confiabilidad']->map(fn ($r) => [$r->codigo, $r->nombre, $r->fallas, $r->parada, round($r->disponibilidad, 2), $r->mttr, $r->mtbf])],
            'Vida útil' => [['Código', 'Equipo', 'Tipo', 'Base', 'Consumido %', 'Costo acumulado', 'Precio de compra'], $d['vida']->map(fn ($r) => [$r->codigo, $r->nombre, $r->tipo, $r->txt, round($r->pct, 1), $r->costo, $r->precio])],
            'Documentos' => [['Código', 'Equipo', 'Documento', 'Vence', 'Días'], $d['documentos']->map(fn ($r) => [$r->codigo, $r->nombre, $r->documento, $r->vence, $r->dias])],
        ];
        $i = 0;
        foreach ($hojas as $nombre => [$cab, $filas]) {
            $h = $i++ === 0 ? $libro->getActiveSheet() : $libro->createSheet();
            $h->setTitle(mb_substr($nombre, 0, 31));
            $h->fromArray($cab, null, 'A1');
            $h->fromArray($filas->map(fn ($f) => array_map(fn ($v) => $v === null ? '' : $v, $f))->values()->all(), null, 'A2', true);
            $ult = chr(64 + count($cab));
            $h->getStyle('A1:'.$ult.'1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $h->getStyle('A1:'.$ult.'1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('A4501F');
            foreach (range('A', $ult) as $c) {
                $h->getColumnDimension($c)->setAutoSize(true);
            }
            $h->freezePane('A2');
            $h->setAutoFilter('A1:'.$ult.max(1, $filas->count() + 1));
        }
        $libro->setActiveSheetIndex(0);
        $nombre = 'Mantenimiento_'.$d['desde']->format('Ymd').'_'.$d['hasta']->format('Ymd').'.xlsx';

        return response()->streamDownload(fn () => (new Xlsx($libro))->save('php://output'), $nombre, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /* ------------------------------------------------------------------ */

    protected function datos(Request $request): array
    {
        $desde = $this->fecha($request->input('desde')) ?? now()->startOfYear();
        $hasta = ($this->fecha($request->input('hasta')) ?? now())->endOfDay();
        if ($desde->gt($hasta)) {
            [$desde, $hasta] = [$hasta->copy()->startOfDay(), $desde->copy()->endOfDay()];
        }
        $f = $request->only(['area', 'grupo']);
        $equipos = $this->filtrar($this->equipos(), $f)->get()->keyBy('ACFI_ID');
        $ids = $equipos->keys();

        // OT cerradas en el periodo con su costo
        $ots = DB::table('ORDENES_TRABAJOS')->whereNull('ORTR_FECHAELIMINADO')->whereIn('ACFI_ID', $ids->all() ?: [0])
            ->whereBetween('ORTR_FECHACIERRE', [$desde, $hasta])->get();
        $ins = DB::table('MANTENIMIENTOS_INSUMOS')->whereNull('MAIN_FECHAELIMINADO')->whereIn('ORTR_ID', $ots->pluck('ORTR_ID')->all() ?: [0])
            ->groupBy('ORTR_ID')->selectRaw('"ORTR_ID", SUM(COALESCE("MAIN_VALORTOTAL", COALESCE("MAIN_VALORUNITARIO",0)*COALESCE("MAIN_CANTIDAD",0))) as v')->pluck('v', 'ORTR_ID');
        $oc = DB::table('ORDENES_COMPRAS')->whereNull('ORCO_FECHAELIMINADO')->whereIn('ORTR_ID', $ots->pluck('ORTR_ID')->all() ?: [0])
            ->groupBy('ORTR_ID')->selectRaw('"ORTR_ID", SUM(COALESCE("ORCO_VALOR",0)) as v')->pluck('v', 'ORTR_ID');
        $ots = $ots->map(function ($o) use ($ins, $oc) {
            $o->repuestos = max((float) ($ins[$o->ORTR_ID] ?? 0), (float) ($oc[$o->ORTR_ID] ?? 0));
            $o->mano = (float) $o->ORTR_COSTOMANOOBRA;
            $o->total = $o->repuestos + $o->mano;

            return $o;
        });

        // Uso en el periodo (horas/km) por equipo, desde las lecturas válidas
        $uso = DB::table('MTTO_LECTURAS')->where('MTLE_ESTADO', 'VALIDA')->whereIn('ACFI_ID', $ids->all() ?: [0])->whereBetween('MTLE_FECHA', [$desde, $hasta])
            ->groupBy('ACFI_ID')->selectRaw('"ACFI_ID", MAX("MTLE_VALOR") - MIN("MTLE_VALOR") as uso')->pluck('uso', 'ACFI_ID');

        $costoEquipos = $ots->groupBy('ACFI_ID')->map(function ($g, $id) use ($equipos, $uso) {
            $e = $equipos[$id];
            $u = isset($uso[$id]) && (float) $uso[$id] > 0 ? (float) $uso[$id] : null;
            $total = $g->sum('total');

            return (object) ['id' => $id, 'codigo' => $e->ACFI_CODIGO, 'nombre' => $e->ACFI_DESCRIPCION, 'tipo' => $e->MTTI_NOMBRE, 'grupo' => $e->ACGR_DESCRIPCION, 'icono' => $e->MTTI_ICONO,
                'ots' => $g->count(), 'repuestos' => $g->sum('repuestos'), 'mano' => $g->sum('mano'), 'total' => $total,
                'uso' => $u, 'unidad' => static::unidad($e->MEDIDOR), 'costoUso' => $u ? round($total / $u, 2) : null];
        })->sortByDesc('total')->values();

        $costoGrupos = $costoEquipos->groupBy('grupo')->map(fn ($g, $k) => (object) ['grupo' => $k ?: 'SIN GRUPO', 'equipos' => $g->count(), 'ots' => $g->sum('ots'), 'total' => $g->sum('total')])->sortByDesc('total')->values();

        $meses = collect();
        for ($m = $desde->copy()->startOfMonth(); $m->lte($hasta); $m->addMonth()) {
            $meses[$m->format('Y-m')] = (object) ['mes' => $m->format('Y-m'), 'etiqueta' => ucfirst($m->translatedFormat('M y')), 'repuestos' => 0, 'mano' => 0, 'total' => 0, 'ots' => 0];
        }
        foreach ($ots as $o) {
            $k = substr($o->ORTR_FECHACIERRE, 0, 7);
            if (isset($meses[$k])) {
                $meses[$k]->repuestos += $o->repuestos;
                $meses[$k]->mano += $o->mano;
                $meses[$k]->total += $o->total;
                $meses[$k]->ots++;
            }
        }
        $porTipoOt = $ots->groupBy(fn ($o) => $o->ORTR_TIPO ?: 'CORRECTIVO')->map(fn ($g) => (object) ['n' => $g->count(), 'total' => $g->sum('total')]);

        return [
            'desde' => $desde, 'hasta' => $hasta, 'f' => $f, 'totalEquipos' => $ids->count(),
            'resumen' => ['costo' => $ots->sum('total'), 'ots' => $ots->count(), 'repuestos' => $ots->sum('repuestos'), 'mano' => $ots->sum('mano'), 'porTipo' => $porTipoOt],
            'costoEquipos' => $costoEquipos, 'costoGrupos' => $costoGrupos, 'costoMeses' => $meses->values(),
            'cumplimiento' => $this->cumplimiento($ids, $desde, $hasta, $equipos),
            'confiabilidad' => $this->confiabilidad($ids, $desde, $hasta, $equipos, $uso),
            'vida' => $this->vida($equipos),
            'documentos' => $this->documentos($ids, $equipos),
        ];
    }

    protected function cumplimiento(Collection $ids, Carbon $desde, Carbon $hasta, Collection $equipos): array
    {
        $filas = DB::table('ORDENES_TRABAJOS as o')->leftJoin('MTTO_PLANES as pl', 'pl.MTPL_ID', '=', 'o.MTPL_ID')
            ->whereNull('o.ORTR_FECHAELIMINADO')->whereIn('o.ACFI_ID', $ids->all() ?: [0])->whereIn('o.ORTR_TIPO', ['PREVENTIVO', 'INSPECCION', 'LEGAL'])
            ->where('o.ORTR_ESTADO', '!=', 'RECHAZADA')->whereBetween('o.ORTR_FECHAESTIMADA', [$desde->toDateString(), $hasta->toDateString()])
            ->orderBy('o.ORTR_FECHAESTIMADA')->get(['o.ORTR_ID', 'o.ACFI_ID', 'o.ORTR_FECHAESTIMADA', 'o.ORTR_FECHACIERRE', 'o.ORTR_DESCRIPCION', 'pl.MTPL_NOMBRE'])
            ->map(function ($o) use ($equipos) {
                $limite = Carbon::parse($o->ORTR_FECHAESTIMADA)->addDays(3)->endOfDay();
                $a = $o->ORTR_FECHACIERRE ? Carbon::parse($o->ORTR_FECHACIERRE)->lte($limite) : (now()->gt($limite) ? false : null);

                return (object) ['ot' => $o->ORTR_ID, 'codigo' => $equipos[$o->ACFI_ID]->ACFI_CODIGO ?? '', 'equipo' => $equipos[$o->ACFI_ID]->ACFI_DESCRIPCION ?? '',
                    'rutina' => $o->MTPL_NOMBRE ?: Str::limit($o->ORTR_DESCRIPCION, 60), 'vence' => Carbon::parse($o->ORTR_FECHAESTIMADA)->format('d/m/Y'),
                    'cierre' => $o->ORTR_FECHACIERRE ? Carbon::parse($o->ORTR_FECHACIERRE)->format('d/m/Y') : '', 'aTiempo' => $a];
            });
        $evaluadas = $filas->whereNotNull('aTiempo');
        $estados = DB::table('MTTO_PROGRAMACION as pr')->join('MTTO_PLANES as pl', 'pl.MTPL_ID', '=', 'pr.MTPL_ID')->where('pl.MTPL_ACTIVO', true)->whereNull('pl.MTPL_FECHAELIMINADO')
            ->whereIn('pr.ACFI_ID', $ids->all() ?: [0])->groupBy('pr.MTPR_ESTADO')->selectRaw('"pr"."MTPR_ESTADO" as e, COUNT(*) as n')->pluck('n', 'e');
        $conDatos = $estados->except('SIN DATOS')->sum();

        return [
            'filas' => $filas, 'aTiempo' => $evaluadas->where('aTiempo', true)->count(), 'tarde' => $evaluadas->where('aTiempo', false)->count(), 'pendientes' => $filas->whereNull('aTiempo')->count(),
            'pct' => $evaluadas->count() ? $evaluadas->where('aTiempo', true)->count() / $evaluadas->count() * 100 : null,
            'estados' => $estados, 'alDiaPct' => $conDatos ? (($estados['AL DIA'] ?? 0) + ($estados['PROXIMO'] ?? 0)) / $conDatos * 100 : null,
        ];
    }

    protected function confiabilidad(Collection $ids, Carbon $desde, Carbon $hasta, Collection $equipos, Collection $uso): Collection
    {
        $horasPeriodo = max(1, $desde->diffInHours($hasta));
        $ots = DB::table('ORDENES_TRABAJOS')->whereNull('ORTR_FECHAELIMINADO')->whereIn('ACFI_ID', $ids->all() ?: [0])
            ->where(fn ($w) => $w->whereBetween('ORTR_FECHACIERRE', [$desde, $hasta])->orWhere(fn ($x) => $x->whereNull('ORTR_FECHACIERRE')->where('ORTR_TIPO', 'CORRECTIVO')->whereBetween('ORTR_FECHACREADO', [$desde, $hasta])))
            ->get(['ACFI_ID', 'ORTR_TIPO', 'ORTR_HORASPARADA', 'ORTR_FECHACIERRE'])->groupBy('ACFI_ID');

        return $equipos->map(function ($e) use ($ots, $horasPeriodo, $uso) {
            $g = $ots[$e->ACFI_ID] ?? collect();
            $correctivas = $g->where('ORTR_TIPO', 'CORRECTIVO');
            $parada = (float) $g->sum(fn ($o) => (float) $o->ORTR_HORASPARADA);
            $paradaCorr = (float) $correctivas->sum(fn ($o) => (float) $o->ORTR_HORASPARADA);
            $operacion = $e->MEDIDOR === 'HORAS' && isset($uso[$e->ACFI_ID]) && (float) $uso[$e->ACFI_ID] > 0 ? (float) $uso[$e->ACFI_ID] : $horasPeriodo - $parada;
            $n = $correctivas->count();

            return (object) ['id' => $e->ACFI_ID, 'codigo' => $e->ACFI_CODIGO, 'nombre' => $e->ACFI_DESCRIPCION, 'icono' => $e->MTTI_ICONO, 'fallas' => $n, 'parada' => round($parada, 1),
                'disponibilidad' => max(0, 100 - $parada / $horasPeriodo * 100), 'mttr' => $n ? round($paradaCorr / $n, 1) : null, 'mtbf' => $n ? round($operacion / $n, 1) : null,
                'base' => $e->MEDIDOR === 'HORAS' && isset($uso[$e->ACFI_ID]) ? 'horómetro' : 'calendario'];
        })->sortBy([['disponibilidad', 'asc'], ['fallas', 'desc']])->values();
    }

    protected function vida(Collection $equipos): Collection
    {
        $tipos = DB::table('MTTO_TIPOS')->get()->keyBy('MTTI_ID');
        $costos = DB::table('ORDENES_TRABAJOS')->whereNull('ORTR_FECHAELIMINADO')->whereIn('ACFI_ID', $equipos->keys()->all() ?: [0])->whereNotNull('ORTR_FECHACIERRE')->get(['ORTR_ID', 'ACFI_ID']);
        $porOt = $this->costosPorOt($costos->pluck('ORTR_ID'));
        $costoEq = $costos->groupBy('ACFI_ID')->map(fn ($g) => $g->sum(fn ($o) => $porOt[$o->ORTR_ID] ?? 0));
        $precios = DB::table('ACTIVOS_FICHAS')->whereIn('ACFI_ID', $equipos->keys()->all() ?: [0])->pluck('ACFI_PRECIOCOMPRA', 'ACFI_ID');
        $vida = DB::table('ACTIVOS_FICHAS')->whereIn('ACFI_ID', $equipos->keys()->all() ?: [0])->pluck('ACFI_VIDAUTIL', 'ACFI_ID');

        return $equipos->map(function ($e) use ($tipos, $costoEq, $precios, $vida) {
            $t = $tipos[$e->MTTI_ID] ?? null;
            $pct = null;
            $txt = '';
            if ($t && $t->MTTI_VIDAUTILHORAS && $e->ACFI_LECTURAACTUAL !== null) {
                $pct = (float) $e->ACFI_LECTURAACTUAL / $t->MTTI_VIDAUTILHORAS * 100;
                $txt = static::num($e->ACFI_LECTURAACTUAL).' de '.static::num($t->MTTI_VIDAUTILHORAS).' '.static::unidad($e->MEDIDOR);
            } elseif (($anios = $t->MTTI_VIDAUTIL ?? $vida[$e->ACFI_ID] ?? null) && $e->ACFI_FECHACOMPRA) {
                $usados = Carbon::parse($e->ACFI_FECHACOMPRA)->diffInDays(now()) / 365;
                $pct = $usados / $anios * 100;
                $txt = static::num($usados, 1).' de '.$anios.' años';
            }
            if ($pct === null) {
                return null;
            }

            return (object) ['id' => $e->ACFI_ID, 'codigo' => $e->ACFI_CODIGO, 'nombre' => $e->ACFI_DESCRIPCION, 'tipo' => $e->MTTI_NOMBRE, 'icono' => $e->MTTI_ICONO,
                'pct' => $pct, 'txt' => $txt, 'costo' => (float) ($costoEq[$e->ACFI_ID] ?? 0), 'precio' => $precios[$e->ACFI_ID] !== null ? (float) $precios[$e->ACFI_ID] : null];
        })->filter()->sortByDesc('pct')->values();
    }

    protected function documentos(Collection $ids, Collection $equipos): Collection
    {
        return DB::table('ACTIVOSFICHAS_DOCUMENTOS as d')->leftJoin('DOCUMENTOS as t', 't.DOCU_ID', '=', 'd.DOCU_ID')
            ->whereIn('d.ACFI_ID', $ids->all() ?: [0])->whereNull('d.ACFD_FECHAELIMINADO')->whereNotNull('d.ACFD_FECHAVENCIMIENTO')
            ->where('d.ACFD_FECHAVENCIMIENTO', '<=', now()->addDays(60))->orderBy('d.ACFD_FECHAVENCIMIENTO')->get(['d.ACFI_ID', 'd.ACFD_FECHAVENCIMIENTO', 't.DOCU_TIPO'])
            ->map(fn ($d) => (object) ['id' => $d->ACFI_ID, 'codigo' => $equipos[$d->ACFI_ID]->ACFI_CODIGO ?? '', 'nombre' => $equipos[$d->ACFI_ID]->ACFI_DESCRIPCION ?? '',
                'documento' => $d->DOCU_TIPO ?: 'Documento', 'vence' => Carbon::parse($d->ACFD_FECHAVENCIMIENTO)->format('d/m/Y'),
                'dias' => (int) now()->startOfDay()->diffInDays(Carbon::parse($d->ACFD_FECHAVENCIMIENTO), false)]);
    }

    protected function fecha($v): ?Carbon
    {
        try {
            return $v ? Carbon::parse($v)->startOfDay() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
