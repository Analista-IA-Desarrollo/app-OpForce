# Estado del sistema

Qué funciona hoy, cómo se comprobó y qué falta. Se actualiza en cada versión.

**Fecha de corte:** 23 de noviembre de 2026 · **Versión:** nueva interfaz «Petróleo» de la Plataforma Proservis (v12).

## Cómo se comprobó

| Prueba | Resultado |
|---|---|
| Recorrido automático de **todas las pantallas** enlazadas desde el menú (navegador sin interfaz, usuario administrador, datos de prueba) | 293 páginas, todas cargan (HTTP 200) y ninguna muestra error; mismo resultado antes y después de reorganizar |
| `php artisan route:list` | 901 rutas, sin errores |
| Todas las referencias a vistas del código (`view()`, `@include`, `@extends`…) | 1.091 revisadas: todas existen |
| Flujos completos en el navegador | Ver tabla de módulos (✔ = probado de punta a punta) |
| Diseño | Nueva interfaz «Petróleo» ([sistema visual](../03-desarrollo/sistema-visual.md)): recorrido de 352 páginas sin errores (las mismas dos de soporte —Pulse y Logs— que ya mostraban la palabra «Exception» en su contenido); revisión visual de inicio, portadas de área, tablas, formularios, tableros, monitores, mapa de procesos, 404 e ingreso, en claro, oscuro y celular; menú lateral, menú contraído y buscador probados |
| Pruebas automáticas heredadas (`php artisan test`) | Corren, pero fallan por datos: recorren todas las rutas con `id = 1` y necesitan una base de pruebas con datos semilla (pendiente) |

## Por módulo

| Proceso · Módulo | Estado | Comprobado | Notas |
|---|---|---|---|
| Plataforma · Navegación | ✅ Funciona | ✔ inicio, inicio de áreas, mapa de procesos (ciudad 3D y cadena de valor), búsqueda | La ciudad 3D necesita gráficos 3D (WebGL) en el navegador; si no los hay, ofrece la cadena de valor |
| Operaciones · Fluvial | ✅ Funciona | pantallas | Registro de viajes con el formulario nuevo |
| Operaciones · Logística (cargue y descargue) | ✅ Funciona | pantallas | |
| Operaciones · Transporte | ✅ Funciona | pantallas | |
| Operaciones · Control de cargues | ✅ Funciona | pantallas | Modo sin conexión (service worker) sin cambios |
| Operaciones · Agrícola | ✅ Funciona | pantallas | |
| Clientes · Portal | ✅ Funciona | pantallas | El portal de FEMSA necesita `INDEGA_COMPANY_ID` |
| Clientes · Indega (WMS) | ✅ Funciona | ✔ día completo por HTTP contra PostgreSQL (dic-2026); pruebas de reglas en `app/Modulos/Indega/Pruebas`; entorno de simulación `app-sim-1` | Nativo en Laravel + PostgreSQL, sin Firebase. Estado del WMS (3 de 9 funciones hechas, 3 a medias): [indega.md](../modulos/indega.md); brechas con Transporte, Cargues y Logística: [mapa-indega-operacion.md](../modulos/mapa-indega-operacion.md). El portal de FEMSA necesita `INDEGA_COMPANY_ID` |
| Compras · Abastecimiento | ✅ Funciona | ✔ solicitud → orden → cierre; ✔ envío a SAP en modo simulado (valida cuenta contable y NIT) | Conexión real con SAP (Service Layer) **sin probar** contra el SAP de la empresa |
| Gestión humana · Personal | ✅ Funciona | pantallas | |
| Gestión humana · Trámites | ✅ Funciona | pantallas | |
| Tecnología · TIC | ✅ Funciona | ✔ pedir ayuda → atender → cerrar; proyectos con avance | |
| Tecnología · Plataforma TI | ✅ Reconstruida en OpForce | ✔ pantallas nativas `/tic/pti/*`, datos importados, menú ordenado (Panel TI, Mesa de servicios, Proyectos, Infraestructura, Gestión del área, Administración TI) | La versión de Google ya no se muestra: `/tecnologia/plataforma-ti/{vista}` redirige a la pantalla nativa. Pendiente la fase 3 (automatismos y correos) |
| Tecnología · Infraestructura | ✅ Funciona | ✔ equipo → acta → firma → PDF | |
| Administrativa · Activos | ✅ Funciona | pantallas | |
| Administrativa · Inventario | ✅ Funciona | pantallas | |
| Administrativa · Facturación | ✅ Funciona | pantallas | |
| Administrativa · Contabilidad, Gestión documental | ⏳ Pronto | — | En el mapa de procesos, sin pantallas |
| Gestión humana · Seguridad y salud | ⏳ Pronto | — | En el mapa de procesos, sin pantallas |
| Analítica · Indicadores, Reportes, Tableros | ✅ Funciona | pantallas | |
| Sistema · Seguridad, Configuración, Organización | ✅ Funciona | ✔ crear, editar y borrar (gerencias); ✔ generador de módulos | |

## Por qué funciona como funciona

* **El menú, los inicios de área, la ciudad 3D y los requerimientos salen de un solo lugar** (`config/areas.php`). Por eso un área nueva aparece en todas partes a la vez.
* **Los formularios y las tablas se ven igual en todo el sistema** porque el diseño es CSS global sobre las clases de Bootstrap, y el comportamiento (avance de obligatorios, Ctrl+S, vista de tarjetas) lo agrega JS a toda página.
* **Nada se rompió al reorganizar** porque se conservaron URL, permisos y tablas, y los nombres viejos de las clases tienen alias.
* **Compras no depende de SAP para funcionar**: el envío va por cola, con reintentos y un modo simulado.

## Pendientes y deuda técnica

| Prioridad | Pendiente | Por qué importa |
|---|---|---|
| Alta | Definir `INDEGA_COMPANY_ID` | Sin eso no se ve el portal de FEMSA (el reloj del servidor ya no afecta: Indega no usa Firebase) |
| Alta | Indega: filtrar por bodega la pestaña SAP ↔ T2 de Transporte, pruebas contra la base del inventario y tareas programadas (conteos, reabastecimiento) | Ver A1-A4 en [mapa-indega-operacion.md](../modulos/mapa-indega-operacion.md) |
| Alta | Probar el envío real a SAP (Service Layer) con una orden de prueba | Hoy solo está probado en modo simulado |
| Alta | Revocar la llave de la cuenta de servicio de Firebase que se expuso (ya no se usa) | Seguridad |
| Media | Base de pruebas con datos semilla para que `php artisan test` pase | Detectar errores antes de publicar |
| Media | Rediseñar las pantallas de recuperar contraseña con el estilo del nuevo inicio de sesión | Consistencia |
| Media | `cnfg-dotacion/tallasdotaciones/getByProductBodega` responde 500 si se llama sin parámetros | Debería responder 422 con un mensaje claro |
| Media | Separar datos por empresa si se quiere vender en una sola instalación ([decisión 10](../02-arquitectura/decisiones.md#10-una-instalación-por-cliente-sin-multiempresa)) | Requisito para un modelo SaaS multiempresa |
| Baja | Actualizar Bootstrap 3 / jQuery a versiones actuales | Son antiguas; funcionan, pero limitan el diseño |
| Baja | Unificar nombres heredados en inglés (`EmployersController`) al tocar esos archivos | Consistencia del código |
| Baja | Construir Contabilidad, Gestión documental y Seguridad y salud | Ya están en el mapa de procesos |
