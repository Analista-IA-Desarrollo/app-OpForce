{{-- INDEGA nativo · Operación en vivo (port de frontend/components/admin/mod-envivo.tsx: ciudad 3D, plano, lista, despacho en lista o 3D —camiones y muelle T2—, camión por dentro y ritmo por hora) --}}
@extends('indega::nativo.panel.base')

@section('idg')
	<div id="idg-vista"><div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div></div>
@endsection

@section('idg_js')
	<script>window.IDG_ENVIVO = { three: @json(asset('assets/scripts/three/three.min.js')), usuarios: @json(url('clientes/indega/m/usuarios')) };</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-envivo-modelo.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-envivo-3d.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/despacho-3d.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/camion-3d.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-envivo.js')) !!}</script>
@endsection
