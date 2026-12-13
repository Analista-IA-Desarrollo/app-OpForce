/*
 * INDEGA nativo · app del supervisor (port de app/(dashboard)/supervisor/page.tsx y
 * frontend/services/supervisor-model.ts).
 *
 * Pestañas: Resumen (avance del turno, qué hacer ahora, podio, alertas), Familias (avance, tiempo
 * para terminar y con una persona más, consejos, asignar armador), Equipo (indicadores de cada
 * armador y moverlo de familia) e Incidencias (faltantes y daños abiertos).
 * Despacho (patio, portería, auditoría, manifiestos, equipos) y Retornos (devoluciones y envases) vienen de
 * piso-operacion.js (día completo). Ciudad 3D y Cargue T2 llegan con la fase de tableros.
 */
(function () {
	'use strict';
	var IDG = window.IDG, K = IDG.K, C = K.C, CFG = window.IDG_CFG, esc = IDG.esc, I = IDG.I, base = CFG.rutas.base;
	var raiz = document.getElementById('app');
	var S = CFG.estado;
	IDG.desfase = S.ahora - Date.now();
	var ui = { tab: 'resumen', hoja: null, ocupado: false };
	var TONO = { riesgo: [C.red, C.redSoft, '!'], atencion: [C.amber, C.amberSoft, '!'], bien: [C.green, C.greenSoft, '✓'], info: ['var(--accent)', 'color-mix(in srgb,var(--accent) 10%,var(--panel))', 'i'] };

	// ─── Modelo (supervisor-model.ts) ─────────────────────────────────────
	var ahora = function () { return IDG.ahora(); };
	var avance = function (m) { var t = (m.products || []).length; return t ? m.products.filter(IDG.prodListo).length / t : 0; };
	var esp = function (m) { var e = IDG.minutosEsperados(m, S.regla); return e === null ? 15 : e; };
	var nombreFam = function (code) { var f = (S.todasLasFamilias || []).find(function (z) { return z.code === code; }); return f ? (f.name || f.code) : code; };
	var stat = function (id) { return (S.ranking || []).find(function (r) { return r.armadorId === id; }) || null; };
	var arm = function (id) { return (S.armadores || []).find(function (a) { return a.id === id; }); };

	function planes() {
		return (S.familias || []).map(function (z) {
			var ms = S.marbetes.filter(function (m) { return m.zonaId === z.id; });
			var listos = ms.filter(function (m) { return m.status === 'completed'; });
			var curso = ms.filter(function (m) { return m.status === 'active' || (m.status === 'pending' && m.armadorId); });
			var cola = ms.filter(function (m) { return m.status === 'pending' && !m.armadorId; });
			var resta = cola.reduce(function (s, m) { return s + esp(m); }, 0) + curso.reduce(function (s, m) { return s + esp(m) * (1 - avance(m)); }, 0);
			var gente = (S.armadores || []).filter(function (a) { return a.zonaAsignadaId === z.id || curso.some(function (m) { return m.armadorId === a.id; }); });
			var n = gente.length;
			var conMeta = listos.map(function (m) { return { e: IDG.minutosEsperados(m, S.regla), r: m.durationMs ? Math.max(0, m.durationMs - (m.pauseMs || 0)) / 60000 : null }; }).filter(function (x) { return x.e && x.r && x.r > 0; });
			var sumR = conMeta.reduce(function (s, x) { return s + x.r; }, 0);
			return {
				id: z.id, code: z.code, name: z.name || z.code, sector: z.sector, total: ms.length, listos: listos.length, enCurso: curso.length, cola: cola.length, restanteMin: resta, gente: gente,
				etaMin: resta <= 0 ? 0 : n ? resta / n : null, etaMas1Min: resta <= 0 ? 0 : resta / (n + 1),
				incidencias: ms.reduce(function (s, m) { return s + (m.products || []).filter(function (p) { return p.status === 'incident' && !p.incidentResolvedAt; }).length; }, 0),
				porRevisar: listos.filter(function (m) { return !m.revisadoAt; }).length, pct: ms.length ? listos.length / ms.length : 0,
				rendimiento: conMeta.length && sumR > 0 ? Math.round(conMeta.reduce(function (s, x) { return s + x.e; }, 0) / sumR * 100) : null,
				ultimo: Math.max.apply(null, [0].concat(listos.map(function (m) { return m.finishedAt || 0; }))),
			};
		});
	}
	function candidatos(code, pls) {
		var plan = function (c) { return c ? pls.find(function (p) { return p.code === c; }) || null : null; };
		return (S.armadores || []).filter(function (a) { return a.zonaAsignadaCode !== code; }).map(function (a) {
			var st = stat(a.id) || { enCurso: null, rendimiento: null, undHora: 0 };
			var libre = !st.enCurso, desde = a.zonaAsignadaCode || null, pd = plan(desde), nd = pd ? pd.name : desde, puntaje, motivo, descubre = false;
			if (!desde) { puntaje = 90; motivo = 'No tiene familia asignada: se puede mover sin descubrir a nadie.'; }
			else if (!pd || pd.cola + pd.enCurso === 0) { puntaje = 80; motivo = nd + ' ya no tiene trabajo pendiente.'; }
			else if (pd.cola === 0) { puntaje = 60; motivo = nd + ' no tiene cola; al terminar su marbete queda libre.'; }
			else { var sobra = pd.gente.length > 1 && (pd.etaMin || 0) < 25; puntaje = sobra ? 45 : 20 - Math.min(15, pd.cola * 2); motivo = sobra ? nd + ' tiene ' + pd.gente.length + ' personas para poco trabajo.' : nd + ' tiene ' + pd.cola + ' en cola: moverlo la retrasa.'; descubre = pd.gente.length <= 1; }
			if (libre) puntaje += 10;
			if (st.rendimiento !== null) puntaje += Math.max(-10, Math.min(15, (st.rendimiento - 100) / 3));
			if (!libre) motivo += ' Termina su marbete actual antes de cambiar.';
			return { a: a, desde: desde, libre: libre, rendimiento: st.rendimiento, undHora: st.undHora, motivo: motivo, puntaje: puntaje, descubre: descubre };
		}).sort(function (x, y) { return y.puntaje - x.puntaje; });
	}
	function consejos(p, cands) {
		var out = [], mejor = cands.find(function (c) { return !c.descubre; }) || null, nom = function (c) { return c ? c.a.name.split(' ')[0] : ''; };
		if (p.cola > 0 && p.gente.length === 0) out.push({ tono: 'riesgo', texto: 'Tiene ' + p.cola + ' en cola y nadie asignado (≈ ' + K.fmtMin(p.restanteMin) + ' de trabajo).' + (mejor ? ' Asigna a ' + nom(mejor) + ': ' + mejor.motivo.split('.')[0].toLowerCase() + '.' : ''), accion: { tipo: 'asignar', code: p.code, armador: mejor && mejor.a.id } });
		else if (p.etaMin !== null && p.etaMin > 45 && p.cola > 1) out.push({ tono: 'atencion', texto: 'Con ' + p.gente.length + ' persona' + (p.gente.length === 1 ? '' : 's') + ' termina en ≈ ' + K.fmtMin(p.etaMin) + '. Con una más, en ≈ ' + K.fmtMin(p.etaMas1Min) + ' (ahorras ' + K.fmtMin(p.etaMin - p.etaMas1Min) + ').' + (mejor ? ' Sugerido: ' + nom(mejor) + '.' : ''), accion: { tipo: 'asignar', code: p.code, armador: mejor && mejor.a.id } });
		if (p.incidencias > 0) out.push({ tono: 'atencion', texto: p.incidencias + ' incidencia' + (p.incidencias === 1 ? '' : 's') + ' abierta' + (p.incidencias === 1 ? '' : 's') + ': resuélvela' + (p.incidencias === 1 ? '' : 's') + ' para que no se frene.', accion: { tipo: 'incidencias' } });
		if (p.porRevisar > 0) out.push({ tono: 'info', texto: p.porRevisar + ' marbete' + (p.porRevisar === 1 ? '' : 's') + ' listo' + (p.porRevisar === 1 ? '' : 's') + ' por revisar.', accion: { tipo: 'revisar', code: p.code } });
		if (p.rendimiento !== null && p.rendimiento < 80 && p.listos >= 2) out.push({ tono: 'atencion', texto: 'Va al ' + p.rendimiento + '% del ritmo esperado: revisa ubicaciones, reposición o acompaña al equipo.' });
		if (p.total > 0 && p.cola + p.enCurso === 0) out.push({ tono: 'bien', texto: 'Al día: ' + p.listos + ' de ' + p.total + ' listos.' + (p.gente.length ? ' Su gente puede apoyar otra familia.' : '') });
		return out;
	}
	function masNecesitada(pls) {
		var con = pls.filter(function (p) { return p.cola > 0; });
		if (!con.length) return null;
		var sc = function (p) { return p.gente.length ? p.restanteMin / p.gente.length : p.restanteMin * 3; };
		return con.sort(function (a, b) { return sc(b) - sc(a); })[0];
	}
	function incidencias() {
		var out = [];
		S.marbetes.forEach(function (m) { (m.products || []).forEach(function (p) { if (p.status === 'incident' && !p.incidentResolvedAt && (S.familias || []).some(function (f) { return f.id === m.zonaId; })) out.push({ m: m, p: p }); }); });
		return out.sort(function (a, b) { return (b.p.completedAt || 0) - (a.p.completedAt || 0); });
	}

	// ─── Servidor ─────────────────────────────────────────────────────────
	function aplicar(e) { S = e; IDG.desfase = S.ahora - Date.now(); pintar(); }
	function refrescar() { if (IDG.PisoOp) IDG.PisoOp.refrescar(); return IDG.api(base + '/estado').then(aplicar).catch(function (e) { if (e.status === 401) location.reload(); }); }
	function accion(ruta, datos) {
		ui.ocupado = true;
		return IDG.api(base + '/' + ruta, datos || {}).then(function (r) { ui.ocupado = false; if (r.mensaje) IDG.toast(r.mensaje, 'ok'); aplicar(r.estado); return r; })
			.catch(function (e) { ui.ocupado = false; if (e.datos && e.datos.estado) aplicar(e.datos.estado); IDG.toast(e.message, 'error'); throw e; });
	}

	// ─── Piezas ───────────────────────────────────────────────────────────
	function consejoRow(c, familia, compacto) {
		var t = TONO[c.tono], lbl = !c.accion ? null : c.accion.tipo === 'asignar' ? 'Asignar' : c.accion.tipo === 'revisar' ? 'Revisar' : 'Ver';
		return '<div style="display:flex;gap:10px;align-items:center;padding:' + (compacto ? '8px 10px' : '10px 12px') + ';border-radius:12px;background:' + t[1] + ';border:1px solid color-mix(in srgb,' + t[0] + ' 30%,var(--line))">' +
			'<span style="width:22px;height:22px;border-radius:99px;background:' + t[0] + ';color:#fff;display:grid;place-items:center;font-weight:800;font-size:12px;flex:none">' + t[2] + '</span>' +
			'<div style="flex:1;min-width:0;font-size:' + (compacto ? 12.5 : 13) + 'px;line-height:1.4">' + (familia ? '<b>' + esc(familia) + ': </b>' : '') + esc(c.texto) + '</div>' +
			(lbl ? '<button class="btn sm" style="flex:none;min-height:36px" data-consejo=\'' + esc(JSON.stringify(c.accion)) + '\'>' + lbl + '</button>' : '') + '</div>';
	}
	function miniStat(l, v, warn) { return '<div style="background:' + (warn ? C.redSoft : 'var(--panel2)') + ';border-radius:8px;padding:6px 8px"><div>' + l + '</div><div class="mono" style="font-size:15px;font-weight:700;color:' + (warn ? C.red : 'var(--tx)') + '">' + v + '</div></div>'; }
	function alertRow(color, titulo, sub, data) { return '<button ' + data + ' style="text-align:left;border:1px solid var(--line);border-left:5px solid ' + color + ';border-radius:12px;padding:11px 12px;background:var(--panel);font:inherit;color:var(--tx);cursor:pointer;min-height:52px;width:100%"><div style="font-weight:600;font-size:13.5px">' + esc(titulo) + '</div><div style="font-size:12px;color:var(--mut);margin-top:2px">' + esc(sub) + '</div></button>'; }
	function candidatoRow(c, destacado, code) {
		return '<div style="display:flex;gap:10px;align-items:center;padding:10px 12px;border-radius:12px;border:1.5px solid ' + (destacado ? 'var(--accent)' : 'var(--line)') + ';background:' + (destacado ? 'color-mix(in srgb,var(--accent) 8%,var(--panel))' : 'var(--panel2)') + '">' +
			'<span style="width:34px;height:34px;border-radius:10px;background:' + esc(c.a.color) + ';color:#fff;display:grid;place-items:center;font-weight:800;flex:none">' + esc(c.a.name[0]) + '</span>' +
			'<div style="flex:1;min-width:0"><div style="font-weight:700;font-size:13.5px">' + esc(c.a.name) + ' <span style="font-size:11px;font-weight:700;color:' + (c.libre ? C.green : C.amber) + '">● ' + (c.libre ? 'libre' : 'armando') + '</span></div>' +
			'<div style="font-size:11.5px;color:var(--mut);line-height:1.35">' + esc(c.motivo) + (c.rendimiento !== null ? ' Rendimiento ' + c.rendimiento + '%.' : '') + (c.undHora ? ' ' + c.undHora + ' und/h.' : '') + '</div></div>' +
			'<button class="btn sm primary" style="flex:none;min-height:38px" data-mover="' + c.a.id + '" data-a="' + esc(code) + '">Asignar</button></div>';
	}
	function info(l, v) { return '<div style="background:var(--panel2);border:1px solid var(--line);border-radius:10px;padding:8px 10px"><div style="font-size:10.5px;color:var(--faint)">' + l + '</div><div style="font-weight:600;margin-top:2px">' + v + '</div></div>'; }
	function filaMarbete(m, derecha) {
		return '<button data-marbete="' + m.id + '" style="display:flex;width:100%;gap:10px;align-items:center;padding:11px 0;border:0;border-bottom:1px solid var(--line);background:transparent;color:var(--tx);font:inherit;text-align:left;cursor:pointer;min-height:50px">' +
			'<div style="flex:1;min-width:0"><div class="mono" style="font-weight:700;font-size:13.5px">' + esc(m.code) + '</div><div style="font-size:12px;color:var(--mut)">' + esc([m.rutaCorta && 'Ruta ' + m.rutaCorta, m.camion && 'Camión ' + m.camion].filter(Boolean).join(' · ') || '—') + ' ' + IDG.chipT2(m) + (m.pallet ? ' · pallet ' + esc(m.pallet) + (m.palletTotal ? '/' + esc(m.palletTotal) : '') : '') + ' · ' + m.totalProducts + ' productos</div></div>' + derecha + '<span style="color:var(--faint)">›</span></button>';
	}

	// ─── Pestañas ─────────────────────────────────────────────────────────
	function tabResumen(pls) {
		var ms = S.marbetes.filter(function (m) { return (S.familias || []).some(function (f) { return f.id === m.zonaId; }); });
		var total = ms.length, listos = ms.filter(function (m) { return m.status === 'completed'; }).length, curso = ms.filter(function (m) { return m.status === 'active'; }).length, cola = ms.filter(function (m) { return m.status === 'pending'; }).length;
		var gente = pls.reduce(function (s, p) { return s + p.gente.length; }, 0), resta = pls.reduce(function (s, p) { return s + p.restanteMin; }, 0);
		var eta = resta <= 0 ? 0 : gente ? resta / gente : null;
		var inc = incidencias(), porRev = pls.reduce(function (s, p) { return s + p.porRevisar; }, 0), sinGente = pls.filter(function (p) { return p.cola > 0 && !p.gente.length; }).length;
		var trabajando = (S.ranking || []).filter(function (r) { return r.enCurso; }).length;
		var undEq = (function () { var u = 0, m = 0; (S.ranking || []).forEach(function (r) { u += r.unidades; m += r.minutos; }); return m >= 3 ? Math.round(u / (m / 60)) : 0; })();
		var metaUnd = S.regla.undHoraGlobal;
		var todos = []; pls.forEach(function (p) { consejos(p, candidatos(p.code, pls)).forEach(function (c) { todos.push({ p: p, c: c }); }); });
		var orden = { riesgo: 0, atencion: 1, info: 2, bien: 3 };
		todos.sort(function (a, b) { return orden[a.c.tono] - orden[b.c.tono]; });
		var h = '<div class="sup-grid"><div class="sup-card sup-hero sup-span">' + K.anillo(total ? listos / total : 0, 112, 12, null, 'listos') +
			'<div style="flex:1;min-width:0"><div style="font-size:12px;color:var(--mut);font-weight:700;letter-spacing:.06em;text-transform:uppercase">Avance del turno</div><div style="font-size:22px;font-weight:800;margin-top:2px">' + listos + ' de ' + total + ' marbetes</div>' +
			'<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:8px">' + K.chip('● ' + curso + ' en curso', 'color:' + C.amber) + K.chip('● ' + cola + ' en cola') + K.chip('⏱ ' + (eta === null ? 'cola sin gente' : 'termina en ' + K.fmtEta(eta)), eta === null ? 'color:' + C.red : '') + '</div></div></div>' +
			'<div class="sup-kpis sup-span">' + K.stat('Cola sin gente', sinGente, sinGente ? C.red : C.green, 'tab-familias') + K.stat('Incidencias abiertas', inc.length, inc.length ? C.violet : C.green, 'tab-incidencias') +
			K.stat('Listos por revisar', porRev, C.amber, 'tab-familias') + K.stat('Armadores trabajando', trabajando + '/' + (S.armadores || []).length, 'var(--accent)', 'tab-equipo') + K.stat('Und/h del equipo', undEq || '—', metaUnd && undEq >= metaUnd ? C.green : C.amber, 'tab-equipo') + '</div>' +
			'<div class="sup-card"><div class="sup-h">Qué hacer ahora <span>consejos con tus datos</span></div>' + (todos.length === 0 ? K.vacio('✅', 'Todo en orden', 'No hay nada urgente en tus familias.') : '') +
			'<div style="display:grid;gap:8px">' + todos.filter(function (x) { return x.c.tono !== 'bien'; }).slice(0, 5).map(function (x) { return consejoRow(x.c, x.p.name); }).join('') +
			(todos.length && todos.every(function (x) { return x.c.tono === 'bien'; }) ? '<div style="font-size:13px;color:' + C.green + ';font-weight:600">✓ Tus familias van al día.</div>' : '') + '</div></div>' +
			'<div class="sup-card"><div class="sup-h">Cómo va cada familia <span>toca una para ver su ficha</span></div><div style="display:grid;gap:10px">' + pls.map(function (p) {
				return '<button data-familia="' + esc(p.code) + '" style="border:0;background:transparent;padding:0;text-align:left;font:inherit;color:var(--tx);cursor:pointer"><div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px"><b>' + esc(p.name) + '</b><span class="mono" style="color:var(--mut)">' + p.listos + '/' + p.total + ' · ' + K.fmtEta(p.etaMin) + '</span></div>' + K.bar(p.pct, p.pct >= 1 ? C.green : p.cola && !p.gente.length ? C.red : 'var(--accent)', 8) + '</button>';
			}).join('') + (pls.length ? '' : '<div style="font-size:13px;color:var(--mut)">Sin familias.</div>') + '</div></div>' +
			'<div class="sup-card"><div class="sup-h">Podio del turno <span>por puntos</span></div>' + ((S.ranking || []).length ? '<div style="display:grid;gap:8px">' + S.ranking.slice(0, 3).map(function (r, i) {
				return '<div style="display:flex;gap:10px;align-items:center"><span style="font-size:22px">' + ['🥇', '🥈', '🥉'][i] + '</span><span style="width:30px;height:30px;border-radius:9px;background:' + esc(r.color) + ';color:#fff;display:grid;place-items:center;font-weight:800">' + esc(r.nombre[0]) + '</span><div style="flex:1"><b>' + esc(r.nombre) + '</b><div style="font-size:12px;color:var(--mut)">' + r.marbetes + ' marb · ' + (r.undHora || '—') + ' und/h</div></div><b class="mono">' + r.hoy.total + ' XP</b></div>';
			}).join('') + '</div>' : '<div style="font-size:13px;color:var(--mut)">Aún sin actividad en el turno.</div>') + '<button class="btn sm" style="margin-top:12px;width:100%;min-height:40px" data-k="tab-equipo">Ver indicadores del equipo →</button></div>' +
			'<div class="sup-card"><div class="sup-h">Atención ahora <span>alertas en vivo</span></div><div style="display:grid;gap:8px">' +
			inc.slice(0, 4).map(function (x) { return alertRow(C.violet, 'Incidencia en ' + x.m.zonaCode + ': ' + x.p.descripcion, (x.p.incidentNote || 'Sin nota') + ' · ' + (x.m.armadorName || '—'), 'data-marbete="' + x.m.id + '"'); }).join('') +
			pls.filter(function (p) { return p.cola > 0 && !p.gente.length; }).map(function (p) { return alertRow(C.red, p.name + ': cola sin gente', p.cola + ' en cola · ≈ ' + K.fmtMin(p.restanteMin) + ' de trabajo', 'data-asignar-familia="' + esc(p.code) + '"'); }).join('') +
			(!inc.length && !sinGente ? '<div style="font-size:13px;color:var(--mut)">Sin alertas.</div>' : '') + '</div></div></div>';
		return h;
	}

	function tabFamilias(pls) {
		var nec = masNecesitada(pls), h = '';
		if (nec) h += '<button data-asignar-familia="' + esc(nec.code) + '" class="sup-card" style="width:100%;text-align:left;cursor:pointer;font:inherit;color:var(--tx);margin-bottom:12px;border-left:6px solid ' + C.red + ';display:flex;gap:12px;align-items:center"><span style="font-size:26px">🧭</span><span style="flex:1"><b>' + esc(nec.name) + ' es la que más necesita ayuda</b><div style="font-size:12.5px;color:var(--mut);margin-top:2px">' + nec.cola + ' en cola · ≈ ' + K.fmtMin(nec.restanteMin) + ' de trabajo · ' + (nec.gente.length ? nec.gente.length + ' persona' + (nec.gente.length === 1 ? '' : 's') : 'nadie asignado') + '. Toca para asignar a alguien.</div></span><span class="btn sm primary">Asignar</span></button>';
		if (!pls.length) return h + K.vacio('📦', 'Sin familias', 'Pide al administrador que te asigne familias.');
		return h + '<div class="sup-fams">' + pls.map(function (p) {
			var tips = consejos(p, candidatos(p.code, pls)).slice(0, 2), color = p.cola && !p.gente.length ? C.red : p.pct >= 1 ? C.green : 'var(--accent)';
			return '<div class="sup-card" style="border-top:5px solid ' + color + '"><button data-familia="' + esc(p.code) + '" style="display:flex;gap:12px;align-items:center;width:100%;border:0;background:transparent;padding:0;font:inherit;color:var(--tx);cursor:pointer;text-align:left">' + K.anillo(p.pct, 68, 8, color) +
				'<div style="flex:1;min-width:0"><b style="font-size:17px">' + esc(p.name) + '</b><div style="font-size:12px;color:var(--mut);margin-top:2px">Sector ' + esc(p.sector) + '</div><div style="font-size:12.5px;margin-top:4px">⏱ <b>' + K.fmtEta(p.etaMin) + '</b>' + (p.cola > 0 && p.etaMin !== 0 ? '<span style="color:var(--mut)"> · con +1 persona: ' + K.fmtEta(p.etaMas1Min) + '</span>' : '') + '</div></div></button>' +
				'<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-top:10px;font-size:11.5px;color:var(--mut)">' + miniStat('Cola', p.cola, p.cola > 0 && !p.gente.length) + miniStat('En curso', p.enCurso) + miniStat('Listos', p.listos + '/' + p.total) + miniStat('Rendim.', p.rendimiento === null ? '—' : p.rendimiento + '%') + '</div>' +
				'<div style="display:flex;gap:5px;flex-wrap:wrap;margin-top:10px;align-items:center">' + (!p.gente.length ? '<span style="font-size:12px;color:' + (p.cola ? C.red : 'var(--faint)') + ';font-weight:600">' + (p.cola ? 'Nadie asignado y hay cola' : 'Sin personas') + '</span>' : p.gente.map(function (g) {
					var m = S.marbetes.find(function (x) { return x.status === 'active' && x.armadorId === g.id; });
					return '<button data-armador="' + g.id + '" class="sup-chip" style="cursor:pointer;font:inherit"><span style="width:9px;height:9px;border-radius:99px;background:' + esc(g.color) + '"></span>' + esc(g.name.split(' ')[0]) + (m ? ' · ' + Math.round(avance(m) * 100) + '%' : ' · libre') + '</button>';
				}).join('')) + '</div>' +
				(tips.length ? '<div style="display:grid;gap:6px;margin-top:10px">' + tips.map(function (c) { return consejoRow(c, null, true); }).join('') + '</div>' : '') +
				'<div style="display:flex;gap:8px;margin-top:12px"><button class="btn primary" style="flex:1;min-height:42px;justify-content:center" data-asignar-familia="' + esc(p.code) + '">+ Asignar armador</button><button class="btn" style="flex:1;min-height:42px;justify-content:center" data-familia="' + esc(p.code) + '">Ver marbetes</button></div></div>';
		}).join('') + '</div>';
	}

	function tabEquipo() {
		var metaUnd = S.regla.undHoraGlobal;
		var color = function (u) { return !u || !metaUnd ? 'var(--accent)' : u >= metaUnd ? C.green : u >= metaUnd * 0.8 ? C.amber : C.red; };
		var filas = (S.ranking || []);
		if (!filas.length) return K.vacio('👷', 'Sin armadores', 'El administrador registra el equipo en Usuarios.') + apoyoTurno();
		return '<div class="sup-team">' + filas.map(function (r) {
			var a = arm(r.armadorId) || {}, m = r.enCurso ? S.marbetes.find(function (x) { return x.id === r.enCurso; }) : null;
			return '<div class="sup-card"><div style="display:flex;gap:10px;align-items:center"><span style="width:40px;height:40px;border-radius:12px;background:' + esc(r.color) + ';color:#fff;display:grid;place-items:center;font-weight:900">' + esc(r.nombre[0]) + '</span>' +
				'<div style="flex:1;min-width:0"><b>' + esc(r.nombre) + '</b><div style="font-size:12px;color:var(--mut)">#' + r.puesto + ' · ' + r.level.icon + ' ' + esc(r.level.name) + ' · ' + r.hoy.total + ' XP · ' + (a.zonaAsignadaCode ? 'Familia ' + esc(nombreFam(a.zonaAsignadaCode)) : 'sin familia') + '</div></div>' +
				'<div style="text-align:right"><b class="mono" style="font-size:20px;color:' + color(r.undHora) + '">' + (r.undHora || '—') + '</b><div style="font-size:10px;color:var(--faint)">und/h' + (metaUnd ? ' (meta ' + metaUnd + ')' : '') + '</div></div></div>' +
				'<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-top:10px;font-size:11.5px;color:var(--mut)">' + miniStat('Marbetes', r.marbetes) + miniStat('Unidades', r.unidades) + miniStat('Rendim.', r.rendimiento === null ? '—' : r.rendimiento + '%') + miniStat('Incid.', r.incidencias) + '</div>' +
				'<div style="font-size:12.5px;margin-top:8px;color:' + (m ? C.amber : 'var(--mut)') + '">' + (m ? '▶ ' + esc(m.code) + ' · ' + Math.round(avance(m) * 100) + '%' + (m.pausedAt ? ' · ⏸ ' + esc((m.pausaMotivo && m.pausaMotivo.nombre) || 'pausa') : '') : '○ Libre') + '</div>' +
				'<div style="display:flex;gap:8px;margin-top:10px"><button class="btn" style="flex:1;min-height:40px;justify-content:center" data-armador="' + r.armadorId + '">Ver recorrido</button><button class="btn primary" style="flex:1;min-height:40px;justify-content:center" data-mover-armador="' + r.armadorId + '">Mover…</button></div></div>';
		}).join('') + '</div>' + apoyoTurno();
	}

	/** Contadores, patinadores y montacarguistas: lo que llevan en el turno y lo que tienen asignado (operacion/estado). */
	function apoyoTurno() {
		var D = IDG.PisoOp && IDG.PisoOp.datos();
		if (!D || !D.asignacion) return '';
		var gente = (D.personal || []).filter(function (p) { return (p.funciones || []).some(function (f) { return f === 'conteo' || f === 'mover'; }); });
		if (!gente.length) return '';
		return K.titulo('Apoyo en el turno') + '<div style="font-size:12px;color:var(--mut);margin:-4px 2px 10px">Lo que cumplió cada quien y lo que tiene asignado. Asígnales tareas en la pestaña Inventario («Le toca a…»).</div>' +
			'<div class="sup-team">' + gente.map(function (p) {
				var t = p.turno || { mover: 0, unidades: 0, conteos: 0, cuadrados: 0, pendientes: 0 }, cuenta = p.funciones.indexOf('conteo') >= 0;
				var stats = cuenta ? miniStat('Contadas', t.conteos) + miniStat('Cuadró 1.ª', t.conteos ? Math.round(t.cuadrados / t.conteos * 100) + '%' : '—', t.conteos >= 5 && t.cuadrados / t.conteos < 0.8) + miniStat('Por hacer', t.pendientes)
					: miniStat('Tareas', t.mover) + miniStat('Unidades', t.unidades) + miniStat('Por hacer', t.pendientes);
				return '<div class="sup-card"><div style="display:flex;gap:10px;align-items:center"><b style="flex:1">' + esc(p.name) + '</b><span style="font-size:12px;color:var(--mut)">' + esc(p.cargo || p.rol) + '</span></div>' +
					'<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-top:10px;font-size:11.5px;color:var(--mut)">' + stats + '</div>' +
					(!t.pendientes && !t.mover && !t.conteos ? '<div style="font-size:12px;color:var(--mut);margin-top:8px">○ Sin tareas en el turno</div>' : '') + '</div>';
			}).join('') + '</div>';
	}

	function tabIncidencias() {
		var inc = incidencias();
		if (!inc.length) return K.vacio('✅', 'Sin incidencias abiertas', 'Cuando un armador reporte un faltante o un daño, aparecerá aquí.');
		return '<div style="display:grid;gap:10px">' + inc.map(function (x) {
			var m = x.m, p = x.p;
			return '<div style="background:var(--panel);border:1px solid var(--line);border-left:5px solid ' + C.violet + ';border-radius:14px;padding:14px"><div style="font-weight:700;font-size:14px">⚠ ' + esc(p.descripcion) + '</div>' +
				'<div style="font-size:12px;color:var(--mut);margin-top:3px"><span class="mono">' + esc(p.codigo) + '</span> · ' + p.cantidad + ' und · ' + esc(m.zonaCode) + ' · <button class="btn ghost sm" style="padding:0;color:var(--accent)" data-marbete="' + m.id + '">' + esc(m.code) + '</button></div>' +
				'<div style="font-size:13px;margin-top:8px;padding:8px 10px;border-radius:10px;background:var(--panel2)">«' + esc(p.incidentNote || 'Sin nota') + '» — ' + esc(m.armadorName || 'armador') + (p.completedAt ? ', ' + K.fmtHace(p.completedAt, ahora()) : '') + '</div>' +
				'<input class="sup-input" style="margin-top:10px" placeholder="¿Cómo se resolvió? (opcional)" data-nota-inc="' + p.id + '">' +
				'<button data-resolver="' + p.id + '" style="width:100%;margin-top:8px;padding:13px;border-radius:12px;border:0;background:' + C.violet + ';color:#fff;font:inherit;font-weight:700;font-size:14.5px;cursor:pointer">Marcar resuelta</button></div>';
		}).join('') + '</div>';
	}

	// ─── Hojas ────────────────────────────────────────────────────────────
	function hojaFamilia(code, pls) {
		var p = pls.find(function (x) { return x.code === code; });
		if (!p) return K.sheet('Familia', '', K.vacio('📦', 'Esta familia ya no está en tu lista'));
		var ms = S.marbetes.filter(function (m) { return m.zonaId === p.id; });
		var curso = ms.filter(function (m) { return m.status === 'active' || (m.status === 'pending' && m.armadorId); });
		var listos = ms.filter(function (m) { return m.status === 'completed'; }).sort(function (a, b) { return (a.revisadoAt ? 1 : 0) - (b.revisadoAt ? 1 : 0) || (b.finishedAt || 0) - (a.finishedAt || 0); });
		// Mismo orden que la cola del armador: camión CRÍTICO/URGENTE → Cargue T2 → código → llegada.
		var cola = ms.filter(function (m) { return m.status === 'pending' && !m.armadorId; }).filter(IDG.enColaT2).sort(function (a, b) { return IDG.compararT2(a, b) || a.code.localeCompare(b.code) || (a.createdAt || 0) - (b.createdAt || 0); });
		var cands = candidatos(p.code, pls), cs = consejos(p, cands);
		var h = '<div style="display:flex;gap:14px;align-items:center">' + K.anillo(p.pct, 86, 10, p.pct >= 1 ? C.green : null, 'listos') +
			'<div style="flex:1;font-size:13px;display:grid;gap:3px"><div><b>' + p.listos + '</b> de ' + p.total + ' listos · <b>' + p.enCurso + '</b> en curso · <b style="' + (p.cola && !p.gente.length ? 'color:' + C.red : '') + '">' + p.cola + '</b> en cola</div>' +
			'<div>⏱ Termina en <b>' + K.fmtEta(p.etaMin) + '</b>' + (p.cola > 0 && p.etaMin !== 0 ? '<span style="color:var(--mut)"> · con +1: ' + K.fmtEta(p.etaMas1Min) + '</span>' : '') + '</div>' +
			'<div style="color:var(--mut)">Trabajo pendiente ≈ ' + K.fmtMin(p.restanteMin) + ' · rendimiento ' + (p.rendimiento === null ? '—' : p.rendimiento + '%') + '</div></div></div>';
		if (cs.length) h += K.titulo('Qué hacer para terminar rápido') + '<div style="display:grid;gap:6px">' + cs.map(function (c) { return consejoRow(c, null, true); }).join('') + '</div>';
		h += K.titulo('Armadores sugeridos para asignar', '<button class="btn ghost sm" data-asignar-familia="' + esc(code) + '">Ver todos</button>') + '<div style="display:grid;gap:6px">' + (cands.slice(0, 3).map(function (c) { return candidatoRow(c, false, code); }).join('') || '<div style="font-size:13px;color:var(--mut)">No hay más armadores disponibles.</div>') + '</div>';
		h += K.titulo('Equipo en la familia (' + p.gente.length + ')') + (p.gente.map(function (g) {
			return '<div style="display:flex;gap:10px;align-items:center;padding:8px 0;border-bottom:1px solid var(--line)"><span style="width:30px;height:30px;border-radius:9px;background:' + esc(g.color) + ';color:#fff;display:grid;place-items:center;font-weight:800">' + esc(g.name[0]) + '</span><button data-armador="' + g.id + '" style="flex:1;border:0;background:transparent;text-align:left;font:inherit;color:var(--tx);cursor:pointer;font-weight:600">' + esc(g.name) + '</button>' + (g.zonaAsignadaId === p.id ? '<button class="btn sm" style="min-height:36px" data-quitar="' + g.id + '">Quitar</button>' : '') + '</div>';
		}).join('') || '<div style="font-size:13px;color:var(--mut)">Nadie asignado.</div>');
		h += K.titulo('En curso (' + curso.length + ')') + (curso.map(function (m) { return filaMarbete(m, '<span style="font-size:12px;color:' + C.amber + ';font-weight:700;text-align:right">' + esc((m.armadorName || '').split(' ')[0]) + '<br>' + Math.round(avance(m) * 100) + '%</span>'); }).join('') || '<div style="font-size:13px;color:var(--mut)">Nadie armando ahora.</div>');
		h += K.titulo('Listos (' + listos.length + ')') + (listos.map(function (m) { return filaMarbete(m, '<span style="font-size:11.5px;font-weight:700;text-align:right;color:' + (m.revisadoAt ? C.green : C.amber) + '">' + (m.revisadoAt ? '✓ Revisado' : 'Por revisar') + '<br><span style="font-weight:400;color:var(--mut)">' + (m.recogidoAt ? 'recogido' : K.fmtHace(m.finishedAt, ahora())) + '</span></span>'); }).join('') || '<div style="font-size:13px;color:var(--mut)">Aún no hay marbetes listos.</div>');
		h += K.titulo('En cola (' + cola.length + ')') + (cola.length ? '<div style="font-size:12px;color:var(--mut);margin-bottom:2px">Toca un marbete para asignárselo a un armador.</div>' : '<div style="font-size:13px;color:var(--mut)">Sin cola.</div>') + cola.map(function (m) { return filaMarbete(m, '<span class="btn sm" style="min-height:32px;pointer-events:none">Asignar</span>'); }).join('');
		return K.sheet(p.name, 'Sector ' + p.sector, h);
	}
	function hojaAsignarFamilia(code, pls, sugerido) {
		var p = pls.find(function (x) { return x.code === code; }), cands = candidatos(code, pls);
		if (sugerido) cands.sort(function (a, b) { return (b.a.id === sugerido) - (a.a.id === sugerido); });
		return K.sheet('Asignar armador a ' + (p ? p.name : code), p ? p.cola + ' en cola · ≈ ' + K.fmtMin(p.restanteMin) + ' de trabajo · ' + p.gente.length + ' persona' + (p.gente.length === 1 ? '' : 's') + ' · con +1 termina en ' + K.fmtEta(p.etaMas1Min) : '',
			'<div style="font-size:12.5px;color:var(--mut);margin-bottom:10px">Ordenados por conveniencia: primero quien no tiene familia o está en una sin trabajo. Al asignar, al armador le llega un aviso con sonido y ve los marbetes de la familia.</div><div style="display:grid;gap:8px">' +
			(cands.map(function (c, i) { return candidatoRow(c, i === 0, code); }).join('') || K.vacio('👷', 'No hay más armadores')) + '</div>');
	}
	function hojaMover(id, pls) {
		var a = arm(id); if (!a) return K.sheet('Mover', '', K.vacio('👷', 'No encontramos a esta persona'));
		var nec = masNecesitada(pls), sc = function (p) { return p.gente.length ? p.restanteMin / p.gente.length : p.restanteMin * 3; };
		var ord = pls.slice().sort(function (x, y) { return ((nec && y.code === nec.code) ? 1 : 0) - ((nec && x.code === nec.code) ? 1 : 0) || sc(y) - sc(x); });
		return K.sheet('Mover a ' + a.name, a.zonaAsignadaCode ? 'Hoy en ' + nombreFam(a.zonaAsignadaCode) + '. Elige la familia nueva.' : 'No tiene familia. Elige dónde trabajará.',
			'<div style="display:grid;gap:8px">' + ord.map(function (p) {
				var actual = a.zonaAsignadaId === p.id, sinGente = p.cola > 0 && !p.gente.length, sug = nec && p.code === nec.code;
				return '<button ' + (actual ? 'disabled' : 'data-mover="' + a.id + '" data-a="' + esc(p.code) + '"') + ' style="display:flex;gap:10px;align-items:center;text-align:left;padding:11px 12px;border-radius:12px;border:1.5px solid ' + (sug ? 'var(--accent)' : sinGente ? C.red : 'var(--line)') + ';background:' + (actual ? 'var(--panel2)' : 'var(--panel)') + ';font:inherit;color:var(--tx);cursor:' + (actual ? 'default' : 'pointer') + ';opacity:' + (actual ? 0.6 : 1) + '">' +
					K.anillo(p.pct, 44, 5, null, null, '<span style="font-size:10px">' + Math.round(p.pct * 100) + '%</span>') +
					'<div style="flex:1"><div style="font-weight:800">' + esc(p.name) + ' ' + (sug ? K.chip('Sugerida', 'color:var(--accent)') : '') + (actual ? ' <span style="font-size:11px;color:var(--mut)">(actual)</span>' : '') + '</div><div style="font-size:12px;color:' + (sinGente ? C.red : 'var(--mut)') + '">' + p.cola + ' en cola · ' + p.gente.length + ' persona' + (p.gente.length === 1 ? '' : 's') + ' · termina en ' + K.fmtEta(p.etaMin) + '</div></div>' +
					(!actual ? '<span class="btn sm primary">Aquí</span>' : '') + '</button>';
			}).join('') + '</div>' + (a.zonaAsignadaCode ? '<button class="btn" style="width:100%;margin-top:12px;min-height:42px;justify-content:center" data-quitar="' + a.id + '">Quitar de ' + esc(nombreFam(a.zonaAsignadaCode)) + ' (queda sin familia)</button>' : ''));
	}
	function hojaMarbete(id) {
		var m = S.marbetes.find(function (x) { return x.id === id; });
		if (!m) return K.sheet('Marbete', '', K.vacio('📄', 'Este marbete ya no está en el turno'));
		var est = { pending: 'En cola', active: 'En curso', completed: 'Listo', cancelled: 'Cancelado' }[m.status];
		var dur = m.durationMs ? (m.durationMs - (m.pauseMs || 0)) / 60000 : m.startedAt ? IDG.efectivoMs(m, ahora(), S.bodega.almuerzo) / 60000 : null;
		var h = '<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:12.5px">' + info('Ruta', esc(m.rutaCorta || '—')) + info('Camión / placa', esc([m.camion && 'Camión ' + m.camion, m.placa].filter(Boolean).join(' · ') || '—')) +
			info('Pallet', m.pallet ? esc(m.pallet) + (m.palletTotal ? ' de ' + esc(m.palletTotal) : '') : '—') + info('Armador', esc(m.armadorName || '—')) + info('Tiempo', IDG.hora(m.startedAt) + ' → ' + IDG.hora(m.finishedAt) + ' · ' + K.fmtMin(dur)) +
			(m.recogidoAt ? info('Recogido', IDG.hora(m.recogidoAt) + ' · ' + esc(m.recogidoPorName || 'patinador')) : '') + info('Unidades', m.totalUnits + ' en ' + m.totalProducts + ' productos') + '</div>';
		if (m.status === 'pending' && !m.armadorId) {
			var lista = (S.armadores || []).map(function (a) { return { a: a, ocupado: S.marbetes.find(function (x) { return x.status === 'active' && x.armadorId === a.id; }), suya: a.zonaAsignadaId === m.zonaId }; })
				.sort(function (x, y) { return (y.suya ? 1 : 0) - (x.suya ? 1 : 0) || (x.ocupado ? 1 : 0) - (y.ocupado ? 1 : 0) || x.a.name.localeCompare(y.a.name); });
			var fila = function (x) {
				return '<div style="display:flex;gap:10px;align-items:center;padding:8px 0;border-bottom:1px solid var(--line)"><span style="width:30px;height:30px;border-radius:9px;background:' + esc(x.a.color) + ';color:#fff;display:grid;place-items:center;font-weight:800;flex:none">' + esc(x.a.name[0]) + '</span>' +
					'<div style="flex:1;min-width:0"><div style="font-weight:600">' + esc(x.a.name) + '</div><div style="font-size:12px;color:' + (x.ocupado ? C.amber : 'var(--mut)') + '">' + (x.ocupado ? 'Ocupado con ' + esc(x.ocupado.code) : x.suya ? 'Libre · de esta familia' : 'Libre · ' + (x.a.zonaAsignadaCode ? esc(nombreFam(x.a.zonaAsignadaCode)) : 'sin familia')) + '</div></div>' +
					'<button class="btn sm' + (x.ocupado ? '' : ' primary') + '" style="min-height:38px;opacity:' + (x.ocupado ? 0.45 : 1) + '" ' + (x.ocupado ? 'disabled' : 'data-asignar-marbete="' + m.id + '" data-armador-id="' + x.a.id + '"') + '>' + (x.ocupado ? 'Ocupado' : 'Asignar') + '</button></div>';
			};
			var suyos = lista.filter(function (x) { return x.suya; }), otros = lista.filter(function (x) { return !x.suya; });
			h += K.titulo('Asignar este marbete a un armador') + '<div style="font-size:12.5px;color:var(--mut);margin-bottom:4px">Le aparece al instante como su marbete en curso, con aviso. Solo a quien no tenga otro marbete en curso.</div>' +
				(suyos.map(fila).join('') || '<div style="font-size:13px;color:var(--mut);padding:6px 0">Nadie asignado a esta familia.</div>') +
				(otros.length ? (ui.hoja.verOtros ? otros.map(fila).join('') : '<button class="btn ghost sm" style="margin-top:6px" data-ver-otros>Ver armadores de otras familias (' + otros.length + ')</button>') : '');
		}
		h += K.titulo('Productos') + (m.products || []).map(function (p) {
			var abierta = p.status === 'incident' && !p.incidentResolvedAt;
			return '<div style="padding:10px 0;border-bottom:1px solid var(--line)"><div style="display:flex;gap:8px;align-items:flex-start"><span title="' + esc(IDG.estadoProd(p)) + '" style="width:22px;text-align:center;color:' + (IDG.prodListo(p) ? C.green : p.status === 'incident' ? C.violet : 'var(--faint)') + ';font-weight:800">' + (IDG.prodListo(p) ? '✓' : p.status === 'incident' ? '⚠' : '○') + '</span>' +
				'<div style="flex:1;min-width:0"><div style="font-size:13px">' + IDG.descripcion(p.descripcion) + (p.agregadoAt ? '<span style="margin-left:6px;font-size:9.5px;font-weight:800;color:#7C3AED">AGREGADO</span>' : '') + '</div><div class="mono" style="font-size:11.5px;color:var(--faint)">' + esc(p.codigo) + '</div>' +
				(p.status === 'incident' ? '<div style="font-size:12px;margin-top:4px;color:' + (abierta ? C.violet : 'var(--mut)') + '">' + (IDG.prodListo(p) ? '✓ Ya completado · ' : 'Sin completar · ') + '«' + esc(p.incidentNote || 'Sin nota') + '»' + (p.incidentResolvedAt ? ' · resuelta por ' + esc(p.incidentResolvedByName || '—') + (p.incidentResolutionNote ? ': ' + esc(p.incidentResolutionNote) : '') : '') + '</div>' : '') + '</div>' +
				'<b class="mono" style="font-size:13px">' + (p.cantidadReal != null ? p.cantidadReal : p.cantidad) + '</b></div>' +
				(abierta ? '<div style="display:flex;gap:6px;margin-top:8px;padding-left:30px"><input class="sup-input" style="flex:1;min-width:0;padding:9px 10px;font-size:13.5px" placeholder="¿Cómo se resolvió?" data-nota-inc="' + p.id + '"><button class="btn sm" style="background:' + C.violet + ';color:#fff;border-color:' + C.violet + ';min-height:40px" data-resolver="' + p.id + '">Resolver</button></div>' : '') + '</div>';
		}).join('');
		h += K.titulo('Revisión del supervisor') + (m.revisadoAt ? '<div style="padding:12px;border-radius:12px;background:' + C.greenSoft + ';font-size:13px">✓ Revisado por <b>' + esc(m.revisadoPorName || 'supervisor') + '</b> a las ' + IDG.hora(m.revisadoAt) + (m.revisionNota ? '<div style="margin-top:4px">«' + esc(m.revisionNota) + '»</div>' : '') + '</div>'
			: m.status !== 'completed' ? '<div style="font-size:13px;color:var(--mut)">Se puede revisar cuando el marbete esté listo.</div>'
				: '<textarea class="sup-input" rows="2" placeholder="Observación (opcional): estiba, etiqueta, film, cantidades…" id="nota-rev" style="resize:vertical"></textarea><button data-revisar="' + m.id + '" style="width:100%;margin-top:8px;padding:14px;border-radius:12px;border:0;background:' + C.green + ';color:#fff;font:inherit;font-weight:800;font-size:15px;cursor:pointer">✓ Marcar como revisado</button>');
		return K.sheet(m.code, est + ' · ' + m.zonaCode, h);
	}
	function hojaArmador(id) {
		var a = arm(id), r = stat(id);
		if (!a) return K.sheet('Armador', '', K.vacio('👷', 'No encontramos a esta persona'));
		var mios = S.marbetes.filter(function (m) { return m.armadorId === id; }).sort(function (x, y) { return (y.startedAt || 0) - (x.startedAt || 0); });
		var h = (r ? '<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;font-size:11.5px;color:var(--mut)">' + miniStat('Und/h', r.undHora || '—') + miniStat('Marbetes', r.marbetes) + miniStat('Rendim.', r.rendimiento === null ? '—' : r.rendimiento + '%') + miniStat('En su tiempo', r.cumplimiento === null ? '—' : r.cumplimiento + '%') + '</div>' +
			'<div style="font-size:12.5px;color:var(--mut);margin-top:8px">' + r.level.icon + ' ' + esc(r.level.name) + ' · ' + r.hoy.total + ' XP hoy · puesto #' + r.puesto + '</div>' : '') +
			'<button class="btn primary" style="width:100%;min-height:42px;margin-top:12px;justify-content:center" data-mover-armador="' + id + '">' + (a.zonaAsignadaCode ? 'Mover de ' + esc(nombreFam(a.zonaAsignadaCode)) + '…' : 'Asignar a una familia…') + '</button>' +
			K.titulo('Recorrido del turno (' + mios.length + ')') + (mios.map(function (m) {
				var min = m.status === 'completed' && m.durationMs ? (m.durationMs - (m.pauseMs || 0)) / 60000 : m.status === 'active' ? IDG.efectivoMs(m, ahora(), S.bodega.almuerzo) / 60000 : null, e = IDG.minutosEsperados(m, S.regla);
				return filaMarbete(m, '<span style="font-size:11.5px;text-align:right;color:' + (m.status === 'active' ? C.amber : 'var(--mut)') + '">' + (m.status === 'active' ? '▶ ' + Math.round(avance(m) * 100) + '%' : IDG.hora(m.finishedAt)) + '<br>' + K.fmtMin(min) + (e ? ' / ' + K.fmtMin(e) : '') + '</span>');
			}).join('') || '<div style="font-size:13px;color:var(--mut)">Todavía no ha tomado marbetes en el turno.</div>');
		return K.sheet(a.name, a.zonaAsignadaCode ? 'Familia ' + nombreFam(a.zonaAsignadaCode) : 'Sin familia', h);
	}

	// ─── Pintar ───────────────────────────────────────────────────────────
	function pintar() {
		var pls = planes(), inc = incidencias(), scroll = window.scrollY;
		var hojaScroll = IDG.$('[data-scroll-hoja]', raiz); hojaScroll = hojaScroll ? hojaScroll.scrollTop : 0;
		var tabs = [
			{ id: 'resumen', label: 'Resumen', icon: I.chart },
			{ id: 'familias', label: 'Familias', icon: I.box, badge: pls.filter(function (p) { return p.cola > 0 && !p.gente.length; }).length },
			{ id: 'equipo', label: 'Equipo', icon: I.users },
			{ id: 'incidencias', label: 'Incidencias', icon: I.alert, badge: inc.length },
			// Día completo: patio, auditoría, manifiestos y equipos; devoluciones (piso-operacion.js)
			{ id: 'despacho', label: 'Despacho', icon: I.route, badge: IDG.PisoOp.badge('despacho') },
			{ id: 'retornos', label: 'Retornos', icon: I.history, badge: IDG.PisoOp.badge('retornos') },
			{ id: 'inventario', label: 'Inventario', icon: I.qr, badge: IDG.PisoOp.badge('inventario') },
		];
		var aviso = '<div style="font-size:12.5px;color:var(--mut);margin-bottom:10px">' + (S.limitado ? 'Supervisas ' + S.familias.length + ' familia' + (S.familias.length === 1 ? '' : 's') + ': ' + S.familias.map(function (f) { return esc(f.name || f.code); }).join(', ') : 'Supervisas todas las familias') +
			(!S.bodega.jornadaActiva ? ' · Jornada no iniciada' : '') + (S.bodega.jornadaPausedAt ? ' · Jornada en pausa' : '') + '</div>';
		var cuerpo = K.estilos + aviso + (ui.tab === 'familias' ? tabFamilias(pls) : ui.tab === 'equipo' ? tabEquipo() : ui.tab === 'incidencias' ? tabIncidencias()
			: ui.tab === 'despacho' || ui.tab === 'retornos' || ui.tab === 'inventario' ? IDG.PisoOp.html(ui.tab) : tabResumen(pls));
		var hj = ui.hoja, hoja = !hj ? IDG.PisoOp.hoja() : hj.k === 'familia' ? hojaFamilia(hj.code, pls) : hj.k === 'asignarFamilia' ? hojaAsignarFamilia(hj.code, pls, hj.sugerido) : hj.k === 'mover' ? hojaMover(hj.id, pls) : hj.k === 'marbete' ? hojaMarbete(hj.id) : hj.k === 'armador' ? hojaArmador(hj.id) : '';
		// Lo que se está escribiendo en una nota no se pierde al repintar.
		var notas = {}; IDG.$$('[data-nota-inc]', raiz).forEach(function (x) { if (x.value) notas[x.dataset.notaInc] = x.value; });
		var rev = IDG.$('#nota-rev', raiz); rev = rev ? rev.value : '';
		var keep = IDG.PisoOp.leerKeep(raiz);
		raiz.innerHTML = K.shell({ nombre: S.yo.name, color: S.yo.color, rol: 'Supervisor', empresa: S.bodega.name, tabs: tabs, tab: ui.tab, cuerpo: cuerpo }) + hoja;
		Object.keys(notas).forEach(function (k) { IDG.$$('[data-nota-inc="' + k + '"]', raiz).forEach(function (x) { x.value = notas[k]; }); });
		if (rev && IDG.$('#nota-rev', raiz)) IDG.$('#nota-rev', raiz).value = rev;
		IDG.PisoOp.ponerKeep(raiz, keep);
		window.scrollTo(0, scroll);
		var hs = IDG.$('[data-scroll-hoja]', raiz); if (hs) hs.scrollTop = hojaScroll;
	}

	// ─── Eventos ──────────────────────────────────────────────────────────
	K.eventos(raiz, function () { if (!ui.hoja && IDG.PisoOp.cerrarHoja()) { pintar(); return; } ui.hoja = (ui.hoja && ui.hoja.volver) || null; pintar(); }, pintar);
	raiz.addEventListener('click', function (ev) {
		var t = ev.target, el;
		if ((el = t.closest('[data-tab]'))) { ui.tab = el.dataset.tab; ui.hoja = null; pintar(); window.scrollTo(0, 0); return; }
		if ((el = t.closest('[data-k^="tab-"]'))) { ui.tab = el.dataset.k.slice(4); pintar(); window.scrollTo(0, 0); return; }
		if ((el = t.closest('[data-consejo]'))) {
			var a = JSON.parse(el.dataset.consejo);
			if (a.tipo === 'asignar') ui.hoja = { k: 'asignarFamilia', code: a.code, sugerido: a.armador };
			else if (a.tipo === 'revisar') ui.hoja = { k: 'familia', code: a.code };
			else if (a.tipo === 'incidencias') { ui.tab = 'incidencias'; ui.hoja = null; }
			pintar(); return;
		}
		if ((el = t.closest('[data-asignar-familia]'))) { ui.hoja = { k: 'asignarFamilia', code: el.dataset.asignarFamilia, volver: ui.hoja }; pintar(); return; }
		if ((el = t.closest('[data-familia]'))) { ui.hoja = { k: 'familia', code: el.dataset.familia }; pintar(); return; }
		if ((el = t.closest('[data-marbete]'))) { ui.hoja = { k: 'marbete', id: +el.dataset.marbete, volver: ui.hoja }; pintar(); return; }
		if ((el = t.closest('[data-mover-armador]'))) { ui.hoja = { k: 'mover', id: +el.dataset.moverArmador, volver: ui.hoja }; pintar(); return; }
		if ((el = t.closest('[data-armador]'))) { ui.hoja = { k: 'armador', id: +el.dataset.armador, volver: ui.hoja }; pintar(); return; }
		if ((el = t.closest('[data-ver-otros]'))) { ui.hoja.verOtros = true; pintar(); return; }
		if (ui.ocupado) return;
		if ((el = t.closest('[data-mover]'))) {
			var fam = (S.familias || []).find(function (f) { return f.code === el.dataset.a; });
			if (!fam) return;
			var vol = ui.hoja && ui.hoja.k === 'familia' ? ui.hoja : null;
			accion('armadores/' + el.dataset.mover + '/familia', { familia: fam.id }).then(function () { ui.hoja = vol || (ui.hoja && ui.hoja.k === 'asignarFamilia' ? { k: 'familia', code: fam.code } : null); pintar(); }).catch(function () { /* */ });
			return;
		}
		if ((el = t.closest('[data-quitar]'))) { var q = arm(+el.dataset.quitar); IDG.confirmar('¿Quitar a ' + q.name + ' de su familia?', 'Queda sin familia hasta que lo asignes de nuevo.', 'Quitar').then(function (ok) { if (ok) accion('armadores/' + q.id + '/familia', { familia: null }).catch(function () { /* */ }); }); return; }
		if ((el = t.closest('[data-asignar-marbete]'))) { accion('marbetes/' + el.dataset.asignarMarbete + '/asignar', { armador: +el.dataset.armadorId }).then(function () { ui.hoja = (ui.hoja && ui.hoja.volver) || null; pintar(); }).catch(function () { /* */ }); return; }
		if ((el = t.closest('[data-resolver]'))) { var n = IDG.$('[data-nota-inc="' + el.dataset.resolver + '"]', raiz); accion('productos/' + el.dataset.resolver + '/resolver', { nota: n ? n.value : null }).catch(function () { /* */ }); return; }
		if ((el = t.closest('[data-revisar]'))) { var nr = IDG.$('#nota-rev', raiz); accion('marbetes/' + el.dataset.revisar + '/revisar', { nota: nr ? nr.value : null }).catch(function () { /* */ }); return; }
	});

	IDG.PisoOp.iniciar(raiz, CFG.rutas.operacion, pintar);
	pintar();
	IDG.vivo(S.bodega.id, refrescar, 15000);
})();
