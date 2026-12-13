# Manuales de usuario de OpForce

Un manual por módulo, en español y para usuarios de operación. Cada uno sigue el mismo orden: **para qué sirve**,
**quién hace qué**, **dónde está**, **paso a paso**, **cómo se conecta con los demás módulos** y **recuerda**.

Empiece por **[Primeros pasos](primeros-pasos.md)** y por el mapa **[Cómo se conecta todo](como-se-conecta-todo.md)**.

Los manuales en PDF con capturas (`Manual - <módulo>.pdf`) se generan con `scripts/manuales` (`node manual.mjs todos`) y
se publican en Tecnología › Gestión del área › **Manuales y guías**; no se guardan en el repositorio. Algunos PDF muestran
pantallas anteriores: si hay diferencia, vale el manual en Markdown.

## Índice

| Proceso | Manual | Módulo (código) | PDF con capturas |
|---|---|---|---|
| Todos | [Primeros pasos en OpForce](primeros-pasos.md) | — | Primeros pasos en Zafora |
| Todos | [Cómo se conecta todo](como-se-conecta-todo.md) | — | — |
| **Clientes** | **[INDEGA · FEMSA (WMS)](indega.md)** — manual detallado | `Indega` | — |
| Clientes | [Portal de clientes](portal-clientes.md) | `Portal` | — |
| **Operaciones** | **[Transporte terrestre](transporte-terrestre.md)** — manual detallado | `Transporte` | Transporte terrestre (pantalla anterior) |
| Operaciones | [Control de cargues (SANIMAX)](control-cargues.md) | `Cargues` | Control de cargues |
| Operaciones | [Cargue y descargue](cargue-descargue.md) | `Logistica` | Cargue y descargue |
| Operaciones | [Transporte fluvial](transporte-fluvial.md) | `Fluvial` + `ControlFluvial` | Transporte fluvial |
| Operaciones | [Agrícola](agricola.md) | `Agricola` | Agrícola |
| Compras | [Compras, proveedores y catálogo](compras.md) | `Compras` | Compras |
| Gestión Humana | [Personal](personal.md) | `Personal` | Personal y solicitudes a TI |
| Gestión Humana | [Solicitudes a TI](solicitudes-ti.md) | `GestionHumana` | Personal y solicitudes a TI |
| Gestión Humana | [Trámites](tramites.md) | `Tramites` | Trámites |
| Tecnología | [Plataforma TI (mesa de servicios, proyectos, gestión)](plataforma-ti.md) | `Tic` | Mesa de servicios de TI |
| Tecnología | [Infraestructura (equipos de TI y actas)](infraestructura.md) | `Infraestructura` | Inventario de equipos y actas |
| Administrativa | [Mantenimiento](mantenimiento.md) | `Mantenimiento` | Mantenimiento y activos |
| Administrativa | [Activos y Mantenimiento (activos fijos)](activos.md) | `Activos` | Mantenimiento y activos |
| Administrativa | [Dotación e inventario](dotacion-inventario.md) | `Inventario` | Dotación e inventario |
| Administrativa | [Facturación (prefacturas)](facturacion.md) | `Facturacion` | Facturación |
| Financiera | [Tesorería](tesoreria.md) | `Tesoreria` | Tesorería, cartera e informe gerencial |
| Financiera | [Cartera](cartera.md) | `Cartera` | Tesorería, cartera e informe gerencial |
| Financiera | [Informe gerencial](informe-gerencial.md) | `Informes` | Tesorería, cartera e informe gerencial |
| Analítica | [Centro de indicadores y Cuadro de mando](centro-de-indicadores.md) | `Indicadores` | — |
| Analítica | [Paneles operativos](paneles-operativos.md) | `Tableros` | — |
| Mi espacio | [Mi asistente de correo](asistente-correo.md) | `Correo` | Mi asistente de correo |
| Sistema | [Administración del sistema y datos maestros](administracion-del-sistema.md) | Núcleo | Administración del sistema |

## Para escribir o actualizar un manual

- Mantenga el mismo orden de secciones y frases cortas, en segunda persona de cortesía («elija», «toque»).
- Nunca use datos personales reales en los ejemplos.
- Si cambia una pantalla, actualice también su guía en `scripts/manuales/guias/<slug>.mjs` y vuelva a generar el PDF.
- Si cambia una conexión entre módulos, actualice [Cómo se conecta todo](como-se-conecta-todo.md).
