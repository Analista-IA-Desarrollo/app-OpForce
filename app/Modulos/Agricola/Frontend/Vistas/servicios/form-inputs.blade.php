<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input
		type="text" column="12 col-md-8"
		name="SERV_DESCRIPCION" label="Descripción"
		maxlength="100" required
	/>

	<x-forms.input
		type="text" column="12 col-md-4"
		name="SERV_NOMBRECORTO" label="Descripción Corta"
		maxlength="100" required
	/>

	<x-forms.input
		type="select" column="12 col-md-3"
		name="UNNE_ID" label="Unidad de Negocio"
		:data="$arrUnidadesNegocios" required
	/>

	<x-forms.input
		type="number" column="12 col-md-4"
		name="SERV_UNIDADRENDIMIENTO" label="Rendimiento Estándar"
		size="999999999999999" step="0.001"
	/>

	<x-forms.input
		type="color" column="12 col-md-2"
		name="SERV_COLOR" label="Color"
		maxlength="50"
	/>

	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="SERV_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
