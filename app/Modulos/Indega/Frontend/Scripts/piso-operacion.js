/*
 * INDEGA nativo · el día completo en las apps de piso (tablero «Indega completo»):
 *
 *  Supervisor › Inventario (WMS fase 1): existencias por SKU, EAN o ubicación (también escaneando el QR UBI:…),
 *  traslados y bloqueos con motivo. Cada movimiento lleva su clave: un reintento sin señal no lo aplica dos veces.
 *  Supervisor › Despacho: plan de gente (capacidad), patio (llamar a puerta, llegada a mano), lecturas de portería
 *  por confirmar, auditoría de la muestra de pallets, manifiestos (normal o despacho parcial) y equipos (asignar,
 *  entregar con horómetro, falla → OT en Mantenimiento).  Supervisor › Retornos: clasificar devoluciones.
 *  Patinador / cargador › Cargue: camión en puerta → «Siguiente: C3-I · Bahía 3 · lado C · abajo», el camión por dentro
 *  (desde arriba o en 3D, camion-3d.js) y la lista del manifiesto en orden de cargue → un toque por pallet → firma → cerrar.
 *  Patinador › Regreso: devoluciones por cliente y envases que vuelven (se cuentan de paso al descargar).
 *
 * Lo usan piso-supervisor.js y piso-patinador.js: IDG.PisoOp.iniciar(raiz, base, repintar) y luego html(tab).
 * Datos: GET indega/piso/operacion/estado (según el rol). Botones grandes para usar caminando y con guantes.
 */
(function () {
	'use strict';
	var IDG = window.IDG, K = IDG.K, C = K.C, esc = IDG.esc;
	var D = null, base = '', repintar = function () {}, raiz = null, ocupado = false;
	var ui = { ver3d: false, sec: null, hoja: null, manifiesto: null, regreso: { lineas: 1 }, inv: { q: '', datos: null, cargando: false, mov: { tipo: 'traslado' }, clave: null, escaner: null }, reab: null, cont: null, hallazgo: false, tap: null, reportar: false };

	var Op = (IDG.PisoOp = {
		datos: function () { return D; },
		iniciar: function (r, rutaBase, fnRepintar) {
			raiz = r; base = rutaBase; repintar = fnRepintar;
			raiz.addEventListener('click', clic);
			raiz.addEventListener('change', cambio);
			return Op.refrescar();
		},
		refrescar: function () {
			return IDG.api(base + '/estado').then(function (d) { D = d; repintar(); }).catch(function (e) { if (e.status === 401) location.reload(); });
		},
		/** Contadores para las pestañas. */
		badge: function (tab) {
			if (!D) return 0;
			if (tab === 'despacho') return (D.patio || []).filter(function (c) { return c.alerta; }).length + (D.auditoria || []).length + (D.porteria || []).length;
			if (tab === 'retornos') return (D.devoluciones || []).length;
			if (tab === 'cargue') return (D.cargue || []).filter(function (m) { return m.enPuerta; }).length;
			if (tab === 'inventario') return (D.reabasto || []).length + (D.conteos || []).length + (D.tareas || []).length;
			if (tab === 'reabasto') return (D.reabasto || []).length;
			if (tab === 'mover') return (D.reabasto || []).length + (D.tareas || []).length;
			if (tab === 'tareas') return (D.tareas || []).length;
			if (tab === 'conteo') return (D.conteos || []).length;
			return 0;
		},
		/** Guarda y repone lo que se está escribiendo (el repintado periódico no lo borra). */
		leerKeep: function (r) { var o = {}; IDG.$$('[data-keep]', r).forEach(function (x) { o[x.dataset.keep] = x.value; }); return o; },
		ponerKeep: function (r, o) { Object.keys(o || {}).forEach(function (k) { var x = IDG.$('[data-keep="' + k + '"]', r); if (x && o[k]) x.value = o[k]; }); },
		html: function (tab) {
			if (!D) return '<div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div>';
			// Supervisor: todo el inventario junto (cubre al contador y al patinador si faltan).
			if (tab === 'inventario') return tareas('hacer') + reabasto(true) + conteo(true) + reportar(ui.reportar) + inventario();
			if (tab === 'conteo') return miTurno('conteo') + conteo(false) + reportar(ui.reportar);
			if (tab === 'tareas') return reportar('fijo') + tareas('ver');
			if (tab === 'existencias') return inventario();
			if (tab === 'mover') return miTurno('mover') + tareas('hacer') + reabasto(false);
			if (tab === 'reabasto') return miTurno('mover') + reabasto(false);
			return tab === 'despacho' ? despacho() : tab === 'retornos' ? retornos() : tab === 'cargue' ? cargue() : tab === 'regreso' ? regreso() : '';
		},
		hoja: function () { return ui.inv.escaner ? '<div class="arm2-sheet-back"><div class="arm2-sheet" style="text-align:center"><div class="arm2-sheet-h">Escanear código</div><video id="inv-video" playsinline muted style="width:100%;max-height:50vh;border-radius:12px;background:#000"></video><div class="arm2-sheet-d" style="margin-top:6px">Apunta al QR de la ubicación (UBI:…) o al código de barras de la caja.</div><button class="btn" style="width:100%;margin-top:10px" data-po="inv-cerrar-escaner">Cancelar</button></div></div>' : ui.hoja ? hojaAuditoria(ui.hoja) : ''; },
		cerrarHoja: function () { if (ui.hoja) { ui.hoja = null; return true; } return false; },
		/** Después de pintar: engancha el camión en 3D del cargue (si se pidió verlo así). */
		despues: function () {
			var el = document.getElementById('po-camion3d'), m = D && ui.manifiesto ? (D.cargue || []).find(function (x) { return x.id === ui.manifiesto; }) : null;
			if (el && m && m.plano && IDG.Camion3D) IDG.Camion3D.mostrar(el, m.plano, { three: ((window.IDG_CFG || {}).rutas || {}).three, camion: 'm' + m.id });
		},
	});

	// ─── Piezas ───────────────────────────────────────────────────────────
	function btn(txt, acc, data, color, extra) {
		return '<button data-po="' + acc + '"' + Object.keys(data || {}).map(function (k) { return ' data-' + k + '="' + esc(data[k]) + '"'; }).join('') +
			' style="min-height:44px;padding:10px 14px;border-radius:12px;border:' + (color ? '0;background:' + color + ';color:#fff' : '1px solid var(--line2);background:var(--panel);color:var(--tx)') + ';font:inherit;font-weight:700;font-size:13.5px;cursor:pointer;' + (extra || '') + '">' + txt + '</button>';
	}
	function input(keep, ph, tipo, extra) { return '<input class="sup-input" data-keep="' + keep + '" placeholder="' + esc(ph) + '" type="' + (tipo || 'text') + '"' + (extra || '') + '>'; }
	function select(keep, ops, ph) { return '<select class="sup-input" data-keep="' + keep + '">' + (ph ? '<option value="">' + esc(ph) + '</option>' : '') + ops.map(function (o) { return '<option value="' + esc(o[0]) + '">' + esc(o[1]) + '</option>'; }).join('') + '</select>'; }
	function val(keep) { var x = IDG.$('[data-keep="' + keep + '"]', raiz); return x ? x.value.trim() : ''; }
	function card(titulo, sub, cuerpo, borde) { return '<div class="sup-card" style="margin-bottom:12px;' + (borde ? 'border-left:5px solid ' + borde : '') + '"><div class="sup-h">' + titulo + (sub ? ' <span>' + esc(sub) + '</span>' : '') + '</div>' + cuerpo + '</div>'; }
	/** Marca de lo que vino solo (del marbete, del T2, del manifiesto…): se puede corregir. */
	function de(t) { return t ? ' <span style="display:inline-block;padding:0 6px;border-radius:6px;font-size:10.5px;font-weight:600;line-height:17px;color:var(--accent);background:color-mix(in srgb,var(--accent) 11%,transparent)">' + esc(t) + '</span>' : ''; }
	/** Llena un campo solo si está vacío o si lo había llenado Indega (no pisa lo que escribió la persona). */
	function llenar(keep, v) {
		var x = IDG.$('[data-keep="' + keep + '"]', raiz);
		if (!x || (x.value !== '' && x.value !== x.dataset.auto)) return;
		x.value = v || ''; x.dataset.auto = x.value;
	}
	function datalistPlacas() { return '<datalist id="po-placas">' + (D.placas || []).map(function (p) { return '<option value="' + esc(p.placa) + '">' + esc(p.etiqueta || '') + '</option>'; }).join('') + '</datalist>'; }
	function chip(t, c) { return K.chip(esc(t), c ? 'color:' + c + ';border-color:' + c : ''); }

	// ─── Dueño de la tarea: «Tomar» / «Soltar» (quien la cumple) y «Le toca a…» (supervisor) ───
	var FUNCION_TIPO = { conteo: 'conteo', reabasto: 'mover', tarea: 'mover' };
	function puedeHacer(tipo) { return (D.funciones || []).indexOf(FUNCION_TIPO[tipo]) >= 0; }
	function ids(ts) { return ts.map(function (t) { return t.id; }).join(','); }
	/** A quién le toca: ts son las tareas de una tarjeta (una, o las líneas de una ubicación en el conteo). */
	function dueno(tipo, ts) {
		if (!ts.length || ts[0].asignadoA === undefined) return '';
		if (D.rol === 'supervisor') {
			var gente = (D.personal || []).filter(function (p) { return (p.funciones || []).indexOf(FUNCION_TIPO[tipo]) >= 0; });
			var de = ts[0].asignadoA ? ts[0].asignadoA.id : '', mezcla = ts.some(function (t) { return (t.asignadoA ? t.asignadoA.id : '') !== de; });
			return '<div style="display:flex;gap:6px;align-items:center;margin-top:8px"><span style="font-size:12px;color:var(--mut);white-space:nowrap">Le toca a</span>' +
				'<select class="sup-input" style="padding:7px" data-po-asignar="' + tipo + '" data-ids="' + ids(ts) + '">' +
				(mezcla ? '<option value="mezcla" selected>Varias personas…</option>' : '') +
				'<option value=""' + (!de && !mezcla ? ' selected' : '') + '>Libre (cualquiera la toma)</option>' +
				gente.map(function (p) { return '<option value="' + p.id + '"' + (!mezcla && p.id === de ? ' selected' : '') + '>' + esc(p.name) + ' · ' + esc(p.cargo || p.rol) + '</option>'; }).join('') +
				'</select></div>' + (gente.length ? '' : '<div style="font-size:11.5px;color:var(--mut);margin-top:4px">No hay nadie activo de ese cargo: regístralo en Usuarios.</div>');
		}
		if (!puedeHacer(tipo)) {
			var a = ts[0].asignadoA;
			return a ? '<div style="font-size:12px;margin-top:6px">' + chip('LA TIENE ' + a.nombre.toUpperCase(), '#2563EB') + '</div>' : '';
		}
		var mias = ts.filter(function (t) { return t.mia; }), libres = ts.filter(function (t) { return !t.asignadoA; });
		var chico = 'min-height:34px;padding:6px 12px;font-size:12.5px';
		var h = '<div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap;margin-top:8px">';
		if (mias.length) h += chip(mias.length === ts.length ? (ts.length > 1 ? 'TUYAS' : 'TUYA') : mias.length + (mias.length > 1 ? ' TUYAS' : ' TUYA'), C.green) + ' ' + btn('Soltar', 'asig', { a: 'soltar', tipo: tipo, ids: ids(mias) }, null, chico);
		if (libres.length) h += (mias.length ? '' : chip('LIBRE', C.amber) + ' ') + btn(libres.length === 1 ? 'Tomar' : 'Tomar ' + (libres.length === ts.length ? 'las ' : '') + libres.length, 'asig', { a: 'tomar', tipo: tipo, ids: ids(libres) }, '#2563EB', chico);
		return h + '</div>';
	}
	/** Lo que lleva la persona en el turno (no el supervisor: él lo ve de todos en Equipo). */
	function miTurno(tipo) {
		var m = D.miTurno;
		if (!m || D.rol === 'supervisor') return '';
		var t = tipo === 'conteo' ? m.conteos + ' líneas contadas' + (m.conteos ? ' · ' + Math.round(m.cuadrados / m.conteos * 100) + '% cuadró a la primera' : '')
			: m.mover + ' tareas hechas · ' + m.unidades + ' und';
		return '<div style="font-size:12.5px;color:var(--mut);margin:0 2px 10px">Tu turno: <b style="color:var(--tx)">' + t + '</b>' + (m.pendientes ? ' · ' + m.pendientes + (m.pendientes > 1 ? ' tuyas' : ' tuya') + ' por hacer' : '') + '</div>';
	}
	function accion(ruta, datos) {
		if (ocupado) return Promise.reject();
		ocupado = true;
		return IDG.api(base + '/' + ruta, datos || {}).then(function (r) { ocupado = false; if (r.mensaje) IDG.toast(r.mensaje, 'ok'); return Op.refrescar().then(function () { return r; }); })
			.catch(function (e) { ocupado = false; if (e && e.message) IDG.toast(e.message, 'error'); throw e; });
	}

	// ─── Reabastecimiento: bajar de la reserva a la posición de picking (supervisor y patinador) ───
	function reabasto(compacto) {
		var l = D.reabasto || [], escanea = 'BarcodeDetector' in window;
		if (!l.length) return compacto ? '' : card('Reabastecer', 'reserva → picking', '<div style="color:var(--mut);font-size:13px">Nada que bajar ahora: todas las posiciones están por encima de su mínimo.</div>');
		var h = l.map(function (t) {
			var ab = ui.reab === t.id, urg = t.prioridad === 'urgente';
			var cab = (urg ? chip('URGENTE', C.red) + ' ' : '') + '<span class="mono">' + esc(t.sku) + '</span> · ' + esc(t.texto);
			var cuerpo = '<div style="font-size:13px;color:var(--mut)">' + esc(t.descripcion || '') + '</div>' +
				'<div style="font-size:15px;margin:8px 0"><b class="mono">' + esc(t.desde) + '</b> → <b class="mono">' + esc(t.hacia) + '</b></div>' +
				(t.lote ? '<div style="font-size:12px;color:var(--mut)">Lote ' + esc(t.lote) + (t.vence ? ' · vence ' + esc(t.vence) : '') + '</div>' : '');
			cuerpo += dueno('reabasto', [t]);
			if (!ab) cuerpo += btn('Hacer', 'reab-abrir', { id: t.id }, '#2563EB', 'width:100%;margin-top:6px');
			else {
				var cj = t.porCaja > 1 ? Math.floor(t.cantidad / t.porCaja) : 0, un = t.porCaja > 1 ? t.cantidad % t.porCaja : t.cantidad;
				cuerpo += '<div style="display:grid;gap:8px;margin-top:8px">' +
					'<div style="font-size:12.5px;color:var(--mut)">1. Ve a <b>' + esc(t.desde) + '</b> y escanea su QR. 2. Baja el producto. 3. Escanea <b>' + esc(t.hacia) + '</b> y confirma.</div>' +
					'<div style="display:flex;gap:6px">' + input('reab-desde', 'Origen escaneado (' + t.desde + ')') + (escanea ? btn('📷', 'inv-escanear', { destino: 'reab-desde' }) : '') + '</div>' +
					'<div style="display:flex;gap:6px">' + input('reab-hacia', 'Destino escaneado (' + t.hacia + ')') + (escanea ? btn('📷', 'inv-escanear', { destino: 'reab-hacia' }) : '') + '</div>' +
					'<div style="display:flex;gap:6px">' + (t.porCaja > 1 ? '<label style="flex:1;font-size:12px;color:var(--mut)">Cajas (de ' + t.porCaja + ')' + input('reab-cajas', 'Cajas', 'number', ' min="0" inputmode="numeric" value="' + cj + '"') + '</label>' : '') +
					'<label style="flex:1;font-size:12px;color:var(--mut)">' + (t.porCaja > 1 ? 'Unidades sueltas' : 'Unidades') + input('reab-und', 'Unidades', 'number', ' min="0" inputmode="numeric" value="' + un + '"') + '</label></div>' +
					btn('Listo, ya está en ' + t.hacia, 'reab-hecha', { id: t.id }, C.green, 'width:100%') +
					'<div style="display:flex;gap:6px">' + input('reab-motivo', 'Si no se puede: motivo') + btn('No se puede', 'reab-cancelar', { id: t.id }, C.red) + '</div>' +
					btn('Cerrar', 'reab-abrir', { id: t.id }) + '</div>';
			}
			return card(cab, '', cuerpo, urg ? C.red : '#2563EB');
		}).join('');
		return (compacto ? '<div style="font-weight:700;margin:0 2px 8px">Reabastecer · ' + l.length + '</div>' : '') + h;
	}

	// ─── Tareas entre roles: reubicar y ubicar lo recibido (las hace el patinador o el montacarguista; las crean el contador, un retorno o el panel) ───
	var ORIGEN_TAREA = { conteo: ['CONTADOR', '#7C3AED'], retorno: ['RETORNO', '#0891B2'], manual: ['SUPERVISOR', '#2563EB'], recepcion: ['RECIBIDO', '#059669'] };
	function tareas(modo) {
		var l = D.tareas || [], escanea = 'BarcodeDetector' in window, hacer = modo === 'hacer';
		if (!l.length) return modo === 'ver' ? card('Reubicar', 'producto fuera de su lugar', '<div style="color:var(--mut);font-size:13px">No hay nada pendiente por reubicar.</div>') : '';
		var h = l.map(function (t) {
			var ab = hacer && ui.tap === t.id, o = ORIGEN_TAREA[t.origen] || [t.origen, C.amber];
			var cuerpo = '<div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">' + chip(o[0], o[1]) + ' <b class="mono">' + esc(t.sku) + '</b> · ' + esc(t.texto) + '</div>' +
				'<div style="font-size:12.5px;color:var(--mut);margin-top:2px">' + esc(t.descripcion || '') + (t.lote ? ' · lote ' + esc(t.lote) : '') + '</div>' +
				'<div style="font-size:15px;margin-top:6px"><b class="mono">' + esc(t.desde) + '</b> → <b class="mono">' + esc(t.hacia) + '</b></div>' +
				'<div style="font-size:12px;color:var(--mut);margin-top:2px">' + esc([t.nota, t.pedidoPor && 'pidió ' + t.pedidoPor].filter(Boolean).join(' · ')) + '</div>';
			cuerpo += dueno('tarea', [t]);
			if (!hacer) cuerpo += t.asignadoA ? '' : '<div style="font-size:12px;margin-top:6px">' + chip('ESPERANDO AL PATINADOR', C.amber) + '</div>';
			else if (!ab) cuerpo += btn('Llevar', 'tap-abrir', { id: t.id }, '#2563EB', 'width:100%;margin-top:8px');
			else {
				cuerpo += '<div style="display:grid;gap:8px;margin-top:10px">' +
					'<div style="display:flex;gap:6px">' + input('tap-desde', 'Escanea dónde lo recoges (' + t.desde + ')') + (escanea ? btn('📷', 'inv-escanear', { destino: 'tap-desde' }) : '') + '</div>' +
					'<div style="display:flex;gap:6px">' + input('tap-hacia', 'Escanea dónde lo dejas (' + t.hacia + ')') + (escanea ? btn('📷', 'inv-escanear', { destino: 'tap-hacia' }) : '') + '</div>' +
					'<div style="display:flex;gap:6px">' + (t.porCaja > 1 ? '<label style="flex:1;font-size:12px;color:var(--mut)">Cajas (de ' + t.porCaja + ')' + input('tap-cajas', 'Cajas', 'number', ' min="0" inputmode="numeric"') + '</label>' : '') +
					'<label style="flex:1;font-size:12px;color:var(--mut)">' + (t.porCaja > 1 ? 'Unidades sueltas' : 'Unidades') + input('tap-und', 'Unidades', 'number', ' min="0" inputmode="numeric"') + '</label></div>' +
					'<div style="font-size:12px;color:var(--mut)">Si llevaste todo (' + esc(t.texto) + '), deja las cantidades vacías.</div>' +
					btn('Listo, ya está en ' + esc(t.hacia), 'tap-hecha', { id: t.id }, C.green, 'width:100%') +
					'<div style="display:flex;gap:6px">' + input('tap-motivo', 'Si no se puede: motivo') + btn('No se puede', 'tap-cancelar', { id: t.id }, C.red) + '</div>' +
					btn('Cerrar', 'tap-abrir', { id: t.id }) + '</div>';
			}
			return card(t.tipo === 'ubicar' ? 'Ubicar' : 'Reubicar', t.origenTexto, cuerpo, o[1]);
		}).join('');
		return (modo === 'ver' ? '<div style="font-weight:700;margin:4px 2px 8px">Pendientes · ' + l.length + '</div>' : '') + h;
	}
	/** El contador (o el supervisor) reporta producto fuera de su lugar: queda de tarea para el patinador. */
	function reportar(abierto) {
		var escanea = 'BarcodeDetector' in window;
		if (!abierto) return btn('+ Producto fuera de su lugar', 'tap-reportar-abrir', {}, '', 'width:100%;margin-bottom:12px');
		return card('Producto fuera de su lugar', 'el patinador lo lleva a su sitio', '<div style="display:grid;gap:8px">' +
			'<div style="display:flex;gap:6px">' + input('rep-desde', 'Dónde está (ubicación)') + (escanea ? btn('📷', 'inv-escanear', { destino: 'rep-desde' }) : '') + '</div>' +
			'<div style="display:flex;gap:6px">' + input('rep-sku', 'SKU o EAN') + (escanea ? btn('📷', 'inv-escanear', { destino: 'rep-sku' }) : '') + '</div>' +
			'<div style="display:flex;gap:6px">' + input('rep-cajas', 'Cajas', 'number', ' min="0" inputmode="numeric"') + input('rep-und', 'Unidades sueltas', 'number', ' min="0" inputmode="numeric"') + '</div>' +
			'<div style="display:flex;gap:6px">' + input('rep-hacia', 'A dónde va (si lo sabes)') + (escanea ? btn('📷', 'inv-escanear', { destino: 'rep-hacia' }) : '') + '</div>' +
			input('rep-nota', 'Nota (opcional)') +
			'<div style="font-size:12px;color:var(--mut)">Si no escribes el destino, va a la posición de picking de ese producto. Cuando lo lleven, se abre un conteo del destino para confirmar.</div>' +
			btn('Avisar al patinador', 'tap-reportar', {}, '#7C3AED', 'width:100%') + (abierto === 'fijo' ? '' : btn('Cancelar', 'tap-reportar-abrir')) + '</div>', '#7C3AED');
	}

	// ─── Conteo cíclico (ciego): lo que falta por contar, agrupado por ubicación en orden de recorrido ───
	function conteo(compacto) {
		var l = D.conteos || [], escanea = 'BarcodeDetector' in window, h = '';
		if (!l.length && compacto) return '';
		if (!l.length) h = card('Contar', 'conteo cíclico', '<div style="color:var(--mut);font-size:13px">Nada por contar ahora.</div>');
		else {
			var grupos = {}, orden = [];
			l.forEach(function (x) { if (!grupos[x.ubicacion]) { grupos[x.ubicacion] = []; orden.push(x.ubicacion); } grupos[x.ubicacion].push(x); });
			if (compacto) h += '<div style="font-weight:700;margin:4px 2px 8px">Contar · ' + l.length + '</div>';
			h += orden.map(function (u) {
				var cuerpo = grupos[u].map(function (x) {
					var ab = ui.cont === x.id, re = x.estado === 'recontar';
					var f = '<div style="padding:9px 0;border-top:1px solid var(--line)"><div style="display:flex;gap:8px;align-items:center"><div style="flex:1;min-width:0">' +
						'<b class="mono">' + esc(x.sku) + '</b>' + (re ? ' ' + chip('2.º CONTEO', C.amber) : '') +
						'<div style="font-size:12.5px;color:var(--mut);overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + esc(x.descripcion || '') + (x.lote ? ' · lote ' + esc(x.lote) : '') + '</div></div>' +
						(ab ? '' : btn('Contar', 'cont-abrir', { id: x.id }, re ? C.amber : '#7C3AED')) + '</div>';
					if (ab) {
						f += '<div style="display:grid;gap:8px;margin-top:8px">' +
							'<div style="font-size:12.5px;color:var(--mut)">Cuenta todo lo que hay de este producto en <b>' + esc(u) + '</b> (0 si no hay).' + (re ? ' <b>El primer conteo no cuadró:</b> mejor que lo cuente otra persona.' : '') + '</div>' +
							'<div style="display:flex;gap:6px">' + input('cont-ubic', 'Escanea la ubicación (' + u + ')') + (escanea ? btn('📷', 'inv-escanear', { destino: 'cont-ubic' }) : '') + '</div>' +
							'<div style="display:flex;gap:6px">' + (x.porCaja > 1 ? '<label style="flex:1;font-size:12px;color:var(--mut)">Cajas completas (de ' + x.porCaja + ')' + input('cont-cajas', 'Cajas', 'number', ' min="0" inputmode="numeric"') + '</label>' : '') +
							'<label style="flex:1;font-size:12px;color:var(--mut)">' + (x.porCaja > 1 ? 'Unidades sueltas' : 'Unidades') + input('cont-und', 'Unidades', 'number', ' min="0" inputmode="numeric"') + '</label></div>' +
							btn('Guardar conteo', 'cont-contar', { id: x.id }, C.green, 'width:100%') +
							'<div style="display:flex;gap:6px">' + input('cont-motivo', 'Si no se puede contar: motivo') + btn('No se puede', 'cont-cancelar', { id: x.id }, C.red) + '</div>' +
							btn('Cerrar', 'cont-abrir', { id: x.id }) + '</div>';
					}
					return f + '</div>';
				}).join('');
				return card('<span class="mono">' + esc(u) + '</span>', grupos[u].length + ' por contar', dueno('conteo', grupos[u]) + cuerpo, '#7C3AED');
			}).join('');
		}
		// Algo que está en la ubicación y no estaba en la lista.
		if (!ui.hallazgo) h += btn('+ Encontré un producto que no está en la lista', 'cont-hallazgo-abrir', {}, '', 'width:100%;margin-bottom:12px');
		else {
			h += card('Encontré un producto', 'queda como un conteo más', '<div style="display:grid;gap:8px">' +
				'<div style="display:flex;gap:6px">' + input('hal-ubic', 'Ubicación') + (escanea ? btn('📷', 'inv-escanear', { destino: 'hal-ubic' }) : '') + '</div>' +
				'<div style="display:flex;gap:6px">' + input('hal-sku', 'SKU o EAN') + (escanea ? btn('📷', 'inv-escanear', { destino: 'hal-sku' }) : '') + '</div>' +
				input('hal-lote', 'Lote (si maneja)') +
				'<div style="display:flex;gap:6px">' + input('hal-cajas', 'Cajas', 'number', ' min="0" inputmode="numeric"') + input('hal-und', 'Unidades sueltas', 'number', ' min="0" inputmode="numeric"') + '</div>' +
				btn('Registrar', 'cont-hallazgo', {}, '#7C3AED', 'width:100%') + btn('Cancelar', 'cont-hallazgo-abrir') + '</div>', '#7C3AED');
		}
		return h;
	}

	// ─── Supervisor › Inventario (WMS fase 1) ────────────────────────────
	function cargarInventario() {
		var I2 = ui.inv; I2.cargando = true;
		return IDG.api(base + '/inventario?q=' + encodeURIComponent(I2.q)).then(function (d) { I2.datos = d; I2.cargando = false; repintar(); })
			.catch(function (e) { I2.cargando = false; IDG.toast(e.message, 'error'); repintar(); });
	}
	function inventario() {
		var I2 = ui.inv, d = I2.datos, m = I2.mov, tipo = m.tipo || 'traslado', estado = tipo !== 'traslado';
		if (!d && !I2.cargando) cargarInventario();
		var escanea = 'BarcodeDetector' in window;
		var h = card('Buscar', 'SKU, EAN o ubicación', '<div style="display:flex;gap:8px">' + input('inv-q', 'SKU, EAN o ubicación (T1-A…)', 'text', ' value="' + esc(I2.q) + '" enterkeyhint="search"') + btn('Buscar', 'inv-buscar', {}, '#2563EB') + '</div>' +
			(escanea ? '<div style="margin-top:8px">' + btn('📷 Escanear', 'inv-escanear', { destino: 'inv-q' }) + '</div>' : ''));
		if (I2.cargando && !d) h += '<div class="arm-loading"><div class="arm-loading-spinner"></div><span>Buscando…</span></div>';
		if (d) {
			h += d.porProducto.length ? d.porProducto.slice(0, 30).map(function (g) {
				return card('<span class="mono">' + esc(g.sku) + '</span> · ' + esc(g.totalTexto), g.descripcion || '', g.saldos.map(function (s) {
					return '<div style="display:flex;gap:8px;align-items:center;justify-content:space-between;padding:8px 0;border-top:1px solid var(--line)"><div><b class="mono">' + esc(s.ubicacion) + '</b> · ' + esc(s.texto) +
						(s.lote ? '<div style="font-size:12px;color:var(--mut)">Lote ' + esc(s.lote) + (s.vence ? ' · vence ' + esc(s.vence) : '') + '</div>' : '') + (s.estado === 'bloqueado' ? '<div>' + chip('bloqueado', C.red) + '</div>' : '') + '</div>' +
						'<div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end">' + (s.estado !== 'bloqueado' ? btn('Trasladar', 'inv-preparar', { tipo: 'traslado', sku: s.sku, desde: s.ubicacion, lote: s.lote || '' }) : '') +
						btn(s.estado === 'bloqueado' ? 'Desbloquear' : 'Bloquear', 'inv-preparar', { tipo: s.estado === 'bloqueado' ? 'desbloqueo' : 'bloqueo', sku: s.sku, desde: s.ubicacion, lote: s.lote || '' }) + '</div></div>';
				}).join(''), g.bloqueado ? C.red : null);
			}).join('') : card('Sin existencias', '', '<div style="color:var(--mut);font-size:13px">' + (I2.q ? 'Nada coincide con «' + esc(I2.q) + '».' : 'No hay stock cargado.') + '</div>');
		}
		var motivos = (d && d.motivos) || [];
		h += card('Movimiento', 'traslado o bloqueo', '<div style="display:grid;gap:8px">' +
			'<div style="display:flex;gap:6px;flex-wrap:wrap">' + [['traslado', 'Traslado'], ['bloqueo', 'Bloquear'], ['desbloqueo', 'Desbloquear']].map(function (t) { return btn(t[1], 'inv-tipo', { t: t[0] }, tipo === t[0] ? '#2563EB' : null); }).join('') + '</div>' +
			input('inv-sku', 'SKU o EAN', 'text', ' value="' + esc(m.sku || '') + '"') +
			'<div style="display:flex;gap:6px">' + input('inv-desde', estado ? 'Ubicación' : 'Desde (ubicación)', 'text', ' value="' + esc(m.desde || '') + '"') + (escanea ? btn('📷', 'inv-escanear', { destino: 'inv-desde' }) : '') + '</div>' +
			(estado ? '' : '<div style="display:flex;gap:6px">' + input('inv-hacia', 'Hacia (ubicación)', 'text', ' value="' + esc(m.hacia || '') + '"') + (escanea ? btn('📷', 'inv-escanear', { destino: 'inv-hacia' }) : '') + '</div>' +
				'<div style="display:flex;gap:6px">' + input('inv-cajas', 'Cajas', 'number', ' min="0" inputmode="numeric"') + input('inv-und', 'Unidades sueltas', 'number', ' min="0" inputmode="numeric"') + '</div>') +
			input('inv-lote', 'Lote (si lo maneja)', 'text', ' value="' + esc(m.lote || '') + '"') +
			(estado ? select('inv-motivo', motivos.map(function (x) { return [x, x]; }), '— Motivo —') : '') +
			btn(tipo === 'traslado' ? 'Registrar traslado' : tipo === 'bloqueo' ? 'Bloquear el saldo' : 'Desbloquear el saldo', 'inv-mover', {}, C.green, 'width:100%') +
			'<div style="font-size:12px;color:var(--mut)">Bloquear aplica al saldo completo de esa ubicación. Los ajustes de inventario los hace el administrador en el panel.</div></div>');
		return h;
	}
	function escanear(destino) {
		ui.inv.escaner = { destino: destino }; repintar();
		var video = IDG.$('#inv-video', raiz);
		if (!video || !navigator.mediaDevices) { ui.inv.escaner = null; repintar(); return; }
		var det = new window.BarcodeDetector({ formats: ['qr_code', 'ean_13', 'ean_8', 'upc_a', 'itf', 'code_128'] }), corriendo = true;
		navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (st) {
			ui.inv.escaner.stream = st; video.srcObject = st; video.play();
			(function ciclo() {
				if (!corriendo || !ui.inv.escaner) { st.getTracks().forEach(function (t) { t.stop(); }); return; }
				det.detect(video).then(function (cods) {
					if (cods.length) {
						var v = cods[0].rawValue, x;
						cerrarEscaner();
						if ((x = IDG.$('[data-keep="' + destino + '"]', raiz))) x.value = v;
						if (destino === 'inv-q') { ui.inv.q = v; cargarInventario(); }
						return;
					}
					requestAnimationFrame(ciclo);
				}).catch(function () { requestAnimationFrame(ciclo); });
			})();
		}).catch(function () { IDG.toast('No se pudo abrir la cámara.', 'error'); cerrarEscaner(); });
		function cerrarEscaner() { corriendo = false; var e = ui.inv.escaner; if (e && e.stream) e.stream.getTracks().forEach(function (t) { t.stop(); }); ui.inv.escaner = null; repintar(); }
		ui.inv.cerrar = cerrarEscaner;
	}

	// ─── Supervisor › Despacho ───────────────────────────────────────────
	function despacho() {
		var p = D.plan, h = '';
		if (p) {
			var def = p.familias.filter(function (f) { return f.deficit > 0; });
			h += card('Plan de gente', 'carga pendiente del turno', '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;font-size:12px;color:var(--mut)">' +
				'<div><div>Armadores</div><b class="mono" style="font-size:20px;color:' + (p.deficitArmadores ? C.red : C.green) + '">' + p.armadoresNecesarios + '</b> <span>de ' + p.disponibles.armadores + '</span></div>' +
				'<div><div>Patinadores</div><b class="mono" style="font-size:20px;color:' + (p.deficitPatinadores ? C.red : C.green) + '">' + p.patinadoresNecesarios + '</b> <span>de ' + p.disponibles.patinadores + '</span></div>' +
				'<div><div>Horas de trabajo</div><b class="mono" style="font-size:20px">' + p.horasNecesarias + '</b></div></div>' +
				(p.restante ? '<div style="font-size:12.5px;margin-top:8px">Para terminar a las ' + esc(p.restante.finTurno) + ' hacen falta <b>' + p.restante.armadoresNecesarios + '</b> armadores.</div>' : '') +
				(def.length ? '<div style="margin-top:8px;display:flex;gap:6px;flex-wrap:wrap">' + def.slice(0, 6).map(function (f) { return chip(f.code + ': faltan ' + f.deficit, C.red); }).join('') + '</div><div style="font-size:12px;color:var(--mut);margin-top:6px">Muévelos en la pestaña Familias o Equipo.</div>' : ''),
				p.deficitArmadores ? C.red : C.green);
		}
		// Patio
		var fila = D.patio || [];
		h += card('Patio · ' + fila.length + ' esperando', 'crítico → urgente → cita → llegada', (fila.length ? fila.map(function (c, i) {
			return '<div style="display:flex;gap:10px;align-items:center;padding:10px 0;border-bottom:1px solid var(--line)"><b class="mono" style="width:22px">' + (i + 1) + '</b><div style="flex:1;min-width:0"><div style="font-weight:700">' + esc(c.etiqueta) +
				(c.prioridad ? ' ' + chip(c.prioridad.label, c.prioridad.color) : '') + (c.bloqueo ? ' ' + chip('BLOQUEADO', C.red) : '') + '</div><div style="font-size:12px;color:' + (c.alerta ? C.red : 'var(--mut)') + '">' + esc(c.placa || 'sin placa') +
				' · espera ' + (c.esperaMin === null ? '—' : c.esperaMin + ' min') + (c.inicio ? ' · cita ' + esc(c.inicio) : ' · sin cita') + (c.avancePct !== null ? ' · ' + c.avancePct + '% listo' : '') + '</div></div>' +
				btn('A puerta' + (c.puertaSugerida ? ' ' + esc(c.puertaSugerida) : ''), 'puerta', { id: c.id, puerta: c.puertaSugerida || '' }, 'var(--accent)') + '</div>';
		}).join('') : '<div style="font-size:13px;color:var(--mut)">Nadie esperando.</div>') +
			datalistPlacas() + '<div style="display:flex;gap:8px;margin-top:10px">' + input('placa-llegada', 'Placa que llegó', 'text', ' maxlength="12" list="po-placas" autocomplete="off" style="text-transform:uppercase"') + btn('Llegó', 'llegada') + '</div>' +
			'<div style="font-size:11.5px;color:var(--faint);margin-top:4px">Con la placa (escrita como sea) se encuentran su cita, su camión y su puerta.</div>' +
			((D.enPuerta || []).length ? '<div style="font-size:12px;color:var(--mut);margin-top:10px">En puerta: ' + D.enPuerta.map(function (c) { return '<b>' + esc(c.puerta) + '</b> ' + esc(c.etiqueta); }).join(' · ') + '</div>' : ''),
			fila.some(function (c) { return c.alerta; }) ? C.red : null);
		// Portería
		if ((D.porteria || []).length) {
			h += card('Portería por confirmar', 'la cámara no pudo resolverlas', D.porteria.map(function (e) {
				return '<div style="padding:10px 0;border-bottom:1px solid var(--line)"><div style="font-weight:700">' + (e.sentido === 'entrada' ? '↘ Entró ' : '↗ Salió ') + '<span class="mono">' + esc(e.original || e.placa) + '</span> · ' + IDG.hora(e.fecha) + '</div>' +
					(e.camion ? '<div style="font-size:12px">' + esc(e.camion) + (e.puerta ? ' · puerta ' + esc(e.puerta) : '') + de('por la placa') + '</div>' : '') +
					'<div style="font-size:12px;color:var(--mut)">' + esc(e.motivo || '') + (e.foto ? ' · <a href="' + esc(e.foto) + '" target="_blank" rel="noopener">ver foto</a>' : '') + '</div>' +
					'<div style="display:flex;gap:8px;margin-top:8px">' + input('placa-ev-' + e.id, 'Placa', 'text', ' maxlength="12" value="' + esc(e.placa) + '" style="text-transform:uppercase;max-width:130px"') + btn('Confirmar', 'lectura', { id: e.id, a: 'confirmar' }, C.green) + btn('Descartar', 'lectura', { id: e.id, a: 'descartar' }) + '</div></div>';
			}).join(''), C.red);
		}
		// Auditoría
		var au = D.auditoria || [];
		h += card('Auditoría de pallets · ' + au.length, 'revisa antes de cargar', au.length ? au.map(function (x) {
			var m = x.marbete;
			return '<div style="display:flex;gap:10px;align-items:center;padding:10px 0;border-bottom:1px solid var(--line)"><div style="flex:1;min-width:0"><div class="mono" style="font-weight:700">' + esc(m.code) + '</div><div style="font-size:12px;color:var(--mut)">' +
				esc(m.zonaCode) + ' · ' + esc(m.armadorName || '—') + (m.camion ? ' · Camión ' + esc(m.camion) : '') + '</div>' + (x.estado === 'error' ? '<div style="font-size:12px;color:' + C.red + '">Con error: ' + esc((x.auditoria.errores || []).map(function (e) { return (D.erroresAuditoria[e.tipo] || e.tipo) + (e.sku ? ' ' + e.sku : ''); }).join(', ')) + '</div>' : '') + '</div>' +
				(x.estado === 'error' ? btn('Ya se corrigió', 'corregir', { id: x.auditoria.id }, C.green) : btn('Auditar', 'auditar', { id: m.id }, 'var(--accent)')) + '</div>';
		}).join('') : '<div style="font-size:13px;color:var(--mut)">Sin pallets pendientes.</div>');
		// Manifiestos
		var cams = (D.despacho || []).filter(function (c) { return !c.manifiesto; });
		h += card('Manifiestos por generar', 'camiones con pallets listos', cams.length ? cams.map(function (c) {
			var listo = !c.impedimentos.length;
			return '<div style="padding:10px 0;border-bottom:1px solid var(--line)"><div style="display:flex;gap:10px;align-items:center"><div style="flex:1;min-width:0"><div style="font-weight:700">' + esc(c.etiqueta) + (c.prioridad ? ' ' + chip(c.prioridad.label, c.prioridad.color) : '') + '</div>' +
				'<div style="font-size:12px;color:var(--mut)">' + c.listos + '/' + c.marbetes + ' listos · puerta ' + esc(c.puerta || '—') + '</div>' + (c.impedimentos.length ? '<div style="font-size:12px;color:' + C.amber + '">' + esc(c.impedimentos.join(' ')) + '</div>' : '') + '</div>' +
				(listo ? btn('Generar', 'manifiesto', { clave: c.clave }, C.green) : '') + '</div>' +
				(!listo && (c.enCola + c.enCurso) > 0 ? '<div style="display:flex;gap:8px;margin-top:8px">' + input('parcial-' + c.clave, 'Motivo del despacho parcial') + btn('Despacho parcial', 'parcial', { clave: c.clave }, C.amber) + '</div>' : '') + '</div>';
		}).join('') : '<div style="font-size:13px;color:var(--mut)">Nada pendiente.</div>');
		// Equipos
		var eq = D.equipos || [];
		if (eq.length) {
			var pers = (D.personal || []).map(function (x) { return [x.id, x.name + ' (' + (x.rol || 'armador') + ')']; });
			h += card('Equipos', 'montacargas, baterías, celulares', eq.map(function (e) {
				var m = e.mantenimiento;
				return '<div style="padding:10px 0;border-bottom:1px solid var(--line)"><div style="display:flex;gap:8px;align-items:center"><div style="flex:1;min-width:0"><b class="mono">' + esc(e.codigo) + '</b> <span style="font-size:12px;color:var(--mut)">' + esc(e.tipoTexto) + '</span>' +
					(m ? ' ' + chip(m.estado, m.disponible ? C.green : C.red) : '') + '<div style="font-size:12px;color:var(--mut)">' + (e.uso ? 'Lo tiene <b>' + esc(e.uso.persona || '—') + '</b> desde ' + IDG.hora(e.uso.inicio) : e.disponible ? 'Libre' : 'No disponible') + (m && m.proximo ? ' · ' + esc(m.proximo) : '') + '</div></div>' +
					btn('Falla', 'falla', { id: e.id }) + '</div>' +
					(e.uso ? '<div style="display:flex;gap:8px;margin-top:8px">' + input('horo-fin-' + e.uso.id, 'Horómetro al entregar (opcional)', 'number', ' inputmode="decimal"') + btn('Entregar', 'entregar', { uso: e.uso.id }) + '</div>'
						: e.disponible ? '<div style="display:flex;gap:8px;margin-top:8px">' + select('eq-p-' + e.id, pers, 'Asignar a…') + (e.tipo === 'montacargas' ? input('horo-ini-' + e.id, 'Horómetro', 'number', ' inputmode="decimal" style="max-width:110px"') : '') + btn('Asignar', 'asignar', { id: e.id }, 'var(--accent)') + '</div>' : '') + '</div>';
			}).join(''));
		}
		return h;
	}

	function hojaAuditoria(id) {
		var x = (D.auditoria || []).find(function (a) { return a.marbete.id === id; });
		if (!x) return K.sheet('Auditoría', '', K.vacio('✅', 'Ya no está pendiente'));
		var m = x.marbete, tipos = D.erroresAuditoria;
		return K.sheet('Auditar ' + m.code, m.zonaCode + ' · armó ' + (m.armadorName || '—'),
			'<div style="font-size:12.5px;color:var(--mut);margin-bottom:8px">Revisa producto, cantidad y armado por capas. Marca solo lo que esté mal.</div>' +
			(m.products || []).map(function (p, i) {
				return '<div style="padding:9px 0;border-bottom:1px solid var(--line)"><div style="font-size:13px">' + IDG.descripcion(p.descripcion) + '</div><div style="display:flex;gap:8px;align-items:center;margin-top:6px"><span class="mono" style="font-size:12px;color:var(--faint);flex:1">' + esc(p.codigo) + ' · ' + (p.cantidadReal != null ? p.cantidadReal : p.cantidad) + ' cajas</span>' +
					'<select class="sup-input" style="max-width:190px;padding:8px" data-keep="aud-' + id + '-' + i + '" data-sku="' + esc(p.codigo) + '"><option value="">✓ Bien</option>' + Object.keys(tipos).map(function (k) { return '<option value="' + k + '">' + esc(tipos[k]) + '</option>'; }).join('') + '</select></div></div>';
			}).join('') +
			'<div style="margin-top:10px">' + select('aud-gen-' + id, Object.keys(tipos).map(function (k) { return [k, tipos[k]]; }), 'Error general del pallet: ninguno') + '</div>' +
			'<textarea class="sup-input" rows="2" style="margin-top:8px" placeholder="Nota (opcional)" data-keep="aud-nota-' + id + '"></textarea>' +
			'<div style="display:flex;gap:8px;margin-top:12px">' + btn('✓ Todo bien', 'aud-ok', { id: id }, C.green, 'flex:1') + btn('Guardar con error', 'aud-error', { id: id }, C.red, 'flex:1') + '</div>');
	}

	// ─── Supervisor › Retornos ───────────────────────────────────────────
	function retornos() {
		var ds = D.devoluciones || [], cls = D.clases;
		return card('Devoluciones por clasificar · ' + ds.length, 'apto, dañado, vencido o destrucción', ds.length ? ds.map(function (d) {
			return '<div style="padding:10px 0;border-bottom:1px solid var(--line)"><div style="font-weight:700">' + esc(d.descripcion || d.sku) + ' · ' + d.cantidad + ' und</div><div style="font-size:12px;color:var(--mut)">' +
				esc([d.cliente, d.ruta && 'ruta ' + d.ruta, d.motivoTexto].filter(Boolean).join(' · ')) + (d.marbete ? ' · ' + esc(d.marbete) + ' (' + esc(d.armador || '') + ')' : '') + '</div>' +
				'<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin-top:8px">' + Object.keys(cls).map(function (k) { return btn(esc(cls[k]), 'clasificar', { id: d.id, c: k }, k === 'apto' ? C.green : k === 'destruccion' ? C.red : null, 'padding:8px 4px;font-size:12px'); }).join('') + '</div></div>';
		}).join('') : '<div style="font-size:13px;color:var(--mut)">Nada por clasificar.</div>') + regreso();
	}

	// ─── Patinador / cargador › Cargue ──────────────────────────────────
	function cargue() {
		var ms = D.cargue || [];
		if (!ms.length) return K.vacio('🚚', 'Ningún camión para cargar', 'Cuando el supervisor genere el manifiesto y el camión llegue a puerta, aparece aquí.');
		var sel = ui.manifiesto ? ms.find(function (m) { return m.id === ui.manifiesto; }) : null;
		if (!sel) {
			return ms.map(function (m) {
				return '<button data-po="abrir-mani" data-id="' + m.id + '" class="sup-card" style="width:100%;text-align:left;font:inherit;color:var(--tx);cursor:pointer;margin-bottom:10px;border-left:6px solid ' + (m.enPuerta ? C.green : 'var(--line2)') + '">' +
					'<div style="display:flex;justify-content:space-between;gap:8px"><b style="font-size:16px">' + esc(m.etiqueta) + '</b><span class="mono">N.º ' + m.numero + '</span></div>' +
					'<div style="font-size:12.5px;color:var(--mut);margin-top:4px">' + (m.enPuerta ? '🟢 En puerta ' + esc((m.cita && m.cita.puerta) || m.puerta || '') : 'Aún no está en puerta · ' + esc(m.puerta || '')) + ' · ' + m.cargados + '/' + m.pallets.length + ' pallets cargados</div>' + K.bar(m.pallets.length ? m.cargados / m.pallets.length : 0, C.green, 8) + '</button>';
			}).join('');
		}
		var m = sel, todos = m.cargados === m.pallets.length, CAM = IDG.Camion3D, sig = m.siguiente || null;
		// El camión por dentro: desde arriba (liviano) o en 3D; el siguiente a subir, resaltado.
		var plano = !CAM || !m.plano ? '' : CAM.siguiente(m.plano) + '<div style="display:flex;gap:6px;margin:8px 0">' + btn('Desde arriba', 'vista-cargue', { v: '2d' }, ui.ver3d ? null : '#2563EB', 'flex:1;min-height:38px') + btn('En 3D', 'vista-cargue', { v: '3d' }, ui.ver3d ? '#2563EB' : null, 'flex:1;min-height:38px') + '</div>' +
			(ui.ver3d ? '<div id="po-camion3d" class="c3d-caja"></div>' : CAM.svg(m.plano)) + CAM.leyenda() + CAM.avisos(m.plano);
		return '<button class="btn" style="margin-bottom:10px;min-height:40px" data-po="volver-mani">← Camiones</button>' +
			card(esc(m.etiqueta) + ' · N.º ' + m.numero, (m.placa ? m.placa + ' · ' : '') + 'puerta ' + (m.puerta || '—'), plano + '<div style="font-size:12.5px;color:var(--mut);margin:10px 0 6px">Carga en este orden por los costados: bahía 1 (junto a la cabina) a la 5, lado A y luego C, abajo antes que arriba; sueltos al final. Toca cada pallet al subirlo.</div>' +
				m.pallets.map(function (p) {
					var ok = !!p.cargadoAt, on = !ok && sig && p.posicion && p.posicion.codigo === sig.codigo;
					return '<button data-po="pallet" data-id="' + p.id + '" data-c="' + (ok ? 0 : 1) + '" style="display:flex;width:100%;gap:12px;align-items:center;text-align:left;margin-bottom:8px;padding:14px;border-radius:14px;font:inherit;cursor:pointer;color:var(--tx);border:' + (on ? '3px solid #EAB308' : '2px solid ' + (ok ? C.green : 'var(--line2)')) + ';background:' + (ok ? C.greenSoft : 'var(--panel)') + '">' +
						'<b class="mono" style="font-size:20px;width:30px">' + (p.orden || '+') + '</b><span style="flex:1;min-width:0">' + (p.posicion && p.posicion.codigo ? '<b class="mono" style="font-size:16px">' + esc(p.posicion.codigo) + '</b> <span style="font-size:12.5px;color:var(--mut)">' + esc(p.posicion.etiqueta) + '</span><br>' : '') + '<b>' + esc(p.descripcion) + '</b><span style="display:block;font-size:12px;color:var(--mut)">' + (on ? '▶ Siguiente · ' : '') + (p.origen === 'crossdock' ? 'Cross-dock · ' : '') + IDG.n(p.unidades) + ' und' + (p.cliente ? ' · ' + esc(p.cliente) : '') + '</span></span>' +
						'<span style="font-size:22px">' + (ok ? '✅' : '⬜') + '</span></button>';
				}).join('') +
				'<details style="margin-top:6px"><summary style="cursor:pointer;font-size:13px;font-weight:700">+ Pallet cross-dock (llega armado)</summary><div style="display:grid;gap:8px;margin-top:8px">' + input('cd-desc', 'Descripción del pallet') + input('cd-und', 'Unidades', 'number') + input('cd-cliente', 'Cliente (opcional)') + btn('Agregar al camión', 'crossdock', { id: m.id }) + '</div></details>' +
				'<div style="display:grid;gap:8px;margin-top:12px">' + (!m.conductor && m.conductorSugerido ? '<div style="font-size:12px;color:var(--mut)">Conductor' + de('último viaje de la placa') + '</div>' : '') +
					input('conductor', m.conductor ? 'Firmó: ' + m.conductor : 'Nombre del conductor (firma)', 'text', !m.conductor && m.conductorSugerido ? ' value="' + esc(m.conductorSugerido) + '"' : '') + input('sellos', m.sellos ? 'Sellos: ' + m.sellos : 'Sellos') + btn(m.conductor ? '✍ Volver a firmar' : '✍ Firma del conductor', 'firmar', { id: m.id }) + '</div>' +
				btn(todos ? '✓ Cerrar cargue' : '🔒 Faltan ' + (m.pallets.length - m.cargados) + ' pallets', 'cerrar-mani', { id: m.id }, todos ? C.green : 'var(--faint)', 'width:100%;margin-top:12px;font-size:15px;min-height:52px'), todos ? C.green : null);
	}

	// ─── Patinador › Regreso (y supervisor en Retornos) ─────────────────
	function regreso() {
		var reg = D.regresos || [], mot = D.motivos, lin = '';
		for (var i = 0; i < ui.regreso.lineas; i++) {
			lin += '<div style="display:grid;grid-template-columns:1fr 90px;gap:6px;margin-top:8px">' + input('dv-sku-' + i, 'SKU') + input('dv-cant-' + i, 'Cant.', 'number', ' inputmode="numeric"') + '</div>' +
				'<div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:6px">' + select('dv-mot-' + i, Object.keys(mot).map(function (k) { return [k, mot[k]]; })) + input('dv-marb-' + i, 'Marbete (si fue error)') + '</div>';
		}
		var clientes = {};
		reg.forEach(function (c) { (c.clientes || []).forEach(function (x) { clientes[x] = 1; }); });
		return card('Regreso de ruta', 'lo registra quien descarga', select('rg-cita', reg.map(function (c) { return [c.id, c.etiqueta + (c.placa ? ' · ' + c.placa : '') + (c.manifiesto ? ' · manif. ' + c.manifiesto : '') + ' · ' + IDG.hora(c.regresoAt)]; }), reg.length ? 'Camión que volvió…' : 'Camión (ninguno registrado de regreso)') +
			'<datalist id="po-placas-rg">' + reg.filter(function (c) { return c.placa; }).map(function (c) { return '<option value="' + esc(c.placa) + '">' + esc(c.etiqueta) + '</option>'; }).join('') + '</datalist>' +
			'<datalist id="po-clientes-rg">' + Object.keys(clientes).map(function (x) { return '<option value="' + esc(x) + '">'; }).join('') + '</datalist>' +
			'<div style="margin-top:8px">' + input('rg-placa', 'o escribe su placa', 'text', ' maxlength="12" list="po-placas-rg" autocomplete="off" style="text-transform:uppercase"') + '</div>' +
			'<div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:8px">' + input('rg-ruta', 'Ruta') + input('rg-cliente', 'Cliente', 'text', ' list="po-clientes-rg"') + '</div>' +
			'<div style="font-size:11.5px;color:var(--faint);margin-top:4px">Con el camión (o su placa) la ruta y el cliente se toman de su viaje' + de('del manifiesto') + '; corrígelos si hace falta.</div>' +
			'<div style="font-weight:700;font-size:13px;margin-top:14px">Devoluciones</div>' + lin + '<button class="btn" style="margin-top:8px;min-height:40px" data-po="mas-linea">+ Otra línea</button>' +
			'<div style="font-weight:700;font-size:13px;margin-top:14px">Envases que volvieron</div><div style="display:grid;grid-template-columns:repeat(2,1fr);gap:6px;margin-top:6px">' +
			(D.envaseTipos || []).map(function (t) { return '<label style="font-size:12px;color:var(--mut)">' + esc(t.nombre) + input('env-' + t.id, '0', 'number', ' inputmode="numeric" min="0"') + '</label>'; }).join('') + '</div>' +
			btn('Registrar regreso', 'regreso', {}, C.green, 'width:100%;margin-top:14px;min-height:50px;font-size:15px'));
	}

	// ─── Cambios: el camión de regreso (o su placa) llena ruta y cliente ──
	function cambio(ev) {
		var sel = ev.target.dataset && ev.target.dataset.poAsignar;
		if (sel) {
			if (ev.target.value === 'mezcla') return;
			accion('asignacion', { accion: 'asignar', tipo: sel, ids: ev.target.dataset.ids.split(',').map(Number), persona: ev.target.value === '' ? null : +ev.target.value }).catch(function () { repintar(); });
			return;
		}
		var k = ev.target.dataset ? ev.target.dataset.keep : null, r = null;
		if (k === 'rg-cita') r = (D.regresos || []).find(function (c) { return String(c.id) === ev.target.value; });
		else if (k === 'rg-placa') {
			var pl = IDG.placa(ev.target.value);
			r = pl ? (D.regresos || []).find(function (c) { return IDG.placa(c.placa) === pl; }) : null;
			var sel = IDG.$('[data-keep="rg-cita"]', raiz); if (r && sel) sel.value = r.id;
		} else return;
		if (!r) return;
		llenar('rg-ruta', r.ruta); llenar('rg-cliente', r.cliente);
	}

	// ─── Clics ───────────────────────────────────────────────────────────
	function clic(ev) {
		var el = ev.target.closest('[data-po]');
		if (!el) return;
		var a = el.dataset.po, d = el.dataset;
		if (a === 'auditar') { ui.hoja = +d.id; repintar(); return; }
		if (a === 'asig') { if (!ocupado) accion('asignacion', { accion: d.a, tipo: d.tipo, ids: d.ids.split(',').map(Number) }).catch(function () { /* */ }); return; }
		if (a === 'abrir-mani') { ui.manifiesto = +d.id; repintar(); window.scrollTo(0, 0); return; }
		if (a === 'volver-mani') { ui.manifiesto = null; repintar(); return; }
		if (a === 'vista-cargue') { ui.ver3d = d.v === '3d'; repintar(); return; }
		if (a === 'mas-linea') { ui.regreso.lineas++; repintar(); return; }
		// Reabastecimiento
		if (a === 'reab-abrir') { ui.reab = ui.reab === +d.id ? null : +d.id; repintar(); return; }
		if (a === 'reab-hecha') {
			if (ocupado) return;
			var datosR = { desde: val('reab-desde') || null, hacia: val('reab-hacia') || null, cajas: val('reab-cajas') === '' ? null : +val('reab-cajas'), unidades: val('reab-und') === '' ? null : +val('reab-und') };
			if (!datosR.cajas && !datosR.unidades) { IDG.toast('Escribe cuánto bajaste.', 'warn'); return; }
			accion('reabasto/' + d.id + '/hecha', datosR).then(function () { ui.reab = null; IDG.$$('[data-keep^="reab-"]', raiz).forEach(function (x) { x.value = ''; }); repintar(); }).catch(function () { /* */ });
			return;
		}
		if (a === 'reab-cancelar') {
			if (ocupado) return;
			if (!val('reab-motivo')) { IDG.toast('Escribe por qué no se puede.', 'warn'); return; }
			accion('reabasto/' + d.id + '/cancelar', { motivo: val('reab-motivo') }).then(function () { ui.reab = null; IDG.$$('[data-keep^="reab-"]', raiz).forEach(function (x) { x.value = ''; }); repintar(); }).catch(function () { /* */ });
			return;
		}
		// Conteo cíclico
		var limpiar = function (pre) { IDG.$$('[data-keep^="' + pre + '"]', raiz).forEach(function (x) { x.value = ''; }); };
		var num = function (k) { return val(k) === '' ? null : +val(k); };
		if (a === 'cont-abrir') { ui.cont = ui.cont === +d.id ? null : +d.id; limpiar('cont-'); repintar(); return; }
		if (a === 'cont-contar') {
			if (ocupado) return;
			var dc = { ubicacion: val('cont-ubic') || null, cajas: num('cont-cajas'), unidades: num('cont-und') };
			if (dc.cajas === null && dc.unidades === null) { IDG.toast('Escribe cuánto contaste (0 si no hay nada).', 'warn'); return; }
			accion('conteos/' + d.id + '/contar', dc).then(function () { ui.cont = null; limpiar('cont-'); repintar(); }).catch(function () { /* */ });
			return;
		}
		if (a === 'cont-cancelar') {
			if (ocupado) return;
			if (!val('cont-motivo')) { IDG.toast('Escribe por qué no se puede contar.', 'warn'); return; }
			accion('conteos/' + d.id + '/cancelar', { motivo: val('cont-motivo') }).then(function () { ui.cont = null; limpiar('cont-'); repintar(); }).catch(function () { /* */ });
			return;
		}
		if (a === 'cont-hallazgo-abrir') { ui.hallazgo = !ui.hallazgo; limpiar('hal-'); repintar(); return; }
		if (a === 'cont-hallazgo') {
			if (ocupado) return;
			var dh = { ubicacion: val('hal-ubic'), sku: val('hal-sku'), lote: val('hal-lote') || null, cajas: num('hal-cajas'), unidades: num('hal-und') };
			if (!dh.ubicacion || !dh.sku) { IDG.toast('Escribe la ubicación y el SKU.', 'warn'); return; }
			if (dh.cajas === null && dh.unidades === null) { IDG.toast('Escribe cuánto hay.', 'warn'); return; }
			accion('conteos/hallazgo', dh).then(function () { ui.hallazgo = false; limpiar('hal-'); repintar(); }).catch(function () { /* */ });
			return;
		}
		// Tareas de reubicar
		if (a === 'tap-abrir') { ui.tap = ui.tap === +d.id ? null : +d.id; limpiar('tap-'); repintar(); return; }
		if (a === 'tap-hecha') {
			if (ocupado) return;
			accion('tareas/' + d.id + '/hecha', { desde: val('tap-desde') || null, hacia: val('tap-hacia') || null, cajas: num('tap-cajas'), unidades: num('tap-und') })
				.then(function () { ui.tap = null; limpiar('tap-'); repintar(); }).catch(function () { /* */ });
			return;
		}
		if (a === 'tap-cancelar') {
			if (ocupado) return;
			if (!val('tap-motivo')) { IDG.toast('Escribe por qué no se puede.', 'warn'); return; }
			accion('tareas/' + d.id + '/cancelar', { motivo: val('tap-motivo') }).then(function () { ui.tap = null; limpiar('tap-'); repintar(); }).catch(function () { /* */ });
			return;
		}
		if (a === 'tap-reportar-abrir') { ui.reportar = !ui.reportar; limpiar('rep-'); repintar(); return; }
		if (a === 'tap-reportar') {
			if (ocupado) return;
			var dr = { desde: val('rep-desde'), sku: val('rep-sku'), cajas: num('rep-cajas'), unidades: num('rep-und'), hacia: val('rep-hacia') || null, nota: val('rep-nota') || null };
			if (!dr.desde || !dr.sku) { IDG.toast('Escribe dónde está y el SKU.', 'warn'); return; }
			if (!dr.cajas && !dr.unidades) { IDG.toast('Escribe cuánto hay fuera de su lugar.', 'warn'); return; }
			accion('tareas', dr).then(function () { ui.reportar = false; limpiar('rep-'); repintar(); }).catch(function () { /* */ });
			return;
		}
		// Inventario
		if (a === 'inv-buscar') { ui.inv.q = val('inv-q'); cargarInventario(); return; }
		if (a === 'inv-escanear') { escanear(d.destino); return; }
		if (a === 'inv-cerrar-escaner') { if (ui.inv.cerrar) ui.inv.cerrar(); else { ui.inv.escaner = null; repintar(); } return; }
		if (a === 'inv-tipo') { ui.inv.mov = { tipo: d.t, sku: val('inv-sku'), desde: val('inv-desde'), hacia: val('inv-hacia'), lote: val('inv-lote') }; ui.inv.clave = null; repintar(); return; }
		if (a === 'inv-preparar') { ui.inv.mov = { tipo: d.tipo, sku: d.sku, desde: d.desde, lote: d.lote }; ui.inv.clave = null; repintar(); window.scrollTo(0, document.body.scrollHeight); return; }
		if (a === 'inv-mover') {
			if (ocupado) return;
			var tm = ui.inv.mov.tipo || 'traslado', datos = { tipo: tm, sku: val('inv-sku'), desde: val('inv-desde'), hacia: val('inv-hacia') || null, lote: val('inv-lote') || null,
				cajas: +val('inv-cajas') || null, unidades: +val('inv-und') || null, motivo: val('inv-motivo') || null };
			if (!datos.sku || !datos.desde) { IDG.toast('Escribe el SKU y la ubicación.', 'warn'); return; }
			if (tm === 'traslado' && (!datos.hacia || (!datos.cajas && !datos.unidades))) { IDG.toast('Escribe el destino y la cantidad.', 'warn'); return; }
			if (tm !== 'traslado' && !datos.motivo) { IDG.toast('Elige el motivo.', 'warn'); return; }
			var firma = JSON.stringify(datos);
			if (!ui.inv.clave || ui.inv.clave.firma !== firma) ui.inv.clave = { firma: firma, k: (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : 'k' + Date.now() + Math.random().toString(36).slice(2) };
			datos.clave = ui.inv.clave.k;
			accion('inventario/movimientos', datos).then(function () {
				ui.inv.clave = null; ui.inv.mov = { tipo: tm };
				IDG.$$('[data-keep^="inv-"]', raiz).forEach(function (x) { if (x.dataset.keep !== 'inv-q') x.value = ''; });
				cargarInventario();
			}).catch(function () { /* la clave se conserva: reintentar no lo aplica dos veces */ });
			return;
		}
		if (ocupado) return;
		if (a === 'puerta') {
			var p = d.puerta || window.prompt('¿Qué puerta? (' + (D.puertas || []).join(', ') + ')');
			if (p) accion('citas/' + d.id + '/puerta', { puerta: p }).catch(function () { /* */ });
		} else if (a === 'llegada') {
			var pl = val('placa-llegada'); if (!pl) { IDG.toast('Escribe la placa.', 'warn'); return; }
			accion('llegada', { placa: pl }).then(function () { var x = IDG.$('[data-keep="placa-llegada"]', raiz); if (x) x.value = ''; }).catch(function () { /* */ });
		} else if (a === 'lectura') accion('porteria/' + d.id, { accion: d.a, placa: val('placa-ev-' + d.id) }).catch(function () { /* */ });
		else if (a === 'corregir') accion('auditorias/' + d.id + '/corregir').catch(function () { /* */ });
		else if (a === 'aud-ok' || a === 'aud-error') {
			var id = +d.id, errores = IDG.$$('select[data-sku]', raiz).filter(function (s) { return s.value; }).map(function (s) { return { tipo: s.value, sku: s.dataset.sku }; });
			var gen = val('aud-gen-' + id); if (gen) errores.push({ tipo: gen });
			if (a === 'aud-ok') errores = [];
			else if (!errores.length) { IDG.toast('Marca qué está mal.', 'warn'); return; }
			accion('auditar/' + id, { errores: errores, nota: val('aud-nota-' + id) || null }).then(function () { ui.hoja = null; repintar(); }).catch(function () { /* */ });
		} else if (a === 'manifiesto') accion('manifiestos', { camion: d.clave }).catch(function () { /* */ });
		else if (a === 'parcial') {
			var mo = val('parcial-' + d.clave); if (!mo) { IDG.toast('Escribe el motivo del despacho parcial.', 'warn'); return; }
			accion('manifiestos', { camion: d.clave, parcial: true, motivoParcial: mo }).catch(function () { /* */ });
		} else if (a === 'asignar') {
			var per = val('eq-p-' + d.id); if (!per) { IDG.toast('Elige a quién.', 'warn'); return; }
			var hi = val('horo-ini-' + d.id);
			accion('equipos/' + d.id + '/asignar', { persona: +per, horometro: hi === '' ? null : +hi }).catch(function () { /* */ });
		} else if (a === 'entregar') { var hf = val('horo-fin-' + d.uso); accion('equipos/usos/' + d.uso + '/entregar', { horometro: hf === '' ? null : +hf }).catch(function () { /* */ }); }
		else if (a === 'falla') {
			var t = window.prompt('¿Qué falla tiene el equipo?'); if (!t) return;
			IDG.confirmar('¿El equipo queda parado?', 'Si es grave, Mantenimiento lo saca de servicio y la OT sale con prioridad alta.', 'Sí, está parado').then(function (g) { accion('equipos/' + d.id + '/falla', { descripcion: t, grave: g }).catch(function () { /* */ }); });
		} else if (a === 'clasificar') accion('devoluciones/' + d.id + '/clasificar', { clasificacion: d.c }).catch(function () { /* */ });
		else if (a === 'pallet') accion('pallets/' + d.id, { cargado: d.c === '1' }).catch(function () { /* */ });
		else if (a === 'crossdock') {
			var ds = val('cd-desc'); if (!ds) { IDG.toast('Describe el pallet.', 'warn'); return; }
			accion('manifiestos/' + d.id + '/crossdock', { descripcion: ds, unidades: +(val('cd-und') || 0), cliente: val('cd-cliente') || null }).catch(function () { /* */ });
		} else if (a === 'firmar') {
			var co = val('conductor'); if (!co) { IDG.toast('Escribe el nombre del conductor.', 'warn'); return; }
			accion('manifiestos/' + d.id + '/firmar', { conductor: co, sellos: val('sellos') || null }).catch(function () { /* */ });
		} else if (a === 'cerrar-mani') {
			IDG.confirmar('¿Cerrar el cargue?', 'Queda registrada la salida de la ruta en el Cargue T2.', 'Cerrar').then(function (ok) { if (ok) accion('manifiestos/' + d.id + '/cerrar').then(function () { ui.manifiesto = null; repintar(); }).catch(function () { /* */ }); });
		} else if (a === 'regreso') {
			var citaId = val('rg-cita'), r = (D.regresos || []).find(function (c) { return String(c.id) === citaId; });
			var cab = { cita: citaId ? +citaId : null, placa: val('rg-placa') || null, ruta: val('rg-ruta') || (r && r.ruta) || null, camion: r ? r.camion : null, cliente: val('rg-cliente') || null };
			// Envases: si la ruta vino sola, el servidor usa la ruta con que salieron sus envases (así cuadra el saldo).
			var xr = IDG.$('[data-keep="rg-ruta"]', raiz), rutaEnv = xr && xr.value !== '' && xr.value !== xr.dataset.auto ? xr.value : null;
			var lineas = [];
			for (var i = 0; i < ui.regreso.lineas; i++) { var sku = val('dv-sku-' + i), cant = +val('dv-cant-' + i); if (sku && cant > 0) lineas.push({ sku: sku, cantidad: cant, motivo: val('dv-mot-' + i) || 'rechazo', marbete: val('dv-marb-' + i) || null }); }
			var envs = (D.envaseTipos || []).map(function (t) { return { envase: t.id, cantidad: +val('env-' + t.id) || 0 }; }).filter(function (e) { return e.cantidad > 0; });
			if (!lineas.length && !envs.length) { IDG.toast('No hay nada que registrar.', 'warn'); return; }
			var pasos = Promise.resolve();
			if (lineas.length) pasos = pasos.then(function () { return accion('devoluciones', Object.assign({ lineas: lineas }, cab)); });
			envs.forEach(function (e) { pasos = pasos.then(function () { return accion('envases', { movimiento: 'retorno', envase: e.envase, cantidad: e.cantidad, cliente: cab.cliente, ruta: rutaEnv, cita: cab.cita, placa: cab.placa }); }); });
			pasos.then(function () { ui.regreso.lineas = 1; IDG.$$('[data-keep^="dv-"],[data-keep^="env-"],[data-keep^="rg-"]', raiz).forEach(function (x) { x.value = ''; delete x.dataset.auto; }); repintar(); }).catch(function () { /* */ });
		}
	}
})();
