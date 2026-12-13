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
| Relaciones sin llave foránea, tablas antiguas | 16 | Datos huérfanos | **Corregido** (ver «Normalización de diciembre de 2026») |
| Relaciones `integer` ↔ `bigint` | 113 | Ninguno funcional; es inconsistencia de diseño | Unificar a `bigint` cuando se toque cada tabla |
| Tablas sin llave primaria | 1 (`password_resets`, propia de Laravel) | Ninguno | No aplica |

La migración de corrección es segura por cuatro razones:

* No cambia datos ni tipos.
* Crea los índices con `CREATE INDEX CONCURRENTLY IF NOT EXISTS`, así que no bloquea tablas y se puede repetir.
* Crea las llaves como `NOT VALID`. Así protegen los registros nuevos sin revisar ni bloquear los existentes, y solo se validan si no hay huérfanos.
* Si un registro padre se borra, la referencia queda en `NULL` (`ON DELETE SET NULL`).

## Normalización de diciembre de 2026 (antes de la entrega)

Se comparó una copia de producción (respaldo del 27-oct más todas las migraciones) con una base montada desde
cero (`migrate --seed`). Tenían las mismas 234 tablas y los mismos índices; lo que faltaba se corrigió con dos
migraciones de `database/migrations/nucleo/`:

| Migración | Qué hace |
|---|---|
| `2026_12_13_000001_igualar_produccion_con_migraciones` | `CC_NOVEDADES.TERC_ID` pasa de `bigint` sin llave a `integer` con llave hacia `TERCEROS`; la traza de `CC_PLANTAS` queda obligatoria y sus únicos toman el nombre actual. En producción esas piezas existían antes de sus migraciones, que las habían saltado. |
| `2026_12_13_000002_llaves_e_indices_faltantes` | 29 llaves foráneas que faltaban (Inventario, Salidas, Productos, Apuntamientos, Indega, TIC, Infraestructura, Control fluvial…) y 106 índices en columnas de relación. Mismo método seguro de la migración de octubre: `CONCURRENTLY`, llaves `NOT VALID` que se validan solo sin huérfanos (si los hay, avisa al migrar). |

Resultado, verificado en la copia de producción y en la base nueva:

* Producción y una instalación desde cero quedan con **el mismo esquema** (columnas, índices y restricciones).
* **0** relaciones sin llave foránea y **0** llaves foráneas sin índice; todas las llaves validadas.
* Las 16 llaves «pendientes en tablas antiguas» del diagnóstico de octubre ya existen y están validadas
  (`CC_PERFILES_TEMPERATURAS.LOTE_ID` desapareció con la reestructuración de perfiles).
* Se dejan como están, a propósito: 138 llaves `bigint` → `integer` (cambiarlas reescribe tablas grandes y no
  tiene efecto funcional), las 25 tablas en minúscula de Laravel y del paquete de permisos, y `password_resets`
  sin llave primaria (propia de Laravel).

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
