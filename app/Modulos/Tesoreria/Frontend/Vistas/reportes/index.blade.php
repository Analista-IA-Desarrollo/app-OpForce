{{-- Tesorería · Constructor de reportes: mis reportes, compartidos conmigo y plantillas. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Reportes de Tesorería')
@section('page_heading', 'Reportes de Tesorería')

@include('tesoreria::reportes.partials.recursos')

@section('section')
	<div class="col-xs-12 eg-full fr" style="--c: #0d7a5f;">
		<div class="fr-head">
			<p class="fr-muted" style="margin:0;max-width:760px">Arme sus propias tablas dinámicas y gráficas sobre el auxiliar contable cargado: elija filtros, filas, columnas y valores, agregue márgenes con fórmulas, guarde y comparta. Toque cualquier cifra para ver los movimientos que la forman.</p>
			@if ($puedeCrear)
				<div class="fr-head__actions">
					<a href="{{ route('fin.reportes.crear') }}" class="btn btn-primary"><i class="fas fa-plus"></i> Reporte nuevo</a>
				</div>
			@endif
		</div>

		@unless ($hayDatos)
			<div class="fr-msg fr-mt"><i class="fas fa-file-arrow-up"></i>Todavía no hay información cargada. Suba el auxiliar contable en <a href="{{ url('tesoreria/cargas') }}">Cargar información</a> para ver datos en los reportes.</div>
		@endunless

		<h2 class="fr-section-title"><i class="fas fa-user"></i> Mis reportes <small>{{ $mios->count() }}</small></h2>
		@if ($mios->isEmpty())
			<div class="fr-empty"><i class="fas fa-table-cells"></i>Aún no tiene reportes. {{ $puedeCrear ? 'Empiece con una plantilla de abajo o cree uno nuevo.' : '' }}</div>
		@else
			<div class="fr-grid">@foreach ($mios as $r)@include('tesoreria::reportes.partials.tarjeta', ['r' => $r, 'mio' => true])@endforeach</div>
		@endif

		@if ($compartidos->isNotEmpty())
			<h2 class="fr-section-title"><i class="fas fa-users"></i> Compartidos conmigo <small>{{ $compartidos->count() }}</small></h2>
			<div class="fr-grid">@foreach ($compartidos as $r)@include('tesoreria::reportes.partials.tarjeta', ['r' => $r, 'mio' => false])@endforeach</div>
		@endif

		@if ($puedeCrear)
			<h2 class="fr-section-title"><i class="fas fa-wand-magic-sparkles"></i> Plantillas <small>reportes listos que reproducen las hojas de Excel de Tesorería</small></h2>
			<div class="fr-grid">
				@foreach ($plantillas as $clave => $p)
					<article class="fr-card">
						<span class="fr-card__icon"><i class="{{ $p['icono'] }}"></i></span>
						<h3><a href="{{ route('fin.reportes.crear', ['plantilla' => $clave]) }}">{{ $p['nombre'] }}</a></h3>
						<p>{{ $p['descripcion'] }}</p>
						<div class="fr-card__foot"><span class="fr-pill"><i class="fas fa-file-excel"></i> {{ $p['hoja'] }}</span></div>
					</article>
				@endforeach
			</div>
			<form method="POST" action="{{ route('fin.reportes.plantillas') }}" class="fr-mt">
				@csrf
				<button type="submit" class="btn btn-default"><i class="fas fa-copy"></i> Crear todas las plantillas como reportes guardados</button>
				<span class="fr-muted" style="font-size:12.5px;margin-left:6px">Quedan compartidos con el equipo de Tesorería; los que piden proyecto, cliente o unidad lo preguntan al abrirlos.</span>
			</form>
			<form method="POST" action="{{ route('fin.reportes.hojas') }}" class="fr-mt">
				@csrf
				<button type="submit" class="btn btn-primary"><i class="fas fa-file-excel"></i> Crear los reportes de las hojas del libro ({{ count(config('tesoreria-hojas', [])) }})</button>
				<span class="fr-muted" style="font-size:12.5px;margin-left:6px">Una por cada pestaña del Excel «Ingresos vs costo» (SIAMO, PALERMO, CIAT, INDEGA, SERVICIOS AGRÍCOLAS, MÁRGENES…), con su mismo filtro y siempre con la última carga.</span>
			</form>
		@endif
	</div>
@endsection
