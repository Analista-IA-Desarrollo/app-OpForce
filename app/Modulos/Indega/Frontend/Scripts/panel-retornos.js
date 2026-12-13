/*
 * INDEGA nativo · Devoluciones y envases (piezas 9 y 10): lo que vuelve en el camión (por cliente, SKU, cantidad
 * y motivo; el supervisor lo clasifica y se reporta al cliente / SAP) y el saldo de envases retornables por
 * ruta y cliente (salió − volvió). Al registrar entra al inventario (DEVOLUCION); al clasificar, lo apto vuelve a su familia y lo demás va a AVERIAS.
 */
(function () {
	'use strict';
	var IDG = window.IDG, Op = IDG.Op, esc = IDG.esc, P = IDG.panel;
	var ui = { lineas: 1, sel: {} };

	/** Camiones de regreso: al elegirlo (o escribir su placa) se llenan ruta y cliente con lo de su viaje (cita y manifiesto). */
	function opRegresos(d) {
		return [['', '— Camión que volvió —']].concat(d.regresos.map(function (r) { return [r.id, r.etiqueta + (r.placa ? ' · ' + r.placa : '') + (r.manifiesto ? ' · manif. ' + r.manifiesto : '') + ' · ' + IDG.hora(r.regresoAt)]; }));
	}
	function regresoDe(id) { return (Op.datos.regresos || []).find(function (x) { return String(x.id) === String(id); }) || null; }
	function datalists(d) {
		var clientes = {};
		d.regresos.forEach(function (r) { (r.clientes || []).forEach(function (c) { clientes[c] = 1; }); });
		return '<datalist id="op-placas-regreso">' + d.regresos.filter(function (r) { return r.placa; }).map(function (r) { return '<option value="' + esc(r.placa) + '">' + esc(r.etiqueta) + '</option>'; }).join('') + '</datalist>' +
			'<datalist id="op-clientes-regreso">' + Object.keys(clientes).map(function (c) { return '<option value="' + esc(c) + '">'; }).join('') + '</datalist>';
	}
	function llenarRegreso(form, r, rutaEnvases) {
		if (!form) return;
		Op.autollenar(form, { ruta: [r ? (rutaEnvases && r.rutaEnvases) || r.ruta : '', r && r.ruta ? 'de la cita' : null], cliente: [r ? r.cliente : '', r && r.cliente ? 'del manifiesto' : null] });
	}
	/** Placa escrita (como sea) → el camión de regreso con esa placa. */
	function porPlaca(input) {
		var pl = IDG.placa(input.value), r = pl ? (Op.datos.regresos || []).find(function (x) { return IDG.placa(x.placa) === pl; }) : null, sel = input.form.querySelector('[name="cita"]');
		if (r && sel) { sel.value = r.id; llenarRegreso(input.form, r, input.form.dataset.opForm === 'envase'); }
	}

	function devoluciones(d) {
		var mot = d.motivos, cls = d.clases;
		var lineas = '';
		for (var i = 0; i < ui.lineas; i++) {
			lineas += '<div class="op-form" style="padding:0 16px 8px">' + Op.campo('SKU', 'sku' + i, 'text', '') + Op.campo('Descripción (opcional)', 'descripcion' + i, 'text', '') + Op.campo('Cantidad', 'cantidad' + i, 'number', '', ' min="1"') +
				Op.select('Motivo', 'motivo' + i, Object.keys(mot).map(function (k) { return [k, mot[k]]; }), 'rechazo') + Op.campo('Marbete (si es error de despacho)', 'marbete' + i, 'text', '') +
				(ui.lineas > 1 ? '<div data-op style="align-self:end">' + Op.boton('✕ Quitar línea', 'quitar-linea', { i: i }) + '</div>' : '') + '</div>';
		}
		var form = datalists(d) + '<form data-op-form="registrar"><div class="op-form">' + Op.select('Regreso de', 'cita', opRegresos(d), '', ' data-op-cambio="regreso"') +
			Op.campo('o su placa', 'placa', 'text', '', ' maxlength="12" list="op-placas-regreso" autocomplete="off" data-op-cambio="regreso-placa" style="text-transform:uppercase"') +
			Op.campo('Ruta', 'ruta', 'text', '') + Op.campo('Cliente', 'cliente', 'text', '', ' list="op-clientes-regreso"') + '</div>' +
			'<div class="op-nota" style="padding-top:0">Elige el camión o escribe su placa: la ruta, el cliente (si su manifiesto tenía uno solo), el camión y el manifiesto se toman de su viaje. Lo marcado se puede corregir.</div>' + lineas +
			'<div style="padding:0 16px 16px;display:flex;gap:8px" data-op>' + Op.boton('+ Otra línea', 'mas-linea') + '<button class="btn primary" type="submit">Registrar devolución</button></div></form>';
		var pend = d.devoluciones.filter(function (x) { return x.clasificacion && !x.reportadoAt; });
		return '<div class="op-stack">' + Op.kpis([['Líneas (30 días)', d.devoluciones.length], ['Por clasificar', d.porClasificar, d.porClasificar ? 'var(--s-active)' : null], ['Por reportar', d.porReportar], ['% por error de bodega', d.pctErrorBodega + ' %', d.pctErrorBodega ? 'var(--s-inc)' : 'var(--s-done)']]) +
			P.caja('Registrar lo que volvió', form, 'Error de despacho: se liga al marbete y a su armador (cuenta en su calidad)') +
			'<div class="op-grid2">' + [['Por motivo', d.porMotivo.map(function (x) { return Object.assign({}, x, { clave: mot[x.clave] || x.clave }); })], ['Por ruta', d.porRuta], ['Por cliente', d.porCliente]].map(function (g) {
				return P.caja(g[0], Op.tabla([[g[0].replace('Por ', '')], ['Líneas', 'right'], ['Unidades', 'right']], g[1].slice(0, 8).map(function (x) { return [esc(x.clave), x.lineas, IDG.n(x.unidades)]; })));
			}).join('') + '</div>' +
			P.caja('Devoluciones', Op.tabla([[''], ['Fecha'], ['Ruta / cliente'], ['SKU'], ['Cant.', 'right'], ['Motivo'], ['Marbete / armador'], ['Clasificación'], ['Reporte']], d.devoluciones.map(function (x) {
				return [x.clasificacion && !x.reportadoAt ? '<input type="checkbox" data-sel="' + x.id + '"' + (ui.sel[x.id] ? ' checked' : '') + '>' : '', Op.fecha(x.fecha), esc(x.ruta || '—') + '<div style="font-size:11.5px;color:var(--faint)">' + esc(x.cliente || '') + '</div>',
					'<span class="mono">' + esc(x.sku) + '</span><div style="font-size:11.5px;color:var(--faint)">' + esc(x.descripcion || '') + '</div>', x.cantidad, Op.chip(x.motivoTexto, x.motivo === 'error_despacho' ? 'var(--s-inc)' : 'var(--s-paused)'),
					x.marbete ? '<span class="mono">' + esc(x.marbete) + '</span> · ' + esc(x.armador || '') : '—',
					'<span data-op><select data-clasificar="' + x.id + '" style="padding:5px 8px;border-radius:8px;border:1px solid var(--line2);background:var(--panel2);color:var(--tx)"><option value="">Sin clasificar</option>' + Object.keys(cls).map(function (k) { return '<option value="' + k + '"' + (x.clasificacion === k ? ' selected' : '') + '>' + esc(cls[k]) + '</option>'; }).join('') + '</select></span>',
					x.reportadoAt ? '✓ ' + Op.fecha(x.reportadoAt) : '—'];
			}), 'Sin devoluciones en el periodo.') + '<div class="op-nota" style="padding:10px 16px 0">Inventario: lo devuelto entra a la ubicación <b>DEVOLUCION</b>. Al clasificarlo, lo <b>apto</b> vuelve a la ubicación de su familia y queda disponible para salir otra vez; lo dañado, vencido o para destrucción pasa a <b>AVERIAS</b>.</div>' + (pend.length ? '<div style="padding:12px 16px" data-op>' + Op.boton('Marcar seleccionadas como reportadas al cliente / SAP', 'reportar', {}, 'primary') + '</div>' : ''), 'Últimos 30 días') + '</div>';
	}

	function envases(d) {
		var tipos = d.envaseTipos, alertas = d.saldos.filter(function (s) { return s.alerta; }).length;
		var tot = d.saldos.reduce(function (a, s) { a.s += s.salio; a.v += s.volvio; a.q += s.saldo; return a; }, { s: 0, v: 0, q: 0 });
		return datalists(d) + '<div class="op-stack">' + Op.kpis([['Salieron (90 días)', IDG.n(tot.s)], ['Volvieron', IDG.n(tot.v)], ['Tasa de retorno', tot.s ? Math.round(tot.v / tot.s * 100) + ' %' : '—'], ['Saldo pendiente', IDG.n(tot.q), tot.q > 0 ? 'var(--s-active)' : null], ['Rutas/clientes con saldo alto', alertas, alertas ? 'var(--s-inc)' : null]]) +
			P.caja('Registrar movimiento', '<form data-op-form="envase" class="op-form">' + Op.select('Movimiento', 'movimiento', [['retorno', 'Volvieron (retorno)'], ['salida', 'Salieron'], ['ajuste', 'Ajuste (+ / −)']], 'retorno') +
				Op.select('Envase', 'envase', tipos.map(function (t) { return [t.id, t.nombre]; }), '') + Op.campo('Cantidad', 'cantidad', 'number', '') +
				Op.select('Camión que volvió', 'cita', opRegresos(d), '', ' data-op-cambio="regreso"') + Op.campo('o su placa', 'placa', 'text', '', ' maxlength="12" list="op-placas-regreso" autocomplete="off" data-op-cambio="regreso-placa" style="text-transform:uppercase"') +
				Op.campo('Ruta', 'ruta', 'text', '') + Op.campo('Cliente', 'cliente', 'text', '', ' list="op-clientes-regreso"') + Op.campo('Nota', 'nota', 'text', '') +
				'<div data-op><button class="btn primary" type="submit">Registrar</button></div></form><div class="op-nota">Las salidas se registran solas con el manifiesto; los retornos los cuenta el patinador al descargar. Con el camión (o su placa), el retorno va a la misma ruta y cliente con que salieron sus envases. Ajuste: conciliación con el área comercial (positivo suma al saldo, negativo lo baja).</div>') +
			P.caja('Saldo por ruta y cliente', Op.tabla([['Ruta'], ['Cliente'], ['Envase'], ['Salió', 'right'], ['Volvió', 'right'], ['Ajuste', 'right'], ['Saldo', 'right'], ['Retorno', 'right']], d.saldos.map(function (s) {
				return [esc(s.ruta || '—'), esc(s.cliente || '—'), esc(s.envaseNombre), IDG.n(s.salio), IDG.n(s.volvio), s.ajuste, '<b style="color:' + (s.alerta ? 'var(--s-inc)' : s.saldo > 0 ? 'var(--s-active)' : 'inherit') + '">' + IDG.n(s.saldo) + '</b>', s.tasaRetorno === null ? '—' : s.tasaRetorno + ' %'];
			}), 'Sin movimientos de envases.'), 'Saldo = salió − volvió ± ajuste') +
			P.caja('Movimientos', Op.tabla([['Fecha'], ['Movimiento'], ['Envase'], ['Cant.', 'right'], ['Ruta'], ['Cliente'], ['Por']], d.movimientos.map(function (m) {
				return [Op.fecha(m.fecha), m.movimiento + (m.manifiesto ? ' · manif.' : ''), esc(m.envaseNombre), m.cantidad, esc(m.ruta || '—'), esc(m.cliente || '—'), esc(m.por || '—')];
			}))) + '</div>';
	}

	function pintar(d) {
		return Op.cabeza('Devoluciones y envases', 'Lo que vuelve en el camión') + Op.tabs([['devoluciones', 'Devoluciones', d.porClasificar || ''], ['envases', 'Envases retornables', d.saldos.filter(function (s) { return s.alerta; }).length || '']]) +
			(Op.ui.tab === 'envases' ? envases(d) : devoluciones(d));
	}

	P.raiz.addEventListener('change', function (ev) {
		var el = ev.target;
		if (el.matches('[data-clasificar]') && el.value) Op.accion('retornos/devoluciones/' + el.dataset.clasificar + '/clasificar', { clasificacion: el.value });
		if (el.matches('[data-sel]')) ui.sel[el.dataset.sel] = el.checked;
	});
	Op.iniciar('retornos', pintar, {
		regreso: function (sel) { llenarRegreso(sel.form, regresoDe(sel.value), sel.form.dataset.opForm === 'envase'); },
		'regreso-placa': porPlaca,
		'mas-linea': function () { ui.lineas++; Op.pintar(); },
		// Quita la línea i y corre las de abajo una posición (lo escrito se conserva).
		'quitar-linea': function (ds) {
			var quitar = +ds.i, campos = ['sku', 'descripcion', 'cantidad', 'motivo', 'marbete'], filas = [];
			for (var i = 0; i < ui.lineas; i++) {
				var fila = {};
				campos.forEach(function (c) { var x = IDG.$('[data-keep="' + c + i + '"]', P.vista); fila[c] = x ? x.value : ''; });
				filas.push(fila);
			}
			filas.splice(quitar, 1);
			ui.lineas = Math.max(1, filas.length);
			Op.pintar();
			filas.forEach(function (fila, i) { campos.forEach(function (c) { var x = IDG.$('[data-keep="' + c + i + '"]', P.vista); if (x) x.value = fila[c]; }); });
		},
		registrar: function (f) {
			var lineas = [];
			for (var i = 0; i < ui.lineas; i++) if (f['sku' + i] && f['cantidad' + i]) lineas.push({ sku: f['sku' + i], descripcion: f['descripcion' + i], cantidad: +f['cantidad' + i], motivo: f['motivo' + i], marbete: f['marbete' + i] });
			if (!lineas.length) { IDG.toast('Agrega al menos un SKU con cantidad.', 'warn'); return; }
			var r = f.cita ? Op.datos.regresos.find(function (x) { return String(x.id) === String(f.cita); }) : null;
			Op.accion('retornos/devoluciones', { cita: f.cita ? +f.cita : null, placa: f.placa || null, ruta: f.ruta || (r && r.ruta) || null, camion: r ? r.camion : null, cliente: f.cliente, lineas: lineas })
				.then(function () { ui.lineas = 1; IDG.$$('[data-keep]', P.vista).forEach(function (x) { if (x.tagName === 'INPUT') x.value = ''; }); }).catch(function () { /* */ });
		},
		reportar: function () { var ids = Object.keys(ui.sel).filter(function (k) { return ui.sel[k]; }).map(Number); if (!ids.length) { IDG.toast('Marca las devoluciones a reportar.', 'warn'); return; } Op.accion('retornos/devoluciones/reportar', { ids: ids }).then(function () { ui.sel = {}; }); },
		envase: function (f) { Op.accion('retornos/envases', f).then(function () { var c = IDG.$('[data-keep="cantidad"]', P.vista); if (c) c.value = ''; }).catch(function () { /* */ }); },
	});
})();
