/*
 * INDEGA nativo · señal y cambios sin señal del celular de piso (port de hooks/use-senal.ts y
 * components/senal/senal-ui.tsx; en el original Firestore guardaba solo lo hecho sin señal).
 *
 *  1. Sabe si HAY señal de verdad: navigator.onLine no basta (dice «en línea» con un wifi sin
 *     internet), así que además hace un ping corto a /indega/piso/ping (cada 20 s; cada 8 s sin señal).
 *  2. Lo que el armador marca sin señal (producto listo, incidencia, parte por capas) se guarda en
 *     el celular con la hora en que lo hizo y se envía solo, en orden, cuando vuelve la señal.
 *  3. Muestra «Sin señal», «Enviando…» y «✓ Todo enviado».
 *
 * Uso: IDG.Senal.iniciar({ ping, clave, alCambiar, alEnviar }); IDG.Senal.encolar(ruta, datos);
 * IDG.Senal.banner() devuelve el aviso para pintarlo arriba.
 */
(function () {
	'use strict';
	var IDG = window.IDG;
	var PING_OK = 20000, PING_SIN = 8000, TIMEOUT = 6000;
	var cfg = null, cola = [], enviando = false, timer = null, recuperando = false, esperas = [];
	var S = (IDG.Senal = { online: navigator.onLine, desde: navigator.onLine ? null : Date.now(), recuperadaAt: null, error: null });

	var guardarCola = function () { try { localStorage.setItem(cfg.clave, JSON.stringify(cola)); } catch (e) { /* lleno o bloqueado */ } };
	var leerCola = function () { try { return JSON.parse(localStorage.getItem(cfg.clave) || '[]') || []; } catch (e) { return []; } };
	var avisar = function () { if (cfg && cfg.alCambiar) cfg.alCambiar(); };

	function marcar(online) {
		if (online === S.online) return;
		S.online = online;
		if (!online) S.desde = Date.now();
		else { S.desde = null; S.recuperadaAt = Date.now(); if (cola.length) recuperando = true; enviar(); }
		programar(); avisar();
	}
	/** ¿Es un error de red (no una respuesta del servidor)? */
	S.esDeRed = function (e) { return !e || !e.status; };

	function ping() {
		var ctl = window.AbortController ? new AbortController() : null, t = setTimeout(function () { if (ctl) ctl.abort(); }, TIMEOUT);
		return fetch(cfg.ping, { cache: 'no-store', credentials: 'same-origin', headers: { Accept: 'application/json' }, signal: ctl ? ctl.signal : undefined })
			.then(function (r) { clearTimeout(t); if (r.status === 401 || r.status === 419) location.reload(); marcar(r.ok || r.status < 500); })
			.catch(function () { clearTimeout(t); marcar(false); });
	}
	function programar() { clearTimeout(timer); timer = setTimeout(function () { ping().then(programar); }, S.online ? PING_OK : PING_SIN); }

	/** Guarda un cambio para enviarlo cuando haya señal (con la hora en que se hizo). */
	/*
	 * Con señal también se usa esta cola (respuesta optimista, 12-dic-2026): el cambio ya se ve en
	 * pantalla y se envía en orden y de a uno; si el servidor lo rechaza, el armador ve el aviso y la
	 * pantalla vuelve al estado del servidor. Si se cae la señal en medio, queda guardado como antes.
	 */
	S.encolar = function (ruta, datos) {
		cola.push({ ruta: ruta, datos: Object.assign({ at: IDG.ahora() }, datos || {}), en: Date.now() });
		guardarCola(); avisar();
		// «Enviando…» solo si tarda (con buena señal se confirma antes y no parpadea).
		setTimeout(avisar, 2100);
	};
	S.pendientes = function () { return cola.length; };
	S.cola = function () { return cola.slice(); };
	/** Promesa que se cumple cuando no queda nada por enviar (para terminar o pausar después de marcar). */
	S.esperar = function () { return cola.length ? new Promise(function (ok) { esperas.push(ok); }) : Promise.resolve(); };

	/** Envía lo guardado, uno por uno y en orden. Si el servidor rechaza uno, se descarta y se avisa. */
	function enviar() {
		if (enviando || !cola.length || !S.online) return;
		enviando = true; avisar();
		var uno = function () {
			if (!cola.length) {
				enviando = false; avisar();
				var ok = esperas; esperas = []; ok.forEach(function (f) { f(); });
				// Lo que se guardó sin señal ya llegó: se trae el estado completo una vez.
				if (recuperando) { recuperando = false; S.recuperadaAt = Date.now(); if (cfg.alEnviar) cfg.alEnviar(); }
				return;
			}
			var x = cola[0];
			IDG.api(cfg.base + '/' + x.ruta, x.datos).then(function (r) { cola.shift(); guardarCola(); if (cfg.alResponder) cfg.alResponder(r, cola.length); uno(); }).catch(function (e) {
				if (S.esDeRed(e)) { enviando = false; recuperando = true; marcar(false); avisar(); return; }
				// El servidor no lo aceptó (ya estaba marcado, el marbete se cerró…): se descarta.
				cola.shift(); guardarCola();
				if (cfg.alRechazar) cfg.alRechazar(e, x);
				else S.error = (S.error ? S.error + '\n' : '') + (e.message || 'Un cambio no se pudo guardar');
				uno();
			});
		};
		uno();
	}
	S.enviar = enviar;
	S.enviando = function () { return enviando; };

	/** Aviso para la parte de arriba de la pantalla. */
	S.banner = function () {
		var n = cola.length, caja = function (borde, ico, t, d) { return '<div class="push-activar" style="margin:10px 16px 0;border-color:' + borde + '"><span style="font-size:18px">' + ico + '</span><span><b>' + t + '</b><br><span style="color:var(--mut)">' + d + '</span></span></div>'; };
		if (!S.online) {
			var min = Math.max(0, Math.round((Date.now() - (S.desde || Date.now())) / 60000));
			return caja('var(--s-not)', '📵', 'Sin señal' + (min ? ' hace ' + min + ' min' : ''), (n ? n + ' cambio' + (n === 1 ? '' : 's') + ' guardado' + (n === 1 ? '' : 's') + ' en el celular: se envían solos cuando vuelva la señal. ' : '') + 'Puedes seguir marcando productos; el cronómetro sigue corriendo. Para tomar o terminar un marbete espera la señal.');
		}
		if (n && (recuperando || Date.now() - cola[0].en > 2000)) return caja('var(--accent)', '⏳', 'Enviando ' + n + ' cambio' + (n === 1 ? '' : 's') + '…', recuperando ? 'Lo que marcaste sin señal se está guardando.' : 'La señal está lenta: ya quedó marcado en tu pantalla y se está guardando.');
		if (S.error) return '<div class="push-activar" style="margin:10px 16px 0;border-color:var(--s-paused)" data-senal-error><span style="font-size:18px">⚠</span><span><b>Algunos cambios no se guardaron</b><br><span style="color:var(--mut);white-space:pre-line">' + IDG.esc(S.error) + '</span><br><button type="button" class="btn sm" style="margin-top:6px" data-senal-ok>Entendido</button></span></div>';
		if (S.recuperadaAt && Date.now() - S.recuperadaAt < 6000) return caja('var(--s-done)', '✓', 'Todo enviado', 'Volvió la señal y se guardó lo que marcaste.');
		return '';
	};
	S.limpiarError = function () { S.error = null; avisar(); };

	S.iniciar = function (c) {
		cfg = c; cola = leerCola();
		window.addEventListener('online', function () { ping(); });
		window.addEventListener('offline', function () { marcar(false); });
		document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') ping(); });
		programar();
		if (cola.length) recuperando = true;
		if (cola.length && S.online) enviar();
	};
})();
