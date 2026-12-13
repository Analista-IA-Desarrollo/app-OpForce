@php
	$disableFields = current_route_action() == 'edit';
@endphp

<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '6',
		'name' => 'ACFI_ID',
		'label' => 'Activo',
		'data' => $arrActivosFichas
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '6',
		'name' => 'ACLO_ID',
		'label' => 'Ubicación Destino',
		'data' => $arrActivosLocaciones
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'date',
		'column' => '3',
		'name' => 'ACTR_FECHADESDE',
		'label' => 'Fecha Desde',
		'options' => ['required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'date',
		'column' => '3',
		'name' => 'ACTR_FECHAHASTA',
		'label' => 'Fecha Hasta',
		'options' => ['required'],
	])

	@if($disableFields)
		@include('nucleo.ui.forms.input', [
			'type' => 'select',
			'column' => '3',
			'name' => 'ACTR_ESTADO',
			'label' => 'Estado',
			'data' => ['APROBADA' => 'APROBADA', 'RECHAZADA' => 'RECHAZADA']
		])

		@include('nucleo.ui.forms.input', [
			'type' => 'date',
			'column' => '3',
			'name' => 'ACTR_FECHADECISION',
			'label' => 'Fecha Decisión',
			'options' => [],
		])
	@endif

	@include('nucleo.ui.forms.input', [
		'type' => 'textarea',
		'column' => '12',
		'name' => 'ARTR_OBSERVACIONES',
		'label' => 'Observaciones',
		'options' => ['max:300'],
	])

	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
</div>