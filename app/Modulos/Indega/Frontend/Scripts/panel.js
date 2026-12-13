/*
 * INDEGA nativo · panel (dentro de OpForce). Guarda el estado del turno, lo vuelve a pedir cuando
 * llega un cambio por Reverb (o cada pocos segundos) y avisa a la vista del módulo para que repinte.
 */
(function () {
	'use strict';
	var IDG = window.IDG, CFG = window.IDG_CFG;
	var raiz = document.getElementById('idg');
	IDG.tema(raiz, false);

	var oyentes = [];
	var P = (IDG.panel = {
		cfg: CFG,
		estado: CFG.estado,
		raiz: raiz,
		vista: document.getElementById('idg-vista'),
		/** Registra la función que pinta el módulo; se llama con cada estado nuevo. */
		pintar: function (fn) { oyentes.push(fn); fn(P.estado); },
		refrescar: function () {
			return IDG.api(CFG.rutas.estado).then(function (e) {
				IDG.desfase = e.ahora - Date.now();
				P.estado = e;
				oyentes.forEach(function (fn) { try { fn(e); } catch (err) { console.error(err); } });
				return e;
			}).catch(function (err) { console.warn('INDEGA estado:', err.message); });
		},
		/** Ejecuta una acción del panel (POST/PUT/DELETE), avisa el resultado y refresca. */
		accion: function (ruta, datos, metodo) {
			return IDG.api(CFG.rutas.base + '/' + ruta, datos || {}, metodo || 'POST').then(function (r) {
				if (r && r.mensaje) IDG.toast(r.mensaje, 'ok');
				P.refrescar();
				return r;
			}).catch(function (e) { IDG.toast(e.message, 'error'); throw e; });
		},
		// ─── Ayudas de lectura del estado ──────────────────────────────────
		familia: function (id) { return (P.estado.familias || []).find(function (f) { return f.id === id; }); },
		persona: function (id) { return (P.estado.personal || []).find(function (p) { return p.id === id; }); },
		armadores: function () { return (P.estado.personal || []).filter(function (p) { return !p.rol || p.rol === 'armador'; }); },
		/** Panel con el encabezado del original (Panel title/hint/action). */
		caja: function (titulo, cuerpo, hint, accion) {
			return '<div class="panel"><div class="panel-h"><h3>' + titulo + '</h3><div style="display:flex;align-items:center;gap:10px">' +
				(hint ? '<span class="hint">' + hint + '</span>' : '') + (accion || '') + '</div></div>' + cuerpo + '</div>';
		},
	});

	// Si el usuario no puede operar, se ocultan los botones de acción (data-op).
	if (!CFG.puedeOperar) raiz.classList.add('idg-solo-ver');

	IDG.vivo(CFG.bodega, function () { P.refrescar(); });
})();
