// Manual de la Mesa de servicios de TI. Formato de guía: ver guias/_formato.md
const ana = 'manual.empleado';
const casoDe = (estado) => `{{sql: select "TISO_ID" from "TIC_SOLICITUDES" s join users u on u.id = s."USER_ID" where u.username = '${ana}' and "TISO_ESTADO" = '${estado}' and "TISO_FECHAELIMINADO" is null order by 1 desc limit 1}}`;

export default {
    slug: 'mesa-servicios',
    titulo: 'Mesa de servicios de TI',
    proceso: 'tecnologia',
    color: '#5B8A9A',
    icono: 'fas fa-headset',
    subtitulo: 'Pide ayuda a Tecnología, sigue tu caso y confirma cuando quede resuelto.',
    sirve: [
        { icono: 'fas fa-hand', titulo: 'Pedir', texto: 'Cuenta qué pasa en **un solo formulario**.' },
        { icono: 'fas fa-comments', titulo: 'Conversar', texto: 'TI te responde en el caso y te avisa en la **campana**.' },
        { icono: 'fas fa-star', titulo: 'Cerrar', texto: 'Confirma que quedó y **califica** la atención.' },
    ],
    roles: [
        { icono: 'fas fa-user', quien: 'Solicitante', hace: 'Pide ayuda, responde y confirma **«Sí, ya quedó»**.' },
        { icono: 'fas fa-user-gear', quien: 'Equipo de TI', hace: 'Toma el caso, responde y lo marca **resuelto**.' },
    ],
    donde: 'Menú superior › **Tecnología** › Mesa de servicios › Pedir ayuda / Mis solicitudes / Casos de soporte. También con el botón **auriculares** de la barra superior.',
    pasos: [
        {
            quien: 'Solicitante', titulo: 'Pide ayuda a TI', corto: 'Pedir', icono: 'fas fa-headset', usuario: ana, alto: 900,
            url: '/tic/pti/casos/nuevo', ruta: 'Tecnología > Mesa de servicios > Pedir ayuda',
            texto: 'Cuenta qué pasa con tus palabras; TI completa el resto.',
            acciones: [{ escribir: ['input[name="asunto"]', 'No me abre la impresora de la bodega'] }, { eval: 'scrollTo(0,0)' }],
            marcas: [
                { n: 1, sel: 'select[name="linea"]', nota: 'Elige la **compañía** y el **tipo de soporte**.' },
                { n: 2, sel: 'input[name="asunto"]', nota: 'El **asunto**: en pocas palabras, qué necesitas.' },
                { n: 3, sel: 'textarea[name="descripcion"]', nota: 'Qué estabas haciendo y qué mensaje sale. Puedes **adjuntar** una captura.' },
                { n: 4, sel: '.tic-prios', nota: '**Prioridad**: qué tanto te afecta.' },
                { n: 5, sel: 'button.eg-btn--area', texto: 'Enviar solicitud', lado: 'derecha', nota: 'Toca **«Enviar solicitud»**.' },
            ],
            tip: 'Con el botón de **auriculares** de la barra superior pides ayuda desde cualquier pantalla: OpForce anota desde dónde.',
        },
        {
            quien: 'Solicitante', titulo: 'Sigue tus solicitudes', corto: 'Seguir', icono: 'fas fa-inbox', usuario: ana,
            url: '/tic/pti/mis-solicitudes', ruta: 'Mesa de servicios > Mis solicitudes',
            texto: 'Todo lo que le has pedido a TI y en qué va.',
            marcas: [
                { n: 1, sel: '.cp-banner', nota: 'Aviso cuando TI **resolvió** un caso tuyo.' },
                { n: 2, sel: '.pti-tabla tbody tr', nota: 'Cada caso con su **estado**. Toca el asunto para abrirlo.' },
                { n: 3, sel: '#btns-top a.btn-primary', lado: 'derecha', nota: '**«Nueva solicitud»** para pedir algo más.' },
            ],
        },
        {
            quien: 'Solicitante', titulo: 'Conversa con TI', corto: 'Conversar', icono: 'fas fa-comments', usuario: ana, alto: 1250,
            url: '/tic/pti/casos/' + casoDe('en_curso'), ruta: 'Mis solicitudes > Caso > Seguimiento',
            texto: 'Lo que escribes le llega al técnico; sus respuestas te llegan a la campana y al correo.',
            marcas: [
                { n: 1, sel: '.tic-chat__list', nota: 'La **conversación** con el equipo de TI.' },
                { n: 2, sel: '.tic-reply textarea', nota: 'Escribe tu respuesta…' },
                { n: 3, sel: '.tic-reply button.eg-btn--area', nota: '…y toca **«Enviar»**.' },
            ],
        },
        {
            quien: 'Solicitante', titulo: '¿Ya quedó? Ciérralo tú', corto: 'Ya quedó', icono: 'fas fa-hand-sparkles', usuario: ana,
            url: '/tic/pti/casos/' + casoDe('en_curso'), ruta: 'Mis solicitudes > Caso',
            texto: 'Si se solucionó antes de que TI lo marque, ciérralo en un clic.',
            recorte: 'marcas', relleno: 70,
            marcas: [
                { n: 1, sel: '.tic-head', nota: 'El **estado** y la **prioridad** de tu caso.' },
                { n: 2, sel: '.tic-rate button.eg-btn--area', nota: '**«Sí, ya quedó: cerrar el caso»**.' },
            ],
        },
        {
            quien: 'Solicitante', titulo: 'Confirma y califica', corto: 'Calificar', icono: 'fas fa-star', usuario: ana,
            url: '/tic/pti/casos/' + casoDe('resuelta'), ruta: 'Mis solicitudes > Caso resuelto',
            texto: 'Cuando TI marca tu caso como resuelto, tú das la última palabra.',
            recorte: 'marcas', relleno: 60,
            marcas: [
                { n: 1, sel: '.pti-estrellas', nota: '**Califica** la atención de 1 a 5.' },
                { n: 2, sel: '.tic-rate button.eg-btn--area', nota: '**«Confirmar y cerrar el caso»**.' },
                { n: 3, sel: 'button[data-pti-abrir="reabrir"]', nota: '¿Sigue fallando? **«No quedó resuelto (reabrir)»**.' },
            ],
            ojo: 'Si no contestas, el caso se **cierra solo** después de unos días.',
        },
        {
            quien: 'Equipo de TI', titulo: 'Revisa los casos abiertos', corto: 'Casos', icono: 'fas fa-list-check',
            url: '/tic/pti/casos', ruta: 'Mesa de servicios > Casos de soporte',
            texto: 'Los más nuevos arriba; el semáforo dice cuánto tiempo queda.',
            marcas: [
                { n: 1, sel: 'form.pti-filtros', nota: 'Filtra por **estado, prioridad, responsable** o busca.' },
                { n: 2, sel: '.pti-tabla tbody tr', texto: 'Outlook', nota: 'Toca el **asunto** para abrir el caso.' },
                { n: 3, sel: '.pti-tabla button.eg-btn--line', texto: 'Tomar', nota: '**«Tomar»**: el caso queda a tu cargo.' },
                { n: 4, sel: '.pti-tabla .pti-sla', nota: '**Tiempo** que queda para responder o resolver.' },
            ],
        },
        {
            quien: 'Equipo de TI', titulo: 'Atiende el caso', corto: 'Atender', icono: 'fas fa-hand', alto: 1000,
            url: '/tic/pti/casos/' + casoDe('nueva'), ruta: 'Casos de soporte > Caso',
            texto: 'No hay que llenar campos: al responder, el caso pasa solo a «En proceso».',
            marcas: [
                { n: 1, sel: '.tic-show__side form button', texto: 'Tomar este caso', lado: 'derecha', nota: '**«Tomar este caso»**.' },
                { n: 2, sel: '.tic-show__side .cp-dl', lado: 'derecha', nota: 'Quién pidió y **hasta cuándo** hay para responder y resolver.' },
                { n: 3, sel: '[data-pti-parecidos]', nota: '**Casos parecidos** ya resueltos: ideas para solucionarlo.' },
                { n: 4, sel: '#editar select[name="estado"]', nota: 'Cambia estado o responsable solo si hace falta (p. ej. **En espera**).' },
            ],
        },
        {
            quien: 'Equipo de TI', titulo: 'Responde y marca resuelto', corto: 'Responder', icono: 'fas fa-reply', alto: 1700,
            url: '/tic/pti/casos/' + casoDe('en_curso'), ruta: 'Caso > Seguimiento',
            // sin desplazar la página (desplazada, la barra superior queda pintada en medio de la captura); se recorta a lo marcado
            recorte: 'marcas', relleno: 60,
            texto: 'Al solicitante le llega por correo y en su campana.',
            marcas: [
                { n: 1, sel: '.tic-msg.is-internal', nota: '**Nota interna**: solo la ve el equipo de TI.' },
                { n: 2, sel: 'label.tic-internal', nota: 'Desmárcalo para dejar una **nota interna**.' },
                { n: 3, sel: '.tic-reply button[name="resolver"]', nota: '**«Responder y marcar resuelto»**: el solicitante confirma o reabre.' },
                { n: 4, sel: '.tic-reply button.eg-btn--area', nota: '**«Responder»**: el caso sigue en proceso.' },
            ],
        },
        {
            quien: 'Todos', titulo: 'Tu campana te avisa', corto: 'Avisos', icono: 'fas fa-bell', usuario: ana,
            url: '/tic/pti/mis-solicitudes', ruta: 'Barra superior > campana',
            acciones: [{ click: '#eco-avisos > button', pausa: 3500 }],
            texto: 'Respuestas de TI y casos por confirmar.',
            recorte: 'marcas', relleno: 40,
            marcas: [
                { n: 1, sel: '#eco-avisos > button', margen: 4, nota: 'La **campana**: el número dice cuántos avisos nuevos tienes.' },
                { n: 2, sel: '.eco-av__panel', nota: 'Toca un aviso y te lleva **directo** al caso.' },
            ],
        },
        {
            quien: 'Solicitante', titulo: 'También desde el celular', corto: 'Celular', icono: 'fas fa-mobile-screen', usuario: ana, movil: true,
            url: '/tic/pti/mis-solicitudes', ruta: 'Mesa de servicios > Mis solicitudes',
            texto: 'Tus casos en tarjetas, con su estado.',
            marcas: [
                { n: 1, sel: 'a.pti-card', cual: 0, nota: 'Toca una tarjeta para ver el caso y responder.' },
                { n: 2, sel: '#btns-top a.btn-primary', nota: 'Pide ayuda desde donde estés.' },
            ],
        },
    ],
    recuerda: [
        { icono: 'fas fa-pen', texto: 'Un caso por problema, con un **asunto claro** y, si puedes, una captura.' },
        { icono: 'fas fa-signal', texto: 'Usa la **prioridad** con criterio: «Alta» es cuando no puedes trabajar.' },
        { icono: 'fas fa-bell', texto: 'Revisa la **campana**: ahí ves las respuestas de TI.' },
        { icono: 'fas fa-circle-check', texto: 'Cuando quede, confirma el cierre y **califica**: así mejora el servicio.' },
    ],
};
