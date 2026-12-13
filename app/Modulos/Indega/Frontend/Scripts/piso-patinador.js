/*
 * INDEGA nativo · app del patinador (port de app/(dashboard)/patinador/page.tsx y buildRecogida de
 * frontend/services/campo-model.ts).
 *
 * VERDE: la familia terminó (nada en cola ni en curso) y tiene pallets sin recoger → suena una alerta
 * y se puede pulsar «Recogí los pallets». ROJA: todavía se está armando. Las verdes salen primero,
 * la que lleva más tiempo esperando arriba.
 * Pestañas Cargue (manifiesto pallet por pallet) y Regreso (devoluciones y envases): piso-operacion.js.
 */
(function () {
	'use strict';
	var IDG = window.IDG, K = IDG.K, C = K.C, CFG = window.IDG_CFG, esc = IDG.esc, base = CFG.rutas.base;
	var raiz = document.getElementById('app');
	var S = CFG.estado;
	IDG.desfase = S.ahora - Date.now();
	var SOUND_KEY = 'indega:patinador-sonido';
	var ui = { tab: 'recoger', filtro: 'todas', abierta: null, verVacias: false, ocupado: false, sonido: false, despierta: false };
	var audio = null, wake = null, prevVerdes = null;
	try { ui.sonido = localStorage.getItem(SOUND_KEY) === 'on'; } catch (e) { /* */ }

	// ─── Modelo ───────────────────────────────────────────────────────────
	function recogida() {
		var out = (S.familias || []).map(function (z) {
			var list = S.marbetes.filter(function (m) { return m.zonaId === z.id; });
			var porRecoger = list.filter(function (m) { return m.status === 'completed' && !m.recogidoAt; });
			var cola = list.filter(function (m) { return m.status === 'pending'; }).length, curso = list.filter(function (m) { return m.status === 'active'; }).length;
			var estado = cola + curso > 0 ? 'rojo' : porRecoger.length ? 'verde' : 'vacia';
			return {
				id: z.id, code: z.code, name: z.name || z.code, sector: z.sector === 'B' ? 'B' : 'A', estado: estado, porRecoger: porRecoger, enCola: cola, enCurso: curso,
				armados: list.filter(function (m) { return m.status === 'completed'; }).length, recogidos: list.filter(function (m) { return m.recogidoAt; }).length, total: list.length,
				listaDesde: estado === 'verde' ? Math.max.apply(null, porRecoger.map(function (m) { return m.finishedAt || 0; })) || null : null,
			};
		});
		var rank = { verde: 0, rojo: 1, vacia: 2 };
		return out.sort(function (a, b) {
			return rank[a.estado] - rank[b.estado] || (a.estado === 'verde' ? (a.listaDesde || 0) - (b.listaDesde || 0) : b.armados / (b.total || 1) - a.armados / (a.total || 1)) || a.code.localeCompare(b.code, 'es', { numeric: true });
		});
	}

	// ─── Sonido, vibración, notificación, pantalla ───────────────────────
	function nuevoAudio() { var Ctx = window.AudioContext || window.webkitAudioContext; return Ctx ? new Ctx() : null; }
	function sonar() {
		if (!audio) return;
		var t0 = audio.currentTime;
		[784, 988, 1319].forEach(function (f, i) {
			var o = audio.createOscillator(), g = audio.createGain();
			o.type = 'square'; o.frequency.value = f;
			g.gain.setValueAtTime(0.0001, t0 + i * 0.18);
			g.gain.exponentialRampToValueAtTime(0.35, t0 + i * 0.18 + 0.02);
			g.gain.exponentialRampToValueAtTime(0.0001, t0 + i * 0.18 + 0.16);
			o.connect(g); g.connect(audio.destination);
			o.start(t0 + i * 0.18); o.stop(t0 + i * 0.18 + 0.17);
		});
	}
	function activarSonido() {
		try {
			if (!audio) audio = nuevoAudio();
			if (!audio) throw new Error('sin audio');
			audio.resume();
			sonar();
			ui.sonido = true;
			try { localStorage.setItem(SOUND_KEY, 'on'); } catch (e) { /* */ }
			if ('Notification' in window && Notification.permission === 'default') Notification.requestPermission();
		} catch (e) { IDG.toast('Este navegador no permite reproducir sonido.', 'error'); }
		pintar();
	}
	function silenciar() { ui.sonido = false; try { localStorage.setItem(SOUND_KEY, 'off'); } catch (e) { /* */ } pintar(); }
	// Si quedó activado de una visita anterior, el navegador exige un toque para reanudarlo.
	window.addEventListener('pointerdown', function desbloquear() {
		if (!ui.sonido || audio) return;
		audio = nuevoAudio(); if (audio) audio.resume();
		window.removeEventListener('pointerdown', desbloquear);
	});
	function alternarPantalla() {
		if (wake) { wake.release(); wake = null; ui.despierta = false; pintar(); return; }
		if (!navigator.wakeLock) { IDG.toast('Este celular no permite mantener la pantalla encendida desde el navegador.', 'info'); return; }
		navigator.wakeLock.request('screen').then(function (w) { wake = w; ui.despierta = true; pintar(); }).catch(function () { IDG.toast('No se pudo mantener la pantalla encendida.', 'error'); });
	}
	/** Avisa cuando una familia PASA a verde (no al abrir la app). */
	function vigilarVerdes(fams) {
		var ahora = fams.filter(function (f) { return f.estado === 'verde'; }).map(function (f) { return f.code; });
		var antes = prevVerdes; prevVerdes = ahora;
		if (!antes) return;
		var nuevas = fams.filter(function (f) { return f.estado === 'verde' && antes.indexOf(f.code) < 0; });
		if (!nuevas.length) return;
		var txt = nuevas.length === 1 ? nuevas[0].name + ' está lista para recoger (' + nuevas[0].porRecoger.length + ' pallets)' : nuevas.length + ' familias listas para recoger';
		IDG.toast('🟢 ' + txt, 'ok');
		if (ui.sonido) sonar();
		try { if (navigator.vibrate) navigator.vibrate([250, 120, 250, 120, 400]); } catch (e) { /* */ }
		if (document.visibilityState !== 'visible' && 'Notification' in window && Notification.permission === 'granted') { try { new Notification('Lista para recoger', { body: txt, tag: 'indega-patinador' }); } catch (e) { /* */ } }
	}

	// ─── Servidor ─────────────────────────────────────────────────────────
	function aplicar(e) { S = e; IDG.desfase = S.ahora - Date.now(); pintar(); }
	function refrescar() { if (IDG.PisoOp) IDG.PisoOp.refrescar(); return IDG.api(base + '/estado').then(aplicar).catch(function (e) { if (e.status === 401) location.reload(); }); }
	function recoger(f) {
		if (f.estado !== 'verde' || ui.ocupado) return;
		ui.ocupado = true; pintar();
		IDG.api(base + '/familias/' + f.id + '/recoger', {}).then(function (r) { ui.ocupado = false; ui.abierta = null; IDG.toast(r.mensaje, 'ok'); aplicar(r.estado); })
			.catch(function (e) { ui.ocupado = false; if (e.datos && e.datos.estado) aplicar(e.datos.estado); else pintar(); IDG.toast(e.message || 'No se pudo guardar la recogida. Revisa la señal e intenta de nuevo.', 'error'); });
	}

	// ─── Pintar ───────────────────────────────────────────────────────────
	function hoja(f) {
		var sub = f.estado === 'verde' ? 'Lista para recoger · Sector ' + f.sector : f.estado === 'rojo' ? 'Todavía armando · Sector ' + f.sector : 'Sin pallets pendientes';
		var h = (f.estado === 'rojo' ? '<div style="padding:12px;border-radius:12px;background:' + C.redSoft + ';font-size:13.5px;margin-bottom:12px">Aún hay <b>' + f.enCola + '</b> marbete(s) en cola y <b>' + f.enCurso + '</b> en curso. Podrás recoger cuando la familia termine; te avisaremos con sonido.</div>' : '') +
			'<div style="font-size:12px;font-weight:700;color:var(--faint);letter-spacing:.06em;margin-bottom:6px">PALLETS ARMADOS SIN RECOGER (' + f.porRecoger.length + ')</div>' +
			(f.porRecoger.length ? '' : '<div style="font-size:13px;color:var(--mut)">Ninguno todavía.</div>') +
			f.porRecoger.slice().sort(function (a, b) { return (a.finishedAt || 0) - (b.finishedAt || 0); }).map(function (m) {
				var rc = [m.rutaCorta && 'Ruta ' + m.rutaCorta, m.camion && 'Camión ' + m.camion].filter(Boolean).join(' · ');
				return '<div style="display:flex;gap:10px;padding:10px 0;border-bottom:1px solid var(--line);align-items:center"><span style="font-size:20px">📦</span><div style="flex:1;min-width:0"><div class="mono" style="font-weight:700;font-size:13.5px">' + esc(m.code) + '</div>' +
					'<div style="font-size:12px;color:var(--mut)">' + esc(rc || 'Sin camión') + (m.pallet ? ' · Pallet ' + esc(m.pallet) + (m.palletTotal ? ' de ' + esc(m.palletTotal) : '') : '') + '</div></div>' +
					'<div style="font-size:11.5px;color:var(--mut);text-align:right">Armado ' + IDG.hora(m.finishedAt) + '<br>' + esc((m.armadorName || '').split(' ')[0]) + '</div></div>';
			}).join('');
		var ok = f.estado === 'verde';
		h += '<button data-recoger="' + esc(f.code) + '" ' + (!ok || ui.ocupado ? 'disabled' : '') + ' style="width:100%;margin-top:16px;padding:16px;border-radius:14px;border:0;background:' + (ok ? C.green : 'var(--line2)') + ';color:' + (ok ? '#fff' : 'var(--mut)') + ';font:inherit;font-weight:800;font-size:16px;cursor:' + (ok ? 'pointer' : 'not-allowed') + '">' +
			(ui.ocupado ? 'Guardando…' : ok ? 'Recogí los ' + f.porRecoger.length + ' pallets' : 'Aún armando: no se puede recoger') + '</button>';
		return K.sheet(f.name, sub, h);
	}

	/** Pestañas: recoger (familias en verde), cargue con manifiesto y regreso de ruta (piso-operacion.js). */
	function tabs() {
		return [{ id: 'recoger', label: 'Recoger', icon: IDG.I.box }, { id: 'cargue', label: 'Cargue', icon: IDG.I.route, badge: IDG.PisoOp.badge('cargue') }, { id: 'mover', label: 'Mover', icon: IDG.I.box, badge: IDG.PisoOp.badge('mover') }];
	}
	function pintar() {
		var fams = recogida();
		vigilarVerdes(fams);
		if (ui.tab !== 'recoger') {
			var keep = IDG.PisoOp.leerKeep(raiz), sc = window.scrollY;
			raiz.innerHTML = K.shell({ nombre: S.yo.name, color: S.yo.color, rol: 'Patinador', empresa: S.bodega.name, tabs: tabs(), tab: ui.tab, cuerpo: K.estilos + IDG.PisoOp.html(ui.tab) }) + IDG.PisoOp.hoja();
			IDG.PisoOp.ponerKeep(raiz, keep);
			window.scrollTo(0, sc);
			IDG.PisoOp.despues();   // camión en 3D del cargue (vive aparte del HTML)
			return;
		}
		var vis = fams.filter(function (f) { return ui.filtro === 'todas' || f.sector === ui.filtro; });
		var verdes = vis.filter(function (f) { return f.estado === 'verde'; }), rojas = vis.filter(function (f) { return f.estado === 'rojo'; }), vacias = vis.filter(function (f) { return f.estado === 'vacia'; });
		var mios = S.marbetes.filter(function (m) { return m.recogidoAt && m.recogidoPor === S.yo.id; }).length;
		var c = '';
		if (!ui.sonido) c += '<button data-p="sonido" style="width:100%;margin-bottom:12px;padding:14px 16px;border-radius:14px;border:2px dashed ' + C.green + ';background:' + C.greenSoft + ';color:var(--tx);font:inherit;font-weight:700;font-size:15px;cursor:pointer">🔔 Toca aquí para activar el sonido de las alertas</button>';
		c += '<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">' +
			'<div style="border-radius:16px;padding:14px 16px;background:' + C.greenSoft + ';border:1px solid ' + C.green + '"><div style="font-size:12.5px;font-weight:600;color:' + C.green + '">LISTAS PARA RECOGER</div><div class="mono" style="font-size:34px;font-weight:800">' + verdes.length + '</div><div style="font-size:12px;color:var(--mut)">' + verdes.reduce(function (s, f) { return s + f.porRecoger.length; }, 0) + ' pallets esperando</div></div>' +
			'<div style="border-radius:16px;padding:14px 16px;background:' + C.redSoft + ';border:1px solid ' + C.red + '"><div style="font-size:12.5px;font-weight:600;color:' + C.red + '">ARMANDO</div><div class="mono" style="font-size:34px;font-weight:800">' + rojas.length + '</div><div style="font-size:12px;color:var(--mut)">Recogidos por ti hoy: ' + mios + '</div></div></div>';
		if (!S.bodega.jornadaActiva) c += '<div style="margin-top:10px;font-size:12.5px;color:var(--mut);padding:10px 12px;border:1px solid var(--line);border-radius:12px;background:var(--panel)">La jornada no está iniciada. Igual puedes recoger lo que quedó listo.</div>';
		c += '<div style="display:flex;gap:8px;margin-top:14px;align-items:center"><div class="seg" style="flex:1">' + ['todas', 'A', 'B'].map(function (f) {
			return '<button data-filtro="' + f + '" class="' + (ui.filtro === f ? 'on' : '') + '" style="flex:1;justify-content:center;padding:9px 8px">' + (f === 'todas' ? 'Todas' : 'Sector ' + f) + '</button>';
		}).join('') + '</div><button class="btn sm" data-p="pantalla" title="Mantener la pantalla encendida" style="min-height:40px">' + (ui.despierta ? '☀️ Pantalla fija' : '🌙 Pantalla') + '</button></div>';
		if (!verdes.length && !rojas.length) c += K.vacio('✅', 'No hay pallets por recoger', 'Cuando una familia termine, aparecerá aquí en verde y sonará la alerta.');
		c += '<div style="display:grid;gap:10px;margin-top:14px;grid-template-columns:repeat(auto-fill,minmax(280px,1fr))">' +
			verdes.map(function (f) {
				return '<button data-abrir="' + esc(f.code) + '" style="text-align:left;border:2px solid ' + C.green + ';background:' + C.greenSoft + ';border-radius:16px;padding:14px;font:inherit;color:var(--tx);cursor:pointer;box-shadow:var(--shadow)">' +
					'<div style="display:flex;align-items:center;gap:8px"><span style="width:14px;height:14px;border-radius:99px;background:' + C.green + ';box-shadow:0 0 0 4px color-mix(in srgb,' + C.green + ' 25%,transparent)"></span><b style="font-size:17px;flex:1">' + esc(f.name) + '</b><span style="font-size:11px;font-weight:800;color:' + C.green + '">LISTA</span></div>' +
					'<div style="font-size:13px;margin-top:6px"><b>' + f.porRecoger.length + '</b> pallet' + (f.porRecoger.length === 1 ? '' : 's') + ' por recoger · Sector ' + f.sector + '</div>' +
					'<div style="font-size:12px;color:var(--mut);margin-top:2px">Lista ' + K.fmtHace(f.listaDesde, IDG.ahora()) + '</div>' +
					'<div style="margin-top:10px;padding:11px 12px;border-radius:12px;background:' + C.green + ';color:#fff;font-weight:800;text-align:center;font-size:15px">Recoger</div></button>';
			}).join('') +
			rojas.map(function (f) {
				return '<button data-abrir="' + esc(f.code) + '" style="text-align:left;border:1px solid color-mix(in srgb,' + C.red + ' 45%,var(--line));background:var(--panel);border-radius:16px;padding:14px;font:inherit;color:var(--tx);cursor:pointer">' +
					'<div style="display:flex;align-items:center;gap:8px"><span style="width:12px;height:12px;border-radius:99px;background:' + C.red + '"></span><b style="font-size:16px;flex:1">' + esc(f.name) + '</b><span style="font-size:11px;font-weight:800;color:' + C.red + '">ARMANDO</span></div>' +
					'<div style="font-size:12.5px;color:var(--mut);margin:6px 0 8px">' + f.enCola + ' en cola · ' + f.enCurso + ' en curso · ' + f.armados + '/' + f.total + ' pallets armados</div>' + K.bar(f.total ? f.armados / f.total : 0, C.red) + '</button>';
			}).join('') + '</div>';
		if (vacias.length) {
			c += '<button class="btn ghost sm" data-p="vacias" style="margin-top:16px">' + (ui.verVacias ? '▾' : '▸') + ' ' + vacias.length + ' familia(s) sin pallets pendientes</button>';
			if (ui.verVacias) c += '<div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px">' + vacias.map(function (f) { return '<span style="font-size:12px;padding:5px 10px;border-radius:99px;border:1px solid var(--line);background:var(--panel);color:var(--mut)">' + esc(f.name) + (f.recogidos ? ' · ' + f.recogidos + ' recogidos' : '') + '</span>'; }).join('') + '</div>';
		}
		var abierta = ui.abierta ? fams.find(function (f) { return f.code === ui.abierta; }) : null;
		var extra = '<button class="iconbtn" data-p="' + (ui.sonido ? 'silenciar' : 'sonido') + '" aria-label="' + (ui.sonido ? 'Silenciar alertas' : 'Activar sonido de alertas') + '" style="color:' + (ui.sonido ? C.green : 'var(--mut)') + ';font-size:16px">' + (ui.sonido ? '🔔' : '🔕') + '</button>';
		var scroll = window.scrollY;
		raiz.innerHTML = K.shell({ nombre: S.yo.name, color: S.yo.color, rol: 'Patinador', empresa: S.bodega.name, extra: extra, tabs: tabs(), tab: ui.tab, cuerpo: K.estilos + c }) + (abierta ? hoja(abierta) : '');
		window.scrollTo(0, scroll);
	}

	K.eventos(raiz, function () { ui.abierta = null; pintar(); }, pintar);
	raiz.addEventListener('click', function (ev) {
		var el = ev.target.closest('[data-p],[data-filtro],[data-abrir],[data-recoger],[data-tab]');
		if (!el) return;
		if (el.dataset.tab) { ui.tab = el.dataset.tab; ui.abierta = null; pintar(); window.scrollTo(0, 0); return; }
		if (el.dataset.filtro) { ui.filtro = el.dataset.filtro; pintar(); return; }
		if (el.dataset.abrir) { ui.abierta = el.dataset.abrir; pintar(); return; }
		if (el.dataset.recoger) { var f = recogida().find(function (x) { return x.code === el.dataset.recoger; }); if (f) recoger(f); return; }
		var p = el.dataset.p;
		if (p === 'sonido') activarSonido();
		else if (p === 'silenciar') silenciar();
		else if (p === 'pantalla') alternarPantalla();
		else if (p === 'vacias') { ui.verVacias = !ui.verVacias; pintar(); }
	});

	IDG.PisoOp.iniciar(raiz, CFG.rutas.operacion, pintar);
	pintar();
	IDG.vivo(S.bodega.id, refrescar, 15000);
})();
