# Operaciones · Agrícola

> Módulo `Agricola` · clave `agricola` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Órdenes de servicio, apuntamientos de labores e indicadores agrícolas.

## Pantallas

Rutas GET del módulo (70 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/dashboard/agricola` | `dashboard.agricola` | `Backend\Controladores\DashboardApuntamientoControlador@index` | `sesión`, `admin`, `dashboard-agricola`, `agricola-index`, `app-dashboard-agricola` |
| `/dashboard/agricola/getDataPills` | `dashboard.agricola.getDataPills` | `Backend\Controladores\DashboardApuntamientoControlador@getDataPills` | `sesión`, `admin`, `dashboard-agricola`, `agricola-index`, `app-dashboard-agricola` |
| `/dashboard/agricola/sumFactClienteMes` | `dashboard.agricola.sumFactClienteMes` | `Backend\Controladores\DashboardApuntamientoControlador@sumFactClienteMes` | `sesión` |
| `/dashboard/agricola/sumFactServicioMes` | `dashboard.agricola.sumFactServicioMes` | `Backend\Controladores\DashboardApuntamientoControlador@sumFactServicioMes` | `sesión` |
| `/dashboard/agricola/sumFactRecursoMes` | `dashboard.agricola.sumFactRecursoMes` | `Backend\Controladores\DashboardApuntamientoControlador@sumFactRecursoMes` | `sesión` |
| `/dashboard/agricola/sumFactTipoMes` | `dashboard.agricola.sumFactTipoMes` | `Backend\Controladores\DashboardApuntamientoControlador@sumFactTipoMes` | `sesión` |
| `/dashboard/agricola/sumFactRentabilidadMes` | `dashboard.agricola.sumFactRentabilidadMes` | `Backend\Controladores\DashboardApuntamientoControlador@sumFactRentabilidadMes` | `sesión` |
| `/cnfg-parametrizaciones/recursos` | `cnfg-parametrizaciones.recursos.index` | `Backend\Controladores\RecursoControlador@index` | `sesión`, `recurso-index`, `web` |
| `/cnfg-parametrizaciones/recursos/create` | `cnfg-parametrizaciones.recursos.create` | `Backend\Controladores\RecursoControlador@create` | `sesión`, `recurso-create`, `web` |
| `/cnfg-parametrizaciones/recursos/{recurso}/edit` | `cnfg-parametrizaciones.recursos.edit` | `Backend\Controladores\RecursoControlador@edit` | `sesión`, `recurso-edit`, `web` |
| `/cnfg-parametrizaciones/recursos/getData` | `cnfg-parametrizaciones.recursos.getData` | `Backend\Controladores\RecursoControlador@getData` | `sesión`, `recurso-index`, `web` |
| `/cnfg-parametrizaciones/recursos/trash` | `cnfg-parametrizaciones.recursos.trash` | `Backend\Controladores\RecursoControlador@index` | `app-trash`, `sesión`, `recurso-index`, `web` |
| `/cnfg-parametrizaciones/servicios` | `cnfg-parametrizaciones.servicios.index` | `Backend\Controladores\ServicioControlador@index` | `sesión`, `servicio-index`, `web` |
| `/cnfg-parametrizaciones/servicios/create` | `cnfg-parametrizaciones.servicios.create` | `Backend\Controladores\ServicioControlador@create` | `sesión`, `servicio-create`, `web` |
| `/cnfg-parametrizaciones/servicios/{servicio}/edit` | `cnfg-parametrizaciones.servicios.edit` | `Backend\Controladores\ServicioControlador@edit` | `sesión`, `servicio-edit`, `web` |
| `/cnfg-parametrizaciones/servicios/getData` | `cnfg-parametrizaciones.servicios.getData` | `Backend\Controladores\ServicioControlador@getData` | `sesión`, `servicio-index`, `web` |
| `/cnfg-parametrizaciones/servicios/trash` | `cnfg-parametrizaciones.servicios.trash` | `Backend\Controladores\ServicioControlador@index` | `app-trash`, `sesión`, `servicio-index`, `web` |
| `/gestion-negocio/ordenesservicios` | `gestion-negocio.ordenesservicios.index` | `Backend\Controladores\OrdenServicioControlador@index` | `sesión`, `ordenservicio-index`, `web` |
| `/gestion-negocio/ordenesservicios/create` | `gestion-negocio.ordenesservicios.create` | `Backend\Controladores\OrdenServicioControlador@create` | `sesión`, `ordenservicio-create`, `web` |
| `/gestion-negocio/ordenesservicios/{id}` | `gestion-negocio.ordenesservicios.show` | `Backend\Controladores\OrdenServicioControlador@show` | `sesión` |
| `/gestion-negocio/ordenesservicios/{id}/edit` | `gestion-negocio.ordenesservicios.edit` | `Backend\Controladores\OrdenServicioControlador@edit` | `sesión`, `ordenservicio-edit`, `web` |
| `/gestion-negocio/ordenesservicios/getData` | `gestion-negocio.ordenesservicios.getData` | `Backend\Controladores\OrdenServicioControlador@getData` | `sesión`, `ordenservicio-index`, `web` |
| `/gestion-negocio/ordenesservicios/trash` | `gestion-negocio.ordenesservicios.trash` | `Backend\Controladores\OrdenServicioControlador@index` | `app-trash`, `sesión`, `ordenservicio-index`, `web` |
| `/gestion-negocio/ordenesrecursos/trash` | `gestion-negocio.ordenesrecursos.trash` | `Backend\Controladores\OrdenRecursoControlador@index` | `app-trash`, `sesión`, `ordenrecurso-index`, `web` |
| `/gestion-negocio/ordenesanotaciones/{ordenAnotacion}/downloadFile` | `gestion-negocio.ordenesanotaciones.downloadFile` | `Backend\Controladores\OrdenAnotacionControlador@downloadFile` | `sesión` |
| `/gestion-negocio/apuntamientos` | `gestion-negocio.apuntamientos.index` | `Backend\Controladores\ApuntamientoControlador@index` | `sesión`, `apuntamiento-index`, `web` |
| `/gestion-negocio/apuntamientos/create` | `gestion-negocio.apuntamientos.create` | `Backend\Controladores\ApuntamientoControlador@create` | `sesión`, `apuntamiento-create`, `web` |
| `/gestion-negocio/apuntamientos/{apuntamiento}/edit` | `gestion-negocio.apuntamientos.edit` | `Backend\Controladores\ApuntamientoControlador@edit` | `sesión`, `apuntamiento-edit`, `web` |
| `/gestion-negocio/apuntamientos/getData` | `gestion-negocio.apuntamientos.getData` | `Backend\Controladores\ApuntamientoControlador@getData` | `sesión`, `apuntamiento-index`, `web` |
| `/gestion-negocio/apuntamientos/trash` | `gestion-negocio.apuntamientos.trash` | `Backend\Controladores\ApuntamientoControlador@index` | `app-trash`, `sesión`, `apuntamiento-index`, `web` |
| `/gestion-negocio/ordenesplaneaciones/trash` | `gestion-negocio.ordenesplaneaciones.trash` | `Backend\Controladores\OrdenPlaneacionControlador@index` | `app-trash`, `sesión`, `ordenplaneacion-index`, `web` |
| `/gestion-negocio/buscaOrdenesServicio` | `gestion-negocio.apuntamientos.buscaOrdenesServicio` | `Backend\Controladores\OrdenServicioControlador@buscaOrdenesServicio` | `sesión` |
| `/gestion-negocio/buscaRecursosOrdenesServicio` | `gestion-negocio.apuntamientos.buscaRecursosOrdenesServicio` | `Backend\Controladores\ApuntamientoControlador@buscaRecursosOrdenesServicio` | `sesión` |
| `/gestion-negocio/apuntamientos/getDataCobros` | `gestion-negocio.apuntamientos.getDataCobros` | `Backend\Controladores\ApuntamientoControlador@getDataCobros` | `sesión` |
| `/gestion-negocio/apuntamientos/cobros` | `gestion-negocio.apuntamientos.cobros` | `Backend\Controladores\ApuntamientoControlador@indexCobros` | `sesión` |
| `/gestion-negocio/apuntamientos/downloadCobrosPdf/{filter}` | `gestion-negocio.apuntamientos.downloadCobrosPdf` | `Backend\Controladores\ApuntamientoControlador@downloadCobrosPdf` | `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `APUNTAMIENTOS` | `Backend/Modelos/Apuntamiento` |
| `ORDENESANOTACIONES` | `Backend/Modelos/OrdenAnotacion` |
| `ORDENESPLANEACIONES` | `Backend/Modelos/OrdenPlaneacion` |
| `ORDENESRECURSOS` | `Backend/Modelos/OrdenRecurso` |
| `ORDENESSERVICIOS` | `Backend/Modelos/OrdenServicio` |
| `RECURSOS` | `Backend/Modelos/Recurso` |
| `SERVICIOS` | `Backend/Modelos/Servicio` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Controllers/Controller`, `Http/Middleware/ValidarArchivosSubidos`, `Models/ModelWithSoftDeletes`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Modelos/Cliente`, `Backend/Modelos/Empleador`, `Backend/Modelos/Proveedor`, `Backend/Modelos/UnidadMedida`, `Backend/Modelos/UnidadNegocio`, `Backend/Modelos/Zona`, `Concerns/MigrationTrait`, `vista nucleo.cartas.letterwhitoutlogo`, `vista nucleo.layouts.menu`, `vista nucleo.ui.btnlink`, `vista nucleo.ui.datatable.datatable`, `vista nucleo.ui.datatable.datatable-ajax`, `vista nucleo.ui.forms.buttons`, `vista nucleo.ui.forms.input`, `vista nucleo.ui.list-group-item`, `vista nucleo.ui.modals.modal-form`, `vista nucleo.ui.modals.modal-import`, `vista nucleo.ui.modals.modal-withaction`, `vista nucleo.ui.panel`
- **Otro módulo: Facturacion** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/ClienteContrato`, `Backend/Modelos/Prefactura`, `Backend/Modelos/PrefacturaLote`, `Backend/Modelos/Tarifa`, `Backend/Validaciones/Reglas/PrefacturacionAbierta`
- **Otro módulo: Mantenimiento** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Servicios/Fuentes/Fuentes`
- **Otro módulo: Personal** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/TarifaTercero`, `Backend/Modelos/Tercero`
- **Otro módulo: Tableros** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Controladores/DashboardControlador`

## Quién lo usa

- **Permisos**: `admin`, `dashboard-agricola`, `agricola-index`, `app-dashboard-agricola`, `recurso-index`, `web`, `recurso-create`, `recurso-edit`, `recurso-delete`, `app-trash`, `servicio-index`, `servicio-create`, `servicio-edit`, `servicio-delete`, `ordenservicio-index`, `ordenservicio-create`, `ordenservicio-edit`, `ordenservicio-delete`, `ordenrecurso-create`, `ordenrecurso-edit`, `ordenrecurso-delete`, `ordenrecurso-index`, `ordenanotacion-create`, `ordenanotacion-edit`, `ordenanotacion-delete`, `apuntamiento-index`, `apuntamiento-create`, `apuntamiento-edit`, `apuntamiento-delete`, `ordenplaneacion-create`, `ordenplaneacion-edit`, `ordenplaneacion-delete`, `ordenplaneacion-index`
- **Código fuera del módulo**: `app/Modulos/Facturacion/Backend/Controladores/PrefacturaLoteControlador.php`, `app/Modulos/Facturacion/Backend/Controladores/TarifaControlador.php`, `app/Modulos/Facturacion/Backend/Modelos/Prefactura.php`, `app/Modulos/Facturacion/Backend/Modelos/PrefacturaLote.php`, `app/Modulos/Facturacion/Backend/Modelos/Tarifa.php`, `app/Modulos/Facturacion/Backend/Servicios/PrefacturaDatosServicio.php`, `app/Modulos/Facturacion/Backend/Servicios/PrefacturaPdfServicio.php`, `app/Modulos/Facturacion/Backend/Validaciones/Reglas/PrefacturacionAbierta.php`, `app/Modulos/Facturacion/Frontend/Vistas/tarifas/form-inputs-scripts.blade.php`, `app/Modulos/Mantenimiento/Backend/Eventos/Observadores/LecturasObserver.php`, `app/Modulos/Mantenimiento/Backend/Servicios/Fuentes/Commands/SincronizarLecturas.php`, `app/Modulos/Mantenimiento/Backend/Servicios/Fuentes/Fuentes.php`, `app/Modulos/Mantenimiento/Pruebas/FuentesObserversTest.php`, `app/Modulos/Personal/Backend/Modelos/TarifaTercero.php`, `app/Modulos/Personal/Backend/Modelos/Tercero.php`, `app/Nucleo/Backend/Controladores/Reportes/RptRendimientosControlador.php`, `app/Nucleo/Backend/Modelos/Proveedor.php`, `database/seeders/AgroSeeder.php`, `database/seeders/PrefacturasSeeder.php`

## Estructura

```
Backend/Controladores/                              8 archivos
Backend/Modelos/                                    7 archivos
Backend/Servicios/                                  1 archivo
Backend/Validaciones/Reglas/                        1 archivo
BaseDeDatos/Migraciones/                            12 archivos
Frontend/Vistas/apuntamientos/                      8 archivos
Frontend/Vistas/ordenesanotaciones/                 1 archivo
Frontend/Vistas/ordenesplaneaciones/                1 archivo
Frontend/Vistas/ordenesrecursos/                    1 archivo
Frontend/Vistas/ordenesservicios/                   9 archivos
Frontend/Vistas/recursos/                           4 archivos
Frontend/Vistas/servicios/                          4 archivos
Rutas/                                              1 archivo
```

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
