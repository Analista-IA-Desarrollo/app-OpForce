/*
 * INDEGA nativo · Equipos de la bodega: montacargas, patinadores y baterías; quién usa qué en el turno, horas de
 * uso y fallas. El equipo es la ficha de Mantenimiento (un solo maestro): al agregarlo aquí se busca allá por la
 * placa y, si no está, se registra allá con el plan de su tipo. Nombre, tipo y plan se cambian en Mantenimiento.
 */
(function () {
	'use strict';
	var IDG = window.IDG, Op = IDG.Op, esc = IDG.esc, P = IDG.panel;
	function pintar(d) {
		var tipos = [['', 'Ya está en Mantenimiento']].concat(Object.keys(d.tipos).map(function (k) { return [k, d.tipos[k]]; }));
		var pers = d.personal.map(function (p) { return [p.id, p.name + ' (' + (p.rol || 'armador') + ')']; });
		var enUso = d.equipos.filter(function (e) { return e.uso; }).length, noDisp = d.equipos.filter(function (e) { return e.mantenimiento && !e.mantenimiento.disponible; }).length;
		return Op.cabeza('Equipos', 'Quién usa qué en el turno · el mantenimiento sigue en el módulo Mantenimiento') +
			Op.kpis([['Equipos', d.equipos.length], ['En uso ahora', enUso], ['En mantenimiento / fuera de servicio', noDisp, noDisp ? 'var(--s-inc)' : null], ['Fallas (30 días)', d.equipos.reduce(function (s, e) { return s + e.fallas30d; }, 0)]]) +
			'<div class="op-stack">' + P.caja('Agregar equipo a la bodega', '<form data-op-form="guardar" class="op-form">' + Op.campo('Placa o número interno', 'codigo', 'text', '', ' required maxlength="40"') +
				Op.select('Tipo (si es nuevo)', 'tipo', tipos, '') + Op.campo('Nombre (opcional)', 'nombre', 'text', '') +
				'<div style="display:flex;gap:8px" data-op><button class="btn primary" type="submit">Agregar</button></div></form>' +
				'<div class="op-nota">Los equipos son los de <b>Mantenimiento</b>: si la placa ya está allá, se trae; si no, se registra allá con el plan de su tipo y aparece en Administrativa › Mantenimiento › Equipos. Nombre, tipo y plan se cambian allá. Un equipo EN MANTENIMIENTO o FUERA DE SERVICIO no se puede asignar, el horómetro de la entrega llega como lectura y una falla abre la OT correctiva. Celulares y escáneres van en el Inventario TI.</div>') +
			P.caja('Equipos de la bodega', Op.tabla([['Equipo'], ['Tipo'], ['Mantenimiento'], ['Ahora'], ['Horas 30 d', 'right'], ['Fallas', 'right'], ['']], d.equipos.map(function (e) {
				var m = e.mantenimiento;
				return ['<b class="mono">' + esc(e.codigo) + '</b>' + (m ? ' <a href="' + esc(m.url) + '" title="Hoja de vida en Mantenimiento">' + esc(m.codigo) + '</a><div style="font-size:11.5px;color:var(--mut)">' + esc(m.nombre || '') + '</div>' : '') + (e.activo ? '' : ' ' + Op.chip('retirado', 'var(--faint)')), esc(e.tipoTexto),
					m ? Op.chip(m.estado, m.disponible ? 'var(--s-done)' : 'var(--s-inc)') + (m.proximo ? '<div style="font-size:11px;color:var(--s-active)">' + esc(m.proximo) + '</div>' : '') : '<span style="color:var(--s-inc);font-size:11.5px">no está en Mantenimiento</span>',
					e.uso ? '<b>' + esc(e.uso.persona || '—') + '</b> desde ' + IDG.hora(e.uso.inicio) + (e.uso.falla ? '<div style="font-size:11px;color:var(--s-inc)">⚠ ' + esc(e.uso.falla) + '</div>' : '') : (e.disponible ? Op.chip('libre', 'var(--s-done)') : '—'),
					e.horas30d, e.fallas30d,
					'<span data-op style="display:flex;gap:6px;flex-wrap:wrap">' + (e.uso ? Op.boton('Entregar', 'entregar', { uso: e.uso.id }, 'primary') : e.disponible ? '<select data-asignar="' + e.id + '" style="padding:5px 8px;border-radius:8px;border:1px solid var(--line2);background:var(--panel2);color:var(--tx)"><option value="">Asignar a…</option>' + pers.map(function (p) { return '<option value="' + p[0] + '">' + esc(p[1]) + '</option>'; }).join('') + '</select>' : '') +
					Op.boton('Falla', 'falla', { id: e.id }) + (e.uso ? '' : Op.boton(e.activo ? 'Retirar' : 'Activar', 'activar', { id: e.id, activo: e.activo ? 0 : 1 })) + '</span>'];
			}), 'Agregue los montacargas, patinadores y baterías de la bodega.')) +
			P.caja('Usos recientes', Op.tabla([['Equipo'], ['Persona'], ['Desde'], ['Hasta'], ['Horas', 'right'], ['Falla'], ['OT']], d.usos.map(function (u) {
				return ['<span class="mono">' + esc(u.equipo) + '</span>', esc(u.persona || '—'), Op.fecha(u.inicio), u.fin ? Op.fecha(u.fin) : 'en uso', u.horas === null ? '—' : u.horas, esc(u.falla || '—'), u.ot ? '#' + u.ot : '—'];
			}))) + '</div>';
	}

	P.raiz.addEventListener('change', function (ev) {
		var el = ev.target;
		if (!el.matches('[data-asignar]') || !el.value) return;
		var e = Op.datos.equipos.find(function (x) { return x.id === +el.dataset.asignar; });
		var h = e && e.tipo !== 'bateria' ? window.prompt('Horómetro al recibirlo (opcional)', e.mantenimiento && e.mantenimiento.lectura !== null ? e.mantenimiento.lectura : '') : '';
		if (h === null) { el.value = ''; return; }
		Op.accion('equipos/' + el.dataset.asignar + '/asignar', { persona: +el.value, horometro: h === '' ? null : +h }).catch(function () { el.value = ''; });
	});
	Op.iniciar('equipos', pintar, {
		guardar: function (f) { Op.accion('equipos', f).catch(function () { /* */ }); },
		activar: function (ds) { Op.accion('equipos/' + ds.id, { activo: ds.activo === '1' }, 'PUT').catch(function () { /* */ }); },
		entregar: function (ds) { var h = window.prompt('Horómetro al entregarlo (opcional)', ''); if (h === null) return; Op.accion('equipos/usos/' + ds.uso + '/entregar', { horometro: h === '' ? null : +h }); },
		falla: function (ds) {
			var t = window.prompt('¿Qué falla tiene?'); if (!t) return;
			IDG.confirmar('¿El equipo queda parado?', 'Si es grave, Mantenimiento lo marca FUERA DE SERVICIO y la OT sale con prioridad ALTA.', 'Sí, es grave').then(function (grave) { Op.accion('equipos/' + ds.id + '/falla', { descripcion: t, grave: grave }); });
		},
	});
})();
