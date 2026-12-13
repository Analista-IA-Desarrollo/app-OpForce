// Manual de Mantenimiento y activos. Formato de guía: ver guias/_formato.md
const equipo = (cod) => `{{sql: select "ACFI_ID" from "ACTIVOS_FICHAS" where "ACFI_CODIGO" = '${cod}' and "ACFI_FECHAELIMINADO" is null order by 1 desc limit 1}}`;
const correctiva = `{{sql: select o."ORTR_ID" from "ORDENES_TRABAJOS" o join "ACTIVOS_FICHAS" f using ("ACFI_ID") where f."ACFI_CODIGO" = 'MON-01' and o."ORTR_TIPO" = 'CORRECTIVO' and o."ORTR_FECHACIERRE" is null order by 1 desc limit 1}}`;

export default {
    slug: 'mantenimiento-activos',
    titulo: 'Mantenimiento y activos',
    proceso: 'administrativa',
    color: '#5E6E9A',
    icono: 'fas fa-screwdriver-wrench',
    subtitulo: 'Equipos, planes, órdenes de trabajo y lecturas en un solo lugar, con el semáforo de lo que vence.',
    sirve: [
        { icono: 'fas fa-traffic-light', titulo: 'Anticipar', texto: 'El **semáforo** dice qué está vencido o próximo.' },
        { icono: 'fas fa-screwdriver-wrench', titulo: 'Ejecutar', texto: 'Órdenes de trabajo que se cierran **desde el celular**.' },
        { icono: 'fas fa-coins', titulo: 'Controlar', texto: 'Costos, cumplimiento y la **hoja de vida** de cada equipo.' },
    ],
    roles: [
        { icono: 'fas fa-user-gear', quien: 'Jefe de mantenimiento', hace: 'Registra equipos, revisa el tablero y programa las órdenes.' },
        { icono: 'fas fa-helmet-safety', quien: 'Técnico', hace: 'Ejecuta la orden: tareas, repuestos, lectura y **«Cerrar orden»**.' },
        { icono: 'fas fa-user-tie', quien: 'Compras', hace: 'Autoriza las órdenes con taller externo **«Por autorizar»**.' },
        { icono: 'fas fa-user-shield', quien: 'Administrador', hace: 'Ajusta la **biblioteca de planes** por tipo de equipo.' },
    ],
    donde: 'Menú lateral › **Administrativa** › Activos y Mantenimiento › Mantenimiento (Tablero, Equipos, Órdenes, Lecturas, Reportes).',
    pasos: [
        {
            quien: 'Jefe de mantenimiento', titulo: 'Mira el tablero', corto: 'Tablero', icono: 'fas fa-traffic-light',
            url: '/mantenimiento', ruta: 'Mantenimiento > Tablero',
            texto: 'De un vistazo: qué está vencido, qué viene y qué órdenes están abiertas.',
            marcas: [
                { n: 1, sel: '.mt-acciones', nota: 'Accesos rápidos: **registrar equipo, lectura u OT correctiva**.' },
                { n: 2, sel: '.mt-semaforo', nota: 'El **semáforo**: toca un color y ves esas rutinas.' },
                { n: 3, sel: 'section.eg-card', texto: 'Próximos 30 días', nota: 'Lo que **vence pronto**, con la barra de uso.' },
                { n: 4, sel: 'section.eg-card', texto: 'OT abiertas', lado: 'derecha', nota: '**OT abiertas** por tipo y las atrasadas.' },
            ],
            tip: 'El sistema recalcula cada noche y crea solo las **OT preventivas** de lo vencido.',
        },
        {
            quien: 'Jefe de mantenimiento', titulo: 'Registra un equipo', corto: 'Registrar', icono: 'fas fa-circle-plus',
            url: '/mantenimiento/equipos/nuevo', ruta: 'Mantenimiento > Registrar equipo', alto: 1000,
            acciones: [{ escribir: ['#mtTipoBusca', 'motor'] }],
            texto: 'Tres pasos y el plan de mantenimiento del tipo se carga solo.',
            marcas: [
                { n: 1, sel: '#mtPasos', nota: 'Tres pasos: **tipo, datos y último mantenimiento**.' },
                { n: 2, sel: '#mtTipoBusca', nota: 'Busca el tipo: motor, guadaña, bus, aire…' },
                { n: 3, sel: 'label.mt-tipo', texto: 'borda 4', nota: 'Toca el **tipo de equipo** que vas a registrar.' },
                { n: 4, sel: '#mtSig1', lado: 'derecha', nota: '**«Siguiente»** y completa nombre, marca y lectura.' },
            ],
            tip: '¿Varias unidades iguales (10 guadañas)? Regístralas de una vez en **Equipos › Varias unidades**.',
        },
        {
            quien: 'Jefe de mantenimiento', titulo: 'Consulta la hoja de vida', corto: 'Hoja de vida', icono: 'fas fa-id-card',
            url: '/mantenimiento/equipos/' + equipo('MOT-01'), ruta: 'Mantenimiento > Equipos > Ver equipo', alto: 1000,
            texto: 'Todo lo del equipo: plan, órdenes, lecturas y repuestos usados.',
            marcas: [
                { n: 1, sel: '.mt-hero', nota: 'Estado del plan, estado operativo y **lectura actual**.' },
                { n: 2, sel: '#plan', nota: 'Cada **rutina** con su última vez, la próxima y su semáforo.' },
                { n: 3, sel: 'button[data-mt-dlg="dlgLectura"]', lado: 'derecha', nota: '**«Registrar lectura»** del horómetro u odómetro.' },
                { n: 4, sel: 'a.mt-btn', texto: 'Reportar daño', lado: 'derecha', nota: '**«Reportar daño»** crea una OT correctiva.' },
            ],
        },
        {
            quien: 'Jefe de mantenimiento', titulo: 'Sigue las órdenes de trabajo', corto: 'Órdenes', icono: 'fas fa-table-columns',
            url: '/mantenimiento/ordenes', ruta: 'Mantenimiento > Órdenes de mantenimiento',
            texto: 'Las órdenes van en columnas según su estado.',
            marcas: [
                { n: 1, sel: '.mt-filtros', nota: 'Filtra por **tipo, equipo o área**.' },
                { n: 2, sel: '.mt-kcol', nota: 'Cada columna es un **estado** de la orden.' },
                { n: 3, sel: 'a.mt-ot', nota: 'Toca una orden para **ejecutarla o cerrarla**.' },
            ],
        },
        {
            quien: 'Técnico', titulo: 'Ejecuta y cierra la orden', corto: 'Cerrar OT', icono: 'fas fa-check-double', movil: true,
            url: '/mantenimiento/ordenes/' + correctiva, ruta: 'Órdenes > Ver orden (celular)',
            acciones: [{ scroll: '#mtChecks' }],
            texto: 'Desde el celular, en el sitio del trabajo.',
            marcas: [
                { n: 1, sel: '#mtChecks', nota: 'Marca las **tareas** a medida que las haces.' },
                { n: 2, sel: '.mt-sticky__in', nota: '**«Guardar avance»** o **«Cerrar orden»** al terminar.' },
            ],
            tip: 'Al cerrar, anota la **lectura** y los **repuestos**: el conteo de la rutina vuelve a empezar.',
        },
        {
            quien: 'Técnico', titulo: 'Registra una lectura', corto: 'Lecturas', icono: 'fas fa-gauge',
            url: '/mantenimiento/lecturas', ruta: 'Mantenimiento > Lecturas',
            texto: 'Horas o kilómetros de uso: con ellos se calcula cuándo toca cada rutina.',
            marcas: [
                { n: 1, sel: '#registrar .mt-campo--full', nota: 'Elige el **equipo**.' },
                { n: 2, sel: 'input[data-eg-de="mtLecValor"]', nota: 'Escribe la **lectura** del horómetro u odómetro.' },
                { n: 3, sel: '#registrar button.mt-btn--pri', lado: 'derecha', nota: 'Toca **«Guardar lectura»**.' },
                { n: 4, sel: 'section.eg-card', texto: 'Historial', nota: 'El **historial**: también entran solas desde la operación.' },
            ],
        },
        {
            quien: 'Jefe de mantenimiento', titulo: 'Revisa los reportes', corto: 'Reportes', icono: 'fas fa-chart-column',
            url: '/mantenimiento/reportes', ruta: 'Mantenimiento > Reportes',
            texto: 'Costos, cumplimiento del plan, disponibilidad y vida útil.',
            marcas: [
                { n: 1, sel: '.mt-filtros', nota: 'Elige el **periodo**, el área o el grupo y toca «Ver».' },
                { n: 2, sel: '.mt-kpis4', nota: '**Costo**, cumplimiento y rutinas al día.' },
                { n: 3, sel: '.mt-tabs', nota: 'Pestañas: **costos, cumplimiento, disponibilidad, vida útil, documentos**.' },
            ],
            tip: 'Descarga el reporte en **Excel o PDF** con los botones de arriba.',
        },
        {
            quien: 'Administrador', titulo: 'Ajusta la biblioteca de planes', corto: 'Biblioteca', icono: 'fas fa-book',
            url: '/mantenimiento/biblioteca', ruta: 'Mantenimiento > Biblioteca de planes', alto: 1000, centrar: false,
            texto: 'Las rutinas típicas de cada tipo de equipo: se copian al registrar uno nuevo.',
            marcas: [
                { n: 1, sel: '.mt-bib__tipos', nota: 'Elige el **tipo de equipo**.' },
                { n: 2, sel: '.mt-rut', nota: 'Cada **rutina**: cada cuántas horas, km o días y sus tareas.' },
            ],
            ojo: 'Los cambios aquí aplican a los **equipos nuevos**; los existentes se ajustan en su hoja de vida.',
        },
        {
            quien: 'Compras', titulo: 'Órdenes por autorizar', corto: 'Por autorizar', icono: 'fas fa-hourglass-half',
            url: '/cnfg-activosfijos/ordenestrabajos', ruta: 'Activos y Mantenimiento > Órdenes de trabajo',
            texto: 'Las órdenes con taller externo esperan tu aprobación.',
            marcas: [
                { n: 1, sel: '.eg-kpis', nota: 'Cuántas hay **abiertas, vencidas y aprobadas**.' },
                { n: 2, sel: '.eg-board__col', texto: 'Por autorizar', nota: 'Columna **«Por autorizar»**: lo que te toca.' },
                { n: 3, sel: '.eg-board__col .eg-board__card', texto: 'trim', nota: 'Toca la orden y se abre la **ficha del activo**.' },
            ],
        },
        {
            quien: 'Compras', titulo: 'Autoriza la orden', corto: 'Autorizar', icono: 'fas fa-circle-check',
            url: '/cnfg-activosfijos/activosfichas/' + equipo('MOT-01'), ruta: 'Activos fijos > Ficha del activo > Órdenes de trabajo',
            texto: 'Revisa los insumos cotizados y aprueba o rechaza.',
            marcas: [
                { n: 1, sel: 'button.btn-insumos', nota: 'Revisa los **insumos** y sus valores.' },
                { n: 2, sel: 'button.btn-authorize', lado: 'derecha', nota: 'Toca **Autorizar** y elige «Aprobar» o «Rechazar».' },
            ],
            tip: 'Al aprobar se crea la **orden de compra** (Activos fijos › Órdenes de compra).',
        },
    ],
    recuerda: [
        { icono: 'fas fa-gauge', texto: 'Registra las **lecturas** a tiempo: sin ellas el semáforo queda en «Sin datos».' },
        { icono: 'fas fa-check-double', texto: 'Cierra cada orden con **lectura y repuestos**: así se reinicia el conteo y se ve el costo.' },
        { icono: 'fas fa-wrench', texto: '¿Se dañó algo? **«Reportar daño»** crea la OT correctiva y marca el equipo detenido.' },
        { icono: 'fas fa-truck-ramp-box', texto: 'Para mover un activo a otra sede usa **Activos fijos › Traslados**.' },
    ],
};
