@extends('nucleo.cartas.letter')

@push('head')
	<style type="text/css">
		body {
			font-family: Helvetica, Futura, Arial, Verdana, sans-serif;
		}

		table {
			border-collapse: collapse;
			border-radius: 10px;
			overflow: hidden;
			border: 1px solid black !important;
			width: 690px;
			background-color: white;
			font-size: 11px;
		}

		td,
		th {
			padding-left: 5px;
			padding-right: 5px;
		}

		.title>h4 {
			margin-bottom: 0px;
		}

		.title>h5 {
			margin-top: 0px;
		}

		h4 {
			margin-bottom: 5px;
		}

		table.noborder>tbody>tr>td,
		table.noborder>thead>tr>th,
		table.noborder>tfoot>tr>td {
			border: none;
		}

		table.tb-reporte>tbody>tr>td {
			border-bottom: 1px solid LightGray !important;
		}

		thead,
		tfoot {
			background-color: LightGray;
			font-weight: bold;
		}

		.tb-empleado {
			font-size: 10px;
		}

		.tb-empleado>tbody>tr>td.td-title {
			width: 40px;
			padding-right: 0px;
		}

		.tb-empleado>tbody>tr>td.td-data {
			width: 260px;
			padding-left: 0px;
		}

		.tb-reporte {}

		.td-title {
			font-weight: bold;
		}

		.td-data {}

		.td-number {
			text-align: right;
			padding-right: 5px;
		}

		.td-12 {
			width: 690px;
		}

		.td-8 {
			width: 460px;
		}

		.td-6 {
			width: 345px;
		}

		.td-3 {
			width: 172.5px;
		}

		.td-2 {
			width: 115px;
		}

		.td-1 {
			width: 57.5px;
		}

		.text {
			font-size: 11px;
		}

		.foot {
			font-size: 8px;
			padding-left: 5px;
			display: flex;
		}

		#logo-diheke img {
			height: 30px;
			float: left;
			margin-left: 0px;
		}

	</style>
@endpush

@section('content')
	<div class="title">
		<h5>{{ (isset($ordencompra->ordentrabajo)) ? $ordencompra->ordentrabajo->activoficha->empleador->EMPL_RAZONSOCIAL : $ordencompra->empleador->EMPL_RAZONSOCIAL }}<br></h4>
		<h5>Nit:{{ (isset($ordencompra->ordentrabajo)) ? $ordencompra->ordentrabajo->activoficha->empleador->EMPL_NIT : $ordencompra->empleador->EMPL_NIT }}</h5>
	</div>

	<h5>Orden de Compra {{ (isset($ordencompra->ordentrabajo)) ? '' : 'Directa' }} No. {{ str_pad($ordencompra->ORCO_ID, 6, '0', STR_PAD_LEFT) }}<br></h4>

	<table class="tb-empleado noborder">
		<tr>
			<td class="td-title">ACTIVO:</td>
			<td class="td-data">{{ (isset($ordencompra->ordentrabajo)) ? $ordencompra->ordentrabajo->activoficha->ACFI_DESCRIPCION : '***' }}</td>
			<td class="td-title">FECHA:</td>
			<td class="td-data">{{ $ordencompra->ORCO_FECHAAUTORIZADO }}</td>
		</tr>
		<tr>
			<td class="td-title">RESPONSABLE:</td>
			<td class="td-data">{{ (isset($ordencompra->ordentrabajo)) ? $ordencompra->ordentrabajo->activoficha->contrato->prospecto->nombre_completo : $ordencompra->usuario->name }}</td>
			<td class="td-title">CIUDAD:</td>
			<td class="td-data">{{ (isset($ordencompra->ordentrabajo)) ? $ordencompra->ordentrabajo->activoficha->activolocacion->ciudad->CIUD_NOMBRE : '***' }}</td>
		</tr>
		<tr>
			<td class="td-title">UBICACIÓN:</td>
			<td class="td-data">{{ (isset($ordencompra->ordentrabajo)) ? $ordencompra->ordentrabajo->activoficha->activolocacion->ACLO_DESCRIPCION : '***' }}</td>
			<td class="td-title">GRUPO:</td>
			<td class="td-data">{{ (isset($ordencompra->ordentrabajo)) ? $ordencompra->ordentrabajo->activoficha->activogrupo->ACGR_DESCRIPCION : '***' }}
			</td>
		</tr>
		<tr>
			<td class="td-title">PROVEEDOR:</td>
			<td class="td-data">{{ $ordencompra->proveedor->PROV_RAZONSOCIAL }}</td>
			<td class="td-title">NIT:</td>
			<td class="td-data">{{ $ordencompra->proveedor->PROV_NIT }}</td>
		</tr>
		<tr>
			<td class="td-title">O. TRABAJO:</td>
			<td class="td-data">{{ (isset($ordencompra->ordentrabajo)) ? str_pad($ordencompra->ordentrabajo->ORTR_ID, 6, '0', STR_PAD_LEFT) : '***' }}</td>
			<td class="td-title">CREADA:</td>
			<td class="td-data">{{ (isset($ordencompra->ordentrabajo)) ? $ordencompra->ordentrabajo->contrato->prospecto->nombre_completo : $ordencompra->usuario->username }}</td>
		</tr>
		<tr>
			<td class="td-title">$ AUTORIZADO:</td>
			<td class="td-data">{{ '$' . format_number($ordencompra->ORCO_VALOR) }}</td>
			<td class="td-title">AUTORI.:</td>
			<td class="td-data">{{ strtoupper($ordencompra->usuario->name) }}</td>
		</tr>
	</table>

	@if((isset($ordencompra->ordentrabajo)))
	<h4></h4>
	<table class="tb-reporte noborder td-12">
		<thead style="">
			<tr class="title-table">
				<th class="td-1">ITEM</th>
				<th class="td-4">DETALLE</th>
				<th class="td-1">SUBTOTAL</th>
				<th class="td-1">IVA</th>
				<th class="td-1">TOTAL</th>
			</tr>
		</thead>
		<tbody style="">
			@foreach ($ordencompra->ordentrabajo->insumos->where('PROV_ID', $ordencompra->PROV_ID)->sortBy('ORTR_ID') as $insumo)
				<tr>
					<td> {{ $insumo->MAIN_ID }} </td>
					<td> {{ $insumo->MAIN_DESCRIPCION . ' Cant.: ' . numero($insumo->MAIN_CANTIDAD) . ' Valor Unit.: ' . '$' . format_number($insumo->MAIN_VALORUNITARIO) }} </td>
					<td class="td-number"> {{ '$' . format_number($insumo->MAIN_VALORTOTAL - $insumo->MAIN_VALORIVA) }} </td>
					<td class="td-number"> {{ '$' . format_number($insumo->MAIN_VALORIVA) }} </td>
					<td class="td-number"> {{ '$' . format_number($insumo->MAIN_VALORTOTAL) }} </td>
				</tr>
			@endforeach

		</tbody>
		<tfoot>
			<tr>
				<td colspan="2">TOTAL:</td>
				<td class="td-number">{{ '$' . format_number($ordencompra->ordentrabajo->insumos()->sum('MAIN_VALORTOTAL') - $ordencompra->ordentrabajo->insumos()->sum('MAIN_VALORIVA')) }}</td>
				<td class="td-number">{{ '$' . format_number($ordencompra->ordentrabajo->insumos->where('PROV_ID', $ordencompra->PROV_ID)->sum('MAIN_VALORIVA')) }}</td>
				<td class="td-number">{{ '$' . format_number($ordencompra->ordentrabajo->insumos->where('PROV_ID', $ordencompra->PROV_ID)->sum('MAIN_VALORTOTAL')) }}</td>
			</tr>
		</tfoot>
	</table>
	@else
		<p class="text">
		<b>Detalle de Compra:</b> {{ $ordencompra->ORCO_OBSERVACIONES }}
		</p>
	@endif

	<p class="text">
	<b>Valor autorizado:</b> {{ number_to_letter((isset($ordencompra->ordentrabajo)) ? $ordencompra->ordentrabajo->insumos->where('PROV_ID', $ordencompra->PROV_ID)->sum('MAIN_VALORTOTAL') : $ordencompra->ORCO_VALOR) }} m/cte.
	</p>

	<p class="text">
		<b>Solicita:</b> {{ (isset($ordencompra->ordentrabajo)) ? $ordencompra->ordentrabajo->contrato->prospecto->nombre_completo : $ordencompra->usuario->name }}
	</p>

	<p class="text">
		<b>Autoriza:</b> {{ strtoupper($ordencompra->usuario->name) }}
	</p>

	<div class="foot">
		<span>
			&nbsp;Impreso por {{ config('areas.brand.name', 'OpForce') }}© - powered by diheke
		</span>
		<div id="logo-diheke">
			<img src="{{ asset_pdf('assets/images/logo-default.png') }}" />
		</div>
	</div>
@endsection
