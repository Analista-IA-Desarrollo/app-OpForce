@extends('nucleo.layouts.menu')
@section('title', '/ Salidas de Inventario ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Salidas de Inventario {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<!-- botón de importar registros por excel -->
			@include('nucleo.ui.modals.modal-import', ['model' => 'Salida'])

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
				<th class="col-xs-2">Bodega</th>
				<th class="col-xs-1">Cédula</th>
				<th class="col-xs-2">Tercero</th>
				<th class="col-xs-1">Item</th>
				<th class="col-xs-1">Código SAP</th>
				<th class="col-xs-1">Talla</th>
				<th class="col-xs-1">Cantidad</th>
				<th class="col-xs-1">Fecha</th>
				<th class="col-xs-1 none">Observaciones</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'SALI_ID',
            'BODEGAS.BODE_NOMBRE',
            'TERCEROS.TERC_IDENTIFICACION',
            'TERCEROS.TERC_NOMBRE',
			'PRODUCTOS.PROD_DESCRIPCION',
			'PRODUCTOS.PROD_CODIGOSAP',
			'TALLASDOTACIONES.TADO_NOMBRE',
			'SALI_CANTIDAD',
			'SALI_FECHAPROCESO',
			'SALI_OBSERVACIONES',
			'SALI_CREADOPOR',
		],
	])
@endsection
