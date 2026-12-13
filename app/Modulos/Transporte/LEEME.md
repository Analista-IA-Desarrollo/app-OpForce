# Operaciones · Transporte Terrestre

> Módulo `Transporte` · clave `transporte` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Rutas de transporte secundario, vehículos, tanqueos e incidentes.

## Pantallas

Rutas GET del módulo (78 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/dashboard/transporte-secundario` | `dashboard.transporte-secundario` | `Backend\Controladores\DashboardTransporteSecundarioControlador@index` | `sesión`, `admin`, `dashboard-transportesecundario`, `transportesecundario-index`, `app-dashboard-transportesecundario` |
| `/dashboard/transporte-secundario/media` | `dashboard.transporte-secundario.media` | `Backend\Controladores\DashboardTransporteSecundarioControlador@media` | `sesión`, `admin`, `dashboard-transportesecundario`, `transportesecundario-index`, `app-dashboard-transportesecundario` |
| `/dashboard/transporte-secundario/stats` | `dashboard.transporte-secundario.stats` | `Backend\Controladores\DashboardTransporteSecundarioControlador@stats` | `sesión`, `admin`, `dashboard-transportesecundario`, `transportesecundario-index`, `app-dashboard-transportesecundario` |
| `/dashboard/transporte-secundario/getDataPills` | `dashboard.transporte-secundario.getDataPills` | `Backend\Controladores\DashboardTransporteSecundarioControlador@getDataPills` | `sesión`, `admin`, `dashboard-transportesecundario`, `transportesecundario-index`, `app-dashboard-transportesecundario` |
| `/gestion-operativa/transportessecundarios` | `gestion-operativa.transportessecundarios.index` | `Backend\Controladores\TransporteSecundarioControlador@index` | `sesión`, `transportesecundario-index`, `web` |
| `/gestion-operativa/transportessecundarios/create` | `gestion-operativa.transportessecundarios.create` | `Backend\Controladores\TransporteSecundarioControlador@create` | `sesión`, `transportesecundario-create`, `web` |
| `/gestion-operativa/transportessecundarios/{transportessecundario}/edit` | `gestion-operativa.transportessecundarios.edit` | `Backend\Controladores\TransporteSecundarioControlador@edit` | `sesión`, `transportesecundario-edit`, `web` |
| `/gestion-operativa/transportessecundarios/getData` | `gestion-operativa.transportessecundarios.getData` | `Backend\Controladores\TransporteSecundarioControlador@getData` | `sesión`, `transportesecundario-index`, `web` |
| `/gestion-operativa/transportessecundarios/trash` | `gestion-operativa.transportessecundarios.trash` | `Backend\Controladores\TransporteSecundarioControlador@index` | `app-trash`, `sesión`, `transportesecundario-index`, `web` |
| `/gestion-operativa/transportessecundarios/load` | `gestion-operativa.transportessecundarios.load` | `Backend\Controladores\TransporteSecundarioControlador@load` | `sesión`, `transportesecundario-index`, `web` |
| `/gestion-operativa/transportessecundarios/control` | `gestion-operativa.transportessecundarios.control` | `Backend\Controladores\CargueT2Controlador@pantalla` | `sesión`, `transportesecundario-index`, `transportesecundario-edit`, `web` |
| `/gestion-operativa/transportessecundarios/control-anterior` | `gestion-operativa.transportessecundarios.control-anterior` | `Backend\Controladores\TransporteSecundarioControlador@control` | `sesión`, `transportesecundario-index`, `transportesecundario-edit`, `web` |
| `/gestion-operativa/transportessecundarios/t2/estado` | `gestion-operativa.transportessecundarios.t2.estado` | `Backend\Controladores\CargueT2Controlador@estado` | `sesión`, `transportesecundario-index`, `transportesecundario-edit`, `web` |
| `/gestion-operativa/transportessecundarios/t2/copiar` | `gestion-operativa.transportessecundarios.t2.copiar` | `Backend\Controladores\CargueT2Controlador@copiar` | `sesión`, `transportesecundario-index`, `transportesecundario-edit`, `web` |
| `/gestion-operativa/transportessecundarios/t2/excel` | `gestion-operativa.transportessecundarios.t2.excel` | `Backend\Controladores\CargueT2Controlador@descargarExcel` | `sesión`, `transportesecundario-index`, `transportesecundario-edit`, `web` |
| `/gestion-operativa/transportessecundarios/t2/sap` | `gestion-operativa.transportessecundarios.t2.sap` | `Backend\Controladores\CargueT2Controlador@sap` | `sesión`, `transportesecundario-index`, `transportesecundario-edit`, `web` |
| `/gestion-operativa/transportessecundarios/t2/marbetes` | `gestion-operativa.transportessecundarios.t2.marbetes` | `Backend\Controladores\CargueT2Controlador@marbetesRuta` | `sesión`, `transportesecundario-index`, `transportesecundario-edit`, `web` |
| `/gestion-operativa/transportessecundarios/t2/indicadores` | `gestion-operativa.transportessecundarios.t2.indicadores` | `Backend\Controladores\CargueT2Controlador@indicadores` | `sesión`, `transportesecundario-index`, `transportesecundario-edit`, `web` |
| `/gestion-operativa/transportessecundarios/t2/historial` | `gestion-operativa.transportessecundarios.t2.historial` | `Backend\Controladores\CargueT2Controlador@historial` | `sesión`, `transportesecundario-index`, `transportesecundario-edit`, `web` |
| `/cnfg-parametrizaciones/vehiculos` | `cnfg-parametrizaciones.vehiculos.index` | `Backend\Controladores\VehiculoControlador@index` | `sesión`, `vehiculo-index`, `web` |
| `/cnfg-parametrizaciones/vehiculos/create` | `cnfg-parametrizaciones.vehiculos.create` | `Backend\Controladores\VehiculoControlador@create` | `sesión`, `vehiculo-create`, `web` |
| `/cnfg-parametrizaciones/vehiculos/{vehiculo}/edit` | `cnfg-parametrizaciones.vehiculos.edit` | `Backend\Controladores\VehiculoControlador@edit` | `sesión`, `vehiculo-edit`, `web` |
| `/cnfg-parametrizaciones/vehiculos/getData` | `cnfg-parametrizaciones.vehiculos.getData` | `Backend\Controladores\VehiculoControlador@getData` | `sesión`, `vehiculo-index`, `web` |
| `/cnfg-parametrizaciones/vehiculos/trash` | `cnfg-parametrizaciones.vehiculos.trash` | `Backend\Controladores\VehiculoControlador@index` | `app-trash`, `sesión`, `vehiculo-index`, `web` |
| `/cnfg-parametrizaciones/incidentes` | `cnfg-parametrizaciones.incidentes.index` | `Backend\Controladores\IncidenteControlador@index` | `sesión`, `incidente-index`, `web` |
| `/cnfg-parametrizaciones/incidentes/create` | `cnfg-parametrizaciones.incidentes.create` | `Backend\Controladores\IncidenteControlador@create` | `sesión`, `incidente-create`, `web` |
| `/cnfg-parametrizaciones/incidentes/{incident}/edit` | `cnfg-parametrizaciones.incidentes.edit` | `Backend\Controladores\IncidenteControlador@edit` | `sesión`, `incidente-edit`, `web` |
| `/cnfg-parametrizaciones/incidentes/getData` | `cnfg-parametrizaciones.incidentes.getData` | `Backend\Controladores\IncidenteControlador@getData` | `sesión`, `incidente-index`, `web` |
| `/cnfg-parametrizaciones/incidentes/trash` | `cnfg-parametrizaciones.incidentes.trash` | `Backend\Controladores\IncidenteControlador@index` | `app-trash`, `sesión`, `incidente-index`, `web` |
| `/cnfg-parametrizaciones/tanqueos` | `cnfg-parametrizaciones.tanqueos.index` | `Backend\Controladores\TanqueoControlador@index` | `sesión`, `tanqueo-index`, `web` |
| `/cnfg-parametrizaciones/tanqueos/create` | `cnfg-parametrizaciones.tanqueos.create` | `Backend\Controladores\TanqueoControlador@create` | `sesión`, `tanqueo-create`, `web` |
| `/cnfg-parametrizaciones/tanqueos/{tanqueo}/edit` | `cnfg-parametrizaciones.tanqueos.edit` | `Backend\Controladores\TanqueoControlador@edit` | `sesión`, `tanqueo-edit`, `web` |
| `/cnfg-parametrizaciones/tanqueos/getData` | `cnfg-parametrizaciones.tanqueos.getData` | `Backend\Controladores\TanqueoControlador@getData` | `sesión`, `tanqueo-index`, `web` |
| `/cnfg-parametrizaciones/tanqueos/trash` | `cnfg-parametrizaciones.tanqueos.trash` | `Backend\Controladores\TanqueoControlador@index` | `app-trash`, `sesión`, `tanqueo-index`, `web` |
| `/cnfg-parametrizaciones/preoperacionales` | `cnfg-parametrizaciones.preoperacionales.index` | `Backend\Controladores\PreoperacionalControlador@index` | `sesión`, `preoperacional-index`, `web` |
| `/cnfg-parametrizaciones/preoperacionales/create` | `cnfg-parametrizaciones.preoperacionales.create` | `Backend\Controladores\PreoperacionalControlador@create` | `sesión`, `preoperacional-create`, `web` |
| `/cnfg-parametrizaciones/preoperacionales/{preoperacional}/edit` | `cnfg-parametrizaciones.preoperacionales.edit` | `Backend\Controladores\PreoperacionalControlador@edit` | `sesión`, `preoperacional-edit`, `web` |
| `/cnfg-parametrizaciones/preoperacionales/getData` | `cnfg-parametrizaciones.preoperacionales.getData` | `Backend\Controladores\PreoperacionalControlador@getData` | `sesión`, `preoperacional-index`, `web` |
| `/cnfg-parametrizaciones/preoperacionales/trash` | `cnfg-parametrizaciones.preoperacionales.trash` | `Backend\Controladores\PreoperacionalControlador@index` | `app-trash`, `sesión`, `preoperacional-index`, `web` |
| `/cnfg-parametrizaciones/preoperacionales/monitor` | `cnfg-parametrizaciones.preoperacionales.monitor` | `Backend\Controladores\PreoperacionalControlador@monitor` | `sesión` |
| `/cnfg-parametrizaciones/preoperacionales/monitor/data` | `cnfg-parametrizaciones.preoperacionales.monitor.data` | `Backend\Controladores\PreoperacionalControlador@monitorData` | `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `INCIDENTES` | `Backend/Modelos/Incidente` |
| `PREOPERACIONALES` | `Backend/Modelos/Preoperacional` |
| `T2_CONFIGURACION` | migración `2026_11_26_300001_create_cargue_t2_tables.php` |
| `T2_DIAS` | migración `2026_11_26_300001_create_cargue_t2_tables.php` |
| `T2_HISTORIAL` | migración `2026_11_26_300001_create_cargue_t2_tables.php` |
| `TANQUEOS` | `Backend/Modelos/Tanqueo` |
| `TRANSPORTES_SECUNDARIOS` | `Backend/Modelos/TransporteSecundario` |
| `VEHICULOS` | `Backend/Modelos/Vehiculo` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Controllers/Controller`, `Models/ModelWithSoftDeletes`, `Models/User`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Contratos/PlanCargueT2`, `Backend/Modelos/Empleador`, `Backend/Servicios/CargueT2/OrdenT2Servicio`, `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`, `vista nucleo.ui.alert`, `vista nucleo.ui.datatable.datatable-ajax`, `vista nucleo.ui.forms.buttons`, `vista nucleo.ui.modals.modal-import`, `vista nucleo.ui.modals.modal-withaction`
- **Otro módulo: Mantenimiento** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Servicios/Fuentes/Fuentes`
- **Otro módulo: Personal** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Tercero`, `Backend/Modelos/Turno`
- **Otro módulo: Tableros** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Controladores/DashboardControlador`

## Quién lo usa

- **Permisos**: `admin`, `dashboard-transportesecundario`, `transportesecundario-index`, `app-dashboard-transportesecundario`, `web`, `transportesecundario-create`, `transportesecundario-edit`, `transportesecundario-delete`, `app-trash`, `vehiculo-index`, `vehiculo-create`, `vehiculo-edit`, `vehiculo-delete`, `incidente-index`, `incidente-create`, `incidente-edit`, `incidente-delete`, `tanqueo-index`, `tanqueo-create`, `tanqueo-edit`, `tanqueo-delete`, `preoperacional-index`, `preoperacional-create`, `preoperacional-edit`, `preoperacional-delete`
- **Código fuera del módulo**: `app/Modulos/Mantenimiento/Backend/Eventos/Observadores/CorrectivosObserver.php`, `app/Modulos/Mantenimiento/Backend/Eventos/Observadores/LecturasObserver.php`, `app/Modulos/Mantenimiento/Backend/Eventos/Observadores/VehiculoObserver.php`, `app/Modulos/Mantenimiento/Backend/Servicios/Fuentes/Commands/SincronizarLecturas.php`, `app/Modulos/Mantenimiento/Backend/Servicios/Fuentes/Fuentes.php`, `app/Modulos/Mantenimiento/Proveedor/MantenimientoProveedor.php`, `app/Modulos/Mantenimiento/Pruebas/FuentesObserversTest.php`, `app/Nucleo/Backend/Controladores/Reportes/RptTiemposOperativosControlador.php`, `database/factories/TransporteSecundarioFactory.php`, `database/seeders/PreoperacionalesSeeder.php`, `database/seeders/TransporteSecundarioSeeder.php`

## Estructura

```
Backend/Controladores/                              7 archivos
Backend/Modelos/                                    5 archivos
Backend/Servicios/CargueT2/                         4 archivos
BaseDeDatos/Migraciones/                            6 archivos
Frontend/Estilos/                                   1 archivo
Frontend/Scripts/                                   1 archivo
Frontend/Vistas/cargue-t2/                          1 archivo
Frontend/Vistas/incidentes/                         4 archivos
Frontend/Vistas/preoperacionales/                   5 archivos
Frontend/Vistas/servicios/                          6 archivos
Frontend/Vistas/tanqueos/                           4 archivos
Frontend/Vistas/vehiculos/                          4 archivos
Proveedor/                                          1 archivo
Pruebas/                                            1 archivo
Rutas/                                              1 archivo
```

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.

### Control de rutas = Cargue T2 (dic-2026)

La pantalla **Operaciones › Transporte Terrestre › Control de rutas** (`/gestion-operativa/transportessecundarios/control`, mismo nombre de ruta de siempre) es ahora la réplica del Cargue T2 de la app Indega anterior (`src/frontend/components/t2/*`, ya retirada), con el estilo de OpForce, claro/oscuro y celular.

- **Archivos:** `Backend/Controladores/CargueT2Controlador.php` (solo valida y responde JSON), `Backend/Servicios/CargueT2/CargueT2Servicio.php` (todas las reglas), `Backend/Servicios/CargueT2/ComparativaSapT2.php`, `Frontend/Vistas/cargue-t2/pantalla.blade.php`, `Frontend/Scripts/cargue-t2.js`, `Frontend/Estilos/cargue-t2.css`, `Pruebas/CargueT2PantallaTest.php`.
- **Rutas nuevas** (prefijo `gestion-operativa/transportessecundarios/t2/`, nombres `gestion-operativa.transportessecundarios.t2.*`): `estado`, `horas`, `deshacer`, `limpiar`, `reiniciar`, `iniciar-base`, `tablero`, `base`, `copiar`, `excel/leer`, `excel`, `sap`, `indicadores`, `historial`, `opciones`.
- **Permisos** (los de transportessecundarios): ver = `transportesecundario-index` o `-edit` (el menú pide `-edit`); marcar, editar el día y reiniciar = `-edit` o `-create`; Opciones = `-delete` o rol admin/owner; guardar la base = admin, o también el supervisor si la opción «El supervisor puede guardar la base» está en Sí.
- **El día se arma solo:** al abrir la pantalla en la fecha operativa (`CargueT2Servicio::fechaOperativa`, opción «Fecha del tablero de hoy») se copia la configuración base. Ya no hay que subir el Excel cada día.
- **Se quitó el truco de 14:00 a 18:01** (`tableroDebeEstarVacio`) que vaciaba el tablero por la tarde. La pantalla de antes sigue en **`…/transportessecundarios/control-anterior`** (ruta `control-anterior`, con aviso «Versión anterior»), solo para consulta. Su «Reiniciar» y «Limpiar ruta» pasan ahora por el servicio y quedan en el historial.
- **Tablero:** columnas por andén con su %, rutas numeradas en orden de salida, colores sin iniciar / en proceso / despachada, horas y minutos, y los marbetes del turno por ruta («13 mbt · 8✓»). **Toque rápido** (se puede apagar; se guarda en el navegador): un toque marca el ingreso, otro la salida, con «Deshacer» durante 8 s (`CargueT2Servicio::deshacerMarca`). El «⋯» abre el detalle: horas a mano, quitar salida o ingreso, limpiar, marbetes por familia y la lista de los marbetes de la ruta (familia, pallet, productos, unidades, estado y armador; `GET t2/marbetes?ruta=`).
- **Días pasados:** solo lectura; «Corregir este día» habilita marcar y editar (queda en el historial). Días futuros: se puede dejar listo el orden.
- **Editor «Editar orden»:** arrastrar (computador) y ↑ ↓ / cambiar de andén (celular), agregar, quitar y renombrar andenes y rutas, «Usar la base», «Copiar el orden de ayer», «Copiar de esa fecha», deshacer, Excel de Tools (leer con PhpSpreadsheet en el servidor y descargar). Valida igual que el servicio antes de guardar; guarda en el día y/o como base.
- **Códigos que no parecen rutas** (`CargueT2Servicio::codigosSospechosos`: una ruta es «dígito opcional + 1-2 letras + 2 dígitos + viaje», p. ej. C06, P91-1, 3C06): se avisan en el tablero, el editor (botones «Quitar» / «Cambiar a C06») y Opciones (para la base). **No se borran solos**; lo decide el usuario.
- **SAP ↔ T2:** lee de solo lectura `IDG_MARBETES` / `IDG_FAMILIAS` (marbetes vivos del turno: no archivados ni cancelados) y los cruza con el mismo `OrdenT2Servicio::buscarRuta` que ordena la cola. No usa clases de Indega; sin esas tablas la pestaña lo dice. Solo aplica al día de hoy.
- **Tiempo real:** sin Reverb; la pantalla consulta `t2/estado` cada 15 s (solo si la pestaña está visible y no se está editando) y repinta solo si algo cambió; el reloj y el avance esperado corren en el navegador.
- **Indega no cambia:** sigue leyendo el tablero por el contrato `Nucleo/Backend/Contratos/PlanCargueT2` (sin cambios); la prueba `test_el_contrato_de_indega_ordena_con_el_tablero_guardado` lo comprueba.

### Relación con Indega (revisión 12-dic-2026)

- Indega usa el Cargue T2 por el contrato `PlanCargueT2`: ordena la cola de armado con el orden y el andén de cada ruta, **marca el ingreso** cuando un camión pasa a puerta (`CitasServicio`) y **la salida** cuando se cierra su manifiesto (`ManifiestosServicio`). Por eso el Control de rutas se llena solo cuando la bodega trabaja con citas y manifiestos.
- **Riesgo:** `ComparativaSapT2` (pestaña SAP ↔ T2 y `t2/marbetes`) lee las tablas de Indega **sin filtrar por bodega ni por fecha**. Con una segunda bodega se mezclan los marbetes. Además depende de columnas `MARB_*` sin contrato.
- `TRANSPORTES_SECUNDARIOS` no guarda vehículo ni conductor, y las placas de Indega no se cruzan con `VEHICULOS`: los preoperacionales, tanqueos e incidentes no se ligan a la ruta del día.
- Mapa completo y prioridades: [docs/modulos/mapa-indega-operacion.md](../../../docs/modulos/mapa-indega-operacion.md).
