# Administrativa y Financiera · Facturación

> Módulo `Facturacion` · clave `facturacion` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Prefacturas, lotes de facturación, contratos y tarifas de clientes.

## Pantallas

Rutas GET del módulo (42 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/cnfg-organizacionales/clientescontratos` | `cnfg-organizacionales.clientescontratos.index` | `Backend\Controladores\ClienteContratoControlador@index` | `sesión`, `clientecontrato-index`, `web` |
| `/cnfg-organizacionales/clientescontratos/create` | `cnfg-organizacionales.clientescontratos.create` | `Backend\Controladores\ClienteContratoControlador@create` | `sesión`, `clientecontrato-create`, `web` |
| `/cnfg-organizacionales/clientescontratos/{clientescontrato}/edit` | `cnfg-organizacionales.clientescontratos.edit` | `Backend\Controladores\ClienteContratoControlador@edit` | `sesión`, `clientecontrato-edit`, `web` |
| `/cnfg-organizacionales/clientescontratos/getData` | `cnfg-organizacionales.clientescontratos.getData` | `Backend\Controladores\ClienteContratoControlador@getData` | `sesión`, `clientecontrato-index`, `web` |
| `/cnfg-organizacionales/clientescontratos/trash` | `cnfg-organizacionales.clientescontratos.trash` | `Backend\Controladores\ClienteContratoControlador@index` | `app-trash`, `sesión`, `clientecontrato-index`, `web` |
| `/cnfg-organizacionales/tarifas` | `cnfg-organizacionales.tarifas.index` | `Backend\Controladores\TarifaControlador@index` | `sesión`, `tarifa-index`, `web` |
| `/cnfg-organizacionales/tarifas/create` | `cnfg-organizacionales.tarifas.create` | `Backend\Controladores\TarifaControlador@create` | `sesión`, `tarifa-create`, `web` |
| `/cnfg-organizacionales/tarifas/{tarifa}/edit` | `cnfg-organizacionales.tarifas.edit` | `Backend\Controladores\TarifaControlador@edit` | `sesión`, `tarifa-edit`, `web` |
| `/cnfg-organizacionales/tarifas/getData` | `cnfg-organizacionales.tarifas.getData` | `Backend\Controladores\TarifaControlador@getData` | `sesión`, `tarifa-index`, `web` |
| `/cnfg-organizacionales/tarifas/trash` | `cnfg-organizacionales.tarifas.trash` | `Backend\Controladores\TarifaControlador@index` | `app-trash`, `sesión`, `tarifa-index`, `web` |
| `/prefacturacion/lotes` | `prefacturacion.lotes.index` | `Backend\Controladores\PrefacturaLoteControlador@index` | `sesión`, `prefactura-index`, `web` |
| `/prefacturacion/lotes/create` | `prefacturacion.lotes.create` | `Backend\Controladores\PrefacturaLoteControlador@create` | `sesión`, `prefactura-create`, `web` |
| `/prefacturacion/lotes/{lot}/edit` | `prefacturacion.lotes.edit` | `Backend\Controladores\PrefacturaLoteControlador@edit` | `sesión`, `prefactura-edit`, `web` |
| `/prefacturacion/lotes/getData` | `prefacturacion.lotes.getData` | `Backend\Controladores\PrefacturaLoteControlador@getData` | `sesión`, `prefactura-index`, `web` |
| `/prefacturacion/lotes/trash` | `prefacturacion.lotes.trash` | `Backend\Controladores\PrefacturaLoteControlador@index` | `app-trash`, `sesión`, `prefactura-index`, `web` |
| `/prefacturacion/lotes/search` | `prefacturacion.lotes.create.search` | `Backend\Controladores\PrefacturaLoteControlador@search` | `sesión` |
| `/prefacturacion/lotes/{id}/search` | `prefacturacion.lotes.edit.search` | `Backend\Controladores\PrefacturaLoteControlador@search` | `sesión` |
| `/prefacturacion/prefacturas` | `prefacturacion.prefacturas.index` | `Backend\Controladores\PrefacturaControlador@index` | `sesión`, `prefactura-index`, `web` |
| `/prefacturacion/prefacturas/getData` | `prefacturacion.prefacturas.getData` | `Backend\Controladores\PrefacturaControlador@getData` | `sesión`, `prefactura-index`, `web` |
| `/prefacturacion/prefacturas/{id}/prefacturar` | `prefacturacion.prefacturas.prefacturar` | `Backend\Controladores\PrefacturaControlador@prefacturar` | `sesión` |
| `/prefacturacion/prefacturas/{id}/sendEmailCliente` | `prefacturacion.prefacturas.sendEmailCliente` | `Backend\Controladores\PrefacturaControlador@sendEmailCliente` | `sesión` |
| `/prefacturacion/prefacturas/{id}/downloadDetailExcel` | `prefacturacion.prefacturas.downloadDetailExcel` | `Backend\Controladores\PrefacturaControlador@downloadDetailExcel` | `sesión` |
| `/prefacturacion/prefacturas/{id}/downloadSummaryPdf` | `prefacturacion.prefacturas.downloadSummaryPdf` | `Backend\Controladores\PrefacturaControlador@downloadSummaryPdf` | `sesión` |
| `/prefacturacion/prefacturas/{id}/{token}/{action}` | `prefacturacion.prefacturas.handleApprovalOrDenial` | `Backend\Controladores\PrefacturaControlador@handleApprovalOrDenial` | pública |

## Tablas

| Tabla | Dónde |
|---|---|
| `CLIENTESCONTRATOS` | `Backend/Modelos/ClienteContrato` |
| `PREFACTURAS` | `Backend/Modelos/Prefactura` |
| `PREFACTURAS_LOTES` | `Backend/Modelos/PrefacturaLote` |
| `PREFACTURAS_LINEAS` | `Backend/Modelos/PrefacturaLinea` (servicios de otros módulos, hoy la bodega de Indega) |
| `TARIFAS` | `Backend/Modelos/Tarifa` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Controllers/Controller`, `Models/ModelWithSoftDeletes`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Modelos/Cliente`, `Backend/Modelos/Empleador`, `Backend/Modelos/Proveedor`, `Backend/Modelos/UnidadMedida`, `Backend/Modelos/Zona`, `Bases/Event`, `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`, `vista nucleo.layouts.plane`, `vista nucleo.ui.datatable.datatable-ajax`, `vista nucleo.ui.forms.buttons`, `vista nucleo.ui.list-group-item`, `vista nucleo.ui.modals.modal-import`, `vista nucleo.ui.modals.modal-withaction`
- **Otro módulo: Agricola** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Apuntamiento`, `Backend/Modelos/OrdenRecurso`, `Backend/Modelos/OrdenServicio`, `Backend/Modelos/Recurso`, `Backend/Modelos/Servicio`
- **Otro módulo: Personal** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Cargo`
- **Otro módulo: Portal** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/ClienteToken`

## Quién lo usa

- **Permisos**: `clientecontrato-index`, `web`, `clientecontrato-create`, `clientecontrato-edit`, `clientecontrato-delete`, `app-trash`, `tarifa-index`, `tarifa-create`, `tarifa-edit`, `tarifa-delete`, `prefactura-index`, `prefactura-create`, `prefactura-edit`, `prefactura-delete`
- **Código fuera del módulo**: `app/Modulos/Agricola/Backend/Controladores/OrdenRecursoControlador.php`, `app/Modulos/Agricola/Backend/Controladores/OrdenServicioControlador.php`, `app/Modulos/Agricola/Backend/Modelos/Apuntamiento.php`, `app/Modulos/Agricola/Backend/Modelos/OrdenRecurso.php`, `app/Modulos/Agricola/Backend/Modelos/OrdenServicio.php`, `app/Modulos/Agricola/Backend/Modelos/Recurso.php`, `app/Modulos/Personal/Backend/Controladores/TarifaTerceroControlador.php`, `app/Modulos/Personal/Backend/Modelos/TarifaTerceroCliente.php`, `app/Modulos/Portal/Backend/Controladores/PortalModulosControlador.php`, `app/Nucleo/Backend/Controladores/Configuracion/TestControlador.php`, `app/Nucleo/Backend/Modelos/Cliente.php`, `app/Providers/EventServiceProvider.php`, `database/seeders/AgroSeeder.php`, `database/seeders/ClientesTableSeeder.php`, `database/seeders/PrefacturasSeeder.php`, `database/seeders/TarifasClientesSeeder.php`

## Estructura

```
Backend/Controladores/                              4 archivos
Backend/Correos/                                    1 archivo
Backend/Eventos/                                    3 archivos
Backend/Eventos/Escuchas/                           3 archivos
Backend/Modelos/                                    4 archivos
Backend/Servicios/                                  3 archivos
Backend/Validaciones/Reglas/                        3 archivos
BaseDeDatos/Migraciones/                            8 archivos
Frontend/Vistas/contratos/                          4 archivos
Frontend/Vistas/prefacturacion/lotes/               4 archivos
Frontend/Vistas/prefacturacion/prefacturas/         3 archivos
Frontend/Vistas/tarifas/                            5 archivos
Rutas/                                              1 archivo
```

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
