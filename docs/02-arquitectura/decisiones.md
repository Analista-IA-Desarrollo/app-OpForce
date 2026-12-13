# Registro de decisiones de arquitectura

Cada decisión importante queda aquí con su contexto, lo que se decidió, por qué y qué implica. Si una decisión cambia, no se borra: se marca como **reemplazada** y se agrega la nueva. Así cualquiera entiende por qué el sistema es como es.

Formato: **Contexto** · **Decisión** · **Por qué** · **Consecuencias** · Estado.

---

## 1. Monolito modular y no microservicios

* **Contexto**: más de 20 procesos, un equipo pequeño, infraestructura Windows con Docker y una base PostgreSQL compartida.
* **Decisión**: una sola aplicación Laravel dividida en módulos `app/Modulos/<Proceso>/<Módulo>`.
* **Por qué**: un solo despliegue y una sola base de datos, sin red entre servicios ni datos duplicados, y aun así límites claros por proceso.
* **Consecuencias**: un error grave puede afectar a toda la aplicación, por eso hay que probar antes de publicar. Si un módulo algún día necesita escalar aparte, sus límites ya están definidos.
* Estado: **vigente**.

## 2. Organizar por proceso de negocio, no por tipo de archivo

* **Contexto**: antes todo estaba en `app/Http/Controllers` y `app/Models` (cientos de archivos mezclados) y en vistas sueltas.
* **Decisión**: el primer nivel es el proceso de la empresa (Operaciones, Compras…) y el segundo el módulo; adentro, las capas (`Controllers`, `Models`, `Services`…). El frontend repite el mismo árbol.
* **Por qué**: así es como la gente de la empresa piensa y pide cambios («en Compras…»). Lo que cambia junto, queda junto.
* **Consecuencias**: hay que respetar el espejo backend ↔ frontend ↔ migraciones. La plantilla `docs/plantilla-modulo/` ya trae esa forma.
* Estado: **vigente** (reorganizaciones de octubre de 2026).

## 3. Conservar URL, nombres de ruta, permisos y tablas al reorganizar

* **Contexto**: los usuarios tienen enlaces guardados, los roles tienen permisos por nombre y la auditoría guarda nombres de clase.
* **Decisión**: mover archivos y clases sin cambiar URL, nombres de ruta, permisos ni tablas. Los nombres viejos de las clases siguen funcionando con `app/Nucleo/Compatibilidad/clases-reubicadas.php`.
* **Por qué**: reorganizar no debe romper nada para el usuario.
* **Consecuencias**: algunas URL y tablas conservan nombres heredados (`cnfg-organizacionales`, `gestion-operativa`). Se documentan en el README de cada módulo.
* Estado: **vigente**.

## 4. Convenciones de Laravel se respetan

* **Contexto**: había que decidir si mover también `app/Http`, `resources/views/auth`, `errors`, `components` y `vendor`.
* **Decisión**: esas carpetas se quedan donde Laravel las espera. Lo propio va en `app/Modulos`, `app/Nucleo` y `resources/views/nucleo`.
* **Por qué**: Laravel y sus paquetes buscan ahí (por ejemplo, `auth.login` lo pide laravel/ui; `errors/404` lo busca el framework). Además, cualquier desarrollador de Laravel se ubica sin leer nada.
* Estado: **vigente**.

## 5. Base de datos con nombres en mayúsculas y prefijo de 4 letras

* **Contexto**: es la convención histórica de la base `siamotools`.
* **Decisión**: se mantiene: tablas en MAYÚSCULAS, columnas `PREF_NOMBRE`, traza `PREF_CREADOPOR`… y borrado lógico `PREF_FECHAELIMINADO`.
* **Por qué**: cambiarla obligaría a migrar cientos de tablas y reportes. La consistencia vale más que la preferencia.
* Estado: **vigente**. Ver [base de datos](base-de-datos.md).

## 6. Diseño de la interfaz incrustado, sin compilación

* **Contexto**: el despliegue en Docker hornea `public/` dentro de la imagen; compilar CSS/JS en cada cambio de diseño era lento.
* **Decisión**: el diseño EcoGestion (`resources/css/plataforma`, `resources/js/plataforma`) se incrusta en la página desde `nucleo/layouts/plane.blade.php`, y `resources/` se monta como volumen.
* **Por qué**: un cambio de diseño se ve al recargar, sin reconstruir la imagen.
* **Consecuencias**: cada página carga el CSS completo, unos cientos de KB comprimidos, lo cual es aceptable en la red interna. Vite queda solo para la base, y aparte se compila Indega.
* Estado: **vigente**.

## 7. Indega sigue en Firebase, dentro de EcoGestion

> **Reemplazada (diciembre de 2026)** por la decisión 13: Indega pasó a Laravel + PostgreSQL y la app React + Firebase se retiró.

* **Contexto**: Indega (armado de pedidos FEMSA) era un proyecto Next.js aparte, con sus datos en Firebase y una app Android.
* **Decisión**: la app React se compila dentro de EcoGestion (`resources/js/modulos/clientes/indega`) y la API de Next se reescribió en PHP (`Clientes/Indega/Controllers/Api`). Los datos se quedan en Firebase.
* **Por qué**: una sola plataforma y un solo inicio de sesión, sin migrar datos en vivo ni romper la app de piso.
* **Consecuencias**: depende de Firebase y de que el reloj del servidor esté sincronizado (ver [errores conocidos](../04-operacion/errores-conocidos.md)).
* Estado: **vigente**.

## 8. Firebase por REST, sin SDK

> **Ya no aplica (diciembre de 2026):** `app/Integraciones/Firebase` se retiró junto con la versión anterior de Indega.

* **Decisión**: `app/Integraciones/Firebase` habla con Google por REST (JWT RS256 → token OAuth2).
* **Por qué**: evita una dependencia pesada (gRPC/extensiones) en la imagen de PHP; solo se usan unas pocas operaciones.
* Estado: **vigente**.

## 9. SAP detrás de una interfaz, con modo simulado

* **Decisión**: `ConectorSap` con `ServiceLayer`, `ApiHttp` y `Simulado`; se elige con `SAP_DRIVER`. Los envíos van a la cola con reintentos e idempotencia (`NumAtCard`).
* **Por qué**: se puede trabajar y probar sin SAP, cambiar de conexión sin tocar Compras, y una orden nunca llega dos veces.
* Estado: **vigente**. Ver [SAP](../integraciones/sap.md).

## 10. Una instalación por cliente (sin multiempresa)

* **Contexto**: se quiere vender el software a otros clientes.
* **Decisión**: por ahora cada cliente tendrá su propia instalación (su Docker y su base). La marca se configura con `ECO_BRAND` y `ECO_COMPANY`.
* **Por qué**: separar datos de varias empresas en una sola base obliga a tocar todas las tablas y consultas. Es un proyecto aparte y con riesgo.
* **Consecuencias**: para vender a varios clientes en una sola instalación habrá que diseñar la separación de datos por empresa (columna de empresa + alcance global, o una base por cliente). Queda como pendiente en [estado](../04-operacion/estado.md).
* Estado: **vigente**.

## 11. Formularios y tablas mejorados de forma global

* **Decisión**: el diseño de formularios (etiquetas arriba, misma altura, interruptores) es solo CSS sobre las clases de Bootstrap. El comportamiento (avance de obligatorios, Ctrl+S, aviso de cambios sin guardar) lo agrega `formularios.js` a todos los formularios.
* **Por qué**: hay más de 500 vistas heredadas. Cambiar cada una no es viable, y así toda pantalla nueva nace con el diseño.
* Estado: **vigente**.

## 12. Documentación generada desde el código

* **Decisión**: el README de cada módulo y el catálogo de requerimientos se generan desde las rutas, `config/areas.php` y `config/guias.php` (`scripts/docs/`).
* **Por qué**: la documentación escrita a mano se desactualiza; la generada siempre coincide con el sistema.
* Estado: **vigente**.

## 13. Indega nativo: WMS en Laravel + PostgreSQL

* **Contexto**: la versión React + Firebase dependía del reloj del servidor, duplicaba la sesión y no permitía crecer hacia un WMS (inventario, muelle, despacho) con las tablas del resto de OpForce.
* **Decisión**: Indega se reescribió en el módulo `app/Modulos/Indega` (Blade + JavaScript sin compilar, tablas `IDG_*`). Se conecta con los otros módulos por contratos del Núcleo: `PlanCargueT2` (lo implementa Transporte) y `EquiposMantenimiento` (lo implementa Mantenimiento).
* **Por qué**: una sola sesión y una sola base; el kardex de solo agregar y las reglas de inventario viven junto al picking.
* **Consecuencias**: no hay Firebase ni app compilada (`public/indega`). Lo pendiente con los demás módulos está en [mapa-indega-operacion.md](../modulos/mapa-indega-operacion.md). Detalle: [wms-indega.md](../modulos/wms-indega.md) e [indega-nativo.md](../modulos/indega-nativo.md).
* Estado: **vigente**.
