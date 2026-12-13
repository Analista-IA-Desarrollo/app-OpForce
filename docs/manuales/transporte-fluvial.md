# Manual · Transporte fluvial

> **Proceso:** Operaciones › Transporte Fluvial · **Para:** patrones y auxiliares de lancha, supervisores fluviales,
> administradores y coordinación. **Código:** dos módulos: `app/Modulos/Fluvial` (viajes registrados y panel) y
> `app/Modulos/ControlFluvial` (mapa, rutas, jornadas de campo y app del celular). Documento técnico:
> [control-fluvial.md](../modulos/control-fluvial.md) · [app de campo](../modulos/fluvial-campo.md).
> Con capturas: «Manual - Transporte fluvial.pdf». Índice: [README](README.md) · [Cómo se conecta todo](como-se-conecta-todo.md).

## Para qué sirve

| | |
|---|---|
| **En el agua** | El patrón cuenta quién sube y baja en cada parada, aun sin señal. |
| **En el mapa** | Zonas de embarque, rutas y el recorrido de cada lancha. |
| **En cifras** | Personas, animales, motos y carga movilizada, horas de motor por embarcación. |

## Quién hace qué

| Quién | Qué hace |
|---|---|
| **Patrón / auxiliar** | Abre la jornada en el celular, cuenta en cada parada, registra novedades y cierra |
| **Supervisor fluvial** | Confirma paradas, aprueba zonas nuevas y pasa las jornadas a Viajes registrados |
| **Administrador** | Mantiene zonas, rutas, parámetros y los celulares autorizados |
| **Coordinación** | Consulta el Panel fluvial y los viajes registrados |

## Dónde está

Menú **Operaciones › Transporte Fluvial**: Panel fluvial, Registrar viaje, Viajes registrados, Mapa del embalse, Rutas y
servicios, Zonas por aprobar, Jornadas de campo, Bandeja del supervisor, App de campo, Celulares de campo, Parámetros y
Mantenimiento de embarcaciones.

## Paso a paso

**En el celular (patrón):**

1. Abra la **App de campo**. Toque su lancha, elija la ruta del día, la tripulación y el **horómetro con foto**; toque
   **Abrir**.
2. En cada parada toque **Contar**: suben y bajan personas, animales, motos y bultos. Al entrar a la zona (geocerca), la
   app propone la parada.
3. Registre novedades (avería, clima, retraso). Si no hay señal, todo se guarda y se sube solo cuando vuelve.
4. Al terminar, horómetro con foto y **cerrar** la jornada. El GPS solo funciona con la jornada abierta.

**En la oficina (supervisor):**

5. **Jornadas de campo:** revise lo que llegó, día por día; toque una fila para ver el recorrido y los conteos. Lo que
   falta (horómetro, paradas sin confirmar) sale en amarillo.
6. **Bandeja del supervisor:** confirme las paradas que el patrón no confirmó (puede elegir la zona) y marque las
   novedades como revisadas.
7. **Zonas por aprobar:** las zonas nuevas que registró la tripulación: **Aprobar**, **Fusionar** (si ya existe) o
   **Rechazar** con motivo.
8. Marque las jornadas listas y toque **Pasar a Viajes registrados**.

**Viajes a mano y consulta:**

9. **Registrar viaje:** para lo que no se registró con la app: lancha, salida, ruta, carga y horómetro al llegar. Si la
   lancha estuvo varada, active **Indisponibilidad** con la causa y las horas.
10. **Viajes registrados:** buscar, revisar y descargar a Excel. **Panel fluvial:** movilizado del periodo, horas de motor
    e indisponibilidad, horas y viajes por embarcación.

**Administrador:** **Mapa del embalse** (zonas con su círculo de geocerca; se crean tocando el mapa o desde Excel),
**Rutas y servicios** (zonas en orden; el código de ruta debe ser el mismo de «Registrar viaje»), **Celulares de campo**
(autorizar o retirar acceso).

## Cómo se conecta con los demás módulos

| Dirección | Con | Qué pasa |
|---|---|---|
| Interna | Control fluvial → Fluvial | Las jornadas del celular pasan a **Viajes registrados** |
| Entrega | **Mantenimiento** | El **horómetro** de cada viaje es una lectura de la embarcación y su motor; la **indisponibilidad** abre un **correctivo** |
| Comparte | **Mantenimiento** | «Mantenimiento de embarcaciones» abre Mantenimiento › Equipos del grupo EMBARCACIONES |
| Comparte | **Paneles operativos** | El Panel fluvial usa la base común de tableros |
| Entrega | **Centro de indicadores** | Movilizado y horas de operación fluvial |

## Recuerda

- Abra la jornada al salir y ciérrela al terminar.
- Sin señal también se trabaja: todo se sube solo cuando vuelve la señal.
- Foto del horómetro al abrir y al cerrar: con él se programa el mantenimiento del motor.
- Supervisor: revise la bandeja a diario y pase las jornadas listas a Viajes registrados.
