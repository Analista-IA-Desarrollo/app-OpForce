/*
 * EcoGestion · Números y unidades de medida
 *
 * Lo que dice config/medidas.php (llega como window.EG_MEDIDAS) se aplica a TODA la plataforma:
 *  - Formularios: cada campo numérico muestra puntos de mil mientras se escribe (1.250.000,5).
 *    Si el campo tiene unidad, la muestra (kg, gal, °C, $…) y, si tiene opciones, deja escoger
 *    en qué unidad escribir (g / kg / t, mm / cm / m…). Lo escrito se CONVIERTE a la unidad en que
 *    se guarda: el servidor recibe siempre el número limpio (2500.5) en su unidad base.
 *  - Tablas (DataTables): los números se ven con puntos de mil y su unidad; el encabezado dice la unidad.
 *  - Excel y PDF exportados desde las tablas: el Excel guarda números de verdad, con formato
 *    de miles y la unidad (se pueden sumar); el PDF los muestra formateados.
 *
 * Cómo funciona un campo: el <input> original (con su name, id y eventos) queda oculto y guarda
 * el valor real; delante se pone un campo visible que formatea. Lo que otros scripts hagan con el
 * original (.val(), eventos input/change) sigue funcionando.
 * Para dejar un campo sin formato: data-medida="no". Para indicar la medida en una vista:
 * data-medida="masa:kg:g,kg,t" (magnitud:unidad en que se guarda:opciones).
 */
(function () {
	'use strict';

	var C = window.EG_MEDIDAS || {};
	var MIL = C.miles || '.', DEC = C.decimal || ',';
	var MAG = C.magnitudes || {};
	var CAMPOS = C.campos || {};
	var PATRONES = (C.patrones || []).map(function (p) { return [new RegExp(p[0]), p[1]]; });
	var SIN_MILES = C.sinMiles ? new RegExp(C.sinMiles) : null;
	var cache = {};

	/* ───────────── Qué mide cada campo ───────────── */

	function columna(nombre) {
		var n = String(nombre || '');
		var m = /\[([^\[\]]+)\]$/.exec(n);
		if (m) n = m[1];
		return n.split('.').pop().toUpperCase();
	}
	function armar(d) {
		d = d || [];
		return { magnitud: d[0] || null, unidad: d[1] || null, opciones: (d[2] || []).slice(), decimales: d[3] == null ? null : d[3], miles: true };
	}
	/** Medida de una columna por su nombre: exacto, luego reglas; null si no se reconoce. */
	function campo(nombre, soloExacto) {
		var col = columna(nombre);
		if (!col) return null;
		var k = col + (soloExacto ? '|x' : '');
		if (k in cache) return cache[k];
		var r = null;
		if (CAMPOS[col]) r = armar(CAMPOS[col]);
		else if (!soloExacto) {
			if (SIN_MILES && SIN_MILES.test(col)) r = { magnitud: null, unidad: null, opciones: [], decimales: null, miles: false };
			else for (var i = 0; i < PATRONES.length; i++) if (PATRONES[i][0].test(col)) { r = armar(PATRONES[i][1]); break; }
		}
		return (cache[k] = r);
	}
	/** data-medida="masa:kg:g,kg,t" · "dinero" · "conteo:bultos" · "numero" · "no" */
	function desdeAtributo(a) {
		if (!a || a === 'no') return null;
		var p = a.split(':');
		if (p[0] === 'numero') return armar([]);
		if (p[0] === 'dinero' && !p[1]) p[1] = '$';
		var dec = /(?:^|:)dec=(\d+)/.exec(a);
		return armar([p[0], p[1] || null, p[2] ? p[2].split(',') : [], dec ? +dec[1] : null]);
	}

	/* ───────────── Unidades y conversión ───────────── */

	function info(mag, u) { return (MAG[mag] && MAG[mag].unidades && MAG[mag].unidades[u]) || null; }
	function convertir(v, desde, hacia, mag) {
		if (v === null || v === '' || isNaN(v)) return null;
		v = Number(v);
		if (!mag || desde === hacia) return v;
		var a = info(mag, desde), b = info(mag, hacia);
		if (!a || !b) return v;
		var ref = (v - (a.desfase || 0)) * a.factor;
		return ref / b.factor + (b.desfase || 0);
	}
	function redondear(n, dec) {
		var f = Math.pow(10, dec);
		return Math.round(Math.abs(n) * f + 1e-9) / f * (n < 0 ? -1 : 1);
	}
	function nombreUnidad(mag, u) { var i = info(mag, u); return i ? i.nombre : u; }

	/* ───────────── Formato ───────────── */

	function agrupar(enteros, miles) { return miles === false ? enteros : enteros.replace(/\B(?=(\d{3})+(?!\d))/g, MIL); }

	/**
	 * 1250000.5 → "1.250.000,5". dec = máximo de decimales (se quitan los ceros sobrantes),
	 * salvo fijos=true. Sin dec: hasta 2.
	 */
	function formatear(n, dec, fijos, miles) {
		if (n === null || n === '' || n === undefined || isNaN(n)) return '';
		n = Number(n);
		dec = dec == null ? 2 : dec;
		var s = redondear(n, dec).toFixed(dec);
		var neg = s.charAt(0) === '-';
		if (neg) s = s.slice(1);
		var p = s.split('.');
		var d = p[1] || '';
		if (!fijos) d = d.replace(/0+$/, '');
		var t = agrupar(p[0], miles) + (d ? DEC + d : '');
		return (neg && /[1-9]/.test(s) ? '-' : '') + t;
	}

	function conUnidad(texto, mag, u, html) {
		if (!u || texto === '') return texto;
		var i = info(mag, u) || {};
		var esc = function (x) { return String(x).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); };
		if (!html) return i.antes ? u + ' ' + texto : (u === '%' ? texto + '%' : texto + ' ' + u);
		var span = '<small class="eg-num-u" title="' + esc(nombreUnidad(mag, u)) + '">' + esc(u) + '</small>';
		return i.antes ? span + ' ' + esc(texto) : esc(texto) + (u === '%' ? '' : ' ') + span;
	}

	/** Número de una columna con su unidad (texto). */
	function medida(valor, nombreColumna, dec) {
		var sp = typeof nombreColumna === 'object' && nombreColumna ? nombreColumna : campo(nombreColumna);
		if (valor === null || valor === '' || isNaN(valor)) return valor == null ? '' : String(valor);
		if (!sp) return formatear(valor, dec);
		return conUnidad(formatear(valor, dec != null ? dec : decimalesVista(sp, valor), sp.magnitud === 'dinero', sp.miles), sp.magnitud, sp.unidad);
	}
	function decimalesVista(sp, v) {
		if (sp.decimales != null) return sp.decimales;
		if (sp.magnitud === 'dinero') return Math.abs(v - Math.round(v)) < 0.005 ? 0 : 2;
		return 2;
	}

	/**
	 * Lee lo que escribe o pega una persona: "1.250.000,5", "1,250,000.5", "$ 1.250.000", "2,5 t".
	 * Devuelve { n, unidad } (unidad si el texto la trae) o null.
	 */
	function leer(txt, mag) {
		var s = String(txt == null ? '' : txt).trim();
		if (!s) return null;
		var unidad = null;
		if (mag && MAG[mag]) {
			var us = Object.keys(MAG[mag].unidades).sort(function (a, b) { return b.length - a.length; });
			for (var i = 0; i < us.length; i++) {
				var u = us[i], re = new RegExp('(^|[\\d\\s])' + u.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\.?$', 'i');
				if (us[i] !== '$' && re.test(s)) { unidad = u; break; }
			}
		}
		var neg = /^\s*[-−]|^\(.*\)$/.test(s);
		s = s.replace(/[^\d.,]/g, '');
		if (!/\d/.test(s)) return null;
		var c = s.lastIndexOf(','), d = s.lastIndexOf('.');
		var nc = (s.match(/,/g) || []).length, nd = (s.match(/\./g) || []).length;
		var ent, dec = '';
		if (c >= 0 && d >= 0) {
			var sep = c > d ? ',' : '.';
			var k = s.lastIndexOf(sep);
			ent = s.slice(0, k); dec = s.slice(k + 1);
		} else if (c >= 0 || d >= 0) {
			var ch = c >= 0 ? ',' : '.', cnt = c >= 0 ? nc : nd, pos = c >= 0 ? c : d;
			var tras = s.slice(pos + 1);
			// Varias veces el mismo signo, o un solo punto seguido de 3 cifras: son miles.
			if (cnt > 1 || (ch === '.' && tras.length === 3)) { ent = s; dec = ''; }
			else { ent = s.slice(0, pos); dec = tras; }
		} else ent = s;
		ent = ent.replace(/[.,]/g, '');
		var n = Number((ent || '0') + (dec ? '.' + dec : ''));
		if (isNaN(n)) return null;
		return { n: neg ? -n : n, unidad: unidad };
	}

	/* ───────────── Formularios ───────────── */

	var VALOR = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');
	var guardadas = (function () { try { return JSON.parse(localStorage.getItem('eg-unidades') || '{}'); } catch (e) { return {}; } })();
	function recordar(col, u) { guardadas[col] = u; try { localStorage.setItem('eg-unidades', JSON.stringify(guardadas)); } catch (e) { /* sin almacenamiento */ } }

	function decimalesDeStep(el) {
		var s = el.getAttribute('step');
		if (!s) return 0;
		if (s === 'any') return 6;
		var e = /e-(\d+)/i.exec(s);
		if (e) return +e[1];
		var m = /\.(\d+)/.exec(s);
		return m ? m[1].replace(/0+$/, '').length : 0;
	}
	function esReact(el) { for (var k in el) if (k.indexOf('__react') === 0) return true; return false; }

	function especDeInput(el) {
		if (el.closest('[data-medida="no"], .eg-sin-numero, .dataTables_filter, .select2-container, .cp-qty')) return null;
		var a = el.getAttribute('data-medida');
		if (a === 'no') return null;
		var sp = a ? desdeAtributo(a) : null;
		if (!sp) {
			var n = el.name || el.id;
			// Campos de texto: solo los que config/medidas.php nombra exactamente (no por reglas).
			sp = el.type === 'number' ? campo(n) : campo(n, true);
			if (!sp && el.type === 'number') sp = armar([]);
		}
		if (!sp || sp.miles === false) return null;
		return sp;
	}

	function mejorar(el) {
		if (el.__egNum || el.type === 'hidden' || esReact(el)) return;
		var sp = especDeInput(el);
		if (!sp) return;
		el.__egNum = true;

		var col = columna(el.name || el.id);
		var conv = !!(sp.magnitud && MAG[sp.magnitud] && sp.opciones.length > 1);
		var baseDec = el.type === 'number' && el.hasAttribute('step') ? decimalesDeStep(el)
			: (sp.decimales != null ? sp.decimales : (el.type === 'number' ? 0 : 2));
		if (el.type === 'number' && !el.hasAttribute('step') && baseDec > 0) el.setAttribute('step', 'any');
		var min = el.getAttribute('min');
		var negativos = !(min !== null && min !== '' && Number(min) >= 0);
		var unidad = conv && guardadas[col] && sp.opciones.indexOf(guardadas[col]) >= 0 ? guardadas[col] : sp.unidad;

		// Campo visible
		var ver = document.createElement('input');
		ver.type = 'text';
		ver.className = (el.className || '').replace(/\beg-num-real\b/g, '') + ' eg-num';
		ver.autocomplete = 'off';
		ver.spellcheck = false;
		// Teclado del celular: numérico con coma (la temperatura necesita el signo menos).
		if (sp.magnitud !== 'temperatura') ver.setAttribute('inputmode', baseDec > 0 || conv ? 'decimal' : 'numeric');
		['placeholder', 'title', 'aria-label', 'style'].forEach(function (a) { if (el.hasAttribute(a)) ver.setAttribute(a, el.getAttribute(a)); });
		if (ver.placeholder === '$') ver.removeAttribute('placeholder');
		if (el.id) ver.setAttribute('data-eg-de', el.id);

		var envoltura = document.createElement('span');
		envoltura.className = 'eg-num-wrap' + (el.closest('.input-group') ? ' eg-num-wrap--grupo' : '');
		envoltura.appendChild(ver);

		var selector = null, sufijo = null;
		var antes = !!(sp.unidad && (info(sp.magnitud, sp.unidad) || {}).antes);
		if (conv) {
			selector = document.createElement('select');
			selector.className = 'eg-num-unidad';
			selector.setAttribute('aria-label', 'Unidad de ' + (MAG[sp.magnitud].nombre || 'medida').toLowerCase());
			selector.tabIndex = -1;
			sp.opciones.forEach(function (u) {
				var o = document.createElement('option');
				o.value = u; o.textContent = u; o.title = nombreUnidad(sp.magnitud, u);
				selector.appendChild(o);
			});
			selector.value = unidad;
			envoltura.appendChild(selector);
			envoltura.classList.add('eg-num-wrap--sel');
			// Espacio para la unidad según su largo (el número nunca queda debajo de la unidad)
			envoltura.style.setProperty('--eg-u-ch', Math.max.apply(null, sp.opciones.map(function (u) { return String(u).length; })));
		} else if (sp.unidad) {
			sufijo = document.createElement('span');
			sufijo.className = 'eg-num-suf' + (antes ? ' eg-num-suf--antes' : '');
			sufijo.textContent = sp.unidad;
			sufijo.title = nombreUnidad(sp.magnitud, sp.unidad);
			if (antes) envoltura.insertBefore(sufijo, ver); else envoltura.appendChild(sufijo);
			envoltura.classList.add(antes ? 'eg-num-wrap--antes' : 'eg-num-wrap--suf');
			envoltura.style.setProperty('--eg-u-ch', String(sp.unidad).length);
		}
		var nota = document.createElement('small');
		nota.className = 'eg-num-nota';
		nota.hidden = true;

		el.parentNode.insertBefore(envoltura, el);
		el.parentNode.insertBefore(nota, el.nextSibling);
		el.classList.add('eg-num-real');
		el.setAttribute('tabindex', '-1');
		el.setAttribute('aria-hidden', 'true');
		el.__egProxy = ver;
		envoltura.__egReal = el;
		ver.__egReal = el;

		function decU(u) {
			if (!conv || u === sp.unidad) return baseDec;
			var a = info(sp.magnitud, u), b = info(sp.magnitud, sp.unidad);
			return Math.max(0, Math.min(6, baseDec + Math.round(Math.log(a.factor / b.factor) / Math.LN10)));
		}
		function aTexto(n) {
			if (n === null || isNaN(n)) return '';
			var s = redondear(n, baseDec).toFixed(baseDec);
			if (s.indexOf('.') >= 0) s = s.replace(/0+$/, '').replace(/\.$/, '');
			return s === '-0' ? '0' : s;
		}

		var escribiendo = false, despachando = false;
		function guardar(v) { escribiendo = true; VALOR.set.call(el, v); escribiendo = false; }

		// Lo que otros scripts pongan con .val() o el.value se refleja en el campo visible.
		try {
			Object.defineProperty(el, 'value', {
				configurable: true,
				get: function () { return VALOR.get.call(this); },
				set: function (v) { VALOR.set.call(this, v); if (!escribiendo) pintar(); }
			});
		} catch (e) { /* navegador antiguo */ }

		function pintar() {
			var crudo = VALOR.get.call(el);
			if (crudo === '' || crudo == null) { ver.value = ''; notar(null); validar(); return; }
			var n = Number(crudo);
			if (isNaN(n)) {
				// Texto heredado (p. ej. «1,20 m»): se interpreta y se pasa a la unidad base.
				var l = leer(crudo, sp.magnitud);
				if (!l) { ver.value = crudo; return; }
				n = l.unidad && conv ? convertir(l.n, l.unidad, sp.unidad, sp.magnitud) : l.n;
				guardar(aTexto(n));
			}
			ver.value = formatear(conv ? convertir(n, sp.unidad, unidad, sp.magnitud) : n, decU(unidad), false, sp.miles);
			notar(n);
			validar();
		}
		function notar(base) {
			if (!conv || unidad === sp.unidad || base === null || isNaN(base)) { nota.hidden = true; return; }
			nota.hidden = false;
			nota.textContent = 'Se guarda: ' + conUnidad(formatear(base, baseDec), sp.magnitud, sp.unidad);
		}
		function validar() {
			var v = el.validity, msg = '';
			if (v && !v.valid) {
				var u = conv ? unidad : sp.unidad;
				var en = function (x) { return conUnidad(formatear(conv ? convertir(Number(x), sp.unidad, unidad, sp.magnitud) : Number(x), decU(unidad)), sp.magnitud, u); };
				if (v.valueMissing) msg = 'Completa este campo.';
				else if (v.rangeUnderflow) msg = 'Debe ser mínimo ' + en(el.min) + '.';
				else if (v.rangeOverflow) msg = 'Debe ser máximo ' + en(el.max) + '.';
				else msg = el.validationMessage || 'Valor no válido.';
			}
			ver.setCustomValidity(msg);
		}
		function avisar(ev) {
			despachando = true;
			try { el.dispatchEvent(new Event(ev, { bubbles: true })); } finally { despachando = false; }
		}

		// Formato mientras se escribe, conservando la posición del cursor.
		function enVivo(decimalEn) {
			var v = ver.value, pos = ver.selectionStart == null ? v.length : ver.selectionStart;
			var dec = decU(unidad);
			var signo = '', ent = '', fr = '', hayComa = false, cuenta = 0, antesCursor = 0;
			for (var i = 0; i < v.length; i++) {
				var ch = v.charAt(i), util = false;
				if (/\d/.test(ch)) {
					if (hayComa) { if (fr.length < dec) { fr += ch; util = true; } } else if ((ent + fr).length < 15) { ent += ch; util = true; }
				} else if ((ch === DEC || i === decimalEn) && !hayComa && dec > 0) { hayComa = true; util = true; }
				else if ((ch === '-' || ch === '−') && !signo && !ent && !hayComa && negativos) { signo = '-'; util = true; }
				if (util) { cuenta++; if (i < pos) antesCursor++; }
			}
			ent = ent.replace(/^0+(?=\d)/, '');
			if (hayComa && !ent) ent = '0';
			var t = signo + agrupar(ent, sp.miles) + (hayComa ? DEC + fr : '');
			ver.value = t;
			// Cursor: después del mismo número de caracteres útiles.
			var n = 0, p = 0;
			while (p < t.length && n < antesCursor) { if (t.charAt(p) !== MIL || sp.miles === false) n++; p++; }
			if (document.activeElement === ver) try { ver.setSelectionRange(p, p); } catch (e) { /* nada */ }
		}
		function tomar() {
			var s = ver.value.split(MIL).join('').replace(DEC, '.');
			var x = /\d/.test(s) ? Number(s) : null;
			var n = x === null || isNaN(x) ? null : (conv ? convertir(x, unidad, sp.unidad, sp.magnitud) : x);
			guardar(n === null ? '' : aTexto(n));
			notar(n === null ? null : redondear(n, baseDec));
			validar();
		}

		var marcaDecimal = -1;
		ver.addEventListener('keydown', function (e) {
			if (e.ctrlKey || e.metaKey || e.altKey) return;
			if (e.key === '.' || e.key === ',' || e.key === 'Decimal') {
				e.preventDefault();
				if (decU(unidad) === 0) { nota.hidden = false; nota.textContent = 'Este campo es de números enteros.'; setTimeout(function () { notar(Number(VALOR.get.call(el)) || null); }, 1600); return; }
				if (ver.value.indexOf(DEC) >= 0) return;
				var a = ver.selectionStart, b = ver.selectionEnd;
				ver.value = ver.value.slice(0, a) + DEC + ver.value.slice(b);
				ver.setSelectionRange(a + 1, a + 1);
				ver.dispatchEvent(new Event('input', { bubbles: true }));
			} else if (e.key.length === 1 && !/[\d\-−]/.test(e.key)) {
				e.preventDefault();
			} else if ((e.key === 'Delete' || e.key === 'Backspace') && ver.selectionStart === ver.selectionEnd) {
				// Borrar sobre un punto de mil borra la cifra de al lado.
				var i = ver.selectionStart;
				if (e.key === 'Delete' && ver.value.charAt(i) === MIL) ver.setSelectionRange(i + 1, i + 1);
				if (e.key === 'Backspace' && i > 0 && ver.value.charAt(i - 1) === MIL) ver.setSelectionRange(i - 1, i - 1);
			}
		});
		ver.addEventListener('input', function (e) {
			// En el celular el teclado puede escribir un punto: se toma como coma decimal.
			marcaDecimal = e && e.data && (e.data === '.' || e.data === ',') ? (ver.selectionStart || 1) - 1 : -1;
			enVivo(marcaDecimal);
			tomar();
			avisar('input');
		});
		ver.addEventListener('paste', function (e) {
			var t = (e.clipboardData || window.clipboardData).getData('text');
			var l = leer(t, sp.magnitud);
			if (!l) { e.preventDefault(); return; }
			e.preventDefault();
			if (l.unidad && conv && sp.opciones.indexOf(l.unidad) >= 0) cambiarUnidad(l.unidad, true);
			var n = l.unidad && conv && sp.opciones.indexOf(l.unidad) < 0 ? convertir(l.n, l.unidad, unidad, sp.magnitud) : l.n;
			ver.value = formatear(n, decU(unidad), false, sp.miles);
			tomar();
			avisar('input'); avisar('change');
		});
		ver.addEventListener('change', function () { avisar('change'); });
		ver.addEventListener('keyup', function () { avisar('keyup'); });
		ver.addEventListener('blur', function () {
			if (/[,\-]$/.test(ver.value) || ver.value === '-') { ver.value = ver.value.replace(/[,\-]+$/, ''); tomar(); }
			pintar();
			despachando = true;
			try { el.dispatchEvent(new Event('blur')); el.dispatchEvent(new Event('focusout', { bubbles: true })); } finally { despachando = false; }
		});

		function cambiarUnidad(u, sinRepintar) {
			unidad = u;
			if (selector) selector.value = u;
			recordar(col, u);
			if (!sinRepintar) pintar();
		}
		if (selector) selector.addEventListener('change', function () { cambiarUnidad(selector.value); ver.focus(); });

		// Otros scripts que cambian el original y avisan con eventos (stepUp, cálculos…).
		['input', 'change'].forEach(function (ev) { el.addEventListener(ev, function () { if (!despachando) pintar(); }); });

		// Estado del original: deshabilitado, solo lectura, oculto.
		function espejo() {
			ver.disabled = el.disabled;
			ver.readOnly = el.readOnly;
			if (selector) selector.disabled = el.disabled || el.readOnly;
			envoltura.style.display = el.style.display === 'none' ? 'none' : '';
		}
		espejo();
		if (window.MutationObserver) new MutationObserver(function (ms) {
			espejo();
			if (ms.some(function (m) { return m.attributeName === 'value' || m.attributeName === 'min' || m.attributeName === 'max'; })) pintar();
		}).observe(el, { attributes: true, attributeFilter: ['disabled', 'readonly', 'style', 'value', 'min', 'max', 'required'] });

		var form = el.form;
		if (form) form.addEventListener('reset', function () { setTimeout(pintar, 0); });

		pintar();
	}

	var SEL = 'input[type=number], input[data-medida], input[type=text][name]';
	function revisar(raiz) {
		raiz = raiz || document;
		if (raiz.classList && raiz.classList.contains('eg-num-wrap') && !raiz.__egReal) { raiz.remove(); return; }
		if (raiz.classList && raiz.classList.contains('eg-num-nota')) return;
		// Copias (clonadas con el original) que quedaron sueltas.
		Array.prototype.forEach.call(raiz.querySelectorAll ? raiz.querySelectorAll('.eg-num-wrap') : [], function (w) { if (!w.__egReal) w.remove(); });
		Array.prototype.forEach.call(raiz.querySelectorAll ? raiz.querySelectorAll('.eg-num-nota') : [], function (n) { if (!n.previousElementSibling || !n.previousElementSibling.__egNum) n.remove(); });
		var lista = [];
		if (raiz.matches && raiz.matches(SEL)) lista.push(raiz);
		if (raiz.querySelectorAll) lista = lista.concat(Array.prototype.slice.call(raiz.querySelectorAll(SEL)));
		lista.forEach(function (el) {
			if (!el.__egNum && el.classList.contains('eg-num-real')) { el.classList.remove('eg-num-real'); el.removeAttribute('tabindex'); el.removeAttribute('aria-hidden'); }
			if (el.type === 'text' && !el.hasAttribute('data-medida') && !campo(el.name, true)) return;
			mejorar(el);
		});
	}
	window.addEventListener('pageshow', function () { /* volver con el botón atrás: repintar valores */ document.querySelectorAll('.eg-num-real').forEach(function (el) { if (el.__egProxy) el.dispatchEvent(new Event('change')); }); });

	function iniciar() {
		revisar(document);
		if (window.MutationObserver) {
			var pend = [];
			var t = null;
			new MutationObserver(function (ms) {
				ms.forEach(function (m) { Array.prototype.forEach.call(m.addedNodes, function (n) { if (n.nodeType === 1) pend.push(n); }); });
				if (pend.length && !t) t = setTimeout(function () { var p = pend; pend = []; t = null; p.forEach(function (n) { if (n.isConnected) revisar(n); }); }, 0);
			}).observe(document.body, { childList: true, subtree: true });
		}
		// Clic en la etiqueta: lleva al campo visible.
		document.addEventListener('click', function (e) {
			var l = e.target.closest && e.target.closest('label[for]');
			if (!l) return;
			var el = document.getElementById(l.getAttribute('for'));
			if (el && el.__egProxy) { e.preventDefault(); el.__egProxy.focus(); }
		});
		tablas();
		if (window.jQuery && window.jQuery.fn.dataTable) window.jQuery.fn.dataTable.tables().forEach(function (t) { try { pintarTabla(window.jQuery(t).DataTable().settings()[0]); } catch (x) { /* nada */ } });
	}

	/* ───────────── Tablas, Excel y PDF ───────────── */

	function especsTabla(settings) {
		if (settings.__egMed) return settings.__egMed;
		return (settings.__egMed = settings.aoColumns.map(function (c) {
			if (c.className && /col-id/.test(c.className)) return null;
			var n = c.sName || (typeof c.mData === 'string' ? c.mData : '');
			if (!n || n === 'action') return null;
			var sp = campo(n);
			return sp && sp.miles !== false ? sp : null;
		}));
	}
	var NUM = /^-?\d+(\.\d+)?$/;

	function celda(td, sp) {
		if (td.__egTexto !== undefined && td.__egTexto === td.textContent) return;
		if (td.children.length) return;
		var t = (td.textContent || '').trim();
		if (!NUM.test(t)) return;
		var n = Number(t);
		td.innerHTML = conUnidad(formatear(n, decimalesVista(sp, n), sp.magnitud === 'dinero', sp.miles), sp.magnitud, sp.unidad, true);
		td.classList.add('eg-num-celda');
		td.setAttribute('data-eg-valor', t);
		td.__egTexto = td.textContent;
	}
	function cabecera(th, sp) {
		if (!th || th.__egU || !sp.unidad) return;
		th.__egU = true;
		var txt = ' ' + (th.textContent || '').toLowerCase().replace(/[()\[\]:.]/g, ' ').replace(/\s+/g, ' ') + ' ';
		var u = sp.unidad.toLowerCase();
		if (txt.indexOf(' ' + u + ' ') >= 0) return;
		if (sp.magnitud === 'conteo' && txt.indexOf(u.slice(0, 4)) >= 0) return;
		th.insertAdjacentHTML('beforeend', ' <span class="eg-num-uh" title="' + nombreUnidad(sp.magnitud, sp.unidad) + '">(' + sp.unidad + ')</span>');
	}

	function excel(xlsx, config, dt) {
		var hoja = xlsx.xl.worksheets['sheet1.xml'], estilos = xlsx.xl['styles.xml'];
		var specs = especsTabla(dt.settings()[0]);
		var eo = config.exportOptions || {};
		var cols = dt.columns(eo.columns === undefined ? '' : eo.columns).indexes().toArray();
		var filas = hoja.getElementsByTagName('row');
		var nc = cols.length, inicio = -1;
		for (var r = 0; r < filas.length; r++) {
			var cs = filas[r].getElementsByTagName('c');
			if (cs.length === nc && Array.prototype.every.call(cs, function (c) { return c.getAttribute('t') === 'inlineStr'; })) { inicio = r + 1; break; }
		}
		if (inicio < 0) return;
		var letraA = function (ref) { var l = /^[A-Z]+/.exec(ref)[0], n = 0; for (var i = 0; i < l.length; i++) n = n * 26 + (l.charCodeAt(i) - 64); return n - 1; };
		// ¿Qué columnas tienen decimales?
		var conDec = {};
		for (r = inicio; r < filas.length; r++) Array.prototype.forEach.call(filas[r].getElementsByTagName('c'), function (c) {
			var v = c.getElementsByTagName('v')[0];
			if (v && Math.abs(Number(v.textContent) % 1) > 1e-9) conDec[letraA(c.getAttribute('r'))] = true;
		});
		var ns = estilos.documentElement.namespaceURI;
		var numFmts = estilos.getElementsByTagName('numFmts')[0];
		if (!numFmts) { numFmts = estilos.createElementNS(ns, 'numFmts'); numFmts.setAttribute('count', '0'); estilos.documentElement.insertBefore(numFmts, estilos.documentElement.firstChild); }
		var xfs = estilos.getElementsByTagName('cellXfs')[0];
		var hechos = {};
		function estilo(codigo) {
			if (hechos[codigo] != null) return hechos[codigo];
			var id = 300 + Object.keys(hechos).length;
			var f = estilos.createElementNS(ns, 'numFmt');
			f.setAttribute('numFmtId', id); f.setAttribute('formatCode', codigo);
			numFmts.appendChild(f); numFmts.setAttribute('count', numFmts.getElementsByTagName('numFmt').length);
			var x = estilos.createElementNS(ns, 'xf');
			var attrs = { numFmtId: id, fontId: 0, fillId: 0, borderId: 0, xfId: 0, applyNumberFormat: 1 };
			Object.keys(attrs).forEach(function (a) { x.setAttribute(a, attrs[a]); });
			xfs.appendChild(x);
			var n = xfs.getElementsByTagName('xf').length;
			xfs.setAttribute('count', n);
			return (hechos[codigo] = n - 1);
		}
		function codigo(sp, k) {
			var dec = sp.decimales != null ? sp.decimales : (conDec[k] ? 2 : 0);
			var base = '#,##0' + (dec ? '.' + new Array(dec + 1).join('0') : '');
			if (!sp.unidad) return base;
			var i = info(sp.magnitud, sp.unidad) || {};
			if (i.antes) return '"' + sp.unidad + ' "' + base;
			return base + (sp.unidad === '%' ? '"%"' : '" ' + sp.unidad + '"');
		}
		for (r = inicio; r < filas.length; r++) Array.prototype.forEach.call(filas[r].getElementsByTagName('c'), function (c) {
			var k = letraA(c.getAttribute('r'));
			var sp = specs[cols[k]];
			var tipo = c.getAttribute('t');
			if (!sp || !c.getElementsByTagName('v')[0] || (tipo && tipo !== 'n')) return;
			c.setAttribute('s', estilo(codigo(sp, k)));
		});
	}

	function pdf(doc, config, dt) {
		var specs = especsTabla(dt.settings()[0]);
		var eo = config.exportOptions || {};
		var cols = dt.columns(eo.columns === undefined ? '' : eo.columns).indexes().toArray();
		(doc.content || []).forEach(function (bloque) {
			if (!bloque.table || !bloque.table.body) return;
			bloque.table.body.forEach(function (fila, r) {
				if (r === 0 && config.header !== false) return;
				fila.forEach(function (c, k) {
					var sp = specs[cols[k]];
					var t = c && typeof c === 'object' ? c.text : c;
					if (!sp || !NUM.test(String(t).trim())) return;
					var n = Number(t), txt = conUnidad(formatear(n, decimalesVista(sp, n), sp.magnitud === 'dinero', sp.miles), sp.magnitud, sp.unidad);
					if (typeof c === 'object') { c.text = txt; c.alignment = 'right'; } else fila[k] = { text: txt, alignment: 'right' };
				});
			});
		});
	}

	function extenderExportes() {
		var $ = window.jQuery;
		var B = $ && $.fn.dataTable && $.fn.dataTable.ext && $.fn.dataTable.ext.buttons;
		if (!B || B.__egNum) return;
		B.__egNum = true;
		[['excelHtml5', excel], ['pdfHtml5', pdf]].forEach(function (p) {
			var b = B[p[0]];
			if (!b) return;
			var previo = b.customize;
			b.customize = function () {
				if (previo) previo.apply(this, arguments);
				try { p[1].apply(this, arguments); } catch (e) { if (window.console) console.warn('EcoGestion · números en exportación', e); }
			};
		});
	}

	function pintarTabla(settings) {
		var api = new window.jQuery.fn.dataTable.Api(settings);
		especsTabla(settings).forEach(function (sp, i) {
			if (!sp) return;
			cabecera(api.column(i).header(), sp);
			if (!api.column(i).visible()) return;
			api.column(i, { page: 'current' }).nodes().each(function (td) { celda(td, sp); });
		});
	}
	var tablasListas = false;
	function tablas() {
		var $ = window.jQuery;
		if (!$ || tablasListas) return;
		tablasListas = true;
		extenderExportes();
		$(document).on('preInit.dt', extenderExportes);
		$(document).on('draw.dt', function (e, settings) { try { pintarTabla(settings); } catch (x) { /* tabla sin columnas */ } });
		// Tablas que ya se dibujaron antes de cargar este archivo.
		if ($.fn.dataTable) $.fn.dataTable.tables().forEach(function (t) { try { pintarTabla($(t).DataTable().settings()[0]); } catch (x) { /* nada */ } });
	}
	tablas();

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar); else iniciar();

	window.EG = window.EG || {};
	window.EG.numeros = { formatear: formatear, leer: leer, campo: campo, convertir: convertir, medida: medida, revisar: revisar };
})();
