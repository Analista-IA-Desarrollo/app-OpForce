// Perfiles por rol — el punto de partida de cada persona (son ~30 usuarios
// con trabajos distintos: gerentes, áreas, asistentes…). Elegir un rol carga
// palabras clave, cosas a ignorar, etiquetas con sus palabras, reglas
// inteligentes, plantillas de respuesta y horarios de revisión. Después cada
// persona ajusta lo suyo en "Mi asistente". Todo esto lo aplica el motor de
// reglas local (src/engine/cerebro.js) — sin gastar IA.

// Plantillas que sirven para cualquier rol.
export const PLANTILLAS_BASE = [
  { id: 'acuse', nombre: 'Acuse de recibo', atajo: 'recibido', cuerpo: 'Hola {nombre},\n\nRecibido, gracias. Lo reviso y te confirmo a más tardar {fecha_manana}.\n\n{firma}' },
  { id: 'seguimiento', nombre: 'Seguimiento amable', atajo: 'seguimiento', cuerpo: 'Hola {nombre},\n\nTe escribo para hacer seguimiento a "{asunto}". ¿Tienes alguna novedad? Quedo atento(a) para avanzar.\n\n{firma}' },
  { id: 'info', nombre: 'Pedir información', atajo: 'info', cuerpo: 'Hola {nombre},\n\nPara poder avanzar con "{asunto}" necesito por favor:\n• \n• \n\nQuedo atento(a).\n\n{firma}' },
  { id: 'confirmar', nombre: 'Confirmación', atajo: 'confirmo', cuerpo: 'Hola {nombre},\n\nTe confirmo que quedó listo. Cualquier cosa adicional me avisas.\n\n{firma}' },
  { id: 'delegar', nombre: 'Delegar / redirigir', atajo: 'delegar', cuerpo: 'Hola {nombre},\n\nGracias por escribir. Este tema lo gestiona ______, a quien copio para que te ayude directamente.\n\n{firma}' },
  { id: 'agenda', nombre: 'Proponer reunión', atajo: 'reunion', cuerpo: 'Hola {nombre},\n\n¿Te parece si lo revisamos en una llamada corta? Te propongo {fecha_manana} a las 10:00 o a las 3:00 p. m.\n\n{firma}' },
]

export const PERFILES_ROL = [
  {
    k: 'gerencia', nombre: 'Gerencia / Dirección', emoji: '🧭', color: '#7C5CFF',
    resumen: 'Decisiones, aprobaciones, clientes clave y reportes.',
    cargo: 'Gerente', importante: 'Aprobaciones pendientes, clientes clave, temas legales y financieros, y todo lo que bloquee a mi equipo.',
    palabrasClave: ['aprobación', 'aprobar', 'autorización', 'contrato', 'propuesta', 'junta', 'comité', 'presupuesto', 'renuncia', 'demanda'],
    ignorar: ['newsletter', 'webinar', 'promoción', 'noreply@', 'no-reply@'],
    etiquetas: [
      { nombre: 'Aprobaciones', descripcion: 'aprobación, aprobar, autorizar, visto bueno, firma' },
      { nombre: 'Clientes clave', descripcion: 'cliente, contrato, propuesta, cotización' },
      { nombre: 'Reportes', descripcion: 'informe, reporte, indicadores, resultados' },
    ],
    reglas: [
      { campo: 'texto', contiene: 'aprobación', bandeja: 'ACCION', prioridad: 'ALTA', etiqueta: 'Aprobaciones' },
      { campo: 'texto', contiene: 'informe mensual', bandeja: 'LEER', prioridad: null, etiqueta: 'Reportes' },
    ],
    plantillas: [
      { id: 'aprobado', nombre: 'Aprobado', atajo: 'aprobado', cuerpo: 'Hola {nombre},\n\nAprobado. Pueden continuar.\n\n{firma}' },
      { id: 'revisar', nombre: 'Lo reviso en comité', atajo: 'comite', cuerpo: 'Hola {nombre},\n\nGracias. Lo llevo al próximo comité y te confirmo la decisión.\n\n{firma}' },
    ],
    horas: ['08:00', '12:30', '17:30'],
  },
  {
    k: 'comercial', nombre: 'Comercial / Ventas', emoji: '💼', color: '#F59E0B',
    resumen: 'Clientes, cotizaciones, oportunidades y seguimiento.',
    cargo: 'Ejecutivo(a) comercial', importante: 'Clientes que esperan respuesta, cotizaciones, oportunidades nuevas y quejas.',
    palabrasClave: ['cotización', 'propuesta', 'orden de compra', 'cliente', 'oferta', 'licitación', 'queja', 'reclamo'],
    ignorar: ['newsletter', 'noreply@', 'no-reply@'],
    etiquetas: [
      { nombre: 'Cotizaciones', descripcion: 'cotización, precio, valor, propuesta económica' },
      { nombre: 'Clientes', descripcion: 'cliente, orden de compra, pedido' },
      { nombre: 'Quejas', descripcion: 'queja, reclamo, inconformidad, PQR' },
    ],
    reglas: [
      { campo: 'texto', contiene: 'cotización', bandeja: 'ACCION', prioridad: 'ALTA', etiqueta: 'Cotizaciones' },
      { campo: 'texto', contiene: 'reclamo', bandeja: 'ACCION', prioridad: 'CRITICA', etiqueta: 'Quejas' },
    ],
    plantillas: [
      { id: 'cotizacion', nombre: 'Envío de cotización', atajo: 'cotizacion', cuerpo: 'Hola {nombre},\n\nAdjunto la cotización solicitada. Tiene vigencia de 30 días. ¿Agendamos una llamada para resolver dudas?\n\n{firma}' },
    ],
    horas: ['08:30', '11:30', '16:00'],
  },
  {
    k: 'operaciones', nombre: 'Operaciones / Coordinación', emoji: '⚙️', color: '#10B981',
    resumen: 'Solicitudes de clientes, novedades, entregas y fechas límite.',
    cargo: 'Coordinador(a) de operaciones', importante: 'Solicitudes de clientes, novedades de personal, entregas y todo lo que tenga fecha límite.',
    palabrasClave: ['novedad', 'entrega', 'servicio', 'turno', 'reemplazo', 'incidente', 'urgente'],
    ignorar: ['newsletter', 'noreply@', 'promoción'],
    etiquetas: [
      { nombre: 'Novedades', descripcion: 'novedad, incapacidad, ausencia, reemplazo, turno' },
      { nombre: 'Entregas', descripcion: 'entrega, despacho, envío, transporte' },
      { nombre: 'Solicitudes cliente', descripcion: 'solicitud, requerimos, necesitamos, cliente' },
    ],
    reglas: [
      { campo: 'texto', contiene: 'incapacidad', bandeja: 'ACCION', prioridad: 'ALTA', etiqueta: 'Novedades' },
    ],
    plantillas: [
      { id: 'novedad', nombre: 'Novedad recibida', atajo: 'novedad', cuerpo: 'Hola {nombre},\n\nRecibida la novedad. Ya estamos gestionando el reemplazo y te confirmo hoy.\n\n{firma}' },
    ],
    horas: ['07:30', '12:00', '16:30'],
  },
  {
    k: 'talento', nombre: 'Talento Humano / Nómina', emoji: '👥', color: '#EC4899',
    resumen: 'Certificados, ingresos, retiros, nómina e incapacidades.',
    cargo: 'Analista de talento humano', importante: 'Certificados laborales, ingresos y retiros, nómina, incapacidades y documentos de contratación.',
    palabrasClave: ['nómina', 'certificado laboral', 'incapacidad', 'contratación', 'retiro', 'liquidación', 'vacaciones', 'afiliación'],
    ignorar: ['newsletter', 'noreply@', 'webinar'],
    etiquetas: [
      { nombre: 'Nómina', descripcion: 'nómina, desprendible, pago, liquidación' },
      { nombre: 'Certificados', descripcion: 'certificado, constancia, carta laboral' },
      { nombre: 'Ingresos y retiros', descripcion: 'ingreso, contratación, retiro, renuncia, afiliación' },
    ],
    reglas: [
      { campo: 'texto', contiene: 'certificado laboral', bandeja: 'ACCION', prioridad: 'ALTA', etiqueta: 'Certificados' },
      { campo: 'texto', contiene: 'nómina', bandeja: 'ACCION', prioridad: 'ALTA', etiqueta: 'Nómina' },
    ],
    plantillas: [
      { id: 'certificado', nombre: 'Certificado en trámite', atajo: 'certificado', cuerpo: 'Hola {nombre},\n\nTu certificado está en trámite y te lo envío a más tardar {fecha_manana}.\n\n{firma}' },
    ],
    horas: ['08:00', '13:00', '17:00'],
  },
  {
    k: 'contabilidad', nombre: 'Contabilidad / Finanzas', emoji: '📊', color: '#0EA5E9',
    resumen: 'Facturas, pagos, cuentas de cobro y cierres.',
    cargo: 'Analista contable', importante: 'Facturas por pagar y por cobrar, cierres de mes, impuestos y conciliaciones.',
    palabrasClave: ['factura', 'pago', 'cuenta de cobro', 'cartera', 'impuesto', 'retención', 'cierre', 'conciliación'],
    ignorar: ['newsletter', 'promoción', 'webinar'],
    etiquetas: [
      { nombre: 'Facturas', descripcion: 'factura, facturación electrónica, cuenta de cobro' },
      { nombre: 'Pagos', descripcion: 'pago, transferencia, soporte de pago, cartera' },
      { nombre: 'Impuestos', descripcion: 'impuesto, retención, IVA, DIAN' },
    ],
    reglas: [
      { campo: 'texto', contiene: 'factura', bandeja: 'ACCION', prioridad: 'ALTA', etiqueta: 'Facturas' },
      { campo: 'de', contiene: 'facturacion', bandeja: 'LEER', prioridad: null, etiqueta: 'Facturas' },
    ],
    plantillas: [
      { id: 'pago', nombre: 'Pago programado', atajo: 'pago', cuerpo: 'Hola {nombre},\n\nLa factura quedó radicada y programada para pago en el próximo ciclo. Te envío el soporte cuando se realice.\n\n{firma}' },
    ],
    horas: ['08:30', '13:30', '17:00'],
  },
  {
    k: 'compras', nombre: 'Compras / Logística', emoji: '📦', color: '#F97316',
    resumen: 'Proveedores, órdenes de compra, despachos e inventario.',
    cargo: 'Analista de compras', importante: 'Órdenes de compra, cotizaciones de proveedores, despachos retrasados e inventario.',
    palabrasClave: ['orden de compra', 'proveedor', 'cotización', 'despacho', 'inventario', 'retraso'],
    ignorar: ['newsletter', 'promoción'],
    etiquetas: [
      { nombre: 'Proveedores', descripcion: 'proveedor, cotización, oferta' },
      { nombre: 'Despachos', descripcion: 'despacho, guía, transporte, entrega' },
    ],
    reglas: [{ campo: 'texto', contiene: 'retraso', bandeja: 'ACCION', prioridad: 'ALTA', etiqueta: 'Despachos' }],
    plantillas: [
      { id: 'oc', nombre: 'Orden de compra enviada', atajo: 'oc', cuerpo: 'Hola {nombre},\n\nAdjunto la orden de compra. Por favor confirmar fecha de entrega.\n\n{firma}' },
    ],
    horas: ['08:00', '12:00', '16:00'],
  },
  {
    k: 'ti', nombre: 'TI / Soporte', emoji: '💻', color: '#6366F1',
    resumen: 'Incidencias, accesos, usuarios y equipos.',
    cargo: 'Auxiliar de TI', importante: 'Incidencias que bloquean a alguien, accesos y usuarios, compras de equipos y entregas de actas.',
    palabrasClave: ['no funciona', 'caído', 'error', 'acceso', 'contraseña', 'usuario', 'equipo', 'bloqueado'],
    ignorar: ['newsletter', 'webinar', 'promoción'],
    etiquetas: [
      { nombre: 'Incidencias', descripcion: 'no funciona, caído, error, falla, bloqueado' },
      { nombre: 'Accesos', descripcion: 'acceso, contraseña, usuario, permisos, cuenta' },
      { nombre: 'Equipos', descripcion: 'equipo, portátil, computador, impresora, acta' },
    ],
    reglas: [
      { campo: 'texto', contiene: 'caído', bandeja: 'ACCION', prioridad: 'CRITICA', etiqueta: 'Incidencias' },
      { campo: 'texto', contiene: 'contraseña', bandeja: 'ACCION', prioridad: 'ALTA', etiqueta: 'Accesos' },
    ],
    plantillas: [
      { id: 'ticket', nombre: 'Caso recibido', atajo: 'ticket', cuerpo: 'Hola {nombre},\n\nRecibimos tu caso "{asunto}". Ya lo estamos revisando y te aviso apenas quede solucionado.\n\n{firma}' },
    ],
    horas: ['08:00', '11:00', '14:00', '16:30'],
  },
  {
    k: 'asistente', nombre: 'Asistente / Administrativo', emoji: '🗂️', color: '#14B8A6',
    resumen: 'Agenda, documentos, solicitudes internas y recados.',
    cargo: 'Asistente administrativo(a)', importante: 'Lo que pide mi jefe, agendas y reuniones, documentos por radicar y solicitudes internas.',
    palabrasClave: ['reunión', 'agenda', 'documento', 'radicar', 'firma', 'solicitud'],
    ignorar: ['newsletter', 'promoción', 'noreply@'],
    etiquetas: [
      { nombre: 'Agenda', descripcion: 'reunión, agenda, cita, invitación, calendario' },
      { nombre: 'Documentos', descripcion: 'documento, radicar, firma, archivo, soporte' },
    ],
    reglas: [{ campo: 'texto', contiene: 'invitación', bandeja: 'ACCION', prioridad: 'MEDIA', etiqueta: 'Agenda' }],
    plantillas: [],
    horas: ['08:00', '12:00', '16:30'],
  },
  {
    k: 'servicio', nombre: 'Servicio al cliente', emoji: '🎧', color: '#EF4444',
    resumen: 'PQR, solicitudes y tiempos de respuesta.',
    cargo: 'Agente de servicio al cliente', importante: 'PQR, quejas y reclamos con tiempos de respuesta, y clientes molestos.',
    palabrasClave: ['pqr', 'queja', 'reclamo', 'petición', 'inconformidad', 'devolución'],
    ignorar: ['newsletter', 'promoción'],
    etiquetas: [
      { nombre: 'PQR', descripcion: 'pqr, petición, queja, reclamo, sugerencia' },
      { nombre: 'Devoluciones', descripcion: 'devolución, reembolso, garantía' },
    ],
    reglas: [{ campo: 'texto', contiene: 'reclamo', bandeja: 'ACCION', prioridad: 'CRITICA', etiqueta: 'PQR' }],
    plantillas: [
      { id: 'pqr', nombre: 'PQR radicada', atajo: 'pqr', cuerpo: 'Hola {nombre},\n\nTu solicitud quedó radicada. Te daremos respuesta en un máximo de 15 días hábiles, aunque haremos lo posible por hacerlo antes.\n\n{firma}' },
    ],
    horas: ['08:00', '10:30', '13:00', '15:30', '17:30'],
  },
  {
    k: 'personal', nombre: 'Otro / Personalizado', emoji: '✨', color: '#64748B',
    resumen: 'Empiezo con lo básico y lo ajusto yo.',
    cargo: '', importante: '',
    palabrasClave: ['urgente'], ignorar: ['newsletter', 'noreply@'],
    etiquetas: [], reglas: [], plantillas: [], horas: ['08:30', '13:00', '17:00'],
  },
]

let _n = 0
const nid = p => `${p}-${Date.now().toString(36)}${(_n++).toString(36)}`

// Mezcla el perfil del rol con lo que la persona ya tenga (nunca borra lo
// suyo: solo agrega lo que falte).
export function aplicarPerfilRol(entrenamiento, rolK){
  const r = PERFILES_ROL.find(x => x.k === rolK)
  if(!r) return entrenamiento
  const e = entrenamiento
  const unir = (a = [], b = []) => [...a, ...b.filter(x => !a.some(y => y.toLowerCase() === x.toLowerCase()))]
  const etiquetas = [...e.etiquetas, ...r.etiquetas.filter(t => !e.etiquetas.some(x => x.nombre.toLowerCase() === t.nombre.toLowerCase()))]
  const plantillasBase = (e.plantillas?.length ? [] : PLANTILLAS_BASE)
  const plantillas = [...(e.plantillas || []), ...plantillasBase, ...r.plantillas]
    .filter((p, i, arr) => arr.findIndex(x => x.id === p.id) === i)
    .map(p => ({ ...p, id: p.id || nid('pl') }))
  const reglasAvanzadas = [...(e.reglasAvanzadas || []), ...r.reglas.filter(x => !(e.reglasAvanzadas || []).some(y => y.contiene === x.contiene)).map(x => ({ ...x, id: nid('rg'), activa: true }))]
  return {
    ...e,
    rol: r.k,
    perfil: { ...e.perfil, cargo: e.perfil.cargo || r.cargo, importante: e.perfil.importante || r.importante },
    reglas: { ...e.reglas, palabrasClave: unir(e.reglas.palabrasClave, r.palabrasClave), ignorar: unir(e.reglas.ignorar, r.ignorar) },
    etiquetas, plantillas, reglasAvanzadas,
    rutinas: { ...(e.rutinas || {}), horas: r.horas },
  }
}
