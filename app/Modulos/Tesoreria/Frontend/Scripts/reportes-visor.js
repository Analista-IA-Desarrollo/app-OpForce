/*
 * Gestión Financiera · Tesorería · Constructor de reportes — visor.
 *
 * Muestra un reporte guardado. Los filtros, el año y la compañía se pueden cambiar al vuelo (no se
 * guardan): quedan en la dirección (?f=…) para compartir el enlace tal como se ve. Clic en una cifra =
 * movimientos que la forman. Excel y PDF exportan lo que se ve, con las gráficas.
 */
(function () {
	'use strict';

	var FR = window.FinReportes, I = window.FR_INICIO, R = window.FR_RUTAS;
	if (!FR || !I) return;
	var esc = FR.esc, campos = I.campos;
	var guardada = JSON.parse(JSON.stringify(I.config));
	var config = JSON.parse(JSON.stringify(I.config));
	var barra = document.getElementById('fr-filtros'), prev = document.getElementById('fr-preview');
	var tabla = document.getElementById('fr-tabla'), charts = document.getElementById('fr-charts');
	var ultimo = null, pedido = 0, preguntado = !!new URLSearchParams(location.search).get('f');

	function etiqueta(k) { return campos[k] ? campos[k].etiqueta : k; }

	// Filtros que llegan en el enlace compartido (?f=base64 de {filtros, carga}).
	try {
		var f = new URLSearchParams(location.search).get('f');
		if (f) {
			var o = JSON.parse(decodeURIComponent(escape(atob(f.replace(/-/g, '+').replace(/_/g, '/')))));
			if (o && Array.isArray(o.filtros)) config.filtros = o.filtros.filter(function (x) { return x && campos[x.campo] && (I.filtrarTodo || guardada.filtros.some(function (g) { return g.campo === x.campo; })); });
			if (o && o.carga) config.carga = { anio: o.carga.anio || null, compania: o.carga.compania || null };
		}
	} catch (e) { /* enlace dañado: se usa el reporte tal como se guardó */ }

	function enlace() {
		var cambiado = JSON.stringify(config.filtros) !== JSON.stringify(guardada.filtros) || JSON.stringify(config.carga) !== JSON.stringify(guardada.carga);
		var u = location.pathname;
		if (cambiado) u += '?f=' + btoa(unescape(encodeURIComponent(JSON.stringify({ filtros: config.filtros, carga: config.carga })))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
		return u;
	}

	function pintarBarra() {
		var h = [];
		h.push('<label class="fr-lbl" for="fr-v-anio">Año</label><select id="fr-v-anio" class="form-control"><option value="">Más reciente</option>' +
			I.anios.map(function (a) { return '<option value="' + a + '"' + (+config.carga.anio === +a ? ' selected' : '') + '>' + a + '</option>'; }).join('') + '</select>');
		if (I.companias.length) {
			h.push('<label class="fr-lbl" for="fr-v-cia">Compañía</label><select id="fr-v-cia" class="form-control"><option value="">Más reciente</option>' +
				I.companias.map(function (c) { return '<option value="' + esc(c) + '"' + (config.carga.compania === c ? ' selected' : '') + '>' + esc(c) + '</option>'; }).join('') + '</select>');
		}
		h.push('<span class="fr-bar__sep" aria-hidden="true"></span><div class="fr-filtros">');
		config.filtros.forEach(function (f, i) {
			var pide = f.preguntar && !f.valores.length;
			h.push('<span class="fr-filtro ' + (pide ? 'fr-filtro--pide' : (f.valores.length ? 'fr-filtro--on' : '')) + '" role="button" tabindex="0" data-i="' + i + '"><b>' + esc(etiqueta(f.campo)) + ':</b> <span>' + esc(FR.textoFiltro(f)) + '</span><i class="fas fa-chevron-down" style="font-size:10px;color:var(--muted)"></i></span>');
		});
		if (I.filtrarTodo) h.push('<select class="form-control" id="fr-v-nuevo" aria-label="Agregar filtro" style="max-width:180px"><option value="">+ Filtro…</option>' +
			Object.keys(campos).filter(function (k) { return campos[k].agrupable; }).map(function (k) { return '<option value="' + esc(k) + '">' + esc(campos[k].etiqueta) + '</option>'; }).join('') + '</select>');
		h.push('</div>');
		var cambiado = enlace() !== location.pathname;
		if (cambiado) h.push('<button type="button" class="btn btn-default btn-sm" id="fr-v-reset" style="margin-left:auto"><i class="fas fa-rotate-left"></i> Como se guardó</button>');
		barra.innerHTML = h.join('');
	}

	barra.addEventListener('change', function (e) {
		if (e.target.id === 'fr-v-anio') config.carga.anio = e.target.value ? +e.target.value : null;
		else if (e.target.id === 'fr-v-cia') config.carga.compania = e.target.value || null;
		else if (e.target.id === 'fr-v-nuevo') {
			var campo = e.target.value; e.target.value = '';
			if (!campo) return;
			var i = config.filtros.findIndex(function (f) { return f.campo === campo; });
			if (i < 0) { config.filtros.push({ campo: campo, modo: 'incluir', valores: [], preguntar: false }); i = config.filtros.length - 1; }
			return editar(i, true);
		} else return;
		calcular();
	});
	barra.addEventListener('click', function (e) {
		if (e.target.closest('#fr-v-reset')) { config = JSON.parse(JSON.stringify(guardada)); calcular(); return; }
		var chip = e.target.closest('.fr-filtro');
		if (chip) editar(+chip.getAttribute('data-i'));
	});
	barra.addEventListener('keydown', function (e) {
		if ((e.key === 'Enter' || e.key === ' ') && e.target.matches('.fr-filtro')) { e.preventDefault(); editar(+e.target.getAttribute('data-i')); }
	});

	function editar(i, nuevo) {
		var f = config.filtros[i];
		var quitable = I.filtrarTodo && !guardada.filtros.some(function (g) { return g.campo === f.campo; });
		FR.elegirValores({ campo: f.campo, etiqueta: etiqueta(f.campo), filtro: f, config: config, reporte: I.reporte.id, quitable: quitable }).then(function (n) {
			if (!n) { if (nuevo && !config.filtros[i].valores.length) config.filtros.splice(i, 1); pintarBarra(); return; }
			if (n.quitar) config.filtros.splice(i, 1);
			else { n.preguntar = f.preguntar; config.filtros[i] = n; }
			calcular();
		});
	}

	function calcular() {
		var n = ++pedido;
		pintarBarra();
		history.replaceState(null, '', enlace());
		prev.classList.add('fr-loading');
		FR.post(R.calcular, { config: config, reporte: I.reporte.id }).then(function (r) {
			if (n !== pedido) return;
			prev.classList.remove('fr-loading');
			var estado = document.getElementById('fr-estado'), avisos = document.getElementById('fr-avisos');
			if (!r.ok) {
				ultimo = null;
				estado.textContent = '';
				avisos.hidden = true;
				FR.graficas(charts, { config: { graficas: [] } });
				tabla.innerHTML = '<div class="fr-msg"><i class="fas ' + (r.sinDatos ? 'fa-file-arrow-up' : 'fa-triangle-exclamation') + '"></i>' + esc(r.mensaje || 'No se pudo calcular el reporte.') + '</div>';
				return;
			}
			ultimo = r;
			var pide = config.filtros.filter(function (f) { return f.preguntar && !f.valores.length; });
			estado.innerHTML = '<span class="fr-pill fr-pill--area"><i class="fas fa-database"></i> ' + esc(r.carga.etiqueta) + '</span>' +
				(pide.length ? ' <span class="fr-pill" style="border-color:var(--warning)"><i class="fas fa-hand-pointer"></i> Elija ' + esc(pide.map(function (f) { return etiqueta(f.campo).toLowerCase(); }).join(' y ')) + ' arriba para acotar el reporte (ahora muestra todo)</span>' : '') +
				' <span class="fr-muted">Toque una cifra para ver sus movimientos.</span>';
			avisos.innerHTML = r.avisos.map(function (a) { return '<li>' + esc(a) + '</li>'; }).join('');
			avisos.hidden = !r.avisos.length;
			FR.graficas(charts, r);
			FR.tabla(tabla, r, { onCelda: function (c) { FR.detalle({ config: config, reporte: I.reporte.id, ruta: c.ruta, columna: c.columna, titulo: c.titulo }); } });
			// «Pedir al abrir»: la primera vez se abre el selector del primer filtro pendiente.
			if (!preguntado && pide.length) {
				preguntado = true;
				editar(config.filtros.indexOf(pide[0]));
			}
		});
	}

	document.addEventListener('click', function (e) {
		var x = e.target.closest('[data-exportar]');
		if (x) {
			e.preventDefault();
			if (!ultimo) { FR.toast('Espere a que el reporte termine de cargar.', true); return; }
			FR.exportar(x.getAttribute('data-exportar'), { config: config, nombre: I.reporte.nombre, descripcion: I.reporte.descripcion, reporte: I.reporte.id, res: ultimo });
		}
		if (e.target.closest('[data-copiar-enlace]')) {
			e.preventDefault();
			var url = location.origin + enlace();
			var listo = function () { FR.toast('Enlace copiado: quien tenga acceso verá el reporte con estos filtros.'); };
			if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(url).then(listo, function () { window.prompt('Copie el enlace:', url); });
			else window.prompt('Copie el enlace:', url);
		}
	});

	calcular();
})();
