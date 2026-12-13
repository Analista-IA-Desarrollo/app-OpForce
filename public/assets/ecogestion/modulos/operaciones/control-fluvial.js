var urlIndex = null;
var urlSaveData = null;
var urlReadData = null;
var lastDate = null;

$(function() {
    $('#dttmpicker_TIFL_FECHA_INICIO').on('dp.change', function(e) {
        if(e.date){
            const workDate = e.date.format('YYYY-MM-DD HH:mm');
            if(workDate!==lastDate){
                ajaxGetData(urlReadData + workDate, 'loadReadData', null, 'GET', null);
                lastDate = workDate;
            }
        }
    }).trigger('dp.change');

    /*
    $('#TIFL_EMBARCACION').change(function() {
        const metricaLast = $(this).find('option:selected').data('metricaLast');
        $('#TIFL_METRICA_ACTUAL').val(metricaLast ?? 0).trigger('change');
    }).trigger('change');
    */

    $('#TIFL_INDISPONIBILIDAD').change(function() {
        const checkIndisp = $(this).is(':checked');

        $('#formTiempo').toggle(!checkIndisp)
            .find(':input[req], .dttmpicker[req]')
            .prop('required', !checkIndisp);
        $('#formIndisp').toggle(checkIndisp)
            .find(':input[req], .dttmpicker[req]')
            .prop('required', checkIndisp);
    }).trigger('change');

    $('#TIFL_CAUSAL_INDISPONIBILIDAD').change(function() {
        const causal = $(this).val();
        const disable = causal.indexOf('MTTO_')===-1;
        const $selects = $('#TIFL_CAUSAL_MANTENIMIENTO, #TIFL_MTTO_DOCUMENTO');

        $selects.prop('disabled', disable);
        if(disable){
            $selects.val(null).trigger('change');
        }
    });

    $('#saveTiempo').on('click', function(e) {
        e.preventDefault();
        saveData('formTiempo');
    });

    $('#saveIndisp').on('click', function(e) {
        e.preventDefault();
        saveData('formIndisp');
    });
});


/**
 * Envía los datos al servidor.
 * @param {string} form - ID del contenedor de formulario a procesar.
 */
async function saveData(form) {
    $('#msgModalLoading').modal('show');

    // Validar campos requeridos
    const isValid = validateRequiredFields(['formHeader', form]);

    if (isValid) {
        try {
            // Recopilar datos de los inputs
            let formData = new FormData();
            formData = await getFields('formHeader', formData);
            formData = await getFields(form, formData);
            ajaxGetData(urlSaveData, 'doneSaveData', formData, 'POST', formData);
        } catch (error) {
            $('#msgModalLoading').modal('hide');
            console.error('Error al procesar los datos:', error);
            toastr['error']('Error procesando los datos. Inténtelo nuevamente o contacte con el administrador.');
        }
    } else {
        $('#msgModalLoading').modal('hide');
        toastr['error']('Por favor, complete todos los campos requeridos.');
    }
}

/**
 * Valida si todos los campos con "required" en un grupo están completos.
 * @param {Array<string>} groupIds - IDs de los contenedores de formulario a validar.
 * @returns {boolean} True si todos los campos requeridos están completos, False si falta alguno.
 */
function validateRequiredFields(groupIds) {
    let isValid = true; // Asumimos que todos los campos son válidos inicialmente

    groupIds.forEach(idGroup => {
        $(`#${idGroup}`).find('[required]').each(function() {
            const value = $(this).val(); // Obtener el valor del campo

            // Validar valor vacío
            if (!value) {
                isValid = false; // Si un campo requerido está vacío, no es válido
                $(this).addClass('is-invalid'); // Agregar clase para destacar error
            } else {
                $(this).removeClass('is-invalid'); // Quitar la clase si es válido
            }
        });
    });

    return isValid;
}


/**
 * Recopila los datos de los inputs de un contenedor.
 * @param {string} idGroup - ID del contenedor de formulario.
 * @param {FormData} formData - Objeto FormData para agregar datos.
 * @returns {Promise<FormData>} Promesa que resuelve el FormData completo.
 */
function getFields(idGroup, formData) {
    return new Promise((resolve, reject) => {
        try {
            $('#' + idGroup).find('input, select, textarea').each(function() {
                const name = $(this).attr('name');
                if (name) {
                    if ($(this).attr('type') === 'file') {
                        const file = $(this)[0].files[0];
                        if (file) {
                            formData.append(name, file); // Agregar archivo al FormData
                        }
                    } else if ($(this).is(':checkbox')) {
                        formData.append(name, $(this).is(':checked'));
                    } else {
                        formData.append(name, $(this).val());
                    }
                }
            });
            resolve(formData);
        } catch (error) {
            reject(error);
        }
    });
}

/**
 * Función asíncrona llamada desde ajaxGetData para procesar resultado de urlSaveData
 * 
 * @param {Object} $data Contiene los datos del registro guardado/actualizado.
 */
function doneSaveData($data, textStatus, jqXHR, formData) {
    if (!jQuery.isEmptyObject($data)) {
        addRow($data.model);
        clearForm();
        // $('#msgModalLoading').modal('hide');
        toastr['success']($data.message ?? $data.msg);
    }
};

/**
 * Resetea los input del formulario
 * 
 */
function clearForm() {
    $('#formTiempo :input, #formIndisp :input').each(function(){
        $(this).val(null).trigger('change');
    });

    $('#formIndisp .dttmpicker').data('DateTimePicker').clear();
};

/**
 * Función asíncrona llamada desde ajaxGetData para procesar resultado de urlReadData+workDate
 * 
 * @param {Object} $data Contiene los datos para cargar en la tabla.
 */
function loadReadData(data, textStatus, jqXHR) {
    $("#tb-fluvial> tbody").empty();
    $("#tb-indisp> tbody").empty();

    if (!jQuery.isEmptyObject(data.fluvial)) {
        data.fluvial.forEach(function(item) {
            let $row = addRow(item);
            $('#tb-fluvial tbody').append($row);
        });
    }

    if (!jQuery.isEmptyObject(data.indisp)) {
        data.indisp.forEach(function(item) {
            let $row = addRow(item);
            $('#tb-indisp tbody').append($row);
        });
    }
};


/**
 * Crea una nueva fila con datos de `item` y la inserta en la tabla. 
 * La fila incluye campos de texto, selectores y botones de acción, basados en los valores proporcionados.
 * 
 * @param {FormData|json} data - El objeto que contiene los datos para llenar las celdas de la fila.
 * @returns {jQuery} row - El objeto jQuery de la fila (`<tr>`) recién creada.
 */
function addRow(model) {
    const type = model.TIFL_FECHA_FIN === undefined ? 'fluvial' : 'indisp';
    const embarcacion = $('#TIFL_EMBARCACION option:selected').text();
    const ruta = $('#TIFL_RUTA option:selected').text();
    const causalIndis = $('#TIFL_CAUSAL_INDISPONIBILIDAD option:selected').text();
    const causalMtto = $('#TIFL_CAUSAL_MANTENIMIENTO option:selected').text();

    const buttonDel = $('<button>', {
            name: 'delete',
            class: 'btn btn-xs btn-danger btn-delete',
            'data-toggle': 'modal',
            'data-class': 'danger',
            'data-model': 'Transporte Fluvial',
            'data-method': 'DELETE',
            'data-target': '#pregModalAction',
            'data-tooltip': 'tooltip',
            'data-container': 'body',
            type: 'button',
            title: 'Borrar',
            html: '<i class="far fa-trash-can fa-fw" aria-hidden="true"></i>'
        })
        .data({
            id: model.TIFL_ID,
            descripcion: model.TIFL_ID,
            action: `${urlIndex}${model.TIFL_ID}?type=${type}`
        });

    // let employeeName = $('#EMPL_ID option:selected').val();
    let $row = type==='fluvial' 
        ?   $(`<tr>
                <td class="id">${model.TIFL_ID}</td>
                <td>${model.TIFL_FECHA_INICIO}</td>
                <td>${model.TIFL_EMBARCACION_TEXT ?? embarcacion}</td>
                <td>${model.TIFL_RUTA_TEXT ?? ruta}</td>
                <td> 
                    Personas:    ${model.TIFL_PERSONAS ?? 0}<br>
                    Semovientes: ${model.TIFL_SEMOVIENTES ?? 0}<br>
                    Motos:       ${model.TIFL_MOTOS ?? 0}<br>
                    Remesas:     ${model.TIFL_REMESAS ?? 0} Kg<br>
                    Agrícolas:   ${model.TIFL_AGRICOLAS ?? 0} Kg<br>
                    Construcción:${model.TIFL_CONSTRUCCION ?? 0} Kg
                </td>
                <td>
                    Nuevo:    ${model.TIFL_METRICA_ACTUAL ?? 0}<br>
                    Anterior: ${model.TIFL_METRICA_ANTERIOR ?? 0}
                </td>
            </tr>`)
        :   $(`<tr>
                <td class="id">${model.TIFL_ID}</td>
                <td>${model.TIFL_FECHA_INICIO}</td>
                <td>${model.TIFL_FECHA_FIN}</td>
                <td>${model.TIFL_EMBARCACION_TEXT ?? embarcacion}</td>
                <td>${model.TIFL_CAUSAL_INDISPONIBILIDAD_TEXT ?? causalIndis}</td>
                <td>${model.TIFL_CAUSAL_MANTENIMIENTO_TEXT ?? causalMtto}</td>
                <td>${model.TIFL_OBSERVACIONES ?? ''}</td>
            </tr>`);

    $row.append( $('<td>').append(buttonDel) ); // Agregar botones de acción al registro
    $(`#tb-${type} tbody`).prepend($row); // Agregar fila a la tabla

    return $row;
}

/**
 * Convierte un objeto JSON a FormData.
 * @param {object} json - Objeto JSON que será convertido.
 * @returns {FormData} FormData creado a partir del JSON.
 */
function convertToFormData(json) {
    const formData = new FormData();
    Object.keys(json).forEach(key => {
        formData.append(key, json[key]);
    });
    return formData;
}
