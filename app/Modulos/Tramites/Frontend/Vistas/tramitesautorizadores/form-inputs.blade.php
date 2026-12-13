<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => 6,
		'name' => 'TRFA_ID',
		'label' => 'Fase Trámite',
		'data' => $arrFasesTramites,
		'options' => ['required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => 12,
		'name' => 'TERC_ID',
		'label' => 'Aprobador',
		'data' => $arrTerceros,
		'options' => ['required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'textarea',
		'name' => 'TRAU_OBSERVACIONES',
		'label' => 'Observaciones',
		'options' => ['maxlength' => '300'],
	])

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
