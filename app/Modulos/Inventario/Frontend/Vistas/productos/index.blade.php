@extends('nucleo.layouts.menu')
@section('title', '/ Items de Inventario')

@section('page_heading')
	<div class="row">
		<span id="titulo">Items de Inventario {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<!-- botón de importar registros por excel -->
			@include('nucleo.ui.modals.modal-import', ['model' => 'Producto'])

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
				<th class="col-xs-1">ID</th>
				<th class="col-xs-1">Código SAP</th>
				<th class="col-xs-3">Descripción</th>
				<th class="col-xs-1">Imagen</th>
				<th class="col-xs-1">Precio</th>
				<th class="col-xs-1">Estado</th>
				<th class="col-xs-1">Categoría</th>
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
			'PROD_ID',
			'PROD_CODIGOSAP',
            'PROD_DESCRIPCION',
            'PROD_IMAGEN',
            'PROD_PRECIO',
            'PROD_ESTADO',
            'PRCA_ID',
            'PROD_CREADOPOR',
            'PROD_MODIFICADOPOR',
		],
	])
@endsection
