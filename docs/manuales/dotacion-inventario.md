# Manual · Dotación e inventario

> **Proceso:** Administrativa y Financiera › Dotación e Inventario · **Para:** compras, administración y bodegueros.
> **Código:** `app/Modulos/Inventario` ([LEEME](../../app/Modulos/Inventario/LEEME.md)).
> Con capturas: «Manual - Dotación e inventario.pdf». Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

Es el inventario **interno** de la empresa (dotación y consumibles). **No es** el inventario de la bodega de INDEGA,
que está en el [manual de Indega](indega.md).

## Para qué sirve

| | |
|---|---|
| **Entradas** | Lo que llega del proveedor a cada bodega. |
| **Confirmar** | El bodeguero confirma que sí llegó. |
| **Entregar** | Dotación a cada empleado, por talla, con soporte en PDF. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Compras / Administración** | Registra las entradas y mantiene productos, categorías, bodegas y tallas |
| **Bodeguero** | Confirma las entradas POR CONFIRMAR de su bodega y entrega la dotación |

## Dónde está

Menú **Administrativa y Financiera › Dotación e Inventario**: Entradas de inventario, Entregas de dotación y, en
configuración, Productos, Categorías, Bodegas, Subbodegas y Tallas.

## Paso a paso

1. **Registrar una entrada** (compras): bodega, producto, cantidad, valor total y talla (o «única»). Déjela **POR
   CONFIRMAR** y guarde: el bodeguero y compras reciben un correo. También se cargan muchas desde Excel.
2. **Confirmar** (bodeguero): en Entradas solo ve las de su bodega. Abra la entrada, verifique la cantidad, elija
   **CONFIRMADA** (o RECHAZADA) y anote novedades.
3. **Entregar dotación** (bodeguero): empleado, producto (la bodega muestra solo las que lo tienen), talla y cantidad.
   Si no hay stock confirmado suficiente, no deja guardar.
4. **Imprimir el soporte** en PDF y hacerlo firmar.
5. **Catálogo:** productos con código SAP, precio y categoría. En Categorías se define si maneja stock y si los
   supervisores pueden entregarla. En Bodegas, las cédulas de los bodegueros van en Observaciones, separadas por coma.

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa |
|---|---|---|
| Recibe | **Personal** | El empleado que recibe la dotación (tercero) |
| Recibe | **Núcleo** | Proveedores y empresas |
| Relación | **Compras** | Lo que compras compra para dotación entra aquí como entrada (se registra a mano) |

## Recuerda

- Las entradas nuevas quedan POR CONFIRMAR hasta que el bodeguero las confirma; solo lo confirmado se entrega.
- Elija siempre la talla correcta: el stock se cuenta por talla.
- Imprima el soporte de cada entrega y hágalo firmar.
