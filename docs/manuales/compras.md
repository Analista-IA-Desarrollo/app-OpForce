# Manual · Compras, proveedores y catálogo

> **Proceso:** Compras › Compras · Proveedores y catálogo · **Para:** cualquier solicitante y el equipo de compras.
> **Código:** `app/Modulos/Compras` ([LEEME](../../app/Modulos/Compras/LEEME.md)). Documento ampliado:
> [compras.md](../modulos/compras.md) · [integración SAP](../integraciones/sap.md).
> Con capturas: «Manual - Compras.pdf». Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

## Para qué sirve

| | |
|---|---|
| **Pedir** | Productos para su centro de trabajo, en un solo formulario. |
| **Comprar** | Comparar proveedores, crear las órdenes y enviarlas a SAP. |
| **Seguir** | Por atender → con el proveedor → completada, con conversación y avisos. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Solicitante** | Pide, conversa con compras y confirma «Ya lo recibí» |
| **Equipo de compras** | Atiende el tablero, compara precios, crea órdenes, responde y envía a SAP |
| **Administrador de compras** | Centros y solicitantes, ventana de solicitudes, catálogo y proveedores |

## Dónde está

Menú **Compras**:

- **Compras:** Informe de compras, Nueva solicitud, Mis solicitudes, Tablero de solicitudes, Mantenimientos por pedir,
  Órdenes de compra, Historial, Centros y solicitantes, Ventana de solicitudes.
- **Proveedores y catálogo:** Catálogo de productos, Proveedores y Envíos a SAP.

## Paso a paso

**Solicitante:**

1. **Nueva solicitud:** elija su centro de trabajo, busque o toque los productos (o «Agregar otro producto» si no está
   en el catálogo), ponga la fecha para la que lo necesita y **Enviar solicitud**.
2. **Mis solicitudes:** cada tarjeta dice en qué va; arriba, lo que requiere su acción.
3. **Seguimiento:** escriba a compras en la pestaña Seguimiento; las respuestas llegan a la campana y al correo.
4. **Ya lo recibí** cuando llega (o **Ya no la necesito** si aún no tiene orden).

**Equipo de compras:**

5. **Tablero de solicitudes:** columnas de izquierda a derecha; filtre las urgentes o las que vencen pronto.
6. **Armar orden:** agregue proveedores, escriba el precio de cada uno; OpForce elige la combinación más barata y
   **Crear órdenes** hace una por proveedor.
7. **Responder:** respuestas rápidas o nota interna (solo la ve compras).
8. **Mantenimientos por pedir:** las solicitudes que llegan ya llenas desde Mantenimiento (repuestos de una rutina
   próxima o vencida). Se atienden igual; el responsable del equipo ve el avance.
9. **Envíos a SAP:** las órdenes de compra se envían a SAP y aquí se ve si entraron o el error.
10. **Catálogo y proveedores:** productos con su precio por proveedor; proveedores con sus datos.

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa |
|---|---|---|
| Recibe | **Mantenimiento** | Solicitudes ya llenas desde «Pedir a compras», ligadas a la rutina del equipo |
| Entrega | **Mantenimiento** | El estado de esas solicitudes (En compras → Con el proveedor → Recibido) |
| Entrega | **SAP** | Las órdenes de compra |
| Comparte | **Núcleo** | Proveedores (los usan Activos, Dotación y Agrícola) |
| Relación | **Activos** | Las OT con taller externo se autorizan en Activos y generan su orden de compra |
| Entrega | **Centro de indicadores** | Tiempos, ahorro y cumplimiento de compras |

## Recuerda

- Pida siempre para su centro de trabajo: así los datos de SAP se llenan solos.
- Ponga la fecha para la que lo necesita; las que vencen pronto se atienden primero.
- Revise la campana y confirme «Ya lo recibí» cuando llegue.
