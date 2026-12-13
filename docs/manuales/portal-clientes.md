# Manual · Portal de clientes (INDEGA · SANIMAX)

> **Proceso:** Clientes › INDEGA · FEMSA / SANIMAX › Portal · **Para:** el equipo que atiende al cliente y los
> administradores. **Código:** `app/Modulos/Portal` ([LEEME](../../app/Modulos/Portal/LEEME.md)).
> Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

## Para qué sirve

| | |
|---|---|
| **Un lugar por cliente** | Toda la operación del cliente, sus aplicaciones e indicadores en una página. |
| **Documentos** | Prefacturas, facturas, contratos y tarifas del cliente, para ver y descargar. |
| **Indicadores** | Los KPI de la operación del cliente, con su periodo. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Equipo de operación / comercial** | Consulta el portal del cliente y descarga documentos |
| **Administrador** | Activa los módulos de cada portal (Sistema › Portales de clientes o «Configurar» del portal) |

## Dónde está

- **Clientes › INDEGA · FEMSA › Portal INDEGA** y **Clientes › SANIMAX › Portal SANIMAX**.
- Dirección: `/clientes/{cliente}`.

## Paso a paso

1. Abra el portal del cliente: arriba, los KPI del periodo; abajo, las aplicaciones y módulos activos.
2. Toque un módulo (Prefacturas, Facturas, Contratos, Tarifas) para ver la lista; descargue el PDF o el Excel de cada
   prefactura.
3. Si un módulo no está activo, el portal lo avisa y lleva a **Configurar** (administrador) para activarlo.

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa |
|---|---|---|
| Recibe | **Facturación** | Prefacturas, contratos y tarifas del cliente, y sus PDF y Excel |
| Recibe | **Indega** | El resumen de indicadores de la bodega para FEMSA |
| Recibe | **Centro de indicadores** | Los KPI de área |
| Recibe | **Control de cargues** | La operación de SANIMAX |
| Entrega | **Facturación** | La aceptación del cliente queda en la prefactura (enlace seguro del correo) |

## Recuerda

- Lo que se ve en el portal sale de los módulos: si un dato está mal, corríjalo en su módulo de origen.
