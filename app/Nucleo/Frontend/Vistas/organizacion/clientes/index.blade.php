@extends('nucleo.layouts.menu')
@section('title', '/ Clientes ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Clientes {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo.ui.modals.modal-import', ['model' => 'Cliente'])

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
				<th class="">NIT</th>
				<th class="">Razón Social</th>
				<th class="">Nombre Comercial</th>
				<th class="">Representante</th>
				<th class="">Cedula</th>
				<th class="">Dirección</th>
				<th class="">Telefono</th>
				<th class="">Fax</th>
				<th class="">Ciudad</th>
				<th class="">Creado Por</th>
				<th class="">Fecha Creado</th>
				<th class="">Modificado Por</th>
				<th class="">Fecha Modificado</th>
				<th class="all notFilter" style="max-width: 10px;"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
            'CLIE_NIT',
            'CLIE_RAZONSOCIAL',
            'CLIE_NOMBRECOMERCIAL',
            'CLIE_NOMBREREPRESENTANTE',
            'CLIE_CEDULAREPRESENTANTE',
            'CLIE_DIRECCION',
            'CLIE_TELEFONO',
            'CLIE_FAX',
            'CIUDADES.CIUD_NOMBRE',
            'CLIE_CREADOPOR',
            'CLIE_FECHACREADO',
            'CLIE_MODIFICADOPOR',
            'CLIE_FECHAMODIFICADO',
		],
	])
@endsection
