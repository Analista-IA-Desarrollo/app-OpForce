<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	<x-forms.input
		type="text" column="12 col-md-2"
		name="RECU_CODIGO" label="Código/Serial"
		maxlength="50" required
	/>

	<x-forms.input
		type="text" column="12 col-md-6"
		name="RECU_DESCRIPCION" label="Descripción"
		maxlength="100" required
	/>

	<x-forms.input
		type="select" column="12 col-md-2"
		name="RECU_TIPO" label="Tipo recurso"
		:data="$arrTipos" required
	/>

	<x-forms.input
		type="checkbox" column="12 col-md-2"
		name="RECU_TRANSACCIONAL" label="Transaccional"
	/>

	<x-forms.input 
		type="number" column="12 col-md-2" 
		name="RECU_RENDIMIENTO" label="Rend. Estándar"
		size="999999999999999" required
	/>

	<x-forms.input
		type="select" column="12 col-md-2"
		name="RECU_TIPOPROPIETARIO" label="Tipo Propietario"
		:data="['PROPIO' => 'PROPIO', 'TERCERO' => 'TERCERO']" required
	/>

	<x-forms.input
		type="select" column="12 col-md-6"
		name="PROV_ID" label="Proveedor"
		:data="$arrProveedores"
	/>

	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="CLIE_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
