const CACHE_NAME = 'sanimax-control-cargues-v12';

const BASE_PATH =
    '/gestion-operativa/control-cargues/';


/*
 * INSTALACIÓN
 */
self.addEventListener('install', function (event) {

    console.log(
        'Sanimax Service Worker: instalando v12'
    );

    event.waitUntil(
        self.skipWaiting()
    );

});


/*
 * ACTIVACIÓN
 */
self.addEventListener('activate', function (event) {

    console.log(
        'Sanimax Service Worker: activado v12'
    );

    event.waitUntil(

        caches.keys()

            .then(function (nombresCaches) {

                return Promise.all(

                    nombresCaches.map(function (nombre) {

                        if (
                            nombre !== CACHE_NAME &&
                            nombre.indexOf(
                                'sanimax-control-cargues-'
                            ) === 0
                        ) {

                            return caches.delete(nombre);

                        }

                        return Promise.resolve();

                    })

                );

            })

            .then(function () {

                return self.clients.claim();

            })

    );

});


/*
 * CREAR CLAVE DE CACHÉ PARA POST DE DATATABLES
 *
 * El parámetro "draw" no participa
 * en la clave de caché porque cambia
 * en cada consulta de DataTables.
 */
async function crearClaveCachePOST(request) {

    const requestClone =
        request.clone();

    const body =
        await requestClone.text();

    const parametros =
        new URLSearchParams(body);


    /*
     * Guardar el draw actual para
     * devolvérselo a DataTables offline.
     */
    const draw =
        parametros.get('draw') || '1';


    /*
     * No usar draw para identificar
     * la consulta.
     */
    parametros.delete('draw');


    /*
     * El resto de parámetros sí identifica
     * la consulta de DataTables.
     */
    const cuerpoNormalizado =
        parametros.toString();


    const hashBuffer =
        await crypto.subtle.digest(
            'SHA-256',
            new TextEncoder().encode(
                cuerpoNormalizado
            )
        );


    const hashArray =
        Array.from(
            new Uint8Array(hashBuffer)
        );


    const hash =
        hashArray
            .map(function (byte) {

                return byte
                    .toString(16)
                    .padStart(2, '0');

            })
            .join('');


    const url =
        new URL(request.url);


    url.searchParams.set(
        '__sanimax_cache',
        hash
    );


    return {

        clave: new Request(
            url.toString(),
            {
                method: 'GET'
            }
        ),

        draw: draw

    };

}


/*
 * PETICIONES
 */
self.addEventListener('fetch', function (event) {

    const request =
        event.request;

    const url =
        new URL(request.url);


    /*
     * POST DE DATATABLES - getData
     *
     * SOLO dentro de Control Cargues.
     *
     * Esto permite:
     *
     * vehiculos/getData
     * productos/getData
     * muelles/getData
     * cargues/getData
     * cargues-productos/getData
     * cargues-auxiliares/getData
     * novedades/getData
     * lotes/getData
     * etc.
     */
    const esGetData =
        request.method === 'POST' &&
        url.origin === self.location.origin &&
        url.pathname.indexOf(BASE_PATH) === 0 &&
        url.pathname.endsWith('/getData');


    /*
     * Manejar POST getData
     */
    if (esGetData) {

        event.respondWith(

            caches.open(CACHE_NAME)

                .then(async function (cache) {


                    /*
                     * Crear clave estable de caché.
                     */
                    const datosCache =
                        await crearClaveCachePOST(
                            request
                        );


                    const claveCache =
                        datosCache.clave;


                    const drawActual =
                        datosCache.draw;


                    /*
                     * PRIMERO INTERNET
                     */
                    try {

                        const response =
                            await fetch(request);


                        /*
                         * Si respondió correctamente,
                         * guardar una copia.
                         */
                        if (
                            response &&
                            response.ok
                        ) {

                            await cache.put(
                                claveCache,
                                response.clone()
                            );


                            console.log(
                                'SANIMAX SW: getData guardado:',
                                url.pathname,
                                claveCache.url
                            );

                        }


                        /*
                         * DataTables recibe su
                         * respuesta normal.
                         */
                        return response;

                    }


                    /*
                     * SIN INTERNET
                     */
                    catch (error) {

                        console.log(
                            'SANIMAX SW: getData OFFLINE:',
                            url.pathname
                        );


                        /*
                         * Buscar la respuesta guardada.
                         */
                        const respuesta =
                            await cache.match(
                                claveCache
                            );


                        if (respuesta) {

                            console.log(
                                'SANIMAX SW: getData usando caché:',
                                url.pathname
                            );


                            /*
                             * Leer el JSON almacenado.
                             */
                            try {

                                const datos =
                                    await respuesta.json();


                                /*
                                 * Devolver el draw
                                 * que DataTables está
                                 * esperando actualmente.
                                 */
                                datos.draw =
                                    parseInt(
                                        drawActual,
                                        10
                                    );


                                return new Response(

                                    JSON.stringify(
                                        datos
                                    ),

                                    {
                                        status: 200,

                                        headers: {
                                            'Content-Type':
                                                'application/json'
                                        }

                                    }

                                );

                            }

                            catch (errorJSON) {

                                /*
                                 * Si por alguna razón
                                 * no es JSON, devolver
                                 * la respuesta guardada.
                                 */
                                return respuesta;

                            }

                        }


                        /*
                         * No existe información
                         * guardada para esta consulta.
                         */
                        return new Response(

                            JSON.stringify({

                                draw:
                                    parseInt(
                                        drawActual,
                                        10
                                    ),

                                recordsTotal: 0,

                                recordsFiltered: 0,

                                data: []

                            }),

                            {
                                status: 200,

                                headers: {
                                    'Content-Type':
                                        'application/json'
                                }

                            }

                        );

                    }

                })

        );

        return;

    }


    /*
     * ==========================================================
     * NAVEGACIÓN REAL (POST/PUT/DELETE) DENTRO DE CONTROL CARGUES
     *
     * Por qué existe este bloque:
     *
     * Si por cualquier motivo el navegador llega a intentar una
     * navegación real hacia una URL de Control Cargues que NO es
     * GET (por ejemplo, un <form> que terminó enviándose sin que
     * el JS de la página alcanzara a interceptarlo), antes de este
     * cambio ese caso caía en el filtro genérico de "solo GET" de
     * más abajo, que hace un simple "return" sin llamar a
     * event.respondWith(...). Cuando un fetch handler no llama a
     * respondWith(), el navegador sigue con SU PROPIO manejo de
     * red por defecto — es decir, intenta la petición real tal
     * cual, y si no hay internet, el resultado es la pantalla
     * nativa de Chrome (el "dinosaurio" / ERR_INTERNET_DISCONNECTED),
     * sin ningún control de esta aplicación.
     *
     * Este bloque intercepta específicamente ese caso (navegación,
     * no GET, dentro de Control Cargues) y, si falla la red,
     * responde con una página propia en vez de dejar pasar el
     * error nativo del navegador.
     *
     * IMPORTANTE — esto es una red de seguridad, no el mecanismo
     * principal: por diseño, un Service Worker solo puede decidir
     * QUÉ contenido se muestra en el destino de una navegación que
     * el navegador ya decidió hacer; no puede impedir la
     * navegación en sí ni evitar el cambio de URL. Que el usuario
     * nunca llegue a este punto (que se quede en la misma pantalla,
     * sin navegar) depende de que el JavaScript de la página
     * (offline-sync.blade.php) intercepte el envío ANTES de que el
     * navegador inicie la petición — que es lo que debe ocurrir en
     * el caso normal.
     * ========================================================== */

    const esNavegacionNoGetControlCargues =
        request.mode === 'navigate' &&
        request.method !== 'GET' &&
        url.origin === self.location.origin &&
        url.pathname.indexOf(BASE_PATH) === 0;


    if (esNavegacionNoGetControlCargues) {

        event.respondWith(

            fetch(request).catch(function () {

                console.log(
                    'SANIMAX SW: navegación (no GET) sin conexión:',
                    url.pathname
                );

                return new Response(

                    '<!doctype html><html lang="es"><head>' +
                    '<meta charset="utf-8">' +
                    '<title>Sin conexión</title></head>' +
                    '<body style="font-family:sans-serif;padding:40px;' +
                    'text-align:center;">' +
                    '<h2>No hay conexión a Internet</h2>' +
                    '<p>El envío no llegó a completarse por esta vía.</p>' +
                    '<p>Regrese al formulario e inténtelo de nuevo desde ' +
                    'el botón Guardar: si el indicador muestra ' +
                    '"SIN INTERNET", el sistema lo guardará localmente y ' +
                    'lo sincronizará automáticamente cuando vuelva la ' +
                    'conexión.</p>' +
                    '<button onclick="history.back()">Regresar</button>' +
                    '</body></html>',

                    {
                        status: 503,
                        headers: {
                            'Content-Type':
                                'text/html; charset=utf-8'
                        }
                    }

                );

            })

        );

        return;

    }


    /*
     * A partir de aquí,
     * continúa la lógica GET.
     */


    /*
     * Solo peticiones GET
     */
    if (request.method !== 'GET') {
        return;
    }


    /*
     * Solo recursos del mismo servidor
     */
    if (url.origin !== self.location.origin) {
        return;
    }


    /*
     * Solo Control Cargues y recursos necesarios
     */
    const esControlCargues =
        url.pathname.indexOf(BASE_PATH) === 0;


    const esAsset =
        url.pathname.indexOf(
            '/assets/'
        ) === 0;


    const esBuild =
        url.pathname.indexOf(
            '/build/'
        ) === 0;


    /*
     * No interceptar otras partes
     * de OpForce.
     */
    if (
        !esControlCargues &&
        !esAsset &&
        !esBuild
    ) {
        return;
    }


    event.respondWith(

        caches.open(CACHE_NAME)

            .then(function (cache) {


                /*
                 * Primero Internet.
                 */
                return fetch(event.request)

                    .then(function (response) {


                        if (
                            response &&
                            response.ok
                        ) {

                            return cache.put(
                                event.request,
                                response.clone()
                            )

                            .then(function () {

                                console.log(
                                    'SANIMAX SW: guardado:',
                                    event.request.url
                                );

                                return response;

                            });

                        }


                        return response;

                    })


                    .catch(function () {


                        /*
                         * SIN INTERNET
                         */
                        console.log(
                            'SANIMAX SW: OFFLINE:',
                            event.request.url
                        );


                        /*
                         * IGNORAR EL QUERY STRING solo para
                         * NAVEGACIONES dentro de Control Cargues
                         * (páginas HTML: index/create/edit).
                         *
                         * Por qué: offline-sync.blade.php reabre
                         * ".../create" agregando
                         * "?sanimax_editar_pendiente=<id>" para poder
                         * leer ese id en la propia página (ver
                         * prellenarFormularioSiEsEdicionPendiente).
                         * Esa página HTML es la MISMA sin importar el
                         * query string (Laravel no cambia el
                         * formulario según ese parámetro), pero
                         * cache.match() por defecto compara la URL
                         * COMPLETA, incluido el query string. Como la
                         * página se precachea SIN query
                         * (".../create", ver
                         * precachearRutasControlCargues() en
                         * offline-sync.blade.php), buscarla CON query
                         * nunca encontraba nada y cualquier módulo
                         * caía en el mensaje "no disponible sin
                         * conexión" — sin importar cuál módulo fuera.
                         *
                         * Se limita a "esControlCargues &&
                         * mode === 'navigate'" para NO afectar
                         * "esAsset"/"esBuild" (esos SÍ pueden usar un
                         * query string para versionar/invalidar caché,
                         * y ahí sí debe importar).
                         */
                        const ignorarQueryString =
                            esControlCargues &&
                            event.request.mode === 'navigate';


                        return cache.match(
                            event.request,
                            {
                                ignoreSearch:
                                    ignorarQueryString
                            }
                        )


                        .then(function (respuesta) {


                            if (respuesta) {

                                console.log(
                                    'SANIMAX SW: usando caché:',
                                    event.request.url
                                );

                                return respuesta;

                            }


                            /*
                             * Si es una navegación
                             *
                             * IMPORTANTE:
                             * NO devolver Vehículos
                             * como página de respaldo.
                             */
                            if (
                                event.request.mode ===
                                'navigate'
                            ) {

                                return new Response(

                                    'Esta página no está disponible sin conexión. ' +
                                    'Primero debe abrirse al menos una vez con Internet.',

                                    {
                                        status: 503,

                                        headers: {
                                            'Content-Type':
                                                'text/plain; charset=utf-8'
                                        }

                                    }

                                );

                            }


                            /*
                             * ARCHIVO DE assets/ O build/ SIN CACHÉ
                             * Y SIN RED (por ejemplo un .js/.css que
                             * nunca se cargó antes con Internet).
                             *
                             * Causa real encontrada: antes de este
                             * cambio, cualquier petición GET que no
                             * fuera una navegación caía en el bloque
                             * de más abajo ("AJAX sin datos locales"),
                             * pensado solo para llamadas AJAX de
                             * Control Cargues. Eso incluía, por error,
                             * los <script src="...assets/..."> y
                             * <link ...build/...> que nunca se habían
                             * precacheado: el navegador recibía un
                             * JSON (Content-Type application/json,
                             * cuerpo '{"draw":1,...}') como si fuera
                             * el contenido real del .js, e intentaba
                             * EJECUTARLO como script. "{" abre un
                             * bloque; "draw" es una expresión válida;
                             * pero el ":" que sigue no es válido ahí
                             * — de ahí el "Uncaught SyntaxError:
                             * Unexpected token ':'" en shim.min.js,
                             * xlsx.core.min.js, moment-with-locales.min.js,
                             * importModelFromExcel.js,
                             * bootstrap-modal-fullscreen.js,
                             * modales.js, datatables.min.js e init.js
                             * — y por eso, al no poder ejecutarse,
                             * "modales"/"initImportModelFromExcel"
                             * quedaban sin definir.
                             *
                             * Response.error() le dice al navegador
                             * que esta petición falló como una falla
                             * de red normal (igual que si no hubiera
                             * Service Worker y no hubiera Internet):
                             * el <script>/<link> simplemente no
                             * carga, sin inventar ningún contenido
                             * que el navegador intente interpretar
                             * como JS/CSS válido.
                             */
                            if (
                                esAsset ||
                                esBuild
                            ) {

                                return Response.error();

                            }


                            /*
                             * AJAX sin datos locales (solo aplica a
                             * Control Cargues: getData u otras
                             * llamadas AJAX propias del módulo).
                             */
                            return new Response(

                                JSON.stringify({

                                    draw: 1,

                                    recordsTotal: 0,

                                    recordsFiltered: 0,

                                    data: []

                                }),

                                {
                                    status: 200,

                                    headers: {
                                        'Content-Type':
                                            'application/json'
                                    }

                                }

                            );

                        });

                    });

            })

    );

});