<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

    <x-forms.input
    type="select" column="12 col-md-6"
    name="CARG_ID" label="Cargue"
    :data="$arrCargues"
    :value="isset($pausacargue) ? $pausacargue->CARG_ID : null"
/>
<x-forms.input
    type="select"
    column="12 col-md-6"
    name="VEHI_ID"
    label="Placa de Vehículo"
    :data="$arrVehiculos"
/>

    <x-forms.input
        type="datetime" column="12 col-md-6"
        name="CPAU_FECHAHORAINICIO" label="Fecha y Hora Inicio"
        format="YYYY-MM-DD hh:mm A"
        required
    />

   <div id="bloque-fecha-fin" data-edicion="{{ isset($pausacargue) ? 1 : 0 }}" style="display:none;">
        <x-forms.input
            type="datetime" column="12 col-md-6"
            name="CPAU_FECHAHORAFIN" label="Fecha y Hora Fin"
            format="YYYY-MM-DD hh:mm A"
        />
    </div>

    <x-forms.input
        type="select" column="12 col-md-6"
        name="CPAU_CAUSA" label="Causa"
        :data="$arrCausasPausa"
        required
    />

    <x-forms.input
        type="textarea" column="12 col-md-12"
        name="CPAU_OBSERVACIONES" label="Observaciones"
        maxlength="300"
    />

    <x-forms.input
        type="textarea" column="12 col-md-12"
        name="CPAU_ERRORCARGUE" label="Error de Cargue"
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
     * Mostrar "Fecha y Hora Fin" solo al editar:
     * - Con internet: vista Editar normal
     * - Sin internet: edición de un registro pendiente
     */
    const bloqueFin = $('#bloque-fecha-fin');
    const esEdicion = String(bloqueFin.data('edicion')) === '1';
    const esEdicionPendiente = new URLSearchParams(window.location.search)
        .has('sanimax_editar_pendiente');

    if (esEdicion || esEdicionPendiente) {
        bloqueFin.show();
        bloqueFin.find(':input').prop('disabled', false);
    } else {
        bloqueFin.hide();
        bloqueFin.find(':input').prop('disabled', true);
    }

    /*
     * ==========================================================
     * SINCRONIZACIÓN OFFLINE - PAUSAS DE CARGUE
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
        let tipoOperacion = 'CREAR_PAUSA_CARGUE';

        const metodoLaravel =
            formulario.find('input[name="_method"]').val();

        if (metodoLaravel) {

            metodo = metodoLaravel.toUpperCase();

            if (metodo === 'PUT') {
                tipoOperacion = 'EDITAR_PAUSA_CARGUE';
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