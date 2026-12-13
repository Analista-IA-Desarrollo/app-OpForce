/*
 * INDEGA nativo · el camión por dentro: dónde va cada pallet y en qué orden se monta.
 *
 * El camión es de bahías laterales (se carga por los costados): 5 bahías de la cabina hacia atrás, lado A y
 * lado C, y en cada posición un pallet de altura completa o dos niveles (-I abajo, -S arriba). Al fondo, la
 * zona de sueltos. Los datos llegan ya ordenados del servidor (Servicios/Despacho/PosicionPallet::plano):
 * posiciones [{codigo, lado, bahia, nivel, orden, estado, familias, unidades, marbetes}], siguiente y vacías.
 *
 *  - 3D (Three.js con el cargador común IDG.cargarThree, mismo enfoque que estiba-3d.js): cada pallet en su
 *    sitio con el color de su estado, el número de orden encima y el siguiente resaltado; se gira con el
 *    dedo o el ratón y tocar un pallet dice qué lleva. Dibuja solo cuando algo cambia; el resaltado del
 *    siguiente late solo si el equipo no pide «menos movimiento».
 *  - 2D (sin WebGL o en el celular): vista desde arriba con los dos lados y las 5 bahías.
 *  - Lista: «Siguiente: C3-I · Bahía 3 · lado C · abajo» y todos en orden, marcando lo ya cargado.
 *
 * La usan Operación en vivo (ficha del camión), Despacho (camiones y manifiesto) y el celular del patinador.
 * Como esas pantallas se repintan enteras, el lienzo vive aparte y se vuelve a enganchar en el contenedor.
 */
(function () {
	'use strict';
	var IDG = window.IDG, esc = IDG.esc;

	var ESTADO = {
		cola: { texto: 'En cola', color: '#CBD5E1', oscuro: '#475569' },
		armando: { texto: 'Armando', color: '#F59E0B', oscuro: '#D97706' },
		listo: { texto: 'Listo', color: '#22A06B', oscuro: '#16A34A' },
		cargado: { texto: 'Cargado', color: '#2563EB', oscuro: '#3B82F6' },
	};
	var SIGUE = '#EAB308';
	/** Tema de Indega (IDG.tema pone .dark en #idg, en el panel y en el celular). */
	var oscuro = function () { var r = document.getElementById('idg'); return r ? r.classList.contains('dark') : document.documentElement.classList.contains('dark'); };
	var reducido = function () { return !!(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches); };
	var colorDe = function (estado, dark) { var e = ESTADO[estado] || ESTADO.cola; return dark ? e.oscuro : e.color; };

	// ─── Medidas del camión (metros de la escena) ──────────────────────────
	var BL = 1.3, SD = 1.15, PISO = 1.0, ALTO = 1.6, MEDIO = 0.8, BASE = 0.12, CAB = 2.0, SUELTOS = 1.0, BAHIAS = 5;
	var xBahia = function (b) { return -(b - 0.5) * BL; };          // 1 junto a la cabina (x = 0), 5 al fondo
	var zLado = function (l) { return l === 'A' ? -(SD / 2 + 0.06) : SD / 2 + 0.06; };
	var xSueltos = -(BAHIAS * BL + SUELTOS / 2 + 0.05);

	function textoPallet(p) {
		var e = ESTADO[p.estado] || ESTADO.cola;
		return '<b class="mono">' + esc(p.codigo || '—') + '</b> · ' + esc(p.etiqueta) + ' · <b>' + e.texto + '</b>' + (p.orden ? ' · orden ' + p.orden : '') +
			'<div style="font-size:12px;color:var(--mut);margin-top:2px">' + [p.familias && p.familias.length ? 'Familias ' + p.familias.join(', ') : '', p.unidades ? IDG.n(p.unidades) + ' und' : '',
				(p.marbetes || []).length ? (p.marbetes.length === 1 ? 'Marbete ' : p.marbetes.length + ' marbetes: ') + p.marbetes.map(function (m) { return m.codigo; }).filter(Boolean).slice(0, 6).join(', ') + (p.marbetes.length > 6 ? '…' : '') : ''].filter(Boolean).map(esc).join(' · ') + '</div>';
	}

	// ─── Lista en orden y «siguiente» ──────────────────────────────────────
	function siguiente(plano) {
		var s = plano && plano.siguiente;
		if (!plano || !plano.total) return '<div class="c3d-sig" style="border-color:var(--line)">Este camión aún no tiene pallets.</div>';
		if (!s) return '<div class="c3d-sig" style="border-color:' + ESTADO.cargado.color + '">✓ Todo cargado (' + plano.cargadas + ' de ' + plano.total + ' pallets).</div>';
		return '<div class="c3d-sig" style="border-color:' + SIGUE + '"><span style="font-size:11px;color:var(--faint);font-weight:700;text-transform:uppercase;letter-spacing:.05em">Siguiente</span> ' +
			'<b class="mono" style="font-size:17px">' + esc(s.codigo || '—') + '</b> · ' + esc(s.etiqueta) + ' <span class="c3d-num" style="background:' + SIGUE + ';color:#111">' + s.orden + '</span>' +
			(s.listo ? '' : '<div style="font-size:12px;color:var(--mut)">Aún ' + (ESTADO[s.estado] || ESTADO.cola).texto.toLowerCase() + ': hay que esperarlo para seguir en orden.</div>') + '</div>';
	}
	function lista(plano, o) {
		o = o || {};
		if (!plano || !plano.total) return '';
		var sig = plano.siguiente ? plano.siguiente.codigo : null;
		return '<ol class="c3d-lista">' + plano.posiciones.map(function (p) {
			var ok = p.estado === 'cargado', on = p.codigo === sig;
			return '<li class="' + (ok ? 'hecho' : '') + (on ? ' sig' : '') + '"' + (o.accion ? ' data-c3d-pos="' + esc(p.codigo) + '"' : '') + '><span class="c3d-num" style="background:' + (on ? SIGUE : colorDe(p.estado)) + ';color:' + (on || p.estado === 'cola' ? '#111' : '#fff') + '">' + p.orden + '</span>' +
				'<span style="flex:1;min-width:0"><b class="mono">' + esc(p.codigo || '—') + '</b> <span style="color:var(--mut)">' + esc(p.etiqueta) + '</span>' +
				'<span style="display:block;font-size:11.5px;color:var(--faint)">' + esc([p.familias.join(', '), p.unidades ? IDG.n(p.unidades) + ' und' : '', p.marbetes.length > 1 ? p.marbetes.length + ' marbetes' : ''].filter(Boolean).join(' · ')) + '</span></span>' +
				'<span style="font-weight:700;color:' + (ok ? ESTADO.cargado.color : p.estado === 'listo' ? ESTADO.listo.color : p.estado === 'armando' ? ESTADO.armando.color : 'var(--faint)') + '">' + (ok ? '✓ ' : '') + (ESTADO[p.estado] || ESTADO.cola).texto + '</span></li>';
		}).join('') + '</ol>' + avisos(plano);
	}
	function avisos(plano) {
		return plano && plano.avisos && plano.avisos.length ? '<div class="c3d-aviso">⚠ ' + plano.avisos.map(esc).join('<br>⚠ ') + '</div>' : '';
	}
	function leyenda() {
		return '<div class="c3d-ley">' + Object.keys(ESTADO).map(function (k) { return '<span><i style="background:' + ESTADO[k].color + '"></i>' + ESTADO[k].texto + '</span>'; }).join('') +
			'<span><i style="background:transparent;border:2px solid ' + SIGUE + '"></i>Siguiente</span><span><i style="background:transparent;border:1px dashed var(--faint)"></i>Bahía vacía</span></div>';
	}

	// ─── Vista desde arriba (2D, sin WebGL) ────────────────────────────────
	function svg(plano) {
		// De izquierda a derecha: rótulo del lado, zona de sueltos (fondo del camión), bahías 5 → 1 y la cabina.
		var W = 690, H = 230, cw = 92, x0 = 124, cabX = x0 + BAHIAS * cw + 6, filaA = 40, filaC = 128, fh = 80, dark = oscuro();
		var sig = plano && plano.siguiente ? plano.siguiente.codigo : null, porPos = {};
		(plano ? plano.posiciones : []).forEach(function (p) { if (p.lado && p.bahia) (porPos[p.lado + p.bahia] = porPos[p.lado + p.bahia] || []).push(p); });
		var xb = function (b) { return cabX - 6 - b * cw; };     // bahía 1 pegada a la cabina
		var celda = function (p, x, y, w, h, sub) {
			var on = p.codigo === sig, c = colorDe(p.estado, dark), claro = p.estado === 'cola';
			return '<g><title>' + esc(p.codigo + ' · ' + p.etiqueta + ' · ' + (ESTADO[p.estado] || ESTADO.cola).texto + ' · orden ' + p.orden) + '</title>' +
				'<rect x="' + (x + 2) + '" y="' + (y + 2) + '" width="' + (w - 4) + '" height="' + (h - 4) + '" rx="6" fill="' + c + '" fill-opacity="' + (claro ? 0.45 : 0.92) + '" stroke="' + (on ? SIGUE : 'rgba(0,0,0,.25)') + '" stroke-width="' + (on ? 4 : 1) + '"/>' +
				'<text x="' + (x + w / 2) + '" y="' + (y + h / 2 + 1) + '" text-anchor="middle" font-size="' + (h > 50 ? 20 : 15) + '" font-weight="800" fill="' + (claro ? 'var(--tx)' : '#fff') + '">' + p.orden + '</text>' +
				'<text x="' + (x + w / 2) + '" y="' + (y + h - 8) + '" text-anchor="middle" font-size="10.5" font-weight="700" fill="' + (claro ? 'var(--mut)' : '#fff') + '">' + esc(p.codigo + (sub ? ' ' + sub : '')) + (p.estado === 'cargado' ? ' ✓' : '') + '</text></g>';
		};
		var h = '<svg viewBox="0 0 ' + W + ' ' + H + '" style="width:100%;height:auto;display:block;font-family:inherit" role="img" aria-label="Camión visto desde arriba">';
		h += '<rect x="' + (x0 - 62) + '" y="' + (filaA - 8) + '" width="' + (BAHIAS * cw + 68) + '" height="' + (filaC + fh - filaA + 16) + '" rx="10" fill="var(--panel2)" stroke="var(--line2)"/>';
		h += '<rect x="' + cabX + '" y="' + (filaA + 18) + '" width="58" height="' + (filaC + fh - filaA - 36) + '" rx="12" fill="' + (dark ? '#3B82C4' : '#2F6FB3') + '"/><text x="' + (cabX + 29) + '" y="' + (filaA + fh + 8) + '" text-anchor="middle" font-size="11" font-weight="700" fill="#fff" transform="rotate(90 ' + (cabX + 29) + ' ' + (filaA + fh + 8) + ')">CABINA</text>';
		for (var b = 1; b <= BAHIAS; b++) {
			var x = xb(b);
			h += '<text x="' + (x + cw / 2) + '" y="' + (filaA - 14) + '" text-anchor="middle" font-size="11.5" font-weight="700" fill="var(--faint)">Bahía ' + b + '</text>';
			['A', 'C'].forEach(function (l) {
				var y = l === 'A' ? filaA : filaC, ps = (porPos[l + b] || []).slice().sort(function (p, q) { return (p.nivel === 'superior') - (q.nivel === 'superior'); });
				if (!ps.length) { h += '<rect x="' + (x + 3) + '" y="' + (y + 3) + '" width="' + (cw - 6) + '" height="' + (fh - 6) + '" rx="6" fill="none" stroke="var(--faint)" stroke-dasharray="5 4"/><text x="' + (x + cw / 2) + '" y="' + (y + fh / 2 + 4) + '" text-anchor="middle" font-size="11" fill="var(--faint)">vacía</text>'; return; }
				var dos = ps.length > 1 || ps[0].nivel === 'inferior' || ps[0].nivel === 'superior';
				if (!dos) { h += celda(ps[0], x, y, cw, fh); return; }
				var abajo = ps.find(function (p) { return p.nivel !== 'superior'; }), arriba = ps.find(function (p) { return p.nivel === 'superior'; });
				if (abajo) h += celda(abajo, x, y, cw / 2, fh, '↓'); else h += '<rect x="' + (x + 3) + '" y="' + (y + 3) + '" width="' + (cw / 2 - 6) + '" height="' + (fh - 6) + '" rx="6" fill="none" stroke="var(--faint)" stroke-dasharray="4 3"/>';
				if (arriba) h += celda(arriba, x + cw / 2, y, cw / 2, fh, '↑'); else h += '<rect x="' + (x + cw / 2 + 3) + '" y="' + (y + 3) + '" width="' + (cw / 2 - 6) + '" height="' + (fh - 6) + '" rx="6" fill="none" stroke="var(--faint)" stroke-dasharray="4 3"/>';
			});
		}
		h += '<text x="6" y="' + (filaA + fh / 2 + 4) + '" font-size="12" font-weight="800" fill="var(--tx)">Lado A</text><text x="6" y="' + (filaC + fh / 2 + 4) + '" font-size="12" font-weight="800" fill="var(--tx)">Lado C</text>';
		// Sueltos: zona aparte al fondo del camión.
		var su = (plano ? plano.posiciones : []).find(function (p) { return p.suelto; });
		h += '<text x="' + (x0 - 29) + '" y="' + (filaA - 14) + '" text-anchor="middle" font-size="11.5" font-weight="700" fill="var(--faint)">Sueltos</text>';
		h += su ? celda(su, x0 - 56, filaA, 54, filaC + fh - filaA) : '<rect x="' + (x0 - 53) + '" y="' + (filaA + 3) + '" width="48" height="' + (filaC + fh - filaA - 6) + '" rx="6" fill="none" stroke="var(--faint)" stroke-dasharray="5 4"/>';
		h += '<text x="' + (x0 + BAHIAS * cw / 2) + '" y="' + (H - 6) + '" text-anchor="middle" font-size="10.5" fill="var(--faint)">↓ abajo (se monta primero) · ↑ arriba · el número es el orden de cargue</text></svg>';
		var fuera = (plano ? plano.posiciones : []).filter(function (p) { return !p.lado && !p.suelto; });
		if (fuera.length) h += '<div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px;font-size:12px">' + fuera.map(function (p) { return '<span class="c3d-chip" style="border-color:' + (p.codigo === sig ? SIGUE : colorDe(p.estado)) + '"><b>' + p.orden + '</b> ' + esc(p.corta || p.codigo) + ' · ' + (ESTADO[p.estado] || ESTADO.cola).texto.toLowerCase() + '</span>'; }).join('') + '</div>';
		return h;
	}

	// ─── Visor 3D (uno por página; se reengancha tras cada repintado) ──────
	var v = null;
	function crearVisor(T) {
		var caja = document.createElement('div');
		caja.style.cssText = 'position:absolute;inset:0;overflow:hidden';
		var renderer = new T.WebGLRenderer({ antialias: true });
		var gl = IDG.webgl();
		renderer.setPixelRatio(gl.software ? 1 : Math.min(window.devicePixelRatio || 1, 1.75));
		renderer.shadowMap.enabled = !gl.software;
		renderer.domElement.style.cssText = 'display:block;width:100%;height:100%;touch-action:none;outline:none';
		caja.appendChild(renderer.domElement);
		var capa = document.createElement('div');
		capa.style.cssText = 'position:absolute;inset:0;pointer-events:none;overflow:hidden';
		caja.appendChild(capa);
		var info = document.createElement('div');
		info.style.cssText = 'position:absolute;left:8px;right:8px;bottom:8px;background:var(--panel);border:1px solid var(--line);border-radius:10px;padding:6px 10px;font-size:13px;display:none;box-shadow:var(--shadow)';
		caja.appendChild(info);
		var boton = document.createElement('button');
		boton.type = 'button';
		boton.textContent = '⟲ Encuadrar';
		boton.style.cssText = 'position:absolute;top:8px;right:8px;border:1px solid var(--line);border-radius:999px;padding:4px 10px;font:inherit;font-size:12px;font-weight:700;cursor:pointer;background:var(--panel);color:var(--tx)';
		caja.appendChild(boton);
		var escena = new T.Scene(), camara = new T.PerspectiveCamera(38, 1, 0.1, 200);
		var hemi = new T.HemisphereLight(0xffffff, 0xcbd5e1, 1), sol = new T.DirectionalLight(0xffffff, 1.2);
		sol.position.set(4, 12, -8); sol.castShadow = !gl.software; sol.shadow.mapSize.set(1024, 1024);
		var sc = sol.shadow.camera; sc.left = -9; sc.right = 9; sc.top = 9; sc.bottom = -9; sc.near = 1; sc.far = 40;
		escena.add(hemi, sol);
		var grupo = new T.Group(); escena.add(grupo);
		var controles = T.OrbitControls ? new T.OrbitControls(camara, renderer.domElement) : null;
		var x = { T: T, caja: caja, renderer: renderer, escena: escena, camara: camara, controles: controles, hemi: hemi, sol: sol, grupo: grupo, capa: capa, info: info,
			mallas: [], rotulos: [], pulso: [], sel: null, plano: null, clave: null, pend: false, sombra: !gl.software };
		if (controles) {
			controles.enableDamping = true; controles.dampingFactor = 0.12; controles.maxPolarAngle = Math.PI / 2.1; controles.minDistance = 4; controles.maxDistance = 30;
			controles.addEventListener('change', function () { pedir(x); });
		}
		boton.addEventListener('click', function (e) { e.stopPropagation(); x.clave = null; encuadrar(x); pedir(x); });
		// Tocar un pallet: qué lleva (sin confundirlo con girar).
		var ini = null;
		renderer.domElement.addEventListener('pointerdown', function (e) { ini = [e.clientX, e.clientY]; });
		renderer.domElement.addEventListener('pointerup', function (e) {
			if (!ini || Math.abs(e.clientX - ini[0]) + Math.abs(e.clientY - ini[1]) > 6) return;
			var r = renderer.domElement.getBoundingClientRect(), ray = new T.Raycaster();
			ray.setFromCamera(new T.Vector2((e.clientX - r.left) / r.width * 2 - 1, -(e.clientY - r.top) / r.height * 2 + 1), camara);
			var hit = ray.intersectObjects(x.mallas, false)[0];
			x.sel = hit ? hit.object.userData.codigo : null;
			marcar(x);
		});
		new ResizeObserver(function () { ajustar(x); }).observe(caja);
		return x;
	}
	function ajustar(x) {
		var w = x.caja.clientWidth, h = x.caja.clientHeight;
		if (!w || !h) return;
		x.renderer.setSize(w, h, false); x.camara.aspect = w / h; x.camara.updateProjectionMatrix(); pedir(x);
	}
	function encuadrar(x) {
		// Desde el costado A, en diagonal y desde arriba: se ven las 5 bahías de los dos lados y la cabina.
		// Distancia para que quepa todo el camión (unos 6 m de radio) a lo ancho y a lo alto del lienzo.
		var cx = -(BAHIAS * BL + SUELTOS) / 2 + CAB / 2 - 0.4, aspect = x.camara.aspect || 1.6, t = Math.tan(x.camara.fov * Math.PI / 360);
		var d = Math.max(6 / t, 6 / (t * aspect)) * 0.8;
		x.camara.position.set(cx + 2.5, PISO + d * 0.85, -d * 0.75);
		var t = new x.T.Vector3(cx, PISO + 0.5, 0.4);
		if (x.controles) { x.controles.target.copy(t); x.controles.update(); } else x.camara.lookAt(t);
	}
	function marcar(x) {
		x.mallas.forEach(function (m) { if (m.material.emissive) m.material.emissive.setHex(m.userData.codigo === x.sel ? 0x444444 : 0x000000); });
		var p = x.sel && x.plano ? x.plano.posiciones.find(function (q) { return q.codigo === x.sel; }) : null;
		x.info.style.display = p ? 'block' : 'none';
		if (p) { x.info.style.borderColor = colorDe(p.estado); x.info.innerHTML = textoPallet(p); }
		pedir(x);
	}
	function limpiar(x) {
		x.grupo.children.slice().forEach(function (o) {
			x.grupo.remove(o);
			o.traverse(function (c) { if (c.geometry) c.geometry.dispose(); if (c.material) c.material.dispose(); });
		});
		x.mallas = []; x.pulso = []; x.capa.innerHTML = ''; x.rotulos = [];
	}
	function construir(x) {
		var T = x.T, plano = x.plano, dark = oscuro(), sig = plano.siguiente ? plano.siguiente.codigo : null;
		limpiar(x);
		x.renderer.setClearColor(dark ? 0x0d131b : 0xedf2f6);
		x.hemi.groundColor.set(dark ? '#1E293B' : '#CBD5E1'); x.hemi.intensity = dark ? 0.75 : 1; x.sol.intensity = dark ? 0.95 : 1.2;
		var mat = function (c, o) { return new T.MeshStandardMaterial(Object.assign({ color: c, roughness: 0.85 }, o || {})); };
		var caja = function (sx, sy, sz, px, py, pz, m, sombra) {
			var me = new T.Mesh(new T.BoxGeometry(sx, sy, sz), m); me.position.set(px, py, pz);
			me.castShadow = !!sombra && x.sombra; me.receiveShadow = x.sombra; x.grupo.add(me); return me;
		};
		var rotulo = function (px, py, pz, html, cls) {
			var el = document.createElement('div'); el.className = 'c3d-rot ' + (cls || ''); el.innerHTML = html; x.capa.appendChild(el);
			x.rotulos.push({ el: el, v: new T.Vector3(px, py, pz) });
		};
		var largo = BAHIAS * BL + SUELTOS + 0.1, ancho = 2 * SD + 0.3, xm = -largo / 2;
		// Piso del patio, chasis, cama del camión, ruedas y cabina.
		var suelo = new T.Mesh(new T.PlaneGeometry(40, 30), mat(dark ? '#141C27' : '#E2E8EE')); suelo.rotation.x = -Math.PI / 2; suelo.receiveShadow = x.sombra; x.grupo.add(suelo);
		caja(largo + CAB, 0.3, ancho * 0.7, xm + CAB / 2, PISO - 0.45, 0, mat('#3A4452'));
		caja(largo, 0.14, ancho, xm, PISO - 0.07, 0, mat(dark ? '#5B6878' : '#B8C3CF'), true);
		[-0.8, xBahia(4), xBahia(5) - 0.3, 1.2].forEach(function (rx) { [-1, 1].forEach(function (s) {
			var r = new T.Mesh(new T.CylinderGeometry(0.42, 0.42, 0.32, 18), mat('#1F2937')); r.rotation.x = Math.PI / 2; r.position.set(rx, 0.42, s * (ancho / 2 - 0.12)); r.castShadow = x.sombra; x.grupo.add(r);
		}); });
		var pr = x.prioridad;
		caja(CAB - 0.2, 2.1, ancho - 0.1, CAB / 2 + 0.1, PISO + 0.6, 0, mat(pr && pr.color ? pr.color : dark ? '#3B82C4' : '#2F6FB3'), true);
		caja(0.06, 0.8, ancho - 0.4, CAB + 0.02, PISO + 1.05, 0, mat('#9EC5E8', { roughness: 0.3 }));
		// Divisiones: postes entre bahías en los dos costados, pared del medio (los pallets se cargan por los lados) y fondo.
		var poste = mat(dark ? '#94A3B8' : '#64748B');
		for (var i = 0; i <= BAHIAS; i++) [-1, 1].forEach(function (s) { caja(0.07, 2.05, 0.07, -i * BL, PISO + 1.02, s * (ancho / 2 - 0.04), poste, true); });
		caja(BAHIAS * BL, 1.95, 0.05, -BAHIAS * BL / 2, PISO + 0.98, 0, mat(dark ? '#334155' : '#E2E8F0', { transparent: true, opacity: 0.55 }));
		caja(0.06, 2.05, ancho, -largo + 0.02, PISO + 1.02, 0, mat(dark ? '#334155' : '#E2E8F0'));
		[-1, 1].forEach(function (s) { caja(largo, 0.07, 0.07, xm, PISO + 2.05, s * (ancho / 2 - 0.04), poste); });
		// Zona de sueltos al fondo.
		caja(SUELTOS, 0.02, ancho - 0.2, xSueltos, PISO + 0.01, 0, mat(dark ? '#1E293B' : '#F1F5F9'));
		rotulo(xSueltos, PISO + 0.2, ancho / 2 + 0.3, 'Sueltos', 'c3d-rot-zona');
		rotulo(CAB / 2, PISO + 1.9, 0, 'Cabina', 'c3d-rot-zona');
		for (var b = 1; b <= BAHIAS; b++) rotulo(xBahia(b), PISO + 2.25, -(ancho / 2), 'Bahía ' + b, 'c3d-rot-zona');
		rotulo(-largo - 0.6, PISO + 0.4, -(ancho / 2 - 0.3), 'Lado A', 'c3d-rot-lado');
		rotulo(-largo - 0.6, PISO + 0.4, ancho / 2 - 0.3, 'Lado C', 'c3d-rot-lado');
		// Bahías vacías: marco punteado en el piso.
		(plano.vacias || []).forEach(function (c) {
			var l = c.charAt(0), bb = +c.slice(1), m = new T.Mesh(new T.PlaneGeometry(BL - 0.2, SD - 0.15), new T.MeshBasicMaterial({ color: dark ? '#64748B' : '#94A3B8', transparent: true, opacity: 0.18, depthWrite: false }));
			m.rotation.x = -Math.PI / 2; m.position.set(xBahia(bb), PISO + 0.012, zLado(l)); x.grupo.add(m);
			var borde = new T.LineSegments(new T.EdgesGeometry(new T.BoxGeometry(BL - 0.2, 0.01, SD - 0.15)), new T.LineDashedMaterial({ color: dark ? '#94A3B8' : '#64748B', dashSize: 0.12, gapSize: 0.08 }));
			borde.computeLineDistances(); borde.position.set(xBahia(bb), PISO + 0.015, zLado(l)); x.grupo.add(borde);
		});
		// Pallets en su lugar.
		var sueltos = 0, fuera = 0;
		plano.posiciones.forEach(function (p) {
			var px, pz, y0 = PISO, alto = ALTO;
			if (p.lado && p.bahia) {
				px = xBahia(p.bahia); pz = zLado(p.lado);
				if (p.nivel === 'inferior') alto = MEDIO;
				if (p.nivel === 'superior') { alto = MEDIO; y0 = PISO + BASE + MEDIO + 0.02; }
			} else if (p.suelto) { px = xSueltos; pz = 0; alto = 0.7; sueltos++; }
			else { px = 1.6 + CAB + 0.9 + (fuera % 2) * 1.3; pz = -0.7 + Math.floor(fuera / 2) * 1.3; y0 = 0; fuera++; }   // fuera del plano: al frente, en el piso
			var on = p.codigo === sig, cola = p.estado === 'cola', c = colorDe(p.estado, dark);
			var lx = p.suelto ? SUELTOS - 0.15 : BL - 0.2, lz = p.suelto ? ancho - 0.5 : SD - 0.15;
			if (p.nivel !== 'superior') caja(lx, BASE, lz, px, y0 + BASE / 2, pz, mat(dark ? '#8C6539' : '#B9864F'), true);
			var h = p.estado === 'armando' ? alto * 0.55 : alto - (p.nivel === 'superior' ? 0 : BASE);
			var m = mat(c, cola ? { transparent: true, opacity: 0.28, depthWrite: false } : {});
			var me = caja(lx * 0.95, h, lz * 0.95, px, y0 + (p.nivel === 'superior' ? 0 : BASE) + h / 2, pz, m, !cola);
			me.userData.codigo = p.codigo; x.mallas.push(me);
			me.add(new T.LineSegments(new T.EdgesGeometry(me.geometry), new T.LineBasicMaterial({ color: on ? SIGUE : cola ? (dark ? '#94A3B8' : '#64748B') : 0x000000, transparent: true, opacity: on ? 1 : 0.35 })));
			if (on) {
				var aro = caja(lx * 1.02, alto + 0.06, lz * 1.02, px, y0 + (alto + 0.06) / 2, pz, new T.MeshBasicMaterial({ color: SIGUE, transparent: true, opacity: 0.22, depthWrite: false }));
				x.pulso.push(aro);
			}
			rotulo(px, y0 + alto + 0.25, pz, (on ? '▶ ' : '') + p.orden + (p.estado === 'cargado' ? ' ✓' : ''), on ? 'c3d-rot-sig' : 'c3d-rot-num');
		});
		if (x.clave !== plano.total + '|' + (plano.vacias || []).length) { x.clave = plano.total + '|' + (plano.vacias || []).length; encuadrar(x); }
		marcar(x);
	}
	function pedir(x) { if (!x.pend) { x.pend = true; requestAnimationFrame(function () { x.pend = false; cuadro(x); }); } }
	function cuadro(x) {
		if (!x.caja.isConnected) return;
		var seguir = false;
		if (x.controles && x.controles.update()) seguir = true;
		if (x.pulso.length && !reducido()) {
			var t = performance.now() / 1000;
			x.pulso.forEach(function (m) { m.material.opacity = 0.12 + 0.18 * Math.abs(Math.sin(t * 2.5)); });
			seguir = true;
		}
		x.renderer.render(x.escena, x.camara);
		var w = x.caja.clientWidth, h = x.caja.clientHeight, p = new x.T.Vector3();
		x.rotulos.forEach(function (r) {
			p.copy(r.v).project(x.camara);
			var px = (p.x + 1) / 2 * w, py = (1 - p.y) / 2 * h, fuera = p.z > 1 || px < -40 || px > w + 40 || py < -20 || py > h + 20;
			r.el.style.display = fuera ? 'none' : '';
			if (!fuera) r.el.style.transform = 'translate(' + Math.round(px) + 'px,' + Math.round(py) + 'px) translate(-50%,-50%)';
		});
		if (seguir) setTimeout(function () { pedir(x); }, x.pulso.length ? 100 : 16);   // ~10 cuadros/s solo mientras late el siguiente
	}

	// ─── Estilos ───────────────────────────────────────────────────────────
	var css = document.createElement('style');
	css.textContent =
		'.c3d-rot{position:absolute;left:0;top:0;white-space:nowrap;font-size:11px;font-weight:800;border-radius:999px;padding:1px 7px;background:var(--panel);color:var(--tx);border:1px solid var(--line);box-shadow:0 3px 8px -5px rgba(0,0,0,.5)}' +
		'.c3d-rot-num{min-width:20px;text-align:center}.c3d-rot-sig{background:' + SIGUE + ';color:#111;border-color:' + SIGUE + ';font-size:13px}' +
		'.c3d-rot-zona{background:transparent;border:0;box-shadow:none;color:var(--faint);font-size:10.5px;font-weight:700;letter-spacing:.04em}' +
		'.c3d-rot-lado{background:var(--panel2);font-size:11px;letter-spacing:.06em}' +
		'.c3d-sig{border:2px solid;border-radius:12px;padding:8px 12px;background:var(--panel);font-size:13.5px;line-height:1.5}' +
		'.c3d-num{display:inline-grid;place-items:center;min-width:24px;height:24px;border-radius:999px;font-size:12px;font-weight:800;padding:0 5px;flex:none}' +
		'.c3d-lista{list-style:none;margin:8px 0 0;padding:0;display:grid;gap:4px}.c3d-lista li{display:flex;gap:10px;align-items:center;padding:7px 9px;border:1px solid var(--line);border-radius:10px;background:var(--panel2);font-size:12.5px}' +
		'.c3d-lista li.hecho{opacity:.6}.c3d-lista li.hecho b.mono{text-decoration:line-through}.c3d-lista li.sig{border:2px solid ' + SIGUE + ';background:var(--panel)}' +
		'.c3d-aviso{margin-top:8px;font-size:12px;color:var(--mut);border-left:3px solid #F59E0B;padding:4px 8px;background:var(--panel2)}' +
		'.c3d-ley{display:flex;gap:10px;flex-wrap:wrap;font-size:11.5px;color:var(--mut);margin-top:6px}.c3d-ley span{display:inline-flex;gap:5px;align-items:center}.c3d-ley i{width:11px;height:11px;border-radius:3px;display:inline-block}' +
		'.c3d-chip{border:1.5px solid;border-radius:999px;padding:2px 8px;background:var(--panel2)}' +
		'.c3d-caja{position:relative;height:300px;border:1px solid var(--line);border-radius:12px;overflow:hidden;background:var(--panel2)}' +
		'@media (max-width:600px){.c3d-caja{height:260px}}@media (max-width:900px){.c3d-grid{grid-template-columns:1fr!important}}';
	document.head.appendChild(css);

	var msg = function (t) { return '<div style="display:grid;place-items:center;height:100%;color:var(--faint);font-size:13px;padding:10px;text-align:center">' + t + '</div>'; };

	IDG.Camion3D = {
		ESTADO: ESTADO,
		siguiente: siguiente,
		lista: lista,
		avisos: avisos,
		leyenda: leyenda,
		svg: svg,
		/**
		 * Dibuja el camión por dentro en `el` (un div .c3d-caja). opts: {three: url de three.min.js, prioridad, plano2d: true
		 * para forzar la vista desde arriba}. Sin WebGL o sin url, la vista desde arriba.
		 */
		mostrar: function (el, plano, opts) {
			opts = opts || {};
			if (!el || !plano) return;
			var gl = IDG.webgl();
			if (opts.plano2d || !opts.three || !gl.ok) { el.style.height = 'auto'; el.innerHTML = '<div style="padding:8px">' + svg(plano) + '</div>'; return; }
			if (!v) el.innerHTML = msg('Cargando el camión en 3D…');
			IDG.cargarThree(opts.three).then(function (T) {
				if (!el.isConnected) return;
				try { if (!v) v = crearVisor(T); } catch (e) { el.style.height = 'auto'; el.innerHTML = '<div style="padding:8px">' + svg(plano) + '</div>'; return; }
				if (v.caja.parentNode !== el) { el.innerHTML = ''; el.appendChild(v.caja); }
				if (v.camion !== opts.camion) { v.camion = opts.camion; v.clave = null; v.sel = null; }
				v.plano = plano; v.prioridad = opts.prioridad || null;
				ajustar(v); construir(v);
			}).catch(function () { el.style.height = 'auto'; el.innerHTML = '<div style="padding:8px">' + svg(plano) + '</div>'; });
		},
	};
})();
