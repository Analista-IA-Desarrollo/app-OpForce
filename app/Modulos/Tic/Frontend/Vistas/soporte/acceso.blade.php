{{-- Plataforma TI · Entrada con código al correo (D4, §3.14): para clientes y solicitantes sin contraseña de OpForce. Mismo diseño que el ingreso. --}}
@extends('nucleo.layouts.plane')
@section('title', '/ Mesa de ayuda de TI')

@php
	$enviado = session('pti_enviado');
	$marca = config('areas.brand.name', 'OpForce');
@endphp

@push('head')
	<style>{!! file_get_contents(resource_path('css/nucleo/acceso.css')) !!}</style>
@endpush

@section('body')
<main class="acc">
	<section class="acc-marca" aria-label="Mesa de ayuda de TI">
		<a href="{{ url('/') }}" class="acc-marca__logo">
			@include('nucleo.shell.logo', ['size' => 44, 'id' => 'acc'])
			<span>{{ $marca }}</span>
		</a>
		<div class="acc-marca__txt">
			<h1>Mesa de ayuda de TI</h1>
			<p>Pide soporte, sigue tus casos y confirma cuando quedan resueltos. Entras con un código de un solo uso que te llega al correo.</p>
		</div>
		<span class="acc-marca__pie">Proservis Temporales · Siamo Servicios · Affine</span>
	</section>

	<section class="acc-panel">
		<div class="acc-form">
			<div class="acc-form__cab">
				<h2>Entrar con código</h2>
				<p>{{ $enviado ? 'Escribe el código de 6 dígitos que te enviamos.' : 'Escribe tu correo y te enviamos un código.' }}</p>
			</div>

			@if (! $habilitado)
				<div class="acc-aviso acc-aviso--error" role="alert">El acceso por código no está habilitado. Pide a TI que lo active.</div>
			@else
				@if ($errors->any())
					<div class="acc-aviso acc-aviso--error" role="alert">{{ $errors->first() }}</div>
				@endif
				@if (is_string($enviado))
					<div class="acc-aviso" role="status">{{ $enviado }}</div>
				@endif

				@if ($enviado)
					<form method="POST" action="{{ route('tic.pti.acceso.verificar') }}" class="eg-sin-mejora">
						@csrf
						<input type="hidden" name="correo" value="{{ $correo }}">
						<div class="acc-campo">
							<label for="ptiCodigo">Código para {{ $correo }}</label>
							<input id="ptiCodigo" class="acc-input" type="text" name="codigo" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus placeholder="000000" style="letter-spacing:6px;font-size:20px">
						</div>
						<button type="submit" class="acc-entrar">Entrar</button>
					</form>
					<form method="GET" action="{{ route('tic.pti.acceso') }}"><button type="submit" class="acc-ayuda" style="background:none;border:0;padding:0;text-decoration:underline;cursor:pointer">Usar otro correo</button></form>
				@else
					<form method="POST" action="{{ route('tic.pti.acceso.pedir') }}" class="eg-sin-mejora">
						@csrf
						<div class="acc-campo">
							<label for="ptiCorreo">Correo</label>
							<input id="ptiCorreo" class="acc-input" type="email" name="correo" value="{{ $correo }}" autocomplete="email" maxlength="120" required autofocus placeholder="tu@empresa.com">
						</div>
						<button type="submit" class="acc-entrar">Enviarme el código</button>
					</form>
				@endif
			@endif

			<p class="acc-ayuda">¿Trabajas en la empresa y tienes usuario? <a href="{{ route('login') }}">Entra con tu contraseña</a>.</p>
		</div>
	</section>
</main>
@endsection
