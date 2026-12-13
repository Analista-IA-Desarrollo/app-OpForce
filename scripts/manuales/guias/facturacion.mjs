// Manual de Facturación (prefacturación a clientes). Formato de guía: ver guias/_formato.md
const loteActivo = `{{sql: select l."PFLO_ID" from "PREFACTURAS_LOTES" l where l."PFLO_FECHAELIMINADO" is null and exists (select 1 from "PREFACTURAS" p where p."PFLO_ID" = l."PFLO_ID" and p."PRFA_FECHAELIMINADO" is null and p."PRFA_FECHAPREFACTURADO" is not null and p."PRFA_FECHAACEPTACION" is null) order by 1 desc limit 1}}`;

// Espera a que la tabla (datatable por ajax) tenga filas y desaparezca «Procesando…» (la copia puede ir lenta)
const esperarTabla = { eval: `new Promise((r) => { const t = Date.now(); const f = () => ((document.querySelector('#tabla tbody td:not(.dataTables_empty)') && !document.body.innerText.includes('Procesando')) || Date.now() - t > 85000 ? r() : setTimeout(f, 500)); f(); })`, pausa: 800 };

const guia = {
    slug: 'facturacion',
    titulo: 'Facturación',
    proceso: 'administrativa',
    color: '#5E6E9A',
    icono: 'fas fa-file-invoice-dollar',
    subtitulo: 'Arma las prefacturas del periodo a partir de lo trabajado, envíalas al cliente y sigue su aceptación.',
    sirve: [
        { icono: 'fas fa-file-contract', titulo: 'Configurar', texto: 'Contratos y **tarifas** de cada cliente.' },
        { icono: 'fas fa-layer-group', titulo: 'Prefacturar', texto: 'Un **lote** por periodo, una prefactura por cliente.' },
        { icono: 'fas fa-envelope-circle-check', titulo: 'Aprobar', texto: 'El cliente **acepta o rechaza** desde su correo.' },
    ],
    roles: [
        { icono: 'fas fa-user-tie', quien: 'Facturación', hace: 'Crea lotes, prefactura, envía al cliente y descarga los soportes.' },
        { icono: 'fas fa-user-gear', quien: 'Comercial / Administrador', hace: 'Mantiene clientes, contratos y **tarifas** al día.' },
        { icono: 'fas fa-building', quien: 'Cliente', hace: 'Recibe el correo y **acepta o rechaza** la prefactura.' },
    ],
    donde: 'Menú lateral › **Administrativa** › Facturación (Prefacturas, Lotes, Clientes, Contratos, Tarifas).',
    pasos: [
        {
            quien: 'Comercial / Administrador', titulo: 'Revisa el cliente', corto: 'Clientes', icono: 'fas fa-building',
            url: '/cnfg-organizacionales/clientes', ruta: 'Facturación > Clientes',
            texto: 'Cada cliente con su NIT y el correo donde recibe las prefacturas.',
            marcas: [
                { n: 1, sel: 'a[name="create"]', lado: 'derecha', nota: '**«Crear Nuevo»** crea un cliente nuevo.' },
                { n: 2, sel: '.dataTables_filter input', nota: '**Busca** por nombre o NIT.' },
                { n: 3, sel: '#tabla a[name="edit"]', nota: 'El lápiz **edita** el cliente y su correo de factura.' },
            ],
        },
        {
            quien: 'Comercial / Administrador', titulo: 'Registra el contrato', corto: 'Contratos', icono: 'fas fa-file-contract',
            url: '/cnfg-organizacionales/clientescontratos/create', ruta: 'Facturación > Contratos > Nuevo',
            texto: 'El contrato fija las fechas y el correo que recibe la prefactura.',
            marcas: [
                { n: 1, sel: 'div[class^="input-"]:has([name="CLIE_ID"])', nota: 'Elige el **cliente**.' },
                { n: 2, sel: 'div[class^="input-"]:has([name="CLCO_CODIGO"])', nota: 'El **código** del contrato.' },
                { n: 3, sel: 'div[class^="input-"]:has([name="CLCO_FECHAINICIO"])', nota: '**Inicio y fin** de la vigencia.' },
                { n: 4, sel: 'div[class^="input-"]:has([name="CLCO_EMAILNOTIFICACION"])', nota: 'El **correo** donde llega la prefactura.' },
            ],
            tip: 'Si el contrato no tiene correo, la prefactura se envía al **correo de factura del cliente**.',
        },
        {
            quien: 'Comercial / Administrador', titulo: 'Define las tarifas', corto: 'Tarifas', icono: 'fas fa-tags',
            url: '/cnfg-organizacionales/tarifas/create', ruta: 'Facturación > Tarifas > Nueva',
            texto: 'Cuánto se cobra por cada servicio, recurso y zona.',
            marcas: [
                { n: 1, sel: 'div[class^="input-"]:has([name="CLIE_ID"])', nota: '**Cliente y contrato** de la tarifa.' },
                { n: 2, sel: 'div[class^="input-"]:has([name="SERV_ID"])', nota: 'El **servicio**, recurso, zona y unidad de medida.' },
                { n: 3, sel: 'div.input-currency', texto: 'Valor Venta', nota: 'El **valor de venta**: con él se calcula la prefactura.' },
            ],
            ojo: 'Sin tarifa para el servicio, lo trabajado **no suma** en la prefactura.',
        },
        {
            quien: 'Facturación', titulo: 'Crea el lote del periodo', corto: 'Nuevo lote', icono: 'fas fa-layer-group',
            url: '/prefacturacion/lotes/create', ruta: 'Facturación > Lotes > Nuevo',
            texto: 'Elige el periodo y los clientes; OpForce suma lo trabajado.',
            marcas: [
                { n: 1, sel: 'div[class^="input-"]:has([name="PFLO_FECHADESDE"])', nota: '**Fecha inicio** y **fecha fin** del periodo.' },
                { n: 2, sel: 'fieldset', texto: 'Clientes', nota: 'Marca los **clientes** (o «Todos»).' },
                { n: 3, sel: 'button.btn-search', lado: 'derecha', nota: '**«Consultar»** muestra cantidad y total por contrato.' },
                { n: 4, sel: '#consolidado', nota: 'Revisa el **consolidado** y guarda el lote.' },
            ],
        },
        {
            quien: 'Facturación', titulo: 'Consulta los lotes', corto: 'Lotes', icono: 'fas fa-list',
            url: '/prefacturacion/lotes', ruta: 'Facturación > Lotes',
            texto: 'Cada lote con su periodo, cuántas prefacturas tiene y el total.',
            marcas: [
                { n: 1, sel: 'a[name="create"]', lado: 'derecha', nota: '**«Crear Nuevo»** crea un lote nuevo.' },
                { n: 2, sel: '#tabla tbody tr', nota: 'Periodo, **prefacturas** y **total** del lote.' },
                { n: 3, sel: '#tabla a[name="edit"]', nota: 'Ábrelo para **prefacturar y enviar**.' },
            ],
        },
        {
            quien: 'Facturación', titulo: 'Prefactura y envía al cliente', corto: 'Enviar', icono: 'fas fa-paper-plane', alto: 1400, recorte: 'marcas', relleno: 40,
            url: '/prefacturacion/lotes/' + loteActivo + '/edit', ruta: 'Facturación > Lotes > Editar lote',
            texto: 'Desde el lote: código de prefactura, correo al cliente y soportes.',
            marcas: [
                { n: 1, sel: '#consolidado', nota: 'Una fila por **cliente y contrato**.' },
                { n: 2, sel: '#consolidado a.btn-purple', nota: '**Sobre**: envía la prefactura al correo del cliente.' },
                { n: 3, sel: '#consolidado a.btn-success', nota: '**Excel** con el detalle de lo trabajado.' },
                { n: 4, sel: '#consolidado a.btn-warning', lado: 'derecha', nota: '**PDF**: la carta de prefacturación.' },
            ],
            tip: 'Si la fila aún no tiene código, toca el **sello** («Prefacturar») primero.',
        },
        {
            quien: 'Facturación', titulo: 'Sigue la aceptación', corto: 'Aceptación', icono: 'fas fa-envelope-circle-check',
            url: '/prefacturacion/prefacturas', ruta: 'Facturación > Prefacturas',
            texto: 'Todas las prefacturas: cuáles aceptó el cliente y su código DIAN.',
            marcas: [
                { n: 1, sel: '.dataTables_filter input', nota: '**Busca** por cliente, lote o código.' },
                { n: 2, sel: '#tabla tbody tr', nota: 'La etiqueta dice si está **Pendiente** o **Aceptada** por el cliente.' },
                { n: 3, sel: '#tabla tbody td:last-child', nota: 'Lápiz (**observaciones**), reenviar, **Excel** y **PDF**.' },
            ],
            tip: 'El cliente recibe un correo con botones **Aceptar / Rechazar**; la respuesta queda aquí sola.',
        },
    ],
    recuerda: [
        { icono: 'fas fa-tags', texto: 'Antes de cerrar el periodo, revisa que cada servicio tenga **tarifa**.' },
        { icono: 'fas fa-envelope', texto: 'Verifica el **correo de notificación** del contrato o del cliente.' },
        { icono: 'fas fa-calendar-days', texto: 'Un **lote** por periodo: no repitas fechas para el mismo cliente.' },
        { icono: 'fas fa-file-excel', texto: 'Descarga el **Excel de detalle** como soporte de la factura.' },
    ],
};

for (const p of guia.pasos) if ((p.marcas || []).some((m) => m.sel.includes('#tabla'))) p.acciones = [esperarTabla, ...(p.acciones || [])];

export default guia;
