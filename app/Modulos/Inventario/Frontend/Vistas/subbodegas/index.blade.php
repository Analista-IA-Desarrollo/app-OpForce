@extends('nucleo.layouts.menu')
@section('title', '/ Subbodegas')

@section('page_heading')
	<div class="row">
		<span id="titulo">Subbodegas {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<!-- botón de importar registros por excel -->
			@include('nucleo.ui.modals.modal-import', ['model' => 'Subbodega'])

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
				<th class="col-xs-3">Nombre</th>
				<th class="col-xs-3">Bodega</th>
				<th class="col-xs-3">Observaciones</th>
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
            'SUBB_NOMBRE',
            'BODEGAS.BODE_NOMBRE',
            'SUBB_OBSERVACIONES',
            'SUBB_CREADOPOR',
            'SUBB_MODIFICADOPOR',
		],
	])
@endsection
