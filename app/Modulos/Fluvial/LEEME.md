# Operaciones · Transporte Fluvial

> Módulo `Fluvial` · clave `fluvial` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Viajes por río, embarcaciones, horas operativas y carga movilizada.

## Pantallas

Rutas GET del módulo (15 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/dashboard/fluvial` | `dashboard.fluvial` | `Backend\Controladores\DashboardTiempoFluvialControlador@index` | `sesión`, `admin`, `dashboard-fluvial`, `fluvial-index`, `app-dashboard-fluvial` |
| `/dashboard/fluvial/getDataPills` | `dashboard.fluvial.getDataPills` | `Backend\Controladores\DashboardTiempoFluvialControlador@getDataPills` | `sesión`, `admin`, `dashboard-fluvial`, `fluvial-index`, `app-dashboard-fluvial` |
| `/dashboard/fluvial/countViajesFluvialesPorEmbarcacion` | `dashboard.fluvial.countViajesFluvialesPorEmbarcacion` | `Backend\Controladores\DashboardTiempoFluvialControlador@countViajesFluvialesPorEmbarcacion` | `sesión` |
| `/dashboard/fluvial/sumHorasFluvialesPorEmbarcacion` | `dashboard.fluvial.sumHorasFluvialesPorEmbarcacion` | `Backend\Controladores\DashboardTiempoFluvialControlador@sumHorasFluvialesPorEmbarcacion` | `sesión` |
| `/dashboard/fluvial/sumTransportados` | `dashboard.fluvial.sumTransportados` | `Backend\Controladores\DashboardTiempoFluvialControlador@sumTransportados` | `sesión` |
| `/dashboard/fluvial/sumTransportadosMes` | `dashboard.fluvial.sumTransportadosMes` | `Backend\Controladores\DashboardTiempoFluvialControlador@sumTransportadosMes` | `sesión` |
| `/gestion-operativa/tiemposfluviales` | `gestion-operativa.tiemposfluviales.index` | `Backend\Controladores\TiempoFluvialControlador@index` | `sesión`, `tiempofluvial-index`, `web` |
| `/gestion-operativa/tiemposfluviales/create` | `gestion-operativa.tiemposfluviales.create` | `Backend\Controladores\TiempoFluvialControlador@create` | `sesión`, `tiempofluvial-create`, `web` |
| `/gestion-operativa/tiemposfluviales/{tiemposfluvial}/edit` | `gestion-operativa.tiemposfluviales.edit` | `Backend\Controladores\TiempoFluvialControlador@edit` | `sesión`, `tiempofluvial-edit`, `web` |
| `/gestion-operativa/tiemposfluviales/getData` | `gestion-operativa.tiemposfluviales.getData` | `Backend\Controladores\TiempoFluvialControlador@getData` | `sesión`, `tiempofluvial-index`, `web` |
| `/gestion-operativa/tiemposfluviales/readData/{filter}` | `gestion-operativa.tiemposfluviales.readData` | `Backend\Controladores\TiempoFluvialControlador@readData` | `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `TIEMPOS_FLUVIALES` | `Backend/Modelos/TiempoFluvial` |
| `TIEMPOS_FLUVIALES_INDISPO` | `Backend/Modelos/TiempoFluvialIndisponibilidad` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Controllers/Controller`, `Models/ModelWithSoftDeletes`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Modelos/Empleador`, `Concerns/MigrationTrait`, `Concerns/SelectorTrait`, `vista nucleo.layouts.menu`, `vista nucleo.ui.datatable.datatable-ajax`, `vista nucleo.ui.modals.modal-withaction`
- **Otro módulo: Tableros** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Controladores/DashboardControlador`

## Quién lo usa

- **Permisos**: `admin`, `dashboard-fluvial`, `fluvial-index`, `app-dashboard-fluvial`, `tiempofluvial-index`, `web`, `tiempofluvial-create`, `tiempofluvial-edit`, `tiempofluvial-delete`
- **Código fuera del módulo**: `app/Modulos/ControlFluvial/Backend/Servicios/ConsolidacionServicio.php`, `app/Modulos/Mantenimiento/Backend/Eventos/Observadores/CorrectivosObserver.php`, `app/Modulos/Mantenimiento/Backend/Eventos/Observadores/LecturasObserver.php`, `app/Modulos/Mantenimiento/Backend/Servicios/Fuentes/Commands/SincronizarLecturas.php`, `app/Modulos/Mantenimiento/Backend/Servicios/Fuentes/Fuentes.php`, `app/Modulos/Mantenimiento/Proveedor/MantenimientoProveedor.php`, `app/Modulos/Mantenimiento/Pruebas/FuentesObserversTest.php`, `app/Nucleo/Backend/Controladores/Reportes/RptFluvialControlador.php`, `database/seeders/TiemposFluvialTableSeeder.php`

## Estructura

```
Backend/Controladores/                              2 archivos
Backend/Modelos/                                    3 archivos
Backend/Validaciones/Reglas/                        1 archivo
BaseDeDatos/Migraciones/                            1 archivo
Frontend/Vistas/viajes/                             4 archivos
Rutas/                                              1 archivo
```

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
