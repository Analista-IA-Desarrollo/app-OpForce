# Indega · Entorno de simulación

Un segundo OpForce, con **su propia base de datos** (`opforce_simulacion`, copia de la real), para ver cómo se comporta
el WMS con un día de trabajo a medias: armadores armando, camiones en el muelle, auditorías, retornos, conteos,
reabastecimiento… y poder tocar cada cosa sin miedo. **Nada de lo que pase aquí llega a la base real.**

| | Real | Simulación |
|---|---|---|
| Contenedor | `app-web-1` | `app-sim-1` |
| Dirección | https://localhost:8443 | https://localhost:8444 |
| Base | `zafora_nueva` | `opforce_simulacion` |
| Cookie de sesión | la normal | `opforce_simulacion_session` (se puede estar en las dos a la vez) |

El puerto 8444 es de la simulación. La copia para los manuales (`scripts/manuales/crear-copia.sh`, contenedor `zafora-manuales`) usa el **8445**, así que las dos pueden estar encendidas a la vez.

El código es el mismo (mismos volúmenes): lo que se cambia en la app se ve en las dos.

## Encender y apagar

```bash
docker compose -f docker-compose.yml -f docker-compose.simulacion.yml up -d sim     # tarda 1–2 min en responder
docker compose -f docker-compose.yml -f docker-compose.simulacion.yml stop sim
```

La base `opforce_simulacion` es una copia de la real. Para empezar desde los datos reales de otro día se borra y se
vuelve a copiar.

Si el comando no aparece en `php artisan list` después de cambiar archivos de `Backend/Comandos`, rehacer el índice de
módulos: `docker exec app-sim-1 php artisan route:cache`.

## Preparar el día

```bash
docker exec app-sim-1 php artisan indega:simular preparar --avance=76
```

Deja el turno (marbetes sin archivar de la bodega 13) como si fuera el 76 % de una jornada de 8 h. Se puede repetir
cuantas veces se quiera: siempre empieza de cero.

1. **Reinicia** el día: marbetes a pendiente; borra citas, manifiestos, auditorías, devoluciones, envases, sesiones,
   conteos, tareas, reabastecimiento, stock y kardex (el kardex es de solo agregar: aquí se vacía con `TRUNCATE`).
2. **Jornada** iniciada hace 6 h 05 min (turno de 8 h).
3. **12 armadores simulados** (cédulas `99000001`…`99000012`) repartidos por familias según lo que tiene cada una.
   Apoyo: los supervisor, patinador, contador, auditor, retornos y montacarguista que ya existen (o uno simulado).
4. **Armado** con los servicios reales (`tomar`, `marcarProducto`, `terminar`) hasta el 76 %, con algunas incidencias
   resueltas por el supervisor. Cada armador queda con un marbete a medias; uno en pausa y otro con una incidencia abierta.
5. **Horas repartidas**: los servicios marcan «ahora», así que después se reparten las horas de cada marbete desde el
   inicio de la jornada según el tiempo esperado de su familia (±25 %). Los movimientos de inventario se hacen con el
   reloj de Laravel puesto en la hora que les toca.
6. Revisiones del supervisor, recogidas del patinador, **auditoría** de la muestra (1 con error corregido).
7. **Inventario**: 32 posiciones de reserva `R-PP-N-PP`, stock inicial de picking para todo el día y de reserva para lo
   que más se pide; consumo de los marbetes armados.
8. **Camiones**: cita para todos; los que se armaron hace rato salieron (manifiesto, cargue, firma, cierre, salida y
   envases); los recién armados están en puerta cargando; algunos en patio; el resto con cita.
9. **Retornos**: los primeros camiones volvieron con devoluciones (algunas ya clasificadas) y envases.
10. **Reabastecimiento** (puntos de mínimo/máximo, tareas, la mayoría hechas), **conteos cíclicos** (la mayoría cuadran;
    algunos para recontar o aprobar) y **tareas de reubicar**.

## Dejarlo andando

```bash
docker exec -it app-sim-1 php artisan indega:simular vivo                 # tiempo real, un paso cada 20 s
docker exec -it app-sim-1 php artisan indega:simular vivo --velocidad=5   # 5 veces más rápido
docker exec app-sim-1 php artisan indega:simular parar                    # desde otra terminal
```

Cada paso escribe lo que pasa («Diana Torres termina M-PET-PERSONAL-056», «Camión SPU700 en puerta: manifiesto 11»…):
los armadores simulados marcan líneas al ritmo esperado de su familia, terminan y toman marbetes, hacen pausas; el
supervisor resuelve incidencias; el auditor audita la muestra; el patinador recoge; los camiones llegan, se cargan y
salen; el contador cuenta; el montacarguista reabastece y reubica; retornos clasifica. Solo mueve a los armadores
simulados: los reales quedan para que alguien los maneje desde el celular.

## Entrar

- **Panel**: https://localhost:8444 con el mismo usuario de siempre (la base es copia de la real).
- **Celular**: `https://<IP-del-equipo>.sslip.io:8444/indega/piso` con la cédula de un armador simulado
  (`99000001`…) o de cualquier persona del piso que ya exista.

## Seguridad

`indega:simular` **se niega a correr** si la base conectada no es `opforce_simulacion` (en `app-web-1` termina con
error sin tocar nada). El contenedor `sim` recibe `DB_DATABASE=opforce_simulacion` por variable de entorno, que gana
sobre el `.env` montado.
