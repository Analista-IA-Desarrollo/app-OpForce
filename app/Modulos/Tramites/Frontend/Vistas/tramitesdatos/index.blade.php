@extends('nucleo.layouts.menu')
@section('title', '/ Trámites Datos ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Trámites Datos {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			{{-- <a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
				name="create">
				<i class="fas fa-plus" aria-hidden="true"></i>
			</a> --}}
		</span>
	</div>
@endsection

@section('section')

	<table class="table-striped table" id="tabla"
		data-order="[[ 1, &quot;asc&quot; ],[ 2, &quot;asc&quot; ],[ 4, &quot;asc&quot; ]]">
		<thead>
			<tr>
				<th class="col-xs-1">Código</th>
				<th class="col-xs-2">Trámite</th>
				<th class="col-xs-1">#</th>
				<th class="col-xs-2">Fase</th>
				<th class="col-xs-1">#</th>
				<th class="col-xs-1">Campo</th>
				<th class="col-xs-2">Valor</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'TRAMITESDATOS.TRDA_ID',
			'TRAMITES.TRAM_NOMBRE',
			'TRAMITESFASES.TRFA_ORDEN',
			'TRAMITESFASES.TRFA_NOMBRE',
			'TRAMITESCAMPOS.TRCA_ORDER',
			'TRAMITESCAMPOS.TRCA_NAME',
			'TRAMITESDATOS.TRDA_VALOR',
			'TRAMITESDATOS.TRDA_CREADOPOR',
		],
	])
@endsection
