# Especificación técnica: Indega → Laravel/Blade/JS (sin React)

**Fuente principal:** `C:\Users\administrator\Documents\GitHub\Indega\src`. La copia de `Downloads\...\resources\js\modulos\clientes\indega\src` es más vieja: no trae `muelle-*`, `t2/*`, `cargas.ts` y otros archivos. Por eso no la usé como referencia.

**Documentos de apoyo** (en `C:\Users\administrator\Documents\GitHub\Indega\Documentos\`): `ANALISIS-Y-REPORTES.md`, `OPERACION-EN-VIVO.md`, `CIUDAD-3D.md`, `DESPACHO-PRIORIDAD.md` y `CARGA-REPORTES-AVISOS.md`.

## Hallazgos que cambian el alcance

1. **Reportes no genera Excel en la app original.** Exporta tres cosas:
   - un HTML interactivo descargable;
   - un PDF, que sale del diálogo de impresión del navegador;
   - un CSV por cada tabla del reporte, separado por `;`, con BOM UTF‑8 y fin de línea `\r\n`.

   El único Excel (.xlsx) está en Historial → «Registrar picking»: una plantilla que se descarga y un importador.
2. **Indicadores no muestra el costo por periodo.** El costo aparece en:
   - Analítica: tarjeta «Costo por unidad»;
   - Historial: tarjeta «Costo mano de obra»;
   - Reportes: tarjetas de despacho, la narrativa y el comparativo.
3. **Desempeño no muestra niveles.** Solo muestra «Puntos de juego» en la fila que se despliega. Los niveles (Aprendiz…Leyenda) se ven en Operación en vivo: pestaña Juego y ficha del armador.
4. **Colecciones que pediste revisar:**
   - `armadorSessions` no existe en el código.
   - `jornadas` solo se borra en cascada. Historial arma las «jornadas» agrupando los marbetes por `archivedAt`.
   - Lo que sí se usa: `membretes`, `zones`, `armadores`, `activity`, `sessions`, `companies`, `pickings`, `prioridades`, `presencia`, `t2Config`, `t2Dias` y `t2Historial`.
5. **`ResumenServicio.php` (portal) no es un port fiel de `analitica-core.ts`.** Sus números no coinciden con los de Indicadores. Las diferencias están en la sección 8.

---

## 0. Motor común: `frontend/services/analitica-core.ts` (777 líneas)

Analítica, Indicadores, Desempeño, Historial (pestaña Resumen) y Reportes usan este mismo motor. **Conviene portarlo una sola vez a PHP** (o a JS en el cliente) y reutilizarlo en todas las pantallas.

**Archivos auxiliares:**
- `frontend/services/tiempo-esperado.ts`: regla de 3. En Laravel ya existe `Backend/Servicios/Operacion/TiempoEsperadoServicio.php`.
- `frontend/services/city-game.ts`: `pointsOf`, niveles y misiones.
- `frontend/components/analisis/use-analisis.tsx`: datos y periodo.
- `frontend/components/analisis/charts.tsx`: gráficas en SVG puro, sin librerías.

### 0.1 Datos de entrada (`useAnalisisData`)

Todo llega en vivo por `onSnapshot`, siempre filtrado por `companyId`:

| Dato | Colección y campos |
|---|---|
| Marbetes | `membretes`, **todos, incluidos los archivados** |
| Armadores | `armadores`, solo con `rol` vacío o `"armador"` (`esArmador`) |
| Familias | `zones` |
| Bitácora | `activity`, ordenada por `createdAt` descendente; las primeras 3000 (Analítica) o 300 (Historial) |
| Configuración | `companies/{id}`: `metaMinutosZona`→metaMin, `metaProdHora`→metaUndHora, `costoHoraDefault`, `name`, `logoUrl`, `jornadaStartedAt`. Cada valor cuenta solo si es `number > 0`; si no, es `null` |

**Modo demo** (usuario sin empresa): `buildDemoAnalitica(now, 30)` de `city-demo.ts`, con `metaUndHora=120` y `costoHoraDefault=9000`.

El motor se recalcula cada 60 s (`setInterval`) para que «turno» y «hoy» avancen solos.

### 0.2 Periodos (`resolverPeriodo`) y comparación (`periodoAnterior`)

`DIA = 86400000`, `hoy = medianoche local` (del navegador; en la app real es hora de Colombia).

| id | etiqueta | desde | hasta |
|---|---|---|---|
| turno | Turno actual | `jornadaStartedAt` o hoy | ahora; **filtra por `!archived`, no por fechas** (`soloTurno`) |
| hoy | `Hoy · dd mmm` | hoy | ahora |
| ayer | `Ayer · dd mmm` | hoy − DIA | hoy − 1 |
| 7d | `dd mmm – dd mmm` | hoy − 6·DIA | ahora |
| 30d | | hoy − 29·DIA | ahora |
| 90d | | hoy − 89·DIA | ahora (Analítica oculta 90d solo en modo compacto) |
| rango | | `inicioDia(desde)` | `min(inicioDia(hasta) + DIA − 1, ahora)`; por defecto los últimos 7 días |

- **Periodo anterior para turno y hoy:** `{desde − DIA, hasta − DIA}`, etiquetado «Mismo horario, ayer» o «Ayer a esta misma hora».
- **Periodo anterior para el resto:** `len = hasta − desde + 1`, y queda `{desde − len, desde − 1}`.
- **Memoria del periodo:** el elegido se guarda en `localStorage["siamo:analisis-periodo"] = {id, rango}` y lo comparten todos los módulos.
- **Selector:** botones segmentados más dos `<input type=date>` cuando el periodo es «rango».
- **Formato de fecha:** `fmtFecha = toLocaleDateString("es-CO", {day:"2-digit", month:"short"})`.

### 0.3 Funciones base

```
unidadesProducto(p) = p.status==="completed" ? Number(p.cantidadReal ?? p.cantidad)||0 : 0
efectivoMs(m) = max(0, (m.durationMs ?? (finishedAt||0)-(startedAt||0)) - (m.pauseMs||0))
enRango(t,p) = t && t>=p.desde && t<=p.hasta
terminados(p) = status==="completed" && (soloTurno ? !archived : enRango(finishedAt))
creados(p)    = status!=="cancelled" && (soloTurno ? !archived : enRango(createdAt))
pendientes    = creados.filter(status!=="completed")
r1(x) = round(x*10)/10 ;  avg ; median (con número par de datos: promedio de los dos del centro)
```

**Productos del periodo (`prodsPeriodo`):** recorre todos los marbetes no cancelados. Toma cada producto con `status` en `completed` o `incident` y lo incluye si cumple: `soloTurno ? !m.archived : enRango(p.completedAt ?? (m.status==="completed" ? m.finishedAt : undefined))`.

- `productos` = los que tienen `completed`.
- `incList` = los que tienen `incident`.
- `unidades` (KPI) = Σ `unidadesProducto` sobre `prodsPeriodo`, es decir, según cuándo se marcó cada producto.
- `unidadesTerm` = Σ unidades de los productos de los marbetes terminados. **Se usa para und/h y costo/unidad.**

### 0.4 Regla de 3: tiempo esperado (`tiempo-esperado.ts`)

```
MIN_ESPERADO_PISO = 2
regla = { undHoraGlobal: metaUndHora>0, metaMinFija: metaMin>0, undHoraPorFamilia: {zone.code: zone.metaUndHora>0} }
unidadesMarbete(m) = m.totalUnits>0 ? totalUnits : Σ products.cantidad
undHoraDe(code) = undHoraPorFamilia[code] || undHoraGlobal
minutosEsperados(m) = vel && und>0 ? max(2, und*60/vel) : metaMinFija   (null si no hay regla)
reglaActiva = undHoraGlobal || metaMinFija || hay alguna familia con und/h
```

Las dos medidas de un grupo de marbetes terminados:

```
rendDe(ms):  Σ esperado y Σ real (min efectivos) de los que tienen r>0 y esperado → round(esp/real*100) | null
enMetaDe(ms): de los que tienen r>0 y esperado → round(count(r<=x)/n*100) | null
```

### 0.5 KPIs (`analizar`)

| KPI | Fórmula |
|---|---|
| creados | `creados.length` |
| terminados | `term.length` |
| pendientes | `creados` con status distinto de completed |
| cumplimiento | si hay creados: `round(creados.completed/creados.length*100)`; si no, 100 cuando hay terminados y 0 cuando no |
| unidades / productos | ver 0.3 |
| incidencias | `incList.length` |
| incidenciasAbiertas | incidencias del periodo sin `incidentResolvedAt` |
| tasaIncidencia | `round(incList/prodsPeriodo.length*1000)/10` (sobre los productos marcados, no sobre todos) |
| minProm / minMediana | `r1(avg/median(efMin))`, con `efMin` = minutos efectivos > 0 de los terminados |
| horasEfectivas | `round(Σ efMin/60 *10)/10` |
| undHora | `horas>0.05 ? round(unidadesTerm/horas) : 0` |
| enMeta / rendimiento | `enMetaDe(term)` / `rendDe(term)` |
| esperadoProm | `r1(avg(minutos esperados de los terminados))` |
| costo | `round(Σ term efectivoMs/3600000 × (armador.costPerHour || costoHoraDefault || 0))` |
| costoPorUnidad | `costo>0 && unidadesTerm>0 ? round(costo/unidadesTerm*100)/100 : null` |
| esperaProm | `r1(avg)` de `(startedAt−createdAt)/60000` sobre los terminados y los creados `active`, siempre que `startedAt ≥ createdAt` |
| transicionProm | Por armador, sus marbetes con `startedAt` ordenados por esa fecha. Para cada par seguido, `gap = (cur.startedAt − prev.finishedAt)/60000`, solo si `0 ≤ gap ≤ 120` y `cur` cae en el periodo (o `!archived` en turno) |
| recogidaProm | `(recogidoAt − finishedAt)/60000` de los terminados con `recogidoAt ≥ finishedAt` |
| resolucionProm | `max(0, incidentResolvedAt − completedAt)/60000` |
| recogidos / revisados | terminados con `recogidoAt` / con `revisadoAt` |
| camiones / camionesListos | ver 0.8 |
| armadoresActivos | número de filas por armador |
| familiasActivas | familias con terminados > 0 o pendientes > 0 |
| puntos | Σ `filasArm.puntos` |

**Índice operativo (0–100):**
```
fTiempo  = enMeta ?? (minProm ? 70 : 0)
fRitmo   = metaUnd ? min(100, round(undHora/metaUnd*100)) : (undHora ? 75 : 0)
fCalidad = max(0, round(100 − tasaIncidencia*4))
indice   = terminados ? round(cumplimiento*0.35 + fTiempo*0.25 + fCalidad*0.25 + fRitmo*0.15) : 0
```

### 0.6 Por armador (`FilaArmador`)

Incluye a quien tenga marbetes terminados **o** productos marcados en el periodo. Si el armador ya no existe, usa como nombre el `armadorName` del marbete y el color `#64748B`.

| Campo | Cálculo |
|---|---|
| marbetes, unidades | terminados del armador y sus unidades |
| productos | productos `completed` en `prodsPeriodo` |
| minutos | Σ minutos efectivos > 0 |
| undHora | `minutos>=3 ? round(und/(minutos/60)) : 0` |
| minProm | `r1(avg)` |
| enMeta, rendimiento | `enMetaDe` / `rendDe` de sus terminados |
| incidencias | productos `incident` en el periodo |
| tasaIncidencia | `round(inc/marcados*1000)/10`, con `marcados = completed + incident` |
| transicionProm | ver 0.5 |
| familias | `zonaCode` distintos |
| puntos | Σ `pointsOf(m, esperadoDe).total` de **todos** sus marbetes con `finishedAt ?? startedAt` en el periodo (o `!archived` en turno) |
| serie | 8 tramos iguales del periodo: `i = min(7, max(0, floor((finishedAt−desde)/max(1, hasta−desde)*8)))`, contando sus terminados |
| ultimoFin | máximo `finishedAt` |

**Score:**
```
maxUnd  = max(1, metaUnd||0, …undHora de todos)
maxMarb = max(1, …marbetes)
productividad = rendimiento!==null ? min(100, rendimiento) : min(100, round(undHora/maxUnd*100))
calidad    = max(0, round(100 − tasaIncidencia*4))
tiempo     = enMeta ?? (minProm ? 70 : 0)
volumen    = round(marbetes/maxMarb*100)
constancia = round(tramosConActividad/8*100)      // solo para el radar
score = marbetes ? round(prod*0.40 + cal*0.25 + tiempo*0.20 + vol*0.15) : 0
orden: score desc, luego marbetes desc, luego nombre
```

### 0.7 Por familia (`FilaFamilia`) y presión

Se toman los códigos de todas las `zones`, más los `zonaCode` de los creados y terminados. Se descarta una familia si no tiene creados ni terminados.

| Campo | Cálculo |
|---|---|
| name, sector | `name` (o el código) y `sector` (o «—») |
| creados, terminados, pendientes | del periodo |
| unidades, minProm, undHora | igual que por armador, con la regla `min>=3` |
| metaUndHora | `zone.metaUndHora > 0`; si no, `metaUnd` |
| rendimiento | `rendDe` de sus terminados |
| incidencias | productos `incident` de la familia en el periodo |
| esperaProm | `r1(avg)` de las esperas de terminados y pendientes |
| armadores | `armadorName` distintos de sus terminados |
| topSkus | los 5 SKU con más unidades entre sus terminados |

**Presión:**
```
lento(f) = rendimiento!==null ? max(0, 100−rendimiento) : (minProm||0)
presion = round(pend/maxPend*35 + (esperaProm||0)/maxEsp*25 + lento/maxLento*20 + inc/maxInc*20)
   (cada max = max(1, …))
orden: presion desc, luego creados desc
```

**SKUs del periodo:** de los productos de los marbetes terminados, `{codigo, descripcion, unidades, marbetes (veces pedido), incidencias}`, ordenados por unidades.

### 0.8 Camiones (despacho del periodo)

- Se toman los creados más los terminados que tengan `camion` (aquí **solo** cuenta `camion`, la ruta no).
- Por camión: `{camion, rutas, total, terminados, pct, listo = total>0 && terminados===total, recogidos, primerInicio, ultimoFin, familias}`.
- Orden: no listos primero, luego por `pct` ascendente.

### 0.9 Serie y mapa de calor

- **Granularidad:** `porHora = (hasta−desde) ≤ 1.5·DIA`.
  - Por hora: desde la hora en punto, cada 3600000 ms, etiqueta `toLocaleTimeString("es-CO", {hour:"numeric"})`.
  - Por día: desde `inicioDia`, etiqueta `fmtFecha`.
- **Cada punto:** `{terminados (por finishedAt), unidades, incidencias (por completedAt del producto), minProm r1, undHora (min>=3)}`.
- **Mapa de calor:** `calor[7][24]`. Por cada terminado suma 1 en `[(getDay()+6)%7][getHours()]` (0 = lunes).
- **Estados de lo creado:**
  - `enCola` = pending sin armador;
  - `enCurso` = active, o pending con armador;
  - `terminados` = completed.
- **Muestras para histogramas:** `{espera, transicion, minutos, recogida, resolucion}`, en minutos.

### 0.10 Variaciones (`delta`) y hallazgos automáticos (`hallazgos`)

**`delta(k)`:** `dif = round((v−a)*10)/10` y `pct = a≠0 ? round((v−a)/|a|*1000)/10 : null`.

`bueno` sale de la tabla `MAYOR_MEJOR`:
- Más alto es mejor: terminados, unidades, productos, cumplimiento, undHora, enMeta, rendimiento, indice, fTiempo, fCalidad, fRitmo.
- Más bajo es mejor: incidencias, tasaIncidencia, minProm, esperaProm, transicionProm, recogidaProm, resolucionProm, pendientes, costoPorUnidad.
- Para `costo`, `bueno` es null.

**Hallazgos, en este orden de reglas** (`analizarConComparacion` las corre con el periodo anterior):

0. Sin creados ni terminados: solo `info` «Sin actividad en el período».
1. Cumplimiento:
   - ≥ 90 → `bien`.
   - < 70 → `riesgo`, con acción «Revisa las familias con más cola…».
   - En otro caso → `atencion`.
2. Si `enMeta ≠ null`:
   - Referencia: «de su tiempo esperado» si hay und/h; si no, «de la meta de X min».
   - ≥ 80 → `bien`.
   - < 50 → `riesgo`; en otro caso `atencion`, con acción «Revisa ubicaciones y reposición…». Se añade el rendimiento y el esperado promedio.
3. Calidad:
   - `tasaIncidencia ≥ 5`: `riesgo` si ≥ 10, si no `atencion`, con acción «Prioriza los SKUs con más faltantes…».
   - Si no, y hubo productos: `bien` «Calidad alta».
4. Primera familia con `presion ≥ 60` y (pendientes > 0 o minProm > 0) → `atencion` «Cuello de botella: X».
5. Primer armador del ranking con marbetes → `bien` «Destacado: X», con acción «Reconócelo en Desempeño».
6. `esperaProm > 30` → `atencion`.
7. `recogidaProm > 20` → `atencion`.
8. Hora pico: la celda máxima del mapa de calor, solo si el periodo no es por hora → `info`.
9. Comparación con el periodo anterior:
   - `|Δ% undHora| ≥ 5` y el anterior con ≥ 10 terminados → «Productividad subió/bajó».
   - `|Δ% terminados| ≥ 10` y el anterior con ≥ 10 → «Volumen ±%».

Orden final: riesgo, atención, bien, info.

**Formatos:**
- `fmtMin`: menos de 60 → `x.x min`; si no, `H h M min`.
- `fmtNum`: `es-CO`.
- `fmtMoneda`: COP sin decimales.
- `histograma(mins, cortes=[5,10,15,20,30,45,60])`: baldes `0–5 … +60`.

---

## 1. `?mod=envivo`: Operación en vivo

**Archivos:**
- `frontend/components/admin/mod-envivo.tsx` (1708 líneas).
- Modelo (funciones puras): `services/city-model.ts`, `services/city-game.ts`, `components/envivo/ritmo.ts`, `components/envivo/turno.ts`, `services/prioridad.ts`, `services/muelle-t2.ts`.
- Escena 3D: `components/city/city-scene.tsx`, `city-layout.ts`, `city-prims.ts`, `city-rotulos.ts`.
- Vistas: `components/envivo/plano-view.tsx` (usa `maps/map-floor.tsx` y `services/warehouse-layout.ts`) y `components/envivo/panel-ritmo.tsx`.
- Despacho: `components/despacho/despacho-view.tsx`, `despacho-scene.tsx`, `panel-camion.tsx`, `muelle-view.tsx`, `muelle-scene.tsx`, `use-prioridades.ts`.
- Datos: `services/prioridad-db.ts`, señal (`senal/senal-ui.tsx`, `services/presencia*.ts`) y Cargue T2 (`t2/use-cargue-t2.ts`).
- Demo: `services/city-demo.ts`.

**Equivalencias del menú:** `?mod=pantalla` y `?mod=ciudad` abren la vista Ciudad; `?mod=mapa` abre el Plano. `?tv=1` activa el Modo TV.

### 1.1 Datos y cómo se actualizan

Suscripciones `onSnapshot` filtradas por companyId:
- `zones`;
- `armadores`: armadores, y además supervisores y patinadores (`subscribePersonal`);
- `membretes`;
- `sessions`: respaldo de la gráfica de ritmo;
- `companies/{id}`: `jornadaActiva`, `jornadaStartedAt`, `jornadaPausedAt`, `metaMinutosZona`, `metaProdHora`, `jornadaShiftInicio/Fin` y `turno{Manana|Tarde|Noche}{Inicio|Fin}`;
- `prioridades`;
- `presencia`;
- Cargue T2 (`t2Config`, `t2Dias`).

Relojes: `now` cada 30 s y `clock` cada 10 s. El modelo `buildCityModel` se recalcula con cada cambio de datos o de `now`.

**En Laravel:** el panel ya usa Reverb, con el evento `OperacionActualizada` en el canal `indega.bodega.{id}` y `TiempoReal::avisar`, más un refresco periódico (`panel.js`, `P.refrescar()` → `EstadoServicio::panel`). Basta con reusarlo y recalcular el modelo en JS en cada estado nuevo.

### 1.2 Estructura de la pantalla (escritorio)

1. **Franja del turno:**
   - Píldora de estado: EN VIVO (#3f9d6b), JORNADA EN PAUSA (#c98a2e), JORNADA NO INICIADA (#64748B) o DEMO (#B45309).
   - «Turno nocturno / de la tarde / de la mañana». `shiftLabel`: nocturno si la hora de inicio es ≥ 18 o < 4; de la tarde si es ≥ 12.
   - `inicio → fin · jornada desde HH:MM · N familias · N armadores`.
   - Celdas «Hora del turno» (`hours[currentIdx]`), «Avance» (`currentIdx/(hours−1)`) y «Reloj».
   - Botón «Iniciar / Gestionar jornada →», que lleva a Usuarios.
2. **Seis tarjetas KPI clicables:**

   | Tarjeta | Valor | Texto de apoyo | Al tocar |
   |---|---|---|---|
   | ¿Qué está entrando? | `entrandoHoy` | «marbetes del turno · N nuevos en 30 min», o «· N SKU sin familia» si los hay | abre la ficha de entrada o de SKUs sin familia |
   | ¿Dónde se frena? | `zonasFrenadas` | color HEAT_COLOR[4] si hay frenadas, si no [1] | Alertas |
   | ¿Quién debe actuar? | alertas con `severity ≥ 2` | «· N sin trabajo» | Alertas |
   | ¿Qué falta para despachar? | `round(despachoPct*100)%` | `listos/total camiones` | ficha de despacho |
   | Ritmo del turno | `generalAvg%` | estado, Δ frente a la hora previa y «vigilar {risk}» | selecciona la familia en riesgo |
   | Incidencias abiertas | número | «en N familia(s)» | Alertas |

3. **Barra de herramientas:**
   - Pestañas: Ciudad 3D, Plano 2D, Lista y «🚚 Despacho» (con insignia del número de prioridades).
   - Buscador de familia, armador o cédula, supervisor o patinador, camión o ruta y código de marbete. Pide ≥ 2 caracteres y muestra hasta 8 resultados.
   - Botones «Calidad: alta/liviana», «Rótulos: todos/solo alertas/ocultos» y «Ver todo», solo en la vista Ciudad.
   - «Juego: activado/desactivado» (`localStorage siamo:ciudad-juego`), «Probar demo / Ver datos reales» y «📺 Modo TV».
4. **Aviso sin maestro:** si ninguna familia tiene reglas, «Aún no se ha importado el maestro de SKUs…».
5. **Escenario + panel lateral de 350 px:** el panel tiene las pestañas Alertas (con contador), Ficha y Juego. La altura es `max(520px, calc(100vh − 330px))`.
6. **Ritmo por hora** (`PanelRitmo`), debajo.
7. **Modo TV** (pantalla completa, o `?tv=1`): franja, KPIs, escenario, alertas y la gráfica en modo compacto, sin botones de edición ni «Resolver».

### 1.3 Modelo de la ciudad (`buildCityModel`)

**Base:**
- `live` = marbetes `!archived && status!=="cancelled"` (el turno).
- `since = jornadaStartedAt ?? medianoche`.
- `clock = jornadaPausedAt ?? now`: el reloj se congela mientras la jornada está en pausa.

**Personas:**
- Una persona por armador real.
- `trabajando` si tiene un marbete vivo no completado. Gana el que está `active` sobre uno `pending` con armador. Se calcula `progress = (completed+incident)/products.length`.
- `en_zona` si tiene `zonaAsignadaCode` y esa familia existe.
- `sin_zona` en otro caso: va a la sala de descanso.

**Edificio (uno por zona):**
- Orden: sector, luego código.
- Los marbetes se agrupan por `zonaId`, o por `code:` + `zonaCode`.

| Campo | Cálculo |
|---|---|
| cola | `pending` sin armador, ordenados por `createdAt` y luego código |
| enProceso | `active`, o `pending` con armador |
| completadosHoy | `completed` vivos |
| minsSinAvance | solo con trabajo y jornada activa con inicio: `floor((clock − (último finishedAt ≥ since, o jornadaStartedAt))/60000)` |
| heat | 0 sin jornada o sin trabajo; 1 si es < 15 min; 2 si es < 30; 3 si es < 60; 4 en otro caso |
| incidenciasAbiertas | productos `incident` sin `incidentResolvedAt` |
| sinReglas | `hayMaestro && la familia no tiene reglas` (zona de respaldo) |
| catalogo | `catalogo.length ?? reglasSkus.length` |
| pendientePorSku | unidades sin marcar por SKU, sumando cola y en curso; cuenta también en cuántos marbetes aparece |
| porRecoger | completados sin `recogidoAt` |
| listaParaRecoger | sin cola ni en curso y con algo por recoger |
| roster | armadores con `zonaAsignadaCode` igual al código |

**Colores de calor:**
- `HEAT_COLOR = {0:#94A3B8, 1:#22C55E, 2:#F59E0B, 3:#F97316, 4:#EF4444}`.
- `HEAT_LABEL = {0:"Sin carga", 1:"Avanzando", 2:"Lenta (15–30 min)", 3:"Frenada (30–60 min)", 4:"Crítica (+60 min)"}`.

**Camiones:**
- Clave: `truckKeyOf(m) = camion ? "cam:"+camion : ruta ? "ruta:"+ruta.split("/")[0] : null`. Sin clave, el marbete va a `sinCamion`.
- Etiqueta: «Camión X» o «Ruta X».
- Campos: `{total, completados, enProceso, pendientes, pct, listo, rutas, prioridad}`.
- Orden con `compararCamiones`: CRÍTICO, URGENTE (el más antiguo primero), menor avance y luego etiqueta.
- **Con tablero Cargue T2 del día:** los camiones salen de `muelleT2` y `camionesCiudadT2`, una ruta por camión agrupada por andén.

**SKUs sin familia:** productos vivos que no están en ninguna familia con reglas. Coinciden por SKU exacto en `reglasSkus` o por patrón contenido en la descripción, sin distinguir mayúsculas.

**Alertas** (severidad 3 = Urgente, 2 = Atención, 1 = Info; orden: severidad descendente y luego título):

| Tipo | Condición | Severidad |
|---|---|---|
| frenada | jornada activa y `heat ≥ 3` | 3 si heat = 4; si no, 2 |
| sin_gente | cola > 0 y nadie en la familia | 3 si la cola es ≥ 3; si no, 2 |
| sin_trabajo | armador en descanso | 2 |
| sin_trabajo | armador `en_zona` en una familia sin cola ni en curso | 1 |
| prioridad | camión priorizado y no listo; texto «{icono} {label} {NIVEL}: sacarlo primero» | 3 |
| pausa_excedida | marbete en curso con `pausedAt` y `min ≥ pausaMotivo.minutos` | 3 |
| en_pausa | pausa todavía dentro del tiempo permitido | 1 |
| despacho_listo | camión listo | 1 |
| por_recoger | familia lista para recoger | 2 si la espera desde el último `finishedAt` es ≥ 15 min (`ESPERA_PATINADOR_MIN`); si no, 1 |
| sin_familia | hay SKUs sin familia | 2 |

Las alertas que dependen de la jornada activa son las de los cuatro primeros tipos.

**KPIs de la ciudad:**
- `entrandoHoy = live.length`.
- `ultimos30min` = marbetes con `now − createdAt ≤ 30 min`.
- `totalHoy = enCola + enProceso + completados`.
- `despachoPct = Σcompletados/Σtotal` de los camiones.
- `sinTrabajo` = número de alertas sin_trabajo.

**Supervisores y patinadores (`apoyo`):** no hay GPS; la ubicación sale de su última acción. Sin `authUid`, el estado es `sin_conexion`.
- **Patinador:** toma los marbetes vivos con `recogidoPor === uid`. Su último lote es el del máximo `recogidoAt`. Si `now − last < 4 min` (`VIAJE_PATINADOR_MIN`), está «llevando» N pallets de esa familia. Si no, está «disponible».
- **Supervisor:** su última acción es la más reciente entre `revisadoAt` (con `revisadoPor === uid`) y `incidentResolvedAt` (con `incidentResolvedBy === uid`). Si fue hace menos de 20 min (`PRESENCIA_SUPERVISOR_MIN`), aparece `en_familia`; si no, `en_puesto`.

### 1.4 Juego (`city-game.ts`)

```
POINT_RULES = { marbeteCompletado:10, dentroDeMeta:5, porProducto:1, incidenciaReportada:2 }
pointsOf(m, meta): productos completed ×1 + incident ×2; si completed: +10,
   y +5 si (durationMs − pauseMs) > 0 y ≤ meta(m)*60000   [meta = minutosEsperados(m, regla)]
LEVELS: Aprendiz 🌱 0 · Armador 📦 60 · Armador Pro 🚀 180 · Experto ⭐ 400 · Maestro 🏅 750 · Leyenda 👑 1300
levelFor(p): mayor nivel con min ≤ p; progress = (p−min)/(next−min)
TEAM_LEVELS: Bodega en arranque 🏗️ 0 · en marcha 🏭 150 · eficiente ⚙️ 400 · de alto rendimiento 🏆 800 · legendaria 🌟 1400
```

- **Por jugador:** `historico` = Σ puntos de todos sus marbetes no cancelados; `hoy` = solo los `!archived`. El nivel personal se calcula con `historico`.
- **Nivel de la bodega:** `levelFor(equipoHoy + bono de misiones logradas, TEAM_LEVELS)`.

**Misiones del día:**

| Misión | Avance | Lograda cuando | Premio |
|---|---|---|---|
| 🎯 Completar el 80 % del día | `min(1, (comp/total)/0.8)` | total > 0 y ≥ 80 % | +100 |
| 🧹 Vaciar 3 familias | familias con completados y sin cola ni en curso | ≥ 3 | +60 |
| 🚚 Dejar un camión listo | 1 si hay alguno listo; si no, el máximo `pct` | algún camión listo | +50 |
| 🟢 Ninguna familia frenada | 1 si no hay frenadas | jornada activa, 0 frenadas y total > 0 | +40 |
| 🤝 Todo el equipo con trabajo | `1 − sinTrabajo/armadores` | jornada activa, hay armadores y 0 sin trabajo | +40 |

**Pestaña Juego:**
- Tarjeta «NIVEL DE LA BODEGA HOY» con barra.
- Misiones con su barra.
- «Equipo hoy»: nombre, icono y nivel, y puntos de hoy. Orden: hoy descendente, luego histórico.
- «Cómo se ganan puntos».

### 1.5 Ritmo por hora (`ritmo.ts` y `panel-ritmo.tsx`)

**Horas del turno:**
- `buildShiftHours(inicio, fin)`: etiquetas «8pm», «9pm»… incluida la hora de fin. `duración = (fin − inicio + 24) % 24 || 24`.
- Turno vigente: el de `jornadaShiftInicio/Fin`; si no, el turno configurado que contiene la hora actual; si no, el primero; y si no hay ninguno, `SHIFT_DEFAULT = 20:00–06:00`.
- `currentShiftIndex`: índice de la hora actual, o −1 si cae fuera del turno.

**Puntaje por familia y hora** (solo con jornada activa y `jornadaStartedAt`):
- Fuente principal: productos con `completedAt ≥ jornadaStartedAt`, del día de hoy, cuya hora (`getHours`) coincide con la hora del turno.
  ```
  blendScore(done, inc, esperado = metaProdHora ?? 3):
    pace = min(100, round(done/max(esperado,1)*100))
    quality = max(0, round(100 − (inc/(done+inc))*100*3))
    score = clamp(round(pace*0.55 + quality*0.45), 0, 100)
  ```
- Respaldo cuando esa hora no tiene productos: `sessions` de la familia de hoy, después de `jornadaStartedAt`, en esa hora.
  ```
  eff = min(100, round(900/max(avgDur,1)*100))     (duración en segundos)
  comp = min(1, n/3)
  score = min(100, round(eff*0.6 + comp*100*0.4))
  ```

**Resúmenes:**
- `averages[code]` = promedio de las horas que tienen dato.
- `generalAvg` = promedio de las familias **que tienen datos**.
- `generalDelta` = generalAvg menos el promedio de los penúltimos valores de cada familia.
- `best` y `risk` = la familia de mayor y de menor promedio.
- `warning` = familias con promedio entre 1 y 49.
- `ritmoStatus`: ≥ 85 Óptimo (#3f9d6b); ≥ 70 Bien (#3e9ab0); ≥ 55 Atención (#c98a2e); en otro caso Crítico (#c85c54).
- Colores por familia: `Z01…Z20` tienen una paleta fija; los demás códigos usan un hash `(h*31 + charCode) >>> 0` sobre esa misma paleta.

**Gráfica (SVG de 760×300):**
- Eje Y de 0 a 100 con líneas en 0, 25, 50, 75 y 100. Eje X con las horas del turno.
- Bandas de fondo: 85–100, 70–85, 55–70 y 0–55.
- Curvas suaves (Catmull–Rom con t = 0,18) recortadas al rango 0–100.
- Se dibujan como máximo 6 familias (`CHART_ZONE_CAP`): las de peor ritmo, más la seleccionada.
- Etiquetas tipo píldora al final de cada línea, sin encimarse (separación de 22 px).
- Chips por familia con su último valor, tooltip por hora y aviso «N familias con ritmo bajo (menos de 50 %)».

**Detalle de la familia seleccionada:**
- Promedio, Δ frente a la hora previa y sparkline.
- «Tareas turno»: completed + incident; si no hay productos, `max(zDone, sesiones)`.
- «Errores»: número y porcentaje.
- Armadores (hasta 6): ritmo = `blendScore(c, inc, (metaProdHora ?? 3)*max(1, upToIdx+1))`. Errores en rojo cuando son ≥ 15 %.
- Franja hora a hora.
- **«Análisis y recomendaciones»:**
  - Ritmo < 55: crítico, «Intervención ahora» (Urgente).
  - Ritmo < 70: «Refuerza esta hora» (Prioridad).
  - Caída ≤ −4: hallazgo.
  - Baja tres horas seguidas: sugiere «Fatiga» si la hora es ≥ 6; si no, «Tendencia».
  - Errores ≥ 12 %: «Calidad»; es riesgo si son ≥ 18 %.
  - Ritmo ≥ 85: «Replicar»; ≥ 70: «Sostener».

### 1.6 Plano 2D (`plano-view.tsx`)

**Estado de cada familia:**
- `incident` si tiene incidencias abiertas;
- `active` si tiene algún marbete active;
- `assigned` si tiene cola o en curso;
- `done` si tiene completados;
- `idle` en otro caso.

**Posición:** `zone.position` si no es (0,0); si no, `mapZoneToWarehousePosition(sector, índice)` (túnel 1 = A, túnel 2 = B). El fondo es el plano real de `warehouse-floorplan`.

**Filtros:** sector (Todos/A/B), estado, prioridad (alta/media/baja), armador (todos, «Sin nadie» o uno) y texto (código, nombre o SKU de pendientes y `zone.products`).

**Leyenda y colores:**
- Leyenda con el conteo por estado.
- 🔥 Calor: el fondo toma el color de `heat`.
- Color de la ficha: el del primer armador trabajando; si no hay, el del estado.

**Mover fichas:** al soltar, `updateZone(id, {position})` guarda la posición. Las zonas con `w`/`h` no se arrastran.

**Tooltip:** Familia, Encargado o Trabajando, Asignados, Estado, En cola, Listos, Pallet, Ruta e Incidencias.

### 1.7 Lista

**Tabla de familias** con las columnas Familia (con «Sin familia ·» si es de respaldo), Estado, Cola, En curso, Listos, Sin avanzar y Equipo.

**Señal del equipo** (colección `presencia`): Persona, Señal, Batería, Familia, Sin señal hoy y Voz hoy. Debajo, «Dónde se pierde la señal hoy».

**Despacho:** cada camión con su barra, `completados/total` y «✓ Listo».

Al final, la lista «Sin familia asignada» y la tabla de supervisores y patinadores.

### 1.8 Panel lateral: Alertas y Fichas

**Alertas:**
- Primero «Incidencias abiertas»: marbetes no archivados ni cancelados con productos `incident` sin resolver.
- Cada una muestra la familia y el código, la descripción, la nota, el armador, el marbete y la hora, con el botón «✓ Resolver».
- Resolver abre un `prompt` para una nota opcional y llama a `resolveMembreteProductIncident`, que guarda `incidentResolvedAt/By/ByName/ResolutionNote`.
- Luego van las alertas de operación.

**Fichas por tipo:**

| Tipo | Contenido |
|---|---|
| Familia | Calor, chips de prioridad, ritmo y «lista para el patinador», incidencias con Resolver, En cola/En curso/Listos, equipo (Quitar), «+ Postular armador…», Productos por armar (15), Cola (15), En curso, Listos del turno (10) y Ajustes (sector A/B, prioridad alta/media/baja). Cada marbete se despliega en ruta, pallet, «tomado por el armador / asignado directo» y productos (Hecho / Incidencia / Inc. resuelta / Pend.). |
| Armador | Señal, familia asignada, «trabajando en», marbete actual con barra, «Mover a otra familia» (selector ordenado por cola menos gente), «Enviar a descanso» y juego (nivel, faltan N puntos, desglose de hoy) |
| Camión | Prioridad, «Priorizar salida →», avance, Listos/En curso/Por hacer, «Qué falta y dónde» y la lista de pallets |
| Patinador | Recogidos, Llevando, Última, familias esperándolo y recogidas del turno |
| Supervisor | Revisados, incidencias resueltas, última acción, familias que supervisa y revisiones con nota |
| Otros | SKUs sin familia, Despacho (todos los camiones), Descanso (con selector para asignar) y Entrada (15 más recientes) |

**Acciones y cómo se guardan:**

| Acción | Llamada | Qué escribe |
|---|---|---|
| Postular | `assignArmadorToZone(zone, companyId, armador, editor, motivo)` | `zonaAsignadaId/Code`, `movidoAt/Por/Motivo`; bitácora `armador_zona_asignada` |
| Quitar | `unassignArmadorFromZone` | bitácora `armador_zona_desasignada` |
| Guardar familia | `updateZone` | sector, prioridad y posición |

En Laravel ya existen `personal/{id}/familia`, `productos/{id}/resolver` y `familias/{id}`.

### 1.9 Despacho (pestaña 🚚)

**Sin tablero T2:**
- **Escena 3D** (`despacho-scene.tsx`):
  - Una bahía por camión: `BAY_W = 7.2`, `POR_FILA = 10` camiones por fila, `COLS = 4` pallets por fila de plataforma, `P_SIZE = 1.15`, `P_GAP = 0.35`. Máximo 48 camiones (`MAX_CAMIONES_3D`).
  - Pallets: vacío (#CBD5E1) = en cola; media caja (#F59E0B) = armando; caja verde (#22A06B) = listo; aro rojo o naranja = pendiente de un camión priorizado.
  - El tráiler se llena según el porcentaje listo. La cabina usa `colorCabinaCamion`: el color de la prioridad, verde #16A34A si está listo y #2F6FB3 en otro caso. Faro giratorio si está priorizado.
- **Panel «Priorizar salida»:**
  - Filtros Todos / Por armar / Priorizados.
  - Ficha `PanelCamion`: avance, unidades y ETA; Urgente o Crítico con razón (chips en `RAZONES_SUGERIDAS`); «Qué hacer para sacarlo rápido»; armadores sugeridos con «Mover a R0X»; marbetes por familia.
- **Fórmulas:**
  ```
  resumenCamion: por familia, minFaltan = Σ(minutosEsperados || 15) de pendientes y en curso
  etaMin = sin pendientes → 0; con gente → round(minFaltan/gente); sin gente → null
  ETA del camión = máximo de las familias (null si alguna es null)
  ```
- **`sugerirArmadores` (máximo 6 sugerencias):**
  - Cupo por familia: `min(3, max(1, ceil(pendientes/2)))`.
  - Se descarta a quien esté en una familia con otra prioridad.
  - Puntaje base: ya está en la familia 100 (+20 si está libre); sin familia 80 (+10); su familia sin cola 70 (+10); en otro caso `30 − min(20, cola*3)` (+10).
  - Ajuste por rendimiento: `± clamp((rend − 100)/2, −15, 25)`.
- **Prioridad en Firestore:** documento `prioridades/{companyId}__{truckKey}` con `{companyId, truckKey, label, nivel: urgente|critico, razon, marcadoPor, marcadoPorName, at}`.
  - `NIVEL`: crítico #DC2626 🚨, orden 0; urgente #EA580C ⚡, orden 1.
  - En la cola de cada familia, los marbetes de un camión priorizado pasan primero.

**Con tablero T2 del día:** `MuelleView` y `muelle-scene`, una columna por andén con el camión «en muelle» y su cola. Depende de Cargue T2.

### 1.10 Qué es 3D y lo mínimo para que se vea igual

**Librerías originales:** `three@0.169`, `@react-three/fiber@8` y `@react-three/drei@9` (`Html` y `MapControls`). Se cargan diferidas y sin SSR.

**En Laravel:** ya hay Three.js plano en `public/assets/scripts/three/three.min.js`. Se carga con `cargarThree(url)`, como hace `Frontend/Scripts/estiba-3d.js`. Hace falta añadir `MapControls`, de `three/examples/jsm/controls/MapControls`, o programar el paneo y zoom a mano.

**Escena Ciudad (`city-scene.tsx`):**
- **Cámara:** `OrthographicCamera` en (80, 80, 80) con zoom inicial 10, `near −500`, `far 1500` y dirección (1, 0.99, 1), unos 35°.
- **Controles:** `MapControls` con `damping 0.15`, `screenSpacePanning`, `zoomToCursor`, ángulo polar entre 0,24π y 0,34π, y azimut π/4 ± 0,45.
- **Luces:** hemisférica (blanco/#D3DDE7 con intensidad 1.35 en claro; #C7D2FE/#0B1220 con 1.0 en oscuro), ambiental y direccional con sombras de 2048 solo en calidad «alta».
- **Paleta:** claro con fondo #EDF2F6; oscuro con #0D131B (constante `PAL`).
- **Dibujo bajo demanda:** `frameloop="demand"`. Solo anima a 20 fps (8 fps en calidad liviana) si hay calor ≥ 3, incidencias, alguien trabajando, entradas en los últimos 30 min o un patinador llevando pallets. Respeta `prefers-reduced-motion`.
- **Calidad automática:** pasa a «liviana» si el renderer es software (swiftshader, llvmpipe, basic render) o si un cuadro tarda más de 45 ms. Se guarda en `localStorage siamo:ciudad-calidad`.
- **Layout (`city-layout.ts`):**
  - Constantes: edificio `BW=8 × BD=6.5`, `GAP=3.2`, avenida `ROAD=6`, andenes cada `BAY=4.4`, `MAX_BAYS=8`, columnas `cols = min(7, max(2, ceil(√(n·1.8))))`.
  - Sector A detrás de la avenida (z negativo) y sector B delante.
  - Recepción a la izquierda (`districtLeft − 9`), despacho a la derecha (`districtRight + 10`), descanso delante y puesto de supervisión a su izquierda.
  - Base de patinadores en `(districtRight + 3.2, 1.3)`.
- **Objetos y datos que los alimentan:**

  | Objeto | Datos |
  |---|---|
  | Edificio por familia (`buildingPrims`) | Piso de `P.floor`, mezclado con el color de calor (12 %, 20 % o 28 % según heat 2, 3 o 4). Cornisa del color de calor si heat ≥ 2; gris #94A3B8 si es zona de respaldo; si no, ACCENT #0E7C7B. Muros de `WALL_H = 2.7` y dos racks. **Hasta 8 pallets de la cola** (capas = `round(min(1, totalProducts/6)*3)`, entre 1 y 3). **Un pallet por armador trabajando**, con altura según `progress` (mínimo 0,2). **Faro** si heat ≥ 3 o hay incidencias: morado #A855F7 si solo hay incidencias. **Rótulo HTML** con nombre, cola, ⚠ incidencias y, al acercarse, «Cola · En curso · Listos · min sin avanzar» |
  | Personas (`Crowd`, instanciado) | Cuerpo de cápsulas con chaleco del `color` del armador y casco #F5C518. Las que trabajan van en los huecos de `workerSlot` (3 por fila) y se animan; las postuladas van en `waitingSlot`, junto a la entrada; las de descanso van sentadas en `seatSlot` |
  | Recepción y cinta | Hasta 9 pallets según `entrada.hoy.length`. Cinta con hasta 5 cajas moviéndose a 1,8 u/s si hubo entradas en los últimos 30 min |
  | Camión por andén (`truckPrims`) | Hasta 8. Carga de `round(pct*8)` cajas, barra de avance (verde si está listo) y cabina de `colorCabinaCamion`. Letrero «Despacho · listos/total» y «+N camiones más» |
  | Patinador | Montacargas amarillo #F5B400 con conductor del color del patinador; lleva N pallets en las horquillas. Recorre frente de la familia → avenida → despacho en 4 min (`apoyoPath` y `along`) |
  | Supervisor | Figura con casco blanco y tablet, frente a la familia o en su puesto |

- **Rótulos (`city-rotulos.ts`):** todos / solo alertas (frenadas, incidencias, listas para patinador, camiones listos, descanso con gente) / ocultos.
- **Cámara al seleccionar:** acerca a `max(fitZoom*2.6, zoom)`. Con `zoom > fitZoom*1.6` se ven los detalles. Solo vuelve a encuadrar si cambia la «forma» de la ciudad (`signature`) o se pulsa Ver todo.
- **Rendimiento:** todo lo estático se agrupa por color en `InstancedMesh` (unas 40–50 llamadas de dibujo).

**Mínimo viable para que se vea igual:** una escena ortográfica isométrica con estos elementos, a partir de `computeLayout` y `cityPrims` portados a JS puro (es lógica pura, se copia casi literal):
- cajas por familia, con piso y cornisa del color de calor;
- pallets de cola y en armado;
- muñecos simples (cilindro y esfera) del color del armador;
- camiones con su carga;
- etiquetas como `div` posicionados con `Vector3.project()`, en lugar de `Html` de drei.

Para el resto:
- Los rótulos pueden ser un overlay HTML.
- Los montacargas pueden empezar como cajas amarillas.
- Las sombras y el instanciado son optimizaciones.
- Respaldo sin WebGL: la vista Lista (`detectWebGL`).

---

## 2. `?mod=analiticas`: Analítica

**Archivo:** `components/admin/mod-analiticas.tsx`, con el motor del punto 0. Periodo por defecto: **30d**.

**Secciones:**

1. **KPIs con variación y píldora Δ:**
   - Marbetes terminados («de N recibidos»).
   - Unidades («N productos»).
   - Und/hora («N h efectivas»).
   - Espera en cola, con 1 decimal y « min».
   - Costo por unidad: prefijo $, sin decimales; «Costo total $X», o «Configura el costo por hora».
2. **Tendencia:**
   - Selector de métrica: Unidades (#2a78d6, « und»), Marbetes (accent), Und/hora (#1baf7a), Min/marbete (#eda100) e Incidencias (#e34948).
   - Tipo de gráfica: **barras** para marbetes e incidencias; **área** para el resto.
   - Eje X: hora o día según `porHora`. Eje Y: 5 marcas entre 0 y `max(meta, valores)*1.08`.
   - **Línea de meta** discontinua: `metaMin` para min/marbete y `metaUndHora` para und/h.
   - Tooltip: marbetes, unidades, min/marbete e incidencias.
3. **Horas pico:** mapa de calor de día × hora (Lun…Dom). Solo muestra las horas con actividad ±1. Color `accent` al `12 + k·88 %`.
4. **Familias que más presionan:** barras horizontales con las 7 primeras por presión, escala de 0 a 100. Color rojo si es ≥ 60, ámbar si es ≥ 40 y accent en otro caso.
5. **Tabla de familias, ordenable:**
   - Columnas: Familia (nombre, código y sector), Presión (barra y número), Terminados, Pendientes, Min/marbete (en rojo si supera `metaMin`), Und/h, Espera (`fmtMin`), Incid. y Armadores (3 primeros nombres «+N»).
   - Al desplegar una fila se ven sus 5 SKU con más unidades.
6. **Productos (SKU):** buscador por código o descripción; 10 primeros por unidades, con «N veces pedido · N incidencias».
7. **SKUs con más incidencias:** 10 primeros, con «% de las veces que se pidió = incidencias/marbetes».
8. **Eventos en vivo:**
   - Bitácora `activity`, 60 eventos, sin los de tipo `membrete_product_completed`.
   - Filtros:
     - Todo;
     - Marbetes: `membrete_*` que no sean de incidencia;
     - Incidencias: el tipo contiene `incident`;
     - Equipo: contiene `armador` o `zone`, o es `pallets_recogidos` o `membrete_revisado`.
   - Cada evento lleva un icono según su tipo y la fecha en formato `dd mmm hh:mm`.

---

## 3. `?mod=indicadores`: Indicadores

**Archivo:** `components/admin/mod-indicadores.tsx`. Periodo por defecto: **7d**.

**Secciones:**

1. **Índice operativo:**
   - Medidor semicircular de 0 a 100: ≥ 80 «Óptimo» (verde); ≥ 60 «Estable» (ámbar); en otro caso «Crítico» (rojo), o «Sin datos» si no hay terminados.
   - Debajo, «vs. período anterior ▲/▼ N pts».
   - Mini tarjetas: Familias (`familiasActivas`), Marbetes (`terminados`) y Armadores (`armadoresActivos`).
2. **Factores del índice:** cada uno con peso, texto de apoyo y barra de 0 a 100. Color verde si es ≥ 80, ámbar si es ≥ 60 y rojo en otro caso.
   - Cumplimiento (35 %): «T de C marbetes».
   - Tiempo (25 %): `fTiempo`, «X% en su tiempo esperado · rendimiento Y%» o «Configura las und/h».
   - Calidad (25 %): `max(0, round(100 − tasa*4))`.
   - Ritmo (15 %): `metaUndHora ? min(100, round(undHora/meta*100)) : undHora ? 75 : 0`.
3. **Acciones recomendadas:** los hallazgos del punto 0.10, con un botón para ocultar o ver.
4. **Cinco KPIs** con Δ (porcentaje, o diferencia si no hay base) y sparkline de la serie:
   - Marbetes terminados («N pendientes · C % cumplimiento»).
   - Unidades armadas.
   - **Unidades por hora** («N h efectivas · meta M»).
   - Min. por marbete («X % dentro de la meta»).
   - Incidencias («tasa % · N abiertas»).
5. **Tiempos operativos (4 tarjetas con histograma):**
   - Espera en cola (#2a78d6), cortes [5, 10, 15, 20, 30, 45, 60].
   - Transición (#eb6834), cortes [2, 5, 10, 15, 30, 60].
   - Recogida del patinador (#1baf7a), cortes por defecto.
   - Resolución de incidencias (#e87ba4), cortes [10, 20, 30, 60, 120].
   - Cada tarjeta muestra el promedio con `fmtMin`, «N casos» y la mejora `round((ant−val)/ant*100)` con ▼ verde cuando baja.
6. **Tendencia:** barras de unidades por hora o por día, con tooltip de marbetes, und/h y min/marbete.
7. **Familias:** las 8 con más minutos promedio por marbete. En rojo si superan `metaMin`. Texto de apoyo «N marbetes · und/h · incid.».
8. **Armadores:** los 8 con más und/h, en su color.
9. **Estado de los marbetes del periodo:** dona con Terminados, En curso y En cola (#94A3B8). En el centro, `cumplimiento %` «terminado».

---

## 4. `?mod=desempeno`: Desempeño

**Archivo:** `components/admin/mod-desempeno.tsx`. Periodo por defecto: **7d**.

**Secciones:**

1. **KPIs:**
   - Score promedio del equipo: promedio redondeado de `score`, comparado con el promedio del periodo anterior; «bueno» si es ≥.
   - Unidades por hora («Mejor: nombre N und/h»).
   - Marbetes terminados, con sparkline.
   - Incidencias.
2. **Podio:** los 3 primeros por score.
   - Orden visual: 2.º, 1.º, 3.º.
   - Alturas: 150 px el primero, 112 el segundo y 92 el tercero. Bordes #f59e0b, #94a3b8 y #ea8a4a. Medallas 🥇🥈🥉.
   - Avatar con la inicial del nombre y el score animado.
3. **Ranking:**
   - Orden: score, und/h, marbetes o calidad (tasa ascendente y luego marbetes).
   - Búsqueda por nombre o cédula.
   - Columnas:
     - #: medalla para los 3 primeros;
     - Armador: inicial, nombre, ⭐ si está reconocido hoy, primeras 3 familias;
     - Score: color ≥ 80 verde, ≥ 60 ámbar, en otro caso rojo, con Δ frente al periodo anterior;
     - Und/h, Marbetes, Min/marbete, En meta %;
     - Incid. (tasa %): en rojo si es ≥ 8;
     - Tendencia: sparkline de los 8 tramos;
     - Acciones: botones «⭐ Reconocer» y «Comparar».
   - **Fila desplegada:** radar de 5 ejes (Productividad, Calidad, Tiempo, Volumen, Constancia) y tarjetas: Productividad (und/h), Calidad (tasa), Tiempo (min/marbete), Volumen, Constancia, Transición, **Puntos de juego** (`f.puntos` del periodo) y Último marbete.
4. **Comparación** (al marcar 2 armadores): radar de 2 series (#2a78d6 y #eb6834) y tabla de Score, Und/h, Marbetes, Unidades, Min/marbete, % en meta, % incidencias y Transición. En verde el mejor de cada métrica.
5. **¿Quién hace más marbetes?:**
   - Barra apilada: tomados (`claimedAt`, #2a78d6) frente a asignados (`marbetes − tomados`, #eda100), escalada al máximo.
   - A la derecha, «N · X und».
6. **Incidencias del periodo:** 12 tarjetas con familia y SKU, «Resuelta en X» o «Abierta», descripción, nota, armador y fecha.

**Acción «Reconocer»:**
- Añade `reconocido:YYYY-MM-DD` (fecha `toISOString`, en UTC) a `armadores.badges` con `updateArmador`.
- Si el armador ya tiene esa insignia, el botón queda deshabilitado («⭐ Hoy»).

**Niveles y puntos de cada armador:** Desempeño solo muestra los puntos del periodo. Los niveles con su historial están en `city-game.ts` (punto 1.4). Si hace falta mostrarlos aquí: `levelFor(Σ pointsOf de todos sus marbetes)`.

---

## 5. `?mod=historial`: Historial

**Archivo:** `components/admin/mod-historial.tsx`. Periodo por defecto: **7d**. Tiene cuatro pestañas.

**1. Resumen y recomendaciones:**
- Selector de periodo.
- KPIs: Marbetes terminados (con sparkline), Unidades armadas («und/h»), Horas efectivas (1 decimal, «N armadores») y **Costo mano de obra** ($, con Δ; «$X por unidad»).
- Chips «Producción registrada a mano»:
  - número de registros `pickings`;
  - Σ `cantidad`;
  - `prodPorHora = Σcant/(Σmin/60)`, con 1 decimal;
  - $ Σ `costo`.
- Recomendaciones:
  - los hallazgos del motor, con niveles bien→good, info→info y el resto→warn;
  - un aviso si no hay pickings;
  - si hay pickings: costo por unidad por zona, y alerta `warn` si la peor zona supera **1,4 ×** el promedio (solo con más de una zona);
  - si no queda ninguna: «Todo se ve en orden…».
- Actividad reciente: 8 eventos con tiempo relativo («justo ahora», «hace N min/h/d»).

**2. Jornadas (N):**
- `agruparJornadas`: marbetes `completed` con `finishedAt`. La clave es `archived ? archivedAt : "actual"`.
  - `inicio = min(startedAt || finishedAt)`, `fin = max(finishedAt)`.
  - Orden por `fin` descendente; se muestran como máximo 60.
- Cada fila:
  - fecha (`weekday short, dd mmm`) o «Jornada en curso», con `HH:MM – HH:MM`;
  - marbetes, unidades;
  - und/h = `h > 0.05 ? round(und/h) : —`;
  - min/marbete con 1 decimal;
  - incidencias (productos `incident`);
  - sparkline de 12 tramos.
- Al desplegar: «Equipo de la jornada» (por `armadorName`: marbetes y unidades, orden por unidades), duración y «N familias con trabajo».

**3. Actividad:**
- Búsqueda en mensaje, actor y `zoneCode`.
- Filtros por categoría con el mapa `ACTIVITY_CATEGORY`: Asignaciones, Escaneos, Picking, Carga SAP, Equipo, Marbetes, Despacho y Señal.
- Bitácora en vivo, 300 eventos.

**4. Registrar picking** (colección `pickings`):
- **Formulario manual:**
  - Campos: Zona (código), Armador (opcional), Fecha, Cantidad (> 0), Tiempo en minutos y Notas.
  - `costo = round(costPerHour ?? costoHoraDefault × min/60 × 100)/100`.
  - Guarda `createPickingRecord` con `fuente: "manual"` y bitácora `picking_manual`.
- **Carga masiva en Excel:**
  - Lee la primera hoja con `sheet_to_json`.
  - Cabeceras normalizadas: zona, armador, fecha, cantidad, tiempo (tiempomin, tiempominutos o minutos) y notas.
  - Una fila sin zona o con cantidad ≤ 0 se ignora.
  - El armador se busca por nombre o correo.
  - Fecha: serial de Excel `(v − 25569)*86400000`, `DD/MM/YYYY` o ISO.
  - Vista previa con Zona, Pallet, Armador, Fecha, Cant., Min. y Costo.
  - Al confirmar, guarda por lotes de 400 con `fuente: "excel"`.
- **Plantilla `plantilla_picking_siamo.xlsx`:** hoja «Picking» con columnas `Zona | Armador | Fecha | Cantidad | Tiempo (min) | Notas` y la fila de ejemplo `Z07, Juan Torres, hoy, 24, 18, ""`.
- **Tabla de registros:** Fecha, Zona, Armador, Cant., Tiempo, Costo, Fuente y Eliminar (con confirmación).

---

## 6. `?mod=reportes`: Reportes

**Archivos:**
- `components/admin/mod-reportes.tsx`;
- `services/reporte-modelo.ts` (contenido, 881 líneas);
- `services/reporte-html.ts`: HTML autocontenido, sin librerías, con Fraunces e Inter de Google Fonts y respaldo del sistema.

Periodo por defecto: 7d.

### 6.1 Pantalla

- **Cuatro tarjetas de tipo:** Ejecutivo, Por armador, Por familia e Incidencias y despacho.
- **Selector de objetivo:**
  - Armador: «★ Todos los armadores (general)», o cada uno como «i. nombre · N marbetes».
  - Familia: «★ Todas las familias (general)», o «código · nombre (creados)».
  - Valor interno `TODOS = "__todos__"`.
- **Botones:**
  - ☾/☀ tema de la vista previa (`postMessage` con `tema-oscuro` o `tema-claro`).
  - ↗ Abrir: blob en una pestaña nueva.
  - ▶ Presentar: `#presentar`.
  - ⎙ PDF: `#imprimir`, que abre el diálogo de impresión → «Guardar como PDF», A4, con gráficos de fondo.
  - ⬇ Descargar HTML interactivo.
- **Nombre del archivo:** `reporte-{tipo}[-todos|-todas|-slug-del-objetivo]-YYYY-MM-DD.html`.
- **Vista previa:** iframe con `srcDoc`, sandbox `allow-scripts allow-modals allow-same-origin allow-popups allow-downloads`.

### 6.2 Exportaciones

| Salida | Cómo |
|---|---|
| HTML | Blob `text/html;charset=utf-8` |
| PDF | Impresión del navegador: portada a sangre, una sección por página, `@page` con pie «Página X de Y», `print-color-adjust: exact` |
| CSV por tabla | Botón de cada bloque «tabla». Separador `;`. Comillas si hay `;`, `"` o salto de línea. Encabezados = `label` de cada columna. Solo las filas visibles después de buscar. Se quita la flecha de orden ▲▼ al final. Prefijo `\ufeff` y `\r\n`. Nombre: título de la tabla en minúsculas → `.csv` |

**Funciones del HTML:**
- portada con anillo animado;
- índice lateral;
- conteo animado;
- tooltips;
- tablas con búsqueda y orden;
- tema claro u oscuro;
- modo presentación (flechas y Esc);
- plan de acción con casillas guardadas en `localStorage`;
- notas del equipo, que salen en el PDF;
- copiar el resumen o enviarlo por WhatsApp o correo (`resumenTexto`);
- atajos P, T y ?;
- comandos externos: `#imprimir`, `#presentar` y `postMessage` (`imprimir`, `presentar`, `tema-oscuro`, `tema-claro`).

**Estado de la portada (`estadoIndice`):** ≥ 85 Excelente; ≥ 70 Bueno; ≥ 55 En atención; en otro caso Crítico.

**Veredicto:**
- `indice ≥ 80` y sin riesgos → bien.
- `≥ 65` y como máximo 1 riesgo → atención.
- En otro caso → riesgo.
- Las **3 claves** son los 3 primeros hallazgos por tono.

### 6.3 Columnas exactas de las tablas (las que se exportan a CSV)

| Reporte / tabla | Columnas (label) | Valor de cada celda |
|---|---|---|
| **Detalle por armador** (Ejecutivo y Todos los armadores) | `#`, `Armador`, `Score`, `Marbetes`, `Unidades`, `Und/h`, `Min/marbete`, `% en meta`, `% incid.` | pos, `armador.name`, score, marbetes, unidades, undHora, `minProm ?? "—"`, `enMeta ?? "—"`, tasaIncidencia |
| **Detalle por familia** (Ejecutivo y Todas las familias) | `Familia`, `Presión`, `Terminados`, `Pendientes`, `Min/marbete`, `Und/h`, `Espera (min)`, `Incid.` | name, presion, terminados, pendientes, `minProm ?? —`, undHora, `esperaProm ?? —`, incidencias |
| **Incidencias que reportó** (armador individual) | `Fecha`, `Familia`, `SKU`, `Nota`, `Estado` | reportadoAt (`dd mmm hh:mm`), zonaCode, «codigo descripcion», `nota || —`, Resuelta/Abierta |
| **N incidencias** (Incidencias y despacho) | `Reportada`, `Familia`, `Marbete`, `Armador`, `SKU`, `Nota`, `Estado`, `Min. resolución` | fecha, nombre de la familia, membreteCode, armadorName, «codigo descripcion», nota, «Resuelta · resueltoPor» o «Abierta», `round(min)` |
| **Todos los camiones** (Incidencias y despacho) | `Camión`, `Rutas`, `Avance %`, `Pallets`, `Recogidos`, `Último terminado` | camion, las 2 primeras rutas, `round(pct*100)`, «terminados/total», recogidos, ultimoFin |
| **Comparativo** «Frente al período anterior» (es un bloque, no tiene CSV) | Indicador, Actual, Anterior, Cambio | 13 filas: Marbetes terminados, Unidades armadas, Unidades por hora, Cumplimiento %, Minutos por marbete, % dentro de la meta, Incidencias, % de incidencias, Espera en cola, Transición, Recogida del patinador, Costo por unidad, Índice operativo. Cambio = `+dif suf (+pct%)` o «igual» |
| **Plan de acción** (bloque) | Prioridad, Acción, Por qué, Indicador, Plazo, Responsable | Se arma de los hallazgos con `accion`. Prioridad: riesgo→Alta (Inmediato), atención→Media (Esta semana), otro→Baja (Próximo período). Indicador por palabra clave del título. Responsable: patinador→«Patinador / supervisor»; Destacado o Reconoc→«Jefe de bodega»; incidencia o SKU→«Inventario / supervisor»; resto→«Supervisor de turno» |

### 6.4 Contenido por tipo de reporte

**KPI base** (`kpisBase`, 6 tarjetas): Marbetes terminados, Unidades armadas, Unidades por hora (con barra de meta), Cumplimiento %, Min. por marbete (% en meta) e Incidencias.

**Ejecutivo:**
- Portada: Índice, más Terminados, Unidades y Cumplimiento.
- Secciones:
  1. Resumen: KPIs y narrativa.
  2. Salud: factores con peso.
  3. Hallazgos.
  4. Tendencia: barras de unidades, área de und/h con meta y comparativo.
  5. Equipo: podio, barras de score (12; verde ≥ 80, ámbar ≥ 60, rojo), barras de und/h (12) y tabla por armador.
  6. Familias: barras de presión (10), mapa de calor y tabla por familia.
  7. Despacho y calidad: dona de camiones (Listos y En proceso) y KPIs de espera, recogida, resolución y costo por unidad.
  8. Plan.
  9. Metodología.

**Armador individual:**
- Se recalcula filtrando los marbetes por `armadorId`.
- Estrella = score con puesto, y promedio del equipo.
- Radar frente al promedio del equipo. Fortaleza: eje ≥ promedio + 5; oportunidad: eje < promedio − 5.
- Puntos, reconocimientos (número de badges `reconocido:`) y transición.
- Evolución: barras de terminados y área de min/marbete con meta.
- «Dónde trabajó»: marbetes por familia, mapa de calor y tabla de incidencias.

**Todos los armadores:**
- Dona de distribución del score: ≥ 80, 60–79 y < 60.
- Barras de score, und/h (gris si está bajo el promedio), marbetes y % de incidencias (rojo si supera el equipo + 2).
- Radar del top 3 frente al equipo y tabla.
- Evolución: terminados, und/h y mapa de calor.
- Plan.

**Familia individual:**
- Se recalcula filtrando por `zonaCode`.
- Veredicto por presión: ≥ 60 riesgo, ≥ 40 atención, en otro caso bien.
- Estrella und/h con `pct = min(100, round(undH/bodegaUndH*50))`.
- SKUs más armados (12), SKUs con incidencias, marbetes por armador y mapa de calor.

**Todas las familias:**
- Dona de presión: alta ≥ 60, seguimiento 40–59, fluyen < 40.
- Barras de presión, pendientes, unidades, und/h, min/marbete e incidencias, más la tabla.
- SKUs, mapa de calor y serie.

**Incidencias y despacho:**
- Causa por palabras clave de la nota:
  - `falt|no hay|vac[ií]a|sin stock|agotad` → Faltante;
  - `da[ñn]|rot|golpe|averi` → Producto dañado;
  - `etiquet|c[oó]digo|ilegible` → Etiqueta / código;
  - `ubicaci|lugar|rack|posici` → Ubicación;
  - con texto → Otra; vacía → Sin detalle.
- Veredicto: tasa ≤ 3 y 0 abiertas → bien; ≤ 6 → atención; en otro caso riesgo.
- KPIs: incidencias, abiertas, tiempo de resolución, camiones completos, recogida y revisados.
- Dona de causas (5), barras por familia y por SKU, serie de incidencias, tabla de detalle, dona de camiones, «Camiones con más pendientes» y tabla de camiones.

**Metodología:** texto fijo con las fórmulas del punto 0.

---

## 7. Resumen de armado del portal de clientes

**Archivos:**
- Endpoint original: `backend/controllers/indicadores-resumen.controller.ts` (`GET /api/indicadores/resumen?companyId&periodo`, con Bearer `INDICADORES_API_TOKEN`). Usa `analizarConComparacion` real.
- Port en Laravel: `app\Modulos\Indega\Backend\Servicios\ResumenServicio.php`.
- Lo consume `app\Integraciones\Indega\IndegaClient.php`:
  - `resumen()` con caché de 120 s, clave `eco.indega.resumen.$p`;
  - correspondencia de periodos: 7d→7d, 30d→30d, mes→30d, 90d→90d, 12m→90d, hoy→hoy;
  - `kpis()` arma las tarjetas.
- Pantalla: `app\Modulos\Portal\Backend\Controladores\ClientesControlador.php` y `app\Modulos\Portal\Frontend\Vistas\show.blade.php`.

**Respuesta:**
```
empresa{id,nombre,jornadaActiva}, periodo{id,desde,hasta}, generado,
kpis{creados,terminados,pendientes,cumplimiento,unidades,undHora,minProm,rendimiento,enMeta,tasaIncidencia,
     incidenciasAbiertas,horasEfectivas,costo,armadoresActivos,camiones,camionesListos,indice,
     pausaMin = round(Σ pauseMs/60000), pausas = Σ pauseCount  (de los marbetes con finishedAt en el periodo)},
anterior{creados,terminados,cumplimiento,unidades,undHora,minProm,rendimiento,enMeta,tasaIncidencia,indice},
metas{minPorMarbete,undHora}, serie[{label,terminados,unidades,undHora,minProm}],
porArmador[10]{nombre,marbetes,unidades,undHora,minProm,score}, porFamilia[12]{codigo,nombre,terminados,pendientes,undHora,presion},
hallazgos[6]{tono,titulo,detalle}
```
Los marbetes se consultan desde `anterior.desde − 3 días`, usando `createdAt`.

**Tarjetas del portal (`IndegaClient::kpis`):**

| Tarjeta | Formato | Mejor si | Meta | Sparkline |
|---|---|---|---|---|
| Marbetes armados (`terminados`) | int | sube | — | serie.terminados |
| Cumplimiento | pct | sube | 95 | — |
| Unidades por hora | dec | sube | `metas.undHora` | serie.undHora |
| Minutos por marbete | dec | baja | `metas.minPorMarbete` | — |
| Incidencias (`tasaIncidencia`) | pct | baja | 2 | — |
| Armadores activos | int | — | — | — |

- Estado con meta: si «mejor si sube», ok cuando es ≥ meta, warn cuando es ≥ 0,8·meta, crit en otro caso. Si «mejor si baja», ok cuando es ≤ meta, warn cuando es ≤ 1,25·meta.
- Δ% = `(v − ant)/|ant|·100`.

**Vista del portal:**
- Las 2 primeras tarjetas suben al resumen general.
- Fila de tarjetas.
- Gráfica combinada «Marbetes armados y ritmo»: barras de terminados y línea de und/h en el eje y1.
- Alertas con los hallazgos: riesgo→crit, atención→warn, bien→ok.
- Barras «Mejores armadores (puntaje)» y «Familias: marbetes pendientes».
- Enlace «Ver en Indega» a `?mod=indicadores`.

---

## 8. Diferencias entre `ResumenServicio.php` y el motor original

Si el objetivo es que el portal muestre lo mismo que el panel, hay que reescribirlo con el motor del punto 0.

| Punto | Original (TS) | ResumenServicio.php |
|---|---|---|
| pendientes | creados en el periodo y no terminados | todo pending o active con `createdAt ≤ hasta`, sin límite de inicio |
| unidades (KPI) | productos marcados en el periodo (`completedAt`) | unidades de los terminados |
| tasaIncidencia | incidentes ÷ productos marcados (completed + incident) del periodo | incidentes ÷ **todos** los productos de terminados y pendientes, incluidos los pendientes |
| enMeta / rendimiento | regla de 3 por marbete (und/h de familia o general; si no, meta fija) | solo meta fija `metaMinutosZona`; `rend = meta·n/minutos` |
| costo | por armador (`costPerHour`, o el valor por defecto) | `horas × costoHoraDefault` |
| armadoresActivos | con terminados **o** productos marcados | solo con terminados |
| score por armador | ponderado 40/25/20/15 | puntos del juego, solo +10, +5 y +1 por producto (sin +2 por incidencia) |
| presión de familia | ponderado 35/25/20/20 | `pendientes/(term + pend)·100` |
| orden por familia | presión | pendientes |
| camiones | solo campo `camion` | `truckKeyOf`: camión o ruta |
| periodo «turno» | filtra `!archived` | filtra por fechas |
| serie por hora | la hora en punto local | `intdiv(desde, 3600000)`, en hora UTC; etiquetas `date('g a')` / `date('j/n')` |
| hallazgos | completos y con comparación | solo cumplimiento, meta, calidad, primera familia con pendientes y destacado |
| hoy | medianoche local del navegador | `strtotime('today')`, con la zona horaria de PHP |

---

## 9. Correspondencia Firestore → PostgreSQL (OpForce)

**Fuentes:**
- Migración: `BaseDeDatos/Migraciones/2026_11_27_000001_create_indega_nucleo_tables.php`.
- Modelos y su `paraVista()`: `Backend/Modelos/*.php`.
- Importador: `ImportadorFirestoreServicio.php`.
- Las fechas son `timestamp(3)`; se pasan a milisegundos con `->ms('COL')`. «paraVista» es el nombre JSON que ya entregan los modelos.

**Leyenda:** ✅ existe · ⚠️ existe con diferencias · ❌ **NO EXISTE en PostgreSQL**.

### companies → `IDG_BODEGAS`

| Firestore | PostgreSQL | Estado |
|---|---|---|
| id | BODE_ID (el original queda en BODE_FIREBASEID) | ✅ |
| name | BODE_NOMBRE | ✅ |
| logoUrl | BODE_LOGO | ✅ |
| jornadaActiva | BODE_JORNADAACTIVA | ✅ |
| jornadaStartedAt | BODE_JORNADAINICIO | ✅ |
| jornadaPausedAt | BODE_JORNADAPAUSA | ✅ |
| jornadaShiftInicio / jornadaShiftFin | BODE_TURNOINICIO / BODE_TURNOFIN | ✅ |
| metaMinutosZona, metaProdHora, costoHoraDefault | BODE_CONFIG->{misma clave} (`$b->cfg('metaProdHora')`) | ✅ |
| turnoMananaInicio/Fin, turnoTardeInicio/Fin, turnoNocheInicio/Fin | BODE_CONFIG->{misma clave} | ✅ |
| pausaMotivos | BODE_CONFIG->pausaMotivos | ✅ |

### zones → `IDG_FAMILIAS`

| Firestore | PostgreSQL | Estado |
|---|---|---|
| id | FAMI_ID | ✅ |
| code | FAMI_CODIGO | ✅ |
| name | FAMI_NOMBRE | ✅ |
| sector | FAMI_SECTOR | ✅ |
| position.x / position.y | FAMI_POSX / FAMI_POSY | ✅ |
| w / h | FAMI_ANCHO / FAMI_ALTO | ✅ |
| prioridad | FAMI_PRIORIDAD | ✅ |
| metaUndHora | FAMI_METAUNDHORA | ✅ |
| reglasSkus / reglasPatrones | FAMI_REGLASSKUS / FAMI_REGLASPATRONES (jsonb) | ✅ |
| catalogo | FAMI_CATALOGO | ⚠️ `paraVista` solo devuelve el conteo (alcanza para la ciudad) |
| products (buscador del plano) | FAMI_PRODUCTOS | ⚠️ `paraVista` solo devuelve el conteo; hay que exponer el arreglo |
| status | FAMI_ESTADO | ✅ (no se usa: el estado se deriva de los marbetes) |

### armadores → `IDG_PERSONAL` (+ `TERCEROS`)

| Firestore | PostgreSQL | Estado |
|---|---|---|
| id | PERS_ID | ✅ |
| name | TERCEROS.TERC_NOMBRE (`->nombre`) | ✅ |
| cedula | TERCEROS.TERC_IDENTIFICACION | ✅ |
| color | PERS_COLOR (con respaldo `COLORES[id % 10]`) | ✅ |
| costPerHour | PERS_COSTOHORA | ✅ |
| rol | PERS_ROL | ✅ |
| zonaAsignadaId / zonaAsignadaCode | FAMI_ID / familia.FAMI_CODIGO | ✅ |
| familiasSupervisa | PERS_FAMILIASSUPERVISA | ✅ |
| movidoAt / movidoPor / movidoMotivo | PERS_MOVIDOAT / PERS_MOVIDOPOR / PERS_MOVIDOMOTIVO | ✅ |
| authUid | USER_ID | ⚠️ En PostgreSQL, recogidoPor y revisadoPor guardan PERS_ID: comparar contra PERS_ID, no contra el uid |
| **badges** (`reconocido:YYYY-MM-DD`, botón Reconocer) | — | ❌ |
| email, index, trend, retrab, activeSession, inviteStatus | — | ❌ (las seis pantallas no los usan) |
| prodH / cumpl / inc | PERS_PRODH / PERS_CUMPL / PERS_INC | ✅ (no se usan en estas pantallas) |

### membretes → `IDG_MARBETES`

| Firestore | PostgreSQL | Estado |
|---|---|---|
| id | MARB_ID | ✅ |
| code | MARB_CODIGO | ✅ |
| zonaId | FAMI_ID | ✅ |
| zonaCode | familia.FAMI_CODIGO | ✅ |
| armadorId | PERS_ID | ✅ |
| armadorName | armador.tercero.TERC_NOMBRE | ⚠️ Derivado: si se borra la persona se pierde. Usar `withTrashed` |
| status | MARB_ESTADO | ✅ |
| ruta / rutaNombre / placa / etiqueta | MARB_RUTA / MARB_RUTANOMBRE / MARB_PLACA / MARB_ETIQUETA | ✅ |
| pallet / palletTotal / fechaEntrega | MARB_PALLET / MARB_PALLETTOTAL / MARB_FECHAENTREGA | ✅ |
| familia | MARB_FAMILIATEXTO | ✅ |
| camion | MARB_CAMION | ✅ |
| totalProducts / totalUnits | MARB_TOTALPRODUCTOS / MARB_TOTALUNIDADES | ✅ |
| createdAt | MARB_FECHACREADO | ✅ |
| assignedAt | MARB_ASIGNADOAT | ✅ |
| startedAt | MARB_INICIOAT | ✅ |
| claimedAt | MARB_TOMADOAT | ✅ |
| finishedAt | MARB_FINAT | ✅ |
| durationMs | MARB_DURACIONMS | ✅ |
| pauseMs / pauseCount | MARB_PAUSAMS / MARB_PAUSAS | ✅ |
| pausedAt | MARB_PAUSADOAT | ✅ |
| pausaMotivo / pausas | MARB_PAUSAMOTIVO / MARB_PAUSASDETALLE | ✅ |
| recogidoAt / recogidoPor | MARB_RECOGIDOAT / MARB_RECOGIDOPOR (PERS_ID) | ✅ |
| revisadoAt / revisadoPor / revisionNota | MARB_REVISADOAT / MARB_REVISADOPOR / MARB_REVISIONNOTA | ✅ (`paraVista` no entrega `revisadoPor`, solo el nombre: hay que añadirlo) |
| archived | MARB_ARCHIVADO | ✅ |
| **archivedAt** (clave de las jornadas de Historial) | MARB_ARCHIVADOAT | ⚠️ La columna existe, pero `paraVista()` **no** la entrega: hay que añadirla |
| asignadoPorName | MARB_ASIGNADOPOR | ✅ |
| asignadoPor (uid) | — | ❌ (no se usa) |
| archivedBy | — | ❌ (no se usa) |
| complementos | se unen a los productos (MAPR_AGREGADOAT / MAPR_QUITADOAT) | ⚠️ |

### membretes.products[] → `IDG_MARBETES_PRODUCTOS`

| Firestore | PostgreSQL | Estado |
|---|---|---|
| codigo / descripcion | MAPR_CODIGO / MAPR_DESCRIPCION | ✅ |
| cantidad / cantidadReal | MAPR_CANTIDAD / MAPR_CANTIDADREAL | ✅ |
| status | MAPR_ESTADO | ✅ |
| completedAt | MAPR_COMPLETADOAT | ✅ |
| incidentNote | MAPR_INCIDENCIANOTA | ✅ |
| incidentResolvedAt | MAPR_INCIDENCIARESUELTAAT | ✅ |
| incidentResolvedByName | MAPR_INCIDENCIARESUELTAPOR (es un nombre) | ✅ |
| incidentResolutionNote | MAPR_INCIDENCIARESOLUCION | ✅ |
| **incidentResolvedBy** (uid; ubica al supervisor en la ciudad y cuenta sus incidencias resueltas) | — | ❌ (solo hay nombre) |
| índice del producto (`productIndex`) | MAPR_ORDEN, o MAPR_ID para resolver | ✅ |

### activity → `IDG_BITACORA`

| Firestore | PostgreSQL | Estado |
|---|---|---|
| type | BITA_TIPO | ✅ |
| message | BITA_MENSAJE | ✅ |
| zoneCode | BITA_FAMILIA | ✅ |
| armadorId | PERS_ID | ✅ |
| armadorName | BITA_PERSONA | ✅ |
| quantity | BITA_CANTIDAD | ✅ |
| actorName | BITA_ACTORNOMBRE | ✅ |
| actorId | BITA_ACTOR | ⚠️ El importador lo deja en null |
| createdAt | BITA_FECHA | ✅ |

### sessions → `IDG_SESIONES`

| Firestore | PostgreSQL | Estado |
|---|---|---|
| zoneCode | SESI_FAMILIACODIGO | ✅ |
| startTime / endTime | SESI_INICIO / SESI_FIN | ✅ |
| duration (s) | SESI_DURACION (s) | ✅ |
| armadorId | PERS_ID | ✅ |
| pauseMs / pauseCount | SESI_PAUSAMS / SESI_PAUSAS | ✅ |

`EstadoServicio::panel` todavía no las entrega: la gráfica de ritmo las necesita como respaldo.

### Otras colecciones

| Firestore | PostgreSQL | Estado |
|---|---|---|
| jornadas | IDG_JORNADAS (JORN_INICIO, JORN_FIN, JORN_TURNOINICIO/FIN, JORN_RESUMEN) | ✅ (las pantallas originales no la usan) |
| **pickings** (companyId, zoneCode, armadorId, fecha, cantidad, tiempoMinutos, costo, fuente, notas, createdAt, createdBy) | — | ❌ Sin tabla ni importador. Lo necesita Historial → Registrar picking |
| **prioridades** (truckKey, label, nivel, razon, marcadoPor, marcadoPorName, at) | — | ❌ Sin tabla. Lo necesitan el Despacho, las alertas de prioridad y el orden de los camiones |
| **presencia** (señal, batería, pérdidas, voz) | — | ❌ Lo necesita la tabla «Señal del equipo» |
| **t2Config / t2Dias / t2Historial** (Cargue T2, muelle por andén) | — | ❌ |

### Lo que falta en el backend para estas pantallas

- **Un endpoint de análisis.** `EstadoServicio::panel()` solo carga marbetes `delTurno()` (no archivados) y 60 registros de bitácora. Analítica, Indicadores, Desempeño, Historial, Reportes y el portal necesitan **también los archivados**, filtrados por fechas, sobre `MARB_FECHACREADO`, `MARB_FINAT` y `MAPR_COMPLETADOAT`, con margen para el periodo anterior.
- **Los nombres de los armadores retirados.** Para conservarlos, el análisis debe cargar `Personal::withTrashed()`.
- **La zona horaria.** Todos los cortes de día y hora deben calcularse en la hora de la bodega (America/Bogota), como hacía el navegador. `ResumenServicio` usa la zona de PHP.
- **Lo que ya existe en Laravel y sirve:**
  - `TiempoEsperadoServicio` (regla de 3);
  - Reverb (`OperacionActualizada`) y el refresco de `panel.js`;
  - la carga de Three.js de `estiba-3d.js`;
  - las rutas `personal/{id}/familia`, `productos/{id}/resolver` y `familias/{id}`.
