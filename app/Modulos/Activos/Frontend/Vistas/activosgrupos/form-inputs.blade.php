<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input type="text" column="4" name="ACGR_CODIGO" label="Código" min="1" max="10" required />

	<x-forms.input type="text" column="8" name="ACGR_DESCRIPCION" label="Descripción" maxlength="100" required />

	<x-forms.input type="textarea" column="12" name="ACGR_OBSERVACIONES" label="Observaciones" maxlength="300" />

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>