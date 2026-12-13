<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	@include('nucleo.ui.forms.input', [
		'type' => 'number',
		'column' => '12 col-md-4',
		'name' => 'EMPL_NIT',
		'label' => 'NIT',
		'options' => ['size' => '999999999999999', 'required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '12 col-md-8',
		'name' => 'EMPL_RAZONSOCIAL',
		'label' => 'Razón Social',
		'options' => ['maxlength' => '100', 'required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '12 col-md-4',
		'name' => 'CIUD_DOMICILIO',
		'label' => 'Ciudad',
		'data' => $arrCiudades,
		'options' => ['required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '12 col-md-8',
		'name' => 'EMPL_DIRECCION',
		'label' => 'Dirección',
		'options' => ['maxlength' => '100', 'required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '12 col-md-6',
		'name' => 'EMPL_TELEFONO',
		'label' => 'Telefono',
		'options' => ['maxlength' => '20', 'required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '12 col-md-6',
		'name' => 'EMPL_FAX',
		'label' => 'Fax',
		'options' => ['maxlength' => '20'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '12 col-md-6',
		'name' => 'EMPL_NOMBRECOMERCIAL',
		'label' => 'Nombre Comercial',
		'options' => ['maxlength' => '100', 'required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '12 col-md-6',
		'name' => 'EMPL_NOMBRECLAVE',
		'label' => 'Nombre Clave',
		'options' => ['maxlength' => '50'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'text',
		'column' => '12 col-md-8',
		'name' => 'EMPL_NOMBREREPRESENTANTE',
		'label' => 'Nombre Representante Legal',
		'options' => ['maxlength' => '100', 'required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'number',
		'column' => '12 col-md-4',
		'name' => 'EMPL_CEDULAREPRESENTANTE',
		'label' => 'Cedula Representante',
		'options' => ['size' => '999999999999999', 'required'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'email',
		'column' => '12 col-md-8',
		'name' => 'EMPL_CORREO',
		'label' => 'Correo electrónico responsable G.H',
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '12 col-md-4',
		'name' => 'CIUD_CEDULA',
		'label' => 'Ciudad de Expedición',
		'data' => $arrCiudades,
		'options' => ['required'],
	])

	<div class="row">
		@include('nucleo.ui.forms.input', [
			'type' => 'select',
			'column' => '12 col-md-6',
			'name' => 'users',
			'label' => 'Usuarios',
			'data' => $arrUsuarios,
			'multiple' => true,
		])
		@include('nucleo.ui.forms.input', [
			'type' => 'select',
			'column' => '12 col-md-6',
			'name' => 'gerencias',
			'label' => 'Gerencias',
			'data' => $arrGerencias,
			'multiple' => true,
		])
	</div>

	<div class="row">
		@include('nucleo.ui.forms.input', [
			'type' => 'select',
			'column' => '12 col-md-6',
			'name' => 'turnos',
			'label' => 'Turnos',
			'data' => $arrTurnos,
			'multiple' => true,
		])
		@include('nucleo.ui.forms.input', [
			'type' => 'select',
			'column' => '12 col-md-6',
			'name' => 'grupos',
			'label' => 'Grupos',
			'data' => $arrGrupos,
			'multiple' => true,
		])
	</div>

	<div class="row">
		@include('nucleo.ui.forms.input', [
			'type' => 'email',
			'column' => '12 col-md-6',
			'name' => 'EMPL_CORREOCOPIA',
			'label' => 'Correo electrónico copia',
		])
		@include('nucleo.ui.forms.input', [
			'type' => 'email',
			'column' => '12 col-md-6',
			'name' => 'EMPL_CORREOSST',
			'label' => 'Correo electrónico SST',
		])
	</div>

	<div class="row">
		@include('nucleo.ui.forms.input', [
			'type' => 'text',
			'column' => '12 col-md-6',
			'name' => 'EMPL_CORREOCOPIASST',
			'label' => 'Correo electrónico copia SST',
		])
		@include('nucleo.ui.forms.input', [
			'type' => 'text',
			'column' => '12 col-md-6',
			'name' => 'EMPL_CORREOADICIONAL',
			'label' => 'Correos copias adicionales',
			'options' => ['maxlength' => '300'],
		])
	</div>

	<div class="row">
		@include('nucleo.ui.forms.input', [
			'type' => 'text',
			'column' => '12 col-md-6',
			'name' => 'EMPL_PAGINA',
			'label' => 'Sitio Web',
			'options' => ['maxlength' => '50'],
		])
		@include('nucleo.ui.forms.input', [
			'type' => 'text',
			'column' => '12 col-md-6',
			'name' => 'EMPL_NOTAARL',
			'label' => 'Nota ARL',
			'options' => ['maxlength' => '100'],
		])
	</div>

	@include('nucleo.ui.forms.input', [
		'type' => 'textarea',
		'name' => 'EMPL_OBSERVACIONES',
		'label' => 'Observaciones',
		'options' => ['maxlength' => '300'],
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '12 col-md-3',
		'name' => 'EMPL_TIPOVALIDACION',
		'label' => 'Tipo de Validación',
		'data' => ['NO APLICA' => 'NO APLICA', 'ESTATICA' => 'ESTATICA', 'DINAMICA' => 'DINAMICA'],
		'options' => ['required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'select',
		'column' => '12 col-md-3',
		'name' => 'EMPL_REINGRESOS',
		'label' => '¿Proceso de Reingresos?',
		'data' => ['NO' => 'NO', 'SI' => 'SI'],
		'options' => ['required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'number',
		'column' => '12 col-md-3',
		'name' => 'EMPL_TEMPLATE_CERTIFICADO',
		'label' => 'Formato carta',
		'options' => ['required'],
	])
	@include('nucleo.ui.forms.input', [
		'type' => 'color',
		'column' => '12 col-md-3',
		'name' => 'EMPL_COLOR',
		'label' => 'Color',
	])

	@include('nucleo.ui.forms.input', [
		'type' => 'textarea',
		'name' => 'EMPL_CARTA_ENCABEZADO_HTML',
		'label' => 'Encabezado cartas',
		'class' => 'ckeditor hidden',
		'options' => ['maxlength' => '1000'],
	])

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'cnfg-organizacionales/empleadores'])
</div>
