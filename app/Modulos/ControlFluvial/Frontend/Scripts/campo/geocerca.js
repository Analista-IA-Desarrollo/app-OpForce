/*
 * Control Fluvial · App de campo · Motor de geocercas (documento §6.3). Sin DOM ni red: solo cálculo.
 *
 * Cada posición del GPS pasa por posicion(p) y el motor devuelve eventos:
 *   {tipo:'proponer', zona, llegada, lat, lng, precision, radio, nudos}  entró a una zona, se quedó ≥ permanencia
 *                                                                     y va a menos de la velocidad máxima → parada
 *   {tipo:'zarpe', zona, t, lat, lng}         con una parada abierta, salió más allá de histéresis × radio
 *   {tipo:'quieto-fuera', lat, lng, desde}    quieto más de 5 min lejos de toda zona conocida (¿zona nueva?)
 *   {tipo:'movimiento', nudos}                navega (más de la velocidad máxima) — para iniciar el viaje solo
 * Reglas:
 *   - Lecturas con precisión peor que precision_max no disparan nada (sí van al rastro, eso lo decide jornada.js).
 *   - Zona con polígono: «dentro» si el punto está en el polígono o a menos del radio del centro.
 *   - Una parada por zona y viaje dentro de la ventana anti-duplicado (15 min después del zarpe).
 *   - «No era parada»: la zona se ignora hasta salir de ella.
 *   - Para zarpar hacen falta 2 lecturas seguidas fuera (o una muy lejos): el GPS salta en la orilla.
 * estado() / restaurar() permiten seguir igual tras cerrar la app o apagar el teléfono.
 * Expone CFGeocerca (navegador) y module.exports (pruebas con node).
 */
(function (raiz) {
    'use strict';

    var R = 6371008.8, NUDO = 1.943844;
    function rad(g) { return g * Math.PI / 180; }
    function distancia(lat1, lng1, lat2, lng2) {
        var dLat = rad(lat2 - lat1), dLng = rad(lng2 - lng1);
        var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
        return 2 * R * Math.asin(Math.min(1, Math.sqrt(h)));
    }
    /* Punto en polígono GeoJSON (anillo exterior; [lng, lat]). */
    function enPoligono(lat, lng, poligono) {
        if (!poligono) return false;
        var g = poligono.type === 'Feature' ? poligono.geometry : poligono;
        if (!g || !g.coordinates) return false;
        var anillos = g.type === 'MultiPolygon' ? g.coordinates.map(function (p) { return p[0]; }) : [g.coordinates[0]];
        return anillos.some(function (a) {
            var dentro = false;
            for (var i = 0, j = a.length - 1; i < a.length; j = i++) {
                var xi = a[i][0], yi = a[i][1], xj = a[j][0], yj = a[j][1];
                if (((yi > lat) !== (yj > lat)) && (lng < (xj - xi) * (lat - yi) / ((yj - yi) || 1e-12) + xi)) dentro = !dentro;
            }
            return dentro;
        });
    }

    var DEF = {
        permanencia_s: 30, velocidad_parada_nudos: 3, histeresis: 1.5, ventana_duplicado_min: 15,
        precision_max_m: 100, radio_defecto_m: 300, quieto_fuera_s: 300
    };

    function crear(opciones) {
        opciones = opciones || {};
        var P = Object.assign({}, DEF, opciones.parametros || {});
        var zonas = [];
        var st = {
            candidata: null,      // {id, desde}
            abierta: null,        // {zonaId, lat, lng, radio, fuera}
            ignorar: {},          // zonaId → true (descartadas hasta salir)
            recientes: [],        // [{zonaId, zarpe}]
            ventanaVel: [],       // [{lat, lng, t}] últimos ~60 s (velocidad estimada)
            quieto: null,         // {lat, lng, desde, avisado}
            movAvisado: 0
        };

        function velocidadNudos(p) {
            if (typeof p.velocidad === 'number' && p.velocidad >= 0 && isFinite(p.velocidad)) return p.velocidad * NUDO;
            // Sin velocidad del GPS: distancia en la ventana (≥ 15 s) menos el ruido de la precisión.
            var v = st.ventanaVel;
            if (v.length < 2) return null;
            var a = v[0], b = v[v.length - 1], dt = (b.t - a.t) / 1000;
            if (dt < 15) return null;
            var d = Math.max(0, distancia(a.lat, a.lng, b.lat, b.lng) - (a.precision + b.precision) / 2);
            return (d / dt) * NUDO;
        }

        function medir(z, p) {
            var d = distancia(p.lat, p.lng, +z.lat, +z.lng);
            var radio = +z.radio || P.radio_defecto_m;
            var dentro = d <= radio || enPoligono(p.lat, p.lng, z.poligono);
            return { zona: z, d: d, radio: radio, dentro: dentro, rel: d / radio };
        }

        function reciente(zonaId, t) {
            var ventana = P.ventana_duplicado_min * 60000;
            st.recientes = st.recientes.filter(function (r) { return t - r.zarpe < ventana; });
            return st.recientes.some(function (r) { return r.zonaId === zonaId; });
        }

        function posicion(p) {
            var ev = [];
            if (!p || !isFinite(p.lat) || !isFinite(p.lng)) return ev;
            var t = p.t || Date.now();
            var precision = isFinite(p.precision) ? p.precision : 9999;
            if (precision > P.precision_max_m) return ev; // no dispara (sí sirve para el rastro)

            st.ventanaVel.push({ lat: p.lat, lng: p.lng, t: t, precision: precision });
            st.ventanaVel = st.ventanaVel.filter(function (x) { return t - x.t <= 60000; });
            var nudos = velocidadNudos(p);
            var lento = nudos === null || nudos < P.velocidad_parada_nudos;

            var medidas = zonas.map(function (z) { return medir(z, p); });
            // Zonas descartadas: se vuelven a considerar al salir de ellas.
            medidas.forEach(function (m) {
                if (st.ignorar[m.zona.id] && m.d > P.histeresis * m.radio) delete st.ignorar[m.zona.id];
            });

            // 1. Con parada abierta: ¿zarpó?
            if (st.abierta) {
                var a = st.abierta;
                var dz = distancia(p.lat, p.lng, a.lat, a.lng);
                var zab = a.zonaId != null ? zonas.filter(function (z) { return z.id === a.zonaId; })[0] : null;
                var enPol = zab && zab.poligono ? enPoligono(p.lat, p.lng, zab.poligono) : false;
                var limite = P.histeresis * (a.radio || P.radio_defecto_m);
                if (dz > limite && !enPol) {
                    a.fuera = (a.fuera || 0) + 1;
                    if (a.fuera >= 2 || dz > 2 * limite) {
                        ev.push({ tipo: 'zarpe', zona: zab, zonaId: a.zonaId, t: t, lat: p.lat, lng: p.lng });
                        if (a.zonaId != null) st.recientes.push({ zonaId: a.zonaId, zarpe: t });
                        st.abierta = null;
                        st.candidata = null;
                    }
                } else {
                    a.fuera = 0;
                }
                st.quieto = null;
                return ev;
            }

            // 2. Sin parada abierta: zona candidata (la más «adentro» relativa a su radio)
            var dentro = medidas.filter(function (m) { return m.dentro && !st.ignorar[m.zona.id]; })
                .sort(function (x, y) { return x.rel - y.rel; });
            var mejor = dentro[0] || null;
            if (!mejor) {
                st.candidata = null;
            } else if (!st.candidata || st.candidata.id !== mejor.zona.id) {
                st.candidata = { id: mejor.zona.id, desde: t, lat: p.lat, lng: p.lng, precision: precision };
            }
            if (mejor && st.candidata && lento && t - st.candidata.desde >= P.permanencia_s * 1000 && !reciente(mejor.zona.id, t)) {
                ev.push({
                    tipo: 'proponer', zona: mejor.zona, llegada: st.candidata.desde, lat: p.lat, lng: p.lng,
                    precision: precision, radio: mejor.radio, distancia: Math.round(mejor.d), nudos: nudos,
                    otras: dentro.slice(1).map(function (m) { return m.zona; })
                });
                st.candidata = null;
                // No volver a proponerla mientras siga dentro (si la UI no abre la parada, p. ej. la descartan).
                st.ignorar[mejor.zona.id] = true;
            }

            // 3. Quieto lejos de toda zona (¿punto de embarque sin registrar?)
            var lejos = !medidas.some(function (m) { return m.d <= P.histeresis * m.radio; });
            if (lento && nudos !== null && lejos) {
                if (!st.quieto || distancia(p.lat, p.lng, st.quieto.lat, st.quieto.lng) > 150) st.quieto = { lat: p.lat, lng: p.lng, desde: t, avisado: false };
                else if (!st.quieto.avisado && t - st.quieto.desde >= P.quieto_fuera_s * 1000) {
                    st.quieto.avisado = true;
                    ev.push({ tipo: 'quieto-fuera', lat: st.quieto.lat, lng: st.quieto.lng, desde: st.quieto.desde });
                }
            } else if (!lento) {
                st.quieto = null;
            }

            // 4. Navegando
            if (nudos !== null && nudos >= P.velocidad_parada_nudos && t - st.movAvisado > 60000) {
                st.movAvisado = t;
                ev.push({ tipo: 'movimiento', nudos: nudos });
            }
            return ev;
        }

        return {
            zonas: function (lista) { zonas = (lista || []).filter(function (z) { return isFinite(+z.lat) && isFinite(+z.lng); }); },
            parametros: function (p) { P = Object.assign({}, DEF, p || {}); },
            posicion: posicion,
            /* La UI abrió una parada (aceptó la propuesta o la marcó a mano). */
            abrirParada: function (o) {
                st.abierta = { zonaId: o.zonaId != null ? o.zonaId : null, lat: +o.lat, lng: +o.lng, radio: +o.radio || P.radio_defecto_m, fuera: 0 };
                st.candidata = null;
                st.quieto = null;
            },
            /* Zarpe a mano (botón ZARPAR). */
            cerrarParada: function (t) {
                if (st.abierta && st.abierta.zonaId != null) st.recientes.push({ zonaId: st.abierta.zonaId, zarpe: t || Date.now() });
                st.abierta = null;
            },
            /* «No era parada»: no volver a proponer esta zona hasta salir de ella. */
            descartar: function (zonaId) { if (zonaId != null) st.ignorar[zonaId] = true; st.candidata = null; },
            hayParada: function () { return !!st.abierta; },
            /* Zonas ordenadas por distancia (para elegir a mano). */
            cercanas: function (p, max) {
                return zonas.map(function (z) { var m = medir(z, p); return { zona: z, distancia: Math.round(m.d), dentro: m.dentro }; })
                    .sort(function (a, b) { return a.distancia - b.distancia; }).slice(0, max || 8);
            },
            estado: function () { return JSON.parse(JSON.stringify(st)); },
            restaurar: function (e) { if (e && typeof e === 'object') st = Object.assign(st, e, { ventanaVel: [] }); }
        };
    }

    var API = { crear: crear, distancia: distancia, enPoligono: enPoligono, NUDO: NUDO };
    if (typeof module !== 'undefined' && module.exports) module.exports = API;
    else raiz.CFGeocerca = API;
})(typeof window !== 'undefined' ? window : this);
