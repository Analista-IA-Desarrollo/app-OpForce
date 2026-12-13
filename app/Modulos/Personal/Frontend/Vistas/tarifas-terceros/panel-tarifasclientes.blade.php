@section('modal_form_tarifasclientes')
	<input type="hidden" 
		name="TATG_ID" id="TATG_ID"
		value="{{ $tarifaGrupo->getKey() }}">

	<x-forms.input 
		type="select" column="12 col-md-6 col-lg-6" 
		name="CLIE_ID" label="Cliente"
		:data="$arrClientes" req
	/>

	<x-forms.input 
		type="select" column="12 col-md-5 col-lg-5" 
		name="CLCO_ID" label="Contrato"
		textHelp="Si no se define un contrato, se utilizará la tarifa global del cliente."
		:dependiente="[
			'model' => 'ClienteContrato',
			'selectPadre' => 'CLIE_ID',
			'nombreBusqueda' => 'CLCO_CODIGO',
		]"
	/>

	<x-forms.input 
		type="checkbox" column="12 col-md-1 col-lg-1" 
		name="TATC_ACTIVO" label="Activo"
	/>

	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="TATC_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>
@endsection

@section('tarifasclientes_panel_title')
	Clientes / Contratos
	<div class="pull-right">
		<button type="button" 
			name="newTarifaCliente"
			class="btn btn-xs btn-primary btn-create"
			data-id="{{ $tarifaGrupo->getKey() }}"
			data-tooltip="tooltip"
			data-toggle="modal"
			data-class="primary"
			data-size="lg"
			data-form="tarifasclientes"
			data-title="Crear Cliente Tarifa"
			data-target="#pregModalAction"
			data-text-btn-ok="Guardar"
			data-action="{{ route($route.'.store', ['model'=>'cliente']) }}"
			data-method="POST"
			data-reload="true">
			<i class="far fa-plus" aria-hidden="true"></i> Nuevo Cliente Tarifa
		</button>

	</div>
@endsection

@section('tarifasclientes_panel_body')
	<table class="table-striped table datatable" id="tabla_tarifasclientes" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead class="bg-info">
			<tr>
				<th class="col-xs-1">#</th>
				<th class="col-xs-4">Cliente</th>
				<th class="col-xs-1">Contrato</th>
				<th class="col-xs-1">Activo</th>
				<th class="col-xs-1">Observaciones</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-2">Fecha</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody>
			@foreach ($tarifaGrupo->tarifasclientes as $tarifaCliente)
			<tr>
				<td class="-TATG_ID-">{{ $tarifaCliente->TATG_ID }}</td>
				<td class="-Cliente-">{{ $tarifaCliente->cliente->CLIE_NOMBRECOMERCIAL }}</td>
				<td class="-Contrato-">{{ ($tarifaCliente->contrato) ? $tarifaCliente->contrato->CLCO_CODIGO : '' }}</td>
				<td class="-Activo-">{{ $tarifaCliente->TATC_ACTIVO ? 'SI' : 'NO' }}</td>
				<td class="-Observaciones-">{{ $tarifaCliente->TATC_OBSERVACIONES }}</td>
				<td class="">{{ $tarifaCliente->TATC_CREADOPOR }}</td>
				<td class="">{{ $tarifaCliente->TATC_FECHACREADO }}</td>
				<td class="">
					<!-- Botón Editar -->
					<button type="button" name="edit"
						class="btn btn-xs btn-info btn-edit"
						data-id="{{ $tarifaCliente->getKey() }}"
						data-tooltip="tooltip"
						data-toggle="modal"
						data-class="info"
						data-size="lg"
						data-form="tarifasclientes"
						data-title="Editar"
						data-target="#pregModalAction"
						data-text-btn-ok="Guardar"
						data-action="{{ route($route.'.update', [$tarifaCliente->getKey(), 'model'=>'cliente']) }}"
						data-method="PUT"
						data-reload="true">
						<i class="fas fa-edit fa-fw" aria-hidden="true"></i>
					</button>


					<!-- carga botón de borrar -->
					<button type="button" name="delete"
						class="btn btn-xs btn-danger btn-delete"
						data-toggle="modal"
						data-class="danger"
						data-id="{{ $tarifaCliente->getKey() }}"
						data-model="{{ str_upperspace(class_basename($tarifaCliente)) }}"
						data-descripcion="{{ $tarifaCliente->TATC_ID }}"
						data-action="{{ route($route.'.destroy', [$tarifaCliente->getKey(), 'model'=>'cliente']) }}"
						data-target="#pregModalAction"
						data-method="DELETE"
						data-tooltip="tooltip"
						title="Borrar"
						data-reload="true">
						<i class="far fa-trash-can fa-fw" aria-hidden="true"></i>
					</button>

				</td>
			</tr>
			@endforeach
		</tbody>
	</table>
@endsection
@include('nucleo.ui.panel', ['as' => 'tarifasclientes', 'header' => true])
