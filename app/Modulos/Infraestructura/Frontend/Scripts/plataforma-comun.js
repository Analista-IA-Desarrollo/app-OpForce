/* Plataforma TI · utilidades comunes del inventario y los mantenimientos (JS plano, sin compilar). */
(function (w) {
	'use strict';
	var P = w.PTI = w.PTI || {};

	/* Crea un elemento: h('div', {class: 'x', text: 'hola', onclick: fn}, hijos...) */
	P.h = function (tag, at) {
		var el = document.createElement(tag), i, k;
		at = at || {};
		for (k in at) {
			if (!Object.prototype.hasOwnProperty.call(at, k) || at[k] === null || at[k] === undefined || at[k] === false) continue;
			if (k === 'text') el.textContent = at[k];
			else if (k === 'html') el.innerHTML = at[k];
			else if (k.indexOf('on') === 0 && typeof at[k] === 'function') el.addEventListener(k.slice(2), at[k]);
			else if (k === 'checked' || k === 'selected' || k === 'disabled' || k === 'value') el[k] = at[k];
			else el.setAttribute(k, at[k] === true ? '' : at[k]);
		}
		for (i = 2; i < arguments.length; i++) add(el, arguments[i]);
		return el;
	};
	function add(el, c) {
		if (c === null || c === undefined || c === false || c === '') return;
		if (Array.isArray(c)) { c.forEach(function (x) { add(el, x); }); return; }
		el.appendChild(c.nodeType ? c : document.createTextNode(String(c)));
	}
	P.add = add;

	P.fD = function (s) { s = String(s || ''); var m = s.match(/^(\d{4})-(\d{2})-(\d{2})/); return m ? m[3] + '/' + m[2] + '/' + m[1] : (s || '—'); };
	P.hhmm = function (min) { if (min === null || min === undefined || min === '') return ''; min = Math.round(Number(min)); return ('0' + Math.floor(min / 60)).slice(-2) + ':' + ('0' + (min % 60)).slice(-2); };
	P.min = function (t) { var m = String(t || '').match(/^(\d{1,2}):(\d{2})/); return m ? (+m[1]) * 60 + (+m[2]) : null; };
	P.num = function (n) { n = Number(n) || 0; return n.toLocaleString('es-CO', { maximumFractionDigits: 1 }); };
	P.pesos = function (n) { n = Number(n) || 0; return '$ ' + Math.round(n).toLocaleString('es-CO'); };
	P.millones = function (n) { n = Number(n) || 0; return n >= 1e6 ? '$ ' + (n / 1e6).toLocaleString('es-CO', { maximumFractionDigits: 1 }) + ' M' : P.pesos(n); };
	P.gb = function (n) { n = Number(n) || 0; return n >= 1000 ? (n / 1000).toLocaleString('es-CO', { maximumFractionDigits: 1 }) + ' TB' : Math.round(n) + ' GB'; };
	P.sinT = function (s) { return String(s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase(); };
	P.tag = function (t, cls) { return P.h('span', { class: 'pti-tag ' + (cls || ''), text: t }); };

	P.toast = function (msg, err) {
		var t = P.h('div', { class: 'pti-toast' + (err ? ' is-err' : ''), role: 'status', text: msg });
		document.body.appendChild(t);
		setTimeout(function () { t.remove(); }, err ? 6000 : 3500);
	};

	/* Diálogo nativo. Devuelve {el, close}. */
	P.modal = function (titulo, cuerpo, ancho) {
		var d = P.h('dialog', { class: 'pti-modal' + (ancho ? ' is-w' : '') }, P.h('div', { class: 'pti-modal__b' }, P.h('h3', { text: titulo }), cuerpo));
		document.body.appendChild(d);
		d.addEventListener('close', function () { d.remove(); });
		d.addEventListener('click', function (e) { if (e.target === d) d.close(); });
		if (d.showModal) d.showModal(); else d.setAttribute('open', '');
		return { el: d, close: function () { if (d.close) d.close(); else d.remove(); } };
	};

	P.csrf = function () { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.getAttribute('content') : ''; };

	/* POST/GET JSON. Los errores de validación (422) vuelven con su mensaje. */
	P.api = function (url, datos, metodo) {
		return fetch(url, {
			method: metodo || (datos === undefined ? 'GET' : 'POST'),
			headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': P.csrf(), 'X-Requested-With': 'XMLHttpRequest' },
			credentials: 'same-origin',
			body: datos === undefined ? undefined : JSON.stringify(datos)
		}).then(function (r) {
			return r.json().catch(function () { return {}; }).then(function (j) {
				if (r.ok) return j;
				var msg = j && j.errors ? Object.keys(j.errors).map(function (k) { return j.errors[k][0]; }).join(' ') : (j && j.message) || ('Error ' + r.status);
				throw new Error(msg);
			});
		});
	};
	P.falla = function (e) { P.toast(e && e.message ? e.message : String(e), true); };

	/* Código QR en SVG con la librería del proyecto (public/assets/scripts/qrcode, window.QRCode.create). */
	P.qrSvg = function (texto, lado) {
		if (!w.QRCode || !w.QRCode.create) return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><text x="0" y="6" font-size="2">QR</text></svg>';
		var q = w.QRCode.create(texto, { errorCorrectionLevel: 'M' }), n = q.modules.size, d = q.modules.data, quiet = 2, t = n + quiet * 2, p = '';
		for (var r = 0; r < n; r++) for (var c = 0; c < n; c++) if (d[r * n + c]) p += 'M' + (c + quiet) + ' ' + (r + quiet) + 'h1v1h-1z';
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + t + ' ' + t + '" width="' + (lado || 200) + '" height="' + (lado || 200) + '" shape-rendering="crispEdges"><rect width="' + t + '" height="' + t + '" fill="#fff"/><path d="' + p + '" fill="#000"/></svg>';
	};
	P.descargar = function (nombre, blob) {
		var a = P.h('a', { href: URL.createObjectURL(blob), download: nombre });
		document.body.appendChild(a); a.click(); setTimeout(function () { a.remove(); }, 500);
	};

	/* Pinta los QR de los elementos [data-qr] (ficha, página del QR y etiquetas). */
	P.pintarQr = function (raiz) {
		(raiz || document).querySelectorAll('[data-qr]').forEach(function (el) { el.innerHTML = P.qrSvg(el.getAttribute('data-qr'), Number(el.getAttribute('data-lado')) || 200); });
	};
	document.addEventListener('DOMContentLoaded', function () { P.pintarQr(); });
})(window);
