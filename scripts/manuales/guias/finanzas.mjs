// Manual de Tesorería, cartera e informe gerencial. Formato de guía: ver guias/_formato.md
// Datos de ejemplo (ficticios) en semillas/finanzas.php: auxiliar contable de ejemplo, corte de cartera e informe.
export default {
    slug: 'finanzas',
    titulo: 'Tesorería, cartera e informe gerencial',
    proceso: 'financiera',
    color: '#2F6F5E',
    icono: 'fas fa-sack-dollar',
    subtitulo: 'Mira los resultados de la compañía, cobra la cartera y presenta el informe del mes.',
    sirve: [
        { icono: 'fas fa-chart-pie', titulo: 'Resultados', texto: 'Ingresos, costos y **márgenes** por cliente y por mes.' },
        { icono: 'fas fa-hand-holding-dollar', titulo: 'Cobrar', texto: 'Quién debe, cuánto y **desde cuándo**.' },
        { icono: 'fas fa-file-invoice-dollar', titulo: 'Informar', texto: 'El **informe gerencial** del mes, listo en PDF.' },
    ],
    roles: [
        { icono: 'fas fa-user-tie', quien: 'Tesorería', hace: 'Carga el auxiliar contable, clasifica cuentas y arma reportes.' },
        { icono: 'fas fa-hand-holding-dollar', quien: 'Cartera', hace: 'Sube el corte de SAP y registra la **gestión de cobro**.' },
        { icono: 'fas fa-chart-line', quien: 'Gerencia', hace: 'Consulta el tablero y el **informe gerencial**.' },
    ],
    donde: 'Menú superior › **Financiera** › Tesorería / Cartera / Informe gerencial.',
    pasos: [
        {
            quien: 'Gerencia y Tesorería', titulo: 'Mira el tablero ejecutivo', corto: 'Tablero', icono: 'fas fa-chart-pie', alto: 960,
            url: '/tesoreria/tablero', ruta: 'Financiera > Tesorería > Tablero ejecutivo',
            texto: 'El P&G del año sale del auxiliar contable cargado.',
            acciones: [{ esperar: 1500 }],
            marcas: [
                { n: 1, sel: 'select[name="anio"]', nota: 'Elige el **año** y los meses **desde / hasta**; toca «Aplicar».' },
                { n: 2, sel: '#ftKpis', nota: 'Ingresos, costos, **margen** y utilidad del periodo.' },
                { n: 3, sel: '#ftTabs', nota: 'Pestañas: **por cliente, contrato, proyecto**, márgenes y proyección.' },
                { n: 4, sel: 'a.ft-btn', texto: 'Excel', nota: 'Descárgalo en **Excel** o **PDF**.' },
            ],
            tip: 'Arriba quedan los **reportes fijados**: un clic y los abres.',
        },
        {
            quien: 'Gerencia y Tesorería', titulo: 'Resultados por compañía', corto: 'Resultados', icono: 'fas fa-building-columns',
            url: '/tesoreria/resultados', ruta: 'Tesorería > Resultados por compañía',
            texto: 'El estado de resultados consolidado, listo para imprimir.',
            acciones: [{ esperar: 2500 }],
            marcas: [
                { n: 1, sel: ':has(> #rst-resumen)', nota: 'Pestañas: resumen, **análisis mensual**, centros de costo, márgenes…' },
                { n: 2, sel: '.px-btn', texto: 'Imprimir', nota: '«Imprimir / PDF» o **Excel**.' },
                { n: 3, sel: '.cr-card', texto: 'ESTADO DE RESULTADOS', nota: 'Cada línea con su **% del ingreso**.' },
            ],
        },
        {
            quien: 'Tesorería', titulo: 'Arma tus reportes', corto: 'Reportes', icono: 'fas fa-table-cells',
            url: '/tesoreria/reportes', ruta: 'Tesorería > Reportes',
            texto: 'Tablas dinámicas y gráficas sobre el auxiliar, sin Excel.',
            marcas: [
                { n: 1, sel: '.fr-head__actions a', nota: '«Reporte nuevo»: eliges filas, columnas y valores.' },
                { n: 2, sel: '.fr-grid .fr-card', nota: 'Tus reportes: ábrelos, **edítalos** o **fíjalos** en el tablero.' },
                { n: 3, sel: 'h2.fr-section-title', texto: 'Plantillas', nota: '**Plantillas** listas que copian las hojas de Excel.' },
            ],
        },
        {
            quien: 'Tesorería', titulo: 'Carga el auxiliar contable', corto: 'Cargar', icono: 'fas fa-file-arrow-up',
            url: '/tesoreria/cargas', ruta: 'Tesorería > Cargar información',
            texto: 'Cada carga del mismo año reemplaza a la anterior.',
            marcas: [
                { n: 1, sel: '#finSubir input.eg-num', nota: 'El **año contable** (y la compañía, si aplica).' },
                { n: 2, sel: '#finDrop', nota: 'Arrastra el **Excel de SAP** (hoja BASE).' },
                { n: 3, sel: '#finSubir button[type="submit"]', nota: '«Revisar archivo»: ves las columnas antes de importar.' },
                { n: 4, sel: 'table.fin-table', nota: 'El **historial**: la carga **activa** es la que usa el tablero.' },
            ],
            tip: '¿Primera vez? Descarga la **plantilla de ejemplo** para ver el formato.',
        },
        {
            quien: 'Tesorería', titulo: 'Clasifica las cuentas nuevas', corto: 'Cuentas', icono: 'fas fa-list-check',
            url: '/tesoreria/cuentas', ruta: 'Tesorería > Plan de cuentas',
            texto: 'Si una cuenta llega sin Grupo 1, no suma en el P&G hasta clasificarla.',
            marcas: [
                { n: 1, sel: '#pendientes table', nota: 'Las **cuentas sin clasificar** de la carga activa.' },
                { n: 2, sel: '#pendientes input[list="finG1"]', nota: 'Elige su **Grupo 1** (categoría del P&G).' },
                { n: 3, sel: '#pendientes button.fin-ib--solid', nota: '«Guardar clasificación»: suma de una vez en el tablero.' },
            ],
            ojo: 'También puedes importar el plan completo desde la hoja **PARAMETROS**.',
        },
        {
            quien: 'Cartera y Gerencia', titulo: 'Revisa la cartera', corto: 'Cartera', icono: 'fas fa-hand-holding-dollar', alto: 940,
            url: '/cartera', ruta: 'Financiera > Cartera',
            texto: 'Lo que deben los clientes, por antigüedad, al día del corte.',
            acciones: [{ esperar: 1500 }],
            marcas: [
                { n: 1, sel: '.cr-filtros .cr-seg', nota: 'Elige la **empresa**.' },
                { n: 2, sel: '.cr-tabs', nota: 'Resumen, antigüedad, **estados de cuenta**, facturas, gestión…' },
                { n: 3, sel: '[data-kpis-resumen]', nota: 'Cartera total, **vencida** y notas crédito.' },
                { n: 4, sel: '.cr-acciones .px-btn', texto: 'Excel', nota: 'Descarga todo en **Excel**.' },
            ],
        },
        {
            quien: 'Cartera', titulo: 'A quién cobrar primero', corto: 'Gestión', icono: 'fas fa-phone-volume', alto: 1250,
            url: '/cartera#gestion', ruta: 'Cartera > Gestión de cobro',
            texto: 'Cada cliente sale con su nivel de riesgo y qué hacer.',
            acciones: [{ click: 'button[data-tab="gestion"]', pausa: 1500 }],
            marcas: [
                { n: 1, sel: 'button[data-tab="gestion"]', nota: 'Pestaña **Gestión de cobro**.' },
                { n: 2, sel: '.cr-niveles', nota: 'Qué hacer en cada nivel: **crítico, urgente, alto…**' },
                { n: 3, sel: '#crp-gestion .cr-tw', nota: 'Clientes en orden de **prioridad**.' },
            ],
        },
        {
            quien: 'Cartera', titulo: 'Registra el pago de cada factura', corto: 'Facturas', icono: 'fas fa-file-invoice', alto: 1000,
            url: '/cartera#facturas', ruta: 'Cartera > Facturas',
            texto: 'Se guarda solo, con tu nombre y la hora.',
            acciones: [{ click: 'button[data-tab="facturas"]', pausa: 800 }, { elegir: ['[data-sel-cli]', 'CL0902'], pausa: 800 },
                // la tabla es ancha: córrela a la derecha para que se vean el estado de pago y la observación
                { eval: "var e = document.querySelector('[data-c-est]'); for (var w = e && e.parentElement; w; w = w.parentElement) { if (w.scrollWidth > w.clientWidth + 5) { w.scrollLeft = w.scrollWidth; break; } }", pausa: 500 }],
            marcas: [
                { n: 1, sel: '[data-sel-cli]', nota: 'Elige el **cliente** (o filtra por tramo).' },
                { n: 2, sel: '[data-ci]', nota: 'Su resumen y su **estado de cuenta** en PDF o Excel.' },
                { n: 3, sel: '[data-c-est] select', nota: 'El **estado de pago**: pagado, parcial, NC…' },
                { n: 4, sel: '[data-c-obs] input', nota: 'Escribe la **observación** de la gestión.' },
            ],
        },
        {
            quien: 'Cartera', titulo: 'Sube el corte de cartera', corto: 'Corte', icono: 'fas fa-file-arrow-up',
            url: '/cartera/cortes', ruta: 'Cartera > Subir corte',
            texto: 'El Excel de cartera de SAP; los estados de pago se conservan.',
            marcas: [
                { n: 1, sel: 'form[data-subir] select[name="empresa"]', nota: 'La **empresa** del corte.' },
                { n: 2, sel: 'form[data-subir] input[name="archivo"]', nota: 'El **archivo** de SAP (hoja «Cartera»).' },
                { n: 3, sel: 'form[data-subir] input[name="fecha_corte"]', nota: 'La **fecha de corte**.' },
                { n: 4, sel: 'form[data-subir] button[data-btn]', nota: '«Subir y procesar».' },
            ],
        },
        {
            quien: 'Gerencia', titulo: 'El informe gerencial del mes', corto: 'Informe', icono: 'fas fa-file-invoice-dollar', alto: 940,
            url: '/informes', ruta: 'Financiera > Informe gerencial',
            texto: 'Resultados, balance, indicadores y lectura del CFO.',
            acciones: [{ esperar: 1500 }],
            marcas: [
                { n: 1, sel: '#ig-sel', nota: 'Elige el **mes** del informe.' },
                { n: 2, sel: '.cr-tabs', nota: 'Resumen, estado de resultados, **balance**, indicadores…' },
                { n: 3, sel: '.cr-acciones .px-btn', texto: 'PDF', nota: 'Descárgalo en **PDF** para la junta.' },
                { n: 4, sel: '.cr-acciones .px-btn--primario', nota: '«Cargar informe»: sube el Excel del mes.' },
            ],
            tip: 'En «Cargar informe» descargas la **plantilla con ejemplo**.',
        },
    ],
    recuerda: [
        { icono: 'fas fa-rotate', texto: 'Carga el **auxiliar contable** cada mes: el tablero usa la carga **activa**.' },
        { icono: 'fas fa-list-check', texto: 'Clasifica las **cuentas nuevas** para que sumen en el P&G.' },
        { icono: 'fas fa-calendar-check', texto: 'Sube el **corte de cartera** y registra la gestión de cobro.' },
        { icono: 'fas fa-file-pdf', texto: 'El **informe gerencial** sale en PDF, listo para la junta.' },
    ],
};
