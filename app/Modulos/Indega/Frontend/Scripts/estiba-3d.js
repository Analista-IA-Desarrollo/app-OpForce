/*
 * INDEGA nativo · la estiba en 3D, capa por capa (port de components/armador/estiba-3d.tsx, que
 * usaba React Three Fiber; aquí Three.js directo, cargado aparte solo cuando se abre el plan).
 *
 *  - Cajas PUESTAS: sólidas, del color de su producto; las recién marcadas «caen» a su lugar.
 *  - Capa ACTUAL: lo que falta se ve como fantasma con borde que late.
 *  - Capas de arriba: fantasma tenue. «Final» las muestra todas; si no, solo hasta la actual.
 *  - Se gira con el dedo y se acerca con dos dedos; tocar una caja dice qué producto es.
 *
 * Como la pantalla del armador se repinta entera, el lienzo vive aparte y se vuelve a enganchar en
 * #idg-estiba3d después de cada repintado (no se crea un WebGL nuevo cada vez).
 */
(function () {
	'use strict';
	var IDG = window.IDG, C = IDG.Capas, esc = IDG.esc;
	var S3 = 0.01; // cm → metros de la escena
	var v = null; // v: visor único
	var cargarThree = IDG.cargarThree; // cargador común (core.js)
	var oscuro = function () { return !!document.querySelector('.trazo.dark') || document.documentElement.classList.contains('dark'); };

	function crearVisor(T) {
		var caja = document.createElement('div');
		caja.style.cssText = 'position:absolute;inset:0';
		var renderer = new T.WebGLRenderer({ antialias: true });
		renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.75));
		renderer.shadowMap.enabled = true;
		caja.appendChild(renderer.domElement);
		renderer.domElement.style.cssText = 'display:block;width:100%;height:100%;touch-action:none';
		var arriba = document.createElement('div');
		arriba.style.cssText = 'position:absolute;top:8px;right:8px;left:8px;display:flex;justify-content:flex-end;pointer-events:none';
		arriba.innerHTML = '<button type="button" style="pointer-events:auto;border:1px solid var(--line);border-radius:999px;padding:5px 11px;font:inherit;font-size:12.5px;font-weight:700;cursor:pointer"></button>';
		var etiqueta = document.createElement('div');
		etiqueta.style.cssText = 'position:absolute;left:8px;right:8px;bottom:8px;background:var(--panel);border-radius:10px;padding:6px 10px;font-size:13.5px;display:none';
		caja.appendChild(arriba); caja.appendChild(etiqueta);
		var escena = new T.Scene(), camara = new T.PerspectiveCamera(35, 1, 0.05, 50);
		var controles = new T.OrbitControls(camara, renderer.domElement);
		controles.enablePan = false; controles.maxPolarAngle = Math.PI / 2.05; controles.enableDamping = true;
		var hemi = new T.HemisphereLight(0xffffff, 0xcbd5e1, 1), sol = new T.DirectionalLight(0xffffff, 1.3);
		sol.castShadow = true; sol.shadow.mapSize.set(1024, 1024);
		escena.add(hemi, sol);
		var grupo = new T.Group(); escena.add(grupo);
		var x = { T: T, caja: caja, renderer: renderer, escena: escena, camara: camara, controles: controles, hemi: hemi, sol: sol, grupo: grupo, boton: arriba.firstChild, etiqueta: etiqueta,
			verFinal: false, antes: null, cayendo: [], actuales: [], sel: null, clave: null, mallas: [], datos: null };
		x.boton.addEventListener('click', function (e) { e.stopPropagation(); x.verFinal = !x.verFinal; construir(x); });
		controles.addEventListener('change', function () { pedir(x); });
		// Tocar una caja: qué producto es (sin confundirlo con girar).
		var ini = null;
		renderer.domElement.addEventListener('pointerdown', function (e) { ini = [e.clientX, e.clientY]; });
		renderer.domElement.addEventListener('pointerup', function (e) {
			if (!ini || Math.abs(e.clientX - ini[0]) + Math.abs(e.clientY - ini[1]) > 6) return;
			var r = renderer.domElement.getBoundingClientRect(), ray = new T.Raycaster();
			ray.setFromCamera(new T.Vector2(((e.clientX - r.left) / r.width) * 2 - 1, -((e.clientY - r.top) / r.height) * 2 + 1), camara);
			var hit = ray.intersectObjects(x.mallas, false)[0];
			x.sel = hit ? hit.object.userData.idx : null;
			marcarSel(x);
		});
		new ResizeObserver(function () { ajustar(x); }).observe(caja);
		return x;
	}
	function ajustar(x) {
		var w = x.caja.clientWidth, h = x.caja.clientHeight;
		if (!w || !h) return;
		x.renderer.setSize(w, h, false); x.camara.aspect = w / h; x.camara.updateProjectionMatrix(); pedir(x);
	}
	function marcarSel(x) {
		x.mallas.forEach(function (m) { m.material.emissive.setHex(m.userData.idx === x.sel ? 0x555555 : 0x000000); });
		var p = x.sel !== null && x.datos ? x.datos.products[x.sel] : null;
		x.etiqueta.style.display = p ? 'block' : 'none';
		if (p) { x.etiqueta.style.border = '2px solid ' + C.color(x.sel); x.etiqueta.innerHTML = '<b class="mono">' + esc(p.codigo) + '</b> · ' + esc(p.descripcion); }
		pedir(x);
	}

	/** Dibuja la estiba según el plan y lo marcado. */
	function construir(x) {
		var T = x.T, plan = x.datos.plan, products = x.datos.products, est = C.layout(plan, products), dark = oscuro();
		x.grupo.children.slice().forEach(function (o) { x.grupo.remove(o); if (o.geometry) o.geometry.dispose(); if (o.material) o.material.dispose(); (o.children || []).forEach(function (c) { if (c.geometry) c.geometry.dispose(); if (c.material) c.material.dispose(); }); });
		x.mallas = []; x.actuales = []; x.cayendo = [];
		x.renderer.setClearColor(dark ? 0x0f1620 : 0xeef2f6);
		x.hemi.groundColor.set(dark ? '#1E293B' : '#CBD5E1'); x.hemi.intensity = dark ? 0.7 : 1; x.sol.intensity = dark ? 1 : 1.3;
		x.boton.textContent = x.verFinal ? '👁 Hasta ahora' : '👁 Final';
		x.boton.style.background = x.verFinal ? 'var(--accent)' : 'var(--panel)'; x.boton.style.color = x.verFinal ? '#fff' : 'var(--tx)';

		var actual = est.capaActual, tope = x.verFinal || actual === null ? Infinity : actual;
		var altoTotal = Math.max.apply(null, est.cajas.map(function (c) { return c.y + c.h; }).concat([40]));
		var L = est.largo * S3, W = est.ancho * S3, H = altoTotal * S3, E = est.altoEstiba * S3;
		var mat = function (color, o) { return new T.MeshStandardMaterial(Object.assign({ color: color, roughness: 0.9 }, o || {})); };
		var malla = function (geo, m, px, py, pz, sombra) { var me = new T.Mesh(geo, m); me.position.set(px, py, pz); me.castShadow = !!sombra; me.receiveShadow = true; x.grupo.add(me); return me; };
		// Piso y estiba con tacos.
		var piso = malla(new T.CircleGeometry(Math.max(L, W) * 0.95, 48), mat(dark ? '#1A2431' : '#DDE4EB'), L / 2, -E - 0.001, W / 2);
		piso.rotation.x = -Math.PI / 2;
		malla(new T.BoxGeometry(L, E * 0.3, W), mat(dark ? '#8C6539' : '#B9864F'), L / 2, -E * 0.15, W / 2, true);
		[0.08, 0.5, 0.92].forEach(function (fx) { [0.1, 0.9].forEach(function (fz) { malla(new T.BoxGeometry(L * 0.12, E * 0.7, W * 0.16), mat(dark ? '#7A5631' : '#A67642'), L * fx, -E * 0.65, W * fz, true); }); });

		var ahora = {}, nuevas = {};
		est.cajas.forEach(function (c, i) { if (c.puesta) { var k = c.capa + '-' + c.idx + '-' + i; ahora[k] = 1; if (x.antes && !x.antes[k]) nuevas[k] = 1; } });
		x.antes = ahora;
		est.cajas.forEach(function (c, i) {
			if (c.capa > tope) return;
			var k = c.capa + '-' + c.idx + '-' + i, modo = c.puesta ? 'puesta' : c.capa === actual ? 'actual' : 'futura', solida = modo === 'puesta', color = C.color(c.idx);
			var m = new T.MeshStandardMaterial({ color: color, transparent: !solida, opacity: solida ? 1 : modo === 'actual' ? 0.35 : 0.08, roughness: 0.75, depthWrite: solida });
			var yBase = (c.y + c.h / 2) * S3;
			var me = malla(new T.BoxGeometry(c.l * S3, c.h * S3 * 0.97, c.w * S3), m, c.x * S3, yBase, c.z * S3, solida);
			me.userData = { idx: c.idx, yBase: yBase };
			if (solida || modo === 'actual') me.add(new T.LineSegments(new T.EdgesGeometry(me.geometry), new T.LineBasicMaterial({ color: solida ? 0x000000 : color, transparent: true, opacity: solida ? 0.33 : 1 })));
			x.mallas.push(me);
			if (modo === 'actual') x.actuales.push(me);
			if (nuevas[k]) { me.userData.caida = 0.6; x.cayendo.push(me); }
		});
		// Cartón entre capas.
		plan.capas.forEach(function (cp) {
			if (!cp.carton || cp.n >= tope || est.baseCapa[cp.n + 1] === undefined) return;
			malla(new T.BoxGeometry(L * 0.99, C.GROSOR_CARTON * S3, W * 0.99), mat('#B88A4E', { roughness: 0.95 }), L / 2, (est.baseCapa[cp.n + 1] - C.GROSOR_CARTON / 2) * S3, W / 2, true);
		});
		// Cámara: mira al centro de lo visible. Solo se recoloca si cambió la forma del plan.
		var visibles = est.cajas.filter(function (c) { return c.capa <= tope; });
		var altoVisible = Math.max.apply(null, visibles.map(function (c) { return c.y + c.h; }).concat([30])) * S3;
		var dist = Math.max(L, W, H) * 1.75 + 0.5, clave = plan.capas.length + '|' + L + '|' + W + '|' + H;
		x.controles.target.set(L / 2, altoVisible / 2, W / 2);
		x.controles.minDistance = dist * 0.4; x.controles.maxDistance = dist * 2;
		if (x.clave !== clave) { x.clave = clave; x.camara.position.set(L / 2 + dist * 0.75, altoVisible / 2 + dist * 0.55, W / 2 + dist * 0.9); }
		x.sol.position.set(L * 2, H * 3 + 2, W * 2.5);
		x.controles.update();
		marcarSel(x);
	}

	var reloj = null;
	function pedir(x) { if (!x.pend) { x.pend = true; requestAnimationFrame(function () { x.pend = false; cuadro(x); }); } }
	function cuadro(x) {
		if (!x.caja.isConnected) return;
		var t = performance.now() / 1000, dt = reloj === null ? 0 : Math.min(0.05, t - reloj), seguir = false;
		reloj = t;
		x.cayendo = x.cayendo.filter(function (m) {
			m.userData.caida = Math.max(0, m.userData.caida - dt * 1.6);
			m.position.y = m.userData.yBase + m.userData.caida * m.userData.caida * 2.2;
			return m.userData.caida > 0;
		});
		x.actuales.forEach(function (m) { m.material.opacity = 0.28 + 0.18 * Math.sin(t * 4); });
		seguir = x.cayendo.length > 0 || x.actuales.length > 0;
		if (x.controles.update()) seguir = true;
		x.renderer.render(x.escena, x.camara);
		if (seguir) setTimeout(function () { pedir(x); }, x.cayendo.length ? 0 : 60);
		else reloj = null;
	}

	IDG.Estiba3D = {
		/** Engancha (o crea) el visor en `el` y lo dibuja con el plan y los productos actuales. */
		mostrar: function (el, plan, products, urlThree) {
			if (!el || !plan || !plan.capas.length) return;
			if (!window.WebGLRenderingContext) { el.innerHTML = '<div style="display:grid;place-items:center;height:100%;color:var(--faint);font-size:13px">Este celular no puede dibujar en 3D.</div>'; return; }
			if (!v) el.innerHTML = '<div style="display:grid;place-items:center;height:100%;color:var(--faint);font-size:13px">Cargando la estiba en 3D…</div>';
			cargarThree(urlThree).then(function (T) {
				if (!el.isConnected) return;
				try { if (!v) v = crearVisor(T); } catch (e) { el.innerHTML = '<div style="display:grid;place-items:center;height:100%;color:var(--faint);font-size:13px">Este celular no puede dibujar en 3D.</div>'; return; }
				el.innerHTML = ''; el.appendChild(v.caja);
				v.datos = { plan: plan, products: products };
				ajustar(v); construir(v);
			}).catch(function () { el.innerHTML = '<div style="display:grid;place-items:center;height:100%;color:var(--faint);font-size:13px">No se pudo cargar el 3D (revisa la señal).</div>'; });
		},
		/** Al cambiar de marbete se olvida lo «ya puesto» (para no animar la estiba nueva entera). */
		reiniciar: function () { if (v) { v.antes = null; v.clave = null; v.sel = null; } },
	};
})();
