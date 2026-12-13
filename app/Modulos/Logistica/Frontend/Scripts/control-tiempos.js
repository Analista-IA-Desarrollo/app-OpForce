var timeLimit = null;
var data = null;
var procesos = null;
var tiposprocesos = null;
var tipostransportes = null;
var origenes = null;
var turnos = null;
var urlSaveData = null;
var urlReadData = null;
var iconosCalif = {'OK': '🟢', 'NC': '🔴'};

$(function() {
    $('#company').addClass('d-inline-block w-auto');
    $('#work-date').addClass('d-inline-block w-auto');
    $('#employee-select').addClass('d-inline-block w-auto');


    $.each(data, function(i, item) {
        $('#employee-select').append(`<option value="${i}">${item}</option>`);
    });

    $('#add-employee-btn').click(function() {
        var employeeId = $('#employee-select').val();
        var employeeName = $("#employee-select option:selected").text();
        
        if (employeeId) {
            var item = {'TERC_ID': employeeId, 'TERC_NOMBRE': employeeName};
            addRow(item);
        } else {
            alert('Por favor, seleccione un empleado.');
        }
    });

    $('#data-table').on('click', '.delete-btn', function() {
        var row = $(this).closest('tr');

        toastr.warning("<br/><button type='button' id='confirmationButtonYes' class='btn clear'>Sí</button>",'¿Estás seguro de que quieres eliminar esta fila?',
          {
              closeButton: false,
              allowHtml: true,
              onShown: function (toast) {
                  $("#confirmationButtonYes").click(function(){
                    row.remove();
                  });
                }
          });
    });


    $('#data-table').on('click', '.play-btn', function() {
        var row = $(this).closest('tr');
        startTimmer(row);
    });

    $('#data-table').on('click', '.stop-btn', function() {
        var row = $(this).closest('tr');
        var stopTime = new Date();
        var stopTimeText = stopTime.toLocaleTimeString();
        var startTime = row.data('startDTime');
        var timeDifference = calculateDifferenceInMinutes(startTime, stopTime);

        if (timeDifference > 0) {
            clearInterval(row.data('intervalId'));
            row.find('.stop-time').text(stopTimeText);
            row.find('.time-difference').text(timeDifference + ' mins');
            updateCalifAndProgress(row, timeDifference);

            collectAndSendData(row);

            row.find('.play-btn').remove();
            row.find('.stop-btn').remove();
            row.find('.reload-btn').remove();
            row.find('.delete-btn').attr('disabled', true).text('👁️');
            row.find('.progress-bar').removeClass('progress-bar-striped active');
        } else {
            toastr.error('El tiempo transcurrido no puede ser negativo.', 'Error');
        }                
    });

    $('#data-table').on('click', '.reload-btn', function() {
        var row = $(this).closest('tr');
        resetRow(row);
    });

    $('#start-all-btn').click(function() {
        $('#data-table tbody tr').each(function() {
            var row = $(this);
            var stopTime = row.find('.stop-time').text();
            if (stopTime === '') {
                updateClockAndCalif(row);
            }
        });
        $(this).prop('disabled', true);
    });

    $('#stop-all-btn').click(function() {
        $('#data-table tbody tr').each(function() {
            var row = $(this);
            var stopTime = row.find('.stop-time').text();
            if (stopTime === '') {
                clearInterval(row.data('intervalId'));
                var currentTime = new Date();
                var startTime = row.data('startDTime');
                var timeDifference = calculateDifferenceInMinutes(startTime, currentTime);
                row.find('.stop-time').text(currentTime.toISOString().slice(11, 16));
                row.find('.time-difference').text(timeDifference + ' mins');
                updateCalifAndProgress(row, timeDifference);
                row.find('.play-btn').remove();
                row.find('.reset-btn').remove();
                row.find('.stop-btn').remove();
            }
        });
        $(this).prop('disabled', true);
        $('#start-all-btn').prop('disabled', false);
    });

    /**
     * Valida los campos de fecha, empresa, vehículos, andenes, horas de inicio y turnos de trabajo en una tabla,
     * mostrando mensajes de error si falta alguno de estos campos y habilitando la acción de iniciar turno si todo es correcto.
     */
    $('#assign-start-all-btn').click(function() {
        var company = $('#company').val();
        var workDate = $('#work-date').val();
        var rowCount = $('#data-table >tbody >tr').length;

        if (company === '') {
            return toastr.error('La empresa es obligatoria.', 'Error');
        }

        if (rowCount === 0) {
            return toastr.error('No se puede iniciar turno sin agregar empleados.', 'Error');
        }

        if (workDate === '') {
            return toastr.error('Debe ingresar fecha y hora para iniciar turno.', 'Error');
        }

        var errors = {
            isCarEmpty: false,
            isAndenEmpty: false,
            isHourEmpty: false,
            isTurnEmpty: false
        };

        $('#data-table tbody tr').each(function() {
            var row = $(this);
            var car = row.find('.vehiculo-select').val();
            var anden = row.find('.anden-select').val();
            var horaIni = row.find('.start-time').val();
            var turn = row.find('.turno-select').val();

            if (!car) errors.isCarEmpty = true;
            if (!anden) errors.isAndenEmpty = true;
            if (!horaIni) errors.isHourEmpty = true;
            if (!turn) errors.isTurnEmpty = true;
        });

        if (errors.isCarEmpty) {
            return toastr.error('Hay registros que no indican el identificador del vehículo.', 'Error');
        }

        if (errors.isAndenEmpty) {
            return toastr.error('Hay registros que no indican el identificador del andén.', 'Error');
        }

        if (errors.isHourEmpty) {
            return toastr.error('Falta una o más horas de inicio de labores.', 'Error');
        }

        if (errors.isTurnEmpty) {
            return toastr.error('Falta uno o más turnos de trabajo.', 'Error');
        }

        // Si no hay errores, ejecutar la acción para iniciar el turno
        $('#data-table tbody tr').each(function() {
            var row = $(this);
            row.find('.play-btn').click();
        });
    });


    $('#data-table').on('change', '.start-time', function() {
        var row = $(this).closest('tr');
        var stopTime = row.find('.stop-time').text();
    });

    $('#company').change(function() {
        var company = $(this).val();
        if (company != 'undefined' && company > 0) {
            $('#work-date').prop('disabled', false);
        }
    });

    $('#dttmpicker_work-date').on('dp.change', function(e) {
        var workDate = $('#work-date').val();
        var turnId = $('#turn').val();
        ajaxGetData(urlReadData + workDate, 'loadReadData', null, 'GET', null);
    });

});

function resetRow(row) {
    var timeNow = moment().format('HH:mm:ss');

    clearInterval(row.data('intervalId'));
    row.find('.start-time').val(timeNow).removeAttr('disabled');
    row.find('.stop-time').text('');
    row.find('.time-difference').text('');
    row.find('.progress-bar').css('width', '0%').text('');
    row.find('.calif-icon').html('');
    row.find('.play-btn').removeClass('hidden');
    row.find('.stop-btn').addClass('hidden');

    row.removeClass('blink-warning blink-danger');
    row.find('.progress-bar')
        .removeClass('progress-bar-warning progress-bar-danger')
        .addClass('progress-bar-success');

    row.find('input, select').removeAttr('disabled');
}


function calculateDifferenceInMinutes(startTime, currentTime) {
    var difference = currentTime - startTime;
    return (difference / 1000 / 60).toFixed(2);
}

function updateCalifAndProgress(row, timeDifference) {
    var progressPosi = ((timeDifference / timeLimit) * 100).toFixed(2);
    changeProgressClass(row, progressPosi, true);

    var califIcon = row.find('.calif-icon');
    if (timeDifference <= timeLimit) {
        califIcon.html('🟢').removeClass('calif-bad').addClass('calif-good');
    } else {
        califIcon.html('🔴').removeClass('calif-good').addClass('calif-bad');
    }
}

function updateClockAndCalif(row) {
    clearInterval(row.data('intervalId'));

    let workDate = $('#work-date').val();
    let startTime = row.find('.start-time').val();
    var startDTime = new Date(workDate + 'T' + startTime);

    row.data('startDTime', startDTime);

    var intervalId = setInterval(function() {
        var currentTime = new Date();
        var timeDifference = calculateDifferenceInMinutes(startDTime, currentTime);
        row.find('.time-difference').text(timeDifference + ' mins');
        updateCalifAndProgress(row, timeDifference);
    }, 1000);
    row.data('intervalId', intervalId);
    row.find('.play-btn').addClass('hidden');
    row.find('.stop-btn').removeClass('hidden');
}


function collectAndSendData(row) {
    // Crear un array para almacenar los datos de cada fila
    var tableData = [];

    var rowId = row.find('.id').text();
    var timeDiffText = row.find('.time-difference').text(); // Diferencia en Minutos
    var timeDiffNum = parseFloat(timeDiffText.replace(' mins', ''));
    var progressNum = ((timeDiffNum / timeLimit) * 100).toFixed(2);
    var calif = progressNum <= 100 ? 'OK' : 'NC';

    // Recolectar datos de cada celda en la fila
    var rowData = {
        id:       rowId,
        company:  $('#company').val(),
        turn:     row.find('.turno-select').val(),
        workDate: $('#work-date').val(),
        nombre:   row.find('td').eq(1).text(),
        startTime: convertirAHoraMilitar(row.find('.start-time').val()),
        stopTime: convertirAHoraMilitar(row.find('.stop-time').text()),
        timeDifference: timeDiffNum,
        progress: progressNum,
        calif:    calif,
        anden:    row.find('.anden-select').val().toUpperCase(),
        vehiculo: row.find('.vehiculo-select').val().toUpperCase(),
        proceso:  row.find('.proceso-select').val(),
        tipoproceso:  row.find('.tipoproceso-select').val(),
        tipotransporte:  row.find('.tipotransporte-select').val(),
        origen:   row.find('.origen-select').val(),
        destino:  row.find('.destino-select').val()
    };

    // Añadir los datos de la fila al array
    tableData.push(rowData);

    ajaxGetData(urlSaveData, 'doneSaveData', JSON.stringify({data: tableData}), 'POST', row);
}


/**
 * Inicia el contador y guarda el registro si es necesario.
 * 
 * @param {jQuery} row - El objeto jQuery de la fila (`<tr>`).
 * @param boolean save - Si es true, se debe guardar el registro.
 */
function startTimmer(row, save = true) {
    const isEmpty = value => value === '' || value == null;

    // Obtener valores
    const valores = {
        car: row.find('.vehiculo-select').val(),
        anden: row.find('.anden-select').val(),
        horaIni: row.find('.start-time').val(),
        turn: row.find('.turno-select').val(),
        proceso: row.find('.proceso-select').val(),
        origen: row.find('.origen-select').val(),
        destino: row.find('.destino-select').val(),
        tipotransporte: row.find('.tipotransporte-select').val(),
        stopTime: row.find('.stop-time').text()
    };

    // Campos requeridos
    const camposRequeridos = [
        { valor: valores.car, nombre: 'Vehículo' },
        { valor: valores.anden, nombre: 'Andén' },
        { valor: valores.horaIni, nombre: 'Hora de inicio' },
        { valor: valores.turn, nombre: 'Turno' },
        { valor: valores.origen, nombre: 'Origen' },
        { valor: valores.destino, nombre: 'Destino' },
        { valor: valores.tipotransporte, nombre: 'Tipo de transporte' }
    ];

    const campoFaltante = camposRequeridos.find(campo => isEmpty(campo.valor));
    if (campoFaltante) {
        toastr.error(`Falta completar: ${campoFaltante.nombre}`, 'Error');
        return;
    }

    // Validaciones de negocio
    if (valores.proceso === 'CARGUE' && valores.destino === 'NO APLICA') {
        toastr.error('En "CARGUE" no puede ser el destino "NO APLICA".', 'Error');
        return;
    }

    if (valores.proceso === 'DESCARGUE' && valores.origen === 'NO APLICA') {
        toastr.error('En "DESCARGUE" no puede ser el origen "NO APLICA".', 'Error');
        return;
    }

    // Ejecutar lógica del timer
    if (valores.stopTime === '') {
        updateClockAndCalif(row);
    }

    if (save) {
        collectAndSendData(row);
    }

    // Deshabilitar controles
    row.find('.start-time').prop('disabled', true);
    row.find('.progress-bar').addClass('progress-bar-striped active');
    row.find('input, select').not('.stop-button').attr('disabled', true);
}

/**
 * Función asíncrona llamada desde ajaxGetData para procesar resultado de urlSaveData
 * 
 * @param {Object} $data Contiene los datos del registro guardado/actualizado.
 */
function doneSaveData($data, textStatus, jqXHR, $row) {
    if (!jQuery.isEmptyObject($data)) {
        var rowId = $row.find('.id');
        var id = rowId.text();
        if(id.split('_').length === 1){
            rowId.text(id + '_' + $data.id[0]);
        }
        toastr['success']($data.message, 'Success');
    }
};

/**
 * Función asíncrona llamada desde ajaxGetData para procesar resultado de urlReadData+workDate
 * 
 * @param {Object} $data Contiene los datos para cargar en la tabla.
 */
function loadReadData($data, textStatus, jqXHR) {
    var data = $data.original;
    if (!jQuery.isEmptyObject(data)) {
        toastr['info']('Hay registros de tiempos para esta fecha, se cargarán en la tabla.', 'Info');
        $("#data-table> tbody").empty();

        data.forEach(function(item) {
            var row = addRow(item);
            row.find('.turno-select').val(item.TISE_TURNO);
            row.find('.proceso-select').val(item.TISE_PROCESO);
            row.find('.tipoproceso-select').val(item.TISE_TIPO_PROCESO);
            row.find('.tipotransporte-select').val(item.TISE_TIPO_TRANSPORTE);
            row.find('.origen-select').val(item.TISE_ORIGEN);
            row.find('.destino-select').val(item.TISE_DESTINO);
            if (item.TISE_FINJORNADA != null) {
                row.find('.stop-time').html(item.TISE_FINJORNADA);
                row.find('.start-time').attr('disabled', true);
            }
            if (item.TISE_METRICA != null) {
                row.find('.time-difference').html(item.TISE_METRICA); 
            }

            changeProgressClass(row, item.TISE_PROGRESO);
            $('#data-table tbody').append(row);

            if (item.TISE_CALIFICACION == null || item.TISE_FINJORNADA == null) {
                startTimmer(row, save=false);
            }

            row.find('input, select').attr('disabled', true);
            $('#assign-start-all-btn').prop('disabled', true);
        });
    } else {
        $("#data-table> tbody").empty();
        $('#assign-start-all-btn').prop('disabled', false);
    }
};


/**
 * Crea una nueva fila con datos de `item` y la inserta en la tabla. 
 * La fila incluye campos de texto, selectores y botones de acción, basados en los valores proporcionados.
 * 
 * @param {Object} item - El objeto que contiene los datos para llenar las celdas de la fila.
 * @returns {jQuery} row - El objeto jQuery de la fila (`<tr>`) recién creada.
 */
function addRow(item) {

    var iconCalif = item.TISE_CALIFICACION != null
        ? iconosCalif[item.TISE_CALIFICACION]
        : '';

    var buttons = item.TISE_CALIFICACION != null
        ? '<button class="delete-btn" disabled>👁️</button>'
        : '<button class="play-btn">▶️</button>' +
          '<button class="stop-btn hidden">⏹️</button>' +
          '<button class="reload-btn">🔄</button>' +
          '<button class="delete-btn">🗑️</button>';

    // Columnas agrupadas en pares (andén/vehículo, tipo de proceso/transporte, origen/destino,
    // inicio/fin) para que la tabla quepa en pantalla sin cortar el texto de los selectores.
    // Todo se ubica por clase (.anden-select, .stop-time, …): la posición de la celda no importa,
    // salvo el nombre, que sigue siendo la segunda celda.
    var opciones = function (lista, vacia) {
        return (vacia ? '<option value=""></option>' : '') + lista.map(function (o) {
            return '<option value="' + o[0] + '">' + o[1] + '</option>';
        }).join('');
    };
    var row = $(
        '<tr>' +
            '<td class="id">' + item.TERC_ID + (item.TISE_ID ? '_' + item.TISE_ID : '') + '</td>' +
            '<td class="ct-nombre">' + item.TERC_NOMBRE + '</td>' +
            '<td><div class="ct-par">' +
                '<input type="text" class="form-control anden-select" placeholder="Andén" title="Andén" aria-label="Andén" value="' + (item.TISE_ANDEN ?? '') + '">' +
                '<input type="text" class="form-control vehiculo-select" placeholder="Vehículo" title="Vehículo" aria-label="Vehículo" value="' + (item.TISE_VEHICULO ?? '') + '">' +
            '</div></td>' +
            '<td><select class="form-control turno-select" required aria-label="Turno">' +
                opciones(turnos.map(v => [v, v])) +
            '</select></td>' +
            '<td><select class="form-control proceso-select" required aria-label="Proceso">' +
                opciones(procesos.map(v => [v, v])) +
            '</select></td>' +
            '<td><div class="ct-par">' +
                '<select class="form-control tipoproceso-select" title="Tipo de proceso" aria-label="Tipo de proceso">' +
                    opciones(Object.entries(tiposprocesos), true) +
                '</select>' +
                '<select class="form-control tipotransporte-select" required title="Tipo de transporte" aria-label="Tipo de transporte">' +
                    opciones(Object.entries(tipostransportes), true) +
                '</select>' +
            '</div></td>' +
            '<td><div class="ct-par">' +
                '<select class="form-control origen-select" required title="Origen" aria-label="Origen">' +
                    opciones(origenes.map(v => [v, v])) +
                '</select>' +
                '<select class="form-control destino-select" required title="Destino" aria-label="Destino">' +
                    opciones(origenes.map(v => [v, v])) +
                '</select>' +
            '</div></td>' +
            '<td><div class="ct-par">' +
                '<input type="time" class="form-control start-time" aria-label="Hora de inicio" value="' + (item.TISE_INICIOJORNADA ?? '') + '" step="60">' +
                '<span class="ct-fin">Fin <b class="stop-time"></b></span>' +
            '</div></td>' +
            '<td class="time-difference"></td>' +
            '<td class="progreso"><div class="progress"><div class="progress-bar progress-bar-success" role="progressbar"></div></div></td>' +
            '<td class="calif-icon">' + iconCalif + '</td>' +
            '<td class="ct-acc">' + buttons + '</td>' +
        '</tr>'
    );

    row.find('.proceso-select').trigger('change');
    $('#data-table tbody').prepend(row);
    return row;
}

/**
 * Actualiza la clase de la barra de progreso y el estilo de parpadeo en función de la posición del progreso.
 * 
 * @param {jQuery} row - El elemento de la fila que contiene la barra de progreso.
 * @param {number} progressPosi - El valor de progreso en porcentaje.
 * @param {boolean} [blink=false] - Indica si se debe aplicar una clase de parpadeo a la fila.
 */
function changeProgressClass(row, progressPosi, blink=false) {
    var progressBar = row.find('.progress-bar');

    progressPosi = progressPosi ?? 0;
    var progressWidth = Math.max(0, Math.min(progressPosi, 100)) + '%'; // Asegura que el valor esté entre 0 y 100

    progressBar.width(progressWidth)
                .text(progressPosi + '%');

    if (progressPosi > 75) {
        progressBar.removeClass('progress-bar-warning progress-bar-success')
                    .addClass('progress-bar-danger');
        blink ? row.removeClass('blink-warning').addClass('blink-danger') : null;
    } else if (progressPosi > 51 && progressPosi < 75) {
        progressBar.removeClass('progress-bar-danger progress-bar-success')
                    .addClass('progress-bar-warning');
        blink ? row.removeClass('blink-danger').addClass('blink-warning') : null;
    }
}

/**
 * Verifica si el campo de fecha está lleno y habilita o deshabilita el botón "start-all".
 * 
 */
function checkDateTimeFields() {
    var date = $('#work-date').val();
    $('#start-all-btn').prop('disabled', !date);
}

/**
 * Convierte una hora en formato de 12 horas (con AM/PM) a formato militar (24 horas).
 *
 * @param {string} hora12 - La hora en formato de 12 horas (ej. "02:30:45 p.m." o "11:15 a.m.").
 * @returns {string|null} La hora en formato militar (24 horas), o `null` si la entrada está vacía.
 */
function convertirAHoraMilitar(hora12) {
    if (hora12) {
        let [hora, periodo] = hora12.split(' ');
        let [horas, minutos, segundos = '00'] = hora.split(':');
        horas = parseInt(horas);

        if (periodo && periodo.toLowerCase() === 'p.m.' && horas < 12) {
            horas += 12;
        }

        if (periodo && periodo.toLowerCase() === 'a.m.' && horas === 12) {
            horas = 0;
        }

        horas = horas.toString().padStart(2, '0');
        return `${horas}:${minutos}:${segundos}`;
    }
    return null;
}