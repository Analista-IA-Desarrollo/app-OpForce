/*
 * Control Fluvial · App de campo · Almacén local (IndexedDB).
 *
 * Todo dato nace aquí primero (regla 2 del documento: «local primero»). Almacenes:
 *   meta      clave/valor: token, dispositivo, usuario, expira, desfase, paquete, preferencias
 *   capturas  zonas registradas en este celular (uuid), con su estado de subida
 *   salida    cola de salida genérica (uuid del evento, entidad, accion, payload, estado, intentos)
 *   archivos  fotos y otros binarios pendientes (Blob), referenciados por uuid
 * Fase 2 (VERSION 2): jornadas, viajes, paradas (con sus conteos), novedades y rastro (puntos GPS por subir).
 * Expone window.CFAlmacen con promesas simples.
 */
(function () {
    'use strict';

    var NOMBRE = 'control-fluvial-campo';
    var VERSION = 2;
    var bdPromesa = null;

    function migrar(bd, desde) {
        if (desde < 1) {
            bd.createObjectStore('meta');
            var cap = bd.createObjectStore('capturas', { keyPath: 'uuid' });
            cap.createIndex('creado', 'creado');
            var sal = bd.createObjectStore('salida', { keyPath: 'uuid' });
            sal.createIndex('estado', 'estado');
            sal.createIndex('creado', 'creado');
            bd.createObjectStore('archivos', { keyPath: 'uuid' });
        }
        if (desde < 2) {
            // Fase 2 · la jornada en el agua (todo local primero; la cola de salida lo sube)
            var jor = bd.createObjectStore('jornadas', { keyPath: 'uuid' });
            jor.createIndex('estado', 'estado');
            bd.createObjectStore('viajes', { keyPath: 'uuid' }).createIndex('jornada', 'jornada');
            bd.createObjectStore('paradas', { keyPath: 'uuid' }).createIndex('jornada', 'jornada');
            bd.createObjectStore('novedades', { keyPath: 'uuid' }).createIndex('jornada', 'jornada');
            bd.createObjectStore('rastro', { keyPath: 'id', autoIncrement: true }).createIndex('jornada', 'jornada');
        }
    }

    function abrir() {
        if (bdPromesa) return bdPromesa;
        bdPromesa = new Promise(function (ok, mal) {
            var pet = indexedDB.open(NOMBRE, VERSION);
            pet.onupgradeneeded = function (e) { migrar(pet.result, e.oldVersion || 0); };
            pet.onsuccess = function () {
                var bd = pet.result;
                // Otra pestaña con una versión nueva: cerrar para no bloquearla.
                bd.onversionchange = function () { bd.close(); bdPromesa = null; };
                ok(bd);
            };
            pet.onerror = function () { bdPromesa = null; mal(pet.error); };
            pet.onblocked = function () { /* se resuelve cuando la otra pestaña cierre */ };
        });
        return bdPromesa;
    }

    function tx(almacen, modo, trabajo) {
        return abrir().then(function (bd) {
            return new Promise(function (ok, mal) {
                var t = bd.transaction(almacen, modo);
                var resultado;
                t.oncomplete = function () { ok(resultado); };
                t.onerror = function () { mal(t.error); };
                t.onabort = function () { mal(t.error); };
                resultado = trabajo(t.objectStore(almacen), t);
                if (resultado && typeof resultado === 'object' && 'onsuccess' in resultado) {
                    var pet = resultado;
                    pet.onsuccess = function () { resultado = pet.result; };
                }
            });
        });
    }

    var A = {
        abrir: abrir,
        obtener: function (almacen, clave) {
            return tx(almacen, 'readonly', function (s) { return s.get(clave); });
        },
        poner: function (almacen, valor, clave) {
            return tx(almacen, 'readwrite', function (s) { s.put(valor, clave); return valor; })
                .then(function () { return valor; });
        },
        borrar: function (almacen, clave) {
            return tx(almacen, 'readwrite', function (s) { s.delete(clave); });
        },
        todos: function (almacen, indice, rango) {
            return tx(almacen, 'readonly', function (s) {
                return indice ? s.index(indice).getAll(rango) : s.getAll();
            }).then(function (r) { return r || []; });
        },
        contar: function (almacen, indice, rango) {
            return tx(almacen, 'readonly', function (s) {
                return indice ? s.index(indice).count(rango) : s.count();
            });
        },
        limpiar: function (almacen) {
            return tx(almacen, 'readwrite', function (s) { s.clear(); });
        },
        /* Atajos de «meta» */
        leer: function (clave, defecto) {
            return A.obtener('meta', clave).then(function (v) { return v === undefined ? defecto : v; });
        },
        guardar: function (clave, valor) { return A.poner('meta', valor, clave); },
        quitar: function (clave) { return A.borrar('meta', clave); },
        /* Varios «meta» de una vez → objeto */
        leerVarios: function (claves) {
            return abrir().then(function (bd) {
                return new Promise(function (ok, mal) {
                    var t = bd.transaction('meta', 'readonly'), s = t.objectStore('meta'), r = {};
                    claves.forEach(function (c) { var p = s.get(c); p.onsuccess = function () { r[c] = p.result; }; });
                    t.oncomplete = function () { ok(r); };
                    t.onerror = function () { mal(t.error); };
                });
            });
        },
        uuid: function () {
            if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
            var b = new Uint8Array(16);
            crypto.getRandomValues(b);
            b[6] = (b[6] & 15) | 64; b[8] = (b[8] & 63) | 128;
            var h = Array.prototype.map.call(b, function (x) { return (x + 256).toString(16).slice(1); }).join('');
            return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
        },
        /* Pide almacenamiento persistente para que el navegador no borre datos pendientes. */
        persistir: function () {
            if (navigator.storage && navigator.storage.persist) {
                return navigator.storage.persisted().then(function (ya) { return ya || navigator.storage.persist(); })
                    .catch(function () { return false; });
            }
            return Promise.resolve(false);
        }
    };

    window.CFAlmacen = A;
})();
