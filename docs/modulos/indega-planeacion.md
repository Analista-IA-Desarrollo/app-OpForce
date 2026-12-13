# INDEGA · Planeación que se ajusta sola

Pantalla: **INDEGA › Planeación de capacidad** (`clientes/indega/m/planeacion`). Tiene cuatro pestañas:

| Pestaña | Para qué sirve |
|---|---|
| **Hoy: gente y ruta** | Cuánta gente hace falta para la carga pendiente del turno. Dice a qué zona va cada armador y cuál es su **ruta**, es decir, qué marbetes arma y a qué hora empieza y termina cada uno. El botón **Aplicar asignación** los mueve. |
| **Zonas** | Qué pide cada zona (familia): horas de armado y personas por día, la hora pico y un mapa de calor por hora. También muestra el ritmo medido frente al configurado; el botón **Usar el ritmo medido** lo cambia. |
| **Armadores** | Cómo rinde cada persona: und/h, rendimiento frente al estándar y frente a su zona, aprovechamiento del turno y la zona donde rinde mejor. Se puede abrir el detalle por zona. |
| **Comparar fechas** | Dos periodos lado a lado (bodega, zonas y armadores) con el cambio en %. Atajos: *Hoy vs. ayer*, *7 días* y *30 días*. |

## De dónde salen los números

Todo sale de los **marbetes terminados**. No hay que digitar nada.

- **Tiempo real** de un marbete = duración − pausas. Los marbetes de menos de 1 minuto o sin unidades no cuentan.
- **Und/h** = unidades ÷ horas reales.
- **Rendimiento (vs. estándar)** = tiempo esperado ÷ tiempo real. Usa la misma regla de 3 de cada familia que el resto
  del módulo; 100 % es trabajar justo al ritmo configurado.
- **Vs. su zona** = las und/h de la persona en una zona ÷ las und/h de todos en esa zona. Sirve aunque la zona todavía
  no tenga ritmo configurado.
- **Personas/día de una zona** = horas de armado por día ÷ horas efectivas de una persona (turno − almuerzo − pausas).
- **Personas por hora** (mapa de calor): los minutos de cada marbete se cuentan en la hora en que empezó.
- **Ritmo sugerido** = la mediana de los marbetes sin los atípicos (regla de Tukey). Es la misma medición de
  Configuración › Ritmo medido. Se marca *pocos datos* si hay menos de 10 marbetes.

## Cómo se reparte la gente (pestaña Hoy)

1. **Factor de cada armador por zona**: su rendimiento en esa zona durante los últimos 30 días. Si no hay ritmo
   configurado, se usa *vs. su zona*. Con pocos marbetes el factor se acerca a 1: con 5 marbetes pesa la mitad. Así un
   marbete con suerte no convierte a nadie en «el mejor».
2. **Asignación**: se pone a una persona a la vez en la zona donde más baja el tiempo para terminar. Ese tiempo es
   horas pendientes ÷ suma de los factores de la gente de la zona. Una zona sin nadie va primero.
   - Si la zona actual de la persona queda dentro de un 10 % de la mejor, no se le mueve.
   - Quien tiene un marbete en curso también entra en el reparto. Lo termina y el siguiente lo toma en la zona nueva,
     porque la zona solo decide qué marbete toma después.
3. **Ruta**: la cola de cada zona va en el mismo orden que en el celular: prioridad del camión, Cargue T2 y productos
   prioritarios, sin lo bloqueado. Cada marbete va al armador que se libera primero, y su duración es el tiempo esperado
   ÷ el factor de ese armador.
4. **Aplicar asignación** cambia la zona de cada armador (`RosterServicio::asignar`, motivo «Planeación automática»).
   A cada uno le llega el aviso al celular y queda en la bitácora.

## Cómo llegar poco a poco al máximo

1. En **Zonas**, ponga el ritmo medido donde el configurado esté lejos. Con eso el tiempo esperado, la planeación y la
   ruta quedan bien calculados.
2. En **Hoy**, aplique la asignación al iniciar el turno y cuando cambie la carga.
3. Cambie una sola cosa a la vez: gente por zona, entradas escalonadas según el mapa de calor, o el orden de la cola.
4. En **Comparar fechas**, compare la semana con la anterior. Verde es que mejoró y rojo que empeoró.

## Técnico

- Lógica pura: `Backend/Servicios/Planeacion/AsignacionArmadores.php` (`factor`, `resumir`, `asignar`, `ruta`,
  `comparar`, `cambio`). Pruebas: `Pruebas/PlaneacionAutoTest.php` (7 pruebas).
- Datos: `Backend/Servicios/Planeacion/PlaneacionMedicionServicio.php` (`filas`, `medicion`, `sugerencia`, `aplicar`).
- `GET clientes/indega/n/planeacion?desde&hasta&cdesde&chasta` (fechas en formato `Y-m-d`; cada periodo admite hasta 120
  días). Devuelve el plan de siempre más `sugerencia`, `medicion`, `medicionAntes` y `comparacion`.
- `POST clientes/indega/n/planeacion/aplicar` `{asignaciones: {PERS_ID: FAMI_ID}}` (permiso `indega-operar`).
- **Usar el ritmo medido** llama a la ruta que ya existía, `POST configuracion/ritmos`.
- No crea tablas: todo se calcula a partir de `IDG_MARBETES`.
- Probado en una copia de la simulación con 13 armadores y 133 marbetes:
  - responde en unos 0,8 s;
  - aplicar mueve al armador y su marbete en curso sigue siendo suyo;
  - si se repite, no mueve a nadie;
  - con lo sugerido, las zonas terminan entre 0,35 y 0,78 h.

## Pendiente

- La ruta ordena marbetes. Dentro de cada marbete, el orden de las ubicaciones lo da el picking con escaneo.
- La hora pico cuenta el marbete entero en su hora de inicio. Si hace falta más detalle, se puede repartir por minutos.
