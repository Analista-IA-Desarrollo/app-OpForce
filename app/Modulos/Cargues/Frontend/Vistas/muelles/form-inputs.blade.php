<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

    <x-forms.input
    type="select" column="12 col-md-4"
    name="PLNT_ID" label="Planta"
    :data="$arrPlantas" required
/>

	<x-forms.input
		 type="text" column="12 col-md-4"
		name="MUEL_NOMBRE" label="Nombre Muelle"
		maxlength="100" required
	/>

	<x-forms.input
    type="select" column="12 col-md-4"
    name="MUEL_ESTADO" label="Estado Muelle"
    :data="['ACTIVO' => 'ACTIVO', 'INACTIVO' => 'INACTIVO']"
    required
/>
	
<!-- Botones -->
@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

</div>
@push('scripts')
<script>
$(function () {

    /*
     * ==========================================================
     * SINCRONIZACIÓN OFFLINE - MUELLES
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
        let tipoOperacion = 'CREAR_MUELLE';

        const metodoLaravel =
            formulario.find('input[name="_method"]').val();

        if (metodoLaravel) {

            metodo = metodoLaravel.toUpperCase();

            if (metodo === 'PUT') {
                tipoOperacion = 'EDITAR_MUELLE';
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