/* =====================================================================
   Control Fluvial · oficina · Zonas por aprobar (aprobar / fusionar / rechazar)
   ===================================================================== */
(function () {
	'use strict';
	var raiz = document.querySelector('[data-cfo-pendientes]');
	if (!raiz || !window.CF_MAPA) return;
	var M = window.CF_MAPA, esc = CFO.esc;
	var D = CFO.datos() || { zonas: [] };
	var grupos = [];
	try { grupos = JSON.parse(document.getElementById('cf-grupos').textContent); } catch (e) {}
	var activas = (D.zonas || []).slice();
	var pendientes = {};
	grupos.forEach(function (g) { g.pendientes.forEach(function (z) { pendientes[z.id] = z; }); });
	var resueltas = {};
	var base = raiz.dataset.urlZona;
	var editor = null, sel = null;

	function pintar() {
		var lista = activas.concat(Object.keys(pendientes).filter(function (id) { return !resueltas[id]; }).map(function (id) { return pendientes[id]; }));
		M.zonas(lista, { seleccion: sel });
	}
	function enfocarTarjeta(id) {
		sel = id;
		Array.prototype.forEach.call(raiz.querySelectorAll('[data-zona]'), function (t) { t.classList.toggle('is-sel', +t.dataset.zona === id); });
		pintar();
		M.enfocar(id);
	}
	M.on('zona', function (z) {
		if (!pendientes[z.id]) return;
		enfocarTarjeta(z.id);
		var t = raiz.querySelector('[data-zona="' + z.id + '"]');
		if (t) t.scrollIntoView({ behavior: 'smooth', block: 'center' });
	});

	function hecho(id, msg) {
		resueltas[id] = true;
		var t = raiz.querySelector('[data-zona="' + id + '"]');
		if (t) {
			t.classList.add('is-hecha');
			t.querySelector('.cfo-acciones').innerHTML = '<span class="text-success"><i class="fas fa-circle-check"></i> ' + esc(msg) + '</span>';
		}
		if (editor) { editor.terminar(); editor = null; }
		CFO.aviso(msg);
		pintar();
	}

	/* aprobar */
	var dA = CFO.dlg('cfo-dlg-aprobar'), fA = dA.el.querySelector('form'), actual = null;
	function abrirAprobar(z) {
		actual = z;
		fA.ZONA_NOMBRE.value = z.nombre || ''; fA.ZONA_NOMBRELOCAL.value = z.local || ''; fA.ZONA_VEREDA.value = z.vereda || '';
		fA.ZONA_MARGEN.value = z.margen || ''; fA.ZONA_RADIO.value = z.radio; fA.ZONA_LAT.value = z.lat; fA.ZONA_LNG.value = z.lng;
		dA.abrir();
	}
	dA.el.querySelector('[data-ajustar]').addEventListener('click', function () {
		dA.cerrar();
		enfocarTarjeta(actual.id);
		if (editor) editor.terminar();
		var copia = Object.assign({}, actual, { lat: +fA.ZONA_LAT.value, lng: +fA.ZONA_LNG.value, radio: +fA.ZONA_RADIO.value });
		editor = M.editarZona(copia, { onCambio: function (c) { fA.ZONA_LAT.value = c.lat; fA.ZONA_LNG.value = c.lng; fA.ZONA_RADIO.value = c.radio; } });
		CFO.aviso('Arrastra el pin y la manija; luego toca «Aprobar» otra vez en la tarjeta.', 'info');
	});
	dA.el.querySelector('[data-ok]').addEventListener('click', function (e) {
		if (!fA.ZONA_NOMBRE.value.trim()) { fA.ZONA_NOMBRE.focus(); return; }
		var cuerpo = {};
		['ZONA_NOMBRE', 'ZONA_NOMBRELOCAL', 'ZONA_VEREDA', 'ZONA_MARGEN', 'ZONA_RADIO', 'ZONA_LAT', 'ZONA_LNG'].forEach(function (n) { cuerpo[n] = fA[n].value || null; });
		var id = actual.id;
		CFO.ocupado(e.currentTarget, CFO.api('POST', base + '/' + id + '/aprobar', cuerpo)).then(function (r) {
			dA.cerrar();
			activas.push(Object.assign({}, actual, { estado: 'ACTIVA', nombre: cuerpo.ZONA_NOMBRE, lat: +cuerpo.ZONA_LAT, lng: +cuerpo.ZONA_LNG, radio: +cuerpo.ZONA_RADIO }));
			hecho(id, r.mensaje);
		}).catch(function (err) { CFO.aviso(err.message, 'error'); });
	});

	/* fusionar */
	var dF = CFO.dlg('cfo-dlg-fusionar'), fF = dF.el.querySelector('form');
	function abrirFusionar(z) {
		actual = z;
		var opciones = activas.filter(function (a) { return a.estado === 'ACTIVA'; }).map(function (a) {
			return { z: a, d: CFMapa.distancia(z.lat, z.lng, a.lat, a.lng) };
		}).sort(function (a, b) { return a.d - b.d; }).slice(0, 60);
		if (!opciones.length) { CFO.aviso('No hay zonas activas con qué fusionar.', 'warning'); return; }
		var preferida = z.similar ? z.similar.id : opciones[0].z.id;
		fF.destino.innerHTML = opciones.map(function (o) {
			return '<option value="' + o.z.id + '"' + (o.z.id === preferida ? ' selected' : '') + '>' + esc(o.z.nombre) + ' · ' + CFO.metros(o.d) + '</option>';
		}).join('');
		dF.abrir();
	}
	dF.el.querySelector('[data-ok]').addEventListener('click', function (e) {
		var id = actual.id, centro = (fF.querySelector('[name=centro]:checked') || {}).value || 'conservar';
		CFO.ocupado(e.currentTarget, CFO.api('POST', base + '/' + id + '/fusionar', { destino: +fF.destino.value, centro: centro })).then(function (r) {
			dF.cerrar(); hecho(id, r.mensaje);
		}).catch(function (err) { CFO.aviso(err.message, 'error'); });
	});

	/* rechazar */
	var dR = CFO.dlg('cfo-dlg-rechazar'), fR = dR.el.querySelector('form');
	dR.el.querySelector('[data-ok]').addEventListener('click', function (e) {
		var id = actual.id, motivo = fR.motivo.value.trim();
		if (motivo.length < 3) { fR.motivo.focus(); CFO.aviso('Escribe por qué se rechaza.', 'warning'); return; }
		CFO.ocupado(e.currentTarget, CFO.api('POST', base + '/' + id + '/rechazar', { motivo: motivo })).then(function (r) {
			dR.cerrar(); fR.motivo.value = ''; hecho(id, r.mensaje);
		}).catch(function (err) { CFO.aviso(err.message, 'error'); });
	});

	raiz.addEventListener('click', function (e) {
		var b = e.target.closest('[data-accion]');
		if (!b) return;
		var z = pendientes[+b.closest('[data-zona]').dataset.zona];
		if (!z) return;
		var a = b.dataset.accion;
		if (a === 'ver') enfocarTarjeta(z.id);
		else if (a === 'aprobar') {
			if (editor && actual && actual.id === z.id) { dA.abrir(); return; } // vuelve del ajuste en el mapa
			abrirAprobar(z);
		}
		else if (a === 'fusionar') abrirFusionar(z);
		else if (a === 'rechazar') { actual = z; dR.abrir(); }
	});

	pintar();
	var ids = Object.keys(pendientes);
	if (ids.length) {
		var b = L.latLngBounds(ids.map(function (id) { return [pendientes[id].lat, pendientes[id].lng]; }));
		grupos.forEach(function (g) { g.existentes.forEach(function (x) { b.extend([x.lat, x.lng]); }); });
		M.mapa.fitBounds(b.pad(0.4), { maxZoom: 16, animate: false });
	}
})();
