/*
 * INDEGA nativo · app del armador (port de app/(dashboard)/armador/page.tsx).
 *
 * Modelo (igual que el original): el supervisor pone al armador en una familia (roster) y la carga
 * SAP deja los marbetes en la cola de cada familia. El armador toma el siguiente de SU familia,
 * marca cada producto (listo / incidencia / por partes), pausa con motivo y termina.
 * El servidor es la fuente de verdad: cada acción responde con el estado nuevo.
 * El cronómetro se CALCULA cada segundo (inicio − almuerzo − pausas), no se va sumando.
 */
(function () {
	'use strict';
	var IDG = window.IDG, CFG = window.IDG_CFG, esc = IDG.esc, I = IDG.I, base = CFG.rutas.base, VC = IDG.VozComandos;
	var raiz = document.getElementById('arm');
	var S = CFG.estado, ES = IDG.Escaneo;
	IDG.desfase = S.ahora - Date.now();
	ponerEans();

	var LS = 'idg.armador.' + S.yo.id + '.';
	var leer = function (k, d) { try { var v = localStorage.getItem(LS + k); return v === null ? d : JSON.parse(v); } catch (e) { return d; } };
	var guardar = function (k, v) { try { localStorage.setItem(LS + k, JSON.stringify(v)); } catch (e) { /* */ } };

	var ui = {
		vista: 'mapa', zona: null, expandido: null, ocultarListos: false, verLeyenda: false, verTerminados: false,
		hoja: null, aviso: null, resumen: null, ocupado: false, vistaProd: leer('vistaProd', null), capas: {}, pref: Object.assign({ cola: 'normal', productos: 'normal', prioritarios: true }, leer('pref', {})),
	};

	// ─── Lectura del estado ───────────────────────────────────────────────
	var activo = function () { return S.activoId ? S.marbetes.find(function (m) { return m.id === S.activoId; }) : null; };
	var familia = function (id) { return S.familias.find(function (f) { return f.id === id; }); };
	var famCode = function (code) { return S.familias.find(function (f) { return f.code === code; }); };
	var miFamilia = function () { return S.yo.zonaAsignadaId ? familia(S.yo.zonaAsignadaId) : null; };
	var tieneAcceso = function (code) { var f = miFamilia(); return !!f && f.code === code; };
	var jornadaActiva = function () { return !!S.bodega.jornadaActiva; };
	var jornadaPausada = function () { return !!(S.bodega.jornadaActiva && S.bodega.jornadaPausedAt); };
	var alm = function () { return S.bodega.almuerzo; };
	var normSku = function (s) { return String(s || '').trim().replace(/^0+(?=\d)/, '').toUpperCase(); };
	var prioSet = function () { return ui.pref.prioritarios ? new Set((S.bodega.skusPrioritarios || []).map(normSku)) : new Set(); };
	var esPrio = function (p, set) { return set.size > 0 && set.has(normSku(p.codigo)); };
	// Una incidencia reportada NO completa el producto (IDG.prodListo): sigue pendiente de armar.
	var pendiente = function (p) { return !IDG.prodListo(p); };
	var puestas = function (p) { return p.partes && p.partes.length ? p.partes.reduce(function (s, x) { return s + (x.cantidad || 0); }, 0) : IDG.prodListo(p) ? p.cantidad : 0; };
	var faltan = function (p) { return Math.max(0, (p.cantidad || 0) - puestas(p)); };

	/** Orden de la cola (orden-armado.ts): prioritarios → preferencia de cantidad → antigüedad → código. */
	function ordenarCola(lista) {
		var set = new Set((S.bodega.skusPrioritarios || []).map(normSku));
		var tp = function (m) { return set.size && (m.products || []).some(function (p) { return set.has(normSku(p.codigo)); }); };
		// Mismo orden que el servidor: camión CRÍTICO/URGENTE → Cargue T2 → preferencia → código → llegada.
		return lista.filter(IDG.enColaT2).sort(function (a, b) {
			var t = IDG.compararT2(a, b); if (t) return t;
			if (ui.pref.prioritarios && set.size) { var d = (tp(b) ? 1 : 0) - (tp(a) ? 1 : 0); if (d) return d; }
			if (ui.pref.cola !== 'normal') { var c = IDG.unidades(a) - IDG.unidades(b); if (c) return ui.pref.cola === 'mayor' ? -c : c; }
			return a.code.localeCompare(b.code) || (a.createdAt || 0) - (b.createdAt || 0);
		});
	}
	/** Índices de los productos en el orden en que se arman. */
	function ordenProductos(ps) {
		var set = prioSet();
		return ps.map(function (_, i) { return i; }).sort(function (a, b) {
			var pa = ps[a], pb = ps[b], d = (esPrio(pb, set) ? 1 : 0) - (esPrio(pa, set) ? 1 : 0);
			if (d) return d;
			var ca = +pa.cantidad || 0, cb = +pb.cantidad || 0;
			if (ui.pref.productos === 'mayor' && ca !== cb) return cb - ca;
			if (ui.pref.productos === 'menor' && ca !== cb) return ca - cb;
			return a - b;
		});
	}
	var colaDe = function (f) { return S.marbetes.filter(function (m) { return m.zonaId === f.id && m.status === 'pending' && !m.armadorId; }); };

	// ─── Sonido y aviso ───────────────────────────────────────────────────
	function pitar() {
		try {
			var ctx = new (window.AudioContext || window.webkitAudioContext)(), t = ctx.currentTime;
			[0, 0.18, 0.36].forEach(function (d, i) { var o = ctx.createOscillator(), g = ctx.createGain(); o.frequency.value = i === 2 ? 1046 : 880; g.gain.setValueAtTime(0.0001, t + d); g.gain.exponentialRampToValueAtTime(0.35, t + d + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, t + d + 0.16); o.connect(g).connect(ctx.destination); o.start(t + d); o.stop(t + d + 0.17); });
			if (navigator.vibrate) navigator.vibrate([180, 80, 180]);
		} catch (e) { /* sin audio */ }
	}
	function aviso(tono, titulo, texto) { ui.aviso = { tono: tono, titulo: titulo, texto: texto }; pintar(); }

	// ─── Servidor ─────────────────────────────────────────────────────────
	function aplicar(nuevo) {
		var antes = S;
		S = nuevo; IDG.desfase = S.ahora - Date.now();
		ponerEans();
		reaplicarCola();
		if (!antes || antes.activoId !== S.activoId) { ui.capas = {}; if (IDG.Estiba3D) IDG.Estiba3D.reiniciar(); }
		// Le cambiaron la familia: aviso con sonido (PERS_MOVIDOAT).
		if (S.yo.movidoAt && S.yo.movidoAt !== leer('movidoVisto', null)) {
			guardar('movidoVisto', S.yo.movidoAt);
			if (antes && antes.yo.movidoAt !== S.yo.movidoAt) {
				pitar();
				aviso('info', S.yo.zonaAsignadaCode ? 'Ahora trabajas en ' + S.yo.zonaAsignadaCode : 'Te quitaron la familia', (S.yo.movidoPor ? 'Lo hizo ' + S.yo.movidoPor + '.' : '') + (S.yo.movidoMotivo ? '\nMotivo: ' + S.yo.movidoMotivo : ''));
				IDG.Voz.aviso((S.yo.zonaAsignadaCode ? 'Te movieron a la familia ' + S.yo.zonaAsignadaCode + '.' : 'Te quitaron de tu familia.') + (S.yo.movidoMotivo ? ' ' + S.yo.movidoMotivo + '.' : '') + (S.yo.movidoPor ? ' Lo hizo ' + S.yo.movidoPor + '.' : ''), /cr[ií]tico/i.test(S.yo.movidoMotivo || ''));
			}
		}
		// El administrador agregó productos al marbete en curso.
		var a = activo(), viejo = antes && a ? antes.marbetes.find(function (m) { return m.id === a.id; }) : null;
		if (a && viejo) {
			var ids = {}; (viejo.products || []).forEach(function (p) { ids[p.id] = 1; });
			var nuevos = (a.products || []).filter(function (p) { return !ids[p.id] && p.agregadoAt; });
			if (nuevos.length) { pitar(); IDG.Voz.aviso('Se agregaron ' + nuevos.length + ' producto' + (nuevos.length === 1 ? '' : 's') + ' a tu marbete. ' + nuevos.map(function (p) { return VC.FRASES.producto(p.codigo, p.descripcion, p.cantidad); }).join(' ')); aviso('info', 'Agregaron ' + nuevos.length + ' producto' + (nuevos.length === 1 ? '' : 's') + ' a tu marbete', nuevos.map(function (p) { return p.codigo + ' · ' + p.descripcion + ' · ' + p.cantidad + ' cajas'; }).join('\n') + '\nYa están en tu checklist (marcados como AGREGADO).'); }
			// Bloqueo (calidad, retiro): el marbete queda en pausa sin correr el tiempo; al desbloquear sigue solo.
			if (a.bloqueo && !viejo.bloqueo) { pitar(); IDG.Voz.aviso('Tu marbete fue bloqueado. No lo sigas armando: tu tiempo está detenido.', true); aviso('warn', 'Tu marbete fue bloqueado', (a.bloqueo.motivo || '') + '\nNo lo sigas armando: tu tiempo está detenido. Sigue solo cuando lo desbloqueen.'); }
			else if (!a.bloqueo && viejo.bloqueo) { pitar(); IDG.Voz.aviso('Marbete desbloqueado. Ya puedes seguir armando.'); aviso('info', 'Marbete desbloqueado', 'Ya puedes seguir armando: el cronómetro volvió a correr.'); }
		}
		// Si le asignaron un marbete (supervisor), se abre su familia.
		if (a && antes && !antes.activoId) { ui.zona = a.zonaCode; ui.vista = 'zona'; if (a.asignadoPorName) { pitar(); IDG.Voz.aviso('Te asignaron un marbete' + (a.rutaCorta ? ', ruta ' + a.rutaCorta : '') + ', ' + (a.products || []).length + ' productos.'); aviso('info', 'Te asignaron el marbete ' + a.code, a.asignadoPorName + ' te lo asignó. Ya corre tu cronómetro.'); } }
		if (antes) avisarPrioridades(antes);
		IDG.Voz.mantenerPantalla(!!activo());
		pintar();
	}
	/**
	 * Un camión con marbetes en la cola de mi familia pasó a CRÍTICO o URGENTE (mismo aviso que el
	 * push «prioridad» de la app Indega): sonido, vibración, tarjeta y voz.
	 */
	function avisarPrioridades(antes) {
		var f = miFamilia(); if (!f || antes.yo.zonaAsignadaId !== S.yo.zonaAsignadaId) return;
		var previa = {}; antes.marbetes.forEach(function (m) { if (m.prioridadCamion) previa[m.id] = m.prioridadCamion.nivel + '|' + m.prioridadCamion.at; });
		var nuevos = {};
		colaDe(f).forEach(function (m) {
			var p = m.prioridadCamion; if (!p || previa[m.id] === p.nivel + '|' + p.at) return;
			var k = p.clave || m.camion || m.ruta; (nuevos[k] = nuevos[k] || { p: p, m: m, n: 0 }).n++;
		});
		Object.keys(nuevos).forEach(function (k) {
			var x = nuevos[k], quien = x.m.camion ? 'Camión ' + x.m.camion : 'Ruta ' + (x.m.rutaCorta || x.m.ruta || '');
			var txt = (x.p.razon ? x.p.razon + '. ' : '') + 'Tiene ' + x.n + ' marbete' + (x.n === 1 ? '' : 's') + ' en tu familia: ya van de primeros en tu cola.';
			pitar(); aviso('warn', quien + ' es ' + x.p.label, txt);
			IDG.Voz.aviso(quien + ' es ' + x.p.label + '. ' + txt, x.p.nivel === 'critico');
		});
	}
	function refrescar() {
		// Con cambios por enviar se espera: el estado del servidor aún no los trae.
		if (IDG.Senal.pendientes() && IDG.Senal.online) return Promise.resolve();
		return IDG.api(base + '/estado').then(aplicar).catch(function (e) { if (e.status === 401) location.reload(); });
	}
	/**
	 * Acciones que necesitan al servidor (tomar, pausar, reanudar, terminar): el botón responde al
	 * instante (queda «ocupado» y, en pausar/reanudar, la pantalla ya cambia) y se confirma con la
	 * respuesta. Un segundo toque mientras tanto no envía nada (protección contra doble envío).
	 * Antes de enviar se espera a que salgan los productos marcados (para que el servidor los tenga).
	 */
	function accion(ruta, datos, optimista) {
		if (ui.ocupado) return Promise.reject(new Error('ocupado'));
		ui.ocupado = true;
		if (optimista) optimista();
		pintar();
		return IDG.Senal.esperar().then(function () { return IDG.api(base + '/' + ruta, datos || {}); }).then(function (r) { ui.ocupado = false; aplicar(r.estado); return r; })
			.catch(function (e) {
				ui.ocupado = false;
				if (e.datos && e.datos.estado) aplicar(e.datos.estado);
				else { pintar(); if (optimista) refrescar(); }
				aviso('warn', (e.datos && e.datos.titulo) || (IDG.Senal.esDeRed(e) ? 'Sin señal' : 'No se pudo'), IDG.Senal.esDeRed(e) ? 'No se pudo enviar. Revisa la señal e inténtalo de nuevo.' : e.message);
				throw e;
			});
	}

	// ─── Acciones ─────────────────────────────────────────────────────────
	function tomar(id, voz) {
		if (sinSenal('tomar un marbete')) return;
		accion('tomar', { marbete: id || null, pref: ui.pref }).then(function () { var a = activo(); if (a) { ui.zona = a.zonaCode; ui.vista = 'zona'; ui.expandido = null; pintar(); if (voz) anunciarTomado(); } })
			.catch(function (e) { if (voz && e && e.message !== 'ocupado') vozDecir(((e.datos && e.datos.titulo) || 'No se pudo tomar') + '. ' + (e.datos && e.datos.titulo ? e.message : '')); });
	}
	function marcar(p, estado, nota) {
		if (estado === 'completed' && ES.exige(modoEsc(), p)) { pedirEscaneo(p); return Promise.resolve(); }
		return cambio('productos/' + p.id + '/marcar', { estado: estado, nota: nota || null });
	}
	function parte(p, cant, capa) {
		if (cant > 0 && ES.exige(modoEsc(), p)) { pedirEscaneo(p); return Promise.resolve(); }
		return cambio('productos/' + p.id + '/parte', { cantidad: cant, capa: capa || null });
	}

	// ─── Escaneo del producto en el picking (WMS #1, escaneo-picking.js) ──────
	/**
	 * Según la bodega (Configuración › Escaneo del producto al armar): «no» = como siempre (○); «opcional» = puede
	 * escanear la caja y queda lista; «obligatorio» = un producto con EAN en el maestro no se marca sin escanearlo.
	 * El celular valida al instante, también sin señal (el escaneo entra a la misma cola); el servidor lo repite.
	 */
	var modoEsc = function () { return ES.modo(S.bodega.escaneoPicking); };
	function ponerEans() {
		var e = S.eans || {};
		(S.marbetes || []).forEach(function (m) { (m.products || []).forEach(function (p) { p.ean = e[ES.normSku(p.codigo)] || []; }); });
	}
	function pedirEscaneo(p) {
		pitar();
		aviso('warn', 'Escanea el producto primero', 'Esta bodega pide escanear la caja de ' + p.codigo + ' antes de marcarla lista. Toca «📷 Escanear caja» o usa el lector.');
		IDG.Voz.aviso('Escanea el producto primero.');
	}
	/** Llegó un código (cámara o lector): se busca en el marbete en curso. */
	function leido(codigo) {
		var a = activo(), c = ES.limpiar(codigo);
		if (!c) return;
		if (!a) { aviso('info', 'No tienes un marbete en curso', 'Toma un marbete para escanear sus productos.'); return; }
		if (ES.esUbicacion(c)) { pitar(); aviso('warn', 'Eso es una ubicación', 'Escanea el código de barras de la caja del producto.'); return; }
		var p = ES.buscar(c, a.products || [], pendiente);
		if (!p) { errorEscaneo(a, c); return; }
		if (navigator.vibrate) navigator.vibrate(60);
		cambio('productos/' + p.id + '/escanear', { codigo: c });
		if (!pendiente(p)) { IDG.toast(p.codigo + ' ya estaba listo.', 'info'); return; }
		if (!(p.partes && p.partes.length) && !enCapas(a)) { marcar(p, 'completed'); IDG.toast('✓ ' + p.codigo + ' listo', 'ok'); }
		else IDG.toast('✓ ' + p.codigo + ' escaneado: pon las cantidades.', 'ok');
	}
	/** Otro producto: no se marca nada. Con señal se cuenta el error en el servidor (sin repetir el aviso). */
	function errorEscaneo(a, c) {
		pitar();
		if (navigator.vibrate) navigator.vibrate([120, 80, 120]);
		aviso('warn', 'No es un producto de tu marbete', 'El código ' + c + ' no es de ninguno de tus productos. No lo pongas en el pallet.');
		IDG.Voz.aviso('Ese producto no es de tu marbete.');
		var o = pendientesVoz(a), p0 = o.length ? (a.products || [])[o[0]] : null;
		if (p0 && IDG.Senal.online) IDG.api(base + '/productos/' + p0.id + '/escanear', { codigo: c, at: IDG.ahora() }).catch(function (e) { if (e.datos && e.datos.estado) aplicar(e.datos.estado); });
	}
	/** Cámara del celular (BarcodeDetector), en una capa aparte: el repintado no la cierra. */
	function camara() {
		if (!('BarcodeDetector' in window) || !navigator.mediaDevices) { aviso('info', 'Este celular no lee códigos con la cámara', 'Usa un lector de códigos o marca con ○.'); return; }
		var det;
		try { det = new window.BarcodeDetector({ formats: ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'itf', 'code_128', 'qr_code'] }); } catch (e) { aviso('info', 'No se pudo abrir el lector', 'Usa un lector de códigos o marca con ○.'); return; }
		var capa = document.createElement('div'), corriendo = true, flujo = null;
		capa.style.cssText = 'position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.92);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;padding:16px';
		capa.innerHTML = '<video playsinline muted style="width:100%;max-width:520px;max-height:65vh;object-fit:cover;border-radius:14px;border:3px solid #22C55E"></video>' +
			'<div style="color:#fff;font-size:16px;font-weight:700;text-align:center">Apunta al código de barras de la caja</div><button type="button" class="btn" style="min-width:180px;padding:12px">Cerrar</button>';
		document.body.appendChild(capa);
		var video = capa.querySelector('video');
		var cerrar = function () { corriendo = false; if (flujo) flujo.getTracks().forEach(function (t) { t.stop(); }); if (capa.parentNode) capa.parentNode.removeChild(capa); };
		capa.querySelector('button').addEventListener('click', cerrar);
		navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (st) {
			flujo = st;
			if (!corriendo) { cerrar(); return; }
			video.srcObject = st; video.play();
			(function ciclo() {
				if (!corriendo) return;
				det.detect(video).then(function (cods) {
					if (cods.length) { cerrar(); leido(cods[0].rawValue); return; }
					requestAnimationFrame(ciclo);
				}).catch(function () { requestAnimationFrame(ciclo); });
			})();
		}).catch(function () { cerrar(); aviso('warn', 'No se pudo abrir la cámara', 'Revisa el permiso de la cámara o usa un lector.'); });
	}
	// Lector tipo teclado (pistola o anillo): teclas muy seguidas que terminan en Enter.
	(function () {
		var kb = { s: '', t: 0 };
		document.addEventListener('keydown', function (ev) {
			if (modoEsc() === 'no') return;
			var tag = (ev.target && ev.target.tagName || '').toLowerCase();
			if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
			var ahora = Date.now();
			if (ev.key === 'Enter') { if (kb.s.length >= 4 && ahora - kb.t < 120) { ev.preventDefault(); leido(kb.s); } kb.s = ''; return; }
			if (!ev.key || ev.key.length !== 1) return;
			if (ahora - kb.t > 120) kb.s = '';
			kb.s += ev.key; kb.t = ahora;
		});
	})();

	// ─── Sin señal (piso-offline.js) ──────────────────────────────────────
	/**
	 * Marcar productos responde al instante (12-dic-2026): el cambio se aplica en pantalla, se guarda
	 * en el celular con su hora y se envía en orden (piso-offline.js). Con señal sale enseguida; sin
	 * señal se envía solo cuando vuelva. Si el producto ya está en ese estado no se envía nada (doble
	 * toque). Si el servidor rechaza el cambio, la pantalla vuelve a su estado y se avisa.
	 */
	function cambio(ruta, datos) {
		datos = Object.assign({ at: IDG.ahora() }, datos || {});
		if (!aplicarLocal(ruta, datos)) { pintar(); return Promise.resolve(); }
		IDG.Senal.encolar(ruta, datos);
		pintar();
		if (IDG.Senal.online) IDG.Senal.enviar();
		return Promise.resolve();
	}
	/** Aplica en pantalla un cambio de producto (lo mismo que hace el servidor). Devuelve si cambió algo. */
	function aplicarLocal(ruta, d) {
		var m = /^productos\/(\d+)\/(marcar|parte|escanear)$/.exec(ruta), a = activo();
		if (!m || !a) return false;
		var p = (a.products || []).find(function (x) { return x.id === +m[1]; }), at = d.at || IDG.ahora();
		if (!p) return false;
		var listo = IDG.prodListo(p), inc = IDG.prodInc(p);
		if (m[2] === 'escanear') {
			// Solo el producto correcto (lo demás no se envía por la cola); escanearlo otra vez no cambia nada.
			if (p.escaneadoAt || !ES.coincide(d.codigo, p.codigo, p.ean)) return false;
			p.escaneadoAt = at;
			return true;
		}
		if (m[2] === 'marcar') {
			// Mismas reglas que MarbetesServicio::marcarProducto.
			if (d.estado === 'pending') {
				if (!listo && !inc) return false;
				delete p.completedAt; delete p.partes; delete p.cantidadReal;
				if (!(inc && listo)) { p.status = 'pending'; ['incidentNote', 'incidentAt', 'incidentResolvedAt', 'incidentResolvedByName', 'incidentResolutionNote'].forEach(function (k) { delete p[k]; }); }
				return true;
			}
			if (d.estado === 'incident') { if (listo || inc) return false; p.status = 'incident'; p.incidentAt = at; p.incidentNote = d.nota; delete p.completedAt; return true; }
			if (listo) return false;
			if (p.partes && p.partes.length && faltan(p) > 0) p.partes = p.partes.concat([{ cantidad: faltan(p), at: at }]);
			p.status = inc ? 'incident' : 'completed'; p.completedAt = at;
			return true;
		}
		if (d.cantidad < 0) {
			p.partes = (p.partes || []).slice(0, -1); p.status = inc ? 'incident' : 'pending'; delete p.completedAt;
			if (!p.partes.length) delete p.partes;
			return true;
		}
		if (listo) return false;
		p.partes = (p.partes || []).concat([d.capa ? { cantidad: d.cantidad, at: at, capa: d.capa } : { cantidad: d.cantidad, at: at }]);
		if (puestas(p) >= p.cantidad) { p.status = inc ? 'incident' : 'completed'; p.completedAt = at; p.cantidadReal = puestas(p); }
		return true;
	}
	/** Lo que llega del servidor todavía no incluye lo guardado sin señal: se vuelve a aplicar. */
	function reaplicarCola() { IDG.Senal.cola().forEach(function (x) { aplicarLocal(x.ruta, x.datos); }); }
	function sinSenal(que) { if (IDG.Senal.online) return false; aviso('warn', 'Sin señal', 'Necesitas señal para ' + que + '. Lo que marques en los productos se guarda en el celular y se envía solo.'); return true; }
	function pausar() {
		var a = activo(); if (!a || sinSenal('pausar')) return;
		if (IDG.enAlmuerzo(IDG.ahora(), alm())) { aviso('info', 'Estás en hora de almuerzo', 'El cronómetro ya está detenido por el almuerzo; no necesitas pausar.'); return; }
		if ((S.bodega.pausaMotivos || []).length) { ui.hoja = { tipo: 'pausa' }; pintar(); return; }
		accion('marbetes/' + a.id + '/pausar', {}, pausaLocal(a, null)).catch(function () { /* */ });
	}
	/** Pausa y reanudación optimistas: la pantalla cambia al tocar; el servidor confirma (y corrige los tiempos). */
	function pausaLocal(a, mo) {
		return function () { a.pausedAt = IDG.ahora(); a.pausaMotivo = mo ? { id: mo.id, nombre: mo.nombre, minutos: +mo.minutos || 0 } : null; a.pauseCount = (a.pauseCount || 0) + 1; };
	}
	function reanudarLocal(a) {
		return function () { var pi = pausaInfo(a); if (pi) a.pauseMs = (a.pauseMs || 0) + (pi.lim !== null ? Math.min(pi.usado, pi.lim) : pi.usado); a.pausedAt = null; a.pausaMotivo = null; };
	}
	function terminar() {
		var a = activo(); if (!a) return;
		// Checklist obligatorio: cada producto listo. Uno con incidencia sin completar solo deja terminar
		// cuando el supervisor ya respondió la incidencia.
		var abiertos = (a.products || []).filter(function (p) { return !IDG.prodCerrado(p); });
		var conInc = abiertos.filter(IDG.prodInc).length, f = abiertos.length - conInc;
		if (!abiertos.length && sinSenal('terminar el marbete')) return;
		if (abiertos.length) {
			ui.zona = a.zonaCode; ui.vista = 'zona';
			if (f) aviso('warn', 'Faltan ' + f + ' producto' + (f === 1 ? '' : 's') + ' por marcar', 'Para terminar el marbete debes marcar cada producto como listo (○).' + (conInc ? ' Además tienes ' + conInc + ' con incidencia sin completar.' : '') + ' Si hay un problema, repórtalo con (!) y complétalo cuando se solucione.');
			else aviso('warn', conInc + ' producto' + (conInc === 1 ? '' : 's') + ' con incidencia sin completar', 'Complétalo (○) cuando lo tengas, o espera a que el supervisor responda la incidencia para poder terminar el marbete.');
			return;
		}
		accion('marbetes/' + a.id + '/terminar', {}).then(function (r) { ui.resumen = r.resumen; pintar(); }).catch(function () { /* */ });
	}

	// ─── Voz (port de ejecutarVoz de app/(dashboard)/armador/page.tsx de la app Indega) ────────────
	// Cada comando usa EXACTAMENTE las mismas funciones que los botones (marcar, parte, pausar,
	// reanudar, terminar, tomar): el servidor, el panel y el supervisor ven lo mismo, se haga por voz o
	// tocando. Lo reconocido llega de piso-voz.js (micrófono, auricular o la app Android).
	var vozPregunta = null, vozNoEntendi = 0;
	var vozDecir = function (t, luego) { IDG.Voz.hablar(t, luego); };
	var motivosVoz = function () { return (S.bodega.pausaMotivos || []).map(function (m) { return { id: m.id, nombre: m.nombre }; }); };
	var enCapas = function (a) { return vistaProductos(a) === 'capas' && S.plan && S.plan.capas.length; };
	/**
	 * Orden de los pendientes para la voz: el de la lista (prioritarios y preferencia del armador); en la
	 * vista por capas, capa por capa según el plan. Los que tienen una incidencia reportada van al final
	 * (esperan al supervisor) para que la voz siga con el siguiente.
	 */
	function pendientesVoz(a) {
		var ps = a.products || [];
		var orden = ordenProductos(ps).filter(function (i) { return pendiente(ps[i]); });
		var capa = function (i) { var x = enCapas(a) ? IDG.Capas.partesPendientes(ps[i], S.plan, i)[0] : null; return x ? x.capa : Infinity; };
		var conInc = function (i) { return IDG.prodInc(ps[i]) ? 1 : 0; };
		return orden.map(function (i, k) { return { i: i, k: k }; })
			.sort(function (x, y) { return conInc(x.i) - conInc(y.i) || capa(x.i) - capa(y.i) || x.k - y.k; })
			.map(function (x) { return x.i; });
	}
	/** Lo que se dice de un producto: nombre, cajas que faltan (o las de su capa) y la capa. */
	function decirProducto(a, idx) {
		var p = (a.products || [])[idx]; if (!p) return '';
		if (enCapas(a)) {
			var pt = IDG.Capas.partesPendientes(p, S.plan, idx)[0];
			if (pt) return VC.FRASES.producto(p.codigo, p.descripcion, Math.min(pt.cajas, faltan(p) || pt.cajas), 'Capa ' + pt.capa);
		}
		return VC.FRASES.producto(p.codigo, p.descripcion, p.partes && p.partes.length ? faltan(p) : p.cantidad);
	}
	function siguienteDeCola(excluir) {
		var f = miFamilia(); if (!f) return null;
		return ordenarCola(colaDe(f).filter(function (m) { return m.id !== excluir; }))[0] || null;
	}
	/** Marca por voz el producto sugerido (o el nombrado por código) y dice lo que sigue. */
	function marcarPorVoz(a, estado, motivo, idxElegido) {
		var ps = a.products || [], orden = pendientesVoz(a), idx = idxElegido !== undefined ? idxElegido : orden.length ? orden[0] : -1, p = ps[idx];
		if (!p) { vozDecir(VC.FRASES.todosMarcados); return; }
		// Bodega con escaneo obligatorio: «listo» no marca un producto sin escanear su caja.
		if (estado === 'completed' && ES.exige(modoEsc(), p)) { pedirEscaneo(p); return; }
		// Por capas: «listo» pone solo la parte de esta capa; el producto sigue pendiente si va en otra más arriba.
		var pt = estado === 'completed' && enCapas(a) ? IDG.Capas.partesPendientes(p, S.plan, idx)[0] : null;
		if (pt && pt.cajas < faltan(p)) parte(p, pt.cajas, pt.capa);
		else marcar(p, estado, motivo ? VC.MOTIVO_INCIDENCIA_TEXTO[motivo] : null);
		// marcar/parte ya aplicaron el cambio en pantalla: se dice lo que queda con el estado nuevo.
		var a2 = activo() || a, resto = pendientesVoz(a2);
		var base0 = estado === 'completed' ? VC.FRASES.productoListo(p.codigo, resto.length) : VC.FRASES.incidencia(p.codigo, VC.MOTIVO_INCIDENCIA_TEXTO[motivo || 'otro'], resto.length);
		vozDecir(resto.length ? base0 + ' Sigue: ' + decirProducto(a2, resto[0]) : base0);
	}
	/** Al tomar un marbete por voz: se lee el marbete y el primer producto. */
	function anunciarTomado() {
		var a = activo(); if (!a) return;
		var o = pendientesVoz(a);
		vozDecir(VC.FRASES.marbeteTomado(a.code, IDG.unidades(a), (a.products || []).length, IDG.minutosEsperados(a, S.regla)) + (o.length ? ' Primero: ' + decirProducto(a, o[0]) : ''));
	}
	function decirSiguienteDeCola(prefijo) {
		var sig = siguienteDeCola();
		vozDecir((prefijo || '') + (sig ? VC.FRASES.siguienteEnCola(sig.code, sig.totalProducts || (sig.products || []).length) + ' Di tomar siguiente.' : VC.FRASES.colaVacia));
	}
	function vozTomar() {
		if (activo()) { vozDecir(VC.FRASES.yaTienesMarbete); return; }
		if (!IDG.Senal.online) { vozDecir(VC.FRASES.sinSenalTomar); return; }
		var f = miFamilia();
		if (!f) { vozDecir(VC.FRASES.sinFamilia); return; }
		if (!jornadaActiva()) { vozDecir('La jornada no ha iniciado.'); return; }
		if (jornadaPausada()) { vozDecir('La jornada está en pausa.'); return; }
		if (!ordenarCola(colaDe(f)).length) { vozDecir(VC.FRASES.colaVacia); return; }
		ui.resumen = null;
		tomar(null, true);
	}
	function vozTerminar(c) {
		var a = activo();
		if (!a) { if (c.luego === 'tomar') vozTomar(); else decirSiguienteDeCola(); return; }
		var orden = pendientesVoz(a);
		// «Ya terminé» en el último producto: se marca listo y se cierra el marbete.
		if (orden.length === 1 && !a.pausedAt && !IDG.prodInc(a.products[orden[0]])) { marcar(a.products[orden[0]], 'completed'); a = activo(); orden = pendientesVoz(a); }
		if (orden.length) {
			vozDecir(VC.FRASES.faltanAntesDeTerminar(orden.length) + ' Sigue: ' + decirProducto(a, orden[0]) + ' Di listo cuando lo tengas.');
			return;
		}
		var abiertos = (a.products || []).filter(function (p) { return !IDG.prodCerrado(p); });
		if (abiertos.length) { vozDecir(abiertos.length + ' producto' + (abiertos.length === 1 ? '' : 's') + ' con incidencia sin completar. Complétalo cuando lo tengas, o espera la respuesta del supervisor.'); return; }
		if (!IDG.Senal.online) { vozDecir('Sin señal no se puede terminar el marbete. Lo marcado ya quedó guardado en el celular.'); return; }
		var sig = siguienteDeCola(a.id);
		accion('marbetes/' + a.id + '/terminar', {}).then(function (r) {
			var re = r.resumen || {}, minutos = re.min || 0;
			var fin = VC.FRASES.terminado(minutos, re.esperado && minutos > 0 ? Math.round(re.esperado / minutos * 100) : null);
			if (c.luego === 'tomar' && sig) { vozDecir(fin + ' Tomando el siguiente.'); tomar(null, true); return; }
			ui.resumen = re; pintar();
			vozDecir(sig ? fin + ' ' + VC.FRASES.siguienteEnCola(sig.code, sig.totalProducts || (sig.products || []).length) + ' Di tomar siguiente.' : fin + ' ' + VC.FRASES.colaVacia);
		}).catch(function (e) { if (e && e.message !== 'ocupado') vozDecir(((e.datos && e.datos.titulo) || 'No se pudo terminar') + '.'); });
	}
	function vozPausa(mot) {
		var a = activo();
		if (IDG.enAlmuerzo(IDG.ahora(), alm())) { vozDecir('Estás en hora de almuerzo: el cronómetro ya está detenido.'); return; }
		if (!IDG.Senal.online) { vozDecir('Sin señal no se puede pausar. Espera la señal.'); return; }
		var usos = (S.usosMotivo || {})[mot ? mot.id : ''] || 0;
		if (mot && mot.maxPorTurno && usos >= mot.maxPorTurno) { vozDecir('Ya usaste ' + mot.nombre + ' ' + mot.maxPorTurno + ' veces en el turno. Avisa a tu supervisor.'); return; }
		accion('marbetes/' + a.id + '/pausar', mot ? { motivo: mot.id } : {}, pausaLocal(a, mot)).then(function () { vozDecir(VC.FRASES.pausa(mot ? mot.nombre : '', mot ? (+mot.minutos || null) : null)); })
			.catch(function (e) { if (e && e.message !== 'ocupado') vozDecir(((e.datos && e.datos.titulo) || 'No se pudo pausar') + '.'); });
	}

	function ejecutarVoz(alts) {
		if (!alts.length) { vozDecir(VC.FRASES.noEntendi); return; }
		var mots = motivosVoz(), lista = S.bodega.pausaMotivos || [];
		// Respuesta a una pregunta pendiente («¿qué pasó?», «¿qué pausa?»).
		var pend = vozPregunta; vozPregunta = null;
		if (pend) {
			var t0 = VC.sinActivacion(VC.normalizar(alts[0]));
			if (pend === 'incidencia') {
				var mi = alts.map(function (x) { return VC.motivoIncidencia(VC.sinActivacion(VC.normalizar(x))); }).filter(Boolean)[0] || null;
				if (mi && activo()) { IDG.Voz.contar(true); marcarPorVoz(activo(), 'incident', mi); return; }
			} else {
				var id = alts.map(function (x) { return VC.motivoPausa(VC.sinActivacion(VC.normalizar(x)), mots); }).filter(Boolean)[0] || null;
				var mp = id ? lista.find(function (x) { return x.id === id; }) : null;
				if (mp && activo()) { IDG.Voz.contar(true); vozPausa(mp); return; }
			}
			if (/cancel|nada|olvida/.test(t0)) { vozDecir(VC.FRASES.cancelado); return; }
		}
		var c = VC.interpretar(alts, { motivosPausa: mots });
		IDG.Voz.contar(c.tipo !== 'no_entendido');
		var a = activo(), quedan = a ? pendientesVoz(a).length : 0;
		switch (c.tipo) {
			case 'no_entendido':
				// Primera vez: pide repetir y vuelve a escuchar. Si vuelve a fallar, da ejemplos.
				if (Date.now() - vozNoEntendi > 15000) { vozNoEntendi = Date.now(); vozDecir(VC.FRASES.noTeEntendi, function () { IDG.Voz.escuchar(); }); }
				else { vozNoEntendi = 0; vozDecir(VC.FRASES.noEntendi); }
				return;
			case 'activacion': vozDecir(VC.FRASES.dime, function () { IDG.Voz.escuchar(); }); return;
			case 'ayuda': vozDecir(VC.FRASES.ayuda); return;
			case 'repetir': IDG.Voz.repetir(); return;
			case 'cancelar': vozDecir(VC.FRASES.cancelado); return;
			case 'cuanto_llevo': {
				var st = S.stats || {}, yo = (S.ranking || []).find(function (x) { return x.armadorId === S.yo.id; });
				var extra = a ? ' En el marbete actual ' + (quedan ? (quedan === 1 ? 'te falta 1 producto' : 'te faltan ' + quedan + ' productos') : 'ya marcaste todo') + '.' : '';
				vozDecir(VC.FRASES.llevo(st.marbetes || 0, st.undHora || null, (st.hoy && st.hoy.total) || 0, yo && (S.ranking || []).length > 1 ? yo.puesto : null) + extra);
				return;
			}
			case 'que_sigue':
				if (a) { if (quedan) vozDecir('Te ' + (quedan === 1 ? 'falta 1 producto' : 'faltan ' + quedan + ' productos') + '. ' + decirProducto(a, pendientesVoz(a)[0])); else vozDecir(VC.FRASES.todosMarcados); return; }
				decirSiguienteDeCola();
				return;
			case 'tomar': vozTomar(); return;
			case 'listo': {
				if (!a) { vozDecir(VC.FRASES.sinMarbete); return; }
				if (a.pausedAt) { vozDecir(VC.FRASES.enPausa); return; }
				if (a.bloqueo) { vozDecir('Tu marbete está bloqueado. Espera a que lo desbloqueen.'); return; }
				var o = pendientesVoz(a), ps = a.products || [], actual = o.length ? ps[o[0]] : null;
				if (actual && c.codigo && !VC.codigoCoincide(c.codigo, actual.codigo)) {
					// Checklist libre: si nombró otro producto pendiente del marbete, se marca ese.
					var otro = ps.findIndex(function (p) { return pendiente(p) && VC.codigoCoincide(c.codigo, p.codigo); });
					if (otro >= 0) { marcarPorVoz(a, 'completed', null, otro); return; }
					vozDecir(VC.FRASES.codigoNoCoincide(actual.codigo, actual.descripcion));
					return;
				}
				marcarPorVoz(a, 'completed');
				return;
			}
			case 'incidencia':
				if (!a) { vozDecir(VC.FRASES.sinMarbete); return; }
				if (!c.motivo) { vozPregunta = 'incidencia'; vozDecir(VC.FRASES.incidenciaQueMotivo, function () { IDG.Voz.escuchar(); }); return; }
				marcarPorVoz(a, 'incident', c.motivo);
				return;
			case 'pausa': {
				if (!a) { vozDecir(VC.FRASES.sinMarbete); return; }
				if (a.pausedAt) { vozDecir('Ya estás en pausa. Di reanudar al volver.'); return; }
				var mot = c.motivoId ? lista.find(function (x) { return x.id === c.motivoId; }) : null;
				if (!mot && lista.length) { vozPregunta = 'pausa'; vozDecir(VC.FRASES.pausaQueMotivo(lista.map(function (m) { return m.nombre; })), function () { IDG.Voz.escuchar(); }); return; }
				vozPausa(mot || null);
				return;
			}
			case 'reanudar':
				if (!a || !a.pausedAt) { vozDecir(VC.FRASES.noEnPausa); return; }
				if (a.bloqueo) { vozDecir('Tu marbete está bloqueado: sigue solo cuando lo desbloqueen.'); return; }
				if (!IDG.Senal.online) { vozDecir('Sin señal no se puede reanudar. Espera la señal.'); return; }
				accion('marbetes/' + a.id + '/reanudar', {}, reanudarLocal(a)).then(function () { vozDecir(VC.FRASES.reanudado); }).catch(function (e) { if (e && e.message !== 'ocupado') vozDecir(((e.datos && e.datos.titulo) || 'No se pudo reanudar') + '.'); });
				return;
			case 'terminar': vozTerminar(c); return;
		}
	}

	// ─── Plantillas ───────────────────────────────────────────────────────
	function chip(on, extra) { return 'padding:6px 12px;border-radius:999px;border:1px solid ' + (on ? 'var(--accent)' : 'var(--line)') + ';background:' + (on ? 'var(--accent)' : 'var(--panel)') + ';color:' + (on ? '#fff' : 'var(--mut)') + ';font-size:13px;font-weight:700;font-family:inherit;line-height:1.3;cursor:pointer;white-space:nowrap;' + (extra || ''); }
	function selectorOrden(titulo, campo) {
		var ops = [['normal', 'Normal'], ['mayor', '▼ Mayor'], ['menor', '▲ Menor']];
		return '<div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:8px 0 12px" role="group"><span style="font-size:13px;color:var(--faint);font-weight:600">' + titulo + ':</span>' +
			ops.map(function (o) { return '<button type="button" data-orden="' + campo + '" data-v="' + o[0] + '" style="' + chip(ui.pref[campo] === o[0]) + '">' + o[1] + '</button>'; }).join('') +
			((S.bodega.skusPrioritarios || []).length ? '<button type="button" data-orden="prioritarios" style="' + chip(ui.pref.prioritarios, ui.pref.prioritarios ? 'background:#B45309;border-color:#B45309' : '') + '">★ Prioritarios</button>' : '') + '</div>';
	}

	function relojDe(a) { return IDG.efectivoMs(a, IDG.ahora(), alm()); }
	function pausaInfo(a) {
		if (!a || !a.pausedAt) return null;
		var usado = IDG.duracionPausaMs(a.pausedAt, IDG.ahora(), alm()), lim = a.pausaMotivo && a.pausaMotivo.minutos ? a.pausaMotivo.minutos * 60000 : null;
		return { usado: usado, lim: lim, restante: lim !== null ? lim - usado : null, excedido: lim !== null && usado > lim };
	}

	function tarjetaActivo(donde) {
		var a = activo(); if (!a) return '';
		var enAlm = IDG.enAlmuerzo(IDG.ahora(), alm()), pi = pausaInfo(a), pausado = !!a.pausedAt;
		var esp = IDG.minutosEsperados(a, S.regla), min = relojDe(a) / 60000, avance = esp ? min / esp : null;
		var tono = avance === null ? 'ok' : avance <= 0.85 ? 'ok' : avance <= 1 ? 'warn' : 'late';
		var rest = esp !== null ? esp - min : null;
		var ps = a.products || [], hechos = ps.filter(function (p) { return !pendiente(p); }).length, todos = ps.length && ps.every(IDG.prodCerrado);
		var estado = enAlm ? 'EN ALMUERZO' : pausado ? (pi && pi.excedido ? 'PAUSA EXCEDIDA' : 'EN PAUSA') : 'EN CURSO';
		return '<div class="arm2-act ' + (pausado ? 'paused ' : '') + (pi && pi.excedido ? 'excedida' : '') + '"><div class="arm2-act-top"><span class="arm2-act-state" data-reloj="estado">' + estado + '</span><span class="arm2-act-code mono">' + esc(a.code) + '</span></div>' +
			'<div class="arm2-act-main"><div><div class="arm2-act-time mono" data-reloj="tiempo">' + IDG.fmtReloj(relojDe(a) / 1000) + '</div><div class="arm2-act-sub">tiempo de trabajo' + (enAlm ? ' · detenido por almuerzo' : pausado && !(pi && pi.excedido) ? ' · detenido por la pausa' : '') + '</div></div>' +
			(esp !== null ? '<div class="arm2-act-meta ' + tono + '"><div class="arm2-act-meta-v mono">' + IDG.fmtDuracion(esp) + '</div><div class="arm2-act-sub">esperado</div></div>' : '') + '</div>' +
			(esp !== null ? '<div class="arm2-bar ' + tono + '"><span data-reloj="barra" style="width:' + Math.min(100, (avance || 0) * 100) + '%"></span></div><div class="arm2-act-rule"><span>' + esc(IDG.explicacion(a, S.regla)) + '</span><b class="' + tono + '" data-reloj="resta">' + (rest !== null && rest >= 0 ? 'quedan ' + IDG.fmtDuracion(rest) : '+' + IDG.fmtDuracion(Math.abs(rest || 0)) + ' sobre lo esperado') + '</b></div>' : '') +
			'<div class="arm2-act-info">' + (a.rutaCorta ? '<span style="font-weight:800;color:var(--tx)">Ruta ' + esc(a.rutaCorta) + '</span>' : '') + IDG.chipT2(a) + '<span>' + esc(a.zonaCode) + '</span><span>' + IDG.unidades(a) + ' und</span><span>' + hechos + '/' + ps.length + ' productos</span>' +
			(a.pallet ? '<span>Pallet ' + esc(a.pallet) + (a.palletTotal ? '/' + esc(a.palletTotal) : '') + '</span>' : '') + (a.camion ? '<span>Camión ' + esc(a.camion) + '</span>' : '') + (a.placa ? '<span>Placa ' + esc(a.placa) + '</span>' : '') + '</div>' +
			IDG.avisoOperacion(a) +
			'<div class="arm2-act-btns">' + (!pausado && !enAlm ? '<button class="arm-action-btn arm2-btn-pause" data-acc="pausar">⏸ Pausa</button>' : pausado && !a.bloqueo ? '<button class="arm-action-btn primary" data-acc="reanudar">▶ Reanudar</button>' : '') +
			(donde === 'mapa' ? '<button class="arm-action-btn primary" data-acc="ver-productos">' + I.box + ' Ver productos</button>'
				: '<button class="arm-action-btn scan" data-acc="terminar" ' + (!todos ? 'style="opacity:.55;cursor:not-allowed"' : '') + '>' + (!todos ? '🔒 Faltan ' + ps.filter(function (p) { return !IDG.prodCerrado(p); }).length + ' de ' + ps.length : (ui.ocupado ? '⏳ Terminando…' : '✓ Terminé este marbete')) + '</button>') + '</div></div>';
	}

	function vistaMapa() {
		var f = miFamilia(), a = activo(), h = '<div class="arm-map-view">';
		if (!f) {
			h += '<div class="arm2-fam arm2-fam--none"><div class="arm2-fam-lock">🔒</div><div><div class="arm2-fam-k">Sin familia asignada</div><div class="arm2-fam-t">Aún no puedes tomar marbetes</div><div class="arm2-fam-d">Tu supervisor te asignará una familia. Cuando lo haga, aparecerá aquí al instante, sin recargar.</div></div></div>';
		} else {
			var lista = S.marbetes.filter(function (m) { return m.zonaId === f.id; });
			var cola = lista.filter(function (m) { return m.status === 'pending' && !m.armadorId; }), enProc = lista.filter(function (m) { return m.status === 'active'; }), hechos = lista.filter(function (m) { return m.status === 'completed'; });
			var total = lista.filter(function (m) { return m.status !== 'cancelled'; }).length, pct = total ? Math.round(hechos.length / total * 100) : 0;
			var sig = ordenarCola(cola)[0], espSig = sig ? IDG.minutosEsperados(sig, S.regla) : null, uh = IDG.undHoraDe(f.code, S.regla);
			h += '<div class="arm2-fam"><div class="arm2-fam-top"><div><div class="arm2-fam-k">Tu familia</div><div class="arm2-fam-code mono">' + esc(f.code) + '</div>' + (f.name && f.name !== f.code ? '<div class="arm2-fam-d">' + esc(f.name) + '</div>' : '') + '</div>' +
				'<div class="arm2-ring" style="--p:' + pct + '"><svg viewBox="0 0 44 44"><circle cx="22" cy="22" r="18" class="bg"/><circle cx="22" cy="22" r="18" class="fg" style="stroke-dasharray:' + (pct / 100 * 113.1) + ' 113.1"/></svg><b class="mono">' + pct + '%</b></div></div>' +
				'<div class="arm2-fam-stats"><div><b class="mono">' + cola.length + '</b><span>en cola</span></div><div><b class="mono">' + enProc.length + '</b><span>en proceso</span></div><div><b class="mono">' + hechos.length + '</b><span>terminados</span></div><div><b class="mono">' + (uh || '—') + '</b><span>und/h esperadas</span></div></div>' +
				(!a && cola.length > 1 ? selectorOrden('Orden de la cola', 'cola') : '') +
				(!a && sig ? '<div class="arm2-fam-next"><span>Siguiente: <b class="mono">' + esc(sig.code) + '</b> · ' + IDG.unidades(sig) + ' und · ' + sig.totalProducts + ' productos' + (sig.rutaCorta ? ' · <b>Ruta ' + esc(sig.rutaCorta) + '</b>' : '') + '</span>' + (espSig ? '<span class="arm2-chip">≈ ' + IDG.fmtDuracion(espSig) + '</span>' : '') + '</div>' : '');
			if (!a) {
				h += '<div class="arm2-fam-actions">' + (!jornadaActiva() ? '<div class="arm2-note">⏸ La jornada no ha iniciado. Espera a que el administrador inicie las labores.</div>'
					: jornadaPausada() ? '<div class="arm2-note warn">⏸ La jornada está en pausa. Espera a que el administrador la reanude.</div>'
						: !cola.length ? '<div class="arm2-note ok">✓ No hay marbetes en cola en tu familia. Cuando carguen más aparecerán aquí.</div>'
							: '<div style="display:grid;gap:8px"><button class="arm-action-btn scan" data-acc="tomar-siguiente" ' + (ui.ocupado ? 'disabled' : '') + '>' + (ui.ocupado ? '⏳ Tomando ' + esc(sig.code) + '…' : navigator.onLine ? '▶ Tomar el siguiente (' + esc(sig.code) + ')' : '📵 Necesitas señal para tomar') + '</button>' +
							'<button class="arm-action-btn" style="background:var(--panel2);border:1px solid var(--line);color:var(--tx);padding:12px" data-acc="ver-familia">' + I.box + ' Ver todos los marbetes de ' + esc(f.code) + '</button></div>') + '</div>';
			}
			h += '</div>';
		}
		if (a) h += tarjetaActivo('mapa');
		h += '<div class="arm-map-header" style="margin-top:16px"><h2>Mapa de la bodega</h2><span class="arm-zone-count">' + S.familias.length + ' familias</span></div><div class="arm-map-grid">';
		if (!S.familias.length) h += '<div class="arm-empty-map"><div style="font-size:40px;margin-bottom:12px">🗺️</div><div style="font-weight:600;margin-bottom:4px">Sin familias registradas</div><div style="font-size:12px;color:var(--faint)">Tu administrador todavía no ha configurado familias</div></div>';
		else {
			h += '<div class="arm2-grid">' + S.familias.slice().sort(function (x, y) { return (tieneAcceso(y.code) ? 1 : 0) - (tieneAcceso(x.code) ? 1 : 0) || x.code.localeCompare(y.code); }).map(function (z) {
				var mia = tieneAcceso(z.code), st = a && a.zonaCode === z.code ? 'active' : z.cola ? 'queue' : z.hechos ? 'done' : 'mine';
				return '<button class="arm2-tile ' + (mia ? 'mia st-' + st : 'lock') + '" data-familia="' + esc(z.code) + '"><span class="arm2-tile-code mono">' + esc(z.code.replace(/^.*_/, '')) + '</span><span class="arm2-tile-sub">' +
					(mia ? (st === 'active' ? '● en curso' : st === 'done' ? '✓ al día' : z.cola ? z.cola + ' en cola' : 'tu familia') : '🔒 sin acceso') + '</span></button>';
			}).join('') + '</div>';
		}
		h += '</div><div class="arm-legend"><span><i style="background:var(--accent)"></i> Tu familia</span><span><i style="background:var(--s-active)"></i> En curso</span><span><i style="background:var(--s-done)"></i> Al día</span><span><i style="background:var(--line2)"></i> Sin acceso</span></div></div>';
		return h;
	}

	function vistaZona() {
		var z = famCode(ui.zona), a = activo();
		if (!z) { ui.vista = 'mapa'; return vistaMapa(); }
		var aqui = a && a.zonaCode === z.code;
		if (!tieneAcceso(z.code) && !aqui) {
			return '<div class="arm-zone-detail"><button class="arm-back-btn" data-vista="mapa">← Volver al mapa</button><div class="arm2-fam arm2-fam--none"><div class="arm2-fam-lock">🔒</div><div><div class="arm2-fam-k">Sin acceso</div><div class="arm2-fam-t">' + esc(z.code) + ' no es tu familia</div><div class="arm2-fam-d">' + (S.yo.zonaAsignadaCode ? 'Solo puedes ver y tomar marbetes de ' + esc(S.yo.zonaAsignadaCode) + '. Si necesitas trabajar aquí, pide a tu supervisor que te cambie de familia.' : 'Tu supervisor todavía no te ha asignado una familia.') + '</div></div></div></div>';
		}
		var todos = S.marbetes.filter(function (m) { return m.zonaId === z.id; }).sort(function (x, y) { return x.code.localeCompare(y.code); });
		var pend = todos.filter(function (m) { return m.status === 'pending'; }), act = todos.filter(function (m) { return m.status === 'active'; }), hech = todos.filter(function (m) { return m.status === 'completed'; });
		var st = aqui ? 'active' : pend.length ? 'queue' : todos.length && todos.every(function (m) { return m.status === 'completed' || m.status === 'cancelled'; }) ? 'done' : 'mine';
		var h = '<div class="arm-zone-detail"><button class="arm-back-btn" data-vista="mapa">← Volver al mapa</button><div class="arm-zone-detail-header"><div class="arm-zone-detail-status" data-status="' + st + '">' +
			({ active: '● En curso', mine: '○ Tu familia asignada', queue: '● Con marbetes en cola', done: '✓ Familia completada' })[st] + '</div><h2 class="mono">' + esc(z.code) + '</h2></div>';
		if (aqui) h += '<div style="margin-bottom:16px">' + tarjetaActivo('zona') + '</div>';
		else if (st === 'done') {
			h += '<div class="panel" style="padding:20px;margin-bottom:16px;text-align:center;border-color:var(--s-done)"><div style="font-size:32px;margin-bottom:8px">✓</div><div style="font-weight:700;font-size:15px;color:var(--s-done);margin-bottom:4px">Familia completada</div><div style="font-size:12.5px;color:var(--mut)">Todos los marbetes de esta familia han sido terminados.</div><div style="font-size:12px;color:var(--faint);margin-top:6px">El administrador debe volver a cargar marbetes para reactivar esta familia.</div></div>';
		} else {
			var orden = ordenarCola(pend), sigId = orden[0] && orden[0].id;
			h += '<div class="panel arm-cola" style="padding:16px;margin-bottom:16px"><div class="arm-cola-head"><h3>Marbetes de ' + esc(z.code) + '</h3><span class="arm-cola-count">' + todos.length + '</span></div>' +
				'<p class="arm-cola-hint">Toma el <b>#1</b>. Para tomar otro, termina el que tienes con todos sus productos marcados.</p>' +
				'<div class="arm-cola-stats"><span><i style="background:var(--accent)"></i>' + pend.length + ' en cola</span><span><i style="background:var(--s-active)"></i>' + act.length + ' en proceso</span><span><i style="background:var(--s-done)"></i>' + hech.length + ' terminados</span></div>' + selectorOrden('Orden', 'cola');
			if (!todos.length) h += '<div class="arm-cola-hint" style="padding:12px 0">No hay marbetes en esta familia.</div>';
			h += '<div style="display:flex;flex-direction:column;gap:10px">' + orden.map(function (m, i) {
				var abierto = ui.expandido === m.id, next = m.id === sigId, puede = next && !a && jornadaActiva() && !jornadaPausada(), esp = IDG.minutosEsperados(m, S.regla);
				return '<div class="arm-cola-card' + (next ? ' next' : ' later') + '"><div class="arm-cola-top" data-expandir="' + m.id + '"><span class="arm-cola-num' + (next ? ' on' : '') + '">#' + (i + 1) + '</span><span class="arm-cola-code mono">' + esc(m.code) + '</span><span class="arm-cola-toggle">' + (abierto ? '▲' : '▼') + '</span></div>' +
					'<div class="arm-cola-main">' + (m.rutaCorta ? '<b class="arm-cola-ruta">Ruta ' + esc(m.rutaCorta) + '</b>' : '') + IDG.chipT2(m) + '<span><b>' + IDG.unidades(m) + '</b> cajas · <b>' + m.totalProducts + '</b> productos' + (esp ? ' · ≈ ' + IDG.fmtDuracion(esp) : '') + '</span></div>' +
					'<div class="arm-cola-tags">' + (m.pallet ? '<span>Pallet ' + esc(m.pallet) + (m.palletTotal ? '/' + esc(m.palletTotal) : '') + '</span>' : '') + (m.camion ? '<span>Camión ' + esc(m.camion) + '</span>' : '') + (m.placa ? '<span class="mono">' + esc(m.placa) + '</span>' : '') + (m.fechaEntrega ? '<span>' + esc(m.fechaEntrega) + '</span>' : '') + (m.ruta && m.rutaNombre ? '<span class="mono">' + esc(m.ruta) + '</span>' : '') + '</div>' +
					(abierto ? '<div class="arm-cola-prods">' + ordenProductos(m.products || []).map(function (k) { var p = m.products[k]; return '<div class="arm-cola-prod"><span class="mono">' + esc(p.codigo) + '</span><span>' + IDG.descripcion(p.descripcion) + '</span><b>' + p.cantidad + '</b></div>'; }).join('') + '</div>' : '') +
					(next ? '<div class="arm-cola-actions"><button class="arm-cola-take" data-tomar="' + m.id + '" ' + (puede ? '' : 'disabled') + '>' + (a ? 'Termina tu marbete actual primero' : !jornadaActiva() ? 'Jornada no iniciada' : jornadaPausada() ? 'Jornada pausada' : '▶ Tomar marbete') + '</button>' + (!abierto ? '<button class="arm-cola-ver" data-expandir="' + m.id + '">Ver productos</button>' : '') + '</div>'
						: '<div class="arm-cola-wait">🔒 Se libera cuando se tome el #' + i + '</div>') + '</div>';
			}).join('');
			if (act.length) h += '<div class="arm-cola-group"><div class="arm-cola-group-t">En proceso</div>' + act.map(function (m) { return '<div class="arm-cola-row active"><div><div class="mono arm-cola-row-code">▶ ' + esc(m.code) + '</div><div class="arm-cola-row-sub">' + esc([m.rutaCorta && 'Ruta ' + m.rutaCorta, m.pallet && 'Pallet ' + m.pallet, m.armadorName].filter(Boolean).join(' · ')) + '</div></div><b>' + m.totalUnits + ' <small>cajas</small></b></div>'; }).join('') + '</div>';
			if (hech.length) h += '<div class="arm-cola-group"><button class="arm-cola-group-t btn-link" data-acc="ver-terminados">✓ Terminados (' + hech.length + ') <span>' + (ui.verTerminados ? 'ocultar ▲' : 'ver ▼') + '</span></button>' + (ui.verTerminados ? hech.map(function (m) { return '<div class="arm-cola-row done"><div><div class="mono arm-cola-row-code">✓ ' + esc(m.code) + '</div><div class="arm-cola-row-sub">' + esc([m.rutaCorta && 'Ruta ' + m.rutaCorta, m.pallet && 'Pallet ' + m.pallet].filter(Boolean).join(' · ')) + '</div></div><b>' + m.totalUnits + ' <small>cajas</small></b></div>'; }).join('') : '') + '</div>';
			h += '</div></div>';
		}
		var uh = IDG.undHoraDe(z.code, S.regla);
		h += '<div class="arm-zone-info-line">' + (z.sector ? '<span>Sector <b>' + esc(z.sector) + '</b></span>' : '') + (z.prioridad ? '<span>Prioridad <b>' + esc(z.prioridad) + '</b></span>' : '') + (uh ? '<span>Ritmo <b class="mono">' + uh + ' und/h</b></span>' : '') + (z.avgMinutes ? '<span>Prom. <b class="mono">' + z.avgMinutes + ' min</b></span>' : '') + '</div>';
		if (aqui) h += checklist(a);
		if (z.incidentNote) h += '<div class="arm-incident-note"><strong>Incidencia:</strong> ' + esc(z.incidentNote) + '</div>';
		return h + '</div>';
	}

	function checklist(a) {
		var ps = a.products || [], hechos = ps.filter(function (p) { return !pendiente(p); }).length, pct = ps.length ? Math.round(hechos / ps.length * 100) : 0;
		var todosCerrados = ps.length && ps.every(IDG.prodCerrado), incSinCompletar = ps.filter(function (p) { return IDG.prodInc(p) && !IDG.prodListo(p); }).length;
		var orden = ordenProductos(ps), set = prioSet(), sig = orden.find(function (i) { return pendiente(ps[i]); });
		// Plan por capas: se ofrece siempre; arranca en «capas» si el marbete trae camas (formato MBT).
		var vista = vistaProductos(a);
		var h = '<div class="arm-products"><div class="arm-products-header"><h3>Productos <span class="arm-products-progress mono">' + hechos + '/' + ps.length + '</span></h3>' +
			(S.plan && S.plan.capas.length ? '<div class="arm-seg" role="group" aria-label="Cómo ver los productos">' + [['capas', '🧱 Capas'], ['lista', '📋 Lista']].map(function (x) { return '<button type="button" class="' + (vista === x[0] ? 'on' : '') + '" aria-pressed="' + (vista === x[0]) + '" data-vprod="' + x[0] + '">' + x[1] + '</button>'; }).join('') + '</div>' : '') + '</div>' +
			'<div class="arm-progress-bar"><div class="arm-progress-fill" style="width:' + pct + '%" data-done="' + (pct === 100) + '"></div></div>' +
			(modoEsc() !== 'no' && !todosCerrados ? '<button type="button" class="arm-action-btn primary" style="width:100%;margin:10px 0 4px" data-acc="escanear">📷 Escanear caja' + (modoEsc() === 'obligatorio' ? ' (obligatorio)' : '') + '</button>' : '');
		if (vista === 'capas') {
			h += IDG.Capas.html(S.plan, ps, ui.capas, a.planFeedback);
			h += todosCerrados ? '<div class="arm-products-complete">✓ Todos los productos marcados — ya puedes terminar el marbete</div>' : avisoInc(incSinCompletar);
			return h + '</div>';
		}
		h += '<div class="arm-products-tools"><button type="button" class="arm-tool-btn' + (ui.ocultarListos ? ' on' : '') + '" data-acc="ocultar">' + (ui.ocultarListos ? 'Ver todos (' + ps.length + ')' : 'Solo pendientes (' + (ps.length - hechos) + ')') + '</button><button type="button" class="arm-tool-btn' + (ui.verLeyenda ? ' on' : '') + '" data-acc="leyenda">🎨 Colores</button></div>' +
			(ui.verLeyenda ? IDG.leyenda() : '') + selectorOrden('Orden', 'productos') + '<div class="arm-products-list">';
		h += orden.map(function (i) {
			var p = ps[i], listo = !pendiente(p), sug = i === sig, conInc = IDG.prodInc(p);
			if (listo && ui.ocultarListos) return '';
			return '<div class="arm-product-row ' + (listo ? 'done ' : '') + (conInc ? 'incident' : '') + '" data-status="' + (p.status || 'pending') + '"' + (sug && !listo ? ' style="box-shadow:inset 3px 0 0 var(--accent)"' : '') + '>' +
				'<div class="arm-product-check">' + (listo ? '<button class="arm-check-btn completed" data-deshacer="' + p.id + '" title="Listo' + (conInc ? ' (con incidencia)' : '') + ' · toca para deshacer">✓</button>' : '<button class="arm-check-btn pending' + (sug ? ' next' : '') + '" data-listo="' + p.id + '" title="' + (conInc ? 'Completar (la incidencia la responde el supervisor)' : 'Marcar como listo') + '">○</button>') + '</div>' +
				'<div class="arm-product-info"><div class="arm-product-code mono">' + esc(p.codigo) + (esPrio(p, set) ? '<span title="Producto prioritario" style="margin-left:6px;color:#B45309;font-weight:800">★</span>' : '') +
				(p.agregadoAt ? '<span title="Agregado por ' + esc(p.agregadoPorName || 'el administrador') + '" style="margin-left:6px;font-size:11px;font-weight:800;color:#7C3AED;border:1px solid #7C3AED;border-radius:999px;padding:0 6px;font-family:inherit">AGREGADO</span>' : '') +
				(sug && !listo ? '<span style="margin-left:6px;font-size:11px;font-weight:800;color:var(--accent);font-family:inherit">SUGERIDO</span>' : '') +
				(p.escaneadoAt ? '<span title="Caja escaneada" style="margin-left:6px;font-size:11px;font-weight:800;color:#16A34A;border:1px solid #16A34A;border-radius:999px;padding:0 6px;font-family:inherit">▣ ESCANEADO</span>' : ES.exige(modoEsc(), p) ? '<span title="Escanea la caja para marcarlo" style="margin-left:6px;font-size:11px;font-weight:800;color:#B45309;font-family:inherit">▣ ESCANEAR</span>' : '') + '</div>' +
				'<div class="arm-product-desc"' + (listo ? '' : ' style="color:var(--tx)"') + '>' + IDG.descripcion(p.descripcion, listo) + '</div>' +
				(p.partes && p.partes.length ? '<div class="mono" style="font-size:13px;margin-top:2px;color:' + (listo ? 'var(--faint)' : 'var(--accent)') + ';font-weight:700">Puestas ' + puestas(p) + ' de ' + p.cantidad + (!listo && faltan(p) > 0 ? ' · faltan ' + faltan(p) : '') + '<span style="font-weight:500;color:var(--faint)"> (' + p.partes.map(function (x) { return x.cantidad + (x.capa ? '·c' + x.capa : ''); }).join(' + ') + ')</span></div>' : '') +
				(conInc ? '<button type="button"' + (listo ? '' : ' data-quitar-inc="' + p.id + '" title="Toca para quitar el reporte"') + ' style="display:block;text-align:left;margin-top:4px;padding:3px 8px;border-radius:8px;border:1px solid #DC2626;background:rgba(220,38,38,.08);color:#DC2626;font-size:12.5px;font-weight:700;line-height:1.35;cursor:' + (listo ? 'default' : 'pointer') + ';font-family:inherit">⚠ Incidencia reportada' + (p.incidentNote ? ': ' + esc(p.incidentNote) : '') +
					'<span style="display:block;font-weight:600;color:' + (p.incidentResolvedAt ? '#16A34A' : '#B45309') + '">' + (p.incidentResolvedAt ? '✓ Respondida por ' + esc(p.incidentResolvedByName || 'el supervisor') + (p.incidentResolutionNote ? ': ' + esc(p.incidentResolutionNote) : '') : 'Esperando respuesta del supervisor') + (!listo ? ' · sin completar' : '') + '</span></button>' : '') +
				(listo && p.completedAt ? '<div class="arm-product-time mono">' + new Date(p.completedAt).toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit', second: '2-digit' }) + '</div>' : '') + '</div>' +
				'<div class="arm-product-qty">' + IDG.cantidadGrande(!listo && p.partes && p.partes.length ? faltan(p) : p.cantidad, listo) + '</div>' +
				(!listo ? '<button class="arm-incident-btn" style="font-size:13px;font-weight:800" data-partes="' + p.id + '" title="Poner la cantidad por partes (ej. 12 abajo y 5 arriba)">½</button>' : '') +
				(!listo && !conInc ? '<button class="arm-incident-btn" data-incidencia="' + p.id + '" title="Reportar incidencia">!</button>' : '') + '</div>';
		}).join('') + '</div>';
		h += todosCerrados ? '<div class="arm-products-complete">✓ Todos los productos marcados — ya puedes terminar el marbete</div>'
			: avisoInc(incSinCompletar) + '<div style="margin-top:12px;font-size:13.5px;color:var(--faint);text-align:center">' + (modoEsc() !== 'no' ? 'Escanea cada caja y queda lista' + (modoEsc() === 'obligatorio' ? ' (los que dicen ▣ ESCANEAR no se marcan sin escanear)' : '') + ' · ' : 'Marca en el orden que armes el pallet: ') + '○ listo · ! reportar incidencia (queda sin completar) · toca ✓ para deshacer.</div>';
		return h + '</div>';
	}
	function avisoInc(n) {
		return n ? '<div style="margin-top:12px;padding:8px 12px;border-radius:10px;border:1px solid #DC2626;background:rgba(220,38,38,.06);color:#DC2626;font-size:13.5px;font-weight:700;text-align:center">⚠ ' + n + ' producto' + (n === 1 ? '' : 's') + ' con incidencia sin completar. Complétalo (○) cuando lo tengas; el supervisor responde la incidencia.</div>' : '';
	}

	function vistaProductos(a) {
		if (!S.plan || !S.plan.capas.length) return 'lista';
		return ui.vistaProd || ((a.products || []).some(function (p) { return p.camas !== undefined; }) ? 'capas' : 'lista');
	}

	function vistaYo() {
		var st = S.stats, lv = st.level, color = S.yo.color, ini = (S.yo.name || '?')[0];
		var enNivel = lv.points - (lv.next ? [0, 60, 180, 400, 750, 1300][lv.index] : 0), paraSubir = lv.next ? lv.next - [0, 60, 180, 400, 750, 1300][lv.index] : null;
		var ritmo = function (u) { var meta = IDG.undHoraDe(S.yo.zonaAsignadaCode, S.regla) || 0; if (!u) return ['Sin datos', 'var(--panel2)', 'var(--faint)', 'var(--line)']; if (!meta) return ['En marcha', 'var(--accent-soft)', 'var(--accent)', 'var(--accent)']; return u >= meta ? ['🔥 Al ritmo', '#DCFCE7', '#166534', '#86EFAC'] : u >= meta * 0.85 ? ['Cerca', '#FEF3C7', '#92400E', '#FCD34D'] : ['Por debajo', '#FEE2E2', '#991B1B', '#FCA5A5']; };
		var r = ritmo(st.undHora), a = activo();
		var h = '<div class="arm-yo-view"><div style="position:relative;overflow:hidden;border-radius:16px;padding:16px;background:radial-gradient(600px 300px at 20% 0%,' + color + '18,transparent 60%),linear-gradient(135deg,var(--panel),var(--panel2));border:1px solid var(--line);box-shadow:0 8px 24px -12px rgba(0,0,0,.12)">' +
			'<div style="position:relative;display:flex;gap:14px;align-items:center"><div style="position:relative;flex:none"><div style="width:64px;height:64px;border-radius:16px;display:grid;place-items:center;background:' + color + ';color:#fff;font-weight:900;font-size:22px;border:3px solid var(--panel)">' + esc(ini) + '</div>' +
			'<div style="position:absolute;bottom:-6px;right:-6px;min-width:26px;height:22px;border-radius:999px;background:linear-gradient(135deg,#f59e0b,#fbbf24);color:#fff;display:grid;place-items:center;font-weight:900;font-size:11px;padding:0 6px;border:2px solid var(--panel)">Nv.' + (lv.index + 1) + '</div></div>' +
			'<div style="flex:1;min-width:0"><div style="font-weight:900;font-size:15px;line-height:1.2;display:flex;align-items:center;gap:6px;flex-wrap:wrap">' + esc(S.yo.name) + (S.yo.zonaAsignadaCode ? '<span style="font-size:11px;padding:3px 8px;border-radius:999px;background:var(--accent-soft);color:var(--accent);border:1px solid var(--accent);font-weight:800">Familia ' + esc(S.yo.zonaAsignadaCode) + '</span>' : '<span style="font-size:11px;padding:3px 8px;border-radius:999px;background:var(--panel2);border:1px solid var(--line);color:var(--faint)">Sin familia</span>') + '</div>' +
			'<div style="font-size:11px;color:var(--faint);margin-top:2px">' + lv.icon + ' ' + esc(lv.name) + ' · ' + st.hoy.total + ' XP hoy · ' + st.marbetes + ' marbetes · ' + st.productos + ' productos' + (st.cumplimiento !== null ? ' · ' + st.cumplimiento + '% en su tiempo' : '') + '</div>' +
			'<div style="margin-top:8px;height:8px;border-radius:999px;background:var(--panel);border:1px solid var(--line);overflow:hidden"><div style="height:100%;width:' + (paraSubir ? Math.min(100, enNivel / paraSubir * 100) : 100) + '%;background:linear-gradient(90deg,' + color + ',#34d399);border-radius:999px"></div></div>' +
			'<div style="font-size:10px;color:var(--faint);margin-top:4px;display:flex;justify-content:space-between"><span>' + (paraSubir ? 'XP ' + enNivel + '/' + paraSubir + ' para Nv.' + (lv.index + 2) : 'Nivel máximo') + '</span><span>' + st.historico + ' XP total</span></div></div>' +
			'<div style="text-align:center;flex:none;min-width:70px"><div style="font-size:28px;font-weight:900;line-height:1" class="mono">' + (st.undHora > 0 ? st.undHora : '—') + '</div><div style="font-size:10px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--faint)">und/hora</div><div style="margin-top:6px;font-size:11px;padding:4px 8px;border-radius:999px;background:' + r[1] + ';color:' + r[2] + ';border:1px solid ' + r[3] + ';font-weight:800">' + r[0] + '</div></div></div>' +
			'<div style="position:relative;margin-top:12px;padding:8px 12px;border-radius:10px;background:' + (a ? 'color-mix(in srgb,var(--accent) 10%,transparent)' : 'var(--panel2)') + ';border:1px solid ' + (a ? 'var(--accent)' : 'var(--line)') + ';font-size:12px;font-weight:700">' +
			(a ? '▶ En familia ' + esc(a.zonaCode) + ' — <span class="mono" data-reloj="tiempo">' + IDG.fmtReloj(relojDe(a) / 1000) + '</span>' : st.hoy.total > 0 && paraSubir ? 'Llevas ' + st.hoy.total + ' XP hoy — te faltan ' + Math.max(0, paraSubir - enNivel) + ' XP para el nivel ' + (lv.index + 2) + ' 🔥' : st.hoy.total > 0 ? 'Llevas ' + st.hoy.total + ' XP hoy. ¡Sigue así!' : 'Toma tu siguiente marbete para sumar XP (+1 por producto, +10 al terminar)') + '</div></div>';
		var card = function (ic, v, l) { return '<div class="arm-yo-today-card"><div class="arm-yo-today-icon" style="background:var(--accent);color:#fff"><span style="font-weight:900;font-size:14px">' + ic + '</span></div><div class="arm-yo-today-value mono">' + v + '</div><div class="arm-yo-today-label">' + l + '</div></div>'; };
		h += '<div class="arm-yo-section"><h3>Hoy — tu jornada</h3><div class="arm-yo-today-grid" style="grid-template-columns:repeat(4,1fr)">' + card('📦', st.marbetes, 'Marbetes hoy') + card('✓', st.productos, 'Productos') + card('⏱', st.minPorMarbete ? Math.round(st.minPorMarbete) + 'm' : '—', 'Min/marbete') + card('🎯', st.rendimiento !== null ? st.rendimiento + '%' : '—', 'Rendimiento') + '</div></div>';
		h += '<div class="arm-yo-section"><h3>Ranking del turno</h3><div class="panel" style="padding:6px 0">' + (S.ranking || []).slice(0, 10).map(function (x) {
			var yo = x.armadorId === S.yo.id;
			return '<div style="display:flex;align-items:center;gap:10px;padding:8px 14px;' + (yo ? 'background:var(--accent-soft)' : '') + '"><b class="mono" style="width:22px;color:' + (['#f59e0b', '#94a3b8', '#b45309'][x.puesto - 1] || 'var(--faint)') + '">' + x.puesto + '</b><span style="width:24px;height:24px;border-radius:7px;display:grid;place-items:center;background:' + esc(x.color) + ';color:#fff;font-weight:800;font-size:11px">' + esc(x.nombre[0]) + '</span><span style="flex:1;font-weight:' + (yo ? 800 : 600) + ';font-size:13px">' + esc(yo ? 'Tú' : x.nombre) + '</span><span class="mono" style="font-size:12px;color:var(--mut)">' + x.marbetes + ' mb · ' + x.hoy.total + ' XP</span></div>';
		}).join('') + '</div></div>';
		h += IDG.Voz.htmlAjustes();
		h += '<div class="arm-yo-section"><h3>Tus últimos marbetes</h3>' + ((S.historial || []).length ? '<div class="panel" style="padding:4px 0">' + S.historial.map(function (x) {
			var rend = x.esperado && x.min ? Math.round(x.esperado / x.min * 100) : null;
			return '<div style="display:flex;gap:10px;align-items:center;padding:8px 14px;border-bottom:1px solid var(--line);font-size:12.5px"><b class="mono">' + esc(x.code) + '</b><span style="color:var(--mut);flex:1">' + esc(x.zona || '') + ' · ' + x.unidades + ' und</span><span class="mono">' + IDG.fmtDuracion(x.min) + '</span>' + (rend !== null ? '<b class="mono" style="color:' + (rend >= 100 ? 'var(--s-done)' : rend >= 85 ? 'var(--s-active)' : 'var(--s-not)') + '">' + rend + '%</b>' : '') + '<span class="mono" style="color:var(--faint)">' + IDG.hora(x.finishedAt) + '</span></div>';
		}).join('') + '</div>' : '<div style="font-size:12.5px;color:var(--mut)">Aún no has terminado marbetes.</div>') + '</div>';
		return h + '</div>';
	}

	// ─── Hojas y avisos ───────────────────────────────────────────────────
	function capas() {
		var h = '';
		var a = activo(), pi = pausaInfo(a);
		if (ui.resumen) {
			var r = ui.resumen, rend = IDG.minutosEsperados ? (r.esperado && r.min ? Math.round(r.esperado / r.min * 100) : null) : null, tono = rend === null ? '' : rend >= 100 ? 'ok' : rend >= 85 ? 'warn' : 'late';
			h += '<div class="arm-scan-overlay arm-done-overlay"><div class="arm-finish-icon">✓</div><h3>Marbete ' + esc(r.code) + ' terminado</h3><div class="arm-finish-time mono">' + IDG.fmtReloj(r.segundos) + '</div><div class="arm-finish-sub">Tiempo de trabajo · ' + r.unidades + ' unidades</div>' +
				(r.esperado ? '<div class="arm2-done-rend ' + tono + '"><div><span>Esperado por cantidad</span><b class="mono">' + IDG.fmtDuracion(r.esperado) + '</b></div><div><span>Rendimiento</span><b class="mono">' + (rend === null ? '—' : rend > 300 ? '+300' : rend) + '%</b></div><div class="arm2-done-msg">' + (rend === null ? '' : rend >= 100 ? '¡Dentro del tiempo esperado! +5 XP de bonificación.' : rend >= 85 ? 'Muy cerca del tiempo esperado.' : 'Por encima del tiempo esperado para esta cantidad.') + '</div></div>' : '') +
				(r.excesoPausaMin >= 0.5 ? '<div class="arm-finish-sub" style="color:var(--s-not);font-weight:600;margin-top:8px">⚠ ' + Math.round(r.excesoPausaMin) + ' min de pausa de más contaron como tiempo del marbete</div>' : '') +
				'<div class="arm-finish-sub" style="margin-top:10px;font-weight:600;color:' + (r.pendientesFamilia ? 'var(--tx)' : 'var(--s-done)') + '">' + (r.pendientesFamilia ? 'Quedan ' + r.pendientesFamilia + ' marbete' + (r.pendientesFamilia === 1 ? '' : 's') + ' en ' + esc(r.zona) + '.' : '✓ ' + esc(r.zona) + ' al día: no quedan marbetes pendientes.') + '</div>' +
				'<div style="display:flex;gap:8px;margin-top:16px;flex-wrap:wrap;justify-content:center">' + (r.pendientesFamilia > 0 && tieneAcceso(r.zona) ? '<button class="arm-action-btn scan" style="min-width:180px" data-acc="siguiente">▶ Tomar el siguiente</button>' : '') + '<button class="btn sm" style="min-width:140px" data-acc="cerrar-resumen">Volver al mapa</button></div></div>';
		}
		if (a && a.pausedAt && !ui.resumen) {
			h += '<div class="arm2-pause ' + (pi.excedido ? 'excedida' : '') + '" role="status"><div class="arm2-pause-k">' + (pi.excedido ? '⚠ Te pasaste del tiempo de pausa' : '⏸ ' + esc((a.pausaMotivo && a.pausaMotivo.nombre) || 'En pausa')) + '</div>' +
				(pi.lim ? '<div class="arm2-pause-t mono" data-reloj="pausa">' + (pi.excedido ? '+' : '') + IDG.mmss(pi.restante) + '</div><div class="arm2-pause-d">' + (pi.excedido ? 'Tenías ' + a.pausaMotivo.minutos + ' min. El tiempo de más cuenta como tiempo del marbete y tu supervisor ya ve la alerta.' : 'de ' + a.pausaMotivo.minutos + ' min permitidos · el cronómetro del marbete está detenido') + '</div><div class="arm2-pause-bar"><span data-reloj="pausa-barra" style="width:' + Math.min(100, pi.usado / pi.lim * 100) + '%"></span></div>'
					: '<div class="arm2-pause-d"><span data-reloj="pausa">' + IDG.mmss(pi.usado) + '</span> en pausa · el cronómetro del marbete está detenido</div>') +
				'<button class="arm-action-btn primary" data-acc="reanudar">▶ Reanudar trabajo</button></div>';
		}
		if (ui.hoja && ui.hoja.tipo === 'pausa') {
			h += '<div class="arm2-sheet-back" data-cerrar-hoja><div class="arm2-sheet" role="dialog"><div class="arm2-sheet-h">¿Por qué pausas?</div><div class="arm2-sheet-d">Elige el motivo. Tendrás ese tiempo con el cronómetro detenido; si te pasas, el exceso cuenta como tiempo del marbete.</div><div class="arm2-motivos">' +
				(S.bodega.pausaMotivos || []).map(function (m) { var usos = (S.usosMotivo || {})[m.id] || 0, agot = m.maxPorTurno && usos >= m.maxPorTurno; return '<button class="arm2-motivo ' + (agot ? 'off' : '') + '" ' + (agot ? 'disabled' : '') + ' data-motivo="' + esc(m.id) + '"><b>' + esc(m.nombre) + '</b><span class="mono">' + m.minutos + ' min</span><small>' + (agot ? 'Ya usaste las ' + m.maxPorTurno + ' de este turno' : m.maxPorTurno ? usos + ' de ' + m.maxPorTurno + ' usadas en el turno' : 'sin límite de veces') + '</small></button>'; }).join('') +
				'</div><button class="btn" style="width:100%;margin-top:10px" data-cerrar-hoja>Cancelar</button></div></div>';
		}
		if (ui.hoja && ui.hoja.tipo === 'incidencia') {
			var p = ui.hoja.p;
			h += '<div class="arm2-sheet-back" data-cerrar-hoja><div class="arm2-sheet" role="dialog"><div class="arm2-sheet-h">Reportar incidencia</div><div class="arm2-sheet-d"><b class="mono">' + esc(p.codigo) + '</b> · ' + esc(p.descripcion) + '</div><div class="arm2-motivos">' +
				(S.bodega.incidenciaMotivos || []).map(function (m) { return String(m.nombre || '').trim(); }).filter(Boolean).map(function (t) { return '<button class="arm2-motivo ' + (ui.hoja.nota === t ? 'sel' : '') + '" data-nota="' + esc(t) + '"><b>' + esc(t) + '</b></button>'; }).join('') +
				'</div><textarea class="arm2-textarea" id="inc-nota" placeholder="Detalle (opcional)" rows="2">' + esc(ui.hoja.nota || '') + '</textarea><div style="display:flex;gap:8px;margin-top:10px"><button class="btn" style="flex:1" data-cerrar-hoja>Cancelar</button><button class="btn primary" style="flex:1" data-acc="reportar">Reportar</button></div></div></div>';
		}
		if (ui.hoja && ui.hoja.tipo === 'partes') {
			var q = ui.hoja.p, f = faltan(q), n = ui.hoja.n;
			var ch = 'padding:6px 12px;border-radius:999px;border:1px solid var(--line);background:var(--panel)';
			h += '<div class="arm2-sheet-back" data-cerrar-hoja><div class="arm2-sheet" role="dialog"><div class="arm2-sheet-h">Poner por partes</div><div class="arm2-sheet-d"><b class="mono">' + esc(q.codigo) + '</b> · ' + IDG.descripcion(q.descripcion) + '</div>' +
				'<div style="display:flex;gap:8px;margin:10px 0;font-size:15px"><span style="' + ch + '">Pedido <b>' + q.cantidad + '</b></span><span style="' + ch + '">Puestas <b>' + puestas(q) + '</b></span><span style="' + ch + (f ? ';background:var(--accent);border-color:var(--accent);color:#fff' : '') + '">Faltan <b>' + f + '</b></span></div>' +
				(q.partes && q.partes.length ? '<div style="font-size:14px;color:var(--faint);margin-bottom:8px">Ya pusiste: ' + q.partes.map(function (x) { return '<span class="mono" style="margin-right:8px">' + x.cantidad + (x.capa ? ' (capa ' + x.capa + ')' : '') + '</span>'; }).join('') + '<button type="button" class="btn sm" style="margin-left:4px" data-acc="deshacer-parte">↶ Quitar la última</button></div>' : '') +
				(f > 0 ? '<div style="font-size:13px;font-weight:700;color:var(--faint)">La cantidad que te convenga</div><div style="display:flex;align-items:center;justify-content:center;gap:14px;margin:8px 0 12px"><button type="button" class="btn" style="width:56px;height:56px;font-size:26px;justify-content:center" data-n="-1">−</button><input type="number" inputmode="numeric" min="1" value="' + n + '" id="parte-n" class="mono" style="width:90px;text-align:center;font-size:30px;font-weight:800;border:1px solid var(--line2);border-radius:12px;padding:8px;background:var(--panel2);color:var(--tx)"><button type="button" class="btn" style="width:56px;height:56px;font-size:26px;justify-content:center" data-n="1">+</button></div>' +
					'<div style="display:flex;gap:8px"><button type="button" class="btn" style="flex:1" data-poner="' + f + '">Todo (' + f + ')</button><button type="button" class="btn primary" style="flex:1" data-poner="n">Poner ' + n + '</button></div>' : '') +
				'<button type="button" class="btn" style="width:100%;margin-top:10px" data-cerrar-hoja>Cerrar</button></div></div>';
		}
		if (ui.aviso) {
			var av = ui.aviso;
			h += '<div class="arm2-sheet-back" data-cerrar-aviso><div class="arm2-aviso ' + av.tono + '" role="alertdialog"><div class="arm2-aviso-ic">' + (av.tono === 'lock' ? '🔒' : av.tono === 'warn' ? '⚠' : av.tono === 'ok' ? '✓' : 'i') + '</div><div class="arm2-sheet-h">' + esc(av.titulo) + '</div><div class="arm2-sheet-d" style="white-space:pre-line">' + esc(av.texto || '') + '</div><button class="btn primary" style="width:100%;margin-top:6px" data-cerrar-aviso>Entendido</button></div></div>';
		}
		return h;
	}

	// ─── Pintar todo ──────────────────────────────────────────────────────
	function pintar() {
		var a = activo(), ini = (S.yo.name || '?')[0], scroll = window.scrollY;
		var h = '<header class="arm-topbar"><div class="arm-topbar-left">' + (S.bodega.logoUrl ? '<img src="' + esc(S.bodega.logoUrl) + '" alt="" style="width:52px;height:36px;border-radius:10px;object-fit:contain;background:#fff;border:1px solid var(--line);padding:4px 6px;flex:none">' : '') +
			'<div class="arm-avatar" style="background:' + esc(S.yo.color) + '">' + esc(ini) + '</div><div><div class="arm-name">' + esc(S.yo.name) + '</div><div class="arm-sector">' + esc(S.bodega.name) + '</div></div></div>' +
			'<div class="arm-topbar-right"><button class="arm-icon-btn" data-acc="tema" title="Tema">' + (raizTrazo.classList.contains('dark') ? I.sun : I.moon) + '</button><button class="arm-icon-btn" data-acc="salir" title="Salir">' + I.logout + '</button></div></header>';
		h += IDG.Senal.banner();
		if (a && !ui.resumen) {
			var pi = pausaInfo(a), esp = IDG.minutosEsperados(a, S.regla), enAlm = IDG.enAlmuerzo(IDG.ahora(), alm());
			h += '<div class="arm-timer-bar ' + (pi && pi.excedido ? 'arm2-bar-late' : '') + '"><span class="arm-timer-bar-label">' + (enAlm ? '⏸ EN ALMUERZO' : a.pausedAt ? (pi.excedido ? '⚠ PAUSA EXCEDIDA' : '⏸ ' + esc(((a.pausaMotivo && a.pausaMotivo.nombre) || 'EN PAUSA').toUpperCase())) : '▶ EN CURSO') + '</span><span class="arm-timer-bar-zone mono">' + esc(a.code) + '</span><span class="arm-timer-bar-time mono"><span data-reloj="tiempo">' + IDG.fmtReloj(relojDe(a) / 1000) + '</span>' + (esp ? '<small style="opacity:.7;font-weight:600"> / ' + IDG.fmtDuracion(esp) + '</small>' : '') + '</span></div>';
		}
		h += '<main class="arm-main">' + (ui.vista === 'zona' ? vistaZona() : ui.vista === 'yo' ? vistaYo() : vistaMapa()) + '</main>';
		h += capas();
		h += '<nav class="arm-bottomnav"><button class="' + (ui.vista === 'mapa' ? 'on' : '') + '" data-vista="mapa">' + I.route + '<span>Mapa</span></button><button class="' + (ui.vista === 'zona' ? 'on' : '') + '" data-acc="mi-familia">' + I.box + '<span>Mi familia</span></button><button class="' + (ui.vista === 'yo' ? 'on' : '') + '" data-vista="yo">' + I.trophy + '<span>Yo</span></button></nav>';
		raiz.innerHTML = h;
		var e3 = IDG.$('#idg-estiba3d', raiz);
		if (e3 && a) IDG.Estiba3D.mostrar(e3, S.plan, a.products || [], CFG.rutas.three);
		window.scrollTo(0, scroll);
	}
	var raizTrazo = document.getElementById('idg');

	/** Cada segundo: solo los números del reloj (sin repintar la pantalla). */
	setInterval(function () {
		var a = activo(); if (!a) return;
		var t = IDG.fmtReloj(relojDe(a) / 1000);
		IDG.$$('[data-reloj="tiempo"]', raiz).forEach(function (el) { el.textContent = t; });
		var pi = pausaInfo(a);
		if (pi) {
			var txt = pi.lim ? (pi.excedido ? '+' : '') + IDG.mmss(pi.restante) : IDG.mmss(pi.usado);
			IDG.$$('[data-reloj="pausa"]', raiz).forEach(function (el) { el.textContent = txt; });
			var b = IDG.$('[data-reloj="pausa-barra"]', raiz); if (b && pi.lim) b.style.width = Math.min(100, pi.usado / pi.lim * 100) + '%';
			if (pi.excedido && !IDG.$('.arm2-pause.excedida', raiz)) pintar();
		}
		var esp = IDG.minutosEsperados(a, S.regla);
		if (esp) {
			var min = relojDe(a) / 60000, bar = IDG.$('[data-reloj="barra"]', raiz), rest = IDG.$('[data-reloj="resta"]', raiz);
			if (bar) bar.style.width = Math.min(100, min / esp * 100) + '%';
			if (rest) rest.textContent = esp - min >= 0 ? 'quedan ' + IDG.fmtDuracion(esp - min) : '+' + IDG.fmtDuracion(min - esp) + ' sobre lo esperado';
		}
	}, 1000);

	// ─── Eventos ──────────────────────────────────────────────────────────
	raiz.addEventListener('click', function (ev) {
		var t = ev.target, el;
		if ((el = t.closest('[data-cerrar-aviso]')) && (el === t || el.tagName === 'BUTTON')) { if (el.classList.contains('arm2-sheet-back') && t !== el) return; ui.aviso = null; pintar(); return; }
		if ((el = t.closest('[data-cerrar-hoja]'))) { if (el.classList.contains('arm2-sheet-back') && t !== el) { /* clic dentro de la hoja */ } else { ui.hoja = null; pintar(); return; } }
		if ((el = t.closest('[data-vista]'))) { ui.vista = el.dataset.vista; if (ui.vista === 'mapa') ui.resumen = null; pintar(); window.scrollTo(0, 0); return; }
		if ((el = t.closest('[data-familia]'))) { var code = el.dataset.familia; if (!tieneAcceso(code)) { aviso('lock', code + ': sin acceso', S.yo.zonaAsignadaCode ? 'Solo puedes ver y tomar marbetes de ' + S.yo.zonaAsignadaCode + '.' : 'Tu supervisor todavía no te ha asignado una familia.'); return; } ui.zona = code; ui.vista = 'zona'; pintar(); window.scrollTo(0, 0); return; }
		if ((el = t.closest('[data-orden]'))) { var c = el.dataset.orden; if (c === 'prioritarios') ui.pref.prioritarios = !ui.pref.prioritarios; else ui.pref[c] = el.dataset.v; guardar('pref', ui.pref); pintar(); return; }
		if ((el = t.closest('[data-expandir]'))) { var id = +el.dataset.expandir; ui.expandido = ui.expandido === id ? null : id; pintar(); return; }
		if ((el = t.closest('[data-tomar]'))) { tomar(+el.dataset.tomar); return; }
		var a = activo(), prod = function (id) { return a && (a.products || []).find(function (p) { return p.id === +id; }); };
		if ((el = t.closest('[data-listo]'))) { marcar(prod(el.dataset.listo), 'completed'); return; }
		if ((el = t.closest('[data-deshacer]'))) { var p = prod(el.dataset.deshacer); IDG.confirmar('¿Desmarcar ' + p.codigo + '?', IDG.prodInc(p) ? 'Volverá a quedar sin completar (la incidencia sigue reportada).' : 'Volverá a quedar pendiente.', 'Desmarcar').then(function (ok) { if (ok) marcar(p, 'pending'); }); return; }
		if ((el = t.closest('[data-quitar-inc]'))) { var pq = prod(el.dataset.quitarInc); IDG.confirmar('¿Quitar el reporte de incidencia de ' + pq.codigo + '?', 'Volverá a quedar pendiente.', 'Quitar').then(function (ok) { if (ok) marcar(pq, 'pending'); }); return; }
		if ((el = t.closest('[data-incidencia]'))) { ui.hoja = { tipo: 'incidencia', p: prod(el.dataset.incidencia), nota: '' }; pintar(); return; }
		if ((el = t.closest('[data-partes]'))) { var q = prod(el.dataset.partes); ui.hoja = { tipo: 'partes', p: q, n: Math.max(1, faltan(q)) }; pintar(); return; }
		if (t.closest('[data-senal-ok]')) { IDG.Senal.limpiarError(); return; }
		if ((el = t.closest('[data-vprod]'))) { ui.vistaProd = el.dataset.vprod; guardar('vistaProd', ui.vistaProd); pintar(); return; }
		if ((el = t.closest('[data-capa-ui]'))) { var k = el.dataset.capaUi; ui.capas[k] = k === 'ver3d' ? ui.capas.ver3d === false : !ui.capas[k]; pintar(); return; }
		if ((el = t.closest('[data-capa-poner]'))) {
			var cp = el.dataset.capaPoner.split('|').map(Number), pc = a && a.products[cp[0]];
			if (!pc) return;
			// Si con esta parte se completa el producto, queda listo; si no, queda como parte de esa capa.
			parte(pc, Math.min(cp[1], Math.max(faltan(pc), 0)) || cp[1], cp[2]); return;
		}
		if ((el = t.closest('[data-capa-inc]'))) { var pi2 = a && a.products[+el.dataset.capaInc]; if (pi2) { ui.hoja = { tipo: 'incidencia', p: pi2, nota: '' }; pintar(); } return; }
		if ((el = t.closest('[data-capa-feedback]'))) {
			var fb = el.dataset.capaFeedback, ok = fb === 'ok';
			ui.capas.motivos = false;
			accion('marbetes/' + a.id + '/feedback', { ok: ok, motivo: ok ? null : fb }).catch(function () { /* */ });
			return;
		}
		if ((el = t.closest('[data-nota]'))) { ui.hoja.nota = el.dataset.nota; pintar(); return; }
		if ((el = t.closest('[data-motivo]'))) { ui.hoja = null; var mo = (S.bodega.pausaMotivos || []).find(function (x) { return x.id === el.dataset.motivo; }); accion('marbetes/' + a.id + '/pausar', { motivo: el.dataset.motivo }, pausaLocal(a, mo)).catch(function () { /* */ }); return; }
		if ((el = t.closest('[data-n]'))) { var inp = IDG.$('#parte-n'); ui.hoja.n = Math.max(1, (+inp.value || 0) + (+el.dataset.n)); pintar(); return; }
		if ((el = t.closest('[data-poner]'))) { var hp = ui.hoja, cant = el.dataset.poner === 'n' ? Math.max(1, +IDG.$('#parte-n').value || 0) : +el.dataset.poner; ui.hoja = null; parte(hp.p, cant); return; }
		if (!(el = t.closest('[data-acc]'))) return;
		switch (el.dataset.acc) {
			case 'tomar-siguiente': case 'siguiente': ui.resumen = null; tomar(null); break;
			case 'ver-familia': ui.zona = miFamilia().code; ui.vista = 'zona'; pintar(); break;
			case 'ver-productos': ui.zona = a.zonaCode; ui.vista = 'zona'; pintar(); window.scrollTo(0, 0); break;
			case 'mi-familia':
				if (a) { ui.zona = a.zonaCode; ui.vista = 'zona'; }
				else if (miFamilia()) { ui.zona = miFamilia().code; ui.vista = 'zona'; }
				else { aviso('lock', 'Sin familia asignada', 'Tu supervisor todavía no te ha asignado una familia.'); return; }
				ui.resumen = null; pintar(); break;
			case 'pausar': pausar(); break;
			case 'escanear': camara(); break;
			case 'reanudar': if (sinSenal('reanudar')) return; accion('marbetes/' + a.id + '/reanudar', {}, reanudarLocal(a)).catch(function () { /* */ }); break;
			case 'terminar': terminar(); break;
			case 'cerrar-resumen': ui.resumen = null; ui.vista = 'mapa'; pintar(); break;
			case 'ocultar': ui.ocultarListos = !ui.ocultarListos; pintar(); break;
			case 'leyenda': ui.verLeyenda = !ui.verLeyenda; pintar(); break;
			case 'ver-terminados': ui.verTerminados = !ui.verTerminados; pintar(); break;
			case 'reportar':
				var nota = (IDG.$('#inc-nota').value || '').trim();
				if (!nota) { IDG.toast('Elige o escribe qué pasó.', 'warn'); return; }
				var pp = ui.hoja.p; ui.hoja = null; marcar(pp, 'incident', nota); break;
			case 'deshacer-parte': var hq = ui.hoja.p; ui.hoja = null; parte(hq, -1); break;
			case 'tema': window.IDG_TEMA(); pintar(); break;
			case 'salir': IDG.confirmar('¿Salir de la app?', a ? 'Tu marbete en curso sigue corriendo: al volver a entrar lo encuentras igual.' : '', 'Salir').then(function (ok) { if (ok) document.getElementById('salir').submit(); }); break;
		}
	});
	raiz.addEventListener('input', function (ev) { if (ev.target.id === 'inc-nota' && ui.hoja) ui.hoja.nota = ev.target.value; });
	IDG.Senal.iniciar({
		ping: CFG.rutas.ping, base: base, clave: LS + 'cola', alCambiar: pintar, alEnviar: refrescar,
		// Cada cambio confirmado trae el estado del servidor: se aplica cuando ya no queda nada por enviar.
		alResponder: function (r, restantes) { if (!restantes && r && r.estado) aplicar(r.estado); },
		alRechazar: function (e) {
			if (e.datos && e.datos.estado) aplicar(e.datos.estado); else refrescar();
			aviso('warn', (e.datos && e.datos.titulo) || 'No se guardó un cambio', e.message || 'El servidor no lo aceptó.');
		},
	});
	reaplicarCola();
	IDG.Voz.iniciar({
		clave: LS, alComando: ejecutarVoz, enCurso: function () { return !!activo(); },
		gramatica: function () { return VC.gramaticaVosk(motivosVoz()); },
		// La pestaña Yo muestra el estado de la voz (último que oyó, conteo): se repinta solo ahí.
		alCambiar: function () { if (ui.vista === 'yo' && !ui.hoja) pintar(); },
	});

	// Primera vista: con marbete en curso se abre su familia; si no, el mapa.
	if (activo()) { ui.zona = activo().zonaCode; ui.vista = 'zona'; }
	guardar('movidoVisto', S.yo.movidoAt || null);
	pintar();
	IDG.vivo(S.bodega.id, refrescar, 15000);
})();
