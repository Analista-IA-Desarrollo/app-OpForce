{{-- Inactivar usuario (InactivacionUsuario de Gestion-Humana-TI). A diferencia del original, nada se inactiva al enviar: se inactiva cuando TI resuelve el caso. --}}
@extends('nucleo.layouts.menu')
@php($Cat = \App\Modulos\GestionHumana\Backend\Catalogos\SolicitudesTiCatalogo::class)
@section('title', '/ Inactivar usuario')

@section('page_heading')
	<div class="row">
		<span id="titulo">Inactivar usuario</span>
		<span id="btns-top" class="pull-right"><a class="btn btn-default" href="{{ route('gesthum.solicitudes-ti.index') }}"><i class="fas fa-list-check"></i> Solicitudes</a></span>
	</div>
@endsection

@section('section')
	<div class="col-xs-12 ghs-wrap">
		@include('gestion-humana::solicitudes-ti._base')

		<form method="POST" action="{{ route('gesthum.solicitudes-ti.retiro.guardar') }}" class="ghs-form" id="ghs-retiro" novalidate>
			@csrf
			<div class="ghs-wrap">
				<section class="eg-card">
					<h3><i class="fas fa-user-slash"></i>Persona que se retira</h3>
					<input type="hidden" name="terc_id" id="ghs-ret-id" value="{{ old('terc_id') }}">
					<input type="hidden" name="etiqueta" id="ghs-ret-etq" value="{{ old('etiqueta') }}">
					<div class="ghs-wrap">
						<div class="ghs-buscador">
							<label class="ghs-campo ghs-campo--req"><span>Buscar por nombre o cédula</span>
								<input type="search" id="ghs-ret-q" autocomplete="off" placeholder="Escribe al menos 3 letras" aria-controls="ghs-ret-res">
							</label>
							<div class="ghs-resultados ghs-oculto" id="ghs-ret-res" role="listbox"></div>
						</div>
						<div class="ghs-elegido {{ old('terc_id') ? '' : 'ghs-oculto' }}" id="ghs-ret-elegido" aria-live="polite"><b id="ghs-ret-nombre">{{ old('etiqueta') }}</b><small id="ghs-ret-nota"></small></div>
						<div class="ghs-grid">
							<label class="ghs-campo ghs-campo--req"><span>Empresa</span>
								<select name="empresa" required><option value="">Elige…</option>@foreach ($Cat::EMPRESAS as $e)<option @selected(old('empresa') === $e)>{{ $e }}</option>@endforeach</select>
							</label>
							<label class="ghs-campo ghs-campo--req"><span>Ciudad</span>
								<input type="text" name="ciudad" value="{{ old('ciudad') }}" list="ghs-ciudades" maxlength="80" required style="text-transform:uppercase">
							</label>
							<label class="ghs-campo"><span>Cargo</span>
								<input type="text" name="cargo" id="ghs-ret-cargo" value="{{ old('cargo') }}" list="ghs-cargos" maxlength="150" style="text-transform:uppercase">
							</label>
							<label class="ghs-campo"><span>Correo a inactivar</span>
								<input type="email" name="correo_actual" id="ghs-ret-correo" value="{{ old('correo_actual') }}" maxlength="150">
							</label>
							<label class="ghs-campo ghs-campo--req"><span>Fecha de retiro</span>
								<input type="date" name="fecha" value="{{ old('fecha') }}" required>
							</label>
						</div>
						<label class="ghs-campo"><span>Comentario para TI</span>
							<textarea name="comentario" maxlength="2000">{{ old('comentario') }}</textarea>
						</label>
					</div>
				</section>
			</div>

			<aside class="eg-card ghs-panel">
				<h3><i class="fas fa-paper-plane"></i>Enviar a TI</h3>
				<p class="ghs-nota">La solicitud llega a TI como un caso de la mesa de ayuda («Casos de soporte»). Las cuentas se inactivan cuando TI resuelve el caso; en ese momento la persona queda inactiva en {{ config('areas.brand.name', 'OpForce') }}.</p>
				<button class="eg-btn eg-btn--area"><i class="fas fa-paper-plane"></i> Enviar solicitud</button>
				<a class="eg-btn eg-btn--line" href="{{ route('gesthum.solicitudes-ti.index') }}">Cancelar</a>
			</aside>
		</form>

		<datalist id="ghs-ciudades">@foreach ($Cat::CIUDADES as $c)<option value="{{ $c }}">@endforeach</datalist>
		<datalist id="ghs-cargos">@foreach ($cargos as $c)<option value="{{ $c }}">@endforeach</datalist>
	</div>
	@include('gestion-humana::solicitudes-ti._buscador')
@endsection

@push('scripts')
<script>
(function () {
	var $ = function (id) { return document.getElementById(id); };
	if (!$('ghs-retiro')) { return; }
	ghsPersonas.buscador($('ghs-ret-q'), $('ghs-ret-res'), function (p) {
		$('ghs-ret-id').value = p.terc_id;
		var etq = p.nombre + ' · C.C. ' + p.cedula;
		$('ghs-ret-etq').value = etq;
		$('ghs-ret-nombre').textContent = etq;
		var nota = $('ghs-ret-nota');
		nota.textContent = p.abierta ? 'Ya tiene abierta la solicitud ' + p.abierta + '.' : (p.activo ? '' : 'Ya está inactiva en {{ config('areas.brand.name', 'OpForce') }}.');
		nota.classList.toggle('ghs-nota--alerta', !!p.abierta || !p.activo);
		$('ghs-ret-elegido').classList.remove('ghs-oculto');
		$('ghs-ret-cargo').value = p.cargo || '';
		$('ghs-ret-correo').value = p.correo || '';
		$('ghs-ret-q').value = '';
	});
})();
</script>
@endpush
