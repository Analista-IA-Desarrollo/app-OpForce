<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '12 col-md-6',
		'name' => 'TURN_DESCRIPCION',
		'label' => 'Descripción',
		'options' => ['maxlength' => '100', 'required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '12 col-md-3',
		'name' => 'TURN_CODIGO',
		'label' => 'Código',
		'options' => ['maxlength' => '10', 'required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'color',
		'column' => '12 col-md-3',
		'name' => 'TURN_COLOR',
		'label' => 'Color',
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'time',
		'column' => 6,
		'name' => 'TURN_HORAINICIOPI',
		'label' => 'Hora Inicial Primer Intervalo',
		'options' => ['required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'time',
		'column' => 6,
		'name' => 'TURN_HORAFINALPI',
		'label' => 'Hora Final Primer Intervalo',
		'options' => ['required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'time',
		'column' => 6,
		'name' => 'TURN_HORAINICIOSI',
		'label' => 'Hora Inicial Segundo Intervalo',
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'time',
		'column' => 6,
		'name' => 'TURN_HORAFINALSI',
		'label' => 'Hora Final Segundo Intervalo',
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'time',
		'column' => 6,
		'name' => 'TURN_HORAINICIOTI',
		'label' => 'Hora Inicial Tercer Intervalo',
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'time',
		'column' => 6,
		'name' => 'TURN_HORAFINALTI',
		'label' => 'Hora Inicial Tercer Intervalo',
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'name' => 'TURN_TIPOTURNO',
		'label' => 'Tipo de Turno',
		'data' => $arrTipoTurnos,
		'options' => ['data-live-search' => 'true', 'required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'textarea',
		'name' => 'TURN_OBSERVACIONES',
		'label' => 'Observaciones',
		'options' => ['maxlength' => '300'],
	])

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'cnfg-organizacionales/turnos'])

</div>
