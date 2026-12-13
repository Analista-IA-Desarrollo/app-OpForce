// Manual de Administración del sistema (para administradores). Formato de guía: ver guias/_formato.md
const usuario = `{{sql: select id from users where username = 'manual.mantenimiento'}}`;
const rol = `{{sql: select id from roles where name = 'mantenimiento'}}`;

// Espera a que la tabla (datatable por ajax) tenga filas y desaparezca «Procesando…» (la copia puede ir lenta)
const esperarTabla = { eval: `new Promise((r) => { const t = Date.now(); const f = () => ((document.querySelector('table.dataTable tbody td:not(.dataTables_empty)') && !document.body.innerText.includes('Procesando')) || Date.now() - t > 85000 ? r() : setTimeout(f, 500)); f(); })`, pausa: 800 };

const guia = {
    slug: 'administracion',
    titulo: 'Administración del sistema',
    proceso: 'sistema',
    color: '#4F5E64',
    icono: 'fas fa-user-shield',
    subtitulo: 'Usuarios, roles y permisos, menú, parámetros y datos maestros de OpForce.',
    sirve: [
        { icono: 'fas fa-users-gear', titulo: 'Accesos', texto: 'Quién entra y **qué puede ver y hacer**.' },
        { icono: 'fas fa-sitemap', titulo: 'Menú', texto: 'Ordena el **menú** por procesos y áreas.' },
        { icono: 'fas fa-sliders', titulo: 'Configurar', texto: 'Parámetros, listas, logos y **datos maestros**.' },
    ],
    roles: [
        { icono: 'fas fa-user-shield', quien: 'Administrador', hace: 'Crea usuarios, asigna **roles** y ajusta la configuración.' },
        { icono: 'fas fa-user-gear', quien: 'Líder de área', hace: 'Pide al administrador los accesos de su equipo.' },
    ],
    donde: 'Menú lateral › **Sistema** › Seguridad (Usuarios, Roles, Permisos) y Configuración (Menú, Parámetros, Carga masiva, Datos maestros).',
    pasos: [
        {
            quien: 'Administrador', titulo: 'Busca un usuario', corto: 'Usuarios', icono: 'fas fa-users',
            url: '/auth/usuarios', ruta: 'Sistema > Seguridad > Usuarios',
            // Filtra a los usuarios de ejemplo (manual.*) y espera a que la tabla muestre solo esos: nada de correos reales
            acciones: [{ escribir: ['.dataTables_filter input', 'manual.'], pausa: 1500 },
                { eval: `new Promise((r) => { const t = Date.now(); const f = () => { const filas = [...document.querySelectorAll('#tabla tbody tr')].filter((tr) => !tr.classList.contains('child')); const ok = !document.body.innerText.includes('Procesando') && filas.length && filas.every((tr) => tr.innerText.includes('manual.')); (ok || Date.now() - t > 90000) ? r() : setTimeout(f, 500); }; f(); })`, pausa: 600 }],
            texto: 'Todas las personas que entran a OpForce.',
            marcas: [
                { n: 1, sel: 'a[name="create"]', lado: 'derecha', nota: '**«Crear Nuevo»** crea un usuario nuevo.' },
                { n: 2, sel: '.dataTables_filter input', nota: '**Busca** por usuario, nombre o cédula.' },
                { n: 3, sel: '#tabla a[name="edit"]', nota: 'El lápiz **edita** sus datos y roles.' },
            ],
        },
        {
            quien: 'Administrador', titulo: 'Crea el usuario y asígnale roles', corto: 'Crear', icono: 'fas fa-user-plus',
            url: '/auth/usuarios/' + usuario + '/edit', ruta: 'Usuarios > Editar usuario',
            texto: 'Los roles deciden qué ve y qué puede hacer.',
            marcas: [
                { n: 1, sel: '[name="username"]', nota: '**Usuario**: con él inicia sesión.' },
                { n: 2, sel: '[name="email"]', nota: 'El **correo**: ahí recibe los avisos.' },
                { n: 3, sel: '.form-group', texto: 'Roles', nota: 'Elige uno o varios **roles**.' },
                { n: 4, sel: '.form-group', texto: 'Empleadores', nota: '**Empleadores** y gerencias a los que pertenece.' },
            ],
            tip: 'La contraseña no se escribe aquí: la persona la crea con **«¿Olvidaste tu contraseña?»**.',
        },
        {
            quien: 'Administrador', titulo: 'Ajusta los permisos del rol', corto: 'Roles', icono: 'fas fa-user-tag',
            url: '/auth/roles/' + rol + '/edit', ruta: 'Sistema > Seguridad > Roles > Editar',
            alto: 980,
            texto: 'Un rol agrupa permisos; todos los que lo tienen cambian a la vez.',
            marcas: [
                { n: 1, sel: '[data-pmx-q]', nota: '**Busca** el módulo o el permiso.' },
                { n: 2, sel: '.pmx__cont', nota: 'Cuántos permisos tiene **marcados**.' },
                { n: 3, sel: 'button[data-pmx="solo"]', nota: '**«Solo marcados»**: revisa lo que ya tiene.' },
                { n: 4, sel: '.pmx__area', nota: 'Marca el **área completa** o abre y elige permiso por permiso.' },
            ],
        },
        {
            quien: 'Administrador', titulo: 'Consulta los permisos', corto: 'Permisos', icono: 'fas fa-key',
            url: '/auth/permisos', ruta: 'Sistema > Seguridad > Permisos',
            texto: 'La lista de todo lo que se puede permitir en OpForce.',
            marcas: [
                { n: 1, sel: '.dataTables_filter input, input.form-control.input-sm', nota: '**Busca** un permiso por su nombre.' },
                { n: 2, sel: 'table.dataTable tbody tr', nota: 'Cada permiso abre una **pantalla o acción** y dice en qué **roles** está.' },
            ],
            ojo: 'Normalmente no se crean permisos a mano: se asignan a los **roles**.',
        },
        {
            quien: 'Administrador', titulo: 'Ordena el menú', corto: 'Menú', icono: 'fas fa-sitemap',
            url: '/app/navegacion', ruta: 'Sistema > Configuración > Menú',
            texto: 'Macroprocesos, procesos, áreas y opciones del menú.',
            marcas: [
                { n: 1, sel: '#nv-buscar', nota: '**Busca** una opción, área o dirección.' },
                { n: 2, sel: 'button[data-nuevo="macro"]', nota: 'Agrega un **macroproceso** o un área.' },
                { n: 3, sel: '#nv-arbol', nota: '**Arrastra** desde el asa para ordenar o mover.' },
                { n: 4, sel: '#nv-form', lado: 'derecha', nota: 'Toca un elemento y **edítalo** aquí: nombre, ícono, permiso.' },
            ],
            tip: 'Una opción sin permiso la ven **todos** los usuarios.',
        },
        {
            quien: 'Administrador', titulo: 'Carga masiva de datos', corto: 'Carga', icono: 'fas fa-file-arrow-up',
            url: '/app/upload', ruta: 'Sistema > Configuración > Carga masiva',
            texto: 'Sube muchos registros a la vez desde Excel.',
            marcas: [
                { n: 1, sel: '#btns-top a', texto: 'plantilla', lado: 'derecha', nota: '**«Descargar plantilla»** y llénala.' },
                { n: 2, sel: '[name="archivo"]', nota: 'Elige el **archivo** lleno.' },
                { n: 3, sel: 'form button', texto: 'Cargar', lado: 'derecha', nota: 'Toca **«Cargar»** y revisa el resultado.' },
            ],
            ojo: 'Si hay errores, OpForce dice la **fila** y el campo: corrige y vuelve a cargar.',
        },
        {
            quien: 'Administrador', titulo: 'Parámetros y listas', corto: 'Parámetros', icono: 'fas fa-sliders',
            url: '/app/parametrosgenerales', ruta: 'Sistema > Configuración > Parámetros generales',
            texto: 'Valores que usan los módulos: topes, listas de opciones, metas.',
            marcas: [
                { n: 1, sel: '.dataTables_filter input', nota: '**Busca** el parámetro.' },
                { n: 2, sel: '#tabla tbody tr', nota: 'Nombre y **valor** (las listas van separadas por coma).' },
                { n: 3, sel: '#tabla a[name="edit"]', nota: 'El lápiz **cambia** el valor.' },
            ],
            tip: 'Las listas desplegables de los formularios se editan en **Selectores**.',
        },
        {
            quien: 'Administrador', titulo: 'Logos y membretes', corto: 'Membretes', icono: 'fas fa-stamp',
            url: '/app/employers', ruta: 'Sistema > Configuración > Logos y membretes',
            texto: 'El logo y el membrete de cada empleador en los PDF.',
            marcas: [
                { n: 1, sel: 'div[class^="input-"]:has(select)', nota: 'Elige el **empleador**.' },
                { n: 2, sel: '#btn-preview', lado: 'derecha', nota: '**Vista previa** del PDF con el membrete.' },
            ],
        },
        {
            quien: 'Administrador', titulo: 'Datos maestros', corto: 'Maestros', icono: 'fas fa-database',
            url: '/cnfg-organizacionales/unidadesnegocios', ruta: 'Sistema > Datos maestros > Unidades de negocio',
            texto: 'Empleadores, gerencias, unidades de negocio, clientes y proveedores.',
            marcas: [
                { n: 1, sel: 'a[name="create"]', lado: 'derecha', nota: '**«Crear Nuevo»** agrega un registro.' },
                { n: 2, sel: '.dataTables_filter input', nota: '**Busca** en la lista.' },
                { n: 3, sel: '#tabla tbody tr', nota: 'Edita con el **lápiz**; la papelera lo envía a eliminados.' },
            ],
            tip: 'Todas las listas maestras funcionan igual: **buscar, crear, editar**.',
        },
    ],
    recuerda: [
        { icono: 'fas fa-user-tag', texto: 'Da accesos por **roles**, no permiso por permiso a cada persona.' },
        { icono: 'fas fa-user-lock', texto: 'Nunca compartas ni escribas **contraseñas**: cada quien crea la suya.' },
        { icono: 'fas fa-user-xmark', texto: 'Cuando alguien sale de la empresa, **desactiva** su usuario el mismo día.' },
        { icono: 'fas fa-file-excel', texto: 'Para cargas masivas usa siempre la **plantilla** más reciente.' },
    ],
};

for (const p of guia.pasos) if ((p.marcas || []).some((m) => /#tabla|dataTable/.test(m.sel))) p.acciones = [esperarTabla, ...(p.acciones || [])];

export default guia;
