@include('nucleo.ui.forms.input', [
	'type' => 'text',
	'column' => 4,
	'name' => 'username',
	'label' => 'Usuario',
	'textHelp' => 'Define el nombre con el cual será identificado el usuario en el sistema.',
	'options' => [
		'maxlength' => '20',
		'autocomplete' => 'off',
		current_route_action() == 'edit' ? 'readonly' : '',
		'required'
	],
])

@include('nucleo.ui.forms.input', [
	'type' => 'text',
	'column' => 8,
	'name' => 'name',
	'label' => 'Nombre',
	'options' => ['maxlength' => '100', 'required'],
])

@include('nucleo.ui.forms.input', [
	'type' => 'number',
	'column' => 4,
	'name' => 'cedula',
	'label' => 'Cédula',
	'options' => ['size' => '999999999999999', 'required'],
])

@include('nucleo.ui.forms.input', [
	'type' => 'email',
	'column' => 8,
	'name' => 'email',
	'label' => 'Correo electrónico',
	'options' => ['required'],
])

@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'name' => 'roles',
	'label' => 'Roles',
	'data' => $arrRoles,
	'multiple' => true,
	'textHelp' => 'Con Ctrl presionado no se cierra la lista.',
])

@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'name' => 'empleadores',
	'label' => 'Empleadores',
	'data' => $arrEmpleadores,
	'multiple' => true,
	'textHelp' => 'Asigna al menos una empresa a los usuarios que no sean administradores. Admin y owner ven todas automáticamente.',
])

@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'name' => 'gerencias',
	'label' => 'Gerencias',
	'data' => $arrGerencias,
	'multiple' => true,
	'textHelp' => 'Con Ctrl presionado no se cierra la lista.',
])