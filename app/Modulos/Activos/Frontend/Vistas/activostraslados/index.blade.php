@extends('nucleo.layouts.menu')
@section('title', '/ Traslados de Activos ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Traslados de Activos {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
				name="create">
				<i class="fas fa-plus" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')
	<table class="table-striped table" id="tabla" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead>
			<tr>
				<th class="col-xs-1">Código</th>
				<th class="col-xs-1">Activo</th>
				<th class="col-xs-1">Grupo</th>
				<th class="col-xs-1">Ubicación</th>
				<th class="col-xs-1">Destino</th>
				<th class="col-xs-1">Autorizador</th>
				<th class="col-xs-1">Desde</th>
				<th class="col-xs-1">Hasta</th>
				<th class="col-xs-1">Estado</th>
				<th class="col-xs-1">Fecha Decisión</th>
				<th class="col-xs-3">Observaciones</th>
				<th class="col-xs-1">Creado por</th>
				<th class="col-xs-1">Fecha</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'ACTR_ID',
			'ACFI_DESCRIPCION',
            'ACGR_DESCRIPCION',
            'ACTIVOS_LOCACIONES.ACLO_DESCRIPCION',
            'LOC.ACLO_DESCRIPCION',
            'users.name',
            'ACTR_FECHADESDE',
            'ACTR_FECHAHASTA',
            'ACTR_ESTADO',
            'ACTR_FECHADECISION',
            'ACTR_OBSERVACIONES',
            'ACTR_CREADOPOR',
            'ACTR_FECHACREADO'
		],
	])
@endsection
