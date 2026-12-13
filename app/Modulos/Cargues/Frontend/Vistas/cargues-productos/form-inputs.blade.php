<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

    <x-forms.input
        type="select" column="12 col-md-4"
        name="CARG_ID" label="Cargue"
        :data="$arrCargues" required
    />
    <x-forms.input
    type="select" column="12 col-md-4"
    name="PLNT_ID" label="Planta"
    :data="$arrPlantas"
    :value="isset($cargueproducto) ? ($arrPlantaPorCargue[$cargueproducto->CARG_ID] ?? null) : null"
    disabled
/>

    <x-forms.input
        type="select" column="12 col-md-4"
        name="PROD_ID" label="Producto"
        :data="$arrProductos" required
    />

    <x-forms.input
        type="number" column="12 col-md-4"
        name="CPRO_CANTIDAD" label="Cantidad Bultos"
        required
    />

    <x-forms.input
        type="textarea" column="12 col-md-12"
        name="CPRO_OBSERVACIONES" label="Observaciones"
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

        const plantaPorCargue = @json($arrPlantaPorCargue);

    $('#CARG_ID').on('change', function () {

        const cargueId = $(this).val();
        const plantaId = plantaPorCargue[cargueId] ?? '';

        $('#PLNT_ID')
            .val(plantaId)
            .trigger('change');

    });

    /*
     * ==========================================================
     * SINCRONIZACIÓN OFFLINE - CARGUES PRODUCTOS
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
        let tipoOperacion = 'CREAR_CARGUE_PRODUCTO';

        const metodoLaravel =
            formulario.find('input[name="_method"]').val();

        if (metodoLaravel) {

            metodo = metodoLaravel.toUpperCase();

            if (metodo === 'PUT') {
                tipoOperacion = 'EDITAR_CARGUE_PRODUCTO';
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