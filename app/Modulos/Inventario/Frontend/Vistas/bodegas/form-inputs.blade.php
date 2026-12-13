<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
		@include('nucleo.ui.forms.input', [
			'type' => 'text',
			'column' => 6,
			'name' => 'BODE_NOMBRE',
			'label' => 'Nombre',
			'options' => ['maxlength' => '100', 'required'],
		])

		@include('nucleo.ui.forms.input', [
			'type' => 'select',
			'column' => 6,
			'name' => 'EMPL_ID',
			'label' => 'Empleador',
			'data' => $arrEmpleadores,
			'options' => ['required'],
		])

		<x-forms.input 
			type="checkbox" column="12 col-md-12 col-lg-6" 
			name="BODE_PERMITESALIDAS" label="¿Permite Salidas?"
		/>

		@include('nucleo.ui.forms.input', [
			'type' => 'textarea',
			'column' => 12,
			'name' => 'BODE_OBSERVACIONES',
			'label' => 'Observaciones',
			'options' => ['maxlength' => '300'],
		])

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'cnfg-dotacion/bodegas'])

</div>
