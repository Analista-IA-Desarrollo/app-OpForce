/*
 * INDEGA nativo · Familias (port de mod-zonas.tsx). Lista con KPIs y filtros; ficha lateral para
 * crear/editar: código, nombre, sector, prioridad, ritmo esperado (und/h) y reglas de clasificación
 * (SKU y patrones de descripción) con las que la Carga SAP reparte los marbetes.
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, esc = IDG.esc;
	var LAB = { idle: 'Pendiente', assigned: 'Asignada', active: 'En proceso', paused: 'Pausada', done: 'Completada', incident: 'Incidencia' };
	var COL = { idle: 'var(--s-idle)', assigned: 'var(--s-assigned)', active: 'var(--s-active)', paused: 'var(--s-paused)', done: 'var(--s-done)', incident: 'var(--s-inc)' };
	var ui = { sector: 'all', estado: 'all', buscar: '', orden: 'code', asc: true, sel: null, form: null };

	P.vista.innerHTML = '<div style="display:flex;flex-direction:column;gap:20px"><div id="f-aviso"></div><div id="f-kpis"></div>' +
		'<div class="panel"><div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:12px 16px"><span id="f-seg"></span>' +
		'<select id="f-estado" class="idg-sel"><option value="all">Todos los estados</option>' + Object.keys(LAB).map(function (k) { return '<option value="' + k + '">' + LAB[k] + '</option>'; }).join('') + '</select>' +
		'<input type="text" id="f-buscar" placeholder="Buscar familia, regla, marbete..." class="idg-sel" style="flex:1;min-width:180px"><span id="f-cuenta" style="font-size:11px;color:var(--faint)"></span>' +
		'<button class="btn sm primary" data-acc="nueva" data-op>+ Nueva familia</button></div></div>' +
		'<div style="display:flex;gap:20px;align-items:flex-start;min-height:400px"><div class="panel" style="padding:0;overflow:hidden;flex:1;min-width:0" id="f-tabla"></div><div id="f-lado" class="panel" style="width:380px;flex:none;position:sticky;top:16px;display:none"></div></div></div>';

	function kpi(lab, val, accent) { return '<div class="kpi"><div class="kpi-accent" style="background:' + accent + '"></div><div class="lab">' + lab + '</div><div class="val mono" style="font-size:22px">' + val + '</div></div>'; }

	function pintar(e) {
		var fams = e.familias || [], ms = e.marbetes || [], b = e.bodega;
		var porFam = {};
		ms.forEach(function (m) { var x = porFam[m.zonaId] || (porFam[m.zonaId] = { total: 0, cola: 0, armadores: {} }); x.total++; if (m.status === 'pending' && !m.armadorId) x.cola++; if (m.status === 'active' && m.armadorName) x.armadores[m.armadorName] = 1; });
		(e.personal || []).forEach(function (p) { if (p.zonaAsignadaId) { var x = porFam[p.zonaAsignadaId] || (porFam[p.zonaAsignadaId] = { total: 0, cola: 0, armadores: {} }); x.armadores[p.name] = x.armadores[p.name] || 2; } });
		IDG.$('#f-aviso').innerHTML = !b.jornadaActiva ? '<div style="background:rgba(245,158,11,0.10);border:1px solid rgba(245,158,11,0.25);border-radius:10px;padding:12px 14px;display:flex;gap:10px;align-items:flex-start"><span style="font-size:16px;flex:none">⏸</span><div><div style="font-weight:800;font-size:12px;color:#92400e">Jornada no iniciada — no hay nada en curso</div><div style="font-size:11px;color:var(--mut);margin-top:3px;line-height:1.5">Una vez inicie la jornada, los marbetes empezarán a moverse por familias y verá <b>En cola</b> y <b>Armadores</b> en vivo.</div></div></div>' : '';
		var conReglas = fams.filter(function (f) { return f.reglasSkus.length || f.reglasPatrones.length; }).length;
		var cola = Object.keys(porFam).reduce(function (s, k) { return s + porFam[k].cola; }, 0);
		IDG.$('#f-kpis').innerHTML = '<div class="kpis" style="grid-template-columns:repeat(5,1fr)">' + kpi('Total familias', fams.length, 'var(--accent)') + kpi('En cola', cola, 'var(--s-idle)') +
			kpi('Familias c/armadores', Object.keys(porFam).filter(function (k) { return Object.keys(porFam[k].armadores).length; }).length, 'var(--s-active)') +
			kpi('Con reglas', conReglas, 'var(--s-done)') + kpi('Con ritmo (und/h)', fams.filter(function (f) { return f.metaUndHora; }).length, 'var(--s-assigned)') + '</div>';
		IDG.$('#f-seg').innerHTML = '<div class="orgselect">' + [['all', 'Todos'], ['A', 'A'], ['B', 'B']].map(function (o) { return '<button data-sector="' + o[0] + '" class="' + (ui.sector === o[0] ? 'on' : '') + '">' + o[1] + '</button>'; }).join('') + '</div>';

		var q = ui.buscar.toLowerCase();
		var lista = fams.filter(function (f) {
			if (ui.sector !== 'all' && f.sector !== ui.sector) return false;
			if (ui.estado !== 'all' && f.status !== ui.estado) return false;
			if (q && [f.code, f.name, f.reglasSkus.join(' '), f.reglasPatrones.join(' ')].join(' ').toLowerCase().indexOf(q) < 0 && !ms.some(function (m) { return m.zonaId === f.id && m.code.toLowerCase().indexOf(q) >= 0; })) return false;
			return true;
		});
		var val = function (f) { var x = porFam[f.id] || { total: 0, cola: 0, armadores: {} }; return ui.orden === 'membretes' ? x.total : ui.orden === 'cola' ? x.cola : ui.orden === 'armadores' ? Object.keys(x.armadores).length : f[ui.orden] || ''; };
		lista.sort(function (a, c) { var x = val(a), y = val(c), s = ui.asc ? 1 : -1; return x > y ? s : x < y ? -s : 0; });
		IDG.$('#f-cuenta').textContent = lista.length + ' familias';

		var th = function (t, k, al) { return '<th ' + (k ? 'data-orden="' + k + '"' : '') + ' style="padding:10px 14px;text-align:' + (al || 'left') + ';font-size:11px;font-weight:600;color:var(--faint);text-transform:uppercase;letter-spacing:.04em;' + (k ? 'cursor:pointer' : '') + '">' + t + (ui.orden === k ? (ui.asc ? ' ▲' : ' ▼') : '') + '</th>'; };
		var td = 'padding:10px 14px';
		IDG.$('#f-tabla').innerHTML = '<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:13px"><thead><tr style="border-bottom:2px solid var(--line);background:var(--panel2)">' +
			th('Familia', 'code') + th('Nombre') + th('Sector', 'sector') + th('Estado', 'status') + th('Ritmo', 'metaUndHora', 'right') + th('Reglas') + th('Marbetes', 'membretes', 'right') + th('En cola', 'cola', 'right') + th('Armadores', 'armadores') + '</tr></thead><tbody>' +
			lista.map(function (f) {
				var x = porFam[f.id] || { total: 0, cola: 0, armadores: {} }, st = b.jornadaActiva ? f.status : 'idle';
				return '<tr data-sel="' + f.id + '" style="border-bottom:1px solid var(--line);cursor:pointer;' + (ui.sel === f.id ? 'background:color-mix(in srgb,var(--accent) 6%,transparent)' : '') + '">' +
					'<td style="' + td + ';font-weight:600" class="mono">' + esc(f.code) + '</td><td style="' + td + ';color:var(--mut)">' + esc(f.name || '—') + '</td>' +
					'<td style="' + td + '"><span style="font-size:11px;padding:2px 8px;border-radius:6px;background:var(--panel2);border:1px solid var(--line);font-weight:600">' + esc(f.sector) + '</span></td>' +
					'<td style="' + td + '"><span style="font-size:11px;padding:2px 8px;border-radius:20px;background:color-mix(in srgb,' + COL[st] + ' 12%,transparent);color:' + COL[st] + ';font-weight:600">' + LAB[st] + '</span></td>' +
					'<td style="' + td + ';text-align:right" class="mono">' + (f.metaUndHora ? f.metaUndHora + ' <span style="font-size:10px;color:var(--faint)">und/h</span>' : '<span style="color:var(--faint)">—</span>') + '</td>' +
					'<td style="' + td + ';font-size:11.5px;color:var(--mut)">' + (f.reglasSkus.length ? f.reglasSkus.length + ' SKU' : '') + (f.reglasSkus.length && f.reglasPatrones.length ? ' · ' : '') + (f.reglasPatrones.length ? f.reglasPatrones.length + ' patrón(es)' : '') + (!f.reglasSkus.length && !f.reglasPatrones.length ? '—' : '') + '</td>' +
					'<td style="' + td + ';text-align:right;font-weight:600" class="mono">' + (x.total ? '<span style="color:var(--accent)">' + x.total + '</span>' : '<span style="color:var(--faint)">0</span>') + '</td>' +
					'<td style="' + td + ';text-align:right;font-weight:600" class="mono">' + (x.cola ? '<span style="color:var(--s-idle)">' + x.cola + '</span>' : '<span style="color:var(--faint)">0</span>') + '</td>' +
					'<td style="' + td + '"><div style="display:flex;flex-wrap:wrap;gap:4px">' + (Object.keys(x.armadores).map(function (n) { var activo = x.armadores[n] === 1; return '<span title="' + (activo ? 'Armando ahora' : 'Asignado a la familia') + '" style="font-size:10px;padding:2px 7px;border-radius:10px;background:color-mix(in srgb,' + (activo ? 'var(--s-active)' : 'var(--accent)') + ' 12%,transparent);color:' + (activo ? 'var(--s-active)' : 'var(--accent)') + ';font-weight:600">' + esc(n) + '</span>'; }).join('') || '<span style="color:var(--faint);font-size:12px">—</span>') + '</div></td></tr>';
			}).join('') + (lista.length ? '' : '<tr><td colspan="9" style="padding:40px;text-align:center;color:var(--faint)">' + (fams.length ? 'Ninguna familia coincide con el filtro.' : 'Sin familias. Se crean solas con la Carga SAP, o con «+ Nueva familia».') + '</td></tr>') + '</tbody></table></div>';
	}

	function abrir(f) {
		ui.sel = f ? f.id : null;
		ui.form = f || { id: null, code: '', name: '', sector: 'A', prioridad: '', metaUndHora: '', reglasSkus: [], reglasPatrones: [] };
		var x = ui.form, lado = IDG.$('#f-lado');
		lado.style.display = '';
		lado.innerHTML = '<div class="panel-h"><h3>' + (x.id ? 'Familia ' + esc(x.code) : 'Nueva familia') + '</h3><button class="btn ghost sm" data-acc="cerrar">✕</button></div><form id="f-form" style="padding:16px">' +
			'<div class="field"><label>Código</label><input name="code" value="' + esc(x.code) + '" placeholder="Ej. TBCOL07" required></div>' +
			'<div class="field"><label>Nombre (opcional)</label><input name="name" value="' + esc(x.name || '') + '" placeholder="Ej. Vidrio Coca-Cola"></div>' +
			'<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px"><div class="field"><label>Sector</label><select name="sector"><option ' + (x.sector === 'A' ? 'selected' : '') + '>A</option><option ' + (x.sector === 'B' ? 'selected' : '') + '>B</option></select></div>' +
			'<div class="field"><label>Prioridad</label><select name="prioridad"><option value="">—</option>' + ['alta', 'media', 'baja'].map(function (p) { return '<option value="' + p + '" ' + (x.prioridad === p ? 'selected' : '') + '>' + p + '</option>'; }).join('') + '</select></div></div>' +
			'<div class="field"><label>Ritmo esperado (und/h)</label><input name="metaUndHora" type="number" min="0" step="1" value="' + esc(x.metaUndHora || '') + '" placeholder="Si se deja vacío usa la meta general"><div style="font-size:11px;color:var(--mut);margin-top:4px">Tiempo esperado de cada marbete = unidades × 60 ÷ und/h.</div></div>' +
			'<div class="field"><label>SKU de la familia</label><textarea name="reglasSkus" rows="3" class="idg-area" placeholder="56705, 160052, 135662">' + esc((x.reglasSkus || []).join(', ')) + '</textarea></div>' +
			'<div class="field"><label>Patrones en la descripción (uno por línea)</label><textarea name="reglasPatrones" rows="3" class="idg-area" placeholder="1.5LT&#10;VIDRIO">' + esc((x.reglasPatrones || []).join('\n')) + '</textarea><div style="font-size:11px;color:var(--mut);margin-top:4px">La Carga SAP pone cada marbete en la familia que más productos acierte (SKU o patrón).</div></div>' +
			'<div id="f-err"></div><div style="display:flex;gap:8px" data-op><button class="btn primary" style="flex:1" type="submit">' + (x.id ? 'Guardar' : 'Crear familia') + '</button>' + (x.id ? '<button class="btn" type="button" style="color:var(--s-not)" data-acc="eliminar">Eliminar</button>' : '') + '</div></form>';
		pintar(P.estado);
	}
	function cerrar() { ui.sel = null; ui.form = null; var l = IDG.$('#f-lado'); l.style.display = 'none'; l.innerHTML = ''; pintar(P.estado); }

	P.raiz.addEventListener('click', function (ev) {
		var s = ev.target.closest('[data-sector]'); if (s) { ui.sector = s.dataset.sector; pintar(P.estado); return; }
		var o = ev.target.closest('[data-orden]'); if (o) { if (ui.orden === o.dataset.orden) ui.asc = !ui.asc; else { ui.orden = o.dataset.orden; ui.asc = true; } pintar(P.estado); return; }
		var el = ev.target.closest('[data-acc]');
		if (el) {
			if (el.dataset.acc === 'nueva') abrir(null);
			else if (el.dataset.acc === 'cerrar') cerrar();
			else if (el.dataset.acc === 'eliminar') IDG.confirmar('¿Eliminar la familia ' + ui.form.code + '?', 'Solo se puede si no tiene marbetes en cola o en curso en este turno.', 'Eliminar').then(function (ok) { if (ok) P.accion('familias/' + ui.form.id, {}, 'DELETE').then(cerrar); });
			return;
		}
		var r = ev.target.closest('[data-sel]'); if (r) { var f = P.familia(+r.dataset.sel); if (ui.sel === f.id) cerrar(); else abrir(f); }
	});
	P.raiz.addEventListener('change', function (ev) { if (ev.target.id === 'f-estado') { ui.estado = ev.target.value; pintar(P.estado); } });
	P.raiz.addEventListener('input', function (ev) { if (ev.target.id === 'f-buscar') { ui.buscar = ev.target.value; pintar(P.estado); } });
	P.raiz.addEventListener('submit', function (ev) {
		if (ev.target.id !== 'f-form') return;
		ev.preventDefault();
		var v = function (n) { return ev.target.elements[n].value; };
		var d = { code: v('code'), name: v('name') || null, sector: v('sector'), prioridad: v('prioridad') || null, metaUndHora: v('metaUndHora') === '' ? null : +v('metaUndHora'), reglasSkus: v('reglasSkus'), reglasPatrones: v('reglasPatrones') };
		P.accion(ui.form.id ? 'familias/' + ui.form.id : 'familias', d, ui.form.id ? 'PUT' : 'POST').then(cerrar)
			.catch(function (e) { IDG.$('#f-err').innerHTML = '<div class="alert warn" style="margin:0 0 12px">' + esc(e.message) + '</div>'; });
	});

	P.pintar(pintar);
})();
