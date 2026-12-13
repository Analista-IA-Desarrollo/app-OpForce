@extends('nucleo.layouts.menu')

@section('title', '/ Muelles ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Muelles {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo.ui.modals.modal-import', ['model' => 'CcMuelle'])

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
				<th class="">Planta</th>
				<th class="">Código</th>
				<th class="">Nombre Muelle</th>
				<th class="">Estado</th>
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
			'MUEL_ID',
			'PLANTA',
            'MUEL_CODIGO',
            'MUEL_NOMBRE',
            'MUEL_ESTADO',
            'MUEL_CREADOPOR',
            'MUEL_FECHACREADO',
            'MUEL_MODIFICADOPOR',
            'MUEL_FECHAMODIFICADO',
		],
	])
@endsection
