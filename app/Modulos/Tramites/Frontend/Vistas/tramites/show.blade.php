@extends('nucleo.layouts.menu')
@section('title', '/ Trámite '.$tramite->getKey())

@section('page_heading')
	<div class="row">
		<span id="titulo">{{ $tramite->TRAM_NOMBRE }}</span>
		<span id="btns-top" class="pull-right">
			<a class='btn btn-warning' role='button' href="{{ route($route . '.index') }}" data-tooltip="tooltip" title="Regresar">
				<i class="fas fa-arrow-left" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@push('scripts')
	<script type="text/javascript"></script>
@endpush

@section('section')

	<div class="row">
		<div class="col-xs-12 col-md-6">
			<ul class="list-group">
				@include('nucleo.ui.list-group-item', [
					'label' => 'Descripción',
					'value' => $tramite->TRAM_DESCRIPCION,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Área',
					'value' => $tramite->TRAM_AREA,
				])
			</ul>
		</div>
		<div class="col-xs-12 col-md-6">
			<ul class="list-group">
				@include('nucleo.ui.list-group-item', [
					'label' => 'Fecha Creación',
					'value' => $tramite->TRAM_FECHACREADO,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Creado Por',
					'value' => $tramite->TRAM_CREADOPOR,
				])
			</ul>
		</div>
	</div>

	@section('fases_panel_title')
		Fases
		<span class="pull-right">
			{{-- Botón Crear --}}
			{{ html()->button('<i class="fas fa-plus" aria-hidden="true"></i> Nueva Fase')
				->name('newFase')
				->class('btn btn-xs btn-primary btn-create')
				->attribute('data-id', $tramite->TRAM_ID)
				->attribute('data-tooltip', 'tooltip')
				->attribute('data-toggle', 'modal')
				->attribute('data-class', 'primary')
				->attribute('data-form', 'fases')
				->attribute('data-title', 'Nueva Fase')
				->attribute('data-target', '#pregModalAction')
				->attribute('data-text-btn-ok', 'Guardar')
				->attribute('data-action', route($routeFase . '.store', $tramite->getKey()))
				->attribute('data-method', 'POST')
				->attribute('data-reload', 'true')
			}}
		</span>
	@endsection
	@section('fases_panel_body')
		<table class="table table-striped" id="tbFases" data-order="[[ 3, &quot;asc&quot; ]]">
			<thead class="bg-info">
				<tr>
					<th class="col-xs-1">ID</th>
					<th class="col-xs-6 text-center">Nombre</th>
					<th class="col-xs-1 text-center">Prerequisito?</th>
					<th class="col-xs-3 text-center">Prerrequisito</th>
					<th class="col-xs-1 text-center">Autorización?</th>
					<th class="col-xs-1 text-center">Rol</th>
					<th class="col-xs-1 text-center">Orden</th>
					<th class="col-xs-1 text-center">ANS</th>
					<th class="col-xs-1 text-center hidden">Descripción</th>
					<th class="col-xs-1 text-center hidden">Observaciones</th>
					<th class="col-xs-1 all notFilter"></th>
				</tr>
			</thead>
			<tbody>
				@foreach ($tramite->tramitesfases as $fase)
					<tr>
						<td class="">{{ $fase->getKey() }}</td>
						<td class="-Nombre Fase-">{{ $fase->TRFA_NOMBRE }}</td>
						<td class="-¿Tiene Prerrequisito?- text-center">{{ $fase->TRFA_REQPREREQUISITO }}</td>
						<td class="-Prerrequisito- text-center">{{ $fase->prerequisito->TRFA_NOMBRE ?? null }}</td>
						<td class="-¿Req. Autorización?- text-center">{{ $fase->TRFA_REQAUTORIZACION }}</td>
						<td class="-Rol- text-center">{{ $fase->role->display_name ?? null }}</td>
						<td class="-Orden- text-center">{{ $fase->TRFA_ORDEN }}</td>
						<td class="-ANS- text-center">{{ medida($fase->TRFA_ANSDIAS, 'TRFA_ANSDIAS') }}</td>
						<td class="-Descripción- text-center hidden">{{ $fase->TRFA_DESCRIPCION }}</td>
						<td class="-Observaciones- text-center hidden">{{ $fase->TRFA_OBSERVACIONES }}</td>
						<td class="">
							{{-- Botón Editar --}}
							{{ html()->button('<i class="fas fa-edit fa-fw" aria-hidden="true"></i>')
								->name('edit')
								->class('btn btn-xs btn-info btn-edit')
								->attribute('data-id', $fase->getKey())
								->attribute('data-tooltip', 'tooltip')
								->attribute('data-toggle', 'modal')
								->attribute('data-class', 'info')
								->attribute('data-form', 'fases')
								->attribute('data-title', 'Editar')
								->attribute('data-target', '#pregModalAction')
								->attribute('data-text-btn-ok', 'Guardar')
								->attribute('data-action', route($routeFase . '.update', $fase->getKey()))
								->attribute('data-method', 'PUT')
								->attribute('data-reload', 'true')
							}}

							{{-- Botón Campos --}}
							{{ html()->button('<i class="far fa-comment-dots fa-fw" aria-hidden="true"></i>')
								->name('tramitescampos')
								->class('btn btn-xs btn-success btn-form btn-tramitescampos')
								->attribute('data-toggle', 'modal')
								->attribute('data-class', 'success')
								->attribute('data-id', $fase->getKey())
								->attribute('data-path', 'fase/' . $fase->getKey() . '/campos')
								->attribute('data-form', 'tramitescampos')
								->attribute('data-target', '#pregModalForm')
								->attribute('data-tooltip', 'tooltip')
								->attribute('data-title', 'Campos')
							}}

							{{-- Botón Borrar --}}
							{{ html()->button('<i class="far fa-trash-can fa-fw" aria-hidden="true"></i>')
								->name('deleteFase')
								->class('btn btn-xs btn-danger btn-delete')
								->attribute('data-toggle', 'modal')
								->attribute('data-class', 'danger')
								->attribute('data-id', $fase->getKey())
								->attribute('data-model', str_upperspace(class_basename($fase)))
								->attribute('data-descripcion', $fase->TRFA_NOMBRE)
								->attribute('data-action', route($routeFase . '.destroy', $fase->getKey()))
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
	@include('nucleo.ui.panel', ['as' => 'fases', 'header' => true])

@endsection

{{-- @rinclude('show-modales') --}}

@include('nucleo.ui.lib.datatable')

@section('modal_form_fases')
	@include('tramites::tramitesfases.form-inputs')
@endsection

@section('modal_form_tramitescampos')
	@include('tramites::tramitescampos.form-inputs')
@endsection

@include('nucleo.ui.modals.modal-form', ['forms' => ['fases', 'tramitescampos'],
	'fullscreen' => false,
	'ajax' => true,
])
