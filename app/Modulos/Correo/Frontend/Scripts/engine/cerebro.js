// Cerebro local del asistente — 100% reglas, sin IA, sin costo.
//
// Toma el análisis base de cada correo (emailEngine.js) y le aplica lo que
// cada persona configuró (rol, VIP, palabras clave, ignorar, etiquetas,
// reglas inteligentes, plantillas) para decidir:
//   • en qué bandeja Inbox Zero cae cada conversación:
//       ACCION (te toca) · ESPERANDO (le toca a otro) · LEER (leer luego) · ARCHIVO (no importa)
//   • qué etiquetas lleva y por qué (explicación en palabras simples)
//   • si alguien no te contesta hace días (seguimiento)
//   • qué plantilla sirve para responder
// Gemini queda solo para el chat y para cuando la persona lo pide a mano.
import { correoDeRemitente, nombreDeRemitente } from '../utils/contactoUtils.js'
import { fechaLocalISO } from '../utils/dateUtils.js'

export const BANDEJAS = {
  ACCION: { k: 'ACCION', label: 'Te toca', corto: 'Acción', desc: 'Necesitan que hagas o respondas algo', color: 'var(--c-accion)' },
  ESPERANDO: { k: 'ESPERANDO', label: 'Esperando a otros', corto: 'Esperando', desc: 'Ya hiciste tu parte; falta que te respondan', color: 'var(--c-espera)' },
  LEER: { k: 'LEER', label: 'Leer luego', corto: 'Leer', desc: 'Informativos, copias y boletines', color: 'var(--c-leer)' },
  ARCHIVO: { k: 'ARCHIVO', label: 'Para archivar', corto: 'Archivar', desc: 'Automáticos o cosas que pediste ignorar', color: 'var(--c-archivo)' },
}
// Solo para reglas: completar y sacar de la bandeja con su etiqueta.
BANDEJAS.HECHO = { k: 'HECHO', label: 'Completar y mover', corto: 'Completar', desc: 'Se archivan solos con su etiqueta', color: 'var(--c-zen)' }
export const ORDEN_BANDEJAS = ['ACCION', 'ESPERANDO', 'LEER', 'ARCHIVO']

const NIVELES = ['INFORMATIVA', 'BAJA', 'MEDIA', 'ALTA', 'CRITICA']
const SCORE = { INFORMATIVA: 12, BAJA: 30, MEDIA: 58, ALTA: 78, CRITICA: 92 }
const subirA = (actual, minimo) => NIVELES.indexOf(actual) >= NIVELES.indexOf(minimo) ? actual : minimo

const norm = s => String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '')
const contiene = (texto, aguja) => { const a = norm(aguja).trim(); return !!a && norm(texto).includes(a) }
const palabrasDe = desc => String(desc || '').split(/[,;\n]/).map(x => x.trim()).filter(x => x.length >= 3)

// Reglas de la persona sobre UN correo. No depende de la IA.
export function evaluarPersona(correo, ent){
  const de = correo.remitente || ''
  const asunto = correo.asunto || ''
  const texto = `${asunto}\n${correo.cuerpo || ''}`
  const r = ent?.reglas || {}
  const out = { vip: null, clave: null, ignorar: null, regla: null, etiquetas: [], razones: [] }
  out.vip = (r.vip || []).find(v => contiene(de, v)) || null
  out.clave = (r.palabrasClave || []).find(v => contiene(texto, v) || contiene(de, v)) || null
  out.ignorar = (r.ignorar || []).find(v => contiene(de, v) || contiene(texto, v)) || null
  for(const rg of ent?.reglasAvanzadas || []){
    if(rg.activa === false) continue
    const campo = rg.campo === 'de' ? de : rg.campo === 'asunto' ? asunto : texto
    const ok = rg.campo === 'de' ? contiene(campo, rg.contiene) : norm(rg.contiene).split(/\s+/).filter(Boolean).every(w => norm(campo).includes(w))
    if(ok){ out.regla = rg; break }
  }
  for(const t of ent?.etiquetas || []){
    const pal = [t.nombre, ...palabrasDe(t.descripcion)]
    if(pal.some(p => contiene(texto, p))) out.etiquetas.push(t.nombre)
  }
  if(out.regla?.etiqueta && !out.etiquetas.includes(out.regla.etiqueta)) out.etiquetas.unshift(out.regla.etiqueta)
  if(out.vip) out.razones.push(`viene de ${out.vip} (VIP)`)
  if(out.clave) out.razones.push(`menciona "${out.clave}"`)
  if(out.regla) out.razones.push(`tu regla: "${out.regla.contiene}"`)
  if(out.ignorar && !out.vip) out.razones.push(`pediste ignorar "${out.ignorar}"`)
  return out
}

// Ajusta el análisis base (prioridad/relevancia/acción) con las reglas de la
// persona — así TODA la app (KPIs, bandeja, tareas) respeta lo que configuró.
export function personalizarAnalisis(a, correo, ent){
  if(!ent) return a
  const p = evaluarPersona(correo, ent)
  if(!p.vip && !p.clave && !p.ignorar && !p.regla && !p.etiquetas.length) return a
  let nivel = a.prioridad.nivel
  let relevante = a.relevancia.esRelevante
  if(p.ignorar && !p.vip){ nivel = 'BAJA'; relevante = false }
  if(p.clave) { nivel = subirA(nivel, 'ALTA'); relevante = true }
  if(p.vip) { nivel = subirA(nivel, 'ALTA'); relevante = true }
  if(p.regla?.prioridad) { if(p.regla.prioridad === 'BAJA'){ nivel = 'BAJA' } else { nivel = subirA(nivel, p.regla.prioridad); relevante = true } }
  const score = nivel === a.prioridad.nivel ? a.prioridad.score : SCORE[nivel]
  const requiere = relevante && a.turno.accionEsperadaDe === 'COORDINADORA' && (a.accion.requiereAccion || !!p.vip || !!p.clave || p.regla?.bandeja === 'ACCION')
  return {
    ...a,
    personal: p,
    prioridad: { ...a.prioridad, nivel, score },
    relevancia: { ...a.relevancia, esRelevante: relevante, razon: p.razones[0] || a.relevancia.razon },
    accion: { ...a.accion, requiereAccion: requiere, tipo: requiere ? 'RESPONDER' : a.accion.tipo },
    explicacion: p.razones.length ? `${a.explicacion} • ${p.razones.join(' • ')}` : a.explicacion,
  }
}

const ETIQUETA_SISTEMA = { URGENTE: 'Urgente', INCIDENCIA: 'Incidencia', SOLICITUD: 'Solicitud', SEGUIMIENTO: 'Te preguntan avance', REPROGRAMACION: 'Cambio de fecha', FINALIZACION: 'Cierre', CONFIRMACION: 'Confirmación', NO_RELEVANTE: 'Automático', INFORMATIVO: 'Informativo', RESPUESTA: 'Respuesta' }

export const diasDesde = iso => Math.max(0, Math.floor((Date.now() - new Date(iso).getTime()) / 86400000))

// Clasifica cada CONVERSACIÓN (último mensaje del hilo) en su bandeja.
// estados: decisiones manuales de la persona { [hiloId]: { bandeja, hasta } }
export function organizarBandeja({ analisis, correos, ent, miEmail, estados = {}, diasSeguimiento = 3 }){
  const yo = norm(miEmail)
  const porHilo = new Map()
  for(const c of correos){ const k = c.hiloId || c.id; if(!porHilo.has(k)) porHilo.set(k, []); porHilo.get(k).push(c) }
  const aPorId = new Map(analisis.map(x => [x.correo.id, x.a]))
  const hoy = fechaLocalISO()
  const items = []
  for(const [hiloId, msgs] of porHilo){
    msgs.sort((x, y) => new Date(x.fecha) - new Date(y.fecha))
    const ultimo = msgs[msgs.length - 1]
    const a = aPorId.get(ultimo.id)
    if(!a) continue
    const esMio = !!yo && (norm(correoDeRemitente(ultimo.remitente)) === yo || (ultimo.etiquetas || []).includes('SENT'))
    // Primer mensaje que NO es mío del hilo (el "otro")
    const otro = [...msgs].reverse().find(m => norm(correoDeRemitente(m.remitente)) !== yo) || ultimo
    const p = a.personal || evaluarPersona(ultimo, ent)
    const manual = estados[hiloId]
    let bandeja, motivo
    const vuelve = manual?.hasta && manual.hasta <= hoy
    if(manual?.bandeja === 'TAREA' && !vuelve) continue // ya es una tarea: sale de la bandeja
    // Estado guardado EN GMAIL (etiquetas "Mi Asistente/…" del último mensaje):
    // así lo que decidiste se respeta en cualquier computador. Un mensaje
    // nuevo de la otra persona no trae esas etiquetas → vuelve a clasificarse.
    const enGmail = ultimo.etiquetasApp || []
    if(!manual && (enGmail.includes('Tareas') || (enGmail.includes('Hecho') && !(ultimo.etiquetas || []).includes('INBOX')))) continue
    if(manual?.bandeja && !vuelve){ bandeja = manual.bandeja; motivo = manual.bandeja === 'ESPERANDO' ? (manual.delegadoA ? `Se lo reenviaste a ${manual.delegadoA}${manual.hasta ? ` · te aviso el ${manual.hasta} si no hay novedad` : ''}` : `Lo pusiste en espera${manual.hasta ? ` hasta el ${manual.hasta}` : ''}`) : 'Lo moviste tú' }
    else if(vuelve){ bandeja = 'ACCION'; motivo = manual.delegadoA ? `Volvió: se lo reenviaste a ${manual.delegadoA} y no hay novedad — pregúntale cómo va` : `Volvió hoy: lo dejaste en espera hasta el ${manual.hasta}` }
    else if(enGmail.includes('Esperando')){ bandeja = 'ESPERANDO'; motivo = 'En espera (etiqueta en tu Gmail)' }
    else if(enGmail.includes('Leer luego')){ bandeja = 'LEER'; motivo = 'Lo dejaste para leer luego' }
    else if(p.regla?.bandeja === 'HECHO'){ bandeja = 'ARCHIVO'; motivo = `Tu regla: correos "${p.regla.contiene}" se completan solos` }
    else if(p.regla?.bandeja){ bandeja = p.regla.bandeja; motivo = (bandeja === 'ACCION' && a.accion.requiereAccion && !esMio) ? a.accion.accionEsperada : `Tu regla "${p.regla.contiene}"` }
    else if(p.ignorar && !p.vip){ bandeja = 'ARCHIVO'; motivo = `Pediste ignorar "${p.ignorar}"` }
    else if(esMio){ bandeja = 'ESPERANDO'; motivo = 'Tú escribiste de último; falta que te respondan' }
    else if(a.clasificacion.tipo === 'NO_RELEVANTE'){ bandeja = /newsletter|promoci|bolet/i.test(a.clasificacion.razon) ? 'LEER' : 'ARCHIVO'; motivo = a.clasificacion.razon }
    else if(a.accion.requiereAccion || (a.turno.accionEsperadaDe === 'COORDINADORA' && (p.vip || p.clave) )){ bandeja = 'ACCION'; motivo = a.accion.accionEsperada }
    else if(a.clasificacion.tipo === 'REPROGRAMACION' && a.turno.accionEsperadaDe === 'COORDINADORA' && !a.destinatarios?.esCC){ bandeja = 'ACCION'; motivo = 'Confirmar el cambio de fecha que proponen' }
    else if(a.destinatarios?.esCC){ bandeja = 'LEER'; motivo = 'Estás en copia' }
    else if(['FINALIZACION', 'CONFIRMACION'].includes(a.clasificacion.tipo)){ bandeja = 'LEER'; motivo = 'Confirmación o cierre — basta con leerlo' }
    else { bandeja = 'LEER'; motivo = 'Informativo, sin acción para ti' }

    const etiquetas = [...new Set([...(p.etiquetas || []), ETIQUETA_SISTEMA[a.clasificacion.tipo]].filter(Boolean))].slice(0, 4)
    const diasEsperando = esMio ? diasDesde(ultimo.fecha) : 0
    items.push({
      hiloId, correo: ultimo, a, mensajes: msgs.length, bandeja, motivo, etiquetas, esMio, otro,
      contacto: nombreDeRemitente(esMio ? (ultimo.destinatarios?.[0] || otro.remitente) : ultimo.remitente),
      contactoEmail: esMio ? correoDeRemitente(ultimo.destinatarios?.[0] || '') : correoDeRemitente(ultimo.remitente),
      diasEsperando, necesitaSeguimiento: bandeja === 'ESPERANDO' && esMio && diasEsperando >= diasSeguimiento,
      delegadoA: manual?.delegadoA || null, delegadoEmail: manual?.delegadoEmail || null,
      vip: !!p.vip, vuelve, regla: p.regla || null, noLeido: (ultimo.etiquetas || []).includes('UNREAD'),
      nivel: a.prioridad.nivel, score: a.prioridad.score, fechaLimite: a.fechas?.fechaCalculada || null,
    })
  }
  const orden = (x, y) => (y.vuelve - x.vuelve) || (y.vip - x.vip) || (y.score - x.score) || (new Date(y.correo.fecha) - new Date(x.correo.fecha))
  items.sort(orden)
  const por = Object.fromEntries(ORDEN_BANDEJAS.map(k => [k, items.filter(i => i.bandeja === k)]))
  por.ESPERANDO.sort((x, y) => y.diasEsperando - x.diasEsperando)
  return { items, por, total: items.length }
}

// ---------- Plantillas ----------
function siguienteHabil(){
  const d = new Date(); d.setDate(d.getDate() + 1)
  while([0, 6].includes(d.getDay())) d.setDate(d.getDate() + 1)
  return d.toLocaleDateString('es-CO', { weekday: 'long', day: 'numeric', month: 'long' })
}
export function rellenarPlantilla(cuerpo, { correo, session, ent, nombreDestino }){
  const nombre = (nombreDestino || nombreDeRemitente(correo?.remitente || '') || '').split(' ')[0] || ''
  const firma = ent?.estilo?.firma?.trim() || `Saludos,\n${session?.nombre || ''}`.trim()
  return String(cuerpo || '')
    .replace(/\{nombre\}/g, nombre)
    .replace(/\{asunto\}/g, (correo?.asunto || '').replace(/^(re|fwd?):\s*/i, ''))
    .replace(/\{fecha_manana\}/g, siguienteHabil())
    .replace(/\{hoy\}/g, new Date().toLocaleDateString('es-CO', { day: 'numeric', month: 'long' }))
    .replace(/\{mi_nombre\}/g, session?.nombre || '')
    .replace(/\{firma\}/g, firma)
    .replace(/Hola ,/g, 'Hola,')
}
// Qué plantilla sirve para este correo (por tipo), sin IA.
export function plantillaSugerida(item, plantillas = []){
  if(!plantillas.length) return null
  const porId = id => plantillas.find(p => p.id === id)
  if(item?.necesitaSeguimiento || item?.bandeja === 'ESPERANDO') return porId('seguimiento') || null
  const t = item?.a?.clasificacion?.tipo
  const etq = (item?.etiquetas || []).map(norm)
  const propia = plantillas.find(p => p.atajo && etq.some(e => e.includes(norm(p.atajo))))
  if(propia) return propia
  if(t === 'SOLICITUD' || t === 'URGENTE') return porId('acuse') || plantillas[0]
  if(t === 'FINALIZACION' || t === 'CONFIRMACION') return porId('confirmar') || null
  if(t === 'INCIDENCIA') return porId('acuse') || null
  return porId('acuse') || null
}

// ---------- Aprende solo: sugiere reglas a partir de patrones ----------
export function sugerirReglas({ organizado, ent, miEmail }){
  const yo = norm(miEmail)
  const porRem = new Map()
  for(const it of organizado.items){
    const e = norm(correoDeRemitente(it.correo.remitente))
    if(!e || e === yo) continue
    const r = porRem.get(e) || { email: e, nombre: nombreDeRemitente(it.correo.remitente), total: 0, archivo: 0, accion: 0, altas: 0 }
    r.total += it.mensajes
    if(it.bandeja === 'ARCHIVO' || it.bandeja === 'LEER') r.archivo++
    if(it.bandeja === 'ACCION') r.accion++
    if(['ALTA', 'CRITICA'].includes(it.nivel)) r.altas++
    porRem.set(e, r)
  }
  const ya = new Set([...(ent?.reglas?.vip || []), ...(ent?.reglas?.ignorar || [])].map(norm))
  const descartadas = new Set(ent?.sugerenciasDescartadas || [])
  const out = []
  for(const r of porRem.values()){
    if(ya.has(r.email)) continue
    const dominio = r.email.split('@')[1] || ''
    if(r.total >= 3 && r.archivo >= 2 && r.accion === 0 && !descartadas.has(`ign:${r.email}`)) out.push({ id: `ign:${r.email}`, tipo: 'ignorar', valor: r.email, texto: `${r.nombre} te escribe seguido y nunca necesita acción. ¿Lo mando directo a "Para archivar"?` })
    else if(r.altas >= 2 && !descartadas.has(`vip:${r.email}`) && !ya.has(dominio)) out.push({ id: `vip:${r.email}`, tipo: 'vip', valor: r.email, texto: `${r.nombre} suele escribirte cosas importantes. ¿Lo marco como VIP para que nunca se te pase?` })
  }
  return out.slice(0, 3)
}

// ---------- Reglas desde un correo ("todos los parecidos a este…") ----------
const VACIAS = new Set(['re','rv','fw','fwd','tr','de','del','la','el','los','las','un','una','y','o','en','para','por','con','a','al','su','sus','que','se','es','no','mi','tu','solicitud','correo','asunto','urgente','importante','hola','buenos','dias','favor','enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre','semana','mes','hoy'])
// Palabras que identifican el asunto, sin números, fechas ni "Re:".
export function palabrasClaveAsunto(asunto){
  return norm(asunto).replace(/^((re|rv|fwd?|tr)\s*:\s*)+/g, '').replace(/[0-9#./\\:_-]+/g, ' ')
    .split(/\s+/).filter(w => w.length > 2 && !VACIAS.has(w)).slice(0, 4).join(' ')
}
export function criteriosDe(item){
  const email = String(item.esMio ? item.contactoEmail : correoDeRemitente(item.correo.remitente) || '').toLowerCase()
  const dominio = email.includes('@') ? '@' + email.split('@')[1] : ''
  const genericos = /@(gmail|hotmail|outlook|yahoo|live|icloud)\./i.test(dominio)
  return [
    email && { k: 'remitente', campo: 'de', contiene: email, label: `De ${email}` },
    dominio && !genericos && { k: 'dominio', campo: 'de', contiene: dominio, label: `De cualquiera de ${dominio}` },
    { k: 'asunto', campo: 'asunto', contiene: palabrasClaveAsunto(item.correo.asunto) || norm(item.correo.asunto).slice(0, 40), label: 'Con un asunto parecido' },
  ].filter(Boolean)
}
// ¿Esta conversación cumple la condición? (todas las palabras del asunto deben estar)
export function cumpleCondicion(item, { campo, contiene }){
  const c = item.correo
  if(campo === 'de') return contiene.split(/\s+/).some(t => t && norm(`${c.remitente} ${item.contactoEmail}`).includes(norm(t)))
  const texto = norm(campo === 'asunto' ? c.asunto : `${c.asunto} ${c.cuerpo}`)
  const pals = norm(contiene).split(/\s+/).filter(Boolean)
  return pals.length > 0 && pals.every(w => texto.includes(w))
}
