/*
 * Carga masiva por Excel (Núcleo): la ventana que abre cualquier botón [data-cm-abrir].
 * Pasos: 1) plantilla · 2) subir el archivo · 3) revisar qué se crea, qué se actualiza y qué tiene
 * error (el servidor lo prueba todo sin guardar) · 4) guardar y ver el resultado.
 * Rutas y textos llegan en el data-cm-abrir del botón (nucleo::carga-masiva.boton).
 */
(function () {
	'use strict';
	if (window.CargaMasiva) return;

	var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
	var csrf = function () { var m = document.querySelector('meta[name="csrf-token"]'); return m ? m.content : (window.Laravel && window.Laravel.csrfToken) || ''; };
	var n = function (x) { return Number(x || 0).toLocaleString('es-CO'); };
	var ACCION = { creado: ['Nuevo', 'cm-ok'], actualizado: ['Actualiza', 'cm-act'], omitido: ['Sin cambios', 'cm-igual'], error: ['Error', 'cm-mal'] };

	var cfg = null, st = null, raiz = null;

	function post(url, datos) {
		return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: datos })
			.then(function (r) {
				return r.text().then(function (t) {
					var j = null; try { j = t ? JSON.parse(t) : {}; } catch (e) { j = null; }
					if (!r.ok) {
						var m = (j && j.message) || (r.status === 413 ? 'El archivo es muy grande.' : r.status === 419 ? 'La sesión expiró: recargue la página.' : 'Error ' + r.status);
						if (j && j.errors) { var k = Object.keys(j.errors)[0]; if (k) m = j.errors[k][0]; }
						throw new Error(m);
					}
					return j;
				});
			});
	}

	function abrir(c) {
		cfg = c; st = { paso: 1, archivo: null, cargando: false, revision: null, resultado: null, error: null, verTodas: false };
		if (!raiz) {
			raiz = document.createElement('div');
			raiz.className = 'cm-fondo';
			raiz.setAttribute('role', 'dialog');
			raiz.setAttribute('aria-modal', 'true');
			document.body.appendChild(raiz);
			raiz.addEventListener('click', clic);
			raiz.addEventListener('change', function (e) { if (e.target.matches('[data-cm-input]') && e.target.files[0]) subir(e.target.files[0]); });
			raiz.addEventListener('dragover', function (e) { var z = e.target.closest('.cm-zona'); if (z) { e.preventDefault(); z.classList.add('is-sobre'); } });
			raiz.addEventListener('dragleave', function (e) { var z = e.target.closest('.cm-zona'); if (z) z.classList.remove('is-sobre'); });
			raiz.addEventListener('drop', function (e) { var z = e.target.closest('.cm-zona'); if (z) { e.preventDefault(); z.classList.remove('is-sobre'); if (e.dataTransfer.files[0]) subir(e.dataTransfer.files[0]); } });
			document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && raiz.classList.contains('is-abierto') && !st.cargando) cerrar(); });
		}
		raiz.classList.add('is-abierto');
		document.documentElement.classList.add('cm-sin-scroll');
		pintar();
	}
	function cerrar() {
		raiz.classList.remove('is-abierto');
		document.documentElement.classList.remove('cm-sin-scroll');
		if (st && st.resultado && (st.resultado.creados || st.resultado.actualizados)) location.reload();
	}

	function subir(f) {
		if (st.cargando) return;
		if (!/\.(xlsx|xls|csv)$/i.test(f.name)) { st.error = 'Suba un archivo de Excel (.xlsx, .xls) o CSV.'; pintar(); return; }
		if (f.size > 20 * 1024 * 1024) { st.error = 'El archivo pesa más de 20 MB.'; pintar(); return; }
		st.archivo = f; st.cargando = true; st.error = null; st.revision = null; st.paso = 3; pintar();
		var fd = new FormData(); fd.append('archivo', f);
		post(cfg.revisar, fd).then(function (r) { st.revision = r; st.cargando = false; pintar(); })
			.catch(function (e) { st.cargando = false; st.error = e.message; st.paso = 2; pintar(); });
	}
	function confirmar() {
		if (st.cargando || !st.revision) return;
		st.cargando = true; pintar();
		var fd = new FormData(); fd.append('token', st.revision.token);
		post(cfg.confirmar, fd).then(function (r) { st.resultado = r; st.cargando = false; st.paso = 4; pintar(); })
			.catch(function (e) { st.cargando = false; st.error = e.message; pintar(); });
	}

	function clic(e) {
		if (e.target === raiz && !st.cargando) { cerrar(); return; }
		var b = e.target.closest('[data-cm]');
		if (!b) return;
		var a = b.dataset.cm;
		if (a === 'cerrar') { if (!st.cargando) cerrar(); }
		else if (a === 'paso2') { st.paso = 2; st.error = null; pintar(); }
		else if (a === 'elegir') raiz.querySelector('[data-cm-input]').click();
		else if (a === 'otro') { st.paso = 2; st.revision = null; st.resultado = null; st.error = null; pintar(); }
		else if (a === 'guardar') confirmar();
		else if (a === 'todas') { st.verTodas = !st.verTodas; pintar(); }
		else if (a === 'volver') { location.href = b.dataset.url; }
	}

	function pasos() {
		var p = [['Plantilla', 1], ['Subir', 2], ['Revisar', 3], ['Listo', 4]];
		return '<ol class="cm-pasos">' + p.map(function (x) { return '<li class="' + (st.paso === x[1] ? 'is-on' : st.paso > x[1] ? 'is-hecho' : '') + '"><span>' + (st.paso > x[1] ? '✓' : x[1]) + '</span>' + x[0] + '</li>'; }).join('') + '</ol>';
	}

	function cuerpo() {
		var h = '';
		if (st.error) h += '<div class="cm-aviso cm-aviso--mal"><i class="fas fa-triangle-exclamation"></i><span>' + esc(st.error) + '</span></div>';
		if (st.paso === 1) {
			var req = cfg.columnas.filter(function (c) { return c.r; }), otras = cfg.columnas.filter(function (c) { return !c.r; });
			h += '<p class="cm-txt">' + esc(cfg.descripcion) + '</p><p class="cm-txt cm-sutil"><i class="fas fa-rotate"></i> ' + esc(cfg.regla) + '</p>' +
				'<div class="cm-cols"><div><b>Obligatorias</b>' + (req.length ? req.map(function (c) { return '<span class="cm-col cm-col--r">' + esc(c.t) + '</span>'; }).join('') : '<span class="cm-sutil">Ninguna</span>') + '</div>' +
				'<div><b>Opcionales</b>' + otras.map(function (c) { return '<span class="cm-col">' + esc(c.t) + '</span>'; }).join('') + '</div></div>' +
				'<div class="cm-desc"><a class="cm-btn cm-btn--linea" href="' + esc(cfg.plantilla) + '"><i class="fas fa-download"></i> Plantilla vacía</a>' +
				(cfg.conDatos ? '<a class="cm-btn cm-btn--linea" href="' + esc(cfg.conDatos) + '" title="Para corregir o completar lo que ya existe y volver a subirlo"><i class="fas fa-table"></i> Plantilla con los datos actuales</a>' : '') + '</div>' +
				'<p class="cm-txt cm-sutil">La plantilla trae listas desplegables, la ayuda de cada columna (pase el mouse por el título) y una hoja de instrucciones. Puede usar su propio Excel si tiene los mismos títulos.</p>';
		} else if (st.paso === 2) {
			h += '<label class="cm-zona" data-cm="elegir"><i class="fas fa-file-arrow-up"></i><b>Arrastre aquí el Excel o toque para elegirlo</b><span>.xlsx, .xls o .csv · hasta ' + n(cfg.max) + ' filas</span></label>' +
				'<input type="file" accept=".xlsx,.xls,.csv" hidden data-cm-input>' +
				'<p class="cm-txt cm-sutil">Nada se guarda todavía: primero verá qué pasaría con cada fila.</p>';
		} else if (st.paso === 3) {
			if (st.cargando && !st.revision) {
				h += '<div class="cm-carga"><span class="cm-giro"></span><b>Revisando ' + esc(st.archivo ? st.archivo.name : '') + '…</b><span>Se prueba cada fila sin guardar nada.</span></div>';
			} else if (st.revision) {
				var r = st.revision, validas = r.creados + r.actualizados + r.omitidos;
				h += '<div class="cm-arch"><i class="fas fa-file-excel"></i> ' + esc(r.archivo) + ' · ' + n(r.total) + ' fila' + (r.total === 1 ? '' : 's') + '</div>' +
					'<div class="cm-kpis">' + kpi('Nuevos', r.creados, 'cm-ok') + kpi('Se actualizan', r.actualizados, 'cm-act') + (r.omitidos ? kpi('Sin cambios', r.omitidos, 'cm-igual') : '') + kpi('Con error', r.errores, r.errores ? 'cm-mal' : 'cm-igual') + '</div>';
				if (r.ignoradas && r.ignoradas.length) h += '<div class="cm-aviso"><i class="fas fa-circle-info"></i><span>Estas columnas no son de esta carga y no se leen: ' + r.ignoradas.map(esc).join(', ') + '.</span></div>';
				if (r.errores) h += '<div class="cm-aviso cm-aviso--mal"><i class="fas fa-triangle-exclamation"></i><span>' + n(r.errores) + ' fila' + (r.errores === 1 ? ' tiene' : 's tienen') + ' errores y no se ' + (r.errores === 1 ? 'guardará' : 'guardarán') + '. Puede guardar las demás y después descargar un Excel solo con las filas malas para corregirlas, o corregir el archivo y subirlo otra vez.</span></div>';
				var filas = st.verTodas ? r.filas : r.filas.filter(function (f) { return f.accion === 'error'; }).concat(r.filas.filter(function (f) { return f.accion !== 'error'; }).slice(0, 15));
				h += '<div class="cm-tablawrap"><table class="cm-tabla"><thead><tr><th class="n">Fila</th><th>Resultado</th><th>Registro</th><th>Detalle</th></tr></thead><tbody>' +
					filas.map(function (f) {
						var a = ACCION[f.accion] || [f.accion, ''];
						var det = f.accion === 'error' ? Object.keys(f.errores).map(function (k) { return (k === 'Fila' ? '' : '<b>' + esc(k) + ':</b> ') + esc(f.errores[k]); }).join('<br>') : esc(f.mensaje || '');
						return '<tr class="' + (f.accion === 'error' ? 'is-mal' : '') + '"><td class="n">' + f.fila + '</td><td><span class="cm-tag ' + a[1] + '">' + a[0] + '</span></td><td>' + esc(f.ref) + '</td><td>' + det + '</td></tr>';
					}).join('') + '</tbody></table></div>' +
					(r.filas.length > filas.length || st.verTodas ? '<button type="button" class="cm-link" data-cm="todas">' + (st.verTodas ? 'Ver menos' : 'Ver todas las filas revisadas (' + n(r.filas.length) + (r.total > r.filas.length ? ' de ' + n(r.total) : '') + ')') + '</button>' : '');
				if (!validas) h += '<p class="cm-txt cm-sutil">No hay filas para guardar. Corrija el archivo y súbalo otra vez.</p>';
			}
		} else if (st.paso === 4) {
			var x = st.resultado;
			h += '<div class="cm-fin ' + (x.errores ? 'cm-fin--parcial' : '') + '"><i class="fas ' + (x.errores ? 'fa-circle-exclamation' : 'fa-circle-check') + '"></i><b>' + esc(x.mensaje) + '</b></div>' +
				'<div class="cm-kpis">' + kpi('Creados', x.creados, 'cm-ok') + kpi('Actualizados', x.actualizados, 'cm-act') + (x.omitidos ? kpi('Sin cambios', x.omitidos, 'cm-igual') : '') + kpi('Con error', x.errores, x.errores ? 'cm-mal' : 'cm-igual') + '</div>' +
				(x.urlErrores ? '<a class="cm-btn cm-btn--linea" href="' + esc(x.urlErrores) + '"><i class="fas fa-file-excel"></i> Descargar las filas con error para corregirlas</a>' : '');
		}
		return h;
	}
	function kpi(t, v, c) { return '<div class="cm-kpi ' + c + '"><b>' + n(v) + '</b><span>' + t + '</span></div>'; }

	function pie() {
		if (st.paso === 1) return '<button type="button" class="cm-btn cm-btn--linea" data-cm="cerrar">Cancelar</button><button type="button" class="cm-btn" data-cm="paso2">Ya tengo el archivo <i class="fas fa-arrow-right"></i></button>';
		if (st.paso === 2) return '<button type="button" class="cm-btn cm-btn--linea" data-cm="cerrar">Cancelar</button>';
		if (st.paso === 3) {
			var r = st.revision, v = r ? r.creados + r.actualizados + r.omitidos : 0;
			return '<button type="button" class="cm-btn cm-btn--linea" data-cm="otro"' + (st.cargando ? ' disabled' : '') + '>Subir otro archivo</button>' +
				'<button type="button" class="cm-btn" data-cm="guardar"' + (!r || !v || st.cargando ? ' disabled' : '') + '>' + (st.cargando && r ? '<span class="cm-giro cm-giro--s"></span> Guardando…' : '<i class="fas fa-check"></i> Guardar ' + n(v) + ' fila' + (v === 1 ? '' : 's')) + '</button>';
		}
		return '<button type="button" class="cm-btn cm-btn--linea" data-cm="otro">Subir otro archivo</button>' + (st.resultado.volver ? '<button type="button" class="cm-btn" data-cm="volver" data-url="' + esc(st.resultado.volver) + '">Ver los registros</button>' : '<button type="button" class="cm-btn" data-cm="cerrar">Terminar</button>');
	}

	function pintar() {
		raiz.innerHTML = '<div class="cm-caja"><div class="cm-cab"><div class="cm-cab__ic"><i class="' + esc(cfg.icono || 'fas fa-file-excel') + '"></i></div><div><small>Carga masiva</small><h2>' + esc(cfg.titulo) + '</h2></div>' +
			'<button type="button" class="cm-x" data-cm="cerrar" aria-label="Cerrar">&times;</button></div>' + pasos() + '<div class="cm-cuerpo">' + cuerpo() + '</div><div class="cm-pie">' + pie() + '</div></div>';
	}

	window.CargaMasiva = { abrir: abrir };
	document.addEventListener('click', function (e) {
		var b = e.target.closest('[data-cm-abrir]');
		if (!b) return;
		e.preventDefault();
		try { abrir(JSON.parse(b.getAttribute('data-cm-abrir'))); } catch (err) { console.error(err); }
	});
})();
