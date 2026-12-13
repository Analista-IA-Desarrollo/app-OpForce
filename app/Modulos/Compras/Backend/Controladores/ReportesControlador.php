<?php

namespace App\Modulos\Compras\Backend\Controladores;

use App\Modulos\Compras\Backend\Modelos\Item;
use App\Modulos\Compras\Backend\Modelos\Solicitud;
use App\Modulos\Compras\Backend\Servicios\ComprasMetricasServicio;
use App\Modulos\Compras\Backend\Servicios\ComprasServicio;
use App\Modulos\Indicadores\Backend\Servicios\PeriodoServicio;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Compras · Informe (KPIs, metas, hallazgos, proveedores) e historial.
 */
class ReportesControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function datos(Request $request): array
    {
        ComprasServicio::autorizar('gestionar');
        $p = PeriodoServicio::make($request->query('periodo', '30d'));
        $empl = ComprasServicio::empresa();
        $mx = new ComprasMetricasServicio($p, $empl);
        $m = $mx->calcular($p->desde, $p->hasta);
        $v = $mx->calcular($p->prevDesde, $p->prevHasta);
        $b = $mx->backlog();

        return compact('p', 'empl', 'mx', 'm', 'v', 'b') + ['h' => $mx->hallazgos($m, $v, $b), 'serie' => $mx->serie(), 'area' => $mx->resumenArea()];
    }

    public function index(Request $request)
    {
        $d = $this->datos($request);

        return view('compras::reportes', $d + ['empresas' => ComprasServicio::empresas(), 'periodo' => $d['p'], 'metas' => ComprasMetricasServicio::METAS]);
    }

    public function excel(Request $request)
    {
        $d = $this->datos($request);
        ['m' => $m, 'v' => $v, 'h' => $h, 'p' => $p] = $d;
        $book = new Spreadsheet;
        $hoja = function (string $titulo, array $cols, array $rows) use ($book) {
            $sh = $book->getSheetCount() === 1 && $book->getActiveSheet()->getTitle() === 'Worksheet' ? $book->getActiveSheet() : $book->createSheet();
            $sh->setTitle($titulo);
            $sh->fromArray($cols, null, 'A1');
            if ($rows) {
                // Auditoría 2026-12: textos de usuario sin fórmulas (los números no se tocan).
                $sh->fromArray(array_map(fn ($r) => array_map('celda_segura', $r), $rows), null, 'A2');
            }
            $last = $sh->getHighestColumn();
            $sh->getStyle("A1:{$last}1")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $sh->getStyle("A1:{$last}1")->getFill()->setFillType('solid')->getStartColor()->setRGB('5662B9');
            foreach (range('A', $last) as $c) {
                $sh->getColumnDimension($c)->setAutoSize(true);
            }
            $sh->freezePane('A2');
        };
        $var = fn ($a, $b) => ($b ?? 0) != 0 && $a !== null ? round(($a - $b) / abs($b) * 100, 1) : null;
        $hoja('Resumen', ['Indicador', 'Periodo', 'Periodo anterior', 'Variación %', 'Meta', 'Estado'], [
            ['Solicitudes recibidas', $m['nSolicitudes'], $v['nSolicitudes'], $var($m['nSolicitudes'], $v['nSolicitudes']), '', ''],
            ['Valor solicitado', round($m['valor']), round($v['valor']), $var($m['valor'], $v['valor']), '', ''],
            ['Gasto en órdenes', round($m['gasto']), round($v['gasto']), $var($m['gasto'], $v['gasto']), '', ''],
            ['Ahorro neto', round($m['ahorroNeto']), round($v['ahorroNeto']), $var($m['ahorroNeto'], $v['ahorroNeto']), '', ''],
            ...collect(ComprasMetricasServicio::METAS)->map(fn ($meta, $k) => [$meta[0], $m[$k] !== null ? round($m[$k], 1) : null, $v[$k] !== null ? round($v[$k], 1) : null, $var($m[$k], $v[$k]), ($meta[2] === 'up' ? '≥ ' : '≤ ').$meta[1].' '.$meta[3], ComprasMetricasServicio::estado($k, $m[$k]) ?? 'sin datos'])->values()->all(),
        ]);
        $hoja('Hallazgos', ['Nivel', 'Hallazgo', 'Detalle'], array_map(fn ($x) => [['crit' => 'Crítico', 'warn' => 'Atención', 'info' => 'Info', 'ok' => 'Bien'][$x['level']], $x['title'], $x['detail']], $h));
        $hoja('Proveedores', ['Proveedor', 'Órdenes', 'Gasto', '% del gasto', 'Ítems', 'Cerrados', '% cierre', 'Entrega prom. (d)', 'Atrasados 5+ d'],
            $m['proveedores']->map(fn ($r) => [$r['proveedor'], $r['ordenes'], round($r['gasto']), round($r['pct'], 1), $r['items'], $r['cerrados'], round($r['pctCierre'], 1), $r['entrega'] !== null ? round($r['entrega'], 1) : null, $r['atrasados']])->all());
        $hoja('Centros', ['Centro', 'Solicitudes', 'Valor estimado', '% del total', '% acumulado'], $m['centros']->map(fn ($r) => [$r['centro'], $r['solicitudes'], round($r['valor']), round($r['pct'], 1), round($r['acum'], 1)])->all());
        $hoja('Productos', ['Código', 'Producto', 'Solicitudes', 'Cantidad', 'Valor estimado'], $m['productos']->map(fn ($r) => [$r['codigo'], $r['producto'], $r['solicitudes'], $r['cantidad'], round($r['valor'])])->all());
        $hoja('Sobrecostos', ['Orden', 'Producto', 'Proveedor', 'Precio pagado', 'Mejor proveedor', 'Mejor precio', 'Cantidad', 'Sobrecosto'], array_map(fn ($r) => array_values($r), $m['sobrecostos']));
        $items = Item::query()->whereNotNull('OCOM_ID')->whereHas('orden', fn ($q) => $q->where('EMPL_ID', $d['empl'])->whereBetween('OCOM_FECHACREADO', [$p->desde, $p->hasta]))->with(['orden', 'solicitud'])->get();
        $hoja('Detalle ítems', ['Orden', 'Proveedor', 'Solicitud', 'Código', 'Producto', 'Cantidad', 'Precio', 'Subtotal', 'Centro', 'Estado', 'Pedido', 'Cerrado', 'N.º factura', 'Valor factura', 'Soporte', 'Nota'],
            $items->map(fn ($i) => [$i->orden?->codigo, $i->orden?->OCOM_PROVEEDOR, $i->solicitud?->codigo, $i->SITE_CODIGO, $i->SITE_DESCRIPCION, $i->SITE_CANTIDAD, $i->SITE_PRECIO, round($i->SITE_CANTIDAD * $i->SITE_PRECIO),
                $i->SITE_DETALLE, ['pendiente' => 'Pendiente', 'solicitado' => 'Pedido', 'completado' => 'Completado'][$i->SITE_ESTADOPEDIDO] ?? '', $i->SITE_FECHASOLICITADO?->format('Y-m-d'), $i->SITE_FECHACOMPLETADO?->format('Y-m-d'),
                $i->SITE_NUMEROFACTURA, $i->SITE_VALORFACTURA, $i->SITE_FACTURA ? 'Factura' : ($i->SITE_NOTACIERRE ? 'Solo nota' : ''), $i->SITE_NOTACIERRE])->all());
        $book->setActiveSheetIndex(0);

        return response()->streamDownload(fn () => (new Xlsx($book))->save('php://output'), 'informe-compras-'.$p->id.'-'.now()->format('Ymd').'.xlsx');
    }

    protected function historialQuery(Request $request)
    {
        ComprasServicio::autorizar('gestionar');
        $mes = $request->query('mes', now()->format('Y-m'));
        $ini = Carbon::createFromFormat('Y-m', $mes)->startOfMonth();
        $q = trim((string) $request->query('q'));

        return [$mes, $ini, Solicitud::query()->where('EMPL_ID', ComprasServicio::empresa())->where('SOLI_ARCHIVADO', true)
            ->whereRaw('coalesce("SOLI_FECHAARCHIVADO", "SOLI_FECHAMODIFICADO") between ? and ?', [$ini, $ini->copy()->endOfMonth()])
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('SOLI_CENTROTRABAJO', 'ilike', "%$q%")->orWhere('SOLI_NOMBRE', 'ilike', "%$q%")->orWhere('SOLI_NUMERO', (int) $q)))
            ->with('items.producto.precios')->orderByDesc('SOLI_FECHAARCHIVADO')];
    }

    public function historial(Request $request)
    {
        [$mes, $ini, $query] = $this->historialQuery($request);
        $sols = $query->get();
        $prev = Solicitud::query()->where('EMPL_ID', ComprasServicio::empresa())->where('SOLI_ARCHIVADO', true)
            ->whereRaw('coalesce("SOLI_FECHAARCHIVADO", "SOLI_FECHAMODIFICADO") between ? and ?', [$ini->copy()->subMonth(), $ini->copy()->subMonth()->endOfMonth()])->with('items.producto.precios')->get();
        $ciclo = $sols->map(fn ($s) => $s->SOLI_FECHACREADO && $s->SOLI_FECHAARCHIVADO ? $s->SOLI_FECHACREADO->diffInHours($s->SOLI_FECHAARCHIVADO) / 24 : null)->filter();
        // Tendencia de 6 meses
        $tend = collect(range(5, 0))->map(function ($k) use ($ini) {
            $a = $ini->copy()->subMonths($k);

            return ['mes' => ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'][$a->month - 1],
                'n' => Solicitud::where('EMPL_ID', ComprasServicio::empresa())->where('SOLI_ARCHIVADO', true)->whereRaw('coalesce("SOLI_FECHAARCHIVADO", "SOLI_FECHAMODIFICADO") between ? and ?', [$a, $a->copy()->endOfMonth()])->count()];
        });

        return view('compras::historial', [
            'empresas' => ComprasServicio::empresas(), 'empl' => ComprasServicio::empresa(), 'sols' => $sols, 'mes' => $mes, 'ini' => $ini, 'q' => $request->query('q'),
            'total' => $sols->count(), 'valor' => $sols->sum(fn ($s) => $s->valor()), 'prevTotal' => $prev->count(), 'prevValor' => $prev->sum(fn ($s) => $s->valor()),
            'tasa' => $sols->count() ? $sols->where('SOLI_ESTADO', 'completada')->count() / $sols->count() * 100 : null, 'ciclo' => $ciclo->avg(),
            'tendencia' => $tend, 'porEstado' => $sols->countBy('SOLI_ESTADO'), 'topCentros' => $sols->countBy('SOLI_CENTROTRABAJO')->sortDesc()->take(5),
        ]);
    }

    public function historialCsv(Request $request)
    {
        [$mes, , $query] = $this->historialQuery($request);
        $rows = $query->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Numero', 'Solicitante', 'Centro de Trabajo', 'Estado', 'Valor', 'Fecha Archivado']);
            foreach ($rows as $s) {
                // Auditoría 2026-12: celda_segura en el texto libre (inyección de fórmulas).
                fputcsv($out, [$s->codigo, celda_segura($s->SOLI_NOMBRE), celda_segura($s->SOLI_CENTROTRABAJO), ComprasServicio::ESTADOS[$s->SOLI_ESTADO][0] ?? $s->SOLI_ESTADO, round($s->valor()), $s->SOLI_FECHAARCHIVADO?->format('Y-m-d')]);
            }
            fclose($out);
        }, "historial-$mes.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
