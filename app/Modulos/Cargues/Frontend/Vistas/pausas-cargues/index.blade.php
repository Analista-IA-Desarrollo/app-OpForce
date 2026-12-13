@extends('nucleo.layouts.menu')

@section('title', '/ Pausas de Cargues ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Pausas de Cargues {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo.ui.modals.modal-import', ['model' => 'CcPausaCargue'])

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
				<th class="">Cargue</th>
				<th class="">Vehículo</th>
				<th class="">Planta</th>
				<th class="">Responsable</th>
				<th class="">Auxiliares</th>
				<th class="">Fecha Hora Inicio</th>
				<th class="">Fecha Hora Fin</th>
				<th class="">Minutos</th>
				<th class="">Causa</th>
				<th class="">Observaciones</th>
				<th class="">Error Cargue</th>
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
		 'CPAU_ID',
	     'CARG_ID',
	     'VEHICULO',
	     'PLANTA',
	     'RESPONSABLE',
	     'AUXILIARES',
	     'CPAU_FECHAHORAINICIO',
	     'CPAU_FECHAHORAFIN',
	     'CPAU_MINUTOS',
	     'CPAU_CAUSA',
	     'CPAU_OBSERVACIONES',
	     'CPAU_ERRORCARGUE',
	     'CPAU_CREADOPOR',
	     'CPAU_FECHACREADO',
	     'CPAU_MODIFICADOPOR',
	     'CPAU_FECHAMODIFICADO',
         ],
	])
@endsection
