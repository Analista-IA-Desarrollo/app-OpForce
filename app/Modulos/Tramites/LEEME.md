# Gestión Humana · Trámites

> Módulo `Tramites` · clave `tramites` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Solicitudes internas con flujo de aprobación: incapacidades, anticipos, inspecciones…

## Pantallas

Rutas GET del módulo (44 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/workflows/tramites` | `workflows.tramites.index` | `Backend\Controladores\TramiteControlador@index` | `sesión`, `tramite-index`, `web` |
| `/workflows/tramites/create` | `workflows.tramites.create` | `Backend\Controladores\TramiteControlador@create` | `sesión`, `tramite-create`, `web` |
| `/workflows/tramites/{id}` | `workflows.tramites.show` | `Backend\Controladores\TramiteControlador@show` | `sesión` |
| `/workflows/tramites/{id}/edit` | `workflows.tramites.edit` | `Backend\Controladores\TramiteControlador@edit` | `sesión`, `tramite-edit`, `web` |
| `/workflows/tramites/getData` | `workflows.tramites.getData` | `Backend\Controladores\TramiteControlador@getData` | `sesión`, `tramite-index`, `web` |
| `/workflows/tramitesfases` | `workflows.tramitesfases.index` | `Backend\Controladores\TramiteFaseControlador@index` | `sesión`, `tramitefase-index`, `web` |
| `/workflows/tramitesfases/create` | `workflows.tramitesfases.create` | `Backend\Controladores\TramiteFaseControlador@create` | `sesión`, `tramitefase-create`, `web` |
| `/workflows/tramitesfases/{tramitesfas}/edit` | `workflows.tramitesfases.edit` | `Backend\Controladores\TramiteFaseControlador@edit` | `sesión`, `tramitefase-edit`, `web` |
| `/workflows/tramitesfases/getData` | `workflows.tramitesfases.getData` | `Backend\Controladores\TramiteFaseControlador@getData` | `sesión`, `tramitefase-index`, `web` |
| `/workflows/tramitescampos` | `workflows.tramitescampos.index` | `Backend\Controladores\TramiteCampoControlador@index` | `sesión`, `tramitecampo-index`, `web` |
| `/workflows/tramitescampos/create` | `workflows.tramitescampos.create` | `Backend\Controladores\TramiteCampoControlador@create` | `sesión`, `tramitecampo-create`, `web` |
| `/workflows/tramitescampos/{tramitescampo}/edit` | `workflows.tramitescampos.edit` | `Backend\Controladores\TramiteCampoControlador@edit` | `sesión`, `tramitecampo-edit`, `web` |
| `/workflows/tramitescampos/getData` | `workflows.tramitescampos.getData` | `Backend\Controladores\TramiteCampoControlador@getData` | `sesión`, `tramitecampo-index`, `web` |
| `/workflows/tramites/fase/{fase}/campos/getDataJson` | `workflows.tramitesfases.tramitescampos.getDataJson` | `Backend\Controladores\TramiteCampoControlador@getDataJson` | `sesión` |
| `/workflows/tramitesautorizadores` | `workflows.tramitesautorizadores.index` | `Backend\Controladores\TramiteAutorizadorControlador@index` | `sesión`, `tramiteautorizador-index`, `web` |
| `/workflows/tramitesautorizadores/create` | `workflows.tramitesautorizadores.create` | `Backend\Controladores\TramiteAutorizadorControlador@create` | `sesión`, `tramiteautorizador-create`, `web` |
| `/workflows/tramitesautorizadores/{tramitesautorizador}/edit` | `workflows.tramitesautorizadores.edit` | `Backend\Controladores\TramiteAutorizadorControlador@edit` | `sesión`, `tramiteautorizador-edit`, `web` |
| `/workflows/tramitesautorizadores/getData` | `workflows.tramitesautorizadores.getData` | `Backend\Controladores\TramiteAutorizadorControlador@getData` | `sesión`, `tramiteautorizador-index`, `web` |
| `/workflows/tramitesdatos` | `workflows.tramitesdatos.index` | `Backend\Controladores\TramiteDatoControlador@index` | `sesión`, `tramitedato-index` |
| `/workflows/tramitesdatos/getData` | `workflows.tramitesdatos.getData` | `Backend\Controladores\TramiteDatoControlador@getData` | `sesión`, `tramitedato-index` |
| `/workflows/tramitesdatos/{dato}/file` | `workflows.tramitesdatos.downloadFile` | `Backend\Controladores\TramiteDatoControlador@downloadFile` | `sesión` |
| `/workflows/tramitesradicados` | `workflows.tramitesradicados.index` | `Backend\Controladores\TramiteRadicadoControlador@index` | `sesión`, `tramiteradicado-index`, `web` |
| `/workflows/tramitesradicados/create` | `workflows.tramitesradicados.create` | `Backend\Controladores\TramiteRadicadoControlador@create` | `sesión`, `tramiteradicado-create`, `web` |
| `/workflows/tramitesradicados/{id}` | `workflows.tramitesradicados.show` | `Backend\Controladores\TramiteRadicadoControlador@show` | `sesión` |
| `/workflows/tramitesradicados/{id}/edit` | `workflows.tramitesradicados.edit` | `Backend\Controladores\TramiteRadicadoControlador@edit` | `sesión`, `tramiteradicado-edit`, `web` |
| `/workflows/tramitesradicados/getData` | `workflows.tramitesradicados.getData` | `Backend\Controladores\TramiteRadicadoControlador@getData` | `sesión`, `tramiteradicado-index`, `web` |

## Tablas

| Tabla | Dónde |
|---|---|
| `TRAMITES` | `Backend/Modelos/Tramite` |
| `TRAMITESAUTORIZADORES` | `Backend/Modelos/TramiteAutorizador` |
| `TRAMITESCAMPOS` | `Backend/Modelos/TramiteCampo` |
| `TRAMITESDATOS` | `Backend/Modelos/TramiteDato` |
| `TRAMITESFASES` | `Backend/Modelos/TramiteFase` |
| `TRAMITESRADICADOS` | `Backend/Modelos/TramiteRadicado` |
| `TRAMITESRADICADOS_HISTORICOFASES` | `Backend/Modelos/TramiteRadicadoHistoricoFase` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Controllers/Controller`, `Models/ModelWithSoftDeletes`, `Models/Role`, `Models/Scopes/TramiteRadicadoAddSelectScope`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Modelos/Empleador`, `Bases/Event`, `Concerns/MigrationTrait`, `vista nucleo.cartas.letter`, `vista nucleo.layouts.menu`, `vista nucleo.ui.alert`, `vista nucleo.ui.datatable.datatable-ajax`, `vista nucleo.ui.forms.buttons`, `vista nucleo.ui.forms.input`, `vista nucleo.ui.lib.datatable`, `vista nucleo.ui.list-group-item`, `vista nucleo.ui.modals.modal-form`, `vista nucleo.ui.modals.modal-withaction`, `vista nucleo.ui.panel`
- **Otro módulo: Personal** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Tercero`

## Quién lo usa

- **Permisos**: `tramite-index`, `web`, `tramite-create`, `tramite-edit`, `tramite-delete`, `tramitefase-index`, `tramitefase-create`, `tramitefase-edit`, `tramitefase-delete`, `tramitecampo-index`, `tramitecampo-create`, `tramitecampo-edit`, `tramitecampo-delete`, `tramiteautorizador-index`, `tramiteautorizador-create`, `tramiteautorizador-edit`, `tramiteautorizador-delete`, `tramitedato-index`, `tramitedato-create`, `tramiteradicado-edit`, `tramitedato-edit`, `tramitedato-delete`, `tramiteradicado-index`, `tramiteradicado-create`, `tramiteradicado-delete`
- **Código fuera del módulo**: `app/Modulos/Mantenimiento/Backend/Eventos/Escuchas/ChecklistMontacargasFinalizado.php`, `app/Modulos/Mantenimiento/Backend/Eventos/Observadores/TramiteFaseObserver.php`, `app/Modulos/Mantenimiento/Backend/Servicios/Fuentes/Fuentes.php`, `app/Modulos/Mantenimiento/Proveedor/MantenimientoProveedor.php`, `app/Modulos/Mantenimiento/Pruebas/FuentesObserversTest.php`, `app/Nucleo/Backend/Controladores/Configuracion/TestControlador.php`, `app/Nucleo/Backend/Controladores/Reportes/RptTramitesControlador.php`, `app/Providers/EventServiceProvider.php`, `database/seeders/TramitesIncapacidadesSeeder.php`, `database/seeders/TramitesInspeccionMontacargasSeeder.php`, `database/seeders/TramitesInspeccionMotobombasSeeder.php`, `database/seeders/TramitesInspeccionTractoresSeeder.php`, `database/seeders/TramitesOrdenComprasSeeder.php`, `database/seeders/TramitesSeeder.php`, `database/seeders/TramitesSeederAnticipoCensantia.php`, `database/seeders/TramitesSeederBase.php`, `database/seeders/TramitesSeederIncapacidadAccLab.php`

## Estructura

```
Backend/Controladores/                              6 archivos
Backend/Correos/                                    1 archivo
Backend/Eventos/                                    1 archivo
Backend/Eventos/Escuchas/                           1 archivo
Backend/Modelos/                                    7 archivos
Backend/Servicios/                                  1 archivo
BaseDeDatos/Migraciones/                            9 archivos
Frontend/Vistas/tramites/                           5 archivos
Frontend/Vistas/tramitesautorizadores/              4 archivos
Frontend/Vistas/tramitescampos/                     4 archivos
Frontend/Vistas/tramitesdatos/                      4 archivos
Frontend/Vistas/tramitesfases/                      4 archivos
Frontend/Vistas/tramitesradicados/                  8 archivos
Rutas/                                              1 archivo
```

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
