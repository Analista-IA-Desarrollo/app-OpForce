@section('modal_form_ordenesplaneaciones')
	@include('agricola::ordenesplaneaciones.form-inputs')
@endsection

@section('ordenesplaneaciones_panel_title')
	Detalle de Planeaciones
	<div class="pull-right">
		<button type="button" 
			name="newordenPlaneacion"
			class="btn btn-xs btn-primary btn-create"
			data-id="{{ $ordenServicio->getKey() }}"
			data-tooltip="tooltip"
			data-toggle="modal"
			data-class="primary"
			data-size="lg"
			data-form="ordenesplaneaciones"
			data-title="Crear Planeación de Orden"
			data-target="#pregModalAction"
			data-text-btn-ok="Guardar"
			data-action="{{ route('gestion-negocio.ordenesplaneaciones.store', $ordenServicio->getKey()) }}"
			data-method="POST"
			data-reload="true"
		>
			<i class="far fa-plus" aria-hidden="true"></i> Nueva Planeación
		</button>
	</div>
@endsection

@push('scripts')
	<script type="text/javascript">
		$('#pregModalAction').on('show.bs.modal', function(event) {
			let button = $(event.relatedTarget);
			$('#TARI_ID').prop('disabled', button.hasClass('btn-edit'))
		});
	</script>
@endpush


@section('ordenesplaneaciones_panel_body')
	<table class="table-striped table datatable" id="tabla" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead class="bg-info">
			<tr>
				<th class="col-xs-1">#</th>
				<th class="col-xs-2">Tercero</th>
				<th class="col-xs-2">Proveedor</th>
				<th class="col-xs-1">Desde</th>
				<th class="col-xs-1">Hasta</th>
				<th class="col-xs-1">Subactividad</th>
				<th class="col-xs-1">Cantidad</th>
				<th class="col-xs-1">Notas</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-2">Fecha</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody>
			@foreach ($ordenServicio->ordenesplaneaciones as $ordenPlaneacion)
			<tr>
				<td class="-ORPL_ID-">{{ $ordenPlaneacion->ORPL_ID }}</td>
				<td class="-Tercero-">{{ ($ordenPlaneacion->TERC_ID) ? $ordenPlaneacion->tercero->TERC_NOMBRE : ''}}</td>
				<td class="-Proveedor-">{{ ($ordenPlaneacion->PROV_ID) ? $ordenPlaneacion->proveedor->PROV_RAZONSOCIAL : ''}}</td>
				<td class="-Desde-">{{ $ordenPlaneacion->ORPL_FECHADESDE }}</td>
				<td class="-Hasta-">{{ $ordenPlaneacion->ORPL_FECHAHASTA }}</td>
				<td class="-Subactividad-">{{ $ordenPlaneacion->ORPL_SUBACTIVIDAD }}</td>
				<td class="-Cantidad-">{{ numero($ordenPlaneacion->ORPL_CANTIDAD) }}</td>
				<td class="-Notas-">{{ $ordenPlaneacion->ORPL_NOTAS }}</td>
				<td class="">{{ $ordenPlaneacion->ORPL_CREADOPOR }}</td>
				<td class="">{{ $ordenPlaneacion->ORPL_FECHACREADO }}</td>
				<td class="">
					<!-- Botón Editar 
					<button type="button" 
						name="edit"
						class="btn btn-xs btn-info btn-edit"
					    data-id="{{ $ordenPlaneacion->getKey() }}"
						data-tooltip="tooltip"
						data-toggle="modal"
						data-class="info"
						data-size="lg"
						data-form="ordenesplaneaciones"
						data-title="Editar"
						data-target="#pregModalAction"
						data-text-btn-ok="Guardar"
						data-action="{{ route('gestion-negocio.ordenesplaneaciones.update', $ordenPlaneacion->getKey()) }}"
						data-method="PUT"
						data-reload="true"
					>
						<i class="fas fa-edit fa-fw" aria-hidden="true"></i>
					</button>
					-->

					{{-- Botón Borrar --}}
					{{ html()->button('<i class="far fa-trash-can fa-fw" aria-hidden="true"></i>')
						->name('deleteFase')
						->class('btn btn-xs btn-danger btn-delete')
						->attribute('data-toggle', 'modal')
						->attribute('data-class', 'danger')
						->attribute('data-id', $ordenPlaneacion->getKey())
						->attribute('data-model', str_upperspace(class_basename($ordenPlaneacion)))
						->attribute('data-descripcion', $ordenPlaneacion->ORRE_ID)
						->attribute('data-action', route('gestion-negocio.ordenesplaneaciones.forceDelete', $ordenPlaneacion->getKey()))
						->attribute('data-target', '#pregModalAction')
						->attribute('data-method', 'DELETE')
						->attribute('data-tooltip', 'tooltip')
						->attribute('title', 'Borrar')
						->attribute('data-reload', 'true')
					}}					
				</td>
			</tr>
			@endforeach
		</tbody>
	</table>
@endsection
@include('nucleo.ui.panel', ['as' => 'ordenesplaneaciones', 'header' => true])
