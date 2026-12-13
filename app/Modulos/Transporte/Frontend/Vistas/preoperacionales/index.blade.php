@extends('nucleo.layouts.menu')
@section('title', '/ Preoperacionales ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Reportes de Rutas {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo.ui.modals.modal-import', ['model' => 'Preoperacional'])

				<a class='btn btn-warning' role='button' href="{{ route($route . '.trash') }}" data-tooltip="tooltip" title="Papelera"
					name="trash">
					<i class="far fa-trash-can" aria-hidden="true"></i>
				</a>
				<a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
					name="create">
					<i class="fas fa-plus" aria-hidden="true"></i>
				</a>
				<a class="btn btn-info" role="button"
		            href="{{ route($route . '.monitor') }}"
		            data-tooltip="tooltip"
		            title="Monitor de Rutas"
		            name="monitor">
		            <i class="fas fa-tv" aria-hidden="true"></i>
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
				<th class="">Ruta</th>
				<th class="">Placa</th>
				<th class="">Conductor</th>
				<th class="">Fecha</th>
				<th class="">Hora Inicio Ruta</th>
				<th class="">Hora Fin Ruta</th>
				<th class="">Km Inicial</th>
				<th class="">Km Final</th>
				<th class="">Km Recorrido</th>
				<th class="">Porcentaje Ocupacion</th>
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
			'PREO_ID',
			'PREO_RUTA',
            'VEHI_PLACA',
		    'TERC_NOMBRE',
		    'PREO_FECHA',
		    'PREO_HORAINICIORUTA',
		    'PREO_HORAFINRUTA',
		    'PREO_KMINICIAL',
		    'PREO_KMFINAL',
		    'PREO_KMRECORRIDO',
		    'PREO_PORCENTAJEOCUPACION',
		    'PREO_OBSERVACIONES',
		    'PREO_CREADOPOR',
            'PREO_FECHACREADO',
            'PREO_MODIFICADOPOR',
            'PREO_FECHAMODIFICADO',
		],
	])
@endsection
