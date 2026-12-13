/*
 * Control Fluvial · App de campo · Orquestación de pantallas (Fase 1: mapa y zonas · Fase 2: jornada, paradas y conteos).
 *
 * Flujo: cascarón (del service worker) → IndexedDB → si hay token vigente, mapa al instante con el
 * último paquete guardado; con red: valida el token (api/estado), refresca el paquete y vacía la cola.
 * Sin token: «Entrar» con la sesión web de EcoGestion → consentimiento → token del dispositivo.
 * Sin red nunca hay modales de error: solo el chip «● Sin señal · N pendientes» / «✓ Todo subido».
 * Diseño para poca lectura: íconos grandes, botones de 56–72 px, frases cortas.
 */
(function () {
    'use strict';

    var A = window.CFAlmacen, C = window.CFCola, K = window.CFCaptura, T = window.CFTeselas;
    var CFG = window.CF_CAMPO || {};
    var MED = window.CF_MEDIDAS = { cascaron: null, datosLocales: null, mapa: null, primerPintado: null };
    var S = { token: null, expira: null, usuario: null, dispositivo: null, paquete: null, capturas: [], mapa: null, captura: null };

    /* ── Íconos SVG propios (sin Font Awesome: la app debe pesar poco y abrir sin red) ── */
    var P = {
        usuario: 'M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9Zm0 2c-4.4 0-8 2.2-8 5v2h16v-2c0-2.8-3.6-5-8-5Z',
        sinred: 'M2 2l20 20M8.5 16.5a5 5 0 0 1 7 0M5 13a10 10 0 0 1 5.2-2.8M14 10.2A10 10 0 0 1 19 13M2 8.8a15 15 0 0 1 4.2-2.6M10.7 5.1A15 15 0 0 1 22 8.8M12 20h.01',
        gps: 'M12 2v3M12 19v3M2 12h3M19 12h3M12 18a6 6 0 1 0 0-12 6 6 0 0 0 0 12Zm0-3.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z',
        reloj: 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20Zm0-15v5l3 3',
        camara: 'M3 8a2 2 0 0 1 2-2h2.5l1.5-2h6l1.5 2H19a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8Zm9 9a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z',
        nube: 'M7 18a5 5 0 0 1-.6-10A6 6 0 0 1 18 9a4.5 4.5 0 0 1-.5 9H7Zm5-8v6m-3-3 3-3 3 3',
        candado: 'M6 11h12v10H6V11Zm2 0V7a4 4 0 1 1 8 0v4m-4 4v2',
        cerrar: 'M6 6l12 12M18 6 6 18',
        ok: 'M4 12.5l5 5L20 6.5',
        menu: 'M4 7h16M4 12h16M4 17h16',
        pin: 'M12 22s7-6.5 7-12a7 7 0 1 0-14 0c0 5.5 7 12 7 12Zm0-9a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
        pinmas: 'M12 22s7-6.5 7-12a7 7 0 1 0-14 0c0 5.5 7 12 7 12Zm0-15v6m-3-3h6',
        quieto: 'M12 4a2 2 0 1 0 0-.01M9 22v-7l-2-1 1-6h8l1 6-2 1v7',
        lista: 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01',
        casa: 'M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9Z',
        orilla: 'M2 16c2.5-2 5-2 7.5 0s5 2 7.5 0 3.5-1.5 5 0M2 20c2.5-2 5-2 7.5 0s5 2 7.5 0 3.5-1.5 5 0M7 12V4l8 4-8 4',
        nota: 'M5 3h10l4 4v14H5V3Zm4 8h6m-6 4h6',
        guardar: 'M5 3h11l3 3v15H5V3Zm3 0v5h7V3M8 21v-7h8v7',
        mapa: 'M9 4 3 6v14l6-2 6 2 6-2V4l-6 2-6-2Zm0 0v14m6-12v14',
        descargar: 'M12 3v12m-5-5 5 5 5-5M4 19h16',
        borrar: 'M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3',
        luna: 'M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5Z',
        salir: 'M15 4h4v16h-4M10 8l-4 4 4 4M6 12h11',
        alerta: 'M12 3 2 21h20L12 3Zm0 6v5m0 3h.01',
        subir: 'M12 20V8m-5 5 5-5 5 5M4 4h16',
        bajar: 'M12 4v12m-5-5 5 5 5-5M4 20h16',
        barco: 'M3 15h18l-2.5 4h-13L3 15Zm3-1V9h9l3 5M9 9V5h3l2 4M2 21c2 1 4 1 6 0s4-1 6 0 4 1 6 0',
        ruta: 'M6 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4Zm12-10a2 2 0 1 0 0-4 2 2 0 0 0 0 4ZM8 17h7a3 3 0 0 0 0-6H9a3 3 0 0 1 0-6h7',
        horometro: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-9 4-3M7 17h10',
        ancla: 'M12 8a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Zm0 0v13m-7-8a7 7 0 0 0 14 0M8 11h8',
        contar: 'M5 4h14v16H5V4Zm3 4h8M8 12h8M8 16h5',
        zarpar: 'M4 17c2 1.5 4 1.5 6 0s4-1.5 6 0 3 1.2 4 .5M12 3v10m-4-4 4 4 4-4',
        bandera: 'M5 21V4m0 0h11l-2 4 2 4H5',
        arriba: 'M6 15l6-6 6 6',
        persona: 'M12 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-4 14v-6l-2-1 1-5h10l1 5-2 1v6',
        vaca: 'M5 9c-1.5 0-2-2-1-3l2 1h12l2-1c1 1 .5 3-1 3v6a3 3 0 0 1-3 3H8a3 3 0 0 1-3-3V9Zm4 3h.01M15 12h.01M10 16h4',
        moto: 'M5 18a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm14 0a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM5 15h6l3-5h3l2 5M9 10h4',
        caja: 'M3 8l9-5 9 5v9l-9 5-9-5V8Zm0 0 9 5 9-5M12 13v9',
        hoja: 'M5 19C5 10 10 5 20 4c0 10-5 15-14 15H5Zm0 0 8-8',
        ladrillo: 'M3 6h18v12H3V6Zm0 6h18M9 6v6m6 0v6',
        mas: 'M12 5v14M5 12h14',
        menos: 'M5 12h14',
        clima: 'M7 16a4 4 0 0 1-.5-8A5.5 5.5 0 0 1 17 8a4 4 0 0 1 0 8M9 19l-1 2m5-2-1 2m5-2-1 2',
        llave: 'M14 7a4 4 0 1 1 3 3.9L9 19l-3 0 0-3 8-8A4 4 0 0 1 14 7Z',
        escudo: 'M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6l-8-3Z'
    };
    function svg(n, clase) {
        return '<svg class="cfc-svg ' + (clase || '') + '" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' + (P[n] || P.alerta) + '"/></svg>';
    }
    function pintarIconos(raiz) {
        (raiz || document).querySelectorAll('i[data-ico]').forEach(function (i) {
            if (!i.firstChild) i.innerHTML = svg(i.getAttribute('data-ico'));
        });
    }

    /* ── utilidades de UI ── */
    function $(s, r) { return (r || document).querySelector(s); }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function pantalla(id) {
        document.querySelectorAll('.cfc-pantalla').forEach(function (p) { p.hidden = p.id !== id; });
        actualizarSinRed();
    }
    function hoja(id, abrir) {
        var h = document.getElementById(id);
        h.hidden = !abrir;
        document.body.classList.toggle('cfc-con-hoja', !!document.querySelector('.cfc-hoja:not([hidden])'));
    }
    function paso(nombre) {
        document.querySelectorAll('#h-captura .cfc-paso').forEach(function (p) { p.hidden = p.getAttribute('data-paso') !== nombre; });
    }
    var tAviso = null;
    function aviso(txt, ms) {
        var a = $('#aviso');
        a.textContent = txt; a.hidden = false;
        clearTimeout(tAviso);
        tAviso = setTimeout(function () { a.hidden = true; }, ms || 3200);
    }
    function msg(id, txt) { var e = document.getElementById(id); e.textContent = txt || ''; e.hidden = !txt; }
    function enLinea() { return navigator.onLine !== false; }
    function actualizarSinRed() {
        document.querySelectorAll('[data-sin-red]').forEach(function (e) { e.hidden = enLinea(); });
    }
    function metros(m) { return m == null ? '—' : (m >= 1000 ? (m / 1000).toFixed(1).replace('.', ',') + ' km' : Math.round(m) + ' m'); }
    function mb(b) { return (b / 1048576).toFixed(b > 104857600 ? 0 : 1).replace('.', ',') + ' MB'; }
    function fecha(iso) {
        if (!iso) return '';
        var d = new Date(iso);
        return d.toLocaleDateString('es-CO', { day: '2-digit', month: 'short' }) + ' ' + d.toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' });
    }
    function vibrar(p) { try { if (navigator.vibrate) navigator.vibrate(p); } catch (e) { /* nada */ } }

    /* ── tema ── */
    function tema(oscuro) {
        var h = document.documentElement;
        h.classList.toggle('cf-oscuro', oscuro);
        h.classList.toggle('sui-dark', oscuro);
        try { localStorage.setItem('cf.tema', oscuro ? 'oscuro' : 'claro'); } catch (e) { /* nada */ }
        if (S.mapa && S.mapa.refrescarTema) S.mapa.refrescarTema();
    }

    /* ── sesión del dispositivo ── */
    function vigente() {
        if (!S.token || !S.expira) return false;
        return new Date(S.expira).getTime() > C.ahoraServidor();
    }
    function guardarSesion(r) {
        S.token = r.token; S.expira = r.expira; S.usuario = r.usuario;
        C.token(S.token);
        return Promise.all([
            A.guardar('token', r.token), A.guardar('expira', r.expira), A.guardar('usuario', r.usuario),
            A.guardar('consentimiento', r.consentimiento || new Date().toISOString())
        ]);
    }
    function perderSesion(e) {
        var codigo = e && e.codigo;
        S.token = null;
        C.token(null);
        A.quitar('token');
        // Con la jornada abierta no se bloquea el trabajo: se sigue contando y se sube al volver a entrar.
        if (window.CFJornada && window.CFJornada.actual()) {
            aviso('Tu sesión venció. Sigue trabajando: al cerrar la jornada entra de nuevo con señal para subir todo.', 6000);
            S.sesionVencida = true;
            return;
        }
        var titulos = { TOKEN_REVOCADO: 'Acceso retirado', SIN_PERMISO: 'Sin permiso', TOKEN_VENCIDO: 'Entra de nuevo' };
        $('#bloqueo-titulo').textContent = titulos[codigo] || 'Entra de nuevo';
        $('#bloqueo-msg').textContent = (e && e.mensaje) || 'Tu sesión de campo venció.';
        bloqueo();
    }
    function bloqueo() {
        C.recontar().then(function (st) {
            var n = st.pendientes;
            var b = $('#bloqueo-pend');
            b.hidden = !n;
            b.textContent = n ? n + (n === 1 ? ' registro guardado' : ' registros guardados') + ' en este celular' : '';
        });
        hoja('h-captura', false); hoja('h-menu', false);
        pantalla('p-bloqueo');
    }

    function entrar() {
        if (!enLinea()) { aviso('Necesitas señal para entrar'); actualizarSinRed(); return; }
        msg('entrar-msg', '');
        C.pedir('api/sesion?dispositivo=' + encodeURIComponent(S.dispositivo), { token: false }).then(function (r) {
            var d = r.datos || {};
            if (!d.autenticado) { location.href = CFG.entrar; return; }
            if (!d.puede) {
                pantalla('p-entrar');
                msg('entrar-msg', 'Tu usuario no tiene permiso para la app de campo. Pide a tu supervisor el rol de patrón o auxiliar fluvial.');
                return;
            }
            S.csrf = d.csrf;
            $('#consent-nombre').textContent = d.usuario ? d.usuario.nombre : '';
            $('#consent-horas').textContent = d.horas || 48;
            if (d.consentimiento) return pedirToken(false);
            pantalla('p-consentimiento');
        }, function () { aviso('Sin señal. Intenta de nuevo.'); });
    }

    function pedirToken(acepta) {
        return C.pedir('api/dispositivo', {
            method: 'POST', token: false,
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': S.csrf || '' },
            body: JSON.stringify({ dispositivo: S.dispositivo, consentimiento: !!acepta })
        }).then(function (r) {
            if (r.ok && r.datos && r.datos.token) {
                return guardarSesion(r.datos).then(function () {
                    if (history.replaceState) history.replaceState(null, '', location.pathname);
                    return abrirInicio(true);
                });
            }
            if (r.datos && r.datos.codigo === 'SIN_CONSENTIMIENTO') { pantalla('p-consentimiento'); return; }
            if (r.status === 401 || r.status === 419) { location.href = CFG.entrar; return; }
            pantalla('p-entrar');
            msg('entrar-msg', 'No se pudo entrar. Intenta de nuevo.');
        }, function (e) {
            if (e && e.status === 401) { location.href = CFG.entrar; return; }
            aviso('Sin señal. Intenta de nuevo.');
        });
    }

    /* ── datos ── */
    function zonasMapa() {
        var p = S.paquete || {};
        var conocidas = {};
        var zonas = (p.zonas || []).slice();
        zonas.forEach(function (z) { conocidas[z.uuid] = 1; });
        S.capturas.forEach(function (c) {
            if (conocidas[c.uuid] || c.estado === 'rechazada' || c.servidor === 'INACTIVA') return;
            zonas.push({
                id: 'l-' + c.uuid, uuid: c.uuid, nombre: c.nombre, local: c.nombre, vereda: c.vereda, margen: c.margen,
                lat: c.lat, lng: c.lng, radio: (p.parametros && p.parametros.radio_defecto_m) || 300,
                estado: 'PENDIENTE', origen: 'CAMPO', precision: c.precision, tipo: 'EMBARQUE'
            });
        });
        return zonas;
    }
    function pintarMapa() {
        if (window.CFJornada) window.CFJornada.refrescarZonas();
        if (!S.mapa) return;
        var p = S.paquete || {};
        S.mapa.zonas(zonasMapa());
        S.mapa.rutas(p.rutas || []);
        S.mapa.capas(p.capas || []);
    }
    function crearMapa() {
        if (S.mapa || !window.CFMapa) return;
        var p = S.paquete || { zonas: [], rutas: [], capas: [], parametros: {} };
        try {
            S.mapa = window.CFMapa.crear(document.getElementById('cfc-mapa'), {
                datos: p,
                teselasCors: true,
                controles: { capas: true, ubicacion: true, pantallaCompleta: false, escala: true, zoom: true }
            });
            S.mapa.on('listo', function (e) { MED.mapa = e && e.ms; MED.primerPintado = Math.round(performance.now()); });
            S.mapa.on('zona', function (z) { if (z && z.nombre) aviso(z.nombre + (z.estado === 'PENDIENTE' ? ' · por aprobar' : ''), 2500); });
            pintarMapa();
            encuadrar();
        } catch (e) {
            S.mapa = null;
        }
    }
    /* Encuadre: contorno + zonas, dejando libres el chip (arriba) y el botón grande (abajo). */
    function encuadrar() {
        var L = window.L, p = S.paquete || {};
        if (!S.mapa || !L) return;
        var b = L.latLngBounds([]);
        (p.capas || []).forEach(function (c) {
            if (c.clave === 'embalse' && c.geojson) { try { b.extend(L.geoJSON(c.geojson).getBounds()); } catch (e) { /* capa mal formada */ } }
        });
        zonasMapa().forEach(function (z) { b.extend([z.lat, z.lng]); });
        if (b.isValid()) S.mapa.mapa.fitBounds(b, { paddingTopLeft: [40, 90], paddingBottomRight: [70, 120], maxZoom: 15 });
    }
    function cargarLocal() {
        return Promise.all([A.leer('paquete', null), A.todos('capturas')]).then(function (r) {
            S.paquete = r[0];
            S.capturas = (r[1] || []).sort(function (a, b) { return b.creado - a.creado; });
            MED.datosLocales = Math.round(performance.now());
        });
    }
    function refrescarPaquete() {
        if (!S.token || !enLinea()) return Promise.resolve();
        return C.pedir('api/paquete').then(function (r) {
            if (r.status !== 200 || !r.datos || !r.datos.version) return;
            var d = r.datos;
            var cambio = !S.paquete || S.paquete.version !== d.version || JSON.stringify(S.paquete.mis_zonas || []) !== JSON.stringify(d.mis_zonas || []) ||
                JSON.stringify(S.paquete.campo || null) !== JSON.stringify(d.campo || null);
            if (d.usuario) S.usuario = d.usuario;
            if (!cambio) return;
            var primero = !S.paquete || !(S.paquete.zonas || []).length;
            var guardar = {};
            Object.keys(d).forEach(function (k) { if (k !== 'hora_servidor') guardar[k] = d[k]; });
            S.paquete = guardar;
            return A.guardar('paquete', guardar).then(function () { return conciliarMisZonas(d.mis_zonas || []); }).then(function () {
                pintarMapa();
                if (primero) encuadrar();
            });
        }).catch(function () { /* sin red: seguimos con lo guardado */ });
    }
    function conciliarMisZonas(lista) {
        var porUuid = {};
        lista.forEach(function (z) { porUuid[z.uuid] = z; });
        return Promise.all(S.capturas.map(function (c) {
            var z = porUuid[c.uuid];
            if (!z || (c.servidor === z.estado && c.servidor_id === z.id)) return null;
            c.servidor = z.estado; c.servidor_id = z.id; c.resolucion = z.resolucion;
            if (c.estado === 'pendiente') c.estado = 'subida';
            return A.poner('capturas', c);
        }));
    }

    /* ── chip de estado (nunca modal) ── */
    function chip(st) {
        st = st || C.estado();
        var el = $('#chip'), t = $('#chip-txt');
        var red = st.red && enLinea();
        var n = st.pendientes;
        el.className = 'cfc-chip ' + (!red ? 'cfc-chip-sinred' : n ? 'cfc-chip-pend' : 'cfc-chip-ok');
        if (!red) t.textContent = 'Sin señal' + (n ? ' · ' + n + (n === 1 ? ' pendiente' : ' pendientes') : '');
        else if (st.subiendo && n) t.textContent = 'Subiendo ' + n + '…';
        else if (n) t.textContent = n + (n === 1 ? ' pendiente' : ' pendientes');
        else t.textContent = '✓ Todo subido';
        if (st.rechazados) t.textContent += ' · ' + st.rechazados + ' con problema';
        var mp = $('#m-pend');
        if (mp) mp.textContent = n ? n + ' por subir' : 'Todo subido';
    }

    /* ── inicio ── */
    function abrirInicio(recienEntrado) {
        pantalla('p-inicio');
        crearMapa();
        C.configurar({ base: CFG.base, token: S.token, alSesion: perderSesion });
        if (!S.colaIniciada) { S.colaIniciada = true; C.iniciar(); } else C.vaciar(true);
        if (enLinea()) {
            C.pedir('api/estado').then(function (r) {
                if (r.datos && r.datos.usuario) { S.usuario = r.datos.usuario; A.guardar('usuario', r.datos.usuario); }
                if (r.datos && r.datos.expira) S.expira = r.datos.expira;
            }).catch(function () { /* sin red o sesión: lo maneja la cola */ });
            refrescarPaquete();
        }
        A.persistir();
        if (recienEntrado) aviso('Listo. Ya puedes trabajar sin señal.');
        // Fase 2: si había una jornada abierta (p. ej. el teléfono se apagó), sigue tal cual.
        if (!S.jornadaIniciada) {
            S.jornadaIniciada = true;
            window.CFJornada.iniciar({
                parametros: function () { return (S.paquete && S.paquete.parametros) || {}; },
                zonas: zonasMapa
            }).then(function (j) { pintarJornada(); if (j) aviso('Jornada recuperada · sigue donde ibas'); });
        }
    }

    /* ── registrar esta zona ── */
    function parametro(k, d) { var p = (S.paquete && S.paquete.parametros) || {}; return p[k] != null ? p[k] : d; }

    function iniciarCaptura() {
        if (!('geolocation' in navigator)) { aviso('Este celular no tiene GPS disponible'); return; }
        var seg = parametro('captura_segundos', 30), maxP = parametro('precision_max_m', 100);
        S.captura = { uuid: A.uuid(), foto: null, margen: null, misma: null, pos: null };
        $('#f-zona').reset();
        document.querySelectorAll('#o-margen button').forEach(function (b) { b.classList.remove('cfc-sel'); });
        $('#foto-prev').hidden = true;
        $('#foto-txt').innerHTML = svg('camara') + ' Tomar foto';
        msg('gps-msg', ''); msg('ficha-msg', '');
        $('#gps-seg').textContent = seg; $('#gps-prec').textContent = '—'; $('#gps-n').textContent = '0';
        $('#gps-anillo').style.setProperty('--p', 0);
        $('[data-accion="gps-listo"]').disabled = true;
        paso('gps'); hoja('h-captura', true);
        K.mantenerPantalla(true);
        var toma = K.tomarPosicion({
            segundos: seg, maxPrecision: maxP,
            alAvance: function (a) {
                var resta = Math.max(0, Math.ceil(a.total - a.transcurrido));
                $('#gps-seg').textContent = resta;
                $('#gps-anillo').style.setProperty('--p', Math.min(1, a.transcurrido / a.total));
                $('#gps-n').textContent = a.lecturas;
                if (a.parcial) {
                    $('#gps-prec').textContent = '± ' + metros(a.parcial.precision);
                    if (S.mapa) S.mapa.miPosicion(a.parcial.lat, a.parcial.lng, a.parcial.precision);
                    if (a.transcurrido >= 5) $('[data-accion="gps-listo"]').disabled = false;
                    msg('gps-msg', '');
                } else if (a.ultima) {
                    msg('gps-msg', 'Señal GPS débil (± ' + metros(a.ultima.precision) + '). Sal a cielo abierto.');
                }
            }
        });
        S.captura.toma = toma;
        toma.promesa.then(function (r) {
            K.mantenerPantalla(false);
            if (!r || !S.captura) return; // cancelado
            if (r.sinLecturas) {
                msg('gps-msg', r.lecturas ? 'No se logró buena precisión (mejor que ' + maxP + ' m). Intenta en un sitio abierto.' : 'No llegó señal de GPS. Activa la ubicación e intenta de nuevo.');
                $('[data-accion="gps-listo"]').disabled = true;
                return;
            }
            vibrar(200);
            S.captura.pos = r;
            if (S.mapa) {
                S.mapa.miPosicion(r.lat, r.lng, r.precision);
                S.mapa.enfocar({ lat: r.lat, lng: r.lng, zoom: 16 });
            }
            var cerca = K.cercanas(r, zonasMapa(), parametro('conflicto_m', 120));
            if (cerca.length) {
                S.captura.candidata = cerca[0];
                $('#misma-nombre').textContent = cerca[0].zona.nombre;
                $('#misma-dist').textContent = metros(cerca[0].distancia);
                paso('misma');
            } else {
                mostrarFicha();
            }
        }, function (e) {
            K.mantenerPantalla(false);
            msg('gps-msg', e && e.codigo === 'SIN_PERMISO' ? 'Permite la ubicación para registrar la zona.' : 'No se pudo usar el GPS.');
        });
    }
    function mostrarFicha() {
        var r = S.captura.pos;
        $('#ficha-prec').textContent = '± ' + metros(r.precision) + ' · ' + r.aceptadas + ' lecturas' + (r.sospechoso ? ' · revisar' : '');
        var veredas = {};
        zonasMapa().forEach(function (z) { if (z.vereda) veredas[z.vereda] = 1; });
        $('#l-veredas').innerHTML = Object.keys(veredas).sort().map(function (v) { return '<option value="' + esc(v) + '">'; }).join('');
        if (S.captura.misma) {
            var z = S.captura.misma;
            var f = $('#f-zona');
            if (!f.nombre_local.value) f.nombre_local.value = z.local || z.nombre || '';
            if (z.vereda) f.vereda.value = z.vereda;
            if (z.margen) elegirMargen(z.margen);
        }
        paso('ficha');
        setTimeout(function () { var i = $('#f-zona [name=nombre_local]'); if (i && !i.value) i.focus(); }, 50);
    }
    function elegirMargen(v) {
        S.captura.margen = S.captura.margen === v ? null : v;
        document.querySelectorAll('#o-margen button').forEach(function (b) {
            b.classList.toggle('cfc-sel', b.getAttribute('data-valor') === S.captura.margen);
        });
    }
    function cancelarCaptura() {
        if (S.captura && S.captura.toma) S.captura.toma.cancelar();
        K.mantenerPantalla(false);
        S.captura = null;
        hoja('h-captura', false);
        if (S.mapa) S.mapa.miPosicion(null);
    }
    function tomarFoto(archivo) {
        if (!archivo || !S.captura) return;
        $('#foto-txt').innerHTML = svg('camara') + ' Procesando…';
        K.comprimirFoto(archivo, 300).then(function (f) {
            if (!S.captura) return;
            S.captura.foto = f;
            var img = $('#foto-prev');
            if (img.src) URL.revokeObjectURL(img.src);
            img.src = URL.createObjectURL(f.blob); img.hidden = false;
            $('#foto-txt').innerHTML = svg('camara') + ' ' + Math.round(f.blob.size / 1024) + ' KB · cambiar';
        }, function () {
            $('#foto-txt').innerHTML = svg('camara') + ' No se pudo leer la foto';
        });
    }
    function guardarZona(ev) {
        ev.preventDefault();
        var f = ev.target, c = S.captura;
        if (!c || !c.pos) return;
        var nombre = f.nombre_local.value.trim();
        if (!nombre) { msg('ficha-msg', 'Escribe el nombre del sitio.'); f.nombre_local.focus(); vibrar(80); return; }
        var r = c.pos;
        var fotoUuid = c.foto ? A.uuid() : null;
        var payload = {
            uuid: c.uuid, nombre_local: nombre, vereda: f.vereda.value.trim() || null, margen: c.margen,
            lat: r.lat, lng: r.lng, precision: r.precision, dispersion: r.dispersion, aceptadas: r.aceptadas, descartadas: r.descartadas,
            segundos: r.segundos, lecturas: r.lecturas, indicios: r.indicios, sospechoso: r.sospechoso,
            misma_que: c.misma && typeof c.misma.id === 'number' ? c.misma.id : null,
            nota: f.nota.value.trim() || null, foto_uuid: fotoUuid,
            hora_captura: new Date().toISOString(), desfase_ms: C.desfase()
        };
        var registro = {
            uuid: c.uuid, nombre: nombre, vereda: payload.vereda, margen: c.margen, lat: r.lat, lng: r.lng,
            precision: r.precision, sospechoso: r.sospechoso, foto: !!fotoUuid, misma: c.misma ? c.misma.nombre : null,
            creado: Date.now(), estado: 'pendiente'
        };
        var tareas = A.poner('capturas', registro).then(function () {
            return C.encolar({ entidad: 'zona', accion: 'crear', payload: payload });
        }).then(function (ev1) {
            registro.evento = ev1.uuid;
            var t = [A.poner('capturas', registro)];
            if (fotoUuid) {
                t.push(A.poner('archivos', { uuid: fotoUuid, blob: c.foto.blob, tipo: c.foto.tipo, ancho: c.foto.ancho, alto: c.foto.alto, creado: Date.now() })
                    .then(function () {
                        return C.encolar({ entidad: 'archivo', accion: 'subir', orden: 1,
                            payload: { archivo_uuid: fotoUuid, entidad: 'zona', entidad_uuid: c.uuid, tipo: 'foto' } });
                    }));
            }
            return Promise.all(t);
        });
        tareas.then(function () {
            S.capturas.unshift(registro);
            S.captura = null;
            pintarMapa();
            vibrar([60, 40, 60]);
            $('#listo-msg').textContent = enLinea() ? 'Subiendo…' : 'Se sube solo cuando haya señal.';
            paso('listo');
            C.vaciar(true);
        }, function () {
            msg('ficha-msg', 'No se pudo guardar en el celular. Revisa el espacio libre.');
        });
    }

    /* ── menú ── */
    function abrirMenu() {
        $('#m-nombre').textContent = S.usuario ? S.usuario.nombre : '';
        $('#m-expira').textContent = S.expira ? 'Sesión hasta ' + fecha(S.expira) : '';
        chip();
        var ul = $('#m-registros');
        A.todos('capturas').then(function (lista) {
            lista.sort(function (a, b) { return b.creado - a.creado; });
            if (!lista.length) { ul.innerHTML = '<li class="cfc-vacio">Aún no has registrado zonas.</li>'; return; }
            var etiquetas = { pendiente: ['subir', 'Por subir', 'pend'], subida: ['nube', 'Subida · por aprobar', 'ok'], rechazada: ['alerta', 'Con problema', 'mal'] };
            ul.innerHTML = lista.slice(0, 50).map(function (c) {
                var e = etiquetas[c.estado] || etiquetas.pendiente;
                if (c.servidor === 'ACTIVA') e = ['ok', 'Aprobada', 'ok'];
                if (c.servidor === 'INACTIVA') e = ['cerrar', c.resolucion === 'FUSIONADA' ? 'Unida a otra' : 'No aprobada', 'mal'];
                return '<li class="cfc-reg-' + e[2] + '">' + svg(e[0]) + '<div><b>' + esc(c.nombre) + '</b><small>' + esc(e[1]) + ' · ' + fecha(new Date(c.creado).toISOString()) +
                    ' · ± ' + metros(c.precision) + (c.foto ? ' · foto' : '') + (c.error ? ' · ' + esc(c.error) : '') + '</small></div></li>';
            }).join('');
        });
        estadoTeselas();
        pintarHistorial();
        hoja('h-menu', true);
    }
    function bboxEmbalse() {
        var p = S.paquete || {}, par = p.parametros || {};
        var pts = [];
        (p.capas || []).forEach(function (c) {
            if (c.clave !== 'embalse' || !c.geojson) return;
            (function rec(x) {
                if (typeof x[0] === 'number') { pts.push([x[1], x[0]]); return; }
                x.forEach(rec);
            })(c.geojson.coordinates || (c.geojson.geometry && c.geojson.geometry.coordinates) ||
                ((c.geojson.features || []).map(function (f) { return f.geometry && f.geometry.coordinates; }).filter(Boolean)));
        });
        (p.zonas || []).forEach(function (z) { pts.push([z.lat, z.lng]); });
        if (pts.length >= 2) {
            var s = 90, w = 180, n = -90, e = -180;
            pts.forEach(function (q) { s = Math.min(s, q[0]); n = Math.max(n, q[0]); w = Math.min(w, q[1]); e = Math.max(e, q[1]); });
            var m = 0.01; // ~1 km de margen
            return [s - m, w - m, n + m, e + m];
        }
        var lat = par.encuadre_lat || 2.94, lng = par.encuadre_lng || -76.70;
        return [lat - 0.16, lng - 0.09, lat + 0.06, lng + 0.09];
    }
    function estadoTeselas(txt) {
        T.espacio().then(function (e) {
            var r = e.resumen;
            $('#t-estado').textContent = txt || ((e.teselas ? e.teselas + ' teselas guardadas' + (r && r.bytes ? ' · ' + mb(r.bytes) : '') : 'Sin mapa satelital guardado') +
                ' · la app usa ' + mb(e.usado) + (e.cuota ? ' de ' + mb(e.cuota) : ''));
        });
    }
    function descargarMapa() {
        if (!enLinea()) { estadoTeselas('Necesitas señal (mejor wifi) para descargar el mapa.'); return; }
        var par = (S.paquete && S.paquete.parametros) || {};
        var bbox = bboxEmbalse();
        var plan = T.plan(bbox, par.teselas_zoom_min || 10, par.teselas_zoom_max || 16, par.teselas_limite || 3000);
        var barra = $('#t-barra'), span = barra.querySelector('span');
        barra.hidden = false; span.style.width = '0%';
        $('[data-accion="cancelar-descarga"]').hidden = false;
        $('[data-accion="descargar-mapa"]').disabled = true;
        $('#t-estado').textContent = 'Descargando ' + plan.total + ' teselas (hasta zoom ' + plan.zMax + ')…';
        T.descargar({
            bbox: bbox, zMin: par.teselas_zoom_min || 10, zMax: par.teselas_zoom_max || 16, limite: par.teselas_limite || 3000,
            alAvance: function (a) {
                span.style.width = Math.round(100 * a.hechos / a.total) + '%';
                $('#t-estado').textContent = a.hechos + ' de ' + a.total + ' · ' + mb(a.bytes) + (a.fallidas ? ' · ' + a.fallidas + ' sin bajar' : '');
            }
        }).then(function (r) {
            var t = r.sinServidor ? 'El servidor de mapas no responde. Intenta más tarde.'
                : r.cancelado ? 'Descarga cancelada. ' + r.nuevas + ' teselas guardadas.'
                    : 'Listo: ' + (r.nuevas + r.yaEstaban) + ' teselas (' + mb(r.bytes) + ' nuevas)' + (r.fallidas ? ', ' + r.fallidas + ' sin bajar' : '') + '.';
            estadoTeselas(t);
        }, function () { estadoTeselas('No se pudo descargar.'); }).then(function () {
            barra.hidden = true;
            $('[data-accion="cancelar-descarga"]').hidden = true;
            $('[data-accion="descargar-mapa"]').disabled = false;
        });
    }
    function salir() {
        if (window.CFJornada && window.CFJornada.actual()) { aviso('Primero cierra la jornada'); return; }
        C.recontar().then(function (st) {
            var txt = st.pendientes ? 'Tienes ' + st.pendientes + ' registros sin subir. Quedan guardados en el celular. ¿Salir?' : '¿Salir de este celular?';
            if (!window.confirm(txt)) return;
            var fin = function () {
                S.token = null; C.token(null);
                A.quitar('token'); A.quitar('expira'); A.quitar('paquete');
                if (navigator.serviceWorker && navigator.serviceWorker.controller) navigator.serviceWorker.controller.postMessage({ tipo: 'olvidar-datos' });
                hoja('h-menu', false);
                pantalla('p-entrar');
            };
            C.pedir('api/salir', { method: 'POST' }).then(fin, fin);
        });
    }

    /* ════════════════════ Fase 2 · la jornada en el agua ════════════════════ */
    var J = window.CFJornada;
    var UI = { tab: 'SUBE', parada: null, correccion: false, fotoAbrir: null, fotoCierre: null, fotoNov: null, sel: {}, propuesta: null, rastro: null, yo: null };
    var CAT_ICO = { PERSONAS: 'persona', SEMOVIENTES: 'vaca', MOTOS: 'moto', BULTOS_REMESA: 'caja', BULTOS_AGRICOLA: 'hoja', BULTOS_CONSTRUCCION: 'ladrillo' };
    var NOV_ICO = { CLIMA: 'clima', AVERIA: 'llave', RETRASO: 'reloj', SEGURIDAD: 'escudo', OTRO: 'nota' };
    function campo() { return (S.paquete && S.paquete.campo) || {}; }
    function categorias() {
        var c = campo().categorias;
        if (c && c.length) return c;
        return J.CATEGORIAS.map(function (k) { return { clave: k, nombre: k.replace('BULTOS_', 'Bultos ').toLowerCase(), corto: k, icono: CAT_ICO[k] }; });
    }
    function hora(isoTxt) { return isoTxt ? new Date(isoTxt).toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' }) : '—'; }
    function num(n) { return (Math.round((+n || 0) * 10) / 10).toLocaleString('es-CO'); }
    /* Lee un número escrito a la colombiana: «1.520,4», «1520,4» o «1520.4» → 1520.4 */
    function numeroCO(txt) {
        var s = String(txt == null ? '' : txt).trim().replace(/\s/g, '');
        if (!s) return NaN;
        if (s.indexOf(',') >= 0) s = s.replace(/\./g, '').replace(',', '.');
        else if (/^\d{1,3}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
        return /^\d+(\.\d+)?$/.test(s) ? parseFloat(s) : NaN;
    }
    /* Mientras escribe: solo dígitos, puntos de miles y una coma decimal (un decimal) */
    function limpiarDecimal(input) {
        var v = input.value.replace(/[^\d.,]/g, '');
        var i = v.indexOf(',');
        if (i >= 0) v = v.slice(0, i + 1) + v.slice(i + 1).replace(/[.,]/g, '').slice(0, 1);
        if (v !== input.value) input.value = v;
    }
    /* Al salir del campo se muestra como se escribe en Colombia: 1.520,4 */
    function formatearDecimal(input) {
        var n = numeroCO(input.value);
        if (isFinite(n)) input.value = n.toLocaleString('es-CO', { maximumFractionDigits: 1 });
    }
    document.addEventListener('input', function (e) { if (e.target.matches && e.target.matches('input[data-decimal]')) limpiarDecimal(e.target); });
    document.addEventListener('focusout', function (e) { if (e.target.matches && e.target.matches('input[data-decimal]')) formatearDecimal(e.target); });
    /* «1 persona», «5 bultos de remesa»… para los mensajes */
    var NOMBRES_CAT = { PERSONAS: ['persona', 'personas'], SEMOVIENTES: ['animal', 'animales'], MOTOS: ['moto', 'motos'],
        BULTOS_REMESA: ['bulto de remesa', 'bultos de remesa'], BULTOS_AGRICOLA: ['bulto agrícola', 'bultos agrícolas'], BULTOS_CONSTRUCCION: ['bulto de construcción', 'bultos de construcción'] };
    function cantidadCat(n, clave) { var x = NOMBRES_CAT[clave] || [clave.toLowerCase(), clave.toLowerCase()]; return num(n) + ' ' + (n === 1 ? x[0] : x[1]); }
    var NOMBRE_CAT = function (clave) { return (NOMBRES_CAT[clave] || [clave])[1] || clave.toLowerCase(); };
    function cerrarHojas() { document.querySelectorAll('.cfc-hoja:not([hidden])').forEach(function (h) { hoja(h.id, false); }); }
    function hojaArriba() { var l = document.querySelectorAll('.cfc-hoja:not([hidden])'); return l.length ? l[l.length - 1] : null; }

    /* Panel inferior del mapa */
    function pintarJornada() {
        var j = J.actual();
        $('#abajo-libre').hidden = !!j;
        $('#panel-jornada').hidden = !j;
        var mr = $('#m-registrar'); if (mr) mr.hidden = !j;
        if (!j) { pintarRastro(null); return; }
        var t = J.totales(), v = t.viaje, tj = t.jornada;
        $('#pj-titulo').textContent = v ? 'Viaje ' + v.numero : 'En cabecera';
        $('#pj-sub').textContent = (j.lanchaNombre || j.lancha) + (j.ruta ? ' · ' + (j.ruta.nombre || '') : '') + ' · ' + tj.km.toLocaleString('es-CO') + ' km';
        var base = v || tj;
        $('#pj-paradas').textContent = base.paradas;
        $('#pj-suben').textContent = base.SUBE.PERSONAS;
        $('#pj-bajan').textContent = base.BAJA.PERSONAS;
        $('#pj-bordo').textContent = v ? v.aBordo : 0;
        var gps = $('#pj-gps'), err = J.gpsError(), pos = J.posicion();
        gps.className = 'cfc-gps ' + (err ? 'is-mal' : pos && Date.now() - pos.t < 120000 ? (pos.precision <= 50 ? 'is-ok' : 'is-regular') : 'is-espera');
        gps.title = err === 'SIN_PERMISO' ? 'Permite la ubicación' : err ? 'Sin señal GPS' : pos ? 'GPS ± ' + Math.round(pos.precision) + ' m' : 'Buscando GPS…';
        var pr = J.proxima(), px = $('#pj-prox');
        px.hidden = !pr || !!J.paradaAbierta();
        if (pr) px.innerHTML = svg('ruta') + ' Próxima: <b>' + esc(pr.zona.local || pr.zona.nombre) + '</b>' + (pr.distancia != null ? ' · ' + metros(pr.distancia) + ' en línea recta' : '') + (pr.hora ? ' · ' + esc(pr.hora) : '');
        var ab = J.paradaAbierta(), bp = $('#pj-parada');
        bp.hidden = !ab;
        if (ab) {
            $('#pj-parada-zona').textContent = ab.zonaNombre;
            $('#pj-parada-estado').textContent = (ab.estado === 'PROPUESTA' ? 'Parada por confirmar' : ab.estado === 'SIN_CONFIRMAR' ? 'Sin confirmar' : 'En parada') + ' · desde ' + hora(ab.llegada);
        }
        if (err === 'SIN_PERMISO') gps.title = 'Permite la ubicación';
    }

    /* Rastro del día y mi posición sobre el mapa */
    function pintarRastro(puntos) {
        var L = window.L;
        if (!S.mapa || !L) return;
        if (!puntos) { if (UI.rastro) { S.mapa.mapa.removeLayer(UI.rastro); UI.rastro = null; } return; }
        var ll = puntos.map(function (x) { return [x.p[0], x.p[1]]; });
        if (!UI.rastro) UI.rastro = L.polyline(ll, { color: '#ff7a00', weight: 4, opacity: .85, interactive: false }).addTo(S.mapa.mapa);
        else UI.rastro.setLatLngs(ll);
    }
    function refrescarRastro() { if (J.actual()) J.rastroLocal().then(pintarRastro); }

    /* ── Abrir jornada ── */
    function abrirJornada() {
        if (J.actual()) { verJornada(); return; }
        A.leer('consent_jornada', null).then(function (ok) {
            if (!ok) { hoja('h-consent-jornada', true); return; }
            formAbrir();
        });
    }
    function formAbrir() {
        var c = campo(), p = S.paquete || {};
        UI.sel = { lancha: null, ruta: null, trip: {} };
        UI.fotoAbrir = null;
        var f = $('#f-abrir'); f.reset();
        f.sin_foto.hidden = true;
        $('#abrir-foto-prev').hidden = true;
        $('#abrir-foto-txt').innerHTML = svg('camara') + ' Tomar foto';
        msg('abrir-msg', '');
        var lanchas = c.lanchas || [];
        $('#o-lancha').innerHTML = lanchas.length ? lanchas.map(function (l) {
            return '<button type="button" data-lancha="' + esc(l.codigo) + '">' + esc(l.nombre || l.codigo) + '</button>';
        }).join('') : '<p class="cfc-nota cfc-alerta">No hay lanchas en el catálogo (selector TIFL_EMBARCACION). Avisa a la oficina.</p>';
        var rutas = (p.rutas || []).filter(function (r) { return r.activa !== false; });
        $('#o-ruta').innerHTML = '<button type="button" data-ruta="">Sin ruta fija</button>' + rutas.map(function (r) {
            return '<button type="button" data-ruta="' + r.id + '"><i class="cfc-color" style="background:' + esc(r.color || '#0071b4') + '"></i>' + esc((r.servicio ? r.servicio + ' · ' : '') + r.nombre) + '</button>';
        }).join('');
        var yo = S.usuario ? S.usuario.usuario : null;
        var trip = (c.tripulantes || []);
        $('#o-trip').innerHTML = trip.length ? trip.map(function (t) {
            if (t.usuario === yo) UI.sel.trip[t.id] = t;
            return '<button type="button" data-trip="' + t.id + '" class="' + (t.usuario === yo ? 'cfc-sel' : '') + '">' + esc(t.nombre) + '<small>' + esc(t.rol || '') + '</small></button>';
        }).join('') : '<p class="cfc-nota">Sin tripulantes en el catálogo.</p>';
        if (lanchas.length === 1) elegirLancha(lanchas[0].codigo);
        if (S.ultimaLancha && lanchas.some(function (l) { return l.codigo === S.ultimaLancha; })) elegirLancha(S.ultimaLancha);
        hoja('h-abrir', true);
    }
    function elegirLancha(cod) {
        var l = (campo().lanchas || []).filter(function (x) { return x.codigo === cod; })[0];
        UI.sel.lancha = l || null;
        document.querySelectorAll('#o-lancha button').forEach(function (b) { b.classList.toggle('cfc-sel', b.getAttribute('data-lancha') === cod); });
        $('#abrir-horo-ayuda').textContent = l && l.horometro != null ? 'Último registrado: ' + num(l.horometro) : '';
    }
    function elegirRuta(id) {
        UI.sel.ruta = id ? ((S.paquete.rutas || []).filter(function (r) { return String(r.id) === String(id); })[0] || null) : null;
        document.querySelectorAll('#o-ruta button').forEach(function (b) { b.classList.toggle('cfc-sel', b.getAttribute('data-ruta') === String(id || '')); });
    }
    function enviarAbrir(e) {
        e.preventDefault();
        var f = e.target, h = numeroCO(f.horometro.value);
        if (!UI.sel.lancha) { msg('abrir-msg', 'Elige la lancha.'); vibrar(80); return; }
        if (!isFinite(h) || h < 0) { msg('abrir-msg', 'Escribe el horómetro.'); f.horometro.focus(); vibrar(80); return; }
        if (!UI.fotoAbrir && !f.sin_foto.value.trim()) { msg('abrir-msg', 'Toma la foto del horómetro (o di por qué no se puede).'); vibrar(80); return; }
        if (UI.sel.lancha.horometro != null && h < UI.sel.lancha.horometro && !UI.avisoHoro) {
            UI.avisoHoro = true;
            msg('abrir-msg', 'El horómetro es menor que el último (' + num(UI.sel.lancha.horometro) + '). Revisa y vuelve a pulsar Abrir si está bien.');
            return;
        }
        UI.avisoHoro = false;
        var trip = Object.keys(UI.sel.trip).map(function (k) { var t = UI.sel.trip[k]; return { id: t.id, nombre: t.nombre, rol: t.rol }; });
        S.ultimaLancha = UI.sel.lancha.codigo; A.guardar('ultimaLancha', S.ultimaLancha);
        var r = UI.sel.ruta;
        J.abrir({ lancha: UI.sel.lancha.codigo, lanchaNombre: UI.sel.lancha.nombre, ruta: r ? { id: r.id, nombre: r.nombre, servicio: r.servicio, zonas: r.zonas || [] } : null,
            tripulacion: trip, horometro: h, foto: UI.fotoAbrir, sinFoto: UI.fotoAbrir ? null : f.sin_foto.value.trim(), usuario: S.usuario })
            .then(function () { hoja('h-abrir', false); vibrar([60, 40, 60]); aviso('Jornada abierta · buen viaje'); pintarJornada(); });
    }
    function foto(archivo, cual, prev, txt) {
        if (!archivo) return;
        $(txt).innerHTML = svg('camara') + ' Procesando…';
        K.comprimirFoto(archivo, 300).then(function (f) {
            UI[cual] = f;
            var img = $(prev); if (img.src) URL.revokeObjectURL(img.src);
            img.src = URL.createObjectURL(f.blob); img.hidden = false;
            $(txt).innerHTML = svg('camara') + ' ' + Math.round(f.blob.size / 1024) + ' KB · cambiar';
        }, function () { $(txt).innerHTML = svg('camara') + ' No se pudo leer la foto'; });
    }

    /* ── Propuesta de parada ── */
    function mostrarPropuesta(p, otras) {
        UI.propuesta = p;
        UI.otras = otras || [];
        $('#prop-zona').textContent = p.zonaNombre;
        $('#prop-sub').textContent = 'Llegaste a las ' + hora(p.llegada) + (p.sospechoso ? ' · revisar GPS' : '');
        $('#prop-otra').hidden = false;
        hoja('h-propuesta', true);
    }
    function propSi() {
        var p = UI.propuesta; hoja('h-propuesta', false);
        if (!p) return;
        J.confirmar(p.uuid);
        abrirParada(p.uuid);
    }
    function propNo() {
        var p = UI.propuesta; hoja('h-propuesta', false); UI.propuesta = null;
        if (p && !J.descartar(p.uuid)) aviso('Ya tiene conteos: no se puede descartar');
        pintarJornada();
    }

    /* ── Parada: contadores ── */
    function abrirParada(uuid) {
        var p = uuid ? J.parada(uuid) : J.paradaAbierta();
        if (!p) { paradaManual(); return; }
        UI.parada = p.uuid;
        UI.correccion = !!p.zarpe;
        UI.tab = 'SUBE';
        pintarParada();
        $('#par-motivo').value = '';
        hoja('h-parada', true);
    }
    function pintarParada() {
        var p = J.parada(UI.parada);
        if (!p) return;
        var est = { PROPUESTA: 'Por confirmar', CONFIRMADA: 'Parada confirmada', SIN_CONFIRMAR: 'Sin confirmar', DESCARTADA: 'Descartada' }[p.estado] || '';
        $('#par-estado').textContent = (UI.correccion ? 'Corregir · ' : '') + est + (p.origen === 'MANUAL' ? ' · a mano' : '');
        $('#par-zona').textContent = p.zonaNombre;
        $('#par-hora').textContent = 'Llegó ' + hora(p.llegada) + (p.zarpe ? ' · zarpó ' + hora(p.zarpe) : '');
        var t = J.totales();
        $('#par-bordo').textContent = t && t.viaje ? t.viaje.aBordo : 0;
        document.querySelectorAll('.cfc-sube-baja button').forEach(function (b) { b.classList.toggle('cfc-sel', b.getAttribute('data-accion') === (UI.tab === 'SUBE' ? 'tab-sube' : 'tab-baja')); });
        $('#par-contadores').innerHTML = categorias().map(function (c) {
            var n = p.conteo[UI.tab][c.clave] || 0;
            var tope = UI.tab === 'BAJA' ? J.disponibleBajar(p.uuid, c.clave) : null;
            return '<div class="cfc-cont' + (n ? ' is-con' : '') + (tope === 0 ? ' is-vacio' : '') + '" data-cat="' + c.clave + '">' +
                '<span class="cfc-cont__nom">' + svg(c.icono || CAT_ICO[c.clave]) + '<b>' + esc(c.corto || c.nombre) + '</b>' +
                (tope !== null ? '<small class="cfc-cont__tope">' + (tope === 0 ? 'nada a bordo' : 'a bordo: ' + tope) + '</small>' : '') + '</span>' +
                '<output>' + n + '</output>' +
                '<div class="cfc-cont__botones">' +
                '<button type="button" class="cfc-cont__b" data-c="-1" aria-label="Menos uno">' + svg('menos') + '</button>' +
                '<button type="button" class="cfc-cont__b cfc-cont__mas" data-c="1" aria-label="Más uno">' + svg('mas') + '</button>' +
                '<button type="button" class="cfc-cont__5" data-c="5">+5</button>' +
                '<button type="button" class="cfc-cont__5" data-c="10">+10</button></div></div>';
        }).join('');
        $('#par-correccion').hidden = !UI.correccion;
        $('#par-pie-abierta').hidden = UI.correccion;
        $('#par-pie-pasada').hidden = !UI.correccion;
    }
    function tocarContador(btn) {
        var fila = btn.closest('.cfc-cont'); if (!fila) return;
        var cat = fila.getAttribute('data-cat'), pedido = +btn.getAttribute('data-c');
        var antes = +fila.querySelector('output').textContent || 0;
        var n = J.contar(UI.parada, UI.tab, cat, pedido);
        if (n === null) return;
        var b = J.bloqueo();
        if (n === false) {
            // No se puede: se avisa claro y la fila «tiembla»
            fila.classList.remove('is-no'); void fila.offsetWidth; fila.classList.add('is-no');
            vibrar([30, 40, 30]);
            if (b && b.motivo === 'bajar') aviso(b.disponible ? 'A bordo solo iban ' + cantidadCat(b.disponible, cat) + '.' : 'No hay ' + NOMBRE_CAT(cat) + ' a bordo. Si subieron sin registrar, súmalos en «Suben» de la parada donde subieron.');
            else aviso('No puedes restar: en «Bajan» quedaría más de lo que subió. Corrige primero «Bajan».');
            return;
        }
        if (b && b.motivo === 'bajar' && n - antes < pedido) aviso('A bordo solo iban ' + cantidadCat(b.disponible, cat) + ': quedó en ' + n + '.');
        vibrar(15);
        pintarParada();
    }
    function zarparAhora() {
        var p = J.parada(UI.parada); if (!p) return;
        if (p.estado === 'PROPUESTA') J.confirmar(p.uuid);
        J.zarpar(p.uuid).then(function () {
            hoja('h-parada', false); vibrar([40, 30, 40]);
            aviso('Zarpe registrado · ' + p.zonaNombre);
            pintarJornada();
        });
    }
    function guardarCorreccion() {
        var m = $('#par-motivo').value.trim();
        if (!m) { aviso('Escribe el motivo de la corrección'); $('#par-motivo').focus(); return; }
        J.guardarAjuste(UI.parada, m).then(function () { hoja('h-parada', false); aviso('Corrección guardada'); pintarJornada(); if (!$('#h-jornada').hidden) verJornada(); });
    }

    /* ── Parada a mano / otra zona ── */
    function paradaManual(modo) {
        UI.modoManual = modo || 'manual';
        var cerca = J.cercanas(10);
        if (!cerca.length) cerca = zonasMapa().slice(0, 10).map(function (z) { return { zona: z, distancia: null }; });
        $('#man-titulo').innerHTML = svg('ancla') + (UI.modoManual === 'otra' ? ' ¿En qué zona estás?' : ' ¿Dónde paraste?');
        $('#man-sub').textContent = J.posicion() ? 'Las zonas más cercanas primero.' : 'Sin GPS todavía: elige la zona.';
        $('#man-zonas').innerHTML = cerca.map(function (c) {
            return '<button type="button" class="cfc-fila" data-zona="' + esc(String(c.zona.id)) + '">' + svg('pin') + '<span><b>' + esc(c.zona.local || c.zona.nombre) + '</b><small>' +
                (c.distancia != null ? metros(c.distancia) + (c.dentro ? ' · estás dentro' : '') : esc(c.zona.vereda || '')) + '</small></span></button>';
        }).join('');
        $('#man-sitio').value = '';
        $('#man-sitio-campo').hidden = UI.modoManual === 'otra';
        $('[data-accion="man-sitio"]').hidden = UI.modoManual === 'otra';
        hoja('h-manual', true);
    }
    function elegirZonaManual(id) {
        var z = zonasMapa().filter(function (x) { return String(x.id) === String(id); })[0];
        hoja('h-manual', false);
        if (UI.modoManual === 'otra' && UI.propuesta) {
            // La geocerca propuso otra: se descarta esa y se marca la parada a mano en la elegida.
            J.descartar(UI.propuesta.uuid); hoja('h-propuesta', false); UI.propuesta = null;
        }
        J.paradaManual(z || null, null).then(function (p) { if (p) abrirParada(p.uuid); });
    }
    function paradaSitio() {
        var n = $('#man-sitio').value.trim();
        if (!n) { aviso('Escribe el nombre del sitio'); $('#man-sitio').focus(); return; }
        hoja('h-manual', false);
        J.paradaManual(null, n).then(function (p) { if (p) abrirParada(p.uuid); });
    }

    /* ── Novedad ── */
    function abrirNovedad() {
        if (!J.actual()) { aviso('Abre la jornada primero'); return; }
        var c = campo(), tipos = c.novedades || { CLIMA: 'Clima', AVERIA: 'Avería', RETRASO: 'Retraso', SEGURIDAD: 'Seguridad', OTRO: 'Otro' };
        var grav = c.gravedades || { BAJA: 'Baja', MEDIA: 'Media', ALTA: 'Alta' };
        UI.nov = { tipo: null, gravedad: 'MEDIA' }; UI.fotoNov = null;
        $('#f-novedad').reset(); msg('nov-msg', '');
        $('#nov-foto-prev').hidden = true; $('#nov-foto-txt').innerHTML = svg('camara') + ' Tomar foto';
        $('#o-nov-tipo').innerHTML = Object.keys(tipos).map(function (k) { return '<button type="button" data-nov="' + k + '">' + svg(NOV_ICO[k] || 'alerta') + ' ' + esc(tipos[k]) + '</button>'; }).join('');
        $('#o-nov-grav').innerHTML = Object.keys(grav).map(function (k) { return '<button type="button" data-grav="' + k + '" class="' + (k === 'MEDIA' ? 'cfc-sel' : '') + ' cfc-grav-' + k.toLowerCase() + '">' + esc(grav[k]) + '</button>'; }).join('');
        hoja('h-novedad', true);
    }
    function enviarNovedad(e) {
        e.preventDefault();
        if (!UI.nov.tipo) { msg('nov-msg', 'Elige qué pasó.'); vibrar(80); return; }
        J.novedad({ tipo: UI.nov.tipo, gravedad: UI.nov.gravedad, descripcion: e.target.descripcion.value.trim(), foto: UI.fotoNov })
            .then(function () { hoja('h-novedad', false); aviso('Novedad guardada'); });
    }

    /* ── La jornada (línea de tiempo) ── */
    function verJornada() {
        var j = J.actual();
        if (!j) return;
        var tt = J.totales(), t = tt.jornada, cats = categorias(), tv = tt.viaje;
        // Tabla única: por categoría, cuánto subió y bajó en el día y cuánto va a bordo ahora
        var usadas = cats.filter(function (c) { return t.SUBE[c.clave] || t.BAJA[c.clave] || (tv && tv.bordo[c.clave]); });
        var tabla = usadas.length ? '<table class="cfc-mov"><thead><tr><th></th><th>Suben</th><th>Bajan</th><th>A bordo</th></tr></thead><tbody>' +
            usadas.map(function (c) {
                var ab = tv ? tv.bordo[c.clave] : 0;
                return '<tr><th>' + svg(c.icono || CAT_ICO[c.clave]) + '<span>' + esc(c.corto || c.nombre) + '</span></th><td>' + num(t.SUBE[c.clave]) + '</td><td>' + num(t.BAJA[c.clave]) + '</td>' +
                    '<td class="' + (ab ? 'is-bordo' : '') + '">' + (ab ? num(ab) : '—') + '</td></tr>';
            }).join('') + '</tbody></table>' : '<p class="cfc-nota">Todavía no hay conteos.</p>';
        var fila = function (tp) { return cats.filter(function (c) { return t[tp][c.clave]; }).map(function (c) { return '<span>' + svg(c.icono || CAT_ICO[c.clave]) + ' ' + t[tp][c.clave] + ' ' + esc(c.corto) + '</span>'; }).join('') || '<span class="cfc-vacio">—</span>'; };
        var html = '<h2 class="cfc-titulo">' + esc(j.lanchaNombre || j.lancha) + '</h2><p class="cfc-sub">' + (j.ruta ? esc(j.ruta.nombre) + ' · ' : '') + 'desde las ' + hora(j.abierta) + ' · ' + num(t.horas) + ' h · ' + num(t.km) + ' km</p>' +
            '<div class="cfc-res cfc-res--3"><div><b>' + t.viajes + '</b><small>' + (t.viajes === 1 ? 'viaje' : 'viajes') + '</small></div><div><b>' + t.paradas + '</b><small>' + (t.paradas === 1 ? 'parada' : 'paradas') + '</small></div>' +
            '<div class="' + (tv && tv.aBordo ? 'is-bordo' : '') + '"><b>' + (tv ? tv.aBordo : 0) + '</b><small>personas a bordo</small></div></div>' +
            '<div class="cfc-bloque">' + tabla + '</div>' +
            (t.sinConfirmar ? '<p class="cfc-nota cfc-ambar-txt">' + svg('alerta') + ' ' + t.sinConfirmar + ' parada(s) sin confirmar: tócalas para confirmarlas o contar.</p>' : '');
        J.viajes().slice().reverse().forEach(function (v) {
            var ps = J.paradas(v.uuid).filter(function (p) { return p.estado !== 'DESCARTADA'; });
            html += '<div class="cfc-bloque"><h3>' + svg('barco') + ' Viaje ' + v.numero + ' <small>' + hora(v.inicio) + (v.fin ? ' – ' + hora(v.fin) : ' · en curso') + '</small></h3>' +
                (ps.length ? '<ul class="cfc-linea">' + ps.map(function (p) {
                    var s = p.conteo.SUBE, b = p.conteo.BAJA;
                    return '<li class="cfc-linea__p is-' + p.estado.toLowerCase() + '" data-parada="' + p.uuid + '"><b>' + esc(p.zonaNombre) + '</b><small>' + hora(p.llegada) + (p.zarpe ? '–' + hora(p.zarpe) : ' · aquí') +
                        ' · ' + resumenParada(s, b) + (p.estado === 'SIN_CONFIRMAR' ? ' · sin confirmar' : '') + (p.origen === 'MANUAL' ? ' · a mano' : '') + '</small></li>';
                }).join('') + '</ul>' : '<p class="cfc-nota">Sin paradas todavía.</p>') + '</div>';
        });
        var nov = J.novedades();
        if (nov.length) html += '<div class="cfc-bloque"><h3>' + svg('alerta') + ' Novedades</h3><ul class="cfc-registros">' + nov.map(function (n) { return '<li>' + svg(NOV_ICO[n.tipo] || 'alerta') + '<div><b>' + esc((campo().novedades || {})[n.tipo] || n.tipo) + ' · ' + esc(n.gravedad) + '</b><small>' + hora(n.hora) + (n.descripcion ? ' · ' + esc(n.descripcion) : '') + '</small></div></li>'; }).join('') + '</ul></div>';
        $('#jor-cuerpo').innerHTML = html;
        var bfv = $('#b-fin-viaje');
        bfv.innerHTML = J.viaje() ? svg('bandera') + '<span>Fin del viaje</span>' : svg('barco') + '<span>Iniciar viaje</span>';
        bfv.setAttribute('data-accion', J.viaje() ? 'fin-viaje' : 'iniciar-viaje');
        hoja('h-jornada', true);
    }
    /* «suben 5 personas, 2 motos · bajan 3 personas» (solo lo que hubo) */
    function resumenParada(s, b) {
        var parte = function (o) { return categorias().filter(function (c) { return o[c.clave]; }).map(function (c) { return cantidadCat(o[c.clave], c.clave); }).join(', '); };
        var su = parte(s), ba = parte(b);
        return (su ? 'suben ' + su : '') + (su && ba ? ' · ' : '') + (ba ? 'bajan ' + ba : '') || 'sin movimiento';
    }
    function tocarParadaLinea(uuid) {
        var p = J.parada(uuid); if (!p) return;
        if (p.estado === 'SIN_CONFIRMAR' || p.estado === 'PROPUESTA') J.confirmar(uuid);
        hoja('h-jornada', false);
        abrirParada(uuid);
    }

    /* ── Cerrar jornada ── */
    function abrirCierre() {
        var j = J.actual(); if (!j) return;
        var t = J.totales().jornada, cats = categorias();
        UI.fotoCierre = null;
        var f = $('#f-cierre'); f.reset(); f.sin_foto.hidden = true;
        $('#cie-foto-prev').hidden = true; $('#cie-foto-txt').innerHTML = svg('camara') + ' Tomar foto';
        msg('cie-msg', '');
        $('#cie-horo-ayuda').textContent = 'Al salir: ' + num(j.horometro_ini) + (t.horas ? ' · llevas ' + num(t.horas) + ' h' : '');
        $('#cie-resumen').innerHTML = '<div class="cfc-res"><div><b>' + t.viajes + '</b><small>viajes</small></div><div><b>' + t.paradas + '</b><small>paradas</small></div><div><b>' + num(t.horas) + '</b><small>horas</small></div><div><b>' + t.km.toLocaleString('es-CO') + '</b><small>km</small></div></div>' +
            '<table class="cfc-tabla"><thead><tr><th></th><th>Suben</th><th>Bajan</th></tr></thead><tbody>' + cats.map(function (c) { return '<tr><td>' + svg(c.icono || CAT_ICO[c.clave]) + ' ' + esc(c.corto) + '</td><td>' + t.SUBE[c.clave] + '</td><td>' + t.BAJA[c.clave] + '</td></tr>'; }).join('') + '</tbody></table>' +
            (t.sinConfirmar + t.propuestas ? '<p class="cfc-nota cfc-ambar-txt">' + svg('alerta') + ' ' + (t.sinConfirmar + t.propuestas) + ' parada(s) sin confirmar: quedan para que el supervisor las revise.</p>' : '');
        $('#f-cierre').hidden = false; $('#cie-listo').hidden = true;
        hoja('h-jornada', false);
        hoja('h-cierre', true);
    }
    function enviarCierre(e) {
        e.preventDefault();
        var f = e.target, j = J.actual(), h = numeroCO(f.horometro.value);
        if (!isFinite(h)) { msg('cie-msg', 'Escribe el horómetro.'); f.horometro.focus(); return; }
        if (j.horometro_ini != null && h < j.horometro_ini) { msg('cie-msg', 'El horómetro al llegar no puede ser menor que al salir (' + num(j.horometro_ini) + ').'); return; }
        if (!UI.fotoCierre && !f.sin_foto.value.trim()) { msg('cie-msg', 'Toma la foto del horómetro (o di por qué no se puede).'); return; }
        J.cerrar({ horometro: h, foto: UI.fotoCierre, sinFoto: UI.fotoCierre ? null : f.sin_foto.value.trim() }).then(function (jc) {
            var r = jc.resumen || {};
            $('#cie-final').innerHTML = '<div class="cfc-res"><div><b>' + (r.viajes || 0) + '</b><small>viajes</small></div><div><b>' + (r.paradas || 0) + '</b><small>paradas</small></div><div><b>' + ((r.suben || {}).PERSONAS || 0) + '</b><small>personas</small></div><div><b>' + num(h - (jc.horometro_ini || 0)) + '</b><small>horas motor</small></div></div>';
            $('#cie-listo-msg').textContent = enLinea() ? 'Subiendo…' : 'Se sube sola cuando haya señal.';
            $('#f-cierre').hidden = true; $('#cie-listo').hidden = false;
            vibrar([80, 50, 80]);
            pintarJornada();
            if (S.sesionVencida) { S.sesionVencida = false; setTimeout(function () { hoja('h-cierre', false); bloqueo(); }, 2500); }
        });
    }

    /* ── Mis jornadas (menú) ── */
    function pintarHistorial() {
        J.historial(10).then(function (l) {
            var ul = $('#m-jornadas');
            ul.innerHTML = l.length ? l.map(function (j) {
                var r = j.resumen || {};
                return '<li class="cfc-reg-ok">' + svg('barco') + '<div><b>' + esc(j.lanchaNombre || j.lancha) + ' · ' + esc(j.fecha) + '</b><small>' + (r.viajes || 0) + ' viajes · ' + (r.paradas || 0) + ' paradas · ' + ((r.suben || {}).PERSONAS || 0) + ' personas · ' + hora(j.abierta) + '–' + hora(j.cerrada) + '</small></div></li>';
            }).join('') : '<li class="cfc-vacio">Aún no has cerrado jornadas en este celular.</li>';
        });
    }

    /* ── Eventos del motor ── */
    window.addEventListener('cf-jornada', function (e) {
        var d = e.detail || {};
        switch (d.tipo) {
            case 'propuesta': mostrarPropuesta(d.parada, d.otras); break;
            case 'zarpe':
                if (UI.parada === d.parada.uuid && !$('#h-parada').hidden && !UI.correccion) { hoja('h-parada', false); aviso('Zarpe detectado · ' + d.parada.zonaNombre); }
                if (UI.propuesta && UI.propuesta.uuid === d.parada.uuid) { hoja('h-propuesta', false); UI.propuesta = null; }
                break;
            case 'parada':
                if (d.vencida && UI.propuesta && UI.propuesta.uuid === d.parada.uuid) { $('#prop-sub').textContent = 'Quedó sin confirmar · aún puedes confirmarla'; }
                break;
            case 'viaje': if (d.auto && d.viaje.numero > 1) aviso('Viaje ' + d.viaje.numero + ' iniciado'); break;
            case 'quieto-fuera': aviso('¿Paraste en un sitio sin zona? Usa «Parada».', 5000); break;
            case 'gps-error': if (d.codigo === 'SIN_PERMISO') aviso('Permite la ubicación para detectar las paradas', 5000); break;
            case 'gps': if (S.mapa && d.pos) S.mapa.miPosicion(d.pos.lat, d.pos.lng, d.pos.precision); break;
            case 'rastro': refrescarRastro(); break;
            case 'abierta': case 'recuperada': refrescarRastro(); break;
            case 'cerrada': pintarRastro(null); if (S.mapa) S.mapa.miPosicion(null); break;
        }
        if (d.tipo !== 'gps' || Math.random() < 0.34) pintarJornada();
    });

    /* ── eventos ── */
    var acciones = {
        'entrar': entrar,
        'acepto': function () { pedirToken(true); },
        'no-acepto': function () { pantalla('p-entrar'); msg('entrar-msg', 'Sin aceptar no se puede usar la app de campo.'); },
        'registrar': iniciarCaptura,
        'cancelar-captura': cancelarCaptura,
        'gps-listo': function () { if (S.captura && S.captura.toma) S.captura.toma.terminarYa(); },
        'misma-si': function () { S.captura.misma = S.captura.candidata.zona; mostrarFicha(); },
        'misma-no': function () { S.captura.misma = null; mostrarFicha(); },
        'cerrar-captura': function () { hoja('h-captura', false); if (S.mapa) S.mapa.miPosicion(null); },
        'menu': abrirMenu,
        'cerrar-menu': function () { hoja('h-menu', false); },
        'subir': function () {
            if (!enLinea()) { aviso('Sin señal. Se sube solo cuando vuelva.'); return; }
            C.vaciar(true).then(function (st) { aviso(st.pendientes ? 'Quedan ' + st.pendientes + ' por subir' : '✓ Todo subido'); refrescarPaquete(); });
        },
        'descargar-mapa': descargarMapa,
        'cancelar-descarga': function () { T.cancelar(); },
        'borrar-mapa': function () { T.borrar().then(function () { estadoTeselas('Mapa satelital borrado.'); }); },
        'tema': function () { tema(!document.documentElement.classList.contains('cf-oscuro')); },
        // Fase 2
        'abrir-jornada': abrirJornada,
        'consent-jornada': function () { A.guardar('consent_jornada', new Date().toISOString()); hoja('h-consent-jornada', false); formAbrir(); },
        'sin-foto-abrir': function () { var i = $('#f-abrir').sin_foto; i.hidden = false; i.focus(); },
        'sin-foto-cierre': function () { var i = $('#f-cierre').sin_foto; i.hidden = false; i.focus(); },
        'cerrar-hoja': function () {
            var h = hojaArriba(); if (!h) return;
            if (h.id === 'h-parada' && UI.correccion) J.revertir(UI.parada);
            if (h.id === 'h-cierre' && !$('#cie-listo').hidden) { hoja('h-cierre', false); return; }
            hoja(h.id, false);
        },
        'ver-jornada': verJornada,
        'abrir-parada': function () { abrirParada(null); },
        'parada-manual': function () { var ab = J.paradaAbierta(); if (ab) abrirParada(ab.uuid); else paradaManual('manual'); },
        'novedad': abrirNovedad,
        'prop-si': propSi, 'prop-no': propNo, 'prop-otra': function () { paradaManual('otra'); },
        'tab-sube': function () { UI.tab = 'SUBE'; pintarParada(); },
        'tab-baja': function () { UI.tab = 'BAJA'; pintarParada(); },
        'zarpar': zarparAhora,
        'guardar-correccion': guardarCorreccion,
        'cancelar-correccion': function () { J.revertir(UI.parada); hoja('h-parada', false); },
        'man-sitio': paradaSitio,
        'fin-viaje': function () {
            var ab = J.aBordo() || {}, quedan = categorias().filter(function (c) { return ab[c.clave]; }).map(function (c) { return cantidadCat(ab[c.clave], c.clave); });
            if (quedan.length && !UI.finConCarga) {
                UI.finConCarga = true; setTimeout(function () { UI.finConCarga = false; }, 6000);
                aviso('Aún van a bordo ' + quedan.join(', ') + '. Registra dónde bajaron, o toca otra vez «Fin del viaje» para terminar así.');
                vibrar([30, 40, 30]); return;
            }
            UI.finConCarga = false;
            J.finViaje().then(function (v) { if (v) aviso('Viaje ' + v.numero + ' terminado. El siguiente empieza al navegar.'); verJornada(); pintarJornada(); }); },
        'iniciar-viaje': function () { var v = J.iniciarViaje(); if (v) aviso('Viaje ' + v.numero + ' iniciado'); verJornada(); pintarJornada(); },
        'cerrar-jornada': abrirCierre,
        'salir': salir
    };
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-accion]');
        if (b && acciones[b.getAttribute('data-accion')] && !b.disabled) {
            e.preventDefault();
            acciones[b.getAttribute('data-accion')]();
            return;
        }
        var m = e.target.closest('#o-margen button');
        if (m && S.captura) elegirMargen(m.getAttribute('data-valor'));
        // Fase 2: opciones de las hojas
        var x;
        if ((x = e.target.closest('[data-lancha]'))) { elegirLancha(x.getAttribute('data-lancha')); return; }
        if ((x = e.target.closest('[data-ruta]'))) { elegirRuta(x.getAttribute('data-ruta')); return; }
        if ((x = e.target.closest('[data-trip]'))) {
            var t = (campo().tripulantes || []).filter(function (q) { return String(q.id) === x.getAttribute('data-trip'); })[0];
            if (t) { if (UI.sel.trip[t.id]) delete UI.sel.trip[t.id]; else UI.sel.trip[t.id] = t; x.classList.toggle('cfc-sel', !!UI.sel.trip[t.id]); }
            return;
        }
        if ((x = e.target.closest('[data-nov]'))) { UI.nov.tipo = x.getAttribute('data-nov'); document.querySelectorAll('#o-nov-tipo button').forEach(function (b) { b.classList.toggle('cfc-sel', b === x); }); return; }
        if ((x = e.target.closest('[data-grav]'))) { UI.nov.gravedad = x.getAttribute('data-grav'); document.querySelectorAll('#o-nov-grav button').forEach(function (b) { b.classList.toggle('cfc-sel', b === x); }); return; }
        if ((x = e.target.closest('#par-contadores [data-c]'))) { tocarContador(x); return; }
        if ((x = e.target.closest('#man-zonas [data-zona]'))) { elegirZonaManual(x.getAttribute('data-zona')); return; }
        if ((x = e.target.closest('[data-parada]'))) { tocarParadaLinea(x.getAttribute('data-parada')); return; }
    });
    document.getElementById('f-abrir').addEventListener('submit', enviarAbrir);
    document.getElementById('f-cierre').addEventListener('submit', enviarCierre);
    document.getElementById('f-novedad').addEventListener('submit', enviarNovedad);
    document.getElementById('i-foto-abrir').addEventListener('change', function (e) { foto(e.target.files && e.target.files[0], 'fotoAbrir', '#abrir-foto-prev', '#abrir-foto-txt'); e.target.value = ''; });
    document.getElementById('i-foto-cierre').addEventListener('change', function (e) { foto(e.target.files && e.target.files[0], 'fotoCierre', '#cie-foto-prev', '#cie-foto-txt'); e.target.value = ''; });
    document.getElementById('i-foto-nov').addEventListener('change', function (e) { foto(e.target.files && e.target.files[0], 'fotoNov', '#nov-foto-prev', '#nov-foto-txt'); e.target.value = ''; });
    document.getElementById('f-zona').addEventListener('submit', guardarZona);
    document.getElementById('i-foto').addEventListener('change', function (e) { tomarFoto(e.target.files && e.target.files[0]); e.target.value = ''; });
    window.addEventListener('cf-cola', function (e) { chip(e.detail); });
    window.addEventListener('online', function () { actualizarSinRed(); chip(); if (S.token) refrescarPaquete(); });
    window.addEventListener('offline', function () { actualizarSinRed(); chip(); });

    // Confirmaciones del servidor para las zonas registradas aquí.
    C.alConfirmar('zona', function (item, r) {
        return A.obtener('capturas', item.payload.uuid).then(function (c) {
            if (!c) return;
            if (r.resultado === 'RECHAZADO') { c.estado = 'rechazada'; c.error = r.mensaje; } else { c.estado = 'subida'; c.servidor_id = r.id; if (!c.servidor) c.servidor = 'PENDIENTE'; }
            S.capturas = S.capturas.map(function (x) { return x.uuid === c.uuid ? c : x; });
            return A.poner('capturas', c);
        });
    });

    /* ── service worker ── */
    function registrarSW() {
        if (!('serviceWorker' in navigator) || !CFG.sw) return;
        navigator.serviceWorker.register(CFG.sw, { scope: CFG.alcance }).catch(function () { /* sin SW la app igual funciona con red */ });
        navigator.serviceWorker.addEventListener('message', function (e) {
            if (e.data && e.data.tipo === 'paquete-nuevo') refrescarPaquete();
        });
    }

    /* ── arranque ── */
    function iniciar() {
        pintarIconos();
        MED.cascaron = Math.round(performance.now());
        registrarSW();
        A.leerVarios(['token', 'expira', 'usuario', 'dispositivo', 'desfase', 'ultimaLancha']).then(function (m) {
            S.token = m.token || null; S.expira = m.expira || null; S.usuario = m.usuario || null; S.ultimaLancha = m.ultimaLancha || null;
            S.dispositivo = m.dispositivo;
            C.configurar({ base: CFG.base, token: S.token, desfase: m.desfase || 0, alSesion: perderSesion });
            var listo = S.dispositivo ? Promise.resolve() : A.guardar('dispositivo', S.dispositivo = A.uuid());
            return listo.then(cargarLocal);
        }).then(function () {
            var q = new URLSearchParams(location.search);
            if (vigente()) return abrirInicio(false);
            if (q.get('entrar') === 'si') return entrar();
            if (q.get('entrar') === 'sin-permiso') {
                pantalla('p-entrar');
                msg('entrar-msg', 'Tu usuario no tiene permiso para la app de campo. Pide a tu supervisor el rol de patrón o auxiliar fluvial.');
                return;
            }
            if (S.token) { // vencido sin red (o con red: igual pide entrar)
                $('#bloqueo-msg').textContent = 'Tu sesión de campo venció. Entra de nuevo con tu usuario.';
                return bloqueo();
            }
            pantalla('p-entrar');
        }).catch(function () {
            pantalla('p-entrar');
            msg('entrar-msg', 'Este navegador no deja guardar datos (¿modo incógnito?). Abre la app en Chrome normal.');
        });
    }

    // Prueba de idempotencia y diagnóstico (Playwright / soporte).
    window.CFApp = { estado: S, medidas: MED, tema: tema, refrescarPaquete: refrescarPaquete, ui: UI };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar); else iniciar();
})();
