<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	<x-forms.input
		type="select" column="12 col-md-12"
		name="CLIE_ID" label="Cliente"
		:data="$arrClientes" required
	/>

	<x-forms.input
		type="select" column="12 col-md-6"
		name="SERV_ID" label="Servicio"
		:data="$arrServicios" required
	/>

	<x-forms.input type="select" column="12 col-md-3"
		name="CLCO_ID" label="Contrato" :data="$arrContrato"
		textHelp="Si no se define un contrato, la tarifa será general para todo el Cliente."
		:dependiente="[
			'model' => 'ClienteContrato',
			'selectPadre' => 'CLIE_ID',
			'nombreBusqueda' => 'CLCO_CODIGO',
		]"
	/>
	
	<x-forms.input type="select" column="12 col-md-3"
		name="ZONA_ID" label="Zona"
		:data="$arrZonas"
		:dependiente="[
			'model' => 'Zona',
			'selectPadre' => 'CLIE_ID',
			'nombreBusqueda' => 'ZONA_DESCRIPCION',
		]"
		:multiple="current_route_action()==='create'" required
	/>

	<x-forms.input
		type="select" column="12 col-md-6"
		name="TERC_ID" label="Responsable"
		:data="$arrTerceros" required
	/>

	<x-forms.input 
		type="date" column="12 col-md-3" 
		name="ORSE_FECHASOLICITUD" label="Fecha de Solicitud"
		size="999999999999999" required
	/>

	<x-forms.input 
		type="date" column="12 col-md-3" 
		name="ORSE_FECHACUMPLIMIENTO" label="Fecha de Cumplimiento"
		:linkDate="['min' => 'ORSE_FECHASOLICITUD']"
		size="999999999999999" required
	/>

	<x-forms.input 
		type="date" column="12 col-md-3" 
		name="ORSE_FECHACIERRE" label="Fecha de Cierre"
		:linkDate="['min' => 'ORSE_FECHACUMPLIMIENTO']"
		size="999999999999999"
	/>

	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="ORSE_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
