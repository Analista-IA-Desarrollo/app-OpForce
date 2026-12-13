<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => 4,
		'name' => 'TRAM_ID',
		'label' => 'Trámite',
		'data' => $arrTramites,
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => 4,
		'name' => 'TRRA_ID',
		'label' => 'Trámite Radicado',
		'data' => $arrTramitesRadicados,
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => 4,
		'name' => 'TRFA_ID',
		'label' => 'Fase',
		'data' => $arrTramitesFases,
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => 4,
		'name' => 'TRCA_ID',
		'label' => 'Campo',
		'data' => $arrTramitesCampos,
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'name' => 'TRDA_VALOR',
		'label' => 'Valor',
		'options' => ['maxlength' => '1000'],
	])

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
</div>
