<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	
	<x-forms.input type="text" column="2" name="ACLO_CODIGO" label="Código" min="1" max="10" required />

	<x-forms.input type="text" column="6" name="ACLO_DESCRIPCION" label="Descripción" maxlength="100" required />

	<x-forms.input type="select" column="4" name="CIUD_ID" label="Ciudad" :data="$arrCiudades" required />

	<x-forms.input type="textarea" column="12" name="ACLO_OBSERVACIONES" label="Observaciones" maxlength="300" />

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>