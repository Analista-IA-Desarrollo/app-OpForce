{{-- INDEGA nativo · entrada del personal de piso con su cédula (port de app/(auth)/login) --}}
@extends('indega::nativo.piso.base')
@section('titulo', 'Entrar')

@section('cuerpo')
<div class="login-shell">
	<button class="iconbtn" style="position:fixed;top:20px;right:20px;z-index:5" onclick="var o=IDG_TEMA();this.innerHTML=o?IDG.I.sun:IDG.I.moon" id="tema"></button>
	<div class="login-box">
		<div class="login-hero">
			<div class="login-hero-blob3"></div>
			<div class="login-hero-top">
				<div class="login-hero-mark" id="marca"></div>
				<span class="login-hero-word">INDEGA · {{ config('areas.brand.name', 'OpForce') }}</span>
			</div>
			<div class="login-hero-mid">
				<h2>Gestión y medición operacional, en un solo lugar.</h2>
				<p>Arma tus marbetes, marca cada producto y mira tu rendimiento en tiempo real.</p>
			</div>
			<div class="login-hero-foot">Acceso restringido a personal autorizado.</div>
		</div>
		<div class="login-panel">
			<div class="login-panel-inner">
				<div class="login-panel-head">
					<h1>Bienvenido de nuevo</h1>
					<p>Ingresa con tu número de cédula.</p>
				</div>
				@if ($errors->any())
					<div style="margin-bottom:16px;padding:10px 14px;border-radius:10px;border:1px solid var(--s-not);background:color-mix(in srgb,var(--s-not) 10%,transparent);color:var(--s-not);font-size:13px">{{ $errors->first() }}</div>
				@endif
				<div class="login-tabs">
					<a href="{{ route('login') }}" style="text-decoration:none;display:grid;place-items:center">Administrador</a>
					<button type="button" class="active">Usuario</button>
				</div>
				<form method="POST" action="{{ route('indega.piso.entrar.enviar') }}" onsubmit="this.querySelector('button').disabled=true;this.querySelector('button').textContent='Ingresando...'">
					@csrf
					<div class="login-field">
						<label for="cedula">Número de cédula</label>
						<input id="cedula" name="cedula" type="text" inputmode="numeric" autocomplete="username" value="{{ old('cedula') }}" placeholder="Ej. 1020304050" required autofocus>
					</div>
					<button class="login-submit" type="submit">Entrar con cédula</button>
				</form>
			</div>
		</div>
	</div>
</div>
@endsection

@push('scripts')
<script>
	document.getElementById('marca').innerHTML = IDG.I.route.replace('width="18" height="18"', 'width="28" height="28"');
	document.getElementById('tema').innerHTML = document.getElementById('idg').classList.contains('dark') ? IDG.I.sun : IDG.I.moon;
</script>
@endpush
