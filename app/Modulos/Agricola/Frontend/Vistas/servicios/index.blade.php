@extends('nucleo.layouts.menu')
@section('title', '/ Servicios ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Servicios {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo.ui.modals.modal-import', ['model' => 'Servicio'])

				<a class='btn btn-warning' role='button' href="{{ route($route . '.trash') }}" data-tooltip="tooltip" title="Papelera"
					name="trash">
					<i class="far fa-trash-can" aria-hidden="true"></i>
				</a>
				<a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
					name="create">
					<i class="fas fa-plus" aria-hidden="true"></i>
				</a>
			@else
				<a class="btn btn-warning" role="button"
					href="{{ url()->previous() == url()->current() ? './' : url()->previous() }}" data-tooltip="tooltip"
					title="Regresar">
					<i class="fas fa-arrow-left" aria-hidden="true"></i>
				</a>
			@endif
		</span>
	</div>
@endsection


@section('section')

	<table class="table-striped table" id="tabla">
		<thead>
			<tr>
				<th class="">Descripción</th>
				<th class="">Nombre Corto</th>
				<th class="">Unidad Negocio</th>
				<th class="">Color</th>
				<th class="">Observaciones</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1">Fecha Creado</th>
				<th class="col-xs-1">Modificado Por</th>
				<th class="col-xs-1">Fecha Modificado</th>
				<th class="all notFilter" style="max-width: 10px;"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
            'SERV_DESCRIPCION',
	        'SERV_NOMBRECORTO',
	        'UNIDADESNEGOCIOS.UNNE_DESCRIPCION',
	        'SERV_COLOR',
	        'SERV_OBSERVACIONES',
	        'SERV_CREADOPOR',
            'SERV_FECHACREADO',
            'SERV_MODIFICADOPOR',
            'SERV_FECHAMODIFICADO',
		],
	])
@endsection
