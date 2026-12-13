# Metodología de indicadores y toma de decisiones

> Pantalla: **Analítica › Indicadores › Cuadro de mando** (`/indicadores/cuadro`). Código: `app/Modulos/Indicadores/Backend/Servicios/Metas/`.
> Catálogo completo (fórmula, fuente, responsable, frecuencia, meta): [catalogo-indicadores.md](catalogo-indicadores.md).

## 1. Para qué

Medir todo lo que hace la operación con **una sola regla**, para que cada número diga **qué decidir, quién y en qué reunión**, y para poder revisar después si la decisión sirvió. Todo se puede bajar en Excel.

## 2. Qué se medía antes y qué faltaba

| Área | Antes | Qué se agregó |
|---|---|---|
| Logística (tiempos de servicio) | Minutos y cumplimiento en el Centro de Indicadores, con una sola meta (`META_MINUTOS_FEMSA`). | Meta y alerta en el cuadro; la meta de minutos sigue saliendo del parámetro. |
| Cargues | Bultos y tiempos en su tablero. | Precisión de bultos, minutos por cargue (sin los que se cerraron días después) y pausas. |
| Transporte | Incidentes y cierres. | Meta por indicador y galones como tendencia. |
| Bodega (WMS Indega) | Tablero de decisiones por bodega (22 indicadores SCOR). | Entra al cuadro de toda la empresa como el bloque **Bodega**, promediando las bodegas visibles. La meta sale del tablero de Indega: una sola fuente. |
| Compras | Tiempos del flujo solo en su tablero. | **Tiempos del flujo** (gestión, pedir, entrega, ciclo), cumplimiento, eficiencia, desviación de precio, concentración en proveedores y atrasados. |
| Mesa de servicios | Casos y SLA en su tablero. | **Cierre automático** (% de casos que se cerraron solos), **costo por caso** (tendencia), reaperturas, satisfacción, primera respuesta y vencidos. |
| Mantenimiento | Alertas de programación. | Preventivo vs correctivo (SMRP), cumplimiento del programa, MTTR y vencidos. |
| Facturación, cartera, trámites, agrícola | Tarjetas sueltas. | Meta, alerta y acción para cada uno. |

**Lo que todavía no se puede medir bien** (queda como mejora):

- **OTIF de transporte** (entregas a tiempo y completas): faltan las ventanas de entrega pactadas por viaje.
- **Tesorería**: hoy es un generador de tableros libre, sin indicadores propios.
- **Mantenimiento** y **cartera**: los indicadores existen, pero solo dan valor cuando haya órdenes de trabajo cerradas y cortes de cartera activos.

## 3. Metodología

### Marco general: Cuadro de Mando Integral (Kaplan y Norton)

Cada indicador pertenece a una de cuatro perspectivas, y cada una responde una pregunta:

| Perspectiva | Pregunta |
|---|---|
| Cliente | ¿Cumplimos lo que prometimos? |
| Procesos internos | ¿Qué tan rápido y bien trabajamos? |
| Financiera | ¿Cuánto nos cuesta y cuánto nos deja? |
| Aprendizaje y crecimiento | ¿Estamos previniendo en vez de apagar incendios? |

### Marco por proceso (de dónde salen las metas)

| Proceso | Marco | Por qué |
|---|---|---|
| Bodega, cargues, transporte | **SCOR** (confiabilidad, respuesta, agilidad, costo, activos) con referencias **WERC** | Es el estándar de cadena de suministro; WERC publica cada año los quintiles de las bodegas. |
| Mesa de servicios | **ITIL** con referencias **HDI / MetricNet** | SLA, primera respuesta, reaperturas, satisfacción y costo por caso son las métricas de ITIL. |
| Mantenimiento | **SMRP** | Proporción preventivo/correctivo, cumplimiento del programa y MTTR. |
| Compras | **APQC** + **Lean** (tiempos de flujo) | APQC compara ciclo de compra y concentración de proveedores; Lean mide la espera entre pasos. |
| Facturación, cartera, trámites | Buenas prácticas de crédito y cobro | Días de facturación, cartera vencida y cartera de más de 90 días. |

Se descartó **OKR** como marco principal porque sirve para metas trimestrales de mejora, no para vigilar la operación todos los días. Los OKR se pueden escribir **sobre** este cuadro: el objetivo es la perspectiva y los resultados clave son los indicadores. **OEE** no aplica porque no hay líneas de producción con máquinas medidas.

### Semáforo

Cada indicador tiene una **meta** (verde) y una **alerta** (amarillo):

- **Verde**: cumple la meta. Vale 100 puntos.
- **Amarillo**: no cumple la meta, pero está dentro de la alerta. Vale 60.
- **Rojo**: peor que la alerta. Vale 20.
- **Sin dato** y **tendencia** (sin meta): no cuentan en el puntaje.

Un indicador puede ser «más es mejor», «menos es mejor» o «rango» (p. ej. la ocupación de la bodega: ni vacía ni llena).

**Puntaje de una perspectiva** = promedio de sus indicadores con dato. **Índice de la empresa** = promedio de las perspectivas con dato. Así un área con muchos indicadores no pesa más que las otras.

### Escalamiento: qué decidir y en qué reunión

| Situación | Reunión | Plazo sugerido |
|---|---|---|
| Rojo | **Reunión del día** | 1 día |
| Amarillo | **Comité de la semana** | 7 días |
| En meta (o sin meta) pero **empeoró 15 % o más** frente al periodo anterior | **Comité del mes** | 30 días |

Cada indicador trae la acción sugerida para rojo y para amarillo, y el cargo responsable. La lista «Qué decidir» sale ordenada por urgencia.

### Ciclo PDCA y bitácora de decisiones

1. **Planear**: en «Qué decidir» se registra la acción, el responsable, la reunión y el plazo. Se guarda el valor del indicador y la meta en ese momento.
2. **Hacer**: el responsable ejecuta. Las decisiones con el plazo vencido salen marcadas.
3. **Verificar**: al cerrar la decisión (cumplida o descartada) se guarda el valor del indicador en ese momento y se calcula el **efecto**: mejoró, empeoró o igual.
4. **Actuar**: el comité del mes revisa la bitácora. Si una acción no mejoró el indicador, se cambia la acción o se revisa la meta.

También se pueden registrar decisiones que no vienen de un indicador (p. ej. de personal), con su perspectiva.

## 4. Tiempo real y reportes

- La pantalla recalcula cada **60 segundos** (caché de 60 s) y se recarga sola, salvo que el usuario esté escribiendo o tenga un formulario abierto.
- Cada usuario ve solo las áreas que tiene en su menú. El reporte programado ve todas.
- **Excel** (botón «Exportar a Excel» y `/indicadores/cuadro/excel?periodo=…`), con las hojas Resumen, Indicadores, Decisiones sugeridas, Bitácora de decisiones, Bodegas, Datos por área, Catálogo y Metodología.
- **Reporte programado** (`php artisan indicadores:reporte --periodo=7d --correo=…`):
  - Cada **lunes a las 6:30** (últimos 7 días) y el **día 1 a las 7:00** (últimos 30 días), hora de Bogotá.
  - Se guarda en `storage/app/reportes/indicadores` (se conservan los 60 últimos) y se puede bajar desde la pantalla.
  - Si `INDICADORES_REPORTE_CORREOS` tiene correos, también se envía por correo.

## 5. Quién puede hacer qué

| Acción | Permiso |
|---|---|
| Ver el cuadro y bajar el Excel | `app-dashboard` o `indicadores-ver` (o admin) |
| Registrar y cerrar decisiones, ajustar metas | `indicadores-metas` (admin y ejecutivo por defecto) |

## 6. Ajustar metas

Las metas de referencia vienen del mercado o de la buena práctica (la columna «Referencia» del catálogo dice de dónde). Cuando la empresa tenga su propia línea base (3 meses de datos), conviene ajustarlas en *Ajustar metas*:

- En blanco = vuelve a la de referencia.
- La alerta no puede ser más exigente que la meta.
- Las decisiones ya registradas conservan la meta que tenían.
- Las metas de bodega se ajustan en el tablero de decisiones de Indega, por bodega.

## 7. Cómo agregar un indicador

1. Agréguelo a `CatalogoKpi::CATALOGO` con su perspectiva, marco, unidad, sentido, meta, alerta, referencia, fórmula, fuente, responsable (cargo), frecuencia y acciones.
2. Calcúlelo en `FuentesKpi` con la misma clave (actual y anterior; si es «foto», solo actual).
3. Corra `Pruebas/ReglasMetasTest.php` (revisa que todo indicador tenga sus campos y que la alerta no sea más exigente que la meta).
4. Vuelva a generar [catalogo-indicadores.md](catalogo-indicadores.md).
