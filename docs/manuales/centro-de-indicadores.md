# Manual · Centro de Indicadores y Cuadro de mando

> **Proceso:** Analítica › Centro de Indicadores · **Para:** gerencia, líderes de proceso y quien presenta resultados.
> **Código:** `app/Modulos/Indicadores` ([LEEME](../../app/Modulos/Indicadores/LEEME.md)). Metodología:
> [metodologia-indicadores.md](../analitica/metodologia-indicadores.md) · catálogo: [catalogo-indicadores.md](../analitica/catalogo-indicadores.md).
> Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

## Para qué sirve

| | |
|---|---|
| **Ver** | Cómo le va a toda la empresa, área por área, en una pantalla. |
| **Comparar** | Cada indicador contra su meta, con semáforo verde, amarillo o rojo. |
| **Decidir** | Qué decidir, en qué reunión, y la bitácora de lo decidido con su efecto. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Gerencia / ejecutivo** | Revisa el tablero y el Cuadro de mando, ajusta metas y registra decisiones |
| **Líder de proceso** | Revisa sus indicadores y responde por las decisiones de su área |
| **Quien presenta** | Usa el modo presentación en la reunión |

## Dónde está

Menú **Analítica › Centro de Indicadores**: Tablero ejecutivo, Cuadro de mando y Modo presentación. En **Analítica ›
Reportes** está el Centro de reportes (exportaciones de todas las áreas).

## Paso a paso

1. **Tablero ejecutivo:** los indicadores de cada área con su semáforo, hallazgos y el resumen del Cuadro de mando.
2. **Cuadro de mando** (`/indicadores/cuadro`): **46 indicadores** de todas las áreas, ordenados como un Cuadro de
   Mando Integral, cada uno con su meta de referencia (SCOR, WERC, ITIL, SMRP, APQC), su valor y su semáforo.
   1. Elija el periodo.
   2. Revise **Qué decidir**: cada indicador fuera de meta trae una decisión sugerida y la reunión donde se toma.
   3. **Registrar decisión:** qué se decide, responsable y fecha; se guarda el valor al decidir. Al cerrarla se guarda el
      valor al cerrar.
   4. **Metas:** con el permiso de metas, reemplace la meta de referencia por la de la empresa.
   5. **Excel:** baje el tablero, las decisiones y la bitácora.
3. **Reporte programado:** cada lunes a las 6:30 y cada día 1 se genera el Excel solo y se envía a los correos
   configurados.
4. **Modo presentación:** el tablero en pantalla completa, para la reunión.

## Cómo se conecta con los demás módulos

Lee (no escribe) de casi todos:

| Recibe de | Qué |
|---|---|
| **Indega** | Los indicadores de bodega del tablero de decisiones, promediados por bodega (misma meta y una sola fuente) |
| **Transporte**, **Control de cargues**, **Cargue y descargue** | Rutas, tiempos, cargues y cumplimiento |
| **Compras** | Tiempos, ahorro y cumplimiento |
| **Mantenimiento** | Alertas y cumplimiento del plan |
| **Infraestructura** y **Plataforma TI** | Equipos, casos y proyectos |
| **Fluvial**, **Agrícola**, **Facturación**, **Activos**, **Dotación**, **Personal**, **Trámites** | Indicadores de cada área |

Entrega: el **Portal de clientes** usa los mismos cálculos de área para los KPI que ve el cliente.

## Recuerda

- Revise primero los rojos; registre cada decisión y ciérrela cuando se cumpla, para ver si movió el indicador.
- Las metas de referencia son un punto de partida: ajústelas con la historia de la empresa.
