# Administrativa y Financiera · Activos y Mantenimiento

> Módulo `Activos` · clave `activos` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Hoja de vida de activos, órdenes de trabajo, mantenimientos y traslados.

## Pantallas

Rutas GET del módulo (59 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/cnfg-activosfijos/activosgrupos` | `cnfg-activosfijos.activosgrupos.index` | `Backend\Controladores\ActivoGrupoControlador@index` | `sesión`, `activogrupo-index`, `web` |
| `/cnfg-activosfijos/activosgrupos/create` | `cnfg-activosfijos.activosgrupos.create` | `Backend\Controladores\ActivoGrupoControlador@create` | `sesión`, `activogrupo-create`, `web` |
| `/cnfg-activosfijos/activosgrupos/{activosgrupo}/edit` | `cnfg-activosfijos.activosgrupos.edit` | `Backend\Controladores\ActivoGrupoControlador@edit` | `sesión`, `activogrupo-edit`, `web` |
| `/cnfg-activosfijos/activosgrupos/getData` | `cnfg-activosfijos.activosgrupos.getData` | `Backend\Controladores\ActivoGrupoControlador@getData` | `sesión`, `activogrupo-index`, `web` |
| `/cnfg-activosfijos/activoslocaciones` | `cnfg-activosfijos.activoslocaciones.index` | `Backend\Controladores\ActivoLocacionControlador@index` | `sesión`, `activolocacion-index`, `web` |
| `/cnfg-activosfijos/activoslocaciones/create` | `cnfg-activosfijos.activoslocaciones.create` | `Backend\Controladores\ActivoLocacionControlador@create` | `sesión`, `activolocacion-create`, `web` |
| `/cnfg-activosfijos/activoslocaciones/{activoslocación}/edit` | `cnfg-activosfijos.activoslocaciones.edit` | `Backend\Controladores\ActivoLocacionControlador@edit` | `sesión`, `activolocacion-edit`, `web` |
| `/cnfg-activosfijos/activoslocaciones/getData` | `cnfg-activosfijos.activoslocaciones.getData` | `Backend\Controladores\ActivoLocacionControlador@getData` | `sesión`, `activolocacion-index`, `web` |
| `/cnfg-activosfijos/activosfichas` | `cnfg-activosfijos.activosfichas.index` | `Backend\Controladores\ActivoFichaControlador@index` | `sesión`, `activoficha-index`, `web` |
| `/cnfg-activosfijos/activosfichas/create` | `cnfg-activosfijos.activosfichas.create` | `Backend\Controladores\ActivoFichaControlador@create` | `sesión`, `activoficha-create`, `web` |
| `/cnfg-activosfijos/activosfichas/{id}` | `cnfg-activosfijos.activosfichas.show` | `Backend\Controladores\ActivoFichaControlador@show` | `sesión` |
| `/cnfg-activosfijos/activosfichas/{id}/edit` | `cnfg-activosfijos.activosfichas.edit` | `Backend\Controladores\ActivoFichaControlador@edit` | `sesión`, `activoficha-edit`, `web` |
| `/cnfg-activosfijos/activosfichas/getData` | `cnfg-activosfijos.activosfichas.getData` | `Backend\Controladores\ActivoFichaControlador@getData` | `sesión`, `activoficha-index`, `web` |
| `/cnfg-activosfijos/ordenescompras` | `cnfg-activosfijos.ordenescompras.index` | `Backend\Controladores\OrdenCompraControlador@index` | `sesión`, `ordencompra-index`, `web` |
| `/cnfg-activosfijos/ordenescompras/create` | `cnfg-activosfijos.ordenescompras.create` | `Backend\Controladores\OrdenCompraControlador@create` | `sesión`, `ordencompra-create`, `web` |
| `/cnfg-activosfijos/ordenescompras/{ordenescompra}/edit` | `cnfg-activosfijos.ordenescompras.edit` | `Backend\Controladores\OrdenCompraControlador@edit` | `sesión`, `ordencompra-edit`, `web` |
| `/cnfg-activosfijos/ordenescompras/getData` | `cnfg-activosfijos.ordenescompras.getData` | `Backend\Controladores\OrdenCompraControlador@getData` | `sesión`, `ordencompra-index`, `web` |
| `/cnfg-activosfijos/ordenescompras/actas/{ordencompra}` | `cnfg-activosfijos.ordenescompras.build` | `Backend\Controladores\OrdenCompraControlador@buildPdf` | `ordencompra-index`, `activoficha-index`, `web`, `sesión` |
| `/cnfg-activosfijos/activostraslados` | `cnfg-activosfijos.activostraslados.index` | `Backend\Controladores\ActivoTrasladoControlador@index` | `sesión`, `activotraslado-index`, `web` |
| `/cnfg-activosfijos/activostraslados/create` | `cnfg-activosfijos.activostraslados.create` | `Backend\Controladores\ActivoTrasladoControlador@create` | `sesión`, `activotraslado-create`, `web` |
| `/cnfg-activosfijos/activostraslados/{activostraslado}/edit` | `cnfg-activosfijos.activostraslados.edit` | `Backend\Controladores\ActivoTrasladoControlador@edit` | `sesión`, `activotraslado-edit`, `web` |
| `/cnfg-activosfijos/activostraslados/getData` | `cnfg-activosfijos.activostraslados.getData` | `Backend\Controladores\ActivoTrasladoControlador@getData` | `sesión`, `activotraslado-index`, `web` |
| `/cnfg-activosfijos/activosfichas/{activosficha}/documentos/{documento}/edit` | `cnfg-activosfijos.activosfichas.documentos.edit` | `Backend\Controladores\ActivoFichaDocumentoControlador@edit` | `sesión`, `activoficha-edit`, `web` |
| `/cnfg-activosfijos/activosfichas/{activosficha}/documentos/getData` | `cnfg-activosfijos.activosfichas.documentos.getData` | `Backend\Controladores\ActivoFichaDocumentoControlador@getData` | `sesión`, `activoficha-index`, `web` |
| `/cnfg-activosfijos/activosfichas/{activosficha}/documentos/getDataJson` | `cnfg-activosfijos.activosfichas.documentos.getDataJson` | `Backend\Controladores\ActivoFichaDocumentoControlador@getDataJson` | `activoficha-index`, `web`, `sesión` |
| `/cnfg-activosfijos/activosfichas/{activosficha}/documentos/{documento}/download` | `cnfg-activosfijos.activosfichas.documentos.download` | `Backend\Controladores\ActivoFichaDocumentoControlador@downloadFile` | `activoficha-index`, `web`, `sesión` |
| `/cnfg-activosfijos/ordenestrabajos/actas/{ordentrabajo}` | `cnfg-activosfijos.ordenestrabajos.build` | `Backend\Controladores\OrdenTrabajoControlador@buildPdf` | `ordentrabajo-index`, `activoficha-index`, `web`, `sesión` |
| `/cnfg-activosfijos/activosfichas/ordenestrabajos/{ordentrabajo}/documentos/{documento}/edit` | `cnfg-activosfijos.ordenestrabajos.documentos.edit` | `Backend\Controladores\OrdenTrabajoDocumentoControlador@edit` | `sesión`, `ordentrabajo-edit`, `web` |
| `/cnfg-activosfijos/activosfichas/ordenestrabajos/{ordentrabajo}/documentos/getData` | `cnfg-activosfijos.ordenestrabajos.documentos.getData` | `Backend\Controladores\OrdenTrabajoDocumentoControlador@getData` | `sesión`, `ordentrabajo-index`, `web` |
| `/cnfg-activosfijos/activosfichas/ordenestrabajos/{ordentrabajo}/documentos/getDataJson` | `cnfg-activosfijos.ordenestrabajos.documentos.getDataJson` | `Backend\Controladores\OrdenTrabajoDocumentoControlador@getDataJson` | `ordentrabajo-index`, `activoficha-index`, `web`, `sesión` |
| `/cnfg-activosfijos/activosfichas/ordenestrabajos/{ordentrabajo}/documentos/{documento}/download` | `cnfg-activosfijos.ordenestrabajos.documentos.download` | `Backend\Controladores\OrdenTrabajoDocumentoControlador@downloadFile` | `ordentrabajo-index`, `activoficha-index`, `web`, `sesión` |
| `/cnfg-activosfijos/activosfichas/ordenestrabajos/{ordentrabajo}/mantenimientosinsumos/{mantenimientosinsumo}/edit` | `cnfg-activosfijos.ordenestrabajos.mantenimientosinsumos.edit` | `Backend\Controladores\MantenimientoInsumoControlador@edit` | `sesión`, `mantenimientoinsumo-edit`, `web` |
| `/cnfg-activosfijos/activosfichas/ordenestrabajos/{ordentrabajo}/mantenimientosinsumos/getDataJson` | `cnfg-activosfijos.ordenestrabajos.mantenimientosinsumos.getDataJson` | `Backend\Controladores\MantenimientoInsumoControlador@getDataJson` | `sesión` |
| `/cnfg-activosfijos/ordenestrabajos` | `eco.ordenestrabajos` | `Backend\Controladores\OrdenesTrabajoControlador@index` | `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `ACTIVOSFICHAS_DOCUMENTOS` | `Backend/Modelos/ActivoFichaDocumento` |
| `ACTIVOS_FICHAS` | `Backend/Modelos/ActivoFicha` |
| `ACTIVOS_GRUPOS` | `Backend/Modelos/ActivoGrupo` |
| `ACTIVOS_LOCACIONES` | `Backend/Modelos/ActivoLocacion` |
| `ACTIVOS_TRASLADOS` | `Backend/Modelos/ActivoTraslado` |
| `MANTENIMIENTOS_INSUMOS` | `Backend/Modelos/MantenimientoInsumo` |
| `ORDENESTRABAJOS_DOCUMENTOS` | `Backend/Modelos/OrdenTrabajoDocumento` |
| `ORDENES_COMPRAS` | `Backend/Modelos/OrdenCompra` |
| `ORDENES_TRABAJOS` | `Backend/Modelos/OrdenTrabajo` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Controllers/Controller`, `Http/Middleware/ValidarArchivosSubidos`, `Models/ModelWithSoftDeletes`, `Models/User`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Contratos/FuenteAvisos`, `Backend/Modelos/Ciudad`, `Backend/Modelos/Empleador`, `Backend/Modelos/Proveedor`, `Bases/Job`, `Concerns/MigrationTrait`, `vista nucleo.cartas.letter`, `vista nucleo.layouts.menu`, `vista nucleo.ui.datatable.datatable`, `vista nucleo.ui.datatable.datatable-ajax`, `vista nucleo.ui.forms.buttons`, `vista nucleo.ui.forms.input`, `vista nucleo.ui.list-group-item`, `vista nucleo.ui.modals.modal-form`, `vista nucleo.ui.modals.modal-import`, `vista nucleo.ui.modals.modal-withaction`, `vista nucleo.ui.panel`, `vista nucleo::navegacion.partials.kpi`
- **Otro módulo: Indicadores** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Servicios/AreaMetricsServicio`
- **Otro módulo: Mantenimiento** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Alias`, `Backend/Modelos/Especificacion`, `Backend/Modelos/Lectura`, `Backend/Modelos/Plan`, `Backend/Modelos/Programacion`, `Backend/Modelos/Tipo`
- **Otro módulo: Personal** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Documento`, `Backend/Modelos/Tercero`

## Quién lo usa

- **Permisos**: `activogrupo-index`, `web`, `activogrupo-create`, `activogrupo-edit`, `activogrupo-delete`, `activolocacion-index`, `activolocacion-create`, `activolocacion-edit`, `activolocacion-delete`, `activoficha-index`, `activoficha-create`, `activoficha-edit`, `activoficha-delete`, `ordencompra-index`, `ordencompra-create`, `ordencompra-edit`, `ordencompra-delete`, `activotraslado-index`, `activotraslado-create`, `activotraslado-edit`, `activotraslado-delete`, `ordentrabajo-create`, `ordentrabajo-edit`, `ordentrabajo-delete`, `ordentrabajo-index`, `mantenimientoinsumo-create`, `mantenimientoinsumo-edit`, `mantenimientoinsumo-delete`
- **Código fuera del módulo**: `app/Modulos/Infraestructura/Backend/Modelos/ActaItem.php`, `app/Modulos/Infraestructura/Backend/Modelos/Especificacion.php`, `app/Modulos/Infraestructura/Backend/Modelos/Historial.php`, `app/Modulos/Infraestructura/Backend/Modelos/Mantenimiento.php`, `app/Modulos/Infraestructura/Backend/Servicios/InfraestructuraServicio.php`, `app/Modulos/Infraestructura/Backend/Servicios/Plataforma/InventarioTiServicio.php`, `app/Modulos/Mantenimiento/Backend/Controladores/EquiposControlador.php`, `app/Modulos/Mantenimiento/Backend/Controladores/OrdenesControlador.php`, `app/Modulos/Mantenimiento/Backend/Controladores/PlanesControlador.php`, `app/Modulos/Mantenimiento/Backend/Modelos/Alias.php`, `app/Modulos/Mantenimiento/Backend/Modelos/Especificacion.php`, `app/Modulos/Mantenimiento/Backend/Modelos/Lectura.php`, `app/Modulos/Mantenimiento/Backend/Modelos/Plan.php`, `app/Modulos/Mantenimiento/Backend/Modelos/Programacion.php`, `app/Modulos/Mantenimiento/Backend/Modelos/Responsable.php`, `app/Modulos/Mantenimiento/Backend/Modelos/Tipo.php`, `app/Modulos/Mantenimiento/Backend/Servicios/AlertasServicio.php`, `app/Modulos/Mantenimiento/Backend/Servicios/BibliotecaServicio.php`, `app/Modulos/Mantenimiento/Backend/Servicios/EquiposImportador.php`, `app/Modulos/Mantenimiento/Backend/Servicios/EquiposServicio.php`, `app/Modulos/Mantenimiento/Backend/Servicios/Fuentes/Commands/ImportarEquipos.php`, `app/Modulos/Mantenimiento/Backend/Servicios/Fuentes/Fuentes.php`, `app/Modulos/Mantenimiento/Backend/Servicios/LecturasServicio.php`, `app/Modulos/Mantenimiento/Backend/Servicios/ProgramadorServicio.php`, `app/Modulos/Mantenimiento/Pruebas/MantenimientoTestCase.php`, `app/Modulos/Mantenimiento/Pruebas/ProgramadorTest.php`, `app/Modulos/Personal/Backend/Modelos/Tercero.php`, `app/Modulos/Tic/Backend/Modelos/Solicitud.php`, `database/factories/ActivoFichaDocumentoFactory.php`, `database/seeders/ActivosFichasDatosAdicionalesTableSeeder.php`, `database/seeders/ActivosFijosTableSeeder.php`

## Estructura

```
Backend/Controladores/                              10 archivos
Backend/Modelos/                                    9 archivos
Backend/Servicios/                                  1 archivo
Backend/Trabajos/                                   3 archivos
BaseDeDatos/Migraciones/                            10 archivos
Frontend/Vistas/activosfichas/                      10 archivos
Frontend/Vistas/activosgrupos/                      4 archivos
Frontend/Vistas/activoslocaciones/                  4 archivos
Frontend/Vistas/activostraslados/                   4 archivos
Frontend/Vistas/mantenimientosinsumos/              1 archivo
Frontend/Vistas/ordenescompras/                     5 archivos
Frontend/Vistas/ordenestrabajos/                    3 archivos
Frontend/Vistas/tablero/                            1 archivo
Proveedor/                                          1 archivo
Rutas/                                              1 archivo
```

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
