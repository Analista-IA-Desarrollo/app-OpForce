var timeLimit = null;
var data = null;
var procesos = null;
var origenes = null;
var turnos = null;
var urlSaveData = null;
var urlReadData = null;
var urlMediaTiempoTurno = null;

var iconosCalif = {'OK': '🟢', 'NC': '🔴'};

/* ---------- Presentación del monitor (la lógica de tiempos no cambia) ----------
   .work-date / .start-time siguen guardando la fecha y hora tal cual (de ahí se calcula);
   lo que se ve son .tt-inicio, la duración legible y la insignia de calificación. */
var MESES_TT = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
function duracionTT(minutos) {
    var m = Math.max(0, Math.round(parseFloat(minutos) || 0));
    if (m < 60) return m + ' min';
    var h = Math.floor(m / 60), r = m % 60;
    return h + ' h' + (r ? ' ' + r + ' min' : '');
}
function pintarDuracionTT(row, minutos) {
    row.find('.time-difference').text(duracionTT(minutos)).attr('title', parseFloat(minutos).toFixed(2) + ' minutos');
}
function califHtmlTT(clave) {
    if (clave === 'OK') return '<span class="tt-calif tt-calif--ok" title="Dentro del tiempo límite"><i class="fas fa-check"></i></span>';
    if (clave === 'NC') return '<span class="tt-calif tt-calif--nc" title="Superó el tiempo límite"><i class="fas fa-xmark"></i></span>';
    return '';
}
function pintarInicioTT(row) {
    var f = row.find('.work-date').text(), h = row.find('.start-time').text(), el = row.find('.tt-inicio');
    if (!el.length) return;
    var p = /^(\d{4})-(\d{2})-(\d{2})/.exec(f || ''), hoy = moment().format('YYYY-MM-DD');
    var dia = !p ? '' : (f.slice(0, 10) === hoy ? 'Hoy' : (+p[3]) + ' ' + MESES_TT[+p[2] - 1]);
    el.html('<b>' + (h || '').slice(0, 5) + '</b>' + (dia ? '<small>' + dia + '</small>' : '')).attr('title', (f || '') + ' ' + (h || ''));
}

$(function() {
    //Ocultar todos los controles de .panel
    $('.panel .panel-control, .panel .btn-panel').hide();

    //Mostrar/Ocultar registros finalizados
    const showAllChecked = localStorage.getItem('showAllTiempos');
    $('#showAll').prop('checked', showAllChecked === null ? true : showAllChecked === 'true');
    $('#showAll').change(function() {
        $('#table-tiemposservicios tbody tr.finish').toggleClass('hidden', !this.checked);
        localStorage.setItem('showAllTiempos', this.checked);
    });

    //Carga de datos a gráfico panelAvgTiempoTurno
    var panelAvgTiempoTurno = {};
    panelAvgTiempoTurno.dom = $('#panel_104 > .panel-chart');
    panelAvgTiempoTurno.dom.find('.typeChart').hide();
    panelAvgTiempoTurno.opt = getParametersPanel(panelAvgTiempoTurno.dom);
    ajaxGetData(urlMediaTiempoTurno, 'getAvgTiempoTurnoWeek', null, 'GET', panelAvgTiempoTurno);

    // Escuchar los eventos emitidos en el canal 'tiemposservicios'
    try{
        window.Echo.private('tiemposservicios')
            .listen('TiempoServicioSaved', (e) => {
                let tmServ = e;
                let id = tmServ.TERC_ID+'_'+tmServ.TISE_ID;

                if(tmServ.new){
                    loadReadData([tmServ], null, null, true);
                    updatePanelPill(1, tmServ.countCantidadViajes);
                    updatePanelPill(2, tmServ.countViajesCategoria);
                } else {
                    var row = $('#'+id);
                    row.removeClass('blink-warning blink-danger');
                    updateRow(row, tmServ)

                    if(tmServ.TISE_FINJORNADA === null){
                        startTimmer(row);
                    } else {
                        stopTimmer(row, tmServ.TISE_FINJORNADA);
                        // Actualiza datos del gráfico en panelAvgTiempoTurno
                        updatePanelAvgTiempoTurno(tmServ.TISE_FECHAMEDICION, tmServ.TISE_TURNO, tmServ.mediana);
                        // Actualiza datos de tabla de estadísticas
                        updateTableStats(tmServ);
                    }

                    updatePanelPill(3, tmServ.sumPromedioTiempoViajes);
                }
            });

            window.Echo.connector.pusher.connection.bind('connected', () => {
                stopUpdateTb();
            });
            window.Echo.connector.pusher.connection.bind('unavailable', () => {
                startUpdateTb();
            });
    } catch($e) {
        console.warn('Servicio broadcasting deshabilitado.')
        toastr['warning']('WebSocket deshabilitado.', 'Servicio broadcasting deshabilitado.');
        startUpdateTb();
    }
})


// Inicia timmer para actualización de tablero en caso de fallas en Echo 
function startUpdateTb() {
    stopUpdateTb();
    window.intervalUpdateTb = setInterval(function() {
        ajaxGetData(urlReadData, 'loadReadData', null, 'GET', null);
    }, 60*1000);
};

// Detiene timmer para actualización de tablero
function stopUpdateTb() {
    clearInterval(window.intervalUpdateTb);
    ajaxGetData(urlReadData, 'loadReadData', null, 'GET', null);
};


//Actualiza un panel-pill
function updatePanelPill($idPanel, $value){
    $('#panel_'+$idPanel).find('.value').html($value);
};

//Consigue los datos de la semana sin el dia actual
function getAvgTiempoTurnoWeek($result, textStatus, jqXHR, $panel){
    $panel.data = $result;
    urlMediaTiempoTurno = urlMediaTiempoTurno.replace('date=week', 'date=today');
    ajaxGetData(urlMediaTiempoTurno, 'joinAvgTiempoTurno', null, 'GET', $panel);
}
//Consigue los datos del dia actual y los concatena con los de la semana para construir el gráfico
function joinAvgTiempoTurno($result, textStatus, jqXHR, $panel){
    var allData = $panel.data.concat($result);
    buildChart(allData, textStatus, jqXHR, $panel.opt);
}
// Actualiza datos del gráfico en panelAvgTiempoTurno
function updatePanelAvgTiempoTurno(fecha, turno, mediana){
    var chart = window.chart['chart104'];
    var dia = moment(fecha).format('DD-MM');

    // Buscar la posición de la fecha en labels
    var index = chart.data.labels.indexOf(dia);
    if (index === -1) {
        //Si no exite el dia, lo agrega y ordena
        chart.data.labels.push(dia);
        chart.data.labels.sort((a, b) => moment(a, 'DD-MM') - moment(b, 'DD-MM'));
        index = chart.data.labels.indexOf(dia);
        chart.data.datasets.forEach(ds => {
            ds.data.splice(index, 0, null);
        });
    }

    // Buscar el dataset correspondiente al turno
    var dataset = chart.data.datasets.find(ds => ds.label === turno);
    if (!dataset) {
        // Crear un nuevo dataset si no existe para el turno especificado
        dataset = {
            label: turno,
            data: Array(chart.data.labels.length).fill(''), // Llenar con null para cada fecha existente
            //borderColor: 'rgb(234, 153, 153)',
            //backgroundColor: 'rgba(234, 153, 153, 0.5)',
            fill: false
        };
        chart.data.datasets.push(dataset);
    }

    // Modificar el valor de mediana en la posición correcta
    dataset.data[index] = mediana;
    // Actualizar el gráfico para reflejar los cambios
    chart.update();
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
        califIcon.html(califHtmlTT('OK')).removeClass('calif-bad').addClass('calif-good');
    } else {
        califIcon.html(califHtmlTT('NC')).removeClass('calif-good').addClass('calif-bad');
    }
}


/**
 * Función asíncrona llamada desde ajaxGetData para procesar resultado de urlSaveData
 * 
 * @$data {Object} Contiene los datos del registro guardado/actualizado.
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
 * @$data {Object} Contiene los datos para cargar en la tabla.
 */
function loadReadData($data, textStatus, jqXHR, prepend=false) {
    var data = $data.original ?? $data;
    if (!jQuery.isEmptyObject(data)) {
        if(!prepend){
            $('#table-tiemposservicios tbody tr:not(#row-template)').remove();
        }
        data.forEach(function(item) {
            var row = addRow(item, prepend);
            changeProgressClass(row, item.TISE_PROGRESO);
            if (item.TISE_FINJORNADA == null) {
                startTimmer(row);
            }
        });
    }
    $('#showAll').removeAttr('disabled');
};


/**
 * Inicia el contador para la fila
 * 
 * @param {jQuery} row - El objeto jQuery de la fila (`<tr>`).
 */
function startTimmer(row) {
    clearInterval(row.data('intervalId'));
    var stopTime = row.find('.stop-time').text();
    if (stopTime === '') {
        updateClockAndCalif(row);
        row.find('.progress-bar').addClass('progress-bar-striped active');
    } 
};

/**
 * Detiene el contador para la fila
 * 
 * @param {jQuery} row - El objeto jQuery de la fila (`<tr>`).
 */
function stopTimmer(row, stopTime) {
    clearInterval(row.data('intervalId'));
    let workDate = row.find('.work-date').text();
    let startTime = row.find('.start-time').text();
    var startDTime = new Date(workDate + 'T' + startTime);

    var currentDate = moment().format('YYYY-MM-DD');
    var stopDTime = new Date(currentDate + 'T' + stopTime);

    var timeDifference = calculateDifferenceInMinutes(startDTime, stopDTime);
    updateCalifAndProgress(row, timeDifference);
    pintarDuracionTT(row, timeDifference);
    row.find('.progress-bar').removeClass('progress-bar-striped active');
    row.removeClass('blink-warning blink-danger');

    //Mover fila al final de la tabla
    var tableBody = row.closest('tbody');
    var firstFinishedRow = tableBody.find('tr.finish').first();
    row.addClass('finish').children('td').wrapInner('<div style="display: block;"></div>');
    hiddenRow(row, 1000*30);
    row.find('td > div').slideUp(300, function() {
        // Si hay filas con .finish, inserta antes de la primera
        if(firstFinishedRow.length) {
            row.insertBefore(firstFinishedRow);
        } else {
            row.appendTo(tableBody);
        }
        row.find('td > div').slideDown(300, function() {
        });
    });
};


function updateTableStats(item) {
    var rows = $('#table-stats tbody tr');
    var rowTurno = $('#stat_'+item.TISE_TURNO+' td');
    var statsTtlCount = $('#statsTtlCount .flip-inner');
    var statsTtlCountVal = parseInt(statsTtlCount.text());
    var statsTtlMin = $('#statsTtlMin .flip-inner');
    var statsTtlAvg = $('#statsTtlAvg .flip-inner');
    var statsTtlMax = $('#statsTtlMax .flip-inner');

    let metrica = parseFloat(item.TISE_METRICA);
    let avgLast = parseFloat(rowTurno.eq(3).text());
    let countLast = parseInt(rowTurno.eq(1).text());
    let avgTurno = (((avgLast*countLast)+metrica)/(countLast+1)).toFixed(2);

    //count
    applyFlipEffect(rowTurno.eq(1), countLast + 1);
    //min
    if(metrica < parseFloat(rowTurno.eq(2).text())){
        rowTurno.eq(2).text(item.TISE_METRICA);
    }
    //promedio
    rowTurno.eq(3).text(avgTurno); 
    //mediana
    rowTurno.eq(4).text(item.mediana); 
    //max
    if(metrica > parseFloat(rowTurno.eq(5).text())){
        rowTurno.eq(5).text(item.TISE_METRICA);
    }
    
    //totales
    //count
    statsTtlCount.text(statsTtlCountVal+1);
    //min
    if(metrica < parseFloat(statsTtlMin.text())){
        statsTtlMin.text(item.TISE_METRICA);
    }
    //promedio
    var totalSum = rows.find('td:nth-child(4)').map(function() {
                    return parseFloat($(this).text()) || 0;
                }).get().reduce((sum, value) => sum + value, 0);
    var avgTotal = rows.length > 0 ? (totalSum/rows.length).toFixed(2) : 0;
    statsTtlAvg.text(avgTotal);
    //max
    if(metrica > parseFloat(statsTtlMax.text())){
        statsTtlMax.text(item.TISE_METRICA);
    }
}

// Función para aplicar el efecto flip
function applyFlipEffect(element, newValue) {
    element.closest('.flip').addClass('flip-up');  // Aplica la clase de giro
    setTimeout(() => {
        element.text(newValue);  // Cambia el valor después de aplicar el efecto
        element.closest('.flip').removeClass('flip-up');  // Remueve la clase después del giro
    }, 300);
}

function hiddenRow(row, timmer=0) {
    if(!$('#showAll').prop('checked')){
        //Ocultar fila despues de 30 segundos
        setTimeout(function() {
            row.find('td > div').slideDown(300, function() {
                row.addClass('hidden');
            });
        }, timmer);
    }
}

function updateClockAndCalif(row) {
    clearInterval(row.data('intervalId'));
    let workDate = row.find('.work-date').text();
    let startTime = row.find('.start-time').text();
    var startDTime = new Date(workDate + 'T' + startTime);

    var intervalId = setInterval(function() {
        var currentDTime = new Date();
        var timeDifference = calculateDifferenceInMinutes(startDTime, currentDTime);
        pintarDuracionTT(row, timeDifference);
        updateCalifAndProgress(row, timeDifference);
    }, 1000);
    row.data('intervalId', intervalId);
}


/**
 * Añade o actualiza una fila en la tabla usando los datos de `item`.
 * Si una fila con el mismo ID ya existe, se actualizan sus valores en lugar de duplicarla.
 * 
 * @param {Object} item - El objeto que contiene los datos para llenar las celdas de la fila.
 * @returns {jQuery} row - El objeto jQuery de la fila (`<tr>`) recién creada.
 */
function addRow(item, prepend=false) {
    var body = $('#table-tiemposservicios tbody');
    var row = body.find('#'+item.TERC_ID + '_' + item.TISE_ID);
    let exist = row.length>0;
    var row = exist ? row : $('#row-template').clone().removeClass('hidden');
    updateRow(row, item);
    if(!exist){
        if(prepend){
            body.prepend(row);
        } else {
            body.append(row);
        }
    }
    return row;
}


/**
 * Actualiza los valores en la fila
 * 
 * @param {Object} item - El objeto que contiene los datos para llenar las celdas de la fila.
 * @param {jQuery} row - El objeto jQuery de la fila (`<tr>`) recién creada.
 */
function updateRow(row, item) {
    let id = item.TERC_ID + '_' + item.TISE_ID;

    row.attr('id', id);
    row.find('.id').text(id);
    row.find('.tercero').text(item.TERC_NOMBRE);
    row.find('.anden').text(item.TISE_ANDEN);
    row.find('.vehiculo').text(item.TISE_VEHICULO);
    row.find('.turno').text(item.TISE_TURNO);
    row.find('.proceso').text(item.TISE_PROCESO);
    row.find('.origen').text(item.TISE_ORIGEN);
    row.find('.destino').text(item.TISE_DESTINO);
    row.find('.work-date').text(item.TISE_FECHAMEDICION);
    row.find('.start-time').text(item.TISE_INICIOJORNADA);
    pintarInicioTT(row);

    if(item.TISE_FINJORNADA){
        pintarDuracionTT(row, item.TISE_METRICA);
        row.find('.calif-icon').html(califHtmlTT(item.TISE_CALIFICACION));
        if(item.new===undefined){
            row.addClass('finish'); 
            hiddenRow(row);
        }
    }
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

    progressBar.width(progressWidth).text('');
    var pct = row.find('.tt-pct');
    if (pct.length) {
        pct.text(Math.round(progressPosi) + '%').toggleClass('is-excede', progressPosi > 100);
    } else {
        progressBar.text(progressPosi + '%');
    }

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