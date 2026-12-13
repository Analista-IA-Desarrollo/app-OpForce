{{-- INDEGA nativo · app del supervisor (port de app/(dashboard)/supervisor/page.tsx) --}}
@extends('indega::nativo.piso.base')
@section('titulo', 'Supervisor')

@section('cuerpo')
	<div id="app"><div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando...</span></div></div>
	<form id="salir" method="POST" action="{{ route('indega.piso.salir') }}" style="display:none">@csrf</form>
@endsection

@push('scripts')
	@vite(['resources/js/nucleo/echo.js'])
	<script>
		window.IDG_CFG = {
			estado: @json($estadoInicial),
			rutas: { base: @json(url('indega/piso/supervisor')), operacion: @json(url('indega/piso/operacion')) },
		};
	</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/campo.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/piso-operacion.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/piso-supervisor.js')) !!}</script>
@endpush
