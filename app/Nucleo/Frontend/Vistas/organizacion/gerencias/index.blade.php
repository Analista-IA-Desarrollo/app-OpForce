@extends('nucleo.layouts.menu')
@section('title', '/ Gerencias')
@include('nucleo.ui.datatable.datatable-export')

@section('page_heading')
	<div class="row">
		<div id="titulo" class="col-xs-8 col-md-6 col-lg-6">
			Gerencias
		</div>
		<div id="btns-top" class="col-xs-4 col-md-6 col-lg-6 text-right">
			<a class='btn btn-primary' role='button' href="{{ route('cnfg-organizacionales.gerencias.create') }}"
				data-tooltip="tooltip" title="Crear Nuevo" name="create">
				<i class="fas fa-plus" aria-hidden="true"></i>
			</a>
		</div>
	</div>
@endsection

@section('section')

	<table class="table-striped table" id="tabla">
		<thead>
			<tr>
				<th class="col-xs-6">Empresa</th>
				<th class="col-xs-2">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>

		<tbody>
			@foreach ($gerencias as $gerencia)
				<tr>
					<td>{{ $gerencia->GERE_DESCRIPCION }}</td>
					<td>{{ $gerencia->GERE_CREADOPOR }}</td>
					<td>
						<!-- Botón Editar (edit) -->
						<a class="btn btn-xs btn-info"
							href="{{ route('cnfg-organizacionales.gerencias.edit', $gerencia->GERE_ID) }}" data-tooltip="tooltip"
							title="Editar">
							<i class="fas fa-edit fa-fw" aria-hidden="true"></i>
						</a>

						<!-- carga botón de borrar -->
						<button type="button" 
							class="btn btn-xs btn-danger btn-delete"
							data-toggle="modal"
							data-id="{{ $gerencia->GERE_ID }}"
							data-modelo="{{ str_upperspace(class_basename($gerencia)) }}"
							data-descripcion="{{ $gerencia->GERE_DESCRIPCION }}"
							data-action="{{ 'gerencias/' . $gerencia->GERE_ID }}"
							data-target="#pregModalDelete"
							data-tooltip="tooltip"
							title="Borrar"
						>
							<i class="far fa-trash-can fa-fw" aria-hidden="true"></i>
						</button>

					</td>
				</tr>
			@endforeach
		</tbody>
	</table>

	@include('nucleo.ui.modals.modal-delete')
@endsection
