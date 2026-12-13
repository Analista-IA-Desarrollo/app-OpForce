# Mantenimiento · Biblioteca de planes

> **Valores típicos de fabricante; ajústelos al manual de cada equipo.** Son un punto de partida (manuales generales de Yamaha, Mercury, Suzuki, Cummins, John Deere, Stihl, Husqvarna, Toyota, HP, Carrier…) y dependen de la condición de uso (agua con sedimento, polvo, carga). Todo se edita en *Mantenimiento → Biblioteca*.

## Cómo funciona

* Cada **tipo de equipo** (`MTTO_TIPOS`) trae un medidor (horas, km o ninguno), un prefijo de código, la vida útil típica y las especificaciones que se piden al registrarlo.
* Cada **rutina** (`MTTO_PLANES` sin equipo = plantilla) se dispara por horas, km o días, **lo que ocurra primero**. «Próximo» empieza cuando falta la antelación indicada (si no se indica: 10 % del intervalo).
* Al registrar un equipo, sus plantillas se copian como rutinas propias (`MTPL_ORIGENID` = plantilla) con la fecha y lectura del último mantenimiento («no sé» = desde hoy y la lectura actual; si el equipo se compró hace menos de un año, desde la compra).
* `php artisan mantenimiento:biblioteca` crea lo que falte por **clave estable** (`MTTI_CLAVE`, `MTPL_CLAVE`); nunca pisa lo que alguien editó ni revive lo que se borró. Con `--actualizar` refresca solo las plantillas que nadie ha tocado. La migración la ejecuta sola.
* Los datos están en `app/Modulos/Administrativa/Mantenimiento/Support/BibliotecaDatos.php`.

## Embarcación (casco y dotación) (`embarcacion`)

Lancha, bote o planchón. Sus motores se registran aparte como equipos hijos. Grupo **EMBARCACIONES** · medidor **HORAS** · código **EMB-01…** · vida útil típica 20 años.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Inspección de casco y estructura | INSPECCION | 180 días | 10 % | Revisar casco en seco: golpes, fisuras, corrosión y remaches; Revisar soldaduras y refuerzos del espejo de popa; Limpiar y revisar sentina; probar bomba de achique; Revisar barandas, bancas, toldo y defensas; Revisar luces de navegación y sistema eléctrico | Sellante marino (1 UND) |
| Chalecos salvavidas, extintor y botiquín | INSPECCION | 365 días | 30 días | Contar y revisar chalecos salvavidas (uno por persona más tripulación); Recargar o cambiar extintor y anotar fecha de vencimiento; Reponer botiquín; Revisar aro salvavidas, cabos y ancla | Recarga de extintor (1 UND); Chaleco salvavidas (reposición) (1 UND) |
| Matrícula, patente y certificados de navegación | LEGAL | 365 días | 45 días | Verificar vigencia de matrícula y patente de navegación; Renovar certificado de seguridad / inspección de la autoridad fluvial; Actualizar pólizas; Subir los documentos a la hoja de vida | — |

## Motor fuera de borda 4 tiempos (`motor-fb-4t`)

Yamaha, Suzuki, Mercury, Honda 4T. Horómetro del motor o de la embarcación. Grupo **MOTORES** · medidor **HORAS** · código **MOT-01…** · vida útil típica 10 años / 6.000 h.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Inspección general | INSPECCION | 50 h | 5 h | Revisar fugas de aceite y combustible; Revisar chorro testigo de refrigeración; Revisar hélice (golpes) y pasador; Revisar ánodos, cables y mandos; Lavar con agua dulce el circuito de refrigeración | — |
| Cambio de aceite de motor y filtro | PREVENTIVO | 100 h o 365 días | 10 h / 30 días | Calentar el motor y drenar el aceite; Cambiar filtro de aceite y empaque del tapón; Llenar con aceite 4T marino (10W-30 / 10W-40 FC-W) al nivel; Revisar fugas y anotar horómetro | Aceite 4T marino 10W-30 FC-W (4 CUARTO); Filtro de aceite (1 UND); Empaque tapón de drenaje (1 UND) |
| Cambio de aceite de pata (cola) | PREVENTIVO | 100 h o 365 días | 10 h | Drenar aceite de la caja de engranajes; Revisar si sale lechoso (entrada de agua) o con limallas; Llenar desde abajo con aceite de transmisión marina hasta que rebose arriba; Cambiar empaques de tapones | Aceite de pata (gear oil) SAE 90 (1 CUARTO); Empaques de tapones de pata (2 UND) |
| Cambio de filtros de combustible | PREVENTIVO | 200 h o 365 días | 20 h | Cambiar filtro separador de agua; Cambiar filtro de combustible del motor; Revisar mangueras, pera de cebado y abrazaderas | Filtro separador de agua (1 UND); Filtro de combustible (1 UND) |
| Cambio de impeller de bomba de agua | PREVENTIVO | 300 h o 365 días | 30 h | Bajar la pata y abrir la bomba de agua; Cambiar impeller, empaques y placa si está rayada; Probar chorro testigo con el motor en marcha | Kit impeller bomba de agua (1 KIT) |
| Cambio de bujías | PREVENTIVO | 300 h | 30 h | Cambiar bujías con la calibración del manual; Revisar cables y capuchones | Bujía según manual (4 UND) |
| Cambio de ánodos de sacrificio | PREVENTIVO | 365 días | 30 días | Revisar ánodos; cambiar si tienen menos de la mitad; No pintar los ánodos | Ánodo de sacrificio (2 UND) |

## Motor fuera de borda 2 tiempos (`motor-fb-2t`)

Yamaha Enduro, Mercury, Suzuki 2T (mezcla aceite-gasolina). Grupo **MOTORES** · medidor **HORAS** · código **MOT-01…** · vida útil típica 8 años / 4.000 h.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Inspección general | INSPECCION | 50 h | 5 h | Revisar chorro testigo y fugas; Revisar hélice y pasador; Revisar mezcla (proporción) y estado del tanque; Lavar con agua dulce | — |
| Cambio de aceite de pata (cola) | PREVENTIVO | 100 h o 365 días | 10 h | Drenar y revisar el aceite de la pata; Llenar con aceite de transmisión marina; Cambiar empaques de tapones | Aceite de pata (gear oil) SAE 90 (1 CUARTO); Empaques de tapones de pata (2 UND) |
| Cambio de bujías | PREVENTIVO | 100 h | 10 h | Cambiar bujías; Revisar carbonilla (mezcla muy rica o aceite inadecuado) | Bujía según manual (2 UND) |
| Filtro de combustible y carburación | PREVENTIVO | 200 h o 365 días | 20 h | Cambiar filtro de combustible; Limpiar carburadores y calibrar ralentí; Revisar mangueras y pera de cebado | Filtro de combustible (1 UND) |
| Cambio de impeller de bomba de agua | PREVENTIVO | 300 h o 365 días | 30 h | Cambiar impeller y empaques; Probar chorro testigo | Kit impeller bomba de agua (1 KIT) |
| Cambio de ánodos de sacrificio | PREVENTIVO | 365 días | 30 días | Revisar y cambiar ánodos gastados | Ánodo de sacrificio (2 UND) |

## Motor interno / centro diésel (`motor-interno-diesel`)

Motor estacionario o intraborda diésel (Cummins, Perkins, Yanmar, Volvo Penta). Grupo **MOTORES** · medidor **HORAS** · código **MOT-01…** · vida útil típica 15 años / 20.000 h.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Inspección general | INSPECCION | 50 h | 5 h | Revisar niveles de aceite y refrigerante; Revisar fugas, mangueras y abrazaderas; Drenar agua del separador; Revisar baterías y bornes | — |
| Cambio de aceite y filtro de aceite | PREVENTIVO | 250 h o 365 días | 25 h / 30 días | Drenar aceite en caliente; Cambiar filtro de aceite; Llenar con aceite 15W-40 CI-4/CK-4 al nivel; Anotar horómetro | Aceite 15W-40 diésel (2 GALON); Filtro de aceite (1 UND) |
| Cambio de filtros de combustible | PREVENTIVO | 500 h | 50 h | Cambiar filtro primario (separador) y secundario; Purgar el sistema de combustible | Filtro de combustible primario / separador (1 UND); Filtro de combustible secundario (1 UND) |
| Cambio de filtro de aire | PREVENTIVO | 500 h | 50 h | Cambiar filtro de aire; Revisar ductos de admisión | Filtro de aire (1 UND) |
| Cambio de correas y revisión de tensores | PREVENTIVO | 1.000 h | 100 h | Cambiar correas del alternador y bomba; Revisar tensores y poleas | Juego de correas (1 JUEGO) |
| Cambio de refrigerante | PREVENTIVO | 2.000 h o 730 días | 30 días | Drenar y lavar el sistema; Llenar con refrigerante de larga duración; Revisar termostato, mangueras e intercambiador | Refrigerante larga duración (2 GALON) |

## Bus / buseta diésel (`bus-diesel`)

Vehículo de transporte de personal. Kilómetros desde tanqueos y reportes de ruta. Grupo **VEHICULOS** · medidor **KM** · código **BUS-01…** · vida útil típica 15 años / 1.000.000 km.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Cambio de aceite de motor y filtro | PREVENTIVO | 10.000 km o 180 días | 1.000 km / 15 días | Cambiar aceite 15W-40 y filtro de aceite; Revisar niveles (refrigerante, frenos, dirección); Revisar fugas y anotar kilometraje | Aceite 15W-40 diésel (4 GALON); Filtro de aceite (1 UND) |
| Rotación y revisión de llantas | PREVENTIVO | 10.000 km | 1.000 km | Rotar llantas; Medir profundidad de labrado (mínimo legal 1,6 mm); Calibrar presión; Revisar repuesto | — |
| Alineación y balanceo | PREVENTIVO | 10.000 km | 1.000 km | Alinear dirección; Balancear llantas; Revisar terminales y suspensión | — |
| Cambio de filtros de aire y combustible | PREVENTIVO | 20.000 km o 365 días | 2.000 km | Cambiar filtro de aire; Cambiar filtro de combustible y separador; Purgar sistema | Filtro de aire (1 UND); Filtro de combustible (1 UND); Filtro separador de agua (1 UND) |
| Revisión de frenos | PREVENTIVO | 20.000 km o 180 días | 2.000 km | Medir pastillas/bandas y discos/campanas; Revisar líquido o sistema de aire; Revisar freno de parqueo; Prueba de frenado | Pastillas o bandas de freno (si aplica) (1 JUEGO) |
| Renovación del SOAT | LEGAL | 365 días | 30 días | Comprar SOAT antes del vencimiento; Subir el documento a la hoja de vida | — |
| Revisión técnico-mecánica y de gases | LEGAL | 365 días | 30 días | Revisar luces, frenos, llantas y emisiones antes de ir al CDA; Presentar en el CDA; Subir el certificado a la hoja de vida | — |
| Recarga de extintor y botiquín | INSPECCION | 365 días | 30 días | Recargar extintor; Revisar kit de carretera y botiquín | Recarga de extintor (1 UND) |

## Camioneta / automóvil (`vehiculo-liviano`)

Vehículo liviano a gasolina o diésel. Grupo **VEHICULOS** · medidor **KM** · código **VEH-01…** · vida útil típica 10 años / 300.000 km.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Cambio de aceite y filtro | PREVENTIVO | 5.000 km o 180 días | 500 km / 15 días | Cambiar aceite y filtro de aceite; Revisar niveles y fugas | Aceite de motor según manual (5 CUARTO); Filtro de aceite (1 UND) |
| Rotación, alineación y balanceo | PREVENTIVO | 10.000 km | 1.000 km | Rotar, alinear y balancear; Revisar labrado y presión | — |
| Filtros de aire, combustible y cabina | PREVENTIVO | 20.000 km o 365 días | 2.000 km | Cambiar filtro de aire; Cambiar filtro de combustible; Cambiar filtro de cabina | Filtro de aire (1 UND); Filtro de combustible (1 UND); Filtro de cabina (1 UND) |
| Revisión de frenos | PREVENTIVO | 20.000 km | 2.000 km | Medir pastillas y discos; Revisar líquido de frenos (cambiar cada 2 años) | — |
| Renovación del SOAT | LEGAL | 365 días | 30 días | Comprar SOAT; Subir el documento a la hoja de vida | — |
| Revisión técnico-mecánica | LEGAL | 365 días | 30 días | Presentar en el CDA; Subir el certificado a la hoja de vida | — |

## Motocicleta (`moto`)

Moto de mensajería o supervisión. Grupo **VEHICULOS** · medidor **KM** · código **MTO-01…** · vida útil típica 6 años / 100.000 km.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Cambio de aceite | PREVENTIVO | 2.500 km o 120 días | 250 km | Cambiar aceite 4T (y filtro si tiene); Revisar fugas | Aceite 4T moto 20W-50 (1 CUARTO) |
| Kit de arrastre, frenos y llantas | PREVENTIVO | 5.000 km | 500 km | Lubricar y tensionar cadena; Revisar piñones y cadena; Revisar frenos y llantas; Revisar luces y pito | Lubricante de cadena (1 UND) |
| Sincronización (bujía y filtro de aire) | PREVENTIVO | 10.000 km | 1.000 km | Cambiar bujía; Cambiar o limpiar filtro de aire; Calibrar válvulas y carburación | Bujía (1 UND); Filtro de aire (1 UND) |
| SOAT y técnico-mecánica | LEGAL | 365 días | 30 días | Renovar SOAT; Revisión técnico-mecánica si aplica; Subir documentos | — |

## Montacargas de combustión (`montacargas-combustion`)

A gas, gasolina o diésel. Horas desde el checklist preoperacional. Grupo **MONTACARGAS** · medidor **HORAS** · código **MON-01…** · vida útil típica 10 años / 15.000 h.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Inspección preoperacional diaria *(inactiva por defecto)* — Se hace con el checklist preoperacional del trámite. Actívela solo si quiere una OT diaria. | INSPECCION | 1 días | 0 días | Niveles de aceite, refrigerante e hidráulico; Frenos, pito, luces y alarma de reversa; Horquillas, cadenas y mástil; Llantas y fugas | — |
| Servicio de 250 horas | PREVENTIVO | 250 h o 90 días | 25 h | Cambiar aceite de motor y filtro; Limpiar filtro de aire; Engrasar mástil, cadenas y pivotes; Revisar frenos, dirección y llantas | Aceite de motor 15W-40 (1 GALON); Filtro de aceite (1 UND) |
| Servicio de 500 horas | PREVENTIVO | 500 h | 50 h | Todo lo del servicio de 250 h; Cambiar filtro de aire y de combustible; Revisar bujías / inyección y encendido; Ajustar cadenas del mástil | Filtro de aire (1 UND); Filtro de combustible (1 UND) |
| Servicio de 1000 horas | PREVENTIVO | 1.000 h | 100 h | Todo lo del servicio de 500 h; Cambiar aceite de transmisión y diferencial; Revisar frenos a fondo; Cambiar refrigerante si corresponde | Aceite de transmisión (2 GALON) |
| Cambio de aceite hidráulico y filtro | PREVENTIVO | 2.000 h o 730 días | 200 h | Drenar aceite hidráulico; Cambiar filtro hidráulico y de retorno; Revisar mangueras y cilindros | Aceite hidráulico ISO 32/46 (5 GALON); Filtro hidráulico (1 UND) |

## Montacargas eléctrico (`montacargas-electrico`)

Con batería de tracción. Grupo **MONTACARGAS** · medidor **HORAS** · código **MON-01…** · vida útil típica 10 años / 15.000 h.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Revisión semanal de batería | INSPECCION | 7 días | 1 días | Revisar nivel de electrolito y completar con agua desmineralizada; Limpiar bornes y tapas; Revisar cables y conector; Anotar densidad o voltaje | Agua desmineralizada (1 GALON) |
| Servicio de 500 horas | PREVENTIVO | 500 h o 180 días | 50 h | Revisar motores de tracción e hidráulico (carbones); Engrasar mástil, cadenas y pivotes; Revisar frenos, dirección y llantas; Revisar controlador y contactores | Grasa multipropósito (1 UND) |
| Cambio de aceite hidráulico | PREVENTIVO | 2.000 h o 730 días | 200 h | Cambiar aceite y filtro hidráulico; Revisar mangueras y cilindros | Aceite hidráulico ISO 32 (4 GALON); Filtro hidráulico (1 UND) |

## Tractor agrícola (`tractor`)

John Deere, Massey Ferguson, New Holland… Horas desde los apuntamientos. Grupo **MAQUINARIA AGRICOLA** · medidor **HORAS** · código **TRA-01…** · vida útil típica 15 años / 12.000 h.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Engrase general | PREVENTIVO | 50 h | 5 h | Engrasar todos los puntos (ejes, pivotes, crucetas, tercer punto); Revisar niveles y presión de llantas; Limpiar radiador y prefiltro | Grasa de litio EP2 (1 UND) |
| Cambio de aceite de motor y filtro | PREVENTIVO | 250 h o 365 días | 25 h | Cambiar aceite 15W-40 y filtro; Revisar correas y mangueras | Aceite 15W-40 diésel (3 GALON); Filtro de aceite (1 UND) |
| Cambio de filtros de combustible y aire | PREVENTIVO | 500 h | 50 h | Cambiar filtros de combustible y purgar; Cambiar filtro de aire (primario; secundario cada 2 cambios) | Filtro de combustible (2 UND); Filtro de aire primario (1 UND) |
| Aceite de transmisión/hidráulico y filtro | PREVENTIVO | 1.000 h o 730 días | 100 h | Cambiar aceite de transmisión-hidráulico (tipo Hy-Gard / UTTO); Cambiar filtro hidráulico; Revisar aceite de mandos finales y eje delantero | Aceite hidráulico-transmisión UTTO (10 GALON); Filtro hidráulico (1 UND) |

## Guadaña 2 tiempos (`guadana-2t`)

Stihl FS, Husqvarna, Echo. Cada guadaña con su código (GUA-01…). Horas desde el apuntamiento. Grupo **HERRAMIENTA MENOR** · medidor **HORAS** · código **GUA-01…** · vida útil típica 3 años / 1.500 h.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Limpieza de filtro de aire | PREVENTIVO | 10 h | 2 h | Limpiar filtro de aire (soplar o lavar); Limpiar aletas del cilindro y rejilla del arranque | — |
| Cuchilla / cabezal de nylon — O antes si se ve desgaste. | PREVENTIVO | 25 h | 3 h | Afilar o cambiar cuchilla; Cambiar nylon o cabezal si está gastado; Revisar protector | Nylon para guadaña (1 UND) |
| Engrase del cabezal (caja de engranajes) | PREVENTIVO | 25 h | 3 h | Engrasar la caja de engranajes del cabezal; Revisar juego del eje | Grasa para engranajes de guadaña (1 UND) |
| Cambio de bujía | PREVENTIVO | 50 h | 5 h | Cambiar bujía y calibrar; Revisar carbonilla del escape | Bujía para guadaña (1 UND) |
| Revisión general | PREVENTIVO | 100 h o 180 días | 10 h | Cambiar filtro de combustible (chupador); Limpiar carburador y calibrar; Revisar arranque, cuerda y resortes; Revisar arnés, manillar y tornillería | Filtro de combustible (chupador) (1 UND); Filtro de aire (1 UND) |

## Motobomba (`motobomba`)

Bomba de agua con motor a gasolina o diésel (riego, achique). Grupo **MAQUINARIA AGRICOLA** · medidor **HORAS** · código **MBO-01…** · vida útil típica 8 años / 5.000 h.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Cambio de aceite del motor | PREVENTIVO | 100 h o 180 días | 10 h | Cambiar aceite (SAE 30 / 10W-30); Limpiar filtro de aire | Aceite 4T SAE 30 (1 CUARTO) |
| Bujía, filtros y sello mecánico | PREVENTIVO | 300 h o 365 días | 30 h | Cambiar bujía y filtro de aire; Revisar impulsor y sello mecánico (goteo); Revisar mangueras, válvula de pie y empaques | Bujía (1 UND); Filtro de aire (1 UND) |

## Planta eléctrica (`planta-electrica`)

Generador diésel o gasolina de respaldo. Grupo **INSTALACIONES** · medidor **HORAS** · código **PEL-01…** · vida útil típica 15 años / 20.000 h.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Prueba en vacío | INSPECCION | 30 días | 5 días | Encender 15-30 minutos sin carga; Revisar voltaje y frecuencia; Revisar niveles, fugas y batería; Anotar horómetro | — |
| Cambio de aceite y filtros | PREVENTIVO | 250 h o 365 días | 25 h / 30 días | Cambiar aceite y filtro de aceite; Cambiar filtro de combustible; Revisar filtro de aire; Revisar refrigerante y correas | Aceite 15W-40 (2 GALON); Filtro de aceite (1 UND); Filtro de combustible (1 UND) |
| Prueba con carga y transferencia | INSPECCION | 180 días | 15 días | Probar transferencia automática; Operar con carga 1 hora; Revisar conexiones y tablero | — |

## Computador de escritorio (`computador`)

Equipo de cómputo de puesto de trabajo. Grupo **TI** · medidor **NINGUNO** · código **PC-01…** · vida útil típica 5 años.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Limpieza y revisión física | PREVENTIVO | 180 días | 15 días | Limpiar interior (polvo) y ventiladores; Revisar temperatura y estado del disco (SMART); Revisar cables, teclado y mouse | Aire comprimido / limpiador (1 UND) |
| Respaldo de información | INSPECCION | 30 días | 5 días | Verificar copia de seguridad (OneDrive / servidor); Probar restaurar un archivo | — |
| Actualizaciones de sistema y antivirus | INSPECCION | 30 días | 5 días | Instalar actualizaciones del sistema operativo; Verificar antivirus actualizado; Revisar programas no autorizados | — |

## Portátil (`portatil`)

Computador portátil. Grupo **TI** · medidor **NINGUNO** · código **POR-01…** · vida útil típica 4 años.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Limpieza y revisión física | PREVENTIVO | 180 días | 15 días | Limpiar ventilación y teclado; Revisar batería (ciclos y salud) y cargador; Revisar bisagras y pantalla | — |
| Respaldo de información | INSPECCION | 30 días | 5 días | Verificar copia de seguridad; Probar restaurar un archivo | — |
| Actualizaciones de sistema y antivirus | INSPECCION | 30 días | 5 días | Instalar actualizaciones; Verificar antivirus y cifrado del disco | — |

## Impresora (`impresora`)

Láser, tinta o matriz. Grupo **TI** · medidor **NINGUNO** · código **IMP-01…** · vida útil típica 5 años.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Limpieza y revisión | PREVENTIVO | 90 días | 7 días | Limpiar rodillos y trayecto del papel; Imprimir página de prueba; Anotar contador de páginas | — |
| Kit de mantenimiento (según contador) — O al llegar al contador de páginas que indica el fabricante (p. ej. 100.000 páginas). | PREVENTIVO | 365 días | 30 días | Revisar contador frente al indicado por el fabricante; Cambiar fusor, rodillos y separadores si corresponde | Kit de mantenimiento de la impresora (1 KIT) |

## Servidor / equipo de red (`servidor`)

Servidor, switch, router, NVR y su UPS. Grupo **TI** · medidor **NINGUNO** · código **SRV-01…** · vida útil típica 6 años.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Revisión de servidor y red | INSPECCION | 90 días | 7 días | Revisar registros de eventos y alertas de discos (RAID); Aplicar actualizaciones y firmware; Verificar respaldos y restaurar una prueba; Limpiar filtros y revisar temperatura del rack | — |
| Prueba y mantenimiento de UPS | PREVENTIVO | 180 días | 15 días | Prueba de autonomía de baterías; Revisar fecha de las baterías (cambio cada 3-4 años); Limpiar y revisar conexiones | — |

## Aire acondicionado (`aire-acondicionado`)

Minisplit, central o de ventana. Grupo **INSTALACIONES** · medidor **NINGUNO** · código **AA-01…** · vida útil típica 10 años.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Limpieza de filtros | PREVENTIVO | 90 días | 7 días | Lavar filtros de la unidad interior; Revisar drenaje de condensado | — |
| Mantenimiento completo | PREVENTIVO | 180 días | 15 días | Lavar serpentines de evaporador y condensador; Revisar presión de refrigerante y amperaje; Revisar conexiones eléctricas y capacitor; Limpiar bandeja y drenaje | Limpiador de serpentines (1 UND) |

## Instalación / muelle (`instalacion`)

Muelle, bodega, oficina, planta o estructura. Grupo **INSTALACIONES** · medidor **NINGUNO** · código **INS-01…** · vida útil típica 30 años.

| Rutina | Tipo | Cada | Aviso | Tareas | Repuestos sugeridos |
|---|---|---|---|---|---|
| Inspección estructural | INSPECCION | 180 días | 15 días | Revisar pilotes, vigas, plataformas y barandas; Revisar corrosión, fisuras y socavación; Revisar defensas y bitas (muelles); Registrar fotos del estado | — |
| Revisión eléctrica e iluminación | INSPECCION | 365 días | 30 días | Revisar tableros, breakers y polo a tierra; Cambiar luminarias dañadas; Revisar extintores y señalización | — |

