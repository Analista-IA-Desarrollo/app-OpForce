
<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

   <x-forms.input
    type="select"
    column="12 col-md-6"
    name="PLNT_ID"
    label="Planta"
    :data="$arrPlantas"
    :value="$plantaSeleccionada"
    required
/>

<x-forms.input
    type="select"
    column="12 col-md-6"
    name="CARG_ID"
    label="Cargue"
    :data="$arrCargues"
    :value="old('CARG_ID', isset($novedad) ? $novedad->CARG_ID : null)"
/>

<x-forms.input
        type="select"
        column="12 col-md-6"
        name="VEHI_ID"
        label="Placa del vehículo"
        :data="$arrVehiculos"
        :value="old('VEHI_ID', isset($novedad) ? $novedad->VEHI_ID : null)"
        required
    />

<x-forms.input
    type="select"
    column="12 col-md-12"
    name="AUXILIARES[]"
    id="AUXILIARES"
    label="Auxiliares"
    :data="[]"
    :value="old('AUXILIARES', $auxiliaresSeleccionados ?? [])"
    multiple="true"
    required
    disabled
/>
    <x-forms.input
        type="text" column="12 col-md-6"
        name="NOVE_TIPO" label="Tipo de Novedad"
        maxlength="100"
        required
    />

    <x-forms.input
        type="textarea" column="12 col-md-12"
        name="NOVE_DESCRIPCION" label="Descripción"
        maxlength="300"
        required
    />

    <x-forms.input
        type="date" column="12 col-md-6"
        name="NOVE_FECHA" label="Fecha"
        required
    />
    <x-forms.input
    type="time" column="12 col-md-6"
    name="NOVE_HORAINICIO" label="Hora Inicio"
/>

<div
    id="contenedor-hora-fin"
    class="{{ isset($novedad) ? '' : 'hide' }}"
>
    <x-forms.input 
        type="time"
        column="12 col-md-6"
        name="NOVE_HORAFIN"
        label="Hora Fin"
    />
</div>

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
 * EDICIÓN OFFLINE - HORA FIN
 * ==========================================================
 */

if (
    window.location.search.includes(
        'sanimax_editar_pendiente'
    )
) {

    $('#contenedor-hora-fin').removeClass('hide');
}

    /*
     * ==========================================================
     * SINCRONIZACIÓN OFFLINE - NOVEDADES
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

    if (campo.name === 'AUXILIARES[]') {

        if (!Array.isArray(datos.AUXILIARES)) {
            datos.AUXILIARES = [];
        }

        datos.AUXILIARES.push(campo.value);

    } else {

        datos[campo.name] = campo.value;
    }
});

        // Crear = POST / Editar = PUT
        let metodo = 'POST';
        let tipoOperacion = 'CREAR_NOVEDAD';

        const metodoLaravel =
            formulario.find('input[name="_method"]').val();

        if (metodoLaravel) {

            metodo = metodoLaravel.toUpperCase();

            if (metodo === 'PUT') {
                tipoOperacion = 'EDITAR_NOVEDAD';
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
 /*
 * ==========================================================
 * AUXILIARES POR PLANTA
 * ==========================================================
 */

const auxiliaresPorPlanta =
    @json($auxiliaresPorPlanta);

const selectPlanta =
    $('select[name="PLNT_ID"]');

const selectAuxiliares =
    $('#AUXILIARES');

let auxiliaresSeleccionados =
    @json(
        old(
            'AUXILIARES',
            $auxiliaresSeleccionados ?? []
        )
    ) || [];

let auxiliaresSeleccionadosNumeros =
    auxiliaresSeleccionados.map(Number);


/*
 * ==========================================================
 * RECUPERAR AUXILIARES DE OPERACIÓN OFFLINE
 * ==========================================================
 */

if (
    window.location.search.includes(
        'sanimax_editar_pendiente'
    )
) {

    const params =
        new URLSearchParams(
            window.location.search
        );

    const operacionId =
        params.get(
            'sanimax_editar_pendiente'
        );

    const operaciones =
    JSON.parse(
        localStorage.getItem(
            'sanimax_operaciones_pendientes'
        ) || '[]'
    );
    const operacion =
        operaciones.find(function (op) {

            return String(op.id) ===
                String(operacionId);

        });

    if (
        operacion &&
        operacion.datos
    ) {

        let auxiliaresPendientes =
            operacion.datos.AUXILIARES ??
            operacion.datos['AUXILIARES[]'] ??
            [];

        if (
            !Array.isArray(
                auxiliaresPendientes
            )
        ) {

            auxiliaresPendientes = [
                auxiliaresPendientes
            ];
        }

        auxiliaresSeleccionados =
            auxiliaresPendientes;

        auxiliaresSeleccionadosNumeros =
            auxiliaresSeleccionados.map(Number);

    }
}


/*
 * ==========================================================
 * CARGAR AUXILIARES
 * ==========================================================
 */

function cargarAuxiliares(plantaId) {


    selectAuxiliares.empty();

    selectAuxiliares.prop(
        'disabled',
        true
    );

    if (
        !plantaId ||
        !auxiliaresPorPlanta[plantaId]
    ) {

        selectAuxiliares.trigger(
            'change'
        );

        return;
    }

    const auxiliares =
        auxiliaresPorPlanta[plantaId];

    Object.entries(
        auxiliares
    ).forEach(function (
        [terceroId, nombre]
    ) {

        const seleccionado =
            auxiliaresSeleccionadosNumeros.includes(
                Number(terceroId)
            );

        const option =
            new Option(
                nombre,
                terceroId,
                false,
                seleccionado
            );

        selectAuxiliares.append(
            option
        );
    });

    selectAuxiliares.prop(
        'disabled',
        false
    );

    selectAuxiliares.trigger(
        'change'
    );
}


/*
 * ==========================================================
 * CAMBIO DE PLANTA
 * ==========================================================
 */
selectPlanta.on(
    'change',
    function () {

        const plantaId =
            $(this).val();

        cargarAuxiliares(
            plantaId
        );
    }
);
/*
 * ==========================================================
 * CARGA INICIAL DE AUXILIARES
 * ==========================================================
 */


if (selectPlanta.val()) {
    cargarAuxiliares(selectPlanta.val());
}

/*
 * ==========================================================
 * VEHÍCULO → PLANTA
 * ==========================================================
 */

const plantasPorVehiculo =
    @json($plantasPorVehiculo ?? []);


function actualizarPlantaPorVehiculo() {

    const vehiculoId =
        $('[name="VEHI_ID"]').val();

    const plantaId =
        plantasPorVehiculo[
            vehiculoId
        ] ?? '';

    if (!plantaId) {
        return;
    }

    selectPlanta.val(
        plantaId
    );

    selectPlanta.trigger(
        'change'
    );
}


/*
 * ==========================================================
 * CAMBIO DE VEHÍCULO
 * ==========================================================
 */

$(document).on(
    'change',
    '[name="VEHI_ID"]',
    function () {

        actualizarPlantaPorVehiculo();

    }
);


/*
 * ==========================================================
 * CARGA INICIAL
 * ==========================================================
 */

$(document).ready(
    function () {

        const vehiculoId =
            $('[name="VEHI_ID"]').val();

        if (vehiculoId) {

            actualizarPlantaPorVehiculo();

        } else if (
            selectPlanta.val()
        ) {

            cargarAuxiliares(
                selectPlanta.val()
            );
        }

    }
);
});

</script>
@endpush