<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	<x-forms.input
		type="select" column="12 col-md-8"
		name="CLIE_ID" label="Cliente"
		:data="$arrClientes" required
	/>
	<x-forms.input 
		type="text" column="12 col-md-4" 
		name="CLCO_CODIGO" label="Código"
		maxlength="50" required
	/>

	<x-forms.input
		type="date" column="12 col-md-4"
		name="CLCO_FECHACELEBRACION" label="Fecha Celebración"
		required
	/>
	<x-forms.input
		type="date" column="12 col-md-4"
		name="CLCO_FECHAINICIO" label="Fecha Inicio"
		:linkDate="['min' => 'CLCO_FECHACELEBRACION']"
		required
	/>
	<x-forms.input
		type="date" column="12 col-md-4"
		name="CLCO_FECHAFIN" label="Fecha Fin"
		:linkDate="['min' => 'CLCO_FECHAINICIO']"
	/>

	<x-forms.input
		type="text" column="12 col-md-12"
		name="CLCO_EMAILNOTIFICACION" label="Email Notificación" textHelp="Agregue los emails separados por coma y sin espacios"
		maxlength="100"
	/>

	<x-forms.input
		type="textarea"
		name="CLCO_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])
</div>
