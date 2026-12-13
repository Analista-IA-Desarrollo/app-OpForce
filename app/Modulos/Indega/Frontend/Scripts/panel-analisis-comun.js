/*
 * INDEGA nativo · piezas comunes de las pantallas de análisis (Analítica, Indicadores, Desempeño,
 * Historial y Reportes). Port de components/analisis/charts.tsx + use-analisis.tsx, sin librerías:
 * gráficas en SVG a mano, colores del tema (var(--…)) para claro/oscuro. Los datos salen de
 * clientes/indega/n/analisis* (PostgreSQL); cero Firebase.
 *
 * Se carga después de core.js y panel.js. Expone window.IDG.an (API estable):
 *
 *  Constantes
 *    SERIES[8]                     paleta categórica fija (#2a78d6, #eb6834, …)
 *    PERIODOS[{id,label}]          turno, hoy, ayer, 7d, 30d, 90d, rango
 *    DIAS                          ['Lun',…,'Dom']
 *
 *  Formatos (null/undefined → «—»)
 *    fmtMin(min)  fmtNum(n)  fmtMoneda(n)  fmtFecha(ms) «27 nov»  fmtFechaHora(ms) «27 nov 3:05 p. m.»
 *    histograma(mins, cortes=[5,10,15,20,30,45,60]) → [{label,count}]
 *
 *  Periodo y carga
 *    periodo(defecto) → {id, rango:{desde,hasta} (ms)}   lee localStorage «siamo:analisis-periodo»
 *    guardarPeriodo(st)                                  (lo comparten todas las pantallas)
 *    query(st) → «periodo=7d» | «periodo=rango&desde=YYYY-MM-DD&hasta=YYYY-MM-DD»
 *    selector(el, st, alCambiar, {compacto}) → {etiqueta(texto)}  pinta botones segmentados + 2 <input type=date>
 *    vivo(fn)  llama fn() cada 60 s y cuando llega un cambio por Reverb (IDG.vivo)
 *    url(ruta, st, extra) → URL de clientes/indega/n/<ruta>?<query>&<extra>
 *
 *  Piezas (todas devuelven HTML en texto; insertar con innerHTML)
 *    estilos()                          inserta una vez el CSS de animaciones y piezas (idempotente)
 *    card(titulo, cuerpo, {sub, right, style, id})
 *    vacio(alto=160, texto='Sin datos en este período')
 *    deltaPill(d, unit, compact)        d = {valor,anterior,dif,pct,bueno} (deltas del JSON)
 *    kpi({label, valor, dec, pre, suf, d, hint, color, spark[]})
 *    spark(data[], color, alto=32)
 *    timeChart(data[{label,value,extra[]}], {color, alto=220, unit, kind:'area'|'bars', meta})
 *    barList(items[{key,label(html),value,sub,color}], {unit, color, max, pick:'nombre'})
 *          (con pick, cada fila lleva data-an-pick="<nombre>" data-key="<key>" para que la pantalla
 *           escuche clics por delegación)
 *    heatmap(calor[7][24], unit='marbetes')
 *    donut(parts[{label,value,color}], {size=150, center, sub})
 *    gauge(valor, label, size=200)
 *    histo(buckets[{label,count}], color, titulo)   histograma en barras verticales
 *    radar(ejes[], series[{label,values[],color}], size=220)
 *    hallazgo(h{tono,titulo,detalle,accion})
 *    animar(raiz, si)   activa/desactiva las animaciones de entrada (clase an-quieto): úsalo para
 *                       animar solo la primera vez y que los refrescos no parpadeen.
 *
 *  Las gráficas con tooltip (timeChart, heatmap) se activan solas por delegación de eventos; no
 *  hace falta llamar nada después de insertarlas.
 */
(function () {
	'use strict';
	var IDG = (window.IDG = window.IDG || {});
	var esc = IDG.esc || function (s) { return s == null ? '' : String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var DIA = 86400000;
	var KEY = 'siamo:analisis-periodo';

	var AN = (IDG.an = {});
	AN.SERIES = ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#008300', '#4a3aa7', '#e34948'];
	AN.PERIODOS = [
		{ id: 'turno', label: 'Turno actual' }, { id: 'hoy', label: 'Hoy' }, { id: 'ayer', label: 'Ayer' },
		{ id: '7d', label: 'Últimos 7 días' }, { id: '30d', label: 'Últimos 30 días' }, { id: '90d', label: 'Últimos 90 días' },
		{ id: 'rango', label: 'Rango…' },
	];
	AN.DIAS = ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'];

	// ─── Formatos ───────────────────────────────────────────────────────────
	var nulo = function (x) { return x === null || x === undefined || (typeof x === 'number' && !isFinite(x)); };
	AN.fmtMin = function (m) {
		if (nulo(m)) return '—';
		if (m < 60) return (Math.round(m * 10) / 10).toLocaleString('es-CO') + ' min';
		return Math.floor(m / 60) + ' h ' + Math.round(m % 60) + ' min';
	};
	AN.fmtNum = function (n, dec) {
		if (nulo(n)) return '—';
		return Number(n).toLocaleString('es-CO', dec === undefined ? undefined : { minimumFractionDigits: dec, maximumFractionDigits: dec });
	};
	AN.fmtMoneda = function (n) { return nulo(n) ? '—' : Number(n).toLocaleString('es-CO', { style: 'currency', currency: 'COP', maximumFractionDigits: 0 }); };
	AN.fmtFecha = function (t) { return t ? new Date(t).toLocaleDateString('es-CO', { day: '2-digit', month: 'short' }) : '—'; };
	AN.fmtFechaHora = function (t) { return t ? new Date(t).toLocaleString('es-CO', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }) : '—'; };
	AN.histograma = function (mins, cortes) {
		cortes = cortes || [5, 10, 15, 20, 30, 45, 60];
		var out = cortes.map(function (c, i) { return { label: (i ? cortes[i - 1] : 0) + '–' + c, count: 0 }; });
		out.push({ label: '+' + cortes[cortes.length - 1], count: 0 });
		(mins || []).forEach(function (m) {
			var i = -1;
			for (var j = 0; j < cortes.length; j++) if (m < cortes[j]) { i = j; break; }
			out[i === -1 ? out.length - 1 : i].count++;
		});
		return out;
	};

	// ─── Periodo ────────────────────────────────────────────────────────────
	var aInput = function (t) { var d = new Date(t); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); };
	var deInput = function (s) { var p = s.split('-').map(Number); return new Date(p[0], (p[1] || 1) - 1, p[2] || 1).getTime(); };
	var valido = function (id) { return AN.PERIODOS.some(function (p) { return p.id === id; }); };

	AN.periodo = function (defecto) {
		var st = { id: valido(defecto) ? defecto : '7d', rango: { desde: Date.now() - 6 * DIA, hasta: Date.now() } };
		try {
			var v = JSON.parse(localStorage.getItem(KEY) || 'null');
			if (v && valido(v.id)) {
				st.id = v.id;
				if (v.rango && v.rango.desde && v.rango.hasta) st.rango = { desde: Number(v.rango.desde), hasta: Number(v.rango.hasta) };
			}
		} catch (e) { /* sin almacenamiento: queda el defecto */ }
		return st;
	};
	AN.guardarPeriodo = function (st) { try { localStorage.setItem(KEY, JSON.stringify({ id: st.id, rango: st.rango })); } catch (e) { /* noop */ } };
	AN.query = function (st) {
		var q = 'periodo=' + encodeURIComponent(st.id);
		if (st.id === 'rango') q += '&desde=' + aInput(st.rango.desde) + '&hasta=' + aInput(st.rango.hasta);
		return q;
	};
	AN.url = function (ruta, st, extra) {
		var base = (window.IDG_CFG && IDG_CFG.rutas && IDG_CFG.rutas.base) || '';
		var q = [st ? AN.query(st) : '', extra || ''].filter(Boolean).join('&');
		return base + '/' + ruta + (q ? '?' + q : '');
	};

	/** Selector de periodo (segmentado + rango). alCambiar(st) se llama con cada cambio (ya guardado). */
	AN.selector = function (el, st, alCambiar, opts) {
		opts = opts || {};
		var etiqueta = '';
		var pintar = function () {
			var hoy = aInput(Date.now());
			el.innerHTML = '<div class="an-periodo">' +
				'<div class="seg an-seg" role="tablist" aria-label="Período">' +
				AN.PERIODOS.filter(function (p) { return !opts.compacto || p.id !== '90d'; }).map(function (p) {
					return '<button type="button" role="tab" data-per="' + p.id + '" class="' + (st.id === p.id ? 'on' : '') + '" aria-selected="' + (st.id === p.id) + '">' + esc(p.label) + '</button>';
				}).join('') + '</div>' +
				(st.id === 'rango' ? '<span class="an-rango"><input type="date" data-r="desde" aria-label="Desde" value="' + aInput(st.rango.desde) + '" max="' + aInput(st.rango.hasta) + '"> a ' +
					'<input type="date" data-r="hasta" aria-label="Hasta" value="' + aInput(st.rango.hasta) + '" min="' + aInput(st.rango.desde) + '" max="' + hoy + '"></span>' : '') +
				'<span class="an-per-et">' + esc(etiqueta) + '</span></div>';
		};
		el.addEventListener('click', function (e) {
			var b = e.target.closest('[data-per]');
			if (!b || b.getAttribute('data-per') === st.id) return;
			st.id = b.getAttribute('data-per');
			AN.guardarPeriodo(st); pintar(); alCambiar(st);
		});
		el.addEventListener('change', function (e) {
			var i = e.target.closest('[data-r]');
			if (!i || !i.value) return;
			st.rango[i.getAttribute('data-r')] = deInput(i.value);
			if (st.rango.desde > st.rango.hasta) st.rango.hasta = st.rango.desde;
			st.id = 'rango';
			AN.guardarPeriodo(st); pintar(); alCambiar(st);
		});
		pintar();
		return {
			etiqueta: function (t) {
				etiqueta = t || '';
				var s = el.querySelector('.an-per-et');
				if (s) s.textContent = etiqueta;
			},
		};
	};

	/** Refresco: cada 60 s (si la pestaña está visible) y al llegar un cambio por Reverb. */
	AN.vivo = function (fn) {
		var CFG = window.IDG_CFG || {};
		if (IDG.vivo && CFG.bodega) return IDG.vivo(CFG.bodega, function () { fn(); }, 60000);
		setInterval(function () { if (!document.hidden) fn(); }, 60000);
		return null;
	};

	// ─── Estilos (una vez) ──────────────────────────────────────────────────
	/**
	 * El reset de indega.css (html .trazo *{margin:0;padding:0}) pesa más que «.an-card{padding:16px}»: sin el
	 * mismo prefijo, las tarjetas de Indicadores, Analítica y Desempeño quedaban sin márgenes internos.
	 */
	function dentroDeTrazo(css) {
		if (/^\s*@/.test(css)) return css;
		return css.replace(/([^{}]+)\{/g, function (_, sel) {
			return sel.split(',').map(function (x) { x = x.trim(); return x.indexOf('html ') === 0 ? x : 'html .trazo ' + x; }).join(',') + '{';
		});
	}
	AN.estilos = function () {
		if (document.getElementById('an-estilos')) return;
		var s = document.createElement('style');
		s.id = 'an-estilos';
		s.textContent = [
			'@keyframes anRise{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}',
			'@keyframes anFade{from{opacity:0}to{opacity:1}}',
			'@keyframes anDraw{from{stroke-dasharray:2000;stroke-dashoffset:2000}to{stroke-dasharray:2000;stroke-dashoffset:0}}',
			'@keyframes anGrow{from{transform:scaleY(0)}to{transform:scaleY(1)}}',
			'@keyframes anBar{from{width:0}}',
			'.an-rise{animation:anRise .55s cubic-bezier(.22,1,.36,1) both}',
			'.an-fade{animation:anFade .8s ease both}',
			'.an-draw{animation:anDraw 1.4s ease both}',
			'.an-grow{animation:anGrow .6s cubic-bezier(.22,1,.36,1) both}',
			'.an-bar{animation:anBar .9s cubic-bezier(.22,1,.36,1) both}',
			'.an-quieto .an-rise,.an-quieto .an-fade,.an-quieto .an-draw,.an-quieto .an-grow,.an-quieto .an-bar{animation:none!important}',
			'@media (prefers-reduced-motion: reduce){.an-rise,.an-fade,.an-draw,.an-grow,.an-bar{animation:none!important}}',
			'.an-vista{display:grid;gap:16px;padding-bottom:24px}',
			'.an-periodo{display:flex;gap:8px;align-items:center;flex-wrap:wrap}',
			'html .trazo .an-seg{flex-wrap:wrap}',
			'html .trazo .an-seg button{padding:6px 11px;font-size:12.5px}',
			'.an-rango{display:inline-flex;gap:6px;align-items:center;font-size:12px;color:var(--mut)}',
			'.an-rango input,.an-input{padding:6px 8px;border-radius:8px;border:1px solid var(--line2);background:var(--panel);color:var(--tx);font:inherit;font-size:12px}',
			'.an-per-et{font-size:12px;color:var(--faint)}',
			'.an-card{padding:16px;min-width:0}',
			'.an-card-h{display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;margin-bottom:12px}',
			'.an-card-h h3{margin:0;font-size:15px;font-weight:700}',
			'.an-card-h .sub{font-size:12px;color:var(--faint)}',
			'.an-card-h .right{margin-left:auto}',
			'.an-grid{display:grid;gap:12px}',
			'.an-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px}',
			'html .trazo .an-kpi .lab{display:flex;justify-content:space-between;gap:6px}',
			'html .trazo .an-kpi .val{font-size:26px}',
			'.an-kpi .hint{font-size:11.5px;color:var(--mut);margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}',
			'.an-pill{display:inline-flex;align-items:center;gap:3px;font-size:11px;font-weight:700;padding:2px 7px;border-radius:99px;white-space:nowrap}',
			'.an-vacio{display:grid;place-items:center;color:var(--faint);font-size:12.5px;border:1px dashed var(--line2);border-radius:12px;text-align:center;padding:8px}',
			'.an-tc{position:relative}',
			'.an-tip{position:absolute;top:4px;background:#1f2430;color:#fff;border-radius:10px;padding:7px 11px;font-size:12px;pointer-events:none;z-index:5;box-shadow:0 12px 28px -10px rgba(0,0,0,.45);white-space:nowrap}',
			'.an-tip .t{color:#B8BFCC;font-size:11px}.an-tip .x{font-size:11.5px;color:#D7DCE5}',
			'.an-bl{display:grid;gap:8px}',
			'.an-bl-i{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:3px 10px;border:0;background:transparent;padding:0;text-align:left;font:inherit;color:var(--tx);width:100%}',
			'.an-bl-i[data-an-pick]{cursor:pointer}',
			'.an-bl-i .l{font-size:12.5px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}',
			'.an-bl-i .v{font-size:12.5px;font-weight:700}',
			'.an-bl-i .tr{grid-column:1/-1;height:8px;background:var(--line);border-radius:99px;overflow:hidden}',
			'.an-bl-i .tr i{display:block;height:100%;border-radius:99px}',
			'.an-bl-i .s{grid-column:1/-1;font-size:11px;color:var(--mut)}',
			'.an-heat{position:relative;overflow-x:auto}',
			'.an-heat-g{display:grid;gap:3px}',
			'.an-heat-g .h{font-size:9.5px;color:var(--faint);text-align:center}',
			'.an-heat-g .d{font-size:10.5px;color:var(--mut);align-self:center}',
			'.an-heat-g .c{height:20px;border-radius:4px}',
			'.an-heat-g .c:hover{outline:2px solid var(--tx)}',
			'.an-heat-ley{display:flex;align-items:center;gap:6px;margin-top:8px;font-size:11px;color:var(--mut)}',
			'.an-heat-ley i{width:14px;height:10px;border-radius:3px}',
			'.an-heat-ley .hv{margin-left:auto;color:var(--tx)}',
			'.an-donut{display:flex;gap:16px;align-items:center;flex-wrap:wrap}',
			'.an-donut-l{display:grid;gap:6px}',
			'.an-donut-l div{display:flex;align-items:center;gap:8px;font-size:12.5px}',
			'.an-donut-l i{width:10px;height:10px;border-radius:3px}',
			'.an-hz{display:flex;gap:10px;padding:10px 12px;border-radius:12px;border:1px solid var(--line)}',
			'.an-hz .ic{width:24px;height:24px;border-radius:50%;flex:none;display:grid;place-items:center;color:#fff;font-weight:800;font-size:12px}',
			'.an-hz .t{font-weight:700;font-size:13px}.an-hz .d{font-size:12.5px;color:var(--mut);margin-top:2px}.an-hz .a{font-size:12px;margin-top:4px}',
			'.an-histo{display:flex;align-items:flex-end;gap:6px;height:86px;margin-top:10px}',
			'.an-histo>div{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%}',
			'.an-histo .n{font-size:10px;color:var(--faint)}',
			'.an-histo .b{width:100%;max-width:30px;border-radius:5px 5px 2px 2px;transform-origin:bottom}',
			'.an-histo .l{font-size:9.5px;color:var(--faint);margin-top:4px;white-space:nowrap}',
			'.an-cargando{padding:40px;text-align:center;color:var(--faint)}',
		].map(dentroDeTrazo).join('\n');
		document.head.appendChild(s);
	};
	AN.animar = function (raiz, si) { if (raiz) raiz.classList.toggle('an-quieto', !si); };

	// ─── Piezas básicas ─────────────────────────────────────────────────────
	AN.card = function (titulo, cuerpo, o) {
		o = o || {};
		return '<section class="panel an-card an-rise"' + (o.id ? ' id="' + esc(o.id) + '"' : '') + (o.style ? ' style="' + o.style + '"' : '') + '>' +
			'<div class="an-card-h"><h3>' + esc(titulo) + '</h3>' + (o.sub ? '<span class="sub">' + esc(o.sub) + '</span>' : '') +
			(o.right ? '<span class="right">' + o.right + '</span>' : '') + '</div>' + cuerpo + '</section>';
	};
	AN.vacio = function (alto, texto) {
		return '<div class="an-vacio" style="min-height:' + (alto || 160) + 'px">' + esc(texto || 'Sin datos en este período') + '</div>';
	};
	AN.deltaPill = function (d, unit, compact) {
		unit = unit || '';
		if (!d || d.dif === null || d.dif === undefined || d.dif === 0) {
			return '<span style="font-size:11px;color:var(--faint)">' + (!d || d.anterior === null || d.anterior === undefined ? 'sin base' : '= igual') + '</span>';
		}
		var up = d.dif > 0;
		var c = d.bueno === null || d.bueno === undefined ? 'var(--mut)' : d.bueno ? 'var(--s-done)' : 'var(--s-not)';
		var txt = d.pct !== null && d.pct !== undefined && !compact ? Math.abs(d.pct).toLocaleString('es-CO') + '%' : Math.abs(d.dif).toLocaleString('es-CO') + unit;
		return '<span class="an-pill" title="Antes: ' + esc(AN.fmtNum(d.anterior)) + esc(unit) + '" style="color:' + c + ';background:color-mix(in srgb, ' + c + ' 12%, transparent)">' + (up ? '▲' : '▼') + ' ' + txt + '</span>';
	};
	AN.kpi = function (o) {
		var color = o.color || 'var(--accent)';
		var v = nulo(o.valor) ? '—' : (o.pre || '') + AN.fmtNum(o.valor, o.dec || 0) + (o.suf || '');
		return '<div class="kpi an-kpi an-rise"' + (o.delay ? ' style="animation-delay:' + o.delay + 'ms"' : '') + '>' +
			'<div class="kpi-accent" style="background:' + color + '"></div>' +
			'<div class="lab"><span>' + esc(o.label) + '</span>' + (o.d ? AN.deltaPill(o.d) : '') + '</div>' +
			'<div class="val mono">' + esc(v) + '</div>' +
			(o.spark && o.spark.length > 1 ? AN.spark(o.spark, color, 26) : '') +
			(o.hint ? '<div class="hint" title="' + esc(o.hint) + '">' + esc(o.hint) + '</div>' : '') + '</div>';
	};

	var uid = 0;
	var nid = function (p) { return p + (++uid); };

	AN.spark = function (data, color, alto) {
		color = color || 'var(--accent)'; alto = alto || 32;
		var W = 120, max = Math.max.apply(null, [1].concat(data)), id = nid('sp');
		var line = data.map(function (v, i) {
			return (i ? 'L' : 'M') + ((i / Math.max(1, data.length - 1)) * W).toFixed(1) + ' ' + (alto - 2 - ((Number(v) || 0) / max) * (alto - 4)).toFixed(1);
		}).join(' ');
		return '<svg viewBox="0 0 ' + W + ' ' + alto + '" preserveAspectRatio="none" style="width:100%;height:' + alto + 'px;display:block;margin-top:4px" aria-hidden="true">' +
			'<defs><linearGradient id="' + id + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="' + color + '" stop-opacity="0.25"/><stop offset="100%" stop-color="' + color + '" stop-opacity="0"/></linearGradient></defs>' +
			'<path d="' + line + ' L' + W + ' ' + alto + ' L0 ' + alto + ' Z" fill="url(#' + id + ')"/>' +
			'<path d="' + line + '" fill="none" stroke="' + color + '" stroke-width="1.6" vector-effect="non-scaling-stroke" class="an-draw"/></svg>';
	};

	// ─── Gráfica en el tiempo (área o barras) con tooltip ───────────────────
	var REG = {};
	AN.timeChart = function (data, o) {
		o = o || {};
		var color = o.color || 'var(--accent)', H = o.alto || 220, unit = o.unit || '', kind = o.kind || 'area', meta = o.meta || null;
		var n = (data || []).length;
		if (!n) return AN.vacio(H);
		var W = 720, pad = { t: 14, r: 12, b: 26, l: 38 }, pw = W - pad.l - pad.r, ph = H - pad.t - pad.b;
		var max = Math.max.apply(null, [1, meta || 0].concat(data.map(function (d) { return Number(d.value) || 0; }))) * 1.08;
		var x = function (i) { return pad.l + (n <= 1 ? pw / 2 : (i / (n - 1)) * pw); };
		var bw = Math.max(3, Math.min(28, (pw / Math.max(1, n)) * 0.62));
		var xb = function (i) { return pad.l + (i + 0.5) * (pw / Math.max(1, n)); };
		var y = function (v) { return pad.t + ph - ((Number(v) || 0) / max) * ph; };
		var id = nid('tc');
		var svg = '<defs><linearGradient id="g' + id + '" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="' + color + '" stop-opacity="0.28"/><stop offset="100%" stop-color="' + color + '" stop-opacity="0"/></linearGradient></defs>';
		[0, 0.25, 0.5, 0.75, 1].forEach(function (k) {
			var t = Math.round(max * k);
			svg += '<line x1="' + pad.l + '" x2="' + (W - pad.r) + '" y1="' + y(t) + '" y2="' + y(t) + '" stroke="var(--line)"/>' +
				'<text x="' + (pad.l - 6) + '" y="' + (y(t) + 4) + '" text-anchor="end" font-size="10.5" fill="var(--faint)">' + t.toLocaleString('es-CO') + '</text>';
		});
		if (meta) {
			svg += '<line x1="' + pad.l + '" x2="' + (W - pad.r) + '" y1="' + y(meta) + '" y2="' + y(meta) + '" stroke="var(--mut)" stroke-dasharray="5 4"/>' +
				'<text x="' + (W - pad.r) + '" y="' + (y(meta) - 4) + '" text-anchor="end" font-size="10.5" fill="var(--mut)">meta ' + esc(AN.fmtNum(meta)) + esc(unit) + '</text>';
		}
		if (kind === 'area') {
			var line = data.map(function (d, i) { return (i ? 'L' : 'M') + x(i).toFixed(1) + ' ' + y(d.value).toFixed(1); }).join(' ');
			svg += '<path d="' + line + ' L' + x(n - 1) + ' ' + (pad.t + ph) + ' L' + x(0) + ' ' + (pad.t + ph) + ' Z" fill="url(#g' + id + ')" class="an-fade"/>' +
				'<path d="' + line + '" fill="none" stroke="' + color + '" stroke-width="2" stroke-linejoin="round" class="an-draw"/>';
		} else {
			data.forEach(function (d, i) {
				svg += '<rect data-i="' + i + '" x="' + (xb(i) - bw / 2) + '" y="' + y(d.value) + '" width="' + bw + '" height="' + Math.max(0, pad.t + ph - y(d.value)) + '" rx="' + Math.min(4, bw / 2) + '" fill="' + color + '" class="an-grow" style="animation-delay:' + i * 18 + 'ms;transform-origin:' + xb(i) + 'px ' + (pad.t + ph) + 'px"/>';
			});
		}
		var every = Math.max(1, Math.ceil(n / 10));
		data.forEach(function (d, i) {
			if (i % every === 0 || i === n - 1) svg += '<text x="' + (kind === 'bars' ? xb(i) : x(i)) + '" y="' + (H - 8) + '" text-anchor="middle" font-size="10.5" fill="var(--faint)">' + esc(d.label) + '</text>';
		});
		svg += '<g class="an-hov" pointer-events="none" style="display:none"><line y1="' + pad.t + '" y2="' + (pad.t + ph) + '" stroke="var(--line2)"/>' +
			(kind === 'area' ? '<circle r="5" fill="' + color + '" stroke="var(--panel)" stroke-width="2"/>' : '') + '</g>';
		REG[id] = { data: data, kind: kind, unit: unit, W: W, pad: pad, pw: pw, n: n, x: x, xb: xb, y: y };
		podar();
		return '<div class="an-tc" data-an-tc="' + id + '"><svg viewBox="0 0 ' + W + ' ' + H + '" style="width:100%;height:auto;display:block" role="img" aria-label="Gráfica en el tiempo">' + svg + '</svg><div class="an-tip" style="display:none"></div></div>';
	};
	// Limpia del registro las gráficas que ya no están en la página.
	var podar = function () {
		var ks = Object.keys(REG);
		if (ks.length < 40) return;
		ks.forEach(function (k) { if (!document.querySelector('[data-an-tc="' + k + '"]')) delete REG[k]; });
	};
	var moverTc = function (box, e) {
		var c = REG[box.getAttribute('data-an-tc')];
		if (!c) return;
		var svg = box.querySelector('svg'), r = svg.getBoundingClientRect();
		var px = ((e.clientX - r.left) / r.width) * c.W;
		var i = c.kind === 'bars' ? Math.floor(((px - c.pad.l) / c.pw) * c.n) : Math.round(((px - c.pad.l) / c.pw) * (c.n - 1));
		var hov = box.querySelector('.an-hov'), tip = box.querySelector('.an-tip');
		Array.prototype.forEach.call(box.querySelectorAll('rect[data-i]'), function (b) { b.style.opacity = i >= 0 && i < c.n && +b.getAttribute('data-i') !== i ? '0.45' : '1'; });
		if (!(i >= 0 && i < c.n)) { hov.style.display = 'none'; tip.style.display = 'none'; return; }
		var d = c.data[i], hx = c.kind === 'bars' ? c.xb(i) : c.x(i);
		hov.style.display = '';
		var ln = hov.querySelector('line'); ln.setAttribute('x1', hx); ln.setAttribute('x2', hx);
		var ci = hov.querySelector('circle'); if (ci) { ci.setAttribute('cx', hx); ci.setAttribute('cy', c.y(d.value)); }
		tip.innerHTML = '<div class="t">' + esc(d.label) + '</div><b style="font-size:14px">' + esc(AN.fmtNum(d.value)) + esc(c.unit) + '</b>' +
			(d.extra || []).filter(Boolean).map(function (t) { return '<div class="x">' + esc(t) + '</div>'; }).join('');
		tip.style.left = Math.min(82, Math.max(2, (hx / c.W) * 100 - 9)) + '%';
		tip.style.display = '';
	};
	var salirTc = function (box) {
		var hov = box.querySelector('.an-hov'), tip = box.querySelector('.an-tip');
		if (hov) hov.style.display = 'none';
		if (tip) tip.style.display = 'none';
		Array.prototype.forEach.call(box.querySelectorAll('rect[data-i]'), function (b) { b.style.opacity = '1'; });
	};
	var ultimoTc = null;
	document.addEventListener('mousemove', function (e) {
		var box = e.target.closest ? e.target.closest('[data-an-tc]') : null;
		if (ultimoTc && ultimoTc !== box) salirTc(ultimoTc);
		ultimoTc = box;
		if (box) moverTc(box, e);
		var cel = e.target.closest ? e.target.closest('[data-an-hc]') : null;
		var heat = e.target.closest ? e.target.closest('.an-heat') : null;
		if (heat) {
			var hv = heat.querySelector('.hv');
			if (hv) hv.innerHTML = cel ? cel.getAttribute('data-an-hc') : '';
		}
	});

	// ─── Barras horizontales (ranking) ──────────────────────────────────────
	AN.barList = function (items, o) {
		o = o || {};
		if (!items || !items.length) return AN.vacio(100);
		var max = o.max !== undefined ? o.max : Math.max.apply(null, [1].concat(items.map(function (i) { return Number(i.value) || 0; })));
		var unit = o.unit || '';
		return '<div class="an-bl">' + items.map(function (it, i) {
			var pct = Math.max(0, Math.min(100, ((Number(it.value) || 0) / max) * 100));
			return '<div class="an-bl-i"' + (o.pick ? ' role="button" tabindex="0" data-an-pick="' + esc(o.pick) + '" data-key="' + esc(it.key) + '"' : '') + '>' +
				'<span class="l">' + it.label + '</span><span class="v mono">' + esc(AN.fmtNum(it.value)) + esc(unit) + '</span>' +
				'<span class="tr"><i class="an-bar" style="width:' + pct + '%;background:' + (it.color || o.color || 'var(--accent)') + ';animation-delay:' + i * 40 + 'ms"></i></span>' +
				(it.sub ? '<span class="s">' + esc(it.sub) + '</span>' : '') + '</div>';
		}).join('') + '</div>';
	};

	// ─── Mapa de calor día × hora ───────────────────────────────────────────
	AN.heatmap = function (calor, unit) {
		unit = unit || 'marbetes';
		calor = calor || [];
		var max = 1, act = [];
		calor.forEach(function (row) { (row || []).forEach(function (v, h) { if (v > max) max = v; if (v > 0 && act.indexOf(h) < 0) act.push(h); }); });
		var horas = [];
		if (!act.length) for (var h0 = 0; h0 < 24; h0++) horas.push(h0);
		else {
			var lo = Math.max(0, Math.min.apply(null, act) - 1), hi = Math.min(23, Math.max.apply(null, act) + 1);
			for (var h1 = lo; h1 <= hi; h1++) horas.push(h1);
		}
		var g = '<span></span>' + horas.map(function (h) { return '<span class="h">' + h + '</span>'; }).join('');
		calor.forEach(function (row, d) {
			g += '<span class="d">' + AN.DIAS[d] + '</span>' + horas.map(function (h) {
				var v = (row && row[h]) || 0, k = v / max;
				var bg = v ? 'color-mix(in srgb, var(--accent) ' + Math.round(12 + k * 88) + '%, var(--panel2))' : 'var(--panel2)';
				return '<span class="c" style="background:' + bg + '" title="' + AN.DIAS[d] + ' ' + h + ':00 · ' + v + '" data-an-hc="' + esc('<b>' + AN.DIAS[d] + ' ' + h + ':00</b> · ' + v + ' ' + esc(unit)) + '"></span>';
			}).join('');
		});
		var ley = [0.08, 0.3, 0.55, 0.8, 1].map(function (k) { return '<i style="background:color-mix(in srgb, var(--accent) ' + Math.round(k * 100) + '%, var(--panel2))"></i>'; }).join('');
		return '<div class="an-heat"><div class="an-heat-g" style="grid-template-columns:36px repeat(' + horas.length + ', minmax(20px, 1fr));min-width:' + (horas.length * 23 + 40) + 'px">' + g + '</div>' +
			'<div class="an-heat-ley">menos ' + ley + ' más<span class="hv"></span></div></div>';
	};

	// ─── Dona ───────────────────────────────────────────────────────────────
	AN.donut = function (parts, o) {
		o = o || {};
		var size = o.size || 150, total = parts.reduce(function (s, p) { return s + (Number(p.value) || 0); }, 0);
		var r = size / 2 - 12, c = 2 * Math.PI * r, acc = 0, h = size / 2;
		var svg = '<circle cx="' + h + '" cy="' + h + '" r="' + r + '" fill="none" stroke="var(--line)" stroke-width="16"/>';
		if (total > 0) parts.forEach(function (p) {
			var len = ((Number(p.value) || 0) / total) * c;
			if (len > 0) svg += '<circle cx="' + h + '" cy="' + h + '" r="' + r + '" fill="none" stroke="' + p.color + '" stroke-width="16" stroke-dasharray="' + Math.max(0, len - 2) + ' ' + c + '" stroke-dashoffset="' + (-acc) + '" transform="rotate(-90 ' + h + ' ' + h + ')" class="an-fade"/>';
			acc += len;
		});
		svg += '<text x="50%" y="48%" text-anchor="middle" font-size="22" font-weight="800" fill="var(--tx)">' + esc(o.center !== undefined ? o.center : AN.fmtNum(total)) + '</text>';
		if (o.sub) svg += '<text x="50%" y="62%" text-anchor="middle" font-size="10.5" fill="var(--mut)">' + esc(o.sub) + '</text>';
		return '<div class="an-donut"><svg width="' + size + '" height="' + size + '" viewBox="0 0 ' + size + ' ' + size + '" role="img" aria-label="Distribución">' + svg + '</svg>' +
			'<div class="an-donut-l">' + parts.map(function (p) {
				return '<div><i style="background:' + p.color + '"></i><span style="color:var(--mut)">' + esc(p.label) + '</span><b class="mono" style="margin-left:auto;padding-left:10px">' + AN.fmtNum(p.value) + '</b>' +
					'<span style="font-size:11px;color:var(--faint);width:38px;text-align:right">' + (total ? Math.round(((Number(p.value) || 0) / total) * 100) : 0) + '%</span></div>';
			}).join('') + '</div></div>';
	};

	// ─── Medidor semicircular ───────────────────────────────────────────────
	AN.gauge = function (valor, label, size) {
		size = size || 200;
		var v = Math.max(0, Math.min(100, Number(valor) || 0));
		var r = size / 2 - 14, c = Math.PI * r;
		var color = v >= 80 ? 'var(--s-done)' : v >= 60 ? 'var(--s-active)' : 'var(--s-not)';
		var arco = 'M14 ' + size / 2 + ' A' + r + ' ' + r + ' 0 0 1 ' + (size - 14) + ' ' + size / 2;
		return '<svg width="100%" viewBox="0 0 ' + size + ' ' + (size / 2 + 24) + '" style="max-width:' + size + 'px" role="img" aria-label="' + esc((label || 'Índice') + ' ' + v) + '">' +
			'<path d="' + arco + '" fill="none" stroke="var(--line)" stroke-width="14" stroke-linecap="round"/>' +
			(v > 0 ? '<path d="' + arco + '" fill="none" stroke="' + color + '" stroke-width="14" stroke-linecap="round" stroke-dasharray="' + (v / 100) * c + ' ' + c + '" class="an-fade"/>' : '') +
			'<text x="50%" y="' + (size / 2 - 6) + '" text-anchor="middle" font-size="34" font-weight="800" fill="var(--tx)">' + Math.round(v) + '</text>' +
			(label ? '<text x="50%" y="' + (size / 2 + 16) + '" text-anchor="middle" font-size="11" fill="var(--mut)">' + esc(label) + '</text>' : '') + '</svg>';
	};

	// ─── Histograma vertical ────────────────────────────────────────────────
	AN.histo = function (buckets, color, titulo) {
		var max = Math.max.apply(null, [1].concat(buckets.map(function (b) { return b.count; })));
		return '<div class="an-histo" role="img" aria-label="Distribución' + (titulo ? ' de ' + esc(titulo) : '') + '">' + buckets.map(function (x, i) {
			return '<div title="' + esc(x.label) + ' min: ' + x.count + '"><span class="n">' + (x.count || '') + '</span>' +
				'<span class="b an-grow" style="height:' + (x.count ? Math.max(6, (x.count / max) * 64) : 2) + 'px;background:' + (x.count ? color : 'var(--line)') + ';animation-delay:' + i * 40 + 'ms"></span>' +
				'<span class="l">' + esc(x.label) + '</span></div>';
		}).join('') + '</div>';
	};

	// ─── Radar ──────────────────────────────────────────────────────────────
	AN.radar = function (ejes, series, size) {
		size = size || 220;
		var cx = size / 2, cy = size / 2, R = size / 2 - 30;
		var ang = function (i) { return -Math.PI / 2 + (i / ejes.length) * Math.PI * 2; };
		var pt = function (i, v) { return [cx + Math.cos(ang(i)) * R * (v / 100), cy + Math.sin(ang(i)) * R * (v / 100)]; };
		var s = [25, 50, 75, 100].map(function (k) { return '<polygon points="' + ejes.map(function (_, i) { return pt(i, k).join(','); }).join(' ') + '" fill="none" stroke="var(--line)"/>'; }).join('');
		ejes.forEach(function (e, i) {
			var p = pt(i, 118), q = pt(i, 100);
			s += '<line x1="' + cx + '" y1="' + cy + '" x2="' + q[0] + '" y2="' + q[1] + '" stroke="var(--line)"/><text x="' + p[0] + '" y="' + (p[1] + 3) + '" text-anchor="middle" font-size="10" fill="var(--mut)">' + esc(e) + '</text>';
		});
		(series || []).forEach(function (se) {
			s += '<polygon points="' + se.values.map(function (v, i) { return pt(i, Math.max(0, Math.min(100, Number(v) || 0))).join(','); }).join(' ') + '" fill="' + se.color + '" fill-opacity="0.18" stroke="' + se.color + '" stroke-width="2" class="an-fade"/>';
		});
		return '<svg width="100%" viewBox="0 0 ' + size + ' ' + size + '" style="max-width:' + size + 'px;overflow:visible" role="img" aria-label="Radar de desempeño">' + s + '</svg>';
	};

	// ─── Hallazgo ───────────────────────────────────────────────────────────
	var TONO = { bien: { c: 'var(--s-done)', i: '✓' }, atencion: { c: 'var(--s-active)', i: '!' }, riesgo: { c: 'var(--s-not)', i: '▲' }, info: { c: 'var(--accent)', i: 'i' } };
	AN.hallazgo = function (h) {
		var t = TONO[h.tono] || TONO.info;
		return '<div class="an-hz" style="background:color-mix(in srgb, ' + t.c + ' 6%, var(--panel))"><span class="ic" style="background:' + t.c + '">' + t.i + '</span><div>' +
			'<div class="t">' + esc(h.titulo) + '</div><div class="d">' + esc(h.detalle) + '</div>' + (h.accion ? '<div class="a">→ ' + esc(h.accion) + '</div>' : '') + '</div></div>';
	};
})();
