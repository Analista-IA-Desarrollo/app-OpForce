/*
 * INDEGA nativo · Carga SAP (port de mod-carga.tsx).
 * PDF: el navegador saca los textos con su posición (pdf.js, el PDF no se sube) y Laravel los
 * interpreta (LectorPdfSap / LectorPdfMbt). Excel: se sube y lo lee Laravel (LectorExcelSap).
 * Arriba, el estado del turno (marbetes pendientes por familia, rutas, Cargue T2 y siguiente paso). Luego:
 * vista previa (ResumenCargaServicio::previa: familia y camión de cada marbete, repetidos) → Confirmar →
 * se crean familias y marbetes (ImportadorSap). Abajo, el historial de cargas con su avance.
 */
(function () {
	'use strict';
	var IDG = window.IDG, P = IDG.panel, esc = IDG.esc, I = IDG.I, base = P.cfg.rutas.base;
	var PDFJS = P.cfg.rutas.pdfjs + '/pdf.min.mjs', WORKER = P.cfg.rutas.pdfjs + '/pdf.worker.min.mjs';
	var ui = { archivos: [], leyendo: false, confirmando: false, resultado: null, error: null, arrastre: false, turno: null, cargas: null, previa: null, previaHuella: null };
	var sec = 0;

	P.vista.innerHTML = '<div style="display:grid;gap:16px" id="c-raiz"></div><input type="file" id="c-input" accept=".pdf,.xlsx,.xls,.csv,application/pdf" multiple style="display:none">';

	// ─── Lectura ──────────────────────────────────────────────────────────
	var pdfjs = null;
	function cargarPdfjs() {
		if (pdfjs) return Promise.resolve(pdfjs);
		return import(PDFJS).then(function (m) { m.GlobalWorkerOptions.workerSrc = WORKER; pdfjs = m; return m; });
	}
	/** Textos del PDF con su posición, en coordenadas de la hoja tal como se ve (igual que extraerItemsPdf). */
	function extraerItems(buffer) {
		return cargarPdfjs().then(function (lib) {
			return lib.getDocument({ data: new Uint8Array(buffer), isEvalSupported: false, verbosity: 0 }).promise.then(function (doc) {
				var out = [], p = 0;
				var sig = function () {
					if (++p > doc.numPages) { doc.destroy(); return out; }
					return doc.getPage(p).then(function (page) {
						var vp = page.getViewport({ scale: 1 });
						return page.getTextContent().then(function (tc) {
							tc.items.forEach(function (it) {
								if (!('str' in it)) return;
								var s = it.str.replace(/\s+/g, ' ').trim(); if (!s) return;
								var m = lib.Util.transform(vp.transform, it.transform);
								out.push([s, Math.round(m[4] * 10) / 10, Math.round((vp.height - m[5]) * 10) / 10, p]);
							});
							return sig();
						});
					});
				};
				return sig();
			});
		});
	}

	function leerArchivo(a) {
		var esPdf = /\.pdf$/i.test(a.nombre) || a.file.type === 'application/pdf';
		if (!esPdf) {
			var fd = new FormData(); fd.append('archivo', a.file);
			return IDG.api(base + '/carga/leer', fd);
		}
		var buffer = null, avisoOcr = null;
		return a.file.arrayBuffer().then(function (b) { buffer = b; return extraerItems(b.slice(0)); }).then(function (items) {
			if (!items.length) throw new Error('El PDF no tiene texto legible. Si es un escaneo (foto), pide a SAP el PDF original del formulario de marbetes.');
			// Formato MBT: la placa, la ruta y el pallet del pie vienen dibujados → se leen con OCR aquí mismo.
			var paginas = esMbt(items) ? paginasConPie(items) : [];
			var pies = paginas.length ? leerPiesOcr(buffer, paginas, function (h, t) { a.progreso = 'Leyendo el pie de las hojas (OCR) ' + h + '/' + t + '…'; pintar(); })
				.catch(function () { avisoOcr = 'No se pudo leer la letra grande del pie (placa, ruta y pallet). Los marbetes se cargan sin ruta ni pallet: revísalos.'; return {}; }) : Promise.resolve(null);
			return pies.then(function (p) { a.progreso = null; return IDG.api(base + '/carga/leer', p ? { nombre: a.nombre, items: items, pies: p } : { nombre: a.nombre, items: items }); });
		}).then(function (r) {
			if (avisoOcr) r.avisos.unshift(avisoOcr);
			return r;
		});
	}

	// ─── OCR del pie MBT (port de ocr-pie.ts) ─────────────────────────────
	/** Fracción de la hoja (desde abajo) donde está la letra grande del pie. */
	var FRANJA_PIE = 0.24, TESS = P.cfg.rutas.tesseract;
	function esMbt(items) {
		if (items.some(function (i) { return /^Ruta\s*\/\s*Trans/i.test(i[0]); })) return false;
		var s = {}; items.forEach(function (i) { s[i[0]] = 1; });
		return (s.Camas && s.Sobra) || (s.CARGA && (s['VEHÍCULO'] || s.VEHICULO));
	}
	/** Páginas que son marbetes de pallet (las que necesitan OCR del pie). */
	function paginasConPie(items) {
		var p = {}; items.forEach(function (i) { if (i[0] === 'Camas') p[i[3]] = 1; });
		return Object.keys(p).map(Number).sort(function (a, b) { return a - b; });
	}
	var tesseract = null;
	function cargarTesseract() {
		if (window.Tesseract) return Promise.resolve(window.Tesseract);
		if (tesseract) return tesseract;
		tesseract = new Promise(function (ok, mal) {
			var sc = document.createElement('script'); sc.src = TESS + '/tesseract.min.js';
			sc.onload = function () { ok(window.Tesseract); }; sc.onerror = function () { tesseract = null; mal(new Error('No se pudo cargar el OCR')); };
			document.head.appendChild(sc);
		});
		return tesseract;
	}
	/** Dibuja solo la franja de abajo de cada hoja y la lee con Tesseract (A-Z, 0-9 y «-»). Todo en el navegador. */
	function leerPiesOcr(buffer, paginas, progreso) {
		var out = {}, doc = null, worker = null;
		return Promise.all([cargarPdfjs(), cargarTesseract()]).then(function (libs) {
			var T = libs[1];
			return libs[0].getDocument({ data: new Uint8Array(buffer.slice(0)), isEvalSupported: false, verbosity: 0 }).promise.then(function (d) {
				doc = d;
				return T.createWorker('eng', 1, { workerPath: TESS + '/worker.min.js', corePath: TESS + '/', langPath: TESS + '/' });
			}).then(function (w) {
				worker = w;
				return w.setParameters({ tessedit_char_whitelist: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789-', tessedit_pageseg_mode: T.PSM.SINGLE_BLOCK });
			}).then(function () {
				var canvas = document.createElement('canvas'), ctx = canvas.getContext('2d', { willReadFrequently: true }), hechas = 0;
				if (!ctx) throw new Error('El navegador no permite dibujar el PDF para leer el pie de los marbetes.');
				return paginas.reduce(function (cadena, p) {
					return cadena.then(function () {
						return doc.getPage(p).then(function (page) {
							var vp = page.getViewport({ scale: 1 }), alto = Math.ceil(vp.height * FRANJA_PIE), desde = Math.floor(vp.height - alto);
							canvas.width = Math.ceil(vp.width); canvas.height = alto;
							ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, canvas.width, canvas.height);
							return page.render({ canvasContext: ctx, viewport: vp, transform: [1, 0, 0, 1, 0, -desde] }).promise;
						}).then(function () { return worker.recognize(canvas); })
							.then(function (r) { out[p] = r.data.text.trim().split(/\n+/).join(' | '); }, function () { out[p] = ''; })
							.then(function () { progreso(++hechas, paginas.length); });
					});
				}, Promise.resolve());
			});
		}).then(function () { return out; }).finally(function () { if (worker) worker.terminate(); if (doc) doc.destroy(); });
	}

	function procesarCola() {
		if (ui.leyendo) return;
		var a = ui.archivos.find(function (x) { return x.estado === 'cola'; });
		if (!a) { pedirPrevia(); pintar(); return; }
		ui.leyendo = true; a.estado = 'leyendo'; pintar();
		leerArchivo(a).then(function (r) {
			a.estado = 'ok'; a.tipo = r.tipo; a.rows = r.rows || []; a.avisos = r.avisos || []; a.skipped = r.skipped || 0; a.marbetes = r.marbetes || 0;
			// Cada fila sabe de qué archivo vino (la vista previa avisa por archivo y la carga guarda el nombre).
			a.rows.forEach(function (x) { if (!x.archivo) x.archivo = a.nombre; });
			if (!a.rows.length) { a.estado = 'error'; a.error = r.tipo === 'pdf' ? 'No se reconoció ningún marbete en el PDF.' : 'No se encontraron filas válidas (revisa que tenga Zona, Código, Descripción y Cantidad).'; }
		}).catch(function (e) { a.estado = 'error'; a.error = e.message; })
			.finally(function () { ui.leyendo = false; procesarCola(); });
	}

	function agregar(lista) {
		ui.resultado = null; ui.error = null;
		Array.prototype.forEach.call(lista || [], function (f) {
			var huella = f.name + '|' + f.size + '|' + f.lastModified;
			if (ui.archivos.some(function (a) { return a.huella === huella; })) return;
			ui.archivos.push({ id: ++sec, huella: huella, nombre: f.name, tamano: f.size, file: f, estado: 'cola', rows: [], avisos: [], skipped: 0 });
		});
		procesarCola();
	}

	function listos() { return ui.archivos.filter(function (a) { return a.estado === 'ok'; }); }
	function filas() { return [].concat.apply([], listos().map(function (a) { return a.rows; })); }

	// ─── Datos del servidor ───────────────────────────────────────────────
	/** Estado del turno + historial (se vuelve a pedir con cada cambio en vivo de la bodega). */
	var pidiendo = false, otraVez = false;
	function pedirResumen() {
		if (pidiendo) { otraVez = true; return; }
		pidiendo = true;
		IDG.api(base + '/carga/historial').then(function (r) { ui.turno = r.turno; ui.cargas = r.cargas || []; ui.errorResumen = null; })
			.catch(function (e) { ui.errorResumen = e.message; })
			.finally(function () { pidiendo = false; pintar(); if (otraVez) { otraVez = false; pedirResumen(); } });
	}

	/** Vista previa: a qué familia y camión va cada marbete, repetidos y productos sin maestro. No guarda nada. */
	var previaSec = 0;
	function pedirPrevia() {
		var ls = listos(), rows = filas();
		var huella = ls.map(function (a) { return a.id; }).join(',');
		if (!rows.length) { ui.previa = null; ui.previaHuella = null; return; }
		if (huella === ui.previaHuella) return;
		ui.previaHuella = huella; ui.previa = null; ui.previaError = null; ui.previaCargando = true;
		var n = ++previaSec;
		IDG.api(base + '/carga/previa', { rows: rows, archivos: ls.map(function (a) { return a.nombre; }) }).then(function (r) {
			if (n === previaSec) ui.previa = r;
		}).catch(function (e) { if (n === previaSec) ui.previaError = e.message; })
			.finally(function () { if (n === previaSec) { ui.previaCargando = false; pintar(); } });
	}

	// ─── Piezas ───────────────────────────────────────────────────────────
	var COL = { pend: 'var(--s-paused)', curso: 'var(--s-active)', listo: 'var(--s-done)' };
	var SERIES = ['#2a78d6', '#eb6834', '#1baf7a', '#eda100', '#e87ba4', '#008300', '#4a3aa7', '#e34948'];
	var colorFam = {};
	function color(cod) {
		if (!colorFam[cod]) colorFam[cod] = SERIES[Object.keys(colorFam).length % SERIES.length];
		return colorFam[cod];
	}
	function pl(n, uno, varios) { return IDG.n(n) + ' ' + (n === 1 ? uno : varios); }
	function fechaHora(ms) { return ms ? new Date(ms).toLocaleString('es-CO', { weekday: 'short', day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' }) : '—'; }
	/** Barra apilada listos / en curso / pendientes. */
	function barra(a, alto) {
		var t = Math.max(1, (a.listos || 0) + (a.enCurso || 0) + (a.pendientes || 0));
		var seg = function (v, c, tit) { return v ? '<i style="width:' + (v / t * 100) + '%;background:' + c + '" title="' + tit + ': ' + v + '"></i>' : ''; };
		return '<div class="cg-barra" style="height:' + (alto || 8) + 'px">' + seg(a.listos, COL.listo, 'Listos') + seg(a.enCurso, COL.curso, 'En curso') + seg(a.pendientes, COL.pend, 'Pendientes') + '</div>';
	}
	function leyenda(a, cerrada) {
		var p = [];
		if (a.pendientes) p.push('<span><i style="background:' + COL.pend + '"></i>' + (cerrada ? IDG.n(a.pendientes) + ' sin armar' : pl(a.pendientes, 'pendiente', 'pendientes')) + '</span>');
		if (a.enCurso) p.push('<span><i style="background:' + COL.curso + '"></i>' + IDG.n(a.enCurso) + ' en curso</span>');
		if (a.listos) p.push('<span><i style="background:' + COL.listo + '"></i>' + pl(a.listos, 'listo', 'listos') + '</span>');
		if (a.cancelados) p.push('<span>' + pl(a.cancelados, 'cancelado', 'cancelados') + '</span>');
		return '<div class="cg-ley">' + p.join('') + '</div>';
	}
	function num(n, l, c, sub) {
		return '<div class="cg-num"><div class="cg-num-n mono"' + (c ? ' style="color:' + c + '"' : '') + '>' + n + '</div><div class="cg-num-l">' + l + '</div>' + (sub ? '<div class="cg-num-s">' + sub + '</div>' : '') + '</div>';
	}
	function aviso(tono, titulo, cuerpo) {
		return '<div class="cg-aviso ' + tono + '"><div class="cg-aviso-t">' + (tono === 'ok' ? I.check : I.alert) + ' ' + titulo + '</div>' + (cuerpo ? '<div class="cg-aviso-b">' + cuerpo + '</div>' : '') + '</div>';
	}
	function lista(items, max) {
		max = max || 8;
		return '<ul class="cg-ul">' + items.slice(0, max).map(function (x) { return '<li>' + esc(x) + '</li>'; }).join('') + (items.length > max ? '<li class="cg-mas">… y ' + (items.length - max) + ' más</li>' : '') + '</ul>';
	}

	// ─── 1. Estado del turno ──────────────────────────────────────────────
	function siguientePaso(t, b, asignados, famSinArm) {
		var mod = P.cfg.rutas.modulo;
		if (b.jornadaActiva && b.vencida) return { n: 3, tono: 'warn', t: 'El turno ya terminó', d: 'Finaliza la jornada en Usuarios: se archivan los marbetes del turno y quedan las familias en cero para el siguiente.', btn: 'Ir a finalizar la jornada', href: mod + '/usuarios' };
		if (b.jornadaActiva && b.jornadaPausedAt) return { n: 4, tono: 'warn', t: 'Jornada en pausa', d: 'Reanúdala en Usuarios cuando el equipo vuelva.', btn: 'Ir a reanudar', href: mod + '/usuarios' };
		if (b.jornadaActiva) return { n: 4, tono: 'ok', t: 'Jornada en curso', d: 'Los armadores ya están tomando los marbetes de su familia. Si llega otro PDF, cárgalo aquí y entra a la misma cola.', btn: 'Ver operación en vivo', href: mod + '/envivo' };
		if (!t.pendientes) return { n: 1, tono: 'info', t: 'Carga los marbetes del turno', d: 'Sube el PDF de marbetes de SAP (o el Excel). Puedes hacerlo desde la noche anterior: sirven para el turno que viene.', btn: 'Seleccionar archivos', acc: 'elegir' };
		if (!asignados) return { n: 2, tono: 'info', t: 'Asigna familias a los armadores', d: 'Cada armador trabaja en una familia. Asígnalas en Usuarios; ahí mismo está el botón para iniciar la jornada.', btn: 'Asignar familias', href: mod + '/usuarios' };
		return { n: 3, tono: 'info', t: 'Todo listo para iniciar la jornada', d: famSinArm.length ? 'Ojo: ' + famSinArm.length + ' familia' + (famSinArm.length === 1 ? '' : 's') + ' con marbetes no tiene' + (famSinArm.length === 1 ? '' : 'n') + ' armador (' + famSinArm.map(function (f) { return f.codigo; }).join(', ') + '). Puedes iniciar igual y asignarlas después.' : 'Elige el turno e inicia en Usuarios.', btn: 'Iniciar jornada', href: mod + '/usuarios' };
	}

	function pintarTurno() {
		var t = ui.turno, e = P.estado || {}, b = e.bodega || {};
		if (!t) return P.caja('Turno actual', '<div class="cg-vacio">' + (ui.errorResumen ? esc(ui.errorResumen) : '<span class="carga-spin"></span> Revisando los marbetes del turno…') + '</div>');
		var arms = P.armadores(), porFam = {};
		arms.forEach(function (a) { if (a.zonaAsignadaId) (porFam[a.zonaAsignadaId] = porFam[a.zonaAsignadaId] || []).push(a); });
		var asignados = arms.filter(function (a) { return a.zonaAsignadaId; }).length;
		var famSinArm = t.familias.filter(function (f) { return f.pendientes > 0 && !porFam[f.id]; });
		var paso = siguientePaso(t, b, asignados, famSinArm);

		var pasos = [['Cargar marbetes', t.marbetes > 0], ['Asignar familias', asignados > 0], ['Iniciar jornada', !!b.jornadaActiva]];
		var h = '<div class="cg-pasos">' + pasos.map(function (p, i) {
			var est = p[1] ? 'hecho' : (paso.n === i + 1 ? 'ahora' : '');
			return '<div class="cg-paso ' + est + '"><span class="cg-paso-n">' + (p[1] ? '✓' : i + 1) + '</span><span>' + p[0] + '</span></div>';
		}).join('<span class="cg-paso-l"></span>') + '</div>';

		h += '<div class="cg-sig ' + paso.tono + '"><div style="flex:1;min-width:200px"><div class="cg-sig-t">' + esc(paso.t) + '</div><div class="cg-sig-d">' + esc(paso.d) + '</div></div>' +
			(paso.href ? '<a class="btn primary" href="' + paso.href + '">' + esc(paso.btn) + ' →</a>' : '<button class="btn primary" data-op data-acc="' + paso.acc + '">' + I.file + ' ' + esc(paso.btn) + '</button>') + '</div>';

		if (t.marbetes) {
			h += '<div class="cg-nums">' +
				num(IDG.n(t.pendientes), 'marbetes pendientes', t.pendientes ? 'var(--accent)' : null, 'de ' + IDG.n(t.marbetes) + ' del turno') +
				num(IDG.n(t.unidadesPendientes), 'unidades por armar', null, IDG.n(t.unidades) + ' en total') +
				num(IDG.n(t.rutas), t.rutas === 1 ? 'ruta (camión)' : 'rutas (camiones)') +
				num(IDG.n(t.listos), 'listos', t.listos ? 'var(--s-done)' : null, t.enCurso ? IDG.n(t.enCurso) + ' en curso' : '') + '</div>' +
				'<div style="padding:0 16px">' + barra(t, 10) + leyenda(t) + '</div>';
			// Por familia
			h += '<div class="cg-sub">Por familia</div><div class="cg-fams">' + t.familias.map(function (f) {
				var a = porFam[f.id] || [];
				return '<div class="cg-fam"><div class="cg-fam-h"><i class="cg-dot" style="background:' + color(f.codigo) + '"></i><b title="' + esc(f.nombre || '') + '">' + esc(f.nombre || f.codigo || '—') + '</b>' +
					'<span class="mono cg-fam-n">' + IDG.n(f.pendientes) + '<small>/' + IDG.n(f.marbetes) + '</small></span></div>' + barra(f, 6) +
					'<div class="cg-fam-p"><span>' + IDG.n(f.unidadesPendientes) + ' und pendientes</span>' +
					(a.length ? '<span class="cg-tag ok" title="' + esc(a.map(function (x) { return x.name || x.nombre || ''; }).join(', ')) + '">' + I.users + ' ' + pl(a.length, 'armador', 'armadores') + '</span>'
						: f.pendientes ? '<span class="cg-tag warn">Sin armador</span>' : '') + '</div></div>';
			}).join('') + '</div>';
			h += pintarT2(t.t2, t.rutas);
		}
		h += '<div class="cg-nota">' + I.bulb + ' Los marbetes sin archivar son del turno que viene, aunque se hayan cargado la noche anterior. Se archivan al <b>finalizar la jornada</b>.</div>';
		return P.caja('Turno actual', h, b.jornadaActiva ? (b.jornadaPausedAt ? 'Jornada en pausa' : 'Jornada en curso') : 'Jornada sin iniciar');
	}

	function pintarT2(t2, rutas) {
		if (!t2 || !t2.hayTablero) return '<div class="cg-t2"><span class="cg-tag">Cargue T2</span> No hay tablero de Cargue T2 para hoy: los marbetes se arman en el orden de cada familia.</div>';
		var cuadra = !t2.fuera.length;
		var h = '<div class="cg-t2"><span class="cg-tag ' + (cuadra ? 'ok' : 'warn') + '">Cargue T2</span> ' +
			(cuadra ? 'Cuadra: las <b>' + IDG.n(rutas) + '</b> rutas de los marbetes están en el tablero de hoy.'
				: '<b>' + IDG.n(t2.enTablero) + ' de ' + IDG.n(rutas) + '</b> rutas están en el tablero de hoy. <b>' + t2.fuera.length + '</b> no aparece' + (t2.fuera.length === 1 ? '' : 'n') + ' y se arma' + (t2.fuera.length === 1 ? '' : 'n') + ' al final («Sin T2»):') +
			(cuadra ? '' : '<div class="cg-chips">' + t2.fuera.slice(0, 30).map(function (r) { return '<span class="cg-chip warn mono">' + esc(r) + '</span>'; }).join('') + (t2.fuera.length > 30 ? '<span class="cg-chip">+' + (t2.fuera.length - 30) + '</span>' : '') + '</div>');
		if (t2.sinMarbetes && t2.sinMarbetes.length) {
			h += '<div class="cg-t2-s">El tablero tiene <b>' + t2.sinMarbetes.length + '</b> ruta' + (t2.sinMarbetes.length === 1 ? '' : 's') + ' sin despachar que no tiene' + (t2.sinMarbetes.length === 1 ? '' : 'n') + ' marbetes aquí (pueden ser de otra bodega o faltar su PDF). ' +
				'<button class="cg-link" data-acc="ver-t2">' + (ui.verT2 ? 'Ocultar' : 'Ver cuáles') + '</button>' +
				(ui.verT2 ? '<div class="cg-chips">' + t2.sinMarbetes.map(function (r) { return '<span class="cg-chip mono">' + esc(r) + '</span>'; }).join('') + '</div>' : '') + '</div>';
		}
		return h + '</div>';
	}

	// ─── 2. Subir archivos ────────────────────────────────────────────────
	function pintarSubir() {
		var paso = function (n, t, d) { return '<div class="carga-step"><span class="carga-step-n">' + n + '</span><div><div class="carga-step-t">' + t + '</div><div class="carga-step-d">' + d + '</div></div></div>'; };
		var repetidos = {};
		((ui.previa && ui.previa.archivosRepetidos) || []).forEach(function (r) { repetidos[r.archivo] = r; });
		var h = '<div style="padding:16px">' +
			'<div class="drop" id="c-drop" style="' + (ui.arrastre ? 'border-color:var(--accent);background:var(--accent-soft)' : '') + '"><div class="di">' + I.upload + '</div><h4>Arrastra aquí los PDF de marbetes de SAP (o el Excel)</h4>' +
			'<p>' + (ui.leyendo ? 'Leyendo archivos… puedes seguir agregando más.' : 'Puedes elegir varios a la vez: se leen uno tras otro y se cargan todos juntos. Nada se guarda hasta que confirmes.') + '</p>' +
			'<div class="btns" data-op><button class="btn primary" data-acc="elegir">' + I.file + ' ' + (ui.archivos.length ? 'Agregar más archivos' : 'Seleccionar archivos') + '</button>' +
			'<a class="btn" href="' + base + '/carga/plantilla">' + I.upload.replace('<svg ', '<svg style="transform:rotate(180deg)" ') + ' Plantilla Excel</a></div></div>';

		if (ui.archivos.length) {
			var ls = listos(), err = ui.archivos.filter(function (a) { return a.estado === 'error'; }).length;
			h += '<div class="carga-files"><div class="carga-files-h"><b>' + pl(ui.archivos.length, 'archivo', 'archivos') + '</b><span>' + IDG.n(ls.length) + ' leído' + (ls.length === 1 ? '' : 's') + (ui.leyendo ? ' · leyendo…' : '') + (err ? ' · ' + err + ' con error' : '') + '</span>' +
				(!ui.confirmando ? '<button class="btn sm" style="margin-left:auto" data-acc="quitar-todos">Quitar todos</button>' : '') + '</div>' +
				ui.archivos.map(function (a) {
					var rep = repetidos[a.nombre];
					var und = a.rows.reduce(function (s, r) { return s + (+r.cantidad || 0); }, 0);
					var d = a.estado === 'cola' ? 'En cola' : a.estado === 'leyendo' ? esc(a.progreso || 'Leyendo…') : a.estado === 'error' ? '<span style="color:var(--s-not)">' + esc(a.error) + '</span>'
						: (a.tipo === 'pdf' ? pl(a.marbetes, 'marbete', 'marbetes') + ' · ' : '') + pl(a.rows.length, 'línea', 'líneas') + ' · ' + IDG.n(und) + ' und' +
							(a.avisos.length ? ' · <span style="color:var(--s-active)">' + pl(a.avisos.length, 'aviso', 'avisos') + '</span>' : '');
					if (rep) d += '<div class="cg-rep">' + I.alert + ' Ya se cargó un archivo con este nombre en este turno (' + esc(rep.archivoPrevio) + ', ' + esc(IDG.relTime(rep.fecha)) + (rep.por ? ' por ' + esc(rep.por) : '') + ', ' + pl(rep.marbetes, 'marbete', 'marbetes') + '). Si es el mismo, quítalo para no duplicar.</div>';
					return '<div class="carga-file ' + a.estado + (rep ? ' cg-file-rep' : '') + '"><span class="carga-file-ic">' + (a.estado === 'ok' ? (rep ? '!' : '✓') : a.estado === 'error' ? '!' : a.estado === 'leyendo' ? '<span class="carga-spin"></span>' : '…') + '</span>' +
						'<div class="carga-file-b"><div class="carga-file-n">' + esc(a.nombre) + '</div><div class="carga-file-d">' + d + '</div></div>' +
						(!ui.confirmando ? '<button class="carga-file-x" title="Quitar" data-acc="quitar" data-id="' + a.id + '">×</button>' : '') + '</div>';
				}).join('') + '</div>';
		}
		if (ui.error) h += aviso('mal', 'No se pudo guardar la carga', esc(ui.error));
		h += '<button class="cg-link" style="margin-top:12px" data-acc="ayuda">' + I.bulb + ' ' + (ui.ayuda ? 'Ocultar cómo funciona' : '¿Cómo funciona la carga?') + '</button>';
		if (ui.ayuda) {
			h += '<div class="cg-ayuda">Subes el <b>PDF de marbetes</b> que imprime SAP (tal cual te lo envían) o el Excel. El sistema identifica la <b>familia</b> de cada marbete por sus productos (SKU y patrones configurados), crea las familias que no existan y genera un marbete por cada pallet/ruta. También lee el <b>formato MBT</b> (una hoja por marbete, con la familia arriba a la derecha); las hojas de resumen por camión (HC) quedan en la familia <b>Varios</b>.' +
				'<div class="carga-steps">' + paso(1, 'Sube los archivos', 'Varios PDF a la vez, o el Excel con Zona, Código, Descripción y Cantidad (usa la plantilla).') +
				paso(2, 'Revisa la vista previa', 'Cuántos marbetes van a cada familia y a cada camión, y los avisos: hojas que no se leyeron, archivos repetidos, productos nuevos.') +
				paso(3, 'Confirma', 'Se crean los marbetes, listos para que los armadores los tomen en su familia.') + '</div></div>';
		}
		return P.caja('Subir marbetes de SAP', h + '</div>', 'PDF de marbetes o Excel (.xlsx)');
	}

	// ─── 3. Vista previa ──────────────────────────────────────────────────
	/** Avisos del lector agrupados por tipo, para que se entiendan de un vistazo. */
	function avisosLectura() {
		var g = { omitidas: [], descuadre: [], faltan: [], repetidas: [], otros: [] }, varios = listos().length > 1;
		listos().forEach(function (a) {
			a.avisos.forEach(function (t) {
				var x = (varios ? a.nombre + ': ' : '') + t;
				if (/se omiti/i.test(t)) g.omitidas.push(x);
				else if (/suma .* (dice|pero)/i.test(t)) g.descuadre.push(x);
				else if (/falta(r)? una hoja|solo trae/i.test(t)) g.faltan.push(x);
				else if (/repetid/i.test(t)) g.repetidas.push(x);
				else g.otros.push(x);
			});
		});
		var h = '';
		if (g.omitidas.length) h += aviso('mal', pl(g.omitidas.length, 'hoja no se pudo leer', 'hojas no se pudieron leer') + ' (no se cargan)', lista(g.omitidas));
		if (g.faltan.length) h += aviso('warn', 'Puede faltar alguna hoja', lista(g.faltan));
		if (g.descuadre.length) h += aviso('warn', pl(g.descuadre.length, 'marbete no cuadra', 'marbetes no cuadran') + ' con el total del PDF', lista(g.descuadre));
		if (g.repetidas.length) h += aviso('info', 'Hojas repetidas dentro del PDF (se tomaron una sola vez)', lista(g.repetidas));
		if (g.otros.length) h += aviso('warn', 'Revisa', lista(g.otros));
		return h;
	}

	function pintarPrevia() {
		var rows = filas();
		if (!rows.length) return '';
		var pv = ui.previa, skipped = listos().reduce(function (s, a) { return s + (a.skipped || 0); }, 0);
		var h = '<div style="padding:16px">';
		if (!pv) {
			h += ui.previaError ? aviso('warn', 'No se pudo armar la vista previa', esc(ui.previaError) + '. Puedes confirmar igual; abajo están las líneas leídas.')
				: '<div class="cg-vacio"><span class="carga-spin"></span> ' + (ui.leyendo ? 'Esperando que terminen de leer los archivos…' : 'Armando la vista previa…') + '</div>';
		} else {
			var nuevas = pv.familias.filter(function (f) { return f.nueva; });
			var fuera = pv.camiones.filter(function (c) { return c.t2 === false; });
			h += '<div class="cg-nums" style="padding:0;margin-bottom:14px">' + num(IDG.n(pv.marbetes), 'marbetes', 'var(--accent)') + num(IDG.n(pv.unidades), 'unidades') +
				num(IDG.n(pv.camiones.length), pv.camiones.length === 1 ? 'ruta (camión)' : 'rutas (camiones)') +
				num(IDG.n(pv.familias.length), pv.familias.length === 1 ? 'familia' : 'familias', null, nuevas.length ? nuevas.length + ' nueva' + (nuevas.length === 1 ? '' : 's') : '') + '</div>';
			// Repetidos (avisa, no bloquea)
			pv.archivosRepetidos.forEach(function (r) {
				h += aviso('mal', 'Este archivo parece ya cargado: ' + esc(r.archivo), 'En este turno ya se cargó <b>' + esc(r.archivoPrevio) + '</b> ' + esc(IDG.relTime(r.fecha)) + (r.por ? ' por ' + esc(r.por) : '') + ' (' + pl(r.marbetes, 'marbete', 'marbetes') + '). Si es el mismo archivo, quítalo de la lista; si es otro distinto con el mismo nombre, puedes confirmar.');
			});
			if (pv.repetidos.n) {
				h += aviso(pv.repetidos.n >= pv.marbetes ? 'mal' : 'warn', pl(pv.repetidos.n, 'marbete ya está', 'marbetes ya están') + ' en el turno (misma familia, ruta y pallet)',
					'Si confirmas se crean otra vez y los armadores los verán dobles. Ejemplos: ' + pv.repetidos.ejemplos.map(esc).join(' · ') + (pv.repetidos.n > pv.repetidos.ejemplos.length ? ' …' : ''));
			}
			h += avisosLectura();
			if (nuevas.length) h += aviso('info', pl(nuevas.length, 'familia nueva', 'familias nuevas') + ' se creará' + (nuevas.length === 1 ? '' : 'n'), nuevas.map(function (f) { return '<b>' + esc(f.nombre || f.codigo) + '</b>'; }).join(', ') + '. Si debían ir en una familia que ya existe, revisa las reglas de SKU de esa familia en <b>Familias</b>.');
			if (pv.sinMaestro && pv.sinMaestro.n) h += aviso('info', pl(pv.sinMaestro.n, 'producto no está', 'productos no están') + ' en el maestro', 'Se agregarán solos al maestro de Inventario al confirmar. Ejemplos: ' + pv.sinMaestro.ejemplos.map(esc).join(' · '));
			if (pv.sinRuta) h += aviso('warn', pl(pv.sinRuta, 'marbete sin ruta ni camión', 'marbetes sin ruta ni camión'), 'Se cargan, pero no se pueden ordenar por el Cargue T2 ni agrupar por camión.');
			if (skipped) h += aviso('warn', pl(skipped, 'fila del Excel se ignoró', 'filas del Excel se ignoraron'), 'No tenían zona o código.');

			// Por familia
			var maxU = Math.max.apply(null, [1].concat(pv.familias.map(function (f) { return f.unidades; })));
			h += '<div class="cg-cols"><div><div class="cg-sub" style="padding:0">Por familia</div><div class="cg-bl">' + pv.familias.map(function (f) {
				return '<div class="cg-bl-i"><span class="cg-bl-l"><i class="cg-dot" style="background:' + color(f.codigo) + '"></i>' + esc(f.nombre || f.codigo) + (f.nueva ? ' <span class="cg-tag info">nueva</span>' : '') + '</span>' +
					'<span class="cg-bl-v mono">' + pl(f.marbetes, 'marbete', 'marbetes') + ' · ' + IDG.n(f.unidades) + ' und</span>' +
					'<span class="cg-bl-t"><i style="width:' + (f.unidades / maxU * 100) + '%;background:' + color(f.codigo) + '"></i></span></div>';
			}).join('') + '</div></div>';
			// Por camión
			h += '<div><div class="cg-sub" style="padding:0">Por camión' + (fuera.length ? ' <span class="cg-tag warn">' + fuera.length + ' fuera del T2</span>' : '') + '</div><div class="cg-cams">' + (pv.camiones.length ? pv.camiones.map(function (c) {
				var t2 = c.t2 === null ? '' : c.t2 ? '<span class="cg-tag ok" title="Cargue T2 de hoy">#' + esc(c.t2.orden) + ' · ' + esc(c.t2.anden) + '</span>' : '<span class="cg-tag warn" title="Esta ruta no está en el tablero de Cargue T2 de hoy">Sin T2</span>';
				return '<div class="cg-cam' + (c.t2 === false ? ' fuera' : '') + '"><div class="cg-cam-h"><b class="mono">' + esc(c.etiqueta) + '</b>' + t2 + '</div>' +
					'<div class="cg-cam-d">' + (c.placa ? '<span class="mono">' + esc(c.placa) + '</span> · ' : '') + pl(c.marbetes, 'marbete', 'marbetes') + ' · ' + IDG.n(c.unidades) + ' und</div></div>';
			}).join('') : '<div class="cg-vacio">Los marbetes no traen ruta ni camión.</div>') + '</div></div></div>';
		}

		// Detalle línea por línea (plegado)
		h += '<button class="cg-link" style="margin-top:14px" data-acc="lineas">' + (ui.verLineas ? 'Ocultar' : 'Ver') + ' las ' + IDG.n(rows.length) + ' líneas leídas</button>';
		if (ui.verLineas) {
			var max = 1500;
			h += '<div class="cg-lineas"><table class="tbl"><thead><tr><th>Familia (archivo)</th><th>Código</th><th>Descripción</th><th style="text-align:right">Cantidad</th><th>Pallet</th><th>Ruta / Camión</th></tr></thead><tbody>' +
				rows.slice(0, max).map(function (r) {
					return '<tr><td class="mono" style="font-weight:600">' + esc(r.familiaFija && r.familia ? r.familia : r.zona) + (r.etiqueta ? '<span class="mono" style="margin-left:6px;font-size:10px;opacity:.7">' + esc(r.etiqueta) + '</span>' : '') + '</td><td class="mono">' + esc(r.codigo) + '</td><td>' + esc(r.descripcion) + '</td>' +
						'<td class="mono" style="text-align:right">' + esc(r.cantidad) + (r.camas ? '<div style="font-size:11px;opacity:.7">' + r.camas + ' cama' + (r.camas === 1 ? '' : 's') + ' + ' + (r.sobra || 0) + '</div>' : '') + '</td>' +
						'<td class="mono">' + (r.pallet ? esc(r.pallet) + (r.palletTotal ? ' de ' + esc(r.palletTotal) : '') : '—') + '</td>' +
						'<td class="mono" style="font-size:12px">' + (r.rutaNombre ? '<b>' + esc(r.rutaNombre) + ' · </b>' : '') + esc(r.ruta || '—') + (r.camion ? ' · ' + esc(r.camion) : '') + (r.placa ? ' · ' + esc(r.placa) : '') + '</td></tr>';
				}).join('') + (rows.length > max ? '<tr><td colspan="6" style="text-align:center;color:var(--mut)">… y ' + IDG.n(rows.length - max) + ' líneas más (se cargan todas)</td></tr>' : '') + '</tbody></table></div>';
		}
		var dup = pv && (pv.archivosRepetidos.length || pv.repetidos.n);
		var txt = ui.confirmando ? 'Guardando…' : ui.leyendo ? 'Esperando que terminen de leer…' : (dup ? 'Cargar de todas formas' : 'Confirmar carga') + (pv ? ' (' + pl(pv.marbetes, 'marbete', 'marbetes') + ')' : '');
		h += '<div class="cg-pie" data-op><span>' + (pv ? 'Nada se guarda hasta que confirmes.' : '') + '</span><button class="btn ' + (dup ? '' : 'primary') + '" data-acc="confirmar" ' + (ui.confirmando || ui.leyendo ? 'disabled' : '') + '>' + I.check + ' ' + txt + '</button></div>';
		return P.caja('Vista previa', h + '</div>', 'Revisa antes de confirmar');
	}

	// ─── 4. Resultado e historial ─────────────────────────────────────────
	function pintarResultado() {
		var r = ui.resultado;
		if (!r) return '';
		var c = (ui.cargas || []).find(function (x) { return x.id === r.cargaId; });
		var inv = r.inventario || {};
		var h = '<div class="cg-res"><div class="cg-res-ic">' + I.check + '</div><div style="flex:1;min-width:220px"><div class="cg-res-t">Carga guardada: ' + pl(r.marbetes, 'marbete', 'marbetes') + ' · ' + IDG.n(r.unidades) + ' unidades' + (c ? ' · ' + pl(c.rutas, 'ruta', 'rutas') : '') + '</div>' +
			'<div class="cg-res-d">' + (c && c.familias.length ? c.familias.map(function (f) { return '<span class="cg-chip"><i class="cg-dot" style="background:' + color(f.codigo) + '"></i>' + esc(f.nombre || f.codigo) + ' <b class="mono">' + f.marbetes + '</b></span>'; }).join('') : '') + '</div>' +
			'<div class="cg-res-x">' + [
				r.zonasNuevas && r.zonasNuevas.length ? 'Familias nuevas: ' + esc(r.zonasNuevas.join(', ')) : '',
				r.kits ? pl(r.kits, 'kit detectado', 'kits detectados') : '',
				inv.productosNuevos ? pl(inv.productosNuevos, 'producto nuevo', 'productos nuevos') + ' en el maestro de Inventario' : '',
				inv.ubicacionesNuevas ? pl(inv.ubicacionesNuevas, 'ubicación de familia creada', 'ubicaciones de familia creadas') : '',
			].filter(Boolean).join(' · ') + '</div></div><button class="carga-file-x" title="Cerrar" data-acc="cerrar-res">×</button></div>';
		return '<div class="panel">' + h + '</div>';
	}

	function pintarHistorial() {
		var cs = ui.cargas;
		if (!cs) return P.caja('Historial de cargas', '<div class="cg-vacio"><span class="carga-spin"></span> Cargando…</div>');
		if (!cs.length) return P.caja('Historial de cargas', '<div class="cg-vacio">Todavía no se ha hecho ninguna carga en esta bodega.</div>');
		var porId = {}; cs.forEach(function (c) { porId[c.id] = c; });
		var h = '<div class="cg-hist">' + cs.map(function (c) {
			var a = c.avance, est = c.enTurno ? '<span class="cg-tag ok">En el turno actual</span>' : a.marbetes ? '<span class="cg-tag">Archivada · jornada cerrada</span>' : '<span class="cg-tag">Sin marbetes</span>';
			var fams = c.familias.slice(0, 6).map(function (f) { return '<span class="cg-chip"><i class="cg-dot" style="background:' + color(f.codigo) + '"></i>' + esc(f.nombre || f.codigo) + ' <b class="mono">' + f.marbetes + '</b></span>'; }).join('') +
				(c.familias.length > 6 ? '<span class="cg-chip">+' + (c.familias.length - 6) + '</span>' : '');
			var cambios = [];
			if (c.familiasNuevas.length) cambios.push(pl(c.familiasNuevas.length, 'familia nueva', 'familias nuevas') + ': ' + esc(c.familiasNuevas.join(', ')));
			if (c.familiasActualizadas.length) cambios.push(pl(c.familiasActualizadas.length, 'familia actualizada', 'familias actualizadas'));
			var avance = a.marbetes ? (c.enTurno ? (a.listos + a.cancelados >= a.marbetes ? 'Todos armados' : IDG.n(a.listos) + ' de ' + IDG.n(a.marbetes) + ' armados') : IDG.n(a.listos) + ' de ' + IDG.n(a.marbetes) + ' se armaron antes de archivar') : '';
			return '<div class="cg-card' + (ui.resultado && ui.resultado.cargaId === c.id ? ' nueva' : '') + (c.repite.length ? ' rep' : '') + '">' +
				'<div class="cg-card-h"><span class="cg-card-ic">' + I.upload + '</span><div style="flex:1;min-width:150px"><div class="cg-card-t">' + esc(IDG.relTime(c.fecha)) + '</div><div class="cg-card-m">' + esc(fechaHora(c.fecha)) + (c.por ? ' · ' + esc(c.por) : '') + '</div></div>' + est + '</div>' +
				'<div class="cg-card-f">' + c.archivos.map(function (f) { return '<span class="cg-file">' + I.file + ' ' + esc(f) + '</span>'; }).join('') + '</div>' +
				(c.repite.length ? '<div class="cg-rep">' + I.alert + ' ' + c.repite.map(function (r) { return esc(r.archivo) + ' tiene el mismo nombre que un archivo de la carga ' + (porId[r.cargaId] ? 'de ' + esc(IDG.relTime(porId[r.cargaId].fecha)) : '#' + r.cargaId) + ' en el mismo turno: puede estar repetida.'; }).join(' ') + '</div>' : '') +
				'<div class="cg-card-n"><b>' + pl(c.marbetes, 'marbete', 'marbetes') + '</b> · ' + IDG.n(c.unidades) + ' unidades · ' + pl(c.rutas, 'ruta', 'rutas') + '</div>' +
				(fams ? '<div class="cg-chips">' + fams + '</div>' : '') +
				(cambios.length ? '<div class="cg-card-c">' + cambios.join(' · ') + '</div>' : '') +
				(a.marbetes ? '<div class="cg-card-a">' + barra(a, 6) + '<div class="cg-card-al"><span>' + avance + '</span>' + leyenda(a, !c.enTurno) + '</div></div>' : '') + '</div>';
		}).join('') + '</div>';
		return P.caja('Historial de cargas', h, 'Últimas ' + cs.length + ' · cada carga con su avance');
	}

	var ESTILOS = '<style>' +
		'html .trazo .cg-pasos{display:flex;align-items:center;gap:8px;padding:14px 16px 0;flex-wrap:wrap}' +
		'html .trazo .cg-paso{display:flex;align-items:center;gap:7px;font-size:12.5px;font-weight:600;color:var(--faint)}' +
		'html .trazo .cg-paso-n{width:24px;height:24px;border-radius:50%;display:grid;place-items:center;font-size:11.5px;border:1.5px solid var(--line2);background:var(--panel)}' +
		'html .trazo .cg-paso.hecho{color:var(--s-done)}html .trazo .cg-paso.hecho .cg-paso-n{background:var(--s-done);border-color:var(--s-done);color:#fff}' +
		'html .trazo .cg-paso.ahora{color:var(--tx)}html .trazo .cg-paso.ahora .cg-paso-n{border-color:var(--accent);color:var(--accent);box-shadow:0 0 0 3px var(--accent-soft)}' +
		'html .trazo .cg-paso-l{flex:0 1 40px;min-width:12px;height:2px;background:var(--line2);border-radius:2px}' +
		'html .trazo .cg-sig{display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin:14px 16px 0;padding:14px 16px;border-radius:12px;border:1px solid var(--line);background:var(--panel2)}' +
		'html .trazo .cg-sig.ok{border-color:color-mix(in srgb,var(--s-done) 40%,transparent);background:color-mix(in srgb,var(--s-done) 8%,var(--panel))}' +
		'html .trazo .cg-sig.warn{border-color:color-mix(in srgb,var(--s-active) 45%,transparent);background:color-mix(in srgb,var(--s-active) 9%,var(--panel))}' +
		'html .trazo .cg-sig.info{border-color:color-mix(in srgb,var(--accent) 40%,transparent);background:color-mix(in srgb,var(--accent) 7%,var(--panel))}' +
		'html .trazo .cg-sig-t{font-size:15px;font-weight:700}html .trazo .cg-sig-d{font-size:12.5px;color:var(--mut);margin-top:3px;line-height:1.5}' +
		'html .trazo .cg-nums{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;padding:14px 16px}' +
		'html .trazo .cg-num{background:var(--panel2);border:1px solid var(--line);border-radius:10px;padding:10px 14px}' +
		'html .trazo .cg-num-n{font-size:24px;font-weight:700;line-height:1.1}html .trazo .cg-num-l{font-size:12px;color:var(--mut);margin-top:2px}html .trazo .cg-num-s{font-size:11px;color:var(--faint);margin-top:2px}' +
		'html .trazo .cg-barra{display:flex;width:100%;border-radius:99px;overflow:hidden;background:var(--line)}html .trazo .cg-barra i{display:block;height:100%}' +
		'html .trazo .cg-ley{display:flex;flex-wrap:wrap;gap:4px 14px;font-size:11.5px;color:var(--mut);margin-top:6px}html .trazo .cg-ley i{display:inline-block;width:8px;height:8px;border-radius:2px;margin-right:5px}' +
		'html .trazo .cg-sub{font-size:11.5px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--faint);padding:16px 16px 8px;display:flex;gap:8px;align-items:center;margin-bottom:6px}' +
		'html .trazo .cg-fams{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(220px,100%),1fr));gap:10px;padding:0 16px}html .trazo .cg-fam{min-width:0}' +
		'html .trazo .cg-fam{border:1px solid var(--line);border-radius:10px;padding:10px 12px;background:var(--panel)}' +
		'html .trazo .cg-fam-h{display:flex;align-items:center;gap:8px;margin-bottom:8px}html .trazo .cg-fam-h b{flex:1;font-size:13.5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}' +
		'html .trazo .cg-fam-n{font-size:18px;font-weight:700}html .trazo .cg-fam-n small{font-size:11px;color:var(--faint);font-weight:500}' +
		'html .trazo .cg-fam-p{display:flex;justify-content:space-between;align-items:center;gap:6px;margin-top:7px;font-size:11.5px;color:var(--mut);flex-wrap:wrap}' +
		'html .trazo .cg-dot{display:inline-block;width:9px;height:9px;border-radius:50%;flex:none}' +
		'html .trazo .cg-tag{display:inline-flex;align-items:center;gap:4px;font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:20px;background:var(--panel2);color:var(--mut);border:1px solid var(--line);white-space:nowrap}' +
		'html .trazo .cg-tag svg{width:12px;height:12px}' +
		'html .trazo .cg-tag.ok{background:color-mix(in srgb,var(--s-done) 13%,transparent);color:var(--s-done);border-color:transparent}' +
		'html .trazo .cg-tag.warn{background:color-mix(in srgb,var(--s-active) 15%,transparent);color:var(--s-active);border-color:transparent}' +
		'html .trazo .cg-tag.info{background:color-mix(in srgb,var(--accent) 13%,transparent);color:var(--accent);border-color:transparent}' +
		'html .trazo .cg-t2{margin:14px 16px 0;font-size:12.5px;color:var(--mut);line-height:1.6}html .trazo .cg-t2 b{color:var(--tx)}html .trazo .cg-t2-s{margin-top:6px;font-size:12px}' +
		'html .trazo .cg-chips{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}' +
		'html .trazo .cg-chip{display:inline-flex;align-items:center;gap:6px;font-size:11.5px;padding:3px 9px;border-radius:8px;background:var(--panel2);border:1px solid var(--line);color:var(--tx)}' +
		'html .trazo .cg-chip.warn{border-color:color-mix(in srgb,var(--s-active) 45%,transparent);color:var(--s-active)}' +
		'html .trazo .cg-nota{display:flex;gap:8px;align-items:flex-start;margin:14px 16px 16px;font-size:12px;color:var(--faint);line-height:1.5}html .trazo .cg-nota svg{flex:none;width:15px;height:15px}' +
		'html .trazo .cg-vacio{padding:26px 16px;text-align:center;color:var(--mut);font-size:13px;display:flex;gap:8px;justify-content:center;align-items:center}' +
		'html .trazo .cg-link{font:inherit;font-size:12.5px;font-weight:600;color:var(--accent);background:none;border:0;padding:0;cursor:pointer;display:inline-flex;gap:6px;align-items:center}html .trazo .cg-link svg{width:14px;height:14px}' +
		'html .trazo .cg-ayuda{margin-top:10px;padding:14px;border-radius:10px;background:var(--panel2);font-size:12.5px;color:var(--mut);line-height:1.55}' +
		'html .trazo .cg-aviso{border-radius:10px;padding:10px 14px;margin:0 0 10px;border:1px solid var(--line);background:var(--panel2)}' +
		'html .trazo .cg-aviso-t{font-size:13px;font-weight:700;display:flex;gap:7px;align-items:center}html .trazo .cg-aviso-t svg{flex:none}' +
		'html .trazo .cg-aviso-b{font-size:12.5px;color:var(--mut);margin-top:4px;line-height:1.5}html .trazo .cg-aviso-b b{color:var(--tx)}' +
		'html .trazo .cg-aviso.mal{border-color:color-mix(in srgb,var(--s-not) 45%,transparent);background:color-mix(in srgb,var(--s-not) 8%,var(--panel))}html .trazo .cg-aviso.mal .cg-aviso-t{color:var(--s-not)}' +
		'html .trazo .cg-aviso.warn{border-color:color-mix(in srgb,var(--s-active) 45%,transparent);background:color-mix(in srgb,var(--s-active) 8%,var(--panel))}html .trazo .cg-aviso.warn .cg-aviso-t{color:var(--s-active)}' +
		'html .trazo .cg-aviso.info{border-color:color-mix(in srgb,var(--accent) 35%,transparent);background:color-mix(in srgb,var(--accent) 6%,var(--panel))}html .trazo .cg-aviso.info .cg-aviso-t{color:var(--accent)}' +
		'html .trazo .cg-ul{margin:4px 0 0;padding-left:18px}html .trazo .cg-mas{list-style:none;color:var(--faint)}' +
		'html .trazo .cg-cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(300px,100%),1fr));gap:20px;margin-top:6px}html .trazo .cg-cols>div{min-width:0}' +
		'html .trazo .cg-bl{display:grid;gap:10px}html .trazo .cg-bl-i{display:grid;grid-template-columns:1fr auto;gap:4px 10px;align-items:center;font-size:13px}' +
		'html .trazo .cg-bl-l{display:flex;align-items:center;gap:7px;font-weight:600;min-width:0}html .trazo .cg-bl-v{font-size:12px;color:var(--mut)}' +
		'html .trazo .cg-bl-t{grid-column:1/-1;height:8px;border-radius:99px;background:var(--line);overflow:hidden}html .trazo .cg-bl-t i{display:block;height:100%;border-radius:99px}' +
		'html .trazo .cg-cams{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;max-height:360px;overflow-y:auto}' +
		'html .trazo .cg-cam{border:1px solid var(--line);border-radius:9px;padding:8px 10px;background:var(--panel)}html .trazo .cg-cam.fuera{border-color:color-mix(in srgb,var(--s-active) 50%,transparent)}' +
		'html .trazo .cg-cam-h{display:flex;justify-content:space-between;gap:6px;align-items:center;flex-wrap:wrap}html .trazo .cg-cam-h b{font-size:13.5px}html .trazo .cg-cam-d{font-size:11.5px;color:var(--mut);margin-top:4px}' +
		'html .trazo .cg-lineas{max-height:420px;overflow:auto;margin-top:10px;border:1px solid var(--line);border-radius:10px}' +
		'html .trazo .cg-pie{display:flex;justify-content:flex-end;align-items:center;gap:12px;flex-wrap:wrap;margin-top:16px;padding-top:14px;border-top:1px solid var(--line);font-size:12px;color:var(--faint)}' +
		'html .trazo .cg-rep{margin-top:6px;font-size:12px;color:var(--s-not);display:flex;gap:6px;align-items:flex-start;line-height:1.45}html .trazo .cg-rep svg{flex:none;margin-top:1px}' +
		'html .trazo .carga-file.cg-file-rep .carga-file-ic{background:color-mix(in srgb,var(--s-not) 14%,transparent);color:var(--s-not)}' +
		'html .trazo .cg-res{display:flex;gap:14px;align-items:flex-start;padding:16px;border-radius:var(--r,12px);background:color-mix(in srgb,var(--s-done) 8%,var(--panel));border:1px solid color-mix(in srgb,var(--s-done) 35%,transparent)}' +
		'html .trazo .cg-res-ic{width:38px;height:38px;flex:none;border-radius:50%;display:grid;place-items:center;background:var(--s-done);color:#fff}' +
		'html .trazo .cg-res-t{font-size:15px;font-weight:700}html .trazo .cg-res-d{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}html .trazo .cg-res-x{font-size:12px;color:var(--mut);margin-top:8px}' +
		'html .trazo .cg-hist{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(320px,100%),1fr));gap:12px;padding:16px}' +
		'html .trazo .cg-card{border:1px solid var(--line);border-radius:12px;padding:14px;background:var(--panel);display:grid;gap:9px;align-content:start;min-width:0}' +
		'html .trazo .cg-card.nueva{border-color:var(--s-done);box-shadow:0 0 0 2px color-mix(in srgb,var(--s-done) 25%,transparent)}html .trazo .cg-card.rep{border-color:color-mix(in srgb,var(--s-not) 45%,transparent)}' +
		'html .trazo .cg-card-h{display:flex;gap:6px 10px;align-items:center;flex-wrap:wrap}html .trazo .cg-card-ic{width:32px;height:32px;flex:none;border-radius:9px;display:grid;place-items:center;background:var(--accent-soft);color:var(--accent)}' +
		'html .trazo .cg-card-t{font-weight:700;font-size:13.5px}html .trazo .cg-card-m{font-size:11.5px;color:var(--mut)}' +
		'html .trazo .cg-card-f{display:flex;flex-wrap:wrap;gap:6px}html .trazo .cg-file{display:inline-flex;align-items:center;gap:5px;font-size:11.5px;color:var(--mut);max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}html .trazo .cg-file svg{width:13px;height:13px;flex:none}' +
		'html .trazo .cg-card-n{font-size:14px}html .trazo .cg-card-c{font-size:12px;color:var(--accent)}' +
		'html .trazo .cg-card-a .cg-card-al{display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;font-size:11.5px;color:var(--mut);margin-top:6px}html .trazo .cg-card-a .cg-ley{margin-top:0}' +
		'@media (max-width:600px){html .trazo .cg-hist{grid-template-columns:1fr;padding:12px}html .trazo .cg-sig .btn{width:100%;justify-content:center}html .trazo .cg-nums{grid-template-columns:1fr 1fr}' +
		'html .trazo .cg-num-n{font-size:20px}html .trazo .cg-paso-l{display:none}html .trazo .cg-cols{grid-template-columns:1fr}html .trazo .cg-pie .btn{width:100%;justify-content:center}}' +
		'</style>';

	function pintar() {
		IDG.$('#c-raiz').innerHTML = ESTILOS + pintarTurno() + pintarResultado() + pintarSubir() + pintarPrevia() + pintarHistorial();
	}

	function confirmar() {
		var ls = listos(), rows = filas();
		if (!rows.length) return;
		ui.confirmando = true; ui.error = null; pintar();
		IDG.api(base + '/carga/confirmar', { rows: rows, archivos: ls.map(function (a) { return a.nombre; }) }).then(function (r) {
			ui.resultado = r;
			ui.archivos = []; ui.previa = null; ui.previaHuella = null; ui.verLineas = false;
			IDG.toast('Carga guardada: ' + pl(r.marbetes, 'marbete', 'marbetes') + ' (' + IDG.n(r.unidades) + ' und).', 'ok');
			pedirResumen(); P.refrescar();
			window.scrollTo({ top: 0, behavior: 'smooth' });
		}).catch(function (e) { ui.error = e.message; })
			.finally(function () { ui.confirmando = false; pintar(); });
	}

	// ─── Eventos ──────────────────────────────────────────────────────────
	var input = IDG.$('#c-input');
	input.addEventListener('change', function () { agregar(input.files); input.value = ''; });
	P.raiz.addEventListener('click', function (ev) {
		var el = ev.target.closest('[data-acc]'); if (!el) return;
		var acc = el.dataset.acc;
		if (acc === 'elegir') input.click();
		else if (acc === 'quitar') { ui.archivos = ui.archivos.filter(function (a) { return a.id !== +el.dataset.id; }); pedirPrevia(); pintar(); }
		else if (acc === 'quitar-todos') { ui.archivos = []; pedirPrevia(); pintar(); }
		else if (acc === 'confirmar') confirmar();
		else if (acc === 'cerrar-res') { ui.resultado = null; pintar(); }
		else if (acc === 'ayuda') { ui.ayuda = !ui.ayuda; pintar(); }
		else if (acc === 'lineas') { ui.verLineas = !ui.verLineas; pintar(); }
		else if (acc === 'ver-t2') { ui.verT2 = !ui.verT2; pintar(); }
	});
	P.raiz.addEventListener('dragover', function (e) { if (!e.target.closest('#c-drop')) return; e.preventDefault(); if (!ui.arrastre) { ui.arrastre = true; pintar(); } });
	P.raiz.addEventListener('dragleave', function (e) { if (e.target.closest('#c-drop') && ui.arrastre) { ui.arrastre = false; pintar(); } });
	P.raiz.addEventListener('drop', function (e) { if (!e.target.closest('#c-drop')) return; e.preventDefault(); ui.arrastre = false; agregar(e.dataTransfer.files); });

	pintar();
	// El estado del turno se vuelve a pedir con cada cambio en vivo de la bodega (Reverb o refresco periódico).
	P.pintar(function () { pedirResumen(); });
})();
