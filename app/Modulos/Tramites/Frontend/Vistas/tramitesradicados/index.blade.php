@extends('nucleo.layouts.menu')
@section('title', '/ Trámites Radicados ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Trámites Radicados {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
				name="create">
				<i class="fas fa-plus" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')

	<table class="table-striped table" id="tabla" data-order="[[ 5, &quot;desc&quot; ]]">
		<thead>
			<tr>
				<th class="col-xs-1">Código</th>
				<th class="col-xs-4 all">Trámite</th>
				<th class="col-xs-2 notOrder notFilter all">Avance</th>
				<th class="col-xs-1">Empleado</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1" style="width: 55px;">Fecha Creado</th>
				<th class="col-xs-1 notOrder notFilter all" style="width: 55px;">ANS</th>
				<th class="col-xs-1 all notFilter" style="min-width: 20px;"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'TRAMITESRADICADOS.TRRA_ID',
			'TRAMITES.TRAM_NOMBRE',
			'progress_fase',
            'TERCEROS.TERC_IDENTIFICACION',
			'TRRA_CREADOPOR',
			'TRRA_FECHACREADO',
			'current_fase_date_ans',
		],
	])
@endsection
