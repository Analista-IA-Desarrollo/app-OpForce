@extends('nucleo.layouts.menu')
@section('title', '/ Reportes')

@include('nucleo.ui.lib.datatable')
@include('nucleo.ui.lib.datetimepicker')

@section('page_heading')

	<div class="row">
		<span id="titulo">Reportes</span>
		<span id="btns-top" class="pull-right">
			@can('report-index')
				<a class='btn btn-primary' role='button' href="{{ route('reportes.admin.index') }}" data-tooltip="tooltip"
					title="Configurar" name="config">
					<i class="fas fa-cog" aria-hidden="true"></i>
				</a>
			@endcan
		</span>
	</div>
@endsection

@section('section')

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => 10,
		'name' => 'REPO_ID',
		'label' => 'Seleccionar reporte',
		'data' => $arrReports,
	])

	<div class="col-xs-2 hide" style="margin-top: 25px;">
		<button type="button" id="btnViewForm" class="btn btn-link pull-right">
			<i class="fas fa-caret-down iconBtn"></i>
			<span class="textBtn">Filtros</span>
		</button>
	</div>

	{{ html()->form('POST', '#')->id('formRep')->class('form-horizontal hide')->open() }}
		<div class="col-xs-12">
			<div id="fieldsForm" class="hide">Filtros</div>
			@rinclude('forms/formRepBotones')
		</div>
	{{ html()->form()->close() }}

	<div class="col-xs-12">
		<div id="tabsReport" class="hide">
			<ul class="nav nav-tabs">
				<li class="active"><a href="#tabTable" data-toggle="tab">Reporte</a></li>
				<li><a href="#tabGraf" data-toggle="tab">Gráfico</a></li>
				<div class="ctrlChart hidden">
					<div class="col-xs-4 col-sm-5">
						{{ html()->select('columnChart', ['' => ''])
							->id('columnChart')
							->class('form-control selectpicker')
							->attribute('data-allow-clear', 'true')
							->attribute('data-placeholder', 'Seleccione una columna')
						}}
					</div>
					<div class="col-xs-3 col-sm-2">
						{{ html()->select('typeChart', ['bar' => 'Barras', 'pie' => 'Torta'], 'bar')
							->id('typeChart')
							->class('form-control')
						}}
					</div>
				</div>
			</ul>

			<div class="tab-content">
				<div class="tab-pane active" id="tabTable">
					<br>
					<table id="tbQuery" class="table-striped table">
						<thead>
							<tr>
								<th></th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td></td>
							</tr>
						</tbody>
					</table>
				</div>
				<div class="tab-pane" id="tabGraf">
					<canvas class="canvas-chart" id="chart"></canvas>
				</div>
			</div>
		</div>

		<code id="err" class="hide"></code>
	</div>

@endsection

@include('nucleo.ui.lib.chartjs')
@push('scripts')
	@vite(['resources/js/libs/patternomaly.js'])
	<script src="{{ asset('assets/scripts/chart.js/dashboard.js?v=20250405') }}"></script>
	<script src="{{ asset('assets/ecogestion/modulos/analitica/reportes.js?v=20230920') }}"></script>
	<script type="text/javascript">
		window.filterRequired = {{ Js::from(Arr::pluck($reports, 'REPO_FILTERREQUIRED', 'REPO_NAME'), JSON_NUMERIC_CHECK) }};
		window.title = "{{ config('app.name') }}";
	</script>
@endpush

@push('head')
	<style type="text/css">
		.row {
			margin: 0px 0px;
		}

		#tabGraf canvas {
			height: 350px !important
		}
	</style>
@endpush
