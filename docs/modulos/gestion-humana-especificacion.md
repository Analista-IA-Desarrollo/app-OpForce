# Especificación: Gestión Humana (Gestion-Humana-TI, React + Firebase) → OpForce

**Fuente:** `C:\Users\administrator\Documents\GitHub\Gestion-Humana-TI` (React + Vite + Firebase + Apps Script, desplegado en Vercel). Se leyeron los 84 archivos de `src/` y `api/`. Las rutas citadas son relativas a ese repositorio.

**Destino:** el área «Gestión Humana» de OpForce (`config/areas.php`, color `#B0687E`), sin Firebase, sin Google Sheets, sin Gmail ni Vercel. Se usan las convenciones de `docs/ARQUITECTURA.md` y el mismo método que en `plataforma-ti-especificacion.md`.

Leyenda: ✅ ya existe en OpForce · ⚠️ existe y hay que ampliarlo · ❌ nuevo.

---

> **Alcance acordado (28-nov-2026):** por ahora solo se construye la **Parte A**: solicitudes de creación de usuario (reemplazo o cargo nuevo) e inactivación, que GH le manda a TI, y la respuesta de TI. Las partes B (usuarios activos y cupos), C (presupuesto de personal) y D (consulta de equipos) quedan **pendientes a futuro**, igual que la importación de datos.

## 0. Resumen

La app tiene tres partes casi independientes y una cuarta que ya existe en OpForce:

| Parte del original | Qué hace | En OpForce |
|---|---|---|
| **A. Solicitudes GH → TI** (`UsuarioEquipo`, `InactivacionUsuario`, `componentsTI/*`) | GH pide a TI usuario, equipo y correo para quien ingresa (reemplazo o cargo nuevo), o la inactivación de quien se retira. TI aprueba, rechaza o responde con credenciales. | ✅ **hecho**: cada solicitud es un caso de la mesa de ayuda de TI (`TIC_SOLICITUDES`, línea «Gestión de usuarios»), que TI atiende en su bandeja de casos. Ver §2. |
| **B. Usuarios activos y cupos** (`UsuariosActivos`) | Lista de cuentas corporativas activas y ocupación de cupos por empresa (Proservis 130, Affine 13, Siamo 34, Samalo 1, Anfibia 6, Mendiola 1). | ⚠️ sobre `TERCEROS` + ✅ `TIC_DIRECTORIO` (correos corporativos). Cupos: tabla nueva. |
| **C. Presupuesto de personal** (`presupuesto_User`) | Plazas por empresa, quién las ocupa en cada mes, costo de nómina por persona y centro de costo, comparativo entre meses, simulador de plaza nueva con recomendación, importación del Excel de nómina. | ❌ nuevo. No duplica `TIC_PRESUPUESTO_NOMINA`: esa tabla es solo el presupuesto anual del equipo de TI (ver D3). |
| **D. Inventario de equipos** (`Inventario_User_Equipo`) | Solo lectura en la práctica: las acciones de administración son `console.log`. | ✅ ya existe (`/tecnologia/inventario`, Plataforma TI frente C). **No se reconstruye.** GH recibe una vista de consulta del inventario de TI. |

**Problemas del original que no se deben copiar** (detalle en §7):
1. Aprobar una inactivación vuelve a **activar** al usuario (`src/models/services/estadoService.js:72-74`).
2. «Enviar y Eliminar» **borra** la petición y después falla (`procesarInactivacion` no existe, `RespuestaSolicitud.jsx:140`). No queda historial.
3. El correo de credenciales manda como contraseña la **cédula** o sus últimos 4 dígitos, en texto plano.
4. El ID de la petición sale de un contador por fecha: al borrar, se sobrescriben peticiones. El ID del usuario es su nombre, así que los homónimos se pisan.
5. Los permisos solo están en el navegador y cualquier cuenta de Google entra.
6. La inactivación es inmediata, antes de que TI actúe.

---

## 1. Personas: una sola fuente

El original tiene **tres registros de persona** sin relación entre sí: `usuarios` (por cédula), `presupuesto_asignaciones` (por documento) y `Asignaciones` de equipos (solo por nombre).

En OpForce la persona es siempre `TERCEROS` (✅, modelo en `app/Modulos/Personal/Backend/Modelos/Tercero.php`):
- Se busca por cédula y se reutiliza. Si no existe, se crea, y `TerceroObserver` crea su usuario de OpForce. Mismo patrón que `Indega/Backend/Servicios/Operacion/PersonalPisoServicio.php`. Nunca se duplica.
- El correo corporativo vive en `TIC_DIRECTORIO` (✅), enlazado al tercero con una columna nueva `TERC_ID` (⚠️).
- El cargo se elige de `CARGOS` (✅), en lugar de la lista fija de 77 cargos (`Nuevo_Cargo/CargoNuevoForm.jsx:94-172`). Los cargos que falten se importan una vez.
- La empresa se elige de `EMPLEADORES` (✅). Hoy solo existen Siamo (1) y Anfibia (3). Faltan Proservis Temporales, Affine, Samalo y Mendiola (D1).
- La ciudad se elige de `CIUDADES` (✅).

---

## 2. Parte A: Solicitudes de ingreso y retiro a TI

> **Diseño vigente (decisión del usuario, 6-dic-2026):** las solicitudes de usuario **no tienen tablas propias**. Cada una es un
> caso de la mesa de ayuda de TI (`TIC_SOLICITUDES`), que TI atiende en «Casos de soporte» como cualquier otro caso. Una sola
> tabla, un solo servicio (`CasosServicio`) y un solo camino de correo (`CorreoTiServicio`). `GH_SOLICITUDES_TI` y
> `GH_SOLICITUDES_TI_HISTORIAL` se borraron (migración `Tic/…/2026_12_06_b00001_gestion_usuarios_en_mesa_de_ayuda.php`, que pasó
> sus filas a casos).

### 2.1 Pantallas

| URL | Quién | Qué |
|---|---|---|
| `/gestion-humana/solicitudes-ti` | `gh-solicitudes-ti-crear` (`gesthum`, `gesthum-admin`) | Lista de los casos de la línea «Gestión de usuarios» con su estado (abiertos, resueltos por confirmar, cerrados), filtro por tipo y búsqueda. |
| `/gestion-humana/solicitudes-ti/ingreso` | ídem | Formulario de ingreso, con pestañas «Reemplaza a alguien» / «Cargo nuevo». Crea el caso y lleva a su detalle. |
| `/gestion-humana/solicitudes-ti/retiro` | ídem | Formulario de retiro (inactivación). |
| `/gestion-humana/solicitudes-ti/personas` | ídem | JSON del buscador de personas (por cédula o nombre). |
| `/tic/pti/casos/{id}` | quien pidió, Gestión Humana (solo lectura), TI | Detalle del caso: datos del formulario, seguimiento y, para TI, el panel para completar o rechazar. |
| `/tic/pti/casos` | TI | La bandeja de casos de soporte de siempre. Ya no hay bandeja aparte ni opción «Usuarios: ingresos y retiros». |

### 2.2 Modelo: el caso

| Columna | Valor |
|---|---|
| `TISO_LINEA` | `Gestión de usuarios` (`PlataformaTiCatalogo::LINEA_USUARIOS`; también está en `TIC_CATALOGOS`, pero es válida aunque se desactive). El formulario general de casos no la ofrece. |
| `TISO_TIPO` | `Ingreso de usuario` o `Retiro de usuario` (lista Tipo de `TIC_CATALOGOS`). |
| `TISO_EMPRESA` | Una de `PlataformaTiCatalogo::EMPRESAS_USUARIOS` (Proservis Temporales, Siamo Servicios, Affine, Samalo, Anfibia Transportes, Mendiola). Solo esta línea admite la lista ampliada; las demás siguen con las 3 compañías de la plataforma. |
| `TISO_TITULO` | «Ingreso · reemplazo · NOMBRE», «Ingreso · cargo nuevo · NOMBRE» o «Retiro · NOMBRE». |
| `TISO_DESCRIPCION` | Resumen legible del formulario. |
| `TERC_ID` | Columna nueva: persona que ingresa o se retira (`TERCEROS`). |
| `TISO_DATOS` (jsonb) | Columna nueva. Del formulario: `tipo` (REEMPLAZO, CARGO_NUEVO o RETIRO), `cedula`, `nombre`, `empresa`, `ciudad`, `cargo`, `fecha` (ingreso o retiro), `reemplaza` {`terc_id`, `nombre`, `cargo`, `correo`}, `correo_solicitado`, `correo_actual`, `sistemas[]`, `equipo`, `jefe`, `celular`, `comentario`. De TI: `correo_asignado`, `sistemas_entregados[]`, `respuesta`, `respuesta_para`, `respuesta_envio`, `resultado` (completada, rechazada o anulada), `motivo`, `efecto_aplicado`. Las migradas guardan `codigo_gh` (GH-0001). |
| `USER_ID`, `TISO_SOLICITANTE*` | Quien pidió en Gestión Humana. |
| `TISO_VENCESOLUCION` | La fecha de ingreso (8:00) o de retiro (18:00), si es posterior al límite del SLA (2 horas laborales). |

`TIC_DIRECTORIO` también tiene `TERC_ID` (el correo corporativo enlazado al tercero).

Estos casos **no cuentan** en los 14 KPI, las horas, los costos, los recurrentes ni los tableros: `DatosPlataformaServicio::casos()` excluye la línea. Sí aparecen en la bandeja de casos, en «Mis solicitudes» de quien pidió y en la carga de los técnicos.

### 2.3 Formulario de ingreso

**Persona que ingresa:**
- Cédula: solo dígitos, de 6 a 12. Al salir del campo se busca en `TERCEROS`.
- Nombre en MAYÚSCULAS, empresa, ciudad, fecha de ingreso y celular.

**Si reemplaza a alguien:**
- Se busca a la persona reemplazada entre los terceros y se copian su cargo y su correo (editables).
- Si no se escribe cargo, se usa el de la persona reemplazada.
- No se sobrescriben la empresa y la ciudad de quien ingresa (`UsuarioEquipo.jsx:95-113`).

**Si es cargo nuevo:**
- Cargo obligatorio, con sugerencias de `CARGOS`, del original y de los ya usados.
- Correo a crear: opcional. Si se deja vacío, lo define TI.

**Además:** jefe inmediato, equipo (asignar, reutilizar el de la persona reemplazada, alquilar o no requiere), sistemas que necesita (HELPDESK, TR3, SORTTIME, SAP, SOLVIX) y comentario.

**Al enviar** (todo en una transacción):
1. Se busca o crea el tercero. Nunca se duplica, y `TerceroObserver` le crea su usuario.
2. Se crea el caso con `CasosServicio::crear` (los roles de Gestión Humana tienen `tic-solicitar`).
3. No se permiten dos casos abiertos de la misma persona.

### 2.4 Formulario de retiro

- Persona: búsqueda de tercero. Se muestran cédula, cargo y correo.
- Empresa, ciudad, cargo, correo a inactivar, fecha de retiro (obligatoria) y comentario.
- **No** se inactiva nada al enviar. La inactivación ocurre cuando TI resuelve el caso.

### 2.5 Atención de TI y estados

Los estados son los del caso: Nuevo → Asignado / En proceso → Resuelto → Cerrado. El cierre lo confirma quien pidió, o un administrador.

TI usa el panel «Solicitud de usuario de Gestión Humana» del detalle del caso (`CasosUsuarioServicio`, rutas `tic.pti.casos.usuario` y `tic.pti.casos.usuario.rechazar`):
- **Completar:** correo creado (obligatorio en un ingreso), sistemas entregados, nota y respuesta.
  - La respuesta trae la plantilla de credenciales del original (`RespuestaSolicitud.jsx:62-79`, con la cédula como contraseña), **que el usuario decidió conservar (D4)**. TI puede editarla.
  - Sale por `CorreoTiServicio` (forzada) a quien TI indique; por defecto, el correo creado y quien pidió.
  - Se agrega un comentario público y el caso queda Resuelto, a cargo de quien lo atendió si no tenía responsable.
- **Rechazar:** con motivo, como comentario público. El caso queda Resuelto (Cerrado si lo hace un administrador) y no se toca a la persona.
- Ya no existen «tomar», «anular» ni el historial propio: el caso se toma como cualquier otro y el seguimiento es el del caso.

**Efecto en la persona.** Lo aplica `GestionHumana/Backend/Eventos/Escuchas/CasosUsuarioEscucha`, que escucha `CasoResuelto` y `CasoCerrado` de Tic. Se aplica una sola vez, y nunca si la solicitud se rechazó.
- Ingreso:
  - el tercero queda activo;
  - si su usuario de OpForce no tiene correo real (`…@sinemail.com`), toma el correo creado;
  - el correo queda activo en `TIC_DIRECTORIO` con su `TERC_ID`.
- Retiro:
  - el tercero queda inactivo (`TERC_ACTIVO = false`) y sus correos, inactivos en `TIC_DIRECTORIO`;
  - el usuario de OpForce no se toca (D6 sigue abierta).

**Avisos:** la respuesta de TI sale siempre. Los avisos generales de la mesa (caso nuevo para TI, caso resuelto para quien pidió…) llegarán cuando se active `AvisosMesaEscucha` de Tic, en una fase pendiente. Mientras tanto, TI ve las solicitudes nuevas en su bandeja.

**Permisos:**
- `gh-solicitudes-ti-crear`: crear y listar. Quien lo tiene ve en solo lectura todos los casos de esta línea.
- `gh-solicitudes-ti-atender` se borró: TI atiende con `tic-gestionar` o `tic-admin`.

**Migración de lo que había.** Cada fila de `GH_SOLICITUDES_TI` pasó a un caso y su historial, a notas del caso:

| Estado en Gestión Humana | Estado del caso |
|---|---|
| PENDIENTE | Nuevo |
| EN_PROCESO | En proceso, a cargo de quien la atendía |
| COMPLETADA | Cerrado |
| RECHAZADA, ANULADA | Cerrado, con un comentario del motivo |

En producción había una sola (GH-0001: reemplazo, en proceso).

---

## 3. Parte B: Usuarios corporativos y cupos

`/gestion-humana/usuarios-activos` (`gesthum`, `gesthum-admin`, `ti-admin`).

**Tarjetas globales:**
- Activos: correos activos en `TIC_DIRECTORIO` enlazados a un tercero.
- Solicitudes pendientes en TI.
- Capacidad total: suma de cupos. En el original esta tarjeta mostraba los activos (`MetricasGlobales.jsx:77`); aquí se corrige.

**Tarjeta por empresa:**
- Activos, pendientes (solicitudes de ingreso en curso de esa empresa), cupo y porcentaje = round(activos / cupo × 100).
- Se marca en rojo si pasa el 100 %.

**Filtros:** empresa, ciudad y búsqueda por nombre, correo o cédula.

**Tabla:** nombre (con cargo), correo, cédula, empresa, ciudad y estado.

**Cupos:** tabla nueva `GH_CUPOS_EMPRESA` (empleador, cupo, vigente desde), editable por `gesthum-admin`. Valores iniciales de `src/components/UsuariosActivos/constants/capacidades.js`: Proservis Temporales 130, Affine 13, Siamo 34, Samalo 1, Anfibia 6, Mendiola 1.

---

## 4. Parte C: Presupuesto de personal

### 4.1 Modelo

| Original (Firestore) | OpForce | Notas |
|---|---|---|
| `presupuesto_plazas` | ❌ `GH_PLAZAS` (`GHPL_`) | Empleador, cargo base (`CARG_ID`), centro de costo, ciudad, estado (`ACTIVA`/`CERRADA`), **fecha de cierre** (en el original el cierre se aplicaba hacia atrás). |
| `presupuesto_asignaciones` | ❌ `GH_PLAZAS_OCUPACIONES` (`GHPO_`) | Plaza, `TERC_ID` (no un nombre suelto), contrato, nivel ARL 1-5, salario **inicial**, bono, fecha inicio, fecha fin, tipo de fin (`RENUNCIA`/`DESPIDO`/`FIN_CONTRATO`), motivo, origen (`MANUAL`/`IMPORTACION`). |
| `presupuesto_ajustes` | ❌ `GH_PLAZAS_AJUSTES` (`GHPA_`) | Ocupación, **fecha efectiva**, tipo (`CAMBIO_CARGO`/`AJUSTE_SALARIAL`), cargo nuevo, salario nuevo, motivo. Ya **no** se sobrescribe la ocupación: el salario y el cargo de cada mes se calculan con los ajustes vigentes a esa fecha. |
| `presupuesto_movimientos` | ❌ `GH_PLAZAS_MOVIMIENTOS` (`GHPM_`) | Plaza, **periodo de la fecha efectiva** (en el original siempre era el mes actual), tipo, motivo, origen. |
| Constantes en `motorCostoNomina.js` | ❌ `GH_PARAMETROS_NOMINA` (`GHPN_`) por año | SMLV, auxilio de transporte, porcentajes, tabla ARL, exoneración sí/no. 2026: SMLV 1.423.500, auxilio 249.095. |

### 4.2 Motor de costo (servicio puro con PHPUnit)

`app/Modulos/GestionHumana/Backend/Servicios/Motor/CostoNomina.php` reproduce `calcularCosto(salario, riesgo, bono)` (`src/models/utils/motorCostoNomina.js:61-98`):

**Devengado:**
- Auxilio de transporte = 249.095 si el salario ≤ 2 SMLV (sin contar el bono); si no, 0.
- Devengado = salario + auxilio + bono.

**Prestaciones:**
- Cesantías = devengado × 8,33 %.
- Intereses de cesantías = cesantías × 12 %.
- Prima = devengado × 8,33 %.
- Vacaciones = salario × 4,17 %.

**Seguridad social del empleador** (sobre el salario):
- Salud 8,5 %.
- Pensión 12 %.
- ARL según nivel: I 0,522 %, II 1,044 %, III 2,436 %, IV 4,35 %, V 6,96 %.

**Parafiscales:** caja 4 %. El original **no** incluye SENA (2 %) ni ICBF (3 %), pero sí cobra salud 8,5 %, lo cual es inconsistente (D2).

**Totales:** mensual = devengado + prestaciones + seguridad social + parafiscales; anual = mensual × 12.

Además, el original no maneja tope de IBC (25 SMLV) ni salario integral; se incluyen solo si se confirman en D2. Hay que corregir también que el salario llegaba como texto y se concatenaba (`presupuestoPlazasService.js:199`).

### 4.3 Reconstrucción de un mes (servicio puro)

Reproduce `reconstruccionHistorica.js`, con estas correcciones:
- Una plaza está **ocupada** en el mes M si existe una ocupación con inicio ≤ fin de M y (sin fin o fin ≥ inicio de M).
- Si en M salió uno y entró otro, se muestra **quien está al cierre del mes**. En el original se mostraba a quien salió. Hay que confirmarlo (D7).
- El cargo y el salario se toman de la última modificación con fecha efectiva ≤ fin de M.
- La plaza está cerrada solo desde su fecha de cierre.

### 4.4 Pantallas (`/gestion-humana/presupuesto/...`, permiso `gh-presupuesto-*`, para `gesthum-admin` y gerencia)

Hay un selector de empresa en todas las pantallas (Proservis, Siamo y Affine en el original; se toman de `EMPLEADORES`).

| Pantalla | Contenido |
|---|---|
| `resumen` | Periodo (por defecto el último). Total del mes, variación contra el mes anterior y contra el mismo mes del año anterior, personas, costo promedio, curvas de personas y costo, centros de costo y los 6 cargos más costosos, y movimientos del mes. |
| `personas` | Plazas ocupadas (nombre, cargo, centro, ciudad, costo mensual), filtros por texto, centro y ciudad, y lista de vacantes. Se puede **registrar un ingreso**: cédula (busca o crea el tercero), nombre, cargo, centro, ciudad, contrato (4 tipos), ARL, salario, bono, fecha y motivo. El detalle muestra el desglose del costo y permite: cambio de cargo, ajuste salarial, salida (**con fecha**; en el original siempre era hoy), cerrar plaza y editar datos. Todos los movimientos llevan motivo obligatorio. |
| `centros-costo` | Por centro: personas, total mensual y % del total. |
| `plazas` | Línea de tiempo: una fila por plaza y una columna por mes. Cada celda dice «—», vacante, cerrada u ocupada (con nombre, salario y movimientos). Desde una vacante se registra el reemplazo. |
| `comparativo` | Periodos A y B, con atajos «mes anterior» y «mismo mes del año anterior». Por plaza muestra costo A, costo B, variación y qué pasó: nuevo, salida, reemplazo, cambio de cargo, ajuste salarial o sin cambio (en ese orden de prioridad). Al final, totales y diferencia. |
| `simulador` | Centro, cargo, salario, contrato, ARL y bono. Calcula el costo de la plaza nueva y su porcentaje sobre la nómina actual. El reporte recomienda: **≤ 3 %** aprobar, **≤ 8 %** evaluar con el área, **> 8 %** no aprobar (requiere gerencia financiera). Se puede imprimir o descargar en PDF. |
| `importar` | Carga del .xlsx de nómina; ver §4.5. |

### 4.5 Importación del Excel de nómina

Se usa PhpSpreadsheet y se lee la primera hoja. Hay dos formatos, que se detectan solos:
- **«Activos»:** la fila 1 contiene `NUMERO_DOCUMENTO` y `COMPAÑIA`. Columnas: `NUMERO_DOCUMENTO, NOMBRE, CARGO, CENTRO_COSTOS, CIUDAD_RECIDENCIA, SALARIO, TIPO_CONTRATO, FECHA_INGRESO, FECHA_RETIRO, ESTADO, COMPAÑIA, NIVEL_RIESGO`.
- **«Planilla IF8006»:** el encabezado `SUELDO` aparece en alguna de las primeras 15 filas. Columnas: `NUMERO DE DOCUMENTO, NOMBRE COMPLETO, CARGO, CENTRO DE COSTO, CIUDAD DE TRABAJO, SUELDO, TIPO DE CONTRATO, FECHA DE INGRESO, FECHA DE RETIRO, MOTIVO DE RETIRO, ESTADO CONTRATO, NOMBRE CLIENTE, TARIFA %ARL`. La tarifa ARL se convierte al nivel más cercano.

**Clasificación** contra las ocupaciones activas de la empresa, por cédula:
- nuevo ingreso;
- retiro (tiene fecha de retiro);
- cambio de cargo;
- ajuste salarial;
- sin cambio;
- «no vienen en el archivo» (solo aviso).

**Correcciones al original:**
- Una fila con fecha de retiro de alguien que no existe **no** se crea como ingreso activo.
- Los cargos se comparan normalizados (mayúsculas y sin tildes), para no detectar cambios falsos.
- El ingreso, el retiro y el ajuste toman la **fecha del archivo**, no la de hoy.

**Revisión:** se marcan las filas a aplicar y se confirma. Queda un registro de la carga (archivo, usuario, conteos y errores). Las personas se buscan o crean en `TERCEROS`.

**Comando:** `gh:importar-nomina {archivo} --empresa= --dry-run`, para pruebas y cargas masivas.

---

## 5. Parte D: Inventario (sin reconstruir)

- `/gestion-humana/equipos`: **consulta** del inventario de TI ya existente (`/tecnologia/inventario`) para `gesthum`. Muestra equipo, serial, usuario actual, cargo, sede, empresa y estado. Sin acciones.
- En el detalle de cada solicitud (§2) se muestra el equipo que tiene la persona reemplazada o la que se retira.
- El flujo pensado en `ModalAdmin.jsx` (retiro → paz y salvo → inspección → disponible o reparación; asignación prioritaria al reemplazo) es de TI. Si se quiere, se agrega en el módulo de inventario de TI como un pendiente aparte (D8), no en Gestión Humana.

---

## 6. Roles, menú, correo y procesos automáticos

**Roles** (✅ ya existen en producción):

| Rol | Permisos |
|---|---|
| `gesthum` | Solicitudes, usuarios activos y consulta de equipos. |
| `gesthum-admin` | Lo anterior, más cupos y presupuesto. |
| `ti-admin`, `ti-equipo` | Atender solicitudes (caso de TI) y ver usuarios activos. |
| `ti-gerencia` u otro rol | Presupuesto en solo lectura (D9). |

**Permisos nuevos:** `gh-solicitud-*`, `gh-usuarios-activos`, `gh-cupos-edit`, `gh-presupuesto-index`, `gh-presupuesto-edit`, `gh-presupuesto-importar` y `gh-equipos-index`.

**Menú:** opciones nuevas en el área Gestión Humana: «Solicitudes a TI», «Usuarios activos», «Presupuesto de personal» y «Equipos». Se agregan con una migración de `NAVEGACION` como en el §1 de `TRASPASO.md`. Un solo frente toca el menú.

**Correos** (módulo `Correo` de OpForce):
- Aviso a TI cuando se crea una solicitud.
- Aviso a GH cuando cambia de estado.
- Aviso al jefe cuando se completa un ingreso.

Destinatarios en la configuración del módulo. Se elimina la apertura del redactor de Gmail y los `mailto:`.

**Automáticos** (scheduler, fase 3):
- Recordatorio a TI de solicitudes de ingreso cuya fecha de ingreso es mañana y siguen pendientes.
- Aviso a GH cuando una empresa supera su cupo.

**Se eliminan:** Firebase Auth y Firestore, los dos Apps Script, los proxys de Vercel (`api/*.js`), ui-avatars y los `.env` versionados con la configuración de Firebase.

---

## 7. Errores del original corregidos en OpForce

| # | Original | En OpForce |
|---|---|---|
| 1 | Aprobar una inactivación activa al usuario (`estadoService.js:72`). | Cada tipo de solicitud tiene su propio efecto al completarse. |
| 2 | «Enviar y Eliminar» borra la petición y luego lanza un error. | Nada se borra; hay historial de estados. |
| 3 | La contraseña es la cédula y se envía por correo. | No se envían contraseñas. |
| 4 | El ID por contador se sobrescribe; el ID del usuario es el nombre. | Consecutivo de base de datos y `TERC_ID`. |
| 5 | Permisos en el navegador; cualquier cuenta de Google entra. | Roles y permisos de OpForce en el servidor. |
| 6 | Correo inventado `nombre@empresa.com` (`UsuarioEquipo.jsx:145`). | Correo opcional; TI lo define. |
| 7 | La tarjeta «Capacidad total» muestra los activos. | Muestra la suma de cupos. |
| 8 | Los ajustes sobrescriben la asignación y la historia muestra el salario nuevo en meses anteriores. | Ajustes con fecha efectiva. |
| 9 | Movimientos siempre con el mes actual. | Periodo de la fecha efectiva. |
| 10 | Salario guardado como texto y concatenado. | Decimal validado. |
| 11 | El correo de respuesta de un reemplazo llega a la persona **reemplazada**. | Llega al solicitante y a quien ingresa. |
| 12 | Varias definiciones de estado del inventario que no coinciden. | Se usa el inventario de TI. |

---

## 8. Datos a traer

| Fuente | Qué | Cómo |
|---|---|---|
| Firestore `usuarios` + hoja de usuarios | Cuentas corporativas (cédula, nombre, correo, cargo, empresa, ciudad, estado) | Importador `gh:importar-usuarios {archivo}` con `--dry-run` y `--verificar`, desde un .xlsx o .json exportado. Llena `TERCEROS` (busca o crea) y `TIC_DIRECTORIO`. |
| Hoja de peticiones | Histórico de solicitudes (Firestore borra las respondidas) | Opcional: se importa como solicitudes `COMPLETADA` con su fecha. |
| Firestore `presupuesto_*` | Plazas, ocupaciones, ajustes y movimientos | Exportar a .json e importar con `gh:importar-presupuesto`. Si no hay forma de exportarlo, se arranca desde el Excel de nómina más reciente (D10). |
| Firestore `Equipos` y `Asignaciones` | Inventario | Ya está pendiente en la Plataforma TI (hoja FOR-TI-004, `TRASPASO.md` §5). Se cruza contra lo que traiga Firestore. |

---

## 9. Fases

1. **Fase 1, base:**
   - Módulo `app/Modulos/GestionHumana` (clave `gesthum`).
   - Migraciones `GH_*`, columna `TERC_ID` en `TIC_DIRECTORIO`, empleadores que falten, permisos y roles.
   - Motor de costo y reconstrucción como servicios puros con PHPUnit.
   - Importadores con `--dry-run`.
   - Probar en una base de ensayo y aplicar a `zafora_nueva` solo cuando esté limpio.
2. **Fase 2, pantallas.** Frentes que no comparten archivos:
   - **A.** Solicitudes a TI + enlace con el caso de TI.
   - **B.** Usuarios activos y cupos + consulta de equipos.
   - **C.** Presupuesto: resumen, personas, centros, plazas y comparativo.
   - **D.** Simulador, reporte e importación + **menú** (este es el único frente que toca el menú).
3. **Fase 3:** correos y automáticos.
4. **Fase 4:** operar en paralelo con la app de Vercel, conciliar y apagarla.

---

## 10. Dudas para el usuario

**Decisiones del usuario (28-nov-2026):**
- **D1:** crear las 4 empresas que faltan (Proservis Temporales, Affine, Samalo, Mendiola). El NIT y la razón social quedan por completar.
- **D2:** cálculo según exoneración, con un parámetro por empresa. Exonerada: sin salud 8,5 %, SENA ni ICBF. No exonerada: los tres.
- **D4:** **se mantiene la plantilla de credenciales** de TI. OpForce la envía con su correo, y TI puede editarla antes de enviar (reemplaza lo dicho en §2.4 y en §7 #3).
- **D10, datos:** queda **para después**. No se importa nada por ahora. El usuario todavía no sabe cómo quiere esa parte.

Siguen abiertas D3 y D5–D9 (se usa la propuesta mientras no se diga otra cosa).

| # | Duda | Propuesta |
|---|---|---|
| D1 | `EMPLEADORES` solo tiene Siamo y Anfibia. ¿Se crean Proservis Temporales, Affine, Samalo y Mendiola (NIT, razón social)? | Crearlas. |
| D2 | Costo de nómina: ¿la empresa tiene exoneración (Ley 1607, sin salud 8,5 %, SENA ni ICBF para salarios < 10 SMLV)? ¿Se aplica tope IBC y salario integral? | Parámetro «exonerada» por empresa; si es exonerada, sin salud, SENA ni ICBF; si no, los tres. |
| D3 | ¿El presupuesto de personal es para todo el personal administrativo de cada empresa o solo para algunas áreas? | Todo el personal administrativo, por empresa. |
| D4 | Credenciales: ¿TI sigue entregando contraseñas iniciales por correo? | No; cambio obligatorio en el primer ingreso o entrega personal. |
| D5 | ¿Se muestran en el formulario los campos que nunca aparecieron (sistemas, alquilar/asignar equipo, jefe, celular, comentario)? | Sí. |
| D6 | Al completar un retiro, ¿se desactiva el usuario de OpForce de la persona? | Sí, salvo que tenga otro rol activo. |
| D7 | Si en un mes sale una persona y entra su reemplazo, ¿quién aparece? | Quien está al cierre del mes. |
| D8 | ¿Se agrega al inventario de TI el flujo paz y salvo → inspección → disponible/reparación? | Sí, como pendiente de la Plataforma TI. |
| D9 | ¿Quién más ve el presupuesto (gerencia, financiera)? | `gesthum-admin` + un rol de solo lectura. |
| D10 | ¿Hay forma de exportar Firestore (consola de Firebase o credencial de servicio), o se arranca desde el Excel de nómina y la hoja de usuarios? | Arrancar desde los Excel; Firestore solo para el histórico si se puede exportar. |
