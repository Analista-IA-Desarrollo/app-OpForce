# Mapa del orden por módulos

> Generado con `scripts/orden/generar-mapa.php` (más `scripts/orden/mapa-extra.json`). Estándar: [ARQUITECTURA.md](ARQUITECTURA.md).

## 1. Módulos

| Módulo | Antes | Ahora | Estado |
|---|---|---|---|
| Activos | `app/Modulos/Administrativa/Activos` | `app/Modulos/Activos` | Trasladado |
| Facturación | `app/Modulos/Administrativa/Facturacion` | `app/Modulos/Facturacion` | Trasladado |
| Inventario (Stock) | `app/Modulos/Administrativa/Inventario` | `app/Modulos/Inventario` | Trasladado |
| Mantenimiento | `app/Modulos/Administrativa/Mantenimiento` | `app/Modulos/Mantenimiento` | Trasladado |
| Indicadores | `app/Modulos/Analitica/Indicadores` | `app/Modulos/Indicadores` | Trasladado |
| Tableros | `app/Modulos/Analitica/Tableros` | `app/Modulos/Tableros` | Trasladado |
| Indega | `app/Modulos/Clientes/Indega` | `app/Modulos/Indega` | Trasladado (primero) |
| Portal de clientes | `app/Modulos/Clientes/Portal` | `app/Modulos/Portal` | Trasladado |
| Compras | `app/Modulos/Compras/Abastecimiento` | `app/Modulos/Compras` | Trasladado |
| Cartera | `app/Modulos/Financiera/Cartera` | `app/Modulos/Cartera` | Trasladado |
| Informes | `app/Modulos/Financiera/Informes` | `app/Modulos/Informes` | Trasladado |
| Tesorería | `app/Modulos/Financiera/Tesoreria` | `app/Modulos/Tesoreria` | Trasladado |
| Personal | `app/Modulos/GestionHumana/Personal` | `app/Modulos/Personal` | Trasladado |
| Trámites | `app/Modulos/GestionHumana/Tramites` | `app/Modulos/Tramites` | Trasladado |
| Agrícola | `app/Modulos/Operaciones/Agricola` | `app/Modulos/Agricola` | Trasladado |
| Cargues | `app/Modulos/Operaciones/Cargues` | `app/Modulos/Cargues` | Trasladado |
| Control fluvial | `app/Modulos/Operaciones/ControlFluvial` | `app/Modulos/ControlFluvial` | Trasladado (2.º intento: el 1.º se revirtió solo por la clave de vistas) |
| Fluvial | `app/Modulos/Operaciones/Fluvial` | `app/Modulos/Fluvial` | Trasladado |
| Logística | `app/Modulos/Operaciones/Logistica` | `app/Modulos/Logistica` | Trasladado |
| Transporte | `app/Modulos/Operaciones/Transporte` | `app/Modulos/Transporte` | Trasladado |
| Mi correo | `app/Modulos/Plataforma/Correo` | `app/Modulos/Correo` | Trasladado |
| Infraestructura | `app/Modulos/Tecnologia/Infraestructura` | `app/Modulos/Infraestructura` | Trasladado |
| Plataforma TI | `app/Modulos/Tecnologia/PlataformaTi` | `app/Modulos/PlataformaTi` | Trasladado (2.º intento) |
| TIC | `app/Modulos/Tecnologia/Tic` | `app/Modulos/Tic` | Trasladado |
| Núcleo · Seguridad | `app/Modulos/Sistema/Seguridad` | `app/Nucleo` (tema Seguridad) | Trasladado |
| Núcleo · Configuración | `app/Modulos/Sistema/Configuracion` | `app/Nucleo` (tema Configuracion) | Trasladado |
| Núcleo · Organización | `app/Modulos/Sistema/Organizacion` | `app/Nucleo` (tema Organizacion) | Trasladado |
| Núcleo · Navegación y menú | `app/Modulos/Plataforma/Navegacion` | `app/Nucleo` (tema Navegacion) | Trasladado + menú editable (tabla NAVEGACION) |
| Núcleo · Reportes | `app/Modulos/Analitica/Reportes` | `app/Nucleo` (tema Reportes) | Trasladado |
| Núcleo · utilidades | `app/Nucleo/{Helpers,Bases,Concerns,Compatibilidad}` | igual | Ya estaba en Núcleo |
| Núcleo · modelos base | `app/Models` (User, Role, Permission, Audit, Menu, ParametroGeneral, Selector…) | `app/Nucleo/Backend/Modelos` | **Pendiente** (config/auth.php y config/permission.php los nombran; config/ no se toca) |
| Núcleo · integraciones | `app/Integraciones` (Firebase, Google, SAP, Indega) | `app/Nucleo/Backend/Integraciones` | **Pendiente** |
| Núcleo · layout y componentes | `resources/views/nucleo`, `resources/views/components`, `app/View`, `resources/{js,css}/plataforma` | `app/Nucleo/Frontend` | **Pendiente** (lo usan las ~400 vistas) |
| Núcleo · terceros | `Tercero` y su observer en Personal | `app/Nucleo` | **Pendiente** (lo usan Indega, Activos, Facturación, Personal…) |

Cada traslado está en su commit «orden: módulo X» de la rama `orden-arquitectura`, verificado con `scripts/orden/migrar-modulo.ps1`: mismo número de rutas, mismas pantallas GET con el mismo resultado (ninguna empeoró), pruebas del módulo cuando no tocan la base y `LEEME.md` generado. Recorrido final con el usuario 133: 416 pantallas, 413 bien; las 3 restantes vienen de OpForce (ver pendientes).

## 2. Archivo anterior → nuevo

Las clases cambiaron de nombre según §4 de ARQUITECTURA.md; el nombre anterior sigue funcionando por
`app/Nucleo/Compatibilidad/clases-reubicadas.php`. Vistas: `modulos.<proceso>.<sub>.x` → `<clave>::x`.

<details><summary><b>activos</b> · 67 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Administrativa/Activos/Controllers/ActivoFichaController.php` | `app/Modulos/Activos/Backend/Controladores/ActivoFichaControlador.php` |
| `app/Modulos/Administrativa/Activos/Controllers/ActivoFichaDocumentoController.php` | `app/Modulos/Activos/Backend/Controladores/ActivoFichaDocumentoControlador.php` |
| `app/Modulos/Administrativa/Activos/Controllers/ActivoGrupoController.php` | `app/Modulos/Activos/Backend/Controladores/ActivoGrupoControlador.php` |
| `app/Modulos/Administrativa/Activos/Controllers/ActivoLocacionController.php` | `app/Modulos/Activos/Backend/Controladores/ActivoLocacionControlador.php` |
| `app/Modulos/Administrativa/Activos/Controllers/ActivoTrasladoController.php` | `app/Modulos/Activos/Backend/Controladores/ActivoTrasladoControlador.php` |
| `app/Modulos/Administrativa/Activos/Controllers/MantenimientoInsumoController.php` | `app/Modulos/Activos/Backend/Controladores/MantenimientoInsumoControlador.php` |
| `app/Modulos/Administrativa/Activos/Controllers/OrdenCompraController.php` | `app/Modulos/Activos/Backend/Controladores/OrdenCompraControlador.php` |
| `app/Modulos/Administrativa/Activos/Controllers/OrdenTrabajoController.php` | `app/Modulos/Activos/Backend/Controladores/OrdenTrabajoControlador.php` |
| `app/Modulos/Administrativa/Activos/Controllers/OrdenTrabajoDocumentoController.php` | `app/Modulos/Activos/Backend/Controladores/OrdenTrabajoDocumentoControlador.php` |
| `app/Modulos/Administrativa/Activos/Controllers/OrdenesTrabajoController.php` | `app/Modulos/Activos/Backend/Controladores/OrdenesTrabajoControlador.php` |
| `app/Modulos/Administrativa/Activos/Enums/OrdenTrabajoEstadoEnum.php` | `app/Modulos/Activos/Backend/Catalogos/OrdenTrabajoEstadoEnum.php` |
| `app/Modulos/Administrativa/Activos/Jobs/SendEmailOrdenTrabajoAprobed.php` | `app/Modulos/Activos/Backend/Trabajos/SendEmailOrdenTrabajoAprobed.php` |
| `app/Modulos/Administrativa/Activos/Jobs/SendEmailOrdenTrabajoConfirmada.php` | `app/Modulos/Activos/Backend/Trabajos/SendEmailOrdenTrabajoConfirmada.php` |
| `app/Modulos/Administrativa/Activos/Jobs/SendEmailOrdenTrabajoPorAutorizar.php` | `app/Modulos/Activos/Backend/Trabajos/SendEmailOrdenTrabajoPorAutorizar.php` |
| `app/Modulos/Administrativa/Activos/Models/ActivoFicha.php` | `app/Modulos/Activos/Backend/Modelos/ActivoFicha.php` |
| `app/Modulos/Administrativa/Activos/Models/ActivoFichaDocumento.php` | `app/Modulos/Activos/Backend/Modelos/ActivoFichaDocumento.php` |
| `app/Modulos/Administrativa/Activos/Models/ActivoGrupo.php` | `app/Modulos/Activos/Backend/Modelos/ActivoGrupo.php` |
| `app/Modulos/Administrativa/Activos/Models/ActivoLocacion.php` | `app/Modulos/Activos/Backend/Modelos/ActivoLocacion.php` |
| `app/Modulos/Administrativa/Activos/Models/ActivoTraslado.php` | `app/Modulos/Activos/Backend/Modelos/ActivoTraslado.php` |
| `app/Modulos/Administrativa/Activos/Models/MantenimientoInsumo.php` | `app/Modulos/Activos/Backend/Modelos/MantenimientoInsumo.php` |
| `app/Modulos/Administrativa/Activos/Models/OrdenCompra.php` | `app/Modulos/Activos/Backend/Modelos/OrdenCompra.php` |
| `app/Modulos/Administrativa/Activos/Models/OrdenTrabajo.php` | `app/Modulos/Activos/Backend/Modelos/OrdenTrabajo.php` |
| `app/Modulos/Administrativa/Activos/Models/OrdenTrabajoDocumento.php` | `app/Modulos/Activos/Backend/Modelos/OrdenTrabajoDocumento.php` |
| `app/Modulos/Administrativa/Activos/README.md` | `app/Modulos/Activos/LEEME.md` |
| `app/Modulos/Administrativa/Activos/rutas.php` | `app/Modulos/Activos/Rutas/web.php` |
| `resources/views/modulos/administrativa/activos/activosfichas/create.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosfichas/create.blade.php` |
| `resources/views/modulos/administrativa/activos/activosfichas/edit.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosfichas/edit.blade.php` |
| `resources/views/modulos/administrativa/activos/activosfichas/form-documentos-activoficha.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosfichas/form-documentos-activoficha.blade.php` |
| `resources/views/modulos/administrativa/activos/activosfichas/form-documentos-ordentrabajo.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosfichas/form-documentos-ordentrabajo.blade.php` |
| `resources/views/modulos/administrativa/activos/activosfichas/form-inputs.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosfichas/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/activos/activosfichas/index.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosfichas/index.blade.php` |
| `resources/views/modulos/administrativa/activos/activosfichas/panel-ordenescompras.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosfichas/panel-ordenescompras.blade.php` |
| `resources/views/modulos/administrativa/activos/activosfichas/panel-ordenestrabajos.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosfichas/panel-ordenestrabajos.blade.php` |
| `resources/views/modulos/administrativa/activos/activosfichas/photo-activofijo.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosfichas/photo-activofijo.blade.php` |
| `resources/views/modulos/administrativa/activos/activosfichas/show.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosfichas/show.blade.php` |
| `resources/views/modulos/administrativa/activos/activosgrupos/create.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosgrupos/create.blade.php` |
| `resources/views/modulos/administrativa/activos/activosgrupos/edit.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosgrupos/edit.blade.php` |
| `resources/views/modulos/administrativa/activos/activosgrupos/form-inputs.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosgrupos/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/activos/activosgrupos/index.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activosgrupos/index.blade.php` |
| `resources/views/modulos/administrativa/activos/activoslocaciones/create.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activoslocaciones/create.blade.php` |
| `resources/views/modulos/administrativa/activos/activoslocaciones/edit.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activoslocaciones/edit.blade.php` |
| `resources/views/modulos/administrativa/activos/activoslocaciones/form-inputs.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activoslocaciones/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/activos/activoslocaciones/index.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activoslocaciones/index.blade.php` |
| `resources/views/modulos/administrativa/activos/activostraslados/create.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activostraslados/create.blade.php` |
| `resources/views/modulos/administrativa/activos/activostraslados/edit.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activostraslados/edit.blade.php` |
| `resources/views/modulos/administrativa/activos/activostraslados/form-inputs.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activostraslados/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/activos/activostraslados/index.blade.php` | `app/Modulos/Activos/Frontend/Vistas/activostraslados/index.blade.php` |
| `resources/views/modulos/administrativa/activos/mantenimientosinsumos/form-inputs.blade.php` | `app/Modulos/Activos/Frontend/Vistas/mantenimientosinsumos/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/activos/ordenescompras/create.blade.php` | `app/Modulos/Activos/Frontend/Vistas/ordenescompras/create.blade.php` |
| `resources/views/modulos/administrativa/activos/ordenescompras/edit.blade.php` | `app/Modulos/Activos/Frontend/Vistas/ordenescompras/edit.blade.php` |
| `resources/views/modulos/administrativa/activos/ordenescompras/form-inputs.blade.php` | `app/Modulos/Activos/Frontend/Vistas/ordenescompras/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/activos/ordenescompras/index.blade.php` | `app/Modulos/Activos/Frontend/Vistas/ordenescompras/index.blade.php` |
| `resources/views/modulos/administrativa/activos/ordenescompras/ordencompra.blade.php` | `app/Modulos/Activos/Frontend/Vistas/ordenescompras/ordencompra.blade.php` |
| `resources/views/modulos/administrativa/activos/ordenestrabajos/form-authorize.blade.php` | `app/Modulos/Activos/Frontend/Vistas/ordenestrabajos/form-authorize.blade.php` |
| `resources/views/modulos/administrativa/activos/ordenestrabajos/form-inputs.blade.php` | `app/Modulos/Activos/Frontend/Vistas/ordenestrabajos/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/activos/ordenestrabajos/ordentrabajo.blade.php` | `app/Modulos/Activos/Frontend/Vistas/ordenestrabajos/ordentrabajo.blade.php` |
| `resources/views/modulos/administrativa/activos/tablero/ordenes-trabajo.blade.php` | `app/Modulos/Activos/Frontend/Vistas/tablero/ordenes-trabajo.blade.php` |
| `database/migrations/administrativa-activos/2024_10_13_000001_create_activos_grupos_table.php` | `app/Modulos/Activos/BaseDeDatos/Migraciones/2024_10_13_000001_create_activos_grupos_table.php` |
| `database/migrations/administrativa-activos/2024_10_13_000002_create_activos_locaciones_table.php` | `app/Modulos/Activos/BaseDeDatos/Migraciones/2024_10_13_000002_create_activos_locaciones_table.php` |
| `database/migrations/administrativa-activos/2024_10_13_000003_create_activos_fichas_table.php` | `app/Modulos/Activos/BaseDeDatos/Migraciones/2024_10_13_000003_create_activos_fichas_table.php` |
| `database/migrations/administrativa-activos/2024_10_13_000004_create_ordenes_trabajos_table.php` | `app/Modulos/Activos/BaseDeDatos/Migraciones/2024_10_13_000004_create_ordenes_trabajos_table.php` |
| `database/migrations/administrativa-activos/2024_10_13_000006_create_activos_fichas_documentos_table.php` | `app/Modulos/Activos/BaseDeDatos/Migraciones/2024_10_13_000006_create_activos_fichas_documentos_table.php` |
| `database/migrations/administrativa-activos/2024_10_13_000007_create_mantenimientos_insumos_table.php` | `app/Modulos/Activos/BaseDeDatos/Migraciones/2024_10_13_000007_create_mantenimientos_insumos_table.php` |
| `database/migrations/administrativa-activos/2024_10_13_000008_create_ordenes_compras_table.php` | `app/Modulos/Activos/BaseDeDatos/Migraciones/2024_10_13_000008_create_ordenes_compras_table.php` |
| `database/migrations/administrativa-activos/2024_10_13_000009_create_ordenes_trabajos_documentos_table.php` | `app/Modulos/Activos/BaseDeDatos/Migraciones/2024_10_13_000009_create_ordenes_trabajos_documentos_table.php` |
| `database/migrations/administrativa-activos/2024_10_13_000010_create_activos_traslados_table.php` | `app/Modulos/Activos/BaseDeDatos/Migraciones/2024_10_13_000010_create_activos_traslados_table.php` |
| `database/migrations/administrativa-activos/2025_03_28_000001_alter_terceros_activos_table.php` | `app/Modulos/Activos/BaseDeDatos/Migraciones/2025_03_28_000001_alter_terceros_activos_table.php` |

</details>

<details><summary><b>agricola</b> · 59 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Operaciones/Agricola/Controllers/ApuntamientoController.php` | `app/Modulos/Agricola/Backend/Controladores/ApuntamientoControlador.php` |
| `app/Modulos/Operaciones/Agricola/Controllers/DashboardApuntamientoController.php` | `app/Modulos/Agricola/Backend/Controladores/DashboardApuntamientoControlador.php` |
| `app/Modulos/Operaciones/Agricola/Controllers/OrdenAnotacionController.php` | `app/Modulos/Agricola/Backend/Controladores/OrdenAnotacionControlador.php` |
| `app/Modulos/Operaciones/Agricola/Controllers/OrdenPlaneacionController.php` | `app/Modulos/Agricola/Backend/Controladores/OrdenPlaneacionControlador.php` |
| `app/Modulos/Operaciones/Agricola/Controllers/OrdenRecursoController.php` | `app/Modulos/Agricola/Backend/Controladores/OrdenRecursoControlador.php` |
| `app/Modulos/Operaciones/Agricola/Controllers/OrdenServicioController.php` | `app/Modulos/Agricola/Backend/Controladores/OrdenServicioControlador.php` |
| `app/Modulos/Operaciones/Agricola/Controllers/RecursoController.php` | `app/Modulos/Agricola/Backend/Controladores/RecursoControlador.php` |
| `app/Modulos/Operaciones/Agricola/Controllers/ServicioController.php` | `app/Modulos/Agricola/Backend/Controladores/ServicioControlador.php` |
| `app/Modulos/Operaciones/Agricola/Models/Apuntamiento.php` | `app/Modulos/Agricola/Backend/Modelos/Apuntamiento.php` |
| `app/Modulos/Operaciones/Agricola/Models/OrdenAnotacion.php` | `app/Modulos/Agricola/Backend/Modelos/OrdenAnotacion.php` |
| `app/Modulos/Operaciones/Agricola/Models/OrdenPlaneacion.php` | `app/Modulos/Agricola/Backend/Modelos/OrdenPlaneacion.php` |
| `app/Modulos/Operaciones/Agricola/Models/OrdenRecurso.php` | `app/Modulos/Agricola/Backend/Modelos/OrdenRecurso.php` |
| `app/Modulos/Operaciones/Agricola/Models/OrdenServicio.php` | `app/Modulos/Agricola/Backend/Modelos/OrdenServicio.php` |
| `app/Modulos/Operaciones/Agricola/Models/Recurso.php` | `app/Modulos/Agricola/Backend/Modelos/Recurso.php` |
| `app/Modulos/Operaciones/Agricola/Models/Servicio.php` | `app/Modulos/Agricola/Backend/Modelos/Servicio.php` |
| `app/Modulos/Operaciones/Agricola/README.md` | `app/Modulos/Agricola/LEEME.md` |
| `app/Modulos/Operaciones/Agricola/Rules/OrdenRecursoAvanceTope.php` | `app/Modulos/Agricola/Backend/Validaciones/Reglas/OrdenRecursoAvanceTope.php` |
| `app/Modulos/Operaciones/Agricola/Services/ApuntamientoPdfService.php` | `app/Modulos/Agricola/Backend/Servicios/ApuntamientoPdfServicio.php` |
| `app/Modulos/Operaciones/Agricola/rutas.php` | `app/Modulos/Agricola/Rutas/web.php` |
| `resources/views/modulos/operaciones/agricola/apuntamientos/cobros.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/apuntamientos/cobros.blade.php` |
| `resources/views/modulos/operaciones/agricola/apuntamientos/create.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/apuntamientos/create.blade.php` |
| `resources/views/modulos/operaciones/agricola/apuntamientos/edit.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/apuntamientos/edit.blade.php` |
| `resources/views/modulos/operaciones/agricola/apuntamientos/form-inputs-edit.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/apuntamientos/form-inputs-edit.blade.php` |
| `resources/views/modulos/operaciones/agricola/apuntamientos/form-inputs-scripts.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/apuntamientos/form-inputs-scripts.blade.php` |
| `resources/views/modulos/operaciones/agricola/apuntamientos/form-inputs.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/apuntamientos/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/agricola/apuntamientos/index.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/apuntamientos/index.blade.php` |
| `resources/views/modulos/operaciones/agricola/apuntamientos/pdf.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/apuntamientos/pdf.blade.php` |
| `resources/views/modulos/operaciones/agricola/ordenesanotaciones/form-inputs.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/ordenesanotaciones/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/agricola/ordenesplaneaciones/form-inputs.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/ordenesplaneaciones/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/agricola/ordenesrecursos/form-inputs.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/ordenesrecursos/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/agricola/ordenesservicios/create.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/ordenesservicios/create.blade.php` |
| `resources/views/modulos/operaciones/agricola/ordenesservicios/edit.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/ordenesservicios/edit.blade.php` |
| `resources/views/modulos/operaciones/agricola/ordenesservicios/form-inputs.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/ordenesservicios/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/agricola/ordenesservicios/index.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/ordenesservicios/index.blade.php` |
| `resources/views/modulos/operaciones/agricola/ordenesservicios/panel-ordenesanotaciones.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/ordenesservicios/panel-ordenesanotaciones.blade.php` |
| `resources/views/modulos/operaciones/agricola/ordenesservicios/panel-ordenesapuntamientos.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/ordenesservicios/panel-ordenesapuntamientos.blade.php` |
| `resources/views/modulos/operaciones/agricola/ordenesservicios/panel-ordenesplaneaciones.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/ordenesservicios/panel-ordenesplaneaciones.blade.php` |
| `resources/views/modulos/operaciones/agricola/ordenesservicios/panel-ordenesrecursos.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/ordenesservicios/panel-ordenesrecursos.blade.php` |
| `resources/views/modulos/operaciones/agricola/ordenesservicios/show.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/ordenesservicios/show.blade.php` |
| `resources/views/modulos/operaciones/agricola/recursos/create.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/recursos/create.blade.php` |
| `resources/views/modulos/operaciones/agricola/recursos/edit.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/recursos/edit.blade.php` |
| `resources/views/modulos/operaciones/agricola/recursos/form-inputs.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/recursos/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/agricola/recursos/index.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/recursos/index.blade.php` |
| `resources/views/modulos/operaciones/agricola/servicios/create.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/servicios/create.blade.php` |
| `resources/views/modulos/operaciones/agricola/servicios/edit.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/servicios/edit.blade.php` |
| `resources/views/modulos/operaciones/agricola/servicios/form-inputs.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/servicios/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/agricola/servicios/index.blade.php` | `app/Modulos/Agricola/Frontend/Vistas/servicios/index.blade.php` |
| `database/migrations/operaciones-agricola/2024_10_21_000003_create_servicios_table.php` | `app/Modulos/Agricola/BaseDeDatos/Migraciones/2024_10_21_000003_create_servicios_table.php` |
| `database/migrations/operaciones-agricola/2024_10_24_000005_create_recursos_table.php` | `app/Modulos/Agricola/BaseDeDatos/Migraciones/2024_10_24_000005_create_recursos_table.php` |
| `database/migrations/operaciones-agricola/2024_10_24_000007_create_ordenes_servicios_table.php` | `app/Modulos/Agricola/BaseDeDatos/Migraciones/2024_10_24_000007_create_ordenes_servicios_table.php` |
| `database/migrations/operaciones-agricola/2024_10_24_000009_create_ordenes_recursos_table.php` | `app/Modulos/Agricola/BaseDeDatos/Migraciones/2024_10_24_000009_create_ordenes_recursos_table.php` |
| `database/migrations/operaciones-agricola/2024_10_24_000010_create_apuntamientos_table.php` | `app/Modulos/Agricola/BaseDeDatos/Migraciones/2024_10_24_000010_create_apuntamientos_table.php` |
| `database/migrations/operaciones-agricola/2024_11_05_000002_create_ordenes_anotaciones_table.php` | `app/Modulos/Agricola/BaseDeDatos/Migraciones/2024_11_05_000002_create_ordenes_anotaciones_table.php` |
| `database/migrations/operaciones-agricola/2025_02_23_000001_alter_apuntamientos_zonas_table.php` | `app/Modulos/Agricola/BaseDeDatos/Migraciones/2025_02_23_000001_alter_apuntamientos_zonas_table.php` |
| `database/migrations/operaciones-agricola/2025_04_09_000001_alter_servicios_table.php` | `app/Modulos/Agricola/BaseDeDatos/Migraciones/2025_04_09_000001_alter_servicios_table.php` |
| `database/migrations/operaciones-agricola/2025_04_15_000001_alter_apuntamientos_rendimientos_table.php` | `app/Modulos/Agricola/BaseDeDatos/Migraciones/2025_04_15_000001_alter_apuntamientos_rendimientos_table.php` |
| `database/migrations/operaciones-agricola/2025_10_16_000001_alter_apuntamientos_table.php` | `app/Modulos/Agricola/BaseDeDatos/Migraciones/2025_10_16_000001_alter_apuntamientos_table.php` |
| `database/migrations/operaciones-agricola/2025_12_03_000001_alter_apuntamientos_table.php` | `app/Modulos/Agricola/BaseDeDatos/Migraciones/2025_12_03_000001_alter_apuntamientos_table.php` |
| `database/migrations/operaciones-agricola/2025_12_10_000001_create_ordenes_planeaciones_table.php` | `app/Modulos/Agricola/BaseDeDatos/Migraciones/2025_12_10_000001_create_ordenes_planeaciones_table.php` |

</details>

<details><summary><b>cargues</b> · 150 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Operaciones/Cargues/Controllers/CcAsistenciaJornadaCargueController.php` | `app/Modulos/Cargues/Backend/Controladores/CcAsistenciaJornadaCargueControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcCargueAuxiliarController.php` | `app/Modulos/Cargues/Backend/Controladores/CcCargueAuxiliarControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcCargueController.php` | `app/Modulos/Cargues/Backend/Controladores/CcCargueControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcCargueProductoController.php` | `app/Modulos/Cargues/Backend/Controladores/CcCargueProductoControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcClienteController.php` | `app/Modulos/Cargues/Backend/Controladores/CcClienteControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcLoteController.php` | `app/Modulos/Cargues/Backend/Controladores/CcLoteControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcMonitorCarguesController.php` | `app/Modulos/Cargues/Backend/Controladores/CcMonitorCarguesControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcMuelleController.php` | `app/Modulos/Cargues/Backend/Controladores/CcMuelleControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcNovedadController.php` | `app/Modulos/Cargues/Backend/Controladores/CcNovedadControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcPausaCargueController.php` | `app/Modulos/Cargues/Backend/Controladores/CcPausaCargueControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcPerfilTemperaturaController.php` | `app/Modulos/Cargues/Backend/Controladores/CcPerfilTemperaturaControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcPlantaController.php` | `app/Modulos/Cargues/Backend/Controladores/CcPlantaControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcProductoController.php` | `app/Modulos/Cargues/Backend/Controladores/CcProductoControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcTerceroPlantaController.php` | `app/Modulos/Cargues/Backend/Controladores/CcTerceroPlantaControlador.php` |
| `app/Modulos/Operaciones/Cargues/Controllers/CcVehiculoController.php` | `app/Modulos/Cargues/Backend/Controladores/CcVehiculoControlador.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcAsistenciaJornadaCargue.php` | `app/Modulos/Cargues/Backend/Modelos/CcAsistenciaJornadaCargue.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcCargue.php` | `app/Modulos/Cargues/Backend/Modelos/CcCargue.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcCargueAuxiliar.php` | `app/Modulos/Cargues/Backend/Modelos/CcCargueAuxiliar.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcCargueProducto.php` | `app/Modulos/Cargues/Backend/Modelos/CcCargueProducto.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcChecklist.php` | `app/Modulos/Cargues/Backend/Modelos/CcChecklist.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcChecklistConductor.php` | `app/Modulos/Cargues/Backend/Modelos/CcChecklistConductor.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcChecklistLote.php` | `app/Modulos/Cargues/Backend/Modelos/CcChecklistLote.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcChecklistTemperatura.php` | `app/Modulos/Cargues/Backend/Modelos/CcChecklistTemperatura.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcCliente.php` | `app/Modulos/Cargues/Backend/Modelos/CcCliente.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcLote.php` | `app/Modulos/Cargues/Backend/Modelos/CcLote.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcMuelle.php` | `app/Modulos/Cargues/Backend/Modelos/CcMuelle.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcMuestraTemperatura.php` | `app/Modulos/Cargues/Backend/Modelos/CcMuestraTemperatura.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcNovedad.php` | `app/Modulos/Cargues/Backend/Modelos/CcNovedad.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcNovedadAuxiliar.php` | `app/Modulos/Cargues/Backend/Modelos/CcNovedadAuxiliar.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcPausaCargue.php` | `app/Modulos/Cargues/Backend/Modelos/CcPausaCargue.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcPerfilTemperatura.php` | `app/Modulos/Cargues/Backend/Modelos/CcPerfilTemperatura.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcPerfilTemperaturaDetalle.php` | `app/Modulos/Cargues/Backend/Modelos/CcPerfilTemperaturaDetalle.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcPlanta.php` | `app/Modulos/Cargues/Backend/Modelos/CcPlanta.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcProducto.php` | `app/Modulos/Cargues/Backend/Modelos/CcProducto.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcTerceroPlanta.php` | `app/Modulos/Cargues/Backend/Modelos/CcTerceroPlanta.php` |
| `app/Modulos/Operaciones/Cargues/Models/CcVehiculo.php` | `app/Modulos/Cargues/Backend/Modelos/CcVehiculo.php` |
| `app/Modulos/Operaciones/Cargues/README.md` | `app/Modulos/Cargues/LEEME.md` |
| `app/Modulos/Operaciones/Cargues/Services/PlantaAccessService.php` | `app/Modulos/Cargues/Backend/Servicios/PlantaAccessServicio.php` |
| `app/Modulos/Operaciones/Cargues/rutas.php` | `app/Modulos/Cargues/Rutas/web.php` |
| `resources/views/modulos/operaciones/cargues/asistencias-jornadas-cargues/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/asistencias-jornadas-cargues/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/asistencias-jornadas-cargues/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/asistencias-jornadas-cargues/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/asistencias-jornadas-cargues/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/asistencias-jornadas-cargues/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/asistencias-jornadas-cargues/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/asistencias-jornadas-cargues/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/cargues-auxiliares/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/cargues-auxiliares/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/cargues-auxiliares/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/cargues-auxiliares/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/cargues-auxiliares/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/cargues-auxiliares/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/cargues-auxiliares/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/cargues-auxiliares/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/cargues-productos/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/cargues-productos/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/cargues-productos/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/cargues-productos/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/cargues-productos/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/cargues-productos/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/cargues-productos/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/cargues-productos/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/cargues/checklist-pdf.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/cargues/checklist-pdf.blade.php` |
| `resources/views/modulos/operaciones/cargues/cargues/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/cargues/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/cargues/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/cargues/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/cargues/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/cargues/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/cargues/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/cargues/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/clientes/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/clientes/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/clientes/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/clientes/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/clientes/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/clientes/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/clientes/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/clientes/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/lotes/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/lotes/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/lotes/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/lotes/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/lotes/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/lotes/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/lotes/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/lotes/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/monitor/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/monitor/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/muelles/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/muelles/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/muelles/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/muelles/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/muelles/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/muelles/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/muelles/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/muelles/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/novedades/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/novedades/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/novedades/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/novedades/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/novedades/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/novedades/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/novedades/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/novedades/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/novedades/monitor.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/novedades/monitor.blade.php` |
| `resources/views/modulos/operaciones/cargues/offline/offline-sync.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/offline/offline-sync.blade.php` |
| `resources/views/modulos/operaciones/cargues/pausas-cargues/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/pausas-cargues/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/pausas-cargues/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/pausas-cargues/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/pausas-cargues/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/pausas-cargues/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/pausas-cargues/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/pausas-cargues/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/perfiles-temperaturas/_fila-crear.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/perfiles-temperaturas/_fila-crear.blade.php` |
| `resources/views/modulos/operaciones/cargues/perfiles-temperaturas/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/perfiles-temperaturas/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/perfiles-temperaturas/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/perfiles-temperaturas/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/perfiles-temperaturas/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/perfiles-temperaturas/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/perfiles-temperaturas/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/perfiles-temperaturas/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/perfiles-temperaturas/pdf.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/perfiles-temperaturas/pdf.blade.php` |
| `resources/views/modulos/operaciones/cargues/perfiles-temperaturas/show.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/perfiles-temperaturas/show.blade.php` |
| `resources/views/modulos/operaciones/cargues/plantas/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/plantas/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/plantas/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/plantas/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/plantas/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/plantas/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/plantas/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/plantas/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/productos/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/productos/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/productos/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/productos/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/productos/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/productos/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/productos/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/productos/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/terceros-plantas/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/terceros-plantas/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/terceros-plantas/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/terceros-plantas/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/terceros-plantas/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/terceros-plantas/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/terceros-plantas/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/terceros-plantas/index.blade.php` |
| `resources/views/modulos/operaciones/cargues/vehiculos/create.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/vehiculos/create.blade.php` |
| `resources/views/modulos/operaciones/cargues/vehiculos/edit.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/vehiculos/edit.blade.php` |
| `resources/views/modulos/operaciones/cargues/vehiculos/form-inputs.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/vehiculos/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/cargues/vehiculos/index.blade.php` | `app/Modulos/Cargues/Frontend/Vistas/vehiculos/index.blade.php` |
| `database/migrations/operaciones-cargues/2026_06_17_000001_create_cc_vehiculos_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_06_17_000001_create_cc_vehiculos_table.php` |
| `database/migrations/operaciones-cargues/2026_06_17_000002_create_cc_productos_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_06_17_000002_create_cc_productos_table.php` |
| `database/migrations/operaciones-cargues/2026_06_17_000003_create_cc_muelles_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_06_17_000003_create_cc_muelles_table.php` |
| `database/migrations/operaciones-cargues/2026_06_17_000004_create_cc_cargues_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_06_17_000004_create_cc_cargues_table.php` |
| `database/migrations/operaciones-cargues/2026_06_17_000005_create_cc_cargues_productos_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_06_17_000005_create_cc_cargues_productos_table.php` |
| `database/migrations/operaciones-cargues/2026_06_17_000006_create_cc_cargues_auxiliares_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_06_17_000006_create_cc_cargues_auxiliares_table.php` |
| `database/migrations/operaciones-cargues/2026_06_17_000007_create_cc_novedades_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_06_17_000007_create_cc_novedades_table.php` |
| `database/migrations/operaciones-cargues/2026_06_17_000008_create_cc_lotes_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_06_17_000008_create_cc_lotes_table.php` |
| `database/migrations/operaciones-cargues/2026_06_18_000001_create_cc_perfiles_temperaturas_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_06_18_000001_create_cc_perfiles_temperaturas_table.php` |
| `database/migrations/operaciones-cargues/2026_06_18_000002_create_cc_muestras_temperaturas_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_06_18_000002_create_cc_muestras_temperaturas_table.php` |
| `database/migrations/operaciones-cargues/2026_06_18_000003_create_cc_pausas_cargues_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_06_18_000003_create_cc_pausas_cargues_table.php` |
| `database/migrations/operaciones-cargues/2026_06_22_000001_create_cc_asistencias_jornadas_cargues_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_06_22_000001_create_cc_asistencias_jornadas_cargues_table.php` |
| `database/migrations/operaciones-cargues/2026_09_02_090500_add_carg_peso_real_kg_to_cc_cargues_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_02_090500_add_carg_peso_real_kg_to_cc_cargues_table.php` |
| `database/migrations/operaciones-cargues/2026_09_08_000001_create_cc_plantas_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_08_000001_create_cc_plantas_table.php` |
| `database/migrations/operaciones-cargues/2026_09_08_000002_create_cc_clientes_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_08_000002_create_cc_clientes_table.php` |
| `database/migrations/operaciones-cargues/2026_09_09_000000_fix_cc_plantas_column_names.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_09_000000_fix_cc_plantas_column_names.php` |
| `database/migrations/operaciones-cargues/2026_09_09_000001_create_cc_terceros_plantas_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_09_000001_create_cc_terceros_plantas_table.php` |
| `database/migrations/operaciones-cargues/2026_09_09_095257_rename_ctp_columns_to_ctpl.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_09_095257_rename_ctp_columns_to_ctpl.php` |
| `database/migrations/operaciones-cargues/2026_09_09_101114_fix_cc_terceros_plantas_columns.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_09_101114_fix_cc_terceros_plantas_columns.php` |
| `database/migrations/operaciones-cargues/2026_09_15_110655_add_plnt_id_to_cc_vehiculos_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_15_110655_add_plnt_id_to_cc_vehiculos_table.php` |
| `database/migrations/operaciones-cargues/2026_09_15_113632_add_plnt_id_to_cc_muelles_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_15_113632_add_plnt_id_to_cc_muelles_table.php` |
| `database/migrations/operaciones-cargues/2026_09_16_144803_add_datos_peso_a_cc_lotes_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_16_144803_add_datos_peso_a_cc_lotes_table.php` |
| `database/migrations/operaciones-cargues/2026_09_23_075706_add_cliente_destino_to_cc_cargues_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_23_075706_add_cliente_destino_to_cc_cargues_table.php` |
| `database/migrations/operaciones-cargues/2026_09_24_090554_add_tipo_actividad_to_cc_cargues_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_24_090554_add_tipo_actividad_to_cc_cargues_table.php` |
| `database/migrations/operaciones-cargues/2026_09_30_170847_add_vehi_id_to_cc_novedades_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_30_170847_add_vehi_id_to_cc_novedades_table.php` |
| `database/migrations/operaciones-cargues/2026_09_30_170855_create_cc_novedades_auxiliares_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_09_30_170855_create_cc_novedades_auxiliares_table.php` |
| `database/migrations/operaciones-cargues/2026_10_01_081127_fix_novedades_vehiculo_and_auxiliares.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_01_081127_fix_novedades_vehiculo_and_auxiliares.php` |
| `database/migrations/operaciones-cargues/2026_10_04_205755_make_vehi_capacidad_bultos_nullable_in_cc_vehiculos_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_04_205755_make_vehi_capacidad_bultos_nullable_in_cc_vehiculos_table.php` |
| `database/migrations/operaciones-cargues/2026_10_05_162418_make_vehi_placa_unique_partial_in_cc_vehiculos_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_05_162418_make_vehi_placa_unique_partial_in_cc_vehiculos_table.php` |
| `database/migrations/operaciones-cargues/2026_10_07_094026_allow_manual_pausas_cargues.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_07_094026_allow_manual_pausas_cargues.php` |
| `database/migrations/operaciones-cargues/2026_10_08_115255_add_horas_extras_diurnas_nocturnas_to_cc_asistencias_jornadas_cargues_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_08_115255_add_horas_extras_diurnas_nocturnas_to_cc_asistencias_jornadas_cargues_table.php` |
| `database/migrations/operaciones-cargues/2026_10_08_152426_add_tipo_jornada_to_cc_asistencias_jornadas_cargues_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_08_152426_add_tipo_jornada_to_cc_asistencias_jornadas_cargues_table.php` |
| `database/migrations/operaciones-cargues/2026_10_09_113119_add_tipo_personal_to_cc_terceros_plantas_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_09_113119_add_tipo_personal_to_cc_terceros_plantas_table.php` |
| `database/migrations/operaciones-cargues/2026_10_18_000001_add_terc_id_to_cc_novedades_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_18_000001_add_terc_id_to_cc_novedades_table.php` |
| `database/migrations/operaciones-cargues/2026_10_25_000001_create_cc_checklists_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_25_000001_create_cc_checklists_table.php` |
| `database/migrations/operaciones-cargues/2026_10_25_000002_create_cc_checklist_lotes_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_25_000002_create_cc_checklist_lotes_table.php` |
| `database/migrations/operaciones-cargues/2026_10_25_000003_create_cc_checklist_temperaturas_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_25_000003_create_cc_checklist_temperaturas_table.php` |
| `database/migrations/operaciones-cargues/2026_10_25_200900_add_descosidos_rotos_to_cc_lotes_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_25_200900_add_descosidos_rotos_to_cc_lotes_table.php` |
| `database/migrations/operaciones-cargues/2026_10_26_000004_add_campos_formato_to_cc_perfiles_temperaturas_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_26_000004_add_campos_formato_to_cc_perfiles_temperaturas_table.php` |
| `database/migrations/operaciones-cargues/2026_10_26_000005_add_fecha_producto_to_cc_perfiles_temperaturas_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_26_000005_add_fecha_producto_to_cc_perfiles_temperaturas_table.php` |
| `database/migrations/operaciones-cargues/2026_10_26_000006_add_pete_lote_and_make_fields_nullable.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_26_000006_add_pete_lote_and_make_fields_nullable.php` |
| `database/migrations/operaciones-cargues/2026_10_26_000007_restructure_perfiles_temperaturas_header_detalle.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_26_000007_restructure_perfiles_temperaturas_header_detalle.php` |
| `database/migrations/operaciones-cargues/2026_10_26_000008_create_cc_checklist_conductores_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_26_000008_create_cc_checklist_conductores_table.php` |
| `database/migrations/operaciones-cargues/2026_10_26_000009_add_chek_fecha_to_cc_checklists_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_10_26_000009_add_chek_fecha_to_cc_checklists_table.php` |
| `database/migrations/operaciones-cargues/2026_11_03_222056_add_grupo_to_cc_asistencias_jornadas_cargues_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_11_03_222056_add_grupo_to_cc_asistencias_jornadas_cargues_table.php` |
| `database/migrations/operaciones-cargues/2026_11_05_000001_add_partes_to_cc_lotes_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_11_05_000001_add_partes_to_cc_lotes_table.php` |
| `database/migrations/operaciones-cargues/2026_11_05_000002_quitar_not_null_lote_descripcion.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_11_05_000002_quitar_not_null_lote_descripcion.php` |
| `database/migrations/operaciones-cargues/2026_11_11_000001_make_vehi_placa_unique_with_planta_in_cc_vehiculos_table.php` | `app/Modulos/Cargues/BaseDeDatos/Migraciones/2026_11_11_000001_make_vehi_placa_unique_with_planta_in_cc_vehiculos_table.php` |

</details>

<details><summary><b>cartera</b> · 17 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Financiera/Cartera/Controllers/CarteraController.php` | `app/Modulos/Cartera/Backend/Controladores/CarteraControlador.php` |
| `app/Modulos/Financiera/Cartera/Mail/EstadoCuentaCorreo.php` | `app/Modulos/Cartera/Backend/Correos/EstadoCuentaCorreo.php` |
| `app/Modulos/Financiera/Cartera/Models/Corte.php` | `app/Modulos/Cartera/Backend/Modelos/Corte.php` |
| `app/Modulos/Financiera/Cartera/Models/Documento.php` | `app/Modulos/Cartera/Backend/Modelos/Documento.php` |
| `app/Modulos/Financiera/Cartera/Models/Estado.php` | `app/Modulos/Cartera/Backend/Modelos/Estado.php` |
| `app/Modulos/Financiera/Cartera/Services/Datos.php` | `app/Modulos/Cartera/Backend/Servicios/DatosServicio.php` |
| `app/Modulos/Financiera/Cartera/Services/EstadoCuenta.php` | `app/Modulos/Cartera/Backend/Servicios/EstadoCuentaServicio.php` |
| `app/Modulos/Financiera/Cartera/Services/Importador.php` | `app/Modulos/Cartera/Backend/Servicios/ImportadorServicio.php` |
| `app/Modulos/Financiera/Cartera/rutas.php` | `app/Modulos/Cartera/Rutas/web.php` |
| `resources/views/modulos/financiera/cartera/correo/estado-cuenta.blade.php` | `app/Modulos/Cartera/Frontend/Vistas/correo/estado-cuenta.blade.php` |
| `resources/views/modulos/financiera/cartera/cortes.blade.php` | `app/Modulos/Cartera/Frontend/Vistas/cortes.blade.php` |
| `resources/views/modulos/financiera/cartera/index.blade.php` | `app/Modulos/Cartera/Frontend/Vistas/index.blade.php` |
| `resources/views/modulos/financiera/cartera/pdf/estado-cuenta.blade.php` | `app/Modulos/Cartera/Frontend/Vistas/pdf/estado-cuenta.blade.php` |
| `resources/js/modulos/financiera/cartera.js` | `app/Modulos/Cartera/Frontend/Scripts/cartera.js` |
| `resources/css/modulos/financiera/cartera.css` | `app/Modulos/Nucleo/Frontend/Estilos/cartera.css` |
| `database/migrations/financiera-cartera/2026_11_24_100001_create_fin_cartera_tables.php` | `app/Modulos/Cartera/BaseDeDatos/Migraciones/2026_11_24_100001_create_fin_cartera_tables.php` |
| `database/migrations/financiera-cartera/2026_11_24_100002_cartera_por_empresa.php` | `app/Modulos/Cartera/BaseDeDatos/Migraciones/2026_11_24_100002_cartera_por_empresa.php` |

</details>

<details><summary><b>compras</b> · 44 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Compras/Abastecimiento/Commands/ImportarComprasFirestore.php` | `app/Modulos/Compras/Backend/Comandos/ImportarComprasFirestore.php` |
| `app/Modulos/Compras/Abastecimiento/Commands/ReintentarEnviosSap.php` | `app/Modulos/Compras/Backend/Comandos/ReintentarEnviosSap.php` |
| `app/Modulos/Compras/Abastecimiento/Controllers/CatalogoController.php` | `app/Modulos/Compras/Backend/Controladores/CatalogoControlador.php` |
| `app/Modulos/Compras/Abastecimiento/Controllers/OrdenesController.php` | `app/Modulos/Compras/Backend/Controladores/OrdenesControlador.php` |
| `app/Modulos/Compras/Abastecimiento/Controllers/ReportesController.php` | `app/Modulos/Compras/Backend/Controladores/ReportesControlador.php` |
| `app/Modulos/Compras/Abastecimiento/Controllers/SapController.php` | `app/Modulos/Compras/Backend/Controladores/SapControlador.php` |
| `app/Modulos/Compras/Abastecimiento/Controllers/SolicitudesController.php` | `app/Modulos/Compras/Backend/Controladores/SolicitudesControlador.php` |
| `app/Modulos/Compras/Abastecimiento/Jobs/EnviarOrdenSap.php` | `app/Modulos/Compras/Backend/Trabajos/EnviarOrdenSap.php` |
| `app/Modulos/Compras/Abastecimiento/Mail/CompraMail.php` | `app/Modulos/Compras/Backend/Correos/CompraMail.php` |
| `app/Modulos/Compras/Abastecimiento/Models/Archivo.php` | `app/Modulos/Compras/Backend/Modelos/Archivo.php` |
| `app/Modulos/Compras/Abastecimiento/Models/Centro.php` | `app/Modulos/Compras/Backend/Modelos/Centro.php` |
| `app/Modulos/Compras/Abastecimiento/Models/Configuracion.php` | `app/Modulos/Compras/Backend/Modelos/Configuracion.php` |
| `app/Modulos/Compras/Abastecimiento/Models/Cuadro.php` | `app/Modulos/Compras/Backend/Modelos/Cuadro.php` |
| `app/Modulos/Compras/Abastecimiento/Models/EnvioSap.php` | `app/Modulos/Compras/Backend/Modelos/EnvioSap.php` |
| `app/Modulos/Compras/Abastecimiento/Models/Item.php` | `app/Modulos/Compras/Backend/Modelos/Item.php` |
| `app/Modulos/Compras/Abastecimiento/Models/Nota.php` | `app/Modulos/Compras/Backend/Modelos/Nota.php` |
| `app/Modulos/Compras/Abastecimiento/Models/Orden.php` | `app/Modulos/Compras/Backend/Modelos/Orden.php` |
| `app/Modulos/Compras/Abastecimiento/Models/Precio.php` | `app/Modulos/Compras/Backend/Modelos/Precio.php` |
| `app/Modulos/Compras/Abastecimiento/Models/Producto.php` | `app/Modulos/Compras/Backend/Modelos/Producto.php` |
| `app/Modulos/Compras/Abastecimiento/Models/Solicitud.php` | `app/Modulos/Compras/Backend/Modelos/Solicitud.php` |
| `app/Modulos/Compras/Abastecimiento/README.md` | `app/Modulos/Compras/LEEME.md` |
| `app/Modulos/Compras/Abastecimiento/Services/Compras.php` | `app/Modulos/Compras/Backend/Servicios/ComprasServicio.php` |
| `app/Modulos/Compras/Abastecimiento/Services/ComprasMetricas.php` | `app/Modulos/Compras/Backend/Servicios/ComprasMetricasServicio.php` |
| `app/Modulos/Compras/Abastecimiento/Services/EnviosSap.php` | `app/Modulos/Compras/Backend/Servicios/EnviosSapServicio.php` |
| `app/Modulos/Compras/Abastecimiento/rutas.php` | `app/Modulos/Compras/Rutas/web.php` |
| `resources/views/modulos/compras/abastecimiento/catalogo/centros.blade.php` | `app/Modulos/Compras/Frontend/Vistas/catalogo/centros.blade.php` |
| `resources/views/modulos/compras/abastecimiento/catalogo/configuracion.blade.php` | `app/Modulos/Compras/Frontend/Vistas/catalogo/configuracion.blade.php` |
| `resources/views/modulos/compras/abastecimiento/catalogo/productos.blade.php` | `app/Modulos/Compras/Frontend/Vistas/catalogo/productos.blade.php` |
| `resources/views/modulos/compras/abastecimiento/historial.blade.php` | `app/Modulos/Compras/Frontend/Vistas/historial.blade.php` |
| `resources/views/modulos/compras/abastecimiento/mail/compra.blade.php` | `app/Modulos/Compras/Frontend/Vistas/mail/compra.blade.php` |
| `resources/views/modulos/compras/abastecimiento/ordenes/index.blade.php` | `app/Modulos/Compras/Frontend/Vistas/ordenes/index.blade.php` |
| `resources/views/modulos/compras/abastecimiento/ordenes/show.blade.php` | `app/Modulos/Compras/Frontend/Vistas/ordenes/show.blade.php` |
| `resources/views/modulos/compras/abastecimiento/partials/empresa.blade.php` | `app/Modulos/Compras/Frontend/Vistas/partials/empresa.blade.php` |
| `resources/views/modulos/compras/abastecimiento/partials/estado.blade.php` | `app/Modulos/Compras/Frontend/Vistas/partials/estado.blade.php` |
| `resources/views/modulos/compras/abastecimiento/partials/progreso.blade.php` | `app/Modulos/Compras/Frontend/Vistas/partials/progreso.blade.php` |
| `resources/views/modulos/compras/abastecimiento/reportes.blade.php` | `app/Modulos/Compras/Frontend/Vistas/reportes.blade.php` |
| `resources/views/modulos/compras/abastecimiento/sap/index.blade.php` | `app/Modulos/Compras/Frontend/Vistas/sap/index.blade.php` |
| `resources/views/modulos/compras/abastecimiento/solicitudes/create.blade.php` | `app/Modulos/Compras/Frontend/Vistas/solicitudes/create.blade.php` |
| `resources/views/modulos/compras/abastecimiento/solicitudes/mine.blade.php` | `app/Modulos/Compras/Frontend/Vistas/solicitudes/mine.blade.php` |
| `resources/views/modulos/compras/abastecimiento/solicitudes/show.blade.php` | `app/Modulos/Compras/Frontend/Vistas/solicitudes/show.blade.php` |
| `resources/views/modulos/compras/abastecimiento/tablero.blade.php` | `app/Modulos/Compras/Frontend/Vistas/tablero.blade.php` |
| `resources/js/modulos/compras/cuadro-comparativo.js` | `app/Modulos/Compras/Frontend/Scripts/cuadro-comparativo.js` |
| `database/migrations/compras-abastecimiento/2026_10_28_000001_create_compras_tables.php` | `app/Modulos/Compras/BaseDeDatos/Migraciones/2026_10_28_000001_create_compras_tables.php` |
| `database/migrations/compras-abastecimiento/2026_10_28_300001_create_cmp_sap_envios_table.php` | `app/Modulos/Compras/BaseDeDatos/Migraciones/2026_10_28_300001_create_cmp_sap_envios_table.php` |

</details>

<details><summary><b>control-fluvial</b> · 78 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Operaciones/ControlFluvial/Controllers/CampoApiController.php` | `app/Modulos/ControlFluvial/Backend/Controladores/CampoApiControlador.php` |
| `app/Modulos/Operaciones/ControlFluvial/Controllers/CampoController.php` | `app/Modulos/ControlFluvial/Backend/Controladores/CampoControlador.php` |
| `app/Modulos/Operaciones/ControlFluvial/Controllers/CapasController.php` | `app/Modulos/ControlFluvial/Backend/Controladores/CapasControlador.php` |
| `app/Modulos/Operaciones/ControlFluvial/Controllers/JornadasController.php` | `app/Modulos/ControlFluvial/Backend/Controladores/JornadasControlador.php` |
| `app/Modulos/Operaciones/ControlFluvial/Controllers/MapaController.php` | `app/Modulos/ControlFluvial/Backend/Controladores/MapaControlador.php` |
| `app/Modulos/Operaciones/ControlFluvial/Controllers/ParametrosController.php` | `app/Modulos/ControlFluvial/Backend/Controladores/ParametrosControlador.php` |
| `app/Modulos/Operaciones/ControlFluvial/Controllers/PendientesController.php` | `app/Modulos/ControlFluvial/Backend/Controladores/PendientesControlador.php` |
| `app/Modulos/Operaciones/ControlFluvial/Controllers/RutasController.php` | `app/Modulos/ControlFluvial/Backend/Controladores/RutasControlador.php` |
| `app/Modulos/Operaciones/ControlFluvial/Controllers/ZonasController.php` | `app/Modulos/ControlFluvial/Backend/Controladores/ZonasControlador.php` |
| `app/Modulos/Operaciones/ControlFluvial/Exceptions/ReintentarEvento.php` | `app/Modulos/ControlFluvial/Backend/Excepciones/ReintentarEvento.php` |
| `app/Modulos/Operaciones/ControlFluvial/Http/Middleware/TokenDispositivoCampo.php` | `app/Modulos/ControlFluvial/Backend/Middleware/TokenDispositivoCampo.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/Capa.php` | `app/Modulos/ControlFluvial/Backend/Modelos/Capa.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/Concerns/ConTraza.php` | `app/Modulos/ControlFluvial/Backend/Modelos/Concerns/ConTraza.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/Dispositivo.php` | `app/Modulos/ControlFluvial/Backend/Modelos/Dispositivo.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/Jornada.php` | `app/Modulos/ControlFluvial/Backend/Modelos/Jornada.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/Movimiento.php` | `app/Modulos/ControlFluvial/Backend/Modelos/Movimiento.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/Novedad.php` | `app/Modulos/ControlFluvial/Backend/Modelos/Novedad.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/Parada.php` | `app/Modulos/ControlFluvial/Backend/Modelos/Parada.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/Parametro.php` | `app/Modulos/ControlFluvial/Backend/Modelos/Parametro.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/Rastro.php` | `app/Modulos/ControlFluvial/Backend/Modelos/Rastro.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/Ruta.php` | `app/Modulos/ControlFluvial/Backend/Modelos/Ruta.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/RutaZona.php` | `app/Modulos/ControlFluvial/Backend/Modelos/RutaZona.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/Sincronizacion.php` | `app/Modulos/ControlFluvial/Backend/Modelos/Sincronizacion.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/Viaje.php` | `app/Modulos/ControlFluvial/Backend/Modelos/Viaje.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/Zona.php` | `app/Modulos/ControlFluvial/Backend/Modelos/Zona.php` |
| `app/Modulos/Operaciones/ControlFluvial/Models/ZonaHistorial.php` | `app/Modulos/ControlFluvial/Backend/Modelos/ZonaHistorial.php` |
| `app/Modulos/Operaciones/ControlFluvial/README.md` | `app/Modulos/ControlFluvial/LEEME.md` |
| `app/Modulos/Operaciones/ControlFluvial/Services/CampoCatalogos.php` | `app/Modulos/ControlFluvial/Backend/Servicios/CampoCatalogosServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/Services/CampoDispositivos.php` | `app/Modulos/ControlFluvial/Backend/Servicios/CampoDispositivosServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/Services/CampoPwa.php` | `app/Modulos/ControlFluvial/Backend/Servicios/CampoPwaServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/Services/Capas.php` | `app/Modulos/ControlFluvial/Backend/Servicios/CapasServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/Services/Concerns/ManejaJornadas.php` | `app/Modulos/ControlFluvial/Backend/Servicios/Concerns/ManejaJornadasServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/Services/Consolidacion.php` | `app/Modulos/ControlFluvial/Backend/Servicios/ConsolidacionServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/Services/ExcelZonas.php` | `app/Modulos/ControlFluvial/Backend/Servicios/ExcelZonasServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/Services/Geo.php` | `app/Modulos/ControlFluvial/Backend/Servicios/GeoServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/Services/Jornadas.php` | `app/Modulos/ControlFluvial/Backend/Servicios/JornadasServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/Services/MapaDatos.php` | `app/Modulos/ControlFluvial/Backend/Servicios/MapaDatosServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/Services/Parametros.php` | `app/Modulos/ControlFluvial/Backend/Servicios/ParametrosServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/Services/Rutas.php` | `app/Modulos/ControlFluvial/Backend/Servicios/RutasServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/Services/SincronizacionCampo.php` | `app/Modulos/ControlFluvial/Backend/Servicios/SincronizacionCampoServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/Services/Zonas.php` | `app/Modulos/ControlFluvial/Backend/Servicios/ZonasServicio.php` |
| `app/Modulos/Operaciones/ControlFluvial/rutas-campo.php` | `app/Modulos/ControlFluvial/Rutas/rutas-campo.php` |
| `app/Modulos/Operaciones/ControlFluvial/rutas.php` | `app/Modulos/ControlFluvial/Rutas/web.php` |
| `resources/views/modulos/operaciones/control-fluvial/campo/app.blade.php` | `app/Modulos/ControlFluvial/Frontend/Vistas/campo/app.blade.php` |
| `resources/views/modulos/operaciones/control-fluvial/campo/dispositivos.blade.php` | `app/Modulos/ControlFluvial/Frontend/Vistas/campo/dispositivos.blade.php` |
| `resources/views/modulos/operaciones/control-fluvial/oficina/_dialogos-consolidar.blade.php` | `app/Modulos/ControlFluvial/Frontend/Vistas/oficina/_dialogos-consolidar.blade.php` |
| `resources/views/modulos/operaciones/control-fluvial/oficina/_dialogos-parada.blade.php` | `app/Modulos/ControlFluvial/Frontend/Vistas/oficina/_dialogos-parada.blade.php` |
| `resources/views/modulos/operaciones/control-fluvial/oficina/_mapa.blade.php` | `app/Modulos/ControlFluvial/Frontend/Vistas/oficina/_mapa.blade.php` |
| `resources/views/modulos/operaciones/control-fluvial/oficina/_recursos.blade.php` | `app/Modulos/ControlFluvial/Frontend/Vistas/oficina/_recursos.blade.php` |
| `resources/views/modulos/operaciones/control-fluvial/oficina/bandeja.blade.php` | `app/Modulos/ControlFluvial/Frontend/Vistas/oficina/bandeja.blade.php` |
| `resources/views/modulos/operaciones/control-fluvial/oficina/jornada.blade.php` | `app/Modulos/ControlFluvial/Frontend/Vistas/oficina/jornada.blade.php` |
| `resources/views/modulos/operaciones/control-fluvial/oficina/jornadas.blade.php` | `app/Modulos/ControlFluvial/Frontend/Vistas/oficina/jornadas.blade.php` |
| `resources/views/modulos/operaciones/control-fluvial/oficina/parametros.blade.php` | `app/Modulos/ControlFluvial/Frontend/Vistas/oficina/parametros.blade.php` |
| `resources/views/modulos/operaciones/control-fluvial/oficina/pendientes.blade.php` | `app/Modulos/ControlFluvial/Frontend/Vistas/oficina/pendientes.blade.php` |
| `resources/views/modulos/operaciones/control-fluvial/oficina/rutas.blade.php` | `app/Modulos/ControlFluvial/Frontend/Vistas/oficina/rutas.blade.php` |
| `resources/views/modulos/operaciones/control-fluvial/oficina/zonas.blade.php` | `app/Modulos/ControlFluvial/Frontend/Vistas/oficina/zonas.blade.php` |
| `resources/js/modulos/operaciones/control-fluvial/campo/almacen.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/campo/almacen.js` |
| `resources/js/modulos/operaciones/control-fluvial/campo/app.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/campo/app.js` |
| `resources/js/modulos/operaciones/control-fluvial/campo/captura.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/campo/captura.js` |
| `resources/js/modulos/operaciones/control-fluvial/campo/cola.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/campo/cola.js` |
| `resources/js/modulos/operaciones/control-fluvial/campo/geocerca.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/campo/geocerca.js` |
| `resources/js/modulos/operaciones/control-fluvial/campo/jornada.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/campo/jornada.js` |
| `resources/js/modulos/operaciones/control-fluvial/campo/sw.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/campo/sw.js` |
| `resources/js/modulos/operaciones/control-fluvial/campo/teselas.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/campo/teselas.js` |
| `resources/js/modulos/operaciones/control-fluvial/mapa.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/mapa.js` |
| `resources/js/modulos/operaciones/control-fluvial/oficina-jornadas.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/oficina-jornadas.js` |
| `resources/js/modulos/operaciones/control-fluvial/oficina-pendientes.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/oficina-pendientes.js` |
| `resources/js/modulos/operaciones/control-fluvial/oficina-rutas.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/oficina-rutas.js` |
| `resources/js/modulos/operaciones/control-fluvial/oficina-zonas.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/oficina-zonas.js` |
| `resources/js/modulos/operaciones/control-fluvial/oficina.js` | `app/Modulos/ControlFluvial/Frontend/Scripts/oficina.js` |
| `resources/css/modulos/operaciones/control-fluvial/campo/app.css` | `app/Modulos/ControlFluvial/Frontend/Estilos/campo/app.css` |
| `resources/css/modulos/operaciones/control-fluvial/mapa.css` | `app/Modulos/ControlFluvial/Frontend/Estilos/mapa.css` |
| `resources/css/modulos/operaciones/control-fluvial/oficina.css` | `app/Modulos/ControlFluvial/Frontend/Estilos/oficina.css` |
| `database/migrations/operaciones-control-fluvial/2026_10_31_400001_create_control_fluvial_tables.php` | `app/Modulos/ControlFluvial/BaseDeDatos/Migraciones/2026_10_31_400001_create_control_fluvial_tables.php` |
| `database/migrations/operaciones-control-fluvial/2026_11_01_000001_create_control_fluvial_jornadas.php` | `app/Modulos/ControlFluvial/BaseDeDatos/Migraciones/2026_11_01_000001_create_control_fluvial_jornadas.php` |
| `database/migrations/operaciones-control-fluvial/2026_11_02_000001_control_fluvial_consolidacion.php` | `app/Modulos/ControlFluvial/BaseDeDatos/Migraciones/2026_11_02_000001_control_fluvial_consolidacion.php` |
| `tests/Feature/ControlFluvial/CampoSincronizacionTest.php` | `app/Modulos/ControlFluvial/Pruebas/CampoSincronizacionTest.php` |
| `tests/Feature/ControlFluvial/OficinaZonasTest.php` | `app/Modulos/ControlFluvial/Pruebas/OficinaZonasTest.php` |

</details>

<details><summary><b>correo</b> · 21 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Plataforma/Correo/Controllers/CorreoController.php` | `app/Modulos/Correo/Backend/Controladores/CorreoControlador.php` |
| `app/Modulos/Plataforma/Correo/Models/CorreoAsistente.php` | `app/Modulos/Correo/Backend/Modelos/CorreoAsistente.php` |
| `app/Modulos/Plataforma/Correo/Services/Avisos.php` | `app/Modulos/Correo/Backend/Servicios/AvisosServicio.php` |
| `app/Modulos/Plataforma/Correo/Services/Gemini.php` | `app/Modulos/Correo/Backend/Servicios/GeminiServicio.php` |
| `app/Modulos/Plataforma/Correo/Services/GeminiException.php` | `app/Modulos/Correo/Backend/Servicios/GeminiExceptionServicio.php` |
| `app/Modulos/Plataforma/Correo/rutas.php` | `app/Modulos/Correo/Rutas/web.php` |
| `resources/views/modulos/plataforma/correo/_estilos.blade.php` | `app/Modulos/Correo/Frontend/Vistas/_estilos.blade.php` |
| `resources/views/modulos/plataforma/correo/app.blade.php` | `app/Modulos/Correo/Frontend/Vistas/app.blade.php` |
| `resources/js/modulos/plataforma/correo/app.js` | `app/Modulos/Correo/Frontend/Scripts/app.js` |
| `resources/js/modulos/plataforma/correo/data/perfilesRol.js` | `app/Modulos/Correo/Frontend/Scripts/data/perfilesRol.js` |
| `resources/js/modulos/plataforma/correo/engine/agente.js` | `app/Modulos/Correo/Frontend/Scripts/engine/agente.js` |
| `resources/js/modulos/plataforma/correo/engine/cerebro.js` | `app/Modulos/Correo/Frontend/Scripts/engine/cerebro.js` |
| `resources/js/modulos/plataforma/correo/engine/emailEngine.js` | `app/Modulos/Correo/Frontend/Scripts/engine/emailEngine.js` |
| `resources/js/modulos/plataforma/correo/engine/ordenes.js` | `app/Modulos/Correo/Frontend/Scripts/engine/ordenes.js` |
| `resources/js/modulos/plataforma/correo/utils/contactoUtils.js` | `app/Modulos/Correo/Frontend/Scripts/utils/contactoUtils.js` |
| `resources/js/modulos/plataforma/correo/utils/dateUtils.js` | `app/Modulos/Correo/Frontend/Scripts/utils/dateUtils.js` |
| `resources/js/modulos/plataforma/correo/utils/estadoUtils.js` | `app/Modulos/Correo/Frontend/Scripts/utils/estadoUtils.js` |
| `resources/js/modulos/plataforma/correo/utils/fechasNaturales.js` | `app/Modulos/Correo/Frontend/Scripts/utils/fechasNaturales.js` |
| `resources/js/modulos/plataforma/correo/utils/hiloCorreo.js` | `app/Modulos/Correo/Frontend/Scripts/utils/hiloCorreo.js` |
| `database/migrations/plataforma-correo/2026_10_30_100001_create_correo_asistentes_table.php` | `app/Modulos/Correo/BaseDeDatos/Migraciones/2026_10_30_100001_create_correo_asistentes_table.php` |
| `database/migrations/plataforma-correo/2026_10_31_000001_add_tareas_recordatorios_correo_asistentes.php` | `app/Modulos/Correo/BaseDeDatos/Migraciones/2026_10_31_000001_add_tareas_recordatorios_correo_asistentes.php` |

</details>

<details><summary><b>facturacion</b> · 46 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Administrativa/Facturacion/Controllers/ClienteContratoController.php` | `app/Modulos/Facturacion/Backend/Controladores/ClienteContratoControlador.php` |
| `app/Modulos/Administrativa/Facturacion/Controllers/PrefacturaController.php` | `app/Modulos/Facturacion/Backend/Controladores/PrefacturaControlador.php` |
| `app/Modulos/Administrativa/Facturacion/Controllers/PrefacturaLoteController.php` | `app/Modulos/Facturacion/Backend/Controladores/PrefacturaLoteControlador.php` |
| `app/Modulos/Administrativa/Facturacion/Controllers/TarifaController.php` | `app/Modulos/Facturacion/Backend/Controladores/TarifaControlador.php` |
| `app/Modulos/Administrativa/Facturacion/Events/PrefacturaCreated.php` | `app/Modulos/Facturacion/Backend/Eventos/PrefacturaCreated.php` |
| `app/Modulos/Administrativa/Facturacion/Events/PrefacturaCreating.php` | `app/Modulos/Facturacion/Backend/Eventos/PrefacturaCreating.php` |
| `app/Modulos/Administrativa/Facturacion/Events/PrefacturaEnabled.php` | `app/Modulos/Facturacion/Backend/Eventos/PrefacturaEnabled.php` |
| `app/Modulos/Administrativa/Facturacion/Listeners/PrefacturaCheckApuntamientos.php` | `app/Modulos/Facturacion/Backend/Eventos/Escuchas/PrefacturaCheckApuntamientos.php` |
| `app/Modulos/Administrativa/Facturacion/Listeners/PrefacturaSendEmailCliente.php` | `app/Modulos/Facturacion/Backend/Eventos/Escuchas/PrefacturaSendEmailCliente.php` |
| `app/Modulos/Administrativa/Facturacion/Listeners/PrefacturarApuntamientos.php` | `app/Modulos/Facturacion/Backend/Eventos/Escuchas/PrefacturarApuntamientos.php` |
| `app/Modulos/Administrativa/Facturacion/Mail/PrefacturaEnabledMail.php` | `app/Modulos/Facturacion/Backend/Correos/PrefacturaEnabledMail.php` |
| `app/Modulos/Administrativa/Facturacion/Models/ClienteContrato.php` | `app/Modulos/Facturacion/Backend/Modelos/ClienteContrato.php` |
| `app/Modulos/Administrativa/Facturacion/Models/Prefactura.php` | `app/Modulos/Facturacion/Backend/Modelos/Prefactura.php` |
| `app/Modulos/Administrativa/Facturacion/Models/PrefacturaLote.php` | `app/Modulos/Facturacion/Backend/Modelos/PrefacturaLote.php` |
| `app/Modulos/Administrativa/Facturacion/Models/Tarifa.php` | `app/Modulos/Facturacion/Backend/Modelos/Tarifa.php` |
| `app/Modulos/Administrativa/Facturacion/README.md` | `app/Modulos/Facturacion/LEEME.md` |
| `app/Modulos/Administrativa/Facturacion/Rules/PrefacturaLoteValidDateRange.php` | `app/Modulos/Facturacion/Backend/Validaciones/Reglas/PrefacturaLoteValidDateRange.php` |
| `app/Modulos/Administrativa/Facturacion/Rules/PrefacturacionAbierta.php` | `app/Modulos/Facturacion/Backend/Validaciones/Reglas/PrefacturacionAbierta.php` |
| `app/Modulos/Administrativa/Facturacion/Rules/TarifaExistente.php` | `app/Modulos/Facturacion/Backend/Validaciones/Reglas/TarifaExistente.php` |
| `app/Modulos/Administrativa/Facturacion/Services/PrefacturaDatos.php` | `app/Modulos/Facturacion/Backend/Servicios/PrefacturaDatosServicio.php` |
| `app/Modulos/Administrativa/Facturacion/Services/PrefacturaExcelService.php` | `app/Modulos/Facturacion/Backend/Servicios/PrefacturaExcelServicio.php` |
| `app/Modulos/Administrativa/Facturacion/Services/PrefacturaPdfService.php` | `app/Modulos/Facturacion/Backend/Servicios/PrefacturaPdfServicio.php` |
| `app/Modulos/Administrativa/Facturacion/rutas.php` | `app/Modulos/Facturacion/Rutas/web.php` |
| `resources/views/modulos/administrativa/facturacion/contratos/create.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/contratos/create.blade.php` |
| `resources/views/modulos/administrativa/facturacion/contratos/edit.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/contratos/edit.blade.php` |
| `resources/views/modulos/administrativa/facturacion/contratos/form-inputs.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/contratos/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/facturacion/contratos/index.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/contratos/index.blade.php` |
| `resources/views/modulos/administrativa/facturacion/prefacturacion/lotes/create.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/prefacturacion/lotes/create.blade.php` |
| `resources/views/modulos/administrativa/facturacion/prefacturacion/lotes/edit.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/prefacturacion/lotes/edit.blade.php` |
| `resources/views/modulos/administrativa/facturacion/prefacturacion/lotes/form-inputs.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/prefacturacion/lotes/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/facturacion/prefacturacion/lotes/index.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/prefacturacion/lotes/index.blade.php` |
| `resources/views/modulos/administrativa/facturacion/prefacturacion/prefacturas/decisionCliente.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/prefacturacion/prefacturas/decisionCliente.blade.php` |
| `resources/views/modulos/administrativa/facturacion/prefacturacion/prefacturas/index.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/prefacturacion/prefacturas/index.blade.php` |
| `resources/views/modulos/administrativa/facturacion/prefacturacion/prefacturas/pdf.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/prefacturacion/prefacturas/pdf.blade.php` |
| `resources/views/modulos/administrativa/facturacion/tarifas/create.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/tarifas/create.blade.php` |
| `resources/views/modulos/administrativa/facturacion/tarifas/edit.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/tarifas/edit.blade.php` |
| `resources/views/modulos/administrativa/facturacion/tarifas/form-inputs-scripts.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/tarifas/form-inputs-scripts.blade.php` |
| `resources/views/modulos/administrativa/facturacion/tarifas/form-inputs.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/tarifas/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/facturacion/tarifas/index.blade.php` | `app/Modulos/Facturacion/Frontend/Vistas/tarifas/index.blade.php` |
| `database/migrations/administrativa-facturacion/2024_10_24_000008_create_tarifas_table.php` | `app/Modulos/Facturacion/BaseDeDatos/Migraciones/2024_10_24_000008_create_tarifas_table.php` |
| `database/migrations/administrativa-facturacion/2024_12_12_000001_create_prefacturas_lotes_table.php` | `app/Modulos/Facturacion/BaseDeDatos/Migraciones/2024_12_12_000001_create_prefacturas_lotes_table.php` |
| `database/migrations/administrativa-facturacion/2024_12_12_000002_create_prefacturas_table.php` | `app/Modulos/Facturacion/BaseDeDatos/Migraciones/2024_12_12_000002_create_prefacturas_table.php` |
| `database/migrations/administrativa-facturacion/2024_12_30_000001_create_clientes_tokens_table.php` | `app/Modulos/Facturacion/BaseDeDatos/Migraciones/2024_12_30_000001_create_clientes_tokens_table.php` |
| `database/migrations/administrativa-facturacion/2025_02_14_000001_create_clientes_contratos_table.php` | `app/Modulos/Facturacion/BaseDeDatos/Migraciones/2025_02_14_000001_create_clientes_contratos_table.php` |
| `database/migrations/administrativa-facturacion/2025_03_16_000001_alter_prefacturas_contratos_table.php` | `app/Modulos/Facturacion/BaseDeDatos/Migraciones/2025_03_16_000001_alter_prefacturas_contratos_table.php` |
| `database/migrations/administrativa-facturacion/2025_04_09_000001_alter_cliente_contratos_table.php` | `app/Modulos/Facturacion/BaseDeDatos/Migraciones/2025_04_09_000001_alter_cliente_contratos_table.php` |

</details>

<details><summary><b>fluvial</b> · 13 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Operaciones/Fluvial/Controllers/DashboardTiempoFluvialController.php` | `app/Modulos/Fluvial/Backend/Controladores/DashboardTiempoFluvialControlador.php` |
| `app/Modulos/Operaciones/Fluvial/Controllers/TiempoFluvialController.php` | `app/Modulos/Fluvial/Backend/Controladores/TiempoFluvialControlador.php` |
| `app/Modulos/Operaciones/Fluvial/Models/FiltrosFluviales.php` | `app/Modulos/Fluvial/Backend/Modelos/FiltrosFluviales.php` |
| `app/Modulos/Operaciones/Fluvial/Models/TiempoFluvial.php` | `app/Modulos/Fluvial/Backend/Modelos/TiempoFluvial.php` |
| `app/Modulos/Operaciones/Fluvial/Models/TiempoFluvialIndisponibilidad.php` | `app/Modulos/Fluvial/Backend/Modelos/TiempoFluvialIndisponibilidad.php` |
| `app/Modulos/Operaciones/Fluvial/README.md` | `app/Modulos/Fluvial/LEEME.md` |
| `app/Modulos/Operaciones/Fluvial/Rules/TiempoFluvialIndisponible.php` | `app/Modulos/Fluvial/Backend/Validaciones/Reglas/TiempoFluvialIndisponible.php` |
| `app/Modulos/Operaciones/Fluvial/rutas.php` | `app/Modulos/Fluvial/Rutas/web.php` |
| `resources/views/modulos/operaciones/fluvial/viajes/create.blade.php` | `app/Modulos/Fluvial/Frontend/Vistas/viajes/create.blade.php` |
| `resources/views/modulos/operaciones/fluvial/viajes/edit.blade.php` | `app/Modulos/Fluvial/Frontend/Vistas/viajes/edit.blade.php` |
| `resources/views/modulos/operaciones/fluvial/viajes/form-inputs.blade.php` | `app/Modulos/Fluvial/Frontend/Vistas/viajes/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/fluvial/viajes/index.blade.php` | `app/Modulos/Fluvial/Frontend/Vistas/viajes/index.blade.php` |
| `database/migrations/operaciones-fluvial/2025_01_02_000001_create_tiempos_fluviales_table.php` | `app/Modulos/Fluvial/BaseDeDatos/Migraciones/2025_01_02_000001_create_tiempos_fluviales_table.php` |

</details>

<details><summary><b>indega</b> · 105 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Clientes/Indega/Commands/ConfigurarIndega.php` | `app/Modulos/Indega/Backend/Comandos/ConfigurarIndega.php` |
| `app/Modulos/Clientes/Indega/Commands/DiagnosticoIndega.php` | `app/Modulos/Indega/Backend/Comandos/DiagnosticoIndega.php` |
| `app/Modulos/Clientes/Indega/Commands/ImportarFirestore.php` | `app/Modulos/Indega/Backend/Comandos/ImportarFirestore.php` |
| `app/Modulos/Clientes/Indega/Controllers/Api/IndegaApiController.php` | `app/Modulos/Indega/Api/Controladores/IndegaApiControlador.php` |
| `app/Modulos/Clientes/Indega/Controllers/IndegaController.php` | `app/Modulos/Indega/Backend/Controladores/IndegaControlador.php` |
| `app/Modulos/Clientes/Indega/Controllers/Panel/CargaController.php` | `app/Modulos/Indega/Backend/Controladores/Panel/CargaControlador.php` |
| `app/Modulos/Clientes/Indega/Controllers/Panel/ConfiguracionController.php` | `app/Modulos/Indega/Backend/Controladores/Panel/ConfiguracionControlador.php` |
| `app/Modulos/Clientes/Indega/Controllers/Panel/FamiliasController.php` | `app/Modulos/Indega/Backend/Controladores/Panel/FamiliasControlador.php` |
| `app/Modulos/Clientes/Indega/Controllers/Panel/JornadaController.php` | `app/Modulos/Indega/Backend/Controladores/Panel/JornadaControlador.php` |
| `app/Modulos/Clientes/Indega/Controllers/Panel/MarbetesController.php` | `app/Modulos/Indega/Backend/Controladores/Panel/MarbetesControlador.php` |
| `app/Modulos/Clientes/Indega/Controllers/Panel/PanelController.php` | `app/Modulos/Indega/Backend/Controladores/Panel/PanelControlador.php` |
| `app/Modulos/Clientes/Indega/Controllers/Panel/PersonalController.php` | `app/Modulos/Indega/Backend/Controladores/Panel/PersonalControlador.php` |
| `app/Modulos/Clientes/Indega/Controllers/Piso/AccesoController.php` | `app/Modulos/Indega/Backend/Controladores/Piso/AccesoControlador.php` |
| `app/Modulos/Clientes/Indega/Controllers/Piso/ArmadorController.php` | `app/Modulos/Indega/Backend/Controladores/Piso/ArmadorControlador.php` |
| `app/Modulos/Clientes/Indega/Controllers/Piso/PatinadorController.php` | `app/Modulos/Indega/Backend/Controladores/Piso/PatinadorControlador.php` |
| `app/Modulos/Clientes/Indega/Controllers/Piso/SupervisorController.php` | `app/Modulos/Indega/Backend/Controladores/Piso/SupervisorControlador.php` |
| `app/Modulos/Clientes/Indega/Events/OperacionActualizada.php` | `app/Modulos/Indega/Backend/Eventos/OperacionActualizada.php` |
| `app/Modulos/Clientes/Indega/Http/Middleware/PersonalDePiso.php` | `app/Modulos/Indega/Backend/Middleware/PersonalDePiso.php` |
| `app/Modulos/Clientes/Indega/Models/Bitacora.php` | `app/Modulos/Indega/Backend/Modelos/Bitacora.php` |
| `app/Modulos/Clientes/Indega/Models/Bodega.php` | `app/Modulos/Indega/Backend/Modelos/Bodega.php` |
| `app/Modulos/Clientes/Indega/Models/Carga.php` | `app/Modulos/Indega/Backend/Modelos/Carga.php` |
| `app/Modulos/Clientes/Indega/Models/Familia.php` | `app/Modulos/Indega/Backend/Modelos/Familia.php` |
| `app/Modulos/Clientes/Indega/Models/Jornada.php` | `app/Modulos/Indega/Backend/Modelos/Jornada.php` |
| `app/Modulos/Clientes/Indega/Models/MaestroProducto.php` | `app/Modulos/Indega/Backend/Modelos/MaestroProducto.php` |
| `app/Modulos/Clientes/Indega/Models/Marbete.php` | `app/Modulos/Indega/Backend/Modelos/Marbete.php` |
| `app/Modulos/Clientes/Indega/Models/MarbeteProducto.php` | `app/Modulos/Indega/Backend/Modelos/MarbeteProducto.php` |
| `app/Modulos/Clientes/Indega/Models/ModeloIndega.php` | `app/Modulos/Indega/Backend/Modelos/ModeloIndega.php` |
| `app/Modulos/Clientes/Indega/Models/Personal.php` | `app/Modulos/Indega/Backend/Modelos/Personal.php` |
| `app/Modulos/Clientes/Indega/Models/Sesion.php` | `app/Modulos/Indega/Backend/Modelos/Sesion.php` |
| `app/Modulos/Clientes/Indega/Providers/IndegaServiceProvider.php` | `app/Modulos/Indega/Proveedor/IndegaProveedor.php` |
| `app/Modulos/Clientes/Indega/README.md` | `app/Modulos/Indega/LEEME.md` |
| `app/Modulos/Clientes/Indega/Services/ApiAuth.php` | `app/Modulos/Indega/Backend/Servicios/ApiAuthServicio.php` |
| `app/Modulos/Clientes/Indega/Services/ArmadorStats.php` | `app/Modulos/Indega/Backend/Servicios/ArmadorStatsServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Carga/ImportadorSap.php` | `app/Modulos/Indega/Backend/Servicios/Carga/ImportadorSapServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Carga/LectorExcelSap.php` | `app/Modulos/Indega/Backend/Servicios/Carga/LectorExcelSapServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Carga/LectorPdfMbt.php` | `app/Modulos/Indega/Backend/Servicios/Carga/LectorPdfMbtServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Carga/LectorPdfSap.php` | `app/Modulos/Indega/Backend/Servicios/Carga/LectorPdfSapServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Migracion/ImportadorFirestore.php` | `app/Modulos/Indega/Backend/Servicios/Migracion/ImportadorFirestoreServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Operacion/Apoyo.php` | `app/Modulos/Indega/Backend/Servicios/Operacion/ApoyoServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Operacion/Bitacora.php` | `app/Modulos/Indega/Backend/Servicios/Operacion/BitacoraServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Operacion/Clasificador.php` | `app/Modulos/Indega/Backend/Servicios/Operacion/ClasificadorServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Operacion/Configuracion.php` | `app/Modulos/Indega/Backend/Servicios/Operacion/ConfiguracionServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Operacion/EstadisticasArmador.php` | `app/Modulos/Indega/Backend/Servicios/Operacion/EstadisticasArmadorServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Operacion/Estado.php` | `app/Modulos/Indega/Backend/Servicios/Operacion/EstadoServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Operacion/Jornadas.php` | `app/Modulos/Indega/Backend/Servicios/Operacion/JornadasServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Operacion/Marbetes.php` | `app/Modulos/Indega/Backend/Servicios/Operacion/MarbetesServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Operacion/OrdenArmado.php` | `app/Modulos/Indega/Backend/Servicios/Operacion/OrdenArmadoServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Operacion/PersonalPiso.php` | `app/Modulos/Indega/Backend/Servicios/Operacion/PersonalPisoServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Operacion/Reloj.php` | `app/Modulos/Indega/Backend/Servicios/Operacion/RelojServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Operacion/Roster.php` | `app/Modulos/Indega/Backend/Servicios/Operacion/RosterServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Operacion/TiempoEsperado.php` | `app/Modulos/Indega/Backend/Servicios/Operacion/TiempoEsperadoServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Plan/Formatos.php` | `app/Modulos/Indega/Backend/Servicios/Plan/FormatosServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Plan/FormatosBodega.php` | `app/Modulos/Indega/Backend/Servicios/Plan/FormatosBodegaServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Plan/JsSort.php` | `app/Modulos/Indega/Backend/Servicios/Plan/JsSortServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Plan/Maestro.php` | `app/Modulos/Indega/Backend/Servicios/Plan/MaestroServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Plan/PlanArmado.php` | `app/Modulos/Indega/Backend/Servicios/Plan/PlanArmadoServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Push.php` | `app/Modulos/Indega/Backend/Servicios/PushServicio.php` |
| `app/Modulos/Clientes/Indega/Services/PushMensajes.php` | `app/Modulos/Indega/Backend/Servicios/PushMensajesServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Resumen.php` | `app/Modulos/Indega/Backend/Servicios/ResumenServicio.php` |
| `app/Modulos/Clientes/Indega/Services/Vite.php` | `app/Modulos/Indega/Backend/Servicios/ViteServicio.php` |
| `app/Modulos/Clientes/Indega/Support/Actor.php` | `app/Modulos/Indega/Backend/Servicios/Apoyo/Actor.php` |
| `app/Modulos/Clientes/Indega/Support/Contexto.php` | `app/Modulos/Indega/Backend/Servicios/Apoyo/Contexto.php` |
| `app/Modulos/Clientes/Indega/Support/TiempoReal.php` | `app/Modulos/Indega/Backend/Servicios/Apoyo/TiempoReal.php` |
| `app/Modulos/Clientes/Indega/rutas.php` | `app/Modulos/Indega/Rutas/web.php` |
| `resources/views/modulos/clientes/indega/app.blade.php` | `app/Modulos/Indega/Frontend/Vistas/app.blade.php` |
| `resources/views/modulos/clientes/indega/modulo.blade.php` | `app/Modulos/Indega/Frontend/Vistas/modulo.blade.php` |
| `resources/views/modulos/clientes/indega/nativo/panel/base.blade.php` | `app/Modulos/Indega/Frontend/Vistas/nativo/panel/base.blade.php` |
| `resources/views/modulos/clientes/indega/nativo/panel/carga.blade.php` | `app/Modulos/Indega/Frontend/Vistas/nativo/panel/carga.blade.php` |
| `resources/views/modulos/clientes/indega/nativo/panel/configuracion.blade.php` | `app/Modulos/Indega/Frontend/Vistas/nativo/panel/configuracion.blade.php` |
| `resources/views/modulos/clientes/indega/nativo/panel/familias.blade.php` | `app/Modulos/Indega/Frontend/Vistas/nativo/panel/familias.blade.php` |
| `resources/views/modulos/clientes/indega/nativo/panel/marbetes.blade.php` | `app/Modulos/Indega/Frontend/Vistas/nativo/panel/marbetes.blade.php` |
| `resources/views/modulos/clientes/indega/nativo/panel/qr.blade.php` | `app/Modulos/Indega/Frontend/Vistas/nativo/panel/qr.blade.php` |
| `resources/views/modulos/clientes/indega/nativo/panel/usuarios.blade.php` | `app/Modulos/Indega/Frontend/Vistas/nativo/panel/usuarios.blade.php` |
| `resources/views/modulos/clientes/indega/nativo/piso/armador.blade.php` | `app/Modulos/Indega/Frontend/Vistas/nativo/piso/armador.blade.php` |
| `resources/views/modulos/clientes/indega/nativo/piso/base.blade.php` | `app/Modulos/Indega/Frontend/Vistas/nativo/piso/base.blade.php` |
| `resources/views/modulos/clientes/indega/nativo/piso/entrar.blade.php` | `app/Modulos/Indega/Frontend/Vistas/nativo/piso/entrar.blade.php` |
| `resources/views/modulos/clientes/indega/nativo/piso/patinador.blade.php` | `app/Modulos/Indega/Frontend/Vistas/nativo/piso/patinador.blade.php` |
| `resources/views/modulos/clientes/indega/nativo/piso/pronto.blade.php` | `app/Modulos/Indega/Frontend/Vistas/nativo/piso/pronto.blade.php` |
| `resources/views/modulos/clientes/indega/nativo/piso/supervisor.blade.php` | `app/Modulos/Indega/Frontend/Vistas/nativo/piso/supervisor.blade.php` |
| `resources/js/modulos/clientes/indega-nativo/campo.js` | `app/Modulos/Indega/Frontend/Scripts/campo.js` |
| `resources/js/modulos/clientes/indega-nativo/core.js` | `app/Modulos/Indega/Frontend/Scripts/core.js` |
| `resources/js/modulos/clientes/indega-nativo/estiba-3d.js` | `app/Modulos/Indega/Frontend/Scripts/estiba-3d.js` |
| `resources/js/modulos/clientes/indega-nativo/iconos.js` | `app/Modulos/Indega/Frontend/Scripts/iconos.js` |
| `resources/js/modulos/clientes/indega-nativo/panel-carga.js` | `app/Modulos/Indega/Frontend/Scripts/panel-carga.js` |
| `resources/js/modulos/clientes/indega-nativo/panel-configuracion.js` | `app/Modulos/Indega/Frontend/Scripts/panel-configuracion.js` |
| `resources/js/modulos/clientes/indega-nativo/panel-familias.js` | `app/Modulos/Indega/Frontend/Scripts/panel-familias.js` |
| `resources/js/modulos/clientes/indega-nativo/panel-marbetes.js` | `app/Modulos/Indega/Frontend/Scripts/panel-marbetes.js` |
| `resources/js/modulos/clientes/indega-nativo/panel-qr.js` | `app/Modulos/Indega/Frontend/Scripts/panel-qr.js` |
| `resources/js/modulos/clientes/indega-nativo/panel-usuarios.js` | `app/Modulos/Indega/Frontend/Scripts/panel-usuarios.js` |
| `resources/js/modulos/clientes/indega-nativo/panel.js` | `app/Modulos/Indega/Frontend/Scripts/panel.js` |
| `resources/js/modulos/clientes/indega-nativo/piso-armador.js` | `app/Modulos/Indega/Frontend/Scripts/piso-armador.js` |
| `resources/js/modulos/clientes/indega-nativo/piso-offline.js` | `app/Modulos/Indega/Frontend/Scripts/piso-offline.js` |
| `resources/js/modulos/clientes/indega-nativo/piso-patinador.js` | `app/Modulos/Indega/Frontend/Scripts/piso-patinador.js` |
| `resources/js/modulos/clientes/indega-nativo/piso-supervisor.js` | `app/Modulos/Indega/Frontend/Scripts/piso-supervisor.js` |
| `resources/js/modulos/clientes/indega-nativo/plan-capas.js` | `app/Modulos/Indega/Frontend/Scripts/plan-capas.js` |
| `resources/css/modulos/clientes/indega/indega-extra.css` | `app/Modulos/Indega/Frontend/Estilos/indega-extra.css` |
| `resources/css/modulos/clientes/indega/indega.css` | `app/Modulos/Indega/Frontend/Estilos/indega.css` |
| `database/migrations/clientes-indega/2026_11_27_000001_create_indega_nucleo_tables.php` | `app/Modulos/Indega/BaseDeDatos/Migraciones/2026_11_27_000001_create_indega_nucleo_tables.php` |
| `database/migrations/clientes-indega/2026_11_27_000002_indega_permisos_y_roles.php` | `app/Modulos/Indega/BaseDeDatos/Migraciones/2026_11_27_000002_indega_permisos_y_roles.php` |
| `database/migrations/clientes-indega/2026_11_28_000001_create_idg_maestro_productos.php` | `app/Modulos/Indega/BaseDeDatos/Migraciones/2026_11_28_000001_create_idg_maestro_productos.php` |
| `tests/Feature/Indega/LectorPdfSapTest.php` | `app/Modulos/Indega/Pruebas/LectorPdfSapTest.php` |
| `tests/Feature/Indega/PlanArmadoTest.php` | `app/Modulos/Indega/Pruebas/PlanArmadoTest.php` |
| `tests/Fixtures/indega/marbetes-mbt-muestra.json` | `app/Modulos/Indega/Pruebas/Fixtures/marbetes-mbt-muestra.json` |
| `tests/Fixtures/indega/marbetes-mbt-pies.json` | `app/Modulos/Indega/Pruebas/Fixtures/marbetes-mbt-pies.json` |
| `tests/Fixtures/indega/marbetes-norte-muestra.json` | `app/Modulos/Indega/Pruebas/Fixtures/marbetes-norte-muestra.json` |

</details>

<details><summary><b>indicadores</b> · 8 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Analitica/Indicadores/Controllers/IndicadoresController.php` | `app/Modulos/Indicadores/Backend/Controladores/IndicadoresControlador.php` |
| `app/Modulos/Analitica/Indicadores/README.md` | `app/Modulos/Indicadores/LEEME.md` |
| `app/Modulos/Analitica/Indicadores/Services/AreaMetrics.php` | `app/Modulos/Indicadores/Backend/Servicios/AreaMetricsServicio.php` |
| `app/Modulos/Analitica/Indicadores/Services/Periodo.php` | `app/Modulos/Indicadores/Backend/Servicios/PeriodoServicio.php` |
| `app/Modulos/Analitica/Indicadores/Services/Pulso.php` | `app/Modulos/Indicadores/Backend/Servicios/PulsoServicio.php` |
| `app/Modulos/Analitica/Indicadores/rutas.php` | `app/Modulos/Indicadores/Rutas/web.php` |
| `resources/views/modulos/analitica/indicadores/index.blade.php` | `app/Modulos/Indicadores/Frontend/Vistas/index.blade.php` |
| `resources/views/modulos/analitica/indicadores/presentar.blade.php` | `app/Modulos/Indicadores/Frontend/Vistas/presentar.blade.php` |

</details>

<details><summary><b>informes</b> · 10 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Financiera/Informes/Controllers/InformesController.php` | `app/Modulos/Informes/Backend/Controladores/InformesControlador.php` |
| `app/Modulos/Financiera/Informes/Models/Informe.php` | `app/Modulos/Informes/Backend/Modelos/Informe.php` |
| `app/Modulos/Financiera/Informes/Services/Informes.php` | `app/Modulos/Informes/Backend/Servicios/InformesServicio.php` |
| `app/Modulos/Financiera/Informes/Services/Plantilla.php` | `app/Modulos/Informes/Backend/Servicios/PlantillaServicio.php` |
| `app/Modulos/Financiera/Informes/rutas.php` | `app/Modulos/Informes/Rutas/web.php` |
| `resources/views/modulos/financiera/informes/index.blade.php` | `app/Modulos/Informes/Frontend/Vistas/index.blade.php` |
| `resources/views/modulos/financiera/informes/pdf.blade.php` | `app/Modulos/Informes/Frontend/Vistas/pdf.blade.php` |
| `resources/js/modulos/financiera/informes.js` | `app/Modulos/Informes/Frontend/Scripts/informes.js` |
| `resources/css/modulos/financiera/informes.css` | `app/Modulos/Informes/Frontend/Estilos/informes.css` |
| `database/migrations/financiera-informes/2026_11_24_200001_create_fin_informes_table.php` | `app/Modulos/Informes/BaseDeDatos/Migraciones/2026_11_24_200001_create_fin_informes_table.php` |

</details>

<details><summary><b>infraestructura</b> · 15 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Tecnologia/Infraestructura/Controllers/ActasController.php` | `app/Modulos/Infraestructura/Backend/Controladores/ActasControlador.php` |
| `app/Modulos/Tecnologia/Infraestructura/Controllers/EquiposController.php` | `app/Modulos/Infraestructura/Backend/Controladores/EquiposControlador.php` |
| `app/Modulos/Tecnologia/Infraestructura/Models/Acta.php` | `app/Modulos/Infraestructura/Backend/Modelos/Acta.php` |
| `app/Modulos/Tecnologia/Infraestructura/Models/ActaItem.php` | `app/Modulos/Infraestructura/Backend/Modelos/ActaItem.php` |
| `app/Modulos/Tecnologia/Infraestructura/Models/Especificacion.php` | `app/Modulos/Infraestructura/Backend/Modelos/Especificacion.php` |
| `app/Modulos/Tecnologia/Infraestructura/README.md` | `app/Modulos/Infraestructura/LEEME.md` |
| `app/Modulos/Tecnologia/Infraestructura/Services/Infraestructura.php` | `app/Modulos/Infraestructura/Backend/Servicios/InfraestructuraServicio.php` |
| `app/Modulos/Tecnologia/Infraestructura/rutas.php` | `app/Modulos/Infraestructura/Rutas/web.php` |
| `resources/views/modulos/tecnologia/infraestructura/actas/create.blade.php` | `app/Modulos/Infraestructura/Frontend/Vistas/actas/create.blade.php` |
| `resources/views/modulos/tecnologia/infraestructura/actas/index.blade.php` | `app/Modulos/Infraestructura/Frontend/Vistas/actas/index.blade.php` |
| `resources/views/modulos/tecnologia/infraestructura/actas/pdf.blade.php` | `app/Modulos/Infraestructura/Frontend/Vistas/actas/pdf.blade.php` |
| `resources/views/modulos/tecnologia/infraestructura/actas/show.blade.php` | `app/Modulos/Infraestructura/Frontend/Vistas/actas/show.blade.php` |
| `resources/views/modulos/tecnologia/infraestructura/equipos/form.blade.php` | `app/Modulos/Infraestructura/Frontend/Vistas/equipos/form.blade.php` |
| `resources/views/modulos/tecnologia/infraestructura/equipos/index.blade.php` | `app/Modulos/Infraestructura/Frontend/Vistas/equipos/index.blade.php` |
| `resources/views/modulos/tecnologia/infraestructura/equipos/show.blade.php` | `app/Modulos/Infraestructura/Frontend/Vistas/equipos/show.blade.php` |

</details>

<details><summary><b>inventario</b> · 68 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Administrativa/Inventario/Commands/SendEmailInventarioBatch.php` | `app/Modulos/Inventario/Backend/Comandos/SendEmailInventarioBatch.php` |
| `app/Modulos/Administrativa/Inventario/Controllers/BodegaController.php` | `app/Modulos/Inventario/Backend/Controladores/BodegaControlador.php` |
| `app/Modulos/Administrativa/Inventario/Controllers/InventarioController.php` | `app/Modulos/Inventario/Backend/Controladores/InventarioControlador.php` |
| `app/Modulos/Administrativa/Inventario/Controllers/ProductoCategoriaController.php` | `app/Modulos/Inventario/Backend/Controladores/ProductoCategoriaControlador.php` |
| `app/Modulos/Administrativa/Inventario/Controllers/ProductoController.php` | `app/Modulos/Inventario/Backend/Controladores/ProductoControlador.php` |
| `app/Modulos/Administrativa/Inventario/Controllers/SalidaController.php` | `app/Modulos/Inventario/Backend/Controladores/SalidaControlador.php` |
| `app/Modulos/Administrativa/Inventario/Controllers/SubbodegaController.php` | `app/Modulos/Inventario/Backend/Controladores/SubbodegaControlador.php` |
| `app/Modulos/Administrativa/Inventario/Controllers/TallaDotacionController.php` | `app/Modulos/Inventario/Backend/Controladores/TallaDotacionControlador.php` |
| `app/Modulos/Administrativa/Inventario/Jobs/NotificarEntradaInventario.php` | `app/Modulos/Inventario/Backend/Trabajos/NotificarEntradaInventario.php` |
| `app/Modulos/Administrativa/Inventario/Jobs/SendEmailInventarioBatch.php` | `app/Modulos/Inventario/Backend/Trabajos/SendEmailInventarioBatch.php` |
| `app/Modulos/Administrativa/Inventario/Jobs/SendEmailInventarioConfirmada.php` | `app/Modulos/Inventario/Backend/Trabajos/SendEmailInventarioConfirmada.php` |
| `app/Modulos/Administrativa/Inventario/Jobs/SendEmailInventarioPorAutorizar.php` | `app/Modulos/Inventario/Backend/Trabajos/SendEmailInventarioPorAutorizar.php` |
| `app/Modulos/Administrativa/Inventario/Jobs/SendEmailInventarioRechazada.php` | `app/Modulos/Inventario/Backend/Trabajos/SendEmailInventarioRechazada.php` |
| `app/Modulos/Administrativa/Inventario/Mail/InventarioBatchMail.php` | `app/Modulos/Inventario/Backend/Correos/InventarioBatchMail.php` |
| `app/Modulos/Administrativa/Inventario/Models/Bodega.php` | `app/Modulos/Inventario/Backend/Modelos/Bodega.php` |
| `app/Modulos/Administrativa/Inventario/Models/Inventario.php` | `app/Modulos/Inventario/Backend/Modelos/Inventario.php` |
| `app/Modulos/Administrativa/Inventario/Models/Producto.php` | `app/Modulos/Inventario/Backend/Modelos/Producto.php` |
| `app/Modulos/Administrativa/Inventario/Models/ProductoCategoria.php` | `app/Modulos/Inventario/Backend/Modelos/ProductoCategoria.php` |
| `app/Modulos/Administrativa/Inventario/Models/Salida.php` | `app/Modulos/Inventario/Backend/Modelos/Salida.php` |
| `app/Modulos/Administrativa/Inventario/Models/Subbodega.php` | `app/Modulos/Inventario/Backend/Modelos/Subbodega.php` |
| `app/Modulos/Administrativa/Inventario/Models/TallaDotacion.php` | `app/Modulos/Inventario/Backend/Modelos/TallaDotacion.php` |
| `app/Modulos/Administrativa/Inventario/README.md` | `app/Modulos/Inventario/LEEME.md` |
| `app/Modulos/Administrativa/Inventario/Services/InventarioBatchExcelService.php` | `app/Modulos/Inventario/Backend/Servicios/InventarioBatchExcelServicio.php` |
| `app/Modulos/Administrativa/Inventario/rutas.php` | `app/Modulos/Inventario/Rutas/web.php` |
| `resources/views/modulos/administrativa/inventario/bodegas/create.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/bodegas/create.blade.php` |
| `resources/views/modulos/administrativa/inventario/bodegas/edit.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/bodegas/edit.blade.php` |
| `resources/views/modulos/administrativa/inventario/bodegas/form-inputs.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/bodegas/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/inventario/bodegas/index.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/bodegas/index.blade.php` |
| `resources/views/modulos/administrativa/inventario/inventarios/create.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/inventarios/create.blade.php` |
| `resources/views/modulos/administrativa/inventario/inventarios/edit.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/inventarios/edit.blade.php` |
| `resources/views/modulos/administrativa/inventario/inventarios/form-inputs-salidas.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/inventarios/form-inputs-salidas.blade.php` |
| `resources/views/modulos/administrativa/inventario/inventarios/form-inputs.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/inventarios/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/inventario/inventarios/index.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/inventarios/index.blade.php` |
| `resources/views/modulos/administrativa/inventario/productos/create.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/productos/create.blade.php` |
| `resources/views/modulos/administrativa/inventario/productos/edit.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/productos/edit.blade.php` |
| `resources/views/modulos/administrativa/inventario/productos/form-inputs-scripts.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/productos/form-inputs-scripts.blade.php` |
| `resources/views/modulos/administrativa/inventario/productos/form-inputs.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/productos/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/inventario/productos/index.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/productos/index.blade.php` |
| `resources/views/modulos/administrativa/inventario/productos/show-modales.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/productos/show-modales.blade.php` |
| `resources/views/modulos/administrativa/inventario/productoscategorias/create.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/productoscategorias/create.blade.php` |
| `resources/views/modulos/administrativa/inventario/productoscategorias/edit.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/productoscategorias/edit.blade.php` |
| `resources/views/modulos/administrativa/inventario/productoscategorias/form-inputs.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/productoscategorias/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/inventario/productoscategorias/index.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/productoscategorias/index.blade.php` |
| `resources/views/modulos/administrativa/inventario/salidas/create.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/salidas/create.blade.php` |
| `resources/views/modulos/administrativa/inventario/salidas/edit.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/salidas/edit.blade.php` |
| `resources/views/modulos/administrativa/inventario/salidas/form-inputs.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/salidas/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/inventario/salidas/index.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/salidas/index.blade.php` |
| `resources/views/modulos/administrativa/inventario/salidas/soportes/formato.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/salidas/soportes/formato.blade.php` |
| `resources/views/modulos/administrativa/inventario/subbodegas/create.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/subbodegas/create.blade.php` |
| `resources/views/modulos/administrativa/inventario/subbodegas/edit.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/subbodegas/edit.blade.php` |
| `resources/views/modulos/administrativa/inventario/subbodegas/form-inputs.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/subbodegas/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/inventario/subbodegas/index.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/subbodegas/index.blade.php` |
| `resources/views/modulos/administrativa/inventario/tallasdotaciones/create.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/tallasdotaciones/create.blade.php` |
| `resources/views/modulos/administrativa/inventario/tallasdotaciones/edit.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/tallasdotaciones/edit.blade.php` |
| `resources/views/modulos/administrativa/inventario/tallasdotaciones/form-inputs.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/tallasdotaciones/form-inputs.blade.php` |
| `resources/views/modulos/administrativa/inventario/tallasdotaciones/index.blade.php` | `app/Modulos/Inventario/Frontend/Vistas/tallasdotaciones/index.blade.php` |
| `database/migrations/administrativa-inventario/2025_04_08_000001_create_bodegas_table.php` | `app/Modulos/Inventario/BaseDeDatos/Migraciones/2025_04_08_000001_create_bodegas_table.php` |
| `database/migrations/administrativa-inventario/2025_04_08_000001_create_tallasdotaciones_table.php` | `app/Modulos/Inventario/BaseDeDatos/Migraciones/2025_04_08_000001_create_tallasdotaciones_table.php` |
| `database/migrations/administrativa-inventario/2025_04_08_000002_create_productos_categorias_table.php` | `app/Modulos/Inventario/BaseDeDatos/Migraciones/2025_04_08_000002_create_productos_categorias_table.php` |
| `database/migrations/administrativa-inventario/2025_04_08_000003_create_productos_table.php` | `app/Modulos/Inventario/BaseDeDatos/Migraciones/2025_04_08_000003_create_productos_table.php` |
| `database/migrations/administrativa-inventario/2025_04_08_000004_create_inventarios_table.php` | `app/Modulos/Inventario/BaseDeDatos/Migraciones/2025_04_08_000004_create_inventarios_table.php` |
| `database/migrations/administrativa-inventario/2025_04_08_000005_create_salidas_table.php` | `app/Modulos/Inventario/BaseDeDatos/Migraciones/2025_04_08_000005_create_salidas_table.php` |
| `database/migrations/administrativa-inventario/2025_05_12_000001_alter_productos_table.php` | `app/Modulos/Inventario/BaseDeDatos/Migraciones/2025_05_12_000001_alter_productos_table.php` |
| `database/migrations/administrativa-inventario/2025_07_09_000001_alter_bodegas_table.php` | `app/Modulos/Inventario/BaseDeDatos/Migraciones/2025_07_09_000001_alter_bodegas_table.php` |
| `database/migrations/administrativa-inventario/2025_07_17_000001_alter_categorias_table.php` | `app/Modulos/Inventario/BaseDeDatos/Migraciones/2025_07_17_000001_alter_categorias_table.php` |
| `database/migrations/administrativa-inventario/2025_07_18_000001_create_subbodegas_table.php` | `app/Modulos/Inventario/BaseDeDatos/Migraciones/2025_07_18_000001_create_subbodegas_table.php` |
| `database/migrations/administrativa-inventario/2025_07_18_000002_alter_salidas_table.php` | `app/Modulos/Inventario/BaseDeDatos/Migraciones/2025_07_18_000002_alter_salidas_table.php` |
| `database/migrations/administrativa-inventario/2025_11_23_000001_alter_inventarios_table.php` | `app/Modulos/Inventario/BaseDeDatos/Migraciones/2025_11_23_000001_alter_inventarios_table.php` |

</details>

<details><summary><b>logistica</b> · 16 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Operaciones/Logistica/Controllers/DashboardOperacionLogisticaController.php` | `app/Modulos/Logistica/Backend/Controladores/DashboardOperacionLogisticaControlador.php` |
| `app/Modulos/Operaciones/Logistica/Controllers/DashboardTiempoServicioController.php` | `app/Modulos/Logistica/Backend/Controladores/DashboardTiempoServicioControlador.php` |
| `app/Modulos/Operaciones/Logistica/Controllers/TiempoServicioController.php` | `app/Modulos/Logistica/Backend/Controladores/TiempoServicioControlador.php` |
| `app/Modulos/Operaciones/Logistica/Events/TiempoServicioSaved.php` | `app/Modulos/Logistica/Backend/Eventos/TiempoServicioSaved.php` |
| `app/Modulos/Operaciones/Logistica/Models/TiempoServicio.php` | `app/Modulos/Logistica/Backend/Modelos/TiempoServicio.php` |
| `app/Modulos/Operaciones/Logistica/README.md` | `app/Modulos/Logistica/LEEME.md` |
| `app/Modulos/Operaciones/Logistica/rutas.php` | `app/Modulos/Logistica/Rutas/web.php` |
| `resources/views/modulos/operaciones/logistica/tiempos-servicio/create.blade.php` | `app/Modulos/Logistica/Frontend/Vistas/tiempos-servicio/create.blade.php` |
| `resources/views/modulos/operaciones/logistica/tiempos-servicio/edit.blade.php` | `app/Modulos/Logistica/Frontend/Vistas/tiempos-servicio/edit.blade.php` |
| `resources/views/modulos/operaciones/logistica/tiempos-servicio/form-inputs.blade.php` | `app/Modulos/Logistica/Frontend/Vistas/tiempos-servicio/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/logistica/tiempos-servicio/index.blade.php` | `app/Modulos/Logistica/Frontend/Vistas/tiempos-servicio/index.blade.php` |
| `resources/js/modulos/operaciones/control-tiempos.js` | `app/Modulos/Logistica/Frontend/Scripts/control-tiempos.js` |
| `resources/css/modulos/operaciones/control-tiempos.css` | `app/Modulos/Logistica/Frontend/Estilos/control-tiempos.css` |
| `database/migrations/operaciones-logistica/2024_09_02_000002_create_tiempos_servicios_table.php` | `app/Modulos/Logistica/BaseDeDatos/Migraciones/2024_09_02_000002_create_tiempos_servicios_table.php` |
| `database/migrations/operaciones-logistica/2024_10_19_000001_alter_tiempos_servicios_table_drop_ini_turno.php` | `app/Modulos/Logistica/BaseDeDatos/Migraciones/2024_10_19_000001_alter_tiempos_servicios_table_drop_ini_turno.php` |
| `database/migrations/operaciones-logistica/2025_11_02_000001_alter_tiemposservicios_table.php` | `app/Modulos/Logistica/BaseDeDatos/Migraciones/2025_11_02_000001_alter_tiemposservicios_table.php` |

</details>

<details><summary><b>mantenimiento</b> · 69 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Administrativa/Mantenimiento/Commands/Biblioteca.php` | `app/Modulos/Mantenimiento/Backend/Comandos/Biblioteca.php` |
| `app/Modulos/Administrativa/Mantenimiento/Commands/Programar.php` | `app/Modulos/Mantenimiento/Backend/Comandos/Programar.php` |
| `app/Modulos/Administrativa/Mantenimiento/Controllers/BibliotecaController.php` | `app/Modulos/Mantenimiento/Backend/Controladores/BibliotecaControlador.php` |
| `app/Modulos/Administrativa/Mantenimiento/Controllers/Concerns/Consultas.php` | `app/Modulos/Mantenimiento/Backend/Controladores/Concerns/Consultas.php` |
| `app/Modulos/Administrativa/Mantenimiento/Controllers/EquiposController.php` | `app/Modulos/Mantenimiento/Backend/Controladores/EquiposControlador.php` |
| `app/Modulos/Administrativa/Mantenimiento/Controllers/LecturasController.php` | `app/Modulos/Mantenimiento/Backend/Controladores/LecturasControlador.php` |
| `app/Modulos/Administrativa/Mantenimiento/Controllers/OrdenesController.php` | `app/Modulos/Mantenimiento/Backend/Controladores/OrdenesControlador.php` |
| `app/Modulos/Administrativa/Mantenimiento/Controllers/PlanesController.php` | `app/Modulos/Mantenimiento/Backend/Controladores/PlanesControlador.php` |
| `app/Modulos/Administrativa/Mantenimiento/Controllers/ReportesController.php` | `app/Modulos/Mantenimiento/Backend/Controladores/ReportesControlador.php` |
| `app/Modulos/Administrativa/Mantenimiento/Controllers/TableroController.php` | `app/Modulos/Mantenimiento/Backend/Controladores/TableroControlador.php` |
| `app/Modulos/Administrativa/Mantenimiento/Fuentes/Commands/ImportarEquipos.php` | `app/Modulos/Mantenimiento/Backend/Servicios/Fuentes/Commands/ImportarEquipos.php` |
| `app/Modulos/Administrativa/Mantenimiento/Fuentes/Commands/SincronizarLecturas.php` | `app/Modulos/Mantenimiento/Backend/Servicios/Fuentes/Commands/SincronizarLecturas.php` |
| `app/Modulos/Administrativa/Mantenimiento/Fuentes/Fuentes.php` | `app/Modulos/Mantenimiento/Backend/Servicios/Fuentes/Fuentes.php` |
| `app/Modulos/Administrativa/Mantenimiento/Jobs/ProgramarMantenimiento.php` | `app/Modulos/Mantenimiento/Backend/Trabajos/ProgramarMantenimiento.php` |
| `app/Modulos/Administrativa/Mantenimiento/Listeners/ChecklistMontacargasFinalizado.php` | `app/Modulos/Mantenimiento/Backend/Eventos/Escuchas/ChecklistMontacargasFinalizado.php` |
| `app/Modulos/Administrativa/Mantenimiento/Mail/ResumenDiarioMail.php` | `app/Modulos/Mantenimiento/Backend/Correos/ResumenDiarioMail.php` |
| `app/Modulos/Administrativa/Mantenimiento/Models/Alias.php` | `app/Modulos/Mantenimiento/Backend/Modelos/Alias.php` |
| `app/Modulos/Administrativa/Mantenimiento/Models/Especificacion.php` | `app/Modulos/Mantenimiento/Backend/Modelos/Especificacion.php` |
| `app/Modulos/Administrativa/Mantenimiento/Models/Lectura.php` | `app/Modulos/Mantenimiento/Backend/Modelos/Lectura.php` |
| `app/Modulos/Administrativa/Mantenimiento/Models/Plan.php` | `app/Modulos/Mantenimiento/Backend/Modelos/Plan.php` |
| `app/Modulos/Administrativa/Mantenimiento/Models/Programacion.php` | `app/Modulos/Mantenimiento/Backend/Modelos/Programacion.php` |
| `app/Modulos/Administrativa/Mantenimiento/Models/Tipo.php` | `app/Modulos/Mantenimiento/Backend/Modelos/Tipo.php` |
| `app/Modulos/Administrativa/Mantenimiento/Observers/CorrectivosObserver.php` | `app/Modulos/Mantenimiento/Backend/Eventos/Observadores/CorrectivosObserver.php` |
| `app/Modulos/Administrativa/Mantenimiento/Observers/LecturasObserver.php` | `app/Modulos/Mantenimiento/Backend/Eventos/Observadores/LecturasObserver.php` |
| `app/Modulos/Administrativa/Mantenimiento/Observers/TramiteFaseObserver.php` | `app/Modulos/Mantenimiento/Backend/Eventos/Observadores/TramiteFaseObserver.php` |
| `app/Modulos/Administrativa/Mantenimiento/Observers/VehiculoObserver.php` | `app/Modulos/Mantenimiento/Backend/Eventos/Observadores/VehiculoObserver.php` |
| `app/Modulos/Administrativa/Mantenimiento/Providers/FuentesServiceProvider.php` | `app/Modulos/Mantenimiento/Proveedor/MantenimientoProveedor.php` |
| `app/Modulos/Administrativa/Mantenimiento/README.md` | `app/Modulos/Mantenimiento/LEEME.md` |
| `app/Modulos/Administrativa/Mantenimiento/Requests/CerrarOrdenRequest.php` | `app/Modulos/Mantenimiento/Backend/Validaciones/CerrarOrdenValidacion.php` |
| `app/Modulos/Administrativa/Mantenimiento/Requests/GuardarEquipoRequest.php` | `app/Modulos/Mantenimiento/Backend/Validaciones/GuardarEquipoValidacion.php` |
| `app/Modulos/Administrativa/Mantenimiento/Requests/GuardarPlanRequest.php` | `app/Modulos/Mantenimiento/Backend/Validaciones/GuardarPlanValidacion.php` |
| `app/Modulos/Administrativa/Mantenimiento/Services/Alertas.php` | `app/Modulos/Mantenimiento/Backend/Servicios/AlertasServicio.php` |
| `app/Modulos/Administrativa/Mantenimiento/Services/Biblioteca.php` | `app/Modulos/Mantenimiento/Backend/Servicios/BibliotecaServicio.php` |
| `app/Modulos/Administrativa/Mantenimiento/Services/Equipos.php` | `app/Modulos/Mantenimiento/Backend/Servicios/EquiposServicio.php` |
| `app/Modulos/Administrativa/Mantenimiento/Services/Lecturas.php` | `app/Modulos/Mantenimiento/Backend/Servicios/LecturasServicio.php` |
| `app/Modulos/Administrativa/Mantenimiento/Services/Programador.php` | `app/Modulos/Mantenimiento/Backend/Servicios/ProgramadorServicio.php` |
| `app/Modulos/Administrativa/Mantenimiento/Services/Reportes.php` | `app/Modulos/Mantenimiento/Backend/Servicios/ReportesServicio.php` |
| `app/Modulos/Administrativa/Mantenimiento/Support/BibliotecaDatos.php` | `app/Modulos/Mantenimiento/Backend/Servicios/Apoyo/BibliotecaDatos.php` |
| `app/Modulos/Administrativa/Mantenimiento/rutas.php` | `app/Modulos/Mantenimiento/Rutas/web.php` |
| `resources/views/modulos/administrativa/mantenimiento/biblioteca/index.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/biblioteca/index.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/correos/resumen-diario.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/correos/resumen-diario.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/equipos/create.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/equipos/create.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/equipos/edit.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/equipos/edit.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/equipos/index.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/equipos/index.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/equipos/pdf.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/equipos/pdf.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/equipos/show.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/equipos/show.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/equipos/varias.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/equipos/varias.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/lecturas/index.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/lecturas/index.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/ordenes/create.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/ordenes/create.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/ordenes/index.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/ordenes/index.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/ordenes/show.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/ordenes/show.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/partials/dlg-lectura.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/partials/dlg-lectura.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/partials/dlg-plan.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/partials/dlg-plan.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/partials/equipo-picker.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/partials/equipo-picker.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/partials/recursos.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/partials/recursos.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/partials/sin-migrar.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/partials/sin-migrar.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/reportes/index.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/reportes/index.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/reportes/pdf.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/reportes/pdf.blade.php` |
| `resources/views/modulos/administrativa/mantenimiento/tablero/index.blade.php` | `app/Modulos/Mantenimiento/Frontend/Vistas/tablero/index.blade.php` |
| `resources/js/modulos/administrativa/mantenimiento.js` | `app/Modulos/Mantenimiento/Frontend/Scripts/mantenimiento.js` |
| `resources/css/modulos/administrativa/mantenimiento.css` | `app/Modulos/Mantenimiento/Frontend/Estilos/mantenimiento.css` |
| `database/migrations/administrativa-mantenimiento/2026_10_31_300001_create_mantenimiento_tables.php` | `app/Modulos/Mantenimiento/BaseDeDatos/Migraciones/2026_10_31_300001_create_mantenimiento_tables.php` |
| `database/migrations/administrativa-mantenimiento-fuentes/2026_10_31_900001_add_acfi_to_fuentes_mantenimiento.php` | `app/Modulos/Mantenimiento/BaseDeDatos/Migraciones/2026_10_31_900001_add_acfi_to_fuentes_mantenimiento.php` |
| `tests/Feature/Mantenimiento/BibliotecaTest.php` | `app/Modulos/Mantenimiento/Pruebas/BibliotecaTest.php` |
| `tests/Feature/Mantenimiento/FuentesComandosTest.php` | `app/Modulos/Mantenimiento/Pruebas/FuentesComandosTest.php` |
| `tests/Feature/Mantenimiento/FuentesObserversTest.php` | `app/Modulos/Mantenimiento/Pruebas/FuentesObserversTest.php` |
| `tests/Feature/Mantenimiento/LecturasTest.php` | `app/Modulos/Mantenimiento/Pruebas/LecturasTest.php` |
| `tests/Feature/Mantenimiento/MantenimientoTestCase.php` | `app/Modulos/Mantenimiento/Pruebas/MantenimientoTestCase.php` |
| `tests/Feature/Mantenimiento/ProgramadorTest.php` | `app/Modulos/Mantenimiento/Pruebas/ProgramadorTest.php` |

</details>

<details><summary><b>nucleo-configuracion</b> · 74 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Sistema/Configuracion/Commands/CrearModulo.php` | `app/Nucleo/Backend/Comandos/CrearModulo.php` |
| `app/Modulos/Sistema/Configuracion/Commands/DiagnosticoBaseDatos.php` | `app/Nucleo/Backend/Comandos/DiagnosticoBaseDatos.php` |
| `app/Modulos/Sistema/Configuracion/Commands/DropTables.php` | `app/Nucleo/Backend/Comandos/DropTables.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/CiudadController.php` | `app/Nucleo/Backend/Controladores/Configuracion/CiudadControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/DepartamentoController.php` | `app/Nucleo/Backend/Controladores/Configuracion/DepartamentoControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/DownloadController.php` | `app/Nucleo/Backend/Controladores/Configuracion/DownloadControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/EmployersController.php` | `app/Nucleo/Backend/Controladores/Configuracion/EmployersControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/MenuController.php` | `app/Nucleo/Backend/Controladores/Configuracion/MenuControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/ModelController.php` | `app/Nucleo/Backend/Controladores/Configuracion/ModelControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/PaisController.php` | `app/Nucleo/Backend/Controladores/Configuracion/PaisControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/ParametersController.php` | `app/Nucleo/Backend/Controladores/Configuracion/ParametersControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/ParametroGeneralController.php` | `app/Nucleo/Backend/Controladores/Configuracion/ParametroGeneralControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/PortalClienteController.php` | `app/Nucleo/Backend/Controladores/Configuracion/PortalClienteControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/SelectorController.php` | `app/Nucleo/Backend/Controladores/Configuracion/SelectorControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/TestController.php` | `app/Nucleo/Backend/Controladores/Configuracion/TestControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/UnidadMedidaController.php` | `app/Nucleo/Backend/Controladores/Configuracion/UnidadMedidaControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/UploadDataController.php` | `app/Nucleo/Backend/Controladores/Configuracion/UploadDataControlador.php` |
| `app/Modulos/Sistema/Configuracion/Controllers/ZonaController.php` | `app/Nucleo/Backend/Controladores/Configuracion/ZonaControlador.php` |
| `app/Modulos/Sistema/Configuracion/Models/Ciudad.php` | `app/Nucleo/Backend/Modelos/Ciudad.php` |
| `app/Modulos/Sistema/Configuracion/Models/ClientePortal.php` | `app/Nucleo/Backend/Modelos/ClientePortal.php` |
| `app/Modulos/Sistema/Configuracion/Models/Departamento.php` | `app/Nucleo/Backend/Modelos/Departamento.php` |
| `app/Modulos/Sistema/Configuracion/Models/Pais.php` | `app/Nucleo/Backend/Modelos/Pais.php` |
| `app/Modulos/Sistema/Configuracion/Models/UnidadMedida.php` | `app/Nucleo/Backend/Modelos/UnidadMedida.php` |
| `app/Modulos/Sistema/Configuracion/Models/Zona.php` | `app/Nucleo/Backend/Modelos/Zona.php` |
| `app/Modulos/Sistema/Configuracion/README.md` | `app/Nucleo/Documentacion/configuracion.md` |
| `app/Modulos/Sistema/Configuracion/rutas.php` | `app/Nucleo/Rutas/configuracion.php` |
| `resources/views/modulos/sistema/configuracion/carga-datos/index.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/carga-datos/index.blade.php` |
| `resources/views/modulos/sistema/configuracion/ciudades/create.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/ciudades/create.blade.php` |
| `resources/views/modulos/sistema/configuracion/ciudades/edit.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/ciudades/edit.blade.php` |
| `resources/views/modulos/sistema/configuracion/ciudades/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/ciudades/form-inputs.blade.php` |
| `resources/views/modulos/sistema/configuracion/ciudades/index.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/ciudades/index.blade.php` |
| `resources/views/modulos/sistema/configuracion/departamentos/create.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/departamentos/create.blade.php` |
| `resources/views/modulos/sistema/configuracion/departamentos/edit.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/departamentos/edit.blade.php` |
| `resources/views/modulos/sistema/configuracion/departamentos/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/departamentos/form-inputs.blade.php` |
| `resources/views/modulos/sistema/configuracion/departamentos/index.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/departamentos/index.blade.php` |
| `resources/views/modulos/sistema/configuracion/descargas/index.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/descargas/index.blade.php` |
| `resources/views/modulos/sistema/configuracion/membretes-empresas/index.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/membretes-empresas/index.blade.php` |
| `resources/views/modulos/sistema/configuracion/membretes-empresas/test_pdf.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/membretes-empresas/test_pdf.blade.php` |
| `resources/views/modulos/sistema/configuracion/menu/create.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/menu/create.blade.php` |
| `resources/views/modulos/sistema/configuracion/menu/edit.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/menu/edit.blade.php` |
| `resources/views/modulos/sistema/configuracion/menu/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/menu/form-inputs.blade.php` |
| `resources/views/modulos/sistema/configuracion/menu/index.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/menu/index.blade.php` |
| `resources/views/modulos/sistema/configuracion/menu/item.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/menu/item.blade.php` |
| `resources/views/modulos/sistema/configuracion/menu/menu-list.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/menu/menu-list.blade.php` |
| `resources/views/modulos/sistema/configuracion/menu/nestable.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/menu/nestable.blade.php` |
| `resources/views/modulos/sistema/configuracion/paises/create.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/paises/create.blade.php` |
| `resources/views/modulos/sistema/configuracion/paises/edit.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/paises/edit.blade.php` |
| `resources/views/modulos/sistema/configuracion/paises/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/paises/form-inputs.blade.php` |
| `resources/views/modulos/sistema/configuracion/paises/index.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/paises/index.blade.php` |
| `resources/views/modulos/sistema/configuracion/parametros-generales/create.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/parametros-generales/create.blade.php` |
| `resources/views/modulos/sistema/configuracion/parametros-generales/edit.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/parametros-generales/edit.blade.php` |
| `resources/views/modulos/sistema/configuracion/parametros-generales/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/parametros-generales/form-inputs.blade.php` |
| `resources/views/modulos/sistema/configuracion/parametros-generales/index.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/parametros-generales/index.blade.php` |
| `resources/views/modulos/sistema/configuracion/parametros/index.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/parametros/index.blade.php` |
| `resources/views/modulos/sistema/configuracion/portales/form.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/portales/form.blade.php` |
| `resources/views/modulos/sistema/configuracion/portales/index.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/portales/index.blade.php` |
| `resources/views/modulos/sistema/configuracion/selectores/edit.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/selectores/edit.blade.php` |
| `resources/views/modulos/sistema/configuracion/selectores/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/selectores/form-inputs.blade.php` |
| `resources/views/modulos/sistema/configuracion/selectores/index.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/selectores/index.blade.php` |
| `resources/views/modulos/sistema/configuracion/unidades-medida/create.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/unidades-medida/create.blade.php` |
| `resources/views/modulos/sistema/configuracion/unidades-medida/edit.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/unidades-medida/edit.blade.php` |
| `resources/views/modulos/sistema/configuracion/unidades-medida/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/unidades-medida/form-inputs.blade.php` |
| `resources/views/modulos/sistema/configuracion/unidades-medida/index.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/unidades-medida/index.blade.php` |
| `resources/views/modulos/sistema/configuracion/zonas/create.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/zonas/create.blade.php` |
| `resources/views/modulos/sistema/configuracion/zonas/edit.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/zonas/edit.blade.php` |
| `resources/views/modulos/sistema/configuracion/zonas/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/zonas/form-inputs.blade.php` |
| `resources/views/modulos/sistema/configuracion/zonas/index.blade.php` | `app/Nucleo/Frontend/Vistas/configuracion/zonas/index.blade.php` |
| `database/migrations/sistema-configuracion/2016_11_08_202012_create_paises_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2016_11_08_202012_create_paises_table.php` |
| `database/migrations/sistema-configuracion/2016_11_08_202013_create_departamentos_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2016_11_08_202013_create_departamentos_table.php` |
| `database/migrations/sistema-configuracion/2016_11_08_202113_create_ciudades_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2016_11_08_202113_create_ciudades_table.php` |
| `database/migrations/sistema-configuracion/2023_07_06_000001_alter_paises_iso_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2023_07_06_000001_alter_paises_iso_table.php` |
| `database/migrations/sistema-configuracion/2024_10_24_000003_create_unidades_medida_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2024_10_24_000003_create_unidades_medida_table.php` |
| `database/migrations/sistema-configuracion/2024_10_24_000006_create_zonas_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2024_10_24_000006_create_zonas_table.php` |
| `database/migrations/sistema-configuracion/2026_10_30_000001_create_clientes_portales_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2026_10_30_000001_create_clientes_portales_table.php` |

</details>

<details><summary><b>nucleo-navegacion</b> · 31 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Plataforma/Navegacion/Controllers/ConexionesController.php` | `app/Nucleo/Backend/Controladores/Navegacion/ConexionesControlador.php` |
| `app/Modulos/Plataforma/Navegacion/Controllers/EspacioController.php` | `app/Nucleo/Backend/Controladores/Navegacion/EspacioControlador.php` |
| `app/Modulos/Plataforma/Navegacion/Controllers/HomeController.php` | `app/Nucleo/Backend/Controladores/Navegacion/HomeControlador.php` |
| `app/Modulos/Plataforma/Navegacion/Controllers/MapaProcesosController.php` | `app/Nucleo/Backend/Controladores/Navegacion/MapaProcesosControlador.php` |
| `app/Modulos/Plataforma/Navegacion/Controllers/MenuNavegacionController.php` | `app/Nucleo/Backend/Controladores/Navegacion/MenuNavegacionControlador.php` |
| `app/Modulos/Plataforma/Navegacion/Controllers/PlantillaController.php` | `app/Nucleo/Backend/Controladores/Navegacion/PlantillaControlador.php` |
| `app/Modulos/Plataforma/Navegacion/Providers/NavegacionServiceProvider.php` | `app/Nucleo/Proveedor/NavegacionProveedor.php` |
| `app/Modulos/Plataforma/Navegacion/README.md` | `app/Nucleo/Documentacion/navegacion.md` |
| `app/Modulos/Plataforma/Navegacion/Services/AreaMenu.php` | `app/Nucleo/Backend/Servicios/Navegacion/AreaMenuServicio.php` |
| `app/Modulos/Plataforma/Navegacion/Services/Conexiones.php` | `app/Nucleo/Backend/Servicios/Navegacion/ConexionesServicio.php` |
| `app/Modulos/Plataforma/Navegacion/Services/Guia.php` | `app/Nucleo/Backend/Servicios/Navegacion/GuiaServicio.php` |
| `app/Modulos/Plataforma/Navegacion/Services/MenuNavegacion.php` | `app/Nucleo/Backend/Servicios/Navegacion/MenuNavegacionServicio.php` |
| `app/Modulos/Plataforma/Navegacion/rutas.php` | `app/Nucleo/Rutas/navegacion.php` |
| `resources/views/modulos/plataforma/navegacion/bienvenida/usuarios.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/bienvenida/usuarios.blade.php` |
| `resources/views/modulos/plataforma/navegacion/conexiones.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/conexiones.blade.php` |
| `resources/views/modulos/plataforma/navegacion/espacio.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/espacio.blade.php` |
| `resources/views/modulos/plataforma/navegacion/inicio.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/inicio.blade.php` |
| `resources/views/modulos/plataforma/navegacion/mapa-procesos.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/mapa-procesos.blade.php` |
| `resources/views/modulos/plataforma/navegacion/menu-editor-nodo.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/menu-editor-nodo.blade.php` |
| `resources/views/modulos/plataforma/navegacion/menu-editor.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/menu-editor.blade.php` |
| `resources/views/modulos/plataforma/navegacion/no-encontrada.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/no-encontrada.blade.php` |
| `resources/views/modulos/plataforma/navegacion/partials/alerts.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/partials/alerts.blade.php` |
| `resources/views/modulos/plataforma/navegacion/partials/chart.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/partials/chart.blade.php` |
| `resources/views/modulos/plataforma/navegacion/partials/gauge.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/partials/gauge.blade.php` |
| `resources/views/modulos/plataforma/navegacion/partials/kpi.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/partials/kpi.blade.php` |
| `resources/views/modulos/plataforma/navegacion/partials/mapa-proceso.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/partials/mapa-proceso.blade.php` |
| `resources/views/modulos/plataforma/navegacion/partials/options.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/partials/options.blade.php` |
| `resources/views/modulos/plataforma/navegacion/partials/periodo.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/partials/periodo.blade.php` |
| `resources/views/modulos/plataforma/navegacion/partials/recent.blade.php` | `app/Nucleo/Frontend/Vistas/navegacion/partials/recent.blade.php` |
| `resources/css/modulos/plataforma/conexiones.css` | `app/Nucleo/Frontend/Estilos/conexiones.css` |
| `resources/js/plataforma/ciudad3d.js` | `app/Nucleo/Frontend/Scripts/ciudad3d.js` |

</details>

<details><summary><b>nucleo-organizacion</b> · 42 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Sistema/Organizacion/Controllers/ClienteController.php` | `app/Nucleo/Backend/Controladores/Organizacion/ClienteControlador.php` |
| `app/Modulos/Sistema/Organizacion/Controllers/EmpleadorController.php` | `app/Nucleo/Backend/Controladores/Organizacion/EmpleadorControlador.php` |
| `app/Modulos/Sistema/Organizacion/Controllers/GerenciaController.php` | `app/Nucleo/Backend/Controladores/Organizacion/GerenciaControlador.php` |
| `app/Modulos/Sistema/Organizacion/Controllers/ProveedorController.php` | `app/Nucleo/Backend/Controladores/Organizacion/ProveedorControlador.php` |
| `app/Modulos/Sistema/Organizacion/Controllers/UnidadNegocioController.php` | `app/Nucleo/Backend/Controladores/Organizacion/UnidadNegocioControlador.php` |
| `app/Modulos/Sistema/Organizacion/Models/Cliente.php` | `app/Nucleo/Backend/Modelos/Cliente.php` |
| `app/Modulos/Sistema/Organizacion/Models/Empleador.php` | `app/Nucleo/Backend/Modelos/Empleador.php` |
| `app/Modulos/Sistema/Organizacion/Models/Gerencia.php` | `app/Nucleo/Backend/Modelos/Gerencia.php` |
| `app/Modulos/Sistema/Organizacion/Models/Proveedor.php` | `app/Nucleo/Backend/Modelos/Proveedor.php` |
| `app/Modulos/Sistema/Organizacion/Models/UnidadNegocio.php` | `app/Nucleo/Backend/Modelos/UnidadNegocio.php` |
| `app/Modulos/Sistema/Organizacion/README.md` | `app/Nucleo/Documentacion/organizacion.md` |
| `app/Modulos/Sistema/Organizacion/rutas.php` | `app/Nucleo/Rutas/organizacion.php` |
| `resources/views/modulos/sistema/organizacion/clientes/create.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/clientes/create.blade.php` |
| `resources/views/modulos/sistema/organizacion/clientes/edit.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/clientes/edit.blade.php` |
| `resources/views/modulos/sistema/organizacion/clientes/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/clientes/form-inputs.blade.php` |
| `resources/views/modulos/sistema/organizacion/clientes/index.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/clientes/index.blade.php` |
| `resources/views/modulos/sistema/organizacion/empleadores/create.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/empleadores/create.blade.php` |
| `resources/views/modulos/sistema/organizacion/empleadores/edit.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/empleadores/edit.blade.php` |
| `resources/views/modulos/sistema/organizacion/empleadores/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/empleadores/form-inputs.blade.php` |
| `resources/views/modulos/sistema/organizacion/empleadores/index.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/empleadores/index.blade.php` |
| `resources/views/modulos/sistema/organizacion/gerencias/create.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/gerencias/create.blade.php` |
| `resources/views/modulos/sistema/organizacion/gerencias/edit.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/gerencias/edit.blade.php` |
| `resources/views/modulos/sistema/organizacion/gerencias/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/gerencias/form-inputs.blade.php` |
| `resources/views/modulos/sistema/organizacion/gerencias/index.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/gerencias/index.blade.php` |
| `resources/views/modulos/sistema/organizacion/proveedores/create.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/proveedores/create.blade.php` |
| `resources/views/modulos/sistema/organizacion/proveedores/edit.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/proveedores/edit.blade.php` |
| `resources/views/modulos/sistema/organizacion/proveedores/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/proveedores/form-inputs.blade.php` |
| `resources/views/modulos/sistema/organizacion/proveedores/index.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/proveedores/index.blade.php` |
| `resources/views/modulos/sistema/organizacion/unidades-negocio/create.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/unidades-negocio/create.blade.php` |
| `resources/views/modulos/sistema/organizacion/unidades-negocio/edit.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/unidades-negocio/edit.blade.php` |
| `resources/views/modulos/sistema/organizacion/unidades-negocio/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/unidades-negocio/form-inputs.blade.php` |
| `resources/views/modulos/sistema/organizacion/unidades-negocio/index.blade.php` | `app/Nucleo/Frontend/Vistas/organizacion/unidades-negocio/index.blade.php` |
| `database/migrations/sistema-organizacion/2016_11_08_202214_create_empleadores_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2016_11_08_202214_create_empleadores_table.php` |
| `database/migrations/sistema-organizacion/2016_11_08_202412_create_gerencias_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2016_11_08_202412_create_gerencias_table.php` |
| `database/migrations/sistema-organizacion/2016_11_08_202415_create_empleadores_gerencias_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2016_11_08_202415_create_empleadores_gerencias_table.php` |
| `database/migrations/sistema-organizacion/2017_12_05_171013_create_usuarios_empleadores_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2017_12_05_171013_create_usuarios_empleadores_table.php` |
| `database/migrations/sistema-organizacion/2017_12_05_171014_create_usuarios_gerencias_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2017_12_05_171014_create_usuarios_gerencias_table.php` |
| `database/migrations/sistema-organizacion/2018_09_27_000002_add_fields_empleadores.php` | `app/Nucleo/BaseDeDatos/Migraciones/2018_09_27_000002_add_fields_empleadores.php` |
| `database/migrations/sistema-organizacion/2021_10_01_000073_add_fields_empleadoresws.php` | `app/Nucleo/BaseDeDatos/Migraciones/2021_10_01_000073_add_fields_empleadoresws.php` |
| `database/migrations/sistema-organizacion/2024_10_07_000001_create_proveedores_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2024_10_07_000001_create_proveedores_table.php` |
| `database/migrations/sistema-organizacion/2024_10_20_000001_create_unidades_negocios_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2024_10_20_000001_create_unidades_negocios_table.php` |
| `database/migrations/sistema-organizacion/2024_10_24_000002_create_clientes_table.php` | `app/Nucleo/BaseDeDatos/Migraciones/2024_10_24_000002_create_clientes_table.php` |

</details>

<details><summary><b>nucleo-reportes</b> · 48 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Analitica/Reportes/Controllers/ReportAdminController.php` | `app/Nucleo/Backend/Controladores/Reportes/ReportAdminControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/ReporteController.php` | `app/Nucleo/Backend/Controladores/Reportes/ReporteControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptAsistenciasJornadasCarguesController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptAsistenciasJornadasCarguesControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptAuditoriasController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptAuditoriasControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptCarguesController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptCarguesControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptDotacionesController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptDotacionesControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptFluvialController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptFluvialControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptFrecuenciaRutasController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptFrecuenciaRutasControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptGeograficosController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptGeograficosControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptNovedadesController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptNovedadesControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptProductividadAuxiliaresController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptProductividadAuxiliaresControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptRendimientosController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptRendimientosControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptTiemposCarguesController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptTiemposCarguesControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptTiemposOperativosController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptTiemposOperativosControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptTiemposServiciosController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptTiemposServiciosControlador.php` |
| `app/Modulos/Analitica/Reportes/Controllers/RptTramitesController.php` | `app/Nucleo/Backend/Controladores/Reportes/RptTramitesControlador.php` |
| `app/Modulos/Analitica/Reportes/Jobs/BuildDocumentExcel.php` | `app/Nucleo/Backend/Trabajos/BuildDocumentExcel.php` |
| `app/Modulos/Analitica/Reportes/Models/Report.php` | `app/Nucleo/Backend/Modelos/Report.php` |
| `app/Modulos/Analitica/Reportes/README.md` | `app/Nucleo/Documentacion/reportes.md` |
| `app/Modulos/Analitica/Reportes/rutas.php` | `app/Nucleo/Rutas/reportes.php` |
| `resources/views/modulos/analitica/reportes/admin/create.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/admin/create.blade.php` |
| `resources/views/modulos/analitica/reportes/admin/edit.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/admin/edit.blade.php` |
| `resources/views/modulos/analitica/reportes/admin/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/admin/form-inputs.blade.php` |
| `resources/views/modulos/analitica/reportes/admin/index.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/admin/index.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepAsistenciasJornadasCargues.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepAsistenciasJornadasCargues.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepBotones.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepBotones.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepDotacionesInventariosEntradas.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepDotacionesInventariosEntradas.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepDotacionesInventariosSalidas.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepDotacionesInventariosSalidas.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepFrecuenciaRutas.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepFrecuenciaRutas.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepLogsAuditorias.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepLogsAuditorias.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepNovedades.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepNovedades.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepProductividadAuxiliares.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepProductividadAuxiliares.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepTiemposCargues.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepTiemposCargues.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepTiemposServicios.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepTiemposServicios.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepavanceOrdenesServicio.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepavanceOrdenesServicio.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepavanceOrdenesServicioRecurso.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepavanceOrdenesServicioRecurso.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepdetailApuntamientos.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepdetailApuntamientos.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepdetailIndisponibilidadesFluviales.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepdetailIndisponibilidadesFluviales.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepdetailTiemposFluviales.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepdetailTiemposFluviales.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepdetailTramites.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepdetailTramites.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepdetalleCargue.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepdetalleCargue.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepgetDeptCiudades.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepgetDeptCiudades.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepindicadorEficiencia.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepindicadorEficiencia.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepindicadorEficienciaEmpleado.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepindicadorEficienciaEmpleado.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formRepsummaryTiemposFluviales.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formRepsummaryTiemposFluviales.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formReptanqueos.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formReptanqueos.blade.php` |
| `resources/views/modulos/analitica/reportes/forms/formReptiemposRutas.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/forms/formReptiemposRutas.blade.php` |
| `resources/views/modulos/analitica/reportes/index.blade.php` | `app/Nucleo/Frontend/Vistas/reportes/index.blade.php` |

</details>

<details><summary><b>nucleo-seguridad</b> · 22 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Sistema/Seguridad/Commands/CrearUsuario.php` | `app/Nucleo/Backend/Comandos/CrearUsuario.php` |
| `app/Modulos/Sistema/Seguridad/Commands/RevisarSeguridad.php` | `app/Nucleo/Backend/Comandos/RevisarSeguridad.php` |
| `app/Modulos/Sistema/Seguridad/Controllers/CspReporteController.php` | `app/Nucleo/Backend/Controladores/Seguridad/CspReporteControlador.php` |
| `app/Modulos/Sistema/Seguridad/Controllers/PermissionController.php` | `app/Nucleo/Backend/Controladores/Seguridad/PermissionControlador.php` |
| `app/Modulos/Sistema/Seguridad/Controllers/RoleController.php` | `app/Nucleo/Backend/Controladores/Seguridad/RoleControlador.php` |
| `app/Modulos/Sistema/Seguridad/Controllers/UserController.php` | `app/Nucleo/Backend/Controladores/Seguridad/UserControlador.php` |
| `app/Modulos/Sistema/Seguridad/README.md` | `app/Nucleo/Documentacion/seguridad.md` |
| `app/Modulos/Sistema/Seguridad/rutas.php` | `app/Nucleo/Rutas/seguridad.php` |
| `resources/views/modulos/sistema/seguridad/permisos/create.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/permisos/create.blade.php` |
| `resources/views/modulos/sistema/seguridad/permisos/edit.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/permisos/edit.blade.php` |
| `resources/views/modulos/sistema/seguridad/permisos/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/permisos/form-inputs.blade.php` |
| `resources/views/modulos/sistema/seguridad/permisos/index.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/permisos/index.blade.php` |
| `resources/views/modulos/sistema/seguridad/roles/_permisos.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/roles/_permisos.blade.php` |
| `resources/views/modulos/sistema/seguridad/roles/create.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/roles/create.blade.php` |
| `resources/views/modulos/sistema/seguridad/roles/edit.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/roles/edit.blade.php` |
| `resources/views/modulos/sistema/seguridad/roles/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/roles/form-inputs.blade.php` |
| `resources/views/modulos/sistema/seguridad/roles/index.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/roles/index.blade.php` |
| `resources/views/modulos/sistema/seguridad/usuarios/create.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/usuarios/create.blade.php` |
| `resources/views/modulos/sistema/seguridad/usuarios/edit.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/usuarios/edit.blade.php` |
| `resources/views/modulos/sistema/seguridad/usuarios/form-inputs.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/usuarios/form-inputs.blade.php` |
| `resources/views/modulos/sistema/seguridad/usuarios/index.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/usuarios/index.blade.php` |
| `resources/views/modulos/sistema/seguridad/usuarios/show.blade.php` | `app/Nucleo/Frontend/Vistas/seguridad/usuarios/show.blade.php` |

</details>

<details><summary><b>personal</b> · 74 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/GestionHumana/Personal/Controllers/CargoController.php` | `app/Modulos/Personal/Backend/Controladores/CargoControlador.php` |
| `app/Modulos/GestionHumana/Personal/Controllers/DocumentoController.php` | `app/Modulos/Personal/Backend/Controladores/DocumentoControlador.php` |
| `app/Modulos/GestionHumana/Personal/Controllers/GrupoController.php` | `app/Modulos/Personal/Backend/Controladores/GrupoControlador.php` |
| `app/Modulos/GestionHumana/Personal/Controllers/PeriodoController.php` | `app/Modulos/Personal/Backend/Controladores/PeriodoControlador.php` |
| `app/Modulos/GestionHumana/Personal/Controllers/PeriodoNominaController.php` | `app/Modulos/Personal/Backend/Controladores/PeriodoNominaControlador.php` |
| `app/Modulos/GestionHumana/Personal/Controllers/TarifaTerceroController.php` | `app/Modulos/Personal/Backend/Controladores/TarifaTerceroControlador.php` |
| `app/Modulos/GestionHumana/Personal/Controllers/TerceroController.php` | `app/Modulos/Personal/Backend/Controladores/TerceroControlador.php` |
| `app/Modulos/GestionHumana/Personal/Controllers/TurnoController.php` | `app/Modulos/Personal/Backend/Controladores/TurnoControlador.php` |
| `app/Modulos/GestionHumana/Personal/Models/AsistenciaEmpleado.php` | `app/Modulos/Personal/Backend/Modelos/AsistenciaEmpleado.php` |
| `app/Modulos/GestionHumana/Personal/Models/Cargo.php` | `app/Modulos/Personal/Backend/Modelos/Cargo.php` |
| `app/Modulos/GestionHumana/Personal/Models/Documento.php` | `app/Modulos/Personal/Backend/Modelos/Documento.php` |
| `app/Modulos/GestionHumana/Personal/Models/Grupo.php` | `app/Modulos/Personal/Backend/Modelos/Grupo.php` |
| `app/Modulos/GestionHumana/Personal/Models/Periodo.php` | `app/Modulos/Personal/Backend/Modelos/Periodo.php` |
| `app/Modulos/GestionHumana/Personal/Models/PeriodoNomina.php` | `app/Modulos/Personal/Backend/Modelos/PeriodoNomina.php` |
| `app/Modulos/GestionHumana/Personal/Models/TarifaTercero.php` | `app/Modulos/Personal/Backend/Modelos/TarifaTercero.php` |
| `app/Modulos/GestionHumana/Personal/Models/TarifaTerceroCliente.php` | `app/Modulos/Personal/Backend/Modelos/TarifaTerceroCliente.php` |
| `app/Modulos/GestionHumana/Personal/Models/TarifaTerceroGrupo.php` | `app/Modulos/Personal/Backend/Modelos/TarifaTerceroGrupo.php` |
| `app/Modulos/GestionHumana/Personal/Models/Tercero.php` | `app/Modulos/Personal/Backend/Modelos/Tercero.php` |
| `app/Modulos/GestionHumana/Personal/Models/Turno.php` | `app/Modulos/Personal/Backend/Modelos/Turno.php` |
| `app/Modulos/GestionHumana/Personal/Observers/TerceroObserver.php` | `app/Modulos/Personal/Backend/Eventos/Observadores/TerceroObserver.php` |
| `app/Modulos/GestionHumana/Personal/README.md` | `app/Modulos/Personal/LEEME.md` |
| `app/Modulos/GestionHumana/Personal/rutas.php` | `app/Modulos/Personal/Rutas/web.php` |
| `resources/views/modulos/gestion-humana/personal/cargos/create.blade.php` | `app/Modulos/Personal/Frontend/Vistas/cargos/create.blade.php` |
| `resources/views/modulos/gestion-humana/personal/cargos/edit.blade.php` | `app/Modulos/Personal/Frontend/Vistas/cargos/edit.blade.php` |
| `resources/views/modulos/gestion-humana/personal/cargos/form-inputs.blade.php` | `app/Modulos/Personal/Frontend/Vistas/cargos/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/personal/cargos/index.blade.php` | `app/Modulos/Personal/Frontend/Vistas/cargos/index.blade.php` |
| `resources/views/modulos/gestion-humana/personal/documentos/create.blade.php` | `app/Modulos/Personal/Frontend/Vistas/documentos/create.blade.php` |
| `resources/views/modulos/gestion-humana/personal/documentos/edit.blade.php` | `app/Modulos/Personal/Frontend/Vistas/documentos/edit.blade.php` |
| `resources/views/modulos/gestion-humana/personal/documentos/form-inputs.blade.php` | `app/Modulos/Personal/Frontend/Vistas/documentos/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/personal/documentos/index.blade.php` | `app/Modulos/Personal/Frontend/Vistas/documentos/index.blade.php` |
| `resources/views/modulos/gestion-humana/personal/grupos/create.blade.php` | `app/Modulos/Personal/Frontend/Vistas/grupos/create.blade.php` |
| `resources/views/modulos/gestion-humana/personal/grupos/edit.blade.php` | `app/Modulos/Personal/Frontend/Vistas/grupos/edit.blade.php` |
| `resources/views/modulos/gestion-humana/personal/grupos/form-inputs.blade.php` | `app/Modulos/Personal/Frontend/Vistas/grupos/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/personal/grupos/index.blade.php` | `app/Modulos/Personal/Frontend/Vistas/grupos/index.blade.php` |
| `resources/views/modulos/gestion-humana/personal/periodos-nomina/create.blade.php` | `app/Modulos/Personal/Frontend/Vistas/periodos-nomina/create.blade.php` |
| `resources/views/modulos/gestion-humana/personal/periodos-nomina/edit.blade.php` | `app/Modulos/Personal/Frontend/Vistas/periodos-nomina/edit.blade.php` |
| `resources/views/modulos/gestion-humana/personal/periodos-nomina/form-inputs.blade.php` | `app/Modulos/Personal/Frontend/Vistas/periodos-nomina/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/personal/periodos-nomina/index.blade.php` | `app/Modulos/Personal/Frontend/Vistas/periodos-nomina/index.blade.php` |
| `resources/views/modulos/gestion-humana/personal/periodos/create.blade.php` | `app/Modulos/Personal/Frontend/Vistas/periodos/create.blade.php` |
| `resources/views/modulos/gestion-humana/personal/periodos/edit.blade.php` | `app/Modulos/Personal/Frontend/Vistas/periodos/edit.blade.php` |
| `resources/views/modulos/gestion-humana/personal/periodos/form-inputs.blade.php` | `app/Modulos/Personal/Frontend/Vistas/periodos/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/personal/periodos/index.blade.php` | `app/Modulos/Personal/Frontend/Vistas/periodos/index.blade.php` |
| `resources/views/modulos/gestion-humana/personal/tarifas-terceros/create.blade.php` | `app/Modulos/Personal/Frontend/Vistas/tarifas-terceros/create.blade.php` |
| `resources/views/modulos/gestion-humana/personal/tarifas-terceros/edit.blade.php` | `app/Modulos/Personal/Frontend/Vistas/tarifas-terceros/edit.blade.php` |
| `resources/views/modulos/gestion-humana/personal/tarifas-terceros/form-inputs.blade.php` | `app/Modulos/Personal/Frontend/Vistas/tarifas-terceros/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/personal/tarifas-terceros/index.blade.php` | `app/Modulos/Personal/Frontend/Vistas/tarifas-terceros/index.blade.php` |
| `resources/views/modulos/gestion-humana/personal/tarifas-terceros/panel-tarifas.blade.php` | `app/Modulos/Personal/Frontend/Vistas/tarifas-terceros/panel-tarifas.blade.php` |
| `resources/views/modulos/gestion-humana/personal/tarifas-terceros/panel-tarifasclientes.blade.php` | `app/Modulos/Personal/Frontend/Vistas/tarifas-terceros/panel-tarifasclientes.blade.php` |
| `resources/views/modulos/gestion-humana/personal/tarifas-terceros/show.blade.php` | `app/Modulos/Personal/Frontend/Vistas/tarifas-terceros/show.blade.php` |
| `resources/views/modulos/gestion-humana/personal/terceros/create.blade.php` | `app/Modulos/Personal/Frontend/Vistas/terceros/create.blade.php` |
| `resources/views/modulos/gestion-humana/personal/terceros/edit.blade.php` | `app/Modulos/Personal/Frontend/Vistas/terceros/edit.blade.php` |
| `resources/views/modulos/gestion-humana/personal/terceros/form-inputs.blade.php` | `app/Modulos/Personal/Frontend/Vistas/terceros/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/personal/terceros/index.blade.php` | `app/Modulos/Personal/Frontend/Vistas/terceros/index.blade.php` |
| `resources/views/modulos/gestion-humana/personal/turnos/create.blade.php` | `app/Modulos/Personal/Frontend/Vistas/turnos/create.blade.php` |
| `resources/views/modulos/gestion-humana/personal/turnos/edit.blade.php` | `app/Modulos/Personal/Frontend/Vistas/turnos/edit.blade.php` |
| `resources/views/modulos/gestion-humana/personal/turnos/form-inputs.blade.php` | `app/Modulos/Personal/Frontend/Vistas/turnos/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/personal/turnos/index.blade.php` | `app/Modulos/Personal/Frontend/Vistas/turnos/index.blade.php` |
| `database/migrations/gestion-humana-personal/2016_11_08_202215_create_turnos_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2016_11_08_202215_create_turnos_table.php` |
| `database/migrations/gestion-humana-personal/2016_11_08_202216_create_grupos_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2016_11_08_202216_create_grupos_table.php` |
| `database/migrations/gestion-humana-personal/2016_11_08_202413_create_centrocostos_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2016_11_08_202413_create_centrocostos_table.php` |
| `database/migrations/gestion-humana-personal/2016_11_08_202414_create_gerencias_centrocostos_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2016_11_08_202414_create_gerencias_centrocostos_table.php` |
| `database/migrations/gestion-humana-personal/2016_11_08_202416_create_empleadores_turnos_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2016_11_08_202416_create_empleadores_turnos_table.php` |
| `database/migrations/gestion-humana-personal/2016_11_08_202417_create_empleadores_grupos_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2016_11_08_202417_create_empleadores_grupos_table.php` |
| `database/migrations/gestion-humana-personal/2017_09_05_154020_create_periodos_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2017_09_05_154020_create_periodos_table.php` |
| `database/migrations/gestion-humana-personal/2017_09_05_154022_create_periodos_nominas_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2017_09_05_154022_create_periodos_nominas_table.php` |
| `database/migrations/gestion-humana-personal/2021_03_09_000068_add_fields_grupos.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2021_03_09_000068_add_fields_grupos.php` |
| `database/migrations/gestion-humana-personal/2023_08_07_000001_alter_grupos_table_add_color.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2023_08_07_000001_alter_grupos_table_add_color.php` |
| `database/migrations/gestion-humana-personal/2023_09_07_000001_alter_periodos_nomina_enabled.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2023_09_07_000001_alter_periodos_nomina_enabled.php` |
| `database/migrations/gestion-humana-personal/2024_09_02_000001_create_terceros_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2024_09_02_000001_create_terceros_table.php` |
| `database/migrations/gestion-humana-personal/2024_10_13_000005_create_documentos_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2024_10_13_000005_create_documentos_table.php` |
| `database/migrations/gestion-humana-personal/2024_10_15_000001_alter_turnos_color_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2024_10_15_000001_alter_turnos_color_table.php` |
| `database/migrations/gestion-humana-personal/2024_10_24_000004_create_cargos_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2024_10_24_000004_create_cargos_table.php` |
| `database/migrations/gestion-humana-personal/2024_10_24_000011_alter_terceros_add_cargo_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2024_10_24_000011_alter_terceros_add_cargo_table.php` |
| `database/migrations/gestion-humana-personal/2025_02_16_000001_create_tarifas_terceros_table.php` | `app/Modulos/Personal/BaseDeDatos/Migraciones/2025_02_16_000001_create_tarifas_terceros_table.php` |

</details>

<details><summary><b>plataforma-ti</b> · 4 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Tecnologia/PlataformaTi/Controllers/PlataformaTiController.php` | `app/Modulos/PlataformaTi/Backend/Controladores/PlataformaTiControlador.php` |
| `app/Modulos/Tecnologia/PlataformaTi/README.md` | `app/Modulos/PlataformaTi/LEEME.md` |
| `app/Modulos/Tecnologia/PlataformaTi/rutas.php` | `app/Modulos/PlataformaTi/Rutas/web.php` |
| `resources/views/modulos/tecnologia/plataforma-ti/show.blade.php` | `app/Modulos/PlataformaTi/Frontend/Vistas/show.blade.php` |

</details>

<details><summary><b>portal</b> · 15 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Clientes/Portal/Controllers/ClientesController.php` | `app/Modulos/Portal/Backend/Controladores/ClientesControlador.php` |
| `app/Modulos/Clientes/Portal/Controllers/PortalModulosController.php` | `app/Modulos/Portal/Backend/Controladores/PortalModulosControlador.php` |
| `app/Modulos/Clientes/Portal/Models/ClienteToken.php` | `app/Modulos/Portal/Backend/Modelos/ClienteToken.php` |
| `app/Modulos/Clientes/Portal/README.md` | `app/Modulos/Portal/LEEME.md` |
| `app/Modulos/Clientes/Portal/Services/PortalModulos.php` | `app/Modulos/Portal/Backend/Servicios/PortalModulosServicio.php` |
| `app/Modulos/Clientes/Portal/Services/Portales.php` | `app/Modulos/Portal/Backend/Servicios/PortalesServicio.php` |
| `app/Modulos/Clientes/Portal/rutas.php` | `app/Modulos/Portal/Rutas/web.php` |
| `resources/views/modulos/clientes/portal/_cabecera.blade.php` | `app/Modulos/Portal/Frontend/Vistas/_cabecera.blade.php` |
| `resources/views/modulos/clientes/portal/_estilos.blade.php` | `app/Modulos/Portal/Frontend/Vistas/_estilos.blade.php` |
| `resources/views/modulos/clientes/portal/app.blade.php` | `app/Modulos/Portal/Frontend/Vistas/app.blade.php` |
| `resources/views/modulos/clientes/portal/modulo.blade.php` | `app/Modulos/Portal/Frontend/Vistas/modulo.blade.php` |
| `resources/views/modulos/clientes/portal/modulos/contratos.blade.php` | `app/Modulos/Portal/Frontend/Vistas/modulos/contratos.blade.php` |
| `resources/views/modulos/clientes/portal/modulos/prefacturas.blade.php` | `app/Modulos/Portal/Frontend/Vistas/modulos/prefacturas.blade.php` |
| `resources/views/modulos/clientes/portal/modulos/tarifas.blade.php` | `app/Modulos/Portal/Frontend/Vistas/modulos/tarifas.blade.php` |
| `resources/views/modulos/clientes/portal/show.blade.php` | `app/Modulos/Portal/Frontend/Vistas/show.blade.php` |

</details>

<details><summary><b>tableros</b> · 9 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Analitica/Tableros/Controllers/DashboardController.php` | `app/Modulos/Tableros/Backend/Controladores/DashboardControlador.php` |
| `app/Modulos/Analitica/Tableros/README.md` | `app/Modulos/Tableros/LEEME.md` |
| `resources/views/modulos/analitica/tableros/dashboard.blade.php` | `app/Modulos/Tableros/Frontend/Vistas/dashboard.blade.php` |
| `resources/views/modulos/analitica/tableros/tiemposservicios.blade.php` | `app/Modulos/Tableros/Frontend/Vistas/tiemposservicios.blade.php` |
| `resources/views/modulos/analitica/tableros/transporte-secundario.blade.php` | `app/Modulos/Tableros/Frontend/Vistas/transporte-secundario.blade.php` |
| `resources/js/modulos/analitica/dashboard-modern.js` | `app/Modulos/Tableros/Frontend/Scripts/dashboard-modern.js` |
| `resources/js/modulos/analitica/tableros-tiempos.js` | `app/Modulos/Tableros/Frontend/Scripts/tableros-tiempos.js` |
| `resources/css/modulos/analitica/dashboard-modern.css` | `app/Modulos/Tableros/Frontend/Estilos/dashboard-modern.css` |
| `resources/css/modulos/analitica/monitor-tiempos.css` | `app/Modulos/Tableros/Frontend/Estilos/monitor-tiempos.css` |

</details>

<details><summary><b>tesoreria</b> · 60 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Financiera/Tesoreria/Commands/CrearReportesHojas.php` | `app/Modulos/Tesoreria/Backend/Comandos/CrearReportesHojas.php` |
| `app/Modulos/Financiera/Tesoreria/Commands/VerificarTablero.php` | `app/Modulos/Tesoreria/Backend/Comandos/VerificarTablero.php` |
| `app/Modulos/Financiera/Tesoreria/Controllers/CargasController.php` | `app/Modulos/Tesoreria/Backend/Controladores/CargasControlador.php` |
| `app/Modulos/Financiera/Tesoreria/Controllers/CuentasController.php` | `app/Modulos/Tesoreria/Backend/Controladores/CuentasControlador.php` |
| `app/Modulos/Financiera/Tesoreria/Controllers/ReportesController.php` | `app/Modulos/Tesoreria/Backend/Controladores/ReportesControlador.php` |
| `app/Modulos/Financiera/Tesoreria/Controllers/ReportesDatosController.php` | `app/Modulos/Tesoreria/Backend/Controladores/ReportesDatosControlador.php` |
| `app/Modulos/Financiera/Tesoreria/Controllers/ResultadosController.php` | `app/Modulos/Tesoreria/Backend/Controladores/ResultadosControlador.php` |
| `app/Modulos/Financiera/Tesoreria/Controllers/TableroController.php` | `app/Modulos/Tesoreria/Backend/Controladores/TableroControlador.php` |
| `app/Modulos/Financiera/Tesoreria/Jobs/ProcesarCarga.php` | `app/Modulos/Tesoreria/Backend/Trabajos/ProcesarCarga.php` |
| `app/Modulos/Financiera/Tesoreria/Models/Ajuste.php` | `app/Modulos/Tesoreria/Backend/Modelos/Ajuste.php` |
| `app/Modulos/Financiera/Tesoreria/Models/Carga.php` | `app/Modulos/Tesoreria/Backend/Modelos/Carga.php` |
| `app/Modulos/Financiera/Tesoreria/Models/Cuenta.php` | `app/Modulos/Tesoreria/Backend/Modelos/Cuenta.php` |
| `app/Modulos/Financiera/Tesoreria/Models/Fuente.php` | `app/Modulos/Tesoreria/Backend/Modelos/Fuente.php` |
| `app/Modulos/Financiera/Tesoreria/Models/Movimiento.php` | `app/Modulos/Tesoreria/Backend/Modelos/Movimiento.php` |
| `app/Modulos/Financiera/Tesoreria/Models/Reporte.php` | `app/Modulos/Tesoreria/Backend/Modelos/Reporte.php` |
| `app/Modulos/Financiera/Tesoreria/README.md` | `app/Modulos/Tesoreria/LEEME.md` |
| `app/Modulos/Financiera/Tesoreria/Services/AjustesTablero.php` | `app/Modulos/Tesoreria/Backend/Servicios/AjustesTableroServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Services/Cargas.php` | `app/Modulos/Tesoreria/Backend/Servicios/CargasServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Services/ConstructorConsulta.php` | `app/Modulos/Tesoreria/Backend/Servicios/ConstructorConsultaServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Services/ConstructorFormula.php` | `app/Modulos/Tesoreria/Backend/Servicios/ConstructorFormulaServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Services/ConstructorPivot.php` | `app/Modulos/Tesoreria/Backend/Servicios/ConstructorPivotServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Services/ExportarTablero.php` | `app/Modulos/Tesoreria/Backend/Servicios/ExportarTableroServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Services/Importador.php` | `app/Modulos/Tesoreria/Backend/Servicios/ImportadorServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Services/Movimientos.php` | `app/Modulos/Tesoreria/Backend/Servicios/MovimientosServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Services/PlantillaEjemplo.php` | `app/Modulos/Tesoreria/Backend/Servicios/PlantillaEjemploServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Services/ReportesExportar.php` | `app/Modulos/Tesoreria/Backend/Servicios/ReportesExportarServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Services/ReportesHojas.php` | `app/Modulos/Tesoreria/Backend/Servicios/ReportesHojasServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Services/ReportesPlantillas.php` | `app/Modulos/Tesoreria/Backend/Servicios/ReportesPlantillasServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Services/ResultadosCompania.php` | `app/Modulos/Tesoreria/Backend/Servicios/ResultadosCompaniaServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Services/Tablero.php` | `app/Modulos/Tesoreria/Backend/Servicios/TableroServicio.php` |
| `app/Modulos/Financiera/Tesoreria/Support/AuxiliarSap.php` | `app/Modulos/Tesoreria/Backend/Servicios/Apoyo/AuxiliarSap.php` |
| `app/Modulos/Financiera/Tesoreria/Support/LectorArchivo.php` | `app/Modulos/Tesoreria/Backend/Servicios/Apoyo/LectorArchivo.php` |
| `app/Modulos/Financiera/Tesoreria/rutas-reportes.php` | `app/Modulos/Tesoreria/Rutas/rutas-reportes.php` |
| `app/Modulos/Financiera/Tesoreria/rutas.php` | `app/Modulos/Tesoreria/Rutas/web.php` |
| `resources/views/modulos/financiera/tesoreria/cargas/index.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/cargas/index.blade.php` |
| `resources/views/modulos/financiera/tesoreria/cargas/mensajes.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/cargas/mensajes.blade.php` |
| `resources/views/modulos/financiera/tesoreria/cargas/show.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/cargas/show.blade.php` |
| `resources/views/modulos/financiera/tesoreria/cuentas/index.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/cuentas/index.blade.php` |
| `resources/views/modulos/financiera/tesoreria/pdf/tablero.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/pdf/tablero.blade.php` |
| `resources/views/modulos/financiera/tesoreria/reportes/editor.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/reportes/editor.blade.php` |
| `resources/views/modulos/financiera/tesoreria/reportes/index.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/reportes/index.blade.php` |
| `resources/views/modulos/financiera/tesoreria/reportes/partials/fijados.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/reportes/partials/fijados.blade.php` |
| `resources/views/modulos/financiera/tesoreria/reportes/partials/recursos.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/reportes/partials/recursos.blade.php` |
| `resources/views/modulos/financiera/tesoreria/reportes/partials/tarjeta.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/reportes/partials/tarjeta.blade.php` |
| `resources/views/modulos/financiera/tesoreria/reportes/pdf.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/reportes/pdf.blade.php` |
| `resources/views/modulos/financiera/tesoreria/reportes/ver.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/reportes/ver.blade.php` |
| `resources/views/modulos/financiera/tesoreria/resultados/index.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/resultados/index.blade.php` |
| `resources/views/modulos/financiera/tesoreria/tablero/ajustes.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/tablero/ajustes.blade.php` |
| `resources/views/modulos/financiera/tesoreria/tablero/index.blade.php` | `app/Modulos/Tesoreria/Frontend/Vistas/tablero/index.blade.php` |
| `resources/js/modulos/financiera/reportes.js` | `app/Modulos/Tesoreria/Frontend/Scripts/reportes.js` |
| `resources/js/modulos/financiera/reportes-editor.js` | `app/Modulos/Tesoreria/Frontend/Scripts/reportes-editor.js` |
| `resources/js/modulos/financiera/reportes-visor.js` | `app/Modulos/Tesoreria/Frontend/Scripts/reportes-visor.js` |
| `resources/js/modulos/financiera/resultados.js` | `app/Modulos/Tesoreria/Frontend/Scripts/resultados.js` |
| `resources/js/modulos/financiera/tablero.js` | `app/Modulos/Tesoreria/Frontend/Scripts/tablero.js` |
| `resources/css/modulos/financiera/reportes.css` | `app/Modulos/Tesoreria/Frontend/Estilos/reportes.css` |
| `resources/css/modulos/financiera/tesoreria.css` | `app/Modulos/Tesoreria/Frontend/Estilos/tesoreria.css` |
| `database/migrations/financiera-tesoreria/2026_10_31_100001_create_fin_tesoreria_tables.php` | `app/Modulos/Tesoreria/BaseDeDatos/Migraciones/2026_10_31_100001_create_fin_tesoreria_tables.php` |
| `database/migrations/financiera-reportes/2026_10_31_200001_create_fin_reportes_table.php` | `app/Modulos/Tesoreria/BaseDeDatos/Migraciones/2026_10_31_200001_create_fin_reportes_table.php` |
| `tests/Feature/Tesoreria/TableroTest.php` | `app/Modulos/Tesoreria/Pruebas/TableroTest.php` |
| `tests/Feature/FinReportesFormulaTest.php` | `app/Modulos/Tesoreria/Pruebas/FinReportesFormulaTest.php` |

</details>

<details><summary><b>tic</b> · 27 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Tecnologia/Tic/Controllers/ConocimientoController.php` | `app/Modulos/Tic/Backend/Controladores/ConocimientoControlador.php` |
| `app/Modulos/Tecnologia/Tic/Controllers/MesaController.php` | `app/Modulos/Tic/Backend/Controladores/MesaControlador.php` |
| `app/Modulos/Tecnologia/Tic/Controllers/ProyectosController.php` | `app/Modulos/Tic/Backend/Controladores/ProyectosControlador.php` |
| `app/Modulos/Tecnologia/Tic/Controllers/SolicitudesController.php` | `app/Modulos/Tic/Backend/Controladores/SolicitudesControlador.php` |
| `app/Modulos/Tecnologia/Tic/Models/Articulo.php` | `app/Modulos/Tic/Backend/Modelos/Articulo.php` |
| `app/Modulos/Tecnologia/Tic/Models/Categoria.php` | `app/Modulos/Tic/Backend/Modelos/Categoria.php` |
| `app/Modulos/Tecnologia/Tic/Models/Nota.php` | `app/Modulos/Tic/Backend/Modelos/Nota.php` |
| `app/Modulos/Tecnologia/Tic/Models/Proyecto.php` | `app/Modulos/Tic/Backend/Modelos/Proyecto.php` |
| `app/Modulos/Tecnologia/Tic/Models/Solicitud.php` | `app/Modulos/Tic/Backend/Modelos/Solicitud.php` |
| `app/Modulos/Tecnologia/Tic/Models/Tarea.php` | `app/Modulos/Tic/Backend/Modelos/Tarea.php` |
| `app/Modulos/Tecnologia/Tic/README.md` | `app/Modulos/Tic/LEEME.md` |
| `app/Modulos/Tecnologia/Tic/Services/MesaServicios.php` | `app/Modulos/Tic/Backend/Servicios/MesaServiciosServicio.php` |
| `app/Modulos/Tecnologia/Tic/rutas.php` | `app/Modulos/Tic/Rutas/web.php` |
| `resources/views/modulos/tecnologia/tic/categorias.blade.php` | `app/Modulos/Tic/Frontend/Vistas/categorias.blade.php` |
| `resources/views/modulos/tecnologia/tic/conocimiento/form.blade.php` | `app/Modulos/Tic/Frontend/Vistas/conocimiento/form.blade.php` |
| `resources/views/modulos/tecnologia/tic/conocimiento/index.blade.php` | `app/Modulos/Tic/Frontend/Vistas/conocimiento/index.blade.php` |
| `resources/views/modulos/tecnologia/tic/conocimiento/show.blade.php` | `app/Modulos/Tic/Frontend/Vistas/conocimiento/show.blade.php` |
| `resources/views/modulos/tecnologia/tic/mesa.blade.php` | `app/Modulos/Tic/Frontend/Vistas/mesa.blade.php` |
| `resources/views/modulos/tecnologia/tic/partials-estado.blade.php` | `app/Modulos/Tic/Frontend/Vistas/partials-estado.blade.php` |
| `resources/views/modulos/tecnologia/tic/proyectos/form.blade.php` | `app/Modulos/Tic/Frontend/Vistas/proyectos/form.blade.php` |
| `resources/views/modulos/tecnologia/tic/proyectos/index.blade.php` | `app/Modulos/Tic/Frontend/Vistas/proyectos/index.blade.php` |
| `resources/views/modulos/tecnologia/tic/proyectos/show.blade.php` | `app/Modulos/Tic/Frontend/Vistas/proyectos/show.blade.php` |
| `resources/views/modulos/tecnologia/tic/solicitudes/create.blade.php` | `app/Modulos/Tic/Frontend/Vistas/solicitudes/create.blade.php` |
| `resources/views/modulos/tecnologia/tic/solicitudes/index.blade.php` | `app/Modulos/Tic/Frontend/Vistas/solicitudes/index.blade.php` |
| `resources/views/modulos/tecnologia/tic/solicitudes/show.blade.php` | `app/Modulos/Tic/Frontend/Vistas/solicitudes/show.blade.php` |
| `database/migrations/tecnologia/2026_10_28_100001_create_tecnologia_tables.php` | `app/Modulos/Tic/BaseDeDatos/Migraciones/2026_10_28_100001_create_tecnologia_tables.php` |
| `database/migrations/tecnologia/2026_10_28_400001_fusion_version_paralela.php` | `app/Modulos/Tic/BaseDeDatos/Migraciones/2026_10_28_400001_fusion_version_paralela.php` |

</details>

<details><summary><b>tramites</b> · 57 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/GestionHumana/Tramites/Controllers/TramiteAutorizadorController.php` | `app/Modulos/Tramites/Backend/Controladores/TramiteAutorizadorControlador.php` |
| `app/Modulos/GestionHumana/Tramites/Controllers/TramiteCampoController.php` | `app/Modulos/Tramites/Backend/Controladores/TramiteCampoControlador.php` |
| `app/Modulos/GestionHumana/Tramites/Controllers/TramiteController.php` | `app/Modulos/Tramites/Backend/Controladores/TramiteControlador.php` |
| `app/Modulos/GestionHumana/Tramites/Controllers/TramiteDatoController.php` | `app/Modulos/Tramites/Backend/Controladores/TramiteDatoControlador.php` |
| `app/Modulos/GestionHumana/Tramites/Controllers/TramiteFaseController.php` | `app/Modulos/Tramites/Backend/Controladores/TramiteFaseControlador.php` |
| `app/Modulos/GestionHumana/Tramites/Controllers/TramiteRadicadoController.php` | `app/Modulos/Tramites/Backend/Controladores/TramiteRadicadoControlador.php` |
| `app/Modulos/GestionHumana/Tramites/Events/TramiteRadicadoFinish.php` | `app/Modulos/Tramites/Backend/Eventos/TramiteRadicadoFinish.php` |
| `app/Modulos/GestionHumana/Tramites/Listeners/TramiteRadicadoFinishSendEmail.php` | `app/Modulos/Tramites/Backend/Eventos/Escuchas/TramiteRadicadoFinishSendEmail.php` |
| `app/Modulos/GestionHumana/Tramites/Mail/TramiteRadicadoFinishedMail.php` | `app/Modulos/Tramites/Backend/Correos/TramiteRadicadoFinishedMail.php` |
| `app/Modulos/GestionHumana/Tramites/Models/Tramite.php` | `app/Modulos/Tramites/Backend/Modelos/Tramite.php` |
| `app/Modulos/GestionHumana/Tramites/Models/TramiteAutorizador.php` | `app/Modulos/Tramites/Backend/Modelos/TramiteAutorizador.php` |
| `app/Modulos/GestionHumana/Tramites/Models/TramiteCampo.php` | `app/Modulos/Tramites/Backend/Modelos/TramiteCampo.php` |
| `app/Modulos/GestionHumana/Tramites/Models/TramiteDato.php` | `app/Modulos/Tramites/Backend/Modelos/TramiteDato.php` |
| `app/Modulos/GestionHumana/Tramites/Models/TramiteFase.php` | `app/Modulos/Tramites/Backend/Modelos/TramiteFase.php` |
| `app/Modulos/GestionHumana/Tramites/Models/TramiteRadicado.php` | `app/Modulos/Tramites/Backend/Modelos/TramiteRadicado.php` |
| `app/Modulos/GestionHumana/Tramites/Models/TramiteRadicadoHistoricoFase.php` | `app/Modulos/Tramites/Backend/Modelos/TramiteRadicadoHistoricoFase.php` |
| `app/Modulos/GestionHumana/Tramites/README.md` | `app/Modulos/Tramites/LEEME.md` |
| `app/Modulos/GestionHumana/Tramites/Services/TramiteRadicadoPdfService.php` | `app/Modulos/Tramites/Backend/Servicios/TramiteRadicadoPdfServicio.php` |
| `app/Modulos/GestionHumana/Tramites/rutas.php` | `app/Modulos/Tramites/Rutas/web.php` |
| `resources/views/modulos/gestion-humana/tramites/tramites/create.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramites/create.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramites/edit.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramites/edit.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramites/form-inputs.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramites/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramites/index.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramites/index.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramites/show.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramites/show.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesautorizadores/create.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesautorizadores/create.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesautorizadores/edit.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesautorizadores/edit.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesautorizadores/form-inputs.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesautorizadores/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesautorizadores/index.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesautorizadores/index.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitescampos/create.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitescampos/create.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitescampos/edit.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitescampos/edit.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitescampos/form-inputs.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitescampos/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitescampos/index.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitescampos/index.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesdatos/create.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesdatos/create.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesdatos/edit.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesdatos/edit.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesdatos/form-inputs.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesdatos/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesdatos/index.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesdatos/index.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesfases/create.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesfases/create.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesfases/edit.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesfases/edit.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesfases/form-inputs.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesfases/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesfases/index.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesfases/index.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesradicados/create.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesradicados/create.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesradicados/edit.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesradicados/edit.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesradicados/form-inputs.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesradicados/form-inputs.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesradicados/index.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesradicados/index.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesradicados/pdf.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesradicados/pdf.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesradicados/progressbar_fases.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesradicados/progressbar_fases.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesradicados/respuestas.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesradicados/respuestas.blade.php` |
| `resources/views/modulos/gestion-humana/tramites/tramitesradicados/show.blade.php` | `app/Modulos/Tramites/Frontend/Vistas/tramitesradicados/show.blade.php` |
| `database/migrations/gestion-humana-tramites/2025_03_12_000001_create_tramites_table.php` | `app/Modulos/Tramites/BaseDeDatos/Migraciones/2025_03_12_000001_create_tramites_table.php` |
| `database/migrations/gestion-humana-tramites/2025_03_12_000002_create_tramitesfases_table.php` | `app/Modulos/Tramites/BaseDeDatos/Migraciones/2025_03_12_000002_create_tramitesfases_table.php` |
| `database/migrations/gestion-humana-tramites/2025_03_12_000003_create_tramitescampos_table.php` | `app/Modulos/Tramites/BaseDeDatos/Migraciones/2025_03_12_000003_create_tramitescampos_table.php` |
| `database/migrations/gestion-humana-tramites/2025_03_12_000004_create_tramitesautorizadores_table.php` | `app/Modulos/Tramites/BaseDeDatos/Migraciones/2025_03_12_000004_create_tramitesautorizadores_table.php` |
| `database/migrations/gestion-humana-tramites/2025_03_12_000005_create_tramitesradicados_table.php` | `app/Modulos/Tramites/BaseDeDatos/Migraciones/2025_03_12_000005_create_tramitesradicados_table.php` |
| `database/migrations/gestion-humana-tramites/2025_03_12_000006_create_tramitesdatos_table.php` | `app/Modulos/Tramites/BaseDeDatos/Migraciones/2025_03_12_000006_create_tramitesdatos_table.php` |
| `database/migrations/gestion-humana-tramites/2025_03_12_000007_create_tramites_radicados_historicofases_table.php` | `app/Modulos/Tramites/BaseDeDatos/Migraciones/2025_03_12_000007_create_tramites_radicados_historicofases_table.php` |
| `database/migrations/gestion-humana-tramites/2025_03_12_000008_create_tramites_roles_table.php` | `app/Modulos/Tramites/BaseDeDatos/Migraciones/2025_03_12_000008_create_tramites_roles_table.php` |
| `database/migrations/gestion-humana-tramites/2025_04_29_000001_alter_tramites_table_correos.php` | `app/Modulos/Tramites/BaseDeDatos/Migraciones/2025_04_29_000001_alter_tramites_table_correos.php` |

</details>

<details><summary><b>transporte</b> · 41 archivos</summary>

| Antes | Ahora |
|---|---|
| `app/Modulos/Operaciones/Transporte/Controllers/DashboardTransporteSecundarioController.php` | `app/Modulos/Transporte/Backend/Controladores/DashboardTransporteSecundarioControlador.php` |
| `app/Modulos/Operaciones/Transporte/Controllers/IncidenteController.php` | `app/Modulos/Transporte/Backend/Controladores/IncidenteControlador.php` |
| `app/Modulos/Operaciones/Transporte/Controllers/PreoperacionalController.php` | `app/Modulos/Transporte/Backend/Controladores/PreoperacionalControlador.php` |
| `app/Modulos/Operaciones/Transporte/Controllers/TanqueoController.php` | `app/Modulos/Transporte/Backend/Controladores/TanqueoControlador.php` |
| `app/Modulos/Operaciones/Transporte/Controllers/TransporteSecundarioController.php` | `app/Modulos/Transporte/Backend/Controladores/TransporteSecundarioControlador.php` |
| `app/Modulos/Operaciones/Transporte/Controllers/VehiculoController.php` | `app/Modulos/Transporte/Backend/Controladores/VehiculoControlador.php` |
| `app/Modulos/Operaciones/Transporte/Models/Incidente.php` | `app/Modulos/Transporte/Backend/Modelos/Incidente.php` |
| `app/Modulos/Operaciones/Transporte/Models/Preoperacional.php` | `app/Modulos/Transporte/Backend/Modelos/Preoperacional.php` |
| `app/Modulos/Operaciones/Transporte/Models/Tanqueo.php` | `app/Modulos/Transporte/Backend/Modelos/Tanqueo.php` |
| `app/Modulos/Operaciones/Transporte/Models/TransporteSecundario.php` | `app/Modulos/Transporte/Backend/Modelos/TransporteSecundario.php` |
| `app/Modulos/Operaciones/Transporte/Models/Vehiculo.php` | `app/Modulos/Transporte/Backend/Modelos/Vehiculo.php` |
| `app/Modulos/Operaciones/Transporte/README.md` | `app/Modulos/Transporte/LEEME.md` |
| `app/Modulos/Operaciones/Transporte/rutas.php` | `app/Modulos/Transporte/Rutas/web.php` |
| `resources/views/modulos/operaciones/transporte/incidentes/create.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/incidentes/create.blade.php` |
| `resources/views/modulos/operaciones/transporte/incidentes/edit.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/incidentes/edit.blade.php` |
| `resources/views/modulos/operaciones/transporte/incidentes/form-inputs.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/incidentes/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/transporte/incidentes/index.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/incidentes/index.blade.php` |
| `resources/views/modulos/operaciones/transporte/preoperacionales/create.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/preoperacionales/create.blade.php` |
| `resources/views/modulos/operaciones/transporte/preoperacionales/edit.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/preoperacionales/edit.blade.php` |
| `resources/views/modulos/operaciones/transporte/preoperacionales/form-inputs.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/preoperacionales/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/transporte/preoperacionales/index.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/preoperacionales/index.blade.php` |
| `resources/views/modulos/operaciones/transporte/preoperacionales/monitor.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/preoperacionales/monitor.blade.php` |
| `resources/views/modulos/operaciones/transporte/servicios/control.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/servicios/control.blade.php` |
| `resources/views/modulos/operaciones/transporte/servicios/create.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/servicios/create.blade.php` |
| `resources/views/modulos/operaciones/transporte/servicios/edit.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/servicios/edit.blade.php` |
| `resources/views/modulos/operaciones/transporte/servicios/form-inputs.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/servicios/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/transporte/servicios/index.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/servicios/index.blade.php` |
| `resources/views/modulos/operaciones/transporte/servicios/tablero.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/servicios/tablero.blade.php` |
| `resources/views/modulos/operaciones/transporte/tanqueos/create.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/tanqueos/create.blade.php` |
| `resources/views/modulos/operaciones/transporte/tanqueos/edit.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/tanqueos/edit.blade.php` |
| `resources/views/modulos/operaciones/transporte/tanqueos/form-inputs.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/tanqueos/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/transporte/tanqueos/index.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/tanqueos/index.blade.php` |
| `resources/views/modulos/operaciones/transporte/vehiculos/create.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/vehiculos/create.blade.php` |
| `resources/views/modulos/operaciones/transporte/vehiculos/edit.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/vehiculos/edit.blade.php` |
| `resources/views/modulos/operaciones/transporte/vehiculos/form-inputs.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/vehiculos/form-inputs.blade.php` |
| `resources/views/modulos/operaciones/transporte/vehiculos/index.blade.php` | `app/Modulos/Transporte/Frontend/Vistas/vehiculos/index.blade.php` |
| `database/migrations/operaciones-transporte/2025_01_10_000001_create_transportes_secundarios_table.php` | `app/Modulos/Transporte/BaseDeDatos/Migraciones/2025_01_10_000001_create_transportes_secundarios_table.php` |
| `database/migrations/operaciones-transporte/2026_04_22_000001_create_vehiculos_table.php` | `app/Modulos/Transporte/BaseDeDatos/Migraciones/2026_04_22_000001_create_vehiculos_table.php` |
| `database/migrations/operaciones-transporte/2026_04_27_000001_create_tanqueos_table.php` | `app/Modulos/Transporte/BaseDeDatos/Migraciones/2026_04_27_000001_create_tanqueos_table.php` |
| `database/migrations/operaciones-transporte/2026_04_27_000002_create_preoperacionales_table.php` | `app/Modulos/Transporte/BaseDeDatos/Migraciones/2026_04_27_000002_create_preoperacionales_table.php` |
| `database/migrations/operaciones-transporte/2026_05_03_000001_create_incidentes_table.php` | `app/Modulos/Transporte/BaseDeDatos/Migraciones/2026_05_03_000001_create_incidentes_table.php` |

</details>

## 3. Duplicados (mismo contenido)

| Archivos idénticos | Qué se hizo |
|---|---|
| `app/Modulos/Cargues/Frontend/Vistas/vehiculos/create.blade.php`<br>`app/Modulos/Transporte/Frontend/Vistas/vehiculos/create.blade.php` | Se dejaron: cada archivo se usa por su propio nombre (vista de su módulo o formulario de su reporte); unificarlos es un cambio de código |
| `app/Modulos/Cargues/Frontend/Vistas/vehiculos/edit.blade.php`<br>`app/Modulos/Transporte/Frontend/Vistas/vehiculos/edit.blade.php` | Se dejaron: cada archivo se usa por su propio nombre (vista de su módulo o formulario de su reporte); unificarlos es un cambio de código |
| `app/Nucleo/Frontend/Vistas/reportes/forms/formRepDotacionesInventariosEntradas.blade.php`<br>`app/Nucleo/Frontend/Vistas/reportes/forms/formRepDotacionesInventariosSalidas.blade.php` | Se dejaron: cada archivo se usa por su propio nombre (vista de su módulo o formulario de su reporte); unificarlos es un cambio de código |
| `app/Nucleo/Frontend/Vistas/reportes/forms/formRepFrecuenciaRutas.blade.php`<br>`app/Nucleo/Frontend/Vistas/reportes/forms/formRepNovedades.blade.php`<br>`app/Nucleo/Frontend/Vistas/reportes/forms/formRepProductividadAuxiliares.blade.php`<br>`app/Nucleo/Frontend/Vistas/reportes/forms/formRepTiemposCargues.blade.php` | Se dejaron: cada archivo se usa por su propio nombre (vista de su módulo o formulario de su reporte); unificarlos es un cambio de código |
| `app/Nucleo/Frontend/Vistas/reportes/forms/formRepTiemposServicios.blade.php`<br>`app/Nucleo/Frontend/Vistas/reportes/forms/formRepdetailIndisponibilidadesFluviales.blade.php`<br>`app/Nucleo/Frontend/Vistas/reportes/forms/formRepdetailTiemposFluviales.blade.php`<br>`app/Nucleo/Frontend/Vistas/reportes/forms/formRepsummaryTiemposFluviales.blade.php`<br>`app/Nucleo/Frontend/Vistas/reportes/forms/formReptanqueos.blade.php`<br>`app/Nucleo/Frontend/Vistas/reportes/forms/formReptiemposRutas.blade.php` | Se dejaron: cada archivo se usa por su propio nombre (vista de su módulo o formulario de su reporte); unificarlos es un cambio de código |
| `app/Nucleo/Frontend/Vistas/reportes/forms/formRepavanceOrdenesServicio.blade.php`<br>`app/Nucleo/Frontend/Vistas/reportes/forms/formRepavanceOrdenesServicioRecurso.blade.php`<br>`app/Nucleo/Frontend/Vistas/reportes/forms/formRepdetailApuntamientos.blade.php`<br>`app/Nucleo/Frontend/Vistas/reportes/forms/formRepindicadorEficiencia.blade.php` | Se dejaron: cada archivo se usa por su propio nombre (vista de su módulo o formulario de su reporte); unificarlos es un cambio de código |
| `resources/views/components/forms/inputs/datetime.blade.php`<br>`resources/views/components/forms/inputs/time.blade.php` | Se dejaron: cada archivo se usa por su propio nombre (vista de su módulo o formulario de su reporte); unificarlos es un cambio de código |
| `resources/views/nucleo/ui/forms/input-datetime.blade.php`<br>`resources/views/nucleo/ui/forms/input-time.blade.php` | Se dejaron: cada archivo se usa por su propio nombre (vista de su módulo o formulario de su reporte); unificarlos es un cambio de código |

## 4. Posible código sin uso

Búsqueda automática (no se borró nada; revisar antes de retirar):

**Controladores sin ninguna ruta** (17):

- `app/Http/Controllers/Auth/ConfirmPasswordController.php`
- `app/Http/Controllers/Auth/VerificationController.php`
- `app/Modulos/Tableros/Backend/Controladores/DashboardControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptAsistenciasJornadasCarguesControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptAuditoriasControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptCarguesControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptDotacionesControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptFluvialControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptFrecuenciaRutasControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptGeograficosControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptNovedadesControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptProductividadAuxiliaresControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptRendimientosControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptTiemposCarguesControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptTiemposOperativosControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptTiemposServiciosControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptTramitesControlador.php`

**Clases que nadie nombra** (sin contar comandos, migraciones, pruebas, proveedores, escuchas ni observadores; 26):

- `app/Http/Controllers/Auth/ConfirmPasswordController.php`
- `app/Http/Controllers/Auth/ForgotPasswordController.php`
- `app/Http/Controllers/Auth/LoginController.php`
- `app/Http/Controllers/Auth/ResetPasswordController.php`
- `app/Http/Controllers/Auth/VerificationController.php`
- `app/Models/ModelAutenticableWithSoftDeletes.php`
- `app/Modulos/Activos/Backend/Catalogos/OrdenTrabajoEstadoEnum.php`
- `app/Modulos/Mantenimiento/Backend/Trabajos/ProgramarMantenimiento.php`
- `app/Notifications/RealTimeNotification.php`
- `app/Notifications/ResetPassword.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptAsistenciasJornadasCarguesControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptAuditoriasControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptCarguesControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptDotacionesControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptFluvialControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptFrecuenciaRutasControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptGeograficosControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptNovedadesControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptProductividadAuxiliaresControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptRendimientosControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptTiemposCarguesControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptTiemposOperativosControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptTiemposServiciosControlador.php`
- `app/Nucleo/Backend/Controladores/Reportes/RptTramitesControlador.php`
- `app/Nucleo/Backend/Trabajos/BuildDocumentExcel.php`
- `app/View/Components/Forms/Select.php`

**Vistas que nadie nombra** (34):

- `resources/views/nucleo/ui/forms/input-checkbox.blade.php`
- `resources/views/nucleo/ui/forms/input-color.blade.php`
- `resources/views/nucleo/ui/forms/input-datetime.blade.php`
- `resources/views/nucleo/ui/forms/input-email.blade.php`
- `resources/views/nucleo/ui/forms/input-file.blade.php`
- `resources/views/nucleo/ui/forms/input-icon.blade.php`
- `resources/views/nucleo/ui/forms/input-image.blade.php`
- `resources/views/nucleo/ui/forms/input-number.blade.php`
- `resources/views/nucleo/ui/forms/input-password.blade.php`
- `resources/views/nucleo/ui/forms/input-textarea.blade.php`
- `resources/views/nucleo/ui/forms/input-time.blade.php`
- `app/Modulos/Inventario/Frontend/Vistas/inventarios/form-inputs-salidas.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepAsistenciasJornadasCargues.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepavanceOrdenesServicio.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepavanceOrdenesServicioRecurso.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepdetailApuntamientos.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepdetailIndisponibilidadesFluviales.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepdetailTiemposFluviales.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepdetailTramites.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepdetalleCargue.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepDotacionesInventariosEntradas.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepDotacionesInventariosSalidas.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepFrecuenciaRutas.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepgetDeptCiudades.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepindicadorEficiencia.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepindicadorEficienciaEmpleado.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepLogsAuditorias.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepNovedades.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepProductividadAuxiliares.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepsummaryTiemposFluviales.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formReptanqueos.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepTiemposCargues.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formReptiemposRutas.blade.php`
- `app/Nucleo/Frontend/Vistas/reportes/forms/formRepTiemposServicios.blade.php`

## 5. Movido a respaldos (fuera del proyecto)

Destino: `C:\Users\administrator\Downloads\respaldos-zafora\` (misma ruta relativa). Nada se borró; lo que estaba en git sigue en el historial.

| Archivo | Por qué |
|---|---|
| `.env.antes-claude` | Copia vieja del .env |
| `.env.antes-indega` | Copia vieja del .env (la crea `indega:configurar` cuando se corre) |
| `.env.antes-llave-nueva` | Copia vieja del .env |
| `.env.antes-zafora-prod` | Copia vieja del .env |
| `docker-compose.yml.bak-env` | Copia vieja de docker-compose (estaba en git; sigue en el historial) |
| `docker-compose.yml.bak-portales` | Copia vieja de docker-compose (estaba en git; sigue en el historial) |
| `db-init.zip` | Comprimido de db-init/ (docker usa la carpeta, no el zip) |
| `prod24_schema.sql` | Esquema de una copia de producción (estaba en git; sigue en el historial) |
| `_respaldos/` | Respaldos anteriores (108 MB): antes-interfaz-petroleo, antes de la reorganización, versión paralela |
| `_to_delete/` | Carpeta vacía |
| `indega-firebase/` | Versión anterior de Indega sobre Firebase, retirada al pasar todo a PostgreSQL (27-nov-2026): `Api/Controladores/IndegaApiControlador.php` (API `indega/api/*`), `Backend/Servicios/{ApiAuth,Push,PushMensajes,ArmadorStats,Vite}Servicio.php`, `Backend/Comandos/{ConfigurarIndega,DiagnosticoIndega}.php` y las vistas `modulo`/`app` que cargaban la app React. Siguen en el historial de git. |

## 6. Pendientes

- **Código sin uso (§4)**: no se movió nada a respaldos. La búsqueda automática no ve los nombres guardados en la base ni la herencia: los 14 `Rpt*Controlador` los ejecuta Reportes por el nombre guardado en `reports.REPO_CONTROLLER` (los 17 reportes se verificaron y resuelven a su clase nueva), `Tableros/DashboardControlador` es la clase base de los dashboards de otros módulos y los de `Http/Controllers/Auth` son de Laravel. Las clases y vistas de §4 deben revisarse una por una antes de retirarlas.
- **Núcleo**: faltan `app/Models`, `app/Integraciones`, el layout/componentes (`resources/views/nucleo`, `components`, `app/View`, JS/CSS de plataforma) y `Tercero`. Son lo más usado de la aplicación: conviene trasladarlos uno por uno con la misma herramienta y verificación.
- **Regla de dependencias**: el «Depende de» de cada `LEEME.md` marca con ⚠️ los módulos que usan clases internas de otro (p. ej. muchos usan modelos de Personal, Facturación usa Agrícola, Mantenimiento escucha Transporte/Fluvial/Agrícola, Núcleo › Reportes usa modelos de varios módulos). Se trasladaron sin cambiar lógica; corregirlo es rediseño (subir lo compartido a Núcleo o usar eventos).
- **Nombres de ruta**: no se cambiaron a `modulo.pantalla.accion` ni se cambiaron URLs (hay enlaces, apps de celular, JS y permisos que dependen de ellos).
- **Validaciones**: los FormRequest pasaron de `XRequest` a `XValidacion`; falta nombrarlos `{Accion}{Cosa}Validacion`.
- **config/**: la configuración de cada módulo sigue en `config/{modulo}.php` (regla 6). `config/areas.php.orig` es un sobrante, pero está en config/ y no se movió.
- **Semillas**: siguen en `database/seeders` (DatabaseSeeder las llama por nombre corto). Varias crean datos de prueba fuera de producción: no correrlas en una base real.
- **Pruebas que usan la base** (Mantenimiento, Tesorería › Tablero, Control fluvial) no se corrieron: la base local es una copia de producción. Necesitan una base de pruebas aparte.
- **Indega** no es 100 % PostgreSQL: faltan Operación en vivo, Analítica, Indicadores, Desempeño, Historial y Reportes (siguen en la app React + Firestore), el resumen del portal y las notificaciones push. La app React anterior sigue en `resources/js/modulos/clientes/indega/` (proyecto npm propio que compila a `public/indega/`).
- **Indega local sin datos**: las tablas IDG_* se crearon el 26-nov; registrar el personal en Indega › Usuarios o correr `php artisan indega:importar-firestore`.
- **Heredado de OpForce**: `gestion-negocio/ordenesplaneaciones/trash` y `ordenesrecursos/trash` no tienen vista (no las enlaza ninguna pantalla); `cnfg-dotacion/tallasdotaciones/getByProductBodega` es AJAX y falla si se abre sin parámetros.
- **Tableros y Portal**: sus pantallas las atienden rutas de otros módulos; el verificador no encontró pantallas GET propias. Revisar a mano los dashboards y el portal de clientes.
- **Herramientas viejas**: el comando `CrearModulo` y `scripts/docs/generar-readmes.php` generan la estructura anterior; usar `docs/plantilla-modulo/` y `scripts/orden/generar-leeme.php`.
- **Documentos viejos**: `docs/02-arquitectura/*` y `docs/modulos/*` describen la estructura anterior; el estándar vigente es `docs/ARQUITECTURA.md`.
- **Menú**: ahora sale de la tabla NAVEGACION (Sistema › Menú). La tabla `menus` de OpForce ya no decide qué se ve; su editor sigue en `app/menu` («Editor anterior»).
- **Base de ensayo** `siamo_respaldo_24nov` (respaldo del 24-nov + migraciones de OpForce) quedó en el servidor de base de datos local; se puede borrar cuando ya no se use.
- **Sin mover**: la carpeta `Claude outputs/` de la raíz (ignorada por git).

## 7. Limpieza de diciembre de 2026

Además de la limpieza para producción (Firebase, conexiones sin uso, sobrantes, Pint), se cerraron estos pendientes de §3, §4 y §6 sin cambiar el comportamiento:

- **Código sin uso retirado**: controladores de Auth sin ruta, `RealTimeNotification`, `ModelAutenticableWithSoftDeletes`, `BuildDocumentExcel`, `ProgramarMantenimiento`, `OrdenTrabajoEstadoEnum`, el generador `eco:modulo` con `stubs/ecogestion`, el comando `droptables` y `compras:importar-firestore`.
- **Duplicados (§3)**: los 20 formularios de reporte idénticos pasan a 3 comunes con un mapa en `ReporteControlador::FORMULARIOS`; los envoltorios `nucleo/ui/forms/input-*` y las copias `datetime`/`time` se retiraron (un solo juego en `components/forms/inputs`).
- **Herramientas viejas (§6)**: `scripts/docs/generar-readmes.php` y las de un solo uso de `scripts/orden`; quedan `generar-leeme.php` y `apoyo/verificar.php`.
- **Documentos viejos (§6)**: `docs/historico` y `02-arquitectura/estructura-del-proyecto.md`; el estándar es [ARQUITECTURA.md](ARQUITECTURA.md).
- **public/assets**: librerías que ninguna pantalla cargaba.
- **Se dejaron a propósito**: los `Rpt*Controlador` (los ejecuta Reportes por nombre), los formularios de reporte con campos propios, las vistas de vehículos de Cargues y Transporte (cada módulo usa la suya) y el editor de menú anterior (`app/menu`).
- Verificación: mismas respuestas en las 519 pantallas GET antes y después.
