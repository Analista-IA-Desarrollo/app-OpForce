<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>

    <x-forms.input
        type="select" column="12 col-md-6"
        name="PLNT_ID" label="Planta"
        :data="$arrPlantas" required
/>
<x-forms.input
    type="select" column="12 col-md-6"
    name="CASI_TIPO_PERSONAL" label="Tipo de Personal"
    :data="[
        'AUXILIAR' => 'Auxiliar',
        'ADMINISTRATIVO' => 'Supervisor',
    ]"
/>
<x-forms.input
    type="select" column="12 col-md-6"
    name="CASI_TIPO_JORNADA" label="Tipo de Jornada"
    :data="[
        'OPERATIVO' => 'Operativo',
        'ADMINISTRATIVO' => 'Supervisor',
    ]"
/>
<x-forms.input
    type="select" column="12 col-md-6"
    name="CASI_DIA_DESCANSO" label="Día de descanso programado"
    :data="[
        0 => 'No',
        1 => 'Sí',
    ]"
    :value="0"
/>

<x-forms.input
    type="select" column="12 col-md-6"
    name="CASI_GRUPO" label="Grupo"
    :data="[
        'G1' => 'Grupo 1',
        'G2' => 'Grupo 2',
    ]"
/>
    
    <x-forms.input
    type="select"
    :column="isset($asistencia) ? '12 col-md-6' : 12"
    name="TERC_ID"
    label="Personal Asignado"
    :multiple="! isset($asistencia)"
    :data="isset($asistencia) ? $arrAuxiliaresSeleccionado : []"
    :value="isset($asistencia) ? $asistencia->TERC_ID : null"
    required
/>


    <x-forms.input
        type="date" column="12 col-md-6"
        name="CASI_FECHA" label="Fecha"
        required
    />

    <x-forms.input
        type="time" column="12 col-md-6"
        name="CASI_HORAENTRADA" label="Hora de Entrada"
        format="hh:mm A"
    />

    <div id="bloque-salida" data-edicion="{{ isset($asistencia) ? 1 : 0 }}" style="display:none;">

        <x-forms.input
            type="time" column="12 col-md-6"
            name="CASI_HORASALIDA" label="Hora de Salida"
            format="hh:mm A"
        />

        <x-forms.input
            type="number" column="12 col-md-6"
            name="CASI_HORASTRABAJADAS" label="Horas Trabajadas"
            step="0.01"
            readonly
        />

        <x-forms.input
            type="number" column="12 col-md-6"
            name="CASI_HORASEXTRAS" label="Horas Extras"
            step="0.01"
            readonly
        />

    </div>

    <x-forms.input
        type="select" column="12 col-md-6"
        name="CASI_ESTADO" label="Estado"
        :data="$arrEstados"
        required
    />

    <x-forms.input
        type="textarea" column="12 col-md-12"
        name="CASI_OBSERVACIONES" label="Observaciones"
        maxlength="300"
    />

    
<!-- Botones -->
@include('nucleo.ui.forms.buttons', ['url' => str_replace('.', '/', $route)])

@push('scripts')
<script>
$(document).ready(function () {

    
    // Cargar personal únicamente según la planta seleccionada.
  const selectPlanta = $('[name="PLNT_ID"]');
const selectTipoPersonal = $('[name="CASI_TIPO_PERSONAL"]');
const selectTipoJornada = $('[name="CASI_TIPO_JORNADA"]');
const selectPersonal = $('#TERC_ID');

// "Personal Asignado" en Crear: cada opción del listado se ve como una
// casilla marcable (chulito) en vez de solo quedar resaltada en azul.
// Esto se agrega SOLO con una hoja de estilos inyectada por JavaScript
// (nada de reconfigurar select2, nada de atributos nuevos en el
// select) y SOLO cuando el campo es múltiple (Crear). En Editar
// (campo simple) esto no hace nada.
if (selectPersonal.prop('multiple')) {
    $('<style>')
        .text(
            '#select2-TERC_ID-results .select2-results__option{' +
            'position:relative;padding-left:34px;}' +
            '#select2-TERC_ID-results .select2-results__option::before{' +
            'content:"";position:absolute;left:10px;top:50%;' +
            'transform:translateY(-50%);width:16px;height:16px;' +
            'border:1px solid #999;border-radius:3px;background:#fff;}' +
            '#select2-TERC_ID-results .select2-results__option[aria-selected="true"]::before{' +
            'background:#337ab7;border-color:#337ab7;}' +
            '#select2-TERC_ID-results .select2-results__option[aria-selected="true"]::after{' +
            'content:"\\2713";position:absolute;left:12px;top:50%;' +
            'transform:translateY(-50%);color:#fff;font-size:12px;' +
            'line-height:1;font-weight:bold;}'
        )
        .appendTo('head');

    // Que la lista no se cierre al marcar cada persona: en vez de
    // reconfigurar select2 (eso fue lo que rompió la página antes),
    // se usa el propio método "open" de select2 cada vez que se
    // selecciona una opción, para que el desplegable se vuelva a
    // abrir solo. No afecta a Editar (campo simple).
    selectPersonal.on('select2:select', function () {
        selectPersonal.select2('open');
    });
}

const urlPersonal =
    '/gestion-operativa/control-cargues/asistencias-jornadas-cargues/auxiliares-por-planta';

function cargarPersonalAsignado() {
    const plantaId = selectPlanta.val();
    const tipoPersonalSeleccionado = selectTipoPersonal.val();
    const tipoJornada = selectTipoJornada.val();

    // "Editar" usa un selector simple (un solo id); "Crear" usa un
    // selector múltiple (varios ids). Se normaliza a array para que
    // el resto de la función sirva igual en los dos casos, sin tocar
    // el comportamiento de Editar.
    const esMultiple = selectPersonal.prop('multiple');
    const valorPrevio = selectPersonal.val();
    const personasSeleccionadasPrevias = Array.isArray(valorPrevio)
        ? valorPrevio
        : (valorPrevio ? [valorPrevio] : []);

    selectPersonal.empty();

    if (!esMultiple) {
        selectPersonal.append(new Option('Seleccione una opción', ''));
    }

    selectPersonal.prop('disabled', true).trigger('change');

    // Sin planta no se puede cargar personal.
    if (!plantaId) {
        return;
    }

    // Si no se selecciona tipo de personal, mostrar SOLO auxiliares.
    const tipoPersonal = tipoPersonalSeleccionado || 'AUXILIAR';

    // Los administrativos solo aparecen en jornada administrativa.
    if (
        tipoPersonal === 'ADMINISTRATIVO' &&
        tipoJornada !== 'ADMINISTRATIVO'
    ) {
        return;
    }

    $.ajax({
        url: urlPersonal,
        type: 'GET',
        dataType: 'json',
        data: {
            id: plantaId,
            tipo_personal: tipoPersonal
        },
        success: function (personas) {
            selectPersonal.empty();

            if (!esMultiple) {
                selectPersonal.append(new Option('Seleccione una opción', ''));
            }

            let algunaPersonaValida = false;

            personas.forEach(function (persona) {
                const opcion = new Option(
                    persona.TERC_NOMBRE,
                    persona.TERC_ID
                );

                const estabaSeleccionada = personasSeleccionadasPrevias.some(
                    function (id) {
                        return String(id) === String(persona.TERC_ID);
                    }
                );

                if (estabaSeleccionada) {
                    opcion.selected = true;
                    algunaPersonaValida = true;
                }

                selectPersonal.append(opcion);
            });

            if (!esMultiple && !algunaPersonaValida) {
                selectPersonal.val('');
            }

            selectPersonal
                .prop('disabled', personas.length === 0)
                .trigger('change');
        },
        error: function (xhr) {
            console.error(
                'Error cargando personal:',
                xhr.status,
                xhr.responseText
            );

            selectPersonal.empty();

            if (!esMultiple) {
                selectPersonal.append(new Option(
                    'Error cargando personal',
                    ''
                ));
            }

            selectPersonal
                .prop('disabled', true)
                .trigger('change');
        }
    });
}

// El turno "Supervisor" (Jornada Administrativa) es solo para
// personal Administrativo: si el Tipo de Personal es Auxiliar, se
// oculta esa opción en Tipo de Jornada (y si estaba seleccionada se
// vuelve a "Operativo" automáticamente).
function filtrarTipoJornadaSegunPersonal() {
    const tipoPersonal = selectTipoPersonal.val();
    const opcionSupervisor = selectTipoJornada.find('option[value="ADMINISTRATIVO"]');

    if (tipoPersonal === 'AUXILIAR') {
        if (selectTipoJornada.val() === 'ADMINISTRATIVO') {
            selectTipoJornada.val('OPERATIVO').trigger('change');
        }
        opcionSupervisor.prop('disabled', true).hide();
    } else {
        opcionSupervisor.prop('disabled', false).show();
    }

    selectTipoJornada.trigger('change.select2');
}

selectPlanta.on('change', cargarPersonalAsignado);
selectTipoPersonal.on('change', cargarPersonalAsignado);
selectTipoPersonal.on('change', filtrarTipoJornadaSegunPersonal);

// Al cambiar la jornada no se cambia la clasificación
// del trabajador, pero se mantiene actualizado el selector.
selectTipoJornada.on('change', cargarPersonalAsignado);

cargarPersonalAsignado();
filtrarTipoJornadaSegunPersonal();


    /*
     * ==========================================================
     * HORA 12H (AM/PM) -> MINUTOS DEL DIA (24H)
     * ==========================================================
     *
     * Hora de Entrada / Hora de Salida ahora se escriben en
     * formato 12 horas con AM/PM (ej. "07:00 AM", "04:35 PM"),
     * igual que en Control Cargues. Acepta también "HH:MM" /
     * "HH:MM:SS" sin AM/PM por compatibilidad con datos previos.
     * Devuelve null si el valor no se puede interpretar.
     */
    function convertirHoraAMinutos24(valor) {

        if (!valor) {
            return null;
        }

        var texto = String(valor).trim();

        var match = texto.match(
            /^(\d{1,2}):(\d{2})(?::\d{2})?\s*([AaPp]\.?\s*[Mm]\.?)?$/
        );

        if (!match) {
            return null;
        }

        var horas = parseInt(match[1], 10);
        var minutos = parseInt(match[2], 10);

        var meridiano = match[3]
            ? match[3].toUpperCase().replace(/[.\s]/g, '')
            : null;

        if (meridiano === 'AM') {
            if (horas === 12) {
                horas = 0;
            }
        } else if (meridiano === 'PM') {
            if (horas !== 12) {
                horas += 12;
            }
        }

        return (horas * 60) + minutos;
    }

    function formatearHora24(totalMinutos) {

        var horas = Math.floor(totalMinutos / 60);
        var minutos = totalMinutos % 60;

        return String(horas).padStart(2, '0') +
            ':' +
            String(minutos).padStart(2, '0');
    }

    function calcularHorasJornada() {

    var entradaValor = $('[name="CASI_HORAENTRADA"]').val();
    var salidaValor = $('[name="CASI_HORASALIDA"]').val();
    var planta = $('[name="PLNT_ID"]').val();

    var tipoPersonal = $('[name="CASI_TIPO_PERSONAL"]').val();
    var tipoJornada = $('[name="CASI_TIPO_JORNADA"]').val();
    var diaDescanso = $('[name="CASI_DIA_DESCANSO"]').val();

    if (!entradaValor || !salidaValor) {
        $('[name="CASI_HORASTRABAJADAS"]').val('');
        $('[name="CASI_HORASEXTRAS"]').val('');
        return;
    }

    var minutosEntrada = convertirHoraAMinutos24(entradaValor);
    var minutosSalida = convertirHoraAMinutos24(salidaValor);

    if (minutosEntrada === null || minutosSalida === null) {
        $('[name="CASI_HORASTRABAJADAS"]').val('');
        $('[name="CASI_HORASEXTRAS"]').val('');
        return;
    }

    // String "HH:MM" en 24 horas, para las comparaciones de texto
    // más abajo (ej. entrada < '09:00').
    var entrada = formatearHora24(minutosEntrada);
    var salida = formatearHora24(minutosSalida);

    // Si la salida es menor que la entrada,
    // se considera que terminó al día siguiente.
    if (minutosSalida < minutosEntrada) {
        minutosSalida += 24 * 60;
    }

    var minutosTotales =
        minutosSalida - minutosEntrada;

    var minutosTrabajados;
    var minutosExtras = 0;
    var horaInicioExtra = null;
    var permanenciaNormal;

    // Dia de la semana de CASI_FECHA, para el caso especial del
    // sabado del Supervisor (permanencia 0, todo es extra).
    var fechaValor = $('[name="CASI_FECHA"]').val();
    var esSabado = false;
    if (fechaValor) {
        var partesFecha = fechaValor.split('-');
        if (partesFecha.length === 3) {
            var fechaObj = new Date(
                parseInt(partesFecha[0], 10),
                parseInt(partesFecha[1], 10) - 1,
                parseInt(partesFecha[2], 10)
            );
            esSabado = fechaObj.getDay() === 6;
        }
    }

/*
 * ==========================================================
 * DETERMINAR PERMANENCIA NORMAL (umbral de horas ordinarias)
 * ==========================================================
 *
 * Igual que en el servidor: el umbral NO depende de Planta ni
 * de Grupo, solo del Tipo de Jornada (y de si el Auxiliar
 * tiene Dia de Descanso Programado).
 */
if (tipoJornada === 'ADMINISTRATIVO') {
    // Supervisor: lunes a viernes, 10h de permanencia (9h
    // pagadas). Sabado: todo el tiempo trabajado es extra.
    permanenciaNormal = esSabado ? 0 : (10 * 60);
} else {
    // Auxiliar: 8h de permanencia (7h pagadas), o 9.4h si
    // tiene Dia de Descanso Programado (8.4h pagadas).
    permanenciaNormal =
        (diaDescanso === '1' || diaDescanso === 1)
            ? Math.round(9.4 * 60)
            : (8 * 60);
}

horaInicioExtra = minutosEntrada + permanenciaNormal;

minutosTrabajados = minutosTotales;

// Almuerzo no remunerado: se descuenta al completar la
// permanencia normal. Para el sabado del Supervisor
// (permanencia 0) se descuenta solo si se trabajaron 6 horas
// o mas, para no restarla en jornadas cortas de sabado.
var umbralDescuentoAlmuerzo = permanenciaNormal > 0
    ? permanenciaNormal
    : (6 * 60);

if (minutosTrabajados >= umbralDescuentoAlmuerzo) {
    minutosTrabajados -= 60;
}

// Extras solo despues de completar la permanencia normal.
if (minutosSalida > horaInicioExtra) {
    minutosExtras = minutosSalida - horaInicioExtra;
}
    var horasTrabajadas =
        minutosTrabajados / 60;

    var horasExtras =
        minutosExtras / 60;

    $('[name="CASI_HORASTRABAJADAS"]')
        .val(horasTrabajadas.toFixed(2));

    $('[name="CASI_HORASEXTRAS"]')
        .val(horasExtras.toFixed(2));
}

    $('[name="CASI_HORAENTRADA"], [name="CASI_HORASALIDA"]')
        .on('change input', function () {
            calcularHorasJornada();
        });
    $('[name="PLNT_ID"]').on('change', function () {
    calcularHorasJornada();
});

    $('[name="CASI_TIPO_PERSONAL"], [name="CASI_TIPO_JORNADA"], [name="CASI_DIA_DESCANSO"], [name="CASI_FECHA"]')
    .on('change', function () {
        calcularHorasJornada();
    });

   // También calcula automáticamente al abrir Editar.
    calcularHorasJornada();

    /*
     * Mostrar Hora de Salida, Horas Trabajadas y Horas Extras solo al editar:
     * - Con internet: vista Editar normal
     * - Sin internet: edición de un registro pendiente
     */
    const bloqueSalida = $('#bloque-salida');
    const esEdicion = String(bloqueSalida.data('edicion')) === '1';
    const esEdicionPendiente = new URLSearchParams(window.location.search)
        .has('sanimax_editar_pendiente');

    if (esEdicion || esEdicionPendiente) {
        bloqueSalida.show();
        bloqueSalida.find(':input').prop('disabled', false);

        // Recalcular después de que la capa offline rellene el formulario
        setTimeout(calcularHorasJornada, 800);
    } else {
        bloqueSalida.hide();
        bloqueSalida.find(':input').prop('disabled', true);
    }

});

</script>
@endpush
</div>
@push('scripts')
<script>
$(function () {

    /*
     * ==========================================================
     * SINCRONIZACIÓN OFFLINE - ASISTENCIAS JORNADAS
     * ==========================================================
     */

    $('form').on('submit', function (e) {

        // Con Internet: Laravel procesa normalmente.
        if (navigator.onLine) {
            return true;
        }

        // Sin Internet: detenemos el envío normal.
        e.preventDefault();

        const personalId = $('#TERC_ID').val();

        const personalVacio = !personalId ||
            (Array.isArray(personalId) && personalId.length === 0);

if (personalVacio) {
    alert(
        'No se puede guardar la asistencia sin seleccionar ' +
        'el Personal Asignado. Selecciona una persona e intenta de nuevo.'
    );
    return;
}

        const formulario = $(this);

        const datos = {};

        // Igual que la sincronización global (obtenerDatosFormulario en
        // offline-sync.blade.php): si varios campos comparten el mismo
        // "name" (como "TERC_ID[]" al seleccionar varias personas), se
        // acumulan en un array en vez de sobrescribirse uno a otro.
        formulario.serializeArray().forEach(function (campo) {
            if (Object.prototype.hasOwnProperty.call(datos, campo.name)) {
                if (!Array.isArray(datos[campo.name])) {
                    datos[campo.name] = [datos[campo.name]];
                }
                datos[campo.name].push(campo.value);
            } else {
                datos[campo.name] = campo.value;
            }
        });

        // Crear = POST / Editar = PUT
        let metodo = 'POST';
        let tipoOperacion = 'CREAR_ASISTENCIA_JORNADA';

        const metodoLaravel =
            formulario.find('input[name="_method"]').val();

        if (metodoLaravel) {

            metodo = metodoLaravel.toUpperCase();

            if (metodo === 'PUT') {
                tipoOperacion = 'EDITAR_ASISTENCIA_JORNADA';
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

            // Limpiar también los campos calculados
            $('[name="CASI_HORASTRABAJADAS"]').val('');
            $('[name="CASI_HORASEXTRAS"]').val('');
        }

    });

});
</script>
@endpush