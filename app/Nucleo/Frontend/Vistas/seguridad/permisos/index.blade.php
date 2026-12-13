@extends('nucleo.layouts.menu')
@section('title', '/ Permisos')

@section('page_heading')
	<div class="row">
		<span id="titulo">Permisos</span>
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
				<th class="col-xs-2 all">Nombre</th>
				<th class="col-xs-4 all">Display</th>
				<th class="col-xs-1 notFilter">Roles</th>
				<th class="col-sm-1">Creado</th>
				<th class="col-sm-1">Modificado</th>
				<th class="col-sm-1 all notFilter"></th>
			</tr>
		</thead>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'action' => 'POST',
		'urlAjax' => route($route . '.getData'),
		'columns' => ['name', 'display_name', 'roles_count', 'PERM_FECHACREADO', 'PERM_FECHAMODIFICADO'],
	])
@endsection
