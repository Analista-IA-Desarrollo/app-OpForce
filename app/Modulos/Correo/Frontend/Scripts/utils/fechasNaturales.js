// Fechas en español natural → { fecha: 'AAAA-MM-DD' | null, hora: 'HH:MM' | null, resto }
// «mañana», «pasado mañana», «el viernes», «el próximo lunes», «en 3 días», «en 2 semanas»,
// «el 15», «15 de noviembre», «15/11», «2026-11-15», «a las 3 pm», «a las 15:30», «al mediodía».
import { fechaLocalISO } from './dateUtils.js'

const norm = s => String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '')
const DIAS = ['domingo', 'lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado']
const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre']
const NUM = { un: 1, una: 1, uno: 1, dos: 2, tres: 3, cuatro: 4, cinco: 5, seis: 6, siete: 7, ocho: 8, nueve: 9, diez: 10, quince: 15 }

const sumar = (d, n) => { const x = new Date(d); x.setDate(x.getDate() + n); return x }

export function parsearFecha(texto, base = new Date()){
  let t = ' ' + norm(texto) + ' '
  let fecha = null, hora = null
  const quitar = re => { t = t.replace(re, ' ') }
  const hoy = new Date(base.getFullYear(), base.getMonth(), base.getDate(), 12)

  // Hora
  let m
  if((m = t.match(/\b(?:a las|a la|tipo|sobre las)\s+(\d{1,2})(?::|\.|h)?(\d{2})?\s*(am|pm|a\.?\s?m\.?|p\.?\s?m\.?|de la manana|de la tarde|de la noche)?\b/))
     || (m = t.match(/\b(\d{1,2})(?::(\d{2}))?\s*(am|pm|a\.\s?m\.|p\.\s?m\.)\b/))){
    let h = Number(m[1]), mi = Number(m[2] || 0)
    const suf = norm(m[3] || '')
    if(/p|tarde|noche/.test(suf) && h < 12) h += 12
    if(/a|manana/.test(suf) && h === 12) h = 0
    if(!suf && h >= 1 && h <= 6) h += 12 // «a las 3» en horario laboral = 3 p. m.
    if(h < 24 && mi < 60){ hora = `${String(h).padStart(2, '0')}:${String(mi).padStart(2, '0')}`; quitar(m[0]) }
  } else if(/\bal mediodia\b/.test(t)){ hora = '12:00'; quitar(/\bal mediodia\b/) }
  else if(/\ben la manana\b|\bpor la manana\b/.test(t)){ hora = '09:00'; quitar(/\b(en|por) la manana\b/) }
  else if(/\ben la tarde\b|\bpor la tarde\b/.test(t)){ hora = '15:00'; quitar(/\b(en|por) la tarde\b/) }

  // Fecha
  if((m = t.match(/\b(\d{4})-(\d{2})-(\d{2})\b/))){ fecha = `${m[1]}-${m[2]}-${m[3]}`; quitar(m[0]) }
  else if(/\bpasado manana\b/.test(t)){ fecha = fechaLocalISO(sumar(hoy, 2)); quitar(/\bpasado manana\b/) }
  else if(/\bmanana\b/.test(t)){ fecha = fechaLocalISO(sumar(hoy, 1)); quitar(/\bmanana\b/) }
  else if(/\bhoy\b/.test(t)){ fecha = fechaLocalISO(hoy); quitar(/\bhoy\b/) }
  else if((m = t.match(/\ben\s+(\d+|un|una|uno|dos|tres|cuatro|cinco|seis|siete|ocho|nueve|diez|quince)\s+(dia|dias|semana|semanas|mes|meses)\b/))){
    const n = Number(m[1]) || NUM[m[1]] || 1
    const d = /semana/.test(m[2]) ? n * 7 : /mes/.test(m[2]) ? n * 30 : n
    fecha = fechaLocalISO(sumar(hoy, d)); quitar(m[0])
  }
  else if(/\b(la )?(proxima|otra) semana\b/.test(t)){ const d = (8 - hoy.getDay()) % 7 || 7; fecha = fechaLocalISO(sumar(hoy, d)); quitar(/\b(la )?(proxima|otra) semana\b/) }
  else if((m = t.match(/\b(?:el\s+|este\s+|el proximo\s+|proximo\s+)?(domingo|lunes|martes|miercoles|jueves|viernes|sabado)(?:\s+proximo)?\b/))){
    const obj = DIAS.indexOf(m[1])
    let d = (obj - hoy.getDay() + 7) % 7
    if(d === 0 || /proximo/.test(m[0])) d = d === 0 ? 7 : d
    fecha = fechaLocalISO(sumar(hoy, d)); quitar(m[0])
  }
  else if((m = t.match(/\b(\d{1,2})\s+de\s+(enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|octubre|noviembre|diciembre)(?:\s+de\s+(\d{4}))?\b/))){
    let y = Number(m[3]) || hoy.getFullYear()
    const mes = MESES.indexOf(m[2])
    let d = new Date(y, mes, Number(m[1]), 12)
    if(!m[3] && d < hoy) d = new Date(y + 1, mes, Number(m[1]), 12)
    fecha = fechaLocalISO(d); quitar(m[0])
  }
  else if((m = t.match(/\b(\d{1,2})\/(\d{1,2})(?:\/(\d{2,4}))?\b/))){
    let y = m[3] ? Number(m[3].length === 2 ? '20' + m[3] : m[3]) : hoy.getFullYear()
    let d = new Date(y, Number(m[2]) - 1, Number(m[1]), 12)
    if(!m[3] && d < hoy) d = new Date(y + 1, Number(m[2]) - 1, Number(m[1]), 12)
    if(!isNaN(d)){ fecha = fechaLocalISO(d); quitar(m[0]) }
  }
  else if((m = t.match(/\bel\s+(\d{1,2})\b/))){
    let d = new Date(hoy.getFullYear(), hoy.getMonth(), Number(m[1]), 12)
    if(d < hoy) d = new Date(hoy.getFullYear(), hoy.getMonth() + 1, Number(m[1]), 12)
    fecha = fechaLocalISO(d); quitar(m[0])
  }

  // Lo que queda, sin muletillas («que», «de», «para»…) al principio
  const resto = String(texto || '')
  return { fecha, hora, resto: limpiarResto(resto) }
}

// Quita del texto original las expresiones de fecha/hora (para el título del recordatorio).
function limpiarResto(s){
  return s
    .replace(/\b(pasado\s+)?ma[ñn]ana\b|\bhoy\b/gi, ' ')
    .replace(/\b(el\s+|este\s+|el\s+pr[oó]ximo\s+|pr[oó]ximo\s+)?(domingo|lunes|martes|mi[eé]rcoles|jueves|viernes|s[aá]bado)(\s+pr[oó]ximo)?\b/gi, ' ')
    .replace(/\ben\s+(\d+|un|una|dos|tres|cuatro|cinco|seis|siete|ocho|nueve|diez|quince)\s+(d[ií]as?|semanas?|mes(es)?)\b/gi, ' ')
    .replace(/\b(la\s+)?(pr[oó]xima|otra)\s+semana\b/gi, ' ')
    .replace(/\b\d{1,2}\s+de\s+(enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|octubre|noviembre|diciembre)(\s+de\s+\d{4})?\b/gi, ' ')
    .replace(/\b\d{4}-\d{2}-\d{2}\b|\b\d{1,2}\/\d{1,2}(\/\d{2,4})?\b/g, ' ')
    .replace(/\b(a\s+las?|tipo|sobre\s+las)\s+\d{1,2}([:.h]\d{2})?\s*(am|pm|a\.?\s?m\.?|p\.?\s?m\.?|de\s+la\s+(ma[ñn]ana|tarde|noche))?\b/gi, ' ')
    .replace(/\b\d{1,2}(:\d{2})?\s*(am|pm)\b/gi, ' ')
    .replace(/\b(al\s+mediod[ií]a|(en|por)\s+la\s+(ma[ñn]ana|tarde))\b/gi, ' ')
    .replace(/\bel\s+\d{1,2}\b/gi, ' ')
    .replace(/\s+/g, ' ').trim()
    .replace(/^(que|de|para|a|el|la)\s+/i, '')
    .replace(/^(que|de|para)\s+/i, '')
    .replace(/[\s,.;:]+$/, '')
    .replace(/(\s+(para|el|la|los|las|de|del|a|al|que|en|por|antes|hasta))+$/i, '')
}
