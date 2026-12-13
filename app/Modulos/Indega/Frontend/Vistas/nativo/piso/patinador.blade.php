{{-- INDEGA nativo · app del patinador (port de app/(dashboard)/patinador/page.tsx) --}}
@extends('indega::nativo.piso.base')
@section('titulo', 'Patinador')

@section('cuerpo')
	<div id="app"><div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando...</span></div></div>
	<form id="salir" method="POST" action="{{ route('indega.piso.salir') }}" style="display:none">@csrf</form>
@endsection

@push('scripts')
	@vite(['resources/js/nucleo/echo.js'])
	<script>
		window.IDG_CFG = {
			estado: @json($estadoInicial),
			rutas: { base: @json(url('indega/piso/patinador')), operacion: @json(url('indega/piso/operacion')), three: @json(asset('assets/scripts/three/three.min.js')) },
		};
	</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/campo.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/camion-3d.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/piso-operacion.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/piso-patinador.js')) !!}</script>
@endpush
