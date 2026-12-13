/**
 * EcoGestion · Interfaz
 * Menú superior por dominios, buscador (Ctrl + K), menú de celular, modo oscuro,
 * tablas (DataTables) con filas desplegables y exportes animados, contadores
 * animados, gráficas con los colores de cada área y barra de carga.
 * Se carga directo desde resources/ (sin compilar).
 */
(function () {
	'use strict';

	var html = document.documentElement;
	var LS = {
		get: function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } },
		set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) { /* sin almacenamiento */ } }
	};
	var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
	var norm = function (s) { return (s || '').toString().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
	var esc = function (s) { return (s || '').replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var desktop = function () { return window.matchMedia('(min-width: 992px)').matches; };
	var NAV = window.SUI_NAV || [];

	/* ---------------- Modo oscuro ---------------- */
	var darkLink = document.getElementById('darkColor');
	function syncDark() { html.classList.toggle('sui-dark', !!darkLink && darkLink.disabled === false); }
	syncDark();
	if (darkLink) new MutationObserver(syncDark).observe(darkLink, { attributes: true, attributeFilter: ['disabled'] });

	document.addEventListener('click', function (e) {
		if (!e.target.closest('[data-sui-theme]')) return;
		var t = document.getElementById('darkModeToggle');
		if (t && window.jQuery) {
			t.checked = !t.checked;
			window.jQuery(t).trigger('change');
		} else if (darkLink) {
			darkLink.disabled = !darkLink.disabled;
			document.cookie = 'darkMode=' + (darkLink.disabled ? 0 : 1) + ';path=/;max-age=31536000';
		}
		syncDark();
	});

	/* ---------------- Barra lateral (categoría → áreas → opciones) ---------------- */
	var lateral = document.getElementById('pxLateral');
	var velo = document.querySelector('.px-velo');
	var shell = document.querySelector('.px-shell');

	function abrirLateral() { if (!lateral) return; html.classList.add('px-lateral-abierta', 'sui-lock'); if (velo) velo.hidden = false; }
	function cerrarLateral() { html.classList.remove('px-lateral-abierta', 'sui-lock'); if (velo) velo.hidden = true; }

	function mostrarCategoria(key) {
		if (key === 'personal') key = 'inicio';
		var panel = document.querySelector('[data-px-panel="' + key + '"]');
		if (!panel) return;
		$$('[data-px-panel]').forEach(function (p) { p.hidden = p !== panel; });
		$$('[data-sui-mega]').forEach(function (b) {
			if (!b.closest('.px-cats, .px-lateral__cats')) return;
			var on = b.getAttribute('data-sui-mega') === key;
			b.classList.toggle('is-on', on);
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
		});
		// En modo compacto, elegir otra categoría abre el menú para ver sus áreas
		if (shell && shell.classList.contains('is-compacto') && desktop()) fijarCompacto(false);
	}

	function fijarCompacto(on) {
		if (!shell) return;
		shell.classList.toggle('is-compacto', on);
		document.cookie = 'pxCompacto=' + (on ? 1 : 0) + ';path=/;max-age=31536000';
		var t = on ? 'Expandir menú' : 'Contraer menú';
		document.querySelectorAll('[data-px-compacto]').forEach(function (b) { b.setAttribute('aria-label', t); b.title = t; });
	}

	document.addEventListener('click', function (e) {
		var t = e.target.closest('[data-sui-mega]');
		if (t) {
			e.preventDefault();
			mostrarCategoria(t.getAttribute('data-sui-mega'));
			if (!desktop()) abrirLateral();
			return;
		}
		var g = e.target.closest('[data-px-grupo]');
		if (g) {
			var grupo = g.closest('.px-grupo');
			if (shell && shell.classList.contains('is-compacto') && desktop()) { fijarCompacto(false); grupo.classList.add('is-abierto'); g.setAttribute('aria-expanded', 'true'); return; }
			var abierto = !grupo.classList.contains('is-abierto');
			grupo.classList.toggle('is-abierto', abierto);
			g.setAttribute('aria-expanded', abierto ? 'true' : 'false');
			return;
		}
		if (e.target.closest('[data-px-compacto]')) { fijarCompacto(!shell.classList.contains('is-compacto')); return; }
		if (e.target.closest('[data-px-abrir-lateral]')) { abrirLateral(); return; }
		if (e.target.closest('[data-px-cerrar-lateral]')) { cerrarLateral(); return; }
		if (html.classList.contains('px-lateral-abierta') && e.target.closest('.px-lateral a[href]')) cerrarLateral();
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && html.classList.contains('px-lateral-abierta')) cerrarLateral(); });

	// Lleva a la vista la opción activa del menú lateral
	var activa = document.querySelector('.px-sb.is-on');
	if (activa && lateral && activa.offsetTop > lateral.clientHeight - 80) lateral.scrollTop = activa.offsetTop - lateral.clientHeight / 2;

	/* ---------------- Interruptores sí/no: toda la caja cambia el estado ----------------
	   Las casillas .form-control se ven como interruptor dentro de una caja; tocar en
	   cualquier parte de la caja (no solo en el interruptor) lo cambia. */
	document.addEventListener('click', function (e) {
		var g = e.target.closest && e.target.closest('.form-group');
		if (!g || e.target.closest('input, label, a, button, select, textarea')) return;
		var c = g.querySelector(':scope > input[type=checkbox].form-control');
		if (!c || c.disabled || c.readOnly) return;
		c.click();
		c.focus({ preventScroll: true });
	});

	// Si la pantalla ya tiene un botón con la misma acción, no repetimos la del área
	function ctaDuplicada() {
		var cta = document.querySelector('.px-pagehead__cta'); if (!cta) return;
		var t = norm(cta.textContent).trim();
		var otro = $$('.page-section a, .page-section button, h1.page-header a, h1.page-header button').some(function (b) { return b !== cta && norm(b.textContent).trim() === t; });
		if (otro) cta.hidden = true;
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', ctaDuplicada); else ctaDuplicada();

	// Compatibilidad: algunas pantallas llaman closeDrawer/openDrawer
	function openDrawer() { abrirLateral(); }
	function closeDrawer() { cerrarLateral(); }

	/* ---------------- Buscador rápido (Ctrl + K) ---------------- */
	var cmd = document.getElementById('suiCommand');
	var cmdInput = document.querySelector('[data-sui-cmd-input]');
	var cmdList = document.querySelector('[data-sui-cmd-list]');
	var sel = 0, results = [], lastFocus = null;

	function openCmd() {
		if (!cmd) return;
		closeDrawer();
		lastFocus = document.activeElement;
		cmd.hidden = false;
		renderCmd(cmdInput.value);
		setTimeout(function () { cmdInput.focus(); cmdInput.select(); }, 20);
	}
	function closeCmd() {
		if (!cmd || cmd.hidden) return;
		cmd.hidden = true;
		if (lastFocus && lastFocus.focus) lastFocus.focus();
	}
	function highlight(text, q) {
		if (!q) return esc(text);
		var i = norm(text).indexOf(q);
		if (i === -1) return esc(text);
		return esc(text.slice(0, i)) + '<mark>' + esc(text.slice(i, i + q.length)) + '</mark>' + esc(text.slice(i + q.length));
	}
	function score(item, q) {
		var l = norm(item.label), a = norm(item.area), d = norm(item.description);
		if (l.indexOf(q) === 0) return 100;
		if (l.indexOf(q) !== -1) return 80;
		if (a.indexOf(q) !== -1) return 60;
		if (d.indexOf(q) !== -1) return 40;
		var all = l + ' ' + a + ' ' + d;
		return q.split(/\s+/).every(function (w) { return all.indexOf(w) !== -1; }) ? 30 : 0;
	}
	function renderCmd(raw) {
		var q = norm((raw || '').trim());
		var groups = [];
		if (!q) {
			var recent = recentItems();
			if (recent.length) groups.push({ title: 'Visitados recientemente', items: recent });
			var byArea = {};
			NAV.forEach(function (n) { (byArea[n.area] = byArea[n.area] || []).push(n); });
			Object.keys(byArea).forEach(function (a) { groups.push({ title: a, items: byArea[a] }); });
		} else {
			var found = NAV.map(function (n) { return { n: n, s: score(n, q) }; })
				.filter(function (x) { return x.s > 0; })
				.sort(function (x, y) { return y.s - x.s; }).slice(0, 40)
				.map(function (x) { return x.n; });
			if (found.length) groups.push({ title: 'Resultados', items: found });
		}
		results = [];
		var out = '';
		groups.forEach(function (g) {
			out += '<div class="sui-cmdk__group">' + esc(g.title) + '</div>';
			g.items.forEach(function (n) {
				var idx = results.length;
				results.push(n);
				out += '<a class="sui-cmdk__item" role="option" data-idx="' + idx + '" href="' + esc(n.href) + '"' +
					(n.external ? ' target="_blank" rel="noopener"' : '') + ' style="--c:' + esc(n.color) + '">' +
					'<span class="ic"><i class="' + esc(n.icon) + '"></i></span>' +
					'<span class="tx"><strong>' + highlight(n.label, q) + '</strong>' +
					(n.description ? '<small>' + esc(n.description) + '</small>' : '') + '</span>' +
					'<span class="ar">' + esc(n.area) + '</span></a>';
			});
		});
		cmdList.innerHTML = out || '<div class="sui-cmdk__empty">No encontramos "' + esc(raw) + '". Prueba con otra palabra.</div>';
		sel = 0;
		markSel();
	}
	function markSel() {
		$$('.sui-cmdk__item', cmdList).forEach(function (el, i) {
			el.classList.toggle('is-sel', i === sel);
			if (i === sel && el.scrollIntoView) el.scrollIntoView({ block: 'nearest' });
		});
	}
	if (cmdInput) {
		cmdInput.addEventListener('input', function () { renderCmd(cmdInput.value); });
		cmdInput.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowDown') { e.preventDefault(); sel = Math.min(sel + 1, results.length - 1); markSel(); }
			if (e.key === 'ArrowUp') { e.preventDefault(); sel = Math.max(sel - 1, 0); markSel(); }
			if (e.key === 'Enter') { var el = cmdList.querySelector('.sui-cmdk__item.is-sel'); if (el) { e.preventDefault(); el.click(); } }
		});
		cmdList.addEventListener('mousemove', function (e) {
			var it = e.target.closest('.sui-cmdk__item');
			if (it) { sel = +it.getAttribute('data-idx'); markSel(); }
		});
	}
	document.addEventListener('click', function (e) {
		if (e.target.closest('[data-sui-command]')) { e.preventDefault(); openCmd(); return; }
		if (cmd && e.target === cmd) closeCmd();
	});
	document.addEventListener('keydown', function (e) {
		var typing = /input|textarea|select/i.test(e.target.tagName || '') || e.target.isContentEditable;
		if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) { e.preventDefault(); openCmd(); }
		else if (e.key === '/' && !typing) { e.preventDefault(); openCmd(); }
		else if (e.key === 'Escape') { closeCmd(); closeDrawer(); }
	});

	/* ---------------- Recientes ---------------- */
	function recentItems() {
		return LS.get('eg-recent', []).map(function (r) {
			return NAV.find(function (n) { return n.href === r.href; });
		}).filter(Boolean);
	}
	if (window.SUI_CURRENT && window.SUI_CURRENT.href) {
		var rec = LS.get('eg-recent', []).filter(function (r) { return r.href !== window.SUI_CURRENT.href; });
		rec.unshift({ href: window.SUI_CURRENT.href });
		LS.set('eg-recent', rec.slice(0, 8));
	}
	var recLat = document.querySelector('[data-px-recientes]');
	if (recLat) {
		var rl = recentItems().filter(function (n) { return !window.SUI_CURRENT || n.href !== window.SUI_CURRENT.href; }).slice(0, 6);
		if (rl.length) {
			recLat.innerHTML = rl.map(function (n) {
				return '<a class="px-sb px-sb--rec" href="' + esc(n.href) + '" style="--a:' + esc(n.color) + '"><span class="px-punto"></span><span><strong>' + esc(n.label) + '</strong><small>' + esc(n.area) + '</small></span></a>';
			}).join('');
		}
	}
	var recentBox = document.querySelector('[data-sui-recent]');
	if (recentBox) {
		var items = recentItems().slice(0, 6);
		if (items.length) {
			recentBox.querySelector('.sui-recent__list').innerHTML = items.map(function (n, i) {
				return '<a class="sui-recent__item" href="' + esc(n.href) + '" style="--c:' + esc(n.color) + ';animation-delay:' + (i * 40) + 'ms">' +
					'<span class="ic"><i class="' + esc(n.icon) + '"></i></span><span><strong>' + esc(n.label) + '</strong><small>' + esc(n.area) + '</small></span></a>';
			}).join('');
			recentBox.hidden = false;
		}
	}

	/* ---------------- Barra de carga entre páginas ---------------- */
	var bar = document.createElement('div');
	bar.className = 'sui-progress';
	document.body.appendChild(bar);
	document.addEventListener('click', function (e) {
		var a = e.target.closest('a[href]');
		if (!a || e.defaultPrevented || e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1) return;
		var href = a.getAttribute('href');
		if (!href || href.charAt(0) === '#' || /^javascript:/i.test(href) || a.target === '_blank' || a.hasAttribute('download')) return;
		if (a.hasAttribute('data-toggle') || a.closest('.pagination')) return;
		if (a.host && a.host !== location.host) return;
		html.classList.add('sui-navigating');
	});
	window.addEventListener('pageshow', function () { html.classList.remove('sui-navigating'); });

	/* ---------------- Botones de solo ícono → con texto ---------------- */
	function labelButtons(root) {
		$$('#btns-top .btn, .page-header .btn', root).forEach(function (btn) {
			if (btn.querySelector('.sui-btn-label') || btn.classList.contains('dropdown-toggle')) return;
			if ((btn.textContent || '').trim()) return;
			var label = btn.getAttribute('data-original-title') || btn.getAttribute('title') || btn.getAttribute('aria-label');
			if (!label || label.length > 28) return;
			var span = document.createElement('span');
			span.className = 'sui-btn-label';
			span.textContent = label;
			btn.appendChild(span);
		});
	}

	/* ---------------- Tablas (DataTables) ---------------- */
	var CHIP_COLORS = ['#0071b4', '#3a6ab9', '#007d9c', '#008284', '#3b7e2b', '#be222a', '#5662b9', '#865582', '#8c5c3a', '#008358', '#7956ad', '#924c96', '#996b00', '#566577'];
	function hash(s) { var h = 0; for (var i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) >>> 0; return h; }
	var STATUS = [
		[/^(cumple|finalizad[oa]|aprobad[oa]|activ[oa]|completad[oa]|cerrad[oa]|entregad[oa]|aceptad[oa]|ok|s[ií])$/i, 'ok'],
		[/^(no cumple|rechazad[oa]|cancelad[oa]|inactiv[oa]|vencid[oa]|anulad[oa]|no)$/i, 'bad'],
		[/^(pendiente|en proceso|en curso|abiert[oa]|por autorizar|en revisi[oó]n|programad[oa]|en ruta)$/i, 'warn']
	];
	var RX_DATE = /^\d{4}-\d{2}-\d{2}([ T](\d{2}:\d{2})(:\d{2})?)?$/;
	var RX_NUM = /^[-+]?\$?\s?[\d.,]+\s?(%|kg|h|min|und|t)?$/i;

	function enhanceToolbar(wrapper) {
		if (!wrapper || wrapper.__sui) return;
		wrapper.__sui = true;
		var input = wrapper.querySelector('.dataTables_filter input');
		if (input) input.setAttribute('placeholder', 'Buscar en la tabla…');
		var group = wrapper.querySelector('.dt-buttons');
		$$('.dt-buttons .btn', wrapper).forEach(function (btn) {
			if (btn.querySelector('.sui-btn-label')) return;
			var name = btn.classList.contains('btn-columns') ? 'Columnas'
				: btn.classList.contains('buttons-csv') ? 'CSV'
				: btn.classList.contains('buttons-excel') ? 'Excel'
				: btn.classList.contains('buttons-pdf') ? 'PDF'
				: btn.classList.contains('btn-delete-mult') ? 'Borrar' : '';
			if (!name) return;
			var span = document.createElement('span');
			span.className = 'sui-btn-label';
			span.textContent = name;
			btn.appendChild(span);
		});
		var firstExport = group && group.querySelector('.buttons-csv, .buttons-excel, .buttons-pdf');
		if (firstExport && !group.querySelector('.sui-export-label')) {
			var lab = document.createElement('span');
			lab.className = 'sui-export-label';
			lab.textContent = 'Exportar';
			group.insertBefore(lab, firstExport);
		}
	}

	function dressCell(td) {
		if (td.children.length || td.classList.contains('dtr-control') && td.children.length) return;
		var t = (td.textContent || '').trim();
		if (!t) return;
		var st = null;
		STATUS.some(function (r) { if (r[0].test(t)) { st = r[1]; return true; } return false; });
		if (st) { td.innerHTML = '<span class="sui-status sui-status--' + st + '">' + esc(t) + '</span>'; return; }
		if (RX_DATE.test(t)) {
			td.classList.add('sui-date');
			var m = t.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}:\d{2}))?/);
			if (m) {
				var mm = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'][+m[2] - 1];
				td.innerHTML = (+m[3]) + ' ' + mm + ' ' + m[1] + (m[4] ? '<small>' + m[4] + '</small>' : '');
				td.title = t;
			}
			return;
		}
		if (RX_NUM.test(t) && /\d/.test(t)) td.classList.add('sui-num');
	}

	function enhanceRows(table) {
		var rows = $$('tbody > tr[role="row"], tbody > tr:not(.child)', table);
		rows.forEach(function (tr, i) {
			if (tr.__sui) return;
			tr.__sui = true;
			if (i < 40) { tr.style.setProperty('--i', i); tr.classList.add('sui-row-in'); }
			$$('td', tr).forEach(function (td, ci) {
				var kids = td.children;
				if (kids.length && Array.prototype.every.call(kids, function (k) { return k.classList.contains('btn') || k.tagName === 'FORM' || k.classList.contains('btn-group'); })) {
					td.classList.add('sui-actions');
					return;
				}
				if (!td.classList.contains('dataTables_empty') && !td.classList.contains('col-id')) dressCell(td);
			});
			$$('.label-default', tr).forEach(function (lb) {
				lb.classList.add('sui-chip');
				lb.style.setProperty('--chip', CHIP_COLORS[hash((lb.textContent || '').trim().toLowerCase()) % CHIP_COLORS.length]);
			});
		});
		// Fichas desplegadas: entrada escalonada
		$$('tr.child ul.dtr-details', table).forEach(function (ul) {
			$$('li', ul).forEach(function (li, i) { li.style.setProperty('--i', i); });
		});
	}

	function bindDataTables() {
		var $ = window.jQuery;
		if (!$) return;
		$(document).on('preXhr.dt', function (e, settings) {
			var w = settings && settings.nTable && settings.nTable.closest('.dataTables_wrapper');
			if (w && !w.__drawn) w.classList.add('sui-loading');
		});
		$(document).on('init.dt', function (e, settings) {
			var table = settings && settings.nTable;
			if (!table) return;
			enhanceToolbar(table.closest('.dataTables_wrapper'));
			enhanceRows(table);
			labelButtons(document);
		});
		$(document).on('draw.dt', function (e, settings) {
			var table = settings && settings.nTable;
			if (!table) return;
			var w = table.closest('.dataTables_wrapper');
			if (w) { w.__drawn = true; w.classList.remove('sui-loading'); }
			enhanceToolbar(w);
			enhanceRows(table);
		});
		$(document).on('responsive-display.dt', function (e, dt, row, showHide) {
			if (!showHide) return;
			var tr = row.node();
			setTimeout(function () {
				var child = tr && tr.nextElementSibling;
				if (child && child.classList.contains('child')) {
					$$('li', child).forEach(function (li, i) { li.style.setProperty('--i', i); });
					$$('span.dtr-data', child).forEach(function (s) { if (!s.children.length) dressCell(s); });
				}
			}, 0);
		});
		// Efecto de onda y confirmación en los botones de exportar
		$(document).on('mousedown', '.dt-buttons .btn', function (e) {
			var r = this.getBoundingClientRect(), s = Math.max(r.width, r.height);
			var dot = document.createElement('span');
			dot.className = 'sui-ripple';
			dot.style.cssText = 'width:' + s + 'px;height:' + s + 'px;left:' + (e.clientX - r.left - s / 2) + 'px;top:' + (e.clientY - r.top - s / 2) + 'px';
			this.appendChild(dot);
			setTimeout(function () { dot.remove(); }, 650);
		});
		$(document).on('click', '.dt-buttons .buttons-csv, .dt-buttons .buttons-excel, .dt-buttons .buttons-pdf', function () {
			var b = this;
			setTimeout(function () { b.classList.add('sui-done'); setTimeout(function () { b.classList.remove('sui-done'); }, 1500); }, 900);
		});
	}

	/* ---------------- Contadores animados ---------------- */
	var NF = function (d) { return new Intl.NumberFormat('es-CO', { minimumFractionDigits: d, maximumFractionDigits: d }); };
	function short(v) {
		var a = Math.abs(v);
		if (a >= 1e9) return NF(1).format(v / 1e9) + ' mil M';
		if (a >= 1e6) return NF(1).format(v / 1e6) + ' M';
		if (a >= 1e4) return NF(0).format(v / 1e3) + ' mil';
		return NF(0).format(v);
	}
	function fmt(v, f, unit) {
		var s;
		switch (f) {
			case 'pct': s = NF(1).format(v) + '%'; break;
			case 'money': s = '$' + short(v); break;
			case 'dec': s = NF(v >= 100 ? 0 : 1).format(v); break;
			case 'min': s = NF(0).format(v) + ' min'; break;
			case 'hours': s = NF(1).format(v) + ' h'; break;
			default: s = Math.abs(v) >= 100000 ? short(v) : NF(0).format(v);
		}
		return unit ? s + ' ' + unit : s;
	}
	window.EG = window.EG || {};
	window.EG.fmt = fmt;
	function countUp(el) {
		if (el.__eg) return;
		el.__eg = true;
		var to = parseFloat(el.getAttribute('data-eg-count'));
		if (!isFinite(to)) return;
		var f = el.getAttribute('data-eg-format') || 'int', unit = el.getAttribute('data-eg-unit');
		var dur = 1100, t0 = null;
		var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		if (reduce || to === 0) { el.textContent = fmt(to, f, unit); return; }
		function step(ts) {
			if (!t0) t0 = ts;
			var p = Math.min(1, (ts - t0) / dur), e = 1 - Math.pow(1 - p, 4);
			el.textContent = fmt(to * e, f, unit);
			if (p < 1) requestAnimationFrame(step);
		}
		requestAnimationFrame(step);
	}
	function observeCounters(root) {
		var els = $$('[data-eg-count]', root);
		if (!('IntersectionObserver' in window)) { els.forEach(countUp); return; }
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) { if (en.isIntersecting) { countUp(en.target); io.unobserve(en.target); } });
		}, { threshold: .2 });
		els.forEach(function (el) { io.observe(el); });
	}
	window.EG.counters = observeCounters;

	/* ---------------- Gráficas (Chart.js) ---------------- */
	function cssVar(el, name, fallback) { var v = getComputedStyle(el).getPropertyValue(name).trim(); return v || fallback; }
	function mix(hex, amt) { // aclara (amt>0) u oscurece (amt<0) un color hex
		var c = hex.replace('#', ''); if (c.length === 3) c = c.split('').map(function (x) { return x + x; }).join('');
		var n = parseInt(c, 16), r = n >> 16, g = (n >> 8) & 255, b = n & 255;
		var t = amt < 0 ? 0 : 255, p = Math.abs(amt);
		return 'rgb(' + Math.round((t - r) * p + r) + ',' + Math.round((t - g) * p + g) + ',' + Math.round((t - b) * p + b) + ')';
	}
	function alpha(hex, a) {
		var c = hex.replace('#', ''); if (c.length === 3) c = c.split('').map(function (x) { return x + x; }).join('');
		var n = parseInt(c, 16); return 'rgba(' + (n >> 16) + ',' + ((n >> 8) & 255) + ',' + (n & 255) + ',' + a + ')';
	}
	function loadChartJs(cb) {
		if (window.Chart) return cb();
		if (!window.EG_CHART_SRC) return;
		var s = document.createElement('script');
		s.src = window.EG_CHART_SRC; s.onload = cb;
		document.head.appendChild(s);
	}
	function renderCharts(root) {
		var canvases = $$('canvas[data-eg-chart]', root).filter(function (c) { return !c.__eg; });
		if (!canvases.length) return;
		loadChartJs(function () {
			var Chart = window.Chart;
			var dark = html.classList.contains('sui-dark');
			var text = dark ? '#C3CFD3' : '#4F5E64', grid = dark ? 'rgba(255,255,255,.06)' : 'rgba(24,37,43,.07)';
			Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
			Chart.defaults.font.size = 12;
			Chart.defaults.color = text;
			canvases.forEach(function (cv) {
				cv.__eg = true;
				var cfg; try { cfg = JSON.parse(cv.getAttribute('data-eg-chart')); } catch (e) { return; }
				var base = dark ? '#5FA9C4' : '#1F6F8B'; // Petróleo: las gráficas usan la paleta de la marca, no el color del área
				
				var ctx = cv.getContext('2d');
				var palette = [base, '#7FB7C9', '#B35A3B', '#B8964A', '#4F5E64', '#B0687E', '#3D5A80'];
				var tooltip = {
					backgroundColor: '#18252B', padding: 10, cornerRadius: 10, titleFont: { weight: '700' }, boxPadding: 4,
					callbacks: { label: function (it) { var f = (it.dataset && it.dataset._fmt) || cfg.format || 'int'; return ' ' + (it.dataset.label || it.label || '') + ': ' + fmt(it.parsed.y !== undefined && it.parsed.y !== null && typeof it.parsed === 'object' ? it.parsed.y : it.parsed, f); } }
				};
				if (cfg.series) { // tendencia
					var hasY1 = cfg.series.some(function (s) { return s.axis === 'y1'; });
					var ds = cfg.series.map(function (s, i) {
						var col = palette[i % palette.length];
						var g = ctx.createLinearGradient(0, 0, 0, cv.parentNode.clientHeight || 280);
						g.addColorStop(0, alpha(col.indexOf('#') === 0 ? col : base, .9)); g.addColorStop(1, alpha(col.indexOf('#') === 0 ? col : base, .35));
						var isLine = s.type === 'line';
						return {
							type: isLine ? 'line' : 'bar', label: s.name, data: s.data, yAxisID: s.axis === 'y1' ? 'y1' : 'y', _fmt: s.format || 'int',
							backgroundColor: isLine ? alpha(i === 0 ? base : '#B35A3B', .12) : col,
							borderColor: isLine ? (i === 0 ? base : '#B35A3B') : 'transparent',
							borderWidth: isLine ? 2.5 : 0, borderRadius: 6, borderSkipped: false, maxBarThickness: 26,
							tension: .38, fill: isLine && !hasY1, pointRadius: 0, pointHoverRadius: 5, pointBackgroundColor: '#fff', pointBorderWidth: 2,
							order: isLine ? 0 : 1
						};
					});
					new Chart(cv, {
						data: { labels: cfg.labels, datasets: ds },
						options: {
							responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
							animation: { duration: 1100, easing: 'easeOutQuart', delay: function (c) { return c.type === 'data' && c.mode === 'default' ? c.dataIndex * 18 : 0; } },
							plugins: { legend: { display: ds.length > 1, position: 'top', align: 'end', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 14 } }, tooltip: tooltip },
							scales: {
								x: { grid: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 12 }, border: { display: false } },
								y: { beginAtZero: true, grid: { color: grid }, border: { display: false }, ticks: { precision: 0, callback: function (v) { return fmt(v, ds[0]._fmt === 'money' ? 'money' : (Math.abs(v) < 10 && v % 1 ? 'dec' : 'int')); }, maxTicksLimit: 6 } },
								y1: { display: hasY1, position: 'right', beginAtZero: true, grid: { display: false }, border: { display: false }, ticks: { maxTicksLimit: 6, callback: function (v) { var s2 = ds.filter(function (d) { return d.yAxisID === 'y1'; })[0]; return fmt(v, s2 && s2._fmt === 'money' ? 'money' : (s2 && s2._fmt === 'pct' ? 'pct' : 'int')); } } }
							}
						}
					});
				} else if (cfg.type === 'doughnut') {
					var cols = cfg.data.map(function (_, i) { return [base, '#7FB7C9', '#B35A3B', '#B8964A', '#4F5E64', '#B0687E', '#3D5A80'][i % 7]; });
					new Chart(cv, {
						type: 'doughnut',
						data: { labels: cfg.labels, datasets: [{ data: cfg.data, backgroundColor: cols, borderColor: dark ? '#18252B' : '#fff', borderWidth: 3, hoverOffset: 8 }] },
						options: {
							responsive: true, maintainAspectRatio: false, cutout: '66%',
							animation: { animateRotate: true, duration: 1200, easing: 'easeOutQuart' },
							plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, padding: 12 } }, tooltip: tooltip }
						}
					});
				} else { // barras horizontales (ranking)
					var g2 = ctx.createLinearGradient(0, 0, cv.parentNode.clientWidth || 400, 0);
					g2.addColorStop(0, alpha(base, .55)); g2.addColorStop(1, base);
					new Chart(cv, {
						type: 'bar',
						data: { labels: cfg.labels, datasets: [{ data: cfg.data, label: cfg.title, _fmt: cfg.format, backgroundColor: g2, borderRadius: 8, borderSkipped: false, maxBarThickness: 22 }] },
						options: {
							indexAxis: 'y', responsive: true, maintainAspectRatio: false,
							animation: { duration: 1100, easing: 'easeOutQuart', delay: function (c) { return c.type === 'data' ? c.dataIndex * 70 : 0; } },
							plugins: { legend: { display: false }, tooltip: tooltip },
							scales: {
								x: { beginAtZero: true, grid: { color: grid }, border: { display: false }, ticks: { precision: 0, maxTicksLimit: 5, callback: function (v) { return fmt(v, cfg.format === 'money' ? 'money' : 'int'); } } },
								y: { grid: { display: false }, border: { display: false }, ticks: { font: { weight: '600' } } }
							}
						}
					});
				}
			});
		});
	}
	window.EG.charts = renderCharts;

	function onReady(fn) { document.readyState !== 'loading' ? fn() : document.addEventListener('DOMContentLoaded', fn); }
	bindDataTables();
	onReady(function () {
		setTimeout(function () { labelButtons(document); }, 0);
		observeCounters(document);
		renderCharts(document);
		// Tablas simples (sin DataTables)
		$$('.page-section table.table').forEach(function (t) { if (!t.classList.contains('dataTable')) enhanceRows(t); });
	});
	window.addEventListener('load', function () { labelButtons(document); });
})();
