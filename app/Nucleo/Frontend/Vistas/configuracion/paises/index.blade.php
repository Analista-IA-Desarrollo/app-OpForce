@extends('nucleo.layouts.menu')
@section('title', '/ Países ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Países {{ $trash ? 'Eliminados' : '' }}</span>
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
				<th class="col-xs-5 all">Nombre</th>
				<th class="col-xs-1">ISO2</th>
				<th class="col-xs-1">ISO3</th>
				<th class="col-xs-1 notFilter">Departamentos</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'PAIS_CODIGO',
			'PAIS_NOMBRE',
			'PAIS_ISO2',
			'PAIS_ISO3',
			'departamentos_count',
			'PAIS_CREADOPOR',
			'PAIS_FECHACREADO',
			'PAIS_FECHAMODIFICADO',
			'PAIS_FECHAELIMINADO',
		],
	])
@endsection
