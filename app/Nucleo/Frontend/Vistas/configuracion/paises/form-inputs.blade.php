<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input type="number" column="12 col-md-2" name="PAIS_CODIGO" label="Código" min="1" max="999"
		required />
	<x-forms.input type="text" column="6 col-md-1" name="PAIS_ISO2" label="ISO2" minlength="2" maxlength="2"
		pattern="[A-Za-z]{2}" required />
	<x-forms.input type="text" column="6 col-md-1" name="PAIS_ISO3" label="ISO3" minlength="3" maxlength="3"
		pattern="[A-Za-z]{3}" required />
	<x-forms.input type="checkbox" column="12 col-md-1" name="PAIS_ENABLED" label="Habilitado" />

	<x-forms.input type="text" column="12 col-md-6" name="PAIS_NOMBRE" label="Nombre" maxlength="30" required />

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
