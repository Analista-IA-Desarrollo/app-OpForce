<div class="row">
	<div class="col-xs-12">
		<x-forms.input type="date" column="12 col-sm-4 col-md-3 col-lg-2" name="fchaDesde" label="Fecha desde" required />
		<x-forms.input type="date" column="12 col-sm-4 col-md-3 col-lg-2" name="fchaHasta" label="Fecha hasta"/>

		<x-forms.input 
			type="select" column="12 col-sm-4 col-md-3 col-lg-3" 
			name="cliente" label="Cliente"
			:ajax="['model' => 'Cliente', 'column' => 'CLIE_NOMBRECOMERCIAL']"
		/>

		<x-forms.input 
			type="select" column="12 col-sm-4 col-md-3 col-lg-3" 
			name="empleado" label="Empleado"
			:ajax="['model' => 'Tercero', 'column' => 'TERC_NOMBRE']"
		/>
	</div>
</div>