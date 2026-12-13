@extends('nucleo.layouts.menu')
@section('title', '/ Ubicaciones de Activos ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Ubicaciones de Activos {{ $trash ? 'Eliminados' : '' }}</span>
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
				<th class="col-xs-1">Código</th>
				<th class="col-xs-3">Descripción</th>
				<th class="col-xs-1">Ciudad</th>
				<th class="col-xs-2">Creado por</th>
				<th class="col-xs-2">Fecha</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'ACLO_CODIGO',
			'ACLO_DESCRIPCION',
			'CIUDADES.CIUD_NOMBRE',
			'ACLO_CREADOPOR',
			'ACLO_FECHACREADO'
		],
	])
@endsection
