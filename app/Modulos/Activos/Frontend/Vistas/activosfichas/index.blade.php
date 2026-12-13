@extends('nucleo.layouts.menu')
@section('title', '/ Fichas de Activos ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Fichas de Activos {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<!-- botón de importar registros por excel -->
			@include('nucleo.ui.modals.modal-import', ['model' => 'ActivoFicha'])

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
				<th class="col-xs-1">Empresa</th>
				<th class="col-xs-3">Descripción</th>
				<th class="col-xs-1">Grupo</th>
				<th class="col-xs-1">Ubicación</th>
				<th class="col-xs-1">Proveedor</th>
				<th class="col-xs-1">Responsable</th>
				<th class="col-xs-2">Creado por</th>
				<th class="col-xs-2">Fecha</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'ACFI_CODIGO',
			'EMPLEADORES.EMPL_NOMBRECOMERCIAL',
			'ACFI_DESCRIPCION',
			'ACTIVOS_GRUPOS.ACGR_DESCRIPCION',
			'ACTIVOS_LOCACIONES.ACLO_DESCRIPCION',
			'PROVEEDORES.PROV_NOMBRECOMERCIAL',
			'RESPONSABLES.TERC_NOMBRE',
			'ACFI_CREADOPOR',
			'ACFI_FECHACREADO'
		],
	])
@endsection
