/*
 * INDEGA nativo · Armar por capas (port de components/armador/plan-capas.tsx y del acomodo de
 * services/estiba-3d.ts). El plan lo calcula Laravel (Services/Plan/PlanArmado.php) y llega en el
 * estado del armador; aquí se decide qué partes ya están puestas, se pinta la lista capa por capa
 * y se calcula dónde va cada caja para el dibujo 3D (estiba-3d.js).
 */
(function () {
	'use strict';
	var IDG = window.IDG, esc = IDG.esc;

	var COLORES = ['#E4572E', '#2E86DE', '#F2B705', '#16A085', '#8E44AD', '#6D8B1E', '#E84393', '#A3CB38', '#1F3A93', '#00B5D8', '#95A5A6', '#B03A2E'];
	var GROSOR_CARTON = 1.2;
	var listo = function (p) { return IDG.prodListo(p); };
	var suma = function (a) { return a.reduce(function (s, x) { return s + (x.cantidad || 0); }, 0); };
	var puestasTotal = function (p) { return p.partes && p.partes.length ? suma(p.partes) : IDG.prodListo(p) ? p.cantidad : 0; };
	var rep = function (plan, idx) { return plan.reparto[idx] || []; };

	var C = (IDG.Capas = {
		COLORES: COLORES, GROSOR_CARTON: GROSOR_CARTON,
		color: function (idx) { return COLORES[idx % COLORES.length]; },
		TIPS: [
			'Cama completa y pareja antes de empezar la siguiente: esquinas primero, luego los bordes y al final el centro.',
			'Cajas bien juntas y alineadas al borde de la estiba: nada por fuera, sin espacios entre cajas.',
			'Lo pesado y resistente abajo (vidrio, retornables, 3 L); lo liviano arriba.',
			'Una cama nunca va sobre un hueco: si la de abajo no está completa, no se pone nada encima.',
			'Cartón entre cada cama: reparte el peso y la deja pareja.',
			'Lo que sobra va en UNA sola cama arriba, compacta y centrada (no hagas torres).',
			'Al terminar: stretch desde la base (3 vueltas abajo) hasta arriba, bien tenso.',
		],
		MOTIVOS: ['No cupo todo en la cama', 'Sobró espacio', 'Quedó dispareja', 'Lo armé en otro orden'],
	});

	/** ¿Ya está puesta esta parte del plan (producto idx, capa n)? */
	C.partePuesta = function (p, plan, idx, capa) {
		if (listo(p)) return true;
		var r = rep(plan, idx);
		var enCapa = suma((p.partes || []).filter(function (x) { return x.capa === capa; }));
		var item = r.find(function (x) { return x.capa === capa; });
		if (item && enCapa >= item.cajas) return true;
		// Si puso sin indicar capa, cuenta de abajo hacia arriba.
		var hasta = r.filter(function (x) { return x.capa <= capa; }).reduce(function (s, x) { return s + x.cajas; }, 0);
		return puestasTotal(p) >= hasta;
	};
	/** Partes del plan de un producto que todavía faltan («capa 3: 12»). */
	C.partesPendientes = function (p, plan, idx) { return rep(plan, idx).filter(function (r) { return !C.partePuesta(p, plan, idx, r.capa); }); };

	/** Cajas puestas de un producto en cada capa (lo marcado sin capa se reparte de abajo hacia arriba). */
	C.puestasPorCapa = function (p, plan, idx) {
		var r = rep(plan, idx), out = {};
		if (!p) return out;
		if (listo(p)) { r.forEach(function (x) { out[x.capa] = x.cajas; }); return out; }
		var partes = p.partes || [];
		var sinCapa = suma(partes.filter(function (x) { return !x.capa || !r.some(function (y) { return y.capa === x.capa; }); }));
		r.forEach(function (x) {
			var n = Math.min(x.cajas, suma(partes.filter(function (y) { return y.capa === x.capa; })));
			var extra = Math.min(x.cajas - n, sinCapa);
			n += extra; sinCapa -= extra;
			out[x.capa] = n;
		});
		return out;
	};

	// ─── Acomodo 3D (estiba-3d.ts) ────────────────────────────────────────
	/** Columnas × filas de una cama completa de n cajas en L × W (celdas cercanas a 4:3). */
	function grilla(n, L, W) {
		var mejor = { c: n, r: 1, costo: Infinity };
		for (var c = 1; c <= n; c++) {
			var r = Math.ceil(n / c), cl = L / c, cw = W / r;
			var asp = Math.max(cl, cw) / Math.max(1e-6, Math.min(cl, cw)), costo = Math.abs(asp - 1.3) + (c * r - n) * 0.15;
			if (costo < mejor.costo) mejor = { c: c, r: r, costo: costo };
		}
		return { c: mejor.c, r: mejor.r };
	}
	var anchoUsado = function (col) { return col.cajas.reduce(function (s, y) { return s + y.w; }, 0); };

	/**
	 * Acomodo de UNA capa con cajas de su tamaño real: nada sobresale, cada producto en columnas de
	 * borde a borde, capas llenas trabadas (se alterna el sentido) y las incompletas en un bloque
	 * compacto y centrado sobre la zona firme de la de abajo.
	 */
	function acomodarCapa(franjas, L, W, girada, llena, abajo) {
		if (!franjas.length) return { cajas: [], firme: { desde: 0, largo: 0 } };
		var fondo = girada ? L : W, largo = girada ? W : L, completas = [], sueltas = [];
		franjas.forEach(function (f) {
			var filas, bl;
			if (f.largo && f.ancho) { filas = Math.max(1, Math.floor(fondo / Math.min(f.largo, f.ancho) + 0.05)); bl = Math.max(f.largo, f.ancho); }
			else { var g = grilla(f.porCama, largo, fondo); filas = g.r; bl = largo / g.c; }
			var bw = fondo / filas, c, k, nCol;
			var caja = function () { return { idx: f.idx, l: bl, w: bw, h: f.h }; };
			if (llena && f.n >= filas) {
				nCol = Math.max(1, Math.round(f.n / filas));
				for (c = 0; c < nCol; c++) {
					var enCol = Math.floor(f.n / nCol) + (c < f.n % nCol ? 1 : 0), cs = [];
					for (k = 0; k < enCol; k++) cs.push(caja());
					completas.push({ ancho: bl, llena: true, cajas: cs });
				}
				return;
			}
			nCol = Math.floor(f.n / filas);
			for (c = 0; c < nCol; c++) { var cc = []; for (k = 0; k < filas; k++) cc.push(caja()); completas.push({ ancho: bl, llena: true, cajas: cc }); }
			for (k = 0; k < f.n - nCol * filas; k++) sueltas.push(caja());
		});
		// Capa llena: las pocas cajas sueltas se meten en la columna con menos cajas.
		if (llena && completas.length) {
			sueltas.splice(0).forEach(function (c) {
				var col = completas.reduce(function (m, x) { return x.cajas.length < m.cajas.length ? x : m; }, completas[0]);
				col.cajas.splice(Math.floor(col.cajas.length / 2), 0, c);
			});
		}
		// Sobrantes: columnas compartidas (primero las cajas más grandes), sin pasar el fondo.
		var compartidas = [];
		sueltas.slice().sort(function (a, b) { return b.l - a.l || b.w - a.w; }).forEach(function (c) {
			var col = compartidas.find(function (x) { return anchoUsado(x) + c.w <= fondo * 1.02 && Math.abs(x.ancho - c.l) <= x.ancho * 0.35; });
			if (col) { col.cajas.push(c); col.ancho = Math.max(col.ancho, c.l); }
			else compartidas.push({ ancho: c.l, cajas: [c], llena: false });
		});
		compartidas.forEach(function (c) { c.llena = llena || anchoUsado(c) >= fondo * 0.9; });
		var firmes = completas.concat(compartidas.filter(function (c) { return c.llena; }));
		var medias = compartidas.filter(function (c) { return !c.llena; }).sort(function (a, b) { return b.cajas.length - a.cajas.length; });
		var cols = medias.filter(function (_, i) { return i % 2 === 1; }).reverse().concat(firmes, medias.filter(function (_, i) { return i % 2 === 0; }));
		var natural = cols.reduce(function (s, c) { return s + c.ancho; }, 0);
		var objetivo = llena ? largo : Math.min(natural, abajo.largo, largo), escala = objetivo / natural;
		var pos = llena ? 0 : abajo.desde + (abajo.largo - objetivo) / 2, firmeDesde = -1, firmeHasta = pos, out = [];
		cols.forEach(function (col) {
			var ancho = col.ancho * escala, usado = anchoUsado(col), ajuste = col.llena ? fondo / usado : 1, z = (fondo - usado * ajuste) / 2;
			col.cajas.forEach(function (c) {
				var w = c.w * ajuste, a = pos + ancho / 2, b = z + w / 2, l = col.llena ? ancho : Math.min(c.l * escala, ancho);
				out.push({ idx: c.idx, x: girada ? b : a, z: girada ? a : b, l: (girada ? w : l) * 0.96, w: (girada ? l : w) * 0.96, h: c.h, puesta: false });
				z += w;
			});
			if (col.llena) { if (firmeDesde < 0) firmeDesde = pos; firmeHasta = pos + ancho; }
			pos += ancho;
		});
		return {
			cajas: out,
			firme: llena ? { desde: 0, largo: largo } : firmeDesde < 0 ? { desde: (largo - objetivo) / 2 + (abajo.desde + (abajo.largo - objetivo) / 2 - (largo - objetivo) / 2), largo: objetivo } : { desde: firmeDesde, largo: firmeHasta - firmeDesde },
		};
	}

	/** Dónde va cada caja de la estiba (cm; y = base de la caja) y cuáles ya están puestas. */
	C.layout = function (plan, products) {
		var L = plan.estiba.largo || 120, W = plan.estiba.ancho || 100, cajas = [], baseCapa = {}, cache = {};
		var puestasDe = function (idx) { if (!cache[idx]) cache[idx] = C.puestasPorCapa(products[idx], plan, idx); return cache[idx]; };
		var y = 0, capaActual = null, nLlenas = 0, abajo = { desde: 0, largo: L };
		plan.capas.forEach(function (capa) {
			baseCapa[capa.n] = y;
			var llena = capa.llenado >= 0.9 && abajo.largo >= L - 0.5, girada = llena && nLlenas % 2 === 1;
			if (llena) nLlenas++;
			var franjas = capa.items.map(function (it) { return { idx: it.idx, n: it.cajas, porCama: Math.max(1, it.porCama || 1), h: it.alto, largo: it.largo, ancho: it.ancho }; });
			var r = acomodarCapa(franjas, L, W, girada, llena, abajo);
			abajo = girada ? { desde: 0, largo: L } : r.firme;
			var cont = {};
			r.cajas.forEach(function (pz) {
				var k = cont[pz.idx] || 0; cont[pz.idx] = k + 1;
				pz.capa = capa.n; pz.y = y; pz.puesta = k < (puestasDe(pz.idx)[capa.n] || 0);
				cajas.push(pz);
			});
			if (capaActual === null && capa.items.some(function (it) { return (puestasDe(it.idx)[capa.n] || 0) < it.cajas; })) capaActual = capa.n;
			y += capa.alto + (capa.carton ? GROSOR_CARTON : 0);
		});
		return { largo: L, ancho: W, altoEstiba: plan.estiba.altoEstiba || 15, cajas: cajas, baseCapa: baseCapa, capaActual: capaActual };
	};

	// ─── Vista «Armar por capas» ──────────────────────────────────────────
	/**
	 * HTML del plan. `ui` guarda lo abierto/cerrado ({tips, avisos, listas, siguen, ver3d, motivos}).
	 * Acciones: [data-capa-poner="idx|cajas|capa"], [data-capa-inc=idx], [data-capa-ui=clave],
	 * [data-capa-feedback="ok"|motivo]. El 3D se monta en #idg-estiba3d.
	 */
	C.html = function (plan, products, ui, feedback) {
		if (!plan || !plan.capas.length) return '';
		var estado = plan.capas.map(function (c) { return { c: c, hechas: c.items.filter(function (i) { return products[i.idx] && C.partePuesta(products[i.idx], plan, i.idx, c.n); }).length }; });
		var act = estado.find(function (e) { return e.hechas < e.c.items.length; }), actual = act ? act.c.n : null;
		var fuentes = Object.keys(plan.porCama).map(function (k) { return plan.porCama[k]; });
		var estimados = fuentes.some(function (x) { return x.fuente === 'marbete'; }) ? 0 : fuentes.filter(function (x) { return x.fuente === 'estimado'; }).length;
		var avisos = plan.avisos.concat(estimados > 0 ? [(estimados === 1 ? 'Un producto tiene' : estimados + ' productos tienen') + ' las cajas por cama estimadas: si no cuadra, ponlo donde te convenga.'] : []);
		var listas = estado.filter(function (e) { return actual === null || e.c.n < actual; }), siguen = estado.filter(function (e) { return actual !== null && e.c.n > actual; });

		var filaCapa = function (c) {
			return '<div style="display:grid;gap:6px">' + c.items.map(function (it) {
				var p = products[it.idx]; if (!p) return '';
				var hecho = C.partePuesta(p, plan, it.idx, c.n), inc = p.status === 'incident';
				return '<div style="display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:10px;border-left:6px solid ' + C.color(it.idx) + ';background:' + (hecho ? 'transparent' : 'var(--bg,rgba(0,0,0,.03))') + ';opacity:' + (hecho ? 0.55 : 1) + '">' +
					'<button type="button" class="arm-check-btn ' + (hecho ? 'completed' : 'pending') + '" ' + (hecho ? 'disabled' : 'data-capa-poner="' + it.idx + '|' + it.cajas + '|' + c.n + '"') + ' title="Ya la puse">' + (hecho ? '✓' : '○') + '</button>' +
					'<div style="flex:1;min-width:0;font-size:15.5px;line-height:1.35">' + IDG.descripcion(p.descripcion, hecho) + '</div>' +
					'<b class="mono" style="font-size:28px;min-width:40px;text-align:right">' + it.cajas + '</b>' +
					(inc ? '<span title="Incidencia reportada' + (p.incidentNote ? ': ' + esc(p.incidentNote) : '') + (p.incidentResolvedAt ? ' (respondida)' : ' (esperando al supervisor)') + '" style="color:#DC2626;font-weight:800;font-size:18px">⚠</span>' : '') +
					(!hecho && !inc ? '<button type="button" class="arm-incident-btn" data-capa-inc="' + it.idx + '" title="Reportar incidencia">!</button>' : '') + '</div>';
			}).join('') + (c.carton ? '<div style="font-size:13.5px;font-weight:700;color:#92400E">🟫 Al terminar esta capa, pon cartón encima' + (c.desnivel > 3 ? ' (queda dispareja de alto)' : '') + '</div>' : '') + '</div>';
		};
		var linea = 'all:unset;cursor:pointer;display:flex;justify-content:space-between;align-items:center;gap:8px;padding:10px 12px;border-radius:12px;border:1px solid var(--line);background:var(--panel);font-size:14.5px;font-weight:700;box-sizing:border-box;width:100%';
		var bloque = function (e, tenue) { return '<div style="padding:6px 4px' + (tenue ? ';opacity:.85' : '') + '"><div style="font-size:13px;font-weight:700;color:var(--faint);margin-bottom:4px">Capa ' + e.c.n + '</div>' + filaCapa(e.c) + '</div>'; };

		var h = '<div style="display:grid;gap:10px;margin:4px 0 12px">' +
			'<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap"><b style="font-size:17px">' + (actual === null ? '✓ Estiba completa' : 'Capa ' + actual + ' de ' + plan.capas.length) + '</b>' +
			'<span style="font-size:13px;color:var(--faint)">≈ ' + (plan.altoTotal / 100).toFixed(2).replace('.', ',') + ' m · ' + plan.pesoTotal + ' kg</span><span style="flex:1"></span>' +
			(avisos.length ? '<button type="button" class="arm-tool-btn' + (ui.avisos ? ' on' : '') + '" style="border-color:#B91C1C;color:' + (ui.avisos ? '#fff' : '#B91C1C') + (ui.avisos ? ';background:#B91C1C' : '') + '" data-capa-ui="avisos">⚠ ' + avisos.length + '</button>' : '') +
			'<button type="button" class="arm-tool-btn' + (ui.tips ? ' on' : '') + '" data-capa-ui="tips" title="Cómo armar bien">💡</button>' +
			'<button type="button" class="arm-tool-btn' + (ui.ver3d !== false ? ' on' : '') + '" data-capa-ui="ver3d" title="' + (ui.ver3d !== false ? 'Ocultar 3D' : 'Ver 3D') + '">🧊 3D</button></div>';
		if (ui.tips) h += '<div style="padding:10px 12px;border-radius:12px;border:1px solid var(--line);background:var(--panel);font-size:14px;line-height:1.5"><b>Cómo armar una estiba firme</b><ol style="margin:6px 0 0;padding-left:20px">' + C.TIPS.map(function (t) { return '<li>' + esc(t) + '</li>'; }).join('') + '</ol></div>';
		if (ui.avisos) h += avisos.map(function (a) { return '<div style="padding:8px 10px;border-radius:10px;background:color-mix(in srgb,#B91C1C 10%,var(--panel));border:1px solid #B91C1C;font-size:13.5px;font-weight:600">⚠ ' + esc(a) + '</div>'; }).join('');
		if (ui.ver3d !== false) h += '<div id="idg-estiba3d" style="height:230px;border-radius:14px;border:1px solid var(--line);overflow:hidden;background:var(--panel);position:relative"></div>';
		if (listas.length) {
			h += '<button type="button" style="' + linea + '" data-capa-ui="listas"><span style="color:var(--s-done,#15803D)">✓ ' + (listas.length === 1 ? 'Capa 1 lista' : 'Capas 1–' + listas.length + ' listas') + '</span><span style="font-size:12.5px;color:var(--faint);font-weight:600">' + (ui.listas ? 'ocultar ▲' : 'ver ▼') + '</span></button>';
			if (ui.listas) h += listas.map(function (e) { return bloque(e); }).join('');
		}
		if (act) {
			h += '<div style="border:2px solid var(--accent);border-radius:14px;background:var(--panel);padding:10px;display:grid;gap:8px"><div style="display:flex;align-items:baseline;gap:8px"><b style="font-size:17px">Ahora: capa ' + act.c.n + (act.c.n === 1 ? ' (piso)' : '') + '</b><span style="font-size:13px;color:var(--faint)">' + act.hechas + '/' + act.c.items.length + '</span></div>' +
				(act.c.llenado < 0.97 ? '<div style="font-size:13.5px;color:var(--mut)">🧱 Capa incompleta: ármala compacta y centrada encima de la de abajo, sin dejar huecos entre cajas.</div>' : '') + filaCapa(act.c) + '</div>';
		}
		if (siguen.length) {
			h += '<button type="button" style="' + linea + '" data-capa-ui="siguen"><span>Después: capa ' + siguen.map(function (e) { return e.c.n; }).join(' · ') + '</span><span style="font-size:12.5px;color:var(--faint);font-weight:600">' + (ui.siguen ? 'ocultar ▲' : 'ver ▼') + '</span></button>';
			if (ui.siguen) h += siguen.map(function (e) { return bloque(e, true); }).join('');
		}
		if (actual === null) {
			h += '<div style="padding:10px 12px;border-radius:12px;border:1px solid var(--line);background:var(--panel)">';
			if (feedback && !ui.motivos) h += '<div style="font-size:14px">' + (feedback.ok ? '👍 Gracias: el plan cuadró.' : '👎 Anotado: ' + esc(feedback.motivo || 'no cuadró') + '.') + '<button type="button" class="btn sm" style="margin-left:8px" data-capa-ui="motivos">Cambiar</button></div>';
			else h += '<div style="font-weight:700;font-size:15px;margin-bottom:8px">¿El plan cuadró en la estiba?</div><div style="display:flex;flex-wrap:wrap;gap:6px"><button type="button" class="btn" data-capa-feedback="ok">👍 Sí</button>' +
				C.MOTIVOS.map(function (m) { return '<button type="button" class="btn" data-capa-feedback="' + esc(m) + '">👎 ' + esc(m) + '</button>'; }).join('') + '</div>';
			h += '</div>';
		}
		return h + '</div>';
	};
})();
