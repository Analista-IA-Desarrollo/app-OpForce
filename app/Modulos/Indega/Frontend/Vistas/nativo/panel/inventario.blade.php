{{-- INDEGA nativo · Inventario WMS fase 1 (port de admin/mod-inventario.tsx): existencias, kardex, movimientos, ubicaciones, productos y carga inicial --}}
@extends('indega::nativo.panel.base')

@section('idg')
	<div id="idg-vista"><div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div></div>
@endsection

@section('idg_js')
	<script src="{{ asset('assets/scripts/qrcode/qrcode.min.js') }}"></script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-operacion-comun.js')) !!}</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-inventario.js')) !!}</script>
@endsection
