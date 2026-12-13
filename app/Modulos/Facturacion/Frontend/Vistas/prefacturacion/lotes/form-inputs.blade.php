<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input type="date" column="12 col-sm-4 col-md-3 col-lg-2" 
		name="PFLO_FECHADESDE" label="Fecha inicio" required
		:readonly="current_route_action()!=='create'"
	/>
	<x-forms.input type="date" column="12 col-sm-4 col-md-3 col-lg-2" 
		name="PFLO_FECHAHASTA" label="Fecha fin" required
		:linkDate="['min' => 'PFLO_FECHADESDE', 'addDays' => 1]"
		:readonly="current_route_action()!=='create'"
	/>

	<fieldset class="col-xs-12 form-inline">  
		<legend>Clientes</legend>
		<div class="">
			<input type="checkbox" class="form-control" name="all" id="cli_all">
			<label class="control-label" for="cli_all">Todos</label>
		</div>
		@foreach($arrClientes as $id => $cliente)
		<div class="">
			<input type="checkbox" class="form-control" name="clientes[]"
				value="{{$id}}" id="cli_{{$id}}" 
				{{-- @if(in_array($id, $clientes->toArray())) checked="checked" disabled @endif --}}
			>
			<label class="control-label" for="cli_{{$id}}">{{$cliente}}</label>
		</div>
		@endforeach
	</fieldset>

	<div class="form-group">
		<div class="col-xs-12 text-right">
			<button type="button" 
				class="btn btn-primary btn-search"
				name="btn-search"
				data-tooltip="tooltip"
				title="Consultar">
				<i class="fas fa-magnifying-glass-dollar" aria-hidden="true"></i> Consultar
			</button>
		</div>
	</div>

	<div class="col-xs-12 col-xs-offset-0 col-md-9 col-md-offset-1 col-lg-8 col-lg-offset-2">
		<table id="consolidado" class="table table-bordered table-striped">
			<thead>
				<tr>
					<th class="col-xs-6 col-md-5 col-lg-5">Cliente</th>
					<th class="col-xs-6 col-md-4 col-lg-4">Contrato</th>
					<th class="col-xs-1 col-md-1 col-lg-1 text-right">Cantidad</th>
					<th class="col-xs-2 col-md-2 col-lg-2 text-right">Total</th>
					<th class="col-xs-1" style="width: auto;"></th>
				</tr>
			</thead>
			<tbody>
				@isset($lote)
				@foreach($lote->prefacturas as $pref)
				<tr class="dont-delete">
					<td>{{ $pref->cliente->CLIE_NOMBRECOMERCIAL }}</td>
					<td>{{ $pref->contrato->CLCO_CODIGO ?? '' }}</td>
					<td class="text-right">{{ format_number($pref->PRFA_COUNTAPUNTAMIENTOS) }}</td>
					<td class="text-right"><b>$ {{ format_number($pref->PRFA_SUMVALORVENTA) }}</b></td>
					<td>
						@if(! (isset($pref->PRFA_FECHAPREFACTURADO) || isset($pref->PRFA_FECHAACEPTACION) || $pref->trashed()))
						<a class="btn btn-xs btn-info" title="Prefacturar"
							href="{{ route('prefacturacion.prefacturas.prefacturar', $pref->PRFA_ID) }}"
							data-tooltip="tooltip">
							<i class="fas fa-stamp fa-fw" aria-hidden="true"></i>
						</a>
						@endif

						@if(isset($pref->PRFA_FECHAPREFACTURADO) && ! (isset($pref->PRFA_FECHAACEPTACION) || $pref->trashed()))
						<a class="btn btn-xs btn-purple" title="Email Cliente"
							href="{{ route('prefacturacion.prefacturas.sendEmailCliente', $pref->PRFA_ID) }}"
							data-tooltip="tooltip">
							<i class="fas fa-envelope fa-fw" aria-hidden="true"></i>
						</a>
						@endif

						@if(isset($pref->PRFA_FECHAPREFACTURADO) && ! $pref->trashed())
						<a class="btn btn-xs btn-success" title="Descargar Detalles"
							href="{{ route('prefacturacion.prefacturas.downloadDetailExcel', $pref->PRFA_ID) }}"
							data-tooltip="tooltip">
							<i class="fas fa-file-excel fa-fw" aria-hidden="true"></i>
						</a>
						<a class="btn btn-xs btn-warning" title="Descargar Carta"
							href="{{ route('prefacturacion.prefacturas.downloadSummaryPdf', $pref->PRFA_ID) }}"
							data-tooltip="tooltip">
							<i class="fas fa-file-pdf fa-fw" aria-hidden="true"></i>
						</a>
						@endif

						@if(! (isset($pref->PRFA_FECHAACEPTACION) || $pref->trashed()))
						<button type="button" 
							class="btn btn-xs btn-danger btn-delete"
							data-toggle="modal"
							data-class="danger"
							data-id="{{ $pref->PRFA_ID }}"
							data-model="{{ str_upperspace(class_basename($pref)) }}"
							data-descripcion="{{ $pref->cliente->CLIE_NOMBRECOMERCIAL }}"
							data-method="DELETE"
							data-action="{{ route('prefacturacion.prefacturas.destroy', $pref->PRFA_ID) }}"
							data-target="#pregModalAction"
							data-tooltip="tooltip"
							data-container="body"
							title="Borrar">
							<i class="far fa-trash-can fa-fw" aria-hidden="true"></i>
						</button>
						@endif
					</td>
				</tr>
				@endforeach
				@endisset
			</tbody>
		</table>
	</div>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', [
		'url' => str_replace('.', '/', $route), 
		'icon'=>'sack-dollar', 
		'btnClass'=>'success',
		'text'=>'Prefacturar',
	])
</div>

@push('head')
	<style type="text/css">
		fieldset.form-inline input[type=checkbox]{
			width: 22px;height: 22px;
		}
		.form-inline{
			display: flex;
			justify-content: space-evenly;
			flex-wrap: wrap;
			padding-bottom: 15px;
			gap: 10px; 
		}
		fieldset.form-inline div {
			display: flex;
			align-items: center;
			gap: 5px;
		}
	</style>
@endpush

@push('scripts')
<script type="text/javascript">
	$('.btn-save').prop('disabled', true);
	$(function() {
		const checkAllClientes = $('#cli_all');
		const checkClientes = $('.form-inline input:checkbox[name="clientes[]"]');
		const clientesCount = checkClientes.length;
		const checkClientesEnabled = checkClientes.not(':checked');

		if(checkClientesEnabled.length>0){
			checkAllClientes.prop('checked', true);
			checkClientesEnabled.prop('checked', true);
		}

		checkAllClientes.on('change', function(){
			let all = checkAllClientes.is(':checked');
			checkClientesEnabled.prop('checked', all);
		});

		checkClientesEnabled.on('change', function(){
			let countCheck = checkClientes.is(':checked');
			checkAllClientes.prop('checked', countCheck===clientesCount);
		});

		$('#dttmpicker_fecha, #clientes').on('dp.change change', function(e){
			clearTable();
			finish(false);
		})

		$('.btn-search').click(function(e){
			$('#msgModalLoading').modal('show');
			clearTable();
			let form = $(this).closest('form');
			let data = form.serialize();
			ajaxGetData('search?'+data, 'searched', null, 'GET');
		});
	});

	function searched($result, textStatus, jqXHR, $data){
		clearTable();
		const tbBody = $('#consolidado tbody');
		$.each($result, function(i, item) {
			let newRow = `<tr>
							<td>${item.cliente}</td>
							<td>${item.contrato ?? ''}${item.detalle ? '<br><small class="text-muted">' + item.detalle + '</small>' : ''}</td>
							<td class="text-right">${formatNumber(item.count)}</td>
							<td class="text-right"><b>$ ${formatNumber(item.total)}</b></td>
						</tr>`;
			tbBody.append(newRow); // Añadir fila a la tabla
		});
		// Avisos de los servicios de bodega (días sin tarifa, tarifas de dos clientes el mismo día…): no se cobran.
		const avisos = (jqXHR && jqXHR.responseJSON && jqXHR.responseJSON.avisos) || [];
		if (avisos.length) {
			const txt = avisos.slice(0, 8).map(a => $('<div>').text(a).html()).join('<br>') + (avisos.length > 8 ? '<br>… y ' + (avisos.length - 8) + ' más.' : '');
			tbBody.append(`<tr class="aviso-servicios"><td colspan="4"><small class="text-warning"><b>Servicios de bodega no incluidos:</b><br>${txt}</small></td></tr>`);
		}

		finish($result.length>0);
	}
	function clearTable(){
		$('#consolidado tbody tr:not(.dont-delete)').remove();
	}
	function finish($success=true){
		$('#msgModalLoading').modal('hide');
		$('.btn-save').prop('disabled', !$success);
	}
</script>
@endpush
