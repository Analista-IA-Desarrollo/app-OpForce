<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input
		type="text" column="12 col-md-8"
		name="UNNE_DESCRIPCION" label="Descripción"
		maxlength="100" required
	/>

	<x-forms.input
		type="color" column="12 col-md-4"
		name="UNNE_COLOR" label="Color"
		maxlength="50"
	/>

	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="CLIE_OBUNNEACIONES" label="Observaciones"
		maxlength="300"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
