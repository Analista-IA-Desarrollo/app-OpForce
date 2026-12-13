@extends('nucleo.layouts.menu')
@section('title', '/ Tanqueos ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Tanqueos {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo.ui.modals.modal-import', ['model' => 'Tanqueo'])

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

	<table class="table-striped table" id="tabla" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead>
			<tr>
				<th class="">ID</th>
				<th class="">Vehiculo</th>
				<th class="">Fecha Hora</th>
				<th class="">Kilometro Actual</th>
				<th class="">Kilometro Anterior</th>
				<th class="">Valor Tanqueos</th>
				<th class="">Tanqueos Galones</th>
				<th class="">Galones Promedio</th>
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
			'TANQ_ID',
            'VEHI_PLACA',
	        'TANQ_FECHAHORA',
	        'TANQ_KMACTUAL',
	        'TANQ_KMANTERIOR',
	        'TANQ_VALOR',
	        'TANQ_GALONES',
	        'TANQ_GALONESPROMEDIO',
	        'TANQ_OBSERVACIONES',
	        'TANQ_CREADOPOR',
            'TANQ_FECHACREADO',
            'TANQ_MODIFICADOPOR',
            'TANQ_FECHAMODIFICADO',
		],
	])
@endsection
