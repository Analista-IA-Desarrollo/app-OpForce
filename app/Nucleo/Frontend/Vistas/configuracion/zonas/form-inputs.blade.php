<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	<x-forms.input
		type="select" column="12 col-md-6"
		name="CLIE_ID" label="Cliente"
		:data="$arrClientes" required
	/>

	<x-forms.input
		type="text" column="12 col-md-3"
		name="ZONA_DESCRIPCION" label="Nombre"
		maxlength="100" required
	/>

	<x-forms.input
		type="select" column="12 col-md-3"
		name="CIUD_ID" label="Ciudad"
		:data="$arrCiudades" required
	/>

	<x-forms.input
		type="text" column="12 col-md-3"
		name="ZONA_UBICACION" label="Lugar Trabajo"
		maxlength="50" required
	/>

	<x-forms.input
		type="text" column="12 col-md-3"
		name="ZONA_LUGARTRABAJO" label="Lugar Específico"
		maxlength="50" required
	/>

	<x-forms.input
		type="text" column="12 col-md-3"
		name="ZONA_LUGARESPECIFICO" label="Lugar Específico 2"
		maxlength="50" required
	/>

	<x-forms.input
		type="text" column="12 col-md-3"
		name="ZONA_AREA" label="Área (Medida)"
		maxlength="50" required
	/>

	<x-forms.input
		type="select" column="12 col-md-3"
		name="ZONA_TIPO" label="Tipo"
		:data="$arrTipos" required
	/>

	<x-forms.input
		type="color" column="12 col-md-3"
		name="ZONA_COLOR" label="Color"
		maxlength="50"
	/>

	

	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="ZONA_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
