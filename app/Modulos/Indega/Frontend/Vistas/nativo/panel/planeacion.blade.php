{{-- INDEGA nativo · planeación de capacidad (pieza 1) del tablero «Indega completo» --}}
@extends('indega::nativo.panel.base')

@section('idg')
	<div id="idg-vista"><div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div></div>
@endsection

@section('idg_js')
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-operacion-comun.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-planeacion.js')) !!}</script>
@endsection
