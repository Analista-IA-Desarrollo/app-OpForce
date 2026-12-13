@extends('nucleo.layouts.menu')
@section('title', '/ Ordenes de Servicios ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Ordenes de Servicios  {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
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
				<th class="">Código</th>
				<th class="">Estado</th>
				<th class="">% Ejecución</th>
				<th class="col-xs-12">Descripción</th>
				<th class="col-xs-12">Observaciones</th>
				<th class="">Cliente</th>
				<th class="">Contrato</th>
				<th class="">Zona</th>
				<th class="">Servicio</th>
				<th class="">Responsable</th>
				<th class="">Fecha Solicitud</th>
				<th class="">Fecha Cumplimiento</th>
				<th class="">Fecha Cierre</th>
				<th class="">Creado Por</th>
				<th class="">Fecha Creado</th>
				<th class="all notFilter" style="max-width: 10px;"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
            'ORSE_ID',
       		'orden_estado',
       		'avance_pctg',
            'ORSE_DESCRIPCION',
            'ORSE_OBSERVACIONES',
            'CLIENTES.CLIE_RAZONSOCIAL',
            'CLIENTESCONTRATOS.CLCO_CODIGO',
            'ZONAS.ZONA_DESCRIPCION',
            'SERVICIOS.SERV_DESCRIPCION',
            'TERCEROS.TERC_NOMBRE',
            'ORSE_FECHASOLICITUD',
            'ORSE_FECHACUMPLIMIENTO',
            'ORSE_FECHACIERRE',
            'ORSE_CREADOPOR',
            'ORSE_FECHACREADO',
		],
	])
@endsection
