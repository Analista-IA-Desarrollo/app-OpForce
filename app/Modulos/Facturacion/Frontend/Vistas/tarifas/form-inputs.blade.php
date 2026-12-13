@rinclude('form-inputs-scripts')
<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	<x-forms.input
		type="select" column="12 col-md-6"
		name="CLIE_ID" label="Cliente"
		:data="$arrClientes" required
	/>

	<x-forms.input type="select" column="12 col-md-2"
		name="CLCO_ID" label="Contrato" :data="$arrContrato"
		textHelp="Si no se define un contrato, se utilizará la tarifa global del cliente."
		:dependiente="[
			'model' => 'ClienteContrato',
			'selectPadre' => 'CLIE_ID',
			'nombreBusqueda' => 'CLCO_CODIGO',
		]"
	/>

	<x-forms.input
		type="select" column="12 col-md-4"
		name="RECU_ID" label="Recurso"
		:data="$arrRecursos" required
	/>

	<x-forms.input
		type="select" column="12 col-md-6"
		name="ZONA_ID" label="Zona" :data="$arrZonas"
		textHelp="Si no se define una zona, la tarifa será general para todas las zonas del Cliente."
		:dependiente="[
			'model' => 'Zona',
			'selectPadre' => 'CLIE_ID',
			'nombreBusqueda' => 'ZONA_DESCRIPCION',
		]"
	/>

	<x-forms.input
		type="select" column="12 col-md-6"
		name="SERV_ID" label="Servicio"
		:data="$arrServicios" required
	/>

	<x-forms.input
		type="select" column="12 col-md-4"
		name="UNME_ID" label="Unidad de Medida"
		:data="$arrUnidades" required
	/>

	<x-forms.input
		type="select" column="12 col-md-6"
		name="CARG_ID" label="Cargo/Profesión"
		:data="$arrCargos"
	/>

	<x-forms.input 
		type="number" column="12 col-md-2" 
		name="TARI_UNIDAD" label="Cantidad" value="1" readonly
		size="999999999999999" required
	/>

	<x-forms.input 
		type="currency" column="12 col-md-3" 
		name="TARI_VALOREMPLEADO" label="Valor Empleado"
		size="999999999999999" required
	/>

	<x-forms.input 
		type="currency" column="12 col-md-3" 
		name="TARI_VALORCOSTO" label="Valor Costo"
		size="999999999999999" required
	/>

	<x-forms.input 
		type="currency" column="12 col-md-3" 
		name="TARI_VALORVENTA" label="Valor Venta"
		size="999999999999999" required
	/>

	<x-forms.input 
		type="currency" column="12 col-md-3" 
		name="TARI_VALORPROVEEDOR" label="Valor Proveedor"
		size="999999999999999"
	/>

	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="TARI_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
</div>
