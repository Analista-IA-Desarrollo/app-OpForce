@extends('nucleo.layouts.menu')
@section('title', '/ Trámites Autorizaciones ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Trámites Autorizadores {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<a class='btn btn-primary' role='button' href="{{ route($route . '.create') }}" data-tooltip="tooltip" title="Crear Nuevo"
				name="create">
				<i class="fas fa-plus" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')

	<table class="table-striped table" id="tabla">
		<thead>
			<tr>
				<th class="col-xs-1">Código</th>
				<th class="col-xs-3">Trámite</th>
				<th class="col-xs-3">Fase</th>
				<th class="col-xs-1">Aprobador</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'TRAMITESAUTORIZADORES.TRAU_ID',
			'TRAMITES.TRAM_NOMBRE',
			'TRAMITESFASES.TRFA_NOMBRE',
            'TERCEROS.TERC_IDENTIFICACION',
			'TRAMITESAUTORIZADORES.TRAU_CREADOPOR',
		],
	])
@endsection
