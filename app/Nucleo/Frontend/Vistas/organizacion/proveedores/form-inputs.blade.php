<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input 
		type="text" column="12 col-md-2" 
		name="PROV_NIT" label="NIT"
		maxlength="15" required
	/>

	<x-forms.input
		type="text" column="12 col-md-8"
		name="PROV_NOMBRECOMERCIAL" label="Nombre Comercial"
		maxlength="100" required
	/>

	<x-forms.input
		type="color" column="12 col-md-2"
		name="PROV_COLOR" label="Color"
		maxlength="50"
	/>

	<x-forms.input
		type="text" column="12 col-md-10"
		name="PROV_RAZONSOCIAL" label="Razón Social"
		maxlength="100" required
	/>
	<x-forms.input
		type="text" column="12 col-md-2"
		name="PROV_NOMBRECLAVE" label="Nombre Clave"
		maxlength="50"
	/>

	<x-forms.input
		type="text" column="12 col-md-5"
		name="PROV_DIRECCION" label="Dirección"
		maxlength="100" required
	/>
	
	<x-forms.input
		type="select" column="12 col-md-3"
		name="CIUD_DOMICILIO" label="Ciudad"
		:data="$arrCiudades" required
	/>

	<x-forms.input
		type="text" column="12 col-md-2"
		name="PROV_TELEFONO" label="Teléfono"
		maxlength="20" required
	/>

	<x-forms.input
		type="text" column="12 col-md-2"
		name="PROV_FAX" label="Fax"
		maxlength="20"
	/>

	<x-forms.input
		type="email" column="12 col-md-4"
		name="PROV_CORREOFACTURA" label="Email Facturas"
		required
	/>
	<x-forms.input
		type="email" column="12 col-md-4"
		name="PROV_CORREONOTIFICACIONES" label="Email Notificaciones"
		required
	/>
	<x-forms.input
		type="email" column="12 col-md-4"
		name="PROV_CORREOCOPIA" label="Email Copias"
	/>

	<x-forms.input
		type="text" column="12 col-md-12"
		name="PROV_PAGINA" label="Sitio Web"
		maxlength="50"
	/>

	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="PROV_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
