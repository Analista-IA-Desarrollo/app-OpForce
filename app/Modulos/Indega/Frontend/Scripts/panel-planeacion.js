/*
 * INDEGA nativo · Planeación de capacidad (tablero «Indega completo», pieza 1).
 *  - Hoy: cuánta gente hace falta para la carga pendiente del turno, a qué zona va cada armador
 *    (según lo que rinde en cada zona) y su ruta: qué marbetes arma y a qué hora. «Aplicar» lo mueve.
 *  - Zonas: qué pide cada zona (horas y personas por día, hora pico) y su ritmo medido frente al configurado.
 *  - Armadores: cómo rinde cada persona (frente al estándar y frente a su zona) y dónde rinde mejor.
 *  - Comparar fechas: dos periodos lado a lado para ver si los ajustes mejoran.
 * Se guarda sola al iniciar la jornada (planeado vs real en Indicadores).
 */
(function () {
	'use strict';
	var IDG = window.IDG, Op = IDG.Op, esc = IDG.esc, C = { red: 'var(--s-inc)', ok: 'var(--s-done)', warn: 'var(--s-active)' };
	var ui = { periodo: {}, abiertos: {} };

	function dia(d) { var x = new Date(); x.setDate(x.getDate() - d); return x.getFullYear() + '-' + ('0' + (x.getMonth() + 1)).slice(-2) + '-' + ('0' + x.getDate()).slice(-2); }
	function ruta() {
		var p = ui.periodo, q = Object.keys(p).filter(function (k) { return p[k]; }).map(function (k) { return k + '=' + encodeURIComponent(p[k]); }).join('&');
		return 'planeacion' + (q ? '?' + q : '');
	}
	function num(v, dec) { return v === null || v === undefined ? '—' : (dec ? (Math.round(v * Math.pow(10, dec)) / Math.pow(10, dec)).toLocaleString('es-CO') : IDG.n(Math.round(v))); }
	function pct(v) { return v === null || v === undefined ? '—' : v + ' %'; }
	function semaforo(v) { return v === null || v === undefined ? null : v >= 95 ? C.ok : v >= 80 ? C.warn : C.red; }
	function chipPct(v) { return v === null || v === undefined ? '—' : Op.chip(v + ' %', semaforo(v)); }
	function hora(h) { return (h < 10 ? '0' : '') + h + ':00'; }
	/** Cambio de B a A: verde si mejora y rojo si empeora cuando «más es mejor»; gris si no hay mejor ni peor. */
	function delta(c, masEsMejor) {
		if (c === null || c === undefined) return '<span style="color:var(--faint)">—</span>';
		var bueno = masEsMejor === undefined ? null : (c >= 0) === masEsMejor, col = Math.abs(c) < 2 || bueno === null ? 'var(--mut)' : bueno ? C.ok : C.red;
		return '<b style="color:' + col + '">' + (c > 0 ? '+' : '') + num(c, 1) + ' %</b>';
	}
	function ajustables(m) {
		return m.familias.filter(function (f) { return f.famId && f.ritmoSugerido && f.ritmoConfiable && (!f.ritmoConfigurado || Math.abs(f.ritmoSugerido / f.ritmoConfigurado - 1) > 0.15); });
	}

	// ─── Hoy ─────────────────────────────────────────────────────────
	function hoy(d) {
		var disp = d.disponibles, h = d.detalleHoras, r = d.restante, s = d.sugerencia;
		var html = Op.kpis([
			['Armadores necesarios', d.armadoresNecesarios, d.deficitArmadores ? C.red : C.ok],
			['Armadores disponibles', disp.armadores + ' <span class="u">(' + disp.asignados + ' con familia)</span>'],
			['Déficit de armadores', d.deficitArmadores, d.deficitArmadores ? C.red : C.ok],
			['Patinadores necesarios', d.patinadoresNecesarios + ' <span class="u">de ' + disp.patinadores + '</span>', d.deficitPatinadores ? C.red : C.ok],
			['Horas de trabajo pendientes', d.horasNecesarias, null, 'h'],
			['Horas efectivas por persona', d.horasPorPersona, null, 'h'],
		]) +
			(r ? '<div class="alert ' + (r.armadoresNecesarios > disp.armadores ? 'inc' : 'done') + '" style="margin:0 0 14px"><div class="at">Para terminar antes del fin del turno (' + esc(r.finTurno) + ')</div><div class="ab">Quedan ≈ ' + r.horasPorPersona + ' h efectivas por persona: hacen falta <b>' + r.armadoresNecesarios + '</b> armadores' + (r.armadoresNecesarios > disp.armadores ? ' y hay ' + disp.armadores + '. Prioriza las familias con déficit o pide horas extra.' : '; la gente alcanza.') + '</div></div>' : '');

		// Asignación sugerida y ruta de cada armador.
		var sin = Object.keys(s.sinArmador || {});
		html += IDG.panel.caja('Asignación sugerida y ruta de cada armador',
			'<div class="op-ficha" style="padding-top:12px">' +
			'<span>Cambios de zona: <b>' + s.movimientos + '</b></span>' +
			'<span>Con lo sugerido la carga se termina en ≈ <b>' + (s.horasParaTerminar === null ? '—' : num(s.horasParaTerminar, 1) + ' h') + '</b></span>' +
			'<span>Armadores con historial (últimos ' + s.historialDias + ' días): <b>' + s.conHistorial + '</b> de ' + s.asignaciones.length + '</span>' +
			(s.movimientos ? '<span style="margin-left:auto">' + Op.boton('Aplicar asignación (' + s.movimientos + ')', 'aplicar', {}, 'primary') + '</span>' : '') + '</div>' +
			(sin.length ? '<div class="alert inc" style="margin:0 16px 12px"><div class="ab">Sin armador para: ' + sin.map(function (k) { return '<b>' + esc(k) + '</b> (' + s.sinArmador[k] + ' marbetes)'; }).join(', ') + '. Asigna a alguien o espera a que se libere gente.</div></div>' : '') +
			Op.tabla([['Armador'], ['Está en'], ['Sugerido'], ['Rinde', 'right'], ['Por qué'], ['Marbetes', 'right'], ['Termina', 'right'], ['']],
				s.asignaciones.map(function (a) {
					var abierto = !!ui.abiertos['r' + a.id];
					var fila = ['<b>' + esc(a.nombre) + '</b>' + (a.enCurso ? ' <span style="color:var(--faint);font-size:12px">armando ' + esc(a.enCurso) + '</span>' : ''),
						a.actual ? '<span class="mono">' + esc(a.actual) + '</span>' : '<span style="color:var(--faint)">sin zona</span>',
						a.sugerida ? (a.cambia ? Op.chip('→ ' + a.sugerida, 'var(--accent)') : '<span class="mono">' + esc(a.sugerida) + '</span>') : '—',
						chipPct(Math.round(a.factor * 100)), '<span style="font-size:12.5px;color:var(--mut)">' + esc(a.motivo) + '</span>',
						a.ruta.length, a.termina || '—',
						a.ruta.length ? Op.boton(abierto ? 'Ocultar ruta' : 'Ver ruta', 'ruta', { id: a.id }) : ''];
					if (abierto) {
						fila.detalle = '<div style="padding:10px 16px">' + Op.tabla([['#', 'right'], ['Marbete'], ['Ruta / camión'], ['Empieza', 'right'], ['Termina', 'right']],
							a.ruta.map(function (m, i) { return [i + 1, '<b class="mono">' + esc(m.codigo) + '</b>', esc([m.ruta, m.camion].filter(Boolean).join(' · ') || '—'), m.inicio, m.fin]; })) + '</div>';
					}
					return fila;
				}), 'No hay armadores activos.') +
			'<div class="op-nota" style="padding-top:10px">Cómo se reparte: cada armador va a la zona donde más baja el tiempo para terminar, según lo que rinde en esa zona (últimos ' + s.historialDias + ' días; sin historial cuenta como el estándar). ' +
			'Si la diferencia es mínima no se le mueve. La ruta sigue el orden de la cola del celular (prioridad del camión, Cargue T2 y productos prioritarios): el siguiente marbete va al primero que se libera. ' +
			'Quien está armando termina su marbete y sigue en la zona nueva.</div>', 'Se recalcula con cada cambio');

		html += '<div class="op-grid2" style="margin-top:14px">' +
			IDG.panel.caja('Carga por familia', Op.tabla([['Familia'], ['Marbetes', 'right'], ['Unidades', 'right'], ['Ritmo und/h', 'right'], ['Horas', 'right'], ['Necesarios', 'right'], ['Asignados', 'right'], ['Faltan / sobran', 'right']],
				d.familias.map(function (f) {
					return ['<b class="mono">' + esc(f.code) + '</b>' + (f.name ? ' <span style="color:var(--faint)">' + esc(f.name) + '</span>' : ''), f.marbetes, IDG.n(f.unidades), f.undHora || '—', f.horas,
						'<b>' + f.necesarios + '</b>', f.asignados, f.deficit ? Op.chip('faltan ' + f.deficit, C.red) : f.sobran ? Op.chip('sobran ' + f.sobran, C.warn) : Op.chip('justo', C.ok)];
				}), 'No hay carga pendiente en el turno.'), 'Ordenado por déficit') +
			IDG.panel.caja('Zonas con lo sugerido', Op.tabla([['Zona'], ['Horas pendientes', 'right'], ['Personas', 'right'], ['Horas para terminar', 'right']],
				s.zonas.map(function (z) { return ['<b class="mono">' + esc(z.code) + '</b>', num(z.horas, 1), z.personas, z.horasParaTerminar === null ? Op.chip('sin gente', C.red) : num(z.horasParaTerminar, 1) + ' h']; }),
				'No hay carga pendiente.'), 'La más atrasada primero') + '</div>';

		html += '<div class="op-nota" style="padding:12px 2px">Cómo se calcula: horas = Σ tiempo esperado de los marbetes pendientes (la misma regla de 3 de cada familia; los kits, kits × minutos del kit). ' +
			'Horas efectivas = turno (' + Math.round(h.turnoMin / 6) / 10 + ' h) − almuerzo (' + h.almuerzoMin + ' min) − pausas permitidas (' + h.pausasMin + ' min). Personas = horas × (1 + colchón ' + d.colchonPct + ' %) ÷ horas efectivas. ' +
			'Patinadores = ' + d.palletsPendientes + ' pallets ÷ (' + d.palletsHoraPatinador + ' pallets/h × horas efectivas). Montacargas activos: ' + disp.montacargas + '. Los parámetros se cambian en Configuración › Despacho y retornos.</div>';
		return html;
	}

	// ─── Periodo ─────────────────────────────────────────────────────
	function periodo(d, comparar) {
		var a = d.medicion, b = d.medicionAntes;
		return '<form data-op-form="periodo" class="panel" style="margin-bottom:14px"><div class="op-form">' +
			Op.campo('Desde', 'desde', 'date', a.desde) + Op.campo('Hasta', 'hasta', 'date', a.hasta) +
			(comparar ? Op.campo('Comparar con: desde', 'cdesde', 'date', b.desde) + Op.campo('Hasta', 'chasta', 'date', b.hasta) : '') +
			'<div style="display:flex;gap:6px;flex-wrap:wrap"><button class="btn sm primary" type="submit">Ver</button>' +
			Op.boton('Hoy vs. ayer', 'preset', { p: '1' }) + Op.boton('7 días', 'preset', { p: '7' }) + Op.boton('30 días', 'preset', { p: '30' }) + '</div></div>' +
			'<div class="op-nota">Periodo: ' + esc(a.desde) + ' a ' + esc(a.hasta) + ' (' + a.dias + ' día' + (a.dias === 1 ? '' : 's') + ' con armado). ' + (comparar ? 'Se compara con ' + esc(b.desde) + ' a ' + esc(b.hasta) + ' (' + b.dias + ' día' + (b.dias === 1 ? '' : 's') + '). ' : '') +
			'Sale de los marbetes terminados (tiempo sin pausas). Si no eliges con qué comparar, es el mismo número de días justo antes.</div></form>';
	}

	// ─── Zonas ───────────────────────────────────────────────────────
	function zonas(d) {
		var m = d.medicion, t = m.total, horas = [], max = 0, aj = ajustables(m);
		m.familias.forEach(function (f) { Object.keys(f.porHora).forEach(function (h) { if (horas.indexOf(+h) < 0) horas.push(+h); max = Math.max(max, f.porHora[h]); }); });
		horas.sort(function (x, y) { return x - y; });

		return periodo(d, false) + Op.kpis([
			['Marbetes terminados', IDG.n(t.marbetes)], ['Unidades', IDG.n(t.unidades)], ['Und/h de la bodega', num(t.undHora, 1)],
			['Rendimiento vs. estándar', pct(t.rendimiento), semaforo(t.rendimiento)], ['Horas de armado por día', num(t.horasDia, 1), null, 'h'], ['Personas por día (promedio)', num(t.personasDia, 1)],
		]) +
			IDG.panel.caja('Qué pide cada zona', Op.tabla([['Zona'], ['Marbetes', 'right'], ['Horas/día', 'right'], ['Personas/día', 'right'], ['Hora pico', 'right'], ['Und/h medido', 'right'], ['Ritmo configurado', 'right'], ['Ritmo sugerido', 'right'], ['Rendimiento', 'right'], ['Armadores', 'right']],
				m.familias.map(function (f) {
					var lejos = !f.ritmoConfigurado || (f.ritmoSugerido && Math.abs(f.ritmoSugerido / f.ritmoConfigurado - 1) > 0.15);
					return ['<b class="mono">' + esc(f.code) + '</b>', f.marbetes, num(f.horasDia, 1), '<b>' + num(f.personasDia, 1) + '</b>',
						f.picoHora === null ? '—' : hora(f.picoHora) + ' <span style="color:var(--faint)">(' + num(f.picoPersonas, 1) + ' pers.)</span>',
						num(f.undHora, 1), f.ritmoConfigurado ? num(f.ritmoConfigurado) : '<span style="color:var(--faint)">sin ritmo</span>',
						f.ritmoSugerido ? (lejos ? Op.chip(f.ritmoSugerido + ' und/h', C.warn) : f.ritmoSugerido) + (f.ritmoConfiable ? '' : ' <span style="color:var(--faint);font-size:11px">pocos datos</span>') : '—',
						chipPct(f.rendimiento), f.armadores];
				}), 'No hay marbetes terminados en el periodo.') +
				(aj.length ? '<div class="op-ficha" style="padding-top:10px"><span>' + aj.length + ' zona' + (aj.length === 1 ? '' : 's') + ' sin ritmo o con el ritmo lejos del medido (más de 15 %).</span><span style="margin-left:auto">' + Op.boton('Usar el ritmo medido', 'ritmos', {}, 'primary') + '</span></div>' : '') +
				'<div class="op-nota" style="padding-top:10px">Personas/día = horas de armado por día ÷ horas efectivas de una persona (' + num(m.horasPorPersona, 1) + ' h). Ritmo sugerido = la mediana de los marbetes, sin los atípicos (la misma medición de Configuración). Con el ritmo bien puesto, el tiempo esperado, la planeación y la ruta se ajustan solos.</div>', 'Las que más gente piden primero') +
			(horas.length ? '<div style="margin-top:14px">' + IDG.panel.caja('Personas trabajando por hora del día (promedio)', Op.tabla([['Zona']].concat(horas.map(function (h) { return [hora(h), 'center']; })),
				m.familias.map(function (f) {
					return ['<b class="mono">' + esc(f.code) + '</b>'].concat(horas.map(function (h) {
						var v = f.porHora[h] || 0, a = max ? Math.round(v / max * 55) : 0;
						return v ? '<span style="display:inline-block;min-width:38px;padding:3px 6px;border-radius:6px;background:color-mix(in srgb,var(--accent) ' + (8 + a) + '%,transparent)">' + num(v, 1) + '</span>' : '<span style="color:var(--faint)">·</span>';
					}));
				})) + '<div class="op-nota" style="padding-top:10px">Cuenta los minutos de armado en la hora en que empezó cada marbete. Sirve para escalonar entradas y almuerzos: donde el color es más fuerte hace falta más gente.</div>', 'Mapa de calor') + '</div>' : '');
	}

	// ─── Armadores ───────────────────────────────────────────────────
	function armadores(d) {
		var m = d.medicion;
		return periodo(d, false) + IDG.panel.caja('Cómo rinde cada armador', Op.tabla([['Armador'], ['Marbetes', 'right'], ['Unidades', 'right'], ['Und/h', 'right'], ['Vs. estándar', 'right'], ['Vs. su zona', 'right'], ['Horas/día', 'right'], ['Aprovechamiento', 'right'], ['Rinde mejor en'], ['']],
			m.armadores.map(function (a) {
				var abierto = !!ui.abiertos['a' + a.id], fams = Object.keys(a.porFamilia);
				var fila = ['<b>' + esc(a.nombre) + '</b>', a.marbetes, IDG.n(a.unidades), num(a.undHora, 1), chipPct(a.rendimiento), chipPct(a.vsZona), num(a.horasDia, 1),
					chipPct(a.aprovechamiento), a.mejorFamilia ? '<span class="mono">' + esc(a.mejorFamilia) + '</span>' : '—', Op.boton(abierto ? 'Ocultar' : 'Por zona', 'arm', { id: a.id })];
				if (abierto) {
					fila.detalle = '<div style="padding:10px 16px">' + Op.tabla([['Zona'], ['Marbetes', 'right'], ['Unidades', 'right'], ['Horas', 'right'], ['Und/h', 'right'], ['Vs. estándar', 'right'], ['Vs. zona', 'right']],
						fams.map(function (k) { var y = a.porFamilia[k]; return ['<b class="mono">' + esc(k) + '</b>', y.marbetes, IDG.n(y.unidades), num(y.horas, 1), num(y.undHora, 1), chipPct(y.rendimiento), chipPct(y.vsZona)]; })) + '</div>';
				}
				return fila;
			}), 'No hay marbetes terminados en el periodo.') +
			'<div class="op-nota" style="padding-top:10px">Vs. estándar = tiempo esperado ÷ tiempo real (100 % = al ritmo configurado). Vs. su zona = sus und/h frente a las de todos en la misma zona: sirve aunque la zona no tenga ritmo configurado. ' +
			'Aprovechamiento = horas armando por día ÷ horas efectivas del turno (' + num(m.horasPorPersona, 1) + ' h). Con esto se reparte la gente en la pestaña Hoy.</div>', 'El que mejor rinde primero');
	}

	// ─── Comparar ────────────────────────────────────────────────────
	function comparar(d) {
		var c = d.comparacion, t = c.total;
		function k(lbl, x, dec, mas) { return [lbl, num(x.a, dec) + ' <span class="u">antes ' + num(x.b, dec) + '</span><div style="font-size:12px;margin-top:4px">' + delta(x.cambio, mas) + '</div>']; }
		function par(x, dec, mas) { return [num(x.a, dec), num(x.b, dec), delta(x.cambio, mas)]; }
		return periodo(d, true) + Op.kpis([
			k('Und/h de la bodega', t.undHora, 1, true), k('Rendimiento %', t.rendimiento, 0, true), k('Horas de armado por día', t.horasDia, 1),
			k('Personas por día', t.personasDia, 1), k('Marbetes', t.marbetes, 0), k('Unidades', t.unidades, 0),
		]) +
			IDG.panel.caja('Zonas', Op.tabla([['Zona'], ['Und/h', 'right'], ['Antes', 'right'], ['Cambio', 'right'], ['Rend. %', 'right'], ['Antes', 'right'], ['Cambio', 'right'], ['Personas/día', 'right'], ['Antes', 'right'], ['Cambio', 'right']],
				c.familias.map(function (f) { return ['<b class="mono">' + esc(f.code) + '</b>'].concat(par(f.undHora, 1, true), par(f.rendimiento, 0, true), par(f.personasDia, 1)); }), 'Sin datos en los dos periodos.')) +
			'<div style="margin-top:14px">' + IDG.panel.caja('Armadores', Op.tabla([['Armador'], ['Und/h', 'right'], ['Antes', 'right'], ['Cambio', 'right'], ['Vs. zona %', 'right'], ['Antes', 'right'], ['Cambio', 'right'], ['Marbetes', 'right'], ['Antes', 'right'], ['Cambio', 'right']],
				c.armadores.map(function (a) { return ['<b>' + esc(a.nombre || ('#' + a.id)) + '</b>'].concat(par(a.undHora, 1, true), par(a.vsZona, 0, true), par(a.marbetes, 0)); }), 'Sin datos en los dos periodos.') +
			'<div class="op-nota" style="padding-top:10px">Verde: mejoró; rojo: empeoró (en und/h y rendimiento, más es mejor). Cambia una cosa a la vez (ritmo, gente por zona, orden de la cola) y compara la semana siguiente con la anterior: así se llega poco a poco al máximo.</div>') + '</div>';
	}

	function pintar(d) {
		var t = Op.ui.tab || 'hoy';
		return Op.cabeza('Planeación de capacidad', 'Turno ' + d.turno.inicio + ' – ' + d.turno.fin + ' · carga pendiente, zonas y armadores', '<a class="btn sm" href="' + IDG.panel.cfg.rutas.modulo + '/usuarios">Asignar gente en Usuarios</a>') +
			Op.tabs([['hoy', 'Hoy: gente y ruta', d.sugerencia.movimientos || ''], ['zonas', 'Zonas'], ['armadores', 'Armadores'], ['comparar', 'Comparar fechas']]) +
			(t === 'zonas' ? zonas(d) : t === 'armadores' ? armadores(d) : t === 'comparar' ? comparar(d) : hoy(d));
	}

	Op.iniciar(ruta, pintar, {
		ruta: function (x) { ui.abiertos['r' + x.id] = !ui.abiertos['r' + x.id]; Op.pintar(); },
		arm: function (x) { ui.abiertos['a' + x.id] = !ui.abiertos['a' + x.id]; Op.pintar(); },
		periodo: function (v) { ui.periodo = { desde: v.desde, hasta: v.hasta, cdesde: v.cdesde, chasta: v.chasta }; Op.recargar(); },
		preset: function (x) {
			var n = +x.p;
			ui.periodo = n === 1 ? { desde: dia(0), hasta: dia(0), cdesde: dia(1), chasta: dia(1) } : { desde: dia(n - 1), hasta: dia(0), cdesde: dia(2 * n - 1), chasta: dia(n) };
			Op.recargar();
		},
		aplicar: function () {
			var s = Op.datos.sugerencia, asig = {};
			s.asignaciones.forEach(function (a) { if (a.cambia && a.famId) asig[a.id] = a.famId; });
			IDG.confirmar('¿Aplicar la asignación?', s.movimientos + ' armador(es) cambian de zona. A cada uno le llega el aviso al celular; quien está armando termina su marbete y sigue en la zona nueva.', 'Aplicar').then(function (ok) {
				if (ok) Op.accion('planeacion/aplicar', { asignaciones: asig });
			});
		},
		ritmos: function () {
			var r = {};
			ajustables(Op.datos.medicion).forEach(function (f) { r[f.famId] = f.ritmoSugerido; });
			IDG.confirmar('¿Usar el ritmo medido?', 'Se cambia el ritmo (und/h) de ' + Object.keys(r).length + ' zona(s) al medido. Con eso se recalculan el tiempo esperado, la planeación y la ruta.', 'Usar').then(function (ok) {
				if (ok) Op.accion('configuracion/ritmos', { ritmos: r });
			});
		},
	});
})();
