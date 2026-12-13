@section('modal_form_ordenesrecursos')
	@include('agricola::ordenesrecursos.form-inputs')
@endsection

@section('ordenesrecursos_panel_title')
	Recursos
	<div class="pull-right">
		<button type="button" 
			name="newOrdenRecurso"
			class="btn btn-xs btn-primary btn-create"
			data-id="{{ $ordenServicio->getKey() }}"
			data-tooltip="tooltip"
			data-toggle="modal"
			data-class="primary"
			data-size="lg"
			data-form="ordenesrecursos"
			data-title="Crear Recurso de Orden"
			data-target="#pregModalAction"
			data-text-btn-ok="Guardar"
			data-action="{{ route('gestion-negocio.ordenesrecursos.store', $ordenServicio->getKey()) }}"
			data-method="POST"
			data-reload="true"
		>
			<i class="far fa-plus" aria-hidden="true"></i> Nuevo Recurso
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


@section('ordenesrecursos_panel_body')
	<table class="table-striped table datatable" id="tabla" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead class="bg-info">
			<tr>
				<th class="col-xs-1">#</th>
				<th class="col-xs-4">Recurso</th>
				<th class="col-xs-1">Cantidad</th>
				<th class="col-xs-1">Unidad Medida</th>
				<th class="col-xs-1">Ejecutado</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-2">Fecha</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody>
			@foreach ($ordenServicio->ordenesrecursos as $ordenRecurso)
			<tr>
				<td class="-ORRE_ID-">{{ $ordenRecurso->ORRE_ID }}</td>
				<td class="-Recurso-">{{ $ordenRecurso->description }}</td>
				<td class="-Cantidad-">{{ numero($ordenRecurso->ORRE_CANTIDAD) }}</td>
				<td class="-Unidad Medida-">{{ $ordenRecurso->unidadmedida->UNME_DESCRIPCION }}</td>
				<td class="">{{ $ordenRecurso->avance_str }}</td>
				<td class="">{{ $ordenRecurso->ORRE_CREADOPOR }}</td>
				<td class="">{{ $ordenRecurso->ORRE_FECHACREADO }}</td>
				<td class="">
					<!-- Botón Editar -->
					<button type="button" 
						name="edit"
						class="btn btn-xs btn-info btn-edit"
					    data-id="{{ $ordenRecurso->getKey() }}"
						data-tooltip="tooltip"
						data-toggle="modal"
						data-class="info"
						data-size="lg"
						data-form="ordenesrecursos"
						data-title="Editar"
						data-target="#pregModalAction"
						data-text-btn-ok="Guardar"
						data-action="{{ route('gestion-negocio.ordenesrecursos.update', $ordenRecurso->getKey()) }}"
						data-method="PUT"
						data-reload="true"
					>
						<i class="fas fa-edit fa-fw" aria-hidden="true"></i>
					</button>


					{{-- Botón Borrar --}}
					{{ html()->button('<i class="far fa-trash-can fa-fw" aria-hidden="true"></i>')
						->name('deleteFase')
						->class('btn btn-xs btn-danger btn-delete')
						->attribute('data-toggle', 'modal')
						->attribute('data-class', 'danger')
						->attribute('data-id', $ordenRecurso->getKey())
						->attribute('data-model', str_upperspace(class_basename($ordenRecurso)))
						->attribute('data-descripcion', $ordenRecurso->ORRE_ID)
						->attribute('data-action', route('gestion-negocio.ordenesrecursos.forceDelete', $ordenRecurso->getKey()))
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
@include('nucleo.ui.panel', ['as' => 'ordenesrecursos', 'header' => true])
