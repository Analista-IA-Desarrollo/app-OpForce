<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '4',
		'name' => 'REPO_NAME',
		'label' => 'Nombre clave',
		'options' => [
			'maxlength' => '100',
			current_route_action() == 'edit' ? 'readonly' : '',
		],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 8,
		'name' => 'REPO_TITLE',
		'label' => 'Título',
		'options' => [
			'maxlength' => '200',
			'required',
		],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '12',
		'name' => 'REPO_CONTROLLER',
		'label' => 'Controller',
		'options' => [
			'maxlength' => '100',
			current_route_action() == 'edit' ? 'readonly' : '',
		],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '6 col-md-3',
		'name' => 'REPO_TAG',
		'label' => 'Etiqueta',
		'data' => $arrTags,
		'allowNew' => true,
		'allowClear' => true,
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '6 col-md-3',
		'name' => 'REPO_CHART_COLUMN',
		'label' => 'Columna gráfico',
		'options' => [
			'maxlength' => '50',
		],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'checkbox',
		'column' => '6 col-md-3',
		'name' => 'REPO_FILTERREQUIRED',
		'label' => 'Filtro obligatorio',
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'checkbox',
		'column' => '6 col-md-3',
		'name' => 'REPO_ENABLE',
		'label' => 'Habilitado',
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'name' => 'roles',
		'label' => 'Roles',
		'data' => $arrRoles,
		'multiple' => true,
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'textarea',
		'name' => 'REPO_OBSERVACIONES',
		'label' => 'Descripción',
		'size' => '20x5',
		'options' => ['maxlength' => '300', 'required'],
	])

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
