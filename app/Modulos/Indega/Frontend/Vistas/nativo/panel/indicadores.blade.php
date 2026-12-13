{{-- INDEGA nativo · Indicadores (port de frontend/components/admin/mod-indicadores.tsx; datos de PostgreSQL vía n/analisis) --}}
@extends('indega::nativo.panel.base')

@push('head')
	<style>
		html .trazo .an-ind-top{grid-template-columns:minmax(240px,320px) 1fr}
		@media (max-width:760px){html .trazo .an-ind-top{grid-template-columns:1fr}}
	</style>
@endpush

@section('idg')
	<div id="idg-vista"><div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div></div>
@endsection

@section('idg_js')
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-analisis-comun.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-indicadores.js')) !!}</script>
@endsection
