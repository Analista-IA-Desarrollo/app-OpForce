@extends('nucleo.layouts.menu')
@section('title', '/ App / Parametros Generales ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Parámetros Generales {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<a class='btn btn-warning' role='button' href="{{ route($route . '.trash') }}" data-tooltip="tooltip" title="Papelera"
					name="trash">
					<i class="far fa-trash-can" aria-hidden="true"></i>
				</a>
				<a class='btn btn-primary' role='button' href="{{ route('app.parametrosgenerales.create') }}" data-tooltip="tooltip"
					title="Crear Nuevo" name="create">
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

	<table class="table-striped table" id="tabla">
		<thead>
			<tr>
				<th class="col-xs-2">Descripción</th>
				<th class="col-xs-2">Valor</th>
				<th class="col-xs-6">Observaciones</th>
				<th class="col-xs-1">Usuario</th>
				<th class="col-xs-1">Fecha</th>
				<th class="all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [ 'columns' => [
			'PAGE_DESCRIPCION',
			'PAGE_VALOR',
			'PAGE_OBSERVACIONES',
            'usuario',
            'PAGE_FECHAMODIFICADO',
        ],
	])
@endsection
