// Manual de Cargue y descargue (módulo Logistica). Formato de guía: ver guias/_formato.md
// Servicios de hoy (en curso y terminados) para el monitor: semillas/cargue-descargue.php
// Registrar servicio: elige la primera empresa y la fecha de hoy (así la pantalla carga los servicios del día, como al usarla)
const elegirEmpresa = `var c = $('#company'), o = c.find('option').filter(function () { return this.value; });
    if (!c.val()) c.val((o.filter(function () { return /siamo/i.test(this.text); })[0] || o[0] || {}).value).trigger('change');`;
// …y espera (hasta ~2 min: la copia es lenta) a que lleguen las filas del día
const empresaYHoy = { eval: `(async function () {
    ${elegirEmpresa}
    $('#work-date').prop('disabled', false);
    var dp = $('#dttmpicker_work-date').data('DateTimePicker');
    if (dp) dp.date(moment()); else { $('#work-date').val(moment().format('YYYY-MM-DD')); ajaxGetData(urlReadData + $('#work-date').val(), 'loadReadData', null, 'GET', null); }
    for (var i = 0; i < 60 && !document.querySelector('#data-table tbody tr .ct-acc'); i++) await new Promise(function (r) { setTimeout(r, 2000); });
    return 1;
})()`, esperar: 1500 };
// Servicios registrados: oculta la columna «Tercero» (cédulas de empleados reales)
const sinCedulas = { eval: `(function () {
    document.querySelectorAll('table.dataTable').forEach(function (t) {
        var i = [...t.querySelectorAll('thead th')].findIndex(function (th) { return /tercero/i.test(th.textContent); });
        if (i < 0) return;
        t.querySelectorAll('tr').forEach(function (tr) { var c = tr.children[i]; if (c) c.style.display = 'none'; });
    });
})()` };
const sinAviso = { eval: `document.querySelectorAll('.alert').forEach(function (a) { if (/correo no se encuentra verificado/i.test(a.textContent)) (a.closest('.col-xs-12') || a).remove(); })` };

export default {
    slug: 'cargue-descargue',
    titulo: 'Cargue y descargue',
    proceso: 'operaciones',
    color: '#B8964A',
    icono: 'fas fa-truck-ramp-box',
    subtitulo: 'Toma el tiempo de cada vehículo en el andén y mira en vivo si se cumple la meta.',
    sirve: [
        { icono: 'fas fa-stopwatch', titulo: 'Cronometrar', texto: 'Inicio y fin de cada cargue o descargue **con un clic**.' },
        { icono: 'fas fa-tv', titulo: 'Monitorear', texto: 'Los servicios en curso **en vivo**, con su semáforo.' },
        { icono: 'fas fa-chart-column', titulo: 'Medir', texto: 'Viajes a tiempo, **retrasos** y promedio por turno.' },
    ],
    roles: [
        { icono: 'fas fa-clipboard-user', quien: 'Controlador de andén', hace: 'Agrega a los auxiliares, inicia y **detiene** el cronómetro de cada vehículo.' },
        { icono: 'fas fa-user-tie', quien: 'Supervisor de operación', hace: 'Sigue el **monitor en vivo** y corrige registros.' },
        { icono: 'fas fa-chart-line', quien: 'Coordinación', hace: 'Revisa el **panel logístico** y el cumplimiento de la meta.' },
    ],
    donde: 'Menú **Operaciones** › **Cargue y Descargue** › Panel logístico / Monitor en vivo / Registrar servicio / Servicios registrados.',
    pasos: [
        {
            quien: 'Controlador de andén', titulo: 'Prepara el turno', corto: 'Preparar', icono: 'fas fa-user-plus', alto: 940,
            url: '/gestion-operativa/tiemposservicios/create', ruta: 'Cargue y Descargue > Registrar servicio',
            acciones: [sinAviso, { esperar: 2000 }, { eval: `(function () { ${elegirEmpresa} })()` }],
            texto: 'Elige la empresa y agrega a cada auxiliar que va a trabajar en el andén.',
            marcas: [
                { n: 1, sel: '#company + .select2-container', nota: 'La **empresa** y la **fecha**.' },
                { n: 2, sel: '#employee-select + .select2-container', nota: 'Busca al **empleado**…' },
                { n: 3, sel: '#add-employee-btn', nota: '…y tócalo **«+»**: queda una fila en la tabla.' },
                { n: 4, sel: '#assign-start-all-btn', lado: 'derecha', nota: '**«Iniciar turno»** arranca todos a la vez.' },
            ],
        },
        {
            quien: 'Controlador de andén', titulo: 'Cronometra cada vehículo', corto: 'Cronometrar', icono: 'fas fa-stopwatch', alto: 940,
            url: '/gestion-operativa/tiemposservicios/create', ruta: 'Registrar servicio > tabla del turno',
            css: '.eg-tabla-tiempos{zoom:.66}', // la tabla es más ancha que la pantalla: así se ven también minutos y botones
            acciones: [sinAviso, { esperar: 2000 }, empresaYHoy],
            texto: 'Llena los datos del vehículo y toca ▶️ al empezar y ⏹️ al terminar.',
            marcas: [
                { n: 1, sel: '#data-table tbody tr .ct-par', nota: '**Andén** y **placa** del vehículo.' },
                { n: 2, sel: '#data-table tbody tr .proceso-select', nota: '**Cargue** o **descargue**, origen y destino.' },
                { n: 3, sel: '#data-table tbody tr .progreso', nota: 'Los **minutos** contra la meta (verde a tiempo, rojo con retraso).' },
                { n: 4, sel: '#data-table tbody tr .ct-acc', lado: 'derecha', nota: '▶️ inicia, ⏹️ termina, 🔄 reinicia y 🗑️ borra.' },
            ],
            tip: 'Al terminar, la fila queda con su calificación: 🟢 a tiempo o 🔴 con retraso.',
        },
        {
            quien: 'Supervisor de operación', titulo: 'Sigue el monitor en vivo', corto: 'Monitor', icono: 'fas fa-tv',
            url: '/dashboard/tiemposservicios', ruta: 'Cargue y Descargue > Monitor en vivo',
            acciones: [sinAviso, { esperar: 3500 }],
            texto: 'Los servicios en curso se actualizan solos; ideal para un televisor en la bodega.',
            marcas: [
                { n: 1, sel: '#table-tiemposservicios', nota: 'Cada vehículo en el andén y su **barra de progreso**.' },
                { n: 2, sel: '#table-stats', nota: 'Tiempos por **turno**: mínimo, promedio, mediana, máximo.' },
                { n: 3, sel: '.tt-barra__acc', lado: 'derecha', nota: '**Pantalla completa** y mostrar terminados.' },
            ],
        },
        {
            quien: 'Coordinación', titulo: 'Revisa el panel logístico', corto: 'Panel', icono: 'fas fa-chart-column',
            url: '/dashboard/logistico', ruta: 'Cargue y Descargue > Panel logístico', alto: 1250,
            acciones: [sinAviso, { esperar: 3000 }],
            texto: 'El cumplimiento del mes: viajes a tiempo, con retraso y por destino.',
            marcas: [
                { n: 1, sel: '.dm-presets', nota: 'Elige el **período**.' },
                { n: 2, sel: '#panel_4', nota: 'Viajes **a tiempo** y con **retraso**.' },
                { n: 3, sel: '#panel_3', nota: '**Tiempo promedio** en minutos.' },
                { n: 4, sel: '#panel_9', nota: 'Viajes por **turno** y por destino.' },
            ],
        },
        {
            quien: 'Supervisor de operación', titulo: 'Consulta y corrige servicios', corto: 'Consultar', icono: 'fas fa-table-list',
            url: '/gestion-operativa/tiemposservicios', ruta: 'Cargue y Descargue > Servicios registrados',
            acciones: [sinAviso, { esperar: 3000 }, sinCedulas],
            texto: 'Todos los servicios registrados, para buscar, corregir o descargar.',
            marcas: [
                { n: 1, sel: '.dataTables_filter input', nota: 'Busca por empleado, placa o destino.' },
                { n: 2, sel: 'table.dataTable tbody tr', nota: 'Cada fila: tiempos, minutos y **calificación**.' },
                { n: 3, sel: '.dt-buttons', nota: 'Descárgalos a **Excel**.' },
            ],
        },
    ],
    recuerda: [
        { icono: 'fas fa-play', texto: 'Toca ▶️ **cuando el vehículo empieza** a cargar o descargar, no antes.' },
        { icono: 'fas fa-stop', texto: 'No olvides ⏹️ al terminar: un servicio sin fin sigue sumando minutos.' },
        { icono: 'fas fa-bullseye', texto: 'La **meta** de minutos la define la empresa: verde está a tiempo, rojo con retraso.' },
        { icono: 'fas fa-tv', texto: 'Deja el **monitor en vivo** abierto en pantalla completa para todo el equipo.' },
    ],
};
