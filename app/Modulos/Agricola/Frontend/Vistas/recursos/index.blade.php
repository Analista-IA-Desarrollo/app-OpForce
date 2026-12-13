@extends('nucleo.layouts.menu')
@section('title', '/ Recursos ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Recursos {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
				<!-- botón de importar registros por excel -->
				@include('nucleo.ui.modals.modal-import', ['model' => 'Recurso'])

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
				<th class="col-xs-1">Código/Serial</th>
				<th class="col-xs-4">Descripción</th>
				<th class="col-xs-1">Tipo</th>
				<th class="col-xs-1">Rendimiento Estándar</th>
				<th class="col-xs-1">Tipo Propietario</th>
				<th class="col-xs-4">Proveedor</th>
				<th class="col-xs-1 none">Observaciones</th>
				<th class="col-xs-1">Fecha Creado</th>
				<th class="col-xs-1">Creado Por</th>
				<th class="col-xs-1">Fecha Modificado</th>
				<th class="col-xs-1">Modificado Por</th>
				<th class="all notFilter" style="max-width: 10px;"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
            'RECU_CODIGO',
            'RECU_DESCRIPCION',
            'RECU_TIPO',
            'RECU_RENDIMIENTO',
            'RECU_TIPOPROPIETARIO',
            'PROVEEDORES.PROV_RAZONSOCIAL',
            'RECU_OBSERVACIONES',
            'RECU_CREADOPOR',
            'RECU_FECHACREADO',
            'RECU_MODIFICADOPOR',
            'RECU_FECHAMODIFICADO',
		],
	])
@endsection
