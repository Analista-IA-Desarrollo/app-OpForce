<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input 
		type="number" column="12 col-md-2" 
		name="CLIE_NIT" label="NIT"
		size="999999999999999" required
	/>

	<x-forms.input
		type="text" column="12 col-md-8"
		name="CLIE_NOMBRECOMERCIAL" label="Nombre Comercial"
		maxlength="100" required
	/>

	<x-forms.input
		type="color" column="12 col-md-2"
		name="CLIE_COLOR" label="Color"
		maxlength="50"
	/>


	<x-forms.input
		type="text" column="12 col-md-10"
		name="CLIE_RAZONSOCIAL" label="Razón Social"
		maxlength="100" required
	/>
	<x-forms.input
		type="text" column="12 col-md-2"
		name="CLIE_NOMBRECLAVE" label="Nombre Clave"
		maxlength="50"
	/>



	<x-forms.input
		type="text" column="12 col-md-5"
		name="CLIE_DIRECCION" label="Dirección"
		maxlength="100" required
	/>
	
	<x-forms.input
		type="select" column="12 col-md-3"
		name="CIUD_DOMICILIO" label="Ciudad"
		:data="$arrCiudades" required
	/>

	<x-forms.input
		type="text" column="12 col-md-2"
		name="CLIE_TELEFONO" label="Teléfono"
		maxlength="20" required
	/>

	<x-forms.input
		type="text" column="12 col-md-2"
		name="CLIE_FAX" label="Fax"
		maxlength="20"
	/>


	<x-forms.input
		type="text" column="12 col-md-6"
		name="CLIE_NOMBREREPRESENTANTE" label="Nombre Representante Legal"
		maxlength="100" required
	/>
	<x-forms.input
		type="number" column="12 col-md-2"
		name="CLIE_CEDULAREPRESENTANTE" label="Cédula"
		size="999999999999999" required
	/>

	<x-forms.input
		type="select" column="12 col-md-4"
		name="CIUD_CEDULAREPRESENTANTE" label="Ciudad Expedición"
		:data="$arrCiudades" required
	/>


	<x-forms.input
		type="email" column="12 col-md-4"
		name="CLIE_CORREOFACTURA" label="Email Facturas"
		required
	/>
	<x-forms.input
		type="email" column="12 col-md-4"
		name="CLIE_CORREONOTIFICACIONES" label="Email Notificaciones"
		required
	/>
	<x-forms.input
		type="email" column="12 col-md-4"
		name="CLIE_CORREOCOPIA" label="Email Copias"
	/>

	<x-forms.input
		type="text" column="12 col-md-12"
		name="CLIE_PAGINA" label="Sitio Web"
		maxlength="50"
	/>

	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="CLIE_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
