# Patrones de diseño

Estos son los patrones que **ya usa** EcoGestion, dónde están y cuándo aplicarlos. La regla es usar un patrón cuando resuelve un problema real del código, no por decoración. Por eso no hay, por ejemplo, una capa de repositorios: Eloquent ya cumple ese papel y otra capa solo agregaría archivos.

## Arquitectura

### Monolito modular

* **Qué es**: una sola aplicación dividida en módulos con límites claros (`app/Modulos/<Proceso>/<Módulo>`), cada uno con su backend, pantallas, rutas, tablas y README.
* **Por qué**: un solo despliegue y una sola base de datos, pero cada proceso se entiende, se prueba y se cambia por separado ([decisión 1](decisiones.md#1-monolito-modular-y-no-microservicios)).
* **Regla**: un módulo puede usar el núcleo, las integraciones y `app/Models`; el núcleo nunca usa un módulo. Si dos módulos necesitan lo mismo, se sube al núcleo.

### MVC + capa de servicios

* **Dónde**: `Controllers/` (entrada), `Services/` (reglas), `Models/` (datos), vistas en `resources/views/modulos/…`.
* **Cuándo crear un servicio**: cuando una regla de negocio se usa desde más de un controlador, desde un comando o un trabajo en cola, o cuando el controlador pasa de unas 30 líneas de lógica. Ejemplos: `Compras/Abastecimiento/Services/Compras.php` (permisos y etapas), `EnviosSap.php` (armar y enviar el documento), `Analitica/Indicadores/Services/AreaMetrics.php`.

## Patrones de comportamiento

### Método plantilla (Template Method)

* **Dónde**: `App\Http\Controllers\Controller`, la base de los CRUD. Define el algoritmo completo (`store` → validar → `beforeSave` → guardar → relaciones → `afterSave` → responder), y cada controlador hijo solo cambia los pasos que necesita.
* **Ejemplo**: `GerenciaController` declara `$route`, `$vista` y `$class` y sobreescribe `getArrays()` para llenar las listas del formulario. Todo lo demás lo hereda.
* **Otro caso**: `Analitica/Tableros/Controllers/DashboardController` es la base de los tableros operativos (fluvial, logística, transporte, agrícola).

### Estrategia (Strategy)

* **Dónde**: `app/Integraciones/Sap`. La interfaz `ConectorSap` tiene tres estrategias: `ServiceLayer` (SAP B1 real), `ApiHttp` (API intermedia) y `Simulado` (pruebas). `Sap::conector()` elige según `SAP_DRIVER`, y el resto del sistema no sabe cuál se usa.
* **Cuándo usarlo**: siempre que haya una conexión externa. Escriba la interfaz y una implementación simulada, para poder trabajar y probar sin el sistema real.

### Observador (Observer) y eventos

* **Dónde**: `GestionHumana/Personal/Observers` (reacciona a cambios de un modelo); `Administrativa/Facturacion/Events` + `Listeners` (al crear una prefactura se revisan los apuntamientos y se avisa al cliente); `GestionHumana/Tramites/Events`; auditoría automática de owen-it en todos los modelos.
* **Cuándo**: cuando algo debe pasar *como consecuencia* de otra cosa y no debe acoplarse a quien la origina (un correo al cerrar un trámite, recalcular algo al guardar).

### Comando + cola (Command / Job)

* **Dónde**: `…/Jobs/`, por ejemplo `Compras/Abastecimiento/Jobs/EnviarOrdenSap.php` (con reintentos) y los correos de inventario y órdenes de trabajo.
* **Cuándo**: trabajo lento o que depende de otro sistema (correos, SAP, reportes grandes). El usuario no espera; si falla, se reintenta (`php artisan compras:sap-reintentar`).

## Patrones de estructura

### Fachada (Facade)

* **Dónde** (ejemplo histórico; se retiró con la versión anterior de Indega en diciembre de 2026): `app/Integraciones/Firebase/Firebase.php` daba una sola puerta, `Firebase::auth()`, `::db()`, `::mensajeria()` y `::almacenamiento()`, sobre las piezas que hablan con Google por REST (credenciales, tokens, Firestore…).
* **Cuándo**: cuando un subsistema tiene varias piezas y los módulos solo necesitan una entrada sencilla.

### Adaptador (Adapter)

* **Dónde** (histórico, retirado en diciembre de 2026): `resources/js/modulos/clientes/indega/shims/`. La app de Indega se escribió para Next.js; los adaptadores (`next-navigation`, `next-link`, `api-base`, `sesion`) le dan la misma interfaz dentro de EcoGestion sin reescribirla.
* **También**: `app/Nucleo/Compatibilidad/clases-reubicadas.php` adapta los nombres viejos de las clases a los nuevos.

### Composición con traits (Concerns)

* **Dónde**: `app/Nucleo/Concerns` (comportamiento común de modelos, migraciones y semillas) y `app/Http/Controllers/Concerns` (`GuardaRegistros`, `EliminaRegistros`, `BotonesDeAcciones`).
* **Cuándo**: cuando varias clases comparten un comportamiento que no es su «tipo» (no tiene sentido una herencia).

### Registro / configuración declarativa

* **Dónde**: `config/areas.php` declara el mapa de procesos, y con eso el menú, los inicios de área, el mapa 3D y los requerimientos se arman solos (`AreaMenu`). `config/guias.php` declara las mini guías.
* **Cuándo**: cuando agregar algo nuevo debe ser «agregar una entrada», no tocar código en varios lugares.

## Patrones de creación

### Generador desde plantillas

* **Dónde**: `docs/plantilla-modulo/` (se copia a `app/Modulos/{Modulo}/`).
* **Para qué**: que todo módulo nuevo nazca con la misma estructura, nombres y convenciones.

### Fábrica de conectores

* **Dónde**: `Sap::conector()` crea la estrategia correcta según la configuración.

## En el frontend

| Patrón | Dónde | Idea |
|---|---|---|
| Plantilla de página (layout) | `nucleo/layouts/plane` → `nucleo/layouts/menu` → la pantalla | Toda pantalla hereda el mismo cascarón y solo llena sus secciones |
| Componentes | `<x-forms.input>`, `<x-forms.select>`, `nucleo/ui/*` | Un campo o un modal se define una vez y se reutiliza |
| Mejora progresiva | `resources/js/plataforma/formularios.js` y `tablas.js` | El HTML funciona solo; el JS agrega el avance de obligatorios, Ctrl+S y la vista de tarjetas a **todos** los formularios y tablas sin tocar cada pantalla |
| CSS por capas | `ecogestion.css` | Primero variables (colores, claro/oscuro), luego base, componentes y pantallas |

## Lo que se evita

* **Clases «hace de todo»**: si un archivo pasa de unas 400 líneas, se divide por responsabilidad. Así se hizo con el controlador base y con los helpers.
* **Lógica en las vistas**: las vistas reciben datos listos; no consultan la base de datos.
* **Copiar y pegar entre módulos**: lo repetido sube al núcleo.
* **Capas vacías**: no se crean interfaces, repositorios ni DTO que solo pasen datos de un lado a otro.
