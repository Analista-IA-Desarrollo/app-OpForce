@extends('nucleo.layouts.menu')
@section('title', '/ Dash Tiempos')

@include('nucleo.ui.lib.chartjs')

@push('head')
	<link rel="stylesheet" href="{{ asset('assets/ecogestion/modulos/operaciones/control-tiempos.css?v=20250519') }}" media="all">
	{{-- Estilos del monitor: leídos de resources/ (montado en el contenedor), se ven al recargar --}}
	<style>{!! file_get_contents(app_path('Modulos/Tableros/Frontend/Estilos/monitor-tiempos.css')) !!}</style>
@endpush

@push('scripts')
	@vite(['resources/js/nucleo/echo.js','resources/js/libs/patternomaly.js'])
	<script src="{{ asset('assets/scripts/momentjs/moment-with-locales.min.js') }}"></script>
	<script src="{{ asset('assets/scripts/chart.js/dashboard.js?v=20250405') }}"></script>
	<script>{!! file_get_contents(app_path('Modulos/Tableros/Frontend/Scripts/tableros-tiempos.js')) !!}</script>
	<script type="text/javascript">
		{{--Datos para dashboard.js--}}
		window.panels = {{ Js::from($panels) }};
		window.urlGetDataPills = '{{ route('dashboard.tiemposservicios.getDataPills') }}';
		{{--Datos para control-tiempos-dash.js--}}
		timeLimit = {{ $tiempoLimite }};
		urlReadData = '{{ route('gestion-operativa.tiemposservicios.readData', $filter='active') }}';
		urlMediaTiempoTurno = '{{ route('dashboard.tiemposservicios.media', ['date' => 'week']) }}';
	</script>
@endpush

@section('page_heading')
	<div class="row">
		<span id="titulo">
			Tiempos de Servicio
		</span>
		<span id="filters">
		</span>
	</div>
@endsection

@section('section')

	<div id="tab-dashboard" class="tab-content col-xs-12 col-lg-5 ">

		@foreach($tabs as $id => $tab)
		<div class="tab-pane fade" id="dash{{$id}}">
			<div class="row container-dragable resizable-columns row-panel-pill">
			</div>
		</div>
		@endforeach

		<div class="container-table-stats" >
			<table class="table table-condensed" id="table-stats">
				<thead>
					<tr>
						<th>Turno</th>
						<th>count</th>
						<th>min</th>
						<th>prom</th>
						<th>med</th>
						<th>max</th>
					</tr>
				</thead>
				<tbody>
					@foreach($stats as $s)
					<tr id="stat_{{$s->turno}}">
						<td><strong>{{$s->turno}}</strong></td>
						<td>
							<div class="flip">
								<span class="flip-inner">{{$s->count}}</span>
							</div>
						</td>
						<td>
							<div class="flip">
								<span class="flip-inner">{{$s->min}}</span>
							</div>
						</td>
						<td>
							<div class="flip">
								<span class="flip-inner {{$s->avg >= $tiempoLimite ? 'danger' : 'success' }}">{{$s->avg}}</span>
							</div>
						</td>
						<td>
							<div class="flip">
								<span class="flip-inner {{$s->mediana >= $tiempoLimite ? 'danger' : 'success' }}">{{$s->mediana}}</span>
							</div>
						</td>
						<td>
							<div class="flip">
								<span class="flip-inner {{$s->max >= $tiempoLimite ? 'danger' : 'success' }}">{{$s->max}}</span>
							</div>
						</td>
					</tr>
					@endforeach
				</tbody>
				<tfoot>
					<tr>
						<th>Total</th>
						<th id='statsTtlCount'>{{$stats->sum('count')}}</th>
						<th id='statsTtlMin'>{{$stats->min('min')}}</th>
						<th id='statsTtlAvg'>{{round($stats->avg('avg'),2)}}</th>
						<th id='statsTtlMediana'>{{--$stats->avg('mediana')--}} -- </th>
						<th id='statsTtlMax'>{{$stats->max('max')}}</th>
					</tr>
				</tfoot>
			</table>
		</div>
	</div>

	<div class="container-table col-xs-12 col-lg-7">
		{{-- Barra del tablero: estado en vivo, mostrar terminados y pantalla completa --}}
		<div class="tt-barra">
			<div class="tt-barra__tit"><span class="tt-vivo" aria-hidden="true"></span> Servicios en curso</div>
			<div class="tt-barra__acc">
				<label class="tt-switch" title="Incluir en la tabla los servicios ya terminados">
					<input type="checkbox" id="showAll" name="showAll" checked disabled>
					<span class="tt-switch__pista" aria-hidden="true"></span>
					<span class="tt-switch__txt">Mostrar terminados</span>
				</label>
				<button type="button" class="tt-iconbtn" onclick="toggleFullscreen(this, '#page-wrapper')" title="Pantalla completa" aria-label="Pantalla completa">
					<i class="fas fa-expand fa-fw" aria-hidden="true"></i>
				</button>
			</div>
		</div>
		<table class="table table-condensed" id="table-tiemposservicios">
			<thead>
				<tr>
					<th class="hidden">ID</th>
					<th class="col-xs-2">Nombre</th>
					<th class="hidden-xs col-xs-1">Andén</th>
					<th class="hidden-xs col-xs-1">Vehículo</th>
					<th class="col-xs-1">Turno</th>
					<th class="col-xs-2">Proceso</th>
					<th class="hidden-xs col-md-2">Origen</th>
					<th class="hidden-xs col-md-2">Destino</th>
					<th class="col-xs-2">Inicio</th>
					<th class="col-xs-3">Progreso</th>
					<th class="col-xs-1">Calif.</th>
				</tr>
			</thead>
			<tbody>
				<tr id="row-template" class="hidden blink">
					<td class="hidden"><div class="id"></div></td>
					<td><div class="tercero"></div></td>
					<td class="hidden-xs">
						<h2>
							<span class="anden label label-primary"></span>
						</h2>
					</td>
					<td class="hidden-xs"><div class="vehiculo"></div></td>
					<td>
						<h2>
							<span class="turno label label-default"></span>
						</h2>
					<td><div class="proceso"></div></td>
					<td class="hidden-xs"><div class="origen"></div></td>
					<td class="hidden-xs"><div class="destino"></div></td>
					<td>
						<div class="inicio">
							<div class="tt-inicio"></div>
							<div class="work-date"></div>
							<div class="start-time"></div>
						</div>
					</td>
					<td>
						<div class="progreso">
							<div class="tt-prog__top">
								<span class="time-difference">--</span>
								<span class="tt-pct"></span>
							</div>
							<div class="progress">
								<div class="progress-bar progress-bar-success" role="progressbar"></div>
							</div>
						</div>
					</td>
					<td><div class="calif-icon"></div></td>
				</tr>
			</tbody>
		</table>
	</div>


	@include('nucleo.ui.panels.panel-chart', ['draggable'=>false, 'resizable'=>false])
	@include('nucleo.ui.panels.panel-pill-sm', ['col'=>4])
@endsection
