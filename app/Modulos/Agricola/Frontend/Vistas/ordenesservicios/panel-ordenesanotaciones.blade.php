@section('modal_form_ordenesanotaciones')
	@include('agricola::ordenesanotaciones.form-inputs')
@endsection

@section('ordenesanotaciones_panel_title')
	Anotaciones
	<div class="pull-right">
		<button type="button" 
			name="newOrdenAnotacion"
			class="btn btn-xs btn-primary btn-create"
			data-id="{{ $ordenServicio->getKey() }}"
			data-tooltip="tooltip"
			data-toggle="modal"
			data-class="primary"
			data-size="lg"
			data-form="ordenesanotaciones"
			data-title="Crear Anotacion de Orden"
			data-target="#pregModalAction"
			data-text-btn-ok="Guardar"
			data-action="{{ route('gestion-negocio.ordenesanotaciones.store', $ordenServicio->getKey()) }}"
			data-method="POST"
			data-reload="true"
		>
	<i class="far fa-plus" aria-hidden="true"></i> Nuevo Anotación
</button>

	</div>
@endsection

@section('ordenesanotaciones_panel_body')
	<table class="table-striped table datatable" id="tabla" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead class="bg-info">
			<tr>
				<th class="col-xs-1" data-width="10%">#</th>
				<th class="col-xs-1">Tipo</th>
				<th class="col-xs-1">Fecha</th>
				<th class="col-xs-2">Descripción</th>
				<th class="col-xs-2">Observaciones</th>
				<th class="col-xs-2">Archivo</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-2">Fecha</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody>
			@foreach ($ordenServicio->ordenesanotaciones as $ordenAnotacion)
			<tr>
				<td class="-ORAN_ID-">{{ $ordenAnotacion->ORAN_ID }}</td>
				<td class="-Tipo-">{{ $ordenAnotacion->ORAN_TIPO }}</td>
				<td class="-Fecha-">{{ $ordenAnotacion->ORAN_FECHA }}</td>
				<td class="-Descripción-">{{ $ordenAnotacion->ORAN_DESCRIPCION }}</td>
				<td class="-Observaciones-">{{ $ordenAnotacion->ORAN_OBSERVACIONES }}</td>
				<td class="-Archivo-">
					@if(isset($ordenAnotacion->ORAN_ARCHIVO))
						@include('nucleo.ui.btnlink', [
							'href' => route('gestion-negocio.ordenesanotaciones.downloadFile', [$ordenAnotacion->ORAN_ID]),
							'text' => $ordenAnotacion->ORAN_ARCHIVO,
							'type' => 'btn btn-link',
							'id' => 'btndescargar',
							'icon' => 'file-download',
						])
					@endif
				</td>
				<td class="">{{ $ordenAnotacion->ORAN_CREADOPOR }}</td>
				<td class="">{{ $ordenAnotacion->ORAN_FECHACREADO }}</td>
				<td class="">
					<!-- Botón Editar -->
					<button type="button" 
						name="edit"
						class="btn btn-xs btn-info btn-edit"
						data-id="{{ $ordenAnotacion->getKey() }}"
						data-tooltip="tooltip"
						data-toggle="modal"
						data-class="info"
						data-size="lg"
						data-form="ordenesanotaciones"
						data-title="Editar"
						data-target="#pregModalAction"
						data-text-btn-ok="Guardar"
						data-action="{{ route('gestion-negocio.ordenesanotaciones.update', $ordenAnotacion->getKey()) }}"
						data-method="PUT"
						data-reload="true"
					>
						<i class="fas fa-edit fa-fw" aria-hidden="true"></i>
					</button>


					<!-- carga botón de borrar -->
					<button type="button" 
						name="delete"
						class="btn btn-xs btn-danger btn-delete"
						data-toggle="modal"
						data-class="danger"
						data-id="{{ $ordenAnotacion->getKey() }}"
						data-model="{{ str_upperspace(class_basename($ordenAnotacion)) }}"
						data-descripcion="{{ $ordenAnotacion->ORAN_ID }}"
						data-action="{{ route('gestion-negocio.ordenesanotaciones.destroy', $ordenAnotacion->getKey()) }}"
						data-target="#pregModalAction"
						data-method="DELETE"
						data-tooltip="tooltip"
						title="Borrar"
						data-reload="true"
					>
						<i class="far fa-trash-can fa-fw" aria-hidden="true"></i>
					</button>
				</td>
			</tr>
			@endforeach
		</tbody>
	</table>
@endsection
@include('nucleo.ui.panel', ['as' => 'ordenesanotaciones', 'header' => true])
