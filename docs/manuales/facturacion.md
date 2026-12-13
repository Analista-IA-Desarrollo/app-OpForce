# Manual · Facturación (prefacturas)

> **Proceso:** Administrativa y Financiera › Facturación · **Para:** facturación, comercial y administradores (y el
> cliente, que acepta desde su correo). **Código:** `app/Modulos/Facturacion` ([LEEME](../../app/Modulos/Facturacion/LEEME.md)).
> Con capturas: «Manual - Facturación.pdf». Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

Es **la única prefactura de OpForce**: aquí se cobra al cliente lo trabajado en Agrícola y también los servicios de la
bodega de INDEGA.

## Para qué sirve

| | |
|---|---|
| **Configurar** | Clientes, contratos y tarifas de cada servicio. |
| **Prefacturar** | Un lote por periodo; una prefactura por cliente y contrato. |
| **Aprobar** | El cliente acepta o rechaza desde su correo o su portal. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Facturación** | Crea lotes, prefactura, envía al cliente y descarga los soportes |
| **Comercial / Administrador** | Mantiene clientes, contratos y tarifas |
| **Cliente** | Recibe el correo y acepta o rechaza la prefactura |

## Dónde está

Menú **Administrativa y Financiera › Facturación**: Prefacturas, Lotes de prefactura y, en configuración, Clientes,
Contratos de clientes y Tarifas de clientes.

## Paso a paso

1. **Cliente:** NIT y correo de factura.
2. **Contrato:** cliente, código, vigencia y el correo donde llega la prefactura (si no tiene, se usa el del cliente).
3. **Tarifas:** cliente y contrato, servicio, recurso, zona, unidad de medida y **valor de venta**. Sin tarifa, lo
   trabajado no suma en la prefactura. Las tarifas de los **servicios de bodega** de INDEGA no van aquí: se definen en
   INDEGA › **Tarifas de bodega** (por cliente, servicio y vigencia).
4. **Lote del periodo** (Lotes de prefactura › Crear Nuevo): fecha inicio y fin, marque los clientes (o «Todos») y
   toque **Consultar**: cantidad y total por contrato. Revise y guarde.
5. **Prefacturar y enviar** desde el lote: una fila por cliente y contrato. El sello pone el código de prefactura, el
   sobre la envía al correo del cliente, el Excel trae el detalle y el PDF es la carta.
6. **Seguir la aceptación** (Prefacturas): Pendiente o Aceptada por el cliente, código DIAN, observaciones, reenviar.
   El cliente responde con los botones Aceptar / Rechazar del correo y la respuesta queda sola.

> **Servicios de bodega de INDEGA:** al **Consultar** el lote, cada cliente trae sus apuntamientos **más los servicios
> de bodega con tarifa, día por día** (con la tarifa vigente ese día). Quedan como líneas de la prefactura y salen en el
> PDF y en la hoja **«Servicios de bodega»** del Excel. En Indega ya no se prefactura: allí solo se definen las tarifas
> y se ve el conteo de servicios.

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa |
|---|---|---|
| Recibe | **Agrícola** | Los apuntamientos del periodo, valorados con la tarifa del cliente |
| Recibe | **Indega** | Los servicios de bodega del periodo, día por día, valorados con las Tarifas de bodega |
| Entrega | **Agrícola** | Tarifas: sin ellas no se asignan recursos a una orden de servicio |
| Entrega | **Portal de clientes** | El cliente ve sus prefacturas, contratos y tarifas y descarga los documentos |
| Recibe | **Personal** | Cargos, para tarifas por cargo |
| Comparte | **Núcleo** | Los clientes son los mismos para toda la plataforma (Indega, Portal, Agrícola) |

## Recuerda

- Antes de cerrar el periodo, revise que cada servicio tenga tarifa.
- Verifique el correo de notificación del contrato o del cliente.
- Un lote por periodo: no repita fechas para el mismo cliente.
- Descargue el Excel de detalle como soporte de la factura.
