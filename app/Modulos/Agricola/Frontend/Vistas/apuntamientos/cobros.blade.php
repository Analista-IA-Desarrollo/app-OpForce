@extends('nucleo.layouts.menu')
@section('title', '/ Cuentas de Cobro ' . ($trash ? '(Papelera)' : ''))

@section('page_heading')
	<div class="row">
		<span id="titulo">Cuentas de Cobro {{ $trash ? 'Eliminados' : '' }}</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-warning" role="button"
				href="{{ url()->previous() == url()->current() ? './' : url()->previous() }}" data-tooltip="tooltip"
				title="Regresar">
				<i class="fas fa-arrow-left" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection


@section('section')

	<table class="table-striped table" id="tabla" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead>
			<tr>
				<th class="">Año</th>
				<th class="">Mes</th>
				<th class="">No. Registros</th>
				<th class="">Valor</th>
				<th class="all notFilter" style="max-width: 10px;"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>
	
	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable-ajax', [
		'urlAjax' => route($route . '.getDataCobros', compact('trash')),
		'columns' => [
			'ANIO',
			'MES',
			'CANTIDAD',
			'VALOR'
		],
	])
@endsection
