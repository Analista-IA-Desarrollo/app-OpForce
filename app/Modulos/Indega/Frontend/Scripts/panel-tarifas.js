/*
 * INDEGA nativo · Tarifas de bodega (pieza 11): valor de cada servicio por cliente de OpForce (con vigencia) y conteo
 * de servicios del periodo. La prefactura se hace en Administrativa › Facturación › Lotes de prefactura: allí entran
 * estos servicios, día por día con la tarifa vigente, junto con los apuntamientos del cliente.
 */
(function () {
	'use strict';
	var IDG = window.IDG, Op = IDG.Op, esc = IDG.esc, P = IDG.panel;
	var ui = { desde: null, hasta: null, editar: null };

	function formulario(d) {
		var serv = Object.keys(d.servicios).map(function (k) { return [k, d.servicios[k]]; });
		var ed = ui.editar ? d.tarifas.find(function (t) { return t.id === ui.editar; }) : null;
		return P.caja(ed ? 'Editar tarifa' : 'Nueva tarifa', '<form data-op-form="tarifa" class="op-form">' +
			Op.select('Cliente de OpForce', 'clienteId', [['', '— elegir —']].concat(d.clientes.map(function (c) { return [c.id, c.nombre]; })), ed ? ed.clienteId : '') +
			Op.select('Servicio', 'servicio', serv, ed ? ed.servicio : 'caja') +
			Op.campo('Valor por unidad', 'valor', 'number', ed ? ed.valor : '', ' min="0" step="0.01" required') +
			Op.campo('Desde', 'desde', 'date', ed ? ed.desde : new Date().toISOString().slice(0, 10), ' required') +
			Op.campo('Hasta (vacío = vigente)', 'hasta', 'date', ed ? ed.hasta : '') + Op.campo('Nota', 'nota', 'text', ed ? ed.nota : '') +
			'<div style="display:flex;gap:8px"><button class="btn primary" type="submit">Guardar</button>' + (ed ? Op.boton('Cancelar', 'no-editar') : '') + '</div></form>',
			'Caja movida, pallet armado, kit, cargue de camión, hora extra');
	}

	function lista(d) {
		return P.caja('Tarifas', Op.tabla([['Cliente'], ['Servicio'], ['Valor', 'right'], ['Vigencia'], ['']], d.tarifas.map(function (t) {
			return [esc(t.cliente) + (t.clienteId ? '' : ' ' + Op.chip('sin cliente de OpForce: no se cobra', 'var(--s-inc)')), esc(t.servicioTexto), Op.dinero(t.valor),
				esc(t.desde) + ' → ' + esc(t.hasta || 'sin fin') + (t.vigente ? ' ' + Op.chip('vigente', 'var(--s-done)') : ''),
				Op.boton('Editar', 'editar', { id: t.id }) + Op.boton('Eliminar', 'eliminar', { id: t.id })];
		}), 'Sin tarifas.'));
	}

	function conteo(d) {
		var c = d.conteo;
		return P.caja('Servicios del periodo', '<form class="op-form" onsubmit="return false">' + Op.campo('Desde', 'desde', 'date', c.desde) + Op.campo('Hasta', 'hasta', 'date', c.hasta) +
			'<div>' + Op.boton('Ver conteo', 'contar') + '</div></form>' +
			Op.kpis(Object.keys(d.servicios).map(function (k) { return [d.servicios[k], IDG.n(c.totales[k])]; })), 'Lo que hizo la bodega, contado con los datos de Indega');
	}

	function aviso() {
		return '<div style="padding:12px 16px;border-left:4px solid var(--accent);border-radius:8px;background:rgba(127,127,127,.08)">' +
			'<b>¿Dónde se factura?</b> La prefactura se hace en <b>Administrativa › Facturación › Lotes de prefactura</b>. ' +
			'Al consultar el lote, cada cliente con tarifa trae sus servicios de bodega (día por día, con la tarifa vigente ese día) junto con sus apuntamientos.</div>';
	}

	function pintar(d) {
		return Op.cabeza('Tarifas de bodega', 'Valor de cada servicio por cliente; se cobra en la prefactura de OpForce') +
			'<div class="op-stack">' + aviso() + formulario(d) + lista(d) + conteo(d) + '</div>';
	}

	Op.iniciar(function () { return 'tarifas' + (ui.desde ? '?desde=' + ui.desde + '&hasta=' + ui.hasta : ''); }, pintar, {
		tarifa: function (f) {
			if (!f.clienteId) { IDG.toast('Elige el cliente de OpForce.', 'warn'); return; }
			f.clienteId = +f.clienteId;
			var ed = ui.editar;
			Op.accion(ed ? 'tarifas/' + ed : 'tarifas', f, ed ? 'PUT' : 'POST').then(function () { ui.editar = null; }).catch(function () { /* */ });
		},
		editar: function (ds) { ui.editar = +ds.id; Op.pintar(); },
		'no-editar': function () { ui.editar = null; Op.pintar(); },
		eliminar: function (ds) { IDG.confirmar('¿Eliminar la tarifa?', 'Las prefacturas ya hechas no cambian.', 'Eliminar').then(function (ok) { if (ok) Op.accion('tarifas/' + ds.id, {}, 'DELETE'); }); },
		contar: function () { var d = IDG.$('[data-keep="desde"]', P.vista), h = IDG.$('[data-keep="hasta"]', P.vista); ui.desde = d.value; ui.hasta = h.value; Op.recargar(); },
	});
})();
