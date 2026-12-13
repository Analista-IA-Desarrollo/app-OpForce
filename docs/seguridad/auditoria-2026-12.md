# Auditoría de ciberseguridad de OpForce · diciembre de 2026

- **Fecha:** 2026-12-01
- **Rama:** `seguridad/auditoria-2026-12`, sale de `orden-arquitectura` en `2ea9a84`. No se ha subido.
- **Alcance:**
  - dependencias: Composer, npm e imágenes Docker;
  - el código de los 24 módulos de `app/Modulos`, más `app/Nucleo`, `app/Http`, `app/Providers`, `app/Integraciones` y `routes/`;
  - la configuración y los secretos del historial de git.
- **Método:** revisión de código por módulo, `composer audit`, `npm audit` y pruebas en una **copia aislada**: base `zafora_manuales` en un contenedor aparte, sin tocar la base real.

## Resumen

| Severidad | Encontrados | Corregidos en esta rama | Pendientes |
|---|---|---|---|
| Crítico | 3 | 3 | 0 |
| Alto | 11 | 7 corregidos + 1 mitigado | 3 (propuestas aparte) + 1 mitigado |
| Medio | 24 | 3 | 21 |
| Bajo | ~15 | 1 | resto |

En el código, lo más grave era el endpoint genérico `/getArrModel`, que usan todos los select con búsqueda. Cualquier usuario con sesión podía hacer dos cosas con él:

- leer cualquier columna de cualquier tabla, por ejemplo los hashes de `users.password`;
- inyectar SQL.

Los de alto eran dos patrones repetidos:
- acciones de controlador que solo pedían `auth`, porque el `Controller` base pone permisos únicamente en index/create/store/edit/update/destroy;
- rutas armadas con datos del usuario.

En dependencias había avisos críticos en Laravel (TokenGuard), PhpSpreadsheet (XXE/SSRF al leer Excel subidos) y `cross-spawn` (npm).

> **Despliegue:** `vendor/` va dentro de la imagen, así que las versiones nuevas solo llegan a `app-web-1`, `app-queue-1` y `app-scheduler-1` reconstruyendo la imagen (`docker compose build && docker compose up -d`). Esta rama no ha reconstruido nada del entorno en marcha.

---

## 1. Dependencias

### Composer (`composer audit`)

Antes había 72 avisos en 15 paquetes. Después quedan 5, todos de `laravel/framework`.

| Paquete | Antes | Después | Nota |
|---|---|---|---|
| laravel/framework | 11.51.0 | **11.57.2** | Corrige el bypass de autenticación de TokenGuard (crítico, <11.56.1) |
| phpoffice/phpspreadsheet | 4.5.0 | **5.12.0** | Salto mayor (ver abajo). Corrige 13 avisos: SSRF/RCE en `IOFactory::load` (crítico), XXE y DoS al leer xlsx/xls/ods (altos) |
| symfony/http-foundation, http-kernel, routing, mime, mailer, yaml… | 7.4.8–7.4.11 | **7.4.21–7.4.25** | Avisos altos y medios |
| guzzlehttp/guzzle | 7.10.0 | **7.17.1** | 9 avisos: host no canónico, fuga de cookies y Proxy-Authorization |
| guzzlehttp/psr7 | 2.9.0 | **2.13.6** | 4 medios |
| league/commonmark | 2.8.2 | **2.10.11** | 12 avisos (XSS y DoS). Lo usa `Str::markdown` en la base de conocimiento de TIC |
| dompdf/dompdf | 3.1.5 | **3.1.6** | 6 medios y bajos |
| livewire/livewire | 4.3.0 | **4.4.10** | 2 medios |
| league/flysystem | 3.33.0 | **3.36.0** | 1 bajo |
| doctrine/dbal | 4.4.3 | 4.6.0 | Al día |
| laravel/pulse · reverb · dusk · pint · sail | 1.7.3 · 1.10.2 · 8.6.0 · 1.29.1 · 1.59.0 | 1.10.0 · 1.13.0 · 8.7.2 · 1.32.3 · 1.70.0 | Al día dentro de su versión mayor |
| opcodesio/log-viewer · owen-it/laravel-auditing · yajra/datatables | 3.24.0 · 13.7.4 · 11.1.6 | 3.24.2 · 13.7.5 · 11.1.8 | Al día |

Son 84 paquetes actualizados en total; el detalle está en `composer.lock`.

**PhpSpreadsheet 4 → 5:** es un salto mayor, pero de bajo riesgo para OpForce:
- La app solo usa API estable (`IOFactory::load`, `Spreadsheet`, `Writer\Xlsx`, `Style`, `Cell\Coordinate`, `Shared\Date`) en 26 archivos.
- Ninguna versión 4.x trae el arreglo. Los avisos de XXE afectan a los Excel que suben Tesorería, Compras, Indega, TIC y Configuración.
- Lo comprobé escribiendo y leyendo un xlsx en la copia aislada.

**Avisos que siguen abiertos (Laravel 11):** Laravel 11 ya no recibe parches de seguridad. Composer 2.10 bloquea instalar cualquier 11.x por estos avisos, así que la actualización se hizo con `COMPOSER_NO_SECURITY_BLOCKING=1`, y lo mismo hará falta en futuros `composer update`. `composer install` desde el lock no se bloquea.

| Aviso | Severidad | Arreglo | Exposición en OpForce |
|---|---|---|---|
| CRLF injection en la regla `email` (PKSA-3r5d-mb8f-1qw9) | alto | Solo en 12.x | Baja: Symfony Mailer rechaza CRLF en `Address`. Aun así, conviene migrar |
| Temporary Signed URL path confusion | medio | 12.x | Firma de verificación de correo |
| XSS en la página de debug · Concurrency output injection | bajo | 12.x | Debug apagado en producción; no se usa `Concurrency` |

➡️ **Hecho en una rama aparte, `seguridad/laravel-12`** (ver la sección 9): con Laravel 12.75.0, `composer audit` queda **sin avisos**.

### npm

| Proyecto | Antes | Después |
|---|---|---|
| Raíz (`package.json`) | 6 vulnerabilidades (1 crítica: `cross-spawn`) | 5 moderadas (`glob`/`minimatch` por `blade-formatter`, herramienta de desarrollo, sin arreglo compatible) |
| Indega (`resources/js/modulos/clientes/indega`) | 13 (1 crítica, 8 altas) | 7: `xlsx` alta sin arreglo, `firebase`/`@grpc` altas, `exceljs`/`uuid` moderadas |

Versiones de la raíz:
- vite 6.4.5 → 6.4.6
- axios 1.21.0 → 1.21.1
- laravel-echo 2.3.4 → 2.6.3
- sass 1.99 → 1.108.2
- pusher-js 8.5 → 8.6
- cross-spawn 7.0.6 → 7.1.2

Versiones de Indega:
- vite 6.4.5 → 6.4.6
- firebase 12.18 → 12.19
- @react-three/drei 9.114 → 9.122
- recharts 3.10.1 → 3.11.3

Pendiente en Indega:
- **`xlsx` 0.18.5 (SheetJS), alta:** prototype pollution y ReDoS. Ya no se publica en npm, así que no hay arreglo ahí. Se usa al cargar Excel en `mod-carga.tsx`, `mod-historial.tsx` y `maestro-skus.ts`, en pantallas de administración. Propuesta: pasar a la versión oficial de `cdn.sheetjs.com` (0.20.x) o a `exceljs`, que ya está instalado.
- **`firebase`/`@grpc/grpc-js`:** los avisos son del lado servidor de gRPC. En el navegador el riesgo es bajo. `npm audit` propone volver a firebase 9 (no tiene sentido); hay que esperar un parche de Firebase.
- `exceljs` → `uuid` (moderada): solo afecta si se pasa un `buf` a uuid v3/v5/v6, cosa que no ocurre.

### PHP, Node e imágenes Docker

| Elemento | Antes | Después |
|---|---|---|
| PHP (`docker/Dockerfile`) | `php:8.3-apache` (8.3.36) | Sin cambios. 8.3 tiene parches hasta 2027. Reconstruir la imagen recoge el último parche |
| PHP (`docker/DockerfileQa`) | `php:8.2-apache` | **`php:8.3-apache`**. La 8.2 deja de recibir parches el 31-12-2026 |
| Node en las imágenes | 20 (sin soporte desde abril de 2026) | **22 LTS** |
| Composer en las imágenes | `composer:latest` (sin fijar) | **`composer:2`** |
| PostgreSQL | `postgres:17` | Sin cambios (con soporte) |

## 2. Hallazgos críticos y altos

| # | Sev. | Hallazgo | Dónde | Estado |
|---|---|---|---|---|
| C1 | **Crítico** | `/getArrModel`: cualquier usuario con sesión elegía modelo y columnas. Podía leer `users.password` y tokens, e inyectar SQL por `column`, que va dentro de `DB::raw` en `expression_concat` | `app/Http/Controllers/Controller.php::ajax`, `app/Nucleo/Helpers/consultas.php` | ✅ Solo modelos Eloquent `App\…`; columnas que existan en la tabla, con nombre simple y que no sean secretas (`$hidden`, pass/token/secret/clave/hash); `order` asc/desc; comillas escapadas en `expression_concat`. Probado: 13/13 selects reales siguen funcionando |
| C2 | **Crítico** | Laravel < 11.56.1: bypass de autenticación en TokenGuard | dependencia | ✅ 11.57.2 |
| C3 | **Crítico** | PhpSpreadsheet ≤ 5.5: SSRF/RCE en `IOFactory::load`, más XXE y DoS en los Excel subidos | dependencia | ✅ 5.12.0 |
| A1 | Alto | Inyección SQL en Agrícola: `downloadCobrosPdf/{filter}` concatenaba el filtro en `whereRaw`, y la ruta no tenía permiso | `Agricola/…/ApuntamientoControlador.php`, `ApuntamientoPdfServicio.php`, `Rutas/web.php` | ✅ Bindings, la ruta solo acepta `AAAA_M` y pide permiso `apuntamiento-index` |
| A2 | Alto | Path traversal en Trámites: `tramitesdatos/{dato}/file` servía `storage/app/TramitesDatos/` + `TRDA_VALOR`, que es texto libre. Con `../../.env` se leía el `.env` | `Tramites/…/TramiteDatoControlador.php::downloadFile` | ✅ `basename` y `realpath` dentro de la carpeta; 404 si no. Probado |
| A3 | Alto | IDOR en descargas generadas: cualquier usuario bajaba, cancelaba o borraba la exportación de otro (`app/downloads/{id}`) | `Nucleo/…/DownloadControlador.php` | ✅ Solo quien la creó, o admin/owner. Probado (403) |
| A4 | Alto | El enlace de recuperación de contraseña se armaba con la cabecera `Host`. Con `Host: atacante` el token de otra persona llegaba al sitio del atacante | `SeguridadServiceProvider` | ✅ En producción con `APP_URL` https, los enlaces de recuperar y verificar salen siempre con `APP_URL`. El resto de la app sigue usando el host de entrada (PC, túnel, red local). Probado |
| A5 | Alto | Facturación: `prefacturar`, `sendEmailCliente`, `downloadDetailExcel` y `downloadSummaryPdf` solo pedían `auth` (cualquier prefactura por id) | `Facturacion/…/PrefacturaControlador.php` | ✅ `prefactura-edit` / `prefactura-index`. Probado (403) |
| A6 | Alto | Transporte y Logística: `load`, `reiniciar` (borra inicio y fin de todas las rutas del día), `limpiarRuta`, `saveData` y `readData` solo pedían `auth` | `TransporteSecundarioControlador`, `TiempoServicioControlador` | ✅ Permisos `-index` / `-edit`/`-create`. Probado (403) |
| A7 | Alto | Indega piso: se entra solo con la cédula. El límite era solo por IP, así que cambiando de IP se podían barrer cédulas | `Indega/…/Piso/AccesoControlador.php` | 🟡 Mitigado: límite también por cédula (5 cada 15 min) y global (300/h). **Pendiente:** PIN por persona y que esa sesión solo abra `indega/piso/*` (ver A9) |
| A8 | Alto | Avisos altos en Symfony, Guzzle, commonmark y `cross-spawn` | dependencias | ✅ Actualizados |
| A9 | Alto | La sesión de piso (A7) y cualquier sesión «liviana» (portal, TIC por código) llegan a toda ruta que solo pida `auth`. Es la causa de fondo de A5, A6 y de varios medios | `Controller::__construct` | ⏳ Pendiente (diseño): middleware que limite esos roles a sus prefijos, o permiso por defecto en las acciones que no son CRUD |
| A10 | Alto | Laravel 11 sin soporte: CRLF en la regla `email` sin arreglo en 11.x | dependencia | ✅ En la rama `seguridad/laravel-12` (Laravel 12.75.0, sección 9) |
| A11 | Alto | `xlsx` (SheetJS) en Indega: prototype pollution al leer Excel | npm Indega | ✅ `medios`: SheetJS oficial 0.20.3 (misma API, sin cambios de código); se instala desde `cdn.sheetjs.com`, que debe ser accesible al construir la imagen |

## 3. Hallazgos medios

| # | Hallazgo | Dónde | Estado |
|---|---|---|---|
| M1 | XSS almacenado en el cuadro comparativo de Compras: el id de columna guardado se pintaba sin escapar (de `compras-gestionar` a admin) | `Compras/Frontend/Scripts/cuadro-comparativo.js`, `SolicitudesControlador::guardarCuadro` | ✅ `esc()` en el HTML y validación `datos.cols.*.id` |
| M2 | SSRF por dompdf en el PDF del tablero de Tesorería: la imagen base64 solo se validaba por el prefijo, así que con una comilla se inyectaba una `<img>` remota | `Tesoreria/…/TableroControlador.php` | ✅ Valor base64 completo |
| M3 | Los Excel de cargas financieras y los adjuntos de TIC no estaban en `.gitignore` | `.gitignore` | ✅ `/storage/app/financiera/` y `/storage/app/tic/` |
| M4 | Cargues: rutas propias sin permiso (checklist, finalizar, pausar/reanudar, transferir, monitor…). `PlantaAccessServicio` no restringe a quien no tiene plantas | `Cargues/Rutas/web.php`, `PlantaAccessServicio.php` | 🟡 Rama `seguridad/medios`: permisos en todas las rutas propias; el monitor también acepta `cccargue-index|cccargue-edit` para no quitar los botones a sus operadores. El filtro por planta queda como estaba (con `[]` los reportes por rol de Cargues se quedaban sin datos). ✅ `cargues-plantas`: `empleado` ya no tiene permisos cc*; un rol por planta (`cargues-sibate`, `cargues-amaga`) con su `PLNT_ID` (ver sección 13) |
| M5 | Cargues: el PDF de perfil de temperatura no comprueba la planta; update/destroy/restore no repiten el filtro de planta | `CcPerfilTemperaturaControlador::pdf`, controladores de Cargues | ✅ `medios`: `pdf`/`show` con permiso y planta; papelera (restore/forceDelete) con planta en Vehículo, Muelle, TerceroPlanta y Lote. Producto y Cliente son catálogos globales sin planta |
| M6 | Dashboards de Agrícola, Fluvial, Logística y Transporte: solo `index`/`getDataPills` piden permiso; los `sum*`/`count*` solo `auth` | `Tableros/…/DashboardControlador.php:37-41` | ✅ `medios`: el permiso cubre todos los métodos; el tablero de Transporte secundario ahora define `$class` (antes no tenía ningún permiso) |
| M7 | Fluvial `readData/{filter}` sin permiso (todos los viajes) | `TiempoFluvialControlador` | ✅ `medios`: `tiempofluvial-index|create`; fecha inválida → 422 |
| M8 | Personal: `tarifasterceros.show` y `getTarifas` sin permiso | `TarifaTerceroControlador` | ✅ `medios`: `tarifatercero-index` (y `apuntamiento-create|edit` para `getTarifas`, que usa el formulario de Agrícola) |
| M9 | Activos y Agrícola: descarga de documentos sin permiso ni comprobación de que el documento pertenezca al activo, la OT o la orden (ids consecutivos) | `ActivoFichaDocumentoControlador`, `OrdenTrabajoDocumentoControlador`, `OrdenAnotacionControlador` | ✅ `medios`: permiso + documento debe pertenecer a la ficha/OT de la URL (404); `getDataJson` también con permiso |
| M10 | Inventario y Activos: PDFs por id sin permiso (`salidas/soportes`, actas de OC y OT) | `SalidaControlador::buildPdf`, `OrdenCompraControlador`, `OrdenTrabajoControlador` | ✅ `medios`: permiso `-index` en las rutas |
| M11 | Subidas que conservan la extensión del cliente y fotos de Mantenimiento sin validar tipo ni tamaño | `OrdenAnotacion`, `ActivoFichaDocumento`, `OrdenTrabajoDocumento`, `Mantenimiento/OrdenesControlador::guardarFotos` | ✅ `medios`: extensión desde lista blanca (`extensionSegura`) y tamaño máximo |
| M12 | Fotos de apuntamientos en `public/fotos/…` con nombre predecible, sin sesión | `ApuntamientoControlador` | 🟡 `medios`: las fotos nuevas van a `storage` y se sirven por ruta con permiso; las antiguas siguen en `public/fotos/apuntamientos` hasta moverlas a mano |
| M13 | Trámites: `show` y la descarga de archivos sin permiso propio (cualquier usuario lee cualquier trámite) | `TramiteControlador`, `TramiteRadicadoControlador`, `TramiteDatoControlador` | ✅ `medios`: `show` y descarga con permisos de trámite (OR de quien ve, radica o autoriza) |
| M14 | ControlFluvial `api/sync`: las jornadas, viajes y paradas se buscan por UUID sin comprobar que sean del dispositivo (IDOR si se conoce el UUID) | `ManejaJornadasServicio.php:36-60`, `SincronizacionCampoServicio::archivo` | ✅ `medios`: cada evento y foto solo sobre jornadas/viajes/paradas/zonas del mismo dispositivo y usuario; si no, RECHAZADO |
| M15 | ControlFluvial: el token de 48 h se renueva en cada uso, sin vida máxima. Está bien hecho en lo demás: HMAC, `hash_equals`, guardado como SHA-256 y revocable | `CampoDispositivosServicio::renovar` | ✅ `medios`: vida máxima de 30 días (`DISP_EMITIDO`, migración nueva); un celular de otro usuario no se reasigna (409) salvo que esté revocado |
| M16 | Prefacturas: el token de aprobar/rechazar va ligado al cliente y no a la prefactura; acción por GET (los escáneres de enlaces del correo la disparan); no valida el estado | `PrefacturaControlador::handleApprovalOrDenial`, `ClienteToken` | ✅ `medios`: token ligado a la prefactura (`PRFA_ID`, migración nueva); el GET solo muestra la confirmación y la acción va por POST en transacción; acción inválida → 422 sin gastar el token; no se decide dos veces. Los enlaces enviados antes dejan de servir |
| M17 | Indega panel: `?bodega=` cambia de bodega sin comprobar pertenencia; `personal/tercero` permite enumerar cédulas | `Indega/…/Contexto.php`, `PanelControlador`, `PersonalControlador` | ✅ `medios`: `personal/tercero` exige `indega-operar`. `bodegas-indega`: tabla `IDG_BODEGAS_USUARIOS`; `?bodega=`, la sesión, el selector y el canal en vivo solo aceptan bodegas asignadas (owner/admin ven todas y asignan; ver sección 12) |
| M18 | Cartera: el correo del estado de cuenta va a cualquier destinatario | `CarteraControlador::enviarCliente` | ✅ `medios`: máximo 5 destinatarios, `throttle:10,1`, dominios permitidos opcionales (`CARTERA_CORREO_DOMINIOS`), envío registrado y error genérico |
| M19 | Reportes: `getData` no comprueba que el rol tenga ese reporte | `ReporteControlador.php:63` | ✅ `medios`: `getData`/`viewForm` exigen que el rol tenga el reporte (admin/owner sin filtro) |
| M20 | `CheckPasswordExpiration` nunca compara fechas. Política de contraseñas inconsistente: el reset pide 8 y `Password::defaults` 10 | `CheckPasswordExpiration.php:30`, `ResetPasswordController` | ✅ `medios`: caducidad configurable `SEGURIDAD_CONTRASENA_DIAS` (0 = no caduca, como hoy); restablecer, crear y cambiar usan `Password::defaults()`: 10 caracteres con mayúsculas, minúsculas, números y símbolos (y no filtrada en producción) |
| M21 | Con `app-upload`, el nombre de la hoja Excel decide la tabla del `insert`; se puede escribir en `users` o `model_has_roles` | `UploadDataControlador.php:62` | ✅ `medios`: tablas de seguridad (usuarios, roles, permisos, reportes, sesiones, tokens, auditoría, colas…) y nombres no simples rechazados; lista blanca opcional `SEGURIDAD_CARGA_TABLAS` |
| M22 | Con `user-edit` se puede asignar el rol `owner`, que `Gate::before` vuelve omnipotente | `UserControlador.php:195` | ✅ `medios`: solo un owner asigna/quita `owner` y edita o borra a un owner; owner/admin para `admin`; no se puede dejar el sistema sin owner; lo mismo al editar los roles owner/admin y al cambiar la clave de un owner/admin |
| M23 | CSP solo en modo reporte, con `unsafe-inline`/`unsafe-eval` | `CabecerasSeguridad.php` | ⏳ Pasar a `exigir` cuando el reporte esté limpio |
| M24 | HTML sin escapar en DataTables (`DOWN_LOG` en `title`, `email` de usuarios); Indicadores visibles para cualquier usuario | `DownloadControlador.php:57`, `UserControlador`, `IndicadoresControlador` | ✅ `medios`: `DOWN_LOG` y `email` escapados; Indicadores ya filtran por los permisos del menú (sin cambio) |

## 4. Hallazgos bajos (resumen)

- ✅ `bajos` — Inyección de fórmulas en CSV/Excel exportados: helper `celda_segura()` (antepone `'` a textos que empiezan por `= + - @`) en Compras, Facturación e Indega, y celdas de texto explícitas en Tesorería.
- ✅ `medios`/`bajos` — Mensajes con `$e->getMessage()` hacia el usuario (Cartera, Tesorería, Indega): mensaje genérico y detalle al log. Se conservan los mensajes propios para el usuario; los de SQL o de librerías ya no se muestran.
- ✅ `bajos` — Correos de verificación: a otra cuenta solo con `user-edit` o admin/owner.
- ✅ `bajos` — Canales de broadcasting: `tiemposservicios` exige `tiemposervicio-index`. `events` sigue abierto porque es el aviso global del menú.
- ✅ `bajos` — `ValidateSignature::$except` vacío: `employee` ya entra en la firma (era un flujo sin uso).
- ✅ `bajos` — Logs de trámites: solo los nombres de los campos, sin valores.
- ✅ `bajos` — Documentos de TIC: solo redirige y enlaza a http/https.
- ✅ `bajos` — Escape OData correcto (`''`) en `Sap/ServiceLayer.php`.
- ✅ `bajos` — `Firebase\Auth`: en producción la firma se verifica siempre, aunque haya emulador configurado.
- ✅ `medios`/`bajos` — ControlFluvial: no se reasigna un celular ajeno (409), y con un uuid ajeno ya no se devuelve el id de otro dispositivo (RECHAZADO).
- ⚪ Compras: precios del catálogo visibles al solicitante. **Riesgo aceptado** (decisión del 2026-12-02): en el detalle de su solicitud sigue viendo «Mejor precio: proveedor $X · ahorra $Y». Para ocultarlo bastaría con envolver la línea `cp-best` de `solicitudes/show.blade.php` en `@if ($staff)`.
- ⚪ `ComprasServicio::empresas()` da todas las empresas a quien no tiene ninguna. **Riesgo aceptado** (decisión del 2026-12-02). Hoy producción tiene una sola empresa, así que no hay exposición; revisarlo si se agrega una segunda (2 de 108 solicitantes no tienen empresa asignada).
- **Historial de git:** el `.env.example` inicial (2024) tenía `DB_PASSWORD`/`DB_EDIFICAR_PASSWORD` de ejemplo débiles. No coinciden con la contraseña real actual. No hay claves privadas, `.env`, JSON de cuentas de servicio ni tokens versionados. Recomendación: no reutilizar esas contraseñas en ningún entorno.
- `.env.example`: `LOG_LEVEL=debug` → **`warning`** (✅ cambiado).
- ✅ `bajos` — `seguridad:revisar` ya no da el falso crítico de CSRF: prueba el middleware directamente y que esté en el grupo `web` (resultado: 0 críticos).
- ✅ `bajos` — Cancelar una descarga ya no es un GET: es un POST con CSRF.
- ⏳ Apache sin `ServerName` y certificado autofirmado en la imagen. En producción, terminar TLS con un certificado real y fijar `ServerName`/`TrustHosts`.

## 5. Configuración revisada (sin hallazgos o ya correcta)

- `APP_DEBUG=false` en `.env.example` y en `docker-compose-prod.yml`; `SeguridadServiceProvider` apaga el debug en producción. QA (`APP_ENV=qa`) no tiene esa protección: hay que verificar su `APP_DEBUG`.
- Cookies de sesión: `http_only`, `secure` (con https) y `same_site=lax`; sesión de 480 min; bcrypt de 12 rondas.
- CORS: solo `APP_URL`, sin credenciales.
- Cabeceras: HSTS, `X-Frame-Options: SAMEORIGIN`, `nosniff`, `Referrer-Policy`, `Permissions-Policy` y CSP (parcial, ver M23).
- Límites de peticiones:
  - login y recuperación: 30/min por IP y 20/h por cuenta;
  - web: 600/min;
  - API de campo: 120/min, y 20/min la emisión de token.
- `VerifyCsrfToken` sin exclusiones. La única excepción es `/seguridad/csp-reporte` (intencional) más la API de campo, que va con Bearer.
- `TrustProxies` sin proxies de confianza, así que no se puede falsificar la IP por `X-Forwarded-For`.
- log-viewer y Pulse solo para admin/owner/`app-logs`. Las rutas `_dusk` y de prueba no existen en producción.
- SAP: `verificar_ssl` activo por defecto, credenciales por `env`, sin secretos en logs.

## 6. Verificación

Todo se hizo sobre la copia aislada: contenedor `opforce-seguridad` (https://localhost:8445) con el código de esta rama y la base `zafora_manuales`, copia de `zafora_nueva`.

- `php -l` en todos los PHP cambiados: sin errores.
- La app arranca con Laravel 11.57.2 y PhpSpreadsheet 5.12.0. `/login` responde 200 y `route:list` carga.
- `php artisan seguridad:revisar`: cabeceras, cookies, CORS, `.env`/`.git` no servidos. El único ✘ es el falso positivo de CSRF, que también sale con el código de `orden-arquitectura`.
- Pruebas manuales de las correcciones:
  - `getArrModel`: con `column=password` da 422 y sin hashes; la inyección en `column` da 422; una clase que no es modelo da 404; un `order` inválido da 422; el uso normal da 200.
  - Los 13 selects con búsqueda definidos en las vistas pasan la validación nueva.
  - `downloadCobrosPdf` con inyección da 404.
  - Trámites `../../.env` da 404.
  - Descarga o cancelación de otro usuario dan 403.
  - `prefacturar` y `readData` sin permiso dan 403.
  - El enlace de recuperación con `Host` falso sale con `APP_URL`.
  - PhpSpreadsheet 5 escribe y lee xlsx.

## 7. Resultado de las pruebas automáticas

Las pruebas se corrieron en la copia aislada (`zafora_manuales`) con `php artisan test`. **Resultado: 141 pasan, 21 omitidas y 5 fallan.** Ninguno de los 5 fallos viene de esta rama: los mismos fallan con el código de `orden-arquitectura` en la misma base.

| Prueba | Fallo | ¿Ocurre en la base? | Causa |
|---|---|---|---|
| `ControlFluvial\CampoSincronizacionTest::test_foto_se_pega_a_la_zona_e_idempotente` | `imagejpeg` no definida | Sí | La imagen Docker compila GD sin soporte JPEG. Falta `--with-jpeg` en `docker-php-ext-configure gd` |
| `ControlFluvial\CampoSincronizacionTest::test_evento_invalido_se_rechaza…` | Se espera `ACEPTADO` y llega `RECHAZADO` para un evento desconocido | Sí | La prueba no está al día con el servicio de sincronización |
| `Feature\IndexRouteTest` | `gestion-negocio/ordenesservicios/getData` tarda 32 s (el límite es 15) | Sí (código sin cambios) | Rendimiento con el volumen de datos de la copia |
| `Feature\ShowRouteTest` | `test/tramitesradicados/finish/1` da 404 | Sí, verificado | Ruta de prueba que necesita el registro 1 |
| `Feature\UpdateRouteTest` | `cnfg-activosfijos/activoslocaciones/1/edit` da 404 | Sí, verificado | No existe el registro 1 en la copia |

Al correr `phpunit` directamente hacen falta `-d memory_limit=1G`, porque `CampoPwaServicio` excede los 128 MB. `php artisan test` no tiene ese problema.

Compilación de assets con los lockfiles nuevos (Node 22): la raíz (`vite build`) y Indega (`npm ci` + `vite build`) compilan sin errores. Se compilaron en una carpeta temporal para no cambiar `public/indega` en esta rama.

## 8. Próximos pasos recomendados (en orden)

1. Reconstruir y desplegar la imagen con esta rama (`docker compose build`) para que entren las dependencias nuevas.
2. **A9:** limitar las sesiones livianas (piso de Indega, portal, TIC por código) a sus rutas, y dar permiso por defecto a las acciones que no son CRUD del `Controller` base. Así se cierran de una vez M4, M6, M7, M8, M10 y M13.
3. **A7:** PIN por persona en la entrada de piso de Indega.
4. **A10:** revisar y unir la rama `seguridad/laravel-12` (sección 9).
5. **A11:** reemplazar `xlsx` en Indega.
6. M14–M16 (API de campo y aprobación de prefacturas por correo), M21 y M22 (escaladas de privilegio con permisos de administración).
7. CSP en modo `exigir` (M23) y la expiración real de contraseñas (M20).

## 9. Migración a Laravel 12 (rama `seguridad/laravel-12`)

Esta rama sale de `seguridad/auditoria-2026-12` y tiene todo lo anterior más la migración. Sirve para cerrar los avisos de Laravel 11, que ya no recibe parches (A10).

| Paquete | Antes | Después |
|---|---|---|
| laravel/framework | 11.57.2 | **12.75.0** |
| owen-it/laravel-auditing | 13.7.5 | **14.0.7** (la 13 no admite Laravel 12) |
| yajra/laravel-datatables-oracle | 11.1.8 | **12.7.3** (la 11 no admite Laravel 12) |
| symfony/polyfill-php84 | — | 1.43.0 (nueva dependencia) |

El resto de paquetes (Pulse, Reverb, spatie/permission 6, log-viewer 3, PHPUnit 11, Dusk 8…) ya admitía Laravel 12 sin cambiar de versión.

- **`composer audit`: sin avisos.** Ya no hace falta `COMPOSER_NO_SECURITY_BLOCKING`.
- **Código:** solo cambia `config/audit.php`, donde la clave `resolver` pasa a `resolvers` como pide laravel-auditing 14. Con la clave antigua, `Audit::getMetadata` no veía la IP, el agente ni la URL.
- **Cambios incompatibles de la guía 11 → 12 revisados:**
  - no afectan a OpForce: no se usa `HasUuids`, `Schema::getTables`/`getViews`/`getTypes`, `Concurrency`, `mergeIfMissing`, ni gramáticas o repositorios de tokens propios;
  - el disco `local` mantiene su raíz explícita `storage/app`, así que no se mueve a `private`;
  - la regla `image` deja de aceptar SVG, lo que es más seguro (la usan Compras e Inventario).

**Verificación en la copia aislada:**
- La app arranca con 12.75.0 y `/login` responde 200.
- `seguridad:revisar` da el mismo resultado que en Laravel 11 (solo el falso positivo de CSRF).
- Todas las pruebas manuales de la sección 6 siguen dando el mismo resultado: `getArrModel`, Agrícola, Trámites, descargas, permisos y el enlace de recuperación con Host falso.
- Los 13 selects reales pasan la validación.
- La auditoría de cambios registra `updated` con IP y URL.
- PHPUnit da los **mismos 5 fallos** que en Laravel 11 y en `orden-arquitectura` (sección 7), y ninguno nuevo: módulos 164 pruebas (1 error, 1 fallo, 21 omitidas) y Feature 3.
- `ordenesservicios/getData` tarda unos 130 s en la copia **igual en Laravel 11 (base) que en 12**: es lentitud que ya existía, no una regresión.

**Antes de unir:** probar a mano las pantallas con DataTables (yajra 12) y el historial de auditoría en un entorno de QA, porque las pruebas automáticas no cubren su interfaz. Después, reconstruir la imagen.

## 10. Correcciones de severidad media (rama `seguridad/medios`)

Esta rama sale de `seguridad/laravel-12`. Corrige A11 (`xlsx`) y los medios M4–M22 y M24; el estado de cada uno está en las tablas de las secciones 2 y 3. Siguen pendientes M23 (CSP en modo exigir), la parte de bodegas de M17, mover las fotos antiguas de M12 y la parte de roles de M4.

**Migraciones nuevas (hay que ejecutarlas al desplegar, `php artisan migrate`):**

| Migración | Qué hace | Si no se ejecuta |
|---|---|---|
| `Facturacion/…/2026_12_01_000001_add_prfa_id_to_clientes_tokens` | `CLIENTES_TOKENS.PRFA_ID` (nullable, con índice) | **Falla** el envío del correo de prefactura y el enlace de aprobación. Ejecutarla antes de desplegar el código |
| `ControlFluvial/…/2026_12_01_000001_control_fluvial_dispositivo_emitido` | `FLU_DISPOSITIVOS.DISP_EMITIDO` (nullable) | La app funciona, pero sin el tope de 30 días |

**Cambios que notarán los usuarios:**
- **Prefacturas:** el cliente confirma con un clic más. Los enlaces enviados antes del despliegue dejan de servir y hay que reenviar esos correos.
- **App de campo:** los celulares tendrán que volver a entrar cada 30 días. Un evento sobre una jornada de otro celular o de otro usuario queda RECHAZADO. Un celular de otro usuario no se reasigna (409) salvo que esté revocado; la app muestra «No se pudo entrar».
- **Contraseñas:** las nuevas exigen 10 caracteres con mayúsculas, minúsculas, números y símbolos. La caducidad está apagada por defecto (`SEGURIDAD_CONTRASENA_DIAS=0`).
- **Roles:** quien edita usuarios sin ser owner/admin recibe 403 al tocar a un owner/admin o esos roles.
- **Permisos nuevos en rutas que antes solo pedían sesión:** Activos (PDFs y documentos), Inventario (soporte de salida), Agrícola (anotaciones, fotos, cobros), Fluvial, Personal (tarifas), Trámites y los tableros. Quien entraba sin el permiso del recurso ahora recibe 403. Conviene revisar en QA, con los roles reales, que nadie que las use legítimamente se quede fuera.
- **Cartera:** máximo 5 destinatarios por envío del estado de cuenta.
- **Indega:** `xlsx` se instala desde `cdn.sheetjs.com`, así que el `docker build` necesita salida a ese dominio.

**Verificación en la copia aislada:**
- Las dos migraciones corren bien.
- `php -l` sin errores y la app arranca.
- 4 pruebas funcionales temporales pasan (28 aserciones):
  - aprobación de prefactura: el GET no gasta el token, un token no sirve para otra prefactura, una acción inválida da 422 sin gastarlo, aprobar funciona y la segunda decisión se rechaza;
  - solo un owner asigna `owner`;
  - la carga por Excel rechaza `users`, `model_has_roles`, `roles`, `report_role` y nombres con esquema o `;`;
  - la política de contraseñas.
- PHPUnit da los **mismos 5 fallos** que la base (sección 7) y ninguno nuevo. Las pruebas existentes de ControlFluvial siguen pasando salvo esas dos.
- Un revisor independiente leyó el diff completo. Sus tres regresiones ya están corregidas en la rama:
  - el filtro por planta revertido;
  - los botones del monitor de Cargues;
  - la política de contraseñas, que había quedado más laxa.
- Compilación de Indega con SheetJS 0.20.3: correcta. `tsc` solo da un error de tipos que ya existía en `shims/next-dynamic.tsx`.

**No cubierto por las pruebas automáticas:** las pantallas de cada módulo con roles reales (403 inesperados), la app de campo en un celular y el flujo de correo de prefactura de punta a punta. Hay que revisarlos en QA.

## 11. Hallazgos bajos (rama `seguridad/bajos`)

Esta rama sale de `seguridad/medios`. Corrige los bajos marcados con ✅ `bajos` en la sección 4, y además:
- **Fotos antiguas de apuntamientos (M12):** comando nuevo `php artisan agricola:mover-fotos`. Por defecto solo simula; con `--ejecutar` mueve las imágenes de `public/fotos/apuntamientos` a `storage/app/fotos/apuntamientos`, deja lo que no sea imagen o ya exista, y no toca la BD. La ruta de fotos ya busca en los dos sitios, así que se puede correr en cualquier momento después del despliegue.
- **`seguridad:revisar`:** ya no da el falso crítico de CSRF (resultado: **0 críticos**).

**Cambios que notarán los usuarios:**
- En Excel, un texto exportado que empiece por `=`, `+`, `-` o `@` aparece con `'` delante (por ejemplo, un teléfono `+57…`).
- Los errores de carga de Tesorería e Indega muestran un mensaje genérico; el detalle queda en el log.
- Cancelar una descarga pide confirmación (botón del modal).

**Verificación en la copia aislada:**
- `php -l` sin errores y la app arranca.
- El comando de fotos se probó con un archivo de prueba: movió la imagen y dejó un `.php`.
- 8 pruebas funcionales temporales (43 aserciones) pasan: las 4 de la sección 10 más `celda_segura`, cancelar descarga solo por POST (el GET ya no cambia el estado), el canal `tiemposservicios` rechaza a quien no tiene el permiso, y añadir `employee` a un enlace firmado invalida la firma.
- PHPUnit da los **mismos 5 fallos** que la base (sección 7), en las mismas rutas, y ninguno nuevo.

**Pendientes que necesitan decisión:**
- **CSP en modo exigir (M23):** antes hay que revisar los reportes de `/seguridad/csp-reporte` en producción. Exigirla a ciegas puede romper pantallas.
- ~~**Bodegas por usuario en Indega (M17)**~~: resuelto en la sección 12.
- ~~**Filtro por planta en Cargues (M4)**~~: resuelto en la sección 13.
- ~~**Compras**~~: se dejan como están, como riesgo aceptado (sección 4).
- **Apache:** `ServerName` y un certificado real en producción, que son de infraestructura.

## 12. Bodegas por usuario en Indega (rama `seguridad/bodegas-indega`)

Esta rama sale de `seguridad/bajos` y cierra M17: antes, cualquier usuario del panel podía abrir cualquier bodega con `?bodega=` y escuchar su canal en vivo.

**Cómo queda:**
- **Tabla nueva `IDG_BODEGAS_USUARIOS`** (`BODE_ID`, `USER_ID`, traza de creación; única por par). La migración `Indega/BaseDeDatos/Migraciones/2026_12_01_000001_create_idg_bodegas_usuarios.php` la crea.
- **Permiso nuevo `indega-bodegas`**, dado a `owner` y `admin`. Quien lo tiene ve todas las bodegas y es quien asigna.
- **Los demás usuarios del panel** (`indega-operar` o `clientes-indega`) solo ven las bodegas que tienen asignadas. Eso aplica a `?bodega=`, a la bodega guardada en la sesión, a la lista del selector y al canal `indega.bodega.{id}`. Si piden una que no tienen, siguen en la suya. Si no tienen ninguna, reciben 403 con el mensaje «No tienes bodegas de INDEGA asignadas».
- **Dónde se asigna:** Indega › Configuración › **Acceso a la bodega**. La pestaña solo aparece con `indega-bodegas`. Lista a los usuarios con permiso de INDEGA y se marca quién entra a la bodega abierta. Solo se aceptan usuarios con ese permiso, y cada cambio queda en el log.
- **El filtro está en un solo sitio**, `Contexto::bodega()` / `bodegasDe()` / `puedeVer()`. Todas las acciones del panel pasan por ahí.
- **La app de piso no cambia:** cada persona sigue en la bodega de su registro en `IDG_PERSONAL`.

**Al desplegar:**
- `php artisan migrate` asigna las bodegas que ya existen (hoy solo «INDEGA · FEMSA») a todos los usuarios que tienen `indega-operar` o `clientes-indega`. Nadie pierde acceso. En la copia de `zafora_nueva` fueron 38 usuarios.
- Las bodegas que se creen después empiezan sin nadie asignado.
- Un usuario que reciba el permiso de INDEGA más adelante también necesita que un owner o admin le asigne la bodega.

**Verificación en la copia aislada:** 5 pruebas funcionales temporales (34 aserciones) pasan:
- un operador no cambia a una bodega ajena, ni por `?bodega=` ni manipulando la sesión, y no la ve en el selector;
- el canal en vivo rechaza la bodega ajena;
- un operador sin asignación recibe 403;
- el admin ve todas, lista, asigna (ignora ids que no son candidatos) y quita; después de asignar, el operador ya puede entrar;
- un operador recibe 403 al consultar o guardar el acceso.

## 13. Roles por planta en Cargues (rama `seguridad/cargues-plantas`)

Esta rama sale de `seguridad/bodegas-indega` y cierra la parte de roles de M4.

**Situación en producción antes del cambio:**
- Ningún rol tenía planta asignada.
- El rol `empleado` (107 usuarios) tenía 56 de los 60 permisos de Control Cargues, así que cualquier empleado veía y editaba los cargues de Sibaté y de Amagá. El filtro de `PlantaAccessServicio` nunca se activaba.
- En la práctica solo el usuario `admin` había registrado datos de Cargues: 168 cargues entre agosto y noviembre de 2026.

**Cómo queda** (migración `Cargues/BaseDeDatos/Migraciones/2026_12_02_000001_cargues_roles_por_planta.php`):
- **Un rol por planta:** `cargues-sibate` («Cargues · Sibaté», `PLNT_ID` 1) y `cargues-amaga` («Cargues · Amagá», `PLNT_ID` 2), cada uno con los mismos 56 permisos `cc*` que tenía `empleado`. Si se crea otra planta, su rol se hace a mano en Seguridad › Roles, con su planta asignada.
- **`empleado` pierde todos los permisos `cc*`:** un empleado sin rol de planta ya no ve Cargues (403).
- **Quien tiene un rol de planta** solo ve y edita los cargues, muelles, vehículos y demás de esa planta. Si tiene los dos roles, ve las dos.
- **Admin y owner** no tienen planta y siguen viendo todo.
- **`down()`** devuelve los permisos a `empleado` y borra los roles creados.

**Al desplegar:** después de `php artisan migrate`, un admin asigna en Seguridad › Usuarios el rol `Cargues · Sibaté` o `Cargues · Amagá` a cada operador de Cargues. Hasta entonces, solo admin y owner ven el módulo.

**Verificación en la copia aislada:** 4 pruebas funcionales temporales (22 aserciones) pasan:
- se crean los roles con su planta y permisos, y `empleado` queda sin `cc*`;
- un empleado sin rol de planta recibe 403 en el listado de cargues;
- con `cargues-sibate`, `plantaIdsPermitidos()` devuelve `[1]` y la edición de un cargue de Amagá da 403, mientras que uno de Sibaté se abre;
- admin sigue sin restricción.

`migrate:rollback` y un nuevo `migrate` sobre la copia dejan los permisos como se espera.
