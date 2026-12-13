<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input 
		type="text" column="12 col-md-4 col-lg-2" 
		name="TATG_CODIGO" label="Código" required
	/>

	<x-forms.input 
		type="checkbox" column="12 col-md-2 col-lg-1" 
		name="TATG_ACTIVO" label="Activo"
	/>

	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="TATG_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
</div>
