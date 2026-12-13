{{-- INDEGA nativo · página de la app de piso (celular): sin el menú de OpForce, con el diseño de Indega --}}
<!DOCTYPE html>
<html lang="es">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<meta name="theme-color" content="#0B0E14">
	<link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
	<title>@yield('titulo', 'INDEGA') · {{ config('areas.brand.name', 'OpForce') }}</title>
	<style>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Estilos/indega.css')) !!}</style>
	<style>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Estilos/indega-extra.css')) !!}</style>
	@stack('head')
</head>
<body class="idg-piso">
	<div class="trazo" id="idg">
		@yield('cuerpo')
	</div>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/iconos.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/core.js')) !!}</script>
	<script>window.IDG_TEMA = IDG.tema(document.getElementById('idg'), true);</script>
	@stack('scripts')
</body>
</html>
