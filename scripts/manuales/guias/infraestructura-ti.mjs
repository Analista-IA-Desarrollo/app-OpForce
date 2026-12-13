// Manual del inventario de equipos de TI, mantenimientos preventivos y actas. Formato de guía: ver guias/_formato.md
// Datos de ejemplo: semillas/infraestructura-ti.php (equipos con serial ZM-…).
const equipo = (serial) => `{{sql: select "ACFI_ID" from "ACTIVOS_FICHAS" where "ACFI_SERIAL" = '${serial}' and "ACFI_FECHAELIMINADO" is null order by 1 desc limit 1}}`;
const actaPendiente = `{{sql: select a."INAC_ID" from "INFRA_ACTAS" a join "INFRA_ACTAS_ITEMS" i on i."INAC_ID" = a."INAC_ID" join "ACTIVOS_FICHAS" f on f."ACFI_ID" = i."ACFI_ID" where f."ACFI_SERIAL" like 'ZM-%' and a."INAC_ESTADO" = 'pendiente' order by 1 desc limit 1}}`;
// Dibuja una firma de ejemplo en el recuadro (solo en la pantalla: no se guarda nada)
const firmar = `document.querySelectorAll('canvas[data-pad]').forEach(function (c, k) { var x = c.getContext('2d'); x.lineWidth = 2.6; x.strokeStyle = '#141b26'; x.beginPath(); x.moveTo(60, 120);
  for (var i = 0; i <= 40; i++) { var t = i / 40; x.lineTo(60 + t * 380, 110 - Math.sin(t * (k ? 9 : 12)) * 38 * (1 - t * 0.4)); } x.stroke(); });`;

export default {
    slug: 'infraestructura-ti',
    titulo: 'Inventario de equipos y actas',
    proceso: 'tecnologia',
    color: '#5B8A9A',
    icono: 'fas fa-laptop',
    subtitulo: 'Los equipos de tecnología de la empresa: quién los tiene, su mantenimiento y sus actas de entrega.',
    sirve: [
        { icono: 'fas fa-laptop', titulo: 'Inventario', texto: 'Cada equipo con su **ficha, usuario y QR**.' },
        { icono: 'fas fa-screwdriver-wrench', titulo: 'Mantener', texto: 'Programa y registra el **mantenimiento preventivo**.' },
        { icono: 'fas fa-file-signature', titulo: 'Entregar', texto: 'Actas con **firma en pantalla** y PDF.' },
    ],
    roles: [
        { icono: 'fas fa-user-gear', quien: 'Equipo de TI', hace: 'Registra equipos, programa mantenimientos y hace las actas.' },
        { icono: 'fas fa-user', quien: 'Colaborador', hace: 'Recibe o devuelve el equipo y **firma el acta**.' },
        { icono: 'fas fa-user-tie', quien: 'Gerencia', hace: 'Consulta el estado del parque de equipos.' },
    ],
    donde: 'Menú superior › **Tecnología** › Infraestructura › Inventario de equipos / Mantenimientos / Actas de equipos.',
    pasos: [
        {
            quien: 'Equipo de TI', titulo: 'Mira todo el inventario', corto: 'Inventario', icono: 'fas fa-laptop', alto: 980,
            url: '/tecnologia/inventario', ruta: 'Tecnología > Inventario de equipos',
            texto: 'Arriba el resumen; abajo la lista, con alertas por equipo.',
            marcas: [
                { n: 1, sel: '[data-familias]', nota: '**Familias**: equipos de usuario, servidores, red…' },
                { n: 2, sel: '[data-kpis]', nota: 'Cuántos hay y cuántos tienen **alertas** (sin antivirus, antiguos…).' },
                { n: 3, sel: '[data-tabs]', nota: 'Pestañas: **Equipos, Salud, Capacidad, Por compañía**.' },
                { n: 4, sel: '[data-cuerpo] .pti-filtros', nota: 'Busca por usuario, etiqueta o serial y **filtra**.' },
                { n: 5, sel: '.pti-head__acts a.eg-btn--area', lado: 'derecha', nota: '**«Nuevo equipo»**.' },
            ],
            tip: 'Toca una fila para abrir la **ficha** del equipo.',
        },
        {
            quien: 'Equipo de TI', titulo: 'Registra un equipo nuevo', corto: 'Nuevo', icono: 'fas fa-plus', alto: 980,
            url: '/tecnologia/inventario/nuevo', ruta: 'Inventario > Nuevo equipo',
            texto: 'Compañía, tipo, usuario y datos técnicos. OpForce le da un código y un QR.',
            marcas: [
                { n: 1, sel: 'select[name="Tipo"]', nota: 'El **tipo** de equipo.' },
                { n: 2, sel: 'input[name="Usuario"]', nota: '**Quién lo usa**, su cargo y su ciudad.' },
                { n: 3, sel: 'input[name="Serial"]', nota: '**Serial**: OpForce avisa si ya existe.' },
                { n: 4, sel: 'form button.eg-btn--area', lado: 'derecha', nota: 'Toca **«Guardar»**.' },
            ],
        },
        {
            quien: 'Equipo de TI', titulo: 'La ficha del equipo', corto: 'Ficha', icono: 'fas fa-id-card', alto: 980,
            url: '/tecnologia/inventario/' + equipo('ZM-PF4A21'), ruta: 'Inventario > Ficha del equipo',
            texto: 'Todo lo del equipo en un lugar: datos, hoja de vida, mantenimientos, actas y casos.',
            marcas: [
                { n: 1, sel: 'button[data-abrir="dlgTraspaso"]', nota: '**Traspasar** a otra persona.' },
                { n: 2, sel: 'button[data-abrir="dlgMant"]', nota: '**Registrar mantenimiento** hecho.' },
                { n: 3, sel: 'button[data-abrir="dlgEstado"]', nota: 'Cambiar **estado** o dar de **baja**.' },
                { n: 4, sel: 'button[data-abrir="dlgQr"]', nota: 'El **código QR** para pegar en el equipo.' },
            ],
            tip: 'Quien escanea el QR del equipo puede **pedir ayuda a TI** sobre ese equipo.',
        },
        {
            quien: 'Equipo de TI', titulo: 'Programa los mantenimientos', corto: 'Programar', icono: 'fas fa-calendar-plus', alto: 980,
            url: '/tecnologia/inventario/mantenimientos?vista=programar', ruta: 'Inventario > Mantenimientos > Programar equipos',
            texto: 'Marca los equipos, elige el día y OpForce reparte las horas.',
            // sin marcar equipos: en la app, al marcar uno la tabla se borra (error de JS en plataforma-mantenimientos.js › tabla())
            acciones: [{ eval: `new Promise((r) => { const t = Date.now(); (function f() { if (document.querySelector('[data-cuerpo] table tbody tr') || Date.now() - t > 40000) setTimeout(r, 500); else setTimeout(f, 300); })(); })` }],
            marcas: [
                { n: 1, sel: '[data-kpis]', nota: '**Vencidos, de esta semana, pendientes** y sin programar.' },
                { n: 2, sel: '[data-tabs]', nota: 'Pestañas: **Programar, Programados, Actas, Calendario**.' },
                { n: 3, sel: '[data-cuerpo] table', nota: 'Marca los **equipos** a programar.' },
                { n: 4, sel: '[data-cuerpo] .pti-filtros', nota: 'Filtra por **estado, ciudad** o busca un equipo.' },
            ],
            tip: 'Al marcar equipos aparece abajo una barra: eliges **día, hora y responsable** y tocas «Revisar y programar».',
        },
        {
            quien: 'Equipo de TI', titulo: 'Registra el mantenimiento y su acta', corto: 'Registrar', icono: 'fas fa-screwdriver-wrench', alto: 980,
            url: '/tecnologia/inventario/mantenimientos?vista=lista', ruta: 'Mantenimientos > Programados',
            texto: 'Cuando lo haces, regístralo y genera el acta para que el usuario la firme.',
            marcas: [
                { n: 1, sel: '[data-tabs] button.is-on', nota: '**Programados**: lo que viene, por fecha.' },
                { n: 2, sel: '[data-cuerpo] table tbody tr', nota: 'Toca un mantenimiento para **registrarlo** y hacer el **acta**.' },
                { n: 3, sel: '[data-tabs] button', texto: 'Actas', nota: '**Actas**: las que faltan por revisar, enviar o firmar.' },
            ],
        },
        {
            quien: 'Equipo de TI', titulo: 'Actas de entrega y devolución', corto: 'Actas', icono: 'fas fa-file-signature',
            url: '/infraestructura/actas', ruta: 'Tecnología > Actas de equipos',
            texto: 'El registro formal de quién recibió o devolvió cada equipo.',
            marcas: [
                { n: 1, sel: '.cp-filter[data-f="pendiente"]', nota: '**Por firmar**: actas que aún no tienen firma.' },
                { n: 2, sel: 'article.acta-card', nota: 'Cada acta: tipo, persona, fecha y **estado**.' },
                { n: 3, sel: '#btns-top a.btn-primary', lado: 'derecha', nota: '**«Nueva acta»**.' },
            ],
        },
        {
            quien: 'Equipo de TI', titulo: 'Haz una nueva acta', corto: 'Nueva acta', icono: 'fas fa-file-circle-plus', alto: 1400,
            url: '/infraestructura/actas/nueva', ruta: 'Actas de equipos > Nueva acta',
            texto: 'Tres pasos: tipo, persona y equipos.',
            acciones: [
                { escribir: ['input[name="INAC_PERSONANOMBRE"]', 'Carlos Mejía Rojas'] }, { escribir: ['input[name="INAC_PERSONACARGO"]', 'Coordinador de operaciones'] },
                { click: '.acta-eq__main input[type="checkbox"]' }, { eval: 'scrollTo(0,0)' },
            ],
            marcas: [
                { n: 1, sel: '.tic-cats', nota: '**Tipo**: entrega, devolución, traslado o baja.' },
                { n: 2, sel: '.acta-buscar', nota: 'Busca a la **persona** por nombre o cédula.' },
                { n: 3, sel: '.acta-eq.is-sel', nota: 'Marca los **equipos**, su estado y accesorios.' },
                { n: 4, sel: 'button.cp-submit', lado: 'derecha', nota: '**«Crear acta y pasar a firmar»**.' },
            ],
        },
        {
            quien: 'Colaborador y TI', titulo: 'Firmen en pantalla', corto: 'Firmar', icono: 'fas fa-signature', alto: 1000,
            url: '/infraestructura/actas/' + actaPendiente, ruta: 'Actas de equipos > Acta por firmar',
            texto: 'Firman con el dedo o el mouse; al firmar, el equipo queda a cargo de la persona.',
            acciones: [{ eval: firmar }],
            marcas: [
                { n: 1, sel: '.acta-doc__tabla', nota: 'Los **equipos** que se entregan, con su estado.' },
                { n: 2, sel: '.acta-firma', cual: 0, nota: 'Firma de **quien recibe**.' },
                { n: 3, sel: '.acta-firma', cual: 1, nota: 'Firma de **TIC**.' },
                { n: 4, sel: '.acta-firmas__bar button', lado: 'derecha', nota: '**«Firmar acta»**. Después, **«Descargar PDF»**.' },
            ],
            ojo: 'Una acta firmada ya no se puede cambiar; si hubo un error, **anúlala antes** de firmar.',
        },
    ],
    recuerda: [
        { icono: 'fas fa-qrcode', texto: 'Pega el **QR** en cada equipo: con él se abre su ficha o se pide ayuda.' },
        { icono: 'fas fa-file-signature', texto: 'Toda entrega o devolución lleva **acta firmada**.' },
        { icono: 'fas fa-calendar-check', texto: 'Revisa cada semana los **mantenimientos vencidos**.' },
        { icono: 'fas fa-user-pen', texto: 'Mantén al día el **usuario** de cada equipo: así los casos de TI salen con su equipo.' },
    ],
};
