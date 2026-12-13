@extends('nucleo.layouts.menu')
@section('title', '/ Trámites Fases ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Trámites Fases {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
				name="create">
				<i class="fas fa-plus" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')

	<table class="table-striped table" id="tabla" data-order="[[ 1, &quot;asc&quot; ],[ 4, &quot;asc&quot; ]]">
		<thead>
			<tr>
				<th class="col-xs-1">Código</th>
				<th class="col-xs-2">Trámite</th>
				<th class="col-xs-2">Nombre Fase</th>
				<th class="col-xs-2">Rol</th>
				<th class="col-xs-1">Orden</th>
				<th class="col-xs-1">¿Tiene Prerrequisito?</th>
				<th class="col-xs-1">Prerrequisito</th>
				<th class="col-xs-1">¿Requiere Autorización?</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'TRAMITESFASES.TRFA_ID',
			'TRAMITES.TRAM_NOMBRE',
			'TRAMITESFASES.TRFA_NOMBRE',
			'roles.name',
			'TRAMITESFASES.TRFA_ORDEN',
			'TRAMITESFASES.TRFA_REQPREREQUISITO',
			'TRAMITESFASES.FAPR_ID',
			'TRAMITESFASES.TRFA_REQAUTORIZACION',
			'TRAMITESFASES.TRFA_CREADOPOR',
		],
	])
@endsection
