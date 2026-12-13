/* =====================================================================
   Control Fluvial · oficina · Detalle de jornada y bandeja del supervisor
   - Mapa: recorrido (un color por viaje), paradas por estado y novedades.
   - Acciones del supervisor: confirmar (eligiendo zona), descartar, ajuste de conteo, novedad revisada.
   Datos: JSON incrustado #cf-jornada. Usa CFO (oficina.js) y window.CF_MAPA (mapa.js).
   ===================================================================== */
(function () {
	'use strict';
	var raiz = document.querySelector('[data-cfo-jornada]');
	if (!raiz || !window.CF_MAPA || !window.L) return;
	var M = window.CF_MAPA, mapa = M.mapa, esc = CFO.esc;
	var J = {};
	try { J = JSON.parse(document.getElementById('cf-jornada').textContent) || {}; } catch (e) { J = {}; }
	var bandeja = raiz.dataset.bandeja === '1';
	var urlParada = raiz.dataset.urlParada, urlNovedad = raiz.dataset.urlNovedad;
	var COLORES = ['#f97316', '#a855f7', '#0ea5e9', '#22c55e', '#e11d48', '#eab308'];
	var EST = { CONFIRMADA: '#16a34a', SIN_CONFIRMAR: '#f59e0b', PROPUESTA: '#f59e0b', DESCARTADA: '#94a3b8' };

	function num(n) { return Number(n || 0).toLocaleString('es-CO'); }
	function dist(a, b, c, d) {
		var r = Math.PI / 180, x = Math.sin((c - a) * r / 2), y = Math.sin((d - b) * r / 2);
		var h = x * x + Math.cos(a * r) * Math.cos(c * r) * y * y;
		return 2 * 6371008.8 * Math.asin(Math.min(1, Math.sqrt(h)));
	}

	/* ── mapa ── */
	var capa = L.layerGroup().addTo(mapa), marcas = {}, marcasNov = {}, limites = L.latLngBounds([]);
	var panel = mapa.getPane('cfo-jornada') || mapa.createPane('cfo-jornada');
	panel.style.zIndex = 640;

	// Recorrido: un trazo por viaje (cortado si hay un salto de más de 10 min sin datos).
	var tramos = [], actual = null, previo = null;
	(J.rastro || []).forEach(function (p) {
		var viaje = p[3] || 0;
		if (!actual || actual.viaje !== viaje || (previo && p[2] - previo[2] > 600)) {
			actual = { viaje: viaje, puntos: [] };
			tramos.push(actual);
		}
		actual.puntos.push([p[0], p[1]]);
		previo = p;
	});
	var ordenViajes = {};
	tramos.forEach(function (t) {
		if (!(t.viaje in ordenViajes)) ordenViajes[t.viaje] = Object.keys(ordenViajes).length;
		var color = t.viaje ? COLORES[ordenViajes[t.viaje] % COLORES.length] : '#64748b';
		L.polyline(t.puntos, { pane: 'cfo-jornada', color: '#fff', weight: 6, opacity: 0.55, interactive: false }).addTo(capa);
		var linea = L.polyline(t.puntos, { pane: 'cfo-jornada', color: color, weight: 3.2, opacity: 0.95, dashArray: t.viaje ? null : '4 6' }).addTo(capa);
		linea.bindTooltip(t.viaje ? 'Viaje ' + (ordenViajes[t.viaje] + 1) : 'Fuera de viaje', { sticky: true });
		t.puntos.forEach(function (x) { limites.extend(x); });
	});
	if (tramos.length) {
		var ini = tramos[0].puntos[0], ult = tramos[tramos.length - 1].puntos.slice(-1)[0];
		L.circleMarker(ini, { pane: 'cfo-jornada', radius: 6, color: '#fff', weight: 2, fillColor: '#16a34a', fillOpacity: 1 }).bindTooltip('Inicio').addTo(capa);
		L.circleMarker(ult, { pane: 'cfo-jornada', radius: 6, color: '#fff', weight: 2, fillColor: '#0b1a26', fillOpacity: 1 }).bindTooltip('Último punto').addTo(capa);
	}

	(J.paradas || []).forEach(function (p) {
		var m = L.circleMarker([p.lat, p.lng], {
			pane: 'cfo-jornada', radius: 9, color: '#fff', weight: 2.5, fillColor: EST[p.estado] || '#0071b4', fillOpacity: 1
		}).addTo(capa);
		var txt = '<b>' + esc(p.nombre) + '</b><br>' + esc(p.llegada || '') +
			(p.viaje ? ' · viaje ' + esc(p.viaje) : '') + (p.lancha ? ' · ' + esc(p.lancha) : '') +
			(p.suben || p.bajan ? '<br><i class="fas fa-person"></i> suben ' + num(p.suben) + ' · bajan ' + num(p.bajan) : '');
		m.bindPopup(txt);
		m.on('click', function () { resaltar(p.id, true); });
		marcas[p.id] = m;
		limites.extend([p.lat, p.lng]);
	});
	(J.novedades || []).forEach(function (n) {
		var m = L.marker([n.lat, n.lng], {
			pane: 'cfo-jornada',
			icon: L.divIcon({ className: 'cfo-nov-pin cfo-nov-pin--' + String(n.gravedad).toLowerCase(), html: '<i class="fas fa-triangle-exclamation"></i>', iconSize: [26, 26] })
		}).bindPopup('<b>' + esc(n.tipo) + '</b>').addTo(capa);
		marcasNov[n.id] = m;
		limites.extend([n.lat, n.lng]);
	});
	if (limites.isValid()) mapa.fitBounds(limites.pad(0.15), { maxZoom: 16, animate: false });

	function resaltar(id, desdeMapa) {
		Array.prototype.forEach.call(raiz.querySelectorAll('[data-parada]'), function (a) { a.classList.toggle('is-sel', +a.dataset.parada === +id); });
		if (desdeMapa) {
			var a = raiz.querySelector('[data-parada="' + id + '"]');
			if (a) a.scrollIntoView({ behavior: 'smooth', block: 'center' });
		} else if (marcas[id]) {
			mapa.setView(marcas[id].getLatLng(), Math.max(mapa.getZoom(), 15));
			marcas[id].openPopup();
		}
	}

	/* ── diálogos ── */
	var dC = CFO.dlg('cfo-dlg-confirmar'), dD = CFO.dlg('cfo-dlg-descartar'), dA = CFO.dlg('cfo-dlg-ajuste'), dN = CFO.dlg('cfo-dlg-novedad');
	var fC = dC.el.querySelector('form'), fD = dD.el.querySelector('form'), fA = dA.el.querySelector('form'), fN = dN.el.querySelector('form');
	var sel = null;

	function hecho(r, quitar) {
		CFO.aviso(r.mensaje || 'Listo.');
		if (!bandeja) { setTimeout(function () { location.reload(); }, 500); return; }
		if (quitar) {
			quitar.classList.add('is-hecha');
			setTimeout(function () { quitar.remove(); }, 250);
			var tipo = quitar.dataset.parada ? 'paradas' : 'novedades';
			var b = raiz.querySelector('[data-cuenta="' + tipo + '"]');
			if (b) b.textContent = Math.max(0, (+b.textContent || 1) - 1);
			if (quitar.dataset.parada && marcas[quitar.dataset.parada]) { capa.removeLayer(marcas[quitar.dataset.parada]); }
		}
	}

	function abrirConfirmar(id) {
		sel = id;
		var m = marcas[id], ll = m ? m.getLatLng() : null;
		var zonas = (M.zonasActuales() || []).filter(function (z) { return z.estado === 'ACTIVA' || z.estado === undefined; });
		var actualZona = (J.zonasParada || {})[id];
		var lista = zonas.map(function (z) { return { z: z, d: ll ? dist(ll.lat, ll.lng, +z.lat, +z.lng) : 0 }; })
			.sort(function (a, b) { return a.d - b.d; });
		fC.zona.innerHTML = '<option value="">— Sin zona —</option>' + lista.map(function (x) {
			var n = x.z.local && x.z.local !== x.z.nombre ? x.z.nombre + ' · ' + x.z.local : x.z.nombre;
			return '<option value="' + x.z.id + '">' + esc(n) + (ll ? ' (' + esc(CFO.metros(x.d)) + ')' : '') + '</option>';
		}).join('');
		fC.zona.value = actualZona ? String(actualZona) : (lista[0] && lista[0].d < 600 ? String(lista[0].z.id) : '');
		fC.nota.value = '';
		var art = raiz.querySelector('[data-parada="' + id + '"] .cfo-par__tit b');
		dC.el.querySelector('[data-resumen]').textContent = art ? 'Registrada como: ' + art.textContent : '';
		dC.abrir();
	}
	dC.el.querySelector('[data-ok]').addEventListener('click', function (e) {
		var cuerpo = { zona: fC.zona.value ? +fC.zona.value : null, nota: fC.nota.value.trim() || null };
		CFO.ocupado(e.currentTarget, CFO.api('POST', urlParada + '/' + sel + '/confirmar', cuerpo)).then(function (r) {
			dC.cerrar(); hecho(r, raiz.querySelector('[data-parada="' + sel + '"]'));
		}).catch(function (err) { CFO.aviso(err.message, 'error'); });
	});

	dD.el.querySelector('[data-ok]').addEventListener('click', function (e) {
		var nota = fD.nota.value.trim();
		if (nota.length < 3) { fD.nota.focus(); CFO.aviso('Escribe por qué se descarta.', 'warning'); return; }
		CFO.ocupado(e.currentTarget, CFO.api('POST', urlParada + '/' + sel + '/descartar', { nota: nota })).then(function (r) {
			dD.cerrar(); hecho(r, raiz.querySelector('[data-parada="' + sel + '"]'));
		}).catch(function (err) { CFO.aviso(err.message, 'error'); });
	});

	function actualAjuste() {
		var t = ((J.totales || {})[sel] || {})[fA.tipo.value] || {};
		return +(t[fA.categoria.value] || 0);
	}
	function pintarAjuste(reiniciar) {
		var a = actualAjuste();
		fA.actual.value = num(a);
		if (reiniciar) fA.nuevo.value = a;
		var dif = (+fA.nuevo.value || 0) - a;
		dA.el.querySelector('[data-diferencia]').textContent = dif === 0 ? 'Escribe el total correcto.' :
			'Se registrará un ajuste de ' + (dif > 0 ? '+' : '') + num(dif) + '.';
	}
	fA.tipo.addEventListener('change', function () { pintarAjuste(true); });
	fA.categoria.addEventListener('change', function () { pintarAjuste(true); });
	fA.nuevo.addEventListener('input', function () { pintarAjuste(false); });
	dA.el.querySelector('[data-ok]').addEventListener('click', function (e) {
		var dif = (+fA.nuevo.value || 0) - actualAjuste();
		if (fA.nuevo.value === '' || +fA.nuevo.value < 0) { fA.nuevo.focus(); return; }
		if (!dif) { CFO.aviso('El total es igual al actual: no hay nada que ajustar.', 'warning'); return; }
		if (fA.motivo.value.trim().length < 3) { fA.motivo.focus(); CFO.aviso('El ajuste necesita un motivo.', 'warning'); return; }
		var cuerpo = { tipo: fA.tipo.value, categoria: fA.categoria.value, cantidad: dif, motivo: fA.motivo.value.trim() };
		CFO.ocupado(e.currentTarget, CFO.api('POST', urlParada + '/' + sel + '/ajuste', cuerpo)).then(function (r) {
			dA.cerrar(); hecho(r, null);
		}).catch(function (err) { CFO.aviso(err.message, 'error'); });
	});

	dN.el.querySelector('[data-ok]').addEventListener('click', function (e) {
		CFO.ocupado(e.currentTarget, CFO.api('POST', urlNovedad + '/' + sel + '/revisada', { nota: fN.nota.value.trim() || null })).then(function (r) {
			dN.cerrar(); hecho(r, raiz.querySelector('[data-novedad="' + sel + '"]'));
		}).catch(function (err) { CFO.aviso(err.message, 'error'); });
	});

	/* ── clics en la lista ── */
	raiz.addEventListener('click', function (e) {
		var b = e.target.closest('[data-accion]');
		if (!b || !raiz.contains(b)) return;
		var art = b.closest('[data-parada]'), nov = b.closest('[data-novedad]');
		var id = art ? +art.dataset.parada : (nov ? +nov.dataset.novedad : null);
		switch (b.dataset.accion) {
			case 'ver': resaltar(id, false); break;
			case 'auditoria':
				var a = art.querySelector('.cfo-audit');
				a.hidden = !a.hidden; b.setAttribute('aria-expanded', String(!a.hidden));
				break;
			case 'confirmar': abrirConfirmar(id); break;
			case 'descartar': sel = id; fD.nota.value = ''; dD.abrir(); break;
			case 'ajustar': sel = id; fA.tipo.value = 'SUBE'; fA.categoria.value = 'PERSONAS'; fA.motivo.value = ''; pintarAjuste(true); dA.abrir(); break;
			case 'ver-novedad':
				if (marcasNov[id]) { mapa.setView(marcasNov[id].getLatLng(), Math.max(mapa.getZoom(), 15)); marcasNov[id].openPopup(); }
				break;
			case 'revisar-novedad': sel = id; fN.nota.value = ''; dN.abrir(); break;
		}
	});


	/* ── Fase 3 · pasar a Viajes registrados (TIEMPOS_FLUVIALES) ── */
	var urlJornada = raiz.dataset.urlJornada;
	var dCons = document.getElementById('cfo-dlg-consolidar') ? CFO.dlg('cfo-dlg-consolidar') : null;
	if (dCons && urlJornada) {
		var fCons = dCons.el.querySelector('form'), caja = dCons.el.querySelector('[data-previa]'), okCons = dCons.el.querySelector('[data-ok]');
		var espera = null, pedido = 0;
		var COLS = [['TIFL_PERSONAS', 'Personas', ''], ['TIFL_SEMOVIENTES', 'Animales', ''], ['TIFL_MOTOS', 'Motos', ''],
			['TIFL_REMESAS', 'Remesa', 'kg'], ['TIFL_AGRICOLAS', 'Agrícola', 'kg'], ['TIFL_CONSTRUCCION', 'Construcción', 'kg']];
		function h1(n) { return n == null ? '—' : Number(n).toLocaleString('es-CO', { minimumFractionDigits: 1, maximumFractionDigits: 1 }); }
		function cuerpoCons() {
			return { ruta_id: fCons.ruta_id.value ? +fCons.ruta_id.value : null,
				horometro_ini: fCons.horometro_ini.value === '' ? null : +fCons.horometro_ini.value,
				horometro_fin: fCons.horometro_fin.value === '' ? null : +fCons.horometro_fin.value };
		}
		function pintarPrevia(p) {
			var html = '';
			if (p.problemas.length) html += '<div class="cfo-msj cfo-msj--error"><b><i class="fas fa-circle-xmark"></i> Falta resolver</b><ul>' + p.problemas.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul></div>';
			if (p.avisos.length) html += '<div class="cfo-msj cfo-msj--aviso"><b><i class="fas fa-triangle-exclamation"></i> Revisa</b><ul>' + p.avisos.map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + '</ul></div>';
			if (p.filas.length) {
				html += '<div class="cfo-tot__caja"><table class="table cfo-tot cfo-previa"><thead><tr><th>Viaje</th><th>Hora</th><th class="text-right">Horas motor</th><th class="text-right">Horómetro</th>' +
					COLS.map(function (c) { return '<th class="text-right">' + c[1] + (c[2] ? ' <small>' + c[2] + '</small>' : '') + '</th>'; }).join('') + '</tr></thead><tbody>' +
					p.filas.map(function (f) {
						return '<tr><td>' + esc(f.numero) + ' <small class="cfo-ayuda">' + f.paradas + ' par.</small></td><td>' + esc(f.inicio || '') + '–' + esc(f.fin || '') + '</td>' +
							'<td class="text-right">' + h1(f.horas) + '</td><td class="text-right">' + h1(f.anterior) + ' → ' + h1(f.actual) + '</td>' +
							COLS.map(function (c) {
								var t = c[2] && f.bultos[c[0]] ? ' title="' + num(f.bultos[c[0]]) + ' bultos"' : '';
								return '<td class="text-right"' + t + '>' + num(f.cantidades[c[0]]) + '</td>';
							}).join('') + '</tr>';
					}).join('') +
					'</tbody><tfoot><tr><th>Total</th><th></th><th class="text-right">' + h1(p.horas) + '</th><th></th>' +
					COLS.map(function (c) { return '<th class="text-right">' + num(p.totales[c[0]]) + '</th>'; }).join('') + '</tr></tfoot></table></div>';
				html += '<p class="cfo-ayuda">Ruta <b>' + esc(p.ruta ? (p.ruta.texto || p.ruta.codigo || p.ruta.nombre) : '—') + '</b> · lancha y fecha de la jornada · bulto = ' + num(p.pesos.bulto) + ' kg, construcción = ' + num(p.pesos.construccion) + ' kg.</p>';
			}
			caja.innerHTML = html || '<p class="cfo-ayuda">Nada que pasar.</p>';
			okCons.disabled = !p.listo;
			okCons.innerHTML = '<i class="fas fa-file-import"></i> ' + (p.listo ? 'Pasar ' + p.filas.length + (p.filas.length === 1 ? ' viaje' : ' viajes') : 'Pasar');
		}
		function revisarCons() {
			var mio = ++pedido, c = cuerpoCons(), q = [];
			Object.keys(c).forEach(function (k) { if (c[k] !== null) q.push(k + '=' + encodeURIComponent(c[k])); });
			okCons.disabled = true;
			CFO.api('GET', urlJornada + '/consolidar' + (q.length ? '?' + q.join('&') : '')).then(function (p) {
				if (mio === pedido) pintarPrevia(p);
			}).catch(function (err) { if (mio === pedido) caja.innerHTML = '<div class="cfo-msj cfo-msj--error">' + esc(err.message) + '</div>'; });
		}
		['ruta_id', 'horometro_ini', 'horometro_fin'].forEach(function (n) {
			fCons[n].addEventListener('input', function () { clearTimeout(espera); espera = setTimeout(revisarCons, 350); });
		});
		document.addEventListener('click', function (e) {
			if (e.target.closest && e.target.closest('[data-cfo-consolidar]')) { caja.innerHTML = '<p class="cfo-ayuda">Revisando…</p>'; dCons.abrir(); revisarCons(); }
		});
		okCons.addEventListener('click', function (e) {
			CFO.ocupado(e.currentTarget, CFO.api('POST', urlJornada + '/consolidar', cuerpoCons())).then(function (r) {
				dCons.cerrar(); hecho(r, null);
			}).catch(function (err) { CFO.aviso(err.message, 'error'); revisarCons(); });
		});
	}
	var dRev = document.getElementById('cfo-dlg-revertir') ? CFO.dlg('cfo-dlg-revertir') : null;
	if (dRev && urlJornada) {
		var fRev = dRev.el.querySelector('form');
		document.addEventListener('click', function (e) {
			if (e.target.closest && e.target.closest('[data-cfo-revertir]')) { fRev.motivo.value = ''; dRev.abrir(); }
		});
		dRev.el.querySelector('[data-ok]').addEventListener('click', function (e) {
			var m = fRev.motivo.value.trim();
			if (m.length < 3) { fRev.motivo.focus(); CFO.aviso('Escribe por qué se revierte.', 'warning'); return; }
			CFO.ocupado(e.currentTarget, CFO.api('POST', urlJornada + '/revertir', { motivo: m })).then(function (r) {
				dRev.cerrar(); hecho(r, null);
			}).catch(function (err) { CFO.aviso(err.message, 'error'); });
		});
	}

	// Enlace directo a una parada (desde la bandeja: #parada-123)
	var h = /^#parada-(\d+)$/.exec(location.hash);
	if (h && marcas[h[1]]) setTimeout(function () { resaltar(+h[1], false); resaltar(+h[1], true); }, 200);
})();
