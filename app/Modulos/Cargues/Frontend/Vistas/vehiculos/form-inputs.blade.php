<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

<!-- aqui decia $arrUnidadNegocios, debe ir Tipos -->
	
<x-forms.input
    type="select" column="12 col-md-4"
    name="PLNT_ID" label="Planta"
    :data="$arrPlantas" required
/>
    <x-forms.input
		type="select" column="12 col-md-4"
		name="VEHI_TIPO" label="Tipo"
		:data="$arrTipos" required  
	/>

	<x-forms.input
		type="text" column="12 col-md-4"
		name="VEHI_PLACA" label="Placa"
		maxlength="6" required
	/>

	<x-forms.input
		type="text" column="12 col-md-4"
		name="VEHI_DESCRIPCION" label="Descripción Placa"
		maxlength="100" required
	/>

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

    function actualizarDescripcionPlaca() {

    let placa = $('#VEHI_PLACA').val().trim().toUpperCase();
    let tipo = $('#VEHI_TIPO').val();

    if (tipo && placa) {
        $('#VEHI_DESCRIPCION')
            .val(tipo + ' ' + placa)
            .trigger('input');
    } else {
        $('#VEHI_DESCRIPCION')
            .val('')
            .trigger('input');
    }
}

$('#VEHI_PLACA').on('keyup change', function () {
    actualizarDescripcionPlaca();
});

$('#VEHI_TIPO').on('change', function () {
    actualizarDescripcionPlaca();
});


    /*
     * ==========================================================
     * SINCRONIZACIÓN OFFLINE - VEHÍCULOS
     * ==========================================================
     */

    $('form').on('submit', function (e) {

    // Si hay conexión, Laravel procesa normalmente.
    if (navigator.onLine) {
        return true;
    }

    // Sin conexión: detenemos el envío normal.
    e.preventDefault();

    const formulario = $(this);

    const datos = {};

    formulario.serializeArray().forEach(function (campo) {

        datos[campo.name] = campo.value;

    });

    /*
     * Detectamos si es creación o edición.
     *
     * Crear:
     * POST
     *
     * Editar:
     * PUT
     */
    let metodo = 'POST';
    let tipoOperacion = 'CREAR_VEHICULO';

    const metodoLaravel =
        formulario.find('input[name="_method"]').val();

    if (metodoLaravel) {

        metodo = metodoLaravel.toUpperCase();

        if (metodo === 'PUT') {
            tipoOperacion = 'EDITAR_VEHICULO';
        }

    }

    /*
     * Guardamos la operación en LocalStorage.
     */
    SanimaxOffline.guardarOperacion(
        metodo,
        formulario.attr('action'),
        datos,
        tipoOperacion
    );

    /*
     * Informamos al usuario.
     */
    alert(
        'Sin conexión a Internet.\n\n' +
        'La información fue guardada localmente y será ' +
        'enviada automáticamente cuando vuelva la conexión.'
    );

    /*
     * Solo limpiamos el formulario cuando estamos creando.
     *
     * En edición NO lo limpiamos porque el usuario
     * debe conservar los datos que acaba de modificar.
     */
    if (metodo === 'POST') {
        formulario[0].reset();
    }

});

});
</script>
@endpush