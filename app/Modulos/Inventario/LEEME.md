# Administrativa y Financiera · Dotación e Inventario

> Módulo `Inventario` · clave `inventario` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Entradas, entregas de dotación, bodegas, productos y tallas.

## Pantallas

Rutas GET del módulo (53 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/cnfg-dotacion/bodegas` | `cnfg-dotacion.bodegas.index` | `Backend\Controladores\BodegaControlador@index` | `sesión`, `bodega-index`, `web` |
| `/cnfg-dotacion/bodegas/create` | `cnfg-dotacion.bodegas.create` | `Backend\Controladores\BodegaControlador@create` | `sesión`, `bodega-create`, `web` |
| `/cnfg-dotacion/bodegas/{bodega}/edit` | `cnfg-dotacion.bodegas.edit` | `Backend\Controladores\BodegaControlador@edit` | `sesión`, `bodega-edit`, `web` |
| `/cnfg-dotacion/bodegas/getData` | `cnfg-dotacion.bodegas.getData` | `Backend\Controladores\BodegaControlador@getData` | `sesión`, `bodega-index`, `web` |
| `/cnfg-dotacion/bodegas/getByProduct` | `cnfg-dotacion.bodegas.getByProduct` | `Backend\Controladores\BodegaControlador@getByProduct` | `sesión` |
| `/cnfg-dotacion/tallasdotaciones` | `cnfg-dotacion.tallasdotaciones.index` | `Backend\Controladores\TallaDotacionControlador@index` | `sesión`, `talladotacion-index`, `web` |
| `/cnfg-dotacion/tallasdotaciones/create` | `cnfg-dotacion.tallasdotaciones.create` | `Backend\Controladores\TallaDotacionControlador@create` | `sesión`, `talladotacion-create`, `web` |
| `/cnfg-dotacion/tallasdotaciones/{tallasdotación}/edit` | `cnfg-dotacion.tallasdotaciones.edit` | `Backend\Controladores\TallaDotacionControlador@edit` | `sesión`, `talladotacion-edit`, `web` |
| `/cnfg-dotacion/tallasdotaciones/getData` | `cnfg-dotacion.tallasdotaciones.getData` | `Backend\Controladores\TallaDotacionControlador@getData` | `sesión`, `talladotacion-index`, `web` |
| `/cnfg-dotacion/tallasdotaciones/getByProductBodega` | `cnfg-dotacion.tallasdotaciones.getByProductBodega` | `Backend\Controladores\TallaDotacionControlador@getByProductBodega` | `sesión` |
| `/cnfg-dotacion/productoscategorias` | `cnfg-dotacion.productoscategorias.index` | `Backend\Controladores\ProductoCategoriaControlador@index` | `sesión`, `productocategoria-index`, `web` |
| `/cnfg-dotacion/productoscategorias/create` | `cnfg-dotacion.productoscategorias.create` | `Backend\Controladores\ProductoCategoriaControlador@create` | `sesión`, `productocategoria-create`, `web` |
| `/cnfg-dotacion/productoscategorias/{productoscategoria}/edit` | `cnfg-dotacion.productoscategorias.edit` | `Backend\Controladores\ProductoCategoriaControlador@edit` | `sesión`, `productocategoria-edit`, `web` |
| `/cnfg-dotacion/productoscategorias/getData` | `cnfg-dotacion.productoscategorias.getData` | `Backend\Controladores\ProductoCategoriaControlador@getData` | `sesión`, `productocategoria-index`, `web` |
| `/cnfg-dotacion/productos` | `cnfg-dotacion.productos.index` | `Backend\Controladores\ProductoControlador@index` | `sesión`, `producto-index`, `web` |
| `/cnfg-dotacion/productos/create` | `cnfg-dotacion.productos.create` | `Backend\Controladores\ProductoControlador@create` | `sesión`, `producto-create`, `web` |
| `/cnfg-dotacion/productos/{producto}/edit` | `cnfg-dotacion.productos.edit` | `Backend\Controladores\ProductoControlador@edit` | `sesión`, `producto-edit`, `web` |
| `/cnfg-dotacion/productos/getData` | `cnfg-dotacion.productos.getData` | `Backend\Controladores\ProductoControlador@getData` | `sesión`, `producto-index`, `web` |
| `/cnfg-dotacion/inventarios` | `cnfg-dotacion.inventarios.index` | `Backend\Controladores\InventarioControlador@index` | `sesión`, `inventario-index`, `web` |
| `/cnfg-dotacion/inventarios/create` | `cnfg-dotacion.inventarios.create` | `Backend\Controladores\InventarioControlador@create` | `sesión`, `inventario-create`, `web` |
| `/cnfg-dotacion/inventarios/{inventario}/edit` | `cnfg-dotacion.inventarios.edit` | `Backend\Controladores\InventarioControlador@edit` | `sesión`, `inventario-edit`, `web` |
| `/cnfg-dotacion/inventarios/getData` | `cnfg-dotacion.inventarios.getData` | `Backend\Controladores\InventarioControlador@getData` | `sesión`, `inventario-index`, `web` |
| `/cnfg-dotacion/salidas` | `cnfg-dotacion.salidas.index` | `Backend\Controladores\SalidaControlador@index` | `sesión`, `salida-index`, `web` |
| `/cnfg-dotacion/salidas/create` | `cnfg-dotacion.salidas.create` | `Backend\Controladores\SalidaControlador@create` | `sesión`, `salida-create`, `web` |
| `/cnfg-dotacion/salidas/{salida}/edit` | `cnfg-dotacion.salidas.edit` | `Backend\Controladores\SalidaControlador@edit` | `sesión`, `salida-edit`, `web` |
| `/cnfg-dotacion/salidas/getData` | `cnfg-dotacion.salidas.getData` | `Backend\Controladores\SalidaControlador@getData` | `sesión`, `salida-index`, `web` |
| `/cnfg-dotacion/subbodegas` | `cnfg-dotacion.subbodegas.index` | `Backend\Controladores\SubbodegaControlador@index` | `sesión`, `subbodega-index`, `web` |
| `/cnfg-dotacion/subbodegas/create` | `cnfg-dotacion.subbodegas.create` | `Backend\Controladores\SubbodegaControlador@create` | `sesión`, `subbodega-create`, `web` |
| `/cnfg-dotacion/subbodegas/{subbodega}/edit` | `cnfg-dotacion.subbodegas.edit` | `Backend\Controladores\SubbodegaControlador@edit` | `sesión`, `subbodega-edit`, `web` |
| `/cnfg-dotacion/subbodegas/getData` | `cnfg-dotacion.subbodegas.getData` | `Backend\Controladores\SubbodegaControlador@getData` | `sesión`, `subbodega-index`, `web` |
| `/cnfg-dotacion/salidas/soportes/{salida}` | `cnfg-dotacion.soportes.build` | `Backend\Controladores\SalidaControlador@buildPdf` | `sesión` |

## Tablas

| Tabla | Dónde |
|---|---|
| `BODEGAS` | `Backend/Modelos/Bodega` |
| `INVENTARIOS` | `Backend/Modelos/Inventario` |
| `PRODUCTOS` | `Backend/Modelos/Producto` |
| `PRODUCTOS_CATEGORIAS` | `Backend/Modelos/ProductoCategoria` |
| `SALIDAS` | `Backend/Modelos/Salida` |
| `SUBBODEGAS` | `Backend/Modelos/Subbodega` |
| `TALLASDOTACIONES` | `Backend/Modelos/TallaDotacion` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Controllers/Controller`, `Http/Middleware/ValidarArchivosSubidos`, `Models/ModelWithSoftDeletes`, `Models/User`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Modelos/Empleador`, `Backend/Modelos/Proveedor`, `Bases/Job`, `Concerns/MigrationTrait`, `vista nucleo.cartas.letter`, `vista nucleo.layouts.menu`, `vista nucleo.ui.datatable.datatable-ajax`, `vista nucleo.ui.forms.buttons`, `vista nucleo.ui.forms.input`, `vista nucleo.ui.modals.modal-import`, `vista nucleo.ui.modals.modal-withaction`
- **Otro módulo: Personal** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Tercero`

## Quién lo usa

- **Permisos**: `bodega-index`, `web`, `bodega-create`, `bodega-edit`, `bodega-delete`, `talladotacion-index`, `talladotacion-create`, `talladotacion-edit`, `talladotacion-delete`, `productocategoria-index`, `productocategoria-create`, `productocategoria-edit`, `productocategoria-delete`, `producto-index`, `producto-create`, `producto-edit`, `producto-delete`, `inventario-index`, `inventario-create`, `inventario-edit`, `inventario-delete`, `salida-index`, `salida-create`, `salida-edit`, `salida-delete`, `subbodega-index`, `subbodega-create`, `subbodega-edit`, `subbodega-delete`
- **Código fuera del módulo**: `app/Nucleo/Backend/Controladores/Reportes/RptDotacionesControlador.php`, `database/factories/InventarioFactory.php`, `database/seeders/DotacionesTableSeeder.php`, `database/seeders/MarkInventariosAsNotifiedSeeder.php`, `database/seeders/SubbodegaSeeder.php`

## Estructura

```
Backend/Comandos/                                   1 archivo
Backend/Controladores/                              7 archivos
Backend/Correos/                                    1 archivo
Backend/Modelos/                                    7 archivos
Backend/Servicios/                                  1 archivo
Backend/Trabajos/                                   5 archivos
BaseDeDatos/Migraciones/                            13 archivos
Frontend/Vistas/bodegas/                            4 archivos
Frontend/Vistas/inventarios/                        5 archivos
Frontend/Vistas/productos/                          6 archivos
Frontend/Vistas/productoscategorias/                4 archivos
Frontend/Vistas/salidas/                            4 archivos
Frontend/Vistas/salidas/soportes/                   1 archivo
Frontend/Vistas/subbodegas/                         4 archivos
Frontend/Vistas/tallasdotaciones/                   4 archivos
Rutas/                                              1 archivo
```

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
