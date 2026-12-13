@extends('nucleo.layouts.menu')
@section('title', '/ Órdenes de Compras ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Órdenes de Compra Directas {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
				name="create">
				<i class="fas fa-plus" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')
	<table class="table-striped table" id="tabla" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead>
			<tr>
				<th class="col-xs-1">Código</th>
				<th class="col-xs-1">Fecha Autorización</th>
				<th class="col-xs-1">Valor</th>
				<th class="col-xs-1">Proveedor</th>
				<th class="col-xs-3">Observaciones</th>
				<th class="col-xs-1">Creado por</th>
				<th class="col-xs-1">Fecha</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'ORCO_ID',
	        'ORCO_FECHAAUTORIZADO',
	        'ORCO_VALOR',
	        'PROV_NOMBRECOMERCIAL',
	        'ORCO_OBSERVACIONES',
	        'ORCO_CREADOPOR',
	        'ORCO_FECHACREADO'
		],
	])
@endsection
