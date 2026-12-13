{{-- INDEGA nativo · «Indega hacia un WMS»: los flujos y mapas del tablero de diseño y el estado de lo construido --}}
@extends('indega::nativo.panel.base')

@push('head')
	<style>
		.wms-cab { display: flex; justify-content: space-between; align-items: flex-end; margin: 0 0 14px; }
		.wms-cuerpo { display: grid; grid-template-columns: 250px minmax(0, 1fr); gap: 14px; align-items: start; margin-top: 14px; }
		@media (max-width: 900px) { .wms-cuerpo { grid-template-columns: 1fr; } }
		.wms-indice { display: flex; flex-direction: column; gap: 4px; position: sticky; top: 70px; }
		.wms-cap { text-align: left; border: 1px solid var(--line, #e5e5e2); background: var(--card, #fff); border-radius: 8px; padding: 8px 10px; font-size: 13px; line-height: 1.3; cursor: pointer; color: inherit; }
		.wms-cap.on { border-color: #7D6B9E; box-shadow: inset 3px 0 0 #7D6B9E; font-weight: 700; }
		.wms-nuevo { display: inline-block; font-size: 10px; font-weight: 700; color: #2F8A4A; background: #D3EFD9; border-radius: 10px; padding: 1px 7px; vertical-align: middle; }
		.wms-marco { overflow: auto; padding: 10px 12px 14px; }
		.wms-tam { position: relative; overflow: hidden; }
		.wms-lienzo { position: absolute; left: 0; top: 0; transform-origin: 0 0; color: #1F1F1C; font-family: inherit; }
		.wms-sec { position: absolute; background: #F6F6F3; border: 1px solid #DADAD4; border-radius: 12px; }
		.wms-sec > span { position: absolute; left: 2px; top: -26px; font-size: 15px; font-weight: 700; white-space: nowrap; }
		.wms-bloque { position: absolute; display: flex; align-items: center; justify-content: center; padding: 6px 10px; border: 1px solid rgba(0, 0, 0, .14); line-height: 1.3; overflow: hidden; box-sizing: border-box; }
		.wms-bloque > div { width: 100%; }
		.wms-texto { position: absolute; line-height: 1.35; }
		.wms-tabla { position: absolute; border-collapse: collapse; background: #fff; font-size: 13px; }
		.wms-tabla th, .wms-tabla td { border-bottom: 1px solid #E5E5E0; padding: 7px 10px; text-align: left; vertical-align: top; line-height: 1.3; }
		.wms-tabla th { font-weight: 700; background: #F3F3EF; }
		.wms-flechas { position: absolute; left: 0; top: 0; pointer-events: none; overflow: visible; }
		.wms-etq { font-size: 12px; fill: #55554F; paint-order: stroke; stroke: #fff; stroke-width: 4px; }
	</style>
@endpush

@section('idg')
	<div id="idg-vista"><div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div></div>
@endsection

@section('idg_js')
	<script>window.IDG_TABLERO = @json(json_decode(file_get_contents(app_path('Modulos/Indega/Frontend/Datos/tablero-wms.json')), true));</script>
	<script>{!! file_get_contents(app_path('Modulos/Indega/Frontend/Scripts/panel-wms.js')) !!}</script>
@endsection
