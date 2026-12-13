# Metodología de trabajo

EcoGestion se construye con un método ágil sencillo, basado en Scrum y Kanban: entregas cortas, prioridades acordadas con los dueños de proceso y nada «a medias» en producción.

## Roles

| Rol | Quién | Responsabilidad |
|---|---|---|
| Dueño del producto | Líder de TIC / gerencia | Decide prioridades y acepta lo entregado |
| Dueños de proceso | Líderes de Operaciones, Compras, Gestión Humana… | Piden cambios, explican las reglas y prueban |
| Equipo de desarrollo | Desarrollo TIC | Diseña, programa, prueba, documenta y publica |

## El tablero

Cada pedido es una **historia** en el tablero, con esta forma:

> **Como** analista de compras **quiero** enviar la orden a SAP desde la orden de compra **para** no digitarla dos veces.
> **Criterios de aceptación:** la orden llega a SAP con sus líneas y normas de reparto; si SAP falla, se reintenta y se ve el error; una orden no se envía dos veces.
> **Proceso / módulo:** Compras / Abastecimiento · **Tamaño:** M

Columnas: `Por hacer` → `Listo para empezar` → `En curso` → `En revisión` → `En pruebas con el usuario` → `Terminado`.

* **Listo para empezar** (definición de listo): tiene criterios de aceptación, el dueño de proceso los aprobó, se sabe en qué módulo va y no depende de algo bloqueado.
* **Terminado** (definición de terminado): ver [reglas y convenciones § 9](reglas-y-convenciones.md#9-definición-de-terminado).
* **Errores**: se registran como historia, con el tipo «error», los pasos para reproducirlo y una captura.

## Ciclo de dos semanas

| Momento | Duración | Qué se hace |
|---|---|---|
| Planeación (día 1) | 1 h | Se escogen las historias del ciclo según prioridad y capacidad |
| Seguimiento diario | 15 min | Qué hice, qué haré, qué me bloquea |
| Revisión (último día) | 1 h | Demostración a los dueños de proceso con datos reales; aceptan o piden ajustes |
| Retrospectiva (último día) | 30 min | Qué mejorar en la forma de trabajar |
| Publicación | — | Lo aceptado se publica (ver abajo) |

## De la idea a producción

```
historia ─► rama feature/<modulo>-<desc> ─► desarrollo local (Docker) ─► revisión de código
   ─► develop ─► ambiente QA (docker-compose-qa.yml) ─► prueba del dueño de proceso
   ─► main + etiqueta de versión ─► producción (docker-compose-prod.yml) ─► verificación
```

1. **Rama** desde `develop`: `feature/compras-envio-sap`.
2. **Desarrollo** siguiendo las reglas. Si es un módulo nuevo, se empieza copiando `docs/plantilla-modulo/`.
3. **Revisión de código** por otra persona: estructura, permisos, seguridad, textos y documentación.
4. **QA**: el dueño de proceso prueba con datos parecidos a los reales.
5. **Publicación**: según [despliegue](../04-operacion/despliegue.md), con respaldo previo de la base de datos.
6. **Verificación**: las comprobaciones de la tabla final de despliegue, y que el usuario confirme.

## Versiones

* El número de versión está en `config/app.php` (`version`) y se ve en el pie de página.
* Formato: `v<mayor>.<año>.<mes>.<día>`, por ejemplo `v11.2025.11.26`. El número mayor sube cuando cambia algo de fondo, como una reorganización o una nueva versión de Laravel.
* Cada publicación lleva una etiqueta en git y una entrada en el registro de cambios: qué cambió para el usuario, qué se corrigió y qué pasos de actualización hay.

## Prioridades

1. **Errores que detienen la operación** (no se puede registrar un viaje, cargue o compra): se atienden el mismo día, en una rama `fix/` directo desde `main`.
2. **Errores con alternativa**: en el siguiente ciclo.
3. **Mejoras pedidas por los procesos**: según el valor para el negocio y lo que cuestan.
4. **Deuda técnica**: alrededor del 20 % de cada ciclo (ver los pendientes en [estado](../04-operacion/estado.md)).

## Para vender el software a otros clientes

Mientras no exista separación por empresa en una sola instalación ([decisión 10](../02-arquitectura/decisiones.md#10-una-instalación-por-cliente-sin-multiempresa)):

* Cada cliente tiene su propia instalación: su Docker, su base y su `.env`, con su marca (`ECO_BRAND`, `ECO_COMPANY`) y su logo.
* Los módulos que no compra se quitan de su menú en `config/areas.php` y sus permisos no se asignan.
* Lo específico de un cliente va en `app/Modulos/Clientes/<Cliente>/`, nunca mezclado con el núcleo.
* Toda mejora general se hace en el núcleo o en el módulo, y llega a todos los clientes en la siguiente versión.
