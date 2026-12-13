<!-- auto:inicio · generado por scripts/docs/generar-readmes.php; no editar dentro de estas marcas -->
# Compras · Proveedores y catálogo · Facturación · Datos maestros

Proveedores, productos con precio por proveedor y envío de órdenes de compra a SAP. Prefacturas, lotes de facturación, contratos y tarifas de clientes. La información que comparten todos los procesos: empresas, gerencias, unidades de negocio, zonas y geografía.

| Capa | Dónde |
|---|---|
| Backend | `app/Modulos/Sistema/Organizacion/` |
| Frontend (pantallas) | `resources/views/modulos/sistema/organizacion/` |
| Rutas | `rutas.php` · 43 rutas |
| Base de datos | `database/migrations/sistema-organizacion/` |
| Menú | `config/areas.php` → `proveedores`, `config/areas.php` → `facturacion`, `config/areas.php` → `organizacion` |

## Pantallas

| Pantalla | URL | Para qué | Permiso |
|---|---|---|---|
| Proveedores | `/cnfg-organizacionales/proveedores` | Datos, NIT y contacto de cada proveedor. | — |
| Clientes | `/cnfg-organizacionales/clientes` |  | `cliente-index` |
| Empresas | `/cnfg-organizacionales/empleadores` | Empresas del grupo con su NIT y datos legales. | — |
| Gerencias | `/cnfg-organizacionales/gerencias` |  | — |
| Unidades de negocio | `/cnfg-organizacionales/unidadesnegocios` |  | — |

## Tablas

| Modelo | Tabla |
|---|---|
| `Cliente` | `CLIENTES` |
| `Empleador` | `EMPLEADORES` |
| `Gerencia` | `GERENCIAS` |
| `Proveedor` | `PROVEEDORES` |
| `UnidadNegocio` | `UNIDADESNEGOCIOS` |

## Contenido

- **Controladores:** `ClienteController`, `EmpleadorController`, `GerenciaController`, `ProveedorController`, `UnidadNegocioController`
- **Permisos que usa:** `app-trash`, `cliente-create,web`, `cliente-delete,web`, `cliente-edit,web`, `cliente-index`, `cliente-index,web`, `empleador-create,web`, `empleador-delete,web`, `empleador-edit,web`, `empleador-index,web`, `gerencia-create,web`, `gerencia-delete,web`, `gerencia-edit,web`, `gerencia-index,web`, `proveedor-create,web`, `proveedor-delete,web`, `proveedor-edit,web`, `proveedor-index,web`, `unidadnegocio-create,web`, `unidadnegocio-delete,web`, `unidadnegocio-edit,web`, `unidadnegocio-index,web`

<!-- auto:fin -->

## Notas del equipo

- Reglas de negocio, decisiones y pendientes de este módulo.
