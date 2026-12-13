@php
    $isEditing = current_route_action() == 'edit'
@endphp
<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

     @if(session('error'))
        <div class="alert alert-danger">
            {{ session('error') }}
        </div>
    @endif

	<x-forms.input
		type="select" column="12 col-md-4"
		name="VEHI_ID" label="Vehiculos"
		:data="$arrVehiculos" required
	/>

   <x-forms.input
    type="select" column="12 col-md-4"
    name="PREO_RUTA" label="Número Ruta"
    :data="$arrRutas" required
    />

	<x-forms.input
        type="select" column="12 col-md-4"
        name="TERC_ID" label="Conductor"
        :data="$arrConductores" required
    />
    <x-forms.input
        type="date" column="12 col-md-4"
        name="PREO_FECHA" label="Fecha"
        required
    />

    <x-forms.input
        type="time" column="12 col-md-4"
        name="PREO_HORAINICIORUTA" label="Hora Inicio Ruta"
        required
    />

    <x-forms.input
        type="number" column="12 col-md-4"
        name="PREO_KMINICIAL" label="Km Inicial"
        step="0.01" min="0" required
    />

    <x-forms.input
        type="number" column="12 col-md-4"
        name="PREO_CANTIDADOCUPANTES" label="Cantidad Ocupantes"
        step="1" min="0" required
    />
    @if ($errors->has('PREO_CANTIDADOCUPANTES'))
    <div class="col-md-4">
        <small class="text-danger">
            {{ $errors->first('PREO_CANTIDADOCUPANTES') }}
        </small>
    </div>
@endif

    <x-forms.input
        type="textarea" column="12 col-md-12"
        name="PREO_OBSERVACIONES" label="Observaciones"
        maxlength="300"
    />

    @if($isEditing)
        <x-forms.input
            type="time" column="12 col-md-4"
            name="PREO_HORAFINRUTA" label="Hora Fin Ruta" required
        />
        
        <x-forms.input
            type="number" column="12 col-md-4"
            name="PREO_KMFINAL" label="Km Final"
            step="0.01" min="0" required
        />
    @endif
    
	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
