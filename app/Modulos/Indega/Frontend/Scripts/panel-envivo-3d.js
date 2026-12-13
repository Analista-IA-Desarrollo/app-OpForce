/*
 * INDEGA nativo · Operación en vivo: la Ciudad 3D (port de components/city/city-layout.ts, city-prims.ts,
 * city-rotulos.ts y lo esencial de city-scene.tsx). Three.js directo (sin React Three Fiber):
 *  - escena isométrica con OrthographicCamera; paneo con arrastre y zoom con rueda o pinza
 *    (OrbitControls del bundle configurado como MapControls; si no está, paneo/zoom a mano);
 *  - lo estático (edificios, racks, pallets, camiones, recepción, descanso) como primitivas agrupadas
 *    por color en InstancedMesh, igual que el original;
 *  - personas (cilindro + esfera del color del armador); el personal de apoyo aparte: patinador y montacarguista en
 *    montacargas (el del montacarguista naranja), los demás a pie con el casco del color de su cargo (V.CASCO);
 *  - rótulos HTML posicionados con Vector3.project().
 * Uso: IDG.Ciudad3D.crear(contenedor, {three, onSelect, describir}) → {actualizar(model, sel, opts), verTodo(), destruir()}.
 * describir(target) → html corto para la tarjeta que sale al pasar el cursor sobre una persona (o null).
 */
(function () {
	'use strict';
	var IDG = window.IDG, V = IDG.Vivo, esc = IDG.esc;
	var C3 = (IDG.Ciudad3D = {});

	// ─── Carga de Three.js y detección de WebGL: las comunes de core.js (IDG.cargarThree / IDG.webgl) ──
	var cargarThree = IDG.cargarThree;
	/** detectWebGL del original: {ok, software}. */
	C3.detectar = IDG.webgl;

	// ─── Layout (city-layout.ts) ────────────────────────────────────────────
	var BW = 8, BD = 6.5, GAP = 3.2, ROAD = 6, BAY = 4.4, MAX_BAYS = 8;
	C3.computeLayout = function (model) {
		var A = model.buildings.filter(function (b) { return b.sector === 'A'; }), B = model.buildings.filter(function (b) { return b.sector === 'B'; });
		var n = Math.max(A.length, B.length, 1);
		var cols = Math.min(7, Math.max(2, Math.ceil(Math.sqrt(n * 1.8))));
		var W = cols * (BW + GAP) - GAP, buildings = {};
		var rowsA = Math.ceil(A.length / cols), rowsB = Math.ceil(B.length / cols);
		var xOf = function (col) { return (col - (cols - 1) / 2) * (BW + GAP); };
		var roadZ = 0, first = ROAD / 2 + BD / 2;
		A.forEach(function (b, i) { buildings[b.code] = { x: xOf(i % cols), z: roadZ - first - Math.floor(i / cols) * (BD + GAP) }; });
		B.forEach(function (b, i) { buildings[b.code] = { x: xOf(i % cols), z: roadZ + first + Math.floor(i / cols) * (BD + GAP) }; });
		var backZ = rowsA ? roadZ - first - (rowsA - 1) * (BD + GAP) - BD / 2 : roadZ - ROAD / 2;
		var frontZ = rowsB ? roadZ + first + (rowsB - 1) * (BD + GAP) + BD / 2 : roadZ + ROAD / 2;
		var districtLeft = -W / 2 - BW / 2, districtRight = W / 2 + BW / 2;
		var entrada = { x: districtLeft - 9, z: roadZ };
		var shownTrucks = model.trucks.slice(0, MAX_BAYS).map(function (t) { return t.key; });
		var despachoX = districtRight + 10, nBays = Math.max(3, shownTrucks.length), despachoDepth = nBays * BAY + 1.5;
		var trucks = {}, t0 = roadZ - (nBays - 1) * BAY / 2;
		shownTrucks.forEach(function (k, i) { trucks[k] = { x: despachoX, z: t0 + i * BAY }; });
		var despacho = { x: despachoX, z: roadZ };
		var descansoW = Math.max(12, Math.ceil(model.descanso.length / 2) * 2.4 + 6);
		var descanso = { x: 0, z: frontZ + 7 };
		var sectorLabels = [];
		if (A.length) sectorLabels.push({ label: 'SECTOR A · TÚNEL 1', x: districtLeft, z: roadZ - 1.4 });
		if (B.length) sectorLabels.push({ label: 'SECTOR B · TÚNEL 2', x: districtLeft, z: roadZ + 1.6 });
		var fitPoints = [];
		var box = function (c, hw, hd) { fitPoints.push({ x: c.x - hw, z: c.z - hd }, { x: c.x + hw, z: c.z - hd }, { x: c.x - hw, z: c.z + hd }, { x: c.x + hw, z: c.z + hd }); };
		var puestoSupervision = { x: descanso.x - descansoW / 2 - 5, z: descanso.z };
		box({ x: 0, z: (backZ + frontZ) / 2 }, W / 2 + BW / 2, (frontZ - backZ) / 2);
		box(entrada, 4.5, 5.5); box(despacho, 4.5, despachoDepth / 2 + 1); box(descanso, descansoW / 2, 3.5); box(puestoSupervision, 2.5, 2.5);
		return {
			buildings: buildings, trucks: trucks, shownTrucks: shownTrucks, hiddenTrucks: Math.max(0, model.trucks.length - shownTrucks.length),
			entrada: entrada, despacho: despacho, despachoDepth: despachoDepth, descanso: descanso, descansoW: descansoW, roadZ: roadZ,
			districtLeft: districtLeft, districtRight: districtRight, sectorLabels: sectorLabels,
			basePatinadores: { x: districtRight + 3.2, z: roadZ + 1.3 }, puestoSupervision: puestoSupervision, fitPoints: fitPoints,
			signature: A.length + '|' + B.length + '|' + shownTrucks.length + '|' + Math.ceil(model.descanso.length / 2),
		};
	};
	function apoyoPath(L, code, sector) {
		var pos = L.buildings[code];
		if (!pos) return null;
		var lane = L.roadZ + 1.3, start = { x: pos.x + 1.5, z: sector === 'A' ? pos.z + BD / 2 + 1.2 : pos.z - BD / 2 - 1.2 };
		return [start, { x: start.x, z: lane }, { x: L.despacho.x - 6, z: lane }];
	}
	function along(pts, t) {
		var seg = pts.slice(1).map(function (p, i) { return Math.hypot(p.x - pts[i].x, p.z - pts[i].z); });
		var total = seg.reduce(function (a, b) { return a + b; }, 0) || 1, d = Math.max(0, Math.min(1, t)) * total;
		for (var i = 0; i < seg.length; i++) {
			if (d <= seg[i] || i === seg.length - 1) {
				var k = seg[i] ? Math.min(1, d / seg[i]) : 1, a = pts[i], b = pts[i + 1];
				return { x: a.x + (b.x - a.x) * k, z: a.z + (b.z - a.z) * k, rot: Math.atan2(b.x - a.x, b.z - a.z) };
			}
			d -= seg[i];
		}
		var l = pts[pts.length - 1];
		return { x: l.x, z: l.z, rot: 0 };
	}
	function apoyoSpot(L, model, a, now) {
		var mismos = model.apoyo.filter(function (x) { return x.rol === a.rol && x.estado === a.estado && x.zoneCode === a.zoneCode; });
		var idx = Math.max(0, mismos.indexOf(a));
		if (a.rol === 'patinador') {
			if (a.estado === 'llevando' && a.zoneCode && a.desde) {
				var b = model.buildings.find(function (x) { return x.code === a.zoneCode; }), path = b ? apoyoPath(L, a.zoneCode, b.sector) : null;
				if (path) { var t = (now - a.desde) / (V.VIAJE_PATINADOR_MIN * 60000), p = along(path, t); return { x: p.x + idx * 1.2, z: p.z, rot: p.rot }; }
			}
			return { x: L.basePatinadores.x + (idx % 3) * 2.2 - 2.2, z: L.basePatinadores.z + Math.floor(idx / 3) * 2.6, rot: -Math.PI / 2 };
		}
		// Montacarguista: al centro del frente de la familia donde dejó algo (el supervisor va a la derecha, el contador a la izquierda).
		if (a.rol === 'montacarga') {
			var bm = a.zoneCode && model.buildings.find(function (x) { return x.code === a.zoneCode; }), pm = bm && L.buildings[a.zoneCode];
			if (pm) return { x: pm.x - 0.7 + idx * 1.5, z: bm.sector === 'A' ? pm.z + BD / 2 + 1.6 : pm.z - BD / 2 - 1.6, rot: bm.sector === 'A' ? Math.PI : 0 };
			return { x: L.basePatinadores.x + (idx % 3) * 2.2 - 2.2, z: L.basePatinadores.z + 5.2 + Math.floor(idx / 3) * 2.6, rot: -Math.PI / 2 };
		}
		if (a.estado === 'en_familia' && a.zoneCode && a.rol !== 'auditor') {
			var pos = L.buildings[a.zoneCode], bb = model.buildings.find(function (x) { return x.code === a.zoneCode; });
			// El supervisor a la derecha del frente de la familia; el contador a la izquierda.
			if (pos && bb) return { x: a.rol === 'contador' ? pos.x - BW / 2 + 1.2 + idx * 0.9 : pos.x + BW / 2 - 1.2 - idx * 0.9, z: bb.sector === 'A' ? pos.z + BD / 2 + 1.1 : pos.z - BD / 2 - 1.1, rot: bb.sector === 'A' ? Math.PI : 0 };
		}
		if (a.rol === 'auditor') return { x: L.despacho.x - 4.5 - (idx % 3) * 1.1, z: L.roadZ - 2.2 - Math.floor(idx / 3) * 1.2, rot: Math.PI / 2 };
		if (a.rol === 'retornos') return { x: L.entrada.x + 3 + (idx % 3) * 1.1, z: L.entrada.z + 4.5 + Math.floor(idx / 3) * 1.2, rot: Math.PI };
		if (a.rol === 'contador') return { x: L.puestoSupervision.x - 1 + (idx % 3) * 1.1, z: L.puestoSupervision.z - 1.3, rot: 0.4 };
		return { x: L.puestoSupervision.x - 1 + (idx % 3) * 1.1, z: L.puestoSupervision.z + 1.3, rot: 0.4 };
	}
	/** Punto del suelo de un objetivo (para enfocar la cámara). */
	function targetPosition(L, model, t, now) {
		if (!t) return null;
		switch (t.kind) {
			case 'building': return L.buildings[t.code] || null;
			case 'truck': return L.trucks[t.key] || L.despacho;
			case 'despacho': return L.despacho;
			case 'entrada': return L.entrada;
			case 'descanso': return L.descanso;
			case 'sinfamilia': {
				var b = model.buildings.find(function (x) { return x.sinReglas && x.cola.length + x.enProceso.length > 0; });
				return b ? L.buildings[b.code] || L.entrada : L.entrada;
			}
			case 'apoyo': {
				var a = model.apoyo.find(function (x) { return String(x.armador.id) === String(t.id); });
				return a ? apoyoSpot(L, model, a, now) : null;
			}
			case 'person': {
				var bp = model.buildings.find(function (x) { return x.people.some(function (p) { return String(p.armador.id) === String(t.id); }); });
				return bp ? L.buildings[bp.code] || null : L.descanso;
			}
		}
		return null;
	}

	// ─── Primitivas (city-prims.ts) ─────────────────────────────────────────
	var PAL = {
		light: { bg: '#EDF2F6', ground: '#E6ECF1', yard: '#F3F6F9', road: '#D5DEE6', line: '#F2C94C', arch: '#FFFFFF', wall: '#FAFBFD', floor: '#F4F7FA', rack: '#5B6B7F', shelf: '#C9D4DF' },
		dark: { bg: '#0D131B', ground: '#111924', yard: '#172231', road: '#1E2A3A', line: '#B8932E', arch: '#D3DBE4', wall: '#C3CDD8', floor: '#DCE3EA', rack: '#4A5768', shelf: '#9AA8B8' },
	};
	var ACCENT = '#0E7C7B', WOOD = '#C69B66', CARD_A = '#D9B887', CARD_B = '#C9A271', WALL_H = 2.7;
	function mixHex(a, b, t) {
		var pa = parseInt(a.slice(1), 16), pb = parseInt(b.slice(1), 16);
		var ch = function (sh) { return Math.round(((pa >> sh) & 255) * (1 - t) + ((pb >> sh) & 255) * t); };
		return '#' + ((1 << 24) | (ch(16) << 16) | (ch(8) << 8) | ch(0)).toString(16).slice(1);
	}
	function pallet(out, x, y, z, fill, t) {
		out.push({ k: 'box', p: [x, y + 0.07, z], s: [0.95, 0.14, 0.95], c: WOOD, t: t });
		var layers = Math.max(1, Math.min(3, Math.round(fill * 3)));
		for (var i = 0; i < layers; i++) out.push({ k: 'box', p: [x, y + 0.34 + i * 0.4, z], s: [0.86, 0.38, 0.86], c: i % 2 ? CARD_B : CARD_A, t: t });
	}
	function rack(out, x, y, z, P, t) {
		out.push({ k: 'box', p: [x - 1.1, y + 1.05, z], s: [0.08, 2.1, 0.7], c: P.rack, t: t });
		out.push({ k: 'box', p: [x + 1.1, y + 1.05, z], s: [0.08, 2.1, 0.7], c: P.rack, t: t });
		[0.35, 1.05, 1.75].forEach(function (h, i) {
			out.push({ k: 'box', p: [x, y + h, z], s: [2.25, 0.06, 0.7], c: P.shelf, t: t, cast: false });
			out.push({ k: 'box', p: [x, y + h + 0.2, z], s: [1.9, 0.34, 0.5], c: i % 2 ? CARD_B : CARD_A, t: t });
		});
	}
	function workerSlot(i) { return { x: -BW / 2 + 1.3 + (i % 3) * 1.5, z: -0.1 + Math.floor(i / 3) * 1.6 }; }
	function waitingSlot(i) { return { x: -BW / 2 + 1.1 + (i % 7) * 0.85, z: BD / 2 - 0.8 - Math.floor(i / 7) * 0.8 }; }
	function descansoSeats(model) { var n = model.descanso.length; return Math.max(4, n + (n % 2)); }
	function seatSlot(i, W) { var row = i % 2; return { x: -W / 2 + 2.2 + Math.floor(i / 2) * 2.4, z: row === 0 ? -1.2 : 1.4, rot: row === 0 ? 0 : Math.PI }; }

	function buildingPrims(out, b, cx, cz, P, selected) {
		var t = { kind: 'building', code: b.code }, heatColor = V.HEAT_COLOR[b.heat];
		var trim = b.heat >= 2 ? heatColor : b.sinReglas ? '#94A3B8' : ACCENT;
		var floor = b.heat >= 2 ? mixHex(P.floor, heatColor, b.heat === 2 ? 0.12 : b.heat === 3 ? 0.2 : 0.28) : P.floor;
		if (selected) out.push({ k: 'flat', p: [cx, 0.02, cz], s: [BW + 0.8, 1, BD + 0.8], c: ACCENT, unlit: true, opacity: 0.5 });
		out.push({ k: 'box', p: [cx, 0.15, cz], s: [BW, 0.3, BD], c: P.arch, t: t });
		out.push({ k: 'flat', p: [cx, 0.305, cz], s: [BW - 0.3, 1, BD - 0.3], c: floor, t: t });
		out.push({ k: 'flat', p: [cx, 0.31, cz + BD / 2 - 0.35], s: [BW - 0.6, 1, 0.08], c: P.line, unlit: true, t: t });
		out.push({ k: 'box', p: [cx, 0.3 + WALL_H / 2, cz - BD / 2 + 0.1], s: [BW, WALL_H, 0.2], c: P.wall, t: t });
		out.push({ k: 'box', p: [cx - BW / 2 + 0.1, 0.3 + WALL_H / 2, cz], s: [0.2, WALL_H, BD], c: P.wall, t: t });
		out.push({ k: 'box', p: [cx + BW / 2 - 0.1, 0.6, cz], s: [0.2, 0.6, BD], c: P.wall, t: t });
		out.push({ k: 'box', p: [cx, 0.3 + WALL_H + 0.06, cz - BD / 2 + 0.1], s: [BW + 0.04, 0.12, 0.26], c: trim, t: t, cast: false });
		out.push({ k: 'box', p: [cx - BW / 2 + 0.1, 0.3 + WALL_H + 0.06, cz], s: [0.26, 0.12, BD + 0.04], c: trim, t: t, cast: false });
		rack(out, cx - 1.6, 0.3, cz - BD / 2 + 0.6, P, t);
		rack(out, cx + 1.5, 0.3, cz - BD / 2 + 0.6, P, t);
		b.cola.slice(0, 8).forEach(function (m, i) {
			pallet(out, cx + BW / 2 - 1.0 - (i % 2) * 1.1, 0.3, cz - BD / 2 + 1.9 + Math.floor(i / 2) * 1.1, Math.min(1, (m.totalProducts || 3) / 6), t);
		});
		b.people.filter(function (p) { return p.state === 'trabajando'; }).forEach(function (p, i) {
			var s = workerSlot(i);
			pallet(out, cx + s.x, 0.3, cz + s.z - 0.75, Math.max(0.2, p.progress == null ? 0.3 : p.progress), t);
		});
	}
	function truckPrims(out, tr, cx, cz, selected) {
		var t = { kind: 'truck', key: tr.key }, loaded = Math.min(8, Math.round(tr.pct * 8));
		var cab = V.colorCabinaCamion({ total: tr.total, listos: tr.completados, prioridad: tr.prioridad });
		if (selected) out.push({ k: 'flat', p: [cx + 0.3, 0.03, cz], s: [7.4, 1, 3.4], c: ACCENT, unlit: true, opacity: 0.45 });
		out.push({ k: 'box', p: [cx - 0.7, 0.95, cz], s: [4.6, 0.14, 2.1], c: '#E2E8F0', t: t });
		out.push({ k: 'box', p: [cx - 0.7, 1.7, cz - 1.0], s: [4.6, 1.4, 0.08], c: '#F8FAFC', t: t });
		out.push({ k: 'box', p: [cx - 2.95, 1.7, cz], s: [0.08, 1.4, 2.1], c: '#F8FAFC', t: t });
		for (var i = 0; i < loaded; i++) out.push({ k: 'box', p: [cx - 2.35 + (i % 4) * 1.05, 1.32 + Math.floor(i / 4) * 0.62, cz - 0.35], s: [0.92, 0.58, 1.1], c: i % 2 ? CARD_B : CARD_A, t: t });
		out.push({ k: 'box', p: [cx - 0.7, 2.5, cz - 1.0], s: [4.6, 0.12, 0.12], c: '#CBD5E1', t: t, unlit: true, cast: false });
		var w = 4.6 * Math.max(0.02, tr.pct);
		out.push({ k: 'box', p: [cx - 0.7 - 2.3 + w / 2, 2.52, cz - 0.98], s: [w, 0.16, 0.16], c: tr.listo ? '#16A34A' : ACCENT, t: t, unlit: true, cast: false });
		out.push({ k: 'box', p: [cx + 2.25, 1.2, cz], s: [1.3, 1.5, 2.0], c: cab, t: t });
		out.push({ k: 'box', p: [cx + 2.92, 1.45, cz], s: [0.06, 0.6, 1.7], c: '#1E293B', t: t, cast: false });
		[-2.0, 0.5, 2.3].forEach(function (x) { [-0.98, 0.98].forEach(function (z) { out.push({ k: 'cyl', p: [cx + x, 0.42, cz + z], s: [0.76, 0.24, 0.76], c: '#1F2937', rx: Math.PI / 2, t: t }); }); });
	}
	function mismo(a, b) {
		if (!a || !b || a.kind !== b.kind) return false;
		if (a.kind === 'building') return a.code === b.code;
		if (a.kind === 'truck') return a.key === b.key;
		if (a.kind === 'person' || a.kind === 'apoyo') return String(a.id) === String(b.id);
		return true;
	}
	C3.mismo = mismo;
	function cityPrims(model, L, P, sel) {
		var out = [], pts = L.fitPoints;
		var minX = Math.min.apply(null, pts.map(function (p) { return p.x; })), maxX = Math.max.apply(null, pts.map(function (p) { return p.x; }));
		var minZ = Math.min.apply(null, pts.map(function (p) { return p.z; })), maxZ = Math.max.apply(null, pts.map(function (p) { return p.z; }));
		out.push({ k: 'flat', p: [(minX + maxX) / 2, -0.01, (minZ + maxZ) / 2], s: [maxX - minX + 6, 1, maxZ - minZ + 6], c: P.yard });
		out.push({ k: 'flat', p: [(L.entrada.x + L.despacho.x) / 2, 0, L.roadZ], s: [L.despacho.x - L.entrada.x, 1, ROAD - 1.4], c: P.road });
		out.push({ k: 'flat', p: [(L.districtLeft + L.despacho.x) / 2, 0.005, L.roadZ + 0.9], s: [L.despacho.x - L.districtLeft - 6, 1, 0.07], c: P.line, unlit: true });
		// Recepción
		var e = L.entrada, te = { kind: 'entrada' };
		if (mismo(sel, te)) out.push({ k: 'flat', p: [e.x, 0.02, e.z], s: [9, 1, 11], c: ACCENT, unlit: true, opacity: 0.45 });
		out.push({ k: 'box', p: [e.x, 0.2, e.z], s: [8, 0.4, 10], c: P.arch, t: te });
		out.push({ k: 'box', p: [e.x - 3.9, 1.9, e.z], s: [0.2, 3.0, 7], c: P.wall, t: te });
		out.push({ k: 'box', p: [e.x - 3.78, 1.5, e.z], s: [0.06, 2.2, 4.6], c: ACCENT, t: te, cast: false });
		var stack = Math.min(9, model.entrada.hoy.length);
		for (var i = 0; i < stack; i++) pallet(out, e.x - 2.2 + (i % 3) * 1.15, 0.4, e.z - 3.2 + Math.floor(i / 3) * 1.15, 0.67, te);
		var startX = e.x + 4, len = L.districtLeft + BW - startX, cz = L.roadZ - 1.6;
		out.push({ k: 'box', p: [startX + len / 2, 0.55, cz], s: [len, 0.12, 1.2], c: '#334155', cast: false, t: te });
		out.push({ k: 'box', p: [startX + len / 2, 0.63, cz - 0.64], s: [len, 0.12, 0.07], c: ACCENT, cast: false });
		out.push({ k: 'box', p: [startX + len / 2, 0.63, cz + 0.64], s: [len, 0.12, 0.07], c: ACCENT, cast: false });
		for (i = 0; i < Math.max(2, Math.floor(len / 3.5)); i++) out.push({ k: 'box', p: [startX + 1 + i * 3.5, 0.25, cz], s: [0.14, 0.5, 1.0], c: '#64748B', cast: false });
		// Familias
		model.buildings.forEach(function (b) { var pos = L.buildings[b.code]; if (pos) buildingPrims(out, b, pos.x, pos.z, P, mismo(sel, { kind: 'building', code: b.code })); });
		// Despacho
		var d = L.despacho, td = { kind: 'despacho' };
		out.push({ k: 'box', p: [d.x - 4.6, 0.6, d.z], s: [1.2, 1.2, L.despachoDepth], c: P.arch, t: td });
		out.push({ k: 'flat', p: [d.x, 0.01, d.z], s: [9, 1, L.despachoDepth], c: P.road, t: td });
		var bays = Math.max(3, L.shownTrucks.length);
		for (i = 0; i <= bays; i++) out.push({ k: 'flat', p: [d.x, 0.02, d.z - L.despachoDepth / 2 + 0.75 + i * BAY - BAY / 2], s: [8, 1, 0.08], c: P.line, unlit: true });
		L.shownTrucks.forEach(function (key) {
			var tr = model.trucks.find(function (x) { return x.key === key; }), pos = L.trucks[key];
			if (tr && pos) truckPrims(out, tr, pos.x, pos.z, mismo(sel, { kind: 'truck', key: key }));
		});
		// Descanso
		var r = L.descanso, W = L.descansoW, tr2 = { kind: 'descanso' };
		if (mismo(sel, tr2)) out.push({ k: 'flat', p: [r.x, 0.02, r.z], s: [W + 0.8, 1, 6.8], c: ACCENT, unlit: true, opacity: 0.45 });
		out.push({ k: 'box', p: [r.x, 0.15, r.z], s: [W, 0.3, 6], c: P.arch, t: tr2 });
		out.push({ k: 'box', p: [r.x, 1.2, r.z - 2.9], s: [W, 1.8, 0.2], c: P.wall, t: tr2 });
		var seats = descansoSeats(model);
		for (i = 0; i < seats; i++) {
			var s = seatSlot(i, W), back = i % 2 === 0 ? -0.38 : 0.38;
			out.push({ k: 'box', p: [r.x + s.x, 0.55, r.z + s.z], s: [1.2, 0.5, 0.9], c: '#9DB4C8', t: tr2 });
			out.push({ k: 'box', p: [r.x + s.x, 0.95, r.z + s.z + back], s: [1.2, 0.8, 0.18], c: '#86A0B6', t: tr2 });
		}
		for (i = 0; i < Math.ceil(seats / 2); i++) out.push({ k: 'cyl', p: [r.x - W / 2 + 2.2 + i * 2.4, 0.55, r.z + 0.1], s: [0.9, 0.08, 0.9], c: WOOD, t: tr2 });
		// Puesto de supervisión (mesa simple)
		var ps = L.puestoSupervision;
		out.push({ k: 'box', p: [ps.x, 0.15, ps.z], s: [4.4, 0.3, 4.4], c: P.arch });
		out.push({ k: 'box', p: [ps.x, 0.75, ps.z - 0.6], s: [2.4, 0.9, 0.9], c: '#86A0B6' });
		return out;
	}

	// ─── Rótulos (city-rotulos.ts) ──────────────────────────────────────────
	/** ¿El rótulo se ve en el modo «solo alertas»? */
	function esAlerta(kind, obj) {
		if (kind === 'building') return obj.heat >= 3 || obj.incidenciasAbiertas > 0 || obj.listaParaRecoger;
		if (kind === 'truck') return obj.listo || !!obj.prioridad;
		if (kind === 'descanso') return obj.descanso.length > 0;
		return false;
	}

	// ─── Visor ──────────────────────────────────────────────────────────────
	var DIR = null; // dirección de la cámara (1, 0.99, 1) normalizada

	C3.crear = function (contenedor, opts) {
		var vis = { listo: false, destruido: false, onSelect: opts.onSelect || function () {}, elemento: null };
		var caja = document.createElement('div');
		caja.className = 'ev-3d';
		caja.style.cssText = 'position:absolute;inset:0;overflow:hidden';
		caja.innerHTML = '<div class="ev-3d-msg" style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:var(--mut);font-size:13px">Cargando la ciudad 3D…</div>';
		contenedor.appendChild(caja);
		vis.elemento = caja;
		var pendiente = null; // último actualizar() antes de que cargue Three

		vis.actualizar = function (model, sel, o) { pendiente = [model, sel, o]; };
		vis.verTodo = function () {};
		vis.destruir = function () { vis.destruido = true; caja.remove(); };

		cargarThree(opts.three).then(function (T) {
			if (vis.destruido) return;
			if (!DIR) DIR = new T.Vector3(1, 0.99, 1).normalize();
			caja.innerHTML = '';
			var renderer;
			try { renderer = new T.WebGLRenderer({ antialias: true }); } catch (e) { if (opts.onError) opts.onError(e); return; }
			renderer.domElement.style.cssText = 'display:block;width:100%;height:100%;touch-action:none;outline:none';
			caja.appendChild(renderer.domElement);
			var capa = document.createElement('div');
			capa.style.cssText = 'position:absolute;inset:0;pointer-events:none;overflow:hidden';
			caja.appendChild(capa);

			var escena = new T.Scene();
			var camara = new T.OrthographicCamera(-1, 1, 1, -1, -500, 1500);
			camara.zoom = 10;
			var hemi = new T.HemisphereLight(0xffffff, 0xd3dde7, 1.35), amb = new T.AmbientLight(0xffffff, 0.25), sol = new T.DirectionalLight(0xffffff, 1.0);
			sol.position.set(40, 80, 25);
			sol.shadow.mapSize.set(2048, 2048);
			escena.add(hemi, amb, sol, sol.target);
			var estatico = new T.Group(), dinamico = new T.Group();
			escena.add(estatico, dinamico);

			var GEO = { box: new T.BoxGeometry(1, 1, 1), cyl: new T.CylinderGeometry(0.5, 0.5, 1, 14), flat: new T.PlaneGeometry(1, 1), cuerpo: new T.CylinderGeometry(0.28, 0.32, 1.05, 12), cabeza: new T.SphereGeometry(0.22, 14, 10), casco: new T.SphereGeometry(0.25, 14, 8, 0, Math.PI * 2, 0, Math.PI / 2), faro: new T.SphereGeometry(0.35, 12, 10) };
			var mats = {};
			// Caja invisible alrededor de cada persona: las figuras son pequeñas y así es fácil señalarlas.
			var matToque = new T.MeshBasicMaterial({ transparent: true, opacity: 0, depthWrite: false });
			function material(c, unlit, opacity) {
				var k = c + '|' + (unlit ? 1 : 0) + '|' + (opacity || 1);
				if (!mats[k]) {
					var o = { color: new T.Color(c) };
					if (opacity && opacity < 1) { o.transparent = true; o.opacity = opacity; o.depthWrite = false; }
					mats[k] = unlit ? new T.MeshBasicMaterial(o) : new T.MeshLambertMaterial(o);
				}
				return mats[k];
			}

			// Controles: OrbitControls configurado como MapControls (paneo con clic izquierdo, zoom al cursor).
			var ctl = null, objetivo = new T.Vector3(0, 0, 0);
			if (T.OrbitControls) {
				ctl = new T.OrbitControls(camara, renderer.domElement);
				ctl.screenSpacePanning = true;
				ctl.enableDamping = true; ctl.dampingFactor = 0.15;
				ctl.zoomToCursor = true;
				ctl.minPolarAngle = 0.24 * Math.PI; ctl.maxPolarAngle = 0.34 * Math.PI;
				ctl.minAzimuthAngle = Math.PI / 4 - 0.45; ctl.maxAzimuthAngle = Math.PI / 4 + 0.45;
				ctl.mouseButtons = { LEFT: T.MOUSE.PAN, MIDDLE: T.MOUSE.DOLLY, RIGHT: T.MOUSE.ROTATE };
				ctl.touches = { ONE: T.TOUCH.PAN, TWO: T.TOUCH.DOLLY_PAN };
				ctl.addEventListener('change', function () { sucio = true; });
				ctl.addEventListener('start', function () { meta = null; });
			} else {
				// Paneo y zoom a mano (si el bundle no trae OrbitControls).
				var arr = null;
				renderer.domElement.addEventListener('pointerdown', function (e) { arr = [e.clientX, e.clientY]; meta = null; });
				window.addEventListener('pointerup', function () { arr = null; });
				renderer.domElement.addEventListener('pointermove', function (e) {
					if (!arr) return;
					var dx = (e.clientX - arr[0]) / camara.zoom, dy = (e.clientY - arr[1]) / camara.zoom;
					arr = [e.clientX, e.clientY];
					var der = new T.Vector3().setFromMatrixColumn(camara.matrix, 0), arriba = new T.Vector3().setFromMatrixColumn(camara.matrix, 1);
					var d = der.multiplyScalar(-dx).add(arriba.multiplyScalar(dy));
					camara.position.add(d); objetivo.add(d); sucio = true;
				});
				renderer.domElement.addEventListener('wheel', function (e) {
					e.preventDefault();
					camara.zoom = Math.max(limites[0], Math.min(limites[1], camara.zoom * (e.deltaY < 0 ? 1.12 : 1 / 1.12)));
					camara.updateProjectionMatrix(); sucio = true; meta = null;
				}, { passive: false });
			}
			var limites = [1, 400];
			function target() { return ctl ? ctl.target : objetivo; }

			var st = { model: null, layout: null, sel: null, firma: null, fitZoom: 10, calidad: 'alta', rotulos: 'todos', dark: false, gente: [], faros: [], anim: false, puntos: {} };
			var meta = null, sucio = true, ultimo = 0, rotulos = [], detalle = false;
			var reducido = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

			function tamano() {
				var w = caja.clientWidth, h = caja.clientHeight;
				if (!w || !h) return false;
				renderer.setPixelRatio(st.calidad === 'alta' ? Math.min(window.devicePixelRatio || 1, 1.75) : 1);
				renderer.setSize(w, h, false);
				camara.left = -w / 2; camara.right = w / 2; camara.top = h / 2; camara.bottom = -h / 2;
				camara.updateProjectionMatrix();
				return true;
			}

			function encuadrar(animar) {
				var pts = st.layout.fitPoints, w = caja.clientWidth, h = caja.clientHeight;
				if (!w || !h) return;
				var probe = new T.Vector3(0, 0, 0), aux = camara.clone();
				aux.position.copy(probe).addScaledVector(DIR, 150); aux.lookAt(probe); aux.updateMatrixWorld();
				var inv = aux.matrixWorldInverse, v = new T.Vector3(), x0 = Infinity, x1 = -Infinity, y0 = Infinity, y1 = -Infinity;
				pts.forEach(function (p) { [0, 4.5].forEach(function (y) { v.set(p.x, y, p.z).applyMatrix4(inv); x0 = Math.min(x0, v.x); x1 = Math.max(x1, v.x); y0 = Math.min(y0, v.y); y1 = Math.max(y1, v.y); }); });
				var mid = new T.Vector3((x0 + x1) / 2, (y0 + y1) / 2, 0).applyMatrix4(aux.matrixWorld);
				var centro = mid.clone().addScaledVector(DIR, -mid.y / DIR.y);
				var z = Math.min(w / ((x1 - x0) * 1.06), h / ((y1 - y0) * 1.1));
				st.fitZoom = z; limites = [z * 0.7, z * 7];
				if (ctl) { ctl.minZoom = limites[0]; ctl.maxZoom = limites[1]; }
				if (!animar) {
					target().copy(centro); camara.position.copy(centro).addScaledVector(DIR, 150); camara.zoom = z; camara.updateProjectionMatrix();
					if (ctl) ctl.update(); else camara.lookAt(centro);
					meta = null;
				} else meta = { target: centro, zoom: z };
				sucio = true;
			}
			function enfocar(t) {
				var p = targetPosition(st.layout, st.model, t, IDG.ahora());
				if (!p) return;
				meta = { target: new T.Vector3(p.x, 0, p.z), zoom: Math.max(st.fitZoom * 2.6, camara.zoom) };
				sucio = true;
			}

			// ── Construcción de la escena ──
			function limpiar(g) {
				while (g.children.length) {
					var o = g.children.pop();
					if (o.isInstancedMesh && o.dispose) o.dispose();
					if (o.userData.propio && o.material) o.material.dispose();
				}
			}
			function construirEstatico() {
				limpiar(estatico);
				var P = st.dark ? PAL.dark : PAL.light, prims = cityPrims(st.model, st.layout, P, st.sel), grupos = {};
				var sombra = st.calidad === 'alta';
				prims.forEach(function (p) {
					var cast = p.k !== 'flat' && p.cast !== false && !p.unlit;
					var k = p.k + '|' + p.c + '|' + (p.unlit ? 1 : 0) + '|' + (p.opacity || 1) + '|' + (cast ? 1 : 0);
					(grupos[k] = grupos[k] || []).push(p);
				});
				var m4 = new T.Matrix4(), q = new T.Quaternion(), e = new T.Euler(), pos = new T.Vector3(), esc3 = new T.Vector3();
				Object.keys(grupos).forEach(function (k) {
					var lista = grupos[k], p0 = lista[0];
					var malla = new T.InstancedMesh(GEO[p0.k], material(p0.c, p0.unlit, p0.opacity), lista.length);
					malla.userData.targets = lista.map(function (p) { return p.t || null; });
					lista.forEach(function (p, i) {
						pos.set(p.p[0], p.p[1], p.p[2]);
						if (p.k === 'flat') { e.set(-Math.PI / 2, 0, 0); esc3.set(p.s[0], p.s[2], 1); }
						else { e.set(p.rx || 0, 0, 0); esc3.set(p.s[0], p.s[1], p.s[2]); }
						q.setFromEuler(e);
						m4.compose(pos, q, esc3);
						malla.setMatrixAt(i, m4);
					});
					malla.instanceMatrix.needsUpdate = true;
					malla.castShadow = sombra && k.slice(-1) === '1';
					malla.receiveShadow = sombra && p0.k !== 'cyl';
					malla.computeBoundingSphere();
					estatico.add(malla);
				});
			}
			function persona(color, casco, x, z, rot, target, sentado) {
				var g = new T.Group();
				var y0 = sentado ? 0.55 : 0.3;
				var cuerpo = new T.Mesh(GEO.cuerpo, material(color)); cuerpo.position.y = y0 + 0.53;
				var cabeza = new T.Mesh(GEO.cabeza, material('#E8B98F')); cabeza.position.y = y0 + 1.3;
				var c = new T.Mesh(GEO.casco, material(casco)); c.position.y = y0 + 1.36;
				[cuerpo, cabeza, c].forEach(function (mm) { mm.castShadow = st.calidad === 'alta'; mm.userData.target = target; g.add(mm); });
				toque(g, target, 1.1, y0 + 1.6);
				g.position.set(x, 0, z); g.rotation.y = rot || 0;
				g.userData.baseY = 0;
				dinamico.add(g);
				st.puntos[target.kind + ':' + target.id] = { x: x, y: y0 + 1.9, z: z };
				return g;
			}
			function toque(g, target, ancho, alto) {
				var h = new T.Mesh(GEO.box, matToque); h.scale.set(ancho, alto, ancho); h.position.y = alto / 2; h.userData.target = target; h.userData.toque = true; g.add(h);
			}
			function construirDinamico() {
				limpiar(dinamico);
				st.gente = []; st.faros = []; st.puntos = {};
				var L = st.layout, model = st.model, now = IDG.ahora();
				model.buildings.forEach(function (b) {
					var pos = L.buildings[b.code];
					if (!pos) return;
					var trab = 0, esp = 0;
					b.people.forEach(function (p) {
						var t = { kind: 'person', id: p.armador.id }, color = p.armador.color || '#64748B';
						if (p.state === 'trabajando') {
							var s = workerSlot(trab++), g = persona(color, '#F5C518', pos.x + s.x, pos.z + s.z, Math.PI, t);
							g.userData.anima = trab; st.gente.push(g);
						} else {
							var w = waitingSlot(esp++);
							persona(color, '#F5C518', pos.x + w.x, pos.z + w.z + 0.2, b.sector === 'A' ? 0 : Math.PI, t);
						}
					});
					// Faro: calor ≥ 3 o incidencias abiertas (morado si solo hay incidencias).
					if (b.heat >= 3 || b.incidenciasAbiertas > 0) {
						var col = b.heat >= 3 ? V.HEAT_COLOR[b.heat] : '#A855F7';
						var f = new T.Mesh(GEO.faro, new T.MeshBasicMaterial({ color: new T.Color(col), transparent: true, opacity: 0.9 }));
						f.position.set(pos.x - BW / 2 + 0.4, 0.3 + WALL_H + 0.5, pos.z - BD / 2 + 0.4);
						f.userData.target = { kind: 'building', code: b.code };
						f.userData.propio = true;
						dinamico.add(f); st.faros.push(f);
					}
				});
				model.descanso.forEach(function (p, i) {
					var s = seatSlot(i, L.descansoW);
					persona(p.armador.color || '#64748B', '#F5C518', L.descanso.x + s.x, L.descanso.z + s.z + (s.rot ? 0.25 : -0.25), s.rot, { kind: 'person', id: p.armador.id }, true);
				});
				model.apoyo.forEach(function (a) {
					var sp = apoyoSpot(L, model, a, now), t = { kind: 'apoyo', id: a.armador.id };
					if (a.rol === 'patinador' || a.rol === 'montacarga') {
						// Montacargas simple: caja amarilla con horquillas y el conductor de su color.
						var g = new T.Group();
						var base = new T.Mesh(GEO.box, material(a.rol === 'montacarga' ? '#EA580C' : '#F5B400')); base.scale.set(1.2, 0.8, 1.8); base.position.y = 0.6;
						var mastil = new T.Mesh(GEO.box, material('#334155')); mastil.scale.set(1.1, 2.0, 0.12); mastil.position.set(0, 1.2, 1.0);
						var cond = new T.Mesh(GEO.cuerpo, material(a.armador.color || '#0E7C7B')); cond.scale.set(0.8, 0.8, 0.8); cond.position.set(0, 1.4, -0.2);
						[base, mastil, cond].forEach(function (mm) { mm.userData.target = t; mm.castShadow = st.calidad === 'alta'; g.add(mm); });
						toque(g, t, 2.0, 2.4);
						st.puntos['apoyo:' + a.armador.id] = { x: sp.x, y: 2.6, z: sp.z };
						for (var k = 0; k < Math.min(3, a.pallets); k++) {
							var pl = new T.Mesh(GEO.box, material(k % 2 ? CARD_B : CARD_A)); pl.scale.set(0.86, 0.4, 0.86); pl.position.set(0, 0.45 + k * 0.42, 1.6); pl.userData.target = t; g.add(pl);
						}
						g.position.set(sp.x, 0, sp.z); g.rotation.y = sp.rot || 0;
						dinamico.add(g);
					} else {
						persona(a.armador.color || '#0E7C7B', V.CASCO[a.rol] || '#FFFFFF', sp.x, sp.z, sp.rot, t);
					}
				});
				st.anim = !reducido && (st.gente.length > 0 || st.faros.length > 0);
			}
			function construirRotulos() {
				capa.innerHTML = '';
				rotulos = [];
				if (st.rotulos === 'ocultos') return;
				var L = st.layout, model = st.model, solo = st.rotulos === 'alertas';
				var add = function (x, y, z, html, target, extra, cls) {
					var el = document.createElement('div');
					el.className = 'ev-rot ' + (cls || '');
					el.innerHTML = html;
					if (target) { el.style.pointerEvents = 'auto'; el.style.cursor = 'pointer'; el.addEventListener('click', function (ev) { ev.stopPropagation(); vis.onSelect(target); }); }
					capa.appendChild(el);
					rotulos.push({ el: el, v: new T.Vector3(x, y, z), extra: extra || null });
				};
				model.buildings.forEach(function (b) {
					var pos = L.buildings[b.code];
					if (!pos || (solo && !esAlerta('building', b))) return;
					var col = V.HEAT_COLOR[b.heat];
					var html = '<b>' + esc(b.name) + '</b> <span class="mono">' + b.cola.length + '</span>' + (b.incidenciasAbiertas ? ' <span style="color:#A855F7">⚠' + b.incidenciasAbiertas + '</span>' : '') + (b.listaParaRecoger ? ' <span style="color:#16A34A">✓</span>' : '');
					var extra = '<div class="ev-rot-det">Cola ' + b.cola.length + ' · En curso ' + b.enProceso.length + ' · Listos ' + b.completadosHoy.length + (b.minsSinAvance != null ? ' · ' + b.minsSinAvance + ' min sin avanzar' : '') + '</div>';
					add(pos.x, 0.3 + WALL_H + 0.9, pos.z - BD / 2 + 0.5, '<span class="ev-rot-dot" style="background:' + col + '"></span>' + html + extra, { kind: 'building', code: b.code }, true);
				});
				L.shownTrucks.forEach(function (key) {
					var t = model.trucks.find(function (x) { return x.key === key; }), pos = L.trucks[key];
					if (!t || !pos || (solo && !esAlerta('truck', t))) return;
					var pr = t.prioridad ? '<span style="color:' + V.NIVEL[t.prioridad.nivel].color + ';font-weight:800">' + V.NIVEL[t.prioridad.nivel].icono + '</span> ' : '';
					add(pos.x, 3.0, pos.z, pr + '<b>' + esc(t.label) + '</b> <span class="mono">' + t.completados + '/' + t.total + '</span>' + (t.listo ? ' <span style="color:#16A34A">✓</span>' : ''), { kind: 'truck', key: key });
				});
				if (!solo) {
					var listos = model.kpis.camionesListos;
					add(L.despacho.x, 3.6, L.despacho.z - L.despachoDepth / 2 - 0.5, '<b>Despacho</b> · ' + listos + '/' + model.kpis.camionesTotal + ' listos' + (L.hiddenTrucks ? '<div class="ev-rot-det" style="display:block">+' + L.hiddenTrucks + ' camiones más</div>' : ''), { kind: 'despacho' }, false, 'ev-rot-zona');
					add(L.entrada.x, 3.6, L.entrada.z - 4, '<b>Recepción</b> · ' + model.entrada.hoy.length + ' del turno', { kind: 'entrada' }, false, 'ev-rot-zona');
					L.sectorLabels.forEach(function (s) { add(s.x, 0.1, s.z, s.label, null, false, 'ev-rot-sector'); });
				}
				if (!solo || esAlerta('descanso', model)) add(L.descanso.x, 2.4, L.descanso.z - 2.9, '<b>Descanso</b> · ' + model.descanso.length, { kind: 'descanso' }, false, 'ev-rot-zona');
				if (solo) return;
				// Nombre sobre cada persona: el personal de apoyo siempre (son pocos); los armadores solo al acercarse.
				var corto = function (n) { return esc(String(n || '').split(' ').slice(0, 2).join(' ')); };
				model.apoyo.forEach(function (a) {
					var p = st.puntos['apoyo:' + a.armador.id];
					if (p) add(p.x, p.y, p.z, '<span><span class="ev-rot-dot" style="background:' + (V.CASCO[a.rol] || '#F5B400') + '"></span>' + corto(a.armador.name) + ' <span style="color:var(--faint)">· ' + esc(V.CARGOS[a.rol]) + '</span></span>', { kind: 'apoyo', id: a.armador.id }, false, 'ev-rot-persona');
				});
				model.buildings.reduce(function (acc, b) { return acc.concat(b.people); }, []).concat(model.descanso).forEach(function (p) {
					var q = st.puntos['person:' + p.armador.id];
					if (q) add(q.x, q.y, q.z, '<span><span class="ev-rot-dot" style="background:' + (p.armador.color || '#64748B') + '"></span>' + corto(p.armador.name) + (p.state === 'trabajando' ? ' <span class="mono" style="color:var(--faint)">' + Math.round((p.progress || 0) * 100) + '%</span>' : '') + '</span>', { kind: 'person', id: p.armador.id }, false, 'ev-rot-persona ev-rot-armador');
				});
			}
			function moverRotulos() {
				var w = caja.clientWidth, h = caja.clientHeight, v = new T.Vector3();
				var det = camara.zoom > st.fitZoom * 1.6;
				if (det !== detalle) { detalle = det; caja.classList.toggle('ev-detalle', det); }
				rotulos.forEach(function (r) {
					v.copy(r.v).project(camara);
					var x = (v.x + 1) / 2 * w, y = (1 - v.y) / 2 * h;
					var fuera = x < -80 || x > w + 80 || y < -40 || y > h + 40;
					r.el.style.display = fuera ? 'none' : '';
					if (!fuera) r.el.style.transform = 'translate(' + Math.round(x) + 'px,' + Math.round(y) + 'px) translate(-50%,-100%)';
				});
			}

			// ── Clic: raycast sobre lo estático y las personas ──
			var ray = new T.Raycaster(), ini = null;
			renderer.domElement.addEventListener('pointerdown', function (e) { ini = [e.clientX, e.clientY]; });
			renderer.domElement.addEventListener('pointerup', function (e) {
				if (!ini || Math.abs(e.clientX - ini[0]) + Math.abs(e.clientY - ini[1]) > 6) return;
				var r = renderer.domElement.getBoundingClientRect();
				ray.setFromCamera(new T.Vector2((e.clientX - r.left) / r.width * 2 - 1, -(e.clientY - r.top) / r.height * 2 + 1), camara);
				vis.onSelect(apuntado(e));
			});
			/** Lo que hay bajo el cursor. Una persona gana aunque la tape una pared: si no, la familia o el camión. */
			function apuntado(e) {
				var r = renderer.domElement.getBoundingClientRect();
				ray.setFromCamera(new T.Vector2((e.clientX - r.left) / r.width * 2 - 1, -(e.clientY - r.top) / r.height * 2 + 1), camara);
				var hits = ray.intersectObjects([dinamico, estatico], true), t = null, gente = null;
				for (var i = 0; i < hits.length; i++) {
					var o = hits[i].object, x = o.userData.target || (o.isInstancedMesh && hits[i].instanceId != null ? o.userData.targets[hits[i].instanceId] : null);
					if (!x) continue;
					if (x.kind === 'person' || x.kind === 'apoyo') { gente = x; break; }
					if (!t) t = x;
				}
				return gente || t;
			}
			// ── Pasar el cursor: tarjeta con quién es, qué hace y cómo va ──
			var tarjeta = document.createElement('div');
			tarjeta.className = 'ev-hover';
			tarjeta.style.display = 'none';
			caja.appendChild(tarjeta);
			var pendiente = null, ultimoHover = null;
			renderer.domElement.addEventListener('pointermove', function (e) {
				if (e.buttons) { tarjeta.style.display = 'none'; return; }
				if (pendiente) { pendiente = e; return; }
				pendiente = e;
				requestAnimationFrame(function () {
					var ev = pendiente; pendiente = null;
					if (vis.destruido || !st.model) return;
					var t = apuntado(ev), gente = t && (t.kind === 'person' || t.kind === 'apoyo');
					renderer.domElement.style.cursor = t ? 'pointer' : '';
					var html = gente && opts.describir ? opts.describir(t) : null;
					if (!html) { tarjeta.style.display = 'none'; ultimoHover = null; return; }
					var k = t.kind + ':' + t.id;
					if (k !== ultimoHover) { tarjeta.innerHTML = html + '<div class="ev-hover-pie">Clic para ver la ficha</div>'; ultimoHover = k; }
					var r = caja.getBoundingClientRect(), x = ev.clientX - r.left + 14, y = ev.clientY - r.top + 14;
					tarjeta.style.display = 'block';
					if (x + tarjeta.offsetWidth > r.width - 8) x = ev.clientX - r.left - tarjeta.offsetWidth - 14;
					if (y + tarjeta.offsetHeight > r.height - 8) y = ev.clientY - r.top - tarjeta.offsetHeight - 14;
					tarjeta.style.transform = 'translate(' + Math.round(x) + 'px,' + Math.round(y) + 'px)';
				});
			});
			renderer.domElement.addEventListener('pointerleave', function () { tarjeta.style.display = 'none'; ultimoHover = null; });

			// ── Bucle: dibuja solo si algo cambió; anima a ~20 fps (8 en liviana) si hay movimiento real ──
			function bucle(ts) {
				if (vis.destruido) return;
				if (!caja.isConnected) { requestAnimationFrame(bucle); return; }
				requestAnimationFrame(bucle);
				if (document.hidden) return;
				if (meta) {
					var tg = target();
					tg.lerp(meta.target, 0.14);
					camara.zoom += (meta.zoom - camara.zoom) * 0.14;
					camara.position.copy(tg).addScaledVector(DIR, 150);
					camara.updateProjectionMatrix();
					if (!ctl) camara.lookAt(tg);
					if (tg.distanceTo(meta.target) < 0.05 && Math.abs(camara.zoom - meta.zoom) < 0.05) meta = null;
					sucio = true;
				}
				if (ctl && ctl.update()) sucio = true;
				var fps = st.calidad === 'alta' ? 20 : 8;
				if (st.anim && ts - ultimo > 1000 / fps) {
					var s = ts / 1000;
					st.gente.forEach(function (g) { g.position.y = Math.abs(Math.sin(s * 3 + g.userData.anima)) * 0.12; g.rotation.y = Math.PI + Math.sin(s * 1.5 + g.userData.anima) * 0.35; });
					st.faros.forEach(function (f) { f.material.opacity = 0.45 + Math.abs(Math.sin(s * 3)) * 0.5; });
					sucio = true;
				}
				if (!sucio) return;
				ultimo = ts;
				var t0 = performance.now();
				renderer.render(escena, camara);
				moverRotulos();
				sucio = false;
				// Calidad automática: si un cuadro tarda más de 45 ms, pasa a liviana (si nadie la eligió).
				if (performance.now() - t0 > 45 && st.calidad === 'alta' && opts.onLento) opts.onLento();
			}

			new ResizeObserver(function () {
				if (!tamano() || !st.layout) return;
				encuadrar(false);
			}).observe(caja);

			vis.actualizar = function (model, sel, o) {
				o = o || {};
				var dark = !!o.dark, calidad = o.calidad || 'alta', cambioCal = calidad !== st.calidad;
				st.model = model; st.sel = sel; st.rotulos = o.rotulos || 'todos'; st.calidad = calidad;
				st.layout = C3.computeLayout(model);
				if (dark !== st.dark || !escena.background) {
					st.dark = dark;
					var P = dark ? PAL.dark : PAL.light;
					escena.background = new T.Color(P.bg);
					hemi.color.set(dark ? 0xc7d2fe : 0xffffff); hemi.groundColor.set(dark ? 0x0b1220 : 0xd3dde7); hemi.intensity = dark ? 1.0 : 1.35;
				}
				renderer.shadowMap.enabled = calidad === 'alta';
				sol.castShadow = calidad === 'alta';
				if (cambioCal) tamano();
				// Sombra que cubre toda la ciudad.
				var pts = st.layout.fitPoints, ext = Math.max.apply(null, pts.map(function (p) { return Math.max(Math.abs(p.x), Math.abs(p.z)); })) + 8;
				var sc = sol.shadow.camera; sc.left = -ext; sc.right = ext; sc.top = ext; sc.bottom = -ext; sc.near = 1; sc.far = 400; sc.updateProjectionMatrix();
				construirEstatico();
				construirDinamico();
				construirRotulos();
				if (st.firma !== st.layout.signature) { var primera = st.firma === null; st.firma = st.layout.signature; tamano(); encuadrar(!primera); }
				if (o.enfocar && sel) enfocar(sel);
				sucio = true;
			};
			vis.verTodo = function () { if (st.layout) encuadrar(true); };
			vis.destruir = function () {
				vis.destruido = true;
				limpiar(estatico); limpiar(dinamico);
				Object.keys(mats).forEach(function (k) { mats[k].dispose(); });
				matToque.dispose();
				Object.keys(GEO).forEach(function (k) { GEO[k].dispose(); });
				if (ctl) ctl.dispose();
				renderer.dispose();
				caja.remove();
			};
			vis.listo = true;
			tamano();
			requestAnimationFrame(bucle);
			if (pendiente) vis.actualizar(pendiente[0], pendiente[1], pendiente[2]);
		}).catch(function (e) {
			caja.innerHTML = '<div style="padding:24px;color:var(--mut)">' + esc(e.message) + '</div>';
			if (opts.onError) opts.onError(e);
		});
		return vis;
	};
})();
