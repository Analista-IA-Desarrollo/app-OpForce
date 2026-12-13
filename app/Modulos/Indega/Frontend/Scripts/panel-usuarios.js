/*
 * INDEGA nativo · Usuarios (port de mod-usuarios.tsx + mod-armador.tsx + mod-personal.tsx).
 * Armadores: control de la jornada, asignar a familia (roster), tabla y equipos por familia.
 * Supervisores, patinadores, contadores, auditores de cargue, auxiliares de retornos y montacarguistas: lista, ficha y
 * formulario. Cada cargo entra a la app de piso y ve solo lo suyo (Personal::FUNCIONES); el supervisor ve todo.
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, esc = IDG.esc, I = IDG.I;
	var COLORES = ['#0E7C7B', '#7C3AED', '#D97706', '#DC2626', '#16A34A', '#2563EB'];
	var ROL = {
		armador: { uno: 'armador', varios: 'Armadores', desc: 'Arman los marbetes escaneando el QR de su familia.' },
		supervisor: { uno: 'supervisor', varios: 'Supervisores', desc: 'Recorren sus familias en celular o tablet.' },
		patinador: { uno: 'patinador', varios: 'Patinadores', desc: 'Recogen pallets, cargan camiones, reabastecen y reubican.' },
		contador: { uno: 'contador', varios: 'Contadores', desc: 'Conteos cíclicos y reportan producto fuera de su lugar.' },
		auditor: { uno: 'auditor de cargue', varios: 'Auditores de cargue', desc: 'Patio, puertas, auditoría de pallets, manifiesto y salida.' },
		retornos: { uno: 'auxiliar de retornos', varios: 'Retornos', desc: 'Lo que vuelve en el camión: devoluciones y envases.' },
		montacarga: { uno: 'montacarguista', varios: 'Montacarguistas', desc: 'Bajan de la reserva, reubican pallets y cargan.' },
	};
	var ui = { tipo: 'armador', turno: 0, form: null, sel: null, ocupado: false };
	try { var t = localStorage.getItem('idg.usuarios-tipo'); if (ROL[t]) ui.tipo = t; } catch (e) { /* */ }

	P.vista.innerHTML =
		'<div style="margin-top:4px"><div class="viewhead" style="margin-top:0"><h1>Usuarios</h1><span class="who">Todo el personal de piso. Entran a la app con su cédula y cada uno ve la pantalla de su rol.</span></div>' +
		'<div id="u-tabs" role="tablist" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:10px;margin-bottom:16px"></div>' +
		'<div id="u-cuerpo"></div></div>';


	function pintarTabs(e) {
		var per = e.personal || [];
		var n = {}; Object.keys(ROL).forEach(function (k) { n[k] = per.filter(function (p) { return (p.rol || 'armador') === k; }).length; });
		IDG.$('#u-tabs').innerHTML = Object.keys(ROL).map(function (k) {
			var on = k === ui.tipo;
			return '<button role="tab" aria-selected="' + on + '" data-tab="' + k + '" class="panel" style="text-align:left;padding:12px 14px;cursor:pointer;font:inherit;color:var(--tx);' +
				(on ? 'border-color:var(--accent);box-shadow:0 0 0 2px var(--accent-soft),var(--shadow);background:color-mix(in srgb,var(--accent) 6%,var(--panel))' : '') + '">' +
				'<div style="display:flex;align-items:baseline;gap:8px"><b style="font-size:15px;flex:1;' + (on ? 'color:var(--accent)' : '') + '">' + ROL[k].varios + '</b><span class="mono" style="font-size:20px;font-weight:700">' + n[k] + '</span></div>' +
				'<div style="font-size:12px;color:var(--mut);margin-top:3px">' + ROL[k].desc + '</div></button>';
		}).join('');
	}

	// ─── Armadores (mod-armador) ──────────────────────────────────────────
	function pintarArmadores(e) {
		var b = e.bodega, arms = P.armadores(), ms = e.marbetes || [];
		var pend = ms.filter(function (m) { return m.status === 'pending'; });
		var hechos = ms.filter(function (m) { return m.status === 'completed'; });
		var activos = ms.filter(function (m) { return m.status === 'active'; });
		var asignados = arms.filter(function (a) { return a.zonaAsignadaId; });
		var trabajando = arms.filter(function (a) { return activos.some(function (m) { return m.armadorId === a.id; }); });
		// Igual que JornadasServicio::iniciar: sirven los pendientes del turno (sin archivar), aunque se hayan cargado anoche.
		var pendHoy = pend;
		var hayHoy = pendHoy.length > 0;
		var pausada = b.jornadaActiva && b.jornadaPausedAt;
		var turnos = b.turnos || [];
		var h = '';

		if (!b.jornadaActiva) {
			h += '<div style="background:' + (!hayHoy ? 'rgba(239,68,68,0.08)' : 'rgba(245,158,11,0.10)') + ';border:1px solid ' + (!hayHoy ? 'rgba(239,68,68,0.25)' : 'rgba(245,158,11,0.25)') + ';border-radius:10px;padding:12px 14px;display:flex;gap:10px;align-items:flex-start">' +
				'<span style="font-size:16px;flex:none">' + (!hayHoy ? '🚫' : '⚠️') + '</span><div style="flex:1"><div style="font-weight:800;font-size:12px;color:' + (!hayHoy ? '#b91c1c' : '#92400e') + '">' + (!hayHoy ? 'No se puede iniciar — no hay marbetes pendientes' : 'Listo para iniciar') + '</div>' +
				'<div style="font-size:11px;color:var(--mut);margin-top:3px;line-height:1.5">' + (!hayHoy
					? '<b>1. Cargue los marbetes del turno</b> en <b>Carga SAP</b> (Excel o PDF sin orden, el sistema los reacomoda por <b>familia</b>). Luego <b>2. Asigne familias</b> a armadores. Ahora no hay marbetes pendientes sin archivar — por eso el botón está bloqueado.'
					: 'Tiene <b style="color:#065f46">' + pendHoy.length + ' marbetes pendientes del turno</b> (sirven aunque se hayan cargado anoche). Asigne familias y elija turno para iniciar.') + '</div>' +
				(asignados.length === 0 && hayHoy ? '<div style="font-size:11px;color:#92400e;margin-top:6px">⚠️ Aún no hay armadores asignados a familias — asigne al menos uno para ver productividad.</div>' : '') +
				'</div></div>';
		}
		if (b.vencida) {
			h += '<div class="alert warn" style="margin:0"><div class="at">' + I.alert + ' El turno ya terminó (' + esc(b.jornadaShiftInicio) + '–' + esc(b.jornadaShiftFin) + ')</div><div class="ab">Finalice la jornada para archivar los marbetes del turno y dejar las familias en cero para el siguiente.</div></div>';
		}

		// Barra de jornada
		var chip = b.jornadaActiva ? (pausada ? ['PAUSADA', 'rgba(245,158,11,0.12)', '#F59E0B'] : ['ACTIVA', 'rgba(16,185,129,0.12)', '#10B981']) : ['INACTIVA', 'rgba(107,114,128,0.12)', '#6B7280'];
		h += '<div class="panel" style="padding:14px 18px"><div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px"><div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">' +
			'<div style="display:flex;align-items:center;gap:6px;padding:5px 12px;border-radius:20px;font-size:12px;font-weight:600;background:' + chip[1] + ';color:' + chip[2] + '"><span style="width:8px;height:8px;border-radius:50%;background:currentColor;' + (b.jornadaActiva && !pausada ? 'animation:pulse 2s infinite' : '') + '"></span>' + chip[0] + '</div>' +
			'<div style="display:flex;gap:14px;font-size:12px;flex-wrap:wrap"><span><b style="color:var(--accent)">' + asignados.length + '</b><span style="color:var(--faint)">/' + arms.length + ' asignados</span></span>' +
			'<span><b style="color:#10B981">' + trabajando.length + '</b><span style="color:var(--faint)"> trabajando</span></span>' +
			'<span><b style="color:#F59E0B">' + pend.length + '</b><span style="color:var(--faint)"> en cola</span></span>' +
			'<span><b style="color:#10B981">' + hechos.length + '</b><span style="color:var(--faint)"> hechos</span></span></div></div>' +
			'<div style="display:flex;gap:6px;align-items:center;flex-wrap:wrap" data-op>';
		if (!b.jornadaActiva) {
			h += '<div style="display:flex;gap:3px;background:var(--panel);border-radius:8px;padding:2px">' + turnos.map(function (s, i) {
				return '<button data-turno="' + i + '" style="padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;border:none;cursor:pointer;background:' + (i === ui.turno ? '#10B981' : 'transparent') + ';color:' + (i === ui.turno ? '#fff' : 'var(--faint)') + '">' + esc(s.label) + ' <span class="mono" style="opacity:.8">' + esc(s.inicio) + '–' + esc(s.fin) + '</span></button>';
			}).join('') + '</div>' +
				'<button class="btn primary sm" data-acc="iniciar" ' + (!hayHoy || ui.ocupado ? 'disabled' : '') + ' style="background:' + (!hayHoy ? 'var(--line)' : '#10B981') + ';border-color:transparent;color:' + (!hayHoy ? 'var(--faint)' : '#fff') + ';cursor:' + (!hayHoy ? 'not-allowed' : 'pointer') + '">' + (ui.ocupado ? 'Iniciando...' : '▶ Iniciar') + '</button>' +
				(!hayHoy ? '<span style="font-size:11px;color:#b91c1c;font-weight:600;white-space:nowrap">← Faltan marbetes pendientes</span>' : '');
		} else if (pausada) {
			h += '<button class="btn primary sm" data-acc="reanudar" style="background:#10B981;border-color:transparent;color:#fff">▶ Reanudar</button><button class="btn sm" data-acc="finalizar" style="background:#EF4444;border-color:transparent;color:#fff">⏹ Finalizar</button>';
		} else {
			h += '<button class="btn sm" data-acc="pausar" style="background:#F59E0B;border-color:transparent;color:#fff">⏸ Pausar</button><button class="btn sm" data-acc="finalizar" style="background:#EF4444;border-color:transparent;color:#fff">⏹ Finalizar</button>';
		}
		h += '</div></div></div>';

		// Asignar a familia
		var colaDe = {};
		pend.forEach(function (m) { if (!m.armadorId) colaDe[m.zonaId] = (colaDe[m.zonaId] || 0) + 1; });
		var fams = (e.familias || []).slice().sort(function (a, c) { return (colaDe[c.id] || 0) - (colaDe[a.id] || 0) || a.code.localeCompare(c.code); });
		h += '<div class="panel" style="padding:14px 18px" data-op><div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">' +
			'<span style="font-size:13px;font-weight:600;color:var(--faint);white-space:nowrap">Asignar a familia:</span>' +
			'<select id="u-pick-a" class="idg-sel"><option value="">Armador...</option>' + arms.map(function (a) { return '<option value="' + a.id + '">' + esc(a.name) + (a.zonaAsignadaCode ? ' (' + esc(a.zonaAsignadaCode) + ')' : '') + '</option>'; }).join('') + '</select>' +
			'<span style="color:var(--faint);font-size:12px">→</span>' +
			'<select id="u-pick-f" class="idg-sel" style="min-width:180px"><option value="">Familia...</option>' + fams.map(function (f) { return '<option value="' + f.id + '">' + esc(f.code) + (colaDe[f.id] ? ' (' + colaDe[f.id] + ' en cola)' : '') + '</option>'; }).join('') + '</select>' +
			'<input id="u-pick-m" class="idg-sel" placeholder="Motivo (opcional)" maxlength="200" style="min-width:160px">' +
			'<button class="btn primary sm" data-acc="asignar">Asignar</button></div></div>';

		// Tabla
		var ordenados = arms.slice().sort(function (a, c) { return (c.zonaAsignadaId ? 1 : 0) - (a.zonaAsignadaId ? 1 : 0) || a.name.localeCompare(c.name); });
		var th = function (t, al) { return '<th style="padding:10px 14px;text-align:' + (al || 'left') + ';font-size:11px;font-weight:600;color:var(--faint);text-transform:uppercase;letter-spacing:.04em">' + t + '</th>'; };
		h += '<div class="panel" style="padding:0;overflow:hidden"><div class="panel-h"><h3>Armadores (' + arms.length + ')</h3><button class="btn primary sm" data-acc="nuevo" data-op>+ Nuevo</button></div>';
		if (!arms.length) {
			h += '<div style="padding:40px;text-align:center"><div style="font-size:40px;margin-bottom:12px">👷</div><div style="font-size:14px;font-weight:600;margin-bottom:6px">Sin armadores</div><div style="font-size:12px;color:var(--mut);margin-bottom:16px">Agrega armadores para empezar a asignar familias.</div><button class="btn primary" data-acc="nuevo" data-op>+ Agregar armador</button></div>';
		} else {
			h += '<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:13px"><thead><tr style="border-bottom:2px solid var(--line);background:var(--panel2)">' + th('Armador') + th('Familia') + th('Ahora') + th('Hoy') + th('Costo/h') + th('Acciones', 'center') + '</tr></thead><tbody>' +
				ordenados.map(function (a) {
					var act = activos.find(function (m) { return m.armadorId === a.id; });
					var st = (e.ranking || []).find(function (r) { return r.armadorId === a.id; });
					return '<tr style="border-bottom:1px solid var(--line)"><td style="padding:10px 14px"><div style="display:flex;align-items:center;gap:8px"><span class="avatar" style="background:' + esc(a.color) + ';width:26px;height:26px;font-size:11px">' + esc((a.name || '?')[0]) + '</span><div><div style="font-weight:500">' + esc(a.name) + '</div>' + (a.cedula ? '<div style="font-size:10px;color:var(--faint)">CC ' + esc(a.cedula) + '</div>' : '') + '</div></div></td>' +
						'<td style="padding:10px 14px">' + (a.zonaAsignadaCode ? '<span class="mono" style="font-weight:600;color:var(--accent);font-size:12px">' + esc(a.zonaAsignadaCode) + '</span>' : '<span style="color:var(--faint);font-size:12px">—</span>') + '</td>' +
						'<td style="padding:10px 14px;font-size:12px">' + (act ? '<span style="color:var(--s-active);font-weight:600">● ' + esc(act.code) + (act.pausedAt ? ' <span style="color:var(--s-paused)">⏸</span>' : '') + '</span>' : '<span style="color:var(--faint)">—</span>') + '</td>' +
						'<td style="padding:10px 14px;font-size:12px" class="mono">' + (st ? st.marbetes + ' mb · ' + st.undHora + ' u/h' : '—') + '</td>' +
						'<td style="padding:10px 14px" class="mono">' + (a.costPerHour ? '$' + IDG.n(a.costPerHour) : '<span style="color:var(--faint)">—</span>') + '</td>' +
						'<td style="padding:10px 14px;text-align:center"><div style="display:flex;gap:4px;justify-content:center" data-op><button class="btn ghost sm" data-acc="editar" data-id="' + a.id + '">Editar</button>' +
						(a.zonaAsignadaCode ? '<button class="btn ghost sm" style="color:var(--s-not)" data-acc="quitar-familia" data-id="' + a.id + '">Quitar familia</button>' : '') +
						'<button class="btn ghost sm" style="color:var(--s-not)" data-acc="retirar" data-id="' + a.id + '">Eliminar</button></div></td></tr>';
				}).join('') + '</tbody></table></div>';
		}
		h += '</div>';

		// Equipos por familia
		var porFam = {};
		arms.forEach(function (a) { var k = a.zonaAsignadaCode || 'Sin familia'; (porFam[k] = porFam[k] || []).push(a); });
		var claves = Object.keys(porFam).sort();
		h += '<div class="panel" style="padding:16px"><div style="display:flex;align-items:center;gap:8px;margin-bottom:12px"><span style="width:28px;height:28px;border-radius:8px;display:grid;place-items:center;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff">' + I.users + '</span><div><div style="font-weight:800;font-size:13px">Equipos por familia — rendimiento simultáneo</div><div style="font-size:11px;color:var(--faint)">Mismo indicador que ve el armador en «Yo». Se actualiza en vivo por familia.</div></div></div>';
		if (!claves.length) h += '<div style="padding:12px;text-align:center;color:var(--faint);font-size:12px">Sin equipos aún</div>';
		else {
			h += '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px">' + claves.map(function (fam) {
				var eq = porFam[fam].slice().sort(function (a, c) { return (c.prodH || 0) - (a.prodH || 0); });
				var max = Math.max.apply(null, eq.map(function (a) { return a.prodH || 0; }).concat([1]));
				var fm = ms.filter(function (m) { return m.zonaCode === fam; });
				return '<div style="border:1px solid var(--line);border-radius:12px;padding:12px;background:var(--panel2)"><div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px"><div style="font-weight:800;font-size:12px;display:flex;align-items:center;gap:6px"><span style="width:8px;height:8px;border-radius:50%;background:var(--accent)"></span>Familia ' + esc(fam) + '</div><span style="font-size:10px;padding:2px 7px;border-radius:999px;background:var(--accent-soft);color:var(--accent);font-weight:700">' + eq.length + ' armadores</span></div>' +
					'<div style="font-size:11px;color:var(--faint);margin-bottom:8px">' + fm.filter(function (m) { return m.status === 'completed'; }).length + ' hechos · ' + fm.filter(function (m) { return m.status === 'active'; }).length + ' en curso · ' + fm.length + ' marbetes</div><div style="display:grid;gap:6px">' +
					eq.map(function (a, i) {
						var enCurso = activos.some(function (m) { return m.armadorId === a.id; });
						return '<div style="display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:10px;background:' + (i === 0 ? 'linear-gradient(90deg,#f59e0b0f,transparent)' : 'var(--panel)') + ';border:' + (i === 0 ? '1px solid #f59e0b22' : '1px solid var(--line)') + '">' +
							'<div style="width:20px;text-align:center;font-weight:900;font-size:11px;color:' + (['#f59e0b', '#94a3b8', '#b45309'][i] || 'var(--faint)') + '">' + (i + 1) + '</div>' +
							'<div style="width:26px;height:26px;border-radius:8px;display:grid;place-items:center;background:' + esc(a.color) + ';color:#fff;font-weight:800;font-size:11px">' + esc((a.name || '?')[0]) + '</div>' +
							'<div style="flex:1;min-width:0"><div style="font-weight:700;font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(a.name) + (i === 0 ? ' <span style="font-size:9px;padding:1px 5px;border-radius:999px;background:#f59e0b18;color:#b45309">LÍDER</span>' : '') + '</div>' +
							'<div style="height:4px;border-radius:999px;background:var(--panel2);border:1px solid var(--line);overflow:hidden;margin-top:4px"><div style="height:100%;width:' + ((a.prodH || 0) / max * 100) + '%;background:' + (i === 0 ? 'linear-gradient(90deg,#f59e0b,#fbbf24)' : 'linear-gradient(90deg,var(--accent),#34d399)') + '"></div></div></div>' +
							'<div style="text-align:right"><div style="font-weight:800;font-size:11px" class="mono">' + (a.prodH || 0) + '<span style="font-size:9px;color:var(--faint)"> p/h</span></div><div style="font-size:9px;color:' + (enCurso ? 'var(--s-active)' : 'var(--faint)') + ';font-weight:700">' + (enCurso ? '● En curso' : '○') + '</div></div></div>';
					}).join('') + '</div></div>';
			}).join('') + '</div>';
		}
		h += '</div>';
		return h;
	}

	// ─── Supervisores / patinadores (mod-personal) ────────────────────────
	function pintarPersonal(e, rol) {
		var t = ROL[rol], lista = (e.personal || []).filter(function (p) { return p.rol === rol; });
		var nombreFam = function (c) { var f = (e.familias || []).find(function (z) { return z.code === c; }); return f && f.name ? f.name : c; };
		var h = '<div class="panel"><div class="panel-h" style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px"><h3>' + t.varios + ' (' + lista.length + ')</h3><button class="btn primary sm" data-acc="nuevo" data-op>+ Agregar ' + t.uno + '</button></div>';
		if (!lista.length) h += '<div style="padding:30px;text-align:center;color:var(--mut);font-size:13px">Aún no hay ' + t.varios.toLowerCase() + '. ' + t.desc + '</div>';
		else {
			// Contador, patinador y montacarguista: lo que llevan en el turno (conteos o tareas de mover) y lo que tienen asignado.
			var mide = rol === 'contador' ? 'conteo' : rol === 'patinador' || rol === 'montacarga' ? 'mover' : null, tt = e.tareasTurno || {};
			var turno = function (p) {
				var t = tt[p.id] || { mover: 0, unidades: 0, conteos: 0, cuadrados: 0, pendientes: 0 };
				var hecho = mide === 'conteo' ? t.conteos + ' contadas' + (t.conteos ? ' · ' + Math.round(t.cuadrados / t.conteos * 100) + '% cuadró a la 1.ª' : '') : t.mover + ' tareas · ' + t.unidades + ' und';
				return '<td style="font-size:12px"><div>' + esc(hecho) + '</div><div style="color:' + (t.pendientes ? 'var(--accent)' : 'var(--faint)') + '">' + (t.pendientes ? t.pendientes + ' asignadas por hacer' : 'Nada asignado') + '</div></td>';
			};
			h += '<table class="tbl"><thead><tr><th>Persona</th>' + (rol === 'supervisor' ? '<th>Familias</th>' : '') + (mide ? '<th>En el turno</th>' : '') + '<th>Acceso</th><th style="text-align:right">Acciones</th></tr></thead><tbody>' + lista.map(function (p) {
				return '<tr data-sel="' + p.id + '" style="cursor:pointer;' + (p.id === ui.sel ? 'background:color-mix(in srgb,var(--accent) 7%,transparent)' : '') + '"><td><div style="display:flex;gap:10px;align-items:center"><span class="avatar" style="background:' + esc(p.color) + ';width:28px;height:28px;font-size:11px">' + esc((p.name || '?')[0]) + '</span><div><div style="font-weight:500">' + esc(p.name) + '</div><div style="font-size:11px;color:var(--faint)">CC: ' + esc(p.cedula) + '</div></div></div></td>' +
					(rol === 'supervisor' ? '<td style="font-size:12px;color:var(--mut);max-width:260px">' + (p.familiasSupervisa && p.familiasSupervisa.length ? p.familiasSupervisa.map(nombreFam).map(esc).join(', ') : 'Todas') + '</td>' : '') +
					(mide ? turno(p) : '') +
					'<td style="font-size:11.5px"><span style="color:var(--mut)">Entra con CC ' + esc(p.cedula) + '</span></td>' +
					'<td style="text-align:right;white-space:nowrap" data-op><button class="btn sm" style="margin-right:6px" data-acc="editar" data-id="' + p.id + '">Editar</button><button class="btn sm" style="color:var(--s-not)" data-acc="retirar" data-id="' + p.id + '">Eliminar</button></td></tr>';
			}).join('') + '</tbody></table>';
		}
		h += '</div>';
		return h;
	}

	function formulario(e) {
		var f = ui.form, rol = f.rol, t = ROL[rol];
		var h = '<div class="panel-h"><h3>' + (f.id ? 'Editar ' + t.uno : 'Nuevo ' + t.uno) + '</h3><button class="btn ghost sm" data-acc="cerrar">✕</button></div><div style="padding:16px"><form id="u-form" autocomplete="off">' +
			'<div class="field"><label>Cédula (con esto entra a la app)</label><input name="cedula" inputmode="numeric" value="' + esc(f.cedula) + '" ' + (f.id ? 'disabled' : '') + ' placeholder="Ej. 1234567890"><div id="u-ced" style="font-size:11px;color:var(--mut);margin-top:4px"></div></div>' +
			'<div class="field"><label>Nombre completo</label><input name="nombre" value="' + esc(f.nombre) + '" placeholder="Ej. Juan Torres"></div>' +
			(f.id && rol !== 'armador' ? '<div class="field"><label>Cargo</label><select name="rol">' + Object.keys(ROL).filter(function (k) { return k !== 'armador'; }).map(function (k) {
				return '<option value="' + k + '"' + (k === rol ? ' selected' : '') + '>' + esc(ROL[k].uno.charAt(0).toUpperCase() + ROL[k].uno.slice(1)) + '</option>'; }).join('') + '</select></div>' : '') +
			(rol === 'armador' ? '<div class="field"><label>Costo por hora (opcional)</label><input name="costoHora" type="number" min="0" step="0.01" value="' + esc(f.costoHora || '') + '" placeholder="Ej. 6500"></div>' : '');
		if (rol === 'supervisor') {
			h += '<div class="field"><label>Familias que supervisa (ninguna = todas)</label><div style="max-height:240px;overflow:auto;border:1px solid var(--line);border-radius:9px;padding:6px">' +
				((e.familias || []).map(function (z) { return '<label style="display:flex;gap:8px;align-items:center;padding:6px;font-size:13px;cursor:pointer;color:var(--tx)"><input type="checkbox" name="fam" value="' + esc(z.code) + '" ' + (f.familias.indexOf(z.code) >= 0 ? 'checked' : '') + ' style="width:auto"><span>' + esc(z.name || z.code) + '</span><span style="margin-left:auto;font-size:11px;color:var(--faint)">Sector ' + esc(z.sector) + '</span></label>'; }).join('') || '<div style="font-size:12px;color:var(--mut);padding:6px">No hay familias creadas.</div>') + '</div></div>';
		}
		h += '<div class="field"><label>Color</label><div style="display:flex;gap:6px">' + COLORES.map(function (c) { return '<label style="cursor:pointer"><input type="radio" name="color" value="' + c + '" ' + (f.color === c ? 'checked' : '') + ' style="display:none"><span style="display:block;width:24px;height:24px;border-radius:50%;background:' + c + ';' + (f.color === c ? 'box-shadow:0 0 0 2px var(--panel),0 0 0 4px ' + c : '') + '"></span></label>'; }).join('') + '</div></div>' +
			'<div id="u-err"></div><div style="display:flex;gap:8px"><button class="btn primary" style="flex:1" type="submit">' + (f.id ? 'Guardar' : 'Crear ' + t.uno) + '</button><button class="btn" type="button" data-acc="cerrar">Cancelar</button></div>' +
			'<p style="font-size:11.5px;color:var(--mut);margin-top:12px;line-height:1.5">La persona queda como <b>tercero</b> de OpForce (si la cédula ya existe, se usa ese registro) y entra a la app de piso en <b>' + esc(location.origin) + '/indega/piso</b> con su cédula.</p></form></div>';
		return h;
	}

	function pintar(e) {
		pintarTabs(e);
		var cuerpo = IDG.$('#u-cuerpo');
		var principal = ui.tipo === 'armador' ? '<div style="display:flex;flex-direction:column;gap:16px">' + pintarArmadores(e) + '</div>' : pintarPersonal(e, ui.tipo);
		var lado = IDG.$('#u-lado');
		if (!lado || cuerpo.dataset.tipo !== ui.tipo) {
			cuerpo.dataset.tipo = ui.tipo;
			cuerpo.innerHTML = '<div class="idg-dos" style="display:grid;grid-template-columns:minmax(0,1fr)' + (ui.form ? ' 380px' : '') + ';gap:16px;align-items:start"><div id="u-main"></div><div id="u-lado" class="panel" style="position:sticky;top:16px;' + (ui.form ? '' : 'display:none') + '"></div></div>';
			if (ui.form) IDG.$('#u-lado').innerHTML = formulario(e);
		}
		// Lo que la persona estaba eligiendo no se pierde al repintar.
		var guardar = ['#u-pick-a', '#u-pick-f', '#u-pick-m'].map(function (k) { var x = IDG.$(k); return x ? x.value : ''; });
		IDG.$('#u-main').innerHTML = principal;
		['#u-pick-a', '#u-pick-f', '#u-pick-m'].forEach(function (k, i) { var x = IDG.$(k); if (x && guardar[i]) x.value = guardar[i]; });
	}

	function abrirForm(p) {
		var rol = p ? (p.rol || 'armador') : ui.tipo;
		ui.form = p ? { id: p.id, rol: rol, cedula: p.cedula, nombre: p.name, costoHora: p.costPerHour, familias: p.familiasSupervisa || [], color: p.color }
			: { id: null, rol: rol, cedula: '', nombre: '', costoHora: '', familias: [], color: COLORES[Math.floor(Math.random() * COLORES.length)] };
		var g = IDG.$('.idg-dos'); g.style.gridTemplateColumns = 'minmax(0,1fr) 380px';
		var l = IDG.$('#u-lado'); l.style.display = ''; l.innerHTML = formulario(P.estado);
		var c = l.querySelector('[name=cedula]'); if (c && !c.disabled) c.focus();
	}
	function cerrarForm() { ui.form = null; var g = IDG.$('.idg-dos'); if (g) g.style.gridTemplateColumns = 'minmax(0,1fr)'; var l = IDG.$('#u-lado'); if (l) { l.style.display = 'none'; l.innerHTML = ''; } }

	// ─── Eventos ──────────────────────────────────────────────────────────
	P.raiz.addEventListener('click', function (ev) {
		var tab = ev.target.closest('[data-tab]');
		if (tab) { ui.tipo = tab.dataset.tab; ui.sel = null; cerrarForm(); try { localStorage.setItem('idg.usuarios-tipo', ui.tipo); } catch (e) { /* */ } pintar(P.estado); return; }
		var tu = ev.target.closest('[data-turno]');
		if (tu) { ui.turno = +tu.dataset.turno; pintar(P.estado); return; }
		var el = ev.target.closest('[data-acc]');
		if (!el) return;
		var acc = el.dataset.acc, id = el.dataset.id ? +el.dataset.id : null, b = P.estado.bodega;
		if (acc === 'iniciar') {
			var s = (b.turnos || [])[ui.turno];
			ui.ocupado = true; pintar(P.estado);
			P.accion('jornada/iniciar', s ? { inicio: s.inicio, fin: s.fin } : {}).finally(function () { ui.ocupado = false; pintar(P.estado); });
		} else if (acc === 'pausar') P.accion('jornada/pausar');
		else if (acc === 'reanudar') P.accion('jornada/reanudar');
		else if (acc === 'finalizar') {
			IDG.api(P.cfg.rutas.base + '/jornada/resumen').then(function (r) {
				var txt = r.completed + ' terminados · ' + r.active + ' en curso · ' + r.pending + ' en cola.' +
					(r.activeByArmador.length ? '\nEn curso: ' + r.activeByArmador.map(function (x) { return x.name + ' (' + x.membreteCode + ')'; }).join(', ') : '') +
					'\n\nLos marbetes del turno se archivan (quedan para análisis) y los armadores quedan sin familia.';
				return IDG.confirmar('¿Finalizar la jornada?', txt, 'Finalizar');
			}).then(function (ok) { if (ok) P.accion('jornada/finalizar'); });
		} else if (acc === 'asignar') {
			var a = IDG.$('#u-pick-a').value, f = IDG.$('#u-pick-f').value;
			if (!a || !f) { IDG.toast('Elige el armador y la familia.', 'warn'); return; }
			P.accion('personal/' + a + '/familia', { familia: +f, motivo: IDG.$('#u-pick-m').value || null });
		} else if (acc === 'quitar-familia') P.accion('personal/' + id + '/familia', { familia: null });
		else if (acc === 'nuevo') abrirForm(null);
		else if (acc === 'editar') abrirForm(P.persona(id));
		else if (acc === 'cerrar') cerrarForm();
		else if (acc === 'retirar') {
			var p = P.persona(id);
			IDG.confirmar('¿Eliminar a ' + p.name + ' del equipo?', 'Pierde el acceso a la app de piso. Su historial y su registro de tercero se conservan.', 'Eliminar')
				.then(function (ok) { if (ok) P.accion('personal/' + id, {}, 'DELETE'); });
		}
	});

	P.raiz.addEventListener('submit', function (ev) {
		if (ev.target.id !== 'u-form') return;
		ev.preventDefault();
		var fm = ev.target, f = ui.form;
		var datos = { nombre: fm.elements.nombre.value.trim(), rol: fm.elements.rol ? fm.elements.rol.value : f.rol, color: (fm.querySelector('[name=color]:checked') || {}).value || f.color };
		if (!f.id) datos.cedula = fm.elements.cedula.value.trim();
		if (fm.elements.costoHora) datos.costoHora = fm.elements.costoHora.value === '' ? null : +fm.elements.costoHora.value;
		if (f.rol === 'supervisor') datos.familiasSupervisa = IDG.$$('[name=fam]:checked', fm).map(function (x) { return x.value; });
		var btn = fm.querySelector('[type=submit]'); btn.disabled = true;
		P.accion(f.id ? 'personal/' + f.id : 'personal', datos, f.id ? 'PUT' : 'POST')
			.then(function () { cerrarForm(); })
			.catch(function (e) { IDG.$('#u-err').innerHTML = '<div class="alert warn" style="margin:0 0 12px">' + I.alert + ' ' + esc(e.message) + '</div>'; })
			.finally(function () { btn.disabled = false; });
	});

	// Al escribir la cédula: si ya es tercero de OpForce, se completa el nombre.
	var tCed = null;
	P.raiz.addEventListener('input', function (ev) {
		if (ev.target.name !== 'cedula') return;
		clearTimeout(tCed);
		var v = ev.target.value.trim();
		tCed = setTimeout(function () {
			if (v.length < 5) { IDG.$('#u-ced').textContent = ''; return; }
			IDG.api(P.cfg.rutas.base + '/personal/tercero?cedula=' + encodeURIComponent(v)).then(function (r) {
				var box = IDG.$('#u-ced'); if (!box) return;
				if (r.yaEsta) { box.innerHTML = '<span style="color:var(--s-not)">' + esc(r.yaEsta) + '</span>'; return; }
				if (r.tercero) { box.innerHTML = '✓ Ya existe en OpForce: <b>' + esc(r.tercero.nombre) + '</b>'; var n = IDG.$('#u-form [name=nombre]'); if (n && !n.value) n.value = r.tercero.nombre; }
				else box.textContent = 'Nuevo: se crea como tercero de OpForce.';
			}).catch(function () { /* */ });
		}, 350);
	});

	P.pintar(pintar);
})();
