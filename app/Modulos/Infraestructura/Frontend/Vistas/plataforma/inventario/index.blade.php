{{-- Plataforma TI · Inventario de equipos (§3.7): familias, alertas, salud, capacidad y por compañía --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Inventario de equipos')

@section('page_heading')
	<div class="row"><span id="titulo">Inventario de equipos</span></div>
@endsection

@php($R = \App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ReglasInventario::class)
@section('section')
	@include('infraestructura::plataforma._estilos')
	<div class="col-xs-12 pti" id="ptiInv">
		<div class="pti-head">
			<div class="pti-chips" data-empresas></div>
			<div class="pti-head__acts">
				<a class="eg-btn eg-btn--line" href="{{ route('infra.pti.mantenimientos.index') }}"><i class="fas fa-screwdriver-wrench"></i> Mantenimientos</a>
				<a class="eg-btn eg-btn--line" href="{{ route('infra.pti.inventario.exportar') }}" title="CSV con las columnas del formato FOR-TI-004"><i class="fas fa-file-csv"></i> FOR-TI-004 (CSV)</a>
				<a class="eg-btn eg-btn--line" href="{{ route('infra.pti.inventario.exportar', ['formato' => 'xlsx']) }}"><i class="fas fa-file-excel"></i> Excel</a>
				@if ($perm['gestionar'])
					@include('nucleo::carga-masiva.boton', ['tipo' => 'tic-equipos'])
					<button type="button" class="eg-btn eg-btn--line" data-etiquetas title="Hoja de etiquetas con código QR para pegar en los equipos"><i class="fas fa-qrcode"></i> Etiquetas QR</button>
					<a class="eg-btn eg-btn--area" href="{{ route('infra.pti.inventario.create') }}"><i class="fas fa-plus"></i> Nuevo equipo</a>
				@endif
			</div>
		</div>
		<div class="pti-fams" data-familias></div>
		<div class="pti-kpis" data-kpis></div>
		<div class="pti-tabs" data-tabs></div>
		<div data-cuerpo></div>
		@if (! count($filas))
			<div class="eg-empty"><i class="fas fa-laptop"></i><p>Aún no hay equipos en el inventario. Súbalos todos de una vez con «Carga masiva» (Excel) o uno por uno con «Nuevo equipo».</p></div>
		@endif
	</div>
	<script type="application/json" id="ptiInvDatos">{!! json_encode([
		'filas' => $filas, 'resumen' => $resumen, 'nombreAlerta' => $R::NOMBRE_ALERTA, 'familias' => $R::FAMILIAS, 'estados' => $R::ESTADOS, 'tab' => $tab,
		'vidaUtil' => (int) ($cfg['inv_vida_util_anios'] ?? 5) ?: 5, 'ramMin' => (float) ($cfg['inv_ram_min_gb'] ?? 8) ?: 8, 'mantMeses' => (int) ($cfg['inv_mant_meses'] ?? 12) ?: 12,
		'costoReposicion' => (float) ($cfg['inv_costo_reposicion'] ?? 0), 'verCostos' => $perm['costos'], 'gestiona' => $perm['gestionar'], 'hoy' => $hoy,
		'url' => ['ficha' => url('tecnologia/inventario'), 'etiquetas' => route('infra.pti.inventario.etiquetas'), 'exportar' => route('infra.pti.inventario.exportar')],
	], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection

@push('scripts')
<script>{!! file_get_contents(app_path('Modulos/Infraestructura/Frontend/Scripts/plataforma-comun.js')) !!}</script>
<script>{!! file_get_contents(app_path('Modulos/Infraestructura/Frontend/Scripts/plataforma-inventario.js')) !!}</script>
@endpush
