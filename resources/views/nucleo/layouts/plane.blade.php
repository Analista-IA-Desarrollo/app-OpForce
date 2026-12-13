<!DOCTYPE html>
<!--[if IE 8]> <html lang="es" class="ie8 no-js"> <![endif]-->
<!--[if IE 9]> <html lang="es" class="ie9 no-js"> <![endif]-->
<!--[if !IE]><!-->
<html lang="es" class="no-js{{ config('areas.enabled') ? ' sui'.((($_COOKIE['darkMode'] ?? 0) === '1') ? ' sui-dark' : '') : '' }}">
	<!--<![endif]-->
	<head>
		<title>{{ config('areas.enabled') ? config('areas.brand.name', 'OpForce') : config('app.name', 'OpForce') }} @yield('title')</title>
		<meta http-equiv="X-UA-Compatible" content="IE=edge">
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">

		<meta content="{{ config('areas.brand.name', 'OpForce') }} · {{ config('areas.brand.tagline', 'La fuerza de la operación') }}" name="description" />
		<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
		<link rel="icon" type="image/svg+xml" href="{{ asset('assets/images/marca/opforce-icono-app-1024.svg') }}">
		<link rel="apple-touch-icon" href="{{ asset('assets/images/marca/icono-180.png') }}">
		<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
		<meta content="DihekeSoftware" name="author" />

		<link rel="stylesheet" href="{{ asset('assets/stylesheets/pace/small-counter.css') }}" media="all">
		{{-- <link rel="stylesheet" href="{{ asset('assets/stylesheets/pace/minimal.css') }}" media="all"> --}}
		<script src="{{ asset('assets/scripts/pace.min.js') }}"></script>

		<link rel="stylesheet" href="{{ asset('assets/stylesheets/bootstrap/bootstrap.min.css') }}" media="all">
		<link rel="stylesheet" href="{{ asset('assets/stylesheets/bootstrap/bootstrap-theme.min.css') }}" media="all">
		
		<link rel="stylesheet" href="{{ asset('assets/stylesheets/bootstrap/bootstrap-navbar-custom/color/' . config('app.color') . '.css?v=20250326') }}" id="cssColor">
		<link rel="stylesheet" href="{{ asset('assets/stylesheets/bootstrap/bootstrap-navbar-custom/color/dark.css?v=20240213') }}" id="darkColor" @if(config('areas.enabled')) media="not all" @endif @if(($_COOKIE['darkMode'] ?? 0) !== '1') disabled @endif>

		@if(config('app.small'))
			<link rel="stylesheet" href="{{ asset('assets/stylesheets/bootstrap/bootstrap-navbar-custom/small.css?v=20240213') }}" media="all">
		@endif

		@vite(['resources/css/app.css', 'resources/js/app.js'])

		<link rel="stylesheet" href="{{ asset('assets/stylesheets/dropdown-menu.css') }}" media="all">
		<link rel="stylesheet" href="{{ asset('assets/stylesheets/toastr.min.css') }}" media="all">

		{{-- Nueva interfaz: estilos leídos directo de resources/ (los cambios se ven al recargar) --}}
		@if(config('areas.enabled'))
			<link rel="preconnect" href="https://fonts.googleapis.com">
			<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
			<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
			<meta name="theme-color" content="#17243D">
			<script>if (window.name === 'eg-panel') document.documentElement.classList.add('eg-en-panel');</script>
			<style>{!! file_get_contents(resource_path('css/plataforma/ecogestion.css')) !!}</style>
			<style>{!! file_get_contents(resource_path('css/plataforma/proservis.css')) !!}</style>
			<script>window.EG_CHART_SRC = @json(asset('assets/scripts/chart.js/chart.umd.min.js'));</script>
		@endif

		{{-- Números y unidades de medida en toda la plataforma (config/medidas.php) --}}
		<style>{!! file_get_contents(resource_path('css/plataforma/numeros.css')) !!}</style>
		<script>window.EG_MEDIDAS = @json(\App\Nucleo\Medidas::paraNavegador());</script>

		@stack('head')
	</head>
	<body class="{{($_COOKIE['sidebarClosed'] ?? '1')==='1' ?: 'sidebar-closed'}}" style="padding: 0px !important; zoom: {{--isset($_COOKIE['sizeZoom']) ? (100+($_COOKIE['sizeZoom']*5)) : '100'--}}%">
		@includeWhen(Session::has('alerts') || Session::has('modals'), 'nucleo.ui/flash-alert')

		@yield('body')

		<footer class="footer navbar-custom navbar-fixed-bottom">
			{{-- <div id="btn-group-zoom" class="btn-group pull-left">
				<button id="btn-zoom-down" class="btn btn-xs btn-link btn-zoom" href="#">
					<i class="fas fa-magnifying-glass-minus"></i>
				</button>
				<small>{{isset($_COOKIE['sizeZoom']) ? (100+($_COOKIE['sizeZoom']*5)) : '100'}}%</small>
				<button id="btn-zoom-up" class="btn btn-xs btn-link btn-zoom" href="#">
					<i class="fas fa-magnifying-glass-plus"></i>
				</button>
			</div> --}}

			<div class="text-right" style="color: #121212;padding-right:20px;">
				<small>{{ config('areas.brand.name', 'OpForce') }}&copy; {{ config('app.version') }} powered by <a
						href="https://www.dihekesoftware.com" target="_blank"><i>DihekeSoft</i></a></small>
			</div>
		</footer>

		<script src="{{ asset('assets/scripts/jquery/jquery.min.js') }}"></script>
		<script src="{{ asset('assets/scripts/bootstrap/bootstrap.min.js') }}"></script>
		<script src="{{ asset('assets/scripts/toastr.min.js') }}"></script>
		<script src="{{ asset('assets/ecogestion/nucleo/utilidades.js?v=20261213') }}"></script>
		@if(config('areas.enabled'))
			<script>{!! file_get_contents(resource_path('js/plataforma/ecogestion.js')) !!}</script>
			<script>{!! file_get_contents(resource_path('js/plataforma/tablas.js')) !!}</script>
			<script>{!! file_get_contents(resource_path('js/plataforma/formularios.js')) !!}</script>
		@endif
		<script>{!! file_get_contents(resource_path('js/plataforma/numeros.js')) !!}</script>
		<script type="text/javascript">
			$(function() {
				@if ($errors->any())
					//Si el formulario presenta error, realizará focus al primer elemento con error.
					$('#{{ current($errors->keys()) }}').focus();
				@endif

				//Configuración Toast
				toastr.options.closeMethod = 'fadeOut';
				toastr.options.closeDuration = 10000;
				toastr.options.closeEasing = 'swing';
				toastr.options.progressBar = true;
				toastr.options.positionClass = 'toast-bottom-right';

				//Activa los tooltip de Boostrap
				window.activateTooltips = function() {
					tooltips = $('[data-tooltip="tooltip"]');
					if (tooltips.length > 0) {
						tooltips.tooltip();
					}
				}
				window.activateTooltips();
			});
		</script>

		@include('nucleo.ui.modals.modal-loading')

@stack('modals')

@if (request()->is('gestion-operativa/control-cargues*'))

    @include('cargues::offline.offline-sync')

    <script>
        if ('serviceWorker' in navigator) {

            window.addEventListener('load', function () {

                navigator.serviceWorker.register(
                    '{{ url('/sanimax-sw') }}',
                    {
                        scope: '{{ url('/gestion-operativa/control-cargues/') }}/'
                    }
                )
                .then(function () {})
                .catch(function (error) {

                    console.error(
                        'SANIMAX OFFLINE: Error:',
                        error
                    );

                });

            });

        }
    </script>

@endif

@stack('scripts')
	</body>
</html>
