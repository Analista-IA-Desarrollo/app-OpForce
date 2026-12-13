# Manual · INDEGA · FEMSA (WMS de la bodega)

> **Proceso:** Clientes › INDEGA · FEMSA · **Para:** coordinadores, supervisores, personal de piso, inventario y facturación.
> **Código:** `app/Modulos/Indega`. Funcionamiento técnico: [WMS de punta a punta](../modulos/wms-indega.md) ·
> [Inventario](../modulos/indega-inventario.md) · [Día completo](../modulos/indega-dia-completo.md) ·
> [Tablero de decisiones](../modulos/indega-decisiones.md) · [Mapa con Transporte, Cargues y Logística](../modulos/mapa-indega-operacion.md).
> Índice de manuales: [README](README.md) · Mapa general: [Cómo se conecta todo](como-se-conecta-todo.md).

## Para qué sirve

Indega es el sistema de la bodega (WMS) de la operación de Coca-Cola FEMSA. Controla todo lo que pasa en la bodega,
desde que llegan los pedidos de SAP hasta que el camión sale y regresa.

| | |
|---|---|
| **Armar** | Los pedidos llegan de SAP como **marbetes**; cada armador arma el suyo en el celular, por capas y con escaneo. |
| **Guardar** | Qué producto hay, cuánto y **en qué ubicación**, con lote y vencimiento. Cada movimiento queda en el kardex. |
| **Despachar** | Citas de muelle, patio, puerta, auditoría, manifiesto, firma y salida del camión. |
| **Decidir** | Indicadores contra metas de mercado, qué decidir en cada reunión y la bitácora de lo decidido. |

## Quién hace qué

| Quién | Dónde trabaja | Qué hace |
|---|---|---|
| **Coordinador / administrador de la bodega** | Panel | Carga SAP, inicia la jornada, asigna familias, revisa en vivo, configura la bodega |
| **Supervisor** | Celular (todas las pantallas) y panel | Asigna, resuelve incidencias, despacha, inventario y conteos. Puede hacer lo de cualquier cargo |
| **Armador** | Celular › Armador | Arma los pedidos por marbete (picking) |
| **Patinador** | Celular › Recoger · Cargue · Reabastecer · Mover | Recoge pallets, carga camiones, reabastece y reubica |
| **Montacarguista** | Celular › Mover · Cargue | Baja de la reserva, ubica lo recibido y reubica |
| **Contador de inventario** | Celular › Contar · Reubicar · Existencias | Conteos cíclicos y reporta producto fuera de su lugar |
| **Auditor de cargue** | Celular › Despacho · Cargue | Patio, puertas, auditoría de pallets, manifiesto, firma y salida |
| **Auxiliar de retornos** | Celular › Retornos | Regreso de ruta, devoluciones y envases |
| **Inventario (administrador)** | Panel › Inventario | Ubicaciones, productos, carga inicial, ajustes, mínimos y máximos, aprobar conteos |
| **Facturación** | Panel › Tarifas de bodega y Administrativa › Facturación | Define las tarifas de bodega y cobra los servicios en la prefactura de OpForce (sección 11) |

## Dónde está

- **Panel:** menú **Clientes › INDEGA · FEMSA**. Opciones: Portal INDEGA, Operación en vivo, Carga SAP, Marbetes,
  Usuarios, Familias, QR de familias, Planeación de capacidad, Muelles y patio, Despacho, Bloqueos, Devoluciones y
  envases, Equipos, Inventario, Tarifas de bodega, Indega hacia un WMS, Indicadores, Tablero de decisiones, Analítica, Desempeño,
  Historial, Reportes y Configuración.
- **App de piso (celular):** dirección `/indega/piso`. Se entra con la **cédula**; cada persona ve solo las pantallas de
  su cargo. El cargo se cambia en el panel › Usuarios › editar la persona › Cargo.
- **Portería:** la cámara de placas envía sola las lecturas; no tiene pantalla propia (se ve en Muelles y patio › Portería).

Si trabaja con varias bodegas, arriba del panel se elige la bodega. Solo ve las bodegas que tiene asignadas
(Configuración › Acceso a la bodega).

## El día en una mirada

```mermaid
flowchart LR
  A[Carga SAP<br/>marbetes] --> B[Inicio de jornada<br/>y familias]
  B --> C[Armado<br/>picking con escaneo]
  C --> D[Auditoría<br/>de pallets]
  D --> E[Manifiesto<br/>orden de cargue]
  F[Cita y patio] --> G[A puerta]
  G --> E
  E --> H[Firma y salida]
  H --> I[Regreso:<br/>devoluciones y envases]
  I --> J[Prefactura en<br/>Facturación]
  K[Recepción] --> L[Ubicar lo recibido<br/>putaway]
  L --> M[(Inventario por ubicación)]
  M --> N[Reabasto<br/>reserva → picking]
  N --> C
  M --> O[Conteos cíclicos]
```

En paralelo, el **Control de rutas (Cargue T2)** de Transporte terrestre dice en qué orden salen las rutas y por qué
andén. Indega lo usa para ordenar la cola de armado y le avisa solo cuándo entra y sale cada camión (ver
[Cómo se conecta](#cómo-se-conecta-con-los-demás-módulos) y el [manual de Transporte terrestre](transporte-terrestre.md)).

---

## 1. Antes de empezar: poner la bodega en marcha

Se hace una vez por bodega (o cuando cambia algo). Lo hace el administrador.

1. **Bodega y accesos.** Configuración › Acceso a la bodega: asigne la bodega a cada usuario del panel.
2. **Familias.** Familias: cree las familias de trabajo (grupos de productos que arma una misma persona) e imprima sus
   códigos en **QR de familias**.
3. **Personal de piso.** Usuarios: registre a cada persona con su cédula y su **cargo**. Al guardarla, OpForce la liga
   (o la crea) en Gestión Humana › Personal.
4. **Maestro de productos.** Configuración › Formatos y estiba: suba el Excel con SKU, descripción, unidades por caja y
   estiba (cajas por pallet). En Inventario › Productos complete el **EAN**, si maneja **lote** y si maneja
   **vencimiento**.
5. **Ubicaciones.** Inventario › Ubicaciones: importe el Excel de ubicaciones (código `ÁREA-PASILLO-NIVEL-POSICIÓN`,
   p. ej. `T1-A-N2-03`), con su **tipo** (picking, reserva, piso, recepción, despacho, averías) y su **capacidad en
   pallets**. Imprima las etiquetas QR y péguelas.
6. **Stock inicial.** Inventario › Carga inicial: suba su Excel (`SKU, UBICACION, CANTIDAD o CAJAS, LOTE, VENCE`) o el
   reporte **MB52** de SAP. Revise la vista previa (errores por fila) y confirme. Subir dos veces el mismo archivo no
   duplica.
7. **Mínimos y máximos.** Inventario › Reabastecimiento › «Sugerir con la rotación», revise y guarde.
8. **Plan de conteo.** Inventario › Conteos › Plan de conteo: actívelo (empieza apagado) y defina cuántas líneas por día.
9. **Despacho y retornos.** Configuración › Despacho y retornos: parámetros, envases, kits y la clave de la cámara de
   portería.
10. **Escaneo en el picking.** Configuración › General › «Escaneo del producto al armar»: *no*, *opcional* u
    *obligatorio*.
11. **Andenes.** En Transporte terrestre › Control de rutas, arme la base del Cargue T2: **sus andenes son las puertas de
    la bodega**.
12. **Equipos.** En **Equipos › Agregar equipo a la bodega**, escriba la placa o el número interno. Si el equipo ya
    está en Mantenimiento, se trae; si no, elija el tipo (montacargas, patinador o batería) y queda **registrado en
    Mantenimiento** con su plan. Indega no tiene equipos propios: son los mismos de Mantenimiento › Equipos.
13. **Tarifas.** En **Tarifas de bodega**, el valor de cada servicio por cliente y su vigencia (sección 11).

> **Ojo:** sin ubicaciones de tipo recepción y de reserva con capacidad, la pantalla «Ubicar lo recibido» queda vacía; y
> sin EAN en el maestro, el escaneo obligatorio no exige nada.

---

## 2. Recepción: lo que entra a la bodega

Hoy la mercancía entra al inventario de tres formas:

| Cómo entra | Dónde | Qué queda |
|---|---|---|
| **Carga inicial o reporte MB52 de SAP** | Panel › Inventario › Carga inicial | El stock en su ubicación (o en `SAP-<almacén>` si no se sabe la familia). Lo bloqueado o en control de calidad entra a `SAP-BLOQUEADO`, bloqueado |
| **Ajuste de entrada** | Panel › Inventario › Movimiento (permiso de inventario) | Una entrada con motivo |
| **Devolución apta** | Celular › Retornos o panel › Devoluciones y envases | Vuelve a la ubicación de su familia |

Paso a paso con el reporte de SAP:

1. Descargue de SAP el reporte de stock (MB52) en Excel.
2. Panel › Inventario › **Carga inicial** › elija el archivo. OpForce reconoce solo el formato de SAP.
3. Revise la **vista previa**: filas que entran, productos nuevos que se crearán y errores por fila.
4. Toque **Confirmar**. Se aplica por tandas; puede seguir trabajando.
5. Lo que quedó en una ubicación de llegada (recepción o `SAP-…`) pasa a **Ubicar lo recibido** (sección 3).

> La **recepción contra orden de compra** (recibir lo que SAP dice que llega, con escaneo y diferencias) todavía no
> existe: es la función #3 pendiente del WMS.

---

## 3. Ubicar lo recibido (putaway)

OpForce sugiere a dónde llevar lo que está en recepción y crea la tarea para el montacarguista.

**En el panel (coordinador o inventario):**

1. Panel › Inventario › **Ubicar lo recibido**. Cada línea es un producto (y lote) que está en una ubicación de llegada.
2. Mire la **ubicación sugerida** y hasta 3 opciones más, con el porqué y el espacio libre. El orden de preferencia es:
   1. su **lugar fijo**;
   2. **juntar** con el mismo producto donde quepa;
   3. una ubicación de **su familia** (o de su pasillo);
   4. una **reserva vacía**.

   Lo que más rota (clase A) va abajo y lo que menos rota (C) arriba. Solo se sugiere donde cabe.
3. **Crear tarea** (puede elegir otra opción, escribir otra ubicación o mandar solo una parte), o **Crear todas las
   tareas** para mandar cada línea a su primera opción.

**En el celular (montacarguista o patinador):**

1. Pestaña **Mover** › tarjeta **Ubicar** (chip RECIBIDO).
2. Escanee el **QR del origen**. Si no es el de la tarea, no deja seguir.
3. Lleve el pallet y escanee el **QR del destino**.
4. Escriba cuánto llevó (vacío = todo) y **cierre** la tarea. El kardex registra el traslado «Ubicar lo recibido».

> Si cancela la tarea (con motivo), la línea vuelve a «Por ubicar». El tiempo entre crear y cumplir la tarea es el
> indicador **Dock to stock** del tablero de decisiones.

---

## 4. Carga SAP y jornada

**Cargar los pedidos del turno (coordinador):**

1. Panel › **Carga SAP** › suba el PDF de SAP (`ZGLF_MARBETES_MX`), el PDF MBT o el Excel.
2. Arriba verá el **estado del turno**: marbetes pendientes por familia, unidades, rutas, el cuadre con el Cargue T2 y el
   siguiente paso sugerido.
3. Revise la **vista previa** por familia y por camión, y los avisos agrupados: hojas que no se leyeron, archivo o
   marbetes ya cargados, familias nuevas, productos sin maestro.
4. Toque **Confirmar**. Se crean los marbetes; los SKU nuevos entran al maestro y **cada marbete descuenta del
   inventario** lo que va a salir de la ubicación de su familia (`FAM-<familia>`).

**Iniciar la jornada:**

1. Panel › **Planeación de capacidad**: con los marbetes pendientes, OpForce calcula cuánta gente hace falta.
2. En la pestaña **Hoy: gente y ruta**, OpForce sugiere a qué familia va cada armador según lo que rinde en cada una y
   le marca su ruta (qué marbetes arma y a qué hora). Pulse **Aplicar asignación** y a cada uno le llega el aviso.
   Quien está armando termina su marbete y sigue en la familia nueva.
3. **Inicie la jornada**. El plan queda guardado para comparar lo planeado con lo real.

En la misma pantalla:

- **Zonas**: cuánta gente pide cada familia por día y por hora. Si el ritmo configurado está lejos del medido, use
  **Usar el ritmo medido**.
- **Armadores**: cómo rinde cada persona y en qué familia rinde mejor.
- **Comparar fechas**: un periodo contra otro (por ejemplo, esta semana contra la anterior), para ver si los cambios
  mejoraron.

> Si el saldo de una familia queda en negativo (naranja, «por reponer»), es lo comprometido por los marbetes que aún no
> tiene stock cargado. Se compensa solo cuando entra el inventario.

---

## 5. Picking: el armador arma con escaneo

**La cola.** Cada familia tiene su cola de marbetes en este orden:

1. camión **CRÍTICO** o **URGENTE** (se marca en el panel);
2. **orden de salida del Cargue T2** (las rutas que salen antes se arman primero);
3. preferencia, código y hora de llegada.

**En el celular del armador:**

1. Entre con su cédula. Toque **Tomar marbete** (o pídalo por voz: «ya terminé, dame otro»).
2. Siga el **plan por capas**: el dibujo de la estiba en 3D le dice qué va abajo y qué va arriba.
3. Por cada producto:
   - si la bodega **no escanea**: marque ○ cuando lo tenga;
   - si el escaneo es **opcional**: toque **📷 Escanear caja** o marque ○;
   - si es **obligatorio**: la fila dice «▣ ESCANEAR». Escanee la caja con la cámara o con el lector. Sirve el SKU, el
     EAN o el DUN-14 de la caja.
4. Si escanea algo que no es de su marbete, el celular pita, vibra y dice «Ese producto no es de tu marbete»: el
   producto no queda marcado y el error se cuenta.
5. Si falta producto o está dañado, toque **Incidencia** y elija el motivo. El supervisor la resuelve.
6. Para pausar (baño, almuerzo), toque **Pausa** o dígalo por voz.
7. Al terminar, toque **Listo**. Si la bodega audita, el marbete puede salir elegido para **auditoría** (sección 9).

**Voz:** con la pantalla encendida, el armador puede decir «cómo voy», «qué sigue», «listo», «pausa baño» o «ya terminé,
dame otro», y el celular le responde hablando.

**Sin señal:** el armador sigue trabajando; los cambios se envían solos cuando vuelve la señal.

**En el panel (coordinador / supervisor):** **Marbetes** muestra todos los marbetes, su estado y su armador. Desde ahí se
cambia el estado rápido (uno o varios) y se asigna el armador. **Operación en vivo** muestra la bodega en Ciudad 3D,
plano 2D o lista, con cada persona, su cargo y su última acción.

> **Ojo:** el escaneo solo exige algo en los productos que tienen EAN en el maestro. Mientras no se carguen los EAN, el
> modo obligatorio se comporta como «no».

---

## 6. Reabastecimiento: de la reserva al picking

Mantiene llenas las posiciones de picking para que el armador no se quede sin producto.

1. **Mínimo y máximo** (una vez): Panel › Inventario › Reabastecimiento. Por cada posición de picking y SKU, defina el
   mínimo y el máximo, o use «Sugerir con la rotación» (medio día y día y medio de lo que sale, en cajas completas).
2. **Las tareas se crean solas** cuando la posición, más lo que ya va en camino, queda en el mínimo o por debajo. Salen
   de la reserva o del piso, **primero lo que vence antes (FEFO)**. Son **urgentes** si la posición está en cero o en
   negativo. Se revisan al abrir la pantalla o con «Revisar ahora».
3. **Cumplir en el celular** (patinador: pestaña **Reabastecer**; supervisor: arriba de Inventario):
   1. escanee el QR del origen;
   2. baje el producto;
   3. escanee el QR del destino;
   4. escriba lo que de verdad bajó y cierre. Si bajó menos, lo que falta crea otra tarea.
4. **Cumplir en el panel:** botón **Registrar** en la tarea.
5. **Cancelar** pide motivo; ese origen no se vuelve a sugerir para esa posición en 12 horas.

> Si la posición queda en «Bajo el mínimo y sin stock en la reserva», hay que cargar stock en la reserva.

---

## 7. Conteos cíclicos

Cuenta un poco cada día, en lugar de cerrar la bodega para un inventario general.

1. **Plan diario** (Inventario › Conteos › Plan de conteo, activado): cada día se eligen hasta N líneas (ubicación +
   SKU + lote). Primero las de **saldo imposible**, luego las **nunca contadas** y luego las que **les toca** por su
   clase ABC (A cada 7 días, B cada 15, C cada 30).
2. **Pedir un conteo a mano:** una ubicación entera, un SKU en todas sus ubicaciones o un SKU en una ubicación.
3. **Contar (a ciegas)** en el celular del contador (pestaña **Contar**) o en el panel:
   1. vaya a la ubicación y escanee su QR (si no es la del conteo, no deja guardar);
   2. cuente y escriba **cajas completas + unidades sueltas** (0 si no hay). No se muestra lo que dice el sistema;
   3. si encuentra un producto que no estaba en la lista, use **Producto encontrado**.
4. **Resultado:**
   - si coincide con lo esperado, la línea se cierra (**cuadró**). Lo esperado es el saldo más lo que los marbetes
     vivos tienen comprometido en el estante;
   - si no coincide, se pide un **segundo conteo** (mejor otra persona);
   - si sigue sin coincidir, queda **por aprobar**.
5. **Aprobar** (administrador de inventario, una a una o varias): registra el ajuste «Conteo físico» en el kardex.
   **Rechazar** pide motivo y puede pedir contar de nuevo.

**Producto fuera de su lugar:** el contador toca **+ Producto fuera de su lugar** (o la pestaña **Reubicar**): dónde
está, qué SKU, cuánto y a dónde va. El patinador o el montacarguista lo ve en **Mover**, lo lleva escaneando origen y
destino, y se abre un conteo del destino para que el contador lo confirme.

---

## 8. Inventario: consultar y mover

Panel › **Inventario**:

| Pestaña | Para qué |
|---|---|
| **Existencias** | Por producto o por ubicación. Busca por SKU, descripción, EAN o código (también `UBI:…`). Exporta a CSV |
| **Kardex** | Todos los movimientos, con filtros por SKU, ubicación, tipo, fechas y usuario. No se pueden borrar ni editar |
| **Movimiento** | Traslado, bloqueo y desbloqueo. Con permiso de inventario: ajustes, motivos y **Verificar ahora** (que el kardex cuadre con el stock) |
| **Ubicaciones** | Alta, edición, importar Excel e imprimir QR |
| **Productos** | EAN, lote, vencimiento y activo |
| **Carga inicial** | Excel propio o MB52 |
| **Reabastecimiento**, **Conteos**, **Ubicar lo recibido** | Secciones 3, 6 y 7 |

En el celular, el supervisor busca, traslada y bloquea escaneando el QR de la ubicación o el código de la caja.

**Reglas que siempre se cumplen:** el stock solo cambia con un movimiento; nunca queda negativo (salvo lo comprometido por
marbetes en `FAM-…`); ajustes y bloqueos piden motivo; no se mueve desde ni hacia una ubicación inactiva; un traslado
solo mueve lo disponible.

---

## 9. Despacho: muelle, patio, auditoría y manifiesto

**Citas y patio (coordinador o auditor de cargue):**

1. Panel › **Muelles y patio** › **Agenda**: cree la cita del camión con su puerta y hora. Las **puertas son los andenes
   del Cargue T2**. La placa, la ruta, el transportador y el conductor se llenan solos con los datos de los marbetes.
2. **Llegada:** la cámara de portería la registra sola al leer la placa (pestaña **Portería**), o se marca a mano.
3. **Patio:** el camión entra a la fila. Los CRÍTICOS y URGENTES van primero.
4. **A puerta:** toque **A puerta** en el panel o en el celular. Esto **marca el ingreso de la ruta en el Control de
   rutas de Transporte**.

**Auditoría de pallets (auditor):**

1. Al terminar cada marbete, OpForce decide si se audita (muestra por armador y por riesgo).
2. En el celular › Despacho › **Auditoría**, revise el pallet y registre si está bien o los errores.
3. Un pallet con error sin corregir **no deja cerrar el manifiesto**.

**Manifiesto y cargue (auditor y patinador):**

1. Panel › **Despacho** › Manifiestos: el manifiesto trae el **orden de cargue** por bahías (1 a 5 desde la cabina) y
   lados (A y C), abajo antes que arriba, y el camión en 3D. Se imprime la remisión en PDF.
2. El patinador, en **Cargue**, sube pallet por pallet en ese orden. El **cross-dock** (lo que pasa directo sin
   almacenarse) se maneja en el mismo manifiesto.
3. El conductor **firma** en el celular.
4. **Cerrar** el manifiesto registra la salida y **marca la salida de la ruta en el Control de rutas**.

**El PDF del manifiesto (lo que dice el papel es lo que se hizo):**

- Mientras el cargue está abierto el PDF sale como **BORRADOR** (marca de agua) y lista **lo que falta para cerrar**.
  Al cerrar queda como **DOCUMENTO FINAL**; si se anula, dice **ANULADO** con el motivo.
- Trae placa, camión, ruta, conductor, sellos, puerta, horas (generado, inicio y fin del cargue, firma), los pallets
  en orden de cargue con la hora en que subió cada uno y quién lo subió, totales **por ruta / cliente** y **por SKU**
  (pedido contra lo que va) y las **diferencias contra lo planeado** (faltantes, productos quitados o agregados,
  auditorías corregidas). En despacho parcial dice el motivo, quién lo aprobó y qué marbetes se quedan.
- **No se deja cerrar** si: falta subir algún pallet; falta la firma del conductor o firmó antes del último pallet
  (que vuelva a firmar); un marbete del manifiesto volvió a armado o lo cancelaron; hay pallets bloqueados, con error
  de auditoría sin corregir o de la muestra sin auditar; el camión tiene marbetes que no están en el manifiesto (anúlelo
  y genérelo de nuevo, con despacho parcial si no van). El cross-dock pide sus unidades.
- Al cerrar, las unidades de cada pallet quedan **como se armaron** (no como venían pedidas) y la nota del cierre dice
  quién cerró y qué se quedó. Un manifiesto cerrado ya no se firma de nuevo.

**Bloqueos:** Panel › **Bloqueos** (permiso de bloqueo): bloquee un SKU, un marbete o un camión con motivo. Lo bloqueado
no avanza en la cola, en el manifiesto ni en la portería hasta que se levante.

---

## 10. Regreso: devoluciones y envases

**Auxiliar de retornos (celular › Retornos) o panel › Devoluciones y envases:**

1. Cuando el camión regresa, registre las **devoluciones** con su motivo. Entran a la ubicación `DEVOLUCION`.
2. **Clasifique** cada una: *apta* (vuelve a su familia y queda disponible), *dañada*, *vencida* o *para destrucción*
   (van a `AVERIAS`). Se crea la tarea para que el patinador la lleve a su sitio.
3. Registre la **salida y el regreso de envases** retornables: OpForce lleva el saldo por ruta y cliente.

> Las devoluciones por «error de despacho» se cargan al marbete y al armador, y cuentan en el indicador de calidad.

---

## 11. Equipos y cobro de los servicios de bodega

**Equipos** (panel › Equipos; supervisor › Despacho): los montacargas, patinadores y baterías son los **equipos de
Mantenimiento** (un solo registro, con su hoja de vida y su plan). En Indega solo se lleva quién usa cada equipo en el
turno: entregue el equipo a la persona, registre el horómetro y reporte una falla. El horómetro llega a Mantenimiento
como lectura y la falla abre una **OT correctiva** (si es grave, el equipo queda fuera de servicio y no se puede
asignar). El nombre, el tipo y el plan se cambian en Mantenimiento; en Indega solo se agrega o se retira de la bodega.
Los celulares y escáneres no van aquí: son del Inventario TI.

**Cobro al cliente.** Los servicios de la bodega (cajas movidas, pallets armados, kits, cargues de camión, horas extra)
se cobran con **una sola prefactura: la de Facturación de OpForce**, igual que los demás servicios de la empresa.

1. **Tarifa (en Indega):** menú INDEGA › **Tarifas de bodega** (permiso `indega-facturar`). Para cada cliente de OpForce,
   registre el valor de cada servicio y su vigencia. En la misma pantalla puede ver el **conteo de servicios** del
   periodo, para revisar antes de prefacturar.
2. **Periodo (en Facturación):** Administrativa › Facturación › **Lotes de prefactura** › cree el lote y toque
   **Consultar**. Cada cliente trae sus apuntamientos **más los servicios de bodega con tarifa, día por día**, con la
   tarifa vigente ese día.
3. **Envío y aceptación:** desde el lote, prefacture, envíe al cliente y descargue el PDF y el Excel. Los servicios de
   bodega salen en el PDF y en la hoja **«Servicios de bodega»** del Excel ([manual de Facturación](facturacion.md)).

> En Indega **no** se hace la prefactura, ni ajustes, ni CSV: solo las tarifas y el conteo. La antigua pantalla
> «Facturación logística» se quitó.

---

## 12. Tablero de decisiones

Menú **INDEGA › Tablero de decisiones**. Reúne en una pantalla lo que mide Indega: armado, muelles y patio, cargue,
auditoría, devoluciones, envases, bloqueos, equipos, inventario, ubicación, reabasto y escaneo.

**Cómo leerlo:**

1. Arriba, el **índice de la operación** (0 a 100) y el puntaje de los 5 atributos SCOR: Confiabilidad, Capacidad de
   respuesta, Agilidad, Costo y Activos.
2. En la tabla, cada uno de los **22 indicadores** con su valor, la meta y el semáforo: **verde** en meta, **amarillo**
   en el margen de alerta, **rojo** fuera.
3. **Qué decidir:** para cada indicador fuera de meta, una decisión sugerida y **en qué reunión** se toma:
   - rojo → en el **turno**;
   - amarillo → en la **reunión del día**;
   - si empeoró más de 15 % → en la **reunión de la semana**.

**Paso a paso en la reunión:**

1. Elija el periodo y la bodega.
2. Revise primero los rojos, luego los amarillos.
3. Para cada decisión que se toma, regístrela: qué se decidió, responsable y fecha. OpForce guarda el valor del
   indicador **al decidir**.
4. Cuando se cumpla, **ciérrela**: queda el valor al cerrar, así se ve si la acción movió el indicador (ciclo PDCA).
5. **Excel:** descargue el tablero, las decisiones y la bitácora.

**Ajustar metas** (botón en la tarjeta Indicadores): cada indicador trae su meta de mercado (WERC). Escriba la meta
(verde) y la alerta (amarillo) de la bodega, o déjelas en blanco para usar la de mercado. Si la alerta es más exigente
que la meta, no se guarda.

Indicadores, metas y fuentes: [indega-decisiones.md](../modulos/indega-decisiones.md). Los indicadores de bodega también
alimentan el **Cuadro de mando** de Analítica ([manual](centro-de-indicadores.md)).

**Otras pantallas de análisis:** Indicadores (con la pestaña Muelle y despacho), Analítica, Desempeño (por armador),
Historial y Reportes. Todas leen del mismo cálculo.

---

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa | Cuándo |
|---|---|---|---|
| Recibe | **Transporte terrestre** (Control de rutas · Cargue T2) | El **orden de salida** y el **andén** de cada ruta ordenan la cola de armado | Cada vez que se arma la cola |
| Entrega | **Transporte terrestre** | **Ingreso** de la ruta (al pasar el camión a puerta) y **salida** (al cerrar el manifiesto) | A puerta / cierre del manifiesto |
| Entrega | **Transporte terrestre** | Los marbetes del turno por ruta, que se ven en la pestaña **SAP ↔ T2** y en el detalle de cada ruta | Al abrir el Control de rutas |
| Entrega | **Mantenimiento** | Estado del equipo, **horómetro** como lectura y **falla** → OT correctiva | Entregar un equipo o reportar una falla |
| Recibe | **Personal** | Las personas del piso son terceros de Gestión Humana | Al registrar a la persona |
| Entrega | **Facturación** | Los servicios de bodega del periodo, que se cobran en la prefactura del cliente | Al crear el lote de prefactura |
| Entrega | **Portal de clientes** | Resumen de indicadores para FEMSA | Al abrir el portal INDEGA |
| Entrega | **Centro de indicadores** | Los indicadores de bodega del tablero de decisiones, en el Cuadro de mando | Al abrir el Cuadro de mando |
| Recibe | **SAP** (archivo) | Pedidos (PDF/Excel) y stock (MB52), subidos a mano | Carga SAP / Carga inicial |

**Pantallas que comparte:** el **Control de rutas** de Transporte terrestre tiene la misma cara y la misma regla de rutas
que el Cargue T2 de Indega; los equipos de Indega se ven también en **Mantenimiento › Equipos**; la prefactura de la
bodega es la de **Facturación › Prefacturas**.

**Lo que todavía no está conectado:** la placa del camión de Indega no se cruza con los vehículos de Transporte (no se
sabe si hizo su preoperacional); Logística (Cargue y descargue) mide tiempos aparte, a mano; no hay confirmaciones de
vuelta a SAP. Prioridades en el [mapa](../modulos/mapa-indega-operacion.md#6-qué-falta-con-prioridades).

## Recuerda

- Cargue SAP **antes** de iniciar la jornada, y revise los avisos de la vista previa.
- Escanee siempre los QR de origen y destino: si no coinciden, la tarea no se cierra (es a propósito).
- Todo movimiento de stock lleva motivo y queda en el kardex: no se puede borrar.
- Pase el camión **a puerta** y **cierre el manifiesto** en el momento: así el Control de rutas se llena solo.
- Revise el **tablero de decisiones** en cada reunión y registre lo que se decide.

## Permisos

| Permiso | Para qué |
|---|---|
| `clientes-indega` / `indega-operar` | Ver el panel / operar: jornada, carga, marbetes, muelle, despacho, retornos, traslados |
| `indega-inventario` | Ajustes, carga inicial, ubicaciones, productos, mínimos y máximos, aprobar conteos |
| `indega-bloquear` | Crear y levantar bloqueos |
| `indega-facturar` | Tarifas de bodega (valor de cada servicio por cliente) |
| `indega-bodegas` | Asignar bodegas a usuarios |
| `indega-piso` | Rol del personal de piso |
