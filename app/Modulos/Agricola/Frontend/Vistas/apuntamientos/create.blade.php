@extends('nucleo.layouts.menu')
@section('title', '/ Apuntamiento / Crear')
@section('page_heading', 'Nuevo Apuntamiento')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->id('form-create')->acceptsFiles()->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}


	<table id="transactionTable" class="table table-bordered table-striped datatable" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead>
			<tr>
				<th>ID</th>
				<th class="none">Cliente</th>
				<th class="col-xs-2">Zona</th>
				<th class="col-xs-2">Servicio</th>
				<th class="col-xs-2">Recurso</th>
				<th class="col-xs-2">Unidad Medida</th>
				<th class="col-xs-2">Tercero/Proveedor</th>
				<th class="col-xs-1">Cantidad</th>
				<th class="col-xs-1">Fecha</th>
				<th class="all notFilter" style="max-width: 10px;"></th>
			</tr>
		</thead>
		<tbody>
			@foreach($apuntamientos as $apunta)
		
				<td>{{ $apunta->APUN_ID }}</td>
				<td>{{ $apunta->ordenrecurso->ordenservicio->cliente->CLIE_RAZONSOCIAL }}</td>
				<td>{{ $apunta->ordenrecurso->ordenservicio->zona->ZONA_DESCRIPCION }}</td>
				<td>{{ $apunta->ordenrecurso->ordenservicio->servicio->SERV_DESCRIPCION }}</td>
				<td>{{ $apunta->ordenrecurso->recurso->RECU_DESCRIPCION }}</td>
				<td>{{ $apunta->ordenrecurso->unidadmedida->UNME_DESCRIPCION }}</td>
				<td>{{ $apunta->tercero->TERC_NOMBRE ?? $apunta->proveedor->PROV_NOMBRECOMERCIAL ?? 'ND' }}</td>
				<td class="text-right">{{ numero($apunta->APUN_CANTIDAD, null) }}</td>
				<td>{{ $apunta->APUN_FECHA }}</td>
				<td>
					{{--<a class="btn btn-xs btn-info"
						href="{{ route($route . '.edit', $apunta->APUN_ID) }}" data-tooltip="tooltip"
						title="Editar">
						<i class="fas fa-edit fa-fw" aria-hidden="true"></i>
					</a>--}}

					<button type="button" 
						name="delete"
						class="btn btn-xs btn-danger btn-delete"
						data-toggle="modal"
						data-class="danger"
						data-id="{{ $apunta->APUN_ID }}"
						data-model="{{ str_upperspace(class_basename($apunta)) }}"
						data-descripcion="{{ $apunta->APUN_ID }}"
						data-action="{{ route($route . '.destroy', $apunta->APUN_ID) }}"
						data-target="#pregModalAction"
						data-method="DELETE"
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

	@include('nucleo.ui.modals.modal-withaction')
	@include('nucleo.ui.datatable.datatable')
@endsection
