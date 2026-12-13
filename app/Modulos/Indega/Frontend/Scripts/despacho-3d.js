/*
 * INDEGA nativo · Operación en vivo › 🚚 Despacho en 3D (port de components/despacho/despacho-scene.tsx y
 * muelle-scene.tsx de la app original, en Three.js directo como la Ciudad 3D):
 *  - «Camiones»: una bahía por camión (hasta 48, de a 10 por fila): el camión de reversa contra su puerta y,
 *    dentro de la bodega, su plataforma con un pallet por marbete EN EL ORDEN DE CARGUE (IDG.compararPosicion):
 *    gris = en cola, media caja naranja = armando, caja verde = listo. El tráiler se llena según el % listo;
 *    la cabina usa el color de la prioridad (V.colorCabinaCamion) y lleva faro si está priorizado.
 *  - «Muelle T2»: una bahía por andén del Cargue T2 en el orden del tablero: en la puerta el camión de la
 *    primera ruta sin salida («cargando» si tiene ingreso) con su plataforma, y detrás su cola (1.º, 2.º…).
 * Paleta clara/oscura, rótulos HTML proyectados, dibujo bajo demanda (solo anima el faro de un camión
 * priorizado y no si el equipo pide menos movimiento) y calidad automática (sin sombras en equipos lentos).
 * Uso: IDG.Despacho3D.crear(contenedor, {three, onSelect, onLento}) → {actualizar(datos, sel, opts), verTodo(), destruir()}.
 *   datos: {modo:'camiones', trucks} (modelo de Operación en vivo) o {modo:'muelle', muelle} (estado.muelleT2).
 */
(function () {
	'use strict';
	var IDG = window.IDG, V = IDG.Vivo, esc = IDG.esc;
	var BAY_W = 7.2, POR_FILA = 10, COLS = 4, P_SIZE = 1.15, P_GAP = 0.35, MAX_CAMIONES = 48, COLA_D = 11.5, MAX_COLA = 5;
	var COL = {
		light: { bg: '#EDF2F6', piso: '#E2E8EE', patio: '#C9D2DB', linea: '#F2C94C', muro: '#F7F9FB', puerta: '#B8C3CF', plataforma: '#D8E0E8', pallet: '#B9864F', cajaPend: '#CBD5E1', cajaAct: '#F59E0B', cajaOk: '#22A06B', trailer: '#F4F6F8', carga: '#C9A26B' },
		dark: { bg: '#0D131B', piso: '#141C27', patio: '#1B2533', linea: '#B8932E', muro: '#C9D2DC', puerta: '#5B6878', plataforma: '#2A3546', pallet: '#8C6539', cajaPend: '#475569', cajaAct: '#D97706', cajaOk: '#16A34A', trailer: '#D6DDE5', carga: '#A8834F' },
	};

	// ─── Primitivas (cajas y cilindros agrupados por color, como la Ciudad) ──
	function camionPrims(out, x, z, c, P, enPuerta, escala, t) {
		var s = escala || 1, pct = c.total ? c.listos / c.total : 0;
		var cab = V.colorCabinaCamion({ total: c.total, listos: c.listos, prioridad: c.prioridad });
		var b = function (px, py, pz, sx, sy, sz, col, extra) { out.push(Object.assign({ k: 'box', p: [x + px * s, py * s, z + pz * s], s: [sx * s, sy * s, sz * s], c: col, t: t }, extra || {})); };
		b(0, 1.75, -4, 2.7, 2.6, 7.6, enPuerta ? P.trailer : P.cajaPend);
		if (pct > 0) b(0, 0.85 + 2.2 * pct / 2, -4, 2.5, 2.2 * pct, 7.3, P.carga);
		b(0, 0.45, -4, 2.6, 0.18, 7.6, '#3A4452');
		b(0, 1.35, -8.6, 2.6, 2.1, 1.7, cab);
		b(0, 1.75, -9.47, 2.2, 0.8, 0.05, '#9EC5E8', { cast: false });
		[-3.2, -6.4, -8.6].forEach(function (wz) { [-1.25, 1.25].forEach(function (wx) { out.push({ k: 'cyl', p: [x + wx * s, 0.45 * s, z + wz * s], s: [0.9 * s, 0.35 * s, 0.9 * s], c: '#1F2937', rz: Math.PI / 2, t: t }); }); });
	}
	function puertaPrims(out, x, P, color, t) {
		out.push({ k: 'box', p: [x - 1.75, 1.8, -0.25], s: [0.25, 3.6, 0.3], c: P.puerta, t: t });
		out.push({ k: 'box', p: [x + 1.75, 1.8, -0.25], s: [0.25, 3.6, 0.3], c: P.puerta, t: t });
		out.push({ k: 'box', p: [x, 3.6, -0.25], s: [3.75, 0.3, 0.3], c: color || P.puerta, t: t });
	}
	/** Plataforma con un pallet por marbete (estados: 'completed' | 'active' | otro). */
	function plataformaPrims(out, x, estados, P, prColor, sel, t) {
		var filas = Math.max(1, Math.ceil(estados.length / COLS)), prof = filas * (P_SIZE + P_GAP) + 1.2;
		out.push({ k: 'box', p: [x, 0.03, 1 + prof / 2], s: [BAY_W - 0.8, 0.06, prof], c: prColor ? (prColor === '#DC2626' ? '#FBD5D5' : '#FED7AA') : P.plataforma, t: t, cast: false });
		if (sel) out.push({ k: 'flat', p: [x, 0.08, 1 + prof / 2], s: [BAY_W - 0.4, 1, prof + 0.4], c: '#2563EB', unlit: true, opacity: 0.18 });
		estados.forEach(function (st, k) {
			var px = x - (COLS - 1) * (P_SIZE + P_GAP) / 2 + (k % COLS) * (P_SIZE + P_GAP), pz = 1.8 + Math.floor(k / COLS) * (P_SIZE + P_GAP);
			var h = st === 'completed' ? 1.1 : st === 'active' ? 0.55 : 0;
			out.push({ k: 'box', p: [px, 0.14, pz], s: [P_SIZE, 0.16, P_SIZE], c: P.pallet, t: t });
			if (h > 0) out.push({ k: 'box', p: [px, 0.22 + h / 2, pz], s: [P_SIZE * 0.92, h, P_SIZE * 0.92], c: st === 'completed' ? P.cajaOk : P.cajaAct, t: t });
			else if (prColor) out.push({ k: 'flat', p: [px, 0.24, pz], s: [1.3, 1, 1.3], c: prColor, unlit: true, opacity: 0.6 });   // pendiente de un camión priorizado
		});
		return prof;
	}

	// ─── Escenas: datos → primitivas, rótulos, faros y puntos para encuadrar ──
	function escenaCamiones(trucks, P, sel) {
		var out = [], rot = [], faros = [], lista = trucks.slice(0, MAX_CAMIONES), n = lista.length;
		var filas = Math.max(1, Math.ceil(n / POR_FILA)), ancho = Math.max(1, Math.min(n, POR_FILA)) * BAY_W;
		var maxProf = Math.max(4, Math.max.apply(null, lista.map(function (c) { return Math.ceil(c.membretes.length / COLS) * (P_SIZE + P_GAP) + 2; }).concat([4])));
		var filaD = 16 + maxProf + 3, compacto = filas > 1;
		for (var f = 0; f < filas; f++) {
			var fz = f * filaD;
			out.push({ k: 'flat', p: [ancho / 2 - BAY_W / 2, 0, fz + maxProf / 2 + 0.5], s: [ancho + 6, 1, maxProf + 3], c: P.piso });
			out.push({ k: 'flat', p: [ancho / 2 - BAY_W / 2, -0.01, fz - 7], s: [ancho + 10, 1, 16], c: P.patio });
			out.push({ k: 'box', p: [ancho / 2 - BAY_W / 2, 0.45, fz - 0.25], s: [ancho + 6, 0.9, 0.5], c: P.muro, cast: false });
			for (var i = 0; i <= Math.min(POR_FILA, n); i++) out.push({ k: 'flat', p: [i * BAY_W - BAY_W / 2, 0.01, fz - 6], s: [0.12, 1, 10], c: P.linea, unlit: true });
		}
		var pos = {};
		lista.forEach(function (tr, i) {
			var x = (Math.min(POR_FILA, n) - 1 - (i % POR_FILA)) * BAY_W, z = Math.floor(i / POR_FILA) * filaD, t = { kind: 'truck', key: tr.key };
			var pr = tr.prioridad ? V.NIVEL[tr.prioridad.nivel] : null, on = sel && sel.kind === 'truck' && sel.key === tr.key;
			// Pallets de la plataforma en el orden de cargue (posición en el camión), no por código.
			var ms = tr.membretes.slice().sort(function (a, b) { return IDG.compararPosicion(a.pallet, b.pallet) || String(a.code).localeCompare(String(b.code)); });
			var oz = out.length;
			plataformaPrims(out, x, ms.map(function (m) { return m.status; }), P, pr ? pr.color : null, on, t);
			for (var k = oz; k < out.length; k++) out[k].p[2] += z;
			puertaPrims(out, x, P, pr ? pr.color : null, t);
			out.slice(-3).forEach(function (o) { o.p[2] += z; });
			camionPrims(out, x, z - 1, { total: tr.total, listos: tr.completados, prioridad: tr.prioridad }, P, true, 1, t);
			if (pr) faros.push({ p: [x, 2.65, z - 9.6], c: pr.color });
			pos[tr.key] = [x, z];
			var c = { listos: tr.completados, total: tr.total };
			rot.push({ p: [x, compacto && !on ? 3.2 : 4.3, z + (compacto && !on && i % 2 ? -9.4 : -1)], t: t, html: compacto && !on
				? '<span class="d3-rot-c" style="' + estiloRot(pr, c.total && c.listos === c.total) + '">' + (pr ? pr.icono : c.total && c.listos === c.total ? '✓' : '') + esc(tr.label.replace(/^(Camión|Ruta) /, '')) + '</span>'
				: '<span class="d3-rot-g" style="' + estiloRot(pr, c.total && c.listos === c.total, on) + '">' + (pr ? pr.icono + ' ' : c.total && c.listos === c.total ? '✓ ' : '🚚 ') + esc(tr.label) + ' · ' + c.listos + '/' + c.total + (pr ? '<small>' + pr.label + '</small>' : '') + '</span>' });
		});
		var z1 = (filas - 1) * filaD + maxProf + 1;
		return { prims: out, rotulos: rot, faros: faros, pos: pos, firma: 'c|' + n + '|' + filas, ancho: ancho, caja: [-BAY_W / 2 - 2, -17, ancho - BAY_W / 2 + 2, z1], oculto: Math.max(0, trucks.length - MAX_CAMIONES) };
	}
	function escenaMuelle(mu, P, sel) {
		var out = [], rot = [], faros = [], pos = {}, n = mu.andenes.length, ancho = Math.max(1, n) * BAY_W;
		var colaMax = Math.min(MAX_COLA, Math.max.apply(null, mu.andenes.map(function (a) { return a.cola.length; }).concat([0])));
		var prof = Math.max(4, Math.max.apply(null, mu.andenes.map(function (a) { return a.enMuelle ? Math.ceil(a.enMuelle.total / COLS) * (P_SIZE + P_GAP) + 2 : 4; }).concat([4])));
		out.push({ k: 'flat', p: [ancho / 2 - BAY_W / 2, 0, prof / 2 + 0.5], s: [ancho + 6, 1, prof + 3], c: P.piso });
		out.push({ k: 'flat', p: [ancho / 2 - BAY_W / 2, -0.01, -6 - colaMax * COLA_D / 2], s: [ancho + 10, 1, 14 + colaMax * COLA_D], c: P.patio });
		out.push({ k: 'box', p: [ancho / 2 - BAY_W / 2, 0.45, -0.25], s: [ancho + 6, 0.9, 0.5], c: P.muro, cast: false });
		for (var i = 0; i <= n; i++) out.push({ k: 'flat', p: [i * BAY_W - BAY_W / 2, 0.01, -6 - colaMax * COLA_D / 2], s: [0.12, 1, 10 + colaMax * COLA_D], c: P.linea, unlit: true });
		var clave = function (c) { return c.truckKey ? { kind: 'truck', key: c.truckKey } : null; };
		var esSel = function (c) { return sel && sel.kind === 'truck' && c.truckKey && sel.key === c.truckKey; };
		mu.andenes.forEach(function (a, idx) {
			var x = (n - 1 - idx) * BAY_W, em = a.enMuelle, pr = em && em.prioridad ? V.NIVEL[em.prioridad.nivel] : null;
			puertaPrims(out, x, P, pr ? pr.color : em && em.cargando ? '#D58512' : null, em ? clave(em) : null);
			rot.push({ p: [x, 0.4, prof + 1.6], html: '<span class="d3-anden">' + esc(a.anden) + (a.cola.length ? ' · cola ' + a.cola.length : '') + (a.despachados ? ' · ' + a.despachados + ' desp.' : '') + '</span>' });
			if (em) {
				var est = [];
				for (var k = 0; k < em.total; k++) est.push(k < em.listos ? 'completed' : k < em.listos + em.enCurso ? 'active' : 'pending');
				plataformaPrims(out, x, est, P, pr ? pr.color : null, esSel(em), clave(em));
				camionPrims(out, x, -1, em, P, true, 1, clave(em));
				if (pr) faros.push({ p: [x, 2.65, -9.6], c: pr.color });
				if (em.truckKey) pos[em.truckKey] = [x, 0];
				rot.push({ p: [x, 4.3, -1], t: clave(em), html: '<span class="d3-rot-g" style="' + estiloRot(pr, em.total && em.listos === em.total, esSel(em), em.cargando) + '">' + (pr ? pr.icono + ' ' : em.total && em.listos === em.total ? '✓ ' : '🚚 ') + esc(em.label) + ' · ' + (em.total ? em.listos + '/' + em.total : 'sin marbetes') + '<small>' + (em.cargando ? 'Cargando' : 'En el muelle') + (pr ? ' · ' + pr.label : '') + '</small></span>' });
			} else rot.push({ p: [x, 1.2, -5], html: '<span class="d3-anden" style="opacity:.75">Andén libre</span>' });
			a.cola.slice(0, MAX_COLA).forEach(function (c, k) {
				var z = -1 - (k + 1) * COLA_D, cp = c.prioridad ? V.NIVEL[c.prioridad.nivel] : null;
				camionPrims(out, x, z, c, P, false, 0.9, clave(c));
				if (c.truckKey) pos[c.truckKey] = [x, z + 1];
				rot.push({ p: [x, 3.0, z], t: clave(c), html: '<span class="d3-rot-c" style="' + estiloRot(cp, false, esSel(c)) + ';opacity:.92">' + (k + 2) + '° ' + (cp ? cp.icono : '') + esc(c.codigo || c.label) + '</span>' });
			});
			if (a.cola.length > MAX_COLA) rot.push({ p: [x, 1, -1 - (MAX_COLA + 1) * COLA_D + 3], html: '<span class="d3-anden" style="opacity:.75">+' + (a.cola.length - MAX_COLA) + ' más</span>' });
		});
		return { prims: out, rotulos: rot, faros: faros, pos: pos, firma: 'm|' + n + '|' + colaMax, ancho: ancho, caja: [-BAY_W / 2 - 2, -1 - colaMax * COLA_D - 11, ancho - BAY_W / 2 + 2, prof + 1], oculto: 0 };
	}
	function estiloRot(pr, listo, on, cargando) {
		return 'border-color:' + (on ? '#2563EB' : pr ? pr.color : cargando ? '#D58512' : 'var(--line)') + ';background:' + (pr ? pr.color : cargando ? '#FDE7C2' : listo ? '#DCFCE7' : 'var(--panel)') + ';color:' + (pr ? '#fff' : cargando || listo ? '#0F172A' : 'var(--tx)');
	}

	var css = document.createElement('style');
	css.textContent = '.d3-rot{position:absolute;left:0;top:0}.d3-rot-g,.d3-rot-c,.d3-anden{display:inline-flex;flex-direction:column;align-items:center;white-space:nowrap;border:2px solid;border-radius:10px;padding:4px 9px;font-size:12px;font-weight:600;box-shadow:0 6px 16px -8px rgba(0,0,0,.45);cursor:pointer}' +
		'.d3-rot-g small{font-size:10px;font-weight:800;letter-spacing:.05em}.d3-rot-c{border-width:1px;border-radius:6px;padding:1px 4px;font:700 9.5px ui-monospace,monospace}' +
		'.d3-anden{border:0;border-radius:5px;padding:1px 6px;font-size:9.5px;font-weight:800;letter-spacing:.03em;background:#0F172A;color:#fff;cursor:default}';
	document.head.appendChild(css);

	IDG.Despacho3D = {
		crear: function (contenedor, opts) {
			var vis = { destruido: false };
			var caja = document.createElement('div');
			caja.style.cssText = 'position:absolute;inset:0;overflow:hidden';
			caja.innerHTML = '<div style="position:absolute;inset:0;display:grid;place-items:center;color:var(--mut);font-size:13px">Cargando el despacho en 3D…</div>';
			contenedor.appendChild(caja);
			var pendiente = null;
			vis.actualizar = function (d, sel, o) { pendiente = [d, sel, o]; };
			vis.verTodo = function () {};
			vis.destruir = function () { vis.destruido = true; caja.remove(); };
			IDG.cargarThree(opts.three).then(function (T) {
				if (vis.destruido) return;
				var renderer;
				try { renderer = new T.WebGLRenderer({ antialias: true }); } catch (e) { if (opts.onError) opts.onError(e); return; }
				caja.innerHTML = '';
				renderer.domElement.style.cssText = 'display:block;width:100%;height:100%;touch-action:none;outline:none';
				caja.appendChild(renderer.domElement);
				var capa = document.createElement('div');
				capa.style.cssText = 'position:absolute;inset:0;pointer-events:none;overflow:hidden';
				caja.appendChild(capa);
				var escena = new T.Scene(), camara = new T.PerspectiveCamera(40, 1, 0.5, 1200);
				var hemi = new T.HemisphereLight(0xffffff, 0xcbd5e1, 0.9), sol = new T.DirectionalLight(0xffffff, 1.2);
				sol.shadow.mapSize.set(2048, 2048);
				escena.add(hemi, sol, sol.target);
				var estatico = new T.Group(), dinamico = new T.Group();
				escena.add(estatico, dinamico);
				var GEO = { box: new T.BoxGeometry(1, 1, 1), cyl: new T.CylinderGeometry(0.5, 0.5, 1, 16), flat: new T.PlaneGeometry(1, 1), faro: new T.CylinderGeometry(0.22, 0.26, 0.3, 16), cono: new T.ConeGeometry(0.35, 1.2, 16, 1, true) };
				var mats = {};
				var material = function (c, unlit, op) {
					var k = c + '|' + (unlit ? 1 : 0) + '|' + (op || 1);
					if (!mats[k]) { var o = { color: new T.Color(c) }; if (op && op < 1) { o.transparent = true; o.opacity = op; o.depthWrite = false; } mats[k] = unlit ? new T.MeshBasicMaterial(o) : new T.MeshLambertMaterial(o); }
					return mats[k];
				};
				var ctl = null;
				if (T.OrbitControls) {
					ctl = new T.OrbitControls(camara, renderer.domElement);
					ctl.mouseButtons = { LEFT: T.MOUSE.PAN, MIDDLE: T.MOUSE.DOLLY, RIGHT: T.MOUSE.ROTATE };
					ctl.touches = { ONE: T.TOUCH.PAN, TWO: T.TOUCH.DOLLY_ROTATE };
					ctl.screenSpacePanning = false; ctl.maxPolarAngle = Math.PI / 2.3; ctl.minDistance = 8; ctl.enableDamping = true; ctl.dampingFactor = 0.15;
					ctl.addEventListener('change', function () { sucio = true; });
				}
				var st = { esc: null, sel: null, firma: null, foco: null, calidad: 'alta', dark: null }, sucio = true, rotulos = [], faros = [];
				var reducido = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
				function tamano() {
					var w = caja.clientWidth, h = caja.clientHeight;
					if (!w || !h) return false;
					renderer.setPixelRatio(st.calidad === 'alta' ? Math.min(window.devicePixelRatio || 1, 1.75) : 1);
					renderer.setSize(w, h, false); camara.aspect = w / h; camara.updateProjectionMatrix(); sucio = true;
					return true;
				}
				function encuadrar() {
					var e = st.esc, b = e.caja, focus = st.foco;
					var mirar = function (cx, cz, px, py, pz) { camara.position.set(px, py, pz); camara.lookAt(cx, 0, cz); if (ctl) { ctl.target.set(cx, 0, cz); ctl.maxDistance = Math.max(160, (b[3] - b[1]) * 2.5, e.ancho * 4); ctl.update(); } sucio = true; };
					if (focus) { mirar(focus[0], focus[1] + 1.5, focus[0] + 24 * 0.12, 24 * 0.82, focus[1] - 6 - 24 * 0.62); return; }
					var cx = (b[0] + b[2]) / 2, cz = (b[1] + b[3]) / 2, ancho = b[2] - b[0], fondo = b[3] - b[1];
					var pitch = fondo > 45 ? 1.05 : 0.95, alto = Math.sin(pitch), atras = Math.cos(pitch), t = Math.tan(camara.fov * Math.PI / 360), aspect = Math.max(0.3, camara.aspect || 1.6);
					var dist = Math.max(30, fondo / 2 * alto / t + fondo / 2 * atras, (ancho + 4) / 2 / (t * aspect)) * (aspect < 1 ? 1.45 : 1.25);
					mirar(cx, cz, cx + dist * 0.08, dist * alto, cz - dist * atras);
				}
				function limpiar(g) { while (g.children.length) { var o = g.children.pop(); if (o.isInstancedMesh && o.dispose) o.dispose(); if (o.userData.propio && o.material) o.material.dispose(); } }
				function construir() {
					limpiar(estatico); limpiar(dinamico); capa.innerHTML = ''; rotulos = []; faros = [];
					var grupos = {}, sombra = st.calidad === 'alta';
					st.esc.prims.forEach(function (p) {
						var cast = p.k !== 'flat' && p.cast !== false && !p.unlit, k = p.k + '|' + p.c + '|' + (p.unlit ? 1 : 0) + '|' + (p.opacity || 1) + '|' + (cast ? 1 : 0);
						(grupos[k] = grupos[k] || []).push(p);
					});
					var m4 = new T.Matrix4(), q = new T.Quaternion(), e = new T.Euler(), pv = new T.Vector3(), sv = new T.Vector3();
					Object.keys(grupos).forEach(function (k) {
						var l = grupos[k], p0 = l[0], malla = new T.InstancedMesh(GEO[p0.k], material(p0.c, p0.unlit, p0.opacity), l.length);
						malla.userData.targets = l.map(function (p) { return p.t || null; });
						l.forEach(function (p, i) {
							pv.set(p.p[0], p.p[1], p.p[2]);
							if (p.k === 'flat') { e.set(-Math.PI / 2, 0, 0); sv.set(p.s[0], p.s[2], 1); } else { e.set(0, 0, p.rz || 0); sv.set(p.s[0], p.s[1], p.s[2]); }
							q.setFromEuler(e); m4.compose(pv, q, sv); malla.setMatrixAt(i, m4);
						});
						malla.instanceMatrix.needsUpdate = true;
						malla.castShadow = sombra && k.slice(-1) === '1'; malla.receiveShadow = sombra && p0.k !== 'cyl';
						malla.computeBoundingSphere();
						estatico.add(malla);
					});
					st.esc.faros.forEach(function (f) {
						var g = new T.Group(); g.position.set(f.p[0], f.p[1], f.p[2]);
						var base = new T.Mesh(GEO.faro, new T.MeshBasicMaterial({ color: new T.Color(f.c) })); base.userData.propio = true;
						var giro = new T.Group(), cono = new T.Mesh(GEO.cono, new T.MeshBasicMaterial({ color: new T.Color(f.c), transparent: true, opacity: 0.28, side: T.DoubleSide, depthWrite: false }));
						cono.userData.propio = true; cono.position.set(0.6, 0, 0); cono.rotation.z = Math.PI / 2; giro.add(cono);
						g.add(base, giro); dinamico.add(g); faros.push(giro);
					});
					st.esc.rotulos.forEach(function (r) {
						var el = document.createElement('div'); el.className = 'd3-rot'; el.innerHTML = r.html;
						if (r.t) { el.style.pointerEvents = 'auto'; el.addEventListener('click', function (ev) { ev.stopPropagation(); opts.onSelect(r.t); }); }
						capa.appendChild(el); rotulos.push({ el: el, v: new T.Vector3(r.p[0], r.p[1], r.p[2]) });
					});
					if (st.esc.oculto) { var av = document.createElement('div'); av.style.cssText = 'position:absolute;left:8px;top:8px;font-size:12px;background:var(--panel);border:1px solid var(--line);border-radius:8px;padding:3px 8px'; av.textContent = '+' + st.esc.oculto + ' camiones más (ver la lista)'; capa.appendChild(av); }
					sucio = true;
				}
				function moverRotulos() {
					var w = caja.clientWidth, h = caja.clientHeight, v = new T.Vector3();
					rotulos.forEach(function (r) {
						v.copy(r.v).project(camara);
						var x = (v.x + 1) / 2 * w, y = (1 - v.y) / 2 * h, fuera = v.z > 1 || x < -80 || x > w + 80 || y < -40 || y > h + 40;
						r.el.style.display = fuera ? 'none' : '';
						if (!fuera) r.el.style.transform = 'translate(' + Math.round(x) + 'px,' + Math.round(y) + 'px) translate(-50%,-50%)';
					});
				}
				var ray = new T.Raycaster(), ini = null;
				renderer.domElement.addEventListener('pointerdown', function (e) { ini = [e.clientX, e.clientY]; });
				renderer.domElement.addEventListener('pointerup', function (e) {
					if (!ini || Math.abs(e.clientX - ini[0]) + Math.abs(e.clientY - ini[1]) > 6) return;
					var r = renderer.domElement.getBoundingClientRect();
					ray.setFromCamera(new T.Vector2((e.clientX - r.left) / r.width * 2 - 1, -(e.clientY - r.top) / r.height * 2 + 1), camara);
					var hits = ray.intersectObjects([estatico], true), t = null;
					for (var i = 0; i < hits.length && !t; i++) if (hits[i].object.isInstancedMesh && hits[i].instanceId != null) t = hits[i].object.userData.targets[hits[i].instanceId];
					opts.onSelect(t);
				});
				var ultimo = 0;
				function bucle(ts) {
					if (vis.destruido) return;
					requestAnimationFrame(bucle);
					if (!caja.isConnected || document.hidden || !st.esc) return;
					if (ctl && ctl.update()) sucio = true;
					var anim = faros.length && !reducido, fps = st.calidad === 'alta' ? 20 : 8;
					if (anim && ts - ultimo > 1000 / fps) { faros.forEach(function (g) { g.rotation.y = ts / 1000 * 4; }); sucio = true; }
					if (!sucio) return;
					ultimo = ts;
					var t0 = performance.now();
					renderer.render(escena, camara); moverRotulos(); sucio = false;
					if (performance.now() - t0 > 45 && st.calidad === 'alta' && opts.onLento) opts.onLento();
				}
				new ResizeObserver(function () { if (tamano() && st.esc) encuadrar(); }).observe(caja);
				vis.actualizar = function (d, sel, o) {
					o = o || {};
					var dark = !!o.dark, P = dark ? COL.dark : COL.light, cal = o.calidad || 'alta';
					if (cal !== st.calidad) { st.calidad = cal; tamano(); }
					if (dark !== st.dark) { st.dark = dark; escena.background = new T.Color(P.bg); hemi.groundColor.set(dark ? '#1E293B' : '#CBD5E1'); hemi.intensity = dark ? 0.6 : 0.9; sol.intensity = dark ? 0.9 : 1.2; }
					st.esc = d.modo === 'muelle' ? escenaMuelle(d.muelle, P, sel) : escenaCamiones(d.trucks || [], P, sel);
					var b = st.esc.caja, ext = Math.max(b[2] - b[0], b[3] - b[1]) / 2 + 10;
					sol.position.set((b[0] + b[2]) / 2 + 10, 25, (b[1] + b[3]) / 2 + 18); sol.target.position.set((b[0] + b[2]) / 2, 0, (b[1] + b[3]) / 2);
					var sc = sol.shadow.camera; sc.left = -ext; sc.right = ext; sc.top = ext; sc.bottom = -ext; sc.near = 1; sc.far = 300; sc.updateProjectionMatrix();
					renderer.shadowMap.enabled = cal === 'alta'; sol.castShadow = cal === 'alta';
					construir();
					var foco = sel && sel.kind === 'truck' && o.enfocar ? st.esc.pos[sel.key] || null : null;
					if (st.firma !== st.esc.firma || foco) { st.firma = st.esc.firma; st.foco = foco; tamano(); encuadrar(); }
				};
				vis.verTodo = function () { if (st.esc) { st.foco = null; encuadrar(); } };
				vis.destruir = function () {
					vis.destruido = true; limpiar(estatico); limpiar(dinamico);
					Object.keys(mats).forEach(function (k) { mats[k].dispose(); }); Object.keys(GEO).forEach(function (k) { GEO[k].dispose(); });
					if (ctl) ctl.dispose(); renderer.dispose(); caja.remove();
				};
				tamano();
				requestAnimationFrame(bucle);
				if (pendiente) vis.actualizar(pendiente[0], pendiente[1], pendiente[2]);
			}).catch(function (e) { caja.innerHTML = '<div style="padding:24px;color:var(--mut)">' + esc(e.message) + '</div>'; if (opts.onError) opts.onError(e); });
			return vis;
		},
	};
})();
