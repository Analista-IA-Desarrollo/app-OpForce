{{-- INDEGA nativo · tarifas de bodega (pieza 11): lo que se cobra va a la prefactura de OpForce (Facturación) --}}
@extends('indega::nativo.panel.base')

@section('idg')
	<div id="idg-vista"><div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div></div>
@endsection

@section('idg_js')
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-operacion-comun.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-tarifas.js')) !!}</script>
@endsection
