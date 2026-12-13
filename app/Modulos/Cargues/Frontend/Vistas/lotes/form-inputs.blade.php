<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

    <x-forms.input
        type="select" column="12 col-md-6"
        name="CPRO_ID" label="Cargue Producto"
        :data="$arrCarguesProductos" required
    />

    <x-forms.input
        type="text" column="12 col-md-6"
        name="LOTE_NUMERO" label="Número de Lote"
        maxlength="100"
        required
    />

    <x-forms.input
        type="number" column="12 col-md-6"
        name="LOTE_CANTIDAD" label="Cantidad"
        required
    />

    <x-forms.input
        type="textarea" column="12 col-md-12"
        name="LOTE_DESCRIPCION" label="Descripción"
        maxlength="300"
        required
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
     * SINCRONIZACIÓN OFFLINE - LOTES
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
        let tipoOperacion = 'CREAR_LOTE';

        const metodoLaravel =
            formulario.find('input[name="_method"]').val();

        if (metodoLaravel) {

            metodo = metodoLaravel.toUpperCase();

            if (metodo === 'PUT') {
                tipoOperacion = 'EDITAR_LOTE';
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