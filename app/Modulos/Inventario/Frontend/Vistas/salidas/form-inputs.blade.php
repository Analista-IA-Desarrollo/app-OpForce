<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input type="select" column="12 col-sm-6"
		name="TERC_ID" label="Empleado" :data="$arrTerceros" required />

	<x-forms.input type="select" column="12 col-sm-6"
		name="PROD_ID" label="Insumo / Producto" :data="$arrProductos" required />


	<x-forms.input type="select" column="12 col-sm-6 col-md-3"
		name="BODE_ID" label="Bodega" :data="$arrBodegas" required
		:dependiente="[
			'url' => 'cnfg-dotacion/bodegas/getByProduct',
			'selectPadre' => 'PROD_ID',
			'nombreBusqueda' => 'BODE_NOMBRE',
		]"
	/>

	<x-forms.input type="select" column="12 col-sm-6 col-md-3"
		name="SUBB_ID" label="Subbodega" :data="$arrSubbodegas"
		:dependiente="[
			'model' => 'Subbodega',
			'selectPadre' => 'BODE_ID',
			'nombreBusqueda' => 'SUBB_NOMBRE',
		]"
	/>

	<x-forms.input type="number" column="6 col-sm-4 col-md-2"
		name="SALI_CANTIDAD" label="Cantidad" required />

	<x-forms.input type="select" column="12 col-sm-4 col-md-2"
		name="TADO_ID" label="Talla" :data="$arrTallas"
		:dependiente="[
			'url' => 'cnfg-dotacion/tallasdotaciones/getByProductBodega',
			'selectPadre' => ['PROD_ID', 'BODE_ID'],
			'nombreBusqueda' => 'TADO_NOMBRE',
		]"
	/>

	<x-forms.input type="date" column="12 col-sm-4 col-md-2"
		name="SALI_FECHAPROCESO" label="Fecha Proceso" required />


	<x-forms.input type="textarea"
		name="INVE_OBSERVACIONES" label="Observaciones" maxlength="300" />

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'cnfg-dotacion/salidas'])
</div>
