@extends('nucleo.layouts.menu')
@section('title', '/ Departamentos ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Departamentos {{ $trash ? 'Eliminados' : '' }}</span>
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
				<th class="col-xs-3">Nombre</th>
				<th class="col-xs-3">País</th>
				<th class="col-xs-1 notFilter">Ciudades</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'action' => 'POST',
		'urlAjax' => route($route . '.getData', compact('trash')),
		'columns' => ['DEPA_CODIGO', 'DEPA_NOMBRE', 'PAISES.PAIS_NOMBRE', 'ciudades_count', 'DEPA_CREADOPOR'],
	])
@endsection
