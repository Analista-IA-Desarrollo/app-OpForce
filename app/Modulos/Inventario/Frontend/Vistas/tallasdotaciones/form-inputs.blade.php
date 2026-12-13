<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<div class="row">
		@include('nucleo.ui.forms.input', [
			'type' => 'text',
			'column' => 4,
			'name' => 'TADO_NOMBRE',
			'label' => 'Nombre / Descripción',
			'options' => ['maxlength' => '10'],
		])
	</div>

	<div class="row">
		@include('nucleo.ui.forms.input', [
			'type' => 'textarea',
			'column' => 8,
			'name' => 'TADO_OBSERVACIONES',
			'label' => 'Observaciones',
			'options' => ['maxlength' => '300'],
		])
	</div>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
