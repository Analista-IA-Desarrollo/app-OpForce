/*
 * Control Fluvial · App de campo · Service worker (alcance /campo-fluvial/).
 * Lo sirve CampoController::sw() con CF_VERSION, CF_PRECARGA y CF_INICIO antepuestos.
 *
 * Cachés:
 *   cf-cascaron-<versión>  cascarón (HTML, JS, CSS, Leaflet, mapa compartido, manifiesto, íconos):
 *                          primero caché; se reemplaza entera cuando cambia la versión.
 *   cf-datos               paquete de datos (api/paquete): stale-while-revalidate; si la red trae
 *                          una versión distinta avisa a la app (mensaje «paquete-nuevo»).
 *   cf-teselas             teselas satelitales de Esri: se guardan solo al usarlas o con
 *                          «Descargar mapa del embalse». Sin red y sin tesela → tesela vacía
 *                          (cabecera X-CF-Respaldo) para no llenar la consola de errores.
 * Las demás peticiones (api/sync, api/archivo, api/estado…) van directo a la red.
 */
/* global CF_VERSION, CF_PRECARGA, CF_INICIO */
'use strict';

var CASCARON = 'cf-cascaron-' + CF_VERSION;
var DATOS = 'cf-datos';
var TESELAS = 'cf-teselas';
var HOSTS_TESELAS = ['server.arcgisonline.com', 'services.arcgisonline.com'];
// PNG transparente de 1×1
var VACIA = Uint8Array.from(atob('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='), function (c) { return c.charCodeAt(0); });

self.addEventListener('install', function (e) {
    e.waitUntil(
        caches.open(CASCARON).then(function (c) {
            // De a uno: si algo falla (p. ej. un archivo opcional), el resto igual queda.
            return Promise.all(CF_PRECARGA.map(function (u) {
                return fetch(new Request(u, { cache: 'reload', credentials: 'same-origin' })).then(function (r) {
                    if (r.ok) return c.put(u, r);
                }).catch(function () {});
            }));
        }).then(function () { return self.skipWaiting(); })
    );
});

self.addEventListener('activate', function (e) {
    e.waitUntil(
        caches.keys().then(function (ks) {
            return Promise.all(ks.filter(function (k) {
                return k.indexOf('cf-cascaron-') === 0 && k !== CASCARON;
            }).map(function (k) { return caches.delete(k); }));
        }).then(function () { return self.clients.claim(); })
    );
});

self.addEventListener('message', function (e) {
    var d = e.data || {};
    if (d.tipo === 'version' && e.source) e.source.postMessage({ tipo: 'version', version: CF_VERSION });
    if (d.tipo === 'olvidar-datos') e.waitUntil(caches.delete(DATOS));
});

function vacia() {
    return new Response(VACIA, { status: 200, headers: { 'Content-Type': 'image/png', 'X-CF-Respaldo': '1', 'Cache-Control': 'no-store' } });
}

function teselas(req) {
    return caches.open(TESELAS).then(function (c) {
        return c.match(req.url).then(function (hit) {
            if (hit) return hit;
            return fetch(req.url, { mode: 'cors', credentials: 'omit' }).then(function (r) {
                if (r && r.ok) c.put(req.url, r.clone()).catch(function () {});
                return r && r.ok ? r : vacia();
            }).catch(vacia);
        });
    }).catch(vacia);
}

function cascaron(req, url) {
    return caches.open(CASCARON).then(function (c) {
        return c.match(req, { ignoreSearch: false }).then(function (hit) {
            if (hit) return hit;
            return fetch(req).then(function (r) {
                if (r.ok && url.search.indexOf('v=') >= 0) c.put(req, r.clone()).catch(function () {});
                return r;
            });
        });
    });
}

/* Navegación dentro del alcance: el cascarón guardado (abre al instante y sin red). */
function navegar(req, url) {
    if (url.pathname.indexOf('/campo-fluvial/entrar') === 0 || url.pathname.indexOf('/campo-fluvial/dispositivos') === 0) {
        return fetch(req);
    }
    return caches.open(CASCARON).then(function (c) {
        return c.match(CF_INICIO).then(function (hit) {
            if (hit) return hit;
            return fetch(req).then(function (r) {
                if (r.ok && url.pathname === CF_INICIO) c.put(CF_INICIO, r.clone()).catch(function () {});
                return r;
            });
        });
    });
}

/* stale-while-revalidate del paquete; avisa si llegó una versión distinta. */
function paquete(e, req) {
    var cacheP = caches.open(DATOS);
    var red = cacheP.then(function (c) {
        return fetch(req).then(function (r) {
            if (r.status === 200) {
                var v = r.headers.get('X-CF-Version');
                return c.match(req.url).then(function (ant) {
                    var vAnt = ant ? ant.headers.get('X-CF-Version') : null;
                    return c.put(req.url, r.clone()).then(function () {
                        if (ant && v && v !== vAnt) avisar({ tipo: 'paquete-nuevo', version: v });
                        return r;
                    });
                });
            }
            return r;
        });
    });
    return cacheP.then(function (c) {
        return c.match(req.url).then(function (hit) {
            if (hit) {
                e.waitUntil(red.catch(function () {}));
                return hit;
            }
            return red.catch(function () {
                return new Response(JSON.stringify({ sin_red: true }), { status: 503, headers: { 'Content-Type': 'application/json' } });
            });
        });
    });
}

function avisar(msg) {
    self.clients.matchAll({ includeUncontrolled: true }).then(function (cs) {
        cs.forEach(function (c) { c.postMessage(msg); });
    });
}

self.addEventListener('fetch', function (e) {
    var req = e.request;
    if (req.method !== 'GET') return;
    var url = new URL(req.url);
    if (HOSTS_TESELAS.indexOf(url.hostname) >= 0) {
        e.respondWith(teselas(req));
        return;
    }
    if (url.origin !== self.location.origin) return;
    if (req.mode === 'navigate' && url.pathname.indexOf('/campo-fluvial/') === 0) {
        e.respondWith(navegar(req, url));
        return;
    }
    if (url.pathname === '/campo-fluvial/api/paquete') {
        e.respondWith(paquete(e, req));
        return;
    }
    if (url.pathname.indexOf('/campo-fluvial/api/') === 0) return; // siempre red
    if (url.pathname.indexOf('/campo-fluvial/') === 0 || url.pathname.indexOf('/fluvial-mapa/lib/') === 0) {
        e.respondWith(cascaron(req, url).catch(function () {
            return new Response('', { status: 504 });
        }));
    }
});
