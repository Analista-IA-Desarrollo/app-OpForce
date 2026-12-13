@extends('nucleo.layouts.menu')
@section('title', '/ Detalle Orden de Servicio')

@section('page_heading')
	<div class="row">
		<span id="titulo">
			Orden de Servicio No. {{ str_pad($ordenServicio->ORSE_ID, 6, '0', STR_PAD_LEFT) }}
		</span>
		<span class="label label-{{ $ordenServicio->class_status }}" style="font-size: 20px; top: 14px; position: absolute; margin-left: 10px;">
			{{ $ordenServicio->text_status }} -
			{{ $ordenServicio->avance_pctg }}
		</span>
	</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-warning" role="button" href="{{ route('gestion-negocio.ordenesservicios.index') }}" data-tooltip="tooltip"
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
					'label' => 'Fecha Solicitud',
					'value' => $ordenServicio->ORSE_FECHASOLICITUD,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Cliente',
					'value' => $ordenServicio->cliente->CLIE_RAZONSOCIAL,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Zona',
					'value' => $ordenServicio->zona->ZONA_DESCRIPCION,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Responsable',
					'value' => $ordenServicio->responsable->TERC_NOMBRE,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Contrato',
					'value' => ($ordenServicio->contrato) ? $ordenServicio->contrato->CLCO_CODIGO : '',
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Observaciones',
					'value' => ($ordenServicio->ORSE_OBSERVACIONES) ? $ordenServicio->ORSE_OBSERVACIONES : '',
				])
			</ul>
		</div>
		<div class="col-row col-xs-12 col-md-6">
			<ul class="list-group">
				@include('nucleo.ui.list-group-item', [
					'label' => 'Descripción',
					'value' => $ordenServicio->ORSE_DESCRIPCION,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Servicio',
					'value' => $ordenServicio->servicio->SERV_DESCRIPCION,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Fecha Cumplimiento',
					'value' => $ordenServicio->ORSE_FECHACUMPLIMIENTO,
				])
				@include('nucleo.ui.list-group-item', [
					'label' => 'Fecha Cierre',
					'value' => $ordenServicio->ORSE_FECHACIERRE,
				])
			</ul>
		</div>
	</div>

	@if(count($arrTarifasRecursos) == 0)
		<div class="alert alert-danger" role="alert">
			<h4 class="alert-heading"> <b>¡Atención!</b></h4>
			<p>
				No existe ninguna tarifa configurada para la combinación definida en la O.S, por favor primero realice la definición de tarifas para continuar con el proceso.
			</p>
		</div>
	@endif

	@rinclude('panel-ordenesrecursos')
	@rinclude('panel-ordenesplaneaciones')
	@rinclude('panel-ordenesapuntamientos')
	@rinclude('panel-ordenesanotaciones')

	@include('nucleo.ui.modals.modal-form', [
		'fullscreen' => false,
		'forms' => ['ordenesrecursos', 'ordenesanotaciones', 'ordenesplaneaciones'],
	])
@endsection

@include('nucleo.ui.datatable.datatable')
