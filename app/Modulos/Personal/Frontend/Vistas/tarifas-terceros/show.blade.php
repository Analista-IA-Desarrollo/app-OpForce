@extends('nucleo.layouts.menu')
@section('title', '/ Tarifa Empleado Grupo '.$tarifaGrupo->TATG_CODIGO)

@section('page_heading')
	<div class="row">
		<span id="titulo">
			Tarifa Empleado Grupo {{ $tarifaGrupo->TATG_CODIGO }}
		</span>
		<span class="label label-{{ $tarifaGrupo->TATG_ACTIVO ? 'primary' : 'danger' }}" style="font-size: 20px; top: 14px; position: absolute; margin-left: 10px;">
			{{ $tarifaGrupo->TATG_ACTIVO ? 'ACTIVO' : 'INACTIVO' }}
		</span>
	</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-warning" role="button" href="{{ route('cnfg-organizacionales.tarifasterceros.index') }}" data-tooltip="tooltip"
				title="Regresar">
				<i class="fas fa-arrow-left fa-fw" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')
	<div class="row">
		<div class="col-row col-xs-12 col-md-12">
			<ul class="list-group">
				@include('nucleo.ui.list-group-item', [
					'label' => 'Observaciones',
					'value' => $tarifaGrupo->TATG_OBSERVACIONES,
				])
			</ul>
		</div>
	</div>

	@rinclude('panel-tarifasclientes')
	@rinclude('panel-tarifas')

	@include('nucleo.ui.modals.modal-form', [
		'fullscreen' => false,
		'forms' => ['tarifasclientes', 'tarifas'],
	])
@endsection

@include('nucleo.ui.datatable.datatable')
