/*
 * EcoGestion · Tablas vivas
 * Mejora TODAS las tablas de la plataforma sin tocar cada pantalla:
 *  - Editar, crear y ver en un panel lateral (sin salir de la tabla). Al guardar,
 *    el panel se cierra, la tabla se actualiza y la fila cambiada se resalta.
 *  - Doble clic en una fila = editarla (o verla si no se puede editar).
 *  - Vista de tabla o de tarjetas, y densidad cómoda o compacta (se recuerda por pantalla).
 *  - Botón de actualizar, contador de registros y atajo "/" para buscar.
 */
(function () {
	'use strict';
	var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
	var LS = {
		get: function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } },
		set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* sin almacenamiento */ } }
	};
	var EN_PANEL = window.name === 'eg-panel';
	if (EN_PANEL) return; // dentro del panel no se anidan paneles

	/* ---------- Panel lateral ---------- */
	var panel, frame, titulo, abrirFuera, tablaActiva, urlInicial, idActivo, cargas = 0;

	function crearPanel() {
		if (panel) return;
		panel = document.createElement('div');
		panel.className = 'eg-lateral';
		panel.hidden = true;
		panel.innerHTML =
			'<div class="eg-lateral__scrim" data-cerrar></div>' +
			'<aside class="eg-lateral__panel" role="dialog" aria-modal="true" aria-label="Detalle">' +
			'<header class="eg-lateral__head"><span class="eg-lateral__ico"><i class="fas fa-pen-to-square"></i></span><strong data-titulo>Editar</strong>' +
			'<a class="eg-lateral__btn" data-fuera title="Abrir en página completa" target="_top"><i class="fas fa-up-right-and-down-left-from-center"></i></a>' +
			'<button type="button" class="eg-lateral__btn" data-cerrar title="Cerrar (Esc)"><i class="fas fa-xmark"></i></button></header>' +
			'<div class="eg-lateral__body"><div class="eg-lateral__cargando"><span></span></div><iframe name="eg-panel" title="Formulario"></iframe></div>' +
			'</aside>';
		document.body.appendChild(panel);
		frame = panel.querySelector('iframe');
		titulo = panel.querySelector('[data-titulo]');
		abrirFuera = panel.querySelector('[data-fuera]');
		panel.addEventListener('click', function (e) { if (e.target.closest('[data-cerrar]')) cerrar(); });
		frame.addEventListener('load', alCargar);
	}

	function tipoDe(href) {
		if (/\/create(\?|$)/.test(href)) return 'crear';
		if (/\/edit(\?|$)/.test(href)) return 'editar';
		return 'ver';
	}
	var TEXTOS = {
		crear: ['Nuevo registro', 'fas fa-plus'],
		editar: ['Editar', 'fas fa-pen-to-square'],
		ver: ['Detalle', 'fas fa-eye']
	};

	function abrir(href, tabla, id) {
		crearPanel();
		tablaActiva = tabla || null;
		idActivo = id || null;
		urlInicial = href;
		cargas = 0;
		var t = TEXTOS[tipoDe(href)];
		titulo.textContent = t[0] + (id ? ' · #' + id : '');
		panel.querySelector('.eg-lateral__ico i').className = t[1];
		abrirFuera.href = href;
		panel.classList.add('is-cargando');
		frame.src = href;
		panel.hidden = false;
		document.documentElement.classList.add('eg-lateral-abierto');
		requestAnimationFrame(function () { panel.classList.add('is-abierto'); });
	}

	function cerrar(recargar, aviso) {
		if (!panel || panel.hidden) return;
		panel.classList.remove('is-abierto');
		document.documentElement.classList.remove('eg-lateral-abierto');
		setTimeout(function () { panel.hidden = true; frame.src = 'about:blank'; }, 260);
		if (recargar) recargarTabla(aviso);
		else if (aviso) avisar(aviso);
	}

	function avisar(a) {
		if (a && a.msg && window.toastr) window.toastr[a.tipo === 'danger' ? 'error' : (a.tipo || 'success')](a.msg);
	}

	function recargarTabla(aviso) {
		var $ = window.jQuery;
		if (!$ || !$.fn.dataTable) return;
		var recarga = false;
		var tablas = tablaActiva ? [tablaActiva] : $$('table.dataTable');
		tablas.forEach(function (t) {
			if (!$.fn.dataTable.isDataTable(t)) return;
			var api = $(t).DataTable();
			var marcar = function () { resaltar(t, idActivo); };
			if (api.ajax && api.ajax.url && api.ajax.url()) {
				api.ajax.reload(marcar, false);
			} else {
				recarga = true;
			}
		});
		if (recarga) {
			// Tabla sin ajax: se recarga la página y el aviso se muestra al volver.
			try { sessionStorage.setItem('eg-tras-guardar', JSON.stringify({ aviso: aviso || null, id: idActivo, url: location.pathname })); } catch (e) { /* nada */ }
			window.location.reload();
		} else {
			avisar(aviso);
		}
	}
	function trasRecargar() {
		var d = null;
		try { d = JSON.parse(sessionStorage.getItem('eg-tras-guardar') || 'null'); sessionStorage.removeItem('eg-tras-guardar'); } catch (e) { /* nada */ }
		if (!d || d.url !== location.pathname) return;
		setTimeout(function () { avisar(d.aviso); $$('table.dataTable').forEach(function (t) { resaltar(t, d.id); }); }, 400);
	}

	function resaltar(tabla, id) {
		if (!id) return;
		$$('tbody tr', tabla).forEach(function (tr) {
			var celda = tr.querySelector('td');
			var txt = celda ? (celda.querySelector('input') ? celda.querySelector('input').value : celda.textContent.trim()) : '';
			var porEnlace = $$('a[name="edit"], a[name="show"]', tr).some(function (a) { return idDeUrl(a.href) === String(id); });
			if (txt === String(id) || porEnlace) {
				tr.classList.remove('eg-fila-ok');
				void tr.offsetWidth;
				tr.classList.add('eg-fila-ok');
				tr.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
			}
		});
	}

	function alCargar() {
		var doc;
		try { doc = frame.contentDocument; } catch (e) { return; }
		if (!doc || !frame.contentWindow || frame.contentWindow.location.href === 'about:blank') return;
		cargas++;
		panel.classList.remove('is-cargando');
		var url = frame.contentWindow.location.href;
		var alerta = doc.querySelector('.alert-flash');
		var mensaje = alerta ? alerta.textContent.replace(/×/g, '').replace(/\s+/g, ' ').trim() : '';
		var tipo = alerta ? (alerta.className.match(/alert-(success|danger|warning|info)/) || [])[1] : null;
		var sigueEnForm = /\/(create|edit)(\?|$)/.test(url) || doc.querySelector('.has-error, .invalid-feedback, .alert-danger');
		// Se guardó: la página del formulario redirigió a otra (lista o detalle).
		var aviso = mensaje ? { msg: mensaje, tipo: tipo } : null;
		if (cargas > 1 && !sigueEnForm && tipoDe(urlInicial) !== 'ver') {
			cerrar(true, aviso);
			return;
		}
		if (cargas > 1 && tipoDe(urlInicial) === 'ver' && !/\/(create|edit)(\?|$)/.test(url) && !/\/\d+(\?|$)/.test(url)) {
			cerrar(true, aviso);
			return;
		}
		var t = TEXTOS[tipoDe(url)];
		var h = doc.querySelector('#titulo');
		titulo.textContent = (h && h.textContent.trim()) || t[0];
		abrirFuera.href = url;
		// Enfocar el primer campo
		setTimeout(function () {
			var campo = doc.querySelector('form input:not([type=hidden]):not([readonly]):not([disabled]), form select, form textarea');
			if (campo && tipoDe(url) !== 'ver') try { campo.focus({ preventScroll: true }); } catch (e) { /* nada */ }
		}, 60);
		// Esc dentro del panel también cierra
		doc.addEventListener('keydown', function (e) { if (e.key === 'Escape') cerrar(); });
	}

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && panel && !panel.hidden) cerrar();
		if (e.key === '/' && !/input|textarea|select/i.test((e.target.tagName || '')) && !e.target.isContentEditable) {
			var s = document.querySelector('.dataTables_filter input');
			if (s) { e.preventDefault(); s.focus(); s.select(); }
		}
	});

	/* ---------- Abrir en el panel desde los botones de la tabla ---------- */
	var ENLACES = 'a[name="edit"], a[name="create"], a[name="show"]';
	function idDeFila(tr) {
		if (!tr) return null;
		var c = tr.querySelector('td');
		if (!c) return null;
		var inp = c.querySelector('input[type=checkbox]');
		var v = inp ? inp.value : c.textContent.trim();
		return /^\d+$/.test(v) ? v : null;
	}
	function idDeUrl(href) { var m = /\/(\d+)(?:\/edit)?\/?(?:\?|$)/.exec(href || ''); return m ? m[1] : null; }
	document.addEventListener('click', function (e) {
		if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
		var a = e.target.closest(ENLACES);
		if (!a || !a.href || a.target === '_blank' || a.getAttribute('href') === '#') return;
		if (a.closest('.eg-sin-panel') || document.body.classList.contains('eg-sin-panel')) return;
		var enTabla = a.closest('table.dataTable, .dataTables_wrapper');
		var arriba = a.closest('#btns-top');
		if (!enTabla && !(arriba && a.name === 'create' && document.querySelector('table.dataTable'))) return;
		e.preventDefault();
		var tabla = enTabla ? (a.closest('.dataTables_wrapper') || document).querySelector('table.dataTable') : document.querySelector('table.dataTable');
		abrir(a.href, tabla, a.name === 'create' ? null : (idDeFila(a.closest('tr')) || idDeUrl(a.href)));
	}, true);

	// Doble clic en la fila: editar (o ver)
	document.addEventListener('dblclick', function (e) {
		var tr = e.target.closest('table.dataTable tbody tr');
		if (!tr || e.target.closest('a, button, input, select, label')) return;
		var a = tr.querySelector('a[name="edit"]') || tr.querySelector('a[name="show"]');
		if (!a) return;
		window.getSelection && window.getSelection().removeAllRanges();
		abrir(a.href, tr.closest('table'), idDeFila(tr) || idDeUrl(a.href));
	});

	/* ---------- Barra de vista: tarjetas / tabla, densidad, actualizar ---------- */
	var clave = function (w) { return 'eg-tabla:' + location.pathname.replace(/\/\d+/g, '/n') + ':' + ($$('.dataTables_wrapper').indexOf(w)); };
	function etiquetar(w) {
		var heads = $$('.dataTables_scrollHead thead th, thead th', w).filter(function (th) { return th.offsetParent !== null || true; });
		var nombres = [];
		var thead = w.querySelector('.dataTables_scrollHead thead') || w.querySelector('thead');
		if (thead) $$('th', thead).forEach(function (th) { nombres.push((th.textContent || '').trim()); });
		$$('tbody tr', w).forEach(function (tr) {
			$$('td', tr).forEach(function (td, i) { if (nombres[i] && !td.hasAttribute('data-col')) td.setAttribute('data-col', nombres[i]); });
			$$('td', tr).forEach(function (td) { if (!td.title && !td.children.length && (td.textContent || '').trim().length > 28) td.title = td.textContent.trim(); });
			var c0 = tr.querySelector('td');
			if (c0 && /^\d+$/.test((c0.textContent || '').trim())) c0.setAttribute('data-num', '');
		});
		rolesTarjeta(w, nombres);
		return heads;
	}

	/* Vista de tarjetas: a cada celda se le asigna un papel (título, subtítulo, estado, id, dato, dato extra,
	   auditoría o acciones) según el nombre de su columna, para armar una tarjeta legible. */
	var RE = {
		id: /^(id|#|n[°ºo.]*|no\.?|consecutivo)$/i,
		meta: /creado|modificad|eliminad|actualizad|fecha\s*creaci|registrado por/i,
		estado: /^(estado|activo|activa|status|situaci[oó]n)$/i,
		titulo: /nombre|descrip|placa|embarcaci|ruta|raz[oó]n|asunto|t[ií]tulo|producto|cliente|proveedor|empleado|tercero|equipo|veh[ií]culo|solicitud|identificaci|usuario|bodega|grupo|cargo|planta|muelle|zona/i,
	};
	var MAX_CAMPOS = 6;
	function rolesTarjeta(w, nombres) {
		var filas = $$('tbody tr', w).filter(function (tr) { return !tr.querySelector('td.dataTables_empty'); });
		if (!filas.length) return;
		var n = filas[0].children.length, roles = new Array(n).fill('');
		var acc = -1;
		for (var i = n - 1; i >= 0; i--) {
			var td = filas[0].children[i];
			if (td.classList.contains('sui-actions') || (!(nombres[i] || '').trim() && td.querySelector('a, button'))) { acc = i; break; }
		}
		if (acc >= 0) roles[acc] = 'acc';
		nombres.forEach(function (h, i) {
			if (roles[i]) return;
			if (RE.id.test(h.trim()) || (i === 0 && filas.every(function (tr) { return /^\d+$/.test((tr.children[0] && tr.children[0].textContent || '').trim()); }))) roles[i] = 'id';
			else if (RE.meta.test(h)) roles[i] = 'meta';
			else if (RE.estado.test(h.trim())) roles[i] = 'est';
		});
		// De la auditoría solo se deja una en el pie (la fecha de creación); las demás van con los datos extra
		var metas = []; roles.forEach(function (r, i) { if (r === 'meta') metas.push(i); });
		var pie = metas.filter(function (i) { return /fecha.*cre|cread[oa] el/i.test(nombres[i]); })[0];
		if (pie === undefined) pie = metas[0];
		metas.forEach(function (i) { if (i !== pie) roles[i] = 'extra'; });
		var libres = []; for (var k = 0; k < n; k++) if (!roles[k] && (nombres[k] || '').trim()) libres.push(k);
		var tit = libres.filter(function (k) { return RE.titulo.test(nombres[k]); })[0];
		if (tit === undefined) tit = libres[0];
		if (tit !== undefined) { roles[tit] = 'tit'; libres.splice(libres.indexOf(tit), 1); }
		var sub = libres.filter(function (k) { return RE.titulo.test(nombres[k]); })[0];
		if (sub !== undefined) { roles[sub] = 'sub'; libres.splice(libres.indexOf(sub), 1); }
		libres.forEach(function (k, j) { roles[k] = j < MAX_CAMPOS ? 'campo' : 'extra'; });
		roles.forEach(function (r, i) { if (!r && i !== acc) roles[i] = 'oculta'; });
		var extras = roles.filter(function (r) { return r === 'extra'; }).length;
		filas.forEach(function (tr) {
			Array.prototype.forEach.call(tr.children, function (td, i) {
				td.classList.remove('eg-c-id', 'eg-c-tit', 'eg-c-sub', 'eg-c-est', 'eg-c-meta', 'eg-c-acc', 'eg-c-campo', 'eg-c-extra', 'eg-c-oculta');
				if (roles[i]) td.classList.add('eg-c-' + roles[i]);
				if (roles[i] === 'campo' || roles[i] === 'extra') td.classList.toggle('eg-c-vacio', !(td.textContent || '').trim() && !td.querySelector('img, i, svg'));
			});
			var a = acc >= 0 ? tr.children[acc] : null;
			var ya = a && a.querySelector('.eg-c-mas');
			if (a && extras && !ya) a.insertAdjacentHTML('afterbegin', '<button type="button" class="eg-c-mas" title="Ver todos los datos"><i class="fas fa-chevron-down"></i> <span>' + extras + ' más</span></button>');
		});
	}
	document.addEventListener('click', function (e) {
		var b = e.target.closest('.eg-c-mas'); if (!b) return;
		e.preventDefault(); e.stopPropagation();
		var tr = b.closest('tr'), on = tr.classList.toggle('is-abierta');
		b.querySelector('span').textContent = on ? 'Menos' : (tr.querySelectorAll('.eg-c-extra').length + ' más');
	}, true);
	function aplicarPrefs(w) {
		var p = LS.get(clave(w), {});
		w.classList.toggle('eg-vista-tarjetas', p.vista === 'tarjetas' || (p.vista === undefined && window.matchMedia('(max-width: 640px)').matches));
		w.classList.toggle('eg-compacta', p.densidad === 'compacta');
		$$('.eg-tbar [data-vista]', w).forEach(function (b) { b.classList.toggle('is-on', b.dataset.vista === (w.classList.contains('eg-vista-tarjetas') ? 'tarjetas' : 'tabla')); });
		var d = w.querySelector('.eg-tbar [data-densidad]');
		if (d) d.classList.toggle('is-on', w.classList.contains('eg-compacta'));
	}
	function barra(w) {
		if (w.querySelector('.eg-tbar')) return;
		var cont = w.querySelector('.dt-buttons') || w.querySelector('.dataTables_filter');
		if (!cont) return;
		var b = document.createElement('div');
		b.className = 'eg-tbar';
		b.innerHTML =
			'<span class="eg-tbar__seg" role="group" aria-label="Vista">' +
			'<button type="button" data-vista="tabla" title="Ver como tabla"><i class="fas fa-table-list"></i></button>' +
			'<button type="button" data-vista="tarjetas" title="Ver como tarjetas"><i class="fas fa-grip"></i></button></span>' +
			'<button type="button" class="eg-tbar__btn" data-densidad title="Filas compactas"><i class="fas fa-compress"></i></button>' +
			'<button type="button" class="eg-tbar__btn" data-recargar title="Actualizar"><i class="fas fa-rotate"></i></button>' +
			'<span class="eg-tbar__info" data-info></span>';
		cont.parentNode.insertBefore(b, cont.nextSibling);
		b.addEventListener('click', function (e) {
			var p = LS.get(clave(w), {});
			var bv = e.target.closest('[data-vista]');
			if (bv) { p.vista = bv.dataset.vista; LS.set(clave(w), p); aplicarPrefs(w); ajustar(w); }
			if (e.target.closest('[data-densidad]')) { p.densidad = p.densidad === 'compacta' ? 'normal' : 'compacta'; LS.set(clave(w), p); aplicarPrefs(w); ajustar(w); }
			var br = e.target.closest('[data-recargar]');
			if (br) {
				br.classList.add('is-girando'); setTimeout(function () { br.classList.remove('is-girando'); }, 700);
				var t = w.querySelector('table.dataTable');
				var api = window.jQuery(t).DataTable();
				if (api.ajax && api.ajax.url && api.ajax.url()) api.ajax.reload(null, false); else location.reload();
			}
		});
		aplicarPrefs(w);
	}
	/* La tabla va en una caja propia: si aun con columnas plegadas no cabe, se desplaza ahí dentro
	   y no se sale de la tarjeta. (Las tablas con scrollX ya traen su propia caja.) */
	function cajaTabla(t) {
		if (!t || t.closest('.dataTables_scrollBody, .eg-tabla-caja, .table-responsive')) return;
		var c = document.createElement('div');
		c.className = 'eg-tabla-caja';
		t.parentNode.insertBefore(c, t);
		c.appendChild(t);
		var $ = window.jQuery;
		if ($ && $.fn.dataTable.isDataTable(t)) setTimeout(function () { var api = $(t).DataTable(); api.columns.adjust(); if (api.responsive) api.responsive.recalc(); }, 60);
	}
	function ajustar(w) {
		var $ = window.jQuery;
		var t = w.querySelector('table.dataTable');
		if ($ && t && $.fn.dataTable.isDataTable(t)) setTimeout(function () { $(t).DataTable().columns.adjust(); }, 30);
	}
	function info(w, settings) {
		var el = w.querySelector('.eg-tbar [data-info]');
		if (!el || !settings) return;
		var api = new window.jQuery.fn.dataTable.Api(settings);
		var i = api.page.info();
		var n = i.recordsDisplay, tot = i.recordsTotal;
		el.textContent = n === tot ? n.toLocaleString('es-CO') + ' registros' : n.toLocaleString('es-CO') + ' de ' + tot.toLocaleString('es-CO');
	}

	function enlazar() {
		var $ = window.jQuery;
		if (!$) return;
		var primera = true;
		$(document).on('init.dt', function (e, settings) {
			if (primera) { primera = false; trasRecargar(); }
			var w = settings.nTable.closest('.dataTables_wrapper');
			if (!w) return;
			w.classList.add('eg-tabla-viva');
			cajaTabla(settings.nTable);
			barra(w); etiquetar(w); info(w, settings);
		});
		$(document).on('draw.dt', function (e, settings) {
			var w = settings.nTable.closest('.dataTables_wrapper');
			if (!w) return;
			etiquetar(w); info(w, settings);
			// pista para editar con doble clic
			$$('tbody tr', w).forEach(function (tr) { if (tr.querySelector('a[name="edit"]')) tr.title = tr.title || 'Doble clic para editar'; });
		});
	}
	if (window.jQuery) enlazar(); else document.addEventListener('DOMContentLoaded', enlazar);

	window.EG = window.EG || {};
	window.EG.panel = { abrir: abrir, cerrar: cerrar };
})();

/* EcoGestion · Mini guía: la primera vez que se abre una pantalla el botón «Guía» late
   para que se note; se cierra al hacer clic fuera o con Esc. */
(function () {
	var g = document.querySelector('.eg-guia');
	if (!g) return;
	// Junto al título de la pantalla (no después de los botones de la derecha)
	var t = document.getElementById('titulo');
	if (t && g.closest('.sui-pagehead__title')) { t.insertAdjacentElement('afterend', g); g.classList.add('is-junto'); }
	g.addEventListener('toggle', function () {
		if (!g.open) return;
		var c = g.querySelector('.eg-guia__card');
		c.style.left = ''; c.style.right = '';
		var r = c.getBoundingClientRect();
		if (r.right > window.innerWidth - 12) { c.style.left = 'auto'; c.style.right = '0'; }
	});
	var k = 'eg-guia-vista:' + g.getAttribute('data-eg-guia').replace(/\/\d+/g, '/n');
	try { if (!localStorage.getItem(k)) { g.classList.add('is-nueva'); localStorage.setItem(k, '1'); } } catch (e) { /* nada */ }
	// Fuera de la guía, en el velo del celular (el clic cae en el propio <details>) o en la X: se cierra.
	document.addEventListener('click', function (e) {
		if (!g.open) return;
		if (!g.contains(e.target)) { g.open = false; return; }
		if (e.target === g || e.target.closest('[data-eg-guia-cerrar]')) { e.preventDefault(); g.open = false; }
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') g.open = false; });
})();

/* Colores legibles: donde haya un color guardado como texto (rgb(255, 153, 0), #ff9900) se muestra la muestra
   del color y un nombre aproximado («Naranja»). En tablas se aplica solo a las celdas que son únicamente un color;
   en formularios se mejora el selector (spectrum) con el nombre al lado. */
(function () {
	var RE = /^\s*(rgba?\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*(,\s*[\d.]+\s*)?\)|#[0-9a-f]{3}([0-9a-f]{3})?([0-9a-f]{2})?)\s*$/i;
	function aRgb(v) {
		v = String(v || '').trim();
		var m = v.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*([\d.]+))?/i);
		if (m) return { r: +m[1], g: +m[2], b: +m[3], a: m[4] === undefined ? 1 : +m[4] };
		m = v.match(/^#([0-9a-f]{3,8})$/i);
		if (!m) return null;
		var h = m[1];
		if (h.length === 3) h = h.replace(/./g, '$&$&');
		return { r: parseInt(h.substr(0, 2), 16), g: parseInt(h.substr(2, 2), 16), b: parseInt(h.substr(4, 2), 16), a: h.length === 8 ? parseInt(h.substr(6, 2), 16) / 255 : 1 };
	}
	function nombre(v) {
		var c = aRgb(v);
		if (!c) return '';
		var r = c.r / 255, g = c.g / 255, b = c.b / 255, max = Math.max(r, g, b), min = Math.min(r, g, b), l = (max + min) / 2, s = 0, h = 0, d = max - min;
		if (d) {
			s = l > .5 ? d / (2 - max - min) : d / (max + min);
			h = max === r ? ((g - b) / d + (g < b ? 6 : 0)) : max === g ? (b - r) / d + 2 : (r - g) / d + 4;
			h *= 60;
		}
		s *= 100; l *= 100;
		if (l < 10) return 'Negro';
		if (l > 94) return 'Blanco';
		if (s < 12) return l < 35 ? 'Gris oscuro' : l > 75 ? 'Gris claro' : 'Gris';
		var n = h < 12 || h >= 340 ? 'Rojo' : h < 42 ? (l < 38 ? 'Café' : 'Naranja') : h < 66 ? (l < 35 ? 'Oliva' : 'Amarillo') : h < 160 ? 'Verde'
			: h < 195 ? 'Turquesa' : h < 250 ? 'Azul' : h < 285 ? 'Morado' : h < 340 ? 'Rosado' : 'Rojo';
		if (l > 78) n += ' claro'; else if (l < 28) n += ' oscuro';
		return n;
	}
	function chip(v) {
		var n = nombre(v);
		return '<span class="eg-color" title="' + v.replace(/"/g, '') + '"><span class="eg-color__muestra" style="background:' + v.replace(/[^#\w(),.\s]/g, '') + '"></span>'
			+ '<span class="eg-color__nombre">' + n + '</span></span>';
	}
	window.EG = window.EG || {};
	window.EG.color = { nombre: nombre, chip: chip, es: function (v) { return RE.test(String(v || '')); } };

	function enTabla(root) {
		(root || document).querySelectorAll('table.dataTable > tbody > tr > td, table.dataTable span.dtr-data').forEach(function (td) {
			if (td.children.length || td.dataset.egColor) return;
			var t = (td.textContent || '').trim();
			if (!RE.test(t)) return;
			td.dataset.egColor = '1';
			td.innerHTML = chip(t);
		});
	}
	function enFormulario() {
		var $ = window.jQuery;
		document.querySelectorAll('input.select-color').forEach(function (inp) {
			var rep = inp.parentNode && inp.parentNode.querySelector('.sp-replacer');
			if (!rep) return;
			inp.closest('.form-group') && inp.closest('.form-group').classList.add('eg-color-campo');
			var et = rep.querySelector('.eg-color__nombre');
			if (!et) { et = document.createElement('span'); et.className = 'eg-color__nombre'; rep.insertBefore(et, rep.querySelector('.sp-dd')); }
			et.textContent = inp.value ? nombre(inp.value) : 'Sin color · elegir';
		});
		if ($ && !enFormulario.ok) {
			enFormulario.ok = true;
			$(document).on('move.spectrum change.spectrum hide.spectrum', 'input.select-color', function (e, color) {
				var rep = this.parentNode.querySelector('.sp-replacer .eg-color__nombre');
				var v = color ? color.toRgbString() : this.value;
				if (rep) rep.textContent = color || this.value ? nombre(v) : 'Sin color · elegir';
			});
		}
	}
	function enlazar() {
		var $ = window.jQuery;
		if ($) $(document).on('draw.dt responsive-display.dt', function (e, settings) { setTimeout(function () { enTabla(settings && settings.nTable ? settings.nTable.closest('.dataTables_wrapper') : document); }, 0); });
		enTabla(document);
		setTimeout(enFormulario, 300); setTimeout(enFormulario, 1200);
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enlazar); else enlazar();
})();
