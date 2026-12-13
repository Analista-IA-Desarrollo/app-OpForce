@extends('nucleo.layouts.menu')
@section('title', '/ Ciudades ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Ciudades {{ $trash ? 'Eliminados' : '' }}</span>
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
				<th class="col-xs-4 all">Nombre</th>
				<th class="col-xs-1">Cod Dpto</th>
				<th class="col-xs-2">Departamento</th>
				<th class="col-xs-2">País</th>
				<th class="col-xs-1">Creado</th>
				<th class="all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'action' => 'POST',
		'urlAjax' => route($route . '.getData', compact('trash')),
		'columns' => [
			'CIUD_CODIGO',
			'CIUD_NOMBRE',
			'DEPARTAMENTOS.DEPA_CODIGO',
			'DEPARTAMENTOS.DEPA_NOMBRE',
			'PAISES.PAIS_NOMBRE',
			'CIUD_CREADOPOR',
		],
	])
@endsection
