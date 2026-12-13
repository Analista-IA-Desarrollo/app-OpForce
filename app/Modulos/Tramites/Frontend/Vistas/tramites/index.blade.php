@extends('nucleo.layouts.menu')
@section('title', '/ Trámites ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Trámites {{ $trash ? 'Eliminados' : '' }}</span>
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
				<th class="col-xs-2">Nombre</th>
				<th class="col-xs-3">Descripción</th>
				<th class="col-xs-1">Área Asociada</th>
				<th class="col-xs-1">Fases</th>
				<th class="col-xs-2">Roles</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'TRAM_ID',
			'TRAM_NOMBRE',
			'TRAM_DESCRIPCION',
			'TRAM_AREA',
			'tramitesfases_count',
			'roles',
			'TRAM_CREADOPOR',
		],
	])
@endsection
