# INDEGA · Inventario WMS (fase 1) y cambios traídos de la app Indega

Port a OpForce de lo que se hizo en la app Indega (`Documents/GitHub/Indega`) después de pasarla a OpForce:

| Origen en la app Indega | En OpForce |
|---|---|
| WMS fase 1 sin commit (`Documentos/WMS-FASE1.md`, aprobado el 10 dic 2026) | Pantalla **Inventario** y pestaña **Inventario** del supervisor |
| Commit «incidencias» (7 dic 2026) | Una incidencia ya no completa el producto; motivos de incidencia configurables; estándar de tiempo medido |
| Commit «lito» (23 nov 2026): muelle por andén del Cargue T2 | Operación en vivo › Despacho, en 2D |

Los manuales HTML de la app (admin, armador, supervisor) no se pasaron: OpForce tiene sus guías por pantalla.

## Inventario WMS (fase 1)

Qué producto hay, cuánto y dónde. El armador, el patinador y los indicadores no cambian en esta fase.

**Lo que ya existía se reutiliza**

- **Maestro de productos.** Es el mismo `IDG_MAESTRO_PRODUCTOS` del plan por capas, y se sube en Configuración › Formatos y estiba. El WMS le agrega las columnas EAN, maneja lote, maneja vencimiento y activo. Las conversiones salen de las columnas que ya existían:
  - unidad base = UN;
  - 1 CJ (o PAQ) = «Unidades»;
  - 1 PAL = «Estiba» × «Unidades».
- **Subir el maestro** ahora actualiza fila por SKU, en vez de borrarlo y volverlo a crear:
  - lo que el WMS guarda no se pierde cuando el Excel no trae esas columnas;
  - los SKU que dejan de venir se quitan, salvo los que tienen stock.
- **Familias.** Una ubicación puede apuntar a la familia de trabajo que surte (`FAMI_ID`).
- **Permisos y bodegas.** El acceso por bodega es el de siempre. Ver, trasladar y bloquear: `indega-operar`. Ajustes, carga inicial y maestros: el permiso nuevo `indega-inventario` (owner y admin).
- **No es el módulo «Inventario» de OpForce.** Ese es de dotación y consumibles internos, y no se toca.

**Tablas**

| Tabla | Qué guarda |
|---|---|
| `IDG_UBICACIONES` | Código `AREA-PASILLO-NIVEL-POSICION` (ej. `T1-A-N2-03`), tipo (picking, reserva, piso, recepción, despacho, averías), estado, capacidad, SKU fijo y familia. QR de la etiqueta: `UBI:<código>`. |
| `IDG_STOCK` | Saldo por ubicación + SKU + lote, siempre en unidades, disponible o bloqueado. Un saldo en 0 se borra. |
| `IDG_KARDEX` | Movimientos: carga inicial, ajustes de entrada y salida, traslado, bloqueo y desbloqueo. **Solo se agregan**: el modelo y un trigger de la base impiden editarlos o borrarlos. La clave de cada movimiento es única por bodega (idempotencia). |

**Reglas** (`Servicios/Inventario/ReglasInventario.php`, lógica pura, misma que `inventario-reglas.ts`)

1. El stock solo cambia con un movimiento, en la misma transacción (`InventarioServicio`, con bloqueo de los saldos).
2. Nunca queda stock negativo.
3. El kardex cuadra con el stock. Inventario › Movimiento › «Verificar ahora» lo comprueba.
4. No se mueve stock desde ni hacia una ubicación que no esté activa.
5. El lote y el vencimiento se piden según el producto. El vencimiento se pide al entrar y luego viaja con el saldo.
6. Las cantidades se guardan enteras, en unidades. La pantalla acepta cajas + sueltas.
7. Una ubicación con stock no pasa a inactiva, y un producto con stock no se desactiva.
8. Un traslado solo mueve stock disponible. Lo bloqueado se da de baja con un ajuste de salida.
9. El bloqueo y el desbloqueo aplican al saldo completo (desde = hacia, neto 0).
10. Los ajustes y bloqueos exigen motivo. Los motivos se configuran en la misma pantalla.
11. La misma clave dos veces es el mismo movimiento. El celular reintenta sin señal con la misma clave.

**Pantallas**

- **Panel › Inventario:**
  - Existencias: por producto o por ubicación; busca por SKU, descripción, EAN o código (también `UBI:…`); exporta a CSV para Excel.
  - Kardex: filtros por SKU, ubicación, tipo, fechas y usuario.
  - Movimiento: traslado, bloqueo y desbloqueo; el administrador además hace ajustes, edita los motivos y verifica el kardex.
  - Ubicaciones: alta y edición, importar desde Excel con vista previa e imprimir etiquetas QR.
  - Productos: EAN, lote, vencimiento y activo.
  - Carga inicial: Excel con `SKU, UBICACION, CANTIDAD | CAJAS, [LOTE], [VENCE]`, con vista previa con errores por fila. Se aplica en tandas de 150. La clave es `cargaId:fila`, con `cargaId = ci- + SHA-256 del archivo`, así que subir el mismo archivo dos veces no duplica.
- **Celular del supervisor › Inventario.** Busca, traslada y bloquea. Escanea el QR de la ubicación o el código de barras de la caja con la cámara, en los celulares que tienen `BarcodeDetector` (Chrome Android); un lector tipo teclado también funciona. Los ajustes no se hacen aquí.

**Rutas**

- Consultas: `GET clientes/indega/n/inventario`, `…/existencias`, `…/kardex`, `…/ubicaciones` y `…/productos`.
- Traslado y bloqueo: `POST …/inventario/movimientos`.
- Solo con `indega-inventario`:
  - `GET …/inventario/verificar`;
  - `POST …/inventario/motivos`;
  - `POST|PUT …/inventario/ubicaciones` y `…/ubicaciones/leer|importar`;
  - `PUT …/inventario/productos/{sku}`;
  - `POST …/inventario/carga/leer` y `…/carga`.
- Celular del supervisor: `GET|POST indega/piso/operacion/inventario[/movimientos]`.

**Inventario a partir de SAP** (`Servicios/Inventario/SapInventarioServicio.php`), para no armarlo a mano:

- **Carga SAP de marbetes:** al confirmar, los SKU que no están en el maestro se agregan con su descripción. Las unidades por caja se toman de la descripción («X 24», «(12)», «6PACK»); si no la traen, el producto queda en unidades hasta que se suba el maestro. Cada familia de la bodega tiene su ubicación de picking `FAM-<familia>`, enlazada a ella. Los marbetes además **descuentan** del inventario (ver abajo). Si algo de esto falla, la carga de marbetes no se detiene.
- **Reporte de stock de SAP** (MB52 o similar) en Inventario › Carga inicial. Se reconoce solo cuando trae Material y Libre utilización (o Bloqueado) sin columna UBICACION. Columnas que lee: Material, Texto breve de material, Almacén, Lote, UMB, Libre utilización, Bloqueado, En control calidad y Fecha de caducidad.
  - **Dónde entra:** en la ubicación de la familia del SKU (según la lista de productos de la familia o sus reglas); si no se sabe la familia, en `SAP-<almacén>`.
  - **Bloqueado y en control de calidad:** entra a `SAP-BLOQUEADO` y queda bloqueado (un movimiento de bloqueo por saldo).
  - **Cantidades:** en CJ o PAQ se multiplican por las unidades por caja; en UN, tal cual. Sin columna UMB, se toman en cajas si el producto tiene unidades por caja.
  - **Productos que falten:** se crean. Si la fila trae lote o caducidad, el producto nuevo queda manejando lote o vencimiento.
  - Las filas de totales del reporte se ignoran, y volver a subir el mismo archivo no duplica.

**Marbetes y devoluciones en el inventario** (`Servicios/Inventario/MarbetesInventarioServicio.php`):

- **Cada marbete descuenta lo que va a salir** de la ubicación de su familia (`FAM-<familia>`), con el movimiento `salida_marbete`. Mientras no haya stock cargado el saldo queda **negativo**: es lo comprometido que falta poner. En Existencias se ve en naranja con el chip «por reponer», y el indicador «Comprometido sin stock» suma esas unidades. Cuando entra el inventario (carga inicial, reporte de SAP, ajuste o devolución apta) el negativo se compensa solo.
- **El descuento sigue al marbete** (también cuando el administrador cambia el estado a mano en Marbetes: pendiente, completado o cancelado, uno o varios a la vez): al complementarlo o cambiar cantidades se ajusta; si se cancela, vuelve todo (`reverso_marbete`); al terminarlo queda descontado lo que de verdad se armó (un producto que no se armó vuelve).
- **Unidades:** cajas × unidades por caja del maestro, más las sueltas del PDF («(+4 und)»). Un SKU sin unidades por caja queda pendiente; al subir el maestro se recalculan solos los marbetes vivos y de los últimos 14 días. También hay un botón «Recalcular descuentos de marbetes» en Inventario › Movimiento (administrador).
- **Devoluciones:** al registrarlas entran a la ubicación `DEVOLUCION` (movimiento `devolucion`). Al clasificarlas, lo **apto** se traslada a la ubicación de su familia y queda disponible para volver a salir; lo dañado, vencido o para destrucción va a `AVERIAS`. Reclasificar mueve de nuevo.
- Un traslado, bloqueo o ajuste de salida normal no puede salir de un saldo negativo: solo los marbetes lo dejan bajo cero. Todo queda en el kardex y repetir una sincronización no duplica nada (la cuenta se hace contra lo ya descontado de cada marbete).

**Reabastecimiento** (`Servicios/Inventario/ReabastecimientoServicio.php`, reglas puras en `ReglasReabasto.php`; tablas `IDG_REABASTO_PUNTOS` y `IDG_REABASTO_TAREAS`):

- **Mínimo y máximo por posición:** en Inventario › Reabastecimiento se define, para una ubicación de tipo `picking` y un SKU, el mínimo y el máximo (en cajas o unidades). «Sugerir con la rotación» calcula cuánto sale por día de cada posición (marbetes de los últimos 14 días, en días con operación) y propone mínimo = 0,5 días y máximo = 1,5 días (configurable por bodega), en cajas completas; se marcan y se guardan varios a la vez.
- **Tareas:** cuando el saldo de la posición más lo que ya va en camino queda en el mínimo o por debajo, se crea la tarea de bajar hasta el máximo, en cajas completas. Sale de las ubicaciones `reserva` o `piso` con disponible, primero lo que vence antes (FEFO) y luego el saldo más pequeño; si no alcanza, la posición queda en «Bajo el mínimo y sin stock en la reserva». Es urgente si la posición está en cero o en negativo (los marbetes ya la comprometieron). Se revisa sola al abrir la pantalla (como mucho cada 30 s) o con «Revisar ahora»; no duplica tareas.
- **Cumplir:** en el panel («Registrar») o en el celular (supervisor: arriba de Inventario; patinador: pestaña «Reabastecer»). En el celular se escanea el QR del origen y del destino: si no coincide con la tarea, no deja cerrarla. Se registra lo que de verdad se bajó (puede ser menos: lo que sigue faltando crea otra tarea). Cada tarea es un `traslado` en el kardex con documento `REAB-<id>` y clave `reab:<id>`: repetir no mueve dos veces.
- **Cancelar** pide motivo; ese origen no se vuelve a sugerir para la misma posición durante 12 horas.
- Hoy (diciembre de 2026) la bodega solo tiene posiciones de picking (`FAM-…`) y no tiene stock en reserva: las tareas aparecen cuando se cargue el stock de la reserva (Carga inicial o reporte MB52) y se definan los mínimos y máximos.

**Conteos cíclicos** (`Servicios/Inventario/ConteoServicio.php`, reglas puras en `ReglasConteo.php`; tabla `IDG_CONTEOS`):

- **Qué se cuenta cada día:** una línea es una ubicación + un SKU (+ lote). Con el plan diario activo (Inventario › Conteos › Plan de conteo; empieza **apagado**), cada día se eligen hasta N líneas (20 por omisión): primero las de **saldo imposible** (lo que debería haber en el estante da negativo), luego las que **nunca se han contado** (A antes que B y C) y luego las que **ya les toca** según su clase. Clase ABC por rotación de los últimos 30 días (A = el 80 % de lo que sale, B = el siguiente 15 %, C = el resto); A cada 7 días, B cada 15 y C cada 30 (configurable). Se arma solo al abrir la pantalla o el celular, sin duplicar. También se puede **pedir un conteo** a mano (una ubicación entera, un SKU en todas sus ubicaciones o un SKU en una ubicación) y registrar **un producto encontrado** que no estaba en la lista.
- **Contar (a ciegas):** en el panel o en el celular (contador de inventario: pestaña «Contar»; supervisor: Inventario), agrupado por ubicación. No se muestra lo que dice el sistema. En el celular se puede escanear la ubicación: si no es la del conteo, no lo deja guardar. Se escribe en cajas completas + unidades sueltas (0 si no hay). Tocar dos veces el botón no cuenta como segundo conteo.
- **Lo esperado** = saldo del sistema + lo que los marbetes vivos (pendientes o en curso, sin lo ya listo) tienen comprometido en esa ubicación: esa mercancía todavía está físicamente en el estante. Si el conteo coincide, la línea se cierra (**cuadró**). Si no, se pide un **segundo conteo** (mejor otra persona); si sigue sin cuadrar, queda **por aprobar**.
- **Aprobar** (administrador de inventario, una a una o varias marcadas) registra un `ajuste_entrada` o `ajuste_salida` por la diferencia, con motivo «Conteo físico», documento `CONT-<id>` y clave `conteo:<id>` (aprobar dos veces no ajusta dos veces). En una posición con marbetes, el ajuste de salida puede dejar el saldo negativo, pero solo hasta lo comprometido. **Rechazar** pide el motivo y puede pedir que se cuente de nuevo.
- La pantalla muestra lo que falta por contar, lo que está por aprobar, la exactitud de los últimos 30 días (líneas contadas sin diferencia), los ajustes en unidades y las líneas al día.

**Tareas de reubicar** (`Servicios/Inventario/TareasPisoServicio.php`; tabla `IDG_TAREAS_PISO`): lo que un cargo deja para que otro lo haga.

- **El contador reporta producto fuera de su lugar** (celular: «+ Producto fuera de su lugar» o pestaña «Reubicar»; panel: Inventario › Conteos › Reubicar): ubicación donde está, SKU, cantidad y, si lo sabe, a dónde va. Sin destino va a la posición fija del SKU o, si no tiene, a la ubicación de picking donde más saldo tiene. No se repite una tarea pendiente del mismo SKU y origen.
- **El patinador o el montacarguista la cumple** (celular: «Mover»): escanea el origen y el destino (si no coinciden, no la deja cerrar), dice cuánto llevó (vacío = todo) y la cierra. Se registra un **traslado** en el kardex por lo que el sistema tenía en el origen (documento `TAPI-<id>`, clave `tarea:<id>`; cerrar dos veces no mueve dos veces) y se abre un **conteo del destino** (origen «reubicado») para que el contador confirme. Si no se puede, la cancela con un motivo.
- **Devoluciones:** al clasificar una devolución (apta, dañada, vencida, destrucción) se crea la tarea de llevarla de `DEVOLUCION` a su sitio (familia, `AVERIAS`…). Esa no mueve el kardex (ya se movió al clasificar): es solo el movimiento físico. Si se reclasifica, la tarea cambia de destino.
- El panel muestra las pendientes (con opción de cerrarlas o cancelarlas) y las de los últimos 7 días.

**Ubicar lo recibido — ubicación sugerida, *putaway*** (`Servicios/Inventario/UbicacionSugeridaServicio.php`, reglas puras en `ReglasUbicar.php`; usa `IDG_TAREAS_PISO` con tipo `ubicar` y origen `recepcion`):

- **De dónde:** lo que está disponible en una ubicación de llegada: las de tipo `recepcion` y las comodín de la carga de SAP (`SAP-<almacén>`; `SAP-BLOQUEADO` no). Lo que ya tiene una tarea pendiente se descuenta. Si la bodega no tiene ubicación de recepción, la pantalla lo avisa.
- **A dónde (reglas):** solo ubicaciones activas de tipo `reserva`, `piso` o `picking`. En orden: 1) su **lugar fijo** (SKU fijo); 2) **juntar** con el mismo producto donde todavía hay espacio; 3) una ubicación de **su familia** o, si no, del mismo pasillo que las de su familia; 4) una **reserva vacía**. Dentro de cada grupo manda la **rotación** (clase ABC de los últimos 30 días, la misma de los conteos): lo que más sale (A) abajo, lo que menos sale (C) arriba. Al picking solo va lo que ya es de esa posición; en un rack no se mezclan productos (en el piso sí); nunca va al lugar fijo de otro SKU.
- **Tamaño y espacio libre:** la capacidad de la ubicación está en pallets. Un pallet del producto = estiba × unidades por caja del maestro (sin estiba, cada línea cuenta como un pallet). Libre = capacidad − pallets que ya tiene − pallets de las tareas pendientes que van hacia ella. Solo se sugiere donde cabe; las ubicaciones sin capacidad se sugieren al final, con el aviso «sin capacidad». Entre las que caben, primero la de espacio más justo.
- **Panel › Inventario › Ubicar lo recibido:** por cada línea, la sugerida y hasta 3 opciones con el porqué y el espacio libre. «Crear tarea» deja elegir otra opción, escribir otra ubicación o mandar solo una parte; «Crear todas las tareas» crea una por línea a su primera opción (lo que una aparta ya no está libre para la siguiente). Las líneas sin lugar se cuentan aparte.
- **El montacarguista o el patinador la cumple** en el celular («Mover», tarjeta «Ubicar», chip RECIBIDO), igual que una de reubicar: escanea el origen y el destino, dice cuánto llevó y la cierra. Se registra un `traslado` con motivo «Ubicar lo recibido», documento `TAPI-<id>` y clave `tarea:<id>` (repetir no mueve dos veces). No abre conteo del destino. Si se cancela, la línea vuelve a «Por ubicar».
- **Para que sirva:** crear al menos una ubicación de tipo `recepcion` y las de reserva con su **capacidad en pallets**, y subir el maestro con la **estiba**. Hoy (diciembre de 2026) la bodega solo tiene posiciones de picking `FAM-…`, así que la pantalla queda vacía hasta que se creen.

**Fuera de esta fase** (igual que en la especificación): reservas por ubicación exacta, recepción contra orden de compra y alertas de vencimiento, y envío de movimientos a SAP.

## Escaneo del producto en el picking

El armador confirma con el código de barras de la caja que tomó el producto correcto (función #1 del WMS).

- **Modo por bodega** (Configuración › General › «Escaneo del producto al armar», `BODE_CONFIG.escaneoPicking`):
  - `no` (el de siempre): se marca con ○ y no aparece nada nuevo.
  - `opcional`: aparece **📷 Escanear caja**; escanear deja el producto listo, y ○ sigue sirviendo.
  - `obligatorio`: un producto con EAN en el maestro no se marca sin escanearlo, ni con ○, ni con ½, ni por voz.
    La fila dice «▣ ESCANEAR» y el celular responde «Escanea el producto primero». Los productos sin EAN siguen con ○.
- **Qué código sirve** (`ReglasEscaneo` en PHP y `escaneo-picking.js` en el celular, con las mismas reglas):
  - el SKU;
  - un EAN del maestro (`IDG_MAESTRO_PRODUCTOS.MAPM_EAN`), sin importar los ceros a la izquierda;
  - el DUN-14 de la caja, que es el EAN con un dígito de empaque adelante y otro dígito de control.
- **Cómo se lee:** con la cámara del celular (BarcodeDetector) o con un lector tipo pistola o anillo, que escribe el código
  rápido y termina en Enter. El código se busca entre los productos del marbete en curso; primero entre los pendientes.
- **Si no es el producto:** no se marca nada. El celular pita, vibra y dice «Ese producto no es de tu marbete». En el
  servidor se suma a `MAPR_ESCANEOSMAL` y queda en la bitácora (`membrete_escaneo_mal`) con lo que era: otra referencia,
  una ubicación (`UBI:`) o un código que no está en el maestro.
- **Si es el producto:** se guarda el código y la hora del primer escaneo (`MAPR_ESCANEADO`, `MAPR_ESCANEADOAT`). Un producto
  sin partes ni capas queda listo; si va por partes o por capas, se ponen las cantidades después.
- **Sin señal:** el escaneo correcto entra a la misma cola que el resto de los cambios del armador. El error de escaneo solo
  se cuenta en el servidor cuando hay señal; el aviso en el celular sale siempre.
- **Quién lo exige:** solo la app del armador (`POST indega/piso/armador/productos/{producto}/escanear` y la revisión en
  `marcar` y `parte`). El supervisor y el panel pueden marcar sin escanear.
- **Hoy:** ningún SKU del maestro tiene EAN. Hasta cargarlos, el modo `obligatorio` no exige nada.
- **Migración:** `2026_12_12_000023_add_escaneo_idg_marbetes_productos`.

## Incidencias que no completan el producto

- **Reportar una incidencia (!)** deja el producto `incident` **sin completar**, con la hora del reporte en `MAPR_INCIDENCIAAT`. El armador lo completa (○) cuando lo tenga, y la incidencia se conserva para el supervisor.
- **Deshacer:**
  - un producto completado con incidencia vuelve a «sin completar»;
  - uno reportado y sin completar vuelve a pendiente limpio. El armador también puede tocar el aviso rojo para quitar el reporte.
- **Terminar el marbete:** cada producto debe estar listo. Uno con incidencia sin completar solo deja terminar cuando el supervisor ya la respondió.
- **Datos anteriores:** las incidencias viejas traían hora de completado y siguen contando como listas. La migración copia esa hora como hora de reporte.
- **Motivos de incidencia:** Configuración › Motivos de incidencia (`BODE_CONFIG.incidenciaMotivos`). Sin motivos guardados, el armador ve los sugeridos.
- **Analítica:**
  - las unidades y los productos listos ya no cuentan las incidencias sin completar;
  - las incidencias entran con su hora de reporte;
  - se recuperan de la bitácora las que el producto ya no tiene: antes, desmarcar una incidencia la borraba. En el reporte aparecen como «Desmarcada (bitácora)» y no cuentan como abiertas.

## Estándar de tiempo medido

En Configuración › Ritmo por familia se muestra, para cada familia, la **mediana** de und/h de los marbetes terminados. Para calcularla se descartan los muy cortos y los atípicos (Tukey), y el periodo y los minutos mínimos se pueden elegir. La pantalla también:

- avisa cuando el ritmo configurado está más de 1,6 veces por encima o por debajo de lo medido;
- permite «Usar» lo medido, o «Usar lo medido en todas» (solo en familias con 10 o más marbetes válidos);
- guarda todo junto.

La analítica agrega el hallazgo «El ritmo esperado parece mal configurado» cuando el rendimiento pasa de 200 % o baja de 40 % con 5 o más marbetes.

## Muelle por andén (Cargue T2)

Si hay tablero de Cargue T2 del día, Operación en vivo › Despacho muestra arriba una columna por andén:

- **en el muelle:** la primera ruta sin salida, y «cargando» si ya tiene ingreso, con sus pallets listos sobre el total;
- **en cola:** las rutas siguientes del andén;
- las despachadas solo se cuentan;
- **«Sin T2»:** los marbetes cuya ruta no está en el tablero.

La lógica es `Servicios/Despacho/MuelleT2Servicio.php` (port de `muelle-t2.ts`). La escena 3D del patio no se pasó.
