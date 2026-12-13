# Base de datos: diagnóstico y normalización

EcoGestion usa PostgreSQL, esquema `siamotools`. Este documento cubre tres cosas: el estado de la base, lo que ya se corrigió de forma segura y lo que queda propuesto para hacerlo con calma.

## Convenciones

| Elemento | Regla | Ejemplo |
|---|---|---|
| Tabla | MAYÚSCULAS y plural. Las tablas de un módulo llevan prefijo de módulo. | `CMP_ORDENES`, `TIC_SOLICITUDES`, `INFRA_ACTAS` |
| Columna | Prefijo de 4 letras de la tabla, seguido de `_` y el nombre. | `TISO_TITULO`, `ACFI_SERIAL` |
| Llave primaria | `<PREF>_ID`, autoincremental. | `TISO_ID` |
| Llave foránea | Mismo nombre que la llave primaria a la que apunta. | `EMPL_ID`, `TERC_ID`, `PROV_ID` |
| Trazabilidad | `MigrationTrait::setTraza()` agrega estas columnas: `_CREADOPOR`, `_FECHACREADO`, `_MODIFICADOPOR`, `_FECHAMODIFICADO`, `_ELIMINADOPOR`, `_FECHAELIMINADO` (borrado lógico). | — |
| Migraciones | Una carpeta por proceso en `database/migrations/<proceso>-<subproceso>/`, cargadas por `ModulosServiceProvider`. | — |

Tablas de módulo de referencia:

* Compras: `CMP_*`
* TIC: `TIC_*`
* Infraestructura: `INFRA_*`
* Control de cargues FEMSA: `CC_*`

## Herramienta de diagnóstico

```bash
php artisan eco:bd-diagnostico                 # solo reporta, no cambia nada
php artisan eco:bd-diagnostico --json=diag.json
php artisan eco:bd-diagnostico --crear-indices # índices faltantes (CONCURRENTLY, sin bloquear)
php artisan eco:bd-diagnostico --crear-llaves  # llaves foráneas que no tienen huérfanos
```

El comando (`app/Modulos/Sistema/Configuracion/Commands/DiagnosticoBaseDatos.php`) revisa lo siguiente:

* Columnas `*_ID` que apuntan a otra tabla pero no tienen llave foránea. Para cada una cuenta los registros huérfanos, es decir, los que apuntan a algo que ya no existe.
* Columnas de relación sin índice.
* Relaciones con tipos distintos (`integer` contra `bigint`).
* Tablas sin llave primaria.

## Resultado del diagnóstico (base de pruebas, octubre 2026)

En el momento del diagnóstico la base tenía 130 tablas y 144 llaves foráneas.

| Hallazgo | Cantidad | Riesgo | Acción |
|---|---|---|---|
| Columnas de relación sin índice | 133 | Consultas y filtros lentos al crecer los datos | **Corregido** con la migración `nucleo/2026_10_28_200001_indices_y_llaves_de_relacion` |
| Relaciones sin llave foránea, módulos nuevos (Compras, TIC, Infraestructura) | 12 | Datos inconsistentes | **Corregido** en la misma migración |
| Relaciones sin llave foránea, tablas antiguas | 16 | Datos huérfanos | Propuesto (ver abajo) |
| Relaciones `integer` ↔ `bigint` | 113 | Ninguno funcional; es inconsistencia de diseño | Unificar a `bigint` cuando se toque cada tabla |
| Tablas sin llave primaria | 1 (`password_resets`, propia de Laravel) | Ninguno | No aplica |

La migración de corrección es segura por cuatro razones:

* No cambia datos ni tipos.
* Crea los índices con `CREATE INDEX CONCURRENTLY IF NOT EXISTS`, así que no bloquea tablas y se puede repetir.
* Crea las llaves como `NOT VALID`. Así protegen los registros nuevos sin revisar ni bloquear los existentes, y solo se validan si no hay huérfanos.
* Si un registro padre se borra, la referencia queda en `NULL` (`ON DELETE SET NULL`).

### Llaves foráneas pendientes en tablas antiguas

| Tabla.columna | Apunta a | Huérfanos en pruebas |
|---|---|---|
| `ZONAS.CLIE_ID` | `CLIENTES` | 500 |
| `CC_PERFILES_TEMPERATURAS.LOTE_ID` | `CC_LOTES` | 11 |
| `SERVICIOS.UNNE_ID` | `UNIDADESNEGOCIOS` | 3 |
| `RECURSOS.PROV_ID` | `PROVEEDORES` | 1 |
| `INVENTARIOS.{BODE_ID, PROD_ID, PROV_ID, TADO_ID}` | `BODEGAS`, `PRODUCTOS`, `PROVEEDORES`, `TALLASDOTACIONES` | 0 |
| `SALIDAS.{BODE_ID, PROD_ID, TADO_ID, TERC_ID}` | `BODEGAS`, `PRODUCTOS`, `TALLASDOTACIONES`, `TERCEROS` | 0 |
| `BODEGAS.EMPL_ID`, `PRODUCTOS.PRCA_ID`, `APUNTAMIENTOS.PFLO_ID`, `CC_NOVEDADES.TERC_ID` | `EMPLEADORES`, `PRODUCTOS_CATEGORIAS`, `PREFACTURAS_LOTES`, `TERCEROS` | 0 |

Para aplicarlas en producción:

1. Correr `php artisan eco:bd-diagnostico` en producción para ver los huérfanos reales.
2. Decidir con cada proceso qué hacer con los huérfanos: corregir la referencia o dejarla en `NULL`.
3. Correr `php artisan eco:bd-diagnostico --crear-llaves`. Solo agrega las relaciones que ya no tienen huérfanos.

## Propuestas de normalización (para planear, no aplicadas)

Estos cambios mueven datos o cambian modelos, así que deben hacerse uno por uno, con respaldo y con el proceso dueño.

1. **Un solo catálogo de productos.** Hoy hay tres catálogos:
   * `PRODUCTOS` (inventario y dotación)
   * `CMP_PRODUCTOS` (compras, con cuentas SAP)
   * `CC_PRODUCTOS` (cargues, con temperatura objetivo)

   Además, `CC_PRODUCTOS` usa la misma llave `PROD_ID` que `PRODUCTOS`, lo que confunde las relaciones.

   Propuesta: un maestro `PRODUCTOS` con categorías, más tablas de extensión por proceso: `CMP_PRODUCTOS_SAP` (1:1) y `CC_PRODUCTOS_FRIO` (1:1).
2. **Clientes duplicados.** `CC_CLIENTES` repite `CLIENTES` y además mezcla prefijos de columna (`CLIENTE_*` y `CLIE_*`). Propuesta: migrar a `CLIENTES` y dejar `CC_CLIENTES` como vista temporal.
3. **Vehículos duplicados.** `CC_VEHICULOS` repite `VEHICULOS` (placa, tipo, capacidad). Propuesta: un único `VEHICULOS`, con la planta como relación.
4. **Centros de costo.** `CMP_CENTROS` guarda cliente, contrato, unidad de negocio y proyecto como texto. Propuesta: referenciar `CENTROSCOSTOS`, `CLIENTESCONTRATOS` y `UNIDADESNEGOCIOS` por ID. Así los reportes de compras cruzan con facturación.
5. **Órdenes de compra.** `ORDENES_COMPRAS` (compras desde órdenes de trabajo de Activos) y `CMP_ORDENES` (módulo de Compras) son dos registros del mismo concepto. Propuesta: que Activos cree la orden en `CMP_ORDENES`, con `ORTR_ID` como origen, y dejar `ORDENES_COMPRAS` solo como histórico.
6. **Nombres de tabla.** Se mezclan dos estilos (`ORDENESSERVICIOS` frente a `ORDENES_TRABAJOS`). Propuesta: no renombrar tablas existentes, porque rompe consultas e informes, y usar siempre `_` en las tablas nuevas.
7. **Tipos de llave.** Al tocar una tabla, pasar sus `*_ID` de `integer` a `bigint` para que coincidan con su llave primaria.
