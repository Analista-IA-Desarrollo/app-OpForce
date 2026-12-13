<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'column' => '6',
	'name' => 'EMPL_ID',
	'label' => 'Empresa',
	'data' => $arrEmpleadores
])

@include('nucleo.ui.forms.input', [
	'type' => 'select',
	'column' => '6',
	'name' => 'PROV_ID',
	'label' => 'Proveedor',
	'data' => $arrProveedores
])

@include('nucleo.ui.forms.input', [
	'type' => 'number',
	'column' => '6',
	'name' => 'ORCO_VALOR',
	'label' => 'Valor de Compra',
	'options' => ['required'],
])

@include('nucleo.ui.forms.input', [
	'type' => 'textarea',
	'column' => '12',
	'name' => 'ORCO_OBSERVACIONES',
	'label' => 'Observaciones de Compra',
	'options' => ['required'],
])

@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
</div>