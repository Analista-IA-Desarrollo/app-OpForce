@extends('nucleo.layouts.menu')
@section('title', '/ Prefacturas')

@section('page_heading')
	<div class="row">
		<span id="titulo">Prefacturas</span>
		<span id="btns-top" class="pull-right">
		</span>
	</div>
@endsection

@push('scripts')
	<script type="text/javascript">
		$('#pregModalAction').on('show.bs.modal', function(event) {
			let modal = $(this);
			let button = $(event.relatedTarget); // Button that triggered the modal
			let valObs = button.closest('tr').find('td>span.obs').text();
			modal.find('#PRFA_OBSERVACIONES').val(valObs).trigger('change')
		});
	</script>
@endpush

@section('section')
	<table class="table-striped table" id="tabla" data-order="[[ 2, &quot;desc&quot; ],[ 4, &quot;asc&quot; ],[ 5, &quot;asc&quot; ],[ 1, &quot;desc&quot; ]]">
		<thead>
			<tr>
				<th class="col-xs-1">Lote</th>
				<th class="col-xs-1">ID</th>
				<th class="col-xs-1">Fecha Inicio</th>
				<th class="col-xs-1">Fecha Fin</th>
				<th class="col-xs-3">Cliente</th>
				<th class="col-xs-1">Contrato</th>
				<th class="col-xs-1">Apuntamientos</th>
				<th class="col-xs-2 text-left">Total</th>
				<th class="col-xs-1">Aceptación</th>
				<th class="col-xs-1">Código</th>
				<th class="col-xs-1">Código DIAN</th>
				<th class="none">Observaciones</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1">Reversado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody></tbody>
	</table>

	@section('modal_form_prefactura')
		<x-forms.input
			type="textarea" column="12"
			name="PRFA_OBSERVACIONES" label="Observaciones"
			maxlength="300"
		/>
	@endsection
	@include('nucleo.ui.modals.modal-withaction', ['forms' => ['prefactura']])
	@include('nucleo.ui.datatable.datatable-ajax', [
		'columns' => [
            'PREFACTURAS.PFLO_ID',
            'PRFA_ID',
            'pl.PFLO_FECHADESDE',
            'pl.PFLO_FECHAHASTA',
            'c.CLIE_NOMBRECOMERCIAL',
            'cc.CLCO_CODIGO',
            'PRFA_COUNTAPUNTAMIENTOS',
            'PRFA_SUMVALORVENTA',
            'PRFA_FECHAACEPTACION',
            'PRFA_CODIGO',
            'PRFA_CODIGO_DIAN',
            'PRFA_OBSERVACIONES',
            'PRFA_CREADOPOR',
            'PRFA_FECHAELIMINADO',
		],
	])
@endsection
