{{-- INDEGA nativo · Analítica (port de frontend/components/admin/mod-analiticas.tsx; datos de PostgreSQL vía n/analisis) --}}
@extends('indega::nativo.panel.base')

@section('idg')
	<div id="idg-vista"><div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div></div>
@endsection

@section('idg_js')
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-analisis-comun.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-analiticas.js')) !!}</script>
@endsection
