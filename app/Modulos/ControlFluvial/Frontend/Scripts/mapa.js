/*!
 * Control Fluvial · mapa compartido (oficina y app de campo). Requiere Leaflet 1.9.4 (window.L).
 *
 * ── API (resumen para quien lo use) ───────────────────────────────────────────────────────────
 * Cargar:   <link rel="stylesheet" href="{{ MapaController::url('leaflet.css') }}">
 *           <link rel="stylesheet" href="{{ MapaController::url('mapa.css') }}">
 *           <script src="{{ MapaController::url('leaflet.js') }}"></script>
 *           <script src="{{ MapaController::url('mapa.js') }}"></script>
 *           (rutas públicas fluvial-mapa/lib/{leaflet.js|leaflet.css|mapa.js|mapa.css|images/*.png}?v=…)
 * Datos:    GET control-fluvial/mapa/datos[?todas=1]  → {version, zonas[], rutas[], capas[], parametros{}, catalogos{}, teselas{}}
 *           (ETag "cf-<version>"; ?todas=1 solo cf-admin/cf-supervisar). En PHP: Services\MapaDatos::paquete('activas'|'todas').
 *           zona = {id, uuid, nombre, local, vereda, municipio, margen, tipo, lat, lng, radio, poligono, pk, orden, estado, origen, precision, nota, foto}
 *           ruta = {id, codigo, nombre, servicio, color, linea (GeoJSON LineString), activa, zonas:[{zona_id, orden, obligatoria, hora}]}
 *           capa = {clave, nombre, geojson, estilo, version, visible}
 *
 * const m = CFMapa.crear(elemento, {
 *     datos,                 // paquete completo (opcional; equivale a m.datos(paquete))
 *     centro: [lat, lng], zoom,  // encuadre si no hay contorno/zonas (por defecto parametros.encuadre_*)
 *     base: 'esquema'|'satelite',  // por defecto la última elegida (localStorage cf.mapa.base) o 'esquema'
 *     etiquetasEsri: false,  // capa de nombres de Esri sobre el satélite
 *     controles: {capas, ubicacion, pantallaCompleta, escala, zoom} (todos true por defecto),
 *     etiquetas: true,       // nombres de las zonas (zoom ≥ 12)
 *     agruparDesde: 150,     // agrupación propia por zoom con más zonas que esto
 *     colores: {ACTIVA:'#…', …}, teselas: {satelite, etiquetas, atribucion, zoom_max}, teselasCors: false,
 * });
 * m.datos(paquete)             zonas + rutas + capas de una vez
 * m.zonas(lista, {seleccion})  m.rutas(lista, {seleccion})  m.capas(lista)
 * m.seleccionar(zonaId|null)   m.seleccionarRuta(rutaId|null)
 * m.enfocar(zonaId | [[lat,lng],[lat,lng]] | {lat, lng, zoom} | 'todo')
 * m.onClick(fn({lat,lng}))     = m.on('clic', fn)
 * m.on(evento, fn) / m.off(evento, fn)   eventos: 'zona' (zona), 'ruta' (ruta), 'clic' ({lat,lng}), 'base' (nombre),
 *                                       'ubicacion' ({lat,lng,precision}), 'satelite-sin-red' (), 'listo' ({ms})
 * m.editarZona(zona, {onCambio({lat,lng,radio})}) → {terminar()}   pin arrastrable + manija de radio
 * m.dibujarLinea(onFin(geojsonLineString|null), {inicial: GeoJSON|[[lat,lng]…], color})  → {terminar(), cancelar()}
 * m.dibujarPoligono(onFin(geojsonPolygon|null), {inicial, color, verticesMax: 400})          → {terminar(), cancelar()}
 * m.miPosicion(lat, lng, precision)  (null → quitar)   m.irAMiUbicacion()
 * m.base('satelite'|'esquema')  m.refrescarTema()  m.mapa (L.Map)  m.destruir()
 * CFMapa.distancia(lat1, lng1, lat2, lng2) → metros     CFMapa.cercanas(zonas, lat, lng, metros) → [{zona, d}]
 * CFMapa.cargar(url, {todas}) → Promise(paquete)  (fetch con If-None-Match; memoria + localStorage como respaldo)
 * CFMapa.medidas → {primerPintado: ms desde navigationStart}
 * ──────────────────────────────────────────────────────────────────────────────────────────────
 * Rendimiento: lienzo (preferCanvas), esquema sin teselas (fondo plano + contorno propio), satélite con
 * updateWhenIdle/keepBuffer bajo y errores de tesela silenciosos; nada espera a la red para pintar.
 */
(function (global) {
    'use strict';

    var L = global.L;
    var LS_BASE = 'cf.mapa.base';
    var LS_ETQ = 'cf.mapa.etiquetasEsri';
    var PIXEL_VACIO = 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
    var COLORES = { BORRADOR: '#8a94a6', PENDIENTE: '#f0a020', ACTIVA: '#1a9e6f', INACTIVA: '#9aa3ad' };
    var TESELAS = {
        satelite: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        etiquetas: 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}',
        atribucion: 'Tiles © Esri — Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community',
        zoom_max: 18
    };
    var medidas = {};

    function ls(k, v) {
        try {
            if (arguments.length > 1) { global.localStorage.setItem(k, v); return v; }
            return global.localStorage.getItem(k);
        } catch (e) { return null; }
    }
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function oscuro() {
        var h = document.documentElement;
        return h.classList.contains('sui-dark') || h.getAttribute('data-theme') === 'dark' || h.classList.contains('cf-oscuro');
    }
    function cssVar(el, nombre, defecto) {
        var v = global.getComputedStyle(el).getPropertyValue(nombre);
        return (v && v.trim()) || defecto;
    }
    function distancia(lat1, lng1, lat2, lng2) {
        var R = 6371008.8, r = Math.PI / 180;
        var dp = (lat2 - lat1) * r, dl = (lng2 - lng1) * r;
        var a = Math.sin(dp / 2) * Math.sin(dp / 2) + Math.cos(lat1 * r) * Math.cos(lat2 * r) * Math.sin(dl / 2) * Math.sin(dl / 2);
        return 2 * R * Math.asin(Math.min(1, Math.sqrt(a)));
    }
    function cercanas(zonas, lat, lng, metros, excluirId) {
        var out = [];
        (zonas || []).forEach(function (z) {
            if (excluirId != null && z.id === excluirId) return;
            var d = distancia(lat, lng, z.lat, z.lng);
            if (d < metros) out.push({ zona: z, d: Math.round(d) });
        });
        return out.sort(function (a, b) { return a.d - b.d; });
    }
    /** GeoJSON (Feature/geom) o [[lat,lng]…] → [[lat,lng]…] del primer anillo / línea. */
    function aLatLngs(g) {
        if (!g) return [];
        if (Array.isArray(g)) return g.map(function (p) { return [p[0], p[1]]; });
        if (g.type === 'Feature') return aLatLngs(g.geometry);
        if (g.type === 'FeatureCollection') return g.features && g.features[0] ? aLatLngs(g.features[0]) : [];
        var c = g.coordinates || [];
        if (g.type === 'Polygon') c = c[0] || [];
        if (g.type === 'MultiPolygon') c = (c[0] || [])[0] || [];
        if (g.type === 'MultiLineString') c = c[0] || [];
        var r = c.map(function (p) { return [p[1], p[0]]; });
        if (g.type === 'Polygon' || g.type === 'MultiPolygon') {
            var a = r[0], b = r[r.length - 1];
            if (r.length > 1 && a[0] === b[0] && a[1] === b[1]) r.pop();
        }
        return r;
    }
    function red(n) { return Math.round(n * 1e7) / 1e7; }

    /** Botones propios (grandes, táctiles) en una esquina del mapa. */
    var Botonera = L ? L.Control.extend({
        options: { position: 'topright' },
        initialize: function (botones, opciones) { this._botones = botones; L.setOptions(this, opciones); },
        onAdd: function () {
            var div = L.DomUtil.create('div', 'leaflet-bar cf-botonera');
            this._botones.forEach(function (b) {
                var a = L.DomUtil.create('a', 'cf-btn' + (b.clase ? ' ' + b.clase : ''), div);
                a.href = '#'; a.title = b.titulo; a.setAttribute('role', 'button'); a.setAttribute('aria-label', b.titulo);
                a.innerHTML = b.html;
                if (b.id) a.setAttribute('data-cf', b.id);
                L.DomEvent.on(a, 'click', function (e) { L.DomEvent.preventDefault(e); L.DomEvent.stopPropagation(e); b.accion(a); });
                L.DomEvent.disableClickPropagation(a);
            });
            L.DomEvent.disableClickPropagation(div);
            return div;
        }
    }) : null;

    function crear(elemento, opciones) {
        if (!L) throw new Error('CFMapa: falta Leaflet (fluvial-mapa/lib/leaflet.js).');
        var t0 = global.performance ? global.performance.now() : 0;
        var el = typeof elemento === 'string' ? document.querySelector(elemento) : elemento;
        var op = L.extend({
            base: null, etiquetas: true, etiquetasEsri: null, agruparDesde: 150, teselasCors: false,
            controles: {}, colores: {}, teselas: {}
        }, opciones || {});
        var par = (op.datos && op.datos.parametros) || {};
        var ctl = L.extend({ capas: true, ubicacion: true, pantallaCompleta: true, escala: true, zoom: true }, op.controles);
        var colores = L.extend({}, COLORES, (op.datos && op.datos.catalogos && op.datos.catalogos.colores) || {}, op.colores);
        var tes = L.extend({}, TESELAS, (op.datos && op.datos.teselas) || {}, op.teselas);

        el.classList.add('cf-mapa');
        var mapa = L.map(el, {
            preferCanvas: true, zoomControl: false, attributionControl: true, worldCopyJump: false,
            zoomSnap: 0.5, zoomDelta: 1, wheelPxPerZoomLevel: 90, tap: true, maxZoom: 20, minZoom: 5,
            fadeAnimation: true, markerZoomAnimation: true
        });
        mapa.attributionControl.setPrefix(false);
        var lienzo = L.canvas({ padding: 0.3, tolerance: 6 });

        var centro = op.centro || [par.encuadre_lat || 2.94, par.encuadre_lng || -76.70];
        mapa.setView(centro, op.zoom || par.encuadre_zoom || 12);

        /* ── eventos simples ── */
        var oyentes = {};
        function on(n, fn) { (oyentes[n] = oyentes[n] || []).push(fn); return api; }
        function off(n, fn) { oyentes[n] = (oyentes[n] || []).filter(function (f) { return f !== fn; }); return api; }
        function emitir(n, a) { (oyentes[n] || []).slice().forEach(function (f) { try { f(a); } catch (e) { if (global.console) console.error(e); } }); }

        /* ── capas base ── */
        var panes = {
            capas: mapa.createPane('cf-capas'), rutas: mapa.createPane('cf-rutas'), zonas: mapa.createPane('cf-zonas'),
            etq: mapa.createPane('cf-etq'), edicion: mapa.createPane('cf-edicion')
        };
        panes.capas.style.zIndex = 380; panes.rutas.style.zIndex = 390; panes.zonas.style.zIndex = 410;
        panes.etq.style.zIndex = 620; panes.etq.style.pointerEvents = 'none'; panes.edicion.style.zIndex = 640;
        var lienzoCapas = L.canvas({ pane: 'cf-capas', padding: 0.3 });
        var lienzoRutas = L.canvas({ pane: 'cf-rutas', padding: 0.3, tolerance: 6 });
        var lienzoZonas = L.canvas({ pane: 'cf-zonas', padding: 0.3, tolerance: 6 });

        var errores = 0, cargadas = 0, avisado = false;
        var satelite = L.tileLayer(tes.satelite, {
            maxNativeZoom: tes.zoom_max || 18, maxZoom: 20, attribution: tes.atribucion, updateWhenIdle: true,
            updateWhenZooming: false, keepBuffer: 2, errorTileUrl: PIXEL_VACIO, crossOrigin: op.teselasCors ? 'anonymous' : undefined,
            className: 'cf-teselas'
        });
        satelite.on('tileerror', function () {
            errores++;
            if (!avisado && errores >= 4 && cargadas === 0) { avisado = true; el.classList.add('cf-sin-satelite'); emitir('satelite-sin-red'); }
        });
        satelite.on('tileload', function (e) {
            if (e.tile && e.tile.src === PIXEL_VACIO) return; // el píxel de reemplazo de una tesela fallida
            cargadas++; if (avisado) { avisado = false; el.classList.remove('cf-sin-satelite'); } });
        var etiquetasEsri = L.tileLayer(tes.etiquetas, {
            maxNativeZoom: tes.zoom_max || 18, maxZoom: 20, updateWhenIdle: true, keepBuffer: 1, errorTileUrl: PIXEL_VACIO,
            pane: 'overlayPane', className: 'cf-teselas-etq'
        });
        var baseActual = null;
        var usarEtqEsri = op.etiquetasEsri != null ? !!op.etiquetasEsri : ls(LS_ETQ) === '1';

        function base(nombre) {
            nombre = nombre === 'satelite' ? 'satelite' : 'esquema';
            if (nombre === baseActual) return api;
            baseActual = nombre;
            el.classList.toggle('cf-base-satelite', nombre === 'satelite');
            el.classList.toggle('cf-base-esquema', nombre === 'esquema');
            if (nombre === 'satelite') {
                satelite.addTo(mapa);
                if (usarEtqEsri) etiquetasEsri.addTo(mapa);
            } else {
                mapa.removeLayer(satelite); mapa.removeLayer(etiquetasEsri);
                el.classList.remove('cf-sin-satelite');
            }
            ls(LS_BASE, nombre);
            pintarCapas();
            var b = el.querySelector('[data-cf="base"]');
            if (b) { b.innerHTML = nombre === 'satelite' ? icono('mapa') : icono('satelite'); b.title = nombre === 'satelite' ? 'Ver esquema' : 'Ver satélite'; }
            emitir('base', nombre);
            return api;
        }

        /* ── iconos (SVG en línea: sin depender de Font Awesome en la PWA) ── */
        function icono(n) {
            var p = {
                satelite: '<path d="M4 7l8-4 8 4-8 4-8-4z"/><path d="M4 12l8 4 8-4"/><path d="M4 17l8 4 8-4"/>',
                mapa: '<path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3z"/><path d="M9 3v15M15 6v15"/>',
                ubicacion: '<circle cx="12" cy="12" r="4"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/>',
                completa: '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
                salir: '<path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/>',
                mas: '<path d="M12 5v14M5 12h14"/>', menos: '<path d="M5 12h14"/>',
                etq: '<path d="M4 6h16M4 12h10M4 18h7"/>'
            }[n] || '';
            return '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + p + '</svg>';
        }

        /* ── controles ── */
        if (ctl.zoom) {
            new Botonera([
                { titulo: 'Acercar', html: icono('mas'), accion: function () { mapa.zoomIn(); } },
                { titulo: 'Alejar', html: icono('menos'), accion: function () { mapa.zoomOut(); } }
            ], { position: 'topleft' }).addTo(mapa);
        }
        var botones = [];
        if (ctl.capas) {
            botones.push({ id: 'base', titulo: 'Ver satélite', html: icono('satelite'), accion: function () { base(baseActual === 'satelite' ? 'esquema' : 'satelite'); } });
            botones.push({ id: 'etq', titulo: 'Nombres de lugares (Esri) sobre el satélite', html: icono('etq'), clase: usarEtqEsri ? 'cf-on' : '', accion: function (a) {
                usarEtqEsri = !usarEtqEsri; ls(LS_ETQ, usarEtqEsri ? '1' : '0'); a.classList.toggle('cf-on', usarEtqEsri);
                if (usarEtqEsri && baseActual === 'satelite') etiquetasEsri.addTo(mapa); else mapa.removeLayer(etiquetasEsri);
            } });
        }
        if (ctl.ubicacion) botones.push({ id: 'ubicacion', titulo: 'Mi ubicación', html: icono('ubicacion'), accion: function () { irAMiUbicacion(); } });
        if (ctl.pantallaCompleta) botones.push({ id: 'completa', titulo: 'Pantalla completa', html: icono('completa'), accion: function (a) { pantallaCompleta(a); } });
        if (botones.length) new Botonera(botones, { position: 'topright' }).addTo(mapa);
        if (ctl.escala) L.control.scale({ metric: true, imperial: false, position: 'bottomleft', maxWidth: 140 }).addTo(mapa);

        var aviso = L.DomUtil.create('div', 'cf-aviso-satelite', el);
        aviso.textContent = 'Satélite sin conexión: se muestra el esquema';

        function pantallaCompleta(a) {
            var activo = el.classList.toggle('cf-completa');
            try {
                if (activo && el.requestFullscreen && !document.fullscreenElement) el.requestFullscreen().catch(function () {});
                else if (!activo && document.fullscreenElement && document.exitFullscreen) document.exitFullscreen().catch(function () {});
            } catch (e) { /* CSS basta */ }
            a.innerHTML = activo ? icono('salir') : icono('completa');
            a.title = activo ? 'Salir de pantalla completa' : 'Pantalla completa';
            setTimeout(function () { mapa.invalidateSize(); }, 60);
        }
        function alSalirCompleta() {
            if (!document.fullscreenElement && el.classList.contains('cf-completa')) {
                el.classList.remove('cf-completa');
                var a = el.querySelector('[data-cf="completa"]'); if (a) { a.innerHTML = icono('completa'); a.title = 'Pantalla completa'; }
                setTimeout(function () { mapa.invalidateSize(); }, 60);
            }
        }
        document.addEventListener('fullscreenchange', alSalirCompleta);

        /* ── estado de datos ── */
        var listaZonas = [], porId = {}, listaRutas = [], listaCapas = [];
        var seleccion = null, rutaSel = null;
        var gZonas = L.layerGroup().addTo(mapa);
        var gEtq = L.layerGroup().addTo(mapa);
        var gRutas = L.layerGroup().addTo(mapa);
        var gCapas = L.layerGroup().addTo(mapa);
        var gPos = L.layerGroup().addTo(mapa);
        var formas = {}; // id → [capas leaflet]
        var tema = {};

        function leerTema() {
            var o = oscuro();
            el.classList.toggle('cf-mapa--oscuro', o);
            tema = {
                oscuro: o,
                agua: cssVar(el, '--cf-agua', o ? '#1d4f78' : '#9cc8ea'),
                aguaBorde: cssVar(el, '--cf-agua-borde', o ? '#4b8fc6' : '#3b82c4'),
                texto: o ? '#e8eef5' : '#14202b'
            };
        }

        function estiloZona(z, sel) {
            var c = colores[z.estado] || colores.ACTIVA;
            var sat = baseActual === 'satelite';
            return {
                renderer: lienzoZonas, color: sel ? (tema.oscuro ? '#ffffff' : '#0b1a26') : c, weight: sel ? 3 : 1.6,
                fillColor: c, fillOpacity: sel ? 0.28 : (sat ? 0.22 : 0.16), opacity: 0.95,
                dashArray: z.estado === 'PENDIENTE' || z.estado === 'BORRADOR' ? '5 4' : null
            };
        }

        /* Agrupación propia: rejilla de 64 px en pantalla (solo con muchas zonas y zoom bajo). */
        function agrupar(visibles) {
            var celdas = {}, tam = 64;
            visibles.forEach(function (z) {
                var p = mapa.project([z.lat, z.lng], mapa.getZoom());
                var k = Math.floor(p.x / tam) + ':' + Math.floor(p.y / tam);
                (celdas[k] = celdas[k] || []).push(z);
            });
            return Object.keys(celdas).map(function (k) { return celdas[k]; });
        }

        function pintarZonas() {
            gZonas.clearLayers(); formas = {};
            var zoom = mapa.getZoom();
            var muchos = listaZonas.length > op.agruparDesde && zoom < 14;
            if (muchos) {
                var b = mapa.getBounds().pad(0.2);
                var vis = listaZonas.filter(function (z) { return b.contains([z.lat, z.lng]); });
                agrupar(vis).forEach(function (grupo) {
                    if (grupo.length === 1) { dibujarZona(grupo[0], true); return; }
                    var lat = 0, lng = 0;
                    grupo.forEach(function (z) { lat += z.lat; lng += z.lng; });
                    var m = L.marker([lat / grupo.length, lng / grupo.length], {
                        icon: L.divIcon({ className: 'cf-grupo', html: '<span>' + grupo.length + '</span>', iconSize: [38, 38] }),
                        keyboard: false, title: grupo.length + ' zonas'
                    });
                    m.on('click', function () {
                        mapa.fitBounds(L.latLngBounds(grupo.map(function (z) { return [z.lat, z.lng]; })).pad(0.3), { maxZoom: 15 });
                    });
                    gZonas.addLayer(m);
                });
            } else {
                listaZonas.forEach(function (z) { dibujarZona(z, false); });
            }
            pintarEtiquetas();
        }

        function dibujarZona(z, soloPunto) {
            var sel = seleccion === z.id;
            var capas = [];
            if (!soloPunto) {
                if (z.poligono) {
                    var ll = aLatLngs(z.poligono);
                    if (ll.length > 2) capas.push(L.polygon(ll, estiloZona(z, sel)));
                }
                capas.push(L.circle([z.lat, z.lng], L.extend({ radius: z.radio || 300 }, estiloZona(z, sel))));
            }
            capas.push(L.circleMarker([z.lat, z.lng], {
                renderer: lienzoZonas, radius: sel ? 7 : 5, color: tema.oscuro ? '#0d141b' : '#ffffff', weight: 2,
                fillColor: colores[z.estado] || colores.ACTIVA, fillOpacity: 1
            }));
            capas.forEach(function (c) {
                c.on('click', function (e) { L.DomEvent.stopPropagation(e); emitir('zona', z); });
                gZonas.addLayer(c);
            });
            formas[z.id] = capas;
        }

        function pintarEtiquetas() {
            gEtq.clearLayers();
            if (!op.etiquetas) return;
            var zoom = mapa.getZoom();
            if (zoom < 12 || (listaZonas.length > op.agruparDesde && zoom < 14)) return;
            var b = mapa.getBounds().pad(0.1), n = 0, puestas = [];
            // La seleccionada primero; luego se omiten las que chocarían con una ya puesta (zonas casi encima).
            var orden = listaZonas.slice().sort(function (a, c) { return (c.id === seleccion) - (a.id === seleccion); });
            for (var i = 0; i < orden.length && n < 250; i++) {
                var z = orden[i];
                if (!b.contains([z.lat, z.lng])) continue;
                var px = mapa.latLngToLayerPoint([z.lat, z.lng]);
                var choca = puestas.some(function (q) { return Math.abs(q.x - px.x) < 90 && Math.abs(q.y - px.y) < 18; });
                if (choca) continue;
                puestas.push(px);
                n++;
                gEtq.addLayer(L.marker([z.lat, z.lng], {
                    pane: 'cf-etq', interactive: false, keyboard: false,
                    icon: L.divIcon({ className: 'cf-etq' + (seleccion === z.id ? ' cf-etq--sel' : '') + ' cf-etq--' + String(z.estado || '').toLowerCase(),
                        html: '<span>' + esc(z.local && zoom >= 15 && z.local !== z.nombre ? z.nombre + ' · ' + z.local : z.nombre) + '</span>', iconSize: null, iconAnchor: [0, -11] })
                }));
            }
        }

        function pintarRutas() {
            gRutas.clearLayers();
            listaRutas.forEach(function (r) {
                var sel = rutaSel === r.id;
                var tenue = rutaSel != null && !sel;
                var ll = aLatLngs(r.linea);
                if (ll.length > 1) {
                    var linea = L.polyline(ll, { renderer: lienzoRutas, color: r.color || '#0071b4', weight: sel ? 5 : 3.5, opacity: tenue ? 0.35 : 0.95,
                        lineCap: 'round', lineJoin: 'round' });
                    linea.on('click', function (e) { L.DomEvent.stopPropagation(e); emitir('ruta', r); });
                    gRutas.addLayer(linea);
                    if (!tenue) {
                        // halo para que se lea sobre el satélite
                        gRutas.addLayer(L.polyline(ll, { renderer: lienzoRutas, color: '#ffffff', weight: (sel ? 5 : 3.5) + 4, opacity: 0.35, interactive: false }));
                        linea.bringToFront();
                    }
                }
                if (sel || listaRutas.length === 1) {
                    (r.zonas || []).forEach(function (p, i) {
                        var z = porId[p.zona_id];
                        if (!z) return;
                        gRutas.addLayer(L.marker([z.lat, z.lng], {
                            pane: 'cf-etq', interactive: false, keyboard: false,
                            icon: L.divIcon({ className: 'cf-seq' + (p.obligatoria === false ? ' cf-seq--opc' : ''),
                                html: '<span style="background:' + esc(r.color || '#0071b4') + '">' + (i + 1) + '</span>', iconSize: [26, 26], iconAnchor: [13, 32] })
                        }));
                    });
                }
            });
        }

        function pintarCapas() {
            gCapas.clearLayers();
            var sat = baseActual === 'satelite';
            listaCapas.forEach(function (c) {
                if (!c.geojson || c.visible === false) return;
                var e = L.extend({}, c.estilo || {});
                if (c.clave === 'embalse') {
                    e.color = e.color || tema.aguaBorde;
                    e.fillColor = sat ? (e.fillColor || '#5fa8e8') : tema.agua;
                    e.fillOpacity = sat ? 0.08 : 1;
                    e.weight = sat ? 2 : (e.weight || 1.5);
                    if (sat) e.color = '#7cc4ff';
                }
                try {
                    gCapas.addLayer(L.geoJSON(c.geojson, { renderer: lienzoCapas, interactive: false, style: function () { return e; },
                        pointToLayer: function (f, ll) { return L.circleMarker(ll, { renderer: lienzoCapas, radius: 4 }); } }));
                } catch (err) { if (global.console) console.warn('CFMapa: capa ' + c.clave + ' no válida'); }
            });
        }

        mapa.on('zoomend', function () { pintarZonas(); });
        mapa.on('moveend', function () {
            if (listaZonas.length > op.agruparDesde && mapa.getZoom() < 14) pintarZonas(); else pintarEtiquetas();
        });
        mapa.on('click', function (e) { emitir('clic', { lat: red(e.latlng.lat), lng: red(e.latlng.lng) }); });

        /* ── API de datos ── */
        function zonas(lista, o) {
            listaZonas = (lista || []).filter(function (z) { return z && isFinite(z.lat) && isFinite(z.lng); });
            porId = {};
            listaZonas.forEach(function (z) { porId[z.id] = z; });
            if (o && 'seleccion' in o) seleccion = o.seleccion;
            pintarZonas();
            if (listaRutas.length) pintarRutas();
            return api;
        }
        function rutas(lista, o) {
            listaRutas = lista || [];
            if (o && 'seleccion' in o) rutaSel = o.seleccion;
            pintarRutas();
            return api;
        }
        function capas(lista) { listaCapas = lista || []; pintarCapas(); return api; }
        function datos(p) {
            if (!p) return api;
            if (p.catalogos && p.catalogos.colores) L.extend(colores, p.catalogos.colores);
            listaCapas = p.capas || [];
            pintarCapas();
            zonas(p.zonas || []);
            rutas(p.rutas || []);
            return api;
        }
        function seleccionar(id) { seleccion = id; pintarZonas(); return api; }
        function seleccionarRuta(id) { rutaSel = id; pintarRutas(); return api; }

        function limites(todo) {
            var b = L.latLngBounds([]);
            listaCapas.forEach(function (c) { if (c.clave === 'embalse' && c.geojson) { try { b.extend(L.geoJSON(c.geojson).getBounds()); } catch (e) {} } });
            if (todo || !b.isValid()) listaZonas.forEach(function (z) { b.extend([z.lat, z.lng]); });
            return b;
        }
        function enfocar(x) {
            if (x == null || x === 'todo') {
                var b = limites(true);
                if (b.isValid()) mapa.fitBounds(b.pad(0.08), { maxZoom: 15 });
                return api;
            }
            if (typeof x === 'number' || typeof x === 'string') {
                var z = porId[x];
                if (z) {
                    var c = formas[z.id] && formas[z.id][formas[z.id].length - 2];
                    var bz = c && c.getBounds ? c.getBounds() : L.latLng(z.lat, z.lng).toBounds((z.radio || 300) * 2.4);
                    mapa.fitBounds(bz.pad(0.6), { maxZoom: 17 });
                }
                return api;
            }
            if (Array.isArray(x) || x instanceof L.LatLngBounds) { mapa.fitBounds(x, { maxZoom: 16, padding: [30, 30] }); return api; }
            if (x && isFinite(x.lat)) mapa.setView([x.lat, x.lng], x.zoom || Math.max(mapa.getZoom(), 15));
            return api;
        }

        /* ── posición propia ── */
        var posCirculo = null, posPunto = null;
        function miPosicion(lat, lng, precision) {
            if (lat == null) { gPos.clearLayers(); posCirculo = posPunto = null; return api; }
            if (!posPunto) {
                posCirculo = L.circle([lat, lng], { radius: precision || 0, renderer: lienzo, color: '#2b7de9', weight: 1, fillColor: '#2b7de9', fillOpacity: 0.12, interactive: false });
                posPunto = L.circleMarker([lat, lng], { radius: 8, renderer: lienzo, color: '#ffffff', weight: 3, fillColor: '#2b7de9', fillOpacity: 1, interactive: false });
                gPos.addLayer(posCirculo); gPos.addLayer(posPunto);
            } else {
                posCirculo.setLatLng([lat, lng]).setRadius(precision || 0);
                posPunto.setLatLng([lat, lng]);
            }
            return api;
        }
        function irAMiUbicacion() {
            var b = el.querySelector('[data-cf="ubicacion"]');
            if (!navigator.geolocation) return api;
            if (b) b.classList.add('cf-cargando');
            navigator.geolocation.getCurrentPosition(function (p) {
                if (b) b.classList.remove('cf-cargando');
                var c = p.coords;
                miPosicion(c.latitude, c.longitude, c.accuracy);
                mapa.setView([c.latitude, c.longitude], Math.max(mapa.getZoom(), 15));
                emitir('ubicacion', { lat: c.latitude, lng: c.longitude, precision: c.accuracy });
            }, function () { if (b) b.classList.remove('cf-cargando'); }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 10000 });
            return api;
        }

        /* ── edición de una zona: pin y manija de radio ── */
        var edicion = null;
        function editarZona(z, o) {
            if (edicion) edicion.terminar();
            o = o || {};
            var estado = { lat: z.lat, lng: z.lng, radio: z.radio || 300 };
            var c = colores[z.estado] || colores.ACTIVA;
            var circ = L.circle([estado.lat, estado.lng], { radius: estado.radio, renderer: lienzo, pane: 'cf-edicion', color: c, weight: 2.5, dashArray: '6 5', fillColor: c, fillOpacity: 0.12, interactive: false }).addTo(mapa);
            var pin = L.marker([estado.lat, estado.lng], { draggable: true, pane: 'cf-edicion', autoPan: true, keyboard: true, title: 'Arrastra para mover el centro',
                icon: L.divIcon({ className: 'cf-pin', html: '<span style="background:' + esc(c) + '"></span>', iconSize: [34, 44], iconAnchor: [17, 42] }) }).addTo(mapa);
            var manija = L.marker(puntoBorde(), { draggable: true, pane: 'cf-edicion', title: 'Arrastra para cambiar el radio',
                icon: L.divIcon({ className: 'cf-manija', html: '<span></span>', iconSize: [30, 30], iconAnchor: [15, 15] }) }).addTo(mapa);
            var rotulo = L.tooltip({ permanent: true, direction: 'right', offset: [16, 0], className: 'cf-rotulo-radio' })
                .setLatLng(puntoBorde()).setContent(estado.radio + ' m');
            manija.bindTooltip(rotulo).openTooltip();

            function puntoBorde() {
                var dLng = estado.radio / (111320 * Math.cos(estado.lat * Math.PI / 180));
                return [estado.lat, estado.lng + dLng];
            }
            function avisar() { if (o.onCambio) o.onCambio({ lat: red(estado.lat), lng: red(estado.lng), radio: estado.radio }); }
            pin.on('drag', function (e) {
                var p = e.target.getLatLng(); estado.lat = p.lat; estado.lng = p.lng;
                circ.setLatLng(p); manija.setLatLng(puntoBorde());
            });
            pin.on('dragend', avisar);
            manija.on('drag', function (e) {
                var p = e.target.getLatLng();
                estado.radio = Math.max(20, Math.min(5000, Math.round(distancia(estado.lat, estado.lng, p.lat, p.lng) / 5) * 5));
                circ.setRadius(estado.radio);
                manija.setTooltipContent(estado.radio + ' m');
            });
            manija.on('dragend', function () { manija.setLatLng(puntoBorde()); avisar(); });

            edicion = {
                fijar: function (x) {
                    if (x.lat != null) { estado.lat = +x.lat; estado.lng = +x.lng; }
                    if (x.radio) estado.radio = +x.radio;
                    circ.setLatLng([estado.lat, estado.lng]).setRadius(estado.radio);
                    pin.setLatLng([estado.lat, estado.lng]); manija.setLatLng(puntoBorde()); manija.setTooltipContent(estado.radio + ' m');
                },
                terminar: function () { [circ, pin, manija].forEach(function (l) { mapa.removeLayer(l); }); edicion = null; }
            };
            return edicion;
        }

        /* ── dibujo mínimo propio: línea y polígono ── */
        var dibujo = null;
        function dibujar(tipo, onFin, o) {
            if (dibujo) dibujo.cancelar();
            o = o || {};
            var pts = aLatLngs(o.inicial).map(function (p) { return L.latLng(p[0], p[1]); });
            var color = o.color || '#e8590c';
            var forma = (tipo === 'poligono' ? L.polygon : L.polyline)(pts, { renderer: lienzo, pane: 'cf-edicion', color: color, weight: 3, fillOpacity: 0.15, interactive: false }).addTo(mapa);
            var guia = L.polyline([], { renderer: lienzo, pane: 'cf-edicion', color: color, weight: 2, dashArray: '4 6', interactive: false }).addTo(mapa);
            var vertices = L.layerGroup().addTo(mapa);
            var dobleZoom = mapa.doubleClickZoom.enabled();
            mapa.doubleClickZoom.disable();
            el.classList.add('cf-dibujando');

            var barra = L.control({ position: 'bottomright' });
            barra.onAdd = function () {
                var d = L.DomUtil.create('div', 'cf-barra-dibujo');
                d.innerHTML = '<span class="cf-barra-txt">' + (tipo === 'poligono' ? 'Toca el mapa para marcar el contorno' : 'Toca el mapa para marcar la línea') + ' · <b data-n>' + pts.length + '</b> puntos</span>' +
                    '<button type="button" data-a="deshacer">Deshacer</button><button type="button" data-a="cancelar">Cancelar</button><button type="button" data-a="terminar" class="cf-primario">Terminar</button>';
                L.DomEvent.disableClickPropagation(d); L.DomEvent.disableScrollPropagation(d);
                L.DomEvent.on(d, 'click', function (e) {
                    var a = e.target && e.target.getAttribute('data-a');
                    if (a === 'deshacer') { pts.pop(); refrescar(); }
                    if (a === 'cancelar') ctrl.cancelar();
                    if (a === 'terminar') ctrl.terminar();
                });
                return d;
            };
            barra.addTo(mapa);

            var maxV = o.verticesMax || 400;
            function refrescar() {
                forma.setLatLngs(pts);
                vertices.clearLayers();
                // Contornos importados con miles de puntos: sin manijas (serían lentas); se siguen pudiendo agregar puntos.
                if (pts.length > maxV) { var nn = barra.getContainer() && barra.getContainer().querySelector('[data-n]'); if (nn) nn.textContent = pts.length; return; }
                pts.forEach(function (p, i) {
                    var v = L.marker(p, { draggable: true, pane: 'cf-edicion', keyboard: false,
                        icon: L.divIcon({ className: 'cf-vertice' + (i === 0 ? ' cf-vertice--primero' : ''), html: '<span></span>', iconSize: [22, 22], iconAnchor: [11, 11] }) });
                    v.on('drag', function (e) { pts[i] = e.target.getLatLng(); forma.setLatLngs(pts); });
                    v.on('click', function (e) {
                        L.DomEvent.stopPropagation(e);
                        if (i === 0 && tipo === 'poligono' && pts.length > 2) ctrl.terminar();
                        else if (i === pts.length - 1 && tipo === 'linea' && pts.length > 1) ctrl.terminar();
                    });
                    v.on('contextmenu', function () { pts.splice(i, 1); refrescar(); });
                    vertices.addLayer(v);
                });
                var n = barra.getContainer() && barra.getContainer().querySelector('[data-n]');
                if (n) n.textContent = pts.length;
            }
            function alClic(e) { pts.push(e.latlng); refrescar(); }
            function alMover(e) {
                if (!pts.length) return;
                var u = pts[pts.length - 1];
                guia.setLatLngs(tipo === 'poligono' && pts.length > 1 ? [u, e.latlng, pts[0]] : [u, e.latlng]);
            }
            function alTecla(e) {
                if (e.key === 'Escape') ctrl.cancelar();
                else if (e.key === 'Enter') ctrl.terminar();
                else if ((e.ctrlKey || e.metaKey) && e.key === 'z') { pts.pop(); refrescar(); }
            }
            function limpiar() {
                mapa.off('click', alClic); mapa.off('mousemove', alMover); document.removeEventListener('keydown', alTecla);
                [forma, guia, vertices].forEach(function (l) { mapa.removeLayer(l); });
                barra.remove();
                if (dobleZoom) mapa.doubleClickZoom.enable();
                el.classList.remove('cf-dibujando');
                dibujo = null;
            }
            mapa.on('click', alClic); mapa.on('mousemove', alMover); document.addEventListener('keydown', alTecla);
            refrescar();

            var ctrl = {
                puntos: function () { return pts.slice(); },
                terminar: function () {
                    var min = tipo === 'poligono' ? 3 : 2;
                    if (pts.length < min) { ctrl.cancelar(); return; }
                    var c = pts.map(function (p) { return [red(p.lng), red(p.lat)]; });
                    var g = tipo === 'poligono' ? { type: 'Polygon', coordinates: [c.concat([c[0]])] } : { type: 'LineString', coordinates: c };
                    limpiar(); if (onFin) onFin(g);
                },
                cancelar: function () { limpiar(); if (onFin) onFin(null); }
            };
            dibujo = ctrl;
            return ctrl;
        }

        /* ── tema claro/oscuro en vivo ── */
        var observador = global.MutationObserver ? new MutationObserver(function () {
            var antes = tema.oscuro; leerTema();
            if (antes !== tema.oscuro) { pintarCapas(); pintarZonas(); }
        }) : null;
        if (observador) observador.observe(document.documentElement, { attributes: true, attributeFilter: ['class', 'data-theme'] });

        function destruir() {
            if (observador) observador.disconnect();
            document.removeEventListener('fullscreenchange', alSalirCompleta);
            if (dibujo) dibujo.cancelar();
            if (edicion) edicion.terminar();
            mapa.remove();
            oyentes = {};
        }

        var api = {
            mapa: mapa, el: el,
            datos: datos, zonas: zonas, rutas: rutas, capas: capas, seleccionar: seleccionar, seleccionarRuta: seleccionarRuta,
            enfocar: enfocar, on: on, off: off, onClick: function (fn) { return on('clic', fn); },
            editarZona: editarZona,
            dibujarLinea: function (fn, o) { return dibujar('linea', fn, o); },
            dibujarPoligono: function (fn, o) { return dibujar('poligono', fn, o); },
            miPosicion: miPosicion, irAMiUbicacion: irAMiUbicacion,
            base: base, baseActual: function () { return baseActual; },
            refrescarTema: function () { leerTema(); pintarCapas(); pintarZonas(); return api; },
            zonasActuales: function () { return listaZonas; },
            destruir: destruir
        };

        leerTema();
        base(op.base || ls(LS_BASE) || 'esquema');
        if (op.datos) {
            datos(op.datos);
            if (!op.centro) {
                var b0 = limites(false);
                if (b0.isValid()) mapa.fitBounds(b0.pad(0.08), { maxZoom: 15, animate: false });
            }
        }
        // Primer pintado: el lienzo ya dibujó (síncrono); se mide al siguiente cuadro.
        var raf = global.requestAnimationFrame || function (f) { return setTimeout(f, 16); };
        raf(function () {
            var ms = global.performance ? Math.round(global.performance.now()) : 0;
            if (medidas.primerPintado == null) { medidas.primerPintado = ms; medidas.crear = Math.round((global.performance ? global.performance.now() : 0) - t0); }
            try { global.performance.mark('cf-mapa-listo'); } catch (e) {}
            emitir('listo', { ms: ms });
        });
        return api;
    }

    /* ── carga del JSON único con ETag (memoria + localStorage de respaldo) ── */
    var memoria = {};
    function cargar(url, o) {
        o = o || {};
        var clave = 'cf.mapa.datos:' + url;
        var previo = memoria[clave];
        if (!previo) { try { previo = JSON.parse(ls(clave) || 'null'); } catch (e) { previo = null; } }
        var cab = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
        if (previo && previo.version) cab['If-None-Match'] = '"cf-' + previo.version + '"';
        return fetch(url, { headers: cab, credentials: 'same-origin', cache: 'no-cache' }).then(function (r) {
            if (r.status === 304 && previo) return previo;
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json().then(function (j) {
                memoria[clave] = j;
                if (o.guardar !== false) { try { ls(clave, JSON.stringify(j)); } catch (e) {} }
                return j;
            });
        }).catch(function (err) {
            if (previo) return previo;
            throw err;
        });
    }

    global.CFMapa = {
        version: '1.0.0', crear: crear, cargar: cargar, distancia: distancia, cercanas: cercanas,
        aLatLngs: aLatLngs, medidas: medidas, colores: COLORES
    };
})(window);
