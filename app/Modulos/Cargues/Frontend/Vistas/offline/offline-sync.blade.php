@php
    // ==========================================================
    // LISTA DE PRECACHÉ (para que crear/editar sirvan offline)
    // ==========================================================
    //
    // Se arma leyendo LAS RUTAS REALES ya registradas por Laravel
    // (app('router')->getRoutes()), no una lista escrita a mano. Se
    // filtran las rutas GET de Control Cargues cuyo nombre termina en
    // ".index" o ".create" — que es exactamente lo que route_resource()
    // (ver app/Http/Helpers/helpers.php, usa Route::resource() por
    // debajo) registra para cada uno de los 15 módulos. Si mañana se
    // agrega un módulo 16 con route_resource() bajo el mismo grupo,
    // aparece aquí solo, sin tocar este archivo.
    //
    // Por qué solo index y create: son las únicas páginas de Control
    // Cargues con una URL FIJA (no dependen de un {id} de un registro
    // concreto). Las páginas de editar (.../{modulo}/{id}/edit) se
    // siguen cacheando como hasta ahora, solo cuando el usuario
    // realmente las visita — no se pueden precachear en bloque porque
    // no sabemos de antemano qué {id} va a abrir.
    //
    // ----------------------------------------------------------------
    // FILTRO DE AUTORIZACIÓN (evita los 403 de módulos sin permiso)
    // ----------------------------------------------------------------
    //
    // Se revisó app/Http/Controllers/Controller.php::__construct(): ahí
    // es donde Laravel exige permiso para entrar a cada acción, para
    // los 15 controladores de Control Cargues por igual (todos heredan
    // de esta clase, ninguno lo sobrescribe):
    //
    //   $this->middleware('permission:'.$this->nameClass.'-index,web',  ['only' => ['index', 'getData']]);
    //   $this->middleware('permission:'.$this->nameClass.'-create,web', ['only' => ['create', 'store']]);
    //   $this->middleware('permission:'.$this->nameClass.'-edit,web',   ['only' => ['edit', 'update']]);
    //   $this->middleware('permission:'.$this->nameClass.'-delete,web', ['only' => ['destroy']]);
    //
    // "nameClass" no es el slug de la URL (no es "terceros-plantas"):
    // es el nombre de la clase del modelo en minúsculas
    // (strtolower(last(explode('\\', basename($this->class))))), por
    // ejemplo "ccterceroplanta" para App\Modulos\Cargues\Backend\Modelos\CcTerceroPlanta. El
    // permiso real que exige Laravel para /terceros-plantas/create es
    // "ccterceroplanta-create" — ese es justo el que el usuario actual
    // no tiene, y por eso el fetch de precaché recibía 403.
    //
    // En vez de reconstruir esa fórmula aquí a mano (duplicarla sería
    // arriesgado: si mañana cambia en Controller.php, este archivo
    // quedaría desincronizado y volveríamos a precachear lo que no se
    // debe), se INSTANCIA el controlador real de cada ruta —
    // exactamente la misma clase que Laravel usaría para atenderla— y
    // se lee su propiedad $nameClass ya calculada por su propio
    // constructor. Así el permiso exigido se obtiene siempre del
    // controlador real, nunca de una copia de la fórmula.
    //
    // Con ese permiso ya en mano, se pregunta con auth()->user()->can(),
    // el mismo mecanismo de autorización de Laravel/Spatie que ya usa
    // el middleware real (respeta roles, el bypass de Gate::before()
    // para "owner" definido en AuthServiceProvider, y cualquier
    // permiso futuro) — no se inventa ni se relaja ningún permiso, y
    // si algo no se puede determinar con certeza, la ruta se EXCLUYE
    // del precaché (por seguridad, nunca al revés).
    $sanimaxPrecacheUrls = collect(app('router')->getRoutes())
        ->filter(function ($ruta) {
            $nombre = $ruta->getName();

            if (! $nombre || strpos($nombre, 'gestion-operativa.control-cargues.') !== 0) {
                return false;
            }

            if (! str_ends_with($nombre, '.index') && ! str_ends_with($nombre, '.create')) {
                return false;
            }

            return in_array('GET', $ruta->methods());
        })
        ->filter(function ($ruta) {
            if (! auth()->check()) {
                return false;
            }

            $accion = str_ends_with($ruta->getName(), '.create') ? 'create' : 'index';

            try {
                $claseControlador = $ruta->getControllerClass();

                if (! $claseControlador || ! class_exists($claseControlador)) {
                    return false;
                }

                // Se instancia el controlador real (esto ejecuta su
                // __construct(), que es justamente lo que calcula
                // $nameClass — no se recalcula esa fórmula aquí).
                $controlador = app($claseControlador);

                $reflexion = new \ReflectionClass($controlador);

                if (! $reflexion->hasProperty('nameClass')) {
                    return false;
                }

                $propiedadNameClass = $reflexion->getProperty('nameClass');
                $propiedadNameClass->setAccessible(true);
                $nameClass = $propiedadNameClass->getValue($controlador);

                if (! $nameClass) {
                    return false;
                }

                return auth()->user()->can($nameClass.'-'.$accion);
            } catch (\Throwable $error) {
                // Cualquier duda (permiso no existe, controlador no
                // resoluble, etc.) => no se precachea esa ruta. Nunca
                // al revés.
                return false;
            }
        })
        ->map(function ($ruta) {
            return url($ruta->uri());
        })
        ->values();
@endphp
<script>
(function () {

    'use strict';

    // Lista real de URLs (index/create de los 15 módulos) calculada
    // del lado de Laravel en el bloque @@php de arriba de este mismo
    // archivo .blade.php, a partir de las rutas ya registradas. Se
    // usa más abajo en precachearRutasControlCargues().
    window.SANIMAX_PRECACHE_URLS = @json($sanimaxPrecacheUrls);

    /*
     * ==========================================================
     * SANIMAX OFFLINE - CONTROL CARGUES (TODOS LOS MÓDULOS)
     * ==========================================================
     *
     * VERSIÓN: v13-2026-09-17
     *
     * Este marcador de versión y el log de abajo existen para que
     * puedas confirmar EN LA CONSOLA, sin adivinar, que el
     * navegador está ejecutando este archivo y no una copia
     * anterior en caché. Si al recargar la página no ves el
     * mensaje "[SANIMAX] v13-2026-09-17 cargado", el problema no es
     * el código: es que esta versión todavía no está llegando al
     * navegador.
     *
     * HISTORIAL:
     * v8 generalizó el mecanismo (ya funcional desde v7 para
     * Cargues) a los 15 módulos de Control Cargues: detección por
     * prefijo de ruta, nombre/tipo/mensaje dinámicos por módulo.
     *
     * v9 corrigió, sobre pruebas reales en Vehículos (aplicable a los
     * 15 módulos):
     *
     * PROBLEMA 1 — tras guardar offline, la pantalla se quedaba en
     * editar en vez de ir al listado.
     *
     * Causa encontrada al revisar el mecanismo de v7/v8: el redirect
     * llamaba a la función NATIVA de location.assign capturada al
     * inicio del archivo mediante "assignNativo.call(window.location,
     * url)" — es decir, invocando la función nativa desde AFUERA del
     * objeto, con un receptor indicado a mano. Esa técnica depende de
     * que el motor del navegador permita ejecutar el método nativo de
     * Location con un receptor pasado explícitamente por .call(), y
     * no hay garantía documentada de que eso se comporte siempre
     * igual que una llamada directa "location.assign(url)" — sobre
     * todo tratándose de Location, un objeto con reglas especiales de
     * seguridad en el estándar (a diferencia de un objeto común).
     *
     * v9 elimina esa dependencia: en vez de intentar "saltarse" la
     * capa 4 (el guardia que bloquea navegación offline) llamando al
     * nativo por fuera, ahora se lo decimos explícitamente a la propia
     * capa 4 con una bandera (redirigiendoOffline). Con la bandera en
     * true, la capa 4 deja pasar la navegación y el redirect se hace
     * con la forma ESTÁNDAR y garantizada: "window.location.assign(url)"
     * como llamada de método normal (obj.metodo(...)), la única forma
     * de invocar un método de prototipo que el propio lenguaje
     * garantiza sin ambigüedad, tanto si la capa 4 llegó a instalarse
     * como si no. Además queda con try/catch y console.error explícito
     * si por cualquier motivo la navegación fallara, para que un
     * próximo diagnóstico tenga el error exacto en vez de tener que
     * volver a adivinar.
     *
     * PROBLEMA 2 — crear offline solo funcionaba si esa página create
     * ya se había abierto antes con Internet (y si no, el Service
     * Worker respondía "Esta página no está disponible sin conexión").
     *
     * Eso es correcto por diseño del Service Worker (cachea bajo
     * demanda lo que el usuario visita), pero no cumplía el
     * requerimiento de que crear esté listo con solo haber entrado al
     * módulo con Internet. v9 agrega un PRECACHÉ EN SEGUNDO PLANO: al
     * cargar cualquier página de Control Cargues estando online (y de
     * nuevo cada vez que vuelve la conexión), se hace un fetch()
     * silencioso a las URL reales de "index" y "create" de los 15
     * módulos (calculadas del lado de Laravel arriba, en @@php, leyendo
     * las rutas reales — no escritas a mano en este JS). Cada uno de
     * esos fetch() pasa por el mismo Service Worker que ya cachea
     * cualquier GET de Control Cargues, así que el resultado es
     * idéntico a si el usuario hubiera abierto esa página él mismo.
     * No se precachean las páginas de editar (dependen de un {id} que
     * no se puede adivinar).
     *
     * QUÉ CAMBIA EN v10 (encontrado al probar v9 en un usuario real):
     *
     * PROBLEMA 3 — el precaché de v9 producía
     * "GET .../terceros-plantas/create 403 (Forbidden)".
     *
     * Causa: v9 precacheaba TODAS las rutas .index/.create de los 15
     * módulos sin comprobar si el usuario actual tiene permiso para
     * cada una. Se revisó app/Http/Controllers/Controller.php
     * ::__construct() (compartido por los 15 controladores, ninguno
     * lo sobrescribe): ahí Laravel exige, por acción,
     * "permission:{nameClass}-index" y "permission:{nameClass}-create"
     * (spatie/laravel-permission), donde {nameClass} es el nombre de
     * la clase del modelo en minúsculas (por ejemplo "ccterceroplanta"
     * para App\Modulos\Cargues\Backend\Modelos\CcTerceroPlanta) — NO el slug de la URL. El
     * usuario de la prueba no tiene el permiso "ccterceroplanta-create",
     * así que Laravel respondía 403, exactamente igual que si hubiera
     * intentado entrar a esa pantalla desde el menú.
     *
     * v10 filtra la lista de precaché EN EL SERVIDOR (@@php, arriba de
     * este archivo), instanciando el controlador real de cada ruta y
     * preguntando auth()->user()->can({nameClass}-{index|create}) —
     * el mismo mecanismo de autorización que ya usa el middleware
     * real, sin reinventar ni relajar ningún permiso. Si el usuario no
     * puede, esa URL simplemente no entra en la lista que llega al
     * navegador: no se hace el fetch, no hay 403 que "tapar" con un
     * catch().
     *
     * PROBLEMA 4 — "/terceros-plantas/create" aparecía dos veces en la
     * consola.
     *
     * Causa: no había ninguna ruta duplicada en Laravel (se confirmó
     * en routes/web.php: cada módulo se registra una sola vez). El
     * precaché se dispara en dos eventos distintos (carga de página y
     * reconexión); si ambos ocurren cerca uno del otro durante una
     * sesión de pruebas (alternando Online/Offline), cada URL se pedía
     * dos veces. v10 agrega una ventana mínima de 30s entre
     * ejecuciones del precaché (ver PRECACHE_INTERVAL_MIN_MS más
     * abajo) para que no se repita si ambos disparadores caen juntos.
     *
     * DÓNDE DEBE IR:
     * Debe cargarse ANTES que el JS propio de create.blade.php /
     * edit.blade.php (idealmente justo después de jQuery), para que
     * el override de HTMLFormElement.prototype.submit quede instalado
     * antes de que cualquier otro script pueda usarlo. Esto ya está
     * garantizado hoy: layouts/plane.blade.php incluye este archivo
     * dentro de "@@if (request()->is('gestion-operativa/control-cargues*'))"
     * (genérico para los 15 módulos), y layouts/menu.blade.php (usado
     * por las 15 vistas create/edit) extiende ese layout.
     *
     * QUÉ CAMBIA EN v11 (probado en real: EDITAR sin conexión fallaba):
     *
     * PROBLEMA 5 — al abrir /vehiculos/12/edit estando offline aparecía
     * "Esta página no está disponible sin conexión", aunque el listado
     * de Vehículos sí se había visto online segundos antes.
     *
     * Causa (confirmada leyendo el código real, no supuesta): el
     * precaché de v9/v10 solo cubre las URL "index" y "create" de cada
     * módulo, calculadas del lado de Laravel porque son fijas (no
     * dependen de un registro concreto). Las URL de "editar" sí llevan
     * un {id} real (por ejemplo /vehiculos/12/edit), y ese {id} no
     * existe como ruta genérica: solo se sabe cuáles existen mirando
     * los datos. Se revisó cómo se arma cada listado (los 15
     * index.blade.php, por ejemplo vehiculos/index.blade.php y
     * terceros-plantas/index.blade.php): la tabla arranca con
     * "<tbody></tbody>" vacío, y las filas (incluido el botón Editar)
     * las agrega jQuery DataTables en modo "serverSide" después de un
     * POST a ".../getData" (ver widgets/datatable/datatable-ajax.blade.php).
     * Cada controlador (los 15, se confirmó con
     * grep -rl "buttonEdit" en GestionOperativa/ControlCargues/*.php)
     * arma esa columna "action" llamando a
     * Controller::buttonEdit($row), que genera el <a> real con
     * name="edit" y su href apuntando al edit/{id} verdadero — y ese
     * método solo genera el enlace si el usuario tiene permiso
     * "{nameClass}-edit" (revisado en Controller.php). Es decir: si el
     * enlace "Editar" aparece en el DOM, esa URL YA está autorizada
     * para ese usuario; no hace falta volver a calcular permisos.
     * Como el Service Worker (sw.js) solo cachea páginas que realmente
     * se piden, y edit/{id} nunca se había pedido de antemano, la
     * primera vez que se pedía offline no había nada en caché.
     *
     * Solución de v11 (sin tocar sw.js, controladores, modelos ni
     * rutas): en el navegador, cada vez que DataTables termina de
     * dibujar el listado (evento estándar "draw.dt" de DataTables, que
     * se dispara al cargar la tabla Y en cada cambio de página/orden/
     * búsqueda — por eso funciona con paginación), se buscan todos los
     * enlaces "a[name='edit']" que estén en ese momento en el DOM y se
     * hace un fetch() en segundo plano a cada href real (los que
     * Laravel ya generó y ya autorizó), exactamente igual que el
     * precaché de index/create. No se inventa ningún {id}: solo se
     * usan los href que el propio HTML ya trae. Un Set en memoria
     * (urlsEditarPrecacheadas) evita repetir el fetch de una misma URL
     * ya vista en la misma sesión de la página (por ejemplo si el
     * usuario vuelve a pasar por la página 1 después de ver la 2).
     *
     * CREATE sigue funcionando exactamente igual que en v10 (el
     * precaché de index/create de este archivo no se tocó).
     *
     * CORRECCIÓN v11.1 (probado en real: ParseError "unexpected token ]"
     * en la línea 983, /vehiculos/12/edit dejó de cargar):
     *
     * Causa exacta: Blade NO distingue entre "código real" y "texto
     * dentro de un comentario". Compila cualquier "@palabra" que
     * encuentre en TODO el archivo, sin importar que esté dentro de un
     * comentario de JS (/ * ... * / o //) o de un docblock. Los
     * comentarios explicativos de v11 escribieron, como simple texto,
     * cosas como "@@php", "@@if (...)" y
     * "@@include('nucleo.ui.datatable.datatable-ajax', [...])" — y Blade
     * las tomó como directivas reales:
     *   - Los "@@php" sueltos (sin paréntesis) abren un bloque de PHP
     *     crudo que Blade compila literalmente a "< ?php" en ese mismo
     *     punto del archivo compilado, sin cerrarlo (no había un
     *     "@@endphp" real después de cada uno).
     *   - El "@@include('nucleo.ui.datatable.datatable-ajax', [...])" se
     *     compiló como un include real, y "[...]" no es un array PHP
     *     válido → exactamente el "syntax error, unexpected token ']'"
     *     que reportaste.
     * Resultado: todo el texto posterior (incluido el <script> con el
     * JS de precaché de "Editar") terminó dentro de ese PHP mal
     * formado, y Laravel no podía ni compilar la vista.
     *
     * Corrección: se dejaron intactas las 3 directivas reales de este
     * archivo (el "@@php" del inicio, su "@@endphp" y el "@@json(...)"
     * que imprime la lista de URLs), y en los comentarios explicativos
     * se escapó cada "@palabra" que NO es una directiva real,
     * escribiendo "@@" en vez de "@" (por ejemplo "@@php", "@@if",
     * "@@include"). Esa es la forma estándar de Blade para que un "@"
     * se muestre tal cual, como texto, sin que se intente compilar
     * como directiva. No se tocó ninguna lógica de precaché: solo se
     * corrigió la redacción de los comentarios.
     *
     * Sobre el "@@endif" al final del archivo: este archivo NO abre
     * ningún "@@if" real (el único "@@if" que existe es solo texto en un
     * comentario, y ya quedó escapado como "@@if" arriba), así que NO
     * debe terminar en "@@endif" — agregar uno aquí generaría un nuevo
     * ParseError, porque sería un "@@endif" sin ningún "@@if" real que
     * cerrar. El "@@if" que faltaba emparejar con NADA aquí es,
     * precisamente, el que causaba el problema; la corrección es
     * escaparlo, no añadirle un cierre.
     *
     * QUÉ CAMBIA EN v12 (pedido real: "quiero verlo en pantalla" —
     * que lo creado/editado offline se vea en el listado, no solo que
     * quede guardado para sincronizar después):
     *
     * PROBLEMA 6 — crear o editar offline funcionaba (v9-v11.1) y la
     * operación quedaba guardada para sincronizar, pero el listado NO
     * mostraba el registro nuevo/editado mientras seguía pendiente. El
     * listado se llena con la respuesta del servidor (POST a
     * ".../getData"), y sin conexión el servidor todavía no sabe nada
     * de ese registro.
     *
     * Solución: al terminar de guardar el formulario offline
     * (obtenerDatosFormulario ya arma "datos" — los valores crudos que
     * se sincronizan tal cual — y ahora, además, la nueva
     * obtenerDatosVisiblesFormulario arma "datosVista": lo mismo pero
     * usando, para cada <select>, el TEXTO de la opción elegida en vez
     * de su valor interno, para que se vea igual que un registro real),
     * la operación guardada en localStorage lleva ambos. En el listado,
     * sobre el mismo evento "draw.dt" que ya se usaba para precachear
     * los enlaces "Editar" (por eso también respeta la paginación), la
     * nueva mostrarPendientesEnListado():
     *   - por cada edición pendiente, sobrescribe el texto de la fila
     *     real correspondiente (encontrada por su ID, tomado de la URL
     *     de la operación) con "datosVista", y le agrega una etiqueta
     *     "Pendiente de sincronizar";
     *   - por cada creación pendiente, agrega una fila nueva al final
     *     con "datosVista" y la misma etiqueta, mostrando "(pendiente)"
     *     en la columna de ID porque el servidor todavía no asignó uno.
     * Las columnas de cada tabla se leen de window.tbIndex (el propio
     * DataTable de datatable-ajax.blade.php), nunca escritas a mano,
     * así que funciona igual en los 15 módulos. Ninguna columna
     * calculada/relacionada que no venga de un campo del formulario
     * (por ejemplo "PLANTA" en vehiculos) se inventa: se deja en blanco.
     * Al sincronizar con éxito, sincronizar() ahora también recarga la
     * tabla (window.tbIndex.ajax.reload(null, false)) si el usuario
     * sigue en el listado de ese módulo, para que la fila "Pendiente"
     * sea reemplazada por el dato real ya guardado en el servidor.
     *
     * QUÉ CAMBIA EN v13 (pedido real, viendo la fila "(pendiente)" ya
     * en pantalla: "debería tener la opción como los demás de editar,
     * eliminar, solo deja crear"):
     *
     * PROBLEMA 7 — la fila de un registro CREADO offline (todavía sin
     * sincronizar) solo mostraba la etiqueta "Pendiente de
     * sincronizar", sin ninguna forma de corregirla o cancelarla. Las
     * filas de EDICIONES pendientes sí conservaban los botones reales
     * (porque el registro ya existe, con un id real), pero las de
     * CREACIÓN no podían tener un botón "Editar" real: ese botón
     * necesita una URL .../{id}/edit, y ese id todavía no existe
     * porque el servidor no lo ha asignado (no hay conexión).
     *
     * Solución: la celda de acción de una fila CREAR_x pendiente ahora
     * trae dos botones propios (mismos íconos/estilo que los botones
     * reales — fas fa-edit / far fa-trash-can — pero identificados con
     * "data-sanimax-accion", NO con las clases reales "btn-edit"/
     * "btn-delete", que abren un modal contra el servidor y no
     * aplican aquí):
     *   - "Eliminar": borra esa operación de localStorage
     *     (eliminarOperacion) y quita la fila. Pide confirmación antes
     *     porque no se puede deshacer.
     *   - "Editar": en vez de una pantalla nueva, REABRE el mismo
     *     formulario de crear del módulo (calcularUrlCreate, calculado
     *     a partir de la página actual, igual que el resto de este
     *     archivo — nunca una URL escrita a mano), agregando
     *     "?sanimax_editar_pendiente={id}". Esa página (ya precacheada
     *     por el mecanismo de v9/v10) detecta el parámetro
     *     (prellenarFormularioSiEsEdicionPendiente), rellena el
     *     formulario con lo que ya se había escrito (usando
     *     operacion.datos — los valores crudos, no datosVista, para
     *     que un <select> quede en la opción correcta) y marca el
     *     formulario. Al guardar, guardarFormularioOffline ve esa
     *     marca y llama a la nueva actualizarOperacionPendiente(), que
     *     ACTUALIZA la misma operación (mismo id) en vez de crear una
     *     segunda — así no se duplica la fila.
     * De regalo, las filas de EDICIÓN pendiente también recibieron un
     * botón pequeño para cancelar SOLO esa corrección (vuelve a
     * mostrar el dato real hasta la próxima edición), reutilizando el
     * mismo mecanismo de "Eliminar". El botón "Editar" real de esas
     * filas no se tocó: sigue abriendo el edit/{id} verdadero.
     *
     * Nada de esto cambia rutas, controladores, modelos, la base de
     * datos, sw.js, ni cómo sincronizar() envía las operaciones al
     * servidor (sigue usando exactamente "datos", nunca "datosVista").
     */

    const SANIMAX_VERSION = 'v14-2026-11-05';
    const STORAGE_KEY = 'sanimax_operaciones_pendientes';

    // Fragmento corto y único de la ruta que comparten TODOS los
    // módulos de Control Cargues (los 15). No es de un módulo en
    // particular: es el prefijo del GRUPO completo de rutas
    // ('prefix' => 'control-cargues' en routes/web.php).
    const RUTA_CLAVE = '/control-cargues/';

    // Referencias NATIVAS originales, capturadas ANTES de
    // sobrescribir nada.
    const submitNativo = HTMLFormElement.prototype.submit;
    const requestSubmitNativo = HTMLFormElement.prototype.requestSubmit;
    const assignNativo = window.Location.prototype.assign;
    const replaceNativo = window.Location.prototype.replace;

    // Bandera para el redirect intencional tras guardar offline (ver
    // PROBLEMA 1 más arriba). Mientras está en true, la capa 4 (más
    // abajo) deja pasar la navegación sin importar la URL ni el
    // estado de navigator.onLine, porque somos NOSOTROS quienes la
    // pedimos, no un script externo ni un intento accidental.
    let redirigiendoOffline = false;

    function log() {
        const args = Array.prototype.slice.call(arguments);
        console.debug.apply(console, ['[SANIMAX]'].concat(args));
    }


    /* ==========================================================
     * DETECCIÓN DE MÓDULO / FORMULARIO
     *
     * IMPORTANTE: esFormularioControlCargues() SIEMPRE valida la
     * action del formulario en cuestión, nunca el módulo en el que
     * el usuario está parado. NO asume que "si estoy en una página
     * de control-cargues, todos los formularios de esa página son
     * de ese módulo" — esa página también tiene, por ejemplo, el
     * formulario de logout.
     * ========================================================== */

    function urlEsControlCargues(url) {
        if (!url) return false;
        try {
            const pathname = new URL(url, window.location.origin).pathname;
            return pathname.indexOf(RUTA_CLAVE) !== -1;
        } catch (error) {
            log('no se pudo interpretar la URL', url, error);
            return false;
        }
    }

    function esControlCargues() {
        return window.location.pathname.indexOf(RUTA_CLAVE) !== -1;
    }

    function esFormularioControlCargues(formulario) {
        if (!formulario || formulario.tagName !== 'FORM') return false;
        // formulario.action (propiedad) siempre da la URL absoluta
        // ya resuelta por el navegador, exista o no "/opforce/public"
        // en el HTML original. Nunca usamos getAttribute() para esto.
        return urlEsControlCargues(formulario.action);
    }

    // Nombre del módulo calculado DINÁMICAMENTE a partir de la action
    // real del formulario: el segmento de ruta justo después de
    // RUTA_CLAVE. No hay ninguna lista de módulos en el código.
    function obtenerModulo(url) {
        try {
            const pathname = new URL(url, window.location.origin).pathname;
            const indice = pathname.indexOf(RUTA_CLAVE);
            if (indice === -1) return null;
            const resto = pathname.substring(indice + RUTA_CLAVE.length);
            const segmento = resto.split('/')[0];
            return segmento || null;
        } catch (error) {
            log('no se pudo determinar el módulo de la URL', url, error);
            return null;
        }
    }


    /* ===================== ALMACENAMIENTO LOCAL ===================== */

    function obtenerOperaciones() {
        try {
            const datos = localStorage.getItem(STORAGE_KEY);
            if (!datos) return [];
            const operaciones = JSON.parse(datos);
            return Array.isArray(operaciones) ? operaciones : [];
        } catch (error) {
            console.error('SANIMAX OFFLINE: error leyendo cola', error);
            return [];
        }
    }

    function guardarOperacion(metodo, url, datos, tipo, metodoSpoofed, datosVista) {

        if (!url || !urlEsControlCargues(url)) {
            log('operación bloqueada, URL fuera de control-cargues:', url);
            return null;
        }

        const operaciones = obtenerOperaciones();

        const operacion = {
            id: 'op_' + Date.now() + '_' + Math.floor(Math.random() * 100000),
            tipo: tipo || 'OPERACION',
            modulo: (obtenerModulo(url) || 'desconocido'),
            // Método de TRANSPORTE real (siempre el del <form>, en la
            // práctica "POST"). Es lo que se usa como "type" al
            // sincronizar — nunca el valor de _method.
            metodo: (metodo || 'POST').toUpperCase(),
            // Solo informativo/trazabilidad. El valor real de _method
            // ya viaja dentro de "datos".
            metodoSpoofed: metodoSpoofed || null,
            url: url,
            // "datos": valores CRUDOS del formulario (los mismos que se
            // envían al servidor al sincronizar). NUNCA se usan para
            // mostrar en pantalla los <select> (traen el "value" interno,
            // por ejemplo un ID numérico, no el texto visible).
            datos: datos || {},
            // "datosVista": SOLO para pintar la fila "pendiente" en el
            // listado (ver mostrarPendientesEnListado más abajo). Para
            // cada <select> guarda el TEXTO de la opción elegida en vez
            // de su "value", para que se vea igual que si el registro ya
            // existiera. Nunca se usa para sincronizar.
            datosVista: datosVista || {},
            fecha: new Date().toISOString(),
            intentos: 0,
            estado: 'PENDIENTE'
        };

        // Viaja junto con los demás datos del formulario en CADA intento
        // de sincronización, incluidos los reintentos. Le permite al
        // servidor (ver CcCargueController::store()) detectar si esta
        // MISMA operación offline ya fue procesada antes y evitar crear
        // un registro duplicado, sin importar cuántas veces se reintente
        // el envío.
        operacion.datos['SANIMAX_OP_ID'] = operacion.id;

        operaciones.push(operacion);
        localStorage.setItem(STORAGE_KEY, JSON.stringify(operaciones));

        log('operación guardada localmente', operacion);
        actualizarIndicador();

        return operacion;
    }

    // Actualiza EN EL MISMO LUGAR una operación pendiente que ya
    // existía (en vez de crear una nueva) — se usa cuando el usuario
    // corrige, todavía offline, un registro que había creado antes y
    // que sigue sin sincronizar (ver "Editar" sobre una fila CREAR_x
    // pendiente en mostrarPendientesEnListado). Conserva el mismo
    // "id" de operación, así que en el listado sigue siendo LA MISMA
    // fila pendiente, no una duplicada.
    function actualizarOperacionPendiente(id, metodo, url, datos, tipo, metodoSpoofed, datosVista) {
        const operaciones = obtenerOperaciones();
        const operacion = operaciones.find(function (o) { return o.id === id; });

        if (!operacion) {
            // Ya no está en la cola (por ejemplo, se sincronizó justo
            // antes de guardar la corrección). Para no perder lo que
            // el usuario acaba de escribir, se guarda como una
            // operación NUEVA en vez de descartarla.
            log('la operación pendiente a actualizar ya no existe, se guarda como nueva:', id);
            return guardarOperacion(metodo, url, datos, tipo, metodoSpoofed, datosVista);
        }

        operacion.metodo = (metodo || operacion.metodo || 'POST').toUpperCase();
        operacion.metodoSpoofed = metodoSpoofed || null;
        operacion.url = url;
        operacion.datos = datos || {};
        operacion.datosVista = datosVista || {};
        operacion.fecha = new Date().toISOString();

        // Se conserva el mismo SANIMAX_OP_ID de siempre (misma fila
        // pendiente que se está corrigiendo, no una nueva), ver
        // guardarOperacion().
        operacion.datos['SANIMAX_OP_ID'] = operacion.id;
        // Es una corrección del usuario, no un reintento fallido de
        // sincronización: se reinicia el contador.
        operacion.intentos = 0;

        localStorage.setItem(STORAGE_KEY, JSON.stringify(operaciones));

        log('operación pendiente actualizada (misma fila, sin duplicar)', operacion);
        actualizarIndicador();

        return operacion;
    }

    function eliminarOperacion(id) {
        let operaciones = obtenerOperaciones();
        operaciones = operaciones.filter(function (op) { return op.id !== id; });
        localStorage.setItem(STORAGE_KEY, JSON.stringify(operaciones));
        actualizarIndicador();
    }


    /* ===================== INDICADOR VISUAL ===================== */

    function actualizarIndicador() {

        let indicador = $('#sanimax-offline-indicador');

        if (!indicador.length) {
            $('body').append(
                '<div id="sanimax-offline-indicador" style="' +
                'position:fixed;bottom:20px;left:20px;z-index:99999;' +
                'padding:8px 14px;border-radius:4px;color:#fff;' +
                'font-weight:600;font-size:13px;' +
                'box-shadow:0 2px 6px rgba(0,0,0,.25);"></div>'
            );
            indicador = $('#sanimax-offline-indicador');
        }

        const todasLasOperaciones = obtenerOperaciones();
        const cantidad = todasLasOperaciones.length;
        const cantidadError = todasLasOperaciones.filter(function (op) { return op.estado === 'ERROR'; }).length;
        const cantidadPendiente = cantidad - cantidadError;

        // navigator.onLine es la ÚNICA condición que decide "SIN
        // INTERNET" vs "SINCRONIZANDO": mientras sea false (que es
        // justo lo que DevTools > Network > Offline fuerza), nunca
        // se muestra "SINCRONIZANDO", sin importar cuántas veces se
        // llame esta función ni desde dónde.
        // Con conexión y todo sincronizado no se muestra nada (antes salía «CONECTADO»);
        // solo aparece cuando de verdad importa: sin internet o con registros por sincronizar.
        indicador.show();

        if (!navigator.onLine) {
            indicador.css('background', '#c9302c')
                .text('SIN INTERNET' + (cantidad > 0 ? ' - ' + cantidad + ' pendiente(s)' : ''));
            return;
        }

        // Si hay operaciones marcadas ERROR, el indicador deja de decir
        // "SINCRONIZANDO" para esas: ya no se están reintentando solas,
        // necesitan revisión. Si además quedan otras realmente
        // pendientes (estado PENDIENTE), se siguen mostrando aparte.
        if (cantidadError > 0) {
            indicador.css('background', '#d9534f').text(
                cantidadPendiente > 0
                    ? 'SINCRONIZANDO - ' + cantidadPendiente + ' pendiente(s) · ' + cantidadError + ' con error'
                    : cantidadError + ' pendiente(s) con error - revisar'
            );
            return;
        }

        if (cantidadPendiente > 0) {
            indicador.css('background', '#ec971f')
                .text('SINCRONIZANDO - ' + cantidadPendiente + ' pendiente(s)');
            return;
        }

        indicador.hide().text('');
    }


    /* =================== DATOS DEL FORMULARIO =================== */

    function obtenerDatosFormulario(formulario) {
        const datos = {};
        const formData = new FormData(formulario);
        formData.forEach(function (valor, nombre) {
            if (Object.prototype.hasOwnProperty.call(datos, nombre)) {
                if (!Array.isArray(datos[nombre])) datos[nombre] = [datos[nombre]];
                datos[nombre].push(valor);
            } else {
                datos[nombre] = valor;
            }
        });
        return datos;
    }

    // Versión "para mostrar" de los mismos campos: para un <select>
    // (por ejemplo PLNT_ID, VEHI_TIPO) usa el TEXTO de la opción elegida
    // en vez de su "value" — así la fila "pendiente" del listado (ver
    // mostrarPendientesEnListado) se ve con el mismo texto que vería el
    // usuario si el registro ya existiera en el servidor, en vez de un
    // id numérico interno. Genérico para los 15 módulos: no depende del
    // nombre de ningún campo en particular, solo de qué TIPO de control
    // HTML es cada uno. Nunca se usa para sincronizar (eso sigue usando
    // obtenerDatosFormulario, sin tocar).
    function obtenerDatosVisiblesFormulario(formulario) {
        const datosVisibles = {};
        Array.prototype.forEach.call(formulario.elements, function (campo) {
            if (!campo.name) return;
            let textoVisible;
            if (campo.tagName === 'SELECT') {
                const opcion = campo.options[campo.selectedIndex];
                textoVisible = opcion ? (opcion.text || opcion.value) : campo.value;
            } else if (campo.type === 'checkbox' || campo.type === 'radio') {
                if (!campo.checked) return;
                textoVisible = campo.value;
            } else if (campo.type === 'file') {
                return; // no aplica para mostrar en una celda de tabla
            } else {
                textoVisible = campo.value;
            }
            datosVisibles[campo.name] = textoVisible;
        });
        return datosVisibles;
    }

    function obtenerMetodoTransporte(formulario) {
        return (formulario.getAttribute('method') || 'POST').toUpperCase();
    }

    function obtenerMetodoSpoofed(formulario) {
        const inputMetodo = formulario.querySelector('input[name="_method"]');
        if (inputMetodo && inputMetodo.value) {
            return inputMetodo.value.toUpperCase();
        }
        return null;
    }

    // URL DEL LISTADO a partir de la action del formulario. Se
    // comprobó, módulo por módulo (los 15) y también en los propios
    // modelos (App\Models\Cc*), que la clave primaria de cada uno es
    // un entero autoincremental con nombre propio (VEHI_ID, PROD_ID,
    // CARG_ID, etc. — ninguno usa la placa ni ningún otro campo de
    // texto como llave), así que $model->getKey() en las vistas
    // edit.blade.php siempre es numérico y esta expresión regular es
    // válida para los 15:
    //
    //   crear:  .../control-cargues/{modulo}            (ya es el listado)
    //   editar: .../control-cargues/{modulo}/{id}  ->  .../control-cargues/{modulo}
    function calcularUrlListado(action) {
        try {
            const urlObj = new URL(action, window.location.origin);
            urlObj.pathname = urlObj.pathname.replace(/\/\d+\/?$/, '');
            return urlObj.toString();
        } catch (error) {
            log('no se pudo calcular la URL del listado', action, error);
            return null;
        }
    }

    // URL para CREAR un registro de un módulo dado, calculada a partir
    // de la página ACTUAL (se toma todo lo que hay antes de RUTA_CLAVE
    // más el propio prefijo — así conserva cualquier prefijo real de
    // la instalación, por ejemplo "/opforce/public/..." — y se le
    // agrega "{modulo}/create", que es justo el patrón que registra
    // route_resource() para los 15 módulos). Se usa para reabrir el
    // formulario de crear cuando el usuario pide "Editar" sobre un
    // registro CREAR_x que todavía no se ha sincronizado (ver el botón
    // "editar-pendiente" en mostrarPendientesEnListado).
    function calcularUrlCreate(modulo) {
        try {
            const pathname = window.location.pathname;
            const indice = pathname.indexOf(RUTA_CLAVE);
            if (indice === -1) return null;
            const base = pathname.substring(0, indice + RUTA_CLAVE.length);
            return new URL(base + modulo + '/create', window.location.origin).toString();
        } catch (error) {
            log('no se pudo calcular la URL de crear para el módulo', modulo, error);
            return null;
        }
    }


    // Si la página actual es el formulario de CREAR y su URL trae
    // "?sanimax_editar_pendiente=<id>" (puesto ahí por el botón
    // "Editar" de una fila CREAR_x pendiente, ver más abajo), se
    // rellenan los campos con lo que el usuario ya había escrito y se
    // marca el formulario para que, al guardar, se ACTUALICE esa misma
    // operación en vez de crear una nueva (ver guardarFormularioOffline
    // y actualizarOperacionPendiente). No navega ni cambia la URL: solo
    // lee los datos que ya están en localStorage.
    function prellenarFormularioSiEsEdicionPendiente() {

        let idOperacionPendiente;
        try {
            idOperacionPendiente = new URLSearchParams(window.location.search).get('sanimax_editar_pendiente');
        } catch (error) {
            return;
        }
        if (!idOperacionPendiente) return;

        const operacion = obtenerOperaciones().find(function (op) { return op.id === idOperacionPendiente; });

        if (!operacion) {
            // Ya no existe (por ejemplo, ya se sincronizó, o se borró
            // desde otra pestaña). Se deja el formulario tal cual,
            // vacío, como un "crear" normal.
            log('la operación pendiente a editar ya no existe:', idOperacionPendiente);
            return;
        }

        const formulario = Array.prototype.find.call(
            document.querySelectorAll('form'),
            esFormularioControlCargues
        );
        if (!formulario) return;

        // Aplica los valores guardados sobre el formulario actual.
        // Se ejecuta más de una vez (ver las llamadas más abajo)
        // porque algunos módulos tienen <select> DEPENDIENTES (por
        // ejemplo TERC_ID "Auxiliar" en asistencias-jornadas-cargues,
        // que depende de PLNT_ID "Planta" — ver
        // components/forms/inputs/select.blade.php,
        // window.runSelect2Ajax<Nombre>()). Ese <select> arranca SIN
        // sus opciones reales (se llenan por AJAX cuando cambia su
        // select "padre"), y ese mecanismo se registra en SU PROPIO
        // $(document).ready, empujado a @@stack('scripts') en
        // layouts/plane.blade.php — que corre DESPUÉS del
        // $(document).ready de este archivo (offline-sync.blade.php
        // se incluye antes de @@stack('scripts')). Si solo se
        // aplicara una vez y de forma síncrona, el valor del <select>
        // dependiente se perdería (la opción todavía no existe en
        // ese momento) aunque el resto del formulario sí quedara
        // bien. Los campos normales (sin AJAX de por medio) quedan
        // igual de rápido que antes: la función es idempotente, así
        // que repetirla no cambia nada para ellos.
        function aplicarValoresGuardados() {
            Object.keys(operacion.datos).forEach(function (nombre) {
                // "_token"/"_method" son del formulario ACTUAL (recién
                // generado por Laravel), nunca los que quedaron
                // guardados de la vez anterior.
                if (nombre === '_token' || nombre === '_method') return;

                const valor = operacion.datos[nombre];
                const campos = formulario.querySelectorAll('[name="' + nombre + '"]');

                campos.forEach(function (campo) {
                    // Si este campo vive dentro de un contenedor
                    // oculto con la clase "hide" (ver
                    // components/forms/input.blade.php, prop
                    // :hidden — hoy solo la usa Hora Fin en
                    // Novedades: oculta al Crear, visible al
                    // Editar), pero SÍ tiene un valor guardado en
                    // esta operación pendiente, se revela. Es la
                    // única forma confiable de mostrarlo al editar
                    // un pendiente offline: el HTML que sirve el
                    // Service Worker para ".../create" es SIEMPRE
                    // el mismo cacheado sin conexión, sin importar
                    // el query string "sanimax_editar_pendiente"
                    // — no se puede confiar en un condicional de
                    // Blade evaluado en el servidor para esto.
                    const contenedorOculto = campo.closest('.hide');
                    if (contenedorOculto) {
                        contenedorOculto.classList.remove('hide');
                    }

                    if (campo.type === 'checkbox' || campo.type === 'radio') {
                        campo.checked = (String(campo.value) === String(valor));
                    } else if (campo.tagName === 'SELECT') {
                        // Solo se asigna si la opción YA existe en este
                        // <select> en este momento. Si es un select
                        // dependiente que todavía no recibió su AJAX,
                        // se deja para el siguiente reintento en vez
                        // de asignar un valor que el navegador de
                        // todas formas ignoraría (dejando el <select>
                        // en blanco silenciosamente).
                        const existeOpcion = Array.prototype.some.call(
                            campo.options,
                            function (opcion) { return String(opcion.value) === String(valor); }
                        );
                        if (existeOpcion) campo.value = valor;
                    } else {
                        campo.value = valor;
                    }
                    // Para que cualquier listener "input"/"change" que ya
                    // tenga el formulario (por ejemplo el que copia
                    // VEHI_PLACA a VEHI_DESCRIPCION, o el que dispara la
                    // carga AJAX de un <select> dependiente) reaccione
                    // igual que si el usuario lo hubiera escrito/elegido
                    // él mismo.
                    campo.dispatchEvent(new Event('input', { bubbles: true }));
                    campo.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });
        }

        // Refuerzo para <select> DEPENDIENTES (Auxiliar,
        // Responsable, etc. — ver
        // components/forms/inputs/select.blade.php, prop
        // :dependiente). Los 3 reintentos de abajo adivinan un
        // tiempo fijo (600ms/1500ms); si el AJAX del select
        // dependiente responde antes o después de eso, el valor
        // se pierde en silencio — justo lo que pasaba con
        // "Auxiliar" en Novedades: el AJAX de
        // auxiliares-por-planta ya respondía bien offline
        // (precacheado), pero no siempre a tiempo para uno de
        // esos dos instantes fijos.
        //
        // select2-dependiente.js (fillDropDownAjax, función
        // actualizarHijo) SÍ avisa el momento real en que termina
        // de llenar las opciones: dispara un evento jQuery propio,
        // "dropdown-filled", justo después de agregarlas (y justo
        // ANTES de limpiar el valor a "" con
        // $selectHijo.val([]).trigger('change')). Aquí se escucha
        // ese evento, una sola vez por <select> con valor
        // guardado, y se aplica el valor DESPUÉS de que ya existan
        // las opciones — sin adivinar ningún tiempo. En un
        // <select> que no es dependiente este evento nunca se
        // dispara, así que no hace nada (no afecta a los demás
        // campos ni a otros módulos).
        Array.prototype.forEach.call(formulario.querySelectorAll('select'), function (campoSelect) {
            const nombre = campoSelect.name;
            if (!nombre || !(nombre in operacion.datos)) return;
            const valorGuardado = operacion.datos[nombre];

            $(campoSelect).on('dropdown-filled.sanimaxOffline', function () {
                const existeOpcion = Array.prototype.some.call(
                    campoSelect.options,
                    function (opcion) { return String(opcion.value) === String(valorGuardado); }
                );
                if (existeOpcion) {
                    campoSelect.value = valorGuardado;
                    campoSelect.dispatchEvent(new Event('input', { bubbles: true }));
                    campoSelect.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
        });

        // 1ª pasada: inmediata (rellena todo lo que no depende de AJAX,
        // y dispara el "change" que le pide al select "padre" que
        // arranque la carga AJAX de su dependiente).
        aplicarValoresGuardados();

        // 2ª y 3ª pasada: después de darle tiempo al mecanismo de
        // selects dependientes (arriba) de instalarse y de recibir la
        // respuesta AJAX de su select "padre". Se repite dos veces
        // por si la cadena tiene más de un nivel (un dependiente de
        // otro dependiente).
        setTimeout(aplicarValoresGuardados, 600);
        setTimeout(aplicarValoresGuardados, 1500);

        formulario.setAttribute('data-sanimax-operacion-pendiente-id', operacion.id);

        if (!document.getElementById('sanimax-aviso-editando-pendiente')) {
            const aviso = document.createElement('div');
            aviso.id = 'sanimax-aviso-editando-pendiente';
            aviso.style.cssText =
                'background:#fff3cd; border:1px solid #ffe8a1; color:#8a6d3b; ' +
                'padding:10px 14px; border-radius:4px; margin-bottom:15px; font-weight:600;';
            aviso.textContent =
                'Estás corrigiendo un registro que todavía no se ha sincronizado con el servidor. ' +
                'Al guardar, se actualizará ese mismo registro pendiente (no se creará uno nuevo).';
            formulario.parentNode.insertBefore(aviso, formulario);
        }

        log('formulario prellenado con la operación pendiente', operacion.id);
    }


    /* ================ GUARDAR OFFLINE (NO NAVEGA) ================ */

    function guardarFormularioOffline(formulario) {

        const action = formulario.action;
        const modulo = obtenerModulo(action) || 'registro';

        const metodoTransporte = obtenerMetodoTransporte(formulario);
        const metodoSpoofed = obtenerMetodoSpoofed(formulario);
        const datos = obtenerDatosFormulario(formulario);
        const datosVista = obtenerDatosVisiblesFormulario(formulario);

        const tipo =
            (metodoSpoofed ? 'EDITAR_' : 'CREAR_') +
            modulo.toUpperCase().replace(/-/g, '_');

        // Si este formulario es el de "crear" REABIERTO para corregir
        // un registro pendiente (ver prellenarFormularioSiEsEdicionPendiente
        // y el botón "Editar" de mostrarPendientesEnListado), el
        // atributo "data-sanimax-operacion-pendiente-id" indica CUÁL
        // operación hay que actualizar en vez de crear una nueva.
        const idOperacionPendiente = formulario.getAttribute('data-sanimax-operacion-pendiente-id');

        const operacion = idOperacionPendiente
            ? actualizarOperacionPendiente(
                idOperacionPendiente,
                metodoTransporte,
                action,
                datos,
                tipo,
                metodoSpoofed,
                datosVista
            )
            : guardarOperacion(
                metodoTransporte,
                action,
                datos,
                tipo,
                metodoSpoofed,
                datosVista
            );

        if (!operacion) {
            alert('No fue posible guardar el registro offline.');
            formulario.removeAttribute('data-sanimax-procesando');
            return false;
        }

        formulario.setAttribute('data-sanimax-offline-procesado', 'true');

        alert(
            'SIN INTERNET\n\n' +
            'El registro de "' + modulo + '" fue guardado localmente (' + tipo + ').\n\n' +
            'Cuando vuelva la conexión, se sincronizará automáticamente.'
        );

        const botones = formulario.querySelectorAll('button[type="submit"], input[type="submit"]');
        botones.forEach(function (boton) { boton.disabled = true; });

        formulario.removeAttribute('data-sanimax-procesando');
        actualizarIndicador();

        // REDIRECCIÓN AL LISTADO DEL MISMO MÓDULO (ver PROBLEMA 1 en
        // el encabezado del archivo). La operación YA quedó escrita
        // en localStorage arriba (localStorage es por ORIGEN, no por
        // página: navegar a otra URL del mismo sitio no la borra).
        //
        // "redirigiendoOffline = true" le avisa a la capa 4 (el
        // guardia de navegación, más abajo) que esta navegación es
        // intencional, para que la deje pasar. Con eso ya resuelto,
        // usamos la forma ESTÁNDAR window.location.assign(url) — una
        // llamada de método normal, no un truco con .call() sobre una
        // referencia nativa — así que funciona igual exista o no la
        // capa 4, y exista o no haya podido instalarse.
        const urlListado = calcularUrlListado(action);

        if (!urlListado) {
            log('no se pudo calcular el listado; se permanece en la página');
            return true;
        }

        redirigiendoOffline = true;

        // Por si la navegación no llegara a completarse (el usuario
        // cancela, alguna extensión del navegador la interrumpe,
        // etc.), no dejamos la bandera bloqueada para siempre.
        setTimeout(function () { redirigiendoOffline = false; }, 4000);

        log('redirigiendo al listado de "' + modulo + '" tras guardado offline:', urlListado);

        try {
            window.location.assign(urlListado);
        } catch (errorAssign) {
            console.error('[SANIMAX] window.location.assign() falló al redirigir tras guardado offline:', errorAssign);
            try {
                window.location.href = urlListado;
            } catch (errorHref) {
                console.error('[SANIMAX] window.location.href tampoco pudo redirigir:', errorHref);
            }
        }

        return true;
    }


    /* =================== COMPROBAR CONEXIÓN REAL =================== */

    function comprobarConexionReal() {

        return new Promise(function (resolve) {

            if (!navigator.onLine) {
                resolve(false);
                return;
            }

            const controlador = new AbortController();
            const timeout = setTimeout(function () {
                controlador.abort();
            }, 2000);

            fetch(window.location.href, {
                method: 'HEAD',
                cache: 'no-store',
                signal: controlador.signal
            })
                .then(function () {
                    clearTimeout(timeout);
                    resolve(true);
                })
                .catch(function (error) {
                    clearTimeout(timeout);
                    resolve(error && error.name === 'AbortError' ? true : false);
                });

        });

    }


    /* ======================= PROCESAR ENVÍO ======================= */

    async function procesarEnvio(formulario, evento) {

        if (!formulario || !esFormularioControlCargues(formulario)) {
            return;
        }

        if (formulario.getAttribute('data-sanimax-offline-procesado') === 'true') {
            log('formulario ya guardado offline, se ignora reintento');
            return;
        }

        if (formulario.getAttribute('data-sanimax-procesando') === 'true') {
            log('ya se está procesando este formulario, se ignora');
            return;
        }

        formulario.setAttribute('data-sanimax-procesando', 'true');

        if (evento) {
            evento.preventDefault();
            evento.stopPropagation();
            evento.stopImmediatePropagation();
        }

        const conectado = await comprobarConexionReal();

        if (conectado) {
            log('conexión confirmada, enviando formulario de forma NATIVA');
            formulario.removeAttribute('data-sanimax-procesando');
            submitNativo.call(formulario);
            return;
        }

        log('sin conexión real, guardando localmente');
        guardarFormularioOffline(formulario);
    }


    /* CAPA 1: evento 'submit' en captura sobre document. */

    document.addEventListener('submit', function (e) {
        const formulario = e.target;
        if (!formulario || formulario.tagName !== 'FORM') return;
        if (!esFormularioControlCargues(formulario)) return;

        log('evento submit capturado, action =', formulario.action);
        procesarEnvio(formulario, e);
    }, true);


    /* CAPA 2: click en captura sobre document, para botones que NO
     * son type="submit". */

    document.addEventListener('click', function (e) {

        const boton = e.target && e.target.closest(
            'button, input[type="submit"], input[type="button"]'
        );
        if (!boton) return;

        const formulario = boton.form || boton.closest('form');
        if (!esFormularioControlCargues(formulario)) return;

        const texto = (
            boton.innerText || boton.value || boton.getAttribute('title') || ''
        ).trim().toLowerCase();

        const esBotonDeEnvio =
            boton.type === 'submit' ||
            ['guardar', 'actualizar', 'registrar', 'crear', 'enviar']
                .some(function (palabra) { return texto.indexOf(palabra) !== -1; });

        if (!esBotonDeEnvio) return;

        log('click capturado sobre botón de envío:', texto || '(sin texto)');

        e.preventDefault();
        e.stopPropagation();
        e.stopImmediatePropagation();

        procesarEnvio(formulario, null);

    }, true);


    /* ===================================================================
     * BOTONES "Editar"/"Eliminar" DE LAS FILAS PENDIENTES (ver
     * mostrarPendientesEnListado). Deliberadamente NO usan las clases
     * reales "btn-edit"/"btn-delete" (esas ya tienen su propio
     * manejador global que abre un modal y hace una petición real
     * contra el servidor — no aplica a un registro que ni siquiera
     * existe todavía ahí). Se identifican por el atributo
     * "data-sanimax-accion", propio de este archivo.
     * =================================================================== */

    document.addEventListener('click', function (e) {

        const boton = e.target && e.target.closest('[data-sanimax-accion]');
        if (!boton) return;

        const accion = boton.getAttribute('data-sanimax-accion');
        const idOperacion = boton.getAttribute('data-sanimax-operacion-id');
        if (!idOperacion) return;

        if (accion === 'eliminar-pendiente') {

            e.preventDefault();
            e.stopPropagation();

            if (!confirm('¿Eliminar este registro pendiente?\n\nTodavía no se ha enviado al servidor. Esta acción no se puede deshacer.')) {
                return;
            }

            eliminarOperacion(idOperacion);

            // Feedback inmediato (no hace falta esperar al próximo
            // "draw.dt"): se quita la fila ya mismo si sigue en el DOM.
            const fila = boton.closest('tr[data-sanimax-pendiente]');
            if (fila && fila.parentNode) fila.parentNode.removeChild(fila);

            return;
        }

        if (accion === 'editar-pendiente') {

            e.preventDefault();
            e.stopPropagation();

            const operacion = obtenerOperaciones().find(function (op) { return op.id === idOperacion; });

            if (!operacion) {
                alert('Este registro pendiente ya no existe (puede que ya se haya sincronizado). Se va a actualizar el listado.');
                if (window.tbIndex && window.tbIndex.ajax && typeof window.tbIndex.ajax.reload === 'function') {
                    window.tbIndex.ajax.reload(null, false);
                }
                return;
            }

            const urlCrear = calcularUrlCreate(operacion.modulo);

            if (!urlCrear) {
                alert('No fue posible abrir el formulario para editar este registro pendiente.');
                return;
            }

            // Igual que en guardarFormularioOffline: se avisa a la
            // Capa 4 (guardia de navegación) que esta navegación es
            // intencional, para que no la bloquee estando offline.
            redirigiendoOffline = true;
            setTimeout(function () { redirigiendoOffline = false; }, 4000);

            window.location.assign(urlCrear + '?sanimax_editar_pendiente=' + encodeURIComponent(idOperacion));

            return;
        }

    }, true);


    /* CAPA 3: HTMLFormElement.prototype.submit / requestSubmit. */

    HTMLFormElement.prototype.submit = function () {
        const formulario = this;
        if (!esFormularioControlCargues(formulario)) {
            return submitNativo.call(formulario);
        }
        log('form.submit() interceptado por código');
        procesarEnvio(formulario, null);
    };

    if (requestSubmitNativo) {
        HTMLFormElement.prototype.requestSubmit = function () {
            const formulario = this;
            if (!esFormularioControlCargues(formulario)) {
                return requestSubmitNativo.apply(formulario, arguments);
            }
            log('form.requestSubmit() interceptado por código');
            procesarEnvio(formulario, null);
        };
    }


    /* ===================================================================
     * CAPA 4 (red de seguridad adicional): navegación explícita vía
     * window.location.assign/replace/href mientras se está offline.
     *
     * "redirigiendoOffline" (declarada arriba) es la salida explícita
     * para NUESTRA propia redirección tras guardar offline — no es un
     * bypass oculto, es la propia capa la que decide dejarla pasar.
     * =================================================================== */

    try {

        const hrefDescriptor = Object.getOwnPropertyDescriptor(
            window.Location.prototype, 'href'
        );

        function navegacionBloqueadaOffline(url) {
            if (redirigiendoOffline) return false;
            return !navigator.onLine && urlEsControlCargues(url);
        }

        window.Location.prototype.assign = function (url) {
            if (navegacionBloqueadaOffline(url)) {
                log('navegación por location.assign() bloqueada offline:', url);
                return;
            }
            return assignNativo.call(this, url);
        };

        window.Location.prototype.replace = function (url) {
            if (navegacionBloqueadaOffline(url)) {
                log('navegación por location.replace() bloqueada offline:', url);
                return;
            }
            return replaceNativo.call(this, url);
        };

        if (hrefDescriptor && hrefDescriptor.configurable && hrefDescriptor.set) {
            Object.defineProperty(window.Location.prototype, 'href', {
                configurable: true,
                enumerable: hrefDescriptor.enumerable,
                get: hrefDescriptor.get,
                set: function (url) {
                    if (navegacionBloqueadaOffline(url)) {
                        log('navegación por location.href = ... bloqueada offline:', url);
                        return;
                    }
                    return hrefDescriptor.set.call(this, url);
                }
            });
        }

        log('capa 4 (guardia de navegación) instalada correctamente');

    } catch (error) {
        // Si el navegador no permite redefinir Location.prototype, no
        // pasa nada grave: el redirect de guardarFormularioOffline()
        // ya no depende de esta capa para funcionar (ver PROBLEMA 1).
        log('capa 4 no se pudo instalar (no crítico):', error && error.message);
    }


    /* ======================= SINCRONIZACIÓN =======================
     *
     * Recorre la cola sin importar el módulo de cada operación.
     * Procesa en orden (FIFO) y si una falla, NO borra las demás.
     * ================================================================ */

    const INTENTOS_MAXIMOS = 10;

    function registrarIntento(operacion, httpStatus) {
        const operaciones = obtenerOperaciones();
        const encontrada = operaciones.find(function (o) { return o.id === operacion.id; });
        if (encontrada) {
            encontrada.intentos = (encontrada.intentos || 0) + 1;
            encontrada.ultimoErrorHttp = httpStatus || null;
            if (encontrada.intentos >= INTENTOS_MAXIMOS) {
                encontrada.estado = 'ERROR';
                encontrada.ultimoError = 'No se pudo sincronizar tras ' + INTENTOS_MAXIMOS + ' intentos (HTTP ' + httpStatus + ')';
            }
            localStorage.setItem(STORAGE_KEY, JSON.stringify(operaciones));
        }
        actualizarIndicador();
    }

    // NUEVA - para errores de validacion/negocio (HTTP 200, status:'ERR'):
    // reintentar con los mismos datos no serviria de nada, asi que se
    // marca de una vez en vez de seguir intentando en silencio.
    function marcarComoError(id, mensaje) {
        const operaciones = obtenerOperaciones();
        const encontrada = operaciones.find(function (o) { return o.id === id; });
        if (encontrada) {
            encontrada.estado = 'ERROR';
            encontrada.ultimoError = mensaje;
            localStorage.setItem(STORAGE_KEY, JSON.stringify(operaciones));
        }
        actualizarIndicador();
    }

    let sincronizandoAhora = false;

    function sincronizar() {

        if (!esControlCargues()) return;

        // Primero navigator.onLine: si es false (DevTools Offline lo
        // fuerza a false), no se intenta sincronizar bajo ninguna
        // circunstancia, sin importar cuántas operaciones haya en
        // cola. Esto es lo único que decide si se sincroniza o no.
        if (!navigator.onLine) {
            actualizarIndicador();
            return;
        }

        // SEGURO CONTRA SINCRONIZACIONES EN PARALELO: sincronizar() se
        // dispara desde varios sitios (el $(function(){...}) de carga
        // de página, el evento 'online', y su propia llamada
        // recursiva). Si dos de esas llamadas caen casi al mismo
        // tiempo, ambas podían tomar la MISMA operación pendiente
        // (el borrado de la cola solo pasa DESPUÉS de que el
        // servidor responde) y enviarla dos veces, creando un
        // registro duplicado. Con este seguro, mientras ya hay un
        // envío en curso, cualquier llamada adicional no hace nada.
        if (sincronizandoAhora) {
            log('ya hay una sincronización en curso, se ignora esta llamada');
            return;
        }

        // CANDADO ENTRE PESTAÑAS: el seguro de arriba solo sirve dentro
        // de UNA pestaña. Con varias pestañas de Control Cargues abiertas,
        // al volver internet TODAS disparaban sincronizar() a la vez sobre
        // la MISMA cola (localStorage es compartido) y enviaban la misma
        // operación 2 o más veces -> cargue, auxiliares, productos y lotes
        // duplicados. navigator.locks deja que solo UNA pestaña sincronice;
        // las demás no hacen nada.
        if (navigator.locks && typeof navigator.locks.request === 'function' && !window.__sanimaxDentroCandado) {
            navigator.locks.request('sanimax-sincronizar', { ifAvailable: true }, function (candado) {
                if (!candado) {
                    log('otra pestaña ya está sincronizando, esta no envía nada');
                    return;
                }
                return new Promise(function (liberar) {
                    window.__sanimaxLiberarCandado = liberar;
                    window.__sanimaxDentroCandado = true;
                    sincronizar();
                    window.__sanimaxDentroCandado = false;
                    // Si no había nada que enviar, se libera de una vez.
                    if (!sincronizandoAhora) {
                        window.__sanimaxLiberarCandado = null;
                        liberar();
                    }
                });
            });
            return;
        }

        // Solo se intentan las que siguen en estado PENDIENTE. Las
        // marcadas ERROR (fallo de validación/negocio confirmado, o
        // se agotaron los reintentos) NO se reintentan solas: quedan
        // visibles en el listado para que el usuario las revise o
        // las corrija manualmente. Esto es lo que evita que una sola
        // operación problemática bloquee indefinidamente a todas las
        // demás, de cualquier módulo, que vengan detrás en la cola.
        const operacion = obtenerOperaciones().find(function (op) {
            return (op.estado || 'PENDIENTE') === 'PENDIENTE';
        });

        actualizarIndicador();

        if (!operacion) return;

        sincronizandoAhora = true;

        log('intentando sincronizar', operacion);

        $.ajax({
            url: operacion.url,
            type: operacion.metodo,
            data: operacion.datos,
            cache: false,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            success: function (response, textStatus, xhr) {

                // Éxito real: código HTTP 2xx/3xx Y, si el cuerpo trae
                // "status" (como lo hace Controller.php::return() en
                // peticiones ajax), que sea 'OK'. Un HTTP 200 con
                // status:'ERR' (por ejemplo una validación que falló)
                // NUNCA se trata como éxito.
                const huboExito =
                    xhr.status >= 200 && xhr.status < 400 &&
                    (!response || typeof response.status === 'undefined' || response.status === 'OK');

                if (huboExito) {
                    log('operación sincronizada', operacion);
                    eliminarOperacion(operacion.id);

                    // Si estamos sobre el listado de este mismo módulo,
                    // se recarga la tabla desde el servidor (sin mover
                    // al usuario de página, "reload(null, false)") para
                    // que la fila "Pendiente de sincronizar" sea
                    // reemplazada por el dato real ya guardado. Si no
                    // hay tabla en esta página (o es de otro módulo),
                    // no hace nada.
                    if (
                        window.tbIndex &&
                        window.tbIndex.ajax &&
                        typeof window.tbIndex.ajax.reload === 'function' &&
                        obtenerModulo(window.location.href) === operacion.modulo
                    ) {
                        window.tbIndex.ajax.reload(null, false);
                    }
                } else {
                    // HTTP 200 pero status:'ERR' -> error de validación
                    // o de negocio real: reintentar con los mismos datos
                    // no serviría de nada, así que se marca de una vez
                    // en vez de seguir el registro de intentos normal.
                    const mensaje = (response && response.msg) ? response.msg : 'Error de validación al sincronizar';
                    log('operación rechazada por el servidor (no se reintentará sola)', operacion, mensaje);
                    marcarComoError(operacion.id, mensaje);
                }

                // Sigue con la siguiente operación pendiente de la cola
                // SIEMPRE, haya habido éxito o error de validación.
                sincronizandoAhora = false;
                if (window.__sanimaxLiberarCandado) { const l = window.__sanimaxLiberarCandado; window.__sanimaxLiberarCandado = null; l(); }
                setTimeout(sincronizar, 200);
            },
            error: function (xhr) {
                log('todavía no se puede sincronizar', xhr.status);
                registrarIntento(operacion, xhr.status);

                // Un error de transporte (419/401/403/500/red) tampoco
                // detiene la cola: se sigue con la siguiente operación.
                // Esta misma operación seguirá PENDIENTE (o pasará a
                // ERROR si ya alcanzó INTENTOS_MAXIMOS) y se reintentará
                // en la próxima pasada de sincronización.
                sincronizandoAhora = false;
                if (window.__sanimaxLiberarCandado) { const l = window.__sanimaxLiberarCandado; window.__sanimaxLiberarCandado = null; l(); }
                setTimeout(sincronizar, 200);
            }
        });
    }


    /* ============ PRECACHÉ EN SEGUNDO PLANO (PROBLEMA 2) ============
     *
     * window.SANIMAX_PRECACHE_URLS lo llena Laravel (ver el bloque
     * @@php al inicio de este archivo .blade.php) con las URLs REALES
     * de index y create de los módulos a los que el usuario ACTUAL
     * tiene permiso — el propio @@php ya excluye, con el mismo
     * mecanismo de autorización de Laravel/Spatie, cualquier módulo
     * al que no tenga acceso (ver el comentario "FILTRO DE
     * AUTORIZACIÓN" al inicio del archivo). El JS de aquí abajo no
     * vuelve a decidir permisos: solo recorre la lista que ya llegó
     * filtrada.
     *
     * Cada fetch() es una petición GET normal, interceptada por el
     * mismo Service Worker (public/sw.js) que ya cachea cualquier GET
     * de Control Cargues: el resultado en caché es idéntico a si el
     * usuario hubiera abierto esa página manualmente. El catch() que
     * sigue es solo para fallas de RED (por ejemplo, quedar offline a
     * mitad del precaché) — no para taparse errores de autorización,
     * que ya no deberían ocurrir porque la lista viene filtrada desde
     * el servidor.
     *
     * PRECACHE_INTERVAL_MIN_MS evita ejecutar el precaché dos veces
     * seguidas en poco tiempo. Esto es lo que producía el "aparece dos
     * veces" que reportaste: la función se dispara tanto al cargar la
     * página como al recuperar la conexión (evento 'online'), y si
     * ambos ocurren cerca uno del otro en la misma sesión de pruebas
     * (por ejemplo, alternando Online/Offline en DevTools mientras se
     * prueba), cada URL terminaba pidiéndose dos veces. No había
     * ninguna ruta duplicada en Laravel (se confirmó: cada módulo se
     * registra una sola vez en routes/web.php) — era el propio JS
     * disparando el precaché más de una vez.
     * ================================================================ */

    let ultimaEjecucionPrecache = 0;
    const PRECACHE_INTERVAL_MIN_MS = 30000;

    /* ============ LIMITADOR DE CONCURRENCIA PARA EL PRECACHÉ ============
     *
     * PROBLEMA REAL REPORTADO: al entrar a una pantalla de Control
     * Cargues, las funciones de precaché de abajo pueden terminar
     * disparando, TODAS A LA VEZ y sin ningún límite, cientos de
     * fetch() (una por módulo, una por cada opción de planta de cada
     * <select> dependiente, una por cada fila "Editar" visible en el
     * listado...). El navegador solo permite un número limitado de
     * conexiones simultáneas al mismo sitio: cuando se satura con
     * todo este precaché, una petición real del usuario (por ejemplo
     * Guardar un formulario) queda atrapada detrás y termina
     * fallando por saturación de red -- el Service Worker interpreta
     * ese fallo como "sin internet" (ver public/sw.js) y el guardado
     * nunca llega al servidor, aunque sí haya conexión.
     *
     * SOLUCIÓN: en vez de que cada función de precaché dispare sus
     * fetch() directamente, las encola aquí. Esta cola solo deja
     * correr PRECACHE_CONCURRENCIA_MAX peticiones de precaché a la
     * vez; el resto espera su turno, dejando siempre cupo de conexión
     * libre para las peticiones reales del usuario. No cambia QUÉ se
     * precachea ni la lógica propia de cada fetch (sigue siendo la
     * misma función .then()/.catch() de siempre) -- solo CUÁNDO se
     * dispara cada una.
     * ====================================================================*/
    const PRECACHE_CONCURRENCIA_MAX = 3;
    let precacheEnVuelo = 0;
    const precacheCola = [];

    function precacheEncolar(tarea) {
        precacheCola.push(tarea);
        precacheProcesarCola();
    }

    function precacheProcesarCola() {
        while (precacheEnVuelo < PRECACHE_CONCURRENCIA_MAX && precacheCola.length) {
            const tarea = precacheCola.shift();
            precacheEnVuelo++;

            tarea().finally(function () {
                precacheEnVuelo--;
                precacheProcesarCola();
            });
        }
    }

    function precachearRutasControlCargues() {

        if (!navigator.onLine) return;

        const ahora = Date.now();
        if (ahora - ultimaEjecucionPrecache < PRECACHE_INTERVAL_MIN_MS) {
            log('precaché omitido: ya se ejecutó hace menos de 30s');
            return;
        }
        ultimaEjecucionPrecache = ahora;

        const urls = Array.isArray(window.SANIMAX_PRECACHE_URLS)
            ? window.SANIMAX_PRECACHE_URLS
            : [];

        if (!urls.length) return;

        log('precacheando en segundo plano ' + urls.length + ' URL(s) de índice/crear autorizadas...');

        urls.forEach(function (url) {
            precacheEncolar(function () {
                return fetch(url, { credentials: 'same-origin', cache: 'reload' })
                    .then(function () {
                        log('precacheado:', url);
                    })
                    .catch(function (error) {
                        // No crítico: si esta URL en particular no se pudo
                        // precachear (permisos, módulo deshabilitado, etc.),
                        // no afecta a las demás ni al resto del sistema.
                        log('no se pudo precachear (no crítico):', url, error && error.message);
                    });
            });
        });
    }


    /* ============ PRECACHÉ DE SELECTS DEPENDIENTES (AJAX) ============
     *
     * PROBLEMA REAL REPORTADO: en Novedades, offline, al elegir la
     * Planta "Amagá" el <select> "Auxiliar" queda vacío porque su
     * opción se llena por AJAX (ver
     * components/forms/inputs/select.blade.php, prop :dependiente, y
     * public/assets/scripts/select2/select2-dependiente.js, función
     * fillDropDownAjax) contra una URL como
     * ".../auxiliares-por-planta?id=2" — y ese GET nunca se había
     * pedido antes con Internet, así que public/sw.js no tenía nada
     * en caché para ESA combinación exacta de URL+query string
     * (sí para "?id=1" si esa planta ya se había elegido alguna vez
     * estando online — de ahí que "Cibaté sí muestre auxiliares").
     *
     * Esto también explica por qué, al reabrir una operación
     * pendiente para editar, el campo "Auxiliar" queda vacío:
     * prellenarFormularioSiEsEdicionPendiente() (más abajo) ya
     * reintenta 3 veces y ya verifica que la opción exista antes de
     * asignarla — pero si el AJAX de ese <select> dependiente nunca
     * tuvo éxito (por no estar cacheado), nunca va a existir ninguna
     * opción que asignar, sin importar cuántas veces se reintente.
     * Por eso este precaché resuelve los dos síntomas reportados sin
     * tocar prellenarFormularioSiEsEdicionPendiente(),
     * aplicarValoresGuardados(), actualizarOperacionPendiente() ni
     * eliminarOperacion().
     *
     * CÓMO SE DETECTAN los <select> dependientes de la página actual,
     * sin ninguna lista de módulos ni de plantas escrita a mano: se
     * agregaron dos atributos "data-*" en
     * components/forms/inputs/select.blade.php que ya vienen
     * resueltos por PHP con los mismos datos que usa
     * window.runSelect2Ajax<Nombre>() para armar su llamada AJAX real
     * (la URL exacta calculada con url(), y el id del <select>
     * "padre"). Este código SOLO LEE esos atributos: no vuelve a
     * calcular ninguna URL ni depende de ningún nombre de módulo.
     *
     * Por cada <select> dependiente visible se recorren las <option>
     * de su <select> padre (ya están en el DOM: son la lista completa
     * de plantas, no solo la elegida) y se precachea la respuesta
     * para CADA una — así, sin importar qué Planta elija el usuario
     * mientras esté offline, su lista de Auxiliares ya está en caché.
     * El fetch() es un GET normal, interceptado por el mismo
     * public/sw.js que YA guarda en caché cualquier GET de Control
     * Cargues que responda bien (líneas ~556-580): no fue necesario
     * tocar sw.js para esto.
     * ================================================================ */

    const urlsDependientesPrecacheadas = new Set();

function precachearPersonalAsistenciaOffline() {
    if (!navigator.onLine) return;
    if (!esControlCargues()) return;

    // Esta precarga solo aplica al módulo de asistencias.
    if (window.location.pathname.indexOf('/asistencias-jornadas-cargues') === -1) {
        return;
    }

    const selectPlanta = document.querySelector('[name="PLNT_ID"]');

    if (!selectPlanta) return;

    const urlBase =
        '/gestion-operativa/control-cargues/asistencias-jornadas-cargues/auxiliares-por-planta';

    Array.prototype.forEach.call(selectPlanta.options, function (opcion) {
        const plantaId = opcion.value;

        if (!plantaId) return;

        ['AUXILIAR', 'ADMINISTRATIVO'].forEach(function (tipoPersonal) {
            const urlCompleta =
                urlBase +
                '?id=' + encodeURIComponent(plantaId) +
                '&tipo_personal=' + encodeURIComponent(tipoPersonal);

            if (urlsDependientesPrecacheadas.has(urlCompleta)) return;

            urlsDependientesPrecacheadas.add(urlCompleta);

            precacheEncolar(function () {
                return fetch(urlCompleta, {
                    credentials: 'same-origin',
                    cache: 'reload'
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('HTTP ' + response.status);
                        }

                        log('personal de asistencia precacheado:', urlCompleta);
                    })
                    .catch(function (error) {
                        urlsDependientesPrecacheadas.delete(urlCompleta);

                        log(
                            'no se pudo precachear personal de asistencia (no crítico):',
                            urlCompleta,
                            error && error.message
                        );
                    });
            });
        });
    });
}


function precachearDependientesVisibles() {

    if (!navigator.onLine) return;
    if (!esControlCargues()) return;

    // Precarga específica del personal de asistencia.
    // Se ejecuta antes de comprobar los selects genéricos.
    precachearPersonalAsistenciaOffline();

    const selectsDependientes = document.querySelectorAll(
        '[data-sanimax-dependiente-url]'
    );

    if (!selectsDependientes.length) return;

    selectsDependientes.forEach(function (selectHijo) {

        const url = selectHijo.getAttribute('data-sanimax-dependiente-url');
        const idPadre = selectHijo.getAttribute('data-sanimax-dependiente-padre');

        if (!url || !idPadre) return;

        const selectPadre = document.getElementById(idPadre);
        if (!selectPadre) return;

        Array.prototype.forEach.call(selectPadre.options, function (opcion) {

            const valor = opcion.value;
            if (!valor) return;

            const urlCompleta = url + '?id=' + encodeURIComponent(valor);

            if (urlsDependientesPrecacheadas.has(urlCompleta)) return;

            urlsDependientesPrecacheadas.add(urlCompleta);

            precacheEncolar(function () {
                return fetch(urlCompleta, {
                    credentials: 'same-origin',
                    cache: 'reload'
                })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('HTTP ' + response.status);
                        }

                        log('dependiente precacheado:', urlCompleta);
                    })
                    .catch(function (error) {
                        urlsDependientesPrecacheadas.delete(urlCompleta);

                        log(
                            'no se pudo precachear dependiente (no crítico):',
                            urlCompleta,
                            error && error.message
                        );
                    });
            });
        });
    });
}


    /* ============ PRECACHÉ DE "EDITAR" VISIBLES EN EL LISTADO ============
     *
     * Esto resuelve el caso que faltaba: abrir /vehiculos/12/edit (o el
     * equivalente de cualquiera de los 15 módulos) estando offline, sin
     * haber precacheado esa página de antemano.
     *
     * CÓMO SE GENERAN LOS ENLACES "EDITAR" HOY (se revisó el código real,
     * no se supone nada):
     *
     * Los 15 controladores (confirmado uno por uno) arman la columna
     * "action" de su getData() llamando a Controller::buttonEdit($row) —
     * método COMPARTIDO en app/Http/Controllers/Controller.php. Esa
     * función solo imprime el botón si el usuario tiene el permiso
     * correspondiente (Auth::user()->can([$this->nameClass.'-edit'])) y,
     * cuando lo imprime, es un <a> real:
     *
     *   <a href="{URL real de route($route.'.edit', $id)}" name="edit" ...>
     *
     * Es decir: SI el enlace existe en el HTML, el usuario YA está
     * autorizado para esa URL exacta — no hace falta volver a preguntar
     * permisos aquí (a diferencia del precaché de index/create, que sí
     * necesitó preguntar en @@php porque ahí no hay ningún HTML previo del
     * que tomar la URL ya autorizada).
     *
     * POR QUÉ ESOS ENLACES NO ESTÁN EN EL HTML AL CARGAR LA PÁGINA: los 15
     * index.blade.php (confirmado en los 15) usan
     * @@include('nucleo.ui.datatable.datatable-ajax', [...]) con
     * <table id="tabla"><tbody></tbody></table> — la tabla arranca VACÍA.
     * Esa vista, además, es la ÚNICA que arma la tabla en los 15 módulos.
     * Las filas (con su columna "action", el enlace Editar incluido)
     * llegan por un POST a .../getData y jQuery DataTables las pinta en
     * el DOM. DataTables dispara su propio evento estándar "draw.dt" cada
     * vez que termina de pintar filas — en la carga inicial Y en cada
     * cambio de página, orden o búsqueda — así que enganchar este
     * precaché a "draw.dt" (en vez de a la carga de la página) es lo que
     * hace que funcione también con paginación, sin importar cuántas
     * páginas tenga el listado.
     *
     * No se toca widgets/datatable/datatable-ajax.blade.php para esto:
     * "draw.dt" es un evento jQuery normal que DataTables dispara sobre
     * la tabla y que burbujea hasta document, así que basta con
     * escucharlo desde aquí.
     * ======================================================================== */

    // URLs de editar ya precacheadas en esta carga de página, para no
    // repetir el fetch cada vez que el usuario cambia de página/orden y
    // una fila que ya se había precacheado vuelve a aparecer.
    const urlsEditarPrecacheadas = new Set();

    function precachearEnlacesEditarVisibles() {

        if (!navigator.onLine) return;
        if (!esControlCargues()) return;

        const enlaces = document.querySelectorAll('a[name="edit"]');
        if (!enlaces.length) return;

        let nuevos = 0;

        enlaces.forEach(function (enlace) {
            const url = enlace.href;

            // enlace.href ya es la URL absoluta que Laravel calculó con
            // route(...) — no se reconstruye ni se adivina nada. Si por
            // algún motivo no es de Control Cargues, se ignora.
            if (!url || !urlEsControlCargues(url)) return;
            if (urlsEditarPrecacheadas.has(url)) return;

            urlsEditarPrecacheadas.add(url);
            nuevos++;

            precacheEncolar(function () {
                return fetch(url, { credentials: 'same-origin', cache: 'reload' })
                    .then(function () {
                        log('editar precacheado:', url);
                    })
                    .catch(function (error) {
                        // Falló por red, no por permisos (si no tuviera
                        // permiso, el enlace ni siquiera existiría en el
                        // DOM). Se permite reintentar en el próximo draw.
                        urlsEditarPrecacheadas.delete(url);
                        log('no se pudo precachear editar (no crítico):', url, error && error.message);
                    });
            });
        });

        if (nuevos) {
            log('precacheando ' + nuevos + ' enlace(s) "Editar" nuevo(s) visto(s) en el listado...');
        }
    }

    /* ===================================================================
     * MOSTRAR EN PANTALLA LO CREADO/EDITADO OFFLINE (aunque todavía no
     * se haya guardado en el servidor)
     * ===================================================================
     *
     * QUÉ PASABA ANTES: crear/editar offline SÍ guardaba la operación en
     * localStorage (y sincronizaba al volver la conexión), pero el
     * listado no la mostraba mientras tanto, porque el listado se llena
     * con lo que responde el servidor (POST a ".../getData", ver
     * widgets/datatable/datatable-ajax.blade.php) — y el servidor, sin
     * conexión, todavía no sabe nada de ese registro nuevo/editado.
     *
     * SOLUCIÓN: en cada "draw.dt" (el mismo evento que ya se usa arriba
     * para precachear los enlaces "Editar" — por eso también funciona
     * con paginación), después de que DataTables pintó las filas reales
     * del servidor, se recorren las operaciones pendientes en
     * localStorage del módulo actual (obtenerModulo del propio
     * window.location) y:
     *
     *   - Por cada CREAR_x pendiente: se agrega una fila nueva al final
     *     de la tabla, armada con las columnas REALES de esa tabla
     *     (leídas de window.tbIndex — el propio DataTable que ya crea
     *     datatable-ajax.blade.php — nunca escritas a mano aquí, para
     *     que funcione igual en los 15 módulos sin importar sus
     *     columnas), usando operacion.datosVista (el texto visible de
     *     cada campo, no el id interno del <select>). La columna de ID
     *     muestra "(pendiente)" porque todavía no existe un ID real
     *     asignado por el servidor.
     *
     *   - Por cada EDITAR_x pendiente: se busca, entre las filas reales
     *     que datatable-ajax.blade.php ya pintó, la que tenga el mismo
     *     ID que el editado (el ID se toma de la URL de la operación,
     *     que siempre termina en ".../{id}" para las rutas "update" —
     *     confirmado en los 15 controladores, todos generados por
     *     route_resource()) y se sobrescribe el texto de esa fila con
     *     operacion.datosVista, dejando intactas las columnas que el
     *     formulario no tiene (por ejemplo "Creado por"/"Fecha creado").
     *
     * Ninguna de las dos cosas usa la API de DataTables para agregar o
     * modificar filas (row.add()/row.data()): se edita directamente el
     * <tr>/<td> del DOM con jQuery. Se decidió así a propósito, para NO
     * volver a disparar "draw.dt" nosotros mismos (row.add()+draw()
     * SÍ lo dispara, y hacerlo desde dentro del propio manejador de
     * "draw.dt" es justo la clase de bucle que hay que evitar). Como
     * cada "draw.dt" real de una tabla server-side vuelve a pintar el
     * <tbody> completo desde cero con la respuesta del servidor, las
     * filas/celda que se agregan o modifican aquí se "limpian" solas en
     * el siguiente draw real — y este mismo código las vuelve a poner,
     * así que no hace falta quitarlas a mano en ningún otro punto.
     *
     * No se inventa ningún dato: si una columna del listado no viene de
     * ningún campo del formulario (por ejemplo columnas calculadas como
     * "PLANTA" en vehiculos, que en realidad se guarda como PLNT_ID),
     * esa celda simplemente se deja en blanco en la fila pendiente, en
     * vez de mostrar algo incorrecto.
     * =================================================================== */

    // Ids de operación ya usados para la celda de acción, solo para
    // decidir el texto del botón "Editar otra vez" en filas EDITAR_x
    // (no afecta nada del guardado/sincronización).
    function extraerIdDeUrl(url) {
        const coincidencia = (url || '').match(/\/(\d+)\/?(?:\?.*)?$/);
        return coincidencia ? coincidencia[1] : null;
    }

    // Lee las columnas REALES configuradas para la tabla del listado
    // actual, directamente de window.tbIndex (el DataTable que ya crea
    // datatable-ajax.blade.php). Nunca se escribe una lista de columnas
    // a mano aquí — así funciona igual para los 15 módulos, cada uno
    // con sus propias columnas.
    function obtenerColumnasTablaActual() {
        if (!window.tbIndex || typeof window.tbIndex.settings !== 'function') {
            return null;
        }
        try {
            const config = window.tbIndex.settings()[0];
            if (!config || !config.aoColumns) return null;
            return config.aoColumns.map(function (columna) {
                return columna.data;
            });
        } catch (error) {
            log('no se pudieron leer las columnas de la tabla actual (no crítico):', error && error.message);
            return null;
        }
    }

    function instalarEstilosPendientes() {
        if (document.getElementById('sanimax-estilos-pendientes')) return;
        const estilo = document.createElement('style');
        estilo.id = 'sanimax-estilos-pendientes';
        estilo.textContent =
            '.sanimax-fila-pendiente { background-color: #fff8e1 !important; }' +
            '.sanimax-fila-pendiente:hover { background-color: #ffecb3 !important; }' +
            '.sanimax-badge-pendiente { display:inline-block; background:#ec971f; color:#fff; ' +
            'padding:2px 7px; border-radius:3px; font-size:11px; font-weight:600; white-space:nowrap; }' +
            '.sanimax-fila-error { background-color: #fdecea !important; }' +
            '.sanimax-fila-error:hover { background-color: #fbd3cf !important; }' +
            '.sanimax-badge-error { display:inline-block; background:#d9534f; color:#fff; ' +
            'padding:2px 7px; border-radius:3px; font-size:11px; font-weight:600; white-space:nowrap; }';
        document.head.appendChild(estilo);
    }

    // Escapa comillas dobles para poder interpolar mensajes de error
    // del servidor dentro de atributos HTML (title="...") sin romper
    // el marcado si el mensaje llegara a contener comillas.
    function escaparAtributoHtml(texto) {
        return String(texto === undefined || texto === null ? '' : texto).replace(/"/g, '&quot;');
    }

    // ==========================================================
    // TEMPORAL - SOLO DIAGNOSTICO (a quitar una vez identificada
    // la causa real de las operaciones en estado ERROR).
    //
    // Construye un bloque visible, de SOLO LECTURA, con el detalle
    // ya guardado por registrarIntento()/marcarComoError() para una
    // operacion en estado ERROR: ultimoErrorHttp, ultimoError,
    // intentos, tipo y modulo. No dispara ninguna peticion de red,
    // no modifica la operacion ni el localStorage, no cambia
    // estado/intentos, y no llama a sincronizar().
    // ==========================================================
    function construirDetalleErrorHtml(operacion) {
        const lineas = [];

        if (operacion.ultimoErrorHttp) {
            lineas.push('HTTP: ' + escaparAtributoHtml(operacion.ultimoErrorHttp));
        }

        if (operacion.ultimoError) {
            lineas.push('Error: ' + escaparAtributoHtml(operacion.ultimoError));
        }

        if (!operacion.ultimoErrorHttp && !operacion.ultimoError) {
            lineas.push('No hay detalle de error almacenado');
        }

        lineas.push('Intentos: ' + escaparAtributoHtml(operacion.intentos || 0));
        lineas.push('Tipo: ' + escaparAtributoHtml(operacion.tipo || ''));
        lineas.push('M\u00f3dulo: ' + escaparAtributoHtml(operacion.modulo || ''));

        return '<div class="sanimax-detalle-error-temporal" style="' +
            'display:block; margin-top:4px; font-family:monospace; font-size:11px; ' +
            'white-space:pre-wrap; word-break:break-word; color:#842029; background:#fdecea; ' +
            'border:1px solid #f1b4ae; border-radius:3px; padding:4px 6px; max-width:420px;">' +
            lineas.join('<br>') +
            '</div>';
    }

    function mostrarPendientesEnListado() {

        if (!esControlCargues()) return;

        const columnas = obtenerColumnasTablaActual();
        if (!columnas || !columnas.length) return;

        const indiceColumnaId = 0;
        const modulo = obtenerModulo(window.location.href);
        if (!modulo) return;

        const operaciones = obtenerOperaciones().filter(function (op) {
            return op.modulo === modulo;
        });
        if (!operaciones.length) return;

        instalarEstilosPendientes();

        const cuerpoTabla = document.querySelector('#tabla tbody');
        if (!cuerpoTabla) return;

        // Se quita primero cualquier fila "pendiente" que este mismo
        // código haya agregado en una pasada anterior (por ejemplo, si
        // ya se sincronizó y ya no debe seguir apareciendo, o si cambió
        // el texto). Las filas REALES (las que vienen del servidor) no
        // llevan este atributo, así que nunca se tocan.
        cuerpoTabla.querySelectorAll('tr[data-sanimax-pendiente]').forEach(function (fila) {
            fila.parentNode.removeChild(fila);
        });

        // -------- 1) EDITAR_x pendientes: sobrescribir la fila real --------
        // Si hay varias ediciones pendientes para el mismo id, se usa la
        // más reciente (la última en la cola) para decidir qué mostrar.
        const edicionesPorId = {};
        operaciones
            .filter(function (op) { return op.tipo.indexOf('EDITAR_') === 0; })
            .forEach(function (op) {
                const id = extraerIdDeUrl(op.url);
                if (id) edicionesPorId[id] = op;
            });

        Object.keys(edicionesPorId).forEach(function (id) {
            const operacion = edicionesPorId[id];
            const filas = cuerpoTabla.querySelectorAll('tr');
            filas.forEach(function (fila) {
                if (fila.hasAttribute('data-sanimax-pendiente')) return;
                const celdas = fila.querySelectorAll('td');
                if (!celdas.length) return;
                // La celda de la columna ID puede mostrar el número
                // directamente, o (en los módulos con selección
                // múltiple) un checkbox cuyo "value" es el ID real.
                const celdaId = celdas[indiceColumnaId];
                const casilla = celdaId.querySelector('input[type="checkbox"]');
                const valorId = casilla ? casilla.value : celdaId.textContent.trim();
                if (String(valorId) !== String(id)) return;

                columnas.forEach(function (nombreColumna, indice) {
                    if (indice === indiceColumnaId) return; // nunca se toca el ID
                    if (nombreColumna === 'action') return; // se deja el botón real
                    if (!Object.prototype.hasOwnProperty.call(operacion.datosVista, nombreColumna)) return;
                    if (celdas[indice]) {
                        celdas[indice].textContent = operacion.datosVista[nombreColumna];
                    }
                });

                const tieneErrorEdicion = operacion.estado === 'ERROR';
                fila.classList.add(tieneErrorEdicion ? 'sanimax-fila-error' : 'sanimax-fila-pendiente');
                fila.setAttribute('data-sanimax-pendiente', operacion.id);
                const celdaAccion = celdas[columnas.length - 1];
                if (celdaAccion && columnas[columnas.length - 1] === 'action') {
                    // Se deja el botón real de Editar/Eliminar tal cual
                    // (sigue funcionando: abre el edit/{id} real, ya
                    // precacheado). Solo se agrega la etiqueta y un
                    // botón pequeño para CANCELAR esta corrección
                    // pendiente en particular (vuelve a mostrar el dato
                    // real hasta la próxima edición). Si el servidor ya
                    // rechazó esta corrección (estado ERROR), la
                    // etiqueta y el color cambian para que se note.
                    const badgeClaseEdicion = tieneErrorEdicion ? 'sanimax-badge-error' : 'sanimax-badge-pendiente';
                    const badgeTituloEdicion = escaparAtributoHtml(
                        tieneErrorEdicion
                            ? (operacion.ultimoError || 'No se pudo sincronizar con el servidor')
                            : 'Todavía no se ha sincronizado con el servidor'
                    );
                    const badgeTextoEdicion = tieneErrorEdicion
                        ? 'Pendiente&nbsp;&mdash;&nbsp;error&nbsp;al&nbsp;sincronizar'
                        : 'Pendiente&nbsp;de&nbsp;sincronizar';
                    celdaAccion.insertAdjacentHTML(
                        'afterbegin',
                        '<span class="' + badgeClaseEdicion + '" title="' + badgeTituloEdicion + '">' + badgeTextoEdicion + '</span>&nbsp;' +
                        '<button type="button" class="btn btn-xs btn-danger" title="Cancelar esta edición pendiente (vuelve a mostrar el dato real)" ' +
                        'data-tooltip="tooltip" data-sanimax-accion="eliminar-pendiente" data-sanimax-operacion-id="' + operacion.id + '">' +
                        '<i class="far fa-trash-can fa-fw" aria-hidden="true"></i></button>&nbsp;' +
                        // TEMPORAL - SOLO DIAGNOSTICO: detalle real del error (quitar luego).
                        (tieneErrorEdicion ? construirDetalleErrorHtml(operacion) : '')
                    );
                }
            });
        });

        // -------- 2) CREAR_x pendientes: agregar una fila nueva --------
        operaciones
            .filter(function (op) { return op.tipo.indexOf('CREAR_') === 0; })
            .forEach(function (operacion) {
                const tieneErrorCreacion = operacion.estado === 'ERROR';
                const fila = document.createElement('tr');
                fila.className = tieneErrorCreacion ? 'sanimax-fila-error' : 'sanimax-fila-pendiente';
                fila.setAttribute('data-sanimax-pendiente', operacion.id);

                columnas.forEach(function (nombreColumna, indice) {
                    const celda = document.createElement('td');
                    if (indice === indiceColumnaId) {
                        celda.innerHTML = '<em>(pendiente)</em>';
                    } else if (nombreColumna === 'action') {
                        // Todavía no existe un ID real (el servidor no
                        // lo ha asignado), así que no se puede armar un
                        // botón "Editar" real (necesitaría .../{id}/edit
                        // con un id que no existe). En vez de eso: un
                        // botón "Editar" que reabre el MISMO formulario
                        // de crear, prellenado con lo que ya se escribió
                        // (ver prellenarFormularioSiEsEdicionPendiente
                        // más abajo), y uno de "Eliminar" que cancela
                        // esta creación pendiente. Ninguno de los dos
                        // usa las clases "btn-edit"/"btn-delete" reales
                        // (esas ya tienen su propio manejador global de
                        // modal para operaciones CONTRA EL SERVIDOR, que
                        // no aplica aquí). Si el servidor ya rechazó esta
                        // creación (estado ERROR), la etiqueta cambia.
                        const badgeClaseCreacion = tieneErrorCreacion ? 'sanimax-badge-error' : 'sanimax-badge-pendiente';
                        const badgeTituloCreacion = escaparAtributoHtml(
                            tieneErrorCreacion
                                ? (operacion.ultimoError || 'No se pudo sincronizar con el servidor')
                                : 'Todavía no se ha sincronizado con el servidor'
                        );
                        const badgeTextoCreacion = tieneErrorCreacion
                            ? 'Pendiente&nbsp;&mdash;&nbsp;error&nbsp;al&nbsp;sincronizar'
                            : 'Pendiente&nbsp;de&nbsp;sincronizar';
                        celda.innerHTML =
                            '<span class="' + badgeClaseCreacion + '" ' +
                            'title="' + badgeTituloCreacion + '">' +
                            badgeTextoCreacion + '</span>&nbsp;' +
                            '<a href="#" class="btn btn-xs btn-info" title="Editar (todavía sin sincronizar)" ' +
                            'data-tooltip="tooltip" data-sanimax-accion="editar-pendiente" data-sanimax-operacion-id="' + operacion.id + '">' +
                            '<i class="fas fa-edit fa-fw" aria-hidden="true"></i></a>&nbsp;' +
                            '<button type="button" class="btn btn-xs btn-danger" title="Eliminar este registro pendiente" ' +
                            'data-tooltip="tooltip" data-sanimax-accion="eliminar-pendiente" data-sanimax-operacion-id="' + operacion.id + '">' +
                            '<i class="far fa-trash-can fa-fw" aria-hidden="true"></i></button>' +
                            // TEMPORAL - SOLO DIAGNOSTICO: detalle real del error (quitar luego).
                            (tieneErrorCreacion ? construirDetalleErrorHtml(operacion) : '');
                    } else if (Object.prototype.hasOwnProperty.call(operacion.datosVista, nombreColumna)) {
                        celda.textContent = operacion.datosVista[nombreColumna];
                    } else {
                        // Columna calculada/relacionada que no viene de
                        // ningún campo del formulario (por ejemplo
                        // "PLANTA" en vehiculos, que en realidad se
                        // guarda como PLNT_ID): se deja en blanco en vez
                        // de inventar un valor.
                        celda.textContent = '';
                    }
                    fila.appendChild(celda);
                });

                cuerpoTabla.appendChild(fila);
            });
    }

    // Delegado sobre document: funciona sin importar si esta línea se
    // ejecuta antes de que exista #tabla (offline-sync.blade.php carga
    // antes que el script de datatable-ajax.blade.php, así que este
    // listener ya está instalado cuando ocurre el primer "draw.dt").
    $(document).on('draw.dt', function () {
        precachearEnlacesEditarVisibles();
        mostrarPendientesEnListado();
    });


    /* ============================ API ============================ */

    window.SanimaxOffline = {
        version: SANIMAX_VERSION,
        obtenerOperaciones: obtenerOperaciones,
        guardarOperacion: guardarOperacion,
        actualizarOperacionPendiente: actualizarOperacionPendiente,
        eliminarOperacion: eliminarOperacion,
        cantidadPendientes: function () { return obtenerOperaciones().length; },
        estaOffline: function () { return !navigator.onLine; },
        sincronizar: sincronizar,
        precachear: precachearRutasControlCargues,
        precachearEditar: precachearEnlacesEditarVisibles,
        precachearDependientes: precachearDependientesVisibles,
        mostrarPendientes: mostrarPendientesEnListado,
        limpiar: function () {
            localStorage.removeItem(STORAGE_KEY);
            actualizarIndicador();
        }
    };


    /* ========================= EVENTOS ========================= */

    window.addEventListener('online', function () {
        actualizarIndicador();
        setTimeout(sincronizar, 1000);
        setTimeout(precachearRutasControlCargues, 1500);
        setTimeout(precachearEnlacesEditarVisibles, 1500);
        setTimeout(precachearDependientesVisibles, 1500);
        setTimeout(mostrarPendientesEnListado, 1500);
    });

    window.addEventListener('offline', function () {
        actualizarIndicador();
    });

    $(function () {
        actualizarIndicador();
        prellenarFormularioSiEsEdicionPendiente();
        setTimeout(sincronizar, 1000);
        setTimeout(precachearRutasControlCargues, 1500);
        setTimeout(precachearEnlacesEditarVisibles, 1500);
        setTimeout(precachearDependientesVisibles, 1500);
        setTimeout(mostrarPendientesEnListado, 1500);
    });

    log(SANIMAX_VERSION + ' cargado (los 15 módulos de Control Cargues). RUTA_CLAVE =', RUTA_CLAVE);

})();
</script>
