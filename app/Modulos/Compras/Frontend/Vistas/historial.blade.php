{{-- Compras · Historial de solicitudes cerradas --}}
@extends('nucleo.layouts.menu')
@section('title', '/ Historial de compras')

@section('page_heading')
	<div class="row">
		<span id="titulo">Historial</span>
		<span id="btns-top" class="pull-right">
			@include('compras::partials.empresa')
			<a class="btn btn-default" href="{{ route('compras.historial.csv', ['mes' => $mes, 'q' => $q]) }}" title="Descargar CSV"><i class="fas fa-file-csv"></i> CSV</a>
		</span>
	</div>
@endsection

@section('section')
	@php($var = fn ($a, $b) => $b ? ($a - $b) / $b * 100 : null)
	@php($meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'])
	<div class="col-xs-12" style="--c: #5662b9;">
		<form class="cp-toolbar" method="GET">
			<div class="cp-month-nav">
				<a href="{{ request()->fullUrlWithQuery(['mes' => $ini->copy()->subMonth()->format('Y-m')]) }}" class="cp-iconbtn" title="Mes anterior"><i class="fas fa-chevron-left"></i></a>
				<strong>{{ Str::ucfirst($meses[$ini->month - 1]) }} {{ $ini->year }}</strong>
				<a href="{{ request()->fullUrlWithQuery(['mes' => $ini->copy()->addMonth()->format('Y-m')]) }}" class="cp-iconbtn" title="Mes siguiente"><i class="fas fa-chevron-right"></i></a>
				<input type="hidden" name="mes" value="{{ $mes }}">
			</div>
			<label class="cp-find"><i class="fas fa-magnifying-glass"></i><input type="search" name="q" value="{{ $q }}" placeholder="Número, solicitante o centro…"></label>
		</form>
		<div class="eg-kpis">
			@foreach ([
				['key' => 't', 'label' => 'Solicitudes cerradas', 'value' => $total, 'prev' => $prevTotal, 'format' => 'int', 'icon' => 'fas fa-box-archive'],
				['key' => 'v', 'label' => 'Valor', 'value' => $valor, 'prev' => $prevValor, 'format' => 'money', 'icon' => 'fas fa-sack-dollar'],
				['key' => 'c', 'label' => 'Completadas', 'value' => $tasa ?? 0, 'prev' => null, 'format' => 'pct', 'icon' => 'fas fa-circle-check'],
				['key' => 'd', 'label' => 'Días promedio', 'value' => $ciclo ?? 0, 'prev' => null, 'format' => 'dec', 'icon' => 'fas fa-rotate'],
			] as $k)
				@include('nucleo::navegacion.partials.kpi', ['k' => $k + ['delta' => $k['prev'] !== null ? $var($k['value'], $k['prev']) : null, 'good' => null, 'spark' => [], 'hint' => null, 'meta' => null, 'status' => null, 'unit' => null, 'display' => \App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio::format($k['value'], $k['format'])], 'i' => $loop->index])
			@endforeach
		</div>
		<div class="eg-grid eg-grid--main">
			@include('nucleo::navegacion.partials.chart', ['height' => 240, 'chart' => ['title' => 'Cerradas por mes', 'labels' => $tendencia->pluck('mes')->all(), 'series' => [['name' => 'Solicitudes', 'data' => $tendencia->pluck('n')->all(), 'type' => 'bar']]]])
			@include('nucleo::navegacion.partials.chart', ['height' => 240, 'chart' => ['title' => 'Por estado', 'type' => 'doughnut', 'labels' => $porEstado->keys()->map(fn ($k) => \App\Modulos\Compras\Backend\Servicios\ComprasServicio::ESTADOS[$k][0] ?? $k)->all(), 'data' => $porEstado->values()->all()]])
			@include('nucleo::navegacion.partials.chart', ['height' => 240, 'chart' => ['title' => 'Centros con más solicitudes', 'type' => 'bar', 'labels' => $topCentros->keys()->all(), 'data' => $topCentros->values()->all()]])
		</div>
		<div class="eg-card">
			<div class="table-responsive"><table class="table">
				<thead><tr><th>Solicitud</th><th>Solicitante</th><th>Centro</th><th>Estado</th><th>Valor</th><th>Archivada</th></tr></thead>
				<tbody>
					@forelse ($sols as $s)
						<tr><td><a href="{{ route('compras.solicitudes.show', $s->SOLI_ID) }}"><strong>{{ $s->codigo }}</strong></a></td><td>{{ Str::title(Str::lower((string) $s->SOLI_NOMBRE)) }}</td><td>{{ $s->SOLI_CENTROTRABAJO }}</td>
							<td>@include('compras::partials.estado', ['estado' => $s->SOLI_ESTADO])</td><td class="sui-num">${{ number_format($s->valor(), 0, ',', '.') }}</td><td>{{ $s->SOLI_FECHAARCHIVADO?->format('d/m/Y') }}</td></tr>
					@empty
						<tr><td colspan="6" class="cp-muted" style="text-align:center;padding:40px">No hay solicitudes cerradas en este mes.</td></tr>
					@endforelse
				</tbody>
			</table></div>
		</div>
	</div>
@endsection
