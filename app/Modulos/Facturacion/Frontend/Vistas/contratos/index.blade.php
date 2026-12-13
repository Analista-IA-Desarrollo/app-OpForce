@extends('nucleo.layouts.menu')
@section('title', '/ Contratos Cliente' . ($trash ? ' (Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Contratos Clientes {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo.ui.modals.modal-import', ['model' => 'ClienteContrato'])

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
				<th class="all">Código</th>
				<th class="all">Cliente</th>
				<th class="">Fecha Celebración</th>
				<th class="all">Fecha Inicio</th>
				<th class="all">Fecha Fin</th>
				<th class="none">Observaciones</th>
				<th class="">Creador</th>
				<th class="">Fecha Creado</th>
				<th class="">Modificador</th>
				<th class="">Fecha Modificado</th>
				<th class="all notFilter" style="max-width: 10px;"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
            'CLCO_CODIGO',
            'CLIENTES.CLIE_NOMBRECOMERCIAL',
            'CLCO_FECHACELEBRACION',
            'CLCO_FECHAINICIO',
            'CLCO_FECHAFIN',
            'CLCO_OBSERVACIONES',
            'CLCO_CREADOPOR',
            'CLCO_FECHACREADO',
            'CLCO_MODIFICADOPOR',
            'CLCO_FECHAMODIFICADO',
		],
	])
@endsection
