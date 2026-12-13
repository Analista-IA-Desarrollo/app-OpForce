/*
 * INDEGA nativo · Marbetes (port de mod-membretes.tsx + complementar-marbete.tsx).
 * Marbetes del turno con filtros (estado, carga, fecha, familia, búsqueda), detalle con el checklist,
 * asignar / quitar armador, cambiar el estado (uno o varios: pendiente, completado, cancelado), cancelar,
 * complementar y resolver incidencias.
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, esc = IDG.esc;
	var LAB = { pending: 'Pendiente', active: 'En proceso', completed: 'Completado', cancelled: 'Cancelado' };
	var COL = { pending: 'var(--s-idle)', active: 'var(--s-active)', completed: 'var(--s-done)', cancelled: 'var(--s-inc)' };
	var ui = { estado: 'all', buscar: '', carga: 'all', fecha: 'all', familia: 'all', orden: 'code', asc: true, abierto: null, comp: null, sel: {}, pop: null, popQ: '' };
	// Estados que el administrador puede poner a mano (menú del chip de estado y acciones en lote).
	var MANUAL = [['pending', 'Pendiente', 'Vuelve a la cola, sin armador ni avance'], ['completed', 'Completado', 'Se da por armado (productos listos)'], ['cancelled', 'Cancelado', 'Sale de la cola; el inventario se devuelve']];

	P.vista.innerHTML = '<style>' + [
		'html .trazo .mb-chip{display:inline-flex;align-items:center;gap:5px;font-size:11.5px;padding:4px 10px 4px 8px;border-radius:20px;font-weight:700;border:1px solid transparent;cursor:pointer;white-space:nowrap;font-family:inherit;transition:box-shadow .15s,border-color .15s}',
		'html .trazo .mb-chip:hover{box-shadow:0 0 0 3px color-mix(in srgb,currentColor 14%,transparent);border-color:color-mix(in srgb,currentColor 35%,transparent)}',
		'html .trazo .mb-chip i{width:7px;height:7px;border-radius:50%;background:currentColor;font-style:normal}',
		'html .trazo .mb-chip b{font-size:9px;opacity:.7;font-weight:400}',
		'html .trazo .mb-asig{display:inline-flex;align-items:center;gap:6px;white-space:nowrap;font-size:12px;font-weight:700;padding:6px 12px;border-radius:9px;border:1px dashed color-mix(in srgb,var(--accent) 55%,transparent);background:color-mix(in srgb,var(--accent) 6%,transparent);color:var(--accent);cursor:pointer;font-family:inherit}',
		'html .trazo .mb-asig:hover{background:color-mix(in srgb,var(--accent) 12%,transparent);border-style:solid}',
		'html .trazo .mb-ico{display:inline-grid;place-items:center;width:30px;height:30px;border-radius:9px;border:1px solid var(--line);background:var(--panel);color:var(--faint);cursor:pointer;font-size:13px;font-family:inherit}',
		'html .trazo .mb-ico:hover{color:var(--s-inc);border-color:color-mix(in srgb,var(--s-inc) 40%,transparent)}',
		'html .trazo .mb-ico.ver:hover{color:var(--accent);border-color:color-mix(in srgb,var(--accent) 40%,transparent)}',
		'html .trazo .mb-arm{display:inline-flex;align-items:center;gap:8px;white-space:nowrap}',
		'html .trazo .mb-av{width:26px;height:26px;border-radius:8px;display:inline-grid;place-items:center;color:#fff;font-size:11px;font-weight:800;flex:none}',
		'html .trazo .mb-pop{position:fixed;z-index:60;min-width:250px;max-width:320px;background:var(--panel);border:1px solid var(--line);border-radius:14px;box-shadow:0 18px 50px rgba(15,23,42,.22);padding:6px;animation:mbIn .12s ease-out}',
		'@keyframes mbIn{from{opacity:0;transform:translateY(-4px)}to{opacity:1;transform:none}}',
		'html .trazo .mb-pop h5{font-size:10.5px;text-transform:uppercase;letter-spacing:.06em;color:var(--faint);padding:8px 10px 6px;font-weight:700}',
		'html .trazo .mb-op{display:flex;align-items:center;gap:10px;width:100%;text-align:left;padding:8px 10px;border-radius:9px;border:0;background:transparent;cursor:pointer;color:var(--tx);font-family:inherit}',
		'html .trazo .mb-op:hover:not([disabled]){background:var(--panel2)}',
		'html .trazo .mb-op[disabled]{opacity:.45;cursor:not-allowed}',
		'html .trazo .mb-op .t{font-size:13px;font-weight:700}',
		'html .trazo .mb-op .s{font-size:11px;color:var(--faint);margin-top:1px}',
		'html .trazo .mb-op.on{background:color-mix(in srgb,var(--accent) 8%,transparent)}',
		'html .trazo .mb-pop input{width:100%;padding:8px 10px;border-radius:9px;border:1px solid var(--line2);background:var(--panel2);color:var(--tx);font:inherit;font-size:12.5px;margin-bottom:4px}',
		'html .trazo .mb-lista{max-height:290px;overflow:auto}',
		'html .trazo .mb-tag{font-size:10px;font-weight:700;padding:2px 7px;border-radius:20px;margin-left:auto;white-space:nowrap}',
		'html .trazo .mb-lote{position:sticky;top:8px;z-index:5;display:flex;align-items:center;gap:8px;flex-wrap:wrap;padding:10px 14px;margin-bottom:10px;border-radius:12px;background:var(--tx);color:var(--panel);box-shadow:0 10px 30px rgba(15,23,42,.25)}',
		'html .trazo .mb-lote button{font:inherit;font-size:12px;font-weight:700;padding:6px 12px;border-radius:8px;border:1px solid color-mix(in srgb,var(--panel) 25%,transparent);background:transparent;color:var(--panel);cursor:pointer;display:inline-flex;align-items:center;gap:6px}',
		'html .trazo .mb-lote button:hover{background:color-mix(in srgb,var(--panel) 12%,transparent)}',
		'html .trazo .mb-lote button i{width:8px;height:8px;border-radius:50%;font-style:normal;box-shadow:0 0 0 2px color-mix(in srgb,var(--panel) 55%,transparent)}',
		'html .trazo .mb-t tbody tr:hover{background:color-mix(in srgb,var(--accent) 3%,transparent)}',
		'html .trazo .mb-t input[type=checkbox]{width:16px;height:16px;accent-color:var(--accent);cursor:pointer}'
	].join('') + '</style><div id="m-kpis"></div><div id="m-barra"></div><div id="m-lote"></div><div id="m-tabla"></div><div id="m-pop"></div>';

	var fechaCorta = function (ms) { return ms ? new Date(ms).toLocaleString('es-CO', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : '—'; };
	var inicioDia = function (d) { var x = new Date(); x.setHours(0, 0, 0, 0); return x.getTime() - d * 86400000; };

	function cargas(ms) {
		var mapa = {};
		ms.forEach(function (m) {
			if (!m.cargaId) return;
			var c = mapa[m.cargaId] || (mapa[m.cargaId] = { id: String(m.cargaId), at: m.cargaAt || m.createdAt, archivo: m.cargaArchivo, total: 0, pendientes: 0 });
			c.total++; if (m.status === 'pending') c.pendientes++;
		});
		return Object.keys(mapa).map(function (k) { return mapa[k]; }).sort(function (a, b) { return (b.at || 0) - (a.at || 0); });
	}

	function filtrar(ms) {
		var q = ui.buscar.trim().toLowerCase(), qPlaca = IDG.placa(q).length >= 3 ? IDG.placa(q) : '';
		var desde = ui.fecha === 'hoy' ? inicioDia(0) : ui.fecha === 'ayer' ? inicioDia(1) : ui.fecha === '7d' ? inicioDia(7) : 0;
		var hasta = ui.fecha === 'ayer' ? inicioDia(0) : Infinity;
		var out = ms.filter(function (m) {
			if (ui.estado !== 'all' && m.status !== ui.estado) return false;
			if (ui.carga !== 'all' && String(m.cargaId) !== ui.carga) return false;
			if (ui.familia !== 'all' && m.zonaCode !== ui.familia) return false;
			var t = m.cargaAt || m.createdAt || 0;
			if (desde && (t < desde || t >= hasta)) return false;
			// La placa se compara normalizada: «xyz 789», «XYZ-789» y «xyz789» encuentran el mismo camión.
			if (q && [m.code, m.ruta, m.rutaNombre, m.pallet, m.armadorName, m.zonaCode, m.placa, m.camion].join(' ').toLowerCase().indexOf(q) < 0 && !(qPlaca && IDG.placa(m.placa).indexOf(qPlaca) >= 0)) return false;
			return true;
		});
		var k = ui.orden, s = ui.asc ? 1 : -1;
		var val = function (m) { return k === 'zona' ? m.zonaCode : k === 'armador' ? m.armadorName : k === 'creado' ? (m.cargaAt || m.createdAt) : k === 'totalUnits' ? m.totalUnits : m[k]; };
		return out.sort(function (a, b) { var x = val(a), y = val(b); return (x == null ? '' : x) > (y == null ? '' : y) ? s : (x == null ? '' : x) < (y == null ? '' : y) ? -s : 0; });
	}

	function kpi(lab, val, accent) { return '<div class="kpi"><div class="kpi-accent" style="background:' + accent + '"></div><div class="lab">' + lab + '</div><div class="val mono" style="font-size:22px">' + val + '</div></div>'; }

	function detalle(m) {
		var arm = m.armadorId ? P.persona(m.armadorId) : null;
		var datos = [['Código', m.code], ['Creado', fechaCorta(m.cargaAt || m.createdAt) + (m.cargaPorName ? ' · ' + m.cargaPorName : '')], ['Archivo de la carga', m.cargaArchivo || '—'],
			['Nombre de ruta', m.rutaNombre || '—'], ['Ruta/Trans', m.ruta || '—'], ['Placa', m.placa || '—'], ['Pallet', m.pallet ? m.pallet + (m.palletTotal ? ' de ' + m.palletTotal : '') : '—'],
			['Familia', m.zonaCode || '—'], ['Camión', m.camion || '—'], ['Fecha Entrega', m.fechaEntrega || '—'], ['Armador', arm ? arm.name : 'Sin asignar'], ['Estado', LAB[m.status]],
			['Origen', m.claimedAt ? 'Tomado por el armador' : m.armadorId ? 'Asignado por ' + (m.asignadoPorName || 'el supervisor') : 'En cola (sin tomar)']];
		if (m.startedAt) datos.push(['Inicio', IDG.hora(m.startedAt)]);
		if (m.finishedAt && m.durationMs) datos.push(['Tiempo efectivo', IDG.fmtDuracion((m.durationMs - (m.pauseMs || 0)) / 60000) + (m.pauseCount ? ' · ' + m.pauseCount + ' pausa(s)' : '')]);
		var ps = m.products || [], tot = ps.reduce(function (s, p) { return s + (p.cantidad || 0); }, 0);
		var puede = m.status !== 'completed' && m.status !== 'cancelled';
		var h = '<div style="padding:16px 20px;background:var(--panel2);border-bottom:1px solid var(--line)"><div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin-bottom:16px">' +
			datos.map(function (d) { return '<div><div style="font-size:10px;font-weight:600;color:var(--faint);text-transform:uppercase;letter-spacing:.04em;margin-bottom:2px">' + d[0] + '</div><div style="font-size:14px;font-weight:600">' + esc(d[1]) + '</div></div>'; }).join('') + '</div>' +
			'<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;flex-wrap:wrap"><div style="font-size:12px;font-weight:600;color:var(--faint)">Productos (' + ps.length + ' tipos, ' + tot + ' unidades)</div>' +
			(puede && !ui.comp ? '<button class="btn sm primary" data-acc="complementar" data-id="' + m.id + '" data-op>+ Complementar marbete</button>' : '') + '</div>' +
			IDG.avisoOperacion(m) + (puede ? formKit(m) : '');
		if (ui.comp && ui.comp.id === m.id) h += formComplementar(m);
		var th = function (t, al) { return '<th style="padding:8px 12px;text-align:' + (al || 'left') + ';font-size:10px;font-weight:600;color:var(--faint);text-transform:uppercase;letter-spacing:.04em">' + t + '</th>'; };
		h += ps.length ? '<div style="background:var(--bg);border-radius:8px;border:1px solid var(--line);overflow:hidden"><table style="width:100%;border-collapse:collapse;font-size:12px"><thead><tr style="border-bottom:1px solid var(--line)">' + th('Código') + th('Descripción') + th('Cantidad', 'right') + th('Estado') + '</tr></thead><tbody>' +
			ps.map(function (p, i) {
				var inc = p.status === 'incident', abierta = inc && !p.incidentResolvedAt;
				return '<tr style="' + (i < ps.length - 1 ? 'border-bottom:1px solid var(--line)' : '') + '"><td style="padding:8px 12px;font-weight:500" class="mono">' + esc(p.codigo) + '</td>' +
					'<td style="padding:8px 12px;color:var(--mut)">' + IDG.descripcion(p.descripcion) + (p.agregadoAt ? ' <span title="Agregado por ' + esc(p.agregadoPorName || 'el administrador') + '" style="margin-left:6px;font-size:10px;font-weight:800;color:#7C3AED;border:1px solid #7C3AED;border-radius:999px;padding:0 6px">AGREGADO</span>' : '') +
					(p.partes ? '<div class="mono" style="font-size:11px;color:var(--accent)">Puestas ' + p.partes.reduce(function (s, x) { return s + x.cantidad; }, 0) + ' de ' + p.cantidad + '</div>' : '') +
					(inc ? '<div style="font-size:11.5px;color:#DC2626;margin-top:2px">⚠ ' + esc(p.incidentNote || 'Incidencia') + (p.incidentResolvedAt ? ' <span style="color:var(--s-done)">· resuelta por ' + esc(p.incidentResolvedByName || '') + (p.incidentResolutionNote ? ': ' + esc(p.incidentResolutionNote) : '') + '</span>' : '') + '</div>' : '') + '</td>' +
					'<td style="padding:8px 12px;text-align:right;font-weight:800;font-size:14px" class="mono">' + p.cantidad + (p.cantidadReal != null && p.cantidadReal !== p.cantidad ? '<div style="font-size:10px;color:var(--faint)">real ' + p.cantidadReal + '</div>' : '') + '</td>' +
					'<td style="padding:8px 12px;font-size:11.5px;font-weight:600;color:' + (p.status === 'completed' ? 'var(--s-done)' : inc ? '#DC2626' : 'var(--faint)') + '">' + (inc ? '⚠ ' + esc(IDG.estadoProd(p)) : p.status === 'completed' ? '✓ Listo' : 'Pendiente') +
					(abierta ? ' <button class="btn sm" style="margin-left:6px" data-acc="resolver" data-id="' + p.id + '" data-op>Resolver</button>' : '') + '</td></tr>';
			}).join('') + '</tbody></table></div>'
			: '<div style="padding:20px;text-align:center;color:var(--faint);font-size:12px;background:var(--bg);border-radius:8px;border:1px solid var(--line)">Este marbete no tiene productos.</div>';
		return h + '</div>';
	}

	/** Kits y promociones: marcar el marbete como kit (tipo y cuántos) o volverlo normal. */
	function formKit(m) {
		var tipos = (P.estado.bodega && P.estado.bodega.kitTipos) || [];
		if (!tipos.length && m.tipo !== 'kit') return '';
		return '<div data-op style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:8px 0;font-size:12.5px"><span style="color:var(--faint)">Kit:</span>' +
			'<select class="idg-sel" id="kit-tipo-' + m.id + '" style="font-size:12px;padding:4px 8px"><option value="">Marbete normal</option>' + tipos.map(function (t) { return '<option value="' + esc(t.id) + '"' + (m.kitTipo === t.id ? ' selected' : '') + '>' + esc(t.nombre) + ' (' + t.minutos + ' min/kit)</option>'; }).join('') + '</select>' +
			'<input type="number" min="1" id="kit-n-' + m.id + '" value="' + (m.kits || '') + '" placeholder="¿cuántos?" style="width:90px;font-size:12px;padding:4px 8px;border-radius:6px;border:1px solid var(--line2);background:var(--panel2);color:var(--tx)">' +
			'<button class="btn sm" data-acc="kit" data-id="' + m.id + '">Guardar kit</button></div>';
	}
	function formComplementar(m) {
		var c = ui.comp;
		var pend = (m.products || []).filter(function (p) { return !p.status || p.status === 'pending'; });
		return '<form id="m-comp" class="panel" style="padding:14px;margin-bottom:12px"><div style="font-weight:700;margin-bottom:4px">Complementar ' + esc(m.code) + '</div>' +
			'<div style="font-size:12px;color:var(--mut);margin-bottom:10px">Agrega productos, cambia la cantidad o quita los que aún no se han marcado. ' + (m.armadorId ? 'El armador lo ve al instante en su checklist (marcado como AGREGADO).' : '') + '</div>' +
			(pend.length ? '<table class="tbl" style="margin-bottom:10px"><thead><tr><th>Código</th><th>Descripción</th><th style="width:110px">Cantidad</th><th style="width:70px">Quitar</th></tr></thead><tbody>' + pend.map(function (p) {
				return '<tr><td class="mono">' + esc(p.codigo) + '</td><td>' + esc(p.descripcion) + '</td><td><input type="number" min="1" name="cant" data-id="' + p.id + '" value="' + p.cantidad + '" class="idg-sel" style="width:90px"></td><td style="text-align:center"><input type="checkbox" name="quitar" value="' + p.id + '"></td></tr>';
			}).join('') + '</tbody></table>' : '') +
			'<div style="font-size:11.5px;font-weight:700;color:var(--faint);margin:6px 0">AGREGAR PRODUCTOS</div><div id="m-comp-nuevos">' + c.nuevos.map(function (n, i) {
				return '<div style="display:flex;gap:6px;margin-bottom:6px"><input class="idg-sel" name="n-cod" data-i="' + i + '" placeholder="Código" value="' + esc(n.codigo) + '" style="width:110px"><input class="idg-sel" name="n-desc" data-i="' + i + '" placeholder="Descripción" value="' + esc(n.descripcion) + '" style="flex:1"><input class="idg-sel" type="number" min="1" name="n-cant" data-i="' + i + '" placeholder="Cajas" value="' + esc(n.cantidad) + '" style="width:90px"></div>';
			}).join('') + '</div><button type="button" class="btn sm" data-acc="comp-fila">+ Otra fila</button>' +
			'<div style="display:flex;gap:8px;margin-top:12px"><button class="btn primary" type="submit">Guardar cambios</button><button class="btn" type="button" data-acc="comp-cerrar">Cancelar</button></div></form>';
	}

	function pintar(e) {
		var ms = e.marbetes || [], st = { total: ms.length, pending: 0, active: 0, completed: 0, cancelled: 0 };
		ms.forEach(function (m) { st[m.status]++; });
		IDG.$('#m-kpis').innerHTML = '<div class="kpis" style="grid-template-columns:repeat(5,1fr);margin-bottom:16px">' + kpi('Total', st.total, 'var(--accent)') + kpi('Pendientes', st.pending, 'var(--s-idle)') + kpi('En proceso', st.active, 'var(--s-active)') + kpi('Completados', st.completed, 'var(--s-done)') + kpi('Cancelados', st.cancelled, 'var(--s-inc)') + '</div>';

		var cs = cargas(ms), fams = Array.from(new Set(ms.map(function (m) { return m.zonaCode; }).filter(Boolean))).sort();
		var filtrando = ui.carga !== 'all' || ui.fecha !== 'all' || ui.familia !== 'all';
		var lista = filtrar(ms);
		var seg = function (nombre, ops, val) { return '<div class="orgselect">' + ops.map(function (o) { return '<button data-f="' + nombre + '" data-v="' + o[0] + '" class="' + (val === o[0] ? 'on' : '') + '">' + o[1] + '</button>'; }).join('') + '</div>'; };
		if (!IDG.$('#m-buscar')) {
			IDG.$('#m-barra').innerHTML = '<div class="panel" style="margin-bottom:12px"><div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:12px 16px"><span id="m-seg"></span>' +
				'<input type="text" id="m-buscar" placeholder="Buscar marbete, ruta, pallet, armador..." class="field-input idg-sel" style="flex:1;min-width:180px"><span id="m-cuenta" style="font-size:11px;color:var(--faint)"></span></div>' +
				'<div id="m-filtros" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;padding:0 16px 12px"></div></div>';
		}
		IDG.$('#m-seg').innerHTML = seg('estado', [['all', 'Todos'], ['pending', 'Pendiente'], ['active', 'En proceso'], ['completed', 'Completado'], ['cancelled', 'Cancelado']], ui.estado);
		IDG.$('#m-cuenta').textContent = lista.length + ' marbetes';
		IDG.$('#m-filtros').innerHTML = '<span style="font-size:11.5px;font-weight:700;color:var(--faint)">Carga</span><select data-f="carga" class="idg-sel" style="min-width:260px;max-width:420px"><option value="all">Todas las cargas (' + cs.length + ')</option>' +
			cs.map(function (c, i) { return '<option value="' + c.id + '" ' + (ui.carga === c.id ? 'selected' : '') + '>' + (i === 0 ? '★ Última · ' : '') + esc(fechaCorta(c.at)) + ' · ' + esc(c.archivo || 'carga') + ' · ' + c.total + ' marbetes' + (c.pendientes ? ' (' + c.pendientes + ' pend.)' : '') + '</option>'; }).join('') + '</select>' +
			(cs[0] && ui.carga !== cs[0].id ? '<button class="btn sm" data-acc="ultima" data-id="' + cs[0].id + '">Ver la última carga</button>' : '') +
			'<span style="font-size:11.5px;font-weight:700;color:var(--faint);margin-left:6px">Fecha</span>' + seg('fecha', [['all', 'Todas'], ['hoy', 'Hoy'], ['ayer', 'Ayer'], ['7d', '7 días']], ui.fecha) +
			'<span style="font-size:11.5px;font-weight:700;color:var(--faint);margin-left:6px">Familia</span><select data-f="familia" class="idg-sel" style="min-width:150px"><option value="all">Todas</option>' + fams.map(function (f) { return '<option ' + (ui.familia === f ? 'selected' : '') + '>' + esc(f) + '</option>'; }).join('') + '</select>' +
			(filtrando ? '<button class="btn sm ghost" data-acc="sin-filtros">Quitar filtros</button>' : '');

		var flecha = function (k) { return ui.orden === k ? (ui.asc ? ' ▲' : ' ▼') : ''; };
		var th = function (t, k, al) { return '<th ' + (k ? 'data-orden="' + k + '"' : '') + ' style="padding:10px 14px;text-align:' + (al || 'left') + ';font-size:11px;font-weight:600;color:var(--faint);text-transform:uppercase;letter-spacing:.04em;' + (k ? 'cursor:pointer' : '') + '">' + t + (k ? flecha(k) : '') + '</th>'; };
		var arms = P.armadores();
		var vivos = {}; ms.forEach(function (m) { vivos[m.id] = m; });
		Object.keys(ui.sel).forEach(function (k) { if (!vivos[k]) delete ui.sel[k]; });
		var visibles = lista.map(function (m) { return m.id; }), nSel = Object.keys(ui.sel).length;
		var todos = visibles.length && visibles.every(function (id) { return ui.sel[id]; });
		IDG.$('#m-lote').innerHTML = nSel ? '<div class="mb-lote" data-op><b style="font-size:13px;margin-right:4px">' + nSel + ' seleccionado' + (nSel === 1 ? '' : 's') + '</b><span style="opacity:.6;font-size:12px;margin-right:6px">Cambiar estado a:</span>' +
			MANUAL.map(function (o) { return '<button data-acc="lote" data-estado="' + o[0] + '"><i style="background:' + COL[o[0]] + '"></i>' + o[1] + '</button>'; }).join('') +
			'<button data-acc="lote-x" style="margin-left:auto;border:0;opacity:.75">Quitar selección ✕</button></div>' : '';
		var h = '<div class="panel" style="padding:0;overflow:hidden"><div style="overflow-x:auto"><table class="mb-t" style="width:100%;border-collapse:collapse;font-size:13px"><thead><tr style="border-bottom:2px solid var(--line);background:var(--panel2)">' +
			'<th style="padding:10px 6px 10px 16px;width:30px"><input type="checkbox" data-acc="sel-todos" title="Seleccionar los visibles"' + (todos ? ' checked' : '') + '></th>' +
			th('Código', 'code') + th('Familia', 'zona') + th('Armador', 'armador') + th('Estado', 'status') + th('Pallet', 'pallet') + th('Ruta', 'ruta') + th('Unids.', 'totalUnits', 'right') + th('Creado', 'creado') + th('', null, 'right') + '</tr></thead><tbody>';
		h += lista.map(function (m) {
			var arm = m.armadorId ? P.persona(m.armadorId) : null, abierto = ui.abierto === m.id, sel = !!ui.sel[m.id];
			var inc = (m.products || []).some(function (p) { return p.status === 'incident' && !p.incidentResolvedAt; });
			var armador = arm
				? '<span class="mb-arm"><span class="mb-av" style="background:' + esc(arm.color) + '">' + esc((arm.name || '?')[0]) + '</span><span style="font-size:12.5px;font-weight:600">' + esc(arm.name) + '</span>' +
					(m.status === 'active' ? '<button class="mb-ico" data-acc="quitar" data-id="' + m.id + '" title="Quitar armador (vuelve a la cola)" style="width:24px;height:24px;font-size:11px">↺</button>' : '') + '</span>'
				: m.status === 'pending' ? '<button class="mb-asig" data-acc="pop-asig" data-id="' + m.id + '" title="Asignar armador"><span style="font-size:14px;line-height:1">＋</span>Asignar</button>'
				: '<span style="font-size:12px;color:var(--faint)">—</span>';
			return '<tr data-abrir="' + m.id + '" style="border-bottom:1px solid var(--line);cursor:pointer;' + (sel ? 'background:color-mix(in srgb,var(--accent) 7%,transparent)' : abierto ? 'background:color-mix(in srgb,var(--accent) 4%,transparent)' : '') + '">' +
				'<td style="padding:10px 6px 10px 16px" data-noabrir><input type="checkbox" data-acc="sel" data-id="' + m.id + '"' + (sel ? ' checked' : '') + '></td>' +
				'<td style="padding:10px 14px;font-weight:700;white-space:nowrap" class="mono">' + esc(m.code) + (inc ? ' <span title="Incidencia abierta" style="color:var(--s-inc)">⚠</span>' : '') + (m.kit ? ' <span title="Kit ' + esc(m.kit.nombre) + ' × ' + m.kit.kits + '">🎁</span>' : '') + (m.bloqueo ? ' <span title="Bloqueado: ' + esc(m.bloqueo.motivo) + '" style="color:var(--s-inc)">⛔</span>' : '') + (m.pausedAt ? ' <span title="En pausa" style="color:var(--s-paused)">⏸</span>' : '') + '</td>' +
				'<td style="padding:10px 14px;font-size:12px" class="mono">' + esc(m.zonaCode || '—') + '</td>' +
				'<td style="padding:8px 14px" data-noabrir><span data-op>' + armador + '</span></td>' +
				'<td style="padding:10px 14px" data-noabrir><button class="mb-chip" data-acc="pop-estado" data-id="' + m.id + '" title="Cambiar estado" style="background:color-mix(in srgb,' + COL[m.status] + ' 13%,transparent);color:' + COL[m.status] + '"><i></i>' + LAB[m.status] + '<b>▼</b></button></td>' +
				'<td style="padding:10px 14px;font-size:12px;white-space:nowrap" class="mono">' + (m.pallet ? esc(m.pallet) + (m.palletTotal ? '/' + esc(m.palletTotal) : '') : '—') + '</td>' +
				'<td style="padding:10px 14px;font-size:12px;white-space:nowrap" class="mono">' + (m.rutaNombre ? '<div style="font-weight:800;font-size:13px;color:var(--tx)">' + esc(m.rutaNombre) + '</div>' : '') + '<div style="' + (m.rutaNombre ? 'color:var(--faint);font-size:11px' : '') + '">' + esc(m.ruta || '—') + '</div></td>' +
				'<td style="padding:10px 14px;text-align:right;font-weight:700" class="mono">' + (m.totalUnits > 0 ? '<span style="color:var(--accent)">' + m.totalUnits + '</span>' : '<span style="color:var(--faint)">0</span>') + '</td>' +
				'<td style="padding:10px 14px;font-size:12px;white-space:nowrap"><div style="font-weight:600">' + esc(fechaCorta(m.cargaAt || m.createdAt)) + '</div>' + (m.cargaArchivo ? '<div title="' + esc(m.cargaArchivo) + '" style="font-size:11px;color:var(--faint);max-width:170px;overflow:hidden;text-overflow:ellipsis">' + esc(m.cargaArchivo) + '</div>' : '') + '</td>' +
				'<td style="padding:10px 16px 10px 8px;text-align:right;white-space:nowrap" data-noabrir><span data-op style="display:inline-flex;gap:6px">' +
					(m.status === 'pending' || m.status === 'active' ? '<button class="mb-ico" data-acc="cancelar" data-id="' + m.id + '" title="Cancelar marbete">✕</button>' : '') +
					'<button class="mb-ico ver" data-abrir="' + m.id + '" title="' + (abierto ? 'Cerrar detalle' : 'Ver detalle') + '" style="' + (abierto ? 'color:var(--accent);border-color:color-mix(in srgb,var(--accent) 40%,transparent)' : '') + '">' + (abierto ? '▾' : '▸') + '</button></span></td></tr>' +
				(abierto ? '<tr><td colspan="10" style="padding:0">' + detalle(m) + '</td></tr>' : '');
		}).join('');
		if (!lista.length) h += '<tr><td colspan="10" style="padding:40px;text-align:center;color:var(--faint)">No se encontraron marbetes</td></tr>';
		h += '</tbody></table></div></div>';
		// No repintar la tabla mientras se edita un complemento (se perdería lo escrito).
		if (!ui.comp || !IDG.$('#m-comp')) IDG.$('#m-tabla').innerHTML = h;
		pintarPop();
	}

	// ─── Menús flotantes: estado y asignar armador ──────────────────────────
	function pintarPop() {
		var caja = IDG.$('#m-pop'), m = ui.pop && (P.estado.marbetes || []).find(function (x) { return x.id === ui.pop.id; });
		// El ancla se busca de nuevo: la tabla se repinta con cada cambio en vivo.
		var ancla = m && IDG.$('#m-tabla [data-acc="pop-' + ui.pop.tipo + '"][data-id="' + m.id + '"]');
		if (!m || !ancla) { ui.pop = null; caja.innerHTML = ''; return; }
		ui.pop.ancla = ancla;
		var h = '';
		if (ui.pop.tipo === 'estado') {
			h = '<h5>Estado de ' + esc(m.code) + '</h5>' + (m.status === 'active' ? '<div style="font-size:11.5px;color:var(--faint);padding:0 10px 6px">En proceso con ' + esc(m.armadorName || 'un armador') + '</div>' : '') +
				MANUAL.map(function (o) {
					var on = m.status === o[0];
					return '<button class="mb-op' + (on ? ' on' : '') + '" data-acc="estado" data-id="' + m.id + '" data-estado="' + o[0] + '"' + (on ? ' disabled' : '') + '><span style="width:10px;height:10px;border-radius:50%;background:' + COL[o[0]] + ';flex:none"></span><span><div class="t">' + o[1] + (on ? ' · actual' : '') + '</div><div class="s">' + o[2] + '</div></span></button>';
				}).join('');
		} else {
			var ocupados = {}; (P.estado.marbetes || []).forEach(function (x) { if (x.status === 'active' && x.armadorId) ocupados[x.armadorId] = x.code; });
			var q = ui.popQ.trim().toLowerCase();
			var lista = P.armadores().filter(function (a) { return !q || (a.name + ' ' + (a.zonaAsignadaCode || '')).toLowerCase().indexOf(q) >= 0; })
				.sort(function (a, b) { var fa = a.zonaAsignadaCode === m.zonaCode ? 0 : 1, fb = b.zonaAsignadaCode === m.zonaCode ? 0 : 1; return fa - fb || (ocupados[a.id] ? 1 : 0) - (ocupados[b.id] ? 1 : 0) || String(a.name).localeCompare(b.name); });
			h = '<h5>Asignar ' + esc(m.code) + ' · ' + esc(m.zonaCode || '') + '</h5><input id="m-pop-q" placeholder="Buscar armador…" value="' + esc(ui.popQ) + '" autocomplete="off"><div class="mb-lista" data-op>' +
				(lista.length ? lista.map(function (a) {
					var ocu = ocupados[a.id], misma = a.zonaAsignadaCode && a.zonaAsignadaCode === m.zonaCode;
					return '<button class="mb-op" data-acc="asignar-a" data-id="' + m.id + '" data-armador="' + a.id + '"' + (ocu ? ' disabled title="Termina primero ' + esc(ocu) + '"' : '') + '><span class="mb-av" style="background:' + esc(a.color) + '">' + esc((a.name || '?')[0]) + '</span><span style="min-width:0"><div class="t" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(a.name) + '</div><div class="s">' + (a.zonaAsignadaCode ? 'Familia ' + esc(a.zonaAsignadaCode) : 'Sin familia fija') + '</div></span>' +
						(ocu ? '<span class="mb-tag" style="background:color-mix(in srgb,var(--s-active) 14%,transparent);color:var(--s-active)">Ocupado</span>' : misma ? '<span class="mb-tag" style="background:color-mix(in srgb,var(--s-done) 14%,transparent);color:var(--s-done)">Su familia</span>' : '<span class="mb-tag" style="background:var(--panel2);color:var(--faint)">Libre</span>') + '</button>';
				}).join('') : '<div style="padding:14px 10px;font-size:12px;color:var(--faint)">No hay armadores' + (q ? ' con «' + esc(ui.popQ) + '»' : ' en el turno') + '.</div>') + '</div>';
		}
		var foco = document.activeElement && document.activeElement.id === 'm-pop-q';
		caja.innerHTML = '<div class="mb-pop">' + h + '</div>';
		posicionar();
		var inp = IDG.$('#m-pop-q');
		if (inp && (foco || !ui.pop.enfocado)) { inp.focus(); inp.setSelectionRange(inp.value.length, inp.value.length); ui.pop.enfocado = true; }
	}

	/** Pone el menú junto a su botón (debajo, o encima si no cabe); se llama también al hacer scroll. */
	function posicionar() {
		var pop = IDG.$('#m-pop .mb-pop');
		if (!pop || !ui.pop || !ui.pop.ancla) return;
		var r = ui.pop.ancla.getBoundingClientRect(), alto = pop.offsetHeight || 220;
		if (r.bottom < 0 || r.top > window.innerHeight) { cerrarPop(); return; }
		pop.style.top = (r.bottom + 6 + alto > window.innerHeight ? Math.max(8, r.top - alto - 6) : r.bottom + 6) + 'px';
		pop.style.left = Math.min(Math.max(8, r.left), window.innerWidth - pop.offsetWidth - 8) + 'px';
	}

	function abrirPop(tipo, el) {
		var id = +el.dataset.id;
		ui.pop = ui.pop && ui.pop.id === id && ui.pop.tipo === tipo ? null : { tipo: tipo, id: id };
		ui.popQ = '';
		pintarPop();
	}

	function cerrarPop() { if (ui.pop) { ui.pop = null; IDG.$('#m-pop').innerHTML = ''; } }

	var AVISO = {
		pending: ['¿Volver a pendiente?', 'Vuelve a la cola sin armador: se borra el avance de los productos, los tiempos, el recogido y la revisión. El inventario vuelve a descontar lo pedido.', 'Volver a pendiente'],
		completed: ['¿Marcar como completado?', 'Los productos que falten quedan listos. Si estaba en proceso se termina con sus tiempos; si nunca se empezó, queda con tiempo 0 (no cuenta en rendimiento).', 'Marcar completado'],
		cancelled: ['¿Cancelar?', 'Sale de la cola y queda como cancelado en el historial. Lo descontado del inventario vuelve.', 'Cancelar marbete']
	};

	function cambiarEstado(ids, estado) {
		var ms = (P.estado.marbetes || []).filter(function (m) { return ids.indexOf(m.id) >= 0 && m.status !== estado; });
		if (!ms.length) { IDG.toast('Ya están en ese estado.', 'warn'); return; }
		// Volver a pendiente uno que no tiene avance (pendiente/cancelado sin armar) no necesita confirmar.
		var sinRiesgo = estado === 'pending' && ms.every(function (m) { return m.status === 'cancelled' && !m.armadorId; });
		var a = AVISO[estado], titulo = ms.length > 1 ? a[0].replace('?', '') + ' ' + ms.length + ' marbetes?' : a[0].replace('?', '') + ' ' + ms[0].code + '?';
		(sinRiesgo ? Promise.resolve(true) : IDG.confirmar(titulo, a[1], a[2])).then(function (ok) {
			if (!ok) return;
			cerrarPop();
			P.accion('marbetes/estado', { ids: ms.map(function (m) { return m.id; }), estado: estado }).then(function () { if (ids.length > 1 || ui.sel[ids[0]]) ui.sel = {}; pintar(P.estado); }).catch(function () {});
		});
	}

	document.addEventListener('mousedown', function (ev) { if (ui.pop && !ev.target.closest('.mb-pop') && !ev.target.closest('[data-acc^="pop-"]')) cerrarPop(); });
	document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') cerrarPop(); });
	window.addEventListener('resize', cerrarPop);
	document.addEventListener('scroll', function () { if (ui.pop) window.requestAnimationFrame(posicionar); }, true);

	function leerNuevos() {
		IDG.$$('#m-comp [data-i]').forEach(function (el) { var n = ui.comp.nuevos[+el.dataset.i]; if (!n) return; n[{ 'n-cod': 'codigo', 'n-desc': 'descripcion', 'n-cant': 'cantidad' }[el.name]] = el.value; });
	}

	P.raiz.addEventListener('click', function (ev) {
		var f = ev.target.closest('[data-f]');
		if (f && f.tagName === 'BUTTON') { ui[f.dataset.f] = f.dataset.v; pintar(P.estado); return; }
		var o = ev.target.closest('[data-orden]');
		if (o) { if (ui.orden === o.dataset.orden) ui.asc = !ui.asc; else { ui.orden = o.dataset.orden; ui.asc = true; } pintar(P.estado); return; }
		var el = ev.target.closest('[data-acc]');
		if (el) {
			var acc = el.dataset.acc, id = +el.dataset.id;
			if (acc === 'pop-estado') abrirPop('estado', el);
			else if (acc === 'pop-asig') abrirPop('asig', el);
			else if (acc === 'estado') cambiarEstado([id], el.dataset.estado);
			else if (acc === 'lote') cambiarEstado(Object.keys(ui.sel).map(Number), el.dataset.estado);
			else if (acc === 'lote-x') { ui.sel = {}; pintar(P.estado); }
			else if (acc === 'sel') { if (el.checked) ui.sel[id] = true; else delete ui.sel[id]; pintar(P.estado); }
			else if (acc === 'sel-todos') { var marcar = el.checked; filtrar(P.estado.marbetes || []).forEach(function (m) { if (marcar) ui.sel[m.id] = true; else delete ui.sel[m.id]; }); pintar(P.estado); }
			else if (acc === 'asignar-a') { cerrarPop(); P.accion('marbetes/' + id + '/asignar', { armador: +el.dataset.armador }).catch(function () {}); }
			else if (acc === 'quitar') IDG.confirmar('¿Quitarle el marbete al armador?', 'Vuelve a la cola de su familia, sin tiempos.', 'Quitar').then(function (ok) { if (ok) P.accion('marbetes/' + id + '/desasignar'); });
			else if (acc === 'cancelar') IDG.confirmar('¿Cancelar el marbete?', 'Sale de la cola y queda como cancelado en el historial.', 'Cancelar marbete').then(function (ok) { if (ok) P.accion('marbetes/' + id + '/cancelar'); });
			else if (acc === 'resolver') {
				var nota = window.prompt('¿Cómo se resolvió? (opcional)', '');
				if (nota !== null) P.accion('productos/' + id + '/resolver', { nota: nota || null });
			} else if (acc === 'kit') {
				var tk = IDG.$('#kit-tipo-' + id), nk = IDG.$('#kit-n-' + id);
				P.accion('marbetes/' + id + '/kit', { tipo: tk && tk.value ? tk.value : null, kits: nk && nk.value ? +nk.value : null });
			} else if (acc === 'complementar') { ui.comp = { id: id, nuevos: [{ codigo: '', descripcion: '', cantidad: '' }] }; IDG.$('#m-tabla').innerHTML = ''; pintar(P.estado); }
			else if (acc === 'comp-fila') { leerNuevos(); ui.comp.nuevos.push({ codigo: '', descripcion: '', cantidad: '' }); IDG.$('#m-tabla').innerHTML = ''; pintar(P.estado); }
			else if (acc === 'comp-cerrar') { ui.comp = null; pintar(P.estado); }
			else if (acc === 'ultima') { ui.carga = el.dataset.id; ui.fecha = 'all'; pintar(P.estado); }
			else if (acc === 'sin-filtros') { ui.carga = ui.fecha = ui.familia = 'all'; pintar(P.estado); }
			return;
		}
		if (ev.target.closest('[data-noabrir]') && !ev.target.closest('span[data-abrir]')) return;
		var ab = ev.target.closest('[data-abrir]');
		if (ab && !ev.target.closest('#m-comp')) { var mid = +ab.dataset.abrir; ui.abierto = ui.abierto === mid ? null : mid; if (ui.comp && ui.comp.id !== ui.abierto) ui.comp = null; pintar(P.estado); }
	});
	P.raiz.addEventListener('change', function (ev) { var f = ev.target.closest('select[data-f]'); if (f) { ui[f.dataset.f] = f.value; pintar(P.estado); } });
	P.raiz.addEventListener('input', function (ev) {
		if (ev.target.id === 'm-buscar') { ui.buscar = ev.target.value; pintar(P.estado); }
		else if (ev.target.id === 'm-pop-q') { ui.popQ = ev.target.value; pintarPop(); }
	});
	P.raiz.addEventListener('submit', function (ev) {
		if (ev.target.id !== 'm-comp') return;
		ev.preventDefault(); leerNuevos();
		var m = (P.estado.marbetes || []).find(function (x) { return x.id === ui.comp.id; });
		var cantidades = {}, quitar = [];
		IDG.$$('#m-comp [name=cant]').forEach(function (x) { var p = (m.products || []).find(function (pp) { return pp.id === +x.dataset.id; }); if (p && +x.value !== p.cantidad && +x.value > 0) cantidades[x.dataset.id] = +x.value; });
		IDG.$$('#m-comp [name=quitar]:checked').forEach(function (x) { quitar.push(+x.value); });
		var agregar = ui.comp.nuevos.filter(function (n) { return n.codigo.trim() && +n.cantidad > 0; }).map(function (n) { return { codigo: n.codigo.trim(), descripcion: n.descripcion.trim(), cantidad: +n.cantidad }; });
		if (!agregar.length && !quitar.length && !Object.keys(cantidades).length) { IDG.toast('No hay cambios.', 'warn'); return; }
		P.accion('marbetes/' + ui.comp.id + '/complementar', { agregar: agregar, cantidades: cantidades, quitar: quitar }).then(function (r) {
			IDG.toast('Marbete complementado: ' + r.agregados + ' agregados, ' + r.cambiados + ' cambiados, ' + r.quitados + ' quitados.', 'ok');
			ui.comp = null; pintar(P.estado);
		});
	});

	P.pintar(pintar);
})();
