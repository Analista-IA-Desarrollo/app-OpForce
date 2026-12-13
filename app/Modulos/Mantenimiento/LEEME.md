# Administrativa y Financiera · Mantenimiento

> Módulo `Mantenimiento` · clave `mantenimiento` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Un solo maestro de mantenimiento de maquinaria, flota e instalaciones: embarcaciones, motores, buses, montacargas, tractores, guadañas, plantas, aires e instalaciones con su plan, sus órdenes y su hoja de vida.

**Sin equipos de TI.** Los computadores, portátiles, impresoras, servidores y equipos de red, y su mantenimiento, viven solo en Tecnología › Infraestructura (Inventario TI, `/tecnologia/inventario` y `/tecnologia/inventario/mantenimientos`, tabla `INFRA_MANTENIMIENTOS`).

## Pantallas

Rutas GET del módulo (44 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/mantenimiento` | `mtto.tablero` | `Backend\Controladores\TableroControlador@index` | `sesión` |
| `/mantenimiento/buscar` | `mtto.buscar` | `Backend\Controladores\EquiposControlador@buscar` | `sesión` |
| `/mantenimiento/equipos` | `mtto.equipos.index` | `Backend\Controladores\EquiposControlador@index` | `sesión` |
| `/mantenimiento/equipos/{equipo}` | `mtto.equipos.show` | `Backend\Controladores\EquiposControlador@show` | `sesión` |
| `/mantenimiento/equipos/{equipo}/pdf` | `mtto.equipos.pdf` | `Backend\Controladores\EquiposControlador@pdf` | `sesión` |
| `/mantenimiento/ordenes` | `mtto.ordenes.index` | `Backend\Controladores\OrdenesControlador@index` | `sesión` |
| `/mantenimiento/ordenes/{orden}` | `mtto.ordenes.show` | `Backend\Controladores\OrdenesControlador@show` | `sesión` |
| `/mantenimiento/ordenes/{orden}/foto/{archivo}` | `mtto.ordenes.foto` | `Backend\Controladores\OrdenesControlador@foto` | `sesión` |
| `/mantenimiento/lecturas` | `mtto.lecturas.index` | `Backend\Controladores\LecturasControlador@index` | `sesión` |
| `/mantenimiento/requerimientos` | `mtto.requerimientos.index` | `Backend\Controladores\RequerimientosControlador@index` | `sesión` |
| `/mantenimiento/requerimientos/{programacion}/solicitar` | `mtto.requerimientos.solicitar` | `Backend\Controladores\RequerimientosControlador@solicitar` | `sesión` |
| `/mantenimiento/responsables` | `mtto.responsables.index` | `Backend\Controladores\RequerimientosControlador@responsables` | `sesión` |
| `/mantenimiento/reportes` | `mtto.reportes.index` | `Backend\Controladores\ReportesControlador@index` | `sesión` |
| `/mantenimiento/reportes/excel` | `mtto.reportes.excel` | `Backend\Controladores\ReportesControlador@excel` | `sesión` |
| `/mantenimiento/reportes/pdf` | `mtto.reportes.pdf` | `Backend\Controladores\ReportesControlador@pdf` | `sesión` |
| `/mantenimiento/equipos/nuevo` | `mtto.equipos.create` | `Backend\Controladores\EquiposControlador@create` | `sesión`, `mantenimiento-gestionar`, `mantenimiento-admin` |
| `/mantenimiento/equipos/varias` | `mtto.equipos.varias` | `Backend\Controladores\EquiposControlador@varias` | `sesión`, `mantenimiento-gestionar`, `mantenimiento-admin` |
| `/mantenimiento/equipos/{equipo}/editar` | `mtto.equipos.edit` | `Backend\Controladores\EquiposControlador@edit` | `sesión`, `mantenimiento-gestionar`, `mantenimiento-admin` |
| `/mantenimiento/ordenes/nueva` | `mtto.ordenes.create` | `Backend\Controladores\OrdenesControlador@create` | `sesión`, `mantenimiento-gestionar`, `mantenimiento-admin` |
| `/mantenimiento/repuestos/buscar` | `mtto.repuestos.buscar` | `Backend\Controladores\OrdenesControlador@repuestos` | `sesión`, `mantenimiento-gestionar`, `mantenimiento-admin` |
| `/mantenimiento/biblioteca` | `mtto.biblioteca.index` | `Backend\Controladores\BibliotecaControlador@index` | `sesión`, `mantenimiento-admin` |

## Tablas

| Tabla | Dónde |
|---|---|
| `MTTO_ALIAS` | `Backend/Modelos/Alias` |
| `MTTO_ESPECIFICACIONES` | `Backend/Modelos/Especificacion` |
| `MTTO_LECTURAS` | `Backend/Modelos/Lectura` |
| `MTTO_PLANES` | `Backend/Modelos/Plan` |
| `MTTO_PROGRAMACION` | `Backend/Modelos/Programacion` |
| `MTTO_RESPONSABLES` | `Backend/Modelos/Responsable` |
| `MTTO_TIPOS` | `Backend/Modelos/Tipo` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Middleware/ValidarArchivosSubidos`, `Models/ModelWithSoftDeletes`, `Models/User`, `Providers/RouteServiceProvider`
- **Núcleo**: `Backend/Contratos/EquiposMantenimiento`, `Backend/Contratos/FuenteAvisos`, `Backend/Contratos/ImportadorExcel`, `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`, `vista nucleo.ui.lib.chartjs`, `vista nucleo.ui.lib.select2`, `vista nucleo::carga-masiva.boton`
- **Otro módulo: Activos** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/ActivoFicha`, `Backend/Modelos/ActivoGrupo`, `Backend/Modelos/MantenimientoInsumo`, `Backend/Modelos/OrdenTrabajo`
- **Otro módulo: Agricola** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Apuntamiento`
- **Otro módulo: Fluvial** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/TiempoFluvial`, `Backend/Modelos/TiempoFluvialIndisponibilidad`
- **Otro módulo: Tramites** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Eventos/TramiteRadicadoFinish`, `Backend/Modelos/TramiteDato`, `Backend/Modelos/TramiteRadicado`, `Backend/Modelos/TramiteRadicadoHistoricoFase`
- **Otro módulo: Transporte** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Incidente`, `Backend/Modelos/Preoperacional`, `Backend/Modelos/Tanqueo`, `Backend/Modelos/Vehiculo`

## Quién lo usa

- **Permisos**: `mantenimiento-gestionar`, `mantenimiento-admin`
- **Código fuera del módulo**: `app/Modulos/Activos/Backend/Modelos/ActivoFicha.php`, `app/Modulos/Activos/Backend/Modelos/OrdenTrabajo.php`, `app/Modulos/Agricola/Backend/Controladores/ApuntamientoControlador.php`, `app/Modulos/Indicadores/Backend/Servicios/AreaMetricsServicio.php`, `app/Modulos/Transporte/Backend/Controladores/VehiculoControlador.php`, `config/cargas_masivas.php`

## Fuera de la carpeta del módulo

- Configuración: `config/mantenimiento.php` (config/ no se mueve)

## Estructura

```
Backend/Comandos/                                   2 archivos
Backend/Controladores/                              8 archivos
Backend/Controladores/Concerns/                     1 archivo
Backend/Correos/                                    1 archivo
Backend/Eventos/Escuchas/                           1 archivo
Backend/Eventos/Observadores/                       4 archivos
Backend/Middleware/                                 1 archivo
Backend/Modelos/                                    7 archivos
Backend/Servicios/                                  9 archivos
Backend/Servicios/Apoyo/                            1 archivo
Backend/Servicios/Fuentes/                          2 archivos
Backend/Servicios/Fuentes/Commands/                 2 archivos
Backend/Validaciones/                               3 archivos
BaseDeDatos/Migraciones/                            6 archivos
Frontend/Estilos/                                   1 archivo
Frontend/Scripts/                                   1 archivo
Frontend/Vistas/biblioteca/                         1 archivo
Frontend/Vistas/correos/                            1 archivo
Frontend/Vistas/equipos/                            6 archivos
Frontend/Vistas/lecturas/                           1 archivo
Frontend/Vistas/ordenes/                            3 archivos
Frontend/Vistas/partials/                           5 archivos
Frontend/Vistas/reportes/                           2 archivos
Frontend/Vistas/requerimientos/                     2 archivos
Frontend/Vistas/tablero/                            1 archivo
Proveedor/                                          1 archivo
Pruebas/                                            6 archivos
Rutas/                                              1 archivo
```

## Notas del equipo

- Documento completo (usuarios y mantenedores): [docs/modulos/mantenimiento.md](../../../docs/modulos/mantenimiento.md). Biblioteca: [docs/modulos/mantenimiento-biblioteca.md](../../../docs/modulos/mantenimiento-biblioteca.md).
- Estilos y utilidades de pantalla: `resources/css/modulos/administrativa/mantenimiento.css` y `resources/js/modulos/administrativa/mantenimiento.js`, incrustados por `partials/recursos.blade.php` (sin compilar, nada en `public/`).
- Fotos y actas de las OT: `storage/app/mantenimiento/ot/{ORTR_ID}/`, servidas por `mtto.ordenes.foto` (con sesión y permiso).
- **TI fuera de Mantenimiento (dic-2026, limpieza del área de TI):** sin área «Tecnología» en los filtros; la biblioteca ya no trae los tipos `computador`, `portatil`, `impresora` ni `servidor` (ni sus campos); `mantenimiento:importar-equipos` ya no toma equipos de `INFRA_ESPECIFICACIONES`. Los equipos de grupos con `ACGR_TECNOLOGIA` quedan fuera de las consultas, alertas, correo diario, programador, OT automáticas, reportes y del selector de grupo (`EquiposServicio::gruposTecnologia()` / `sinTecnologia()`). La migración `2026_12_06_c00001_retirar_ti_de_mantenimiento` borra (lógico) esos tipos y sus plantillas y quita tipo y rutinas a los equipos de TI; no se tocó `2026_10_31_300001` ni el grupo TI, que sigue usando Infraestructura.

## Pedir a compras y responsables

- **Responsables** (`/mantenimiento/responsables`, tabla `MTTO_RESPONSABLES`): uno o varios usuarios por equipo o por grupo de activos (rotación). Los asignan compras y mantenimiento (gestionar/admin); un responsable puede sumar compañeros a sus equipos. El responsable de la ficha del activo (TERC_ID ↔ cédula) sigue contando.
- **Avisos**: cuando una rutina de un equipo (no de TI) entra en «Próximo» o «Vencido», sus responsables reciben un aviso en la campana (`AvisosMantenimientoFuente`) y en el correo diario; compras y mantenimiento ven un aviso con cuántos mantenimientos faltan por pedir.
- **Pedir a compras** (`/mantenimiento/requerimientos`): el botón abre la solicitud de compra **ya llena** (repuestos del plan, observación con el equipo, la rutina, cuánto falta y las tareas, prioridad alta si está vencido y fecha requerida). Mantenimiento la deja en la sesión `compras.prefill`; Compras no conoce a Mantenimiento. La solicitud queda ligada a la rutina (`CMP_SOLICITUDES.SOLI_ORIGEN = 'MANTENIMIENTO'`, `SOLI_ORIGENID = MTPR_ID`) y todos los responsables ven su avance (En compras → Con el proveedor → Recibido) y la última respuesta de compras.
- **El tiempo corre solo**: al cerrar la OT o con «Ya se hizo» (fecha y lectura), la rutina vuelve a contar desde ahí y calcula el próximo; la solicitud anterior queda en el ciclo pasado.
- **Quién entra al módulo**: permisos de mantenimiento, compras (gestionar/admin) o ser responsable de algún equipo (`Backend/Middleware/AccesoMantenimiento`). El plan de un equipo lo ajustan mantenimiento, compras y sus responsables.
