# Compras

Este módulo unifica la antigua aplicación **Sistemas-Compras** (Firebase) dentro de EcoGestion. Cubre todo el recorrido: de la solicitud del empleado a la factura y a SAP.

## Flujo

```
Solicitante                 Compras                                   Proveedor / SAP
───────────                 ───────                                   ───────────────
Nueva solicitud  ──►  Tablero (nuevas)
(catálogo o texto)          │ cotiza: cuadro comparativo por proveedor
                            ▼
                     Órdenes de compra (una por proveedor, mejor precio)  ──►  Enviar a SAP
                            │ marca «pedido al proveedor»
                            ▼
                     Cierre de cada ítem con factura o nota
                            ▼
Mis solicitudes ◄── Solicitud completada (correo en cada cambio)
```

| Etapa (tablero) | Significa |
|---|---|
| Por atender (`pendiente`) | Recién creada; espera que Compras la tome y cotice |
| Armando órdenes | Compras está repartiendo los ítems en órdenes por proveedor |
| Con el proveedor (`en_pedido`) | Los ítems ya se pidieron |
| Finalizadas (`completada`) | Todos los ítems se cerraron con factura o nota |
| Cancelada | Se canceló, con su motivo |

## Pantallas

* **Compras**:
  * Nueva solicitud
  * Mis solicitudes
  * Tablero de solicitudes
  * Órdenes de compra
  * Historial
  * Informe de compras
  * Centros y solicitantes
  * Ventana de solicitudes
* **Proveedores y catálogo**:
  * Catálogo de productos, con su precio por proveedor
  * Proveedores
  * Envíos a SAP

## Reglas

* **Ventana de solicitudes**: solo se puede pedir entre los días configurados del mes. Se puede abrir de forma extraordinaria.
* **Datos para SAP**: cada solicitante tiene uno o varios centros de trabajo con cliente, contrato, unidad de negocio, proyecto y sucursal. Se copian a cada ítem y viajan a SAP como normas de reparto.
* **Proveedor recomendado**: las órdenes sugieren, por cada ítem, el proveedor más barato del catálogo y calculan el ahorro.
* **Correos**: el solicitante recibe un aviso en cada cambio; los analistas configurados reciben las solicitudes nuevas.

## Código

* `app/Modulos/Compras/Abastecimiento/`:
  * Controladores: `Solicitudes`, `Ordenes`, `Catalogo`, `Reportes`, `Sap`
  * `Services/Compras.php`: reglas y permisos
  * `Services/ComprasMetricas.php`: indicadores
  * `Services/EnviosSap.php`
  * `Jobs/EnviarOrdenSap.php`
  * `Mail/`
  * `Comandos/`: `compras:sap-reintentar`
* Tablas `CMP_*`: configuración, centros, productos, precios, solicitudes, ítems, órdenes, notas, archivos, cuadros comparativos y envíos SAP.
* Permisos:
  * `compras-solicitar`: todos
  * `compras-gestionar`: analistas
  * `compras-admin`: configuración y catálogo

## Datos de Sistemas-Compras

Los datos de la aplicación anterior (Firebase) ya se importaron. El importador (`compras:importar-firestore`) se retiró en diciembre de 2026; queda en el historial de git.

## SAP

Ver [integraciones/sap.md](../integraciones/sap.md).
