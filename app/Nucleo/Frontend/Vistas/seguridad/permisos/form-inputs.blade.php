<div class='col-row col-xs-12 col-xs-offset-0 col-md-10 col-md-offset-1'>

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '4',
		'name' => 'name',
		'label' => 'Nombre clave',
		'options' => [
			'maxlength' => '50',
			current_route_action() == 'edit' ? 'readonly' : '',
		],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '8',
		'name' => 'display_name',
		'label' => 'Nombre para mostrar',
		'options' => ['maxlength' => '50'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'name' => 'roles',
		'label' => 'Roles',
		'data' => $arrRoles,
		'multiple' => true,
		'options' => [
			'data-close-on-select' => 'false',
		],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'textarea',
		'name' => 'description',
		'label' => 'Descripción',
		'size' => '20x5',
		'options' => ['maxlength' => '600', 'required'],
	])

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'auth/permisos'])
</div>
