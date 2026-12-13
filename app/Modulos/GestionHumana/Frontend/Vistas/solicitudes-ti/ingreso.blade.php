{{-- Solicitar usuario a TI (UsuarioEquipo de Gestion-Humana-TI): persona que ingresa + «Reemplaza a alguien» o «Cargo nuevo». --}}
@extends('nucleo.layouts.menu')
@php($Cat = \App\Modulos\GestionHumana\Backend\Catalogos\SolicitudesTiCatalogo::class)
@section('title', '/ Solicitar usuario')

@section('page_heading')
	<div class="row">
		<span id="titulo">Solicitar usuario a TI</span>
		<span id="btns-top" class="pull-right"><a class="btn btn-default" href="{{ route('gesthum.solicitudes-ti.index') }}"><i class="fas fa-list-check"></i> Solicitudes</a></span>
	</div>
@endsection

@section('section')
	@php($tipo = old('tipo', 'REEMPLAZO'))
	<div class="col-xs-12 ghs-wrap">
		@include('gestion-humana::solicitudes-ti._base')

		<form method="POST" action="{{ route('gesthum.solicitudes-ti.ingreso.guardar') }}" class="ghs-form" id="ghs-ingreso" novalidate>
			@csrf
			<div class="ghs-wrap">
				<div class="ghs-tabs" role="radiogroup" aria-label="Tipo de ingreso">
					<label><input type="radio" name="tipo" value="REEMPLAZO" @checked($tipo === 'REEMPLAZO')><span><i class="fas fa-people-arrows"></i> Reemplaza a alguien</span></label>
					<label><input type="radio" name="tipo" value="CARGO_NUEVO" @checked($tipo === 'CARGO_NUEVO')><span><i class="fas fa-user-plus"></i> Cargo nuevo</span></label>
				</div>

				<section class="eg-card">
					<h3><i class="fas fa-user"></i>Persona que ingresa</h3>
					<div class="ghs-grid">
						<label class="ghs-campo ghs-campo--req"><span>Cédula</span>
							<input type="text" name="cedula" id="ghs-cedula" value="{{ old('cedula') }}" inputmode="numeric" autocomplete="off" maxlength="12" required>
							<small id="ghs-cedula-nota">Si ya existe en {{ config('areas.brand.name', 'OpForce') }}, se usan sus datos.</small>
						</label>
						<label class="ghs-campo ghs-campo--req"><span>Nombre completo</span>
							<input type="text" name="nombre" id="ghs-nombre" value="{{ old('nombre') }}" maxlength="150" required style="text-transform:uppercase">
						</label>
						<label class="ghs-campo ghs-campo--req"><span>Empresa</span>
							<select name="empresa" required><option value="">Elige…</option>@foreach ($Cat::EMPRESAS as $e)<option @selected(old('empresa') === $e)>{{ $e }}</option>@endforeach</select>
						</label>
						<label class="ghs-campo ghs-campo--req"><span>Ciudad</span>
							<input type="text" name="ciudad" value="{{ old('ciudad') }}" list="ghs-ciudades" maxlength="80" required style="text-transform:uppercase">
						</label>
						<label class="ghs-campo ghs-campo--req"><span>Fecha de ingreso</span>
							<input type="date" name="fecha" value="{{ old('fecha') }}" required>
						</label>
						<label class="ghs-campo"><span>Celular</span>
							<input type="tel" name="celular" value="{{ old('celular') }}" maxlength="30" autocomplete="off">
						</label>
					</div>
				</section>

				<section class="eg-card" id="ghs-bloque-reemplazo">
					<h3><i class="fas fa-people-arrows"></i>Persona a la que reemplaza</h3>
					<input type="hidden" name="reemplaza_terc" id="ghs-rem-id" value="{{ old('reemplaza_terc') }}">
					<input type="hidden" name="reemplaza_etiqueta" id="ghs-rem-etq" value="{{ old('reemplaza_etiqueta') }}">
					<div class="ghs-wrap">
						<div class="ghs-buscador">
							<label class="ghs-campo ghs-campo--req"><span>Buscar por nombre o cédula</span>
								<input type="search" id="ghs-rem-q" autocomplete="off" placeholder="Escribe al menos 3 letras" aria-controls="ghs-rem-res">
							</label>
							<div class="ghs-resultados ghs-oculto" id="ghs-rem-res" role="listbox"></div>
						</div>
						<div class="ghs-elegido {{ old('reemplaza_terc') ? '' : 'ghs-oculto' }}" id="ghs-rem-elegido" aria-live="polite"><b id="ghs-rem-nombre">{{ old('reemplaza_etiqueta') }}</b><small>Se le pedirán a TI las licencias y permisos que usaba esta persona.</small></div>
						<div class="ghs-grid">
							<label class="ghs-campo"><span>Cargo de la persona reemplazada</span>
								<input type="text" name="reemplaza_cargo" id="ghs-rem-cargo" value="{{ old('reemplaza_cargo') }}" list="ghs-cargos" maxlength="150" style="text-transform:uppercase">
							</label>
							<label class="ghs-campo"><span>Su correo</span>
								<input type="email" name="reemplaza_correo" id="ghs-rem-correo" value="{{ old('reemplaza_correo') }}" maxlength="150">
							</label>
						</div>
					</div>
				</section>

				<section class="eg-card">
					<h3><i class="fas fa-briefcase"></i>Cargo y accesos</h3>
					<div class="ghs-grid">
						<label class="ghs-campo ghs-campo--req" id="ghs-campo-cargo"><span>Cargo</span>
							<input type="text" name="cargo" id="ghs-cargo" value="{{ old('cargo') }}" list="ghs-cargos" maxlength="150" style="text-transform:uppercase">
							<small id="ghs-cargo-nota">En un reemplazo, si lo dejas vacío se usa el cargo de la persona reemplazada.</small>
						</label>
						<label class="ghs-campo" id="ghs-campo-correo"><span>Correo a crear</span>
							<input type="email" name="correo_solicitado" value="{{ old('correo_solicitado') }}" maxlength="150" placeholder="Opcional: si lo dejas vacío lo define TI">
						</label>
						<label class="ghs-campo"><span>Jefe inmediato</span>
							<input type="text" name="jefe" value="{{ old('jefe') }}" maxlength="150" style="text-transform:uppercase">
						</label>
						<label class="ghs-campo"><span>Equipo</span>
							<select name="equipo" id="ghs-equipo">
								<option value="">Sin indicar</option>
								@foreach ($Cat::EQUIPO as $cod => $txt)<option value="{{ $cod }}" @selected(old('equipo') === $cod)>{{ $txt }}</option>@endforeach
							</select>
						</label>
					</div>
					<div class="ghs-campo" style="margin-top:12px"><span>Sistemas que necesita</span>
						<div class="ghs-checks">
							@foreach ($Cat::SISTEMAS as $sis)<label><input type="checkbox" name="sistemas[]" value="{{ $sis }}" @checked(in_array($sis, old('sistemas', []), true))> {{ $sis }}</label>@endforeach
						</div>
					</div>
					<label class="ghs-campo" style="margin-top:12px"><span>Comentario para TI</span>
						<textarea name="comentario" maxlength="2000">{{ old('comentario') }}</textarea>
					</label>
				</section>
			</div>

			<aside class="eg-card ghs-panel">
				<h3><i class="fas fa-paper-plane"></i>Enviar a TI</h3>
				<p class="ghs-nota">La solicitud llega a TI como un caso de la mesa de ayuda («Casos de soporte»). Cuando TI cree el usuario, te llega la respuesta y el caso queda resuelto: entra al caso para confirmar el cierre.</p>
				<p class="ghs-nota">Si la persona no existe en {{ config('areas.brand.name', 'OpForce') }}, se crea como tercero (con su usuario de {{ config('areas.brand.name', 'OpForce') }}) al enviar.</p>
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
	var form = document.getElementById('ghs-ingreso');
	if (!form) { return; }
	var $ = function (id) { return document.getElementById(id); };
	var tipo = function () { var r = form.querySelector('input[name="tipo"]:checked'); return r ? r.value : 'REEMPLAZO'; };
	var aplicarTipo = function () {
		var rem = tipo() === 'REEMPLAZO';
		$('ghs-bloque-reemplazo').classList.toggle('ghs-oculto', !rem);
		$('ghs-campo-correo').classList.toggle('ghs-oculto', rem);
		$('ghs-cargo-nota').classList.toggle('ghs-oculto', !rem);
		$('ghs-campo-cargo').classList.toggle('ghs-campo--req', !rem);
		var reut = $('ghs-equipo').querySelector('option[value="REUTILIZAR"]');
		if (reut) { reut.hidden = !rem; if (!rem && $('ghs-equipo').value === 'REUTILIZAR') { $('ghs-equipo').value = 'ASIGNAR'; } }
	};
	form.querySelectorAll('input[name="tipo"]').forEach(function (r) { r.addEventListener('change', aplicarTipo); });
	aplicarTipo();

	// Cédula: solo dígitos (máx. 12) y, al salir, si ya existe en OpForce se trae el nombre.
	var ced = $('ghs-cedula'), nota = $('ghs-cedula-nota');
	ced.addEventListener('input', function () { ced.value = ced.value.replace(/\D+/g, '').slice(0, 12); });
	ced.addEventListener('change', function () {
		if (ced.value.length < 6) { return; }
		ghsPersonas.porCedula(ced.value).then(function (p) {
			nota.classList.remove('ghs-nota--alerta');
			if (!p) { nota.textContent = 'No está en {{ config('areas.brand.name', 'OpForce') }}: se creará al enviar.'; return; }
			if (!$('ghs-nombre').value) { $('ghs-nombre').value = p.nombre; }
			nota.textContent = 'Ya existe en {{ config('areas.brand.name', 'OpForce') }}: ' + p.nombre + (p.activo ? '' : ' (inactivo)') + '.';
			if (p.abierta) { nota.textContent += ' Tiene abierta la solicitud ' + p.abierta + '.'; nota.classList.add('ghs-nota--alerta'); }
		});
	});

	ghsPersonas.buscador($('ghs-rem-q'), $('ghs-rem-res'), function (p) {
		$('ghs-rem-id').value = p.terc_id;
		var etq = p.nombre + ' · C.C. ' + p.cedula;
		$('ghs-rem-etq').value = etq;
		$('ghs-rem-nombre').textContent = etq;
		$('ghs-rem-elegido').classList.remove('ghs-oculto');
		$('ghs-rem-cargo').value = p.cargo || '';
		$('ghs-rem-correo').value = p.correo || '';
		if (!$('ghs-cargo').value && p.cargo) { $('ghs-cargo').value = p.cargo; }
		$('ghs-rem-q').value = '';
	});
})();
</script>
@endpush
