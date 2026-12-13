{{-- Compras · Informe: KPIs, metas, hallazgos, proveedores y centros --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Informe de compras')

@section('page_heading')
	<div class="row">
		<span id="titulo">Informe de compras</span>
		<span id="btns-top" class="pull-right">
			@include('compras::partials.empresa')
			<a class="btn btn-success" href="{{ route('compras.reportes.excel', ['periodo' => $periodo->id]) }}" title="Descargar Excel"><i class="fas fa-file-excel"></i> Excel</a>
			<button type="button" class="btn btn-default" onclick="window.print()" title="Imprimir / PDF"><i class="fas fa-print"></i> PDF</button>
		</span>
	</div>
@endsection

@section('section')
	@php($A = \App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio::class)
	@php($M = \App\Modulos\Compras\Backend\Servicios\ComprasMetricasServicio::class)
	<div class="col-xs-12 eg-full" style="--c: #5662b9;">
		<div class="eg-toolbar">
			<h2 class="eg-toolbar__title"><i class="fas fa-chart-simple"></i> Cómo van las compras <small>{{ $periodo->label() }} · comparado con el periodo anterior</small></h2>
			@include('nucleo::navegacion.partials.periodo')
		</div>
		<div class="eg-kpis">@foreach ($area['kpis'] as $k)@include('nucleo::navegacion.partials.kpi', ['k' => $k, 'i' => $loop->index])@endforeach</div>

		<section class="cp-today">
			<h3><i class="fas fa-sun"></i> Pendientes de hoy</h3>
			<a href="{{ route('compras.tablero') }}"><strong>{{ $b['abiertas'] }}</strong><span>solicitudes abiertas</span></a>
			<a href="{{ route('compras.ordenes.index') }}"><strong>{{ $b['sinOrden'] }}</strong><span>ítems sin orden · ${{ $A::short($b['valorSinOrden']) }}</span></a>
			<a href="{{ route('compras.ordenes.index', ['tab' => 'ordenes']) }}"><strong>{{ $b['ordenesAbiertas'] }}</strong><span>órdenes abiertas · ${{ $A::short($b['valorOrdenes']) }}</span></a>
			<a href="{{ route('compras.ordenes.index', ['tab' => 'ordenes']) }}" class="{{ $b['atrasados'] ? 'is-bad' : '' }}"><strong>{{ $b['atrasados'] }}</strong><span>ítems atrasados 5+ días</span></a>
			<a href="{{ route('compras.tablero') }}" class="{{ $b['vencidas'] ? 'is-bad' : '' }}"><strong>{{ $b['vencidas'] }}</strong><span>solicitudes vencidas</span></a>
		</section>

		<div class="eg-grid eg-grid--main">
			@include('nucleo::navegacion.partials.chart', ['chart' => $area['trend'], 'class' => 'eg-span-2', 'height' => 280])
			@include('nucleo::navegacion.partials.alerts', ['alerts' => $h])
		</div>

		<div class="eg-grid eg-grid--main">
			<section class="eg-card eg-span-2">
				<header class="eg-card__head"><h3><i class="fas fa-bullseye"></i> Metas y semáforo</h3></header>
				<div class="cp-metas">
					@foreach ($metas as $key => [$label, $meta, $dir, $unit])
						@php($val = $m[$key])
						@php($st = $M::estado($key, $val))
						@php($pct = $val === null ? 0 : ($dir === 'up' ? min(100, $val / max(0.01, $meta) * 100) : ($val <= 0 ? 100 : min(100, $meta / $val * 100))))
						<div class="cp-meta is-{{ $st ?? 'none' }}" style="--i: {{ $loop->index }};">
							<span class="eg-dot eg-dot--{{ $st ?? 'none' }}"></span>
							<span class="cp-meta__l">{{ $label }}</span>
							<div class="eg-meter"><span style="--w: {{ round($pct) }}%"></span></div>
							<strong>{{ $val === null ? '—' : number_format($val, 1, ',', '.').($unit === '%' ? '%' : ' '.$unit) }}</strong>
							<small>meta {{ $dir === 'up' ? '≥' : '≤' }} {{ $meta }}{{ $unit === '%' ? '%' : ' '.$unit }}</small>
						</div>
					@endforeach
				</div>
			</section>
			<section class="eg-card">
				<header class="eg-card__head"><h3><i class="fas fa-filter"></i> Embudo de solicitudes</h3></header>
				@php($e = $m['embudo'])
				<div class="cp-funnel">
					@foreach ([['Recibidas', $e['recibidas']], ['Con orden', $e['conOrden']], ['Pedidas al proveedor', $e['pedidas']], ['Cerradas', $e['cerradas']]] as [$l, $v])
						<div style="--w: {{ $e['recibidas'] ? max(8, $v / $e['recibidas'] * 100) : 8 }}%; --i: {{ $loop->index }};"><span>{{ $l }}</span><strong>{{ $v }}</strong></div>
					@endforeach
				</div>
				<dl class="cp-dl cp-mt">
					<dt>Ahorro neto</dt><dd>${{ number_format($m['ahorroNeto'], 0, ',', '.') }}</dd>
					<dt>Ticket promedio por orden</dt><dd>${{ number_format($m['ticket'], 0, ',', '.') }}</dd>
					<dt>Tiempo para pedir</dt><dd>{{ $m['pedir'] !== null ? number_format($m['pedir'], 1, ',', '.').' días' : '—' }}</dd>
				</dl>
			</section>
		</div>

		<section class="eg-card cp-mt">
			<header class="eg-card__head"><h3><i class="fas fa-truck-field"></i> Proveedores</h3><small>{{ $m['proveedores']->count() }} con órdenes en el periodo</small></header>
			<div class="table-responsive"><table class="table eg-mini">
				<thead><tr><th>Proveedor</th><th>Órdenes</th><th>Gasto</th><th>% del gasto</th><th>Ítems</th><th>% cierre</th><th>Entrega prom.</th><th>Atrasados</th></tr></thead>
				<tbody>
					@forelse ($m['proveedores'] as $r)
						<tr><td><strong>{{ $r['proveedor'] }}</strong></td><td>{{ $r['ordenes'] }}</td><td class="sui-num">${{ number_format($r['gasto'], 0, ',', '.') }}</td>
							<td><div class="cp-bar"><span style="--w: {{ $r['pct'] }}%"></span></div><small>{{ number_format($r['pct'], 1, ',', '.') }}%</small></td>
							<td>{{ $r['items'] }}</td><td>{{ number_format($r['pctCierre'], 0) }}%</td><td>{{ $r['entrega'] !== null ? number_format($r['entrega'], 1, ',', '.').' d' : '—' }}</td>
							<td>@if($r['atrasados'])<span class="sui-status sui-status--bad">{{ $r['atrasados'] }}</span>@else 0 @endif</td></tr>
					@empty
						<tr><td colspan="8" class="cp-muted">Sin órdenes en el periodo.</td></tr>
					@endforelse
				</tbody>
			</table></div>
		</section>

		<div class="eg-grid eg-grid--2 cp-mt">
			@include('nucleo::navegacion.partials.chart', ['height' => 300, 'chart' => ['title' => 'Valor por centro de trabajo', 'type' => 'bar', 'format' => 'money', 'labels' => $m['centros']->take(8)->pluck('centro')->all(), 'data' => $m['centros']->take(8)->pluck('valor')->map(fn ($v) => round($v))->all()]])
			<section class="eg-card">
				<header class="eg-card__head"><h3><i class="fas fa-boxes-stacked"></i> Productos de mayor valor</h3></header>
				<div class="table-responsive"><table class="table eg-mini">
					<thead><tr><th>Producto</th><th>Solicitudes</th><th>Cantidad</th><th>Valor</th></tr></thead>
					<tbody>@forelse ($m['productos']->take(8) as $r)<tr><td>{{ Str::limit($r['producto'], 40) }}<br><small class="cp-muted">{{ $r['codigo'] }}</small></td><td>{{ $r['solicitudes'] }}</td><td>{{ rtrim(rtrim(number_format($r['cantidad'], 2, ',', '.'), '0'), ',') }}</td><td class="sui-num">${{ number_format($r['valor'], 0, ',', '.') }}</td></tr>@empty<tr><td colspan="4" class="cp-muted">Sin datos.</td></tr>@endforelse</tbody>
				</table></div>
			</section>
		</div>

		@if ($m['sobrecostos'])
			<section class="eg-card cp-mt">
				<header class="eg-card__head"><h3><i class="fas fa-sack-xmark"></i> Sobrecostos frente al mejor precio</h3></header>
				<div class="table-responsive"><table class="table eg-mini">
					<thead><tr><th>Orden</th><th>Producto</th><th>Proveedor</th><th>Pagado</th><th>Mejor precio</th><th>Cantidad</th><th>Sobrecosto</th></tr></thead>
					<tbody>@foreach ($m['sobrecostos'] as $r)<tr><td>{{ $r['orden'] }}</td><td>{{ Str::limit($r['producto'], 36) }}</td><td>{{ $r['proveedor'] }}</td><td>${{ number_format($r['pagado'], 0, ',', '.') }}</td><td>${{ number_format($r['mejor'], 0, ',', '.') }} <small class="cp-muted">{{ $r['mejorProveedor'] }}</small></td><td>{{ $r['cantidad'] }}</td><td><span class="sui-status sui-status--bad">${{ number_format($r['sobrecosto'], 0, ',', '.') }}</span></td></tr>@endforeach</tbody>
				</table></div>
			</section>
		@endif
	</div>
@endsection
