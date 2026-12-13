/*
 * INDEGA nativo · Historial (port de mod-historial.tsx). Cuatro pestañas:
 *  - Resumen y recomendaciones: KPIs del periodo (motor común), hallazgos y actividad reciente.
 *  - Jornadas: marbetes terminados agrupados por jornada (archivado), con detalle y análisis de cada una.
 *  - Actividad: bitácora (300 eventos) con búsqueda y filtro por categoría.
 *  - Registrar picking: DESHABILITADO. En la app original guarda en la colección `pickings` de Firebase;
 *    en PostgreSQL no existe esa tabla, así que el formulario, el importador Excel y la plantilla se
 *    muestran apagados con una nota (no se lee ni se escribe nada).
 * Datos: GET clientes/indega/n/analisis, analisis/eventos, analisis/jornadas y analisis/jornada (PostgreSQL).
 * Refresca cada 60 s y con cada aviso de Reverb, sin parpadeo (solo repinta lo que cambió).
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, esc = IDG.esc, AN = IDG.an, I = IDG.I || {};
	var per = AN.periodo('7d');

	var CATEGORIAS = ['Asignaciones', 'Escaneos', 'Picking', 'Carga SAP', 'Equipo', 'Marbetes', 'Despacho', 'Señal'];
	var ICONO = {
		zone_assigned: 'users', zone_unassigned: 'users', zone_paused: 'pause', membrete_created: 'box', membrete_assigned: 'users', membrete_started: 'qr',
		membrete_completed: 'check', membrete_cancelled: 'users', membrete_product_completed: 'check', membrete_product_incident: 'alert', membrete_product_parte: 'check',
		membrete_product_incident_resolved: 'check', scan_started: 'qr', scan_finished: 'check', picking_manual: 'box', picking_bulk: 'upload', sap_import: 'upload',
		armador_created: 'users', armador_deleted: 'users', zones_imported: 'upload', armador_zona_asignada: 'users', armador_zona_desasignada: 'users',
		pallets_recogidos: 'check', membrete_revisado: 'check', membrete_complementado: 'check', prioridad_camion: 'alert', senal_perdida: 'alert',
		membrete_claimed: 'qr', cycle_started: 'check', cycle_paused: 'pause', cycle_resumed: 'check', cycle_completed: 'check',
	};
	var NIVEL = { warn: 'var(--s-inc)', info: 'var(--s-active)', good: 'var(--s-done)' };
	// En la app original se guardaba en la colección «pickings»; en PostgreSQL aún no existe su tabla.
	var NOTA_PICKING = 'El registro manual de picking (formulario, carga en Excel y plantilla) aún no está disponible en esta versión: falta su tabla en la base de datos. La producción se sigue midiendo sola con los marbetes.';

	var ui = { tab: 'resumen', actQ: '', actCat: 'Todos', abierta: null, primera: { resumen: true, jornadas: true } };
	var d = { analisis: null, eventos: null, jornadas: null, detalle: {} };
	var firmas = {}, seq = { analisis: 0, eventos: 0, jornadas: 0 };

	/** «justo ahora», «hace N min/h/d» (como el original). */
	function relTime(ts) {
		var min = Math.floor((Date.now() - ts) / 60000);
		if (min < 1) return 'justo ahora';
		if (min < 60) return 'hace ' + min + ' min';
		var h = Math.floor(min / 60);
		if (h < 24) return 'hace ' + h + ' h';
		return 'hace ' + Math.floor(h / 24) + ' d';
	}
	var ic = function (n) { return I[n] || I.check || ''; };

	// ─── Esqueleto ──────────────────────────────────────────────────────────
	AN.estilos();
	P.vista.innerHTML = '<style>' +
		'#idg .hi-jor{border:1px solid var(--line);border-radius:12px;background:var(--panel)}#idg .hi-jor.abierta{background:var(--panel2)}' +
		'#idg .hi-jor-b{width:100%;display:grid;grid-template-columns:minmax(170px,1.3fr) repeat(5,minmax(80px,1fr)) 110px;gap:10px;align-items:center;padding:10px 12px;border:0;background:transparent;color:var(--tx);font:inherit;text-align:left;cursor:pointer}' +
		'#idg .hi-jor-b small{display:block;font-size:10.5px;color:var(--faint)}#idg .hi-jor-b .h{display:block;font-size:11px;color:var(--faint)}' +
		'#idg .hi-eq{display:flex;justify-content:space-between;gap:10px;font-size:12.5px;border-bottom:1px solid var(--line);padding:4px 0}' +
		'#idg .hi-apagado{opacity:.55;pointer-events:none;user-select:none}' +
		'#idg .hi-tabs{max-width:100%;overflow-x:auto}' +
		'@media (max-width:860px){#idg .hi-jor-b{grid-template-columns:1fr 1fr 1fr}#idg .hi-jor-b>:first-child{grid-column:1/-1}#idg .hi-pick-g{grid-template-columns:1fr!important}}' +
		'</style>' +
		'<div class="an-vista">' +
		'<div class="historial-tabs hi-tabs" role="tablist">' +
		'<button type="button" data-tab="resumen" title="Ver KPIs, producción real y recomendaciones basadas en datos">' + (I.bulb || '') + ' Resumen y recomendaciones</button>' +
		'<button type="button" data-tab="jornadas" title="Cada jornada finalizada con sus números">' + (I.chart || '') + ' Jornadas (<span id="hi-nj">…</span>)</button>' +
		'<button type="button" data-tab="actividad" title="Bitácora en vivo — asignaciones, escaneos, picking, SAP">' + (I.history || '') + ' Actividad (<span id="hi-na">…</span>)</button>' +
		'<button type="button" data-tab="picking" title="Registrar producción real por familia/armador">' + (I.box || '') + ' Registrar picking</button></div>' +
		'<div id="hi-resumen" class="an-vista" style="padding:0"><div id="hi-per"></div><div id="hi-res"><div class="an-cargando">Cargando…</div></div></div>' +
		'<div id="hi-jornadas" hidden></div>' +
		'<div id="hi-actividad" hidden><div class="panel"><div class="panel-h"><h3 id="hi-act-t">Bitácora de actividad</h3><span class="hint">En vivo — se actualiza sola</span></div>' +
		'<div style="padding:12px 16px;display:flex;gap:8px;flex-wrap:wrap;border-bottom:1px solid var(--line)"><input id="hi-act-q" type="search" class="idg-sel" placeholder="Buscar en la bitácora…" style="min-width:200px" aria-label="Buscar en la bitácora">' +
		'<span id="hi-act-cats" style="display:flex;gap:6px;flex-wrap:wrap"></span></div><div id="hi-act-l"></div></div></div>' +
		'<div id="hi-picking" hidden></div></div>';

	var selector = AN.selector(IDG.$('#hi-per'), per, function () { firmas.analisis = ''; ui.primera.resumen = true; cargarAnalisis(); });

	function verTab() {
		IDG.$$('[data-tab]').forEach(function (b) { var on = b.getAttribute('data-tab') === ui.tab; b.classList.toggle('on', on); b.setAttribute('aria-selected', on); });
		['resumen', 'jornadas', 'actividad', 'picking'].forEach(function (t) { IDG.$('#hi-' + t).hidden = t !== ui.tab; });
	}

	// ─── Resumen ────────────────────────────────────────────────────────────
	/** Recomendaciones: hallazgos del motor + aviso de picking (port del motor de reglas de mod-historial). */
	function recomendaciones(hallazgos) {
		var recs = (hallazgos || []).map(function (h) {
			return { level: h.tono === 'bien' ? 'good' : h.tono === 'info' ? 'info' : 'warn', text: h.titulo + '. ' + h.detalle + (h.accion ? ' → ' + h.accion : '') };
		});
		// Sin tabla de pickings en PostgreSQL: siempre «no hay registros manuales» (la regla de costo por zona no aplica).
		recs.push({ level: 'info', text: 'No hay registros manuales de picking (opcional): la producción se mide sola con los marbetes. Usa la pestaña Picking solo para producción que no pasa por la app.' });
		if (!recs.length) recs.push({ level: 'good', text: 'Todo se ve en orden: sin incidencias abiertas, sin zonas prioritarias pendientes y sin desbalances importantes de productividad.' });
		return recs;
	}
	function itemActividad(e) {
		return '<div class="activity-item" title="' + esc(e.message + ' — ' + new Date(e.createdAt).toLocaleString('es-CO') + ' · ' + (e.actorName || 'sistema') + ' · ' + e.type) + '">' +
			'<span class="activity-icon">' + ic(ICONO[e.type]) + '</span><div class="activity-body"><div class="activity-msg">' + esc(e.message) + '</div>' +
			'<div class="activity-meta">' + relTime(e.createdAt) + (e.actorName ? ' · ' + esc(e.actorName) : '') + (e.zoneCode ? ' · <span class="mono">' + esc(e.zoneCode) + '</span>' : '') + '</div></div></div>';
	}
	function pintarResumen() {
		var j = d.analisis; if (!j) return;
		AN.animar(P.vista, ui.primera.resumen);
		selector.etiqueta((j.periodo && j.periodo.etiqueta) || '');
		var a = j.actual, k = a.kpis, dl = j.deltas || {};
		var evs = (d.eventos && d.eventos.eventos) || [];
		var h = '<div class="an-kpis">' +
			AN.kpi({ label: 'Marbetes terminados', valor: k.terminados, d: dl.terminados, hint: k.cumplimiento + '% de cumplimiento', spark: (a.serie || []).map(function (p) { return p.terminados; }) }) +
			AN.kpi({ label: 'Unidades armadas', valor: k.unidades, d: dl.unidades, hint: AN.fmtNum(k.undHora) + ' und/h', color: '#2a78d6', delay: 60 }) +
			AN.kpi({ label: 'Horas efectivas', valor: k.horasEfectivas, dec: 1, hint: k.armadoresActivos + ' armadores', color: '#1baf7a', delay: 120 }) +
			AN.kpi({ label: 'Costo mano de obra', valor: k.costo, pre: '$', d: dl.costo, hint: k.costoPorUnidad ? '$' + AN.fmtNum(k.costoPorUnidad) + ' por unidad' : 'Configura el costo por hora', color: '#4a3aa7', delay: 180 }) +
			'</div>' +
			'<div style="font-size:11.5px;font-weight:700;color:var(--faint);text-transform:uppercase;letter-spacing:.06em">Producción registrada a mano (pestaña Picking)</div>' +
			'<div class="summary-chips" style="margin:0" title="' + esc(NOTA_PICKING) + '">' +
			'<div class="schip"><div class="n mono">0</div><div class="l">Registros de picking</div></div>' +
			'<div class="schip"><div class="n mono">0</div><div class="l">Unidades recolectadas</div></div>' +
			'<div class="schip"><div class="n mono">—</div><div class="l">Producción real (uds/hora)</div></div>' +
			'<div class="schip"><div class="n mono">$0</div><div class="l">Costo total de mano de obra</div></div></div>' +
			P.caja('Recomendaciones', '<div>' + recomendaciones(j.hallazgos).map(function (r) {
				return '<div class="rec-card"><span class="rec-dot" style="background:' + NIVEL[r.level] + '"></span><span class="rec-text">' + esc(r.text) + '</span></div>';
			}).join('') + '</div>', 'Alertas calculadas a partir de tus datos reales, no son adivinanzas') +
			P.caja('Actividad reciente', !d.eventos ? '<div class="an-cargando">Cargando…</div>' : !evs.length ? '<div style="padding:30px;text-align:center;color:var(--faint);font-size:12.5px">Todavía no hay actividad registrada.</div>' :
				'<div class="activity-feed" style="max-height:260px">' + evs.slice(0, 8).map(itemActividad).join('') + '</div>', 'Los últimos movimientos', '<button type="button" class="btn sm" data-ir="actividad">Ver todo</button>');
		IDG.$('#hi-res').innerHTML = h;
		ui.primera.resumen = false;
	}

	// ─── Jornadas ───────────────────────────────────────────────────────────
	function detalleJornada(jo) {
		var x = d.detalle[jo.clave], h = '';
		if (x === undefined) h = '<button type="button" class="btn sm" data-analisis="' + esc(jo.clave) + '" style="justify-self:start;margin-top:4px">' + (I.chart || '') + ' Ver análisis de la jornada</button>';
		else if (x === null) h = '<div class="an-cargando" style="padding:12px">Cargando análisis…</div>';
		else if (x.error) h = '<div class="alert warn">' + esc(x.error) + '</div>';
		else {
			var k = x.analisis.kpis;
			h = '<div style="font-size:11px;font-weight:700;color:var(--faint);text-transform:uppercase;margin-top:8px">Análisis de la jornada</div>' +
				'<div class="an-kpis" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr))">' +
				AN.kpi({ label: 'Terminados', valor: k.terminados, hint: k.cumplimiento + '% de cumplimiento' }) +
				AN.kpi({ label: 'Und/h', valor: k.undHora, color: '#2a78d6', hint: AN.fmtNum(k.unidades) + ' unidades' }) +
				AN.kpi({ label: 'Min/marbete', valor: k.minProm, dec: 1, color: '#1baf7a', hint: k.enMeta !== null && k.enMeta !== undefined ? k.enMeta + '% en meta' : 'sin meta' }) +
				AN.kpi({ label: 'Incidencias', valor: k.incidencias, color: 'var(--s-inc)', hint: k.tasaIncidencia + '% de productos' }) +
				AN.kpi({ label: 'Costo', valor: k.costo, pre: '$', color: '#4a3aa7', hint: k.costoPorUnidad ? '$' + AN.fmtNum(k.costoPorUnidad) + ' por unidad' : 'sin costo por hora' }) +
				AN.kpi({ label: 'Índice', valor: k.indice, color: 'var(--accent)', hint: k.armadoresActivos + ' armadores · ' + k.familiasActivas + ' familias' }) + '</div>' +
				((x.analisis.hallazgos || []).length ? '<div class="an-grid" style="gap:8px">' + x.analisis.hallazgos.slice(0, 4).map(AN.hallazgo).join('') + '</div>' : '');
		}
		return '<div style="padding:0 12px 12px;display:grid;gap:6px"><div style="font-size:11px;font-weight:700;color:var(--faint);text-transform:uppercase">Equipo de la jornada</div>' +
			((jo.equipo || []).map(function (e) { return '<div class="hi-eq"><span>' + esc(e.nombre) + '</span><span class="mono">' + e.marbetes + ' marbetes · ' + AN.fmtNum(e.unidades) + ' und</span></div>'; }).join('') || '<div style="font-size:12px;color:var(--faint)">—</div>') +
			'<div style="font-size:11.5px;color:var(--mut)">Duración ' + AN.fmtMin(jo.duracionMin) + ' · ' + jo.familias + ' familias con trabajo</div>' + h + '</div>';
	}
	function pintarJornadas() {
		var j = d.jornadas; if (!j) return;
		AN.animar(P.vista, ui.primera.jornadas);
		var js = (j.jornadas || []).slice(0, 60), cel = function (v, l, color) { return '<span><b class="mono"' + (color ? ' style="color:' + color + '"' : '') + '>' + v + '</b><small>' + l + '</small></span>'; };
		var cuerpo = !js.length ? AN.vacio(160, 'Aún no hay jornadas con marbetes terminados') : '<div style="display:grid;gap:8px">' + js.map(function (jo) {
			var open = ui.abierta === jo.clave;
			return '<div class="hi-jor an-rise' + (open ? ' abierta' : '') + '"><button type="button" class="hi-jor-b" data-jor="' + esc(jo.clave) + '" aria-expanded="' + open + '">' +
				'<span><b>' + esc(jo.etiqueta) + '</b><span class="h">' + esc(jo.horario) + '</span></span>' +
				cel(jo.marbetes, 'marbetes') + cel(AN.fmtNum(jo.unidades), 'unidades') + cel(jo.undHora === null || jo.undHora === undefined ? '—' : AN.fmtNum(jo.undHora), 'und/h') +
				cel(jo.minProm === null || jo.minProm === undefined ? '—' : Number(jo.minProm).toFixed(1), 'min/marbete') + cel(jo.incidencias, 'incidencias', jo.incidencias ? 'var(--s-inc)' : '') +
				AN.spark(jo.serie && jo.serie.length > 1 ? jo.serie : [0, 0], undefined, 26) + '</button>' + (open ? detalleJornada(jo) : '') + '</div>';
		}).join('') + '</div>';
		IDG.$('#hi-jornadas').innerHTML = AN.card('Jornadas', cuerpo, { sub: 'Cada jornada finalizada queda guardada con sus marbetes. Toca una para ver el detalle.' });
		ui.primera.jornadas = false;
	}

	// ─── Actividad ──────────────────────────────────────────────────────────
	function pintarCategorias() {
		IDG.$('#hi-act-cats').innerHTML = ['Todos'].concat(CATEGORIAS).map(function (c) { return '<button type="button" class="btn sm' + (ui.actCat === c ? ' primary' : '') + '" data-cat="' + esc(c) + '">' + esc(c) + '</button>'; }).join('');
	}
	function filtrarActividad(evs) {
		var q = ui.actQ.trim().toLowerCase();
		return evs.filter(function (e) { return ui.actCat === 'Todos' || e.categoria === ui.actCat; })
			.filter(function (e) { return !q || (e.message + ' ' + (e.actorName || '') + ' ' + (e.zoneCode || '')).toLowerCase().indexOf(q) >= 0; });
	}
	function pintarActividad() {
		if (!d.eventos) return;
		var l = filtrarActividad(d.eventos.eventos || []);
		IDG.$('#hi-act-t').textContent = 'Bitácora de actividad (' + l.length + ')';
		IDG.$('#hi-act-l').innerHTML = !l.length ? '<div style="padding:40px;text-align:center;color:var(--faint)">Sin actividad en esta categoría todavía.</div>' : '<div class="activity-feed">' + l.map(itemActividad).join('') + '</div>';
	}

	// ─── Registrar picking (deshabilitado: sin tabla en PostgreSQL) ─────────
	function pintarPicking() {
		var fam = (P.estado && P.estado.familias) || [], arm = (P.armadores ? P.armadores() : []);
		var nota = '<div class="alert warn" style="margin:0"><div><div class="at">No disponible todavía</div><div class="ab">' + esc(NOTA_PICKING) + '</div></div></div>';
		IDG.$('#hi-picking').innerHTML = '<div style="display:grid;gap:16px">' + nota +
			P.caja('Registrar picking (manual)', '<div class="hi-apagado" aria-disabled="true" style="padding:16px"><div class="hi-pick-g" style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px">' +
				'<div class="field"><label>Zona</label><select disabled>' + (fam.length ? fam.map(function (f) { return '<option>' + esc(f.code) + '</option>'; }).join('') : '<option>Sin zonas</option>') + '</select></div>' +
				'<div class="field"><label>Armador (opcional)</label><select disabled><option>Sin asignar</option>' + arm.map(function (a) { return '<option>' + esc(a.name) + '</option>'; }).join('') + '</select></div>' +
				'<div class="field"><label>Fecha del picking</label><input type="date" disabled></div>' +
				'<div class="field"><label>Cantidad</label><input type="number" disabled placeholder="Ej. 24"></div>' +
				'<div class="field"><label>Tiempo (minutos)</label><input type="number" disabled placeholder="Ej. 18"></div>' +
				'<div class="field"><label>Notas (opcional)</label><input disabled placeholder="Observaciones"></div></div>' +
				'<button type="button" class="btn primary" disabled>Guardar registro</button></div>', 'Zona por zona, con costo calculado automáticamente') +
			P.caja('Carga masiva (Excel)', '<div class="hi-apagado" aria-disabled="true" style="padding:16px"><div class="drop"><div class="di">' + (I.upload || '') + '</div>' +
				'<h4>Sube el Excel con el historial de picking</h4><p>El nombre del armador se compara con el roster de Equipo.</p>' +
				'<div class="btns"><button type="button" class="btn primary" disabled>' + (I.file || '') + ' Seleccionar archivo</button><button type="button" class="btn" disabled>Descargar plantilla (plantilla_picking_siamo.xlsx)</button></div></div></div>', 'Zona · Armador · Fecha · Cantidad · Tiempo (min)') +
			P.caja('Registros de picking', '<div style="padding:30px;text-align:center;color:var(--faint);font-size:12.5px">Sin registros de picking.</div>') + '</div>';
	}

	// ─── Eventos de la vista ────────────────────────────────────────────────
	P.vista.addEventListener('click', function (e) {
		var t = e.target.closest('[data-tab],[data-ir]');
		if (t) {
			ui.tab = t.getAttribute('data-tab') || t.getAttribute('data-ir'); verTab();
			if (ui.tab === 'actividad') pintarActividad();
			if (ui.tab === 'picking') pintarPicking();
			return;
		}
		var c = e.target.closest('[data-cat]');
		if (c) { ui.actCat = c.getAttribute('data-cat'); pintarCategorias(); pintarActividad(); return; }
		var an = e.target.closest('[data-analisis]');
		if (an) { cargarDetalle(an.getAttribute('data-analisis')); return; }
		var jb = e.target.closest('[data-jor]');
		if (jb) { var k = jb.getAttribute('data-jor'); ui.abierta = ui.abierta === k ? null : k; pintarJornadas(); }
	});
	IDG.$('#hi-act-q').addEventListener('input', function (e) { ui.actQ = e.target.value; pintarActividad(); });

	// ─── Datos ──────────────────────────────────────────────────────────────
	/** Pide una ruta y solo llama a pintar si la respuesta cambió (sin parpadeo); ignora respuestas viejas. */
	function pedir(clave, url, alCambiar) {
		var mio = ++seq[clave];
		return IDG.api(url).then(function (j) {
			if (mio !== seq[clave]) return;
			var f = JSON.stringify(j, function (k, v) { return k === 'generado' ? undefined : v; });
			if (f === firmas[clave]) return;
			firmas[clave] = f; d[clave] = j; alCambiar(j);
		}).catch(function (err) {
			if (mio !== seq[clave]) return;
			if (!d[clave]) {
				var box = { analisis: '#hi-res', eventos: '#hi-act-l', jornadas: '#hi-jornadas' }[clave];
				IDG.$(box).innerHTML = '<div class="alert warn">No se pudo cargar: ' + esc(err.message) + '</div>';
			} else IDG.toast('No se pudo actualizar el historial: ' + err.message, 'warn');
		});
	}
	function cargarAnalisis() { return pedir('analisis', AN.url('analisis', per), pintarResumen); }
	function cargarEventos() {
		return pedir('eventos', AN.url('analisis/eventos', null, 'limite=300'), function (j) {
			IDG.$('#hi-na').textContent = (j.eventos || []).length;
			pintarActividad();
			if (d.analisis) pintarResumen();
		});
	}
	function cargarJornadas() {
		return pedir('jornadas', AN.url('analisis/jornadas', null, 'limite=60'), function (j) {
			IDG.$('#hi-nj').textContent = j.total !== undefined ? j.total : (j.jornadas || []).length;
			// La jornada en curso cambia: su análisis se vuelve a pedir si está abierto.
			if (d.detalle.actual) { delete d.detalle.actual; if (ui.abierta === 'actual') { cargarDetalle('actual'); return; } }
			pintarJornadas();
		});
	}
	function cargarDetalle(clave) {
		d.detalle[clave] = null; pintarJornadas();
		return IDG.api(AN.url('analisis/jornada', null, 'clave=' + encodeURIComponent(clave))).then(function (j) {
			d.detalle[clave] = j; pintarJornadas();
		}).catch(function (err) { d.detalle[clave] = { error: 'No se pudo cargar el análisis: ' + err.message }; pintarJornadas(); });
	}
	function refrescar() { cargarAnalisis(); cargarEventos(); cargarJornadas(); }

	IDG.historial = { recomendaciones: recomendaciones, relTime: relTime, filtrarActividad: filtrarActividad, ui: ui, d: d, pintarResumen: pintarResumen, pintarJornadas: pintarJornadas, pintarActividad: pintarActividad, pintarPicking: pintarPicking };

	verTab(); pintarCategorias();
	refrescar();
	AN.vivo(refrescar);
})();
