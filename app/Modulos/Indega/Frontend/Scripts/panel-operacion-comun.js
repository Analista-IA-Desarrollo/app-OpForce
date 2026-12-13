/*
 * INDEGA nativo · piezas comunes de las pantallas del día completo en el panel (Planeación, Muelles y patio,
 * Despacho, Bloqueos, Devoluciones y envases, Equipos, Facturación). Cada pantalla pide su JSON, lo pinta
 * con estas piezas y vuelve a pedirlo cuando llega un cambio en vivo (Reverb) o tras cada acción.
 * Usa las clases del diseño de Indega (panel, tbl, btn, field, alert, kpi, pill).
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, esc = IDG.esc, base = P.cfg.rutas.base;

	var Op = (IDG.Op = {
		datos: null,
		ui: { tab: null },
		_pintar: null,
		_ruta: null,
		_acciones: {},
		/** Arranca la pantalla: ruta JSON (relativa a clientes/indega/n) y función que devuelve el HTML. */
		iniciar: function (ruta, pintar, acciones) {
			Op._ruta = ruta; Op._pintar = pintar; Op._acciones = acciones || {};
			// panel.js ya escucha los cambios de la bodega (Reverb + refresco periódico): con cada estado nuevo se recarga esta pantalla.
			P.pintar(function () { Op.recargar(); });
		},
		recargar: function () {
			var r = typeof Op._ruta === 'function' ? Op._ruta() : Op._ruta;
			return IDG.api(base + '/' + r).then(function (d) { Op.datos = d; Op.pintar(); return d; })
				.catch(function (e) { P.vista.innerHTML = '<div class="panel"><div class="alert warn">' + esc(e.message) + '</div></div>'; });
		},
		pintar: function () {
			if (!Op.datos) return;
			// Lo que se está escribiendo no se pierde al repintar (llega un cambio en vivo mientras se llena un formulario).
			var vals = {};
			IDG.$$('[data-keep]', P.vista).forEach(function (x) { vals[x.dataset.keep] = x.type === 'checkbox' ? x.checked : x.value; });
			P.vista.innerHTML = Op.estilos + Op._pintar(Op.datos);
			Object.keys(vals).forEach(function (k) { var x = IDG.$('[data-keep="' + k + '"]', P.vista); if (x) { if (x.type === 'checkbox') x.checked = vals[k]; else x.value = vals[k]; } });
			// Las marcas de lo que vino solo sobreviven al repintado mientras el valor siga igual.
			Object.keys(Op._auto).forEach(function (fk) {
				var form = IDG.$('form[data-op-form="' + fk.split('|')[0] + '"]', P.vista), x = form ? form.querySelector('[name="' + fk.split('|')[1] + '"]') : null, a = Op._auto[fk];
				if (!x || x.value !== a[0]) { delete Op._auto[fk]; return; }
				var o = {}; o[x.name] = a; x.value = ''; Op.autollenar(form, o);
			});
			IDG.$$('[data-auto]', P.vista).forEach(function (x) { var c = x.closest('.field') && x.closest('.field').querySelector('.op-de'); if (c) c.classList.toggle('editado', x.value !== x.dataset.auto); });
			// Lo que vive aparte del HTML (p. ej. el camión en 3D) se vuelve a enganchar después de cada repintado.
			if (Op.despues) Op.despues(Op.datos);
		},
		/** Función opcional que corre después de cada repintado. */
		despues: null,
		_auto: {},
		/** POST/PUT/DELETE a clientes/indega/n/…; avisa y recarga. */
		accion: function (ruta, datos, metodo) {
			Op._enCurso++;
			return IDG.api(base + '/' + ruta, datos || {}, metodo || 'POST').then(function (r) {
				Op._enCurso--;
				if (r && r.mensaje) IDG.toast(r.mensaje, 'ok');
				Op.recargar();
				return r;
			}).catch(function (e) { Op._enCurso--; IDG.toast(e.message, 'error'); throw e; });
		},
		_enCurso: 0,

		// ─── Piezas ──────────────────────────────────────────────────────
		cabeza: function (titulo, sub, derecha) {
			return '<div class="viewhead" style="margin-top:0"><h1>' + esc(titulo) + '</h1><span class="who">' + esc(sub || '') + '</span><span style="margin-left:auto;display:flex;gap:8px;flex-wrap:wrap">' + (derecha || '') + '</span></div>';
		},
		tabs: function (lista) {
			if (!Op.ui.tab) Op.ui.tab = lista[0][0];
			return '<div class="op-tabs">' + lista.map(function (t) {
				var on = t[0] === Op.ui.tab;
				return '<button type="button" class="op-tab' + (on ? ' on' : '') + '" data-op-tab="' + t[0] + '">' + esc(t[1]) + (t[2] ? ' <span class="op-badge">' + t[2] + '</span>' : '') + '</button>';
			}).join('') + '</div>';
		},
		kpis: function (lista) {
			return '<div class="op-kpis">' + lista.map(function (k) {
				return '<div class="kpi"' + (k[2] ? ' style="border-top:3px solid ' + k[2] + '"' : '') + '><div class="lab">' + esc(k[0]) + '</div><div class="val">' + (k[1] === null || k[1] === undefined ? '—' : k[1]) + (k[3] ? '<span class="u">' + esc(k[3]) + '</span>' : '') + '</div></div>';
			}).join('') + '</div>';
		},
		/** Tabla: cols [[título, alinear?]], filas [[celda html,…]] (ya escapadas). */
		tabla: function (cols, filas, vacio) {
			return '<div style="overflow-x:auto"><table class="tbl"><thead><tr>' + cols.map(function (c) { return '<th' + (c[1] ? ' style="text-align:' + c[1] + '"' : '') + '>' + esc(c[0]) + '</th>'; }).join('') + '</tr></thead><tbody>' +
				(filas.length ? filas.map(function (f) {
					// Una fila puede traer f.detalle (HTML): se pinta justo debajo, a todo el ancho (filas que se despliegan).
					return '<tr' + (f.detalle ? ' class="op-abierta"' : '') + '>' + f.map(function (x, i) { return '<td' + (cols[i] && cols[i][1] ? ' style="text-align:' + cols[i][1] + '"' : '') + '>' + (x === null || x === undefined ? '—' : x) + '</td>'; }).join('') + '</tr>' +
						(f.detalle ? '<tr class="op-detalle"><td colspan="' + cols.length + '" style="padding:0;background:var(--panel2)">' + f.detalle + '</td></tr>' : '');
				}).join('')
					: '<tr><td colspan="' + cols.length + '" style="text-align:center;color:var(--faint);padding:22px">' + esc(vacio || 'Sin datos.') + '</td></tr>') + '</tbody></table></div>';
		},
		chip: function (txt, color) { return '<span class="pill" style="background:color-mix(in srgb,' + (color || 'var(--accent)') + ' 15%,transparent);color:' + (color || 'var(--accent)') + '">' + esc(txt) + '</span>'; },
		/** Campo de formulario. de: origen del valor que vino lleno («del marbete», «del T2»…): se marca y se puede corregir. */
		campo: function (lbl, nombre, tipo, valor, extra, de) {
			return '<div class="field" style="margin:0"><label>' + esc(lbl) + Op.de(de) + '</label><input type="' + (tipo || 'text') + '" name="' + nombre + '" data-keep="' + nombre + '" value="' + esc(valor === undefined || valor === null ? '' : valor) + '"' + (de && valor ? ' data-auto="' + esc(valor) + '"' : '') + (extra || '') + '></div>';
		},
		select: function (lbl, nombre, opciones, valor, extra, de) {
			return '<div class="field" style="margin:0"><label>' + esc(lbl) + Op.de(de) + '</label><select name="' + nombre + '" data-keep="' + nombre + '"' + (extra || '') + '>' + opciones.map(function (o) {
				var v = Array.isArray(o) ? o[0] : o, t = Array.isArray(o) ? o[1] : o;
				return '<option value="' + esc(v) + '"' + (String(v) === String(valor) ? ' selected' : '') + '>' + esc(t) + '</option>';
			}).join('') + '</select></div>';
		},
		/** Lee un formulario como objeto (los campos vacíos quedan null). */
		leer: function (form) {
			var o = {};
			IDG.$$('input,select,textarea', form).forEach(function (x) {
				if (!x.name) return;
				o[x.name] = x.type === 'checkbox' ? x.checked : (x.value === '' ? null : x.value);
			});
			return o;
		},
		/** Marca «vino solo» junto a un dato: de dónde salió (marbete, Cargue T2, cita, manifiesto, última visita). */
		de: function (origen) { return origen ? ' <span class="op-de" title="Se llenó solo: puedes corregirlo">' + esc(origen) + '</span>' : ''; },
		/**
		 * Llena un formulario ya pintado con lo que se sabe, sin pisar lo que la persona escribió: solo cambia los
		 * campos vacíos o los que se habían llenado solos. vals: {nombre: [valor, origen]}.
		 */
		autollenar: function (form, vals) {
			Object.keys(vals).forEach(function (k) {
				var x = form.querySelector('[name="' + k + '"]'), v = vals[k][0], lbl = x && x.closest('.field') ? x.closest('.field').querySelector('label') : null;
				if (!x || (x.value !== '' && x.value !== x.dataset.auto)) return;
				x.value = v === null || v === undefined ? '' : v;
				x.dataset.auto = x.value;
				var fk = (form.dataset.opForm || '') + '|' + k;
				if (x.value && vals[k][1]) Op._auto[fk] = [x.value, vals[k][1]]; else delete Op._auto[fk];
				if (!lbl) return;
				var chip = lbl.querySelector('.op-de');
				if (chip) chip.remove();
				if (x.value && vals[k][1]) lbl.insertAdjacentHTML('beforeend', Op.de(vals[k][1]));
			});
		},
		vacio: function (t, sub) { return '<div style="text-align:center;padding:30px 16px;color:var(--mut)"><div style="font-weight:600;color:var(--tx)">' + esc(t) + '</div>' + (sub ? '<div style="font-size:12.5px;margin-top:4px">' + esc(sub) + '</div>' : '') + '</div>'; },
		fecha: function (ms) { return ms ? new Date(ms).toLocaleDateString('es-CO', { day: '2-digit', month: 'short' }) + ' ' + IDG.hora(ms) : '—'; },
		dinero: function (v) { return v === null || v === undefined ? '—' : '$ ' + Math.round(v).toLocaleString('es-CO'); },
		boton: function (txt, acc, data, clase) {
			return '<button type="button" class="btn sm ' + (clase || '') + '" data-op-acc="' + acc + '"' + Object.keys(data || {}).map(function (k) { return ' data-' + k + '="' + esc(data[k]) + '"'; }).join('') + '>' + txt + '</button>';
		},
	});

	Op.estilos = '<style>' +
		'html .trazo .op-tabs{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 14px}' +
		'html .trazo .op-tab{font:inherit;font-size:13px;font-weight:600;padding:8px 14px;border-radius:10px;border:1px solid var(--line);background:var(--panel);color:var(--mut);cursor:pointer}' +
		'html .trazo .op-tab.on{border-color:var(--accent);color:var(--accent);background:color-mix(in srgb,var(--accent) 7%,var(--panel))}' +
		'html .trazo .op-badge{display:inline-grid;place-items:center;min-width:18px;height:18px;padding:0 5px;border-radius:9px;background:var(--s-inc);color:#fff;font-size:10.5px;margin-left:4px}' +
		'html .trazo .op-kpis{display:grid;gap:10px;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));margin-bottom:14px}' +
		'html .trazo .op-form{display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));align-items:end;padding:16px}' +
		'html .trazo .op-grid2{display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(380px,1fr))}' +
		'html .trazo .op-nota{font-size:12px;color:var(--faint);line-height:1.6;padding:0 16px 14px}' +
		'html .trazo .op-stack{display:grid;gap:14px}' +
		'html .trazo .op-de{display:inline-block;margin-left:6px;padding:0 6px;border-radius:6px;font-size:10.5px;font-weight:600;line-height:17px;color:var(--accent);background:color-mix(in srgb,var(--accent) 11%,transparent);vertical-align:1px;white-space:nowrap}' +
		'html .trazo .op-de.editado{color:var(--mut);background:var(--panel2);text-decoration:line-through}' +
		'html .trazo .op-ficha{display:flex;flex-wrap:wrap;gap:6px 14px;padding:0 16px 12px;font-size:12.5px;color:var(--mut)}' +
		'html .trazo .op-ficha b{color:var(--tx)}' +
		'</style>';

	// Pestañas y acciones (delegadas).
	P.raiz.addEventListener('click', function (ev) {
		var el = ev.target.closest('[data-op-tab]');
		if (el) { Op.ui.tab = el.dataset.opTab; Op.pintar(); return; }
		el = ev.target.closest('[data-op-acc]');
		if (el && Op._acciones[el.dataset.opAcc]) { ev.preventDefault(); Op._acciones[el.dataset.opAcc](el.dataset, el); }
	});
	// Cambios de un campo con data-op-cambio (p. ej. elegir el camión llena lo demás).
	P.raiz.addEventListener('change', function (ev) {
		var el = ev.target.closest('[data-op-cambio]');
		if (el && Op._acciones[el.dataset.opCambio]) Op._acciones[el.dataset.opCambio](el);
	});
	// Lo que vino solo y la persona corrige queda marcado como corregido.
	P.raiz.addEventListener('input', function (ev) {
		var x = ev.target, f = x.closest ? x.closest('.field') : null, chip = f && x.dataset && x.dataset.auto !== undefined ? f.querySelector('.op-de') : null;
		if (chip) chip.classList.toggle('editado', x.value !== x.dataset.auto);
	});
	P.raiz.addEventListener('submit', function (ev) {
		var f = ev.target.closest('form[data-op-form]');
		if (!f || !Op._acciones[f.dataset.opForm]) return;
		ev.preventDefault();
		// Doble clic o Enter + clic: mientras se guarda, el mismo formulario no se envía otra vez.
		if (Op._enCurso > 0) return;
		Op._acciones[f.dataset.opForm](Op.leer(f), f);
	});
})();
