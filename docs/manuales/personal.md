# Manual · Personal

> **Proceso:** Gestión Humana › Personal · **Para:** Gestión Humana y nómina. **Código:** `app/Modulos/Personal`
> ([LEEME](../../app/Modulos/Personal/LEEME.md)). Con capturas: «Manual - Personal y solicitudes a TI.pdf».
> Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

Personal es el **maestro de personas** de OpForce: empleados y terceros (contratistas, conductores, auxiliares,
armadores). Casi todos los módulos lo usan.

## Para qué sirve

| | |
|---|---|
| **Personas** | Empleados y terceros con cédula, cargo, jefe y unidad de negocio. |
| **Tablas base** | Cargos, grupos, turnos, meses, periodos de nómina y tipos de documento. |
| **Tarifas** | Lo que se paga a cada grupo de terceros por labor. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Gestión Humana** | Registra y corrige personas, cargos, turnos y documentos |
| **Nómina** | Abre y cierra los periodos de nómina |

## Dónde está

Menú **Gestión Humana › Personal**: Empleados y terceros, Tarifas de empleados, Documentos y, en configuración, Cargos,
Grupos, Turnos, Meses y Periodos de nómina.

## Paso a paso

1. **Buscar** a una persona por nombre o cédula; el lápiz abre sus datos.
2. **Agregar** (el +): cédula sin puntos, nombre, correo, cargo, jefe y unidad de negocio. **Guardar** (o Ctrl + S).
   Con el botón de Excel se cargan muchas a la vez. Al crearla, OpForce le crea su usuario con el rol empleado.
3. **Cargos:** cada cargo dice si maneja personal; los borrados se recuperan en la papelera.
4. **Turnos:** código, tipo y horario.
5. **Periodos de nómina:** fechas desde / hasta, límite para reportar y estado (inactivo, activo, liquidado). Solo el
   periodo ACTIVO recibe reportes.
6. **Documentos:** los tipos de documento que se piden a cada persona.
7. **Tarifas de empleados:** grupos de tarifas por labor.

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa |
|---|---|---|
| Entrega | **Indega** | Armadores, supervisores y demás personal de piso |
| Entrega | **Transporte**, **Cargues**, **Logística** | Conductores, responsables y auxiliares; turnos |
| Entrega | **Agrícola** | Trabajadores y **tarifas de empleados** (costo de cada apuntamiento) |
| Entrega | **Trámites** | El trámite queda a nombre del tercero con la cédula del usuario |
| Entrega | **Dotación** | El empleado que recibe la dotación |
| Entrega | **Activos** e **Infraestructura** | Responsable de cada activo o equipo |
| Recibe | **Solicitudes a TI** | Una solicitud de ingreso crea la persona si no existe; al cerrarse, la activa o la inactiva |
| Recibe | **Indega** | Al registrar personal de piso, se crea o se liga su tercero |

## Recuerda

- Registre a cada persona con su cédula sin puntos y su cargo: es la llave en todos los módulos.
- No duplique personas: busque por cédula antes de crear.
- Deje un solo periodo de nómina activo a la vez.
