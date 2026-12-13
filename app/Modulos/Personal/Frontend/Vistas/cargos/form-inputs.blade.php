<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input
		type="text" column="12 col-md-8"
		name="CARG_DESCRIPCION" label="Descripción"
		maxlength="100" required
	/>

	<x-forms.input
		type="checkbox" column="12 col-md-2"
		name="CARG_MANEJAPERSONAL" label="¿Maneja personal?"
	/>

	<x-forms.input
		type="color" column="12 col-md-2"
		name="CARG_COLOR" label="Color"
		maxlength="50"
	/>

	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="CARG_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
