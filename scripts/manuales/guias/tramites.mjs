// Manual de Trámites. Formato de guía: ver guias/_formato.md
// Ejemplo en semillas/tramites.php: «PERMISO DE TRABAJO EN ALTURAS» (fase 1 la diligencia el trabajador, fase 2 la
// autoriza SST), radicados de Ana María Torres (manual.empleado) y el autorizador Jorge Eliécer Murillo (manual.sst).
const ana = 'manual.empleado';
const sst = 'manual.sst';
const tramite = `{{sql: select "TRAM_ID" from "TRAMITES" where "TRAM_NOMBRE" = 'PERMISO DE TRABAJO EN ALTURAS'}}`;
const radicado = (cond) => `{{sql: select r."TRRA_ID" from "TRAMITESRADICADOS" r join "TRAMITES" t using ("TRAM_ID") where t."TRAM_NOMBRE" = 'PERMISO DE TRABAJO EN ALTURAS' and r."TRRA_FECHAELIMINADO" is null and ${cond} order by 1 desc limit 1}}`;
const nuevo = radicado(`not exists (select 1 from "TRAMITESDATOS" d where d."TRRA_ID" = r."TRRA_ID")`);
const enAutorizacion = radicado(`not r."TRRA_FINALIZADO" and exists (select 1 from "TRAMITESDATOS" d where d."TRRA_ID" = r."TRRA_ID")`);
const finalizado = radicado(`r."TRRA_FINALIZADO"`);

// Espera a que la tabla (datatable por ajax) tenga filas y desaparezca «Procesando…» (la copia puede ir lenta)
const esperarTabla = { eval: `new Promise((r) => { const t = Date.now(); const f = () => ((document.querySelector('#tabla tbody td:not(.dataTables_empty)') && !document.body.innerText.includes('Procesando')) || Date.now() - t > 85000 ? r() : setTimeout(f, 500)); f(); })`, pausa: 800 };
const esperarListo = { eval: `new Promise((r) => { const t = Date.now(); const f = () => (!document.body.innerText.includes('Procesando') || Date.now() - t > 60000 ? r() : setTimeout(f, 500)); f(); })`, pausa: 500 };

const guia = {
    slug: 'tramites',
    titulo: 'Trámites',
    proceso: 'humana',
    color: '#B0687E',
    icono: 'fas fa-diagram-project',
    subtitulo: 'Radica solicitudes internas (permisos, inspecciones, anticipos…) y síguelas fase por fase hasta su aprobación.',
    sirve: [
        { icono: 'fas fa-file-pen', titulo: 'Radicar', texto: 'Llenas el formulario del trámite **una sola vez**.' },
        { icono: 'fas fa-bars-progress', titulo: 'Seguir', texto: 'Ves en qué **fase** va y su fecha límite.' },
        { icono: 'fas fa-stamp', titulo: 'Autorizar', texto: 'Solo el **autorizador** definido aprueba o rechaza.' },
    ],
    roles: [
        { icono: 'fas fa-user', quien: 'Solicitante', hace: 'Radica el trámite y diligencia su fase.' },
        { icono: 'fas fa-user-shield', quien: 'Autorizador', hace: 'Revisa y **aprueba o rechaza** la fase que le toca.' },
        { icono: 'fas fa-user-gear', quien: 'Administrador', hace: 'Crea los trámites, sus **fases, campos y autorizadores**.' },
    ],
    donde: 'Menú superior › **Gestión humana** › Trámites › Radicados (y Configuración para el administrador).',
    pasos: [
        {
            quien: 'Solicitante', titulo: 'Tus trámites', corto: 'Radicados', icono: 'fas fa-list-check', usuario: ana,
            url: '/workflows/tramitesradicados', ruta: 'Trámites > Radicados',
            texto: 'Todos los trámites que has radicado y cómo van.',
            marcas: [
                { n: 1, sel: '#tabla tbody .progress', cual: 0, nota: 'La barra dice el **avance**: en proceso, finalizado o no aprobado.' },
                { n: 2, sel: '#tabla tbody a[name="show"]', nota: 'El ojo abre el **detalle** del trámite.' },
                { n: 3, sel: 'a[name="create"]', lado: 'derecha', nota: '**«Crear Nuevo»** para radicar otro.' },
            ],
        },
        {
            quien: 'Solicitante', titulo: 'Radica un trámite', corto: 'Radicar', icono: 'fas fa-file-circle-plus', usuario: ana,
            url: '/workflows/tramitesradicados/create', ruta: 'Radicados > Crear Nuevo',
            texto: 'Elige qué trámite necesitas; tu nombre ya viene puesto.',
            marcas: [
                { n: 1, sel: '.form-group', texto: 'Trámite', nota: 'Elige el **trámite** (solo ves los de tu rol).' },
                { n: 2, sel: '.form-group', texto: 'Tercero', nota: 'Tu nombre: el trámite queda **a tu nombre**.' },
                { n: 3, sel: 'button[type="submit"]', lado: 'derecha', nota: 'Toca **«Iniciar Registro»**.' },
            ],
        },
        {
            quien: 'Solicitante', titulo: 'Llena tu fase', corto: 'Llenar', icono: 'fas fa-pen-to-square', usuario: ana, alto: 960,
            url: '/workflows/tramitesradicados/' + nuevo + '/edit', ruta: 'Radicados > Trámite > Fase 1',
            texto: 'Arriba ves todas las fases; abajo los datos de la fase que te toca.',
            marcas: [
                { n: 1, sel: '.bs-wizard', nota: 'Las **fases** del trámite; la tuya está resaltada con su **fecha límite**.' },
                { n: 2, sel: '.input-date .form-group', nota: 'Llena los datos: los marcados con * son obligatorios.' },
                { n: 3, sel: '.input-textarea .form-group', nota: 'Describe tu solicitud con detalle.' },
                { n: 4, sel: 'button[type="submit"]', lado: 'derecha', nota: 'Toca **«Guardar»**: pasa a la siguiente fase.' },
            ],
        },
        {
            quien: 'Solicitante', titulo: 'Espera la autorización', corto: 'Esperar', icono: 'fas fa-hourglass-half', usuario: ana,
            url: '/workflows/tramitesradicados/' + enAutorizacion + '/edit', ruta: 'Radicados > Trámite',
            texto: 'Tu parte ya quedó; ahora le toca al autorizador.',
            marcas: [
                { n: 1, sel: '.bs-wizard-step.complete', nota: 'Tu fase quedó **completa**.' },
                { n: 2, sel: '.bs-wizard-step.active', nota: 'La fase actual y su **fecha límite** (verde: a tiempo; rojo: vencida).' },
                { n: 3, sel: '.alert', nota: 'Solo el **autorizador** definido puede aprobar esta fase.' },
            ],
        },
        {
            quien: 'Autorizador', titulo: 'Aprueba o rechaza', corto: 'Autorizar', icono: 'fas fa-stamp', usuario: sst, alto: 900,
            url: '/workflows/tramitesradicados/' + enAutorizacion + '/edit', ruta: 'Radicados > Trámite > Autorización',
            acciones: [{ eval: `(() => { const s = [...document.querySelectorAll('select')].find((x) => [...x.options].some((o) => o.value === 'APROBADO')); if (s) { s.value = 'APROBADO'; s.dispatchEvent(new Event('change', { bubbles: true })); } })()` }],
            texto: 'Abre el trámite y toma la decisión.',
            marcas: [
                { n: 1, sel: '.bs-wizard-step.active', nota: 'La fase que te toca **autorizar**.' },
                { n: 2, sel: '.input-select .form-group', nota: 'Elige **APROBADO** o **RECHAZADO**.' },
                { n: 3, sel: '.input-textarea .form-group', nota: 'Escribe tus **observaciones**.' },
                { n: 4, sel: 'button[type="submit"]', lado: 'derecha', nota: 'Toca **«Guardar»**.' },
            ],
            ojo: 'Si rechazas, el trámite **regresa a la fase anterior** para que el solicitante lo corrija.',
        },
        {
            quien: 'Todos', titulo: 'Consulta el trámite finalizado', corto: 'Consultar', icono: 'fas fa-circle-check', usuario: ana, alto: 1000,
            url: '/workflows/tramitesradicados/' + finalizado, ruta: 'Radicados > Ver detalle',
            texto: 'Queda todo lo que se diligenció en cada fase, con fechas.',
            marcas: [
                { n: 1, sel: '.bs-wizard', nota: 'Todas las fases **completas**.' },
                { n: 2, sel: '.panel', cual: 0, nota: 'Cada fase: quién la llenó, **inicio, cierre y ANS**.' },
                { n: 3, sel: '.panel', texto: 'Decisión', nota: 'La **decisión** y las observaciones del autorizador.' },
            ],
        },
        {
            quien: 'Administrador', titulo: 'Arma las fases del trámite', corto: 'Fases', icono: 'fas fa-diagram-project',
            url: '/workflows/tramites/' + tramite, ruta: 'Trámites > Configuración > Ver trámite',
            texto: 'Un trámite es una cadena de fases en orden.',
            marcas: [
                { n: 1, sel: 'button[name="newFase"]', lado: 'derecha', nota: '**«Nueva Fase»**: nombre, orden y días de **ANS**.' },
                { n: 2, sel: '#tbFases thead', nota: '**¿Autorización?**: solo los autorizadores la diligencian. **Rol**: solo ese rol.' },
                { n: 3, sel: '#tbFases button[name="tramitescampos"]', nota: 'Los **campos** del formulario de cada fase.' },
            ],
            tip: 'Un campo **decisivo** (p. ej. Decisión = APROBADO) define si la fase se aprueba o se devuelve.',
        },
        {
            quien: 'Administrador', titulo: 'Define quién autoriza', corto: 'Autorizadores', icono: 'fas fa-user-shield',
            url: '/workflows/tramitesautorizadores', ruta: 'Trámites > Configuración > Autorizadores',
            texto: 'Para cada fase con autorización, las personas que pueden aprobarla.',
            acciones: [{ esperar: 2500 }, // hay un solo autorizador: sin buscar (la búsqueda quedaba vacía)
                // espera a que se quite el aviso «Procesando…» de la tabla (el servidor puede tardar)
                { eval: "new Promise((r) => { const t = Date.now(); (function f() { const e = document.querySelector('.dataTables_processing'); if (!e || getComputedStyle(e).display === 'none' || Date.now() - t > 30000) setTimeout(r, 500); else setTimeout(f, 300); })(); })" }],
            marcas: [
                { n: 1, sel: '#tabla tbody tr', nota: '**Trámite, fase** y el **aprobador** asignado.' },
                { n: 2, sel: 'a[name="create"]', lado: 'derecha', nota: '**«Crear Nuevo»** autorizador.' },
            ],
            ojo: 'El autorizador debe tener usuario en OpForce con la **misma cédula** del tercero.',
        },
    ],
    recuerda: [
        { icono: 'fas fa-id-card', texto: 'El trámite queda a nombre del tercero con **tu cédula**.' },
        { icono: 'fas fa-clock', texto: 'Cada fase tiene una **fecha límite (ANS)**: verde a tiempo, rojo vencida.' },
        { icono: 'fas fa-stamp', texto: 'Las fases con autorización solo las aprueba la **persona definida**.' },
        { icono: 'fas fa-rotate-left', texto: 'Un **rechazo** devuelve el trámite a la fase anterior.' },
    ],
};

// Antes de cada captura: esperar a que carguen las tablas (o al menos a que se quite «Procesando…»)
for (const p of guia.pasos) p.acciones = [(p.marcas || []).some((m) => m.sel.includes('#tabla')) ? esperarTabla : esperarListo, ...(p.acciones || [])];

export default guia;
