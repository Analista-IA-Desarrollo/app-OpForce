# Mapa de la operación INDEGA: WMS, Transporte, Cargues y Logística

> Revisión del **12 de diciembre de 2026** sobre el código (rama `aws`, commit `eceab08e`). Qué tenemos, cómo se
> conectan los módulos, qué está duplicado o suelto y qué falta, con prioridades. El funcionamiento del WMS está en
> [wms-indega.md](wms-indega.md).

## 1. Los módulos

| Módulo | Carpeta | Dominio › área (`config/areas.php`) | Qué hace | Tablas |
|---|---|---|---|---|
| **Indega** (WMS) | `app/Modulos/Indega` | Clientes › INDEGA · FEMSA | Picking por marbete, inventario por ubicación, muelle y patio, portería, despacho, retornos, equipos, facturación logística | 31 `IDG_*` |
| **Transporte terrestre** | `app/Modulos/Transporte` | Operaciones › Transporte Terrestre | Rutas del día (**Control de rutas = Cargue T2**), vehículos, preoperacionales, tanqueos, incidentes | `TRANSPORTES_SECUNDARIOS`, `VEHICULOS`, `PREOPERACIONALES`, `TANQUEOS`, `INCIDENTES`, `T2_CONFIGURACION`, `T2_DIAS`, `T2_HISTORIAL` |
| **Control de cargues** | `app/Modulos/Cargues` | Operaciones › Control de Cargues | Cargues en planta para SANIMAX (en el código, `SANIMAX_OP_ID`): bultos, lotes, temperaturas, pausas, auxiliares, checklist, con roles por planta | 21 `CC_*` |
| **Logística** (Cargue y descargue) | `app/Modulos/Logistica` | Operaciones › Cargue y Descargue | Tiempos de cargue y descargue en el andén, monitor en vivo y meta | `TIEMPOSSERVICIOS` |
| Mantenimiento | `app/Modulos/Mantenimiento` | Operaciones / Administrativa | Hojas de vida, lecturas, OT; recibe los vehículos de Transporte y los equipos de Indega | `ACTIVOS_FICHAS`, `MTTO_*` |

Ninguno usa React: todo es Blade + JavaScript.

## 2. Diagrama

```mermaid
flowchart TB
  subgraph NUCLEO[Núcleo]
    C1{{Contrato PlanCargueT2}}
    C2{{Contrato EquiposMantenimiento}}
    O1[OrdenT2Servicio<br/>lógica pura de rutas]
  end

  subgraph IDG[Indega · WMS]
    MARB[(IDG_MARBETES)]
    COLA[ColaT2Servicio<br/>cola de armado]
    CITAS[CitasServicio<br/>patio y puerta]
    MANI[ManifiestosServicio<br/>cierre]
    EQ[EquiposBodegaServicio]
    PERS[(IDG_PERSONAL)]
    FACT[Facturación logística]
  end

  subgraph TRA[Transporte terrestre]
    T2[(T2_DIAS / T2_CONFIGURACION<br/>T2_HISTORIAL)]
    TRSE[(TRANSPORTES_SECUNDARIOS)]
    COMP[ComparativaSapT2<br/>pestaña SAP ↔ T2]
    VEH[(VEHICULOS)]
    PRE[(PREOPERACIONALES)]
    TAN[(TANQUEOS)]
    INC[(INCIDENTES)]
  end

  subgraph MTO[Mantenimiento]
    FICHAS[(ACTIVOS_FICHAS<br/>lecturas, OT)]
  end

  subgraph CC[Control de cargues · SANIMAX]
    CCC[(CC_CARGUES, CC_VEHICULOS,<br/>CC_MUELLES, CC_CHECKLISTS…)]
  end

  subgraph LOG[Logística · Cargue y descargue]
    TISE[(TIEMPOSSERVICIOS)]
  end

  TERC[(TERCEROS<br/>módulo Personal)]
  CLI[(CLIENTES)]
  IND[Centro de indicadores<br/>AreaMetricsServicio]
  PORTAL[Portal de clientes]

  COLA -->|"contexto(): orden y andén"| C1
  CITAS -->|"marcarRuta(): ingreso"| C1
  MANI -->|"marcarRuta(): salida"| C1
  C1 -->|"implementa PlanCargueT2Transporte"| T2
  T2 --- TRSE
  COMP -.->|"SQL directo, sin bodega ni fecha"| MARB
  COMP -.->|"SQL directo"| PERS
  O1 --- COLA
  O1 --- T2

  EQ -->|"estado, horómetro, falla"| C2
  C2 -->|"implementa EquiposOperacion"| FICHAS
  VEH -.->|"observer VEHI → ACFI_ID"| FICHAS
  TAN -.->|"lecturas km"| FICHAS
  PRE -.->|"lecturas"| FICHAS
  INC -.->|"correctivos"| FICHAS

  PERS --> TERC
  INC --> TERC
  PRE --> TERC
  CCC --> TERC
  TISE --> TERC
  FACT --> CLI

  IND -.->|"lee"| TISE
  IND -.->|"lee"| TRSE
  IND -.->|"lee"| CCC
  PORTAL -->|"IndegaClient → ResumenServicio"| MARB

```

Líneas continuas = conexión por código (contrato, servicio, llave). Punteadas = lectura directa de tablas u observer.
**No hay ninguna línea** entre los vehículos de Transporte y las placas de Indega, ni entre Control de cargues o
Logística y los demás: ver la sección 5.

## 3. Conexiones que existen

| # | De → a | Qué pasa | Cómo (evidencia) | Qué lo dispara |
|---|---|---|---|---|
| 1 | Indega → Transporte | La cola de armado sigue el orden de las rutas y su andén en el Cargue T2 | `ColaT2Servicio.php:26` → `PlanCargueT2::contexto()`; implementación `Transporte/Backend/Servicios/CargueT2/PlanCargueT2Transporte.php`, ligada en `TransporteProveedor.php:14` | Cada vez que se arma la cola (armador, panel, estado) |
| 2 | Indega → Transporte | Pasar el camión a puerta **marca el ingreso** de la ruta en el T2 | `CitasServicio.php:401-424` → `marcarRuta()` → `CargueT2Servicio::marcarHoras` (escribe `T2_DIAS`, `TRANSPORTES_SECUNDARIOS`, `T2_HISTORIAL`) | Panel o celular: «A puerta» |
| 3 | Indega → Transporte | Cerrar el manifiesto **marca la salida** de la ruta | `ManifiestosServicio.php:192` → `marcarT2($mani, false)` | Cierre del manifiesto |
| 4 | Transporte → Indega | La pestaña SAP ↔ T2 y la lista de marbetes de cada ruta en Control de rutas | `ComparativaSapT2.php:22-71` lee `IDG_MARBETES`, `IDG_FAMILIAS`, `IDG_PERSONAL` y `TERCEROS` con SQL directo (rutas `t2/sap` y `t2/marbetes`) | Abrir la pestaña o el detalle de la ruta |
| 5 | Indega ↔ Transporte | Misma regla de qué es una ruta y cómo se ordena | `Nucleo/Backend/Servicios/CargueT2/OrdenT2Servicio.php` (lo usan 9 archivos de Indega y 3 de Transporte) | — |
| 6 | Indega → Mantenimiento | Estado del equipo, horómetro como lectura (origen `INDEGA`) y falla → OT correctiva | `EquiposBodegaServicio.php` → contrato `EquiposMantenimiento`; implementación `Mantenimiento/Backend/Servicios/Fuentes/EquiposOperacion.php`; enlace `IDG_EQUIPOS.ACFI_ID` | Entregar un equipo o reportar una falla |
| 7 | Transporte ↔ Mantenimiento | Vehículos como hojas de vida, kilómetros de los tanqueos y preoperacionales como lecturas, incidentes como correctivos | Observers en `MantenimientoProveedor.php:45-47`, `LecturasObserver`, `VehiculoObserver`; `VEHICULOS.ACFI_ID` | Guardar un vehículo, un tanqueo, un preoperacional o un incidente; `mantenimiento:programar` (06:00 y cada hora) |
| 8 | Indega → Clientes y Facturación de OpForce | Las tarifas se atan al cliente y sus servicios entran a la prefactura | `IDG_TARIFAS.CLIE_ID` (FK a `CLIENTES`); contrato `ServiciosFacturables` → `PREFACTURAS_LINEAS` | Tarifas de bodega y Lotes de prefactura |
| 9 | Indega → Portal | Resumen de indicadores para FEMSA | `app/Integraciones/Indega/IndegaClient.php` → `ResumenServicio`; `Portal/.../ClientesControlador.php:49` | Abrir el portal |
| 10 | Todos → Personal | Personas (armadores, conductores, auxiliares) | `Personal\Backend\Modelos\Tercero` importado por los 4 módulos; `IDG_PERSONAL.TERC_ID` | — |
| 11 | Transporte y Logística → Tableros | Misma clase base de tablero | `Tableros\...\DashboardControlador` | — |
| 12 | Indicadores → Transporte, Cargues, Logística | Métricas del área | `Indicadores/Backend/Servicios/AreaMetricsServicio.php:131-282` (SQL directo) | Abrir el Centro de indicadores |

**Tiempo real:** Indega avisa por `indega.bodega.{id}`, Logística por `tiemposservicios` y el Cargue T2 no tiene
difusión (consulta `t2/estado` cada 15 s). Ningún módulo escucha los eventos de otro.

**Pruebas que amarran la conexión 1-3:** `Transporte/Pruebas/CargueT2PantallaTest.php`
(`test_el_contrato_de_indega_ordena_con_el_tablero_guardado`). En Indega, el contrato se reemplaza por uno falso en
`CamionAutollenadoTest`, `CargaSapResumenTest` y `OrdenCargueManifiestoTest`.

## 4. Datos maestros compartidos

| Dato | Dónde vive | Quién lo usa |
|---|---|---|
| Personas | `TERCEROS` (módulo Personal) | Los 4 módulos. `Tercero` además importa `TiempoServicio` de Logística: dependencia en los dos sentidos |
| Usuarios | `users` | `IDG_PERSONAL.USER_ID`, `IDG_BODEGAS_USUARIOS`; `roles.PLNT_ID` → `CC_PLANTAS` (Cargues) |
| Turnos | `TURNOS` | Transporte y Logística (Indega tiene sus propias jornadas) |
| Empleadores | `Nucleo/Backend/Modelos/Empleador` | Transporte y Logística (y `Empleador` importa `TiempoServicio`) |
| Orígenes y destinos FEMSA | Parámetro global `ORIGENES_DESTINOS_FEMSA` | Transporte y Logística |
| Clientes | `CLIENTES` | Facturación de Indega (Cargues tiene su propio `CC_CLIENTES`) |
| Hojas de vida de equipos | `ACTIVOS_FICHAS` (Mantenimiento) | Vehículos de Transporte y equipos de Indega |

## 5. Lo duplicado y lo suelto

El mismo concepto está modelado varias veces sin enlace:

| Concepto | Indega | Transporte | Cargues | Logística |
|---|---|---|---|---|
| Vehículo / placa | Texto en `MARB_PLACA`, `CITA_PLACA`, `MANI_PLACA`, `PORT_PLACA` (normalizada con `Apoyo/Placa`) | `VEHICULOS` (`VEHI_PLACA`, única) | `CC_VEHICULOS` (**mismos nombres de columna** `VEHI_ID`/`VEHI_PLACA`, única por planta) | `TISE_VEHICULO` (texto) |
| Conductor | `MANI_CONDUCTOR`, `CITA_TRANSPORTADOR` (texto) | `TERC_ID` en incidentes y preoperacionales | `CC_CARGUES.TERC_ID` y nombres en texto en el checklist | `TERC_ID` |
| Muelle / andén | `CITA_PUERTA`, `MANI_PUERTA` (texto = andén del T2) | Andenes en JSON (`T2_CONFIGURACION`), `TRSE_ANDEN` / `TRSE_ANDENID` | `CC_MUELLES` (por planta) | `TISE_ANDEN` (texto) |
| Cargue | `IDG_MANIFIESTOS` (+ `IDG_CARGAS` = archivo de SAP) | `TRANSPORTES_SECUNDARIOS` (ruta del día) | `CC_CARGUES` | `TIEMPOSSERVICIOS` |
| Tiempos de cargue | Patio, puerta y cargue en `IDG_CITAS` / manifiesto | Ingreso y salida en el T2 | Pausas y tiempos en `CC_CARGUES` | `TIEMPOSSERVICIOS` (a mano) |
| Inspección del vehículo | — | `PREOPERACIONALES` | `CC_CHECKLISTS` | — |
| Novedades | Incidencias del producto, bloqueos, bitácora | `INCIDENTES` | `CC_NOVEDADES` | — |
| Sitio | `IDG_BODEGAS` | — | `CC_PLANTAS` | — |
| Productos | `IDG_MAESTRO_PRODUCTOS` | — | `CC_PRODUCTOS` | — |
| Montacargas, patinadores y baterías | `ACTIVOS_FICHAS` (Mantenimiento); `IDG_EQUIPOS` solo dice en qué bodega trabaja y `IDG_EQUIPOS_USOS` quién lo usa | — | Indega los registra en Mantenimiento por el contrato `EquiposMantenimiento::registrar` | — |

Lo que esto significa para la operación INDEGA:

- **El camión de Indega no es el vehículo de Transporte.** La placa del marbete y de la cita no se cruza con
  `VEHICULOS`. Por eso no se sabe, por ejemplo, si el camión que pasa a puerta tiene el preoperacional del día, si
  tiene un incidente abierto o cuánto tanqueó en esa ruta. Además, `TRANSPORTES_SECUNDARIOS` no tiene columna de
  vehículo ni de conductor: la ruta del T2 no sabe qué camión la hizo.
- **Los tiempos se miden en tres lugares.** Indega (citas, puerta, manifiesto), el Cargue T2 (ingreso y salida, que
  Indega marca solo) y Logística (`TIEMPOSSERVICIOS`, a mano, con los orígenes y destinos de FEMSA). Si Logística se
  sigue usando para FEMSA, es doble digitación.
- **Control de cargues no es parte de INDEGA:** es la operación de SANIMAX (otro cliente). No tiene ninguna conexión
  por código con Indega, Transporte ni Logística. Lo que comparte con Indega son conceptos (vehículo, muelle,
  checklist, producto, novedad) modelados aparte. En el menú está en Operaciones, mientras el área Clientes › SANIMAX
  solo tiene el portal.

## 6. Qué falta, con prioridades

### Alta: riesgos para la operación de hoy o para crecer a varias bodegas

| # | Pendiente | Por qué | Propuesta |
|---|---|---|---|
| A1 | **La pestaña SAP ↔ T2 de Transporte no filtra por bodega ni por fecha** | `ComparativaSapT2::marbetesDelTurno()` y `deRuta()` solo excluyen archivados y cancelados. Con una segunda bodega, sus marbetes se mezclan en el Control de rutas | Filtrar por la bodega del tablero y por el turno |
| A2 | **Transporte lee las tablas de Indega con SQL directo** | Depende de columnas `MARB_*` sin contrato y solo comprueba que la tabla exista. Un cambio de columna en Indega rompe Transporte sin aviso | Un contrato del Núcleo (p. ej. `MarbetesDelTurno`) que implemente Indega, como ya se hace con `PlanCargueT2` en el otro sentido |
| A3 | **Sin pruebas contra la base del corazón del inventario** | `InventarioServicio` (kardex, stock, trigger de solo agregar), `ConteoServicio`, `ReabastecimientoServicio` y `TareasPisoServicio` solo tienen pruebas de reglas puras. Cada marbete mueve stock | Pruebas de integración en una base de ensayo (`zafora_ensayo_X`): carga → marbete → devolución → conteo → ajuste, y comprobar que «Verificar kardex» cuadra |
| A4 | **No hay tareas programadas** | El plan diario de conteos, la revisión del reabastecimiento y el vencimiento de la jornada solo se calculan cuando alguien abre la pantalla | Programarlos en el scheduler (`app-scheduler-1`) por bodega |
| A5 | **Funciones de WMS que faltan** (ver [indega.md](indega.md#lo-que-falta-para-ser-un-wms-completo); ya están la ubicación sugerida, #4, y el escaneo del producto en el picking, #1) | Sin ellas no es un WMS completo | En este orden: cargar los EAN en el maestro para que el escaneo (#1) aplique, confirmación pallet ↔ camión con etiqueta (#7), recepción contra orden (#3), olas y slotting (#9), SAP de vuelta (#8), alertas de mínimo y vencimiento con FEFO a la salida (#2) |

### Media: integración entre módulos

| # | Pendiente | Propuesta |
|---|---|---|
| M1 | **Camión de Indega ↔ vehículo de Transporte.** La placa no se cruza con `VEHICULOS`, y la ruta del T2 no guarda el vehículo ni el conductor | Al pasar a puerta, buscar la placa en `VEHICULOS` (con la misma regla `Placa`). Mostrar si el preoperacional del día está hecho y si hay incidentes abiertos, y guardar vehículo y conductor en la ruta del día (`TRANSPORTES_SECUNDARIOS`) |
| M2 | **Conductor y transportador en texto libre** en citas y manifiestos | Elegirlos de `TERCEROS` (como hacen Transporte y Cargues) y dejar el texto solo para terceros nuevos |
| M3 | **Puerta como texto** (`CITA_PUERTA`) y largo distinto del nombre del andén (validación `max:6` en `TRSE_ANDEN`, `MAX_ANDEN` en el T2, 10 en la migración) | Guardar el id del andén (`TRSE_ANDENID`) en la cita y unificar el largo |
| M4 | **Tiempos de cargue triplicados** (Indega, T2 y `TIEMPOSSERVICIOS`) | Decidir con operación: o Logística se alimenta sola desde Indega para FEMSA, o deja de usarse para FEMSA |
| M5 | **Equipos:** `IDG_EQUIPOS.ACFI_ID` y `EQUS_OT` sin llave foránea; el checklist de montacargas de Trámites (`ChecklistMontacargasFinalizado`) no se liga a `IDG_EQUIPOS` | Llaves foráneas (o validación como en `VEHICULOS`) y ligar el checklist al equipo de la bodega |
| M6 | **El Centro de indicadores no lee Indega** (`AreaMetricsServicio` cubre Transporte, Cargues y Logística) | Pasar por `ResumenServicio` los indicadores del WMS: exactitud de inventario, cumplimiento de citas, auditoría |
| M7 | **Menú:** el área `indega` no tiene `prefixes` (la ayuda contextual no reconoce sus URL); «App de piso» apunta a `indega/campo/login` (redirección vieja); SANIMAX solo tiene el portal y su operación está en Control de cargues | Agregar `prefixes` (`clientes/indega`, `indega/piso`), apuntar a `indega/piso` y decidir dónde va Control de cargues |
| M8 | **Dependencia de `Tercero` (Personal)** desde los 4 módulos, y de `Tercero`/`Empleador` hacia Logística | Subir `Tercero` al Núcleo, como dice el mapa del traslado ([ARQUITECTURA.md](../ARQUITECTURA.md)) |

### Baja: limpieza

| # | Pendiente |
|---|---|
| B1 | Columnas `*_FIREBASEID` en las tablas de Indega; comentarios que citan la app vieja (`src/frontend/components/t2/*` en el LEEME de Transporte, `orden-t2.ts` en `OrdenT2Servicio`, `IndegaController` en `PanelControlador`); `node_modules` sueltos en `resources/js/modulos/clientes/indega` |
| B2 | La pantalla «Indega hacia un WMS» (`panel-wms.js`, «Lo que ya está») no incluye los cargos nuevos del piso ni las tareas de reubicar (commit `ebc74b7b`). [indega.md](indega.md) sí los tiene |
| B3 | Funciones a medias en la interfaz: registro manual de picking en Historial (`panel-historial.js`: «falta su tabla») y reconocimientos en Desempeño (`panel-desempeno.js`: «aún no se guarda») |
| B4 | `IDG_PRIORIDADES`, `IDG_BODEGAS_USUARIOS` y las `T2_*` sin modelo (solo `DB::table`) |
| B5 | Mismos nombres de columna (`VEHI_ID`, `VEHI_PLACA`) en `VEHICULOS` y `CC_VEHICULOS` |
| B6 | Código sin uso: `TransporteSecundarioControlador::getArrays()` arma listas que ninguna vista usa |
| B7 | Pendientes ya conocidos de Indega: app Android del armador, avisos push, marbete manual y cambio de familia, presencia de los celulares, ciudad 3D en el celular del supervisor ([indega.md](indega.md#otros-pendientes-de-indega)) |

## 7. Cómo leer esto en una frase

Indega ya es el centro de la operación FEMSA y se habla bien con Transporte (el Cargue T2, por contrato) y con
Mantenimiento (equipos, por contrato). Lo que falta para que sea **una sola operación** es:

1. que el camión de Indega sea el vehículo de Transporte;
2. que Transporte lea a Indega por contrato y por bodega;
3. que los tiempos de cargue se midan una sola vez.

Control de cargues es de otro cliente y hoy no toca nada de esto.
