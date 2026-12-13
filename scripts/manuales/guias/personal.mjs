// Manual de Personal y solicitudes a TI. Formato de guía: ver guias/_formato.md
// Datos de ejemplo (personas ficticias, cédulas 1000000101…) en semillas/personal.php.
const buscar = (t) => [{ escribir: ['.dataTables_filter input, input[type="search"]', t], pausa: 2500 }];

export default {
    slug: 'personal',
    titulo: 'Personal y solicitudes a TI',
    proceso: 'humana',
    color: '#B0687E',
    icono: 'fas fa-users',
    subtitulo: 'Lleva al día los datos de tu personal y pídele a TI el usuario de quien entra o sale.',
    sirve: [
        { icono: 'fas fa-id-card', titulo: 'Personas', texto: 'Empleados y terceros con **cargo, jefe y unidad**.' },
        { icono: 'fas fa-sliders', titulo: 'Tablas base', texto: 'Cargos, turnos, periodos de nómina y documentos.' },
        { icono: 'fas fa-user-gear', titulo: 'Usuarios TI', texto: 'Pide **crear o inactivar** usuarios sin correos.' },
    ],
    roles: [
        { icono: 'fas fa-people-group', quien: 'Gestión Humana', hace: 'Registra al personal y pide usuarios a TI.' },
        { icono: 'fas fa-calculator', quien: 'Nómina', hace: 'Abre y cierra los **periodos de nómina**.' },
        { icono: 'fas fa-laptop-code', quien: 'TI', hace: 'Atiende la solicitud en la **mesa de ayuda**.' },
    ],
    donde: 'Menú superior › **Gestión Humana** › Personal / Solicitudes a TI.',
    pasos: [
        {
            quien: 'Gestión Humana', titulo: 'Busca a una persona', corto: 'Buscar', icono: 'fas fa-magnifying-glass',
            url: '/cnfg-organizacionales/terceros', ruta: 'Gestión Humana > Empleados y terceros',
            texto: 'Todos los empleados y terceros, con su cargo y su jefe.',
            acciones: buscar('1000000'),
            marcas: [
                { n: 1, sel: '.dataTables_filter input, input[type="search"]', nota: 'Escribe el **nombre o la cédula**.' },
                { n: 2, sel: '#tabla tbody tr', nota: 'Cargo, **jefe** y unidad de negocio de cada persona.' },
                { n: 3, sel: '#tabla tbody tr td:last-child a, #tabla tbody tr td:last-child button', nota: 'El **lápiz** abre sus datos para corregirlos.' },
                { n: 4, sel: 'a[name="create"]', nota: 'El **+** agrega una persona nueva.' },
            ],
            tip: 'Con el botón de **Excel** cargas muchas personas de una vez.',
        },
        {
            quien: 'Gestión Humana', titulo: 'Agrega una persona', corto: 'Agregar', icono: 'fas fa-user-plus',
            url: '/cnfg-organizacionales/terceros/create', ruta: 'Empleados y terceros > Crear nuevo',
            texto: 'Los campos con * son obligatorios.',
            marcas: [
                { n: 1, sel: '[name="TERC_IDENTIFICACION"]', nota: 'La **cédula** (sin puntos).' },
                { n: 2, sel: '[name="TERC_NOMBRE"]', nota: 'El **nombre completo** y su **correo**.' },
                { n: 3, sel: '.select2-container', nota: 'Su **cargo**, su **jefe** y su unidad de negocio.' },
                { n: 4, sel: 'button', texto: 'Guardar', lado: 'derecha', nota: 'Toca **«Guardar»** (o Ctrl + S).' },
            ],
        },
        {
            quien: 'Gestión Humana', titulo: 'Cargos', corto: 'Cargos', icono: 'fas fa-briefcase',
            url: '/cnfg-organizacionales/cargos', ruta: 'Gestión Humana > Cargos',
            texto: 'La lista de cargos que se eligen al registrar a una persona.',
            acciones: [{ esperar: 2000 }],
            marcas: [
                { n: 1, sel: '#tabla tbody tr:first-child', nota: 'Cada cargo dice si **maneja personal**.' },
                { n: 2, sel: 'a[name="create"]', lado: 'derecha', nota: 'El **+** crea un cargo nuevo.' },
                { n: 3, sel: 'a[name="trash"]', nota: 'La **papelera**: los cargos borrados se pueden recuperar.' },
            ],
        },
        {
            quien: 'Gestión Humana', titulo: 'Turnos de trabajo', corto: 'Turnos', icono: 'fas fa-clock',
            url: '/cnfg-organizacionales/turnos', ruta: 'Gestión Humana > Turnos',
            texto: 'Cada turno con sus horas de inicio y fin.',
            acciones: [{ esperar: 2000 }],
            marcas: [
                { n: 1, sel: '#tabla tbody', nota: 'Código, tipo y **horario** de cada turno.' },
                { n: 2, sel: 'a[name="create"]', nota: 'El **+** crea un turno.' },
            ],
        },
        {
            quien: 'Nómina', titulo: 'Periodos de nómina', corto: 'Nómina', icono: 'fas fa-calendar-days',
            url: '/cnfg-organizacionales/periodosnominas', ruta: 'Gestión Humana > Periodos de nómina',
            texto: 'Las quincenas o meses en los que se reporta la nómina.',
            acciones: [{ esperar: 2000 }],
            marcas: [
                { n: 1, sel: '#tabla tbody', nota: 'Fechas **desde / hasta** y el **límite** para reportar.' },
                { n: 2, sel: '#tabla tbody tr:first-child td', texto: 'INACTIVO', nota: '**Estado**: inactivo, activo o liquidado.' },
                { n: 3, sel: 'a[name="create"]', nota: 'El **+** abre un periodo nuevo.' },
            ],
            ojo: 'Solo el periodo **ACTIVO** recibe reportes; ciérralo al liquidar.',
            tip: 'Los meses del año se mantienen en **Configuración › Meses**.',
        },
        {
            quien: 'Gestión Humana', titulo: 'Documentos del personal', corto: 'Documentos', icono: 'fas fa-folder-open',
            url: '/cnfg-organizacionales/documentos', ruta: 'Gestión Humana > Documentos',
            texto: 'Los tipos de documento que se piden y se guardan de cada persona.',
            acciones: [{ esperar: 2000 }],
            marcas: [
                { n: 1, sel: '#tabla tbody', nota: 'Cada **tipo de documento** y a qué se aplica.' },
                { n: 2, sel: 'a[name="create"]', nota: 'El **+** agrega un tipo nuevo.' },
            ],
        },
        {
            quien: 'Gestión Humana', titulo: 'Tarifas de empleados', corto: 'Tarifas', icono: 'fas fa-money-bill-wave',
            url: '/cnfg-organizacionales/tarifasterceros', ruta: 'Gestión Humana > Tarifas de empleados',
            texto: 'Lo que se le paga a cada grupo de terceros por labor.',
            acciones: [{ esperar: 2000 }],
            marcas: [
                { n: 1, sel: '#tabla tbody', nota: 'Los **grupos de tarifas**.' },
                { n: 2, sel: '#tabla tbody tr td:last-child', nota: 'Ábrelo para ver o cambiar **sus tarifas**.' },
                { n: 3, sel: 'a[name="create"]', nota: 'El **+** crea un grupo.' },
            ],
        },
        {
            quien: 'Gestión Humana', titulo: 'Pide el usuario de quien ingresa', corto: 'Ingreso', icono: 'fas fa-user-plus', alto: 1000,
            url: '/gestion-humana/solicitudes-ti/ingreso', ruta: 'Solicitudes a TI > Solicitar usuario',
            texto: 'TI recibe un caso con todo lo que necesita.',
            marcas: [
                { n: 1, sel: '.ghs-tabs', nota: '¿**Reemplaza** a alguien o es un **cargo nuevo**?' },
                { n: 2, sel: '#ghs-cedula', nota: 'Cédula, nombre, empresa, ciudad y **fecha de ingreso**.' },
                { n: 3, sel: '#ghs-rem-q', nota: 'Busca a quien **reemplaza**: TI le pasa sus permisos.' },
                { n: 4, sel: '.ghs-panel button.eg-btn--area', lado: 'derecha', nota: 'Toca **«Enviar solicitud»**.' },
            ],
        },
        {
            quien: 'Gestión Humana', titulo: 'Inactiva a quien se retira', corto: 'Retiro', icono: 'fas fa-user-slash',
            url: '/gestion-humana/solicitudes-ti/retiro', ruta: 'Solicitudes a TI > Inactivar usuario',
            texto: 'TI cierra sus accesos el día del retiro.',
            acciones: [{ escribir: ['#ghs-ret-q', '10000001'], pausa: 1500 },
                { eval: "new Promise((r) => { const t = Date.now(); (function f() { const e = document.querySelector('#ghs-ret-res'); if ((e && e.innerText.trim() && !/Buscando/.test(e.innerText)) || Date.now() - t > 40000) setTimeout(r, 500); else setTimeout(f, 300); })(); })" }], // cédulas de las personas de ejemplo: así no salen personas reales
            marcas: [
                { n: 1, sel: '#ghs-ret-q', nota: 'Busca a la persona por **nombre o cédula**.' },
                { n: 2, sel: '#ghs-ret-res', nota: 'Elígela de la lista: su cargo y correo **se llenan solos**.' },
                { n: 3, sel: '#ghs-retiro input[name="fecha"]', nota: 'La **fecha de retiro**.' },
                { n: 4, sel: '.ghs-panel button.eg-btn--area', lado: 'derecha', nota: 'Toca **«Enviar solicitud»**.' },
            ],
        },
        {
            quien: 'Gestión Humana', titulo: 'Sigue tus solicitudes', corto: 'Seguir', icono: 'fas fa-list-check',
            url: '/gestion-humana/solicitudes-ti?estado=todos&q=1000000', ruta: 'Gestión Humana > Solicitudes a TI',
            texto: 'Cada solicitud es un caso de la mesa de ayuda de TI.',
            marcas: [
                { n: 1, sel: '.ghs-estados', nota: '**Abiertas, resueltas** o cerradas.' },
                { n: 2, sel: '.ghs-filtros', nota: 'Filtra por tipo o busca por **cédula o nombre**.' },
                { n: 3, sel: '.ghs-tabla tbody tr', nota: 'El **estado** del caso; ábrelo para comentar.' },
                { n: 4, sel: '#btns-top a.btn-primary', nota: '«Solicitar usuario» o «Inactivar usuario».' },
            ],
        },
    ],
    recuerda: [
        { icono: 'fas fa-id-card', texto: 'Registra a la persona con su **cédula sin puntos** y su cargo.' },
        { icono: 'fas fa-calendar-check', texto: 'Pide el usuario **antes** de la fecha de ingreso.' },
        { icono: 'fas fa-user-slash', texto: 'Avisa cada **retiro** para cerrar sus accesos a tiempo.' },
        { icono: 'fas fa-calculator', texto: 'Deja **un solo periodo de nómina activo** a la vez.' },
    ],
};
