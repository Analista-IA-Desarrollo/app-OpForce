{{-- Tesorería · Constructor de reportes: editor visual con vista previa en vivo. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.($reporte->exists ? 'Editar' : 'Nuevo').' reporte')
@section('page_heading', $reporte->exists ? 'Editar reporte' : 'Reporte nuevo')

@include('tesoreria::reportes.partials.recursos')
@push('scripts')
	<script>
		window.FR_INICIO = {!! json_encode([
			'reporte' => [
				'id' => $reporte->exists ? $reporte->FIRE_ID : null, 'nombre' => $reporte->FIRE_NOMBRE, 'descripcion' => $reporte->FIRE_DESCRIPCION,
				'visibilidad' => $reporte->FIRE_VISIBILIDAD, 'roles' => $reporte->FIRE_ROLES ?: [], 'fijado' => (bool) $reporte->FIRE_FIJADO, 'plantilla' => $reporte->FIRE_PLANTILLA,
			],
			'config' => $config, 'campos' => $campos, 'anios' => $anios, 'companias' => $companias, 'opciones' => $opciones,
			'roles' => $roles, 'visibilidades' => $visibilidades,
		], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
	</script>
	<script>{!! file_get_contents(app_path('Modulos/Tesoreria/Frontend/Scripts/reportes-editor.js')) !!}</script>
@endpush

@section('section')
	<div class="col-xs-12 eg-full fr" style="--c: #0d7a5f;">
		<div class="fr-head">
			<div class="fr-head__title" style="flex:1 1 320px">
				<label for="fr-nombre" class="sr-only">Nombre del reporte</label>
				<input id="fr-nombre" class="fr-nombre" value="{{ $reporte->FIRE_NOMBRE }}" maxlength="120" placeholder="Nombre del reporte" autocomplete="off">
				<span id="fr-sucio" class="fr-pill" hidden><i class="fas fa-circle" style="font-size:7px;color:var(--warning)"></i> Sin guardar</span>
			</div>
			<div class="fr-head__actions">
				<a href="{{ route('fin.reportes.index') }}" class="btn btn-default"><i class="fas fa-arrow-left"></i> Volver</a>
				<a id="fr-ver" href="{{ $reporte->exists ? route('fin.reportes.ver', $reporte) : '#' }}" class="btn btn-default" @unless($reporte->exists) hidden @endunless><i class="fas fa-eye"></i> Ver</a>
				<div class="btn-group">
					<button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fas fa-download"></i> Exportar <span class="caret"></span></button>
					<ul class="dropdown-menu dropdown-menu-right">
						<li><a href="#" data-exportar="excel"><i class="fas fa-file-excel"></i> Excel</a></li>
						<li><a href="#" data-exportar="pdf"><i class="fas fa-file-pdf"></i> PDF</a></li>
					</ul>
				</div>
				<button type="button" id="fr-copia" class="btn btn-default" data-guardar="copia" @unless($reporte->exists) hidden @endunless><i class="fas fa-copy"></i> Guardar como copia</button>
				<button type="button" class="btn btn-primary" data-guardar="1"><i class="fas fa-floppy-disk"></i> Guardar</button>
			</div>
		</div>

		<div class="fr-editor fr-mt">
			<aside class="fr-panel" aria-label="Configuración del reporte">
				<div id="fr-panel-body"></div>
				<div class="fr-panel__foot">
					<button type="button" class="btn btn-primary" data-guardar="1"><i class="fas fa-floppy-disk"></i> Guardar</button>
					<span class="fr-muted" style="font-size:12px;align-self:center">Ctrl+S también guarda</span>
				</div>
			</aside>
			<section id="fr-preview" class="fr-preview" aria-label="Vista previa" aria-live="polite">
				<div class="fr-status"><i class="fas fa-circle-notch fa-spin fr-spin" aria-hidden="true"></i><span id="fr-estado">Calculando…</span></div>
				<ul id="fr-avisos" class="fr-avisos" hidden></ul>
				<div id="fr-charts" class="fr-charts"></div>
				<div id="fr-tabla" class="fr-tabla-wrap"></div>
			</section>
		</div>
	</div>
@endsection
