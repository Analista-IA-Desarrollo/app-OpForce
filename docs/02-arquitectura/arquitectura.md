# Arquitectura de EcoGestion

## En una frase

EcoGestion es un **monolito modular** en Laravel 11 (PHP 8.2+) sobre PostgreSQL: una sola aplicación y una sola base de datos, dividida **por procesos de negocio**. Cada proceso tiene sus módulos, y cada módulo tiene su backend, sus pantallas, sus rutas y sus tablas, siempre en el mismo lugar.

## Vista general

```
                 ┌──────────────────────────── Navegador ─────────────────────────────┐
                 │  Blade + Bootstrap 3 + jQuery/DataTables     │  React (app Indega)  │
                 │  Diseño EcoGestion (CSS/JS de plataforma)    │  three.js (ciudad 3D)│
                 └───────────────────┬──────────────────────────┴──────────┬──────────┘
                                     │ HTTP · sesión web                   │ HTTP · ID token de Firebase
┌────────────────────────────────────▼─────────────────────────────────────▼──────────────────┐
│ LARAVEL                                                                                      │
│  routes/web.php (login, 404) + app/Modulos/<Proceso>/<Módulo>/rutas.php (todo lo demás)       │
│                                                                                              │
│  Middleware ── auth · permisos (spatie) · contraseña vencida · CSRF                           │
│      │                                                                                       │
│  Controladores (por módulo) ──► Servicios (reglas de negocio) ──► Modelos (Eloquent)          │
│      │                               │                              │                        │
│  Vistas Blade                   Jobs (cola) · Mail · Eventos     Auditoría (owen-it)          │
│  (resources/views/modulos/…)    Commands (artisan)               Borrado lógico + traza       │
│                                                                                              │
│  app/Nucleo (bases, traits, helpers)   ·   app/Integraciones (SAP, Firebase, Indega)          │
└──────────┬─────────────────────────────────────┬────────────────────────────────┬───────────┘
           │ PDO                                 │ HTTP                           │ HTTP (REST)
   ┌───────▼────────┐                 ┌──────────▼──────────┐          ┌──────────▼───────────┐
   │ PostgreSQL     │                 │ SAP Business One    │          │ Firebase (Indega)    │
   │ esquema        │                 │ Service Layer o API │          │ Auth · Firestore ·   │
   │ siamotools     │                 │ (órdenes de compra) │          │ FCM · Storage        │
   └────────────────┘                 └─────────────────────┘          └──────────────────────┘
```

> **Cambio de diciembre de 2026:** el bloque «React (app Indega)» y la caja «Firebase (Indega)» del dibujo ya no existen. Indega es un módulo nativo (Blade + JavaScript sin compilar, tablas `IDG_*` en PostgreSQL) con la misma sesión web que el resto. Ver [wms-indega.md](../modulos/wms-indega.md).

## Las capas

| Capa | Dónde | Responsabilidad | No debe |
|---|---|---|---|
| **Rutas** | `app/Modulos/<P>/<M>/rutas.php` | URL → controlador, con su middleware y permiso | tener lógica |
| **Controladores** | `…/Controllers/` | Recibir la petición, validar, llamar al servicio o al modelo, devolver vista o JSON | tener reglas de negocio largas ni SQL armado a mano |
| **Servicios** | `…/Services/` | Reglas de negocio de un proceso (p. ej. `Compras`, `EnviosSap`, `AreaMetrics`) | conocer la petición HTTP |
| **Modelos** | `…/Models/` | Tabla, relaciones, reglas de validación (`rules()`), alcances | llamar a servicios externos |
| **Trabajos, correos, eventos** | `…/Jobs`, `…/Mail`, `…/Events`, `…/Listeners` | Trabajo en segundo plano y notificaciones | bloquear la petición del usuario |
| **Integraciones** | `app/Integraciones/` | Hablar con SAP y Firebase detrás de una interfaz | saber de pantallas |
| **Vistas** | `resources/views/modulos/<p>/<m>/` | Mostrar; heredan el cascarón `nucleo.layouts.menu` | consultar la base de datos |
| **Núcleo** | `app/Nucleo/`, `resources/views/nucleo/` | Lo compartido por todos los módulos | depender de un módulo |

Regla de dependencias: **un módulo puede usar el núcleo, las integraciones y los modelos compartidos (`app/Models`); el núcleo nunca usa un módulo.** Si dos módulos necesitan lo mismo, eso se sube al núcleo.

## Cómo viaja una petición

Ejemplo: alguien guarda un equipo en *Tecnología → Infraestructura*.

1. `POST /infraestructura/equipos` entra por `public/index.php`.
2. `ModulosServiceProvider` ya registró `app/Modulos/Tecnologia/Infraestructura/rutas.php`; la ruta exige sesión (`auth`).
3. `EquiposController@store` pide al servicio `Services/Infraestructura` que compruebe el permiso `infra-gestionar` y valida los datos.
4. El servicio guarda con los modelos (`ActivoFicha`, `Especificacion`); el modelo llena la traza (`*_CREADOPOR`) y la auditoría registra el cambio.
5. El controlador redirige a la ficha; la vista `resources/views/modulos/tecnologia/infraestructura/equipos/show.blade.php` hereda `nucleo.layouts.menu` (barra superior, menú del área, mini guía).

## Las piezas que unen los módulos

### `App\Providers\ModulosServiceProvider`

* **Rutas**: carga cada `app/Modulos/*/*/rutas.php` con el grupo `web`.
* **Comandos**: registra los `Commands/*.php` de cada módulo.
* **Proveedores del módulo**: registra los `Providers/*ServiceProvider.php` de cada módulo (para observers, listeners o comandos que el módulo engancha a otros; p. ej. `Administrativa/Mantenimiento/Providers/FuentesServiceProvider.php`).
* **Migraciones**: registra cada subcarpeta de `database/migrations/`.
* **Compatibilidad**: `app/Nucleo/Compatibilidad/clases-reubicadas.php` mapea los nombres viejos de las clases (antes de las reorganizaciones) a los actuales con `class_alias`. Así siguen funcionando los registros de auditoría, los trabajos en cola y los reportes guardados con el nombre antiguo.
* **morphMap**: la auditoría y los roles siguen guardando `App\Models\X`, de modo que el historial sigue enlazado.

### Mapa de procesos y menú: `config/areas.php` + `AreaMenu`

`macroprocesos` → `domains` (procesos, la barra superior) → `areas` (módulos, con su inicio) → `items` (opciones del menú, con URL, ícono, sección y permisos). `AreaMenu::build()` arma lo que ve cada usuario. La misma estructura alimenta el mapa de procesos (ciudad 3D), el inicio y los requerimientos generados.

### Controlador base CRUD: `App\Http\Controllers\Controller`

Casi todos los catálogos heredan de él (patrón *método plantilla*): `index`, `create`, `store`, `edit`, `update`, `destroy`, papelera y botones de acción. El controlador hijo solo declara `$route`, `$vista` y `$class`, y sobreescribe los ganchos que necesite (`getArrays`, `beforeSave`, `afterSave`, `preDestroy`). La lógica está repartida en `Http/Controllers/Concerns/` (`GuardaRegistros`, `EliminaRegistros`, `BotonesDeAcciones`).

### Indicadores: `App\Modulos\Analitica\Indicadores\Services\AreaMetrics`

Un método `area<Nombre>()` por área devuelve KPI, desglose, tendencia y alertas del periodo, con 5 minutos de caché. Lo usan el inicio de cada área y el tablero ejecutivo.

### Integraciones

| Carpeta | Qué conecta | Cómo |
|---|---|---|
| `app/Integraciones/Sap` | SAP Business One | Interfaz `ConectorSap` con tres implementaciones: `ServiceLayer`, `ApiHttp`, `Simulado` (se elige por `.env`) — [detalle](../integraciones/sap.md) |
| `app/Integraciones/Indega` | Resumen de indicadores de Indega | Cliente para el portal del cliente; llama a `Indega/Backend/Servicios/ResumenServicio` (PostgreSQL) |

## Frontend

El frontend es Blade (servidor) con un diseño propio, y dos aplicaciones de navegador:

* **Diseño EcoGestion**: `resources/css/plataforma/ecogestion.css` y `resources/js/plataforma/*.js` se **incrustan** en cada página desde `nucleo/layouts/plane.blade.php`. No requieren compilar: un cambio se ve al recargar.
* **Vite** compila `resources/css/app.css` y `resources/js/app.js` (estilos base, Font Awesome, Echo) a `public/build`.
* **Indega** (WMS): Blade + JavaScript sin compilar y three.js para la ciudad 3D y el camión, todo en `app/Modulos/Indega/Frontend`. Ya no hay app React ni `public/indega`.
* **Ciudad 3D** del mapa de procesos: módulo ES en `resources/js/plataforma/ciudad3d.js` con three.js servido desde `resources/js/libs/three/`.

Detalle en [frontend](../03-desarrollo/frontend.md).

## Despliegue

Docker Compose con cuatro servicios: `web` (Apache + PHP), `queue` (cola), `scheduler` (tareas programadas) y `db` (PostgreSQL). `app/`, `resources/`, `routes/`, `config/` y `storage/` se montan desde la carpeta; `.env` y `public/` van dentro de la imagen. Detalle en [despliegue](../04-operacion/despliegue.md).

## Ver también

* [Estructura del proyecto](../ARQUITECTURA.md): el árbol completo, carpeta por carpeta.
* [Patrones de diseño](patrones-de-diseno.md) y [decisiones](decisiones.md).
* [Base de datos](base-de-datos.md).
