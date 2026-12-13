{{-- INDEGA nativo · auditoría, manifiesto, cargue y cross-dock (piezas 6, 7 y 8) del tablero «Indega completo» --}}
@extends('indega::nativo.panel.base')

@section('idg')
	<div id="idg-vista"><div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div></div>
@endsection

@section('idg_js')
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-operacion-comun.js')) !!}</script>
	<script>window.IDG_THREE = @json(asset('assets/scripts/three/three.min.js'));</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/camion-3d.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-despacho.js')) !!}</script>
@endsection
