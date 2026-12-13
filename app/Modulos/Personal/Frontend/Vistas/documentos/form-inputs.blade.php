<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input
		type="text" column="12 col-md-8"
		name="DOCU_TIPO" label="Nombre/Tipo"
		maxlength="100" required
	/>

	<x-forms.input
		type="select" column="12 col-md-4"
		name="DOCU_MODELO" label="Modelo"
		:data="array_combine($modelos, $modelos)" required
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
