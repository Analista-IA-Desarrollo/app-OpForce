# Operaciones · Cargue y Descargue

> Módulo `Logistica` · clave `logistica` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Tiempos de cargue y descargue en andén, monitoreo en vivo y cumplimiento de la meta.

## Pantallas

Rutas GET del módulo (20 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/dashboard/logistico` | `dashboard.logistico` | `Backend\Controladores\DashboardOperacionLogisticaControlador@index` | `sesión`, `admin`, `dashboard-logistico`, `logistico-index`, `app-dashboard-logistico` |
| `/dashboard/logistico/getDataPills` | `dashboard.logistico.getDataPills` | `Backend\Controladores\DashboardOperacionLogisticaControlador@getDataPills` | `sesión`, `admin`, `dashboard-logistico`, `logistico-index`, `app-dashboard-logistico` |
| `/dashboard/logistico/countViajesPorDestino` | `dashboard.logistico.countViajesPorDestino` | `Backend\Controladores\DashboardOperacionLogisticaControlador@countViajesPorDestino` | `sesión`, `admin`, `dashboard-logistico`, `logistico-index`, `app-dashboard-logistico` |
| `/dashboard/logistico/countViajesPorDestinoDescargue` | `dashboard.logistico.countViajesPorDestinoDescargue` | `Backend\Controladores\DashboardOperacionLogisticaControlador@countViajesPorDestinoDescargue` | `sesión`, `admin`, `dashboard-logistico`, `logistico-index`, `app-dashboard-logistico` |
| `/dashboard/logistico/countViajesPorTurno` | `dashboard.logistico.countViajesPorTurno` | `Backend\Controladores\DashboardOperacionLogisticaControlador@countViajesPorTurno` | `sesión`, `admin`, `dashboard-logistico`, `logistico-index`, `app-dashboard-logistico` |
| `/dashboard/logistico/sumTiempoPromedioPorTurno` | `dashboard.logistico.sumTiempoPromedioPorTurno` | `Backend\Controladores\DashboardOperacionLogisticaControlador@sumTiempoPromedioPorTurno` | `sesión`, `admin`, `dashboard-logistico`, `logistico-index`, `app-dashboard-logistico` |
| `/dashboard/logistico/sumViajesPromedioPorTurno` | `dashboard.logistico.sumViajesPromedioPorTurno` | `Backend\Controladores\DashboardOperacionLogisticaControlador@sumViajesPromedioPorTurno` | `sesión`, `admin`, `dashboard-logistico`, `logistico-index`, `app-dashboard-logistico` |
| `/dashboard/tiemposservicios` | `dashboard.tiemposservicios` | `Backend\Controladores\DashboardTiempoServicioControlador@index` | `sesión`, `admin`, `dashboard-tiemposervicio`, `tiemposervicio-index`, `app-dashboard-tiemposervicio` |
| `/dashboard/tiemposservicios/media` | `dashboard.tiemposservicios.media` | `Backend\Controladores\DashboardTiempoServicioControlador@media` | `sesión`, `admin`, `dashboard-tiemposervicio`, `tiemposervicio-index`, `app-dashboard-tiemposervicio` |
| `/dashboard/tiemposservicios/stats` | `dashboard.tiemposservicios.stats` | `Backend\Controladores\DashboardTiempoServicioControlador@stats` | `sesión`, `admin`, `dashboard-tiemposervicio`, `tiemposervicio-index`, `app-dashboard-tiemposervicio` |
| `/dashboard/tiemposservicios/getDataPills` | `dashboard.tiemposservicios.getDataPills` | `Backend\Controladores\DashboardTiempoServicioControlador@getDataPills` | `sesión`, `admin`, `dashboard-tiemposervicio`, `tiemposervicio-index`, `app-dashboard-tiemposervicio` |
| `/gestion-operativa/tiemposservicios` | `gestion-operativa.tiemposservicios.index` | `Backend\Controladores\TiempoServicioControlador@index` | `sesión`, `tiemposervicio-index`, `web` |
| `/gestion-operativa/tiemposservicios/create` | `gestion-operativa.tiemposservicios.create` | `Backend\Controladores\TiempoServicioControlador@create` | `sesión`, `tiemposervicio-create`, `web` |
| `/gestion-operativa/tiemposservicios/{tiemposservicio}/edit` | `gestion-operativa.tiemposservicios.edit` | `Backend\Controladores\TiempoServicioControlador@edit` | `sesión`, `tiemposervicio-edit`, `web` |
| `/gestion-operativa/tiemposservicios/getData` | `gestion-operativa.tiemposservicios.getData` | `Backend\Controladores\TiempoServicioControlador@getData` | `sesión`, `tiemposervicio-index`, `web` |
| `/gestion-operativa/tiemposservicios/readData/{filter}` | `gestion-operativa.tiemposservicios.readData` | `Backend\Controladores\TiempoServicioControlador@readData` | `sesión`, `tiemposervicio-index`, `web` |

## Tablas

| Tabla | Dónde |
|---|---|
| `TIEMPOSSERVICIOS` | `Backend/Modelos/TiempoServicio` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Controllers/Controller`, `Models/ModelWithSoftDeletes`, `Models/Selector`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Modelos/Empleador`, `Concerns/MigrationTrait`, `Concerns/SelectorTrait`, `vista nucleo.layouts.menu`, `vista nucleo.ui.datatable.datatable-ajax`, `vista nucleo.ui.forms.buttons`, `vista nucleo.ui.forms.input`, `vista nucleo.ui.modals.modal-withaction`
- **Otro módulo: Personal** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Tercero`, `Backend/Modelos/Turno`
- **Otro módulo: Tableros** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Controladores/DashboardControlador`

## Quién lo usa

- **Permisos**: `admin`, `dashboard-logistico`, `logistico-index`, `app-dashboard-logistico`, `dashboard-tiemposervicio`, `tiemposervicio-index`, `app-dashboard-tiemposervicio`, `web`, `tiemposervicio-create`, `tiemposervicio-edit`, `tiemposervicio-delete`
- **Código fuera del módulo**: `app/Modulos/Personal/Backend/Modelos/Tercero.php`, `app/Nucleo/Backend/Controladores/Reportes/RptTiemposServiciosControlador.php`, `app/Nucleo/Backend/Modelos/Empleador.php`, `database/seeders/TiemposServicioTableSeeder.php`

## Estructura

```
Backend/Controladores/                              3 archivos
Backend/Eventos/                                    1 archivo
Backend/Modelos/                                    1 archivo
BaseDeDatos/Migraciones/                            3 archivos
Frontend/Estilos/                                   1 archivo
Frontend/Scripts/                                   1 archivo
Frontend/Vistas/tiempos-servicio/                   4 archivos
Rutas/                                              1 archivo
```

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
- **Relación con INDEGA:** los servicios se registran a mano con los orígenes y destinos de FEMSA (`ORIGENES_DESTINOS_FEMSA`, el mismo parámetro de Transporte). El WMS de Indega ya mide patio, puerta y cargue (citas y manifiestos) y marca el ingreso y la salida en el Cargue T2. No hay conexión por código: si se sigue usando para FEMSA, es doble digitación. Ver [docs/modulos/mapa-indega-operacion.md](../../../docs/modulos/mapa-indega-operacion.md) (M4).
- El evento `TiempoServicioSaved` se difunde por el canal `tiemposservicios` (permiso `tiemposervicio-index`); ningún otro módulo lo escucha.
