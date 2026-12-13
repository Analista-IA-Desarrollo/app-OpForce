@extends('nucleo.layouts.menu')
@section('title', '/ Apuntamientos ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Apuntamientos {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			@if (!$trash)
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

	<table class="table-striped table" id="tabla" data-order="[[ 1, &quot;desc&quot; ]]">
		<thead>
			<tr>
				<th class="col-id all notFilter notOrder selectAll">
					<input type="checkbox" name="select_all" value="1" id="select_all">
				</th>
				<th class="">Código</th>
				<th class="">O.S Código</th>
				<th class="">O.S Desc.</th>
				<th class="">Cliente</th>
				<th class="">Servicio</th>
				<th class="">Tercero</th>
				<th class="">Proveedor</th>
				<th class="">Zona</th>
				<th class="">Fecha</th>
				<th class="">Cantidad</th>
				<th class="">Valor Costo</th>
				<th class="">Valor Venta</th>
				<th class="none">Observaciones</th>
				<th class="">Foto Antes</th>
				<th class="">Foto Después</th>
				<th class="">Cod. Tarifa</th>
				<th class="">Fecha Creado</th>
				<th class="">Creado Por</th>
				<th class="all notFilter" style="max-width: 10px;"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'select' => true,
		'columns' => [
			'APUN_ID',
			'APUN_ID',
			'ORDENESSERVICIOS.ORSE_ID',
			'ORDENESSERVICIOS.ORSE_DESCRIPCION',
			'CLIENTES.CLIE_RAZONSOCIAL',
			'SERVICIOS.SERV_DESCRIPCION',
			'TERC_NOMBRECOMPLETO',
			'PROV_NOMBRECOMPLETO',
			'ZONAS.ZONA_DESCRIPCION',
			'APUN_FECHA',
			'APUN_CANTIDAD',
			'APUN_VALORCOSTO',
			'APUN_VALORVENTA',
			'APUN_OBSERVACIONES',
			'APUN_FOTOANTES',
            'APUN_FOTODESPUES',
			'TARIFAS.TARI_ID',
			'APUN_FECHACREADO',
			'APUN_CREADOPOR',
		],
	])
@endsection
