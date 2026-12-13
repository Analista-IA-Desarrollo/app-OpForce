/*
 * Control Fluvial · App de campo · Captura: GPS promediado, indicios de ubicación simulada,
 * Wake Lock y foto comprimida en el equipo.
 *
 * GPS (documento §6): durante N segundos (30 por defecto) se leen posiciones con
 * watchPosition en alta precisión; se descartan las de precisión > máximo (100 m) y se
 * promedian ponderando por 1/precisión² (las lecturas buenas pesan más). La precisión lograda
 * es la mediana de las aceptadas, acotada por la dispersión real alrededor del promedio.
 * El GPS se apaga al terminar (D5: GPS solo durante la captura en la Fase 1).
 *
 * Ubicación simulada: el navegador no lo expone. Se registran indicios y el evento queda
 * marcado «sospechoso» para el supervisor (no se bloquea al usuario):
 *   - precision_constante: ≥ 5 lecturas con exactamente la misma precisión y posición idéntica
 *   - posicion_congelada: ≥ 5 lecturas idénticas (lat/lng exactos) con marcas de tiempo distintas
 *   - velocidad_imposible: salto entre lecturas a más de 60 m/s (≈ 216 km/h) para una lancha
 *   - precision_irreal: precisión < 1 m (los teléfonos reales rara vez bajan de 3 m)
 * Expone window.CFCaptura.
 */
(function () {
    'use strict';

    var R = 6371000;
    function rad(g) { return g * Math.PI / 180; }
    function distancia(a, b) {
        var dLat = rad(b.lat - a.lat), dLng = rad(b.lng - a.lng);
        var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 2 * R * Math.asin(Math.min(1, Math.sqrt(h)));
    }
    function mediana(v) {
        if (!v.length) return null;
        var s = v.slice().sort(function (a, b) { return a - b; });
        var m = Math.floor(s.length / 2);
        return s.length % 2 ? s[m] : (s[m - 1] + s[m]) / 2;
    }

    function indicios(lecturas) {
        var r = [];
        if (lecturas.length >= 5) {
            var p0 = lecturas[0];
            var mismaPos = lecturas.every(function (l) { return l.lat === p0.lat && l.lng === p0.lng; });
            var mismaPrec = lecturas.every(function (l) { return l.precision === p0.precision; });
            var tiempos = {};
            lecturas.forEach(function (l) { tiempos[l.t] = 1; });
            if (mismaPos && mismaPrec) r.push('precision_constante');
            if (mismaPos && Object.keys(tiempos).length >= 5) r.push('posicion_congelada');
        }
        // Salto descontando las precisiones de ambas lecturas (el ruido normal del GPS no cuenta).
        for (var i = 1; i < lecturas.length; i++) {
            var a = lecturas[i - 1], b = lecturas[i];
            var dt = Math.max(1, (b.t - a.t) / 1000);
            var salto = distancia(a, b) - (a.precision + b.precision);
            if (salto > 0 && salto / dt > 60) { r.push('velocidad_imposible'); break; }
        }
        if (lecturas.some(function (l) { return l.precision > 0 && l.precision < 1; })) r.push('precision_irreal');
        return r;
    }

    function promediar(lecturas, maxPrecision) {
        var buenas = lecturas.filter(function (l) { return l.precision <= maxPrecision; });
        if (!buenas.length) return null;
        var sw = 0, sLat = 0, sLng = 0;
        buenas.forEach(function (l) {
            var w = 1 / Math.max(1, l.precision * l.precision);
            sw += w; sLat += l.lat * w; sLng += l.lng * w;
        });
        var centro = { lat: sLat / sw, lng: sLng / sw };
        var dispersion = mediana(buenas.map(function (l) { return distancia(centro, l); })) || 0;
        var prec = mediana(buenas.map(function (l) { return l.precision; }));
        // Promediar n lecturas mejora la precisión, pero nunca por debajo de la dispersión observada.
        var lograda = Math.max(dispersion, prec / Math.sqrt(Math.min(buenas.length, 9)));
        return {
            lat: Math.round(centro.lat * 1e7) / 1e7,
            lng: Math.round(centro.lng * 1e7) / 1e7,
            precision: Math.max(1, Math.round(lograda)),
            dispersion: Math.round(dispersion * 10) / 10,
            aceptadas: buenas.length,
            descartadas: lecturas.length - buenas.length
        };
    }

    /*
     * Toma de posición promediada. opciones: {segundos, maxPrecision, alAvance(fn)}.
     * Devuelve {promesa, cancelar, terminarYa}. La promesa resuelve con
     * {lat,lng,precision,aceptadas,descartadas,lecturas,indicios,sospechoso} o null si no hubo lecturas válidas.
     */
    function tomarPosicion(opciones) {
        var segundos = opciones.segundos || 30;
        var maxP = opciones.maxPrecision || 100;
        var lecturas = [];
        var id = null, reloj = null, fin = null, inicio = Date.now(), terminado = false;
        var resolver, rechazar;
        var promesa = new Promise(function (ok, mal) { resolver = ok; rechazar = mal; });

        function cerrar(cancelado) {
            if (terminado) return;
            terminado = true;
            if (id !== null) navigator.geolocation.clearWatch(id);
            clearInterval(reloj); clearTimeout(fin);
            if (cancelado) { resolver(null); return; }
            var p = promediar(lecturas, maxP);
            if (!p) { resolver({ sinLecturas: true, lecturas: lecturas.length }); return; }
            var ind = indicios(lecturas);
            p.lecturas = lecturas.map(function (l) {
                return [l.lat, l.lng, Math.round(l.precision * 10) / 10, l.t];
            });
            p.indicios = ind;
            p.sospechoso = ind.length > 0;
            p.segundos = Math.round((Date.now() - inicio) / 1000);
            resolver(p);
        }

        function avance() {
            if (!opciones.alAvance) return;
            var p = promediar(lecturas, maxP);
            opciones.alAvance({
                transcurrido: (Date.now() - inicio) / 1000,
                total: segundos,
                lecturas: lecturas.length,
                parcial: p,
                ultima: lecturas[lecturas.length - 1] || null
            });
        }

        if (!('geolocation' in navigator)) {
            setTimeout(function () { rechazar({ codigo: 'SIN_GPS' }); }, 0);
            return { promesa: promesa, cancelar: function () {}, terminarYa: function () {} };
        }
        id = navigator.geolocation.watchPosition(function (pos) {
            var c = pos.coords;
            lecturas.push({
                lat: c.latitude, lng: c.longitude, precision: c.accuracy,
                t: pos.timestamp || Date.now(), velocidad: c.speed
            });
            avance();
        }, function (err) {
            if (err && err.code === 1) { // permiso negado
                terminado = true;
                if (id !== null) navigator.geolocation.clearWatch(id);
                clearInterval(reloj); clearTimeout(fin);
                rechazar({ codigo: 'SIN_PERMISO' });
            }
            // Tiempo agotado o posición no disponible: se sigue esperando hasta el final.
        }, { enableHighAccuracy: true, maximumAge: 0, timeout: segundos * 1000 });
        reloj = setInterval(avance, 500);
        fin = setTimeout(function () { cerrar(false); }, segundos * 1000);

        return {
            promesa: promesa,
            cancelar: function () { cerrar(true); },
            terminarYa: function () { cerrar(false); }
        };
    }

    /* Wake Lock: la pantalla no se apaga durante la captura. Falla en silencio si no hay soporte. */
    var candado = null;
    function mantenerPantalla(si) {
        try {
            if (si && 'wakeLock' in navigator && !candado) {
                return navigator.wakeLock.request('screen').then(function (c) {
                    candado = c;
                    c.addEventListener('release', function () { candado = null; });
                    return true;
                }).catch(function () { return false; });
            }
            // Con una jornada abierta la pantalla sigue encendida (la libera jornada.js al cerrar).
            if (!si && window.CF_PANTALLA_JORNADA) return Promise.resolve(true);
            if (!si && candado) {
                var c = candado; candado = null;
                return c.release().catch(function () {});
            }
        } catch (e) { /* sin soporte */ }
        return Promise.resolve(false);
    }

    /*
     * Foto comprimida en el equipo: lado mayor ≤ 1600 px y WebP (o JPEG si el navegador no
     * codifica WebP) bajando la calidad hasta quedar ≤ objetivo (300 KB). Devuelve {blob, ancho, alto, tipo}.
     */
    function comprimirFoto(archivo, objetivoKb) {
        var objetivo = (objetivoKb || 300) * 1024;
        var cargar = window.createImageBitmap
            ? createImageBitmap(archivo).catch(function () { return cargarImg(archivo); })
            : cargarImg(archivo);
        return cargar.then(function (img) {
            var lado = 1600;
            var w = img.width, h = img.height, k = Math.min(1, lado / Math.max(w, h));
            var cv = document.createElement('canvas');
            cv.width = Math.round(w * k); cv.height = Math.round(h * k);
            cv.getContext('2d').drawImage(img, 0, 0, cv.width, cv.height);
            if (img.close) img.close();
            var intentos = [0.82, 0.72, 0.62, 0.5, 0.4, 0.3];
            function probar(i, escala) {
                return new Promise(function (ok) { cv.toBlob(ok, 'image/webp', intentos[i]); }).then(function (b) {
                    if (!b) return null;
                    if (b.size <= objetivo || (i === intentos.length - 1 && escala < 0.5)) {
                        return { blob: b, ancho: cv.width, alto: cv.height, tipo: b.type };
                    }
                    if (i === intentos.length - 1) {
                        // Ni con la calidad más baja: se reduce el tamaño y se reintenta.
                        var c2 = document.createElement('canvas');
                        c2.width = Math.round(cv.width * 0.7); c2.height = Math.round(cv.height * 0.7);
                        c2.getContext('2d').drawImage(cv, 0, 0, c2.width, c2.height);
                        cv = c2;
                        return probar(0, escala * 0.7);
                    }
                    return probar(i + 1, escala);
                });
            }
            return probar(0, 1);
        });
    }
    function cargarImg(archivo) {
        return new Promise(function (ok, mal) {
            var url = URL.createObjectURL(archivo), img = new Image();
            img.onload = function () { URL.revokeObjectURL(url); ok(img); };
            img.onerror = function () { URL.revokeObjectURL(url); mal(new Error('imagen')); };
            img.src = url;
        });
    }

    /* Zonas conocidas a menos de «limite» metros, de la más cercana a la más lejana. */
    function cercanas(punto, zonas, limite) {
        return (zonas || []).map(function (z) {
            return { zona: z, distancia: Math.round(distancia(punto, { lat: +z.lat, lng: +z.lng })) };
        }).filter(function (x) { return isFinite(x.distancia) && x.distancia < limite; })
            .sort(function (a, b) { return a.distancia - b.distancia; });
    }

    window.CFCaptura = {
        distancia: distancia,
        promediar: promediar,
        indicios: indicios,
        tomarPosicion: tomarPosicion,
        mantenerPantalla: mantenerPantalla,
        comprimirFoto: comprimirFoto,
        cercanas: cercanas
    };
})();
