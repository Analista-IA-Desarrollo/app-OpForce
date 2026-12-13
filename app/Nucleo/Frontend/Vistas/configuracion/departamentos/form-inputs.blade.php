<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input type="number" column="4" name="DEPA_CODIGO" label="Código" min="1" max="999" required />

	<x-forms.input type="text" column="8" name="DEPA_NOMBRE" label="Nombre" maxlength="30" required />

	<x-forms.input type="select" name="PAIS_ID" label="País" :data="$arrPaises" required />

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
