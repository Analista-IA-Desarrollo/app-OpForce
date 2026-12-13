@extends('nucleo.layouts.menu')

@section('page_heading', 'Mi asistente de correo')

@section('section')
@php
	$rutasCorreo = [
		'estado' => route('correo.api.estado'),
		'correos' => route('correo.api.correos'),
		'hilo' => url('mi-correo/api/hilo'),
		'adjunto' => url('mi-correo/api/adjunto'),
		'organizar' => route('correo.api.organizar'),
		'leido' => route('correo.api.leido'),
		'enviar' => route('correo.api.enviar'),
		'reenviar' => route('correo.api.reenviar'),
		'perfil' => route('correo.api.perfil'),
		'chat' => route('correo.api.chat'),
		'redactar' => route('correo.api.redactar'),
		'calendario' => route('correo.api.calendario'),
		'calendarioCrear' => route('correo.api.calendario.crear'),
		'conectar' => route('correo.conectar'),
		'desconectar' => route('correo.desconectar'),
	];
@endphp
<div class="col-xs-12 eg-full">
	@include('correo::_estilos')

	<div id="correo-app" class="ca" data-rutas='@json($rutasCorreo)' data-csrf="{{ csrf_token() }}">
		<div id="ca-cabecera"></div>
		<div id="ca-main"><div class="ca-cargando"><i class="fas fa-circle-notch fa-spin"></i> Preparando tu asistente…</div></div>
		<aside id="ca-chat" class="ca-chat" hidden></aside>
		<div id="ca-avisos" class="ca-avisos" aria-live="polite"></div>
		<noscript><div class="ca-nota ca-nota--alerta">Tu navegador tiene JavaScript desactivado: el asistente lo necesita.</div></noscript>
	</div>
</div>
<script type="module" src="{{ route('correo.js', 'app.js') }}?v={{ @filemtime(app_path('Modulos/Correo/Frontend/Scripts/app.js')) }}"></script>
@endsection
