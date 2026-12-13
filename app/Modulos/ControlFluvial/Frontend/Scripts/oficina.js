/* =====================================================================
   Control Fluvial · oficina — utilidades comunes de las pantallas
   (zonas, pendientes, rutas). Sin dependencias; usa toastr si está.
     CFO.api(metodo, url, cuerpo|FormData) → Promise(json)   (CSRF, errores 422 en español)
     CFO.aviso(texto, tipo)    CFO.esc(s)   CFO.datos()  (JSON incrustado #cf-datos)
     CFO.dlg(id).abrir()/cerrar()   CFO.metros(n)   CFO.ls(k[, v])
   ===================================================================== */
(function () {
	'use strict';
	var CFO = window.CFO = window.CFO || {};

	CFO.esc = function (s) {
		return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
	};
	CFO.ls = function (k, v) {
		try {
			if (arguments.length > 1) { localStorage.setItem('cf.' + k, v); return v; }
			return localStorage.getItem('cf.' + k);
		} catch (e) { return null; }
	};
	CFO.metros = function (n) { n = Math.round(Number(n || 0)); return n >= 1000 ? (n / 1000).toLocaleString('es-CO', { maximumFractionDigits: 1 }) + ' km' : n.toLocaleString('es-CO') + ' m'; };
	CFO.csrf = function () { var m = document.querySelector('meta[name="csrf-token"]'); return (m && m.content) || ''; };

	CFO.datos = function () {
		var el = document.getElementById('cf-datos');
		if (!el) return null;
		if (!el._cf) { try { el._cf = JSON.parse(el.textContent); } catch (e) { el._cf = null; } }
		return el._cf;
	};

	CFO.aviso = function (texto, tipo) {
		tipo = tipo || 'success';
		if (window.toastr && toastr[tipo]) { toastr[tipo](texto); return; }
		var d = document.createElement('div');
		d.className = 'cfo-toast cfo-toast--' + tipo; d.setAttribute('role', 'status'); d.textContent = texto;
		document.body.appendChild(d);
		setTimeout(function () { d.classList.add('is-out'); setTimeout(function () { d.remove(); }, 400); }, 3800);
	};

	CFO.api = function (metodo, url, cuerpo) {
		var o = { method: metodo, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': CFO.csrf() } };
		if (cuerpo instanceof FormData) o.body = cuerpo;
		else if (cuerpo !== undefined) { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(cuerpo); }
		return fetch(url, o).then(function (r) {
			return r.text().then(function (t) {
				var j = null;
				try { j = t ? JSON.parse(t) : {}; } catch (e) { j = null; }
				if (r.ok) return j || {};
				var msg = 'No se pudo completar. Intenta de nuevo.';
				if (r.status === 419) msg = 'La sesión venció: recarga la página.';
				else if (r.status === 403) msg = 'No tienes permiso para esta acción.';
				else if (j && j.errors) msg = Object.keys(j.errors).map(function (k) { return j.errors[k][0]; }).join(' ');
				else if (j && j.message) msg = j.message;
				var err = new Error(msg); err.status = r.status; err.datos = j;
				throw err;
			});
		});
	};

	/** <dialog> con respaldo para navegadores viejos. */
	CFO.dlg = function (id) {
		var d = typeof id === 'string' ? document.getElementById(id) : id;
		return {
			el: d,
			abrir: function () { if (d.showModal) d.showModal(); else d.setAttribute('open', ''); var f = d.querySelector('[autofocus]'); if (f) f.focus(); },
			cerrar: function () { if (d.close) d.close(); else d.removeAttribute('open'); }
		};
	};
	document.addEventListener('click', function (e) {
		var b = e.target.closest && e.target.closest('[data-cfo-cerrar]');
		if (b) { var d = b.closest('dialog'); if (d) CFO.dlg(d).cerrar(); }
	});

	/** Botón ocupado mientras corre una promesa. */
	CFO.ocupado = function (btn, promesa) {
		if (!btn) return promesa;
		btn.disabled = true; btn.classList.add('is-busy');
		return promesa.then(function (x) { btn.disabled = false; btn.classList.remove('is-busy'); return x; },
			function (e) { btn.disabled = false; btn.classList.remove('is-busy'); throw e; });
	};

	CFO.etiquetaEstado = function (estado) {
		var t = { BORRADOR: 'Borrador', PENDIENTE: 'Por aprobar', ACTIVA: 'Activa', INACTIVA: 'Inactiva' }[estado] || estado;
		return '<span class="cfo-estado cfo-estado--' + String(estado || '').toLowerCase() + '">' + CFO.esc(t) + '</span>';
	};
})();
