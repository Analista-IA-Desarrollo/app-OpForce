<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	<x-forms.input
		type="text" column="12 col-md-4 col-lg-3"
		name="TERC_IDENTIFICACION" label="Identificación"
		:maxlength="50" required
	/>

	<x-forms.input
		type="text" column="12 col-md-6 col-lg-8"
		name="TERC_NOMBRE" label="Nombre"
		:maxlength="100" required
	/>

	<x-forms.input 
		type="checkbox" column="12 col-md-2 col-lg-1" 
		name="TERC_ACTIVO" label="Activo"
	/>

	<x-forms.input
		type="email" column="12 col-md-4"
		name="email" label="Correo electrónico"
		required
	/>

	<x-forms.input
		type="select" column="12 col-md-4"
		name="CARG_ID" label="Cargo"
		:data="$arrCargos" required
	/>

	<x-forms.input
		type="select" column="12 col-md-4"
		name="JEFE_ID" label="Jefe"
		:data="$arrJefes"
	/>

	<x-forms.input
		type="select" column="12 col-md-3"
		name="UNNE_ID" label="Unidad de Negocio"
		:data="$arrUnidadesNegocios"
	/>

	<x-forms.input
		type="text" column="12 col-md-4"
		name="TERC_CODIGOEXTERNO" label="Código Externo"
		:maxlength="50"
	/>	

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'cnfg-organizacionales/terceros'])
</div>
