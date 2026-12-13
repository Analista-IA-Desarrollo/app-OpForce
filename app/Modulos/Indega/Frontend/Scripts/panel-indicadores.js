/*
 * INDEGA nativo · Indicadores (port de mod-indicadores.tsx). El tablero de salud de la operación:
 * índice operativo con sus factores, acciones recomendadas, KPIs con variación y sparkline, tiempos
 * operativos (histogramas), tendencia, familias, armadores y estado de los marbetes del periodo.
 * Datos: GET n/analisis (motor PHP sobre PostgreSQL). Periodo por defecto 7d.
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, AN = IDG.an, esc = IDG.esc;
	AN.estilos();

	var st = AN.periodo('7d');
	var ui = { recOpen: true };
	var datos = null, firma = '', pedido = 0, animarProx = true;

	P.vista.innerHTML = '<div class="an-vista"><div class="viewhead" style="margin:0"><h1>Indicadores</h1>' +
		'<span class="who">La salud de la operación en un vistazo, comparada con el período anterior.</span></div>' +
		'<div id="an-per"></div><div id="an-cuerpo"><div class="an-cargando">Cargando indicadores…</div></div></div>';
	var cuerpo = document.getElementById('an-cuerpo');
	var sel = AN.selector(document.getElementById('an-per'), st, function () { animarProx = true; cargar(); });

	var oper = null;   // indicadores del día completo (muelles, patio, cargue, auditoría, retornos…)
	function cargar() {
		var n = ++pedido;
		IDG.api(AN.url('analisis/operacion', st)).then(function (o) { if (n !== pedido) return; oper = o; if (datos) pintar(); }).catch(function () { oper = null; });
		return IDG.api(AN.url('analisis', st)).then(function (d) {
			if (n !== pedido) return;
			sel.etiqueta(d.periodo ? d.periodo.etiqueta : '');
			var f = JSON.stringify([d.periodo && d.periodo.id, d.periodo && d.periodo.desde, d.actual, d.anterior, d.hallazgos]);
			if (f === firma && !animarProx) return;
			firma = f; datos = d;
			pintar();
		}).catch(function (e) {
			if (n !== pedido) return;
			if (!datos) cuerpo.innerHTML = AN.vacio(200, 'No se pudieron cargar los indicadores: ' + e.message);
			else console.warn('INDEGA indicadores:', e.message);
		});
	}

	var colVal = function (v) { return v >= 80 ? 'var(--s-done)' : v >= 60 ? 'var(--s-active)' : 'var(--s-not)'; };

	function deltaPts(d) {
		if (!d || d.dif === null || d.dif === undefined || d.dif === 0) return '<span style="font-size:12px;color:var(--faint)">—</span>';
		return '<b style="font-size:12px;color:' + (d.bueno ? 'var(--s-done)' : 'var(--s-not)') + '">' + (d.dif > 0 ? '▲' : '▼') + ' ' + AN.fmtNum(Math.abs(d.dif)) + ' pts</b>';
	}

	function tiempoCard(titulo, sub, valor, ant, muestras, color, cortes) {
		muestras = muestras || [];
		var cuerpoT;
		if (valor === null || valor === undefined) cuerpoT = AN.vacio(120, 'Sin datos en este período');
		else {
			var mejora = ant !== null && ant !== undefined && ant > 0 ? Math.round(((ant - valor) / ant) * 100) : null;
			cuerpoT = '<div style="display:flex;align-items:baseline;gap:10px;flex-wrap:wrap"><span class="mono" style="font-size:30px;font-weight:900;color:' + color + '">' + AN.fmtMin(valor) + '</span>' +
				'<span style="font-size:12px;color:var(--mut)">promedio · ' + AN.fmtNum(muestras.length) + ' casos</span>' +
				(mejora ? '<b style="margin-left:auto;font-size:12px;color:' + (mejora > 0 ? 'var(--s-done)' : 'var(--s-not)') + '" title="Frente al período anterior">' + (mejora > 0 ? '▼' : '▲') + ' ' + Math.abs(mejora) + '%</b>' : '') + '</div>' +
				AN.histo(AN.histograma(muestras, cortes), color, titulo);
		}
		return AN.card(titulo, cuerpoT, { sub: sub });
	}

	function pintar() {
		if (!datos) return;
		AN.animar(cuerpo, animarProx);
		animarProx = false;
		var a = datos.actual, b = datos.anterior || { kpis: {} }, k = a.kpis, kb = b.kpis || {}, D = datos.deltas || {}, cfg = a.metas || {};
		var serie = a.serie || [];
		var h = '';

		// ═══ Índice + factores ═══
		var factores = [
			{ name: 'Cumplimiento', val: k.cumplimiento, hint: AN.fmtNum(k.terminados) + ' de ' + AN.fmtNum(k.creados) + ' marbetes', peso: '35 %', icon: '✓' },
			{ name: 'Tiempo', val: k.fTiempo, hint: k.enMeta !== null && k.enMeta !== undefined ? k.enMeta + '% de marbetes en su tiempo esperado' + (k.rendimiento !== null && k.rendimiento !== undefined ? ' · rendimiento ' + k.rendimiento + '%' : '') : 'Configura las und/h (general o por familia)', peso: '25 %', icon: '◷' },
			{ name: 'Calidad', val: Math.max(0, Math.round(100 - (Number(k.tasaIncidencia) || 0) * 4)), hint: AN.fmtNum(k.tasaIncidencia) + '% de productos con incidencia', peso: '25 %', icon: '★' },
			{ name: 'Ritmo', val: cfg.metaUndHora ? Math.min(100, Math.round((k.undHora / cfg.metaUndHora) * 100)) : k.undHora ? 75 : 0, hint: AN.fmtNum(k.undHora) + ' und/h' + (cfg.metaUndHora ? ' · meta ' + AN.fmtNum(cfg.metaUndHora) : ''), peso: '15 %', icon: '⚡' },
		];
		var etiquetaIndice = k.indice >= 80 ? 'Óptimo' : k.indice >= 60 ? 'Estable' : k.terminados ? 'Crítico' : 'Sin datos';
		var minis = [['Familias', k.familiasActivas], ['Marbetes', k.terminados], ['Armadores', k.armadoresActivos]].map(function (x) {
			return '<div style="background:var(--panel2);border:1px solid var(--line);border-radius:10px;padding:7px 4px"><div style="font-size:10px;font-weight:700;color:var(--faint);text-transform:uppercase">' + x[0] + '</div>' +
				'<div class="mono" style="font-size:16px;font-weight:800">' + AN.fmtNum(x[1]) + '</div></div>';
		}).join('');
		var facts = factores.map(function (f, i) {
			var v = Number(f.val) || 0, col = colVal(v);
			return '<div class="an-rise" style="animation-delay:' + i * 80 + 'ms;border:1px solid var(--line);border-radius:12px;padding:10px 12px;background:var(--panel2)">' +
				'<div style="display:flex;align-items:center;gap:10px"><span style="width:30px;height:30px;border-radius:9px;display:grid;place-items:center;background:' + col + ';color:#fff;font-weight:900;flex:none">' + f.icon + '</span>' +
				'<div style="flex:1;min-width:0"><div style="font-weight:800;font-size:13px">' + f.name + ' <span style="font-size:10.5px;color:var(--faint);font-weight:600">· peso ' + f.peso + '</span></div>' +
				'<div style="font-size:11.5px;color:var(--mut)">' + esc(f.hint) + '</div></div>' +
				'<b class="mono" style="font-size:18px;color:' + col + '">' + Math.round(v) + '%</b></div>' +
				'<div style="height:7px;background:var(--line);border-radius:99px;overflow:hidden;margin-top:8px"><div class="an-bar" style="height:100%;width:' + Math.max(0, Math.min(100, v)) + '%;background:' + col + ';border-radius:99px"></div></div></div>';
		}).join('');
		h += '<div class="panel an-rise an-ind-top" style="padding:18px;display:grid;gap:18px;background:radial-gradient(600px 300px at 0% 0%, color-mix(in srgb, var(--accent) 10%, transparent), transparent 60%), var(--panel)">' +
			'<div style="text-align:center"><div style="font-size:11px;font-weight:800;letter-spacing:.08em;color:var(--faint);text-transform:uppercase">Índice operativo</div>' +
			AN.gauge(k.indice, etiquetaIndice) +
			'<div style="display:flex;justify-content:center;gap:6px;margin-top:4px"><span style="font-size:12px;color:var(--mut)">vs. período anterior</span>' + deltaPts(D.indice) + '</div>' +
			'<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-top:12px">' + minis + '</div></div>' +
			'<div style="display:grid;gap:10px;align-content:start"><div style="font-weight:800;font-size:14px">Factores del índice <span style="font-size:11px;color:var(--faint);font-weight:500">· cada uno pesa lo indicado</span></div>' + facts + '</div></div>';

		// ═══ Acciones recomendadas ═══
		var hall = datos.hallazgos || a.hallazgos || [];
		h += AN.card('Acciones recomendadas', ui.recOpen ? '<div class="an-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(300px,100%),1fr));gap:8px">' + hall.map(AN.hallazgo).join('') + '</div>' : '', {
			sub: 'Calculadas con tus datos, priorizadas por impacto',
			right: '<button type="button" class="btn ghost sm" data-rec>' + (ui.recOpen ? 'Ocultar' : 'Ver') + '</button>',
		});

		// ═══ KPIs ═══
		var col = function (c) { return serie.map(function (p) { return Number(p[c]) || 0; }); };
		h += '<div class="an-kpis" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">' +
			AN.kpi({ delay: 0, label: 'Marbetes terminados', valor: k.terminados, d: D.terminados, hint: AN.fmtNum(k.pendientes) + ' pendientes · ' + k.cumplimiento + '% cumplimiento', spark: col('terminados') }) +
			AN.kpi({ delay: 60, label: 'Unidades armadas', valor: k.unidades, d: D.unidades, hint: AN.fmtNum(k.productos) + ' productos marcados', spark: col('unidades'), color: '#2a78d6' }) +
			AN.kpi({ delay: 120, label: 'Unidades por hora', valor: k.undHora, d: D.undHora, hint: AN.fmtNum(k.horasEfectivas) + ' h efectivas' + (cfg.metaUndHora ? ' · meta ' + AN.fmtNum(cfg.metaUndHora) : ''), spark: col('undHora'), color: '#1baf7a' }) +
			AN.kpi({ delay: 180, label: 'Min. por marbete', valor: k.minProm, dec: 1, d: D.minProm, hint: k.enMeta !== null && k.enMeta !== undefined ? k.enMeta + '% dentro de la meta' : 'Sin meta configurada', color: '#eda100' }) +
			AN.kpi({ delay: 240, label: 'Incidencias', valor: k.incidencias, d: D.incidencias, hint: AN.fmtNum(k.tasaIncidencia) + '% · ' + AN.fmtNum(k.incidenciasAbiertas) + ' abiertas', spark: col('incidencias'), color: 'var(--s-inc)' }) +
			'</div>';

		// ═══ Tiempos operativos ═══
		var mu = a.muestras || {};
		h += '<div class="an-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(320px,100%),1fr))">' +
			tiempoCard('Espera en cola', 'De llegar el marbete a que alguien lo empiece', k.esperaProm, kb.esperaProm, mu.espera, '#2a78d6') +
			tiempoCard('Transición entre marbetes', 'Del fin de uno al inicio del siguiente (mismo armador)', k.transicionProm, kb.transicionProm, mu.transicion, '#eb6834', [2, 5, 10, 15, 30, 60]) +
			tiempoCard('Recogida del patinador', 'De terminar el pallet a que lo recogen', k.recogidaProm, kb.recogidaProm, mu.recogida, '#1baf7a') +
			tiempoCard('Resolución de incidencias', 'De reportar el problema a marcarlo resuelto', k.resolucionProm, kb.resolucionProm, mu.resolucion, '#e87ba4', [10, 20, 30, 60, 120]) +
			'</div>';

		// ═══ Tendencia ═══
		h += AN.card(a.porHora ? 'Unidades por hora del día' : 'Unidades armadas por día', k.terminados ? AN.timeChart(serie.map(function (p) {
			return { label: p.label, value: Number(p.unidades) || 0, extra: [p.terminados + ' marbetes', AN.fmtNum(p.undHora) + ' und/h', p.minProm ? AN.fmtNum(p.minProm) + ' min/marbete' : ''] };
		}), { kind: 'bars', unit: ' und' }) : AN.vacio(), { sub: datos.periodo.etiqueta || '' });

		// ═══ Familias + armadores ═══
		var fams = (a.porFamilia || []).filter(function (f) { return f.minProm !== null && f.minProm !== undefined; })
			.sort(function (x, y) { return (y.minProm || 0) - (x.minProm || 0); }).slice(0, 8);
		var arms = (a.porArmador || []).slice().sort(function (x, y) { return y.undHora - x.undHora; }).slice(0, 8);
		h += '<div class="an-grid" style="grid-template-columns:repeat(auto-fit,minmax(min(340px,100%),1fr))">' +
			AN.card('Familias', AN.barList(fams.map(function (f) {
				return { key: f.code, label: esc(f.name), value: f.minProm || 0, sub: AN.fmtNum(f.terminados) + ' marbetes · ' + AN.fmtNum(f.undHora) + ' und/h · ' + AN.fmtNum(f.incidencias) + ' incid.', color: cfg.metaMin && (f.minProm || 0) > cfg.metaMin ? 'var(--s-not)' : 'var(--accent)' };
			}), { unit: ' min' }), { sub: 'Minutos promedio por marbete (menos es mejor)' }) +
			AN.card('Armadores', AN.barList(arms.map(function (f) {
				return { key: f.armador.id, label: esc(f.armador.name), value: f.undHora, sub: AN.fmtNum(f.marbetes) + ' marbetes · ' + (f.minProm === null || f.minProm === undefined ? '—' : AN.fmtNum(f.minProm)) + ' min · ' + AN.fmtNum(f.tasaIncidencia) + '% incid.', color: f.armador.color || undefined };
			}), { unit: ' und/h' }), { sub: 'Unidades por hora efectiva' }) +
			'</div>';

		// ═══ Estados ═══
		var es = a.estados || {};
		h += AN.card('Estado de los marbetes del período', AN.donut([
			{ label: 'Terminados', value: es.terminados || 0, color: 'var(--s-done)' },
			{ label: 'En curso', value: es.enCurso || 0, color: 'var(--s-active)' },
			{ label: 'En cola', value: es.enCola || 0, color: '#94A3B8' },
		], { center: k.cumplimiento + '%', sub: 'terminado' }), { sub: AN.fmtNum(k.creados) + ' recibidos' });

		h += bloqueOperacion();

		cuerpo.innerHTML = '<div class="an-vista" style="padding:0">' + h + '</div>';
	}

	/**
	 * Del muelle al despacho (día completo): el recorrido del camión de punta a punta y, debajo, una tarjeta
	 * visual por frente (muelle y patio, despacho, retornos, bloqueos-equipos-gente). Cada cifra lleva su
	 * semáforo (bien / atención / riesgo) y una frase de cómo leerla; sin datos, dice cómo empezar a medir.
	 */
	var OK = 'var(--s-done)', WARN = 'var(--s-active)', BAD = 'var(--s-not)', NEU = '#94A3B8';
	function estilosOper() {
		if (document.getElementById('op2-estilos')) return;
		var s = document.createElement('style');
		s.id = 'op2-estilos';
		s.textContent = [
			'html .trazo .op2-wrap{display:grid;gap:14px}',
			'html .trazo .op2-flujo{position:relative;display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:8px;padding:6px 2px 2px}',
			'html .trazo .op2-flujo:before{content:"";position:absolute;left:6%;right:6%;top:34px;height:4px;border-radius:9px;background:linear-gradient(90deg,var(--line),color-mix(in srgb,var(--accent) 35%,var(--line)),var(--line))}',
			'html .trazo .op2-paso{position:relative;text-align:center;display:grid;gap:4px;justify-items:center;min-width:0}',
			'html .trazo .op2-nodo{width:56px;height:56px;border-radius:18px;display:grid;place-items:center;font-size:24px;background:var(--panel);border:3px solid var(--c);box-shadow:0 6px 18px -8px var(--c);z-index:1}',
			'html .trazo .op2-paso b{font-size:18px;font-weight:900;color:var(--c);line-height:1.1}',
			'html .trazo .op2-paso .t{font-size:12px;font-weight:800;color:var(--tx)}',
			'html .trazo .op2-paso .s{font-size:11px;color:var(--mut);line-height:1.3}',
			'html .trazo .op2-grid{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(min(330px,100%),1fr))}',
			'html .trazo .op2-hero{display:flex;gap:14px;align-items:center}',
			'html .trazo .op2-big{font-size:34px;font-weight:900;line-height:1;letter-spacing:-.02em}',
			'html .trazo .op2-lbl{font-size:12px;color:var(--mut)}',
			'html .trazo .op2-mini{display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:8px;margin-top:12px}',
			'html .trazo .op2-m{border:1px solid var(--line);border-radius:12px;padding:9px 10px;background:var(--panel2);border-top:3px solid var(--c,var(--line))}',
			'html .trazo .op2-m .v{font-size:19px;font-weight:900;color:var(--c,var(--tx))}',
			'html .trazo .op2-m .k{font-size:11px;font-weight:700;color:var(--faint);text-transform:uppercase;letter-spacing:.03em}',
			'html .trazo .op2-m .h{font-size:11px;color:var(--mut);margin-top:2px}',
			'html .trazo .op2-barra{height:12px;border-radius:99px;background:var(--line);overflow:hidden;display:flex}',
			'html .trazo .op2-barra i{display:block;height:100%}',
			'html .trazo .op2-ley{display:flex;gap:12px;flex-wrap:wrap;font-size:11.5px;color:var(--mut);margin-top:6px}',
			'html .trazo .op2-ley span:before{content:"";display:inline-block;width:9px;height:9px;border-radius:3px;background:var(--c);margin-right:5px;vertical-align:-1px}',
			'html .trazo .op2-sec{font-size:11px;font-weight:800;color:var(--faint);text-transform:uppercase;letter-spacing:.05em;margin:14px 0 6px}',
			'html .trazo .op2-vacio{border:1px dashed var(--line2);border-radius:12px;padding:14px;text-align:center;color:var(--mut);font-size:12.5px;line-height:1.5}',
			'html .trazo .op2-alerta{display:flex;gap:8px;align-items:center;margin-top:10px;padding:8px 10px;border-radius:10px;font-size:12.5px;font-weight:600;background:color-mix(in srgb,var(--c) 10%,transparent);color:var(--c)}',
			'@media (max-width:900px){html .trazo .op2-flujo{grid-template-columns:repeat(3,minmax(0,1fr))}html .trazo .op2-flujo:before{display:none}}',
		].join('\n');
		document.head.appendChild(s);
	}
	var nulo = function (x) { return x === null || x === undefined; };
	var fmt = function (x, suf) { return nulo(x) ? '—' : AN.fmtNum(x) + (suf || ''); };
	/** Semáforo: menor es mejor (min) o mayor es mejor. */
	var sem = function (v, bien, atencion, mayorMejor) { if (nulo(v)) return NEU; return mayorMejor ? (v >= bien ? OK : v >= atencion ? WARN : BAD) : (v <= bien ? OK : v <= atencion ? WARN : BAD); };
	/** Anillo de porcentaje con el número al centro. */
	function anillo(pct, color, size, centro, sub) {
		size = size || 108;
		var r = size / 2 - 9, c = 2 * Math.PI * r, v = nulo(pct) ? 0 : Math.max(0, Math.min(100, pct)), h = size / 2;
		return '<svg width="' + size + '" height="' + size + '" viewBox="0 0 ' + size + ' ' + size + '" style="flex:none" role="img" aria-label="' + esc((centro || '') + ' ' + (sub || '')) + '">' +
			'<circle cx="' + h + '" cy="' + h + '" r="' + r + '" fill="none" stroke="var(--line)" stroke-width="11"/>' +
			(v > 0 ? '<circle cx="' + h + '" cy="' + h + '" r="' + r + '" fill="none" stroke="' + color + '" stroke-width="11" stroke-linecap="round" stroke-dasharray="' + (v / 100) * c + ' ' + c + '" transform="rotate(-90 ' + h + ' ' + h + ')" class="an-fade"/>' : '') +
			'<text x="50%" y="' + (sub ? '47%' : '54%') + '" text-anchor="middle" font-size="' + (size > 100 ? 22 : 17) + '" font-weight="900" fill="var(--tx)">' + esc(nulo(pct) ? '—' : centro || Math.round(v) + '%') + '</text>' +
			(sub ? '<text x="50%" y="64%" text-anchor="middle" font-size="10" fill="var(--mut)">' + esc(sub) + '</text>' : '') + '</svg>';
	}
	function mini(k, v, color, hint) { return '<div class="op2-m" style="--c:' + (color || 'var(--line)') + '"><div class="k">' + esc(k) + '</div><div class="v mono">' + v + '</div>' + (hint ? '<div class="h">' + esc(hint) + '</div>' : '') + '</div>'; }
	/** Barra apilada con leyenda: partes [{l, v, c}]. */
	function apilada(partes, unidad) {
		var tot = partes.reduce(function (a, p) { return a + (Number(p.v) || 0); }, 0);
		if (!tot) return '';
		return '<div class="op2-barra">' + partes.map(function (p) { return p.v ? '<i class="an-bar" title="' + esc(p.l + ': ' + AN.fmtNum(p.v) + (unidad || '')) + '" style="width:' + (p.v / tot * 100) + '%;background:' + p.c + '"></i>' : ''; }).join('') + '</div>' +
			'<div class="op2-ley">' + partes.map(function (p) { return '<span style="--c:' + p.c + '">' + esc(p.l) + ' <b class="mono">' + AN.fmtNum(p.v) + (unidad || '') + '</b></span>'; }).join('') + '</div>';
	}
	/** Lista de barras horizontales desde un objeto {clave: n} con etiquetas. */
	function barrasDe(obj, nombres, color, unidad) {
		var l = Object.keys(obj || {}).map(function (k) { return { key: k, label: esc((nombres || {})[k] || k || 'Sin dato'), value: Number(obj[k]) || 0, color: color }; }).filter(function (x) { return x.value > 0; }).sort(function (a, b) { return b.value - a.value; });
		return l.length ? AN.barList(l, { unit: unidad || '' }) : '';
	}
	var vacio = function (txt) { return '<div class="op2-vacio">' + txt + '</div>'; };
	var alerta = function (txt, color) { return '<div class="op2-alerta" style="--c:' + (color || BAD) + '">⚠ ' + txt + '</div>'; };

	function bloqueOperacion() {
		if (!oper) return '';
		estilosOper();
		var o = oper, E = o.etiquetas || {}, alertaPatio = (o.metas && o.metas.patioAlertaMin) || 45;
		var pl = o.planeacion || [], plUlt = pl[pl.length - 1];
		var c = o.citas, pa = o.patio, cg = o.cargue, au = o.auditoria, dv = o.devoluciones, en = o.envases, bl = o.bloqueos, eq = o.equipos;
		var mod = P.cfg.rutas.modulo;

		// ═══ El recorrido del camión ═══
		var pasos = [
			['📅', 'Cita', fmt(c.cumplimiento, '%'), c.conHora ? 'a tiempo (' + c.aTiempo + ' de ' + c.conHora + ')' : 'sin citas con hora', sem(c.cumplimiento, 90, 75, true)],
			['🅿️', 'Patio', fmt(pa.tiempoProm, ' min'), 'esperando puerta' + (nulo(pa.tiempoMax) ? '' : ' · máx. ' + AN.fmtNum(pa.tiempoMax)), sem(pa.tiempoProm, alertaPatio * 0.5, alertaPatio)],
			['🚪', 'Puerta', fmt(pa.tiempoPuertaProm, ' min'), 'de entrar a salir', sem(pa.tiempoPuertaProm, 60, 90)],
			['📦', 'Cargue', fmt(cg.palletsHora, ' p/h'), nulo(cg.tiempoProm) ? 'pallets por hora' : AN.fmtNum(cg.tiempoProm) + ' min por camión', nulo(cg.palletsHora) ? NEU : OK],
			['🚚', 'Salida', fmt(cg.camiones), cg.salidasSinManifiesto ? cg.salidasSinManifiesto + ' sin manifiesto cerrado' : 'camiones despachados', cg.salidasSinManifiesto ? BAD : cg.camiones ? OK : NEU],
			['↩️', 'Regreso', fmt(dv.unidades, ' und'), dv.lineas ? 'devueltas · ' + fmt(dv.pctErrorBodega, '%') + ' por error' : 'sin devoluciones', !dv.unidades ? (dv.lineas === 0 ? OK : NEU) : sem(dv.pctErrorBodega, 5, 15)],
		];
		var flujo = '<div class="op2-flujo">' + pasos.map(function (p, i) {
			return '<div class="op2-paso an-rise" style="--c:' + p[4] + ';animation-delay:' + i * 70 + 'ms"><div class="op2-nodo" aria-hidden="true">' + p[0] + '</div><div class="t">' + p[1] + '</div><b class="mono">' + p[2] + '</b><div class="s">' + esc(p[3]) + '</div></div>';
		}).join('') + '</div>';
		var estancia = (pa.tiempoProm || 0) + (pa.tiempoPuertaProm || 0);
		var h = AN.card('Del muelle al despacho', flujo +
			(estancia ? '<div style="margin-top:14px"><div class="op2-lbl" style="margin-bottom:6px">Un camión pasa en promedio <b style="color:var(--tx)">' + AN.fmtMin(estancia) + '</b> en la bodega</div>' +
				apilada([{ l: 'Esperando en patio', v: pa.tiempoProm || 0, c: WARN }, { l: 'En puerta cargando', v: pa.tiempoPuertaProm || 0, c: 'var(--accent)' }], ' min') + '</div>' : ''),
			{ sub: 'El recorrido de cada camión en el período · verde = bien, ámbar = atención, rojo = riesgo' });

		// ═══ Muelles y patio ═══
		var puertas = c.usoPuerta || {};
		var muelle = c.total ? '<div class="op2-hero">' + anillo(c.cumplimiento, sem(c.cumplimiento, 90, 75, true), 112, null, 'a tiempo') +
				'<div><div class="op2-big mono">' + AN.fmtNum(c.total) + '</div><div class="op2-lbl">citas en el período · tolerancia ±' + c.toleranciaMin + ' min</div>' +
				(nulo(c.retrasoProm) ? '' : '<div class="op2-lbl" style="margin-top:4px">Los que llegaron tarde: <b style="color:' + BAD + '">+' + AN.fmtNum(c.retrasoProm) + ' min</b> en promedio</div>') + '</div></div>' +
				'<div class="op2-mini">' + mini('Sin cita', fmt(c.sinCita), c.sinCita ? WARN : OK, 'llegaron sin agendar') + mini('No llegaron', fmt(c.noLlegaron), c.noLlegaron ? BAD : OK, 'citas perdidas') +
				mini('Patio', fmt(pa.tiempoProm, ' min'), sem(pa.tiempoProm, alertaPatio * 0.5, alertaPatio), 'alerta desde ' + alertaPatio + ' min') + '</div>' +
				(Object.keys(puertas).length ? '<div class="op2-sec">Uso de cada puerta</div>' + barrasDe(puertas, null, 'var(--accent)', ' cam.') : '') +
				(pa.tiempoMax > alertaPatio ? alerta('Un camión esperó ' + AN.fmtNum(pa.tiempoMax) + ' min en patio (alerta a los ' + alertaPatio + ').', WARN) : '')
			: vacio('Todavía no hay citas en este período.<br>Agéndalas en <a href="' + mod + '/muelles">Muelles y patio</a> y aquí verás puntualidad, espera en patio y uso de puertas.');

		// ═══ Despacho ═══
		var desp = cg.camiones || au.auditados ? '<div class="op2-hero">' + anillo(au.auditados ? 100 - (au.pctError || 0) : null, au.auditados ? sem(au.pctError, 2, 5) : NEU, 112, au.auditados ? (100 - (au.pctError || 0)) + '%' : '—', 'pallets bien') +
				'<div><div class="op2-big"><span class="mono">' + AN.fmtNum(cg.camiones) + '</span> <span style="font-size:15px;color:var(--mut);font-weight:700">camión' + (cg.camiones === 1 ? '' : 'es') + '</span></div>' +
				'<div class="op2-lbl">' + AN.fmtNum(cg.pallets) + ' pallets cargados' + (cg.parciales ? ' · ' + cg.parciales + ' despacho(s) parcial(es)' : '') + '</div>' +
				'<div class="op2-lbl" style="margin-top:4px">Auditoría: ' + (au.auditados ? au.conError + ' de ' + au.auditados + ' pallets con error' : 'sin pallets auditados') + '</div></div></div>' +
				'<div class="op2-mini">' + mini('Ritmo de cargue', fmt(cg.palletsHora), nulo(cg.palletsHora) ? null : OK, 'pallets por hora') + mini('Por camión', fmt(cg.tiempoProm, ' min'), sem(cg.tiempoProm, 45, 75), 'de abrir a cerrar el cargue') +
				mini('Sin manifiesto', fmt(cg.salidasSinManifiesto), cg.salidasSinManifiesto ? BAD : OK, 'salidas sin documento') + '</div>' +
				(au.conError ? '<div class="op2-sec">Qué se encontró en la auditoría</div>' + barrasDe(au.porTipo, E.errores, BAD, ' pallets') : '') +
				(cg.salidasSinManifiesto ? alerta(cg.salidasSinManifiesto + ' camión(es) salieron sin manifiesto cerrado: no quedó registro de qué se llevaron.') : '')
			: vacio('Todavía no hay cargues cerrados en este período.<br>Genera el manifiesto en <a href="' + mod + '/despacho">Despacho</a> y cierra el cargue: aquí verás camiones, pallets por hora y errores de auditoría.');

		// ═══ Retornos ═══
		var ret = dv.lineas || en.salieron || en.volvieron ? '<div class="op2-hero">' + anillo(en.tasaRetorno, sem(en.tasaRetorno, 95, 85, true), 112, null, 'vuelven') +
				'<div><div class="op2-big"><span class="mono">' + AN.fmtNum(dv.unidades) + '</span> <span style="font-size:15px;color:var(--mut);font-weight:700">und devueltas</span></div>' +
				'<div class="op2-lbl">' + AN.fmtNum(dv.lineas) + ' línea(s) · ' + (nulo(dv.pctErrorBodega) ? 'sin errores de bodega' : '<b style="color:' + sem(dv.pctErrorBodega, 5, 15) + '">' + dv.pctErrorBodega + '%</b> por error de despacho') + '</div></div></div>' +
				(en.salieron || en.volvieron ? '<div class="op2-sec">Envases retornables</div>' + apilada([{ l: 'Volvieron', v: en.volvieron, c: OK }, { l: 'Por volver', v: Math.max(0, en.salieron - en.volvieron), c: WARN }]) +
					'<div class="op2-lbl" style="margin-top:6px">Saldo del período: <b class="mono" style="color:' + (en.saldo > 0 ? WARN : OK) + '">' + AN.fmtNum(en.saldo) + '</b> envases en la calle</div>' : '') +
				(dv.lineas ? '<div class="op2-sec">Por qué vuelve el producto</div>' + barrasDe(dv.porMotivo, E.motivos, '#e87ba4', ' und') : '')
			: vacio('Todavía no hay devoluciones ni envases en este período.<br>Se registran en <a href="' + mod + '/retornos">Devoluciones y envases</a> o desde el celular del patinador.');

		// ═══ Bloqueos, equipos y gente ═══
		var maxPl = Math.max.apply(null, [1].concat(pl.map(function (x) { return Math.max(x.planeados, x.reales); })));
		var planHtml = pl.length ? '<div class="op2-sec">Armadores planeados vs reales</div><div style="display:flex;gap:6px;align-items:flex-end;height:96px;padding:0 2px">' + pl.slice(-12).map(function (x) {
				var falta = x.reales < x.planeados;
				return '<div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:3px;min-width:0" title="' + esc(AN.fmtFecha(x.inicio) + ': ' + x.planeados + ' planeados, ' + x.reales + ' reales') + '"><div style="display:flex;gap:2px;align-items:flex-end;height:72px;width:100%;justify-content:center">' +
					'<i class="an-grow" style="width:42%;max-width:14px;height:' + Math.max(3, x.planeados / maxPl * 72) + 'px;background:' + NEU + ';border-radius:4px 4px 0 0;transform-origin:bottom"></i>' +
					'<i class="an-grow" style="width:42%;max-width:14px;height:' + Math.max(3, x.reales / maxPl * 72) + 'px;background:' + (falta ? WARN : OK) + ';border-radius:4px 4px 0 0;transform-origin:bottom"></i></div>' +
					'<span style="font-size:10px;color:var(--faint);white-space:nowrap">' + esc(AN.fmtFecha(x.inicio)) + '</span></div>';
			}).join('') + '</div><div class="op2-ley"><span style="--c:' + NEU + '">Planeados</span><span style="--c:' + OK + '">Reales</span><span style="--c:' + WARN + '">Faltó gente</span></div>' : '';
		var gente = '<div class="op2-mini" style="margin-top:0">' +
				mini('Horas bloqueadas', fmt(bl.horas, ' h'), bl.horas ? WARN : OK, bl.total + ' bloqueo(s)' + (bl.activos ? ' · ' + bl.activos + ' activo(s)' : '')) +
				mini('Uso de equipos', fmt(eq.horasUso, ' h'), eq.horasUso ? 'var(--accent)' : null, 'montacargas, baterías…') +
				mini('Fallas', fmt(eq.fallas), eq.fallas ? BAD : OK, eq.fallas ? 'con orden en Mantenimiento' : 'ninguna en el período') +
				mini('Última jornada', plUlt ? plUlt.reales + ' / ' + plUlt.planeados : '—', plUlt ? (plUlt.reales >= plUlt.planeados ? OK : WARN) : null, plUlt ? 'armadores reales / planeados' : 'el plan se guarda al iniciar') + '</div>' +
			(bl.total ? '<div class="op2-sec">Bloqueos por causa</div>' + barrasDe(bl.porCategoria, E.categorias, WARN, '') : '') +
			(bl.activos ? alerta(bl.activos + ' bloqueo(s) siguen activos: esos marbetes no se pueden armar ni despachar.', WARN) : '') +
			(planHtml || '<div class="op2-sec">Armadores planeados vs reales</div>' + vacio('Aparece cuando se inicia la jornada: la <a href="' + mod + '/planeacion">Planeación de capacidad</a> guarda cuánta gente hacía falta.'));

		return h + '<div class="op2-grid">' +
			AN.card('Muelles y patio', muelle, { sub: 'Puntualidad, espera y puertas' }) +
			AN.card('Despacho', desp, { sub: 'Cargue, manifiesto y auditoría' }) +
			AN.card('Retornos', ret, { sub: 'Devoluciones y envases' }) +
			AN.card('Bloqueos, equipos y gente', gente, { sub: 'Lo que frena la operación' }) +
			'</div>';
	}

	cuerpo.addEventListener('click', function (e) {
		if (e.target.closest('[data-rec]')) { ui.recOpen = !ui.recOpen; AN.animar(cuerpo, false); pintar(); }
	});

	cargar();
	AN.vivo(cargar);
})();
