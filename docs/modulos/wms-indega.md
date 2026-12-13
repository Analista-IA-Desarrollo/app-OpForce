# WMS de INDEGA · cómo funciona de punta a punta

> Estado al **12 de diciembre de 2026** (rama `aws`, último commit revisado `eceab08e`).
> Este documento une en un solo lugar lo que está repartido en [indega.md](indega.md) (estado y las 9 funciones),
> [indega-dia-completo.md](indega-dia-completo.md) (muelle, despacho, retornos, facturación),
> [indega-inventario.md](indega-inventario.md) (inventario, reabastecimiento, conteos, reubicar) y
> [indega-simulacion.md](indega-simulacion.md) (entorno de pruebas). Cómo se conecta con Transporte, Cargues y
> Logística: [mapa-indega-operacion.md](mapa-indega-operacion.md).

## 1. Qué es y qué no es

- **Es** el WMS de la bodega de Coca-Cola FEMSA que opera la empresa: armado de pedidos (picking por marbete),
  inventario por ubicación, muelle y patio, despacho, retornos y facturación logística. El código está en
  `app/Modulos/Indega` y las tablas `IDG_*` en PostgreSQL (esquema `siamotools`). Es todo Blade + JavaScript sin
  compilar (`Frontend/Scripts`). La app React + Firebase anterior (`resources/js/modulos/clientes/indega`,
  `app/Integraciones/Firebase`, `indega/api/*`) **se retiró**: en esa carpeta solo quedan `node_modules` sin versionar.
- **No es** el módulo «Inventario» de OpForce (dotación y consumibles internos) ni «Control de cargues» (cargues en
  planta para SANIMAX). Las diferencias están en el mapa.
- Menú: dominio **Clientes** › área **INDEGA · FEMSA** (`config/areas.php`, clave `indega`).

## 2. Las tres entradas

| Entrada | URL | Quién | Cómo entra |
|---|---|---|---|
| Panel | `/clientes/indega/m/{pantalla}` (pantallas) y `/clientes/indega/n/*` (JSON) | Administradores, coordinadores, facturación, inventario | Sesión de OpForce + `indega-operar` o `clientes-indega`, y la bodega asignada (`IDG_BODEGAS_USUARIOS`) |
| App de piso | `/indega/piso` (celular) | Personal de piso | Cédula (`IDG_PERSONAL`, middleware `PersonalDePiso`); una pantalla por cargo |
| Portería | `POST /indega/porteria/{bodega}/evento` | Cámara de placas | Encabezado `X-Indega-Clave` (solo se guarda la huella SHA-256) |

Las direcciones viejas `/indega` e `/indega/campo/{pantalla}` redirigen a la app de piso.

## 3. El flujo de un día

```mermaid
flowchart LR
  subgraph Entrada
    SAP[PDF / Excel de SAP<br/>marbetes] --> CARGA[Carga SAP<br/>vista previa]
    MB52[Reporte MB52 / Excel<br/>carga inicial]
  end
  MB52 --> KARDEX
  CARGA --> MARB[(IDG_MARBETES<br/>por familia)]
  CARGA -.->|"SKU nuevos"| MAESTRO[(IDG_MAESTRO_PRODUCTOS)]
  MARB -- salida_marbete --> KARDEX[(IDG_KARDEX<br/>solo agregar)]
  KARDEX --> STOCK[(IDG_STOCK<br/>ubicación + SKU + lote)]
  STOCK --> REAB[Reabastecimiento<br/>reserva → picking]
  STOCK --> CONT[Conteos cíclicos<br/>ABC, a ciegas]
  STOCK --> TAREA[Reubicar<br/>contador → patinador]
  REAB --> KARDEX
  CONT -->|"ajuste aprobado"| KARDEX
  TAREA --> KARDEX
  MARB --> COLA[Cola por prioridad<br/>crítico → orden T2]
  T2[(Cargue T2<br/>Transporte)] -. orden y andén .-> COLA
  COLA --> ARM[Armador<br/>plan por capas, voz]
  ARM --> AUD[Auditoría de pallets<br/>muestra]
  AUD --> MANI[Manifiesto<br/>orden de cargue]
  CITA[Cita de muelle] --> PATIO[Patio / portería<br/>cámara de placas]
  PATIO --> PUERTA[Paso a puerta]
  PUERTA -.->|"marca ingreso"| T2
  MANI --> CIERRE[Firma y cierre]
  PUERTA --> CIERRE
  CIERRE -.->|"marca salida"| T2
  CIERRE --> RET[Regreso: devoluciones<br/>y envases]
  RET -->|"devolucion"| KARDEX
  MARB --> FACT[Facturación logística<br/>prefactura]
  RET --> FACT
```

Paso a paso:

1. **Planeación** (`Servicios/Planeacion/CapacidadServicio`): con los marbetes pendientes calcula cuánta gente hace
   falta. Se guarda en `IDG_JORNADAS.JORN_PLAN` al iniciar la jornada. Con lo que rinde cada armador en cada zona,
   sugiere a qué zona va cada uno y su ruta de marbetes con hora, y mide y compara zonas y armadores entre fechas
   (`AsignacionArmadores`, `PlaneacionMedicionServicio`; ver [indega-planeacion.md](indega-planeacion.md)).
2. **Carga SAP** (`Servicios/Carga/*`): acepta el PDF de SAP (`ZGLF_MARBETES_MX`), el PDF MBT o un Excel. La vista
   previa muestra el estado del turno, el detalle por familia y por camión y los avisos agrupados. Al confirmar crea
   `IDG_CARGAS` + `IDG_MARBETES` + `IDG_MARBETES_PRODUCTOS`. Además, los SKU que no están en el maestro se crean y cada
   marbete descuenta del inventario.
3. **Cola y armado** (`Servicios/Operacion/*`): la cola de cada familia va en este orden:
   - camión CRÍTICO o URGENTE (`IDG_PRIORIDADES`);
   - orden del Cargue T2 (por el contrato `PlanCargueT2`);
   - preferencia, código y llegada.

   El armador toma el marbete, marca los productos (o reporta una incidencia), pausa y termina. Si la bodega lo pide
   (`BODE_CONFIG.escaneoPicking`), escanea la caja de cada producto con EAN antes de marcarlo; si no es el producto,
   no queda marcado (`EscaneoPickingServicio`, `ReglasEscaneo`). El supervisor resuelve las incidencias y revisa.
4. **Auditoría** (`Servicios/Despacho/AuditoriaServicio`): al terminar cada marbete se decide si se audita (muestra por
   armador y por riesgo). Un pallet con error sin corregir no deja cerrar el manifiesto.
5. **Muelle y patio** (`Servicios/Muelle/*`): citas por puerta (los andenes del Cargue T2 son las puertas), llegada por
   cámara o a mano, fila del patio y paso a puerta. Pasar a puerta **marca el ingreso** de la ruta en el Cargue T2.
6. **Despacho** (`Servicios/Despacho/ManifiestosServicio`): manifiesto con orden de cargue por bahías y lados
   (`PosicionPallet`), cross-dock, cargue pallet por pallet, firma del conductor y cierre. Cerrar **marca la salida**
   en el Cargue T2.
7. **Retornos** (`Servicios/Retornos/*`):
   - Devoluciones: entran a `DEVOLUCION`. Al clasificarlas, lo apto vuelve a la familia y lo demás va a `AVERIAS`.
   - Envases retornables, con saldo por ruta y cliente.
8. **Tarifas de bodega** (`Servicios/Facturacion/ServiciosBodegaServicio`): cuenta los servicios del día con los datos
   de Indega y les pone la tarifa vigente de cada cliente (`CLIENTES`). No hay prefactura propia: los servicios entran a
   la prefactura de OpForce (Administrativa › Facturación › Lotes de prefactura) por el contrato del Núcleo
   `ServiciosFacturables` y quedan en `PREFACTURAS_LINEAS`, junto con los apuntamientos del cliente.

En paralelo, el **inventario** (sección 5) se mueve con cada uno de estos pasos.

## 4. Cargos del piso

Cada persona tiene un cargo en `IDG_PERSONAL` (`Personal::FUNCIONES`). El servidor responde 403 si pide algo que no es
de su cargo. El supervisor puede hacer todo.

| Cargo | Pantalla (`/indega/piso/...`) | Procesos del WMS |
|---|---|---|
| Armador | `armador` | Picking por marbete, incidencias, voz |
| Supervisor | `supervisor` | Todo: asignar, revisar, incidencias, despacho, inventario, conteos |
| Patinador | `patinador` + `operacion/*` | Recoger pallets, cargue, reabastecer, mover (reubicar) |
| Montacarguista (`montacarga`) | `puesto` | Bajar de la reserva, reubicar, cargue |
| Contador de inventario (`contador`) | `puesto` | Conteos cíclicos, reportar producto fuera de lugar, existencias |
| Auditor de cargue (`auditor`) | `puesto` | Patio, puertas, auditoría de pallets, manifiesto, firma y salida |
| Auxiliar de retornos (`retornos`) | `puesto` | Regreso de ruta, devoluciones y envases |

En **Operación en vivo** cada persona aparece con su cargo, su última acción y lo que hizo en el día
(`ActividadPisoServicio`). No hay GPS: se ubica por su última acción de los últimos 15 minutos.

## 5. Inventario

**Modelo de datos**

| Tabla | Qué guarda | Regla clave |
|---|---|---|
| `IDG_MAESTRO_PRODUCTOS` | SKU, descripción, estiba, unidades por caja, EAN, maneja lote, maneja vencimiento, activo | Es el mismo maestro del plan por capas |
| `IDG_UBICACIONES` | Código `AREA-PASILLO-NIVEL-POSICION`, tipo (picking, reserva, piso, recepción, despacho, averías), estado, capacidad, SKU fijo, familia | QR `UBI:<código>`. Ubicaciones especiales: `FAM-<familia>`, `DEVOLUCION`, `AVERIAS`, `SAP-<almacén>`, `SAP-BLOQUEADO` |
| `IDG_STOCK` | Saldo por ubicación + SKU + lote, en unidades, disponible o bloqueado | Un saldo en 0 se borra. Solo las ubicaciones `FAM-…` pueden quedar en negativo (lo comprometido por marbetes) |
| `IDG_KARDEX` | Cada movimiento | **Solo se agrega**: el modelo y el trigger `idg_kardex_solo_agregar` impiden editar o borrar. La clave es única por bodega (idempotencia) |
| `IDG_REABASTO_PUNTOS` / `IDG_REABASTO_TAREAS` | Mínimo y máximo por posición de picking; tareas de bajar de la reserva | FEFO; clave `reab:<id>` |
| `IDG_CONTEOS` | Líneas de conteo (ubicación + SKU + lote), primer y segundo conteo, diferencia, estado | El ajuste aprobado lleva la clave `conteo:<id>` |
| `IDG_TAREAS_PISO` | Lo que un cargo le deja a otro (reubicar, llevar devoluciones, ubicar lo recibido) | El traslado lleva la clave `tarea:<id>` |

**Tipos de movimiento** (`Servicios/Inventario/ReglasInventario.php`): `carga_inicial`, `ajuste_entrada`,
`ajuste_salida`, `traslado`, `bloqueo`, `desbloqueo`, `salida_marbete`, `reverso_marbete`, `devolucion`.

**Quién mueve el stock.** Solo `InventarioServicio::mover()` y `cargaInicial()` escriben en `IDG_KARDEX` e
`IDG_STOCK`, en una transacción con bloqueo de los saldos. Los llaman:

| Origen | Movimiento | Disparador |
|---|---|---|
| Panel › Inventario › Movimiento y celular del supervisor | Traslado, bloqueo, desbloqueo y ajustes (los ajustes, solo con `indega-inventario`) | Una persona |
| Carga inicial (Excel propio o MB52) | `carga_inicial`, `bloqueo` | Una persona |
| `MarbetesServicio` → `MarbetesInventarioServicio::sincronizarSeguro()` | `salida_marbete`, `reverso_marbete` | **Cada cambio de estado de un marbete**, también al cargar desde SAP |
| `DevolucionesServicio` | `devolucion`, y traslado al clasificar | Registrar y clasificar una devolución |
| `ReabastecimientoServicio` | `traslado` (`REAB-<id>`) | Cumplir una tarea de reabastecimiento |
| `ConteoServicio` | `ajuste_entrada` / `ajuste_salida` («Conteo físico», `CONT-<id>`) | Aprobar un conteo |
| `TareasPisoServicio` | `traslado` (`TAPI-<id>`); además abre un conteo del destino si la reportó el contador | Cerrar una tarea de reubicar o de ubicar lo recibido (las de ubicar las crea `UbicacionSugeridaServicio`) |

Las reglas completas (11 invariantes, reabastecimiento, conteos, reubicar y ubicar lo recibido) están en
[indega-inventario.md](indega-inventario.md).

**Límites actuales del inventario:**
- Los movimientos de los marbetes no llevan lote: se pensó capturarlo al armar, en una fase 2.
- El saldo de las ubicaciones `FAM-…` es negativo mientras no se cargue el stock real.

## 6. Muelle, despacho y retornos: tablas

| Tabla | Proceso | Se liga con |
|---|---|---|
| `IDG_PRIORIDADES` | Camión crítico o urgente (`cam:…` / `ruta:…`) | Cola de armado, patio, citas |
| `IDG_CITAS` | Agenda de muelle, patio, puerta y salida | Marbetes (placa, camión) y Cargue T2 (andén = puerta) |
| `IDG_PORTERIA` | Lecturas de la cámara de placas | Citas y marbetes, por la placa normalizada (`Apoyo/Placa`) |
| `IDG_BLOQUEOS` | Bloqueos por SKU, marbete o camión | Cola, manifiesto, portería |
| `IDG_AUDITORIAS` | Muestra de pallets auditados y sus errores | Marbete y armador (calidad en el score) |
| `IDG_MANIFIESTOS` / `IDG_MANIFIESTOS_PALLETS` | Remisión, orden de cargue, cross-dock, firma, cierre | Cita, marbetes, Cargue T2 (salida) |
| `IDG_DEVOLUCIONES` | Lo que volvió, con su motivo | Marbete y armador (error de despacho), inventario |
| `IDG_ENVASES` | Salida y regreso de envases | Ruta y cliente del manifiesto |
| `IDG_TARIFAS` | Tarifas de bodega (se cobran en `PREFACTURAS_LINEAS` de Facturación) | `CLIENTES` de OpForce (llave foránea) |
| `IDG_EQUIPOS` / `IDG_EQUIPOS_USOS` | Montacargas, estibadores y baterías, y quién los usa | Mantenimiento (`ACTIVOS_FICHAS`), por el contrato `EquiposMantenimiento` |

Tablas del núcleo del picking: `IDG_BODEGAS` (con `BODE_CONFIG` en JSON), `IDG_BODEGAS_USUARIOS`, `IDG_FAMILIAS`,
`IDG_PERSONAL`, `IDG_CARGAS`, `IDG_MARBETES`, `IDG_MARBETES_PRODUCTOS`, `IDG_JORNADAS`, `IDG_SESIONES` e
`IDG_BITACORA`. La bitácora de decisiones del tablero es `IDG_DECISIONES` ([indega-decisiones.md](indega-decisiones.md)). En total son **32 tablas** (la lista está en el [LEEME del módulo](../../app/Modulos/Indega/LEEME.md)).

## 7. Tiempo real, bitácora y tareas programadas

- **Tiempo real:** `Apoyo/TiempoReal::avisar()` dispara el evento `OperacionActualizada`, que se difunde de inmediato
  después del commit por el canal privado `indega.bodega.{id}`. A ese canal entra quien tiene el permiso del panel y la
  bodega, o el personal de piso activo. Lo llaman unos 26 servicios y controladores.
- **Bitácora:** todo lo operativo escribe en `IDG_BITACORA`. Los modelos heredan además la auditoría de antes y después
  de `ModelWithSoftDeletes`; las excepciones son `Kardex`, `Stock` y `Bitacora`, que tienen su propio control.
- **No hay colas ni tareas programadas.** El plan diario de conteos, la revisión del reabastecimiento y el vencimiento
  de la jornada se calculan al abrir la pantalla o el celular (como mucho cada 30 s o cada 5 min). Si nadie abre la
  pantalla, no se generan.
- **Comando:** `php artisan indega:simular {preparar|vivo|parar}`. Solo corre contra la base `opforce_simulacion`
  ([indega-simulacion.md](indega-simulacion.md)).

## 8. Permisos

| Permiso | Para qué |
|---|---|
| `clientes-indega` / `indega-operar` | Ver el panel / operar: jornada, carga, marbetes, muelle, despacho, retornos y traslados |
| `indega-inventario` | Ajustes, carga inicial, ubicaciones, productos, mínimos y máximos, aprobar conteos y plan de conteo |
| `indega-bloquear` | Crear y levantar bloqueos |
| `indega-facturar` | Tarifas de bodega |
| `indega-bodegas` | Asignar bodegas a usuarios |
| `indega-piso` | Rol del personal de piso |

Owner y admin tienen todos.

## 9. Integraciones

| Con | Dirección | Cómo | Estado |
|---|---|---|---|
| SAP (pedidos) | SAP → Indega | Archivo PDF o Excel subido a mano | Funciona |
| SAP (stock) | SAP → Indega | Reporte MB52 subido a mano | Funciona |
| SAP (confirmaciones) | Indega → SAP | — | **No existe** |
| Transporte · Cargue T2 | En los dos sentidos | Contrato del Núcleo `PlanCargueT2` (orden, andén, marcar ingreso y salida). Transporte además lee `IDG_MARBETES` directamente | Funciona (ver los riesgos en el mapa) |
| Mantenimiento | En los dos sentidos | Contrato `EquiposMantenimiento` (estado, horómetro, falla → OT) | Funciona |
| Portal de clientes | Indega → portal | `app/Integraciones/Indega/IndegaClient.php` → `ResumenServicio` (lee PostgreSQL) | Funciona; necesita `INDEGA_COMPANY_ID` |
| Personal (terceros) | Indega → Personal | `IDG_PERSONAL.TERC_ID` y `USER_ID`; `PersonalPisoServicio` crea el tercero y el usuario | Funciona, pero rompe la regla de dependencias entre módulos |

## 10. Puesta en marcha de una bodega

1. `php artisan migrate --force` (crea las tablas, los permisos y el menú).
2. Crear la bodega y asignar los usuarios (Configuración › Acceso a la bodega).
3. Familias y sus QR; personal con su cargo (Usuarios).
4. Maestro de productos (Configuración › Formatos y estiba) con EAN, lote y vencimiento.
5. Ubicaciones (Inventario › Ubicaciones: importar el Excel e imprimir los QR).
6. Stock inicial (Inventario › Carga inicial: Excel propio o MB52).
7. Mínimos y máximos (Inventario › Reabastecimiento › Sugerir con la rotación) y plan de conteo (empieza apagado).
8. Configuración › Despacho y retornos: parámetros, envases, kits y clave de la cámara de portería.
9. En Transporte, armar la base del Cargue T2: sus andenes son las puertas.
10. Agregar los equipos en Indega › Equipos con su placa: quedan registrados en Mantenimiento (un solo maestro de equipos).
11. Tarifas por cliente (Facturación logística).

## 11. Pruebas

`app/Modulos/Indega/Pruebas` tiene 18 pruebas PHP (la mayoría de reglas puras) y 3 de JavaScript (`Pruebas/js`). Las
que escriben en la base (`CamionAutollenadoTest`, `CargaSapResumenTest`, `OrdenCargueManifiestoTest`) se saltan en
`zafora_nueva`. Para correrlas, usar una copia (`createdb zafora_ensayo_X` + `pg_dump | pg_restore`) y borrarla al
terminar.

**Sin prueba contra la base:** `InventarioServicio` (kardex, stock y trigger), `ConteoServicio`,
`ReabastecimientoServicio`, `TareasPisoServicio`, la facturación, las devoluciones, la portería y los controladores.
Las prioridades están en el [mapa](mapa-indega-operacion.md#6-qué-falta-con-prioridades).

## 12. Qué falta para un WMS completo

- **Cómo se mide y se decide:** el [Tablero de decisiones](indega-decisiones.md) junta los indicadores de todo el
  WMS (exactitud de armado e inventario, dock to stock, reabasto, ocupación, escaneo…) contra metas de WERC, con
  bitácora y Excel. Cuando se hagan las olas (#2) y la recepción contra orden (#3), sus indicadores van ahí.

- El estado de las 9 funciones (5 hechas, 2 a medias y 2 por hacer) está en
  [indega.md](indega.md#lo-que-falta-para-ser-un-wms-completo) y en la pantalla **Indega hacia un WMS**
  (`Frontend/Scripts/panel-wms.js`).
- Las brechas de integración con los demás módulos y su prioridad están en
  [mapa-indega-operacion.md](mapa-indega-operacion.md).
