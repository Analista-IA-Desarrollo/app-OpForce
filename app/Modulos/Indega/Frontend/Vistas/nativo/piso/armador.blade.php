{{-- INDEGA nativo · app del armador (port de app/(dashboard)/armador/page.tsx) --}}
@extends('indega::nativo.piso.base')
@section('titulo', 'Armador')

@section('cuerpo')
	<div class="arm-shell" id="arm">
		<div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando...</span></div>
	</div>
	<form id="salir" method="POST" action="{{ route('indega.piso.salir') }}" style="display:none">@csrf</form>
@endsection

@push('scripts')
	@vite(['resources/js/nucleo/echo.js'])
	<script>
		window.IDG_CFG = {
			estado: @json($estadoInicial),
			rutas: { base: @json(url('indega/piso/armador')), ping: @json(route('indega.piso.ping')), three: @json(asset('assets/scripts/three/three.min.js')) },
		};
	</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/plan-capas.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/estiba-3d.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/piso-offline.js')) !!}</script>
	{{-- Voz y avisos del armador (docs/modulos/indega-dia-completo.md › «Voz y avisos del armador») --}}
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/voz-comandos.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/piso-voz.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/escaneo-picking.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/piso-armador.js')) !!}</script>
@endpush
