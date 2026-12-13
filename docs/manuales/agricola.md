# Manual · Agrícola

> **Proceso:** Operaciones › Agrícola · **Para:** coordinadores agrícolas, supervisores de campo y administradores.
> **Código:** `app/Modulos/Agricola` ([LEEME](../../app/Modulos/Agricola/LEEME.md)).
> Con capturas: «Manual - Agrícola.pdf». Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

## Para qué sirve

| | |
|---|---|
| **Ordenar** | Cada labor que pide el cliente es una **orden de servicio**. |
| **Apuntar** | Lo que se hizo cada día: quién, dónde, cuánto y con qué máquina. |
| **Medir** | Avance de cada orden, costo, venta y facturación del mes. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Coordinador agrícola** | Crea las órdenes, asigna recursos y planea quién trabaja |
| **Supervisor de campo** | Registra los apuntamientos de cada día |
| **Administrador** | Mantiene el catálogo de servicios y recursos |

## Dónde está

Menú **Operaciones › Agrícola**: Panel agrícola, Órdenes de servicio, Apuntamientos, Mantenimiento de maquinaria y, en
configuración, Servicios y Recursos.

## Paso a paso

1. **Crear la orden** (Órdenes de servicio › Crear Nuevo): cliente, servicio (labor) y su contrato, zonas o lotes y
   fecha de cumplimiento. Guardar.
2. **Asignar recursos** a la orden (**Nuevo Recurso**): mano de obra, máquina, etc., con su tarifa y cantidad. Si sale
   «No existe ninguna tarifa configurada», primero hay que crear la tarifa en Facturación.
3. **Planear quién trabaja** (**Nueva Planeación**): tercero (persona o proveedor), fechas y cantidad.
4. **Apuntar lo hecho** (Apuntamientos › Crear Nuevo): orden, recurso y zona, cantidad, fecha y horas, y fotos de antes
   y después. Al guardar, el **% de ejecución** de la orden sube solo.
5. **Revisar** los apuntamientos (costo y valor de venta por fila; Excel) y el **Panel agrícola**.
6. **Cerrar** la orden poniendo la fecha de cierre: queda CERRADA.

**Administrador:** Servicios (labores con unidad de negocio y rendimiento estándar) y Recursos (mano de obra, maquinaria,
propio o de proveedor).

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa |
|---|---|---|
| Recibe | **Facturación** | Clientes, contratos y **tarifas** de venta: sin tarifa no se puede asignar el recurso |
| Entrega | **Facturación** | Los **apuntamientos** del periodo son lo que se prefactura al cliente en el lote |
| Recibe | **Personal** | Trabajadores (terceros) y **tarifas de empleados**, para el costo de cada apuntamiento |
| Entrega | **Mantenimiento** | Las horas de la máquina en el apuntamiento son **lecturas** del horómetro de la maquinaria |
| Comparte | **Mantenimiento** | «Mantenimiento de maquinaria» abre Mantenimiento › Equipos (maquinaria agrícola y herramienta menor) |
| Comparte | **Paneles operativos** | El Panel agrícola usa la base común de tableros |

## Recuerda

- Sin orden de servicio no se puede apuntar: créela primero.
- Cada recurso necesita su tarifa para el cliente y el servicio.
- Apunte el mismo día: así el avance, el mantenimiento y la facturación quedan al día.
- Cuando la labor termina, ponga la fecha de cierre.
