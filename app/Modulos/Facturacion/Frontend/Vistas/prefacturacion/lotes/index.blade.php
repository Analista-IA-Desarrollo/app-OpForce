@extends('nucleo.layouts.menu')
@section('title', '/ Lotes Prefacturas ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Lotes de Prefacturas {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
				name="create">
				<i class="fas fa-plus" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')

	<table class="table-striped table" id="tabla">
		<thead>
			<tr>
				<th class="col-xs-1">ID</th>
				<th class="col-xs-2">Desde</th>
				<th class="col-xs-2">Hasta</th>
				<th class="col-xs-1 notFilter">Prefacturas</th>
				<th class="col-xs-1 text-left notFilter">Total</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
            'PFLO_ID',
            'PFLO_FECHADESDE',
            'PFLO_FECHAHASTA',
			'prefacturas_count', 
			'prefacturas_sum_valorventa', 
            'PFLO_CREADOPOR',
		],
	])
@endsection
