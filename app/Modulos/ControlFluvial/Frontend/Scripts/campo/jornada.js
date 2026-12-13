/*
 * Control Fluvial · App de campo · La jornada en el agua (Fase 2). Sin DOM: la UI (app.js) escucha
 * el evento «cf-jornada» y llama a estas funciones.
 *
 *   JORNADA (abrir → cerrar) → VIAJES (cabecera → cabecera) → PARADAS (geocerca o manual) → conteos
 *
 * - Local primero: todo se escribe en IndexedDB (CFAlmacen) y luego se encola (CFCola). Si el teléfono
 *   se apaga, al abrir la app la jornada sigue tal cual (paradas, conteos, motor de geocercas).
 * - GPS solo con la jornada abierta. Cada lectura va al motor (CFGeocerca); al rastro se guarda un punto
 *   cada gps_movimiento_s navegando / gps_detenido_s quieto, o cada rastro_distancia_m metros.
 * - Parada: el motor la propone → tarjeta + vibración; la tripulación confirma o «no era parada». Sin
 *   respuesta en confirmacion_min queda SIN_CONFIRMAR (va a la bandeja del supervisor) y se puede contar igual.
 * - Conteos: borrador mientras la lancha está en la parada; al zarpar se suben como movimientos (CONTEO).
 *   Cambiar un conteo ya subido genera un AJUSTE con motivo (el pasado no se edita).
 * - El viaje 1 empieza al abrir; «Fin del viaje» lo cierra y el siguiente arranca solo al volver a navegar.
 * Expone window.CFJornada.
 */
(function () {
    'use strict';

    var A = window.CFAlmacen, C = window.CFCola, G = window.CFGeocerca, K = window.CFCaptura;
    var TIPOS = ['SUBE', 'BAJA'];
    var CATEGORIAS = ['PERSONAS', 'SEMOVIENTES', 'MOTOS', 'BULTOS_REMESA', 'BULTOS_AGRICOLA', 'BULTOS_CONSTRUCCION'];

    var ctx = { parametros: function () { return {}; }, zonas: function () { return []; } };
    var S = { jornada: null, viajes: [], paradas: [], novedades: [], motor: null, watch: null, tick: null, flush: null,
        ultimaPos: null, ultimoRastro: null, lecturas: [], gpsError: null };

    function par(k, d) { var p = ctx.parametros() || {}; return p[k] != null ? +p[k] : d; }
    function iso(t) { return new Date(t == null ? Date.now() : t).toISOString(); }
    function fechaLocal(d) { d = d || new Date(); return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
    function emitir(tipo, extra) {
        try { window.dispatchEvent(new CustomEvent('cf-jornada', { detail: Object.assign({ tipo: tipo }, extra || {}) })); } catch (e) { /* nada */ }
    }
    function vibrar(p) { try { if (navigator.vibrate) navigator.vibrate(p); } catch (e) { /* nada */ } }
    function vacio() { return { SUBE: {}, BAJA: {} }; }
    function guardar(almacen, obj) { return A.poner(almacen, obj).catch(function () { emitir('error-guardar'); }); }
    function guardarJornada() {
        if (!S.jornada) return Promise.resolve();
        if (S.motor) S.jornada.motor = S.motor.estado();
        return guardar('jornadas', S.jornada);
    }
    function viajeActual() { return S.jornada && S.jornada.viaje ? S.viajes.filter(function (v) { return v.uuid === S.jornada.viaje; })[0] || null : null; }
    function paradaAbierta() {
        return S.paradas.filter(function (p) { return !p.zarpe && p.estado !== 'DESCARTADA'; }).sort(function (a, b) { return b.creada - a.creada; })[0] || null;
    }
    function paradaDe(uuid) { return S.paradas.filter(function (p) { return p.uuid === uuid; })[0] || null; }

    /* ── zonas del motor (activas + capturadas en este celular) ── */
    function zonaPorId(id) { return (ctx.zonas() || []).filter(function (z) { return z.id === id; })[0] || null; }
    function refZona(z) {
        if (!z) return { zona_id: null, zona_uuid: null };
        if (typeof z.id === 'number') return { zona_id: z.id, zona_uuid: null };
        return { zona_id: null, zona_uuid: z.uuid || null }; // capturada en el celular, aún sin id del servidor
    }
    function refrescarZonas() { if (S.motor) { S.motor.zonas(ctx.zonas()); S.motor.parametros(ctx.parametros()); } }

    /* ── eventos a la cola ── */
    function encolar(entidad, accion, payload) { return C.encolar({ entidad: entidad, accion: accion, payload: payload }); }
    function encolarFoto(foto, entidad, entidadUuid, tipo) {
        if (!foto || !foto.blob) return Promise.resolve(null);
        var id = A.uuid();
        return A.poner('archivos', { uuid: id, blob: foto.blob, tipo: foto.tipo, ancho: foto.ancho, alto: foto.alto, creado: Date.now() }).then(function () {
            return C.encolar({ entidad: 'archivo', accion: 'subir', orden: 1, payload: { archivo_uuid: id, entidad: entidadUuid ? entidad : null, entidad_uuid: entidadUuid, tipo: tipo } });
        }).then(function () { return id; });
    }

    /* ── totales ── */
    function sumar(paradas) {
        var t = { SUBE: {}, BAJA: {}, paradas: 0, sinConfirmar: 0, propuestas: 0 };
        CATEGORIAS.forEach(function (c) { t.SUBE[c] = 0; t.BAJA[c] = 0; });
        paradas.forEach(function (p) {
            if (p.estado === 'DESCARTADA') return;
            t.paradas++;
            if (p.estado === 'SIN_CONFIRMAR') t.sinConfirmar++;
            if (p.estado === 'PROPUESTA') t.propuestas++;
            TIPOS.forEach(function (tp) { CATEGORIAS.forEach(function (c) { t[tp][c] += (p.conteo[tp][c] || 0); }); });
        });
        return t;
    }
    function totales() {
        if (!S.jornada) return null;
        var v = viajeActual();
        var tj = sumar(S.paradas);
        tj.viajes = S.viajes.length;
        tj.km = Math.round((S.jornada.km || 0) / 100) / 10;
        tj.horas = Math.round(((S.jornada.cerrada ? new Date(S.jornada.cerrada) : Date.now()) - new Date(S.jornada.abierta)) / 360000) / 10;
        var tv = v ? sumar(S.paradas.filter(function (p) { return p.viaje === v.uuid; })) : null;
        if (tv) {
            tv.km = Math.round((v.km || 0) / 100) / 10; tv.aBordo = Math.max(0, tv.SUBE.PERSONAS - tv.BAJA.PERSONAS); tv.numero = v.numero;
            tv.bordo = {};
            CATEGORIAS.forEach(function (c) { tv.bordo[c] = Math.max(0, tv.SUBE[c] - tv.BAJA[c]); });
        }
        return { jornada: tj, viaje: tv };
    }

    /* Próxima zona de la ruta (después de la última parada del viaje) y distancia en línea recta. */
    function proxima() {
        var j = S.jornada, v = viajeActual();
        if (!j || !j.ruta || !j.ruta.zonas || !j.ruta.zonas.length) return null;
        var hechas = {};
        S.paradas.forEach(function (p) { if (v && p.viaje === v.uuid && p.estado !== 'DESCARTADA' && p.zona_id) hechas[p.zona_id] = 1; });
        var orden = j.ruta.zonas.slice().sort(function (a, b) { return a.orden - b.orden; });
        // La que falta y donde no estás ahora (si estás dentro de una, esa no es «la próxima»).
        var aqui = function (zid) {
            var zz = zonaPorId(zid);
            return zz && S.ultimaPos && G.distancia(S.ultimaPos.lat, S.ultimaPos.lng, +zz.lat, +zz.lng) <= (+zz.radio || par('radio_defecto_m', 300));
        };
        var sig = orden.filter(function (z) { return !hechas[z.zona_id] && !aqui(z.zona_id); })[0];
        var z = sig ? zonaPorId(sig.zona_id) : null;
        if (!z) return null;
        var d = S.ultimaPos ? G.distancia(S.ultimaPos.lat, S.ultimaPos.lng, +z.lat, +z.lng) : null;
        return { zona: z, distancia: d, obligatoria: !!sig.obligatoria, hora: sig.hora };
    }

    /* ── viajes ── */
    function iniciarViaje(auto) {
        if (!S.jornada) return null;
        var n = S.viajes.length + 1;
        var v = { uuid: A.uuid(), jornada: S.jornada.uuid, numero: n, inicio: iso(), fin: null, estado: 'EN_CURSO', km: 0, auto: !!auto };
        S.viajes.push(v);
        S.jornada.viaje = v.uuid;
        guardar('viajes', v);
        guardarJornada();
        encolar('viaje', 'iniciar', { uuid: v.uuid, jornada_uuid: S.jornada.uuid, numero: n, ruta_id: S.jornada.ruta_id, inicio: v.inicio });
        emitir('viaje', { viaje: v, auto: !!auto });
        return v;
    }
    function finViaje() {
        var v = viajeActual();
        if (!v) return Promise.resolve(null);
        var ab = paradaAbierta();
        var antes = ab ? zarpar(ab.uuid) : Promise.resolve();
        return antes.then(function () {
            v.fin = iso(); v.estado = 'CERRADO';
            S.jornada.viaje = null;
            guardar('viajes', v);
            guardarJornada();
            encolar('viaje', 'cerrar', { uuid: v.uuid, fin: v.fin, km: Math.round((v.km || 0) / 10) / 100 });
            emitir('viaje-fin', { viaje: v });
            return v;
        });
    }

    /* ── paradas ── */
    function nuevaParada(o) {
        var v = viajeActual() || iniciarViaje(true);
        var p = {
            uuid: A.uuid(), jornada: S.jornada.uuid, viaje: v.uuid, zona_id: o.ref.zona_id, zona_uuid: o.ref.zona_uuid,
            zonaNombre: o.nombre || 'Sitio sin zona', zonaTipo: o.tipo || null,
            llegada: iso(o.llegada), zarpe: null, lat: o.lat, lng: o.lng, precision: o.precision, radio: o.radio,
            origen: o.origen, estado: o.estado, creada: Date.now(), enviada: false,
            conteo: vacio(), comprometido: vacio(), commits: 0, sospechoso: !!o.sospechoso, indicios: o.indicios || [],
            nombreSitio: o.nombreSitio || null
        };
        S.paradas.push(p);
        if (S.motor && isFinite(+p.lat)) {
            var z = o.zona;
            S.motor.abrirParada({ zonaId: z ? z.id : null, lat: z ? +z.lat : +p.lat, lng: z ? +z.lng : +p.lng, radio: p.radio || par('radio_defecto_m', 300) });
        }
        guardar('paradas', p);
        guardarJornada();
        return p;
    }
    function registrar(p) {
        p.enviada = true;
        guardar('paradas', p);
        return encolar('parada', 'registrar', {
            uuid: p.uuid, viaje_uuid: p.viaje, zona_id: p.zona_id, zona_uuid: p.zona_uuid, llegada: p.llegada, zarpe: p.zarpe,
            lat: p.lat, lng: p.lng, precision: p.precision != null ? Math.round(p.precision) : null, radio: p.radio,
            origen: p.origen, estado: p.estado === 'PROPUESTA' ? 'SIN_CONFIRMAR' : p.estado,
            sospechoso: p.sospechoso, indicios: p.indicios, nombre_sitio: p.nombreSitio
        });
    }
    function proponer(ev) {
        var z = ev.zona;
        var ind = K && K.indicios ? K.indicios(S.lecturas.slice(-12)) : [];
        var p = nuevaParada({
            ref: refZona(z), zona: z, nombre: z.local || z.nombre, tipo: z.tipo, llegada: ev.llegada, lat: ev.lat, lng: ev.lng,
            precision: ev.precision, radio: ev.radio, origen: 'GPS', estado: 'PROPUESTA', sospechoso: ind.length > 0, indicios: ind
        });
        vibrar([250, 120, 250]);
        emitir('propuesta', { parada: p, otras: ev.otras || [] });
    }
    /* Parada a mano: zona elegida (o null = sitio sin zona) en la posición actual. */
    function paradaManual(zona, nombreSitio) {
        if (!S.jornada) return Promise.resolve(null);
        var ab = paradaAbierta();
        return (ab ? zarpar(ab.uuid) : Promise.resolve()).then(function () {
            var pos = S.ultimaPos || {};
            var p = nuevaParada({
                ref: refZona(zona), zona: zona, nombre: zona ? (zona.local || zona.nombre) : (nombreSitio || 'Sitio sin zona'), tipo: zona ? zona.tipo : null,
                llegada: Date.now(), lat: pos.lat != null ? pos.lat : (zona ? +zona.lat : null), lng: pos.lng != null ? pos.lng : (zona ? +zona.lng : null),
                precision: pos.precision, radio: zona ? zona.radio : null, origen: 'MANUAL', estado: 'CONFIRMADA', nombreSitio: zona ? null : nombreSitio
            });
            registrar(p);
            emitir('parada', { parada: p });
            return p;
        });
    }
    function confirmar(uuid) {
        var p = paradaDe(uuid);
        if (!p || p.estado === 'CONFIRMADA') return;
        var antes = p.estado;
        p.estado = 'CONFIRMADA';
        if (!p.enviada) registrar(p);
        else if (antes === 'SIN_CONFIRMAR') encolar('parada', 'confirmar', { uuid: p.uuid });
        guardar('paradas', p);
        emitir('parada', { parada: p });
    }
    function descartar(uuid) {
        var p = paradaDe(uuid);
        if (!p || p.estado === 'DESCARTADA') return false;
        var hay = TIPOS.some(function (t) { return Object.keys(p.conteo[t]).some(function (c) { return p.conteo[t][c]; }); });
        if (hay || p.commits) return false; // con conteos ya no es «no era parada»
        var antes = p.estado;
        p.estado = 'DESCARTADA';
        p.zarpe = p.zarpe || iso();
        if (S.motor && !p.zarpe_motor) {
            S.motor.cerrarParada(Date.now());
            if (p.zona_id != null || p.zona_uuid) S.motor.descartar(p.zona_id != null ? p.zona_id : 'l-' + p.zona_uuid);
        }
        if (!p.enviada) registrar(p);
        else if (antes !== 'DESCARTADA') encolar('parada', 'descartar', { uuid: p.uuid });
        guardar('paradas', p);
        guardarJornada();
        emitir('parada', { parada: p });
        return true;
    }
    /* Sin respuesta en «confirmacion_min» → SIN_CONFIRMAR (bandeja del supervisor). */
    function vencerPropuestas() {
        var lim = par('confirmacion_min', 2) * 60000;
        S.paradas.forEach(function (p) {
            if (p.estado === 'PROPUESTA' && Date.now() - p.creada >= lim) {
                p.estado = 'SIN_CONFIRMAR';
                registrar(p);
                emitir('parada', { parada: p, vencida: true });
            }
        });
    }

    /* Sube como movimientos lo que cambió desde la última vez. motivo → AJUSTE. */
    function comprometer(p, motivo) {
        var envios = [];
        TIPOS.forEach(function (t) {
            CATEGORIAS.forEach(function (c) {
                var d = (p.conteo[t][c] || 0) - (p.comprometido[t][c] || 0);
                if (!d) return;
                var ajuste = !!motivo || p.commits > 0 || d < 0;
                envios.push(encolar('movimiento', 'crear', {
                    uuid: A.uuid(), parada_uuid: p.uuid, tipo: t, categoria: c, cantidad: d,
                    origen: ajuste ? 'AJUSTE' : 'CONTEO', motivo: ajuste ? (motivo || 'Corrección en campo') : null, hora: iso()
                }));
                p.comprometido[t][c] = p.conteo[t][c] || 0;
            });
        });
        if (envios.length) p.commits = (p.commits || 0) + 1;
        guardar('paradas', p);
        return Promise.all(envios);
    }
    function zarpar(uuid, t) {
        var p = paradaDe(uuid);
        if (!p || p.zarpe) return Promise.resolve(p);
        p.zarpe = iso(t);
        if (S.motor && S.motor.hayParada()) S.motor.cerrarParada(t || Date.now());
        if (p.estado === 'PROPUESTA') p.estado = 'SIN_CONFIRMAR';
        var paso = p.enviada ? encolar('parada', 'zarpe', { uuid: p.uuid, zarpe: p.zarpe }) : registrar(p);
        return paso.then(function () { return comprometer(p, null); }).then(function () {
            guardarJornada();
            emitir('zarpe', { parada: p });
            return p;
        });
    }
    var tConteo = null;
    /*
     * Coherencia a bordo: dentro de un viaje no puede bajar más de lo que ha subido.
     * Se recorren las paradas del viaje en orden de llegada y lo que va a bordo de cada
     * categoría nunca puede quedar negativo (tampoco al restar lo que subió en una parada
     * anterior si después ya bajó). Devuelve null si está bien, o {cat, disponible} si no.
     */
    function bordoValido(viajeUuid, cat) {
        var ps = S.paradas.filter(function (x) { return x.viaje === viajeUuid && x.estado !== 'DESCARTADA'; })
            .sort(function (a, b) { return (a.llegada < b.llegada ? -1 : a.llegada > b.llegada ? 1 : a.creada - b.creada); });
        var abordo = 0;
        for (var i = 0; i < ps.length; i++) {
            abordo += (ps[i].conteo.SUBE[cat] || 0) - (ps[i].conteo.BAJA[cat] || 0);
            if (abordo < 0) return { parada: ps[i].uuid, faltan: -abordo };
        }
        return null;
    }
    /* Lo que puede bajar en esta parada (lo que iba a bordo al llegar + lo que subió aquí). */
    function disponibleBajar(uuid, cat) {
        var p = paradaDe(uuid);
        if (!p) return 0;
        var actual = p.conteo.BAJA[cat] || 0, n = actual;
        // Sube de a uno hasta que deje de ser válido (los conteos son pequeños)
        p.conteo.BAJA[cat] = actual;
        var tope = actual;
        for (var k = actual + 1; k <= actual + 5000; k++) {
            p.conteo.BAJA[cat] = k;
            if (bordoValido(p.viaje, cat)) break;
            tope = k;
        }
        p.conteo.BAJA[cat] = n;
        return tope;
    }
    var ultimoBloqueo = null;
    function contar(uuid, tipo, cat, delta) {
        var p = paradaDe(uuid);
        if (!p || TIPOS.indexOf(tipo) < 0 || CATEGORIAS.indexOf(cat) < 0) return null;
        var antes = p.conteo[tipo][cat] || 0;
        var n = Math.max(0, antes + delta);
        p.conteo[tipo][cat] = n;
        if (n !== antes && bordoValido(p.viaje, cat)) {
            // Ajusta al máximo posible en vez de rechazar del todo (p. ej. +10 cuando solo quedan 3)
            p.conteo[tipo][cat] = antes;
            if (tipo === 'BAJA' && delta > 0) {
                var tope = disponibleBajar(uuid, cat);
                ultimoBloqueo = { tipo: tipo, cat: cat, disponible: tope, motivo: 'bajar' };
                if (tope > antes) { p.conteo[tipo][cat] = tope; n = tope; }
                else return false;
            } else {
                ultimoBloqueo = { tipo: tipo, cat: cat, motivo: 'subir' };
                return false;
            }
        } else {
            ultimoBloqueo = null;
        }
        clearTimeout(tConteo);
        tConteo = setTimeout(function () { guardar('paradas', p); }, 250);
        emitir('conteo', { parada: p });
        return n;
    }
    function fijar(uuid, tipo, cat, valor) {
        var p = paradaDe(uuid);
        if (!p) return null;
        var antes = p.conteo[tipo][cat] || 0;
        p.conteo[tipo][cat] = Math.max(0, Math.round(+valor || 0));
        if (bordoValido(p.viaje, cat)) { p.conteo[tipo][cat] = antes; return false; }
        guardar('paradas', p);
        emitir('conteo', { parada: p });
        return p.conteo[tipo][cat];
    }
    /* Corrección de una parada ya zarpada: lo que cambió va como AJUSTE con motivo. */
    function guardarAjuste(uuid, motivo) {
        var p = paradaDe(uuid);
        if (!p || !motivo) return Promise.resolve(false);
        return comprometer(p, motivo).then(function () { emitir('parada', { parada: p }); return true; });
    }
    /* Deshace lo no subido de una parada zarpada (el usuario abrió la corrección y canceló). */
    function revertir(uuid) {
        var p = paradaDe(uuid);
        if (!p) return;
        p.conteo = JSON.parse(JSON.stringify(p.comprometido));
        guardar('paradas', p);
        emitir('conteo', { parada: p });
    }

    /* ── novedades ── */
    function novedad(o) {
        if (!S.jornada) return Promise.resolve(null);
        var pos = S.ultimaPos || {}, v = viajeActual(), ab = paradaAbierta();
        var n = { uuid: A.uuid(), jornada: S.jornada.uuid, viaje: v ? v.uuid : null, parada: ab ? ab.uuid : null, tipo: o.tipo, gravedad: o.gravedad || 'MEDIA',
            descripcion: o.descripcion || null, lat: pos.lat != null ? pos.lat : null, lng: pos.lng != null ? pos.lng : null, hora: iso(), foto: !!(o.foto && o.foto.blob) };
        S.novedades.push(n);
        var fotoUuid = n.foto ? A.uuid() : null;
        return guardar('novedades', n).then(function () {
            return encolar('novedad', 'crear', { uuid: n.uuid, jornada_uuid: n.jornada, viaje_uuid: n.viaje, parada_uuid: n.parada, tipo: n.tipo,
                gravedad: n.gravedad, descripcion: n.descripcion, lat: n.lat, lng: n.lng, hora: n.hora, foto_uuid: fotoUuid });
        }).then(function () {
            if (!fotoUuid) return null;
            return A.poner('archivos', { uuid: fotoUuid, blob: o.foto.blob, tipo: o.foto.tipo, creado: Date.now() }).then(function () {
                return C.encolar({ entidad: 'archivo', accion: 'subir', orden: 1, payload: { archivo_uuid: fotoUuid, entidad: 'novedad', entidad_uuid: n.uuid, tipo: 'foto' } });
            });
        }).then(function () { emitir('novedad', { novedad: n }); return n; });
    }

    /* ── GPS y rastro ── */
    function alPosicion(pos) {
        if (!S.jornada) return;
        var c = pos.coords;
        var p = { lat: c.latitude, lng: c.longitude, precision: c.accuracy, velocidad: (c.speed != null && isFinite(c.speed)) ? c.speed : null,
            rumbo: (c.heading != null && isFinite(c.heading)) ? c.heading : null, t: pos.timestamp || Date.now() };
        S.gpsError = null;
        S.ultimaPos = p;
        S.lecturas.push({ lat: p.lat, lng: p.lng, precision: p.precision, t: p.t });
        if (S.lecturas.length > 30) S.lecturas.shift();
        rastro(p);
        var evs = S.motor ? S.motor.posicion(p) : [];
        evs.forEach(function (ev) {
            if (ev.tipo === 'proponer') proponer(ev);
            else if (ev.tipo === 'zarpe') { var ab = paradaAbierta(); if (ab) { ab.zarpe_motor = true; zarpar(ab.uuid, ev.t); } }
            else if (ev.tipo === 'movimiento' && !S.jornada.viaje) iniciarViaje(true);
            else if (ev.tipo === 'quieto-fuera') emitir('quieto-fuera', ev);
        });
        if (evs.length) guardarJornada();
        emitir('gps', { pos: p });
    }
    function rastro(p) {
        if (p.precision > par('precision_max_m', 100)) return;
        var u = S.ultimoRastro;
        var movil = p.velocidad != null ? p.velocidad * G.NUDO >= par('velocidad_parada_nudos', 3) : false;
        var cada = (movil ? par('gps_movimiento_s', 60) : par('gps_detenido_s', 300)) * 1000;
        var d = u ? G.distancia(u.lat, u.lng, p.lat, p.lng) : Infinity;
        if (u && p.t - u.t < cada && d < par('rastro_distancia_m', 150)) return;
        // Distancia recorrida: solo entre puntos buenos y a velocidad posible (< 90 km/h)
        if (u && p.precision <= 50 && u.precision <= 50 && d / Math.max(1, (p.t - u.t) / 1000) < 25) {
            S.jornada.km = (S.jornada.km || 0) + d;
            var v = viajeActual();
            if (v) { v.km = (v.km || 0) + d; guardar('viajes', v); }
        }
        S.ultimoRastro = p;
        S.jornada.ultimaPos = p;
        var v2 = viajeActual();
        guardar('rastro', { jornada: S.jornada.uuid, viaje: v2 ? v2.uuid : null,
            p: [Math.round(p.lat * 1e7) / 1e7, Math.round(p.lng * 1e7) / 1e7, Math.round(p.precision), p.velocidad != null ? Math.round(p.velocidad * 100) / 100 : null, p.rumbo != null ? Math.round(p.rumbo) : null, p.t] });
        guardarJornada();
        emitir('rastro', { pos: p });
    }
    /* Pasa los puntos guardados a la cola (lotes de ≤ 500 por viaje). */
    function subirRastro() {
        if (!S.jornada) return Promise.resolve();
        var j = S.jornada.uuid;
        return A.todos('rastro', 'jornada', j).then(function (pts) {
            if (!pts.length) return;
            var porViaje = {};
            pts.forEach(function (x) { (porViaje[x.viaje || ''] = porViaje[x.viaje || ''] || []).push(x); });
            var tareas = [];
            Object.keys(porViaje).forEach(function (v) {
                var l = porViaje[v];
                for (var i = 0; i < l.length; i += 500) {
                    var lote = l.slice(i, i + 500);
                    tareas.push(encolar('rastro', 'lote', { jornada_uuid: j, viaje_uuid: v || null, puntos: lote.map(function (x) { return x.p; }) })
                        .then(function () { return Promise.all(lote.map(function (x) { return A.borrar('rastro', x.id); })); }));
                }
            });
            return Promise.all(tareas);
        }).catch(function () { /* se reintenta en el siguiente ciclo */ });
    }
    function iniciarGPS() {
        if (S.watch !== null || !('geolocation' in navigator)) { if (!('geolocation' in navigator)) emitir('gps-error', { codigo: 'SIN_GPS' }); return; }
        S.watch = navigator.geolocation.watchPosition(alPosicion, function (err) {
            S.gpsError = err && err.code === 1 ? 'SIN_PERMISO' : 'SIN_SENAL';
            emitir('gps-error', { codigo: S.gpsError });
        }, { enableHighAccuracy: true, maximumAge: 10000, timeout: 60000 });
        clearInterval(S.tick);
        S.tick = setInterval(function () { vencerPropuestas(); emitir('tick'); }, 5000);
        clearInterval(S.flush);
        S.flush = setInterval(subirRastro, 5 * 60000);
        pantalla(true);
    }
    function detenerGPS() {
        if (S.watch !== null && navigator.geolocation) navigator.geolocation.clearWatch(S.watch);
        S.watch = null;
        clearInterval(S.tick); clearInterval(S.flush);
        pantalla(false);
    }
    function pantalla(si) {
        var quiere = si && par('pantalla_jornada', 1) === 1;
        window.CF_PANTALLA_JORNADA = quiere;
        if (K && K.mantenerPantalla) K.mantenerPantalla(quiere);
    }
    document.addEventListener('visibilitychange', function () {
        // El navegador suelta la pantalla al ocultarse: se pide de nuevo al volver.
        if (document.visibilityState === 'visible' && S.jornada && S.jornada.estado === 'ABIERTA') pantalla(true);
    });

    /* ── jornada ── */
    function abrir(d) {
        if (S.jornada) return Promise.resolve(S.jornada);
        var j = {
            uuid: A.uuid(), fecha: fechaLocal(), lancha: d.lancha, lanchaNombre: d.lanchaNombre || d.lancha,
            ruta_id: d.ruta ? d.ruta.id : null, ruta: d.ruta || null, tripulacion: d.tripulacion || [],
            abierta: iso(), cerrada: null, horometro_ini: d.horometro, sin_foto_ini: d.sinFoto || null, foto_ini: !!(d.foto && d.foto.blob),
            estado: 'ABIERTA', km: 0, viaje: null, motor: null, usuario: d.usuario || null
        };
        S.jornada = j; S.viajes = []; S.paradas = []; S.novedades = []; S.ultimoRastro = null;
        S.motor = G.crear({ parametros: ctx.parametros() });
        refrescarZonas();
        var fotoUuid = j.foto_ini ? A.uuid() : null;
        return guardarJornada().then(function () {
            return encolar('jornada', 'abrir', {
                uuid: j.uuid, fecha: j.fecha, lancha: j.lancha, ruta_id: j.ruta_id, tripulacion: j.tripulacion, abierta: j.abierta,
                horometro_ini: j.horometro_ini, sin_foto: j.sin_foto_ini, foto_uuid: fotoUuid
            });
        }).then(function () {
            if (fotoUuid) {
                return A.poner('archivos', { uuid: fotoUuid, blob: d.foto.blob, tipo: d.foto.tipo, creado: Date.now() }).then(function () {
                    return C.encolar({ entidad: 'archivo', accion: 'subir', orden: 1, payload: { archivo_uuid: fotoUuid, entidad: 'jornada', entidad_uuid: j.uuid, tipo: 'horometro-ini' } });
                });
            }
        }).then(function () {
            iniciarViaje(false);
            iniciarGPS();
            C.vaciar(true);
            emitir('abierta', { jornada: j });
            return j;
        });
    }
    function cerrar(d) {
        if (!S.jornada) return Promise.resolve(null);
        var j = S.jornada;
        var ab = paradaAbierta();
        return (ab ? zarpar(ab.uuid) : Promise.resolve()).then(function () {
            return S.paradas.filter(function (p) { return p.estado === 'PROPUESTA'; }).reduce(function (pr, p) {
                return pr.then(function () { p.estado = 'SIN_CONFIRMAR'; return registrar(p); });
            }, Promise.resolve());
        }).then(function () { return viajeActual() ? finViaje() : null; }).then(subirRastro).then(function () {
            var t = totales();
            j.estado = 'CERRADA'; j.cerrada = iso(); j.horometro_fin = d.horometro; j.sin_foto_fin = d.sinFoto || null; j.foto_fin = !!(d.foto && d.foto.blob);
            j.resumen = { viajes: t.jornada.viajes, paradas: t.jornada.paradas, sin_confirmar: t.jornada.sinConfirmar, km: t.jornada.km, horas: t.jornada.horas,
                suben: t.jornada.SUBE, bajan: t.jornada.BAJA, novedades: S.novedades.length };
            var fotoUuid = j.foto_fin ? A.uuid() : null;
            return guardarJornada().then(function () {
                return encolar('jornada', 'cerrar', { uuid: j.uuid, cerrada: j.cerrada, horometro_fin: j.horometro_fin, sin_foto: j.sin_foto_fin,
                    foto_uuid: fotoUuid, resumen: j.resumen, nota: d.nota || null });
            }).then(function () {
                if (fotoUuid) {
                    return A.poner('archivos', { uuid: fotoUuid, blob: d.foto.blob, tipo: d.foto.tipo, creado: Date.now() }).then(function () {
                        return C.encolar({ entidad: 'archivo', accion: 'subir', orden: 1, payload: { archivo_uuid: fotoUuid, entidad: 'jornada', entidad_uuid: j.uuid, tipo: 'horometro-fin' } });
                    });
                }
            });
        }).then(function () {
            detenerGPS();
            var cerrada = j;
            S.jornada = null; S.motor = null;
            C.vaciar(true);
            emitir('cerrada', { jornada: cerrada });
            return cerrada;
        });
    }

    /* Al abrir la app: si había una jornada abierta, sigue tal cual (criterio 4: reinicio). */
    function iniciar(o) {
        ctx = Object.assign(ctx, o || {});
        return A.todos('jornadas', 'estado', 'ABIERTA').then(function (lista) {
            if (!lista.length) return null;
            lista.sort(function (a, b) { return (b.abierta || '').localeCompare(a.abierta || ''); });
            var j = lista[0];
            return Promise.all([A.todos('viajes', 'jornada', j.uuid), A.todos('paradas', 'jornada', j.uuid), A.todos('novedades', 'jornada', j.uuid)]).then(function (r) {
                S.jornada = j;
                S.viajes = r[0].sort(function (a, b) { return a.numero - b.numero; });
                S.paradas = r[1];
                S.novedades = r[2];
                S.ultimaPos = j.ultimaPos || null;
                S.ultimoRastro = j.ultimaPos || null;
                S.motor = G.crear({ parametros: ctx.parametros() });
                refrescarZonas();
                if (j.motor) S.motor.restaurar(j.motor);
                vencerPropuestas();
                iniciarGPS();
                emitir('recuperada', { jornada: j });
                return j;
            });
        }).catch(function () { return null; });
    }
    /* Últimas jornadas de este celular (para «Mis jornadas»). */
    function historial(n) {
        return A.todos('jornadas').then(function (l) {
            return l.filter(function (j) { return j.estado !== 'ABIERTA'; }).sort(function (a, b) { return (b.abierta || '').localeCompare(a.abierta || ''); }).slice(0, n || 10);
        });
    }

    window.CFJornada = {
        CATEGORIAS: CATEGORIAS,
        iniciar: iniciar,
        configurar: function (o) { ctx = Object.assign(ctx, o || {}); refrescarZonas(); },
        refrescarZonas: refrescarZonas,
        actual: function () { return S.jornada; },
        viaje: viajeActual,
        viajes: function () { return S.viajes.slice(); },
        paradas: function (viajeUuid) { return S.paradas.filter(function (p) { return !viajeUuid || p.viaje === viajeUuid; }).sort(function (a, b) { return a.creada - b.creada; }); },
        parada: paradaDe,
        paradaAbierta: paradaAbierta,
        novedades: function () { return S.novedades.slice(); },
        totales: totales,
        proxima: proxima,
        posicion: function () { return S.ultimaPos; },
        gpsError: function () { return S.gpsError; },
        cercanas: function (max) { return S.motor && S.ultimaPos ? S.motor.cercanas(S.ultimaPos, max) : []; },
        rastroLocal: function () { return S.jornada ? A.todos('rastro', 'jornada', S.jornada.uuid) : Promise.resolve([]); },
        abrir: abrir, cerrar: cerrar,
        iniciarViaje: function () { return S.jornada && !S.jornada.viaje ? iniciarViaje(false) : viajeActual(); },
        finViaje: finViaje,
        paradaManual: paradaManual, confirmar: confirmar, descartar: descartar, zarpar: zarpar,
        contar: contar, fijar: fijar, guardarAjuste: guardarAjuste, revertir: revertir,
        bloqueo: function () { return ultimoBloqueo; },
        disponibleBajar: disponibleBajar,
        /* Lo que va a bordo del viaje actual por categoría (para avisar al terminar el viaje) */
        aBordo: function () { var t = totales(); return t && t.viaje ? t.viaje.bordo : null; },
        novedad: novedad, subirRastro: subirRastro, historial: historial,
        /* Pruebas: inyectar una posición como si viniera del GPS */
        _posicion: function (p) { alPosicion({ coords: { latitude: p.lat, longitude: p.lng, accuracy: p.precision || 10, speed: p.velocidad != null ? p.velocidad : null, heading: null }, timestamp: p.t || Date.now() }); }
    };
})();
