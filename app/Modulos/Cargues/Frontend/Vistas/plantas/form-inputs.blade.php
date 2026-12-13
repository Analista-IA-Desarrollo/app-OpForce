<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

    <x-forms.input
        type="text" column="12 col-md-4"
        name="PLNT_CODIGO" label="Código Planta"
        maxlength="20" required
    />

    <x-forms.input
        type="text" column="12 col-md-4"
        name="PLNT_NOMBRE" label="Nombre Planta"
        maxlength="100" required
    />

    <x-forms.input
        type="select" column="12 col-md-4"
        name="PLNT_ESTADO" label="Estado"
        :data="['ACTIVO' => 'ACTIVO', 'INACTIVO' => 'INACTIVO']"
        required
    />

    <x-forms.input
        type="textarea" column="12"
        name="PLNT_OBSERVACIONES" label="Observaciones"
        maxlength="300"
    />

    @include('nucleo.ui.forms.buttons', [
        'url' => str_replace('.', '/', $route)
    ])

</div>