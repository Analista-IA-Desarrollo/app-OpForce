{{-- Plataforma TI · Registrar caso (nuevoCaso html:2947-2981). Todos reportan solo qué pasó; el equipo completa responsable, cliente, tipo, etc. en el detalle del caso. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ '.($cap['equipo'] ? 'Registrar caso' : 'Nueva solicitud'))

@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $cap['equipo'] ? 'Registrar caso de soporte' : 'Nueva solicitud a TI' }}</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-default" href="{{ $cap['todo'] ? route('tic.pti.casos.index') : route('tic.pti.solicitudes') }}"><i class="fas fa-arrow-left"></i> Volver</a>
		</span>
	</div>
@endsection

@section('section')
	@php($eq = $cap['equipo'])
	<div class="col-xs-12 pti-wrap">
		@include('tic::soporte._base')
		<form method="POST" action="{{ route('tic.pti.casos.store') }}" enctype="multipart/form-data" class="pti-form" data-pti-caso>
			@csrf
			@if ($pre['equipo'])<input type="hidden" name="equipo" value="{{ $pre['equipo'] }}">@endif
			@if ($pre['origen'])<input type="hidden" name="origen" value="{{ $pre['origen'] }}">@endif
			<div class="pti-wrap">
				<section class="eg-card">
					<h3><i class="fas fa-headset"></i> ¿Qué pasa?</h3>
					<div class="tic-fields">
						<div class="tic-2col">
							<label>Compañía *
								<select name="empresa" required>
									<option value="">Selecciona…</option>
									@foreach ($empresas as $e)<option @selected(old('empresa', $pre['empresa']) === $e)>{{ $e }}</option>@endforeach
								</select>
							</label>
							<label>Tipo de soporte *
								<select name="linea" required>
									<option value="">Selecciona…</option>
									@foreach ($lineas as $l)<option @selected(old('linea', $pre['linea'] ?? null) === $l)>{{ $l }}</option>@endforeach
								</select>
							</label>
						</div>
						<label>Asunto *<input type="text" name="asunto" maxlength="300" required value="{{ old('asunto', $pre['asunto']) }}" placeholder="En pocas palabras, ¿qué necesitas?"></label>
						<label>Descripción<textarea name="descripcion" rows="5" maxlength="10000" placeholder="Qué estabas haciendo, qué mensaje sale, desde cuándo pasa…" data-pti-descripcion>{{ old('descripcion', $pre['descripcion'] ?? null) }}</textarea></label>
						<label>Archivos (máximo 3, de 4 MB cada uno: imágenes, PDF, Office, texto, CSV o ZIP)
							<input type="file" name="archivos[]" multiple accept=".png,.jpg,.jpeg,.gif,.webp,.pdf,.txt,.log,.csv,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip" data-pti-archivos>
						</label>
					</div>
				</section>
			</div>

			<aside class="pti-wrap tic-sticky">
				@php($ctx = $pre['contexto'] ?? [])
				@if ($ctx)
					<section class="eg-card pti-auto">
						<h3><i class="fas fa-wand-magic-sparkles"></i> Se envía con tu solicitud</h3>
						<dl>
							<dt>Quién pide</dt><dd>{{ $ctx['nombre'] }}@if ($ctx['correo'])<small>{{ $ctx['correo'] }}</small>@endif</dd>
							@if ($ctx['empresa'])<dt>Compañía</dt><dd>{{ $ctx['empresa'] }}</dd>@endif
							@if ($ctx['pantalla'])<dt>Desde</dt><dd>{{ $ctx['pantalla'] }}</dd>@endif
						</dl>
						<p class="pti-nota">Revisa el asunto y la descripción y completa lo que falta.</p>
					</section>
				@endif
				<section class="eg-card">
					<h3><i class="fas fa-signal"></i> Prioridad</h3>
					<div class="tic-prios">
						@foreach ($prioridades as $p)
							@continue(! $eq && $p === 'Crítica')
							<label class="tic-prio" style="--c: {{ \App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo::colorPrioridad($p) }};">
								<input type="radio" name="prioridad" value="{{ $p }}" @checked(old('prioridad', 'Media') === $p)>
								<span><b>{{ $p }}</b><small>{{ ['Crítica' => 'Se cayó un servicio para muchos.', 'Alta' => 'No puedo trabajar.', 'Media' => 'Me afecta, pero puedo seguir.', 'Baja' => 'Cuando se pueda.'][$p] }}</small></span>
							</label>
						@endforeach
					</div>
					<button class="eg-btn eg-btn--area tic-full"><i class="fas fa-paper-plane"></i> {{ $eq ? 'Registrar caso' : 'Enviar solicitud' }}</button>
					<p class="pti-nota" style="margin-top:10px">Los tiempos se cuentan en horas laborales (lunes a viernes). {{ $eq ? '' : 'Podrás seguir tu caso en «Mis solicitudes».' }}</p>
				</section>
			</aside>
		</form>
	</div>
@endsection

@push('scripts')
<script>{!! file_get_contents(app_path('Modulos/Tic/Frontend/Scripts/soporte.js')) !!}</script>
<script>
(function () {
	// El cursor queda listo para escribir qué estaba haciendo.
	var asunto = document.querySelector('input[name="asunto"]');
	if (asunto && /:\s$/.test(asunto.value)) { asunto.focus(); asunto.setSelectionRange(asunto.value.length, asunto.value.length); }
})();
</script>
@endpush
