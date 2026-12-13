/* =====================================================================
   OpForce · Administrativa · Mantenimiento — utilidades de pantalla
   Se incrusta en las vistas del módulo (partials/recursos). Sin dependencias
   (jQuery está disponible, pero aquí no se necesita).
     MT.ac(raiz, opciones)   Autocompletar con lista propia (equipos, repuestos)
     MT.equipo(raiz)         Selector de equipo: buscar por código, nombre o placa
     [data-mt-dlg]           Abre un <dialog> y llena sus campos con data-json
     [data-mt-tabs]          Pestañas (recuerda la última en el navegador)
     [data-mt-vista]         Vista tarjetas / tabla (recuerda en el navegador)
   ===================================================================== */
(function () {
	'use strict';
	var MT = window.MT = window.MT || {};
	var esc = MT.esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	MT.num = function (v, d) { v = Number(v || 0); return v.toLocaleString('es-CO', { minimumFractionDigits: d || 0, maximumFractionDigits: d == null ? (Math.abs(v % 1) > 0.001 ? 1 : 0) : d }); };
	MT.pesos = function (v) { return '$ ' + Math.round(Number(v || 0)).toLocaleString('es-CO'); };
	MT.guardar = function (k, v) { try { localStorage.setItem('mt-' + k, v); } catch (e) {} };
	MT.leer = function (k, d) { try { return localStorage.getItem('mt-' + k) || d; } catch (e) { return d; } };
	MT.csrf = function () { var m = document.querySelector('meta[name="csrf-token"]'); var i = document.querySelector('input[name="_token"]'); return (m && m.content) || (i && i.value) || ''; };
	MT.get = function (url, params) {
		var q = params ? '?' + new URLSearchParams(params).toString() : '';
		return fetch(url + q, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); });
	};

	/** Autocompletar genérico. o = {url, params(fn), render(item) → html, pick(item), min, extra(q) → items locales} */
	MT.ac = function (raiz, o) {
		var input = raiz.querySelector('input[type=search], input[type=text]');
		var lista = raiz.querySelector('.mt-ac__list');
		if (!lista) { lista = document.createElement('div'); lista.className = 'mt-ac__list'; raiz.appendChild(lista); }
		var items = [], hl = -1, t = null, ultima = null;
		function cerrar() { raiz.classList.remove('is-open'); hl = -1; }
		function pintar() {
			if (!items.length) { lista.innerHTML = '<div class="mt-ac__none">' + esc(o.vacio || 'Sin resultados') + '</div>'; return; }
			lista.innerHTML = items.map(function (it, i) { return '<button type="button" class="mt-ac__item' + (i === hl ? ' is-hl' : '') + '" data-i="' + i + '">' + o.render(it) + '</button>'; }).join('');
		}
		function buscar() {
			var q = input.value.trim();
			if (q.length < (o.min == null ? 1 : o.min)) { cerrar(); return; }
			ultima = q;
			var locales = o.extra ? o.extra(q) : [];
			if (!o.url) { items = locales; hl = items.length ? 0 : -1; pintar(); raiz.classList.add('is-open'); return; }
			MT.get(o.url, Object.assign({ q: q }, o.params ? o.params() : {})).then(function (r) {
				if (ultima !== q) return;
				items = locales.concat(r.items || r || []); hl = items.length ? 0 : -1; pintar(); raiz.classList.add('is-open');
			}).catch(function () { items = locales; pintar(); raiz.classList.add('is-open'); });
		}
		function elegir(i) { var it = items[i]; if (!it) return; cerrar(); o.pick(it, input); }
		input.setAttribute('autocomplete', 'off');
		input.addEventListener('input', function () { clearTimeout(t); t = setTimeout(buscar, 180); });
		input.addEventListener('focus', function () { if (input.value.trim().length >= (o.min == null ? 1 : o.min)) buscar(); else if (o.alAbrir) { o.alAbrir(function (its) { items = its; hl = -1; pintar(); raiz.classList.add('is-open'); }); } });
		input.addEventListener('keydown', function (e) {
			if (!raiz.classList.contains('is-open')) return;
			if (e.key === 'ArrowDown') { hl = Math.min(items.length - 1, hl + 1); pintar(); e.preventDefault(); }
			else if (e.key === 'ArrowUp') { hl = Math.max(0, hl - 1); pintar(); e.preventDefault(); }
			else if (e.key === 'Enter') { if (hl >= 0) { elegir(hl); e.preventDefault(); } }
			else if (e.key === 'Escape') { cerrar(); }
		});
		lista.addEventListener('mousedown', function (e) { var b = e.target.closest('[data-i]'); if (b) { e.preventDefault(); elegir(+b.dataset.i); } });
		document.addEventListener('click', function (e) { if (!raiz.contains(e.target)) cerrar(); });
		return { buscar: buscar, cerrar: cerrar };
	};

	/** Selector de equipo: <div class="mt-ac" data-mt-equipo data-url="…" data-name="ACFI_ID" [data-medidor-en="#id"]> */
	MT.equipo = function (raiz) {
		var hidden = raiz.querySelector('input[type=hidden]');
		var input = raiz.querySelector('input[type=search]');
		var sel = raiz.querySelector('.mt-sel');
		function mostrar(it) {
			hidden.value = it.id;
			if (!sel) { sel = document.createElement('div'); sel.className = 'mt-sel'; raiz.appendChild(sel); }
			sel.innerHTML = '<i class="' + esc(it.icono || 'fas fa-gear') + '"></i><div><b>' + esc(it.codigo) + ' · ' + esc(it.nombre) + '</b><small>' + esc(it.sub || '') + '</small></div><button type="button" class="mt-iconbtn" title="Cambiar"><i class="fas fa-xmark"></i></button>';
			sel.hidden = false; input.hidden = true;
			sel.querySelector('button').addEventListener('click', function () { hidden.value = ''; sel.hidden = true; input.hidden = false; input.value = ''; input.focus(); raiz.dispatchEvent(new CustomEvent('mt:equipo', { detail: null, bubbles: true })); });
			raiz.dispatchEvent(new CustomEvent('mt:equipo', { detail: it, bubbles: true }));
		}
		MT.ac(raiz, {
			url: raiz.dataset.url, min: 1, vacio: 'Ningún equipo con ese código, nombre o placa',
			params: function () { return raiz.dataset.medidor ? { medidor: 1 } : {}; },
			render: function (it) { return '<i class="' + esc(it.icono || 'fas fa-gear') + '"></i><span><b>' + esc(it.codigo) + '</b> ' + esc(it.nombre) + '<small>' + esc(it.sub || '') + '</small></span><em>' + esc(it.lectura || '') + '</em>'; },
			pick: mostrar,
		});
		if (raiz.dataset.inicial) { try { mostrar(JSON.parse(raiz.dataset.inicial)); } catch (e) {} }
		return { mostrar: mostrar };
	};

	function iniciar() {
		document.querySelectorAll('[data-mt-equipo]').forEach(function (r) { if (!r._mt) { r._mt = MT.equipo(r); } });

		// Diálogos: <button data-mt-dlg="dlgId" data-json='{"campo":"valor"}' data-action="url">
		document.addEventListener('click', function (e) {
			var b = e.target.closest('[data-mt-dlg]'); if (!b) return;
			var d = document.getElementById(b.dataset.mtDlg); if (!d) return;
			e.preventDefault();
			var f = d.querySelector('form');
			if (f && b.dataset.action) f.action = b.dataset.action;
			if (f) {
				var m = f.querySelector('input[name=_method]');
				if (m) m.value = b.dataset.method || m.dataset.default || 'POST';
				var datos = {}; try { datos = JSON.parse(b.dataset.json || '{}'); } catch (x) {}
				if (b.dataset.reset !== undefined) f.reset();
				Object.keys(datos).forEach(function (k) {
					var el = f.elements[k]; if (!el) return;
					var v = datos[k];
					if (typeof RadioNodeList !== 'undefined' && el instanceof RadioNodeList) {
						var cb = [].filter.call(el, function (x) { return x.type === 'checkbox'; })[0];
						if (cb) cb.checked = !!v && v !== '0'; else el.value = v == null ? '' : v;
						return;
					}
					if (el.type === 'checkbox') el.checked = !!v && v !== '0';
					else if (Array.isArray(v)) el.value = v.map(function (x) { return typeof x === 'object' ? [x.descripcion, x.cantidad, x.unidad].filter(function (y) { return y !== null && y !== undefined && y !== ''; }).join(' | ') : x; }).join('\n');
					else el.value = v == null ? '' : v;
				});
				var t = d.querySelector('[data-mt-dlg-titulo]'); if (t && b.dataset.titulo) t.textContent = b.dataset.titulo;
			}
			if (typeof d.showModal === 'function') d.showModal(); else d.setAttribute('open', '');
			var foco = d.querySelector('input:not([type=hidden]), select, textarea'); if (foco) setTimeout(function () { foco.focus(); }, 30);
		});
		document.addEventListener('click', function (e) { var c = e.target.closest('[data-mt-cerrar]'); if (c) { var d = c.closest('dialog'); if (d) d.close(); } });

		// Pestañas
		document.querySelectorAll('[data-mt-tabs]').forEach(function (bar) {
			var clave = 'tab-' + bar.dataset.mtTabs;
			function ir(id) {
				var ok = false;
				bar.querySelectorAll('button[data-tab]').forEach(function (b) { var on = b.dataset.tab === id; ok = ok || on; b.classList.toggle('is-active', on); });
				if (!ok) return false;
				document.querySelectorAll('.mt-tab[data-tab-de="' + bar.dataset.mtTabs + '"]').forEach(function (p) { p.classList.toggle('is-active', p.id === id); });
				MT.guardar(clave, id);
				document.dispatchEvent(new CustomEvent('mt:tab', { detail: id }));
				return true;
			}
			bar.addEventListener('click', function (e) { var b = e.target.closest('button[data-tab]'); if (b) ir(b.dataset.tab); });
			if (!ir((location.hash || '').slice(1))) { if (!ir(MT.leer(clave, ''))) { var p = bar.querySelector('button[data-tab]'); if (p) ir(p.dataset.tab); } }
		});

		// Vista tarjetas / tabla
		document.querySelectorAll('[data-mt-vista]').forEach(function (grp) {
			var lista = document.querySelector(grp.dataset.mtVista);
			function set(v) { if (lista) lista.classList.toggle('is-table', v === 'tabla'); grp.querySelectorAll('button').forEach(function (b) { b.classList.toggle('is-active', b.dataset.v === v); }); MT.guardar('vista', v); }
			grp.addEventListener('click', function (e) { var b = e.target.closest('button[data-v]'); if (b) set(b.dataset.v); });
			set(MT.leer('vista', 'tarjetas'));
		});

		// Formularios que no deben enviarse dos veces
		document.querySelectorAll('form[data-mt-once]').forEach(function (f) {
			f.addEventListener('submit', function () { setTimeout(function () { f.querySelectorAll('button[type=submit]').forEach(function (b) { b.disabled = true; }); }, 0); });
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar); else iniciar();
})();
