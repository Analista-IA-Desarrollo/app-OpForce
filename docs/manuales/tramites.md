# Manual · Trámites

> **Proceso:** Gestión Humana › Trámites · **Para:** cualquier empleado (solicitante), autorizadores y administrador.
> **Código:** `app/Modulos/Tramites` ([LEEME](../../app/Modulos/Tramites/LEEME.md)).
> Con capturas: «Manual - Trámites.pdf». Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

## Para qué sirve

| | |
|---|---|
| **Radicar** | Solicitudes internas (permisos, incapacidades, anticipos, inspecciones, checklist…) en un formulario. |
| **Seguir** | En qué fase va y su fecha límite (ANS). |
| **Autorizar** | Solo el autorizador definido aprueba o rechaza cada fase. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Solicitante** | Radica el trámite y llena su fase |
| **Autorizador** | Aprueba o rechaza la fase que le toca |
| **Administrador** | Crea los trámites, sus fases, campos, datos y autorizadores |

## Dónde está

Menú **Gestión Humana › Trámites**: Radicados y, en configuración, Tipos de trámite, Fases, Campos, Autorizadores y Datos.

## Paso a paso

1. **Radicados** › **Crear Nuevo**: elija el trámite (solo ve los de su rol) y **Iniciar Registro**. Queda a su nombre.
2. **Llene su fase:** arriba las fases (la suya resaltada con su fecha límite), abajo los campos (los * son
   obligatorios). **Guardar** pasa a la siguiente fase.
3. **Espere la autorización:** la fase actual en verde (a tiempo) o rojo (vencida).
4. **Autorizador:** abra el trámite, elija APROBADO o RECHAZADO, escriba observaciones y guarde. Si rechaza, vuelve a la
   fase anterior.
5. **Consulte el trámite finalizado:** todas las fases, quién las llenó, fechas y ANS.
6. **Administrador:** arma las fases (nombre, orden, días de ANS, si requiere autorización, rol), los campos (un campo
   decisivo como «Decisión = APROBADO» define si se aprueba) y los autorizadores por fase.

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa |
|---|---|---|
| Recibe | **Personal** | El solicitante es el tercero con la cédula del usuario; el autorizador debe tener usuario con la misma cédula |
| Entrega | **Mantenimiento** | Al finalizar un **checklist de montacargas**, su horómetro entra como lectura del montacargas |

## Recuerda

- Cada fase tiene una fecha límite (ANS): verde a tiempo, rojo vencida.
- Las fases con autorización solo las aprueba la persona definida.
- Un rechazo devuelve el trámite a la fase anterior.
