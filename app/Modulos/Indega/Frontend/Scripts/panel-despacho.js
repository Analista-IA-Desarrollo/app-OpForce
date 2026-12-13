/*
 * INDEGA nativo · Despacho (piezas 6, 7 y 8): camiones del turno con su avance, auditoría de una muestra de
 * pallets, manifiesto (remisión) de cada camión, cargue pallet por pallet, cross-dock y cierre (salida en T2).
 * «Por dentro» y el manifiesto muestran el camión en 3D (camion-3d.js) con la posición de cada pallet y el orden
 * de cargue por los costados (bahía 1→5, lado A y luego C, abajo antes que arriba, sueltos al final).
 */
(function () {
	'use strict';
	var IDG = window.IDG, Op = IDG.Op, esc = IDG.esc, P = IDG.panel, base = P.cfg.rutas.base;
	var EST = { generado: 'var(--s-assigned)', cargando: 'var(--s-active)', cerrado: 'var(--s-done)', anulado: 'var(--s-not)' };
	var ui = { generar: null, abierto: null, detalle: null, auditar: null, camion: null, plano: null, planoT: 0, cargando: null, vista2d: false };
	var CAM = IDG.Camion3D, THREE_URL = window.IDG_THREE || null;

	/** El camión por dentro (camion-3d.js): dónde va cada pallet, su estado y el orden de cargue por los costados. */
	function porDentro(plano, titulo, sub, cerrar) {
		return P.caja(titulo, '<div class="c3d-grid" style="display:grid;grid-template-columns:minmax(0,1.4fr) minmax(260px,1fr);gap:14px;padding:12px 16px 16px">' +
			'<div><div id="idg-camion3d" class="c3d-caja" style="height:360px' + (ui.vista2d ? ';height:auto' : '') + '"></div>' + CAM.leyenda() + '</div>' +
			'<div>' + CAM.siguiente(plano) + CAM.lista(plano) + '</div></div>',
			esc(sub), '<span data-op style="display:flex;gap:6px">' + Op.boton(ui.vista2d ? 'Ver en 3D' : 'Ver desde arriba', 'vista-camion') + (cerrar ? Op.boton('Cerrar', cerrar) : '') + '</span>');
	}
	function traerPlano(clave) {
		if (ui.cargando === clave) return;
		ui.cargando = clave;
		IDG.api(base + '/despacho/camion?clave=' + encodeURIComponent(clave)).then(function (d) {
			ui.cargando = null;
			if (ui.camion !== clave) return;
			ui.plano = d; ui.planoT = Date.now(); Op.pintar();
		}).catch(function (e) { ui.cargando = null; IDG.toast(e.message, 'error'); });
	}
	/** Después de cada repintado: engancha el 3D y refresca el plano del camión abierto (cambia con cada pallet). */
	Op.despues = function () {
		var el = document.getElementById('idg-camion3d');
		var plano = ui.abierto && ui.detalle ? ui.detalle.plano : ui.camion && ui.plano ? ui.plano.plano : null;
		if (el && plano) CAM.mostrar(el, plano, { three: THREE_URL, camion: ui.abierto ? 'm' + ui.abierto : ui.camion, prioridad: ui.plano && !ui.abierto ? ui.plano.prioridad : null, plano2d: ui.vista2d });
		if (ui.camion && !ui.abierto && Date.now() - ui.planoT > 15000) traerPlano(ui.camion);
	};

	function camiones(d) {
		var g = ui.generar ? d.camiones.find(function (c) { return c.clave === ui.generar; }) : null;
		// Lo que el manifiesto toma solo: placa y pallets de los marbetes, puerta de la cita o del Cargue T2.
		var fichaGen = !g ? '' : '<div class="op-ficha" style="padding-top:12px">' + [
			'Placa <b class="mono">' + esc(g.placa || '—') + '</b>' + Op.de('del marbete'),
			(g.rutas && g.rutas.length > 1 ? 'Rutas ' : 'Ruta ') + '<b>' + esc((g.rutas && g.rutas.length ? g.rutas.join(', ') : g.rutaCorta) || '—') + '</b>' + Op.de('del marbete'),
			'Puerta <b>' + esc(g.puerta || '—') + '</b>' + (g.puerta ? Op.de(g.t2 ? 'del T2' : 'de la cita') : ''),
			'<b>' + g.listos + '</b> pallet(s) en orden de cargue · <b>' + IDG.n(g.unidades) + '</b> und' + Op.de('de los marbetes'),
		].map(function (t) { return '<span>' + t + '</span>'; }).join('') + '</div>';
		var formGen = !g ? '' : P.caja('Manifiesto de ' + esc(g.etiqueta), fichaGen + '<form data-op-form="generar" class="op-form">' +
			Op.campo('Sellos', 'sellos', 'text', '') +
			'<div class="field" style="margin:0"><label><input type="checkbox" name="parcial" data-keep="parcial"' + (g.enCola + g.enCurso ? '' : ' disabled') + '> Despacho parcial (aprobado por el supervisor)</label></div>' +
			Op.campo('Motivo del parcial', 'motivoParcial', 'text', '') +
			d.envaseTipos.map(function (t) { return Op.campo('Salen: ' + t.nombre, 'env-' + t.id, 'number', '', ' min="0"'); }).join('') +
			Op.campo('Cliente de los envases', 'cliente', 'text', g.clienteEnvases || '', '', g.clienteEnvases ? 'última salida de la ruta' : null) +
			'<div style="display:flex;gap:8px" data-op><button class="btn primary" type="submit">Generar manifiesto</button>' + Op.boton('Cancelar', 'no-generar') + '</div></form>' +
			(g.impedimentos.length ? '<div class="alert warn" style="margin:0 16px 14px"><div class="ab">' + g.impedimentos.map(esc).join('<br>') + '</div></div>' : ''), 'Pallets listos: ' + g.listos + ' de ' + g.marbetes);
		var cam = ui.camion ? d.camiones.find(function (c) { return c.clave === ui.camion; }) : null;
		var dentro = !ui.camion ? '' : !ui.plano || ui.plano.clave !== ui.camion ? P.caja('Camión por dentro', '<div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando el orden de cargue…</span></div>')
			: porDentro(ui.plano.plano, esc((cam || ui.plano).etiqueta) + ' por dentro', [ui.plano.placa, ui.plano.manifiesto ? 'manifiesto N.º ' + ui.plano.manifiesto.numero + ' · ' + ui.plano.plano.cargadas + '/' + ui.plano.plano.total + ' cargados' : 'sin manifiesto', 'bahía 1 = junto a la cabina'].filter(Boolean).join(' · '), 'cerrar-camion');
		return '<div class="op-stack">' + dentro + formGen + P.caja('Camiones del turno', Op.tabla([['Camión'], ['Puerta (T2)'], ['Placa'], ['Avance'], ['Pallets', 'right'], ['Unid.', 'right'], ['Manifiesto'], ['']], d.camiones.map(function (c) {
			var m = c.manifiesto;
			return [esc(c.etiqueta) + (c.rutaCorta ? ' <span style="color:var(--faint)">ruta ' + esc(c.rutaCorta) + '</span>' : '') + (c.prioridad ? ' ' + Op.chip(c.prioridad.label, c.prioridad.color) : '') + (c.bloqueo ? ' ' + Op.chip('BLOQUEADO', 'var(--s-inc)') : '') + (c.marbetesBloqueados ? ' ' + Op.chip(c.marbetesBloqueados + ' bloqueado(s)', 'var(--s-inc)') : ''),
				esc(c.puerta || '—') + (c.t2 ? ' <span style="color:var(--faint);font-size:11px">#' + c.t2.orden + '</span>' : ''), '<span class="mono">' + esc(c.placa || '—') + '</span>',
				'<div style="min-width:120px"><div style="height:6px;border-radius:9px;background:var(--line);overflow:hidden"><div style="width:' + c.avancePct + '%;height:100%;background:' + (c.listo ? 'var(--s-done)' : 'var(--accent)') + '"></div></div><span style="font-size:11.5px;color:var(--mut)">' + c.listos + '/' + c.marbetes + ' listos · ' + c.enCurso + ' armando</span></div>',
				c.marbetes, IDG.n(c.unidades), m ? '<a href="#" data-op-acc="abrir" data-id="' + m.id + '">N.º ' + m.numero + '</a> ' + Op.chip(m.estadoTexto, EST[m.estado]) : (c.impedimentos.length ? '<span style="font-size:11.5px;color:var(--faint)" title="' + esc(c.impedimentos.join(' ')) + '">' + esc(c.impedimentos[0]) + '</span>' : Op.chip('listo para manifiesto', 'var(--s-done)')),
				'<span style="display:inline-flex;gap:6px">' + Op.boton(ui.camion === c.clave ? 'Viendo' : 'Por dentro', 'ver-camion', { clave: c.clave }) + (m ? '' : '<span data-op>' + Op.boton('Manifiesto…', 'generar-form', { clave: c.clave }, c.impedimentos.length ? '' : 'primary') + '</span>') + '</span>'];
		}), 'No hay camiones en el turno.'), 'Orden de salida: prioridad → Cargue T2') + '</div>';
	}

	function auditoria(d) {
		var a = ui.auditar ? d.auditoria.find(function (x) { return x.marbete.id === ui.auditar; }) : null;
		var tipos = d.erroresAuditoria;
		var form = !a ? '' : P.caja('Auditar ' + esc(a.marbete.code), '<div style="padding:12px 16px;font-size:12.5px;color:var(--mut)">Armó: <b>' + esc(a.marbete.armadorName || '—') + '</b> · ' + esc(a.marbete.zonaCode) + ' · pallet ' + esc(a.marbete.pallet || '—') + '. Revisa producto, cantidad y armado por capas contra el marbete.</div>' +
			Op.tabla([['SKU'], ['Producto'], ['Cant.', 'right'], ['Error']], (a.marbete.products || []).map(function (p, i) {
				return ['<span class="mono">' + esc(p.codigo) + '</span>', IDG.descripcion(p.descripcion), p.cantidadReal != null ? p.cantidadReal : p.cantidad,
					'<select data-keep="err-' + i + '" data-sku="' + esc(p.codigo) + '" style="padding:5px 8px;border-radius:8px;border:1px solid var(--line2);background:var(--panel2);color:var(--tx)"><option value="">OK</option>' + Object.keys(tipos).map(function (k) { return '<option value="' + k + '">' + esc(tipos[k]) + '</option>'; }).join('') + '</select>'];
			})) + '<form data-op-form="auditar" class="op-form">' + Op.select('Error general del pallet', 'general', [['', 'Ninguno']].concat(Object.keys(tipos).map(function (k) { return [k, tipos[k]]; })), '') +
			Op.campo('Nota', 'nota', 'text', '') + '<div style="display:flex;gap:8px" data-op><button class="btn primary" type="submit">Guardar auditoría</button>' + Op.boton('Cancelar', 'no-auditar') + '</div></form>', 'Sin errores marcados = OK');
		return '<div class="op-stack">' + form + P.caja('Pallets por auditar', Op.tabla([['Marbete'], ['Familia'], ['Armador'], ['Camión'], ['Terminó'], ['Estado'], ['']], d.auditoria.map(function (x) {
			var m = x.marbete, au = x.auditoria;
			return ['<b class="mono">' + esc(m.code) + '</b>', esc(m.zonaCode), esc(m.armadorName || '—'), esc(m.camion ? 'Camión ' + m.camion : m.rutaCorta || '—'), IDG.hora(m.finishedAt),
				x.estado === 'error' ? Op.chip('con error', 'var(--s-inc)') + '<div style="font-size:11.5px;color:var(--mut)">' + esc((au.errores || []).map(function (e) { return tipos[e.tipo] + (e.sku ? ' ' + e.sku : ''); }).join(', ')) + '</div>' : Op.chip('en la muestra', 'var(--s-active)'),
				'<span data-op>' + (x.estado === 'error' ? Op.boton('Ya se corrigió', 'corregir', { id: au.id }, 'primary') : Op.boton('Auditar', 'auditar-form', { id: m.id }, 'primary')) + '</span>'];
		}), 'No hay pallets pendientes de auditoría.'), 'Muestra: 1 de cada N por armador (más para nuevos o con errores recientes)') + '</div>';
	}

	function detalle() {
		var m = ui.detalle;
		if (!m) return '<div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div>';
		var abierto = m.estado === 'generado' || m.estado === 'cargando';
		return P.caja('Manifiesto N.º ' + m.numero + ' · ' + esc(m.etiqueta), '<div style="padding:12px 16px;display:flex;gap:14px;flex-wrap:wrap;font-size:13px">' +
			['Placa: <b class="mono">' + esc(m.placa || '—') + '</b>', 'Ruta: <b>' + esc(m.rutaNombre || m.ruta || '—') + '</b>', 'Puerta: <b>' + esc(m.puerta || '—') + '</b>', 'Cargados: <b>' + m.cargados + '/' + m.pallets.length + '</b>',
				'Sellos: <b>' + esc(m.sellos || '—') + '</b>', 'Conductor: <b>' + esc(m.conductor || 'sin firma') + '</b>'].join(' · ') + (m.parcial ? ' ' + Op.chip('Parcial: ' + (m.parcialMotivo || ''), 'var(--s-active)') : '') + '</div>' +
			'<div style="padding:0 16px 10px">' + CAM.siguiente(m.plano) + CAM.avisos(m.plano) + '</div>' +
			Op.tabla([['Orden', 'right'], ['Posición'], ['Pallet'], ['Origen'], ['Unid.', 'right'], ['Cargado'], ['']], m.pallets.map(function (p) {
				return [p.orden || '—', p.posicion ? '<b class="mono">' + esc(p.posicion.codigo || '—') + '</b><div style="font-size:11px;color:var(--faint)">' + esc(p.posicion.etiqueta) + '</div>' : '—', esc(p.descripcion) + (p.armador ? '<div style="font-size:11px;color:var(--faint)">armó ' + esc(p.armador) + '</div>' : ''), p.origen === 'crossdock' ? Op.chip('cross-dock', 'var(--s-paused)') : 'marbete', IDG.n(p.unidades),
					p.cargadoAt ? '✓ ' + IDG.hora(p.cargadoAt) + ' · ' + esc(p.cargadoPor || '') : '—', abierto ? '<span data-op>' + Op.boton(p.cargadoAt ? 'Desmarcar' : 'Cargado', 'pallet', { id: p.id, cargado: p.cargadoAt ? 0 : 1 }, p.cargadoAt ? '' : 'primary') + '</span>' : ''];
			})) + (m.envases && m.envases.length ? '<div class="op-nota" style="padding-top:10px">Envases que salen: ' + m.envases.map(function (e) { return e.cantidad + ' ' + esc(e.envase) + (e.cliente ? ' (' + esc(e.cliente) + ')' : ''); }).join(' · ') + '</div>' : '') +
			(abierto ? '<form data-op-form="crossdock" class="op-form">' + Op.campo('Pallet cross-dock (descripción)', 'descripcion', 'text', '') + Op.campo('Unidades', 'unidades', 'number', '', ' min="0"') + Op.campo('Cliente', 'cliente', 'text', '') + '<div data-op><button class="btn" type="submit">+ Agregar cross-dock</button></div></form>' +
				'<form data-op-form="firmar" class="op-form">' + Op.campo('Conductor (firma)', 'conductor', 'text', m.conductor || m.conductorSugerido || '', '', !m.conductor && m.conductorSugerido ? 'último viaje de la placa' : null) + Op.campo('Sellos', 'sellos', 'text', m.sellos || '') + '<div data-op><button class="btn" type="submit">Firmar</button></div></form>' : '') +
			'<div style="padding:0 16px 16px;display:flex;gap:8px;flex-wrap:wrap"><a class="btn sm" target="_blank" href="' + base + '/despacho/manifiestos/' + m.id + '/imprimir">🖨 Imprimir / PDF</a>' +
			(abierto ? '<span data-op style="display:flex;gap:8px">' + Op.boton('✓ Cerrar cargue', 'cerrar', { id: m.id }, 'primary') + Op.boton('Anular', 'anular', { id: m.id }) + '</span>' : '') + Op.boton('Volver', 'cerrar-detalle') + '</div>', Op.chip(m.estadoTexto, EST[m.estado]));
	}

	function manifiestos(d) {
		if (ui.abierto) return detalle() + (ui.detalle ? '<div style="margin-top:12px">' + porDentro(ui.detalle.plano, 'Orden de cargue en el camión', 'bahía 1 = junto a la cabina · lado A y luego C · abajo antes que arriba · sueltos al final') + '</div>' : '');
		return P.caja('Manifiestos (últimas 36 h)', Op.tabla([['N.º'], ['Camión'], ['Placa'], ['Puerta'], ['Pallets', 'right'], ['Cargados', 'right'], ['Estado'], ['Generado'], ['']], d.manifiestos.map(function (m) {
			return ['<b>' + m.numero + '</b>', esc(m.etiqueta) + (m.parcial ? ' ' + Op.chip('parcial', 'var(--s-active)') : ''), '<span class="mono">' + esc(m.placa || '—') + '</span>', esc(m.puerta || '—'), m.pallets.length, m.cargados, Op.chip(m.estadoTexto, EST[m.estado]), Op.fecha(m.creado),
				Op.boton('Abrir', 'abrir', { id: m.id })];
		}), 'Aún no hay manifiestos.'));
	}

	function pintar(d) {
		var porAuditar = d.auditoria.length, abiertos = d.manifiestos.filter(function (m) { return m.estado === 'generado' || m.estado === 'cargando'; }).length;
		return Op.cabeza('Despacho', 'Auditoría, manifiesto y cargue de cada camión') +
			Op.tabs([['camiones', 'Camiones'], ['auditoria', 'Auditoría de pallets', porAuditar || ''], ['manifiestos', 'Manifiestos y cargue', abiertos || '']]) +
			(Op.ui.tab === 'auditoria' ? auditoria(d) : Op.ui.tab === 'manifiestos' ? manifiestos(d) : camiones(d));
	}

	function cargarDetalle(id) { ui.abierto = id; ui.detalle = null; Op.ui.tab = 'manifiestos'; Op.pintar(); IDG.api(base + '/despacho/manifiestos/' + id).then(function (m) { ui.detalle = m; Op.pintar(); }); }
	function accionDetalle(ruta, datos) { return Op.accion(ruta, datos).then(function () { if (ui.abierto) cargarDetalle(ui.abierto); }); }

	Op.iniciar('despacho', pintar, {
		// El formulario de otro camión se quita antes de pintar: así no se le pasa lo escrito y se llena con lo de este camión.
		'generar-form': function (ds) { var f = IDG.$('form[data-op-form="generar"]', P.vista); if (f) f.remove(); ui.generar = ds.clave; Op.pintar(); window.scrollTo(0, 0); },
		'no-generar': function () { ui.generar = null; Op.pintar(); },
		generar: function (f) {
			var env = Op.datos.envaseTipos.map(function (t) { return { envase: t.id, cantidad: +(f['env-' + t.id] || 0), cliente: f.cliente }; }).filter(function (e) { return e.cantidad > 0; });
			Op.accion('despacho/manifiestos', { camion: ui.generar, sellos: f.sellos, parcial: !!f.parcial, motivoParcial: f.motivoParcial, envases: env }).then(function (r) { ui.generar = null; cargarDetalle(r.id); }).catch(function () { /* */ });
		},
		'auditar-form': function (ds) { ui.auditar = +ds.id; Op.pintar(); window.scrollTo(0, 0); },
		'no-auditar': function () { ui.auditar = null; Op.pintar(); },
		auditar: function (f) {
			var errores = IDG.$$('select[data-sku]', P.vista).filter(function (s) { return s.value; }).map(function (s) { return { tipo: s.value, sku: s.dataset.sku }; });
			if (f.general) errores.push({ tipo: f.general });
			Op.accion('despacho/auditar/' + ui.auditar, { errores: errores, nota: f.nota }).then(function () { ui.auditar = null; }).catch(function () { /* */ });
		},
		corregir: function (ds) { Op.accion('despacho/auditorias/' + ds.id + '/corregir'); },
		abrir: function (ds) { cargarDetalle(+ds.id); },
		'cerrar-detalle': function () { ui.abierto = null; ui.detalle = null; Op.pintar(); },
		'ver-camion': function (ds) { ui.camion = ds.clave; ui.plano = null; ui.planoT = 0; Op.pintar(); traerPlano(ds.clave); window.scrollTo(0, 0); },
		'cerrar-camion': function () { ui.camion = null; ui.plano = null; Op.pintar(); },
		'vista-camion': function () { ui.vista2d = !ui.vista2d; Op.pintar(); },
		pallet: function (ds) { accionDetalle('despacho/pallets/' + ds.id, { cargado: ds.cargado === '1' }); },
		crossdock: function (f) { accionDetalle('despacho/manifiestos/' + ui.abierto + '/crossdock', f); },
		firmar: function (f) { accionDetalle('despacho/manifiestos/' + ui.abierto + '/firmar', f); },
		cerrar: function (ds) { IDG.confirmar('¿Cerrar el cargue?', 'Se registra la salida de la ruta en el Cargue T2.', 'Cerrar cargue').then(function (ok) { if (ok) accionDetalle('despacho/manifiestos/' + ds.id + '/cerrar'); }); },
		anular: function (ds) { var m = window.prompt('Motivo de la anulación'); if (m) accionDetalle('despacho/manifiestos/' + ds.id + '/anular', { motivo: m }); },
	});
})();
