# INDEGA · un día completo de operación

Implementación del tablero **«Indega completo: un día de operación con todas las funciones»**: lo que ya estaba montado más las funciones de WMS que faltaban, **sin inventario por ubicación ni escaneo por código** (decisión del 11 de diciembre de 2026). **Actualización:** el inventario por ubicación, lote y vencimiento llegó después desde la app Indega (WMS fase 1): ver [indega-inventario.md](indega-inventario.md). Sin inventario, las devoluciones y los envases se registran por ruta y cliente (cantidades y motivos) pero no se reubican en un stock, y los bloqueos son por SKU, marbete o camión, no por lote.

Todo se construyó **sobre lo que ya existía**, sin duplicar:

| Ya existía y se reutiliza | Cómo |
|---|---|
| Marbetes, familias, cola, tiempo esperado, score | Los kits, los bloqueos y la auditoría se enganchan a `MarbetesServicio`, `TiempoEsperadoServicio` y al `Motor` de análisis |
| Cargue T2 (Transporte) | Sus **andenes son las puertas**. El contrato del Núcleo `PlanCargueT2` gana `marcarRuta()`: pasar a puerta marca el **ingreso** y cerrar el manifiesto marca la **salida** |
| Prioridad del camión (crítico / urgente) | Misma clave de camión (`cam:…` / `ruta:…`) para citas, patio, bloqueos y manifiestos; ordena la fila del patio |
| Mantenimiento (equipos, lecturas, OT) | Contrato nuevo del Núcleo `EquiposMantenimiento`, implementado por Mantenimiento: estado del equipo, horómetro como lectura (origen `INDEGA`) y falla → OT correctiva. Indega no guarda planes ni estados |
| Clientes de OpForce (`CLIENTES`) | Las tarifas de la facturación logística se atan al cliente |
| Bitácora, tiempo real (Reverb), bodegas y acceso por bodega, permisos | Todo lo nuevo escribe en `IDG_BITACORA`, avisa por el canal de la bodega y respeta el acceso por bodega |

## Las 14 piezas y dónde quedaron

| # | Pieza | Pantalla | Código |
|---|---|---|---|
| 1 | Planeación de capacidad | Panel › Planeación de capacidad · Supervisor › Despacho (plan de gente) | `Servicios/Planeacion/CapacidadServicio` (se guarda en `IDG_JORNADAS.JORN_PLAN` al iniciar la jornada) |
| 2 | Citas de muelle | Panel › Muelles y patio › Agenda | `Servicios/Muelle/CitasServicio` · `IDG_CITAS` |
| 3 | Patio y paso a puerta | Panel › Muelles y patio › Patio · Supervisor › Despacho | `CitasServicio::llegada / fila / pasarAPuerta / salida` |
| – | Portería automática (cámara de placas) | Panel › Muelles y patio › Portería · Supervisor › Despacho | `Servicios/Muelle/PorteriaServicio`, `Controladores/Porteria/CamaraControlador` · `IDG_PORTERIA` |
| 4 | Kits y promociones | Configuración › Despacho y retornos · Marbetes (marcar kit) · app del armador (receta) | `Servicios/Operacion/KitsServicio` · columnas `MARB_TIPO`, `MARB_KITTIPO`, `MARB_KITS` |
| 5 | Bloqueos | Panel › Bloqueos | `Servicios/Operacion/BloqueosServicio` · `IDG_BLOQUEOS` |
| 6 | Auditoría de pallets | Panel › Despacho › Auditoría · Supervisor › Despacho | `Servicios/Despacho/AuditoriaServicio` · `IDG_AUDITORIAS`, `MARB_AUDITAR` |
| 7 | Remisión y manifiesto | Panel › Despacho (imprimir / PDF) | `Servicios/Despacho/ManifiestosServicio` · `IDG_MANIFIESTOS` |
| 8 | Carga con manifiesto y cross-dock | Patinador › Cargue · Panel › Despacho › Manifiestos | `ManifiestosServicio` · `IDG_MANIFIESTOS_PALLETS` |
| 9 | Devoluciones | Patinador › Regreso · Supervisor › Retornos · Panel › Devoluciones y envases | `Servicios/Retornos/DevolucionesServicio` · `IDG_DEVOLUCIONES` |
| 10 | Envases retornables | Patinador › Regreso · Panel › Devoluciones y envases › Envases | `Servicios/Retornos/EnvasesServicio` · `IDG_ENVASES` |
| 11 | Tarifas de bodega (se cobran en la prefactura de OpForce) | Panel › Tarifas de bodega (permiso `indega-facturar`); la prefactura, en Facturación › Lotes de prefactura | `Servicios/Facturacion/ServiciosBodegaServicio` · `IDG_TARIFAS` → `PREFACTURAS_LINEAS` |
| 12 | Gestión de equipos | Panel › Equipos · Supervisor › Despacho | `Servicios/Equipos/EquiposBodegaServicio` · `IDG_EQUIPOS`, `IDG_EQUIPOS_USOS` |
| 13 | Varias bodegas | Ya existía (bodegas y acceso por bodega, auditoría 2026-12 M17) | `Apoyo/Contexto`, `IDG_BODEGAS_USUARIOS` |
| 14 | Seguridad y auditoría | Ya existía: sesión de OpForce verificada en el servidor, permisos por rol y bodega, sin API de Firebase ni `/api/debug-admin`, personal inactivo no entra; los modelos nuevos heredan la auditoría antes/después (`ModelWithSoftDeletes`) | — |

Indicadores nuevos (cumplimiento de citas, tiempo en patio y en puerta, cargue, auditoría, devoluciones, envases, bloqueos, equipos, planeado vs real) en **Indicadores › Muelle y despacho** (`GET n/analisis/operacion`, `Servicios/Analisis/IndicadoresOperacion`). Operación en vivo muestra una franja «Muelle y despacho» con los pendientes de cada pantalla.

## Datos que ya no se digitan

Pedido del usuario (12-dic): «si en el marbete dice la placa de los camiones y a qué andén van… que lo demás se llene, no estar llenando lo mismo varias veces». Inventario del flujo del camión: qué se pedía a mano, dónde ya existía el dato y qué pasa ahora.

Fuentes: **marbete** = `IDG_MARBETES` (placa, camión, ruta, nombre de ruta, pallets y unidades; viene de la carga SAP / PDF MBT) · **T2** = tablero Cargue T2 por el contrato `PlanCargueT2` (andén = puerta, orden, estado) · **cita** = `IDG_CITAS` · **manifiesto** = `IDG_MANIFIESTOS` y sus envases (`IDG_ENVASES`) · **previo** = un registro anterior de la misma placa.

| Paso (pantalla) | Campo | ¿Dónde ya existía? | Ahora |
|---|---|---|---|
| Crear cita (Muelles › Agenda) | Camión | marbete | Se elige de la lista (los que no tienen cita, primero) |
| | Placa | marbete | Viene sola, marcada «del marbete»; se puede corregir |
| | Ruta(s), pallets, unidades, avance | marbete | Se muestran en la ficha del camión; la ruta se guarda sola en la cita |
| | Puerta | T2 (andén de su ruta) | Viene sola, «del T2»; si se deja vacía, el servidor la pone igual |
| | Hora (llega / sale) | T2 + avance de sus marbetes (sugerencia) | Viene sola, «sugerida» (primera franja libre cuando su carga esté lista) |
| | Transportador | previo (última cita de esa placa) | Viene solo, «última visita»; si no hubo visita, se escribe |
| | Conductor | — (no se pide en la cita) | — |
| Llegada a patio · portería (cámara) | Placa | la lee la cámara | Se normaliza y se busca en citas y marbetes: identifica cita, camión y puerta (se muestran en la lectura, «por la placa») |
| Llegada a mano (panel y celular del supervisor) | Placa o camión | marbete / cita | Placas del turno para escoger (autocompletar); escrita como sea («xyz 789», «XYZ-789»). El aviso dice qué camión, puerta y cita se encontraron |
| Pasar a puerta (panel y celular) | Puerta | cita → si no tiene, T2 | El botón ya trae la puerta («A puerta ANDEN 1»); solo se pregunta si la ruta no está en el T2 |
| Auditoría de pallets | Errores, nota | — | Sin cambio: no se digita nada del camión (marbete y armador ya vienen) |
| Generar manifiesto (Despacho) | Placa, ruta, puerta, pallets, orden de cargue | cita / marbete / T2 | Ya se tomaban solos; ahora la ficha los muestra con su origen |
| | Cliente de los envases | previo (última salida de envases de esa ruta) | Viene solo, «última salida de la ruta»; editable |
| | Sellos, envases que salen, despacho parcial | — | Se siguen escribiendo (cambian en cada viaje) |
| Firma del conductor (panel y celular del patinador) | Conductor | previo (último manifiesto de esa placa) | Viene lleno, «último viaje de la placa»; se corrige si cambió |
| Salida (cámara / a mano) | Placa | cita / marbete | Se encuentra la visita por la placa de la cita o por el camión de sus marbetes |
| Regreso: devoluciones (panel y celular) | Camión | cita en «De regreso» | Se elige el camión **o se escribe su placa** |
| | Ruta | cita | Viene sola, «de la cita» |
| | Cliente | manifiesto (envases y cross-dock) | Viene solo si el manifiesto tenía un cliente; si tenía varios, se ofrecen en la lista |
| | Camión y manifiesto | cita / manifiesto | Se guardan solos (`DEVO_CAMION`, `MANI_ID`) |
| | SKU, cantidad, motivo, marbete del error | — | Se siguen escribiendo (es lo que volvió) |
| Regreso: envases (panel y celular) | Ruta, cliente | manifiesto (ruta y cliente con que salieron) | Con el camión o su placa, el retorno usa la misma ruta y cliente de la salida, así el saldo cuadra en una sola fila |
| | Tipo y cantidad | — | Se siguen contando |
| Facturación logística | — | datos de Indega día por día | No aplica: no se digita nada del camión |
| Búsqueda de marbetes | Placa | marbete | Se compara normalizada («xyz 789» encuentra XYZ789) |

**Una sola regla de placa:** `Backend/Servicios/Apoyo/Placa.php` (`normalizar`, `oNula`, `valida`, `sql`) y su gemela `IDG.placa()` en `core.js`: mayúsculas, sin espacios, guiones ni puntos. La usan la carga SAP de marbetes (`ImportadorSapServicio`), citas, portería y llegada a mano, manifiesto, regresos y búsquedas. Reemplaza a `PorteriaServicio::normalizarPlaca/placaValida`. La migración `2026_12_12_000001_normalizar_placas` deja normalizadas las placas guardadas (marbetes, citas, manifiestos y portería); es idempotente y no toca `MARB_CAMION` (la clave del camión que ordena la cola y la prioridad).

**Dónde está la lógica (sin tablas ni columnas nuevas):**

* `CitasServicio::propuestas()` (placa, rutas, puerta, hora, transportador por camión, sobre `sugerir()`), `ultimosDatos()` (transportador y conductor de la última vez de una placa), `placasConocidas()`, `visitaAbierta()`, `regresos()` / `regreso()` (viaje de un regreso: ruta, camión, manifiesto, clientes y la ruta de sus envases) y `mensajeLlegada()`. `guardar()` completa la cita nueva con la propuesta cuando faltan puerta, hora o transportador; lo escrito siempre manda.
* `DevolucionesServicio::completar()` y `EnvasesServicio::registrarConViaje()` completan el regreso con la cita o la placa. `ManifiestosServicio` agrega `conductorSugerido`; `DespachoControlador` agrega `clienteEnvases`.
* Pantallas: `panel-operacion-comun.js` gana `Op.de()` (marca «vino solo»), `Op.autollenar()` (llena sin pisar lo escrito; al corregir, la marca queda tachada) y el evento `data-op-cambio`. Lo usan `panel-muelles.js`, `panel-despacho.js`, `panel-retornos.js` y `piso-operacion.js`.
* Pruebas: `Pruebas/PlacaTest.php` (pura) y `Pruebas/CamionAutollenadoTest.php` (escribe datos: solo en base de ensayo, en transacción, con una bodega y un Cargue T2 de prueba; en `zafora_nueva` se salta).

**Lo que se sigue digitando y por qué:** sellos, envases que salen, despacho parcial, SKU/cantidad/motivo de devoluciones y conteo de envases que vuelven cambian en cada viaje y no están en ningún otro lado. El transportador y el conductor se escriben la primera vez que llega una placa; desde ahí vienen solos. La puerta se pide solo si la ruta no está en el Cargue T2.

## Orden de cargue y camión 3D

Pedido del usuario (12-dic): ver «el modelo 3D… la ruta de despacho, todo el flujo del camión, cómo va cargando estiba por estiba y cómo se ordena en el camión, para priorizar qué sale primero y qué último… también es importante el orden de cómo montan las cosas dentro del camión».

**Qué es `MARB_PALLET`.** No es un número de pallet: es la **posición en el camión**, leída del pie del marbete (`KA2A01-1-C1` → `C1`). `MARB_PALLETTOTAL` es cuántos pallets lleva la carga. El camión es de **bahías laterales** (se carga y descarga por los costados). Significado confirmado por el usuario:

| Parte | Significa |
|---|---|
| Letra `A` / `C` | Lado del camión |
| Número `1`..`5` | Bahía, de la cabina hacia atrás (1 junto a la cabina) |
| `-I` / `-S` | Inferior (abajo, se monta primero) / superior (encima). Sin sufijo = pallet de altura completa |
| `SUELTOS` | Productos sueltos, aparte |

Valores reales en la base (dic-2026): A1..A5, C1..C5, A3-I, A3-S, A5-I, A5-S, C3-I, C3-S, C5-I, C5-S y SUELTOS. Varios marbetes con la misma posición son **un mismo pallet físico** (un pallet puede llevar varias familias). Cualquier otro código (p. ej. «H12», que pone el lector del PDF cuando no encuentra la posición) es inválido: va al final con un aviso.

**Orden de cargue sugerido** (por los costados): bahía 1 → 5; dentro de cada bahía, lado A y luego lado C; en cada posición primero el inferior (o el completo) y después el superior (el superior **nunca** antes que su inferior); al final los sueltos, luego los cross-dock y por último lo que no tiene posición válida. Ejemplo: `A1, C1, A2, C2, A3-I, A3-S, C3-I, C3-S, A4, C4, A5-I, A5-S, C5-I, C5-S, SUELTOS`. Si un `-S` no tiene su `-I` (ni un completo) en la misma bahía y lado, se avisa. El orden de la **cola de marbetes** (prioridad CRÍTICO/URGENTE → tablero T2 → preferencia/código/llegada) no cambia.

**Una sola regla:** `Backend/Servicios/Despacho/PosicionPallet.php` (`normalizar`, `leer` → lado, bahía, nivel, suelto, válido y etiqueta «Bahía 3 · lado C · abajo»; `clave`/`comparar` para ordenar; `plano()` agrupa por pallet físico, numera, da el estado de cada pallet —en cola, armando, listo o cargado— y dice cuál **sigue**, qué bahías están vacías y los avisos). Su gemela en el navegador: `IDG.posicion()` y `IDG.compararPosicion()` en `core.js` (igual que la placa).

**Corrección del manifiesto.** `ManifiestosServicio::generar` ordenaba con `(int) MARB_PALLET` («C1» vale 0, todo quedaba en 0 y salía por código). Ahora `MAPA_ORDEN` es el número del pallet físico en el orden de cargue (los marbetes de la misma posición comparten número) y la descripción lleva la posición (`… · C3-I (de 11)`). `vista()` ordena siempre por la posición del marbete (así un manifiesto viejo también se ve bien), devuelve `posicion` por pallet, `plano` y `siguiente`. El cross-dock va al final (antes quedaba con orden 0, de primero). La remisión impresa trae la columna Posición. No había manifiestos guardados en la base real, así que no hubo que corregir datos.

**Dónde se ve:**

* **Operación en vivo › 🚚 Despacho:** botón **Lista / 3D**. En 3D, **Camiones** (port de `despacho-scene.tsx`: una bahía por camión, hasta 48, de a 10 por fila; plataforma con un pallet por marbete en el orden de cargue —gris en cola, media caja naranja armando, verde listo—; tráiler que se llena según el % listo; cabina con el color de la prioridad y faro si está priorizado) y **Muelle T2** (port de `muelle-scene.tsx`: una bahía por andén del Cargue T2 en el orden del tablero, el camión en la puerta —«Cargando» si tiene ingreso— con su plataforma y detrás su cola 2.º, 3.º…; datos de `MuelleT2Servicio` que ya llegan en el estado). Paleta clara/oscura, rótulos HTML, dibujo bajo demanda, calidad automática y sin animación con `prefers-reduced-motion`. Tocar un camión abre su ficha. `Frontend/Scripts/despacho-3d.js`.
* **Ficha del camión** (Operación en vivo, desde la lista, el 3D o la búsqueda): «El camión por dentro»: siguiente a cargar, el camión en 3D (o visto desde arriba) y el orden de cargue con lo ya cargado; los marbetes salen en orden de cargue con su posición.
* **Despacho › Camiones › «Por dentro»** y **Despacho › Manifiestos** (detalle): el mismo camión en 3D, «Siguiente: C2 · Bahía 2 · lado C», la lista en orden y la columna Posición.
* **Celular del patinador › Cargue:** «Siguiente…», el camión visto desde arriba (o en 3D con un toque), y la lista del manifiesto en orden con la posición de cada pallet; el siguiente va resaltado y lo cargado con ✓.

**El camión por dentro** (`Frontend/Scripts/camion-3d.js`, una sola implementación para las tres pantallas; Three.js con el cargador común `IDG.cargarThree` de `core.js`, que ahora usan también la Ciudad 3D y la estiba): 10 posiciones (A1..A5 y C1..C5) en las bahías del camión, cada una con un pallet completo o dos niveles, y la zona de sueltos al fondo. Cada pallet en su sitio y del color de su estado (en cola = fantasma gris, armando = naranja a media altura, listo = verde, cargado = azul), con su número de orden encima; el siguiente late en amarillo; las bahías vacías se marcan punteadas. Tocar un pallet dice posición, estado, familias, unidades y marbetes. Sin WebGL (o en el celular por defecto) se ve el plano desde arriba: los dos lados, las 5 bahías (↓ abajo / ↑ arriba) y los sueltos. Datos: `GET clientes/indega/n/despacho/camion?clave=cam:…` (`ManifiestosServicio::planoCamion`: marbetes del turno + lo cargado en el manifiesto vigente).

**Pruebas:** `Pruebas/PosicionPalletTest.php` (pura: todos los valores reales, escrituras raras, inválidos, orden completo, `-S` nunca antes que su `-I` aunque lleguen barajados, sueltos e inválidos al final, cross-dock, agrupación por pallet físico, estado y siguiente) y `Pruebas/OrdenCargueManifiestoTest.php` (escribe datos: solo en base de ensayo; carga SAP en desorden → manifiesto en orden, número compartido por pallet físico, cross-dock al final, siguiente tras cargar y plano del camión).

**Lo que no se hizo:** el orden es una **sugerencia** (no bloquea marcar un pallet fuera de orden: el patinador puede necesitar cambiarlo en el muelle). No se sabe el tamaño real de cada pallet ni el peso: el 3D usa medidas fijas. El muelle 3D solo aparece si hay tablero de Cargue T2 ese día.

## Reglas principales

* **Planeación**: horas = Σ tiempo esperado de los marbetes pendientes (la regla de 3 de cada familia; los kits, kits × minutos). Horas efectivas = turno − almuerzo − pausas permitidas (tope: un cuarto del turno). Personas = horas × (1 + colchón) ÷ horas efectivas. Patinadores = pallets ÷ (pallets/h × horas efectivas). Con la jornada en curso calcula también cuánta gente hace falta para terminar antes del fin del turno.
* **Citas**: nunca dos camiones en la misma puerta y franja (se valida al guardar). La sugerencia toma el andén del Cargue T2 como puerta, el orden T2 (y la prioridad) y la hora en que su carga estará lista (trabajo restante ÷ armadores).
* **Patio**: al llegar, si su puerta está libre y su carga casi lista (`cargaListaPct`) pasa directo; si no, a la fila: crítico → urgente → hora de cita → llegada. Alerta pasado `patioAlertaMin`.
* **Portería**: `POST indega/porteria/{bodega}/evento` con `X-Indega-Clave` (se guarda solo la huella SHA-256; la clave se crea en Configuración y se muestra una vez). Placas válidas: `ABC123`, `ABC12D`, `R12345`. Confianza bajo `porteriaConfianzaMin`, placa sin cita ni marbetes o salida de un camión bloqueado o sin manifiesto cerrado → **excepción** para una persona.
* **Bloqueos**: lo bloqueado sale de la cola (servidor y celular), no se asigna ni se termina; si se estaba armando queda en pausa «Bloqueo» sin tope (no corre el tiempo) y se reanuda solo al desbloquear. Camión bloqueado: no cierra manifiesto y la salida queda como excepción en portería. Solo `indega-bloquear`.
* **Auditoría**: al terminar cada marbete se decide la muestra: 1 de cada `auditoriaCada` pallets del armador (el primero siempre) y 1 de cada `auditoriaRiesgoCada` si es nuevo o tuvo errores recientes. Un pallet con error sin corregir no deja generar ni cerrar el manifiesto. Los errores de auditoría y las devoluciones por error de despacho cuentan en la **calidad** del score del armador (`Motor`: `erroresCalidad`, `tasaCalidad`).
* **Manifiesto**: no se genera con marbetes pendientes o bloqueados, ni con la muestra sin auditar (salvo despacho parcial con motivo, que aprueba el supervisor). Consecutivo por bodega. Orden de cargue por los costados según la posición del pallet (ver «Orden de cargue y camión 3D»). No cierra si faltan pallets.
* **Devoluciones**: motivo obligatorio (rechazo, dañado, vencido, error de despacho). El error de despacho se liga al marbete (por código o por el camión y el SKU) y a su armador.
* **Envases**: saldo = salió − volvió ± ajuste, por ruta, cliente y tipo; tolerancia y alerta configurables.
* **Facturación**: servicios contados con los datos de Indega día por día (cajas movidas, pallets armados, kits, cargues, horas extra después del fin del turno), cada día con la tarifa vigente ese día. Ajustes con motivo; margen = total − costo de mano de obra del periodo (el del motor de análisis). Aprobada → CSV para contabilidad (queda «exportada»).

Todos los parámetros (colchón, franjas, tolerancias, muestras, confianza de la cámara, envases y kits) son valores de partida: se cambian en **Configuración › Despacho y retornos**.

## Puesta en marcha

```bash
docker compose exec web php artisan migrate --force   # crea las tablas nuevas y los permisos indega-bloquear e indega-facturar
```

1. Asigne `indega-bloquear` (administración / calidad) e `indega-facturar` en Seguridad › Roles si no son owner/admin.
2. Configuración › Despacho y retornos: revise los parámetros, cree los tipos de envase y de kit, y cree la clave de la cámara de portería.
3. Arme el Cargue T2 del día en Transporte: sus andenes son las puertas de las citas.
4. Equipos: agregue montacargas, patinadores y baterías con su placa; si no están en Mantenimiento, se registran allá (Indega no tiene catálogo propio de equipos).

## Verificación

* `app/Modulos/Indega/Pruebas/DiaCompletoTest.php`: reglas puras (placas, franjas, muestra, capacidad, saldo de envases, tarifa vigente por día, tiempo de kits y calidad en el score).
* Se recorrió el día completo contra PostgreSQL por HTTP (panel, app del supervisor y del patinador y la cámara): kit, bloqueo y desbloqueo, armado, muestra de auditoría, citas sin choque, lectura de la cámara (válida, dudosa y con clave errada), patio → puerta, auditoría con error y corrección, manifiesto con envases y cross-dock, cargue pallet por pallet, firma y cierre, salida y regreso por cámara, devoluciones (error de despacho ligado al armador), envases, equipos y prefactura (tarifas, ajuste, aprobación, CSV e impresión). Además, las pantallas nuevas se abrieron en un navegador sin errores de JavaScript.

## Rendimiento del armador

Pedido del usuario (12-dic): «se está demorando mucho el sistema del armador, doy clic y se demora mucho en recibir y avanzar».

**Medición.** Copia de la base real (`zafora_ensayo_armador`, 175 marbetes de prueba + los de la carga), un armador de prueba creado solo ahí y todas sus acciones por HTTP, cada petición con una aplicación Laravel nueva (como Apache) y contando las consultas. Script: `scripts/orden/apoyo/medir-armador.php` (instrucciones en su cabecera; la base de ensayo se borró al terminar). Mediana de 3-4 rondas, en milisegundos del servidor:

| Acción | Antes | Después | Consultas | Respuesta |
|---|---:|---:|---:|---:|
| Solo Laravel (ping) | 2 289 | 166 | 4 → 11 (sesión y caché en la base) | — |
| Cargar la app | 2 798 | 295 | 29 | 340 KB (una vez) |
| Estado / refresco (cada 15 s) | 4 190 | 224 | 29 | 90 → 80 KB, **≈8 KB con gzip** |
| Tomar marbete | 2 800 | 286 | 41 → 42 | |
| Marcar producto | 4 582 | 271 | 38 | |
| Parte (capa) | 7 884 | 245 | 38 | |
| Incidencia | 3 839 | 273 | 40 → 41 | |
| Deshacer | 3 961 | 252 | 37 → 38 | |
| Pausar | 4 668 | 254 | 35 → 34 | |
| Reanudar | 3 726 | 255 | 33 → 31 | |
| Terminar | 3 880 | 333 | 60 → 62 | |

Por Apache (lo que ve el celular), `GET /indega/piso/ping` pasó de **5 a 15 s** a **0,2-0,4 s**. Y en el celular marcar un producto, pausar y reanudar ya responden al instante (ver abajo): el tiempo del servidor no se espera.

**Qué lo hacía lento** (casi nada era de Indega: el SQL de cada clic sumaba 40-250 ms):

1. **Docker sobre Windows:** `app/`, `config/`, `routes/` y `storage/` están montadas desde Windows y cada operación de archivo tarda decenas de milisegundos (medido: 170 ms por escribir-leer-borrar un archivo en `storage/`).
   * PHP revisaba la fecha de los ~2 000 archivos de Laravel casi en cada petición (`opcache.revalidate_freq=2`). Ahora 60 s (`docker/php-uploads.ini`, que ya estaba montado como `zz-uploads.ini`). Un cambio de código PHP se ve en máximo un minuto, o al instante con `docker exec app-web-1 apachectl -k graceful`.
   * La sesión y el límite de peticiones (caché) escribían archivos en `storage/` en cada clic. Ahora van a la base: `SESSION_DRIVER=database` y `CACHE_DRIVER=database` en `.env` (tablas `sessions`, `cache` y `cache_locks`, migración idempotente `app/Nucleo/BaseDeDatos/Migraciones/2026_12_12_000010_tablas_sesiones_y_cache.php`). Las vistas compiladas van a `/tmp/opforce-vistas` del contenedor (`VIEW_COMPILED_PATH`). Respaldo del `.env` anterior: `Downloads/respaldos-zafora/.env.antes-rendimiento-armador-20261212`. Al cambiar el driver, quien no tenía «recordarme» tuvo que volver a entrar una vez (el personal de piso entra con «recordarme», así que vuelve solo).
   * Las rutas no estaban en caché (alguien corrió `route:clear`): 1 379 rutas leídas de 30 archivos en cada clic. El contenedor hace `route:cache` al arrancar; se volvió a correr.
   * `ModulosServiceProvider` buscaba los archivos de los 23 módulos con `glob()` y cargaba cientos de clases para el mapa morph en cada petición (~1 s). Ahora: el mapa morph se guarda en `bootstrap/cache/opforce-morph.php` (se rehace solo si cambia `clases-reubicadas.php`) y, con las rutas en caché, el índice de módulos en `bootstrap/cache/opforce-modulos.php`. **Si alguien edita un archivo de rutas después de `route:cache`, la caché se borra sola** (la ruta nueva funciona de una vez, en modo lento) y queda en el log; para volver a la versión rápida: `docker exec app-web-1 php artisan route:cache`. `route:clear`, `optimize` y `optimize:clear` también borran el índice.
   * En AWS nada de esto aplica (la imagen trae el código adentro, `validate_timestamps=0` y las cachés hechas al arrancar).
2. **Un error que tumbaba la app** con dos o más armadores en local: el ranking pedía el color del avatar con `paraVista()`, que carga la familia de cada armador (en producción eran consultas de más; en local, error 500 por `preventLazyLoading`). Ahora `Personal::color()`.
3. **Indicadores del armador:** en cada clic se cargaban **todos los marbetes de su historia con todos sus productos** (crece sin límite con los meses) para sumar los puntos históricos. Ahora los del turno salen de lo ya cargado y los archivados vienen sin productos, con los conteos en SQL (`EstadisticasArmadorServicio::marbetesDe`). Lo mismo al terminar (`guardar`).
4. **Usos de cada motivo de pausa:** una consulta por motivo en cada clic; ahora una sola pasada (`MarbetesServicio::contarUsosMotivos`).
5. **Lo que baja el celular:** el estado iba sin comprimir (Apache no comprime `application/json`) y con los productos de los marbetes ya terminados. Ahora `ArmadorControlador::json()` lo manda con gzip (~80 KB → ~8 KB) y los terminados/cancelados van sin productos (el celular no los usa).
6. `TiempoReal::avisar` no bloquea: con `BROADCAST_DRIVER=null` (local y AWS hoy) sale de inmediato. Si se activa Reverb y el servidor no está, el evento es `ShouldBroadcastNow`: esperaría la conexión. Antes de activarlo, poner Reverb en marcha o un `timeout` corto en `config/broadcasting.php › reverb.client_options`.

No hizo falta ningún índice: las consultas de cada acción ya usan los de `IDG_MARBETES (PERS_ID, MARB_ESTADO)`, `(FAMI_ID, MARB_ESTADO)`, `(BODE_ID, MARB_ARCHIVADO, MARB_ESTADO)` y `IDG_MARBETES_PRODUCTOS (MARB_ID, MAPR_ORDEN)`.

**Respuesta inmediata en el celular** (`piso-armador.js`, `piso-offline.js`):

* **Marcar listo, incidencia, partes por capa y deshacer** se pintan al tocar y se envían por la misma cola de «sin señal», en orden y de a uno, con la hora del toque. Si el producto ya estaba así (doble toque), no se envía nada. Si el servidor no acepta un cambio, la pantalla vuelve a su estado y sale el aviso. Con señal lenta (más de 2 s) aparece «Enviando…»; sin señal todo sigue como antes.
* **Pausar y reanudar** cambian la pantalla al tocar y el servidor confirma (y corrige los tiempos). **Tomar y terminar** muestran «Tomando…» / «Terminando…» al instante y un segundo toque no envía nada. Antes de tomar, pausar o terminar se espera a que salgan los productos marcados, para que el servidor los tenga.
* El refresco cada 15 s no pisa lo que se está enviando.

## Voz y avisos del armador

Pedido del usuario (12-dic): «ya no le puedo hablar al sistema para que me ayude a saber cómo voy… en Indega con el celular apagado igual funciona el voice picking; haz lo mismo».

**Qué pasó:** la voz de la app Indega nunca se pasó a OpForce (`piso-armador.js` no tenía nada de voz) y, además, las cabeceras de seguridad bloqueaban el micrófono en todo el sitio (`Permissions-Policy: microphone=()`). Ahora el micrófono se permite solo en la app de piso (`indega/piso/*`, solo este sitio; `app/Http/Middleware/CabecerasSeguridad.php`).

### Cómo era en la app Indega

* **Intérprete** `src/frontend/services/voz-comandos.ts` (lógica pura) y **ejecución** en `app/(dashboard)/armador/page.tsx` (`ejecutarVoz`): cada comando llama a las mismas funciones de los botones.
* **En el navegador** (modo «prueba»): micrófono con un botón, Web Speech API (`es-CO`, 4 alternativas, necesita internet), voz con `speechSynthesis` y el botón del auricular por MediaSession con un audio en silencio. Con la pantalla apagada **no** funcionaba.
* **Con la pantalla apagada:** app Android nativa «Siamo Armador» (Capacitor 8, `android/…/siamo/`): un WebView que abre la misma web más un plugin `SiamoVoz` con:
  * `VozService`: servicio en primer plano tipo micrófono (notificación fija «voz activa» con «Hablar» y «Apagar voz»), `PARTIAL_WAKE_LOCK`;
  * palabra de activación «Hola Siamo» escuchada todo el tiempo **sin internet** con Vosk (`vosk-model-small-es-0.42`, gramática cerrada = `gramaticaVosk()`), y el comando con el reconocedor de Google (o Vosk si no hay internet);
  * botón del auricular por una MediaSession nativa, micrófono Bluetooth (SCO), voz nativa (`TextToSpeech` es-CO, 1,15);
  * mantiene viva la página con la pantalla apagada (`WebView.onResume()` / `resumeTimers()`); pide quitar el ahorro de batería.
* **Avisos:** push por Firebase Cloud Messaging (tokens por celular) para «te movieron de familia», «camión CRÍTICO/URGENTE en tu cola» y «te asignaron un marbete», con canales de alarma en Android y lectura en voz alta; más avisos dentro de la app (te quitaron la familia, agregaron productos).

### Qué hace ahora OpForce (web, sin Firebase)

| Archivo | Qué hace |
|---|---|
| `Frontend/Scripts/voz-comandos.js` | Port fiel de `voz-comandos.ts`: normalización, «Hola Siamo» y sus variantes, números dichos en palabras, motivos de pausa e incidencia, parecido de frases, nombre hablado del producto, cantidades y todas las frases. Pruebas: `Pruebas/js/voz-comandos.test.cjs` (23 pruebas del original, `node --test app/Modulos/Indega/Pruebas/js/voz-comandos.test.cjs`). |
| `Frontend/Scripts/piso-voz.js` | Micrófono (Web Speech API, es-CO), voz en español (speechSynthesis), botón del auricular (MediaSession), pantalla encendida (Screen Wake Lock), avisos con vibración y voz, botón flotante 🎤 y la sección «Avisos y voz» de la pestaña **Yo**. Si corre dentro de la app Android con el plugin `SiamoVoz`, usa lo nativo (mismo contrato que la app Indega). |
| `Frontend/Scripts/piso-armador.js` › «Voz» | Ejecuta cada comando con las mismas funciones de los botones (marcar, parte por capa, incidencia, pausar, reanudar, terminar, tomar), con el plan por capas (`IDG.Capas`) y el orden de la cola (crítico/urgente → T2 → preferencia/código/llegada) que ya existían. |

**Se activa en** Yo › Avisos y voz › «Hablarle al sistema». Opciones: botón del auricular, leer los avisos en voz alta (encendido), pantalla siempre encendida mientras armas (encendido). Se guardan en el celular.

**Qué se le puede decir y qué responde** (con o sin «Hola Siamo» antes):

| Se dice | Hace | Responde |
|---|---|---|
| «cómo voy», «cuánto llevo», «cuánto me falta», «mis puntos» | — | «Llevas 6 marbetes hoy, 410 unidades por hora, y 92 puntos. Vas de 2 en la bodega. En el marbete actual te faltan 3 productos.» |
| «qué sigue», «qué me toca», «qué producto» | — | Con marbete: «Te faltan 3 productos. Coca-Cola sabor original 1,5 litros pet: 6 cajas. Capa 2.» Sin marbete: «Siguiente en tu cola: marbete M PET GRANDE 065, 4 productos. Di tomar siguiente.» |
| «tomar siguiente», «dame otro», «siguiente marbete» | Toma el siguiente de su familia | «Marbete … tomado. 44 unidades, 7 productos. Tiempo esperado: 22 minutos. Primero: …» |
| «listo», «hecho», «ya», «dale» (o «listo 759» con el final del código) | Marca el producto sugerido (o el nombrado); en la vista por capas pone solo la parte de esa capa | «Listo. Quedan 5. Sigue: Brisa 1 litro: 3 cajas. Capa 2.» |
| «faltante», «dañado», «etiqueta», «ubicación», «cantidad» (o «incidencia» y luego el motivo) | Reporta la incidencia del producto | «Incidencia: Faltante (no hay en el rack). Quedan 4. Sigue: …» |
| «pausa baño», «voy a tomar agua», «pausa» (y luego el motivo) | Pausa con ese motivo (respeta el máximo por turno) | «Pausa Hidratación. Tienes 5 minutos. Di reanudar al volver.» |
| «ya volví», «reanudar», «fin de pausa» | Reanuda | «Seguimos. Cronómetro en marcha.» |
| «ya terminé», «todo listo» (si falta uno, lo marca) · «ya terminé, dame otro» · «ya terminé, qué sigue» | Termina el marbete (y toma el siguiente) | «Marbete terminado en 18 minutos. Rendimiento 110 por ciento. Tomando el siguiente.» |
| «repite», «ayuda», «cancelar» | — | Repite lo último · lista de comandos · «Listo, cancelado.» |

Si no entiende: «No te entendí. Repite, por favor.» y vuelve a escuchar; la segunda vez da ejemplos. En la pestaña Yo se ve «Hoy: X de Y entendidos» y lo último que oyó.

**Avisos al armador** (sonido, vibración, tarjeta y, si se activó, en voz alta «Aviso. …»): le asignaron un marbete, lo movieron o le quitaron la familia, bloquearon o desbloquearon su marbete, agregaron productos, y **un camión con marbetes en la cola de su familia pasó a CRÍTICO o URGENTE** (nuevo, igual al push «prioridad» de Indega). Llegan con el refresco del estado (cada 15 s) o al instante si Reverb está activo.

### Pantalla apagada: qué se puede y qué no

* **Funciona con la pantalla encendida** (y ahora la pantalla no se apaga sola mientras hay un marbete en curso, gracias al Wake Lock): micrófono con el botón 🎤 o con el botón del auricular, respuestas habladas y avisos.
* **No funciona con la pantalla apagada ni con el celular bloqueado:** ningún navegador deja usar el micrófono con la pantalla apagada ni mantiene la página despierta. En la app Indega tampoco lo hacía la web: lo hacía la app Android nativa.
* El reconocimiento de Chrome necesita internet (manda el audio a Google). Sin internet, la voz no entiende; marcar con los botones sigue funcionando sin señal.
* **Sin Web Push por ahora:** en Chrome para Android los avisos push pasan siempre por los servidores de Google (FCM), aunque no se use Firebase; además necesitan un service worker, y el navegador no lo registra con el certificado propio de `sslip.io` del equipo local; y no hay librería de Web Push en `vendor` (haría falta `minishlink/web-push`, que no se instaló). Con un certificado válido (AWS) es viable: claves VAPID propias en `.env`, tabla de suscripciones por armador, un service worker solo para `/indega/piso` y el envío desde los mismos puntos donde hoy se arma el aviso.

### Qué haría falta para tenerlo «como en Indega» (pantalla apagada)

Empaquetar la app de piso como app Android (Capacitor, igual que «Siamo Armador»). La parte web y del servidor ya está lista: `piso-voz.js` detecta el plugin `SiamoVoz` y le pasa la gramática (`gramaticaVosk`), recibe `comando` / `parcial` / `estado` y le manda lo que debe decir, igual que `nativo.ts` en Indega.

1. Copiar `android/` y `capacitor.config.ts` del repositorio Indega a un proyecto aparte (`appId` propio, p. ej. `co.com.proservis.opforce.piso`), con `server.url = https://<OpForce>/indega/piso/armador` y `allowNavigation` del dominio. Necesita un **certificado HTTPS válido** (AWS o un dominio con Let's Encrypt), no el autofirmado de `sslip.io`.
2. Quitar Firebase de la app (`SiamoMensajeria`, `google-services.json`). Para los avisos con la pantalla apagada, el mismo `VozService` (que ya corre en primer plano) puede consultar `GET /indega/piso/armador/estado` cada pocos segundos o escuchar Reverb, y avisar con los canales de alarma que ya tiene. Así no se depende de Google.
3. Compilar con Android Studio / GitHub Actions como en Indega (`Documentos/APP-ANDROID.md`), firmar e instalar el APK en los celulares de los armadores; en cada celular permitir micrófono y quitar el ahorro de batería (pasos por marca en ese documento).
4. Verificar en bodega: «Hola Siamo, cómo voy» con la pantalla apagada, botón del auricular Bluetooth y un aviso CRÍTICO.

No se construyó la app nativa: queda como recomendación para confirmar con el usuario.
