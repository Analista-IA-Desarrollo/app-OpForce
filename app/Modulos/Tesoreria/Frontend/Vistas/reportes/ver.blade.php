{{-- Tesorería · Constructor de reportes: ver un reporte (filtros al vuelo, detalle, exportar, enlace). --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.$reporte->FIRE_NOMBRE)
@section('page_heading', 'Reportes de Tesorería')

@include('tesoreria::reportes.partials.recursos')
@push('scripts')
	<script>
		window.FR_INICIO = {!! json_encode([
			'reporte' => ['id' => $reporte->FIRE_ID, 'nombre' => $reporte->FIRE_NOMBRE, 'descripcion' => $reporte->FIRE_DESCRIPCION],
			'config' => $config, 'campos' => $campos, 'anios' => $anios, 'companias' => $companias, 'filtrarTodo' => $puedeFiltrarTodo,
		], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
	</script>
	<script>{!! file_get_contents(app_path('Modulos/Tesoreria/Frontend/Scripts/reportes-visor.js')) !!}</script>
@endpush

@section('section')
	<div class="col-xs-12 eg-full fr" style="--c: #0d7a5f;">
		<div class="fr-head">
			<div style="min-width:0;flex:1 1 320px">
				<div class="fr-head__title"><h1>{{ $reporte->FIRE_NOMBRE }}</h1>@if ($reporte->FIRE_FIJADO)<i class="fas fa-thumbtack" style="color:var(--c)" title="Fijado en el inicio de Tesorería"></i>@endif</div>
				@if ($reporte->FIRE_DESCRIPCION)<p class="fr-muted" style="margin:4px 0 0">{{ $reporte->FIRE_DESCRIPCION }}</p>@endif
				<div class="fr-meta">
					<span><i class="fas fa-user"></i>{{ $reporte->duenio->name ?? $reporte->FIRE_CREADOPOR }}</span>
					<span><i class="fas fa-eye"></i>{{ $reporte->visibilidad_texto }}</span>
					<span><i class="fas fa-clock"></i>Actualizado el {{ ($reporte->FIRE_FECHAMODIFICADO ?? $reporte->FIRE_FECHACREADO)?->format('d/m/Y H:i') }}</span>
				</div>
			</div>
			<div class="fr-head__actions">
				<a href="{{ route('fin.reportes.index') }}" class="btn btn-default"><i class="fas fa-arrow-left"></i> Reportes</a>
				<button type="button" class="btn btn-default" data-copiar-enlace><i class="fas fa-link"></i> Copiar enlace</button>
				<button type="button" class="btn btn-success" data-exportar="excel"><i class="fas fa-file-excel"></i> Excel</button>
				<button type="button" class="btn btn-default" data-exportar="pdf"><i class="fas fa-file-pdf"></i> PDF</button>
				@if ($puedeEditar)
					<a href="{{ route('fin.reportes.editar', $reporte) }}" class="btn btn-primary"><i class="fas fa-pen"></i> Editar</a>
				@elseif ($puedeCrear)
					<form method="POST" action="{{ route('fin.reportes.duplicar', $reporte) }}" style="display:inline">@csrf<button type="submit" class="btn btn-primary"><i class="fas fa-copy"></i> Duplicar para mí</button></form>
				@endif
			</div>
		</div>

		<div id="fr-filtros" class="fr-bar fr-mt" aria-label="Filtros del reporte"></div>

		<section id="fr-preview" class="fr-preview fr-mt" aria-live="polite">
			<div class="fr-status"><i class="fas fa-circle-notch fa-spin fr-spin" aria-hidden="true"></i><span id="fr-estado">Calculando…</span></div>
			<ul id="fr-avisos" class="fr-avisos" hidden></ul>
			<div id="fr-charts" class="fr-charts"></div>
			<div id="fr-tabla" class="fr-tabla-wrap"></div>
		</section>
	</div>
@endsection
