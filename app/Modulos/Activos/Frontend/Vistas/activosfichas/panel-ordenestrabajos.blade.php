@section('modal_form_ordenestrabajos')
	@include('activos::ordenestrabajos.form-inputs')
@endsection

@section('modal_form_insumos')
	@include('activos::mantenimientosinsumos.form-inputs')
@endsection

@section('modal_form_authorize')
	@include('activos::ordenestrabajos.form-authorize')
@endsection

@section('ordenestrabajos_panel_title')
	Órdenes de Trabajo
	<div class="pull-right">
		<button type="button" 
			name="newOrdenTrabajo"
			class="btn btn-xs btn-primary btn-create"
			data-id="{{ $activoficha->getKey() }}"
			data-tooltip="tooltip"
			data-toggle="modal"
			data-class="primary"
			data-size="lg"
			data-form="ordenestrabajos"
			data-title="Crear Orden de Trabajo"
			data-target="#pregModalAction"
			data-text-btn-ok="Guardar"
			data-action="{{ route('cnfg-activosfijos.ordenestrabajos.store', $activoficha->getKey()) }}"
			data-method="POST"
			data-reload="true"
		>
			<i class="far fa-plus" aria-hidden="true"></i> Nueva Orden de Trabajo
		</button>
	</div>
@endsection

@section('ordenestrabajos_panel_body')
	<table class="table-striped table datatable" id="tabla" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead class="bg-info">
			<tr>
				<th class="col-xs-1" data-width="10%">#</th>
				<th class="col-xs-2 col-lg-1 never">Externo Check</th>
				<th class="col-xs-2 col-lg-1">Tipo</th>
				<th class="col-xs-2 col-lg-1">Fecha Estimada</th>
				<th class="col-xs-4 col-lg-2">Descripción</th>
				<th class="col-xs-2 col-lg-1">Valor</th>
				<th class="col-xs-2 col-lg-1">Fecha Ejecución</th>
				{{-- <th class="col-xs-2 col-lg-1">Responsable</th> --}}
				<th class="col-xs-2 col-lg-1">Estado</th>
				<th class="col-xs-2 col-lg-1 never">Insumos Check</th>
				<th class="col-xs-2 col-lg-1">Insumos</th>
				<th class="col-xs-2 col-lg-1">Fecha Recibido</th>
				<th class="col-xs-2 col-lg-1">Proveedor</th>
				<th class="col-xs-2 col-lg-1">Fecha Tentativa</th>
				<th class="col-xs-2 col-lg-1">Nombre Recibe</th>
				<th class="col-xs-2 col-lg-1">Correo Recibe</th>
				<th class="col-xs-2 col-lg-1">Fecha Real</th>
				<th class="col-xs-2 col-lg-4 none">Observaciones</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-2">Fecha</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody>
			@foreach ($activoficha->ordenestrabajos->sortBy('ORTR_ID') as $ordentrabajo)
			<tr>
				<td class="-ORTR_ID-">{{ $ordentrabajo->id_mask }}</td>
				<td class="-Externo Check-">{{ ($ordentrabajo->ORTR_EXTERNOCHECK) ? 'true' : 'false' }}</td>
				<td class="-Externo-">
					<span class="label label-{{ ($ordentrabajo->ORTR_EXTERNOCHECK) ? 'default' : 'info' }}">
						{{ ($ordentrabajo->ORTR_EXTERNOCHECK) ? 'EXTERNA' : 'INTERNA' }}
					</span>
					@if($ordentrabajo->ORTR_EXTERNOCHECK)
					<!-- carga botón de PDF -->
					<a class="btn btn-small btn-danger btn-xs" href="{{ route('cnfg-activosfijos.ordenestrabajos.build', $ordentrabajo->getKey()) }}" data-tooltip="tooltip"
							title="Imprimir Orden de Trabajo">
							<i class="fas fa-file-pdf" aria-hidden="true"></i>
					</a>
					@endif
				</td>
				<td class="-Fecha Estimada-">{{ $ordentrabajo->ORTR_FECHAESTIMADA }}</td>
				<td class="-Descripción-">{{ $ordentrabajo->ORTR_DESCRIPCION }}</td>
				<td class="-Valor-">{{ '$' . format_number($ordentrabajo->insumos->sum('MAIN_VALORTOTAL')) }}</td>
				<td class="-Fecha Ejecución-">{{ $ordentrabajo->ORTR_FECHAEJECUCION }}</td>
				{{-- <td class="-Responsable-">{{ $ordentrabajo->responsable->TERC_NOMBRE }}</td> --}}
				<td class="-Estado-">
					<span class="label label-{{ $ordentrabajo->class_status }}">
						{{ $ordentrabajo->ORTR_ESTADO }}
					</span>
				</td>
				<td class="-Insumos Check-">{{ $ordentrabajo->ORTR_INSUMOSCHECK ? 'true' : 'false' }}</td>
				<td class="-Insumos-">
					<span class="label label-{{ ($ordentrabajo->ORTR_INSUMOSCHECK) ? 'info' : 'default' }}">
						@if($ordentrabajo->ORTR_INSUMOSCHECK) RECIBIDOS @else SIN RECIBIR @endif
					</span>
				</td>
				<td class="-Fecha Recibido-">{{ $ordentrabajo->ORTR_FECHARECIBIDO }}</td>
				<td class="-Proveedor-">{{ (isset($ordentrabajo->proveedor)) ? $ordentrabajo->proveedor->PROV_NOMBRECOMERCIAL : '' }}</td>
				<td class="-Fecha Tentativa-">{{ $ordentrabajo->ORTR_FECHATENTATIVA }}</td>
				<td class="-Nombre Recibe-">{{ $ordentrabajo->ORTR_NOMBRERECIBE }}</td>
				<td class="-Correo Recibe-">{{ $ordentrabajo->ORTR_CORREORECIBE }}</td>
				<td class="-Fecha Real-">{{ $ordentrabajo->ORTR_FECHAREAL }}</td>
				<td class="-Observaciones-">{{ $ordentrabajo->ORTR_OBSERVACIONES }}</td>
				<td class="">{{ $ordentrabajo->ORTR_CREADOPOR }}</td>
				<td class="">{{ $ordentrabajo->ORTR_FECHACREADO }}</td>
				<td class="">

					@if($ordentrabajo->is_editable || $ordentrabajo->is_approved)
					{{-- Botón Editar --}}
					<button type="button" 
						name="edit"
						class="btn btn-xs btn-info btn-edit"
						data-id="{{ $ordentrabajo->getKey() }}"
						data-tooltip="tooltip"
						data-toggle="modal"
						data-class="info"
						data-size="lg"
						data-form="ordenestrabajos"
						data-title="Editar"
						data-target="#pregModalAction"
						data-text-btn-ok="Guardar"
						data-action="{{ route('cnfg-activosfijos.ordenestrabajos.update', $ordentrabajo->getKey()) }}"
						data-method="PUT"
						data-reload="true"
					>
						<i class="fas fa-edit fa-fw" aria-hidden="true"></i>
					</button>
					@endif

					{{-- carga botón de insumos con datos de compras --}}
					<button type="button" 
						name="insumos"
						class="btn btn-xs btn-primary btn-form btn-insumos"
						data-toggle="modal"
						data-class="primary"
						data-id="{{ $ordentrabajo->getKey() }}"
						data-path="ordenestrabajos/'.$ordentrabajo->getKey().'/mantenimientosinsumos"
						data-form="insumos"
						data-target="#pregModalForm"
						data-tooltip="tooltip"
						data-title="Insumos Necesarios"
						data-compras-enable="{{ ($ordentrabajo->ORTR_ESTADO == 'EN PROCESO' ? 'false' : 'true') }}"
						data-is-editable="{{ ($ordentrabajo->is_editable ? 'true' : 'false') }}"
					>
						<i class="fas fa-list-ol fa-fw" aria-hidden="true"></i>
					</button>

					@rinclude('form-documentos-ordentrabajo')

					{{-- condicion para garantizar que tienen todos los datos de compras llenos --}}
					@if($ordentrabajo->ORTR_ESTADO==='POR AUTORIZAR' && $ordentrabajo->insumos_completos)
					<button type="button" name="authorize"
						class="btn btn-xs btn-success btn-authorize" 
						data-toggle="modal" data-class="success"
						data-id="{{ $ordentrabajo->getKey() }}"
						data-model="{{ str_upperspace(class_basename($ordentrabajo)) }}" 
						data-descripcion="{{ $ordentrabajo->ORTR_DESCRIPCION }}"
						data-form="authorize" 
						data-action="{{ route('cnfg-activosfijos.ordenestrabajos.authorize', $ordentrabajo->getKey()) }}"
						data-target="#pregModalAction" data-tooltip="tooltip" title="Autorizar"
						data-text-btn-ok="Enviar" data-reload="true"
					>
						<i class="fas fa-check fa-fw" aria-hidden="true"></i>
					</button>
					@endif
					
					{{-- carga botón de borrar --}}
					<button type="button" 
						name="deleteMtto"
						class="btn btn-xs btn-danger btn-delete"
						data-toggle="modal"
						data-class="danger"
						data-id="{{ $ordentrabajo->getKey() }}"
						data-model="{{ str_upperspace(class_basename($ordentrabajo)) }}"
						data-descripcion="{{ $ordentrabajo->ORTR_DESCRIPCION }}"
						data-action="{{ route('cnfg-activosfijos.ordenestrabajos.destroy', $ordentrabajo->getKey()) }}"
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
@include('nucleo.ui.panel', ['as' => 'ordenestrabajos', 'header' => true])
