# Propósito de EcoGestion

## El problema

La operación de Siamo Servicios estaba repartida en varias herramientas:

* La plataforma OpForce.
* Una aplicación aparte para Compras (Firebase).
* Otra para el armado de pedidos de FEMSA (Indega).
* Hojas de cálculo y correos para los pedidos a TIC, el inventario de equipos y las actas.

Cada herramienta tenía su propio ingreso, su propio diseño y sus propios datos. Nadie veía la empresa completa.

## La solución

**EcoGestion proyecta la empresa en un solo sistema.** Cada persona entra una vez y encuentra su proceso en el lugar que le corresponde. Los indicadores de cada área se calculan con lo que la misma gente registra en su trabajo diario.

## Cómo está ordenada: del macroproceso a la actividad

La plataforma sigue el mapa de procesos de la empresa, del macro al micro. Cada nivel se despliega en el siguiente:

```
Macroproceso   →  Proceso (barra superior)  →  Área (subproceso)          →  Actividad (opción del menú)
Estratégicos       Analítica                     Indicadores, Reportes          Tablero ejecutivo, Modo presentación…
Misionales         Operaciones                   Fluvial, Logística, Transporte, Cargues (FEMSA, SANIMAX), Agrícola
                   Clientes                      INDEGA · FEMSA, SANIMAX       Operación en vivo, Carga SAP…
De apoyo           Compras                       Compras, Proveedores           Nueva solicitud, Órdenes, Envíos a SAP…
                   Gestión humana                Personal, Trámites             Empleados, Radicados…
                   Tecnología                    Mesa de servicios, Proyectos, Biblioteca, Infraestructura
                   Administrativa                Activos, Inventario, Facturación
Plataforma         Sistema                       Seguridad, Datos maestros
```

* **El mapa de procesos** (ícono de ruta en la barra superior) tiene dos vistas:
  * **Ciudad 3D**: cada proceso es un edificio y cada subproceso una sala con muebles que muestran lo que se hace allí. Los clientes son islas con un holograma; sus pedidos viajan por una cinta que pasa frente a Operaciones y llega a «Cliente satisfecho». Atrás y en alto están los estratégicos y la plataforma; al frente, los de apoyo. Las salas que aún no tienen pantallas aparecen en construcción.
  * **Cadena de valor**: estratégicos arriba, misionales en el centro y apoyo abajo.

  En las dos, un clic abre el proceso con sus subprocesos y actividades.
* **El inicio** agrupa los procesos por macroproceso.
* **Cada área tiene su propio inicio** (espacio) con indicadores, alertas y accesos rápidos.

## A quién sirve

| Persona | Qué hace en EcoGestion |
|---|---|
| Gerencia y directores | Tablero ejecutivo, modo presentación para el comité e indicadores por área |
| Operaciones (fluvial, logística, transporte, cargues FEMSA/SANIMAX, agrícola) | Toma de tiempos, control de rutas y cargues, monitores en vivo |
| Operadores de FEMSA (armadores, supervisores, patinadores) | La app Indega en el celular: tomar marbetes, armar, reportar incidencias |
| Cualquier empleado | Pedir productos a Compras, pedir ayuda a TIC, radicar trámites y consultar manuales |
| Compras | Atender solicitudes, cotizar, armar órdenes por proveedor, cerrar con factura y enviar a SAP |
| Gestión humana | Empleados, cargos, turnos, trámites y dotación |
| TIC | Mesa de servicios con tiempos de respuesta, proyectos, biblioteca, inventario de equipos y actas con firma |
| Administrativa | Activos y mantenimientos, inventario, prefacturación |

## Principios

1. **Un solo ingreso y un solo diseño.** Las herramientas que ya funcionaban (Compras e Indega) se trajeron completas y se acomodaron en su proceso.
2. **Cada pantalla explica para qué sirve** con su mini guía. La plataforma enseña mientras se usa.
3. **Los datos se registran una vez.** Por ejemplo, un equipo de cómputo es un activo de la empresa: su hoja de vida está en Activos y su ficha técnica en Infraestructura. No hay dos inventarios.
4. **Medir para mejorar.** Cada área calcula sus indicadores con lo que registra.
5. **Integrar en vez de digitar dos veces.** Las órdenes de compra van a SAP, Indega toma los pedidos y el stock de los archivos de SAP (y avisa solo al Cargue T2 de Transporte) y los correos salen solos.
