# Manual · Cargue y descargue (Logística)

> **Proceso:** Operaciones › Cargue y Descargue · **Para:** controladores de andén, supervisores de operación y
> coordinación. **Código:** `app/Modulos/Logistica` ([LEEME](../../app/Modulos/Logistica/LEEME.md)).
> Con capturas: «Manual - Cargue y descargue.pdf». Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

## Para qué sirve

| | |
|---|---|
| **Cronometrar** | Inicio y fin de cada cargue o descargue en el andén, con un clic. |
| **Monitorear** | Los servicios en curso en vivo, con su semáforo contra la meta. |
| **Medir** | Viajes a tiempo, con retraso y promedio por turno y por destino. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Controlador de andén** | Agrega a los auxiliares del turno, inicia y detiene el cronómetro de cada vehículo |
| **Supervisor de operación** | Sigue el monitor en vivo y corrige registros |
| **Coordinación** | Revisa el panel logístico y el cumplimiento de la meta |

## Dónde está

Menú **Operaciones › Cargue y Descargue**: Panel logístico, Monitor en vivo, Registrar servicio y Servicios registrados.

## Paso a paso

1. **Preparar el turno** (Registrar servicio): elija la empresa y la fecha, busque a cada auxiliar y tóquelo con «+».
   **Iniciar turno** arranca a todos a la vez.
2. **Cronometrar cada vehículo:** andén y placa; cargue o descargue; origen y destino (de la lista de FEMSA).
   ▶️ al empezar, ⏹️ al terminar (🔄 reinicia, 🗑️ borra). Los minutos se comparan con la meta: 🟢 a tiempo, 🔴 con retraso.
3. **Monitor en vivo** (supervisor): cada vehículo en el andén con su barra de progreso y los tiempos por turno (mínimo,
   promedio, mediana, máximo). Ideal en pantalla completa en un televisor.
4. **Panel logístico** (coordinación): elija el periodo; viajes a tiempo y con retraso, tiempo promedio, viajes por
   turno y por destino.
5. **Servicios registrados:** buscar por empleado, placa o destino, corregir y descargar a Excel.

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa |
|---|---|---|
| Recibe | **Personal** | Auxiliares (terceros) y turnos |
| Comparte | **Transporte terrestre** | La misma lista de orígenes y destinos de FEMSA (parámetro `ORIGENES_DESTINOS_FEMSA`) |
| Entrega | **Centro de indicadores** y **Reportes** | Tiempos y cumplimiento de cargue y descargue |
| Comparte | **Paneles operativos** | El panel logístico usa la misma base de tableros que los demás paneles |
| — | **Indega** | **Sin conexión por código.** Indega ya mide patio, puerta y cargue y marca el ingreso y la salida en el Cargue T2. Si este módulo se usa también para FEMSA, es doble digitación (decisión pendiente con operación) |

## Recuerda

- Toque ▶️ cuando el vehículo empieza a cargar o descargar, no antes.
- No olvide ⏹️ al terminar: un servicio sin fin sigue sumando minutos.
- La meta de minutos la define la empresa: verde a tiempo, rojo con retraso.
- Deje el monitor en vivo abierto para todo el equipo.
