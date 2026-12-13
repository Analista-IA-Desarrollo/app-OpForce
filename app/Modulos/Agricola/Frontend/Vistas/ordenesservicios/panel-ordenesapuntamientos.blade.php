@section('ordenesapuntamientos_panel_title')
	Apuntamientos
@endsection

@section('ordenesapuntamientos_panel_body')
	<table class="table-striped table datatable" id="tabla" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead class="bg-info">
			<tr>
				<th class="col-xs-1">Código</th>
				<th class="col-xs-1">Recurso</th>
				<th class="col-xs-1">Unidad</th>
				<th class="col-xs-1">Fecha</th>
				<th class="col-xs-1">Tarifa</th>
				<th class="col-xs-1">Zona</th>
				<th class="col-xs-1">Empleado</th>
				<th class="col-xs-1">Proveedor</th>
				<th class="col-xs-1">Cantidad</th>
				<th class="col-xs-1">Valor Venta</th>
				<th class="col-xs-1">Valor Empleado</th>
				<th class="col-xs-1">Valor Costo</th>
				<th class="col-xs-1">$ Hist. Uni. Venta</th>
				<th class="col-xs-1">$ Hist. Uni. Emp</th>
				<th class="col-xs-1">$ Hist. Uni. Costo</th>
				<th class="col-xs-1">Hora Desde</th>
				<th class="col-xs-1">Hora Hasta</th>
				<th class="col-xs-1">Métrica Anterior</th>
				<th class="col-xs-1">Métrica Actual</th>
			</tr>
		</thead>
		<tbody>
			@foreach ($arrApuntamientos as $apuntamiento)
			
			<tr>
				<td class="-APUN_ID-">{{ $apuntamiento->APUN_ID }}</td>
				<td class="-RECU_DESCRIPCION-">{{ $apuntamiento->RECU_DESCRIPCION }}</td>
				<td class="-UNME_DESCRIPCION-">{{ $apuntamiento->UNME_DESCRIPCION }}</td>
				<td class="-APUN_FECHA-">{{ substr($apuntamiento->APUN_FECHA, 0, 11) }}</td>
				<td>
					@include('nucleo.ui.btnlink', [
							'href' => route('cnfg-organizacionales.tarifas.edit', [$apuntamiento->TARI_ID]),
							'text' => '',
							'type' => 'btn btn-link',
							'id' => 'btnTarifa',
							'icon' => 'fas fa-eye fa-fw',
						])
				</td>
				<td class="-UNME_DESCRIPCION-">{{ $apuntamiento->ZONA_DESCRIPCION }}</td>
				<td class="-TERC_NOMBRECOMPLETO-">{{ $apuntamiento->TERC_IDENTIFICACION . ' - ' . $apuntamiento->TERC_NOMBRE }}</td>
				<td class="-PROV_NOMBRECOMPLETO-">{{ $apuntamiento->PROV_NIT . ' - ' . $apuntamiento->PROV_RAZONSOCIAL }}</td>
				<td class="-APUN_CANTIDAD-">{{ number_format($apuntamiento->APUN_CANTIDAD, 2, ",", ".") }}</td>
				<td class="-APUN_CANTIDAD-">${{ number_format($apuntamiento->APUN_VALORVENTA, 0, ",", ".") }}</td>
				<td class="-APUN_CANTIDAD-">${{ number_format($apuntamiento->APUN_VALOREMPLEADO, 0, ",", ".") }}</td>
				<td class="-APUN_CANTIDAD-">${{ number_format($apuntamiento->APUN_VALORCOSTO, 0, ",", ".") }}</td>
				<td class="-APUN_VALORUNIVENTA-">${{ number_format($apuntamiento->APUN_VALORUNIVENTA, 0, ",", ".") }}</td>
				<td class="-APUN_VALORUNIEMPLEADO-">${{ number_format($apuntamiento->APUN_VALORUNIEMPLEADO, 0, ",", ".") }}</td>
				<td class="-APUN_VALORUNICOSTO-">${{ number_format($apuntamiento->APUN_VALORUNICOSTO, 0, ",", ".") }}</td>
				<td class="-APUN_FECHADESDE-">{{ $apuntamiento->APUN_FECHADESDE }}</td>
				<td class="-APUN_FECHAHASTA-">{{ $apuntamiento->APUN_FECHAHASTA }}</td>
				<td class="-APUN_METRICAANTERIOR-">{{ numero($apuntamiento->APUN_METRICAANTERIOR) }}</td>
				<td class="-APUN_METRICAACTUAL-">{{ numero($apuntamiento->APUN_METRICAACTUAL) }}</td>
			</tr>
			@endforeach
		</tbody>
	</table>
@endsection
@include('nucleo.ui.panel', ['as' => 'ordenesapuntamientos', 'header' => true])
