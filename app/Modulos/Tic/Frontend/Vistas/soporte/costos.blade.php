{{-- Plataforma TI · Costos por caso (§3.4; antes el iframe «Dashboard — Área de Tecnología»). Filtros y gráficos en el navegador. --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Costos por caso')

@section('page_heading')
	<div class="row">
		<span id="titulo">Costos por caso <span class="cp-h-sub">Área de Tecnología</span></span>
		<span id="btns-top" class="pull-right"><a class="btn btn-default" href="{{ route('tic.pti.casos.index') }}"><i class="fas fa-list"></i> Casos</a></span>
	</div>
@endsection

@section('section')
	<div class="col-xs-12 pti-wrap" data-pti-costos data-caso="{{ route('tic.pti.casos.show', 0) }}">
		@include('tic::soporte._base')
		<script type="application/json" id="pti-costos-datos">@json($filas)</script>
		<form class="eg-card pti-filtros" onsubmit="return false" aria-label="Filtros">
			<label>Año<select data-f="3"><option value="">Todos</option></select></label>
			<label>Mes<select data-f="4"><option value="">Todos</option>@foreach (['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'] as $i => $m)<option value="{{ $i + 1 }}">{{ $m }}</option>@endforeach</select></label>
			<label>Negocio<select data-f="9"><option value="">Todos</option></select></label>
			<label>Técnico<select data-f="6"><option value="">Todos</option></select></label>
			<label>Cliente<select data-f="5"><option value="">Todos</option></select></label>
			<label>Compañía<select data-f="14"><option value="">Todas</option></select></label>
		</form>

		<div class="pti-kpis">
			<div class="pti-kpi"><span>Solicitudes</span><b data-k="n">—</b></div>
			<div class="pti-kpi"><span>Horas laborales</span><b data-k="h">—</b></div>
			<div class="pti-kpi"><span>Costo total</span><b data-k="c">—</b></div>
			<div class="pti-kpi"><span>Costo promedio</span><b data-k="cp">—</b></div>
			<div class="pti-kpi"><span>Horas promedio por ticket</span><b data-k="hp">—</b></div>
		</div>

		@if (empty($filas))
			<div class="eg-empty"><i class="fas fa-coins"></i><p>Todavía no hay casos ni mantenimientos con horas registradas.</p></div>
		@endif

		<div class="pti-graficos">
			@foreach (['sem' => 'Tendencia semanal (costo)', 'cli' => 'Costo por cliente (top 10)', 'tec' => 'Horas por técnico', 'tip' => 'Solicitudes por tipo', 'sol' => 'Solicitudes por solicitante (top 10)', 'tvp' => 'Técnico vs. promedio (horas)', 'est' => 'Por estado', 'mes' => 'Evolución mensual (costo)'] as $k => $t)
				<section class="eg-card"><h3 class="tic-side-h">{{ $t }}</h3><div class="pti-grafico"><canvas data-g="{{ $k }}" aria-label="{{ $t }}" role="img"></canvas></div></section>
			@endforeach
		</div>

		<section class="eg-card">
			<h3 class="tic-side-h"><i class="fas fa-table"></i> Detalle de casos</h3>
			<div class="table-responsive">
				<table class="table pti-tabla">
					<thead><tr><th>ID</th><th>Fecha</th><th>Cliente</th><th>Técnico</th><th>Tipo</th><th>Estado</th><th>Descripción</th><th style="text-align:right">Horas</th><th style="text-align:right">Costo</th></tr></thead>
					<tbody data-tabla></tbody>
				</table>
			</div>
			<p class="pti-nota" data-mas></p>
		</section>
	</div>
@endsection

@push('scripts')
<script>{!! file_get_contents(app_path('Modulos/Tic/Frontend/Scripts/soporte-costos.js')) !!}</script>
@endpush
