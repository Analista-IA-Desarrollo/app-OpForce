@extends('nucleo.layouts.menu')
@section('title', '/ Periodos')
@include('nucleo.ui.datatable.datatable-export')

@section('page_heading')
	<div class="row">
		<div id="titulo" class="col-xs-8 col-md-6 col-lg-6">
			Periodos
		</div>
		<div id="btns-top" class="col-xs-4 col-md-6 col-lg-6 text-right">
			<a class='btn btn-primary' role='button' href="{{ route('cnfg-organizacionales.periodos.create') }}"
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
				<th class="col-xs-4">Descripción</th>
				<th class="col-xs-6">Observaciones</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody>
			@foreach ($periodos as $periodo)
				<tr>
					<td>{{ $periodo->PERI_DESCRIPCION }}</td>
					<td>{{ $periodo->PERI_OBSERVACIONES }}</td>
					<td>{{ $periodo->PERI_CREADOPOR }}</td>
					<td>
						<!-- Botón Editar (edit) -->
						<a class="btn btn-xs btn-info"
							href="{{ route('cnfg-organizacionales.periodos.edit', $periodo->PERI_ID) }}" data-tooltip="tooltip"
							title="Editar">
							<i class="fas fa-edit fa-fw" aria-hidden="true"></i>
						</a>

						<!-- carga botón de borrar -->
						<button type="button" 
							class="btn btn-xs btn-danger btn-delete"
							data-toggle="modal"
							data-id="{{ $periodo->PERI_ID }}"
							data-modelo="{{ str_upperspace(class_basename($periodo)) }}"
							data-descripcion="{{ $periodo->PERI_DESCRIPCION }}"
							data-action="{{ 'periodos/' . $periodo->PERI_ID }}"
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
