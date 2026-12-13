# Compras · Compras · Proveedores y catálogo

> Módulo `Compras` · clave `compras` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Solicitudes de compra, órdenes por proveedor, seguimiento con factura y ahorro. Proveedores, productos con precio por proveedor y envío de órdenes de compra a SAP.

## Pantallas

Rutas GET del módulo (39 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/compras/solicitudes/nueva` | `compras.solicitudes.create` | `Backend\Controladores\SolicitudesControlador@create` | `sesión` |
| `/compras/mis-solicitudes` | `compras.solicitudes.mine` | `Backend\Controladores\SolicitudesControlador@mine` | `sesión` |
| `/compras/tablero` | `compras.tablero` | `Backend\Controladores\SolicitudesControlador@tablero` | `sesión` |
| `/compras/solicitudes/{solicitud}` | `compras.solicitudes.show` | `Backend\Controladores\SolicitudesControlador@show` | `sesión` |
| `/compras/archivos/{archivo}` | `compras.archivos.show` | `Backend\Controladores\SolicitudesControlador@archivo` | `sesión` |
| `/compras/ordenes` | `compras.ordenes.index` | `Backend\Controladores\OrdenesControlador@index` | `sesión` |
| `/compras/ordenes/{orden}` | `compras.ordenes.show` | `Backend\Controladores\OrdenesControlador@show` | `sesión` |
| `/compras/ordenes/items/{item}/factura` | `compras.ordenes.factura` | `Backend\Controladores\OrdenesControlador@factura` | `sesión` |
| `/compras/sap` | `compras.sap.index` | `Backend\Controladores\SapControlador@index` | `sesión` |
| `/compras/ordenes/{orden}/sap` | `compras.sap.documento` | `Backend\Controladores\SapControlador@documento` | `sesión` |
| `/compras/productos` | `compras.productos.index` | `Backend\Controladores\CatalogoControlador@productos` | `sesión` |
| `/compras/productos/buscar` | `compras.productos.buscar` | `Backend\Controladores\CatalogoControlador@buscar` | `sesión` |
| `/compras/productos/plantilla` | `compras.productos.plantilla` | `Backend\Controladores\CatalogoControlador@plantilla` | `sesión` |
| `/compras/centros` | `compras.centros.index` | `Backend\Controladores\CatalogoControlador@centros` | `sesión` |
| `/compras/configuracion` | `compras.configuracion` | `Backend\Controladores\CatalogoControlador@configuracion` | `sesión` |
| `/compras/reportes` | `compras.reportes` | `Backend\Controladores\ReportesControlador@index` | `sesión` |
| `/compras/reportes/excel` | `compras.reportes.excel` | `Backend\Controladores\ReportesControlador@excel` | `sesión` |
| `/compras/historial` | `compras.historial` | `Backend\Controladores\ReportesControlador@historial` | `sesión` |
| `/compras/historial/csv` | `compras.historial.csv` | `Backend\Controladores\ReportesControlador@historialCsv` | `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `CMP_ARCHIVOS` | `Backend/Modelos/Archivo` |
| `CMP_CENTROS` | `Backend/Modelos/Centro` |
| `CMP_CONFIGURACION` | `Backend/Modelos/Configuracion` |
| `CMP_CUADROS` | `Backend/Modelos/Cuadro` |
| `CMP_NOTAS` | `Backend/Modelos/Nota` |
| `CMP_ORDENES` | `Backend/Modelos/Orden` |
| `CMP_PRECIOS` | `Backend/Modelos/Precio` |
| `CMP_PRODUCTOS` | `Backend/Modelos/Producto` |
| `CMP_SAP_ENVIOS` | `Backend/Modelos/EnvioSap` |
| `CMP_SOLICITUDES` | `Backend/Modelos/Solicitud` |
| `CMP_SOLICITUDES_ITEMS` | `Backend/Modelos/Item` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Integraciones/Sap/Sap`, `Integraciones/Sap/SapException`, `Models/ModelWithSoftDeletes`, `Models/User`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Contratos/FuenteAvisos`, `Backend/Modelos/Empleador`, `Backend/Modelos/Proveedor`, `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`, `vista nucleo::navegacion.partials.alerts`, `vista nucleo::navegacion.partials.chart`, `vista nucleo::navegacion.partials.kpi`, `vista nucleo::navegacion.partials.periodo`
- **Otro módulo: Indicadores** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Servicios/AreaMetricsServicio`, `Backend/Servicios/PeriodoServicio`

## Quién lo usa

- **Permisos**: ninguno en rutas
- **Código fuera del módulo**: `app/Modulos/Indicadores/Backend/Servicios/AreaMetricsServicio.php`, `app/Modulos/Indicadores/Backend/Servicios/Metas/FuentesKpi.php`

## Estructura

```
Backend/Comandos/                                   1 archivo
Backend/Controladores/                              5 archivos
Backend/Correos/                                    1 archivo
Backend/Modelos/                                    11 archivos
Backend/Servicios/                                  5 archivos
Backend/Trabajos/                                   1 archivo
BaseDeDatos/Migraciones/                            3 archivos
Frontend/Scripts/                                   1 archivo
Frontend/Vistas/                                    3 archivos
Frontend/Vistas/catalogo/                           3 archivos
Frontend/Vistas/mail/                               1 archivo
Frontend/Vistas/ordenes/                            2 archivos
Frontend/Vistas/partials/                           3 archivos
Frontend/Vistas/sap/                                1 archivo
Frontend/Vistas/solicitudes/                        3 archivos
Proveedor/                                          1 archivo
Rutas/                                              1 archivo
```

## Notas del equipo

- Documento completo: [docs/modulos/compras.md](../../../docs/modulos/compras.md) y [SAP](../../../docs/integraciones/sap.md).
- Reglas de negocio en `Services/Compras.php`; indicadores en `Services/ComprasMetricas.php`; envío a SAP en `Services/EnviosSap.php` + `Jobs/EnviarOrdenSap.php` (conector en `app/Integraciones/Sap`).
