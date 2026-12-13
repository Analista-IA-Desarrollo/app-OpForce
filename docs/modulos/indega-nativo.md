# INDEGA nativo en OpForce (Laravel + PostgreSQL)

INDEGA (armado de pedidos FEMSA) se está pasando de la app Next.js + Firebase a OpForce, **módulo por módulo**, con la misma lógica y el mismo diseño. Sin API aparte: pantallas Blade, controladores y servicios de Laravel, datos en PostgreSQL y tiempo real con Reverb.

## Fases

| Fase | Qué | Estado |
|---|---|---|
| 1. Núcleo operativo | Tablas, permisos, Carga SAP, Marbetes, Familias, Usuarios (jornada y roster), entrada con cédula, app del armador, importación de Firestore | **Hecha** |
| 2. Piso completo | App del supervisor y del patinador, OCR del pie MBT, QR de familias, configuración, plan por capas con estiba 3D, maestro de productos, armador sin señal | **Hecha** |
| 3. Tableros | Operación en vivo (ciudad 3D y plano), indicadores, analítica, desempeño, historial, reportes | **Hecha** |
| 4. Retiro | Quitar el React embebido, la API `indega/api/*` y Firebase | **Hecha** (el código viejo quedó en `respaldos-zafora/indega-firebase`) |
| 5. Día completo | Planeación de capacidad, citas de muelle, patio y portería con cámara, kits, bloqueos, auditoría de pallets, manifiesto y cargue (cross-dock), devoluciones, envases, facturación logística y equipos — ver [indega-dia-completo.md](indega-dia-completo.md) | **Hecha** (sin inventario por ubicación ni escaneo por código) |

Todo corre sobre PostgreSQL. El estado actual (qué hay y qué falta para ser un WMS) está en [indega.md](indega.md). **Ojo:** las rutas de carpetas de abajo son de antes del orden por módulos; hoy todo está en `app/Modulos/Indega` (`Backend/`, `Frontend/`, `Rutas/`, `BaseDeDatos/`, `Pruebas/`).

## Dónde está cada cosa

```
app/Modulos/Clientes/Indega/
├── Models/                  Bodega, Familia, Marbete, MarbeteProducto, Personal, Carga, Sesion, Jornada, Bitacora, MaestroProducto (base: ModeloIndega)
├── Services/Operacion/      Lógica del negocio (port de firestore.ts y servicios puros)
│   ├── Marbetes.php           tomar / asignar / checklist / partes / pausas / terminar / complementar / incidencias
│   ├── Jornadas.php           iniciar, pausar, reanudar, finalizar (archiva el turno y limpia el roster)
│   ├── Roster.php             armador → familia (aviso con sonido en el celular)
│   ├── PersonalPiso.php       alta/baja del personal reutilizando TERCEROS y el usuario que crea TerceroObserver
│   ├── Reloj.php              cronómetro: almuerzo, pausas con límite, tiempo efectivo (armador-stats.ts)
│   ├── TiempoEsperado.php     regla de 3 und/h (tiempo-esperado.ts)
│   ├── EstadisticasArmador.php  und/h, cumplimiento, rendimiento, XP, niveles y ranking
│   ├── Apoyo.php              patinador (recoger pallets) y revisión del supervisor
│   ├── Configuracion.php      horario, almuerzo, metas, costos, motivos de pausa, SKU prioritarios
│   ├── Clasificador.php, OrdenArmado.php, Bitacora.php, Estado.php
├── Services/Plan/           Plan por capas (port de plan-armado.ts, formatos.ts, maestro-productos.ts)
│   ├── PlanArmado.php         capas de abajo hacia arriba, reparto, cartón, avisos de altura/peso; aprende cajas por cama de las cargas MBT
│   ├── Formatos.php           formato de caja por descripción (PET-400-12) y medidas sugeridas
│   ├── Maestro.php            lee el Excel «MAESTRO DE PRODUCTOS» (tendido y altura por SKU)
│   ├── FormatosBodega.php     Configuración → Formatos y estiba
│   └── JsSort.php             ordena igual que el navegador (el plan sale idéntico al original)
├── Services/Carga/          LectorPdfSap, LectorPdfMbt, LectorExcelSap, ImportadorSap (Carga SAP)
├── Services/Migracion/      ImportadorFirestore
├── Controllers/Panel/       PanelController, JornadaController, PersonalController, CargaController, MarbetesController, FamiliasController, ConfiguracionController
├── Controllers/Piso/        AccesoController (cédula), ArmadorController, SupervisorController, PatinadorController
├── Events/OperacionActualizada.php   canal privado indega.bodega.{id} (Reverb)
├── Http/Middleware/PersonalDePiso.php
├── Providers/IndegaServiceProvider.php   canal de Reverb
└── rutas.php
database/migrations/clientes-indega/      tablas IDG_* y permisos
resources/views/modulos/clientes/indega/nativo/{panel,piso}/
resources/js/modulos/clientes/indega-nativo/   core, panel-* (usuarios, carga, marbetes, familias, qr, configuracion), campo (piezas de supervisor/patinador), plan-capas + estiba-3d (plan por capas), piso-offline (sin señal), piso-armador, piso-supervisor, piso-patinador (sin compilar: se incrustan como los demás módulos)
resources/css/modulos/clientes/indega/   indega.css (globals.css original, encerrado en .trazo) + indega-extra.css
public/assets/scripts/pdfjs/             pdf.js para leer el PDF de SAP en el navegador
public/assets/scripts/tesseract/         Tesseract (OCR del pie MBT, sin CDN: worker, motor wasm e idioma)
public/assets/scripts/qrcode/            librería qrcode (MIT) empaquetada: window.QRCode.create
public/assets/scripts/three/             three.js r169 + OrbitControls (MIT) para la estiba en 3D; se carga solo al abrir el plan
tests/Feature/Indega/                    pruebas del lector de PDF y del plan por capas (las mismas de la app original)
```

## Qué se reutiliza de OpForce

* **Personas:** el personal de piso es un `TERCERO` (cédula y nombre no se duplican). Al crear un tercero, `TerceroObserver` ya le crea su usuario; INDEGA solo le agrega el rol `indega-piso`.
* **Sesión:** el armador entra con su cédula y queda con la sesión normal de OpForce (auditoría, CSRF, Reverb). A quien tiene más permisos se le pide su contraseña.
* **Traza y auditoría:** todos los modelos heredan de `ModelWithSoftDeletes` (`*_CREADOPOR`, borrado lógico, auditoría). El checklist y las sesiones no se auditan campo por campo: lo registra la bitácora.
* **Permisos y menú:** `clientes-indega` (ver), `indega-operar` (operar), `indega-piso` (app de piso); menú del área `indega` de `config/areas.php`.
* **Tiempo real:** `resources/js/nucleo/echo.js` (Reverb) y el mismo patrón de eventos de Logística.
* **Firebase:** la importación usa `App\Integraciones\Firebase` que ya estaba.

## Equivalencias con Firestore

| Firestore | PostgreSQL |
|---|---|
| companies | IDG_BODEGAS (config en BODE_CONFIG con las mismas claves) |
| zones | IDG_FAMILIAS |
| membretes (+ products[], complementos[]) | IDG_MARBETES + IDG_MARBETES_PRODUCTOS |
| armadores | IDG_PERSONAL (+ TERCEROS + users) |
| sessions | IDG_SESIONES |
| activity | IDG_BITACORA |
| (cargaId en membretes) | IDG_CARGAS |

Los tiempos van en `timestamp(3)` (milisegundos). Las pantallas reciben los mismos nombres de campo del original (`code`, `zonaCode`, `products`, `startedAt` en ms…), así la lógica de pantalla se pasó casi igual.

## Poner en marcha

```bash
docker compose exec web php artisan migrate --force
```

1. El personal se registra en **Usuarios** (con cédula).
2. El personal de piso entra en `/indega/piso` con su cédula.
3. Reverb debe estar corriendo (`php artisan reverb:start`) para el tiempo real; sin él las pantallas igual se refrescan cada 12–30 s.

## App de piso por rol

`/indega/piso` → cédula → según el rol: **armador** (`/indega/piso/armador`), **supervisor** (`/indega/piso/supervisor`: resumen con consejos, familias con tiempo para terminar y con +1 persona, equipo, incidencias; asigna/mueve armadores, asigna marbetes, resuelve incidencias y revisa marbetes listos; si en Usuarios tiene «familias que supervisa», solo ve esas) o **patinador** (`/indega/piso/patinador`: familias en verde para recoger con alerta sonora, vibración y pantalla fija).

## Plan por capas y sin señal

* El plan lo calcula Laravel (`Services/Plan/PlanArmado`) y llega en el estado del armador para el marbete en curso. Se verificó contra el original con 400 marbetes al azar: sale idéntico. El celular solo decide qué está puesto y dibuja la estiba en 3D.
* Cajas por cama: marbete MBT → maestro (tendido) → aprendido por SKU → aprendido por formato → medidas de la caja → estimado. Lo aprendido se guarda al confirmar cada carga MBT.
* El maestro de productos se sube en Configuración → Formatos y estiba (Excel, hoja «Familias») y queda en `IDG_MAESTRO_PRODUCTOS`.
* Sin señal: marcar productos (listo, incidencia, partes por capa) se guarda en el celular con su hora y se envía solo al volver la señal (`at` en la petición; el servidor lo acepta entre el inicio del marbete y ahora). Tomar, pausar y terminar necesitan señal. La señal se comprueba con `GET /indega/piso/ping`.

## Pendiente conocido

* ~~Voz del armador~~ (hecha, ver [indega-dia-completo.md](indega-dia-completo.md)); avisos push: esperan el certificado de AWS.
* «Última señal» de cada celular en el panel (presencia) y Configuración → Cargue T2: van con la fase de tableros.
* Marbete manual («Nuevo marbete») y mover un marbete de familia.
* Supervisor: Ciudad 3D y Cargue T2 (van con la fase de tableros). El Despacho del supervisor ya está (día completo).
* Fuera por decisión del 11 de diciembre de 2026: inventario por ubicación, lote y vencimiento, y escaneo del producto por código.
