/*
 * Gestión Financiera · Tesorería · Constructor de reportes — piezas comunes (editor y visor).
 *
 * window.FinReportes:
 *   post(url, datos)              → fetch JSON con el token CSRF
 *   fmt(v, formato, decimales)    → 1.234.567 · 12,5% · 1,2 M  (miles con punto, decimales con coma)
 *   tabla(el, res, opts)          → pinta la tabla dinámica (niveles plegables, colores, clic en celda = detalle)
 *   graficas(el, res)             → pinta las gráficas configuradas (Chart.js global)
 *   imagenes(res)                 → gráficas como PNG (tema claro, fondo blanco) para el PDF/Excel
 *   elegirValores(opts)           → diálogo para escoger valores de un filtro (con búsqueda)
 *   detalle(opts)                 → diálogo con los movimientos de una celda (paginado, a Excel)
 *   exportar(formato, opts)       → descarga Excel o PDF de lo que se ve
 *
 * No evalúa fórmulas: los cálculos llegan resueltos del servidor (ConstructorFormula, sin eval).
 */
(function () {
	'use strict';

	var FR = window.FinReportes = window.FinReportes || {};
	var RUTAS = window.FR_RUTAS || {};
	var PALETA = ['#0d7a5f', '#2f6fb0', '#d08a1f', '#8c5bb5', '#c4473d', '#2a9d8f', '#6d7f8f', '#b5739d', '#5a8f29', '#e0b13b', '#3d5a80', '#a0522d'];

	/* ───────────── Utilidades ───────────── */

	function esc(s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
	}
	FR.esc = esc;

	function csrf() {
		var m = document.querySelector('meta[name="csrf-token"]');
		return m ? m.getAttribute('content') : '';
	}

	FR.post = function (url, datos) {
		return fetch(url, {
			method: 'POST', credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
			body: JSON.stringify(datos || {})
		}).then(function (r) {
			return r.json().catch(function () { return { ok: false, mensaje: 'Respuesta inesperada del servidor (' + r.status + ').' }; }).then(function (j) {
				if (!r.ok && j && !j.mensaje) j.mensaje = j.message || ('Error ' + r.status);
				if (!r.ok) j.ok = false;
				return j;
			});
		}, function () { return { ok: false, mensaje: 'Sin conexión con el servidor. Revise su red y vuelva a intentar.' }; });
	};

	FR.enviar = function (metodo, url, datos) {
		return fetch(url, {
			method: metodo, credentials: 'same-origin',
			headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
			body: JSON.stringify(datos || {})
		}).then(function (r) {
			return r.json().catch(function () { return {}; }).then(function (j) {
				if (!r.ok) {
					var msg = j.mensaje || j.message || ('Error ' + r.status);
					if (j.errors) msg = Object.keys(j.errors).map(function (k) { return j.errors[k][0]; }).join(' ');
					return { ok: false, mensaje: msg };
				}
				return j;
			});
		});
	};

	function miles(n, dec) {
		var neg = n < 0; n = Math.abs(n);
		var s = n.toFixed(dec || 0), partes = s.split('.');
		partes[0] = partes[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
		return (neg ? '-' : '') + partes[0] + (partes[1] ? ',' + partes[1] : '');
	}
	FR.miles = miles;

	FR.fmt = function (v, formato, dec) {
		if (v === null || v === undefined || isNaN(v)) return '—';
		switch (formato) {
			case 'porcentaje': return miles(v * 100, 1) + '%';
			case 'millones': return miles(v / 1e6, 1) + ' M';
			case 'numero': return miles(v, dec || 0);
			default: return miles(v, dec || 0);
		}
	};

	/* Abreviado para ejes de gráficas: 1,2 mil M · 350 M · 12 mil */
	FR.corto = function (v, formato) {
		if (formato === 'porcentaje') return miles(v * 100, 0) + '%';
		var a = Math.abs(v);
		if (a >= 1e9) return miles(v / 1e9, 1) + ' mil M';
		if (a >= 1e6) return miles(v / 1e6, a >= 1e8 ? 0 : 1) + ' M';
		if (a >= 1e3) return miles(v / 1e3, 0) + ' mil';
		return miles(v, a < 10 && v % 1 ? 1 : 0);
	};

	FR.semaforo = function (v, colores) {
		if (v === null || v === undefined) return '';
		return v < colores.rojo ? 'rojo' : (v < colores.amarillo ? 'amarillo' : 'verde');
	};

	FR.toast = function (msg, error) {
		var t = document.createElement('div');
		t.className = 'fr-toast' + (error ? ' fr-toast--error' : '');
		t.setAttribute('role', error ? 'alert' : 'status');
		t.textContent = msg;
		document.body.appendChild(t);
		setTimeout(function () { t.remove(); }, error ? 6000 : 3000);
	};

	/* ───────────── Tabla dinámica ───────────── */

	FR.tabla = function (el, res, opts) {
		opts = opts || {};
		var cfg = res.config, cols = res.columnas, dec = cfg.formato.decimales;
		var cerrados = el.__cerrados || (el.__cerrados = {});
		var h = ['<table class="fr-tabla"><thead><tr><th scope="col">' + esc(res.encabezados.filas.join(' › ') || 'Total') + '</th>'];
		cols.forEach(function (c) {
			h.push('<th scope="col" class="' + (c.tipo === 'total' ? 'fr-tot' : (c.tipo === 'calculo' ? 'fr-calc' : '')) + '">' + esc(c.etiqueta) + '</th>');
		});
		h.push('</tr></thead><tbody>');
		res.filas.forEach(function (f, i) {
			var clave = f.ruta ? JSON.stringify(f.ruta) : '';
			var plegable = (f.tipo === 'grupo' || f.tipo === 'encabezado');
			var cls = 'fr-r-' + f.tipo + ' fr-n' + f.nivel + (plegable && cerrados[clave] ? ' fr-cerrado' : '');
			var sangria = Math.max(0, f.nivel - 1) * 18 + (plegable || !f.ruta || f.tipo === 'subtotal' ? 0 : (res.encabezados.filas.length > 1 ? 24 : 0));
			h.push('<tr class="' + cls + '" data-i="' + i + '" data-k="' + esc(clave) + '"><td style="padding-left:' + (10 + sangria) + 'px"><span class="fr-lbl-cell">');
			if (plegable) h.push('<button type="button" class="fr-caret" aria-label="Plegar o desplegar ' + esc(f.etiqueta) + '" aria-expanded="' + (cerrados[clave] ? 'false' : 'true') + '"><i class="fas fa-chevron-down"></i></button>');
			h.push('<span>' + esc(f.etiqueta) + '</span></span></td>');
			cols.forEach(function (c, j) {
				if (!f.celdas) { h.push('<td class="' + (c.tipo === 'total' ? 'fr-tot' : '') + '"></td>'); return; }
				var v = f.celdas[j];
				var formato = f.tipo === 'calculo' ? (f.formato || 'porcentaje') : (c.formato || cfg.formato.tipo);
				var k = 'fr-num';
				if (c.tipo === 'total') k += ' fr-tot';
				if (c.tipo === 'calculo') k += ' fr-calc';
				if (cfg.colores.negativos && v !== null && v < 0) k += ' fr-neg';
				if ((f.tipo === 'calculo' && f.semaforo) || (c.tipo === 'calculo' && c.semaforo)) {
					var s = FR.semaforo(v, cfg.colores);
					if (s) k += ' fr-sem-' + s;
				}
				var drill = opts.onCelda && f.ruta && f.tipo !== 'calculo' && c.tipo !== 'calculo' && v !== null;
				if (drill) k += ' fr-drill';
				h.push('<td class="' + k + '" data-j="' + j + '"' + (drill ? ' tabindex="0" title="Ver los movimientos de esta cifra"' : '') + '>' + FR.fmt(v, formato, dec) + '</td>');
			});
			h.push('</tr>');
		});
		h.push('</tbody></table>');
		el.innerHTML = h.join('');
		aplicarPliegue(el);

		var tabla = el.firstChild;
		tabla.addEventListener('click', function (e) {
			var b = e.target.closest('.fr-caret');
			if (b) {
				var tr = b.closest('tr'), k = tr.getAttribute('data-k');
				if (cerrados[k]) delete cerrados[k]; else cerrados[k] = true;
				tr.classList.toggle('fr-cerrado', !!cerrados[k]);
				b.setAttribute('aria-expanded', cerrados[k] ? 'false' : 'true');
				aplicarPliegue(el);
				return;
			}
			var td = e.target.closest('td.fr-drill');
			if (td) abrirCelda(td);
		});
		tabla.addEventListener('keydown', function (e) {
			if ((e.key === 'Enter' || e.key === ' ') && e.target.matches('td.fr-drill')) { e.preventDefault(); abrirCelda(e.target); }
		});
		function abrirCelda(td) {
			var f = res.filas[+td.parentNode.getAttribute('data-i')], c = cols[+td.getAttribute('data-j')];
			var nombres = f.ruta.map(function (_, n) {
				var p = res.filas.find(function (x) { return x.ruta && x.ruta.length === n + 1 && x.tipo !== 'subtotal' && JSON.stringify(x.ruta) === JSON.stringify(f.ruta.slice(0, n + 1)); });
				return p ? p.etiqueta : f.ruta[n];
			});
			opts.onCelda({ ruta: f.ruta, columna: c.tipo === 'total' ? null : c.col, titulo: nombres.concat(c.tipo === 'total' ? [] : [c.grupo]).join(' · ') || 'Total general', valor: f.celdas[+td.getAttribute('data-j')] });
		}
	};

	function aplicarPliegue(el) {
		var cerrados = el.__cerrados || {};
		var claves = Object.keys(cerrados);
		el.querySelectorAll('tbody tr').forEach(function (tr) {
			var k = tr.getAttribute('data-k');
			if (!k || !claves.length) { tr.hidden = false; return; }
			var ruta = JSON.parse(k), oculto = false;
			for (var n = 1; n < ruta.length && !oculto; n++) {
				if (cerrados[JSON.stringify(ruta.slice(0, n))]) oculto = true;
			}
			tr.hidden = oculto;
		});
	}

	/* ───────────── Gráficas ───────────── */

	function grupos(res) {
		var g = res.filas.filter(function (f) { return f.nivel === 1 && f.celdas && (f.tipo === 'grupo' || f.tipo === 'hoja' || f.tipo === 'subtotal'); })
			.map(function (f) { return { etiqueta: f.tipo === 'subtotal' ? f.etiqueta.replace(/^Total /, '') : f.etiqueta, celdas: f.celdas }; });
		if (!g.length) {
			var t = res.filas.find(function (f) { return f.tipo === 'total'; });
			if (t) g = [{ etiqueta: 'Total', celdas: t.celdas }];
		}
		return g;
	}

	/* Configuración de Chart.js para una gráfica del reporte. tema = {texto, rejilla} */
	FR.configGrafica = function (res, g, tema) {
		var cfg = res.config, cols = res.columnas;
		var fmtValor = (cfg.valores[g.valor] && cfg.valores[g.valor].formato) || cfg.formato.tipo;
		var datos = [], totalJ = -1, calcCols = [];
		cols.forEach(function (c, j) {
			if (c.tipo === 'dato' && c.valor === g.valor) datos.push(j);
			if (c.tipo === 'total' && c.valor === g.valor) totalJ = j;
			if (c.tipo === 'calculo') calcCols.push(j);
		});
		var gs = grupos(res).slice(0, g.max);
		var tipo = g.tipo, circular = tipo === 'pie' || tipo === 'doughnut';
		var porFilas = g.series === 'filas' && datos.length && !circular;
		var conCalc = g.calculos || tipo === 'combo';
		var labels, ds = [];
		var color = function (i) { return PALETA[i % PALETA.length]; };

		if (porFilas) {
			labels = datos.map(function (j) { return cols[j].grupo; });
			ds = gs.map(function (gr, i) { return { label: gr.etiqueta, data: datos.map(function (j) { return gr.celdas[j]; }), backgroundColor: color(i), borderColor: color(i) }; });
			if (tipo === 'combo') {
				var tot = res.filas.find(function (f) { return f.tipo === 'total'; });
				if (tot) ds.push({ type: 'line', label: 'Total', data: datos.map(function (j) { return tot.celdas[j]; }), borderColor: tema.texto, backgroundColor: tema.texto, borderWidth: 2.5, pointRadius: 3, tension: .3, order: 0 });
			}
			if (conCalc) {
				res.filas.filter(function (f) { return f.tipo === 'calculo' && f.grafica; }).forEach(function (f, i) {
					ds.push({ type: 'line', label: f.etiqueta, data: datos.map(function (j) { return f.celdas[j]; }), yAxisID: f.formato === 'porcentaje' ? 'y1' : 'y', _fmt: f.formato,
						borderColor: color(gs.length + i + 2), backgroundColor: color(gs.length + i + 2), borderWidth: 2, borderDash: [5, 4], pointRadius: 3, tension: .3, order: 0 });
				});
			}
		} else {
			labels = gs.map(function (gr) { return gr.etiqueta; });
			var series = circular || !datos.length || tipo === 'combo' ? [totalJ] : datos.slice(0, 12);
			series = series.filter(function (j) { return j >= 0; });
			ds = series.map(function (j, i) {
				return { label: cols[j].grupo, data: gs.map(function (gr) { var v = gr.celdas[j]; return circular && v !== null ? Math.abs(v) : v; }),
					backgroundColor: circular ? gs.map(function (_, k) { return color(k); }) : color(i), borderColor: circular ? tema.fondo : color(i) };
			});
			if (conCalc && !circular) {
				calcCols.forEach(function (j, i) {
					ds.push({ type: 'line', label: cols[j].etiqueta, data: gs.map(function (gr) { return gr.celdas[j]; }), yAxisID: cols[j].formato === 'porcentaje' ? 'y1' : 'y', _fmt: cols[j].formato,
						borderColor: color(series.length + i + 2), backgroundColor: color(series.length + i + 2), borderWidth: 2, pointRadius: 3, tension: .3, order: 0 });
				});
			}
		}

		var base = tipo === 'stacked' || tipo === 'barh' || tipo === 'combo' ? 'bar' : tipo;
		ds.forEach(function (d) {
			if (!d.type && !circular) { d.borderRadius = 4; d.maxBarThickness = 34; if (base === 'line') { d.tension = .3; d.borderWidth = 2.5; d.pointRadius = 3; d.backgroundColor = d.borderColor; } }
			d._fmt = d._fmt || fmtValor;
		});
		var y1 = ds.some(function (d) { return d.yAxisID === 'y1'; });
		var horizontal = tipo === 'barh';
		var ejeValor = { stacked: tipo === 'stacked', grid: { color: tema.rejilla }, border: { display: false }, ticks: { color: tema.texto, callback: function (v) { return FR.corto(v, fmtValor); }, maxTicksLimit: 6 } };
		var ejeCat = { stacked: tipo === 'stacked', grid: { display: false }, border: { display: false }, ticks: { color: tema.texto, autoSkip: true, maxRotation: horizontal ? 0 : 45, callback: function (v) { var t = this.getLabelForValue(v); return t && t.length > 22 ? t.slice(0, 21) + '…' : t; } } };
		var opciones = {
			responsive: true, maintainAspectRatio: false, indexAxis: horizontal ? 'y' : 'x',
			interaction: { mode: circular ? 'nearest' : 'index', intersect: circular },
			plugins: {
				legend: { display: circular || ds.length > 1, position: circular ? 'right' : 'top', labels: { color: tema.texto, usePointStyle: true, boxWidth: 8, padding: 12 } },
				tooltip: { callbacks: { label: function (it) { var f = it.dataset._fmt || fmtValor; var v = it.raw; return ' ' + (it.dataset.label || it.label) + ': ' + (f === 'porcentaje' ? FR.fmt(v, f) : '$ ' + FR.fmt(v, f, 0)); } } },
				datalabels: { display: false }
			}
		};
		if (!circular) {
			opciones.scales = horizontal ? { x: ejeValor, y: ejeCat } : { x: ejeCat, y: ejeValor };
			if (y1) opciones.scales.y1 = { position: 'right', grid: { display: false }, border: { display: false }, ticks: { color: tema.texto, callback: function (v) { return FR.corto(v, 'porcentaje'); }, maxTicksLimit: 6 } };
		}
		return { type: base, data: { labels: labels, datasets: ds }, options: opciones };
	};

	function tema(el) {
		var cs = getComputedStyle(el || document.body);
		return { texto: (cs.getPropertyValue('--text-2') || '#404855').trim(), rejilla: (cs.getPropertyValue('--border') || '#e3e8ee').trim(), fondo: (cs.getPropertyValue('--surface') || '#fff').trim() };
	}

	FR.graficas = function (el, res) {
		(el.__charts || []).forEach(function (c) { c.destroy(); });
		el.__charts = [];
		var gs = res.config.graficas || [];
		el.classList.toggle('fr-hidden', !gs.length);
		if (!gs.length || !window.Chart) { el.innerHTML = ''; return; }
		el.innerHTML = gs.map(function (g, i) {
			return '<section class="fr-chart"><h4>' + esc(g.titulo || 'Gráfica ' + (i + 1)) + '</h4><div class="fr-chart__box"><canvas role="img" aria-label="' + esc(g.titulo || 'Gráfica') + '"></canvas></div></section>';
		}).join('');
		var t = tema(el);
		el.querySelectorAll('canvas').forEach(function (cv, i) {
			try { el.__charts.push(new window.Chart(cv, FR.configGrafica(res, gs[i], t))); } catch (e) { cv.parentNode.innerHTML = '<p class="fr-muted">No se pudo dibujar esta gráfica con los datos actuales.</p>'; }
		});
	};

	/* Gráficas como imagen PNG (tema claro, fondo blanco) para el PDF y el Excel. */
	FR.imagenes = function (res) {
		var out = [];
		if (!window.Chart || !res || !res.config) return out;
		var t = { texto: '#404855', rejilla: '#e3e8ee', fondo: '#ffffff' };
		var fondo = { id: 'frFondo', beforeDraw: function (c) { var x = c.ctx; x.save(); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.restore(); } };
		(res.config.graficas || []).forEach(function (g, i) {
			var box = document.createElement('div');
			box.style.cssText = 'position:fixed;left:-10000px;top:0;width:960px;height:440px;';
			var cv = document.createElement('canvas');
			cv.width = 960; cv.height = 440;
			box.appendChild(cv); document.body.appendChild(box);
			try {
				var cfg = FR.configGrafica(res, g, t);
				cfg.options.responsive = false; cfg.options.animation = false; cfg.options.devicePixelRatio = 1.5;
				cfg.plugins = [fondo];
				var ch = new window.Chart(cv, cfg);
				out.push({ titulo: g.titulo || 'Gráfica ' + (i + 1), datos: ch.toBase64Image('image/png') });
				ch.destroy();
			} catch (e) { /* sin imagen para esta gráfica */ }
			box.remove();
		});
		return out;
	};

	/* ───────────── Diálogos ───────────── */

	function dialogo(html, clase) {
		var d = document.createElement('div');
		d.className = 'fr fr-dlg ' + (clase || '');
		d.setAttribute('role', 'dialog');
		d.setAttribute('aria-modal', 'true');
		d.innerHTML = '<div class="fr-dlg__box">' + html + '</div>';
		document.body.appendChild(d);
		var previo = document.activeElement;
		d.cerrar = function () { d.remove(); document.removeEventListener('keydown', tecla); if (previo && previo.focus) previo.focus(); };
		function tecla(e) { if (e.key === 'Escape') d.cerrar(); }
		document.addEventListener('keydown', tecla);
		d.addEventListener('mousedown', function (e) { if (e.target === d) d.cerrar(); });
		d.querySelectorAll('[data-cerrar]').forEach(function (b) { b.addEventListener('click', function () { d.cerrar(); }); });
		setTimeout(function () { var f = d.querySelector('input[type=search], input, button'); if (f) f.focus(); }, 30);
		return d;
	}
	FR.dialogo = dialogo;

	/*
	 * Diálogo de valores de un filtro. opts: {campo, etiqueta, filtro, config, reporte, conPreguntar}
	 * Devuelve una promesa con el filtro nuevo ({campo, modo, valores, preguntar}), {quitar: true} o null (cancelar).
	 */
	FR.elegirValores = function (opts) {
		return new Promise(function (resolver) {
			var f = opts.filtro || { campo: opts.campo, modo: 'incluir', valores: [], preguntar: false };
			var marcados = {};
			(f.valores || []).forEach(function (v) { marcados[v] = true; });
			var d = dialogo(
				'<div class="fr-dlg__head"><h3>Filtrar por «' + esc(opts.etiqueta) + '»<small>Marque los valores. Si no marca ninguno, el filtro no se aplica.</small></h3><button type="button" class="fr-ibtn" data-cerrar aria-label="Cerrar"><i class="fas fa-xmark"></i></button></div>' +
				'<div class="fr-dlg__body">' +
				'<input type="search" class="form-control" placeholder="Buscar…" aria-label="Buscar valores">' +
				'<div class="fr-seg" role="radiogroup" aria-label="Cómo filtrar"><label><input type="radio" name="fr-modo" value="incluir"' + (f.modo !== 'excluir' ? ' checked' : '') + '><span><i class="fas fa-check"></i> Solo los marcados</span></label>' +
				'<label><input type="radio" name="fr-modo" value="excluir"' + (f.modo === 'excluir' ? ' checked' : '') + '><span><i class="fas fa-ban"></i> Todos menos los marcados</span></label></div>' +
				'<div class="fr-row"><button type="button" class="fr-chip" data-acc="todos">Marcar los visibles</button><button type="button" class="fr-chip" data-acc="ninguno">Desmarcar todo</button><span class="fr-muted fr-cuenta" style="margin-left:auto;font-size:12px"></span></div>' +
				'<div class="fr-vals" aria-live="polite"><p class="fr-muted" style="padding:10px;margin:0">Cargando valores…</p></div>' +
				(opts.conPreguntar ? '<label class="fr-check"><input type="checkbox" class="fr-preg"' + (f.preguntar ? ' checked' : '') + '> Pedir este filtro al abrir el reporte (quien lo vea lo elige)</label>' : '') +
				'</div>' +
				'<div class="fr-dlg__foot">' + (opts.quitable !== false ? '<button type="button" class="btn btn-default" data-acc="quitar"><i class="fas fa-trash"></i> Quitar filtro</button>' : '') +
				'<span class="fr-grow"></span><button type="button" class="btn btn-default" data-cerrar>Cancelar</button><button type="button" class="btn btn-primary" data-acc="aplicar"><i class="fas fa-check"></i> Aplicar</button></div>');
			var cerrar = d.cerrar;
			var lista = d.querySelector('.fr-vals'), buscar = d.querySelector('input[type=search]'), cuenta = d.querySelector('.fr-cuenta');
			var valores = [], tm;
			function contar() { var n = Object.keys(marcados).length; cuenta.textContent = n ? n + ' marcado(s)' : 'Ninguno marcado'; }
			function pintar() {
				var extra = Object.keys(marcados).filter(function (v) { return !valores.some(function (x) { return x.valor === v; }); });
				var filas = extra.map(function (v) { return { valor: v, etiqueta: FR.etiquetaValor(opts.campo, v), n: null }; }).concat(valores);
				lista.innerHTML = filas.length ? filas.map(function (x) {
					return '<label><input type="checkbox" value="' + esc(x.valor) + '"' + (marcados[x.valor] ? ' checked' : '') + '><span>' + esc(x.etiqueta) + '</span>' + (x.n !== null ? '<small>' + miles(x.n) + '</small>' : '') + '</label>';
				}).join('') : '<p class="fr-muted" style="padding:10px;margin:0">No hay valores que coincidan.</p>';
				contar();
			}
			function cargar() {
				lista.setAttribute('aria-busy', 'true');
				FR.post(RUTAS.valores, { config: opts.config, reporte: opts.reporte, campo: opts.campo, q: buscar.value.trim() }).then(function (r) {
					lista.removeAttribute('aria-busy');
					if (!r.ok) { lista.innerHTML = '<p class="fr-error" style="padding:10px">' + esc(r.mensaje || 'No se pudieron cargar los valores.') + '</p>'; return; }
					valores = r.valores; pintar();
				});
			}
			cargar();
			buscar.addEventListener('input', function () { clearTimeout(tm); tm = setTimeout(cargar, 300); });
			lista.addEventListener('change', function (e) { if (e.target.checked) marcados[e.target.value] = true; else delete marcados[e.target.value]; contar(); });
			d.addEventListener('click', function (e) {
				var b = e.target.closest('[data-acc]');
				if (!b) return;
				var acc = b.getAttribute('data-acc');
				if (acc === 'todos') { lista.querySelectorAll('input').forEach(function (i) { i.checked = true; marcados[i.value] = true; }); contar(); }
				if (acc === 'ninguno') { marcados = {}; lista.querySelectorAll('input').forEach(function (i) { i.checked = false; }); contar(); }
				if (acc === 'quitar') { cerrar(); resolver({ quitar: true }); }
				if (acc === 'aplicar') {
					var preg = d.querySelector('.fr-preg');
					var nuevo = { campo: opts.campo, modo: d.querySelector('input[name=fr-modo]:checked').value, valores: Object.keys(marcados), preguntar: preg ? preg.checked : !!f.preguntar };
					cerrar(); resolver(nuevo);
				}
			});
			d.cerrar = function () { cerrar(); resolver(null); };
		});
	};

	/* Diálogo de detalle (drill-down). opts: {config, reporte, ruta, columna, titulo} */
	FR.detalle = function (opts) {
		var d = dialogo(
			'<div class="fr-dlg__head"><h3>Movimientos detrás de la cifra<small>' + esc(opts.titulo) + '</small></h3><button type="button" class="fr-ibtn" data-cerrar aria-label="Cerrar"><i class="fas fa-xmark"></i></button></div>' +
			'<div class="fr-dlg__body"><div class="fr-det-sum"></div><div class="fr-det-tabla" style="overflow:auto"><p class="fr-muted">Cargando…</p></div></div>' +
			'<div class="fr-dlg__foot"><span class="fr-grow fr-pag fr-muted"></span><button type="button" class="btn btn-default" data-p="-1" disabled><i class="fas fa-chevron-left"></i> Anterior</button><button type="button" class="btn btn-default" data-p="1" disabled>Siguiente <i class="fas fa-chevron-right"></i></button>' +
			'<button type="button" class="btn btn-success" data-xls><i class="fas fa-file-excel"></i> Descargar Excel</button></div>', 'fr-dlg--xl');
		var pagina = 1, paginas = 1;
		function cargar() {
			d.querySelector('.fr-det-tabla').setAttribute('aria-busy', 'true');
			FR.post(RUTAS.detalle, { config: opts.config, reporte: opts.reporte, ruta: opts.ruta, columna: opts.columna, pagina: pagina }).then(function (r) {
				var cont = d.querySelector('.fr-det-tabla');
				cont.removeAttribute('aria-busy');
				if (!r.ok) { cont.innerHTML = '<p class="fr-error">' + esc(r.mensaje || 'No se pudo cargar el detalle.') + '</p>'; return; }
				paginas = r.paginas;
				var s = r.sumas;
				d.querySelector('.fr-det-sum').innerHTML = '<div>Movimientos<b>' + miles(s.n) + '</b></div><div>Débito<b>$ ' + miles(s.debito) + '</b></div><div>Crédito<b>$ ' + miles(s.credito) + '</b></div><div>Saldo<b>$ ' + miles(s.saldo) + '</b></div>';
				var claves = Object.keys(r.columnas);
				cont.innerHTML = '<table class="fr-det"><thead><tr>' + claves.map(function (k) { return '<th scope="col">' + esc(r.columnas[k]) + '</th>'; }).join('') + '</tr></thead><tbody>' +
					(r.filas.length ? r.filas.map(function (m) {
						return '<tr>' + claves.map(function (k) {
							var v = m[k];
							if (k === 'debito' || k === 'credito' || k === 'saldo') return '<td class="fr-num' + (+v < 0 ? ' fr-neg' : '') + '">' + miles(+v || 0) + '</td>';
							return '<td class="' + (k === 'comentarios' || k === 'nombre_cuenta' ? 'fr-wrap' : '') + '">' + esc(v) + '</td>';
						}).join('') + '</tr>';
					}).join('') : '<tr><td colspan="' + claves.length + '" class="fr-muted">Sin movimientos.</td></tr>') + '</tbody></table>';
				d.querySelector('.fr-pag').textContent = 'Página ' + r.pagina + ' de ' + r.paginas + ' · ' + miles(r.total) + ' movimientos';
				d.querySelector('[data-p="-1"]').disabled = pagina <= 1;
				d.querySelector('[data-p="1"]').disabled = pagina >= paginas;
			});
		}
		d.addEventListener('click', function (e) {
			var p = e.target.closest('[data-p]');
			if (p) { pagina = Math.min(paginas, Math.max(1, pagina + (+p.getAttribute('data-p')))); cargar(); }
			if (e.target.closest('[data-xls]')) {
				formulario(RUTAS.detalleExcel, { config: JSON.stringify(opts.config), reporte: opts.reporte || '', ruta: JSON.stringify(opts.ruta), columna: opts.columna === null ? '' : opts.columna, titulo: opts.titulo });
			}
		});
		cargar();
	};

	function formulario(url, campos) {
		var f = document.createElement('form');
		f.method = 'POST'; f.action = url; f.style.display = 'none';
		campos._token = csrf();
		Object.keys(campos).forEach(function (k) {
			var i = document.createElement('input');
			i.type = 'hidden'; i.name = k; i.value = campos[k] == null ? '' : campos[k];
			f.appendChild(i);
		});
		document.body.appendChild(f);
		f.submit();
		setTimeout(function () { f.remove(); }, 1000);
	}

	/* Exportar lo que se ve. opts: {config, nombre, descripcion, reporte, res} */
	FR.exportar = function (formato, opts) {
		var imgs = [];
		try { imgs = FR.imagenes(opts.res); } catch (e) { imgs = []; }
		formulario(formato === 'pdf' ? RUTAS.pdf : RUTAS.excel, {
			config: JSON.stringify(opts.config), nombre: opts.nombre || '', descripcion: opts.descripcion || '', reporte: opts.reporte || '', imagenes: JSON.stringify(imgs)
		});
		FR.toast(formato === 'pdf' ? 'Preparando el PDF…' : 'Preparando el Excel…');
	};

	/* Texto corto de un filtro: «SIAMO, GESTION HUMANA» · «todos menos 2» */
	var MESES = ['(Sin mes)', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
	FR.etiquetaValor = function (campo, v) { return campo === 'mes' && MESES[+v] !== undefined && /^\d+$/.test(v) ? MESES[+v] : v; };
	FR.textoFiltro = function (f, max) {
		if (!f.valores || !f.valores.length) return f.preguntar ? 'Elija…' : 'Todos';
		var v = f.valores.slice(0, max || 2).map(function (x) { return FR.etiquetaValor(f.campo, x); }).join(', ') + (f.valores.length > (max || 2) ? ' y ' + (f.valores.length - (max || 2)) + ' más' : '');
		return (f.modo === 'excluir' ? 'Todos menos ' : '') + v;
	};
})();
