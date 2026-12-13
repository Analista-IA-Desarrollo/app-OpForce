{{-- INDEGA nativo · Tablero de decisiones (indicadores SCOR con metas de mercado, decisiones sugeridas, bitácora y Excel; datos de n/analisis/decisiones) --}}
@extends('indega::nativo.panel.base')

@push('head')
	<style>
		html .trazo .dc-top{display:grid;grid-template-columns:minmax(220px,280px) 1fr;gap:16px}
		@media (max-width:760px){html .trazo .dc-top{grid-template-columns:1fr}}
	</style>
@endpush

@section('idg')
	<div id="idg-vista"><div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div></div>
@endsection

@section('idg_js')
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-analisis-comun.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-decisiones.js')) !!}</script>
@endsection
