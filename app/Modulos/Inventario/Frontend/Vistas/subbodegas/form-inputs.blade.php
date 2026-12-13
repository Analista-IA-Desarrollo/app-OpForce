<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
		@include('nucleo.ui.forms.input', [
			'type' => 'text',
			'column' => 6,
			'name' => 'SUBB_NOMBRE',
			'label' => 'Nombre',
			'options' => ['maxlength' => '100', 'required'],
		])

		@include('nucleo.ui.forms.input', [
			'type' => 'select',
			'column' => 6,
			'name' => 'BODE_ID',
			'label' => 'Bodega',
			'data' => $arrBodegas,
			'options' => ['required'],
		])

		@include('nucleo.ui.forms.input', [
			'type' => 'textarea',
			'column' => 12,
			'name' => 'SUBB_OBSERVACIONES',
			'label' => 'Observaciones',
			'options' => ['maxlength' => '300'],
		])

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'cnfg-dotacion/subbodegas'])

</div>
