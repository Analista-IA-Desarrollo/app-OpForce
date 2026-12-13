// Manual de Control de cargues. Formato de guía: ver guias/_formato.md
// Datos de ejemplo: semillas/control-cargues.php (cargues de HOY para el monitor).
// Espera (hasta ~2 min: la copia es lenta) a que el monitor pinte las tarjetas que traen el selector
const esperar = (sel) => ({ eval: `(async function () { for (var i = 0; i < 60 && !document.querySelector(${JSON.stringify(sel)}); i++) await new Promise(function (r) { setTimeout(r, 2000); }); return 1; })()`, esperar: 800 });
// Quita la cédula que algunas tablas anteponen al nombre del responsable (dato personal)
const sinCedulas = { eval: `document.querySelectorAll('td').forEach(function (td) { var t = td.textContent.trim(); if (!td.children.length && /^[0-9]{6,} +[^ ]/.test(t)) td.textContent = t.replace(/^[0-9]{6,} +/, ''); })`, esperar: 300 };
const campo = (texto) => ({ sel: '[class*="col-"]', texto });
const cargueHoy = `{{sql: select max("CARG_ID") from "CC_CARGUES" where "CARG_FECHA" = (now() at time zone 'America/Bogota')::date and "CARG_HORAFINCARGUE" is null and "CARG_HORAINICIOCARGUE" < now() at time zone 'America/Bogota'}}`; // la base está en UTC

export default {
    slug: 'control-cargues',
    titulo: 'Control de cargues',
    proceso: 'operaciones',
    color: '#B8964A',
    icono: 'fas fa-truck-ramp-box',
    subtitulo: 'Registra cada cargue en el muelle, con su personal, productos, lotes y pausas, y síguelo en vivo.',
    sirve: [
        { icono: 'fas fa-tv', titulo: 'Monitor', texto: 'Los cargues de hoy **en vivo**, por estado.' },
        { icono: 'fas fa-truck-ramp-box', titulo: 'Cargue', texto: 'Vehículo, muelle, cliente, **auxiliares y bultos**.' },
        { icono: 'fas fa-user-clock', titulo: 'Personal', texto: '**Asistencia**, horas y pausas de cada jornada.' },
    ],
    roles: [
        { icono: 'fas fa-user-tie', quien: 'Supervisor de planta', hace: 'Vigila el **monitor**, pausa y finaliza cargues.' },
        { icono: 'fas fa-clipboard-check', quien: 'Responsable de cargue', hace: 'Crea el cargue y llena el **checklist**.' },
        { icono: 'fas fa-gears', quien: 'Administrador', hace: 'Mantiene **clientes, plantas, muelles y productos**.' },
    ],
    donde: 'Menú **Operaciones** › **Control de Cargues** › Monitor de cargues / Cargues / Asistencia de jornada / Pausas de cargue / Lotes y catálogos.',
    pasos: [
        {
            quien: 'Supervisor', titulo: 'Sigue los cargues de hoy', corto: 'Monitor', icono: 'fas fa-tv', alto: 1100,
            url: '/gestion-operativa/control-cargues/monitor', ruta: 'Control de Cargues > Monitor de cargues',
            acciones: [esperar('.cargue-card')],
            texto: 'Se actualiza solo: cuántos van, cuáles están pausados y los bultos.',
            marcas: [
                { n: 1, sel: '.kpi-card', nota: '**Totales del día**: pendientes, en cargue, finalizados.' },
                { n: 2, sel: '.kpi-card.bg-kpi-faltantes', nota: '**Bultos faltantes y sobrantes**.' },
                { n: 3, sel: '.cargue-card', nota: 'Cada **cargue**: vehículo, responsable, muelle y estado.' },
            ],
        },
        {
            quien: 'Supervisor', titulo: 'Pausa o finaliza un cargue', corto: 'Finalizar', icono: 'fas fa-flag-checkered', alto: 1300,
            url: '/gestion-operativa/control-cargues/monitor', ruta: 'Monitor > Tarjeta del cargue',
            acciones: [esperar('.btn-finalizar-cargue'), { scroll: '.cargue-card:has(.btn-finalizar-cargue)' }], centrar: false,
            texto: 'Desde la tarjeta, sin abrir el cargue.',
            recorte: 'marcas', relleno: 40,
            marcas: [
                { n: 1, sel: '.cargue-card:has(.btn-finalizar-cargue) .badge-estado', nota: 'El **estado**: pendiente, en cargue, pausado o finalizado.' },
                { n: 2, sel: '.btn-finalizar-cargue', nota: '«Finalizar cargue» cuando sale el vehículo.' },
                { n: 3, sel: '.cargue-card:has(.btn-finalizar-cargue) .btn-pausar-cargue', nota: '«Pausar» si se detiene; luego «Reanudar».' },
            ],
        },
        {
            quien: 'Responsable de cargue', titulo: 'Crea el cargue', corto: 'Crear', icono: 'fas fa-plus', alto: 1200,
            url: '/gestion-operativa/control-cargues/cargues/create', ruta: 'Control de Cargues > Cargues > Crear Nuevo',
            texto: 'Un cargue por vehículo: quién, dónde y qué lleva.',
            marcas: [
                { n: 1, ...campo('Placa del vehículo'), nota: 'La **placa**; si es nueva, escríbela.' },
                { n: 2, ...campo('Muelle'), nota: '**Planta y muelle** donde se carga.' },
                { n: 3, ...campo('Cliente'), nota: '**Cliente** y destino.' },
                { n: 4, sel: '#btn-agregar-producto', nota: 'Agrega los **productos** y sus bultos.' },
                { n: 5, ...campo('Auxiliares'), nota: 'El **personal auxiliar** que carga.' },
            ],
        },
        {
            quien: 'Responsable de cargue', titulo: 'Llena el checklist', corto: 'Checklist', icono: 'fas fa-list-check', alto: 1800,
            url: '/gestion-operativa/control-cargues/cargues/' + cargueHoy + '/edit', ruta: 'Cargues > Editar > Checklist',
            acciones: [{ click: '#btn-abrir-checklist', pausa: 2500 }, { eval: `(async function () {
                    // el formato llega por ajax (lento en la copia): espera a que se vea y llena pesos de ejemplo
                    var f = function (n) { return [...document.querySelectorAll('[name="CHECKLIST[' + n + ']"]')].find(function (e) { return e.getClientRects().length; }); };
                    for (var i = 0; i < 60 && !(f('CHEK_PESO_BASCULA_FINAL') && document.querySelector('#checklist-lotes-body tr')); i++) await new Promise(function (r) { setTimeout(r, 2000); });
                    [['CHEK_PESO_BASCULA_FINAL', 12450], ['CHEK_PESO_BASCULA_INICIAL', 4320]].forEach(function (c) { var e = f(c[0]); if (e) { e.value = c[1]; e.dispatchEvent(new Event('input', { bubbles: true })); } });
                    return 1;
                })()`, esperar: 800 }],
            texto: 'El formato de cargue: conductor, báscula, lotes y temperaturas.',
            tip: 'Al final del formato están las **temperaturas** por lote y el botón **«Guardar»**.',
            marcas: [
                { n: 1, ...campo('Peso Final Báscula'), nota: '**Pesos de báscula**: el neto se calcula solo.' },
                { n: 2, sel: '#checklist-lotes-body', nota: 'Los **lotes** cargados.' },
            ],
        },
        {
            quien: 'Responsable de cargue', titulo: 'Consulta los cargues', corto: 'Cargues', icono: 'fas fa-table-list',
            url: '/gestion-operativa/control-cargues/cargues', ruta: 'Control de Cargues > Cargues',
            acciones: [{ esperar: 2000 }, sinCedulas],
            texto: 'Todos los cargues, para buscar, editar o exportar.',
            marcas: [
                { n: 1, sel: '#btns-top a[name="create"]', nota: '«Crear Nuevo» cargue.' },
                { n: 2, sel: '#btns-top a[name="monitor"]', nota: 'Ir al **monitor**.' },
                { n: 3, sel: '.dataTables_filter input, input[placeholder*="Buscar"]', nota: 'Busca por **placa, cliente o fecha**.' },
                { n: 4, sel: '#tabla', nota: 'Toca el lápiz para **editar** el cargue.' },
            ],
        },
        {
            quien: 'Supervisor', titulo: 'Registra la asistencia', corto: 'Asistencia', icono: 'fas fa-user-clock', alto: 1000,
            url: '/gestion-operativa/control-cargues/asistencias-jornadas-cargues/create', ruta: 'Control de Cargues > Asistencia de jornada > Crear Nuevo',
            texto: 'Entrada y salida del personal; las horas extra se calculan solas.',
            marcas: [
                { n: 1, ...campo('Tipo de Personal'), nota: '**Planta**, tipo de personal y jornada.' },
                { n: 2, ...campo('Personal Asignado'), nota: 'Quiénes trabajan.' },
                { n: 3, ...campo('Hora de Entrada'), nota: '**Hora de entrada** y de salida.' },
            ],
            ojo: 'Si alguien pasa de 12 horas sin salida, el monitor muestra una alerta.',
        },
        {
            quien: 'Supervisor', titulo: 'Revisa las pausas', corto: 'Pausas', icono: 'fas fa-circle-pause',
            url: '/gestion-operativa/control-cargues/pausas-cargues', ruta: 'Control de Cargues > Pausas de cargue',
            texto: 'Cada pausa con su causa y cuánto duró.',
            marcas: [
                { n: 1, sel: '#tabla', nota: 'Pausas por **cargue**: inicio, fin y causa.' },
                { n: 2, sel: '#btns-top a[name="create"]', nota: '«Crear Nuevo» para registrar una pausa.' },
            ],
        },
        {
            quien: 'Responsable de cargue', titulo: 'Productos, lotes y auxiliares', corto: 'Detalle', icono: 'fas fa-boxes-stacked',
            url: '/gestion-operativa/control-cargues/lotes', ruta: 'Control de Cargues > Lotes', centrar: false,
            texto: 'El detalle de cada cargue también se consulta por separado.',
            marcas: [
                { n: 1, sel: '#tabla', nota: '**Lotes**: número y cantidad por producto cargado.' },
                { n: 2, sel: '.dataTables_filter input, input[placeholder*="Buscar"]', nota: 'Busca un **lote**.' },
            ],
            tip: 'En el menú también están **Productos por cargue** y **Auxiliares por cargue**, con la misma tabla.',
        },
        {
            quien: 'Administrador', titulo: 'Los catálogos', corto: 'Catálogos', icono: 'fas fa-gears',
            url: '/gestion-operativa/control-cargues/clientes', ruta: 'Control de Cargues > Configuración',
            texto: 'Lo que se elige al crear un cargue.',
            completa: true,
            marcas: [
                { n: 1, sel: 'a[href$="/control-cargues/clientes"]', nota: 'En **Configuración**: clientes, plantas, muelles, vehículos, productos y temperaturas.' },
                { n: 2, sel: '#tabla', nota: 'Toca el lápiz para editar; «Crear Nuevo» para agregar.' },
            ],
        },
    ],
    recuerda: [
        { icono: 'fas fa-truck', texto: 'Crea el cargue **cuando llega el vehículo**: el monitor arranca con eso.' },
        { icono: 'fas fa-circle-pause', texto: 'Si el cargue se detiene, **pausa** con la causa.' },
        { icono: 'fas fa-flag-checkered', texto: 'Toca **«Finalizar cargue»** cuando sale el vehículo.' },
        { icono: 'fas fa-boxes-stacked', texto: 'Anota **bultos faltantes o sobrantes** al terminar.' },
    ],
};
