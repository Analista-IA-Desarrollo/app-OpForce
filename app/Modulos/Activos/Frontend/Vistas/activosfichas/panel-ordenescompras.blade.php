@section('ordenescompras_panel_title')
	Órdenes de Compra
@endsection

@section('ordenescompras_panel_body')
	<table class="table-striped table datatable" id="tabla" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead class="bg-success">
			<tr>
				<th class="col-xs-2 col-lg-1">Código</th>
				<th class="col-xs-2 col-lg-1">Órden de Trabajo</th>
				<th class="col-xs-2 col-lg-1">Fecha Autorización</th>
				<th class="col-xs-4 col-lg-1">Valor</th>
				<th class="col-xs-2 col-lg-1">Proveedor</th>
				<th class="col-xs-2 col-lg-1">Autorizado Por</th>
				<th class="col-xs-2 col-lg-4 none">Observaciones</th>
				<th class="col-xs-1 all notFilter">Acciones</th>
			</tr>
		</thead>
		<tbody>
			@foreach ($activoficha->ordenestrabajos->sortBy('ORTR_ID') as $ordentrabajo)
				@foreach ($ordentrabajo->ordenescompras as $ordentrabajocompra)
				<tr>
					<td class="col-xs-1">{{ $ordentrabajocompra->ORCO_ID }}</td>
					<td class="col-xs-2">{{ $ordentrabajo->id_mask }}</td>
					<td class="col-xs-2">{{ $ordentrabajocompra->ORCO_FECHAAUTORIZADO }}</td>
					<td class="col-xs-2">{{ '$' . format_number($ordentrabajocompra->ORCO_VALOR) }}</td>
					<td class="col-xs-3">{{ $ordentrabajocompra->proveedor->PROV_NOMBRECOMERCIAL }}</td>
					<td class="col-xs-2">{{ $ordentrabajocompra->ORCO_CREADOPOR }}</td>
					<td class="col-xs-4">{{ $ordentrabajocompra->ORCO_OBSERVACIONES }}</td>
					<td class="">
						<!-- carga botón de PDF -->
						<a class="btn btn-small btn-danger btn-xs" href="{{ route('cnfg-activosfijos.ordenescompras.build', $ordentrabajocompra->getKey()) }}" data-tooltip="tooltip"
								title="Imprimir Orden de Compra">
								<i class="fas fa-file-pdf" aria-hidden="true"></i>
						</a>				
					</td>
				</tr>
				@endforeach
			@endforeach
		</tbody>
	</table>
@endsection
@include('nucleo.ui.panel', ['as' => 'ordenescompras', 'header' => true])