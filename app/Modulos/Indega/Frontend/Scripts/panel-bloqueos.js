/*
 * INDEGA nativo · Bloqueos (pieza 5): detener un SKU, un marbete o un camión por calidad, retiro o problema
 * comercial. Lo bloqueado sale de la cola; si alguien lo arma queda en pausa y le llega el aviso; al
 * desbloquear vuelve a su lugar. Bloquear exige el permiso «indega-bloquear».
 */
(function () {
	'use strict';
	var IDG = window.IDG, Op = IDG.Op, esc = IDG.esc, P = IDG.panel;
	var ui = { tipo: 'sku' };
	var TIPO = { sku: 'SKU', marbete: 'Marbete', camion: 'Camión' };

	function pintar(d) {
		var cats = d.categorias, activos = d.bloqueos.filter(function (b) { return !b.hasta; });
		var valor = ui.tipo === 'sku' ? Op.campo('SKU (código SAP)', 'valor', 'text', '', ' required')
			: ui.tipo === 'marbete' ? Op.select('Marbete del turno', 'valor', [['', '—']].concat((P.estado.marbetes || []).filter(function (m) { return m.status === 'pending' || m.status === 'active'; }).map(function (m) { return [m.id, m.code + ' · ' + (m.zonaCode || '') + (m.armadorName ? ' · ' + m.armadorName : '')]; })), '')
				: Op.select('Camión', 'valor', [['', '—']].concat(d.camiones.map(function (c) { return [c.clave, c.etiqueta]; })), '');
		var form = !d.puedeBloquear ? '<div class="op-nota" style="padding:16px">Para bloquear necesitas el permiso «INDEGA: bloquear y desbloquear» (administración o calidad).</div>'
			: '<form data-op-form="bloquear" class="op-form">' + Op.select('Qué bloquear', 'tipo', [['sku', 'Un SKU (todos los marbetes que lo traen)'], ['marbete', 'Un marbete'], ['camion', 'Un camión (no puede salir)']], ui.tipo, ' data-op-tipo') +
				valor + Op.select('Motivo', 'categoria', Object.keys(cats).map(function (k) { return [k, cats[k]]; }), 'calidad') + Op.campo('Detalle (obligatorio)', 'motivo', 'text', '', ' required maxlength="300"') +
				'<div><button class="btn primary" type="submit">Bloquear</button></div></form>';
		return Op.cabeza('Bloqueos', 'Lo bloqueado no entra a la cola, no se arma y el camión no sale') +
			Op.kpis([['Bloqueos activos', activos.length, activos.length ? 'var(--s-inc)' : 'var(--s-done)'], ['Marbetes detenidos', activos.reduce(function (s, b) { return s + (b.afectados || 0); }, 0)]]) +
			'<div class="op-stack">' + P.caja('Nuevo bloqueo', form, 'Queda en la bitácora con quién y por qué') +
			P.caja('Bloqueos', Op.tabla([['Qué'], ['Motivo'], ['Desde'], ['Por'], ['Detiene', 'right'], ['Estado'], ['']], d.bloqueos.map(function (b) {
				return ['<b>' + esc(TIPO[b.tipo]) + '</b> ' + esc(b.descripcion.replace(/^el (SKU |marbete |)/, '')), Op.chip(cats[b.categoria] || b.categoria, 'var(--s-paused)') + ' ' + esc(b.motivo), Op.fecha(b.desde), esc(b.por || '—'),
					b.hasta ? '—' : (b.afectados + ' marbete(s)'), b.hasta ? Op.chip('levantado ' + Op.fecha(b.hasta), 'var(--faint)') + (b.notaLevante ? '<div style="font-size:11px;color:var(--faint)">' + esc(b.notaLevante) + '</div>' : '') : Op.chip('ACTIVO', 'var(--s-inc)'),
					!b.hasta && d.puedeBloquear ? Op.boton('Desbloquear', 'levantar', { id: b.id }, 'primary') : ''];
			}), 'No hay bloqueos.')) + '</div>';
	}

	P.raiz.addEventListener('change', function (ev) { if (ev.target.matches('[data-op-tipo]')) { ui.tipo = ev.target.value; Op.pintar(); } });
	Op.iniciar('bloqueos', pintar, {
		bloquear: function (f) {
			if (!f.valor) { IDG.toast('Elige qué bloquear.', 'warn'); return; }
			var et = null;
			if (f.tipo === 'marbete') { var m = (P.estado.marbetes || []).find(function (x) { return String(x.id) === String(f.valor); }); et = m ? m.code : null; }
			if (f.tipo === 'camion') { var c = Op.datos.camiones.find(function (x) { return x.clave === f.valor; }); et = c ? c.etiqueta : null; }
			IDG.confirmar('¿Bloquear?', 'Sale de la cola ya mismo; si alguien lo está armando queda en pausa y le llega el aviso.', 'Bloquear').then(function (ok) {
				if (ok) Op.accion('bloqueos', Object.assign({}, f, { etiqueta: et })).then(function () { IDG.$$('[data-keep="motivo"],[data-keep="valor"]', P.vista).forEach(function (x) { x.value = ''; }); }).catch(function () { /* */ });
			});
		},
		levantar: function (ds) { var n = window.prompt('Nota del desbloqueo (opcional)', ''); if (n === null) return; Op.accion('bloqueos/' + ds.id + '/levantar', { nota: n }); },
	});
})();
