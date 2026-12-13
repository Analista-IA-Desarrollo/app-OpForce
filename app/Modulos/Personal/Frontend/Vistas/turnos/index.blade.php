@extends('nucleo.layouts.menu')
@section('title', '/ Turnos')
@include('nucleo.ui.datatable.datatable-export')

@section('page_heading')
	<div class="row">
		<div id="titulo" class="col-xs-8 col-md-6 col-lg-6">
			Turnos
		</div>
		<div id="btns-top" class="col-xs-4 col-md-6 col-lg-6 text-right">
			<a class='btn btn-primary' role='button' href="{{ route('cnfg-organizacionales.turnos.create') }}" data-tooltip="tooltip"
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
				<th class="col-xs-3">Descripción</th>
				<th class="col-xs-2">Tipo de Turno</th>
				<th class="col-xs-1">Inicio P.I</th>
				<th class="col-xs-1">Fin P.I</th>
				<th class="col-xs-1">Inicio S.I</th>
				<th class="col-xs-1">Fin S.I</th>
				<th class="col-xs-1">Inicio T.I</th>
				<th class="col-xs-1">Fin T.I</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody>
			@foreach ($turnos as $turno)
				<tr>
					<td>{{ $turno->TURN_CODIGO }}</td>
					<td>
						{{ $turno->TURN_DESCRIPCION }}
						@if (isset($turno->TURN_OBSERVACIONES))
							<i class="fas fa-question-circle" aria-hidden="true" data-tooltip="tooltip" data-container="body"
								title="{{ $turno->TURN_OBSERVACIONES }}"></i>
						@endif
					</td>
					<td>{{ $turno->TURN_TIPOTURNO }}</td>
					<td>{{ $turno->TURN_HORAINICIOPI }}</td>
					<td>{{ $turno->TURN_HORAFINALPI }}</td>
					<td>{{ $turno->TURN_HORAINICIOSI }}</td>
					<td>{{ $turno->TURN_HORAFINALSI }}</td>
					<td>{{ $turno->TURN_HORAINICIOTI }}</td>
					<td>{{ $turno->TURN_HORAFINALTI }}</td>
					<td>{{ $turno->TURN_CREADOPOR }}</td>
					<td>
						<!-- Botón Editar (edit) -->
						<a class="btn btn-xs btn-info" href="{{ route('cnfg-organizacionales.turnos.edit', $turno->TURN_ID) }}"
							data-tooltip="tooltip" title="Editar">
							<i class="fas fa-edit fa-fw" aria-hidden="true"></i>
						</a>

						<!-- carga botón de borrar -->
						<button type="button" 
							class="btn btn-xs btn-danger btn-delete"
							data-toggle="modal"
							data-id="{{ $turno->TURN_ID }}"
							data-modelo="{{ str_upperspace(class_basename($turno)) }}"
							data-descripcion="{{ $turno->TURN_DESCRIPCION }}"
							data-action="{{ 'turnos/' . $turno->TURN_ID }}"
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
