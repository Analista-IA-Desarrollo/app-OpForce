/* =====================================================================
   Control Fluvial · oficina · Rutas y servicios
   Secuencia ordenada de zonas (arrastrar o ↑↓ en táctil), obligatoria, hora objetivo,
   línea guía dibujada sobre el agua y enlace con el selector TIFL_RUTA.
   ===================================================================== */
(function () {
	'use strict';
	var raiz = document.querySelector('[data-cfo-rutas]');
	if (!raiz || !window.CF_MAPA) return;
	var M = window.CF_MAPA, esc = CFO.esc;
	var D = CFO.datos() || { zonas: [], rutas: [] };
	var admin = raiz.dataset.admin === '1';
	var rutas = (D.rutas || []).slice();
	var zonas = (D.zonas || []).filter(function (z) { return z.estado === 'ACTIVA' || z.estado === 'PENDIENTE'; });
	var zPorId = {}; zonas.forEach(function (z) { zPorId[z.id] = z; });
	var $ = function (s, r) { return (r || raiz).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || raiz).querySelectorAll(s)); };
	var form = $('[data-cfo-ficha]'), seqEl = $('[data-cfo-seq]');
	var actual = null, dibujo = null, sucio = false;

	function tab(n) {
		$$('.cfo-tabs [data-tab]').forEach(function (b) { b.classList.toggle('is-on', b.dataset.tab === n); });
		$$('[data-panel]').forEach(function (p) { p.classList.toggle('is-on', p.dataset.panel === n); });
	}
	$$('.cfo-tabs [data-tab]').forEach(function (b) { b.addEventListener('click', function () { tab(b.dataset.tab); }); });

	function pintarMapa() {
		var lista = rutas.map(function (r) { return actual && r.id === actual.id ? actual : r; });
		if (actual && !actual.id) lista.push(actual);
		M.zonas(zonas, {});
		M.rutas(lista, { seleccion: actual ? actual.id : null });
	}
	function pintarLista() {
		$('[data-cfo-total]').textContent = rutas.length;
		var c = $('[data-cfo-lista]');
		if (!rutas.length) { c.innerHTML = '<div class="cfo-vacio"><i class="fas fa-route"></i><p>Aún no hay rutas.' + (admin ? ' Toca «Nueva ruta».' : '') + '</p></div>'; return; }
		c.innerHTML = rutas.map(function (r) {
			return '<button type="button" class="cfo-item' + (actual && actual.id === r.id ? ' is-sel' : '') + '" data-id="' + r.id + '">' +
				'<i class="cfo-punto" style="background:' + esc(r.color) + '"></i><span class="cfo-item__txt"><b>' + esc(r.nombre) + '</b><small>' +
				esc([r.codigo, r.servicio, (r.zonas || []).length + ' zonas'].filter(Boolean).join(' · ')) + '</small></span>' +
				'<span class="cfo-item__der">' + (r.activa ? '' : '<span class="cfo-estado cfo-estado--inactiva">Inactiva</span>') + '</span></button>';
		}).join('');
	}
	$('[data-cfo-lista]').addEventListener('click', function (e) {
		var b = e.target.closest('[data-id]');
		if (b) abrir(rutas.filter(function (r) { return r.id === +b.dataset.id; })[0]);
	});

	function abrir(r) {
		if (sucio && actual && !confirm('Hay cambios sin guardar. ¿Descartarlos?')) return;
		if (dibujo) { dibujo.cancelar(); dibujo = null; }
		actual = JSON.parse(JSON.stringify(r));
		actual.zonas = actual.zonas || [];
		sucio = false;
		$('[data-cfo-sin-ficha]').hidden = true; form.hidden = false;
		form.RUTA_NOMBRE.value = actual.nombre || ''; form.RUTA_CODIGO.value = actual.codigo || ''; form.RUTA_SERVICIO.value = actual.servicio || '';
		form.RUTA_COLOR.value = actual.color || '#0071b4'; form.RUTA_ACTIVA.checked = actual.activa !== false; form.RUTA_NOTA.value = actual.nota || '';
		$$('input,select,textarea', form).forEach(function (i) { i.disabled = !admin; });
		$$('[data-solo-admin],[data-cfo-guardar],[data-cfo-linea]', form).forEach(function (x) { x.hidden = !admin; });
		$('[data-cfo-eliminar]').hidden = !admin || !actual.id;
		pintarSeq(); pintarLinea(); pintarLista(); pintarMapa(); tab('ficha');
		var ll = CFMapa.aLatLngs(actual.linea);
		actual.zonas.forEach(function (p) { var z = zPorId[p.zona_id]; if (z) ll.push([z.lat, z.lng]); });
		if (ll.length) M.enfocar(ll.length > 1 ? L.latLngBounds(ll) : [[ll[0][0] - 0.01, ll[0][1] - 0.01], [ll[0][0] + 0.01, ll[0][1] + 0.01]]);
	}
	function nueva() {
		var colores = ['#0071b4', '#d9480f', '#2b8a3e', '#7048e8', '#c2255c', '#e67700', '#0c8599'];
		abrir({ id: null, nombre: '', codigo: '', servicio: '', color: colores[rutas.length % colores.length], activa: true, linea: null, zonas: [] });
		form.RUTA_NOMBRE.focus();
	}
	var bn = document.querySelector('[data-cfo-nueva-ruta]');
	if (bn) bn.addEventListener('click', nueva);

	function pintarLinea() {
		var n = actual && actual.linea ? CFMapa.aLatLngs(actual.linea).length : 0;
		$('[data-ff="linea-txt"]').textContent = n ? n + ' puntos' : 'sin dibujar';
		$('[data-cfo-linea]').textContent = n ? 'Editar' : 'Dibujar';
		$('[data-cfo-quitar-linea]').hidden = !admin || !n;
	}
	function pintarSeq() {
		$('[data-ff="seq-txt"]').textContent = actual.zonas.length ? '(' + actual.zonas.length + ')' : '';
		if (!actual.zonas.length) { seqEl.innerHTML = '<li class="cfo-ayuda" style="display:block;border-style:dashed">Sin zonas todavía.</li>'; return; }
		seqEl.innerHTML = actual.zonas.map(function (p, i) {
			var z = zPorId[p.zona_id] || { nombre: 'Zona #' + p.zona_id + ' (inactiva)' };
			return '<li draggable="' + admin + '" data-i="' + i + '">' +
				'<span class="cfo-seq__mango" aria-hidden="true">' + (admin ? '<i class="fas fa-grip-vertical"></i>' : '') + '</span>' +
				'<span class="cfo-seq__n" style="background:' + esc(actual.color) + '">' + (i + 1) + '</span>' +
				'<span class="cfo-seq__nombre"><b>' + esc(z.nombre) + '</b><span>' +
				'<label><input type="checkbox" data-obl' + (p.obligatoria !== false ? ' checked' : '') + (admin ? '' : ' disabled') + '> obligatoria</label>' +
				'<input type="time" data-hora value="' + esc(p.hora || '') + '" aria-label="Hora objetivo"' + (admin ? '' : ' disabled') + '></span></span>' +
				(admin ? '<span class="cfo-seq__btns"><button type="button" data-sube title="Subir" aria-label="Subir"><i class="fas fa-arrow-up"></i></button>' +
					'<button type="button" data-baja title="Bajar" aria-label="Bajar"><i class="fas fa-arrow-down"></i></button>' +
					'<button type="button" data-quita title="Quitar" aria-label="Quitar"><i class="fas fa-xmark"></i></button></span>' : '<span></span>') + '</li>';
		}).join('');
		var dl = document.getElementById('cfo-zonas-lista');
		if (dl) dl.innerHTML = zonas.map(function (z) { return '<option value="' + esc(z.nombre) + '">' + esc([z.local, z.vereda].filter(Boolean).join(' · ')) + '</option>'; }).join('');
	}
	function mover(i, j) {
		if (j < 0 || j >= actual.zonas.length) return;
		var x = actual.zonas.splice(i, 1)[0]; actual.zonas.splice(j, 0, x);
		sucio = true; pintarSeq(); pintarMapa();
	}
	function agregar(z) {
		if (!z || !actual || !admin) return;
		var ult = actual.zonas[actual.zonas.length - 1];
		if (ult && ult.zona_id === z.id) { CFO.aviso('«' + z.nombre + '» ya es la última de la secuencia.', 'info'); return; }
		actual.zonas.push({ zona_id: z.id, orden: actual.zonas.length + 1, obligatoria: true, hora: null });
		sucio = true; pintarSeq(); pintarMapa();
	}
	seqEl.addEventListener('click', function (e) {
		var li = e.target.closest('li[data-i]'); if (!li) return;
		var i = +li.dataset.i;
		if (e.target.closest('[data-sube]')) mover(i, i - 1);
		else if (e.target.closest('[data-baja]')) mover(i, i + 1);
		else if (e.target.closest('[data-quita]')) { actual.zonas.splice(i, 1); sucio = true; pintarSeq(); pintarMapa(); }
	});
	seqEl.addEventListener('change', function (e) {
		var li = e.target.closest('li[data-i]'); if (!li) return;
		var p = actual.zonas[+li.dataset.i];
		if (e.target.matches('[data-obl]')) p.obligatoria = e.target.checked;
		if (e.target.matches('[data-hora]')) p.hora = e.target.value || null;
		sucio = true; pintarMapa();
	});
	// Arrastrar para ordenar (HTML5; en táctil están las flechas)
	var origen = null;
	seqEl.addEventListener('dragstart', function (e) { var li = e.target.closest('li[data-i]'); if (!li) return; origen = +li.dataset.i; li.classList.add('is-arrastre'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', origen); } catch (x) {} });
	seqEl.addEventListener('dragover', function (e) { if (origen !== null) e.preventDefault(); });
	seqEl.addEventListener('drop', function (e) { e.preventDefault(); var li = e.target.closest('li[data-i]'); if (li && origen !== null) mover(origen, +li.dataset.i); origen = null; });
	seqEl.addEventListener('dragend', function () { origen = null; $$('.is-arrastre', seqEl).forEach(function (x) { x.classList.remove('is-arrastre'); }); });

	var inpAgregar = $('[data-cfo-agregar]');
	if (inpAgregar) inpAgregar.addEventListener('change', function () {
		var v = inpAgregar.value.trim().toLowerCase();
		var z = zonas.filter(function (x) { return String(x.nombre).toLowerCase() === v; })[0];
		if (z) { agregar(z); inpAgregar.value = ''; } else if (v) CFO.aviso('No encontré esa zona activa.', 'warning');
	});
	M.on('zona', function (z) { if (actual && admin && !dibujo) agregar(zPorId[z.id] || z); });
	M.on('ruta', function (r) { if (!actual || actual.id !== r.id) abrir(rutas.filter(function (x) { return x.id === r.id; })[0] || r); });

	form.RUTA_COLOR.addEventListener('input', function () { if (actual) { actual.color = form.RUTA_COLOR.value; sucio = true; pintarSeq(); pintarMapa(); } });
	form.addEventListener('input', function (e) { if (e.target.name) sucio = true; });

	$('[data-cfo-linea]').addEventListener('click', function () {
		if (!actual) return;
		if (M.baseActual() !== 'satelite') CFO.aviso('Consejo: cambia a Satélite para dibujar la línea sobre el agua.', 'info');
		dibujo = M.dibujarLinea(function (g) { dibujo = null; if (g) { actual.linea = g; sucio = true; } pintarLinea(); pintarMapa(); },
			{ inicial: actual.linea, color: actual.color });
	});
	$('[data-cfo-quitar-linea]').addEventListener('click', function () { if (actual) { actual.linea = null; sucio = true; pintarLinea(); pintarMapa(); } });
	$('[data-cfo-cancelar]').addEventListener('click', function () {
		if (sucio && !confirm('¿Descartar los cambios?')) return;
		if (dibujo) { dibujo.cancelar(); dibujo = null; }
		actual = null; sucio = false; form.hidden = true; $('[data-cfo-sin-ficha]').hidden = false; tab('lista'); pintarLista(); pintarMapa();
	});
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		if (!admin || !actual) return;
		if (!form.RUTA_NOMBRE.value.trim()) { form.RUTA_NOMBRE.focus(); CFO.aviso('Escribe el nombre de la ruta.', 'warning'); return; }
		var cuerpo = {
			RUTA_NOMBRE: form.RUTA_NOMBRE.value.trim(), RUTA_CODIGO: form.RUTA_CODIGO.value || null, RUTA_SERVICIO: form.RUTA_SERVICIO.value || null,
			RUTA_COLOR: form.RUTA_COLOR.value, RUTA_ACTIVA: form.RUTA_ACTIVA.checked, RUTA_NOTA: form.RUTA_NOTA.value || null,
			RUTA_LINEAGUIA: actual.linea || null,
			zonas: actual.zonas.map(function (p) { return { zona_id: p.zona_id, obligatoria: p.obligatoria !== false, hora: p.hora || null }; })
		};
		var nuevaR = !actual.id;
		CFO.ocupado($('[data-cfo-guardar]'), CFO.api(nuevaR ? 'POST' : 'PUT', nuevaR ? raiz.dataset.urlCrear : raiz.dataset.urlRuta + '/' + actual.id, cuerpo)).then(function (r) {
			var i = rutas.findIndex(function (x) { return x.id === r.ruta.id; });
			if (i >= 0) rutas[i] = r.ruta; else rutas.push(r.ruta);
			sucio = false; CFO.aviso(r.mensaje); abrir(r.ruta);
		}).catch(function (err) { CFO.aviso(err.message, 'error'); });
	});
	$('[data-cfo-eliminar]').addEventListener('click', function () {
		if (!actual || !actual.id || !confirm('¿Eliminar la ruta «' + actual.nombre + '»? Las zonas no se borran.')) return;
		CFO.api('DELETE', raiz.dataset.urlRuta + '/' + actual.id).then(function (r) {
			rutas = rutas.filter(function (x) { return x.id !== actual.id; });
			actual = null; sucio = false; form.hidden = true; $('[data-cfo-sin-ficha]').hidden = false;
			CFO.aviso(r.mensaje); tab('lista'); pintarLista(); pintarMapa();
		}).catch(function (err) { CFO.aviso(err.message, 'error'); });
	});
	window.addEventListener('beforeunload', function (e) { if (sucio) { e.preventDefault(); e.returnValue = ''; } });

	pintarLista(); pintarMapa();
})();
