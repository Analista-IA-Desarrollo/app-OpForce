/*
 * INDEGA nativo · utilidades comunes de las pantallas (panel y app de piso).
 * Sin frameworks: las pantallas piden el estado al servidor (Laravel) y lo pintan con plantillas.
 * El tiempo real llega por Reverb (canal privado indega.bodega.{id}); si no hay conexión,
 * cada pantalla refresca sola cada pocos segundos.
 */
(function () {
	'use strict';
	var IDG = (window.IDG = window.IDG || {});

	// ─── HTML seguro ────────────────────────────────────────────────────────
	var MAP = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
	IDG.esc = function (s) { return s === null || s === undefined ? '' : String(s).replace(/[&<>"']/g, function (c) { return MAP[c]; }); };
	/** Placa escrita siempre igual (misma regla que Apoyo/Placa.php): mayúsculas, sin espacios, guiones ni puntos. */
	IDG.placa = function (s) { return String(s === null || s === undefined ? '' : s).toUpperCase().replace(/[^A-Z0-9]/g, ''); };
	/**
	 * Posición del pallet en el camión (misma regla que Servicios/Despacho/PosicionPallet.php). MARB_PALLET no es un
	 * número: A/C = lado, 1..5 = bahía desde la cabina, -I abajo / -S arriba (sin sufijo = altura completa), SUELTOS aparte.
	 */
	IDG.posicion = function (codigo) {
		var c = String(codigo === null || codigo === undefined ? '' : codigo).toUpperCase().replace(/\s+/g, '').replace(/[_–—.]/g, '-');
		var m = /^([AC])([1-9]\d?)-?([IS])$/.exec(c);
		if (m) c = m[1] + m[2] + '-' + m[3];
		if (/^SUELTOS?$/.test(c)) c = 'SUELTOS';
		var p = { codigo: c, lado: null, bahia: null, nivel: null, suelto: false, valido: false };
		if (c === 'SUELTOS') return Object.assign(p, { suelto: true, valido: true, etiqueta: 'Sueltos (aparte)', corta: 'Sueltos', grupo: 1 });
		m = /^([AC])([1-9]\d?)(?:-([IS]))?$/.exec(c);
		if (m && +m[2] >= 1 && +m[2] <= 5) {
			var nivel = m[3] === 'I' ? 'inferior' : m[3] === 'S' ? 'superior' : 'completo', donde = { inferior: ' · abajo', superior: ' · arriba', completo: '' }[nivel];
			return Object.assign(p, { lado: m[1], bahia: +m[2], nivel: nivel, valido: true, etiqueta: 'Bahía ' + m[2] + ' · lado ' + m[1] + donde, corta: 'B' + m[2] + ' ' + m[1] + donde, grupo: 0 });
		}
		return Object.assign(p, { etiqueta: c ? 'Posición «' + c + '» sin interpretar' : 'Sin posición', corta: c || 'Sin posición', grupo: 3 });
	};
	/** Orden de cargue por los costados: bahía 1→5, lado A y luego C, abajo/completo antes que arriba; sueltos y lo inválido al final. */
	IDG.compararPosicion = function (a, b) {
		var k = function (x) { var p = IDG.posicion(x); return [p.grupo, p.bahia || 99, p.lado === null ? 9 : p.lado === 'A' ? 0 : 1, p.nivel === 'superior' ? 1 : p.nivel ? 0 : 9, p.codigo]; };
		var x = k(a), y = k(b);
		for (var i = 0; i < x.length; i++) if (x[i] !== y[i]) return x[i] < y[i] ? -1 : 1;
		return 0;
	};
	/** Three.js se carga una sola vez y solo cuando se abre una vista 3D (Ciudad, despacho, camión por dentro, estiba). */
	var cargandoThree = null;
	IDG.cargarThree = function (url) {
		if (window.THREE) return Promise.resolve(window.THREE);
		if (cargandoThree) return cargandoThree;
		cargandoThree = new Promise(function (ok, mal) {
			var s = document.createElement('script'); s.src = url;
			s.onload = function () { ok(window.THREE); }; s.onerror = function () { cargandoThree = null; mal(new Error('No se pudo cargar el 3D')); };
			document.head.appendChild(s);
		});
		return cargandoThree;
	};
	/** ¿Este equipo dibuja en 3D? {ok, software} (software = swiftshader, llvmpipe…: conviene la calidad liviana). */
	IDG.webgl = function () {
		try {
			var c = document.createElement('canvas'), gl = c.getContext('webgl2') || c.getContext('webgl') || c.getContext('experimental-webgl');
			if (!gl) return { ok: false, software: false };
			var info = gl.getExtension('WEBGL_debug_renderer_info');
			var r = info ? String(gl.getParameter(info.UNMASKED_RENDERER_WEBGL) || '') : '';
			return { ok: true, software: /swiftshader|llvmpipe|basic render|software/i.test(r) };
		} catch (e) { return { ok: false, software: false }; }
	};
	IDG.$ = function (sel, root) { return (root || document).querySelector(sel); };
	IDG.$$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

	// ─── Servidor ───────────────────────────────────────────────────────────
	var csrf = function () { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.getAttribute('content') : (window.Laravel && window.Laravel.csrfToken) || ''; };
	/** fetch JSON con la sesión de OpForce. Lanza Error(mensaje) si el servidor responde error. */
	IDG.api = function (url, datos, metodo) {
		var opts = { method: metodo || (datos ? 'POST' : 'GET'), credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() } };
		if (datos instanceof FormData) opts.body = datos;
		else if (datos) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(datos); }
		return fetch(url, opts).then(function (r) {
			return r.text().then(function (t) {
				var j = null; try { j = t ? JSON.parse(t) : {}; } catch (e) { j = null; }
				if (!r.ok) {
					var msg = (j && (j.message || j.error)) || ('Error ' + r.status);
					if (j && j.errors) { var k = Object.keys(j.errors)[0]; if (k) msg = j.errors[k][0]; }
					if (r.status === 419) msg = 'La sesión expiró. Recarga la página.';
					var err = new Error(msg); err.status = r.status; err.datos = j; throw err;
				}
				return j;
			});
		});
	};

	// ─── Tiempo real ────────────────────────────────────────────────────────
	/**
	 * Escucha los cambios de la bodega y llama a `refrescar` (agrupando ráfagas).
	 * Además refresca cada `cadaMs` por si no hay Reverb. Devuelve {forzar, en_vivo()}.
	 */
	IDG.vivo = function (bodegaId, refrescar, cadaMs) {
		var t = null, conectado = false;
		var pedir = function (ev) { clearTimeout(t); t = setTimeout(function () { refrescar(ev || null); }, 250); };
		var intentar = function () {
			if (!window.Echo || conectado) return;
			try {
				window.Echo.private('indega.bodega.' + bodegaId).listen('.operacion', function (e) { pedir(e); });
				conectado = true;
			} catch (e) { /* sin tiempo real: queda el refresco periódico */ }
		};
		intentar();
		// echo.js se carga como módulo (después de este script): reintenta un momento.
		var n = 0, iv = setInterval(function () { intentar(); if (conectado || ++n > 20) clearInterval(iv); }, 300);
		setInterval(function () { if (!document.hidden) refrescar(null); }, cadaMs || (conectado ? 30000 : 12000));
		document.addEventListener('visibilitychange', function () { if (!document.hidden) pedir(null); });
		return { forzar: pedir, enVivo: function () { return conectado; } };
	};

	// ─── Formatos ───────────────────────────────────────────────────────────
	IDG.n = function (x) { return (Number(x) || 0).toLocaleString('es-CO'); };
	/** "1 h 05 min" / "18 min" / "45 s". */
	IDG.fmtDuracion = function (min) {
		if (min === null || min === undefined || !isFinite(min)) return '—';
		if (min < 1) return Math.max(0, Math.round(min * 60)) + ' s';
		var t = Math.round(min);
		if (t < 60) return t + ' min';
		return Math.floor(t / 60) + ' h ' + String(t % 60).padStart(2, '0') + ' min';
	};
	/** hh:mm:ss (o mm:ss) de segundos. */
	IDG.fmtReloj = function (s) {
		s = Math.max(0, Math.floor(s));
		var h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), x = s % 60;
		return (h ? String(h).padStart(2, '0') + ':' : '') + String(m).padStart(2, '0') + ':' + String(x).padStart(2, '0');
	};
	IDG.mmss = function (ms) { var t = Math.max(0, Math.round(Math.abs(ms) / 1000)); return String(Math.floor(t / 60)).padStart(2, '0') + ':' + String(t % 60).padStart(2, '0'); };
	IDG.hora = function (ms) { return ms ? new Date(ms).toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' }) : '—'; };
	IDG.relTime = function (ts) {
		var d = Date.now() - ts; if (d < 60000) return 'hace un momento';
		var m = Math.round(d / 60000); if (m < 60) return 'hace ' + m + ' min';
		var h = Math.round(m / 60); if (h < 24) return 'hace ' + h + ' h';
		return new Date(ts).toLocaleDateString('es-CO', { day: '2-digit', month: 'short' }) + ' ' + IDG.hora(ts);
	};

	// ─── Reglas de tiempo (port de tiempo-esperado.ts / armador-stats.ts) ──
	IDG.undHoraDe = function (codigo, r) { return (codigo && r.undHoraPorFamilia && r.undHoraPorFamilia[codigo]) || r.undHoraGlobal || null; };
	/**
	 * Orden de la cola (como Indega prioridad.ts): CRÍTICO/URGENTE del camión → posición de la ruta en el
	 * Cargue T2 del día («Sin T2» y despachadas al final). El servidor manda m.prioridadCamion y m.t2.
	 * Devuelve 0 si empatan (sigue la preferencia del armador, el código y la llegada).
	 */
	IDG.compararT2 = function (a, b) {
		var pa = a.prioridadCamion, pb = b.prioridadCamion;
		var d = (pa ? pa.orden : 9) - (pb ? pb.orden : 9) || (pa ? pa.at || 0 : 0) - (pb ? pb.at || 0 : 0);
		if (d) return d;
		if (a.t2 && b.t2) return (a.t2.grupo - b.t2.grupo) || (a.t2.pos - b.t2.pos);
		return 0;
	};
	/**
	 * Quita de la cola lo que el Cargue T2 deja «fuera de la cola» (ruta despachada sin prioridad del camión)
	 * y lo bloqueado (SKU, marbete o camión detenido en Bloqueos): no se toma ni se asigna hasta desbloquearlo.
	 */
	IDG.enColaT2 = function (m) { return !m.bloqueo && (!(m.t2 && m.t2.excluido) || !!m.prioridadCamion); };
	/** Chip «#3 · ANDEN2» / «Sin T2» y la prioridad del camión, en HTML. */
	IDG.chipT2 = function (m) {
		var h = '';
		if (m.prioridadCamion) h += '<span class="arm2-chip" style="background:' + m.prioridadCamion.color + ';color:#fff;font-weight:800">' + m.prioridadCamion.label + '</span> ';
		if (m.t2) {
			var c = m.t2.chip;
			if (!c) h += '<span class="arm2-chip" title="Su ruta no está en el Cargue T2 de hoy: va al final de la cola">Sin T2</span>';
			else {
				var est = c.estado === 'DESPACHADA' ? ' · Despachada' : c.estado === 'EN_PROCESO' ? ' · Cargando' : '';
				var col = c.estado === 'DESPACHADA' ? 'color:var(--tx);border-color:#3c763d;background:color-mix(in srgb,#5cb85c 22%,transparent)' : c.estado === 'EN_PROCESO' ? 'color:var(--tx);border-color:#d58512;background:color-mix(in srgb,#f0ad4e 22%,transparent)' : '';
				h += '<span class="arm2-chip" style="border:1px solid;' + col + '" title="Cargue T2: ruta ' + c.codigo + ', posición ' + c.orden + ' del ' + c.anden + ' (' + c.posicion + '.ª en salir)">' + c.texto + est + '</span>';
			}
		}
		return h;
	};
	// ─── Estado de un producto (marbete-productos.ts): una incidencia NO completa el producto ──────
	// Queda «incident» y sin completar; cuando el armador lo arma se le pone completedAt y sigue con la
	// incidencia (la responde el supervisor). Datos viejos: la incidencia traía completedAt → cuenta lista.
	IDG.prodListo = function (p) { return !!p && (p.status === 'completed' || (p.status === 'incident' && !!p.completedAt)); };
	IDG.prodInc = function (p) { return !!p && p.status === 'incident'; };
	IDG.prodIncAbierta = function (p) { return IDG.prodInc(p) && !p.incidentResolvedAt; };
	/** Ya no detiene el cierre: listo, o con incidencia que el supervisor ya respondió. */
	IDG.prodCerrado = function (p) { return IDG.prodListo(p) || (IDG.prodInc(p) && !!p.incidentResolvedAt); };
	IDG.estadoProd = function (p) {
		if (!IDG.prodInc(p)) return p.status === 'completed' ? 'Listo' : 'Pendiente';
		var inc = p.incidentResolvedAt ? 'inc. resuelta' : 'incidencia';
		return IDG.prodListo(p) ? 'Listo · ' + inc : 'Sin completar · ' + inc;
	};
	IDG.unidades = function (m) { return m.totalUnits > 0 ? m.totalUnits : (m.products || []).reduce(function (s, p) { return s + (Number(p.cantidad) || 0); }, 0); };
	IDG.minutosEsperados = function (m, r) {
		if (!r) return null;
		// Kit: número de kits × tiempo estándar del tipo (Configuración › Despacho y retornos).
		var mk = m.kitTipo && m.kits && r.minutosPorKit ? r.minutosPorKit[m.kitTipo] : null;
		if (mk) return Math.max(2, m.kits * mk);
		var vel = IDG.undHoraDe(m.zonaCode, r), und = IDG.unidades(m);
		if (vel && und > 0) return Math.max(2, und * 60 / vel);
		return r.metaMinFija || null;
	};
	IDG.explicacion = function (m, r) {
		var mk = m.kitTipo && m.kits && r.minutosPorKit ? r.minutosPorKit[m.kitTipo] : null;
		if (mk) return m.kits + ' kits × ' + mk + ' min (tiempo estándar del kit)';
		var vel = IDG.undHoraDe(m.zonaCode, r), und = IDG.unidades(m);
		if (vel && und > 0) return und + ' und ÷ ' + vel + ' und/h (' + (m.zonaCode && r.undHoraPorFamilia[m.zonaCode] ? 'ritmo de la familia ' + m.zonaCode : 'meta general') + ')';
		if (r.metaMinFija) return 'meta fija de ' + r.metaMinFija + ' min por marbete';
		return 'sin meta configurada';
	};
	function ventanas(a, b, alm) {
		if (!alm || !alm.inicio || !alm.duracionMin) return [];
		var p = alm.inicio.split(':').map(Number); if (isNaN(p[0]) || isNaN(p[1])) return [];
		var out = [], d = new Date(a); d.setHours(0, 0, 0, 0);
		for (var i = 0; i < 4 && d.getTime() <= b; i++) { var ini = new Date(d); ini.setHours(p[0], p[1], 0, 0); out.push([ini.getTime(), ini.getTime() + alm.duracionMin * 60000]); d.setDate(d.getDate() + 1); }
		return out;
	}
	IDG.almuerzoSolapadoMs = function (a, b, alm) { if (!(b > a)) return 0; return ventanas(a, b, alm).reduce(function (s, w) { return s + Math.max(0, Math.min(b, w[1]) - Math.max(a, w[0])); }, 0); };
	IDG.enAlmuerzo = function (t, alm) { return ventanas(t, t, alm).some(function (w) { return t >= w[0] && t < w[1]; }); };
	IDG.duracionPausaMs = function (desde, hasta, alm) { return Math.max(0, hasta - desde - IDG.almuerzoSolapadoMs(desde, hasta, alm)); };
	/** Tiempo efectivo del marbete en curso (ms): descuenta almuerzo, pausas cerradas y la pausa abierta (hasta su límite). */
	IDG.efectivoMs = function (m, now, alm) {
		if (!m || !m.startedAt) return 0;
		var abierta = 0;
		if (m.pausedAt) { var dur = IDG.duracionPausaMs(m.pausedAt, now, alm); abierta = m.pausaMotivo && m.pausaMotivo.minutos ? Math.min(dur, m.pausaMotivo.minutos * 60000) : dur; }
		return Math.max(0, now - m.startedAt - IDG.almuerzoSolapadoMs(m.startedAt, now, alm) - (m.pauseMs || 0) - abierta);
	};
	/** Diferencia entre el reloj del servidor y el del celular (para que el cronómetro no dependa de la hora del equipo). */
	IDG.desfase = 0;
	IDG.ahora = function () { return Date.now() + IDG.desfase; };

	/**
	 * Avisos del día completo sobre un marbete, para el armador y el supervisor: bloqueado (no corre el tiempo,
	 * sigue solo al desbloquear) y kit (cuántos y la receta paso a paso).
	 */
	IDG.avisoOperacion = function (m) {
		var h = '';
		if (m.bloqueo) {
			h += '<div class="alert inc" style="margin:10px 0"><div class="at">⛔ Marbete bloqueado' + (m.bloqueo.categoria ? ' · ' + IDG.esc(m.bloqueo.categoria) : '') + '</div><div class="ab">' + IDG.esc(m.bloqueo.motivo || '') +
				'. No lo sigas armando: tu tiempo está detenido y sigue solo cuando lo desbloqueen.</div></div>';
		}
		if (m.kit) {
			var k = m.kit;
			h += '<div class="alert info" style="margin:10px 0"><div class="at">🎁 Kit «' + IDG.esc(k.nombre) + '» × ' + k.kits + '</div><div class="ab">' +
				(k.receta && k.receta.length ? 'Cada kit lleva: ' + k.receta.map(function (r) { return '<b>' + r.cantidad + '</b> × ' + IDG.esc(r.descripcion || r.codigo); }).join(' · ') + '. En total: ' +
					k.receta.map(function (r) { return '<b>' + r.cantidad * k.kits + '</b> ' + IDG.esc(r.descripcion || r.codigo); }).join(' · ') + '.' : '') +
				(k.pasos ? '<div style="white-space:pre-line;margin-top:6px">' + IDG.esc(k.pasos) + '</div>' : '') + '</div></div>';
		}
		return h;
	};

	// ─── Descripción resaltada (port de marbete-productos.ts) ──────────────
	var REGLAS = [
		['suelta', /\(\+\d+\s*und\)/i],
		['tam', /\b\d+(?:[.,]\d+)?\s?(?:ML|LTS?|LITROS?|L|OZ|GL|GALON(?:ES)?|GR?|KGS?|KL|K|CC)\b/i],
		['pack', /\(\s*\d+\s*\)?|\bKIT\s?\d+\b|\b\d+\s?U\b|\bX\s?\d+\b/i],
		['var', /\b(?:ZERO|S\/AZ(?:UCAR)?|SIN\s+AZ[UÚ]CAR|LIGHT|DIET|SIN\s+GAS|CON\s+GAS|GAS|SO)\b/i],
		['env', /\b(?:PET|VIR|VNR|NR|TRP|LATA|LAT|RET|RETORNABLE|BOTELLON|BOTELL[OÓ]N|ECOFLEX|BOLSA|TETRA|VIDRIO|PLASTICO)\b/i],
	];
	IDG.partesDescripcion = function (desc) {
		var out = [], resto = String(desc || '');
		while (resto) {
			var mejor = null;
			REGLAS.forEach(function (r) { var m = r[1].exec(resto); if (m && m[0].trim() && (!mejor || m.index < mejor.i)) mejor = { t: r[0], i: m.index, s: m[0] }; });
			if (!mejor) { out.push({ t: 'texto', s: resto }); break; }
			if (mejor.i > 0) out.push({ t: 'texto', s: resto.slice(0, mejor.i) });
			out.push({ t: mejor.t, s: mejor.s });
			resto = resto.slice(mejor.i + mejor.s.length);
		}
		return out;
	};
	var ESTILO = { tam: ['#2563EB', 'Tamaño'], pack: ['#7C3AED', 'Unidades por caja'], env: ['#0F766E', 'Envase'], var: ['#C2410C', 'Variante (ojo: no confundir)'], suelta: ['#DC2626', 'Unidades sueltas'] };
	/** HTML de la descripción con las palabras clave resaltadas (DescripcionResaltada). */
	IDG.descripcion = function (texto, apagado) {
		return '<span style="line-height:1.7">' + IDG.partesDescripcion(texto).map(function (p) {
			if (p.t === 'texto') return IDG.esc(p.s);
			var e = ESTILO[p.t];
			return '<b title="' + e[1] + '" style="' + (apagado ? '' : 'color:' + e[0] + ';background:color-mix(in srgb,' + e[0] + ' 12%,transparent);') + 'border-radius:4px;padding:0 3px;margin:0 1px;font-weight:800;white-space:nowrap">' + IDG.esc(p.s.trim()) + '</b>';
		}).join('') + '</span>';
	};
	/** Cantidad en grande: «6» y debajo «cajas» (CantidadGrande). */
	IDG.cantidadGrande = function (n, apagado) {
		return '<span style="display:inline-flex;flex-direction:column;align-items:center;min-width:52px;padding:3px 8px;border-radius:8px;background:' + (apagado ? 'transparent' : 'color-mix(in srgb,var(--accent) 12%,transparent)') + ';color:' + (apagado ? 'var(--faint)' : 'var(--tx)') + '">' +
			'<b class="mono" style="font-size:26px;line-height:1.1;font-weight:900">' + n + '</b><span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--faint)">' + (n === 1 ? 'caja' : 'cajas') + '</span></span>';
	};
	/** Leyenda de colores del checklist. */
	IDG.leyenda = function () {
		return '<div style="display:flex;gap:6px;flex-wrap:wrap;font-size:12.5px;margin:4px 0 10px">' + Object.keys(ESTILO).map(function (k) {
			return '<span style="color:' + ESTILO[k][0] + ';background:color-mix(in srgb,' + ESTILO[k][0] + ' 12%,transparent);border-radius:6px;padding:2px 8px;font-weight:700">' + ESTILO[k][1] + '</span>';
		}).join('') + '</div>';
	};

	// ─── Avisos ─────────────────────────────────────────────────────────────
	/** Mensaje corto abajo de la pantalla. tono: ok | warn | error | info */
	IDG.toast = function (texto, tono) {
		var c = IDG.$('#idg-toasts');
		if (!c) { c = document.createElement('div'); c.id = 'idg-toasts'; c.className = 'idg-toasts'; (IDG.$('.trazo') || document.body).appendChild(c); }
		var el = document.createElement('div');
		el.className = 'idg-toast ' + (tono || 'info');
		el.textContent = texto;
		c.appendChild(el);
		setTimeout(function () { el.classList.add('sale'); setTimeout(function () { el.remove(); }, 300); }, tono === 'error' ? 6000 : 3500);
	};
	/** Diálogo de confirmación con la apariencia de Indega. Devuelve Promise<boolean>. */
	IDG.confirmar = function (titulo, texto, ok) {
		return new Promise(function (res) {
			var back = document.createElement('div');
			back.className = 'arm2-sheet-back';
			back.innerHTML = '<div class="arm2-aviso warn" role="alertdialog"><div class="arm2-aviso-ic">⚠</div><div class="arm2-sheet-h">' + IDG.esc(titulo) + '</div>' +
				'<div class="arm2-sheet-d" style="white-space:pre-line">' + IDG.esc(texto || '') + '</div>' +
				'<div style="display:flex;gap:8px;margin-top:10px"><button class="btn" style="flex:1" data-no>Cancelar</button><button class="btn primary" style="flex:1" data-si>' + IDG.esc(ok || 'Aceptar') + '</button></div></div>';
			var fin = function (v) { back.remove(); res(v); };
			back.addEventListener('click', function (e) { if (e.target === back || e.target.closest('[data-no]')) fin(false); else if (e.target.closest('[data-si]')) fin(true); });
			(IDG.$('.trazo') || document.body).appendChild(back);
		});
	};

	// ─── Tema (claro/oscuro) ────────────────────────────────────────────────
	/** Dentro de OpForce sigue el modo oscuro de la plataforma; en la app de piso, el que elija la persona. */
	IDG.tema = function (raiz, propio) {
		var aplicar = function (oscuro) { raiz.classList.toggle('dark', oscuro); raiz.classList.toggle('light', !oscuro); };
		if (propio) {
			var guardado = null; try { guardado = localStorage.getItem('idg.tema'); } catch (e) { /* */ }
			aplicar(guardado ? guardado === 'dark' : window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches);
			return function () { var o = !raiz.classList.contains('dark'); aplicar(o); try { localStorage.setItem('idg.tema', o ? 'dark' : 'light'); } catch (e) { /* */ } return o; };
		}
		var h = document.documentElement, ver = function () { aplicar(h.classList.contains('sui-dark')); };
		ver();
		new MutationObserver(ver).observe(h, { attributes: true, attributeFilter: ['class'] });
		return null;
	};
})();
