<?php

namespace App\Modulos\Compras\Backend\Servicios;

use App\Modulos\Compras\Backend\Modelos\Orden;
use App\Modulos\Compras\Backend\Modelos\Solicitud;
use App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio;
use App\Modulos\Indicadores\Backend\Servicios\PeriodoServicio;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Indicadores de Compras (portados de Sistemas-Compras · reportes.ts).
 *
 * Metas: ciclo ≤ 7 d · gestión ≤ 2 d · entrega ≤ 5 d · cumplimiento ≥ 90 %
 *        compras al mejor precio ≥ 85 % · desviación de factura ≤ 2 %
 *        cierre con soporte ≥ 80 % · concentración en un proveedor ≤ 50 %
 */
class ComprasMetricasServicio
{
    public const METAS = [
        'ciclo' => ['Ciclo de la solicitud', 7, 'down', 'días'],
        'gestion' => ['Tiempo de gestión', 2, 'down', 'días'],
        'entrega' => ['Tiempo de entrega', 5, 'down', 'días'],
        'cumplimiento' => ['Cumplimiento de fecha', 90, 'up', '%'],
        'eficiencia' => ['Compras al mejor precio', 85, 'up', '%'],
        'desviacion' => ['Desviación de facturas', 2, 'down', '%'],
        'soporte' => ['Cierre con soporte', 80, 'up', '%'],
        'concentracion' => ['Concentración en un proveedor', 50, 'down', '%'],
    ];

    public function __construct(protected PeriodoServicio $p, protected ?int $empl = null) {}

    protected function solicitudes(Carbon $a, Carbon $b): Collection
    {
        return Solicitud::query()
            ->when($this->empl, fn ($q) => $q->where('EMPL_ID', $this->empl))
            ->whereBetween('SOLI_FECHACREADO', [$a, $b])
            ->with(['items.producto.precios', 'items.orden'])
            ->get()
            ->each(fn ($s) => $s->items->each->setRelation('solicitud', $s));
    }

    protected function ordenes(Carbon $a, Carbon $b): Collection
    {
        return Orden::query()
            ->when($this->empl, fn ($q) => $q->where('EMPL_ID', $this->empl))
            ->whereBetween('OCOM_FECHACREADO', [$a, $b])
            ->with(['items.producto.precios', 'items.solicitud'])
            ->get()
            ->each(fn ($o) => $o->items->each->setRelation('orden', $o));
    }

    protected static function dias($a, $b): ?float
    {
        if (! $a || ! $b) {
            return null;
        }
        $d = Carbon::parse($a)->diffInSeconds(Carbon::parse($b), false) / 86400;

        return $d < 0 ? null : $d;
    }

    protected static function prom(array $v): ?float
    {
        $v = array_values(array_filter($v, fn ($x) => $x !== null));

        return $v ? array_sum($v) / count($v) : null;
    }

    /** Cálculo completo de un periodo. */
    public function calcular(Carbon $a, Carbon $b): array
    {
        $sols = $this->solicitudes($a, $b)->where('SOLI_ESTADO', '!=', 'cancelada');
        $ords = $this->ordenes($a, $b);
        $items = $sols->flatMap->items;

        $valor = $items->sum(fn ($i) => $i->SITE_CANTIDAD * $i->precioEstimado());
        $gasto = (float) $ords->sum('OCOM_VALOR');

        // Embudo
        $conOrden = $sols->filter(fn ($s) => $s->items->isNotEmpty() && $s->items->every(fn ($i) => $i->OCOM_ID));
        $pedidas = $sols->filter(fn ($s) => $s->items->isNotEmpty() && $s->items->every(fn ($i) => in_array($i->SITE_ESTADOPEDIDO, ['solicitado', 'completado'])));
        $cerradas = $sols->where('SOLI_ESTADO', 'completada');

        // Tiempos
        $gestion = $pedir = $entrega = [];
        foreach ($items->whereNotNull('OCOM_ID') as $i) {
            $gestion[] = self::dias($i->solicitud?->SOLI_FECHACREADO ?? null, $i->orden?->OCOM_FECHACREADO);
            $pedir[] = self::dias($i->orden?->OCOM_FECHACREADO, $i->SITE_FECHASOLICITADO);
            if ($i->SITE_ESTADOPEDIDO === 'completado') {
                $entrega[] = self::dias($i->SITE_FECHASOLICITADO, $i->SITE_FECHACOMPLETADO);
            }
        }
        $closedInPeriod = Solicitud::query()->when($this->empl, fn ($q) => $q->where('EMPL_ID', $this->empl))
            ->where('SOLI_ESTADO', 'completada')->whereBetween('SOLI_FECHAMODIFICADO', [$a, $b])->get();
        $ciclo = $closedInPeriod->map(fn ($s) => self::dias($s->SOLI_FECHACREADO, $s->SOLI_FECHAARCHIVADO ?: $s->SOLI_FECHAMODIFICADO))->all();
        $evaluadas = $closedInPeriod->whereNotNull('SOLI_FECHAREQUERIDA');
        $aTiempo = $evaluadas->filter(fn ($s) => Carbon::parse($s->SOLI_FECHAARCHIVADO ?: $s->SOLI_FECHAMODIFICADO)->lte(Carbon::parse($s->SOLI_FECHAREQUERIDA)->endOfDay()))->count();

        // Facturas
        $lineas = $ords->flatMap->items;
        $cerr = $lineas->where('SITE_ESTADOPEDIDO', 'completado');
        $conPdf = $cerr->whereNotNull('SITE_FACTURA')->count();
        $conValor = $cerr->filter(fn ($i) => $i->SITE_VALORFACTURA > 0);
        $facturado = (float) $conValor->sum('SITE_VALORFACTURA');
        $esperado = (float) $conValor->sum(fn ($i) => $i->SITE_CANTIDAD * $i->SITE_PRECIO);
        $descuadrados = $conValor->filter(fn ($i) => ($s = $i->SITE_CANTIDAD * $i->SITE_PRECIO) > 0 && abs($i->SITE_VALORFACTURA - $s) / $s > .02)->count();

        // Precio
        $comparables = 0;
        $baratos = 0;
        $ahorro = 0;
        $sobrecosto = 0;
        $sobre = [];
        foreach ($lineas as $i) {
            $precios = $i->producto?->precios?->pluck('CPRE_PRECIO')->map(fn ($v) => (float) $v) ?? collect();
            if ($precios->count() < 2 || $i->SITE_PRECIO <= 0) {
                continue;
            }
            $comparables++;
            $best = $precios->min();
            $worst = $precios->max();
            if ($i->SITE_PRECIO <= $best * 1.005) {
                $baratos++;
            }
            $ahorro += max(0, ($worst - $i->SITE_PRECIO) * $i->SITE_CANTIDAD);
            $sc = max(0, ($i->SITE_PRECIO - $best) * $i->SITE_CANTIDAD);
            $sobrecosto += $sc;
            if ($sc > 0) {
                $sobre[] = ['orden' => $i->orden?->codigo, 'producto' => $i->SITE_DESCRIPCION, 'proveedor' => $i->orden?->OCOM_PROVEEDOR, 'pagado' => $i->SITE_PRECIO, 'mejor' => $best,
                    'mejorProveedor' => $i->producto->precios->sortBy('CPRE_PRECIO')->first()?->CPRE_PROVEEDOR, 'cantidad' => $i->SITE_CANTIDAD, 'sobrecosto' => $sc];
            }
        }

        // Proveedores
        $porProv = $ords->groupBy(fn ($o) => Str::title(Str::lower(trim($o->OCOM_PROVEEDOR))))->map(function ($os, $nombre) use ($gasto) {
            $li = $os->flatMap->items;
            $c = $li->where('SITE_ESTADOPEDIDO', 'completado');
            $ent = $c->map(fn ($i) => self::dias($i->SITE_FECHASOLICITADO, $i->SITE_FECHACOMPLETADO))->filter(fn ($x) => $x !== null);
            $atrasados = $li->filter(fn ($i) => $i->SITE_ESTADOPEDIDO === 'solicitado' && $i->SITE_FECHASOLICITADO && $i->SITE_FECHASOLICITADO->lt(now()->subDays(5)))->count();

            return ['proveedor' => $nombre, 'ordenes' => $os->count(), 'gasto' => (float) $os->sum('OCOM_VALOR'), 'pct' => $gasto > 0 ? $os->sum('OCOM_VALOR') / $gasto * 100 : 0,
                'items' => $li->count(), 'cerrados' => $c->count(), 'pctCierre' => $li->count() ? $c->count() / $li->count() * 100 : 0,
                'entrega' => $ent->count() ? $ent->avg() : null, 'atrasados' => $atrasados];
        })->sortByDesc('gasto')->values();

        // Centros (Pareto)
        $acum = 0;
        $porCentro = $sols->groupBy('SOLI_CENTROTRABAJO')->map(fn ($ss, $c) => ['centro' => $c, 'solicitudes' => $ss->count(), 'valor' => $ss->sum(fn ($s) => $s->valor())])
            ->sortByDesc('valor')->values()->map(function ($r) use ($valor, &$acum) {
                $r['pct'] = $valor > 0 ? $r['valor'] / $valor * 100 : 0;
                $acum += $r['pct'];
                $r['acum'] = $acum;

                return $r;
            });

        // Productos
        $porProducto = $items->groupBy(fn ($i) => $i->SITE_CODIGO.'|'.$i->SITE_DESCRIPCION)->map(fn ($is, $k) => [
            'codigo' => Str::before($k, '|'), 'producto' => Str::after($k, '|'), 'solicitudes' => $is->pluck('SOLI_ID')->unique()->count(),
            'cantidad' => $is->sum('SITE_CANTIDAD'), 'valor' => $is->sum(fn ($i) => $i->SITE_CANTIDAD * $i->precioEstimado()),
        ])->values();

        $sinPrecio = $items->filter(fn ($i) => $i->precioEstimado() <= 0)->count();

        return [
            'nSolicitudes' => $sols->count(), 'nItems' => $items->count(), 'valor' => $valor, 'gasto' => $gasto, 'nOrdenes' => $ords->count(),
            'ticket' => $ords->count() ? $gasto / $ords->count() : 0,
            'embudo' => ['recibidas' => $sols->count(), 'conOrden' => $conOrden->count(), 'pedidas' => $pedidas->count(), 'cerradas' => $cerradas->count()],
            'gestion' => self::prom($gestion), 'pedir' => self::prom($pedir), 'entrega' => self::prom($entrega), 'ciclo' => self::prom($ciclo),
            'cumplimiento' => $evaluadas->count() ? $aTiempo / $evaluadas->count() * 100 : null, 'evaluadas' => $evaluadas->count(),
            'soporte' => $cerr->count() ? $conPdf / $cerr->count() * 100 : null, 'cerrados' => $cerr->count(),
            'desviacion' => $esperado > 0 ? ($facturado - $esperado) / $esperado * 100 : null, 'descuadrados' => $descuadrados,
            'eficiencia' => $comparables ? $baratos / $comparables * 100 : null, 'comparables' => $comparables, 'ahorro' => $ahorro, 'sobrecosto' => $sobrecosto,
            'ahorroNeto' => $ahorro - $sobrecosto, 'sobrecostos' => collect($sobre)->sortByDesc('sobrecosto')->take(10)->values()->all(),
            'proveedores' => $porProv, 'concentracion' => $porProv->first()['pct'] ?? null,
            'centros' => $porCentro, 'productos' => $porProducto->sortByDesc('valor')->take(12)->values(),
            'recurrentes' => $porProducto->filter(fn ($r) => $r['solicitudes'] >= 3 && $r['codigo'] !== 'OTRO')->sortByDesc('solicitudes')->take(8)->values(),
            'calidad' => $items->count() ? ($items->count() - $sinPrecio) / $items->count() * 100 : null, 'sinPrecio' => $sinPrecio,
        ];
    }

    /** Pendientes de hoy (no dependen del periodo). */
    public function backlog(): array
    {
        $abiertas = Solicitud::query()->when($this->empl, fn ($q) => $q->where('EMPL_ID', $this->empl))
            ->whereIn('SOLI_ESTADO', ['pendiente', 'en_pedido'])->where('SOLI_ARCHIVADO', false)->with('items.producto.precios')->get();
        $sinOrden = $abiertas->flatMap->items->whereNull('OCOM_ID');
        $ordenes = Orden::query()->when($this->empl, fn ($q) => $q->where('EMPL_ID', $this->empl))->where('OCOM_ESTADO', 'en_proceso')->with('items')->get();
        $atrasados = $ordenes->flatMap->items->filter(fn ($i) => $i->SITE_ESTADOPEDIDO === 'solicitado' && $i->SITE_FECHASOLICITADO && $i->SITE_FECHASOLICITADO->lt(now()->subDays(5)));
        $sinPedir = $ordenes->flatMap->items->filter(fn ($i) => $i->SITE_ESTADOPEDIDO === 'pendiente');

        return [
            'abiertas' => $abiertas->count(), 'pendientes' => $abiertas->where('SOLI_ESTADO', 'pendiente')->count(),
            'sinOrden' => $sinOrden->count(), 'valorSinOrden' => $sinOrden->sum(fn ($i) => $i->SITE_CANTIDAD * $i->precioEstimado()),
            'ordenesAbiertas' => $ordenes->count(), 'valorOrdenes' => (float) $ordenes->sum('OCOM_VALOR'),
            'atrasados' => $atrasados->count(), 'atrasoMax' => (int) $atrasados->max(fn ($i) => $i->SITE_FECHASOLICITADO->diffInDays(now())),
            'sinPedir' => $sinPedir->count(),
            'vencidas' => $abiertas->filter(fn ($s) => $s->SOLI_FECHAREQUERIDA && $s->SOLI_FECHAREQUERIDA->lt(now()->startOfDay()))->count(),
            'urgentes' => $abiertas->filter(fn ($s) => ComprasServicio::requiereAtencion($s))->count(),
        ];
    }

    public static function estado(string $k, ?float $v): ?string
    {
        if ($v === null || ! isset(self::METAS[$k])) {
            return null;
        }
        [, $meta, $dir] = self::METAS[$k];

        return $dir === 'up' ? ($v >= $meta ? 'ok' : ($v >= $meta * .8 ? 'warn' : 'crit')) : ($v <= $meta ? 'ok' : ($v <= $meta * 1.25 ? 'warn' : 'crit'));
    }

    /** Hallazgos ordenados por prioridad. */
    public function hallazgos(array $m, array $prev, array $b): array
    {
        $h = [];
        if ($b['vencidas']) {
            $h[] = ['level' => 'crit', 'title' => $b['vencidas'].' solicitudes vencidas', 'detail' => 'Su fecha requerida ya pasó y siguen abiertas.'];
        }
        if ($b['atrasados']) {
            $h[] = ['level' => $b['atrasoMax'] >= 10 ? 'crit' : 'warn', 'title' => $b['atrasados'].' ítems pedidos hace 5+ días sin cerrar', 'detail' => 'El más antiguo lleva '.$b['atrasoMax'].' días. Haz seguimiento al proveedor.'];
        }
        if ($m['eficiencia'] !== null && $m['eficiencia'] < 85) {
            $h[] = ['level' => $m['eficiencia'] < 60 ? 'crit' : 'warn', 'title' => 'Compras al mejor precio: '.round($m['eficiencia']).'%', 'detail' => 'Sobrecosto de $'.AreaMetricsServicio::short($m['sobrecosto']).' frente al proveedor más barato.'];
        } elseif ($m['eficiencia'] !== null && $m['comparables'] >= 3) {
            $h[] = ['level' => 'ok', 'title' => 'Se compra al mejor precio', 'detail' => round($m['eficiencia']).'% de las líneas comparables al precio más bajo.'];
        }
        if ($m['cumplimiento'] !== null && $m['cumplimiento'] < 90) {
            $h[] = ['level' => $m['cumplimiento'] < 70 ? 'crit' : 'warn', 'title' => 'Cumplimiento de fecha: '.round($m['cumplimiento']).'%', 'detail' => 'Solicitudes cerradas después de la fecha requerida.'];
        }
        foreach (['ciclo', 'gestion', 'entrega'] as $k) {
            if ($m[$k] !== null && $m[$k] > self::METAS[$k][1]) {
                $h[] = ['level' => 'warn', 'title' => self::METAS[$k][0].': '.number_format($m[$k], 1, ',', '.').' días', 'detail' => 'La meta es '.self::METAS[$k][1].' días o menos.'];
            }
        }
        if ($m['desviacion'] !== null && abs($m['desviacion']) > 2) {
            $h[] = ['level' => 'warn', 'title' => 'Facturas descuadradas ('.number_format($m['desviacion'], 1, ',', '.').'%)', 'detail' => $m['descuadrados'].' líneas con diferencia mayor al 2% frente a lo pactado.'];
        }
        if ($m['soporte'] !== null && $m['soporte'] < 80 && $m['cerrados'] >= 3) {
            $h[] = ['level' => 'warn', 'title' => 'Cierres sin factura: '.round(100 - $m['soporte']).'%', 'detail' => 'Pide el soporte al proveedor antes de cerrar.'];
        }
        if (($m['concentracion'] ?? 0) > 50) {
            $h[] = ['level' => 'warn', 'title' => 'Gasto concentrado en '.$m['proveedores']->first()['proveedor'], 'detail' => round($m['concentracion']).'% del gasto con un solo proveedor.'];
        }
        if ($m['recurrentes']->isNotEmpty()) {
            $r = $m['recurrentes']->first();
            $h[] = ['level' => 'info', 'title' => 'Producto recurrente: '.Str::limit($r['producto'], 40), 'detail' => 'Pedido en '.$r['solicitudes'].' solicitudes. Considera compra consolidada o stock.'];
        }
        if ($prev['nSolicitudes'] >= 5 && abs($m['nSolicitudes'] - $prev['nSolicitudes']) / $prev['nSolicitudes'] >= .25) {
            $d = ($m['nSolicitudes'] - $prev['nSolicitudes']) / $prev['nSolicitudes'] * 100;
            $h[] = ['level' => 'info', 'title' => 'Las solicitudes '.($d > 0 ? 'subieron' : 'bajaron').' '.round(abs($d)).'%', 'detail' => 'Comparado con el periodo anterior.'];
        }
        if ($m['calidad'] !== null && $m['calidad'] < 90) {
            $h[] = ['level' => 'warn', 'title' => $m['sinPrecio'].' ítems sin precio de referencia', 'detail' => 'Complétalos en el catálogo para estimar mejor.'];
        }
        if (! collect($h)->whereIn('level', ['crit', 'warn'])->count()) {
            $h[] = ['level' => 'ok', 'title' => 'Todo bajo control', 'detail' => 'No hay alertas de compras en el periodo.'];
        }
        $o = ['crit' => 0, 'warn' => 1, 'info' => 2, 'ok' => 3];

        return collect($h)->sortBy(fn ($x) => $o[$x['level']])->values()->all();
    }

    /** Serie de solicitudes y valor por día/semana/mes. */
    public function serie(): array
    {
        $b = $this->p->buckets();
        $n = array_fill_keys(array_keys($b), 0);
        $v = array_fill_keys(array_keys($b), 0);
        foreach ($this->solicitudes($this->p->desde, $this->p->hasta)->where('SOLI_ESTADO', '!=', 'cancelada') as $s) {
            $k = $this->p->key($s->SOLI_FECHACREADO);
            if (isset($n[$k])) {
                $n[$k]++;
                $v[$k] += $s->valor();
            }
        }

        return ['labels' => array_values($b), 'n' => array_values($n), 'valor' => array_map(fn ($x) => round($x), array_values($v))];
    }

    /** Formato estándar de EcoGestion (Espacio del área, Inicio, Centro de Indicadores). */
    public function resumenArea(): array
    {
        $m = $this->calcular($this->p->desde, $this->p->hasta);
        $v = $this->calcular($this->p->prevDesde, $this->p->prevHasta);
        $bk = $this->backlog();
        $s = $this->serie();
        $k = fn (...$a) => $this->kpi(...$a);

        return [
            'kpis' => [
                $k('recibidas', 'Solicitudes recibidas', $m['nSolicitudes'], $v['nSolicitudes'], 'int', null, $s['n'], 'fas fa-inbox'),
                $k('valor', 'Valor solicitado', $m['valor'], $v['valor'], 'money', null, $s['valor'], 'fas fa-sack-dollar'),
                $k('gasto', 'Gasto en órdenes', $m['gasto'], $v['gasto'], 'money', null, [], 'fas fa-file-invoice-dollar'),
                $k('eficiencia', 'Compras al mejor precio', $m['eficiencia'], $v['eficiencia'], 'pct', 'up', [], 'fas fa-tags', 85),
                $k('ciclo', 'Ciclo promedio', $m['ciclo'], $v['ciclo'], 'dec', 'down', [], 'fas fa-rotate', 7, 'días'),
                $k('porAtender', 'Por atender hoy', $bk['pendientes'], null, 'int', 'down', [], 'fas fa-hourglass-half', null, null, true),
            ],
            'trend' => ['title' => 'Solicitudes y valor solicitado', 'labels' => $s['labels'], 'series' => [
                ['name' => 'Solicitudes', 'data' => $s['n'], 'type' => 'bar'],
                ['name' => 'Valor', 'data' => $s['valor'], 'type' => 'line', 'axis' => 'y1', 'format' => 'money'],
            ]],
            'breakdown' => $m['proveedores']->isEmpty() ? null : ['title' => 'Gasto por proveedor', 'type' => 'bar', 'format' => 'money',
                'labels' => $m['proveedores']->take(7)->pluck('proveedor')->all(), 'data' => $m['proveedores']->take(7)->pluck('gasto')->map(fn ($x) => round($x))->all()],
            'alerts' => array_slice($this->hallazgos($m, $v, $bk), 0, 5),
            'recent' => ['title' => 'Últimas solicitudes', 'columns' => ['Solicitud', 'Centro', 'Solicitante', 'Ítems', 'Estado'],
                'rows' => Solicitud::query()->when($this->empl, fn ($q) => $q->where('EMPL_ID', $this->empl))->withCount('items')->orderByDesc('SOLI_FECHACREADO')->limit(6)->get()
                    ->map(fn ($r) => ['<a href="'.route('compras.solicitudes.show', $r->SOLI_ID).'"><strong>'.$r->codigo.'</strong></a>', e($r->SOLI_CENTROTRABAJO), e(Str::title(Str::lower((string) $r->SOLI_NOMBRE))), $r->items_count,
                        '<span class="sui-status sui-status--'.ComprasServicio::ESTADOS[$r->SOLI_ESTADO][1].'">'.ComprasServicio::ESTADOS[$r->SOLI_ESTADO][0].'</span>'])->all()],
        ];
    }

    protected function kpi(string $key, string $label, $value, $prev, string $format, ?string $good, array $spark, string $icon, $meta = null, ?string $unit = null, bool $live = false): array
    {
        $value = (float) ($value ?? 0);
        $prev = $prev === null ? null : (float) $prev;
        $delta = ($prev !== null && $prev != 0) ? ($value - $prev) / abs($prev) * 100 : null;
        $status = $meta !== null && $good ? ($good === 'up' ? ($value >= $meta ? 'ok' : ($value >= $meta * .8 ? 'warn' : 'crit')) : ($value <= $meta ? 'ok' : ($value <= $meta * 1.25 ? 'warn' : 'crit'))) : null;

        return ['key' => $key, 'label' => $label, 'value' => $value, 'prev' => $prev, 'delta' => $delta, 'format' => $format, 'good' => $good, 'spark' => $spark,
            'icon' => $icon, 'hint' => null, 'meta' => $meta, 'status' => $status, 'unit' => $unit, 'live' => $live, 'display' => AreaMetricsServicio::format($value, $format, $unit)];
    }
}
