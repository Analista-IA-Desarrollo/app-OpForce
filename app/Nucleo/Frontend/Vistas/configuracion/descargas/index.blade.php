@extends('nucleo.layouts.menu')
@section('title', '/ Descargas ' . ($trash ? '(Papelera)' : ''))

@push('head')
	<style type="text/css">
		.tooltip-inner {
			max-width: 100% !important;
		}

		.download-log {
			white-space: wrap;
			cursor: pointer;
		}
	</style>
@endpush

@section('page_heading')
	<div class="row">
		<span id="titulo">Descargas {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<button type="button" 
				name="delete-all"
				class="btn btn-danger btn-delete"
				data-toggle="modal"
				data-class="danger"
			    data-id="0"
			    data-model=""
				data-descripcion="TODAS"
				data-method="POST"
				data-action="{{ route($route . '.destroyAll') }}"
				data-target="#pregModalAction"
				data-tooltip="tooltip"
				data-container="body"
				data-title="Eliminar Descargas"
			>
	<i class="far fa-trash-can fa-fw" aria-hidden="true"></i>
</button>

		</span>
	</div>
@endsection

@section('section')

	<table class="table-striped table" id="tabla">
		<thead>
			<tr>
				<th class="col-xs-1">Job</th>
				<th class="col-xs-3 all">Nombre</th>
				<th class="col-xs-1">Generados</th>
				<th class="col-xs-1">Errores</th>
				<th class="col-xs-1">Total</th>
				<th class="col-xs-2 all">Progreso</th>
				<th class="col-xs-1">Estado</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'DOWN_JOB_ID',
			'DOWN_NAME',
			'DOWN_COUNT_PROCESS',
			'DOWN_COUNT_ERRORS',
			'DOWN_TOTAL_PROCESS',
			'progress_build',
			'state',
			'DOWN_CREADOPOR',
		],
	])
@endsection
