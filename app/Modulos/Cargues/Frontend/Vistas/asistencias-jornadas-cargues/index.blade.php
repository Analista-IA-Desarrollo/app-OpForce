@extends('nucleo.layouts.menu')

@section('title', '/ Asistencias Jornadas Cargues' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Asistencias Jornadas Cargues {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo.ui.modals.modal-import', ['model' => 'CcAsistenciaJornadaCargue'])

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
				<th class="">Personal Asignado</th>
				<th class="">Tipo de Personal</th>
				<th class="">Tipo de Jornada</th>
				<th class="">Día de Descanso Programado</th>
				<th class="">Grupo</th>
				<th class="">Umbral</th>
				<th class="">Fecha</th>
				<th class="">Hora Entrada</th>
				<th class="">Hora Salida</th>
				<th class="">Horas Trabajadas</th>
				<th class="">Horas Extras</th>
				<th class="">Extra Diurna</th>
				<th class="">Extra Nocturna</th>
				<th class="">Estado</th>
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
		 'CASI_ID',
	    'PLNT_ID',
	    'TERC_ID',
	    'CASI_TIPO_PERSONAL',
	    'CASI_TIPO_JORNADA',
	    'CASI_DIA_DESCANSO',
	    'CASI_GRUPO',
	    'UMBRAL',
	    'CASI_FECHA',
	    'CASI_HORAENTRADA',
	    'CASI_HORASALIDA',
	    'CASI_HORASTRABAJADAS',
	    'CASI_HORASEXTRAS',
	    'CASI_HORASEXTRASDIURNAS',
	    'CASI_HORASEXTRASNOCTURNAS',
	    'CASI_ESTADO',
	    'CASI_OBSERVACIONES',
	    'CASI_CREADOPOR',
	    'CASI_FECHACREADO',
	    'CASI_MODIFICADOPOR',
	    'CASI_FECHAMODIFICADO',
         ],
	])
@endsection
