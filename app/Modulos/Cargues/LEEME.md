# Operaciones · Control de Cargues

> Módulo `Cargues` · clave `cargues` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Cargues en planta y muelle: bultos, lotes, temperaturas, pausas y personal auxiliar.

## Pantallas

Rutas GET del módulo (159 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/gestion-operativa/control-cargues/vehiculos` | `gestion-operativa.control-cargues.vehiculos.index` | `Backend\Controladores\CcVehiculoControlador@index` | `sesión`, `ccvehiculo-index`, `web` |
| `/gestion-operativa/control-cargues/vehiculos/create` | `gestion-operativa.control-cargues.vehiculos.create` | `Backend\Controladores\CcVehiculoControlador@create` | `sesión`, `ccvehiculo-create`, `web` |
| `/gestion-operativa/control-cargues/vehiculos/{vehiculo}/edit` | `gestion-operativa.control-cargues.vehiculos.edit` | `Backend\Controladores\CcVehiculoControlador@edit` | `sesión`, `ccvehiculo-edit`, `web` |
| `/gestion-operativa/control-cargues/vehiculos/getData` | `gestion-operativa.control-cargues.vehiculos.getData` | `Backend\Controladores\CcVehiculoControlador@getData` | `sesión`, `ccvehiculo-index`, `web` |
| `/gestion-operativa/control-cargues/vehiculos/trash` | `gestion-operativa.control-cargues.vehiculos.trash` | `Backend\Controladores\CcVehiculoControlador@index` | `app-trash`, `sesión`, `ccvehiculo-index`, `web` |
| `/gestion-operativa/control-cargues/productos` | `gestion-operativa.control-cargues.productos.index` | `Backend\Controladores\CcProductoControlador@index` | `sesión`, `ccproducto-index`, `web` |
| `/gestion-operativa/control-cargues/productos/create` | `gestion-operativa.control-cargues.productos.create` | `Backend\Controladores\CcProductoControlador@create` | `sesión`, `ccproducto-create`, `web` |
| `/gestion-operativa/control-cargues/productos/{producto}/edit` | `gestion-operativa.control-cargues.productos.edit` | `Backend\Controladores\CcProductoControlador@edit` | `sesión`, `ccproducto-edit`, `web` |
| `/gestion-operativa/control-cargues/productos/getData` | `gestion-operativa.control-cargues.productos.getData` | `Backend\Controladores\CcProductoControlador@getData` | `sesión`, `ccproducto-index`, `web` |
| `/gestion-operativa/control-cargues/productos/trash` | `gestion-operativa.control-cargues.productos.trash` | `Backend\Controladores\CcProductoControlador@index` | `app-trash`, `sesión`, `ccproducto-index`, `web` |
| `/gestion-operativa/control-cargues/clientes` | `gestion-operativa.control-cargues.clientes.index` | `Backend\Controladores\CcClienteControlador@index` | `sesión`, `cccliente-index`, `web` |
| `/gestion-operativa/control-cargues/clientes/create` | `gestion-operativa.control-cargues.clientes.create` | `Backend\Controladores\CcClienteControlador@create` | `sesión`, `cccliente-create`, `web` |
| `/gestion-operativa/control-cargues/clientes/{client}/edit` | `gestion-operativa.control-cargues.clientes.edit` | `Backend\Controladores\CcClienteControlador@edit` | `sesión`, `cccliente-edit`, `web` |
| `/gestion-operativa/control-cargues/clientes/getData` | `gestion-operativa.control-cargues.clientes.getData` | `Backend\Controladores\CcClienteControlador@getData` | `sesión`, `cccliente-index`, `web` |
| `/gestion-operativa/control-cargues/clientes/trash` | `gestion-operativa.control-cargues.clientes.trash` | `Backend\Controladores\CcClienteControlador@index` | `app-trash`, `sesión`, `cccliente-index`, `web` |
| `/gestion-operativa/control-cargues/plantas` | `gestion-operativa.control-cargues.plantas.index` | `Backend\Controladores\CcPlantaControlador@index` | `sesión`, `ccplanta-index`, `web` |
| `/gestion-operativa/control-cargues/plantas/create` | `gestion-operativa.control-cargues.plantas.create` | `Backend\Controladores\CcPlantaControlador@create` | `sesión`, `ccplanta-create`, `web` |
| `/gestion-operativa/control-cargues/plantas/{planta}/edit` | `gestion-operativa.control-cargues.plantas.edit` | `Backend\Controladores\CcPlantaControlador@edit` | `sesión`, `ccplanta-edit`, `web` |
| `/gestion-operativa/control-cargues/plantas/getData` | `gestion-operativa.control-cargues.plantas.getData` | `Backend\Controladores\CcPlantaControlador@getData` | `sesión`, `ccplanta-index`, `web` |
| `/gestion-operativa/control-cargues/plantas/trash` | `gestion-operativa.control-cargues.plantas.trash` | `Backend\Controladores\CcPlantaControlador@index` | `app-trash`, `sesión`, `ccplanta-index`, `web` |
| `/gestion-operativa/control-cargues/terceros-plantas` | `gestion-operativa.control-cargues.terceros-plantas.index` | `Backend\Controladores\CcTerceroPlantaControlador@index` | `sesión`, `ccterceroplanta-index`, `web` |
| `/gestion-operativa/control-cargues/terceros-plantas/create` | `gestion-operativa.control-cargues.terceros-plantas.create` | `Backend\Controladores\CcTerceroPlantaControlador@create` | `sesión`, `ccterceroplanta-create`, `web` |
| `/gestion-operativa/control-cargues/terceros-plantas/{terceros_planta}/edit` | `gestion-operativa.control-cargues.terceros-plantas.edit` | `Backend\Controladores\CcTerceroPlantaControlador@edit` | `sesión`, `ccterceroplanta-edit`, `web` |
| `/gestion-operativa/control-cargues/terceros-plantas/getData` | `gestion-operativa.control-cargues.terceros-plantas.getData` | `Backend\Controladores\CcTerceroPlantaControlador@getData` | `sesión`, `ccterceroplanta-index`, `web` |
| `/gestion-operativa/control-cargues/terceros-plantas/trash` | `gestion-operativa.control-cargues.terceros-plantas.trash` | `Backend\Controladores\CcTerceroPlantaControlador@index` | `app-trash`, `sesión`, `ccterceroplanta-index`, `web` |
| `/gestion-operativa/control-cargues/muelles` | `gestion-operativa.control-cargues.muelles.index` | `Backend\Controladores\CcMuelleControlador@index` | `sesión`, `ccmuelle-index`, `web` |
| `/gestion-operativa/control-cargues/muelles/create` | `gestion-operativa.control-cargues.muelles.create` | `Backend\Controladores\CcMuelleControlador@create` | `sesión`, `ccmuelle-create`, `web` |
| `/gestion-operativa/control-cargues/muelles/{muell}/edit` | `gestion-operativa.control-cargues.muelles.edit` | `Backend\Controladores\CcMuelleControlador@edit` | `sesión`, `ccmuelle-edit`, `web` |
| `/gestion-operativa/control-cargues/muelles/getData` | `gestion-operativa.control-cargues.muelles.getData` | `Backend\Controladores\CcMuelleControlador@getData` | `sesión`, `ccmuelle-index`, `web` |
| `/gestion-operativa/control-cargues/muelles/trash` | `gestion-operativa.control-cargues.muelles.trash` | `Backend\Controladores\CcMuelleControlador@index` | `app-trash`, `sesión`, `ccmuelle-index`, `web` |
| `/gestion-operativa/control-cargues/cargues/responsables-por-planta` | `gestion-operativa.control-cargues.cargues.responsables-por-planta` | `Backend\Controladores\CcCargueControlador@responsablesPorPlanta` | `cccargue-index`, `cccargue-create`, `cccargue-edit`, `web`, `sesión` |
| `/gestion-operativa/control-cargues/cargues/{id}/checklist-pdf` | `gestion-operativa.control-cargues.cargues.checklist-pdf` | `Backend\Controladores\CcCargueControlador@checklistPdf` | `cccargue-index`, `cccargue-edit`, `web`, `sesión` |
| `/gestion-operativa/control-cargues/cargues/{id}/reporte-subpartes` | `gestion-operativa.control-cargues.cargues.reporte-subpartes` | `Backend\Controladores\CcCargueControlador@reporteSubpartesExcel` | `cccargue-index`, `web`, `sesión` |
| `/gestion-operativa/control-cargues/cargues` | `gestion-operativa.control-cargues.cargues.index` | `Backend\Controladores\CcCargueControlador@index` | `sesión`, `cccargue-index`, `web` |
| `/gestion-operativa/control-cargues/cargues/create` | `gestion-operativa.control-cargues.cargues.create` | `Backend\Controladores\CcCargueControlador@create` | `sesión`, `cccargue-create`, `web` |
| `/gestion-operativa/control-cargues/cargues/{cargu}/edit` | `gestion-operativa.control-cargues.cargues.edit` | `Backend\Controladores\CcCargueControlador@edit` | `sesión`, `cccargue-edit`, `web` |
| `/gestion-operativa/control-cargues/cargues/getData` | `gestion-operativa.control-cargues.cargues.getData` | `Backend\Controladores\CcCargueControlador@getData` | `sesión`, `cccargue-index`, `web` |
| `/gestion-operativa/control-cargues/cargues/trash` | `gestion-operativa.control-cargues.cargues.trash` | `Backend\Controladores\CcCargueControlador@index` | `app-trash`, `sesión`, `cccargue-index`, `web` |
| `/gestion-operativa/control-cargues/cargues-productos` | `gestion-operativa.control-cargues.cargues-productos.index` | `Backend\Controladores\CcCargueProductoControlador@index` | `sesión`, `cccargueproducto-index`, `web` |
| `/gestion-operativa/control-cargues/cargues-productos/create` | `gestion-operativa.control-cargues.cargues-productos.create` | `Backend\Controladores\CcCargueProductoControlador@create` | `sesión`, `cccargueproducto-create`, `web` |
| `/gestion-operativa/control-cargues/cargues-productos/{cargues_producto}/edit` | `gestion-operativa.control-cargues.cargues-productos.edit` | `Backend\Controladores\CcCargueProductoControlador@edit` | `sesión`, `cccargueproducto-edit`, `web` |
| `/gestion-operativa/control-cargues/cargues-productos/getData` | `gestion-operativa.control-cargues.cargues-productos.getData` | `Backend\Controladores\CcCargueProductoControlador@getData` | `sesión`, `cccargueproducto-index`, `web` |
| `/gestion-operativa/control-cargues/cargues-productos/trash` | `gestion-operativa.control-cargues.cargues-productos.trash` | `Backend\Controladores\CcCargueProductoControlador@index` | `app-trash`, `sesión`, `cccargueproducto-index`, `web` |
| `/gestion-operativa/control-cargues/cargues-auxiliares/auxiliares-por-cargue` | `gestion-operativa.control-cargues.cargues-auxiliares.auxiliares-por-cargue` | `Backend\Controladores\CcCargueAuxiliarControlador@auxiliaresPorCargue` | `cccargueauxiliar-index`, `cccargueauxiliar-create`, `cccargueauxiliar-edit`, `cccargue-index`, `web`, `sesión` |
| `/gestion-operativa/control-cargues/cargues-auxiliares/auxiliares-por-planta` | `gestion-operativa.control-cargues.cargues-auxiliares.auxiliares-por-planta` | `Backend\Controladores\CcCargueAuxiliarControlador@auxiliaresPorPlanta` | `cccargueauxiliar-index`, `cccargueauxiliar-create`, `cccargueauxiliar-edit`, `web`, `sesión` |
| `/gestion-operativa/control-cargues/cargues-auxiliares` | `gestion-operativa.control-cargues.cargues-auxiliares.index` | `Backend\Controladores\CcCargueAuxiliarControlador@index` | `sesión`, `cccargueauxiliar-index`, `web` |
| `/gestion-operativa/control-cargues/cargues-auxiliares/create` | `gestion-operativa.control-cargues.cargues-auxiliares.create` | `Backend\Controladores\CcCargueAuxiliarControlador@create` | `sesión`, `cccargueauxiliar-create`, `web` |
| `/gestion-operativa/control-cargues/cargues-auxiliares/{cargues_auxiliar}/edit` | `gestion-operativa.control-cargues.cargues-auxiliares.edit` | `Backend\Controladores\CcCargueAuxiliarControlador@edit` | `sesión`, `cccargueauxiliar-edit`, `web` |
| `/gestion-operativa/control-cargues/cargues-auxiliares/getData` | `gestion-operativa.control-cargues.cargues-auxiliares.getData` | `Backend\Controladores\CcCargueAuxiliarControlador@getData` | `sesión`, `cccargueauxiliar-index`, `web` |
| `/gestion-operativa/control-cargues/cargues-auxiliares/trash` | `gestion-operativa.control-cargues.cargues-auxiliares.trash` | `Backend\Controladores\CcCargueAuxiliarControlador@index` | `app-trash`, `sesión`, `cccargueauxiliar-index`, `web` |
| `/gestion-operativa/control-cargues/novedades/monitor` | `gestion-operativa.control-cargues.novedades.monitor` | `Backend\Controladores\CcNovedadControlador@monitor` | `ccnovedad-index`, `web`, `sesión` |
| `/gestion-operativa/control-cargues/novedades/auxiliares-por-planta` | `gestion-operativa.control-cargues.novedades.auxiliares-por-planta` | `Backend\Controladores\CcNovedadControlador@auxiliaresPorPlanta` | `ccnovedad-index`, `ccnovedad-create`, `ccnovedad-edit`, `web`, `sesión` |
| `/gestion-operativa/control-cargues/novedades` | `gestion-operativa.control-cargues.novedades.index` | `Backend\Controladores\CcNovedadControlador@index` | `sesión`, `ccnovedad-index`, `web` |
| `/gestion-operativa/control-cargues/novedades/create` | `gestion-operativa.control-cargues.novedades.create` | `Backend\Controladores\CcNovedadControlador@create` | `sesión`, `ccnovedad-create`, `web` |
| `/gestion-operativa/control-cargues/novedades/{novedad}/edit` | `gestion-operativa.control-cargues.novedades.edit` | `Backend\Controladores\CcNovedadControlador@edit` | `sesión`, `ccnovedad-edit`, `web` |
| `/gestion-operativa/control-cargues/novedades/getData` | `gestion-operativa.control-cargues.novedades.getData` | `Backend\Controladores\CcNovedadControlador@getData` | `sesión`, `ccnovedad-index`, `web` |
| `/gestion-operativa/control-cargues/novedades/trash` | `gestion-operativa.control-cargues.novedades.trash` | `Backend\Controladores\CcNovedadControlador@index` | `app-trash`, `sesión`, `ccnovedad-index`, `web` |
| `/gestion-operativa/control-cargues/lotes` | `gestion-operativa.control-cargues.lotes.index` | `Backend\Controladores\CcLoteControlador@index` | `sesión`, `cclote-index`, `web` |
| `/gestion-operativa/control-cargues/lotes/create` | `gestion-operativa.control-cargues.lotes.create` | `Backend\Controladores\CcLoteControlador@create` | `sesión`, `cclote-create`, `web` |
| `/gestion-operativa/control-cargues/lotes/{lot}/edit` | `gestion-operativa.control-cargues.lotes.edit` | `Backend\Controladores\CcLoteControlador@edit` | `sesión`, `cclote-edit`, `web` |
| `/gestion-operativa/control-cargues/lotes/getData` | `gestion-operativa.control-cargues.lotes.getData` | `Backend\Controladores\CcLoteControlador@getData` | `sesión`, `cclote-index`, `web` |
| `/gestion-operativa/control-cargues/lotes/trash` | `gestion-operativa.control-cargues.lotes.trash` | `Backend\Controladores\CcLoteControlador@index` | `app-trash`, `sesión`, `cclote-index`, `web` |
| `/gestion-operativa/control-cargues/perfiles-temperaturas/plantilla-excel` | `gestion-operativa.control-cargues.perfiles-temperaturas.plantilla-excel` | `Backend\Controladores\CcPerfilTemperaturaControlador@descargarPlantillaExcel` | `ccperfiltemperatura-index`, `ccperfiltemperatura-create`, `ccperfiltemperatura-edit`, `web`, `sesión` |
| `/gestion-operativa/control-cargues/perfiles-temperaturas/{id}/pdf` | `gestion-operativa.control-cargues.perfiles-temperaturas.pdf` | `Backend\Controladores\CcPerfilTemperaturaControlador@pdf` | `sesión`, `ccperfiltemperatura-index`, `web` |
| `/gestion-operativa/control-cargues/perfiles-temperaturas` | `gestion-operativa.control-cargues.perfiles-temperaturas.index` | `Backend\Controladores\CcPerfilTemperaturaControlador@index` | `sesión`, `ccperfiltemperatura-index`, `web` |
| `/gestion-operativa/control-cargues/perfiles-temperaturas/create` | `gestion-operativa.control-cargues.perfiles-temperaturas.create` | `Backend\Controladores\CcPerfilTemperaturaControlador@create` | `sesión`, `ccperfiltemperatura-create`, `web` |
| `/gestion-operativa/control-cargues/perfiles-temperaturas/{id}` | `gestion-operativa.control-cargues.perfiles-temperaturas.show` | `Backend\Controladores\CcPerfilTemperaturaControlador@show` | `sesión`, `ccperfiltemperatura-index`, `web` |
| `/gestion-operativa/control-cargues/perfiles-temperaturas/{id}/edit` | `gestion-operativa.control-cargues.perfiles-temperaturas.edit` | `Backend\Controladores\CcPerfilTemperaturaControlador@edit` | `sesión`, `ccperfiltemperatura-edit`, `web` |
| `/gestion-operativa/control-cargues/perfiles-temperaturas/getData` | `gestion-operativa.control-cargues.perfiles-temperaturas.getData` | `Backend\Controladores\CcPerfilTemperaturaControlador@getData` | `sesión`, `ccperfiltemperatura-index`, `web` |
| `/gestion-operativa/control-cargues/perfiles-temperaturas/trash` | `gestion-operativa.control-cargues.perfiles-temperaturas.trash` | `Backend\Controladores\CcPerfilTemperaturaControlador@index` | `app-trash`, `sesión`, `ccperfiltemperatura-index`, `web` |
| `/gestion-operativa/control-cargues/pausas-cargues` | `gestion-operativa.control-cargues.pausas-cargues.index` | `Backend\Controladores\CcPausaCargueControlador@index` | `sesión`, `ccpausacargue-index`, `web` |
| `/gestion-operativa/control-cargues/pausas-cargues/create` | `gestion-operativa.control-cargues.pausas-cargues.create` | `Backend\Controladores\CcPausaCargueControlador@create` | `sesión`, `ccpausacargue-create`, `web` |
| `/gestion-operativa/control-cargues/pausas-cargues/{pausas_cargu}/edit` | `gestion-operativa.control-cargues.pausas-cargues.edit` | `Backend\Controladores\CcPausaCargueControlador@edit` | `sesión`, `ccpausacargue-edit`, `web` |
| `/gestion-operativa/control-cargues/pausas-cargues/getData` | `gestion-operativa.control-cargues.pausas-cargues.getData` | `Backend\Controladores\CcPausaCargueControlador@getData` | `sesión`, `ccpausacargue-index`, `web` |
| `/gestion-operativa/control-cargues/pausas-cargues/trash` | `gestion-operativa.control-cargues.pausas-cargues.trash` | `Backend\Controladores\CcPausaCargueControlador@index` | `app-trash`, `sesión`, `ccpausacargue-index`, `web` |
| `/gestion-operativa/control-cargues/asistencias-jornadas-cargues/auxiliares-por-planta` | `gestion-operativa.control-cargues.asistencias-jornadas-cargues.auxiliares-por-planta` | `Backend\Controladores\CcAsistenciaJornadaCargueControlador@auxiliaresPorPlanta` | `ccasistenciajornadacargue-index`, `ccasistenciajornadacargue-create`, `ccasistenciajornadacargue-edit`, `web`, `sesión` |
| `/gestion-operativa/control-cargues/asistencias-jornadas-cargues` | `gestion-operativa.control-cargues.asistencias-jornadas-cargues.index` | `Backend\Controladores\CcAsistenciaJornadaCargueControlador@index` | `sesión`, `ccasistenciajornadacargue-index`, `web` |
| `/gestion-operativa/control-cargues/asistencias-jornadas-cargues/create` | `gestion-operativa.control-cargues.asistencias-jornadas-cargues.create` | `Backend\Controladores\CcAsistenciaJornadaCargueControlador@create` | `sesión`, `ccasistenciajornadacargue-create`, `web` |
| `/gestion-operativa/control-cargues/asistencias-jornadas-cargues/{asistencias_jornadas_cargu}/edit` | `gestion-operativa.control-cargues.asistencias-jornadas-cargues.edit` | `Backend\Controladores\CcAsistenciaJornadaCargueControlador@edit` | `sesión`, `ccasistenciajornadacargue-edit`, `web` |
| `/gestion-operativa/control-cargues/asistencias-jornadas-cargues/getData` | `gestion-operativa.control-cargues.asistencias-jornadas-cargues.getData` | `Backend\Controladores\CcAsistenciaJornadaCargueControlador@getData` | `sesión`, `ccasistenciajornadacargue-index`, `web` |
| `/gestion-operativa/control-cargues/asistencias-jornadas-cargues/trash` | `gestion-operativa.control-cargues.asistencias-jornadas-cargues.trash` | `Backend\Controladores\CcAsistenciaJornadaCargueControlador@index` | `app-trash`, `sesión`, `ccasistenciajornadacargue-index`, `web` |
| `/gestion-operativa/control-cargues/monitor` | `gestion-operativa.control-cargues.monitor` | `Backend\Controladores\CcMonitorCarguesControlador@index` | `cccargue-index`, `app-dashboard`, `web`, `sesión` |
| `/gestion-operativa/control-cargues/monitor/data` | `gestion-operativa.control-cargues.monitor.data` | `Backend\Controladores\CcMonitorCarguesControlador@data` | `cccargue-index`, `app-dashboard`, `web`, `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `CC_ASISTENCIAS_JORNADAS_CARGUES` | `Backend/Modelos/CcAsistenciaJornadaCargue` |
| `CC_CARGUES` | `Backend/Modelos/CcCargue` |
| `CC_CARGUES_AUXILIARES` | `Backend/Modelos/CcCargueAuxiliar` |
| `CC_CARGUES_PRODUCTOS` | `Backend/Modelos/CcCargueProducto` |
| `CC_CHECKLISTS` | `Backend/Modelos/CcChecklist` |
| `CC_CHECKLIST_CONDUCTORES` | `Backend/Modelos/CcChecklistConductor` |
| `CC_CHECKLIST_LOTES` | `Backend/Modelos/CcChecklistLote` |
| `CC_CHECKLIST_TEMPERATURAS` | `Backend/Modelos/CcChecklistTemperatura` |
| `CC_CLIENTES` | `Backend/Modelos/CcCliente` |
| `CC_LOTES` | `Backend/Modelos/CcLote` |
| `CC_MUELLES` | `Backend/Modelos/CcMuelle` |
| `CC_MUESTRAS_TEMPERATURAS` | `Backend/Modelos/CcMuestraTemperatura` |
| `CC_NOVEDADES` | `Backend/Modelos/CcNovedad` |
| `CC_NOVEDADES_AUXILIARES` | `Backend/Modelos/CcNovedadAuxiliar` |
| `CC_PAUSAS_CARGUES` | `Backend/Modelos/CcPausaCargue` |
| `CC_PERFILES_TEMPERATURAS` | `Backend/Modelos/CcPerfilTemperatura` |
| `CC_PERFILES_TEMPERATURAS_DETALLES` | `Backend/Modelos/CcPerfilTemperaturaDetalle` |
| `CC_PLANTAS` | `Backend/Modelos/CcPlanta` |
| `CC_PRODUCTOS` | `Backend/Modelos/CcProducto` |
| `CC_TERCEROS_PLANTAS` | `Backend/Modelos/CcTerceroPlanta` |
| `CC_VEHICULOS` | `Backend/Modelos/CcVehiculo` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Controllers/Controller`, `Models/Cc`, `Models/ModelWithSoftDeletes`, `Providers/ModulosServiceProvider`, `View/Components/Forms/Input`
- **Núcleo**: `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`, `vista nucleo.ui.datatable.datatable-ajax`, `vista nucleo.ui.forms.buttons`, `vista nucleo.ui.list-group-item`, `vista nucleo.ui.modals.modal-import`, `vista nucleo.ui.modals.modal-withaction`
- **Otro módulo: Personal** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Tercero`

## Quién lo usa

- **Permisos**: `ccvehiculo-index`, `web`, `ccvehiculo-create`, `ccvehiculo-edit`, `ccvehiculo-delete`, `app-trash`, `ccproducto-index`, `ccproducto-create`, `ccproducto-edit`, `ccproducto-delete`, `cccliente-index`, `cccliente-create`, `cccliente-edit`, `cccliente-delete`, `ccplanta-index`, `ccplanta-create`, `ccplanta-edit`, `ccplanta-delete`, `ccterceroplanta-index`, `ccterceroplanta-create`, `ccterceroplanta-edit`, `ccterceroplanta-delete`, `ccmuelle-index`, `ccmuelle-create`, `ccmuelle-edit`, `ccmuelle-delete`, `cccargue-index`, `cccargue-create`, `cccargue-edit`, `cccargue-delete`, `cccargueproducto-index`, `cccargueproducto-create`, `cccargueproducto-edit`, `cccargueproducto-delete`, `cccargueauxiliar-index`, `cccargueauxiliar-create`, `cccargueauxiliar-edit`, `cccargueauxiliar-delete`, `ccnovedad-index`, `ccnovedad-edit`, `ccnovedad-create`, `ccnovedad-delete`, `ccpausacargue-create`, `ccpausacargue-edit`, `cclote-index`, `cclote-create`, `cclote-edit`, `cclote-delete`, `ccperfiltemperatura-index`, `ccperfiltemperatura-create`, `ccperfiltemperatura-edit`, `ccperfiltemperatura-delete`, `ccpausacargue-index`, `ccpausacargue-delete`, `ccasistenciajornadacargue-index`, `ccasistenciajornadacargue-create`, `ccasistenciajornadacargue-edit`, `ccasistenciajornadacargue-delete`, `app-dashboard`
- **Código fuera del módulo**: `app/Models/Role.php`, `app/Nucleo/Backend/Controladores/Reportes/RptAsistenciasJornadasCarguesControlador.php`, `app/Nucleo/Backend/Controladores/Reportes/RptCarguesControlador.php`, `app/Nucleo/Backend/Controladores/Reportes/RptFrecuenciaRutasControlador.php`, `app/Nucleo/Backend/Controladores/Reportes/RptNovedadesControlador.php`, `app/Nucleo/Backend/Controladores/Reportes/RptProductividadAuxiliaresControlador.php`, `app/Nucleo/Backend/Controladores/Reportes/RptTiemposCarguesControlador.php`, `app/Nucleo/Backend/Controladores/Seguridad/RoleControlador.php`, `database/seeders/CcAsistenciasJornadasCarguesSeeder.php`, `database/seeders/CcCarguesAuxiliaresSeeder.php`, `database/seeders/CcCarguesProductosSeeder.php`, `database/seeders/CcCarguesSeeder.php`, `database/seeders/CcClientesSeeder.php`, `database/seeders/CcLotesSeeder.php`, `database/seeders/CcMuellesSeeder.php`, `database/seeders/CcMuestrasTemperaturasSeeder.php`, `database/seeders/CcNovedadesSeeder.php`, `database/seeders/CcPausasCarguesSeeder.php`, `database/seeders/CcPerfilesTemperaturasSeeder.php`, `database/seeders/CcPlantasSeeder.php`, `database/seeders/CcProductosSeeder.php`, `database/seeders/CcTercerosPlantasSeeder.php`, `database/seeders/CcVehiculosSeeder.php`

## Estructura

```
Backend/Controladores/                              15 archivos
Backend/Modelos/                                    21 archivos
Backend/Servicios/                                  1 archivo
BaseDeDatos/Migraciones/                            49 archivos
Frontend/Vistas/asistencias-jornadas-cargues/       4 archivos
Frontend/Vistas/cargues/                            5 archivos
Frontend/Vistas/cargues-auxiliares/                 4 archivos
Frontend/Vistas/cargues-productos/                  4 archivos
Frontend/Vistas/clientes/                           4 archivos
Frontend/Vistas/lotes/                              4 archivos
Frontend/Vistas/monitor/                            1 archivo
Frontend/Vistas/muelles/                            4 archivos
Frontend/Vistas/novedades/                          5 archivos
Frontend/Vistas/offline/                            1 archivo
Frontend/Vistas/pausas-cargues/                     4 archivos
Frontend/Vistas/perfiles-temperaturas/              7 archivos
Frontend/Vistas/plantas/                            4 archivos
Frontend/Vistas/productos/                          4 archivos
Frontend/Vistas/terceros-plantas/                   4 archivos
Frontend/Vistas/vehiculos/                          4 archivos
Rutas/                                              1 archivo
```

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
- **Es la operación de SANIMAX** (en el código, `SANIMAX_OP_ID` y la caché `sanimax_cargue_*`), no la de INDEGA. No tiene conexión por código con Indega, Transporte ni Logística. Comparte con Indega conceptos modelados aparte (vehículos `CC_VEHICULOS`, muelles `CC_MUELLES`, checklist, productos, novedades). Ojo: `CC_VEHICULOS` usa los mismos nombres de columna (`VEHI_ID`, `VEHI_PLACA`) que `VEHICULOS` de Transporte. Ver [docs/modulos/mapa-indega-operacion.md](../../../docs/modulos/mapa-indega-operacion.md).
