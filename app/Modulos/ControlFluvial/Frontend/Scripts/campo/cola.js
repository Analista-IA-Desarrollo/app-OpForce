/*
 * Control Fluvial · App de campo · Cola de salida genérica.
 *
 * Cualquier dato del celular (zona registrada hoy; jornadas, paradas y movimientos en la Fase 2)
 * entra con CFCola.encolar({entidad, accion, payload}) y se sube con POST campo-fluvial/api/sync
 * en lotes. Reglas (documento §7 y §10–12):
 *  - Idempotencia por uuid del evento: reenviar el mismo lote no duplica nada en el servidor.
 *  - Reintentos con espera creciente (2 s, 4 s, 8 s… máx. 5 min, con variación aleatoria).
 *  - Se vacía al abrir la app, al volver la red («online»), al volver a la pantalla y a mano.
 *  - Cada evento lleva la hora del dispositivo y el desfase medido contra la hora del servidor
 *    (cada respuesta trae hora_servidor). Nunca se rechaza un dato por el reloj.
 *  - Los binarios (fotos) van aparte, uno por petición (POST api/archivo), después de su evento.
 *  - Sin red no hay modales: solo cambia el chip de estado (evento «cf-cola»).
 * Expone window.CFCola.
 */
(function () {
    'use strict';

    var A = window.CFAlmacen;
    var LOTE = 25;
    var ESPERA_MAX = 5 * 60 * 1000;
    var TIEMPO_PETICION = 25000;

    var base = '';
    var token = null;
    var desfase = 0;
    var enCurso = null;
    var temporizador = null;
    var manejadores = {};
    var alSesion = function () {};
    var estado = { pendientes: 0, rechazados: 0, red: navigator.onLine !== false, subiendo: false, ultimo: null };

    function avisar() {
        try { window.dispatchEvent(new CustomEvent('cf-cola', { detail: Object.assign({}, estado) })); } catch (e) { /* nada */ }
    }

    function recontar() {
        return Promise.all([
            A.contar('salida', 'estado', 'pendiente'),
            A.contar('salida', 'estado', 'rechazado')
        ]).then(function (r) {
            estado.pendientes = r[0] || 0;
            estado.rechazados = r[1] || 0;
            avisar();
            return estado;
        });
    }

    function ahoraServidor() { return Date.now() + desfase; }

    /* fetch con token, tiempo límite y medición del desfase de reloj. Rechaza con {red:true} sin red. */
    function pedir(ruta, opciones) {
        opciones = opciones || {};
        var cab = Object.assign({ 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, opciones.headers || {});
        if (token && opciones.token !== false) cab['Authorization'] = 'Bearer ' + token;
        var ctrl = window.AbortController ? new AbortController() : null;
        var t = ctrl ? setTimeout(function () { ctrl.abort(); }, opciones.tiempo || TIEMPO_PETICION) : null;
        var t0 = Date.now();
        return fetch(base + ruta, {
            method: opciones.method || 'GET',
            headers: cab,
            body: opciones.body,
            credentials: 'same-origin',
            cache: opciones.cache || 'no-store',
            signal: ctrl ? ctrl.signal : undefined
        }).then(function (res) {
            if (t) clearTimeout(t);
            var t1 = Date.now();
            estado.red = true;
            return res.text().then(function (texto) {
                var datos = null;
                try { datos = texto ? JSON.parse(texto) : null; } catch (e) { datos = null; }
                if (datos && typeof datos.hora_servidor === 'number') {
                    desfase = Math.round(datos.hora_servidor - (t0 + t1) / 2);
                    A.guardar('desfase', desfase);
                }
                if (datos && datos.expira) A.guardar('expira', datos.expira);
                if (res.status === 401 || (res.status === 403 && datos && datos.codigo)) {
                    var err401 = { sesion: true, status: res.status, codigo: (datos && datos.codigo) || 'SIN_SESION', mensaje: datos && datos.mensaje };
                    if (opciones.token !== false) alSesion(err401);
                    throw err401;
                }
                return { status: res.status, ok: res.ok, datos: datos, headers: res.headers };
            });
        }, function (e) {
            if (t) clearTimeout(t);
            estado.red = false;
            avisar();
            throw { red: true, error: String(e && e.message || e) };
        });
    }

    function espera(intentos) {
        var ms = Math.min(ESPERA_MAX, 2000 * Math.pow(2, Math.max(0, intentos - 1)));
        return Math.round(ms * (0.6 + Math.random() * 0.4));
    }

    function programar() {
        if (temporizador) clearTimeout(temporizador);
        temporizador = null;
        A.todos('salida', 'estado', 'pendiente').then(function (items) {
            if (!items.length) return;
            var prox = Math.min.apply(null, items.map(function (i) { return i.proximo || 0; }));
            var ms = Math.max(1000, prox - Date.now());
            temporizador = setTimeout(function () { C.vaciar(); }, Math.min(ms, ESPERA_MAX));
        });
    }

    function fallo(items, motivo) {
        var ahora = Date.now();
        return Promise.all(items.map(function (i) {
            i.intentos = (i.intentos || 0) + 1;
            i.proximo = ahora + espera(i.intentos);
            i.error = motivo;
            return A.poner('salida', i);
        }));
    }

    function confirmar(item, r) {
        if (r.resultado === 'ERROR') return fallo([item], r.mensaje || 'error del servidor');
        var h = manejadores[item.entidad];
        var tarea = h ? Promise.resolve(h(item, r)).catch(function () { /* el manejador no debe frenar la cola */ }) : Promise.resolve();
        return tarea.then(function () {
            if (r.resultado === 'RECHAZADO') {
                item.estado = 'rechazado';
                item.error = r.mensaje || 'Rechazado por el servidor';
                return A.poner('salida', item);
            }
            return A.borrar('salida', item.uuid);
        });
    }

    function enviarLote(items) {
        var cuerpo = {
            hora_dispositivo: new Date().toISOString(),
            desfase_ms: desfase,
            eventos: items.map(function (i) {
                return {
                    uuid: i.uuid, entidad: i.entidad, accion: i.accion, payload: i.payload,
                    hora_dispositivo: i.hora_dispositivo, desfase_ms: i.desfase_ms, intentos: i.intentos || 0
                };
            })
        };
        return pedir('api/sync', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(cuerpo)
        }).then(function (res) {
            if (!res.ok || !res.datos || !res.datos.resultados) {
                return fallo(items, 'HTTP ' + res.status).then(function () { return false; });
            }
            var porUuid = {};
            res.datos.resultados.forEach(function (r) { porUuid[r.uuid] = r; });
            return Promise.all(items.map(function (i) {
                var r = porUuid[i.uuid];
                return r ? confirmar(i, r) : fallo([i], 'sin respuesta');
            })).then(function () { return true; });
        }, function (e) {
            if (e && e.sesion) return false;
            return fallo(items, e && e.red ? 'sin red' : 'error').then(function () { return false; });
        });
    }

    function enviarArchivo(item) {
        return A.obtener('archivos', item.payload.archivo_uuid).then(function (arch) {
            if (!arch) {
                // El binario ya no existe (se borró): se da por subido para no trancar la cola.
                return A.borrar('salida', item.uuid).then(function () { return true; });
            }
            var fd = new FormData();
            fd.append('uuid', item.uuid);
            fd.append('archivo_uuid', arch.uuid);
            fd.append('entidad', item.payload.entidad || '');
            fd.append('entidad_uuid', item.payload.entidad_uuid || '');
            fd.append('tipo', item.payload.tipo || 'foto');
            fd.append('hora_dispositivo', item.hora_dispositivo);
            fd.append('archivo', arch.blob, arch.uuid + '.webp');
            return pedir('api/archivo', { method: 'POST', body: fd, tiempo: 60000 }).then(function (res) {
                if (!res.ok || !res.datos) return fallo([item], 'HTTP ' + res.status).then(function () { return false; });
                return confirmar(item, res.datos).then(function () {
                    var r = res.datos.resultado;
                    if (r === 'CREADO' || r === 'DUPLICADO') return A.borrar('archivos', arch.uuid);
                }).then(function () { return true; });
            }, function (e) {
                if (e && e.sesion) return false;
                return fallo([item], e && e.red ? 'sin red' : 'error').then(function () { return false; });
            });
        });
    }

    var C = {
        configurar: function (o) {
            base = o.base || base;
            if ('token' in o) token = o.token;
            if (typeof o.desfase === 'number') desfase = o.desfase;
            if (o.alSesion) alSesion = o.alSesion;
        },
        token: function (t) { token = t; },
        desfase: function () { return desfase; },
        ahoraServidor: ahoraServidor,
        estado: function () { return Object.assign({}, estado); },
        pedir: pedir,
        recontar: recontar,
        /* Al confirmar un evento de esta entidad (resultado del servidor) */
        alConfirmar: function (entidad, fn) { manejadores[entidad] = fn; },

        encolar: function (ev) {
            var ahora = Date.now();
            var item = {
                uuid: ev.uuid || A.uuid(),
                entidad: ev.entidad,
                accion: ev.accion || 'crear',
                payload: ev.payload || {},
                hora_dispositivo: new Date(ahora).toISOString(),
                desfase_ms: desfase,
                creado: ahora,
                estado: 'pendiente',
                intentos: 0,
                proximo: 0,
                orden: ev.orden || 0
            };
            return A.poner('salida', item).then(function () {
                recontar();
                return item;
            });
        },

        /* Sube todo lo pendiente. forzar=true ignora la espera de reintento (botón «Subir ahora»). */
        vaciar: function (forzar) {
            if (enCurso) return enCurso;
            if (!token) return recontar();
            // Sin red declarada no se intenta (evita peticiones fallidas); el evento «online» la reactiva.
            if (navigator.onLine === false) { estado.red = false; return recontar().then(function (e) { programar(); return e; }); }
            estado.subiendo = true;
            avisar();
            enCurso = A.todos('salida', 'estado', 'pendiente').then(function (items) {
                var ahora = Date.now();
                items = items.filter(function (i) { return forzar || !i.proximo || i.proximo <= ahora; })
                    .sort(function (a, b) { return (a.creado - b.creado) || (a.orden - b.orden); });
                var eventos = items.filter(function (i) { return i.entidad !== 'archivo'; });
                var archivos = items.filter(function (i) { return i.entidad === 'archivo'; });
                var lotes = [];
                for (var k = 0; k < eventos.length; k += LOTE) lotes.push(eventos.slice(k, k + LOTE));
                // Primero los eventos (crean la entidad), luego los archivos que se le pegan.
                var cadena = Promise.resolve(true);
                lotes.forEach(function (l) {
                    cadena = cadena.then(function (seguir) { return seguir ? enviarLote(l) : false; });
                });
                archivos.forEach(function (a) {
                    cadena = cadena.then(function (seguir) { return seguir ? enviarArchivo(a) : false; });
                });
                return cadena;
            }).then(function () {
                estado.ultimo = Date.now();
            }).catch(function () { /* nunca reventar la app por la cola */ })
                .then(function () {
                    estado.subiendo = false;
                    enCurso = null;
                    return recontar();
                }).then(function (e) {
                    programar();
                    return e;
                });
            return enCurso;
        },

        /* Reenvía exactamente un lote ya enviado (prueba de idempotencia). */
        reenviar: function (eventos) {
            return pedir('api/sync', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ hora_dispositivo: new Date().toISOString(), desfase_ms: desfase, eventos: eventos })
            });
        },

        iniciar: function () {
            window.addEventListener('online', function () { estado.red = true; avisar(); C.vaciar(true); });
            window.addEventListener('offline', function () { estado.red = false; avisar(); });
            document.addEventListener('visibilitychange', function () {
                if (document.visibilityState === 'visible') C.vaciar();
            });
            return recontar().then(function () { return C.vaciar(true); });
        }
    };

    window.CFCola = C;
})();
