@extends('nucleo.layouts.menu')
@section('title', '/ Detalle Trámite')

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

	{{ html()->form('POST')->route('workflows.tramitesdatos.store')->class('form-horizontal')->acceptsFiles()->open() }}

	@if (!$tramiteisended)
		@if (count($tramitescampos) > 0)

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

			{{ html()->hidden('TRAM_ID', $tramitescampos->first()->TRAM_ID) }}
			{{ html()->hidden('TRRA_ID', $id) }}
			{{ html()->hidden('TRFA_ID', $tramitescampos->first()->TRFA_ID) }}
			
			@foreach ($tramitescampos as $campo)
				@if ($campo->TRCA_TYPE == 'number')
					@include('nucleo.ui.forms.input', [
						'type' => 'number',
						'column' => $campo->TRCA_SIZE,
						'name' => $campo->TRCA_ID,
						'label' => $campo->TRCA_LABEL,
						'textHelp' => $campo->TRCA_DESCRIPTION,
						'options' => ['maxlength' => $campo->TRCA_LENGTH, $campo->TRCA_REQUIRED == 'SI' ? 'required' : ''],
					])
				@elseif($campo->TRCA_TYPE == 'text')
					@include('nucleo.ui.forms.input', [
						'type' => 'text',
						'column' => $campo->TRCA_SIZE,
						'name' => $campo->TRCA_ID,
						'label' => $campo->TRCA_LABEL,
						'textHelp' => $campo->TRCA_DESCRIPTION,
						'options' => ['maxlength' => $campo->TRCA_LENGTH, $campo->TRCA_REQUIRED == 'SI' ? 'required' : ''],
					])
				@elseif($campo->TRCA_TYPE == 'textarea')
					@include('nucleo.ui.forms.input', [
						'type' => 'textarea',
						'column' => $campo->TRCA_SIZE,
						'name' => $campo->TRCA_ID,
						'label' => $campo->TRCA_LABEL,
						'textHelp' => $campo->TRCA_DESCRIPTION,
						'options' => ['maxlength' => $campo->TRCA_LENGTH, $campo->TRCA_REQUIRED == 'SI' ? 'required' : ''],
					])
				@elseif($campo->TRCA_TYPE == 'select' && $campo->TRCA_ISDATASTATIC == 'SI')
					@include('nucleo.ui.forms.input', [
						'type' => 'select',
						'column' => $campo->TRCA_SIZE,
						'name' => $campo->TRCA_ID,
						'label' => $campo->TRCA_LABEL,
						'textHelp' => $campo->TRCA_DESCRIPTION,
						'data' => makeTextToArrayCombine($campo->TRCA_DATASTATIC, ','),
						'options' => [$campo->TRCA_REQUIRED == 'SI' ? 'required' : ''],
					])
				@elseif($campo->TRCA_TYPE == 'date')
					@include('nucleo.ui.forms.input', [
						'type' => 'date',
						'column' => $campo->TRCA_SIZE,
						'name' => $campo->TRCA_ID,
						'label' => $campo->TRCA_LABEL,
						'textHelp' => $campo->TRCA_DESCRIPTION,
						'options' => ['maxlength' => $campo->TRCA_LENGTH, $campo->TRCA_REQUIRED == 'SI' ? 'required' : ''],
					])
				@elseif($campo->TRCA_TYPE == 'file')
					@include('nucleo.ui.forms.input', [
						'type' => 'file',
						'column' => $campo->TRCA_SIZE,
						'name' => $campo->TRCA_ID,
						'label' => $campo->TRCA_LABEL,
						'textHelp' => $campo->TRCA_DESCRIPTION,
						'options' => ['accept' => '.pdf', $campo->TRCA_REQUIRED == 'SI' ? 'required' : ''],
					])
				@endif
			@endforeach

			<!-- Botones -->
			@include('nucleo.ui.forms.buttons', ['reset' => false, 'url' => false])
		@else
			@include('nucleo.ui.alert', [
				'class' => 'warning',
				'icon' => 'exclamation-triangle',
				'title' => '¡Atención!',
				'message' =>
					'Esta fase del trámite requiere la aprobación especifica únicamente de los usuarios autorizados, por tal motivo no puede ser autorizada por personas diferentes a las definidas en la configuración del trámite.',
				'foot' =>
					'El sistema realiza las validaciones pertinentes para garantizar el proceso de autorizaciones en cada una de las fases del trámite.',
			])
		@endif
	@else
		@include('nucleo.ui.alert', [
			'class' => 'success',
			'icon' => 'info-circle',
			'title' => '¡Información!',
			'message' =>
				'El trámite radicado No. ' .
				$id .
				' se encuentra FINALIZADO. Esto quiere decir que ya surtió todo el proceso para el cual estaba definido.',
			'foot' => 'Para iniciar un nuevo trámite diríjase al formulario de nuevas solicitudes.',
		])

		<ul class="list-group">
			@foreach ($fasesended as $faseended)
				@include('nucleo.ui.list-group-item', [
					'label' => 'Fase',
					'value' => $faseended->TRFA_NOMBRE . ' - Creado por: ' . $faseended->TRDA_CREADOPOR,
				])
			@endforeach
		</ul>
	@endif
	{{ html()->form()->close() }}
@endsection
