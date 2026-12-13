# Cómo se conecta todo en OpForce

> Mapa general para usuarios: qué módulo le entrega datos a cuál y qué pantallas se comparten. Índice de manuales:
> [README](README.md). Detalle técnico de la operación INDEGA: [mapa Indega–Transporte–Cargues–Logística](../modulos/mapa-indega-operacion.md).

## La idea en tres frases

1. **Las personas, los clientes, los proveedores y las empresas se registran una sola vez** (Personal, Facturación y
   Datos maestros) y todos los módulos los usan.
2. **La operación produce los datos** (rutas, viajes, cargues, apuntamientos, bodega) y esos datos **alimentan** a
   Mantenimiento (lecturas y correctivos), a Facturación (lo que se cobra) y a los indicadores.
3. **Analítica solo lee**: el Centro de indicadores y los paneles muestran lo que pasa en los demás; no se digita nada dos veces.

## Diagrama general

```mermaid
flowchart LR
  subgraph BASE[Datos que comparten todos]
    PER[Personal<br/>personas y turnos]
    MAE[Datos maestros<br/>empresas, zonas, ciudades]
    CLI[Clientes, contratos<br/>y tarifas]
    USU[Usuarios y roles]
  end

  subgraph OPE[Operaciones]
    TRA[Transporte terrestre<br/>Cargue T2]
    FLU[Transporte fluvial]
    LOG[Cargue y descargue]
    CAR[Control de cargues<br/>SANIMAX]
    AGR[Agrícola]
  end

  subgraph CLIE[Clientes]
    IDG[INDEGA · WMS]
    POR[Portal de clientes]
  end

  subgraph ADM[Administrativa]
    MTO[Mantenimiento]
    ACT[Activos]
    DOT[Dotación e inventario]
    FAC[Facturación<br/>prefacturas]
  end

  subgraph COM[Compras]
    CMP[Compras y proveedores]
  end

  subgraph HUM[Gestión Humana]
    TRM[Trámites]
    SOL[Solicitudes a TI]
  end

  subgraph TEC[Tecnología]
    TIC[Plataforma TI<br/>mesa de servicios]
    INF[Infraestructura<br/>equipos de TI]
  end

  subgraph FIN[Financiera]
    TES[Tesorería]
    CRT[Cartera]
    INFG[Informe gerencial]
  end

  IND[Centro de indicadores<br/>y Cuadro de mando]
  SAP[(SAP)]

  IDG <-->|orden de rutas / ingreso y salida| TRA
  IDG -->|servicios de bodega| FAC
  IDG -->|equipos: horómetro y fallas| MTO
  IDG -->|resumen FEMSA| POR
  TRA -->|km y correctivos| MTO
  FLU -->|horómetro e indisponibilidad| MTO
  AGR -->|horas de máquina| MTO
  TRM -->|checklist montacargas| MTO
  MTO -->|pedir repuestos| CMP
  MTO --- ACT
  INF --- ACT
  AGR -->|apuntamientos| FAC
  CLI --> FAC
  CLI --> AGR
  FAC -->|prefacturas| POR
  CAR --> POR
  SOL -->|casos de usuario| TIC
  SOL -->|activa o inactiva| PER
  INF -->|QR → caso| TIC
  CMP -->|órdenes de compra| SAP
  SAP -->|pedidos y stock| IDG
  SAP -->|auxiliar contable| TES
  SAP -->|corte de cartera| CRT
  CRT --> INFG
  PER --> IDG & TRA & LOG & CAR & AGR & TRM & DOT
  OPE -.-> IND
  IDG -.-> IND
  ADM -.-> IND
  CMP -.-> IND
  TEC -.-> IND
  HUM -.-> IND
  IND -.-> POR
```

Líneas continuas: un módulo le entrega datos a otro. Punteadas: el Centro de indicadores **lee** sin cambiar nada.

## Quién le entrega qué a quién

| De | A | Qué | Manual |
|---|---|---|---|
| Transporte terrestre | Indega | Orden de salida y andén de cada ruta (cola de armado) | [Transporte](transporte-terrestre.md) · [Indega](indega.md) |
| Indega | Transporte terrestre | Ingreso (camión a puerta) y salida (cierre del manifiesto) de cada ruta | [Indega](indega.md) |
| Indega | Facturación | Servicios de bodega del periodo, en la prefactura del cliente | [Facturación](facturacion.md) |
| Indega | Mantenimiento | Horómetro y fallas de montacargas y baterías | [Mantenimiento](mantenimiento.md) |
| Transporte terrestre | Mantenimiento | Vehículos enlazados, km de tanqueos y preoperacionales, incidentes como correctivos | [Transporte](transporte-terrestre.md) |
| Transporte fluvial | Mantenimiento | Horómetro de cada viaje, indisponibilidad como correctivo | [Fluvial](transporte-fluvial.md) |
| Agrícola | Mantenimiento | Horas de máquina de los apuntamientos | [Agrícola](agricola.md) |
| Trámites | Mantenimiento | Horómetro del checklist de montacargas | [Trámites](tramites.md) |
| Mantenimiento | Compras | Solicitudes de repuestos ya llenas («Mantenimientos por pedir») | [Compras](compras.md) |
| Agrícola | Facturación | Apuntamientos del periodo | [Facturación](facturacion.md) |
| Facturación | Agrícola | Tarifas: sin ellas no se asignan recursos | [Agrícola](agricola.md) |
| Facturación | Portal de clientes | Prefacturas, contratos y tarifas | [Portal](portal-clientes.md) |
| Solicitudes a TI | Plataforma TI | Casos de ingreso y retiro de usuarios | [Solicitudes a TI](solicitudes-ti.md) |
| Plataforma TI | Personal | Al cerrar el caso, la persona queda activa o inactiva | [Personal](personal.md) |
| Infraestructura | Plataforma TI | El QR del equipo abre un caso | [Infraestructura](infraestructura.md) |
| Compras | SAP | Órdenes de compra | [Compras](compras.md) |
| SAP (archivo) | Indega, Tesorería, Cartera | Pedidos y stock; auxiliar contable; corte de cartera | — |
| Cartera | Informe gerencial | Datos de cartera del mes | [Informe gerencial](informe-gerencial.md) |
| Personal | Casi todos | Personas (cédula), cargos y turnos | [Personal](personal.md) |
| Casi todos | Centro de indicadores | Indicadores de cada área | [Indicadores](centro-de-indicadores.md) |

## Pantallas que se comparten

| Pantalla | La abre… | Es de… |
|---|---|---|
| Control de rutas (Cargue T2) | Transporte terrestre e Indega (misma regla de rutas) | Transporte terrestre |
| Mantenimiento de vehículos / embarcaciones / montacargas / maquinaria | Transporte, Fluvial, Control de cargues, Agrícola | Mantenimiento (filtrada por grupo) |
| Tablero de OT (Activos) | Mantenimiento | Activos |
| Mantenimientos por pedir | Compras | Mantenimiento |
| Prefacturas | Facturación, Portal de clientes y la bodega de INDEGA | Facturación |
| Pedir ayuda (auriculares) | Todas las pantallas | Plataforma TI |
| Paneles (fluvial, logístico, agrícola, monitor de rutas) | Cada área | Base común de Tableros |

## Lo que todavía no está conectado

- **Camión de Indega ↔ vehículo de Transporte:** la placa no se cruza, así que no se sabe si el camión que pasa a
  puerta hizo su preoperacional, y la ruta del día no guarda vehículo ni conductor.
- **Tiempos de cargue en tres lugares:** Indega, Cargue T2 y Cargue y descargue (este último a mano).
- **Control de cargues (SANIMAX)** no se conecta con Indega, Transporte ni Logística: tiene sus propios vehículos, muelles
  y productos.
- **SAP de vuelta:** Indega no le confirma nada a SAP; solo Compras envía órdenes.
- **Dotación ↔ Compras:** lo que compras compra para dotación se registra a mano como entrada.

Prioridades de la operación INDEGA: [mapa](../modulos/mapa-indega-operacion.md#6-qué-falta-con-prioridades).
