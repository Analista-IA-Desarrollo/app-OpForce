@extends('nucleo.layouts.menu')
@section('title', '/ Trámite Radicado')

@section('page_heading')
	<div class="row">
		<span id="titulo">Trámite: {{ $tramiteradicado->tramite->TRAM_NOMBRE }}</span>
		<span id="btns-top" class="pull-right">
			<a class="btn btn-warning" role="button" href="{{ route('workflows.tramitesradicados.index') }}"
				data-tooltip="tooltip" title="Regresar">
				<i class="fas fa-arrow-left" aria-hidden="true"></i>
			</a>
		</span>
	</div>
@endsection

@section('section')
	@include('tramites::tramitesradicados.progressbar_fases')
	@if ($motivoRechazo)
		@include('nucleo.ui.alert', [
			'class' => 'warning',
			'icon' => 'exclamation-triangle',
			'title' =>
				'La fase ' .
				$motivoRechazo->TRFA_ORDEN .
				' fue rechazada el ' .
				datetime($motivoRechazo->TRDA_FECHACREADO, true) .
				':',
			'message' => $motivoRechazo->TRDA_VALOR,
		])
	@endif

	@forelse($arrPanelHistoricoFases as $panel)
		<div class="panel panel-{{ $panel['classPanel'] }}">
			<div class="panel-heading">
				<h3 class="panel-title">
					{{ $panel['tramitefase']->TRFA_ORDEN . ' - ' . $panel['tramitefase']->TRFA_NOMBRE }}
					<small>
						(Inicio: {{ datetime($panel['fechaInicioFase'], true) }} -
						Cierre: {{ datetime($panel['fechaCierre'], true) }})
						ANS: {{ datetime($panel['fechaAns'], true) . ' (' . $panel['diffFecha'] * 100 }}%)
					</small>
				</h3>
			</div>
			<div class="panel-body">
				@foreach ($panel['datos'] as $dato)
					@if ($dato->tramitecampo->TRCA_TYPE == 'file')
						@section('input_label_' . $dato->tramitecampo->TRCA_ID)
							<span class="pull-right">
								<a href="{{ route('workflows.tramitesdatos.downloadFile', [$dato->TRDA_ID]) }}" class="btn btn-xs btn-success"
									role="button" target="_blank">
									<i class="fas fa-file-download fa-fw" aria-hidden="true"></i> Descargar
								</a>
							</span>
						@endsection
					@endif
					@include('nucleo.ui.forms.input', [
						'type' => 'text',
						'column' => $dato->tramitecampo->TRCA_SIZE,
						'name' => $dato->tramitecampo->TRCA_ID,
						'label' => $dato->tramitecampo->TRCA_LABEL,
						'value' => $dato->TRDA_VALOR,
						'options' => ['readonly'],
					])
				@endforeach
			</div>
		</div>
	@empty
		<div class="alert alert-info" role="alert">
			<h4 class="alert-heading"> <b>¡Información!</b></h4>
			<p>El trámite se encuentra en gestión</p>
		</div>
	@endforelse
@endsection
