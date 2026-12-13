<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'name' => 'PRCA_DESCRIPCION',
		'label' => 'Descripción',
		'options' => ['maxlength' => '50', 'required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'icon',
		'column' => 3,
		'name' => 'PRCA_ICON',
		'label' => 'Ícono',
		'options' => ['required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'color',
		'column' => 2,
		'name' => 'PRCA_COLOR',
		'label' => 'Color',
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'checkbox',
		'column' => 2,
		'name' => 'PRCA_MANEJASTOCK',
		'label' => '¿Maneja Stock?',
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'checkbox',
		'column' => 5,
		'name' => 'PRCA_PERMITESALIDAS',
		'label' => '¿Permite Salidas a Supervisores?',
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'textarea',
		'name' => 'PRCA_OBSERVACIONES',
		'label' => 'Observaciones',
		'options' => ['maxlength' => '300'],
	])

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'cnfg-dotacion/productoscategorias'])

</div>
