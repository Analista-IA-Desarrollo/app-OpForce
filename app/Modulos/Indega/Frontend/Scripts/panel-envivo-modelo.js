/*
 * INDEGA nativo · Operación en vivo: lógica pura (sin DOM). Port casi literal de
 *   services/city-model.ts (buildCityModel), services/city-game.ts (puntos, niveles, misiones),
 *   components/envivo/turno.ts y ritmo.ts (turno vigente y ritmo por hora) y services/prioridad.ts
 *   (clave del camión, orden del despacho, color de la cabina).
 * Los datos salen del estado del panel (EstadoServicio::panel, PostgreSQL), con los mismos nombres
 * de campo de la app original. Diferencias con Firebase: ver la nota de cada función.
 */
(function () {
	'use strict';
	var IDG = window.IDG;
	var V = (IDG.Vivo = {});

	// ─── Constantes ─────────────────────────────────────────────────────────
	V.HEAT_LABEL = { 0: 'Sin carga', 1: 'Avanzando', 2: 'Lenta (15–30 min)', 3: 'Frenada (30–60 min)', 4: 'Crítica (+60 min)' };
	V.HEAT_COLOR = { 0: '#94A3B8', 1: '#22C55E', 2: '#F59E0B', 3: '#F97316', 4: '#EF4444' };
	V.VIAJE_PATINADOR_MIN = 4;
	V.PRESENCIA_SUPERVISOR_MIN = 20;
	/** Cargos del piso que no arman (Personal::CARGOS). El supervisor y el patinador ya estaban; el resto sale de su actividad del día. */
	V.CARGOS = { supervisor: 'Supervisor', patinador: 'Patinador', montacarga: 'Montacarguista', contador: 'Contador', auditor: 'Auditor de cargue', retornos: 'Auxiliar de retornos' };
	V.CASCO = { supervisor: '#FFFFFF', contador: '#7C3AED', auditor: '#0EA5E9', retornos: '#0891B2' };
	V.PRESENCIA_CARGO_MIN = 15;
	V.ESPERA_PATINADOR_MIN = 15;
	V.NIVEL = {
		critico: { label: 'CRÍTICO', color: '#DC2626', orden: 0, icono: '🚨' },
		urgente: { label: 'URGENTE', color: '#EA580C', orden: 1, icono: '⚡' },
	};
	V.RAZONES_SUGERIDAS = [
		'Cliente con ventana de entrega temprana',
		'Ruta larga: debe salir primero',
		'Producto refrigerado / perecedero',
		'Pedido especial del cliente',
		'El camión ya está en el muelle esperando',
	];

	// ─── Despacho (prioridad.ts) ────────────────────────────────────────────
	V.truckKeyOf = function (m) {
		var c = m.camion ? String(m.camion).trim() : '';
		if (c) return 'cam:' + c;
		var r = m.ruta ? String(m.ruta).trim() : '';
		if (r) return 'ruta:' + r.split('/')[0].trim();
		return null;
	};
	V.truckLabel = function (key) { return key.indexOf('cam:') === 0 ? 'Camión ' + key.slice(4) : 'Ruta ' + key.slice(5); };
	/** a/b: {label,total,listos,prioridad}. CRÍTICO, URGENTE (el más antiguo primero), menor avance, etiqueta. */
	V.compararCamiones = function (a, b) {
		var pa = a.prioridad ? V.NIVEL[a.prioridad.nivel].orden : 9, pb = b.prioridad ? V.NIVEL[b.prioridad.nivel].orden : 9;
		if (pa !== pb) return pa - pb;
		if (a.prioridad && b.prioridad && a.prioridad.at !== b.prioridad.at) return a.prioridad.at - b.prioridad.at;
		return a.listos / Math.max(1, a.total) - b.listos / Math.max(1, b.total) || a.label.localeCompare(b.label);
	};
	V.colorCabinaCamion = function (c) {
		if (c.prioridad) return V.NIVEL[c.prioridad.nivel].color;
		return c.total > 0 && c.listos >= c.total ? '#16A34A' : '#2F6FB3';
	};
	/**
	 * Prioridades activas (antes colección `prioridades`): en PostgreSQL llegan pegadas a cada
	 * marbete como m.prioridadCamion {clave,nivel,orden,at,label,color,razon}. No trae quién la marcó.
	 */
	V.prioridadesDe = function (marbetes) {
		var vistas = {}, out = [];
		marbetes.forEach(function (m) {
			var p = m.prioridadCamion;
			if (!p || !p.clave || vistas[p.clave]) return;
			vistas[p.clave] = 1;
			out.push({ truckKey: p.clave, nivel: p.nivel, at: p.at || 0, razon: p.razon || '', label: V.truckLabel(p.clave), marcadoPorName: null });
		});
		return out;
	};

	// ─── Modelo de la ciudad (city-model.ts) ────────────────────────────────
	function startOfLocalDay(ts) { var d = new Date(ts); d.setHours(0, 0, 0, 0); return d.getTime(); }
	function isLive(m) { return !m.archived && m.status !== 'cancelled'; }
	function openIncidents(m) { return (m.products || []).filter(function (p) { return p.status === 'incident' && !p.incidentResolvedAt; }).length; }
	V.membreteProgress = function (m) {
		var total = (m.products || []).length;
		if (!total) return 0;
		return m.products.filter(IDG.prodListo).length / total;
	};
	function perteneceAFamilia(p, z) {
		var codigo = String(p.codigo == null ? '' : p.codigo).trim();
		if ((z.reglasSkus || []).length && codigo && z.reglasSkus.some(function (s) { return String(s).trim() === codigo; })) return true;
		var desc = String(p.descripcion == null ? '' : p.descripcion).toLowerCase();
		return (z.reglasPatrones || []).some(function (pat) { var q = String(pat || '').trim().toLowerCase(); return !!q && desc.indexOf(q) >= 0; });
	}
	function heatFor(hasWork, mins, activa) {
		if (!activa || !hasWork) return 0;
		if (mins === null || mins < 15) return 1;
		if (mins < 30) return 2;
		if (mins < 60) return 3;
		return 4;
	}
	function plural(n, s, p) { return n === 1 ? s : (p || s + 's'); }

	/**
	 * input: {zones, armadores, apoyo, membretes, jornada:{activa,startedAt,pausedAt}, prioridades, now, actividad}
	 * actividad: por id de persona, {total, acciones:[{tipo, texto, at, lugar, marbete}]} (contador, auditor, retornos, montacarguista y patinador).
	 * Diferencias con Firebase: armadores/zonas se identifican por id numérico; el patinador se reconoce
	 * por m.recogidoPor === persona.id y el supervisor por nombre (revisadoPorName / incidentResolvedByName),
	 * porque la base no guarda el id de quien revisó ni de quien resolvió. No hay «sin conexión» (no hay authUid).
	 */
	V.buildCityModel = function (input) {
		var zones = input.zones, armadores = input.armadores, membretes = input.membretes, jornada = input.jornada, now = input.now;
		var since = jornada.startedAt || startOfLocalDay(now);
		var clock = jornada.pausedAt || now;
		var live = membretes.filter(isLive);
		var byZone = {};
		live.forEach(function (m) { var k = m.zonaId ? 'id:' + m.zonaId : 'code:' + m.zonaCode; (byZone[k] = byZone[k] || []).push(m); });
		var zoneMembretes = function (z) { return (byZone['id:' + z.id] || []).concat(byZone['code:' + z.code] || []); };

		// Personas
		var activeByArmador = {};
		live.forEach(function (m) {
			if (!m.armadorId || m.status === 'completed') return;
			var prev = activeByArmador[m.armadorId];
			if (!prev || (prev.status !== 'active' && m.status === 'active')) activeByArmador[m.armadorId] = m;
		});
		var zoneByCode = {};
		zones.forEach(function (z) { zoneByCode[z.code] = z; });
		var people = armadores.map(function (a) {
			var mem = activeByArmador[a.id];
			if (mem) return { armador: a, state: 'trabajando', zoneCode: mem.zonaCode, membrete: mem, progress: V.membreteProgress(mem) };
			if (a.zonaAsignadaCode && zoneByCode[a.zonaAsignadaCode]) return { armador: a, state: 'en_zona', zoneCode: a.zonaAsignadaCode };
			return { armador: a, state: 'sin_zona', zoneCode: null };
		});

		// Maestro de SKUs
		var conReglas = zones.filter(function (z) { return (z.reglasSkus || []).length + (z.reglasPatrones || []).length > 0; });
		var hayMaestro = conReglas.length > 0;
		var skuSets = {};
		conReglas.forEach(function (z) { var s = {}; (z.reglasSkus || []).forEach(function (x) { s[String(x).trim()] = 1; }); skuSets[z.code] = s; });
		var enAlgunaFamilia = function (p) {
			var cod = String(p.codigo == null ? '' : p.codigo).trim();
			return conReglas.some(function (z) { return skuSets[z.code][cod] ? true : perteneceAFamilia({ codigo: '', descripcion: p.descripcion }, z); });
		};
		var pendientes = function (list) {
			var acc = {};
			list.forEach(function (m) {
				var seen = {};
				(m.products || []).forEach(function (p) {
					if (IDG.prodListo(p)) return;
					var k = String(p.codigo == null ? '' : p.codigo).trim() || p.descripcion;
					var e = acc[k] || (acc[k] = { codigo: k, descripcion: p.descripcion, unidades: 0, marbetes: 0 });
					e.unidades += Number(p.cantidad) || 0;
					if (!seen[k]) { e.marbetes++; seen[k] = 1; }
				});
			});
			return Object.keys(acc).map(function (k) { return acc[k]; }).sort(function (a, b) { return b.unidades - a.unidades; });
		};

		// Edificios
		var buildings = zones.slice().sort(function (a, b) { return (a.sector || 'A').localeCompare(b.sector || 'A') || String(a.code).localeCompare(String(b.code)); }).map(function (z) {
			var list = zoneMembretes(z);
			var cola = list.filter(function (m) { return m.status === 'pending' && !m.armadorId; })
				.sort(function (a, b) { return (a.createdAt || 0) - (b.createdAt || 0) || String(a.code).localeCompare(String(b.code)); });
			var enProceso = list.filter(function (m) { return m.status === 'active' || (m.status === 'pending' && !!m.armadorId); });
			var completadosHoy = list.filter(function (m) { return m.status === 'completed'; });
			var hasWork = cola.length + enProceso.length > 0;
			var mins = null;
			if (jornada.activa && jornada.startedAt) {
				var last = completadosHoy.reduce(function (mx, m) { return (m.finishedAt || 0) >= since ? Math.max(mx, m.finishedAt || 0) : mx; }, 0);
				mins = Math.max(0, Math.floor((clock - (last || jornada.startedAt)) / 60000));
			}
			return {
				id: z.id, code: z.code, name: z.name || z.code, sector: z.sector === 'B' ? 'B' : 'A', zone: z,
				cola: cola, enProceso: enProceso, completadosHoy: completadosHoy,
				asignadosSinIniciar: list.filter(function (m) { return m.status === 'pending' && !!m.armadorId; }).length,
				sinReglas: hayMaestro && !skuSets[z.code],
				catalogo: z.catalogo || (z.reglasSkus || []).length || 0,
				pendientePorSku: pendientes(cola.concat(enProceso)),
				porRecoger: completadosHoy.filter(function (m) { return !m.recogidoAt; }).length,
				listaParaRecoger: cola.length + enProceso.length === 0 && completadosHoy.some(function (m) { return !m.recogidoAt; }),
				roster: armadores.filter(function (a) { return a.zonaAsignadaCode === z.code; }),
				people: people.filter(function (p) { return p.zoneCode === z.code; }),
				heat: heatFor(hasWork, mins, jornada.activa),
				minsSinAvance: hasWork ? mins : null,
				incidenciasAbiertas: list.reduce(function (s, m) { return s + openIncidents(m); }, 0),
			};
		});
		var descanso = people.filter(function (p) { return p.zoneCode === null; });

		// Camiones
		var truckMap = {}, sinCamion = [];
		live.forEach(function (m) {
			var key = V.truckKeyOf(m);
			if (!key) { sinCamion.push(m); return; }
			(truckMap[key] = truckMap[key] || []).push(m);
		});
		var prioridades = input.prioridades || [];
		var trucks = Object.keys(truckMap).map(function (key) {
			var list = truckMap[key];
			var completados = list.filter(function (m) { return m.status === 'completed'; }).length;
			var enProceso = list.filter(function (m) { return m.status === 'active' || (m.status === 'pending' && !!m.armadorId); }).length;
			var total = list.length, rutas = {};
			list.forEach(function (m) { if (m.ruta) rutas[m.ruta] = 1; });
			return {
				key: key, label: V.truckLabel(key), rutas: Object.keys(rutas), total: total, completados: completados, enProceso: enProceso,
				pendientes: total - completados - enProceso, pct: total ? completados / total : 0, listo: total > 0 && completados === total,
				membretes: list, prioridad: prioridades.find(function (p) { return p.truckKey === key; }) || null,
			};
		}).sort(function (a, b) {
			return V.compararCamiones({ label: a.label, total: a.total, listos: a.completados, prioridad: a.prioridad }, { label: b.label, total: b.total, listos: b.completados, prioridad: b.prioridad });
		});

		// Entrada
		var hoy = live;
		var ultimos30min = hoy.filter(function (m) { return now - (m.createdAt || 0) <= 30 * 60000; }).length;

		// SKUs sin familia
		var skusSinFamilia = [];
		if (hayMaestro) {
			var acc = {};
			live.forEach(function (m) {
				var seen = {};
				(m.products || []).forEach(function (p) {
					if (enAlgunaFamilia(p)) return;
					var k = String(p.codigo == null ? '' : p.codigo).trim() || p.descripcion;
					var e = acc[k] || (acc[k] = { codigo: k, descripcion: p.descripcion, unidades: 0, marbetes: 0, zonas: [] });
					if (!IDG.prodListo(p)) e.unidades += Number(p.cantidad) || 0;
					if (!seen[k]) { e.marbetes++; seen[k] = 1; }
					if (e.zonas.indexOf(m.zonaCode) < 0) e.zonas.push(m.zonaCode);
				});
			});
			skusSinFamilia = Object.keys(acc).map(function (k) { return acc[k]; }).sort(function (a, b) { return b.marbetes - a.marbetes || String(a.codigo).localeCompare(String(b.codigo)); });
		}

		// Alertas
		var alerts = [];
		if (jornada.activa) {
			buildings.forEach(function (b) {
				if (b.heat >= 3) alerts.push({ id: 'frenada:' + b.code, kind: 'frenada', severity: b.heat === 4 ? 3 : 2, title: b.name + ' no avanza', detail: b.minsSinAvance + ' min sin completar un marbete · ' + b.cola.length + ' en cola · ' + b.enProceso.length + ' en proceso', target: { kind: 'building', code: b.code } });
				if (b.cola.length > 0 && b.people.length === 0) alerts.push({ id: 'singente:' + b.code, kind: 'sin_gente', severity: b.cola.length >= 3 ? 3 : 2, title: b.name + ' tiene cola y nadie asignado', detail: b.cola.length + ' marbete' + (b.cola.length === 1 ? '' : 's') + ' esperando. Postula a un armador.', target: { kind: 'building', code: b.code } });
			});
			descanso.forEach(function (p) {
				alerts.push({ id: 'sintrabajo:' + p.armador.id, kind: 'sin_trabajo', severity: 2, title: p.armador.name + ' no tiene zona', detail: 'Está en la sala de descanso. Asígnale una familia con cola.', target: { kind: 'person', id: p.armador.id } });
			});
			buildings.forEach(function (b) {
				if (b.cola.length === 0 && b.enProceso.length === 0) {
					b.people.filter(function (pp) { return pp.state === 'en_zona'; }).forEach(function (p) {
						alerts.push({ id: 'sintrabajo:' + p.armador.id, kind: 'sin_trabajo', severity: 1, title: p.armador.name + ' está en una familia sin trabajo', detail: b.name + ' no tiene marbetes pendientes. Muévelo a una familia con cola.', target: { kind: 'person', id: p.armador.id } });
					});
				}
			});
		}
		trucks.forEach(function (t) {
			var p = t.prioridad;
			if (!p || t.listo) return;
			var faltan = t.total - t.completados, fams = {};
			t.membretes.forEach(function (m) { if (m.status !== 'completed') fams[m.zonaCode] = 1; });
			alerts.push({ id: 'prioridad:' + t.key, kind: 'prioridad', severity: 3, title: V.NIVEL[p.nivel].icono + ' ' + t.label + ' ' + V.NIVEL[p.nivel].label + ': sacarlo primero',
				detail: (p.razon || 'Sin razón') + ' · faltan ' + faltan + ' de ' + t.total + ' marbetes en ' + (Object.keys(fams).join(', ') || '—') + (p.marcadoPorName ? ' · marcado por ' + p.marcadoPorName : '') + '.', target: { kind: 'truck', key: t.key } });
		});
		buildings.forEach(function (b) {
			b.enProceso.forEach(function (m) {
				if (!m.pausedAt || !m.armadorId) return;
				var min = Math.floor((now - m.pausedAt) / 60000), lim = (m.pausaMotivo && m.pausaMotivo.minutos) || 0;
				var nombre = m.armadorName || 'Un armador', motivo = (m.pausaMotivo && m.pausaMotivo.nombre) || 'sin motivo';
				if (lim && min >= lim) alerts.push({ id: 'pausa:' + m.id, kind: 'pausa_excedida', severity: 3, title: nombre + ' se pasó de su pausa (' + motivo + ')', detail: 'Lleva ' + min + ' min en pausa de ' + lim + ' permitidos en ' + b.name + ' · ' + m.code + '. Los ' + (min - lim) + ' min de más cuentan como tiempo del marbete.', target: { kind: 'person', id: m.armadorId } });
				else alerts.push({ id: 'pausa:' + m.id, kind: 'en_pausa', severity: 1, title: nombre + ' está en pausa (' + motivo + ')', detail: lim ? min + ' de ' + lim + ' min · le quedan ' + (lim - min) + ' min · ' + b.name + ' · ' + m.code : min + ' min en pausa · ' + b.name + ' · ' + m.code, target: { kind: 'person', id: m.armadorId } });
			});
		});
		trucks.forEach(function (t) {
			if (t.listo) alerts.push({ id: 'listo:' + t.key, kind: 'despacho_listo', severity: 1, title: t.label + ' listo para cargar', detail: t.total + ' pallet' + (t.total === 1 ? '' : 's') + ' armado' + (t.total === 1 ? '' : 's') + '.', target: { kind: 'truck', key: t.key } });
		});
		buildings.forEach(function (b) {
			if (!b.listaParaRecoger) return;
			var lista = b.completadosHoy.filter(function (m) { return !m.recogidoAt; }).reduce(function (mx, m) { return Math.max(mx, m.finishedAt || 0); }, 0);
			var espera = lista ? Math.floor((now - lista) / 60000) : 0, tarde = espera >= V.ESPERA_PATINADOR_MIN;
			alerts.push({ id: 'recoger:' + b.code, kind: 'por_recoger', severity: tarde ? 2 : 1, title: tarde ? b.name + ' lleva ' + espera + ' min esperando al patinador' : b.name + ' lista para el patinador', detail: b.porRecoger + ' pallet' + (b.porRecoger === 1 ? '' : 's') + ' armado' + (b.porRecoger === 1 ? '' : 's') + ' esperando que los recojan.', target: { kind: 'building', code: b.code } });
		});
		if (skusSinFamilia.length) {
			var zs = {};
			skusSinFamilia.forEach(function (x) { x.zonas.forEach(function (z) { zs[z] = 1; }); });
			var nm = Object.keys(zs).length;
			alerts.push({ id: 'sin_familia', kind: 'sin_familia', severity: 2, title: skusSinFamilia.length + ' SKU' + (skusSinFamilia.length === 1 ? '' : 's') + ' de la carga no están en el maestro', detail: 'Quedaron en ' + nm + ' familia' + (nm === 1 ? '' : 's') + ' de respaldo. Agrégalos al maestro y vuelve a importarlo.', target: { kind: 'sinfamilia' } });
		}
		alerts.sort(function (a, b) { return b.severity - a.severity || a.title.localeCompare(b.title); });

		// KPIs
		var sum = function (f) { return buildings.reduce(function (s, b) { return s + f(b); }, 0); };
		var enCola = sum(function (b) { return b.cola.length; }), enProc = sum(function (b) { return b.enProceso.length; }), comp = sum(function (b) { return b.completadosHoy.length; });
		var dTotal = trucks.reduce(function (s, t) { return s + t.total; }, 0), dDone = trucks.reduce(function (s, t) { return s + t.completados; }, 0);
		var sinTrabajo = alerts.filter(function (a) { return a.kind === 'sin_trabajo'; }).length;

		// Personal de apoyo: supervisores, patinadores y los demás cargos del piso
		var verdes = buildings.filter(function (b) { return b.listaParaRecoger; }).length;
		var nombreZona = function (c) { var b = buildings.find(function (x) { return x.code === c; }); return b ? b.name : c; };
		var actividad = input.actividad || {};
		// Dónde fue su última acción: la familia del marbete auditado o la posición FAM-<familia> donde contó o dejó algo.
		var zonaDe = function (ac) {
			if (!ac) return null;
			if (ac.marbete) { var mb = membretes.find(function (m) { return Number(m.id) === Number(ac.marbete); }); if (mb && mb.zonaCode) return mb.zonaCode; }
			var l = String(ac.lugar || ''), c = l.indexOf('FAM-') === 0 ? l.slice(4) : l;
			return buildings.some(function (b) { return b.code === c; }) ? c : null;
		};
		var apoyo = (input.apoyo || []).filter(function (a) { return !!V.CARGOS[a.rol]; }).map(function (a) {
			var act = actividad[a.id] || { total: 0, acciones: [] };
			var base = { armador: a, rol: a.rol, zoneCode: null, desde: null, pallets: 0, total: 0, extra: 0, acciones: act.acciones || [] };
			if (a.rol !== 'supervisor' && a.rol !== 'patinador') {
				var ult = base.acciones[0] || null, activo = !!ult && now - ult.at < V.PRESENCIA_CARGO_MIN * 60000, zonaC = activo ? zonaDe(ult) : null;
				var mins = ult ? Math.max(0, Math.floor((now - ult.at) / 60000)) : 0;
				return Object.assign(base, {
					estado: activo ? (zonaC ? 'en_familia' : 'trabajando') : 'en_puesto', zoneCode: zonaC, desde: ult ? ult.at : null, total: act.total || 0,
					texto: ult ? ult.texto + ' · hace ' + mins + ' min' : 'Aún sin acciones en el turno',
				});
			}
			if (a.rol === 'patinador') {
				var mios = live.filter(function (m) { return Number(m.recogidoPor) === Number(a.id) && m.recogidoAt; });
				var last = mios.reduce(function (mx, m) { return Math.max(mx, m.recogidoAt || 0); }, 0);
				var lote = mios.filter(function (m) { return m.recogidoAt === last; });
				var enViaje = last > 0 && now - last < V.VIAJE_PATINADOR_MIN * 60000;
				var zona = lote[0] ? lote[0].zonaCode : null;
				return Object.assign(base, {
					estado: enViaje ? 'llevando' : 'disponible', zoneCode: enViaje ? zona : null, desde: last || null, pallets: enViaje ? lote.length : 0, total: mios.length, extra: verdes,
					texto: enViaje ? 'Llevando ' + lote.length + ' pallet' + (lote.length === 1 ? '' : 's') + ' de ' + (zona ? nombreZona(zona) : '') + ' al despacho'
						: verdes ? 'Disponible · ' + verdes + ' familia' + (verdes === 1 ? '' : 's') + ' esperando' : 'Disponible · nada por recoger',
				});
			}
			var lastS = 0, zonaS = null, revisados = 0, resueltas = 0;
			live.forEach(function (m) {
				if (m.revisadoAt && m.revisadoPorName && m.revisadoPorName === a.name) {
					revisados++;
					if (m.revisadoAt > lastS) { lastS = m.revisadoAt; zonaS = m.zonaCode; }
				}
				(m.products || []).forEach(function (p) {
					if (p.incidentResolvedAt && p.incidentResolvedByName && p.incidentResolvedByName === a.name) {
						resueltas++;
						if (p.incidentResolvedAt > lastS) { lastS = p.incidentResolvedAt; zonaS = m.zonaCode; }
					}
				});
			});
			var presente = lastS > 0 && now - lastS < V.PRESENCIA_SUPERVISOR_MIN * 60000 && !!zonaS;
			return Object.assign(base, {
				estado: presente ? 'en_familia' : 'en_puesto', zoneCode: presente ? zonaS : null, desde: lastS || null, total: revisados, extra: resueltas,
				texto: presente ? 'En ' + nombreZona(zonaS) + ' · última revisión hace ' + Math.max(0, Math.floor((now - lastS) / 60000)) + ' min' : lastS ? 'En su puesto · sin acciones recientes' : 'En su puesto · aún sin revisiones en el turno',
			});
		});

		return {
			apoyo: apoyo, buildings: buildings, descanso: descanso, trucks: trucks, entrada: { hoy: hoy, ultimos30min: ultimos30min },
			sinCamion: sinCamion, skusSinFamilia: skusSinFamilia, hayMaestro: hayMaestro, alerts: alerts,
			kpis: {
				entrandoHoy: hoy.length, enCola: enCola, enProceso: enProc, completadosHoy: comp, totalHoy: enCola + enProc + comp,
				zonasFrenadas: buildings.filter(function (b) { return b.heat >= 3; }).length, sinTrabajo: sinTrabajo,
				camionesListos: trucks.filter(function (t) { return t.listo; }).length, camionesTotal: trucks.length,
				despachoPct: dTotal ? dDone / dTotal : 0, skusSinFamilia: skusSinFamilia.length,
			},
			since: since, jornada: jornada,
		};
	};

	/** Incidencias abiertas (productos con incidencia sin resolver) de los marbetes vivos, la más reciente primero. */
	V.incidenciasDe = function (list) {
		var out = [];
		list.forEach(function (m) {
			if (m.archived || m.status === 'cancelled') return;
			(m.products || []).forEach(function (p) {
				if (p.status === 'incident' && !p.incidentResolvedAt) out.push({ productoId: p.id, membreteId: m.id, membreteCode: m.code, zonaCode: m.zonaCode, codigo: p.codigo, descripcion: p.descripcion, nota: p.incidentNote, armadorName: m.armadorName, reportedAt: p.incidentAt || p.completedAt });
			});
		});
		return out.sort(function (a, b) { return (b.reportedAt || 0) - (a.reportedAt || 0); });
	};

	/**
	 * Resumen del camión para el Despacho (resumenCamion): por familia, minutos que faltan
	 * (Σ minutos esperados, o 15 si no hay regla) y ETA = minutos ÷ gente en la familia.
	 */
	V.resumenCamion = function (t, model, regla) {
		var porFam = {};
		t.membretes.forEach(function (m) {
			if (m.status === 'completed') return;
			var f = porFam[m.zonaCode] || (porFam[m.zonaCode] = { code: m.zonaCode, pendientes: 0, minFaltan: 0 });
			f.pendientes++;
			f.minFaltan += IDG.minutosEsperados(m, regla) || 15;
		});
		var fams = Object.keys(porFam).map(function (c) {
			var f = porFam[c], b = model.buildings.find(function (x) { return x.code === c; });
			f.gente = b ? b.people.length : 0;
			f.name = b ? b.name : c;
			f.heat = b ? b.heat : 0;
			f.etaMin = !f.pendientes ? 0 : f.gente ? Math.round(f.minFaltan / f.gente) : null;
			return f;
		}).sort(function (a, b) { return b.pendientes - a.pendientes; });
		var eta = 0;
		for (var i = 0; i < fams.length; i++) { if (fams[i].etaMin === null) { eta = null; break; } eta = Math.max(eta, fams[i].etaMin); }
		return { familias: fams, etaMin: eta };
	};

	// ─── Juego (city-game.ts) ───────────────────────────────────────────────
	V.POINT_RULES = { marbeteCompletado: 10, dentroDeMeta: 5, porProducto: 1, incidenciaReportada: 2 };
	V.LEVELS = [
		{ min: 0, name: 'Aprendiz', icon: '🌱' }, { min: 60, name: 'Armador', icon: '📦' }, { min: 180, name: 'Armador Pro', icon: '🚀' },
		{ min: 400, name: 'Experto', icon: '⭐' }, { min: 750, name: 'Maestro', icon: '🏅' }, { min: 1300, name: 'Leyenda', icon: '👑' },
	];
	V.TEAM_LEVELS = [
		{ min: 0, name: 'Bodega en arranque', icon: '🏗️' }, { min: 150, name: 'Bodega en marcha', icon: '🏭' }, { min: 400, name: 'Bodega eficiente', icon: '⚙️' },
		{ min: 800, name: 'Bodega de alto rendimiento', icon: '🏆' }, { min: 1400, name: 'Bodega legendaria', icon: '🌟' },
	];
	V.levelFor = function (points, levels) {
		levels = levels || V.LEVELS;
		var idx = 0;
		for (var i = 0; i < levels.length; i++) if (points >= levels[i].min) idx = i;
		var cur = levels[idx], nxt = levels[idx + 1];
		return { index: idx, name: cur.name, icon: cur.icon, points: points, next: nxt ? nxt.min : null, progress: nxt ? (points - cur.min) / (nxt.min - cur.min) : 1 };
	};
	/** meta: función m → minutos esperados (regla de 3), o número fijo. */
	V.pointsOf = function (m, meta) {
		var out = { marbetes: 0, dentroDeMeta: 0, productos: 0, incidencias: 0, total: 0 }, prods = m.products || [];
		out.productos = prods.filter(function (p) { return p.status === 'completed'; }).length * V.POINT_RULES.porProducto;
		out.incidencias = prods.filter(function (p) { return p.status === 'incident'; }).length * V.POINT_RULES.incidenciaReportada;
		if (m.status === 'completed') {
			out.marbetes = V.POINT_RULES.marbeteCompletado;
			var effMs = (m.durationMs || 0) - (m.pauseMs || 0);
			var metaMin = typeof meta === 'function' ? meta(m) : meta || null;
			if (metaMin && m.durationMs && effMs > 0 && effMs <= metaMin * 60000) out.dentroDeMeta = V.POINT_RULES.dentroDeMeta;
		}
		out.total = out.marbetes + out.dentroDeMeta + out.productos + out.incidencias;
		return out;
	};
	/**
	 * El estado del panel solo trae los marbetes del turno (no archivados): «histórico» = turno actual.
	 */
	V.buildCityGame = function (model, armadores, membretes, meta) {
		var players = {};
		armadores.forEach(function (a) { players[a.id] = { armador: a, hoy: { marbetes: 0, dentroDeMeta: 0, productos: 0, incidencias: 0, total: 0 }, historico: 0, level: V.levelFor(0) }; });
		membretes.forEach(function (m) {
			if (!m.armadorId || m.status === 'cancelled') return;
			var p = players[m.armadorId];
			if (!p) return;
			var pts = V.pointsOf(m, meta);
			p.historico += pts.total;
			if (!m.archived) Object.keys(pts).forEach(function (k) { p.hoy[k] += pts[k]; });
		});
		var lista = Object.keys(players).map(function (k) { return players[k]; });
		lista.forEach(function (p) { p.level = V.levelFor(p.historico); });
		var equipoHoy = lista.reduce(function (s, p) { return s + p.hoy.total; }, 0);
		var k = model.kpis, missions = [], pctDia = k.totalHoy ? k.completadosHoy / k.totalHoy : 0;
		missions.push({ id: 'meta80', icon: '🎯', title: 'Completar el 80% del día', detail: k.completadosHoy + ' de ' + k.totalHoy + ' marbetes completados', progress: Math.min(1, pctDia / 0.8), done: k.totalHoy > 0 && pctDia >= 0.8, reward: 100 });
		var vaciadas = model.buildings.filter(function (b) { return b.completadosHoy.length > 0 && b.cola.length === 0 && b.enProceso.length === 0; }).length;
		var conTrabajo = model.buildings.filter(function (b) { return b.completadosHoy.length + b.cola.length + b.enProceso.length > 0; }).length;
		missions.push({ id: 'vaciar', icon: '🧹', title: 'Vaciar 3 familias', detail: vaciadas + ' familia' + (vaciadas === 1 ? '' : 's') + ' sin pendientes (de ' + conTrabajo + ' con trabajo hoy)', progress: Math.min(1, vaciadas / 3), done: vaciadas >= 3, reward: 60 });
		missions.push({ id: 'camion', icon: '🚚', title: 'Dejar un camión listo', detail: k.camionesTotal ? k.camionesListos + ' de ' + k.camionesTotal + ' camiones completos' : 'Sin camiones en la carga del turno', progress: k.camionesListos > 0 ? 1 : model.trucks.reduce(function (mx, t) { return Math.max(mx, t.pct); }, 0), done: k.camionesListos > 0, reward: 50 });
		var activa = model.jornada.activa;
		missions.push({ id: 'sinfrenadas', icon: '🟢', title: 'Ninguna familia frenada', detail: !activa ? 'Disponible con la jornada activa' : k.zonasFrenadas === 0 ? 'Todo avanzando ahora mismo' : k.zonasFrenadas + ' familia' + (k.zonasFrenadas === 1 ? '' : 's') + ' con +30 min sin avanzar', progress: !activa ? 0 : k.zonasFrenadas === 0 ? 1 : 0, done: activa && k.zonasFrenadas === 0 && k.totalHoy > 0, reward: 40 });
		missions.push({ id: 'todos', icon: '🤝', title: 'Todo el equipo con trabajo', detail: !activa ? 'Disponible con la jornada activa' : k.sinTrabajo === 0 ? 'Nadie esperando sin tarea' : k.sinTrabajo + ' persona' + (k.sinTrabajo === 1 ? '' : 's') + ' sin trabajo', progress: !activa || !armadores.length ? 0 : 1 - k.sinTrabajo / armadores.length, done: activa && armadores.length > 0 && k.sinTrabajo === 0, reward: 40 });
		var bonus = missions.filter(function (m) { return m.done; }).reduce(function (s, m) { return s + m.reward; }, 0);
		return { players: players, equipoHoy: equipoHoy, bodega: V.levelFor(equipoHoy + bonus, V.TEAM_LEVELS), missions: missions };
	};

	// ─── Turno (turno.ts) ───────────────────────────────────────────────────
	V.SHIFT_DEFAULT = { inicio: '20:00', fin: '06:00' };
	/** Turno vigente: el de la jornada iniciada; si no, el configurado que contiene la hora; si no, el primero. */
	V.shiftFrom = function (b, now) {
		if (b.jornadaShiftInicio && b.jornadaShiftFin) return { inicio: b.jornadaShiftInicio, fin: b.jornadaShiftFin };
		var shifts = (b.turnos || []).filter(function (t) { return t.inicio && t.fin; }).map(function (t) { return { inicio: t.inicio, fin: t.fin }; });
		if (!shifts.length) return V.SHIFT_DEFAULT;
		var h = now.getHours();
		return shifts.find(function (x) {
			var a = Number(x.inicio.split(':')[0]), c = Number(x.fin.split(':')[0]);
			return a < c ? h >= a && h < c : h >= a || h < c;
		}) || shifts[0];
	};
	V.buildShiftHours = function (inicio, fin) {
		var startH = Number(String(inicio).split(':')[0]), endH = Number(String(fin).split(':')[0]);
		if (isNaN(startH)) return [];
		var duration = isNaN(endH) ? 10 : (endH - startH + 24) % 24 || 24, out = [];
		for (var i = 0; i <= Math.max(1, duration); i++) {
			var cur = (startH + i) % 24;
			out.push(cur === 0 ? '12am' : cur < 12 ? cur + 'am' : cur === 12 ? '12pm' : cur - 12 + 'pm');
		}
		return out;
	};
	V.currentShiftIndex = function (cfg, hours, now) {
		var startH = Number(String(cfg.inicio).split(':')[0]), endH = Number(String(cfg.fin).split(':')[0]);
		if (isNaN(startH) || isNaN(endH)) return -1;
		var h = now.getHours(), duration = (endH - startH + 24) % 24 || 24, idx = -1;
		if (startH < endH) { if (h >= startH && h < endH) idx = h - startH; else if (h === endH) idx = duration; }
		else if (startH > endH) { if (h >= startH) idx = h - startH; else if (h < endH) idx = 24 - startH + h; else if (h === endH) idx = duration; }
		else idx = 0;
		return Math.min(idx, hours.length - 1);
	};
	V.shiftLabel = function (cfg) {
		var h = Number(String(cfg.inicio).split(':')[0]);
		if (h >= 18 || h < 4) return 'nocturno';
		if (h >= 12) return 'de la tarde';
		return 'de la mañana';
	};

	// ─── Ritmo por hora (ritmo.ts) ──────────────────────────────────────────
	var ZONE_COLORS = { Z01: '#0D9488', Z02: '#6366F1', Z03: '#8B5CF6', Z04: '#F59E0B', Z05: '#10B981', Z06: '#EF4444', Z07: '#0EA5E9', Z08: '#EC4899', Z09: '#14B8A6', Z10: '#F97316', Z11: '#3B82F6', Z12: '#A855F7', Z13: '#22C55E', Z14: '#E11D48', Z15: '#06B6D4', Z16: '#84CC16', Z17: '#D946EF', Z18: '#0891B2', Z19: '#65A30D', Z20: '#DC2626' };
	var FALLBACK = Object.keys(ZONE_COLORS).map(function (k) { return ZONE_COLORS[k]; });
	V.colorForZone = function (code) {
		code = String(code || '');
		if (ZONE_COLORS[code]) return ZONE_COLORS[code];
		var hash = 0;
		for (var i = 0; i < code.length; i++) hash = (hash * 31 + code.charCodeAt(i)) >>> 0;
		return FALLBACK[hash % FALLBACK.length];
	};
	V.ritmoStatus = function (s) {
		if (s >= 85) return { label: 'Óptimo', color: '#3f9d6b' };
		if (s >= 70) return { label: 'Bien', color: '#3e9ab0' };
		if (s >= 55) return { label: 'Atención', color: '#c98a2e' };
		return { label: 'Crítico', color: '#c85c54' };
	};
	V.blendScore = function (done, inc, esperado) {
		var total = done + inc;
		var pace = Math.min(100, Math.round(done / Math.max(esperado, 1) * 100));
		var errorRate = total > 0 ? inc / total * 100 : 0;
		var quality = Math.max(0, Math.round(100 - errorRate * 3));
		return Math.max(0, Math.min(100, Math.round(pace * 0.55 + quality * 0.45)));
	};
	var dayKey = function (t) { var d = new Date(t); return d.getFullYear() + '-' + (d.getMonth() + 1) + '-' + d.getDate(); };
	/**
	 * i: {zoneCodes, membretes, shift, jornadaActiva, jornadaStartedAt, metaProdHora, now(Date)}.
	 * Sin respaldo por `sessions` (esa colección no existe en PostgreSQL): una hora sin productos queda sin dato.
	 */
	V.calcRitmo = function (i) {
		var hours = V.buildShiftHours(i.shift.inicio, i.shift.fin);
		var startH = Number(String(i.shift.inicio).split(':')[0]);
		var hour24For = function (idx) { return ((isFinite(startH) ? startH : 20) + idx) % 24; };
		var today = dayKey(i.now.getTime()), activa = i.jornadaActiva && !!i.jornadaStartedAt;
		var porZona = {};
		if (activa) {
			i.membretes.forEach(function (m) {
				(m.products || []).forEach(function (p) {
					if (!p.completedAt || p.completedAt < i.jornadaStartedAt || dayKey(p.completedAt) !== today) return;
					(porZona[m.zonaCode] = porZona[m.zonaCode] || []).push({ p: p, m: m });
				});
			});
		}
		var productosHoy = function (code) { return porZona[code] || []; };
		var hourly = {};
		i.zoneCodes.forEach(function (code) {
			if (!activa) { hourly[code] = hours.map(function () { return null; }); return; }
			var prods = productosHoy(code);
			hourly[code] = hours.map(function (_, idx) {
				var h24 = hour24For(idx);
				var hp = prods.filter(function (x) { return new Date(x.p.completedAt).getHours() === h24; });
				if (!hp.length) return null;
				var done = hp.filter(function (x) { return x.p.status === 'completed'; }).length, inc = hp.filter(function (x) { return x.p.status === 'incident'; }).length;
				return V.blendScore(done, inc, i.metaProdHora || 3);
			});
		});
		var currentIdx = V.currentShiftIndex(i.shift, hours, i.now);
		var upToIdx = currentIdx >= 0 ? currentIdx : hours.length - 1;
		var averages = {};
		var valsDe = function (c) { return (hourly[c] || []).filter(function (v) { return v !== null; }); };
		i.zoneCodes.forEach(function (c) { var v = valsDe(c); averages[c] = v.length ? Math.round(v.reduce(function (a, b) { return a + b; }, 0) / v.length) : 0; });
		var zonesWithData = i.zoneCodes.filter(function (c) { return valsDe(c).length > 0; });
		var generalAvg = zonesWithData.length ? Math.round(zonesWithData.reduce(function (s, c) { return s + averages[c]; }, 0) / zonesWithData.length) : 0;
		var prevVals = [];
		zonesWithData.forEach(function (c) { var v = valsDe(c); if (v.length >= 2) prevVals.push(v[v.length - 2]); });
		var generalPrev = prevVals.length ? Math.round(prevVals.reduce(function (a, b) { return a + b; }, 0) / prevVals.length) : null;
		var sorted = zonesWithData.slice().sort(function (a, b) { return averages[b] - averages[a]; });
		return {
			hours: hours, currentIdx: currentIdx, upToIdx: upToIdx, hourly: hourly, averages: averages, generalAvg: generalAvg,
			generalDelta: generalPrev !== null ? generalAvg - generalPrev : null, zonesWithData: zonesWithData,
			best: sorted[0] || null, risk: sorted.length ? sorted[sorted.length - 1] : null,
			warning: zonesWithData.filter(function (c) { return averages[c] > 0 && averages[c] < 50; }), productosHoy: productosHoy,
		};
	};
	V.plural = plural;
})();
