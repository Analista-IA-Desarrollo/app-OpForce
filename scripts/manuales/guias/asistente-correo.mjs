// Manual de «Mi asistente de correo». Formato de guía: ver guias/_formato.md
// PRIVACIDAD: nunca se captura un Gmail real. Todo se toma como Ana (manual.empleado, sin Gmail conectado) y, para ver
// la bandeja, el paso reemplaza las respuestas del servidor (fetch) por correos de EJEMPLO y vuelve a arrancar el asistente.
// Lo que el asistente intente guardar o enviar en la demo se responde en el navegador y nunca llega al servidor.
const ana = 'manual.empleado';
const YO = 'ana.torres@ejemplo.co';

const DEMO = `(async () => {
  // primero deja que el asistente real termine de arrancar (pinta «Conectar»), para que no pise la demo
  for (let t = Date.now(); !document.querySelector('.ca-conectar') && Date.now() - t < 40000;) await new Promise((r) => setTimeout(r, 300));
  const yo = '${YO}';
  const h = (n) => new Date(Date.now() - n * 3600e3).toISOString();
  const dia = (n) => new Date(Date.now() + n * 864e5).toISOString().slice(0, 10);
  const m = (id, de, asunto, horas, cuerpo, etq = ['INBOX'], adj = []) => ({ id, hiloId: 't' + id, remitente: de, destinatarios: [yo], cc: [], asunto, fecha: h(horas),
    cuerpo, extracto: cuerpo.slice(0, 120), etiquetas: etq, etiquetasApp: [], adjuntos: adj, messageId: '<' + id + '@ejemplo.co>', html: '' });
  const M = [
    m('1', 'Carlos Méndez <carlos.mendez@ejemplo.co>', 'Aprobación urgente: orden de compra OC-1045', 1, 'Hola Ana, ¿me ayudas a aprobar la orden de compra OC-1045 antes del viernes? Sin la aprobación no podemos despachar. ¿Puedes confirmarme hoy? Gracias.', ['INBOX', 'UNREAD', 'IMPORTANT'], ['OC-1045.pdf']),
    m('2', 'Paula Vélez <paula.velez@ejemplo.co>', '¿Me envías el informe de inventario de noviembre?', 5, 'Buenos días Ana, ¿me puedes enviar el informe de inventario de noviembre? Lo necesito para el comité del lunes. Quedo atenta.', ['INBOX', 'UNREAD']),
    m('3', 'Bodega Buenaventura <bodega@ejemplo.co>', 'Pendiente: firma del acta de entrega', 26, 'Ana, quedó pendiente tu firma en el acta de entrega de la dotación. ¿Puedes pasar mañana? Por favor confirma.', ['INBOX']),
    m('4', 'Talento Humano <talento.humano@ejemplo.co>', 'Recordatorio: capacitación en seguridad el jueves', 30, 'Te recordamos la capacitación en seguridad y salud en el trabajo el jueves a las 9:00 a. m. en la sala 2.', ['INBOX']),
    m('5', 'Boletín Logística <boletin@ejemplo.co>', 'Novedades del sector logístico · edición semanal', 50, 'Las noticias de la semana en transporte y logística. Para dejar de recibir este boletín, cancela tu suscripción.', ['INBOX', 'CATEGORY_PROMOTIONS']),
    m('6', 'Jorge Arango <jorge.arango@ejemplo.co>', 'Re: Cotización de montacargas', 75, 'Ana, quedo atento a tu respuesta sobre la cotización que te envié la semana pasada.', ['INBOX']),
  ];
  const T = [
    { id: 'tr-1', titulo: 'Aprobar la orden de compra OC-1045', estado: 'PENDIENTE', prioridad: 'CRITICA', fechaLimite: dia(1), hiloId: 't1', contacto: 'Carlos Méndez' },
    { id: 'tr-2', titulo: 'Enviar informe de inventario de noviembre', estado: 'EN_CURSO', prioridad: 'ALTA', fechaLimite: dia(3), hiloId: 't2', contacto: 'Paula Vélez' },
    { id: 'tr-3', titulo: 'Firmar acta de entrega de dotación', estado: 'PENDIENTE', prioridad: 'MEDIA', fechaLimite: dia(2) },
    { id: 'tr-4', titulo: 'Revisar cotización de montacargas', estado: 'COMPLETADO', prioridad: 'MEDIA', completada: dia(0) },
  ];
  const json = (d) => new Response(JSON.stringify(d), { status: 200, headers: { 'Content-Type': 'application/json' } });
  const real = window.fetch.bind(window);
  window.fetch = async (url, o) => {
    const u = String(url);
    if (!u.includes('/mi-correo/api/')) return real(url, o);
    if (u.includes('/api/estado')) return json({ conectado: true, cuenta: yo, usuario: { nombre: 'Ana María Torres', email: yo }, google: true, ia: false, calendario: false,
      perfil: { config: {}, entrenamiento: { perfil: { cargo: 'Coordinadora de bodega', area: 'Logística' } }, memoria: [], estados: {}, progreso: {}, tareas: T, recordatorios: [] } });
    if (u.includes('/api/correos')) return json({ mensajes: M });
    if (u.includes('/api/hilo/')) { const id = decodeURIComponent(u.split('/api/hilo/')[1].split('?')[0]); return json({ mensajes: M.filter((x) => x.hiloId === id) }); }
    if (u.includes('/api/calendario')) return json({ conectado: false, eventos: [] });
    return json({ ok: true });
  };
  const viejo = document.getElementById('correo-app');
  const nuevo = viejo.cloneNode(false);
  nuevo.innerHTML = '<div id="ca-cabecera"></div><div id="ca-main"></div><aside id="ca-chat" class="ca-chat" hidden></aside><div id="ca-avisos" class="ca-avisos"></div>';
  viejo.replaceWith(nuevo);
  const s = document.querySelector('script[src*="mi-correo/js/app.js"]').src;
  await import(s + (s.includes('?') ? '&' : '?') + 'demo=' + Date.now());
  await new Promise((r) => setTimeout(r, 2500));
  document.querySelectorAll('.ca-avisos > *').forEach((e) => e.remove());
})()`;

const demo = { eval: DEMO, pausa: 1500 };
// Espera (hasta 40 s) a que aparezca un elemento: el asistente arranca después de consultar su estado al servidor
const esperarA = (sel) => `new Promise((r) => { const t = Date.now(); (function f() { if (document.querySelector('${sel}') || Date.now() - t > 40000) setTimeout(r, 600); else setTimeout(f, 300); })(); })`;
const css = '.ca-avisos{display:none!important}';

export default {
    slug: 'asistente-correo',
    titulo: 'Mi asistente de correo',
    proceso: 'personal',
    color: '#B35A3B',
    icono: 'fas fa-envelope-open-text',
    usuario: ana,
    subtitulo: 'Conecta tu Gmail y deja que el asistente te ordene la bandeja todos los días.',
    sirve: [
        { icono: 'fas fa-inbox', titulo: 'Ordenar', texto: 'Separa **lo que te toca**, lo que esperas y lo que archivas.' },
        { icono: 'fas fa-reply', titulo: 'Responder', texto: 'Respondes, aplazas o cierras con **un clic**.' },
        { icono: 'fas fa-list-check', titulo: 'No olvidar', texto: 'Convierte correos en **tareas** y recordatorios.' },
    ],
    roles: [
        { icono: 'fas fa-user', quien: 'Cualquier persona', hace: 'Conecta su propio Gmail; **solo ella** ve su correo.' },
        { icono: 'fas fa-wand-magic-sparkles', quien: 'El asistente', hace: 'Ordena y sugiere; **nunca envía** sin que confirmes.' },
    ],
    donde: 'Menú de tu usuario › **Mi asistente de correo** (dirección /mi-correo).',
    pasos: [
        {
            quien: 'La primera vez', titulo: 'Conecta tu Gmail', corto: 'Conectar', icono: 'fab fa-google',
            url: '/mi-correo', ruta: 'Mi asistente de correo',
            texto: 'Una sola vez: Google te pide permiso y vuelves aquí.',
            acciones: [{ eval: esperarA('.ca-conectar') }],
            marcas: [
                { n: 1, sel: '.ca-conectar a.ca-btn--pri, .ca-conectar .ca-nota', nota: 'Toca **«Conectar mi Gmail»** y elige tu cuenta.' },
                { n: 2, sel: '.ca-promesas', nota: 'Tu correo **no se guarda** en OpForce y puedes desconectarlo.' },
            ],
            tip: 'Las imágenes que siguen usan **correos de ejemplo**.',
        },
        {
            quien: 'Cada mañana', titulo: 'Tu día en una mirada', corto: 'Hoy', icono: 'fas fa-sun', css,
            url: '/mi-correo', ruta: 'Mi asistente de correo > Hoy',
            texto: 'El asistente te dice qué hacer primero.',
            acciones: [demo],
            marcas: [
                { n: 1, sel: '.ca-cab__txt', nota: 'El resumen: **cuánto te toca** y qué es urgente.' },
                { n: 2, sel: '.ca-kpis', nota: 'Tus bandejas: **te toca, esperando, leer luego, archivar**.' },
                { n: 3, sel: '.ca-siguiente', nota: '**Tu siguiente paso**: responde o márcalo como hecho.' },
                { n: 4, sel: '.ca-tabs', nota: 'Hoy, bandeja, **tareas**, calendario y tu asistente.' },
            ],
        },
        {
            quien: 'Todos los días', titulo: 'Tu bandeja ya ordenada', corto: 'Bandeja', icono: 'fas fa-inbox', alto: 900,
            css: css + '.ca-filas > li.ca-fila:first-child .ca-fila__acc{display:flex!important}', // los atajos salen al pasar el mouse: se muestran en la primera fila
            url: '/mi-correo', ruta: 'Mi asistente de correo > Bandeja',
            texto: 'Cada correo cae en su bandeja, con el motivo.',
            acciones: [demo, { click: '.ca-tabs button[data-k="bandeja"]', pausa: 1200 }],
            marcas: [
                { n: 1, sel: '.ca-seg', nota: 'Cambia de bandeja; el número dice **cuántos** hay.' },
                { n: 2, sel: '.ca-buscar', nota: '**Busca** por persona o asunto.' },
                { n: 3, sel: 'li.ca-fila', nota: 'Toca un correo para **leerlo** al lado.' },
                { n: 4, sel: 'li.ca-fila .ca-fila__acc', nota: 'Atajos: **responder, esperar, leer luego, hecho**.' },
            ],
        },
        {
            quien: 'Todos los días', titulo: 'Lee y decide en un clic', corto: 'Decidir', icono: 'fas fa-hand-pointer', alto: 900, css,
            url: '/mi-correo', ruta: 'Bandeja > conversación',
            texto: 'Decide y el correo pasa a su bandeja (también en Gmail).',
            acciones: [demo, { click: '.ca-tabs button[data-k="bandeja"]', pausa: 1200 }, { click: 'li.ca-fila', pausa: 2000 }],
            marcas: [
                { n: 1, sel: '.ca-lectura__cab button[data-a="responder"]', nota: '**«Responder»**: te propone un borrador; tú lo envías.' },
                { n: 2, sel: '.ca-lectura__cab button[data-a="menu-esperar"]', nota: '**«Esperar»**: vuelve si no te responden.' },
                { n: 3, sel: '.ca-lectura__cab button[data-a="a-tarea"]', nota: '**«Tarea»**: conviértelo en una tarea con fecha.' },
                { n: 4, sel: '.ca-lectura__cab button[data-a="hecho"]', nota: '**«Hecho»**: se archiva y sale de tu lista.' },
            ],
        },
        {
            quien: 'Para no olvidar', titulo: 'Tus tareas', corto: 'Tareas', icono: 'fas fa-list-check', css,
            url: '/mi-correo', ruta: 'Mi asistente de correo > Tareas',
            texto: 'Lo que sale de tus correos y lo que agregas tú.',
            acciones: [demo, { click: '.ca-tabs button[data-k="tareas"]', pausa: 1200 }],
            marcas: [
                { n: 1, sel: '.ca-seccab button[data-a="nueva-tarea"]', nota: '«Nueva tarea» para agregar una a mano.' },
                { n: 2, sel: '.ca-kanban', nota: '**Arrástralas** entre por hacer, en curso y hechas.' },
                { n: 3, sel: 'article.ca-tarea', nota: 'Cada una con **prioridad, fecha** y el correo de origen.' },
            ],
        },
        {
            quien: 'Una vez', titulo: 'Enséñale a tu asistente', corto: 'Ajustar', icono: 'fas fa-user-gear', alto: 1500, css,
            url: '/mi-correo', ruta: 'Mi asistente de correo > Mi asistente',
            texto: 'Entre más le cuentas, mejor ordena.',
            acciones: [demo, { click: '.ca-tabs button[data-k="asistente"]', pausa: 1200 }],
            marcas: [
                { n: 1, sel: '.ca-roles', nota: 'Elige el **rol** que más se parece a tu trabajo.' },
                { n: 2, sel: '.ca-sec', texto: 'Quién eres', nota: 'Tu cargo, tu área y **cómo escribes** (trato y firma).' },
                { n: 3, sel: '.ca-sec', texto: 'Tus reglas', nota: '**VIP**, temas importantes y lo que debe ignorar.' },
            ],
        },
    ],
    recuerda: [
        { icono: 'fas fa-lock', texto: 'Solo **tú** ves tu correo: OpForce no lo guarda.' },
        { icono: 'fas fa-hand', texto: 'El asistente **nunca envía** nada sin que lo confirmes.' },
        { icono: 'fas fa-bullseye', texto: 'Empieza el día por **«Te toca»** y vacíala con «Hecho».' },
        { icono: 'fas fa-power-off', texto: 'Puedes **desconectar** tu Gmail cuando quieras desde «Mi asistente».' },
    ],
};
