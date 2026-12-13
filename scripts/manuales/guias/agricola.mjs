// Manual de Agrícola. Formato de guía: ver guias/_formato.md
// Usa los datos reales de la copia: la orden de ejemplo es la abierta con más planeaciones y apuntamientos.
const ordenEjemplo = `{{sql: select o."ORSE_ID" from "ORDENESSERVICIOS" o where o."ORSE_FECHAELIMINADO" is null and o."ORSE_FECHACIERRE" is null and exists (select 1 from "ORDENESPLANEACIONES" p where p."ORSE_ID" = o."ORSE_ID") order by (select count(*) from "ORDENESRECURSOS" r join "APUNTAMIENTOS" a on a."ORRE_ID" = r."ORRE_ID" where r."ORSE_ID" = o."ORSE_ID") desc limit 1}}`;

// Espera a que la tabla (datatable por ajax) tenga filas y desaparezca «Procesando…» (la copia puede ir lenta)
const esperarTabla = { eval: `new Promise((r) => { const t = Date.now(); const f = () => ((document.querySelector('#tabla tbody td:not(.dataTables_empty)') && !document.body.innerText.includes('Procesando')) || Date.now() - t > 85000 ? r() : setTimeout(f, 500)); f(); })`, pausa: 800 };
const esperarListo = { eval: `new Promise((r) => { const t = Date.now(); const f = () => (!document.body.innerText.includes('Procesando') || Date.now() - t > 60000 ? r() : setTimeout(f, 500)); f(); })`, pausa: 500 };

const guia = {
    slug: 'agricola',
    titulo: 'Agrícola',
    proceso: 'operaciones',
    color: '#B8964A',
    icono: 'fas fa-tractor',
    subtitulo: 'Organiza las labores del campo: órdenes de servicio, lo que se ejecuta cada día y cuánto se factura.',
    sirve: [
        { icono: 'fas fa-file-signature', titulo: 'Ordenar', texto: 'Cada labor del cliente es una **orden de servicio**.' },
        { icono: 'fas fa-person-digging', titulo: 'Apuntar', texto: 'Registra lo que se hizo: **quién, dónde y cuánto**.' },
        { icono: 'fas fa-chart-column', titulo: 'Medir', texto: 'Avance de cada orden y **facturación del mes**.' },
    ],
    roles: [
        { icono: 'fas fa-user-tie', quien: 'Coordinador agrícola', hace: 'Crea las órdenes, asigna recursos y planea quién trabaja.' },
        { icono: 'fas fa-user-check', quien: 'Supervisor de campo', hace: 'Registra los **apuntamientos** de cada día.' },
        { icono: 'fas fa-sliders', quien: 'Administrador', hace: 'Mantiene el catálogo de **servicios** y **recursos**.' },
    ],
    donde: 'Menú superior › **Operaciones** › Agrícola › Tablero / Órdenes de servicio / Apuntamientos.',
    pasos: [
        // TABLERO
        {
            quien: 'Coordinador agrícola', titulo: 'Busca una orden de servicio', corto: 'Órdenes', icono: 'fas fa-list',
            url: '/gestion-negocio/ordenesservicios', ruta: 'Agrícola > Órdenes de servicio',
            texto: 'Todas las órdenes con su estado y su porcentaje de ejecución.',
            marcas: [
                { n: 1, sel: '.dataTables_filter input, input.form-control.input-sm', nota: 'Escribe el **número, cliente o zona**.' },
                { n: 2, sel: '#tabla tbody tr', nota: '**Estado** (abierta / cerrada) y **% de ejecución**.' },
                { n: 3, sel: 'a[name="show"]', nota: 'El ojo abre el **detalle** de la orden.' },
                { n: 4, sel: 'a[name="create"]', lado: 'derecha', nota: '**«Crear Nuevo»** para una orden nueva.' },
            ],
        },
        {
            quien: 'Coordinador agrícola', titulo: 'Crea la orden', corto: 'Crear', icono: 'fas fa-file-circle-plus',
            url: '/gestion-negocio/ordenesservicios/create', ruta: 'Órdenes de servicio > Crear Nuevo',
            texto: 'Para quién, qué labor, dónde y para cuándo.',
            marcas: [
                { n: 1, sel: '.input-select:has(#CLIE_ID)', nota: 'El **cliente**.' },
                { n: 2, sel: '.input-select:has(#SERV_ID)', nota: 'El **servicio** (la labor) y su **contrato**.' },
                { n: 3, sel: '.input-select:has(#ZONA_ID)', nota: 'La **zona** o lote (puedes elegir varias).' },
                { n: 4, sel: '.input-date:has(#ORSE_FECHACUMPLIMIENTO)', nota: 'La **fecha de cumplimiento**.' },
                { n: 5, sel: 'button[name="submit"]', lado: 'derecha', nota: 'Toca **«Guardar»**.' },
            ],
            tip: 'La fecha de cierre se llena cuando la labor termina: la orden pasa a **CERRADA**.',
        },
        {
            quien: 'Coordinador agrícola', titulo: 'Asigna recursos a la orden', corto: 'Recursos', icono: 'fas fa-truck-pickup',
            url: '/gestion-negocio/ordenesservicios/' + ordenEjemplo, ruta: 'Órdenes de servicio > Ver detalle',
            texto: 'Arriba el estado y el avance; abajo lo que se usa para la labor.',
            marcas: [
                { n: 1, sel: '.sui-pagehead__title .label, h1 .label', nota: 'Estado y **% de ejecución** de la orden.' },
                { n: 2, sel: 'button[name="newOrdenRecurso"]', lado: 'derecha', nota: '**«Nuevo Recurso»**: mano de obra, máquina… con su tarifa y cantidad.' },
                { n: 3, sel: '.panel', texto: 'Ejecutado', nota: '**Ejecutado**: cuánto se ha apuntado de lo planeado.' },
            ],
            ojo: 'Si sale «No existe ninguna tarifa configurada», primero hay que crear la tarifa del cliente y servicio.',
        },
        {
            quien: 'Coordinador agrícola', titulo: 'Planea quién trabaja', corto: 'Planear', icono: 'fas fa-calendar-days', alto: 1500, recorte: 'marcas', relleno: 30,
            url: '/gestion-negocio/ordenesservicios/' + ordenEjemplo, ruta: 'Ver detalle > Detalle de planeaciones',
            texto: 'Asigna personas o proveedores por fechas; los apuntamientos se ven más abajo.',
            marcas: [
                { n: 1, sel: 'button[name="newordenPlaneacion"]', lado: 'derecha', nota: '**«Nueva Planeación»**: tercero, fechas y cantidad.' },
                { n: 2, sel: '.panel', texto: 'Subactividad', nota: 'Las planeaciones de la orden.' },
                { n: 3, sel: '.panel', texto: 'Apuntamientos', cual: 0, nota: 'Lo ya **apuntado** en esta orden.' },
            ],
        },
        {
            quien: 'Supervisor de campo', titulo: 'Registra un apuntamiento', corto: 'Apuntar', icono: 'fas fa-pen-to-square', alto: 1000,
            url: '/gestion-negocio/apuntamientos/create', ruta: 'Agrícola > Apuntamientos > Crear Nuevo',
            texto: 'Lo que se ejecutó en el día, contra una orden de servicio.',
            marcas: [
                { n: 1, sel: '.input-select:has(#ORSE_ID)', nota: 'Elige la **orden de servicio**.' },
                { n: 2, sel: '.input-select:has(#ORRE_ID)', nota: 'El **recurso** de la orden y la **zona**.' },
                { n: 3, sel: '.input-number', texto: 'Cantidad', nota: '**Cantidad** hecha, fecha y horas.' },
                { n: 4, sel: '.input-file:has(#APUN_FOTOANTES)', nota: 'Fotos de **antes y después** (opcional).' },
                { n: 5, sel: 'button[name="submit"]', lado: 'derecha', nota: 'Toca **«Guardar»**.' },
            ],
            tip: 'Al guardar, el **% de ejecución** de la orden sube solo.',
        },
        {
            quien: 'Supervisor de campo', titulo: 'Revisa los apuntamientos', corto: 'Revisar', icono: 'fas fa-table-list',
            url: '/gestion-negocio/apuntamientos', ruta: 'Agrícola > Apuntamientos',
            texto: 'Todo lo apuntado, con su costo y su valor de venta.',
            marcas: [
                { n: 1, sel: '.dataTables_filter input, input.form-control.input-sm', nota: 'Busca por **orden, empleado o zona**.' },
                { n: 2, sel: '#tabla tbody tr', nota: 'Cada apuntamiento; la flecha muestra **cantidad, costo y venta**.' },
                { n: 3, sel: 'button.btn-secondary', texto: 'Excel', nota: 'Descarga la lista en **Excel**.' },
                { n: 4, sel: 'a[name="create"]', lado: 'derecha', nota: '**«Crear Nuevo»** apuntamiento.' },
            ],
        },
        {
            quien: 'Administrador', titulo: 'Mantén el catálogo de servicios', corto: 'Servicios', icono: 'fas fa-seedling',
            url: '/cnfg-parametrizaciones/servicios', ruta: 'Parametrizaciones > Servicios',
            texto: 'Las labores que se pueden ordenar (descabece, fumigación, corte…).',
            marcas: [
                { n: 1, sel: '#tabla tbody tr', nota: 'Cada servicio con su **unidad de negocio** y rendimiento estándar.' },
                { n: 2, sel: 'a[name="edit"]', nota: 'El lápiz **edita** el servicio.' },
                { n: 3, sel: 'a[name="create"]', lado: 'derecha', nota: '**«Crear Nuevo»** servicio.' },
            ],
        },
        {
            quien: 'Administrador', titulo: 'Y los recursos', corto: 'Recursos', icono: 'fas fa-tractor',
            url: '/cnfg-parametrizaciones/recursos', ruta: 'Parametrizaciones > Recursos',
            texto: 'Mano de obra, maquinaria y equipos que se asignan a las órdenes.',
            marcas: [
                { n: 1, sel: '#tabla tbody tr', nota: '**Tipo** de recurso, si es propio o de un **proveedor**.' },
                { n: 2, sel: 'a[name="create"]', lado: 'derecha', nota: '**«Crear Nuevo»** recurso.' },
            ],
        },
    ],
    recuerda: [
        { icono: 'fas fa-file-signature', texto: 'Sin **orden de servicio** no se puede apuntar: créala primero.' },
        { icono: 'fas fa-tags', texto: 'Cada recurso necesita su **tarifa** para el cliente y servicio.' },
        { icono: 'fas fa-calendar-check', texto: 'Apunta **el mismo día**: así el avance y la facturación quedan al día.' },
        { icono: 'fas fa-lock', texto: 'Cuando la labor termina, pon la **fecha de cierre**: la orden queda CERRADA.' },
    ],
};

// Antes de cada captura: esperar a que carguen las tablas (o al menos a que se quite «Procesando…»)
for (const p of guia.pasos) p.acciones = [(p.marcas || []).some((m) => m.sel.includes('#tabla')) ? esperarTabla : esperarListo, ...(p.acciones || [])];

export default guia;
