<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

<!-- aqui decia $arrUnidadNegocios, debe ir Tipos -->
	<x-forms.input
		type="select" column="12 col-md-4"
		name="VEHI_TIPO" label="Tipo"
		:data="$arrTipos" required  
	/>

	<x-forms.input
		type="text" column="12 col-md-8"
		name="VEHI_PLACA" label="Placa"
		maxlength="6" required
	/>

	<x-forms.input
		type="text" column="12 col-md-4"
		name="VEHI_DESCRIPCION" label="Descripción Placa"
		maxlength="100" required
	/>

	<x-forms.input
		type="number" column="12 col-md-4"
		name="VEHI_CAPACIDAD" label="Capacidad"
		size="999999999999999" 
	/>

	{{-- Mantenimiento: equipo del maestro que corresponde a este vehículo (sus km llegan a su plan). --}}
	@if(!empty($arrEquiposMtto))
	<x-forms.input
		type="select" column="12 col-md-4"
		name="ACFI_ID" label="Equipo de mantenimiento"
		:data="$arrEquiposMtto"
		textHelp="Enlace con la hoja de vida del vehículo en Mantenimiento: los km de tanqueos y reportes de ruta alimentan su plan."
	/>
	@endif

	<x-forms.input
		type="textarea" column="12 col-md-12"
		name="VEHI_OBSERVACIONES" label="Observaciones"
		maxlength="300"
	/>
	
	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div> 

@push('scripts')
<script>
$(function () {

    $('#VEHI_PLACA').on('keyup change', function () {

        let placa = $(this).val().trim();

        $('#VEHI_DESCRIPCION')
            .val(placa ? 'AUTOBUS ' + placa : '')
            .trigger('input');

    });

});
</script>
@endpush