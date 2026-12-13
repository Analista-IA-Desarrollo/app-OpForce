@extends('nucleo.layouts.menu')
@section('title', '/ Detalle Ficha Activo')

@section('page_heading')
	<div class="row">
		<span id="titulo">Ficha Activo No. {{ str_pad($activoficha->ACFI_ID, 6, '0', STR_PAD_LEFT) }}</span>
		<span id="btns-top" class="pull-right">
			@rinclude('form-documentos-activoficha')
			<a class="btn btn-warning" role="button" href="{{ route('cnfg-activosfijos.activosfichas.index') }}" data-tooltip="tooltip"
				title="Regresar">
				<i class="fas fa-arrow-left fa-fw" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')
	<div class="row">
		<div class="col-row col-xs-12 col-md-6">
			<ul class="list-group">
				@include('nucleo.ui.list-group-item', [
					'label' => 'Empresa',
					'value' => $activoficha->empleador?->EMPL_RAZONSOCIAL,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Fecha Creación',
					'value' => $activoficha->ACFI_FECHACREADO,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Creado Por',
					'value' => $activoficha->ACFI_CREADOPOR,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Responsable',
					'value' => $activoficha->responsable?->TERC_NOMBRE ?? 'Disponible (sin responsable)',
				])
			</ul>
		</div>
		<div class="col-row col-xs-12 col-md-6">
			<ul class="list-group">
				@include('nucleo.ui.list-group-item', [
					'label' => 'Descripción',
					'value' => $activoficha->ACFI_DESCRIPCION,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Fecha Compra',
					'value' => $activoficha->ACFI_FECHACOMPRA,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Fecha Último Mtto',
					'value' => $activoficha->ACFI_FECHAULTIMOMTTO,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Fecha Siguiente Mtto',
					'value' => $activoficha->ACFI_FECHASIGUIENTEMTTO,
				])
			</ul>
		</div>
	</div>

	@rinclude('panel-ordenestrabajos')
	
	@rinclude('panel-ordenescompras')

	@include('nucleo.ui.modals.modal-form', [
		'fullscreen' => false,
		'forms' => ['documentos_activoficha', 'documentos_ordentrabajo', 'ordenestrabajos', 'insumos', 'authorize'],
	])

@endsection

@include('nucleo.ui.datatable.datatable')
