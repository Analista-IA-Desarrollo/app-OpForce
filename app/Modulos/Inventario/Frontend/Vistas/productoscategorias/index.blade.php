@extends('nucleo.layouts.menu')
@section('title', '/ Categorías Productos')

@section('page_heading')
	<div class="row">
		<span id="titulo">Categorías de Productos {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<!-- botón de importar registros por excel -->
			@include('nucleo.ui.modals.modal-import', ['model' => 'ProductoCategoria'])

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
				<th class="col-xs-2">Descripción</th>
				<th class="col-xs-1">Color</th>
				<th class="col-xs-1">¿Maneja Stock?</th>
				<th class="col-xs-1">¿Permite Salidas a Supervisores?</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1">Modificado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
            'PRCA_DESCRIPCION',
            'PRCA_COLOR',
            'PRCA_SINSTOCK',
            'PRCA_PERMITESALIDAS',
            'PRCA_CREADOPOR',
            'PRCA_MODIFICADOPOR',
		],
	])
@endsection
