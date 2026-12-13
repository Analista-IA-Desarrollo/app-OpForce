# Tecnología: TIC e Infraestructura

El proceso **Tecnología** tiene cuatro áreas: Mesa de servicios, Proyectos TIC, Manuales y guías (biblioteca) e Infraestructura.

## Mesa de servicios

Cualquier empleado **pide ayuda a TIC** desde *Tecnología → Mesa de servicios → Pedir ayuda*. Puede pedir:

* soporte;
* accesos;
* un equipo;
* un manual;
* un desarrollo nuevo.

Indica el tipo, la descripción, el proceso, la prioridad y, si quiere, un adjunto.

| Estado | Significa |
|---|---|
| Nueva | Recién creada |
| Asignada | Ya tiene responsable en TIC |
| En curso | TIC está trabajando en ella |
| En espera | Espera respuesta del solicitante o de un tercero |
| Resuelta | TIC la dio por resuelta; el solicitante la califica de 1 a 5 |
| Cerrada | Calificada o cerrada por TIC |
| Cancelada | No procede |

### Tiempos de respuesta (ANS)

* **Horas hábiles**: lunes a viernes de 7:00 a 17:00.
* **Tiempo de cada categoría**: lo definen las horas de respuesta y de solución en *Categorías y tiempos*.
* **Efecto de la prioridad**: el tiempo se multiplica por un factor según la prioridad.
* **Primera respuesta**: la marca la primera nota pública de TIC.
* **Semáforo**:
  * verde: a tiempo;
  * amarillo: menos del 25 % del tiempo restante;
  * rojo: vencida.

En el **tablero de la mesa** las solicitudes se mueven entre estados arrastrando la tarjeta. Las notas internas no las ve el solicitante.

## Proyectos TIC

* **Portafolio por fase**: idea, análisis, desarrollo, pruebas, implementación, cerrado y pausado.
* **Prioridad, responsable, patrocinador y fechas** de cada proyecto.
* **Tareas**: el avance es el porcentaje de tareas hechas.
* **Desde la mesa**: una solicitud de tipo «desarrollo nuevo» se puede **convertir en proyecto**. El solicitante ve la relación.

## Manuales y guías

Biblioteca de manuales, guías rápidas, preguntas frecuentes y políticas por proceso:

* El texto se escribe con formato sencillo (títulos, listas, negritas) y tiene vista previa.
* Se puede adjuntar un archivo (PDF, video, Office).
* Cuenta las lecturas y muestra los artículos más leídos.
* Las **mini guías** de cada pantalla enlazan aquí.

## Infraestructura

### Equipos

* **Los equipos de TI son activos de la empresa**: se guardan en `ACTIVOS_FICHAS`, en un grupo marcado como tecnológico.
* **Ficha técnica (`INFRA_ESPECIFICACIONES`)**:
  * tipo de equipo;
  * procesador, RAM y almacenamiento;
  * sistema operativo;
  * nombre en red, IP y MAC;
  * IMEI y línea;
  * licencias;
  * estado técnico.
* No hay un inventario aparte: el mismo equipo se ve en *Administrativa → Activos*, con su hoja de vida y sus mantenimientos.
* La vista tiene tarjetas y tabla, filtros por tipo y búsqueda por código, serial, persona o IP.

### Actas

* **Tipos**: entrega, devolución, traslado y baja.
* **Pasos**:
  1. Elegir el tipo.
  2. Buscar a la persona por nombre o cédula.
  3. Marcar los equipos con su estado físico y accesorios.
  4. Crear el acta.
* **Firma** en pantalla, con el dedo o el mouse: quien recibe y TIC.
* **Al firmar**:
  * en entrega y traslado, el equipo queda a cargo de la persona;
  * en devolución, queda disponible;
  * en baja, sale del inventario.
* **PDF** con membrete y las dos firmas.

## Código y permisos

* `app/Modulos/Tecnologia/Tic/`:
  * `Services/MesaServicios.php`: estados, prioridades, ANS, métricas
  * Controladores: `Solicitudes`, `Mesa`, `Proyectos`, `Conocimiento`
* `app/Modulos/Tecnologia/Infraestructura/`:
  * `Services/Infraestructura.php`: grupo TI, consecutivo TI-0001, aplicar actas
  * Controladores: `Equipos`, `Actas`
* Tablas: `TIC_CATEGORIAS`, `TIC_SOLICITUDES`, `TIC_SOLICITUDES_NOTAS`, `TIC_PROYECTOS`, `TIC_PROYECTOS_TAREAS`, `TIC_ARTICULOS`, `INFRA_ESPECIFICACIONES`, `INFRA_ACTAS`, `INFRA_ACTAS_ITEMS`.
* Permisos:
  * `tic-solicitar`: todos los roles
  * `tic-gestionar`: agentes de TIC
  * `tic-admin`: categorías
  * `infra-ver`, `infra-gestionar`
