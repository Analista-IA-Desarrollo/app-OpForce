/*
 * INDEGA nativo · Operación en vivo (port de frontend/components/admin/mod-envivo.tsx).
 * Lee SOLO el estado del panel (EstadoServicio::panel → PostgreSQL), que llega en vivo por Reverb
 * (P.pintar). Con cada estado nuevo recalcula el modelo de la ciudad (IDG.Vivo, panel-envivo-modelo.js)
 * y repinta: franja del turno, seis KPIs, Ciudad 3D / Plano 2D / Lista / Despacho, panel lateral
 * (Alertas, Ficha, Juego) y Ritmo por hora.
 * Despacho: si hay tablero de Cargue T2 del día, arriba va el muelle por andén (muelle-t2.ts / muelle-view.tsx):
 * en el muelle, en cola y despachadas de cada andén; los marbetes cuya ruta no está en el tablero, aparte.
 * Omitido frente al original: Modo TV, «Probar demo», señal/presencia de los celulares, el muelle T2 dibujado
 * en el patio 3D (aquí va en 2D), mover fichas del plano y ajustes de la familia (ver informe).
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, esc = IDG.esc, V = IDG.Vivo, C3 = IDG.Ciudad3D, D3 = IDG.Despacho3D, CAM = IDG.Camion3D;
	var CFG_EV = window.IDG_ENVIVO || {};
	var leer = function (k, d) { try { return localStorage.getItem(k) || d; } catch (e) { return d; } };
	var guardar = function (k, v) { try { localStorage.setItem(k, v); } catch (e) { /* sin almacenamiento */ } };

	var gl = C3.detectar();
	var ui = {
		vista: gl.ok ? 'ciudad' : 'lista', tab: 'alertas', sel: null, buscar: '', ritmoSel: null, abiertos: {}, prior: null,
		juego: leer('siamo:ciudad-juego', 'on') !== 'off',
		rotulos: leer('siamo:ciudad-rotulos', 'todos'),
		calidad: leer('siamo:ciudad-calidad', gl.software ? 'liviana' : 'alta'),
		calidadElegida: !!leer('siamo:ciudad-calidad', ''),
		// 🚚 Despacho: lista de tarjetas o 3D (camiones por bahía o muelle por andén del Cargue T2).
		desp: leer('siamo:despacho-vista', 'lista'), despModo: leer('siamo:despacho-modo', 'camiones'),
		plano: { key: null, datos: null, t: 0, cargando: false }, camion2d: leer('siamo:camion-vista', '') === '2d',
	};
	var ROT_LABEL = { todos: 'todos', alertas: 'solo alertas', ocultos: 'ocultos' };
	var ESTADO_PERSONA = { trabajando: 'Trabajando un marbete', en_zona: 'En su familia, sin marbete activo', sin_zona: 'Sin familia asignada' };
	var ctx = null, visor = null, visorD = null;

	// ─── Estilos propios ────────────────────────────────────────────────────
	var css = document.createElement('style');
	css.textContent =
		'.ev-grid{display:grid;grid-template-columns:minmax(0,1fr) 350px;gap:12px;align-items:start}' +
		'@media (max-width:1000px){.ev-grid{grid-template-columns:1fr}}' +
		'.ev-alto{height:max(520px,calc(100vh - 330px))}' +
		'.ev-rot{position:absolute;left:0;top:0;white-space:nowrap;font-size:11.5px;background:var(--panel);color:var(--tx);border:1px solid var(--line);border-radius:8px;padding:3px 8px;box-shadow:var(--shadow);display:flex;flex-direction:column;align-items:center;gap:1px}' +
		'.ev-rot>b{font-weight:700}.ev-rot-dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:4px}' +
		'.ev-rot-det{display:none;font-size:10.5px;color:var(--mut)}.ev-detalle .ev-rot-det{display:block}' +
		'.ev-rot-persona{font-size:10.5px;padding:1px 6px;border-radius:99px;opacity:.92}.ev-rot-armador{display:none}.ev-detalle .ev-rot-armador{display:flex}' +
		'.ev-hover{position:absolute;left:0;top:0;z-index:5;pointer-events:none;max-width:280px;background:var(--panel);color:var(--tx);border:1px solid var(--line);border-radius:10px;padding:8px 10px;box-shadow:var(--shadow);font-size:12px;line-height:1.45}' +
		'.ev-hover b{font-size:13px}.ev-hover-sub{color:var(--mut);font-size:11.5px}.ev-hover-pie{margin-top:5px;font-size:10.5px;color:var(--faint)}' +
		'.ev-rot-zona{background:var(--panel2)}.ev-rot-sector{background:transparent;border:0;box-shadow:none;font-size:10px;font-weight:700;letter-spacing:.08em;color:var(--faint)}' +
		'.ev-bar{height:6px;background:var(--line);border-radius:99px;overflow:hidden}.ev-bar>i{display:block;height:100%;border-radius:99px}' +
		'.ev-dot{display:inline-block;border-radius:50%;flex:none}' +
		'.ev-sec{margin-top:14px}.ev-sec-h{font-size:11px;font-weight:700;letter-spacing:.06em;color:var(--faint);text-transform:uppercase;margin-bottom:6px;display:flex;justify-content:space-between;align-items:center}' +
		'.ev-stat{background:var(--panel2);border:1px solid var(--line);border-radius:9px;padding:7px 9px}.ev-stat>div:first-child{font-size:10.5px;color:var(--faint)}.ev-stat>div:last-child{font-size:16px;font-weight:600}' +
		'.ev-row{display:flex;justify-content:space-between;align-items:center;gap:8px;width:100%;text-align:left;padding:6px 0;border:0;border-bottom:1px solid var(--line);background:transparent;color:var(--tx);font:inherit;font-size:12px;cursor:pointer}' +
		'.ev-alerta{text-align:left;border:1px solid var(--line);border-radius:10px;padding:9px 11px;background:var(--panel2);cursor:pointer;font:inherit;color:var(--tx);width:100%}' +
		'.ev-tabla{width:100%;border-collapse:collapse}.ev-tabla th{text-align:left;font-size:11px;color:var(--faint);font-weight:600;padding:8px 10px;border-bottom:1px solid var(--line);position:sticky;top:0;background:var(--panel)}' +
		'.ev-tabla td{font-size:12.5px;padding:8px 10px;border-bottom:1px solid var(--line)}.ev-tabla tbody tr{cursor:pointer}.ev-tabla tbody tr:hover{background:var(--panel2)}' +
		'.ev-plano{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px}' +
		'.ev-ficha-fam{border-radius:10px;padding:8px 10px;cursor:pointer;border:2px solid;font-size:12px;min-height:72px;display:flex;flex-direction:column;gap:3px}' +
		'.ev-sel{width:100%;padding:8px 10px;border-radius:9px;border:1px solid var(--line2);background:var(--panel);color:var(--tx);font:inherit;font-size:12.5px}' +
		'.ev-busca{position:absolute;top:calc(100% + 4px);left:0;right:0;z-index:30;padding:4px}' +
		'@keyframes evpulse{0%,100%{opacity:1}50%{opacity:.3}}';
	document.head.appendChild(css);

	// ─── Esqueleto ──────────────────────────────────────────────────────────
	P.vista.innerHTML =
		'<div style="padding-bottom:24px">' +
		'<div id="ev-franja"></div><div id="ev-kpis"></div><div id="ev-oper"></div>' +
		'<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:12px 0 10px">' +
		'<div class="seg" id="ev-vistas"></div>' +
		'<div style="position:relative;flex:1 1 220px;max-width:340px"><input id="ev-buscar" class="idg-sel" style="width:100%" placeholder="Buscar familia, armador, camión o marbete…" aria-label="Buscar en la operación" autocomplete="off"><div id="ev-res"></div></div>' +
		'<div id="ev-botones" style="margin-left:auto;display:flex;gap:8px;flex-wrap:wrap"></div></div>' +
		'<div id="ev-aviso"></div>' +
		'<div class="ev-grid"><div class="ev-alto"><div class="panel" id="ev-stage" style="height:100%;overflow:hidden;position:relative;padding:0">' +
		'<div id="ev-3d" style="position:absolute;inset:0"></div><div id="ev-3dd" style="position:absolute;inset:0;display:none"></div><div id="ev-2d" style="position:absolute;inset:0;overflow:auto"></div><div id="ev-leyenda"></div></div></div>' +
		'<div class="panel ev-alto" style="display:flex;flex-direction:column;overflow:hidden;padding:0"><div class="seg" id="ev-tabs" style="margin:10px;box-shadow:none"></div>' +
		'<div id="ev-lado" style="overflow-y:auto;padding:0 14px 16px;flex:1"></div></div></div>' +
		'<div id="ev-ritmo" style="margin-top:14px"></div></div>';
	var $ = function (id) { return document.getElementById(id); };

	// ─── Ayudas de pintado ──────────────────────────────────────────────────
	var dot = function (c, s) { s = s || 10; return '<span class="ev-dot" style="width:' + s + 'px;height:' + s + 'px;background:' + c + '"></span>'; };
	var bar = function (v, c, h) { return '<div class="ev-bar" style="height:' + (h || 6) + 'px"><i style="width:' + Math.round(Math.max(0, Math.min(1, v)) * 100) + '%;background:' + (c || 'var(--accent)') + '"></i></div>'; };
	var stat = function (l, v) { return '<div class="ev-stat"><div>' + l + '</div><div class="mono">' + v + '</div></div>'; };
	var sec = function (t, body, right) { return '<div class="ev-sec"><div class="ev-sec-h"><span>' + t + '</span>' + (right || '') + '</div>' + body + '</div>'; };
	var vacio = function (t) { return '<div style="font-size:12px;color:var(--mut)">' + t + '</div>'; };
	var sel = function (t) { return ' data-sel=\'' + esc(JSON.stringify(t)) + '\''; };
	var hace = function (ts, now) {
		if (!ts) return '—';
		var m = Math.floor((now - ts) / 60000);
		return m < 1 ? 'hace un momento' : m < 60 ? 'hace ' + m + ' min' : 'hace ' + Math.floor(m / 60) + ' h ' + (m % 60) + ' min';
	};
	var hora = function (ts) { return ts ? new Date(ts).toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' }) : '—'; };
	var nombreFam = function (code) { var b = ctx && ctx.model.buildings.find(function (x) { return x.code === code; }); return b ? b.name : code || '—'; };
	var oscuro = function () { return P.raiz.classList.contains('dark'); };

	// ─── Cálculo ────────────────────────────────────────────────────────────
	function calcular(e) {
		if (e.ahora && !IDG.desfase) IDG.desfase = e.ahora - Date.now();
		var now = IDG.ahora(), b = e.bodega, personal = e.personal || [], marbetes = e.marbetes || [];
		var armadores = personal.filter(function (p) { return !p.rol || p.rol === 'armador'; });
		var apoyo = personal.filter(function (p) { return !!V.CARGOS[p.rol]; });
		var jornada = { activa: !!b.jornadaActiva, startedAt: b.jornadaStartedAt || null, pausedAt: b.jornadaPausedAt || null };
		var prioridades = V.prioridadesDe(marbetes);
		var model = V.buildCityModel({ zones: e.familias || [], armadores: armadores, apoyo: apoyo, membretes: marbetes, jornada: jornada, prioridades: prioridades, now: now, actividad: e.actividad || {} });
		var regla = e.regla;
		var game = ui.juego ? V.buildCityGame(model, armadores, marbetes, function (m) { return IDG.minutosEsperados(m, regla); }) : null;
		var shift = V.shiftFrom(b, new Date(now));
		var ritmo = V.calcRitmo({
			zoneCodes: (e.familias || []).map(function (z) { return z.code; }).sort(), membretes: marbetes, shift: shift,
			jornadaActiva: jornada.activa, jornadaStartedAt: jornada.startedAt, metaProdHora: Number(b.metaProdHora) > 0 ? Number(b.metaProdHora) : null, now: new Date(now),
		});
		return { e: e, now: now, b: b, armadores: armadores, apoyo: apoyo, marbetes: marbetes, model: model, game: game, shift: shift, ritmo: ritmo, regla: regla, prioridades: prioridades, incidencias: V.incidenciasDe(marbetes) };
	}

	// ─── Franja del turno ───────────────────────────────────────────────────
	function pintarFranja() {
		var m = ctx.model, r = ctx.ritmo;
		var est = !m.jornada.activa ? ['JORNADA NO INICIADA', '#64748B'] : m.jornada.pausedAt ? ['JORNADA EN PAUSA', '#c98a2e'] : ['EN VIVO', '#3f9d6b'];
		var celda = function (l, v, ac) { return '<div style="display:flex;flex-direction:column;align-items:center;gap:2px;min-width:52px"><span style="font-size:9.5px;color:var(--faint);font-weight:700;text-transform:uppercase;letter-spacing:.05em">' + l + '</span><span style="font-size:15px;font-weight:700;color:' + (ac ? 'var(--accent)' : 'var(--tx)') + '">' + v + '</span></div>'; };
		var sepa = '<span style="width:1px;height:26px;background:var(--line)"></span>';
		$('ev-franja').innerHTML = '<div class="panel" style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding:10px 16px">' +
			'<span style="display:inline-flex;align-items:center;gap:7px;font-size:11.5px;font-weight:700;color:#fff;background:' + est[1] + ';border-radius:999px;padding:6px 13px;letter-spacing:.03em"><span style="width:7px;height:7px;border-radius:50%;background:#fff;' + (est[0] === 'EN VIVO' ? 'animation:evpulse 2.2s infinite' : '') + '"></span>' + est[0] + '</span>' +
			'<div style="min-width:0"><div style="font-size:15px;font-weight:700">Turno ' + V.shiftLabel(ctx.shift) + '</div><div style="font-size:12px;color:var(--faint)">' + esc(ctx.shift.inicio) + ' → ' + esc(ctx.shift.fin) +
			(m.jornada.startedAt ? ' · jornada desde ' + hora(m.jornada.startedAt) : '') + ' · ' + (ctx.e.familias || []).length + ' familias · ' + ctx.armadores.length + ' armadores</div></div>' +
			'<div style="display:flex;align-items:center;gap:14px;margin-left:auto;background:var(--panel2);border:1px solid var(--line);border-radius:12px;padding:7px 16px">' +
			celda('Hora del turno', r.currentIdx >= 0 ? r.hours[r.currentIdx] : '—', r.currentIdx >= 0) + sepa + celda('Avance', r.currentIdx >= 0 ? r.currentIdx + '/' + (r.hours.length - 1) : '—') + sepa +
			'<span id="ev-reloj">' + celda('Reloj', new Date(IDG.ahora()).toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' })) + '</span></div>' +
			'<a class="btn sm" href="' + esc(CFG_EV.usuarios || '#') + '" title="La jornada se inicia, pausa y finaliza en Usuarios → Armadores">' + (m.jornada.activa ? 'Gestionar jornada' : 'Iniciar jornada') + ' →</a></div>';
	}

	// ─── KPIs ───────────────────────────────────────────────────────────────
	function pintarKpis() {
		var m = ctx.model, k = m.kpis, r = ctx.ritmo, inc = ctx.incidencias;
		var urgentes = m.alerts.filter(function (a) { return a.severity >= 2; }).length, rs = V.ritmoStatus(r.generalAvg);
		var famInc = {}; inc.forEach(function (i) { famInc[i.zonaCode] = 1; });
		var kp = [
			k.skusSinFamilia > 0
				? { q: '¿Qué está entrando?', v: k.entrandoHoy, s: 'marbetes del turno · ' + k.skusSinFamilia + ' SKU sin familia', c: 'var(--s-active)', go: 'sel:' + JSON.stringify({ kind: 'sinfamilia' }) }
				: { q: '¿Qué está entrando?', v: k.entrandoHoy, s: 'marbetes del turno · ' + m.entrada.ultimos30min + ' nuevos en 30 min', c: 'var(--s-assigned)', go: 'sel:' + JSON.stringify({ kind: 'entrada' }) },
			{ q: '¿Dónde se frena?', v: k.zonasFrenadas, s: 'familia' + (k.zonasFrenadas === 1 ? '' : 's') + ' +30 min sin avanzar', c: k.zonasFrenadas ? V.HEAT_COLOR[4] : V.HEAT_COLOR[1], go: 'tab:alertas' },
			{ q: '¿Quién debe actuar?', v: urgentes, s: 'alerta' + (urgentes === 1 ? '' : 's') + ' · ' + k.sinTrabajo + ' sin trabajo', c: urgentes ? 'var(--s-active)' : 'var(--s-done)', go: 'tab:alertas' },
			{ q: '¿Qué falta para despachar?', v: Math.round(k.despachoPct * 100) + '%', s: 'listo · ' + k.camionesListos + '/' + k.camionesTotal + ' camiones', c: 'var(--accent)', go: 'sel:' + JSON.stringify({ kind: 'despacho' }) },
			{ q: 'Ritmo del turno', v: r.zonesWithData.length ? r.generalAvg + '%' : '—', s: r.zonesWithData.length ? rs.label + (r.generalDelta ? ' · ' + (r.generalDelta > 0 ? '▲' : '▼') + Math.abs(r.generalDelta) + ' vs. hora previa' : '') + (r.risk ? ' · vigilar ' + r.risk : '') : 'sin productos marcados aún', c: r.zonesWithData.length ? rs.color : 'var(--line2)', go: r.risk ? 'sel:' + JSON.stringify({ kind: 'building', code: r.risk }) : '', color: true },
			{ q: 'Incidencias abiertas', v: inc.length, s: inc.length ? 'en ' + Object.keys(famInc).length + ' familia(s) · resolver' : 'nada pendiente', c: inc.length ? 'var(--s-inc)' : 'var(--s-done)', go: 'tab:alertas', color: true },
		];
		$('ev-kpis').innerHTML = '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:10px;margin-top:10px">' + kp.map(function (x) {
			return '<button class="kpi" data-kpi="' + esc(x.go) + '" style="text-align:left;cursor:pointer;font:inherit;color:inherit"><div class="kpi-accent" style="background:' + x.c + '"></div><div class="lab">' + x.q + '</div>' +
				'<div class="val mono" style="font-size:24px;' + (x.color ? 'color:' + x.c : '') + '">' + x.v + '</div><div title="' + esc(x.s) + '" style="font-size:11.5px;color:var(--mut);margin-top:3px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + esc(x.s) + '</div></button>';
		}).join('') + '</div>';
	}

	// ─── Barra de herramientas ──────────────────────────────────────────────
	function pintarBarra() {
		var np = ctx.prioridades.length;
		$('ev-vistas').innerHTML = [['ciudad', 'Ciudad 3D'], ['plano', 'Plano 2D'], ['lista', 'Lista'], ['despacho', '🚚 Despacho' + (np ? ' <span class="pill" style="background:#DC2626;color:#fff;padding:0 6px">' + np + '</span>' : '')]].map(function (v) {
			var dis = v[0] === 'ciudad' && !gl.ok;
			return '<button data-vista="' + v[0] + '" class="' + (ui.vista === v[0] ? 'on' : '') + '"' + (dis ? ' disabled title="Este equipo no soporta 3D"' : '') + '>' + v[1] + '</button>';
		}).join('');
		var h = '';
		if (ui.vista === 'ciudad' && gl.ok) {
			h += '<button class="btn sm" data-ev="calidad" title="Liviana: sin sombras y menos animación, para equipos o TVs lentos">Calidad: ' + ui.calidad + '</button>';
			h += '<button class="btn sm" data-ev="rotulos" title="Letreros sobre la ciudad: todos, solo alertas u ocultos">Rótulos: ' + ROT_LABEL[ui.rotulos] + '</button>';
			h += '<button class="btn sm" data-ev="vertodo">Ver todo</button>';
		}
		if (ui.vista === 'despacho') {
			var hayT2 = P.estado.muelleT2 && P.estado.muelleT2.hayTablero;
			h += '<div class="seg"><button data-ev="desp-lista" class="' + (ui.desp !== '3d' ? 'on' : '') + '">Lista</button><button data-ev="desp-3d" class="' + (ui.desp === '3d' ? 'on' : '') + '"' + (gl.ok ? '' : ' disabled title="Este equipo no soporta 3D"') + '>3D</button></div>';
			if (ui.desp === '3d' && gl.ok) {
				h += '<div class="seg"><button data-ev="modo-camiones" class="' + (ui.despModo !== 'muelle' || !hayT2 ? 'on' : '') + '">Camiones</button><button data-ev="modo-muelle" class="' + (ui.despModo === 'muelle' && hayT2 ? 'on' : '') + '"' + (hayT2 ? '' : ' disabled title="No hay tablero de Cargue T2 hoy"') + '>Muelle T2</button></div>';
				h += '<button class="btn sm" data-ev="calidad" title="Liviana: sin sombras y menos animación, para equipos o TVs lentos">Calidad: ' + ui.calidad + '</button><button class="btn sm" data-ev="vertodo">Ver todo</button>';
			}
		}
		h += '<button class="btn sm" data-ev="juego" aria-pressed="' + ui.juego + '">Juego: ' + (ui.juego ? 'activado' : 'desactivado') + '</button>';
		$('ev-botones').innerHTML = h;
		var m = ctx.model;
		$('ev-aviso').innerHTML = !m.hayMaestro && m.buildings.length ? '<div class="panel" style="padding:8px 12px;margin-bottom:10px;font-size:12.5px;color:var(--mut)">Aún no se ha importado el <b>maestro de SKUs</b>: las familias no tienen productos asignados, así que la Carga SAP no puede ubicar cada marbete en su familia. Impórtalo en <b>Familias → Importar maestro de SKUs</b>.</div>' : '';
	}
	function pintarBusqueda() {
		var q = ui.buscar.trim().toLowerCase(), out = [];
		if (q.length >= 2 && ctx) {
			ctx.model.buildings.forEach(function (b) { if (String(b.name).toLowerCase().indexOf(q) >= 0 || String(b.code).toLowerCase().indexOf(q) >= 0) out.push([b.name, 'Familia ' + b.code, { kind: 'building', code: b.code }]); });
			ctx.armadores.forEach(function (a) { if (String(a.name).toLowerCase().indexOf(q) >= 0 || String(a.cedula || '').indexOf(q) >= 0) out.push([a.name, 'Armador', { kind: 'person', id: a.id }]); });
			ctx.model.apoyo.forEach(function (a) { if (String(a.armador.name).toLowerCase().indexOf(q) >= 0 || String(a.armador.cedula || '').indexOf(q) >= 0) out.push([a.armador.name, V.CARGOS[a.rol], { kind: 'apoyo', id: a.armador.id }]); });
			ctx.model.trucks.forEach(function (t) { if (t.label.toLowerCase().indexOf(q) >= 0 || t.rutas.some(function (r) { return String(r).toLowerCase().indexOf(q) >= 0; })) out.push([t.label, 'Despacho', { kind: 'truck', key: t.key }]); });
			ctx.marbetes.forEach(function (m) { if (String(m.code).toLowerCase().indexOf(q) >= 0 && !m.archived) out.push([m.code, 'Marbete · ' + (m.zonaCode || '—'), { kind: 'building', code: m.zonaCode }]); });
		}
		out = out.slice(0, 8);
		$('ev-res').innerHTML = out.length ? '<div class="panel ev-busca">' + out.map(function (r) {
			return '<button class="btn ghost" style="width:100%;justify-content:space-between" data-busca="1"' + sel(r[2]) + '><span>' + esc(r[0]) + '</span><span style="color:var(--faint);font-size:11px">' + esc(r[1]) + '</span></button>';
		}).join('') + '</div>' : '';
	}

	// ─── Escenario ──────────────────────────────────────────────────────────
	function pintarEscenario() {
		var en3d = ui.vista === 'ciudad' && gl.ok, desp3d = ui.vista === 'despacho' && ui.desp === '3d' && gl.ok;
		$('ev-3d').style.display = en3d ? '' : 'none';
		$('ev-3dd').style.display = desp3d ? '' : 'none';
		$('ev-2d').style.display = en3d || desp3d ? 'none' : '';
		$('ev-leyenda').innerHTML = en3d ? leyenda() : desp3d ? leyendaDespacho() : '';
		if (desp3d) {
			if (!visorD) {
				visorD = D3.crear($('ev-3dd'), {
					three: CFG_EV.three,
					onSelect: function (t) { seleccionar(t, false); },
					onError: function () { ui.desp = 'lista'; visorD = null; pintar(P.estado); },
					onLento: function () { if (ui.calidadElegida || ui.calidad === 'liviana') return; ui.calidad = 'liviana'; ui.calidadElegida = true; IDG.toast('Este equipo dibuja lento: activamos la calidad liviana.', 'info'); pintar(P.estado); },
				});
			}
			var mu = P.estado.muelleT2, muelle = ui.despModo === 'muelle' && mu && mu.hayTablero;
			visorD.actualizar(muelle ? { modo: 'muelle', muelle: mu } : { modo: 'camiones', trucks: ctx.model.trucks }, ui.sel, { dark: oscuro(), calidad: ui.calidad, enfocar: ui.enfocar });
			ui.enfocar = false;
			return;
		}
		if (en3d) {
			if (!visor) {
				visor = C3.crear($('ev-3d'), {
					three: CFG_EV.three,
					onSelect: function (t) { seleccionar(t, false); },
					describir: function (t) { return describir(t); },
					onError: function () { gl.ok = false; ui.vista = 'lista'; visor = null; pintar(P.estado); },
					onLento: function () { if (ui.calidadElegida || ui.calidad === 'liviana') return; ui.calidad = 'liviana'; ui.calidadElegida = true; IDG.toast('Este equipo dibuja lento: activamos la calidad liviana. Puedes cambiarla con el botón Calidad.', 'info'); pintar(P.estado); },
				});
			}
			visor.actualizar(ctx.model, ui.sel, { dark: oscuro(), calidad: ui.calidad, rotulos: ui.rotulos, enfocar: ui.enfocar });
			ui.enfocar = false;
			return;
		}
		var h = ui.vista === 'plano' ? plano() : ui.vista === 'despacho' ? despacho() : lista();
		var cont = $('ev-2d'), top = cont.scrollTop;
		cont.innerHTML = h;
		cont.scrollTop = top;
	}
	function leyenda() {
		var abierta = ui.leyenda;
		return '<div style="position:absolute;left:10px;bottom:10px;background:var(--panel);border:1px solid var(--line);border-radius:10px;padding:' + (abierta ? '8px 10px' : '4px 8px') + ';font-size:11px;box-shadow:var(--shadow);max-width:270px;z-index:5">' +
			'<button class="btn ghost sm" data-ev="leyenda" style="padding:0;font-weight:700;font-size:11px">' + (abierta ? '▾' : '▸') + ' Cómo leer la ciudad</button>' +
			(abierta ? '<div style="display:grid;gap:4px;margin-top:6px;color:var(--mut)"><div>Edificio = familia · pallet = marbete en cola</div><div>Persona = armador (cuerpo de su color)</div><div>Camión = despacho · carga = pallets armados</div><div>Montacargas = patinador · casco blanco = supervisor</div><div style="display:flex;gap:8px;flex-wrap:wrap">' +
				[1, 2, 3, 4].map(function (hh) { return '<span style="display:inline-flex;gap:4px;align-items:center">' + dot(V.HEAT_COLOR[hh], 8) + ' ' + V.HEAT_LABEL[hh].split(' (')[0] + '</span>'; }).join('') +
				'</div><div>Arrastra para mover · rueda para acercar · clic para ver la ficha</div></div>' : '') + '</div>';
	}

	// Plano 2D (plano-view.tsx, simplificado: grilla por sector sin el plano real ni arrastre de fichas).
	var ST_LAB = { incident: 'Incidencia', active: 'En proceso', assigned: 'Asignada', done: 'Completada', idle: 'Pendiente' };
	var ST_COL = { incident: 'var(--s-inc)', active: 'var(--s-active)', assigned: 'var(--s-assigned)', done: 'var(--s-done)', idle: 'var(--s-idle)' };
	function leyendaDespacho() {
		var it = [['#CBD5E1', 'Pallet en cola'], ['#F59E0B', 'Armando'], ['#22A06B', 'Listo'], ['#DC2626', 'Crítico'], ['#EA580C', 'Urgente']];
		return '<div style="position:absolute;left:10px;bottom:10px;background:var(--panel);border:1px solid var(--line);border-radius:10px;padding:6px 10px;font-size:11.5px;display:flex;gap:10px;flex-wrap:wrap;max-width:calc(100% - 20px)">' +
			it.map(function (x) { return '<span style="display:inline-flex;gap:5px;align-items:center">' + dot(x[0], 9) + x[1] + '</span>'; }).join('') + '<span style="color:var(--faint)">Pallets en el orden de cargue · arrastra para moverte, rueda para acercar, toca un camión para su ficha</span></div>';
	}
	function estadoFam(b) {
		if (b.incidenciasAbiertas > 0) return 'incident';
		if (b.enProceso.some(function (m) { return m.status === 'active'; })) return 'active';
		if (b.cola.length + b.enProceso.length > 0) return 'assigned';
		if (b.completadosHoy.length) return 'done';
		return 'idle';
	}
	function plano() {
		var m = ctx.model, cuenta = {};
		m.buildings.forEach(function (b) { var s = estadoFam(b); cuenta[s] = (cuenta[s] || 0) + 1; });
		var tarjeta = function (b) {
			var s = estadoFam(b), trab = b.people.filter(function (p) { return p.state === 'trabajando'; });
			var borde = trab.length ? trab[0].armador.color : ST_COL[s];
			var pallet = b.enProceso[0] || b.cola[0];
			var tip = ['Familia: ' + b.name + ' (' + b.code + ')', (trab.length ? 'Trabajando: ' + trab.map(function (p) { return p.armador.name; }).join(', ') : 'Encargado: ' + (b.roster.map(function (a) { return a.name; }).join(', ') || '—')),
				'Asignados: ' + b.roster.length, 'Estado: ' + ST_LAB[s], 'En cola: ' + b.cola.length, 'Listos: ' + b.completadosHoy.length,
				'Pallet: ' + (pallet && pallet.pallet ? pallet.pallet + (pallet.palletTotal ? '/' + pallet.palletTotal : '') : '—'), 'Ruta: ' + (pallet && pallet.ruta ? pallet.ruta : '—'), 'Incidencias: ' + b.incidenciasAbiertas].join('\n');
			var fondo = b.heat ? 'color-mix(in srgb,' + V.HEAT_COLOR[b.heat] + ' 14%,var(--panel))' : 'var(--panel2)';
			var on = C3.mismo(ui.sel, { kind: 'building', code: b.code });
			return '<div class="ev-ficha-fam" title="' + esc(tip) + '"' + sel({ kind: 'building', code: b.code }) + ' style="border-color:' + borde + ';background:' + fondo + ';' + (on ? 'box-shadow:0 0 0 3px var(--accent)' : '') + '">' +
				'<div style="display:flex;justify-content:space-between;gap:6px"><b class="mono">' + esc(b.code) + '</b><span style="font-size:10.5px;color:' + ST_COL[s] + ';font-weight:700">' + ST_LAB[s] + '</span></div>' +
				'<div style="color:var(--mut);overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + esc(b.name) + '</div>' +
				'<div style="display:flex;gap:8px;font-size:11px;color:var(--mut)"><span>Cola <b class="mono" style="color:var(--tx)">' + b.cola.length + '</b></span><span>Curso <b class="mono" style="color:var(--tx)">' + b.enProceso.length + '</b></span><span>Listos <b class="mono" style="color:var(--tx)">' + b.completadosHoy.length + '</b></span></div>' +
				'<div style="display:flex;gap:3px;flex-wrap:wrap">' + b.people.map(function (p) { return '<span title="' + esc(p.armador.name) + '">' + dot(p.armador.color || '#64748B', 9) + '</span>'; }).join('') +
				m.apoyo.filter(function (a) { return a.zoneCode === b.code; }).map(function (a) { return '<span title="' + esc(V.CARGOS[a.rol] + ': ' + a.armador.name + ' · ' + a.texto) + '" style="display:inline-block;width:9px;height:9px;border-radius:2px;background:' + (a.armador.color || '#0E7C7B') + ';outline:2px solid ' + (V.CASCO[a.rol] || '#F5B400') + '"></span>'; }).join('') + (b.incidenciasAbiertas ? ' <span style="color:var(--s-inc);font-weight:700">⚠ ' + b.incidenciasAbiertas + '</span>' : '') + '</div></div>';
		};
		var sector = function (s, t) { var l = m.buildings.filter(function (b) { return b.sector === s; }); return l.length ? '<div class="ev-sec-h" style="margin:4px 0 8px">' + t + '</div><div class="ev-plano">' + l.map(tarjeta).join('') + '</div>' : ''; };
		return '<div style="padding:14px"><div style="display:flex;gap:10px;flex-wrap:wrap;font-size:11.5px;color:var(--mut);margin-bottom:10px">' +
			Object.keys(ST_LAB).map(function (s) { return '<span style="display:inline-flex;gap:5px;align-items:center">' + dot(ST_COL[s], 9) + ST_LAB[s] + ' <b>' + (cuenta[s] || 0) + '</b></span>'; }).join('') +
			'<span>🔥 el fondo toma el color del calor</span></div>' +
			(m.buildings.length ? sector('A', 'Sector A · Túnel 1') + '<div style="height:14px"></div>' + sector('B', 'Sector B · Túnel 2') : vacio('Sin familias. Se crean con la Carga SAP.')) + apoyoPlano(m) + '</div>';
	}
	/** Franja del plano con el personal de apoyo: cargo, dónde está y su última acción (clic = ficha). */
	function apoyoPlano(m) {
		if (!m.apoyo.length) return '';
		return '<div class="ev-sec-h" style="margin:18px 0 8px">Personal de apoyo</div><div class="ev-plano">' + m.apoyo.map(function (a) {
			var on = C3.mismo(ui.sel, { kind: 'apoyo', id: a.armador.id });
			return '<div class="ev-ficha-fam"' + sel({ kind: 'apoyo', id: a.armador.id }) + ' style="border-color:' + (V.CASCO[a.rol] || '#F5B400') + ';' + (on ? 'box-shadow:0 0 0 3px var(--accent)' : '') + '">' +
				'<div style="display:flex;justify-content:space-between;gap:6px"><b>' + dot(a.armador.color || '#0E7C7B', 9) + ' ' + esc(String(a.armador.name).split(' ').slice(0, 2).join(' ')) + '</b></div>' +
				'<div style="font-size:11px;font-weight:700;color:var(--mut)">' + esc(V.CARGOS[a.rol]) + (a.zoneCode ? ' · en ' + esc(nombreFam(a.zoneCode)) : '') + '</div>' +
				'<div style="font-size:11px;color:var(--mut);overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' + esc(a.texto) + '">' + esc(a.texto) + '</div></div>';
		}).join('') + '</div>';
	}

	function lista() {
		var m = ctx.model, h = '<table class="ev-tabla"><thead><tr><th>Familia</th><th>Estado</th><th>Cola</th><th>En curso</th><th>Listos</th><th>Sin avanzar</th><th>Equipo</th></tr></thead><tbody>' +
			m.buildings.map(function (b) {
				return '<tr' + sel({ kind: 'building', code: b.code }) + '><td>' + (b.sinReglas ? '<span style="color:#B45309;font-weight:700">Sin familia · </span>' : '') + '<b>' + esc(b.name) + '</b> <span style="color:var(--faint)">' + esc(b.code) + ' · ' + b.sector + '</span></td>' +
					'<td><span style="display:inline-flex;gap:6px;align-items:center">' + dot(V.HEAT_COLOR[b.heat], 8) + V.HEAT_LABEL[b.heat] + (b.incidenciasAbiertas ? ' · ⚠ ' + b.incidenciasAbiertas : '') + '</span></td>' +
					'<td class="mono">' + b.cola.length + '</td><td class="mono">' + b.enProceso.length + '</td><td class="mono">' + b.completadosHoy.length + '</td><td class="mono">' + (b.minsSinAvance !== null ? b.minsSinAvance + ' min' : '—') + '</td>' +
					'<td>' + (esc(b.people.map(function (p) { return String(p.armador.name).split(' ')[0]; }).join(', ')) || '—') + '</td></tr>';
			}).join('') + (m.buildings.length ? '' : '<tr><td colspan="7" style="text-align:center;color:var(--faint);padding:30px">Sin familias.</td></tr>') + '</tbody></table>';
		h += '<div style="padding:14px 10px 4px" class="ev-sec-h">Despacho</div><table class="ev-tabla"><tbody>' + m.trucks.map(function (t) {
			return '<tr' + sel({ kind: 'truck', key: t.key }) + '><td><b>' + esc(t.label) + '</b></td><td style="width:45%">' + bar(t.pct, t.listo ? '#16A34A' : 'var(--accent)') + '</td><td class="mono">' + t.completados + '/' + t.total + '</td><td>' + (t.listo ? '✓ Listo' : '') + '</td></tr>';
		}).join('') + (m.trucks.length ? '' : '<tr><td style="color:var(--faint)">Los marbetes del turno no traen camión ni ruta.</td></tr>') + '</tbody></table>';
		if (m.descanso.length) h += '<div style="padding:10px;font-size:12.5px"><b>Sin familia asignada:</b> ' + m.descanso.map(function (p) { return '<button class="btn ghost sm" style="padding:0 4px"' + sel({ kind: 'person', id: p.armador.id }) + '>' + esc(p.armador.name) + '</button>'; }).join(', ') + '</div>';
		if (m.apoyo.length) h += '<div style="padding:14px 10px 4px" class="ev-sec-h">Personal de apoyo</div><table class="ev-tabla"><tbody>' + m.apoyo.map(function (a) {
			return '<tr' + sel({ kind: 'apoyo', id: a.armador.id }) + '><td>' + dot(a.armador.color || '#0E7C7B', 8) + ' <b>' + esc(a.armador.name) + '</b></td><td>' + esc(V.CARGOS[a.rol]) + '</td><td style="color:var(--mut)">' + esc(a.texto) + '</td></tr>';
		}).join('') + '</tbody></table>';
		return h;
	}

	// Despacho (despacho-view.tsx, sin la escena 3D del patio): camiones en el orden de compararCamiones.
	function chipsT2(t) {
		var vistos = {}, h = '';
		t.membretes.forEach(function (m) {
			if (!m.t2) return;
			var k = m.t2.chip ? m.t2.chip.texto : 'sin';
			if (vistos[k]) return;
			vistos[k] = 1;
			h += IDG.chipT2({ t2: m.t2 }) + ' ';
		});
		return h;
	}
	function formPrioridad(t) {
		if (ui.prior !== t.key) return '';
		return '<div style="margin-top:8px;padding:10px;border:1px solid var(--line);border-radius:10px;background:var(--panel)" data-op><div style="font-size:12px;font-weight:700;margin-bottom:6px">Priorizar salida de ' + esc(t.label) + '</div>' +
			'<input class="idg-sel" id="ev-razon" style="width:100%" maxlength="200" placeholder="Razón (opcional)" list="ev-razones"><datalist id="ev-razones">' + V.RAZONES_SUGERIDAS.map(function (r) { return '<option value="' + esc(r) + '">'; }).join('') + '</datalist>' +
			'<div style="display:flex;gap:6px;flex-wrap:wrap;margin:6px 0">' + V.RAZONES_SUGERIDAS.map(function (r) { return '<button class="btn ghost sm" style="font-size:11px" data-razon="' + esc(r) + '">' + esc(r) + '</button>'; }).join('') + '</div>' +
			'<div style="display:flex;gap:6px"><button class="btn sm" style="background:#DC2626;color:#fff;border-color:#DC2626" data-priorizar="critico" data-key="' + esc(t.key) + '">🚨 CRÍTICO</button><button class="btn sm" style="background:#EA580C;color:#fff;border-color:#EA580C" data-priorizar="urgente" data-key="' + esc(t.key) + '">⚡ URGENTE</button><button class="btn ghost sm" data-ev="cerrarprior">Cancelar</button></div></div>';
	}
	function botonesPrioridad(t) {
		if (t.listo && !t.prioridad) return '';
		return '<div style="display:flex;gap:6px;flex-wrap:wrap" data-op>' + (t.prioridad ? '<button class="btn sm" data-quitarprior="' + esc(t.key) + '">Quitar prioridad</button><button class="btn sm" data-abrirprior="' + esc(t.key) + '">Cambiar</button>'
			: '<button class="btn sm primary" data-abrirprior="' + esc(t.key) + '">Priorizar salida →</button>') + '</div>';
	}
	/** Muelle por andén según el Cargue T2 del día (muelle-view.tsx, en 2D). */
	function muelleT2() {
		var mu = P.estado.muelleT2;
		if (!mu || !mu.hayTablero) return '';
		var tarjeta = function (c, enMuelle) {
			var pr = c.prioridad, pct = c.total ? c.listos / c.total : 0, listo = c.total > 0 && c.listos === c.total;
			return '<div style="border:1px solid ' + (pr ? pr.color : 'var(--line)') + ';border-radius:10px;padding:8px 10px;background:' + (enMuelle ? 'var(--panel)' : 'var(--panel2)') + (enMuelle ? ';box-shadow:inset 0 3px 0 ' + (c.cargando ? '#2563EB' : 'var(--accent)') : '') + '">' +
				'<div style="display:flex;justify-content:space-between;gap:6px;align-items:center"><b class="mono" style="font-size:' + (enMuelle ? 14 : 12.5) + 'px">' + (pr ? '<span title="' + esc(pr.label) + '">' + (pr.nivel === 'critico' ? '🚨' : '⚡') + '</span> ' : '') + esc(c.label) + '</b>' +
				(c.cargando ? '<span class="pill" style="background:#2563EB;color:#fff">cargando</span>' : '') + '</div>' +
				(c.total ? '<div style="margin:5px 0">' + bar(pct, listo ? '#16A34A' : 'var(--accent)', 6) + '</div><div style="font-size:11px;color:var(--mut)">' + (listo ? '✓ Listos ' : '') + c.listos + '/' + c.total + ' pallets' + (c.enCurso ? ' · ' + c.enCurso + ' en curso' : '') + (c.placas && c.placas.length ? ' · ' + esc(c.placas.join(', ')) : '') + '</div>'
					: '<div style="font-size:11px;color:var(--faint);margin-top:3px">Sin marbetes en el turno</div>') + '</div>';
		};
		return '<div style="padding:14px 14px 0"><div class="ev-sec-h" style="margin-bottom:6px">Muelle por andén · Cargue T2 del día</div>' +
			'<div style="font-size:12px;color:var(--mut);margin-bottom:8px">En cada andén, arriba la ruta que está en el muelle (la primera sin salida del tablero) y debajo su cola. ' + mu.despachados + ' ruta(s) ya despachadas.</div>' +
			'<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:10px">' + mu.andenes.map(function (a) {
				return '<div style="border:1px solid var(--line);border-radius:12px;padding:8px;background:var(--bg)"><div style="display:flex;justify-content:space-between;font-size:12px;font-weight:800;margin-bottom:6px"><span>' + esc(a.anden) + '</span><span style="color:var(--faint);font-weight:600">' + (a.despachados ? a.despachados + ' desp.' : '') + '</span></div>' +
					(a.enMuelle ? tarjeta(a.enMuelle, true) : '<div style="font-size:12px;color:var(--faint);padding:8px">Andén libre: todo despachado.</div>') +
					(a.cola.length ? '<div style="font-size:10.5px;color:var(--faint);margin:8px 0 4px;text-transform:uppercase;letter-spacing:.04em">En cola · ' + a.cola.length + '</div><div style="display:grid;gap:5px">' + a.cola.slice(0, 6).map(function (c) { return tarjeta(c, false); }).join('') + (a.cola.length > 6 ? '<div style="font-size:11px;color:var(--faint)">y ' + (a.cola.length - 6) + ' más</div>' : '') + '</div>' : '') + '</div>';
			}).join('') + '</div>' +
			(mu.sinT2.length ? '<div class="ev-sec-h" style="margin:12px 0 6px">Sin T2 · ' + mu.sinT2.length + '</div><div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:8px">' + mu.sinT2.map(function (c) { return tarjeta(c, false); }).join('') + '</div>' : '') + '</div>';
	}
	function despacho() {
		var m = ctx.model;
		if (!m.trucks.length) return muelleT2() + '<div style="padding:24px">' + vacio('Los marbetes del turno no traen camión ni ruta.' + (m.sinCamion.length ? ' ' + m.sinCamion.length + ' marbete(s) sin camión.' : '')) + '</div>';
		return muelleT2() + '<div style="padding:14px;display:grid;gap:8px"><div style="font-size:12px;color:var(--mut)">Orden de salida: CRÍTICO, URGENTE (el más antiguo primero) y luego el menor avance. Los marbetes de un camión priorizado pasan primero en la cola de cada familia.</div>' +
			m.trucks.map(function (t) {
				var pr = t.prioridad ? V.NIVEL[t.prioridad.nivel] : null, rc = V.resumenCamion(t, m, ctx.regla), on = C3.mismo(ui.sel, { kind: 'truck', key: t.key });
				return '<div style="border:1px solid ' + (pr ? pr.color : 'var(--line)') + ';border-left:5px solid ' + V.colorCabinaCamion({ total: t.total, listos: t.completados, prioridad: t.prioridad }) + ';border-radius:10px;padding:10px 12px;background:' + (on ? 'color-mix(in srgb,var(--accent) 7%,var(--panel2))' : 'var(--panel2)') + '">' +
					'<div style="display:flex;justify-content:space-between;gap:8px;align-items:center;flex-wrap:wrap"><button class="btn ghost sm" style="padding:0;font-weight:700;font-size:13px"' + sel({ kind: 'truck', key: t.key }) + '>' + (pr ? pr.icono + ' ' : '') + esc(t.label) + '</button>' +
					'<span>' + chipsT2(t) + (pr ? '<span class="arm2-chip" style="background:' + pr.color + ';color:#fff;font-weight:800">' + pr.label + '</span>' : '') + '</span>' +
					'<span class="mono" style="margin-left:auto;color:' + (t.listo ? 'var(--s-done)' : 'var(--mut)') + '">' + (t.listo ? '✓ Listo' : t.completados + '/' + t.total) + ' · ' + Math.round(t.pct * 100) + '%</span></div>' +
					(t.prioridad && t.prioridad.razon ? '<div style="font-size:11.5px;color:var(--mut);margin-top:3px">' + esc(t.prioridad.razon) + '</div>' : '') +
					'<div style="margin:6px 0">' + bar(t.pct, t.listo ? '#16A34A' : 'var(--accent)', 8) + '</div>' +
					'<div style="display:flex;gap:12px;flex-wrap:wrap;font-size:11.5px;color:var(--mut);align-items:center"><span>Listos <b>' + t.completados + '</b></span><span>En curso <b>' + t.enProceso + '</b></span><span>Por hacer <b>' + t.pendientes + '</b></span>' +
					(!t.listo ? '<span>ETA <b>' + (rc.etaMin === null ? 'sin gente' : IDG.fmtDuracion(rc.etaMin)) + '</b></span>' : '') +
					(t.rutas.length ? '<span>Ruta' + (t.rutas.length > 1 ? 's' : '') + ': ' + esc(t.rutas.slice(0, 3).join(', ')) + (t.rutas.length > 3 ? '…' : '') + '</span>' : '') + '<span style="margin-left:auto">' + botonesPrioridad(t) + '</span></div>' +
					formPrioridad(t) + '</div>';
			}).join('') + '</div>';
	}

	// ─── Panel lateral ──────────────────────────────────────────────────────
	function pintarLado() {
		var m = ctx.model, n = m.alerts.length + ctx.incidencias.length, urg = m.alerts.some(function (a) { return a.severity >= 2; }) || ctx.incidencias.length;
		if (ui.tab === 'juego' && !ctx.game) ui.tab = 'alertas';
		$('ev-tabs').innerHTML = '<button data-tab="alertas" class="' + (ui.tab === 'alertas' ? 'on' : '') + '">Alertas' + (n ? ' <span class="pill" style="background:' + (urg ? 'var(--s-not)' : 'var(--line2)') + ';color:' + (urg ? '#fff' : 'var(--tx)') + ';padding:0 6px">' + n + '</span>' : '') + '</button>' +
			'<button data-tab="ficha" class="' + (ui.tab === 'ficha' ? 'on' : '') + '">Ficha</button>' + (ctx.game ? '<button data-tab="juego" class="' + (ui.tab === 'juego' ? 'on' : '') + '">Juego</button>' : '');
		var cont = $('ev-lado'), top = cont.scrollTop;
		cont.innerHTML = ui.tab === 'alertas' ? alertas() : ui.tab === 'juego' ? juego() : ficha();
		cont.scrollTop = top;
		montarCamion();
	}
	function incidenciaRow(inc) {
		return '<div style="border:1px solid var(--line);border-left:4px solid var(--s-inc);border-radius:10px;padding:9px 11px;background:color-mix(in srgb,var(--s-inc) 6%,var(--panel2))">' +
			'<div style="display:flex;justify-content:space-between;gap:8px;align-items:flex-start"><button class="btn ghost sm" style="padding:0;font-weight:700;font-size:12.5px;text-align:left"' + sel({ kind: 'building', code: inc.zonaCode }) + '>⚠ ' + esc(nombreFam(inc.zonaCode)) + ' · ' + esc(inc.codigo) + '</button>' +
			'<button class="btn sm" style="flex:none" data-op data-resolver="' + inc.productoId + '">✓ Resolver</button></div>' +
			'<div style="font-size:11.5px;color:var(--mut);margin-top:3px">' + esc(inc.descripcion) + '</div>' + (inc.nota ? '<div style="font-size:11.5px;margin-top:2px">“' + esc(inc.nota) + '”</div>' : '') +
			'<div style="font-size:10.5px;color:var(--faint);margin-top:2px">' + esc(inc.armadorName || 'Armador') + ' · <span class="mono">' + esc(inc.membreteCode) + '</span>' + (inc.reportedAt ? ' · ' + hora(inc.reportedAt) : '') + '</div></div>';
	}
	function alertas() {
		var m = ctx.model, inc = ctx.incidencias;
		if (!m.alerts.length && !inc.length) return '<div style="padding:30px 8px;text-align:center;color:var(--mut);font-size:13px"><div style="font-size:22px;color:var(--s-done)">✓</div>' + (m.jornada.activa ? 'Todo en orden: ninguna familia frenada, sin incidencias abiertas y todo el equipo con trabajo.' : 'Sin alertas. Las alertas de operación se activan con la jornada.') + '</div>';
		var color = { 3: 'var(--s-not)', 2: 'var(--s-active)', 1: 'var(--s-done)' }, tag = { 3: 'Urgente', 2: 'Atención', 1: 'Info' };
		var h = '<div style="display:grid;gap:8px">';
		if (inc.length) {
			h += '<div style="font-size:11px;font-weight:700;letter-spacing:.06em;color:var(--s-inc);text-transform:uppercase">Incidencias abiertas (' + inc.length + ')</div>' + inc.map(incidenciaRow).join('');
			if (m.alerts.length) h += '<div style="font-size:11px;font-weight:700;letter-spacing:.06em;color:var(--faint);text-transform:uppercase;margin-top:6px">Operación</div>';
		}
		h += m.alerts.map(function (a) {
			return '<button class="ev-alerta"' + sel(a.target) + ' style="border-left:4px solid ' + color[a.severity] + '"><div style="display:flex;justify-content:space-between;gap:8px"><b style="font-size:12.5px">' + esc(a.title) + '</b><span style="font-size:10px;color:' + color[a.severity] + ';font-weight:700;white-space:nowrap">' + tag[a.severity] + '</span></div><div style="font-size:11.5px;color:var(--mut);margin-top:3px">' + esc(a.detail) + '</div></button>';
		}).join('');
		return h + '</div>';
	}
	function head(t, sub, color) {
		return '<div style="display:flex;align-items:center;gap:10px;margin-top:4px">' + (color ? dot(color, 14) : '') + '<div><div style="font-size:16px;font-weight:700">' + esc(t) + '</div>' + (sub ? '<div style="font-size:11.5px;color:var(--mut)">' + esc(sub) + '</div>' : '') + '</div></div>';
	}
	function asignar(idPersona, excluir, etiqueta) {
		var m = ctx.model;
		var ops = m.buildings.filter(function (b) { return b.code !== excluir; }).sort(function (a, b) { return (b.cola.length - b.people.length) - (a.cola.length - a.people.length); });
		return '<select class="ev-sel" data-op data-mover="' + idPersona + '"><option value="">' + esc(etiqueta || 'Asignar a familia…') + '</option>' + ops.map(function (b) {
			return '<option value="' + b.id + '">' + esc(b.name) + ' — ' + b.cola.length + ' en cola · ' + b.people.length + ' persona(s)</option>';
		}).join('') + '</select>';
	}
	function personaRow(a, right) {
		var lv = ctx.game && ctx.game.players[a.id] ? ctx.game.players[a.id].level : null;
		return '<div style="display:flex;align-items:center;gap:8px;padding:6px 0;border-bottom:1px solid var(--line)">' + dot(a.color || '#64748B') +
			'<button class="btn ghost sm" style="padding:0;flex:1;justify-content:flex-start;font-weight:600"' + sel({ kind: 'person', id: a.id }) + '>' + esc(a.name) + (lv ? ' <span title="' + esc(lv.name) + '" style="font-weight:400">' + lv.icon + '</span>' : '') + '</button>' + (right || '') + '</div>';
	}
	function marbeteRow(m, pos) {
		var now = ctx.now, abierto = !!ui.abiertos[m.id];
		var hechos = (m.products || []).filter(IDG.prodListo).length;
		var nom = function () { return String(m.armadorName || '').split(' ')[0]; };
		var est = m.status === 'completed' ? ['Listo', 'var(--s-done)'] : m.status === 'active' ? [m.armadorName ? 'En curso · ' + nom() : 'En curso', 'var(--s-active)'] : m.armadorId ? ['Tomado · ' + nom(), 'var(--s-assigned)'] : [pos ? '#' + pos + ' en cola' : 'En cola', 'var(--faint)'];
		var h = '<div style="border-bottom:1px solid var(--line)"><button data-abrir="' + m.id + '" style="display:block;width:100%;text-align:left;padding:6px 0;border:0;background:transparent;color:var(--tx);font:inherit;cursor:pointer">' +
			'<div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;font-size:12px"><span style="min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><span style="color:var(--faint)">' + (abierto ? '▾' : '▸') + '</span> <span class="mono" style="font-weight:600">' + esc(m.code) + '</span></span><span style="flex:none;color:' + est[1] + ';font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:55%">' + esc(est[0]) + '</span></div>' +
			(IDG.chipT2(m) ? '<div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:4px">' + IDG.chipT2(m) + '</div>' : '') +
			'<div style="font-size:11px;color:var(--mut);margin-top:2px">' + esc(m.camion ? 'Camión ' + m.camion : m.rutaCorta || m.ruta || 'Sin camión') + (m.pallet ? ' · pallet ' + esc(m.pallet) + (m.palletTotal ? '/' + esc(m.palletTotal) : '') : '') + ' · ' + (m.totalProducts || 0) + ' prod. · ' +
			(m.status === 'completed' ? 'terminó ' + hace(m.finishedAt, now) : m.status === 'active' ? 'inició ' + hace(m.startedAt, now) : 'llegó ' + hace(m.createdAt, now)) + '</div>' +
			(m.status === 'active' ? '<div style="margin-top:4px">' + bar(V.membreteProgress(m)) + '</div>' : '') + '</button>';
		if (abierto) {
			h += '<div style="padding:2px 0 8px">' + (m.ruta ? '<div style="font-size:11px;color:var(--faint);margin-bottom:4px">Ruta <span class="mono">' + esc(m.rutaNombre ? m.ruta + ' · ' + m.rutaNombre : m.ruta) + '</span>' + (m.placa ? ' · placa ' + esc(m.placa) : '') + (m.claimedAt ? ' · tomado por el armador' : m.armadorId ? ' · asignado directo' : '') + '</div>' : '') +
				'<div style="font-size:10.5px;color:var(--faint);margin-bottom:4px">' + hechos + '/' + (m.products || []).length + ' productos marcados · ' + (m.totalUnits || 0) + ' unidades</div><div style="display:grid;gap:3px;max-height:180px;overflow-y:auto">' +
				(m.products || []).map(function (p) {
					var ok = p.status === 'completed', inc = p.status === 'incident';
					return '<div style="display:grid;grid-template-columns:auto minmax(0,1fr) auto auto;gap:6px;align-items:center;font-size:11px;padding:3px 6px;background:var(--panel2);border:1px solid var(--line);border-radius:6px"><span class="mono" style="font-weight:600">' + esc(p.codigo) + '</span>' +
						'<span style="color:var(--mut);overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' + esc(p.descripcion) + '">' + esc(p.descripcion) + '</span><b class="mono">' + p.cantidad + '</b>' +
						'<span style="font-size:9.5px;font-weight:700;padding:1px 5px;border-radius:99px;background:' + (inc ? 'var(--s-inc)' : ok ? 'var(--s-done)' : 'var(--line)') + ';color:' + (ok || inc ? '#fff' : 'var(--faint)') + '">' + (ok ? 'Hecho' : inc ? (IDG.prodListo(p) ? 'Hecho · ' : '') + (p.incidentResolvedAt ? 'Inc. resuelta' : 'Incidencia') : 'Pend.') + '</span></div>';
				}).join('') + '</div></div>';
		}
		return h + '</div>';
	}
	/** El camión por dentro (camion-3d.js): posición de cada pallet, estado y orden de cargue. Lo trae el servidor. */
	function camionPorDentro(tr) {
		var pl = ui.plano, d = pl.key === tr.key ? pl.datos : null;
		if (pl.key !== tr.key || IDG.ahora() - pl.t > 20000) traerPlano(tr.key);
		if (!d) return sec('El camión por dentro', '<div class="c3d-caja" style="height:120px;display:grid;place-items:center;color:var(--faint);font-size:12.5px">Cargando el orden de cargue…</div>');
		return sec('El camión por dentro', CAM.siguiente(d.plano) + '<div id="ev-camion3d" class="c3d-caja" style="margin-top:8px' + (ui.camion2d ? ';height:auto' : '') + '"></div>' + CAM.leyenda() +
			(d.manifiesto ? '<div style="font-size:11.5px;color:var(--mut);margin-top:4px">Manifiesto N.º ' + d.manifiesto.numero + ' · ' + esc(d.manifiesto.estadoTexto) + ' · ' + d.plano.cargadas + '/' + d.plano.total + ' pallets cargados</div>' : '') +
			'<details open style="margin-top:8px"><summary style="cursor:pointer;font-size:12.5px;font-weight:700">Orden de cargue (' + d.plano.total + ' pallets)</summary>' + CAM.lista(d.plano) + '</details>',
			'<button class="btn ghost sm" data-ev="camion-vista">' + (ui.camion2d ? 'Ver en 3D' : 'Ver desde arriba') + '</button>');
	}
	function traerPlano(key) {
		var pl = ui.plano;
		if (pl.cargando === key) return;
		if (pl.key !== key) { pl.key = key; pl.datos = null; }
		pl.cargando = key;
		IDG.api(P.cfg.rutas.base + '/despacho/camion?clave=' + encodeURIComponent(key)).then(function (d) {
			pl.cargando = false;
			if (pl.key !== key) return;
			pl.datos = d; pl.t = IDG.ahora();
			if (ui.tab === 'ficha') pintarLado();
		}).catch(function () { pl.cargando = false; pl.t = IDG.ahora(); });
	}
	function montarCamion() {
		var el = $('ev-camion3d'), d = ui.plano.datos;
		if (el && d) CAM.mostrar(el, d.plano, { three: CFG_EV.three, camion: d.clave, prioridad: d.prioridad, plano2d: ui.camion2d || !gl.ok });
	}
	function ficha() {
		var t = ui.sel, m = ctx.model;
		if (!t) return '<div style="padding:30px 8px;text-align:center;color:var(--mut);font-size:13px"><div style="font-size:28px">👆</div>Haz clic en una familia (en la ciudad, el plano, la lista o la gráfica), una persona, un camión, la entrada o la sala de descanso para ver su ficha y actuar.</div>';
		if (t.kind === 'building') {
			var b = m.buildings.find(function (x) { return x.code === t.code; });
			if (!b) return vacio('Esta familia ya no está en la vista.');
			var incs = ctx.incidencias.filter(function (i) { return i.zonaCode === b.code; }), rit = ctx.ritmo.zonesWithData.indexOf(b.code) >= 0 ? ctx.ritmo.averages[b.code] : null;
			var PRIO = { alta: '#DC2626', media: '#F59E0B', baja: '#64748B' };
			var libres = ctx.armadores.filter(function (a) { return a.zonaAsignadaCode !== b.code; }).sort(function (x, y) { return (x.zonaAsignadaCode ? 1 : 0) - (y.zonaAsignadaCode ? 1 : 0) || String(x.name).localeCompare(String(y.name)); });
			return head(b.name, (b.sinReglas ? 'Zona de respaldo (sin familia)' : 'Familia ' + b.code) + ' · Sector ' + b.sector + (b.catalogo ? ' · ' + b.catalogo + ' SKUs en el maestro' : ''), V.HEAT_COLOR[b.heat]) +
				(b.sinReglas ? '<div style="margin-top:10px;padding:8px 10px;border-radius:9px;background:color-mix(in srgb,var(--s-active) 10%,var(--panel));border:1px solid var(--line);font-size:12px">Esta zona no tiene SKUs del maestro. La Carga SAP deja aquí los marbetes cuyos productos no encontró en ninguna familia. <button class="btn ghost sm" style="padding:0;color:var(--accent)"' + sel({ kind: 'sinfamilia' }) + '>Ver SKUs sin familia</button></div>' : '') +
				'<div style="margin-top:10px;padding:8px 10px;border-radius:9px;background:var(--panel2);border:1px solid var(--line);font-size:12.5px"><b style="color:' + V.HEAT_COLOR[b.heat] + '">' + V.HEAT_LABEL[b.heat] + '</b>' + (b.minsSinAvance !== null ? '<span style="color:var(--mut)"> · ' + b.minsSinAvance + ' min desde el último marbete completado</span>' : '') +
				'<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px">' + (b.zone.prioridad ? '<span class="chip" style="background:color-mix(in srgb,' + (PRIO[b.zone.prioridad] || '#64748B') + ' 16%,transparent);color:' + (PRIO[b.zone.prioridad] || '#64748B') + '">Prioridad ' + esc(b.zone.prioridad) + '</span>' : '') +
				(rit !== null ? '<span class="chip" style="background:color-mix(in srgb,' + V.ritmoStatus(rit).color + ' 14%,transparent);color:' + V.ritmoStatus(rit).color + '">Ritmo ' + rit + '% · ' + V.ritmoStatus(rit).label + '</span>' : '') +
				(b.listaParaRecoger ? '<span class="chip" style="background:color-mix(in srgb,#16A34A 14%,transparent);color:#16A34A">Lista para el patinador · ' + b.porRecoger + ' pallets</span>' : '') + '</div></div>' +
				(incs.length ? sec('Incidencias abiertas (' + incs.length + ')', '<div style="display:grid;gap:6px">' + incs.map(incidenciaRow).join('') + '</div>') : '') +
				'<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-top:10px">' + stat('En cola', b.cola.length) + stat('En curso', b.enProceso.length) + stat('Listos', b.completadosHoy.length) + '</div>' +
				sec('Equipo en la familia (' + b.people.length + ')', (b.people.length ? '' : vacio('Nadie asignado.' + (b.cola.length ? ' Hay cola esperando.' : ''))) +
					b.people.map(function (p) {
						return personaRow(p.armador, '<span style="display:flex;gap:6px;align-items:center"><span style="font-size:11px;color:var(--mut)">' + (p.state === 'trabajando' ? Math.round((p.progress || 0) * 100) + '%' : 'sin marbete') + '</span>' +
							(p.armador.zonaAsignadaCode === b.code ? '<button class="btn sm" data-op data-quitar="' + p.armador.id + '">Quitar</button>' : '') + '</span>');
					}).join('') +
					'<div style="margin-top:8px"><select class="ev-sel" data-op data-postular="' + b.id + '"><option value="">+ Postular armador a esta familia…</option>' + libres.map(function (a) { return '<option value="' + a.id + '">' + esc(a.name) + ' ' + (a.zonaAsignadaCode ? '(hoy en ' + esc(a.zonaAsignadaCode) + ')' : '(sin zona)') + '</option>'; }).join('') + '</select>' +
					'<div style="font-size:10.5px;color:var(--faint);margin-top:4px">Postular no asigna un marbete: el armador toma el siguiente de la cola al escanear el QR.</div></div>') +
				sec('Productos por armar (' + b.pendientePorSku.length + ' SKU)', (b.pendientePorSku.length ? '' : vacio('No hay productos pendientes en esta familia.')) + b.pendientePorSku.slice(0, 15).map(function (p) {
					return '<div style="display:flex;gap:8px;font-size:12px;padding:5px 0;border-bottom:1px solid var(--line)"><span class="mono" style="color:var(--faint);flex:none">' + esc(p.codigo) + '</span><span style="flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="' + esc(p.descripcion) + '">' + esc(p.descripcion) + '</span><b class="mono">' + p.unidades + '</b></div>';
				}).join('') + (b.pendientePorSku.length > 15 ? '<div style="font-size:11px;color:var(--faint);margin-top:4px">y ' + (b.pendientePorSku.length - 15) + ' SKU más…</div>' : '')) +
				sec('Cola (' + b.cola.length + ') — en orden de llegada', (b.cola.length ? '' : vacio('Sin marbetes esperando.')) + b.cola.slice(0, 15).map(function (x, i) { return marbeteRow(x, i + 1); }).join('') + (b.cola.length > 15 ? '<div style="font-size:11px;color:var(--faint);margin-top:4px">y ' + (b.cola.length - 15) + ' más…</div>' : '')) +
				sec('En curso (' + b.enProceso.length + ')', (b.enProceso.length ? '' : vacio('Nadie está armando aquí ahora.')) + b.enProceso.map(function (x) { return marbeteRow(x); }).join('')) +
				sec('Listos del turno (' + b.completadosHoy.length + ')', (b.completadosHoy.length ? '' : vacio('Aún no hay marbetes terminados.')) + b.completadosHoy.slice().sort(function (x, y) { return (y.finishedAt || 0) - (x.finishedAt || 0); }).slice(0, 10).map(function (x) { return marbeteRow(x); }).join(''));
		}
		if (t.kind === 'person') {
			var a = ctx.armadores.find(function (x) { return String(x.id) === String(t.id); });
			if (!a) return vacio('Este armador ya no está en la vista.');
			var p = m.buildings.reduce(function (acc, bb) { return acc.concat(bb.people); }, []).concat(m.descanso).find(function (x) { return x.armador.id === a.id; });
			var sc = ctx.game ? ctx.game.players[a.id] : null;
			var h = head(a.name, p ? ESTADO_PERSONA[p.state] : '', a.color) +
				'<div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:10px">' + stat('Familia asignada', '<span style="font-size:13px">' + esc(a.zonaAsignadaCode ? nombreFam(a.zonaAsignadaCode) : '—') + '</span>') + stat('Trabajando en', '<span style="font-size:13px">' + esc(p && p.membrete ? p.membrete.zonaCode : '—') + '</span>') + '</div>';
			if (p && p.membrete) h += sec('Marbete actual', '<div style="font-size:12px" class="mono">' + esc(p.membrete.code) + '</div><div style="font-size:11.5px;color:var(--mut);margin:3px 0 6px">' + (p.membrete.camion ? 'Camión ' + esc(p.membrete.camion) + ' · ' : '') + (p.membrete.totalProducts || 0) + ' productos · inició ' + hace(p.membrete.startedAt, ctx.now) + '</div>' + bar(p.progress || 0));
			h += sec('Mover a otra familia', asignar(a.id, a.zonaAsignadaCode) + (a.zonaAsignadaCode ? '<button class="btn sm" style="margin-top:8px" data-op data-quitar="' + a.id + '">Enviar a descanso (quitar de ' + esc(a.zonaAsignadaCode) + ')</button>' : ''));
			if (sc) h += sec('Juego', '<div style="display:flex;align-items:center;gap:10px"><div style="font-size:28px">' + sc.level.icon + '</div><div style="flex:1"><div style="font-weight:700">Nivel ' + (sc.level.index + 1) + ' · ' + sc.level.name + '</div>' +
				'<div style="font-size:11.5px;color:var(--mut)">' + sc.historico + ' pts del turno' + (sc.level.next ? ' · faltan ' + (sc.level.next - sc.historico) + ' para subir' : ' · nivel máximo') + '</div><div style="margin-top:5px">' + bar(sc.level.progress, '#EAB308') + '</div></div></div>' +
				'<div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:10px;font-size:12px"><div>📦 Marbetes: <b>' + sc.hoy.marbetes + '</b></div><div>⏱️ En meta: <b>' + sc.hoy.dentroDeMeta + '</b></div><div>✔️ Productos: <b>' + sc.hoy.productos + '</b></div><div>⚠ Reportes: <b>' + sc.hoy.incidencias + '</b></div></div><div style="font-size:12px;margin-top:6px">Hoy: <b>' + sc.hoy.total + ' pts</b></div>');
			return h;
		}
		if (t.kind === 'truck') {
			var tr = m.trucks.find(function (x) { return x.key === t.key; });
			if (!tr) return vacio('Este despacho ya no está en la vista.');
			var pend = {}, rc = V.resumenCamion(tr, m, ctx.regla), pr = tr.prioridad ? V.NIVEL[tr.prioridad.nivel] : null;
			tr.membretes.forEach(function (x) { if (x.status !== 'completed') pend[x.zonaCode] = (pend[x.zonaCode] || 0) + 1; });
			return head(tr.label, tr.rutas.length ? 'Ruta' + (tr.rutas.length > 1 ? 's' : '') + ': ' + tr.rutas.slice(0, 3).join(', ') + (tr.rutas.length > 3 ? '…' : '') : 'Sin ruta registrada', pr ? pr.color : tr.listo ? '#16A34A' : 'var(--accent)') +
				(pr ? '<div style="margin-top:10px;padding:8px 10px;border-radius:10px;border:1.5px solid ' + pr.color + ';font-size:12.5px"><b style="color:' + pr.color + '">' + pr.icono + ' ' + pr.label + '</b>' + (tr.prioridad.razon ? ' · ' + esc(tr.prioridad.razon) : '') + '</div>' : '') +
				'<div style="margin-top:6px">' + chipsT2(tr) + '</div><div style="margin-top:10px">' + botonesPrioridad(tr) + formPrioridad(tr) + '</div>' +
				'<div style="margin-top:12px"><div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px"><span>' + (tr.listo ? '✓ Listo para cargar' : 'Avance de carga') + '</span><b class="mono">' + Math.round(tr.pct * 100) + '%</b></div>' + bar(tr.pct, tr.listo ? '#16A34A' : 'var(--accent)', 9) + '</div>' +
				'<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-top:10px">' + stat('Listos', tr.completados) + stat('En curso', tr.enProceso) + stat('Por hacer', tr.pendientes) + '</div>' +
				(!tr.listo ? '<div style="font-size:12px;color:var(--mut);margin-top:6px">ETA: <b>' + (rc.etaMin === null ? 'sin gente en alguna familia' : IDG.fmtDuracion(rc.etaMin)) + '</b></div>' : '') +
				(Object.keys(pend).length ? sec('Qué falta y dónde', rc.familias.map(function (f) {
					return '<button class="ev-row"' + sel({ kind: 'building', code: f.code }) + '><span>' + dot(V.HEAT_COLOR[f.heat], 8) + ' ' + esc(f.name) + '</span><span>' + f.pendientes + ' marbete(s) · ' + f.gente + ' persona(s)</span></button>';
				}).join('')) : '') +
				camionPorDentro(tr) +
				sec('Marbetes (' + tr.total + ') — en orden de cargue', tr.membretes.slice().sort(function (x, y) { return IDG.compararPosicion(x.pallet, y.pallet) || String(x.code).localeCompare(String(y.code)); }).map(function (x) {
					var st = x.status === 'completed' ? ['Armado', 'var(--s-done)'] : x.status === 'active' ? [x.armadorName ? 'En curso · ' + String(x.armadorName).split(' ')[0] : 'En curso', 'var(--s-active)'] : ['En cola', 'var(--faint)'];
					return '<button class="ev-row"' + sel({ kind: 'building', code: x.zonaCode }) + ' title="' + esc(IDG.posicion(x.pallet).etiqueta) + '"><span><span class="mono">' + esc(x.code) + '</span>' + (x.pallet ? '<span style="color:var(--faint)"> · ' + esc(IDG.posicion(x.pallet).codigo) + (x.palletTotal ? ' (de ' + esc(x.palletTotal) + ')' : '') + '</span>' : '') + '</span><span style="color:' + st[1] + ';font-weight:600">' + esc(st[0]) + '</span></button>';
				}).join(''));
		}
		if (t.kind === 'apoyo') {
			var ap = m.apoyo.find(function (x) { return String(x.armador.id) === String(t.id); });
			if (!ap) return vacio('Esta persona ya no está en la vista.');
			var EST = { llevando: 'Llevando pallets', disponible: 'Disponible', en_familia: 'En una familia', en_puesto: 'En su puesto', trabajando: 'Trabajando' };
			var accionesDe = function (l) {
				return (l.length ? '' : vacio('Aún sin acciones en el turno.')) + l.map(function (x) {
					var z = x.marbete ? (ctx.marbetes.find(function (mm) { return Number(mm.id) === Number(x.marbete); }) || {}).zonaCode : null;
					return '<div class="ev-row" style="cursor:default"><span>' + esc(x.texto) + (z ? ' <span style="color:var(--faint)">· ' + esc(nombreFam(z)) + '</span>' : '') + '</span><span style="color:var(--mut)">' + hora(x.at) + '</span></div>';
				}).join('');
			};
			if (ap.rol !== 'supervisor' && ap.rol !== 'patinador') {
				var QUE = { contador: 'Conteos y reportes', auditor: 'Pallets auditados', retornos: 'Devoluciones', montacarga: 'Traslados' };
				return head(ap.armador.name, V.CARGOS[ap.rol] + ' · ' + EST[ap.estado], ap.armador.color) + '<div style="margin-top:10px;padding:8px 10px;border-radius:9px;background:var(--panel2);border:1px solid var(--line);font-size:12.5px">' + esc(ap.texto) + '</div>' +
					'<div style="display:grid;grid-template-columns:repeat(2,1fr);gap:6px;margin-top:10px">' + stat(QUE[ap.rol] + ' hoy', ap.total) + stat('Última', '<span style="font-size:13px">' + hora(ap.desde) + '</span>') + '</div>' +
					(ap.zoneCode ? sec('Dónde está', '<button class="ev-row"' + sel({ kind: 'building', code: ap.zoneCode }) + '><span>' + esc(nombreFam(ap.zoneCode)) + '</span><span style="color:var(--faint)">ver familia</span></button>') : '') +
					sec('Lo que ha hecho hoy', accionesDe(ap.acciones)) +
					'<div style="font-size:10.5px;color:var(--faint);margin-top:10px">La ubicación sale de su última acción (menos de ' + V.PRESENCIA_CARGO_MIN + ' min): no hay GPS.</div>';
			}
			var turno = ctx.marbetes.filter(function (x) { return !x.archived && x.status !== 'cancelled'; });
			if (ap.rol === 'patinador') {
				var mios = turno.filter(function (x) { return Number(x.recogidoPor) === Number(ap.armador.id) && x.recogidoAt; }).sort(function (x, y) { return y.recogidoAt - x.recogidoAt; });
				var verdes = m.buildings.filter(function (bb) { return bb.listaParaRecoger; });
				return head(ap.armador.name, 'Patinador · ' + EST[ap.estado], ap.armador.color) + '<div style="margin-top:10px;padding:8px 10px;border-radius:9px;background:var(--panel2);border:1px solid var(--line);font-size:12.5px">' + esc(ap.texto) + '</div>' +
					'<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-top:10px">' + stat('Recogidos', ap.total) + stat('Llevando', ap.pallets) + stat('Última', '<span style="font-size:13px">' + hora(ap.desde) + '</span>') + '</div>' +
					sec('Familias esperándolo (' + verdes.length + ')', (verdes.length ? '' : vacio('Ninguna familia lista para recoger.')) + verdes.map(function (bb) { return '<button class="ev-row"' + sel({ kind: 'building', code: bb.code }) + '><span>' + dot('#16A34A', 8) + ' ' + esc(bb.name) + '</span><span>' + bb.porRecoger + ' pallets</span></button>'; }).join('')) +
					(ap.acciones.length ? sec('Traslados y reabastecimiento de hoy', accionesDe(ap.acciones)) : '') +
					sec('Recogidas del turno', (mios.length ? '' : vacio('Aún no ha recogido pallets.')) + mios.slice(0, 15).map(function (x) { return '<div class="ev-row" style="cursor:default"><span class="mono">' + esc(x.code) + '</span><span style="color:var(--mut)">' + esc(nombreFam(x.zonaCode)) + ' · ' + hora(x.recogidoAt) + '</span></div>'; }).join('')) +
					'<div style="font-size:10.5px;color:var(--faint);margin-top:10px">La ubicación sale de su última recogida: no hay GPS. Tras recoger se le ve ' + V.VIAJE_PATINADOR_MIN + ' min llevando los pallets al despacho.</div>';
			}
			var rev = turno.filter(function (x) { return x.revisadoAt && x.revisadoPorName === ap.armador.name; }).sort(function (x, y) { return y.revisadoAt - x.revisadoAt; });
			var fs = (ap.armador.familiasSupervisa || []).length ? ap.armador.familiasSupervisa : null;
			return head(ap.armador.name, 'Supervisor · ' + EST[ap.estado], ap.armador.color) + '<div style="margin-top:10px;padding:8px 10px;border-radius:9px;background:var(--panel2);border:1px solid var(--line);font-size:12.5px">' + esc(ap.texto) + '</div>' +
				'<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-top:10px">' + stat('Revisados', ap.total) + stat('Incid. resueltas', ap.extra) + stat('Última acción', '<span style="font-size:13px">' + hora(ap.desde) + '</span>') + '</div>' +
				sec('Familias que supervisa' + (fs ? ' (' + fs.length + ')' : ''), !fs ? vacio('Todas las familias.') : fs.map(function (c) {
					var bb = m.buildings.find(function (x) { return x.code === c; });
					return '<button class="ev-row"' + sel({ kind: 'building', code: c }) + '><span>' + dot(V.HEAT_COLOR[bb ? bb.heat : 0], 8) + ' ' + esc(bb ? bb.name : c) + '</span><span style="color:var(--faint)">' + (bb ? bb.cola.length + ' cola · ' + bb.enProceso.length + ' en curso' : '') + '</span></button>';
				}).join('')) +
				sec('Revisiones del turno', (rev.length ? '' : vacio('Aún no ha revisado marbetes.')) + rev.slice(0, 15).map(function (x) {
					return '<div style="font-size:12px;padding:5px 0;border-bottom:1px solid var(--line)"><div style="display:flex;justify-content:space-between"><span class="mono">' + esc(x.code) + '</span><span style="color:var(--mut)">' + esc(nombreFam(x.zonaCode)) + ' · ' + hora(x.revisadoAt) + '</span></div>' + (x.revisionNota ? '<div style="color:var(--mut)">«' + esc(x.revisionNota) + '»</div>' : '') + '</div>';
				}).join('')) +
				'<div style="font-size:10.5px;color:var(--faint);margin-top:10px">La ubicación sale de su última revisión o incidencia resuelta (menos de ' + V.PRESENCIA_SUPERVISOR_MIN + ' min): no hay GPS.</div>';
		}
		if (t.kind === 'sinfamilia') {
			return head('SKUs sin familia', 'Productos de la carga del turno que no están en el maestro de SKUs', '#F59E0B') +
				(!m.hayMaestro ? '<div style="font-size:12.5px;color:var(--mut);margin-top:12px">Aún no hay maestro importado. Ve a <b>Familias → Importar maestro de SKUs</b>.</div>' : '') +
				(m.hayMaestro && !m.skusSinFamilia.length ? '<div style="font-size:12.5px;color:var(--s-done);margin-top:12px">✓ Todos los productos de la carga tienen familia.</div>' : '') +
				(m.skusSinFamilia.length ? '<div style="font-size:12px;color:var(--mut);margin-top:10px;line-height:1.5">La Carga SAP no los encontró en ninguna familia y dejó sus marbetes en una zona de respaldo. Agrégalos al maestro y vuelve a importarlo.</div>' +
					sec('SKUs (' + m.skusSinFamilia.length + ')', m.skusSinFamilia.map(function (p) {
						return '<div style="padding:6px 0;border-bottom:1px solid var(--line);font-size:12px"><div style="display:flex;gap:8px"><span class="mono" style="color:var(--faint)">' + esc(p.codigo) + '</span><span style="flex:1">' + esc(p.descripcion) + '</span></div>' +
							'<div style="color:var(--mut);font-size:11px;margin-top:2px">' + p.marbetes + ' marbete(s) · ' + p.unidades + ' und. por armar · en ' + p.zonas.map(function (z) { return '<button class="btn ghost sm" style="padding:0;color:var(--accent);font-size:11px"' + sel({ kind: 'building', code: z }) + '>' + esc(z) + '</button>'; }).join(', ') + '</div></div>';
					}).join('')) : '');
		}
		if (t.kind === 'despacho') {
			return head('Despacho', 'Camiones del turno · cada marbete es un pallet', 'var(--accent)') +
				'<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;margin-top:10px">' + stat('Camiones', m.kpis.camionesTotal) + stat('Listos', m.kpis.camionesListos) + stat('Avance', Math.round(m.kpis.despachoPct * 100) + '%') + '</div>' +
				sec('Camiones (' + m.trucks.length + ')', (m.trucks.length ? '' : vacio('Los marbetes del turno no traen camión ni ruta.')) + m.trucks.map(function (tt) {
					return '<button class="ev-row" style="display:block"' + sel({ kind: 'truck', key: tt.key }) + '><div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px"><b>' + (tt.prioridad ? V.NIVEL[tt.prioridad.nivel].icono + ' ' : '') + esc(tt.label) + '</b><span class="mono" style="color:' + (tt.listo ? 'var(--s-done)' : 'var(--mut)') + '">' + (tt.listo ? 'Listo' : tt.completados + '/' + tt.total) + '</span></div>' + bar(tt.pct, tt.listo ? 'var(--s-done)' : 'var(--accent)') + '</button>';
				}).join('')) +
				(m.sinCamion.length ? '<div style="font-size:11.5px;color:var(--mut);margin-top:12px">' + m.sinCamion.length + ' marbete(s) sin camión ni ruta: no se pueden ubicar en un despacho. Complétalos en Marbetes.</div>' : '');
		}
		if (t.kind === 'descanso') {
			return head('Sala de descanso', 'Armadores sin familia asignada') + sec('Personas (' + m.descanso.length + ')', (m.descanso.length ? '' : vacio('Todo el equipo tiene una familia asignada. 👏')) +
				m.descanso.map(function (p) { return '<div style="padding:6px 0;border-bottom:1px solid var(--line)">' + personaRow(p.armador) + asignar(p.armador.id, null) + '</div>'; }).join(''));
		}
		var recientes = m.entrada.hoy.slice().sort(function (x, y) { return (y.createdAt || 0) - (x.createdAt || 0); });
		return head('Recepción · Carga SAP', 'Marbetes del turno actual (se archivan al finalizar la jornada)') +
			'<div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:10px">' + stat('Del turno', m.entrada.hoy.length) + stat('Últimos 30 min', m.entrada.ultimos30min) + '</div>' +
			sec('Más recientes', recientes.slice(0, 15).map(function (x) { return '<button class="ev-row"' + sel({ kind: 'building', code: x.zonaCode }) + '><span class="mono">' + esc(x.code) + '</span><span style="color:var(--faint)">' + esc(x.zonaCode || '—') + ' · ' + hace(x.createdAt, ctx.now) + '</span></button>'; }).join('') || vacio('No hay marbetes en el turno. Cárgalos en Carga SAP.'));
	}
	function juego() {
		var g = ctx.game;
		var players = Object.keys(g.players).map(function (k) { return g.players[k]; }).sort(function (a, b) { return b.hoy.total - a.hoy.total || b.historico - a.historico; });
		var R = V.POINT_RULES;
		return '<div style="margin-top:6px;padding:12px;border-radius:12px;background:linear-gradient(135deg,color-mix(in srgb,var(--accent) 16%,var(--panel)),var(--panel2));border:1px solid var(--line)"><div style="display:flex;gap:10px;align-items:center"><div style="font-size:30px">' + g.bodega.icon + '</div><div style="flex:1">' +
			'<div style="font-size:10.5px;color:var(--faint);font-weight:700;letter-spacing:.08em">NIVEL DE LA BODEGA HOY</div><div style="font-weight:700;font-size:15px">' + g.bodega.name + '</div><div style="font-size:11.5px;color:var(--mut)">' + g.bodega.points + ' pts' + (g.bodega.next ? ' · siguiente nivel en ' + g.bodega.next : '') + '</div></div></div><div style="margin-top:8px">' + bar(g.bodega.progress, '#EAB308', 8) + '</div></div>' +
			sec('Misiones del día', '<div style="display:grid;gap:8px">' + g.missions.map(function (mi) {
				return '<div style="border:1px solid var(--line);border-radius:10px;padding:8px 10px;background:' + (mi.done ? 'color-mix(in srgb,var(--s-done) 10%,var(--panel))' : 'var(--panel2)') + '"><div style="display:flex;justify-content:space-between;gap:6px"><b style="font-size:12.5px">' + mi.icon + ' ' + esc(mi.title) + '</b><span style="font-size:11px;color:' + (mi.done ? 'var(--s-done)' : 'var(--faint)') + ';font-weight:700;white-space:nowrap">' + (mi.done ? '✓ Lograda' : '+' + mi.reward + ' pts') + '</span></div>' +
					'<div style="font-size:11.5px;color:var(--mut);margin:3px 0 6px">' + esc(mi.detail) + '</div>' + bar(mi.progress, mi.done ? 'var(--s-done)' : 'var(--accent)') + '</div>';
			}).join('') + '</div>') +
			sec('Equipo hoy', players.map(function (p) {
				return '<div style="display:flex;align-items:center;gap:8px;padding:6px 0;border-bottom:1px solid var(--line)">' + dot(p.armador.color || '#64748B') + '<button class="btn ghost sm" style="padding:0;flex:1;justify-content:flex-start"' + sel({ kind: 'person', id: p.armador.id }) + '><span style="font-weight:600">' + esc(p.armador.name) + '</span> <span style="color:var(--faint)">' + p.level.icon + ' ' + p.level.name + '</span></button><b class="mono" style="font-size:12px">' + p.hoy.total + '</b></div>';
			}).join('') || vacio('Sin armadores.')) +
			sec('Cómo se ganan puntos', '<div style="font-size:12px;color:var(--mut);display:grid;gap:3px"><div>📦 Marbete completado: +' + R.marbeteCompletado + '</div><div>⏱️ Terminado dentro del tiempo esperado: +' + R.dentroDeMeta + '</div><div>✔️ Cada producto completado: +' + R.porProducto + '</div><div>⚠ Reportar una incidencia: +' + R.incidenciaReportada + ' (avisar un problema nunca resta)</div>' +
				'<div style="margin-top:4px">Niveles: ' + V.LEVELS.map(function (l) { return l.icon + ' ' + l.name + ' (' + l.min + ')'; }).join(' · ') + '</div><div style="margin-top:6px;color:var(--faint)">Los puntos reconocen avance y no son una evaluación. Para medir desempeño usa el módulo Desempeño.</div></div>');
	}

	// ─── Ritmo por hora (panel-ritmo.tsx, versión simplificada con las mismas fórmulas) ──
	function smoothPath(pts) {
		var cy = function (y) { return Math.min(282, Math.max(18, y)); };
		if (pts.length < 2) return pts.length ? 'M' + pts[0].x + ' ' + pts[0].y : '';
		var d = 'M' + pts[0].x.toFixed(1) + ' ' + pts[0].y.toFixed(1), t = 0.18;
		for (var i = 0; i < pts.length - 1; i++) {
			var p0 = pts[i - 1] || pts[i], p1 = pts[i], p2 = pts[i + 1], p3 = pts[i + 2] || p2;
			d += ' C' + (p1.x + (p2.x - p0.x) * t).toFixed(1) + ' ' + cy(p1.y + (p2.y - p0.y) * t).toFixed(1) + ', ' + (p2.x - (p3.x - p1.x) * t).toFixed(1) + ' ' + cy(p2.y - (p3.y - p1.y) * t).toFixed(1) + ', ' + p2.x.toFixed(1) + ' ' + p2.y.toFixed(1);
		}
		return d;
	}
	function grafica(r, codes) {
		var W = 760, H = 300, pad = { top: 18, right: 78, bottom: 30, left: 34 }, pw = W - pad.left - pad.right, ph = H - pad.top - pad.bottom, n = Math.max(2, r.hours.length);
		var X = function (i) { return pad.left + i / (n - 1) * pw; }, Y = function (v) { return pad.top + ph - v / 100 * ph; };
		var s = '<svg viewBox="0 0 ' + W + ' ' + H + '" style="width:100%;height:auto;display:block" role="img" aria-label="Ritmo por hora">';
		[[85, 100, 'rgba(63,157,107,0.10)'], [70, 85, 'rgba(62,154,176,0.08)'], [55, 70, 'rgba(201,138,46,0.10)'], [0, 55, 'rgba(200,92,84,0.08)']].forEach(function (b) { s += '<rect x="' + pad.left + '" y="' + Y(b[1]) + '" width="' + pw + '" height="' + (Y(b[0]) - Y(b[1])) + '" fill="' + b[2] + '"/>'; });
		[0, 25, 50, 75, 100].forEach(function (v) { s += '<line x1="' + pad.left + '" x2="' + (pad.left + pw) + '" y1="' + Y(v) + '" y2="' + Y(v) + '" stroke="var(--line)" stroke-dasharray="3 4"/><text x="' + (pad.left - 6) + '" y="' + (Y(v) + 4) + '" text-anchor="end" font-size="10" fill="var(--faint)">' + v + '</text>'; });
		r.hours.forEach(function (h, i) {
			s += '<text x="' + X(i) + '" y="' + (H - 10) + '" text-anchor="middle" font-size="10" fill="' + (i === r.currentIdx ? 'var(--accent)' : 'var(--faint)') + '" font-weight="' + (i === r.currentIdx ? 700 : 400) + '">' + h + '</text>';
			s += '<rect x="' + (X(i) - pw / (n - 1) / 2) + '" y="' + pad.top + '" width="' + pw / (n - 1) + '" height="' + ph + '" fill="transparent"><title>' + esc(h + ': ' + r.zonesWithData.filter(function (z) { return r.hourly[z][i] != null && i <= r.upToIdx; }).map(function (z) { return z + ' ' + r.hourly[z][i] + '%'; }).join(' · ') || h + ': sin datos') + '</title></rect>';
		});
		if (r.currentIdx >= 0) s += '<line x1="' + X(r.currentIdx) + '" x2="' + X(r.currentIdx) + '" y1="' + pad.top + '" y2="' + (pad.top + ph) + '" stroke="var(--accent)" stroke-dasharray="2 3"/>';
		var labels = [];
		codes.forEach(function (z) {
			var vals = r.hourly[z] || [], pts = [], col = V.colorForZone(z), on = ui.ritmoSel === z;
			vals.forEach(function (v, i) { if (v !== null && i <= r.upToIdx) pts.push({ x: X(i), y: Y(v), v: v }); });
			if (!pts.length) return;
			s += '<path d="' + smoothPath(pts) + '" fill="none" stroke="' + col + '" stroke-width="' + (on ? 3.2 : 2) + '" opacity="' + (ui.ritmoSel && !on ? 0.35 : 1) + '" data-ritmo="' + esc(z) + '" style="cursor:pointer"/>';
			pts.forEach(function (p) { s += '<circle cx="' + p.x + '" cy="' + p.y + '" r="' + (on ? 3.5 : 2.5) + '" fill="' + col + '"/>'; });
			var u = pts[pts.length - 1];
			labels.push({ z: z, col: col, x: u.x, y: u.y, ly: u.y, v: u.v });
		});
		labels.sort(function (a, b) { return a.y - b.y; });
		for (var i = 1; i < labels.length; i++) if (labels[i].ly - labels[i - 1].ly < 22) labels[i].ly = labels[i - 1].ly + 22;
		labels.forEach(function (l) {
			var w = 8 + (l.z + ' ' + l.v + '%').length * 6.2;
			s += '<g data-ritmo="' + esc(l.z) + '" style="cursor:pointer"><rect x="' + (l.x + 8) + '" y="' + (l.ly - 9) + '" width="' + w + '" height="18" rx="9" fill="' + l.col + '"/><text x="' + (l.x + 12) + '" y="' + (l.ly + 4) + '" font-size="10.5" font-weight="700" fill="#fff">' + esc(l.z) + ' ' + l.v + '%</text></g>';
		});
		return s + '</svg>';
	}
	function pintarRitmo() {
		var r = ctx.ritmo, act = ctx.model.jornada.activa;
		var ranked = r.zonesWithData.slice().sort(function (a, b) { return (r.averages[a] || 0) - (r.averages[b] || 0); });
		var codes = ranked.slice(0, 6);
		if (ui.ritmoSel && r.zonesWithData.indexOf(ui.ritmoSel) >= 0 && codes.indexOf(ui.ritmoSel) < 0) codes = [ui.ritmoSel].concat(codes.slice(0, 5));
		var h = '';
		if (r.warning.length) h += '<div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;background:color-mix(in srgb,#c85c54 6%,var(--panel));border:1px solid color-mix(in srgb,#c85c54 25%,var(--line));border-left:4px solid #c85c54;border-radius:14px;padding:11px 14px;margin-bottom:12px"><span style="font-size:13px;font-weight:600"><b style="color:#c85c54">' + r.warning.length + ' familia' + (r.warning.length > 1 ? 's' : '') + '</b> con ritmo bajo (menos de 50 %)</span><div style="display:flex;gap:6px;flex-wrap:wrap;margin-left:auto">' +
			r.warning.map(function (z) { return '<button class="btn sm" data-ritmo="' + esc(z) + '">' + dot(V.colorForZone(z), 8) + ' ' + esc(nombreFam(z)) + ' <span style="color:#c85c54">' + r.averages[z] + '%</span></button>'; }).join('') + '</div></div>';
		h += '<div class="panel" style="padding:14px"><div style="display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;margin-bottom:10px"><div style="font-size:16px;font-weight:700">Ritmo por hora</div><div style="font-size:12px;color:var(--faint)">Productos armados frente a la meta (55 %) y calidad sin incidencias (45 %), por familia. Toca una línea o un chip para ver la familia.</div></div>' +
			(!act ? '<div style="background:rgba(245,158,11,0.10);border:1px solid rgba(245,158,11,0.25);border-radius:10px;padding:8px 12px;margin-bottom:10px;font-size:12px"><b>Jornada no iniciada.</b> La gráfica empieza a medir hora a hora cuando se inicia la jornada.</div>' : '') +
			(r.zonesWithData.length ? '<div style="display:flex;gap:6px;overflow-x:auto;padding-bottom:2px;margin-bottom:8px">' + r.zonesWithData.map(function (z) {
				var vals = r.hourly[z], last = null;
				for (var i = vals.length - 1; i >= 0; i--) if (vals[i] !== null && i <= r.upToIdx) { last = vals[i]; break; }
				var on = ui.ritmoSel === z;
				return '<button data-ritmo="' + esc(z) + '" title="' + esc(nombreFam(z)) + '" style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;white-space:nowrap;flex-shrink:0;border:1px solid ' + (on ? V.colorForZone(z) : 'var(--line)') + ';background:' + (on ? 'var(--panel)' : 'var(--panel2)') + ';color:' + (on ? 'var(--tx)' : 'var(--mut)') + ';border-radius:999px;padding:4px 10px;font-size:11px;font-family:inherit">' + dot(V.colorForZone(z), 8) + esc(z) + ' <b style="color:var(--tx)">' + (last == null ? '—' : last + '%') + '</b></button>';
			}).join('') + '</div>' : '') +
			'<div style="max-width:900px;margin:0 auto">' + grafica(r, codes) + '</div>' +
			'<div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px 16px;margin-top:8px;padding-top:8px;border-top:1px solid var(--line);font-size:11.5px;color:var(--mut)">' +
			[['#3f9d6b', 'Óptimo 85+'], ['#3e9ab0', 'Bien 70–84'], ['#c98a2e', 'Atención 55–69'], ['#c85c54', 'Crítico <55']].map(function (x) { return '<span style="display:inline-flex;align-items:center;gap:6px"><i style="width:10px;height:10px;border-radius:3px;background:' + x[0] + ';display:inline-block"></i>' + x[1] + '</span>'; }).join('') +
			(r.zonesWithData.length > codes.length ? '<span style="margin-left:auto;color:var(--faint)">Se dibujan las ' + codes.length + ' familias con peor ritmo (+' + (r.zonesWithData.length - codes.length) + ' más en los chips).</span>' : '') +
			(!r.zonesWithData.length && act ? '<span style="margin-left:auto;color:var(--faint)">Aún no hay productos marcados en esta jornada.</span>' : '') + '</div></div>';
		if (ui.ritmoSel) h += detalleRitmo(ui.ritmoSel);
		$('ev-ritmo').innerHTML = h;
	}
	function detalleRitmo(code) {
		var r = ctx.ritmo, vals = r.hourly[code] || r.hours.map(function () { return null; }), avg = r.averages[code] || 0, st = V.ritmoStatus(avg), color = V.colorForZone(code);
		var hechos = vals.filter(function (v) { return v !== null; }), delta = hechos.length >= 2 ? hechos[hechos.length - 1] - hechos[hechos.length - 2] : 0;
		var prods = r.productosHoy(code), ok = prods.filter(function (x) { return x.p.status === 'completed'; }), inc = prods.filter(function (x) { return x.p.status === 'incident'; });
		var zDone = ctx.marbetes.filter(function (m) { return m.zonaCode === code && m.status === 'completed' && !m.archived; });
		var hasProd = ok.length + inc.length > 0, tasks = hasProd ? ok.length + inc.length : zDone.length, errors = hasProd ? inc.length : 0, errRate = tasks ? errors / tasks * 100 : 0;
		var meta = Number(ctx.b.metaProdHora) > 0 ? Number(ctx.b.metaProdHora) : 3, ids = [];
		prods.concat(zDone.map(function (m) { return { m: m }; })).forEach(function (x) { if (x.m.armadorId && ids.indexOf(x.m.armadorId) < 0) ids.push(x.m.armadorId); });
		var arm = ids.slice(0, 6).map(function (id) {
			var a = (ctx.e.personal || []).find(function (x) { return x.id === id; });
			var c = ok.filter(function (x) { return x.m.armadorId === id; }).length, ic = inc.filter(function (x) { return x.m.armadorId === id; }).length;
			var sat = c + ic > 0 ? V.blendScore(c, ic, meta * Math.max(1, r.upToIdx + 1)) : 0, s = V.ritmoStatus(sat), hot = c + ic > 0 && ic / (c + ic) >= 0.15;
			return '<div style="display:grid;grid-template-columns:1fr auto;gap:4px 14px;align-items:center;padding:9px 0;border-bottom:1px solid var(--line)"><div><div style="font-size:13.5px;font-weight:600;margin-bottom:5px">' + esc(a ? a.name : '—') + '</div>' + bar(sat / 100, s.color, 7) + '</div>' +
				'<div style="display:flex;gap:14px;text-align:right"><div><div style="font-size:17px;font-weight:700;color:' + s.color + '">' + sat + '%</div><div style="font-size:10px;color:var(--faint)">ritmo</div></div><div><div style="font-size:15px;font-weight:700">' + (c + ic) + '</div><div style="font-size:10px;color:var(--faint)">tareas</div></div><div><div style="font-size:15px;font-weight:700;' + (hot ? 'color:#c85c54' : '') + '">' + ic + '</div><div style="font-size:10px;color:var(--faint)">errores</div></div></div></div>';
		}).join('');
		// Análisis y recomendaciones
		var pts = vals.map(function (v, i) { return { v: v, i: i }; }).filter(function (x) { return x.v !== null && x.i <= r.upToIdx; }), recs = [], hall = [];
		if (pts.length) {
			var sat = pts[pts.length - 1].v, dl = pts.length >= 2 ? sat - pts[pts.length - 2].v : null;
			var baja = pts.length >= 3 && sat < pts[pts.length - 2].v && pts[pts.length - 2].v <= pts[pts.length - 3].v, tarde = pts[pts.length - 1].i >= 6;
			if (sat < 55) { hall.push('Estado crítico: ' + sat + '% de ritmo.'); recs.push(['Urgente', 'Intervención ahora: envía apoyo y reparte la cola entre los armadores con mejor ritmo.', '#c85c54']); }
			else if (sat < 70) { hall.push('En atención: ' + sat + '%, por debajo del objetivo.'); recs.push(['Prioridad', 'Refuerza esta hora antes de que siga bajando: aclara prioridades y quita bloqueos.', '#c98a2e']); }
			if (dl != null && dl <= -4) hall.push('Cayó ' + Math.abs(dl) + ' pts vs. la hora anterior.');
			if (baja) { hall.push('Tendencia a la baja sostenida en las últimas horas.'); recs.push(tarde ? ['Fatiga', 'Es tarde en el turno y el rendimiento suele caer por fatiga: pausa o rotación.', '#c98a2e'] : ['Tendencia', 'Frena la caída: check-in rápido con el equipo para detectar qué cambió.', '#c98a2e']); }
			if (errRate >= 12) { hall.push('Tasa de errores alta: ' + errRate.toFixed(0) + '% (' + errors + ' en ' + tasks + ' tareas).'); recs.push(['Calidad', 'Prioriza precisión: revisa etiquetado, ubicaciones y procedimiento.', errRate >= 18 ? '#c85c54' : '#c98a2e']); }
			if (sat >= 85) { hall.push('Va excelente: ' + sat + '%. Mantener el ritmo.'); recs.push(['Replicar', 'Mantén el ritmo. Anota qué está funcionando para replicarlo.', '#3f9d6b']); }
			else if (sat >= 70) { hall.push('Cumple objetivo: ' + sat + '%. Sin acción urgente.'); recs.push(['Sostener', 'Ritmo estable. Vigila que no baje al final del turno.', '#3f9d6b']); }
		}
		return '<div class="panel" style="padding:0;overflow:hidden;margin-top:12px"><div style="display:flex;align-items:center;gap:10px;padding:10px 14px;background:var(--panel2);border-bottom:1px solid var(--line);flex-wrap:wrap">' + dot(color, 12) +
			'<span style="font-size:12px;color:var(--faint);font-weight:600">Ritmo de la familia</span><b style="font-size:15px">' + esc(nombreFam(code)) + '</b><span style="font-size:12px;font-weight:600;color:' + st.color + ';background:color-mix(in srgb,' + st.color + ' 13%,transparent);padding:3px 10px;border-radius:999px">' + st.label + '</span>' +
			'<button class="btn ghost sm" style="margin-left:auto"' + sel({ kind: 'building', code: code }) + '>Ver ficha</button><button class="btn ghost sm" data-ritmo="' + esc(code) + '" title="Cerrar">✕</button></div>' +
			'<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr))"><div style="padding:20px;border-right:1px solid var(--line)"><div style="display:flex;align-items:baseline;gap:12px;flex-wrap:wrap"><span style="font-size:46px;font-weight:700;line-height:.9;color:' + color + '">' + avg + '<span style="font-size:18px;color:var(--faint);font-weight:500">%</span></span>' +
			'<span style="font-size:13px;font-weight:600;color:' + (delta > 0 ? '#3f9d6b' : delta < 0 ? '#c85c54' : 'var(--faint)') + '">' + (delta > 0 ? '▲ +' + delta + ' pts vs. hora previa' : delta < 0 ? '▼ ' + delta + ' pts vs. hora previa' : '– estable') + '</span></div>' +
			'<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-top:14px">' + stat('Tareas turno', tasks) + stat('Errores', errors + ' <small style="font-size:10.5px;color:var(--faint)">(' + errRate.toFixed(1) + '%)</small>') + stat('Prom. turno', avg + '%') + '</div>' +
			'<div style="display:grid;grid-template-columns:repeat(' + r.hours.length + ',minmax(34px,1fr));gap:4px;margin-top:14px;overflow-x:auto">' + r.hours.map(function (l, i) {
				var v = vals[i], emp = v === null || i > r.upToIdx, cc = emp ? null : V.ritmoStatus(v).color;
				return '<div style="text-align:center;border-radius:8px;padding:5px 2px;border:1px solid var(--line);background:' + (emp ? 'var(--panel2)' : 'color-mix(in srgb,' + cc + ' 12%,var(--panel))') + '"><div style="font-size:10px;color:var(--faint)">' + l + '</div><div style="font-size:12px;font-weight:700;color:' + (emp ? 'var(--faint)' : cc) + '">' + (emp ? '—' : v) + '</div></div>';
			}).join('') + '</div></div>' +
			'<div style="padding:18px 20px"><b style="font-size:14px">Armadores</b>' + (arm || '<div style="font-size:13px;color:var(--faint);text-align:center;padding:20px">Sin datos de armadores para esta familia en la jornada.</div>') + '</div></div>' +
			(pts.length ? '<div style="border-top:1px solid var(--line);padding:16px 20px 18px;background:var(--panel2)"><b style="font-size:15px">Análisis y recomendaciones</b><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px;margin-top:10px"><div style="font-size:12.5px;display:grid;gap:4px">' + hall.map(function (x) { return '<div>• ' + esc(x) + '</div>'; }).join('') + '</div>' +
				'<div style="display:grid;gap:6px">' + recs.map(function (x) { return '<div style="font-size:12.5px;border-left:3px solid ' + x[2] + ';padding:4px 8px;background:var(--panel)"><b style="color:' + x[2] + '">' + x[0] + '</b> · ' + esc(x[1]) + '</div>'; }).join('') + '</div></div></div>' : '') + '</div>';
	}

	/** Día completo: patio, puertas, citas, bloqueos, auditoría, manifiestos, devoluciones y portería (cada uno lleva a su pantalla). */
	function pintarOperacion() {
		var o = P.estado.operacion, mod = P.cfg.rutas.modulo;
		if (!o) { $('ev-oper').innerHTML = ''; return; }
		var it = [
			['muelles', 'Patio', o.patio + (o.patioAlerta ? ' · ' + o.patioAlerta + ' con espera larga' : ''), o.patioAlerta ? 'var(--s-inc)' : o.patio ? 'var(--s-active)' : null],
			['muelles', 'En puerta', o.enPuerta, null], ['muelles', 'Citas por llegar', o.citasPorLlegar, null],
			['bloqueos', 'Bloqueos', o.bloqueos, o.bloqueos ? 'var(--s-inc)' : null],
			['despacho', 'Pallets por auditar', o.porAuditar + (o.auditoriaErrores ? ' · ' + o.auditoriaErrores + ' con error' : ''), o.auditoriaErrores ? 'var(--s-inc)' : o.porAuditar ? 'var(--s-active)' : null],
			['despacho', 'Manifiestos abiertos', o.manifiestosAbiertos, null],
			['retornos', 'Devoluciones por clasificar', o.devolucionesPorClasificar, o.devolucionesPorClasificar ? 'var(--s-active)' : null],
			['muelles', 'Portería por atender', o.porteriaExcepciones, o.porteriaExcepciones ? 'var(--s-inc)' : null],
		];
		$('ev-oper').innerHTML = '<div class="panel" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;padding:8px 12px;margin-top:10px"><span style="font-size:11px;font-weight:700;color:var(--faint);text-transform:uppercase;letter-spacing:.05em">Muelle y despacho</span>' +
			it.map(function (x) {
				return '<a href="' + esc(mod + '/' + x[0]) + '" style="display:inline-flex;gap:6px;align-items:center;font-size:12px;padding:5px 10px;border-radius:99px;border:1px solid ' + (x[3] || 'var(--line)') + ';color:var(--tx);text-decoration:none;background:' + (x[3] ? 'color-mix(in srgb,' + x[3] + ' 10%,var(--panel))' : 'var(--panel2)') + '">' + esc(x[1]) + ' <b class="mono">' + esc(String(x[2])) + '</b></a>';
			}).join('') + '</div>';
	}

	// ─── Pintado general ────────────────────────────────────────────────────
	function pintar(e) {
		ctx = calcular(e);
		pintarFranja();
		pintarKpis();
		pintarOperacion();
		pintarBarra();
		pintarBusqueda();
		pintarEscenario();
		pintarLado();
		pintarRitmo();
	}
	/** Tarjeta corta al pasar el cursor sobre una persona en la ciudad 3D: quién es, qué hace y cómo va. */
	function describir(t) {
		if (!ctx || !t) return null;
		var m = ctx.model;
		if (t.kind === 'apoyo') {
			var ap = m.apoyo.find(function (x) { return String(x.armador.id) === String(t.id); });
			if (!ap) return null;
			var cuenta = ap.rol === 'supervisor' ? ap.total + ' revisiones · ' + ap.extra + ' incidencias resueltas' : ap.rol === 'patinador' ? ap.total + ' pallets recogidos' + (ap.acciones.length ? ' · ' + ap.acciones.length + ' traslados' : '') : ap.total + ' acciones hoy';
			return dot(ap.armador.color || '#0E7C7B', 9) + ' <b>' + esc(ap.armador.name) + '</b><div class="ev-hover-sub">' + esc(V.CARGOS[ap.rol]) + (ap.zoneCode ? ' · en ' + esc(nombreFam(ap.zoneCode)) : '') + '</div>' +
				'<div style="margin-top:4px">' + esc(ap.texto) + '</div><div class="ev-hover-sub" style="margin-top:2px">' + esc(cuenta) + '</div>';
		}
		if (t.kind === 'person') {
			var p = m.buildings.reduce(function (acc, bb) { return acc.concat(bb.people); }, []).concat(m.descanso).find(function (x) { return String(x.armador.id) === String(t.id); });
			if (!p) return null;
			var a = p.armador, sc = ctx.game ? ctx.game.players[a.id] : null, h = dot(a.color || '#64748B', 9) + ' <b>' + esc(a.name) + '</b><div class="ev-hover-sub">Armador · ' + esc(ESTADO_PERSONA[p.state] || '') + (p.zoneCode ? ' · ' + esc(nombreFam(p.zoneCode)) : '') + '</div>';
			if (p.membrete) h += '<div style="margin-top:5px"><span class="mono">' + esc(p.membrete.code) + '</span> · ' + Math.round((p.progress || 0) * 100) + '% · inició ' + hace(p.membrete.startedAt, ctx.now) + '</div><div style="margin-top:4px">' + bar(p.progress || 0) + '</div>';
			var hechos = ctx.marbetes.filter(function (x) { return x.status === 'completed' && String(x.armadorId) === String(a.id); }).length;
			h += '<div class="ev-hover-sub" style="margin-top:4px">' + hechos + ' marbete' + (hechos === 1 ? '' : 's') + ' armado' + (hechos === 1 ? '' : 's') + ' en el turno' + (sc ? ' · ' + sc.hoy.total + ' pts' : '') + '</div>';
			return h;
		}
		return null;
	}
	function seleccionar(t, enfocar) {
		ui.sel = t || null;
		if (t) ui.tab = 'ficha';
		if (t && t.kind === 'building') ui.ritmoSel = ctx && ctx.ritmo.zonesWithData.indexOf(t.code) >= 0 ? t.code : ui.ritmoSel;
		ui.enfocar = !!(t && enfocar !== false);
		ui.prior = null;
		pintar(P.estado);
	}

	// ─── Acciones ───────────────────────────────────────────────────────────
	function primerMarbete(key) {
		var t = ctx.model.trucks.find(function (x) { return x.key === key; });
		return t ? t.membretes[0] : null;
	}
	P.vista.addEventListener('click', function (ev) {
		var el;
		if ((el = ev.target.closest('[data-vista]'))) { if (!el.disabled) { ui.vista = el.dataset.vista; pintar(P.estado); } return; }
		if ((el = ev.target.closest('[data-tab]'))) { ui.tab = el.dataset.tab; pintarLado(); return; }
		if ((el = ev.target.closest('[data-kpi]'))) {
			var go = el.dataset.kpi;
			if (go.indexOf('tab:') === 0) { ui.tab = go.slice(4); pintarLado(); }
			else if (go.indexOf('sel:') === 0) seleccionar(JSON.parse(go.slice(4)));
			return;
		}
		if ((el = ev.target.closest('[data-resolver]'))) {
			var nota = window.prompt('Nota de resolución (opcional):', '');
			if (nota === null) return;
			el.disabled = true;
			P.accion('productos/' + el.dataset.resolver + '/resolver', { nota: nota || null }).catch(function () { el.disabled = false; });
			return;
		}
		if ((el = ev.target.closest('[data-quitar]'))) { P.accion('personal/' + el.dataset.quitar + '/familia', { familia: null }); return; }
		if ((el = ev.target.closest('[data-abrirprior]'))) { ui.prior = el.dataset.abrirprior; pintarEscenario(); pintarLado(); var r0 = document.getElementById('ev-razon'); if (r0) r0.focus(); return; }
		if ((el = ev.target.closest('[data-razon]'))) { var inp = el.closest('[data-op]').querySelector('#ev-razon'); if (inp) inp.value = el.dataset.razon; return; }
		if ((el = ev.target.closest('[data-priorizar]'))) {
			var mb = primerMarbete(el.dataset.key), raz = el.closest('[data-op]').querySelector('#ev-razon');
			if (!mb) return;
			ui.prior = null;
			P.accion('marbetes/' + mb.id + '/prioridad', { nivel: el.dataset.priorizar, razon: raz && raz.value.trim() ? raz.value.trim() : null });
			return;
		}
		if ((el = ev.target.closest('[data-quitarprior]'))) {
			var mq = primerMarbete(el.dataset.quitarprior);
			if (mq) IDG.confirmar('¿Quitar la prioridad?', 'El camión vuelve al orden normal de salida.', 'Quitar').then(function (ok) { if (ok) P.accion('marbetes/' + mq.id + '/prioridad', {}, 'DELETE'); });
			return;
		}
		if ((el = ev.target.closest('[data-abrir]'))) { ui.abiertos[el.dataset.abrir] = !ui.abiertos[el.dataset.abrir]; pintarLado(); return; }
		if ((el = ev.target.closest('[data-ritmo]'))) { var z = el.dataset.ritmo; ui.ritmoSel = ui.ritmoSel === z ? null : z; pintarRitmo(); return; }
		if ((el = ev.target.closest('[data-sel]'))) {
			if (el.dataset.busca) { ui.buscar = ''; $('ev-buscar').value = ''; }
			seleccionar(JSON.parse(el.dataset.sel));
			return;
		}
		if ((el = ev.target.closest('[data-ev]'))) {
			var a = el.dataset.ev;
			if (a === 'calidad') { ui.calidad = ui.calidad === 'alta' ? 'liviana' : 'alta'; ui.calidadElegida = true; guardar('siamo:ciudad-calidad', ui.calidad); }
			else if (a === 'rotulos') { ui.rotulos = ui.rotulos === 'todos' ? 'alertas' : ui.rotulos === 'alertas' ? 'ocultos' : 'todos'; guardar('siamo:ciudad-rotulos', ui.rotulos); }
			else if (a === 'juego') { ui.juego = !ui.juego; guardar('siamo:ciudad-juego', ui.juego ? 'on' : 'off'); }
			else if (a === 'leyenda') { ui.leyenda = !ui.leyenda; $('ev-leyenda').innerHTML = leyenda(); return; }
			else if (a === 'cerrarprior') ui.prior = null;
			else if (a === 'vertodo') { ui.sel = null; pintar(P.estado); if (visor) visor.verTodo(); if (visorD) visorD.verTodo(); return; }
			else if (a === 'desp-lista' || a === 'desp-3d') { ui.desp = a === 'desp-3d' ? '3d' : 'lista'; guardar('siamo:despacho-vista', ui.desp); }
			else if (a === 'modo-camiones' || a === 'modo-muelle') { ui.despModo = a === 'modo-muelle' ? 'muelle' : 'camiones'; guardar('siamo:despacho-modo', ui.despModo); }
			else if (a === 'camion-vista') { ui.camion2d = !ui.camion2d; guardar('siamo:camion-vista', ui.camion2d ? '2d' : '3d'); pintarLado(); return; }
			pintar(P.estado);
		}
	});
	P.vista.addEventListener('change', function (ev) {
		var t = ev.target;
		if (t.dataset.mover && t.value) P.accion('personal/' + t.dataset.mover + '/familia', { familia: +t.value });
		else if (t.dataset.postular && t.value) P.accion('personal/' + t.value + '/familia', { familia: +t.dataset.postular });
	});
	P.vista.addEventListener('input', function (ev) { if (ev.target.id === 'ev-buscar') { ui.buscar = ev.target.value; pintarBusqueda(); } });
	document.addEventListener('click', function (ev) { if (!ev.target.closest('#ev-res') && ev.target.id !== 'ev-buscar') { var r = $('ev-res'); if (r) r.innerHTML = ''; } });

	// Relojes del original: el modelo avanza cada 30 s (calor, minutos sin avanzar) y el reloj cada 10 s.
	setInterval(function () { if (!document.hidden) pintar(P.estado); }, 30000);
	setInterval(function () { var r = $('ev-reloj'); if (r) r.innerHTML = '<div style="display:flex;flex-direction:column;align-items:center;gap:2px;min-width:52px"><span style="font-size:9.5px;color:var(--faint);font-weight:700;text-transform:uppercase;letter-spacing:.05em">Reloj</span><span style="font-size:15px;font-weight:700">' + new Date(IDG.ahora()).toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' }) + '</span></div>'; }, 10000);
	// El tema (claro/oscuro) cambia con la plataforma: la ciudad se vuelve a pintar con su paleta.
	new MutationObserver(function () { if (ctx && visor) visor.actualizar(ctx.model, ui.sel, { dark: oscuro(), calidad: ui.calidad, rotulos: ui.rotulos }); if (ctx && ui.vista === 'despacho') pintarEscenario(); if (ctx && ui.tab === 'ficha') pintarLado(); }).observe(P.raiz, { attributes: true, attributeFilter: ['class'] });

	P.pintar(pintar);
})();
