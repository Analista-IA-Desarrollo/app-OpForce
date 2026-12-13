// El "agente vivo": decide qué decirte, cuándo y con qué botón — sin IA.
// Mira tu bandeja organizada (cerebro.js), tareas, seguimientos,
// recordatorios y tus horarios de revisión, y arma:
//   • su ánimo (zen / atento / alerta) — el orbe cambia de color
//   • un titular de una sola frase con lo más importante
//   • tarjetas proactivas con la acción ya lista (un clic)
import { fechaLocalISO } from '../utils/dateUtils.js'

const CERRADOS = ['COMPLETADO', 'CERRADO', 'CANCELADO']
const plural = (n, s, p = s + 's') => `${n} ${n === 1 ? s : p}`
const corto = (t, n = 60) => { const s = String(t || '').replace(/^(re|fwd?):\s*/i, ''); return s.length > n ? s.slice(0, n - 1) + '…' : s }

export function saludo(d = new Date()){
  const h = d.getHours()
  return h < 12 ? 'Buenos días' : h < 19 ? 'Buenas tardes' : 'Buenas noches'
}

const aMin = hhmm => { const [h, m] = String(hhmm).split(':').map(Number); return h * 60 + (m || 0) }
// Rutina actual (dentro de los 30 min siguientes a una hora de revisión) y la próxima.
export function estadoRutina(horas = [], ahora = new Date()){
  const min = ahora.getHours() * 60 + ahora.getMinutes()
  const actual = horas.find(h => min >= aMin(h) && min < aMin(h) + 30) || null
  const proxima = horas.find(h => aMin(h) > min) || null
  return { actual, proxima }
}

export function pensar({ organizado, procesos = [], seguimientosFlat = [], recordatorios = [], ent, progreso, sugerencias = [], descartadas = [], nombre = '', ahora = new Date(), horarioFin = '18:00', nivel = 'normal', diasVencePronto = 2, autoArchivar = false }){
  const hoy = fechaLocalISO(ahora)
  const { por } = organizado
  const accion = por.ACCION || [], espera = por.ESPERANDO || [], leer = por.LEER || [], archivo = por.ARCHIVO || []
  const urgentes = accion.filter(i => i.nivel === 'CRITICA')
  const vuelven = accion.filter(i => i.vuelve)
  const sinRespuesta = espera.filter(i => i.necesitaSeguimiento)
  const abiertas = procesos.filter(p => !CERRADOS.includes(p.estado))
  const vencidas = abiertas.filter(p => p.fechaLimite && p.fechaLimite < hoy)
  const vencenHoy = abiertas.filter(p => p.fechaLimite === hoy)
  const recHoy = recordatorios.filter(r => r.fecha && r.fecha <= hoy && !r.hecho)
  const segHoy = seguimientosFlat.filter(s => ['VENCIDO', 'PROXIMO', 'PENDIENTE'].includes(s.estado) && s.fecha && s.fecha <= hoy)
  const rutina = estadoRutina(ent?.rutinas?.horas || [], ahora)

  const animo = urgentes.length || vencidas.length ? 'alerta' : (accion.length || sinRespuesta.length || vencenHoy.length || recHoy.length) ? 'atento' : 'zen'

  // Titular: UNA frase, lo más importante primero.
  let titular, detalle
  if(urgentes.length){ titular = `${plural(urgentes.length, 'cosa urgente', 'cosas urgentes')}. Empieza por "${corto(urgentes[0].correo.asunto, 48)}".`; detalle = urgentes[0].motivo }
  else if(vuelven.length){ titular = `Hoy vuelve "${corto(vuelven[0].correo.asunto, 48)}" — lo dejaste en espera.`; detalle = 'Decide si ya puedes cerrarlo o si toca insistir.' }
  else if(accion.length){ titular = `Te ${accion.length === 1 ? 'toca' : 'tocan'} ${plural(accion.length, 'conversación', 'conversaciones')}. Con ${Math.max(5, accion.length * 2)} minutos las despachas.`; detalle = `La primera: "${corto(accion[0].correo.asunto, 56)}".` }
  else if(sinRespuesta.length){ titular = `Todo lo tuyo está al día. ${plural(sinRespuesta.length, 'persona no te ha', 'personas no te han')} respondido.`; detalle = 'Un recordatorio amable y listo.' }
  else { titular = 'Bandeja en cero. Todo lo que dependía de ti está hecho.'; detalle = espera.length ? `Estás esperando ${plural(espera.length, 'respuesta')}; yo te aviso si se demoran.` : 'Aprovecha para adelantar lo que tengas en tareas.' }

  const T = []
  const add = t => { if(!descartadas.includes(t.id)) T.push(t) }

  if(!ent?.rol) add({ id: 'rol', tono: 'idea', icono: 'Wand2', titulo: 'Dime tu rol y me configuro solo', texto: 'Cargo palabras clave, etiquetas, plantillas y horarios pensados para tu trabajo. Toma 10 segundos.', acciones: [{ tipo: 'onboarding', label: 'Elegir mi rol', primaria: true }] })

  for(const i of urgentes.slice(0, 2)) add({ id: `urg:${i.hiloId}`, tono: 'alerta', icono: 'Flame', titulo: corto(i.correo.asunto, 70), texto: `${i.contacto} · ${i.motivo}`, acciones: [{ tipo: 'responder', ref: i.hiloId, label: 'Responder', primaria: true }, { tipo: 'abrir', ref: i.hiloId, label: 'Ver' }] })

  for(const i of vuelven.slice(0, 2)) add({ id: `vuelve:${i.hiloId}`, tono: 'atento', icono: 'AlarmClock', titulo: `Volvió: ${corto(i.correo.asunto, 60)}`, texto: i.motivo, acciones: [{ tipo: 'responder', ref: i.hiloId, label: 'Responder', primaria: true }, { tipo: 'esperar', ref: i.hiloId, dias: 2, label: '+2 días' }, { tipo: 'hecho', ref: i.hiloId, label: 'Ya está' }] })

  if(vencidas.length || vencenHoy.length){
    const lista = [...vencidas, ...vencenHoy]
    add({ id: `venc:${hoy}:${lista.length}`, tono: vencidas.length ? 'alerta' : 'atento', icono: 'CalendarClock', titulo: vencidas.length ? `${plural(vencidas.length, 'tarea vencida', 'tareas vencidas')}${vencenHoy.length ? ` y ${vencenHoy.length} vence${vencenHoy.length === 1 ? '' : 'n'} hoy` : ''}` : `${plural(vencenHoy.length, 'tarea vence', 'tareas vencen')} hoy`, texto: lista.slice(0, 3).map(p => `• ${corto(p.titulo, 54)}`).join('\n'), acciones: [{ tipo: 'tarea', ref: lista[0].id, label: 'Abrir la primera', primaria: true }, { tipo: 'ir', ref: 'procesos', label: 'Ver tareas' }] })
  }

  // Vence pronto (según tu ajuste de "Vence pronto", en días).
  const limite = fechaLocalISO(new Date(ahora.getTime() + Math.max(1, diasVencePronto) * 86400000))
  const pronto = abiertas.filter(p => p.fechaLimite && p.fechaLimite > hoy && p.fechaLimite <= limite)
  if(pronto.length) add({ id: `pronto:${hoy}:${pronto.length}`, tono: 'atento', icono: 'CalendarClock', titulo: `${plural(pronto.length, 'tarea vence', 'tareas vencen')} en los próximos ${plural(diasVencePronto, 'día')}`, texto: pronto.slice(0, 3).map(p => `• ${corto(p.titulo, 50)} — ${p.fechaLimite}`).join('\n'), acciones: [{ tipo: 'tarea', ref: pronto[0].id, label: 'Abrir la primera', primaria: true }, { tipo: 'ir', ref: 'procesos', label: 'Ver tareas' }] })

  for(const i of sinRespuesta.slice(0, 3)) add({ id: `seg:${i.hiloId}:${i.diasEsperando}`, tono: 'atento', icono: 'Hourglass', titulo: `${i.contacto} no responde hace ${plural(i.diasEsperando, 'día')}`, texto: `"${corto(i.correo.asunto, 64)}" — ¿le escribo un recordatorio amable?`, acciones: [{ tipo: 'seguimiento', ref: i.hiloId, label: 'Escribir recordatorio', primaria: true }, { tipo: 'esperar', ref: i.hiloId, dias: 3, label: 'Esperar 3 días más' }, { tipo: 'hecho', ref: i.hiloId, label: 'Ya respondió' }] })

  for(const r of recHoy.slice(0, 2)) add({ id: `rec:${r.id}`, tono: 'atento', icono: 'BellRing', titulo: 'Me pediste recordarte', texto: r.texto, acciones: [{ tipo: 'recordatorio-hecho', ref: r.id, label: 'Hecho', primaria: true }, { tipo: 'recordatorio-posponer', ref: r.id, label: 'Mañana' }] })

  if(segHoy.length) add({ id: `segp:${hoy}:${segHoy.length}`, tono: 'atento', icono: 'RefreshCw', titulo: `${plural(segHoy.length, 'seguimiento programado', 'seguimientos programados')} para hoy`, texto: segHoy.slice(0, 3).map(s => `• ${corto(s.titulo, 54)}`).join('\n'), acciones: [{ tipo: 'ir', ref: 'seguimientos', label: 'Revisarlos', primaria: true }] })

  if(rutina.actual) add({ id: `rut:${hoy}:${rutina.actual}`, tono: 'idea', icono: 'Coffee', titulo: `Es tu revisión de las ${rutina.actual}`, texto: accion.length ? `${plural(accion.length, 'conversación espera', 'conversaciones esperan')} tu decisión. Modo enfoque: una a la vez, sin distracciones.` : 'No hay nada pendiente. Revisión hecha ✔', acciones: accion.length ? [{ tipo: 'enfoque', label: 'Empezar modo enfoque', primaria: true }] : [] })

  // Cierre del día: la última hora del horario, deja todo ordenado para mañana.
  const minAhora = ahora.getHours() * 60 + ahora.getMinutes()
  const noUrgentes = accion.filter(i => i.nivel !== 'CRITICA')
  // (Solo Proactiva; en Autónoma lo hace sola sin preguntar.)
  if(nivel === 'proactivo' && minAhora >= aMin(horarioFin) - 60 && minAhora <= aMin(horarioFin) + 120 && noUrgentes.length)
    add({ id: `cierre:${hoy}`, tono: 'idea', icono: 'Moon', titulo: 'Cerremos el día', texto: `Hoy despachaste ${plural(progreso?.procesados || 0, 'conversación', 'conversaciones')}. Quedan ${plural(noUrgentes.length, 'pendiente no urgente', 'pendientes no urgentes')}: ¿te los dejo para mañana a primera hora? Así sales con la bandeja en cero.`, acciones: [{ tipo: 'posponer-todo', label: 'Sí, para mañana', primaria: true }, { tipo: 'enfoque', label: 'Despacharlos ahora' }] })

  if(archivo.length >= 3 && !autoArchivar) add({ id: `arch:${hoy}:${archivo.length}`, tono: 'idea', icono: 'Archive', titulo: `Puedo archivar ${archivo.length} correos automáticos`, texto: 'Notificaciones y cosas que pediste ignorar. Quedan en "Archivados" por si acaso.', acciones: [{ tipo: 'archivar-lote', label: `Archivar ${archivo.length}`, primaria: true }, { tipo: 'ir-bandeja', ref: 'ARCHIVO', label: 'Revisar primero' }] })

  if(leer.length >= 5) add({ id: `leer:${hoy}`, tono: 'zen', icono: 'BookOpen', titulo: `${leer.length} para leer con calma`, texto: 'Copias, boletines y confirmaciones. No requieren respuesta; dales 15 minutos cuando tengas un hueco.', acciones: [{ tipo: 'ir-bandeja', ref: 'LEER', label: 'Ver lista' }] })

  for(const s of sugerencias) add({ id: `sug:${s.id}`, tono: 'idea', icono: 'Lightbulb', titulo: 'Aprendí algo de tu correo', texto: s.texto, acciones: [{ tipo: 'regla', ref: s.id, sug: s, label: s.tipo === 'vip' ? 'Sí, VIP' : 'Sí, ignorar', primaria: true }, { tipo: 'descartar', label: 'No' }] })

  if(!accion.length && !urgentes.length) add({ id: `zero:${hoy}`, tono: 'zen', icono: 'PartyPopper', titulo: progreso?.racha > 1 ? `¡Bandeja en cero! Racha de ${progreso.racha} días` : '¡Bandeja en cero!', texto: progreso?.procesados ? `Hoy despachaste ${plural(progreso.procesados, 'conversación', 'conversaciones')}.` : 'Nada pendiente de tu lado.', acciones: [] })

  const peso = { alerta: 0, atento: 1, idea: 2, zen: 3 }
  T.sort((a, b) => peso[a.tono] - peso[b.tono])
  // Discreta: solo lo urgente (y la invitación a elegir rol).
  const visibles = nivel === 'minimo' ? T.filter(t => t.tono === 'alerta' || t.id === 'rol') : T

  return {
    animo, titular, detalle, rutina,
    tarjetas: visibles.slice(0, nivel === 'proactivo' || nivel === 'autonomo' ? 9 : 7), nivel,
    conteo: { accion: accion.length, espera: espera.length, leer: leer.length, archivo: archivo.length, urgentes: urgentes.length, sinRespuesta: sinRespuesta.length, vencidas: vencidas.length, vencenHoy: vencenHoy.length },
  }
}

// Respuesta local (sin IA) a preguntas típicas del chat cuando Gemini no está
// o para ahorrar: "qué tengo", "quién no me ha respondido", "qué vence hoy".
export function responderLocal(pregunta, mente, organizado){
  const q = String(pregunta || '').toLowerCase()
  const lista = (arr, f) => arr.slice(0, 5).map(f).join('\n')
  if(/no (me )?(ha|han) respond|esperando|sin respuesta|seguimiento/.test(q)){
    const e = organizado.por.ESPERANDO
    return e.length ? `Estás esperando ${plural(e.length, 'respuesta')}:\n${lista(e, i => `• ${i.contacto} — "${corto(i.correo.asunto, 50)}" (${plural(i.diasEsperando, 'día')})`)}` : 'No estás esperando respuesta de nadie. 👌'
  }
  if(/venc|hoy|agenda/.test(q)) return `${mente.conteo.vencidas ? `⚠️ ${plural(mente.conteo.vencidas, 'tarea vencida', 'tareas vencidas')}. ` : ''}${mente.conteo.vencenHoy ? `${plural(mente.conteo.vencenHoy, 'tarea vence', 'tareas vencen')} hoy.` : 'Nada vence hoy.'}`
  if(/urgent/.test(q)){ const u = organizado.por.ACCION.filter(i => i.nivel === 'CRITICA'); return u.length ? `Urgente:\n${lista(u, i => `• "${corto(i.correo.asunto, 56)}" — ${i.contacto}`)}` : 'No hay nada urgente ahora mismo.' }
  if(/pendiente|tengo|toca|resumen|qu[eé] hago/.test(q)){
    const a = organizado.por.ACCION
    return a.length ? `${mente.titular}\n\nTe toca:\n${lista(a, i => `• "${corto(i.correo.asunto, 50)}" — ${i.contacto}`)}${a.length > 5 ? `\n…y ${a.length - 5} más.` : ''}` : mente.titular
  }
  return null
}
