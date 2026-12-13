{{-- INDEGA nativo · Historial (port de components/admin/mod-historial.tsx; datos del motor de análisis en PostgreSQL) --}}
@extends('indega::nativo.panel.base')

@section('idg')
	<div id="idg-vista"><div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div></div>
@endsection

@section('idg_js')
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-analisis-comun.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-historial.js')) !!}</script>
@endsection
