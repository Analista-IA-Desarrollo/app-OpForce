# Operaciones · Transporte Fluvial

> Módulo `ControlFluvial` · clave `control-fluvial` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Viajes por río, embarcaciones, horas operativas y carga movilizada.

## Pantallas

Rutas GET del módulo (54 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/fluvial-mapa/lib/{archivo}` | `cf.mapa.lib` | `Backend\Controladores\MapaControlador@recurso` | pública |
| `/control-fluvial/mapa/datos` | `cf.mapa.datos` | `Backend\Controladores\MapaControlador@datos` | `sesión`, `cf-ver`, `cf-campo`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/zonas` | `cf.zonas` | `Backend\Controladores\ZonasControlador@index` | `sesión`, `cf-ver`, `cf-campo`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/zonas/{zona}/ficha` | `cf.zonas.ficha` | `Backend\Controladores\ZonasControlador@ficha` | `sesión`, `cf-ver`, `cf-campo`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/zonas/{zona}/historial` | `cf.zonas.historial` | `Backend\Controladores\ZonasControlador@historial` | `sesión`, `cf-ver`, `cf-campo`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/zonas/{zona}/foto` | `cf.zonas.foto` | `Backend\Controladores\ZonasControlador@foto` | `sesión`, `cf-ver`, `cf-campo`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/zonas/cercanas` | `cf.zonas.cercanas` | `Backend\Controladores\ZonasControlador@cercanas` | `sesión`, `cf-ver`, `cf-campo`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/zonas/exportar` | `cf.zonas.exportar` | `Backend\Controladores\ZonasControlador@exportar` | `sesión`, `cf-ver`, `cf-campo`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/rutas` | `cf.rutas` | `Backend\Controladores\RutasControlador@index` | `sesión`, `cf-ver`, `cf-campo`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/jornadas` | `cf.jornadas` | `Backend\Controladores\JornadasControlador@index` | `sesión`, `cf-ver`, `cf-campo`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/jornadas/{jornada}` | `cf.jornadas.ver` | `Backend\Controladores\JornadasControlador@show` | `sesión`, `cf-ver`, `cf-campo`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/jornadas/{jornada}/foto/{cual}` | `cf.jornadas.foto` | `Backend\Controladores\JornadasControlador@foto` | `sesión`, `cf-ver`, `cf-campo`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/novedades/{novedad}/foto` | `cf.novedades.foto` | `Backend\Controladores\JornadasControlador@fotoNovedad` | `sesión`, `cf-ver`, `cf-campo`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/zonas/plantilla` | `cf.zonas.plantilla` | `Backend\Controladores\ZonasControlador@plantilla` | `sesión`, `cf-admin` |
| `/control-fluvial/parametros` | `cf.parametros` | `Backend\Controladores\ParametrosControlador@index` | `sesión`, `cf-admin` |
| `/control-fluvial/zonas/pendientes` | `cf.pendientes` | `Backend\Controladores\PendientesControlador@index` | `sesión`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/bandeja` | `cf.bandeja` | `Backend\Controladores\JornadasControlador@bandeja` | `sesión`, `cf-supervisar`, `cf-admin` |
| `/control-fluvial/jornadas/{jornada}/consolidar` | `cf.jornadas.consolidar.previa` | `Backend\Controladores\JornadasControlador@previaConsolidar` | `sesión`, `cf-supervisar`, `cf-admin` |
| `/campo-fluvial/inicio` | `cf.campo.inicio` | `Backend\Controladores\CampoControlador@app` | pública |
| `/campo-fluvial/sw.js` | `cf.campo.sw` | `Backend\Controladores\CampoControlador@sw` | pública |
| `/campo-fluvial/manifest.webmanifest` | `cf.campo.manifest` | `Backend\Controladores\CampoControlador@manifest` | pública |
| `/campo-fluvial/icono-{tam}.png` | `cf.campo.icono` | `Backend\Controladores\CampoControlador@icono` | pública |
| `/campo-fluvial/recurso/{archivo}` | `cf.campo.recurso` | `Backend\Controladores\CampoControlador@recurso` | pública |
| `/campo-fluvial/entrar` | `cf.campo.entrar` | `Backend\Controladores\CampoControlador@entrar` | `sesión` |
| `/campo-fluvial/dispositivos` | `cf.campo.dispositivos` | `Backend\Controladores\CampoControlador@dispositivos` | `sesión`, `cf-admin`, `cf-supervisar` |
| `/campo-fluvial/api/sesion` | `cf.campo.api.sesion` | `Backend\Controladores\CampoApiControlador@sesion` | pública |
| `/campo-fluvial/api/estado` | `cf.campo.api.estado` | `Backend\Controladores\CampoApiControlador@estado` | pública |
| `/campo-fluvial/api/paquete` | `cf.campo.api.paquete` | `Backend\Controladores\CampoApiControlador@paquete` | pública |

## Tablas

| Tabla | Dónde |
|---|---|
| `FLU_CAPAS` | `Backend/Modelos/Capa` |
| `FLU_DISPOSITIVOS` | `Backend/Modelos/Dispositivo` |
| `FLU_JORNADAS` | `Backend/Modelos/Jornada` |
| `FLU_MOVIMIENTOS` | `Backend/Modelos/Movimiento` |
| `FLU_NOVEDADES` | `Backend/Modelos/Novedad` |
| `FLU_PARADAS` | `Backend/Modelos/Parada` |
| `FLU_PARAMETROS` | `Backend/Modelos/Parametro` |
| `FLU_RASTRO` | `Backend/Modelos/Rastro` |
| `FLU_RUTAS` | `Backend/Modelos/Ruta` |
| `FLU_RUTA_ZONAS` | `Backend/Modelos/RutaZona` |
| `FLU_SINCRONIZACION` | `Backend/Modelos/Sincronizacion` |
| `FLU_VIAJES` | `Backend/Modelos/Viaje` |
| `FLU_ZONAS` | `Backend/Modelos/Zona` |
| `FLU_ZONAS_HISTORIAL` | `Backend/Modelos/ZonaHistorial` |

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Middleware/CheckPasswordExpiration`, `Http/Middleware/EncryptCookies`, `Http/Middleware/MenuRefresh`, `Http/Middleware/VerifyCsrfToken`, `Models/User`, `Providers/RouteServiceProvider`
- **Núcleo**: `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`, `vista nucleo.ui.forms.buttons`
- **Otro módulo: Fluvial** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/TiempoFluvial`, `Backend/Modelos/TiempoFluvialIndisponibilidad`

## Quién lo usa

- **Permisos**: `cf-ver`, `cf-campo`, `cf-supervisar`, `cf-admin`
- **Código fuera del módulo**: ninguno

## Estructura

```
Backend/Controladores/                              9 archivos
Backend/Excepciones/                                1 archivo
Backend/Middleware/                                 1 archivo
Backend/Modelos/                                    14 archivos
Backend/Modelos/Concerns/                           1 archivo
Backend/Servicios/                                  13 archivos
Backend/Servicios/Concerns/                         1 archivo
BaseDeDatos/Migraciones/                            3 archivos
Frontend/Estilos/                                   2 archivos
Frontend/Estilos/campo/                             1 archivo
Frontend/Scripts/                                   6 archivos
Frontend/Scripts/campo/                             8 archivos
Frontend/Vistas/campo/                              2 archivos
Frontend/Vistas/oficina/                            11 archivos
Pruebas/                                            2 archivos
Rutas/                                              2 archivos
```

## Notas del equipo

Control Fluvial (registro de campo del embalse de Salvajina). Documento completo: [`docs/modulos/control-fluvial.md`](../../../docs/modulos/control-fluvial.md).

- **Fase 1**: zonas + mapa + captura de zonas desde el celular.
- **Fase 2**: jornada en el celular (lancha, ruta, tripulación, horómetro con foto), viajes automáticos, geocercas que proponen paradas, conteos por parada (sube/baja por categoría, ajustes con motivo), novedades, rastro GPS, todo sin señal. Oficina: «Jornadas de campo» (lista y detalle con mapa y auditoría) y «Bandeja del supervisor».
- **Fase 3**: consolidación en `TIEMPOS_FLUVIALES` (`Services/Consolidacion.php`). Una fila por viaje con paradas o conteos: cantidades = lo que subió (conteos + ajustes, sin paradas descartadas); remesas/agrícolas/construcción en kg con `FLUVIAL_BULTO_PESO_KG` / `FLUVIAL_BULTO_CONST_PESO_KG`; ruta = `RUTA_CODIGO` (selector `TIFL_RUTA`); `EMPL_ID` 1 como el registro manual; horas de motor de la jornada repartidas entre viajes por duración y encadenadas (anterior → actual, la suma da fin − inicio). Bloquea: jornada abierta, paradas sin confirmar, ruta sin código, horómetro faltante o al revés, lancha en indisponibilidad. Avisa: posibles duplicados con registros manuales del día, horómetro menor que el último de la lancha, más horas de motor que de jornada, personas que subieron y no bajaron. Revertir (cf-admin) hace borrado lógico de las filas y deja la jornada CERRADA; mientras está consolidada no se pueden confirmar, descartar ni ajustar paradas. Historial en `JORN_CONSOLIDACION`.
- Pendiente: tablero en vivo y reportes propios de Control Fluvial.
- **Mapa compartido**: `resources/js/modulos/operaciones/control-fluvial/mapa.js` (`window.CFMapa`, API en su encabezado) sobre Leaflet 1.9.4 vendorizado en `resources/js/libs/leaflet/`, servido por `fluvial-mapa/lib/{archivo}?v=` (lista cerrada en `MapaController::RECURSOS`, sin sesión, caché inmutable).
- **Datos del mapa**: un solo JSON (`Services\MapaDatos::paquete()`, ruta `cf.mapa.datos`, ETag por firma de contenido). La app de campo usa el mismo paquete.
- Las zonas **no se borran** (se inactivan) y todo cambio geográfico/estado queda en `FLU_ZONAS_HISTORIAL`.
- Oficina/Excel → zona **ACTIVA**; campo → **PENDIENTE** hasta aprobar, fusionar o rechazar (`Services\Zonas`).
- No se duplican catálogos: lanchas = equipos de Mantenimiento (`Equipos::porAlias('EMBARCACION', …)`), rutas = códigos del selector `TIFL_RUTA`.
- El contorno del embalse lo traza la oficina (pestaña Capas); el encuadre inicial está en `FLU_PARAMETROS` (`encuadre_*`).
- Pruebas: `tests/Feature/ControlFluvial/` (`OficinaZonasTest` = oficina; `CampoSincronizacionTest` = app de campo).
