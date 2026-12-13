@section('modal_form_tarifas')
	<input type="hidden" 
		name="TATG_ID" id="TATG_ID"
		value="{{ $tarifaGrupo->getKey() }}">

	<x-forms.input 
		type="select" column="12 col-md-6 col-lg-6" 
		name="TATE_TIPOJORNADA" label="Jornada"
		:data="$arrJornadas" req
	/>

	<x-forms.input 
		type="number" column="12 col-md-3" 
		name="TATE_UNIDADES" label="Horas"
		step="1" req
	/>
	<x-forms.input 
		type="currency" column="12 col-md-3" 
		name="TATE_VALORTOTAL" label="Valor Total"
		step="1" req
	/>

	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="TATE_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>
@endsection

@section('tarifas_panel_title')
	Tarifas Empleados
	<div class="pull-right">
		<button type="button" 
			name="newTarifa"
			class="btn btn-xs btn-primary btn-create"
			data-id="{{ $tarifaGrupo->getKey() }}"
			data-tooltip="tooltip"
			data-toggle="modal"
			data-class="primary"
			data-size="lg"
			data-form="tarifas"
			data-title="Crear Tarifa Tercero"
			data-target="#pregModalAction"
			data-text-btn-ok="Guardar"
			data-action="{{ route($route.'.store', ['model'=>'tarifa']) }}"
			data-method="POST"
			data-reload="true">
			<i class="far fa-plus" aria-hidden="true"></i> Nueva Tarifa
		</button>
	</div>
@endsection

@section('tarifas_panel_body')
	<table class="table-striped table datatable" id="tabla_tarifas" data-order="[[ 0, &quot;desc&quot; ]]">
		<thead class="bg-info">
			<tr>
				<th class="col-xs-1" data-width="10%">#</th>
				<th class="col-xs-1">Jornada</th>
				<th class="col-xs-1">Horas</th>
				<th class="col-xs-2">Valor Total</th>
				<th class="col-xs-2">Observaciones</th>
				<th class="col-xs-1">Creado</th>
				<th class="col-xs-2">Fecha</th>
				<th class="col-xs-1 all notFilter"></th>
			</tr>
		</thead>
		<tbody>
			@foreach ($tarifaGrupo->tarifas as $tarifa)
			<tr>
				<td class="-TATE_ID-">{{ $tarifa->TATE_ID }}</td>
				<td class="-Jornada-">{{ $tarifa->jornada }}</td>
				<td class="-Horas-">{{ medida($tarifa->TATE_UNIDADES, 'TATE_UNIDADES') }}</td>
				<td class="-Valor Total-">{{ medida($tarifa->TATE_VALORTOTAL, 'TATE_VALORTOTAL') }}</td>
				<td class="-Observaciones-">{{ $tarifa->TATE_OBSERVACIONES }}</td>
				<td class="">{{ $tarifa->TATE_CREADOPOR }}</td>
				<td class="">{{ $tarifa->TATE_FECHACREADO }}</td>
				<td class="">
					{{-- Botón Editar --}}
					<button type="button" 
						name="edit"
						class="btn btn-xs btn-info btn-edit"
						data-id="{{ $tarifa->getKey() }}"
						data-tooltip="tooltip"
						data-toggle="modal"
						data-class="info"
						data-size="lg"
						data-form="tarifas"
						data-title="Editar"
						data-target="#pregModalAction"
						data-text-btn-ok="Guardar"
						data-action="{{ route($route.'.update', [$tarifa->getKey(), 'model'=>'tarifa']) }}"
						data-method="PUT"
						data-reload="true">
						<i class="fas fa-edit fa-fw" aria-hidden="true"></i>
					</button>

					{{-- carga botón de borrar --}}
					<button type="button" 
						name="delete"
						class="btn btn-xs btn-danger btn-delete"
						data-toggle="modal"
						data-class="danger"
						data-id="{{ $tarifa->getKey() }}"
						data-model="{{ str_upperspace(class_basename($tarifa)) }}"
						data-descripcion="{{ $tarifa->TATE_ID }}"
						data-action="{{ route($route.'.destroy', [$tarifa->getKey(), 'model'=>'tarifa']) }}"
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
@include('nucleo.ui.panel', ['as' => 'tarifas', 'header' => true])
