<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '12 col-sm-6 col-lg-8',
		'name' => 'TRAM_NOMBRE',
		'label' => 'Nombre del Trámite',
		'options' => ['maxlength' => '100', 'required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '12 col-sm-6 col-lg-4',
		'name' => 'TRAM_AREA',
		'label' => 'Área Asociada',
		'options' => ['maxlength' => '100', 'required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'name' => 'roles',
		'label' => 'Roles',
		'data' => $arrRoles,
		'multiple' => true,
	])

	<x-forms.input type="text" column="12" 
		name="TRAM_CORREOSNOTIFICACION" label="Correos Notificación"
		textHelp="Lista de correos separada por comas para enviar notificación cuando cada trámite radicado finalice."
		maxlength="600" />

	@include('nucleo.ui.forms.input', [
		'type' => 'textarea',
		'column' => '12 col-md-6 col-lg-6',
		'name' => 'TRAM_DESCRIPCION',
		'label' => 'Descripción',
		'options' => ['maxlength' => '300', 'required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'textarea',
		'column' => '12 col-md-6 col-lg-6',
		'name' => 'TRAM_OBSERVACIONES',
		'label' => 'Observaciones',
		'options' => ['maxlength' => '300'],
	])

	{{-- 	@if (isset($tramite))
	<div class="col-xs-12">
		<div class="panel panel-default form-group">
			<div class="panel-body">
				<ul class="nav nav-tabs" role="tablist">
					@foreach ($tramite->tramitesfases as $fase)
					<li role="presentation" class="{{$loop->first ? 'active' : ''}}">
						<a href="#fase_{{$fase->TRFA_ID}}" aria-controls="home" role="tab" data-toggle="tab">{{$fase->TRFA_NOMBRE}}</a>
					</li>
					@endforeach
				</ul>

				<div class="tab-content">
					@foreach ($tramite->tramitesfases as $fase)
					<div role="tabpanel" class="tab-pane {{$loop->first ? 'active' : ''}}" id="fase_{{$fase->TRFA_ID}}">
						{{ Form::model($fase, ['route' => [$route.'.update', $fase->TRFA_ID ], 'method' => 'PUT', 'class' => 'form-horizontal' ]) }}
							@include('tramites::tramitesfases.form-inputs')
						{{ Form::close() }}
					</div>
					@endforeach
				</div>
			</div>
		</div>
	</div>
	@endif --}}

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
</div>
