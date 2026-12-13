<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

    <x-forms.input
    type="select"
    column="12 col-md-6"
    name="CARG_ID"
    label="Cargue"
    :data="$arrCargues"
    required
/>

<x-forms.input
    type="select"
    column="12 col-md-6"
    name="PLNT_ID"
    label="Planta"
    :data="$arrPlantas"
    :value="isset($plantaId) ? $plantaId : null"
    required
/>

<x-forms.input
    type="select"
    column="12 col-md-6"
    name="TERC_ID"
    label="Auxiliar"
    :data="isset($cargueauxiliar) ? [
        $cargueauxiliar->TERC_ID => $arrTerceros[$cargueauxiliar->TERC_ID] ?? $cargueauxiliar->TERC_ID
    ] : []"
    :value="isset($cargueauxiliar) ? $cargueauxiliar->TERC_ID : null"
    :dependiente="[
    'selectPadre' => 'PLNT_ID',
    'url' => 'gestion-operativa/control-cargues/cargues-auxiliares/auxiliares-por-planta',
    'idBusqueda' => 'TERC_ID',
    'nombreBusqueda' => 'TERC_NOMBRE',
    'msgModel' => 'Auxiliares',
]"
    required
/>

   <x-forms.input
    type="select" column="12 col-md-6"
    name="CAUX_ESTADO" label="Estado"
    :data="['ACTIVO' => 'ACTIVO', 'INACTIVO' => 'INACTIVO']"
    required
/>

    <x-forms.input
        type="textarea" column="12 col-md-12"
        name="CAUX_OBSERVACIONES" label="Observaciones"
        maxlength="300"
    />

    <!-- Botones -->
    @include('nucleo.ui.forms.buttons', [
        'url' => str_replace('.', '/', $route)
    ])

</div>

@push('scripts')
<script>
$(function () {

    /*
     * ==========================================================
     * SINCRONIZACIÓN OFFLINE - CARGUES AUXILIARES
     * ==========================================================
     */

    $('form').on('submit', function (e) {

        // Con Internet: Laravel procesa normalmente.
        if (navigator.onLine) {
            return true;
        }

        // Sin Internet: detenemos el envío normal.
        e.preventDefault();

        const formulario = $(this);

        const datos = {};

        formulario.serializeArray().forEach(function (campo) {
            datos[campo.name] = campo.value;
        });

        // Crear = POST / Editar = PUT
        let metodo = 'POST';
        let tipoOperacion = 'CREAR_CARGUE_AUXILIAR';

        const metodoLaravel =
            formulario.find('input[name="_method"]').val();

        if (metodoLaravel) {

            metodo = metodoLaravel.toUpperCase();

            if (metodo === 'PUT') {
                tipoOperacion = 'EDITAR_CARGUE_AUXILIAR';
            }
        }

        // Guardar operación localmente
        SanimaxOffline.guardarOperacion(
            metodo,
            formulario.attr('action'),
            datos,
            tipoOperacion
        );

        // Informar al usuario
        alert(
            'Sin conexión a Internet.\n\n' +
            'La información fue guardada localmente y será ' +
            'enviada automáticamente cuando vuelva la conexión.'
        );

        // Solo limpiar cuando sea creación
        if (metodo === 'POST') {
            formulario[0].reset();
        }

    });

});
</script>
@endpush