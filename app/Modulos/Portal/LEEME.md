# Clientes · INDEGA · FEMSA · SANIMAX

> Módulo `Portal` · clave `portal` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Coca-Cola FEMSA: cargue y descargue, rutas, armado de pedidos, marbetes e indicadores. Cargues en plantas Amagá y Sibaté: bultos, temperaturas, pausas y novedades.

## Pantallas

Rutas GET del módulo (5 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/clientes/{cliente}` | `eco.clientes.show` | `Backend\Controladores\ClientesControlador@show` | `sesión` |
| `/clientes/{cliente}/app/{app}` | `eco.clientes.app` | `Backend\Controladores\ClientesControlador@app` | `sesión` |
| `/clientes/{cliente}/portal/{modulo}` | `eco.clientes.modulo` | `Backend\Controladores\PortalModulosControlador@show` | `sesión` |
| `/clientes/{cliente}/portal/prefacturas/{id}/{tipo}` | `eco.clientes.documento` | `Backend\Controladores\PortalModulosControlador@documento` | `sesión` |
| `/clientes/{cliente}/configurar` | `eco.clientes.configurar` | `Backend\Controladores\PortalModulosControlador@configurar` | `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `CLIENTES_TOKENS` | `Backend/Modelos/ClienteToken` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Integraciones/Firebase/Firebase`, `Integraciones/Indega/IndegaClient`, `Models/ModelWithSoftDeletes`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Modelos/Cliente`, `Backend/Modelos/ClientePortal`, `Backend/Servicios/Navegacion/AreaMenuServicio`, `vista nucleo.layouts.menu`, `vista nucleo::navegacion.partials.alerts`, `vista nucleo::navegacion.partials.chart`, `vista nucleo::navegacion.partials.kpi`, `vista nucleo::navegacion.partials.periodo`, `vista nucleo::navegacion.partials.recent`
- **Otro módulo: Facturacion** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/ClienteContrato`, `Backend/Modelos/Prefactura`, `Backend/Modelos/Tarifa`, `Backend/Servicios/PrefacturaExcelServicio`, `Backend/Servicios/PrefacturaPdfServicio`
- **Otro módulo: Indicadores** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Servicios/AreaMetricsServicio`

## Quién lo usa

- **Permisos**: ninguno en rutas
- **Código fuera del módulo**: `app/Modulos/Facturacion/Backend/Controladores/PrefacturaControlador.php`, `app/Modulos/Facturacion/Backend/Correos/PrefacturaEnabledMail.php`, `app/Nucleo/Backend/Controladores/Configuracion/PortalClienteControlador.php`, `app/Nucleo/Backend/Servicios/Navegacion/AreaMenuServicio.php`, `app/Nucleo/Frontend/Vistas/configuracion/portales/form.blade.php`, `app/Nucleo/Frontend/Vistas/configuracion/portales/index.blade.php`

## Estructura

```
Backend/Controladores/                              2 archivos
Backend/Modelos/                                    1 archivo
Backend/Servicios/                                  2 archivos
Frontend/Vistas/                                    5 archivos
Frontend/Vistas/modulos/                            3 archivos
Rutas/                                              1 archivo
```

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
