<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => 8,
		'name' => 'MENU_LABEL',
		'label' => 'Label',
		'options' => ['maxlength' => '25', 'required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'icon',
		'column' => 3,
		'name' => 'MENU_ICON',
		'label' => 'Ícono',
		'options' => ['maxlength' => '300'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'checkbox',
		'column' => 1,
		'name' => 'MENU_ENABLED',
		'label' => 'Habilitado',
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => 4,
		'name' => 'PERM_ID',
		'label' => 'Permiso',
		'data' => $arrPermisos,
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => 8,
		'name' => 'MENU_URL',
		'label' => 'Destino (URL)',
		'data' => $arrRoutes,
		'allowNew' => true,
		'allowClear' => true,
		'options' => ['maxlength' => '300'],
	])

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'app/menu'])
</div>
