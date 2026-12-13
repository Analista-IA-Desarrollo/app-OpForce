/* Transporte · Control de rutas (Cargue T2). JS plano, sin dependencias.
   Réplica de Indega src/frontend/components/t2/* (mod-cargue-t2, editor-t2, indicadores-t2) sobre
   CargueT2Controlador. Las reglas viven en el servidor (CargueT2Servicio); aquí se repiten solo las
   validaciones del editor para avisar antes de guardar. Refresco liviano cada 15 s (sin Reverb). */
(function () {
	'use strict';

	var raiz = document.getElementById('ct2');
	if (!raiz) return;
	var URL_ = JSON.parse(document.getElementById('ct2-rutas').textContent);
	var E = JSON.parse(document.getElementById('ct2-inicial').textContent); // estado del servidor
	var CSRF = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
	var ZONA = 'America/Bogota', H5 = 5 * 3600000;
	var PALETA = ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#008300', '#7a5cd6', '#c2410c', '#0e7490', '#64748b'];
	var ESTADO = { PENDIENTE: 'Sin iniciar', EN_PROCESO: 'En proceso', DESPACHADA: 'Despachada' };

	var S = {
		tab: 'tablero', corregir: {}, detalle: null, ed: null, firma: '', desfase: 0, actualizado: Date.now(), fallo: false,
		siguiendoHoy: E.fecha === E.hoy, monAbierto: false, ind: null, sap: null, hist: null, cargando: {},
		pref: { toque: pref('ct2:toque', '1'), dens: pref('ct2:dens', 'normal'), mon: pref('ct2:mon', 'lateral') }
	};
	S.desfase = (E.ahora || Date.now()) - Date.now();

	// ── Utilidades ─────────────────────────────────────────────────────
	function h(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function pref(k, d) { try { return localStorage.getItem(k) || d; } catch (e) { return d; } }
	function guardarPref(k, v) { S.pref[k.split(':')[1]] = v; try { localStorage.setItem(k, v); } catch (e) { /* sin almacenamiento */ } }
	function ahora() { return Date.now() + S.desfase; }
	function hora(ms) { return ms ? new Date(ms - H5).toISOString().slice(11, 16) : ''; }
	function aInput(ms) { return new Date(ms - H5).toISOString().slice(0, 16); }
	function deInput(s) { return s ? Date.parse(s + ':00-05:00') : null; }
	function pct(x) { return (Math.round((+x || 0) * 10) / 10).toLocaleString('es-CO', { minimumFractionDigits: 1, maximumFractionDigits: 1 }); }
	function relojTexto() { return new Date(ahora()).toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true, timeZone: ZONA }); }
	function fechaLarga(f) { var d = new Date(f + 'T12:00:00-05:00'); return d.toLocaleDateString('es-CO', { weekday: 'long', day: 'numeric', month: 'long', timeZone: ZONA }); }
	function sumarDias(f, n) { var d = new Date(f + 'T12:00:00Z'); d.setUTCDate(d.getUTCDate() + n); return d.toISOString().slice(0, 10); }
	function estadoRuta(r) { return r.inicio && r.fin ? 'DESPACHADA' : (r.inicio ? 'EN_PROCESO' : 'PENDIENTE'); }
	function tiempoMin(r) { return r.inicio && r.fin ? Math.floor(Math.abs(r.fin - r.inicio) / 60000) : null; }
	function icono(n) { return '<i class="fas fa-' + n + '" aria-hidden="true"></i>'; }
	function porId(lista) { var o = {}; (lista || []).forEach(function (a) { o[a.id] = a; }); return o; }
	function obj(x) { return x && typeof x === 'object' ? (Array.isArray(x) ? Object.assign({}, x) : x) : {}; }

	function api(url, opt) {
		opt = opt || {};
		var cab = { 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' };
		var cuerpo = opt.cuerpo;
		if (cuerpo && !(cuerpo instanceof FormData)) { cab['Content-Type'] = 'application/json'; cuerpo = JSON.stringify(cuerpo); }
		return fetch(url, { method: opt.metodo || (cuerpo ? 'POST' : 'GET'), headers: cab, body: cuerpo, credentials: 'same-origin' }).then(function (r) {
			if (opt.blob && r.ok) return r.blob();
			return r.json().catch(function () { return null; }).then(function (j) {
				if (r.status === 401 || r.status === 419) throw new Error('La sesión venció. Recargue la página.');
				if (r.status === 403 && !(j && j.msg)) throw new Error('No tiene permiso para hacer esto.');
				if (!r.ok || (j && j.ok === false)) {
					var m = j && (j.msg || (j.errors && Object.values(j.errors)[0] && Object.values(j.errors)[0][0]) || j.message);
					throw new Error(m || 'No se pudo completar (error ' + r.status + ').');
				}
				return j;
			});
		});
	}
	function q(url, p) { var u = new URL(url, location.href); Object.keys(p).forEach(function (k) { if (p[k] != null) u.searchParams.set(k, p[k]); }); return u.toString(); }

	// ── Reglas del tablero (copia de CargueT2Servicio / OrdenT2Servicio para avisar en el editor) ──
	var LIM = E.limites || { ruta: 10, anden: 10, andenes: 20, rutasAnden: 200 };
	function limpio(s) { return String(s == null ? '' : s).toUpperCase().replace(/\s+/g, ' ').trim(); }
	function normCodigo(s) {
		var t = limpio(s); if (!t) return null;
		var m = t.match(/^([A-Z0-9]+)\s*[-\s/]\s*0*(\d+)$/);
		if (m) return { base: m[1], viaje: +m[2], codigo: m[1] + '-' + (+m[2]) };
		var b = t.replace(/[\s-]+/g, ''); return { base: b, viaje: null, codigo: b };
	}
	function normTablero(t) {
		var an = ((t && t.andenes) || []).slice().sort(function (a, b) { return (a.orden || 0) - (b.orden || 0); });
		var rutas = {};
		an = an.map(function (a, i) { rutas[a.id] = ((t.rutas || {})[a.id] || []).map(String); return { id: String(a.id), nombre: String(a.nombre), orden: i + 1 }; });
		return { andenes: an, rutas: rutas };
	}
	function totalRutas(t) { var n = 0; Object.keys((t && t.rutas) || {}).forEach(function (k) { n += t.rutas[k].length; }); return n; }
	function idNuevoAnden(nombre, ids) {
		var base = limpio(nombre).replace(/[^A-Z0-9]+/g, '').slice(0, 12) || 'ANDEN', id = base, i = 2;
		while (ids.indexOf(id) >= 0) id = base + '_' + (i++);
		return id;
	}
	function validar(t) {
		t = normTablero(t); var errs = [], nombres = {}, vistas = {};
		t.andenes.forEach(function (a) {
			var n = limpio(a.nombre);
			if (!n) errs.push('Hay un andén sin nombre.');
			else if (n.length > LIM.anden) errs.push('El andén «' + a.nombre + '» tiene más de ' + LIM.anden + ' caracteres.');
			else if (nombres[n]) errs.push('El andén ' + n + ' está repetido.');
			nombres[n] = 1;
		});
		t.andenes.forEach(function (a) {
			t.rutas[a.id].forEach(function (r) {
				var n = normCodigo(r);
				if (!n) { errs.push('Hay una ruta vacía en ' + a.nombre + '.'); return; }
				if (n.codigo.length > LIM.ruta) errs.push('La ruta «' + r + '» tiene más de ' + LIM.ruta + ' caracteres.');
				if (vistas[n.codigo]) errs.push('La ruta ' + n.codigo + ' está repetida (' + vistas[n.codigo] + ' y ' + a.nombre + ').');
				vistas[n.codigo] = a.nombre;
			});
		});
		return errs;
	}
	var PATRON = /^\d?[A-Z]{1,2}\d{2}(-\d{1,2})?$/;
	function sospechosos(t) {
		t = normTablero(t); var out = [], nombres = t.andenes.map(function (a) { return limpio(a.nombre); });
		t.andenes.forEach(function (a) {
			t.rutas[a.id].forEach(function (c0) {
				var c = (normCodigo(c0) || {}).codigo || limpio(c0);
				if (PATRON.test(c)) return;
				var sug = c.charAt(0) + c.slice(1).replace(/O/g, '0'); sug = PATRON.test(sug) && sug !== c ? sug : null;
				var mot = nombres.indexOf(c) >= 0 || /^(ANDEN|SUPER|PISO)/.test(c) ? 'Parece el nombre de un andén o un rótulo, no una ruta.'
					: /^\d+$/.test(c) ? 'Es solo un número.' : c.length < 3 ? 'Es demasiado corto para ser una ruta.'
					: sug ? 'Parece que tiene la letra O en vez del cero.' : 'No tiene la forma de una ruta (ej. C06, P91-1, 3C06).';
				out.push({ codigo: c, original: c0, anden: a.nombre, andenId: a.id, sugerencia: sug, motivo: mot });
			});
		});
		return out;
	}
	function ubicar(t, c) { for (var i = 0; i < t.andenes.length; i++) { var j = t.rutas[t.andenes[i].id].indexOf(c); if (j >= 0) return { andenId: t.andenes[i].id, indice: j }; } return null; }
	function mover(t, c, destino, indice) {
		var n = normTablero(t), u = ubicar(n, c); if (!u || !n.rutas[destino]) return t;
		n.rutas[u.andenId].splice(u.indice, 1);
		var l = n.rutas[destino]; l.splice(Math.max(0, Math.min(indice, l.length)), 0, c);
		return n;
	}
	function codigoNuevo(t, s, ignorar) {
		var n = normCodigo(s); if (!n) throw new Error('Escriba el código de la ruta.');
		if (n.codigo.length > LIM.ruta) throw new Error('La ruta tiene más de ' + LIM.ruta + ' caracteres.');
		var ya = ubicar(t, n.codigo); if (ya && n.codigo !== ignorar) throw new Error('La ruta ' + n.codigo + ' ya está en el tablero.');
		return n.codigo;
	}
	function nombreAnden(t, nombre, ignorarId) {
		var n = limpio(nombre); if (!n) throw new Error('Escriba el nombre del andén.');
		if (n.length > LIM.anden) throw new Error('El nombre del andén tiene más de ' + LIM.anden + ' caracteres.');
		if (t.andenes.some(function (a) { return a.id !== ignorarId && limpio(a.nombre) === n; })) throw new Error('Ya existe el andén ' + n + '.');
		return n;
	}
	function mismo(a, b) {
		var f = function (t) { t = normTablero(t); return JSON.stringify(t.andenes.map(function (x) { return [x.id, x.nombre, t.rutas[x.id]]; })); };
		return f(a) === f(b);
	}
	/** Lo que cambió (mismo texto que el historial del servidor). */
	function diferencias(antes, despues) {
		var a = normTablero(antes || {}), d = normTablero(despues), fr = [], nA = {}, nD = {};
		a.andenes.forEach(function (x) { nA[x.id] = x.nombre; }); d.andenes.forEach(function (x) { nD[x.id] = x.nombre; });
		Object.keys(nD).forEach(function (id) { if (!(id in nA)) fr.push('Agregó el andén ' + nD[id]); else if (nA[id] !== nD[id]) fr.push('Renombró ' + nA[id] + ' → ' + nD[id]); });
		Object.keys(nA).forEach(function (id) { if (!(id in nD)) fr.push('Quitó el andén ' + nA[id]); });
		var com = function (l, o) { return l.filter(function (x) { return o.indexOf(x) >= 0; }); };
		var ia = a.andenes.map(function (x) { return x.id; }), id_ = d.andenes.map(function (x) { return x.id; });
		if (com(ia, id_).join() !== com(id_, ia).join()) fr.push('Cambió el orden de los andenes');
		var donde = function (t) { var x = {}; Object.keys(t.rutas).forEach(function (k) { t.rutas[k].forEach(function (r) { x[r] = k; }); }); return x; };
		var ra = donde(a), rd = donde(d), ag = [], qu = [], mv = [], re = [];
		Object.keys(rd).forEach(function (r) { if (!(r in ra)) ag.push(r + ' (' + nD[rd[r]] + ')'); else if (ra[r] !== rd[r]) mv.push(r + ': ' + (nA[ra[r]] || ra[r]) + ' → ' + nD[rd[r]]); });
		Object.keys(ra).forEach(function (r) { if (!(r in rd)) qu.push(r); });
		if (ag.length) fr.push((ag.length > 1 ? 'Agregó las rutas ' : 'Agregó la ruta ') + ag.join(', '));
		if (qu.length) fr.push((qu.length > 1 ? 'Quitó las rutas ' : 'Quitó la ruta ') + qu.join(', '));
		if (mv.length) fr.push('Movió ' + mv.join('; '));
		d.andenes.forEach(function (x) { var l = d.rutas[x.id], o = a.rutas[x.id] || []; if (com(l, o).join() !== com(o, l).join()) re.push(x.nombre); });
		if (re.length) fr.push('Reordenó ' + re.join(', '));
		return fr;
	}

	// ── Permisos y modo del día ────────────────────────────────────────
	function pasado() { return E.fecha < E.hoy; }
	function corrigiendo() { return !!S.corregir[E.fecha]; }
	function puedeEditar() { return E.permisos.editar && (!pasado() || corrigiendo()); }
	function puedeMarcar() { return E.permisos.editar && (E.fecha === E.hoy || corrigiendo()); }
	function toqueRapido() { return puedeMarcar() && E.fecha === E.hoy && S.pref.toque === '1'; }

	// ── Monitor (avance esperado: misma fórmula del servidor, recalculada con el reloj) ──
	function minutos(hhmm) { var m = /^(\d{1,2}):(\d{2})$/.exec(String(hhmm || '').trim()); return m ? Math.min(23, +m[1]) * 60 + Math.min(59, +m[2]) : 0; }
	function avance(total) {
		var o = E.opciones, p;
		if (E.fecha !== E.hoy) p = E.fecha < E.hoy ? 100 : 0;
		else {
			var mi = minutos(o.turnoInicio), mf = minutos(o.turnoFin), cruza = mf <= mi, dur = (cruza ? mf + 1440 - mi : mf - mi) * 60000;
			var now = ahora(), loc = new Date(now - H5), mins = loc.getUTCHours() * 60 + loc.getUTCMinutes();
			var inicioDia = now - (mins * 60000 + loc.getUTCSeconds() * 1000 + loc.getUTCMilliseconds());
			var ini = inicioDia + mi * 60000; if (cruza && mins < mf) ini -= 86400000;
			p = now <= ini ? 0 : (now >= ini + dur ? 100 : (now - ini) / dur * 100);
		}
		p = Math.floor(p * 10 + 0.5) / 10;
		return { porcentaje: p, rutasEsperadas: Math.floor(p / 100 * total * 10 + 0.5) / 10 };
	}
	function htmlMonitor() {
		var m = E.monitor, esp = avance(m.total), cumple = m.ptgDespachadas >= esp.porcentaje, franja = S.pref.mon === 'arriba';
		var color = cumple ? 'var(--success)' : 'var(--danger)';
		var pleg = '<button type="button" class="ct2-mon-pleg" data-a="mon-pleg" aria-expanded="' + S.monAbierto + '"><span><b>Monitor</b> <span class="mono" data-reloj-corto>' + hora(ahora()) + '</span></span>' +
			'<span class="mono">' + m.despachadas + '/' + m.total + ' desp. (' + pct(m.ptgDespachadas) + '%) · esp. ' + pct(esp.porcentaje) + '%</span>' +
			(m.total ? '<span class="est ' + (cumple ? 'ok' : 'mal') + '">' + icono(cumple ? 'check' : 'exclamation-triangle') + '</span>' : '') + icono(S.monAbierto ? 'chevron-up' : 'chevron-down') + '</button>';
		return pleg + '<section class="ct2-mon' + (franja ? ' franja' : '') + (S.monAbierto ? '' : ' plegado') + '" aria-label="Monitor Cargue">' +
			'<div class="ct2-mon-h"><div><b>Monitor Cargue</b><small>Hora captura</small></div><div class="ct2-reloj" data-reloj>' + relojTexto() + '</div></div>' +
			'<div class="ct2-cards">' +
			'<div class="ct2-card info"><div class="l">Total rutas</div><div class="v">' + m.total + '</div><div class="p">100%</div></div>' +
			'<div class="ct2-card ok"><div class="l">Despachadas</div><div class="v">' + m.despachadas + '</div><div class="p">' + pct(m.ptgDespachadas) + '%</div></div>' +
			'<div class="ct2-card proc"><div class="l">En proceso</div><div class="v">' + m.proceso + '</div><div class="p">' + pct(m.ptgProceso) + '%</div></div>' +
			'<div class="ct2-card pend"><div class="l">Sin iniciar</div><div class="v">' + m.sinIniciar + '</div><div class="p">' + pct(m.ptgSinIniciar) + '%</div></div></div>' +
			'<div class="ct2-avance"><b>Avance esperado vs real</b>' +
			'<div class="fila"><span>Esperado</span><b class="mono">' + pct(esp.rutasEsperadas) + ' (' + pct(esp.porcentaje) + '%)</b></div>' +
			'<div class="fila"><span>Real</span><b class="mono">' + m.despachadas + ' (' + pct(m.ptgDespachadas) + '%)</b></div>' +
			'<div class="ct2-prog" role="img" aria-label="Real ' + pct(m.ptgDespachadas) + '%, esperado ' + pct(esp.porcentaje) + '%"><i style="width:' + Math.min(100, m.ptgDespachadas) + '%;background:' + color + '">' + (m.ptgDespachadas >= 12 ? pct(m.ptgDespachadas) + '%' : '') + '</i>' +
			'<span class="meta" style="left:calc(' + Math.min(100, esp.porcentaje) + '% - 1px)" title="Esperado ' + pct(esp.porcentaje) + '%"></span></div>' +
			'<div class="ct2-ejes"><span>' + h(E.opciones.turnoInicio) + '</span><span>' + (E.fecha === E.hoy ? hora(ahora()) : '') + '</span><span>' + h(E.opciones.turnoFin) + '</span></div></div>' +
			(m.total ? (cumple ? '<div class="ct2-banner ok"><b>' + icono('check') + ' Adelantado</b>Cumple la meta</div>' : '<div class="ct2-banner mal"><b>' + icono('exclamation-triangle') + ' Atrasado</b>Por debajo de la meta: requiere atención</div>') : '') +
			'</section>';
	}

	// ── Pintar ─────────────────────────────────────────────────────────
	function pintar() {
		if (S.ed) { pintarEditor(); return; }
		var b = raiz.querySelector('.ct2-board'), sl = b ? b.scrollLeft : 0, st = b ? b.scrollTop : 0;
		raiz.className = 'ct2 d-' + S.pref.dens + (document.fullscreenElement === raiz ? ' ct2-full' : '');
		raiz.innerHTML = htmlBarra() + htmlMeta() + '<div data-cont>' + htmlTab() + '</div>';
		b = raiz.querySelector('.ct2-board'); if (b) { b.scrollLeft = sl; b.scrollTop = st; }
		if (S.detalle) pintarDetalle();
	}
	function htmlBarra() {
		var tabs = [['tablero', 'Tablero', 'th'], ['sap', 'SAP ↔ T2', 'exchange-alt'], ['indicadores', 'Indicadores', 'chart-line'], ['historial', 'Historial', 'history'], ['opciones', 'Opciones', 'cog']];
		return '<div class="ct2-bar">' +
			'<label class="ct2-campo">Fecha cargue<input type="date" value="' + h(E.fecha) + '" data-a="fecha" aria-label="Fecha del tablero"></label>' +
			(E.fecha !== E.hoy ? '<button type="button" class="ct2-btn" data-a="hoy">' + icono('calendar-day') + ' Hoy</button>' : '') +
			'<div class="ct2-esp"></div><div class="ct2-tabs" role="tablist">' + tabs.map(function (t) {
				return '<button type="button" role="tab" aria-selected="' + (S.tab === t[0]) + '" class="' + (S.tab === t[0] ? 'on' : '') + '" data-a="tab" data-tab="' + t[0] + '">' + icono(t[2]) + ' ' + t[1] + '</button>';
			}).join('') + '</div></div>';
	}
	function htmlMeta() {
		var c = [], b = E.base;
		c.push('<span class="ct2-tag" title="La pantalla se actualiza sola cada 15 segundos"><span class="ct2-vivo' + (S.fallo ? ' off' : '') + '"></span>' + (S.fallo ? 'Sin conexión · reintentando' : 'En vivo · ' + new Date(S.actualizado).toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: ZONA })) + '</span>');
		if (b && b.rutas) c.push('<span class="ct2-tag" title="' + h(b.actualizadoPor ? 'Por ' + b.actualizadoPor : '') + '">Base v' + b.version + ' · ' + (b.origen === 'excel' ? 'Excel' : b.origen === 'dia' ? 'desde un día' : 'editor') + (b.actualizadoAt ? ' · ' + new Date(b.actualizadoAt).toLocaleDateString('es-CO', { timeZone: ZONA }) : '') + '</span>');
		if (E.dia && E.igualBase === false) c.push('<span class="ct2-tag warn" title="El tablero de este día tiene cambios que no están en la configuración base">Cambios solo de este día</span>');
		else if (E.dia && E.igualBase && E.dia.basadoEnVersion) c.push('<span class="ct2-tag ok">Igual a la base v' + E.dia.basadoEnVersion + '</span>');
		if (E.dia && E.dia.actualizadoPor) c.push('<span>Último cambio: ' + h(E.dia.actualizadoPor) + ' · ' + hora(E.dia.actualizadoAt) + '</span>');
		if (!E.opciones.ordenarCola) c.push('<span class="ct2-tag warn">La cola de Indega NO se ordena por este tablero (Opciones)</span>');
		c.push('<span>' + h(fechaLarga(E.fecha)) + (E.fecha === E.hoy ? ' · <b>día operativo de hoy</b>' : '') + '</span>');
		return '<div class="ct2-meta">' + c.join('') + '</div>';
	}
	function htmlTab() {
		if (S.tab === 'sap') return htmlSap();
		if (S.tab === 'indicadores') return htmlIndicadores();
		if (S.tab === 'historial') return htmlHistorial();
		if (S.tab === 'opciones') return htmlOpciones();
		return htmlTablero();
	}

	function htmlAvisosDia() {
		var out = '';
		if (pasado()) {
			out += corrigiendo()
				? '<div class="ct2-aviso"><i class="fas fa-pen"></i><div><b>Corrigiendo el ' + h(E.fecha) + '.</b> Los cambios quedan en el historial con su nombre.<div class="ct2-fila"><button type="button" class="ct2-btn sm" data-a="corregir" data-v="0">Terminar corrección</button></div></div></div>'
				: '<div class="ct2-aviso info"><i class="fas fa-lock"></i><div><b>Día pasado: solo lectura.</b> Para marcar una salida que quedó pendiente o ajustar el orden, active la corrección.' + (E.permisos.editar ? '<div class="ct2-fila"><button type="button" class="ct2-btn sm" data-a="corregir" data-v="1">' + icono('pen') + ' Corregir este día</button></div>' : '') + '</div></div>';
		} else if (E.fecha > E.hoy) {
			out += '<div class="ct2-aviso info"><i class="fas fa-calendar-alt"></i><div><b>Día futuro.</b> Puede dejar listo el orden; las horas de ingreso y salida se marcan el mismo día.</div></div>';
		}
		var sd = E.sospechosos && E.sospechosos.dia || [];
		if (sd.length && E.dia) {
			out += '<div class="ct2-aviso"><i class="fas fa-exclamation-triangle"></i><div><b>' + sd.length + ' código' + (sd.length > 1 ? 's' : '') + ' de este tablero no parece' + (sd.length > 1 ? 'n' : '') + ' ruta' + (sd.length > 1 ? 's' : '') + ':</b> ' +
				sd.slice(0, 12).map(function (x) { return '<b class="mono">' + h(x.codigo) + '</b> (' + h(x.anden) + ')'; }).join(', ') + (sd.length > 12 ? '…' : '') +
				'. Revíselos y quítelos o corríjalos en el editor; la cola de Indega no encuentra marbetes para ellos.' +
				(puedeEditar() ? '<div class="ct2-fila"><button type="button" class="ct2-btn sm" data-a="editar">' + icono('edit') + ' Revisar en el editor</button></div>' : '') + '</div></div>';
		}
		return out;
	}

	function htmlTablero() {
		var d = E.dia, b = E.base;
		if (!d || !d.rutas.length) {
			var hay = b && b.rutas > 0, ed = puedeEditar();
			return htmlAvisosDia() + '<div class="ct2-panel"><div class="ct2-vacio">' + icono('truck') +
				(d ? '<b>El tablero de este día está vacío</b><span>Use «Editar orden» o cargue el Excel.</span>'
					: hay ? '<b>Este día todavía no tiene tablero</b><span>Se arma con la configuración base (v' + b.version + ', ' + b.rutas + ' rutas en ' + b.andenes + ' andenes). No hay que volver a subir el Excel.</span>'
					: '<b>Todavía no hay configuración base</b><span>Cargue el Excel de Tools (fila 2 = andenes; debajo, las rutas en orden de salida) o arme el tablero a mano. Queda guardado y cada día arranca con él.</span>') +
				(ed ? '<div class="ct2-fila" style="justify-content:center">' +
					(hay && !d ? '<button type="button" class="ct2-btn pri" data-a="iniciar-base">' + icono('play') + ' Iniciar el día con la base</button>' : '') +
					'<button type="button" class="ct2-btn' + (hay && !d ? '' : ' pri') + '" data-a="editar">' + icono('edit') + ' ' + (hay || d ? 'Editar orden' : 'Armar el tablero a mano') + '</button>' +
					'<button type="button" class="ct2-btn" data-a="excel-cargar">' + icono('file-upload') + ' Cargar Excel</button>' +
					'<button type="button" class="ct2-btn" data-a="copiar-ayer">' + icono('copy') + ' Copiar el orden del día anterior</button></div>'
					: (E.permisos.editar ? '' : '<span>Pida a un supervisor que arme el tablero.</span>')) +
				'</div></div>';
		}
		return htmlAvisosDia() + htmlAcciones() + (S.pref.mon === 'arriba' ? htmlMonitorSlot() : '') +
			'<div class="ct2-main mon-' + h(S.pref.mon) + '"><div class="ct2-board-wrap">' + htmlGrilla() + '</div>' + (S.pref.mon === 'lateral' ? htmlMonitorSlot() : '') + '</div>';
	}
	function htmlMonitorSlot() { return '<div data-monitor style="display:grid;gap:8px;min-width:0">' + htmlMonitor() + '</div>'; }
	function htmlAcciones() {
		var ed = puedeEditar(), x = [];
		if (ed) {
			x.push('<button type="button" class="ct2-btn pri" data-a="editar">' + icono('edit') + ' Editar orden</button>');
			x.push('<button type="button" class="ct2-btn" data-a="excel-cargar">' + icono('file-upload') + ' Cargar Excel</button>');
		}
		x.push('<a class="ct2-btn" href="' + h(q(URL_.excel, { fecha: E.fecha })) + '">' + icono('file-download') + ' Descargar Excel</a>');
		if (ed && E.igualBase === false) {
			if (E.permisos.base) x.push('<button type="button" class="ct2-btn" data-a="guardar-base-dia" title="Los próximos días arrancan con este orden">' + icono('save') + ' Guardar como base</button>');
			x.push('<button type="button" class="ct2-btn" data-a="volver-base" title="Pone el orden de la configuración base; las rutas que siguen conservan sus horas">' + icono('undo') + ' Volver a la base</button>');
		}
		x.push('<span class="ct2-esp"></span>');
		if (E.permisos.editar && E.fecha === E.hoy) x.push('<button type="button" class="ct2-btn' + (S.pref.toque === '1' ? ' on' : '') + '" data-a="toque" aria-pressed="' + (S.pref.toque === '1') + '" title="Con el toque rápido, un toque en la ruta marca el ingreso y otro la salida (con Deshacer). Apagado, el toque abre el detalle.">' + icono('bolt') + ' Toque rápido: ' + (S.pref.toque === '1' ? 'sí' : 'no') + '</button>');
		x.push('<label class="ct2-campo ct2-sel" title="Tamaño de las celdas">Vista <select data-a="dens"><option value="normal"' + (S.pref.dens === 'normal' ? ' selected' : '') + '>Normal</option><option value="compacta"' + (S.pref.dens === 'compacta' ? ' selected' : '') + '>Compacta</option></select></label>');
		x.push('<label class="ct2-campo ct2-sel" title="Dónde va el Monitor">Monitor <select data-a="mon"><option value="lateral"' + (S.pref.mon === 'lateral' ? ' selected' : '') + '>Al lado</option><option value="arriba"' + (S.pref.mon === 'arriba' ? ' selected' : '') + '>Arriba</option><option value="oculto"' + (S.pref.mon === 'oculto' ? ' selected' : '') + '>Oculto</option></select></label>');
		x.push('<button type="button" class="ct2-btn" data-a="pantalla" title="Para la pantalla de pared o TV">' + icono(document.fullscreenElement ? 'compress' : 'expand') + ' ' + (document.fullscreenElement ? 'Salir' : 'Pantalla completa') + '</button>');
		if (ed) x.push('<button type="button" class="ct2-btn aviso" data-a="reiniciar">' + icono('sync-alt') + ' Reiniciar operación</button>');
		return '<div class="ct2-acciones">' + x.join('') + '</div>';
	}
	function rutasPorAnden() {
		var m = {}; E.dia.andenes.forEach(function (a) { m[a.id] = []; });
		E.dia.rutas.forEach(function (r) { (m[r.andenId] = m[r.andenId] || []).push(r); });
		Object.keys(m).forEach(function (k) { m[k].sort(function (a, b) { return a.orden - b.orden; }); });
		return m;
	}
	function htmlGrilla() {
		var d = E.dia, pa = rutasPorAnden(), st = obj(E.stats.andenes), max = 0, mb = obj(E.marbetes.porRuta);
		d.andenes.forEach(function (a) { max = Math.max(max, (pa[a.id] || []).length); });
		var th = '<th class="idx" scope="col">#</th>' + d.andenes.map(function (a) {
			var s = st[a.id] || { total: 0, despachadas: 0, ptg: 0 };
			return '<th scope="col" title="' + h(a.nombre + ': ' + s.despachadas + ' de ' + s.total + ' despachadas') + '"><span class="an">' + h(a.nombre) + '</span><span class="pct' + (s.ptg >= 100 ? ' full' : '') + '">(' + pct(s.ptg) + '%) · ' + s.despachadas + '/' + s.total + '</span><span class="barra"><i style="width:' + Math.min(100, s.ptg) + '%"></i></span></th>';
		}).join('');
		var filas = '';
		for (var i = 0; i < max; i++) {
			filas += '<tr><td class="idx">' + (i + 1) + '</td>' + d.andenes.map(function (a) { var r = (pa[a.id] || [])[i]; return '<td>' + (r ? htmlCelda(r, mb[r.codigo]) : '') + '</td>'; }).join('') + '</tr>';
		}
		return '<div class="ct2-board"><table class="ct2-t"><thead><tr>' + th + '</tr></thead><tbody>' + filas + '</tbody></table></div>' +
			'<div class="ct2-legend"><span><i></i>Sin iniciar</span><span><i class="p"></i>En proceso</span><span><i class="d"></i>Despachada</span>' +
			(E.marbetes.aplica && E.marbetes.disponible ? '<span>«13 mbt · 8✓» = marbetes de la ruta · listos</span>' : '') +
			(toqueRapido() ? '<span>' + icono('bolt') + ' Un toque marca ingreso; otro, salida. <i class="fas fa-ellipsis-h" style="border:0;background:none;width:auto;height:auto;margin:0"></i> abre el detalle.</span>' : '') + '</div>';
	}
	function htmlCelda(r, m) {
		var e = estadoRuta(r), t = tiempoMin(r), horas = (r.inicio ? hora(r.inicio) : '') + (r.fin ? '→' + hora(r.fin) : '');
		var sub = m ? m.marbetes + ' mbt · ' + m.listos + '✓' + (m.enCurso ? ' · ' + m.enCurso + '⏳' : '') : '';
		if (t !== null) sub += (sub ? ' · ' : '') + t + ' min';
		var sig = toqueRapido() ? (e === 'PENDIENTE' ? 'Toque para marcar el ingreso ahora.' : e === 'EN_PROCESO' ? 'Toque para marcar la salida ahora.' : 'Toque para ver el detalle.') : 'Toque para ver el detalle y marcar ingreso o salida.';
		var tit = r.codigo + ': ' + ESTADO[e] + (horas ? ' (' + horas + (t !== null ? ', ' + t + ' min' : '') + ')' : '') + (m ? '. ' + m.marbetes + ' marbetes, ' + m.listos + ' listos' : '') + '. ' + sig;
		return '<div class="ct2-cell ' + e + '" data-celda="' + h(r.codigo) + '"><button type="button" class="prin" data-a="tocar" data-cod="' + h(r.codigo) + '" title="' + h(tit) + '" aria-label="' + h(tit) + '">' +
			'<span class="cod">' + h(r.codigo) + '</span><span class="hr">' + (horas || '—') + '</span>' + (sub ? '<span class="sub">' + h(sub) + '</span>' : '') + '</button>' +
			'<button type="button" class="info" data-a="detalle" data-cod="' + h(r.codigo) + '" aria-label="Detalle de ' + h(r.codigo) + '"><i class="fas fa-ellipsis-h"></i></button>' +
			(m && m.marbetes ? '<span class="mbar"><i style="width:' + (m.listos / m.marbetes * 100) + '%"></i></span>' : '') + '</div>';
	}

	// ── Detalle de una ruta (marbetes + ingreso / salida / limpiar) ──────
	var capaDetalle = document.createElement('div'); document.body.appendChild(capaDetalle);
	var capaToast = document.createElement('div'); capaToast.setAttribute('aria-live', 'polite'); document.body.appendChild(capaToast);
	function posicionGlobal(codigo) {
		var idx = {}; E.dia.andenes.forEach(function (a, i) { idx[a.id] = i; });
		var l = E.dia.rutas.slice().sort(function (a, b) { return (a.orden - b.orden) || (idx[a.andenId] - idx[b.andenId]); });
		for (var i = 0; i < l.length; i++) if (l[i].codigo === codigo) return i + 1;
		return null;
	}
	function pintarDetalle() {
		var c = S.detalle, r = E.dia && E.dia.rutas.filter(function (x) { return x.codigo === c; })[0];
		if (!r) { capaDetalle.innerHTML = c ? '<div class="ct2-velo" data-a="cerrar-velo"><div class="ct2-hoja ct2" role="dialog" aria-modal="true"><div class="ct2-hoja-h"><div style="flex:1"><h4>' + h(c) + '</h4><small>Esta ruta ya no está en el tablero.</small></div><button type="button" class="ct2-mini" data-a="cerrar" aria-label="Cerrar">' + icono('times') + '</button></div></div></div>' : ''; return; }
		var e = estadoRuta(r), an = porId(E.dia.andenes)[r.andenId], pm = puedeMarcar(), m = obj(E.marbetes.porRuta)[c], t = tiempoMin(r);
		var vIni = S.detIni != null ? S.detIni : aInput(r.inicio || ahora()), vFin = S.detFin != null ? S.detFin : (r.fin ? aInput(r.fin) : (r.inicio ? aInput(Math.max(ahora(), r.inicio)) : ''));
		var b = [];
		if (pm) {
			if (!r.inicio) b.push('<button type="button" class="ct2-btn pri" data-a="det-ingreso">' + icono('sign-in-alt') + ' Marcar ingreso</button>');
			if (r.inicio && !r.fin) b.push('<button type="button" class="ct2-btn pri" data-a="det-salida">' + icono('sign-out-alt') + ' Marcar salida</button>');
			if (r.fin) b.push('<button type="button" class="ct2-btn" data-a="det-deshacer" data-que="salida">' + icono('undo') + ' Quitar la salida</button>');
			else if (r.inicio) b.push('<button type="button" class="ct2-btn" data-a="det-deshacer" data-que="ingreso">' + icono('undo') + ' Quitar el ingreso</button>');
			if (r.inicio || r.fin) b.push('<button type="button" class="ct2-btn peligro" data-a="det-limpiar">' + icono('eraser') + ' Limpiar ruta</button>');
		}
		if (t !== null) b.push('<span class="ct2-tag ok">Tiempo: ' + t + ' min</span>');
		var mbt;
		if (!E.marbetes.disponible) mbt = '<span class="ct2-mono" style="color:var(--muted)">Los marbetes vienen de Indega (no instalado aquí).</span>';
		else if (!E.marbetes.aplica) mbt = '<span style="color:var(--muted)">Los marbetes del turno se cruzan solo con el tablero de hoy.</span>';
		else if (!m) mbt = '<span style="color:var(--muted)">No hay marbetes cargados de esta ruta.</span>';
		else mbt = '<div><b>' + m.marbetes + ' marbetes</b> · ' + m.listos + ' listos · ' + m.enCurso + ' en armado · ' + m.pendientes + ' en cola</div><div class="ct2-chips" style="margin-top:6px">' +
			m.familias.map(function (f) { return '<span class="ct2-tag">' + h(f.code) + ' · ' + f.listos + '/' + f.marbetes + '</span>'; }).join('') + '</div>' + listaMarbetes(c, m);
		var pg = posicionGlobal(c);
		capaDetalle.innerHTML = '<div class="ct2-velo" data-a="cerrar-velo"><div class="ct2-hoja ct2' + (m && E.marbetes.aplica ? ' ancha' : '') + '" role="dialog" aria-modal="true" aria-labelledby="ct2-det-t">' +
			'<div class="ct2-hoja-h"><div style="flex:1"><h4 id="ct2-det-t">Ruta ' + h(c) + '</h4><small>' + h((an ? an.nombre : r.andenId) + ' · #' + r.orden + (pg ? ' · ' + pg + '.ª en salir' : '') + ' · ' + ESTADO[e]) + '</small></div>' +
			'<button type="button" class="ct2-mini" data-a="cerrar" aria-label="Cerrar">' + icono('times') + '</button></div>' +
			'<div class="ct2-hoja-b"><div class="ct2-dos">' +
			'<label class="ct2-campo">Ingreso' + (r.inicioPor ? ' · ' + h(r.inicioPor) : '') + '<input type="datetime-local" data-det="ini" value="' + h(vIni) + '"' + (r.inicio || !pm ? ' disabled' : '') + '></label>' +
			'<label class="ct2-campo">Salida' + (r.finPor ? ' · ' + h(r.finPor) : '') + '<input type="datetime-local" data-det="fin" value="' + h(vFin) + '"' + (r.fin || !pm ? ' disabled' : '') + '></label></div>' +
			'<div class="ct2-errs" data-det-err></div>' +
			(b.length ? '<div class="ct2-fila">' + b.join('') + '</div>' : (pm ? '' : '<span style="color:var(--muted);font-size:12.5px">' + (pasado() ? 'Día pasado: active «Corregir este día» para cambiar las horas.' : 'Solo consulta.') + '</span>')) +
			'<div><div style="font-weight:700;margin-bottom:4px">Marbetes de la ruta</div>' + mbt + '</div></div></div></div>';
		var foco = capaDetalle.querySelector('.ct2-btn.pri') || capaDetalle.querySelector('[data-a="cerrar"]'); if (foco) foco.focus();
	}
	// Marbetes de la ruta uno por uno (se piden al abrir la ruta y se refrescan si cambia el resumen).
	var EST_MB = { completed: ['Listo', 'ok'], active: ['En armado', 'warn'], pending: ['En cola', ''] };
	function listaMarbetes(c, m) {
		var firmaM = c + '|' + m.marbetes + '|' + m.listos + '|' + m.enCurso, x = S.detMb;
		if (!x || x.firma !== firmaM) {
			if (!x || x.ruta !== c || !x.cargando) {
				S.detMb = { ruta: c, firma: firmaM, cargando: true, lista: x && x.ruta === c ? x.lista : null };
				api(q(URL_.marbetes, { ruta: c, fecha: E.fecha })).then(function (r) { if (S.detMb && S.detMb.ruta === c) { S.detMb = { ruta: c, firma: firmaM, lista: r.marbetes || [] }; if (S.detalle === c) pintarDetalle(); } })
					.catch(function (e) { if (S.detMb && S.detMb.ruta === c) { S.detMb = { ruta: c, firma: firmaM, error: e.message }; if (S.detalle === c) pintarDetalle(); } });
			}
			x = S.detMb;
		}
		if (x.error) return '<div class="ct2-errs" style="margin-top:8px">' + h(x.error) + '</div>';
		if (!x.lista) return '<div style="color:var(--muted);margin-top:8px">Cargando los marbetes…</div>';
		if (!x.lista.length) return '';
		return '<div class="ct2-scroll" style="margin-top:8px;max-height:46vh"><table class="ct2-tbl ct2-mbt"><thead><tr><th>Marbete</th><th>Familia</th><th class="num">Pallet</th><th class="num">Productos</th><th class="num">Unidades</th><th>Estado</th><th>Armador</th></tr></thead><tbody>' +
			x.lista.map(function (b) {
				var e = EST_MB[b.estado] || [b.estado, ''];
				return '<tr><td><b class="ct2-mono">' + h(b.codigo || ('#' + b.id)) + '</b></td><td>' + h(b.familia || b.familiaTexto || '—') + '</td><td class="num">' + h(b.pallet != null ? b.pallet + (b.palletTotal ? '/' + b.palletTotal : '') : '—') + '</td>' +
					'<td class="num">' + h(b.productos != null ? b.productos : '—') + '</td><td class="num">' + h(b.unidades != null ? b.unidades : '—') + '</td>' +
					'<td><span class="ct2-tag ' + e[1] + '">' + h(e[0]) + '</span>' + (b.recogido ? ' <span class="ct2-tag ok" title="Recogido por el patinador">recogido</span>' : '') + '</td><td>' + h(b.armador || '—') + '</td></tr>';
			}).join('') + '</tbody></table></div>';
	}
	function cerrarDetalle() { S.detMb = null; S.detalle = null; S.detIni = S.detFin = null; capaDetalle.innerHTML = ''; }

	var tToast = null;
	function toast(msg, tipo, accion) {
		clearTimeout(tToast);
		capaToast.innerHTML = '<div class="ct2-toast' + (tipo === 'err' ? ' err' : '') + '" role="status"><span>' + h(msg) + '</span>' + (accion ? '<button type="button" data-t="accion">' + h(accion.label) + '</button>' : '') + '<button type="button" data-t="cerrar" aria-label="Cerrar">' + icono('times') + '</button></div>';
		var el = capaToast.firstChild;
		el.addEventListener('click', function (e) {
			var b = e.target.closest('[data-t]'); if (!b) return;
			capaToast.innerHTML = ''; if (b.dataset.t === 'accion' && accion) accion.fn();
		});
		tToast = setTimeout(function () { capaToast.innerHTML = ''; }, accion ? 8000 : (tipo === 'err' ? 7000 : 4000));
	}

	// ── Datos ──────────────────────────────────────────────────────────
	function firma(e) { return JSON.stringify([e.fecha, e.hoy, e.dia, e.marbetes, e.opciones, e.base && e.base.version, e.igualBase, e.permisos, e.sospechosos]); }
	function aplicar(est, forzar) {
		if (!est) return;
		var f = firma(est), cambio = forzar || f !== S.firma;
		E = est; S.firma = f; S.actualizado = Date.now(); S.fallo = false; S.desfase = (est.ahora || Date.now()) - Date.now();
		if (est.creado === 'creado') toast('El día ' + est.fecha + ' se armó solo con la configuración base.', 'ok');
		if (S.tab === 'sap') S.sap = null;
		if (!S.ed) {
			if (cambio) pintar(); else { var m = raiz.querySelector('.ct2-meta'); if (m) m.outerHTML = htmlMeta(); pintarMonitor(); }
			if (S.detalle) pintarDetalle();
		}
		if (S.tab === 'sap' && !S.ed) cargarSap();
	}
	function pintarMonitor() { var m = raiz.querySelector('[data-monitor]'); if (m && E.dia) m.innerHTML = htmlMonitor(); }
	function cargar(fecha, asegurar) {
		return api(q(URL_.estado, { fecha: fecha, asegurar: asegurar ? 1 : 0 })).then(function (est) { aplicar(est); return est; });
	}
	function refrescar() {
		if (S.ed || document.hidden || S.ocupado) return;
		cargar(E.fecha, false).then(function (est) {
			if (S.siguiendoHoy && est.hoy !== est.fecha) return irA(est.hoy);
		}).catch(function () { S.fallo = true; var m = raiz.querySelector('.ct2-meta'); if (m) m.outerHTML = htmlMeta(); });
	}
	function irA(fecha) {
		S.siguiendoHoy = fecha === E.hoy; S.sap = S.hist = null; cerrarDetalle();
		var u = new URL(location.href); if (fecha === E.hoy) u.searchParams.delete('fecha'); else u.searchParams.set('fecha', fecha); history.replaceState(null, '', u);
		return cargar(fecha, true).catch(function (e) { toast(e.message, 'err'); });
	}
	function accion(url, cuerpo, ok, celda) {
		S.ocupado = true;
		if (celda) celda.classList.add('marcando');
		return api(url, { cuerpo: cuerpo }).then(function (r) {
			S.hist = null; aplicar(r.estado, true);
			if (ok) toast(typeof ok === 'function' ? ok(r) : ok, 'ok');
			return r;
		}).catch(function (e) { if (celda) celda.classList.remove('marcando'); toast(e.message, 'err'); throw e; })
			.finally(function () { S.ocupado = false; });
	}

	// ── Toque rápido con Deshacer ──────────────────────────────────────
	function tocar(codigo, el) {
		var r = E.dia.rutas.filter(function (x) { return x.codigo === codigo; })[0];
		if (!r) return;
		if (!toqueRapido() || estadoRuta(r) === 'DESPACHADA') { abrirDetalle(codigo); return; }
		var celda = el.closest('.ct2-cell');
		accion(URL_.horas, { fecha: E.fecha, codigo: codigo, rapido: true }, null, celda).then(function (res) {
			var r2 = E.dia.rutas.filter(function (x) { return x.codigo === codigo; })[0] || {};
			var que = res.marco, hh = hora(que === 'salida' ? r2.fin : r2.inicio);
			var c = raiz.querySelector('[data-celda="' + (window.CSS && CSS.escape ? CSS.escape(codigo) : codigo) + '"]'); if (c) c.classList.add('resalta');
			toast((que === 'salida' ? 'Salida' : 'Ingreso') + ' de ' + codigo + ' marcado a las ' + hh + '.', 'ok', {
				label: 'Deshacer', fn: function () { accion(URL_.deshacer, { fecha: E.fecha, codigo: codigo, que: que }, 'Se deshizo ' + (que === 'salida' ? 'la salida' : 'el ingreso') + ' de ' + codigo + '.'); }
			});
		}).catch(function () { /* ya se avisó */ });
	}
	function abrirDetalle(c) { S.detalle = c; S.detIni = S.detFin = null; pintarDetalle(); }

	// ── Editor «Editar orden» ──────────────────────────────────────────
	function tableroInicial() {
		if (E.tablero && totalRutas(E.tablero)) return normTablero(E.tablero);
		if (E.base && E.base.rutas) return normTablero(E.base.tablero);
		var t = { andenes: [], rutas: {} };
		['ANDEN1', 'ANDEN2', 'ANDEN3', 'SUPER'].forEach(function (n, i) { t.andenes.push({ id: n, nombre: n, orden: i + 1 }); t.rutas[n] = []; });
		return t;
	}
	function abrirEditor(opts) {
		opts = opts || {};
		var modo = opts.modo || 'dia', ini = modo === 'base' ? normTablero((E.base && E.base.tablero) || { andenes: [] }) : tableroInicial();
		S.ed = { modo: modo, inicial: ini, t: normTablero(ini), pila: [], error: null, avisos: [], excel: null, origen: 'editor', copiadoDe: null,
			tambienBase: modo === 'dia' && E.permisos.base && !(E.base && E.base.rutas), guardando: false, arrastra: null, sobre: null };
		cerrarDetalle();
		pintar();
		if (opts.excel) setTimeout(function () { var f = raiz.querySelector('[data-ed-archivo]'); if (f) f.click(); }, 50);
		if (opts.copiarAyer) copiarDe(sumarDias(E.fecha, -1));
		window.scrollTo({ top: 0, behavior: 'smooth' });
	}
	function cambiosEd() { return diferencias(S.ed.inicial, S.ed.t); }
	function aplicarEd(fn) {
		try {
			var n = fn(S.ed.t); if (!n || n === S.ed.t) return;
			S.ed.pila = S.ed.pila.slice(-49).concat([S.ed.t]); S.ed.t = normTablero(n); S.ed.error = null;
		} catch (e) { S.ed.error = e.message; }
		pintarEditor();
	}
	function pintarEditor() {
		var ed = S.ed, t = ed.t, errs = validar(t), cambios = cambiosEd(), sos = sospechosos(t), est = {};
		raiz.className = 'ct2';
		(E.dia && ed.modo === 'dia' ? E.dia.rutas : []).forEach(function (r) { est[r.codigo] = estadoRuta(r); });
		var raros = {}; sos.forEach(function (s) { raros[s.codigo] = 1; });
		var b = E.base && E.base.rutas;
		var titulo = ed.modo === 'base' ? 'Editar la configuración base' : 'Editar orden · ' + E.fecha;
		var cols = t.andenes.map(function (a, ai) {
			var l = t.rutas[a.id];
			return '<div class="ct2-ed-col" data-col="' + h(a.id) + '">' +
				'<div class="ct2-ed-ch"><button type="button" class="ct2-mini" data-a="ed-anden-mover" data-id="' + h(a.id) + '" data-d="-1" title="Mover a la izquierda" aria-label="Mover ' + h(a.nombre) + ' a la izquierda"' + (ai === 0 ? ' disabled' : '') + '>' + icono('chevron-left') + '</button>' +
				'<input value="' + h(a.nombre) + '" maxlength="' + LIM.anden + '" data-a="ed-anden-nombre" data-id="' + h(a.id) + '" aria-label="Nombre del andén">' +
				'<span class="n">' + l.length + '</span>' +
				'<button type="button" class="ct2-mini" data-a="ed-anden-mover" data-id="' + h(a.id) + '" data-d="1" title="Mover a la derecha" aria-label="Mover ' + h(a.nombre) + ' a la derecha"' + (ai === t.andenes.length - 1 ? ' disabled' : '') + '>' + icono('chevron-right') + '</button>' +
				'<button type="button" class="ct2-mini peligro" data-a="ed-anden-quitar" data-id="' + h(a.id) + '" title="Quitar andén" aria-label="Quitar ' + h(a.nombre) + '">' + icono('times') + '</button></div>' +
				'<div class="ct2-ed-list" data-lista="' + h(a.id) + '">' + l.map(function (c, i) {
					return '<div class="ct2-ed-item ' + (est[c] || '') + (raros[c] ? ' raro' : '') + '" draggable="true" data-ruta="' + h(c) + '" data-anden="' + h(a.id) + '" data-i="' + i + '"' + (raros[c] ? ' title="No parece una ruta"' : '') + '>' +
						'<span class="n">' + (i + 1) + '</span><span class="c">' + h(c) + '</span>' +
						'<button type="button" class="ct2-mini" data-a="ed-sube" data-ruta="' + h(c) + '" aria-label="Subir ' + h(c) + '"' + (i === 0 ? ' disabled' : '') + '>' + icono('arrow-up') + '</button>' +
						'<button type="button" class="ct2-mini" data-a="ed-baja" data-ruta="' + h(c) + '" aria-label="Bajar ' + h(c) + '"' + (i === l.length - 1 ? ' disabled' : '') + '>' + icono('arrow-down') + '</button>' +
						'<span class="mov" title="Cambiar de andén"><select data-a="ed-mover" data-ruta="' + h(c) + '" aria-label="Cambiar ' + h(c) + ' de andén">' + t.andenes.map(function (o) { return '<option value="' + h(o.id) + '"' + (o.id === a.id ? ' selected' : '') + '>' + h(o.id === a.id ? o.nombre + ' (actual)' : 'Pasar a ' + o.nombre) + '</option>'; }).join('') + '</select><span>' + icono('exchange-alt') + '</span></span>' +
						'<button type="button" class="ct2-mini peligro" data-a="ed-quitar" data-ruta="' + h(c) + '" aria-label="Quitar ' + h(c) + '">' + icono('times') + '</button></div>';
				}).join('') + '</div>' +
				'<form class="ct2-ed-add" data-a="ed-agregar" data-id="' + h(a.id) + '"><input placeholder="Ruta (ej. P33)" maxlength="' + (LIM.ruta + 2) + '" aria-label="Agregar ruta a ' + h(a.nombre) + '"><button type="submit" class="ct2-btn sm" aria-label="Agregar">' + icono('plus') + '</button></form></div>';
		}).join('') + '<form class="ct2-ed-col ct2-ed-nuevo" data-a="ed-anden-nuevo"><b style="font-size:12px;color:var(--muted)">Nuevo andén</b><div class="ct2-ed-add" style="border:0;padding:0"><input placeholder="ANDEN7" maxlength="' + LIM.anden + '" aria-label="Nombre del andén nuevo"><button type="submit" class="ct2-btn sm" aria-label="Agregar andén">' + icono('plus') + '</button></div></form>';

		var herr = '<div class="ct2-fila">' +
			'<button type="button" class="ct2-btn" data-a="ed-excel">' + icono('file-upload') + ' Cargar Excel</button><input type="file" accept=".xlsx,.xls,.csv" data-ed-archivo style="display:none">' +
			(b && ed.modo === 'dia' ? '<button type="button" class="ct2-btn" data-a="ed-base" title="Reemplaza el borrador por la configuración base">' + icono('layer-group') + ' Usar la base (v' + E.base.version + ')</button>' : '') +
			'<button type="button" class="ct2-btn" data-a="ed-ayer">' + icono('copy') + ' Copiar el orden de ayer</button>' +
			'<span class="ct2-fila" style="gap:4px"><input type="date" class="ct2-btn" style="padding:0 6px" data-ed-desde value="' + h(sumarDias(E.fecha, -7)) + '" max="' + h(E.hoy) + '" aria-label="Fecha para copiar"><button type="button" class="ct2-btn" data-a="ed-copiar">Copiar de esa fecha</button></span>' +
			'<button type="button" class="ct2-btn" data-a="ed-deshacer"' + (ed.pila.length ? '' : ' disabled') + '>' + icono('undo') + ' Deshacer</button>' +
			'<button type="button" class="ct2-btn" data-a="ed-descartar"' + (cambios.length ? '' : ' disabled') + '>Descartar cambios</button>' +
			'<button type="button" class="ct2-btn fantasma" data-a="ed-descargar" title="Mismo formato de Tools: fila 2 = andenes">' + icono('file-download') + ' Excel del borrador</button></div>';
		var avisoSos = sos.length ? '<div class="ct2-aviso"><i class="fas fa-exclamation-triangle"></i><div><b>' + sos.length + ' código' + (sos.length > 1 ? 's no parecen rutas' : ' no parece ruta') + '.</b> Usted decide: quítelos o corríjalos (no se borran solos).' +
			'<div style="display:grid;gap:4px;margin-top:6px">' + sos.slice(0, 30).map(function (s) {
				return '<div class="ct2-fila" style="gap:6px"><b class="mono">' + h(s.codigo) + '</b><span style="color:var(--muted)">en ' + h(s.anden) + ' · ' + h(s.motivo) + '</span>' +
					'<button type="button" class="ct2-btn sm peligro" data-a="ed-quitar" data-ruta="' + h(s.original) + '">Quitar</button>' +
					(s.sugerencia ? '<button type="button" class="ct2-btn sm" data-a="ed-renombrar" data-ruta="' + h(s.original) + '" data-v="' + h(s.sugerencia) + '">Cambiar a ' + h(s.sugerencia) + '</button>' : '') + '</div>';
			}).join('') + '</div>' + (sos.length > 1 ? '<div class="ct2-fila"><button type="button" class="ct2-btn sm peligro" data-a="ed-quitar-raros">Quitar los ' + sos.length + '</button></div>' : '') + '</div></div>' : '';
		var guardar = '<div class="ct2-panel"><h3>Guardar <small>' + (cambios.length ? cambios.length + ' cambio' + (cambios.length > 1 ? 's' : '') + ' sin guardar' : 'Sin cambios') + '</small></h3><div class="ct2-pad" style="display:grid;gap:10px">' +
			(cambios.length ? '<div class="ct2-cambios">' + cambios.slice(0, 10).map(function (c) { return '<span>• ' + h(c) + '</span>'; }).join('') + (cambios.length > 10 ? '<span>… y ' + (cambios.length - 10) + ' más</span>' : '') + '</div>' : '') +
			(errs.length ? '<div class="ct2-errs">' + errs.slice(0, 6).map(function (e) { return '<span>' + icono('times-circle') + ' ' + h(e) + '</span>'; }).join('') + '</div>' : '') +
			(ed.modo === 'dia' && E.permisos.base ? '<label class="ct2-check"><input type="checkbox" data-a="ed-tambien"' + (ed.tambienBase ? ' checked' : '') + '> Guardar también como configuración base (los próximos días arrancan así)</label>' : '') +
			'<div class="ct2-fila">' +
			(ed.modo === 'dia' ? '<button type="button" class="ct2-btn pri" data-a="ed-guardar"' + (errs.length || ed.guardando || (!cambios.length && !ed.tambienBase && E.dia) ? ' disabled' : '') + '>' + icono('save') + ' ' + (ed.guardando ? 'Guardando…' : 'Guardar en el día') + '</button>' : '') +
			(E.permisos.base ? '<button type="button" class="ct2-btn' + (ed.modo === 'base' ? ' pri' : '') + '" data-a="ed-guardar-base"' + (errs.length || ed.guardando || !totalRutas(t) ? ' disabled' : '') + ' title="Solo cambia la configuración base; el tablero de este día queda como está">' + icono('layer-group') + ' Guardar ' + (ed.modo === 'base' ? 'la configuración base' : 'solo como configuración base') + '</button>' : '') +
			'<button type="button" class="ct2-btn fantasma" data-a="ed-cancelar">Cancelar</button></div>' +
			'<div style="font-size:11.5px;color:var(--muted)">Ruta: hasta ' + LIM.ruta + ' caracteres, sin repetir en el día. Andén: hasta ' + LIM.anden + ' caracteres. Las rutas que ya tienen ingreso o salida conservan sus horas.</div></div></div>';

		var sx = raiz.querySelector('.ct2-ed-cols'), sl = sx ? sx.scrollLeft : 0;
		raiz.innerHTML = '<div class="ct2-panel"><h3>' + h(titulo) + ' <small>' + t.andenes.length + ' andenes · ' + totalRutas(t) + ' rutas</small></h3><div class="ct2-pad" style="display:grid;gap:10px">' + herr +
			(ed.excel ? '<div style="font-size:12.5px">' + icono('file-excel') + ' Excel cargado: <b>' + h(ed.excel) + '</b> (revise y pulse Guardar).</div>' : '') +
			(ed.copiadoDe ? '<div style="font-size:12.5px">' + icono('copy') + ' Orden copiado del <b>' + h(ed.copiadoDe) + '</b> (revise y pulse Guardar).</div>' : '') +
			(ed.avisos.length ? '<div class="ct2-cambios" style="color:var(--warning)">' + ed.avisos.slice(0, 8).map(function (a) { return '<span>' + icono('exclamation-triangle') + ' ' + h(a) + '</span>'; }).join('') + (ed.avisos.length > 8 ? '<span>… y ' + (ed.avisos.length - 8) + ' avisos más</span>' : '') + '</div>' : '') +
			(ed.error ? '<div class="ct2-errs"><span>' + icono('times-circle') + ' ' + h(ed.error) + '</span></div>' : '') +
			'<div style="font-size:12px;color:var(--muted)">Arrastre las rutas para cambiar su orden o pasarlas a otro andén. En el celular use ↑ ↓ y ' + icono('exchange-alt') + ' para cambiar de andén. Nada se guarda hasta pulsar «Guardar».</div></div></div>' +
			avisoSos + '<div class="ct2-ed-cols">' + cols + '</div>' + guardar;
		sx = raiz.querySelector('.ct2-ed-cols'); if (sx) sx.scrollLeft = sl;
	}
	function salirEditor() { S.ed = null; pintar(); }
	function copiarDe(fecha) {
		if (!fecha) return;
		api(q(URL_.copiar, { desde: fecha })).then(function (r) {
			var t = normTablero(r.tablero);
			aplicarEd(function () { return t; }); S.ed.copiadoDe = fecha; S.ed.origen = 'copia'; S.ed.excel = null; S.ed.avisos = []; pintarEditor();
			toast('Se copió el orden del ' + fecha + ' (' + r.rutas + ' rutas). Revise y pulse Guardar.', 'ok');
		}).catch(function (e) { toast(e.message, 'err'); });
	}
	function leerExcel(file) {
		var fd = new FormData(); fd.append('archivo', file); fd.append('previo', JSON.stringify(S.ed.t));
		api(URL_.leerExcel, { cuerpo: fd }).then(function (r) {
			aplicarEd(function () { return normTablero(r.tablero); });
			S.ed.excel = r.archivo; S.ed.avisos = r.avisos || []; S.ed.origen = 'excel'; S.ed.copiadoDe = null; pintarEditor();
		}).catch(function (e) { S.ed.error = e.message; pintarEditor(); });
	}
	function descargar(url, cuerpo, nombre) {
		api(url, { cuerpo: cuerpo, blob: true }).then(function (blob) {
			var a = document.createElement('a'); a.href = URL.createObjectURL(blob); a.download = nombre; document.body.appendChild(a); a.click();
			setTimeout(function () { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
		}).catch(function (e) { toast(e.message, 'err'); });
	}
	function guardarEd(soloBase) {
		var ed = S.ed; if (validar(ed.t).length) return;
		ed.guardando = true; pintarEditor();
		var p = soloBase
			? accion(URL_.base, { fecha: E.fecha, tablero: ed.t, origen: ed.origen === 'excel' ? 'excel' : 'editor' }, function (r) { return 'Guardado como configuración base v' + r.version + ': los próximos días arrancan así.'; })
			: accion(URL_.tablero, { fecha: E.fecha, tablero: ed.t, tambienBase: !!ed.tambienBase, origen: ed.origen, archivo: ed.excel, copiadoDe: ed.copiadoDe },
				ed.tambienBase ? 'Guardado en el día y como configuración base.' : 'Tablero del día guardado. La cola de los armadores ya sigue el nuevo orden.');
		p.then(function () { if (!soloBase || ed.modo === 'base') salirEditor(); else { ed.guardando = false; ed.inicial = normTablero(ed.t); pintarEditor(); } })
			.catch(function () { ed.guardando = false; pintarEditor(); });
	}

	// ── Pestañas: SAP ↔ T2, Indicadores, Historial, Opciones ───────────
	function cargarSap() {
		if (S.cargando.sap) return; S.cargando.sap = true;
		api(q(URL_.sap, { fecha: E.fecha })).then(function (r) { S.sap = r; }).catch(function (e) { S.sap = { error: e.message }; })
			.finally(function () { S.cargando.sap = false; if (S.tab === 'sap' && !S.ed) { var c = raiz.querySelector('[data-cont]'); if (c) c.innerHTML = htmlSap(); } });
	}
	function htmlSap() {
		var c = S.sap;
		if (!c) { cargarSap(); return '<div class="ct2-panel"><div class="ct2-vacio">Leyendo los marbetes…</div></div>'; }
		if (c.error) return '<div class="ct2-aviso"><i class="fas fa-exclamation-triangle"></i><div>' + h(c.error) + '</div></div>';
		if (!c.disponible) return '<div class="ct2-panel"><div class="ct2-vacio">' + icono('box') + '<b>No hay marbetes para comparar</b><span>Los marbetes se cargan desde SAP en Indega.</span></div></div>';
		if (!c.aplica) return '<div class="ct2-aviso info"><i class="fas fa-info-circle"></i><div><b>Los marbetes del turno se comparan con el tablero de hoy (' + h(E.hoy) + ').</b> Para un día pasado use Indicadores o Historial.<div class="ct2-fila"><button type="button" class="ct2-btn sm" data-a="hoy">Ir a hoy</button></div></div></div>';
		var sinMb = c.sinT2.reduce(function (s, x) { return s + x.marbetes; }, 0);
		var tag = function (e) { return '<span class="ct2-cell ' + e + '" style="display:inline-block;width:auto;min-height:0;padding:1px 8px;font-size:11.5px;font-weight:700;cursor:default">' + ESTADO[e] + '</span>'; };
		return '<div class="ct2-kpis">' +
			'<div class="ct2-kpi"><div class="l">Rutas del tablero con marbetes</div><div class="v">' + c.filas.length + '</div><div class="d">' + c.totalMarbetes + ' marbetes del turno</div></div>' +
			'<div class="ct2-kpi" style="--k:var(--warning)"><div class="l">Rutas de marbetes que NO están en el tablero</div><div class="v">' + c.sinT2.length + '</div><div class="d">' + sinMb + ' marbetes van al final de la cola («Sin T2»)</div></div>' +
			'<div class="ct2-kpi" style="--k:var(--muted)"><div class="l">Rutas del tablero sin marbetes</div><div class="v">' + c.sinMarbetes.length + '</div><div class="d">todavía sin cargar en SAP</div></div></div>' +
			(c.sinT2.length ? '<div class="ct2-panel"><h3>Rutas de los marbetes que NO están en el tablero <small>Sus marbetes van al final de la cola. Agréguelas con «Editar orden» si salen hoy.</small></h3><div class="ct2-scroll"><table class="ct2-tbl"><thead><tr><th>Ruta (SAP)</th><th class="num">Marbetes</th><th>Familias</th></tr></thead><tbody>' +
				c.sinT2.map(function (x) { return '<tr><td><b class="mono">' + h(x.ruta) + '</b></td><td class="num">' + x.marbetes + '</td><td>' + h(x.familias.join(', ')) + '</td></tr>'; }).join('') + '</tbody></table></div></div>' : '') +
			'<div class="ct2-panel"><h3>Rutas del tablero con marbetes <small>En el orden de salida</small></h3><div class="ct2-scroll"><table class="ct2-tbl"><thead><tr><th class="num">Sale</th><th>Ruta</th><th>Andén · #</th><th>Estado</th><th class="num">Marbetes</th><th class="num">Listos</th><th class="num">En armado</th><th class="num">En cola</th><th>Familias</th></tr></thead><tbody>' +
			(c.filas.length ? c.filas.map(function (f) {
				return '<tr><td class="num">' + f.sale + '</td><td><b class="mono">' + h(f.codigo) + '</b></td><td>' + h(f.anden) + ' · #' + f.orden + '</td><td>' + tag(f.estado) + '</td><td class="num">' + f.marbetes + '</td><td class="num">' + f.listos + '</td><td class="num">' + f.enCurso + '</td><td class="num">' + f.pendientes + '</td><td style="font-size:12px">' +
					h(f.familias.map(function (x) { return x.code + ' ' + x.listos + '/' + x.marbetes; }).join(' · ')) + '</td></tr>';
			}).join('') : '<tr><td colspan="9" style="text-align:center;color:var(--muted);padding:18px">Ningún marbete cargado coincide con las rutas del tablero.</td></tr>') + '</tbody></table></div></div>' +
			(c.sinMarbetes.length ? '<div class="ct2-panel"><h3>Rutas del tablero sin marbetes <small>' + c.sinMarbetes.length + ' rutas</small></h3><div class="ct2-pad ct2-chips">' +
				c.sinMarbetes.map(function (r) { return '<span class="ct2-tag mono" title="' + h(r.anden + ' #' + r.orden) + '">' + h(r.codigo) + '</span>'; }).join('') + '</div></div>' : '');
	}

	function cargarIndicadores() {
		var i = S.ind || {}; i.cargando = true; S.ind = i;
		api(q(URL_.indicadores, { desde: i.desde, hasta: i.hasta })).then(function (r) { S.ind = { desde: r.desde, hasta: r.hasta, datos: r }; })
			.catch(function (e) { S.ind = { desde: i.desde, hasta: i.hasta, error: e.message }; })
			.finally(function () { if (S.tab === 'indicadores' && !S.ed) { var c = raiz.querySelector('[data-cont]'); if (c) c.innerHTML = htmlIndicadores(); } });
	}
	function htmlIndicadores() {
		var i = S.ind;
		if (!i) { S.ind = { desde: sumarDias(E.hoy, -29), hasta: E.hoy }; cargarIndicadores(); i = S.ind; }
		var filtro = '<div class="ct2-bar"><label class="ct2-campo">Desde<input type="date" data-a="ind-desde" value="' + h(i.desde) + '" max="' + h(i.hasta) + '"></label><label class="ct2-campo">Hasta<input type="date" data-a="ind-hasta" value="' + h(i.hasta) + '" min="' + h(i.desde) + '"></label>' +
			'<span style="font-size:12px;color:var(--muted);align-self:center">Meta: ' + E.opciones.metaMinutos + ' min por ruta (Opciones)</span></div>';
		if (i.error) return filtro + '<div class="ct2-aviso"><i class="fas fa-exclamation-triangle"></i><div>' + h(i.error) + '</div></div>';
		if (!i.datos) return filtro + '<div class="ct2-panel"><div class="ct2-vacio">Calculando…</div></div>';
		var d = i.datos, meta = d.meta, col = function (a) { return PALETA[d.andenes.indexOf(a) % PALETA.length]; };
		if (!d.totalRegistros) return filtro + '<div class="ct2-panel"><div class="ct2-vacio">' + icono('chart-line') + '<b>No hay días con tablero en este rango.</b></div></div>';
		var rojo = function (v) { return v != null && v >= meta ? ' style="color:var(--danger)"' : ' style="color:var(--success)"'; };
		return filtro + '<div class="ct2-kpis">' +
			'<div class="ct2-kpi"><div class="l">Rutas</div><div class="v">' + d.rutasDistintas + '</div><div class="d">' + d.totalRegistros + ' cargues en ' + d.porDia.length + ' días</div></div>' +
			'<div class="ct2-kpi" style="--k:var(--success)"><div class="l">Cumplimiento</div><div class="v">' + pct(d.cumplimiento) + '%</div><div class="d">rutas con tiempo ≤ ' + meta + ' min</div></div>' +
			'<div class="ct2-kpi" style="--k:var(--muted)"><div class="l">Tiempo promedio</div><div class="v">' + (d.tiempoProm == null ? '—' : pct(d.tiempoProm)) + ' <small style="font-size:13px">min</small></div><div class="d">ingreso → salida</div></div></div>' +
			'<div class="ct2-panel"><h3>Tiempo de cargue por andén <small>minutos, rutas con ingreso y salida</small></h3><div class="ct2-scroll"><table class="ct2-tbl"><thead><tr><th>Andén</th><th class="num">Cant.</th><th class="num">Mín.</th><th class="num">Prom.</th><th class="num">Mediana</th><th class="num">Máx.</th></tr></thead><tbody>' +
			d.porAnden.map(function (s) { return '<tr><td><i style="display:inline-block;width:10px;height:10px;border-radius:3px;margin-right:6px;background:' + col(s.clave) + '"></i><b>' + h(s.clave) + '</b></td><td class="num">' + s.count + '</td><td class="num">' + s.min + '</td><td class="num"' + rojo(s.avg) + '>' + s.avg + '</td><td class="num"' + rojo(s.mediana) + '>' + s.mediana + '</td><td class="num"' + rojo(s.max) + '>' + s.max + '</td></tr>'; }).join('') +
			'</tbody></table></div></div>' +
			'<div class="ct2-panel"><h3>Mediana de tiempo por andén <small>por día, minutos · la línea punteada es la meta</small></h3><div class="ct2-pad ct2-grafico">' + grafico(d, col) + '</div></div>' +
			'<div class="ct2-panel"><h3>Avance por día <small>despachadas / rutas por andén</small></h3><div class="ct2-scroll"><table class="ct2-tbl"><thead><tr><th>Fecha</th>' + d.andenes.map(function (a) { return '<th class="num">' + h(a) + '</th>'; }).join('') + '<th class="num">Total</th><th class="num">Prom. min</th><th class="num">Cumpl.</th></tr></thead><tbody>' +
			d.porDia.slice().reverse().map(function (x) {
				return '<tr><td class="mono"><a href="#" data-a="ir-fecha" data-f="' + h(x.fecha) + '">' + h(x.fecha) + '</a></td>' + d.andenes.map(function (a) {
					var v = obj(x.avancePorAnden)[a]; if (!v) return '<td class="num" style="color:var(--muted)">—</td>';
					var p = v.total ? v.terminadas / v.total * 100 : 0, bg = p >= 100 ? '#5cb85c' : p >= 50 ? '#f0ad4e' : '#d9534f';
					return '<td class="num" style="background:color-mix(in srgb,' + bg + ' 20%,transparent)">' + v.terminadas + '/' + v.total + ' (' + Math.round(p) + '%)</td>';
				}).join('') + '<td class="num"><b>' + x.despachadas + '/' + x.total + '</b></td><td class="num">' + (x.tiempoProm == null ? '—' : pct(x.tiempoProm)) + '</td><td class="num">' + pct(x.cumplimiento) + '%</td></tr>';
			}).join('') + '</tbody></table></div></div>' +
			'<div class="ct2-panel"><h3>Rutas más lentas <small>promedio de minutos en el rango</small></h3><div class="ct2-scroll"><table class="ct2-tbl"><thead><tr><th>Ruta</th><th class="num">Cargues</th><th class="num">Prom.</th><th class="num">Mediana</th><th class="num">Máx.</th></tr></thead><tbody>' +
			d.porRuta.slice(0, 10).map(function (s) { return '<tr><td><b class="mono">' + h(s.clave) + '</b></td><td class="num">' + s.count + '</td><td class="num"' + rojo(s.avg) + '>' + s.avg + '</td><td class="num">' + s.mediana + '</td><td class="num">' + s.max + '</td></tr>'; }).join('') +
			'</tbody></table></div></div>';
	}
	/** Líneas en SVG hecho a mano: mediana por andén por día y la meta. */
	function grafico(d, col) {
		var dias = d.porDia; if (dias.length < 2) return '<div style="text-align:center;color:var(--muted);padding:16px">Se necesitan al menos dos días con datos.</div>';
		var W = 760, H = 240, L = 36, R = 10, T = 10, B = 26, max = d.meta;
		dias.forEach(function (x) { Object.keys(obj(x.medianaPorAnden)).forEach(function (a) { max = Math.max(max, x.medianaPorAnden[a] || 0); }); });
		max = Math.ceil(max * 1.1 / 10) * 10 || 10;
		var X = function (i) { return L + i * (W - L - R) / (dias.length - 1); }, Y = function (v) { return T + (H - T - B) * (1 - v / max); };
		var s = '<svg viewBox="0 0 ' + W + ' ' + H + '" role="img" aria-label="Mediana de minutos de cargue por andén y por día">';
		for (var k = 0; k <= 4; k++) { var v = Math.round(max * k / 4), y = Y(v); s += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + y + '" y2="' + y + '" stroke="var(--border)" stroke-dasharray="3 3"/><text x="' + (L - 6) + '" y="' + (y + 3) + '" text-anchor="end">' + v + '</text>'; }
		s += '<line x1="' + L + '" x2="' + (W - R) + '" y1="' + Y(d.meta) + '" y2="' + Y(d.meta) + '" stroke="var(--danger)" stroke-dasharray="6 4" stroke-width="1.5"/>';
		var paso = Math.ceil(dias.length / 10);
		dias.forEach(function (x, i) { if (i % paso === 0 || i === dias.length - 1) s += '<text x="' + X(i) + '" y="' + (H - 8) + '" text-anchor="middle">' + h(x.fecha.slice(5)) + '</text>'; });
		d.andenes.forEach(function (a) {
			var pts = [], path = '';
			dias.forEach(function (x, i) { var v = obj(x.medianaPorAnden)[a]; if (v != null) pts.push([X(i), Y(v), v, x.fecha]); });
			pts.forEach(function (p, i) { path += (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1); });
			if (path) s += '<path d="' + path + '" fill="none" stroke="' + col(a) + '" stroke-width="2"/>';
			pts.forEach(function (p) { s += '<circle cx="' + p[0].toFixed(1) + '" cy="' + p[1].toFixed(1) + '" r="3" fill="' + col(a) + '"><title>' + h(a + ' · ' + p[3] + ': ' + p[2] + ' min') + '</title></circle>'; });
		});
		return s + '</svg><div class="ct2-ley">' + d.andenes.map(function (a) { return '<span><i style="background:' + col(a) + '"></i>' + h(a) + '</span>'; }).join('') + '<span><i style="background:var(--danger)"></i>Meta ' + d.meta + ' min</span></div>';
	}

	function cargarHistorial() {
		api(q(URL_.historial, { fecha: E.fecha })).then(function (r) { S.hist = r; }).catch(function (e) { S.hist = { error: e.message }; })
			.finally(function () { if (S.tab === 'historial' && !S.ed) { var c = raiz.querySelector('[data-cont]'); if (c) c.innerHTML = htmlHistorial(); } });
	}
	function htmlHistorial() {
		var x = S.hist;
		if (!x || x.fecha !== E.fecha) { if (!x || !x.cargando) { S.hist = { cargando: true, fecha: E.fecha }; cargarHistorial(); } return '<div class="ct2-panel"><div class="ct2-vacio">Leyendo el historial…</div></div>'; }
		if (x.cargando) return '<div class="ct2-panel"><div class="ct2-vacio">Leyendo el historial…</div></div>';
		if (x.error) return '<div class="ct2-aviso"><i class="fas fa-exclamation-triangle"></i><div>' + h(x.error) + '</div></div>';
		return '<div class="ct2-panel"><h3>Historial del ' + h(E.fecha) + ' <small>Quién cambió qué y cuándo (no se puede borrar)</small></h3>' +
			(x.historial.length ? '<div class="ct2-hist">' + x.historial.map(function (it) {
				return '<div><span class="t">' + h(it.hora) + '</span><span><b>' + h(it.etiqueta) + '</b> · ' + h(it.nombre) + '<br><span class="det">' + h(it.detalle) + '</span></span></div>';
			}).join('') + '</div>' : '<div class="ct2-vacio">Sin cambios registrados este día.</div>') + '</div>';
	}

	function htmlOpciones() {
		var o = E.opciones, ad = E.permisos.admin, dis = ad ? '' : ' disabled', sb = (E.sospechosos && E.sospechosos.base) || [];
		var sel = function (k, ops) { return '<select name="' + k + '"' + dis + '>' + ops.map(function (p) { return '<option value="' + p[0] + '"' + (String(o[k]) === String(p[0]) ? ' selected' : '') + '>' + h(p[1]) + '</option>'; }).join('') + '</select>'; };
		return '<form class="ct2-panel" data-a="opciones"><h3>Opciones del Cargue T2 <small>' + (ad ? 'Aplican a todos los usuarios y a la cola de Indega.' : 'Solo un administrador las cambia.') + '</small></h3><div class="ct2-pad" style="display:grid;gap:14px"><div class="ct2-opc">' +
			'<label class="ct2-campo">Ordenar la cola de Indega por el tablero' + sel('ordenarCola', [['true', 'Sí'], ['false', 'No']]) + '<span class="ayuda">Los armadores toman primero los marbetes de las rutas que salen antes.</span></label>' +
			'<label class="ct2-campo">Marbetes de rutas despachadas' + sel('despachadas', [['final', 'Al final de la cola'], ['excluir', 'Fuera de la cola'], ['normal', 'Sin cambio']]) + '<span class="ayuda">Qué pasa con la cola cuando la ruta ya salió.</span></label>' +
			'<label class="ct2-campo">Inicio del turno<input type="time" name="turnoInicio" value="' + h(o.turnoInicio) + '"' + dis + '><span class="ayuda">Para el avance esperado del Monitor.</span></label>' +
			'<label class="ct2-campo">Fin del turno<input type="time" name="turnoFin" value="' + h(o.turnoFin) + '"' + dis + '></label>' +
			'<label class="ct2-campo">Fecha del tablero de hoy' + sel('modoFecha', [['calendario', 'La del calendario'], ['turnoDiaSiguiente', 'Desde el inicio del turno ya es el día siguiente']]) + '<span class="ayuda">Si el turno de la noche pertenece al día siguiente, elija la segunda.</span></label>' +
			'<label class="ct2-campo">El supervisor puede guardar la base' + sel('supervisorGuardaBase', [['true', 'Sí'], ['false', 'No, solo el administrador']]) + '</label>' +
			'<label class="ct2-campo">Meta de cargue por ruta (minutos)<input type="number" min="1" max="1440" name="metaMinutos" value="' + h(o.metaMinutos) + '"' + dis + '><span class="ayuda">Para el cumplimiento en Indicadores.</span></label>' +
			'</div>' + (ad ? '<div class="ct2-fila"><button type="submit" class="ct2-btn pri">' + icono('save') + ' Guardar opciones</button></div>' : '') + '</div></form>' +
			'<div class="ct2-panel"><h3>Configuración base <small>' + (E.base && E.base.rutas ? 'v' + E.base.version + ' · ' + E.base.rutas + ' rutas en ' + E.base.andenes + ' andenes' + (E.base.actualizadoPor ? ' · ' + h(E.base.actualizadoPor) : '') : 'todavía no hay') + '</small></h3><div class="ct2-pad" style="display:grid;gap:10px">' +
			'<span style="font-size:12.5px;color:var(--muted)">Es el tablero con el que arranca cada día. Cámbiela desde «Editar orden» (casilla «Guardar también como configuración base») o aquí.</span>' +
			(sb.length ? '<div class="ct2-aviso"><i class="fas fa-exclamation-triangle"></i><div><b>La base tiene ' + sb.length + ' código' + (sb.length > 1 ? 's que no parecen rutas' : ' que no parece ruta') + ':</b> ' + sb.map(function (x) { return '<b class="mono">' + h(x.codigo) + '</b> (' + h(x.anden) + (x.sugerencia ? ', ¿' + h(x.sugerencia) + '?' : '') + ')'; }).join(', ') + '. Ábrala en el editor para quitarlos o corregirlos; no se borran solos.</div></div>'
				: (E.base && E.base.rutas ? '<span class="ct2-tag ok" style="justify-self:start">' + icono('check') + ' Todos los códigos de la base parecen rutas</span>' : '')) +
			'<div class="ct2-fila">' + (E.permisos.base ? '<button type="button" class="ct2-btn" data-a="editar-base">' + icono('layer-group') + ' Editar la configuración base</button>' : '') +
			'<a class="ct2-btn" href="' + h(q(URL_.excel, { fecha: E.fecha })) + '">' + icono('file-download') + ' Descargar el tablero</a>' +
			'<a class="ct2-btn fantasma" href="' + h(q(URL_.anterior, { fecha: E.fecha })) + '">' + icono('history') + ' Versión anterior de la pantalla</a></div></div></div>';
	}

	// ── Eventos ────────────────────────────────────────────────────────
	var A = {
		tab: function (b) { S.tab = b.dataset.tab; if (S.tab === 'sap') S.sap = null; if (S.tab === 'historial') S.hist = null; pintar(); },
		hoy: function () { irA(E.hoy); },
		'ir-fecha': function (b, e) { e.preventDefault(); S.tab = 'tablero'; irA(b.dataset.f); },
		corregir: function (b) { S.corregir[E.fecha] = b.dataset.v === '1'; pintar(); },
		tocar: function (b) { tocar(b.dataset.cod, b); },
		detalle: function (b) { abrirDetalle(b.dataset.cod); },
		cerrar: cerrarDetalle,
		'cerrar-velo': function (b, e) { if (e.target === b) cerrarDetalle(); },
		'mon-pleg': function () { S.monAbierto = !S.monAbierto; pintarMonitor(); },
		toque: function () { guardarPref('ct2:toque', S.pref.toque === '1' ? '0' : '1'); pintar(); },
		pantalla: function () {
			if (document.fullscreenElement) document.exitFullscreen(); else if (raiz.requestFullscreen) raiz.requestFullscreen().catch(function () { toast('El navegador no permite pantalla completa.', 'err'); });
		},
		reiniciar: function () {
			if (!confirm('¿Reiniciar la operación del ' + E.fecha + '?\n\nLas rutas siguen cargadas; solo se borran las horas de ingreso y salida.')) return;
			accion(URL_.reiniciar, { fecha: E.fecha }, function (r) { return 'Operación reiniciada: se limpiaron ' + r.limpiadas + ' ruta(s).'; });
		},
		'iniciar-base': function () { accion(URL_.iniciarBase, { fecha: E.fecha }, 'Día iniciado con la configuración base.'); },
		'volver-base': function () { if (confirm('¿Volver al orden de la configuración base?\n\nLas rutas que siguen conservan sus horas; las que no están en la base salen del tablero.')) accion(URL_.iniciarBase, { fecha: E.fecha }, 'El día quedó igual a la configuración base.'); },
		'guardar-base-dia': function () { if (confirm('¿Guardar el tablero de este día como configuración base?\n\nLos próximos días arrancarán con este orden.')) accion(URL_.base, { fecha: E.fecha, tablero: E.tablero, origen: 'dia' }, function (r) { return 'Guardado como configuración base v' + r.version + '.'; }); },
		editar: function () { abrirEditor(); },
		'editar-base': function () { abrirEditor({ modo: 'base' }); },
		'excel-cargar': function () { abrirEditor({ excel: true }); },
		'copiar-ayer': function () { abrirEditor({ copiarAyer: true }); },
		'det-ingreso': function () {
			var ini = deInput(capaDetalle.querySelector('[data-det="ini"]').value), fin = deInput(capaDetalle.querySelector('[data-det="fin"]').value);
			if (!ini) return errDet('Escriba la hora de ingreso.');
			if (fin && fin < ini) return errDet('La salida no puede ser antes del ingreso.');
			var c = S.detalle; accion(URL_.horas, { fecha: E.fecha, codigo: c, inicio: ini, fin: fin }, 'Ruta ' + c + ': ' + (fin ? 'ingreso y salida guardados.' : 'ingreso marcado.')).then(cerrarDetalle, function () {});
		},
		'det-salida': function () {
			var c = S.detalle, r = E.dia.rutas.filter(function (x) { return x.codigo === c; })[0], fin = deInput(capaDetalle.querySelector('[data-det="fin"]').value) || ahora();
			if (r && fin < r.inicio) return errDet('La salida no puede ser antes del ingreso (' + hora(r.inicio) + ').');
			accion(URL_.horas, { fecha: E.fecha, codigo: c, inicio: null, fin: fin }, 'Ruta ' + c + ': salida marcada.').then(cerrarDetalle, function () {});
		},
		'det-deshacer': function (b) { var c = S.detalle; accion(URL_.deshacer, { fecha: E.fecha, codigo: c, que: b.dataset.que }, 'Ruta ' + c + ': se quitó ' + (b.dataset.que === 'salida' ? 'la salida.' : 'el ingreso.')).then(function () { S.detIni = S.detFin = null; pintarDetalle(); }, function () {}); },
		'det-limpiar': function () {
			var c = S.detalle; if (!confirm('¿Limpiar la ruta ' + c + '?\n\nSe borran la hora de ingreso, la de salida y el tiempo.')) return;
			accion(URL_.limpiar, { fecha: E.fecha, codigo: c }, 'Ruta ' + c + ' limpiada.').then(cerrarDetalle, function () {});
		},
		// editor
		'ed-excel': function () { raiz.querySelector('[data-ed-archivo]').click(); },
		'ed-base': function () { aplicarEd(function () { return normTablero(E.base.tablero); }); S.ed.origen = 'editor'; S.ed.copiadoDe = null; pintarEditor(); },
		'ed-ayer': function () { copiarDe(sumarDias(E.fecha, -1)); },
		'ed-copiar': function () { copiarDe(raiz.querySelector('[data-ed-desde]').value); },
		'ed-deshacer': function () { var ed = S.ed; if (!ed.pila.length) return; ed.t = ed.pila.pop(); pintarEditor(); },
		'ed-descartar': function () { var ed = S.ed; ed.pila.push(ed.t); ed.t = normTablero(ed.inicial); ed.excel = ed.copiadoDe = null; ed.avisos = []; ed.origen = 'editor'; pintarEditor(); },
		'ed-descargar': function () { descargar(URL_.excel, { fecha: E.fecha, tablero: JSON.stringify(S.ed.t) }, 'cargue-t2-' + E.fecha + '.xlsx'); },
		'ed-sube': function (b) { mueveRel(b.dataset.ruta, -1); },
		'ed-baja': function (b) { mueveRel(b.dataset.ruta, 1); },
		'ed-quitar': function (b) { var c = b.dataset.ruta; aplicarEd(function (t) { var n = normTablero(t); Object.keys(n.rutas).forEach(function (k) { n.rutas[k] = n.rutas[k].filter(function (r) { return r !== c; }); }); return n; }); },
		'ed-quitar-raros': function () { var l = sospechosos(S.ed.t).map(function (s) { return s.original; }); if (!confirm('¿Quitar estos ' + l.length + ' códigos del borrador?\n\n' + l.join(', '))) return; aplicarEd(function (t) { var n = normTablero(t); Object.keys(n.rutas).forEach(function (k) { n.rutas[k] = n.rutas[k].filter(function (r) { return l.indexOf(r) < 0; }); }); return n; }); },
		'ed-renombrar': function (b) { var c = b.dataset.ruta, v = b.dataset.v; aplicarEd(function (t) { var nv = codigoNuevo(t, v, c), n = normTablero(t), u = ubicar(n, c); if (!u) return t; n.rutas[u.andenId][u.indice] = nv; return n; }); },
		'ed-anden-mover': function (b) { var id = b.dataset.id, d = +b.dataset.d; aplicarEd(function (t) { var n = normTablero(t), i = n.andenes.findIndex(function (a) { return a.id === id; }), j = i + d; if (i < 0 || j < 0 || j >= n.andenes.length) return t; var x = n.andenes[i]; n.andenes[i] = n.andenes[j]; n.andenes[j] = x; n.andenes.forEach(function (a, k) { a.orden = k + 1; }); return n; }); },
		'ed-anden-quitar': function (b) {
			var id = b.dataset.id, t = S.ed.t, a = porId(t.andenes)[id], k = t.rutas[id].length;
			if (k && !confirm('¿Quitar ' + a.nombre + ' y sus ' + k + ' rutas?')) return;
			aplicarEd(function (x) { var n = normTablero(x); n.andenes = n.andenes.filter(function (y) { return y.id !== id; }).map(function (y, i) { y.orden = i + 1; return y; }); delete n.rutas[id]; return n; });
		},
		'ed-cancelar': function () { if (!cambiosEd().length || confirm('¿Salir sin guardar los cambios?')) salirEditor(); },
		'ed-guardar': function () { guardarEd(false); },
		'ed-guardar-base': function () { if (confirm('¿Guardar este orden como configuración base?\n\nLos próximos días arrancarán así. El tablero de este día no cambia.')) guardarEd(true); }
	};
	function errDet(m) { var e = capaDetalle.querySelector('[data-det-err]'); if (e) e.textContent = m; }
	function mueveRel(c, d) { aplicarEd(function (t) { var u = ubicar(t, c); if (!u) return t; var j = u.indice + d; if (j < 0 || j >= t.rutas[u.andenId].length) return t; return mover(t, c, u.andenId, j); }); }

	function alClic(e) {
		var b = e.target.closest('[data-a]'); if (!b) return;
		if (b.tagName === 'INPUT' || b.tagName === 'SELECT' || b.tagName === 'FORM') return;
		if (A[b.dataset.a]) A[b.dataset.a](b, e);
	}
	raiz.addEventListener('click', alClic);
	capaDetalle.addEventListener('click', alClic);
	raiz.addEventListener('change', function (e) {
		var b = e.target, a = b.dataset.a;
		if (b.matches('[data-ed-archivo]')) { var f = b.files && b.files[0]; if (f) leerExcel(f); b.value = ''; return; }
		if (a === 'fecha') { if (b.value) irA(b.value); return; }
		if (a === 'dens') { guardarPref('ct2:dens', b.value); pintar(); return; }
		if (a === 'mon') { guardarPref('ct2:mon', b.value); pintar(); return; }
		if (a === 'ind-desde' || a === 'ind-hasta') { if (!b.value) return; S.ind[a === 'ind-desde' ? 'desde' : 'hasta'] = b.value; S.ind.datos = null; S.ind.error = null; cargarIndicadores(); var c = raiz.querySelector('[data-cont]'); if (c) c.innerHTML = htmlIndicadores(); return; }
		if (a === 'ed-tambien') { S.ed.tambienBase = b.checked; pintarEditor(); return; }
		if (a === 'ed-mover') { var cod = b.dataset.ruta, dst = b.value; aplicarEd(function (t) { return mover(t, cod, dst, t.rutas[dst].length); }); return; }
		if (a === 'ed-anden-nombre') { var id = b.dataset.id, v = b.value; aplicarEd(function (t) { var nom = nombreAnden(t, v, id); if (nom === porId(t.andenes)[id].nombre) return t; var n = normTablero(t); n.andenes.forEach(function (x) { if (x.id === id) x.nombre = nom; }); return n; }); }
	});
	raiz.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.dataset && e.target.dataset.a === 'ed-anden-nombre') { e.preventDefault(); e.target.blur(); } });
	capaDetalle.addEventListener('input', function (e) { if (e.target.dataset.det === 'ini') S.detIni = e.target.value; if (e.target.dataset.det === 'fin') S.detFin = e.target.value; errDet(''); });
	raiz.addEventListener('submit', function (e) {
		var f = e.target, a = f.dataset.a; e.preventDefault();
		if (a === 'ed-agregar') { var inp = f.querySelector('input'), id = f.dataset.id, v = inp.value; aplicarEd(function (t) { var c = codigoNuevo(t, v); if (t.rutas[id].length >= LIM.rutasAnden) throw new Error('El andén ya tiene demasiadas rutas.'); var n = normTablero(t); n.rutas[id].push(c); return n; }); var ni = raiz.querySelector('form[data-a="ed-agregar"][data-id="' + id + '"] input'); if (ni && !S.ed.error) ni.focus(); else if (ni) ni.value = v; }
		if (a === 'ed-anden-nuevo') { var v2 = f.querySelector('input').value; aplicarEd(function (t) { var nom = nombreAnden(t, v2); if (t.andenes.length >= LIM.andenes) throw new Error('Ya hay demasiados andenes.'); var n = normTablero(t), id2 = idNuevoAnden(nom, n.andenes.map(function (x) { return x.id; })); n.andenes.push({ id: id2, nombre: nom, orden: n.andenes.length + 1 }); n.rutas[id2] = []; return n; }); }
		if (a === 'opciones') {
			var fd = new FormData(f), o = { fecha: E.fecha };
			['ordenarCola', 'supervisorGuardaBase'].forEach(function (k) { o[k] = fd.get(k) === 'true'; });
			['despachadas', 'turnoInicio', 'turnoFin', 'modoFecha'].forEach(function (k) { o[k] = fd.get(k); });
			o.metaMinutos = +fd.get('metaMinutos');
			accion(URL_.opciones, o, 'Opciones guardadas.').catch(function () {});
		}
	});
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && S.detalle) cerrarDetalle(); });
	document.addEventListener('fullscreenchange', function () { if (!S.ed) pintar(); });
	window.addEventListener('beforeunload', function (e) { if (S.ed && cambiosEd().length) { e.preventDefault(); e.returnValue = ''; } });

	// Arrastrar y soltar en el editor (computador). En el celular: ↑ ↓ y cambiar de andén.
	function marcarSobre(el, lado) {
		raiz.querySelectorAll('.ct2-ed-item.antes, .ct2-ed-item.despues, .ct2-ed-col.sobre').forEach(function (x) { x.classList.remove('antes', 'despues', 'sobre'); });
		if (el) el.classList.add(lado);
	}
	raiz.addEventListener('dragstart', function (e) {
		var it = e.target.closest && e.target.closest('.ct2-ed-item'); if (!it || !S.ed) return;
		S.ed.arrastra = it.dataset.ruta; e.dataTransfer.effectAllowed = 'move';
		try { e.dataTransfer.setData('text/plain', it.dataset.ruta); } catch (x) { /* IE */ }
		setTimeout(function () { it.classList.add('arrastrando'); }, 0);
	});
	raiz.addEventListener('dragover', function (e) {
		if (!S.ed || !S.ed.arrastra) return;
		var it = e.target.closest('.ct2-ed-item'), col = e.target.closest('.ct2-ed-col[data-col]');
		if (!col) return;
		e.preventDefault();
		if (it) {
			var r = it.getBoundingClientRect(), desp = e.clientY > r.top + r.height / 2, i = +it.dataset.i;
			S.ed.sobre = { andenId: it.dataset.anden, indice: desp ? i + 1 : i };
			marcarSobre(it, desp ? 'despues' : 'antes');
		} else {
			S.ed.sobre = { andenId: col.dataset.col, indice: S.ed.t.rutas[col.dataset.col].length };
			marcarSobre(col, 'sobre');
		}
	});
	raiz.addEventListener('drop', function (e) {
		if (!S.ed || !S.ed.arrastra || !S.ed.sobre) return;
		e.preventDefault();
		var c = S.ed.arrastra, so = S.ed.sobre, u = ubicar(S.ed.t, c), dst = so.indice;
		if (u && u.andenId === so.andenId && u.indice < dst) dst -= 1;
		S.ed.arrastra = S.ed.sobre = null;
		aplicarEd(function (t) { return mover(t, c, so.andenId, dst); });
	});
	raiz.addEventListener('dragend', function () { if (S.ed) { S.ed.arrastra = S.ed.sobre = null; marcarSobre(null); raiz.querySelectorAll('.arrastrando').forEach(function (x) { x.classList.remove('arrastrando'); }); } });

	// ── Arranque y refresco ────────────────────────────────────────────
	S.monAbierto = window.innerWidth > 640;
	S.firma = firma(E);
	pintar();
	if (E.creado === 'creado') toast('El día ' + E.fecha + ' se armó solo con la configuración base.', 'ok');
	setInterval(refrescar, 15000);
	setInterval(function () {
		var r = raiz.querySelector('[data-reloj]'); if (r) r.textContent = relojTexto();
		var rc = raiz.querySelector('[data-reloj-corto]'); if (rc) rc.textContent = hora(ahora());
	}, 1000);
	setInterval(function () { if (!S.ed && !document.hidden) pintarMonitor(); }, 30000);
	document.addEventListener('visibilitychange', function () { if (!document.hidden) refrescar(); });
})();
