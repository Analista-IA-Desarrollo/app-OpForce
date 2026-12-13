@extends('nucleo.layouts.menu')
@section('title', '/ Usuarios Locales')

@section('page_heading')
	<div class="row">
		<span id="titulo">Usuarios Locales</span>
		<span id="btns-top" class="pull-right">
			<a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
				name="create">
				<i class="fas fa-user-plus" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')

	<table class="table-striped table" id="tabla">
		<thead>
			<tr class="active">
				<th class="col-xs-4 col-sm-4 col-md-4 col-lg-2 all">Nombre</th>
				<th class="col-xs-2 col-sm-1 col-md-1 col-lg-1 all">Usuario</th>
				<th class="col-xs-2 col-sm-1 col-md-1 col-lg-1">Cedula</th>
				<th class="col-xs-2 col-sm-1 col-md-1 col-lg-1">Email</th>
				<th class="col-xs-2 col-sm-1 col-md-1 col-lg-1">Roles</th>
				<th class="col-sm-1 col-md-1 col-lg-1">Creado</th>
				<th class="col-sm-1 col-md-1 col-lg-1">Fecha</th>
				<th class="col-sm-1 col-md-1 col-lg-1">Modificado</th>
				<th class="col-sm-1 col-md-1 col-lg-1">Fecha</th>
				<th class="col-xs-1 all"></th>
			</tr>
		</thead>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'urlAjax' => route($route . '.getData'),
		'columns' => [
			'name',
			'username',
			'cedula',
			'email',
			'roles_count',
			'USER_CREADOPOR',
			'USER_FECHACREADO',
			'USER_MODIFICADOPOR',
			'USER_FECHAMODIFICADO',
		],
	])
@endsection
