/**
 * TABLERO EJECUTIVO DE TESORERÍA
 * ─────────────────────────────────────────────────────────────────────────
 * Port de Charts.html (Apps Script): las mismas 9 pestañas, gráficas, tablas, textos, colores de
 * semáforo y reglas de recomendaciones. Los datos llegan ya calculados del servidor
 * (Services\Tablero = Dataservice.gs) en window.FIN_TABLERO; los ajustes (proyectos, cliente de
 * detalle, unidad, margen meta, umbrales, colores) en window.FIN_AJUSTES.
 *
 * Cambios frente al original:
 *  - textos que estaban fijos («enero–junio 2026», «mayo», «Riopaila y Mendiola») se arman con los datos;
 *  - clases con prefijo ft- (no chocan con Bootstrap) y colores de EcoGestion (modo oscuro);
 *  - comparación opcional con la carga anterior (D.comparacion);
 *  - exportar a PDF: se dibujan las gráficas en claro, se toman como imagen y se envían al servidor.
 *  Cada panel corre en try/catch: si uno falla, los demás se siguen viendo (igual que el original).
 * ─────────────────────────────────────────────────────────────────────────
 */
(function () {
	'use strict';

	var D = window.FIN_TABLERO;
	var AJ = window.FIN_AJUSTES || {};
	var raiz = document.getElementById('ftRoot');
	if (!D || !raiz || (D.meta && D.meta.error)) return;

	var UMBRALES = AJ.umbrales || { margenNegativo: 0, margenBajo: 0.05, margenBueno: 0.30, concentracionAlerta: 0.50, concentracionCritica: 0.65, gastosOpAlto: 0.08 };
	var SEMAFORO = typeof AJ.margenSemaforo === 'number' ? AJ.margenSemaforo : 0.12;
	var META = typeof AJ.margenMeta === 'number' ? AJ.margenMeta : 0.10;
	var COL = AJ.colores || {};
	var PROY = AJ.proyectos || ['SIAMO', 'GESTION HUMANA'];
	var PROY_LAB = AJ.proyectosEtiquetas || {};
	var CLI_CORTO = AJ.clienteDetalleCorto || 'CELSIA';
	var UNI_LAB = AJ.unidadEtiqueta || 'Servicios Agrícolas';
	var ANIO = (D.meta && D.meta.anio) || new Date().getFullYear();
	var modoImpresion = false;
	var charts = {};

	var TABS = [['resumen', 'Resumen ejecutivo'], ['mensual', 'Ingresos por mes'], ['cliente', 'Por cliente'],
		['contrato', 'Por contrato'], ['proyecto', 'Por proyecto'], ['agricolas', UNI_LAB],
		['margenes', 'Márgenes'], ['proyeccion', 'Proyección ' + ANIO], ['reco', 'Recomendaciones']];

	function gid(id) { return document.getElementById(id); }
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function css(v, def) { var x = getComputedStyle(document.documentElement).getPropertyValue(v); return (x && x.trim()) || def; }
	function oscuro() { return !modoImpresion && document.documentElement.classList.contains('sui-dark'); }

	// === SIEMPRE EN MILLONES (igual que el original) ===
	var fM = function (n) { if (n === null || n === undefined || isNaN(n)) return '—'; var m = n / 1e6; var a = Math.abs(m); var dec = a >= 100 ? 0 : 1; return '$' + m.toLocaleString('es-CO', { minimumFractionDigits: dec, maximumFractionDigits: dec }) + ' M'; };
	var fF = function (n) { return (n < 0 ? '-' : '') + '$' + Math.abs(Math.round(n)).toLocaleString('es-CO'); };
	var fP = function (n) { return n === null || n === undefined || isNaN(n) ? '—' : (n * 100).toLocaleString('es-CO', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + '%'; };
	var pillC = function (p) { return p === null || p === undefined ? 'warn' : p < 0 ? 'bad' : p < SEMAFORO ? 'warn' : 'ok'; };
	var trunc = function (s, n) { s = String(s); return s.length > n ? s.slice(0, n) + '…' : s; };
	var td = function (v) { return '<td' + (v < 0 ? ' class="neg"' : '') + '>' + fF(v) + '</td>'; };
	var pill = function (p) { return '<span class="ft-pill ' + pillC(p) + '">' + fP(p) + '</span>'; };
	var periodo = function () { var m = D.meses; return m.length ? (m[0].toLowerCase() + (m.length > 1 ? '–' + m[m.length - 1].toLowerCase() : '')) + ' ' + ANIO : String(ANIO); };

	/* Pestañas: se crean una sola vez. */
	var tabsEl = gid('ftTabs');
	var activa = (location.hash || '').replace('#', '') || 'resumen';
	if (!TABS.some(function (t) { return t[0] === activa; })) activa = 'resumen';
	TABS.forEach(function (t) {
		var b = document.createElement('button');
		b.type = 'button'; b.className = 'ft-tab' + (t[0] === activa ? ' active' : ''); b.textContent = t[1]; b.dataset.t = t[0];
		b.setAttribute('role', 'tab');
		b.onclick = function () { mostrar(t[0], true); };
		tabsEl.appendChild(b);
	});
	function mostrar(id, scroll) {
		activa = id;
		document.querySelectorAll('.ft-tab').forEach(function (x) { x.classList.toggle('active', x.dataset.t === id); });
		document.querySelectorAll('.ft-panel').forEach(function (x) { x.classList.toggle('active', x.id === 'p-' + id); });
		if (history.replaceState) history.replaceState(null, '', '#' + id);
		if (scroll) { var y = raiz.getBoundingClientRect().top + window.scrollY - 70; if (window.scrollY > y) window.scrollTo({ top: y, behavior: 'smooth' }); }
	}
	mostrar(activa, false);

	function renderAll() {
		var C = {
			navy: COL.navy || '#14143C', blue: COL.blue || '#1C5BA8', blue2: COL.blue2 || '#2E7DD1', blueL: COL.blueL || '#9BC2EC',
			gray: COL.gray || '#6B7280', ok: COL.ok || '#168F5E', warn: COL.warn || '#C7891B', bad: COL.bad || '#C8453F',
		};
		var dark = oscuro();
		var gridC = dark ? 'rgba(255,255,255,.08)' : '#F0F2F7';
		var navyTxt = dark ? '#dfe6ff' : C.navy; // series «navy» legibles en oscuro
		var navyS = dark ? '#7f8fd6' : C.navy;
		var bordeDona = dark ? css('--surface', '#141820') : '#fff';
		if (typeof Chart !== 'undefined') {
			Chart.defaults.font.family = "'Inter',sans-serif"; Chart.defaults.font.size = 11.5;
			Chart.defaults.color = dark ? '#8f97a3' : '#6B7280';
			Chart.defaults.animation = modoImpresion ? false : Chart.defaults.animation;
		}
		function mk(id, cfg) {
			try {
				if (charts[id]) charts[id].destroy();
				var cv = gid(id); if (!cv || typeof Chart === 'undefined') return null;
				if (modoImpresion) { cfg.options = cfg.options || {}; cfg.options.animation = false; cfg.options.responsive = true; }
				charts[id] = new Chart(cv, cfg); return charts[id];
			} catch (e) { console.warn('Chart ' + id + ':', e); return null; }
		}
		var t = D.total;
		var P = D.comparacion ? D.comparacion.total : null;
		var vs = function (k, pct) {
			if (!P || P[k] === null || P[k] === undefined || t[k] === null) return '';
			var d = t[k] - P[k];
			if (pct) return '<div class="vs ' + (Math.abs(d) < 0.0005 ? 'flat' : d > 0 ? 'up' : 'down') + '">' + (d >= 0 ? '▲ ' : '▼ ') + (Math.abs(d) * 100).toLocaleString('es-CO', { maximumFractionDigits: 1 }) + ' pts vs anterior</div>';
			var r = P[k] ? d / Math.abs(P[k]) : null;
			return '<div class="vs ' + (Math.abs(d) < 1 ? 'flat' : d > 0 ? 'up' : 'down') + '">' + (d >= 0 ? '▲ ' : '▼ ') + fM(Math.abs(d)) + (r !== null ? ' (' + fP(Math.abs(r)) + ')' : '') + ' vs anterior</div>';
		};
		gid('ftKpis').innerHTML =
			'<div class="ft-kpi"><div class="lab">Ingresos operac.</div><div class="val">' + fM(t.ingresos) + '</div><div class="sub">' + D.meses.length + ' meses · ' + t.nClientes + ' clientes</div>' + vs('ingresos') + '</div>' +
			'<div class="ft-kpi"><div class="lab">Costo de ventas</div><div class="val">' + fM(t.costo) + '</div><div class="sub">' + fP(t.costo / t.ingresos) + ' de ingresos</div>' + vs('costo') + '</div>' +
			'<div class="ft-kpi"><div class="lab">Margen bruto</div><div class="val">' + fM(t.margenBruto) + '</div><div class="sub">' + fP(t.mbPct) + ' margen</div>' + vs('margenBruto') + '</div>' +
			'<div class="ft-kpi"><div class="lab">Gastos operac.</div><div class="val">' + fM(t.gastosOp) + '</div><div class="sub">' + fP(t.gastosOp / t.ingresos) + ' de ingresos</div>' + vs('gastosOp') + '</div>' +
			'<div class="ft-kpi accent"><div class="lab">Utilidad neta</div><div class="val">' + fM(t.utilidadNeta) + '</div><div class="sub">después de no operac.</div>' + vs('utilidadNeta') + '</div>' +
			'<div class="ft-kpi accent"><div class="lab">Margen neto</div><div class="val">' + fP(t.mnPct) + '</div><div class="sub">Util. operac. ' + fP(t.moPct) + '</div>' + vs('mnPct', true) + '</div>';

		var axM = { ticks: { callback: function (v) { return fM(v); } }, grid: { color: gridC } };
		var axP = { ticks: { callback: function (v) { return v + '%'; } }, grid: { color: gridC } };
		var leyenda = function (pad, size) { var l = { position: 'bottom', labels: { boxWidth: 12, padding: pad || 12 } }; if (size) l.labels.font = { size: size }; return l; };
		var ttDual = function (lab) { return { callbacks: { label: function (c) { return c.dataset.yAxisID === 'y1' ? (lab ? lab(c) : c.dataset.label + ': ' + c.parsed.y.toFixed(1) + '%') : c.dataset.label + ': ' + fF(c.parsed.y); } } }; };
		var mm = D.mensual;
		var minMes = mm.reduce(function (a, m) { return !a || m.utilidadNeta < a.utilidadNeta ? m : a; }, null);
		var ultMes = mm[mm.length - 1];

		/* ===== RESUMEN ===== */
		(function () { try {
			var el = gid('p-resumen');
			var comp = '';
			if (D.comparacion) {
				var A = D.comparacion;
				var prevPor = {}; A.mensual.forEach(function (m) { prevPor[m.mes] = m; });
				comp = '<div class="ft-card ft-mb"><h3><span class="dot"></span>Comparación con la carga anterior</h3><div class="hint ft-hint">' + esc(A.etiqueta) + ' · ' + esc(A.archivo) + ' · lo que cambió mes a mes</div><div class="ft-scroll"><table><thead><tr><th class="l">Mes</th><th>Ingresos ahora</th><th>Ingresos antes</th><th>Diferencia</th><th>Utilidad neta ahora</th><th>Utilidad neta antes</th><th>Diferencia</th></tr></thead><tbody>' +
					mm.map(function (m) { var p = prevPor[m.mes] || { ingresos: 0, utilidadNeta: 0 }; return '<tr><td class="l name">' + esc(m.mes) + '</td>' + td(m.ingresos) + td(p.ingresos) + '<td class="ft-delta ' + (m.ingresos - p.ingresos >= 0 ? 'up' : 'down') + '">' + fF(m.ingresos - p.ingresos) + '</td>' + td(m.utilidadNeta) + td(p.utilidadNeta) + '<td class="ft-delta ' + (m.utilidadNeta - p.utilidadNeta >= 0 ? 'up' : 'down') + '">' + fF(m.utilidadNeta - p.utilidadNeta) + '</td></tr>'; }).join('') +
					'<tr class="totalRow"><td class="l">TOTAL</td>' + td(t.ingresos) + td(A.total.ingresos) + td(t.ingresos - A.total.ingresos) + td(t.utilidadNeta) + td(A.total.utilidadNeta) + td(t.utilidadNeta - A.total.utilidadNeta) + '</tr></tbody></table></div></div>';
			}
			var tendencia = '';
			if (mm.length > 1 && minMes && minMes !== ultMes) tendencia = ' El mínimo de utilidad neta fue en ' + minMes.mes.toLowerCase() + ' (' + fM(minMes.utilidadNeta) + ') y el último mes, ' + ultMes.mes.toLowerCase() + ', cerró con ' + fM(ultMes.utilidadNeta) + '.';
			el.innerHTML = '<div class="ft-head"><h2>Resumen ejecutivo</h2>' +
				'<p>Comportamiento consolidado ' + periodo() + '. La operación factura ' + fM(t.ingresos) + ' con utilidad neta ' + fM(t.utilidadNeta) + ' (' + fP(t.mnPct) + ').' + tendencia + ' Cifras en millones de pesos (COP).</p></div>' + comp +
				'<div class="ft-grid ft-g23 ft-mb">' +
				'<div class="ft-card"><h3><span class="dot"></span>Evolución mensual: ingresos, costo y margen neto</h3><div class="ft-hint">Barras = ingresos y costo · Línea = margen neto %</div><div class="ft-chart tall"><canvas id="cTrend"></canvas></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Cascada de resultados</h3><div class="ft-hint">Del ingreso operacional a la utilidad neta del periodo</div><div class="ft-chart tall"><canvas id="cWf"></canvas></div></div></div>' +
				'<div class="ft-grid ft-g2">' +
				'<div class="ft-card"><h3><span class="dot"></span>Estado de resultados consolidado</h3><div class="ft-hint">Periodo ' + periodo() + ' · millones COP</div><div class="ft-scroll"><table id="tPL"></table></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Composición de ingresos por cliente</h3><div class="ft-hint">Participación sobre total facturado</div><div class="ft-chart" style="height:340px"><canvas id="cMix"></canvas></div></div></div>';
			mk('cTrend', { type: 'bar', data: { labels: D.meses, datasets: [
				{ type: 'bar', label: 'Ingresos', data: mm.map(function (m) { return m.ingresos; }), backgroundColor: C.blue, borderRadius: 5, yAxisID: 'y' },
				{ type: 'bar', label: 'Costo de ventas', data: mm.map(function (m) { return m.costo; }), backgroundColor: C.blueL, borderRadius: 5, yAxisID: 'y' },
				{ type: 'line', label: 'Margen neto %', data: mm.map(function (m) { return m.mnPct * 100; }), borderColor: C.bad, backgroundColor: C.bad, borderWidth: 3, tension: .35, pointRadius: 4, pointBackgroundColor: '#fff', pointBorderWidth: 2, yAxisID: 'y1' }] },
				options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 14 } }, tooltip: ttDual() },
					scales: { y: Object.assign({ position: 'left' }, axM), y1: { position: 'right', grid: { display: false }, ticks: { callback: function (v) { return v + '%'; } }, suggestedMin: 0, suggestedMax: 25 } } } });
			var wf = [['Ingresos', t.ingresos, C.blue], ['(-) Costo ventas', -t.costo, C.blueL], ['Margen bruto', null, navyS], ['(-) Gastos op.', -t.gastosOp, C.gray], ['Utilidad op.', null, navyS], ['(+/-) No op.', t.resNoOp, t.resNoOp < 0 ? C.bad : C.ok], ['Utilidad neta', null, dark ? '#5c7fd0' : '#243a6e']];
			var run = 0, base = [], val = [], col = [];
			wf.forEach(function (x) { var v = x[1]; if (v === null) { base.push(0); val.push(run); col.push(x[2]); } else if (v >= 0) { base.push(run); val.push(v); col.push(x[2]); run += v; } else { run += v; base.push(run); val.push(-v); col.push(x[2]); } });
			mk('cWf', { type: 'bar', data: { labels: wf.map(function (x) { return x[0]; }), datasets: [{ data: base, backgroundColor: 'transparent', stack: 's' }, { data: val, backgroundColor: col, borderRadius: 4, stack: 's' }] },
				options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return c.datasetIndex === 1 ? fF(c.parsed.y) : ''; } } } }, scales: { x: { ticks: { maxRotation: 40, minRotation: 30, font: { size: 9.5 } }, grid: { display: false } }, y: axM } } });
			var rows = [['Ingresos operacionales', t.ingresos, '100%', 'name'], ['Costo de ventas y prestación de servicios', -t.costo, fP(t.costo / t.ingresos), ''], ['= Margen bruto', t.margenBruto, fP(t.mbPct), 'sub'], ['Gastos operac. de administración y ventas', -t.gastosOp, fP(t.gastosOp / t.ingresos), ''], ['= Utilidad operacional', t.utilidadOp, fP(t.moPct), 'sub'], ['Resultado no operacional (neto)', t.resNoOp, fP(t.resNoOp / t.ingresos), ''], ['= Utilidad neta del periodo', t.utilidadNeta, fP(t.mnPct), 'tot']];
			gid('tPL').innerHTML = '<thead><tr><th class="l">Concepto</th><th>Valor (COP)</th><th>% Ing.</th></tr></thead><tbody>' + rows.map(function (r) { return '<tr class="' + (r[3] === 'tot' ? 'totalRow' : '') + '"><td class="l ' + (r[3] === 'sub' || r[3] === 'name' ? 'name' : '') + '">' + r[0] + '</td>' + td(r[1]) + '<td>' + r[2] + '</td></tr>'; }).join('') + '</tbody>';
			var cl = D.clientes.filter(function (c) { return !c.esOverhead; });
			var top = cl.slice(0, 6); var otros = cl.slice(6).reduce(function (s, c) { return s + c.ingresos; }, 0);
			mk('cMix', { type: 'doughnut', data: { labels: top.map(function (c) { return trunc(c.cliente, 22); }).concat(['Otros']), datasets: [{ data: top.map(function (c) { return c.ingresos; }).concat([otros]), backgroundColor: [navyS, C.blue, C.blue2, '#5B91D4', '#8FB6E4', C.blueL, '#D5DEEA'], borderWidth: 2, borderColor: bordeDona }] },
				options: { maintainAspectRatio: false, cutout: '58%', plugins: { legend: { position: window.innerWidth < 680 ? 'bottom' : 'right', labels: { boxWidth: 11, padding: 9, font: { size: 11 } } }, tooltip: { callbacks: { label: function (c) { return c.label + ': ' + fM(c.parsed) + ' (' + (c.parsed / t.ingresos * 100).toFixed(1) + '%)'; } } } } } });
		} catch (e) { console.warn('Panel resumen:', e); } })();

		/* ===== INGRESOS POR MES ===== */
		(function () { try {
			var el = gid('p-mensual');
			var prom = mm.length ? t.ingresos / mm.length : 0;
			var texto = 'Estado de resultados mensual. Ingresos promedio ' + fM(prom) + '/mes';
			if (mm.length > 1) texto += '; la utilidad neta pasó de ' + fM(mm[0].utilidadNeta) + ' en ' + mm[0].mes.toLowerCase() + (minMes && minMes !== mm[0] && minMes !== ultMes ? ' a un mínimo de ' + fM(minMes.utilidadNeta) + ' en ' + minMes.mes.toLowerCase() + ',' : '') + ' a ' + fM(ultMes.utilidadNeta) + ' en ' + ultMes.mes.toLowerCase();
			el.innerHTML = '<div class="ft-head"><h2>Ingresos y resultados por mes</h2><p>' + texto + '.</p></div>' +
				'<div class="ft-grid ft-g2 ft-mb">' +
				'<div class="ft-card"><h3><span class="dot"></span>Ingresos, costo y margen bruto</h3><div class="ft-hint">Comparativo mensual</div><div class="ft-chart"><canvas id="mIC"></canvas></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Márgenes mensuales (%)</h3><div class="ft-hint">Bruto, operacional y neto sobre ingresos</div><div class="ft-chart"><canvas id="mMg"></canvas></div></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Estado de resultados mensual detallado</h3><div class="ft-hint">Cifras en COP · % sobre ingresos del mes</div><div class="ft-scroll"><table id="mTab"></table></div></div>';
			mk('mIC', { type: 'bar', data: { labels: D.meses, datasets: [{ label: 'Ingresos', data: mm.map(function (m) { return m.ingresos; }), backgroundColor: C.blue, borderRadius: 5 }, { label: 'Costo de ventas', data: mm.map(function (m) { return m.costo; }), backgroundColor: C.blueL, borderRadius: 5 }, { label: 'Margen bruto', data: mm.map(function (m) { return m.margenBruto; }), backgroundColor: navyS, borderRadius: 5 }] },
				options: { maintainAspectRatio: false, plugins: { legend: leyenda(), tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + fF(c.parsed.y); } } } }, scales: { y: axM, x: { grid: { display: false } } } } });
			mk('mMg', { type: 'line', data: { labels: D.meses, datasets: [{ label: 'Margen bruto', data: mm.map(function (m) { return m.mbPct * 100; }), borderColor: C.blue, backgroundColor: C.blue, tension: .35, borderWidth: 2.5, pointRadius: 3 }, { label: 'Margen operacional', data: mm.map(function (m) { return m.moPct * 100; }), borderColor: C.blue2, backgroundColor: C.blue2, tension: .35, borderWidth: 2.5, pointRadius: 3 }, { label: 'Margen neto', data: mm.map(function (m) { return m.mnPct * 100; }), borderColor: C.bad, backgroundColor: C.bad, tension: .35, borderWidth: 3, pointRadius: 4, pointBackgroundColor: '#fff', pointBorderWidth: 2 }] },
				options: { maintainAspectRatio: false, plugins: { legend: leyenda(), tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + c.parsed.y.toFixed(1) + '%'; } } } }, scales: { y: Object.assign({ suggestedMin: 0 }, axP), x: { grid: { display: false } } } } });
			var head = ['Concepto'].concat(D.meses).concat(['Total']);
			var lines = [['Ingresos operacionales', 'ingresos', 'name'], ['Costo de ventas', 'costo', ''], ['Margen bruto', 'margenBruto', 'sub'], ['Gastos operacionales', 'gastosOp', ''], ['Utilidad operacional', 'utilidadOp', 'sub'], ['Resultado no operacional', 'resNoOp', ''], ['Utilidad neta', 'utilidadNeta', 'tot'], ['Margen neto %', 'mnPct', 'pct']];
			var body = '';
			lines.forEach(function (l) {
				var k = l[1];
				var cells = D.meses.map(function (_, i) { return k === 'mnPct' ? '<td>' + pill(mm[i].mnPct) + '</td>' : td(mm[i][k]); });
				var tt = k === 'mnPct' ? pill(t.mnPct) : fF(mm.reduce(function (s, m) { return s + m[k]; }, 0));
				body += '<tr class="' + (l[2] === 'tot' ? 'totalRow' : '') + '"><td class="l ' + (l[2] === 'sub' || l[2] === 'name' ? 'name' : '') + '">' + l[0] + '</td>' + cells.join('') + '<td><b>' + tt + '</b></td></tr>';
			});
			gid('mTab').innerHTML = '<thead><tr>' + head.map(function (h, i) { return '<th class="' + (i === 0 ? 'l' : '') + '">' + esc(h) + '</th>'; }).join('') + '</tr></thead><tbody>' + body + '</tbody>';
		} catch (e) { console.warn('Panel mensual:', e); } })();

		/* ===== POR CLIENTE ===== */
		(function () { try {
			var el = gid('p-cliente'); var cli = D.clientes.filter(function (c) { return !c.esOverhead; }); var maxI = Math.max.apply(null, cli.map(function (c) { return c.ingresos; }).concat([1]));
			el.innerHTML = '<div class="ft-head"><h2>Análisis por cliente</h2>' +
				'<p>Ranking de ' + cli.length + ' clientes por ingreso y margen bruto. <b>Todos los márgenes se muestran, incluso negativos.</b> ' + esc(CLI_CORTO) + ' se analiza en detalle por contrato en la pestaña «Por contrato».</p></div>' +
				'<div class="ft-grid ft-g32 ft-mb">' +
				'<div class="ft-card"><h3><span class="dot"></span>Margen bruto vs. ingreso</h3><div class="ft-hint">Burbuja = ingreso · eje Y = margen bruto % (incluye negativos)</div><div class="ft-chart tall"><canvas id="cScatter"></canvas></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Top clientes por ingreso</h3><div class="ft-hint">Color: azul ≥' + Math.round(SEMAFORO * 100) + '% · ámbar 0–' + Math.round(SEMAFORO * 100) + '% · rojo pérdida</div><div class="ft-chart tall"><canvas id="cBar"></canvas></div></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Detalle por cliente</h3><div class="ft-hint">Ordenado por ingreso · margen bruto = ingreso − costo directo</div><div class="ft-scroll"><table id="cTab"></table></div></div>';
			mk('cScatter', { type: 'bubble', data: { datasets: [{ label: 'Clientes', data: cli.map(function (c) { return { x: c.ingresos / 1e6, y: (c.mbPct || 0) * 100, r: Math.max(6, Math.sqrt(c.ingresos / 1e6) * 1.6), cli: c.cliente }; }), backgroundColor: cli.map(function (c) { return c.mbPct < 0 ? 'rgba(200,69,63,.7)' : c.mbPct < SEMAFORO ? 'rgba(199,137,27,.7)' : 'rgba(28,91,168,.7)'; }), borderColor: bordeDona, borderWidth: 1 }] },
				options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return c.raw.cli + ': ' + fM(c.raw.x * 1e6) + ' · MB ' + c.raw.y.toFixed(1) + '%'; } } } }, scales: { x: { type: 'logarithmic', title: { display: true, text: 'Ingreso (millones COP, log)' }, ticks: { callback: function (v) { return v >= 1000 ? (v / 1000) + 'B' : v + 'M'; } }, grid: { color: gridC } }, y: { title: { display: true, text: 'Margen bruto %' }, ticks: { callback: function (v) { return v + '%'; } }, grid: { color: gridC } } } } });
			mk('cBar', { type: 'bar', data: { labels: cli.map(function (c) { return trunc(c.cliente, 20); }), datasets: [{ data: cli.map(function (c) { return c.ingresos; }), backgroundColor: cli.map(function (c) { return c.mbPct < 0 ? C.bad : c.mbPct < SEMAFORO ? C.warn : C.blue; }), borderRadius: 4 }] },
				options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return fF(c.parsed.x) + ' (' + (c.parsed.x / t.ingresos * 100).toFixed(1) + '%)'; } } } }, scales: { x: axM, y: { grid: { display: false }, ticks: { font: { size: 10 } } } } } });
			gid('cTab').innerHTML = '<thead><tr><th class="l">#</th><th class="l">Cliente</th><th>Ingreso</th><th>% Total</th><th class="l">Participación</th><th>Costo directo</th><th>Margen bruto</th><th>MB %</th></tr></thead><tbody>' +
				cli.map(function (c, i) { return '<tr><td class="l">' + (i + 1) + '</td><td class="l name">' + esc(c.cliente) + '</td>' + td(c.ingresos) + '<td>' + fP(c.ingresos / t.ingresos) + '</td><td class="l"><span class="ft-barra" style="width:' + Math.max(3, c.ingresos / maxI * 120) + 'px"></span></td>' + td(c.costo) + td(c.margenBruto) + '<td>' + pill(c.mbPct) + '</td></tr>'; }).join('') +
				'<tr class="totalRow"><td class="l"></td><td class="l">TOTAL ' + cli.length + ' CLIENTES</td>' + td(cli.reduce(function (s, c) { return s + c.ingresos; }, 0)) + '<td>100%</td><td></td>' + td(cli.reduce(function (s, c) { return s + c.costo; }, 0)) + td(cli.reduce(function (s, c) { return s + c.margenBruto; }, 0)) + '<td>' + fP(t.mbPct) + '</td></tr></tbody>';
		} catch (e) { console.warn('Panel cliente:', e); } })();

		/* ===== POR CONTRATO (+ cliente de detalle) ===== */
		(function () { try {
			var el = gid('p-contrato'); var ct = D.contratos; var cel = D.celsia;
			el.innerHTML = '<div class="ft-head"><h2>Análisis por contrato</h2>' +
				'<p>Rentabilidad por contrato/centro operativo. Usa el filtro para enfocar un contrato. Abajo, el desglose dedicado del cliente <b>' + esc(CLI_CORTO) + ' por contrato</b>.</p></div>' +
				'<div class="ft-filter"><label for="selC">Filtrar contrato</label>' +
				'<select id="selC"><option value="__ALL__">Todos los contratos (consolidado)</option>' + ct.map(function (c) { return '<option value="' + esc(c.contrato) + '">' + esc(c.contrato) + '</option>'; }).join('') + '</select>' +
				'<div class="ft-fstat"><div class="x"><div class="l">Ingreso</div><div class="v" id="fI">—</div></div><div class="x"><div class="l">Costo</div><div class="v" id="fC">—</div></div><div class="x"><div class="l">Margen bruto</div><div class="v" id="fMB">—</div></div><div class="x"><div class="l">MB %</div><div class="v" id="fMP">—</div></div></div></div>' +
				'<div class="ft-grid ft-g2 ft-mb">' +
				'<div class="ft-card"><h3><span class="dot"></span><span id="tt1">Ingresos por contrato</span></h3><div class="ft-hint">Ingreso vs. costo</div><div class="ft-chart tall"><canvas id="kBar"></canvas></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Evolución mensual</h3><div class="ft-hint">Ingreso, costo y margen bruto % del contrato</div><div class="ft-chart tall"><canvas id="kMonth"></canvas></div></div></div>' +
				'<div class="ft-card ft-mb"><h3><span class="dot"></span>Detalle por contrato</h3><div class="ft-hint">Margen bruto = ingreso − costo imputado al contrato</div><div class="ft-scroll"><table id="kTab"></table></div></div>' +
				'<div class="ft-head" style="margin-top:8px"><span class="ft-tagline">CLIENTE ' + esc(CLI_CORTO.toUpperCase()) + ' · ANÁLISIS POR CONTRATO</span>' +
				'<h2 style="font-size:17px">' + esc(CLI_CORTO) + ' — desglose por contrato</h2><p>' + esc(CLI_CORTO) + ' factura ' + fM(cel.total.ingresos) + ' (MB ' + fP(cel.total.mbPct) + ') repartido en ' + cel.contratos.length + ' contratos' + (cel.contratos.length > 1 ? ' con rentabilidades muy distintas' : '') + '.</p></div>' +
				'<div class="ft-grid ft-g2"><div class="ft-card"><h3><span class="dot"></span>Ingreso y margen por contrato ' + esc(CLI_CORTO) + '</h3><div class="ft-hint">Barras = ingreso/costo · línea = MB %</div><div class="ft-chart"><canvas id="celBar"></canvas></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Detalle contratos ' + esc(CLI_CORTO) + '</h3><div class="ft-hint">Periodo ' + periodo() + '</div><div class="ft-scroll"><table id="celTab"></table></div></div></div>';
			function render(sel) {
				var all = sel === '__ALL__'; var sub = all ? ct : ct.filter(function (c) { return c.contrato === sel; });
				var I = sub.reduce(function (s, c) { return s + c.ingresos; }, 0), Co = sub.reduce(function (s, c) { return s + c.costo; }, 0), MB = I - Co;
				gid('fI').textContent = fM(I); gid('fC').textContent = fM(Co); gid('fMB').textContent = fM(MB); gid('fMP').textContent = I ? fP(MB / I) : '—';
				gid('fMP').style.color = I ? (MB / I < 0 ? C.bad : MB / I < SEMAFORO ? C.warn : C.ok) : navyTxt;
				var top = all ? ct.slice(0, 12) : sub; gid('tt1').textContent = all ? 'Ingresos por contrato (top 12)' : 'Contrato seleccionado';
				mk('kBar', { type: 'bar', data: { labels: top.map(function (c) { return trunc(c.contrato, 22); }), datasets: [{ label: 'Ingreso', data: top.map(function (c) { return c.ingresos; }), backgroundColor: C.blue, borderRadius: 4 }, { label: 'Costo', data: top.map(function (c) { return c.costo; }), backgroundColor: C.blueL, borderRadius: 4 }] },
					options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: leyenda(10), tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + fF(c.parsed.x); } } } }, scales: { x: axM, y: { grid: { display: false }, ticks: { font: { size: 10 } } } } } });
				var mi, mc;
				if (all) { mi = D.meses.map(function (_, i) { return ct.reduce(function (s, c) { return s + (D.contratoMes[c.contrato] ? D.contratoMes[c.contrato].ingresos[i] : 0); }, 0); }); mc = D.meses.map(function (_, i) { return ct.reduce(function (s, c) { return s + (D.contratoMes[c.contrato] ? D.contratoMes[c.contrato].costo[i] : 0); }, 0); }); }
				else { var cm = D.contratoMes[sel] || { ingresos: D.meses.map(function () { return 0; }), costo: D.meses.map(function () { return 0; }) }; mi = cm.ingresos; mc = cm.costo; }
				mk('kMonth', { type: 'bar', data: { labels: D.meses, datasets: [{ type: 'bar', label: 'Ingreso', data: mi, backgroundColor: C.blue, borderRadius: 5 }, { type: 'bar', label: 'Costo', data: mc, backgroundColor: C.blueL, borderRadius: 5 }, { type: 'line', label: 'Margen bruto %', data: mi.map(function (v, i) { return v ? ((v - mc[i]) / v * 100) : 0; }), borderColor: C.bad, backgroundColor: C.bad, borderWidth: 2.5, tension: .3, pointRadius: 3, yAxisID: 'y1' }] },
					options: { maintainAspectRatio: false, plugins: { legend: leyenda(10), tooltip: ttDual() }, scales: { y: axM, y1: { position: 'right', grid: { display: false }, ticks: { callback: function (v) { return v.toFixed(0) + '%'; } } }, x: { grid: { display: false } } } } });
				gid('kTab').innerHTML = '<thead><tr><th class="l">#</th><th class="l">Contrato</th><th>Ingreso</th><th>Costo</th><th>Gastos op.</th><th>Margen bruto</th><th>MB %</th></tr></thead><tbody>' +
					sub.map(function (c, i) { return '<tr><td class="l">' + (i + 1) + '</td><td class="l name">' + esc(c.contrato) + '</td>' + td(c.ingresos) + td(c.costo) + td(c.gastosOp) + td(c.margenBruto) + '<td>' + pill(c.mbPct) + '</td></tr>'; }).join('') +
					'<tr class="totalRow"><td></td><td class="l">' + (all ? 'TOTAL ' + ct.length + ' CONTRATOS' : 'TOTAL') + '</td>' + td(I) + td(Co) + td(sub.reduce(function (s, c) { return s + c.gastosOp; }, 0)) + td(MB) + '<td>' + (I ? fP(MB / I) : '—') + '</td></tr></tbody>';
			}
			gid('selC').addEventListener('change', function (e) { render(e.target.value); }); render('__ALL__');
			var cc = cel.contratos;
			mk('celBar', { type: 'bar', data: { labels: cc.map(function (c) { return trunc(c.contrato, 20); }), datasets: [{ type: 'bar', label: 'Ingreso', data: cc.map(function (c) { return c.ingresos; }), backgroundColor: C.blue, borderRadius: 5, yAxisID: 'y' }, { type: 'bar', label: 'Costo', data: cc.map(function (c) { return c.costo; }), backgroundColor: C.blueL, borderRadius: 5, yAxisID: 'y' }, { type: 'line', label: 'MB %', data: cc.map(function (c) { return (c.mbPct || 0) * 100; }), borderColor: C.bad, backgroundColor: C.bad, borderWidth: 2.5, tension: .3, pointRadius: 4, yAxisID: 'y1' }] },
				options: { maintainAspectRatio: false, plugins: { legend: leyenda(10), tooltip: ttDual(function (c) { return 'MB: ' + c.parsed.y.toFixed(1) + '%'; }) }, scales: { y: axM, y1: { position: 'right', grid: { display: false }, ticks: { callback: function (v) { return v + '%'; } }, suggestedMin: 0, suggestedMax: 50 }, x: { grid: { display: false }, ticks: { font: { size: 9.5 } } } } } });
			gid('celTab').innerHTML = '<thead><tr><th class="l">Contrato</th><th>Ingreso</th><th>Costo</th><th>Margen bruto</th><th>MB %</th></tr></thead><tbody>' +
				cc.map(function (c) { return '<tr><td class="l name">' + esc(c.contrato) + '</td>' + td(c.ingresos) + td(c.costo) + td(c.margenBruto) + '<td>' + pill(c.mbPct) + '</td></tr>'; }).join('') +
				'<tr class="totalRow"><td class="l">TOTAL ' + esc(CLI_CORTO.toUpperCase()) + '</td>' + td(cel.total.ingresos) + td(cel.total.costo) + td(cel.total.margenBruto) + '<td>' + fP(cel.total.mbPct) + '</td></tr></tbody>';
		} catch (e) { console.warn('Panel contrato:', e); } })();

		/* ===== POR PROYECTO ===== */
		(function () { try {
			var el = gid('p-proyecto'); var keys = PROY.filter(function (k) { return D.proyectos[k]; });
			var lab = function (k) { return PROY_LAB[k] || ('Proyecto ' + k); };
			var negativos = keys.filter(function (k) { return D.proyectos[k].mbPct < 0; }).map(lab);
			el.innerHTML = '<div class="ft-head"><h2>Análisis por proyecto</h2>' +
				'<p>' + keys.map(lab).join(' y ') + ' se gestionan como divisiones independientes. Selecciona el proyecto para ver sus clientes, márgenes y evolución.' + (negativos.length ? ' ' + negativos.join(' y ') + ' opera' + (negativos.length > 1 ? 'n' : '') + ' con margen bruto negativo.' : '') + ' El resultado no operacional se atribuye completo a ' + esc(lab(keys[0])) + '.</p></div>' +
				'<div class="ft-mb"><div class="ft-seg" id="segP">' + keys.map(function (k, i) { return '<button type="button" class="' + (i === 0 ? 'on' : '') + '" data-k="' + esc(k) + '">' + esc(lab(k)) + '</button>'; }).join('') + '</div></div>' +
				'<div class="ft-grid ft-g3 ft-mb" id="pKpis"></div>' +
				'<div class="ft-grid ft-g2 ft-mb">' +
				'<div class="ft-card"><h3><span class="dot"></span>Evolución mensual del proyecto</h3><div class="ft-hint">Ingreso, costo y margen neto %</div><div class="ft-chart"><canvas id="pMonth"></canvas></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Clientes del proyecto por ingreso</h3><div class="ft-hint">Color por nivel de margen bruto</div><div class="ft-chart"><canvas id="pCli"></canvas></div></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Clientes del proyecto</h3><div class="ft-hint">Detalle con márgenes (incluye negativos)</div><div class="ft-scroll"><table id="pTab"></table></div></div>';
			function render(k) {
				var P = D.proyectos[k];
				gid('pKpis').innerHTML = [['Ingresos', fM(P.ingresos)], ['Costo de ventas', fM(P.costo)], ['Margen bruto', fM(P.margenBruto) + ' · ' + fP(P.mbPct)], ['Gastos operac.', fM(P.gastosOp)], ['Utilidad neta', fM(P.utilidadNeta)], ['Margen neto', fP(P.mnPct)]].map(function (x) { return '<div class="ft-card ft-mini"><div class="ft-hint">' + x[0] + '</div><div class="v' + ((x[0].indexOf('Margen') >= 0 && P.mbPct < 0) ? ' bad' : '') + '">' + x[1] + '</div></div>'; }).join('');
				mk('pMonth', { type: 'bar', data: { labels: D.meses, datasets: [{ type: 'bar', label: 'Ingreso', data: P.mensual.map(function (m) { return m.ingresos; }), backgroundColor: C.blue, borderRadius: 5, yAxisID: 'y' }, { type: 'bar', label: 'Costo', data: P.mensual.map(function (m) { return m.costo; }), backgroundColor: C.blueL, borderRadius: 5, yAxisID: 'y' }, { type: 'line', label: 'Margen neto %', data: P.mensual.map(function (m) { return m.mnPct * 100; }), borderColor: C.bad, backgroundColor: C.bad, borderWidth: 2.5, tension: .3, pointRadius: 3, yAxisID: 'y1' }] },
					options: { maintainAspectRatio: false, plugins: { legend: leyenda(10), tooltip: ttDual() }, scales: { y: axM, y1: { position: 'right', grid: { display: false }, ticks: { callback: function (v) { return v.toFixed(0) + '%'; } } }, x: { grid: { display: false } } } } });
				var cl = P.clientes.filter(function (c) { return !c.esOverhead; });
				mk('pCli', { type: 'bar', data: { labels: cl.map(function (c) { return trunc(c.cliente, 20); }), datasets: [{ data: cl.map(function (c) { return c.ingresos; }), backgroundColor: cl.map(function (c) { return c.mbPct < 0 ? C.bad : c.mbPct < SEMAFORO ? C.warn : C.blue; }), borderRadius: 4 }] },
					options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return fF(c.parsed.x); } } } }, scales: { x: axM, y: { grid: { display: false }, ticks: { font: { size: 10 } } } } } });
				gid('pTab').innerHTML = '<thead><tr><th class="l">#</th><th class="l">Cliente</th><th>Ingreso</th><th>% Proyecto</th><th>Costo</th><th>Margen bruto</th><th>MB %</th></tr></thead><tbody>' +
					cl.map(function (c, i) { return '<tr><td class="l">' + (i + 1) + '</td><td class="l name">' + esc(c.cliente) + '</td>' + td(c.ingresos) + '<td>' + fP(c.ingresos / P.ingresos) + '</td>' + td(c.costo) + td(c.margenBruto) + '<td>' + pill(c.mbPct) + '</td></tr>'; }).join('') +
					'<tr class="totalRow"><td></td><td class="l">TOTAL ' + esc(lab(k).toUpperCase()) + '</td>' + td(P.ingresos) + '<td>100%</td>' + td(P.costo) + td(P.margenBruto) + '<td>' + fP(P.mbPct) + '</td></tr></tbody>';
			}
			document.querySelectorAll('#segP button').forEach(function (b) { b.onclick = function () { document.querySelectorAll('#segP button').forEach(function (x) { x.classList.remove('on'); }); b.classList.add('on'); render(b.dataset.k); }; });
			if (keys.length) render(keys[0]); else gid('pKpis').innerHTML = '<div class="ft-card-error">No hay proyectos configurados. Un administrador puede definirlos en Ajustes del tablero.</div>';
		} catch (e) { console.warn('Panel proyecto:', e); } })();

		/* ===== UNIDAD (SERVICIOS AGRÍCOLAS) ===== */
		(function () { try {
			var el = gid('p-agricolas'); var S = D.servAgri;
			var cl = S.clientes.filter(function (c) { return !c.esOverhead; });
			var topCli = cl.slice(0, 2).map(function (c) { return c.cliente; });
			var conCosto = S.contratos.slice().sort(function (a, b) { return b.costo - a.costo; })[0];
			var totCosto = S.contratos.reduce(function (s, c) { return s + c.costo; }, 0);
			el.innerHTML = '<div class="ft-head"><h2>Unidad de negocio: ' + esc(UNI_LAB) + '</h2>' +
				'<p>Análisis de la unidad ' + esc(UNI_LAB) + ': ' + fM(S.ingresos) + ' de ingresos con margen bruto ' + fP(S.mbPct) + '.' + (topCli.length ? ' Concentra ' + (cl.length === 1 ? 'un cliente' : cl.length + ' clientes') + ' (principalmente ' + topCli.map(esc).join(' y ') + ')' : '') + (conCosto && totCosto ? ' y los costos se agrupan principalmente en el contrato «' + esc(conCosto.contrato) + '» (' + fP(conCosto.costo / totCosto) + ').' : '.') + '</p></div>' +
				'<div class="ft-grid ft-g3 ft-mb">' + [['Ingresos', fM(S.ingresos), ''], ['Costo de ventas', fM(S.costo), ''], ['Margen bruto', fM(S.margenBruto) + ' · ' + fP(S.mbPct), ''], ['Gastos operac.', fM(S.gastosOp), ''], ['Gasto no operac.', fM(S.gastoNoOp), ''], ['Margen neto', fP(S.mnPct), S.mnPct < 0 ? 'bad' : '']].map(function (x) { return '<div class="ft-card ft-mini"><div class="ft-hint">' + x[0] + '</div><div class="v ' + x[2] + '">' + x[1] + '</div></div>'; }).join('') + '</div>' +
				'<div class="ft-grid ft-g2 ft-mb">' +
				'<div class="ft-card"><h3><span class="dot"></span>Evolución mensual</h3><div class="ft-hint">Ingreso, costo y margen bruto %</div><div class="ft-chart"><canvas id="saMonth"></canvas></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Ingreso por contrato</h3><div class="ft-hint">Contratos de la unidad</div><div class="ft-chart"><canvas id="saMix"></canvas></div></div></div>' +
				'<div class="ft-grid ft-g2">' +
				'<div class="ft-card"><h3><span class="dot"></span>Clientes de la unidad</h3><div class="ft-scroll"><table id="saCli"></table></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Contratos de la unidad</h3><div class="ft-hint">Nota: si los costos se concentran en un contrato, el MB por contrato se distorsiona</div><div class="ft-scroll"><table id="saCon"></table></div></div></div>';
			mk('saMonth', { type: 'bar', data: { labels: D.meses, datasets: [{ type: 'bar', label: 'Ingreso', data: S.mensual.map(function (m) { return m.ingresos; }), backgroundColor: C.blue, borderRadius: 5, yAxisID: 'y' }, { type: 'bar', label: 'Costo', data: S.mensual.map(function (m) { return m.costo; }), backgroundColor: C.blueL, borderRadius: 5, yAxisID: 'y' }, { type: 'line', label: 'MB %', data: S.mensual.map(function (m) { return m.mbPct * 100; }), borderColor: C.bad, backgroundColor: C.bad, borderWidth: 2.5, tension: .3, pointRadius: 3, yAxisID: 'y1' }] },
				options: { maintainAspectRatio: false, plugins: { legend: leyenda(10), tooltip: ttDual(function (c) { return 'MB: ' + c.parsed.y.toFixed(1) + '%'; }) }, scales: { y: axM, y1: { position: 'right', grid: { display: false }, ticks: { callback: function (v) { return v.toFixed(0) + '%'; } } }, x: { grid: { display: false } } } } });
			mk('saMix', { type: 'bar', data: { labels: S.contratos.map(function (c) { return trunc(c.contrato, 22); }), datasets: [{ label: 'Ingreso', data: S.contratos.map(function (c) { return c.ingresos; }), backgroundColor: C.blue, borderRadius: 4 }] },
				options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return fF(c.parsed.x); } } } }, scales: { x: axM, y: { grid: { display: false }, ticks: { font: { size: 10 } } } } } });
			gid('saCli').innerHTML = '<thead><tr><th class="l">Cliente</th><th>Ingreso</th><th>Costo</th><th>Margen bruto</th><th>MB %</th></tr></thead><tbody>' + cl.map(function (c) { return '<tr><td class="l name">' + esc(c.cliente) + '</td>' + td(c.ingresos) + td(c.costo) + td(c.margenBruto) + '<td>' + pill(c.mbPct) + '</td></tr>'; }).join('') + '<tr class="totalRow"><td class="l">TOTAL UNIDAD</td>' + td(S.ingresos) + td(S.costo) + td(S.margenBruto) + '<td>' + fP(S.mbPct) + '</td></tr></tbody>';
			gid('saCon').innerHTML = '<thead><tr><th class="l">Contrato</th><th>Ingreso</th><th>Costo</th><th>Margen bruto</th><th>MB %</th></tr></thead><tbody>' + S.contratos.map(function (c) { return '<tr><td class="l name">' + esc(c.contrato) + '</td>' + td(c.ingresos) + td(c.costo) + td(c.margenBruto) + '<td>' + pill(c.mbPct) + '</td></tr>'; }).join('') + '</tbody>';
		} catch (e) { console.warn('Panel unidad:', e); } })();

		/* ===== MÁRGENES ===== */
		(function () { try {
			var el = gid('p-margenes'); var cli = D.clientes.filter(function (c) { return !c.esOverhead; });
			el.innerHTML = '<div class="ft-head"><h2>Análisis de márgenes</h2>' +
				'<p>Márgenes por mes y por cliente. Bruto promedio ' + fP(t.mbPct) + ' y neto ' + fP(t.mnPct) + (minMes && mm.length > 1 ? ', con mínimo en ' + minMes.mes.toLowerCase() : '') + '. <b>Se muestran todos los clientes, incluidos los de margen negativo.</b></p></div>' +
				'<div class="ft-grid ft-g2 ft-mb">' +
				'<div class="ft-card"><h3><span class="dot"></span>Margen consolidado por mes</h3><div class="ft-hint">Bruto, operacional y neto</div><div class="ft-chart"><canvas id="gMonth"></canvas></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Margen bruto por cliente</h3><div class="ft-hint">Verde ≥' + Math.round(SEMAFORO * 100) + '% · ámbar 0–' + Math.round(SEMAFORO * 100) + '% · rojo pérdida</div><div class="ft-chart tall"><canvas id="gCli"></canvas></div></div></div>' +
				'<div class="ft-grid ft-g2">' +
				'<div class="ft-card"><h3><span class="dot"></span>Tabla de márgenes mensuales</h3><div class="ft-scroll"><table id="gmTab"></table></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Tabla de márgenes por cliente</h3><div class="ft-scroll"><table id="gcTab"></table></div></div></div>';
			mk('gMonth', { type: 'bar', data: { labels: D.meses, datasets: [{ label: 'Margen bruto %', data: mm.map(function (m) { return m.mbPct * 100; }), backgroundColor: C.blue, borderRadius: 4 }, { label: 'Margen operac. %', data: mm.map(function (m) { return m.moPct * 100; }), backgroundColor: C.blue2, borderRadius: 4 }, { label: 'Margen neto %', data: mm.map(function (m) { return m.mnPct * 100; }), backgroundColor: navyS, borderRadius: 4 }] },
				options: { maintainAspectRatio: false, plugins: { legend: leyenda(), tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + c.parsed.y.toFixed(1) + '%'; } } } }, scales: { y: axP, x: { grid: { display: false } } } } });
			mk('gCli', { type: 'bar', data: { labels: cli.map(function (c) { return trunc(c.cliente, 18); }), datasets: [{ data: cli.map(function (c) { return (c.mbPct || 0) * 100; }), backgroundColor: cli.map(function (c) { return c.mbPct < 0 ? C.bad : c.mbPct < SEMAFORO ? C.warn : C.ok; }), borderRadius: 4 }] },
				options: { indexAxis: 'y', maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return 'MB: ' + c.parsed.x.toFixed(1) + '%'; } } } }, scales: { x: axP, y: { grid: { display: false }, ticks: { font: { size: 10 } } } } } });
			gid('gmTab').innerHTML = '<thead><tr><th class="l">Mes</th><th>Bruto</th><th>Operac.</th><th>Neto</th></tr></thead><tbody>' + mm.map(function (m) { return '<tr><td class="l name">' + esc(m.mes) + '</td><td>' + pill(m.mbPct) + '</td><td>' + pill(m.moPct) + '</td><td>' + pill(m.mnPct) + '</td></tr>'; }).join('') + '<tr class="totalRow"><td class="l">Promedio periodo</td><td>' + fP(t.mbPct) + '</td><td>' + fP(t.moPct) + '</td><td>' + fP(t.mnPct) + '</td></tr></tbody>';
			gid('gcTab').innerHTML = '<thead><tr><th class="l">Cliente</th><th>Ingreso</th><th>Margen bruto</th><th>MB %</th></tr></thead><tbody>' + cli.map(function (c) { return '<tr><td class="l name">' + esc(trunc(c.cliente, 26)) + '</td><td>' + fM(c.ingresos) + '</td><td' + (c.margenBruto < 0 ? ' class="neg"' : '') + '>' + fM(c.margenBruto) + '</td><td>' + pill(c.mbPct) + '</td></tr>'; }).join('') + '<tr class="totalRow"><td class="l">CONSOLIDADO</td><td>' + fM(t.ingresos) + '</td><td>' + fM(t.margenBruto) + '</td><td>' + fP(t.mbPct) + '</td></tr></tbody>';
		} catch (e) { console.warn('Panel márgenes:', e); } })();

		/* ===== PROYECCIÓN ===== */
		(function () { try {
			var el = gid('p-proyeccion'); var PR = D.proyeccion;
			if (!PR) { el.innerHTML = '<div class="ft-card">Sin datos de proyección: el año ya tiene los 12 meses.</div>'; return; }
			var A = PR.anio; var real = mm, proj = PR.meses;
			var rango = function (arr) { return arr.length ? arr[0].toLowerCase() + (arr.length > 1 ? '–' + arr[arr.length - 1].toLowerCase() : '') : ''; };
			var rReal = rango(D.meses), rProj = rango(PR.futuros);
			var metaTxt = fP(META);
			el.innerHTML = '<div class="ft-head"><h2>Proyección ' + ANIO + ' (' + rProj + ')</h2>' +
				'<p>Estimación del cierre de año a partir de la tendencia de los ' + real.length + ' meses observados (' + rReal + '). Los ingresos y costos se proyectan por regresión lineal; sobre esa base se evalúan tres escenarios de rentabilidad. <b>No constituye una recomendación de inversión: es un ejercicio de planeación que depende de los supuestos descritos al pie.</b></p></div>' +
				'<div class="ft-grid ft-g3 ft-mb">' +
				'<div class="ft-card ft-mini" style="border-top:3px solid var(--ft-bad)"><div class="ft-hint">Escenario inercial · cierre ' + ANIO + '</div><div class="v big bad">' + fP(A.inercial.mn) + '</div><div class="ft-note">Utilidad ' + fM(A.inercial.utilidadNeta) + ' · si la tendencia de costos observada continúa</div></div>' +
				'<div class="ft-card ft-mini" style="border-top:3px solid var(--ft-warn)"><div class="ft-hint">Escenario estabilización · cierre ' + ANIO + '</div><div class="v big warn">' + fP(A.estab.mn) + '</div><div class="ft-note">Utilidad ' + fM(A.estab.utilidadNeta) + ' · margen se mantiene en el promedio del periodo</div></div>' +
				'<div class="ft-card ft-mini" style="border-top:3px solid var(--ft-ok)"><div class="ft-hint">Escenario plan/meta · cierre ' + ANIO + '</div><div class="v big ok">' + fP(A.meta.mn) + '</div><div class="ft-note">Utilidad ' + fM(A.meta.utilidadNeta) + ' · con plan de recuperación a ' + metaTxt + ' de margen</div></div></div>' +
				'<div class="ft-grid ft-g23 ft-mb">' +
				'<div class="ft-card"><h3><span class="dot"></span>Ingresos y costos: real vs. proyectado</h3><div class="ft-hint">Barras sólidas = real (' + rReal + ') · barras claras = proyección (' + rProj + ')</div><div class="ft-chart tall"><canvas id="prBar"></canvas></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Margen neto mensual: 3 escenarios</h3><div class="ft-hint">A partir de ' + PR.futuros[0].toLowerCase() + ' se abren los escenarios</div><div class="ft-chart tall"><canvas id="prMn"></canvas></div></div></div>' +
				'<div class="ft-card ft-mb"><h3><span class="dot"></span>Proyección mensual de resultados (escenario inercial)</h3><div class="ft-hint">Ingreso y costo por tendencia · utilidad neta y margen del escenario inercial · COP</div><div class="ft-scroll"><table id="prTab"></table></div></div>' +
				'<div class="ft-card"><h3><span class="dot"></span>Comparativo de cierre de año ' + ANIO + ' por escenario</h3><div class="ft-hint">' + real.length + ' meses reales + ' + proj.length + ' meses proyectados</div><div class="ft-scroll"><table id="prFy"></table></div></div>' +
				'<div class="ft-note" style="margin-top:12px"><b>Supuestos y método:</b> ingresos, costos y gastos operacionales proyectados por regresión lineal de mínimos cuadrados independiente sobre ' + rReal + ' ' + ANIO + '. <b>Inercial</b>: extrapola la dinámica observada. <b>Estabilización</b>: el margen neto se mantiene en el promedio del periodo (' + fP(D.total.mnPct) + '). <b>Plan/meta</b>: se asume una recuperación gestionada hasta ' + metaTxt + ' de margen neto. Si hay meses con datos parciales (ver avisos), la tendencia los toma tal cual: use el filtro de meses para proyectar solo con meses completos. Las cifras son estimaciones sujetas a la estacionalidad, la renovación de contratos y las decisiones de gestión; deben revalidarse con el cierre de cada mes.</div>';
			var labels = real.map(function (m) { return m.mes; }).concat(PR.futuros);
			var nul = function (a) { return a.map(function () { return null; }); };
			mk('prBar', { type: 'bar', data: { labels: labels, datasets: [
				{ label: 'Ingreso real', data: real.map(function (m) { return m.ingresos; }).concat(nul(proj)), backgroundColor: C.blue, borderRadius: 4, stack: 'i' },
				{ label: 'Ingreso proyectado', data: nul(real).concat(proj.map(function (p) { return p.ingresos; })), backgroundColor: 'rgba(28,91,168,.40)', borderRadius: 4, stack: 'i' },
				{ label: 'Costo real', data: real.map(function (m) { return m.costo; }).concat(nul(proj)), backgroundColor: C.blueL, borderRadius: 4, stack: 'c' },
				{ label: 'Costo proyectado', data: nul(real).concat(proj.map(function (p) { return p.costo; })), backgroundColor: 'rgba(155,194,236,.45)', borderRadius: 4, stack: 'c' }] },
				options: { maintainAspectRatio: false, plugins: { legend: leyenda(8, 10.5), tooltip: { callbacks: { label: function (c) { return c.parsed.y == null ? null : c.dataset.label + ': ' + fF(c.parsed.y); } } } }, scales: { y: axM, x: { grid: { display: false }, ticks: { font: { size: 10 } } } } } });
			var mnReal = real.map(function (m) { return m.mnPct * 100; });
			var lineIn = mnReal.concat(proj.map(function (p) { return p.inercial.mn * 100; }));
			var lineEs = nul(real); lineEs[real.length - 1] = mnReal[mnReal.length - 1]; proj.forEach(function (p) { lineEs.push(p.estab.mn * 100); });
			var lineMe = nul(real); lineMe[real.length - 1] = mnReal[mnReal.length - 1]; proj.forEach(function (p) { lineMe.push(p.meta.mn * 100); });
			mk('prMn', { type: 'line', data: { labels: labels, datasets: [
				{ label: 'Inercial', data: lineIn, borderColor: C.bad, backgroundColor: C.bad, borderWidth: 3, tension: .25, pointRadius: 3, spanGaps: true },
				{ label: 'Estabilización', data: lineEs, borderColor: C.warn, backgroundColor: C.warn, borderWidth: 2.5, borderDash: [5, 4], tension: .2, pointRadius: 3, spanGaps: true },
				{ label: 'Plan / meta', data: lineMe, borderColor: C.ok, backgroundColor: C.ok, borderWidth: 2.5, borderDash: [5, 4], tension: .2, pointRadius: 3, spanGaps: true }] },
				options: { maintainAspectRatio: false, plugins: { legend: leyenda(10), tooltip: { callbacks: { label: function (c) { return c.parsed.y == null ? null : c.dataset.label + ': ' + c.parsed.y.toFixed(1) + '%'; } } } }, scales: { y: { ticks: { callback: function (v) { return v + '%'; } }, grid: { color: gridC } }, x: { grid: { display: false }, ticks: { font: { size: 10 } } } } } });
			gid('prTab').innerHTML = '<thead><tr><th class="l">Mes (proy.)</th><th>Ingreso</th><th>Costo</th><th>Gastos op.</th><th>Utilidad neta</th><th>Margen neto</th></tr></thead><tbody>' +
				proj.map(function (p) { return '<tr><td class="l name">' + esc(p.mes) + '</td>' + td(p.ingresos) + td(p.costo) + td(p.gastosOp) + td(p.inercial.un) + '<td>' + pill(p.inercial.mn) + '</td></tr>'; }).join('') +
				'<tr class="totalRow"><td class="l">TOTAL ' + esc(rProj.toUpperCase()) + '</td>' + td(proj.reduce(function (s, p) { return s + p.ingresos; }, 0)) + td(proj.reduce(function (s, p) { return s + p.costo; }, 0)) + td(proj.reduce(function (s, p) { return s + p.gastosOp; }, 0)) + td(proj.reduce(function (s, p) { return s + p.inercial.un; }, 0)) + '<td>—</td></tr></tbody>';
			gid('prFy').innerHTML = '<thead><tr><th class="l">Escenario cierre ' + ANIO + '</th><th>Ingresos año</th><th>Utilidad neta año</th><th>Margen neto</th></tr></thead><tbody>' +
				[['Inercial (tendencia actual)', 'inercial', 'bad'], ['Estabilización (margen promedio)', 'estab', 'warn'], ['Plan / meta (recuperación a ' + metaTxt + ')', 'meta', 'ok']].map(function (x) { return '<tr><td class="l name">' + x[0] + '</td>' + td(A[x[1]].ingresos) + td(A[x[1]].utilidadNeta) + '<td><span class="ft-pill ' + x[2] + '">' + fP(A[x[1]].mn) + '</span></td></tr>'; }).join('') + '</tbody>';
		} catch (e) { console.warn('Panel proyección:', e); } })();

		/* ===== RECOMENDACIONES (reglas y umbrales, no texto fijo) ===== */
		(function () { try {
			var el = gid('p-reco');
			var ultimo = mm[mm.length - 1];
			var anterior = mm.length > 1 ? mm[mm.length - 2] : null;
			var cli = D.clientes.filter(function (c) { return !c.esOverhead; }).sort(function (a, b) { return b.ingresos - a.ingresos; });
			var top2 = cli.slice(0, 2).reduce(function (s, c) { return s + c.ingresos; }, 0);
			var conc = t.ingresos ? top2 / t.ingresos : 0;
			var negativos = cli.filter(function (c) { return c.mbPct != null && c.mbPct < UMBRALES.margenNegativo; });
			var bajos = cli.filter(function (c) { return c.mbPct != null && c.mbPct >= UMBRALES.margenNegativo && c.mbPct < UMBRALES.margenBajo; });
			var mejor = cli.filter(function (c) { return c.ingresos > t.ingresos * 0.01; }).sort(function (a, b) { return (b.mbPct || 0) - (a.mbPct || 0); })[0];
			var gastosOpPct = t.ingresos ? t.gastosOp / t.ingresos : 0;
			var mx = function (s) { return '<span class="mx">' + esc(s) + '</span>'; };
			var recs = [];
			if (ultimo.mnPct < 0) {
				recs.push(['crit', 'Riesgo crítico', 'Margen neto negativo en ' + ultimo.mes, 'El margen neto de ' + mx(ultimo.mes) + ' fue ' + mx(fP(ultimo.mnPct)) + ' — la operación perdió dinero ese mes. ' + (anterior ? 'El mes anterior (' + esc(anterior.mes) + ') fue ' + fP(anterior.mnPct) + '. ' : '') + '<b>Acción:</b> revisar de inmediato el detalle de costos de ' + esc(ultimo.mes) + ' (horas extra, recargos, novedades de nómina, sobrecostos puntuales) antes del cierre del siguiente mes.']);
			} else if (ultimo.mnPct < UMBRALES.margenBajo) {
				recs.push(['watch', 'Vigilar', 'Margen neto bajo en ' + ultimo.mes, 'El margen neto de ' + mx(ultimo.mes) + ' fue ' + mx(fP(ultimo.mnPct)) + ', por debajo del umbral saludable de ' + fP(UMBRALES.margenBajo) + '. <b>Acción:</b> monitorear de cerca el próximo cierre mensual; si se repite, revisar tarifas y estructura de costos.']);
			}
			if (conc >= UMBRALES.concentracionCritica) {
				recs.push(['crit', 'Riesgo crítico', 'Alta concentración de clientes', 'Los 2 clientes más grandes (' + mx(cli[0] ? cli[0].cliente : '') + ' y ' + mx(cli[1] ? cli[1].cliente : '') + ') concentran ' + fP(conc) + ' de los ingresos — por encima del umbral crítico de ' + fP(UMBRALES.concentracionCritica) + '. <b>Acción:</b> diversificar la cartera, asegurar renovaciones de largo plazo con estos clientes y activar plan comercial para clientes medianos.']);
			} else if (conc >= UMBRALES.concentracionAlerta) {
				recs.push(['watch', 'Vigilar', 'Concentración de clientes en aumento', 'Los 2 clientes más grandes concentran ' + fP(conc) + ' de los ingresos (umbral de alerta: ' + fP(UMBRALES.concentracionAlerta) + '). <b>Acción:</b> empezar a diversificar antes de que la concentración se vuelva crítica.']);
			}
			if (negativos.length > 0) {
				recs.push(['crit', 'Riesgo crítico', negativos.length === 1 ? 'Un cliente con margen bruto negativo' : negativos.length + ' clientes con margen bruto negativo', negativos.map(function (c) { return mx(c.cliente) + ' (' + fP(c.mbPct) + ')'; }).join(', ') + '. El costo de servir a est' + (negativos.length === 1 ? 'e cliente' : 'os clientes') + ' supera lo facturado. <b>Acción:</b> renegociar tarifa o costo; si no se recupera el margen mínimo, evaluar descontinuación ordenada.']);
			}
			PROY.slice(1).forEach(function (k) {
				var gh = D.proyectos[k];
				if (gh && gh.mbPct < 0) recs.push(['crit', 'Riesgo crítico', esc(PROY_LAB[k] || k) + ' con margen bruto negativo', esc(PROY_LAB[k] || k) + ' factura ' + fM(gh.ingresos) + ' pero el margen bruto es ' + fP(gh.mbPct) + ': el costo de servicio supera el ingreso. <b>Acción:</b> revisar el modelo de costeo y la tarifa de los contratos de esta unidad.']);
			});
			if (gastosOpPct >= UMBRALES.gastosOpAlto) {
				recs.push(['watch', 'Vigilar', 'Gastos operacionales elevados', 'Los gastos de administración y ventas son ' + fP(gastosOpPct) + ' de los ingresos del periodo (umbral: ' + fP(UMBRALES.gastosOpAlto) + '). Con margen bruto de ' + fP(t.mbPct) + ', cada punto de gasto operacional pesa mucho en el resultado final. <b>Acción:</b> fijar un techo de gasto operacional como % de ingresos y revisarlo mes a mes.']);
			}
			if (mejor && mejor.mbPct >= UMBRALES.margenBueno) {
				recs.push(['opp', 'Oportunidad', 'Cliente/línea de alto margen para apalancar', mx(mejor.cliente) + ' tiene un margen bruto de ' + fP(mejor.mbPct) + ', muy por encima del promedio (' + fP(t.mbPct) + '). <b>Acción:</b> priorizar crecimiento y venta cruzada en este cliente/línea para mejorar el margen mezcla de toda la operación.']);
			}
			if (bajos.length > 0 && negativos.length === 0) {
				recs.push(['opp', 'Oportunidad', 'Clientes con margen mejorable', bajos.slice(0, 4).map(function (c) { return mx(c.cliente) + ' (' + fP(c.mbPct) + ')'; }).join(', ') + '. Están en positivo pero por debajo del promedio de la operación. <b>Acción:</b> revisar su estructura de costo directo; son candidatos naturales para una renegociación de tarifa sin poner en riesgo la relación comercial.']);
			}
			if (recs.length === 0) recs.push(['opp', 'Sin alertas', 'Ningún umbral crítico activado este periodo', 'Márgenes, concentración de clientes y gastos operacionales están dentro de rangos saludables según los umbrales configurados. Se seguirá monitoreando automáticamente mes a mes.']);
			var semC = function (v, bad, warn) { return v ? 'var(--ft-bad)' : (warn ? 'var(--ft-warn)' : 'var(--ft-ok)'); };
			var colMn = semC(ultimo.mnPct < 0, null, ultimo.mnPct < UMBRALES.margenBajo);
			var colCo = semC(conc >= UMBRALES.concentracionCritica, null, conc >= UMBRALES.concentracionAlerta);
			el.innerHTML = '<div class="ft-head"><h2>Conclusiones y recomendaciones</h2><p>Alertas generadas automáticamente a partir de los umbrales configurados (ver nota al pie), recalculadas con los datos de ' + esc(D.meses[D.meses.length - 1]) + '.</p></div>' +
				'<div class="ft-grid ft-g3" style="margin-bottom:18px">' +
				'<div class="ft-card ft-mini" style="border-top:3px solid ' + colMn + '"><div class="ft-hint">Margen neto ' + esc(ultimo.mes) + '</div><div class="v big" style="color:' + colMn + '">' + fP(ultimo.mnPct) + '</div><div class="ft-note">' + (anterior ? 'vs ' + fP(anterior.mnPct) + ' el mes anterior' : 'sin mes anterior para comparar') + '</div></div>' +
				'<div class="ft-card ft-mini" style="border-top:3px solid ' + colCo + '"><div class="ft-hint">Concentración top 2 clientes</div><div class="v big" style="color:' + colCo + '">' + fP(conc) + '</div><div class="ft-note">' + esc(cli[0] ? cli[0].cliente : '') + ' + ' + esc(cli[1] ? cli[1].cliente : '') + '</div></div>' +
				'<div class="ft-card ft-mini" style="border-top:3px solid var(--ft-ok)"><div class="ft-hint">Utilidad neta acumulada</div><div class="v big ok">' + fM(t.utilidadNeta) + '</div><div class="ft-note">' + fP(t.mnPct) + ' sobre ' + fM(t.ingresos) + '</div></div></div>' +
				recs.map(function (r) { return '<div class="ft-rec ' + r[0] + '"><div class="rh"><span class="tag">' + r[1] + '</span><h4>' + r[2] + '</h4></div><p>' + r[3] + '</p></div>'; }).join('') +
				'<div class="ft-note" style="margin-top:14px">Metodología: margen bruto = ingresos operacionales − costo de ventas; operacional descuenta gastos de administración y ventas; neto incluye resultado no operacional. Umbrales usados: margen negativo &lt; ' + fP(UMBRALES.margenNegativo) + ', margen bajo &lt; ' + fP(UMBRALES.margenBajo) + ', margen bueno ≥ ' + fP(UMBRALES.margenBueno) + ', concentración de alerta ≥ ' + fP(UMBRALES.concentracionAlerta) + ', concentración crítica ≥ ' + fP(UMBRALES.concentracionCritica) + ', gastos operacionales altos ≥ ' + fP(UMBRALES.gastosOpAlto) + ' — editables en Ajustes del tablero. Estas alertas se recalculan solas cada vez que se cargan datos nuevos, sin texto fijo.</div>';
		} catch (e) { console.warn('Panel recomendaciones:', e); } })();
	}

	function iniciar() {
		try { renderAll(); } catch (e) { console.warn('renderAll() falló:', e); var b = gid('ftError'); if (b) { b.style.display = 'flex'; b.querySelector('span').textContent = 'Se cargaron los datos pero hubo un error dibujando el tablero: ' + e.message; } }
	}

	// Chart.js global de EcoGestion: si la página no lo trajo, se carga de la plataforma.
	if (typeof Chart === 'undefined' && window.EG_CHART_SRC) {
		var s = document.createElement('script'); s.src = window.EG_CHART_SRC; s.onload = iniciar; document.head.appendChild(s);
	} else {
		iniciar();
	}

	// Modo oscuro: se vuelven a dibujar las gráficas con los colores del tema.
	var temaPrevio = document.documentElement.classList.contains('sui-dark');
	new MutationObserver(function () {
		var ahora = document.documentElement.classList.contains('sui-dark');
		if (ahora !== temaPrevio) { temaPrevio = ahora; var sel = gid('selC') ? gid('selC').value : null; iniciar(); if (sel && gid('selC')) { gid('selC').value = sel; gid('selC').dispatchEvent(new Event('change')); } }
	}).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

	/* ===== Exportar a PDF: gráficas como imagen (en colores claros) ===== */
	window.finTableroPdf = function (boton) {
		var form = gid('ftPdfForm'); if (!form) return;
		if (boton) { boton.disabled = true; boton.dataset.t = boton.innerHTML; boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preparando PDF…'; }
		var paneles = document.querySelectorAll('.ft-panel');
		var ancho = Math.min(1180, raiz.clientWidth || 1180);
		paneles.forEach(function (p) { if (!p.classList.contains('active')) { p.style.cssText = 'display:block;position:absolute;left:-20000px;top:0;width:' + ancho + 'px'; } });
		modoImpresion = true;
		var imgs = {};
		try {
			renderAll();
			Object.keys(charts).forEach(function (id) {
				var ch = charts[id]; if (!ch || !ch.canvas || !ch.canvas.offsetWidth) return;
				try { ch.resize(); ch.update('none'); imgs[id] = ch.toBase64Image('image/png', 1); } catch (e) { console.warn('Imagen ' + id, e); }
			});
		} finally {
			modoImpresion = false;
			paneles.forEach(function (p) { p.style.cssText = ''; });
			iniciar();
		}
		form.querySelector('[name=imagenes]').value = JSON.stringify(imgs);
		form.submit();
		setTimeout(function () { if (boton) { boton.disabled = false; boton.innerHTML = boton.dataset.t; } }, 2500);
	};
})();
