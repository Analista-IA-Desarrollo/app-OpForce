// Convierte el texto plano de un correo (con su historial citado ">" y los
// encabezados "El … escribió:", "On … wrote:", "De: … Enviado: …",
// "---------- Mensaje reenviado ----------") en una lista de mensajes:
//   [{ nombre, email, fecha, cuerpo, firma, reenviado }]   (el primero es el más reciente)
// Así la conversación se puede mostrar como un chat: quién dijo qué y cuándo.

const RE_EL = /^\s*(?:El|On)\s+(.+?)\s*(?:escribi[oó]|wrote)\s*:\s*$/i
const RE_INICIO_EL = /^\s*(El|On)\s+\S.*\d/i
const RE_SEPARADOR = /^\s*-{2,}\s*(Original Message|Mensaje original|Forwarded message|Mensaje reenviado)\s*-{2,}\s*$/i
const RE_DE = /^\s*\*?(De|From)\s*:\*?\s*(.+)$/i
const RE_META = /^\s*\*?(Enviado|Sent|Fecha|Date|Para|To|CC|Cc|Asunto|Subject)\s*:\*?/i
const RE_EMAIL = /[\w.+-]+@[\w-]+(\.[\w-]+)+/

function quitarCita(lineas){
  return lineas.map(l => l.replace(/^\s?>\s?/, ''))
}
function persona(texto){
  const t = String(texto || '').replace(/[<>()[\]"*]/g, ' ').replace(/mailto:\S+/gi, ' ')
  const email = (texto.match(RE_EMAIL) || [])[0] || ''
  let nombre = t.replace(RE_EMAIL, ' ').replace(/\s+/g, ' ').trim()
  return { nombre: nombre || email || 'Alguien', email: email.toLowerCase() }
}
// "El mié, 7 oct 2026 a las 10:55, Adriana Lorena Yara (<x@y.com>) escribió:"
function deEncabezadoEl(texto){
  const m = texto.match(RE_EL)
  const dentro = (m ? m[1] : texto).trim()
  // fecha = hasta la hora (hh:mm), el resto es la persona
  const h = dentro.match(/^(.*?\d{1,2}:\d{2}(?:\s*[ap]\.?\s*m\.?)?)\s*,?\s*(.*)$/i)
  const fecha = h ? h[1].replace(/,\s*$/, '') : ''
  const p = persona(h ? h[2] : dentro)
  return { ...p, fecha }
}

// Busca el primer encabezado de cita; devuelve { i, fin, info } o null.
function buscarEncabezado(lineas){
  for(let i = 0; i < lineas.length; i++){
    const l = lineas[i]
    if(RE_SEPARADOR.test(l)){
      // Reenviado / original: suele venir seguido de De:/Fecha:/Asunto:/Para:
      let j = i + 1, info = { nombre: '', email: '', fecha: '', reenviado: /forward|reenviado/i.test(l) }
      while(j < lineas.length && j < i + 8 && (RE_DE.test(lineas[j]) || RE_META.test(lineas[j]) || !lineas[j].trim())){
        const d = lineas[j].match(RE_DE); if(d) Object.assign(info, persona(d[2]))
        const f = lineas[j].match(/^\s*\*?(Enviado|Sent|Fecha|Date)\s*:\*?\s*(.+)$/i); if(f) info.fecha = f[2].trim()
        j++
      }
      return { i, fin: j, info }
    }
    // "El …" puede venir partido en 2-3 líneas
    if(RE_INICIO_EL.test(l) && !/escribi|wrote/i.test(l)){
      for(let k = 1; k <= 2 && i + k < lineas.length; k++){
        const unido = lineas.slice(i, i + k + 1).join(' ')
        if(RE_EL.test(unido)) return { i, fin: i + k + 1, info: deEncabezadoEl(unido) }
      }
    }
    if(RE_EL.test(l)) return { i, fin: i + 1, info: deEncabezadoEl(l) }
    // Outlook: "De: Nombre <x@y>" + "Enviado:/Fecha:" en las siguientes líneas
    const d = l.match(RE_DE)
    if(d && lineas.slice(i + 1, i + 4).some(x => /^\s*\*?(Enviado|Sent|Fecha|Date)\s*:/i.test(x))){
      let j = i + 1, info = { ...persona(d[2]), fecha: '' }
      while(j < lineas.length && j < i + 7 && (RE_META.test(lineas[j]) || !lineas[j].trim())){
        const f = lineas[j].match(/^\s*\*?(Enviado|Sent|Fecha|Date)\s*:\*?\s*(.+)$/i); if(f) info.fecha = f[2].trim()
        j++
      }
      return { i, fin: j, info }
    }
    // Bloque citado ">" sin encabezado
    if(/^\s?>/.test(l) && lineas.slice(i).filter(x => x.trim()).every(x => /^\s?>/.test(x))) return { i, fin: i, info: { nombre: '', email: '', fecha: '' } }
  }
  return null
}

// Separa firma: "-- " o despedida + pocas líneas cortas al final.
const RE_DESPEDIDA = /^\s*(cordialmente|atentamente|saludos( cordiales)?|cordial saludo|quedo atent[oa]|un saludo|gracias( de antemano)?|feliz (d[ií]a|tarde)|best regards|regards|thanks)[,.!]*\s*$/i
function separarFirma(texto){
  const lineas = texto.split('\n')
  let corte = lineas.findIndex(l => /^\s*--\s*$/.test(l))
  if(corte < 0){
    const d = lineas.findIndex((l, i) => RE_DESPEDIDA.test(l) && lineas.length - i <= 10)
    if(d >= 0) corte = d + 1
  }
  if(corte <= 0 || corte >= lineas.length) return { cuerpo: texto.trim(), firma: '' }
  return { cuerpo: lineas.slice(0, corte).join('\n').trim(), firma: lineas.slice(corte).filter(l => !/^\s*--\s*$/.test(l)).join('\n').trim() }
}

// Algunos correos traen el encabezado de la cita pegado a la línea anterior:
// "Saludos, El mar, 6 oct 2026 a las 15:33, Juan <j@x.com> escribió:".
// Se le pone un salto de línea antes para poder reconocerlo.
const RE_EL_PEGADO = /([^\n])[ \t]+((?:El|On)\s+(?:lun|mar|mi[eé]|jue|vie|s[aá]b|dom|mon|tue|wed|thu|fri|sat|sun)[a-z.]*,?\s+\d{1,2}\s)/gi

export function partirCorreo(texto, autor = {}){
  const out = []
  let lineas = String(texto || '').replace(/\r/g, '').replace(RE_EL_PEGADO, '$1\n$2').split('\n')
  let actual = { nombre: autor.nombre || '', email: (autor.email || '').toLowerCase(), fecha: autor.fecha || '' }
  for(let guarda = 0; guarda < 12; guarda++){
    const h = buscarEncabezado(lineas)
    const propio = (h ? lineas.slice(0, h.i) : lineas).join('\n')
    const { cuerpo, firma } = separarFirma(propio.replace(/\n{3,}/g, '\n\n'))
    if(cuerpo || firma) out.push({ ...actual, cuerpo, firma })
    if(!h) break
    let resto = lineas.slice(h.fin)
    // Si lo citado viene con ">", se quita un nivel.
    const conTexto = resto.filter(l => l.trim())
    if(conTexto.length && conTexto.filter(l => /^\s?>/.test(l)).length >= conTexto.length * 0.6) resto = quitarCita(resto)
    while(resto.length && !resto[0].trim()) resto.shift()
    actual = { nombre: h.info.nombre, email: h.info.email, fecha: h.info.fecha, reenviado: h.info.reenviado }
    lineas = resto
  }
  // Limpieza: quitar líneas ">" vacías sueltas
  return out.map(m => ({ ...m, cuerpo: m.cuerpo.replace(/^\s*>\s*$/gm, '').replace(/\n{3,}/g, '\n\n').trim() })).filter(m => m.cuerpo || m.firma)
}
