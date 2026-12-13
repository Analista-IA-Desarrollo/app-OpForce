@extends('nucleo.layouts.menu')
@section('title', '/ Entradas de Inventario')

@section('page_heading')
	<div class="row">
		<span id="titulo">Inventario {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<!-- botón de importar registros por excel -->
			@include('nucleo.ui.modals.modal-import', ['model' => 'Inventario'])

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
				<th class="col-id all notFilter notOrder selectAll">
					<input type="checkbox" name="select_all" value="1" id="select_all">
				</th>
				<th class="col-xs-2">Código</th>
				<th class="col-xs-2">Bodega</th>
				<th class="col-xs-1">Movimiento</th>
				<th class="col-xs-3">Producto</th>
				<th class="col-xs-1">Código SAP</th>
				<th class="col-xs-1">Talla</th>
				<th class="col-xs-2">Proveedor</th>
				<th class="col-xs-1">Cantidad</th>
				<th class="col-xs-1">Valor Total</th>
				<th class="col-xs-1">Fecha Proceso</th>
				<th class="col-xs-1">Estado</th>
				<th class="col-xs-1">Observaciones</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'select' => $canDeleteMul,
		'columns' => [
			'INVE_ID',
			'INVE_ID',
			'BODEGAS.BODE_NOMBRE',
			'INVE_TIPOMOVIMIENTO',
			'PRODUCTOS.PROD_DESCRIPCION',
			'PRODUCTOS.PROD_CODIGOSAP',
			'TALLASDOTACIONES.TADO_NOMBRE',
			'PROVEEDORES.PROV_NOMBRECOMERCIAL',
			'INVE_CANTIDAD',
			'INVE_VALORTOTAL',
			'INVE_FECHAPROCESO',
			'INVE_ESTADO',
			'INVE_OBSERVACIONES',
			'INVE_CREADOPOR',
		],
	])
@endsection
