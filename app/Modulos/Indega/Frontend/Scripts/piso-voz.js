/*
 * INDEGA nativo · voz y avisos del armador en el celular (port de src/frontend/hooks/use-voz.ts y de
 * la parte «Avisos y voz» de app/(dashboard)/armador/page.tsx de la app Indega).
 *
 *  - Escuchar: botón del micrófono (o el botón del auricular) → Web Speech API de Chrome (es-CO, 4
 *    alternativas). Lo reconocido va a IDG.VozComandos.interpretar() y el armador lo ejecuta con las
 *    MISMAS funciones de los botones (piso-armador.js › «Voz»).
 *  - Hablar: speechSynthesis en español (voz es-CO/MX/US/419 si el celular la tiene), velocidad 1,05.
 *  - Botón del auricular: un audio en silencio en bucle para que el navegador entregue play/pausa/
 *    siguiente (MediaSession) y cada toque abre el micrófono.
 *  - Pantalla encendida (Screen Wake Lock) mientras hay un marbete en curso.
 *  - Avisos: sonido, vibración y lectura en voz alta («Aviso. …») si se activó.
 *  - App Android (fase 2, ver docs/modulos/indega-dia-completo.md › «Voz y avisos del armador»): si la
 *    página corre dentro de la app con el plugin nativo «SiamoVoz» (Capacitor), escuchar y hablar los
 *    hace lo nativo, que sigue funcionando con la pantalla apagada. Mismo contrato que la app Indega.
 *
 * Uso: IDG.Voz.iniciar({ clave, alComando(alternativas), alCambiar(), gramatica() });
 */
(function () {
	'use strict';
	var IDG = window.IDG, VC = IDG.VozComandos;
	var cfg = null, rec = null, vozEs = null, ultimaFrase = '', audioSilencio = null, bloqueo = null, quiereBloqueo = false;
	var PREF_DEF = { voz: false, auricular: false, leerAvisos: true, pantalla: true };
	var V = (IDG.Voz = { estado: 'inactivo', parcial: '', ultimo: '', error: null, prefs: Object.assign({}, PREF_DEF), conteo: { ok: 0, total: 0 } });

	// ─── App Android (Capacitor + plugin SiamoVoz) ───────────────────────────
	var nativo = function () {
		try {
			var C = window.Capacitor;
			return C && C.isNativePlatform && C.isNativePlatform() && C.getPlatform() === 'android' && C.Plugins && C.Plugins.SiamoVoz ? C.Plugins.SiamoVoz : null;
		} catch (e) { return null; }
	};
	var Ctor = function () { return window.SpeechRecognition || window.webkitSpeechRecognition || null; };
	V.nativa = function () { return !!nativo(); };
	V.soportada = function () { return V.nativa() || !!Ctor(); };
	V.hablaSoportada = function () { return V.nativa() || !!window.speechSynthesis; };

	var cambio = function () { pintarBoton(); if (cfg && cfg.alCambiar) cfg.alCambiar(); };
	var guardarPrefs = function () { try { localStorage.setItem(cfg.clave + 'voz', JSON.stringify(V.prefs)); } catch (e) { /* */ } };
	var hoy = function () { var d = new Date(); return d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate(); };

	// ─── Sonidos ─────────────────────────────────────────────────────────────
	function bip(frecuencia, dur) {
		try {
			var AC = window.AudioContext || window.webkitAudioContext; if (!AC) return;
			var c = new AC(), o = c.createOscillator(), g = c.createGain();
			o.frequency.value = frecuencia || 880; dur = dur || 0.12;
			g.gain.setValueAtTime(0.0001, c.currentTime); g.gain.exponentialRampToValueAtTime(0.25, c.currentTime + 0.01); g.gain.exponentialRampToValueAtTime(0.0001, c.currentTime + dur);
			o.connect(g).connect(c.destination); o.start(); o.stop(c.currentTime + dur + 0.02);
			setTimeout(function () { c.close().catch(function () { /* */ }); }, 400);
		} catch (e) { /* sin audio */ }
	}
	V.bip = bip;

	// ─── Hablar ──────────────────────────────────────────────────────────────
	function elegirVoz() {
		if (!window.speechSynthesis) return;
		var vs = window.speechSynthesis.getVoices() || [];
		vozEs = vs.find(function (x) { return /es[-_](CO|MX|US|419)/i.test(x.lang); }) || vs.find(function (x) { return /^es/i.test(x.lang); }) || null;
	}
	/** Dice el texto; `luego` se llama al terminar (p. ej. volver a escuchar tras una pregunta). */
	V.hablar = function (texto0, luego) {
		var texto = VC.paraVoz(texto0);
		ultimaFrase = texto;
		var N = nativo();
		if (N) { N.hablar({ texto: texto, escucharDespues: !!luego }).catch(function () { /* */ }); return; }
		if (!window.speechSynthesis) { if (luego) luego(); return; }
		try {
			window.speechSynthesis.cancel();
			var u = new SpeechSynthesisUtterance(texto);
			u.lang = (vozEs && vozEs.lang) || 'es-CO';
			if (vozEs) u.voice = vozEs;
			u.rate = 1.05;
			V.estado = 'hablando'; cambio();
			var fin = function () { if (V.estado === 'hablando') { V.estado = 'inactivo'; cambio(); } if (luego) luego(); };
			u.onend = fin; u.onerror = fin;
			window.speechSynthesis.speak(u);
		} catch (e) { V.estado = 'inactivo'; cambio(); if (luego) luego(); }
	};
	V.repetir = function () { if (ultimaFrase) V.hablar(ultimaFrase); };

	// ─── Escuchar ────────────────────────────────────────────────────────────
	V.escuchar = function () {
		var N = nativo();
		if (N) { N.escuchar().catch(function () { V.error = 'Activa la voz primero.'; cambio(); }); return; }
		var C = Ctor();
		if (!C) { V.error = 'Este navegador no reconoce voz. Usa Chrome en Android.'; cambio(); return; }
		try { if (rec) rec.abort(); } catch (e) { /* */ }
		try { if (window.speechSynthesis) window.speechSynthesis.cancel(); } catch (e) { /* */ }
		var r = new C(), entregado = false;
		r.lang = 'es-CO'; r.maxAlternatives = 4; r.interimResults = true; r.continuous = false;
		r.onresult = function (e) {
			var res = e.results[e.results.length - 1];
			if (!res) return;
			if (!res.isFinal) { V.parcial = (res[0] && res[0].transcript) || ''; pintarBoton(); return; }
			var alts = [];
			for (var i = 0; i < res.length; i++) alts.push(res[i].transcript);
			entregado = true; V.parcial = ''; V.ultimo = alts[0] || ''; V.estado = 'inactivo'; cambio();
			entregar(alts);
		};
		r.onerror = function (e) {
			V.estado = 'inactivo';
			if (e.error === 'not-allowed' || e.error === 'service-not-allowed') V.error = 'Da permiso de micrófono a la página para usar la voz.';
			else if (e.error === 'network') V.error = 'El reconocimiento de voz del navegador necesita internet.';
			else if (e.error !== 'aborted' && e.error !== 'no-speech') V.error = 'Error de voz: ' + e.error;
			cambio();
		};
		r.onend = function () { if (V.estado === 'escuchando') { V.estado = 'inactivo'; cambio(); } if (!entregado) entregar([]); };
		rec = r; V.error = null; V.parcial = '';
		bip();
		V.estado = 'escuchando'; cambio();
		try { r.start(); } catch (e) { V.estado = 'inactivo'; cambio(); }
	};
	function entregar(alts) { if (cfg && cfg.alComando) cfg.alComando(alts); }
	/** Para las pruebas sin micrófono: entrega lo «oído» como si viniera del reconocimiento. */
	V.simular = function (texto) { var alts = Array.isArray(texto) ? texto : [texto]; V.ultimo = alts[0] || ''; cambio(); entregar(alts); };

	/** Cuenta los intentos del día (entendidos / total), como el «Voz hoy» de la app Indega. */
	V.contar = function (ok) {
		var k = cfg.clave + 'voz-conteo', c;
		try { c = JSON.parse(localStorage.getItem(k) || 'null'); } catch (e) { c = null; }
		if (!c || c.dia !== hoy()) c = { dia: hoy(), ok: 0, total: 0 };
		c.total++; if (ok) c.ok++;
		V.conteo = c;
		try { localStorage.setItem(k, JSON.stringify(c)); } catch (e) { /* */ }
	};

	// ─── Botón del auricular (MediaSession) ──────────────────────────────────
	/** 1 s de silencio (WAV) para que el navegador entregue el botón del auricular a la página. */
	function silencioWav() {
		var n = 8000, buf = new ArrayBuffer(44 + n), v = new DataView(buf);
		var w = function (o, s) { s.split('').forEach(function (ch, i) { v.setUint8(o + i, ch.charCodeAt(0)); }); };
		w(0, 'RIFF'); v.setUint32(4, 36 + n, true); w(8, 'WAVE'); w(12, 'fmt ');
		v.setUint32(16, 16, true); v.setUint16(20, 1, true); v.setUint16(22, 1, true); v.setUint32(24, 8000, true); v.setUint32(28, 8000, true); v.setUint16(32, 1, true); v.setUint16(34, 8, true);
		w(36, 'data'); v.setUint32(40, n, true);
		for (var i = 0; i < n; i++) v.setUint8(44 + i, 128);
		var bin = '', b = new Uint8Array(buf);
		for (var j = 0; j < b.length; j++) bin += String.fromCharCode(b[j]);
		return 'data:audio/wav;base64,' + btoa(bin);
	}
	var ACCIONES = ['play', 'pause', 'nexttrack', 'previoustrack'];
	/** Se llama desde un toque (el navegador solo deja sonar audio después de un gesto). */
	function auricular(on) {
		if (V.nativa() || !('mediaSession' in navigator)) return;
		var ms = navigator.mediaSession;
		if (!on) {
			ACCIONES.forEach(function (a) { try { ms.setActionHandler(a, null); } catch (e) { /* */ } });
			if (audioSilencio) { audioSilencio.pause(); audioSilencio = null; }
			return;
		}
		if (!audioSilencio) { audioSilencio = new Audio(silencioWav()); audioSilencio.loop = true; audioSilencio.volume = 0.01; }
		audioSilencio.play().catch(function () { /* */ });
		try { ms.metadata = new window.MediaMetadata({ title: 'OpForce · voz activa', artist: 'Toca el botón del auricular y habla' }); } catch (e) { /* */ }
		var disparar = function () { V.escuchar(); if (audioSilencio) audioSilencio.play().catch(function () { /* */ }); };
		ACCIONES.forEach(function (a) { try { ms.setActionHandler(a, disparar); } catch (e) { /* no soportado */ } });
	}

	// ─── Pantalla encendida (Screen Wake Lock) ───────────────────────────────
	V.wakeLockSoportado = function () { return 'wakeLock' in navigator; };
	/** Pide (o suelta) que la pantalla no se apague. Se vuelve a pedir al volver a la app. */
	V.mantenerPantalla = function (activo) {
		quiereBloqueo = !!activo && V.prefs.pantalla;
		if (!V.wakeLockSoportado()) return;
		if (!quiereBloqueo) { if (bloqueo) { bloqueo.release().catch(function () { /* */ }); bloqueo = null; } return; }
		if (bloqueo || document.visibilityState !== 'visible') return;
		navigator.wakeLock.request('screen').then(function (b) {
			bloqueo = b;
			b.addEventListener('release', function () { bloqueo = null; });
		}).catch(function () { bloqueo = null; });
	};
	V.pantallaActiva = function () { return !!bloqueo; };

	// ─── Avisos (asignación, cambio de familia, bloqueo, productos agregados, prioridad) ──
	/** Sonido + vibración; y en voz alta si el armador lo activó («Aviso. …»). */
	V.aviso = function (texto, critico) {
		try { if (navigator.vibrate) navigator.vibrate(critico ? [400, 150, 400, 150, 800] : [250, 120, 250]); } catch (e) { /* */ }
		if (V.prefs.leerAvisos && texto && V.hablaSoportada()) V.hablar('Aviso. ' + texto);
	};

	// ─── Botón flotante del micrófono ─────────────────────────────────────────
	var caja = null;
	function pintarBoton() {
		if (!caja) return;
		var on = V.prefs.voz && V.soportada();
		caja.style.display = on ? '' : 'none';
		if (!on) return;
		var st = V.estado, color = st === 'escuchando' ? '#DC2626' : st === 'hablando' ? '#7C3AED' : 'var(--accent)';
		caja.innerHTML = (V.parcial || V.error ? '<div class="voz-burbuja" style="position:absolute;right:0;bottom:70px;max-width:260px;padding:8px 12px;border-radius:12px;background:var(--panel);border:1px solid ' + (V.error ? 'var(--s-not)' : 'var(--line)') + ';font-size:13px;color:' + (V.error ? 'var(--s-not)' : 'var(--tx)') + ';box-shadow:0 6px 18px rgba(0,0,0,.18)">' + IDG.esc(V.error || '«' + V.parcial + '»') + '</div>' : '') +
			'<button type="button" data-voz="escuchar" aria-label="' + (st === 'escuchando' ? 'Escuchando' : 'Hablarle al sistema') + '" style="width:60px;height:60px;border-radius:50%;border:none;background:' + color + ';color:#fff;font-size:26px;box-shadow:0 8px 22px rgba(0,0,0,.28);cursor:pointer;' + (st === 'escuchando' ? 'animation:vozLatido 1s infinite' : '') + '">' + (st === 'hablando' ? '🔊' : '🎤') + '</button>';
	}
	function crearBoton() {
		var st = document.createElement('style');
		st.textContent = '@keyframes vozLatido{0%,100%{transform:scale(1)}50%{transform:scale(1.08)}}';
		document.head.appendChild(st);
		caja = document.createElement('div');
		caja.id = 'voz-fab';
		caja.style.cssText = 'position:fixed;right:16px;bottom:84px;z-index:60;display:none';
		(document.getElementById('idg') || document.body).appendChild(caja);
		pintarBoton();
	}

	/** Sección «Avisos y voz» de la pestaña Yo. */
	V.htmlAjustes = function () {
		var fila = function (k, t, d, deshab) {
			return '<label style="display:flex;gap:10px;align-items:flex-start;padding:10px 14px;border-bottom:1px solid var(--line);' + (deshab ? 'opacity:.55' : '') + '"><input type="checkbox" data-voz-pref="' + k + '" ' + (V.prefs[k] ? 'checked' : '') + (deshab ? ' disabled' : '') + ' style="width:20px;height:20px;margin-top:2px"><span><b style="font-size:14px">' + t + '</b><br><span style="font-size:12.5px;color:var(--mut)">' + d + '</span></span></label>';
		};
		var sopor = V.soportada(), c = V.conteo;
		return '<div class="arm-yo-section"><h3>Avisos y voz</h3><div class="panel" style="padding:0;overflow:hidden">' +
			fila('voz', '🎤 Hablarle al sistema', sopor ? (V.nativa() ? 'Escucha y responde también con la pantalla apagada (app Android).' : 'Toca el micrófono y di, por ejemplo: «listo», «qué sigue», «cuánto llevo», «pausa baño», «ya terminé». Necesita internet y la pantalla encendida.') : 'Este celular o navegador no reconoce voz. Usa Chrome en Android.', !sopor) +
			(V.nativa() ? '' : fila('auricular', '🎧 Botón del auricular', 'Con la voz activa, el botón play/pausa del auricular Bluetooth abre el micrófono (no funciona con todos los auriculares).', !V.prefs.voz || !('mediaSession' in navigator))) +
			fila('leerAvisos', '🔔 Leer los avisos en voz alta', 'Cuando te asignan un marbete, te cambian de familia, bloquean tu marbete, agregan productos o un camión de tu cola pasa a CRÍTICO/URGENTE.', !V.hablaSoportada()) +
			fila('pantalla', '💡 Pantalla siempre encendida mientras armas', V.wakeLockSoportado() ? 'Mientras tengas un marbete en curso la pantalla no se apaga sola.' + (V.pantallaActiva() ? ' (activa ahora)' : '') : 'Este navegador no puede mantener la pantalla encendida.', !V.wakeLockSoportado()) +
			'<div style="display:flex;gap:8px;flex-wrap:wrap;padding:10px 14px"><button type="button" class="btn sm" data-voz="ayuda">🔊 ¿Qué puedo decir?</button><button type="button" class="btn sm" data-voz="probar">Probar la voz</button>' +
			(c.total ? '<span style="font-size:12.5px;color:var(--mut);align-self:center">Hoy: ' + c.ok + ' de ' + c.total + ' entendidos</span>' : '') + '</div>' +
			(V.ultimo ? '<div style="padding:0 14px 10px;font-size:12px;color:var(--faint)">Último que oí: «' + IDG.esc(V.ultimo) + '»</div>' : '') +
			'</div></div>';
	};

	function aplicarPrefs(gesto) {
		var N = nativo();
		if (N) {
			if (V.prefs.voz) N.iniciar({ gramatica: (cfg.gramatica && cfg.gramatica()) || [], palabraClave: true, auricular: true }).catch(function (e) { V.error = /micr/i.test(String(e && e.message)) ? 'Da permiso de micrófono a la app para usar la voz.' : 'No se pudo encender la voz.'; cambio(); });
			else N.detener().catch(function () { /* */ });
			if (N.preferencias) N.preferencias({ leerAvisos: !!V.prefs.leerAvisos }).catch(function () { /* */ });
		} else if (gesto) auricular(V.prefs.voz && V.prefs.auricular);
		V.mantenerPantalla(quiereBloqueo || (cfg.enCurso && cfg.enCurso()));
		cambio();
	}

	document.addEventListener('click', function (ev) {
		var el = ev.target.closest && ev.target.closest('[data-voz]');
		if (el) {
			var a = el.dataset.voz;
			// Cada toque es un gesto: se aprovecha para (re)activar el audio del auricular.
			if (V.prefs.voz && V.prefs.auricular) auricular(true);
			if (a === 'escuchar') { if (V.estado === 'escuchando') { try { rec && rec.abort(); } catch (e) { /* */ } V.estado = 'inactivo'; cambio(); } else V.escuchar(); }
			if (a === 'ayuda') V.hablar(VC.FRASES.ayuda);
			if (a === 'probar') V.hablar('Hola. Así te voy a hablar mientras armas.');
		}
	});
	document.addEventListener('change', function (ev) {
		var el = ev.target;
		if (!el.dataset || !el.dataset.vozPref) return;
		V.prefs[el.dataset.vozPref] = !!el.checked;
		guardarPrefs();
		aplicarPrefs(true);
	});
	document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible' && quiereBloqueo) V.mantenerPantalla(true); });

	V.iniciar = function (c) {
		cfg = c;
		try { Object.assign(V.prefs, JSON.parse(localStorage.getItem(cfg.clave + 'voz') || '{}')); } catch (e) { /* */ }
		try { var k = JSON.parse(localStorage.getItem(cfg.clave + 'voz-conteo') || 'null'); if (k && k.dia === hoy()) V.conteo = k; } catch (e) { /* */ }
		elegirVoz();
		if (window.speechSynthesis && window.speechSynthesis.addEventListener) window.speechSynthesis.addEventListener('voiceschanged', elegirVoz);
		crearBoton();
		var N = nativo();
		if (N) {
			N.addListener('comando', function (d) { V.parcial = ''; V.ultimo = (d.alternativas || [])[0] || ''; cambio(); entregar(d.alternativas || []); });
			N.addListener('parcial', function (d) { V.parcial = d.texto || ''; pintarBoton(); });
			N.addListener('estado', function (d) {
				if (/^(motor-|error-google-)/.test(d.estado)) return;
				if (d.estado === 'escuchando') V.parcial = '';
				V.estado = d.estado === 'escuchando' ? 'escuchando' : d.estado === 'hablando' ? 'hablando' : 'inactivo';
				cambio();
			});
		}
		aplicarPrefs(false);
	};
})();
