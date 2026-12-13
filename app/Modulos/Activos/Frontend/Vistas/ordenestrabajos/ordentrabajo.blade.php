@extends('nucleo.cartas.letter')

@push('head')
	@include('activos::partes.pdf-ordenes-estilos')
@endpush

@section('content')
	<div class="title">
		<h5>{{ $ordentrabajo->activoficha->empleador->EMPL_RAZONSOCIAL }}<br></h4>
		<h5>Nit:{{ $ordentrabajo->activoficha->empleador->EMPL_NIT }}</h5>
	</div>

	<h5>Órden de Trabajo Externa No. {{ str_pad($ordentrabajo->ORTR_ID, 6, '0', STR_PAD_LEFT) }}<br></h4>

	<table class="tb-empleado noborder">
		<tr>
			<td class="td-title">ACTIVO:</td>
			<td class="td-data">{{ $ordentrabajo->activoficha->ACFI_DESCRIPCION }}</td>
			<td class="td-title">CREADO:</td>
			<td class="td-data">{{ $ordentrabajo->ORTR_FECHACREADO }}</td>
		</tr>
		<tr>
			<td class="td-title">RESPONSABLE:</td>
			<td class="td-data">{{-- $ordentrabajo->activoficha->contrato->prospecto->nombre_completo --}}</td>
			<td class="td-title">CIUDAD:</td>
			<td class="td-data">{{ $ordentrabajo->activoficha->activolocacion->ciudad->CIUD_NOMBRE }}</td>
		</tr>
		<tr>
			<td class="td-title">UBICACIÓN:</td>
			<td class="td-data">{{ $ordentrabajo->activoficha->activolocacion->ACLO_DESCRIPCION }}</td>
			<td class="td-title">GRUPO:</td>
			<td class="td-data">{{ $ordentrabajo->activoficha->activogrupo->ACGR_DESCRIPCION }}
			</td>
		</tr>
		<tr>
			<td class="td-title">O. TRABAJO:</td>
			<td class="td-data">{{ str_pad($ordentrabajo->ORTR_ID, 6, '0', STR_PAD_LEFT) }}</td>
			<td class="td-title">CREADO:</td>
			<td class="td-data">{{ $ordentrabajo->ORTR_FECHACREADO . ' - ' . $ordentrabajo->ORTR_CREADOPOR }}</td>
		</tr>
	</table>

	<h5>Datos de Remisión:<br></h4>

	<table class="tb-empleado noborder">
		<tr>
			<td class="td-title">PROVEEDOR:</td>
			<td class="td-data">{{-- $ordentrabajo->proveedor->PROV_RAZONSOCIAL --}}</td>
			<td class="td-title">NIT:</td>
			<td class="td-data">{{-- $ordentrabajo->proveedor->PROV_NIT --}}</td>
		</tr>
		<tr>
			<td class="td-title">F. ESPERADA:</td>
			<td class="td-data">{{ $ordentrabajo->ORTR_FECHATENTATIVA }}</td>
			<td class="td-title">RECIBE:</td>
			<td class="td-data">{{ $ordentrabajo->ORTR_NOMBRERECIBE }}</td>
		</tr>
		<tr>
			<td class="td-title">EMAIL:</td>
			<td class="td-data">{{ $ordentrabajo->ORTR_CORREORECIBE }}</td>
			<td class="td-title">F. REAL:</td>
			<td class="td-data">{{ $ordentrabajo->ORTR_FECHAREAL }}</td>
		</tr>
		<tr>
			<td class="td-title">IMPRESIÓN:</td>
			<td class="td-data">{{ $today }}</td>
			<td class="td-title">POR:</td>
			<td class="td-data">{{ \Auth::guard('web')->user()->username }}</td>
		</tr>
	</table>

	<br>

	<div class="foot">
		<span>
			***este es un documento generado automáticamente por nuestro software*** <br>
			&nbsp;Impreso por {{ config('areas.brand.name', 'OpForce') }}© - powered by diheke
		</span>
		<div id="logo-diheke">
			<img src="{{ asset_pdf('assets/images/logo-default.png') }}" />
		</div>
	</div>
@endsection
