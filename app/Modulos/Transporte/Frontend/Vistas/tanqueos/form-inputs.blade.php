	<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

		<x-forms.input
			type="select" column="12 col-md-4"
			name="VEHI_ID" label="Vehiculo"
			:data="$arrVehiculos" required
		/>

		<x-forms.input
        type="datetime" column="12 col-md-4"
        name="TANQ_FECHAHORA" label="Fecha Hora"
        required
    	/>

		<x-forms.input
        type="number" column="12 col-md-4"
        name="TANQ_KMACTUAL" label="Km Actual"
        step="0.01" min="1" required
    	/>

    	<x-forms.input
        type="number" column="12 col-md-4"
        name="TANQ_GALONES" label="Tanqueo Galones"
        step="0.01" min="1" required 
    	/>

    	<x-forms.input
        type="number" column="12 col-md-4"
        name="TANQ_VALOR" label="Valor del Tanqueo"
        step="0.01" min="0"
    	/>
		
    	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="TANQ_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

		<!-- Botones -->
		@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
		
</div> 