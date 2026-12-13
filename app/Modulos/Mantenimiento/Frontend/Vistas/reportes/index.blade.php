{{-- Mantenimiento · Reportes: costos, cumplimiento, disponibilidad y MTBF/MTTR, vida útil, documentos; Excel y PDF --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Reportes de mantenimiento')
@section('page_heading')
	<div class="row">
		<span id="titulo">Reportes de mantenimiento</span>
		@if ($listo)
			<span id="btns-top" class="pull-right">
				<a class="btn btn-default" href="{{ route('mtto.reportes.excel', request()->query()) }}"><i class="fas fa-file-excel"></i> Excel</a>
				<a class="btn btn-default" href="{{ route('mtto.reportes.pdf', request()->query()) }}" target="_blank"><i class="fas fa-file-pdf"></i> PDF</a>
			</span>
		@endif
	</div>
@endsection
@include('mantenimiento::partials.recursos')
@include('nucleo.ui.lib.chartjs')

@section('section')
@if (! $listo)
	@include('mantenimiento::partials.sin-migrar')
@else
@php($n = fn ($v, $d = 0) => $v === null ? '—' : number_format((float) $v, $d, ',', '.'))
<div class="col-xs-12 mt">
	<form class="mt-filtros" method="get" action="{{ route('mtto.reportes.index') }}">
		<label>Desde<input type="date" name="desde" value="{{ $desde->toDateString() }}"></label>
		<label>Hasta<input type="date" name="hasta" value="{{ $hasta->toDateString() }}"></label>
		<label>Área<select name="area"><option value="">Todas</option>@foreach ($AREAS as $k => $a)<option value="{{ $k }}" @selected(($f['area'] ?? '') === $k)>{{ $a['label'] }}</option>@endforeach</select></label>
		<label>Grupo<select name="grupo"><option value="">Todos</option>@foreach ($grupos as $g)<option value="{{ $g->ACGR_DESCRIPCION }}" @selected(mb_strtoupper($f['grupo'] ?? '') === mb_strtoupper($g->ACGR_DESCRIPCION))>{{ Str::title(Str::lower($g->ACGR_DESCRIPCION)) }}</option>@endforeach</select></label>
		<button class="mt-btn mt-btn--sm mt-btn--pri"><i class="fas fa-filter"></i> Ver</button>
		<span class="mt-muted" style="font-size:12px">{{ $totalEquipos }} equipos</span>
	</form>

	<div class="mt-kpis4">
		<div class="mt-kpi"><small>Costo del periodo</small><b>$ {{ $n($resumen['costo']) }}</b><em>{{ $resumen['ots'] }} OT cerradas</em></div>
		<div class="mt-kpi"><small>Repuestos · mano de obra</small><b>{{ $resumen['costo'] ? $n($resumen['repuestos'] / $resumen['costo'] * 100) : 0 }} %</b><em>$ {{ $n($resumen['repuestos']) }} · $ {{ $n($resumen['mano']) }}</em></div>
		<div class="mt-kpi"><small>Cumplimiento del plan</small><b>{{ $cumplimiento['pct'] !== null ? $n($cumplimiento['pct']).' %' : '—' }}</b><em>{{ $cumplimiento['aTiempo'] }} a tiempo · {{ $cumplimiento['tarde'] }} tarde · {{ $cumplimiento['pendientes'] }} en curso</em></div>
		<div class="mt-kpi"><small>Rutinas al día hoy</small><b>{{ $cumplimiento['alDiaPct'] !== null ? $n($cumplimiento['alDiaPct']).' %' : '—' }}</b><em>{{ $cumplimiento['estados']['VENCIDO'] ?? 0 }} vencidas · {{ $cumplimiento['estados']['SIN DATOS'] ?? 0 }} sin datos</em></div>
	</div>

	<div class="mt-tabs" data-mt-tabs="rep" role="tablist">
		<button type="button" data-tab="tCostos"><i class="fas fa-coins"></i> Costos</button>
		<button type="button" data-tab="tCumpl"><i class="fas fa-calendar-check"></i> Cumplimiento</button>
		<button type="button" data-tab="tDisp"><i class="fas fa-heart-pulse"></i> Disponibilidad</button>
		<button type="button" data-tab="tVida"><i class="fas fa-hourglass-half"></i> Vida útil</button>
		<button type="button" data-tab="tDocs"><i class="fas fa-file-shield"></i> Documentos <em style="font-style:normal">{{ $documentos->count() }}</em></button>
	</div>

	{{-- Costos --}}
	<div class="mt-tab" id="tCostos" data-tab-de="rep">
		<div class="mt-grid2">
			<section class="eg-card"><h3 class="mt-h"><i class="fas fa-chart-column"></i> Costo por mes</h3><div class="mt-chart" style="height:260px"><canvas id="mtGrafMes" aria-label="Costo por mes"></canvas></div></section>
			<section class="eg-card"><h3 class="mt-h"><i class="fas fa-object-group"></i> Por grupo</h3>
				@php($maxG = max(1, $costoGrupos->max('total') ?? 1))
				<div class="mt-hbars">
					@forelse ($costoGrupos as $g)
						<div class="mt-hbar"><span>{{ Str::title(Str::lower($g->grupo)) }}</span><span class="mt-hbar__track"><span style="--w: {{ round($g->total / $maxG * 100) }}%"></span></span><b>$ {{ $n($g->total / 1000) }}k</b></div>
					@empty
						<div class="mt-empty"><i class="fas fa-coins"></i>Sin costos en el periodo.</div>
					@endforelse
				</div>
				<div class="mt-sec"><i class="fas fa-tags"></i> Por tipo de orden</div>
				<div class="mt-hbars">
					@foreach ($TIPOS_OT as $k => $t)
						@php($v = $resumen['porTipo'][$k] ?? null)
						<div class="mt-hbar" style="--k: {{ $t['color'] }}"><span><i class="{{ $t['icon'] }}"></i> {{ $t['label'] }}</span><span class="mt-hbar__track"><span style="--w: {{ $resumen['costo'] ? round(($v->total ?? 0) / $resumen['costo'] * 100) : 0 }}%"></span></span><b>{{ $v->n ?? 0 }}</b></div>
					@endforeach
				</div>
			</section>
		</div>
		<section class="eg-card" style="margin-top:14px"><h3 class="mt-h"><i class="fas fa-gears"></i> Por equipo</h3>
			@if ($costoEquipos->isEmpty())
				<div class="mt-empty"><i class="fas fa-coins"></i>No hay órdenes cerradas en el periodo.</div>
			@else
				<div class="mt-scroll"><table class="mt-tabla">
					<thead><tr><th>Equipo</th><th>Tipo</th><th class="num">OT</th><th class="num">Repuestos</th><th class="num">Mano de obra</th><th class="num">Total</th><th class="num">Uso</th><th class="num">Costo por uso</th></tr></thead>
					<tbody>@foreach ($costoEquipos as $r)<tr><td><a href="{{ route('mtto.equipos.show', $r->id) }}"><b>{{ $r->codigo }}</b></a> {{ Str::limit($r->nombre, 36) }}</td><td>{{ $r->tipo }}</td><td class="num">{{ $r->ots }}</td><td class="num">$ {{ $n($r->repuestos) }}</td><td class="num">$ {{ $n($r->mano) }}</td><td class="num"><b>$ {{ $n($r->total) }}</b></td><td class="num">{{ $r->uso ? $n($r->uso).' '.$r->unidad : '—' }}</td><td class="num">{{ $r->costoUso !== null ? '$ '.$n($r->costoUso).'/'.$r->unidad : '—' }}</td></tr>@endforeach</tbody>
					<tfoot><tr><td colspan="3">Total</td><td class="num">$ {{ $n($costoEquipos->sum('repuestos')) }}</td><td class="num">$ {{ $n($costoEquipos->sum('mano')) }}</td><td class="num">$ {{ $n($costoEquipos->sum('total')) }}</td><td colspan="2"></td></tr></tfoot>
				</table></div>
			@endif
		</section>
	</div>

	{{-- Cumplimiento --}}
	<div class="mt-tab" id="tCumpl" data-tab-de="rep">
		<section class="eg-card">
			<h3 class="mt-h"><i class="fas fa-calendar-check"></i> Órdenes del plan que vencían en el periodo <small>a tiempo = cerrada hasta 3 días después de su fecha</small></h3>
			@if ($cumplimiento['filas']->isEmpty())
				<div class="mt-empty"><i class="fas fa-calendar"></i>No hubo órdenes preventivas con fecha en el periodo. Se crean solas cuando una rutina vence.</div>
			@else
				<div class="mt-scroll"><table class="mt-tabla">
					<thead><tr><th>OT</th><th>Equipo</th><th>Rutina</th><th>Vencía</th><th>Cerrada</th><th>Resultado</th></tr></thead>
					<tbody>@foreach ($cumplimiento['filas'] as $r)<tr><td><a href="{{ route('mtto.ordenes.show', $r->ot) }}">{{ str_pad($r->ot, 6, '0', STR_PAD_LEFT) }}</a></td><td><b>{{ $r->codigo }}</b> {{ Str::limit($r->equipo, 30) }}</td><td>{{ $r->rutina }}</td><td>{{ $r->vence }}</td><td>{{ $r->cierre ?: '—' }}</td>
						<td>@if ($r->aTiempo === null)<span class="mt-st is-sindatos">En curso</span>@elseif ($r->aTiempo)<span class="mt-st is-aldia">A tiempo</span>@else<span class="mt-st is-vencido">Tarde</span>@endif</td></tr>@endforeach</tbody>
				</table></div>
			@endif
		</section>
	</div>

	{{-- Disponibilidad --}}
	<div class="mt-tab" id="tDisp" data-tab-de="rep">
		<section class="eg-card">
			<h3 class="mt-h"><i class="fas fa-heart-pulse"></i> Disponibilidad, MTBF y MTTR <small>MTBF con horómetro si hay lecturas; si no, horas calendario</small></h3>
			<div class="mt-scroll"><table class="mt-tabla">
				<thead><tr><th>Equipo</th><th class="num">Correctivas</th><th class="num">Horas parado</th><th style="min-width:160px">Disponibilidad</th><th class="num">MTTR</th><th class="num">MTBF</th></tr></thead>
				<tbody>@foreach ($confiabilidad->take(150) as $r)
					@php($col = $r->disponibilidad >= 97 ? 'var(--success)' : ($r->disponibilidad >= 90 ? 'var(--warning)' : 'var(--danger)'))
					<tr><td><a href="{{ route('mtto.equipos.show', $r->id) }}"><b>{{ $r->codigo }}</b></a> {{ Str::limit($r->nombre, 36) }}</td><td class="num">{{ $r->fallas }}</td><td class="num">{{ $n($r->parada, 1) }}</td>
						<td><div style="display:flex;align-items:center;gap:8px"><span class="mt-bar" style="flex:1;--s: {{ $col }}; --p: {{ $r->disponibilidad }}%"><span></span></span><b style="font-size:12px">{{ $n($r->disponibilidad, 1) }}%</b></div></td>
						<td class="num">{{ $r->mttr !== null ? $n($r->mttr, 1).' h' : '—' }}</td><td class="num">{{ $r->mtbf !== null ? $n($r->mtbf).' h' : '—' }}</td></tr>
				@endforeach</tbody>
			</table></div>
		</section>
	</div>

	{{-- Vida útil --}}
	<div class="mt-tab" id="tVida" data-tab-de="rep">
		<section class="eg-card">
			<h3 class="mt-h"><i class="fas fa-hourglass-half"></i> Vida útil consumida <small>años desde la compra o horas/km frente a la vida típica del tipo</small></h3>
			@if ($vida->isEmpty())
				<div class="mt-empty"><i class="fas fa-hourglass"></i>Registre la fecha de compra de los equipos para ver su vida útil.</div>
			@else
				<div class="mt-scroll"><table class="mt-tabla">
					<thead><tr><th>Equipo</th><th>Tipo</th><th>Base</th><th style="min-width:160px">Consumido</th><th class="num">Mantenimiento acumulado</th><th class="num">Precio de compra</th></tr></thead>
					<tbody>@foreach ($vida as $r)
						@php($col = $r->pct >= 100 ? 'var(--danger)' : ($r->pct >= 80 ? 'var(--warning)' : 'var(--success)'))
						<tr><td><a href="{{ route('mtto.equipos.show', $r->id) }}"><b>{{ $r->codigo }}</b></a> {{ Str::limit($r->nombre, 32) }}</td><td>{{ $r->tipo }}</td><td>{{ $r->txt }}</td>
							<td><div style="display:flex;align-items:center;gap:8px"><span class="mt-bar" style="flex:1;--s: {{ $col }}; --p: {{ min(100, $r->pct) }}%"><span></span></span><b style="font-size:12px">{{ $n($r->pct) }}%</b></div></td>
							<td class="num">$ {{ $n($r->costo) }}@if ($r->precio && $r->costo > $r->precio * .5) <i class="fas fa-triangle-exclamation" style="color:var(--warning)" title="El mantenimiento ya supera la mitad del precio de compra"></i>@endif</td><td class="num">{{ $r->precio ? '$ '.$n($r->precio) : '—' }}</td></tr>
					@endforeach</tbody>
				</table></div>
			@endif
		</section>
	</div>

	{{-- Documentos --}}
	<div class="mt-tab" id="tDocs" data-tab-de="rep">
		<section class="eg-card">
			<h3 class="mt-h"><i class="fas fa-file-shield"></i> Documentos vencidos o por vencer (60 días) <small>SOAT, técnico-mecánica, matrícula…</small></h3>
			@forelse ($documentos as $d)
				<a class="mt-row {{ $d->dias < 0 ? 'is-vencido' : ($d->dias <= 30 ? 'is-proximo' : 'is-aldia') }}" href="{{ route('mtto.equipos.show', $d->id) }}">
					<span class="mt-row__ico"><i class="fas fa-file-lines"></i></span>
					<span class="mt-row__tit"><em>{{ $d->codigo }}</em>{{ $d->documento }}</span>
					<span class="mt-row__der">{{ $d->dias < 0 ? 'Vencido hace '.abs($d->dias).' días' : 'Vence en '.$d->dias.' días' }}<small>{{ $d->vence }}</small></span>
					<span class="mt-row__sub">{{ $d->nombre }}</span>
				</a>
			@empty
				<div class="mt-empty"><i class="fas fa-file-circle-check"></i>Ningún documento vence en los próximos 60 días.</div>
			@endforelse
		</section>
	</div>
</div>
@endif
@endsection

@push('scripts')
@if ($listo)
<script>
(function () {
	var el = document.getElementById('mtGrafMes'), hecho = false;
	function pintar() {
		if (hecho || !el || !window.Chart || !el.offsetParent) return; hecho = true;
		var css = getComputedStyle(el), area = css.getPropertyValue('--area').trim() || '#a4501f', muted = css.getPropertyValue('--muted').trim(), borde = css.getPropertyValue('--border').trim();
		var d = {!! json_encode($costoMeses->map(fn ($m) => ['l' => $m->etiqueta, 'r' => round($m->repuestos), 'm' => round($m->mano)])->values()) !!};
		new Chart(el, { type: 'bar', data: { labels: d.map(function (x) { return x.l; }), datasets: [
			{ label: 'Repuestos', data: d.map(function (x) { return x.r; }), backgroundColor: area, borderRadius: 6, stack: 'c' },
			{ label: 'Mano de obra', data: d.map(function (x) { return x.m; }), backgroundColor: '#0b7fab', borderRadius: 6, stack: 'c' }] },
			options: { responsive: true, maintainAspectRatio: false, plugins: { datalabels: { display: false }, legend: { labels: { color: muted, boxWidth: 12 } }, tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + MT.pesos(c.parsed.y); } } } },
				scales: { x: { stacked: true, ticks: { color: muted }, grid: { display: false } }, y: { stacked: true, ticks: { color: muted, callback: function (v) { return '$' + MT.num(v / 1000) + 'k'; } }, grid: { color: borde } } } } });
	}
	document.addEventListener('mt:tab', function () { setTimeout(pintar, 30); });
	window.addEventListener('load', pintar); setTimeout(pintar, 400);
})();
</script>
@endif
@endpush
