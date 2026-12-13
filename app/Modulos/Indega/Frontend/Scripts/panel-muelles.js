/*
 * INDEGA nativo · Muelles y patio (piezas 2, 3 y portería automática): agenda de citas por puerta (los andenes
 * del Cargue T2), sugerencias de cita, fila del patio, camiones en puerta y lecturas de la cámara de portería.
 */
(function () {
	'use strict';
	var IDG = window.IDG, Op = IDG.Op, esc = IDG.esc, P = IDG.panel;
	var COLOR = { programada: 'var(--s-assigned)', confirmada: 'var(--accent)', en_patio: 'var(--s-active)', en_puerta: 'var(--s-done)', despachado: 'var(--faint)', regreso: 'var(--s-paused)', cancelada: 'var(--s-not)', no_llego: 'var(--s-inc)' };
	var ui = { sugerencias: null, editar: null, camion: null };

	/** Ficha del camión elegido: lo que ya se sabe de él (marbetes y Cargue T2), para no volver a escribirlo. */
	function ficha(p) {
		if (!p) return '';
		var x = [];
		if (p.placa) x.push('Placa <b class="mono">' + esc(p.placa) + '</b>');
		if (p.rutas && p.rutas.length) x.push((p.rutas.length > 1 ? 'Rutas ' : 'Ruta ') + '<b>' + esc(p.rutas.join(', ')) + '</b>');
		x.push('<b>' + p.marbetes + '</b> pallet(s) · <b>' + IDG.n(p.unidades) + '</b> und · ' + p.avancePct + ' % listo' + Op.de('del marbete'));
		if (p.puerta) x.push('Puerta <b>' + esc(p.puerta) + '</b>' + (p.inicio ? ' a las <b class="mono">' + esc(p.inicio) + '</b>' : '') + (p.listaEstimada ? ' (carga lista ≈ ' + esc(p.listaEstimada) + ')' : '') + Op.de(p.puertaDe === 't2' ? 'del T2' : 'de la cita'));
		else x.push('<span style="color:var(--s-active)">Su ruta no está en el Cargue T2: elige la puerta.</span>');
		return x.map(function (t) { return '<span>' + t + '</span>'; }).join('');
	}

	/** Al elegir el camión se llenan placa, puerta, hora y transportador (solo lo vacío o lo que se había llenado solo). */
	function llenarCita(sel) {
		ui.camion = sel.value || null;
		var p = (Op.datos.propuestas || {})[sel.value], form = sel.form, f = IDG.$('[data-ficha-cita]', P.vista);
		if (f) f.innerHTML = ficha(p);
		if (!p || !form) return;
		Op.autollenar(form, { placa: [p.placa, 'del marbete'], puerta: [p.puerta, p.puertaDe === 't2' ? 'del T2' : 'de la cita'], inicio: [p.inicio, 'sugerida'], fin: [p.fin, 'sugerida'], transportador: [p.transportador, 'última visita'] });
	}

	function datalistPlacas(d) {
		return '<datalist id="op-placas">' + (d.placas || []).map(function (p) { return '<option value="' + esc(p.placa) + '">' + esc(p.etiqueta || '') + '</option>'; }).join('') + '</datalist>';
	}

	function estado(c) { return Op.chip(c.estadoTexto + (c.sinCita ? ' · sin cita' : ''), COLOR[c.estado]); }

	function agenda(d) {
		var citas = d.citas, cams = d.camiones;
		var ed = ui.editar ? citas.find(function (c) { return c.id === ui.editar; }) : null;
		var prop = d.propuestas || {};
		// Primero los camiones sin cita (los que se van a programar); los demás, por si se reprograma.
		var opCam = [['', '— Camión del turno —']].concat(cams.slice().sort(function (a, b) { return (prop[b.clave] ? 1 : 0) - (prop[a.clave] ? 1 : 0); }).map(function (c) {
			return [c.clave, c.etiqueta + (c.placa && ('Camión ' + c.placa) !== c.etiqueta ? ' · ' + c.placa : '') + (c.rutaCorta ? ' · ruta ' + c.rutaCorta : '') + ' · ' + c.avancePct + '% listo' + (prop[c.clave] ? '' : ' · ya tiene cita')];
		}));
		var form = '<form data-op-form="guardar-cita" class="op-form">' +
			Op.select('Camión', 'camion', opCam, ed ? ed.camion : '', ed ? '' : ' data-op-cambio="cita-camion"') + Op.select('Puerta', 'puerta', [['', '—']].concat(d.puertas), ed ? ed.puerta : '') +
			Op.campo('Llega a puerta', 'inicio', 'time', ed ? ed.inicio : '') + Op.campo('Sale', 'fin', 'time', ed ? ed.fin : '', ' placeholder="+' + d.franjaMin + ' min"') +
			Op.campo('Placa', 'placa', 'text', ed ? ed.placa : '', ' maxlength="12" style="text-transform:uppercase"') + Op.campo('Transportador', 'transportador', 'text', ed ? ed.transportador : '') +
			(ed ? Op.select('Estado', 'estado', [['programada', 'Programada'], ['confirmada', 'Confirmada'], ['cancelada', 'Cancelada'], ['no_llego', 'No llegó']], ed.estado) : '') +
			'<div style="display:flex;gap:8px" data-op><button class="btn primary" type="submit">' + (ed ? 'Guardar cambios' : '+ Programar cita') + '</button>' + (ed ? Op.boton('Cancelar', 'no-editar') : '') + '</div></form>' +
			'<div class="op-ficha" data-ficha-cita>' + (!ed && ui.camion ? ficha(prop[ui.camion]) : '') + '</div>' +
			'<div class="op-nota">Al elegir el camión se llenan solos la placa (del marbete), la puerta (su andén en el Cargue T2), la hora (primera franja libre cuando su carga estará lista) y el transportador (de su última visita); lo marcado se puede corregir. Lo que dejes vacío se completa igual al guardar. Franjas de ' + d.franjaMin + ' min; nunca dos camiones en la misma puerta y franja. Las puertas son los andenes del Cargue T2 del día. Llegada a tiempo: ±' + d.toleranciaMin + ' min.</div>';
		var porPuerta = {};
		citas.forEach(function (c) { (porPuerta[c.puerta || 'Sin puerta'] = porPuerta[c.puerta || 'Sin puerta'] || []).push(c); });
		var puertas = d.puertas.slice(); if (porPuerta['Sin puerta']) puertas.push('Sin puerta');
		var tablero = '<div class="op-grid2">' + (puertas.length ? puertas.map(function (pu) {
			var cs = porPuerta[pu] || [];
			return P.caja(esc(pu), Op.tabla([['Hora'], ['Camión'], ['Placa'], ['Estado'], ['']], cs.map(function (c) {
				return ['<b class="mono">' + esc(c.inicio || '—') + (c.fin ? '–' + esc(c.fin) : '') + '</b>', esc(c.etiqueta || '—') + (c.transportador ? '<div style="font-size:11.5px;color:var(--faint)">' + esc(c.transportador) + '</div>' : '') + (c.bloqueo ? ' ' + Op.chip('BLOQUEADO', 'var(--s-inc)') : ''),
					'<span class="mono">' + esc(c.placa || '—') + '</span>', estado(c), '<span data-op>' + (['programada', 'confirmada'].indexOf(c.estado) >= 0 ? Op.boton('Editar', 'editar', { id: c.id }) + (c.estado === 'programada' ? Op.boton('Confirmar', 'confirmar', { id: c.id }) : '') : '') + '</span>'];
			}), 'Puerta libre todo el día.'), cs.length + ' cita(s)');
		}).join('') : Op.vacio('Sin puertas', 'Arma el Cargue T2 del día en Transporte: sus andenes son las puertas.')) + '</div>';
		var sug = ui.sugerencias;
		var cajaSug = P.caja('Sugerencias de Indega', !sug ? '<div style="padding:16px">' + Op.boton('Sugerir citas para los camiones sin cita', 'sugerir', {}, 'primary') + '</div>'
			: (sug.length ? Op.tabla([['Camión'], ['Puerta'], ['Cita'], ['Carga lista ≈'], ['Trabajo restante', 'right'], ['']], sug.map(function (s, i) {
				return [esc(s.etiqueta) + (s.prioridad ? ' ' + Op.chip(s.prioridad.label, s.prioridad.color) : ''), esc(s.sugerida.puerta), '<b class="mono">' + s.sugerida.inicio + '–' + s.sugerida.fin + '</b>', s.sugerida.listaEstimada, IDG.fmtDuracion(s.sugerida.restanteMin), '<span data-op>' + Op.boton('Aceptar', 'aceptar-una', { i: i }) + '</span>'];
			})) + '<div style="padding:12px 16px;display:flex;gap:8px" data-op>' + Op.boton('Aceptar todas (' + sug.length + ')', 'aceptar-todas', {}, 'primary') + Op.boton('Cerrar', 'cerrar-sug') + '</div>' : Op.vacio('Todos los camiones del turno ya tienen cita (o su ruta no está en el Cargue T2).') + '<div style="padding:0 16px 14px">' + Op.boton('Cerrar', 'cerrar-sug') + '</div>'),
			'Puerta = andén del Cargue T2 · orden T2 · cuando su carga estará lista');
		return '<div class="op-stack">' + P.caja(ed ? 'Editar cita de ' + esc(ed.etiqueta) : 'Nueva cita', form, 'Fecha ' + esc(d.fecha)) + cajaSug + tablero + '</div>';
	}

	function patio(d) {
		var fila = d.patio, enPuerta = d.enPuerta;
		return '<div class="op-stack">' + Op.kpis([['En patio', fila.length, fila.some(function (c) { return c.alerta; }) ? 'var(--s-inc)' : null], ['En puerta', enPuerta.length], ['Con alerta de espera', fila.filter(function (c) { return c.alerta; }).length, 'var(--s-inc)']]) +
			P.caja('Fila del patio', Op.tabla([['#'], ['Camión'], ['Placa'], ['Cita'], ['Llegó'], ['Espera', 'right'], ['Carga lista', 'right'], ['Puerta'], ['']], fila.map(function (c, i) {
				return ['<b>' + (i + 1) + '</b>', esc(c.etiqueta) + (c.prioridad ? ' ' + Op.chip(c.prioridad.label, c.prioridad.color) : '') + (c.sinCita ? ' ' + Op.chip('sin cita', 'var(--s-active)') : '') + (c.bloqueo ? ' ' + Op.chip('BLOQUEADO', 'var(--s-inc)') : ''),
					'<span class="mono">' + esc(c.placa || '—') + '</span>', esc(c.inicio || '—'), IDG.hora(c.llegadaAt), '<b style="color:' + (c.alerta ? 'var(--s-inc)' : 'inherit') + '">' + (c.esperaMin === null ? '—' : c.esperaMin + ' min') + '</b>',
					c.avancePct === null ? '—' : c.avancePct + ' %', esc(c.puertaSugerida || '—') + (c.puertaDe === 't2' ? Op.de('del T2') : '') + (c.puertaLibre === false ? ' <span style="color:var(--s-inc);font-size:11px">ocupada</span>' : ''),
					'<span data-op>' + Op.boton('Llamar a puerta' + (c.puertaSugerida ? ' ' + esc(c.puertaSugerida) : ''), 'puerta', { id: c.id, puerta: c.puertaSugerida || '' }, 'primary') + '</span>'];
			}), 'No hay camiones esperando.'), 'Orden: crítico → urgente → hora de cita → hora de llegada') +
			P.caja('En puerta', Op.tabla([['Puerta'], ['Camión'], ['Placa'], ['Desde'], ['']], enPuerta.map(function (c) {
				return ['<b>' + esc(c.puerta) + '</b>', esc(c.etiqueta), '<span class="mono">' + esc(c.placa || '—') + '</span>', IDG.hora(c.puertaAt), '<span data-op>' + Op.boton('Registrar salida', 'salida', { id: c.id }) + '</span>'];
			}), 'Ninguna puerta ocupada.'), 'El cargue con manifiesto está en Despacho') +
			P.caja('Registrar llegada a mano', datalistPlacas(d) + '<form data-op-form="llegada" class="op-form">' + Op.campo('Placa', 'placa', 'text', '', ' maxlength="12" list="op-placas" autocomplete="off" style="text-transform:uppercase"') +
				Op.select('o camión del turno', 'camion', [['', '—']].concat(d.camiones.map(function (c) { return [c.clave, c.etiqueta]; })), '') + '<div data-op><button class="btn primary" type="submit">Llegó</button></div></form>' +
				'<div class="op-nota">Úsalo si la cámara no leyó la placa. Con la placa (escrita como sea: «xyz 789», «XYZ-789») se encuentran su cita, su camión y su puerta. Si la puerta está libre y su carga casi lista pasa directo; si no, entra a la fila.</div>', 'Sin cámara') + '</div>';
	}

	function porteria(d) {
		var pt = d.porteria, cfg = P.cfg;
		var lectura = function (e) { return ['<span class="mono">' + esc(e.placa) + '</span>' + (e.original && e.original !== e.placa ? ' <span style="color:var(--faint);font-size:11px">(' + esc(e.original) + ')</span>' : '') +
			(e.camion ? '<div style="font-size:11.5px;color:var(--mut)">' + esc(e.camion) + (e.puerta ? ' · puerta ' + esc(e.puerta) : '') + (e.citaHora ? ' · cita ' + esc(e.citaHora) : '') + Op.de('por la placa') + '</div>' : ''), e.sentido === 'entrada' ? '↘ entrada' : '↗ salida', Op.fecha(e.fecha), e.confianza === null ? '—' : Math.round(e.confianza) + ' %', esc(e.camara || '—'), e.foto ? '<a href="' + esc(e.foto) + '" target="_blank" rel="noopener">foto</a>' : '—']; };
		return '<div class="op-stack">' + P.caja('Excepciones por atender', Op.tabla([['Placa'], ['Sentido'], ['Hora'], ['Confianza', 'right'], ['Cámara'], ['Foto'], ['Motivo'], ['']], pt.excepciones.map(function (e) {
			return lectura(e).concat([esc(e.motivo || ''), '<span data-op style="display:flex;gap:6px;align-items:center"><input class="mono" style="width:90px;padding:6px 8px;border-radius:8px;border:1px solid var(--line2);background:var(--panel2);color:var(--tx);text-transform:uppercase" maxlength="12" value="' + esc(e.placa) + '" data-keep="placa-' + e.id + '">' + Op.boton('Confirmar', 'confirmar-lectura', { id: e.id }, 'primary') + Op.boton('Descartar', 'descartar-lectura', { id: e.id }) + '</span>']);
		}), 'Nada por atender: la cámara resolvió todo.'), 'Lectura dudosa, placa sin cita o salida con alerta') +
			P.caja('Últimas lecturas', Op.tabla([['Placa'], ['Sentido'], ['Hora'], ['Confianza', 'right'], ['Cámara'], ['Foto'], ['Estado']], pt.eventos.map(function (e) {
				return lectura(e).concat([Op.chip(e.estado, e.estado === 'excepcion' ? 'var(--s-inc)' : e.estado === 'descartado' ? 'var(--faint)' : 'var(--s-done)')]);
			}), 'La cámara aún no ha enviado lecturas.'), 'Datos de videovigilancia · Ley 1581 de 2012') +
			'<div class="op-nota" style="padding:4px 2px">La cámara (con lectura de placas) envía cada lectura a <span class="mono">' + esc(location.origin) + '/indega/porteria/' + cfg.bodega + '/evento</span> con la clave de la bodega en el encabezado <span class="mono">X-Indega-Clave</span>. La clave se crea en Configuración › Despacho y retornos.</div></div>';
	}

	function pintar(d) {
		var exc = d.porteria.excepciones.length, alertas = d.patio.filter(function (c) { return c.alerta; }).length;
		return Op.cabeza('Muelles y patio', 'Citas, patio y portería · ' + d.fecha) +
			Op.tabs([['agenda', 'Agenda de puertas'], ['patio', 'Patio y puertas', d.patio.length ? (alertas ? '!' + d.patio.length : d.patio.length) : ''], ['porteria', 'Portería', exc || '']]) +
			(Op.ui.tab === 'patio' ? patio(d) : Op.ui.tab === 'porteria' ? porteria(d) : agenda(d));
	}

	Op.iniciar('muelles', pintar, {
		'cita-camion': llenarCita,
		'guardar-cita': function (f) {
			var ed = ui.editar;
			Op.accion(ed ? 'muelles/citas/' + ed : 'muelles/citas', f, ed ? 'PUT' : 'POST').then(function () { ui.editar = null; ui.camion = null; IDG.$$('[data-keep]', P.vista).forEach(function (x) { x.value = ''; }); var fc = IDG.$('[data-ficha-cita]', P.vista); if (fc) fc.innerHTML = ''; }).catch(function () { /* */ });
		},
		editar: function (ds) { ui.editar = +ds.id; Op.pintar(); window.scrollTo(0, 0); },
		'no-editar': function () { ui.editar = null; Op.pintar(); },
		confirmar: function (ds) { var c = Op.datos.citas.find(function (x) { return x.id === +ds.id; }); Op.accion('muelles/citas/' + ds.id, { fecha: c.fecha, puerta: c.puerta, inicio: c.inicio, fin: c.fin, estado: 'confirmada' }, 'PUT'); },
		sugerir: function () { IDG.api(P.cfg.rutas.base + '/muelles/sugerir').then(function (r) { ui.sugerencias = r.sugerencias; Op.pintar(); }).catch(function (e) { IDG.toast(e.message, 'error'); }); },
		'cerrar-sug': function () { ui.sugerencias = null; Op.pintar(); },
		'aceptar-una': function (ds) { var s = ui.sugerencias[+ds.i]; Op.accion('muelles/citas/aceptar', { citas: [{ camion: s.clave, puerta: s.sugerida.puerta, inicio: s.sugerida.inicio, fin: s.sugerida.fin }] }).then(function () { ui.sugerencias.splice(+ds.i, 1); }); },
		'aceptar-todas': function () { Op.accion('muelles/citas/aceptar', { citas: ui.sugerencias.map(function (s) { return { camion: s.clave, puerta: s.sugerida.puerta, inicio: s.sugerida.inicio, fin: s.sugerida.fin }; }) }).then(function () { ui.sugerencias = null; }); },
		puerta: function (ds) {
			var p = ds.puerta;
			if (!p) { p = window.prompt('Su ruta no está en el Cargue T2. ¿A qué puerta pasa? (' + Op.datos.puertas.join(', ') + ')'); if (!p) return; }
			Op.accion('muelles/citas/' + ds.id + '/puerta', { puerta: p });
		},
		salida: function (ds) { IDG.confirmar('¿Registrar la salida?', 'Úsalo solo si la cámara no la registró.', 'Registrar').then(function (ok) { if (ok) Op.accion('muelles/citas/' + ds.id + '/salida'); }); },
		llegada: function (f) { if (!f.placa && !f.camion) { IDG.toast('Escribe la placa o elige el camión.', 'warn'); return; } Op.accion('muelles/llegada', f); },
		'confirmar-lectura': function (ds) { var x = IDG.$('[data-keep="placa-' + ds.id + '"]', P.vista); Op.accion('muelles/porteria/' + ds.id + '/corregir', { placa: x ? x.value : null }); },
		'descartar-lectura': function (ds) { Op.accion('muelles/porteria/' + ds.id + '/descartar'); },
	});
})();
