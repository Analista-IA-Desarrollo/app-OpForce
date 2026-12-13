<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input type="select" column="12 col-md-6" name="TRAM_ID" label="Trámite" :data="$arrTramites" required />

	<x-forms.input type="select" column="12 col-md-6" 
		name="TERC_ID" label="Tercero" 
		:data="$arrTerceros" required 
		:value="\Auth::user()->tercero->TERC_ID ?? null"
		:readonly="\Auth::user()->hasRole('empleado') ?? false"
	/>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route), 'reset'=>false, 'text' => 'Iniciar Registro'])

</div>
