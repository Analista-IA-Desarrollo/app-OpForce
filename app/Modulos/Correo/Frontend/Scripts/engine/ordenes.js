// Órdenes en lenguaje natural para el asistente — SIN IA.
// Entiende frases cortas del día a día y las convierte en acciones con
// botón de confirmar (las que cambian tu correo) o las hace al instante
// (las que solo te llevan a algún lado):
//   "archiva lo de Juan" · "ya hice lo de nómina" · "responde a Laura que sí"
//   "espera lo de Mónica 3 días" · "deja para leer el boletín"
//   "convierte en tarea lo de facturas" · "muéstrame lo de nómina"
//   "reenvía lo de nómina a Juan" · "modo enfoque" · "abre el calendario" · "¿qué hago ahora?"
const norm = s => String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').trim()
const corto = (t, n = 56) => { const s = String(t || '').replace(/^(re|fwd?):\s*/i, ''); return s.length > n ? s.slice(0, n - 1) + '…' : s }

const NUMEROS = { un: 1, una: 1, uno: 1, dos: 2, tres: 3, cuatro: 4, cinco: 5, seis: 6, siete: 7, ocho: 8, diez: 10, quince: 15 }
function diasDe(q){
  if(/manana/.test(q)) return 1
  if(/semana/.test(q) && !/\d/.test(q)) return 7
  const m = q.match(/(\d+|un|una|uno|dos|tres|cuatro|cinco|seis|siete|ocho|diez|quince)\s*(dia|dias|semana|semanas)/)
  if(m){ const n = Number(m[1]) || NUMEROS[m[1]] || 1; return /semana/.test(m[2]) ? n * 7 : n }
  const dias = { lunes: 1, martes: 2, miercoles: 3, jueves: 4, viernes: 5 }
  const d = Object.keys(dias).find(k => q.includes(k))
  if(d){ const hoy = new Date().getDay(); return ((dias[d] - hoy + 7) % 7) || 7 }
  return 2
}

// Qué conversación(es) menciona: "lo de Juan", "a Laura", "el de nómina"…
function objetivo(q){
  const m = q.match(/(?:lo|los|el|la|las)\s+de(?:l)?\s+(.+)|(?:\ba|\bpara|\bcon)\s+([a-z0-9@._ -]{3,})/)
  let t = (m?.[1] || m?.[2] || '').replace(/\s+(que|por|en|hasta|durante|\d+|un|una|dos|tres|manana|la semana).*$/, '').trim()
  return t.replace(/^(el|la|los|las)\s+/, '')
}
export function buscarConversaciones(items, termino){
  const t = norm(termino)
  if(!t) return []
  const palabras = t.split(/\s+/).filter(p => p.length > 2)
  const puntuar = it => {
    const campos = norm(`${it.contacto} ${it.contactoEmail} ${it.correo.asunto} ${(it.etiquetas || []).join(' ')}`)
    let s = 0
    if(norm(it.contacto).includes(t)) s += 5
    if(norm(it.correo.asunto).includes(t)) s += 4
    for(const p of palabras) if(campos.includes(p)) s += 1
    return s
  }
  return items.map(it => ({ it, s: puntuar(it) })).filter(x => x.s > 0).sort((a, b) => b.s - a.s).map(x => x.it)
}

const IR = [
  [/calendario|agenda/, 'calendario', 'el calendario'], [/tarea/, 'procesos', 'tus tareas'], [/seguimiento/, 'seguimientos', 'seguimientos'],
  [/contacto/, 'contactos', 'contactos'], [/estadistic|numeros|metricas/, 'estadisticas', 'estadísticas'], [/configura|ajuste|mi asistente|regla|plantilla/, 'configuracion', 'Mi asistente'],
  [/bandeja|correo|inbox/, 'inbox', 'tu bandeja'], [/inicio|hoy/, 'dashboard', 'Hoy'],
]

// Devuelve null si no es una orden (el chat sigue con su lógica normal), o
// { texto, acciones:[{tipo, descripcion, auto?, ...}] }.
export function interpretarOrden(pregunta, { organizado }){
  const q = norm(pregunta)
  const todos = organizado.items

  if(/^(modo enfoque|enfoque|empecemos|empezar|arranquemos|vamos)\b/.test(q) || /modo enfoque/.test(q))
    return { texto: organizado.por.ACCION.length ? `Listo. ${organizado.por.ACCION.length} conversaciones, una a la vez. Usa R, E, L, T o A.` : 'No hay nada que te toque ahora. 🎉', acciones: organizado.por.ACCION.length ? [{ tipo: 'z_enfoque', descripcion: 'Abrir modo enfoque', auto: true }] : [] }

  if(/que hago|por donde empiezo|que sigue|siguiente paso|ayudame a empezar/.test(q)){
    const a = organizado.por.ACCION[0], e = organizado.por.ESPERANDO.find(i => i.necesitaSeguimiento)
    if(a) return { texto: `Empieza por "${corto(a.correo.asunto)}" de ${a.contacto}.\n${a.motivo}.`, acciones: [{ tipo: 'z_responder', hiloId: a.hiloId, descripcion: `Responder a ${a.contacto}`, auto: false }, { tipo: 'z_enfoque', descripcion: 'O despacharlas todas en modo enfoque' }] }
    if(e) return { texto: `Lo tuyo está al día. ${e.contacto} no responde hace ${e.diasEsperando} días.`, acciones: [{ tipo: 'z_seguimiento', hiloId: e.hiloId, descripcion: `Escribirle un recordatorio a ${e.contacto}` }] }
    return { texto: 'Nada pendiente de tu lado. Puedes revisar "Leer luego" o adelantar tareas.', acciones: [{ tipo: 'z_ir', tab: 'inbox', bandeja: 'LEER', descripcion: 'Ver "Leer luego"' }] }
  }

  // Ir a una sección
  if(/^(abre|abrir|ve a|ir a|llevame a|muestrame el|muestrame la|ensename)\b/.test(q) && !/lo de|los de|correo de|correos de/.test(q)){
    const d = IR.find(([re]) => re.test(q))
    if(d) return { texto: `Te llevo a ${d[2]}.`, acciones: [{ tipo: 'z_ir', tab: d[1], descripcion: `Ir a ${d[2]}`, auto: true }] }
  }

  // Buscar / mostrar
  if(/^(muestrame|busca|buscar|encuentra|donde esta|ver)\b/.test(q)){
    const t = objetivo(q) || q.replace(/^(muestrame|busca|buscar|encuentra|donde esta|ver)\s+/, '').replace(/^(los correos|el correo|correos|lo)\s+(de|del)\s+/, '')
    const r = buscarConversaciones(todos, t)
    return { texto: r.length ? `Encontré ${r.length} conversación${r.length === 1 ? '' : 'es'} sobre "${t}":\n${r.slice(0, 4).map(i => `• ${corto(i.correo.asunto, 46)} — ${i.contacto}`).join('\n')}` : `No encontré nada sobre "${t}".`, acciones: r.length ? [{ tipo: 'z_ir', tab: 'inbox', bandeja: 'TODO', q: t, descripcion: 'Verlas en la bandeja', auto: true }] : [] }
  }

  // Enseñar una regla: "todos los correos de facturación muévelos a factura",
  // "los correos como el de Juan a completados", "crea una regla para lo de nómina"
  const mr = q.match(/^(?:crea(?:r)? una regla (?:para|con)\s+|todos los correos\s+|todo lo\s+|los correos\s+)(?:(?:de|del|que digan|con|como (?:el|los) de|parecidos a(?: los de)?)\s+)?(.+?)(?:\s+(?:muevelos|mandalos|ponlos|pasalos|llevalos|marcalos|archivalos))?(?:\s+(?:a|en|como|para|al)\s+(?:la etiqueta\s+|la bandeja\s+|)(.+))?$/)
  if(mr && /^(crea|todos los|todo lo|los correos)/.test(q)){
    const termino = mr[1].replace(/^(lo|los|el|la)\s+de\s+/, '').trim()
    const r = buscarConversaciones(todos, termino)
    if(!r.length) return { texto: `No encontré correos sobre "${termino}" para tomar de ejemplo. Abre uno parecido y usa "⚡ Crear regla".`, acciones: [] }
    const destino = (mr[2] || '').trim()
    return { texto: `Tomo de ejemplo "${corto(r[0].correo.asunto, 50)}" (${r.length} parecido${r.length === 1 ? '' : 's'}). Revisa la regla y confírmala:`, acciones: [{ tipo: 'z_regla', hiloId: r[0].hiloId, destino, descripcion: 'Abrir la regla', auto: true }] }
  }

  // Reenviar / delegar: "reenvía lo de nómina a juan@x.com", "pásale a Laura lo de facturas",
  // "reenvíale a Juan el correo de Mónica", "delega lo de compras a Pedro"
  if(/^(reenvia|reenviar|reenviale|reenvialo|pasale|pasa(lo)?\s+a|delega|delegar|delegale|mandale|manda(lo)?\s+a)\b/.test(q)){
    const email = (pregunta.match(/[\w.+-]+@[\w-]+(\.[\w-]+)+/) || [''])[0].toLowerCase()
    const sinEmail = email ? q.replace(norm(email), ' ') : q
    // Persona: "a Juan" (lo que no sea "lo de …"); tema: "lo de …" / "el correo de …"
    const tema = (sinEmail.match(/(?:lo|los|el|la|las)\s+(?:correo\s+|correos\s+)?de(?:l)?\s+([a-z0-9ñ ._-]+?)(?=\s+a\s+|\s+para\s+|$)/) || [])[1] || ''
    const persona = email || ((sinEmail.replace(/(?:lo|los|el|la|las)\s+(?:correo\s+|correos\s+)?de(?:l)?\s+[a-z0-9ñ ._-]+?(?=\s+a\s+|\s+para\s+|$)/, ' ').match(/\b(?:a|para)\s+([a-z0-9ñ._-]{2,})/) || [])[1] || '')
    const t = tema.trim()
    const quien = persona.includes('@') ? persona : persona.replace(/^./, c => c.toUpperCase())
    if(!t) return { texto: '¿Qué correo reenvío? Dime por ejemplo "reenvía lo de nómina a Juan".', acciones: [] }
    const r = buscarConversaciones(todos, t).slice(0, 3)
    if(!r.length) return { texto: `No encontré ninguna conversación sobre "${t}".`, acciones: [] }
    return {
      texto: r.length === 1 ? `Lo preparo${quien ? ` para ${quien}` : ''}; tú lo revisas y confirmas:` : `Encontré ${r.length}. ¿Cuál reenvío?`,
      acciones: r.map(i => ({ tipo: 'z_reenviar', hiloId: i.hiloId, para: persona, auto: r.length === 1, descripcion: `Reenviar "${corto(i.correo.asunto, 38)}"${quien ? ` a ${quien}` : ''}${r.length > 1 ? ` — ${i.contacto}` : ''}` })),
    }
  }

  // Acciones sobre una conversación
  const verbos = [
    { re: /^(archiva|archivar|ya (hice|termine|respondi|quedo|resolvi)|marca(lo)? (como )?(hecho|listo)|listo lo|hecho lo|cierra|cerrar)/, tipo: 'z_hecho', txt: i => `Marcar como hecho y archivar "${corto(i.correo.asunto, 40)}"` },
    { re: /^(responde|responder|contesta|contestar|escribele|escribe a|respondele)/, tipo: 'z_responder', txt: i => `Abrir respuesta a ${i.contacto}: "${corto(i.correo.asunto, 36)}"` },
    { re: /^(espera|esperar|pospon|posponer|recuerdame lo|avisame (de|si) lo|deja en espera)/, tipo: 'z_esperar', txt: (i, q) => `Poner en espera "${corto(i.correo.asunto, 36)}" ${diasDe(q) === 1 ? 'hasta mañana' : `${diasDe(q)} días`}` },
    { re: /^(deja (para|lo para) leer|leer luego|para leer|lee luego)/, tipo: 'z_leer', txt: i => `Mover a "Leer luego": "${corto(i.correo.asunto, 40)}"` },
    { re: /^(convierte|conviertelo|haz (una )?tarea|crea (una )?tarea (de|con)|tarea de)/, tipo: 'z_tarea', txt: i => `Convertir en tarea: "${corto(i.correo.asunto, 40)}"` },
  ]
  const v = verbos.find(x => x.re.test(q))
  if(v){
    const t = objetivo(q)
    if(!t) return { texto: '¿De cuál conversación? Dime por ejemplo "archiva lo de Juan" o "responde a Laura".', acciones: [] }
    const r = buscarConversaciones(todos, t).slice(0, 3)
    if(!r.length) return { texto: `No encontré ninguna conversación sobre "${t}". Prueba con el nombre de la persona o una palabra del asunto.`, acciones: [] }
    const mensaje = v.tipo === 'z_responder' ? (pregunta.match(/\bque\s+(.+)$/i)?.[1] || '') : ''
    return {
      texto: r.length === 1 ? 'Esto es lo que voy a hacer:' : `Encontré ${r.length}. ¿Cuál?`,
      acciones: r.map(i => ({ tipo: v.tipo, hiloId: i.hiloId, dias: diasDe(q), mensaje, descripcion: v.txt(i, q) + (r.length > 1 ? ` — ${i.contacto}` : '') })),
    }
  }
  return null
}
