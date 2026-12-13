<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input
		type="text" column="12 col-md-7"
		name="UNME_DESCRIPCION" label="Descripción"
		maxlength="100" required
	/>

	<x-forms.input
		type="text" column="12 col-md-1"
		name="UNME_SIGLA" label="Sigla"
		maxlength="10" required
	/>

	<x-forms.input
		type="select" column="12 col-md-2"
		name="UNME_TIPO" label="Tipo"
		:data="$arrTipos" required
	/>

	<x-forms.input
		type="color" column="12 col-md-2"
		name="UNME_COLOR" label="Color"
		maxlength="50"
	/>
	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="UNME_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
