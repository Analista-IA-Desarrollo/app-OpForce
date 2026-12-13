/*
 * Gestión Financiera · Cartera — lógica del dashboard en el navegador.
 * Traducción de Scripts.html del «Dashboard Cartera» (Apps Script): mismas reglas de riesgo (gEst / gEstF),
 * filtros, semáforo y recomendaciones. Los estados de pago se guardan en el servidor (antes google.script.run).
 */
(function () {
	'use strict';
	var CFG = window.CARTERA;
	var raiz = document.getElementById('cr');
	if (!CFG || !raiz) return;

	var D = CFG.datos, SUMMARY = D.summary, DETAIL = D.detail, NC_DETAIL = D.ncDetail, KPI = D.kpis;
	var OBS = Object.assign({}, CFG.estados.F || {}), OBSN = Object.assign({}, CFG.estados.NC || {});
	var $ = function (s) { return raiz.querySelector(s); };
	var css = getComputedStyle(raiz);
	var V = function (n) { return css.getPropertyValue(n).trim(); };
	var COL = { sv: V('--cr-sv'), d030: V('--cr-030'), d3160: V('--cr-3160'), d6190: V('--cr-6190'), d91: V('--cr-91'), d120: V('--cr-120'), nc: V('--cr-nc') };
	var AGE_LBL = ['Sin vencer', '0-30', '31-60', '61-90', '91-120', '>120'];
	var AGE_COL = [COL.sv, COL.d030, COL.d3160, COL.d6190, COL.d91, COL.d120];
	var NIVEL = { CRITICO: 'Crítico', URGENTE: 'Urgente', ALTO: 'Alto', GESTION: 'Gestión', ALDIA: 'Al día', NORMAL: 'Normal', NC: 'NC' };
	var ACC = {
		CRITICO: 'Cobro jurídico. Escalar a gerencia. Bloquear.', URGENTE: 'Llamada hoy + carta formal. Acuerdo esta semana.',
		ALTO: 'Estado de cuenta + recordatorio.', GESTION: 'Email preventivo. Confirmar fecha.', ALDIA: 'Mantener seguimiento.', NORMAL: 'Estado de cuenta mensual.'
	};
	var EST_F = { PENDIENTE: 'Pendiente', PAGADO: 'Pagado', PARCIAL: 'Pago parcial', NC: 'NC aplicada' };
	var EST_N = { PENDIENTE: 'Pendiente', DESCONTADO: 'Descontada', PARCIAL: 'Desc. parcial', ANULADO: 'Anulada' };

	/* ---------- Formatos (fM, fC, cmp, cn) ---------- */
	function fM(v) { if (!v) return '-'; return (v < 0 ? '-' : '') + '$' + Math.round(Math.abs(v) / 1e6).toLocaleString('es-CO') + 'M'; }
	function fC(v) { if (!v) return '-'; return (v < 0 ? '-$' : '$') + Math.abs(Math.round(v)).toLocaleString('es-CO'); }
	function p1(v) { return (Math.round(v * 10) / 10).toLocaleString('es-CO', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + '%'; }
	function cmp(s, n) { return s && s.length > n ? s.substring(0, n) + '…' : s || ''; }
	function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
	function est(e) { return '<span class="cr-est cr-est--' + e + '">' + (NIVEL[e] || e) + '</span>'; }
	function url(t, cod) { return CFG.rutas[t].replace('__C__', encodeURIComponent(cod)) + '?corte=' + CFG.corte; }

	/* ---------- Reglas de riesgo ---------- */
	function gEst(r) {
		if ((r[8] + r[9]) > 0 || r[7] > 0) return 'CRITICO';
		if (r[10] >= 80 || r[6] > 0) return 'URGENTE';
		if (r[10] >= 50) return 'ALTO';
		if (r[10] >= 10) return 'GESTION';
		if (r[10] === 0) return 'ALDIA';
		return 'NORMAL';
	}
	function gEstF(d) {
		if (d[6] < 0) return 'NC';
		if (d[11] > 0 || d[12] > 0) return 'CRITICO';
		if (d[10] > 0) return 'URGENTE';
		if (d[9] > 0) return 'ALTO';
		if (d[8] > 0) return 'GESTION';
		return 'ALDIA';
	}
	function ncTipo(c) {
		c = (c || '').toUpperCase();
		if (c.indexOf('RETEIVA') >= 0 || c.indexOf('RETE IVA') >= 0) return 'Rte IVA';
		if (c.indexOf('RETEICA') >= 0 || c.indexOf('RETE ICA') >= 0) return 'Rte ICA';
		if (c.indexOf('MAYOR VALOR') >= 0) return 'Mayor valor';
		if (c.indexOf('DESC') >= 0) return 'Descuento';
		return 'Otro';
	}
	function llave(d) { return d[2] || (d[0] + '_' + d[4]); }
	function gO(d) { return OBS[llave(d)] || { estado: 'PENDIENTE', observacion: '' }; }
	function gN(d) { return OBSN[llave(d)] || { estado: 'PENDIENTE', observacion: '' }; }

	/* ---------- Gráficas ---------- */
	var graficas = {};
	function grafica(id, cfg) {
		var cv = document.getElementById(id); if (!cv || typeof Chart === 'undefined') return null;
		cfg.options = cfg.options || {}; cfg.options.plugins = cfg.options.plugins || {};
		cfg.options.plugins.datalabels = { display: false };
		cfg.options.responsive = true; cfg.options.maintainAspectRatio = false;
		if (graficas[id]) graficas[id].destroy();
		graficas[id] = new Chart(cv, cfg); return graficas[id];
	}
	if (typeof Chart !== 'undefined') {
		Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
		Chart.defaults.color = V('--muted') || '#4F5E64';
		Chart.defaults.borderColor = V('--border') || '#E1E7E9';
	}
	function barras(lbl, val, col) {
		return {
			type: 'bar', data: { labels: lbl, datasets: [{ data: val, backgroundColor: col, borderWidth: 0, borderRadius: 6 }] },
			options: { plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return '$' + c.raw.toLocaleString('es-CO') + 'M'; } } } },
				scales: { x: { grid: { display: false } }, y: { ticks: { callback: function (v) { return '$' + v + 'M'; } } } } }
		};
	}
	function torta(tipo, lbl, val, col) {
		return { type: tipo, data: { labels: lbl, datasets: [{ data: val, backgroundColor: col, borderWidth: 2, borderColor: V('--surface') || '#fff' }] },
			options: { cutout: tipo === 'doughnut' ? '58%' : 0, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 10 } } } } };
	}
	function kpi(color, titulo, valor, sub) {
		return '<div class="cr-kpi" style="--k:' + color + '"><small>' + titulo + '</small><strong>' + valor + '</strong><span>' + sub + '</span></div>';
	}

	/* ---------- Pestañas ---------- */
	var iniciadas = {};
	var INIT = { resumen: initResumen, antiguedad: initAnt, clientes: function () { filtC(); }, estados: initEstados, facturas: initFacturas, nc: initNC, gestion: initGestion, indicadores: initInd };
	function irA(id) {
		raiz.querySelectorAll('[data-tab]').forEach(function (b) { b.setAttribute('aria-selected', b.dataset.tab === id ? 'true' : 'false'); });
		raiz.querySelectorAll('.cr-panel').forEach(function (p) { p.hidden = p.id !== 'crp-' + id; });
		if (!iniciadas[id]) { iniciadas[id] = true; INIT[id](); }
		try { history.replaceState(null, '', '#' + id); } catch (e) {}
	}
	raiz.querySelectorAll('[data-tab]').forEach(function (b) {
		b.addEventListener('click', function () { irA(b.dataset.tab); });
		b.addEventListener('keydown', function (ev) {
			if (ev.key !== 'ArrowRight' && ev.key !== 'ArrowLeft') return;
			var t = Array.prototype.slice.call(raiz.querySelectorAll('[data-tab]')), i = t.indexOf(b);
			var n = t[(i + (ev.key === 'ArrowRight' ? 1 : t.length - 1)) % t.length]; n.focus(); irA(n.dataset.tab);
		});
	});

	/* ---------- Cabecera (pintarTopbar) ---------- */
	$('[data-chips]').innerHTML =
		'<span class="cr-chip">Cartera <b>$' + KPI.BRUT_M.toLocaleString('es-CO') + 'M</b></span>' +
		'<span class="cr-chip">Corriente <b>' + p1(KPI.pctSinVencer) + '</b></span>' +
		'<span class="cr-chip">Vencido <b>' + p1(KPI.pctVencido) + '</b></span>' +
		'<span class="cr-chip">Notas crédito <b>$' + KPI.NC_M.toLocaleString('es-CO') + 'M</b></span>' +
		'<span class="cr-chip">Generado <b>' + esc(KPI.fechaGeneracion) + '</b></span>';

	/* ---------- Resumen (pintarKpisResumen + initResumen) ---------- */
	function initResumen() {
		$('[data-kpis-resumen]').innerHTML = [
			kpi(COL.d030, 'Cartera bruta', '$' + KPI.BRUT_M.toLocaleString('es-CO') + 'M', KPI.numDocs + ' documentos'),
			kpi(COL.nc, 'Notas crédito', '$' + KPI.NC_M.toLocaleString('es-CO') + 'M', KPI.ncCount + ' NC · ' + KPI.ncClientes + ' clientes'),
			kpi('var(--text)', 'Cartera neta', '$' + KPI.NETA_M.toLocaleString('es-CO') + 'M', 'Bruta menos NC'),
			kpi(COL.sv, 'Sin vencer', '$' + KPI.SV_M.toLocaleString('es-CO') + 'M', p1(KPI.pctSinVencer) + ' del total'),
			kpi(COL.d3160, 'Total vencido', '$' + KPI.VENC_M.toLocaleString('es-CO') + 'M', p1(KPI.pctVencido) + ' del total'),
			kpi(COL.d91, 'Crítico >90 días', '$' + KPI.NC90_M.toLocaleString('es-CO') + 'M', 'Saldo en 91-120 y >120'),
			kpi(COL.d6190, 'DSO estimado', '~' + KPI.dso + ' días', 'Meta del sector: ' + KPI.dsoMeta + ' días'),
			kpi('var(--muted)', 'Clientes activos', String(KPI.numClientes), KPI.ncClientes + ' con NC')
		].join('');
		$('[data-aviso-nc]').innerHTML = '<i class="fas fa-file-invoice" aria-hidden="true"></i><div><b>Notas crédito pendientes: $' + KPI.NC_M + 'M · ' + KPI.ncCount + ' registros en ' + KPI.ncClientes + ' clientes.</b><p>Crúzalas contra las facturas antes de enviar estados de cuenta.</p></div>';
		grafica('cBar1', barras(AGE_LBL, KPI.AGE_VAL, AGE_COL));
		grafica('cDonut', Object.assign(torta('doughnut', ['Sin vencer', '0-30', '31-60', '61-90', '>90', 'NC'], [KPI.AGE_VAL[0], KPI.AGE_VAL[1], KPI.AGE_VAL[2], KPI.AGE_VAL[3], KPI.NC90_M, KPI.NC_M], [COL.sv, COL.d030, COL.d3160, COL.d6190, COL.d91, COL.nc]), {}));
		graficas.cDonut.options.plugins.tooltip = { callbacks: { label: function (c) { return c.label + ': $' + c.raw + 'M (' + (KPI.BRUT_M ? (c.raw / KPI.BRUT_M * 100).toFixed(1) : 0) + '%)'; } } };
		graficas.cDonut.update();
		var t10 = SUMMARY.slice(0, 10);
		grafica('cTop10', {
			type: 'bar',
			data: { labels: t10.map(function (r) { return cmp(r[1], 22); }), datasets: [
				{ label: 'Sin vencer', data: t10.map(function (r) { return Math.round(r[3] / 1e6); }), backgroundColor: COL.sv, borderRadius: 3 },
				{ label: 'Vencido', data: t10.map(function (r) { return Math.round(r[4] / 1e6); }), backgroundColor: COL.d91, borderRadius: 3 }] },
			options: { indexAxis: 'y', plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } }, tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': $' + c.raw.toLocaleString('es-CO') + 'M'; } } } },
				scales: { x: { stacked: true, ticks: { callback: function (v) { return '$' + v + 'M'; } } }, y: { stacked: true, grid: { display: false } } } }
		});
		$('[data-riesgo]').innerHTML = SUMMARY.slice(0, 12).map(function (r) {
			var pct = r[10], col = pct >= 80 ? COL.d91 : pct >= 50 ? COL.d6190 : pct >= 30 ? COL.d3160 : COL.sv;
			return '<div class="cr-riesgo__fila"><div><span>' + esc(cmp(r[1], 38)) + '</span><b style="color:' + col + '">' + pct + '%</b></div><div class="cr-barra"><i style="width:' + Math.min(pct, 100) + '%;background:' + col + '"></i></div></div>';
		}).join('');
	}

	/* ---------- Antigüedad (initAnt) ---------- */
	function initAnt() {
		$('[data-kpis-ant]').innerHTML = [
			[COL.sv, 'Sin vencer', KPI.SV_M, KPI.pctSinVencer], [COL.d030, '0-30 días', KPI.D030_M, KPI.pct030], [COL.d3160, '31-60 días', KPI.D3160_M, KPI.pct3160],
			[COL.d6190, '61-90 días', KPI.D6190_M, KPI.pct6190], [COL.d91, '91-120 días', KPI.D91120_M, KPI.pct91120], [COL.d120, 'Más de 120 días', KPI.MAS120_M, KPI.pctMas120]
		].map(function (c) { return kpi(c[0], c[1], '$' + c[2].toLocaleString('es-CO') + 'M', p1(c[3])); }).join('');
		grafica('cBar2', barras(AGE_LBL, KPI.AGE_VAL, AGE_COL));
		grafica('cPieV', torta('pie', AGE_LBL.slice(1), KPI.AGE_VAL.slice(1), AGE_COL.slice(1)));
		$('[data-tb-ant]').innerHTML = SUMMARY.map(function (r) {
			var e = gEst(r);
			return '<tr><td class="cli" title="' + esc(r[1]) + '">' + esc(r[1]) + '</td><td class="r">' + fM(r[2]) + '</td><td class="r pos">' + fM(r[3]) + '</td><td class="r">' + fM(r[5]) + '</td><td class="r">' + fM(r[6]) + '</td><td class="r">' + fM(r[7]) + '</td><td class="r">' + fM(r[8]) + '</td><td class="r">' + fM(r[9]) + '</td><td class="r nc">' + (r[12] > 0 ? '-' + fM(r[12]) : '-') + '</td><td class="c"><b>' + r[10] + '%</b></td><td class="c">' + est(e) + '</td></tr>';
		}).join('');
	}

	/* ---------- Por cliente (filtC + renderC) ---------- */
	var curFC = 'all';
	raiz.querySelectorAll('[data-filtro-c] button').forEach(function (b) {
		b.addEventListener('click', function () {
			curFC = b.dataset.f;
			raiz.querySelectorAll('[data-filtro-c] button').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
			filtC();
		});
	});
	var bTodos = raiz.querySelector('[data-filtro-c] [data-f="all"]'); if (bTodos) bTodos.textContent = 'Todos (' + KPI.numClientes + ')';
	$('[data-q-c]').addEventListener('input', function () { filtC(); });
	function filtC() {
		var q = $('[data-q-c]').value.toLowerCase();
		var fl = SUMMARY.filter(function (r) {
			var e = gEst(r);
			var mf = curFC === 'all' ? true : curFC === 'aldia' ? e === 'ALDIA'
				: curFC === 'v030' ? (r[5] > 0 && r[6] === 0 && r[7] === 0 && r[8] === 0 && r[9] === 0)
				: curFC === 'v3160' ? r[6] > 0 : curFC === 'v6190' ? r[7] > 0 : curFC === 'critico' ? e === 'CRITICO' : curFC === 'connc' ? r[12] > 0 : true;
			return mf && (!q || r[1].toLowerCase().indexOf(q) >= 0 || r[0].toLowerCase().indexOf(q) >= 0);
		});
		var tot = [0, 0, 0, 0, 0, 0, 0, 0];
		$('[data-tb-c]').innerHTML = fl.map(function (r, i) {
			var m90 = r[8] + r[9];
			[r[2], r[3], r[4], r[5], r[6], r[7], m90, r[12]].forEach(function (v, k) { tot[k] += v; });
			var acc = '<span class="cr-mini"><a href="' + url('excel', r[0]) + '" title="Estado de cuenta en Excel" aria-label="Excel de ' + esc(r[1]) + '"><i class="fas fa-file-excel"></i></a><a href="' + url('pdf', r[0]) + '" title="Estado de cuenta en PDF" aria-label="PDF de ' + esc(r[1]) + '"><i class="fas fa-file-pdf"></i></a>' +
				(CFG.puede ? '<button type="button" data-enviar="' + esc(r[0]) + '" title="Enviar por correo" aria-label="Enviar estado de cuenta de ' + esc(r[1]) + '"><i class="fas fa-paper-plane"></i></button>' : '') + '</span>';
			return '<tr><td>' + (i + 1) + '</td><td>' + esc(r[0]) + '</td><td class="cli" title="' + esc(r[1]) + '">' + esc(r[1]) + '</td><td class="r"><b>' + fM(r[2]) + '</b></td><td class="r pos">' + fM(r[3]) + '</td><td class="r ' + (r[4] > 0 ? 'neg' : '') + '">' + fM(r[4]) + '</td><td class="r">' + fM(r[5]) + '</td><td class="r">' + fM(r[6]) + '</td><td class="r">' + fM(r[7]) + '</td><td class="r">' + fM(m90) + '</td><td class="r nc">' + (r[12] > 0 ? '-' + fM(r[12]) : '-') + '</td><td class="c"><b>' + r[10] + '%</b></td><td class="c">' + est(gEst(r)) + '</td><td class="c">' + r[11] + '</td><td class="c">' + acc + '</td></tr>';
		}).join('') || '<tr><td colspan="15" class="c" style="padding:28px;color:var(--muted)">Ningún cliente coincide. Prueba con otra palabra o quita el filtro.</td></tr>';
		$('[data-tf-c]').innerHTML = fl.length ? '<tr><td colspan="3">Total (' + fl.length + ')</td><td class="r">' + fM(tot[0]) + '</td><td class="r">' + fM(tot[1]) + '</td><td class="r">' + fM(tot[2]) + '</td><td class="r">' + fM(tot[3]) + '</td><td class="r">' + fM(tot[4]) + '</td><td class="r">' + fM(tot[5]) + '</td><td class="r">' + fM(tot[6]) + '</td><td class="r">' + (tot[7] ? '-' + fM(tot[7]) : '-') + '</td><td colspan="4"></td></tr>' : '';
		$('[data-cnt-c]').textContent = fl.length + ' de ' + SUMMARY.length + ' clientes';
	}


	/* ---------- Estados de cuenta (ecData + renderEC de «CLIENTES PT CARTERA») ---------- */
	function diasVencidosHoy(iso) {
		if (!iso) return 0;
		var p = iso.split('-'), v = new Date(+p[0], +p[1] - 1, +p[2]), hoy = new Date(); hoy.setHours(0, 0, 0, 0);
		var n = Math.round((hoy - v) / 86400000); return n > 0 ? n : 0;
	}
	function ecData() {
		var by = {};
		DETAIL.forEach(function (d) {
			var c = by[d[0]] || (by[d[0]] = { cod: d[0], nom: d[1], nV: 0, vencida: 0, porVencer: 0, nc: 0, maxD: 0, pond: 0 });
			if (d[6] > 0) { var n = diasVencidosHoy(d[5]); if (n > 0) { c.nV++; c.vencida += d[6]; c.pond += n * d[6]; if (n > c.maxD) c.maxD = n; } else c.porVencer += d[6]; }
			else c.nc += d[6];
		});
		return Object.keys(by).map(function (k) { return by[k]; }).filter(function (c) { return c.nV > 0; });
	}
	function initEstados() {
		$('[data-q-ec]').addEventListener('input', renderEC);
		$('[data-sel-mora]').addEventListener('change', renderEC);
		renderEC();
	}
	function renderEC() {
		var all = ecData(), q = $('[data-q-ec]').value.toLowerCase(), f = $('[data-sel-mora]').value;
		var lista = all.filter(function (c) {
			var mr = !f || (f === '30' && c.maxD <= 30) || (f === '60' && c.maxD > 30 && c.maxD <= 60) || (f === '90' && c.maxD > 60 && c.maxD <= 90) || (f === '91' && c.maxD > 90);
			return mr && (!q || c.nom.toLowerCase().indexOf(q) >= 0 || c.cod.toLowerCase().indexOf(q) >= 0);
		}).sort(function (a, b) { return b.vencida - a.vencida; });
		var tV = all.reduce(function (x, c) { return x + c.vencida; }, 0), nF = all.reduce(function (x, c) { return x + c.nV; }, 0);
		var pond = all.reduce(function (x, c) { return x + c.pond; }, 0), crit = all.filter(function (c) { return c.maxD > 90; }).length;
		$('[data-kpis-ec]').innerHTML = kpi(COL.d91, 'Clientes con cartera vencida', String(all.length), 'de ' + KPI.numClientes + ' clientes') +
			kpi(COL.d6190, 'Cartera vencida real', fM(tV), nF + ' facturas vencidas') +
			kpi(COL.d3160, 'Mora promedio ponderada', (tV > 0 ? Math.round(pond / tV) : 0) + ' días', 'ponderada por valor') +
			kpi(COL.d120, 'Con mora de más de 90 días', String(crit), 'clientes');
		var sV = 0, sP = 0, sN = 0, sT = 0;
		$('[data-tb-ec]').innerHTML = lista.map(function (c, i) {
			var tot = c.vencida + c.porVencer + c.nc; sV += c.vencida; sP += c.porVencer; sN += c.nc; sT += tot;
			var e = c.maxD > 90 ? 'CRITICO' : c.maxD > 60 ? 'URGENTE' : c.maxD > 30 ? 'ALTO' : 'GESTION';
			var t = c.maxD > 90 ? 'Más de 90 días' : c.maxD > 60 ? '61-90 días' : c.maxD > 30 ? '31-60 días' : '1-30 días';
			var acc = '<span class="cr-mini"><a href="' + url('pdf', c.cod) + '" title="Estado de cuenta en PDF" aria-label="PDF de ' + esc(c.nom) + '"><i class="fas fa-file-pdf"></i></a><a href="' + url('excel', c.cod) + '" title="Estado de cuenta en Excel" aria-label="Excel de ' + esc(c.nom) + '"><i class="fas fa-file-excel"></i></a>' +
				(CFG.puede ? '<button type="button" data-enviar="' + esc(c.cod) + '" title="Enviar por correo" aria-label="Enviar estado de cuenta de ' + esc(c.nom) + '"><i class="fas fa-paper-plane"></i></button>' : '') + '</span>';
			return '<tr><td>' + (i + 1) + '</td><td class="cli" title="' + esc(c.nom) + '">' + esc(c.nom) + '</td><td>' + esc(c.cod) + '</td><td class="c">' + c.nV + '</td><td class="c"><b class="' + (c.maxD > 60 ? 'neg' : '') + '">' + c.maxD + ' d</b></td><td class="r neg">' + fC(c.vencida) + '</td><td class="r pos">' + (c.porVencer > 0 ? fC(c.porVencer) : '-') + '</td><td class="r nc">' + (c.nc < 0 ? fC(c.nc) : '-') + '</td><td class="r"><b>' + fC(tot) + '</b></td><td class="c"><span class="cr-est cr-est--' + e + '">' + t + '</span></td><td class="c">' + acc + '</td></tr>';
		}).join('') || '<tr><td colspan="11" class="c" style="padding:28px;color:var(--muted)">Ningún cliente con cartera vencida coincide.</td></tr>';
		$('[data-tf-ec]').innerHTML = lista.length ? '<tr><td colspan="5">Total (' + lista.length + ')</td><td class="r">' + fC(sV) + '</td><td class="r">' + fC(sP) + '</td><td class="r">' + (sN < 0 ? fC(sN) : '-') + '</td><td class="r">' + fC(sT) + '</td><td colspan="2"></td></tr>' : '';
		$('[data-cnt-ec]').textContent = lista.length + ' de ' + all.length + ' clientes con cartera vencida';
		var z = $('[data-zip]');
		z.href = CFG.rutas.zip + '?corte=' + CFG.corte + (f ? '&mora=' + f : '') + (q ? '&q=' + encodeURIComponent(q) : '');
		z.setAttribute('aria-disabled', lista.length ? 'false' : 'true'); z.style.pointerEvents = lista.length ? '' : 'none'; z.style.opacity = lista.length ? '' : '.5';
		z.innerHTML = '<i class="fas fa-file-zipper" aria-hidden="true"></i> Descargar ' + lista.length + ' PDF (ZIP)';
	}

	/* ---------- Facturas (filtF + renderF + updResObs) ---------- */
	function initFacturas() {
		var sel = $('[data-sel-cli]');
		SUMMARY.slice().sort(function (a, b) { return a[1].localeCompare(b[1]); }).forEach(function (r) {
			var o = document.createElement('option'); o.value = r[0]; o.textContent = r[1] + ' (' + r[0] + ')'; sel.appendChild(o);
		});
		['[data-sel-cli]', '[data-sel-est]', '[data-sel-tramo]'].forEach(function (s) { $(s).addEventListener('change', filtF); });
		$('[data-q-f]').addEventListener('input', filtF);
		filtF(); updResObs();
	}
	function filtF() {
		var cod = $('[data-sel-cli]').value, sp = $('[data-sel-est]').value, vt = $('[data-sel-tramo]').value, q = $('[data-q-f]').value.toLowerCase();
		var fl = DETAIL.filter(function (d) {
			var o = gO(d);
			var mv = !vt || (vt === 'sv' && d[7] > 0) || (vt === '030' && d[8] > 0) || (vt === '3160' && d[9] > 0) || (vt === '6190' && d[10] > 0) || (vt === 'crit' && (d[11] > 0 || d[12] > 0));
			return (!cod || d[0] === cod) && (!sp || (o.estado || 'PENDIENTE') === sp) && mv && (!q || (d[2] || '').toLowerCase().indexOf(q) >= 0 || d[1].toLowerCase().indexOf(q) >= 0);
		});
		var ci = $('[data-ci]');
		var sr = cod ? SUMMARY.find(function (r) { return r[0] === cod; }) : null;
		ci.hidden = !sr;
		if (sr) ci.innerHTML = '<span class="cr-chip"><b>' + esc(sr[1]) + '</b></span><span class="cr-chip">Total <b>' + fC(sr[2]) + '</b></span><span class="cr-chip">Sin vencer <b>' + fC(sr[3]) + '</b></span><span class="cr-chip">Vencido <b>' + fC(sr[4]) + '</b></span><span class="cr-chip">NC <b>' + (sr[12] > 0 ? '-' + fC(sr[12]) : '-') + '</b></span>' +
			'<span class="cr-mini" style="display:inline-flex;gap:6px"><a class="px-btn px-btn--secundario" style="height:32px" href="' + url('excel', sr[0]) + '">Excel</a><a class="px-btn px-btn--secundario" style="height:32px" href="' + url('pdf', sr[0]) + '">PDF</a>' + (CFG.puede ? '<button type="button" class="px-btn px-btn--primario" style="height:32px" data-enviar="' + esc(sr[0]) + '">Enviar por correo</button>' : '') + '</span>';
		var MAX = 600, tot = 0;
		var tb = $('[data-tb-f]'); tb.innerHTML = '';
		fl.slice(0, MAX).forEach(function (d, i) {
			var o = gO(d), e = gEstF(d), tr = document.createElement('tr');
			tot += d[6];
			tr.innerHTML = '<td>' + (i + 1) + '</td><td class="cli" title="' + esc(d[1]) + '">' + esc(cmp(d[1], 28)) + '</td><td><b>' + esc(d[2] || '-') + '</b></td><td>' + esc(d[3]) + '</td><td class="c">' + (d[4] || '-') + '</td><td class="c">' + (d[5] || '-') + '</td><td class="r ' + (d[6] < 0 ? 'nc' : '') + '"><b>' + fC(d[6]) + '</b></td><td class="r pos">' + fC(d[7]) + '</td><td class="r">' + fC(d[8]) + '</td><td class="r">' + fC(d[9]) + '</td><td class="r">' + fC(d[10]) + '</td><td class="r">' + fC(d[11] + d[12]) + '</td><td data-c-est></td><td data-c-obs></td><td class="c">' + est(e) + '</td>';
			var tdE = tr.querySelector('[data-c-est]'), tdO = tr.querySelector('[data-c-obs]');
			if (CFG.puede) {
				var s = document.createElement('select'); s.setAttribute('aria-label', 'Estado de pago de ' + (d[2] || 'documento'));
				Object.keys(EST_F).forEach(function (k) { var op = document.createElement('option'); op.value = k; op.textContent = EST_F[k]; if ((o.estado || 'PENDIENTE') === k) op.selected = true; s.appendChild(op); });
				s.addEventListener('change', function () { guardar('F', d, 'estado', s.value, tdE); });
				tdE.appendChild(s);
				var inp = document.createElement('input'); inp.type = 'text'; inp.value = o.observacion || ''; inp.placeholder = 'Escribe una observación'; inp.setAttribute('aria-label', 'Observación de ' + (d[2] || 'documento'));
				inp.addEventListener('input', function () { guardar('F', d, 'observacion', inp.value, tdO); });
				tdO.appendChild(inp);
			} else {
				tdE.textContent = EST_F[o.estado || 'PENDIENTE']; tdO.textContent = o.observacion || '';
			}
			if (o.por) tdO.title = 'Último cambio: ' + o.por + ' · ' + (o.fecha || '');
			tb.appendChild(tr);
		});
		if (!fl.length) tb.innerHTML = '<tr><td colspan="15" class="c" style="padding:28px;color:var(--muted)">Ningún documento coincide con esos filtros.</td></tr>';
		$('[data-tf-f]').innerHTML = fl.length ? '<tr><td colspan="6">Total ' + (fl.length > MAX ? '(primeros ' + MAX + ')' : '') + '</td><td class="r">' + fC(tot) + '</td><td colspan="8"></td></tr>' : '';
		$('[data-cnt-f]').textContent = fl.length + ' documentos' + (fl.length > MAX ? ' · se muestran los primeros ' + MAX + '; elige un cliente para ver todos' : '');
	}
	function updResObs() {
		var c = { PAGADO: 0, PARCIAL: 0, NC: 0, PENDIENTE: 0 };
		Object.keys(OBS).forEach(function (k) { var v = OBS[k].estado || 'PENDIENTE'; c[v in c ? v : 'PENDIENTE']++; });
		var t = c.PAGADO + c.PARCIAL + c.NC + c.PENDIENTE;
		$('[data-res-obs]').innerHTML = t ? '<span class="cr-chip">Gestión registrada:</span><span class="cr-chip">Pagados <b>' + c.PAGADO + '</b></span><span class="cr-chip">Parcial <b>' + c.PARCIAL + '</b></span><span class="cr-chip">NC <b>' + c.NC + '</b></span><span class="cr-chip">Pendientes <b>' + c.PENDIENTE + '</b></span>' : '';
	}

	/* ---------- Guardar estado (sO / sN) ---------- */
	var esperas = {};
	function guardar(tipo, d, campo, valor, celda) {
		var mapa = tipo === 'NC' ? OBSN : OBS, k = llave(d);
		if (!mapa[k]) mapa[k] = { estado: 'PENDIENTE', observacion: '' };
		mapa[k][campo] = valor;
		if (tipo === 'NC') updKpisNC(); else updResObs();
		var enviar = function () {
			var cuerpo = new FormData();
			cuerpo.append('tipo', tipo); cuerpo.append('empresa', CFG.empresa); cuerpo.append('referencia', k); cuerpo.append('codigo', d[0]);
			cuerpo.append('estado', mapa[k].estado || 'PENDIENTE'); cuerpo.append('observacion', mapa[k].observacion || '');
			fetch(CFG.rutas.estado, { method: 'POST', body: cuerpo, headers: { 'X-CSRF-TOKEN': CFG.csrf, 'Accept': 'application/json' }, credentials: 'same-origin' })
				.then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
				.then(function (j) { mapa[k].por = j.por; mapa[k].fecha = j.fecha; celda.classList.add('guardado'); celda.title = 'Guardado · ' + (j.por || '') + ' · ' + j.fecha; setTimeout(function () { celda.classList.remove('guardado'); }, 1500); })
				.catch(function () { celda.title = 'No se pudo guardar. Revisa la conexión e inténtalo de nuevo.'; celda.style.boxShadow = 'inset 3px 0 0 ' + COL.d91; });
		};
		clearTimeout(esperas[tipo + k]);
		if (campo === 'estado') enviar(); else esperas[tipo + k] = setTimeout(enviar, 700);
	}

	/* ---------- Notas crédito (renderNC, updKpisNC, initNCChart) ---------- */
	function initNC() {
		$('[data-aviso-nc2]').innerHTML = '<i class="fas fa-triangle-exclamation" aria-hidden="true"></i><div><b>Total notas crédito: $' + KPI.NC_M + 'M · ' + KPI.ncCount + ' registros en ' + KPI.ncClientes + ' clientes.</b><p>' + (CFG.puede ? 'Marca cada NC con su estado y registra observaciones.' : 'Estado de cada NC registrado por el equipo de cartera.') + '</p></div>';
		$('[data-q-nc]').addEventListener('input', renderNC);
		$('[data-sel-enc]').addEventListener('change', renderNC);
		updKpisNC(); renderNC();
		var por = {};
		NC_DETAIL.forEach(function (x) { por[x[1]] = (por[x[1]] || 0) + Math.abs(x[6]); });
		var top = Object.keys(por).map(function (k) { return [k, por[k]]; }).sort(function (a, b) { return b[1] - a[1]; }).slice(0, 15);
		grafica('cBarNC', barras(top.map(function (t) { return cmp(t[0], 18); }), top.map(function (t) { return Math.round(t[1] / 1e6 * 10) / 10; }), COL.nc));
	}
	function updKpisNC() {
		var c = { PENDIENTE: 0, DESCONTADO: 0, PARCIAL: 0, ANULADO: 0 };
		NC_DETAIL.forEach(function (x) { var s = gN(x).estado || 'PENDIENTE'; c[s in c ? s : 'PENDIENTE']++; });
		var el = $('[data-kpis-nc]'); if (!el) return;
		el.innerHTML = kpi(COL.d91, 'Pendientes', String(c.PENDIENTE), 'por descontar') + kpi(COL.nc, 'Descontadas', String(c.DESCONTADO), 'aplicadas') + kpi(COL.d3160, 'Desc. parcial', String(c.PARCIAL), 'aplicadas en parte') + kpi('var(--muted)', 'Anuladas', String(c.ANULADO), 'sin efecto');
	}
	function renderNC() {
		var q = $('[data-q-nc]').value.toLowerCase(), fe = $('[data-sel-enc]').value, tot = 0;
		var fl = NC_DETAIL.filter(function (d) {
			var o = gN(d);
			return (!q || d[1].toLowerCase().indexOf(q) >= 0 || (d[2] || '').toLowerCase().indexOf(q) >= 0) && (!fe || (o.estado || 'PENDIENTE') === fe);
		});
		var tb = $('[data-tb-nc]'); tb.innerHTML = '';
		fl.forEach(function (d, i) {
			var o = gN(d), tr = document.createElement('tr');
			tot += d[6];
			tr.innerHTML = '<td>' + (i + 1) + '</td><td class="cli" title="' + esc(d[1]) + '">' + esc(cmp(d[1], 28)) + '</td><td><b>' + esc(d[2] || '-') + '</b></td><td>' + esc(d[3]) + '</td><td class="c">' + (d[4] || '-') + '</td><td class="c">' + (d[5] || '-') + '</td><td class="r nc"><b>' + fC(d[6]) + '</b></td><td class="c">' + ncTipo(d[7]) + '</td><td data-c-est></td><td data-c-obs></td><td title="' + esc(d[7]) + '">' + esc(cmp((d[7] || '').replace(/\s+/g, ' '), 50)) + '</td>';
			var tdE = tr.querySelector('[data-c-est]'), tdO = tr.querySelector('[data-c-obs]');
			// Una NC se guarda con la misma llave que en el detalle completo (DETAIL usa la misma referencia).
			var dd = [d[0], d[1], d[2], d[3], d[4], d[5], d[6]];
			if (CFG.puede) {
				var s = document.createElement('select'); s.setAttribute('aria-label', 'Estado del descuento de ' + (d[2] || 'NC'));
				Object.keys(EST_N).forEach(function (k) { var op = document.createElement('option'); op.value = k; op.textContent = EST_N[k]; if ((o.estado || 'PENDIENTE') === k) op.selected = true; s.appendChild(op); });
				s.addEventListener('change', function () { guardar('NC', dd, 'estado', s.value, tdE); });
				tdE.appendChild(s);
				var inp = document.createElement('input'); inp.type = 'text'; inp.value = o.observacion || ''; inp.placeholder = 'Escribe una observación'; inp.setAttribute('aria-label', 'Observación de ' + (d[2] || 'NC'));
				inp.addEventListener('input', function () { guardar('NC', dd, 'observacion', inp.value, tdO); });
				tdO.appendChild(inp);
			} else { tdE.textContent = EST_N[o.estado || 'PENDIENTE']; tdO.textContent = o.observacion || ''; }
			tb.appendChild(tr);
		});
		if (!fl.length) tb.innerHTML = '<tr><td colspan="11" class="c" style="padding:28px;color:var(--muted)">Ninguna nota crédito coincide.</td></tr>';
		$('[data-tf-nc]').innerHTML = fl.length ? '<tr><td colspan="6">Total</td><td class="r">' + fC(tot) + '</td><td colspan="4"></td></tr>' : '';
		$('[data-cnt-nc]').textContent = fl.length + ' notas crédito';
	}

	/* ---------- Gestión de cobro (initGestion) ---------- */
	function initGestion() {
		var gs = SUMMARY.slice().sort(function (a, b) { return b[4] - a[4]; });
		var gC = 0, gA = 0, gG = 0, gOK = 0, mR = 0, n = [0, 0, 0, 0];
		$('[data-tb-g]').innerHTML = gs.map(function (r, i) {
			var e = gEst(r);
			if (e === 'CRITICO' || e === 'URGENTE') { gC++; mR += r[4]; n[0]++; } else if (e === 'ALTO') { gA++; n[1]++; } else if (e === 'GESTION') { gG++; n[2]++; } else { gOK++; n[3]++; }
			var m60 = r[7] + r[8] + r[9];
			return '<tr><td class="c"><b>' + (i + 1) + '</b></td><td class="c">' + est(e) + '</td><td class="cli" title="' + esc(r[1]) + '">' + esc(r[1]) + '</td><td class="r">' + fM(r[2]) + '</td><td class="r ' + (r[4] > 0 ? 'neg' : 'pos') + '">' + fM(r[4]) + '</td><td class="r ' + (m60 > 0 ? 'neg' : '') + '">' + fM(m60) + '</td><td class="r nc">' + (r[12] > 0 ? '-' + fM(r[12]) : '-') + '</td><td class="c"><b>' + r[10].toFixed(1) + '%</b></td><td style="white-space:normal;min-width:220px;color:var(--muted)">' + ACC[e] + '</td><td class="c">' + r[11] + '</td></tr>';
		}).join('');
		$('[data-kpis-gestion]').innerHTML = kpi(COL.d91, 'Acción inmediata', String(gC), 'Crítico + urgente') + kpi(COL.d3160, 'Seguimiento activo', String(gA), 'Riesgo alto') + kpi(COL.d030, 'Gestión preventiva', String(gG), 'En gestión') + kpi(COL.sv, 'Al día', String(gOK), 'Sin novedad');
		$('[data-gestion-res]').innerHTML = '<span class="cr-chip">Monto crítico/urgente <b>' + fM(mR) + '</b></span><span class="cr-chip">Clientes para gestionar hoy <b>' + gC + '</b></span>';
		grafica('cPieG', torta('pie', ['Crítico/urgente', 'Alto', 'Gestión', 'Al día'], n, [COL.d91, COL.d3160, COL.d030, COL.sv]));
	}

	/* ---------- Indicadores (pintarIndicadoresEstaticos + initInd) ---------- */
	function initInd() {
		var dsoMal = KPI.dso > KPI.dsoMeta;
		$('[data-ind]').innerHTML =
			'<div class="cr-card cr-ind"><h3>DSO</h3><strong style="color:' + (dsoMal ? COL.d91 : COL.sv) + '">' + KPI.dso + '</strong><small>días promedio de cobro (estimado)</small><div class="cr-barra" style="margin:10px 0 6px"><i style="width:' + Math.min(100, KPI.dsoMeta ? KPI.dso / KPI.dsoMeta * 50 : 0) + '%;background:' + (dsoMal ? COL.d91 : COL.sv) + '"></i></div><small>Meta: ' + KPI.dsoMeta + ' días' + (dsoMal ? ' · +' + Math.round((KPI.dso - KPI.dsoMeta) / KPI.dsoMeta * 100) + '%' : '') + '</small></div>' +
			'<div class="cr-card cr-ind"><h3>Eficiencia de cobro</h3><strong style="color:' + (KPI.pctSinVencer >= 75 ? COL.sv : COL.d6190) + '">' + p1(KPI.pctSinVencer) + '</strong><small>corriente / total</small><div class="cr-barra" style="margin:10px 0 6px"><i style="width:' + Math.min(100, KPI.pctSinVencer) + '%;background:' + (KPI.pctSinVencer >= 75 ? COL.sv : COL.d6190) + '"></i></div><small>Meta: más de 75 %</small></div>' +
			'<div class="cr-card cr-ind"><h3>Riesgo más de 60 días</h3><strong style="color:' + (KPI.pctRiesgo60 < 5 ? COL.sv : COL.d91) + '">' + p1(KPI.pctRiesgo60) + '</strong><small>vencido más de 60 días / total</small><div class="cr-barra" style="margin:10px 0 6px"><i style="width:' + Math.min(100, KPI.pctRiesgo60 * 10) + '%;background:' + (KPI.pctRiesgo60 < 5 ? COL.sv : COL.d91) + '"></i></div><small>Límite: menos de 5 %</small></div>';
		var fila = function (n, a, m, e) { return '<tr><td>' + n + '</td><td class="r"><b>' + a + '</b></td><td class="r" style="color:var(--muted)">' + m + '</td><td class="c">' + est(e === 'OK' ? 'ALDIA' : e === 'REVISAR' ? 'ALTO' : 'CRITICO').replace(/>[^<]+</, '>' + (e === 'OK' ? 'Bien' : e === 'REVISAR' ? 'Revisar' : 'Crítico') + '<') + '</td></tr>'; };
		$('[data-tb-sem]').innerHTML =
			fila('DSO', KPI.dso + ' días', KPI.dsoMeta + ' días', dsoMal ? 'CRITICO' : 'OK') +
			fila('% sin vencer', p1(KPI.pctSinVencer), 'más de 75 %', KPI.pctSinVencer >= 75 ? 'OK' : 'REVISAR') +
			fila('% vencido', p1(KPI.pctVencido), 'menos de 20 %', KPI.pctVencido < 20 ? 'OK' : 'CRITICO') +
			fila('% vencido más de 60 días', p1(KPI.pctRiesgo60), 'menos de 5 %', KPI.pctRiesgo60 < 5 ? 'OK' : 'CRITICO') +
			fila('NC / cartera', KPI.pctNc.toFixed(2).replace('.', ',') + '%', 'menos de 2 %', KPI.pctNc < 2 ? 'OK' : 'CRITICO') +
			fila('Clientes 100 % vencidos', KPI.clientes100PctVencido, '0', KPI.clientes100PctVencido === 0 ? 'OK' : 'CRITICO');
		var reco = function (c, t, x) { return '<div class="cr-reco"><b><i style="background:' + c + '"></i>' + t + '</b><p>' + x + '</p></div>'; };
		$('[data-recos]').innerHTML =
			reco(COL.d91, 'Acción inmediata', esc(KPI.topCriticosTexto)) +
			reco(COL.d6190, 'Esta semana', 'Gestionar $' + KPI.D6190_M + 'M en 61-90 días. Aplicar ' + KPI.ncCount + ' NC por $' + KPI.NC_M + 'M antes de enviar estados de cuenta.') +
			reco(COL.d3160, 'Este mes', 'Recuperar $' + KPI.D030_M + 'M vencidos de 0-30 días. Meta: bajar el vencido de ' + p1(KPI.pctVencido) + ' a menos de 25 % en 60 días.') +
			reco(COL.sv, 'Mejora continua', 'Reducir el DSO de ' + KPI.dso + ' a ' + KPI.dsoMeta + ' días con recordatorios automáticos. Provisionar el 100 % de la cartera de más de 120 días ($' + KPI.MAS120_M + 'M).');
		grafica('cBar3', barras(AGE_LBL, KPI.AGE_VAL, AGE_COL));
	}

	/* ---------- Enviar estado de cuenta por correo ---------- */
	var modal = $('[data-modal]'), form = $('[data-form-envio]'), codEnvio = null, focoPrevio = null;
	raiz.addEventListener('click', function (ev) {
		var b = ev.target.closest('[data-enviar]'); if (!b || !modal) return;
		codEnvio = b.dataset.enviar; focoPrevio = b;
		var r = SUMMARY.find(function (x) { return x[0] === codEnvio; });
		$('[data-envio-cli]').textContent = r ? r[1] + ' · total ' + fC(r[2]) + ' · vencido ' + fC(r[4]) : codEnvio;
		$('[data-envio-msg]').textContent = ''; $('[data-envio-msg]').className = 'cr-msg';
		modal.hidden = false; form.querySelector('[name=para]').focus();
	});
	function cerrar() { if (modal) { modal.hidden = true; if (focoPrevio) focoPrevio.focus(); } }
	if (modal) {
		modal.querySelector('[data-cerrar]').addEventListener('click', cerrar);
		modal.addEventListener('click', function (ev) { if (ev.target === modal) cerrar(); });
		modal.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') cerrar(); });
		form.addEventListener('submit', function (ev) {
			ev.preventDefault();
			var btn = form.querySelector('[data-mandar]'), msg = $('[data-envio-msg]');
			btn.disabled = true; btn.textContent = 'Enviando…'; msg.className = 'cr-msg'; msg.textContent = '';
			fetch(url('enviar', codEnvio), { method: 'POST', body: new FormData(form), headers: { 'X-CSRF-TOKEN': CFG.csrf, 'Accept': 'application/json' }, credentials: 'same-origin' })
				.then(function (r) { return r.json().then(function (j) { return { ok: r.ok && j.ok, j: j }; }); })
				.then(function (x) { msg.className = 'cr-msg ' + (x.ok ? 'cr-msg--ok' : 'cr-msg--bad'); msg.textContent = x.j.mensaje || (x.j.errors ? Object.values(x.j.errors)[0][0] : 'No se pudo enviar.'); if (x.ok) setTimeout(cerrar, 1800); })
				.catch(function () { msg.className = 'cr-msg cr-msg--bad'; msg.textContent = 'No se pudo enviar. Revisa la conexión.'; })
				.finally(function () { btn.disabled = false; btn.textContent = 'Enviar con PDF adjunto'; });
		});
	}

	var inicial = (location.hash || '').replace('#', '');
	irA(INIT[inicial] ? inicial : 'resumen');
})();
