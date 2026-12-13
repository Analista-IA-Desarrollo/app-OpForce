/*
 * INDEGA nativo · piezas de las apps de piso del supervisor y del patinador (port de campo-ui.tsx):
 * marco con barra superior y pestañas abajo, hoja que sube desde abajo, barras, cifras y anillo.
 * Botones grandes (≥ 44 px) para usar caminando y con guantes.
 */
(function () {
	'use strict';
	var IDG = window.IDG, esc = IDG.esc;
	var K = (IDG.K = {
		C: {
			green: '#16A34A', greenSoft: 'color-mix(in srgb,#16A34A 14%,var(--panel))', red: '#DC2626', redSoft: 'color-mix(in srgb,#DC2626 12%,var(--panel))',
			amber: '#D97706', amberSoft: 'color-mix(in srgb,#D97706 14%,var(--panel))', violet: '#7C3AED',
		},
	});

	K.fmtMin = function (min) {
		if (min === null || min === undefined || !isFinite(min)) return '—';
		if (min < 1) return '<1 min';
		if (min < 60) return Math.round(min) + ' min';
		return Math.floor(min / 60) + ' h ' + Math.round(min % 60) + ' min';
	};
	K.fmtEta = function (min) { return min === null ? 'sin gente' : min === 0 ? 'al día' : '≈ ' + K.fmtMin(min); };
	K.fmtHace = function (ts, now) { return ts ? 'hace ' + K.fmtMin((now - ts) / 60000) : '—'; };

	/** Barra superior + contenido + pestañas abajo. tabs: [{id,label,icon,badge}] */
	K.shell = function (o) {
		var oscuro = document.getElementById('idg').classList.contains('dark');
		return '<div style="min-height:100dvh;background:var(--bg);color:var(--tx);display:flex;flex-direction:column">' +
			'<header style="position:sticky;top:0;z-index:30;background:var(--panel);border-bottom:1px solid var(--line);padding:10px 14px;display:flex;align-items:center;gap:10px">' +
			'<div style="width:36px;height:36px;border-radius:10px;background:' + esc(o.color || 'var(--accent)') + ';color:#fff;display:grid;place-items:center;font-weight:700;flex:none">' + esc((o.nombre || '?')[0]) + '</div>' +
			'<div style="min-width:0;flex:1"><div style="font-weight:700;font-size:15px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">' + esc(o.nombre) + '</div><div style="font-size:11.5px;color:var(--mut)">' + esc(o.rol) + (o.empresa ? ' · ' + esc(o.empresa) : '') + '</div></div>' +
			(o.extra || '') + '<button class="iconbtn" data-k="tema" aria-label="Cambiar tema">' + (oscuro ? IDG.I.sun : IDG.I.moon) + '</button><button class="iconbtn" data-k="salir" aria-label="Salir">' + IDG.I.logout + '</button></header>' +
			'<main style="flex:1;padding:14px 14px 96px;max-width:980px;width:100%;margin:0 auto">' + o.cuerpo + '</main>' +
			(o.tabs && o.tabs.length ? '<nav style="position:fixed;bottom:0;left:0;right:0;z-index:30;background:var(--panel);border-top:1px solid var(--line);display:grid;grid-template-columns:repeat(' + o.tabs.length + ',1fr);padding-bottom:env(safe-area-inset-bottom)">' +
				o.tabs.map(function (t) {
					var on = t.id === o.tab;
					return '<button data-tab="' + t.id + '" style="border:0;background:transparent;color:' + (on ? 'var(--accent)' : 'var(--mut)') + ';padding:9px 4px 10px;display:flex;flex-direction:column;align-items:center;gap:3px;font:inherit;font-size:11px;font-weight:' + (on ? 700 : 500) + ';cursor:pointer;position:relative;min-height:56px"><span style="display:grid;place-items:center;height:22px">' + t.icon + '</span>' + esc(t.label) +
						(t.badge ? '<span style="position:absolute;top:5px;left:calc(50% + 8px);min-width:18px;height:18px;border-radius:9px;background:' + K.C.red + ';color:#fff;font-size:10.5px;font-weight:700;display:grid;place-items:center;padding:0 5px">' + (t.badge > 99 ? '99+' : t.badge) + '</span>' : '') + '</button>';
				}).join('') + '</nav>' : '') + '</div>';
	};

	/** Hoja inferior. Cerrar: clic fuera o en [data-k=cerrar-hoja]. */
	K.sheet = function (titulo, sub, cuerpo) {
		return '<div data-k="fondo-hoja" style="position:fixed;inset:0;background:rgba(5,10,20,.5);z-index:50;display:flex;align-items:flex-end;justify-content:center">' +
			'<div role="dialog" style="background:var(--panel);width:100%;max-width:640px;max-height:88dvh;border-radius:18px 18px 0 0;display:flex;flex-direction:column;box-shadow:var(--shadow-lg);padding-bottom:env(safe-area-inset-bottom)">' +
			'<div style="padding:8px 0 0;display:grid;place-items:center"><span style="width:40px;height:4px;border-radius:2px;background:var(--line2)"></span></div>' +
			'<div style="display:flex;align-items:flex-start;gap:10px;padding:10px 16px 12px;border-bottom:1px solid var(--line)"><div style="flex:1;min-width:0"><div style="font-weight:700;font-size:16px">' + esc(titulo) + '</div>' + (sub ? '<div style="font-size:12px;color:var(--mut);margin-top:2px">' + esc(sub) + '</div>' : '') + '</div><button class="iconbtn" data-k="cerrar-hoja" aria-label="Cerrar">✕</button></div>' +
			'<div style="overflow-y:auto;padding:16px" data-scroll-hoja>' + cuerpo + '</div></div></div>';
	};
	K.bar = function (v, color, h) { return '<div style="height:' + (h || 6) + 'px;background:var(--line);border-radius:99px;overflow:hidden"><div style="width:' + Math.round(Math.max(0, Math.min(1, v)) * 100) + '%;height:100%;background:' + (color || 'var(--accent)') + ';border-radius:99px;transition:width .4s"></div></div>'; };
	K.stat = function (label, valor, color, accion) {
		return '<button ' + (accion ? 'data-k="' + accion + '"' : 'disabled') + ' style="text-align:left;background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:10px 12px;font:inherit;color:inherit;cursor:' + (accion ? 'pointer' : 'default') + ';box-shadow:var(--shadow);' + (color ? 'border-top:3px solid ' + color : '') + '"><div style="font-size:11px;color:var(--mut)">' + esc(label) + '</div><div class="mono" style="font-size:22px;font-weight:700;margin-top:2px">' + valor + '</div></button>';
	};
	K.titulo = function (t, derecha) { return '<div style="display:flex;align-items:center;justify-content:space-between;margin:18px 2px 8px"><div style="font-size:11.5px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--faint)">' + t + '</div>' + (derecha || '') + '</div>'; };
	K.vacio = function (icono, titulo, sub) { return '<div style="text-align:center;padding:36px 16px;color:var(--mut)"><div style="font-size:34px">' + icono + '</div><div style="font-weight:600;color:var(--tx);margin-top:6px">' + esc(titulo) + '</div>' + (sub ? '<div style="font-size:12.5px;margin-top:4px">' + esc(sub) + '</div>' : '') + '</div>'; };
	/** Anillo de avance (RitmoAnillo). */
	K.anillo = function (pct, size, stroke, color, sub, centro) {
		var r = (size - stroke) / 2, c = 2 * Math.PI * r, p = Math.max(0, Math.min(1, pct || 0));
		return '<div style="position:relative;width:' + size + 'px;height:' + size + 'px;flex:none"><svg width="' + size + '" height="' + size + '" style="transform:rotate(-90deg)"><circle cx="' + size / 2 + '" cy="' + size / 2 + '" r="' + r + '" fill="none" stroke="var(--line)" stroke-width="' + stroke + '"/>' +
			'<circle cx="' + size / 2 + '" cy="' + size / 2 + '" r="' + r + '" fill="none" stroke="' + (color || 'var(--accent)') + '" stroke-width="' + stroke + '" stroke-linecap="round" stroke-dasharray="' + (p * c) + ' ' + c + '"/></svg>' +
			'<div style="position:absolute;inset:0;display:grid;place-items:center;text-align:center">' + (centro || '<div><b class="mono" style="font-size:' + Math.round(size / 4.5) + 'px">' + Math.round(p * 100) + '%</b>' + (sub ? '<div style="font-size:10.5px;color:var(--mut)">' + esc(sub) + '</div>' : '') + '</div>') + '</div></div>';
	};
	K.chip = function (t, estilo) { return '<span class="sup-chip" style="' + (estilo || '') + '">' + t + '</span>'; };
	K.estilos = '<style>' +
		'.sup-grid{display:grid;gap:12px;grid-template-columns:1fr}@media (min-width:860px){.sup-grid{grid-template-columns:1fr 1fr}.sup-span{grid-column:1/-1}}' +
		'.sup-card,html .trazo .sup-card{background:var(--panel);border:1px solid var(--line);border-radius:16px;padding:14px;box-shadow:var(--shadow);min-width:0}' +
		'.sup-hero{display:flex;gap:16px;align-items:center;background:linear-gradient(135deg,var(--panel) 0 55%,color-mix(in srgb,var(--accent) 9%,var(--panel)))}' +
		'.sup-h,html .trazo .sup-h{font-weight:800;font-size:14.5px;margin-bottom:10px;display:flex;gap:8px;align-items:baseline;flex-wrap:wrap}.sup-h span{font-weight:500;font-size:11.5px;color:var(--faint)}' +
		'.sup-chip,html .trazo .sup-chip{display:inline-flex;align-items:center;gap:5px;font-size:12px;font-weight:700;padding:4px 9px;border-radius:99px;background:var(--panel2);border:1px solid var(--line);color:var(--tx)}' +
		'.sup-kpis{display:grid;gap:10px;grid-template-columns:repeat(auto-fill,minmax(140px,1fr))}.sup-fams,.sup-team{display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(310px,1fr))}' +
		'.sup-input,html .trazo .sup-input{width:100%;padding:11px 12px;border-radius:10px;border:1px solid var(--line2);background:var(--bg);color:var(--tx);font:inherit;font-size:14px}' +
		'</style>';

	/** Eventos comunes: tema, salir, cerrar hoja. `cerrarHoja` lo llama la app. */
	K.eventos = function (raiz, cerrarHoja, pintar) {
		raiz.addEventListener('click', function (ev) {
			var t = ev.target, el = t.closest('[data-k]');
			if (!el) return;
			var k = el.dataset.k;
			if (k === 'fondo-hoja' && t !== el) return;
			if (k === 'fondo-hoja' || k === 'cerrar-hoja') { ev.stopPropagation(); cerrarHoja(); }
			else if (k === 'tema') { window.IDG_TEMA(); pintar(); }
			else if (k === 'salir') IDG.confirmar('¿Salir de la app?', '', 'Salir').then(function (ok) { if (ok) document.getElementById('salir').submit(); });
		}, true);
	};
})();
