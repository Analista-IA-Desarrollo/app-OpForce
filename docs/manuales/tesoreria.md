# Manual · Tesorería

> **Proceso:** Gestión Financiera › Tesorería · **Para:** tesorería y gerencia. **Código:** `app/Modulos/Tesoreria`
> ([LEEME](../../app/Modulos/Tesoreria/LEEME.md)). Documento ampliado: [tesoreria.md](../modulos/tesoreria.md).
> Con capturas: «Manual - Tesorería, cartera e informe gerencial.pdf». Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

## Para qué sirve

| | |
|---|---|
| **Resultados** | El P&G del año a partir del auxiliar contable de SAP. |
| **Analizar** | Ingresos, costos y márgenes por cliente, contrato, proyecto y mes, y la proyección del año. |
| **Reportar** | Reportes propios con tablas dinámicas y gráficas, sin Excel. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Tesorería** | Carga el auxiliar contable, clasifica cuentas y arma reportes |
| **Gerencia** | Consulta el tablero ejecutivo y los resultados por compañía |

## Dónde está

Menú **Gestión Financiera › Tesorería**: Tablero ejecutivo, Resultados por compañía, Reportes, Cargar información y Plan
de cuentas.

## Paso a paso

1. **Cargar información:** año contable (y compañía), arrastre el Excel de SAP (hoja BASE), **Revisar archivo** y
   confirme. Cada carga del mismo año reemplaza a la anterior; la carga activa es la que usa el tablero. Para la primera
   vez, descargue la plantilla de ejemplo.
2. **Plan de cuentas:** las cuentas que llegaron sin Grupo 1 no suman en el P&G. Elija su Grupo 1 y **Guardar
   clasificación**, o importe el plan completo desde la hoja PARAMETROS.
3. **Tablero ejecutivo:** año y meses, **Aplicar**; ingresos, costos, margen y utilidad; pestañas por cliente, contrato,
   proyecto, márgenes y proyección. Excel o PDF. Arriba, los reportes fijados.
4. **Resultados por compañía:** estado de resultados consolidado (resumen, análisis mensual, centros de costo, márgenes),
   con % del ingreso por línea. Imprimir / PDF o Excel.
5. **Reportes:** **Reporte nuevo** (filas, columnas y valores), plantillas listas, fijar en el tablero.

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa |
|---|---|---|
| Recibe | **SAP** (archivo) | El auxiliar contable, subido a mano |
| Comparte | **Cartera** e **Informe gerencial** | Usan el mismo lector de archivos de Excel |

## Recuerda

- Cargue el auxiliar contable cada mes: el tablero usa la carga activa.
- Clasifique las cuentas nuevas para que sumen en el P&G.
