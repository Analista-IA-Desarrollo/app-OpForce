# Manual · Mantenimiento

> **Proceso:** Administrativa y Financiera › Mantenimiento · **Para:** jefe de mantenimiento, técnicos, responsables de
> equipos y compras. **Código:** `app/Modulos/Mantenimiento` ([LEEME](../../app/Modulos/Mantenimiento/LEEME.md)).
> Documento completo: [mantenimiento.md](../modulos/mantenimiento.md) · [biblioteca de planes](../modulos/mantenimiento-biblioteca.md).
> Con capturas: «Manual - Mantenimiento y activos.pdf». Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

Un solo maestro de mantenimiento para embarcaciones, motores, buses y vehículos, montacargas, tractores, guadañas,
plantas, aires e instalaciones. **Los equipos de TI no van aquí:** están en [Infraestructura](infraestructura.md).

## Para qué sirve

| | |
|---|---|
| **Anticipar** | El semáforo dice qué rutina está vencida o próxima, por horas, kilómetros o días. |
| **Ejecutar** | Órdenes de trabajo (OT) que se cierran desde el celular. |
| **Controlar** | Costos, cumplimiento del plan, disponibilidad y la hoja de vida de cada equipo. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Jefe de mantenimiento** | Registra equipos, revisa el tablero, programa y sigue las órdenes |
| **Técnico** | Ejecuta la orden: tareas, repuestos, lectura y «Cerrar orden» |
| **Responsable del equipo** | Recibe los avisos de su equipo y pide los repuestos a compras |
| **Compras** | Autoriza las OT con taller externo y atiende lo que mantenimiento pide |
| **Administrador** | Ajusta la biblioteca de planes por tipo de equipo |

## Dónde está

Menú **Administrativa y Financiera › Mantenimiento**: Tablero, Registrar equipo, Equipos, Pedir a compras,
Responsables, Órdenes de mantenimiento, Lecturas, Reportes, Biblioteca de planes y Tablero de OT (Activos). También se
entra desde Operaciones: «Mantenimiento de vehículos / embarcaciones / montacargas / maquinaria» abren esta misma
pantalla filtrada.

## Paso a paso

1. **Tablero:** accesos rápidos (registrar equipo, lectura, OT correctiva), el semáforo (toque un color para ver esas
   rutinas), lo que vence pronto y las OT abiertas y atrasadas. Cada noche el sistema recalcula y crea solas las OT
   preventivas de lo vencido.
2. **Registrar equipo:** tres pasos (tipo, datos, último mantenimiento). El plan del tipo se carga solo desde la
   biblioteca. Para varias unidades iguales use Equipos › Varias unidades.
3. **Hoja de vida:** estado del plan, estado operativo, lectura actual, cada rutina con su última vez, la próxima y su
   semáforo. **Registrar lectura** y **Reportar daño** (crea una OT correctiva y marca el equipo detenido).
4. **Órdenes:** van en columnas por estado. El técnico abre la suya en el celular, marca las tareas, anota la lectura y
   los repuestos y toca **Cerrar orden**: la rutina vuelve a contar desde ahí.
5. **Lecturas:** horas o kilómetros. Muchas entran solas desde la operación (ver conexiones).
6. **Responsables:** uno o varios usuarios por equipo o grupo. Reciben aviso en la campana y en el correo diario cuando
   una rutina entra en «Próximo» o «Vencido».
7. **Pedir a compras:** el botón abre la **solicitud de compra ya llena** (repuestos del plan, equipo, rutina, prioridad
   y fecha). Los responsables ven su avance: En compras → Con el proveedor → Recibido.
8. **Reportes:** costos, cumplimiento, disponibilidad, vida útil y documentos, en Excel o PDF.
9. **Biblioteca de planes** (administrador): rutinas típicas de cada tipo; aplica a los equipos nuevos.

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa |
|---|---|---|
| Recibe | **Transporte terrestre** | Vehículos enlazados a su equipo; km de **tanqueos** y **preoperacionales** = lecturas; **incidentes** = correctivos |
| Recibe | **Transporte fluvial** | Horómetro de cada viaje = lectura; **indisponibilidad** = correctivo |
| Recibe | **Agrícola** | Horas de máquina de los **apuntamientos** = lecturas |
| Recibe | **Trámites** | Al finalizar el trámite **checklist de montacargas**, su horómetro entra como lectura |
| Comparte | **Indega** | Los montacargas, patinadores y baterías de la bodega son equipos de aquí (Indega los registra aquí al agregarlos a la bodega, tipo «Patinador / estibador eléctrico» o «Batería de tracción»); recibe su horómetro (lectura) y sus fallas (OT correctiva) |
| Entrega | **Compras** | Solicitudes de compra ya llenas desde «Pedir a compras»; compras las ve en «Mantenimientos por pedir» |
| Comparte | **Activos** | Los equipos son fichas de activo; el «Tablero de OT» y la autorización de OT con taller externo están en Activos |
| Entrega | **Centro de indicadores** | Alertas y cumplimiento del plan |

## Recuerda

- Registre las lecturas a tiempo: sin ellas el semáforo queda en «Sin datos».
- Cierre cada orden con lectura y repuestos: así se reinicia el conteo y se ve el costo.
- ¿Se dañó algo? «Reportar daño» crea la OT correctiva.
- Use «Pedir a compras» para que la solicitud quede ligada a la rutina.
