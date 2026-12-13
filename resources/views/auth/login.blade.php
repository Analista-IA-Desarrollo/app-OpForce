{{--
	Ingreso a la plataforma (marca OpForce).
	Izquierda: azul noche con el símbolo OpForce en grande (los cuatro arcos de las empresas del grupo).
	Derecha: el formulario (usuario y contraseña, mostrar contraseña, aviso de Bloq Mayús, recordarme).
	Estilos: resources/css/nucleo/acceso.css (incrustado: no requiere compilar).
--}}
@extends('nucleo.layouts.plane')
@section('title', '/ Ingresar')

@php
	$cfg = config('areas');
	$marca = $cfg['brand']['name'] ?? 'OpForce';
	$h = (int) date('G');
	$saludo = $h < 12 ? 'Buenos días.' : ($h < 19 ? 'Buenas tardes.' : 'Buenas noches.');
	$nAreas = collect($cfg['areas'] ?? [])->reject(fn ($a) => $a['soon'] ?? false)->count();
@endphp

@push('head')
	<style>{!! file_get_contents(resource_path('css/nucleo/acceso.css')) !!}</style>
@endpush

@section('body')
<main class="acc">
	{{-- ── Marca ─────────────────────────────────────────────────────── --}}
	<section class="acc-marca" aria-label="{{ $marca }}">
		<svg class="acc-mosaico" viewBox="0 0 128 128" aria-hidden="true">
			{{-- El símbolo OpForce en grande: los cuatro arcos (Siamo, Proservis, Affine, Anfibia) llegan uno a uno. --}}
			<g transform="translate(4 4) rotate(-80 60 60)" fill="none" stroke-width="15" stroke-linecap="round">
				<circle style="--i:0" cx="60" cy="60" r="44" stroke="#4A86D6" stroke-dasharray="44 232.46" stroke-dashoffset="0"/>
				<circle style="--i:1" cx="60" cy="60" r="44" stroke="#EABC00" stroke-dasharray="44 232.46" stroke-dashoffset="-69.11"/>
				<circle style="--i:2" cx="60" cy="60" r="44" stroke="#E0457A" stroke-dasharray="44 232.46" stroke-dashoffset="-138.23"/>
				<circle style="--i:3" cx="60" cy="60" r="44" stroke="#96BE3A" stroke-dasharray="44 232.46" stroke-dashoffset="-207.34"/>
			</g>
			<g transform="translate(4 4)"><g class="acc-figura">
				<path d="M42.8 40.3 L59.6 78.9 M78 40.3 L66 69.7" fill="none" stroke="#FFFFFF" stroke-width="7" stroke-linecap="round"/>
				<circle cx="60.4" cy="45.3" r="5.8" fill="#FFFFFF"/>
			</g></g>
		</svg>

		<a href="{{ url('/') }}" class="acc-marca__logo">
			@include('nucleo.shell.logo', ['size' => 44, 'id' => 'acc'])
			<span>{{ $marca }}</span>
		</a>

		<div class="acc-marca__txt">
			<h1>{{ $cfg['brand']['tagline'] ?? 'La fuerza de la operación' }}.</h1>
			<p>Siamo, Proservis, Affine y Anfibia en una sola plataforma: lo que un área entrega, la otra ya lo encuentra listo. {{ $nAreas }} áreas conectadas por procesos.</p>
		</div>

		<span class="acc-marca__pie">© {{ date('Y') }} {{ $cfg['brand']['company'] ?? $marca }} · Uso interno</span>
	</section>

	{{-- ── Formulario ───────────────────────────────────────────────── --}}
	<section class="acc-panel">
		<button type="button" class="acc-tema" data-sui-theme title="Modo claro / oscuro" aria-label="Cambiar entre modo claro y oscuro">
			<i class="fas fa-moon sui-theme-dark" aria-hidden="true"></i><i class="fas fa-sun sui-theme-light" aria-hidden="true"></i>
		</button>

		<form action="{{ route('login') }}" method="POST" class="acc-form eg-sin-mejora" data-acc-form novalidate>
			@csrf
			<div class="acc-form__cab">
				<h2>{{ $saludo }}</h2>
				<p>Entra con tu usuario de {{ $marca }}.</p>
			</div>

			@if ($errors->any())
				<div class="acc-aviso acc-aviso--error" role="alert"><strong>No pudimos entrar.</strong> {{ $errors->first('username') ?: $errors->first('password') ?: $errors->first() }}</div>
			@endif
			@if (session('status'))
				<div class="acc-aviso" role="status">{{ session('status') }}</div>
			@endif

			<div class="acc-campo">
				<label for="accUsuario">Usuario</label>
				<input id="accUsuario" class="acc-input" type="text" name="username" value="{{ old('username') }}" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="30" required autofocus placeholder="tu.usuario">
			</div>
			<div class="acc-campo">
				<label for="accClave">Contraseña</label>
				<span class="acc-clave">
					<input id="accClave" class="acc-input" type="password" name="password" autocomplete="current-password" maxlength="30" required placeholder="Tu contraseña" data-acc-clave>
					<button type="button" class="acc-ver" data-acc-ver aria-label="Mostrar contraseña" title="Mostrar contraseña"><i class="fas fa-eye" aria-hidden="true"></i></button>
				</span>
				<small class="acc-ayuda-campo" data-acc-mayus>Te avisamos si tienes Bloq Mayús activado.</small>
			</div>

			<div class="acc-fila">
				<label class="acc-recordar"><input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}> Recordar este equipo</label>
				<a href="{{ route('password.request') }}">Olvidé mi contraseña</a>
			</div>

			<button type="submit" class="acc-entrar" name="login" data-acc-entrar>Entrar</button>

			<p class="acc-ayuda">¿No puedes entrar? Pide ayuda a TI.</p>
		</form>

		<footer class="acc-pie">{{ config('app.version') }} · powered by DihekeSoft</footer>
	</section>
</main>
@endsection

@push('scripts')
<script>
(function () {
	var form = document.querySelector('[data-acc-form]'); if (!form) return;
	var clave = form.querySelector('[data-acc-clave]'), ver = form.querySelector('[data-acc-ver]'), mayus = form.querySelector('[data-acc-mayus]');
	var textoMayus = mayus.textContent;
	ver.addEventListener('click', function () {
		var mostrar = clave.type === 'password';
		clave.type = mostrar ? 'text' : 'password';
		ver.innerHTML = '<i class="fas fa-eye' + (mostrar ? '-slash' : '') + '" aria-hidden="true"></i>';
		ver.title = mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña';
		ver.setAttribute('aria-label', ver.title);
		clave.focus();
	});
	['keydown', 'keyup'].forEach(function (ev) {
		clave.addEventListener(ev, function (e) {
			if (!e.getModifierState) return;
			var on = e.getModifierState('CapsLock');
			mayus.classList.toggle('is-alerta', on);
			mayus.textContent = on ? 'Bloq Mayús está activado.' : textoMayus;
		});
	});
	form.addEventListener('submit', function (e) {
		var vacio = Array.prototype.find.call(form.querySelectorAll('input[required]'), function (i) { return !i.value.trim(); });
		if (vacio) {
			e.preventDefault();
			vacio.setAttribute('aria-invalid', 'true');
			vacio.classList.remove('is-falta'); void vacio.offsetWidth; vacio.classList.add('is-falta'); vacio.focus();
			return;
		}
		var b = form.querySelector('[data-acc-entrar]'); b.disabled = true;
		b.innerHTML = '<i class="fas fa-circle-notch fa-spin" aria-hidden="true"></i> Entrando…';
	});
	form.addEventListener('input', function (e) { if (e.target.value) e.target.removeAttribute('aria-invalid'); });
})();
</script>
@endpush
