@extends('nucleo.layouts.menu')
@section('title', '/ Grupos')

@section('page_heading')
	<div class="row">
		<div id="titulo" class="col-xs-8 col-md-6 col-lg-6">
			Grupos
		</div>
		<div id="btns-top" class="col-xs-4 col-md-6 col-lg-6 text-right">
			<a class='btn btn-primary' role='button' href="{{ route('cnfg-organizacionales.grupos.create') }}" data-tooltip="tooltip"
				title="Crear Nuevo" name="create">
				<i class="fas fa-plus" aria-hidden="true"></i>
			</a>
		</div>
	</div>
@endsection

@section('section')

	<table class="table-striped table" id="tabla">
		<thead>
			<tr>
				<th class="col-xs-1">Código</th>
				<th class="col-xs-4">Descripción</th>
				<th class="col-xs-1">Color</th>
				<th class="col-xs-1">Tipo</th>
				<th class="col-xs-1">Estado</th>
				{{-- <th class="col-xs-1">Indefinidos</th>
				<th class="col-xs-1">Fijos</th>
				<th class="col-xs-1">Obra</th>
				<th class="col-xs-1">Aprendizaje</th>
				<th class="col-xs-1">Cooperativa</th> --}}
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody>
			@foreach ($grupos as $grupo)
				<tr>
					<td>{{ $grupo->GRUP_CODIGO }}</td>
					<td>{{ $grupo->GRUP_DESCRIPCION }}</td>
					<td style="background-color:{{ $grupo->GRUP_COLOR }}"></td>
					<td>{{ $grupo->GRUP_TIPO }}</td>
					<td>{{ $grupo->GRUP_ESTADO }}</td>
					<td>{{ $grupo->GRUP_CREADOPOR }}</td>
					<td>
						<!-- Botón Editar (edit) -->
						<a class="btn btn-xs btn-info" href="{{ route('cnfg-organizacionales.grupos.edit', $grupo->GRUP_ID) }}"
							data-tooltip="tooltip" data-container="body" title="Editar">
							<i class="fas fa-edit fa-fw" aria-hidden="true"></i>
						</a>

						<!-- Botón de borrar -->
						<button type="button" 
							name="delete"
							class="btn btn-xs btn-danger btn-delete"
							data-toggle="modal"
							data-class="danger"
							data-toggle="modal"
							data-id="{{ $grupo->GRUP_ID }}"
							data-model="{{ str_upperspace(class_basename($grupo)) }}"
							data-descripcion="{{ $grupo->GRUP_DESCRIPCION }}"
							data-action="{{ 'grupos/' . $grupo->GRUP_ID }}"
							data-target="#pregModalAction"
							data-tooltip="tooltip"
							data-container="body"
							data-title="Borrar"
						>
						<i class="far fa-trash-can fa-fw" aria-hidden="true"></i>
					</button>

					</td>
				</tr>
			@endforeach
		</tbody>
	</table>

@endsection

@include('nucleo.ui.modals.modal-form', ['fullscreen' => false, 'buttonCreate' => false])
@include('nucleo.ui.datatable.datatable-export')

@push('scripts')
	<script type="text/javascript">
		$('#pregModalForm').on('show.bs.modal', function(event) {
			var modal = $(this);
			var button = $(event.relatedTarget); // Button that triggered the modal
			var data = button.data('data');
			let grupo = button.data('id');
			let url = '{{ route('app.home') }}/gestion-operativa/contratos/comprobantes/zip/' + grupo + '/';

			data = $.map(data, function(row, i) {
				var btnDownload = $('<a>' +
						'<i class="fas fa-receipt fa-fw" aria-hidden="true"></i>' +
						'</a>')
					.attr({
						'name': 'btn-download',
						'class': 'btn btn-xs btn-purple',
						'type': 'button',
						'data-tooltip': 'tooltip',
						'data-container': 'body',
						'title': 'Descargar Comprobantes',
						'href': url + row.id
					});

				row.action = btnDownload.prop('outerHTML');
				return row;
			});
		});
	</script>
@endpush
