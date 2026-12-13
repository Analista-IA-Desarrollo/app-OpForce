<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'name' => 'PAGE_DESCRIPCION',
		'label' => 'Descripción',
		'options' => ['maxlength' => '100', 'required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'name' => 'PAGE_VALOR',
		'label' => 'Valor',
		'options' => ['maxlength' => '3000', 'required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'textarea',
		'name' => 'PAGE_OBSERVACIONES',
		'label' => 'Observaciones',
		'options' => ['maxlength' => '300'],
	])

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'app/parametrosgenerales'])

</div>
