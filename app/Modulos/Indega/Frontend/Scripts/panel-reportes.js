/*
 * INDEGA nativo · Reportes (port de mod-reportes.tsx + reporte-modelo.ts). Todo sale de PostgreSQL:
 * GET analisis/reporte (Reportes.php arma veredicto, claves, KPIs, narrativa, comparativo, plan, tablas
 * y extras; `analisis` trae series, calor, porArmador, porFamilia, skus, camiones…). Aquí solo se ordena
 * ese contenido en secciones/bloques (forma ModeloReporte) y se arma UN documento HTML autocontenido con
 * reporte-documento.css/.js: el mismo que se ve en la vista previa, se descarga (.html) y se imprime a PDF.
 *
 * IDG.reportes (puro, sin DOM): modelo(respuesta) · html(modelo, css, js) · fmtMin · slug. El resto pinta
 * la pantalla (tipos, objetivo, periodo, botones) solo si existe el panel.
 */
(function () {
	'use strict';
	var IDG = (window.IDG = window.IDG || {});
	var TODOS = '__todos__';
	var C = { azul: '#2a78d6', naranja: '#eb6834', aqua: '#1baf7a', amarillo: '#eda100', magenta: '#e87ba4', verde: '#008300', violeta: '#4a3aa7', rojo: '#e34948', ok: '#16A34A', warn: '#D97706', bad: '#DC2626', gris: '#94A3B8' };

	// ─── Formatos (como reporte-modelo.ts / Motor.php) ──────────────────────
	var loc = function (x) { return Number(x).toLocaleString('es-CO'); };
	/** n(x, suf): «1.234 min» o «—». */
	var n = function (x, suf) { return x === null || x === undefined ? '—' : loc(x) + (suf || ''); };
	var r1 = function (x) { return Math.round(x * 10) / 10; };
	/** «12.5 min», «1 h 5 min» o «—» (Motor::fmtMin). */
	var fmtMin = function (m) {
		if (m === null || m === undefined || !isFinite(m)) return '—';
		if (m < 60) return r1(m) + ' min';
		return Math.floor(m / 60) + ' h ' + Math.round(m % 60) + ' min';
	};
	var lc = function (xs) { return (xs || []).join(', ').toLowerCase(); };
	var lista = function (xs) {
		var v = xs.filter(Boolean);
		if (!v.length) return 'Sin hallazgos';
		var t = v.length > 1 ? v.slice(0, -1).join(', ') + ' y ' + v[v.length - 1] : v[0];
		return t.charAt(0).toUpperCase() + t.slice(1);
	};
	var porDesc = function (campo) { return function (x, y) { return (y[campo] || 0) - (x[campo] || 0); }; };
	var slug = function (s) { return String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-zA-Z0-9]+/g, '-').replace(/^-|-$/g, '').toLowerCase(); };

	// Columnas numéricas de cada tabla exportable (alineación a la derecha y orden numérico).
	var NUMERICAS = {
		armadores: [1, 0, 1, 1, 1, 1, 1, 1, 1],
		familias: [0, 1, 1, 1, 1, 1, 1, 1],
		'incidencias-armador': [0, 0, 0, 0, 0],
		incidencias: [0, 0, 0, 0, 0, 0, 0, 1],
		camiones: [0, 0, 1, 0, 1, 0],
	};

	function metodologia() {
		return { id: 'metodo', titulo: 'Cómo se calcula', sub: 'Metodología y definiciones', bloques: [{ t: 'texto', span: 2, parrafos: [
			'**Fuente:** los marbetes reales de la bodega (incluidos los archivados al finalizar cada jornada). Un marbete cuenta en el período en que se terminó.',
			'**Tiempo efectivo:** duración del marbete menos pausas y almuerzo. **Unidades por hora** = unidades armadas ÷ horas efectivas.',
			'**Cumplimiento:** marbetes terminados ÷ marbetes recibidos en el período. **Tiempo esperado (regla de 3):** cada marbete tiene su propio tiempo según su cantidad: unidades × 60 ÷ und/h de su familia (o la meta general). **% en meta:** marbetes terminados dentro de su tiempo esperado. **Rendimiento:** minutos esperados ÷ minutos reales (100 % = al ritmo esperado).',
			'**Índice operativo (0–100):** cumplimiento 35 % + tiempo 25 % + calidad 25 % + ritmo 15 %. **Score del armador:** productividad 40 % + calidad 25 % + tiempo 20 % + volumen 15 %, relativo al mejor del período o a la meta.',
			'**Comparación:** contra el período inmediatamente anterior de la misma duración (para "hoy" y "turno", el mismo horario del día anterior).',
		] }] };
	}

	/**
	 * Respuesta de GET analisis/reporte → ModeloReporte (secciones y bloques de reporte-modelo.ts).
	 * Las cifras vienen hechas del servidor; aquí solo se eligen y se ordenan.
	 */
	function modelo(r) {
		var an = r.analisis || {}, a = an.actual || {}, b = an.anterior || {}, k = a.kpis || {}, kb = b.kpis || {};
		var D = an.deltas || {}, metas = a.metas || {}, x = r.extras || {};
		var serieA = a.serie || [], porArm = a.porArmador || [], porFam = a.porFamilia || [], skus = a.skus || [], camiones = a.camiones || [];
		var hayAnt = (kb.terminados || 0) >= 10;
		var dd = function (key) { var d = D[key]; return d ? { pct: d.pct, dif: d.dif, bueno: d.bueno } : null; };
		var serie = function (campo, color, titulo, unidad, tipo, meta) {
			return { t: 'serie', titulo: titulo, sub: a.porHora ? 'por hora' : 'por día', unidad: unidad, tipo: tipo, meta: meta || null, color: color, span: 2,
				puntos: serieA.map(function (p) { return { label: p.label, valor: p[campo] || 0, extra: [p.terminados + ' marbetes', loc(p.unidades || 0) + ' unidades', p.minProm ? p.minProm + ' min/marbete' : ''].filter(Boolean) }; }) };
		};
		var comparativo = { t: 'comparativo', titulo: 'Frente al período anterior', sub: 'Verde = mejoró · rojo = empeoró', filas: r.comparativo || [], span: 2 };
		var tabla = function (id, sub) {
			var tb = (r.tablas || []).filter(function (t) { return t.id === id; })[0];
			if (!tb) return null;
			var num = NUMERICAS[id] || [];
			var cols = tb.columnas.map(function (l, i) { return { k: 'c' + i, label: l, num: !!num[i] }; });
			return { t: 'tabla', titulo: tb.titulo, sub: sub, buscar: true, columnas: cols, span: 2,
				filas: tb.filas.map(function (f) { var o = {}; f.forEach(function (v, i) { o['c' + i] = v === null || v === undefined ? '—' : v; }); return o; }) };
		};
		var kpis = { t: 'kpis', items: r.kpis || [] };
		var palabras = { t: 'texto', titulo: 'En palabras', parrafos: r.narrativa || [], span: 2 };
		var plan = { t: 'plan', titulo: 'Plan de acción', items: r.plan || [], span: 2 };
		var cuenta = function (tono) { return (r.hallazgos || []).filter(function (h) { return h.tono === tono; }).length; };
		var barrasFam = function (f) { return f.presion >= 60 ? C.bad : f.presion >= 40 ? C.warn : C.aqua; };
		var colScore = function (s) { return s >= 80 ? C.ok : s >= 60 ? C.warn : C.bad; };
		var podio = function (xs, colores) {
			return { t: 'podio', titulo: 'Podio del período', sub: 'Score: productividad 40 % · calidad 25 % · tiempo 20 % · volumen 15 %', span: 2,
				items: xs.slice(0, 3).map(function (f, i) { return { nombre: f.armador.name, valor: f.score, detalle: f.marbetes + ' marbetes · ' + n(f.undHora) + ' und/h · ' + f.tasaIncidencia + '% incid.', color: f.armador.color || (colores ? colores[i] : C.azul) }; }) };
		};
		var ejesDe = function (f) { var e = f.ejes || {}; return [e.productividad, e.calidad, e.tiempo, e.volumen, e.constancia].map(function (v) { return v || 0; }); };
		var skusBarras = function () { return { t: 'barras', titulo: 'SKUs más armados', unidad: ' und', items: skus.slice(0, 12).map(function (s) { return { label: s.codigo + ' · ' + s.descripcion, valor: s.unidades, sub: s.marbetes + ' veces' + (s.incidencias ? ' · ' + s.incidencias + ' incidencias' : ''), color: C.azul }; }) }; };
		var pctCam = k.camiones ? Math.round(k.camionesListos / k.camiones * 100) + '%' : '—';
		var secciones, etiqueta;
		var tipo = r.tipo, todos = r.objetivo === TODOS;

		if (tipo === 'armador' && todos) {
			var dist = x.distribucion || { alto: 0, medio: 0, bajo: 0 }, nA = porArm.length, colores = [C.azul, C.naranja, C.aqua];
			etiqueta = 'Reporte del equipo';
			secciones = [
				{ id: 'resumen', titulo: 'Resumen del equipo', sub: 'Todos los armadores juntos', conclusion: nA ? nA + ' armadores · ' + n(k.terminados) + ' marbetes · ' + n(k.undHora) + ' und/h · ' + k.tasaIncidencia + '% de incidencias.' : undefined, bloques: [kpis, palabras] },
				{ id: 'ranking', titulo: 'Ranking', sub: 'Quién lidera y cómo se reparte el desempeño', conclusion: nA ? dist.alto + ' sobresalientes, ' + dist.medio + ' en rango medio y ' + dist.bajo + ' bajo 60.' : undefined, bloques: [
					podio(porArm, colores),
					{ t: 'dona', titulo: 'Distribución del score', sub: nA + ' armadores con actividad', centro: String(nA), partes: [{ label: 'Sobresaliente (≥ 80)', valor: dist.alto, color: C.ok }, { label: 'Medio (60–79)', valor: dist.medio, color: C.warn }, { label: 'Bajo (< 60)', valor: dist.bajo, color: C.bad }] },
					{ t: 'barras', titulo: 'Score por armador', sub: 'Verde ≥ 80 · ámbar 60–79 · rojo < 60', items: porArm.map(function (f) { return { label: f.armador.name, valor: f.score, sub: f.marbetes + ' marbetes · ' + f.undHora + ' und/h', color: colScore(f.score) }; }) },
				] },
				{ id: 'comparativa', titulo: 'Comparativa', sub: 'Ritmo, volumen y calidad de cada persona', bloques: [
					{ t: 'barras', titulo: 'Unidades por hora', sub: 'Promedio del equipo: ' + n(k.undHora) + ' und/h', unidad: ' und/h', items: porArm.slice().sort(porDesc('undHora')).map(function (f) { return { label: f.armador.name, valor: f.undHora, color: f.undHora >= k.undHora ? C.azul : C.gris }; }) },
					{ t: 'barras', titulo: 'Marbetes terminados', items: porArm.slice().sort(porDesc('marbetes')).map(function (f) { return { label: f.armador.name, valor: f.marbetes, sub: n(f.unidades) + ' und', color: C.aqua }; }) },
					{ t: 'barras', titulo: '% de incidencias', sub: 'Equipo: ' + k.tasaIncidencia + '%', unidad: '%', items: porArm.slice().sort(porDesc('tasaIncidencia')).map(function (f) { return { label: f.armador.name, valor: f.tasaIncidencia, color: f.tasaIncidencia > k.tasaIncidencia + 2 ? C.rojo : C.gris }; }) },
					{ t: 'radar', titulo: 'Perfil: top 3 vs. equipo', ejes: x.ejes || [], series: porArm.slice(0, 3).map(function (f, i) { return { label: f.armador.name, valores: ejesDe(f), color: colores[i] }; }).concat([{ label: 'Promedio del equipo', valores: x.promedioEquipo || [0, 0, 0, 0, 0], color: C.gris }]) },
					tabla('armadores', 'Toca un encabezado para ordenar'),
				] },
				{ id: 'evolucion', titulo: 'Evolución del equipo', sub: 'Cómo se movió la producción', bloques: [
					serie('terminados', C.azul, 'Marbetes terminados', '', 'barras'),
					serie('undHora', C.aqua, 'Unidades por hora', ' und/h', 'area', metas.metaUndHora),
					{ t: 'calor', titulo: 'Horas de más trabajo', sub: 'Marbetes terminados por día y hora', data: a.calor || [] },
					comparativo,
				] },
				{ id: 'plan', titulo: 'Plan de acción', sub: 'Qué hacer con el equipo', bloques: [plan] },
			];
		} else if (tipo === 'armador') {
			var fila = x.posicion > 0, fu = x.fortalezas || [], me = x.oportunidades || [];
			secciones = [
				{ id: 'resumen', titulo: 'Resumen', conclusion: fila ? n(k.terminados) + ' marbetes y ' + n(k.unidades) + ' unidades a ' + n(k.undHora) + ' und/h (equipo: ' + n(x.undHoraEquipo) + ').' : undefined, bloques: [kpis, palabras] },
				{ id: 'perfil', titulo: 'Perfil de desempeño', sub: 'Comparado con el promedio del equipo',
					conclusion: fu.length ? 'Destaca en ' + lc(fu) + (me.length ? '; puede mejorar en ' + lc(me) : '') + '.' : me.length ? 'Puede mejorar en ' + lc(me) + '.' : 'Perfil parejo con el promedio del equipo.',
					bloques: [
						{ t: 'radar', titulo: 'Radar de 5 ejes', ejes: x.ejes || [], series: [{ label: x.nombre || 'Armador', valores: x.valores || [0, 0, 0, 0, 0], color: C.azul }, { label: 'Promedio del equipo', valores: x.promedioEquipo || [0, 0, 0, 0, 0], color: C.gris }] },
						{ t: 'texto', titulo: 'Lectura', parrafos: [
							fu.length ? '**Fortalezas:** ' + lc(fu) + ' por encima del promedio del equipo.' : '**Fortalezas:** desempeño parejo con el promedio del equipo.',
							me.length ? '**Oportunidades:** ' + lc(me) + ' por debajo del promedio. Conviene un acompañamiento enfocado ahí.' : '**Oportunidades:** ningún eje por debajo del promedio.',
							'**Puntos de juego del período:** ' + (x.puntos || 0) + '. **Reconocimientos acumulados:** ' + (x.reconocimientos || 0) + '.',
							'**Transición entre marbetes:** ' + fmtMin(x.transicionProm) + ' (equipo: ' + fmtMin(x.transicionEquipo) + ').',
						] },
					] },
				{ id: 'evolucion', titulo: 'Evolución', sub: 'Día a día en el período', bloques: [
					serie('terminados', C.azul, 'Marbetes terminados', '', 'barras'),
					serie('minProm', C.amarillo, 'Minutos por marbete', ' min', 'area', metas.metaMin),
					comparativo,
				] },
				{ id: 'trabajo', titulo: 'Dónde trabajó', sub: 'Familias, horarios e incidencias', bloques: [
					{ t: 'barras', titulo: 'Marbetes por familia', items: porFam.filter(function (f) { return f.terminados; }).sort(porDesc('terminados')).slice(0, 10).map(function (f) { return { label: f.name, valor: f.terminados, sub: (f.minProm === null || f.minProm === undefined ? '—' : f.minProm) + ' min/marbete · ' + f.unidades + ' und', color: C.aqua }; }) },
					{ t: 'calor', titulo: 'Sus horas de trabajo', data: a.calor || [] },
					tabla('incidencias-armador'),
				] },
			];
		} else if (tipo === 'familia' && todos) {
			var df = x.distribucion || { altas: 0, medias: 0, sanas: 0 }, nF = porFam.length;
			etiqueta = 'Reporte de todas las familias';
			secciones = [
				{ id: 'resumen', titulo: 'Resumen de la bodega', sub: 'Todas las familias juntas', conclusion: nF ? n(k.terminados) + ' marbetes y ' + n(k.unidades) + ' unidades en ' + nF + ' familias, a ' + n(k.undHora) + ' und/h.' : undefined, bloques: [kpis, palabras] },
				{ id: 'presion', titulo: 'Presión por familia', sub: 'Dónde se acumula el trabajo', conclusion: nF ? df.altas + ' en alta presión, ' + df.medias + ' en seguimiento y ' + df.sanas + ' sanas.' : undefined, bloques: [
					{ t: 'dona', titulo: 'Estado de las familias', sub: nF + ' familias con actividad', centro: String(nF), partes: [{ label: 'Alta presión (≥ 60)', valor: df.altas, color: C.bad }, { label: 'Seguimiento (40–59)', valor: df.medias, color: C.warn }, { label: 'Fluyen (< 40)', valor: df.sanas, color: C.ok }] },
					{ t: 'barras', titulo: 'Presión (0–100)', sub: 'Cola, espera, lentitud e incidencias', items: porFam.map(function (f) { return { label: f.name, valor: f.presion, sub: f.pendientes + ' pendientes · ' + (f.minProm === null || f.minProm === undefined ? '—' : f.minProm) + ' min/marbete', color: barrasFam(f) }; }) },
					{ t: 'barras', titulo: 'Pendientes por familia', items: porFam.slice().sort(porDesc('pendientes')).filter(function (f) { return f.pendientes; }).map(function (f) { return { label: f.name, valor: f.pendientes, color: C.naranja }; }) },
				] },
				{ id: 'comparativa', titulo: 'Comparativa', sub: 'Ritmo, tiempos y calidad de cada familia', bloques: [
					{ t: 'barras', titulo: 'Unidades armadas', unidad: ' und', items: porFam.slice().sort(porDesc('unidades')).map(function (f) { return { label: f.name, valor: f.unidades, sub: f.terminados + ' marbetes', color: C.azul }; }) },
					{ t: 'barras', titulo: 'Unidades por hora', sub: 'Bodega: ' + n(k.undHora) + ' und/h', unidad: ' und/h', items: porFam.slice().sort(porDesc('undHora')).map(function (f) { return { label: f.name, valor: f.undHora, color: f.undHora >= k.undHora ? C.aqua : C.gris }; }) },
					{ t: 'barras', titulo: 'Minutos por marbete', sub: 'Bodega: ' + fmtMin(k.minProm), unidad: ' min', items: porFam.filter(function (f) { return f.minProm !== null && f.minProm !== undefined; }).sort(porDesc('minProm')).map(function (f) { return { label: f.name, valor: f.minProm, color: C.amarillo }; }) },
					{ t: 'barras', titulo: 'Incidencias', items: porFam.filter(function (f) { return f.incidencias; }).sort(porDesc('incidencias')).map(function (f) { return { label: f.name, valor: f.incidencias, color: C.rojo }; }) },
					tabla('familias'),
				] },
				{ id: 'productos', titulo: 'Productos y horarios', sub: skus.length + ' SKUs armados en toda la bodega', conclusion: skus[0] ? skus[0].codigo + ' · ' + skus[0].descripcion + ' es el más armado (' + n(skus[0].unidades) + ' und).' : undefined, bloques: [
					skusBarras(),
					{ t: 'calor', titulo: 'Horas pico', sub: 'Marbetes terminados por día y hora', data: a.calor || [] },
					serie('unidades', C.azul, 'Unidades armadas', ' und', 'barras'),
					comparativo,
				] },
				{ id: 'plan', titulo: 'Plan de acción', sub: 'Qué hacer con las familias', bloques: [plan] },
			];
		} else if (tipo === 'familia') {
			var filaEq = x.posicion > 0;
			secciones = [
				{ id: 'resumen', titulo: 'Resumen', conclusion: filaEq ? n(k.terminados) + ' marbetes terminados y ' + k.pendientes + ' pendientes, a ' + n(k.undHora) + ' und/h (bodega: ' + n(x.undHoraBodega) + ').' : undefined, bloques: [kpis, palabras] },
				{ id: 'tendencia', titulo: 'Tendencia', sub: 'Producción y tiempos', bloques: [serie('unidades', C.azul, 'Unidades armadas', ' und', 'barras'), serie('minProm', C.amarillo, 'Minutos por marbete', ' min', 'area', metas.metaMin), comparativo] },
				{ id: 'productos', titulo: 'Productos', sub: skus.length + ' SKUs armados', conclusion: skus[0] ? skus[0].codigo + ' · ' + skus[0].descripcion + ' es el más armado (' + n(skus[0].unidades) + ' und).' : undefined, bloques: [
					skusBarras(),
					{ t: 'barras', titulo: 'SKUs con incidencias', items: skus.filter(function (s) { return s.incidencias; }).sort(porDesc('incidencias')).slice(0, 12).map(function (s) { return { label: s.codigo + ' · ' + s.descripcion, valor: s.incidencias, color: C.rojo }; }) },
				] },
				{ id: 'equipo', titulo: 'Equipo en la familia', sub: 'Quién la arma y cuándo', bloques: [
					{ t: 'barras', titulo: 'Marbetes por armador', items: porArm.slice().sort(porDesc('marbetes')).slice(0, 12).map(function (f) { return { label: f.armador.name, valor: f.marbetes, sub: f.undHora + ' und/h · ' + (f.minProm === null || f.minProm === undefined ? '—' : f.minProm) + ' min/marbete', color: C.aqua }; }) },
					{ t: 'calor', titulo: 'Horas pico de la familia', data: a.calor || [] },
				] },
			];
		} else if (tipo === 'incidencias') {
			var causas = x.causas || [], coloresCausa = [C.rojo, C.naranja, C.amarillo, C.violeta, C.azul, C.gris];
			secciones = [
				{ id: 'resumen', titulo: 'Resumen', conclusion: n(k.incidencias) + ' incidencias resueltas en ' + fmtMin(k.resolucionProm) + ' en promedio; ' + k.incidenciasAbiertas + ' siguen abiertas.', bloques: [
					{ t: 'kpis', items: [
						{ label: 'Incidencias', valor: k.incidencias, delta: dd('incidencias'), hint: k.tasaIncidencia + '% de los productos' },
						{ label: 'Abiertas', valor: k.incidenciasAbiertas, hint: 'sin marcar como resueltas' },
						{ label: 'Tiempo de resolución', valor: k.resolucionProm, dec: 1, suf: ' min', delta: dd('resolucionProm') },
						{ label: 'Camiones completos', valor: k.camionesListos, hint: 'de ' + k.camiones + ' con marbetes del período' },
						{ label: 'Recogida del patinador', valor: k.recogidaProm, dec: 1, suf: ' min', delta: dd('recogidaProm'), hint: k.recogidos + ' pallets recogidos' },
						{ label: 'Marbetes revisados', valor: k.revisados, hint: 'por el supervisor' },
					] },
					{ t: 'hallazgos', titulo: 'Hallazgos', items: r.hallazgos || [], span: 2 },
				] },
				{ id: 'causas', titulo: 'Causas y focos', sub: 'Por qué y dónde ocurren', conclusion: causas[0] ? '«' + causas[0].causa + '» explica el ' + Math.round(causas[0].n / Math.max(1, k.incidencias) * 100) + '% de las incidencias.' : undefined, bloques: [
					{ t: 'dona', titulo: 'Incidencias por causa', sub: 'Según la nota que deja el armador', centro: n(k.incidencias), partes: causas.slice(0, 5).map(function (c, i) { return { label: c.causa, valor: c.n, color: coloresCausa[i] }; }) },
					{ t: 'barras', titulo: 'Incidencias por familia', items: (x.porFamilia || []).slice(0, 10).map(function (f) { return { label: f.name, valor: f.n, color: C.rojo }; }) },
					{ t: 'barras', titulo: 'SKUs con más incidencias', span: 2, items: skus.filter(function (s) { return s.incidencias; }).sort(porDesc('incidencias')).slice(0, 10).map(function (s) { return { label: s.codigo + ' · ' + s.descripcion, valor: s.incidencias, sub: Math.round(s.incidencias / Math.max(1, s.marbetes) * 100) + '% de las veces que se pidió', color: C.naranja }; }) },
					serie('incidencias', C.rojo, 'Incidencias en el tiempo', '', 'barras'),
				] },
				{ id: 'detalle', titulo: 'Detalle de incidencias', sub: 'Cada reporte con su estado', bloques: [tabla('incidencias')] },
				{ id: 'despacho', titulo: 'Despacho', sub: 'Avance de cada camión', conclusion: k.camiones ? k.camionesListos + ' de ' + k.camiones + ' camiones completos (' + pctCam + ').' : undefined, bloques: [
					{ t: 'dona', titulo: 'Estado de los camiones', centro: pctCam, partes: [{ label: 'Completos', valor: k.camionesListos, color: C.ok }, { label: 'En proceso', valor: k.camiones - k.camionesListos, color: C.amarillo }] },
					{ t: 'barras', titulo: 'Camiones con más pendientes', items: (x.camionesPendientes || []).map(function (c) { return { label: 'Camión ' + c.camion, valor: c.faltan, sub: c.terminados + '/' + c.total + ' pallets · familias ' + (c.familias || []).join(', '), color: C.amarillo }; }) },
					tabla('camiones'),
				] },
				{ id: 'plan', titulo: 'Plan de acción', sub: 'Qué hacer en el próximo período', bloques: [plan] },
			];
		} else {
			// Ejecutivo
			var top = porArm[0], fam = porFam[0], deb = x.factorDebil, mt = x.mejorTramo, dUh = D.undHora || {};
			var nR = cuenta('riesgo'), nAt = cuenta('atencion'), nB = cuenta('bien');
			var nPlan = (r.plan || []).length, nAlta = (r.plan || []).filter(function (p) { return p.prioridad === 'Alta'; }).length;
			var est = (r.estrella && r.estrella.estado) || '';
			secciones = [
				{ id: 'resumen', titulo: 'Resumen ejecutivo', sub: 'Lo que hay que saber en un minuto', conclusion: k.terminados ? n(k.terminados) + ' marbetes y ' + n(k.unidades) + ' unidades a ' + n(k.undHora) + ' und/h, con ' + k.cumplimiento + '% de cumplimiento.' : 'Sin actividad en el período.', bloques: [kpis, palabras] },
				{ id: 'salud', titulo: 'Salud de la operación', sub: 'Índice operativo y sus cuatro factores', conclusion: k.terminados && deb ? 'Índice ' + k.indice + '/100 (' + est.toLowerCase() + '); el factor con más margen de mejora es ' + deb.label.toLowerCase() + ' (' + deb.valor + '/100).' : undefined,
					bloques: [{ t: 'factores', titulo: 'Composición del índice', sub: 'Cada factor va de 0 a 100 y pesa según su porcentaje', total: k.indice || 0, items: r.factores || [], span: 2 }] },
				{ id: 'hallazgos', titulo: 'Hallazgos', sub: 'Qué está funcionando y qué requiere atención', conclusion: lista([nR ? nR + ' ' + (nR === 1 ? 'riesgo' : 'riesgos') : '', nAt ? nAt + ' ' + (nAt === 1 ? 'alerta' : 'alertas') : '', nB ? nB + ' ' + (nB === 1 ? 'acierto' : 'aciertos') : '']) + (nR ? '' : ', sin riesgos críticos') + '.',
					bloques: [{ t: 'hallazgos', titulo: 'Hallazgos del período', items: r.hallazgos || [], span: 2 }] },
				{ id: 'tendencia', titulo: 'Tendencia', sub: 'Cómo evolucionó la producción', conclusion: mt && mt.unidades ? 'El pico fue ' + mt.label + ' con ' + n(mt.unidades) + ' unidades' + (dUh.pct !== null && dUh.pct !== undefined && hayAnt ? '; el ritmo ' + (dUh.pct >= 0 ? 'sube' : 'baja') + ' ' + Math.abs(dUh.pct) + '% frente al período anterior' : '') + '.' : undefined,
					bloques: [serie('unidades', C.azul, 'Unidades armadas', ' und', 'barras'), serie('undHora', C.aqua, 'Unidades por hora', ' und/h', 'area', metas.metaUndHora), comparativo] },
				{ id: 'equipo', titulo: 'Equipo', sub: 'Rendimiento por persona', conclusion: top ? top.armador.name + ' lidera con score ' + top.score + '; ' + (x.armadoresSobre80 || 0) + ' de ' + porArm.length + ' armadores superan 80 puntos.' : undefined, bloques: [
					podio(porArm),
					{ t: 'barras', titulo: 'Score por armador', sub: 'Verde ≥ 80 · ámbar 60–79 · rojo < 60', items: porArm.slice(0, 12).map(function (f) { return { label: f.armador.name, valor: f.score, sub: f.marbetes + ' marbetes · ' + f.undHora + ' und/h · ' + f.tasaIncidencia + '% incid.', color: colScore(f.score) }; }) },
					{ t: 'barras', titulo: 'Unidades por hora', sub: 'Ritmo efectivo de cada persona', unidad: ' und/h', items: porArm.slice().sort(porDesc('undHora')).slice(0, 12).map(function (f) { return { label: f.armador.name, valor: f.undHora, color: C.azul }; }) },
					tabla('armadores', 'Toca un encabezado para ordenar'),
				] },
				{ id: 'familias', titulo: 'Familias', sub: 'Dónde se concentra el trabajo', conclusion: fam ? fam.name + ' concentra la mayor presión (' + fam.presion + '/100) con ' + fam.pendientes + ' pendientes.' : undefined, bloques: [
					{ t: 'barras', titulo: 'Presión por familia', sub: 'Cola, espera, lentitud e incidencias (0–100)', items: porFam.slice(0, 10).map(function (f) { return { label: f.name, valor: f.presion, sub: f.pendientes + ' pendientes · ' + (f.minProm === null || f.minProm === undefined ? '—' : f.minProm) + ' min/marbete', color: barrasFam(f) }; }) },
					{ t: 'calor', titulo: 'Horas pico', sub: 'Marbetes terminados por día y hora', data: a.calor || [] },
					tabla('familias'),
				] },
				{ id: 'despacho', titulo: 'Despacho y calidad', sub: 'Tiempos de respuesta y avance de camiones', conclusion: k.camiones ? k.camionesListos + ' de ' + k.camiones + ' camiones completos; el patinador recoge en ' + fmtMin(k.recogidaProm) + ' y las incidencias se resuelven en ' + fmtMin(k.resolucionProm) + '.' : undefined, bloques: [
					{ t: 'dona', titulo: 'Camiones', sub: (k.camiones || 0) + ' camiones con marbetes del período', centro: pctCam, partes: [{ label: 'Listos', valor: k.camionesListos || 0, color: C.ok }, { label: 'En proceso', valor: (k.camiones || 0) - (k.camionesListos || 0), color: C.amarillo }] },
					{ t: 'kpis', items: [
						{ label: 'Espera en cola', valor: k.esperaProm, dec: 1, suf: ' min', delta: dd('esperaProm') },
						{ label: 'Recogida del patinador', valor: k.recogidaProm, dec: 1, suf: ' min', delta: dd('recogidaProm') },
						{ label: 'Resolución de incidencias', valor: k.resolucionProm, dec: 1, suf: ' min', delta: dd('resolucionProm') },
						{ label: 'Costo por unidad', valor: k.costoPorUnidad, pre: '$', dec: 0, delta: dd('costoPorUnidad'), hint: k.costo ? 'Total $' + n(k.costo) : 'Configura el costo por hora' },
					] },
				] },
				{ id: 'plan', titulo: 'Plan de acción', sub: 'Qué hacer en el próximo período', conclusion: nPlan + ' ' + (nPlan === 1 ? 'acción' : 'acciones') + (nAlta ? ', ' + nAlta + ' de prioridad alta' : '') + '. Marca cada una cuando quede hecha.', bloques: [plan] },
			];
		}
		secciones.push(metodologia());
		secciones.forEach(function (s) { s.bloques = s.bloques.filter(Boolean); });

		var gen = r.generado ? new Date(r.generado) : new Date();
		var generado;
		try { generado = gen.toLocaleString('es-CO', { dateStyle: 'long', timeStyle: 'short', timeZone: 'America/Bogota' }); } catch (e) { generado = gen.toLocaleString('es-CO'); }
		return {
			tipo: tipo, etiqueta: etiqueta, titulo: r.titulo, subtitulo: r.subtitulo || '', empresa: r.empresa || 'INDEGA', logo: logoSeguro(r.logo),
			periodo: (r.periodo && r.periodo.etiqueta) || '', comparadoCon: r.comparadoCon || '', generado: generado, demo: false,
			titular: r.titular || '', estrella: r.estrella || { label: '', valor: '—', detalle: '' }, veredicto: r.veredicto, claves: r.claves || [],
			portada: r.portada || [], resumenTexto: r.resumenTexto || '', secciones: secciones,
		};
	}

	/** El logo solo se usa si es una URL propia o absoluta que no sea de Firebase (Indega no lee nada de Firebase). */
	function logoSeguro(u) {
		if (!u || typeof u !== 'string') return null;
		if (/firebase|googleapis\.com|appspot\.com/i.test(u)) return null;
		if (/^(https?:|data:image\/)/i.test(u)) return u;
		try { return typeof location !== 'undefined' ? new URL(u, location.origin).href : null; } catch (e) { return null; }
	}

	var escHtml = function (s) { return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); };
	var cssStr = function (s) { return String(s).replace(/\\/g, '\\\\').replace(/"/g, '\\"').replace(/[\r\n]+/g, ' ').replace(/</g, '\\3c '); };

	/** Documento HTML autocontenido (reporte-html.ts): css y js son reporte-documento.css/.js. */
	function html(m, css, js) {
		// JSON seguro dentro de <script>.
		var data = JSON.stringify(m).replace(/</g, '\\u003c').replace(/\u2028/g, '\\u2028').replace(/\u2029/g, '\\u2029');
		var pie = cssStr(m.empresa + ' · ' + m.titulo + ' · ' + m.periodo);
		return '<!doctype html>\n<html lang="es">\n<head>\n<meta charset="utf-8">\n<meta name="viewport" content="width=device-width, initial-scale=1">\n<meta name="color-scheme" content="light dark">\n' +
			'<title>' + escHtml(m.titulo) + ' · ' + escHtml(m.empresa) + '</title>\n' +
			'<link rel="preconnect" href="https://fonts.googleapis.com">\n<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>\n' +
			'<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">\n' +
			'<style>' + css + '</style>\n<style>@media print{@page{@bottom-left{content:"' + pie + '"}}}</style>\n</head>\n<body data-theme="light">\n<div id="app"></div>\n' +
			// Cierre de script con la barra escapada (<\/): este archivo va incrustado en la página y un cierre literal lo cortaría
			'<script id="datos" type="application/json">' + data + '<\/script>\n<script>' + js + '<\/script>\n</body>\n</html>';
	}

	IDG.reportes = { TODOS: TODOS, modelo: modelo, html: html, fmtMin: fmtMin, slug: slug };

	// ═══ Pantalla ═══════════════════════════════════════════════════════════
	var P = IDG.panel;
	if (!P || typeof document === 'undefined') return;
	var esc = IDG.esc;
	var plantilla = function (id) { var el = document.getElementById(id); return el ? el.textContent : ''; };
	var DOC_CSS = plantilla('rp-doc-css'), DOC_JS = plantilla('rp-doc-js');

	var TIPOS = [
		{ id: 'ejecutivo', titulo: 'Ejecutivo del período', desc: 'La foto completa para gerencia: resultados, tendencia, equipo y plan de acción.', icon: '◆', color: '#2a78d6', incluye: ['Índice operativo', 'Comparativo', 'Hallazgos', 'Plan de acción'] },
		{ id: 'armador', titulo: 'Por armador', desc: 'Todo el equipo junto o la ficha de una persona: score, perfil, evolución y familias.', icon: '●', color: '#1baf7a', incluye: ['Score y puesto', 'Radar vs. equipo', 'Evolución', 'Recomendaciones'] },
		{ id: 'familia', titulo: 'Por familia', desc: 'Todas las familias juntas o una sola: presión, tiempos, referencias y quién la arma.', icon: '▲', color: '#eb6834', incluye: ['Presión', 'SKU principales', 'Horas pico', 'Armadores'] },
		{ id: 'incidencias', titulo: 'Incidencias y despacho', desc: 'Novedades por causa, familia y referencia, tiempos de resolución y camiones.', icon: '■', color: '#e34948', incluye: ['Causas', 'Resolución', 'Recogida', 'Camiones'] },
	];
	var AN = IDG.an; // panel-analisis-comun.js: selector de periodo compartido (memoria «siamo:analisis-periodo»)
	var ui = { tipo: 'ejecutivo', objetivo: { armador: TODOS, familia: TODOS }, tema: 'claro', periodo: AN.periodo('7d') };
	var R = null, HTML = '', ARCHIVO = 'reporte', pedido = 0, cargando = false, error = null, selPer = null;

	// ─── Esqueleto ──────────────────────────────────────────────────────────
	P.vista.innerHTML = '<div class="rp" style="display:grid;gap:16px;padding-bottom:24px">' +
		'<div class="viewhead" style="margin:0"><h1>Reportes</h1><span class="who">Reportes ejecutivos interactivos: velos aquí, descárgalos o imprímelos en PDF.</span></div>' +
		'<div id="rp-periodo"></div>' +
		'<div class="rp-grid" id="rp-tipos"></div>' +
		'<div class="panel rp-acciones" id="rp-acciones"></div>' +
		'<div id="rp-aviso"></div>' +
		'<div class="panel" style="padding:0;overflow:hidden">' +
			'<div class="rp-vh"><span style="display:flex;gap:5px"><i style="background:#FF5F57"></i><i style="background:#FEBC2E"></i><i style="background:#28C840"></i></span>' +
			'<span class="mono" id="rp-archivo" style="font-size:11.5px;color:var(--faint);margin-left:8px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"></span>' +
			'<span style="margin-left:auto;font-size:11.5px;color:var(--faint)" id="rp-estado">Vista previa en vivo · se actualiza con el período</span></div>' +
			'<div id="rp-previa" style="position:relative"></div></div>' +
		'<div style="font-size:12px;color:var(--faint);line-height:1.6"><b>PDF:</b> en el diálogo de impresión elige «Guardar como PDF», tamaño A4 y activa «Gráficos de fondo». · ' +
		'<b>HTML interactivo:</b> se abre en cualquier navegador sin internet; incluye búsqueda y orden en tablas, exportación a CSV, tooltips, tema oscuro y modo presentación.</div></div>';

	var $ = function (s) { return IDG.$(s, P.vista); };

	function pintarPeriodo() { if (selPer) selPer.etiqueta(R && R.periodo ? R.periodo.etiqueta : ''); }

	function pintarTipos() {
		$('#rp-tipos').innerHTML = TIPOS.map(function (t, i) {
			return '<button type="button" class="rp-card' + (ui.tipo === t.id ? ' on' : '') + '" style="--rc:' + t.color + ';animation-delay:' + i * 70 + 'ms" data-tipo="' + t.id + '" aria-pressed="' + (ui.tipo === t.id) + '">' +
				'<div style="position:relative;display:grid;gap:10px"><div style="display:flex;align-items:center;gap:10px"><span class="rp-ico">' + t.icon + '</span><b style="font-size:14.5px">' + esc(t.titulo) + '</b></div>' +
				'<span style="font-size:12.5px;color:var(--mut);line-height:1.45">' + esc(t.desc) + '</span>' +
				'<div style="display:flex;flex-wrap:wrap;gap:5px">' + t.incluye.map(function (x) { return '<span class="rp-chip">' + esc(x) + '</span>'; }).join('') + '</div></div></button>';
		}).join('');
	}

	function pintarAcciones() {
		var h = '', sel = 'padding:8px 10px;border-radius:10px;border:1px solid var(--line2);background:var(--panel);color:var(--tx);font:inherit;font-size:13px;min-width:220px;max-width:100%';
		var obj = (R && R.objetivos) || { armadores: [], familias: [] };
		if (ui.tipo === 'armador' || ui.tipo === 'familia') {
			var arm = ui.tipo === 'armador', xs = arm ? obj.armadores : obj.familias, v = ui.objetivo[ui.tipo];
			h += '<label style="display:flex;gap:8px;align-items:center;font-size:13px;font-weight:600;margin:0">' + (arm ? 'Armador' : 'Familia') +
				'<select id="rp-objetivo" style="' + sel + '"><option value="' + TODOS + '">★ ' + (arm ? 'Todos los armadores' : 'Todas las familias') + ' (general)' + (xs.length ? ' · ' + xs.length : '') + '</option>' +
				(xs.length ? '<option disabled>──────────</option>' : '') +
				xs.map(function (o) { return '<option value="' + esc(o.id) + '"' + (String(o.id) === String(v) ? ' selected' : '') + '>' + esc(o.etiqueta) + '</option>'; }).join('') + '</select></label>';
		} else {
			var k = R && R.analisis && R.analisis.actual ? R.analisis.actual.kpis : null;
			var it = function (v, l) { return '<span><b class="mono" style="color:var(--tx);font-size:16px">' + (k ? IDG.n(v) : '—') + '</b> ' + l + '</span>'; };
			h += '<div style="display:flex;gap:18px;font-size:12.5px;color:var(--mut);flex-wrap:wrap">' + (k ? it(k.terminados, 'marbetes') + it(k.unidades, 'unidades') + it(k.incidencias, 'incidencias') + it(k.indice, '/100 índice') : it(0, 'marbetes')) + '</div>';
		}
		var dis = HTML ? '' : ' disabled';
		h += '<div style="margin-left:auto;display:flex;gap:8px;flex-wrap:wrap">' +
			'<button type="button" class="rp-btn" data-acc="tema" title="Cambiar tema de la vista previa">' + (ui.tema === 'claro' ? '☾ Oscuro' : '☀ Claro') + '</button>' +
			'<button type="button" class="rp-btn" data-acc="recargar" title="Volver a calcular con los datos actuales">↻</button>' +
			'<button type="button" class="rp-btn" data-acc="abrir"' + dis + ' title="Abrir el reporte a pantalla completa en una pestaña nueva">↗ Abrir</button>' +
			'<button type="button" class="rp-btn" data-acc="presentar"' + dis + ' title="Abrir en modo presentación (flechas para avanzar, Esc para salir)">▶ Presentar</button>' +
			'<button type="button" class="rp-btn" data-acc="pdf"' + dis + ' title="Abrir el diálogo de impresión: elige «Guardar como PDF»">⎙ PDF</button>' +
			'<button type="button" class="rp-btn p" data-acc="descargar"' + dis + ' title="Descargar el reporte interactivo">⬇ Descargar HTML interactivo</button></div>';
		$('#rp-acciones').innerHTML = h;
	}

	function pintarPrevia() {
		var cont = $('#rp-previa');
		$('#rp-archivo').textContent = ARCHIVO + '.html';
		$('#rp-estado').textContent = cargando ? 'Calculando…' : 'Vista previa en vivo · se actualiza con el período';
		var velo = cont.querySelector('.rp-velo');
		if (error && !HTML) { cont.innerHTML = '<div style="padding:40px;text-align:center;color:var(--mut)">No se pudo generar el reporte: ' + esc(error) + '</div>'; return; }
		if (!HTML) { cont.innerHTML = '<div class="arm-loading" style="padding:40px"><div class="arm-loading-spinner"></div><span>Cargando datos para los reportes…</span></div>'; return; }
		var fr = cont.querySelector('iframe');
		if (!fr) {
			// Auditoría 2026-12: sin allow-same-origin (con allow-scripts, el documento quedaría con el origen de OpForce).
			// El documento no lo necesita: localStorage va en try/catch, el tema llega por postMessage y descarga con Blob.
			cont.innerHTML = '<iframe class="rp-frame" title="Vista previa del reporte" sandbox="allow-scripts allow-modals allow-popups allow-downloads"></iframe>';
			fr = cont.querySelector('iframe');
			fr.addEventListener('load', function () { if (ui.tema === 'oscuro') enviar('tema-oscuro'); });
			velo = null;
		}
		if (fr.getAttribute('data-html') !== String(pedido)) { fr.srcdoc = HTML; fr.setAttribute('data-html', String(pedido)); }
		if (cargando && !velo) { velo = document.createElement('div'); velo.className = 'rp-velo'; velo.innerHTML = '<div class="arm-loading-spinner"></div>'; cont.appendChild(velo); }
		if (!cargando && velo) velo.remove();
	}

	function aviso(t) {
		var el = $('#rp-aviso');
		el.innerHTML = '<div role="status" class="rp-aviso">' + esc(t) + '</div>';
		clearTimeout(aviso.t);
		aviso.t = setTimeout(function () { el.innerHTML = ''; }, 2600);
	}

	function enviar(msg) { var fr = $('#rp-previa iframe'); try { if (fr && fr.contentWindow) fr.contentWindow.postMessage(msg, '*'); } catch (e) { /* */ } }

	// ─── Datos ──────────────────────────────────────────────────────────────
	function consulta() {
		var q = 'tipo=' + encodeURIComponent(ui.tipo);
		if (ui.tipo === 'armador' || ui.tipo === 'familia') q += '&objetivo=' + encodeURIComponent(ui.objetivo[ui.tipo] || TODOS);
		return AN.url('analisis/reporte', ui.periodo, q);
	}

	function cargar() {
		var mio = ++pedido;
		cargando = true; error = null;
		pintarPrevia();
		return IDG.api(consulta()).then(function (r) {
			if (mio !== pedido) return;
			// Si el objetivo ya no existe en el período, se vuelve al consolidado general.
			if ((r.tipo === 'armador' || r.tipo === 'familia') && r.objetivo !== TODOS) {
				var xs = (r.objetivos || {})[r.tipo === 'armador' ? 'armadores' : 'familias'] || [];
				if (!xs.some(function (o) { return String(o.id) === String(r.objetivo); })) { ui.objetivo[r.tipo] = TODOS; return cargar(); }
			}
			R = r;
			ARCHIVO = String(r.archivo || 'reporte.html').replace(/\.html$/, '');
			HTML = DOC_CSS && DOC_JS ? html(modelo(r), DOC_CSS, DOC_JS) : '';
			if (!HTML) error = 'faltan las plantillas del documento';
			cargando = false;
			pintarPeriodo(); pintarAcciones(); pintarPrevia();
		}).catch(function (e) {
			if (mio !== pedido) return;
			cargando = false; error = e.message;
			IDG.toast('Reportes: ' + e.message, 'error');
			pintarAcciones(); pintarPrevia();
		});
	}

	// ─── Acciones ───────────────────────────────────────────────────────────
	function blobUrl() { return URL.createObjectURL(new Blob([HTML], { type: 'text/html;charset=utf-8' })); }
	function descargar() {
		var url = blobUrl(), a = document.createElement('a');
		a.href = url; a.download = ARCHIVO + '.html';
		document.body.appendChild(a); a.click(); a.remove();
		setTimeout(function () { URL.revokeObjectURL(url); }, 4000);
		aviso('Reporte HTML descargado. Ábrelo con doble clic: funciona sin internet.');
	}
	function abrir(hash) {
		var url = blobUrl(), w = window.open(url + hash, '_blank');
		if (!w) {
			// Bloqueador de ventanas: se usa la vista previa.
			if (hash) enviar(hash === '#imprimir' ? 'imprimir' : 'presentar');
			aviso('Tu navegador bloqueó la ventana nueva; se usó la vista previa.');
		}
		setTimeout(function () { URL.revokeObjectURL(url); }, 60000);
	}

	P.vista.addEventListener('click', function (e) {
		var t = e.target.closest('[data-tipo]');
		if (t) { if (ui.tipo !== t.dataset.tipo) { ui.tipo = t.dataset.tipo; pintarTipos(); pintarAcciones(); cargar(); } return; }
		var b = e.target.closest('[data-acc]');
		if (!b || b.disabled) return;
		var acc = b.dataset.acc;
		if (acc === 'tema') { ui.tema = ui.tema === 'claro' ? 'oscuro' : 'claro'; enviar(ui.tema === 'oscuro' ? 'tema-oscuro' : 'tema-claro'); pintarAcciones(); }
		else if (acc === 'recargar') cargar();
		else if (acc === 'abrir') abrir('');
		else if (acc === 'presentar') abrir('#presentar');
		else if (acc === 'pdf') abrir('#imprimir');
		else if (acc === 'descargar') descargar();
	});
	P.vista.addEventListener('change', function (e) {
		if (e.target.id === 'rp-objetivo') { ui.objetivo[ui.tipo] = e.target.value; cargar(); }
	});

	// El selector guarda el periodo (compartido con Analítica, Indicadores…) y avisa el cambio.
	if (AN.estilos) AN.estilos();
	selPer = AN.selector($('#rp-periodo'), ui.periodo, function () { cargar(); });
	pintarTipos(); pintarAcciones();
	cargar();
})();
