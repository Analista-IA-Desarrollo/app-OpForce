
<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

    <x-forms.input
        type="select" column="12 col-md-6"
        name="TERC_ID"
        label="Personal asignado"
        :data="$arrTerceros"
        required
    />

    <x-forms.input
        type="select" column="12 col-md-6"
        name="PLNT_ID"
        label="Planta"
        :data="$arrPlantas"
        required
    />

    <x-forms.input
        type="select" column="12 col-md-6"
        name="CTP_TIPO_PERSONAL"
        label="Tipo de personal"
        :data="[
            'AUXILIAR' => 'Auxiliar',
            'ADMINISTRATIVO' => 'Supervisor'
        ]"
        required
    />

    <x-forms.input
        type="select" column="12 col-md-6"
        name="CTP_ESTADO"
        label="Estado"
        :data="[
            'ACTIVO' => 'ACTIVO',
            'INACTIVO' => 'INACTIVO'
        ]"
        required
    />

    <x-forms.input
        type="textarea" column="12"
        name="CTP_OBSERVACIONES"
        label="Observaciones"
        maxlength="300"
    />

    @include('nucleo.ui.forms.buttons', [
        'url' => str_replace('.', '/', $route)
    ])

</div>
