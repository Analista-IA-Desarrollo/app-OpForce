@extends('nucleo.layouts.menu')
@section('title', '/ Reportes')

@section('page_heading')
	<div class="row">
		<span id="titulo">Reportes</span>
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
				<th class="col-xs-1 all">Nombre</th>
				<th class="col-xs-4 all">Título</th>
				<th class="col-xs-1">Tag</th>
				<th class="col-xs-1">Controller</th>
				<th class="col-xs-1">¿Filtro?</th>
				<th class="col-xs-1 all">¿Habilitado?</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1">Fecha</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'action' => 'POST',
		'urlAjax' => route($route . '.getData', compact('trash')),
		'columns' => [
			'REPO_NAME',
			'REPO_TITLE',
			'REPO_TAG',
			'REPO_CONTROLLER',
			'REPO_FILTERREQUIRED',
			'REPO_ENABLE',
			'REPO_CREADOPOR',
			'REPO_FECHACREADO',
		],
	])
@endsection
