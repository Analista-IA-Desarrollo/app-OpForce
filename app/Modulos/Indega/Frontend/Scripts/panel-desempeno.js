/*
 * INDEGA nativo · Desempeño (port de mod-desempeno.tsx). Podio, ranking con radar de 5 ejes,
 * comparación lado a lado, quién hace más marbetes e incidencias del periodo.
 * Datos: GET clientes/indega/n/analisis (motor común en PostgreSQL, sin Firebase). Periodo por defecto 7d,
 * con la memoria compartida «siamo:analisis-periodo». Refresca cada 60 s y con cada aviso de Reverb.
 *
 * «⭐ Reconocer» queda deshabilitado: las insignias (armadores.badges) no tienen tabla en PostgreSQL.
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, esc = IDG.esc;
	var AN = IDG.an; // panel-analisis-comun.js (formatos, periodo, piezas SVG)
	var F = AN;
	var L = { delta: AN.deltaPill, spark: AN.spark, radar: AN.radar, vacio: AN.vacio, fechaCorta: AN.fmtFechaHora };
	var per = AN.periodo('7d');

	// ─── Estado de la vista ─────────────────────────────────────────────────
	var EJES = ['Productividad', 'Calidad', 'Tiempo', 'Volumen', 'Constancia'];
	var MEDALLA = ['🥇', '🥈', '🥉'];
	var ui = { buscar: '', orden: 'score', abierto: null, cmp: [], primera: true };
	var datos = null, firma = '', seq = 0;
	var ejesDe = function (f) { var e = f.ejes || {}; return [e.productividad, e.calidad, e.tiempo, e.volumen, e.constancia].map(function (v) { return Number(v) || 0; }); };
	var colorScore = function (s) { return s >= 80 ? 'var(--s-done)' : s >= 60 ? 'var(--s-active)' : 'var(--s-not)'; };
	var inicial = function (n) { return esc(String(n || '?').trim().charAt(0).toUpperCase() || '?'); };
	var primerNombre = function (n) { return String(n || '').split(' ')[0]; };
	var colorDe = function (ar) { return (ar && ar.color) || 'var(--accent)'; };

	var tarjeta = function (titulo, sub, cuerpo, derecha) { return AN.card(titulo, cuerpo, { sub: sub, right: derecha }); };
	var kpi = AN.kpi;

	// ─── Esqueleto (fijo: los controles no se repintan y no pierden el foco) ──
	P.vista.innerHTML = '<style>' +
		'@keyframes dsFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}@keyframes dsShine{0%{background-position:-200% 0}100%{background-position:200% 0}}' +
		'#idg .ds-tabla td{padding:9px 10px;border-bottom:1px solid var(--line);text-align:right;vertical-align:middle}#idg .ds-tabla th{padding:9px 10px;font-size:10.5px;color:var(--faint);text-transform:uppercase;white-space:nowrap;text-align:right}' +
		'#idg .ds-tabla tr.fila{cursor:pointer}#idg .ds-tabla tr.fila:hover{background:color-mix(in srgb,var(--accent) 4%,transparent)}' +
		'#idg .ds-mini{border:1px solid var(--line);border-radius:10px;padding:8px 10px;background:var(--panel)}#idg .ds-mini .l{font-size:10.5px;color:var(--faint);font-weight:700;text-transform:uppercase}#idg .ds-mini .v{font-size:16px;font-weight:800}#idg .ds-mini .s{font-size:11px;color:var(--mut)}' +
		'#idg .ds-det{display:grid;grid-template-columns:minmax(200px,240px) 1fr;gap:16px;align-items:center}#idg .ds-cmp{display:grid;grid-template-columns:minmax(220px,280px) 1fr;gap:18px;align-items:center}' +
		'#idg .ds-quien{display:grid;grid-template-columns:28px minmax(140px,1.2fr) 3fr 120px;gap:10px;align-items:center}' +
		'@media (max-width:760px){#idg .ds-det,#idg .ds-cmp{grid-template-columns:1fr}#idg .ds-quien{grid-template-columns:24px 1fr 90px}#idg .ds-quien .barra{grid-column:1/-1}}' +
		'@media (prefers-reduced-motion:reduce){#idg [data-flota],#idg [data-brillo]{animation:none!important}}' +
		'</style>' +
		'<div class="an-vista">' +
		'<div class="viewhead" style="margin-bottom:0"><h1>Desempeño</h1><span class="who">Quién lidera, por qué y cómo mejorar. Todo sale de los marbetes reales.</span></div>' +
		'<div id="ds-per" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"></div>' +
		'<div id="ds-kpis" class="an-kpis" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr))"><div class="an-cargando" style="grid-column:1/-1">Cargando desempeño…</div></div>' +
		'<div id="ds-podio"></div>' +
		'<section class="panel" style="padding:16px"><div style="display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;margin-bottom:12px"><h3 style="margin:0;font-size:15px;font-weight:700">Ranking</h3>' +
		'<span style="font-size:12px;color:var(--faint)">Toca una fila para ver el radar · marca 2 para compararlos</span><span style="margin-left:auto;display:flex;gap:6px;flex-wrap:wrap">' +
		'<select id="ds-orden" class="idg-sel" aria-label="Ordenar"><option value="score">Orden: score</option><option value="undHora">Orden: unidades/hora</option><option value="marbetes">Orden: marbetes</option><option value="calidad">Orden: calidad</option></select>' +
		'<input id="ds-buscar" class="idg-sel" type="search" placeholder="Buscar armador o cédula…" style="width:190px" aria-label="Buscar armador o cédula"></span></div><div id="ds-ranking"></div></section>' +
		'<div id="ds-cmp"></div><div id="ds-quien"></div><div id="ds-inc"></div></div>';

	// ─── Selector de periodo (compartido) ───────────────────────────────────
	AN.estilos();
	var selector = AN.selector(IDG.$('#ds-per'), per, function () { cargar(true); });

	// ─── Secciones ──────────────────────────────────────────────────────────
	function pintarKpis() {
		var a = datos.actual, b = datos.anterior, k = a.kpis, d = datos.deltas || {};
		var pa = a.porArmador || [], pb = (b && b.porArmador) || [];
		var prom = pa.length ? Math.round(pa.reduce(function (s, f) { return s + f.score; }, 0) / pa.length) : 0;
		var prev = pb.length ? Math.round(pb.reduce(function (s, f) { return s + f.score; }, 0) / pb.length) : null;
		var mejor = pa.slice().sort(function (x, y) { return y.undHora - x.undHora; })[0];
		IDG.$('#ds-kpis').innerHTML =
			kpi({ label: 'Score promedio del equipo', valor: prom, d: { valor: prom, anterior: prev, dif: prev === null ? null : prom - prev, pct: null, bueno: prev === null ? null : prom >= prev }, hint: pa.length + ' armadores con actividad' }) +
			kpi({ label: 'Unidades por hora', valor: k.undHora, d: d.undHora, hint: mejor ? 'Mejor: ' + primerNombre(mejor.armador.name) + ' ' + F.fmtNum(mejor.undHora) + ' und/h' : '', color: '#2a78d6', delay: 60 }) +
			kpi({ label: 'Marbetes terminados', valor: k.terminados, d: d.terminados, hint: F.fmtNum(k.unidades) + ' unidades', color: '#1baf7a', spark: (a.serie || []).map(function (p) { return p.terminados; }), delay: 120 }) +
			kpi({ label: 'Incidencias', valor: k.incidencias, d: d.incidencias, hint: k.tasaIncidencia + '% de productos · ' + k.incidenciasAbiertas + ' abiertas', color: 'var(--s-inc)', delay: 180 });
	}

	function pintarPodio() {
		var top = (datos.actual.porArmador || []).slice(0, 3), cuerpo;
		if (!top.length) cuerpo = L.vacio(160, 'Sin armadores con marbetes terminados en este periodo');
		else {
			cuerpo = '<div style="display:grid;grid-template-columns:1fr 1.15fr 1fr;gap:14px;align-items:end;max-width:760px;margin:0 auto">' + [1, 0, 2].map(function (ri) {
				var f = top[ri]; if (!f) return '<div></div>';
				var alto = ri === 0 ? 150 : ri === 1 ? 112 : 92, borde = ri === 0 ? '#f59e0b' : ri === 1 ? '#94a3b8' : '#ea8a4a';
				return '<button type="button" data-ver="' + esc(f.armador.id) + '" class="an-rise" style="animation-delay:' + ri * 120 + 'ms;border:0;background:transparent;cursor:pointer;text-align:center;color:var(--tx);font:inherit;padding:0">' +
					'<div style="font-size:28px' + (ri === 0 ? ';animation:dsFloat 2.6s ease-in-out infinite" data-flota="1' : '') + '">' + MEDALLA[ri] + '</div>' +
					'<div style="width:60px;height:60px;border-radius:16px;margin:6px auto;display:grid;place-items:center;background:' + colorDe(f.armador) + ';color:#fff;font-weight:900;font-size:22px;border:3px solid ' + borde + '">' + inicial(f.armador.name) + '</div>' +
					'<div style="font-weight:800;font-size:13px">' + esc(f.armador.name) + '</div>' +
					'<div style="font-size:11px;color:var(--mut)">' + f.marbetes + ' marbetes · ' + F.fmtNum(f.undHora) + ' und/h</div>' +
					'<div style="height:' + alto + 'px;margin-top:8px;border-radius:14px 14px 0 0;border:1px solid ' + borde + ';border-bottom:0;background:linear-gradient(180deg,color-mix(in srgb,' + borde + ' 28%,var(--panel)),var(--panel2));display:flex;flex-direction:column;justify-content:flex-end;align-items:center;padding-bottom:10px;position:relative;overflow:hidden">' +
					(ri === 0 ? '<div data-brillo="1" style="position:absolute;inset:0;background:linear-gradient(90deg,transparent,rgba(255,255,255,.35),transparent);background-size:200% 100%;animation:dsShine 2.4s linear infinite"></div>' : '') +
					'<b class="mono" style="font-size:26px;position:relative" data-cuenta="' + f.score + '">' + (ui.primera ? 0 : f.score) + '</b><span style="font-size:10px;color:var(--mut);font-weight:700;position:relative">SCORE</span></div></button>';
			}).join('') + '</div>';
		}
		IDG.$('#ds-podio').innerHTML = tarjeta('Podio del periodo', 'Toca a alguien para ver su detalle', cuerpo);
		if (ui.primera) contar(IDG.$$('#ds-podio [data-cuenta]'));
	}
	/** Número animado (CountUp) solo en la primera carga. */
	function contar(els) {
		var t0 = performance.now();
		var paso = function (t) {
			var k = Math.min(1, (t - t0) / 900), e = 1 - Math.pow(1 - k, 3);
			els.forEach(function (el) { el.textContent = Math.round(Number(el.getAttribute('data-cuenta')) * e).toLocaleString('es-CO'); });
			if (k < 1) requestAnimationFrame(paso);
		};
		requestAnimationFrame(paso);
	}

	function filasOrdenadas() {
		var q = ui.buscar.trim().toLowerCase();
		var r = (datos.actual.porArmador || []).filter(function (f) { return !q || String(f.armador.name || '').toLowerCase().indexOf(q) >= 0 || String(f.armador.cedula || '').indexOf(q) >= 0; });
		if (ui.orden === 'undHora') r = r.slice().sort(function (x, y) { return y.undHora - x.undHora; });
		if (ui.orden === 'marbetes') r = r.slice().sort(function (x, y) { return y.marbetes - x.marbetes; });
		if (ui.orden === 'calidad') r = r.slice().sort(function (x, y) { return x.tasaIncidencia - y.tasaIncidencia || y.marbetes - x.marbetes; });
		return r;
	}

	function detalle(f) {
		var mini = [
			['Productividad', f.ejes.productividad, F.fmtNum(f.undHora) + ' und/h'],
			['Calidad', f.ejes.calidad, f.tasaIncidencia + '% incidencias'],
			['Tiempo', f.ejes.tiempo, f.minProm ? f.minProm + ' min/marbete' : '—'],
			['Volumen', f.ejes.volumen, f.marbetes + ' marbetes · ' + F.fmtNum(f.unidades) + ' und'],
			['Constancia', f.ejes.constancia, 'tramos del periodo con actividad'],
			['Transición', f.transicionProm !== null && f.transicionProm !== undefined ? F.fmtMin(f.transicionProm) : '—', 'entre marbetes'],
			['Puntos de juego', F.fmtNum(f.puntos || 0), 'en el periodo'],
			['Último marbete', L.fechaCorta(f.ultimoFin), ''],
		];
		return '<tr class="ds-abierta"><td colspan="10" style="background:var(--panel2);padding:14px;text-align:left"><div class="ds-det">' +
			L.radar(EJES, [{ label: f.armador.name, values: ejesDe(f), color: f.armador.color || '#2a78d6' }], 230) +
			'<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:8px">' + mini.map(function (m) {
				return '<div class="ds-mini"><div class="l">' + m[0] + '</div><div class="v mono">' + esc(m[1]) + '</div>' + (m[2] ? '<div class="s">' + esc(m[2]) + '</div>' : '') + '</div>';
			}).join('') + '</div></div></td></tr>';
	}

	function pintarRanking() {
		var filas = filasOrdenadas(), prev = {};
		((datos.anterior && datos.anterior.porArmador) || []).forEach(function (f) { prev[f.armador.id] = f; });
		var box = IDG.$('#ds-ranking');
		AN.animar(P.vista, ui.primera);
		if (!filas.length) { box.innerHTML = L.vacio(140, ui.buscar ? 'Nadie coincide con «' + ui.buscar + '»' : 'Sin armadores con marbetes terminados en este periodo'); return; }
		var cab = ['#', 'Armador', 'Score', 'Und/h', 'Marbetes', 'Min/marbete', 'En meta', 'Incid.', 'Tendencia', ''];
		box.innerHTML = '<div style="overflow-x:auto"><table class="ds-tabla" style="width:100%;border-collapse:collapse;font-size:13px"><thead><tr style="background:var(--panel2)">' +
			cab.map(function (h, i) { return '<th style="' + (i > 1 && i < 9 ? '' : 'text-align:left') + '">' + h + '</th>'; }).join('') + '</tr></thead><tbody>' +
			filas.map(function (f, i) {
				var id = String(f.armador.id), p = prev[f.armador.id], ds = p ? f.score - p.score : null;
				var abierto = ui.abierto === id, enCmp = ui.cmp.indexOf(id) >= 0;
				var fams = f.familias || [];
				return '<tr class="fila" data-fila="' + esc(id) + '" style="' + (abierto || enCmp ? 'background:color-mix(in srgb,var(--accent) 6%,transparent)' : '') + '">' +
					'<td style="text-align:left">' + (i < 3 ? MEDALLA[i] : '<span class="mono" style="color:var(--faint)">' + (i + 1) + '</span>') + '</td>' +
					'<td style="text-align:left"><div style="display:flex;align-items:center;gap:8px"><span style="width:28px;height:28px;border-radius:8px;display:grid;place-items:center;background:' + colorDe(f.armador) + ';color:#fff;font-weight:800;flex:none">' + inicial(f.armador.name) + '</span>' +
					'<div style="min-width:0"><div style="font-weight:700;white-space:nowrap">' + esc(f.armador.name) + '</div><div style="font-size:11px;color:var(--faint)">' + esc(fams.slice(0, 3).join(', ')) + (fams.length > 3 ? '…' : '') + '</div></div></div></td>' +
					'<td><b class="mono" style="color:' + colorScore(f.score) + '">' + f.score + '</b>' + (ds ? '<span style="font-size:10.5px;margin-left:4px;color:' + (ds > 0 ? 'var(--s-done)' : 'var(--s-not)') + '">' + (ds > 0 ? '▲' : '▼') + Math.abs(ds) + '</span>' : '') + '</td>' +
					'<td class="mono">' + F.fmtNum(f.undHora) + '</td><td class="mono">' + f.marbetes + '</td><td class="mono">' + (f.minProm !== null && f.minProm !== undefined ? f.minProm : '—') + '</td>' +
					'<td class="mono">' + (f.enMeta !== null && f.enMeta !== undefined ? f.enMeta + '%' : '—') + '</td>' +
					'<td class="mono" style="' + (f.tasaIncidencia >= 8 ? 'color:var(--s-not)' : '') + '">' + f.incidencias + ' <span style="font-size:10.5px;color:var(--faint)">(' + f.tasaIncidencia + '%)</span></td>' +
					'<td style="width:90px">' + ((f.serie || []).length > 1 ? L.spark(f.serie, colorDe(f.armador), 22) : '') + '</td>' +
					'<td style="white-space:nowrap"><button type="button" class="btn sm" disabled title="Aún no disponible: los reconocimientos todavía no se guardan en la base de datos" style="font-size:11px">⭐ Reconocer</button> ' +
					'<button type="button" class="btn sm' + (enCmp ? ' primary' : '') + '" data-cmp="' + esc(id) + '" style="font-size:11px">' + (enCmp ? '✓ Comparar' : 'Comparar') + '</button></td></tr>' +
					(abierto ? detalle(f) : '');
			}).join('') + '</tbody></table></div>';
	}

	function pintarComparacion() {
		AN.animar(P.vista, ui.primera);
		var box = IDG.$('#ds-cmp'), pa = datos.actual.porArmador || [];
		var buscar = function (id) { return pa.filter(function (f) { return String(f.armador.id) === id; })[0]; };
		var x = ui.cmp.length === 2 ? buscar(ui.cmp[0]) : null, y = ui.cmp.length === 2 ? buscar(ui.cmp[1]) : null;
		if (!x || !y) { box.innerHTML = ''; return; }
		var filas = [
			['Score', 'score', '', true], ['Unidades por hora', 'undHora', '', true], ['Marbetes', 'marbetes', '', true], ['Unidades', 'unidades', '', true],
			['Min. por marbete', 'minProm', ' min', false], ['% en meta', 'enMeta', '%', true], ['% incidencias', 'tasaIncidencia', '%', false], ['Transición', 'transicionProm', ' min', false],
		];
		var val = function (f, k) { var v = f[k]; return v === null || v === undefined ? null : Number(v); };
		var cel = function (v, u, gana) { return '<td class="mono" style="padding:7px 6px;text-align:right;font-weight:700;' + (gana ? 'color:var(--s-done)' : '') + '">' + (v === null ? '—' : F.fmtNum(v) + u) + '</td>'; };
		var ley = function (c, n) { return '<span><i style="display:inline-block;width:10px;height:10px;border-radius:3px;background:' + c + '"></i> ' + esc(primerNombre(n)) + '</span>'; };
		box.innerHTML = tarjeta(x.armador.name + ' vs ' + y.armador.name, 'Verde = mejor en esa métrica',
			'<div class="ds-cmp"><div>' + L.radar(EJES, [{ label: x.armador.name, values: ejesDe(x), color: '#2a78d6' }, { label: y.armador.name, values: ejesDe(y), color: '#eb6834' }], 260) +
			'<div style="display:flex;gap:12px;justify-content:center;font-size:12px">' + ley('#2a78d6', x.armador.name) + ley('#eb6834', y.armador.name) + '</div></div>' +
			'<table style="width:100%;border-collapse:collapse;font-size:13px"><thead><tr><th></th><th style="text-align:right;padding:6px;color:#2a78d6">' + esc(primerNombre(x.armador.name)) + '</th><th style="text-align:right;padding:6px;color:#eb6834">' + esc(primerNombre(y.armador.name)) + '</th></tr></thead><tbody>' +
			filas.map(function (r) {
				var vx = val(x, r[1]), vy = val(y, r[1]);
				var gx = vx !== null && vy !== null && vx !== vy && (r[3] ? vx > vy : vx < vy), gy = vx !== null && vy !== null && vx !== vy && !gx;
				return '<tr style="border-bottom:1px solid var(--line)"><td style="padding:7px 6px;color:var(--mut)">' + r[0] + '</td>' + cel(vx, r[2], gx) + cel(vy, r[2], gy) + '</tr>';
			}).join('') + '</tbody></table></div>',
			'<button type="button" class="btn ghost sm" data-limpiar="1">Limpiar</button>');
	}

	function pintarQuien() {
		var pa = (datos.actual.porArmador || []).slice().sort(function (x, y) { return y.marbetes - x.marbetes; }), cuerpo;
		if (!pa.length) cuerpo = L.vacio(120);
		else {
			var max = pa[0].marbetes || 1;
			cuerpo = '<div style="display:grid;gap:8px">' + pa.map(function (f, i) {
				var tom = Math.min(f.marbetes, f.tomados || 0), asig = Math.max(0, f.marbetes - tom);
				return '<div class="ds-quien"><span class="mono" style="color:var(--faint);font-weight:700">' + (i + 1) + '</span>' +
					'<span style="font-weight:700;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + esc(f.armador.name) + '</span>' +
					'<span class="barra" style="display:flex;height:14px;border-radius:99px;overflow:hidden;background:var(--line)" title="' + tom + ' tomados por su cuenta · ' + asig + ' asignados">' +
					'<span class="an-bar" style="width:' + (tom / max * 100) + '%;background:#2a78d6;animation-delay:' + i * 30 + 'ms"></span>' +
					'<span class="an-bar" style="width:' + (asig / max * 100) + '%;background:#eda100;' + (asig > 0 && tom > 0 ? 'border-left:2px solid var(--panel);' : '') + 'animation-delay:' + i * 30 + 'ms"></span></span>' +
					'<span class="mono" style="text-align:right;font-size:12.5px"><b>' + f.marbetes + '</b> · ' + F.fmtNum(f.unidades) + ' und</span></div>';
			}).join('') +
				'<div style="display:flex;gap:14px;font-size:11.5px;color:var(--mut);margin-top:4px;flex-wrap:wrap"><span><i style="display:inline-block;width:10px;height:10px;border-radius:3px;background:#2a78d6"></i> Tomados por su cuenta</span><span><i style="display:inline-block;width:10px;height:10px;border-radius:3px;background:#eda100"></i> Asignados directo</span></div></div>';
		}
		IDG.$('#ds-quien').innerHTML = tarjeta('¿Quién hace más marbetes?', 'Tomados por su cuenta (escaneando) vs asignados directo', cuerpo);
	}

	function pintarIncidencias() {
		var a = datos.actual, its = a.incidencias || [], cuerpo;
		if (!its.length) cuerpo = L.vacio(90, 'Sin incidencias en este periodo ✨');
		else {
			cuerpo = '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:10px">' + its.slice(0, 12).map(function (it) {
				var c = it.resueltoAt ? 'var(--s-done)' : 'var(--s-inc)';
				return '<div style="border:1px solid var(--line);border-left:4px solid ' + c + ';border-radius:12px;padding:10px;background:var(--panel2)">' +
					'<div style="display:flex;justify-content:space-between;gap:8px"><b style="font-size:12.5px">' + esc(it.zonaCode || '—') + ' · ' + esc(it.codigo || '') + '</b>' +
					'<span style="font-size:10.5px;font-weight:700;color:' + c + ';white-space:nowrap">' + (it.resueltoAt ? 'Resuelta en ' + F.fmtMin(it.minutosResolucion) : 'Abierta') + '</span></div>' +
					'<div style="font-size:12px;color:var(--mut);margin-top:4px">' + esc(it.descripcion || '') + '</div>' +
					(it.nota ? '<div style="font-size:12px;margin-top:2px">“' + esc(it.nota) + '”</div>' : '') +
					'<div style="font-size:11px;color:var(--faint);margin-top:4px">' + esc(it.armadorName || '—') + (it.reportadoAt ? ' · ' + L.fechaCorta(it.reportadoAt) : '') + '</div></div>';
			}).join('') + '</div>' +
				(its.length > 12 ? '<div style="font-size:12px;color:var(--faint);margin-top:8px">y ' + (its.length - 12) + ' más — el detalle completo está en Reportes → Incidencias y despacho.</div>' : '');
		}
		IDG.$('#ds-inc').innerHTML = tarjeta('Incidencias del periodo', its.length + ' reportes · ' + (a.kpis.incidenciasAbiertas || 0) + ' sin resolver', cuerpo);
	}

	function pintarTodo() {
		selector.etiqueta((datos.periodo && datos.periodo.etiqueta) || '');
		AN.animar(P.vista, ui.primera);
		pintarKpis(); pintarPodio(); pintarRanking(); pintarComparacion(); pintarQuien(); pintarIncidencias();
		ui.primera = false;
	}

	// ─── Eventos ────────────────────────────────────────────────────────────
	IDG.$('#ds-orden').addEventListener('change', function (e) { ui.orden = e.target.value; if (datos) pintarRanking(); });
	IDG.$('#ds-buscar').addEventListener('input', function (e) { ui.buscar = e.target.value; if (datos) pintarRanking(); });
	P.vista.addEventListener('click', function (e) {
		if (!datos) return;
		var c = e.target.closest('[data-cmp]');
		if (c) {
			var id = c.getAttribute('data-cmp'), i = ui.cmp.indexOf(id);
			ui.cmp = i >= 0 ? ui.cmp.filter(function (x) { return x !== id; }) : ui.cmp.length >= 2 ? [ui.cmp[1], id] : ui.cmp.concat([id]);
			pintarRanking(); pintarComparacion();
			if (ui.cmp.length === 2) { var box = IDG.$('#ds-cmp'); if (box.firstChild && box.firstChild.scrollIntoView) box.firstChild.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
			return;
		}
		if (e.target.closest('[data-limpiar]')) { ui.cmp = []; pintarRanking(); pintarComparacion(); return; }
		var v = e.target.closest('[data-ver]');
		if (v) {
			ui.abierto = v.getAttribute('data-ver'); ui.buscar = ''; IDG.$('#ds-buscar').value = ''; pintarRanking();
			var fila = IDG.$('#ds-ranking [data-fila="' + ui.abierto.replace(/"/g, '') + '"]'); if (fila && fila.scrollIntoView) fila.scrollIntoView({ behavior: 'smooth', block: 'center' });
			return;
		}
		if (e.target.closest('button')) return;
		var f = e.target.closest('[data-fila]');
		if (f) { var fid = f.getAttribute('data-fila'); ui.abierto = ui.abierto === fid ? null : fid; pintarRanking(); }
	});

	// ─── Datos ──────────────────────────────────────────────────────────────
	function cargar(forzar) {
		var mio = ++seq;
		if (forzar) { firma = ''; ui.primera = true; }
		return IDG.api(AN.url('analisis', per)).then(function (j) {
			if (mio !== seq) return; // llegó una respuesta más nueva
			var f = JSON.stringify([j.periodo && j.periodo.etiqueta, j.actual, j.anterior, j.deltas]);
			if (f === firma) return; // nada cambió: no se repinta (sin parpadeo)
			firma = f; datos = j;
			pintarTodo();
		}).catch(function (err) {
			if (mio !== seq) return;
			if (!datos) IDG.$('#ds-kpis').innerHTML = '<div class="alert warn" style="grid-column:1/-1">No se pudo cargar el desempeño: ' + esc(err.message) + '</div>';
			else IDG.toast('No se pudo actualizar el desempeño: ' + err.message, 'warn');
		});
	}
	// Exponer lo puro para pruebas (node) sin tocar el DOM.
	IDG.desempeno = { cargar: cargar, ui: ui, pintarTodo: function (j) { datos = j; pintarTodo(); } };

	cargar(true);
	AN.vivo(function () { cargar(false); });
})();
