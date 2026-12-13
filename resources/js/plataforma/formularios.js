/*
 * EcoGestion · Formularios
 * Mejora todos los formularios de la plataforma sin tocar cada pantalla:
 *  - Tarjeta con encabezado, avance de campos obligatorios y barra de acciones fija.
 *  - Aviso de cambios sin guardar, Ctrl+S para guardar, botón con "Guardando…".
 *  - Revisión amable de obligatorios (marca, sacude y lleva al primero que falta).
 *  - Contador de caracteres, áreas de texto que crecen solas e interruptores (sí/no).
 */
(function () {
	'use strict';
	var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
	function campos(form) { return $$('input:not([type=hidden]):not([type=submit]):not([type=button]):not([type=reset]), select, textarea', form).filter(function (el) { return !el.closest('.select2-search, .dataTables_wrapper'); }); }
	function lleno(el) {
		if (el.type === 'checkbox' || el.type === 'radio') return el.checked || !!(el.form && el.name && el.form.querySelector('[name="' + el.name + '"]:checked'));
		if (el.tagName === 'SELECT' && el.multiple) return el.selectedOptions.length > 0;
		return String(el.value || '').trim() !== '';
	}
	function visible(el) { var g = el.closest('.form-group') || el; return !!(g.offsetWidth || g.offsetHeight || g.getClientRects().length) && !el.closest('.hide, [hidden]'); }
	function obligatorios(form) { return campos(form).filter(function (el) { return el.required && !el.disabled && !el.readOnly && el.type !== 'checkbox' && visible(el); }); }

	function mejorar(form) {
		if (form.__eg || form.closest('.eg-sin-mejora') || /logout/.test(form.action || '')) return;
		var guardar = form.querySelector('.btn-save, button[type=submit][name=submit]');
		if (campos(form).length < 2) return;
		if (!guardar) { ligero(form); return; }
		form.__eg = true;
		form.classList.add('eg-form');

		// Encabezado con avance
		var ico = (document.querySelector('.sui-pagehead__icon i') || {}).className || 'fas fa-pen-to-square';
		var head = document.createElement('div');
		head.className = 'eg-form__head';
		head.innerHTML = '<span class="eg-form__ico"><i class="' + ico + '"></i></span>'
			+ '<div class="eg-form__tit"><strong>' + (/\/edit(\?|$)/.test(location.pathname) ? 'Editar información' : 'Completa la información') + '</strong>'
			+ '<small>Los campos con <b class="required">*</b> son obligatorios. Guarda con <kbd>Ctrl</kbd> + <kbd>S</kbd>.</small></div>'
			+ '<div class="eg-form__avance" title="Campos obligatorios completos"><span class="eg-form__avance-txt"><i class="fas fa-circle-check" aria-hidden="true"></i><b data-avance>0/0</b> obligatorios</span><span class="eg-form__avance-barra"><span></span></span></div>';
		form.insertBefore(head, form.firstElementChild && form.firstElementChild.name === '_token' ? form.firstElementChild.nextSibling : form.firstChild);

		// Barra de acciones
		var barra = guardar.closest('.form-group') || guardar.parentNode;
		barra.classList.add('eg-form__bar');
		var estado = document.createElement('span');
		estado.className = 'eg-form__estado';
		estado.innerHTML = '<i class="fas fa-circle-check"></i> Sin cambios';
		(barra.querySelector('.text-right') || barra).insertBefore(estado, (barra.querySelector('.text-right') || barra).firstChild);
		$$('.btn', barra).forEach(function (b) {
			var i = b.querySelector('i');
			if (b === guardar) { b.classList.add('eg-b-guardar'); return; }
			if (b.type === 'reset') { b.classList.add('eg-b-suave'); b.innerHTML = '<i class="fas fa-rotate-left"></i> Deshacer'; return; }
			if (i && /arrow-left/.test(i.className) && !b.textContent.trim()) { b.classList.add('eg-b-suave'); b.innerHTML = '<i class="fas fa-arrow-left"></i> Volver'; return; }
			b.classList.add('eg-b-suave');
		});

		// Avance de obligatorios y estado de cada campo
		var barra = head.querySelector('.eg-form__avance-barra > span'), txt = head.querySelector('[data-avance]');
		function avance() {
			var req = obligatorios(form), ok = req.filter(lleno).length;
			txt.textContent = ok + '/' + req.length;
			barra.style.width = (req.length ? ok / req.length * 100 : 100) + '%';
			head.classList.toggle('is-completo', ok === req.length);
			head.querySelector('.eg-form__avance').hidden = !req.length;
			campos(form).forEach(function (el) {
				var g = el.closest('.form-group'); if (!g) return;
				g.classList.toggle('is-ok', el.required && lleno(el));
				if (lleno(el)) g.classList.remove('eg-falta');
			});
		}
		var cambios = false, enviando = false;
		function marcar() {
			if (!cambios) { cambios = true; estado.innerHTML = '<i class="fas fa-circle"></i> Cambios sin guardar'; estado.classList.add('is-sucio'); }
			avance();
		}
		form.addEventListener('input', marcar);
		form.addEventListener('change', marcar);
		if (window.jQuery) window.jQuery(form).on('select2:select select2:unselect change.select2', marcar);
		form.addEventListener('reset', function () { setTimeout(function () { cambios = false; estado.innerHTML = '<i class="fas fa-circle-check"></i> Sin cambios'; estado.classList.remove('is-sucio'); avance(); }, 0); });
		setTimeout(avance, 150);

		// Revisión de obligatorios y envío
		form.addEventListener('submit', function (e) {
			var faltan = obligatorios(form).filter(function (el) { return !lleno(el); });
			if (faltan.length) {
				e.preventDefault(); e.stopImmediatePropagation();
				faltan.forEach(function (el) { var g = el.closest('.form-group'); if (g) { g.classList.remove('eg-falta'); void g.offsetWidth; g.classList.add('eg-falta'); } });
				var g0 = faltan[0].closest('.form-group') || faltan[0];
				g0.scrollIntoView({ block: 'center', behavior: 'smooth' });
				setTimeout(function () { try { (window.jQuery && window.jQuery(faltan[0]).data('select2')) ? window.jQuery(faltan[0]).select2('open') : (faltan[0].__egProxy || faltan[0]).focus(); } catch (x) { /* nada */ } }, 350);
				if (window.toastr) window.toastr.warning(faltan.length === 1 ? 'Falta un campo obligatorio.' : 'Faltan ' + faltan.length + ' campos obligatorios.');
				return;
			}
			enviando = true;
			setTimeout(function () { guardar.classList.add('is-guardando'); guardar.disabled = true; guardar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando…'; }, 30);
		}, true);
		form.setAttribute('novalidate', 'novalidate');
		window.addEventListener('beforeunload', function (e) { if (cambios && !enviando) { e.preventDefault(); e.returnValue = ''; } });
		document.addEventListener('keydown', function (e) {
			if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')) {
				e.preventDefault();
				if (form.requestSubmit) form.requestSubmit(guardar); else guardar.click();
			}
		});

		detalles(form);
	}

	// Detalles de cada campo: contador de caracteres y áreas de texto que crecen
	function detalles(form) {
		campos(form).forEach(function (el) {
			var max = parseInt(el.getAttribute('maxlength'), 10);
			if ((el.tagName === 'TEXTAREA' || el.type === 'text') && max >= 20 && max <= 5000 && el.closest('.form-group') && !el.classList.contains('eg-num-real')) {
				var c = document.createElement('span');
				c.className = 'eg-contador';
				var pinta = function () { var n = el.value.length; c.textContent = n + '/' + max; c.classList.toggle('is-casi', n > max * .9); };
				pinta(); el.addEventListener('input', pinta);
				el.closest('.form-group').appendChild(c);
			}
			if (el.tagName === 'TEXTAREA') {
				var crece = function () { el.style.height = 'auto'; el.style.height = Math.min(480, Math.max(88, el.scrollHeight + 2)) + 'px'; };
				el.addEventListener('input', crece); setTimeout(crece, 50);
			}
		});
	}

	// Formularios que se envían por JS (sin botón Guardar): solo detalles y botones
	function ligero(form) {
		if (!form.querySelector('.form-group')) return;
		form.__eg = true;
		form.classList.add('eg-form-lite');
		$$('[class*="col-"] > .btn.btn-primary', form).forEach(function (b) {
			if (b.closest('.form-group')) return;
			b.classList.add('eg-agregar');
			var i = b.querySelector('i');
			if (i && /fa-plus/.test(i.className) && !b.textContent.trim()) { b.insertAdjacentHTML('beforeend', '<span>Agregar</span>'); b.title = b.title || 'Agregar'; }
		});
		detalles(form);
	}

	function todos() { $$('.page-section form, .sui-content form').forEach(mejorar); $$('.page-section [class*="col-"] > .btn.btn-primary, .page-section [class*="input-"] ~ .btn.btn-primary').forEach(function (b) { if (b.closest('form, .form-group, .eg-form__bar, .dataTables_wrapper') || !b.parentElement.querySelector('.form-group') && !b.parentElement.parentElement.querySelector('.form-group')) return; b.classList.add('eg-agregar'); }); }
	if (document.readyState !== 'loading') setTimeout(todos, 0); else document.addEventListener('DOMContentLoaded', function () { setTimeout(todos, 0); });

	/* Fichas de detalle (show): las listas de etiqueta/valor se ven como tarjetas */
	function fichas() {
		$$('.list-group').forEach(function (ul) {
			if (ul.__eg || !ul.querySelector('.item-label')) return;
			ul.__eg = true;
			ul.classList.add('eg-ficha');
			$$('.list-group-item', ul).forEach(function (li, i) {
				li.style.setProperty('--i', i);
				var v = li.querySelector('.item-value');
				if (v && !v.textContent.trim() && !v.children.length) { v.innerHTML = '<span class="eg-vacio">Sin dato</span>'; }
				var l = li.querySelector('.item-label strong');
				if (l) l.textContent = l.textContent.replace(/:\s*$/, '');
			});
		});
	}
	if (document.readyState !== 'loading') fichas(); else document.addEventListener('DOMContentLoaded', fichas);
})();


/* Detalle de fila de las tablas (DataTables responsive): fichas del ancho visible y textos largos a todo el ancho. */
(function () {
	function ajustarDetalle(fila) {
		var ul = fila && fila.querySelector('ul.dtr-details');
		if (!ul) return;
		var caja = fila.closest('.dataTables_scrollBody, .table-responsive, .dataTables_wrapper') || fila.closest('table').parentElement;
		var td = fila.querySelector('td.child'), pad = 0;
		if (td) { var cs = getComputedStyle(td); pad = parseFloat(cs.paddingLeft) + parseFloat(cs.paddingRight); }
		var tabla = fila.closest('table');
		if (caja && tabla && tabla.offsetWidth > caja.clientWidth + 4) ul.style.maxWidth = Math.max(260, caja.clientWidth - pad) + 'px';
		else ul.style.removeProperty('max-width');
		ul.querySelectorAll(':scope > li').forEach(function (li) {
			var d = li.querySelector('.dtr-data');
			li.classList.toggle('is-largo', !!d && (d.textContent || '').trim().length > 70);
		});
	}
	function enlazar() {
		var $ = window.jQuery;
		if (!$) return;
		$(document).on('responsive-display.dt', function (e, dt, row, mostrar) {
			if (!mostrar) return;
			var tr = row && row.node && row.node();
			if (tr && tr.nextElementSibling && tr.nextElementSibling.classList.contains('child')) ajustarDetalle(tr.nextElementSibling);
		});
		var t; window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(function () { document.querySelectorAll('table.dataTable > tbody > tr.child').forEach(ajustarDetalle); }, 150); });
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', enlazar); else enlazar();
})();
