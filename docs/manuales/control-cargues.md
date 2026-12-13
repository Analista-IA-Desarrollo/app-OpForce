# Manual · Control de cargues (SANIMAX)

> **Proceso:** Operaciones › Control de Cargues · **Para:** supervisores de planta, responsables de cargue y
> administradores. **Código:** `app/Modulos/Cargues` ([LEEME](../../app/Modulos/Cargues/LEEME.md)).
> Con capturas: «Manual - Control de cargues.pdf». Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

Es la operación de cargue en planta y muelle del cliente **SANIMAX** (plantas Amagá y Sibaté). **No es** la bodega de
INDEGA ni el Cargue T2 de Transporte.

## Para qué sirve

| | |
|---|---|
| **Monitor** | Los cargues de hoy en vivo, por estado, con bultos faltantes y sobrantes. |
| **Cargue** | Vehículo, muelle, cliente, productos, lotes, temperaturas, auxiliares y checklist. |
| **Personal** | Asistencia, horas y pausas de cada jornada. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Supervisor de planta** | Vigila el monitor, pausa y finaliza cargues, registra la asistencia |
| **Responsable de cargue** | Crea el cargue y llena el checklist (báscula, lotes, temperaturas) |
| **Administrador** | Mantiene clientes, plantas, muelles, vehículos, productos y perfiles de temperatura |

Cada usuario ve las plantas que tiene su rol.

## Dónde está

Menú **Operaciones › Control de Cargues**: Monitor de cargues, Cargues, Productos por cargue, Auxiliares por cargue,
Asistencia de jornada, Pausas de cargue, Novedades, Lotes, Mantenimiento de montacargas y, en configuración, Clientes,
Plantas, Muelles, Vehículos, Productos y Perfiles de temperatura.

## Paso a paso

1. **Crear el cargue** (responsable), cuando llega el vehículo: Cargues › **Crear Nuevo**.
   1. Placa (si es nueva, escríbala).
   2. Planta y muelle.
   3. Cliente y destino.
   4. Productos y sus bultos.
   5. Personal auxiliar que carga.
2. **Llenar el checklist** del cargue: conductor, pesos de báscula (el neto se calcula solo), lotes cargados y
   temperaturas por lote. Toque **Guardar**.
3. **Seguir en el monitor** (supervisor): totales del día (pendientes, en cargue, finalizados), bultos faltantes y
   sobrantes, y una tarjeta por cargue. Se actualiza solo.
4. **Pausar** si el cargue se detiene (con la causa) y **Reanudar**; todas las pausas quedan en Pausas de cargue.
5. **Finalizar cargue** cuando sale el vehículo, y anote bultos faltantes o sobrantes.
6. **Asistencia de jornada** (supervisor): planta, tipo de personal, jornada, quiénes trabajan, entrada y salida. Las
   horas extra se calculan solas; si alguien pasa de 12 horas sin salida, el monitor lo avisa.
7. **Novedades**: registre lo que pasó fuera de lo normal en el cargue.
8. **Consultar**: Cargues, Lotes, Productos por cargue y Auxiliares por cargue tienen la misma tabla para buscar,
   editar y exportar.

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa |
|---|---|---|
| Recibe | **Personal** | Responsables y auxiliares son terceros de Gestión Humana |
| Entrega | **Centro de indicadores** | Cargues, tiempos y bultos de la operación |
| Entrega | **Reportes** | Cargues, tiempos, novedades, asistencia y productividad de auxiliares (Centro de reportes) |
| Entrega | **Portal de clientes** | El portal SANIMAX muestra la operación al cliente |
| Comparte | **Mantenimiento** | «Mantenimiento de montacargas» abre Mantenimiento › Equipos del grupo MONTACARGAS |
| — | **Indega, Transporte, Logística** | **Ninguna conexión.** Tiene sus propios vehículos, muelles, productos, checklist y novedades |

## Recuerda

- Cree el cargue cuando llega el vehículo: el monitor arranca con eso.
- Si el cargue se detiene, pause con la causa.
- Toque **Finalizar cargue** cuando sale el vehículo y anote faltantes o sobrantes.
- Registre entrada y salida del personal cada jornada.
