/*
 * Control Fluvial · App de campo · «Descargar mapa del embalse».
 *
 * Precarga las teselas satelitales de Esri World Imagery del encuadre del embalse (bbox del
 * contorno o encuadre configurado) entre zoom 10 y 16, sin pasar del límite de FLU_PARAMETROS
 * (si no cabe, se quita el zoom más alto hasta que quepa). Se guardan en la caché «cf-teselas»,
 * la misma que llena el service worker al usar el mapa, así que el satélite sirve sin red.
 * Progreso, cancelación, espacio ocupado y borrar. Los fallos de red se cuentan, no se lanzan.
 * Expone window.CFTeselas.
 */
(function () {
    'use strict';

    var CACHE = 'cf-teselas';
    var URL_ESRI = 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}';
    var PARALELO = 6;
    var cancelado = false;
    var trabajando = false;

    function lng2x(lng, z) { return Math.floor((lng + 180) / 360 * Math.pow(2, z)); }
    function lat2y(lat, z) {
        var r = lat * Math.PI / 180;
        return Math.floor((1 - Math.log(Math.tan(r) + 1 / Math.cos(r)) / Math.PI) / 2 * Math.pow(2, z));
    }

    /* bbox = [sur, oeste, norte, este] */
    function plan(bbox, zMin, zMax, limite) {
        var niveles = [];
        for (var z = zMin; z <= zMax; z++) {
            var x0 = lng2x(bbox[1], z), x1 = lng2x(bbox[3], z);
            var y0 = lat2y(bbox[2], z), y1 = lat2y(bbox[0], z);
            niveles.push({ z: z, x0: x0, x1: x1, y0: y0, y1: y1, n: (x1 - x0 + 1) * (y1 - y0 + 1) });
        }
        var total = function () { return niveles.reduce(function (s, n) { return s + n.n; }, 0); };
        while (niveles.length > 1 && total() > limite) niveles.pop();
        return { niveles: niveles, total: total(), zMax: niveles.length ? niveles[niveles.length - 1].z : zMin };
    }

    function urls(p) {
        var r = [];
        p.niveles.forEach(function (n) {
            for (var x = n.x0; x <= n.x1; x++) {
                for (var y = n.y0; y <= n.y1; y++) {
                    r.push(URL_ESRI.replace('{z}', n.z).replace('{y}', y).replace('{x}', x));
                }
            }
        });
        return r;
    }

    function guardarResumen(r) { return window.CFAlmacen.guardar('teselas', r); }

    /*
     * Descarga. opciones: {bbox, zMin, zMax, limite, alAvance(fn)}.
     * Resuelve con {total, nuevas, yaEstaban, fallidas, bytes, cancelado, zMax, sinServidor}.
     */
    function descargar(o) {
        if (trabajando) return Promise.reject({ ocupado: true });
        if (!('caches' in window)) return Promise.reject({ sinSoporte: true });
        trabajando = true; cancelado = false;
        var p = plan(o.bbox, o.zMin || 10, o.zMax || 16, o.limite || 3000);
        var lista = urls(p);
        var r = { total: lista.length, nuevas: 0, yaEstaban: 0, fallidas: 0, bytes: 0, cancelado: false, zMax: p.zMax, sinServidor: false };
        var i = 0, hechos = 0;
        return caches.open(CACHE).then(function (cache) {
            function una() {
                if (cancelado || i >= lista.length) return Promise.resolve();
                // Si las primeras 24 fallan todas, el servidor de mapas no responde: no insistir.
                if (hechos >= 24 && r.fallidas === hechos) { r.sinServidor = true; return Promise.resolve(); }
                var url = lista[i++];
                return cache.match(url).then(function (ya) {
                    if (ya) { r.yaEstaban++; return; }
                    return fetch(url, { mode: 'cors', credentials: 'omit' }).then(function (res) {
                        // «X-CF-Respaldo» = tesela vacía que entrega el service worker cuando no hay red.
                        if (!res.ok || res.headers.get('X-CF-Respaldo')) throw new Error(res.status);
                        return res.clone().blob().then(function (b) {
                            r.bytes += b.size; r.nuevas++;
                            return cache.put(url, res);
                        });
                    }).catch(function () { r.fallidas++; });
                }).then(function () {
                    hechos++;
                    if (o.alAvance) o.alAvance({ hechos: hechos, total: lista.length, bytes: r.bytes, fallidas: r.fallidas });
                    return una();
                });
            }
            var hilos = [];
            for (var k = 0; k < PARALELO; k++) hilos.push(una());
            return Promise.all(hilos);
        }).then(function () {
            r.cancelado = cancelado;
            trabajando = false;
            return window.CFAlmacen.leer('teselas', null).then(function (ant) {
                var resumen = {
                    fecha: new Date().toISOString(), bbox: o.bbox, zMax: p.zMax,
                    cantidad: ((ant && ant.cantidad) || 0) + r.nuevas,
                    bytes: ((ant && ant.bytes) || 0) + r.bytes
                };
                return guardarResumen(resumen);
            }).then(function () { return r; });
        }, function (e) { trabajando = false; throw e; });
    }

    function espacio() {
        var est = (navigator.storage && navigator.storage.estimate) ? navigator.storage.estimate().catch(function () { return {}; }) : Promise.resolve({});
        var cant = ('caches' in window) ? caches.open(CACHE).then(function (c) { return c.keys(); }).then(function (k) { return k.length; }).catch(function () { return 0; }) : Promise.resolve(0);
        return Promise.all([est, cant, window.CFAlmacen.leer('teselas', null)]).then(function (r) {
            return { usado: r[0].usage || 0, cuota: r[0].quota || 0, teselas: r[1], resumen: r[2] };
        });
    }

    function borrar() {
        cancelado = true;
        var p = ('caches' in window) ? caches.delete(CACHE) : Promise.resolve();
        return p.then(function () { return window.CFAlmacen.quitar('teselas'); });
    }

    window.CFTeselas = {
        plan: plan,
        descargar: descargar,
        cancelar: function () { cancelado = true; },
        trabajando: function () { return trabajando; },
        espacio: espacio,
        borrar: borrar
    };
})();
