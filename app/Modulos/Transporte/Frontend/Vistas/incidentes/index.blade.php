@extends('nucleo.layouts.menu')
@section('title', '/ Incidentes ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Incidentes {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo.ui.modals.modal-import', ['model' => 'Incidente'])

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
				<th>ID</th>
				<th>Vehículo</th>
			    <th>Conductor</th>
			    <th>Tipo Incidente</th>
			    <th>Gravedad</th>
			    <th>Lugar Incidente</th>
	            <th>Referencia</th>
	            <th>Descripción</th>
	            <th>Fecha</th>
	            <th>Hora</th>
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
			'INCI_ID',
            'VEHI_PLACA',
		    'TERC_NOMBRE',
		    'INCI_TIPO',
		    'INCI_GRAVEDAD',
		    'INCI_LUGAR',
		    'INCI_REFERENCIA',
		    'INCI_DESCRIPCION',
		    'INCI_FECHA',
		    'INCI_HORA',
	        'INCI_CREADOPOR',
	        'INCI_FECHACREADO',
	        'INCI_MODIFICADOPOR',
	        'INCI_FECHAMODIFICADO',
		],
	])
@endsection
