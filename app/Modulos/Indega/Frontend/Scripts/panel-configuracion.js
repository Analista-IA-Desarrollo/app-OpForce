/*
 * INDEGA nativo · Configuración (port de mod-configuracion.tsx, config-pausas.tsx y
 * config-incidencias.tsx, config-prioritarios.tsx, config-ritmo.tsx, config-formatos.tsx y config-maestro.tsx).
 * Pestañas: motivos de pausa, motivos de incidencia, productos prioritarios, ritmo por familia (con el
 * estándar de tiempo medido: estandar-tiempo.ts), formatos y estiba
 * (con el maestro de productos) y horario/costos/metas. Los cambios llegan al instante a la
 * app del armador (se avisan por Reverb).
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, esc = IDG.esc, I = IDG.I, base = P.cfg.rutas.base;
	var TABS = [
		['pausas', 'Motivos de pausa', 'Qué puede elegir el armador al pausar y cuánto tiempo'],
		['incidencias', 'Motivos de incidencia', 'Qué puede reportar el armador cuando hay un problema con un producto'],
		['prioritarios', 'Productos prioritarios', 'SKU que el armador arma primero (★)'],
		['ritmo', 'Ritmo por familia', 'Und/h de cada familia para el tiempo esperado (regla de 3)'],
		['formatos', 'Formatos y estiba', 'Medidas de cada caja y de la estiba para el plan por capas'],
		['general', 'Horario, costos y metas', 'Turnos, almuerzo, costo por hora y meta general'],
		['operacion', 'Despacho y retornos', 'Planeación, citas, patio, auditoría, portería, envases y kits'],
	];
	// Auditoría 2026-12 (M17): quién entra a esta bodega. Solo owner/admin (permiso indega-bodegas).
	if (P.cfg.puedeAsignar) TABS.push(['acceso', 'Acceso a la bodega', 'Qué usuarios del panel pueden ver y operar esta bodega']);
	var ui = { fmt: null, tab: 'pausas', cfg: null, motivos: [], porDefecto: false, sucioP: false, skus: [], sucioS: false, gen: null, msg: {},
		inc: [], incDefecto: false, sucioI: false, ritmo: { dias: 30, min: 1, medido: null, valores: null, sucio: false, cargando: false } };

	function cargar() {
		return IDG.api(base + '/configuracion').then(function (c) {
			ui.cfg = c;
			ui.porDefecto = !c.pausaMotivos.length;
			ui.motivos = (ui.porDefecto ? c.pausaSugeridos : c.pausaMotivos).map(function (m) { return Object.assign({}, m); });
			ui.sucioP = ui.porDefecto;
			ui.skus = c.skusPrioritarios.slice(); ui.sucioS = false;
			ui.incDefecto = c.incidenciaMotivos === null;
			ui.inc = (ui.incDefecto ? c.incidenciaSugeridos : c.incidenciaMotivos).map(function (m) { return Object.assign({}, m); });
			ui.sucioI = ui.incDefecto;
			ui.gen = Object.assign({}, c.general);
			pintar();
		}).catch(function (e) { P.vista.innerHTML = '<div class="panel"><div style="padding:16px"><div class="alert warn">' + I.alert + ' ' + esc(e.message) + '</div></div></div>'; });
	}
	function msg(k) { var m = ui.msg[k]; return m ? '<span style="font-size:12.5px;color:' + (m.ok ? 'var(--s-done)' : 'var(--s-not)') + '">' + esc(m.t) + '</span>' : ''; }
	var INP = 'padding:7px 9px;border-radius:8px;border:1px solid var(--line2);background:var(--panel);color:var(--tx);font:inherit;font-size:13px';

	function tabPausas() {
		var h = '<div style="padding:16px;display:grid;gap:14px"><div style="font-size:12.5px;color:var(--mut);line-height:1.6">Cada motivo tiene su tiempo permitido. Mientras el armador está dentro de ese tiempo, el cronómetro del marbete se detiene. Si se pasa, su pantalla se pone en rojo, aparece una alerta para el supervisor en <b>Operación en vivo</b> y<b> los minutos de más cuentan como tiempo del marbete</b>. El límite por turno es opcional: al alcanzarlo, ese motivo deja de aparecerle.</div>';
		if (ui.porDefecto && ui.sucioP) h += '<div class="alert warn" style="margin:0"><div class="ab">Aún no has guardado motivos propios: <b>los armadores están usando estos motivos sugeridos</b>. Ajústalos (nombre, minutos, máximo por turno) y toca <b>Guardar motivos</b>.</div></div>';
		if (!ui.motivos.length) h += '<div class="alert info"><div class="at">' + I.bulb + ' Aún no hay motivos</div><div class="ab">Sin motivos activos, el armador pausa sin elegir motivo y sin límite de tiempo. Agrega los tuyos o empieza con los sugeridos.<div style="margin-top:10px"><button class="btn sm" data-c="sugeridos" data-op>Usar motivos sugeridos</button></div></div></div>';
		else h += '<div style="overflow-x:auto"><table class="tbl"><thead><tr><th>Motivo</th><th style="width:130px">Minutos permitidos</th><th style="width:150px">Máx. por turno</th><th style="width:90px">Activo</th><th style="width:60px"></th></tr></thead><tbody>' + ui.motivos.map(function (m, i) {
			var act = m.activo !== false;
			return '<tr style="opacity:' + (act ? 1 : 0.55) + '"><td><input style="' + INP + ';width:100%" value="' + esc(m.nombre) + '" data-m="' + i + '" data-campo="nombre" aria-label="Nombre del motivo"></td>' +
				'<td style="white-space:nowrap"><input style="' + INP + ';width:70px" type="number" min="1" value="' + esc(m.minutos) + '" data-m="' + i + '" data-campo="minutos" aria-label="Minutos"> min</td>' +
				'<td style="white-space:nowrap"><input style="' + INP + ';width:90px" type="number" min="0" placeholder="sin límite" value="' + esc(m.maxPorTurno || '') + '" data-m="' + i + '" data-campo="maxPorTurno" aria-label="Máximo por turno"> ' + (m.maxPorTurno ? 'veces' : '') + '</td>' +
				'<td><label style="display:inline-flex;gap:6px;align-items:center;font-size:12.5px"><input type="checkbox" ' + (act ? 'checked' : '') + ' data-m="' + i + '" data-campo="activo"> ' + (act ? 'Sí' : 'No') + '</label></td>' +
				'<td><button class="btn sm" title="Quitar motivo" data-quitar-m="' + i + '" data-op>✕</button></td></tr>';
		}).join('') + '</tbody></table></div>';
		h += '<form id="c-nuevo" data-op style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;padding:12px;border-radius:10px;background:var(--panel2);border:1px solid var(--line)">' +
			'<div class="field" style="flex:2 1 200px;margin:0"><label>Nuevo motivo</label><input name="nombre" placeholder="Ej. Baño"></div>' +
			'<div class="field" style="flex:1 1 110px;margin:0"><label>Minutos</label><input name="minutos" type="number" min="1" value="10"></div>' +
			'<div class="field" style="flex:1 1 130px;margin:0"><label>Máx. por turno (opcional)</label><input name="max" type="number" min="0" placeholder="sin límite"></div>' +
			'<button class="btn" type="submit">+ Agregar</button></form>' +
			'<div style="display:flex;gap:10px;align-items:center" data-op><button class="btn primary" data-c="guardar-pausas" ' + (ui.sucioP ? '' : 'disabled') + '>Guardar motivos</button>' +
			(ui.sucioP ? '<span style="font-size:12px;color:var(--s-paused)">Hay cambios sin guardar</span>' : '') + msg('p') + '</div></div>';
		return P.caja('Motivos de pausa', h, 'El armador elige el motivo al pausar y ve cuánto tiempo le queda');
	}

	function tabPrioritarios() {
		var h = '<div style="padding:16px;display:grid;gap:14px"><div style="font-size:12.5px;color:var(--mut);line-height:1.6">Estos productos salen <b>de primeros en el checklist</b> del marbete (con una ★) y los marbetes que los traen<b> suben en la cola</b> del armador, siempre después de los camiones críticos o urgentes. Cada armador puede además ordenar por cantidad (más o menos cajas primero) y apagar «Prioritarios primero» desde su celular.</div>' +
			'<form id="c-sku" data-op style="display:flex;gap:8px;flex-wrap:wrap"><input name="texto" style="' + INP + ';flex:1;min-width:180px" placeholder="Código SKU (puedes pegar varios: 56705, 160052…)"><button class="btn sm" type="submit">Agregar</button></form>' +
			(!ui.skus.length ? '<div style="font-size:12.5px;color:var(--faint)">Aún no hay productos prioritarios: el armador arma en el orden que elija.</div>'
				: '<div style="display:flex;gap:6px;flex-wrap:wrap">' + ui.skus.map(function (s) {
					return '<span style="display:inline-flex;align-items:center;gap:6px;padding:4px 6px 4px 10px;border-radius:999px;border:1px solid #B45309;color:#B45309;font-family:var(--mono);font-size:12.5px;font-weight:700">★ ' + esc(s) + '<button data-quitar-sku="' + esc(s) + '" data-op aria-label="Quitar ' + esc(s) + '" style="border:0;background:transparent;color:inherit;cursor:pointer;font-size:14px;line-height:1;padding:0 4px">×</button></span>';
				}).join('') + '</div>') +
			'<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap" data-op><button class="btn primary" data-c="guardar-skus" ' + (ui.sucioS ? '' : 'disabled') + '>Guardar prioritarios</button>' + msg('s') + '</div></div>';
		return P.caja('Productos prioritarios', h, 'SKU que el armador debe armar primero');
	}

	function tabIncidencias() {
		var h = '<div style="padding:16px;display:grid;gap:14px"><div style="font-size:12.5px;color:var(--mut);line-height:1.6">Lo que el armador puede elegir en la hoja <b>Reportar incidencia</b> (y agregar detalle). Reportar <b>no completa el producto</b>: queda «sin completar» hasta que el armador lo arme, y la incidencia la responde el supervisor. Solo puede terminar el marbete con cada producto listo o con la incidencia ya respondida.</div>';
		if (ui.incDefecto && ui.sucioI) h += '<div class="alert warn" style="margin:0"><div class="ab">Aún no has guardado motivos propios: <b>los armadores están usando estos motivos sugeridos</b>. Ajústalos y toca <b>Guardar motivos</b>.</div></div>';
		h += ui.inc.length ? '<div style="overflow-x:auto"><table class="tbl"><thead><tr><th>Motivo</th><th style="width:90px">Activo</th><th style="width:110px"></th></tr></thead><tbody>' + ui.inc.map(function (m, i) {
			var act = m.activo !== false;
			return '<tr style="opacity:' + (act ? 1 : 0.55) + '"><td><input style="' + INP + ';width:100%" value="' + esc(m.nombre) + '" data-inc="' + i + '" data-campo="nombre" aria-label="Nombre del motivo"></td>' +
				'<td><label style="display:inline-flex;gap:6px;align-items:center;font-size:12.5px"><input type="checkbox" ' + (act ? 'checked' : '') + ' data-inc="' + i + '" data-campo="activo"> ' + (act ? 'Sí' : 'No') + '</label></td>' +
				'<td style="white-space:nowrap" data-op><button class="btn sm" title="Subir" data-inc-mover="' + i + '|-1"' + (i ? '' : ' disabled') + '>↑</button> <button class="btn sm" title="Bajar" data-inc-mover="' + i + '|1"' + (i < ui.inc.length - 1 ? '' : ' disabled') + '>↓</button> <button class="btn sm" title="Quitar" data-inc-quitar="' + i + '">✕</button></td></tr>';
		}).join('') + '</tbody></table></div>' : '<div class="alert warn" style="margin:0"><div class="ab">Sin motivos activos, el armador solo puede escribir qué pasó.</div></div>';
		h += '<form id="c-inc-nuevo" data-op style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;padding:12px;border-radius:10px;background:var(--panel2);border:1px solid var(--line)">' +
			'<div class="field" style="flex:2 1 240px;margin:0"><label>Nuevo motivo</label><input name="nombre" maxlength="80" placeholder="Ej. Producto vencido"></div><button class="btn" type="submit">+ Agregar</button></form>' +
			'<div style="display:flex;gap:10px;align-items:center" data-op><button class="btn primary" data-c="guardar-inc" ' + (ui.sucioI ? '' : 'disabled') + '>Guardar motivos</button>' +
			(ui.sucioI ? '<span style="font-size:12px;color:var(--s-paused)">Hay cambios sin guardar</span>' : '') + msg('i') + '</div></div>';
		return P.caja('Motivos de incidencia', h, 'El armador elige uno al reportar un problema con un producto');
	}

	/** Estándar de tiempo (config-ritmo.tsx + estandar-tiempo.ts): ritmo medido, desajuste y «Usar». */
	function cargarRitmo() {
		var R = ui.ritmo; R.cargando = true;
		IDG.api(base + '/configuracion/ritmo-medido?dias=' + R.dias + '&min=' + R.min).then(function (r) { R.medido = r.medido || {}; R.cargando = false; if (ui.tab === 'ritmo') pintar(); })
			.catch(function (e) { R.cargando = false; ui.msg.r = { ok: false, t: e.message }; pintar(); });
	}
	function desajuste(conf, med) { if (!conf || !med) return null; var f = conf / med; return { factor: f, nivel: f < 0.6 ? 'bajo' : f > 1.6 ? 'alto' : 'ok' }; }
	function tabRitmo() {
		var R = ui.ritmo, fams = (P.estado.familias || []).slice().sort(function (a, b) { return a.code.localeCompare(b.code, 'es', { numeric: true }); });
		var meta = +ui.gen.metaProdHora || 0;
		if (!R.valores) { R.valores = {}; fams.forEach(function (f) { R.valores[f.id] = f.metaUndHora ? String(f.metaUndHora) : ''; }); }
		if (!R.medido && !R.cargando) cargarRitmo();
		var med = R.medido || {}, g = med['*'], dg = desajuste(meta, g && g.mediana);
		var sel = function (id, ops, val, fmt) { return '<select data-ritmo="' + id + '" style="' + INP + ';padding:2px 6px">' + ops.map(function (x) { return '<option value="' + x + '"' + (String(x) === String(val) ? ' selected' : '') + '>' + fmt(x) + '</option>'; }).join('') + '</select>'; };
		var h = '<div style="padding:16px;display:grid;gap:12px"><div style="font-size:12.5px;color:var(--mut);line-height:1.6">El tiempo esperado de un marbete se calcula con una regla de 3: <b>unidades × 60 ÷ und/h</b>. Si la familia no tiene ritmo propio, se usa la meta general (' + (meta || '—') + ' und/h).</div>' +
			'<div class="alert info" style="margin:0"><div class="ab" style="line-height:1.6"><b>Estándar de tiempo medido.</b> Para cada familia se toma cada marbete terminado (unidades ÷ horas efectivas, sin pausas ni almuerzo), se descartan los de menos de ' +
			sel('min', [0.5, 1, 2, 3, 5], R.min, function (x) { return x + ' min'; }) + ' (pruebas o marbetes tomados y cerrados sin armar) y los atípicos, y se usa la <b>mediana</b>: el ritmo de un armador normal. Período: ' +
			sel('dias', [7, 30, 90], R.dias, function (x) { return 'últimos ' + x + ' días'; }) + '. Es una línea base con datos: valídala en piso cronometrando unos 5 a 10 marbetes por familia con un armador de ritmo normal.</div></div>' +
			(g ? '<div class="alert ' + (dg && dg.nivel !== 'ok' ? 'warn' : 'info') + '" style="margin:0"><div class="ab" style="line-height:1.6">Toda la operación: <b>' + g.mediana + ' und/h</b> medido (típico ' + g.p25 + '–' + g.p75 + ', ' + g.n + ' marbetes' + (g.excluidos ? ', ' + g.excluidos + ' descartados' : '') + '). Meta general configurada: <b>' + (meta || '—') + ' und/h</b>.' +
				(dg && dg.nivel === 'bajo' ? ' La meta general está <b>' + Math.round(1 / dg.factor) + ' veces por debajo</b> de lo medido: las familias sin ritmo propio salen con rendimientos de cientos o miles de %. Cámbiala en «Horario, costos y metas» o pon el ritmo de cada familia aquí.' : '') +
				(dg && dg.nivel === 'alto' ? ' La meta general está <b>muy por encima</b> de lo medido: casi nadie llegará a la meta.' : '') + '</div></div>' : '') +
			'<div style="overflow-x:auto"><table class="tbl"><thead><tr><th>Familia</th><th style="width:140px">Und/h esperadas</th><th style="text-align:right">60 und tardan</th><th>Medido (mediana)</th><th>Ajuste</th></tr></thead><tbody>' + fams.map(function (f) {
				var v = R.valores[f.id], usa = +v || meta, r = med[f.code], d = desajuste(usa, r && r.mediana);
				return '<tr><td><b class="mono">' + esc(f.code) + '</b> ' + esc(f.name && f.name !== f.code ? f.name : '') + '</td>' +
					'<td><input type="number" min="0" step="1" data-ritmo-fam="' + f.id + '" value="' + esc(v) + '" placeholder="' + (meta ? meta + ' (general)' : '—') + '" style="' + INP + ';width:120px" data-op></td>' +
					'<td class="mono" style="text-align:right">' + (usa ? Math.round(3600 / usa) + ' min' : '—') + '</td>' +
					'<td style="font-size:12.5px">' + (R.cargando && !R.medido ? '…' : r ? '<b>' + r.mediana + ' und/h</b><div style="color:var(--faint);font-size:11.5px">típico ' + r.p25 + '–' + r.p75 + ' · ' + r.n + ' marbetes' + (r.excluidos ? ' · ' + r.excluidos + ' descartados' : '') + (!r.confiable ? ' · pocos datos' : '') + '</div>' : '<span style="color:var(--faint)">sin datos</span>') + '</td>' +
					'<td style="font-size:12.5px;white-space:nowrap" data-op>' + (d && d.nivel !== 'ok' ? '<span title="El valor usado (' + usa + ' und/h) es ' + d.factor.toFixed(2) + ' veces lo medido" style="display:inline-block;margin-right:6px;padding:1px 7px;border-radius:99px;font-weight:700;background:color-mix(in srgb,var(--s-not) 14%,transparent);color:var(--s-not)">' + (d.nivel === 'bajo' ? Math.round(1 / d.factor) + '× bajo' : d.factor.toFixed(1) + '× alto') + '</span>' : '') +
						(d && d.nivel === 'ok' ? '<span style="margin-right:6px;color:var(--s-done);font-weight:700">✓ acorde</span>' : '') +
						(r && +v !== r.sugerido ? '<button class="btn sm" data-ritmo-usar="' + f.id + '|' + r.sugerido + '" title="Poner el ritmo medido como esperado">Usar ' + r.sugerido + '</button>' : '') + '</td></tr>';
			}).join('') + (fams.length ? '' : '<tr><td colspan="5" style="text-align:center;color:var(--faint);padding:20px">Sin familias.</td></tr>') + '</tbody></table></div>' +
			'<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap" data-op><button class="btn primary" data-c="guardar-ritmos" ' + (R.sucio ? '' : 'disabled') + '>Guardar ritmos</button>' +
			'<button class="btn" data-c="usar-todo" title="Solo familias con 10 o más marbetes válidos"' + (fams.some(function (f) { return med[f.code] && med[f.code].confiable; }) ? '' : ' disabled') + '>Usar lo medido en todas</button>' +
			(R.sucio ? '<span style="font-size:12px;color:var(--s-paused)">Hay cambios sin guardar</span>' : '') + msg('r') + '</div></div>';
		return P.caja('Ritmo por familia', h, 'Und/h de cada familia y lo que se mide en piso');
	}

	// ─── Formatos y estiba (config-formatos.tsx + config-maestro.tsx) ─────
	function cargarFormatos() {
		return IDG.api(base + '/configuracion/formatos').then(function (v) {
			var med = {}; v.filas.forEach(function (f) { if (f.medidas && Object.keys(f.medidas).length) med[f.clave] = Object.assign({}, f.medidas); });
			ui.fmt = { v: v, estiba: Object.assign({}, v.estiba), medidas: med, sucio: false, verTodos: false, nuevo: null, lista: null, buscar: '', verLista: false, msgM: null };
			pintar();
		}).catch(function (e) { ui.fmt = { error: e.message }; pintar(); });
	}
	var NUM = 'width:64px;padding:6px 7px;border-radius:8px;border:1px solid var(--line2);background:var(--panel);color:var(--tx);font:inherit;font-size:13px;text-align:right';
	function tabFormatos() {
		var F = ui.fmt;
		if (!F) { cargarFormatos(); return '<div style="padding:40px;text-align:center;color:var(--faint)">Cargando…</div>'; }
		if (F.error) return '<div class="alert warn">' + esc(F.error) + '</div>';
		var v = F.v, e = F.estiba;
		var cEst = function (k, etq, ayuda) { return '<label style="display:grid;gap:4px;font-size:12.5px"><span style="font-weight:700">' + etq + '</span><input type="number" inputmode="decimal" min="0" style="' + NUM + ';width:110px" value="' + (e[k] || '') + '" placeholder="0" data-estiba="' + k + '"><span style="color:var(--faint);font-size:11.5px">' + ayuda + '</span></label>'; };
		var h = P.caja('Estiba', '<div style="padding:16px;display:flex;gap:16px;flex-wrap:wrap">' + cEst('largo', 'Largo (cm)', 'Ej. 120') + cEst('ancho', 'Ancho (cm)', 'Ej. 100') + cEst('altoEstiba', 'Alto de la estiba (cm)', 'La estiba vacía') + cEst('altoMax', 'Altura máxima de la carga (cm)', '0 = sin límite') + cEst('pesoMax', 'Peso máximo (kg)', '0 = sin límite') + '</div>', 'Medidas de la estiba que usan los armadores');
		// Maestro de productos
		var mi = v.maestro, nv = F.nuevo;
		var m = '<div style="display:grid;gap:12px">' +
			(mi && !nv ? '<div class="alert info" style="margin:0"><div class="ab"><b>' + mi.total + '</b> productos · <b>' + mi.conTendido + '</b> con tendido y altura' + (mi.archivo ? ' · ' + esc(mi.archivo) : '') + (mi.actualizadoAt ? ' · actualizado ' + new Date(mi.actualizadoAt).toLocaleDateString('es-CO') + (mi.actualizadoPorName ? ' por ' + esc(mi.actualizadoPorName) : '') : '') + '</div></div>' : '') +
			'<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center" data-op><input type="file" id="c-maestro" accept=".xlsx,.xls" style="display:none"><button type="button" class="btn sm" data-f="subir">' + (mi ? 'Subir maestro actualizado (.xlsx)' : 'Subir maestro de productos (.xlsx)') + '</button>' +
			(nv ? '<button type="button" class="btn primary sm" data-f="guardar-maestro">Guardar ' + nv.total + ' productos</button><button type="button" class="btn sm" data-f="cancelar-maestro">Cancelar</button>' : '') + '</div>' +
			(nv ? '<div class="alert warn" style="margin:0"><div class="ab">Vista previa de <b>' + esc(nv.archivo) + '</b>: <b>' + nv.total + '</b> productos, <b>' + nv.conTendido + '</b> con tendido y altura. Revisa y toca <b>Guardar</b>.' + nv.avisos.map(function (a) { return '<div style="margin-top:4px">• ' + esc(a) + '</div>'; }).join('') + '</div></div>' : '') +
			(F.msgM ? '<div style="font-size:12.5px;color:' + (F.msgM.ok ? 'var(--s-done)' : '#DC2626') + '">' + esc(F.msgM.t) + '</div>' : '') +
			(mi ? '<button type="button" class="btn sm" style="justify-self:start" data-f="ver-lista">' + (F.verLista ? 'Ocultar productos del maestro' : 'Ver los ' + mi.total + ' productos del maestro') + '</button>' : '');
		if (mi && F.verLista) {
			var L = F.lista, th = 'text-align:left;font-size:11px;color:var(--faint);font-weight:700;padding:6px 8px;text-transform:uppercase', td = 'padding:6px 8px;border-top:1px solid var(--line);font-size:12.5px';
			m += '<input id="c-buscar-maestro" value="' + esc(F.buscar) + '" placeholder="Buscar SKU o descripción…" style="padding:7px 9px;border-radius:8px;border:1px solid var(--line2);background:var(--panel);color:var(--tx);font:inherit;font-size:13px;max-width:360px">' +
				(!L ? '<div style="color:var(--faint);font-size:12.5px">Cargando…</div>' : '<div style="overflow-x:auto;max-height:380px;overflow-y:auto;border:1px solid var(--line);border-radius:8px"><table style="width:100%;border-collapse:collapse"><thead style="position:sticky;top:0;background:var(--panel2)"><tr><th style="' + th + '">SKU</th><th style="' + th + '">Descripción</th><th style="' + th + ';text-align:right">Und</th><th style="' + th + ';text-align:right">Tendido</th><th style="' + th + ';text-align:right">Altura</th><th style="' + th + ';text-align:right">Estiba</th><th style="' + th + '">Envase</th><th style="' + th + '">Segmento</th></tr></thead><tbody>' +
					L.items.map(function (x) { return '<tr style="opacity:' + (x.t ? 1 : 0.6) + '"><td style="' + td + ';font-family:var(--mono)">' + esc(x.sku) + '</td><td style="' + td + '">' + esc(x.d) + '</td><td style="' + td + ';text-align:right">' + (x.u || '—') + '</td><td style="' + td + ';text-align:right;font-weight:800">' + (x.t || '—') + '</td><td style="' + td + ';text-align:right;font-weight:800">' + (x.a || '—') + '</td><td style="' + td + ';text-align:right">' + (x.e || '—') + '</td><td style="' + td + '">' + esc(x.env || '') + '</td><td style="' + td + '">' + esc(x.seg || '') + '</td></tr>'; }).join('') +
					'</tbody></table></div>' + (L.total > L.items.length ? '<div style="font-size:11.5px;color:var(--faint)">Se muestran ' + L.items.length + ' de ' + L.total + '. Usa el buscador para ver uno en particular.</div>' : ''));
		}
		m += '</div>';
		// Tabla de formatos
		var filas = F.verTodos ? v.filas : v.filas.slice(0, 25);
		var tabla = '<div style="overflow-x:auto"><table class="tbl"><thead><tr><th>Formato</th><th style="text-align:right">Cajas armadas</th><th style="text-align:right">Cajas por cama</th><th style="text-align:right">Camas máx.</th><th style="text-align:right">Largo cm</th><th style="text-align:right">Ancho cm</th><th style="text-align:right">Alto cm</th><th style="text-align:right">Peso kg</th><th></th></tr></thead><tbody>' +
			filas.map(function (f) {
				var med = F.medidas[f.clave] || {}, medido = !!(med.alto || med.largo);
				return '<tr><td><b>' + esc(f.nombre) + '</b><div style="font-size:11.5px;color:var(--faint)">' + esc(f.ejemplo) + (f.skus > 1 ? ' · ' + f.skus + ' SKU' : '') + '</div></td>' +
					'<td class="mono" style="text-align:right">' + IDG.n(f.cajas) + '</td>' +
					'<td class="mono" style="text-align:right">' + f.cajasPorCama + '<div style="font-size:10.5px;color:var(--faint);font-family:inherit">' + esc(f.fuente) + '</div></td>' +
					'<td class="mono" style="text-align:right">' + (f.camasMax ? (f.camasMin === f.camasMax ? f.camasMax : f.camasMin + '–' + f.camasMax) + '<div style="font-size:10.5px;color:var(--faint);font-family:inherit">del maestro</div>' : '—') + '</td>' +
					['largo', 'ancho', 'alto', 'peso'].map(function (k) { var sug = f.sugerido[k]; return '<td style="text-align:right"><input type="number" inputmode="decimal" min="0" step="0.5" style="' + NUM + '" value="' + (med[k] != null ? med[k] : '') + '" placeholder="' + (sug != null ? sug : '') + '" data-medida="' + esc(f.clave) + '" data-k="' + k + '" aria-label="' + k + ' de ' + esc(f.nombre) + '"></td>'; }).join('') +
					'<td style="font-size:12px;white-space:nowrap;color:' + (medido ? 'var(--s-done,#15803D)' : 'var(--faint)') + '">' + (medido ? '✓ corregido' + (med.medidoPorName ? ' · ' + esc(med.medidoPorName) : '') : '') + '</td></tr>';
			}).join('') + (v.filas.length ? '' : '<tr><td colspan="9" style="text-align:center;color:var(--faint);padding:20px">Aparecen al subir el maestro o cargar marbetes.</td></tr>') + '</tbody></table></div>';
		h += P.caja('Productos y formatos de caja', '<div style="padding:16px;display:grid;gap:12px">' + m +
			'<div style="font-size:12.5px;color:var(--mut);line-height:1.6"><b>Cajas por cama</b> y <b>camas máximas</b> vienen del maestro. Las medidas de la caja (en gris) se <b>estiman con el maestro</b>: largo × ancho por el tendido (la cama llena ocupa la estiba) y alto por las camas máximas (una estiba llena de PET o lata mide ≈ 1,65 m). No hay que llenarlas: corrige una solo si en la bodega no cuadra.</div>' +
			(v.filas.length ? '<div style="font-size:13px;font-weight:700">' + (mi ? 'Del maestro: ' + v.conMaestro + ' de ' + v.filas.length + ' formatos' + (v.totalCajas ? ' · cubren el ' + Math.round(v.cajasMaestro / v.totalCajas * 100) + ' % de las cajas armadas' : '') + '.' : 'Sube el maestro para llenar las cajas por cama y las camas máximas de cada formato.') + '</div>' : '') +
			msg('f') + tabla + (v.filas.length > 25 ? '<button type="button" class="btn sm" data-f="ver-todos">' + (F.verTodos ? 'Ver solo los 25 más armados' : 'Ver los ' + v.filas.length + ' formatos') + '</button>' : '') + '</div>',
			'Todo sale del maestro de productos: no hay que llenarlo a mano', '<button type="button" class="btn primary" data-op data-f="guardar" ' + (F.sucio ? '' : 'disabled') + '>Guardar cambios</button>');
		var fb = v.feedback, mot = Object.keys(fb.motivos || {});
		h += P.caja('¿El plan por capas cuadró?', '<div style="padding:16px;font-size:13.5px;line-height:1.6">' + (fb.total === 0 ? '<span style="color:var(--faint)">Todavía no hay respuestas. Al armar por capas, el armador responde con un toque si el plan cuadró.</span>'
			: '<b>' + Math.round(fb.ok / fb.total * 100) + ' %</b> de ' + fb.total + ' estibas: el plan cuadró.' + (mot.length ? ' Cuando no: ' + mot.map(function (k) { return esc(k) + ' (' + fb.motivos[k] + ')'; }).join(' · ') + '. Si se repite «No cupo» o «Sobró espacio» en un formato, revisa sus medidas.' : '')) + '</div>', 'Lo que respondieron los armadores (últimos 30 días)');
		return '<div style="display:grid;gap:16px">' + h + '</div>';
	}
	function cargarLista() {
		var F = ui.fmt;
		IDG.api(base + '/configuracion/maestro?buscar=' + encodeURIComponent(F.buscar)).then(function (l) { F.lista = l; pintar(); var b = IDG.$('#c-buscar-maestro'); if (b && F.buscar) { b.focus(); b.setSelectionRange(F.buscar.length, F.buscar.length); } });
	}

	function campo(lbl, k, tipo, extra) { return '<div class="field"><label>' + lbl + '</label><input type="' + tipo + '" name="' + k + '" value="' + esc(ui.gen[k]) + '"' + (extra || '') + '></div>'; }
	function tabGeneral() {
		var g = ui.gen, meta = +g.metaProdHora || 0;
		return '<form id="c-general" style="display:grid;gap:16px">' +
			P.caja('Horario y almuerzo', '<div style="padding:16px;display:grid;grid-template-columns:1fr 1fr;gap:14px">' + campo('Turno mañana - inicio', 'turnoMananaInicio', 'time') + campo('Turno mañana - fin', 'turnoMananaFin', 'time') +
				campo('Turno tarde - inicio', 'turnoTardeInicio', 'time') + campo('Turno tarde - fin', 'turnoTardeFin', 'time') + campo('Turno noche - inicio', 'turnoNocheInicio', 'time') + campo('Turno noche - fin', 'turnoNocheFin', 'time') +
				campo('Hora de inicio del almuerzo', 'almuerzoInicio', 'time') + campo('Duración del almuerzo (minutos)', 'almuerzoDuracionMin', 'number', ' min="0" max="240"') + '</div>' +
				'<div style="padding:0 16px 16px;font-size:12px;color:var(--faint);line-height:1.6">Mientras un armador tiene un recorrido activo, el cronómetro se pausa automáticamente durante esta ventana de almuerzo y se reanuda al terminar.</div>', 'Define los turnos y la pausa que congela el cronómetro del armador') +
			P.caja('Costos de mano de obra', '<div style="padding:16px"><div class="field" style="max-width:280px"><label>Costo por hora por defecto</label><input type="number" min="0" step="0.01" name="costoHoraDefault" value="' + esc(g.costoHoraDefault) + '"></div>' +
				'<div style="font-size:12px;color:var(--faint);line-height:1.6">El costo real de producción se calcula por armador: cada uno puede tener su propio costo por hora en el módulo de Usuarios. Este valor solo se usa como respaldo cuando un armador no tiene uno configurado.</div></div>', 'Costo por hora por defecto (usado si el armador no tiene uno propio)') +
			P.caja('Metas de productividad', '<div style="padding:16px;display:grid;grid-template-columns:1fr 1fr;gap:14px">' + campo('Meta general (unidades / hora)', 'metaProdHora', 'number', ' min="0"') + campo('Meta fija por marbete (minutos) — solo si no hay und/h', 'metaMinutosZona', 'number', ' min="0"') + '</div>', 'Base del tiempo esperado de cada marbete (regla de 3)') +
			P.caja('Escaneo del producto al armar', '<div style="padding:16px;display:grid;gap:10px"><div class="field" style="max-width:360px"><label>El armador escanea la caja</label><select name="escaneoPicking">' +
				[['no', 'No (marca con ○ como siempre)'], ['opcional', 'Opcional (puede escanear o marcar ○)'], ['obligatorio', 'Obligatorio (no marca sin escanear)']].map(function (o) { return '<option value="' + o[0] + '"' + ((g.escaneoPicking || 'no') === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select></div>' +
				'<div style="font-size:12px;color:var(--faint);line-height:1.6">Con la cámara del celular o un lector. Vale el EAN del maestro, el código de la caja (DUN-14) o el SKU. Si escanea otro producto, no lo deja marcar y le dice cuál es. En «Obligatorio», un producto sin EAN en el maestro se sigue marcando con ○: sube los EAN en Inventario › Productos o con el maestro.</div></div>', 'Función 1 del WMS: que no salga un producto equivocado') +
			'<div style="font-size:12px;color:var(--faint);line-height:1.6;margin-top:-6px" id="c-ejemplo">Con la meta general, un marbete de 60 unidades debería tomar ' + (meta > 0 ? Math.round(3600 / meta) + ' min' : '—') + ' (60 × 60 ÷ ' + (meta || '—') + '). Cada familia puede tener su propio ritmo en la pestaña «Ritmo por familia».</div>' +
			'<div style="display:flex;gap:10px;align-items:center" data-op><button class="btn primary" type="submit">Guardar configuración</button>' + msg('g') + '</div></form>';
	}

	// ─── Despacho y retornos (día completo) ─────────────────────────────────
	var PARAMS = [
		['Planeación', [['planColchonPct', 'Colchón sobre la gente necesaria (%)'], ['palletsHoraPatinador', 'Pallets por hora de un patinador']]],
		['Citas y patio', [['citaFranjaMin', 'Franja de cada puerta (min)'], ['citaToleranciaMin', 'Tolerancia de llegada a tiempo (± min)'], ['patioAlertaMin', 'Alerta si espera en patio más de (min)'], ['cargaListaPct', '«Carga casi lista» para pasar directo (% terminado)']]],
		['Auditoría de pallets', [['auditoriaCada', 'Auditar 1 de cada N pallets'], ['auditoriaRiesgoCada', '1 de cada N si es nuevo o tuvo errores'], ['auditoriaNuevoDias', '«Nuevo»: registrado hace menos de (días)'], ['auditoriaErroresDias', 'Errores recientes: últimos (días)']]],
		['Portería y envases', [['porteriaConfianzaMin', 'Confianza mínima de la lectura de placa (%)'], ['envaseToleranciaUnd', 'Tolerancia del saldo de envases (und)'], ['envaseAlertaSaldo', 'Alerta de saldo alto por ruta y cliente (und)']]],
	];
	var opx = null; // {envases:[], kits:[], clave:null}
	function tabOperacion() {
		var c = ui.cfg, o = c.operacion || {};
		if (!opx) opx = { envases: (c.envaseTipos || []).map(function (e) { return Object.assign({}, e); }), kits: (c.kitTipos || []).map(function (k) { return Object.assign({}, k, { recetaTxt: (k.receta || []).map(function (r) { return r.codigo + ';' + r.cantidad + ';' + (r.descripcion || ''); }).join('\n'), skusTxt: (k.skus || []).join(', ') }); }), clave: null };
		var inp = 'width:100%;font:inherit;font-size:13px;color:var(--tx);background:var(--panel2);border:1px solid var(--line2);border-radius:8px;padding:8px 10px';
		var h = PARAMS.map(function (g) {
			return P.caja(g[0], '<div style="padding:16px;display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:12px">' + g[1].map(function (x) {
				return '<div class="field" style="margin:0"><label>' + x[1] + '</label><input type="number" min="0" step="any" data-par="' + x[0] + '" value="' + esc(o[x[0]]) + '"></div>';
			}).join('') + '</div>');
		}).join('');
		h += P.caja('Envases retornables', '<div style="padding:16px;display:grid;gap:8px">' + opx.envases.map(function (e, i) {
			return '<div style="display:flex;gap:8px"><input style="' + inp + '" data-env="' + i + '" value="' + esc(e.nombre) + '" placeholder="Ej. Canasta"><button type="button" class="btn sm" data-opc="quitar-env" data-i="' + i + '">Quitar</button></div>';
		}).join('') + '<div><button type="button" class="btn sm" data-opc="mas-env">+ Tipo de envase</button></div></div>', 'Canastas, botellas retornables, estibas…');
		h += P.caja('Kits y promociones', '<div style="padding:16px;display:grid;gap:14px">' + opx.kits.map(function (k, i) {
			return '<div style="border:1px solid var(--line);border-radius:10px;padding:12px;display:grid;gap:8px;grid-template-columns:1fr 1fr 140px">' +
				'<div class="field" style="margin:0"><label>Nombre</label><input style="' + inp + '" data-kit="' + i + '" data-k="nombre" value="' + esc(k.nombre) + '"></div>' +
				'<div class="field" style="margin:0"><label>SKU que lo identifican en SAP</label><input style="' + inp + '" data-kit="' + i + '" data-k="skusTxt" value="' + esc(k.skusTxt) + '"></div>' +
				'<div class="field" style="margin:0"><label>Minutos por kit</label><input type="number" min="0.1" step="0.1" style="' + inp + '" data-kit="' + i + '" data-k="minutos" value="' + esc(k.minutos) + '"></div>' +
				'<div class="field" style="margin:0;grid-column:1/3"><label>Receta por kit (una línea: código;cantidad;descripción)</label><textarea rows="3" style="' + inp + '" data-kit="' + i + '" data-k="recetaTxt">' + esc(k.recetaTxt) + '</textarea></div>' +
				'<div class="field" style="margin:0"><label>&nbsp;</label><button type="button" class="btn sm" data-opc="quitar-kit" data-i="' + i + '">Quitar kit</button></div>' +
				'<div class="field" style="margin:0;grid-column:1/-1"><label>Pasos para el armador</label><textarea rows="2" style="' + inp + '" data-kit="' + i + '" data-k="pasos">' + esc(k.pasos || '') + '</textarea></div></div>';
		}).join('') + '<div><button type="button" class="btn sm" data-opc="mas-kit">+ Tipo de kit</button></div>' +
			'<div style="font-size:12px;color:var(--faint);line-height:1.6">Si un marbete de Carga SAP trae uno de esos SKU, queda como kit (kits = su cantidad). También se marca a mano en Marbetes. Tiempo esperado = kits × minutos por kit.</div></div>', 'Pedidos que se arman juntando productos');
		var pt = c.porteria || {};
		h += P.caja('Cámara de portería', '<div style="padding:16px;display:grid;gap:10px;font-size:13px">' +
			'<div>Estado: <b>' + (pt.configurada ? 'clave creada' : 'sin clave') + '</b></div><div>Dirección para la cámara: <span class="mono">' + esc(pt.url || '') + '</span></div>' +
			'<div style="color:var(--faint);font-size:12px;line-height:1.6">La cámara (o el equipo de lectura en sitio) envía por internet un POST JSON {placa, sentido: entrada|salida, fecha, camara, confianza, foto} con el encabezado <span class="mono">X-Indega-Clave</span>. No hay que abrir puertos en la bodega. Recuerda el aviso de videovigilancia (Ley 1581 de 2012).</div>' +
			(opx.clave ? '<div class="alert warn" style="margin:0"><div class="at">Copia esta clave ahora: no se vuelve a mostrar</div><div class="ab mono" style="word-break:break-all;font-size:13px;color:var(--tx)">' + esc(opx.clave) + '</div></div>' : '') +
			'<div data-op><button type="button" class="btn sm" data-opc="clave">' + (pt.configurada ? 'Cambiar la clave' : 'Crear la clave') + '</button></div></div>', 'Lectura automática de placas');
		return '<div style="display:grid;gap:16px">' + h + '<div style="display:flex;gap:10px;align-items:center" data-op><button type="button" class="btn primary" data-opc="guardar">Guardar despacho y retornos</button>' + msg('o') + '</div></div>';
	}
	function leerOperacion() {
		var par = {}; IDG.$$('[data-par]').forEach(function (x) { if (x.value !== '') par[x.dataset.par] = +x.value; });
		IDG.$$('[data-env]').forEach(function (x) { opx.envases[+x.dataset.env].nombre = x.value; });
		IDG.$$('[data-kit]').forEach(function (x) { opx.kits[+x.dataset.kit][x.dataset.k] = x.value; });
		return par;
	}
	function accionOperacion(c, el) {
		var par = leerOperacion();
		if (c === 'mas-env') opx.envases.push({ id: '', nombre: '' });
		else if (c === 'quitar-env') opx.envases.splice(+el.dataset.i, 1);
		else if (c === 'mas-kit') opx.kits.push({ id: '', nombre: '', skusTxt: '', minutos: 2, recetaTxt: '', pasos: '' });
		else if (c === 'quitar-kit') opx.kits.splice(+el.dataset.i, 1);
		else if (c === 'clave') {
			IDG.confirmar('¿Crear una clave nueva para la cámara?', 'La clave anterior deja de servir: hay que ponerla en la cámara.', 'Crear').then(function (ok) {
				if (ok) IDG.api(base + '/configuracion/porteria/clave', {}).then(function (r) { opx.clave = r.clave; ui.cfg.porteria = { configurada: true, url: r.url }; pintar(); }).catch(function (e) { IDG.toast(e.message, 'error'); });
			});
			return;
		} else if (c === 'guardar') {
			el.disabled = true; el.textContent = 'Guardando…';
			var kits = opx.kits.filter(function (k) { return (k.nombre || '').trim(); }).map(function (k) {
				return { id: k.id || '', nombre: k.nombre, skus: k.skusTxt || '', minutos: +k.minutos || 2, pasos: k.pasos || '',
					receta: String(k.recetaTxt || '').split('\n').map(function (l) { var p = l.split(';'); return { codigo: (p[0] || '').trim(), cantidad: +(p[1] || 0), descripcion: (p[2] || '').trim() }; }).filter(function (r) { return r.codigo && r.cantidad > 0; }) };
			});
			guardar('configuracion/operacion', { parametros: par, envases: opx.envases.filter(function (e) { return (e.nombre || '').trim(); }), kits: kits }, 'o')
				.then(function (r) { ui.cfg = r.config; opx = null; pintar(); }).catch(function () { /* */ });
			return;
		}
		pintar();
	}

	// ─── Acceso a la bodega ────────────────────────────────────────────────
	var acc = null; // {bodega, usuarios:[{id,nombre,usuario,operar,todas,asignado}], buscar, sucio}
	function cargarAcceso() {
		IDG.api(base + '/configuracion/acceso').then(function (r) { acc = { bodega: r.bodega, usuarios: r.usuarios, buscar: '', sucio: false }; pintar(); })
			.catch(function (e) { acc = { error: e.message }; pintar(); });
	}
	function tabAcceso() {
		if (!acc) { cargarAcceso(); acc = { cargando: true }; }
		if (acc.cargando) return '<div class="arm-loading"><div class="arm-loading-spinner"></div><span>Cargando…</span></div>';
		if (acc.error) return '<div class="alert warn">' + I.alert + ' ' + esc(acc.error) + '</div>';
		var q = acc.buscar.toLowerCase();
		var lista = acc.usuarios.filter(function (u) { return !q || (u.nombre + ' ' + u.usuario).toLowerCase().indexOf(q) >= 0; });
		var n = acc.usuarios.filter(function (u) { return u.asignado && !u.todas; }).length;
		var filas = lista.map(function (u) {
			return '<tr><td><label style="display:flex;gap:8px;align-items:center;cursor:pointer;margin:0">' +
				(u.todas ? '<input type="checkbox" checked disabled>' : '<input type="checkbox" data-acc-u="' + u.id + '"' + (u.asignado ? ' checked' : '') + '>') +
				'<span><b>' + esc(u.nombre) + '</b> <span style="color:var(--faint)">' + esc(u.usuario) + '</span></span></label></td>' +
				'<td>' + (u.operar ? 'Opera' : 'Solo consulta') + '</td>' +
				'<td style="color:var(--faint);font-size:12px">' + (u.todas ? 'Ve todas las bodegas (owner/admin)' : '') + '</td></tr>';
		}).join('') || '<tr><td colspan="3" style="text-align:center;color:var(--faint);padding:20px">Nadie coincide con la búsqueda.</td></tr>';
		return P.caja('Usuarios con acceso a ' + esc(acc.bodega),
			'<div style="padding:16px;display:grid;gap:12px">' +
			'<div style="font-size:12.5px;color:var(--faint);line-height:1.6">Solo los usuarios marcados ven esta bodega en el panel y reciben sus cambios en vivo. Aparecen los que tienen permiso de INDEGA (operar o consultar); el permiso se da en Seguridad › Roles. Las bodegas nuevas empiezan sin nadie asignado.</div>' +
			'<input type="search" id="c-acc-buscar" placeholder="Buscar por nombre o usuario" value="' + esc(acc.buscar) + '" style="max-width:320px">' +
			'<div style="overflow-x:auto;max-height:460px;overflow-y:auto"><table class="tbl"><thead><tr><th>Usuario</th><th style="width:130px">Permiso</th><th></th></tr></thead><tbody>' + filas + '</tbody></table></div>' +
			'<div style="display:flex;gap:10px;align-items:center"><button type="button" class="btn primary" data-acc="guardar"' + (acc.sucio ? '' : ' disabled') + '>Guardar acceso</button>' +
			'<span style="font-size:12.5px;color:var(--faint)">' + n + ' asignado(s)</span>' + msg('a') + '</div></div>',
			'Quién puede abrir esta bodega en el panel');
	}

	function marcarSucioF() { if (!ui.fmt.sucio) { ui.fmt.sucio = true; ui.msg.f = null; var b = IDG.$('[data-f="guardar"]'); if (b) b.disabled = false; } }
	function pintar() {
		if (!ui.cfg) return;
		if (tabFormatosMsg && ui.tab === 'formatos' && ui.fmt && ui.fmt.v) { if (tabFormatosMsg.m) ui.fmt.msgM = tabFormatosMsg; else ui.msg.f = tabFormatosMsg; tabFormatosMsg = null; }
		var t = ui.tab;
		P.vista.innerHTML = '<div style="display:grid;gap:16px"><div class="viewhead" style="margin-bottom:0"><h1>Configuración</h1><span class="who">Parámetros de la operación. Los cambios llegan al instante a la app del armador.</span></div>' +
			'<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px">' + TABS.map(function (x) {
				var on = x[0] === t;
				return '<button data-ctab="' + x[0] + '" class="panel" aria-pressed="' + on + '" style="text-align:left;padding:12px 14px;cursor:pointer;font:inherit;color:var(--tx);' + (on ? 'border-color:var(--accent);box-shadow:0 0 0 2px color-mix(in srgb,var(--accent) 25%,transparent);background:color-mix(in srgb,var(--accent) 6%,var(--panel))' : '') + '">' +
					'<div style="font-weight:800;font-size:14px;' + (on ? 'color:var(--accent)' : '') + '">' + x[1] + '</div><div style="font-size:12px;color:var(--faint);margin-top:2px">' + x[2] + '</div></button>';
			}).join('') + '</div>' +
			(t === 'pausas' ? tabPausas() : t === 'incidencias' ? tabIncidencias() : t === 'prioritarios' ? tabPrioritarios() : t === 'ritmo' ? tabRitmo() : t === 'formatos' ? tabFormatos() : t === 'acceso' ? tabAcceso() : t === 'operacion' ? tabOperacion() : tabGeneral()) + '</div>';
	}

	function guardar(ruta, datos, k) {
		ui.msg[k] = null;
		return IDG.api(base + '/' + ruta, datos).then(function (r) { ui.msg[k] = { ok: true, t: r.mensaje }; return r; })
			.catch(function (e) { ui.msg[k] = { ok: false, t: e.message }; pintar(); throw e; });
	}

	P.raiz.addEventListener('click', function (ev) {
		var el;
		if ((el = ev.target.closest('[data-ctab]'))) { ui.tab = el.dataset.ctab; pintar(); return; }
		if ((el = ev.target.closest('[data-quitar-m]'))) { ui.motivos.splice(+el.dataset.quitarM, 1); ui.sucioP = true; ui.msg.p = null; pintar(); return; }
		if ((el = ev.target.closest('[data-quitar-sku]'))) { ui.skus = ui.skus.filter(function (s) { return s !== el.dataset.quitarSku; }); ui.sucioS = true; ui.msg.s = null; pintar(); return; }
		if ((el = ev.target.closest('[data-f]'))) { accionFormatos(el.dataset.f, el); return; }
		if ((el = ev.target.closest('[data-opc]'))) { accionOperacion(el.dataset.opc, el); return; }
		if ((el = ev.target.closest('[data-acc="guardar"]'))) {
			el.disabled = true; el.textContent = 'Guardando…';
			var ids = acc.usuarios.filter(function (u) { return u.asignado && !u.todas; }).map(function (u) { return u.id; });
			guardar('configuracion/acceso', { usuarios: ids }, 'a').then(function () { acc.sucio = false; pintar(); }).catch(function () { /* */ });
			return;
		}
		if ((el = ev.target.closest('[data-inc-quitar]'))) { ui.inc.splice(+el.dataset.incQuitar, 1); ui.sucioI = true; ui.msg.i = null; pintar(); return; }
		if ((el = ev.target.closest('[data-inc-mover]'))) {
			var mv = el.dataset.incMover.split('|').map(Number), j = mv[0] + mv[1];
			if (j >= 0 && j < ui.inc.length) { var tmp = ui.inc[mv[0]]; ui.inc[mv[0]] = ui.inc[j]; ui.inc[j] = tmp; ui.sucioI = true; ui.msg.i = null; pintar(); }
			return;
		}
		if ((el = ev.target.closest('[data-ritmo-usar]'))) { var ru = el.dataset.ritmoUsar.split('|'); ui.ritmo.valores[ru[0]] = ru[1]; ui.ritmo.sucio = true; ui.msg.r = null; pintar(); return; }
		if (!(el = ev.target.closest('[data-c]'))) return;
		var c = el.dataset.c;
		if (c === 'guardar-inc') {
			el.disabled = true; el.textContent = 'Guardando…';
			guardar('configuracion/incidencias', { motivos: ui.inc }, 'i').then(function (r) { ui.inc = r.motivos; ui.incDefecto = false; ui.sucioI = false; ui.cfg.incidenciaMotivos = r.motivos; ui.msg.i = { ok: true, t: 'Motivos guardados. Los armadores los ven al instante.' }; pintar(); }).catch(function () { /* */ });
			return;
		}
		if (c === 'usar-todo') {
			var med = ui.ritmo.medido || {}, n = 0;
			(P.estado.familias || []).forEach(function (f) { var r = med[f.code]; if (r && r.confiable) { ui.ritmo.valores[f.id] = String(r.sugerido); n++; } });
			ui.ritmo.sucio = ui.ritmo.sucio || n > 0;
			ui.msg.r = n ? { ok: true, t: n + ' familia' + (n === 1 ? '' : 's') + ' con el ritmo medido. Revisa y toca «Guardar ritmos».' } : { ok: false, t: 'Ninguna familia tiene 10 o más marbetes válidos en el período.' };
			pintar(); return;
		}
		if (c === 'guardar-ritmos') {
			el.disabled = true; el.textContent = 'Guardando…';
			var rit = {}; Object.keys(ui.ritmo.valores).forEach(function (k) { var v = +ui.ritmo.valores[k]; rit[k] = v > 0 ? v : null; });
			guardar('configuracion/ritmos', { ritmos: rit }, 'r').then(function () { ui.ritmo.sucio = false; P.refrescar(); pintar(); }).catch(function () { /* */ });
			return;
		}
		if (c === 'sugeridos') { ui.motivos = ui.cfg.pausaSugeridos.map(function (m) { return Object.assign({}, m); }); ui.sucioP = true; pintar(); }
		else if (c === 'guardar-pausas') {
			el.disabled = true; el.textContent = 'Guardando…';
			guardar('configuracion/pausas', { motivos: ui.motivos }, 'p').then(function (r) { ui.motivos = r.motivos; ui.porDefecto = !r.motivos.length; ui.sucioP = false; ui.cfg.pausaMotivos = r.motivos; ui.msg.p = { ok: true, t: 'Motivos guardados. Los armadores los ven al instante.' }; pintar(); }).catch(function () { /* */ });
		} else if (c === 'guardar-skus') {
			el.disabled = true; el.textContent = 'Guardando…';
			guardar('configuracion/prioritarios', { texto: ui.skus.join('\n') }, 's').then(function (r) { ui.skus = r.skus; ui.sucioS = false; ui.msg.s = { ok: true, t: 'Guardado. Los armadores lo ven al instante.' }; pintar(); }).catch(function () { /* */ });
		}
	});
	function accionFormatos(f, el) {
		var F = ui.fmt;
		if (f === 'subir') IDG.$('#c-maestro').click();
		else if (f === 'cancelar-maestro') { F.nuevo = null; pintar(); }
		else if (f === 'ver-todos') { F.verTodos = !F.verTodos; pintar(); }
		else if (f === 'ver-lista') { F.verLista = !F.verLista; if (F.verLista && !F.lista) cargarLista(); pintar(); }
		else if (f === 'guardar-maestro') {
			el.disabled = true; el.textContent = 'Guardando…';
			IDG.api(base + '/configuracion/maestro', {}).then(function (r) { ui.fmt = null; tabFormatosMsg = { ok: true, t: r.mensaje, m: true }; pintar(); })
				.catch(function (e) { F.msgM = { ok: false, t: e.message }; pintar(); });
		} else if (f === 'guardar') {
			el.disabled = true; el.textContent = 'Guardando…';
			guardar('configuracion/formatos', { estiba: F.estiba, formatos: F.medidas }, 'f').then(function (r) { ui.fmt = null; tabFormatosMsg = { ok: true, t: r.mensaje }; pintar(); }).catch(function () { /* */ });
		}
	}
	var tabFormatosMsg = null;
	P.raiz.addEventListener('change', function (ev) {
		if (ev.target.id !== 'c-maestro' || !ev.target.files[0]) return;
		var F = ui.fmt, fd = new FormData(); fd.append('archivo', ev.target.files[0]);
		F.msgM = null; F.nuevo = null;
		IDG.api(base + '/configuracion/maestro/leer', fd).then(function (r) { F.nuevo = r; pintar(); }).catch(function (e) { F.msgM = { ok: false, t: e.message }; pintar(); });
	});
	var esperaBuscar = null;
	P.raiz.addEventListener('input', function (ev) {
		var t = ev.target;
		if (ui.fmt && t.dataset.estiba) { ui.fmt.estiba[t.dataset.estiba] = +t.value || 0; marcarSucioF(); return; }
		if (ui.fmt && t.dataset.medida) {
			var c = t.dataset.medida, k = t.dataset.k, n = Number(String(t.value).replace(',', '.')), m = Object.assign({}, ui.fmt.medidas[c] || {});
			if (!String(t.value).trim() || !isFinite(n) || n <= 0) delete m[k]; else m[k] = n;
			if (m.largo || m.ancho || m.alto || m.peso) ui.fmt.medidas[c] = m; else delete ui.fmt.medidas[c];
			marcarSucioF(); return;
		}
		if (t.dataset.inc !== undefined) {
			var mi = ui.inc[+t.dataset.inc];
			if (t.dataset.campo === 'activo') { mi.activo = t.checked; ui.sucioI = true; ui.msg.i = null; pintar(); return; }
			mi.nombre = t.value;
			if (!ui.sucioI) { ui.sucioI = true; ui.msg.i = null; var bi = IDG.$('[data-c="guardar-inc"]'); if (bi) bi.disabled = false; }
			return;
		}
		if (t.dataset.ritmoFam) {
			ui.ritmo.valores[t.dataset.ritmoFam] = t.value;
			if (!ui.ritmo.sucio) { ui.ritmo.sucio = true; ui.msg.r = null; var br = IDG.$('[data-c="guardar-ritmos"]'); if (br) br.disabled = false; }
			return;
		}
		if (t.id === 'c-buscar-maestro') { ui.fmt.buscar = t.value; clearTimeout(esperaBuscar); esperaBuscar = setTimeout(cargarLista, 300); return; }
		if (t.dataset.m !== undefined) {
			var m = ui.motivos[+t.dataset.m], k = t.dataset.campo;
			if (k === 'activo') { m.activo = t.checked; ui.sucioP = true; pintar(); return; }
			m[k] = k === 'nombre' ? t.value : k === 'maxPorTurno' ? (t.value ? +t.value : null) : +t.value;
			if (!ui.sucioP) { ui.sucioP = true; ui.msg.p = null; var b = IDG.$('[data-c="guardar-pausas"]'); if (b) b.disabled = false; }
			return;
		}
		if (t.form && t.form.id === 'c-general') {
			ui.gen[t.name] = t.value;
			if (t.name === 'metaProdHora') { var meta = +t.value || 0; IDG.$('#c-ejemplo').textContent = 'Con la meta general, un marbete de 60 unidades debería tomar ' + (meta > 0 ? Math.round(3600 / meta) + ' min' : '—') + ' (60 × 60 ÷ ' + (meta || '—') + '). Cada familia puede tener su propio ritmo en la pestaña «Ritmo por familia».'; }
		}
	});
	P.raiz.addEventListener('change', function (ev) {
		var t = ev.target;
		if (t.dataset.ritmo) { ui.ritmo[t.dataset.ritmo] = +t.value; ui.ritmo.medido = null; pintar(); return; }
		if (t.dataset.ritmoFam) { pintar(); return; }
		if (t.dataset.accU && acc && acc.usuarios) {
			acc.usuarios.forEach(function (u) { if (String(u.id) === t.dataset.accU) u.asignado = t.checked; });
			acc.sucio = true; ui.msg.a = null; pintar();
		}
	});
	P.raiz.addEventListener('input', function (ev) {
		if (ev.target.id !== 'c-acc-buscar' || !acc) return;
		acc.buscar = ev.target.value; pintar();
		var b = IDG.$('#c-acc-buscar'); if (b) { b.focus(); b.setSelectionRange(acc.buscar.length, acc.buscar.length); }
	});
	P.raiz.addEventListener('submit', function (ev) {
		var f = ev.target;
		if (f.id === 'c-inc-nuevo') {
			ev.preventDefault();
			var ni = f.elements.nombre.value.trim(); if (!ni) return;
			if (ui.inc.some(function (m) { return m.nombre.trim().toLowerCase() === ni.toLowerCase(); })) { IDG.toast('Ese motivo ya existe.', 'warn'); return; }
			ui.inc.push({ id: '', nombre: ni, activo: true }); ui.sucioI = true; ui.msg.i = null; pintar();
			return;
		}
		if (f.id === 'c-nuevo') {
			ev.preventDefault();
			var n = f.elements.nombre.value.trim(); if (!n) return;
			if (ui.motivos.some(function (m) { return m.nombre.toLowerCase() === n.toLowerCase(); })) { ui.msg.p = { ok: false, t: 'Ya existe un motivo «' + n + '».' }; pintar(); return; }
			var mx = +f.elements.max.value;
			ui.motivos.push({ id: '', nombre: n, minutos: Math.max(1, Math.round(+f.elements.minutos.value) || 1), maxPorTurno: mx > 0 ? Math.round(mx) : null, activo: true });
			ui.sucioP = true; ui.msg.p = null; pintar();
		} else if (f.id === 'c-sku') {
			ev.preventDefault();
			// Mismo criterio que OrdenArmado::parsearSkus: separa por comas, espacios o saltos de línea.
			var nuevos = f.elements.texto.value.split(/[\s,;]+/).map(function (s) { return s.trim().toUpperCase(); }).filter(function (s) { return s && ui.skus.indexOf(s) < 0; });
			if (!nuevos.length) return;
			ui.skus = ui.skus.concat(nuevos.filter(function (s, i) { return nuevos.indexOf(s) === i; })); ui.sucioS = true; ui.msg.s = null; pintar();
		} else if (f.id === 'c-general') {
			ev.preventDefault();
			var d = {}; Object.keys(ui.gen).forEach(function (k) { var e = f.elements[k]; if (e) d[k] = e.type === 'number' ? (e.value === '' ? 0 : +e.value) : e.value; });
			var b = f.querySelector('[type=submit]'); b.disabled = true; b.textContent = 'Guardando…';
			guardar('configuracion/general', d, 'g').then(function () { Object.assign(ui.gen, d); ui.msg.g = { ok: true, t: '✓ Guardado' }; pintar(); P.refrescar(); }).catch(function () { /* */ });
		}
	});

	cargar();
})();
