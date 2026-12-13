/*
 * Gestión Financiera · Informe gerencial — dashboard en el navegador.
 * Traducción de los dashboards de Apps Script de Estados Financieros (Proservis y Affine):
 * KPIs, puente de utilidad, márgenes vs gremio, ERI / ESF, indicadores, mensual, detalle, unidades y clientes.
 */
(function () {
	'use strict';
	var I = window.INFORME, raiz = document.getElementById('ig');
	if (!I || !raiz) return;
	var D = I.d, C = I.c;
	var $ = function (s) { return raiz.querySelector(s); };
	var css = getComputedStyle(raiz), V = function (n) { return css.getPropertyValue(n).trim(); };
	var COL = { pos: V('--ig-pos'), neg: V('--ig-neg'), act: V('--ig-act'), ant: V('--ig-ant'), gre: V('--ig-gre') };
	var dec = I.unidad === 'millones' ? 1 : 0;
	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	function n(v, d) { if (v == null || isNaN(v)) return '–'; d = d == null ? dec : d; return (v < 0 ? '-' : '') + Math.abs(v).toLocaleString('es-CO', { minimumFractionDigits: d, maximumFractionDigits: d }); }
	function m(v) { return v == null ? '–' : (v < 0 ? '-$' : '$') + n(Math.abs(v)); }
	function p(v, d) { return v == null ? '–' : n(v, d == null ? 1 : d) + '%'; }
	function chg(a, b) { return (b == null || b === 0 || a == null) ? null : (a - b) / Math.abs(b) * 100; }
	function delta(v, invertir) { if (v == null) return '<span>–</span>'; var bueno = invertir ? v <= 0 : v >= 0; return '<span class="' + (bueno ? 'pos' : 'neg') + '">' + (v >= 0 ? '▲ +' : '▼ ') + n(v, 1) + '%</span>'; }
	var esCosto = function (c) { return /costo|gasto|impuesto/i.test(c); };
	if (window.Chart) Chart.defaults.locale = 'es-CO';
	var base = { maintainAspectRatio: false, responsive: true, plugins: { datalabels: { display: false }, legend: { position: 'bottom', labels: { boxWidth: 12, padding: 10 } } } };
	function opt(extra) { return Object.assign({}, base, extra || {}); }

	function kpi(color, titulo, valor, sub) { return '<div class="cr-kpi" style="--k:' + color + '"><small>' + titulo + '</small><strong>' + valor + '</strong><span>' + sub + '</span></div>'; }
	function alertas(lista) {
		var out = (lista || []).map(function (a) { return '<div class="ig-alerta ig-alerta--' + a.tipo + '"><small>' + esc(a.etiqueta) + '</small><b>' + esc(a.titulo) + '</b><p>' + esc(a.texto) + '</p></div>'; }).join('');
		return out || '<p class="ig-nota">Sin alertas para este corte.</p>';
	}

	/* ---------- Pestañas ---------- */
	var hechas = {};
	var INIT = { resumen: initResumen, eri: function () { tablaEstado('eri', D.eri); }, esf: initEsf, indicadores: initInd, mensual: initMensual, unidades: initUnidades, cfo: initCfo };
	function irA(id) {
		if (!INIT[id] || !document.getElementById('igp-' + id)) id = 'resumen';
		raiz.querySelectorAll('[data-tab]').forEach(function (b) { b.setAttribute('aria-selected', b.dataset.tab === id ? 'true' : 'false'); });
		raiz.querySelectorAll('.cr-panel').forEach(function (x) { x.hidden = x.id !== 'igp-' + id; });
		iniciar(id);
		try { history.replaceState(null, '', '#' + id); } catch (e) {}
	}
	function iniciar(id) { if (!hechas[id] && document.getElementById('igp-' + id)) { hechas[id] = true; INIT[id](); } }
	raiz.querySelectorAll('[data-tab]').forEach(function (b) {
		b.addEventListener('click', function () { irA(b.dataset.tab); });
		b.addEventListener('keydown', function (ev) {
			if (ev.key !== 'ArrowRight' && ev.key !== 'ArrowLeft') return;
			var t = Array.prototype.slice.call(raiz.querySelectorAll('[data-tab]')), i = t.indexOf(b);
			var x = t[(i + (ev.key === 'ArrowRight' ? 1 : t.length - 1)) % t.length]; x.focus(); irA(x.dataset.tab);
		});
	});
	window.addEventListener('beforeprint', function () { Object.keys(INIT).forEach(iniciar); });

	/* ---------- Cabecera ---------- */
	var K = C.kpis;
	$('[data-chips]').innerHTML =
		'<span class="cr-chip">Ingresos <b>' + m(K.ingresos.a) + '</b></span>' +
		'<span class="cr-chip">Utilidad neta <b>' + m(K.neto.a) + '</b></span>' +
		'<span class="cr-chip">Margen neto <b>' + p(K.margenNeto.a, 2) + '</b></span>' +
		'<span class="cr-chip">Cifras en <b>' + esc(I.unidadTxt) + '</b></span>';

	/* ---------- Resumen ---------- */
	function initResumen() {
		$('[data-kpis]').innerHTML =
			kpi(COL.act, 'Ingresos', m(K.ingresos.a), delta(K.ingresos.chg) + ' vs ' + esc(I.anterior) + ' (' + m(K.ingresos.p) + ')') +
			kpi(COL.ant, 'EBITDA / margen operacional', m(K.ebitda.a), delta(K.ebitda.chg) + ' · margen ' + p(C.ratios.margenOper.a, 2)) +
			kpi(K.neto.a >= 0 ? COL.pos : COL.neg, 'Utilidad neta', m(K.neto.a), delta(K.neto.chg) + ' vs ' + m(K.neto.p)) +
			kpi(COL.gre, 'Margen neto', p(K.margenNeto.a, 2), K.margenNeto.pbs == null ? '' : '<span class="' + (K.margenNeto.pbs >= 0 ? 'pos' : 'neg') + '">' + (K.margenNeto.pbs >= 0 ? '+' : '') + Math.round(K.margenNeto.pbs) + ' pbs</span> vs ' + p(K.margenNeto.p, 2));

		var P = C.puente.filter(function (x) { return Math.abs(x.v) > 0; });
		new Chart(document.getElementById('igPuente'), { type: 'bar',
			data: { labels: P.map(function (x) { return x.c; }), datasets: [{ label: 'Variación', data: P.map(function (x) { return x.v; }), backgroundColor: P.map(function (x) { return x.v >= 0 ? COL.pos : COL.neg; }), borderRadius: 6 }] },
			options: opt({ indexAxis: 'y', plugins: { datalabels: { display: false }, legend: { display: false }, tooltip: { callbacks: { label: function (c) { var x = P[c.dataIndex]; return m(x.v) + (x.pct == null ? '' : ' (' + (x.pct >= 0 ? '+' : '') + n(x.pct, 1) + '%)'); } } } } }) });

		var R = C.ratios, M = [['Margen bruto', R.margenBruto], ['Margen operacional', R.margenOper], ['Margen neto', R.margenNeto]];
		var ds = [{ label: I.actual, data: M.map(function (x) { return x[1].a; }), backgroundColor: COL.act, borderRadius: 6 }, { label: I.anterior, data: M.map(function (x) { return x[1].p; }), backgroundColor: COL.ant, borderRadius: 6 }];
		if (M.some(function (x) { return x[1].g != null; })) ds.push({ label: 'Gremio (punto medio)', data: M.map(function (x) { return x[1].g; }), backgroundColor: COL.gre, borderRadius: 6 });
		new Chart(document.getElementById('igMargenes'), { type: 'bar', data: { labels: M.map(function (x) { return x[0]; }), datasets: ds },
			options: opt({ scales: { y: { ticks: { callback: function (v) { return v + '%'; } } } } }) });

		$('[data-alertas-resumen]').innerHTML = alertas((C.lectura || []).filter(function (a) { return a.tipo !== 'bien'; }).slice(0, 4).concat((C.lectura || []).every(function (a) { return a.tipo === 'bien'; }) ? C.lectura.slice(0, 2) : []));
	}

	/* ---------- ERI / ESF ---------- */
	function tablaEstado(cual, filas) {
		var t = raiz.querySelector('[data-tabla="' + cual + '"]'); if (!t) return;
		var tot = cual === 'eri' ? (filas.find(function (f) { return /ingreso/i.test(f.c); }) || {}).a : null;
		t.innerHTML = '<thead><tr><th>Concepto</th><th class="r">' + esc(I.actual) + '</th>' + (tot ? '<th class="r">% ingresos</th>' : '') + '<th class="r">' + esc(I.anterior) + '</th><th class="r">Variación</th><th class="r">Var. %</th></tr></thead><tbody>' +
			filas.map(function (f) {
				var v = f.p == null ? null : f.a - f.p, neg = f.a < 0 && f.p != null && f.p <= 0, pc = neg ? chg(-f.a, -f.p) : chg(f.a, f.p);
				return '<tr class="' + f.tipo + '"><td>' + esc(f.c) + '</td><td class="r">' + n(f.a) + '</td>' + (tot ? '<td class="r">' + p(f.a / tot * 100) + '</td>' : '') + '<td class="r">' + n(f.p) + '</td><td class="r">' + n(v) + '</td><td class="r">' + (pc == null ? '–' : delta(pc, neg || (cual === 'esf' && /pasivo/i.test(f.c)))) + '</td></tr>';
			}).join('') + '</tbody>';
	}
	function initEsf() {
		tablaEstado('esf', D.esf);
		var B = C.balance;
		new Chart(document.getElementById('igEsf'), { type: 'bar',
			data: { labels: ['Activo', 'Pasivo', 'Patrimonio'], datasets: [
				{ label: I.actual, data: [B.activo.a, B.pasivo.a, B.patrimonio.a], backgroundColor: COL.act, borderRadius: 6 },
				{ label: I.anterior, data: [B.activo.p, B.pasivo.p, B.patrimonio.p], backgroundColor: COL.ant, borderRadius: 6 }] },
			options: opt() });
	}

	/* ---------- Indicadores ---------- */
	function initInd() {
		var R = C.ratios, L = [['Margen bruto', R.margenBruto, '%'], ['Margen operacional', R.margenOper, '%'], ['Margen neto', R.margenNeto, '%'], ['ROE', R.roe, '%'], ['ROA', R.roa, '%'], ['Endeudamiento', R.endeudamiento, '%'], ['Liquidez (razón corriente)', R.liquidez, 'x']];
		$('[data-ratios]').innerHTML = L.filter(function (x) { return x[1].a != null; }).map(function (x) {
			var r = x[1], u = x[2], f = function (v) { return v == null ? '–' : n(v, 2) + (u === '%' ? '%' : 'x'); };
			var tope = Math.max(r.a || 0, r.p || 0, r.g || 0) * 1.25 || 1;
			return '<div class="ig-ratio"><small>' + x[0] + '</small><strong>' + f(r.a) + '</strong><span>' + esc(I.anterior) + ': ' + f(r.p) + (r.gTxt ? ' · gremio ' + esc(r.gTxt) : '') + '</span>' +
				'<div class="ig-barra" aria-hidden="true"><i style="width:' + Math.max(0, Math.min(100, r.a / tope * 100)) + '%"></i>' + (r.g != null ? '<em style="left:' + Math.min(99, r.g / tope * 100) + '%"></em>' : '') + '</div></div>';
		}).join('');
		var t = raiz.querySelector('[data-tabla="indicadores"]');
		if (t) t.innerHTML = '<thead><tr><th>Indicador</th><th class="r">' + esc(I.actual) + '</th><th class="r">' + esc(I.anterior) + '</th><th>Gremio</th></tr></thead><tbody>' +
			D.indicadores.map(function (x) { return '<tr><td>' + esc(x.n) + '</td><td class="r">' + n(x.a, 2) + '</td><td class="r">' + n(x.p, 2) + '</td><td>' + esc(x.g || '–') + '</td></tr>'; }).join('') + '</tbody>';
	}

	/* ---------- Mensual y detalle ---------- */
	function initMensual() {
		var Mn = D.mensual || { labels: [], filas: [] };
		if (Mn.filas.length) {
			var buscar = function (re) { return Mn.filas.find(function (f) { return re.test(f.c); }); };
			var ing = buscar(/^ingreso/i) || Mn.filas[0], ut = buscar(/utilidad neta|resultado/i), mo = buscar(/margen operacional|ebitda/i);
			var ds = [{ type: 'bar', label: ing.c, data: ing.v, backgroundColor: COL.ant, borderRadius: 6, yAxisID: 'y', order: 2 }];
			if (ut) ds.push({ type: 'line', label: ut.c, data: ut.v, borderColor: COL.pos, backgroundColor: COL.pos, tension: .3, yAxisID: 'y2', order: 1 });
			if (mo) ds.push({ type: 'line', label: mo.c, data: mo.v, borderColor: COL.act, backgroundColor: COL.act, tension: .3, yAxisID: 'y2', order: 1 });
			new Chart(document.getElementById('igMensual'), { type: 'bar', data: { labels: Mn.labels, datasets: ds }, options: opt({ scales: { y: { position: 'left' }, y2: { position: 'right', grid: { drawOnChartArea: false } } } }) });
			raiz.querySelector('[data-tabla="mensual"]').innerHTML = '<thead><tr><th>Concepto</th>' + Mn.labels.map(function (l) { return '<th class="r">' + esc(l) + '</th>'; }).join('') + '<th class="r">Total</th></tr></thead><tbody>' +
				Mn.filas.map(function (f) { var s = f.v.reduce(function (a, b) { return a + (b || 0); }, 0); return '<tr' + (/margen|utilidad|resultado/i.test(f.c) ? ' class="subtotal"' : '') + '><td>' + esc(f.c) + '</td>' + f.v.map(function (v) { return '<td class="r">' + n(v) + '</td>'; }).join('') + '<td class="r"><b>' + n(s) + '</b></td></tr>'; }).join('') + '</tbody>';
			raiz.querySelector('[data-tabla="mensual"]').classList.add('ig-est');
		}
		var det = $('[data-detalle]');
		if (det) det.innerHTML = Object.keys(D.detalle).map(function (g) {
			var filas = D.detalle[g].slice().sort(function (a, b) { return b[1] - a[1]; }), tot = filas.reduce(function (a, b) { return a + b[1]; }, 0) || 1;
			return '<div class="cr-card"><h3>' + esc(g) + ' · ' + m(tot) + '</h3><ul>' + filas.map(function (r) {
				return '<li><span>' + esc(r[0]) + '</span><b>' + m(r[1]) + ' · ' + p(r[1] / tot * 100) + '</b><div class="ig-barra" aria-hidden="true"><i style="width:' + (r[1] / tot * 100) + '%"></i></div></li>';
			}).join('') + '</ul></div>';
		}).join('');
	}

	/* ---------- Unidades y clientes (Affine) ---------- */
	function initUnidades() {
		var U = D.unidades || [];
		if (U.length) {
			new Chart(document.getElementById('igUnidades'), { type: 'bar', data: { labels: U.map(function (u) { return u.u; }), datasets: [
				{ label: 'Ingresos', data: U.map(function (u) { return u.ing; }), backgroundColor: COL.ant, borderRadius: 6 },
				{ label: 'Margen bruto', data: U.map(function (u) { return u.mb; }), backgroundColor: COL.act, borderRadius: 6 },
				{ label: 'Utilidad antes de impuestos', data: U.map(function (u) { return u.uai; }), backgroundColor: U.map(function (u) { return u.uai >= 0 ? COL.pos : COL.neg; }), borderRadius: 6 }] }, options: opt() });
			raiz.querySelector('[data-tabla="unidades"]').innerHTML = '<thead><tr><th>Unidad</th><th class="r">Ingresos</th><th class="r">Margen bruto</th><th class="r">Margen %</th><th class="r">UAI</th></tr></thead><tbody>' +
				U.map(function (u) { return '<tr><td>' + esc(u.u) + '</td><td class="r">' + n(u.ing) + '</td><td class="r">' + n(u.mb) + '</td><td class="r">' + p(u.ing ? u.mb / u.ing * 100 : null) + '</td><td class="r ' + (u.uai < 0 ? 'neg' : '') + '">' + n(u.uai) + '</td></tr>'; }).join('') + '</tbody>';
		}
		var Cl = (D.clientes || []).slice().sort(function (a, b) { return b.v - a.v; });
		if (Cl.length) {
			var tot = Cl.reduce(function (a, b) { return a + b.v; }, 0) || 1;
			new Chart(document.getElementById('igClientes'), { type: 'bar', data: { labels: Cl.map(function (c) { return c.n; }), datasets: [{ label: 'Facturación', data: Cl.map(function (c) { return c.v; }), backgroundColor: COL.act, borderRadius: 6 }] },
				options: opt({ indexAxis: 'y', plugins: { datalabels: { display: false }, legend: { display: false }, tooltip: { callbacks: { label: function (c) { return m(c.raw) + ' · ' + p(c.raw / tot * 100); } } } } }) });
		}
	}

	/* ---------- Lectura ---------- */
	function initCfo() {
		$('[data-alertas]').innerHTML = alertas(C.lectura);
		var t = raiz.querySelector('[data-tabla="recomendaciones"]');
		if (t) t.innerHTML = '<thead><tr><th>Tema</th><th>Situación</th><th>Referencia</th><th>Recomendación</th></tr></thead><tbody>' +
			D.recomendaciones.map(function (r) { return '<tr><td><b>' + esc(r.tema) + '</b></td><td>' + esc(r.sit) + '</td><td>' + esc(r.ref) + '</td><td>' + esc(r.rec) + '</td></tr>'; }).join('') + '</tbody>';
	}

	irA((location.hash && location.hash !== '#cargar' ? location.hash : '#resumen').slice(1));
	function abrirCarga() { var c = document.getElementById('cargar'); if (c) { c.open = true; c.scrollIntoView({ behavior: 'smooth' }); } }
	var ir = raiz.querySelector('[data-ir="cargar"]');
	if (ir) ir.addEventListener('click', function (ev) { ev.preventDefault(); abrirCarga(); });
	if (location.hash === '#cargar') abrirCarga();
})();
