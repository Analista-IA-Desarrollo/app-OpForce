# Gestión Humana

> Módulo `GestionHumana` · clave `gestion-humana` · estándar en [docs/ARQUITECTURA.md](../../../docs/ARQUITECTURA.md).
> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.

## Qué hace

Solicitudes de Gestión Humana a TI: crear el usuario de quien ingresa (reemplazo o cargo nuevo) e inactivar a quien se retira. Cada solicitud es un caso de la mesa de ayuda de TI (línea «Gestión de usuarios»), que TI atiende en «Casos de soporte».

## Pantallas

Rutas GET del módulo (6 rutas en total en `Rutas/`):

| URL | Nombre | Acción | Acceso |
|---|---|---|---|
| `/gestion-humana/solicitudes-ti` | `gesthum.solicitudes-ti.index` | `Backend\Controladores\SolicitudesTiControlador@lista` | `sesión`, `gh-solicitudes-ti-crear` |
| `/gestion-humana/solicitudes-ti/ingreso` | `gesthum.solicitudes-ti.ingreso` | `Backend\Controladores\SolicitudesTiControlador@ingreso` | `sesión`, `gh-solicitudes-ti-crear` |
| `/gestion-humana/solicitudes-ti/retiro` | `gesthum.solicitudes-ti.retiro` | `Backend\Controladores\SolicitudesTiControlador@retiro` | `sesión`, `gh-solicitudes-ti-crear` |
| `/gestion-humana/solicitudes-ti/personas` | `gesthum.solicitudes-ti.personas` | `Backend\Controladores\SolicitudesTiControlador@personas` | `sesión`, `gh-solicitudes-ti-crear` |

## Tablas

Ninguna propia. Las solicitudes son casos de `TIC_SOLICITUDES` (módulo Tic) con `TISO_LINEA = 'Gestión de usuarios'`, la persona en `TERC_ID` y los datos del formulario en `TISO_DATOS`; el seguimiento va en `TIC_SOLICITUDES_NOTAS`. `GH_SOLICITUDES_TI` y su historial se borraron en `Tic/BaseDeDatos/Migraciones/2026_12_06_b00001_gestion_usuarios_en_mesa_de_ayuda.php` (sus filas pasaron a casos).

## Depende de

- **Compartido (aún fuera de app/Nucleo)**: `Http/Controllers/Controller`, `Models/User`, `Providers/ModulosServiceProvider`
- **Núcleo**: `Backend/Servicios/Navegacion/MenuNavegacionServicio`, `Concerns/MigrationTrait`, `vista nucleo.layouts.menu`
- **Otro módulo: Personal** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Modelos/Tercero`
- **Otro módulo: Tic** ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos): `Backend/Catalogos/PlataformaTiCatalogo`, `Backend/Correos/CorreoPlataformaTi`, `Backend/Eventos/CasoCerrado`, `Backend/Eventos/CasoResuelto`, `Backend/Modelos/Solicitud`, `Backend/Servicios/Importacion/ImportadorPlataformaTiServicio`, `Backend/Servicios/Motor/ConfiguracionTiServicio`, `Backend/Servicios/Motor/DatosPlataformaServicio`, `Backend/Servicios/Soporte/CasosServicio`, `Backend/Servicios/Soporte/CasosUsuarioServicio`, `Backend/Servicios/Soporte/EquipoTiServicio`, `Backend/Servicios/Soporte/MesaCatalogo`

## Quién lo usa

- **Permisos**: `gh-solicitudes-ti-crear`
- **Código fuera del módulo**: ninguno

## Estructura

```
Backend/Catalogos/                                  1 archivo
Backend/Controladores/                              1 archivo
Backend/Eventos/Escuchas/                           1 archivo
Backend/Servicios/SolicitudesTi/                    1 archivo
BaseDeDatos/Migraciones/                            2 archivos
Frontend/Vistas/solicitudes-ti/                     5 archivos
Proveedor/                                          1 archivo
Pruebas/                                            1 archivo
Rutas/                                              1 archivo
```

## Notas del equipo

- Origen: la app React + Firebase `Documents\GitHub\Gestion-Humana-TI` (UsuarioEquipo, InactivacionUsuario y la bandeja de TI). Especificación y decisiones: [docs/modulos/gestion-humana-especificacion.md](../../../docs/modulos/gestion-humana-especificacion.md) §2.
- **Alcance hecho (parte A):** solicitudes de ingreso y retiro. **Pendiente a futuro:** usuarios activos y cupos (B), presupuesto de personal (C), consulta de equipos (D) e importación de los datos de Firebase.
- **Una sola mesa de ayuda (decisión del usuario):** no hay tablas, estados, correos ni historial propios. `SolicitudesTiServicio` valida el formulario, busca o crea la persona y llama a `Tic\…\Soporte\CasosServicio::crear` con la línea «Gestión de usuarios», el tipo «Ingreso de usuario» / «Retiro de usuario», `TERC_ID` y `TISO_DATOS` (claves documentadas en `Tic\…\Soporte\CasosUsuarioServicio`). El detalle de cada solicitud es el del caso (`tic.pti.casos.show`).
- La persona siempre es un `TERCERO`, buscado por cédula: si no existe se crea al enviar la solicitud (y `TerceroObserver` le crea su usuario de OpForce con el rol `empleado`). Nunca se duplica. No se permiten dos casos abiertos de la misma persona.
- TI completa la solicitud en el panel «Solicitud de usuario de Gestión Humana» del caso (correo creado, sistemas entregados y la respuesta con la plantilla de credenciales del original, decisión D4) o la rechaza con motivo. En ambos casos el caso queda Resuelto y Gestión Humana confirma el cierre como cualquier solicitante.
- **Efecto en la persona:** `Backend/Eventos/Escuchas/CasosUsuarioEscucha` (registrada en `GestionHumanaProveedor`) escucha `CasoResuelto` y `CasoCerrado` de Tic. Ingreso: el tercero queda activo, su usuario toma el correo creado si no tenía uno real (`…@sinemail.com`) y el correo queda activo en `TIC_DIRECTORIO` con su `TERC_ID`. Retiro: el tercero queda inactivo y su correo inactivo en el directorio. No hace nada si TI rechazó la solicitud, y se aplica una sola vez (`TISO_DATOS.efecto_aplicado`). Al enviar un retiro no se inactiva nada (en el original sí, de inmediato).
- La respuesta de TI sale por `CorreoTiServicio` (forzada: no depende de la configuración `notificaciones`). Los demás avisos de la mesa (caso nuevo, asignado, resuelto) llegan cuando se active `AvisosMesaEscucha` de Tic (fase pendiente): hasta entonces TI ve las solicitudes nuevas en su bandeja de casos, sin correo.
- Estos casos no cuentan en los KPI, horas, costos ni tableros de la Plataforma TI (`DatosPlataformaServicio::casos()` los excluye). Su límite de solución es la fecha de ingreso (8:00) o de retiro (18:00) si es posterior al SLA normal.
- Permisos: `gh-solicitudes-ti-crear` (roles `gesthum`, `gesthum-admin`, `admin`) para crear y ver la lista; quien lo tiene ve en solo lectura todos los casos de gestión de usuarios. Para crear el caso hace falta además `tic-solicitar` (los roles de Gestión Humana lo tienen). TI atiende con sus permisos `tic-*` (`gh-solicitudes-ti-atender` se borró).
- Empresas: las de la Plataforma TI para esta línea (`PlataformaTiCatalogo::EMPRESAS_USUARIOS`: Proservis Temporales, Siamo Servicios, Affine, Samalo, Anfibia Transportes, Mendiola). Solo Siamo (1) y Anfibia (3) existen en `EMPLEADORES` (D1).
- Pruebas: `Pruebas/SolicitudesTiFlujoTest.php` (solo en una base `…ensayo…`).
