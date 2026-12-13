<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	<x-forms.input type="date" column="12 col-md-4" name="TRSE_FECHA_CARGUE" label="Fecha Cargue" required />
	<x-forms.input type="text" column="12 col-md-4" name="TRSE_RUTA" label="Ruta" required />
	<x-forms.input type="text" column="12 col-md-4" name="TRSE_ANDEN" label="Andén" required />

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
</div>
