@extends('nucleo.layouts.menu')
@section('title', '/ Trámites Campos ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Trámites Campos {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
				name="create">
				<i class="fas fa-plus" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')

	<table class="table-striped table" id="tabla"
		data-order="[[ 2, &quot;asc&quot; ],[ 4, &quot;asc&quot; ]]">
		<thead>
			<tr>
				<th class="col-xs-1">Código</th>
				<th class="col-xs-2">Trámite</th>
				<th class="col-xs-1">#</th>
				<th class="col-xs-2">Fase</th>
				<th class="col-xs-1">Órden</th>
				<th class="col-xs-2">Label</th>
				<th class="col-xs-1">Tipo</th>
				<th class="col-xs-1">¿Decisivo?</th>
				<th class="col-xs-1">Tamaño</th>
				<th class="col-xs-1">Longitud</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'TRCA_ID',
			't.TRAM_NOMBRE',
			'tf.TRFA_ORDEN',
			'tf.TRFA_NOMBRE',
			'TRCA_ORDER',
			'TRCA_LABEL',
			'TRCA_TYPE',
			'TRCA_ISDECISIVE',
			'TRCA_SIZE',
			'TRCA_LENGTH',
			'TRCA_CREADOPOR',
		],
	])
@endsection
