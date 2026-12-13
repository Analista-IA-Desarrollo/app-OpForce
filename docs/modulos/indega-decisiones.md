# Indega · Tablero de decisiones

Pantalla: **INDEGA › Tablero de decisiones** (`clientes/indega/m/decisiones`). Reúne en un solo lugar todo lo que mide
Indega: armado, muelles y patio, cargue, auditoría, devoluciones, envases, bloqueos, equipos, inventario, ubicación,
reabasto y escaneo. Compara cada indicador con una meta de mercado, propone qué decidir y guarda lo que se decidió.
Todo se puede bajar a Excel.

Las demás pantallas de análisis no cambian. Analítica, Indicadores, Desempeño, Historial y Reportes siguen leyendo
del mismo motor. Este tablero se apoya en ellas y les agrega lo que no tenían:

- metas de mercado;
- los indicadores del WMS (inventario, ubicación, reabasto y escaneo);
- la bitácora de decisiones.

## Metodología

| Pieza | Qué es | Por qué sirve aquí |
|---|---|---|
| **SCOR** (Supply Chain Operations Reference) | Agrupa los indicadores en 5 atributos: Confiabilidad, Capacidad de respuesta, Agilidad, Costo y Activos | Es el marco que usa la industria para comparar cadenas de suministro. Obliga a mirar calidad, tiempo, costo y activos juntos, no solo productividad |
| **Benchmark WERC DC Measures** | Estudio anual de centros de distribución con mediana y «mejor clase» por indicador | Da metas externas. Sin ellas, «95 %» no dice si vamos bien |
| **Semáforo con dos umbrales** | Verde = en meta; amarillo = en el margen de alerta; rojo = fuera | Permite actuar antes de salirse de la meta, no después |
| **Gestión visual por niveles (Tier)** | Rojo se decide en el turno, amarillo en la reunión del día; si empeoró más de 15 %, en la de la semana | Cada decisión llega a la reunión y a la persona que puede tomarla, en el tiempo que hace falta |
| **Ciclo PDCA** (planear, hacer, verificar, actuar) | Cada decisión guarda el valor del indicador al decidir y al cerrar | Muestra si la acción movió el indicador. Las decisiones dejan de ser opiniones |

**Puntaje:** un indicador en meta suma 100 puntos, en alerta 60 y fuera 20. El puntaje de cada atributo es el promedio
de sus indicadores con dato, y el **índice de la operación** es el promedio de los atributos con dato. Un indicador sin
dato no suma ni resta.

**Tiempo real:** la pantalla se refresca cada minuto y con cada cambio de la bodega (Reverb), igual que Indicadores.

## Indicadores y metas

Las metas que dicen «WERC» salen del benchmark de WERC DC Measures. Las que dicen «referencia interna» son un punto de
partida razonable que **la bodega debe ajustar** con su historia.

| Atributo | Indicador | Cómo se calcula | Meta (verde) | Alerta (amarillo) | Fuente |
|---|---|---|---|---|---|
| Confiabilidad | Exactitud del armado | Marbetes auditados sin error / auditados | ≥ 99,5 % | ≥ 98 % | WERC: mejor clase ≥ 99,7 %, mediana ≈ 99,3 % |
| Confiabilidad | Unidades devueltas por error de despacho | Unidades devueltas con motivo «error de despacho» / unidades armadas | ≤ 0,1 % | ≤ 0,5 % | WERC: pedidos sin error ≥ 99,9 % |
| Confiabilidad | Exactitud del inventario | Conteos cíclicos cerrados que cuadraron / conteos cerrados | ≥ 99,5 % | ≥ 97 % | WERC: mejor clase ≥ 99,5 % por ubicación |
| Confiabilidad | Marbetes terminados de los creados | Del Motor (cumplimiento) | ≥ 98 % | ≥ 95 % | WERC: despacho completo y a tiempo |
| Confiabilidad | Citas cumplidas a tiempo | Llegadas dentro de la tolerancia / citas con hora | ≥ 95 % | ≥ 85 % | Práctica de patio |
| Confiabilidad | Líneas armadas con escaneo | Líneas terminadas con escaneo / líneas terminadas (sin dato si la bodega no escanea) | ≥ 95 % | ≥ 70 % | Práctica con lector (RF) |
| Respuesta | Dock to stock | Horas desde que se crea la tarea «Ubicar lo recibido» hasta que se cumple | ≤ 2 h | ≤ 3,5 h | WERC: mejor clase < 2 h |
| Respuesta | Espera en patio | Minutos de la llegada a la puerta | ≤ 30 min | ≤ 60 min | Práctica de patio |
| Respuesta | Tiempo de cargue por camión | Minutos de inicio a fin del manifiesto | ≤ 45 min | ≤ 60 min | Referencia interna |
| Respuesta | Tiempo para resolver una novedad | Minutos promedio (Motor) | ≤ 15 min | ≤ 30 min | Referencia interna |
| Respuesta | Tiempo para reabastecer el picking | Horas desde que se crea la tarea de reabasto hasta que se cumple | ≤ 1 h | ≤ 4 h | Práctica |
| Agilidad | Productos con novedad | % de productos con novedad (Motor) | ≤ 1 % | ≤ 3 % | Referencia interna |
| Agilidad | Horas de bloqueo | Horas con SKU, marbete o camión bloqueado | ≤ 1 h | ≤ 4 h | Referencia interna |
| Agilidad | Tareas de piso con más de 24 h | Tareas de piso y de reabasto pendientes desde hace más de un día (foto) | 0 | ≤ 5 | Práctica |
| Costo | Unidades por hora por armador | Motor | la meta de la bodega (`metaProdHora`) | 85 % de esa meta | Configuración de la bodega |
| Costo | Rendimiento contra el tiempo esperado | Motor (100 % = a tiempo) | ≥ 100 % | ≥ 85 % | Estándar de tiempo de la bodega |
| Costo | Pallets cargados por hora | Pallets / horas de cargue | ≥ 20 | ≥ 12 | Referencia interna |
| Costo | Costo de mano de obra por unidad | Motor | sin meta: se mira la tendencia | — | — |
| Activos | Ubicaciones con producto | Ubicaciones activas de picking, reserva y piso con stock / total (foto) | 70–85 % | 55–92 % | WERC: uso de capacidad ≈ 85 % |
| Activos | Lotes que vencen en 30 días | Líneas de stock con vencimiento en los próximos 30 días (foto) | 0 | ≤ 5 | Práctica FEFO |
| Activos | Envases que volvieron | Retornos / salidas | ≥ 95 % | ≥ 85 % | Referencia interna |
| Activos | Fallas de equipos | Usos de equipo con falla reportada | 0 | ≤ 2 | Práctica de mantenimiento preventivo |

«Foto» = se mide en el momento, no en el periodo elegido, así que no tiene valor del periodo anterior.

### Cambiar las metas

En el tablero, el botón **Ajustar metas** (en la tarjeta Indicadores; pide `indega-operar`) abre la lista de los 22
indicadores. Cada uno muestra su meta de mercado y la fuente, y tiene dos casillas: la meta (verde) y la alerta
(amarillo). En «Ubicaciones con producto», cada casilla es un rango «desde – hasta».

- **En blanco** = se usa la meta de mercado. El botón ↺ limpia un indicador y **Todas de mercado** limpia todos.
- Se aceptan decimales con coma (`2,5`).
- Si la alerta es más exigente que la meta, no se guarda nada y aparece el nombre del indicador con el error.
- El botón dice cuántas metas propias tiene la bodega, y en la tabla y en el Excel la fuente cambia a «Meta de la
  bodega».

Se guardan en `BODE_CONFIG.metasDecision` sin tocar el resto de la configuración:

```json
{ "dockToStock": { "verde": 4, "amarillo": 8 }, "ocupacion": { "verde": [65, 85], "amarillo": [50, 90] } }
```

Las decisiones que ya están en la bitácora conservan la meta que había cuando se tomaron.

## Qué decidir

Cada indicador en rojo o amarillo propone una acción y un responsable (por cargo, no por persona). Por ejemplo:

| Indicador | En rojo (turno) | En amarillo (día) |
|---|---|---|
| Exactitud del armado | Auditar todos los marbetes del turno y volver obligatorio el escaneo | Revisar con los armadores los errores más repetidos |
| Dock to stock | Un montacarguista solo a ubicar lo recibido hasta vaciar la llegada | Generar las tareas de «Ubicar lo recibido» apenas se descarga |
| Exactitud del inventario | Recontar las ubicaciones clase A esta semana | Subir los conteos por día |
| Ubicaciones con producto | Consolidar lotes (si está llena) o reducir reserva (si sobra) | Revisar la ocupación antes de la próxima recepción grande |

La lista completa está en `ReglasDecision::CATALOGO`.

Para registrar una decisión, se oprime **Registrar decisión**. Se puede corregir la acción, el responsable, el nivel y
el plazo. El sistema guarda el valor y la meta del indicador en ese momento.

Al marcarla **Cumplida** o **Descartada**, guarda el valor nuevo. La bitácora muestra entonces **Mejoró**, **Empeoró**
o **Igual**. Las decisiones con el plazo vencido salen en rojo.

Registrar y cerrar piden el permiso `indega-operar`. Ver el tablero y bajar el Excel piden `indega-operar` o
`clientes-indega`.

## Excel

Botón **Exportar a Excel**, con el periodo elegido. El archivo se llama `decisiones-<bodega>-AAAA-MM-DD.xlsx` y trae
9 hojas:

1. **Resumen**: bodega, periodo, índice y puntaje por atributo.
2. **Indicadores**: valor, periodo anterior, cambio, meta, alerta, semáforo con color, fuente y responsable.
3. **Decisiones sugeridas**: nivel, indicador, por qué, acción y responsable.
4. **Bitácora de decisiones**: todas las decisiones, con el valor al decidir y al cerrar y el efecto.
5. **Armadores** y 6. **Familias**: las mismas tablas de Reportes.
7. **Por día** (o **Por hora**): marbetes, unidades, novedades, minutos y unidades por hora.
8. **Novedades**: cada novedad con el tiempo que tomó resolverla.
9. **Metodología**: cómo leer el tablero.

Cada hoja tiene encabezado fijo y filtros.

## Técnico

| Pieza | Dónde |
|---|---|
| Reglas (semáforo, puntaje, decisiones; lógica pura) | `app/Modulos/Indega/Backend/Servicios/Analisis/ReglasDecision.php` |
| Valores, bitácora y Excel | `Backend/Servicios/Analisis/DecisionesServicio.php` (usa `AnalisisServicio` e `IndicadoresOperacion`) |
| Controlador | `Backend/Controladores/Panel/DecisionesControlador.php` |
| Tabla | `IDG_DECISIONES` (migración `2026_12_12_000024`), modelo `Backend/Modelos/Decision` |
| Pantalla | `Frontend/Scripts/panel-decisiones.js`, vista `nativo/panel/decisiones.blade.php` |
| Pruebas | `Pruebas/DecisionReglasTest.php` (8 pruebas, 54 comprobaciones) |

Las rutas son las siguientes:

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `n/analisis/decisiones` | Tablero |
| GET | `n/analisis/decisiones/excel` | Descarga el Excel |
| POST | `n/analisis/decisiones` | Registra una decisión |
| POST | `n/analisis/decisiones/{id}/cerrar` | Cierra una decisión |
| POST | `n/analisis/decisiones/metas` | Guarda las metas de la bodega (`{metas: {kpi: {verde, amarillo}}}`) |

Todas reciben el mismo `periodo`, `desde` y `hasta` que Indicadores.

**Probado (12-dic)**: en una copia de la base (`zafora_ensayo_decision`, ya borrada) pasaron 18 de 18 verificaciones:

- tablero en hoy, 7 y 90 días (68–392 ms);
- dock to stock de 3 h en alerta;
- registrar y cerrar con el efecto «mejoró»;
- rechazo de un indicador inventado y de un doble cierre;
- Excel con 9 hojas;
- las 4 rutas.

Las metas por bodega se probaron también en una copia (`zafora_ensayo_metas`, ya borrada). Pasaron 11 de 11:

- guardar desde el controlador;
- que el semáforo cambie;
- que la meta de mercado siga visible;
- rechazar una alerta más exigente (422) sin tocar lo guardado;
- volver a las metas de mercado;
- no pisar el resto de la configuración.

Por HTTP, la página, el JSON y el Excel responden 200. La migración ya está aplicada en `zafora_nueva`, con la tabla
vacía. No se revisó la pantalla en el navegador.

**Pendiente:**

- medir dock to stock desde la llegada real del camión (hoy cuenta desde que se crea la tarea);
- sumar indicadores de olas y de recepción contra orden cuando existan (WMS #2 y #3);
- un envío automático del Excel por correo al cierre de la semana (el Cuadro de mando de toda la empresa ya lo hace: `indicadores:reporte`, cada lunes).

**Cuadro de mando de la empresa:** estos indicadores entran como el bloque «Bodega» del [Cuadro de mando](../analitica/metodologia-indicadores.md) (`/indicadores/cuadro`), promediando las bodegas visibles. La meta sigue saliendo de aquí (`ReglasDecision::CATALOGO`).
