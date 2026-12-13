# Manual · Paneles operativos (módulo Tableros)

> **Código:** `app/Modulos/Tableros` ([LEEME](../../app/Modulos/Tableros/LEEME.md)). No tiene pantallas propias en el
> menú: es la base común de los paneles de las áreas de Operaciones. Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

## Para qué sirve

Todos los paneles de operación se leen igual, porque comparten la misma base:

| Panel | Dónde | Manual |
|---|---|---|
| Panel fluvial | Operaciones › Transporte Fluvial | [Transporte fluvial](transporte-fluvial.md) |
| Panel logístico | Operaciones › Cargue y Descargue | [Cargue y descargue](cargue-descargue.md) |
| Monitor de rutas | Operaciones › Transporte Terrestre | [Transporte terrestre](transporte-terrestre.md) |
| Panel agrícola | Operaciones › Agrícola | [Agrícola](agricola.md) |

## Cómo se usa

1. Arriba, elija el **periodo** (este mes, 3 meses, el año o fechas).
2. Las **tarjetas** dan los totales del periodo.
3. Las **gráficas** muestran la evolución y el reparto (por turno, destino, embarcación, andén…).
4. Las **tablas** permiten bajar al detalle; muchas tienen botón de Excel.

## Cómo se conecta con los demás módulos

Cada panel lee los datos de su propio módulo; la base de Tableros solo pone el formato (periodo, tarjetas, gráficas).
Los indicadores de empresa están en el [Centro de indicadores](centro-de-indicadores.md).
