# Gestión Humana · Personal

> Módulo `Personal` · clave `personal` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Empleados, cargos, grupos, turnos, periodos de nómina y documentos del personal.

## Pantallas

Rutas GET del módulo (66 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/cnfg-organizacionales/grupos` | `cnfg-organizacionales.grupos.index` | `Backend\Controladores\GrupoControlador@index` | `sesión`, `grupo-index`, `web` |
| `/cnfg-organizacionales/grupos/create` | `cnfg-organizacionales.grupos.create` | `Backend\Controladores\GrupoControlador@create` | `sesión`, `grupo-create`, `web` |
| `/cnfg-organizacionales/grupos/{grupo}/edit` | `cnfg-organizacionales.grupos.edit` | `Backend\Controladores\GrupoControlador@edit` | `sesión`, `grupo-edit`, `web` |
| `/cnfg-organizacionales/turnos` | `cnfg-organizacionales.turnos.index` | `Backend\Controladores\TurnoControlador@index` | `sesión`, `turno-index`, `web` |
| `/cnfg-organizacionales/turnos/create` | `cnfg-organizacionales.turnos.create` | `Backend\Controladores\TurnoControlador@create` | `sesión`, `turno-create`, `web` |
| `/cnfg-organizacionales/turnos/{turno}/edit` | `cnfg-organizacionales.turnos.edit` | `Backend\Controladores\TurnoControlador@edit` | `sesión`, `turno-edit`, `web` |
| `/cnfg-organizacionales/periodos` | `cnfg-organizacionales.periodos.index` | `Backend\Controladores\PeriodoControlador@index` | `sesión`, `periodo-index`, `web` |
| `/cnfg-organizacionales/periodos/create` | `cnfg-organizacionales.periodos.create` | `Backend\Controladores\PeriodoControlador@create` | `sesión`, `periodo-create`, `web` |
| `/cnfg-organizacionales/periodos/{periodo}/edit` | `cnfg-organizacionales.periodos.edit` | `Backend\Controladores\PeriodoControlador@edit` | `sesión`, `periodo-edit`, `web` |
| `/cnfg-organizacionales/periodosnominas` | `cnfg-organizacionales.periodosnominas.index` | `Backend\Controladores\PeriodoNominaControlador@index` | `sesión`, `periodonomina-index`, `web` |
| `/cnfg-organizacionales/periodosnominas/create` | `cnfg-organizacionales.periodosnominas.create` | `Backend\Controladores\PeriodoNominaControlador@create` | `sesión`, `periodonomina-create`, `web` |
| `/cnfg-organizacionales/periodosnominas/{periodosnomina}/edit` | `cnfg-organizacionales.periodosnominas.edit` | `Backend\Controladores\PeriodoNominaControlador@edit` | `sesión`, `periodonomina-edit`, `web` |
| `/cnfg-organizacionales/terceros` | `cnfg-organizacionales.terceros.index` | `Backend\Controladores\TerceroControlador@index` | `sesión`, `tercero-index`, `web` |
| `/cnfg-organizacionales/terceros/create` | `cnfg-organizacionales.terceros.create` | `Backend\Controladores\TerceroControlador@create` | `sesión`, `tercero-create`, `web` |
| `/cnfg-organizacionales/terceros/{tercero}/edit` | `cnfg-organizacionales.terceros.edit` | `Backend\Controladores\TerceroControlador@edit` | `sesión`, `tercero-edit`, `web` |
| `/cnfg-organizacionales/terceros/getData` | `cnfg-organizacionales.terceros.getData` | `Backend\Controladores\TerceroControlador@getData` | `sesión`, `tercero-index`, `web` |
| `/cnfg-organizacionales/terceros/trash` | `cnfg-organizacionales.terceros.trash` | `Backend\Controladores\TerceroControlador@index` | `app-trash`, `sesión`, `tercero-index`, `web` |
| `/cnfg-organizacionales/cargos` | `cnfg-organizacionales.cargos.index` | `Backend\Controladores\CargoControlador@index` | `sesión`, `cargo-index`, `web` |
| `/cnfg-organizacionales/cargos/create` | `cnfg-organizacionales.cargos.create` | `Backend\Controladores\CargoControlador@create` | `sesión`, `cargo-create`, `web` |
| `/cnfg-organizacionales/cargos/{cargo}/edit` | `cnfg-organizacionales.cargos.edit` | `Backend\Controladores\CargoControlador@edit` | `sesión`, `cargo-edit`, `web` |
| `/cnfg-organizacionales/cargos/getData` | `cnfg-organizacionales.cargos.getData` | `Backend\Controladores\CargoControlador@getData` | `sesión`, `cargo-index`, `web` |
| `/cnfg-organizacionales/cargos/trash` | `cnfg-organizacionales.cargos.trash` | `Backend\Controladores\CargoControlador@index` | `app-trash`, `sesión`, `cargo-index`, `web` |
| `/cnfg-organizacionales/tarifasterceros` | `cnfg-organizacionales.tarifasterceros.index` | `Backend\Controladores\TarifaTerceroControlador@index` | `sesión`, `tarifatercero-index`, `web` |
| `/cnfg-organizacionales/tarifasterceros/create` | `cnfg-organizacionales.tarifasterceros.create` | `Backend\Controladores\TarifaTerceroControlador@create` | `sesión`, `tarifatercero-create`, `web` |
| `/cnfg-organizacionales/tarifasterceros/{id}` | `cnfg-organizacionales.tarifasterceros.show` | `Backend\Controladores\TarifaTerceroControlador@show` | `sesión` |
| `/cnfg-organizacionales/tarifasterceros/{id}/edit` | `cnfg-organizacionales.tarifasterceros.edit` | `Backend\Controladores\TarifaTerceroControlador@edit` | `sesión`, `tarifatercero-edit`, `web` |
| `/cnfg-organizacionales/tarifasterceros/getData` | `cnfg-organizacionales.tarifasterceros.getData` | `Backend\Controladores\TarifaTerceroControlador@getData` | `sesión`, `tarifatercero-index`, `web` |
| `/cnfg-organizacionales/tarifasterceros/trash` | `cnfg-organizacionales.tarifasterceros.trash` | `Backend\Controladores\TarifaTerceroControlador@index` | `app-trash`, `sesión`, `tarifatercero-index`, `web` |
| `/cnfg-organizacionales/tarifasterceros/getTarifas/{fecha}/{clienteId}/{contratoId?}` | `cnfg-organizacionales.tarifasterceros.getTarifas` | `Backend\Controladores\TarifaTerceroControlador@getTarifas` | `sesión` |
| `/cnfg-organizacionales/documentos` | `cnfg-organizacionales.documentos.index` | `Backend\Controladores\DocumentoControlador@index` | `sesión`, `documento-index`, `web` |
| `/cnfg-organizacionales/documentos/create` | `cnfg-organizacionales.documentos.create` | `Backend\Controladores\DocumentoControlador@create` | `sesión`, `documento-create`, `web` |
| `/cnfg-organizacionales/documentos/{documento}/edit` | `cnfg-organizacionales.documentos.edit` | `Backend\Controladores\DocumentoControlador@edit` | `sesión`, `documento-edit`, `web` |
| `/cnfg-organizacionales/documentos/getData` | `cnfg-organizacionales.documentos.getData` | `Backend\Controladores\DocumentoControlador@getData` | `sesión`, `documento-index`, `web` |
| `/cnfg-organizacionales/documentos/trash` | `cnfg-organizacionales.documentos.trash` | `Backend\Controladores\DocumentoControlador@index` | `app-trash`, `sesión`, `documento-index`, `web` |

## Tablas

| Tabla | Dónde |
|---|---|
| `ASISTENCIASEMPLEADOS` | `Backend/Modelos/AsistenciaEmpleado` |
| `CARGOS` | `Backend/Modelos/Cargo` |
| `DOCUMENTOS` | `Backend/Modelos/Documento` |
| `GRUPOS` | `Backend/Modelos/Grupo` |
| `PERIODOS` | `Backend/Modelos/Periodo` |
| `PERIODOSNOMINAS` | `Backend/Modelos/PeriodoNomina` |
| `TARIFASTERCEROS` | `Backend/Modelos/TarifaTercero` |
| `TARIFASTERCEROS_CLIENTES` | `Backend/Modelos/TarifaTerceroCliente` |
| `TARIFASTERCEROS_GRUPOS` | `Backend/Modelos/TarifaTerceroGrupo` |
| `TERCEROS` | `Backend/Modelos/Tercero` |
| `TURNOS` | `Backend/Modelos/Turno` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Controllers/Controller`, `Models/ModelWithSoftDeletes`, `Models/User`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Modelos/Cliente`, `Backend/Modelos/Empleador`, `Backend/Modelos/UnidadNegocio`, `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`, `vista nucleo.ui.datatable.datatable`, `vista nucleo.ui.datatable.datatable-ajax`, `vista nucleo.ui.datatable.datatable-export`, `vista nucleo.ui.forms.buttons`, `vista nucleo.ui.forms.input`, `vista nucleo.ui.list-group-item`, `vista nucleo.ui.modals.modal-delete`, `vista nucleo.ui.modals.modal-form`, `vista nucleo.ui.modals.modal-import`, `vista nucleo.ui.modals.modal-withaction`, `vista nucleo.ui.panel`
- **Otro módulo: Activos** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/ActivoFicha`
- **Otro módulo: Agricola** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Apuntamiento`
- **Otro módulo: Facturacion** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/ClienteContrato`
- **Otro módulo: Logistica** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/TiempoServicio`

## Quién lo usa

- **Permisos**: `grupo-index`, `web`, `grupo-create`, `grupo-edit`, `grupo-delete`, `turno-index`, `turno-create`, `turno-edit`, `turno-delete`, `periodo-index`, `periodo-create`, `periodo-edit`, `periodo-delete`, `periodonomina-index`, `periodonomina-create`, `periodonomina-edit`, `periodonomina-delete`, `tercero-index`, `tercero-create`, `tercero-edit`, `tercero-delete`, `app-trash`, `cargo-index`, `cargo-create`, `cargo-edit`, `cargo-delete`, `tarifatercero-index`, `tarifatercero-create`, `tarifatercero-edit`, `tarifatercero-delete`, `documento-index`, `documento-create`, `documento-edit`, `documento-delete`
- **Código fuera del módulo**: `app/Models/User.php`, `app/Modulos/Activos/Backend/Controladores/ActivoFichaControlador.php`, `app/Modulos/Activos/Backend/Controladores/ActivoFichaDocumentoControlador.php`, `app/Modulos/Activos/Backend/Controladores/OrdenTrabajoControlador.php`, `app/Modulos/Activos/Backend/Controladores/OrdenTrabajoDocumentoControlador.php`, `app/Modulos/Activos/Backend/Modelos/ActivoFicha.php`, `app/Modulos/Activos/Backend/Modelos/ActivoFichaDocumento.php`, `app/Modulos/Activos/Backend/Modelos/OrdenTrabajo.php`, `app/Modulos/Activos/Backend/Modelos/OrdenTrabajoDocumento.php`, `app/Modulos/Agricola/Backend/Controladores/ApuntamientoControlador.php`, `app/Modulos/Agricola/Backend/Controladores/OrdenServicioControlador.php`, `app/Modulos/Agricola/Backend/Modelos/Apuntamiento.php`, `app/Modulos/Agricola/Backend/Modelos/OrdenPlaneacion.php`, `app/Modulos/Agricola/Backend/Modelos/OrdenServicio.php`, `app/Modulos/Cargues/Backend/Controladores/CcAsistenciaJornadaCargueControlador.php`, `app/Modulos/Cargues/Backend/Controladores/CcCargueAuxiliarControlador.php`, `app/Modulos/Cargues/Backend/Controladores/CcCargueControlador.php`, `app/Modulos/Cargues/Backend/Controladores/CcLoteControlador.php`, `app/Modulos/Cargues/Backend/Controladores/CcMonitorCarguesControlador.php`, `app/Modulos/Cargues/Backend/Controladores/CcNovedadControlador.php`, `app/Modulos/Cargues/Backend/Controladores/CcPausaCargueControlador.php`, `app/Modulos/Cargues/Backend/Controladores/CcTerceroPlantaControlador.php`, `app/Modulos/Cargues/Backend/Modelos/CcNovedadAuxiliar.php`, `app/Modulos/Cargues/Backend/Modelos/CcTerceroPlanta.php`, `app/Modulos/Facturacion/Backend/Controladores/TarifaControlador.php`, `app/Modulos/Facturacion/Backend/Modelos/Tarifa.php`, `app/Modulos/Indega/Backend/Controladores/Panel/PersonalControlador.php`, `app/Modulos/Indega/Backend/Controladores/Piso/AccesoControlador.php`, `app/Modulos/Indega/Backend/Modelos/Personal.php`, `app/Modulos/Indega/Backend/Servicios/Operacion/PersonalPisoServicio.php`, `app/Modulos/Infraestructura/Backend/Controladores/ActasControlador.php`, `app/Modulos/Infraestructura/Backend/Controladores/EquiposControlador.php`, `app/Modulos/Infraestructura/Backend/Modelos/Acta.php`, `app/Modulos/Inventario/Backend/Controladores/SalidaControlador.php`, `app/Modulos/Inventario/Backend/Modelos/Salida.php`, `app/Modulos/Logistica/Backend/Controladores/TiempoServicioControlador.php`, `app/Modulos/Logistica/Backend/Modelos/TiempoServicio.php`, `app/Modulos/Tramites/Backend/Controladores/TramiteAutorizadorControlador.php`, `app/Modulos/Tramites/Backend/Controladores/TramiteRadicadoControlador.php`, `app/Modulos/Tramites/Backend/Modelos/TramiteAutorizador.php`, `app/Modulos/Tramites/Backend/Modelos/TramiteRadicado.php`, `app/Modulos/Transporte/Backend/Controladores/IncidenteControlador.php`, `app/Modulos/Transporte/Backend/Controladores/PreoperacionalControlador.php`, `app/Modulos/Transporte/Backend/Controladores/TransporteSecundarioControlador.php`, `app/Nucleo/Backend/Controladores/Organizacion/EmpleadorControlador.php`, `app/Nucleo/Backend/Controladores/Reportes/RptRendimientosControlador.php`, `app/Nucleo/Backend/Controladores/Seguridad/UserControlador.php`, `app/Nucleo/Backend/Modelos/Empleador.php`, `database/factories/ActivoFichaDocumentoFactory.php`, `database/factories/ApuntamientoFactory.php`, `database/factories/TerceroFactory.php`, `database/factories/TiempoServicioFactory.php`, `database/factories/TramiteRadicadoFactory.php`, `database/seeders/ActivosFichasDatosAdicionalesTableSeeder.php`, `database/seeders/AgroSeeder.php`, `database/seeders/CcTercerosPlantasSeeder.php`, `database/seeders/GruposTableSeeder.php`, `database/seeders/PeriodosNominasTableSeeder.php`, `database/seeders/PeriodosTableSeeder.php`, `database/seeders/TarifasClientesSeeder.php`, `database/seeders/TurnosTableSeeder.php`

## Estructura

```
Backend/Controladores/                              8 archivos
Backend/Eventos/Observadores/                       1 archivo
Backend/Modelos/                                    11 archivos
BaseDeDatos/Migraciones/                            17 archivos
Frontend/Vistas/cargos/                             4 archivos
Frontend/Vistas/documentos/                         4 archivos
Frontend/Vistas/grupos/                             4 archivos
Frontend/Vistas/periodos/                           4 archivos
Frontend/Vistas/periodos-nomina/                    4 archivos
Frontend/Vistas/tarifas-terceros/                   7 archivos
Frontend/Vistas/terceros/                           4 archivos
Frontend/Vistas/turnos/                             4 archivos
Rutas/                                              1 archivo
```

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
