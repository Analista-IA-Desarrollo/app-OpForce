# Control Fluvial · registro de campo del embalse de Salvajina

Operaciones · Transporte Fluvial. Registra el transporte fluvial **mientras ocurre**, desde el celular de la
tripulación y sin señal. Se entrega por fases (documento del cliente, §14):

| Fase | Contenido | Estado |
|---|---|---|
| 1 | Zonas + mapa + captura de zonas desde el celular | **Esta entrega** |
| 2 | Jornada móvil, geocercas, paradas y conteos offline | Pendiente |
| 3 | Consolidación en `TIEMPOS_FLUVIALES` | Pendiente |
| 4 | Tablero del embalse y repetición del viaje | Pendiente |
| 5 | Reportes por vereda / ruta / mes | Pendiente |

Código: `app/Modulos/Operaciones/ControlFluvial/` · vistas `resources/views/modulos/operaciones/control-fluvial/{oficina,campo}/`
· JS/CSS `resources/{js,css}/modulos/operaciones/control-fluvial/` · Leaflet 1.9.4 en `resources/js/libs/leaflet/`
· migraciones `database/migrations/operaciones-control-fluvial/` · config `config/control_fluvial.php`.

## Qué se reutiliza (no se duplica)

* **Lanchas** = equipos de Mantenimiento (`ACTIVOS_FICHAS` del grupo EMBARCACIONES), enlazadas por `MTTO_ALIAS`
  (origen `EMBARCACION`) al código del selector `TIFL_EMBARCACION` (E001…E007): `Equipos::porAlias('EMBARCACION', 'E001')`.
* **Rutas actuales** = selector `TIFL_RUTA` (R001…). `FLU_RUTAS.RUTA_CODIGO` guarda ese código.
* El módulo `Operaciones/Fluvial` (viajes, `TIEMPOS_FLUVIALES`) sigue igual; la Fase 3 escribirá ahí.

## Tablas

| Tabla | Prefijo | Para qué |
|---|---|---|
| `FLU_ZONAS` | `ZONA_` | Zona (vereda / punto de embarque): centro tierra adentro, radio de geocerca, polígono opcional, margen, estado `BORRADOR → PENDIENTE → ACTIVA → INACTIVA`, origen `OFICINA / EXCEL / CAMPO / PASIVA`, foto, precisión y lecturas de la captura, indicios de ubicación simulada, resolución de la aprobación. Nunca se borra: se inactiva. |
| `FLU_ZONAS_HISTORIAL` | `ZOHI_` | Cada cambio de centro, radio, polígono o estado (antes/después, autor, nota). El pasado no se reinterpreta. |
| `FLU_RUTAS` | `RUTA_` | Ruta / servicio, código `TIFL_RUTA`, color y línea guía (GeoJSON LineString). |
| `FLU_RUTA_ZONAS` | `RUZO_` | Secuencia ordenada de zonas (obligatoria, hora objetivo para la puntualidad de la Fase 4). |
| `FLU_CAPAS` | `CAPA_` | Capas propias del mapa: `embalse`, `orilla-max`, `orilla-min`, `referencias` (GeoJSON). `CAPA_VERSION` sube en cada guardado. |
| `FLU_PARAMETROS` | `PARA_` | Parámetros editables (§6.2 del cliente): GPS, radio 300 m, permanencia 30 s, 3 nudos, histéresis 1,5, ventana 15 min, precisión 100 m, sesión offline 48 h, conflicto 120 m, aviso de cercanía 300 m, encuadre, límite de teselas. |
| `FLU_DISPOSITIVOS` | `DISP_` | Celulares personales autorizados (token offline revocable, consentimiento, desfase de reloj). |
| `FLU_SINCRONIZACION` | `SYNC_` | Bitácora append-only de lo que suben los celulares (idempotente por `SYNC_UUID`). |

Fase 2 agregará `FLU_JORNADAS`, `FLU_VIAJES`, `FLU_PARADAS`, `FLU_MOVIMIENTOS`, `FLU_NOVEDADES`, `FLU_RASTRO`
(las paradas guardarán el radio vigente de la zona y el `ZONA_ID`).

## Permisos y roles

| Permiso | Para | Roles |
|---|---|---|
| `cf-campo` | Usar la app de campo | `patron-fluvial`, `auxiliar-fluvial` (creados) |
| `cf-ver` | Ver mapa, zonas y rutas | los anteriores, `coordfluvial`, `superfluvial` |
| `cf-supervisar` | Aprobar zonas pendientes, resolver conflictos | `coordfluvial`, `superfluvial` |
| `cf-admin` | Crear/editar zonas, rutas, capas, parámetros, importar Excel | `owner`, `admin` (todos) |

## Pantallas de oficina

| URL | Permiso | Qué hace |
|---|---|---|
| `control-fluvial/zonas` | `cf-ver` (editar: `cf-admin`) | Mapa grande + panel: lista filtrable (margen, estado, búsqueda), ficha editable. Clic en el mapa = zona nueva (borrador) que queda **ACTIVA** al guardar. Pin y manija de radio arrastrables, polígono opcional, historial, foto, inactivar/activar. Aviso de zonas a menos de 300 m (sugiere 120–150 m). Pestaña **Capas**: trazar o importar (GeoJSON / KML de Google Earth) el contorno del embalse y las orillas. **Exportar** e **Importar** Excel con vista previa fila por fila. |
| `control-fluvial/zonas/pendientes` | `cf-supervisar` | Zonas capturadas en campo, agrupadas por conflicto (< 120 m entre sí o de una existente): foto, precisión, lecturas, indicios de ubicación simulada. **Aprobar** (ajustando nombre, centro y radio), **Fusionar** con una existente (conservar centro, promedio ponderado por precisión o el de la captura) o **Rechazar** con motivo. |
| `control-fluvial/rutas` | `cf-ver` (editar: `cf-admin`) | Rutas y servicios: código `TIFL_RUTA`, color, secuencia de zonas (arrastrar para ordenar, obligatoria, hora objetivo), línea guía dibujada sobre el agua. |
| `control-fluvial/parametros` | `cf-admin` | Parámetros con su rango. |

### Importar zonas desde Excel

Plantilla descargable (`control-fluvial/zonas/plantilla`, datos **ficticios**). Columnas: `nombre, nombre_local, vereda,
municipio, margen, lat, lng, radio`. Validación fila por fila (`Services\ExcelZonas`): nombre obligatorio y no repetido
(contra la base y dentro del archivo), coordenadas numéricas (punto o coma decimal) y **dentro del embalse** (contorno
trazado con tolerancia de 1,5 km o, si aún no hay contorno, a menos de `encuadre_radio_km` del encuadre), latitud/longitud
invertidas detectadas, margen válido, radio 20–5.000 m (vacío = radio por defecto), duplicado por cercanía
(< `conflicto_m` = error, < `cercania_aviso_m` = aviso). Nada se crea hasta confirmar la vista previa.

## Mapa compartido (`mapa.js`)

`resources/js/modulos/operaciones/control-fluvial/mapa.js` (API completa en su encabezado), usado por la oficina y por la
app de campo. Expone `window.CFMapa.crear(elemento, opciones)`.

* **Capas base**: *Esquema* (fondo plano claro/oscuro + contorno `embalse` de `FLU_CAPAS`; no usa internet) y *Satélite*
  (Esri World Imagery, con atribución) + nombres de lugares de Esri opcionales. Recuerda la última elegida.
  Si las teselas fallan (sin red) se muestra el esquema y un aviso discreto; no hay excepciones en consola.
* **Datos**: un solo JSON `control-fluvial/mapa/datos` (`Services\MapaDatos::paquete()`): zonas, rutas, capas, parámetros,
  catálogos y `version` (firma de una sola consulta). Responde `ETag` y `304`. Las pantallas de oficina lo incrustan en el
  HTML (sin segunda petición).
* **Rendimiento**: lienzo (`preferCanvas`), agrupación propia por rejilla con más de 150 zonas y zoom < 14, etiquetas solo
  en la vista (máx. 250), teselas con `updateWhenIdle` y `keepBuffer` 2, Leaflet servido con caché inmutable
  (`fluvial-mapa/lib/{archivo}?v=…`, sin sesión ni cookies). El mapa se crea en cuanto llega su contenedor, sin esperar
  a jQuery ni al resto de la página.
* **Herramientas propias** (sin plugins): editar zona (pin + manija de radio), dibujar línea y polígono (deshacer, Enter,
  Esc, arrastrar vértices, clic derecho borra un vértice), mi ubicación, pantalla completa, escala.

Primer pintado medido (Playwright, Chromium local, sin red externa, pantalla `control-fluvial/zonas`): **370–450 ms
desde el inicio de la navegación** en escritorio y en celular de 390 px (crear el mapa: 20–50 ms); **600–800 ms** con la
CPU 4 veces más lenta. 600 zonas: 12 ms de JS para dibujarlas y ≈ 10 ms para reagruparlas al cambiar el zoom.

## Reglas

* Las zonas de oficina y Excel nacen **ACTIVAS**; las de campo **PENDIENTES** hasta que un supervisor decide.
* Cada cambio geográfico o de estado deja historial; las zonas no se borran.
* El contorno del embalse lo traza la oficina sobre el satélite (o lo importa de Google Earth). El sistema no inventa
  contornos ni zonas: el encuadre inicial (lat 2.94, lng −76.70, zoom 12) es solo el punto de partida y es configurable.
* La versión del paquete cambia con cualquier zona, ruta (incluida su secuencia), capa o parámetro → el celular refresca.

## Pruebas

`tests/Feature/ControlFluvial/*` (importación Excel, validación, permisos, aprobación/fusión/rechazo, paquete y ETag).

## App de campo (PWA) — Fase 1

App instalable para el **celular personal** del patrón y los auxiliares (permiso `cf-campo`, roles `patron-fluvial` / `auxiliar-fluvial`). Abre en `campo-fluvial/inicio` («Agregar a la pantalla de inicio» en Chrome Android). Funciona sin señal: mapa esquema con zonas y rutas, «Registrar esta zona» y cola de subida.

### Archivos

| Qué | Dónde |
|---|---|
| Rutas | `app/Modulos/Operaciones/ControlFluvial/rutas-campo.php` (lo carga `rutas.php`) |
| Cascarón, SW, manifiesto, íconos, entrada, celulares | `Controllers/CampoController.php` |
| API con token | `Controllers/CampoApiController.php` |
| Token del dispositivo | `Services/CampoDispositivos.php` + `Http/Middleware/TokenDispositivoCampo.php` |
| Sincronización (lotes idempotentes, foto) | `Services/SincronizacionCampo.php` (crea la zona con `Services/Zonas::crearDesdeCampo`) |
| PWA (versión, precarga, manifiesto, íconos GD) | `Services/CampoPwa.php` |
| Vistas | `resources/views/modulos/operaciones/control-fluvial/campo/{app,dispositivos}.blade.php` |
| JS | `resources/js/modulos/operaciones/control-fluvial/campo/{almacen,cola,captura,teselas,app,sw}.js` |
| CSS | `resources/css/modulos/operaciones/control-fluvial/campo/app.css` (prefijo `cfc-`) |
| Pruebas | `tests/Feature/ControlFluvial/CampoSincronizacionTest.php` (8 pruebas) |

Nada va en `public/`: todo se sirve por rutas de Laravel. Sin dependencias nuevas.

### Rutas

| Ruta | Acceso | Para qué |
|---|---|---|
| `campo-fluvial/inicio` | pública (sin datos) | Cascarón; el service worker lo guarda y lo abre sin red |
| `campo-fluvial/sw.js` | pública | Service worker, alcance `/campo-fluvial/`, cabecera `Service-Worker-Allowed`, sin caché |
| `campo-fluvial/manifest.webmanifest`, `icono-{192,512,maskable}.png` | pública | Instalable (`standalone`, color `#0071b4`) |
| `campo-fluvial/recurso/{archivo}` | pública, lista cerrada | JS/CSS con `?v=` (caché inmutable) |
| `campo-fluvial/entrar` | sesión web | Login normal de EcoGestion → vuelve a la app al consentimiento |
| `campo-fluvial/api/sesion` | — | ¿Hay sesión web? (+ CSRF y si este celular ya dio consentimiento) |
| `campo-fluvial/api/dispositivo` (POST) | sesión + `cf-campo` | Consentimiento + emite el token |
| `campo-fluvial/api/estado` · `paquete` · `sync` (POST) · `archivo` (POST) · `salir` (POST) | token | Ver abajo |
| `campo-fluvial/dispositivos` (+ `/{id}/revocar`) | `cf-admin` o `cf-supervisar` | Oficina: celulares autorizados, retirar acceso |

### Sesión offline (token del dispositivo)

1. La primera vez: «Entrar» → login normal de EcoGestion → pantalla de **consentimiento** (ubicación solo durante la captura, nada fuera del trabajo, fotos, subida con nombre y hora, duración de la sesión). Se guarda la fecha en `DISP_CONSENTIMIENTO`.
2. Se emite el token `<DISP_UUID>.<aleatorio>.<HMAC-SHA256(APP_KEY)>`. En `FLU_DISPOSITIVOS` solo queda el hash. Vence a las `sesion_offline_horas` (48 h) y **se renueva en cada sincronización** y al abrir la app con red.
3. Sin red y con token vigente (fecha guardada en el celular, ajustada con el desfase) entra directo. Vencido: pantalla «Entra de nuevo» que muestra cuántos registros siguen guardados; nada se pierde.
4. Revocar: desde `campo-fluvial/dispositivos` o «Salir de este celular». Respuestas `401` con `codigo` = `TOKEN_VENCIDO | TOKEN_REVOCADO | TOKEN_INVALIDO | SIN_TOKEN | SIN_PERMISO`. Volver a entrar con el mismo celular no repite el consentimiento (salvo que cambie el usuario) e invalida el token anterior.

### Service worker y cachés

* `cf-cascaron-<versión>`: HTML, JS, CSS, Leaflet, mapa compartido, manifiesto e íconos. Primero caché. La versión es la firma de todos esos archivos: al cambiar uno, el navegador instala el SW nuevo y borra la caché vieja.
* `cf-datos`: `api/paquete` con *stale-while-revalidate*; si la red trae otra versión avisa a la app (`paquete-nuevo`). La app además guarda el paquete en IndexedDB.
* `cf-teselas`: teselas de Esri **solo al usarlas** o con «Descargar mapa del embalse». Sin red y sin tesela → PNG transparente con cabecera `X-CF-Respaldo` (no ensucia la consola; tampoco se guarda).
* «Descargar mapa del embalse» (menú): bbox del contorno `embalse` + zonas (o el encuadre configurado), zoom `teselas_zoom_min`–`teselas_zoom_max` (10–16) sin pasar de `teselas_limite` (3.000; si no cabe se quita el zoom más alto). Progreso, cancelar, MB usados y «Borrar mapa». Si las primeras 24 fallan, para y dice «El servidor de mapas no responde».

### Registrar esta zona

1. GPS `watchPosition` de alta precisión durante `captura_segundos` (30 s), Wake Lock activo, anillo con cuenta regresiva, precisión y lecturas. Se descartan lecturas peores que `precision_max_m` (100 m); promedio ponderado por 1/precisión². Precisión lograda = máx(dispersión real, mediana/√n). «Listo» disponible tras 5 s. El GPS se apaga al terminar.
2. Si hay una zona conocida (o capturada en el celular) a menos de `conflicto_m` (120 m): «¿Es la misma que X? Está a N m» → «Sí, es esa» (queda `ZONA_SIMILARID` y nota) / «No, es otra».
3. Ficha: nombre del sitio (obligatorio), vereda (sugiere las conocidas), margen (4 botones), foto (cámara trasera, comprimida en el equipo a WebP ≤ 300 KB, lado ≤ 1600 px), nota.
4. Se guarda en IndexedDB (`capturas`) y entra a la cola: evento `zona.crear` + evento `archivo` (la foto, aparte).
5. En el servidor: zona `PENDIENTE`, origen `CAMPO`, `DISP_UUID`, `ZONA_LECTURAS` = `{n, descartadas, segundos, precision_m, dispersion_m, indicios, foto_uuid, dispositivo, lecturas[[lat,lng,prec,ts]]}`. La foto queda en `storage/app/control-fluvial/fotos/<uuid>.webp` y se pega a la zona aunque llegue antes o después.

**Ubicación simulada** (el navegador no la informa): se registran indicios y la zona queda `ZONA_SOSPECHOSO = true` para el supervisor, sin bloquear al usuario: `precision_constante` (≥ 5 lecturas con la misma precisión y posición), `posicion_congelada` (≥ 5 lecturas idénticas con horas distintas), `velocidad_imposible` (salto > 60 m/s descontando la precisión de ambas lecturas), `precision_irreal` (< 1 m). Las apps de ubicación falsa suelen dar posición y precisión fijas.

### Cola de salida y sincronización (lo reutiliza la Fase 2)

* **Almacén** (`CFAlmacen`, IndexedDB `control-fluvial-campo` v1): `meta` (token, expira, usuario, dispositivo, desfase, paquete, resumen de teselas), `capturas`, `salida` (cola), `archivos` (blobs). La Fase 2 sube la versión y agrega `jornadas`, `paradas`, `rastro`… en `migrar()`.
* **Cola** (`CFCola`): `encolar({entidad, accion, payload})` con uuid propio, hora del dispositivo y desfase; lotes de 25 a `POST api/sync`; archivos uno por uno a `api/archivo` después de los eventos; reintentos 2 s → 4 s → … máx. 5 min con variación; se vacía al abrir, al volver la red (`online`), al volver a la pantalla y con «Subir ahora»/el chip. `alConfirmar(entidad, fn)` para actualizar el estado local. Sin red declarada no intenta.
* **API** `POST api/sync` `{desfase_ms, eventos:[{uuid, entidad, accion, payload, hora_dispositivo, desfase_ms, intentos}]}` → `{resultados:[{uuid, resultado: CREADO|DUPLICADO|RECHAZADO|ACEPTADO|ERROR, id, mensaje}], expira, hora_servidor, version}`.
  * Append-only en `FLU_SINCRONIZACION`, idempotente por `SYNC_UUID` (reenvío → `DUPLICADO` con el mismo `id`; carrera simultánea → la llave única decide).
  * Cada evento en su transacción con su fila de bitácora; un evento malo (`RECHAZADO`) no frena el lote y queda guardado; `ERROR` = reintentar.
  * Entidades desconocidas se guardan como `ACEPTADO` sin procesar (no se pierden datos de una app más nueva).
  * Fase 2: agregar manejadores en `SincronizacionCampo::MANEJADORES` (`'jornada.abrir' => …`, `'parada.confirmar' => …`).
* **Reloj**: cada respuesta trae `hora_servidor` (ms); el celular calcula el desfase (servidor − celular, con la mitad del viaje de ida y vuelta) y lo manda con cada evento; se guarda en `DISP_DESFASEMS` (celular − servidor). Nunca se rechaza por reloj.
* **Paquete** `GET api/paquete`: el mismo JSON de `MapaDatos::paquete('activas')` + `mis_zonas` (estado de lo que capturó este usuario: por aprobar / aprobada / unida / no aprobada). ETag por versión y usuario.

### Interfaz

Mapa a pantalla completa (componente compartido `CFMapa`, capa esquema sin red), chip `● Sin señal · N pendientes` / `✓ Todo subido` (nunca modales por red), botón grande «Registrar esta zona», menú con «Subir ahora», «Mis registros», mapa satelital sin señal, claro/oscuro y «Salir de este celular». Íconos SVG propios, botones de 60–72 px, frases cortas.

### Pruebas y medidas (31/10/2026)

* `php artisan test tests/Feature/ControlFluvial/CampoSincronizacionTest.php`: 8 pruebas, 57 aserciones (token, vencido/revocado/alterado, reemisión, sync idempotente y append-only, rechazado sin frenar el lote, foto idempotente, PWA pública, consentimiento).
* Navegador (Playwright 390×844, geolocalización simulada, `set_offline`): script `scratchpad/cf-p2-prueba.py`. Arranque **sin red** de la app instalada: cascarón listo ~60–80 ms, datos de IndexedDB ~65–90 ms, **primer pintado del mapa ~95–120 ms** (`performance.now()`), ~200 ms de pared. 2 zonas registradas sin red → recarga sin red (persisten, 3 en cola) → vuelve la red → suben solas en un lote → reenviar el mismo lote dos veces = `DUPLICADO`, sin filas nuevas. Token vencido (servidor y sin red) y revocado → pantalla «Entra de nuevo» / «Acceso retirado».

### Pendientes / límites

* Las teselas de Esri no se pueden probar desde este entorno (bloqueadas): verificar la descarga y el satélite sin red en un celular real.
* iOS: sin Wake Lock en versiones viejas y con almacenamiento que Safari puede borrar tras 7 días sin uso; se pide `navigator.storage.persist()`.
* La captura «pasiva» (quieto > 5 min fuera de zona) y el GPS de jornada son Fase 2.
