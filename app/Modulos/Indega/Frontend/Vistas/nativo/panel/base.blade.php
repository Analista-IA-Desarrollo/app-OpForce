{{-- INDEGA nativo · base de los módulos del panel (dentro de OpForce, con el diseño de la app original) --}}
@extends('nucleo.layouts.menu')
@section('title', '/ INDEGA · '.$titulo)

@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $titulo }}</span>
		@if ($bodegas->count() > 1)
			<span id="btns-top" class="pull-right">
				<select class="form-control input-sm" onchange="location.search='?bodega='+this.value" title="Bodega">
					@foreach ($bodegas as $b)
						<option value="{{ $b->BODE_ID }}" @selected($b->BODE_ID === $bodega->BODE_ID)>{{ $b->BODE_NOMBRE }}</option>
					@endforeach
				</select>
			</span>
		@endif
	</div>
@endsection

@push('head')
	<style>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Estilos/indega.css')) !!}</style>
	<style>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Estilos/indega-extra.css')) !!}</style>
@endpush

@section('section')
	<div class="col-xs-12">
		<div class="trazo light idg-panel" id="idg" data-modulo="{{ $modulo }}">
			@yield('idg')
		</div>
	</div>
@endsection

@push('scripts')
	@vite(['resources/js/nucleo/echo.js'])
	<script>
		window.IDG_CFG = {
			bodega: @json($bodega->BODE_ID),
			puedeOperar: @json($puedeOperar),
			puedeAsignar: @json($puedeAsignar ?? false),
			estado: @json($estadoInicial),
			rutas: {
				estado: @json(route('indega.n.estado')),
				base: @json(url('clientes/indega/n')),
				modulo: @json(url('clientes/indega/m')),
				pdfjs: @json(asset('assets/scripts/pdfjs')),
				tesseract: @json(asset('assets/scripts/tesseract')),
			},
		};
	</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/iconos.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/core.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel.js')) !!}</script>
	@yield('idg_js')
@endpush
