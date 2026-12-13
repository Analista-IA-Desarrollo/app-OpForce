@extends('nucleo.layouts.menu')
@section('title', '/ Dash T2')

@include('nucleo.ui.lib.chartjs')

@push('head')
	<link rel="stylesheet" href="{{ asset('assets/ecogestion/modulos/operaciones/control-tiempos.css?v=20250519') }}" media="all">
	<link rel="stylesheet" href="{{ asset('assets/ecogestion/modulos/operaciones/control-transporte.css?v=20250519') }}" media="all">
	<style type="text/css">
		.summary { cursor: zoom-out; }
		.summary.collapsed { cursor: zoom-in; }
	</style>
@endpush

@push('scripts')
	@vite(['resources/js/nucleo/echo.js','resources/js/libs/patternomaly.js'])
	<script src="{{ asset('assets/scripts/momentjs/moment-with-locales.min.js') }}"></script>
	<script src="{{ asset('assets/scripts/chart.js/dashboard.js?v=20250405') }}"></script>
	<script src="{{ asset('assets/ecogestion/modulos/analitica/tableros-tiempos.js?v=20250519') }}"></script>
	<script type="text/javascript">
		{{--Datos para dashboard.js--}}
		window.panels = {{ Js::from($panels) }};
		window.urlGetDataPills = 'transporte-secundario/getDataPills';
		{{--Datos para control-tiempos-dash.js--}}
		timeLimit = {{ $tiempoLimite ?? 0 }};
		urlReadData = '{{ route('gestion-operativa.tiemposservicios.readData', $filter='active') }}';
		urlMediaTiempoTurno = '{{ route($route.'.media', ['date' => 'week']) }}';

		$('#table-avances').on('show.bs.collapse hidden.bs.collapse', '.detailed', function () {
			const $icon = $(`.summary[data-target="#${this.id}"]`).find('.toggle-icon');
			$icon.toggleClass('glyphicon-chevron-down')
				.toggleClass('glyphicon-chevron-right');
		});
	</script>
@endpush

@section('page_heading')
	<div class="row">
		<span id="titulo">
			Transporte Secundario
		</span>
		<span id="filters">
		</span>
		<span id="btns-top" class="pull-right">
			<button type="button" 
				class="btn btn-default"
				onclick="toggleFullscreen(this, '#page-wrapper')"
				data-tooltip="tooltip"
				data-title="fullscreen">
				<i class="fas fa-expand-arrows-alt fa-fw" aria-hidden="true"></i>
			</button>
		</span>
	</div>
@endsection

@section('section')
	<div id="tab-dashboard" class="tab-content col-xs-12 col-lg-5">
		<div class="tab-pane fade" id="dash1">
			<div class="row container-dragable resizable-columns row-panel-pill">
			</div>
		</div>

		<div class="container-table-stats" >
			<table class="table table-condensed" id="table-stats">
				<thead>
					<tr>
						<th>Andén</th>
						<th>count</th>
						<th>min</th>
						<th>prom</th>
						<th>med</th>
						<th>max</th>
					</tr>
				</thead>
				<tbody>
					@foreach($statsWeek as $s)
					<tr id="stat_{{$s->anden}}">
						<td><strong>{{$s->anden}}</strong></td>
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
						<th id='statsTtlCount'>{{$statsWeek->sum('count')}}</th>
						<th id='statsTtlMin'>{{$statsWeek->min('min')}}</th>
						<th id='statsTtlAvg'>{{round($statsWeek->avg('avg'),2)}}</th>
						<th id='statsTtlMediana'>{{--$statsWeek->avg('mediana')--}} -- </th>
						<th id='statsTtlMax'>{{$statsWeek->max('max')}}</th>
					</tr>
				</tfoot>
			</table>
		</div>
	</div>

	<div class="container-table col-xs-12 col-lg-7">
		<div class="container-table-stats">
			@if($avances['header']->isEmpty())
				@include('nucleo.ui.alert', [
					'class' => 'warning',
					'icon' => 'exclamation-triangle',
					'title' => '',
					'message' => 'No se encontraron rutas programadas.',
				])
			@else
			<table class="table table-condensed" id="table-avances">
				<thead>
					<tr>
						<th>Fecha</th>
						@foreach($avances['header']->first() as $anden => $ruta)
						<th>{{$anden}}</th>
						@endforeach
					</tr>
				</thead>
				<tbody>
				@foreach($avances['header'] as $fecha => $andenes)
					<tr id="summ_{{$fecha}}" class="summary" data-toggle="collapse" data-target="#det_{{$fecha}}">
						<td><span class="glyphicon glyphicon-chevron-right toggle-icon"></span> {{$fecha}}</td>
						@foreach($andenes as $anden => $ruta)
						<td class="bg-{{$ruta->bgclass}}">{{$ruta->terminadas}} / {{$ruta->total}} ({{format_number($ruta->porcentaje, 1)}}%)</td>
						@endforeach
					</tr>
					<tr id="det_{{$fecha}}" class="detailed collapse">
						<td colspan="{{count($andenes)+1}}">
							<div class="collapse-content">
								<div class="container-rutas text-center">
									@foreach($avances['body'][$fecha] as $anden => $rutas)
									<div class="div-column col-xs-1 text-center">
										<div class="title">{{ $anden }} </div>
										@foreach($rutas as $ruta)
											<div class="div-row bg-{{$ruta->class}}">
												{{ html()->button($ruta->TRSE_RUTA)
													->name('edit')
													->class('btn btn-link btn-edit')
												}}
											</div>
										@endforeach
									</div>
									@endforeach
								</div>
							</div>
						</td>
					</tr>
				@endforeach
				</tbody>
			</table>
			@endif
		</div>
	</div>

	@include('nucleo.ui.panels.panel-chart', ['draggable'=>false, 'resizable'=>false])
	@include('nucleo.ui.panels.panel-pill-sm', ['col'=>4])
@endsection
