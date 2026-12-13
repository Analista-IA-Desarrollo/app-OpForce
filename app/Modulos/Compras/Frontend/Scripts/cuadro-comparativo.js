/**
 * EcoGestion · Compras · Cuadro comparativo de cotizaciones.
 * Filas = ítems sin orden; columnas = proveedores. Se elige a quién comprar
 * cada ítem (o se reparten unidades) y se crean las órdenes de una vez.
 * Se guarda solo como borrador mientras se edita.
 */
(function () {
	'use strict';
	var root = document.getElementById('cpCuadro');
	if (!root) return;
	var items = JSON.parse(root.dataset.items || '[]');
	var sugeridos = JSON.parse(root.dataset.sugeridos || '[]');
	var guardado = JSON.parse(root.dataset.cuadro || 'null');
	var provs = JSON.parse(root.dataset.proveedores || '[]');
	var cuentas = JSON.parse(root.dataset.cuentas || '[]'); // [{n, nombre}] del catálogo y de ítems anteriores
	var table = root.querySelector('[data-matrix]'), summary = root.querySelector('[data-summary]'), savedEl = root.querySelector('[data-saved]');
	var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content;
	var money = function (v) { return '$' + new Intl.NumberFormat('es-CO', { maximumFractionDigits: 0 }).format(Math.round(v || 0)); };
	var esc = function (s) { return (s == null ? '' : String(s)).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var low = function (s) { return (s || '').trim().toLowerCase(); };
	var uid = function () { return 'c' + Math.random().toString(36).slice(2, 8); };

	// Nombres conocidos (catálogo de precios + proveedores de la plataforma)
	var catalogNames = {};
	items.forEach(function (it) { Object.keys(it.catalogo || {}).forEach(function (n) { catalogNames[n] = 1; }); });
	var dl = root.querySelector('#cpProvList');
	dl.innerHTML = Object.keys(catalogNames).concat(provs.map(function (p) { return p.nombre; })).filter(function (v, i, a) { return v && a.indexOf(v) === i; })
		.map(function (n) { return '<option value="' + esc(n) + '">'; }).join('');

	// Cuenta de mayor: sugerencias «número · nombre»; también se puede escribir solo el número
	var dlc = root.querySelector('#cpCuentaList');
	if (dlc) dlc.innerHTML = cuentas.map(function (c) { return '<option value="' + esc(c.n + (c.nombre ? ' · ' + c.nombre : '')) + '">'; }).join('');
	function leerCuenta(txt) {
		txt = (txt || '').trim(); if (!txt) return null;
		var num = (txt.match(/^[0-9]+/) || [''])[0];
		if (!num) return { n: '', nombre: txt, mala: true };
		var c = cuentas.find(function (x) { return x.n === num; });
		var resto = txt.slice(num.length).replace(/^[\s·\-–]+/, '').trim();
		return { n: num, nombre: resto || (c ? c.nombre : '') };
	}
	var textoCuenta = function (c) { return c && c.n ? c.n + (c.nombre ? ' · ' + c.nombre : '') : ''; };

	var st = guardado && guardado.cols ? guardado : null;
	if (!st) {
		st = { cols: [], precios: {}, reparto: {}, dividir: {}, principal: {} };
		var base = sugeridos.length ? sugeridos : ['', '', ''];
		base.forEach(function (n) { st.cols.push({ id: uid(), nombre: n, nit: '', prov_id: null }); });
		while (st.cols.length < 3) st.cols.push({ id: uid(), nombre: '', nit: '', prov_id: null });
		st.cols.forEach(fillFromCatalog);
	}
	st.principal = st.principal || {};
	st.cuentas = st.cuentas || {};
	items.forEach(function (it) { if (!(st.cuentas[it.id] && st.cuentas[it.id].n) && it.cuenta) st.cuentas[it.id] = { n: it.cuenta, nombre: it.cuenta_nombre || '' }; });
	items.forEach(function (it) { st.precios[it.id] = st.precios[it.id] || {}; st.reparto[it.id] = st.reparto[it.id] || {}; });

	function catalogPrice(it, nombre) {
		var n = low(nombre); if (!n) return null;
		var keys = Object.keys(it.catalogo || {});
		for (var i = 0; i < keys.length; i++) if (low(keys[i]) === n) return it.catalogo[keys[i]];
		return null;
	}
	function fillFromCatalog(col) {
		items.forEach(function (it) {
			st.precios[it.id] = st.precios[it.id] || {};
			if (!(st.precios[it.id][col.id] > 0)) { var p = catalogPrice(it, col.nombre); if (p) st.precios[it.id][col.id] = p; }
		});
		var pv = provs.find(function (p) { return low(p.nombre) === low(col.nombre); });
		if (pv) { col.prov_id = pv.id; if (!col.nit) col.nit = pv.nit; }
	}
	/*
	 * Reparto automático al «Dividir» (igual que repartirEdicion en Sistemas-Compras): el analista cambia las
	 * unidades de UN proveedor y el resto se ajusta para no pasarse de lo pedido.
	 *  - Si sube, la diferencia se descuenta primero del proveedor principal (el que tenía más al activar
	 *    «Dividir») y luego de los demás, del que más tiene al que menos.
	 *  - Si baja y el ítem estaba completo, lo liberado vuelve al principal; si estaba incompleto, no se mueve nada.
	 *  - Nunca pasa del total ni baja de cero. Devuelve solo proveedores con unidades > 0.
	 */
	var EPS = 1e-6, red = function (n) { return Math.round(n * 1e6) / 1e6; };
	function repartir(total, actual, col, nueva, principal, validos) {
		var tope = isFinite(total) && total > 0 ? red(total) : 0;
		var pedida = isFinite(nueva) ? Math.min(Math.max(red(nueva), 0), tope) : 0;
		var permitido = function (id) { return id !== col && (!validos || validos.indexOf(id) >= 0); };
		var otros = {};
		Object.keys(actual || {}).forEach(function (id) { var n = red(parseFloat(actual[id]) || 0); if (permitido(id) && n > EPS) otros[id] = n; });
		var previa = red(Math.max(parseFloat((actual || {})[col]) || 0, 0));
		var sumaOtros = function () { return red(Object.keys(otros).reduce(function (a, k) { return a + otros[k]; }, 0)); };
		var estabaCompleto = Math.abs(previa + sumaOtros() - tope) < EPS;
		var receptor = principal && permitido(principal) ? principal : null;
		var mayorOtro = function () { return Object.keys(otros).sort(function (a, b) { return otros[b] - otros[a] || a.localeCompare(b); })[0]; };
		var exceso = red(sumaOtros() + pedida - tope);
		while (exceso > EPS) {
			var id = receptor && otros[receptor] > EPS ? receptor : mayorOtro();
			if (!id) break;
			var quitar = Math.min(otros[id], exceso);
			otros[id] = red(otros[id] - quitar);
			if (otros[id] <= EPS) delete otros[id];
			exceso = red(exceso - quitar);
		}
		var libre = red(tope - sumaOtros() - pedida);
		if (estabaCompleto && libre > EPS) { var r = receptor || mayorOtro(); if (r) otros[r] = red((otros[r] || 0) + libre); }
		if (pedida > EPS) otros[col] = pedida;
		return otros;
	}
	if (root.dataset.pruebaReparto !== undefined) window.__cpRepartir = repartir; // para las pruebas

	function price(it, col) { var v = parseFloat((st.precios[it.id] || {})[col.id]); return v > 0 ? v : 0; }
	function assigned(it) { var r = st.reparto[it.id] || {}, s = 0; Object.keys(r).forEach(function (k) { s += parseFloat(r[k]) || 0; }); return s; }

	function nombreCol(id) { var c = st.cols.find(function (x) { return x.id === id; }); return c ? (c.nombre || '').trim() : ''; }

	function render() {
		var h = '<thead><tr><th class="cp-mx__prod">Producto</th><th class="cp-mx__cant">Cant.</th>';
		st.cols.forEach(function (c, ci) {
			h += '<th class="cp-mx__col" data-col="' + esc(c.id) + '" style="--i:' + ci + '"><div class="cp-mx__colhead">' +
				'<input type="text" list="cpProvList" class="form-control input-sm" placeholder="Proveedor ' + (ci + 1) + '" value="' + esc(c.nombre) + '" data-name>' +
				'<input type="text" class="form-control input-sm cp-mx__nit" placeholder="NIT" value="' + esc(c.nit) + '" data-nit>' +
				'<button type="button" class="cp-mx__rm" title="Quitar proveedor" data-rm><i class="fas fa-xmark"></i></button></div></th>';
		});
		h += '</tr></thead><tbody>';
		items.forEach(function (it) {
			var div = !!st.dividir[it.id];
			h += '<tr data-item="' + it.id + '"><td class="cp-mx__prod"><strong>' + esc(it.desc) + '</strong><small>' + esc(it.codigo) + '</small>' +
				'<label class="cp-mx__cuenta"><i class="fas fa-book"></i><input type="text" list="cpCuentaList" data-cuenta placeholder="Cuenta de mayor (SAP)" value="' + esc(textoCuenta(st.cuentas[it.id])) + '" title="Cuenta contable de este ítem: va a la orden y a SAP"></label>' +
				'<label class="cp-mx__split"><input type="checkbox" data-split ' + (div ? 'checked' : '') + '> Dividir</label>' +
				(div ? '<small class="cp-mx__hint">Cambia las unidades de uno y los demás se ajustan solos' + (nombreCol(st.principal[it.id]) ? ' (se descuenta de ' + esc(nombreCol(st.principal[it.id])) + ')' : '') + '.</small>' : '') + '</td><td class="cp-mx__cant">' + it.cant + '</td>';
			st.cols.forEach(function (c) {
				var p = (st.precios[it.id] || {})[c.id] || '', u = (st.reparto[it.id] || {})[c.id] || '';
				h += '<td class="cp-mx__cell" data-col="' + esc(c.id) + '"><div class="cp-mx__in"><span>$</span><input type="number" min="0" step="0.01" value="' + esc(p) + '" data-price placeholder="—">' +
					(div ? '' : '<button type="button" class="cp-mx__pick" data-pick title="Comprar este ítem a este proveedor"><i class="fas fa-check"></i></button>') + '</div>' +
					(div ? '<input type="number" min="0" step="1" class="cp-mx__units" value="' + esc(u) + '" data-units placeholder="unid.">' : '') +
					'<em class="cp-mx__diff"></em></td>';
			});
			h += '</tr>';
		});
		h += '</tbody><tfoot><tr class="cp-mx__tot"><td colspan="2">Total si se compra todo</td>' + st.cols.map(function (c) { return '<td data-col="' + esc(c.id) + '"><strong data-total></strong><small data-cover></small><button type="button" class="cp-mx__all" data-all>Todo con este</button></td>'; }).join('') + '</tr>' +
			'<tr class="cp-mx__sel"><td colspan="2">Selección</td>' + st.cols.map(function (c) { return '<td data-col="' + esc(c.id) + '"><strong data-sel></strong></td>'; }).join('') + '</tr></tfoot>';
		table.innerHTML = h;
		refresh();
	}

	function refresh() {
		var bestComb = 0, selTotal = 0, colTot = {}, colCover = {}, colSel = {};
		st.cols.forEach(function (c) { colTot[c.id] = 0; colCover[c.id] = 0; colSel[c.id] = 0; });
		items.forEach(function (it) {
			var row = table.querySelector('tr[data-item="' + it.id + '"]'); if (!row) return;
			var ps = st.cols.map(function (c) { return price(it, c); }).filter(function (v) { return v > 0; });
			var best = ps.length ? Math.min.apply(null, ps) : 0;
			bestComb += best * it.cant;
			st.cols.forEach(function (c) {
				var cell = row.querySelector('td[data-col="' + c.id + '"]'), p = price(it, c), u = parseFloat((st.reparto[it.id] || {})[c.id]) || 0;
				cell.classList.toggle('is-best', p > 0 && p === best && ps.length > 1);
				cell.classList.toggle('is-sel', u > 0);
				cell.classList.toggle('is-empty', !(p > 0));
				var diff = cell.querySelector('.cp-mx__diff');
				diff.textContent = p > 0 && best > 0 && p > best ? '+' + Math.round((p - best) / best * 100) + '% · +' + money((p - best) * it.cant) : '';
				if (p > 0) { colTot[c.id] += p * it.cant; colCover[c.id]++; }
				colSel[c.id] += u * p; selTotal += u * p;
			});
			var asg = assigned(it), cta = st.cuentas[it.id];
			row.classList.toggle('sin-cuenta', asg > 0 && !(cta && cta.n));
			row.classList.toggle('is-over', asg - it.cant > 0.0001);
			row.classList.toggle('is-done', Math.abs(asg - it.cant) < 0.0001);
		});
		var full = st.cols.filter(function (c) { return colCover[c.id] === items.length; });
		var bestGen = full.sort(function (a, b) { return colTot[a.id] - colTot[b.id]; })[0];
		st.cols.forEach(function (c) {
			var td = table.querySelector('.cp-mx__tot td[data-col="' + c.id + '"]');
			td.querySelector('[data-total]').textContent = colTot[c.id] ? money(colTot[c.id]) : '—';
			td.querySelector('[data-cover]').textContent = colCover[c.id] + '/' + items.length + ' ítems' + (colCover[c.id] === items.length && colTot[c.id] > bestComb + 1 ? ' · +' + money(colTot[c.id] - bestComb) : '');
			td.classList.toggle('is-bestgen', !!bestGen && bestGen.id === c.id);
			table.querySelector('.cp-mx__sel td[data-col="' + c.id + '"] [data-sel]').textContent = colSel[c.id] ? money(colSel[c.id]) : '';
		});
		var asignados = items.filter(function (it) { return assigned(it) > 0; }).length;
		var sinCuenta = items.filter(function (it) { return assigned(it) > 0 && !(st.cuentas[it.id] && st.cuentas[it.id].n); }).length;
		summary.innerHTML =
			'<div><small>Mejor combinación</small><strong>' + money(bestComb) + '</strong></div>' +
			(bestGen ? '<div><small>Mejor proveedor único</small><strong>' + esc(bestGen.nombre || 'Proveedor') + '</strong><em>' + money(colTot[bestGen.id]) + '</em></div>' : '') +
			'<div class="is-sel"><small>Tu selección · ' + asignados + '/' + items.length + ' ítems</small><strong>' + money(selTotal) + '</strong>' + (selTotal && bestComb && asignados === items.length && selTotal > bestComb + 1 ? '<em>+' + money(selTotal - bestComb) + ' vs. la combinación más barata</em>' : '') + '</div>' +
			(sinCuenta ? '<div class="cp-mx__aviso"><i class="fas fa-triangle-exclamation"></i> ' + sinCuenta + (sinCuenta === 1 ? ' ítem elegido no tiene' : ' ítems elegidos no tienen') + ' cuenta de mayor. Puedes crear la orden igual, pero SAP la exige: escríbela en el ítem.</div>' : '');
	}

	var saveT;
	function save() {
		clearTimeout(saveT);
		savedEl.textContent = 'Guardando…';
		saveT = setTimeout(function () {
			fetch(root.dataset.save, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ datos: st }) })
				.then(function (r) { return r.json(); }).then(function (j) { savedEl.innerHTML = '<i class="fas fa-cloud"></i> Borrador guardado ' + (j.guardado || ''); })
				.catch(function () { savedEl.textContent = 'Sin guardar'; });
		}, 900);
	}

	table.addEventListener('input', function (e) {
		var t = e.target, row = t.closest('tr[data-item]'), cell = t.closest('[data-col]');
		if (t.hasAttribute('data-price')) { st.precios[row.dataset.item][cell.dataset.col] = t.value; refresh(); save(); }
		if (t.hasAttribute('data-units')) {
			var iid = row.dataset.item, itu = items.find(function (x) { return String(x.id) === String(iid); });
			if (t.value === '') { delete st.reparto[iid][cell.dataset.col]; refresh(); save(); return; }
			st.reparto[iid] = repartir(itu.cant, st.reparto[iid], cell.dataset.col, parseFloat(t.value), st.principal[iid], st.cols.map(function (c) { return c.id; }));
			row.querySelectorAll('[data-units]').forEach(function (inp) {
				var cc = inp.closest('[data-col]').dataset.col, v = st.reparto[iid][cc];
				if (inp !== t) inp.value = v ? v : '';
				else if (parseFloat(t.value) !== (v || 0)) t.value = v ? v : 0; // se pasó del total: se corrige
			});
			refresh(); save();
		}
		if (t.hasAttribute('data-nit')) { var c = st.cols.find(function (x) { return x.id === cell.dataset.col; }); c.nit = t.value; save(); }
	});
	table.addEventListener('change', function (e) {
		var t = e.target;
		if (t.hasAttribute('data-cuenta')) {
			var idc = t.closest('tr').dataset.item, c4 = leerCuenta(t.value);
			if (c4 && c4.mala) { t.setCustomValidity('Empieza por el número de la cuenta'); t.reportValidity(); return; }
			t.setCustomValidity('');
			if (c4) { st.cuentas[idc] = c4; t.value = textoCuenta(c4); } else delete st.cuentas[idc];
			refresh(); save();
		}
		if (t.hasAttribute('data-name')) {
			var c = st.cols.find(function (x) { return x.id === t.closest('[data-col]').dataset.col; });
			c.nombre = t.value; fillFromCatalog(c); render(); save();
		}
		if (t.hasAttribute('data-split')) {
			var id = t.closest('tr').dataset.item;
			st.dividir[id] = t.checked;
			if (t.checked) { // el principal es el que tiene más unidades ahora: de él se descuenta al repartir
				var rp = st.reparto[id] || {}, mayor = Object.keys(rp).sort(function (a, b) { return (parseFloat(rp[b]) || 0) - (parseFloat(rp[a]) || 0); })[0];
				if (mayor) st.principal[id] = mayor; else delete st.principal[id];
			}
			if (!t.checked) { // conserva el proveedor con más unidades
				var r = st.reparto[id], top = Object.keys(r).sort(function (a, b) { return (r[b] || 0) - (r[a] || 0); })[0];
				var it = items.find(function (x) { return String(x.id) === String(id); });
				st.reparto[id] = {}; if (top && r[top] > 0) st.reparto[id][top] = it.cant;
			}
			render(); save();
		}
	});
	table.addEventListener('click', function (e) {
		var b = e.target.closest('button'); if (!b) return;
		if (b.hasAttribute('data-pick')) {
			var id = b.closest('tr').dataset.item, col = b.closest('[data-col]').dataset.col, it = items.find(function (x) { return String(x.id) === String(id); });
			var on = (st.reparto[id] || {})[col] > 0;
			st.reparto[id] = {}; if (!on) st.reparto[id][col] = it.cant;
			refresh(); save();
		}
		if (b.hasAttribute('data-all')) {
			var c2 = b.closest('[data-col]').dataset.col;
			items.forEach(function (it) { if (price(it, { id: c2 }) > 0) { st.reparto[it.id] = {}; st.reparto[it.id][c2] = it.cant; st.dividir[it.id] = false; } });
			render(); save();
		}
		if (b.hasAttribute('data-rm')) {
			var c3 = b.closest('[data-col]').dataset.col;
			st.cols = st.cols.filter(function (x) { return x.id !== c3; });
			items.forEach(function (it) { delete st.precios[it.id][c3]; delete st.reparto[it.id][c3]; });
			render(); save();
		}
	});
	root.querySelector('[data-act="add"]').addEventListener('click', function () { st.cols.push({ id: uid(), nombre: '', nit: '', prov_id: null }); render(); save(); table.querySelector('th:last-child input').focus(); });
	root.querySelector('[data-act="clear"]').addEventListener('click', function () { items.forEach(function (it) { st.reparto[it.id] = {}; st.dividir[it.id] = false; }); render(); save(); });
	root.querySelector('[data-act="best"]').addEventListener('click', function () {
		items.forEach(function (it) {
			var best = null, bp = Infinity;
			st.cols.forEach(function (c) { var p = price(it, c); if (p > 0 && p < bp) { bp = p; best = c.id; } });
			st.reparto[it.id] = {}; st.dividir[it.id] = false; if (best) st.reparto[it.id][best] = it.cant;
		});
		render(); save();
	});
	root.querySelector('[data-act="crear"]').addEventListener('click', function () {
		var grupos = [], err = null, names = {};
		st.cols.forEach(function (c) {
			var lineas = [];
			items.forEach(function (it) {
				var u = parseFloat((st.reparto[it.id] || {})[c.id]) || 0;
				if (u > 0) { var p = price(it, c); if (!(p > 0)) err = 'Falta el precio de «' + it.desc + '» con ' + (c.nombre || 'un proveedor') + '.'; var ct = st.cuentas[it.id] || {}; lineas.push({ item: it.id, cantidad: u, precio: p, cuenta: ct.n || null, cuenta_nombre: ct.nombre || null }); }
			});
			if (lineas.length) {
				if (!low(c.nombre)) err = 'Escribe el nombre de cada proveedor elegido.';
				if (names[low(c.nombre)]) err = 'El proveedor «' + c.nombre + '» aparece dos veces.';
				names[low(c.nombre)] = 1;
				grupos.push({ proveedor: c.nombre.trim(), nit: c.nit, prov_id: c.prov_id, lineas: lineas });
			}
		});
		items.forEach(function (it) { if (assigned(it) - it.cant > 0.0001) err = 'En «' + it.desc + '» repartiste más unidades de las pedidas.'; });
		if (!grupos.length) err = err || 'Elige a qué proveedor comprar al menos un ítem.';
		if (err) { window.toastr ? toastr.warning(err) : alert(err); return; }
		if (!confirm('Se crearán ' + grupos.length + ' órdenes de compra: ' + grupos.map(function (g) { return g.proveedor; }).join(', ') + '. ¿Continuar?')) return;
		var btn = this; btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creando…';
		fetch(root.dataset.crear, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify({ grupos: grupos, observaciones: root.querySelector('[data-obs]').value }) })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
			.then(function (x) {
				if (!x.ok) { var m = x.j.message || 'No se pudieron crear las órdenes.'; if (x.j.errors) m = Object.values(x.j.errors)[0][0]; throw new Error(m); }
				if (window.toastr) toastr.success(x.j.mensaje);
				setTimeout(function () { location.href = x.j.url; }, 600);
			})
			.catch(function (e) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-file-circle-plus"></i> Crear órdenes'; window.toastr ? toastr.error(e.message) : alert(e.message); });
	});
	render();
})();
