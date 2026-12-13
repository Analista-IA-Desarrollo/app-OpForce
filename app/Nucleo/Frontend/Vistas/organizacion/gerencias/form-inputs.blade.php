<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'name' => 'GERE_DESCRIPCION',
		'label' => 'Descripción',
		'options' => ['maxlength' => '100', 'required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'name' => 'empleadores',
		'label' => 'Empleadores',
		'data' => $arrEmpleadores,
		'multiple' => true,
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'textarea',
		'name' => 'GERE_OBSERVACIONES',
		'label' => 'Observaciones',
		'options' => ['maxlength' => '300'],
	])

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'cnfg-organizacionales/gerencias'])
</div>
