// Manual de Compras. Formato de guía: ver guias/_formato.md
const ana = 'manual.empleado';
const solDe = (estado, usuario = ana) => `{{sql: select "SOLI_ID" from "CMP_SOLICITUDES" s join users u on u.id = s."USER_ID" where u.username = '${usuario}' and "SOLI_ESTADO" = '${estado}' order by 1 desc limit 1}}`;
const conversacion = `{{sql: select s."SOLI_ID" from "CMP_SOLICITUDES" s where exists (select 1 from "CMP_NOTAS" n where n."SOLI_ID" = s."SOLI_ID" and n."NOTA_TIPO" = 'solicitante') order by 1 desc limit 1}}`;

export default {
    slug: 'compras',
    titulo: 'Compras',
    proceso: 'compras',
    color: '#8B5E34',
    icono: 'fas fa-cart-shopping',
    subtitulo: 'Pide lo que necesitas para tu centro de trabajo y sigue tu pedido hasta que llegue.',
    sirve: [
        { icono: 'fas fa-basket-shopping', titulo: 'Pedir', texto: 'Productos para tu centro, en **un solo formulario**.' },
        { icono: 'fas fa-eye', titulo: 'Seguir', texto: 'Ves en qué va: **por atender, con el proveedor, completada**.' },
        { icono: 'fas fa-comments', titulo: 'Hablar', texto: 'Compras te responde ahí mismo y te avisa en la **campana**.' },
    ],
    roles: [
        { icono: 'fas fa-user', quien: 'Solicitante', hace: 'Pide, conversa con compras y confirma **«Ya lo recibí»**.' },
        { icono: 'fas fa-user-tie', quien: 'Equipo de compras', hace: 'Atiende, compara precios, crea órdenes y responde.' },
    ],
    donde: 'Menú superior › **Compras** › Nueva solicitud / Mis solicitudes / Tablero de solicitudes.',
    pasos: [
        {
            quien: 'Solicitante', titulo: 'Pide una compra', corto: 'Pedir', icono: 'fas fa-cart-plus', usuario: ana, alto: 980,
            url: '/compras/solicitudes/nueva', ruta: 'Compras > Nueva solicitud',
            texto: 'Tres pasos en la misma pantalla. Toca el producto y queda en tu lista.',
            acciones: [{ click: 'button.cp-chip', texto: 'Guantes' }, { click: 'button.cp-chip', texto: 'Botas' }, { eval: 'scrollTo(0,0)' }],
            marcas: [
                { n: 1, sel: '.cp-centro__box', nota: 'Elige **tu centro de trabajo**.' },
                { n: 2, sel: 'input[data-cp-q]', nota: 'Escribe qué buscas o toca un **producto sugerido**.' },
                { n: 3, sel: 'button[data-cp-other]', nota: '¿No está en el catálogo? «Agregar otro producto».' },
                { n: 4, sel: 'button[data-cp-submit]', lado: 'derecha', nota: 'Revisa el resumen y toca **«Enviar solicitud»**.' },
            ],
            tip: 'Al enviarla, compras recibe un aviso y tú la ves en **Mis solicitudes**.',
        },
        {
            quien: 'Solicitante', titulo: 'Sigue tus solicitudes', corto: 'Seguir', icono: 'fas fa-list-check', usuario: ana,
            url: '/compras/mis-solicitudes', ruta: 'Compras > Mis solicitudes',
            texto: 'Cada tarjeta dice en qué va tu pedido.',
            marcas: [
                { n: 1, sel: 'button.cp-filter[data-f="accion"]', nota: '**Requieren tu acción**: lo que te toca a ti.' },
                { n: 2, sel: 'article.cp-card', nota: 'El **estado** de cada solicitud y lo que pediste.' },
                { n: 3, sel: 'button.eg-btn', texto: 'Confirmar recepción', nota: '¿Ya te llegó? Confírmalo con **un clic**.' },
            ],
        },
        {
            quien: 'Solicitante', titulo: 'Ya lo recibí · Ya no la necesito', corto: 'Cerrar', icono: 'fas fa-circle-check', usuario: ana,
            url: '/compras/solicitudes/' + solDe('en_pedido'), ruta: 'Mis solicitudes > Ver detalle',
            texto: 'Tú cierras tu solicitud cuando llega lo pedido.',
            recorte: 'marcas', relleno: 90,
            marcas: [
                { n: 1, sel: '.sui-pagehead button, .sui-pagehead .btn', texto: 'recib', nota: '**«Ya lo recibí»**: la solicitud queda completada.' },
                { n: 2, sel: '.cp-headcard', nota: 'Aquí ves el estado y la fecha para la que lo pediste.' },
            ],
            tip: 'Si aún no tiene orden de compra y ya no la necesitas, toca **«Ya no la necesito»** y compras deja de gestionarla.',
        },
        {
            quien: 'Solicitante', titulo: 'Escríbele a compras', corto: 'Conversar', icono: 'fas fa-comments', usuario: ana,
            url: '/compras/solicitudes/' + solDe('pendiente'), ruta: 'Ver detalle > Seguimiento',
            acciones: [{ click: 'button[data-tab="seguimiento"]' }],
            texto: 'Todo queda en la bitácora y compras recibe aviso.',
            marcas: [
                { n: 1, sel: 'button[data-tab="seguimiento"]', nota: 'Abre la pestaña **Seguimiento**.' },
                { n: 2, sel: '[data-pane="seguimiento"] .eg-card', texto: 'Escribir a compras', nota: 'Escribe tu mensaje y toca **«Enviar a compras»**.' },
            ],
        },
        {
            quien: 'Equipo de compras', titulo: 'Atiende desde el tablero', corto: 'Tablero', icono: 'fas fa-table-columns',
            url: '/compras/tablero', ruta: 'Compras > Tablero de solicitudes',
            texto: 'Las solicitudes avanzan por columnas, de izquierda a derecha.',
            marcas: [
                { n: 1, sel: '.cp-board__stats', nota: 'Cuántas hay activas y cuántas **requieren atención**.' },
                { n: 2, sel: 'button.cp-filter[data-f="urgente"]', nota: 'Filtra las **urgentes** o las que **vencen pronto**.' },
                { n: 3, sel: 'section.cp-col', nota: '**Por atender**: lo que acaba de llegar.' },
                { n: 4, sel: 'a.cp-cta', texto: 'Armar orden', nota: '**«Armar orden»** abre el cuadro comparativo.' },
            ],
        },
        {
            quien: 'Equipo de compras', titulo: 'Compara precios y crea la orden', corto: 'Comparar', icono: 'fas fa-scale-balanced', alto: 1180,
            url: '/compras/solicitudes/' + conversacion, ruta: 'Solicitud > Cuadro comparativo',
            acciones: [{ click: '#tab-cuadro', pausa: 1200 }], // sin tocar «Combinación más barata»: el cuadro se guarda solo al cambiar
            texto: 'Escribe el precio de cada proveedor y OpForce elige la combinación más barata.',
            marcas: [
                { n: 1, sel: 'button[data-act="add"]', nota: 'Agrega los **proveedores** a comparar.' },
                { n: 2, sel: 'table[data-matrix]', nota: 'Escribe el **precio** de cada uno; toca un precio para asignarlo.' },
                { n: 3, sel: 'button[data-act="best"]', nota: '**Combinación más barata**: la elige sola.' },
                { n: 4, sel: '.cp-cuadro__go button[data-act="crear"]', lado: 'derecha', nota: '**«Crear órdenes»**: una por proveedor.' },
            ],
        },
        {
            quien: 'Equipo de compras', titulo: 'Responde al solicitante', corto: 'Responder', icono: 'fas fa-reply', alto: 1000,
            url: '/compras/solicitudes/' + conversacion, ruta: 'Solicitud > Seguimiento',
            acciones: [{ click: 'button[data-tab="seguimiento"]' }],
            texto: 'Le llega por correo y en su campana.',
            marcas: [
                { n: 1, sel: '.cp-timeline', nota: 'La **bitácora**: lo que se ha dicho y hecho.' },
                { n: 2, sel: '[data-pane="seguimiento"] .cp-mt', nota: '**Respuestas rápidas**: un clic y queda escrita.' },
                { n: 3, sel: '[data-pane="seguimiento"] label', texto: 'nota interna', nota: '**Nota interna**: solo la ve compras.' },
                { n: 4, sel: '[data-pane="seguimiento"] button.eg-btn--area', nota: 'Toca **«Responder»**.' },
            ],
        },
        {
            quien: 'Todos', titulo: 'Tu campana te avisa', corto: 'Avisos', icono: 'fas fa-bell', usuario: ana,
            url: '/compras/mis-solicitudes', ruta: 'Barra superior > campana',
            acciones: [{ click: '#eco-avisos > button', pausa: 2500 }],
            texto: 'Solicitudes nuevas, respuestas y pedidos por recibir.',
            recorte: 'marcas', relleno: 40,
            marcas: [
                { n: 1, sel: '#eco-avisos > button', margen: 4, nota: 'La **campana**: el número dice cuántos avisos nuevos tienes.' },
                { n: 2, sel: '.eco-av__panel', nota: 'Toca un aviso y te lleva **directo** a la solicitud.' },
            ],
        },
        {
            quien: 'Solicitante', titulo: 'También desde el celular', corto: 'Celular', icono: 'fas fa-mobile-screen', usuario: ana, movil: true,
            url: '/compras/mis-solicitudes', ruta: 'Compras > Mis solicitudes',
            texto: 'Las mismas pantallas se acomodan al celular.',
            marcas: [
                { n: 1, sel: 'article.cp-card', cual: 1, nota: 'Tus solicitudes en tarjetas, con su estado.' },
                { n: 2, sel: 'button.eg-btn', texto: 'Confirmar recepción', nota: 'Confirma la recepción desde la bodega.' },
            ],
        },
    ],
    recuerda: [
        { icono: 'fas fa-building', texto: 'Pide siempre para **tu centro de trabajo**: así los datos de SAP se llenan solos.' },
        { icono: 'fas fa-calendar-day', texto: 'Pon la **fecha para la que lo necesitas**; las que vencen pronto se atienden primero.' },
        { icono: 'fas fa-bell', texto: 'Revisa la **campana**: ahí ves las respuestas de compras.' },
        { icono: 'fas fa-box-open', texto: 'Cuando llegue lo pedido toca **«Ya lo recibí»**.' },
    ],
};
