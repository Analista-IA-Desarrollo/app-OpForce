/*
 * INDEGA nativo · Analítica (port de mod-analiticas.tsx). Cómo se comporta la operación en el tiempo:
 * KPIs con variación, tendencia con selector de métrica, horas pico, familias que más presionan,
 * tabla de familias (ordenable, con sus SKU), productos, SKUs con incidencias y eventos en vivo.
 * Datos: GET n/analisis (motor PHP sobre PostgreSQL) y n/analisis/eventos. Periodo por defecto 30d.
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, AN = IDG.an, esc = IDG.esc;
	AN.estilos();

	var METRICAS = [
		{ id: 'unidades', label: 'Unidades', unit: ' und', color: '#2a78d6' },
		{ id: 'terminados', label: 'Marbetes', unit: '', color: 'var(--accent)' },
		{ id: 'undHora', label: 'Und/hora', unit: ' und/h', color: '#1baf7a' },
		{ id: 'minProm', label: 'Min/marbete', unit: ' min', color: '#eda100' },
		{ id: 'incidencias', label: 'Incidencias', unit: '', color: '#e34948' },
	];
	var ICONO = {
		membrete_completed: { i: '✓', c: 'var(--s-done)' },
		membrete_claimed: { i: '▶', c: '#2a78d6' },
		membrete_started: { i: '▶', c: '#2a78d6' },
		membrete_product_incident: { i: '!', c: 'var(--s-inc)' },
		membrete_product_incident_resolved: { i: '✓', c: 'var(--s-inc)' },
		pallets_recogidos: { i: '⇢', c: '#eda100' },
		membrete_revisado: { i: '★', c: '#4a3aa7' },
		membrete_complementado: { i: '+', c: '#7C3AED' },
		senal_perdida: { i: '📵', c: '#DC2626' },
		sap_import: { i: '⇩', c: 'var(--accent)' },
		armador_zona_asignada: { i: '→', c: 'var(--mut)' },
	};
	var FILTROS = [['todo', 'Todo'], ['marbetes', 'Marbetes'], ['incidencias', 'Incidencias'], ['equipo', 'Equipo']];

	var st = AN.periodo('30d');
	var ui = { met: 'unidades', orden: 'presion', abierta: null, skuQ: '', filtro: 'todo' };
	var datos = null, eventos = [], firma = '', pedido = 0, animarProx = true;

	P.vista.innerHTML = '<div class="an-vista"><div class="viewhead" style="margin:0"><h1>Analítica</h1>' +
		'<span class="who">Cómo se comporta la operación en el tiempo: tendencias, horas pico, familias y productos.</span></div>' +
		'<div id="an-per"></div><div id="an-cuerpo"><div class="an-cargando">Cargando analítica…</div></div></div>';
	var cuerpo = document.getElementById('an-cuerpo');
	var sel = AN.selector(document.getElementById('an-per'), st, function () { animarProx = true; cargar(); });

	// ─── Datos ──────────────────────────────────────────────────────────────
	function cargar() {
		var n = ++pedido;
		return Promise.all([
			IDG.api(AN.url('analisis', st)),
			IDG.api(AN.url('analisis/eventos', null, 'limite=300&excluir=membrete_product_completed')).catch(function () { return { eventos: eventos }; }),
		]).then(function (r) {
			if (n !== pedido) return; // llegó una respuesta más nueva
			var d = r[0], ev = (r[1] && r[1].eventos) || [];
			var f = JSON.stringify([d.periodo && d.periodo.id, d.periodo && d.periodo.desde, d.actual, d.anterior, d.hallazgos, ev]);
			sel.etiqueta(d.periodo ? d.periodo.etiqueta : '');
			if (f === firma && !animarProx) return; // nada cambió: no se repinta
			firma = f; datos = d; eventos = ev;
			pintar();
		}).catch(function (e) {
			if (n !== pedido) return;
			if (!datos) cuerpo.innerHTML = AN.vacio(200, 'No se pudo cargar la analítica: ' + e.message);
			else console.warn('INDEGA analítica:', e.message);
		});
	}

	// ─── Pintado ────────────────────────────────────────────────────────────
	function pintar() {
		if (!datos) return;
		var foco = document.activeElement && document.activeElement.id === 'an-sku-q' ? document.activeElement.selectionStart : null;
		AN.animar(cuerpo, animarProx);
		animarProx = false;
		var a = datos.actual, k = a.kpis, D = datos.deltas || {}, metas = a.metas || {};
		var M = METRICAS.filter(function (x) { return x.id === ui.met; })[0];
		var h = '';

		// KPIs
		h += '<div class="an-kpis">' +
			AN.kpi({ label: 'Marbetes terminados', valor: k.terminados, d: D.terminados, hint: 'de ' + AN.fmtNum(k.creados) + ' recibidos' }) +
			AN.kpi({ label: 'Unidades', valor: k.unidades, d: D.unidades, hint: AN.fmtNum(k.productos) + ' productos', color: '#2a78d6' }) +
			AN.kpi({ label: 'Und/hora', valor: k.undHora, d: D.undHora, hint: AN.fmtNum(k.horasEfectivas) + ' h efectivas', color: '#1baf7a' }) +
			AN.kpi({ label: 'Espera en cola', valor: k.esperaProm, dec: 1, suf: ' min', d: D.esperaProm, hint: 'De llegar a empezarse', color: '#eda100' }) +
			AN.kpi({ label: 'Costo por unidad', valor: k.costoPorUnidad, dec: 0, pre: '$', d: D.costoPorUnidad, hint: k.costo ? 'Costo total $' + AN.fmtNum(k.costo) : 'Configura el costo por hora', color: '#4a3aa7' }) +
			'</div>';

		// Tendencia
		var segMet = '<div class="seg an-seg">' + METRICAS.map(function (x) { return '<button type="button" data-met="' + x.id + '" class="' + (ui.met === x.id ? 'on' : '') + '">' + x.label + '</button>'; }).join('') + '</div>';
		var tendencia = !k.terminados ? AN.vacio() : AN.timeChart((a.serie || []).map(function (p) {
			return {
				label: p.label, value: Number(p[ui.met]) || 0,
				extra: [p.terminados + ' marbetes', AN.fmtNum(p.unidades) + ' unidades', p.minProm ? AN.fmtNum(p.minProm) + ' min/marbete' : '', p.incidencias ? p.incidencias + ' incidencias' : ''],
			};
		}), { color: M.color, unit: M.unit, kind: ui.met === 'terminados' || ui.met === 'incidencias' ? 'bars' : 'area', meta: ui.met === 'minProm' ? metas.metaMin : ui.met === 'undHora' ? metas.metaUndHora : null });
		h += AN.card('Tendencia', tendencia, { sub: M.label + ' por ' + (a.porHora ? 'hora' : 'día') + ' · ' + (datos.periodo.etiqueta || ''), right: segMet });

		// Horas pico + presión
		var colPres = function (p) { return p >= 60 ? 'var(--s-not)' : p >= 40 ? 'var(--s-active)' : 'var(--accent)'; };
		h += '<div class="an-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(380px,100%),1fr))">' +
			AN.card('Horas pico', !k.terminados ? AN.vacio() : AN.heatmap(a.calor), { sub: 'Marbetes terminados por día de la semana y hora' }) +
			AN.card('Familias que más presionan', AN.barList((a.porFamilia || []).slice(0, 7).map(function (f) {
				return { key: f.code, label: esc(f.name), value: f.presion, sub: f.pendientes + ' pendientes · espera ' + AN.fmtMin(f.esperaProm) + ' · ' + (f.minProm === null ? '—' : AN.fmtNum(f.minProm)) + ' min/marbete', color: colPres(f.presion) };
			}), { max: 100, pick: 'familia' }), { sub: 'Cola, espera, lentitud e incidencias combinadas' }) +
			'</div>';

		// Tabla de familias
		h += AN.card('Familias', tablaFamilias(a, metas, colPres), { id: 'an-familias', sub: 'Toca una familia para ver sus productos más pedidos · toca un encabezado para ordenar' });

		// SKUs
		var skusInc = (a.skus || []).filter(function (s) { return s.incidencias > 0; }).sort(function (x, y) { return y.incidencias - x.incidencias; }).slice(0, 10);
		h += '<div class="an-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(380px,100%),1fr))">' +
			AN.card('Productos (SKU)', '<div id="an-skus">' + listaSkus(a) + '</div>', {
				sub: AN.fmtNum((a.skus || []).length) + ' SKUs armados en el período',
				right: '<input id="an-sku-q" class="an-input" style="width:150px" placeholder="Buscar SKU…" aria-label="Buscar SKU" value="' + esc(ui.skuQ) + '">',
			}) +
			AN.card('SKUs con más incidencias', AN.barList(skusInc.map(function (s) {
				return { key: s.codigo, label: skuLabel(s), value: s.incidencias, sub: Math.round((s.incidencias / Math.max(1, s.marbetes)) * 100) + '% de las veces que se pidió', color: '#e34948' };
			})), { sub: 'Dónde se pierde tiempo por faltantes o daños' }) +
			'</div>';

		// Eventos
		h += AN.card('Eventos en vivo', '<div id="an-eventos">' + feed() + '</div>', { sub: 'La bitácora de la operación, más reciente primero' });

		cuerpo.innerHTML = '<div class="an-vista" style="padding:0">' + h + '</div>';
		if (foco !== null) { var q = document.getElementById('an-sku-q'); if (q) { q.focus(); try { q.setSelectionRange(foco, foco); } catch (e) { /* noop */ } } }
	}

	function skuLabel(s) { return '<span class="mono" style="color:var(--faint)">' + esc(s.codigo) + '</span> ' + esc(s.descripcion); }

	function listaSkus(a) {
		var q = ui.skuQ.trim().toLowerCase();
		var l = (a.skus || []).filter(function (s) { return !q || String(s.codigo).toLowerCase().indexOf(q) >= 0 || String(s.descripcion || '').toLowerCase().indexOf(q) >= 0; });
		return AN.barList(l.slice(0, 10).map(function (s) {
			return { key: s.codigo, label: skuLabel(s), value: s.unidades, sub: s.marbetes + ' veces pedido' + (s.incidencias ? ' · ' + s.incidencias + ' incidencias' : '') };
		}), { unit: ' und' });
	}

	function tablaFamilias(a, metas, colPres) {
		var fams = (a.porFamilia || []).slice();
		if (!fams.length) return AN.vacio();
		var val = function (f) { var v = f[ui.orden]; return v === null || v === undefined ? -1 : Number(v); };
		fams.sort(function (x, y) { return val(y) - val(x); });
		var th = function (id, label, izq) {
			var on = id && ui.orden === id;
			return '<th' + (id ? ' data-orden="' + id + '" title="Ordenar"' : '') + ' style="padding:9px 10px;text-align:' + (izq ? 'left' : 'right') + ';font-size:10.5px;color:' + (on ? 'var(--accent)' : 'var(--faint)') + ';text-transform:uppercase;cursor:' + (id ? 'pointer' : 'default') + ';white-space:nowrap">' + label + (on ? ' ↓' : '') + '</th>';
		};
		var td = 'padding:8px 10px;border-bottom:1px solid var(--line);text-align:right';
		var filas = fams.map(function (f) {
			var open = ui.abierta === f.code;
			var lento = metas.metaMin && (f.minProm || 0) > metas.metaMin;
			var arms = (f.armadores || []).slice(0, 3).map(function (n) { return String(n).split(' ')[0]; }).join(', ') || '—';
			if ((f.armadores || []).length > 3) arms += ' +' + (f.armadores.length - 3);
			var r = '<tr data-fam="' + esc(f.code) + '" style="cursor:pointer' + (open ? ';background:color-mix(in srgb, var(--accent) 6%, transparent)' : '') + '">' +
				'<td style="' + td + ';text-align:left"><b>' + esc(f.name) + '</b> <span style="color:var(--faint);font-size:11.5px">' + esc(f.code) + ' · ' + esc(f.sector) + '</span></td>' +
				'<td style="' + td + '"><span style="display:inline-flex;align-items:center;gap:6px"><span style="width:46px;height:6px;background:var(--line);border-radius:99px;overflow:hidden"><span style="display:block;height:100%;width:' + Math.min(100, f.presion) + '%;background:' + colPres(f.presion) + '"></span></span><span class="mono">' + f.presion + '</span></span></td>' +
				'<td style="' + td + '" class="mono">' + AN.fmtNum(f.terminados) + '</td>' +
				'<td style="' + td + '" class="mono">' + AN.fmtNum(f.pendientes) + '</td>' +
				'<td style="' + td + (lento ? ';color:var(--s-not)' : '') + '" class="mono">' + AN.fmtNum(f.minProm) + '</td>' +
				'<td style="' + td + '" class="mono">' + AN.fmtNum(f.undHora) + '</td>' +
				'<td style="' + td + '" class="mono">' + AN.fmtMin(f.esperaProm) + '</td>' +
				'<td style="' + td + '" class="mono">' + AN.fmtNum(f.incidencias) + '</td>' +
				'<td style="' + td + ';text-align:left;color:var(--mut);font-size:12px">' + esc(arms) + '</td></tr>';
			if (open) {
				r += '<tr><td colspan="9" style="background:var(--panel2);padding:12px"><div style="font-size:11px;font-weight:700;color:var(--faint);text-transform:uppercase;margin-bottom:6px">Productos más armados en ' + esc(f.name) + '</div>' +
					AN.barList((f.topSkus || []).map(function (s) { return { key: s.codigo, label: skuLabel(s), value: s.unidades }; }), { unit: ' und' }) + '</td></tr>';
			}
			return r;
		}).join('');
		return '<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:13px"><thead><tr style="background:var(--panel2)">' +
			th(null, 'Familia', true) + th('presion', 'Presión') + th('terminados', 'Terminados') + th('pendientes', 'Pendientes') + th('minProm', 'Min/marbete') +
			th('undHora', 'Und/h') + th('esperaProm', 'Espera') + th('incidencias', 'Incid.') + th(null, 'Armadores', true) +
			'</tr></thead><tbody>' + filas + '</tbody></table></div>';
	}

	function feed() {
		var f = ui.filtro;
		var lista = eventos.filter(function (e) {
			var t = String(e.type || '');
			if (t === 'membrete_product_completed') return false; // demasiado ruido
			if (f === 'marbetes') return t.indexOf('membrete_') === 0 && t.indexOf('incident') < 0;
			if (f === 'incidencias') return t.indexOf('incident') >= 0;
			if (f === 'equipo') return t.indexOf('armador') >= 0 || t.indexOf('zone') >= 0 || t === 'pallets_recogidos' || t === 'membrete_revisado';
			return true;
		}).slice(0, 60);
		var seg = '<div class="seg an-seg" style="margin-bottom:10px;display:inline-flex">' + FILTROS.map(function (x) {
			return '<button type="button" data-filtro="' + x[0] + '" class="' + (f === x[0] ? 'on' : '') + '">' + x[1] + '</button>';
		}).join('') + '</div>';
		if (!lista.length) return seg + AN.vacio(90, 'Aún no hay eventos registrados');
		return seg + '<div style="display:grid;gap:6px;max-height:380px;overflow-y:auto">' + lista.map(function (e, i) {
			var ic = ICONO[e.type] || { i: '•', c: 'var(--faint)' };
			return '<div class="an-rise" style="animation-delay:' + Math.min(i, 12) * 25 + 'ms;display:flex;gap:10px;align-items:flex-start;padding:7px 8px;border-radius:10px;border:1px solid var(--line);background:var(--panel2)">' +
				'<span style="width:22px;height:22px;border-radius:50%;flex:none;display:grid;place-items:center;background:' + ic.c + ';color:#fff;font-size:11px;font-weight:800">' + ic.i + '</span>' +
				'<span style="flex:1;font-size:12.5px">' + esc(e.message) + '</span>' +
				'<span style="font-size:11px;color:var(--faint);white-space:nowrap">' + AN.fmtFechaHora(e.createdAt) + '</span></div>';
		}).join('') + '</div>';
	}

	// ─── Interacción (delegada) ─────────────────────────────────────────────
	cuerpo.addEventListener('click', function (e) {
		var t;
		if ((t = e.target.closest('[data-met]'))) { ui.met = t.getAttribute('data-met'); pintar(); return; }
		if ((t = e.target.closest('[data-orden]'))) { ui.orden = t.getAttribute('data-orden'); pintar(); return; }
		if ((t = e.target.closest('tr[data-fam]'))) { var c = t.getAttribute('data-fam'); ui.abierta = ui.abierta === c ? null : c; pintar(); return; }
		if ((t = e.target.closest('[data-an-pick="familia"]'))) {
			ui.abierta = t.getAttribute('data-key'); pintar();
			var tb = document.getElementById('an-familias'); if (tb && tb.scrollIntoView) tb.scrollIntoView({ behavior: 'smooth', block: 'start' });
			return;
		}
		if ((t = e.target.closest('[data-filtro]'))) {
			ui.filtro = t.getAttribute('data-filtro');
			var box = document.getElementById('an-eventos'); if (box) { AN.animar(cuerpo, false); box.innerHTML = feed(); }
		}
	});
	cuerpo.addEventListener('input', function (e) {
		if (e.target.id !== 'an-sku-q') return;
		ui.skuQ = e.target.value;
		var box = document.getElementById('an-skus'); if (box && datos) { AN.animar(cuerpo, false); box.innerHTML = listaSkus(datos.actual); }
	});

	cargar();
	AN.vivo(cargar);
})();
