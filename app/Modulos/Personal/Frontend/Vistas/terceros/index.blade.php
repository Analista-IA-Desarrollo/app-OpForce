@extends('nucleo.layouts.menu')
@section('title', '/ Terceros')

@section('page_heading')
	<div class="row">
		<span id="titulo">Terceros (Empleados) {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo::carga-masiva.boton', ['tipo' => 'personas', 'clase' => 'btn btn-success', 'texto' => 'Carga masiva'])
				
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

	<table class="table-striped table" id="tabla">
		<thead>
			<tr>
				<th class="col-xs-1">Identificación</th>
				<th class="col-xs-3">Nombre</th>
				<th class="col-xs-1">Activo</th>
				<th class="col-xs-2">Cargo</th>
				<th class="col-xs-3">Jefe</th>
				<th class="col-xs-3">Unidad Negocio</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1">Fecha Creado</th>
				<th class="col-xs-1">Modificado Por</th>
				<th class="col-xs-1">Fecha Modificado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody>
		</tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
            'TERC_IDENTIFICACION',
            'TERC_NOMBRE',
            'TERC_ACTIVO',
            'c.CARG_DESCRIPCION',
            'jefe.nombre_completo',
            'un.UNNE_DESCRIPCION',
            'TERC_CREADOPOR',
            'TERC_FECHACREADO',
            'TERC_MODIFICADOPOR',
            'TERC_FECHAMODIFICADO',
		],
	])
@endsection
