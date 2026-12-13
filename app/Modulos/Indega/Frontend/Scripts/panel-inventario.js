/*
 * INDEGA nativo · Inventario WMS fase 1 (port de admin/mod-inventario.tsx y components/inventario/*, ver
 * docs/modulos/indega-inventario.md). Pestañas: Existencias, Kardex, Movimiento, Ubicaciones, Productos y
 * Carga inicial, más Reabastecimiento (mínimo y máximo por posición de picking y tareas de bajar de la reserva)
 * Conteos (conteos cíclicos ciegos: plan del día por ABC, segundo conteo y aprobación del ajuste) y Ubicar lo
 * recibido (putaway: a dónde llevar lo que llegó y la tarea para el montacarguista).
 * El stock solo cambia con un movimiento (traslado, ajuste, bloqueo), cada uno con su clave
 * para que un reintento no lo aplique dos veces. Los ajustes, la carga inicial y los maestros son del
 * administrador (indega-inventario); quien opera traslada y bloquea.
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, Op = IDG.Op, esc = IDG.esc, base = P.cfg.rutas.base;
	var R = null; // resumen: permisos, motivos, tipos, familias
	var ui = { q: '', vista: 'producto', abiertos: {}, k: {}, ubicQ: '', prodQ: '', editUbic: null, nuevaUbic: false, editProd: null,
		previaUbic: null, previaCarga: null, verif: null, clave: null, mov: {}, subiendo: false, movsSku: {},
		reab: { abierta: null, editPunto: null, sug: null, marcadas: {}, cargandoSug: false },
		cont: { abierta: null, rechazo: null, marcadas: {}, tarea: null }, ubic: { abierta: null, tarea: null } };
	var C = { ok: 'var(--s-done)', red: 'var(--s-inc)', warn: 'var(--s-active)', mut: 'var(--faint)' };
	var enc = encodeURIComponent;
	var nuevaClave = function () { return (window.crypto && crypto.randomUUID) ? crypto.randomUUID() : 'k' + Date.now() + Math.random().toString(36).slice(2); };

	function ruta() {
		var t = Op.ui.tab || 'existencias';
		if (t === 'existencias') { ui.movsSku = {}; return 'inventario/existencias?q=' + enc(ui.q); } // al recargar, los movimientos de los abiertos se piden de nuevo
		if (t === 'kardex') return 'inventario/kardex?' + Object.keys(ui.k).filter(function (k) { return ui.k[k]; }).map(function (k) { return k + '=' + enc(ui.k[k]); }).join('&');
		if (t === 'ubicaciones') return 'inventario/ubicaciones?q=' + enc(ui.ubicQ);
		if (t === 'productos') return 'inventario/productos?q=' + enc(ui.prodQ);
		if (t === 'reabasto') return 'inventario/reabasto';
		if (t === 'conteos') return 'inventario/conteos';
		if (t === 'ubicar') return 'inventario/ubicar';
		return 'inventario';
	}

	// ─── Pestañas ────────────────────────────────────────────────────────
	function tabs() {
		var l = [['existencias', 'Existencias'], ['kardex', 'Kardex']];
		if (R.puedeMover) l.push(['movimiento', 'Movimiento']);
		l.push(['ubicar', 'Ubicar lo recibido', R.ubicarPendientes || '']);
		l.push(['reabasto', 'Reabastecimiento', R.reabastoPendientes || '']);
		var cp = R.conteosPendientes || {};
		l.push(['conteos', 'Conteos', (R.puedeAdmin && cp.porAprobar) || cp.porContar || '']);
		l.push(['ubicaciones', 'Ubicaciones'], ['productos', 'Productos']);
		if (R.puedeAdmin) l.push(['carga', 'Carga inicial']);
		return Op.tabs(l);
	}
	var estadoChip = function (e, n) { return n < 0 ? Op.chip('por reponer', C.warn) : e === 'bloqueado' ? Op.chip('bloqueado', C.red) : Op.chip('disponible', C.ok); };
	var neg = function (n, txt) { return n < 0 ? '<b style="color:' + C.warn + '" title="Lo descontaron los marbetes y todavía no hay stock: se compensa al cargar el inventario">' + esc(txt) + '</b>' : esc(txt); };
	var buscador = function (form, valor, ph) {
		return '<form data-op-form="' + form + '" style="display:flex;gap:8px;flex-wrap:wrap;padding:12px 16px"><input name="q" value="' + esc(valor) + '" placeholder="' + esc(ph) + '" style="flex:1;min-width:220px;padding:8px 10px;border-radius:8px;border:1px solid var(--line2);background:var(--panel);color:var(--tx);font:inherit"><button class="btn sm" type="submit">Buscar</button>' +
			(valor ? '<button type="button" class="btn sm" data-op-acc="' + form + '-limpiar">Limpiar</button>' : '') + '</form>';
	};

	function existencias(d) {
		var acc = function (s) {
			return R.puedeMover ? '<span style="white-space:nowrap">' + Op.boton('Trasladar', 'preparar', { tipo: 'traslado', sku: s.sku, desde: s.ubicacion, lote: s.lote || '' }) + ' ' +
				Op.boton(s.estado === 'bloqueado' ? 'Desbloquear' : 'Bloquear', 'preparar', { tipo: s.estado === 'bloqueado' ? 'desbloqueo' : 'bloqueo', sku: s.sku, desde: s.ubicacion, lote: s.lote || '' }) + '</span>' : '';
		};
		var cuerpo;
		if (ui.vista === 'producto') {
			cuerpo = Op.tabla([[''], ['SKU'], ['Descripción'], ['Total', 'right'], ['Disponible', 'right'], ['Bloqueado', 'right'], ['Ubicaciones', 'right']], d.porProducto.map(function (g) {
				var ab = ui.abiertos[g.sku];
				var fila = ['<button class="btn sm" data-op-acc="abrir" data-k="' + esc(g.sku) + '" title="' + (ab ? 'Ocultar' : 'Ver dónde está y sus últimos movimientos') + '" style="min-width:34px' + (ab ? ';background:var(--accent);color:#fff;border-color:var(--accent)' : '') + '">' + (ab ? '▾' : '▸') + '</button>', '<b class="mono">' + esc(g.sku) + '</b>', esc(g.descripcion || '—'),
					'<b>' + neg(g.total, g.totalTexto) + '</b><div style="font-size:11px;color:var(--faint)">' + IDG.n(g.total) + ' und</div>', IDG.n(g.disponible), g.bloqueado ? '<b style="color:' + C.red + '">' + IDG.n(g.bloqueado) + '</b>' : '0', g.saldos.length];
				if (ab) fila.detalle = detalleProducto(g, acc);
				return fila;
			}), ui.q ? 'Nada coincide con «' + ui.q + '».' : 'Sin existencias: carga el inventario inicial o registra una entrada.');
		} else {
			cuerpo = d.porUbicacion.length ? d.porUbicacion.map(function (u) {
				return '<div style="padding:8px 16px 12px;border-bottom:1px solid var(--line)"><div style="display:flex;gap:8px;align-items:center;margin-bottom:6px"><b class="mono" style="font-size:14px">' + esc(u.codigo) + '</b>' + Op.chip(R.tiposUbicacion[u.tipo] || u.tipo, 'var(--accent)') + '<span style="color:var(--faint);font-size:12px">' + IDG.n(u.total) + ' und</span></div>' +
					Op.tabla([['SKU'], ['Descripción'], ['Lote'], ['Vence'], ['Cantidad', 'right'], ['Estado'], ['']], u.saldos.map(function (s) {
						return ['<b class="mono">' + esc(s.sku) + '</b>', esc(s.descripcion || '—'), esc(s.lote || '—'), esc(s.vence || '—'), neg(s.cantidad, s.texto), estadoChip(s.estado, s.cantidad), s.cantidad > 0 ? acc(s) : ''];
					})) + '</div>';
			}).join('') : Op.vacio(ui.q ? 'Nada coincide con «' + ui.q + '».' : 'Sin existencias.');
		}
		return Op.kpis([['Productos', IDG.n(d.productos)], ['Ubicaciones con saldo', IDG.n(d.ubicaciones)], ['Unidades en bodega', IDG.n(d.unidades)],
			['Comprometido sin stock', d.comprometido ? '−' + IDG.n(d.comprometido) : '0', d.comprometido ? C.warn : C.ok, d.comprometido ? ' und' : '']]) +
			(d.comprometido ? '<div class="alert warn" style="margin:0"><div class="ab">Los marbetes de SAP descuentan lo que va a salir. <b>' + IDG.n(d.skusSinStock) + ' SKU</b> quedaron en negativo porque aún no tienen stock cargado: es lo que falta poner, y se compensa solo al cargar el inventario (carga inicial, reporte de SAP, ajuste o devolución apta).</div></div>' : '') +
			P.caja('Existencias', buscador('buscar', ui.q, 'SKU, descripción, EAN o ubicación (también UBI:…)') +
				'<div style="display:flex;gap:6px;padding:0 16px 10px;flex-wrap:wrap" data-op>' + Op.boton(ui.vista === 'producto' ? '● Por producto' : 'Por producto', 'vista', { v: 'producto' }) + Op.boton(ui.vista === 'ubicacion' ? '● Por ubicación' : 'Por ubicación', 'vista', { v: 'ubicacion' }) +
				'<span style="flex:1"></span>' + Op.boton('⬇ Exportar (CSV para Excel)', 'exportar') + '</div>' + cuerpo, 'Unidades; cajas + sueltas según el maestro');
	}

	// ─── Detalle de un producto (fila desplegada en Existencias) ─────────────
	var ENTRA = { carga_inicial: 1, ajuste_entrada: 1, devolucion: 1, reverso_marbete: 1 }, SALE = { ajuste_salida: 1, salida_marbete: 1 };
	function enCajas(n, porCaja) {
		var a = Math.abs(n);
		if (!porCaja || porCaja <= 1) return IDG.n(a) + ' und';
		var cj = Math.floor(a / porCaja), su = a % porCaja;
		return (cj ? cj + ' CJ' : '') + (cj && su ? ' + ' : '') + (su ? su + ' und' : '') + (cj ? ' <span style="color:var(--faint);font-weight:400">(' + IDG.n(a) + ' und)</span>' : '');
	}
	function cargarMovs(sku) {
		ui.movsSku[sku] = 'cargando';
		api('inventario/kardex?sku=' + enc(sku)).then(function (r) { ui.movsSku[sku] = (r.movimientos || []).slice(0, 8); Op.pintar(); })
			.catch(function (e) { ui.movsSku[sku] = { error: e.message }; Op.pintar(); });
	}
	function detalleProducto(g, acc) {
		var falta = g.total < 0, mov = ui.movsSku[g.sku];
		if (mov === undefined) { cargarMovs(g.sku); mov = 'cargando'; }
		var res = falta
			? '<div class="alert warn" style="margin:0 0 12px"><div class="ab"><b>Faltan ' + enCajas(g.total, g.porCaja) + '</b> por poner en bodega. Los marbetes ya descontaron lo que va a salir y todavía no hay stock cargado de este producto; se compensa solo al cargar el inventario.</div></div>'
			: '';
		// Dónde está
		var donde = g.saldos.map(function (s) {
			var col = s.cantidad < 0 ? C.warn : s.estado === 'bloqueado' ? C.red : C.ok;
			return '<div style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--line);border-left:4px solid ' + col + ';border-radius:10px;background:var(--panel)">' +
				'<div style="min-width:0;flex:1"><div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap"><b class="mono" style="font-size:13.5px">' + esc(s.ubicacion) + '</b>' + estadoChip(s.estado, s.cantidad) +
				(R.tiposUbicacion[s.tipoUbicacion] ? '<span style="font-size:11px;color:var(--faint)">' + esc(R.tiposUbicacion[s.tipoUbicacion]) + '</span>' : '') + '</div>' +
				((s.lote || s.vence) ? '<div style="font-size:11.5px;color:var(--faint);margin-top:2px">' + (s.lote ? 'Lote ' + esc(s.lote) : '') + (s.lote && s.vence ? ' · ' : '') + (s.vence ? 'Vence ' + esc(s.vence) : '') + '</div>' : '') + '</div>' +
				'<div style="text-align:right;white-space:nowrap"><div style="font-weight:800;font-size:15px;color:' + (s.cantidad < 0 ? C.warn : 'var(--tx)') + '">' + esc(s.texto) + '</div><div style="font-size:11px;color:var(--faint)">' + IDG.n(s.cantidad) + ' und</div></div>' +
				(s.cantidad > 0 && acc(s) ? '<div data-op>' + acc(s) + '</div>' : '') + '</div>';
		}).join('');
		// Últimos movimientos
		var lista;
		if (mov === 'cargando') lista = '<div style="padding:14px;color:var(--faint);font-size:12.5px">Cargando movimientos…</div>';
		else if (mov && mov.error) lista = '<div style="padding:14px;color:' + C.red + ';font-size:12.5px">' + esc(mov.error) + '</div>';
		else if (!mov.length) lista = '<div style="padding:14px;color:var(--faint);font-size:12.5px">Sin movimientos.</div>';
		else lista = mov.map(function (m) {
			var signo = ENTRA[m.tipo] ? 1 : SALE[m.tipo] ? -1 : 0;
			var col = signo > 0 ? C.ok : signo < 0 ? (m.tipo === 'salida_marbete' ? C.warn : C.red) : 'var(--accent)';
			var cant = (signo > 0 ? '+' : signo < 0 ? '−' : '') + enCajas(m.cantidad, g.porCaja);
			var donde = signo > 0 ? 'a ' + (m.hacia || '—') : signo < 0 ? 'de ' + (m.desde || '—') : (m.desde || '—') + ' → ' + (m.hacia || '—');
			var saldo = signo < 0 ? m.saldoDesde : m.saldoHacia;
			return '<div style="display:grid;grid-template-columns:auto 1fr auto;gap:10px;align-items:center;padding:9px 12px;border-bottom:1px solid var(--line)">' +
				'<span style="width:28px;height:28px;border-radius:8px;display:grid;place-items:center;font-weight:800;background:color-mix(in srgb,' + col + ' 14%,transparent);color:' + col + '">' + (signo > 0 ? '↓' : signo < 0 ? '↑' : '⇄') + '</span>' +
				'<div style="min-width:0"><div style="font-size:12.5px;font-weight:700">' + esc(m.tipoTexto) + ' <span class="mono" style="font-weight:400;color:var(--faint)">' + esc(donde) + '</span></div>' +
				'<div style="font-size:11.5px;color:var(--faint);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + Op.fecha(m.fecha) + ' · ' + esc(m.docRef || m.motivo || m.actor || '') + '</div></div>' +
				'<div style="text-align:right;white-space:nowrap"><div style="font-weight:800;font-size:13px;color:' + col + '">' + cant + '</div>' + (saldo === null || saldo === undefined ? '' : '<div style="font-size:11px;color:var(--faint)">queda ' + IDG.n(saldo) + ' und</div>') + '</div></div>';
		}).join('');
		return '<div style="padding:14px 16px 16px">' + res +
			'<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px">' +
			'<div><div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--faint);margin-bottom:8px">Dónde está · ' + g.saldos.length + ' ubicación' + (g.saldos.length === 1 ? '' : 'es') + '</div><div style="display:grid;gap:8px">' + donde + '</div>' +
				(g.porCaja ? '<div style="font-size:11.5px;color:var(--faint);margin-top:8px">1 caja = ' + g.porCaja + ' und (maestro)</div>' : '<div style="font-size:11.5px;color:' + C.warn + ';margin-top:8px">Sin unidades por caja en el maestro.</div>') + '</div>' +
			'<div><div style="display:flex;align-items:center;margin-bottom:8px"><span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--faint)">Últimos movimientos</span><span style="flex:1"></span>' +
				'<button class="btn sm ghost" type="button" data-op-acc="ver-kardex" data-k="' + esc(g.sku) + '">Ver todo en el kardex →</button></div>' +
				'<div style="border:1px solid var(--line);border-radius:10px;background:var(--panel);overflow:hidden">' + lista + '</div></div>' +
			'</div></div>';
	}

	function kardex(d) {
		var k = ui.k;
		var form = '<form data-op-form="filtrar" class="op-form">' + Op.campo('SKU', 'sku', 'text', k.sku) + Op.campo('Ubicación', 'ubicacion', 'text', k.ubicacion) +
			Op.select('Tipo', 'tipo', [['', 'Todos']].concat(Object.keys(R.tipos).map(function (t) { return [t, R.tipos[t]]; })), k.tipo || '') +
			Op.campo('Desde', 'desde', 'date', k.desde) + Op.campo('Hasta', 'hasta', 'date', k.hasta) + Op.campo('Usuario', 'usuario', 'text', k.usuario) +
			'<div style="display:flex;gap:8px"><button class="btn primary" type="submit">Filtrar</button>' + (Object.keys(k).some(function (x) { return k[x]; }) ? Op.boton('Limpiar', 'filtrar-limpiar') : '') + '</div></form>';
		var tabla = Op.tabla([['Fecha'], ['Tipo'], ['SKU'], ['Lote / vence'], ['Cantidad', 'right'], ['Desde → hacia'], ['Saldo origen', 'right'], ['Saldo destino', 'right'], ['Motivo'], ['Usuario']], d.movimientos.map(function (m) {
			var col = m.tipo === 'ajuste_salida' ? C.red : m.tipo === 'traslado' ? 'var(--accent)' : m.tipo === 'bloqueo' ? C.warn : C.ok;
			return [Op.fecha(m.fecha), Op.chip(m.tipoTexto, col), '<b class="mono">' + esc(m.sku) + '</b>', esc((m.lote || '—') + (m.vence ? ' · ' + m.vence : '')), IDG.n(m.cantidad),
				'<span class="mono">' + esc(m.desde || '—') + ' → ' + esc(m.hacia || '—') + '</span>', m.saldoDesde === null ? '—' : IDG.n(m.saldoDesde), m.saldoHacia === null ? '—' : IDG.n(m.saldoHacia),
				esc(m.motivo || (m.docRef ? 'Doc. ' + m.docRef : '—')), esc(m.actor)];
		}), 'Sin movimientos con esos filtros.');
		return P.caja('Kardex', form + tabla, 'Lo más reciente primero (hasta 300). Los movimientos no se editan ni se borran.');
	}

	function movimiento() {
		var m = ui.mov, tipo = m.tipo || 'traslado', ajuste = tipo.indexOf('ajuste') === 0, estado = tipo === 'bloqueo' || tipo === 'desbloqueo';
		var tiposMov = [['traslado', 'Traslado entre ubicaciones'], ['bloqueo', 'Bloquear un saldo'], ['desbloqueo', 'Desbloquear un saldo']];
		if (R.puedeAdmin) tiposMov.push(['ajuste_entrada', 'Ajuste de entrada'], ['ajuste_salida', 'Ajuste de salida']);
		var form = '<form data-op-form="mover" class="op-form" style="grid-template-columns:repeat(auto-fill,minmax(190px,1fr))">' +
			Op.select('Movimiento', 'tipo', tiposMov, tipo, ' data-op-cambio="tipo"') + Op.campo('SKU o EAN', 'sku', 'text', m.sku, ' required') +
			(tipo === 'ajuste_entrada' ? '' : Op.campo(estado ? 'Ubicación' : 'Desde (ubicación o UBI:…)', 'desde', 'text', m.desde, ' required')) +
			(tipo === 'traslado' || tipo === 'ajuste_entrada' ? Op.campo('Hacia (ubicación o UBI:…)', 'hacia', 'text', m.hacia, ' required') : '') +
			(estado ? '' : Op.campo('Cajas', 'cajas', 'number', m.cajas, ' min="0"') + Op.campo('Unidades sueltas', 'unidades', 'number', m.unidades, ' min="0"')) +
			Op.campo('Lote (si el producto lo maneja)', 'lote', 'text', m.lote) + (tipo === 'ajuste_entrada' ? Op.campo('Vence (si lo maneja)', 'vence', 'date', m.vence) : '') +
			(ajuste || estado ? '<div class="field" style="margin:0"><label>Motivo</label><input name="motivo" data-keep="motivo" list="inv-motivos" required value="' + esc(m.motivo || '') + '"><datalist id="inv-motivos">' + R.motivos.map(function (x) { return '<option value="' + esc(x) + '">'; }).join('') + '</datalist></div>' : '') +
			'<div style="display:flex;gap:8px;align-items:end"><button class="btn primary" type="submit">Registrar</button></div></form>' +
			'<div class="op-nota">Las cantidades se guardan en unidades: cajas × unidades por caja (del maestro) + sueltas. Un bloqueo o desbloqueo aplica al saldo completo de esa ubicación (y lote); para bloquear solo una parte, trasládala antes a una ubicación de averías. Un traslado solo mueve stock disponible.' +
			(R.puedeAdmin ? '' : ' Los ajustes los hace el administrador.') + '</div>';
		var h = P.caja('Registrar un movimiento', form, 'El stock solo cambia con un movimiento');
		if (R.puedeAdmin) {
			h += P.caja('Motivos de ajuste y bloqueo', '<form data-op-form="motivos" style="padding:12px 16px;display:grid;gap:8px"><textarea name="motivos" rows="5" style="width:100%;padding:8px;border-radius:8px;border:1px solid var(--line2);background:var(--panel);color:var(--tx);font:inherit">' + esc(R.motivos.join('\n')) + '</textarea><div><button class="btn sm" type="submit">Guardar motivos</button> <span style="font-size:12px;color:var(--faint)">Uno por línea. Se sugieren al ajustar o bloquear (también se puede escribir otro).</span></div></form>', '') +
				P.caja('Marbetes y devoluciones', '<div style="padding:12px 16px;display:grid;gap:8px"><div style="font-size:12.5px;color:var(--mut);line-height:1.6">Cada marbete de SAP descuenta de la ubicación de su familia (FAM-…) lo que va a salir; si se cancela vuelve, y al terminarlo queda lo que de verdad se armó. Lo devuelto entra a DEVOLUCION y, al clasificarlo, lo apto vuelve a la familia y lo demás va a AVERIAS. Recalcular revisa los marbetes vivos y de los últimos 14 días (por ejemplo, después de subir el maestro con las unidades por caja).</div><div data-op>' + Op.boton('Recalcular descuentos de marbetes', 'recalcular') + '</div></div>', '') +
				P.caja('Verificar el kardex', '<div style="padding:12px 16px;display:grid;gap:8px"><div style="font-size:12.5px;color:var(--mut)">Suma entradas − salidas del kardex por ubicación, SKU y lote, y lo compara con el stock. Debe dar 0 diferencias.</div><div data-op>' + Op.boton('Verificar ahora', 'verificar', {}, 'primary') + '</div>' +
					(ui.verif ? (ui.verif.ok ? '<div class="alert info" style="margin:0"><div class="ab">✓ ' + esc(ui.verif.mensaje) + '</div></div>' : '<div class="alert warn" style="margin:0"><div class="ab">' + esc(ui.verif.mensaje) + '</div></div>' +
						Op.tabla([['Ubicación'], ['SKU'], ['Lote'], ['Kardex', 'right'], ['Stock', 'right']], ui.verif.diferencias.map(function (x) { return [esc(x.ubicacion), esc(x.sku), esc(x.lote || '—'), IDG.n(x.kardex), IDG.n(x.stock)]; }))) : '') + '</div>', '');
		}
		return h;
	}

	function ubicaciones(d) {
		var admin = R.puedeAdmin, h = '';
		if (admin) {
			var e = ui.editUbic, nueva = ui.nuevaUbic;
			if (e || nueva) {
				var u = e || {};
				h += P.caja(e ? 'Editar ' + esc(u.codigo) : 'Nueva ubicación', '<form data-op-form="ubicacion" class="op-form">' +
					(e ? '<div class="field" style="margin:0"><label>Código</label><input value="' + esc(u.codigo) + '" disabled></div>' : Op.campo('Código (AREA-PASILLO-NIVEL-POSICION)', 'codigo', 'text', '', ' required maxlength="43" placeholder="T1-A-N2-03"')) +
					Op.select('Tipo', 'tipo', Object.keys(R.tiposUbicacion).map(function (t) { return [t, R.tiposUbicacion[t]]; }), u.tipo || 'reserva') +
					Op.select('Estado', 'estado', [['activa', 'Activa'], ['bloqueada', 'Bloqueada'], ['inactiva', 'Inactiva (sin stock)']], u.estado || 'activa') +
					Op.campo('Capacidad (pallets)', 'capacidad', 'number', u.capacidad, ' min="1"') + Op.campo('SKU fijo (picking)', 'skuFijo', 'text', u.skuFijo) +
					Op.select('Familia que surte', 'familiaId', [['', '—']].concat(R.familias.map(function (f) { return [f.id, f.code]; })), u.familiaId || '') +
					'<div style="display:flex;gap:8px"><button class="btn primary" type="submit">Guardar</button>' + Op.boton('Cancelar', 'ubic-cancelar') + '</div></form>', '');
			}
			var pv = ui.previaUbic;
			h += P.caja('Importar desde Excel', '<div style="padding:12px 16px;display:grid;gap:10px"><div style="font-size:12.5px;color:var(--mut);line-height:1.6">Columnas: <b>CODIGO</b> (obligatoria), TIPO (picking, reserva, piso, recepcion, despacho, averias), ESTADO, CAPACIDAD, FAMILIA y SKU FIJO. Reimportar actualiza las que ya existen.</div>' +
				'<div style="display:flex;gap:8px;flex-wrap:wrap" data-op><input type="file" id="inv-file-ubic" accept=".xlsx,.xls,.csv" style="display:none">' + Op.boton(ui.subiendo === 'ubic' ? 'Leyendo…' : 'Subir Excel de ubicaciones', 'subir', { cual: 'ubic' }) +
				(!e && !nueva ? Op.boton('+ Nueva ubicación', 'ubic-nueva') : '') + '</div>' +
				(pv ? '<div class="alert ' + (pv.errores.length ? 'warn' : 'info') + '" style="margin:0"><div class="ab"><b>' + pv.validas + ' ubicaciones válidas</b>' + (pv.errores.length ? ' · ' + pv.errores.length + ' fila(s) con error (no se cargan)' : '') + '.' +
					pv.errores.slice(0, 15).map(function (x) { return '<div>Fila ' + x.fila + ': ' + esc(x.mensaje) + '</div>'; }).join('') + pv.avisos.slice(0, 10).map(function (x) { return '<div style="color:var(--mut)">' + esc(x) + '</div>'; }).join('') + '</div></div>' +
					'<div style="display:flex;gap:8px" data-op>' + (pv.validas ? Op.boton('Guardar ' + pv.validas + ' ubicaciones', 'ubic-importar', {}, 'primary') : '') + Op.boton('Descartar', 'ubic-descartar') + '</div>' : '') + '</div>', '');
		}
		h += P.caja('Ubicaciones', buscador('buscar-ubic', ui.ubicQ, 'Código o prefijo (ej. T1-A)') +
			'<div style="padding:0 16px 10px" data-op>' + Op.boton('🖨 Imprimir etiquetas QR (' + d.ubicaciones.length + ')', 'etiquetas') + '</div>' +
			Op.tabla([['Código'], ['Tipo'], ['Estado'], ['Capacidad', 'right'], ['Familia'], ['SKU fijo'], ['Stock', 'right'], ['']], d.ubicaciones.map(function (u) {
				return ['<b class="mono">' + esc(u.codigo) + '</b>', esc(R.tiposUbicacion[u.tipo] || u.tipo), Op.chip(u.estado, u.estado === 'activa' ? C.ok : u.estado === 'bloqueada' ? C.red : C.mut), u.capacidad || '—', esc(u.familia || '—'), esc(u.skuFijo || '—'),
					u.saldos ? IDG.n(u.unidades) + ' <span style="color:var(--faint);font-size:11px">(' + u.saldos + ' saldo' + (u.saldos === 1 ? '' : 's') + ')</span>' : '—', admin ? '<span data-op>' + Op.boton('Editar', 'ubic-editar', { id: u.id }) + '</span>' : ''];
			}), 'Sin ubicaciones. ' + (admin ? 'Créalas o impórtalas desde Excel.' : '')), d.total + ' ubicación(es)');
		return h;
	}

	function productos(d) {
		var admin = R.puedeAdmin, e = ui.editProd;
		var h = '';
		if (e) {
			h += P.caja('Producto ' + esc(e.sku) + ' · ' + esc(e.descripcion), '<form data-op-form="producto" class="op-form">' + Op.campo('EAN / DUN (separados por coma)', 'ean', 'text', (e.ean || []).join(', ')) +
				'<label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="manejaLote"' + (e.manejaLote ? ' checked' : '') + '> Maneja lote</label>' +
				'<label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="manejaVencimiento"' + (e.manejaVencimiento ? ' checked' : '') + '> Maneja vencimiento</label>' +
				'<label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="activo"' + (e.activo ? ' checked' : '') + '> Activo</label>' +
				'<div style="display:flex;gap:8px"><button class="btn primary" type="submit">Guardar</button>' + Op.boton('Cancelar', 'prod-cancelar') + '</div></form>', '');
		}
		var conv = function (p) { var c = p.conversiones || {}, k = Object.keys(c); return k.length ? k.map(function (x) { return '1 ' + x + ' = ' + c[x] + ' UN'; }).join(' · ') : '<span style="color:var(--faint)">solo unidades</span>'; };
		h += P.caja('Productos', '<div class="op-nota" style="padding:12px 16px 0">Es el mismo <b>maestro de productos</b> del plan por capas (Configuración › Formatos y estiba): al subirlo se actualizan las conversiones (unidades por caja, estiba) y, si el Excel trae las columnas EAN, LOTE y VENCE, también esas. Aquí se ajusta cada producto.</div>' +
			buscador('buscar-prod', ui.prodQ, 'SKU, descripción o EAN') +
			Op.tabla([['SKU'], ['Descripción'], ['Conversiones'], ['EAN'], ['Lote'], ['Vence'], ['Estado'], ['']], d.items.map(function (p) {
				return ['<b class="mono">' + esc(p.sku) + '</b>', esc(p.descripcion), conv(p), p.ean.length ? '<span class="mono" style="font-size:11.5px">' + esc(p.ean.join(', ')) + '</span>' : '—', p.manejaLote ? '✓' : '—', p.manejaVencimiento ? '✓' : '—',
					p.activo ? Op.chip('activo', C.ok) : Op.chip('inactivo', C.mut), admin ? '<span data-op>' + Op.boton('Editar', 'prod-editar', { sku: p.sku }) + '</span>' : ''];
			}), 'Sin productos: sube el maestro de productos en Configuración › Formatos y estiba.'), d.total + ' producto(s)' + (d.total > d.items.length ? ' · se muestran ' + d.items.length : ''));
		return h;
	}

	function carga() {
		var pv = ui.previaCarga;
		var h = '<div style="padding:12px 16px;display:grid;gap:10px"><div style="font-size:12.5px;color:var(--mut);line-height:1.6">Excel con <b>SKU</b>, <b>UBICACION</b> y <b>CANTIDAD</b> (unidades) y/o <b>CAJAS</b> (se convierten con las unidades por caja del maestro); <b>LOTE</b> y <b>VENCE</b> si el producto los maneja. Primero se revisa cada fila y se muestra la vista previa; al confirmar entra todo en tandas. Volver a subir el mismo archivo no duplica el stock.<br><b>También sirve el reporte de stock de SAP</b> (MB52 o similar: Material, Texto breve, Almacén, Lote, UMB, Libre utilización, Bloqueado): cada SKU entra a la ubicación de su familia (FAM-…), los productos que falten se crean, y lo bloqueado o en control de calidad queda bloqueado en SAP-BLOQUEADO. La Carga SAP de marbetes ya agrega al maestro los productos nuevos y crea la ubicación de cada familia.</div>' +
			'<div data-op><input type="file" id="inv-file-carga" accept=".xlsx,.xls,.csv" style="display:none">' + Op.boton(ui.subiendo === 'carga' ? 'Leyendo…' : 'Subir Excel de inventario inicial', 'subir', { cual: 'carga' }, 'primary') + '</div>';
		if (pv) {
			h += '<div class="alert ' + (pv.errores.length ? 'warn' : 'info') + '" style="margin:0"><div class="ab"><b>' + esc(pv.archivo) + '</b>' + (pv.sap ? ' (reporte de stock de SAP)' : '') + ': ' + pv.validas + ' línea(s) válidas, ' + IDG.n(pv.unidades) + ' unidades.' +
				(pv.sap && (pv.productosNuevos || pv.ubicacionesNuevas.length) ? ' Al confirmar se crean ' + pv.productosNuevos + ' producto(s) y se usan las ubicaciones ' + esc(pv.ubicacionesNuevas.slice(0, 12).join(', ')) + (pv.ubicacionesNuevas.length > 12 ? '…' : '') + '.' : '') + (pv.errores.length ? ' <b>' + pv.errores.length + ' fila(s) con error</b> no se cargan:' : '') +
				pv.errores.slice(0, 30).map(function (x) { return '<div>Fila ' + x.fila + ': ' + esc(x.mensaje) + '</div>'; }).join('') + (pv.errores.length > 30 ? '<div>… y ' + (pv.errores.length - 30) + ' más.</div>' : '') +
				pv.avisos.map(function (x) { return '<div style="color:var(--mut)">' + esc(x) + '</div>'; }).join('') + '</div></div>' +
				Op.tabla([['Fila', 'right'], ['SKU'], ['Descripción'], ['Ubicación'], ['Cantidad', 'right'], ['Lote'], ['Vence']], pv.muestra.map(function (l) { return [l.fila, '<b class="mono">' + esc(l.sku) + '</b>' + (l.nuevo ? ' ' + Op.chip('nuevo', 'var(--accent)') : ''), esc(l.descripcion || ''), '<span class="mono">' + esc(l.ubicacion) + '</span>' + (l.bloquear ? ' ' + Op.chip('bloqueado', C.red) : ''), esc(l.texto), esc(l.lote || '—'), esc(l.vence || '—')]; })) +
				(pv.validas > pv.muestra.length ? '<div class="op-nota">Se muestran las primeras ' + pv.muestra.length + ' líneas.</div>' : '') +
				'<div style="display:flex;gap:8px" data-op>' + (pv.validas ? Op.boton('Cargar ' + pv.validas + ' línea(s) al inventario', 'carga-confirmar', {}, 'primary') : '') + Op.boton('Descartar', 'carga-descartar') + '</div>';
		}
		return P.caja('Carga inicial de inventario', h + '</div>', 'Solo el administrador');
	}

	// ─── Reabastecimiento: mínimo y máximo por posición y tareas de bajar de la reserva ───
	var PRIO = { urgente: ['urgente', C.red], normal: ['normal', 'var(--accent)'] };
	var EST_PUNTO = { vacio: ['vacía', C.red], bajo: ['bajo el mínimo', C.warn], ok: ['bien', C.ok] };
	function cjTxt(n, porCaja) { n = Math.round(n || 0); return porCaja > 1 ? (n % porCaja === 0 ? IDG.n(n / porCaja) + ' CJ' : IDG.n(Math.floor(n / porCaja)) + ' CJ + ' + (n % porCaja) + ' UN') : IDG.n(n) + ' UN'; }
	function partes(n, porCaja) { return porCaja && porCaja > 1 ? { cajas: Math.floor(n / porCaja), und: n % porCaja } : { cajas: 0, und: n }; }
	function reabasto(d) {
		R.reabastoPendientes = d.resumen.pendientes;
		var r = d.resumen, h = '';
		h += Op.kpis([['Tareas pendientes', IDG.n(r.pendientes), r.pendientes ? C.warn : C.ok], ['Urgentes (posición vacía)', IDG.n(r.urgentes), r.urgentes ? C.red : C.ok],
			['Bajo el mínimo sin reserva', IDG.n(r.sinReserva), r.sinReserva ? C.red : C.ok], ['Hechas hoy', IDG.n(r.hechasHoy), C.ok], ['Posiciones con mín/máx', IDG.n(r.puntos)]]);
		if (!r.puntos) {
			h += '<div class="alert warn" style="margin:0"><div class="ab">Todavía no hay mínimos ni máximos. ' + (R.puedeAdmin ? 'Usa <b>Sugerir con la rotación</b> (abajo): calcula cuánto sale de cada posición por día con los marbetes de las últimas 2 semanas.' : 'Los define el administrador de inventario.') + '</div></div>';
		}
		// Tareas
		var tareas = Op.tabla([['Prioridad'], ['Producto'], ['Bajar de → a'], ['Lote / vence'], ['Cantidad', 'right'], ['Creada'], ['']], d.tareas.map(function (t) {
			var ab = ui.reab.abierta === t.id, pr = PRIO[t.prioridad] || PRIO.normal;
			var fila = [Op.chip(pr[0], pr[1]), '<b class="mono">' + esc(t.sku) + '</b><div style="font-size:12px;color:var(--mut)">' + esc(t.descripcion || '') + '</div>',
				'<span class="mono">' + esc(t.desde) + '</span> → <b class="mono">' + esc(t.hacia) + '</b>', esc(t.lote || '—') + (t.vence ? '<div style="font-size:12px;color:var(--mut)">vence ' + esc(t.vence) + '</div>' : ''),
				'<b>' + esc(t.texto) + '</b>', Op.fecha(t.creada), R.puedeMover ? Op.boton(ab ? 'Cerrar' : 'Registrar', 'reab-abrir', { id: t.id }) : ''];
			if (ab) {
				var p = partes(t.cantidad, t.porCaja);
				fila.detalle = '<form data-op-form="reab-hecha" class="op-form" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))"><input type="hidden" name="id" value="' + t.id + '">' +
					(t.porCaja > 1 ? Op.campo('Cajas que bajaron', 'cajas', 'number', p.cajas, ' min="0"') : '') + Op.campo(t.porCaja > 1 ? 'Unidades sueltas' : 'Unidades que bajaron', 'unidades', 'number', p.und, ' min="0"') +
					'<div style="display:flex;gap:8px;align-items:end"><button class="btn primary" type="submit">Listo, ya está en ' + esc(t.hacia) + '</button></div></form>' +
					'<form data-op-form="reab-cancelar" class="op-form" style="padding-top:0;grid-template-columns:minmax(220px,1fr) auto"><input type="hidden" name="id" value="' + t.id + '">' +
					Op.campo('Si no se puede hacer: motivo', 'motivo', 'text', '', ' placeholder="No estaba en la reserva, producto dañado…" required') +
					'<button class="btn" type="submit">Cancelar la tarea</button></form>' +
					'<div style="padding:0 16px 12px;font-size:12px;color:var(--mut)">Se registra un traslado en el kardex (' + esc(t.desde) + ' → ' + esc(t.hacia) + '). Si bajaron menos, escribe lo que de verdad bajó: si sigue faltando, se crea otra tarea.</div>';
			}
			return fila;
		}), 'Nada que bajar ahora: todas las posiciones están por encima de su mínimo (o no hay stock en reserva).');
		h += P.caja('Bajar de la reserva al picking', tareas, 'Lo urgente primero; lo que vence antes sale primero (FEFO)',
			R.puedeMover ? Op.boton('Revisar ahora', 'reab-generar') : '');
		// Sin reserva
		if (d.sinReserva.length) {
			h += P.caja('Bajo el mínimo y sin stock en la reserva', '<div style="padding:8px 16px;color:var(--mut);font-size:13px">No hay de dónde bajar: carga el inventario de la reserva (Carga inicial o reporte de SAP) o pide el producto.</div>' +
				Op.tabla([['Posición'], ['Producto'], ['Saldo', 'right'], ['Mínimo', 'right'], ['Falta para el máximo', 'right']], d.sinReserva.map(function (p) {
					return ['<b class="mono">' + esc(p.ubicacion) + '</b>', '<b class="mono">' + esc(p.sku) + '</b> ' + esc(p.descripcion || ''), neg(p.saldo, p.saldoTexto), esc(p.minimoTexto), '<b style="color:' + C.red + '">' + esc(p.faltaReservaTexto) + '</b>'];
				})), d.sinReserva.length + ' posición(es)');
		}
		// Puntos
		var e = ui.reab.editPunto, form = '';
		if (R.puedeAdmin) {
			var enCj = e && e.porCaja > 1 && e.minimo % e.porCaja === 0 && e.maximo % e.porCaja === 0;
			form = '<form data-op-form="reab-punto" class="op-form">' +
				(e ? '<div class="field" style="margin:0"><label>Posición</label><input name="ubicacion" value="' + esc(e.ubicacion) + '" readonly></div><div class="field" style="margin:0"><label>SKU</label><input name="sku" value="' + esc(e.sku) + '" readonly></div>'
					: Op.select('Posición de picking', 'ubicacion', [['', '—']].concat(d.posiciones.map(function (c) { return [c, c]; })), '') + Op.campo('SKU o EAN', 'sku', 'text', '')) +
				Op.campo('Mínimo', 'minimo', 'number', e ? (enCj ? e.minimo / e.porCaja : e.minimo) : '', ' min="0" required') + Op.campo('Máximo', 'maximo', 'number', e ? (enCj ? e.maximo / e.porCaja : e.maximo) : '', ' min="1" required') +
				Op.select('En', 'unidad', [['CJ', 'Cajas'], ['UN', 'Unidades']], e ? (enCj ? 'CJ' : 'UN') : 'CJ') +
				'<div style="display:flex;gap:8px"><button class="btn primary" type="submit">' + (e ? 'Guardar cambios' : 'Agregar') + '</button>' + (e ? Op.boton('Cancelar', 'reab-punto-cancelar') : '') + '</div></form>';
		}
		h += P.caja('Mínimo y máximo por posición', form + Op.tabla([['Posición'], ['Producto'], ['Saldo', 'right'], ['Mínimo', 'right'], ['Máximo', 'right'], ['Sale por día', 'right'], ['Estado'], ['']], d.puntos.map(function (p) {
			var es = EST_PUNTO[p.estado];
			return ['<b class="mono">' + esc(p.ubicacion || '—') + '</b>', '<b class="mono">' + esc(p.sku) + '</b><div style="font-size:12px;color:var(--mut)">' + esc(p.descripcion || '') + '</div>',
				neg(p.saldo, p.saldoTexto) + (p.enCaminoTexto ? '<div style="font-size:11.5px;color:var(--mut)">+ ' + esc(p.enCaminoTexto) + ' en camino</div>' : ''),
				esc(p.minimoTexto), esc(p.maximoTexto), p.consumoDia ? cjTxt(p.consumoDia, p.porCaja) : '—', Op.chip(es[0], es[1]),
				R.puedeAdmin ? '<span style="white-space:nowrap">' + Op.boton('Editar', 'reab-punto-editar', { id: p.id }) + ' ' + Op.boton('Quitar', 'reab-punto-quitar', { id: p.id }) + '</span>' : ''];
		}), 'Sin mínimos ni máximos todavía.'), 'Saldo = lo que queda después de los marbetes del turno');
		// Sugerencias
		if (R.puedeAdmin) {
			var sg = ui.reab.sug, cuerpo = '<form data-op-form="reab-dias" class="op-form" style="grid-template-columns:repeat(auto-fill,minmax(170px,1fr))">' +
				Op.campo('Mínimo = días de consumo', 'diasMin', 'number', d.dias.minimo, ' step="0.1" min="0.1"') + Op.campo('Máximo = días de consumo', 'diasMax', 'number', d.dias.maximo, ' step="0.1" min="0.2"') +
				'<div style="display:flex;gap:8px"><button class="btn" type="submit">Guardar días</button>' + Op.boton(ui.reab.cargandoSug ? 'Calculando…' : 'Calcular sugerencias', 'reab-sugerir', {}, 'primary') + '</div></form>';
			if (sg) {
				cuerpo += sg.items.length ? Op.tabla([[''], ['Posición'], ['Producto'], ['Sale por día', 'right'], ['Hoy', 'right'], ['Sugerido', 'right']], sg.items.map(function (x, i) {
					var k = x.ubicacion + '|' + x.sku, on = ui.reab.marcadas[k];
					return ['<input type="checkbox" data-reab-marca="' + esc(k) + '"' + (on ? ' checked' : '') + '>', '<b class="mono">' + esc(x.ubicacion) + '</b>', '<b class="mono">' + esc(x.sku) + '</b> ' + esc(x.descripcion || ''),
						esc(x.consumoTexto), x.actual ? cjTxt(x.actual.minimo, x.porCaja) + ' / ' + cjTxt(x.actual.maximo, x.porCaja) : '<span style="color:var(--faint)">sin definir</span>', '<b>' + esc(x.minimoTexto) + '</b> / <b>' + esc(x.maximoTexto) + '</b>'];
				})) + '<div style="display:flex;gap:8px;padding:12px 16px">' + Op.boton('Guardar los marcados (' + Object.keys(ui.reab.marcadas).filter(function (k) { return ui.reab.marcadas[k]; }).length + ')', 'reab-guardar-sug', {}, 'primary') + '</div>'
					: Op.vacio('Sin salidas de marbetes en las posiciones de picking en los últimos ' + sg.diasHistoria + ' días.');
			}
			h += P.caja('Sugerir con la rotación', '<div style="padding:8px 16px 0;color:var(--mut);font-size:13px">Cuánto sale por día de cada posición (marbetes de los últimos 14 días, en días con operación). Mínimo y máximo = consumo × días, en cajas completas.</div>' + cuerpo, '');
		}
		if (d.hoy.length) {
			h += P.caja('Hoy', Op.tabla([['Hora'], ['Producto'], ['De → a'], ['Cantidad', 'right'], ['Estado'], ['Quién']], d.hoy.map(function (t) {
				return [IDG.hora(t.cerrada), '<b class="mono">' + esc(t.sku) + '</b>', esc(t.desde) + ' → ' + esc(t.hacia), esc(t.hechaTexto || t.texto),
					t.estado === 'hecha' ? Op.chip('hecha', C.ok) : Op.chip('cancelada', C.mut) + (t.motivo ? '<div style="font-size:11.5px;color:var(--mut)">' + esc(t.motivo) + '</div>' : ''), esc(t.actor || '')];
			})), d.hoy.length + '');
		}
		return h;
	}

	// ─── Ubicar lo recibido (putaway): de la llegada a su sitio ───────────
	var CABE = function (o) { return o.cabe === null ? 'sin capacidad' : 'libres ' + IDG.n(o.libre) + ' de ' + IDG.n(o.capacidad) + ' pallet(s)'; };
	function ubicar(d) {
		var r = d.resumen, h = '';
		R.ubicarPendientes = r.porUbicar;
		h += Op.kpis([['Por ubicar', IDG.n(r.porUbicar), r.porUbicar ? C.warn : C.ok], ['Tareas pendientes', IDG.n(r.tareas), r.tareas ? C.warn : C.ok],
			['Hechas hoy', IDG.n(r.hechasHoy), C.ok], ['Ubicaciones de destino', IDG.n(r.destinos)], ['Sin capacidad', IDG.n(r.sinCapacidad), r.sinCapacidad ? C.warn : C.ok]]);
		if (!r.llegadas.length) {
			h += '<div class="alert warn" style="margin:0"><div class="ab">No hay ubicaciones de llegada. Crea una ubicación de tipo <b>Recepción</b> (pestaña Ubicaciones): lo que entra se deja ahí y desde ahí se sugiere a dónde llevarlo. Lo que llega por la carga de SAP a «SAP-…» también aparece aquí.</div></div>';
		} else if (r.sinCapacidad) {
			h += '<div class="alert warn" style="margin:0"><div class="ab">' + IDG.n(r.sinCapacidad) + ' ubicación(es) de reserva o piso no tienen capacidad (pallets). Se sugieren igual, pero sin saber si cabe: cárgala en <b>Ubicaciones</b>.</div></div>';
		}
		var filas = d.lineas.map(function (l, i) {
			var ab = ui.ubic.abierta === i, mejor = l.opciones[0];
			var fila = ['<b class="mono">' + esc(l.desde) + '</b>', prodCelda(l) + (l.lote ? '<div style="font-size:12px;color:var(--mut)">lote ' + esc(l.lote) + (l.vence ? ' · vence ' + esc(l.vence) : '') + '</div>' : ''),
				'<b>' + esc(l.texto) + '</b><div style="font-size:12px;color:var(--mut)">' + IDG.n(l.pallets) + ' pallet(s)</div>',
				esc(l.clase) + (l.familia ? '<div style="font-size:12px;color:var(--mut)">' + esc(l.familia) + '</div>' : ''),
				mejor ? '<b class="mono">' + esc(mejor.codigo) + '</b><div style="font-size:12px;color:var(--mut)">' + esc(mejor.razon) + ' · ' + esc(CABE(mejor)) + '</div>' : Op.chip('sin lugar', C.red),
				R.puedeMover ? Op.boton(ab ? 'Cerrar' : 'Crear tarea', 'ubic-abrir', { i: i }) : ''];
			if (ab) {
				var ops = l.opciones.map(function (o) { return [o.codigo, o.codigo + ' — ' + o.razon + ' (' + CABE(o) + ')']; });
				fila.detalle = '<form data-op-form="ubic-tarea" class="op-form" style="grid-template-columns:repeat(auto-fill,minmax(180px,1fr))"><input type="hidden" name="i" value="' + i + '">' +
					(ops.length ? Op.select('Llevar a', 'hacia', ops, mejor.codigo) : '') + Op.campo(ops.length ? 'U otra ubicación' : 'Llevar a (ubicación)', 'otra', 'text', '', ' placeholder="Código"') +
					Op.campo('Unidades (de ' + l.cantidad + ')', 'cantidad', 'number', l.cantidad, ' min="1" max="' + l.cantidad + '" required') +
					'<div style="display:flex;gap:8px;align-items:end"><button class="btn primary" type="submit">Crear tarea</button></div></form>' +
					'<div style="padding:0 16px 12px;font-size:12px;color:var(--mut)">La tarea le aparece al patinador y al montacarguista en «Mover». Al cumplirla escanea el origen y el destino, y se registra el traslado en el kardex.</div>';
			}
			return fila;
		});
		h += P.caja('Por ubicar', '<div style="padding:8px 16px 0;color:var(--mut);font-size:13px">Lo que está en una ubicación de llegada (' + esc(r.llegadas.join(', ') || '—') + ') sin tarea. ' +
			'Orden de la sugerencia: su lugar fijo, junto al mismo producto, la zona de su familia y luego una reserva vacía (lo que más sale, clase A, abajo; lo que menos sale, C, arriba). Solo se sugiere donde cabe.</div>' +
			Op.tabla([['Está en'], ['Producto'], ['Cantidad', 'right'], ['Clase'], ['Sugerida'], ['']], filas, 'Nada por ubicar.'),
			d.lineas.length + ' línea(s)', R.puedeMover && d.lineas.length ? Op.boton('Crear todas las tareas', 'ubic-generar', {}, 'primary') : '');
		var tareas = d.tareas.map(function (t) {
			var ab = ui.ubic.tarea === t.id;
			var fila = [prodCelda(t), '<span class="mono">' + esc(t.desde) + '</span> → <b class="mono">' + esc(t.hacia) + '</b>', '<b>' + esc(t.texto) + '</b>', esc(t.nota || ''), Op.fecha(t.creada),
				R.puedeMover ? Op.boton(ab ? 'Cerrar' : 'Gestionar', 'ubic-tarea-abrir', { id: t.id }) : ''];
			if (ab) {
				fila.detalle = '<form data-op-form="tarea-hecha" class="op-form" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))"><input type="hidden" name="id" value="' + t.id + '">' +
					(t.porCaja > 1 ? Op.campo('Cajas que se llevaron', 'cajas', 'number', '', ' min="0"') : '') + Op.campo(t.porCaja > 1 ? 'Unidades sueltas' : 'Unidades', 'unidades', 'number', '', ' min="0"') +
					'<div style="display:flex;gap:8px;align-items:end"><button class="btn primary" type="submit">Ya está en ' + esc(t.hacia) + '</button></div></form>' +
					'<form data-op-form="tarea-cancelar" class="op-form" style="padding-top:0;grid-template-columns:minmax(220px,1fr) auto"><input type="hidden" name="id" value="' + t.id + '">' +
					Op.campo('Si no se puede: motivo', 'motivo', 'text', '', ' required') + '<button class="btn" type="submit">Cancelar la tarea</button></form>' +
					'<div style="padding:0 16px 12px;font-size:12px;color:var(--mut)">Lo normal es que la cierre el montacarguista desde el celular. Vacío = se llevó todo (' + esc(t.texto) + '). Si se cancela, la línea vuelve a «Por ubicar».</div>';
			}
			return fila;
		});
		h += P.caja('Tareas de ubicar', Op.tabla([['Producto'], ['De → a'], ['Cantidad', 'right'], ['Por qué ahí'], ['Creada'], ['']], tareas, 'Ninguna pendiente.'), d.tareas.length + ' pendiente(s)');
		if (d.hoy.length) {
			h += P.caja('Hoy', Op.tabla([['Cerrada'], ['Producto'], ['De → a'], ['Cantidad', 'right'], ['Resultado'], ['Quién']], d.hoy.map(function (t) {
				return [IDG.hora(t.cerrada), '<b class="mono">' + esc(t.sku) + '</b> ' + esc(t.descripcion || ''), esc(t.desde) + ' → ' + esc(t.hacia), esc(t.hechaTexto || t.texto),
					t.estado === 'hecha' ? Op.chip('hecha', C.ok) : Op.chip('cancelada', C.mut) + (t.nota ? '<div style="font-size:11.5px;color:var(--mut)">' + esc(t.nota) + '</div>' : ''), esc(t.cerradoPor || '')];
			})), d.hoy.length + '');
		}
		return h;
	}

	// ─── Conteos cíclicos ─────────────────────────────────────────────────
	var ORIGEN = { negativo: ['saldo imposible', C.red], nunca: ['nunca contado', 'var(--accent)'], vencido: ['le toca', 'var(--accent)'], manual: ['pedido a mano', C.mut],
		hallazgo: ['encontrado', C.warn], recuento: ['recuento', C.warn], reubicado: ['confirmar reubicación', 'var(--accent)'] };
	var EST_CONT = { pendiente: ['por contar', C.mut], recontar: ['2.º conteo', C.warn], por_aprobar: ['por aprobar', C.warn], cuadrado: ['cuadró', C.ok],
		ajustado: ['ajustado', 'var(--accent)'], rechazado: ['rechazado', C.red], cancelado: ['cancelado', C.mut] };
	var chipDe = function (m, k) { var x = m[k] || [k, C.mut]; return Op.chip(x[0], x[1]); };
	var prodCelda = function (x) { return '<b class="mono">' + esc(x.sku) + '</b><div style="font-size:12px;color:var(--mut)">' + esc(x.descripcion || '') + '</div>'; };
	var difCelda = function (x) { return x.diferencia ? '<b style="color:' + (x.diferencia < 0 ? C.red : C.warn) + '">' + esc(x.diferenciaTexto) + '</b>' : '<span style="color:' + C.ok + '">0</span>'; };
	function conteos(d) {
		var r = d.resumen, pl = d.plan, h = '';
		R.conteosPendientes = { porContar: r.porContar, porAprobar: r.porAprobar };
		h += Op.kpis([['Por contar', IDG.n(r.porContar) + (r.recontar ? '<span class="u">' + r.recontar + ' de 2.º conteo</span>' : ''), r.porContar ? C.warn : C.ok],
			['Por aprobar', IDG.n(r.porAprobar), r.porAprobar ? C.warn : C.ok],
			['Exactitud (30 días)', r.exactitud === null ? '—' : IDG.n(r.exactitud) + '<span class="u">%</span>', r.exactitud === null ? null : r.exactitud >= 95 ? C.ok : r.exactitud >= 85 ? C.warn : C.red],
			['Ajustes (30 días)', IDG.n(r.ajustes30) + (r.ajustes30 ? '<span class="u">+' + IDG.n(r.sobra30) + ' / −' + IDG.n(r.falta30) + ' und</span>' : '')],
			['Líneas al día', IDG.n(r.alDia) + '<span class="u">de ' + IDG.n(r.lineas) + '</span>'],
			['Saldo imposible', IDG.n(r.imposibles), r.imposibles ? C.red : C.ok]]);
		if (!pl.activo) {
			h += '<div class="alert warn" style="margin:0"><div class="ab"><b>El plan diario está apagado.</b> ' + (R.puedeAdmin ? 'Actívalo en <b>Plan de conteo</b> (abajo) para que cada día se elijan solas las líneas a contar.' : 'Lo activa el administrador de inventario.') +
				' Mientras tanto se puede pedir un conteo a mano.' + (r.imposibles ? ' Hay ' + IDG.n(r.imposibles) + ' línea(s) con saldo imposible (lo que debería haber en el estante da negativo): son las primeras que se cuentan.' : '') + '</div></div>';
		}
		// Por aprobar
		if (d.porAprobar.length) {
			var marc = ui.cont.marcadas, nMarc = d.porAprobar.filter(function (x) { return marc[x.id]; }).length;
			var cols = (R.puedeAdmin ? [['']] : [])
				.concat([['Ubicación'], ['Producto'], ['Esperado', 'right'], ['1.er conteo', 'right'], ['2.º conteo', 'right'], ['Diferencia', 'right'], ['Contaron'], ['']]);
			var tabla = Op.tabla(cols, d.porAprobar.map(function (x) {
				var esp = esc(x.esperadoTexto) + (x.comprometido ? '<div style="font-size:11.5px;color:var(--mut)" title="Saldo del sistema + lo que los marbetes en cola tienen comprometido (todavía en el estante)">' + esc(IDG.n(x.sistema)) + ' + ' + esc(IDG.n(x.comprometido)) + ' en marbetes</div>' : '');
				var fila = (R.puedeAdmin ? ['<input type="checkbox" data-cont-marca="' + x.id + '"' + (marc[x.id] ? ' checked' : '') + '>'] : []).concat([
					'<b class="mono">' + esc(x.ubicacion) + '</b>' + (x.lote ? '<div style="font-size:12px;color:var(--mut)">lote ' + esc(x.lote) + '</div>' : ''), prodCelda(x), esp,
					esc(x.conteo1Texto || '—'), esc(x.conteo2Texto || '—') + '<div>' + (x.coinciden ? Op.chip('coinciden', C.ok) : Op.chip('no coinciden', C.warn)) + '</div>', difCelda(x),
					'<div style="font-size:12px">' + esc(x.contadoPor || '') + (x.recontadoPor && x.recontadoPor !== x.contadoPor ? '<br>' + esc(x.recontadoPor) : '') + '</div>',
					R.puedeAdmin ? '<span style="white-space:nowrap">' + Op.boton('Aprobar', 'cont-aprobar', { id: x.id }, 'primary') + ' ' + Op.boton(ui.cont.rechazo === x.id ? 'Cerrar' : 'Rechazar', 'cont-rechazo', { id: x.id }) + '</span>' : '']);
				if (ui.cont.rechazo === x.id) {
					fila.detalle = '<form data-op-form="cont-rechazar" class="op-form" style="grid-template-columns:minmax(240px,1fr) auto auto;align-items:end"><input type="hidden" name="id" value="' + x.id + '">' +
						Op.campo('Por qué no se ajusta', 'nota', 'text', '', ' placeholder="Mal contado, producto en otra ubicación…" required') +
						'<label style="display:flex;gap:6px;align-items:center;font-size:13px;padding-bottom:9px"><input type="checkbox" name="recontar" checked> Contarlo de nuevo</label>' +
						'<button class="btn" type="submit">Rechazar</button></form>';
				}
				return fila;
			}));
			h += P.caja('Por aprobar', '<div style="padding:8px 16px 0;color:var(--mut);font-size:13px">Se contó dos veces y no cuadra con el sistema. Aprobar registra el ajuste en el kardex (motivo «Conteo físico») por la diferencia.</div>' + tabla +
				(R.puedeAdmin ? '<div style="display:flex;gap:12px;align-items:center;padding:12px 16px"><label style="display:flex;gap:6px;align-items:center;font-size:13px"><input type="checkbox" data-cont-todos' +
					(nMarc === d.porAprobar.length ? ' checked' : '') + '> Marcar todos</label>' + Op.boton('Aprobar los marcados (' + nMarc + ')', 'cont-aprobar-marcados', {}, nMarc ? 'primary' : '') + '</div>' : ''), d.porAprobar.length + ' línea(s)');
		}
		// Por contar
		var porContar = Op.tabla([['Ubicación'], ['Producto'], ['Lote'], ['Por qué'], ['Clase'], ['Estado'], ['']], d.porContar.map(function (x) {
			var ab = ui.cont.abierta === x.id;
			var fila = ['<b class="mono">' + esc(x.ubicacion) + '</b>', prodCelda(x), esc(x.lote || '—'), chipDe(ORIGEN, x.origen), esc(x.clase || '—'), chipDe(EST_CONT, x.estado),
				R.puedeMover ? Op.boton(ab ? 'Cerrar' : 'Contar', 'cont-abrir', { id: x.id }) : ''];
			if (ab) {
				fila.detalle = '<form data-op-form="cont-contar" class="op-form" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))"><input type="hidden" name="id" value="' + x.id + '">' +
					(x.porCaja > 1 ? Op.campo('Cajas completas (de ' + x.porCaja + ')', 'cajas', 'number', '', ' min="0" inputmode="numeric"') : '') +
					Op.campo(x.porCaja > 1 ? 'Unidades sueltas' : 'Unidades', 'unidades', 'number', '', ' min="0" inputmode="numeric"') +
					'<div style="display:flex;gap:8px;align-items:end"><button class="btn primary" type="submit">Guardar conteo</button></div></form>' +
					'<form data-op-form="cont-cancelar" class="op-form" style="padding-top:0;grid-template-columns:minmax(220px,1fr) auto"><input type="hidden" name="id" value="' + x.id + '">' +
					Op.campo('Si no se puede contar: motivo', 'motivo', 'text', '', ' placeholder="Ubicación bloqueada, producto en movimiento…" required') +
					'<button class="btn" type="submit">Cancelar el conteo</button></form>' +
					'<div style="padding:0 16px 12px;font-size:12px;color:var(--mut)">Cuenta lo que hay de verdad en ' + esc(x.ubicacion) + ' (0 si está vacía). No se muestra lo que dice el sistema para no influir en el conteo.' +
					(x.estado === 'recontar' ? ' <b>El primer conteo no cuadró:</b> mejor que lo cuente otra persona.' : '') + '</div>';
			}
			return fila;
		}), pl.activo ? 'Nada por contar ahora. El plan de hoy ya se contó.' : 'Nada por contar. Pide un conteo a mano o activa el plan diario.');
		h += P.caja('Por contar', '<div style="padding:8px 16px 0;color:var(--mut);font-size:13px">En orden de recorrido. Se cuenta a ciegas, aquí o en el celular (supervisor: Inventario; patinador: Contar).</div>' + porContar,
			d.porContar.length + ' línea(s)', R.puedeAdmin && pl.activo ? Op.boton('Completar el plan de hoy', 'cont-generar') : '');
		// Reubicar: lo que el contador o un retorno dejó fuera de su lugar y el patinador tiene que llevar.
		var tps = (d.tareas || []).filter(function (t) { return t.tipo !== 'ubicar'; }), ORT = { conteo: ['contador', '#7C3AED'], retorno: ['retorno', '#0891B2'], manual: ['a mano', 'var(--accent)'] };
		var filasT = tps.map(function (t) {
			var ab = ui.cont.tarea === t.id, o = ORT[t.origen] || [t.origen, C.mut];
			var fila = [Op.chip(o[0], o[1]), prodCelda(t), '<b class="mono">' + esc(t.desde) + '</b> → <b class="mono">' + esc(t.hacia) + '</b>', '<b>' + esc(t.texto) + '</b>',
				'<div style="font-size:12px">' + esc(t.pedidoPor || '') + (t.nota ? '<div style="color:var(--mut)">' + esc(t.nota) + '</div>' : '') + '</div>', Op.fecha(t.creada),
				R.puedeMover ? Op.boton(ab ? 'Cerrar' : 'Gestionar', 'tarea-abrir', { id: t.id }) : ''];
			if (ab) {
				fila.detalle = '<form data-op-form="tarea-hecha" class="op-form" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))"><input type="hidden" name="id" value="' + t.id + '">' +
					(t.porCaja > 1 ? Op.campo('Cajas que se llevaron', 'cajas', 'number', '', ' min="0"') : '') + Op.campo(t.porCaja > 1 ? 'Unidades sueltas' : 'Unidades', 'unidades', 'number', '', ' min="0"') +
					'<div style="display:flex;gap:8px;align-items:end"><button class="btn primary" type="submit">Ya está en ' + esc(t.hacia) + '</button></div></form>' +
					'<form data-op-form="tarea-cancelar" class="op-form" style="padding-top:0;grid-template-columns:minmax(220px,1fr) auto"><input type="hidden" name="id" value="' + t.id + '">' +
					Op.campo('Si no hay que hacerla: motivo', 'motivo', 'text', '', ' required') + '<button class="btn" type="submit">Cancelar la tarea</button></form>' +
					'<div style="padding:0 16px 12px;font-size:12px;color:var(--mut)">Lo normal es que la cierre el patinador o el montacarguista desde el celular. Vacío = se llevó todo (' + esc(t.texto) + ').' +
					(t.mueve ? ' Se registra el traslado en el kardex y se abre un conteo del destino.' : ' El kardex ya lo tiene en el destino: solo falta llevarlo.') + '</div>';
			}
			return fila;
		});
		h += P.caja('Reubicar', '<div style="padding:8px 16px 0;color:var(--mut);font-size:13px">Producto fuera de su lugar que reportó el contador y devoluciones clasificadas que hay que llevar a su sitio. Las ven el patinador y el montacarguista en «Mover».</div>' +
			Op.tabla([['Viene de'], ['Producto'], ['De → a'], ['Cantidad', 'right'], ['Pidió'], ['Desde'], ['']], filasT, 'Nada por reubicar.') +
			(R.puedeMover ? '<form data-op-form="tarea-reportar" class="op-form" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr));border-top:1px solid var(--line)">' +
				Op.campo('Producto fuera de lugar en', 'desde', 'text', '', ' required placeholder="Ubicación"') + Op.campo('SKU o EAN', 'sku', 'text', '', ' required') +
				Op.campo('Cajas', 'cajas', 'number', '', ' min="0"') + Op.campo('Unidades sueltas', 'unidades', 'number', '', ' min="0"') +
				Op.campo('Va a (opcional)', 'hacia', 'text', '', ' placeholder="Su posición de picking"') + Op.campo('Nota', 'nota', 'text', '') +
				'<div style="display:flex;gap:8px;align-items:end"><button class="btn" type="submit">Crear tarea</button></div></form>' : ''),
			tps.length + ' pendiente(s)');
		// Pedir y encontrado
		if (R.puedeMover) {
			var ubics = [['', '—']].concat(d.ubicaciones.map(function (c) { return [c, c]; }));
			h += P.caja('Pedir un conteo', '<form data-op-form="cont-pedir" class="op-form" style="grid-template-columns:repeat(auto-fill,minmax(190px,1fr))">' +
				Op.select('Ubicación', 'ubicacion', ubics, '') + Op.campo('SKU o EAN', 'sku', 'text', '') +
				'<div style="display:flex;gap:8px;align-items:end"><button class="btn primary" type="submit">Pedir conteo</button></div></form>' +
				'<div style="padding:0 16px 12px;font-size:12px;color:var(--mut)">Solo la ubicación: todo lo que tiene. Solo el SKU: en todas sus ubicaciones. Los dos: ese producto ahí (aunque el sistema diga que no hay).</div>', '') +
				P.caja('Encontré un producto que no está en la lista', '<form data-op-form="cont-hallazgo" class="op-form" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))">' +
				Op.select('Ubicación', 'ubicacion', ubics, '') + Op.campo('SKU o EAN', 'sku', 'text', '', ' required') + Op.campo('Lote (si maneja)', 'lote', 'text', '') +
				Op.campo('Cajas', 'cajas', 'number', '', ' min="0"') + Op.campo('Unidades sueltas', 'unidades', 'number', '', ' min="0"') +
				'<div style="display:flex;gap:8px;align-items:end"><button class="btn" type="submit">Registrar</button></div></form>' +
				'<div style="padding:0 16px 12px;font-size:12px;color:var(--mut)">Queda como un conteo más: si no cuadra con el sistema, se pide el 2.º conteo y luego la aprobación.</div>', '');
		}
		// Plan
		if (R.puedeAdmin) {
			h += P.caja('Plan de conteo', '<div style="padding:8px 16px 0;color:var(--mut);font-size:13px">Cada día se eligen las líneas (ubicación + producto) que tocan: primero las de saldo imposible, luego las que nunca se han contado y luego las que llevan más tiempo. ' +
				'Clase por rotación de los últimos 30 días: <b>A</b> = el 80 % de lo que sale, <b>B</b> = el siguiente 15 %, <b>C</b> = el resto. Hoy: A ' + IDG.n(r.clases.A) + ' · B ' + IDG.n(r.clases.B) + ' · C ' + IDG.n(r.clases.C) + ' líneas.</div>' +
				'<form data-op-form="cont-plan" class="op-form" style="grid-template-columns:repeat(auto-fill,minmax(150px,1fr))">' +
				'<label style="display:flex;gap:6px;align-items:center;font-size:13px;font-weight:600"><input type="checkbox" name="activo"' + (pl.activo ? ' checked' : '') + '> Plan diario activo</label>' +
				Op.campo('Líneas por día', 'porDia', 'number', pl.porDia, ' min="1" max="500" required') + Op.campo('Clase A cada (días)', 'diasA', 'number', pl.dias.A, ' min="1" max="365" required') +
				Op.campo('Clase B cada (días)', 'diasB', 'number', pl.dias.B, ' min="1" max="365" required') + Op.campo('Clase C cada (días)', 'diasC', 'number', pl.dias.C, ' min="1" max="365" required') +
				'<div style="display:flex;gap:8px;align-items:end"><button class="btn primary" type="submit">Guardar plan</button></div></form>', '');
		}
		if ((d.tareasRecientes || []).length) {
			h += P.caja('Reubicaciones de los últimos 7 días', Op.tabla([['Cerrada'], ['Producto'], ['De → a'], ['Cantidad', 'right'], ['Resultado'], ['Quién'], ['Nota']], d.tareasRecientes.map(function (t) {
				return [Op.fecha(t.cerrada), '<b class="mono">' + esc(t.sku) + '</b> ' + esc(t.descripcion || ''), esc(t.desde) + ' → ' + esc(t.hacia), esc(t.hechaTexto || t.texto),
					t.estado === 'hecha' ? Op.chip('hecha', C.ok) : Op.chip('cancelada', C.mut), esc(t.cerradoPor || ''), esc(t.nota || '')];
			})), d.tareasRecientes.length + '');
		}
		if (d.recientes.length) {
			h += P.caja('Últimos 7 días', Op.tabla([['Cerrado'], ['Ubicación'], ['Producto'], ['Resultado'], ['Diferencia', 'right'], ['Contó'], ['Cerró'], ['Nota']], d.recientes.map(function (x) {
				return [Op.fecha(x.cerradoAt), '<b class="mono">' + esc(x.ubicacion) + '</b>', '<b class="mono">' + esc(x.sku) + '</b> ' + esc(x.descripcion || ''), chipDe(EST_CONT, x.estado),
					x.estado === 'cancelado' ? '—' : difCelda(x), esc(x.contadoPor || '—'), esc(x.cerradoPor || ''), esc(x.nota || '')];
			})), d.recientes.length + '');
		}
		return h;
	}

	function pintar(d) {
		if (!R) return '';
		var t = Op.ui.tab || 'existencias';
		return Op.cabeza('Inventario', 'Existencias por ubicación, kardex y movimientos (WMS fase 1)', '<a class="btn sm" href="' + IDG.panel.cfg.rutas.modulo + '/configuracion">Maestro de productos en Configuración</a>') + tabs() +
			'<div class="op-stack">' + (t === 'existencias' && Array.isArray(d.porProducto) ? existencias(d) : t === 'kardex' && Array.isArray(d.movimientos) ? kardex(d) : t === 'movimiento' ? movimiento() :
				t === 'ubicaciones' && Array.isArray(d.ubicaciones) ? ubicaciones(d) : t === 'productos' && Array.isArray(d.items) ? productos(d) : t === 'reabasto' && Array.isArray(d.tareas) ? reabasto(d) : t === 'conteos' && d.conteos ? conteos(d) : t === 'ubicar' && Array.isArray(d.lineas) ? ubicar(d) : t === 'carga' ? carga() : '<div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div>') + '</div>';
	}

	// ─── Acciones ─────────────────────────────────────────────────────────
	function api(r, datos, metodo) { return IDG.api(base + '/' + r, datos, metodo); }
	function csv(filas) {
		// Celda segura: un texto que empieza con = + - @ no se interpreta como fórmula en Excel.
		var celda = function (v) { var s = v === null || v === undefined ? '' : String(v); if (/^[=+\-@\t\r]/.test(s)) s = "'" + s; return '"' + s.replace(/"/g, '""') + '"'; };
		return '﻿' + filas.map(function (f) { return f.map(celda).join(';'); }).join('\r\n');
	}
	function descargar(nombre, texto) {
		var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([texto], { type: 'text/csv;charset=utf-8' })); a.download = nombre; document.body.appendChild(a); a.click(); a.remove();
	}
	function etiquetas(lista) {
		if (!window.QRCode) { IDG.toast('No se cargó la librería de QR.', 'error'); return; }
		var qr = function (t) {
			var q = window.QRCode.create(t, { errorCorrectionLevel: 'M' }), n = q.modules.size, dd = q.modules.data, s = 4, r = [];
			for (var y = 0; y < n; y++) for (var x = 0; x < n; x++) if (dd[y * n + x]) r.push('<rect x="' + (x + 2) + '" y="' + (y + 2) + '" width="1.05" height="1.05"/>');
			return '<svg viewBox="0 0 ' + (n + s) + ' ' + (n + s) + '" width="150" height="150"><g fill="#000">' + r.join('') + '</g></svg>';
		};
		var w = window.open('', '_blank');
		if (!w) { IDG.toast('Permite las ventanas emergentes para imprimir.', 'warn'); return; }
		w.document.write('<!doctype html><meta charset="utf-8"><title>Etiquetas de ubicación</title><style>body{font-family:system-ui,sans-serif;margin:10mm}.g{display:grid;grid-template-columns:repeat(3,1fr);gap:6mm}.e{border:1px solid #999;border-radius:3mm;padding:4mm;text-align:center;break-inside:avoid}.c{font:800 22pt/1.1 monospace;margin-top:2mm}.t{font-size:9pt;color:#555}</style><div class="g">' +
			lista.map(function (u) { return '<div class="e">' + qr('UBI:' + u.codigo) + '<div class="c">' + esc(u.codigo) + '</div><div class="t">' + esc(R.tiposUbicacion[u.tipo] || u.tipo) + (u.familia ? ' · ' + esc(u.familia) : '') + '</div></div>'; }).join('') + '</div><script>window.onload=function(){window.print()}<\/script>');
		w.document.close();
	}

	var acciones = {
		buscar: function (f) { ui.q = (f.q || '').trim(); ui.abiertos = {}; Op.recargar(); },
		'buscar-limpiar': function () { ui.q = ''; Op.recargar(); },
		'buscar-ubic': function (f) { ui.ubicQ = (f.q || '').trim(); Op.recargar(); },
		'buscar-ubic-limpiar': function () { ui.ubicQ = ''; Op.recargar(); },
		'buscar-prod': function (f) { ui.prodQ = (f.q || '').trim(); Op.recargar(); },
		'buscar-prod-limpiar': function () { ui.prodQ = ''; Op.recargar(); },
		filtrar: function (f) { ui.k = { sku: f.sku, ubicacion: f.ubicacion, tipo: f.tipo, desde: f.desde, hasta: f.hasta, usuario: f.usuario }; Op.recargar(); },
		'filtrar-limpiar': function () { ui.k = {}; Op.recargar(); },
		vista: function (ds) { ui.vista = ds.v; Op.pintar(); },
		abrir: function (ds) { ui.abiertos[ds.k] = !ui.abiertos[ds.k]; if (ui.abiertos[ds.k]) delete ui.movsSku[ds.k]; Op.pintar(); },
		'ver-kardex': function (ds) { ui.k = { sku: ds.k }; Op.ui.tab = 'kardex'; Op.datos = {}; Op.pintar(); Op.recargar(); },
		exportar: function () {
			var d = Op.datos, filas = [['SKU', 'Descripción', 'Ubicación', 'Lote', 'Vence', 'Estado', 'Unidades', 'Cajas + unidades']];
			d.porProducto.forEach(function (g) { g.saldos.forEach(function (s) { filas.push([s.sku, s.descripcion || '', s.ubicacion, s.lote || '', s.vence || '', s.estado, s.cantidad, s.texto]); }); });
			descargar('existencias-' + new Date().toISOString().slice(0, 10) + '.csv', csv(filas));
		},
		preparar: function (ds) { ui.mov = { tipo: ds.tipo, sku: ds.sku, desde: ds.desde, lote: ds.lote }; ui.clave = null; Op.ui.tab = 'movimiento'; Op.pintar(); window.scrollTo(0, 0); },
		mover: function (f) {
			var d = { tipo: f.tipo, sku: f.sku, desde: f.desde, hacia: f.hacia, lote: f.lote, vence: f.vence, motivo: f.motivo, cajas: f.cajas ? +f.cajas : null, unidades: f.unidades ? +f.unidades : null };
			if (f.tipo !== 'bloqueo' && f.tipo !== 'desbloqueo' && !d.cajas && !d.unidades) { IDG.toast('Escribe la cantidad (cajas y/o unidades).', 'warn'); return; }
			// La misma clave en el reintento (sin señal, doble clic): el servidor no lo aplica dos veces.
			var firma = JSON.stringify(d);
			if (!ui.clave || ui.clave.firma !== firma) ui.clave = { firma: firma, k: nuevaClave() };
			d.clave = ui.clave.k;
			Op.accion('inventario/movimientos', d).then(function (r) {
				ui.clave = null; ui.mov = { tipo: d.tipo };
				IDG.$$('[data-keep]', P.vista).forEach(function (x) { if (x.tagName === 'INPUT') x.value = ''; });
				if (r && (r.saldoDesde !== null || r.saldoHacia !== null)) IDG.toast('Saldo origen: ' + (r.saldoDesde === null ? '—' : r.saldoDesde) + ' · destino: ' + (r.saldoHacia === null ? '—' : r.saldoHacia), 'ok');
			}).catch(function () { /* el mensaje ya se mostró; la clave se conserva para reintentar */ });
		},
		motivos: function (f) {
			var l = String(f.motivos || '').split('\n').map(function (x) { return x.trim(); }).filter(Boolean);
			api('inventario/motivos', { motivos: l }).then(function (r) { R.motivos = r.motivos; IDG.toast(r.mensaje, 'ok'); Op.pintar(); }).catch(function (e) { IDG.toast(e.message, 'error'); });
		},
		recalcular: function (ds, el) { el.disabled = true; el.textContent = 'Recalculando…'; Op.accion('inventario/recalcular-marbetes', {}).catch(function () { el.disabled = false; }); },
		verificar: function () { api('inventario/verificar').then(function (r) { ui.verif = r; Op.pintar(); }).catch(function (e) { IDG.toast(e.message, 'error'); }); },
		subir: function (ds) { var i = IDG.$('#inv-file-' + ds.cual); if (i) i.click(); },
		'ubic-nueva': function () { ui.nuevaUbic = true; ui.editUbic = null; Op.pintar(); },
		'ubic-editar': function (ds) { ui.editUbic = Op.datos.ubicaciones.find(function (u) { return u.id === +ds.id; }); ui.nuevaUbic = false; Op.pintar(); window.scrollTo(0, 0); },
		'ubic-cancelar': function () { ui.editUbic = null; ui.nuevaUbic = false; Op.pintar(); },
		ubicacion: function (f) {
			var e = ui.editUbic, d = { codigo: f.codigo, tipo: f.tipo, estado: f.estado, capacidad: f.capacidad ? +f.capacidad : null, skuFijo: f.skuFijo, familiaId: f.familiaId ? +f.familiaId : null };
			Op.accion(e ? 'inventario/ubicaciones/' + e.id : 'inventario/ubicaciones', d, e ? 'PUT' : 'POST').then(function () { ui.editUbic = null; ui.nuevaUbic = false; }).catch(function () { /* */ });
		},
		'ubic-importar': function () { Op.accion('inventario/ubicaciones/importar', {}).then(function (r) { ui.previaUbic = null; (r.avisos || []).forEach(function (a) { IDG.toast(a, 'warn'); }); }).catch(function () { /* */ }); },
		'ubic-descartar': function () { ui.previaUbic = null; Op.pintar(); },
		etiquetas: function () { etiquetas(Op.datos.ubicaciones || []); },
		'prod-editar': function (ds) { ui.editProd = Op.datos.items.find(function (p) { return p.sku === ds.sku; }); Op.pintar(); window.scrollTo(0, 0); },
		'prod-cancelar': function () { ui.editProd = null; Op.pintar(); },
		producto: function (f) {
			var e = ui.editProd;
			Op.accion('inventario/productos/' + enc(e.sku), { ean: f.ean || '', manejaLote: !!f.manejaLote, manejaVencimiento: !!f.manejaVencimiento, activo: !!f.activo }, 'PUT').then(function () { ui.editProd = null; }).catch(function () { /* */ });
		},
		'carga-confirmar': function (ds, el) {
			el.disabled = true; el.textContent = 'Cargando…';
			Op.accion('inventario/carga', {}).then(function () { ui.previaCarga = null; Op.pintar(); }).catch(function () { el.disabled = false; });
		},
		'carga-descartar': function () { ui.previaCarga = null; Op.pintar(); },

		// Reabastecimiento
		'cont-abrir': function (ds) { ui.cont.abierta = ui.cont.abierta === +ds.id ? null : +ds.id; Op.pintar(); },
		'cont-contar': function (f) {
			Op.accion('inventario/conteos/' + f.id + '/contar', { cajas: f.cajas === null ? null : +f.cajas, unidades: f.unidades === null ? null : +f.unidades })
				.then(function () { ui.cont.abierta = null; }).catch(function () { /* */ });
		},
		'cont-cancelar': function (f) { Op.accion('inventario/conteos/' + f.id + '/cancelar', { motivo: f.motivo }).then(function () { ui.cont.abierta = null; }).catch(function () { /* */ }); },
		'cont-aprobar': function (ds) { Op.accion('inventario/conteos/' + ds.id + '/aprobar', {}).then(function () { delete ui.cont.marcadas[ds.id]; }).catch(function () { /* */ }); },
		'cont-rechazo': function (ds) { ui.cont.rechazo = ui.cont.rechazo === +ds.id ? null : +ds.id; Op.pintar(); },
		'cont-rechazar': function (f) { Op.accion('inventario/conteos/' + f.id + '/rechazar', { nota: f.nota, recontar: !!f.recontar }).then(function () { ui.cont.rechazo = null; }).catch(function () { /* */ }); },
		'cont-aprobar-marcados': function () {
			var ids = (Op.datos.porAprobar || []).filter(function (x) { return ui.cont.marcadas[x.id]; }).map(function (x) { return x.id; });
			if (!ids.length) { IDG.toast('Marca las líneas que quieres aprobar.', 'warn'); return; }
			if (!confirm('¿Aprobar ' + ids.length + ' ajuste(s)? Se registran en el kardex.')) return;
			Op.accion('inventario/conteos/aprobar', { ids: ids }).then(function () { ui.cont.marcadas = {}; }).catch(function () { /* */ });
		},
		'cont-pedir': function (f) { Op.accion('inventario/conteos/pedir', { ubicacion: f.ubicacion, sku: f.sku }).catch(function () { /* */ }); },
		'cont-hallazgo': function (f) {
			Op.accion('inventario/conteos/hallazgo', { ubicacion: f.ubicacion, sku: f.sku, lote: f.lote, cajas: f.cajas === null ? null : +f.cajas, unidades: f.unidades === null ? null : +f.unidades }).catch(function () { /* */ });
		},
		'cont-plan': function (f) { Op.accion('inventario/conteos/plan', { activo: !!f.activo, porDia: +f.porDia, diasA: +f.diasA, diasB: +f.diasB, diasC: +f.diasC }).catch(function () { /* */ }); },
		'ubic-abrir': function (ds) { ui.ubic.abierta = ui.ubic.abierta === +ds.i ? null : +ds.i; Op.pintar(); },
		'ubic-tarea-abrir': function (ds) { ui.ubic.tarea = ui.ubic.tarea === +ds.id ? null : +ds.id; Op.pintar(); },
		'ubic-tarea': function (f) {
			var l = (Op.datos.lineas || [])[+f.i], hacia = (f.otra || '').trim() || f.hacia;
			if (!l || !hacia) { IDG.toast('Elige o escribe la ubicación de destino.', 'warn'); return; }
			Op.accion('inventario/ubicar/tareas', { desde: l.desde, sku: l.sku, lote: l.lote || '', cantidad: +f.cantidad, hacia: hacia }).then(function () { ui.ubic.abierta = null; }).catch(function () { /* */ });
		},
		'ubic-generar': function () {
			if (!confirm('¿Crear una tarea por cada línea, a su ubicación sugerida?')) return;
			Op.accion('inventario/ubicar/generar', {}).catch(function () { /* */ });
		},
		'tarea-abrir': function (ds) { ui.cont.tarea = ui.cont.tarea === +ds.id ? null : +ds.id; Op.pintar(); },
		'tarea-hecha': function (f) {
			Op.accion('inventario/tareas/' + f.id + '/hecha', { cajas: f.cajas === null ? null : +f.cajas, unidades: f.unidades === null ? null : +f.unidades }).then(function () { ui.cont.tarea = null; ui.ubic.tarea = null; }).catch(function () { /* */ });
		},
		'tarea-cancelar': function (f) { Op.accion('inventario/tareas/' + f.id + '/cancelar', { motivo: f.motivo }).then(function () { ui.cont.tarea = null; ui.ubic.tarea = null; }).catch(function () { /* */ }); },
		'tarea-reportar': function (f) {
			Op.accion('inventario/tareas', { desde: f.desde, sku: f.sku, hacia: f.hacia, nota: f.nota, cajas: f.cajas === null ? null : +f.cajas, unidades: f.unidades === null ? null : +f.unidades }).catch(function () { /* */ });
		},
		'cont-generar': function () { Op.accion('inventario/conteos/generar', {}).catch(function () { /* */ }); },
		'reab-abrir': function (ds) { ui.reab.abierta = ui.reab.abierta === +ds.id ? null : +ds.id; Op.pintar(); },
		'reab-generar': function () { Op.accion('inventario/reabasto/generar', {}).catch(function () { /* */ }); },
		'reab-hecha': function (f) {
			Op.accion('inventario/reabasto/tareas/' + f.id + '/hecha', { cajas: f.cajas ? +f.cajas : null, unidades: f.unidades ? +f.unidades : null }).then(function () { ui.reab.abierta = null; }).catch(function () { /* */ });
		},
		'reab-cancelar': function (f) { Op.accion('inventario/reabasto/tareas/' + f.id + '/cancelar', { motivo: f.motivo }).then(function () { ui.reab.abierta = null; }).catch(function () { /* */ }); },
		'reab-punto': function (f) {
			if (!f.ubicacion || !f.sku) { IDG.toast('Elige la posición y escribe el SKU.', 'warn'); return; }
			Op.accion('inventario/reabasto/puntos', { ubicacion: f.ubicacion, sku: f.sku, minimo: +f.minimo, maximo: +f.maximo, unidad: f.unidad }).then(function () { ui.reab.editPunto = null; }).catch(function () { /* */ });
		},
		'reab-punto-editar': function (ds) { ui.reab.editPunto = Op.datos.puntos.find(function (p) { return p.id === +ds.id; }); Op.pintar(); },
		'reab-punto-cancelar': function () { ui.reab.editPunto = null; Op.pintar(); },
		'reab-punto-quitar': function (ds) {
			var p = Op.datos.puntos.find(function (x) { return x.id === +ds.id; });
			if (!p || !window.confirm('¿Quitar el mínimo y máximo de ' + p.sku + ' en ' + p.ubicacion + '? Sus tareas pendientes se cancelan.')) return;
			Op.accion('inventario/reabasto/puntos/' + p.id, {}, 'DELETE').catch(function () { /* */ });
		},
		'reab-dias': function (f) { Op.accion('inventario/reabasto/dias', { minimo: +f.diasMin, maximo: +f.diasMax }).then(function () { if (ui.reab.sug) acciones['reab-sugerir'](); }).catch(function () { /* */ }); },
		'reab-sugerir': function () {
			ui.reab.cargandoSug = true; Op.pintar();
			api('inventario/reabasto/sugerencias').then(function (r) {
				ui.reab.sug = r; ui.reab.cargandoSug = false; ui.reab.marcadas = {};
				r.items.forEach(function (x) { if (!x.actual) ui.reab.marcadas[x.ubicacion + '|' + x.sku] = true; });
				Op.pintar();
			}).catch(function (e) { ui.reab.cargandoSug = false; IDG.toast(e.message, 'error'); Op.pintar(); });
		},
		'reab-guardar-sug': function () {
			var l = (ui.reab.sug ? ui.reab.sug.items : []).filter(function (x) { return ui.reab.marcadas[x.ubicacion + '|' + x.sku]; })
				.map(function (x) { return { ubicacion: x.ubicacion, sku: x.sku, minimo: x.minimo, maximo: x.maximo }; });
			if (!l.length) { IDG.toast('Marca al menos una fila.', 'warn'); return; }
			Op.accion('inventario/reabasto/puntos/varios', { puntos: l }).then(function () { ui.reab.sug = null; ui.reab.marcadas = {}; }).catch(function () { /* */ });
		},
	};

	// Al cambiar de pestaña se pide su JSON (Op solo repinta).
	P.raiz.addEventListener('click', function (ev) { if (ev.target.closest('[data-op-tab]')) { Op.datos = {}; Op.pintar(); Op.recargar(); } });
	P.raiz.addEventListener('change', function (ev) {
		var t = ev.target;
		if (t.dataset && t.dataset.reabMarca) { ui.reab.marcadas[t.dataset.reabMarca] = t.checked; Op.pintar(); return; }
		if (t.dataset && t.dataset.contMarca) { ui.cont.marcadas[t.dataset.contMarca] = t.checked; Op.pintar(); return; }
		if (t.dataset && 'contTodos' in t.dataset) { ui.cont.marcadas = {}; if (t.checked) (Op.datos.porAprobar || []).forEach(function (x) { ui.cont.marcadas[x.id] = true; }); Op.pintar(); return; }
		if (t.dataset && t.dataset.opCambio === 'tipo') { ui.mov = Op.leer(t.form); ui.clave = null; Op.pintar(); return; }
		if (t.id !== 'inv-file-ubic' && t.id !== 'inv-file-carga' || !t.files[0]) return;
		var cual = t.id === 'inv-file-ubic' ? 'ubic' : 'carga', fd = new FormData(); fd.append('archivo', t.files[0]);
		ui.subiendo = cual; Op.pintar();
		api(cual === 'ubic' ? 'inventario/ubicaciones/leer' : 'inventario/carga/leer', fd).then(function (r) {
			ui.subiendo = false;
			if (cual === 'ubic') ui.previaUbic = r; else ui.previaCarga = r;
			Op.pintar();
		}).catch(function (e) { ui.subiendo = false; IDG.toast(e.message, 'error'); Op.pintar(); });
	});

	api('inventario').then(function (r) {
		R = r;
		Op.ui.tab = 'existencias';
		Op.iniciar(ruta, pintar, acciones);
	}).catch(function (e) { P.vista.innerHTML = '<div class="panel"><div class="alert warn">' + esc(e.message) + '</div></div>'; });
})();
