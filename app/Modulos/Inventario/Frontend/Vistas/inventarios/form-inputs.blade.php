<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '12 col-md-4',
		'name' => 'BODE_ID',
		'label' => 'Bodega',
		'data' => $arrBodegas,
		'options' => ['required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '12 col-md-4',
		'name' => 'INVE_TIPOMOVIMIENTO',
		'label' => 'Tipo de Movimiento',
		'data' => $arrTiposMovimientos,
		'options' => ['required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '12 col-md-4',
		'name' => 'PROV_ID',
		'label' => 'Proveedor',
		'data' => $arrProveedores,
		'options' => ['required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '12 col-md-6',
		'name' => 'PROD_ID',
		'label' => 'Insumo / Producto',
		'data' => $arrProductos,
		'options' => ['required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'number',
		'column' => '12 col-md-3',
		'name' => 'INVE_CANTIDAD',
		'label' => 'Cantidad',
		'options' => ['required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'number',
		'column' => '12 col-md-3',
		'name' => 'INVE_VALORTOTAL',
		'label' => 'Valor Total',
		'options' => ['required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'date',
		'column' => '12 col-md-4',
		'name' => 'INVE_FECHAPROCESO',
		'label' => 'Fecha Entrada',
		'options' => ['required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '12 col-md-4',
		'name' => 'TADO_ID',
		'label' => 'Talla',
		'data' => $arrTallas,
		'options' => ['required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '12 col-md-4',
		'name' => 'INVE_ESTADO',
		'label' => 'Estado',
		'data' => ['ACTIVO' => 'ACTIVO', 'INACTIVO' => 'INACTIVO', 'POR CONFIRMAR' => 'POR CONFIRMAR', 'CONFIRMADA' => 'CONFIRMADA', 'RECHAZADA' => 'RECHAZADA'],
		'options' => ['required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'textarea',
		'column' => 12,
		'name' => 'INVE_OBSERVACIONES',
		'label' => 'Observaciones',
		'options' => ['maxlength' => '300'],
	])

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'cnfg-dotacion/inventarios'])

</div>
