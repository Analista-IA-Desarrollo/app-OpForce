/* Plataforma TI · Costos por caso: filtros, indicadores, gráficos (Chart.js de OpForce) y detalle, en el navegador.
   Fila: [id, idInterno, fecha, año, mes, cliente, técnico, tipo, estado, negocio, solicitante, descripción, horas, costo, compañía] */
(function () {
	'use strict';
	var root = document.querySelector('[data-pti-costos]'); if (!root) return;
	var datos = [];
	try { datos = JSON.parse(document.getElementById('pti-costos-datos').textContent) || []; } catch (e) { datos = []; }
	var MES = ['', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
	var urlCaso = root.getAttribute('data-caso');
	var sels = Array.prototype.slice.call(root.querySelectorAll('select[data-f]'));
	var graficos = {};

	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function num(n, d) { return Number(n || 0).toLocaleString('es-CO', { minimumFractionDigits: 0, maximumFractionDigits: d == null ? 1 : d }); }
	function plata(n) { return '$' + Math.round(n || 0).toLocaleString('es-CO'); }
	function semana(f) { var d = new Date(f + 'T00:00:00'), d0 = new Date(d.getFullYear(), 0, 1); return d.getFullYear() + '-S' + ('0' + Math.ceil(((d - d0) / 864e5 + d0.getDay() + 1) / 7)).slice(-2); }

	// opciones de los filtros a partir de los datos
	sels.forEach(function (s) {
		var i = +s.getAttribute('data-f'); if (i === 4) return;
		var vals = {}; datos.forEach(function (r) { if (r[i] !== '' && r[i] != null) vals[r[i]] = 1; });
		Object.keys(vals).sort(function (a, b) { return i === 3 ? b - a : a.localeCompare(b, 'es'); }).forEach(function (v) {
			var o = document.createElement('option'); o.value = v; o.textContent = v; s.appendChild(o);
		});
		s.addEventListener('change', pintar);
	});
	root.querySelector('select[data-f="4"]').addEventListener('change', pintar);

	function filtradas() {
		return datos.filter(function (r) { return sels.every(function (s) { return !s.value || String(r[+s.getAttribute('data-f')]) === s.value; }); });
	}
	function agrupar(rs, i) {
		var m = {}; rs.forEach(function (r) { var k = r[i]; m[k] = m[k] || { nm: k, h: 0, c: 0, n: 0 }; m[k].h += r[12]; m[k].c += r[13]; m[k].n++; });
		return Object.keys(m).map(function (k) { return m[k]; });
	}

	function cargarChart(cb) {
		if (typeof Chart !== 'undefined') return cb();
		if (!window.EG_CHART_SRC) return;
		var s = document.createElement('script'); s.src = window.EG_CHART_SRC; s.onload = cb; document.head.appendChild(s);
	}
	function color(i) { var p = ['#18509E', '#2FBF71', '#3E8EF7', '#E8457A', '#B8964A', '#7D6B9E', '#5B8A9A', '#F5A623', '#B98900', '#7FA6DB']; return p[i % p.length]; }
	function grafico(k, tipo, etiquetas, series, opc) {
		var c = root.querySelector('canvas[data-g="' + k + '"]'); if (!c || typeof Chart === 'undefined') return;
		if (graficos[k]) graficos[k].destroy();
		graficos[k] = new Chart(c, {
			type: tipo,
			data: { labels: etiquetas, datasets: series.map(function (s, i) { return { label: s.label, data: s.data, type: s.type, borderColor: s.color || color(i), backgroundColor: tipo === 'doughnut' ? etiquetas.map(function (_, j) { return color(j); }) : (s.color || color(i)), tension: .3, borderWidth: tipo === 'line' || s.type === 'line' ? 2 : 0, pointRadius: 2 }; }) },
			options: Object.assign({ responsive: true, maintainAspectRatio: false, plugins: { legend: { display: series.length > 1 || tipo === 'doughnut', position: 'bottom' } } }, opc || {})
		});
	}

	function pintar() {
		var rs = filtradas(), h = 0, c = 0;
		rs.forEach(function (r) { h += r[12]; c += r[13]; });
		var n = rs.length;
		root.querySelector('[data-k="n"]').textContent = num(n, 0);
		root.querySelector('[data-k="h"]').textContent = num(h);
		root.querySelector('[data-k="c"]').textContent = plata(c);
		root.querySelector('[data-k="cp"]').textContent = n ? plata(c / n) : '—';
		root.querySelector('[data-k="hp"]').textContent = n ? num(h / n, 2) : '—';

		// detalle (primeras 300 filas)
		var tb = root.querySelector('[data-tabla]');
		tb.innerHTML = rs.slice(0, 300).map(function (r) {
			var id = r[1] ? '<a href="' + esc(urlCaso.replace(/\/0$/, '/' + r[1])) + '">' + esc(r[0]) + '</a>' : esc(r[0]);
			return '<tr><td class="pti-cod">' + id + '</td><td style="white-space:nowrap">' + esc(r[2]) + '</td><td>' + esc(r[5]) + '</td><td>' + esc(r[6]) + '</td><td>' + esc(r[7]) + '</td><td>' + esc(r[8]) +
				'</td><td>' + esc(r[11]) + '</td><td style="text-align:right">' + num(r[12], 2) + '</td><td style="text-align:right">' + plata(r[13]) + '</td></tr>';
		}).join('') || '<tr><td colspan="9" class="pti-nota">Sin datos con estos filtros.</td></tr>';
		root.querySelector('[data-mas]').textContent = rs.length > 300 ? 'Se muestran 300 de ' + rs.length + ' filas; usa los filtros para acotar.' : '';

		cargarChart(function () {
			var sem = {}; rs.forEach(function (r) { var k = semana(r[2]); sem[k] = (sem[k] || 0) + r[13]; });
			var sk = Object.keys(sem).sort();
			grafico('sem', 'line', sk, [{ label: 'Costo', data: sk.map(function (k) { return Math.round(sem[k]); }) }]);
			var cli = agrupar(rs, 5).sort(function (a, b) { return b.c - a.c; }).slice(0, 10);
			grafico('cli', 'bar', cli.map(function (x) { return x.nm; }), [{ label: 'Costo', data: cli.map(function (x) { return Math.round(x.c); }) }], { indexAxis: 'y' });
			var tec = agrupar(rs, 6).sort(function (a, b) { return b.h - a.h; });
			grafico('tec', 'bar', tec.map(function (x) { return x.nm; }), [{ label: 'Horas', data: tec.map(function (x) { return Math.round(x.h * 10) / 10; }) }]);
			var tip = agrupar(rs, 7).sort(function (a, b) { return b.n - a.n; });
			grafico('tip', 'doughnut', tip.map(function (x) { return x.nm; }), [{ label: 'Solicitudes', data: tip.map(function (x) { return x.n; }) }]);
			var sol = agrupar(rs, 10).sort(function (a, b) { return b.n - a.n; }).slice(0, 10);
			grafico('sol', 'bar', sol.map(function (x) { return x.nm; }), [{ label: 'Solicitudes', data: sol.map(function (x) { return x.n; }) }], { indexAxis: 'y' });
			var prom = tec.length ? tec.reduce(function (a, x) { return a + x.h; }, 0) / tec.length : 0;
			grafico('tvp', 'bar', tec.map(function (x) { return x.nm; }), [{ label: 'Horas', data: tec.map(function (x) { return Math.round(x.h * 10) / 10; }) }, { label: 'Promedio', type: 'line', color: '#E8457A', data: tec.map(function () { return Math.round(prom * 10) / 10; }) }]);
			var est = agrupar(rs, 8);
			grafico('est', 'doughnut', est.map(function (x) { return x.nm; }), [{ label: 'Solicitudes', data: est.map(function (x) { return x.n; }) }]);
			var mes = {}; rs.forEach(function (r) { var k = r[3] + '-' + ('0' + r[4]).slice(-2); mes[k] = mes[k] || { lb: r[3] + ' ' + MES[r[4]], c: 0 }; mes[k].c += r[13]; });
			var mk = Object.keys(mes).sort();
			grafico('mes', 'bar', mk.map(function (k) { return mes[k].lb; }), [{ label: 'Costo', data: mk.map(function (k) { return Math.round(mes[k].c); }) }]);
		});
	}
	pintar();
})();
