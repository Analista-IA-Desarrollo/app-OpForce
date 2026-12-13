/* =====================================================================
   Control Fluvial · oficina · Mapa del embalse (zonas, ficha, capas, Excel)
   Usa window.CF_MAPA (creado en _mapa.blade.php) y CFO (oficina.js).
   ===================================================================== */
(function () {
	'use strict';
	var raiz = document.querySelector('[data-cfo-zonas]');
	if (!raiz || !window.CF_MAPA) return;
	var M = window.CF_MAPA, esc = CFO.esc;
	var D = CFO.datos() || { zonas: [], capas: [], parametros: {} };
	var P = D.parametros || {};
	var admin = raiz.dataset.admin === '1';
	var zonas = (D.zonas || []).slice();
	var capas = (D.capas || []).slice();
	var colores = (D.catalogos && D.catalogos.colores) || {};
	var margenes = (D.catalogos && D.catalogos.margenes) || {};
	var url = raiz.dataset;

	var $ = function (s, r) { return (r || raiz).querySelector(s); };
	var $$ = function (s, r) { return Array.prototype.slice.call((r || raiz).querySelectorAll(s)); };
	var form = $('[data-cfo-ficha]');
	var actual = null;     // copia de la zona en la ficha
	var editor = null;     // editarZona()
	var dibujo = null;     // dibujo en curso (polígono o capa)
	var sucio = false;

	/* ── pestañas ── */
	function tab(n) {
		$$('.cfo-tabs [data-tab]').forEach(function (b) { var on = b.dataset.tab === n; b.classList.toggle('is-on', on); b.setAttribute('aria-selected', on); });
		$$('[data-panel]').forEach(function (p) { p.classList.toggle('is-on', p.dataset.panel === n); });
		CFO.ls('zonas.tab', n === 'ficha' ? 'lista' : n);
	}
	$$('.cfo-tabs [data-tab]').forEach(function (b) { b.addEventListener('click', function () { tab(b.dataset.tab); }); });

	/* ── lista y filtros ── */
	var filtros = { q: '', margen: '', estado: 'vigentes' };
	try { var fg = JSON.parse(CFO.ls('zonas.filtros') || 'null'); if (fg) filtros = Object.assign(filtros, fg); } catch (e) {}
	$$('[data-f]').forEach(function (i) {
		if (filtros[i.dataset.f] != null) i.value = filtros[i.dataset.f];
		i.addEventListener('input', function () { filtros[i.dataset.f] = i.value; CFO.ls('zonas.filtros', JSON.stringify({ margen: filtros.margen, estado: filtros.estado })); pintar(); });
	});
	function norm(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); }
	function filtradas() {
		var q = norm(filtros.q);
		return zonas.filter(function (z) {
			if (filtros.estado === 'vigentes' ? !(z.estado === 'ACTIVA' || z.estado === 'PENDIENTE') : (filtros.estado && z.estado !== filtros.estado)) return false;
			if (filtros.margen && z.margen !== filtros.margen) return false;
			if (q && norm([z.nombre, z.local, z.vereda, z.municipio].join(' ')).indexOf(q) < 0) return false;
			return true;
		}).sort(function (a, b) { return (a.orden || 0) - (b.orden || 0) || String(a.nombre).localeCompare(b.nombre, 'es'); });
	}
	function pintar() {
		var lista = filtradas();
		var enMapa = lista.slice();
		if (actual && !lista.some(function (z) { return z.id === actual.id; })) enMapa.push(actual);
		M.zonas(enMapa.map(function (z) { return actual && z.id === actual.id ? actual : z; }), { seleccion: actual ? actual.id : null });
		$('[data-cfo-total]').textContent = lista.length;
		var cont = $('[data-cfo-lista]');
		if (!lista.length) {
			cont.innerHTML = '<div class="cfo-vacio"><i class="fas fa-water"></i><p>' + (zonas.length ? 'Ninguna zona con estos filtros.' :
				'Aún no hay zonas.' + (admin ? ' Toca el mapa para crear la primera o impórtalas desde Excel.' : '')) + '</p></div>';
			return;
		}
		var html = [], grupo = null;
		lista.forEach(function (z) {
			var g = z.margen ? (margenes[z.margen] || z.margen) : 'Sin margen';
			if (g !== grupo) { grupo = g; html.push('<div class="cfo-lista__grupo">' + esc(g) + '</div>'); }
			html.push('<button type="button" class="cfo-item' + (actual && actual.id === z.id ? ' is-sel' : '') + '" data-id="' + z.id + '">' +
				'<i class="cfo-punto" style="background:' + esc(colores[z.estado] || '#888') + '"></i>' +
				'<span class="cfo-item__txt"><b>' + esc(z.nombre) + '</b><small>' + esc([z.local, z.vereda].filter(Boolean).join(' · ') || '—') + '</small></span>' +
				'<span class="cfo-item__der">' + (z.estado !== 'ACTIVA' ? CFO.etiquetaEstado(z.estado) : '') + '<small>' + CFO.metros(z.radio) + '</small></span></button>');
		});
		cont.innerHTML = html.join('');
	}
	$('[data-cfo-lista]').addEventListener('click', function (e) {
		var b = e.target.closest('[data-id]');
		if (b) abrir(porId(+b.dataset.id), true);
	});
	function porId(id) { for (var i = 0; i < zonas.length; i++) if (zonas[i].id === id) return zonas[i]; return null; }

	/* ── ficha ── */
	function campo(n) { return form.elements[n]; }
	function abrir(z, enfocar) {
		if (!z) return;
		if (sucio && actual && actual.id !== z.id && !confirm('Hay cambios sin guardar en «' + (actual.nombre || 'zona nueva') + '». ¿Descartarlos?')) return;
		cerrarEdicion();
		actual = JSON.parse(JSON.stringify(z));
		sucio = false;
		$('[data-cfo-sin-ficha]').hidden = true;
		form.hidden = false;
		['ZONA_NOMBRE:nombre', 'ZONA_NOMBRELOCAL:local', 'ZONA_VEREDA:vereda', 'ZONA_MUNICIPIO:municipio', 'ZONA_MARGEN:margen', 'ZONA_TIPO:tipo',
			'ZONA_LAT:lat', 'ZONA_LNG:lng', 'ZONA_RADIO:radio', 'ZONA_PK:pk', 'ZONA_ORDEN:orden', 'ZONA_NOTA:nota'].forEach(function (p) {
			var k = p.split(':'); campo(k[0]).value = actual[k[1]] == null ? '' : actual[k[1]];
		});
		if (!actual.tipo) campo('ZONA_TIPO').value = 'EMBARQUE';
		$('[data-ff="estado"]').innerHTML = actual.id ? CFO.etiquetaEstado(actual.estado) : CFO.etiquetaEstado('BORRADOR') + ' <small>se activa al guardar</small>';
		$('[data-ff="origen"]').textContent = actual.id ? 'Origen: ' + ({ OFICINA: 'oficina', EXCEL: 'Excel', CAMPO: 'campo', PASIVA: 'detección pasiva' }[actual.origen] || '') +
			(actual.precision ? ' · precisión ' + Math.round(actual.precision) + ' m' : '') : '';
		var foto = $('[data-ff="foto"]');
		foto.hidden = !actual.foto;
		if (actual.foto) foto.querySelector('img').src = url.urlZona + '/' + actual.id + '/foto';
		var hist = $('[data-cfo-historial]');
		hist.hidden = !actual.id; hist.open = false; $('[data-ff="historial"]').innerHTML = '';
		var be = $('[data-cfo-estado]');
		be.hidden = !admin || !actual.id || actual.estado === 'PENDIENTE';
		be.innerHTML = actual.estado === 'INACTIVA' ? '<i class="fas fa-rotate-left"></i> Activar' : '<i class="fas fa-ban"></i> Inactivar';
		$$('input,select,textarea', form).forEach(function (i) { i.disabled = !admin; });
		$('[data-cfo-guardar]').hidden = !admin;
		$('[data-cfo-poligono]').hidden = !admin;
		pintarPoligono(); pintarRadio(); revisarCercanas();
		if (admin && actual.estado !== 'PENDIENTE') {
			editor = M.editarZona(actual, { onCambio: function (c) {
				actual.lat = c.lat; actual.lng = c.lng; actual.radio = c.radio; sucio = true;
				campo('ZONA_LAT').value = c.lat; campo('ZONA_LNG').value = c.lng; campo('ZONA_RADIO').value = c.radio;
				pintarRadio(); revisarCercanas();
			} });
		}
		tab('ficha');
		pintar();
		if (enfocar) M.enfocar(actual.id ? actual.id : { lat: actual.lat, lng: actual.lng });
		if (!actual.id) setTimeout(function () { campo('ZONA_NOMBRE').focus(); }, 50);
	}
	function cerrarEdicion() {
		if (editor) { editor.terminar(); editor = null; }
		if (dibujo) { dibujo.cancelar(); dibujo = null; }
	}
	function cerrar() {
		cerrarEdicion();
		actual = null; sucio = false;
		form.hidden = true; $('[data-cfo-sin-ficha]').hidden = false;
		tab('lista'); pintar();
	}
	function pintarRadio() {
		var r = +campo('ZONA_RADIO').value || 0;
		$('[data-ff="radio-txt"]').textContent = CFO.metros(r);
		$('[data-ff="radio-rango"]').value = Math.max(50, Math.min(800, r));
	}
	function pintarPoligono() {
		var n = actual && actual.poligono ? CFMapa.aLatLngs(actual.poligono).length : 0;
		$('[data-ff="poli-txt"]').textContent = n ? n + ' puntos' : 'sin polígono (solo círculo)';
		$('[data-cfo-poligono]').textContent = n ? 'Editar' : 'Dibujar';
		$('[data-cfo-quitar-poligono]').hidden = !admin || !n;
	}
	function revisarCercanas() {
		var box = $('[data-cfo-cercanas]');
		if (!actual || actual.estado === 'INACTIVA') { box.hidden = true; return; }
		var lim = P.cercania_aviso_m || 300;
		var cerca = CFMapa.cercanas(zonas.filter(function (z) { return z.estado === 'ACTIVA' || z.estado === 'PENDIENTE'; }), +actual.lat, +actual.lng, lim, actual.id);
		var fuera = false;
		if (!cerca.length && !fuera) { box.hidden = true; return; }
		var r = +actual.radio || 0;
		box.hidden = false;
		box.innerHTML = '<i class="fas fa-triangle-exclamation"></i><div><b>Zonas cercanas</b> (a menos de ' + CFO.metros(lim) + '):<ul>' +
			cerca.slice(0, 5).map(function (c) {
				var solapa = c.d < r + (c.zona.radio || 0);
				return '<li><a href="#" data-ir="' + c.zona.id + '">' + esc(c.zona.nombre) + '</a> a ' + CFO.metros(c.d) + (solapa ? ' · <b>los círculos se cruzan</b>' : '') + '</li>';
			}).join('') + '</ul>' +
			(r > 150 && admin ? 'Con zonas tan cerca conviene un radio de 120–150 m. <button type="button" class="btn btn-default btn-xs" data-radio="140">Usar 140 m</button>' : '') + '</div>';
	}
	$('[data-cfo-cercanas]').addEventListener('click', function (e) {
		var a = e.target.closest('[data-ir]');
		if (a) { e.preventDefault(); abrir(porId(+a.dataset.ir), true); return; }
		var b = e.target.closest('[data-radio]');
		if (b) { campo('ZONA_RADIO').value = b.dataset.radio; alCambiarCampo(); }
	});

	function alCambiarCampo() {
		if (!actual) return;
		sucio = true;
		var lat = parseFloat(campo('ZONA_LAT').value), lng = parseFloat(campo('ZONA_LNG').value), r = parseInt(campo('ZONA_RADIO').value, 10);
		if (isFinite(lat) && isFinite(lng)) { actual.lat = lat; actual.lng = lng; }
		if (r >= 20) actual.radio = r;
		if (editor) editor.fijar({ lat: actual.lat, lng: actual.lng, radio: actual.radio });
		pintarRadio(); revisarCercanas();
	}
	['ZONA_LAT', 'ZONA_LNG', 'ZONA_RADIO'].forEach(function (n) { campo(n).addEventListener('change', alCambiarCampo); });
	$('[data-ff="radio-rango"]').addEventListener('input', function (e) { campo('ZONA_RADIO').value = e.target.value; alCambiarCampo(); });
	form.addEventListener('input', function (e) { if (e.target.name) sucio = true; });
	$('[data-cfo-enfocar]').addEventListener('click', function () { if (actual) M.enfocar(actual.id || { lat: actual.lat, lng: actual.lng }); });
	$('[data-cfo-cancelar]').addEventListener('click', function () {
		if (sucio && !confirm('¿Descartar los cambios?')) return;
		cerrar();
	});

	/* polígono opcional */
	$('[data-cfo-poligono]').addEventListener('click', function () {
		if (!actual) return;
		if (editor) { editor.terminar(); editor = null; }
		CFO.aviso('Marca el contorno de la playa en el mapa y toca «Terminar».', 'info');
		dibujo = M.dibujarPoligono(function (g) {
			dibujo = null;
			if (g) { actual.poligono = g; sucio = true; }
			pintarPoligono(); pintar();
			editor = M.editarZona(actual, { onCambio: function (c) { actual.lat = c.lat; actual.lng = c.lng; actual.radio = c.radio; sucio = true;
				campo('ZONA_LAT').value = c.lat; campo('ZONA_LNG').value = c.lng; campo('ZONA_RADIO').value = c.radio; pintarRadio(); revisarCercanas(); } });
		}, { inicial: actual.poligono, color: colores[actual.estado] || '#1a9e6f' });
	});
	$('[data-cfo-quitar-poligono]').addEventListener('click', function () { if (actual) { actual.poligono = null; sucio = true; pintarPoligono(); pintar(); } });

	/* guardar */
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		if (!admin || !actual) return;
		if (!campo('ZONA_NOMBRE').value.trim()) { campo('ZONA_NOMBRE').focus(); CFO.aviso('Escribe el nombre de la zona.', 'warning'); return; }
		var cuerpo = {};
		['ZONA_NOMBRE', 'ZONA_NOMBRELOCAL', 'ZONA_VEREDA', 'ZONA_MUNICIPIO', 'ZONA_MARGEN', 'ZONA_TIPO', 'ZONA_LAT', 'ZONA_LNG', 'ZONA_RADIO', 'ZONA_PK', 'ZONA_ORDEN', 'ZONA_NOTA']
			.forEach(function (n) { var v = campo(n).value; cuerpo[n] = v === '' ? null : v; });
		cuerpo.ZONA_POLIGONO = actual.poligono || null;
		var nueva = !actual.id;
		CFO.ocupado($('[data-cfo-guardar]'), CFO.api(nueva ? 'POST' : 'PUT', nueva ? url.urlCrear : url.urlZona + '/' + actual.id, cuerpo)).then(function (r) {
			var i = zonas.findIndex(function (z) { return z.id === r.zona.id; });
			if (i >= 0) zonas[i] = r.zona; else zonas.push(r.zona);
			sucio = false;
			CFO.aviso(r.mensaje);
			abrir(r.zona, false);
		}).catch(function (err) { CFO.aviso(err.message, 'error'); });
	});

	/* activar / inactivar */
	$('[data-cfo-estado]').addEventListener('click', function () {
		if (!actual || !actual.id) return;
		var nuevo = actual.estado === 'INACTIVA' ? 'ACTIVA' : 'INACTIVA';
		if (nuevo === 'INACTIVA' && !confirm('¿Inactivar «' + actual.nombre + '»? Deja de usarse en el celular; su historial se conserva.')) return;
		CFO.api('POST', url.urlZona + '/' + actual.id + '/estado', { estado: nuevo }).then(function (r) {
			var i = zonas.findIndex(function (z) { return z.id === r.zona.id; });
			if (i >= 0) zonas[i] = r.zona;
			CFO.aviso(r.mensaje); sucio = false; abrir(r.zona, false);
		}).catch(function (err) { CFO.aviso(err.message, 'error'); });
	});

	/* historial */
	$('[data-cfo-historial]').addEventListener('toggle', function (e) {
		if (!e.target.open || !actual || !actual.id) return;
		var ol = $('[data-ff="historial"]');
		ol.innerHTML = '<li class="text-muted">Cargando…</li>';
		CFO.api('GET', url.urlZona + '/' + actual.id + '/historial').then(function (h) {
			var nombres = { CREAR: 'Creada', EDITAR: 'Editada', ESTADO: 'Cambio de estado', APROBAR: 'Aprobada', FUSIONAR: 'Fusionada', RECHAZAR: 'Rechazada', IMPORTAR: 'Importada de Excel' };
			ol.innerHTML = h.length ? h.map(function (x) {
				var c = [];
				if (x.antes && x.despues) {
					if (x.antes.lat !== x.despues.lat || x.antes.lng !== x.despues.lng) c.push('centro movido ' + CFO.metros(CFMapa.distancia(x.antes.lat, x.antes.lng, x.despues.lat, x.despues.lng)));
					if (x.antes.radio !== x.despues.radio) c.push('radio ' + x.antes.radio + ' → ' + x.despues.radio + ' m');
					if (JSON.stringify(x.antes.poligono) !== JSON.stringify(x.despues.poligono)) c.push(x.despues.poligono ? 'polígono cambiado' : 'polígono quitado');
					if (x.antes.estado !== x.despues.estado) c.push(x.antes.estado.toLowerCase() + ' → ' + x.despues.estado.toLowerCase());
				}
				return '<li><b>' + esc(nombres[x.accion] || x.accion) + '</b> · ' + esc(x.fecha) + ' · ' + esc(x.por) +
					(c.length ? '<br><small>' + esc(c.join(', ')) + '</small>' : '') + (x.nota ? '<br><small><i>' + esc(x.nota) + '</i></small>' : '') + '</li>';
			}).join('') : '<li class="text-muted">Sin cambios registrados.</li>';
		}).catch(function () { ol.innerHTML = '<li class="text-danger">No se pudo cargar el historial.</li>'; });
	});

	/* ── mapa: clic en zona / clic para crear ── */
	M.on('zona', function (z) { if (!dibujo) abrir(porId(z.id) || z, false); });
	M.onClick(function (p) {
		if (!admin || dibujo) return;
		if (actual && !actual.id) {        // mover el borrador
			actual.lat = p.lat; actual.lng = p.lng;
			campo('ZONA_LAT').value = p.lat; campo('ZONA_LNG').value = p.lng;
			if (editor) editor.fijar(p);
			revisarCercanas(); pintar();
			return;
		}
		if (actual && actual.id) {
			if (sucio) { CFO.aviso('Guarda o cancela los cambios de «' + actual.nombre + '» antes de crear otra zona.', 'warning'); return; }
			cerrarEdicion(); actual = null;
		}
		abrir({ id: null, nombre: '', estado: 'BORRADOR', origen: 'OFICINA', tipo: 'EMBARQUE', lat: p.lat, lng: p.lng, radio: P.radio_defecto_m || 300 }, false);
		var pista = raiz.querySelector('[data-cfo-pista]'); if (pista) pista.hidden = true;
	});

	/* ── capas (cf-admin) ── */
	function capa(clave) { for (var i = 0; i < capas.length; i++) if (capas[i].clave === clave) return capas[i]; return null; }
	function pintarCapas() {
		$$('[data-capa]').forEach(function (fila) {
			var c = capa(fila.dataset.capa);
			var n = c && c.geojson ? CFMapa.aLatLngs(c.geojson).length : 0;
			fila.querySelector('[data-capa-estado]').textContent = n ? 'Trazada · ' + n + ' puntos · versión ' + c.version : 'Sin trazar';
			fila.querySelector('[data-capa-trazar]').textContent = n ? 'Editar' : 'Trazar';
			fila.querySelector('[data-capa-borrar]').hidden = !n;
			fila.classList.toggle('is-ok', !!n);
		});
		M.capas(capas);
	}
	function guardarCapa(clave, g) {
		return CFO.api('PUT', url.urlCapas + '/' + clave, { geojson: g }).then(function (r) {
			var i = capas.findIndex(function (c) { return c.clave === clave; });
			if (i >= 0) capas[i] = r.capa; else capas.push(r.capa);
			pintarCapas(); CFO.aviso(r.mensaje);
			if (clave === 'embalse' && g) M.enfocar('todo');
		}).catch(function (err) { CFO.aviso(err.message, 'error'); pintarCapas(); });
	}
	raiz.addEventListener('click', function (e) {
		var t = e.target.closest('[data-capa-trazar],[data-capa-borrar]');
		if (!t) return;
		var clave = t.closest('[data-capa]').dataset.capa;
		var c = capa(clave);
		if (t.hasAttribute('data-capa-borrar')) {
			if (confirm('¿Borrar el trazo de «' + t.closest('[data-capa]').querySelector('b').textContent + '»?')) guardarCapa(clave, null);
			return;
		}
		if (dibujo) dibujo.cancelar();
		cerrarEdicion();
		if (M.baseActual() !== 'satelite') CFO.aviso('Consejo: cambia a Satélite para trazar sobre la imagen.', 'info');
		var fn = clave === 'embalse' ? M.dibujarPoligono : M.dibujarLinea;
		dibujo = fn(function (g) { dibujo = null; if (g) guardarCapa(clave, g); }, { inicial: c && c.geojson, color: clave === 'embalse' ? '#1f6fb5' : '#7c3aed' });
	});
	raiz.addEventListener('change', function (e) {
		var inp = e.target.closest('[data-capa-archivo]');
		if (!inp || !inp.files[0]) return;
		var clave = inp.closest('[data-capa]').dataset.capa;
		var fd = new FormData(); fd.append('archivo', inp.files[0]);
		CFO.api('POST', url.urlCapasLeer, fd).then(function (r) {
			var n = CFMapa.aLatLngs(r.geojson).length;
			var previa = capas.filter(function (c) { return c.clave !== clave; }).concat([{ clave: clave, geojson: r.geojson, estilo: { color: '#e8590c', weight: 2.5, fillOpacity: 0.1 } }]);
			M.capas(previa);
			try { M.mapa.fitBounds(L.geoJSON(r.geojson).getBounds().pad(0.1)); } catch (x) {}
			setTimeout(function () {
				if (confirm('Se leyeron ' + n + ' puntos (en naranja en el mapa). ¿Guardar como «' + inp.closest('[data-capa]').querySelector('b').textContent + '»?')) guardarCapa(clave, r.geojson);
				else pintarCapas();
			}, 350);
		}).catch(function (err) { CFO.aviso(err.message, 'error'); }).then(function () { inp.value = ''; });
	});

	/* ── importar Excel ── */
	var botonImportar = document.querySelector('[data-cfo-importar]');
	var dlg = document.getElementById('cfo-dlg-importar');
	if (botonImportar && dlg) {
		var token = null;
		var previa = dlg.querySelector('[data-cfo-previa]'), confirmar = dlg.querySelector('[data-cfo-confirmar]');
		botonImportar.addEventListener('click', function () { token = null; previa.hidden = true; confirmar.hidden = true; dlg.querySelector('[data-cfo-archivo]').value = ''; CFO.dlg(dlg).abrir(); });
		dlg.querySelector('[data-cfo-revisar]').addEventListener('click', function (e) {
			var f = dlg.querySelector('[data-cfo-archivo]').files[0];
			if (!f) { CFO.aviso('Elige el archivo de Excel.', 'warning'); return; }
			var fd = new FormData(); fd.append('archivo', f);
			CFO.ocupado(e.currentTarget, CFO.api('POST', url.urlImportar, fd)).then(function (r) {
				token = r.token;
				previa.hidden = false;
				previa.innerHTML = '<p class="cfo-previa__res"><b class="text-success">' + r.validas + ' listas</b>' + (r.avisos ? ' (' + r.avisos + ' con aviso)' : '') +
					' · <b class="' + (r.errores ? 'text-danger' : '') + '">' + r.errores + ' con error</b> (no se importan)</p>' +
					'<div class="cfo-previa__tabla"><table class="table table-condensed"><thead><tr><th>Fila</th><th>Nombre</th><th>Lat, Lng</th><th>Radio</th><th>Revisión</th></tr></thead><tbody>' +
					r.filas.map(function (f) {
						return '<tr class="cfo-fila--' + f.estado + '"><td>' + f.fila + '</td><td>' + esc(f.nombre) + '</td><td>' + (f.lat != null ? f.lat + ', ' + f.lng : '—') + '</td><td>' + (f.radio || '') +
							'</td><td>' + (f.mensajes.length ? f.mensajes.map(esc).join('<br>') : '<span class="text-success">OK</span>') + '</td></tr>';
					}).join('') + '</tbody></table></div>';
				confirmar.hidden = !r.validas;
				confirmar.innerHTML = '<i class="fas fa-check"></i> Importar ' + r.validas + ' zonas';
			}).catch(function (err) { CFO.aviso(err.message, 'error'); });
		});
		confirmar.addEventListener('click', function (e) {
			if (!token) return;
			CFO.ocupado(e.currentTarget, CFO.api('POST', url.urlConfirmar, { token: token })).then(function (r) {
				zonas = r.datos.zonas; CFO.dlg(dlg).cerrar(); CFO.aviso(r.mensaje); pintar(); M.enfocar('todo');
			}).catch(function (err) { CFO.aviso(err.message, 'error'); });
		});
	}

	/* ── arranque ── */
	window.addEventListener('beforeunload', function (e) { if (sucio) { e.preventDefault(); e.returnValue = ''; } });
	pintar();
	if (admin) pintarCapas();
	var t0 = CFO.ls('zonas.tab');
	if (t0 && t0 !== 'ficha' && $('[data-tab="' + t0 + '"]')) tab(t0);
	var h = /zona=(\d+)/.exec(location.search);
	if (h && porId(+h[1])) abrir(porId(+h[1]), true);
	else if (!zonas.length && !capas.some(function (c) { return c.geojson; })) { /* encuadre inicial configurable */ }
	else M.enfocar('todo');
	window.CF_ZONAS = { abrir: function (id) { abrir(porId(id), true); }, zonas: function () { return zonas; } };
})();
