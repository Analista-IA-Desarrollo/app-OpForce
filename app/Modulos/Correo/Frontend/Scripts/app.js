/*
 * EcoGestion · Mi asistente de correo
 *
 * El motor del Gestor de correos (engine/, utils/, data/) corre aquí tal cual: lee los correos de
 * Gmail (los trae el servidor con el permiso de la persona), los ordena en cuatro bandejas
 * (Te toca · Esperando · Leer luego · Para archivar), arma el «titular» del día y entiende órdenes
 * como «archiva lo de Juan». Lo que se decide se refleja en Gmail con etiquetas «Mi Asistente/…».
 * Gemini (en el servidor) queda para el chat abierto y los borradores.
 */
import { analizarCorreoCompleto, sugerirRespuesta } from './engine/emailEngine.js'
import { personalizarAnalisis, organizarBandeja, BANDEJAS, ORDEN_BANDEJAS, rellenarPlantilla, plantillaSugerida, sugerirReglas, criteriosDe, cumpleCondicion } from './engine/cerebro.js'
import { pensar, responderLocal, saludo } from './engine/agente.js'
import { interpretarOrden, buscarConversaciones } from './engine/ordenes.js'
import { PERFILES_ROL, PLANTILLAS_BASE, aplicarPerfilRol } from './data/perfilesRol.js'
import { partirCorreo } from './utils/hiloCorreo.js'
import { fechaLocalISO } from './utils/dateUtils.js'
import { parsearFecha } from './utils/fechasNaturales.js'
import { nombreDeRemitente, correoDeRemitente, colorDeAvatar, inicialesDe } from './utils/contactoUtils.js'

const raiz = document.getElementById('correo-app')
const R = JSON.parse(raiz.dataset.rutas)
const CSRF = raiz.dataset.csrf

// ───────────────────────── Estado ─────────────────────────

const PERFIL_VACIO = {
  perfil: { cargo: '', area: '', responsabilidades: '', importante: '' },
  reglas: { vip: [], palabrasClave: [], ignorar: [] },
  etiquetas: [], estilo: { tono: 'cordial', firma: '', idioma: 'tú' }, instrucciones: '', ejemplos: [],
  rol: '', reglasAvanzadas: [], plantillas: [], sugerenciasDescartadas: [],
  rutinas: { horas: ['08:30', '13:00', '17:00'], diasSeguimiento: 3 },
}
const CONFIG_VACIA = { intervencion: 'normal', horarioInicio: '08:00', horarioFin: '18:00', avisoDiasVencePronto: 2, descartadas: [], avisosCorreo: 'importantes' }
const NIVELES = [
  { k: 'minimo', n: 'Discreta', d: 'Solo te avisa lo urgente.' },
  { k: 'normal', n: 'Equilibrada', d: 'Resumen del día y avisos de lo importante.' },
  { k: 'proactivo', n: 'Proactiva', d: 'Insiste, propone y te ayuda a cerrar el día.' },
]

const st = {
  estado: null, cargando: true, error: null, correos: [], ocultos: new Set(),
  vista: 'hoy', bandeja: 'ACCION', q: '', abierto: null, hilos: {},
  ent: structuredClone(PERFIL_VACIO), config: { ...CONFIG_VACIA }, memoria: [], estados: {}, progreso: {},
  chat: { abierto: false, mensajes: [], pensando: false },
  tareas: [], recordatorios: [], qTareas: '', enfoque: null, reglasAplicadas: new Set(),
  cal: { mes: { y: new Date().getFullYear(), m: new Date().getMonth() }, dia: fechaLocalISO(), vista: window.innerWidth < 760 ? 'agenda' : 'mes', cache: {}, cargando: false, error: null, filtro: { vence: true, seguimiento: true, recordatorio: true, reunion: true } },
}
let org = { items: [], por: { ACCION: [], ESPERANDO: [], LEER: [], ARCHIVO: [] }, total: 0 }
let mente = null

// ───────────────────────── Utilidades ─────────────────────────

const $ = (s, r = document) => r.querySelector(s)
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]))
const corto = (t, n = 70) => { const s = String(t || '').replace(/^(re|fwd?|rv):\s*/i, ''); return s.length > n ? s.slice(0, n - 1) + '…' : s }
const plural = (n, s, p = s + 's') => `${n} ${n === 1 ? s : p}`
const norm = s => String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
const cap = s => { s = String(s || '').trim(); return s.charAt(0).toUpperCase() + s.slice(1) }
const hoyMas = d => fechaLocalISO(new Date(Date.now() + d * 86400000))
function cuando(iso){
  const d = new Date(iso), ahora = new Date()
  if(isNaN(d)) return ''
  if(d.toDateString() === ahora.toDateString()) return d.toLocaleTimeString('es-CO', { hour: 'numeric', minute: '2-digit' })
  const dias = Math.floor((ahora - d) / 86400000)
  if(dias < 6) return d.toLocaleDateString('es-CO', { weekday: 'short' })
  return d.toLocaleDateString('es-CO', { day: 'numeric', month: 'short' })
}
function diaBonito(iso){ return new Date(iso + 'T12:00').toLocaleDateString('es-CO', { weekday: 'long', day: 'numeric', month: 'long' }) }

async function api(nombre, { metodo = 'GET', cuerpo, sufijo = '' } = {}){
  const r = await fetch(R[nombre] + sufijo, {
    method: metodo, credentials: 'same-origin',
    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, ...(cuerpo ? { 'Content-Type': 'application/json' } : {}) },
    body: cuerpo ? JSON.stringify(cuerpo) : undefined,
  })
  const j = await r.json().catch(() => ({}))
  if(!r.ok){
    const e = new Error(j.error || j.message || `Error ${r.status}`)
    e.reconectar = !!j.reconectar || r.status === 401
    throw e
  }
  return j
}

function aviso(texto, tipo = 'info', deshacer = null){
  const box = $('#ca-avisos')
  const el = document.createElement('div')
  el.className = `ca-aviso ca-aviso--${tipo}`
  el.innerHTML = `<span>${esc(texto)}</span>${deshacer ? '<button type="button">Deshacer</button>' : ''}`
  box.appendChild(el)
  const quitar = () => { el.classList.add('is-saliendo'); setTimeout(() => el.remove(), 250) }
  if(deshacer) el.querySelector('button').onclick = () => { deshacer(); quitar() }
  setTimeout(quitar, deshacer ? 6000 : 4200)
}

// Guardar lo que la persona enseña / decide (con un pequeño retraso para agrupar cambios)
const pendientes = {}
let tGuardar = null
function guardar(partes){
  Object.assign(pendientes, partes)
  clearTimeout(tGuardar)
  tGuardar = setTimeout(async () => {
    const cuerpo = { ...pendientes }
    for(const k in pendientes) delete pendientes[k]
    try{ await api('perfil', { metodo: 'PUT', cuerpo }); window.dispatchEvent(new Event('eco:avisos-refrescar')) }catch(e){ aviso('No se guardó tu configuración: ' + e.message, 'error') }
  }, 700)
}
const guardarEnt = () => guardar({ entrenamiento: st.ent })
const guardarEstados = () => {
  const limite = hoyMas(-60)
  st.estados = Object.fromEntries(Object.entries(st.estados).filter(([, v]) => (v.fecha || '') >= limite))
  guardar({ estados: st.estados, progreso: st.progreso })
}

// ───────────────────────── Motor ─────────────────────────

function recalcular(){
  const email = st.estado?.cuenta || ''
  const visibles = st.correos.filter(c => !st.ocultos.has(c.id))
  const analisis = visibles.map(c => ({ correo: c, a: personalizarAnalisis(analizarCorreoCompleto(c, null, email), c, st.ent) }))
  org = organizarBandeja({ analisis, correos: visibles, ent: st.ent, miEmail: email, estados: st.estados, diasSeguimiento: st.ent.rutinas?.diasSeguimiento || 3 })
  const sugerencias = sugerirReglas({ organizado: org, ent: st.ent, miEmail: email })
  const procesos = st.tareas.map(t => ({ id: t.id, titulo: t.titulo, estado: t.estado, fechaLimite: t.fechaLimite, prioridad: t.prioridad, area: t.contacto || '' }))
  mente = pensar({ organizado: org, procesos, recordatorios: st.recordatorios.filter(r => !r.hecho), ent: st.ent, progreso: st.progreso, sugerencias, descartadas: st.config.descartadas || [], nombre: st.estado?.usuario?.nombre || '', horarioFin: st.config.horarioFin, nivel: st.config.intervencion, diasVencePronto: st.config.avisoDiasVencePronto })
  if(!org.por.ACCION.length && org.total) marcarCero()
  publicarResumen()
}

// Lo que necesita la campana de EcoGestion para avisarte aunque estés en otra pantalla.
let ultimoResumen = ''
function publicarResumen(){
  if(!st.estado?.conectado || !st.correos.length) return
  const fila = i => ({ hiloId: i.hiloId, asunto: corto(i.correo.asunto, 120), contacto: i.contacto, fecha: i.correo.fecha })
  const r = {
    fecha: fechaLocalISO(), accion: org.por.ACCION.length,
    urgentes: org.por.ACCION.filter(i => i.nivel === 'CRITICA').slice(0, 5).map(fila),
    vuelven: org.por.ACCION.filter(i => i.vuelve).slice(0, 5).map(fila),
    sinRespuesta: org.por.ESPERANDO.filter(i => i.necesitaSeguimiento).slice(0, 3).map(i => ({ ...fila(i), dias: i.diasEsperando })),
  }
  const j = JSON.stringify(r)
  if(j === ultimoResumen) return
  ultimoResumen = j
  guardar({ resumen: r })
}
const idsDelHilo = hiloId => st.correos.filter(c => (c.hiloId || c.id) === hiloId).map(c => c.id)
const itemDe = hiloId => org.items.find(i => i.hiloId === hiloId)
const etiquetasPropias = item => (item?.etiquetas || []).filter(t => (st.ent.etiquetas || []).some(e => e.nombre === t))
const misPlantillas = () => (st.ent.plantillas?.length ? st.ent.plantillas : PLANTILLAS_BASE)

function contar(){
  const hoy = fechaLocalISO()
  st.progreso = st.progreso.fecha === hoy ? { ...st.progreso, procesados: (st.progreso.procesados || 0) + 1 } : { ...st.progreso, fecha: hoy, procesados: 1 }
  // Historial de los últimos 60 días (para Estadísticas)
  const h = { ...(st.progreso.historial || {}) }
  h[hoy] = (h[hoy] || 0) + 1
  const limite = hoyMas(-60)
  st.progreso.historial = Object.fromEntries(Object.entries(h).filter(([f]) => f >= limite))
}
function marcarCero(){
  const hoy = fechaLocalISO()
  if(st.progreso.ultimoCero === hoy) return
  const ayer = hoyMas(-1)
  st.progreso = { ...st.progreso, ultimoCero: hoy, racha: st.progreso.ultimoCero === ayer ? (st.progreso.racha || 0) + 1 : 1 }
  guardarEstados()
}

// ───────────────────────── Decisiones (con Deshacer) ─────────────────────────
// Se aplican al instante en pantalla; el cambio en Gmail sale a los 6 s (si no se deshace).

let enCurso = null
function conDeshacer(texto, revertir, confirmar){
  if(enCurso){ clearTimeout(enCurso.t); enCurso.confirmar() }
  const yo = { confirmar, t: setTimeout(() => { if(enCurso === yo) enCurso = null; confirmar() }, 6000) }
  enCurso = yo
  aviso(texto, 'ok', () => { clearTimeout(yo.t); if(enCurso === yo) enCurso = null; revertir(); recalcular(); pintar() })
}
window.addEventListener('beforeunload', () => { if(enCurso){ clearTimeout(enCurso.t); enCurso.confirmar() } })

function enGmail(ids, opciones){
  if(!ids.length) return
  api('organizar', { metodo: 'POST', cuerpo: { ids, ...opciones } }).catch(e => aviso('No se reflejó en tu Gmail: ' + e.message, 'error'))
}
function mover(hiloId, bandeja, hasta = null, extra = null){
  st.estados[hiloId] = { bandeja, hasta, fecha: fechaLocalISO(), ...(extra || {}) }
  contar(); guardarEstados()
}
function soltar(hiloId){ delete st.estados[hiloId]; guardarEstados() }

const decidir = {
  hecho(item){
    const ids = idsDelHilo(item.hiloId), prev = st.estados[item.hiloId]
    ids.forEach(id => st.ocultos.add(id)); soltar(item.hiloId); contar()
    if(st.abierto === item.hiloId) st.abierto = null
    recalcular(); pintar()
    conDeshacer(`✓ Hecho: «${corto(item.correo.asunto, 40)}» · se archiva en tu Gmail`,
      () => { ids.forEach(id => st.ocultos.delete(id)); if(prev) st.estados[item.hiloId] = prev; guardarEstados() },
      () => enGmail(ids, { etiquetas: ['Hecho', ...etiquetasPropias(item)], quitarEtiquetas: ['Esperando', 'Leer luego'], archivar: true }))
  },
  esperar(item, dias){
    const hasta = hoyMas(dias), prev = st.estados[item.hiloId], ids = idsDelHilo(item.hiloId)
    mover(item.hiloId, 'ESPERANDO', hasta); recalcular(); pintar()
    conDeshacer(`⏳ «${corto(item.correo.asunto, 36)}» vuelve el ${diaBonito(hasta)}`,
      () => { prev ? st.estados[item.hiloId] = prev : delete st.estados[item.hiloId]; guardarEstados() },
      () => enGmail(ids, { etiquetas: ['Esperando', ...etiquetasPropias(item)], quitarEtiquetas: ['Leer luego'], archivar: true }))
  },
  leer(item){
    const prev = st.estados[item.hiloId], ids = idsDelHilo(item.hiloId)
    mover(item.hiloId, 'LEER'); recalcular(); pintar()
    conDeshacer(`📖 «${corto(item.correo.asunto, 40)}» a Leer luego`,
      () => { prev ? st.estados[item.hiloId] = prev : delete st.estados[item.hiloId]; guardarEstados() },
      () => enGmail(ids, { etiquetas: ['Leer luego'], quitarEtiquetas: ['Esperando'], archivar: true }))
  },
  devolver(item){
    mover(item.hiloId, 'ACCION'); recalcular(); pintar()
    enGmail(idsDelHilo(item.hiloId), { quitarEtiquetas: ['Esperando', 'Leer luego', 'Tareas'], archivar: false, restaurar: true })
    aviso('Vuelve a «Te toca»')
  },
  archivarLote(lista){
    const ids = lista.flatMap(i => idsDelHilo(i.hiloId))
    ids.forEach(id => st.ocultos.add(id)); contar(); recalcular(); pintar()
    conDeshacer(`🗄 ${plural(lista.length, 'conversación archivada', 'conversaciones archivadas')}`,
      () => ids.forEach(id => st.ocultos.delete(id)),
      () => enGmail(ids, { etiquetas: ['Automáticos'], archivar: true }))
  },
}

function agregarRegla(tipo, valor){
  const v = String(valor || '').trim()
  if(!v) return
  const lista = st.ent.reglas[tipo] || (st.ent.reglas[tipo] = [])
  if(!lista.some(x => x.toLowerCase() === v.toLowerCase())) lista.push(v)
  guardarEnt(); recalcular(); pintar()
}

// ───────────────────────── Carga ─────────────────────────

async function cargarEstado(){
  st.estado = await api('estado')
  const p = st.estado.perfil || {}
  const e = p.entrenamiento || {}
  st.ent = { ...structuredClone(PERFIL_VACIO), ...e, perfil: { ...PERFIL_VACIO.perfil, ...(e.perfil || {}) }, reglas: { ...PERFIL_VACIO.reglas, ...(e.reglas || {}) }, estilo: { ...PERFIL_VACIO.estilo, ...(e.estilo || {}) }, rutinas: { ...PERFIL_VACIO.rutinas, ...(e.rutinas || {}) } }
  st.config = { ...CONFIG_VACIA, ...(p.config || {}) }
  st.memoria = Array.isArray(p.memoria) ? p.memoria : []
  st.estados = p.estados && !Array.isArray(p.estados) ? p.estados : {}
  const hoy = fechaLocalISO(), pr = p.progreso || {}
  st.progreso = pr.fecha === hoy ? pr : { fecha: hoy, procesados: 0, racha: pr.racha || 0, ultimoCero: pr.ultimoCero || null, historial: pr.historial || {} }
  st.tareas = Array.isArray(p.tareas) ? p.tareas : []
  const viejo = hoyMas(-30)
  st.recordatorios = (Array.isArray(p.recordatorios) ? p.recordatorios : []).filter(r => !r.hecho || (r.fecha || '') >= viejo)
}

async function sincronizar(silencioso = false){
  if(!st.estado?.conectado) return
  st.cargando = !st.correos.length; st.error = null
  if(!silencioso) pintar()
  try{
    const j = await api('correos')
    st.correos = j.mensajes || []
    st.ocultos = new Set([...st.ocultos].filter(id => st.correos.some(c => c.id === id && (c.etiquetas || []).includes('INBOX'))))
    recalcular()
    autoAplicarReglas()
    if(!silencioso) aviso(`✓ ${plural(st.correos.length, 'correo')} · bandeja ordenada`)
  }catch(e){
    st.error = e.message
    if(e.reconectar) st.estado.conectado = false
  }finally{
    st.cargando = false
    pintar()
  }
}

// ───────────────────────── Pintar ─────────────────────────

const ANIMO = { zen: ['Todo en calma', '#1f8a4c'], atento: ['Hay pendientes', '#b7791f'], alerta: ['Algo urgente', '#c8343a'] }

function pintar(){
  const e = st.estado
  if(!e){ $('#ca-main').innerHTML = '<div class="ca-cargando"><i class="fas fa-circle-notch fa-spin"></i> Preparando tu asistente…</div>'; return }
  if(!e.conectado) return pintarConectar()
  pintarCabecera()
  const main = $('#ca-main')
  if(st.cargando && !st.correos.length){ main.innerHTML = '<div class="ca-cargando"><i class="fas fa-circle-notch fa-spin"></i> Leyendo tu Gmail y ordenando tu bandeja…</div>'; return }
  if(st.error && !st.correos.length){ main.innerHTML = `<div class="ca-vacio ca-vacio--error"><i class="fas fa-triangle-exclamation"></i><strong>No pude leer tu Gmail</strong><span>${esc(st.error)}</span><button class="ca-btn ca-btn--pri" data-a="sync">Intentar de nuevo</button></div>`; return }
  const vistas = { hoy: vistaHoy, bandeja: vistaBandeja, tareas: vistaTareas, calendario: vistaCalendario, estadisticas: vistaEstadisticas, asistente: vistaAsistente }
  main.innerHTML = (vistas[st.vista] || vistaHoy)()
  pintarLectura()
  if(st.enfoque) pintarEnfoque()
}

function pintarConectar(){
  $('#ca-cabecera').innerHTML = ''
  const g = st.estado.google
  $('#ca-main').innerHTML = `
    <section class="ca-conectar">
      <div class="ca-orbe ca-orbe--xl" style="--o:#0b7fab"><i class="fas fa-envelope-open-text"></i></div>
      <h1>Tu asistente de correo</h1>
      <p>Conecta tu Gmail y tu asistente te ordena la bandeja todos los días: <b>qué te toca</b>, <b>qué esperas de otros</b>, <b>qué puedes leer luego</b> y <b>qué archivar</b>. Te prepara borradores, te recuerda a quién no te ha respondido y lo que decidas también se ve en tu Gmail.</p>
      <ul class="ca-promesas">
        <li><i class="fas fa-lock"></i> Solo tú ves tu correo. OpForce no lo guarda: lo lee de Gmail cada vez.</li>
        <li><i class="fas fa-hand"></i> Nunca envía nada sin que tú lo confirmes.</li>
        <li><i class="fas fa-power-off"></i> Puedes desconectarlo cuando quieras.</li>
      </ul>
      ${g ? `<a class="ca-btn ca-btn--pri ca-btn--grande" href="${R.conectar}"><i class="fab fa-google"></i> Conectar mi Gmail</a>`
          : '<div class="ca-nota ca-nota--alerta"><i class="fas fa-triangle-exclamation"></i> El administrador debe configurar primero la conexión con Google (GOOGLE_CLIENT_ID y GOOGLE_CLIENT_SECRET). Ver docs/modulos/asistente-correo.md.</div>'}
    </section>`
}

function pintarCabecera(){
  const m = mente, c = m?.conteo || {}
  const [animoTxt, color] = ANIMO[m?.animo || 'zen']
  const nombre = (st.estado.usuario.nombre || '').split(' ')[0]
  $('#ca-cabecera').innerHTML = `
    <div class="ca-cab">
      <button class="ca-orbe" style="--o:${color}" data-a="chat" title="Hablar con tu asistente (tecla /)"><i class="fas fa-wand-magic-sparkles"></i><span class="ca-orbe__pulso"></span></button>
      <div class="ca-cab__txt">
        <small>${esc(saludo())}${nombre ? ', ' + esc(nombre) : ''} · <span style="color:${color}">${animoTxt}</span></small>
        <h1>${esc(m?.titular || 'Ordenando tu bandeja…')}</h1>
        ${m?.detalle ? `<p>${esc(m.detalle)}</p>` : ''}
      </div>
      <div class="ca-cab__acc">
        <div class="ca-fila-acc">
          ${org.por.ACCION.length ? `<button class="ca-btn ca-btn--pri" data-a="enfoque" title="Despachar lo que te toca, uno a la vez"><i class="fas fa-bullseye"></i> Modo enfoque</button>` : ''}
          <button class="ca-btn" data-a="sync" title="Traer correos nuevos"><i class="fas fa-rotate${st.cargando ? ' fa-spin' : ''}"></i> Sincronizar</button>
        </div>
        <span class="ca-cuenta" title="Cuenta conectada"><i class="fab fa-google"></i> ${esc(st.estado.cuenta)}</span>
      </div>
    </div>
    <div class="ca-kpis">
      ${ORDEN_BANDEJAS.map(k => `<button class="ca-kpi ca-kpi--${k.toLowerCase()} ${st.vista === 'bandeja' && st.bandeja === k ? 'is-on' : ''}" data-a="ir-bandeja" data-k="${k}">
        <b>${org.por[k]?.length || 0}</b><span>${BANDEJAS[k].label}</span></button>`).join('')}
      <div class="ca-kpi ca-kpi--prog"><b>${st.progreso.procesados || 0}</b><span>despachadas hoy${st.progreso.racha > 1 ? ` · racha ${st.progreso.racha} días` : ''}</span></div>
    </div>
    <nav class="ca-tabs">
      ${[['hoy', 'fas fa-sun', 'Hoy'], ['bandeja', 'fas fa-inbox', 'Bandeja'], ['tareas', 'fas fa-list-check', 'Tareas', tareasAbiertas().length], ['calendario', 'fas fa-calendar-days', 'Calendario', agendaHoy().length], ['estadisticas', 'fas fa-chart-simple', 'Estadísticas'], ['asistente', 'fas fa-user-gear', 'Mi asistente']].map(([k, i, n, c]) => `<button class="${st.vista === k ? 'is-on' : ''}" data-a="vista" data-k="${k}"><i class="${i}"></i> ${n}${c ? ` <b class="ca-tabs__n">${c}</b>` : ''}</button>`).join('')}
    </nav>
    ${st.error ? `<div class="ca-nota ca-nota--alerta"><i class="fas fa-triangle-exclamation"></i> ${esc(st.error)}</div>` : ''}`
}

const ICONOS = { Flame: 'fa-fire', AlarmClock: 'fa-alarm-clock', CalendarClock: 'fa-calendar-day', Hourglass: 'fa-hourglass-half', BellRing: 'fa-bell', RefreshCw: 'fa-rotate', Coffee: 'fa-mug-hot', Moon: 'fa-moon', Archive: 'fa-box-archive', BookOpen: 'fa-book-open', Lightbulb: 'fa-lightbulb', PartyPopper: 'fa-champagne-glasses', Wand2: 'fa-wand-magic-sparkles' }
function vistaHoy(){
  const t = mente?.tarjetas || []
  const siguiente = org.por.ACCION[0]
  const dia = agendaHoy()
  return `
    ${siguiente ? `<section class="ca-siguiente">
      <div class="ca-siguiente__et"><i class="fas fa-location-arrow"></i> Tu siguiente paso</div>
      <h2>${esc(corto(siguiente.correo.asunto, 90))}</h2>
      <p>${esc(siguiente.contacto)} · ${esc(siguiente.motivo || '')}</p>
      <div class="ca-fila-acc">
        <button class="ca-btn ca-btn--pri" data-a="responder" data-h="${esc(siguiente.hiloId)}"><i class="fas fa-reply"></i> Responder</button>
        <button class="ca-btn" data-a="abrir" data-h="${esc(siguiente.hiloId)}"><i class="fas fa-eye"></i> Ver</button>
        <button class="ca-btn" data-a="esperar" data-h="${esc(siguiente.hiloId)}" data-d="1"><i class="fas fa-clock"></i> Mañana</button>
        <button class="ca-btn" data-a="hecho" data-h="${esc(siguiente.hiloId)}"><i class="fas fa-check"></i> Ya está hecho</button>
      </div>
    </section>` : ''}
    ${dia.length ? `<section class="ca-dia-hoy">
      <header><strong><i class="fas fa-calendar-day"></i> Tu día</strong><button class="ca-link" data-a="vista" data-k="calendario">Ver calendario</button></header>
      <ul>${dia.slice(0, 8).map(e => `<li class="ca-ev ca-ev--${e.tipo}" ${e.tarea ? `data-a="tarea" data-id="${esc(e.tarea.id)}"` : e.item ? `data-a="abrir" data-h="${esc(e.item.hiloId)}"` : e.ev?.enlace ? '' : 'data-a="vista" data-k="calendario"'}>
        <span class="ca-ev__hora">${e.fecha < fechaLocalISO() ? 'Atrasado' : esc(e.hora || '—')}</span><i></i>
        <span class="ca-ev__txt"><b>${esc(e.titulo)}</b><small>${esc(TIPOS_EV[e.tipo].l)}${e.sub ? ' · ' + esc(e.sub) : ''}</small></span>
        ${e.ev?.reunion ? `<a class="ca-btn" href="${esc(e.ev.reunion)}" target="_blank" rel="noopener"><i class="fas fa-video"></i> Unirse</a>` : e.ev?.enlace ? `<a class="ca-link" href="${esc(e.ev.enlace)}" target="_blank" rel="noopener">Abrir</a>` : ''}
        ${e.rec ? `<button class="ca-btn" data-a="rec-hecho" data-id="${esc(e.rec.id)}"><i class="fas fa-check"></i></button>` : ''}
      </li>`).join('')}</ul>
    </section>` : ''}
    <div class="ca-tarjetas">
      ${t.map(x => `<article class="ca-tarjeta ca-tarjeta--${x.tono}" data-t="${esc(x.id)}">
        <span class="ca-tarjeta__ico"><i class="fas ${ICONOS[x.icono] || 'fa-circle-info'}"></i></span>
        <div class="ca-tarjeta__txt"><strong>${esc(x.titulo)}</strong><p>${esc(x.texto).replace(/\n/g, '<br>')}</p>
        ${(x.acciones || []).length ? `<div class="ca-fila-acc">${x.acciones.map((a, i) => `<button class="ca-btn ${a.primaria ? 'ca-btn--pri' : ''}" data-a="tarjeta" data-t="${esc(x.id)}" data-i="${i}">${esc(a.label)}</button>`).join('')}</div>` : ''}</div>
        <button class="ca-x" data-a="descartar" data-t="${esc(x.id)}" title="Descartar"><i class="fas fa-xmark"></i></button>
      </article>`).join('')}
    </div>`
}

function vistaBandeja(){
  const k = st.bandeja
  let lista = k === 'TODO' ? org.items : (org.por[k] || [])
  if(st.q.trim()) lista = buscarConversaciones(k === 'TODO' ? org.items : lista, st.q)
  const b = BANDEJAS[k] || { label: 'Resultados', desc: '' }
  return `
    <div class="ca-bandeja ${st.abierto ? 'con-lectura' : ''}">
      <div class="ca-lista">
        <div class="ca-lista__cab">
          <div class="ca-seg">${ORDEN_BANDEJAS.map(x => `<button class="${k === x ? 'is-on' : ''} ca-seg--${x.toLowerCase()}" data-a="ir-bandeja" data-k="${x}">${BANDEJAS[x].corto} <b>${org.por[x].length}</b></button>`).join('')}</div>
          <label class="ca-buscar"><i class="fas fa-magnifying-glass"></i><input type="search" placeholder="Buscar por persona o asunto" value="${esc(st.q)}" data-in="q"></label>
        </div>
        <p class="ca-lista__desc">${esc(b.desc)}${k === 'ARCHIVO' && lista.length ? ` · <button class="ca-link" data-a="archivar-lote">Archivar las ${lista.length}</button>` : ''}</p>
        ${lista.length ? `<ul class="ca-filas">${lista.map(fila).join('')}</ul>` : `<div class="ca-vacio"><i class="fas fa-${k === 'ACCION' ? 'champagne-glasses' : 'inbox'}"></i><strong>${k === 'ACCION' ? '¡Nada te toca ahora!' : 'Nada por aquí'}</strong><span>${k === 'ACCION' ? 'Todo lo que dependía de ti está hecho.' : ''}</span></div>`}
      </div>
      <aside class="ca-lectura" id="ca-lectura"></aside>
    </div>`
}

function fila(i){
  const nombre = i.contacto || '—'
  return `<li class="ca-fila ${i.noLeido ? 'is-nuevo' : ''} ${st.abierto === i.hiloId ? 'is-on' : ''} ${i.nivel === 'CRITICA' ? 'is-urgente' : ''}" data-a="abrir" data-h="${esc(i.hiloId)}" tabindex="0">
    <span class="ca-av" style="--av:${colorDeAvatar(nombre)}">${esc(inicialesDe(nombre))}</span>
    <div class="ca-fila__txt">
      <div class="ca-fila__l1"><strong>${esc(nombre)}</strong>${i.vip ? '<i class="fas fa-star ca-vip" title="VIP"></i>' : ''}${i.mensajes > 1 ? `<small class="ca-n">${i.mensajes}</small>` : ''}<time>${esc(cuando(i.correo.fecha))}</time></div>
      <div class="ca-fila__as">${esc(corto(i.correo.asunto, 90))}</div>
      <div class="ca-fila__mot">${i.necesitaSeguimiento ? `<span class="ca-chip ca-chip--alerta">Sin respuesta hace ${plural(i.diasEsperando, 'día')}</span>` : ''}${(i.etiquetas || []).slice(0, 3).map(t => `<span class="ca-chip">${esc(t)}</span>`).join('')}<span class="ca-mot">${esc(i.motivo || '')}</span></div>
    </div>
    <div class="ca-fila__acc">
      <button data-a="responder" data-h="${esc(i.hiloId)}" title="Responder (R)"><i class="fas fa-reply"></i></button>
      <button data-a="esperar" data-h="${esc(i.hiloId)}" data-d="3" title="Esperar 3 días (E)"><i class="fas fa-hourglass-half"></i></button>
      <button data-a="leer" data-h="${esc(i.hiloId)}" title="Leer luego (L)"><i class="fas fa-book-open"></i></button>
      <button data-a="hecho" data-h="${esc(i.hiloId)}" title="Hecho y archivar (A)"><i class="fas fa-check"></i></button>
    </div>
  </li>`
}

async function pintarLectura(){
  const box = $('#ca-lectura')
  if(!box) return
  const item = st.abierto && itemDe(st.abierto)
  if(!item){ box.innerHTML = st.vista === 'bandeja' ? '<div class="ca-lectura__vacia"><i class="fas fa-envelope-open"></i><span>Elige una conversación para leerla aquí.</span><small>Atajos: J/K para moverte, R responder, E esperar, L leer luego, A hecho.</small></div>' : ''; return }
  const hilo = st.hilos[item.hiloId]
  box.innerHTML = `
    <header class="ca-lectura__cab">
      <button class="ca-x" data-a="cerrar" title="Cerrar (Esc)"><i class="fas fa-xmark"></i></button>
      <h2>${esc(item.correo.asunto)}</h2>
      <div class="ca-lectura__meta"><span class="ca-chip ca-chip--${item.bandeja.toLowerCase()}">${esc(BANDEJAS[item.bandeja].label)}</span> ${esc(item.motivo || '')}</div>
      <div class="ca-fila-acc">
        <button class="ca-btn ca-btn--pri" data-a="responder" data-h="${esc(item.hiloId)}"><i class="fas fa-reply"></i> Responder</button>
        <button class="ca-btn" data-a="reenviar" data-h="${esc(item.hiloId)}"><i class="fas fa-share"></i> Reenviar</button>
        <span class="ca-menu"><button class="ca-btn" data-a="menu-esperar"><i class="fas fa-hourglass-half"></i> Esperar</button>
          <span class="ca-menu__lista">${[[1, 'Hasta mañana'], [3, '3 días'], [7, 'Una semana']].map(([d, n]) => `<button data-a="esperar" data-h="${esc(item.hiloId)}" data-d="${d}">${n}</button>`).join('')}</span></span>
        <button class="ca-btn" data-a="leer" data-h="${esc(item.hiloId)}"><i class="fas fa-book-open"></i> Leer luego</button>
        <button class="ca-btn" data-a="a-tarea" data-h="${esc(item.hiloId)}" title="Convertir en tarea (T)"><i class="fas fa-list-check"></i> Tarea</button>
        <button class="ca-btn ca-btn--ok" data-a="hecho" data-h="${esc(item.hiloId)}"><i class="fas fa-check"></i> Hecho</button>
        ${item.bandeja !== 'ACCION' ? `<button class="ca-btn" data-a="devolver" data-h="${esc(item.hiloId)}"><i class="fas fa-rotate-left"></i> A «Te toca»</button>` : ''}
        <span class="ca-menu ca-menu--der"><button class="ca-btn" data-a="menu-esperar" title="Más acciones"><i class="fas fa-ellipsis"></i> Más</button>
          <span class="ca-menu__lista">
            <button data-a="regla" data-h="${esc(item.hiloId)}"><i class="fas fa-bolt"></i> Crear regla con correos como este</button>
            <button data-a="corregir" data-h="${esc(item.hiloId)}"><i class="fas fa-graduation-cap"></i> Corregir al asistente</button>
            <button data-a="recordarme" data-h="${esc(item.hiloId)}"><i class="fas fa-bell"></i> Recuérdame esto…</button>
            ${st.estado.calendario ? `<button data-a="agendar" data-h="${esc(item.hiloId)}"><i class="fas fa-calendar-plus"></i> Agendar en Google Calendar</button>` : ''}
          </span></span>
      </div>
    </header>
    <div class="ca-mensajes">${hilo ? hilo.map(mensaje).join('') : '<div class="ca-cargando"><i class="fas fa-circle-notch fa-spin"></i> Abriendo la conversación…</div>'}</div>`
  box.querySelectorAll('iframe[data-html]').forEach(f => { f.srcdoc = decodeURIComponent(f.dataset.html) ; f.onload = () => { try{ f.style.height = Math.min(2400, f.contentDocument.body.scrollHeight + 24) + 'px' }catch(e){} } })
}

function mensaje(m, i, arr){
  const nombre = nombreDeRemitente(m.remitente), email = correoDeRemitente(m.remitente)
  const partes = partirCorreo(m.cuerpo, { nombre, email, fecha: m.fecha })
  const propio = partes[0] || { cuerpo: m.cuerpo, firma: '' }
  const ultimo = i === arr.length - 1
  const adj = (m.adjuntosDetalle || []).map(a => `<a class="ca-adj" href="${R.adjunto}/${encodeURIComponent(a.mensajeId)}/${encodeURIComponent(a.id)}?nombre=${encodeURIComponent(a.nombre)}"><i class="fas fa-paperclip"></i> ${esc(a.nombre)} <small>${Math.max(1, Math.round(a.tamano / 1024))} KB</small></a>`).join('')
  // El HTML original se muestra aislado (sin scripts ni acceso a EcoGestion).
  const html = m.html ? `<details class="ca-original"><summary>Ver el correo con su formato original</summary><iframe sandbox="" referrerpolicy="no-referrer" data-html="${encodeURIComponent('<base target="_blank"><meta http-equiv="Content-Security-Policy" content="script-src \'none\'">' + m.html)}"></iframe></details>` : ''
  return `<article class="ca-msj ${ultimo ? 'is-ultimo' : ''}">
    <header><span class="ca-av ca-av--s" style="--av:${colorDeAvatar(nombre)}">${esc(inicialesDe(nombre))}</span><div><strong>${esc(nombre)}</strong><small>${esc(email)}${m.destinatarios?.length ? ' → ' + esc(m.destinatarios.map(nombreDeRemitente).join(', ')) : ''}</small></div><time>${esc(new Date(m.fecha).toLocaleString('es-CO', { dateStyle: 'medium', timeStyle: 'short' }))}</time></header>
    <div class="ca-msj__cuerpo">${esc(propio.cuerpo).replace(/\n/g, '<br>')}</div>
    ${propio.firma ? `<div class="ca-msj__firma">${esc(propio.firma).replace(/\n/g, '<br>')}</div>` : ''}
    ${adj ? `<div class="ca-adjs">${adj}</div>` : ''}
    ${html}
  </article>`
}

async function abrir(hiloId){
  st.abierto = hiloId
  if(st.vista !== 'bandeja'){ const it = itemDe(hiloId); if(it) st.bandeja = it.bandeja; st.vista = 'bandeja' }
  pintar()
  const item = itemDe(hiloId)
  if(!st.hilos[hiloId]){
    try{ st.hilos[hiloId] = (await api('hilo', { sufijo: '/' + encodeURIComponent(hiloId) })).mensajes }
    catch(e){ aviso(e.message, 'error'); st.hilos[hiloId] = st.correos.filter(c => c.hiloId === hiloId) }
    if(st.abierto === hiloId) pintarLectura()
  }
  const noLeidos = idsDelHilo(hiloId).filter(id => (st.correos.find(c => c.id === id)?.etiquetas || []).includes('UNREAD'))
  if(noLeidos.length){
    st.correos.forEach(c => { if(noLeidos.includes(c.id)) c.etiquetas = c.etiquetas.filter(x => x !== 'UNREAD') })
    api('leido', { metodo: 'POST', cuerpo: { ids: noLeidos } }).catch(() => {})
    recalcular()
    if(item) $(`.ca-fila[data-h="${CSS.escape(hiloId)}"]`)?.classList.remove('is-nuevo')
  }
}

// ───────────────────────── Responder ─────────────────────────

function abrirResponder(item, { plantilla = null, texto = null, cuerpo = null } = {}){
  // Si tú escribiste de último, el mensaje va a quien le escribiste (recordatorio).
  const base = item.esMio ? { ...item.correo, remitente: item.correo.destinatarios?.[0] || item.otro?.remitente || '' } : item.correo
  const a = item.a
  const hilo = st.correos.filter(c => c.hiloId === item.hiloId).sort((x, y) => new Date(x.fecha) - new Date(y.fecha))
  const sesion = { nombre: st.estado.usuario.nombre, email: st.estado.cuenta }
  let sug = sugerirRespuesta(base, a, null, hilo, sesion, st.ent.estilo)
  let c = sug.cuerpo
  const pl = plantilla || (item.esMio ? plantillaSugerida(item, misPlantillas()) : null)
  if(cuerpo) c = cuerpo
  else if(texto){ c = `Hola ${(item.contacto || '').split(' ')[0]},\n\n${texto}\n\n${st.ent.estilo?.firma?.trim() || 'Saludos,\n' + sesion.nombre}` }
  else if(pl) c = rellenarPlantilla(pl.cuerpo, { correo: base, session: sesion, ent: st.ent, nombreDestino: item.contacto })
  const responderA = item.esMio ? '' : base.remitente
  const para = correoDeRemitente(base.responderA || responderA || base.remitente)
  modal(`
    <header class="ca-modal__cab"><h2><i class="fas fa-reply"></i> Responder</h2><button class="ca-x" data-cerrar><i class="fas fa-xmark"></i></button></header>
    <div class="ca-form">
      <label>Para<input data-f="para" value="${esc(para)}"></label>
      <label>Copia (opcional)<input data-f="cc" placeholder="correo@empresa.com, otro@empresa.com"></label>
      <label>Asunto<input data-f="asunto" value="${esc(sug.asunto)}"></label>
      <div class="ca-plantillas">${misPlantillas().map(p => `<button type="button" class="ca-chip ca-chip--btn" data-pl="${esc(p.id)}">${esc(p.nombre)}</button>`).join('')}</div>
      <label>Mensaje<textarea data-f="cuerpo" rows="12">${esc(c)}</textarea></label>
      ${st.estado.ia ? `<div class="ca-ia"><input data-f="instr" placeholder="✨ Pídele a la IA: «dile que sí, que lo envío el viernes»"><button type="button" class="ca-btn" data-ia><i class="fas fa-wand-magic-sparkles"></i> Redactar</button></div>` : ''}
      <p class="ca-error" data-error hidden></p>
    </div>
    <footer class="ca-modal__pie"><small>Se envía desde tu Gmail (${esc(st.estado.cuenta)}) en la misma conversación.</small><button class="ca-btn" data-cerrar>Cancelar</button><button class="ca-btn ca-btn--pri" data-enviar><i class="fas fa-paper-plane"></i> Enviar</button></footer>`,
  (m, cerrar) => {
    const f = n => m.querySelector(`[data-f="${n}"]`)
    m.querySelectorAll('[data-pl]').forEach(b => b.onclick = () => { const p = misPlantillas().find(x => x.id === b.dataset.pl); f('cuerpo').value = rellenarPlantilla(p.cuerpo, { correo: base, session: sesion, ent: st.ent, nombreDestino: item.contacto }) })
    const ia = m.querySelector('[data-ia]')
    if(ia) ia.onclick = async () => {
      ia.disabled = true; ia.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Redactando…'
      try{
        const r = await api('redactar', { metodo: 'POST', cuerpo: { hiloId: item.hiloId, instruccion: f('instr').value } })
        f('cuerpo').value = r.cuerpo
        if(r.nota) aviso('La IA dice: ' + r.nota, 'info')
      }catch(e){ aviso(e.message, 'error') }
      ia.disabled = false; ia.innerHTML = '<i class="fas fa-wand-magic-sparkles"></i> Redactar'
    }
    let confirmar = false
    const btn = m.querySelector('[data-enviar]'), err = m.querySelector('[data-error]')
    btn.onclick = async () => {
      const lista = v => v.split(/[,;\s]+/).map(x => x.trim()).filter(Boolean)
      const datos = { para: lista(f('para').value), cc: lista(f('cc').value), asunto: f('asunto').value.trim(), cuerpo: f('cuerpo').value.trim(), hiloId: item.hiloId, responderA: (item.esMio ? item.correo : base).id }
      if(!datos.para.length || !datos.asunto || !datos.cuerpo){ err.hidden = false; err.textContent = 'Falta el destinatario, el asunto o el mensaje.'; return }
      if(!confirmar){ confirmar = true; btn.innerHTML = '<i class="fas fa-paper-plane"></i> Confirmar envío'; btn.classList.add('is-confirmar'); err.hidden = false; err.textContent = `¿Enviar a ${datos.para.join(', ')}? Pulsa otra vez para confirmar.`; return }
      btn.disabled = true; btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Enviando…'
      try{
        await api('enviar', { metodo: 'POST', cuerpo: datos })
        cerrar()
        // Respondida: pasa a «Esperando» y vuelve sola si no te contestan.
        const dias = st.ent.rutinas?.diasSeguimiento || 3
        mover(item.hiloId, 'ESPERANDO', hoyMas(dias))
        enGmail(idsDelHilo(item.hiloId), { etiquetas: ['Esperando'], quitarEtiquetas: ['Leer luego'], archivar: true })
        recalcular(); pintar()
        aviso(`✉️ Enviado por tu Gmail · queda en «Esperando» ${plural(dias, 'día')}`, 'ok')
        setTimeout(() => sincronizar(true), 2500)
      }catch(e){ err.hidden = false; err.textContent = 'No se envió: ' + e.message; btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane"></i> Reintentar'; confirmar = true }
    }
  })
}

function abrirReenviar(item, para = ''){
  const base = item.esMio && item.otro ? item.otro : item.correo
  modal(`
    <header class="ca-modal__cab"><h2><i class="fas fa-share"></i> Reenviar</h2><button class="ca-x" data-cerrar><i class="fas fa-xmark"></i></button></header>
    <div class="ca-form">
      <p class="ca-nota"><i class="fas fa-paperclip"></i> Se reenvía «${esc(corto(base.asunto, 60))}» con su formato y todos sus adjuntos.</p>
      <label>Para<input data-f="para" value="${esc(para)}" placeholder="correo@empresa.com"></label>
      <label>Copia (opcional)<input data-f="cc"></label>
      <label>Tu nota<textarea data-f="nota" rows="5" placeholder="Hola, te reenvío esto para que lo gestiones…"></textarea></label>
      <label>Después
        <select data-f="despues"><option value="esperar">Esperar a que lo resuelva (te aviso en 3 días)</option><option value="hecho">Darlo por hecho y archivar</option><option value="nada">Dejarlo donde está</option></select></label>
      <p class="ca-error" data-error hidden></p>
    </div>
    <footer class="ca-modal__pie"><button class="ca-btn" data-cerrar>Cancelar</button><button class="ca-btn ca-btn--pri" data-enviar><i class="fas fa-share"></i> Reenviar</button></footer>`,
  (m, cerrar) => {
    const f = n => m.querySelector(`[data-f="${n}"]`)
    const btn = m.querySelector('[data-enviar]'), err = m.querySelector('[data-error]')
    btn.onclick = async () => {
      const lista = v => v.split(/[,;\s]+/).map(x => x.trim()).filter(Boolean)
      const datos = { mensajeId: base.id, para: lista(f('para').value), cc: lista(f('cc').value), nota: f('nota').value }
      if(!datos.para.length){ err.hidden = false; err.textContent = 'Escribe a quién se lo reenvías.'; return }
      btn.disabled = true; btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Reenviando…'
      try{
        const r = await api('reenviar', { metodo: 'POST', cuerpo: datos })
        cerrar()
        const despues = f('despues').value
        if(despues === 'esperar'){ mover(item.hiloId, 'ESPERANDO', hoyMas(3), { delegadoA: datos.para[0], delegadoEmail: datos.para[0] }); enGmail(idsDelHilo(item.hiloId), { etiquetas: ['Esperando'], quitarEtiquetas: ['Leer luego'], archivar: true }) }
        else if(despues === 'hecho') decidir.hecho(item)
        recalcular(); pintar()
        aviso(`↪ Reenviado a ${datos.para.join(', ')}${r.adjuntos ? ` con ${plural(r.adjuntos, 'adjunto')}` : ''}`, 'ok')
      }catch(e){ err.hidden = false; err.textContent = 'No se reenvió: ' + e.message; btn.disabled = false; btn.innerHTML = '<i class="fas fa-share"></i> Reintentar' }
    }
  })
}

function modal(html, montar){
  const fondo = document.createElement('div')
  fondo.className = 'ca-modal'
  fondo.innerHTML = `<div class="ca-modal__caja" role="dialog" aria-modal="true">${html}</div>`
  raiz.appendChild(fondo)
  const cerrar = () => { fondo.remove(); document.removeEventListener('keydown', esc1) }
  const esc1 = e => { if(e.key === 'Escape') cerrar() }
  document.addEventListener('keydown', esc1)
  fondo.addEventListener('click', e => { if(e.target === fondo || e.target.closest('[data-cerrar]')) cerrar() })
  montar(fondo, cerrar)
  setTimeout(() => fondo.querySelector('textarea, input')?.focus(), 30)
}

// ───────────────────────── Mi asistente (lo que le enseñas) ─────────────────────────

function vistaAsistente(){
  const e = st.ent
  const tags = (k, ph) => `<div class="ca-tags" data-tags="${k}">${(e.reglas[k] || []).map((v, i) => `<span class="ca-tag">${esc(v)}<button data-a="quitar-tag" data-k="${k}" data-i="${i}" title="Quitar">×</button></span>`).join('')}<input placeholder="${esc(ph)}" data-tag-in="${k}"></div>`
  return `
    <div class="ca-config">
      <section class="ca-sec">
        <h2>Tu rol</h2><p>Elige el que más se parece a tu trabajo: carga palabras clave, etiquetas, reglas, plantillas y horarios. Nunca borra lo tuyo.</p>
        <div class="ca-roles">${PERFILES_ROL.map(r => `<button class="ca-rol ${e.rol === r.k ? 'is-on' : ''}" data-a="rol" data-k="${r.k}" style="--r:${r.color}"><span>${r.emoji}</span><strong>${esc(r.nombre)}</strong><small>${esc(r.resumen)}</small></button>`).join('')}</div>
      </section>
      <section class="ca-sec ca-grid2">
        <div><h2>Quién eres</h2>
          <label>Cargo<input data-ent="perfil.cargo" value="${esc(e.perfil.cargo)}"></label>
          <label>Área<input data-ent="perfil.area" value="${esc(e.perfil.area)}"></label>
          <label>Qué es importante para ti<textarea data-ent="perfil.importante" rows="3">${esc(e.perfil.importante)}</textarea></label></div>
        <div><h2>Cómo escribes</h2>
          <label>Trato<select data-ent="estilo.idioma"><option value="tú" ${e.estilo.idioma !== 'usted' ? 'selected' : ''}>Tú</option><option value="usted" ${e.estilo.idioma === 'usted' ? 'selected' : ''}>Usted</option></select></label>
          <label>Tono<select data-ent="estilo.tono">${['cordial', 'formal', 'directo'].map(t => `<option ${e.estilo.tono === t ? 'selected' : ''}>${t}</option>`).join('')}</select></label>
          <label>Tu firma<textarea data-ent="estilo.firma" rows="3" placeholder="Saludos,&#10;Tu nombre · Cargo">${esc(e.estilo.firma)}</textarea></label></div>
      </section>
      <section class="ca-sec">
        <h2>Tus reglas</h2><p>Escribe y pulsa Enter. Sirven un correo, un dominio (@cliente.com) o una palabra.</p>
        <label class="ca-lbl"><i class="fas fa-star" style="color:#d4a017"></i> Siempre importantes (VIP)</label>${tags('vip', 'gerente@empresa.com, @cliente.com…')}
        <label class="ca-lbl"><i class="fas fa-key"></i> Temas importantes</label>${tags('palabrasClave', 'aprobación, factura, contrato…')}
        <label class="ca-lbl"><i class="fas fa-eye-slash"></i> Ignorar (van a «Para archivar»)</label>${tags('ignorar', 'newsletter, noreply@…')}
      </section>
      <section class="ca-sec">
        <h2>Tus etiquetas</h2><p>Nombre y palabras que la identifican. El asistente las pone sola y también en Gmail («Mi Asistente/Nómina»).</p>
        <div class="ca-etqs">${(e.etiquetas || []).map((t, i) => `<div class="ca-etq"><input value="${esc(t.nombre)}" data-etq="${i}" data-c="nombre" placeholder="Nombre"><input value="${esc(t.descripcion || '')}" data-etq="${i}" data-c="descripcion" placeholder="palabras, separadas, por comas"><button class="ca-x" data-a="quitar-etq" data-i="${i}"><i class="fas fa-trash"></i></button></div>`).join('')}</div>
        <button class="ca-btn" data-a="nueva-etq"><i class="fas fa-plus"></i> Nueva etiqueta</button>
      </section>
      <section class="ca-sec ca-grid2">
        <div><h2>Cuánto te ayuda</h2>
          ${NIVELES.map(n => `<label class="ca-radio"><input type="radio" name="nivel" value="${n.k}" ${st.config.intervencion === n.k ? 'checked' : ''} data-cfg="intervencion"><span><b>${n.n}</b> — ${n.d}</span></label>`).join('')}
          <label>Horario: termina a las<input type="time" data-cfg="horarioFin" value="${esc(st.config.horarioFin)}"></label>
          <label>Si no te responden, recordarte a los<select data-ent="rutinas.diasSeguimiento">${[2, 3, 5, 7].map(d => `<option value="${d}" ${(e.rutinas.diasSeguimiento || 3) == d ? 'selected' : ''}>${d} días</option>`).join('')}</select></label></div>
        <div><h2>Instrucciones para la IA</h2>
          <label>Lo que quieras que tenga en cuenta<textarea data-ent="instrucciones" rows="6" placeholder="Si un proveedor manda factura, recuérdame revisarla. Los de bodega siempre son urgentes…">${esc(e.instrucciones)}</textarea></label></div>
      </section>
      <section class="ca-sec">
        <h2>Reglas automáticas</h2><p>Se crean desde un correo con <b>Más → Crear regla</b> o pidiéndoselo al chat («todos los correos de facturación muévelos a Facturas»).</p>
        ${(e.reglasAvanzadas || []).length ? `<ul class="ca-reglas">${e.reglasAvanzadas.map((r, i) => { const n = org.items.filter(x => cumpleCondicion(x, r)).length; return `<li class="${r.activa === false ? 'is-off' : ''}">
          <label class="ca-switch" title="Activar o pausar"><input type="checkbox" data-regla-on="${i}" ${r.activa === false ? '' : 'checked'}><span></span></label>
          <span class="ca-reglas__txt">Si ${r.campo === 'de' ? 'viene de' : r.campo === 'asunto' ? 'el asunto dice' : 'menciona'} <b>«${esc(r.contiene)}»</b> → <b>${esc(r.bandeja ? (BANDEJAS[r.bandeja]?.label || r.bandeja) : 'Solo etiquetar')}</b>${r.etiqueta ? ` <span class="ca-chip">${esc(r.etiqueta)}</span>` : ''}<small>${n ? `coincide con ${plural(n, 'conversación', 'conversaciones')} ahora` : 'ninguna conversación actual coincide'}</small></span>
          <button class="ca-x" data-a="quitar-regla" data-i="${i}" title="Eliminar regla"><i class="fas fa-trash"></i></button></li>` }).join('')}</ul>` : '<p class="ca-muted">Aún no tienes reglas automáticas.</p>'}
      </section>
      <section class="ca-sec ca-grid2">
        <div><h2>Avisos</h2>
          <p>Te aviso con la campana de OpForce (arriba a la derecha, en cualquier pantalla) y, si quieres, con notificaciones de escritorio.</p>
          <label>Correos nuevos<select data-cfg="avisosCorreo">${[['importantes', 'Solo los importantes (VIP, temas clave, urgentes)'], ['todos', 'Todos los correos nuevos de tu bandeja'], ['ninguno', 'No avisarme de correos nuevos']].map(([k, n]) => `<option value="${k}" ${st.config.avisosCorreo === k ? 'selected' : ''}>${n}</option>`).join('')}</select></label>
          <p class="ca-muted" style="margin-top:8px">Siempre te aviso de urgentes, tareas que vencen, recordatorios y reuniones próximas.</p>
          ${estadoNotificaciones()}
        </div>
        <div><h2>Google Calendar</h2>
          ${st.estado.calendario ? '<p><i class="fas fa-circle-check" style="color:var(--ca-ok)"></i> Conectado. Ves tu agenda en la pestaña Calendario y puedes enviarle tareas, recordatorios y eventos.</p>'
            : `<p>No está conectado. Conéctalo para ver tus reuniones junto a tus tareas y recordatorios.</p><a class="ca-btn ca-btn--pri" href="${R.conectar}"><i class="fab fa-google"></i> Conectar Google Calendar</a>`}
        </div>
      </section>
      <section class="ca-sec">
        <h2>Lo que tu asistente recuerda</h2>
        ${st.memoria.length ? `<ul class="ca-memoria">${st.memoria.map((m, i) => `<li>${esc(m.texto || m)} <small>${esc(m.fecha || '')}</small><button class="ca-x" data-a="olvidar" data-i="${i}" title="Olvidar"><i class="fas fa-xmark"></i></button></li>`).join('')}</ul>` : '<p class="ca-muted">Aún nada. Cuéntale cosas en el chat: «Juan es el contacto de compras».</p>'}
      </section>
      <section class="ca-sec ca-sec--peligro">
        <h2>Tu cuenta de Gmail</h2><p>Conectada: <b>${esc(st.estado.cuenta)}</b>. Si la desconectas, OpForce deja de leerla de inmediato; lo que le enseñaste a tu asistente se conserva.</p>
        <form method="POST" action="${R.desconectar}" onsubmit="return confirm('¿Desconectar tu Gmail de OpForce?')"><input type="hidden" name="_token" value="${esc(CSRF)}"><button class="ca-btn ca-btn--peligro"><i class="fas fa-power-off"></i> Desconectar mi Gmail</button></form>
      </section>
    </div>`
}

function ponerRuta(obj, ruta, valor){ const p = ruta.split('.'); let o = obj; while(p.length > 1){ const k = p.shift(); o = o[k] || (o[k] = {}) } o[p[0]] = valor }

// ───────────────────────── Chat del asistente ─────────────────────────

function pintarChat(){
  const box = $('#ca-chat')
  box.hidden = !st.chat.abierto
  if(!st.chat.abierto) return
  if(!st.chat.mensajes.length) st.chat.mensajes.push({ de: 'asistente', texto: `${mente?.titular || 'Hola.'}\n\nPuedes pedirme cosas como «¿qué hago ahora?», «archiva lo de Juan», «responde a Laura que sí», «espera lo de Mónica 3 días» o «muéstrame lo de nómina».` })
  box.innerHTML = `
    <header><span class="ca-orbe ca-orbe--s" style="--o:${ANIMO[mente?.animo || 'zen'][1]}"><i class="fas fa-wand-magic-sparkles"></i></span><strong>Tu asistente</strong>${st.estado.ia ? '<small>con IA</small>' : '<small>sin IA</small>'}<button class="ca-x" data-a="chat"><i class="fas fa-xmark"></i></button></header>
    <div class="ca-chat__msjs">${st.chat.mensajes.map((m, i) => `<div class="ca-burbuja ca-burbuja--${m.de}">${esc(m.texto).replace(/\n/g, '<br>')}${(m.acciones || []).length ? `<div class="ca-chat__acc">${m.acciones.map((a, j) => `<button class="ca-btn ${j === 0 ? 'ca-btn--pri' : ''}" data-a="chat-accion" data-m="${i}" data-j="${j}" ${a.hecha ? 'disabled' : ''}>${a.hecha ? '✓ ' : ''}${esc(a.descripcion)}</button>`).join('')}</div>` : ''}</div>`).join('')}${st.chat.pensando ? '<div class="ca-burbuja ca-burbuja--asistente ca-escribiendo"><span></span><span></span><span></span></div>' : ''}</div>
    <form class="ca-chat__in" data-chat><input placeholder="Escríbele a tu asistente…" autocomplete="off" maxlength="2000"><button class="ca-btn ca-btn--pri"><i class="fas fa-paper-plane"></i></button></form>`
  const msjs = box.querySelector('.ca-chat__msjs'); msjs.scrollTop = msjs.scrollHeight
  box.querySelector('[data-chat] input').focus()
}

async function enviarChat(texto){
  st.chat.mensajes.push({ de: 'usuario', texto })
  // 0) Recordatorios y tareas sueltas («recuérdame el viernes llamar a Juan», «anota una tarea: …»)
  const q = norm(texto)
  if(/^(recuerdame|recordarme|recuerda(me)? que|avisame|haz(me)? un recordatorio|crea(r)? un recordatorio|pon(me)? un recordatorio|no me dejes olvidar)\b/.test(q) && !/^(recuerdame|avisame)\s+(lo|los|el correo|la conversacion)\s+de\b/.test(q)){
    const p = parsearFecha(texto)
    const txt = cap(p.resto.replace(/^(recu[eé]rdame|recordarme|recu[eé]rda(me)?\s+que|av[ií]same|ha[zs](me)?\s+un\s+recordatorio|crea(r)?\s+un\s+recordatorio|pon(me)?\s+un\s+recordatorio|no\s+me\s+dejes\s+olvidar)\s*(para\s+|de\s+|que\s+)?/i, '')) || 'Recordatorio'
    const r = crearRecordatorio({ texto: txt, fecha: p.fecha || hoyMas(1), hora: p.hora })
    st.chat.mensajes.push({ de: 'asistente', texto: `Anotado ✅ Te lo recuerdo ${diaBonito(r.fecha)}${r.hora ? ' a las ' + r.hora : ''}: «${r.texto}».${p.fecha ? '' : '\n(No me dijiste cuándo; lo puse para mañana.)'}\nTe aviso con la campana de OpForce.`,
      acciones: st.estado.calendario ? [{ tipo: 'z_rec_cal', id: r.id, descripcion: 'Ponerlo también en Google Calendar' }] : [] })
    return pintarChat()
  }
  if(/^(anota|agrega|crea(r)?|nueva|haz(me)?|pon(me)?)\s+(una\s+)?tarea\b/.test(q) && !/\b(lo de|los de|correo|conversacion)\b/.test(q)){
    const p = parsearFecha(texto)
    const titulo = cap(p.resto.replace(/^(anota|agrega|crea(r)?|nueva|ha[zs](me)?|pon(me)?)\s+(una\s+)?tarea\s*(:|para|de|que)?\s*/i, '')) || 'Nueva tarea'
    const t = crearTarea({ titulo, fechaLimite: p.fecha || hoyMas(3) })
    st.chat.mensajes.push({ de: 'asistente', texto: `Listo ✅ Tarea «${t.titulo}» para el ${diaBonito(t.fechaLimite)}. La ves en la pestaña Tareas y en el calendario.`, acciones: [{ tipo: 'z_ir', tab: 'procesos', descripcion: 'Ver mis tareas' }] })
    return pintarChat()
  }
  // 1) Órdenes que entiende sin IA ("archiva lo de Juan"…)
  const orden = interpretarOrden(texto, { organizado: org })
  if(orden){
    st.chat.mensajes.push({ de: 'asistente', texto: orden.texto, acciones: orden.acciones })
    pintarChat()
    const auto = orden.acciones.find(a => a.auto)
    if(auto) setTimeout(() => ejecutarOrden(auto), 300)
    return
  }
  // 2) Preguntas típicas, al instante
  const local = responderLocal(texto, mente, org)
  if(local || !st.estado.ia){
    st.chat.mensajes.push({ de: 'asistente', texto: local || 'No te entendí del todo. Prueba con «¿qué hago ahora?», «archiva lo de…», «responde a… que…». (La IA no está configurada.)' })
    return pintarChat()
  }
  // 3) Lo abierto va a Gemini, con el contexto de tu bandeja
  st.chat.pensando = true; pintarChat()
  try{
    const contexto = {
      bandeja: org.items.slice(0, 60).map(i => ({ hiloId: i.hiloId, bandeja: BANDEJAS[i.bandeja].label, asunto: i.correo.asunto, contacto: i.contacto, contactoEmail: i.contactoEmail, motivo: i.motivo, prioridad: i.nivel, diasEsperando: i.diasEsperando || undefined, fecha: i.correo.fecha, extracto: String(i.correo.cuerpo || '').slice(0, 300) })),
      conteo: mente?.conteo,
      hoy: fechaLocalISO(),
      calendarioConectado: !!st.estado.calendario,
      tareas: tareasAbiertas().slice(0, 40).map(t => ({ titulo: t.titulo, vence: t.fechaLimite, prioridad: t.prioridad, estado: t.estado, deCorreo: t.asunto || undefined })),
      recordatorios: st.recordatorios.filter(r => !r.hecho).slice(0, 30).map(r => ({ texto: r.texto, fecha: r.fecha, hora: r.hora || undefined })),
      agenda: eventosAgenda({ todos: true }).filter(e => e.tipo === 'reunion' && e.fecha >= fechaLocalISO() && e.fecha <= hoyMas(7)).slice(0, 30).map(e => ({ titulo: e.titulo, fecha: e.fecha, hora: e.hora })),
    }
    const r = await api('chat', { metodo: 'POST', cuerpo: { mensajes: st.chat.mensajes.slice(-16).map(m => ({ de: m.de, texto: m.texto })), contexto } })
    st.chat.mensajes.push({ de: 'asistente', texto: r.respuesta, acciones: (r.acciones || []).map(a => ({ ...a, tipo: 'ia_' + a.tipo })) })
    if(r.recordar?.length || r.olvidar?.length){
      st.memoria = st.memoria.filter(m => !(r.olvidar || []).includes(m.texto))
      for(const t of r.recordar || []) if(!st.memoria.some(m => m.texto === t)) st.memoria.push({ texto: t, fecha: fechaLocalISO() })
      st.memoria = st.memoria.slice(-80); guardar({ memoria: st.memoria })
    }
  }catch(e){ st.chat.mensajes.push({ de: 'asistente', texto: '⚠️ ' + e.message }) }
  st.chat.pensando = false; pintarChat()
}

function ejecutarOrden(a){
  const item = a.hiloId ? itemDe(a.hiloId) : null
  switch(a.tipo){
    case 'z_enfoque': empezarEnfoque(); break
    case 'z_ir': st.vista = ({ inbox: 'bandeja', dashboard: 'hoy', configuracion: 'asistente', calendario: 'calendario', seguimientos: 'calendario', procesos: 'tareas', estadisticas: 'estadisticas', contactos: 'estadisticas' })[a.tab] || st.vista; if(a.bandeja) st.bandeja = a.bandeja; if(a.q) st.q = a.q; st.abierto = null; pintar(); break
    case 'z_tarea': if(item) convertirEnTarea(item); break
    case 'z_regla': if(item) abrirRegla(item, a.destino ? { etiqueta: cap(a.destino).slice(0, 40) } : {}); break
    case 'z_rec_cal': { const r = st.recordatorios.find(x => x.id === a.id); if(r) recordatorioACalendario(r); break }
    case 'ia_crear_recordatorio': { const r = crearRecordatorio({ texto: a.texto || a.descripcion, fecha: /^\d{4}-\d{2}-\d{2}$/.test(a.fecha || '') ? a.fecha : hoyMas(1), hora: /^\d{2}:\d{2}$/.test(a.hora || '') ? a.hora : null, hiloId: a.hiloId || null }); aviso(`🔔 Te lo recuerdo ${diaBonito(r.fecha)}${r.hora ? ' a las ' + r.hora : ''}`, 'ok'); break }
    case 'ia_crear_tarea': { const base = { titulo: a.titulo || a.descripcion, fechaLimite: /^\d{4}-\d{2}-\d{2}$/.test(a.fecha || '') ? a.fecha : hoyMas(3) }; if(item) convertirEnTarea(item, base); else abrirTarea(null, base); break }
    case 'ia_agendar': abrirEvento({ titulo: a.titulo || a.descripcion, fecha: a.fecha, hora: a.hora }); break
    case 'z_responder': case 'ia_redactar_respuesta': if(item) abrirResponder(item, { texto: a.mensaje || null, cuerpo: a.cuerpo || null }); break
    case 'z_seguimiento': if(item) abrirResponder(item, { plantilla: misPlantillas().find(p => p.id === 'seguimiento') }); break
    case 'z_hecho': case 'ia_marcar_hecho': if(item) decidir.hecho(item); break
    case 'z_esperar': case 'ia_esperar': if(item) decidir.esperar(item, a.dias || 2); break
    case 'z_leer': case 'ia_leer_luego': if(item) decidir.leer(item); break
    case 'z_reenviar': if(item) abrirReenviar(item, a.para || ''); break
    case 'ia_agregar_regla': agregarRegla(a.reglaTipo, a.valor); aviso('Regla guardada en «Mi asistente»', 'ok'); break
    default: aviso('Eso aún no lo sé hacer aquí.', 'info')
  }
}

// ───────────────────────── Fechas ─────────────────────────

const sumarDias = (f, n) => { const d = new Date(f + 'T12:00'); d.setDate(d.getDate() + n); return fechaLocalISO(d) }
const fechaCorta = f => new Date(f + 'T12:00').toLocaleDateString('es-CO', { day: 'numeric', month: 'short' })
const nuevoId = p => `${p}-${Date.now().toString(36)}${Math.random().toString(36).slice(2, 6)}`
function chipVence(f){
  if(!f) return ''
  const hoy = fechaLocalISO()
  const [cls, txt] = f < hoy ? ['ca-chip--mal', `Venció ${fechaCorta(f)}`] : f === hoy ? ['ca-chip--alerta', 'Vence hoy'] : f === hoyMas(1) ? ['', 'Vence mañana'] : ['', `Vence ${fechaCorta(f)}`]
  return `<span class="ca-chip ${cls}"><i class="fas fa-calendar-day"></i> ${txt}</span>`
}

// ───────────────────────── Tareas ─────────────────────────

const ESTADOS_TAREA = [['PENDIENTE', 'Por hacer', 'fa-circle-dot'], ['EN_CURSO', 'En curso', 'fa-person-running'], ['COMPLETADO', 'Hechas', 'fa-circle-check']]
const PRIORIDADES = [['CRITICA', 'Urgente'], ['ALTA', 'Alta'], ['MEDIA', 'Media'], ['BAJA', 'Baja']]
const guardarTareas = () => guardar({ tareas: st.tareas })
const tareaDe = id => st.tareas.find(t => t.id === id)
const tareasAbiertas = () => st.tareas.filter(t => t.estado !== 'COMPLETADO')
const ordenTareas = (a, b) => (PRIORIDADES.findIndex(p => p[0] === a.prioridad) - PRIORIDADES.findIndex(p => p[0] === b.prioridad)) || String(a.fechaLimite || '9999').localeCompare(String(b.fechaLimite || '9999'))

function crearTarea(d){
  const t = { id: nuevoId('t'), titulo: 'Nueva tarea', descripcion: '', prioridad: 'MEDIA', fechaLimite: hoyMas(3), estado: 'PENDIENTE', subtareas: [], creada: new Date().toISOString(), ...d }
  st.tareas.unshift(t)
  st.tareas = st.tareas.slice(0, 500)
  guardarTareas(); recalcular(); pintar()
  return t
}

function completarTarea(t, silencioso = false){
  const antes = { estado: t.estado, completada: t.completada }
  t.estado = 'COMPLETADO'; t.completada = fechaLocalISO(); contar()
  if(t.hiloId) enGmail(idsDelHilo(t.hiloId), { etiquetas: ['Hecho'], quitarEtiquetas: ['Tareas'], archivar: true })
  guardarTareas(); guardarEstados(); recalcular(); pintar()
  if(!silencioso) aviso(`✓ Tarea lista: «${corto(t.titulo, 40)}»`, 'ok', () => { Object.assign(t, antes); guardarTareas(); recalcular(); pintar() })
}

function moverTarea(id, estado){
  const t = tareaDe(id)
  if(!t || t.estado === estado) return
  if(estado === 'COMPLETADO') return completarTarea(t)
  t.estado = estado; delete t.completada
  guardarTareas(); recalcular(); pintar()
}

// Un correo se vuelve tarea: sale de la bandeja (etiqueta «Mi Asistente/Tareas» en Gmail).
function convertirEnTarea(item, base = {}){
  const prioridad = item.nivel === 'CRITICA' ? 'CRITICA' : item.nivel === 'ALTA' ? 'ALTA' : 'MEDIA'
  abrirTarea(null, {
    titulo: corto(item.correo.asunto, 140), prioridad,
    descripcion: `${item.contacto}${item.contactoEmail ? ` <${item.contactoEmail}>` : ''}: ${String(item.correo.extracto || item.correo.cuerpo || '').replace(/\s+/g, ' ').slice(0, 400)}`,
    fechaLimite: item.fechaLimite && item.fechaLimite >= fechaLocalISO() ? item.fechaLimite : hoyMas(item.nivel === 'CRITICA' ? 0 : 3),
    hiloId: item.hiloId, contacto: item.contacto, asunto: item.correo.asunto, ...base,
  })
}

function vistaTareas(){
  const q = norm(st.qTareas)
  const hace14 = hoyMas(-14)
  const lista = st.tareas.filter(t => !q || norm(`${t.titulo} ${t.descripcion || ''} ${t.contacto || ''}`).includes(q))
  const col = k => lista.filter(t => t.estado === k && (k !== 'COMPLETADO' || (t.completada || '') >= hace14)).sort(k === 'COMPLETADO' ? (a, b) => String(b.completada).localeCompare(String(a.completada)) : ordenTareas)
  const vencidas = tareasAbiertas().filter(t => t.fechaLimite && t.fechaLimite < fechaLocalISO()).length
  return `
    <div class="ca-seccab">
      <div><h2>Tus tareas</h2><p class="ca-muted">Lo que sale de tus correos y lo que agregas tú.${vencidas ? ` <b class="ca-txt-mal">${plural(vencidas, 'vencida', 'vencidas')}</b>.` : ''} Arrástralas entre columnas.</p></div>
      <label class="ca-buscar"><i class="fas fa-magnifying-glass"></i><input type="search" placeholder="Buscar tarea" value="${esc(st.qTareas)}" data-in="qt"></label>
      <button class="ca-btn ca-btn--pri" data-a="nueva-tarea"><i class="fas fa-plus"></i> Nueva tarea</button>
    </div>
    <div class="ca-kanban">${ESTADOS_TAREA.map(([k, n, i]) => { const l = col(k); return `<section class="ca-col ca-col--${k.toLowerCase()}">
      <header><i class="fas ${i}"></i> ${n} <b>${l.length}</b></header>
      <div class="ca-col__lista" data-drop="${k}">${l.map(tarjetaTarea).join('') || `<p class="ca-col__vacia">${k === 'COMPLETADO' ? 'Lo que completes aparece aquí (14 días).' : k === 'EN_CURSO' ? 'Arrastra aquí lo que estás haciendo.' : 'Nada pendiente. 🎉'}</p>`}</div>
    </section>` }).join('')}</div>`
}

function tarjetaTarea(t){
  const sub = t.subtareas || [], hechas = sub.filter(x => x.done).length
  return `<article class="ca-tarea ca-tarea--${(t.prioridad || 'MEDIA').toLowerCase()} ${t.estado === 'COMPLETADO' ? 'is-hecha' : ''}" draggable="true" data-tarea="${esc(t.id)}" data-a="tarea" data-id="${esc(t.id)}" tabindex="0">
    <strong>${esc(t.titulo)}</strong>
    <div class="ca-tarea__meta">
      ${t.prioridad === 'CRITICA' ? '<span class="ca-chip ca-chip--mal">Urgente</span>' : t.prioridad === 'ALTA' ? '<span class="ca-chip ca-chip--alerta">Alta</span>' : ''}
      ${t.estado !== 'COMPLETADO' ? chipVence(t.fechaLimite) : `<span class="ca-chip">Hecha ${fechaCorta(t.completada || fechaLocalISO())}</span>`}
      ${sub.length ? `<span class="ca-chip"><i class="fas fa-list-check"></i> ${hechas}/${sub.length}</span>` : ''}
      ${t.hiloId ? `<span class="ca-chip" title="Viene de un correo"><i class="fas fa-envelope"></i> ${esc(corto(t.contacto || 'correo', 22))}</span>` : ''}
      ${t.gcalEventId ? '<span class="ca-chip" title="Está en tu Google Calendar"><i class="fas fa-calendar-check"></i></span>' : ''}
    </div>
    ${t.estado !== 'COMPLETADO' ? `<button class="ca-tarea__ok" data-a="tarea-lista" data-id="${esc(t.id)}" title="Marcar como hecha"><i class="fas fa-check"></i></button>` : ''}
  </article>`
}

function abrirTarea(t = null, base = {}){
  const nueva = !t
  const d = t ? structuredClone(t) : { id: nuevoId('t'), titulo: '', descripcion: '', prioridad: 'MEDIA', fechaLimite: hoyMas(3), estado: 'PENDIENTE', subtareas: [], creada: new Date().toISOString(), ...base }
  d.subtareas = d.subtareas || []
  const item = d.hiloId ? itemDe(d.hiloId) : null
  modal(`
    <header class="ca-modal__cab"><h2><i class="fas fa-list-check"></i> ${nueva ? (d.hiloId ? 'Convertir en tarea' : 'Nueva tarea') : 'Tarea'}</h2><button class="ca-x" data-cerrar><i class="fas fa-xmark"></i></button></header>
    <div class="ca-form">
      ${d.hiloId ? `<p class="ca-nota"><i class="fas fa-envelope"></i> <span>Viene del correo «${esc(corto(d.asunto || '', 70))}» de ${esc(d.contacto || '')}.${nueva ? ' Sale de tu bandeja y queda con la etiqueta «Tareas» en Gmail.' : ''}${!nueva && (item || st.correos.some(c => c.hiloId === d.hiloId)) ? ' <button type="button" class="ca-link" data-ver-correo>Ver el correo</button>' : ''}</span></p>` : ''}
      <label>Qué hay que hacer<input data-f="titulo" value="${esc(d.titulo)}" placeholder="Ej.: Revisar contrato con el proveedor" maxlength="200"></label>
      <label>Detalle (opcional)<textarea data-f="descripcion" rows="3">${esc(d.descripcion || '')}</textarea></label>
      <div class="ca-grid3">
        <label>Prioridad<select data-f="prioridad">${PRIORIDADES.map(([k, n]) => `<option value="${k}" ${d.prioridad === k ? 'selected' : ''}>${n}</option>`).join('')}</select></label>
        <label>Vence<input type="date" data-f="fecha" value="${esc(d.fechaLimite || '')}"></label>
        <label>Estado<select data-f="estado">${ESTADOS_TAREA.map(([k, n]) => `<option value="${k}" ${d.estado === k ? 'selected' : ''}>${n}</option>`).join('')}</select></label>
      </div>
      <div><span class="ca-lbl2">Pasos (subtareas)</span><div class="ca-subs" data-subs></div>
        <button type="button" class="ca-btn" data-sub-mas><i class="fas fa-plus"></i> Agregar paso</button></div>
      ${st.estado.calendario ? (d.gcalEventId
        ? `<p class="ca-nota"><i class="fas fa-calendar-check"></i> <span>Está en tu Google Calendar.${d.gcalEnlace ? ` <a class="ca-link" href="${esc(d.gcalEnlace)}" target="_blank" rel="noopener">Abrir</a>` : ''}</span></p>`
        : `<div class="ca-ia"><span>Recordármelo en Google Calendar a las</span><input type="time" data-f="hora" value="09:00" style="max-width:120px"><label class="ca-check"><input type="checkbox" data-f="gcal"> Sí</label></div>`) : ''}
      <p class="ca-error" data-error hidden></p>
    </div>
    <footer class="ca-modal__pie">${!nueva ? '<button class="ca-btn ca-btn--peligro" data-borrar><i class="fas fa-trash"></i> Eliminar</button>' : ''}<span class="ca-sep"></span><button class="ca-btn" data-cerrar>Cancelar</button><button class="ca-btn ca-btn--pri" data-guardar><i class="fas fa-check"></i> ${nueva ? 'Crear tarea' : 'Guardar'}</button></footer>`,
  (m, cerrar) => {
    const f = n => m.querySelector(`[data-f="${n}"]`)
    const subs = m.querySelector('[data-subs]')
    const leerSubs = () => { d.subtareas = [...subs.querySelectorAll('.ca-sub')].map(x => ({ t: x.querySelector('input[type=text]').value.trim(), done: x.querySelector('input[type=checkbox]').checked })) }
    const pintarSubs = () => {
      subs.innerHTML = d.subtareas.map((x, i) => `<div class="ca-sub"><input type="checkbox" ${x.done ? 'checked' : ''}><input type="text" value="${esc(x.t || x.titulo || '')}" placeholder="Paso ${i + 1}"><button type="button" class="ca-x" data-sub-x="${i}"><i class="fas fa-xmark"></i></button></div>`).join('')
      subs.querySelectorAll('[data-sub-x]').forEach(b => b.onclick = () => { leerSubs(); d.subtareas.splice(Number(b.dataset.subX), 1); pintarSubs() })
    }
    pintarSubs()
    m.querySelector('[data-sub-mas]').onclick = () => { leerSubs(); d.subtareas.push({ t: '', done: false }); pintarSubs(); subs.querySelector('.ca-sub:last-child input[type=text]').focus() }
    m.querySelector('[data-ver-correo]')?.addEventListener('click', () => { cerrar(); verCorreoDe(d.hiloId) })
    m.querySelector('[data-borrar]')?.addEventListener('click', () => {
      if(!confirm('¿Eliminar esta tarea?')) return
      st.tareas = st.tareas.filter(x => x.id !== d.id)
      if(d.hiloId && d.estado !== 'COMPLETADO'){ soltar(d.hiloId); enGmail(idsDelHilo(d.hiloId), { quitarEtiquetas: ['Tareas'], archivar: false, restaurar: true }) }
      guardarTareas(); recalcular(); pintar(); cerrar()
      aviso(d.hiloId ? 'Tarea eliminada · el correo vuelve a tu bandeja' : 'Tarea eliminada', 'info')
    })
    const btn = m.querySelector('[data-guardar]'), err = m.querySelector('[data-error]')
    btn.onclick = async () => {
      leerSubs()
      const titulo = f('titulo').value.trim()
      if(!titulo){ err.hidden = false; err.textContent = 'Escribe qué hay que hacer.'; return }
      const estadoAntes = t?.estado
      Object.assign(d, { titulo, descripcion: f('descripcion').value.trim(), prioridad: f('prioridad').value, fechaLimite: f('fecha').value || null, estado: f('estado').value, subtareas: d.subtareas.filter(x => x.t) })
      if(f('gcal')?.checked && d.fechaLimite){
        btn.disabled = true; btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Agendando…'
        try{
          const r = await api('calendarioCrear', { metodo: 'POST', cuerpo: { titulo: `Vence: ${d.titulo}`, descripcion: [d.descripcion, d.asunto && `Correo: ${d.asunto} (${d.contacto})`, 'Tarea de Mi asistente · OpForce'].filter(Boolean).join('\n\n'), fecha: d.fechaLimite, hora: f('hora').value || '09:00' } })
          d.gcalEventId = r.id || 'creado'; d.gcalEnlace = r.enlace || null
          st.cal.cache = {}; cargarAgenda(true)
        }catch(e){ aviso('No se agregó a Google Calendar: ' + e.message, 'error') }
      }
      if(nueva){
        st.tareas.unshift(d)
        if(d.hiloId){
          st.estados[d.hiloId] = { bandeja: 'TAREA', fecha: fechaLocalISO() }; contar(); guardarEstados()
          enGmail(idsDelHilo(d.hiloId), { etiquetas: ['Tareas'], quitarEtiquetas: ['Esperando', 'Leer luego'], archivar: true })
          if(st.abierto === d.hiloId) st.abierto = null
        }
      } else {
        const i = st.tareas.findIndex(x => x.id === d.id)
        if(i >= 0) st.tareas[i] = d
      }
      cerrar()
      if(d.estado === 'COMPLETADO' && estadoAntes !== 'COMPLETADO'){ const real = tareaDe(d.id); real.estado = estadoAntes || 'PENDIENTE'; return completarTarea(real) }
      guardarTareas(); recalcular(); pintar()
      aviso(nueva ? `🗂 Tarea creada${d.fechaLimite ? ` · vence ${diaBonito(d.fechaLimite)}` : ''}` : 'Tarea guardada', 'ok')
    }
  })
}

// Abre la conversación aunque esté fuera de la bandeja (p. ej. porque es una tarea)
async function verCorreoDe(hiloId){
  if(itemDe(hiloId)) return abrir(hiloId)
  try{
    const msgs = st.hilos[hiloId] || (st.hilos[hiloId] = (await api('hilo', { sufijo: '/' + encodeURIComponent(hiloId) })).mensajes)
    modal(`<header class="ca-modal__cab"><h2><i class="fas fa-envelope-open"></i> ${esc(corto(msgs.at(-1)?.asunto || 'Correo', 80))}</h2><button class="ca-x" data-cerrar><i class="fas fa-xmark"></i></button></header>
      <div class="ca-form ca-mensajes">${msgs.map(mensaje).join('')}</div>`, () => {})
  }catch(e){ aviso(e.message, 'error') }
}

// Arrastrar y soltar en el tablero
raiz.addEventListener('dragstart', e => { const c = e.target.closest?.('[data-tarea]'); if(!c) return; e.dataTransfer.setData('text/plain', c.dataset.tarea); e.dataTransfer.effectAllowed = 'move'; c.classList.add('is-arrastrando') })
raiz.addEventListener('dragend', e => { e.target.closest?.('[data-tarea]')?.classList.remove('is-arrastrando'); raiz.querySelectorAll('.is-sobre').forEach(x => x.classList.remove('is-sobre')) })
raiz.addEventListener('dragover', e => { const z = e.target.closest?.('[data-drop]'); if(!z) return; e.preventDefault(); raiz.querySelectorAll('.is-sobre').forEach(x => x !== z && x.classList.remove('is-sobre')); z.classList.add('is-sobre') })
raiz.addEventListener('drop', e => { const z = e.target.closest?.('[data-drop]'); if(!z) return; e.preventDefault(); moverTarea(e.dataTransfer.getData('text/plain'), z.dataset.drop) })

// ───────────────────────── Recordatorios ─────────────────────────

const guardarRecs = () => guardar({ recordatorios: st.recordatorios })

function crearRecordatorio({ texto, fecha, hora = null, hiloId = null }){
  const r = { id: nuevoId('r'), texto: String(texto || 'Recordatorio').slice(0, 300), fecha: fecha || hoyMas(1), hora: hora || null, hiloId, creado: new Date().toISOString(), hecho: false }
  st.recordatorios.unshift(r)
  st.recordatorios = st.recordatorios.slice(0, 300)
  guardarRecs(); recalcular(); pintar()
  return r
}
function recordatorioHecho(id){
  const r = st.recordatorios.find(x => x.id === id)
  if(!r) return
  r.hecho = true; guardarRecs(); recalcular(); pintar()
  aviso('✓ Recordatorio hecho', 'ok', () => { r.hecho = false; guardarRecs(); recalcular(); pintar() })
}
function recordatorioPosponer(id, dias){
  const r = st.recordatorios.find(x => x.id === id)
  if(!r) return
  const base = r.fecha && r.fecha > fechaLocalISO() ? r.fecha : fechaLocalISO()
  r.fecha = sumarDias(base, dias); guardarRecs(); recalcular(); pintar()
  aviso(`🔔 Te lo recuerdo ${diaBonito(r.fecha)}`, 'ok')
}
async function recordatorioACalendario(r){
  try{
    const x = await api('calendarioCrear', { metodo: 'POST', cuerpo: { titulo: `🔔 ${r.texto}`.slice(0, 250), descripcion: 'Recordatorio de Mi asistente · OpForce', fecha: r.fecha, hora: r.hora || null } })
    r.gcalEventId = x.id; guardarRecs(); st.cal.cache = {}; cargarAgenda(true)
    aviso('📅 Agregado a tu Google Calendar', 'ok')
  }catch(e){ aviso('No se agregó a Google Calendar: ' + e.message, 'error') }
}

function abrirRecordatorio(base = {}){
  modal(`
    <header class="ca-modal__cab"><h2><i class="fas fa-bell"></i> Recuérdame</h2><button class="ca-x" data-cerrar><i class="fas fa-xmark"></i></button></header>
    <div class="ca-form">
      <label>Qué te recuerdo<input data-f="texto" value="${esc(base.texto || '')}" placeholder="Ej.: Llamar a Juan por la cotización" maxlength="300"></label>
      <div class="ca-grid3">
        <label>Día<input type="date" data-f="fecha" value="${esc(base.fecha || hoyMas(1))}"></label>
        <label>Hora (opcional)<input type="time" data-f="hora" value="${esc(base.hora || '')}"></label>
        ${st.estado.calendario ? '<label class="ca-check ca-check--abajo"><input type="checkbox" data-f="gcal"> También en Google Calendar</label>' : '<span></span>'}
      </div>
      <p class="ca-muted">Te aviso con la campana de OpForce${st.estado.calendario ? ' y, si lo marcas, en tu Google Calendar' : ''}. También puedes decírselo al chat: «recuérdame el viernes a las 3 llamar a Juan».</p>
      <p class="ca-error" data-error hidden></p>
    </div>
    <footer class="ca-modal__pie"><button class="ca-btn" data-cerrar>Cancelar</button><button class="ca-btn ca-btn--pri" data-guardar><i class="fas fa-bell"></i> Guardar</button></footer>`,
  (m, cerrar) => {
    const f = n => m.querySelector(`[data-f="${n}"]`)
    m.querySelector('[data-guardar]').onclick = () => {
      const texto = f('texto').value.trim(), err = m.querySelector('[data-error]')
      if(!texto || !f('fecha').value){ err.hidden = false; err.textContent = 'Escribe qué te recuerdo y el día.'; return }
      const r = crearRecordatorio({ texto, fecha: f('fecha').value, hora: f('hora').value || null, hiloId: base.hiloId || null })
      cerrar()
      if(f('gcal')?.checked) recordatorioACalendario(r)
      aviso(`🔔 Te lo recuerdo ${diaBonito(r.fecha)}${r.hora ? ' a las ' + r.hora : ''}`, 'ok')
    }
  })
}

// ───────────────────────── Calendario ─────────────────────────

const TIPOS_EV = {
  vence: { l: 'Vence una tarea' }, urgente: { l: 'Vence (urgente)' }, seguimiento: { l: 'Seguimiento' },
  recordatorio: { l: 'Recordatorio' }, reunion: { l: 'Google Calendar' },
}
const DIAS_SEM = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom']

async function cargarAgenda(forzar = false){
  if(!st.estado?.calendario) return
  const { y, m } = st.cal.mes, clave = `${y}-${m}`
  if(!forzar && st.cal.cache[clave]) return
  st.cal.cargando = true; st.cal.error = null
  if(st.vista === 'calendario') pintar()
  const desde = new Date(y, m, 1 - 7), hasta = new Date(y, m + 1, 7, 23, 59)
  try{
    const j = await api('calendario', { sufijo: `?desde=${encodeURIComponent(desde.toISOString())}&hasta=${encodeURIComponent(hasta.toISOString())}` })
    if(j.conectado === false) st.estado.calendario = false
    st.cal.cache[clave] = j.eventos || []
  }catch(e){ st.cal.error = e.message }
  st.cal.cargando = false
  if(['calendario', 'hoy'].includes(st.vista)) pintar()
}

// Todo lo que tiene fecha, en un solo formato.
function eventosAgenda({ todos = false } = {}){
  const out = []
  for(const t of st.tareas) if(t.estado !== 'COMPLETADO' && t.fechaLimite)
    out.push({ id: 't-' + t.id, fecha: t.fechaLimite, tipo: t.prioridad === 'CRITICA' ? 'urgente' : 'vence', grupo: 'vence', titulo: t.titulo, sub: t.contacto ? `de ${t.contacto}` : (PRIORIDADES.find(p => p[0] === t.prioridad)?.[1] || ''), tarea: t })
  for(const i of org.items){
    const e = st.estados[i.hiloId]
    if(i.bandeja === 'ESPERANDO' && e?.hasta)
      out.push({ id: 's-' + i.hiloId, fecha: e.hasta, tipo: 'seguimiento', grupo: 'seguimiento', titulo: corto(i.correo.asunto, 90), sub: e.delegadoA ? `Lo delegaste a ${e.delegadoA}` : `Esperando a ${i.contacto}`, item: i })
  }
  for(const r of st.recordatorios) if(!r.hecho && r.fecha)
    out.push({ id: 'r-' + r.id, fecha: r.fecha, hora: r.hora, tipo: 'recordatorio', grupo: 'recordatorio', titulo: r.texto, sub: 'Me pediste recordarte', rec: r })
  const vistos = new Set()
  for(const ev of Object.values(st.cal.cache).flat()){
    const k = ev.id + ev.fecha
    if(vistos.has(k)) continue
    vistos.add(k)
    out.push({ id: 'g-' + k, fecha: ev.fecha, hora: ev.hora, tipo: 'reunion', grupo: 'reunion', titulo: ev.titulo, sub: ev.lugar || (ev.hora ? `${ev.hora}–${ev.horaFin}` : 'Todo el día'), ev })
  }
  return out.filter(e => todos || st.cal.filtro[e.grupo] !== false).sort((a, b) => (a.hora || '99').localeCompare(b.hora || '99'))
}
// Hoy + lo atrasado (sin reuniones pasadas)
function agendaHoy(){
  const hoy = fechaLocalISO()
  return eventosAgenda({ todos: true }).filter(e => e.fecha === hoy || (e.fecha < hoy && e.tipo !== 'reunion'))
    .sort((a, b) => (a.fecha < hoy ? -1 : 0) - (b.fecha < hoy ? -1 : 0) || (a.hora || '99').localeCompare(b.hora || '99'))
}

function vistaCalendario(){
  const hoy = fechaLocalISO()
  const ev = eventosAgenda()
  const porFecha = {}
  ev.forEach(e => (porFecha[e.fecha] = porFecha[e.fecha] || []).push(e))
  const atrasados = ev.filter(e => e.fecha < hoy && e.tipo !== 'reunion')
  const fin = sumarDias(hoy, 6), semana = ev.filter(e => e.fecha >= hoy && e.fecha <= fin)
  const cuenta = g => semana.filter(e => e.grupo === g).length
  const { y, m } = st.cal.mes
  const primero = new Date(y, m, 1), offset = (primero.getDay() + 6) % 7
  const semanas = Math.ceil((offset + new Date(y, m + 1, 0).getDate()) / 7)
  const celdas = Array.from({ length: semanas * 7 }, (_, i) => { const d = new Date(y, m, 1 - offset + i, 12); return { f: fechaLocalISO(d), dia: d.getDate(), fuera: d.getMonth() !== m, finde: [0, 6].includes(d.getDay()) } })
  const nombreMes = cap(primero.toLocaleDateString('es-CO', { month: 'long' })) + ' ' + y
  const dia = st.cal.dia, delDia = porFecha[dia] || []
  const agenda = Array.from({ length: 21 }, (_, i) => sumarDias(hoy, i)).filter(f => porFecha[f]?.length)
  const cal = st.estado.calendario
  const filaAg = (e, conFecha) => `<button class="ca-ag" data-a="cal-dia" data-f="${e.fecha}"><span class="ca-ag__h">${e.hora || (conFecha ? fechaCorta(e.fecha) : '—')}</span><i class="ca-pt ca-pt--${e.tipo}"></i><span class="ca-ag__t"><b>${esc(e.titulo)}</b><small>${TIPOS_EV[e.tipo].l}${e.sub ? ' · ' + esc(e.sub) : ''}</small></span></button>`

  return `
    <div class="ca-seccab">
      <div><h2>Calendario</h2><p class="ca-muted">Tus tareas, seguimientos y recordatorios${cal ? ' junto a tus reuniones de Google Calendar' : ''}.</p></div>
      <div class="ca-fila-acc">
        <div class="ca-seg"><button class="${st.cal.vista === 'mes' ? 'is-on' : ''}" data-a="cal-vista" data-k="mes"><i class="fas fa-calendar-days"></i> Mes</button><button class="${st.cal.vista === 'agenda' ? 'is-on' : ''}" data-a="cal-vista" data-k="agenda"><i class="fas fa-list"></i> Agenda</button></div>
        ${cal ? `<button class="ca-btn" data-a="cal-recargar" ${st.cal.cargando ? 'disabled' : ''}><i class="fas fa-rotate${st.cal.cargando ? ' fa-spin' : ''}"></i> Actualizar</button>` : `<a class="ca-btn ca-btn--pri" href="${R.conectar}"><i class="fab fa-google"></i> Conectar Google Calendar</a>`}
      </div>
    </div>
    <div class="ca-calres">
      <div><b>${cuenta('vence')}</b><span>tareas vencen esta semana</span></div>
      <div><b>${cuenta('seguimiento')}</b><span>seguimientos</span></div>
      <div><b>${cuenta('recordatorio')}</b><span>recordatorios</span></div>
      <div><b>${cal ? cuenta('reunion') : '—'}</b><span>${cal ? 'reuniones' : 'Calendar sin conectar'}</span></div>
      ${atrasados.length ? `<button class="is-mal" data-a="cal-dia" data-f="${atrasados[0].fecha}"><b><i class="fas fa-triangle-exclamation"></i> ${atrasados.length}</b><span>atrasado${atrasados.length === 1 ? '' : 's'}</span></button>` : ''}
    </div>
    <div class="ca-calley">${[['vence', 'Tareas'], ['seguimiento', 'Seguimientos'], ['recordatorio', 'Recordatorios'], ['reunion', 'Google Calendar']].map(([k, n]) => `<button class="${st.cal.filtro[k] ? 'is-on' : ''}" data-a="cal-filtro" data-k="${k}"><i class="ca-pt ca-pt--${k}"></i> ${n}</button>`).join('')}<span><i class="ca-pt ca-pt--urgente"></i> rojo = urgente</span></div>
    ${st.cal.error ? `<div class="ca-nota ca-nota--alerta"><i class="fas fa-triangle-exclamation"></i> Google Calendar: ${esc(st.cal.error)}</div>` : ''}
    <div class="ca-cal">
      ${st.cal.vista === 'mes' ? `<section class="ca-mes">
        <div class="ca-mes__nav"><button class="ca-x" data-a="cal-mes" data-d="-1" title="Mes anterior"><i class="fas fa-chevron-left"></i></button><b>${nombreMes}</b><button class="ca-x" data-a="cal-mes" data-d="1" title="Mes siguiente"><i class="fas fa-chevron-right"></i></button><button class="ca-btn" data-a="cal-hoy">Hoy</button></div>
        <div class="ca-mes__grid ca-mes__dias">${DIAS_SEM.map(d => `<div>${d}</div>`).join('')}</div>
        <div class="ca-mes__grid">${celdas.map(c => { const evs = porFecha[c.f] || []; return `<button class="ca-celda ${c.fuera ? 'is-fuera' : ''} ${c.finde ? 'is-finde' : ''} ${c.f === hoy ? 'is-hoy' : ''} ${c.f === dia ? 'is-sel' : ''} ${c.f < hoy && evs.some(e => e.tipo !== 'reunion') ? 'is-tarde' : ''}" data-a="cal-dia" data-f="${c.f}">
          <span class="ca-celda__n">${c.dia}</span>
          ${evs.slice(0, 3).map(e => `<span class="ca-cev ca-cev--${e.tipo}">${e.hora ? `<em>${e.hora}</em> ` : ''}${esc(e.titulo)}</span>`).join('')}
          ${evs.length > 3 ? `<span class="ca-celda__mas">+${evs.length - 3} más</span>` : ''}
          ${evs.length ? `<span class="ca-celda__pts">${evs.slice(0, 5).map(e => `<i class="ca-pt ca-pt--${e.tipo}"></i>`).join('')}</span>` : ''}
        </button>` }).join('')}</div>
      </section>` : `<section class="ca-agenda">
        ${atrasados.length ? `<div class="ca-agdia"><div class="ca-agdia__f is-mal"><i class="fas fa-triangle-exclamation"></i> Atrasados</div>${atrasados.map(e => filaAg(e, true)).join('')}</div>` : ''}
        ${!agenda.length && !atrasados.length ? '<div class="ca-vacio"><i class="fas fa-mug-hot"></i><strong>Nada en las próximas 3 semanas</strong></div>' : ''}
        ${agenda.map(f => `<div class="ca-agdia"><div class="ca-agdia__f ${f === hoy ? 'is-hoy' : ''}">${f === hoy ? 'Hoy · ' : f === sumarDias(hoy, 1) ? 'Mañana · ' : ''}${cap(diaBonito(f))}</div>${porFecha[f].map(e => filaAg(e)).join('')}</div>`).join('')}
      </section>`}
      <aside class="ca-dia">
        <div class="ca-dia__cab"><small>${dia === hoy ? 'Hoy' : dia === sumarDias(hoy, 1) ? 'Mañana' : dia < hoy ? 'Ya pasó' : ''}</small><h3>${cap(diaBonito(dia))}</h3><span>${delDia.length ? plural(delDia.length, 'cosa') : 'Día libre'}</span></div>
        <div class="ca-fila-acc ca-dia__mas">
          <button class="ca-btn" data-a="nuevo-rec" data-f="${dia}"><i class="fas fa-bell"></i> Recordatorio</button>
          <button class="ca-btn" data-a="nueva-tarea" data-f="${dia}"><i class="fas fa-list-check"></i> Tarea</button>
          ${cal ? `<button class="ca-btn" data-a="nuevo-evento" data-f="${dia}"><i class="fas fa-calendar-plus"></i> Evento</button>` : ''}
        </div>
        ${st.cal.cargando && !Object.keys(st.cal.cache).length ? '<div class="ca-cargando" style="padding:20px"><i class="fas fa-circle-notch fa-spin"></i> Leyendo tu agenda…</div>' : ''}
        <div class="ca-dia__lista">${delDia.map(e => `<div class="ca-item ca-item--${e.tipo}">
          <div class="ca-item__top"><i class="ca-pt ca-pt--${e.tipo}"></i> ${TIPOS_EV[e.tipo].l}${e.hora ? ' · ' + e.hora : ''}${e.fecha < hoy && e.tipo !== 'reunion' ? ' <em class="ca-txt-mal">atrasado</em>' : ''}</div>
          <b>${esc(e.titulo)}</b>${e.sub ? `<small>${e.tipo === 'reunion' && e.ev?.lugar ? '<i class="fas fa-location-dot"></i> ' : ''}${esc(e.sub)}</small>` : ''}
          <div class="ca-fila-acc">
            ${e.tarea ? `<button class="ca-btn" data-a="tarea" data-id="${esc(e.tarea.id)}">Abrir</button><button class="ca-btn ca-btn--ok" data-a="tarea-lista" data-id="${esc(e.tarea.id)}"><i class="fas fa-check"></i> Lista</button><button class="ca-btn" data-a="tarea-pos" data-id="${esc(e.tarea.id)}" data-d="1"><i class="fas fa-clock"></i> +1 día</button>` : ''}
            ${e.item ? `<button class="ca-btn" data-a="abrir" data-h="${esc(e.item.hiloId)}">Ver correo</button><button class="ca-btn" data-a="seg-pos" data-h="${esc(e.item.hiloId)}" data-d="1"><i class="fas fa-clock"></i> +1 día</button><button class="ca-btn ca-btn--ok" data-a="hecho" data-h="${esc(e.item.hiloId)}"><i class="fas fa-check"></i> Ya respondió</button>` : ''}
            ${e.rec ? `<button class="ca-btn ca-btn--ok" data-a="rec-hecho" data-id="${esc(e.rec.id)}"><i class="fas fa-check"></i> Hecho</button><button class="ca-btn" data-a="rec-pos" data-id="${esc(e.rec.id)}" data-d="1"><i class="fas fa-clock"></i> +1 día</button>${cal && !e.rec.gcalEventId ? `<button class="ca-btn" data-a="rec-cal" data-id="${esc(e.rec.id)}"><i class="fas fa-calendar-plus"></i> A Calendar</button>` : ''}` : ''}
            ${e.ev?.reunion ? `<a class="ca-btn ca-btn--pri" href="${esc(e.ev.reunion)}" target="_blank" rel="noopener"><i class="fas fa-video"></i> Unirse</a>` : ''}
            ${e.ev?.enlace ? `<a class="ca-btn" href="${esc(e.ev.enlace)}" target="_blank" rel="noopener"><i class="fas fa-arrow-up-right-from-square"></i> Abrir en Google</a>` : ''}
          </div>
        </div>`).join('') || (() => { const prox = ev.filter(e => e.fecha > dia).sort((a, b) => a.fecha.localeCompare(b.fecha)).slice(0, 5); return prox.length ? `<div class="ca-dia__prox"><span>Lo próximo</span>${prox.map(e => filaAg(e, true)).join('')}</div>` : '<div class="ca-vacio" style="padding:24px 10px"><i class="fas fa-mug-hot"></i><strong>Nada para este día</strong></div>' })()}</div>
        ${dia !== hoy ? '<button class="ca-link" data-a="cal-hoy"><i class="fas fa-rotate-left"></i> Volver a hoy</button>' : ''}
      </aside>
    </div>`
}

function abrirEvento(base = {}){
  if(!st.estado.calendario) return aviso('Conecta tu Google Calendar primero (pestaña Calendario).', 'info')
  modal(`
    <header class="ca-modal__cab"><h2><i class="fas fa-calendar-plus"></i> Nuevo evento en Google Calendar</h2><button class="ca-x" data-cerrar><i class="fas fa-xmark"></i></button></header>
    <div class="ca-form">
      <label>Título<input data-f="titulo" value="${esc(base.titulo || '')}" maxlength="250"></label>
      <div class="ca-grid3">
        <label>Día<input type="date" data-f="fecha" value="${esc(/^\d{4}-\d{2}-\d{2}$/.test(base.fecha || '') ? base.fecha : hoyMas(1))}"></label>
        <label>Hora (vacío = todo el día)<input type="time" data-f="hora" value="${esc(/^\d{2}:\d{2}$/.test(base.hora || '') ? base.hora : '')}"></label>
        <label>Duración<select data-f="min">${[[15, '15 min'], [30, '30 min'], [45, '45 min'], [60, '1 hora'], [90, '1 h 30'], [120, '2 horas']].map(([v, n]) => `<option value="${v}" ${v === 30 ? 'selected' : ''}>${n}</option>`).join('')}</select></label>
      </div>
      <label>Descripción (opcional)<textarea data-f="desc" rows="3">${esc(base.descripcion || '')}</textarea></label>
      <p class="ca-error" data-error hidden></p>
    </div>
    <footer class="ca-modal__pie"><small>Se crea en tu calendario principal (${esc(st.estado.cuenta)}).</small><button class="ca-btn" data-cerrar>Cancelar</button><button class="ca-btn ca-btn--pri" data-guardar><i class="fas fa-calendar-plus"></i> Agendar</button></footer>`,
  (m, cerrar) => {
    const f = n => m.querySelector(`[data-f="${n}"]`)
    const btn = m.querySelector('[data-guardar]'), err = m.querySelector('[data-error]')
    btn.onclick = async () => {
      if(!f('titulo').value.trim() || !f('fecha').value){ err.hidden = false; err.textContent = 'Falta el título o el día.'; return }
      btn.disabled = true; btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Agendando…'
      try{
        await api('calendarioCrear', { metodo: 'POST', cuerpo: { titulo: f('titulo').value.trim(), descripcion: f('desc').value, fecha: f('fecha').value, hora: f('hora').value || null, minutos: Number(f('min').value) } })
        cerrar(); st.cal.dia = f('fecha').value; st.cal.cache = {}; cargarAgenda(true)
        aviso(`📅 Agendado para ${diaBonito(f('fecha').value)}${f('hora').value ? ' a las ' + f('hora').value : ''}`, 'ok')
      }catch(e){ err.hidden = false; err.textContent = e.message; btn.disabled = false; btn.innerHTML = '<i class="fas fa-calendar-plus"></i> Reintentar' }
    }
  })
}

// ───────────────────────── Reglas («todos los correos como este…») ─────────────────────────

const ACC_REGLA = [
  ['HECHO', 'fa-circle-check', 'Completar y mover', 'Salen de la bandeja con su etiqueta (también en Gmail)'],
  ['LEER', 'fa-book-open', 'Leer luego', 'Fuera de «Te toca», para leer con calma'],
  ['ESPERANDO', 'fa-hourglass-half', 'Esperando', 'Quedan en espera de otros'],
  ['ACCION', 'fa-fire', 'Importante', 'Siempre en «Te toca», prioridad alta'],
  ['', 'fa-tag', 'Solo etiquetar', 'No los mueve, solo les pone la etiqueta'],
]

function abrirRegla(item, preset = {}){
  const criterios = criteriosDe(item)
  let crit = preset.criterio || criterios[0]?.k
  let accionR = preset.accion ?? 'HECHO'
  let etq = preset.etiqueta ?? ''
  const textos = Object.fromEntries(criterios.map(c => [c.k, c.contiene]))
  modal(`
    <header class="ca-modal__cab"><h2><i class="fas fa-bolt"></i> Enseñarle al asistente: correos como este</h2><button class="ca-x" data-cerrar><i class="fas fa-xmark"></i></button></header>
    <div class="ca-form ca-regla">
      <div class="ca-regla__ej"><b>${esc(item.contacto)}</b><span>${esc(corto(item.correo.asunto, 80))}</span></div>
      <div class="ca-paso"><span class="ca-paso__n">1</span><b>¿Cuáles correos?</b>
        <div class="ca-paso__ops">${criterios.map(c => `<label class="ca-op"><input type="radio" name="crit" value="${c.k}" ${crit === c.k ? 'checked' : ''}><span>${esc(c.label)}</span><input type="text" data-crit="${c.k}" value="${esc(c.contiene)}"></label>`).join('')}</div>
        <p class="ca-muted" data-coinciden></p></div>
      <div class="ca-paso"><span class="ca-paso__n">2</span><b>¿Qué hago con ellos?</b>
        <div class="ca-accs">${ACC_REGLA.map(([k, i, t, dd]) => `<button type="button" class="ca-acc ${accionR === k ? 'is-on' : ''}" data-acc="${k}"><i class="fas ${i}"></i><b>${t}</b><small>${dd}</small></button>`).join('')}</div></div>
      <div class="ca-paso"><span class="ca-paso__n">3</span><b>¿Con qué etiqueta?</b> <small class="ca-muted" data-etq-nota></small>
        <div class="ca-plantillas">${(st.ent.etiquetas || []).filter(t => t.nombre).map(t => `<button type="button" class="ca-chip ca-chip--btn ${etq === t.nombre ? 'is-on' : ''}" data-etq="${esc(t.nombre)}">${esc(t.nombre)}</button>`).join('')}
          <input class="ca-etq-nueva" data-f="nueva" placeholder="+ Nueva: Facturas" value="${esc(etq && !(st.ent.etiquetas || []).some(t => t.nombre === etq) ? etq : '')}" maxlength="40"></div></div>
      <div class="ca-regla__res" data-resumen></div>
      <label class="ca-check" data-aplicar-box><input type="checkbox" data-f="aplicar" checked> <span data-aplicar-txt></span></label>
    </div>
    <footer class="ca-modal__pie"><button class="ca-btn" data-cerrar>Cancelar</button><button class="ca-btn ca-btn--pri" data-crear><i class="fas fa-bolt"></i> Crear regla</button></footer>`,
  (m, cerrar) => {
    const nueva = m.querySelector('[data-f="nueva"]')
    const cond = () => ({ campo: criterios.find(c => c.k === crit)?.campo || 'asunto', contiene: String(textos[crit] || '').trim() })
    const etiquetaFinal = () => (nueva.value.trim() || etq || (accionR === 'HECHO' ? 'Completados' : '')).slice(0, 40)
    let coinciden = []
    const refrescar = () => {
      const c = cond()
      coinciden = c.contiene.length >= 3 ? org.items.filter(i => cumpleCondicion(i, c)) : []
      m.querySelector('[data-coinciden]').innerHTML = coinciden.length ? `Ya coinciden <b>${coinciden.length}</b>: ${esc(coinciden.slice(0, 3).map(i => corto(i.correo.asunto, 32)).join(' · '))}${coinciden.length > 3 ? '…' : ''}` : 'Ninguna conversación actual coincide; se aplicará a las que lleguen.'
      m.querySelectorAll('.ca-acc').forEach(b => b.classList.toggle('is-on', b.dataset.acc === accionR))
      m.querySelectorAll('[data-etq]').forEach(b => b.classList.toggle('is-on', b.dataset.etq === etq && !nueva.value.trim()))
      m.querySelector('[data-etq-nota]').textContent = accionR === 'HECHO' ? '(por defecto «Completados»)' : '(opcional)'
      const dest = ACC_REGLA.find(a => a[0] === accionR)
      const ef = etiquetaFinal()
      m.querySelector('[data-resumen]').innerHTML = `Si un correo es <b>${c.campo === 'asunto' ? `con asunto «${esc(c.contiene)}»` : `de ${esc(c.contiene)}`}</b> → <b>${dest[2]}</b>${ef ? ` con etiqueta <b>Mi Asistente/${esc(ef)}</b>` : ''}.`
      m.querySelector('[data-aplicar-box]').hidden = !coinciden.length
      m.querySelector('[data-aplicar-txt]').textContent = `Aplicarla ya a las ${coinciden.length} que tengo`
      m.querySelector('[data-crear]').disabled = c.contiene.length < 3 || (!accionR && !ef)
    }
    m.querySelectorAll('input[name=crit]').forEach(r => r.onchange = () => { crit = r.value; refrescar() })
    m.querySelectorAll('[data-crit]').forEach(i => i.oninput = () => { textos[i.dataset.crit] = i.value; crit = i.dataset.crit; m.querySelector(`input[name=crit][value="${crit}"]`).checked = true; refrescar() })
    m.querySelectorAll('.ca-acc').forEach(b => b.onclick = () => { accionR = b.dataset.acc; refrescar() })
    m.querySelectorAll('[data-etq]').forEach(b => b.onclick = () => { etq = etq === b.dataset.etq ? '' : b.dataset.etq; nueva.value = ''; refrescar() })
    nueva.oninput = refrescar
    refrescar()
    m.querySelector('[data-crear]').onclick = () => {
      const c = cond(), ef = etiquetaFinal()
      const regla = { id: nuevoId('rg'), campo: c.campo, contiene: c.contiene, bandeja: accionR || null, prioridad: accionR === 'ACCION' ? 'ALTA' : null, etiqueta: ef, activa: true, origen: 'correo', creada: fechaLocalISO() }
      st.ent.reglasAvanzadas = [...(st.ent.reglasAvanzadas || []), regla]
      if(ef && !(st.ent.etiquetas || []).some(t => norm(t.nombre) === norm(ef))) st.ent.etiquetas = [...(st.ent.etiquetas || []), { nombre: ef, descripcion: '' }]
      guardarEnt()
      const aplicar = m.querySelector('[data-f="aplicar"]').checked && coinciden.length
      cerrar()
      if(aplicar) aplicarRegla(regla, coinciden)
      recalcular(); pintar()
      aviso(`⚡ Regla creada${aplicar ? ` y aplicada a ${plural(coinciden.length, 'conversación', 'conversaciones')}` : ''}. La ves en «Mi asistente».`, 'ok')
    }
  })
}

// Aplica una regla a conversaciones que ya están (y lo refleja en Gmail)
function aplicarRegla(regla, lista){
  const ids = lista.flatMap(i => idsDelHilo(i.hiloId))
  const etq = regla.etiqueta ? [regla.etiqueta] : []
  if(!ids.length) return
  const hoy = fechaLocalISO()
  lista.forEach(i => st.reglasAplicadas.add(i.hiloId + ':' + regla.id))
  switch(regla.bandeja){
    case 'HECHO': ids.forEach(id => st.ocultos.add(id)); lista.forEach(i => delete st.estados[i.hiloId]); enGmail(ids, { etiquetas: ['Hecho', ...etq], quitarEtiquetas: ['Esperando', 'Leer luego'], archivar: true }); break
    case 'LEER': lista.forEach(i => st.estados[i.hiloId] = { bandeja: 'LEER', fecha: hoy }); enGmail(ids, { etiquetas: ['Leer luego', ...etq], quitarEtiquetas: ['Esperando'], archivar: true }); break
    case 'ESPERANDO': lista.forEach(i => st.estados[i.hiloId] = { bandeja: 'ESPERANDO', hasta: hoyMas(st.ent.rutinas?.diasSeguimiento || 3), fecha: hoy }); enGmail(ids, { etiquetas: ['Esperando', ...etq], quitarEtiquetas: ['Leer luego'], archivar: true }); break
    case 'ACCION': lista.forEach(i => st.estados[i.hiloId] = { bandeja: 'ACCION', fecha: hoy }); enGmail(ids, { etiquetas: etq, quitarEtiquetas: ['Esperando', 'Leer luego'], archivar: false, restaurar: true }); break
    case 'ARCHIVO': lista.forEach(i => st.estados[i.hiloId] = { bandeja: 'ARCHIVO', fecha: hoy }); enGmail(ids, { etiquetas: ['Automáticos', ...etq], archivar: true }); break
    default: if(etq.length) enGmail(ids, { etiquetas: etq, archivar: false })
  }
  guardarEstados()
}

// Después de cada sincronización: las reglas «Completar y mover» y las etiquetas se aplican solas.
function autoAplicarReglas(){
  let completados = 0
  const porRegla = new Map()
  for(const i of org.items){
    const r = i.regla
    if(!r || r.activa === false || !r.id) continue
    const clave = i.hiloId + ':' + r.id
    if(st.reglasAplicadas.has(clave)) continue
    const yaEtiquetado = !r.etiqueta || (i.correo.etiquetasApp || []).includes(r.etiqueta)
    if(r.bandeja === 'HECHO' || (r.bandeja === 'ARCHIVO') || !yaEtiquetado){
      if(!porRegla.has(r.id)) porRegla.set(r.id, { r, lista: [] })
      porRegla.get(r.id).lista.push(i)
    } else st.reglasAplicadas.add(clave)
  }
  for(const { r, lista } of porRegla.values()){
    const l = lista.slice(0, 50)
    if(['HECHO', 'ARCHIVO'].includes(r.bandeja)){ aplicarRegla(r, l); completados += l.length }
    else { // solo poner la etiqueta que falta (sin mover)
      l.forEach(i => st.reglasAplicadas.add(i.hiloId + ':' + r.id))
      enGmail(l.flatMap(i => idsDelHilo(i.hiloId)), { etiquetas: [r.etiqueta], archivar: false })
    }
  }
  if(completados){ recalcular(); pintar(); aviso(`⚡ Tus reglas despacharon ${plural(completados, 'conversación', 'conversaciones')}`, 'info') }
}

// ───────────────────────── Corregir al asistente ─────────────────────────

const CORRECCIONES = [['ACCION', '🟠 Me toca responder o hacer algo'], ['ESPERANDO', '🔵 Estoy esperando a la otra persona'], ['LEER', '⚪ Solo informativo, para leer'], ['HECHO', '✅ Ya está cerrado'], ['ARCHIVO', '🗄 No me importa (archivar)']]
const ETIQUETAS_BASE = ['Urgente', 'Requiere respuesta', 'Seguimiento', 'Falta información', 'Aprobación', 'Documentos', 'Incidencia', 'Informativo']

function abrirCorregir(item){
  const email = item.esMio ? item.contactoEmail : correoDeRemitente(item.correo.remitente)
  const opciones = [...(st.ent.etiquetas || []).map(t => t.nombre).filter(Boolean), ...ETIQUETAS_BASE.filter(x => !(st.ent.etiquetas || []).some(t => t.nombre === x))]
  modal(`
    <header class="ca-modal__cab"><h2><i class="fas fa-graduation-cap"></i> Corregir al asistente</h2><button class="ca-x" data-cerrar><i class="fas fa-xmark"></i></button></header>
    <div class="ca-form">
      <p class="ca-nota"><i class="fas fa-wand-magic-sparkles"></i> <span>Lo puse en <b>${esc(BANDEJAS[item.bandeja]?.label || item.bandeja)}</b> porque: ${esc(item.motivo || '—')}${(item.etiquetas || []).length ? ` · etiquetas: ${esc(item.etiquetas.join(', '))}` : ''}</span></p>
      <label>¿En qué va esto realmente?<select data-f="correcto">${CORRECCIONES.map(([k, n]) => `<option value="${k}" ${k === (item.bandeja === 'ACCION' ? 'LEER' : 'ACCION') ? 'selected' : ''}>${n}</option>`).join('')}</select></label>
      <label>Etiqueta correcta (opcional)<select data-f="etq"><option value="">(sin etiqueta)</option>${opciones.map(o => `<option>${esc(o)}</option>`).join('')}</select></label>
      <label>¿Por qué? (opcional, así aprende)<input data-f="nota" placeholder="Ej.: lo de este cliente siempre es urgente" maxlength="200"></label>
      ${email ? `<label class="ca-check"><input type="checkbox" data-f="siempre"> Hacer siempre lo mismo con los correos de <b>${esc(email)}</b></label>
      <label class="ca-check"><input type="checkbox" data-f="vip"> <b>${esc(email)}</b> siempre es importante (VIP)</label>` : ''}
    </div>
    <footer class="ca-modal__pie"><button class="ca-btn" data-cerrar>Cancelar</button><button class="ca-btn ca-btn--pri" data-guardar><i class="fas fa-graduation-cap"></i> Guardar y aprender</button></footer>`,
  (m, cerrar) => {
    const f = n => m.querySelector(`[data-f="${n}"]`)
    m.querySelector('[data-guardar]').onclick = () => {
      const correcto = f('correcto').value, etq = f('etq').value, nota = f('nota').value.trim()
      st.ent.ejemplos = [...(st.ent.ejemplos || []), { de: email, asunto: corto(item.correo.asunto, 120), era: BANDEJAS[item.bandeja]?.label || item.bandeja, correcto: CORRECCIONES.find(c => c[0] === correcto)[1].replace(/^\S+\s/, ''), etiqueta: etq, nota, fecha: fechaLocalISO() }].slice(-50)
      if(f('vip')?.checked) agregarRegla('vip', email)
      if(f('siempre')?.checked) st.ent.reglasAvanzadas = [...(st.ent.reglasAvanzadas || []), { id: nuevoId('rg'), campo: 'de', contiene: email, bandeja: correcto, prioridad: correcto === 'ACCION' ? 'ALTA' : null, etiqueta: etq, activa: true, origen: 'correccion', creada: fechaLocalISO() }]
      if(etq && !(st.ent.etiquetas || []).some(t => t.nombre === etq)) st.ent.etiquetas = [...(st.ent.etiquetas || []), { nombre: etq, descripcion: '' }]
      guardarEnt()
      cerrar()
      if(etq) enGmail(idsDelHilo(item.hiloId), { etiquetas: [etq], archivar: false })
      if(correcto === item.bandeja){ recalcular(); pintar() }
      else if(correcto === 'ACCION') decidir.devolver(item)
      else if(correcto === 'ESPERANDO') decidir.esperar(item, st.ent.rutinas?.diasSeguimiento || 3)
      else if(correcto === 'LEER') decidir.leer(item)
      else if(correcto === 'HECHO') decidir.hecho(item)
      else { aplicarRegla({ bandeja: 'ARCHIVO', etiqueta: etq, id: 'corr' }, [item]); recalcular(); pintar() }
      aviso('🎓 Gracias: lo tendré en cuenta' + (f('siempre')?.checked ? ' (regla creada)' : ''), 'ok')
    }
  })
}

// ───────────────────────── Modo enfoque ─────────────────────────

function empezarEnfoque(){
  const cola = org.por.ACCION.map(i => i.hiloId)
  if(!cola.length) return aviso('No hay nada que te toque ahora. 🎉', 'ok')
  st.chat.abierto = false; pintarChat()
  st.enfoque = { cola, pos: 0, hechos: 0 }
  pintarEnfoque()
}

function pintarEnfoque(){
  let box = $('#ca-enfoque')
  if(!st.enfoque){ box?.remove(); document.documentElement.classList.remove('ca-sin-scroll'); return }
  if(!box){ box = document.createElement('div'); box.id = 'ca-enfoque'; box.className = 'ca-enfoque'; box.setAttribute('role', 'dialog'); box.setAttribute('aria-label', 'Modo enfoque'); raiz.appendChild(box); document.documentElement.classList.add('ca-sin-scroll') }
  const E = st.enfoque
  // Lo que ya salió de «Te toca» (p. ej. lo respondiste) cuenta como decidido.
  while(E.pos < E.cola.length){ const it = itemDe(E.cola[E.pos]); if(it && it.bandeja === 'ACCION') break; E.hechos++; E.pos++ }
  const fin = E.pos >= E.cola.length
  const it = fin ? null : itemDe(E.cola[E.pos])
  const pct = Math.min(100, Math.round(E.pos / Math.max(1, E.cola.length) * 100))
  if(fin){
    box.innerHTML = `<div class="ca-enfoque__top"><div class="ca-enfoque__barra"><span style="width:100%"></span></div><span>Listo</span><button class="ca-x" data-a="enf" data-k="salir"><i class="fas fa-xmark"></i></button></div>
      <div class="ca-enfoque__fin"><div class="ca-orbe ca-orbe--xl" style="--o:#1f8a4c"><i class="fas fa-champagne-glasses"></i></div><h2>Bandeja en cero</h2>
      <p>Decidiste sobre ${plural(E.hechos, 'conversación', 'conversaciones')}. ${st.progreso.racha > 1 ? `Llevas ${st.progreso.racha} días seguidos.` : 'Así se siente tener el correo bajo control.'}</p>
      <button class="ca-btn ca-btn--pri ca-btn--grande" data-a="enf" data-k="salir">Volver</button></div>`
    return
  }
  const hilo = st.hilos[it.hiloId]
  const ultimo = hilo ? hilo.at(-1) : it.correo
  const partes = partirCorreo(ultimo.cuerpo || '', { nombre: nombreDeRemitente(ultimo.remitente), email: correoDeRemitente(ultimo.remitente), fecha: ultimo.fecha })
  const pl = it.esMio ? plantillaSugerida(it, misPlantillas()) : null
  box.innerHTML = `
    <div class="ca-enfoque__top"><div class="ca-enfoque__barra"><span style="width:${pct}%"></span></div><span>${E.pos + 1} de ${E.cola.length}</span><button class="ca-x" data-a="enf" data-k="salir" title="Salir (Esc)"><i class="fas fa-xmark"></i></button></div>
    <article class="ca-enfoque__card">
      <div class="ca-enfoque__de"><span class="ca-av" style="--av:${colorDeAvatar(it.contacto)}">${esc(inicialesDe(it.contacto))}</span><div><b>${esc(it.contacto)}</b><small>${esc(it.contactoEmail || '')} · ${esc(cuando(it.correo.fecha))}${it.mensajes > 1 ? ` · ${it.mensajes} mensajes` : ''}</small></div>${it.nivel === 'CRITICA' ? '<span class="ca-chip ca-chip--mal">Urgente</span>' : ''}</div>
      <h2>${esc(it.correo.asunto)}</h2>
      <p class="ca-enfoque__porque"><i class="fas fa-wand-magic-sparkles"></i> <span><b>Por qué está aquí:</b> ${esc(it.motivo || '')}${it.fechaLimite ? ` · para el ${esc(it.fechaLimite)}` : ''}</span></p>
      <div class="ca-enfoque__txt">${esc((partes[0]?.cuerpo || ultimo.cuerpo || '').slice(0, 3000)).replace(/\n/g, '<br>')}</div>
      <div class="ca-fila__mot">${(it.etiquetas || []).map(t => `<span class="ca-chip">${esc(t)}</span>`).join('')}</div>
      <div class="ca-decisiones">
        <button class="ca-dec ca-dec--pri" data-a="enf" data-k="r"><i class="fas fa-reply"></i><b>Responder</b><small>${pl ? `con «${esc(pl.nombre)}»` : 'borrador listo'}</small><kbd>R</kbd></button>
        <button class="ca-dec" data-a="enf" data-k="f"><i class="fas fa-share"></i><b>Reenviar</b><small>a quien lo gestiona</small><kbd>F</kbd></button>
        <button class="ca-dec" data-a="enf" data-k="e"><i class="fas fa-hourglass-half"></i><b>Esperar</b><small>vuelve en 2 días</small><kbd>E</kbd></button>
        <button class="ca-dec" data-a="enf" data-k="l"><i class="fas fa-book-open"></i><b>Leer luego</b><small>sin acción</small><kbd>L</kbd></button>
        <button class="ca-dec" data-a="enf" data-k="t"><i class="fas fa-list-check"></i><b>Tarea</b><small>para hacerlo después</small><kbd>T</kbd></button>
        <button class="ca-dec ca-dec--ok" data-a="enf" data-k="a"><i class="fas fa-check"></i><b>Hecho</b><small>archivar</small><kbd>A</kbd></button>
      </div>
      <button class="ca-link ca-enfoque__saltar" data-a="enf" data-k="s"><i class="fas fa-forward"></i> Saltar por ahora <kbd>S</kbd></button>
    </article>`
  if(!hilo) api('hilo', { sufijo: '/' + encodeURIComponent(it.hiloId) }).then(j => { st.hilos[it.hiloId] = j.mensajes; if(st.enfoque && st.enfoque.cola[st.enfoque.pos] === it.hiloId) pintarEnfoque() }).catch(() => {})
}

function decisionEnfoque(k){
  const E = st.enfoque
  if(!E) return
  if(k === 'salir'){ st.enfoque = null; pintarEnfoque(); return pintar() }
  const it = itemDe(E.cola[E.pos])
  if(!it){ E.pos++; return pintarEnfoque() }
  const avanzar = () => { E.hechos++; E.pos++; pintarEnfoque() }
  switch(k){
    case 'r': return abrirResponder(it)
    case 'f': return abrirReenviar(it)
    case 'e': decidir.esperar(it, 2); return avanzar()
    case 'l': decidir.leer(it); return avanzar()
    case 'a': decidir.hecho(it); return avanzar()
    case 't': return convertirEnTarea(it)
    case 's': E.pos++; return pintarEnfoque()
  }
}

// ───────────────────────── Estadísticas ─────────────────────────

function barrasH(datos, color = 'var(--ca-pri)'){
  const max = Math.max(1, ...datos.map(d => d.v))
  return datos.length ? `<div class="ca-hbar">${datos.map(d => `<div class="ca-hbar__f" title="${esc(d.l)}: ${d.v}"><span>${esc(d.l)}</span><i><em style="width:${Math.round(d.v / max * 100)}%;background:${d.c || color}"></em></i><b>${d.v}</b></div>`).join('')}</div>` : '<p class="ca-muted">Sin datos todavía.</p>'
}

function vistaEstadisticas(){
  const hist = st.progreso.historial || {}
  const dias = Array.from({ length: 14 }, (_, i) => hoyMas(i - 13))
  const serie = dias.map(f => ({ f, v: hist[f] || 0 }))
  const max = Math.max(1, ...serie.map(x => x.v))
  const semana = serie.slice(-7).reduce((s, x) => s + x.v, 0), semanaAnt = serie.slice(0, 7).reduce((s, x) => s + x.v, 0)
  const total = org.total || 0
  const pctAlDia = total ? Math.round((1 - org.por.ACCION.length / total) * 100) : 100
  const contar = (lista, fn) => { const m = new Map(); lista.forEach(x => { const k = fn(x); if(k) m.set(k, (m.get(k) || 0) + 1) }); return [...m.entries()].sort((a, b) => b[1] - a[1]) }
  const quienes = contar(org.items.filter(i => !i.esMio), i => i.contacto).slice(0, 8).map(([l, v]) => ({ l, v }))
  const TIPO = { URGENTE: 'Urgentes', INCIDENCIA: 'Incidencias', SOLICITUD: 'Solicitudes', SEGUIMIENTO: 'Te preguntan avance', REPROGRAMACION: 'Cambios de fecha', FINALIZACION: 'Cierres', CONFIRMACION: 'Confirmaciones', NO_RELEVANTE: 'Automáticos', INFORMATIVO: 'Informativos', RESPUESTA: 'Respuestas' }
  const tipos = contar(org.items, i => TIPO[i.a?.clasificacion?.tipo] || null).map(([l, v]) => ({ l, v }))
  const etqs = contar(org.items.flatMap(i => i.etiquetas || []), x => x).slice(0, 8).map(([l, v]) => ({ l, v }))
  const esperandoMios = org.por.ESPERANDO.filter(i => i.esMio)
  const promEspera = esperandoMios.length ? (esperandoMios.reduce((s, i) => s + (i.diasEsperando || 0), 0) / esperandoMios.length) : 0
  const abiertasT = tareasAbiertas(), vencidasT = abiertasT.filter(t => t.fechaLimite && t.fechaLimite < fechaLocalISO()).length
  const hechas7 = st.tareas.filter(t => t.estado === 'COMPLETADO' && (t.completada || '') >= hoyMas(-7)).length
  const colores = { ACCION: 'var(--ca-accion)', ESPERANDO: 'var(--ca-esperando)', LEER: 'var(--ca-leer)', ARCHIVO: 'var(--ca-archivo)' }
  return `
    <div class="ca-seccab"><div><h2>Estadísticas</h2><p class="ca-muted">Cómo va tu correo, con lo que tu asistente ve en las últimas semanas.</p></div></div>
    <div class="ca-stats-kpis">
      <div><b>${pctAlDia}%</b><span>de tu bandeja al día</span></div>
      <div><b>${semana}</b><span>despachadas esta semana${semanaAnt ? ` <em class="${semana >= semanaAnt ? 'ca-txt-ok' : 'ca-txt-mal'}">${semana >= semanaAnt ? '▲' : '▼'} ${Math.abs(semana - semanaAnt)}</em>` : ''}</span></div>
      <div><b>${st.progreso.racha || 0}</b><span>días seguidos en cero</span></div>
      <div><b>${promEspera ? promEspera.toFixed(1) : '0'}</b><span>días promedio esperando respuesta</span></div>
      <div><b>${abiertasT.length}</b><span>tareas abiertas${vencidasT ? ` · <em class="ca-txt-mal">${vencidasT} vencidas</em>` : ''}</span></div>
    </div>
    <div class="ca-stats">
      <section class="ca-sec"><h2>Despachadas por día</h2><p class="ca-muted">Conversaciones que decidiste (hecho, esperar, leer luego, tarea…). Últimos 14 días.</p>
        <div class="ca-vbar">${serie.map(x => `<div title="${diaBonito(x.f)}: ${x.v}"><b>${x.v || ''}</b><i style="height:${Math.max(3, Math.round(x.v / max * 90))}px" class="${x.v ? '' : 'is-cero'} ${x.f === fechaLocalISO() ? 'is-hoy' : ''}"></i><span>${new Date(x.f + 'T12:00').toLocaleDateString('es-CO', { weekday: 'narrow' })}${Number(x.f.slice(8))}</span></div>`).join('')}</div></section>
      <section class="ca-sec"><h2>Así está tu bandeja</h2><p class="ca-muted">${plural(total, 'conversación', 'conversaciones')} de los últimos 45 días.</p>
        <div class="ca-apilada">${ORDEN_BANDEJAS.map(k => org.por[k].length ? `<i style="flex:${org.por[k].length};background:${colores[k]}" title="${BANDEJAS[k].label}: ${org.por[k].length}"></i>` : '').join('')}</div>
        <ul class="ca-leyenda">${ORDEN_BANDEJAS.map(k => `<li><i style="background:${colores[k]}"></i>${BANDEJAS[k].label} <b>${org.por[k].length}</b></li>`).join('')}</ul>
        <h3>Tus tareas</h3><ul class="ca-leyenda"><li>Abiertas <b>${abiertasT.length}</b></li><li>Vencidas <b class="${vencidasT ? 'ca-txt-mal' : ''}">${vencidasT}</b></li><li>Hechas en 7 días <b>${hechas7}</b></li><li>Recordatorios pendientes <b>${st.recordatorios.filter(r => !r.hecho).length}</b></li></ul></section>
      <section class="ca-sec"><h2>Quién te escribe más</h2>${barrasH(quienes)}</section>
      <section class="ca-sec"><h2>Qué tipo de correos recibes</h2>${barrasH(tipos, 'var(--ca-leer)')}</section>
      <section class="ca-sec"><h2>Tus etiquetas</h2>${barrasH(etqs, '#7c5cc4')}</section>
      <section class="ca-sec"><h2>Esperando respuesta hace más tiempo</h2>${esperandoMios.length ? `<ul class="ca-espera">${[...esperandoMios].sort((a, b) => b.diasEsperando - a.diasEsperando).slice(0, 6).map(i => `<li data-a="abrir" data-h="${esc(i.hiloId)}"><b>${plural(i.diasEsperando, 'día')}</b><span>${esc(i.contacto)} · ${esc(corto(i.correo.asunto, 60))}</span></li>`).join('')}</ul>` : '<p class="ca-muted">Nadie te debe respuesta. 🎉</p>'}</section>
    </div>`
}

// ───────────────────────── Avisos de escritorio y enlaces de la campana ─────────────────────────

function estadoNotificaciones(){
  if(!('Notification' in window)) return '<p class="ca-muted">Este navegador no permite notificaciones de escritorio.</p>'
  if(Notification.permission === 'granted') return '<p><i class="fas fa-circle-check" style="color:var(--ca-ok)"></i> Notificaciones de escritorio activadas en este navegador.</p>'
  if(Notification.permission === 'denied') return '<p class="ca-muted"><i class="fas fa-bell-slash"></i> Bloqueaste las notificaciones de OpForce en este navegador. Actívalas en el candado de la barra de direcciones → Notificaciones → Permitir.</p>'
  return '<button class="ca-btn ca-btn--pri" data-a="permiso-notif"><i class="fas fa-bell"></i> Activar avisos de escritorio</button>'
}
async function pedirPermisoNotificaciones(){
  try{
    const p = await Notification.requestPermission()
    if(p === 'granted'){ new Notification('Mi asistente de correo', { body: 'Listo: te avisaré aquí de lo importante.', tag: 'eco-correo-prueba' }); aviso('🔔 Avisos de escritorio activados', 'ok') }
    else aviso('No se activaron los avisos de escritorio.', 'info')
  }catch(e){ aviso('Este navegador no permitió activar los avisos.', 'error') }
  window.dispatchEvent(new Event('eco:avisos-refrescar'))
  pintar()
}

// La campana abre /mi-correo#hilo=…, #tarea=… o #calendario
async function irAHash(){
  const h = decodeURIComponent(location.hash.slice(1))
  if(!h) return
  history.replaceState(null, '', location.pathname + location.search)
  if(h.startsWith('hilo=')){
    const id = h.slice(5)
    if(!itemDe(id)) await sincronizar(true)
    if(itemDe(id)) abrir(id)
    else verCorreoDe(id)
  } else if(h.startsWith('tarea=')){
    st.vista = 'tareas'; st.abierto = null; pintar()
    const t = tareaDe(h.slice(6)); if(t) abrirTarea(t)
  } else if(['calendario', 'tareas', 'bandeja', 'hoy', 'estadisticas', 'asistente'].includes(h)){
    st.vista = h; st.abierto = null
    if(h === 'calendario'){ st.cal.dia = fechaLocalISO(); cargarAgenda() }
    pintar()
  }
}

// ───────────────────────── Eventos ─────────────────────────

async function accion(el){
  const a = el.dataset.a, h = el.dataset.h, item = h ? itemDe(h) : null
  switch(a){
    case 'sync': return sincronizar()
    case 'vista': st.vista = el.dataset.k; st.abierto = null; if(st.vista === 'calendario') cargarAgenda(); return pintar()
    case 'ir-bandeja': st.vista = 'bandeja'; st.bandeja = el.dataset.k; st.abierto = null; st.q = ''; return pintar()
    case 'abrir': return h && abrir(h)
    case 'cerrar': st.abierto = null; return pintar()
    case 'responder': return item && abrirResponder(item)
    case 'reenviar': return item && abrirReenviar(item)
    case 'hecho': return item && decidir.hecho(item)
    case 'esperar': return item && decidir.esperar(item, Number(el.dataset.d) || 2)
    case 'leer': return item && decidir.leer(item)
    case 'devolver': return item && decidir.devolver(item)
    case 'archivar-lote': return decidir.archivarLote(org.por.ARCHIVO)
    case 'menu-esperar': { const abierto = el.parentElement.classList.contains('is-abierto'); raiz.querySelectorAll('.ca-menu.is-abierto').forEach(x => x.classList.remove('is-abierto')); if(!abierto) el.parentElement.classList.add('is-abierto'); return }
    // Nuevas funciones (fase 2)
    case 'enfoque': return empezarEnfoque()
    case 'enf': return decisionEnfoque(el.dataset.k)
    case 'a-tarea': return item && convertirEnTarea(item)
    case 'regla': return item && abrirRegla(item)
    case 'corregir': return item && abrirCorregir(item)
    case 'recordarme': return item && abrirRecordatorio({ texto: `Revisar «${corto(item.correo.asunto, 80)}» (${item.contacto})`, hiloId: item.hiloId })
    case 'agendar': return item && abrirEvento({ titulo: corto(item.correo.asunto, 120), descripcion: `Correo de ${item.contacto} (${item.contactoEmail})`, fecha: item.fechaLimite || hoyMas(1), hora: '09:00' })
    case 'nueva-tarea': return abrirTarea(null, el.dataset.f ? { fechaLimite: el.dataset.f } : {})
    case 'tarea': { const t = tareaDe(el.dataset.id); return t && abrirTarea(t) }
    case 'tarea-lista': { const t = tareaDe(el.dataset.id); return t && completarTarea(t) }
    case 'tarea-pos': { const t = tareaDe(el.dataset.id); if(t){ t.fechaLimite = sumarDias(t.fechaLimite || fechaLocalISO(), Number(el.dataset.d) || 1); guardarTareas(); recalcular(); pintar(); aviso(`📅 Ahora vence ${diaBonito(t.fechaLimite)}`, 'ok') } return }
    case 'nuevo-rec': return abrirRecordatorio(el.dataset.f ? { fecha: el.dataset.f } : {})
    case 'rec-hecho': return recordatorioHecho(el.dataset.id)
    case 'rec-pos': return recordatorioPosponer(el.dataset.id, Number(el.dataset.d) || 1)
    case 'rec-cal': { const r = st.recordatorios.find(x => x.id === el.dataset.id); return r && recordatorioACalendario(r) }
    case 'seg-pos': { const e = st.estados[h]; if(e){ e.hasta = sumarDias(e.hasta || fechaLocalISO(), Number(el.dataset.d) || 1); guardarEstados(); recalcular(); pintar(); aviso(`⏳ Te aviso ${diaBonito(e.hasta)}`, 'ok') } return }
    case 'nuevo-evento': return abrirEvento({ fecha: el.dataset.f || st.cal.dia })
    case 'cal-mes': { const d = new Date(st.cal.mes.y, st.cal.mes.m + Number(el.dataset.d), 1); st.cal.mes = { y: d.getFullYear(), m: d.getMonth() }; pintar(); return cargarAgenda() }
    case 'cal-hoy': { const d = new Date(); st.cal.mes = { y: d.getFullYear(), m: d.getMonth() }; st.cal.dia = fechaLocalISO(); pintar(); return cargarAgenda() }
    case 'cal-dia': { st.cal.dia = el.dataset.f; const d = new Date(el.dataset.f + 'T12:00'); if(d.getMonth() !== st.cal.mes.m){ st.cal.mes = { y: d.getFullYear(), m: d.getMonth() }; cargarAgenda() } return pintar() }
    case 'cal-vista': st.cal.vista = el.dataset.k; return pintar()
    case 'cal-filtro': st.cal.filtro[el.dataset.k] = !st.cal.filtro[el.dataset.k]; return pintar()
    case 'cal-recargar': return cargarAgenda(true)
    case 'quitar-regla': st.ent.reglasAvanzadas.splice(Number(el.dataset.i), 1); guardarEnt(); recalcular(); pintar(); return aviso('Regla eliminada', 'info')
    case 'permiso-notif': return pedirPermisoNotificaciones()
    case 'chat': st.chat.abierto = !st.chat.abierto; return pintarChat()
    case 'chat-accion': { const m = st.chat.mensajes[el.dataset.m], ac = m?.acciones?.[el.dataset.j]; if(ac){ ac.hecha = true; ejecutarOrden(ac); pintarChat() } return }
    case 'descartar': st.config.descartadas = [...(st.config.descartadas || []), el.dataset.t].slice(-200); guardar({ config: st.config }); recalcular(); return pintar()
    case 'tarjeta': {
      const t = mente.tarjetas.find(x => x.id === el.dataset.t), ac = t?.acciones?.[el.dataset.i]
      if(!ac) return
      const it = ac.ref ? itemDe(ac.ref) : null
      switch(ac.tipo){
        case 'responder': return it && abrirResponder(it)
        case 'seguimiento': return it && abrirResponder(it, { plantilla: misPlantillas().find(p => p.id === 'seguimiento') })
        case 'abrir': return it && abrir(it.hiloId)
        case 'esperar': return it && decidir.esperar(it, ac.dias || 2)
        case 'hecho': if(it){ if(it.esMio){ mover(it.hiloId, 'LEER'); recalcular(); pintar() } else decidir.hecho(it) } return
        case 'ir-bandeja': st.vista = 'bandeja'; st.bandeja = ac.ref; return pintar()
        case 'enfoque': return ejecutarOrden({ tipo: 'z_enfoque' })
        case 'archivar-lote': return decidir.archivarLote(org.por.ARCHIVO)
        case 'onboarding': st.vista = 'asistente'; return pintar()
        case 'tarea': { const tt = tareaDe(ac.ref); return tt ? abrirTarea(tt) : (st.vista = 'tareas', pintar()) }
        case 'ir': st.vista = ac.ref === 'procesos' ? 'tareas' : 'calendario'; return pintar()
        case 'recordatorio-hecho': return recordatorioHecho(ac.ref)
        case 'recordatorio-posponer': return recordatorioPosponer(ac.ref, 1)
        case 'posponer-todo': { const m = hoyMas(1); const l = org.por.ACCION.filter(i => i.nivel !== 'CRITICA'); l.forEach(i => mover(i.hiloId, 'ESPERANDO', m)); recalcular(); pintar(); return aviso(`🌙 ${plural(l.length, 'pendiente')} vuelven mañana a primera hora`, 'ok') }
        case 'regla': if(ac.sug){ agregarRegla(ac.sug.tipo, ac.sug.valor); aviso(ac.sug.tipo === 'vip' ? '⭐ Marcado como VIP' : '🗄 Irá directo a «Para archivar»', 'ok') } return
        case 'descartar': st.config.descartadas = [...(st.config.descartadas || []), t.id]; guardar({ config: st.config }); recalcular(); return pintar()
        default: return
      }
    }
    case 'rol': st.ent = aplicarPerfilRol(st.ent, el.dataset.k); guardarEnt(); recalcular(); pintar(); return aviso('Listo: me configuré para tu rol. Ajusta lo que quieras aquí.', 'ok')
    case 'quitar-tag': st.ent.reglas[el.dataset.k].splice(Number(el.dataset.i), 1); guardarEnt(); recalcular(); return pintar()
    case 'nueva-etq': st.ent.etiquetas = [...(st.ent.etiquetas || []), { nombre: '', descripcion: '' }]; return pintar()
    case 'quitar-etq': st.ent.etiquetas.splice(Number(el.dataset.i), 1); guardarEnt(); recalcular(); return pintar()
    case 'olvidar': st.memoria.splice(Number(el.dataset.i), 1); guardar({ memoria: st.memoria }); return pintar()
  }
}

raiz.addEventListener('click', e => {
  const el = e.target.closest('[data-a]')
  if(!el || !raiz.contains(el)) return
  if(el.closest('.ca-fila__acc, .ca-fila-acc, .ca-menu') || el.tagName === 'BUTTON') e.stopPropagation()
  e.preventDefault()
  accion(el)
})
raiz.addEventListener('submit', e => {
  if(!e.target.matches('[data-chat]')) return
  e.preventDefault()
  const inp = e.target.querySelector('input'), t = inp.value.trim()
  if(t){ inp.value = ''; enviarChat(t) }
})
raiz.addEventListener('input', e => {
  const t = e.target
  if(t.dataset.in === 'qt'){ st.qTareas = t.value; clearTimeout(t._t); t._t = setTimeout(() => { const pos = t.selectionStart; pintar(); const n = $('[data-in="qt"]'); n.focus(); n.setSelectionRange(pos, pos) }, 250) }
  if(t.dataset.in === 'q'){ st.q = t.value; clearTimeout(t._t); t._t = setTimeout(() => { const pos = t.selectionStart; pintar(); const n = $('[data-in="q"]'); n.focus(); n.setSelectionRange(pos, pos) }, 250) }
  if(t.dataset.etq !== undefined){ st.ent.etiquetas[t.dataset.etq][t.dataset.c] = t.value; guardarEnt(); recalcular() }
})
raiz.addEventListener('change', e => {
  const t = e.target
  if(t.dataset.ent){ ponerRuta(st.ent, t.dataset.ent, t.dataset.ent === 'rutinas.diasSeguimiento' ? Number(t.value) : t.value); guardarEnt(); recalcular(); pintarCabecera() }
  if(t.dataset.cfg){ st.config[t.dataset.cfg] = t.value; guardar({ config: st.config }); recalcular(); pintarCabecera() }
  if(t.dataset.reglaOn !== undefined){ const r = st.ent.reglasAvanzadas[Number(t.dataset.reglaOn)]; if(r){ r.activa = t.checked; guardarEnt(); recalcular(); pintar() } }
})
raiz.addEventListener('keydown', e => {
  const t = e.target
  if(t.dataset.tagIn && e.key === 'Enter'){ e.preventDefault(); const v = t.value.trim(); if(v){ agregarRegla(t.dataset.tagIn, v); $(`[data-tag-in="${t.dataset.tagIn}"]`)?.focus() } }
})
// Atajos de teclado (fuera de campos de texto)
document.addEventListener('keydown', e => {
  if(e.target.closest('input, textarea, select, [contenteditable]') || e.ctrlKey || e.metaKey || e.altKey || document.querySelector('.ca-modal')) return
  if(st.enfoque){
    const k = e.key.toLowerCase(), mapa = { escape: 'salir', r: 'r', f: 'f', e: 'e', l: 'l', t: 't', a: 'a', s: 's', arrowright: 's' }
    if(mapa[k]){ e.preventDefault(); decisionEnfoque(mapa[k]) }
    return
  }
  if(e.key === '/'){ e.preventDefault(); st.chat.abierto = true; return pintarChat() }
  if(!st.estado?.conectado) return
  if(e.key === 'Escape'){ if(st.chat.abierto){ st.chat.abierto = false; return pintarChat() } if(st.abierto){ st.abierto = null; return pintar() } }
  if(st.vista !== 'bandeja') return
  const lista = st.q ? buscarConversaciones(st.bandeja === 'TODO' ? org.items : org.por[st.bandeja] || [], st.q) : (org.por[st.bandeja] || [])
  const i = lista.findIndex(x => x.hiloId === st.abierto)
  const it = lista[i]
  const k = e.key.toLowerCase()
  if(k === 'j' || k === 'arrowdown'){ e.preventDefault(); const n = lista[Math.min(lista.length - 1, i + 1)]; if(n) abrir(n.hiloId) }
  else if(k === 'k' || k === 'arrowup'){ e.preventDefault(); const n = lista[Math.max(0, i - 1)]; if(n) abrir(n.hiloId) }
  else if(it && k === 'r') abrirResponder(it)
  else if(it && k === 'e') decidir.esperar(it, 3)
  else if(it && k === 'l') decidir.leer(it)
  else if(it && k === 'a') decidir.hecho(it)
  else if(it && k === 't') convertirEnTarea(it)
})
document.addEventListener('click', e => { if(!e.target.closest('.ca-menu')) raiz.querySelectorAll('.ca-menu.is-abierto').forEach(x => x.classList.remove('is-abierto')) })

// ───────────────────────── Arranque ─────────────────────────

;(async () => {
  pintar()
  try{
    await cargarEstado()
    pintar()
    if(st.estado.conectado){
      cargarAgenda()
      await sincronizar(true)
      irAHash()
      window.addEventListener('hashchange', irAHash)
      // Revisión automática cada 10 minutos mientras la página esté abierta.
      setInterval(() => { if(!document.hidden && !document.querySelector('.ca-modal')) sincronizar(true) }, 10 * 60 * 1000)
    }
  }catch(e){
    $('#ca-main').innerHTML = `<div class="ca-vacio ca-vacio--error"><i class="fas fa-triangle-exclamation"></i><strong>No pude iniciar tu asistente</strong><span>${esc(e.message)}</span></div>`
  }
})()
