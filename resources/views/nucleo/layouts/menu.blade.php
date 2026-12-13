@extends('nucleo.layouts.plane')

@section('body')
@if (config('areas.enabled'))
	{{-- Nueva interfaz por áreas (config/areas.php). APP_NEW_UI=false para volver a la anterior. --}}
	@include('nucleo.shell.app')
@else
	@include('nucleo.menu.menu-top')

	<div id="wrapper">

		@include('nucleo.menu.menu-left')

		<div id="page-wrapper">

			{{-- <x-logo posX="right" posY="bottom" /> --}}
			{{-- <x-logo posX="left" posY="top"  /> --}}

			@if (isset($page_heading) and $page_heading or !isset($page_heading))
				<div class="row page-head">
					<div class="col-xs-12">
						<h1 class="page-header">@yield('page_heading', 'Bienvenido!')</h1>
					</div>
				</div>
			@endif

			<div class="row page-section">
				@yield('section', '')
			</div>
		</div><!-- /#page-wrapper -->

	</div><!-- /.wrapper -->
@endif
@endsection

@push('head')
	<meta name="csrf-token" content="{{ csrf_token() }}">
	<style type="text/css">
		.logo_empl {
			filter: opacity(30%);
			left: 0px !important;
			/*filter: blur(5px);-webkit-filter: blur(5px);*/
		}
	</style>
@endpush

