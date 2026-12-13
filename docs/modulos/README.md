# Módulos

Cada módulo tiene su `LEEME.md` junto al código, con sus pantallas, rutas, tablas, permisos y notas del equipo (secciones automáticas con `php scripts/orden/generar-leeme.php <Modulo>`). La tabla se arma desde esos LEEME con `php scripts/docs/generar-indice-modulos.php`.

Documentos ampliados de los módulos grandes: [Compras](compras.md) · [Tecnología](tecnologia.md) · [Plataforma TI](plataforma-ti.md) · [Indega](indega.md) ([WMS de punta a punta](wms-indega.md), [mapa con Transporte, Cargues y Logística](mapa-indega-operacion.md), [día completo](indega-dia-completo.md), [inventario WMS](indega-inventario.md), [simulación](indega-simulacion.md)) · [Tesorería](tesoreria.md) · [Mantenimiento](mantenimiento.md) · [Control fluvial](control-fluvial.md) · [Integración SAP](../integraciones/sap.md).

<!-- auto:inicio -->
| Proceso | Módulo | Código | Pantallas GET | Rutas | Tablas |
|---|---|---|---|---|---|
| Administrativa y Financiera | [Activos y Mantenimiento](../../app/Modulos/Activos/LEEME.md) | `app/Modulos/Activos` | 34 | 59 | 9 |
| Administrativa y Financiera | [Dotación e Inventario](../../app/Modulos/Inventario/LEEME.md) | `app/Modulos/Inventario` | 31 | 53 | 7 |
| Administrativa y Financiera | [Facturación](../../app/Modulos/Facturacion/LEEME.md) | `app/Modulos/Facturacion` | 24 | 42 | 5 |
| Administrativa y Financiera | [Mantenimiento](../../app/Modulos/Mantenimiento/LEEME.md) | `app/Modulos/Mantenimiento` | 18 | 39 | 6 |
| Analitica | [Tableros](../../app/Modulos/Tableros/LEEME.md) | `app/Modulos/Tableros` | 0 | 0 | 0 |
| Analítica | [Centro de Indicadores](../../app/Modulos/Indicadores/LEEME.md) | `app/Modulos/Indicadores` | 6 | 9 | 2 |
| Clientes | [INDEGA · FEMSA](../../app/Modulos/Indega/LEEME.md) | `app/Modulos/Indega` | 54 | 201 | 31 |
| Clientes | [INDEGA · FEMSA · SANIMAX](../../app/Modulos/Portal/LEEME.md) | `app/Modulos/Portal` | 5 | 5 | 1 |
| Compras | [Compras · Proveedores y catálogo](../../app/Modulos/Compras/LEEME.md) | `app/Modulos/Compras` | 20 | 38 | 11 |
| Gestión Financiera | [Tesorería](../../app/Modulos/Tesoreria/LEEME.md) | `app/Modulos/Tesoreria` | 18 | 43 | 6 |
| Gestión Humana | [Personal](../../app/Modulos/Personal/LEEME.md) | `app/Modulos/Personal` | 34 | 66 | 11 |
| Gestión Humana | [Trámites](../../app/Modulos/Tramites/LEEME.md) | `app/Modulos/Tramites` | 26 | 44 | 7 |
| Operaciones | [Agrícola](../../app/Modulos/Agricola/LEEME.md) | `app/Modulos/Agricola` | 36 | 70 | 7 |
| Operaciones | [Cargue y Descargue](../../app/Modulos/Logistica/LEEME.md) | `app/Modulos/Logistica` | 16 | 20 | 1 |
| Operaciones | [Control de Cargues](../../app/Modulos/Cargues/LEEME.md) | `app/Modulos/Cargues` | 83 | 159 | 21 |
| Operaciones | [Transporte Fluvial](../../app/Modulos/ControlFluvial/LEEME.md) | `app/Modulos/ControlFluvial` | 28 | 54 | 14 |
| Operaciones | [Transporte Fluvial](../../app/Modulos/Fluvial/LEEME.md) | `app/Modulos/Fluvial` | 11 | 15 | 2 |
| Operaciones | [Transporte Terrestre](../../app/Modulos/Transporte/LEEME.md) | `app/Modulos/Transporte` | 41 | 78 | 8 |
| Tecnología e Infraestructura | [Infraestructura](../../app/Modulos/Infraestructura/LEEME.md) | `app/Modulos/Infraestructura` | 6 | 14 | 3 |
| Tecnología e Infraestructura | [Plataforma TI (mesa de servicios, proyectos, indicadores, gestión del área) · Manuales y guías](../../app/Modulos/Tic/LEEME.md) | `app/Modulos/Tic` | 5 | — | 9 |
| — | [Cartera](../../app/Modulos/Cartera/LEEME.md) | `app/Modulos/Cartera` | 7 | 12 | 3 |
| — | [Correo](../../app/Modulos/Correo/LEEME.md) | `app/Modulos/Correo` | 10 | 19 | 1 |
| — | [Gestión Humana](../../app/Modulos/GestionHumana/LEEME.md) | `app/Modulos/GestionHumana` | 4 | 6 | 0 |
| — | [Informes](../../app/Modulos/Informes/LEEME.md) | `app/Modulos/Informes` | 4 | 7 | 1 |

_Generado con `php scripts/docs/generar-indice-modulos.php` a partir del LEEME.md de cada módulo._
<!-- auto:fin -->
