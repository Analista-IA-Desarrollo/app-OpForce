// Manual de Transporte fluvial (Fluvial + Control Fluvial). Formato de guía: ver guias/_formato.md
// Datos de ejemplo de Control Fluvial: semillas/transporte-fluvial.php (zonas, rutas, jornadas, celulares).
const patron = 'manual.patron';
// Quita el aviso de «correo sin verificar» del usuario 304 (no es parte del módulo y muestra su correo)
const sinAviso = { eval: `document.querySelectorAll('.alert').forEach(function (a) { if (/correo no se encuentra verificado/i.test(a.textContent)) (a.closest('.col-xs-12') || a).remove(); })` };
// App de campo. En la copia /campo-fluvial/recurso/*.js|css responde 404 (CampoControlador::recurso busca con
// resource_path() archivos que ahora viven en app/Modulos/...): la guía inyecta los scripts y el CSS leídos del código.
// Orden: almacen.js → sesión del celular de ejemplo (token de la semilla) → resto de scripts (app.js arranca ya con sesión).
import { readFileSync } from 'node:fs';
const CAMPO = new URL('../../../app/Modulos/ControlFluvial/', import.meta.url);
const leer = (r) => readFileSync(new URL(r, CAMPO), 'utf8');
const js = (a) => leer('Frontend/Scripts/campo/' + a);
const cssCampo = leer('Frontend/Estilos/campo/app.css');
const correr = (src) => `(0, eval)(${JSON.stringify(src)})`;
const sesionCampo = `(async function () {
    ${correr(js('almacen.js'))};
    var A = window.CFAlmacen, t = new URLSearchParams(location.search).get('t');
    await A.guardar('token', t); await A.guardar('dispositivo', t.split('.')[0]);
    await A.guardar('expira', new Date(Date.now() + 40 * 36e5).toISOString());
    await A.guardar('usuario', { nombre: 'JHON JAIRO MINA CARABALÍ', usuario: 'manual.patron' });
    await A.guardar('consentimiento', new Date().toISOString()); await A.guardar('consent_jornada', new Date().toISOString());
    history.replaceState(null, '', '/campo-fluvial/inicio');
    ${['cola.js', 'captura.js', 'teselas.js', 'geocerca.js', 'jornada.js', 'app.js'].map((a) => correr(js(a))).join(';')};
    return 1;
})()`;
// Espera (hasta ~2,5 min: la copia es lenta) a que la app baje el paquete con lanchas, rutas y tripulación
const esperarPaquete = `(async function () {
    for (var i = 0; i < 75; i++) { var p = await window.CFAlmacen.leer('paquete', null); if (p && p.campo) return 1; await new Promise(function (r) { setTimeout(r, 2000); }); }
    return 0;
})()`;
const tokenCampo = `{{sql: select "SYNC_PAYLOAD"->>'token' from "FLU_SINCRONIZACION" where "SYNC_ENTIDAD" = 'manual' order by "SYNC_ID" desc limit 1}}`;

export default {
    slug: 'transporte-fluvial',
    titulo: 'Transporte fluvial',
    proceso: 'operaciones',
    color: '#B8964A',
    icono: 'fas fa-ship',
    subtitulo: 'Registra los viajes de las lanchas en el embalse, del celular del patrón a los indicadores de la oficina.',
    sirve: [
        { icono: 'fas fa-mobile-screen', titulo: 'En el agua', texto: 'El patrón cuenta **quién sube y baja**, aun sin señal.' },
        { icono: 'fas fa-map-location-dot', titulo: 'En el mapa', texto: 'Zonas de embarque, **rutas** y recorrido de cada lancha.' },
        { icono: 'fas fa-chart-column', titulo: 'En cifras', texto: 'Personas, carga y **horas de motor** por embarcación.' },
    ],
    roles: [
        { icono: 'fas fa-person-swimming', quien: 'Patrón / auxiliar', hace: 'Abre la jornada en el celular, cuenta en cada parada y registra **novedades**.' },
        { icono: 'fas fa-user-check', quien: 'Supervisor fluvial', hace: 'Confirma paradas, aprueba zonas nuevas y **pasa las jornadas** a Viajes registrados.' },
        { icono: 'fas fa-user-gear', quien: 'Administrador', hace: 'Mantiene **zonas, rutas** y los celulares autorizados.' },
        { icono: 'fas fa-chart-line', quien: 'Coordinación', hace: 'Consulta el **Panel fluvial** y los viajes registrados.' },
    ],
    donde: 'Menú **Operaciones** › **Transporte Fluvial** (la app de campo se abre en el celular: Operaciones › Transporte Fluvial › App de campo).',
    pasos: [
        {
            quien: 'Coordinación', titulo: 'Mira el panel fluvial', corto: 'Panel', icono: 'fas fa-chart-column',
            url: '/dashboard/fluvial', ruta: 'Transporte Fluvial > Panel fluvial',
            acciones: [sinAviso, { esperar: 2500 }],
            texto: 'Lo movilizado en el período, horas de motor y viajes por lancha.',
            marcas: [
                { n: 1, sel: '.dm-presets', nota: 'Elige el **período** (este mes, 3 meses, el año…).' },
                { n: 2, sel: '#panel_18', nota: '**Personas**, animales, motos y carga movilizada.' },
                { n: 3, sel: '#panel_17', nota: '**Horas operativas** de motor e **indisponibilidad**.' },
                { n: 4, sel: '#panel_26', nota: 'Horas y viajes **por embarcación**.' },
            ],
        },
        {
            quien: 'Patrón / oficina', titulo: 'Registra un viaje a mano', corto: 'Registrar', icono: 'fas fa-pen-to-square', alto: 980,
            url: '/gestion-operativa/tiemposfluviales/create', ruta: 'Transporte Fluvial > Registrar viaje',
            css: 'input[data-eg-de]{min-width:70px!important;padding-left:8px!important;padding-right:8px!important;text-align:center}',
            acciones: [sinAviso, { elegir: ['#TIFL_EMBARCACION', 'E002'] }, { elegir: ['#TIFL_RUTA', 'R004'] },
                { eval: `[['TIFL_PERSONAS', 9], ['TIFL_SEMOVIENTES', 0], ['TIFL_MOTOS', 2], ['TIFL_REMESAS', 6]].forEach(function (c) {
                    var i = document.querySelector('input[data-eg-de="' + c[0] + '"]'); if (i) { i.value = c[1]; i.dispatchEvent(new Event('input', { bubbles: true })); i.dispatchEvent(new Event('change', { bubbles: true })); } })` },
                { eval: `window.scrollTo(0, 0)` }],
            texto: 'Para los viajes que no se registraron con la app de campo.',
            marcas: [
                { n: 1, sel: '#TIFL_EMBARCACION + .select2-container', nota: 'La **lancha** y la fecha y hora de salida.' },
                { n: 2, sel: '#TIFL_RUTA + .select2-container', nota: 'La **ruta** que hizo.' },
                { n: 3, sel: '#formTiempo .input-number', cual: 0, nota: 'Cuántas **personas**, animales, motos y bultos subieron.' },
                { n: 4, sel: 'input[data-eg-de="TIFL_METRICA_ACTUAL"]', nota: 'El **horómetro** al llegar.' },
                { n: 5, sel: '#saveTiempo', lado: 'derecha', nota: 'Toca **«Agregar»**: queda en la tabla de abajo.' },
            ],
            tip: '¿La lancha estuvo varada? Activa **Indisponibilidad** y escribe la causa y las horas.',
        },
        {
            quien: 'Coordinación', titulo: 'Consulta los viajes registrados', corto: 'Viajes', icono: 'fas fa-table-list',
            url: '/gestion-operativa/tiemposfluviales', ruta: 'Transporte Fluvial > Viajes registrados',
            acciones: [sinAviso, { esperar: 3000 }],
            texto: 'Todos los viajes, a mano o pasados desde la app de campo.',
            marcas: [
                { n: 1, sel: '.dataTables_filter input', nota: 'Busca por lancha, ruta o fecha.' },
                { n: 2, sel: 'table.dataTable tbody tr', nota: 'Cada fila es un viaje con su **carga** y horómetro.' },
                { n: 3, sel: '.dt-buttons', nota: 'Descárgalos a **Excel**.' },
            ],
        },
        {
            quien: 'Administrador', titulo: 'Conoce el mapa del embalse', corto: 'Mapa', icono: 'fas fa-map-location-dot',
            url: '/control-fluvial/zonas', ruta: 'Transporte Fluvial > Mapa del embalse',
            acciones: [sinAviso, { esperar: 3000 }, { click: '.cfo-item', texto: 'Santa Barbara', pausa: 1500 }, { eval: 'window.scrollTo(0, 0)' }],
            texto: 'Cada zona de embarque tiene un círculo (geocerca): al entrar la lancha, la app propone la parada.',
            marcas: [
                { n: 1, sel: '.cfo__mapa', nota: 'Las **zonas** del embalse y su geocerca (círculo).' },
                { n: 2, sel: '.cfo-tabs [data-tab="lista"]', nota: 'La **lista** de zonas por margen.' },
                { n: 3, sel: '[data-cfo-ficha]', lado: 'izquierda', nota: 'La **ficha**: nombre, vereda, margen y **radio** de la geocerca.' },
            ],
            tip: 'Para crear una zona toca el mapa donde está la cabecera del camino; también puedes **importarlas desde Excel**.',
        },
        {
            quien: 'Administrador', titulo: 'Arma las rutas', corto: 'Rutas', icono: 'fas fa-route',
            url: '/control-fluvial/rutas', ruta: 'Transporte Fluvial > Rutas y servicios',
            acciones: [sinAviso, { esperar: 3000 }, { click: '.cfo-item', texto: 'Casa de Teja · Santa', pausa: 1500 }, { scroll: '[data-cfo-seq]' }, { eval: 'window.scrollTo(0, 0)' }],
            texto: 'Una ruta es el orden de zonas que recorre la lancha, con su hora objetivo.',
            marcas: [
                { n: 1, sel: '[data-cfo-nueva-ruta]', nota: '**«Nueva ruta»**.' },
                { n: 2, sel: '[data-cfo-seq]', lado: 'izquierda', nota: 'Las **zonas en orden**; arrástralas para cambiarlo.' },
                { n: 3, sel: '.cfo__mapa', nota: 'La **línea guía** sobre el agua.' },
            ],
            ojo: 'El **código** de la ruta (R004…) debe ser el mismo de «Registrar viaje»: así los viajes del celular caen en la ruta correcta.',
        },
        {
            quien: 'Patrón', titulo: 'Abre la jornada en el celular', corto: 'Celular', icono: 'fas fa-mobile-screen', usuario: patron, movil: true,
            url: `/campo-fluvial/inicio?t=${tokenCampo}`, ruta: 'App de campo > Abrir jornada', css: cssCampo,
            bloquear: '/campo-fluvial/recurso/', // 404 lentos en la copia: se cancelan y la guía los inyecta (ver arriba)
            acciones: [{ eval: sesionCampo, esperar: 3000 }, { eval: esperarPaquete, esperar: 1500 }, { click: '[data-accion="abrir-jornada"]', pausa: 1500 }],
            texto: 'Al salir: lancha, ruta, tripulación y horómetro con foto. Funciona sin señal.',
            marcas: [
                { n: 1, sel: '#o-lancha', nota: 'Toca tu **lancha**.' },
                { n: 2, sel: '#o-ruta', nota: 'La **ruta** del día.' },
                { n: 3, sel: '#f-abrir button[type="submit"]', nota: 'Más abajo: **tripulación**, horómetro y foto; luego **«Abrir»**.' },
            ],
            tip: 'En cada parada toca **«Contar»**: suben y bajan por personas, animales, motos y bultos. Se sube solo cuando hay señal.',
        },
        {
            quien: 'Supervisor fluvial', titulo: 'Revisa las jornadas', corto: 'Jornadas', icono: 'fas fa-ship',
            url: '/control-fluvial/jornadas', ruta: 'Transporte Fluvial > Jornadas de campo',
            acciones: [sinAviso],
            texto: 'Lo que llega de los celulares, día por día.',
            marcas: [
                { n: 1, sel: '.cfo-kpis', nota: 'Jornadas, viajes, personas y lo **pendiente**.' },
                { n: 2, sel: '.cfo-jor__tabla tbody tr', nota: 'Toca una fila para ver el **recorrido** y los conteos.' },
                { n: 3, sel: 'label:has(input[data-todas])', nota: 'Marca las **listas** (o una por una en su fila)…' },
                { n: 4, sel: '[data-pasar]', nota: '…y toca **«Pasar a Viajes registrados»**.' },
            ],
            tip: 'Si falta algo (horómetro, paradas sin confirmar) la fila lo dice en amarillo.',
        },
        {
            quien: 'Supervisor fluvial', titulo: 'Atiende la bandeja', corto: 'Bandeja', icono: 'fas fa-clipboard-check',
            url: '/control-fluvial/bandeja', ruta: 'Transporte Fluvial > Bandeja del supervisor',
            acciones: [sinAviso, { esperar: 1500 }],
            texto: 'Paradas que el patrón no confirmó y novedades por revisar.',
            marcas: [
                { n: 1, sel: '.cfo-par', nota: 'Una **parada sin confirmar**: dónde y cuánto subió.' },
                { n: 2, sel: '.cfo-par [data-accion="confirmar"]', nota: '**«Confirmar»** (puedes elegir la zona).' },
                { n: 3, sel: '.cfo-nov', nota: 'Las **novedades**: avería, clima, retraso…' },
                { n: 4, sel: '.cfo-nov [data-accion="revisar-novedad"]', nota: '**«Marcar revisada»**.' },
            ],
        },
        {
            quien: 'Supervisor fluvial', titulo: 'Aprueba las zonas nuevas', corto: 'Zonas', icono: 'fas fa-location-dot',
            url: '/control-fluvial/zonas/pendientes', ruta: 'Transporte Fluvial > Zonas por aprobar',
            acciones: [sinAviso, { esperar: 2000 }],
            texto: 'Las zonas que la tripulación registró desde el celular.',
            marcas: [
                { n: 1, sel: '.cfo-grupo__cab', nota: '**Posible duplicado** de una zona que ya existe.' },
                { n: 2, sel: '.cfo-tarjeta [data-accion="aprobar"]', nota: '**«Aprobar»**: queda activa en el mapa.' },
                { n: 3, sel: '.cfo-tarjeta [data-accion="fusionar"]', nota: '**«Fusionar»** si es la misma zona.' },
                { n: 4, sel: '.cfo-tarjeta [data-accion="rechazar"]', nota: '**«Rechazar»** con el motivo.' },
            ],
        },
        {
            quien: 'Administrador', titulo: 'Controla los celulares', corto: 'Celulares', icono: 'fas fa-mobile-retro',
            url: '/campo-fluvial/dispositivos', ruta: 'Transporte Fluvial > Celulares de campo',
            acciones: [sinAviso], css: '#tabla td:last-child{white-space:nowrap;width:1%} #tabla td:last-child .btn{width:auto!important;min-width:0!important;max-width:none!important;height:auto!important;white-space:nowrap!important;overflow:visible!important;text-indent:0!important;font-size:13px!important;padding:5px 10px!important}',
            texto: 'Los celulares autorizados para la app de campo.',
            marcas: [
                { n: 1, sel: '#tabla tbody tr', nota: 'Quién, qué celular y su **última sincronización**.' },
                { n: 2, sel: '#tabla .label', nota: '**Vigente**, vencido o retirado.' },
                { n: 3, sel: '#tabla button.btn-danger', lado: 'derecha', nota: '¿Perdió el celular? **«Retirar acceso»**.' },
            ],
        },
    ],
    recuerda: [
        { icono: 'fas fa-ship', texto: 'Abre la jornada **al salir** y ciérrala al terminar: el GPS solo funciona con la jornada abierta.' },
        { icono: 'fas fa-signal', texto: 'Sin señal también se trabaja: todo se **sube solo** cuando vuelve la señal.' },
        { icono: 'fas fa-gauge', texto: 'Toma la **foto del horómetro** al abrir y al cerrar.' },
        { icono: 'fas fa-clipboard-check', texto: 'Supervisor: revisa la **bandeja** a diario y pasa las jornadas listas a Viajes registrados.' },
    ],
};
