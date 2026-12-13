/*
 * Tesorería · Resultados por compañía — traducción de Dashboard.html del «Dashboard Anfibia» (Apps Script).
 * Mismas pestañas, KPIs, gráficas y tablas; colores del sistema visual de OpForce.
 */
(function () {
	'use strict';
	var D = window.RESULTADOS, raiz = document.getElementById('rs');
	if (!D || !raiz) return;
	var M = D.monthly, TOT = D.total, CC = D.cost_centers, P = D.principal, MES = D.meses;
	var $ = function (s) { return raiz.querySelector(s); };
	var css = getComputedStyle(raiz), V = function (n) { return css.getPropertyValue(n).trim(); };
	var T = { a: V('--cr-030') || '#18509E', b: V('--cr-sv') || '#2F6F5E', c: V('--cr-3160') || '#B8964A', d: V('--cr-6190') || '#B98900', neg: V('--cr-91') || '#8A3F57', muted: V('--muted') || '#4F5E64', grid: V('--border') || '#E1E7E9' };
	var PALETA = [T.a, T.c, T.b, T.d, V('--cr-nc') || '#7D6B9E', T.muted];

	function COP(n) { return (n < 0 ? '-' : '') + '$' + Math.abs(Math.round(n)).toLocaleString('es-CO'); }
	function COPk(n) { var a = Math.abs(n), s; if (a >= 1e9) s = (a / 1e9).toFixed(1).replace('.', ',') + ' MM'; else if (a >= 1e6) s = Math.round(a / 1e6) + ' M'; else s = Math.round(a).toLocaleString('es-CO'); return (n < 0 ? '-$' : '$') + s; }
	function PCT(n) { return n === null || n === undefined ? 'n.a.' : (n * 100).toFixed(1).replace('.', ',') + '%'; }
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	function kpi(host, arr) {
		$('[data-k="' + host + '"]').innerHTML = arr.map(function (k) { return '<div class="cr-kpi" style="--k:' + (k.c || T.a) + '"><small>' + k.lbl + '</small><strong>' + k.val + '</strong>' + (k.sub ? '<span>' + k.sub + '</span>' : '') + '</div>'; }).join('');
	}
	if (typeof Chart !== 'undefined') { Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif"; Chart.defaults.color = T.muted; Chart.defaults.borderColor = T.grid; }
	function chart(id, cfg) {
		var el = document.getElementById(id); if (!el || typeof Chart === 'undefined') return;
		cfg.options = cfg.options || {}; cfg.options.responsive = true; cfg.options.maintainAspectRatio = false;
		cfg.options.plugins = Object.assign({ datalabels: { display: false } }, cfg.options.plugins || {});
		new Chart(el, cfg);
	}
	function base(money) {
		return { plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 10 } }, tooltip: { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + (money ? COP(c.parsed.y) : PCT(c.parsed.y)); } } } },
			scales: { x: { grid: { display: false } }, y: { ticks: { callback: function (v) { return money ? COPk(v) : PCT(v); } } } } };
	}
	function celda(v, k) { var cls = k === 'neg' ? 'neg' : k === 'pos' ? 'pos' : ''; return '<td class="r ' + cls + '">' + (k === 'lbl' || k === 'tot' ? '<b>' + COPk(v) + '</b>' : COPk(v)) + '</td>'; }
	function estado(rows, ing) {
		return '<table class="cr-t rs-tabla"><thead><tr><th>Concepto</th><th class="r">Valor (COP)</th><th class="r">% del ingreso</th></tr></thead><tbody>' + rows.map(function (r) {
			var cls = r[2] === 'tot' ? 'total' : '';
			return '<tr class="' + cls + '"><td class="' + (r[2] === 'lbl' || r[2] === 'tot' ? 'lbl' : '') + '">' + r[0] + '</td><td class="r ' + (r[2] === 'neg' ? 'neg' : r[2] === 'pos' ? 'pos' : '') + '">' + COP(r[1]) + '</td><td class="r">' + (ing ? PCT(r[1] / ing) : 'n.a.') + '</td></tr>';
		}).join('') + '</tbody></table>';
	}

	var build = {};
	build.resumen = function () {
		kpi('resumen', [
			{ lbl: 'Ingresos totales', val: COPk(TOT.ing_total), sub: 'Operacionales + no operacionales' },
			{ lbl: 'Costo de ventas', val: COPk(TOT.costo_ventas), sub: PCT(Math.abs(TOT.costo_ventas) / TOT.ing_oper) + ' del ingreso', c: T.d },
			{ lbl: 'Utilidad neta', val: COPk(TOT.util_neta), sub: 'Resultado del periodo', c: TOT.util_neta >= 0 ? T.b : T.neg },
			{ lbl: 'Margen bruto', val: PCT(TOT.margen_bruto), sub: 'Eficiencia operativa', c: T.c },
			{ lbl: 'Margen neto', val: PCT(TOT.margen_neto), sub: 'Rentabilidad final', c: T.b }
		]);
		chart('c-resumen-bar', { type: 'bar', data: { labels: MES, datasets: [
			{ label: 'Ingreso operacional', data: M.map(function (x) { return x.ing_oper; }), backgroundColor: T.a, borderRadius: 5 },
			{ label: 'Costo de ventas', data: M.map(function (x) { return Math.abs(x.costo_ventas); }), backgroundColor: T.c, borderRadius: 5 },
			{ label: 'Utilidad neta', data: M.map(function (x) { return x.util_neta; }), backgroundColor: T.b, borderRadius: 5 }] }, options: base(true) });
		chart('c-resumen-donut', { type: 'doughnut', data: { labels: ['Costo de ventas', 'Gastos administrativos', 'Gastos no operacionales', 'Utilidad neta'],
			datasets: [{ data: [Math.abs(TOT.costo_ventas), Math.abs(TOT.gastos_admin), Math.abs(TOT.gastos_noop), Math.max(0, TOT.util_neta)], backgroundColor: [T.a, T.c, T.muted, T.b], borderWidth: 2, borderColor: V('--surface') || '#fff' }] },
			options: { cutout: '58%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 10 } }, tooltip: { callbacks: { label: function (c) { return ' ' + c.label + ': ' + COP(c.parsed) + ' (' + PCT(c.parsed / TOT.ing_oper) + ')'; } } } } } });
		$('[data-t="resumen"]').innerHTML = estado([
			['Ingresos operacionales', TOT.ing_oper, 'pos'], ['Ingresos no operacionales', TOT.ing_nooper, 'pos'], ['Costo de ventas', TOT.costo_ventas, 'neg'], ['= Utilidad bruta', TOT.util_bruta, 'lbl'],
			['Gastos administrativos', TOT.gastos_admin, 'neg'], ['= Utilidad operacional', TOT.util_oper, 'lbl'], ['Gastos no operacionales', TOT.gastos_noop, 'neg'], ['= Utilidad neta', TOT.util_neta, 'tot']], TOT.ing_oper);
	};
	build.mensual = function () {
		var best = M.reduce(function (a, b) { return b.util_neta > a.util_neta ? b : a; }), worst = M.reduce(function (a, b) { return b.util_neta < a.util_neta ? b : a; });
		var avg = M.reduce(function (s, x) { return s + x.util_neta; }, 0) / M.length;
		kpi('mensual', [
			{ lbl: 'Mejor mes (utilidad)', val: best.mes, sub: COPk(best.util_neta), c: T.b }, { lbl: 'Mes más débil', val: worst.mes, sub: COPk(worst.util_neta), c: T.neg },
			{ lbl: 'Utilidad neta promedio', val: COPk(avg), sub: 'mensual' }, { lbl: 'Ingreso promedio', val: COPk(M.reduce(function (s, x) { return s + x.ing_oper; }, 0) / M.length), sub: 'operacional mensual', c: T.c }]);
		var o = base(true); o.plugins.legend = { display: false };
		chart('c-mensual-util', { type: 'bar', data: { labels: MES, datasets: [{ label: 'Utilidad neta', data: M.map(function (x) { return x.util_neta; }), backgroundColor: M.map(function (x) { return x.util_neta >= avg ? T.b : T.c; }), borderRadius: 6 }] }, options: o });
		chart('c-mensual-ic', { type: 'line', data: { labels: MES, datasets: [
			{ label: 'Ingreso operacional', data: M.map(function (x) { return x.ing_oper; }), borderColor: T.a, tension: .35, borderWidth: 3, pointRadius: 4 },
			{ label: 'Costo de ventas', data: M.map(function (x) { return Math.abs(x.costo_ventas); }), borderColor: T.c, tension: .35, borderWidth: 3, pointRadius: 4 }] }, options: base(true) });
		var lines = [['Ingreso operacional', 'ing_oper', 'pos'], ['Ingreso no operacional', 'ing_nooper', 'pos'], ['Costo de ventas', 'costo_ventas', 'neg'], ['Utilidad bruta', 'util_bruta', 'lbl'], ['Gastos administrativos', 'gastos_admin', 'neg'], ['Gastos no operacionales', 'gastos_noop', 'neg'], ['Utilidad neta', 'util_neta', 'tot']];
		$('[data-t="mensual"]').innerHTML = '<table class="cr-t rs-tabla"><thead><tr><th>Concepto</th>' + MES.map(function (m) { return '<th class="r">' + m + '</th>'; }).join('') + '<th class="r">Total</th></tr></thead><tbody>' +
			lines.map(function (l) { return '<tr class="' + (l[2] === 'tot' ? 'total' : '') + '"><td class="' + (l[2] === 'lbl' || l[2] === 'tot' ? 'lbl' : '') + '">' + l[0] + '</td>' + M.map(function (x) { return celda(x[l[1]], l[2]); }).join('') + celda(TOT[l[1]], l[2]) + '</tr>'; }).join('') + '</tbody></table>';
	};
	build.cc = function () {
		var cols = Object.keys(CC), tot = function (k) { return CC[k].reduce(function (s, r) { return s + r.resultado; }, 0); };
		kpi('cc', cols.slice(0, 4).map(function (c, i) { var t = tot(c); return { lbl: c, val: COPk(t), sub: t >= 0 ? 'Genera resultado' : 'Centro de soporte', c: PALETA[i] }; })
			.concat([{ lbl: 'Resultado neto consolidado', val: COPk(TOT.util_neta), sub: 'Suma de centros', c: T.b }]));
		chart('c-cc-bar', { type: 'bar', data: { labels: MES, datasets: cols.map(function (c, i) { return { label: c, data: CC[c].map(function (r) { return r.resultado; }), backgroundColor: PALETA[i % PALETA.length], borderRadius: 5 }; }) }, options: base(true) });
		chart('c-cc-mix', { type: 'bar', data: { labels: cols, datasets: [{ label: 'Resultado acumulado', data: cols.map(tot), backgroundColor: cols.map(function (c) { return tot(c) >= 0 ? T.b : T.neg; }), borderRadius: 6 }] },
			options: { indexAxis: 'y', plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ' ' + COP(c.parsed.x); } } } }, scales: { x: { ticks: { callback: function (v) { return COPk(v); } } }, y: { grid: { display: false } } } } });
		var h = '<table class="cr-t rs-tabla"><thead><tr><th>Centro de costo</th>' + MES.map(function (m) { return '<th class="r">' + m + '</th>'; }).join('') + '<th class="r">Total</th></tr></thead><tbody>';
		cols.forEach(function (c) { h += '<tr><td class="lbl">' + esc(c) + '</td>' + CC[c].map(function (r) { return celda(r.resultado, r.resultado < 0 ? 'neg' : 'pos'); }).join('') + celda(tot(c), tot(c) < 0 ? 'neg' : 'pos') + '</tr>'; });
		h += '<tr class="total"><td class="lbl">Resultado neto</td>' + MES.map(function (m, i) { return celda(cols.reduce(function (s, c) { return s + CC[c][i].resultado; }, 0), 'tot'); }).join('') + celda(TOT.util_neta, 'tot') + '</tr>';
		$('[data-t="cc"]').innerHTML = h + '</tbody></table>';
	};
	build.margenes = function () {
		var best = M.reduce(function (a, b) { return b.margen_bruto > a.margen_bruto ? b : a; }), worst = M.reduce(function (a, b) { return b.margen_bruto < a.margen_bruto ? b : a; });
		kpi('margenes', [{ lbl: 'Margen bruto consolidado', val: PCT(TOT.margen_bruto), sub: 'acumulado del año', c: T.a }, { lbl: 'Margen neto consolidado', val: PCT(TOT.margen_neto), sub: 'acumulado del año', c: T.b },
			{ lbl: 'Mejor margen bruto', val: best.mes, sub: PCT(best.margen_bruto), c: T.b }, { lbl: 'Margen más bajo', val: worst.mes, sub: PCT(worst.margen_bruto), c: T.neg }]);
		chart('c-marg-line', { type: 'line', data: { labels: MES, datasets: [
			{ label: 'Margen bruto', data: M.map(function (x) { return x.margen_bruto; }), borderColor: T.a, tension: .35, borderWidth: 3, pointRadius: 4 },
			{ label: 'Margen operacional', data: M.map(function (x) { return x.margen_oper; }), borderColor: T.c, borderDash: [5, 4], tension: .35, borderWidth: 2, pointRadius: 3 },
			{ label: 'Margen neto', data: M.map(function (x) { return x.margen_neto; }), borderColor: T.b, tension: .35, borderWidth: 3, pointRadius: 4 }] }, options: base(false) });
		var o = base(false); o.scales = { x: { stacked: true, grid: { display: false } }, y: { stacked: true, ticks: { callback: function (v) { return PCT(v); } } } };
		chart('c-marg-stack', { type: 'bar', data: { labels: MES, datasets: [
			{ label: 'Costo de ventas', data: M.map(function (x) { return x.pct_costo; }), backgroundColor: T.a }, { label: 'Gastos administrativos', data: M.map(function (x) { return x.pct_admin; }), backgroundColor: T.c },
			{ label: 'Margen neto', data: M.map(function (x) { return x.margen_neto; }), backgroundColor: T.b }] }, options: o });
		$('[data-t="margenes"]').innerHTML = '<table class="cr-t rs-tabla"><thead><tr><th>Margen</th>' + MES.map(function (m) { return '<th class="r">' + m + '</th>'; }).join('') + '<th class="r">Consolidado</th></tr></thead><tbody>' +
			[['Margen bruto', 'margen_bruto'], ['Margen operacional', 'margen_oper'], ['Margen neto', 'margen_neto']].map(function (r, i) { return '<tr class="' + (i === 2 ? 'total' : '') + '"><td class="lbl">' + r[0] + '</td>' + M.map(function (x) { return '<td class="r">' + PCT(x[r[1]]) + '</td>'; }).join('') + '<td class="r"><b>' + PCT(TOT[r[1]]) + '</b></td></tr>'; }).join('') + '</tbody></table>';
	};
	build.principal = function () {
		kpi('principal', [
			{ lbl: 'Ingreso ' + esc(P.corto), val: COPk(P.ing_oper), sub: PCT(TOT.ing_oper ? P.ing_oper / TOT.ing_oper : null) + ' del ingreso operacional', c: T.a },
			{ lbl: 'Resultado ' + esc(P.corto), val: COPk(P.resultado), sub: 'antes del soporte corporativo', c: T.b },
			{ lbl: 'Margen bruto', val: PCT(P.margen_bruto), sub: 'vs ' + PCT(TOT.margen_bruto) + ' consolidado', c: T.c },
			{ lbl: 'Margen neto', val: PCT(P.margen_neto), sub: 'vs ' + PCT(TOT.margen_neto) + ' consolidado', c: T.b }]);
		chart('c-p-cmp', { type: 'bar', data: { labels: ['Margen bruto', 'Margen neto'], datasets: [
			{ label: P.corto, data: [P.margen_bruto, P.margen_neto], backgroundColor: T.b, borderRadius: 6 }, { label: 'Consolidado ' + D.compania, data: [TOT.margen_bruto, TOT.margen_neto], backgroundColor: T.a, borderRadius: 6 }] }, options: base(false) });
		var wf = [['Ingreso operacional', P.ing_oper, T.a], ['Costo de ventas', P.costo, T.neg], ['Utilidad bruta', P.util_bruta, T.c], ['Gastos y no operacionales', P.gastos_admin + P.gastos_noop + P.ing_nooper, T.neg], ['Resultado', P.resultado, T.b]];
		var o = base(true); o.plugins.legend = { display: false }; o.plugins.tooltip = { callbacks: { label: function (c) { return ' ' + COP(wf[c.dataIndex][1]); } } };
		chart('c-p-wf', { type: 'bar', data: { labels: wf.map(function (x) { return x[0]; }), datasets: [{ label: 'COP', data: wf.map(function (x) { return Math.abs(x[1]); }), backgroundColor: wf.map(function (x) { return x[2]; }), borderRadius: 5 }] }, options: o });
		$('[data-t="principal"]').innerHTML = '<p class="cr-cuenta" style="margin:0 0 8px">' + esc(P.nombre) + '</p>' + estado([
			['Ingreso operacional', P.ing_oper, 'pos'], ['Ingreso no operacional', P.ing_nooper, 'pos'], ['Costo de ventas', P.costo, 'neg'], ['Utilidad bruta', P.util_bruta, 'lbl'],
			['Gastos administrativos', P.gastos_admin, 'neg'], ['Gastos no operacionales', P.gastos_noop, 'neg'], ['Resultado del cliente', P.resultado, 'tot']], P.ing_oper);
	};
	build.rec = function () {
		var nivel = { bien: 'ALDIA', vigilar: 'ALTO', critico: 'CRITICO', info: 'GESTION' };
		$('[data-recs]').innerHTML = (D.recomendaciones || []).map(function (r) {
			return '<div class="rs-rec"><h4>' + esc(r.titulo) + ' <span class="cr-est cr-est--' + (nivel[r.tipo] || 'NORMAL') + '">' + esc(r.etiqueta) + '</span></h4><p>' + (r.html ? r.texto : esc(r.texto)) + '</p><ul>' + (r.acciones || []).map(function (a) { return '<li>' + esc(a) + '</li>'; }).join('') + '</ul></div>';
		}).join('') || '<p class="cr-cuenta">No hay suficientes datos para generar recomendaciones.</p>';
	};

	var hechos = {};
	function irA(id) {
		raiz.querySelectorAll('[data-tab]').forEach(function (b) { b.setAttribute('aria-selected', b.dataset.tab === id ? 'true' : 'false'); });
		raiz.querySelectorAll('.cr-panel').forEach(function (p) { p.hidden = p.id !== 'rsp-' + id; });
		if (!hechos[id]) { hechos[id] = true; build[id](); }
	}
	raiz.querySelectorAll('[data-tab]').forEach(function (b) { b.addEventListener('click', function () { irA(b.dataset.tab); }); });
	window.addEventListener('beforeprint', function () { Object.keys(build).forEach(function (k) { if (!hechos[k]) { hechos[k] = true; build[k](); } }); });
	irA('resumen');
})();
