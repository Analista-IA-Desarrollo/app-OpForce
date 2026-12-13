<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

	<x-forms.input
        type="select" column="12 col-md-4"
        name="VEHI_ID" label="Vehículo"
        :data="$arrVehiculos" required
    />

    <x-forms.input
        type="select" column="12 col-md-4"
        name="TERC_ID" label="Conductor"
        :data="$arrConductores" required
    />

    <x-forms.input
        type="select" column="12 col-md-4"
        name="INCI_TIPO" label="Tipo de Incidente"
        :data="$arrTipoIncidentes" required
    />

    <x-forms.input
    type="select" column="12 col-md-4"
    name="INCI_GRAVEDAD" label="Gravedad"
    :data="$arrGravedad" required
/>

    <x-forms.input
        type="text" column="12 col-md-4"
        name="INCI_LUGAR" label="Lugar del Incidente"
        maxlength="100" required
    />
    
    <x-forms.input
        type="textarea" column="12 col-md-12"
        name="INCI_DESCRIPCION" label="Descripción"
        maxlength="300" required
    />

    <x-forms.input
        type="date" column="12 col-md-4"
        name="INCI_FECHA" label="Fecha del Incidente"
        required
    />
    
    <x-forms.input
    type="time" column="12 col-md-4"
        name="INCI_HORA" label="Hora del Incidente"
        required
    />
	
    <x-forms.input
        type="text" column="12 col-md-4"
        name="INCI_REFERENCIA" label="Bien / Persona - Afectada"
        maxlength="100"
    />
	
	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
