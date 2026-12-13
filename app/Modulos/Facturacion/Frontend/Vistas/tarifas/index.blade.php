@extends('nucleo.layouts.menu')
@section('title', '/ Tarifas')

@section('page_heading')
	<div class="row">
		<span id="titulo">Tarifas {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<!-- botón de importar registros por excel -->
			@include('nucleo.ui.modals.modal-import', ['model' => 'Tarifa'])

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
				<th class="">Código</th>
				<th class="">Cliente</th>
				<th class="">Contrato</th>
				<th class="">Cargo / Profesión</th>
				<th class="">Recurso</th>
				<th class="">Tipo</th>
				<th class="">Unidad Medida</th>
				<th class="">Unidad</th>
				<th class="">Zona</th>
				<th class="">Servicio</th>
				<th class="">Valor Empleado</th>
				<th class="">Valor Costo</th>
				<th class="">Valor Venta</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1">Fecha Creado</th>
				<th class="col-xs-1">Modificado Por</th>
				<th class="col-xs-1">Fecha Modificado</th>
				<th class="all notFilter" style="max-width: 10px;"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
			'TARI_ID',
			'CLIENTES.CLIE_RAZONSOCIAL',
            'CLIENTESCONTRATOS.CLCO_CODIGO',
			'CARGOS.CARG_DESCRIPCION',
			'RECURSOS.RECU_DESCRIPCION',
			'RECURSOS.RECU_TIPO',
			'UNIDADES_MEDIDA.UNME_DESCRIPCION',
			'TARI_UNIDAD',
			'ZONAS.ZONA_DESCRIPCION',
			'SERVICIOS.SERV_DESCRIPCION',
			'TARI_VALOREMPLEADO',
            'TARI_VALORCOSTO',
            'TARI_VALORVENTA',
            'TARI_CREADOPOR',
            'TARI_FECHACREADO',
            'TARI_MODIFICADOPOR',
            'TARI_FECHAMODIFICADO',
		],
	])
@endsection
