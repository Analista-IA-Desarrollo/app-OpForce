# INDEGA · estado hacia un WMS

> Estado al **12 de diciembre de 2026**. Es lo mismo que muestra la pantalla **INDEGA › Indega hacia un WMS**
> (`app/Modulos/Indega/Frontend/Scripts/panel-wms.js`): al construir algo nuevo, actualizar las dos.

INDEGA es la operación de armado y despacho de pedidos de Coca-Cola FEMSA dentro de OpForce
(`app/Modulos/Indega`). Corre **100 % sobre PostgreSQL**: la versión anterior (React + Firebase) se retiró.

Tiene tres partes:
- **Panel** (`/clientes/indega/m/{modulo}`): para administradores y coordinadores.
- **App de piso** (`/indega/piso`, entrada con cédula): una pantalla por cargo (ver «Cargos del piso»).
- **Portería** (`/indega/porteria/{bodega}/evento`): la cámara de placas.

| Documento | Qué tiene |
|---|---|
| [wms-indega.md](wms-indega.md) | **El WMS de punta a punta**: flujo del día, cargos, quién mueve el stock, tablas, permisos, integraciones, puesta en marcha y pruebas |
| [mapa-indega-operacion.md](mapa-indega-operacion.md) | Cómo se conecta Indega con Transporte (Cargue T2), Cargues, Logística y Mantenimiento; lo duplicado y lo que falta, con prioridades |
| [indega-simulacion.md](indega-simulacion.md) | Entorno de simulación (`app-sim-1`, base `opforce_simulacion`, `indega:simular`) |
| [indega-nativo.md](indega-nativo.md) | Cómo se pasó de Firebase a Laravel: tablas, equivalencias y la app de piso |
| [indega-dia-completo.md](indega-dia-completo.md) | Las 14 piezas del día completo, los datos del camión que se llenan solos, el orden de cargue y el camión 3D, el rendimiento y la voz del armador |
| [indega-inventario.md](indega-inventario.md) | Inventario WMS fase 1: ubicaciones, stock, kardex, carga desde SAP e incidencias |
| [indega-pantallas-nativas-especificacion.md](indega-pantallas-nativas-especificacion.md) | Especificación de los tableros (en vivo, analítica, indicadores, desempeño, historial, reportes) |
| [indega-decisiones.md](indega-decisiones.md) | Tablero de decisiones: 22 indicadores en los 5 atributos SCOR, metas de mercado (WERC), qué decidir, bitácora y Excel |

## Lo que ya está en el sistema

### Picking y armado: el fuerte de Indega

- **Carga SAP con vista previa:** PDF o Excel de SAP.
  - Arriba, el estado del turno: marbetes pendientes por familia, unidades, rutas, cuadre con el Cargue T2 y el siguiente paso (asignar familias, iniciar la jornada o jornada en curso).
  - Antes de confirmar se ven los marbetes por familia y por camión, con avisos agrupados: hojas que no se leyeron, archivo o marbetes ya cargados en el turno, familias nuevas y productos sin maestro.
  - El historial muestra cada carga en una tarjeta con su avance.
- **Marbetes y cola por prioridad:**
  - la cola va en este orden: camión CRÍTICO/URGENTE → orden del Cargue T2 → preferencia, código y llegada;
  - en el panel se cambia el estado rápido y se asigna el armador.
- **App del armador:**
  - responde en unos 0,25 s por toque y funciona sin señal;
  - tiene el plan por capas con la estiba en 3D.
- **Voz y avisos del armador** (web, con la pantalla encendida):
  - por voz: «cómo voy», «qué sigue», «listo», pausas, faltantes y pedir otro marbete;
  - avisos hablados con vibración.
- **Kits y promociones, bloqueos, y estándar de tiempo medido** (ritmo und/h por familia).

### Inventario (WMS fase 1)

- Stock por ubicación, lote y vencimiento.
- Ubicaciones con QR.
- Kardex: solo se agregan movimientos.
- Traslados, ajustes y bloqueos, siempre con motivo.
- Carga inicial desde un Excel propio o desde el reporte MB52 de SAP.
- Los marbetes descuentan el stock y las devoluciones aptas lo devuelven.
- El supervisor lee QR y EAN con la cámara del celular.

### Muelle, despacho y retornos

- Planeación de capacidad.
- Citas, patio y portería con cámara de placas.
- Los datos del camión se llenan solos (placa, ruta, puerta, hora, transportador y conductor).
- Auditoría de pallets.
- Manifiesto con orden de cargue por bahías y lados, y camión 3D.
- Cross-dock.
- Devoluciones y envases retornables.
- Facturación logística.
- Equipos ligados a Mantenimiento.
- **Control de rutas (Cargue T2)**, en Transporte, con la misma cara que el Cargue T2 de Indega.

### Cargos del piso

Cada persona entra con su cédula y ve solo lo de su cargo (`Personal::FUNCIONES`; el servidor también lo exige: si no es de su cargo, responde 403). **El supervisor ve y puede hacer todo**, así cubre a quien falte. El cargo se cambia en Usuarios (editar la persona › Cargo).

| Cargo | Pantalla en el celular | Hace |
|---|---|---|
| Armador | Su app de armado | Arma los pedidos por marbete |
| Supervisor | Todo | Plan del día, equipos, y todo lo de los demás cargos |
| Patinador | Recoger · Cargue · Mover | Recoge pallets, carga, reabastece y reubica |
| Montacarguista (`montacarga`) | Mover · Cargue | Baja de la reserva, reubica y carga |
| Contador de inventario | Contar · Reubicar · Existencias | Conteos cíclicos y reporta producto fuera de su lugar |
| Auditor de cargue | Despacho · Cargue | Patio, puertas, auditoría de pallets, manifiesto, firma y salida |
| Auxiliar de retornos | Retornos | Regreso de ruta, devoluciones y envases |

**Cómo se complementan:**
- El contador encuentra algo fuera de su lugar y lo reporta. El patinador o el montacarguista lo ve en «Mover», lo lleva y el kardex registra el traslado. Se abre un conteo del destino y el contador lo confirma. El panel de Inventario muestra todo el recorrido.
- El auxiliar de retornos clasifica lo que volvió, y el patinador lo lleva de `DEVOLUCION` a su sitio.
- El auditor revisa los pallets que arma el armador antes de que el patinador los cargue.

**En Operación en vivo** (Ciudad 3D, Plano 2D y Lista) sale todo el personal de apoyo con su cargo, su última acción y lo que hizo en el día (ficha al hacer clic). No hay GPS: se ubica por su última acción de los últimos 15 minutos (`ActividadPisoServicio`):
- el contador, en la familia donde contó o reportó;
- el auditor, junto al despacho;
- el auxiliar de retornos, en recepción;
- el montacarguista (montacargas naranja), en la familia donde dejó algo.

Si no ha hecho nada en ese tiempo, aparece en su puesto. Los que van a pie llevan el casco del color de su cargo.

### Tableros y plataforma

- Operación en vivo (Ciudad 3D, plano y despacho en 3D).
- Indicadores, analítica, desempeño, historial y reportes.
- **Tablero de decisiones** (12-dic): todo lo que se mide (también inventario, ubicación, reabasto y escaneo) contra metas de mercado, con decisiones sugeridas por nivel (turno, día, semana), bitácora de lo decidido y exportación a Excel ([indega-decisiones.md](indega-decisiones.md)).
- Varias bodegas con acceso por bodega.
- Permisos por rol (`indega-operar`, `indega-bloquear`, `indega-facturar`, `indega-inventario`).
- Bitácora y auditoría.

## Lo que falta para ser un WMS completo

Son las 9 funciones del capítulo «Lo que Indega no tiene hoy» del tablero de diseño, en el orden sugerido para construir.

| # | Función | Estado | Lo que ya hay | Lo que falta |
|---|---|---|---|---|
| 1 | Escaneo del producto en el picking | **Hecho** | El armador escanea la caja (EAN, DUN-14 o SKU) con la cámara o con un lector; si no es el producto no queda marcado y se cuenta el error. Por bodega: no, opcional u obligatorio (Configuración › General). Ver [indega-inventario.md](indega-inventario.md#escaneo-del-producto-en-el-picking) | Cargar los EAN en el maestro (hoy ningún SKU lo tiene) y, si se quiere, escanear también la ubicación |
| 2 | Stock por ubicación, lote y vencimiento | **Hecho** | Fase 1 completa | Alertas de bajo mínimo y de producto por vencer, y salida FEFO |
| 3 | Recepción contra orden | Falta | Tipo de ubicación «recepción»; entra por carga inicial o ajuste | Órdenes de entrada (de SAP), app de recepción con escaneo, diferencias y aprobación del supervisor |
| 4 | Ubicación sugerida (putaway) | **Hecho** | Inventario › Ubicar lo recibido: sugiere a dónde llevar lo que está en recepción (lugar fijo, juntar con el mismo producto, su familia, reserva vacía según la rotación ABC) solo donde cabe (capacidad en pallets), y crea la tarea que el montacarguista cumple en «Mover» con escaneo y traslado en el kardex | Crear las ubicaciones de recepción y de reserva con su capacidad, y cargar la estiba en el maestro |
| 5 | Reabastecimiento | **Hecho** | Mínimo y máximo por posición de picking (sugeridos con la rotación) y tareas de bajar de la reserva (FEFO), en el panel y en el celular, con escaneo y traslado en el kardex | Cargar el stock de la reserva y definir los mínimos y máximos |
| 6 | Conteos cíclicos | **Hecho** | Plan diario por ABC (primero los saldos imposibles), conteo ciego en el panel y en el celular, segundo conteo y aprobación del ajuste «Conteo físico» en el kardex | Activar el plan diario y ajustar cuántas líneas por día |
| 7 | Confirmación de cargue y trazabilidad | A medias | Manifiesto pallet por pallet en orden de cargue, firma y salida | Etiqueta por pallet, escaneo pallet ↔ camión y qué lote salió en cada camión |
| 8 | Integración de ida y vuelta con SAP | A medias | De ida: PDF/Excel de pedidos y MB52 | Interfaz con TI de SAP (IDoc o API) y confirmaciones de vuelta |
| 9 | Olas y slotting | Falta | Cola por familia con prioridades y rotación en los marbetes | ABC de SKU por rotación, olas por ruta o camión y reubicación |

Resumen: **5 hechas, 2 a medias y 2 por hacer**. Todo lo que falta de inventario se apoya en el stock por
ubicación, que ya está. El escaneo en el picking ya funciona, pero solo exige algo en los productos que tienen EAN
en el maestro: el siguiente paso es cargar esos EAN. Después sigue la **confirmación pallet ↔ camión con etiqueta** (#7).

## Otros pendientes de Indega

| Pendiente | Detalle |
|---|---|
| App Android del armador | Voz con la pantalla apagada, como «Siamo Armador». La web ya está lista. Espera el dominio de AWS ([entrega-aws.md](../04-operacion/entrega-aws.md) §10) |
| Avisos push al celular | Web Push sin Firebase (claves VAPID). Necesita un certificado válido |
| Marbete manual y mover de familia | Crear un marbete a mano y pasar un marbete a otra familia |
| Presencia de los celulares | La «última señal» de cada celular en Operación en vivo |
| Ciudad 3D en el celular del supervisor | Hoy solo está en el panel |
