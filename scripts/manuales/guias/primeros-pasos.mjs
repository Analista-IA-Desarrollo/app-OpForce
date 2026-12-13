// Manual de primeros pasos: cómo moverse en OpForce. Formato de guía: ver guias/_formato.md
// Todas las capturas como la empleada de ejemplo (manual.empleado): no muestran datos reales de nadie.
const ana = 'manual.empleado';

export default {
    slug: 'primeros-pasos',
    titulo: 'Primeros pasos en OpForce',
    proceso: 'personal',
    color: '#1b6aa8',
    icono: 'fas fa-compass',
    usuario: ana,
    subtitulo: 'Cómo moverte en OpForce: tu día, el menú, el buscador, los avisos y la ayuda.',
    sirve: [
        { icono: 'fas fa-sun', titulo: 'Tu día', texto: 'Lo que tienes pendiente, **en una sola pantalla**.' },
        { icono: 'fas fa-magnifying-glass', titulo: 'Encontrar', texto: 'Escribe lo que buscas y OpForce **te lleva**.' },
        { icono: 'fas fa-bell', titulo: 'Enterarte', texto: 'La **campana** te avisa lo que te toca.' },
    ],
    roles: [
        { icono: 'fas fa-user', quien: 'Todos', hace: 'Entran, ven **Tu día** y abren las áreas que tienen permitidas.' },
        { icono: 'fas fa-headset', quien: 'Tecnología', hace: 'Te ayuda cuando tocas el botón de **auriculares**.' },
    ],
    donde: 'Al entrar llegas a **Mi espacio › Tu día**. Arriba están las categorías; a la izquierda, sus áreas.',
    pasos: [
        {
            quien: 'Todos', titulo: 'Tu día', corto: 'Inicio', icono: 'fas fa-sun',
            url: '/', ruta: 'Mi espacio > Tu día',
            texto: 'Al entrar ves lo más importante del día.',
            marcas: [
                { n: 1, sel: '.px-saludo h1', nota: 'Tu saludo y **cuántas áreas** tienes.' },
                { n: 2, sel: '.px-saludo button.px-buscador', nota: '**¿Qué necesitas hacer hoy?**: escribe y OpForce te lleva.' },
                { n: 3, sel: '.px-saludo .px-atajos', nota: '**Atajos** a lo que más usas.' },
                { n: 4, sel: '.px-pulso, .px-tarjeta:not(.px-saludo)', lado: 'derecha', nota: '**Pulso de hoy**: números que se mueven.' },
            ],
            tip: 'Toca el logo de **OpForce** (arriba a la izquierda) para volver aquí desde cualquier pantalla.',
        },
        {
            quien: 'Todos', titulo: 'El menú de áreas', corto: 'Menú', icono: 'fas fa-bars-staggered',
            url: '/', ruta: 'Barra superior > categorías',
            texto: 'Arriba eliges la categoría; a la izquierda salen sus áreas.',
            acciones: [{ click: '.px-cats button[data-sui-mega="tecnologia"]' }, { click: '[data-px-panel="tecnologia"] [data-px-grupo]', pausa: 500 }],
            completa: true,
            marcas: [
                { n: 1, sel: 'nav.px-cats', nota: 'Las **categorías**: Mi espacio, Operaciones, Compras, Tecnología…' },
                { n: 2, sel: '[data-px-panel="tecnologia"] .px-panel__cab', nota: 'La categoría elegida y sus **áreas**.' },
                { n: 3, sel: '[data-px-panel="tecnologia"] .px-grupo.is-abierto', nota: 'Toca un área y verás sus **opciones**.' },
                { n: 4, sel: '[data-px-panel="tecnologia"] button[data-px-compacto]', margen: 4, nota: 'Contrae el menú para tener **más espacio**.' },
            ],
            tip: 'Solo ves las áreas para las que tienes permiso.',
        },
        {
            quien: 'Todos', titulo: 'Busca o pide algo (Ctrl K)', corto: 'Buscar', icono: 'fas fa-magnifying-glass',
            url: '/', ruta: 'Barra superior > Buscar o pedir algo',
            texto: 'La forma más rápida de llegar a cualquier opción.',
            acciones: [{ click: 'button.px-buscar' }, { escribir: ['[data-sui-cmd-input]', 'compra'] }, { esperar: 800 }],
            completa: true,
            marcas: [
                { n: 1, sel: '.sui-cmdk__input', nota: 'Escribe lo que buscas: **compras, viajes, ayuda…**' },
                { n: 2, sel: '.sui-cmdk__list', nota: 'Elige con el mouse o con las **flechas** y **Enter**.' },
            ],
            tip: 'Desde cualquier pantalla abre el buscador con **Ctrl + K**.',
        },
        {
            quien: 'Todos', titulo: 'Tu asistente te avisa', corto: 'Avisos', icono: 'fas fa-bell',
            url: '/', ruta: 'Barra superior > campana',
            acciones: [{ click: '#eco-avisos > button', pausa: 3500 }],
            texto: 'Lo que te toca atender, respuestas a tus solicitudes y recordatorios.',
            recorte: 'marcas', relleno: 40,
            marcas: [
                { n: 1, sel: '#eco-avisos > button', margen: 4, nota: 'La **campana**: el número dice cuántos avisos nuevos tienes.' },
                { n: 2, sel: '.eco-av__lista', nota: 'Toca un aviso y te lleva **directo** a donde está.' },
                { n: 3, sel: '.eco-av__vistos', nota: '**Marcar como vistos** apaga el número.' },
            ],
        },
        {
            quien: 'Todos', titulo: 'La mini guía de cada pantalla', corto: 'Guía', icono: 'fas fa-circle-question',
            url: '/tic/pti/mis-solicitudes', ruta: 'Junto al título > Guía',
            acciones: [{ abrir: 'details.eg-guia', pausa: 1500 }], // deja terminar la animación de apertura antes de medir
            texto: '¿No sabes para qué sirve una pantalla? Toca «Guía».',
            marcas: [
                { n: 1, sel: 'details.eg-guia > summary', margen: 4, nota: 'El botón **«Guía»**, junto al título.' },
                { n: 2, sel: '.eg-guia__card section p', nota: '**Para qué sirve** la pantalla.' },
                { n: 3, sel: '.eg-guia__card section ol', nota: '**Cómo se usa**, paso a paso.' },
                { n: 4, sel: '.eg-guia__card footer', nota: '**Más manuales** o **pedir ayuda**.' },
            ],
        },
        {
            quien: 'Todos', titulo: 'Pide ayuda a Tecnología', corto: 'Ayuda', icono: 'fas fa-headset',
            // es la pantalla que abre el botón de auriculares estando en Compras > Mis solicitudes
            url: '/tic/pti/casos/nuevo?desde=%2Fcompras%2Fmis-solicitudes', ruta: 'Barra superior > auriculares',
            texto: '¿Algo no funciona? Toca los auriculares desde la pantalla donde estás.',
            marcas: [
                { n: 1, sel: 'a.px-top__btn i.fa-headset', margen: 10, nota: 'El botón de **auriculares**: pedir ayuda a TI.' },
                { n: 2, sel: '.pti-auto', lado: 'derecha', nota: 'OpForce anota **quién eres y desde qué pantalla** pides.' },
                { n: 3, sel: 'input[name="asunto"]', nota: 'Cuenta **qué pasa** y envía.' },
            ],
            tip: 'Lo sigues en **Tecnología › Mesa de servicios › Mis solicitudes**.',
        },
        {
            quien: 'Todos', titulo: 'Modo oscuro', corto: 'Oscuro', icono: 'fas fa-moon',
            url: '/', ruta: 'Barra superior > luna / sol',
            acciones: [{ eval: "document.getElementById('darkColor') && (document.getElementById('darkColor').disabled = false)", esperar: 1200 }],
            texto: 'Cambia entre modo claro y oscuro con un toque.',
            marcas: [
                { n: 1, sel: 'button[data-sui-theme]', margen: 6, nota: 'Toca la **luna** (o el **sol**) para cambiar.' },
            ],
            tip: 'OpForce recuerda tu elección en este equipo.',
        },
        {
            quien: 'Todos', titulo: 'Tu perfil', corto: 'Perfil', icono: 'fas fa-circle-user',
            url: '/', ruta: 'Barra superior > tus iniciales',
            acciones: [{ click: 'button.px-avatar' }],
            texto: 'Tus datos, tu contraseña y la salida.',
            recorte: 'marcas', relleno: 50,
            marcas: [
                { n: 1, sel: 'button.px-avatar', margen: 4, nota: 'Toca **tus iniciales**.' },
                { n: 2, sel: '.dropdown-user a[href*="password"]', nota: '**Cambiar contraseña**.' },
                { n: 3, sel: '.dropdown-user .sui-logout', nota: '**Cerrar sesión** al terminar, sobre todo en equipos compartidos.' },
            ],
        },
        {
            quien: 'Todos', titulo: 'OpForce en el celular', corto: 'Celular', icono: 'fas fa-mobile-screen', movil: true,
            url: '/', ruta: 'Desde el navegador del celular',
            texto: 'Entra con la misma dirección: las pantallas se acomodan.',
            marcas: [
                { n: 1, sel: 'button.px-top__menu', margen: 4, nota: 'El **menú** (tres rayas): categorías y áreas.' },
                { n: 2, sel: '.px-saludo button.px-buscador', nota: 'El **buscador** también está aquí.' },
                { n: 3, sel: '#eco-avisos > button', margen: 4, nota: 'Tus **avisos**.' },
            ],
        },
    ],
    recuerda: [
        { icono: 'fas fa-house', texto: 'El logo de **OpForce** siempre te devuelve a **Tu día**.' },
        { icono: 'fas fa-keyboard', texto: '**Ctrl + K** abre el buscador desde cualquier pantalla.' },
        { icono: 'fas fa-circle-question', texto: 'Toca **«Guía»** junto al título si no sabes para qué sirve una pantalla.' },
        { icono: 'fas fa-headset', texto: '¿Algo falla? Los **auriculares** le piden ayuda a Tecnología.' },
        { icono: 'fas fa-right-from-bracket', texto: '**Cierra sesión** en equipos compartidos.' },
    ],
};
