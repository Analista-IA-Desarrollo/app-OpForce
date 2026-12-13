@extends('nucleo.layouts.menu')
@section('title', '/ Cargos ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Cargos / Profesiones {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo.ui.modals.modal-import', ['model' => 'Cargo'])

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
				<th class="col-xs-3">Descripción</th>
				<th class="col-xs-1">Maneja personal</th>
				<th class="col-xs-4">Observaciones</th>
				<th class="">Creado Por</th>
				<th class="">Fecha Creado</th>
				<th class="">Modificado Por</th>
				<th class="">Fecha Modificado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
            'CARG_DESCRIPCION',
            'CARG_MANEJAPERSONAL',
            'CARG_OBSERVACIONES',
            'CARG_CREADOPOR',
            'CARG_FECHACREADO',
            'CARG_MODIFICADOPOR',
            'CARG_FECHAMODIFICADO',
		],
	])
@endsection
