{{-- Tesorería · Tablero ejecutivo (port del dashboard de Apps Script: Dashboard.html + Charts.html + Styles.html) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Tablero ejecutivo · Tesorería')
@section('page_heading', 'Tablero ejecutivo')

@push('head')
	<style>{!! file_get_contents(app_path('Modulos/Tesoreria/Frontend/Estilos/tesoreria.css')) !!}</style>
@endpush

@section('section')
	@includeIf('tesoreria::reportes.partials.fijados')
@php
	$mesesNombres = \App\Modulos\Tesoreria\Backend\Servicios\MovimientosServicio::MESES;
	$c = $ajustes['colores'];
	$puedeCargar = auth()->user()->can('fin-cargar');
	$puedeAdmin = auth()->user()->can('fin-admin');
	// Meses completos (para el enlace «ver solo meses completos» del aviso)
	$completos = null;
	if ($carga && ! empty($carga->FICA_RESUMEN['porMes'])) {
		$pm = collect($carga->FICA_RESUMEN['porMes']);
		$med = $pm->pluck('filas')->sort()->values()[intdiv($pm->count(), 2)] ?? 0;
		$ok = $pm->filter(fn ($m) => $m['filas'] >= 0.3 * $med)->pluck('mes')->values();
		if ($ok->count() && $ok->count() < $pm->count()) {
			$completos = ['desde' => $ok->first(), 'hasta' => $ok->last()];
		}
	}
	$qs = fn (array $extra = []) => array_filter(array_merge(request()->only(['anio', 'compania', 'carga', 'desde', 'hasta', 'comparar']), $extra), fn ($v) => $v !== null && $v !== '');
@endphp
<div class="col-xs-12">
	<div class="ft" id="ftRoot" style="--ft-navy: {{ $c['navy'] }}; --ft-blue: {{ $c['blue'] }}; --ft-blue2: {{ $c['blue2'] }}; --ft-blueL: {{ $c['blueL'] }}; --ft-ok: {{ $c['ok'] }}; --ft-warn: {{ $c['warn'] }}; --ft-bad: {{ $c['bad'] }};">

		{{-- Filtros: año, compañía, meses, comparar --}}
		<div class="ft-bar">
			<form method="get" action="{{ route('fin.tablero') }}" id="ftFiltros">
				@if (count($anios) > 0)
					<label>Año
						<select name="anio" onchange="this.form.submit()">
							@foreach ($anios as $a)
								<option value="{{ $a }}" @selected($carga && $carga->FICA_ANIO == $a)>{{ $a }}</option>
							@endforeach
						</select>
					</label>
				@endif
				@if (count($companias) > 0)
					<label>Compañía
						<select name="compania" onchange="this.form.submit()">
							@foreach ($companias as $co)
								<option value="{{ $co }}" @selected($carga && $carga->FICA_COMPANIA === $co)>{{ $co }}</option>
							@endforeach
						</select>
					</label>
				@endif
				@if ($carga)
					@if (request('carga'))<input type="hidden" name="carga" value="{{ request('carga') }}">@endif
					<label>Desde
						<select name="desde">
							<option value="">Todos</option>
							@foreach ($mesesNombres as $i => $m)
								<option value="{{ $i + 1 }}" @selected(($filtros['desde'] ?? null) == $i + 1)>{{ ucfirst($m) }}</option>
							@endforeach
						</select>
					</label>
					<label>Hasta
						<select name="hasta">
							<option value="">Todos</option>
							@foreach ($mesesNombres as $i => $m)
								<option value="{{ $i + 1 }}" @selected(($filtros['hasta'] ?? null) == $i + 1)>{{ ucfirst($m) }}</option>
							@endforeach
						</select>
					</label>
					<label class="ft-check" title="{{ $tieneAnterior ? 'Muestra cuánto cambió cada cifra frente a la carga anterior del mismo año' : 'No hay una carga anterior de este año y compañía' }}">
						<input type="checkbox" name="comparar" value="1" @checked($comparar) @disabled(! $tieneAnterior)> Comparar con la carga anterior
					</label>
					<button type="submit" class="ft-btn"><i class="fas fa-filter"></i> Aplicar</button>
					@if ($filtros || $comparar)
						<a class="ft-btn" href="{{ route('fin.tablero', array_filter(['anio' => request('anio'), 'compania' => request('compania'), 'carga' => request('carga')])) }}"><i class="fas fa-xmark"></i> Quitar filtros</a>
					@endif
				@endif
			</form>
			<div class="ft-actions">
				@if ($carga && $datos && ! isset($datos['meta']['error']))
					<a class="ft-btn" href="{{ route('fin.tablero.excel', $qs()) }}"><i class="fas fa-file-excel"></i> Excel</a>
					<button type="button" class="ft-btn" onclick="finTableroPdf(this)"><i class="fas fa-file-pdf"></i> PDF</button>
				@endif
				@if ($puedeCargar)
					<a class="ft-btn" href="{{ route('fin.cargas.index') }}"><i class="fas fa-file-arrow-up"></i> Cargar información</a>
				@endif
				@if ($puedeAdmin)
					<a class="ft-btn" href="{{ route('fin.tablero.ajustes') }}" title="Proyectos, cliente de detalle, unidad, margen meta, umbrales y colores"><i class="fas fa-sliders"></i> Ajustes</a>
				@endif
			</div>
		</div>

		@if (! $carga)
			{{-- Estado vacío: guía para la primera carga --}}
			<div class="ft-empty">
				<i class="fas fa-file-circle-plus"></i>
				<h2>Aún no hay información cargada</h2>
				<p>El tablero se arma con el auxiliar contable que exporta SAP (la hoja <b>BASE</b> del Excel de ingresos vs. costos).</p>
				<ol>
					<li>Exporte el auxiliar contable del año desde SAP (o use el Excel que ya maneja Tesorería).</li>
					<li>Súbalo en <b>Cargar información</b>: el sistema reconoce la hoja y las columnas.</li>
					<li>Revise las advertencias (cuentas sin clasificar, meses parciales) y vuelva aquí.</li>
				</ol>
				<div>
					@if ($puedeCargar)
						<a class="ft-btn ft-btn--solid" href="{{ route('fin.cargas.index') }}"><i class="fas fa-file-arrow-up"></i> Cargar el auxiliar contable</a>
						<a class="ft-btn" href="{{ route('fin.cargas.plantilla') }}"><i class="fas fa-download"></i> Descargar plantilla de ejemplo</a>
					@else
						<p class="fin-muted">Pida a Tesorería que cargue el auxiliar contable del año.</p>
					@endif
				</div>
			</div>
		@elseif (isset($datos['meta']['error']))
			<div class="ft-warn ft-error"><i class="fas fa-circle-exclamation"></i><div><b>No se pudo calcular el tablero.</b><br>{{ $datos['meta']['error'] }}
				@if ($puedeCargar)<br><a href="{{ route('fin.cargas.show', $carga->FICA_ID) }}">Revisar la carga #{{ $carga->FICA_ID }}</a>@endif</div></div>
		@else
			@php($w = $datos['meta']['warnings'] ?? [])
			@if ($carga->FICA_ESTADO !== 'activa')
				<div class="ft-warn"><i class="fas fa-clock-rotate-left"></i><div>Está viendo la carga <b>#{{ $carga->FICA_ID }}</b> ({{ $carga->FICA_NOMBREORIGINAL }}), que ya fue <b>reemplazada</b>. <a href="{{ route('fin.tablero', ['anio' => $carga->FICA_ANIO, 'compania' => $carga->FICA_COMPANIA]) }}">Ver la carga vigente</a></div></div>
			@endif
			@if ($w)
				<div class="ft-warn" role="status"><i class="fas fa-triangle-exclamation"></i><div>
					<b>Avisos de la información cargada</b> (carga #{{ $carga->FICA_ID }} · {{ $carga->FICA_NOMBREORIGINAL }})
					<ul>@foreach ($w as $aviso)<li>{{ $aviso }}</li>@endforeach</ul>
					@if ($completos && ! $filtros)
						<a href="{{ route('fin.tablero', $qs($completos)) }}"><i class="fas fa-filter"></i> Ver solo los meses completos ({{ $mesesNombres[$completos['desde'] - 1] }}–{{ $mesesNombres[$completos['hasta'] - 1] }})</a>
					@endif
					@if ($puedeCargar && ! empty($carga->FICA_RESUMEN['sinClasificar']))
						{{ ($completos && ! $filtros) ? '·' : '' }} <a href="{{ route('fin.cuentas.index', ['ver' => 'pendientes']) }}"><i class="fas fa-list-check"></i> Clasificar cuentas</a>
					@endif
				</div></div>
			@endif
			<div class="ft-warn ft-error" id="ftError" style="display:none"><i class="fas fa-circle-exclamation"></i><span></span></div>

			<header class="ft-header">
				<div class="ft-hd">
					<div class="ft-hd__brand">
						<span class="ft-hd__logo"><i class="fas fa-coins"></i></span>
						<div class="ft-hd__empresa">{{ $ajustes['empresa'] }}<small>Gestión Financiera · Tesorería</small></div>
					</div>
					<div class="ft-hd__meta">
						<div class="ft-hd__t">Dashboard Financiero</div>
						<div class="ft-hd__s">Ingresos vs. Costos · Análisis de márgenes{{ $ajustes['nit'] ? ' · NIT '.$ajustes['nit'] : '' }}</div>
						@php($ms = $datos['meses'])
						<div class="ft-badge">PERIODO · {{ mb_strtoupper($ms[0]) }}{{ count($ms) > 1 ? ' – '.mb_strtoupper(end($ms)) : '' }} {{ $carga->FICA_ANIO }}{{ $carga->FICA_COMPANIA ? ' · '.$carga->FICA_COMPANIA : '' }} · COLOMBIA · CIFRAS EN MILLONES (COP)</div>
					</div>
				</div>
				<div class="ft-kpis" id="ftKpis"></div>
				<nav class="ft-tabs" aria-label="Vistas del tablero"><div class="ft-tabs__in" id="ftTabs" role="tablist"></div></nav>
			</header>

			@foreach (['resumen', 'mensual', 'cliente', 'contrato', 'proyecto', 'agricolas', 'margenes', 'proyeccion', 'reco'] as $p)
				<section class="ft-panel" id="p-{{ $p }}"></section>
			@endforeach
			<footer class="ft-footer">{{ $ajustes['empresa'] }} · Tablero generado desde la carga #{{ $carga->FICA_ID }} ({{ $carga->FICA_NOMBREORIGINAL }}, {{ optional($carga->FICA_FECHACREADO)->format('d/m/Y H:i') }}) · Cifras en pesos colombianos (COP) · Uso interno</footer>

			<form id="ftPdfForm" method="post" action="{{ route('fin.tablero.pdf', $qs()) }}" style="display:none">
				@csrf
				<input type="hidden" name="imagenes" value="{}">
			</form>
		@endif
	</div>
</div>
@endsection

@if ($carga && $datos && ! isset($datos['meta']['error']))
	@include('nucleo.ui.lib.chartjs')
	@push('scripts')
		<script>window.FIN_TABLERO = @json($datos); window.FIN_AJUSTES = @json($ajustes);</script>
		<script>{!! file_get_contents(app_path('Modulos/Tesoreria/Frontend/Scripts/tablero.js')) !!}</script>
	@endpush
@endif
