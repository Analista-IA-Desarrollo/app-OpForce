# Manual · Cartera

> **Proceso:** Gestión Financiera › Cartera · **Para:** cartera y gerencia. **Código:** `app/Modulos/Cartera`
> ([LEEME](../../app/Modulos/Cartera/LEEME.md)). Con capturas: «Manual - Tesorería, cartera e informe gerencial.pdf».
> Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

## Para qué sirve

| | |
|---|---|
| **Ver** | Lo que deben los clientes, por antigüedad, al día del corte. |
| **Cobrar** | A quién cobrar primero, según su nivel de riesgo, y qué hacer. |
| **Documentar** | Estado de pago de cada factura, notas crédito y estados de cuenta en Excel, PDF y correo. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Cartera** | Sube el corte de SAP y registra la gestión de cobro |
| **Gerencia** | Consulta el dashboard de cartera |

## Dónde está

Menú **Gestión Financiera › Cartera**: Dashboard de cartera, Gestión de cobro, Estado de pago de facturas y Subir corte
de cartera.

## Paso a paso

1. **Subir corte de cartera:** empresa, archivo de SAP (hoja «Cartera»), fecha de corte, **Subir y procesar**. Los
   estados de pago ya registrados se conservan.
2. **Dashboard:** elija la empresa; resumen, antigüedad, estados de cuenta, facturas, gestión; cartera total, vencida y
   notas crédito; todo en Excel.
3. **Gestión de cobro:** cada cliente con su nivel de riesgo (crítico, urgente, alto…) y qué hacer en cada nivel, en
   orden de prioridad.
4. **Estado de pago de facturas:** elija el cliente (o filtre por tramo), su estado de cuenta en PDF o Excel, el estado
   de cada factura (pagado, parcial, NC…) y la observación de la gestión. Se guarda solo con su nombre y la hora.

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa |
|---|---|---|
| Recibe | **SAP** (archivo) | El corte de cartera, subido a mano |
| Entrega | **Informe gerencial** | Los datos de cartera del informe del mes |
| Comparte | **Tesorería** | El lector de archivos de Excel |

## Recuerda

- Suba el corte de cartera en cada cierre y registre la gestión de cobro el mismo día.
