@extends('nucleo.layouts.menu')
@section('title', '/ Empleadores')
@include('nucleo.ui.datatable.datatable-export')

@section('page_heading')
	<div class="row">
		<div id="titulo" class="col-xs-8 col-md-6 col-lg-6">
			Empresas
		</div>
		<div id="btns-top" class="col-xs-4 col-md-6 col-lg-6 text-right">
			<a class='btn btn-primary' role='button' href="{{ route('cnfg-organizacionales.empleadores.create') }}"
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
				<th class="col-xs-3">Razón Social</th>
				<th class="col-xs-3">NIT</th>
				<th class="col-xs-3">Nombre Comercial</th>
				<th class="col-xs-3">Representante</th>
				<th class="col-xs-3">Cedula</th>
				<th class="col-xs-3">Ciudad de Expedición</th>
				<th class="col-xs-3">Dirección</th>
				<th class="col-xs-3">Telefono</th>
				<th class="col-xs-3">Fax</th>
				<th class="col-xs-3">Ciudad</th>
				<th class="col-xs-2">Gerencias</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody>
			@foreach ($empleadores as $empleador)
				<tr>
					<td>{{ $empleador->EMPL_RAZONSOCIAL }}</td>
					<td>{{ $empleador->EMPL_NIT }}</td>
					<td>{{ $empleador->EMPL_NOMBRECOMERCIAL }}</td>
					<td>{{ $empleador->EMPL_NOMBREREPRESENTANTE }}</td>
					<td>{{ $empleador->EMPL_CEDULAREPRESENTANTE }}</td>
					<td>{{ $empleador->ciudad_expedicion->CIUD_NOMBRE }}</td>
					<td>{{ $empleador->EMPL_DIRECCION }}</td>
					<td>{{ $empleador->EMPL_TELEFONO }}</td>
					<td>{{ $empleador->EMPL_FAX }}</td>
					<td>{{ $empleador->ciudad_domicilio->CIUD_NOMBRE }}</td>
					<td>{{ $empleador->gerencias->count() }}</td>
					<td>{{ $empleador->EMPL_CREADOPOR }}</td>
					<td>
						<!-- Botón Editar (edit) -->
						<a class="btn btn-xs btn-info"
							href="{{ route('cnfg-organizacionales.empleadores.edit', $empleador->EMPL_ID) }}" data-tooltip="tooltip"
							title="Editar">
							<i class="fas fa-edit fa-fw" aria-hidden="true"></i>
						</a>

						<!-- carga botón de borrar -->
						<button type="button" 
							class="btn btn-xs btn-danger btn-delete"
							data-toggle="modal"
							data-id="{{ $empleador->EMPL_ID }}"
							data-modelo="{{ str_upperspace(class_basename($empleador)) }}"
							data-descripcion="{{ $empleador->EMPL_RAZONSOCIAL }}"
							data-action="{{ 'empleadores/' . $empleador->EMPL_ID }}"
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
