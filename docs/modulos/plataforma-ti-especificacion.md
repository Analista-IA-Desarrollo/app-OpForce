# Especificación técnica: Plataforma TI (Apps Script) → OpForce (Laravel 11 + PostgreSQL + Blade/JS, sin React)

**Fuente principal (verdad de producción):**
- `C:\Users\administrator\Desktop\plataforma ti\codigo.gs`: backend, 7 320 líneas, 557 funciones. Citado como `gs:L`.
- `C:\Users\administrator\Desktop\plataforma ti\index.html`: SPA, 5 450 líneas. Citado como `html:L`.

**Documentos de apoyo:**
- `plataforma ti/INTEGRACION-ECOGESTION.md`: cómo funciona hoy el iframe con SSO (`?eco=`).
- `plataforma ti/plataforma-ti-v2/` (React/Express/Firebase, solo mesa de ayuda): **no** es fuente de verdad. Solo confirma el formato de IDs `C-0001` y que los datos salen pestaña por pestaña del Sheet (`scripts/import-sheets.js`).
- OpForce: `docs/ARQUITECTURA.md`, `app/Modulos/{Tic,Infraestructura,PlataformaTi,Correo,Mantenimiento,Activos}`, `app/Integraciones/Google`, `config/plataforma_ti.php`, `docs/modulos/tecnologia.md`, `docs/modulos/plataforma-ti.md`.

**Convenciones de este documento:**
- Los nombres de tablas y columnas siguen el estilo de OpForce: tabla en MAYÚSCULAS con prefijo de módulo, columnas `PREF_NOMBRE` con prefijo de 4 letras, PK `PREF_ID` y trazas `setTraza`.
- "✅ existe / ⚠️ existe y hay que ampliarlo / ❌ nuevo", como en `indega-pantallas-nativas-especificacion.md`.
- Las cadenas entre comillas son textos literales del original. Se conservan tal cual porque los usuarios ya los conocen.

---

## 0. Resumen y hallazgos que cambian el alcance

**Qué es.** La Plataforma TI es la herramienta del área de TI de Proservis Temporales, Siamo Servicios y Affine. Tiene:
- mesa de ayuda con tiempos laborales, alertas, escalamiento, cierre por correo y calificación;
- proyectos y tareas con ROI y horas automáticas;
- 14 indicadores con metas y semáforo, resumen ejecutivo en PDF e informe mensual;
- inventario de equipos con alertas, mantenimientos programados por franjas, actas FOR-TI-002 en Drive con fotos y firma escaneada;
- documentos de calidad sincronizados desde Drive;
- presupuesto leído de un Google Sheet, facturas leídas del Gmail;
- encuesta trimestral de sistemas.

Todo vive en un Google Sheet (18 pestañas) más tres archivos externos (presupuesto con pestaña FACTURAS, inventario FOR-TI-004 y directorio CORREOS CORPORATIVOS) y dos carpetas de Drive.

**Hallazgos que cambian el alcance:**

1. **OpForce ya tiene la mitad del modelo, pero con reglas distintas.**
   - `Tic` tiene mesa (`TIC_SOLICITUDES`), proyectos/tareas y biblioteca.
   - `Infraestructura` guarda los equipos en `ACTIVOS_FICHAS` + `INFRA_ESPECIFICACIONES` y tiene actas de entrega con firma en canvas.
   - `Mantenimiento` tiene órdenes de trabajo y su propio programador.
   - Ninguno reproduce las reglas de la Plataforma TI. Por ejemplo, el SLA de `Tic` usa jornada 7-17 sin almuerzo, factores por prioridad (`MesaServiciosServicio` L37-108) y porcentajes en minutos de reloj.
   - Propuesta: **unir** casos, proyectos, tareas y equipos en esas tablas, **ampliándolas**. Las reglas de cálculo de la Plataforma TI reemplazan las de `Tic` (ver duda D1).
2. **El SLA real no es por prioridad.**
   - `CFG_DEFAULTS` trae `sla_Critica_resp…sla_Baja_res` (gs:97-101), pero `limites_` (gs:335-340) usa **un solo** tiempo de respuesta (`kpi_horas_respuesta`, 2 h laborales) y uno de solución (`kpi_horas_solucion`, 2 h laborales) para todas las prioridades.
   - Las horas laborales son lunes a viernes, 7:30-12:30 y 13:30-17:30, **sin festivos** (`horasLab_` gs:414, `sumaLab_` gs:433).
3. **Hay dos definiciones de "a tiempo".**
   - En `api_indicadores` un caso sin límite cuenta **fuera** de SLA y los tiempos se miden en **horas calendario** (gs:1157-1176).
   - En los KPI y en el resumen ejecutivo (`leq_` gs:3901) un caso sin límite cuenta **dentro**, y la solución se mide en horas laborales.
   - El propio pie del Resumen lo advierte (html:2888). Hay que conservar ambas tal cual o unificarlas (D2).
4. **No se crean casos desde correo.** No existe lectura de Gmail para casos (búsqueda explícita en todo `codigo.gs`). Gmail se usa solo para:
   - enviar desde un alias (`enviarCorreo_` gs:1348);
   - leer **facturas** con la etiqueta `Facturas` (gs:7214-7266) del buzón de la cuenta que publica el script.
5. **"Leído" en Documentos no es confirmación de lectura por usuario.** `Documentos.Leido` guarda el `Modificado` de Drive con que se leyó el encabezado del archivo (gs:4829-4860). No existe flujo de "leí y entendí".
6. **Las actas FOR-TI-002 no se firman en la app.**
   - Se genera una copia de la plantilla de Google Sheets, se llenan celdas fijas (gs:6132-6163), se exporta a PDF por URL, se envía al usuario y se sube el PDF firmado que devuelve (gs:6358).
   - En OpForce no hay Drive: la plantilla debe rehacerse como Blade + dompdf (D10).
7. **El inventario puede vivir en un archivo externo.** Si `inv_sheet_id` está configurado, el Sheet FOR-TI-004 es la **única** fuente (lectura y escritura en vivo con alias de encabezados, gs:3139-3345). Al migrar se importa una vez y OpForce pasa a ser la fuente (D8).
8. **El presupuesto no se edita en la app.**
   - Se lee de otro Google Sheet con una pestaña por compañía, de estructura fija ("Nombre", "TOTAL NÓMINA", "Categoría", "TOTAL GASTOS", meses Ene..Dic) (`readCompanyExt_` gs:1935-1989).
   - Ese mismo archivo guarda la pestaña `FACTURAS`.
   - Las columnas `Salario/AuxTransporte/…/MesIni/MesFin` de `NUM_COLS` (gs:60) son restos de una versión anterior: hoy se leen por encabezado.
9. **Las "horas reales" de proyectos son calculadas, no registradas.**
   - `horasAuto_` (gs:2254-2294) reparte cada día hábil `horas_mes/21,7 × (1 − pct_actividades) − horas de soporte` entre las tareas en curso, ponderado por `HorasEst`.
   - De ahí salen la desviación (KPI 7), el costo real del ROI y la pantalla Desarrollo. La hoja `Horas` ya no existe.
10. **Pantallas que no existen o son código muerto.**
    - No hay pantalla de catálogos (se editan en la hoja), ni de proveedores, ni de cobertura.
    - `coberturaMatriz` (html:4468) y `mantPlanificar` (html:4270) existen pero ninguna vista las llama. El backend sí existe: `api_cobertura`, `api_mantPlan`.
    - Usuarios, configuración y automatizaciones son tarjetas dentro de **Administración**.
    - Mantenimientos y actas son una pestaña dentro de **Inventario**.
    - Hay una sección **Costos por caso** que no está en `config/plataforma_ti.php` (ver §3.4).
11. **Varios procesos usan "propiedades del script" como estado.** Contadores y marcas de "ya avisé" (`rc_`, `sa_`, `av_`, `ri_`, `es_`, `ev_`, `tv_`, `MU_`, `IM_`, `seq_`; gs:1665-5195). En OpForce pasan a una tabla (`TIC_AVISOS`) o a columnas, porque sin ellas los correos se repetirían.
12. **Correos forzados.** La encuesta, sus recordatorios, la alerta de facturas, las actas y la agenda de mantenimientos se envían aunque `notificaciones = NO` (gs:6834, 6988, 7274, 3486, 6316).
13. **Hay acceso sin sesión.** Estos flujos necesitan rutas públicas firmadas con HMAC:
    - botones del correo (tomar, asignar, reasignar, resolver, cerrar, calificar, reabrir), enlaces de 14 días (gs:2561-2760);
    - encuesta (`?s=`, sin vencimiento, gs:6782-6904);
    - además, solicitantes **externos** entran con un código de 6 dígitos al correo para dominios autorizados (`dominios_clientes`, p. ej. clientes como Fareva; gs:2041-2106).

    OpForce hoy solo tiene usuarios internos (D4).
14. **Errores del original que no conviene copiar** (se dejan anotados en su sección):
    - `TipoDisco` no está en `SCHEMA.Inventario` (gs:38). Sin archivo externo no se guarda y la alerta "Disco mecánico" nunca salta.
    - Regla de batería del acta mal escrita (gs:6149).
    - Doble cierre de mantenimientos (gs:3095 + 3557).
    - `api_equipoQR` sin control de rol (gs:5940).
    - `encuesta_auto` nunca se usa (gs:964).
    - El KPI "sistemas" solo encuentra rondas con `Ym` = primer mes del trimestre (gs:4001).
    - Las notas de KPI no se filtran por mes ni compañía (gs:4359).
    - El CSV de KPI ignora "no aplica" (gs:4391).
15. **Compañías.**
    - La Plataforma TI usa nombres de texto (`APP.empresas` gs:10).
    - El inventario además trae Misuper, Mendiola, Anfibia Transportes y La Camelia (gs:3141).
    - En OpForce la compañía es `EMPLEADORES.EMPL_ID`. Hace falta una tabla de equivalencias y decidir qué pasa con las compañías que no existen como empleador (D5).

**Cifras:**
- **12 secciones** del iframe más 6 pantallas o flujos que no están en `config/plataforma_ti.php` (Costos por caso, Administración, portal Solicitante/ingreso, QR de equipo, página pública de acciones de correo, página pública de encuesta). Las 12 son resumen, soporte, indicadores, ejecutivo, proyectos, desarrollo, inventario, documentos, presupuesto, facturas, encuesta y solicitudes.
- **28 tablas** de destino: 6 tablas existentes ampliadas, 22 nuevas, más el núcleo (users, roles/permisos, EMPLEADORES).
- **15 procesos automáticos** (§4).

---

## 1. Modelo de datos

### 1.0 Decisiones transversales

| Tema | Regla |
|---|---|
| **IDs** | El original usa texto con prefijo y contador de 4 dígitos (`nextId_` gs:308-313: `C-0001`, `P-0001`…). El inventario usa máximo+1 (`nextIdInv_` gs:2941: `EQ-0001`). En OpForce la PK es entera y **se conserva el código original** en una columna `*_CODIGOPTI` (único, nullable para lo nuevo). Así funcionan las referencias cruzadas en la importación (`CasoRelacionado`, `ProyectoID`, `TareaID`, `EquipoID`, `Ref`), los QR ya impresos (`?eq=EQ-0001`) y la búsqueda por el código que la gente conoce. Lo nuevo puede seguir mostrando el mismo formato con un accesor (`C-` + id), igual que `Solicitud::codigo` (`TIC-#####`). Ver D6. |
| **Usuarios** | En el original se identifican por **correo** en todas las columnas (`Responsable`, `EmailSolicitante`, `Usuarios.Email`). En OpForce se usa `users.id`, resuelto por `users.email` (único). Los correos que no existen en `users` (solicitantes externos, exempleados) se guardan como texto en columnas `*CORREO` / `*NOMBRE` (D4). |
| **Compañía** | `Empresa` (texto) → `EMPL_ID` con la tabla de equivalencias `config/plataforma_ti.php → empresas` (`'Proservis Temporales' => EMPL_ID`, etc.). `'Todas'` en Documentos → `EMPL_ID = null` + `TIDO_TODAS = true`. |
| **Fechas** | El Sheet guarda objetos Date en la zona del script (`iso_` gs:117 arma `yyyy-MM-ddTHH:mm:ss` local). Todo se interpreta en **America/Bogota**: `timestamp without time zone` como en el resto de OpForce. Columnas DATE_ONLY (gs:59) → `date`; DATE_TIME (gs:55-58) → `timestamp`. |
| **Números** | `NUM_COLS` (gs:60) → `numeric(14,2)` para dinero y horas, `integer` para conteos. |
| **Sí/No** | Columnas con valores `'Sí'/'No'` (`Reincidente`, `Obligatorio`, `Activo`, `Publico`) → `boolean`. |
| **Trazas** | Todas las tablas nuevas con `setTraza` y comentario de tabla. Modelos sobre `ModelWithSoftDeletes`, lo que da auditoría owen-it gratis y reemplaza parte del registro de cambios. |
| **Módulo dueño** | Mesa, proyectos, indicadores, ejecutivo, documentos, presupuesto, facturas, encuesta y administración → `app/Modulos/Tic`, con prefijo `TIC_`. Inventario, mantenimientos, actas y QR → `app/Modulos/Infraestructura`, con prefijo `INFRA_`. `PlataformaTi` queda solo como redirección y se retira en la fase 4. El motor de KPI necesita leer Infraestructura: se declara en "Depende de" de su LEEME, como ya pasa con `AreaMetricsServicio`. |

### 1.1 Mapa hoja → tabla

| Hoja o archivo original | Tabla OpForce | Estado |
|---|---|---|
| Casos | `TIC_SOLICITUDES` (TISO) | ⚠️ reutilizar y ampliar |
| Comentarios (Tipo=Caso) | `TIC_SOLICITUDES_NOTAS` (TISN) | ⚠️ reutilizar y ampliar |
| Comentarios (Tipo=Proyecto/Tarea) | `TIC_PROYECTOS_NOTAS` (TIPN) | ❌ nueva |
| Comentarios (Tipo=Indicador) | `TIC_KPI_NOTAS` (TIKN) | ❌ nueva |
| Casos.Adjuntos (texto `nombre\|url` por línea) | `TIC_ADJUNTOS` (TIAJ) | ❌ nueva |
| Proyectos | `TIC_PROYECTOS` (TIPR) | ⚠️ reutilizar y ampliar |
| Tareas | `TIC_PROYECTOS_TAREAS` (TIPT) | ⚠️ reutilizar y ampliar |
| Requerimientos | `TIC_REQUERIMIENTOS` (TIRQ) | ❌ nueva |
| Usuarios | `users` + roles spatie + `TIC_PERFILES` (TIPF) | ✅ users / ❌ perfil |
| Catalogos | `TIC_CATALOGOS` (TICT) | ❌ nueva |
| Config (CFG_DEFAULTS) | `TIC_CONFIGURACION` (TICF) + valores por defecto en `config/plataforma_ti.php` | ❌ nueva |
| Notificaciones | `TIC_NOTIFICACIONES` (TINF) | ❌ nueva |
| Propiedades del script (marcas de aviso) | `TIC_AVISOS` (TIAV) | ❌ nueva |
| Inventario (local o FOR-TI-004) | `ACTIVOS_FICHAS` (ACFI) + `INFRA_ESPECIFICACIONES` (INES) | ⚠️ reutilizar y ampliar INES |
| InvHistorial | `INFRA_HISTORIAL` (INHI) | ❌ nueva |
| Mantenimientos | `INFRA_MANTENIMIENTOS` (INMA) | ❌ nueva (D9) |
| Mantenimientos.Fotos / Acta / ActaFirmada | `INFRA_MANT_ARCHIVOS` (INMR) | ❌ nueva |
| Cobertura | `TIC_COBERTURA` (TICB) | ❌ nueva (la pantalla es código muerto, D15) |
| IndHistorial | `TIC_KPI_HISTORIAL` (TIKH) | ❌ nueva |
| Proveedores (memoria NIT → categoría) | `TIC_PROVEEDORES` (TIPV) | ❌ nueva (o `PROVEEDORES`, D13) |
| EncRondas | `TIC_ENCUESTAS` (TIEN) | ❌ nueva |
| EncRespuestas | `TIC_ENCUESTAS_RESPUESTAS` (TIER) | ❌ nueva |
| Documentos | `TIC_DOCUMENTOS` (TIDO) | ❌ nueva |
| Presupuesto externo: nómina por compañía | `TIC_PRESUPUESTO_NOMINA` (TPNO) | ❌ nueva |
| Presupuesto externo: gastos por compañía | `TIC_PRESUPUESTO_GASTOS` (TPGA) | ❌ nueva |
| FACTURAS (pestaña del presupuesto) | `TIC_FACTURAS` (TIFA) | ❌ nueva |
| CORREOS CORPORATIVOS (archivo externo) | `TIC_DIRECTORIO` (TIDI) | ❌ nueva (o fuente de Personal, D12) |
| FOR-TI-002 (plantilla de acta) | Vista Blade `infraestructura::mantenimientos.acta-pdf` | ❌ (no es tabla) |
| Festivos (`mant_festivos`) | `esFestivoColombia()` del núcleo + lista extra en `TIC_CONFIGURACION` | ✅ helper existente |

Resultado: **6 tablas ampliadas** (`TIC_SOLICITUDES`, `TIC_SOLICITUDES_NOTAS`, `TIC_PROYECTOS`, `TIC_PROYECTOS_TAREAS`, `INFRA_ESPECIFICACIONES`, `ACTIVOS_FICHAS`, esta última solo como uso), más **22 nuevas**, más el núcleo (users, permisos, roles, EMPLEADORES, audits).

### 1.2 Casos → `TIC_SOLICITUDES` ⚠️

- Origen: `SCHEMA.Casos` (gs:24-27), 38 columnas. Clave `ID`, prefijo `C`.
- Nuevas columnas: migración `2026_12_xx_ampliar_tic_solicitudes_plataforma_ti.php` (`USER_ID` pasa a nullable).

| Hoja (tipo) | PostgreSQL | Estado y regla de conversión |
|---|---|---|
| ID (t, `C-0001`) | `TISO_ID` + **`TISO_CODIGOPTI`** varchar(12) único | ⚠️ nuevo código |
| Creado (dt) | `TISO_FECHACREADO` (traza) | ✅ el importador escribe la traza con la fecha original |
| Origen (t: `Formulario` / `Manual`, gs:156) | **`TISO_ORIGEN`** varchar(15) | ❌ (`formulario`, `manual`, `correo-qr` si se crea desde QR) |
| Empresa (t) | `EMPL_ID` | ✅ por la tabla de equivalencias |
| Linea (t, `APP.lineasSoporte` gs:11) | **`TISO_LINEA`** varchar(80) | ❌ catálogo `LineaSoporte` |
| Solicitante (t, nombre) | **`TISO_SOLICITANTENOMBRE`** varchar(150) | ❌ |
| EmailSolicitante (t) | `USER_ID` (si existe el correo en users) + **`TISO_SOLICITANTECORREO`** varchar(150) | ⚠️ `USER_ID` nullable |
| Asunto | `TISO_TITULO` (150) | ✅ ampliar a 300 (el original no recorta) |
| Descripcion | `TISO_DESCRIPCION` | ✅ |
| Prioridad (`Crítica/Alta/Media/Baja`) | `TISO_PRIORIDAD` (`critica/alta/media/baja`) | ✅ |
| Estado (`Nuevo, Asignado, En proceso, En espera, Resuelto, Cerrado`) | `TISO_ESTADO` (`nueva, asignada, en_curso, en_espera, resuelta, cerrada`) | ✅ (`cancelada` queda sin uso para la Plataforma TI) |
| Responsable (correo) | `TISO_ASIGNADO` (users.id) | ✅ |
| Asignado (dt, fecha de asignación) | **`TISO_FECHAASIGNADO`** timestamp | ❌ |
| PrimeraRespuesta (dt) | `TISO_FECHAPRIMERARESPUESTA` | ✅ |
| Resuelto (dt) | `TISO_FECHARESOLUCION` | ✅ |
| Reincidente (`Sí/No`) | **`TISO_REINCIDENTE`** boolean | ❌ |
| CasoRelacionado (`C-xxxx`) | **`TISO_RELACIONADO`** → `TIC_SOLICITUDES.TISO_ID` | ❌ FK nullable, se resuelve en la 2.ª pasada |
| LimiteRespuesta / LimiteResolucion (dt) | `TISO_VENCERESPUESTA` / `TISO_VENCESOLUCION` | ✅ |
| AlertaResp, AlertaSLA, AlertaPrevResp, AlertaPrevSLA (dt) | **`TISO_ALERTARESP`, `TISO_ALERTASLA`, `TISO_ALERTAPREVRESP`, `TISO_ALERTAPREVSLA`** timestamp | ❌ marcas "ya avisé" (§4.2) |
| Actualizado (dt) | `TISO_FECHAMODIFICADO` | ✅ |
| Cliente, Negocio, Tipo (t, catálogos) | **`TISO_CLIENTE`, `TISO_NEGOCIO`, `TISO_TIPO`** varchar(100) | ❌ (`TICA_ID` queda null, D1) |
| Inicio (dt, inicio real de la atención) | **`TISO_FECHAINICIO`** | ❌ |
| Horas, CostoHora, Costo (n) | **`TISO_HORAS`** numeric(10,2), **`TISO_COSTOHORA`**, **`TISO_COSTO`** numeric(14,2) | ❌ |
| Cerrado (dt) | `TISO_FECHACIERRE` | ✅ |
| Adjuntos (texto `nombre\|url` por línea) | `TIC_ADJUNTOS` | ❌ (§1.5) |
| Calificacion (n 0-5) | `TISO_CALIFICACION` (0 → null) | ✅ |
| Reaperturas (n) | **`TISO_REAPERTURAS`** smallint | ❌ |
| CaidaDesde / CaidaHasta (dt) | **`TISO_CAIDADESDE` / `TISO_CAIDAHASTA`** | ❌ |
| EquipoID (`EQ-xxxx`) | **`ACFI_ID`** → `ACTIVOS_FICHAS` | ❌ FK nullable |
| — | `TIPR_ID` (proyecto) | ✅ sin uso en el original |

**Índices nuevos:** `(TISO_ESTADO, TISO_VENCESOLUCION)`, `TISO_SOLICITANTECORREO`, `EMPL_ID`, `ACFI_ID`, `TISO_CODIGOPTI`.

### 1.3 Comentarios → `TIC_SOLICITUDES_NOTAS` ⚠️ / `TIC_PROYECTOS_NOTAS` ❌ / `TIC_KPI_NOTAS` ❌

- Origen: `Comentarios` = `ID, Tipo, Ref, Fecha, Autor, Texto, Publico` (gs:33). Prefijo `M`.
- `Tipo` ∈ `Caso | Tarea | Proyecto | Indicador` (gs:322, 4366).

| Hoja | `TIC_SOLICITUDES_NOTAS` (Tipo = Caso) |
|---|---|
| ID | `TISN_ID` + **`TISN_CODIGOPTI`** |
| Ref | `TISO_ID` (por `TISO_CODIGOPTI`) |
| Fecha | `TISN_FECHACREADO` |
| Autor (nombre visible, o `Sistema`) | `USER_ID` (por nombre de usuario del equipo si coincide) + **`TISN_AUTORNOMBRE`** varchar(150) |
| Texto | `TISN_TEXTO` |
| Publico `Sí/No` | `TISN_TIPO`: `Sí` → `comentario`; `No` → `interna`; Autor `Sistema` → `sistema` |

**Reglas que dependen del texto y hay que conservar:**
- `'Reabierto: <motivo>'` cuenta reaperturas (gs:3917, 1471).
- `'Solución: …'` lo escribe el botón resolver del correo (`api_accionCorreo` gs:2727-2760).
- `'Cierre automático: …'` (gs:1690).
- `'Asignación automática a …'` (gs:656).

En OpForce conviene una columna **`TISN_EVENTO`** varchar(20), con valores `reapertura | solucion | cierre-auto | asignacion-auto | null`, para no depender del texto. El importador la llena con esos prefijos.

**`TIC_PROYECTOS_NOTAS` (TIPN)** (Tipo = Proyecto o Tarea):
- Columnas: `TIPN_ID`, `TIPR_ID` (FK, cascade), `TIPT_ID` (FK nullable), `USER_ID` nullable, `TIPN_AUTORNOMBRE`, `TIPN_TEXTO` text, `TIPN_PUBLICO` boolean, `TIPN_EVENTO` (`reprogramacion | null`), `TIPN_CODIGOPTI`, trazas.
- Uso: `'Reprogramado: <fecha> → <fecha>. Motivo: …'` lo escribe `saveGenerico_` al cambiar el compromiso (gs:851, 873-878).

**`TIC_KPI_NOTAS` (TIKN)** (Tipo = Indicador; `Ref` = `'<id>|<yyyy-MM>|<empresa>'`, gs:4366-4372):
- Columnas: `TIKN_ID`, `TIKN_INDICADOR` varchar(30) (id del KPI: `respuesta`, `solucion`…), `TIKN_PERIODO` char(7), `EMPL_ID` nullable (null = consolidado), `USER_ID`, `TIKN_AUTORNOMBRE`, `TIKN_TEXTO` varchar(600), trazas.

### 1.4 Proyectos → `TIC_PROYECTOS` ⚠️

- Origen: `SCHEMA.Proyectos` (gs:28-29). Prefijo `P`.
- Validaciones en `HOOKS_.Proyectos` (gs:861-884).

| Hoja | PostgreSQL | Regla |
|---|---|---|
| ID | `TIPR_ID` + **`TIPR_CODIGOPTI`** | |
| Nombre | `TIPR_NOMBRE` (150) | obligatorio: "Escribe el nombre del proyecto." |
| Empresa | `EMPL_ID` | obligatorio |
| Linea (`Desarrollo/Automatización`, gs:12) | **`TIPR_LINEA`** varchar(30) | "Selecciona la línea (Desarrollo o Automatización)." |
| Responsable | `TIPR_RESPONSABLE` | debe ser Admin o Equipo activo (`responsableValido_` gs:384) |
| Estado (`Planeado, En curso, En pausa, Completado, Cancelado`) | **`TIPR_ESTADO`** varchar(15) | ❌ por defecto `Planeado`. `TIPR_FASE` del kanban de Tic se deriva (D7). |
| Prioridad | `TIPR_PRIORIDAD` | por defecto `media` |
| Inicio (d) | `TIPR_FECHAINICIO` | |
| Compromiso (d) | `TIPR_FECHAFINPLAN` | |
| Cierre (d) | `TIPR_FECHAFINREAL` | se pone hoy al pasar a Completado; se borra si sale de Completado |
| AvanceManual (n 0-100) | **`TIPR_AVANCEMANUAL`** smallint | recortado a 0..100 |
| Descripcion | `TIPR_DESCRIPCION` | |
| Creado (dt) | `TIPR_FECHACREADO` | |
| CompromisoOrig (d) | **`TIPR_FECHAFINPLANORIGINAL`** date | se fija la primera vez que hay compromiso; nunca cambia |
| Reprogramaciones (n) | **`TIPR_REPROGRAMACIONES`** smallint | +1 en cada cambio de compromiso, con motivo obligatorio: "Cambiaste la fecha compromiso: escribe el motivo del cambio." |
| BeneficioMensual, MinutosTarea, VecesMes, CostoDirecto, CostoMensual (n) | **`TIPR_BENEFICIOMENSUAL`, `TIPR_MINUTOSTAREA`, `TIPR_VECESMES`, `TIPR_COSTODIRECTO`, `TIPR_COSTOMENSUAL`** numeric | `roiNum_`: no numérico o ≤ 0 → 0, tope 1e12. **CostoDirecto/CostoMensual solo los cambia Admin**; si otro rol los envía se conservan los guardados (gs:880). |
| Obligatorio (`Sí/No`) | **`TIPR_OBLIGATORIO`** boolean | |
| HorizonteMeses (12/24/36) | **`TIPR_HORIZONTEMESES`** smallint | otro valor → 12 (gs:5254-5256) |
| — | `TIPR_OBJETIVO`, `TIPR_PROCESO`, `TIPR_PATROCINADOR` | ✅ existentes, sin uso en el original |

### 1.5 Tareas → `TIC_PROYECTOS_TAREAS` ⚠️

- Origen: `SCHEMA.Tareas` (gs:30-31). Prefijo `T`.
- Reglas en `HOOKS_.Tareas` (gs:885-909).
- **La tarea puede no tener proyecto** ("— Sin proyecto (tarea suelta) —", html:3230). Por eso `TIPR_ID` pasa a **nullable** y se agregan compañía y línea.

| Hoja | PostgreSQL | Regla |
|---|---|---|
| ID | `TIPT_ID` + **`TIPT_CODIGOPTI`** | |
| ProyectoID | `TIPR_ID` (nullable) | si tiene proyecto, Empresa y Linea se copian del proyecto |
| Empresa, Linea | **`EMPL_ID`, `TIPT_LINEA`** | obligatorias si no hay proyecto |
| Titulo | `TIPT_NOMBRE` | "Escribe el título de la tarea." |
| Responsable | `TIPT_RESPONSABLE` | Admin o Equipo activo |
| Estado (`Por hacer, En curso, En revisión, Hecha, Bloqueada`) | **`TIPT_ESTADO`** | `TIPT_HECHA = (estado = Hecha)` se mantiene por compatibilidad |
| Prioridad | **`TIPT_PRIORIDAD`** | por defecto Media |
| Sprint | **`TIPT_SPRINT`** varchar(40) | sin uso en pantalla |
| Compromiso (d) | `TIPT_FECHALIMITE` | |
| Cierre (d) | `TIPT_FECHAHECHA` (pasa a date) | hoy al pasar a Hecha; se borra si sale de Hecha |
| Descripcion | **`TIPT_DESCRIPCION`** text | |
| Creada (dt) | `TIPT_FECHACREADO` | |
| HorasEst (n) | **`TIPT_HORASEST`** numeric(7,1) | 0..5000 |
| Fase (catálogo `Fase`) | **`TIPT_FASE`** varchar(30) | si no está en el catálogo, vacío |
| Inicio (d) | **`TIPT_FECHAINICIO`** | `Por hacer` → vacío. Al salir de `Por hacer` se pone hoy si está vacío. |

**Efecto lateral:** una tarea `En curso` de un proyecto `Planeado` pasa el proyecto a `En curso` y le pone Inicio = hoy si no tenía (gs:904-907).

### 1.6 Requerimientos → `TIC_REQUERIMIENTOS` (TIRQ) ❌

- Origen: `ID, ProyectoID, Codigo, Tipo, Titulo, Descripcion, Criterio, Prioridad, Categoria, TareaID, Creado` (gs:47). Prefijo `RQ`.
- Solo se crean desde "Cargar requerimientos" (`HOOKS_.Requerimientos` lanza error).

| Columna | Tipo |
|---|---|
| `TIRQ_ID` | PK |
| `TIPR_ID` | FK cascade |
| `TIRQ_CODIGO` | varchar(20) |
| `TIRQ_TIPO` | varchar(15) (`Funcional`/`No funcional`) |
| `TIRQ_TITULO` | varchar(160) |
| `TIRQ_DESCRIPCION` | varchar(600) |
| `TIRQ_CRITERIO` | varchar(400) |
| `TIRQ_PRIORIDAD` | varchar(10) |
| `TIRQ_CATEGORIA` | varchar(40) |
| `TIPT_ID` | FK nullable, null on delete: al borrar la tarea queda sin tarea (gs:936) |
| `TIRQ_CODIGOPTI` | |
| trazas | |

### 1.7 Usuarios → `users` + spatie + `TIC_PERFILES` (TIPF) ❌

- Origen: `Email, Nombre, Rol, Linea, Activo, CostoHora` (gs:34), clave `Email`.
- Validación `HOOKS_.Usuarios` (gs:910-917): correo válido, nombre, rol en `Admin/Equipo/Gerencia/Solicitante`, `Activo` `Sí/No`, `CostoHora ≥ 0`.

| Hoja | OpForce |
|---|---|
| Email | `users.email` (búsqueda exacta en minúsculas). Si no existe: D4. |
| Nombre | `users.name` (no se sobrescribe si ya existe) |
| Rol | rol spatie `ti-admin` / `ti-equipo` / `ti-gerencia` (§2). Solicitante no necesita rol. |
| Linea ("Línea / especialidad", texto libre; la asignación por línea compara fragmentos, gs:4985) | **`TIPF_LINEA`** varchar(150) |
| Activo | **`TIPF_ACTIVO`** boolean. "Inactivo" en la Plataforma TI no desactiva el usuario de OpForce: solo lo saca de asignación, avisos y listas. |
| CostoHora | **`TIPF_COSTOHORA`** numeric(12,2) |
| — | `TIPF_ID`, `USER_ID` único FK, trazas |

### 1.8 Catalogos → `TIC_CATALOGOS` (TICT) ❌

- Origen: `Lista, Valor` (gs:35). Valores por defecto `CAT_DEFAULTS` (gs:398-403):
  - `Cliente`: Fareva, Laboratorios Edo, Affine, Siamo, Proservis, JN Publicidad, Laboratorios Richmond, TC Buen, Baral, Punto Azul, Diveco, Indega.
  - `Negocio`: Payroll, Gestión Humana.
  - `Tipo`: Soporte, Mejora, Desarrollo, Solicitud, Caída de servicio, Parada programada.
  - `Fase`: Análisis, Diseño, Desarrollo, Pruebas, Implementación, Documentación.
- Si la lista no tiene filas se usan los valores por defecto (`catalogo_` gs:405).
- Columnas: `TICT_ID`, `TICT_LISTA` varchar(30), `TICT_VALOR` varchar(100), `TICT_ORDEN` smallint, `TICT_ACTIVO` boolean, trazas. Único (`LISTA`, `VALOR`).
- **Listas fijas del código** que conviene volver catálogo (semilla, no editable al inicio):
  - `LineaSoporte` (gs:11) y `LineaProyecto` (gs:12).
  - `Prioridad`, `EstadoCaso`, `EstadoProyecto` y `EstadoTarea` quedan como constantes en `Backend/Catalogos`.

### 1.9 Config → `TIC_CONFIGURACION` (TICF) ❌

- Origen: `Clave, Valor` (gs:36). Valores por defecto `CFG_DEFAULTS` (gs:75-101).
- Lectura `cfg_` (gs:317): un valor vacío en la hoja = usar el valor por defecto; claves `p_|sla_|jor_|kpi_|horas_mes|pct_actividades|anio_presupuesto` aceptan coma decimal.
- Columnas: `TICF_ID`, `TICF_CLAVE` varchar(60) único, `TICF_VALOR` varchar(1000), trazas.
- Los valores por defecto se pasan a `config/plataforma_ti.php → defaults`. El servicio `ConfiguracionTiServicio::get($clave)` combina tabla y valores por defecto (caché 10 min, invalidada al guardar).
- Validación al guardar: `api_saveConfig` (gs:951-996). Cada clave se normaliza; todo lo no listado debe ser número ≥ 0, si no: "Valor no válido en "<k>"".

| Clave | Valor por defecto | Uso | ¿Sigue en OpForce? |
|---|---|---|---|
| `notificaciones` | SI | interruptor general de correos no forzados | sí |
| `caso_tomar` | SI | caso nuevo avisa a todo el equipo con botón "Tomar caso" (NO = solo Admin) | sí |
| `asigna_modo` | NO | `NO`/`CARGA`/`LINEA` | sí |
| `asigna_admin` | NO | incluir Admin en asignación automática | sí |
| `escala_sin_tomar_horas` | 4 | escalamiento: sin responsable (h laborales) | sí |
| `escala_vencido_horas` | 8 | escalamiento: vencido (h laborales de atraso) | sí |
| `tarea_vencida_dias` | 1 | recordatorio de tarea vencida desde | sí |
| `tarea_recordar_cada` | 3 | cada N días | sí |
| `tarea_recordar_max` | 3 | máx. recordatorios antes de escalar | sí |
| `informe_mensual` | SI | informe del 1.er día hábil | sí |
| `informe_resumen_pdf` | SI | adjuntar resumen ejecutivo | sí |
| `informe_pdf_graficos` | SI | PDF con gráficas | sí |
| `docs_drive_proservis`, `docs_drive_siamo`, `docs_drive_affine` | '' | carpeta "Publicados" por compañía | D11 |
| `docs_auto` | SI | sincronizar Drive cada mañana | D11 |
| `anio_presupuesto` | año actual | año del presupuesto | sí |
| `correo_copia` | '' | **copia oculta** (BCC, gs:1386) | sí |
| `acceso_clave` | SI | ingreso de Admin con contraseña propia | **no** (login OpForce) |
| `acceso_clave_exigir` | NO | obligar contraseña a Admin | **no** |
| `acceso_codigo` | NO | ingreso de solicitantes por código al correo | D4 |
| `acceso_codigo_roles` | Solicitante | roles que pueden entrar por código | D4 |
| `dominios_clientes` | '' | dominios externos autorizados | D4 |
| `presupuesto_sheet_id` | '' | ID del Sheet de presupuesto | **no** (§1.17) |
| `horas_mes` | 182 | horas laborales al mes (costo hora y horas automáticas) | sí |
| `pct_actividades` | 10 | % del día para reuniones (0..60) | sí |
| `sesion_horas` | 24 | duración de sesión por código (1..720) | D4 |
| `codigo_espera_min` | 30 | espera entre códigos (1..360) | D4 |
| `alerta_pct` | 75 | alerta preventiva al % de tiempo consumido (10..95) | sí |
| `recordatorio_cierre_dias` | 2 | recordar confirmar cierre cada | sí |
| `recordatorio_cierre_max` | 3 | máximo de recordatorios | sí |
| `cierre_auto_dias` | 10 | cierre automático (0 = nunca) | sí |
| `alerta_sin_asignar_horas` | 1 | aviso de caso sin responsable (h **calendario**) | sí |
| `alerta_espera_dias` | 3 | "En espera" olvidado | sí |
| `alerta_sin_mov_dias` | 2 | sin movimiento | sí |
| `alerta_reincidencia` | 3 | casos en 30 días por solicitante o tipo | sí |
| `correo_nombre` | Plataforma TI | nombre del remitente | sí |
| `correo_responder_a` | '' | reply-to | sí |
| `correo_desde` | '' | alias de envío (solo si es alias de Gmail) | D14 |
| `inv_sheet_id` | '' | archivo FOR-TI-004 | **no** (importación única) |
| `correos_sheet_id` | '' | directorio CORREOS CORPORATIVOS | D12 |
| `facturas_activo` | NO | lectura automática de facturas | sí |
| `facturas_etiqueta` | Facturas | etiqueta Gmail | sí |
| `facturas_cuentas` | `facturapt@proservis.com.co=Proservis Temporales;facturapg@proservis.com.co=Siamo Servicios;contabilidad.af@affine.com.co=Affine` | correo destino → compañía | sí |
| `encuesta_auto` | NO | **no se usa** (gs:964) | eliminar |
| `encuesta_sistemas` | `Sorttime;Tri;SAP;FFINE;OpForce` | sistemas a calificar (máx. 15 × 40 car.) | sí (hoy sin editor, D16) |
| `encuesta_empresas` | `Proservis;Siamo;Affine` | filtro del directorio | sí |
| `encuesta_dias_cierre` | 21 | días abierta | sí |
| `encuesta_recordar_dias` | 7 | recordatorio único a los N días | sí |
| `mant_por_dia` | 4 | tope del planificador | sí |
| `mant_min_equipo` | 45 | minutos por mantenimiento (costo) | sí |
| `mant_aviso_dias` | 1 | días hábiles de anticipación del aviso | sí |
| `mant_aviso_usuario` | SI | avisar al usuario del equipo | sí |
| `mant_acta_plantilla`, `mant_acta_carpeta` | '' | plantilla y carpeta de Drive | **no** (Blade + disco local) |
| `mant_acta_usuario` | NO | solo bandera visual (gs:3378) | sí |
| `mant_festivos` | `2026-11-02,2026-11-16,2026-12-08,2026-12-25` | festivos del planificador | se reemplaza por `esFestivoColombia` + lista extra |
| `inv_vida_util_anios` | 5 | vida útil | sí |
| `inv_ram_min_gb` | 8 | RAM mínima | sí |
| `inv_mant_meses` | 12 | ciclo de mantenimiento | sí |
| `inv_costo_reposicion` | 3600000 | costo de reponer un equipo | sí |
| `recurrente_dias` | 90 | ventana de problemas recurrentes | sí |
| `lista_casos_meses` | 12 | la lista de casos trae abiertos + movidos en N meses | sí |
| `recurrente_min_casos` | 3 | mínimo por problema | sí |
| `kpi_meta_1` | 90 | meta de respuesta | sí |
| `kpi_meta_23` | 95 | meta de solución | sí |
| `kpi_horas_solucion` | 2 | **tiempo de solución (h laborales) y objetivo del KPI** | sí |
| `kpi_horas_respuesta` | 2 | **tiempo de primera respuesta (h laborales)** | sí |
| `kpi_min_solucion` | 15 | piso por caso en el KPI de solución (min) | sí |
| `kpi_meta_3` / `_4` / `_22` / `_24` / `_7` / `_10` / `_25` / `_26` / `_14` / `_14_max` / `_27` / `_28` / `_19` | 4.2 / 8 / 4.5 / 100 / 15 / 5 / 100 / 0 / 12 / 24 / 100 / 30 / 100 | metas (§3.3) | sí |
| `kpi_noaplica` | '' | `id:Empresa;…` | sí (mejor tabla, ver §3.3) |
| `kpi_reinc_dias` | 30 | ventana de reincidencia | sí |
| `kpi_cobertura_meses` | 6 | evidencia de cobertura | sí |
| `kpi_costo_hora_default` | 0 | tarifa si nadie tiene costo | sí |
| `jor_m_ini`, `jor_m_fin`, `jor_t_ini`, `jor_t_fin` | 7.5 / 12.5 / 13.5 / 17.5 | jornada laboral | sí |
| `sla_<Prio>_resp/res` | 1/4, 4/9, 9/18, 18/45 | **sin uso** | D3 |

### 1.10 Notificaciones → `TIC_NOTIFICACIONES` (TINF) ❌

- Origen: `Fecha, Tipo, Para, Asunto, Resultado` (gs:37).
- `Resultado` ∈ `Enviado`, `Omitido: notificaciones desactivadas`, `Omitido: sin destinatario`, `Error: <msg>`, más textos libres (`Asignado: <motivo>`, `Revisados N · nuevas …`, `Enviado a X de Y`).
- Columnas: `TINF_ID`, `TINF_FECHA` timestamp, `TINF_TIPO` varchar(40), `TINF_PARA` varchar(1000), `TINF_ASUNTO` varchar(300), `TINF_RESULTADO` varchar(500), `TINF_REFERENCIA` varchar(40) (código del caso, mantenimiento…). Sin trazas, solo inserción. Índice (`TINF_TIPO`, `TINF_FECHA`).
- Lo alimenta un listener de `MessageSent` / `MessageFailed`, o el servicio de envío (§4.1).

### 1.11 Propiedades del script → `TIC_AVISOS` (TIAV) ❌

Reemplaza las marcas en propiedades del script (gs:1665-7289):
- `rc_<caso>` = "cuenta|última" (recordatorio de cierre)
- `sa_<caso>` (aviso sin asignar)
- `av_<caso>` (casos olvidados)
- `ri_<sha>` (reincidencia por grupo, 30 días)
- `es_` / `ev_` `<caso>` (escalamientos)
- `tv_<tarea>` (tarea vencida)
- `MU_<mant>_<fecha>` (aviso al usuario de mantenimiento)
- `IM_<yyyy-MM>` (informe mensual)
- `ult_hor/dia/sem` (última corrida)
- `DOCS_SYNC`, `fac_ultima`

Columnas:

| Columna | Tipo |
|---|---|
| `TIAV_ID` | PK |
| `TIAV_TIPO` | varchar(30) (`cierre`, `sin-asignar`, `olvidado`, `reincidencia`, `escala-sin-tomar`, `escala-vencido`, `tarea-vencida`, `mant-usuario`, `informe-mensual`, `corrida`, `sync-docs`, `facturas`) |
| `TIAV_CLAVE` | varchar(80) (id del caso, hash de grupo, `yyyy-MM`…) |
| `TIAV_CONTADOR` | smallint |
| `TIAV_ULTIMO` | timestamp |
| `TIAV_DATOS` | json (resultado de la última sincronización o lectura) |

Único (`TIAV_TIPO`, `TIAV_CLAVE`).

**Mejora sobre el original:** `rc_` nunca se reinicia al reabrir (gs:1683). Recomendación: borrar la marca al reabrir el caso (D17).

### 1.12 Inventario → `ACTIVOS_FICHAS` + `INFRA_ESPECIFICACIONES` ⚠️

- Origen: `SCHEMA.Inventario` (gs:38-40), 37 columnas. Prefijo `EQ` (máximo+1). Más `TipoDisco` (solo existe en el archivo externo, ver hallazgo 14).
- Listas `INV` (gs:2911-2939):
  - estados `Activo, Inactivo, En reparación, De baja, Donación`;
  - tipos `Portátil, Equipo de mesa, Servidor, Servidor virtual, Alquilado, Router`.
- Validación `HOOKS_.Inventario` (gs:3056-3083).

| Hoja | OpForce | Regla |
|---|---|---|
| ID (`EQ-0001`) | `ACFI_ID` + **`INES_CODIGOPTI`** varchar(12) único | Los QR impresos apuntan a `?eq=EQ-0001`: la ruta del QR debe aceptar ambos. |
| Empresa | `ACTIVOS_FICHAS.EMPL_ID` + **`INES_EMPRESATEXTO`** varchar(80) (para Misuper, Mendiola, Anfibia Transportes y La Camelia, que no son empleadores, D5) | obligatoria: "Indica la compañía del equipo." |
| Ciudad | **`INES_CIUDAD`** varchar(60) | (`ACLO_ID` ubicación opcional) |
| Proceso | **`INES_PROCESO`** varchar(80) | |
| Cargo | **`INES_CARGO`** varchar(100) | |
| Usuario (nombre del usuario actual) | **`INES_USUARIONOMBRE`** varchar(150) + `ACTIVOS_FICHAS.TERC_ID` si el nombre coincide con un tercero | Al cambiar: historial "Traspaso" y `UsuarioAnterior` = anterior |
| UsuarioAnterior | **`INES_USUARIOANTERIOR`** varchar(150) | |
| Tipo | `INES_TIPO` | mapeo: Portátil→`portatil`, Equipo de mesa→`computador`, Servidor→`servidor`, Servidor virtual→**`servidor_virtual`** (nuevo valor), Alquilado→**`alquilado`** (nuevo), Router→`red` |
| Etiqueta (placa) | **`INES_ETIQUETA`** varchar(40) | la alerta "dup" la exige única entre no-baja |
| Estado | `ACTIVOS_FICHAS.ACFI_ESTADO` + `INES_ESTADOTECNICO` + **`INES_ESTADOPTI`** varchar(15) | Activo→ACTIVO/operativo; Inactivo→ACTIVO/operativo con `INES_ESTADOPTI` = Inactivo; En reparación→reparacion; De baja→BAJA/baja; Donación→BAJA/baja con `INES_ESTADOPTI` = Donación. Se conserva el valor original en `INES_ESTADOPTI` para las alertas (D8). |
| SO | `INES_SISTEMAOPERATIVO` | |
| Marca, Modelo, Serial | `ACFI_MARCA`, `ACFI_MODELO`, `ACFI_SERIAL` | serial único (mayúsculas, sin espacios) salvo Servidor virtual: "Ya existe un equipo con ese serial (EQ-xxxx)." |
| NombreEquipo | `INES_HOSTNAME` | |
| Procesador | `INES_PROCESADOR` | |
| RamGB | `INES_RAMGB` (pasa a numeric(6,1)) | |
| DiscoGB | **`INES_DISCOGB`** numeric(8,1) (`INES_ALMACENAMIENTO` sigue como texto libre) | |
| TipoDisco (`Sólido/Mecánico`) | **`INES_TIPODISCO`** varchar(10) | se corrige el bug: ahora sí se guarda |
| Antivirus (`Sí/No/''`) | **`INES_ANTIVIRUS`** boolean nullable | |
| Office | **`INES_OFFICE`** varchar(60) | |
| Cuenta (cuenta registrada / licencia) | **`INES_CUENTA`** varchar(150) | sensible |
| AnyDesk | **`INES_ANYDESK`** varchar(40) | sensible |
| Observaciones | `ACFI_OBSERVACIONES` (300 → ampliar a 1000) | |
| CargadorModelo, CargadorSerial | **`INES_CARGADORMODELO`, `INES_CARGADORSERIAL`** | |
| Celular (número asignado) | `INES_LINEA` (existente, 20) | sensible |
| FormaCompra (`Leasing, De contado, Crédito, Alquilado, Donación`) | **`INES_FORMACOMPRA`** varchar(20) | costo |
| ValorCompra | `ACFI_PRECIOCOMPRA` | costo |
| Proveedor (texto) | **`INES_PROVEEDORNOMBRE`** varchar(150) (+ `PROV_ID` si se resuelve) | costo |
| Factura | **`INES_FACTURA`** varchar(40) | costo |
| FechaFactura | `ACFI_FECHACOMPRA` | costo; base de la edad |
| IngresoPor | **`INES_INGRESOPOR`** varchar(150) | por defecto quien crea |
| FechaIngreso | **`INES_FECHAINGRESO`** date | por defecto hoy; edad si no hay factura |
| UltMantenimiento | `ACFI_FECHAULTIMOMTTO` | |
| Actualizado | `ACFI_FECHAMODIFICADO` | |
| Correo (del usuario) | **`INES_USUARIOCORREO`** varchar(150) | si cambia el usuario y no se da correo, se borra (gs:843) |
| — | `ACFI_CODIGO` (`TI-####`) | se genera como en Infraestructura |
| — | `ACFI_DESCRIPCION` | se arma `Tipo · Marca Modelo` |
| — | `ACGR_ID` | grupo `TI` (`InfraestructuraServicio::grupoTi`) |

### 1.13 InvHistorial → `INFRA_HISTORIAL` (INHI) ❌

- Origen: `ID, Equipo, Fecha, Autor, Tipo, Detalle` (gs:41). Prefijo `HI`.
- Reglas `invHistoria_` (gs:3086-3105):
  - `Alta`: "Equipo registrado[ a nombre de X]".
  - `Traspaso`: "<antes|Sin usuario> → <nuevo|Sin usuario>".
  - `Estado`: "<antes> → <nuevo>".
  - `Mantenimiento`: "Mantenimiento registrado el dd/MM/yyyy".
  - `Edición`: "Se cambió: <etiquetas>".
  - Se agrega " · <nota>" opcional.
- Columnas: `INHI_ID`, `ACFI_ID` FK cascade, `INHI_FECHA` timestamp, `USER_ID` nullable, `INHI_AUTORNOMBRE`, `INHI_TIPO` varchar(15), `INHI_DETALLE` varchar(500), `INHI_CODIGOPTI`, trazas.

### 1.14 Mantenimientos → `INFRA_MANTENIMIENTOS` (INMA) ❌

- Origen: `ID, EquipoID, Empresa, Programada, Hecha, Responsable, Notas, Creado, Acta, Hora, ActaEstado, ActaEnviada, ActaFirmada, ActaDatos, Minutos, CostoHora, Costo, Fotos, ActaHoja` (gs:42). Prefijo `MT`.

| Hoja | PostgreSQL |
|---|---|
| ID | `INMA_ID` + `INMA_CODIGOPTI` |
| EquipoID | `ACFI_ID` FK |
| Empresa | `EMPL_ID` (se copia del equipo al crear) |
| Programada (d) | `INMA_PROGRAMADA` date |
| Hora (min desde 00:00, 0..1439) | `INMA_HORA` smallint nullable |
| Hecha (d) | `INMA_HECHA` date nullable |
| Responsable | `INMA_RESPONSABLE` users.id nullable |
| Notas (≤ 800) | `INMA_NOTAS` varchar(800) |
| Creado | `INMA_FECHACREADO` |
| Minutos (5..600) | `INMA_MINUTOS` smallint |
| CostoHora, Costo | `INMA_COSTOHORA`, `INMA_COSTO` numeric |
| ActaEstado (`'' → Por revisar → Enviada → Firmada`) | `INMA_ACTAESTADO` varchar(12) |
| ActaEnviada (dt) | `INMA_ACTAENVIADA` timestamp |
| ActaDatos (JSON `{chk:{12 claves bool}, obs, cg, datos:{Correo,Cargo,Proceso,Etiqueta,Modelo,SO,Office,Antivirus,WinRAR}}`) | `INMA_ACTADATOS` jsonb |
| Acta (URL del PDF), ActaHoja (ID de la hoja editable), ActaFirmada (URL), Fotos (JSON `[{n,u}]`) | `INFRA_MANT_ARCHIVOS` |

**Índices:** (`ACFI_ID`, `INMA_HECHA`), `INMA_PROGRAMADA`, `INMA_RESPONSABLE`.

**Sincronía con Activos.** Al cerrar un mantenimiento se actualizan `ACFI_FECHAULTIMOMTTO` y `ACFI_FECHASIGUIENTEMTTO`, para que el módulo `Mantenimiento` y la ficha del activo los vean.

**Alternativa (D9):** usar `ORDENES_TRABAJOS` (`ORTR_TIPO = 'PREVENTIVO'`). Se descarta como opción principal porque:
- `ORTR_FECHAEJECUCION` y `ORTR_OBSERVACIONES` no son nulos en la migración base;
- el comando `mantenimiento:programar` genera órdenes desde `MTTO_PLANES` y competiría con el planificador de TI;
- la orden no tiene hora, acta, fotos ni firma.

**`INFRA_MANT_ARCHIVOS` (INMR)** ❌:

| Columna | Tipo |
|---|---|
| `INMR_ID` | PK |
| `INMA_ID` | FK cascade |
| `INMR_TIPO` | varchar(12): `acta`, `acta-firmada`, `fotos` |
| `INMR_ARCHIVO` | ruta en disco `local`: `infraestructura/actas/{INMA_ID}/…` |
| `INMR_ARCHIVONOMBRE` | varchar |
| `INMR_MIME` | varchar |
| `INMR_TAMANO` | integer |
| `INMR_URLEXTERNA` | varchar(500): enlace de Drive de lo importado |
| `INMR_VIGENTE` | boolean (solo el acta vigente; las versiones enviadas quedan con false) |
| trazas | |

### 1.15 Cobertura → `TIC_COBERTURA` (TICB) ❌

- Origen: `ID, Sistema, Email` (gs:43). Prefijo `CB`. Son marcas manuales de "esta persona sabe atender este sistema".
- Columnas: `TICB_ID`, `TICB_SISTEMA` varchar(80), `USER_ID` FK, trazas. Único (`SISTEMA`, `USER_ID`).

### 1.16 IndHistorial → `TIC_KPI_HISTORIAL` (TIKH) ❌

- Origen: `ID, Indicador, Empresa, Periodo, Resultado, Numerador, Denominador` (gs:44). Prefijo `IH`.
- Hoy solo guarda fotos de `vida_util`: una por mes y compañía, sobrescrita cada día hábil (`kpiFoto_` gs:4419).
- Columnas: `TIKH_ID`, `TIKH_INDICADOR` varchar(30), `EMPL_ID` nullable (null = consolidado), `TIKH_PERIODO` char(7), `TIKH_RESULTADO`, `TIKH_NUMERADOR`, `TIKH_DENOMINADOR` numeric(14,4), trazas.
- Único (`INDICADOR`, `EMPL_ID`, `PERIODO`), con `NULLS NOT DISTINCT` (PostgreSQL 15+) o columna `TIKH_ALCANCE` varchar(40) en lugar de `EMPL_ID`.

### 1.17 Presupuesto (archivo externo) → `TIC_PRESUPUESTO_NOMINA` (TPNO) + `TIC_PRESUPUESTO_GASTOS` (TPGA) ❌

**Fuente** (`presupuestoExterno_` gs:1991, `readCompanyExt_` gs:1935-1989):
- Un Google Sheet con **una pestaña por compañía**, con nombre idéntico a `APP.empresas`.
- Error si falta: 'En tu hoja de presupuesto no encontré la pestaña "<nombre>". El nombre debe ser idéntico.'
- Se busca por columna A:
  - fila `NOMBRE` = encabezado de nómina;
  - fila que empieza con `TOTAL N` = fin de nómina;
  - fila que empieza con `CATEGOR` = encabezado de gastos;
  - fila que empieza con `TOTAL GASTOS` = fin de gastos.
- Encabezados normalizados (minúsculas, sin tildes, no alfanumérico → espacio). Coincidencia exacta y luego "empieza por".

**Nómina, una fila por colaborador** (se ignora si salario = 0):

| Encabezado | ¿Obligatorio? | Columna |
|---|---|---|
| A (nombre) / B (cargo) | — | `TPNO_NOMBRE` varchar(150), `TPNO_CARGO` varchar(150) |
| `salario basico` | sí | `TPNO_SALARIO` |
| `aux transporte` + `otro auxilio` | no | `TPNO_AUXTRANSPORTE`, `TPNO_OTROAUXILIO` |
| `bonif no prestacional`, `bonif prestacional` | no | `TPNO_BONIFNOPREST`, `TPNO_BONIFPREST` |
| `salud, pension, arl, caja comp, icbf, sena` | sí | `TPNO_SALUD`, `TPNO_PENSION`, `TPNO_ARL`, `TPNO_CAJA`, `TPNO_ICBF`, `TPNO_SENA` |
| `cesantias, int cesantias, prima, vacaciones` | sí | `TPNO_CESANTIAS`, `TPNO_INTCESANTIAS`, `TPNO_PRIMA`, `TPNO_VACACIONES` |
| `total costo mensual` | sí | `TPNO_COSTOMENSUAL` |
| `ene … dic` (costo de ese mes; > 0 = mes activo) | sí | `TPNO_M01 … TPNO_M12` numeric(14,2) |
| `mes inicio`, `mes fin` | no (solo informativos) | `TPNO_MESINI`, `TPNO_MESFIN` smallint |
| — | — | `TPNO_ID`, `EMPL_ID`, `TPNO_ANIO` smallint, `USER_ID` nullable (por nombre, ver costo hora), trazas |

**Gastos** (filas entre Categoría y TOTAL GASTOS; se ignoran las de total 0):
- Columnas: `TPGA_ID`, `EMPL_ID`, `TPGA_ANIO`, `TPGA_CATEGORIA` varchar(100) (por defecto `Otros`), `TPGA_CONCEPTO` varchar(200) (por defecto `Sin concepto`), `TPGA_M01 … TPGA_M12`, trazas.

**Derivados por mes activo** (se calculan, no se guardan):
- salarios = salario;
- auxilios = aux + otro;
- seguridad social = Σ 6 aportes;
- prestaciones = Σ 4 prestaciones;
- `costoAnual = Σ meses`;
- `mesesActivos = #meses > 0`.

**Propuesta (D18):** OpForce pasa a ser la fuente. Se carga cada año subiendo el **mismo .xlsx** (parser idéntico con PhpSpreadsheet) o se edita en pantalla. El parser reutiliza los textos de error del original.

### 1.18 FACTURAS → `TIC_FACTURAS` (TIFA) ❌

- Origen: pestaña `FACTURAS` del Sheet de presupuesto.
- Columnas `FAC_COLS` (gs:7079): `Fecha, Mes, Compañía, Proveedor, NIT, Factura, Categoría, Concepto, Subtotal, IVA, Total, Estado, Origen, Mensaje`.
- Lectura por posición (gs:7174): A Fecha, C Compañía, D Proveedor, E NIT, F Factura, G Categoría, H Concepto, I Subtotal, J IVA, K Total, L Estado (por defecto `Procesada`), M Origen, N Mensaje.

| Hoja | PostgreSQL |
|---|---|
| Fecha | `TIFA_FECHA` date |
| Mes (`'yyyy-MM` texto) | se deriva de la fecha |
| Compañía | `EMPL_ID` nullable |
| Proveedor | `TIFA_PROVEEDOR` varchar(200) |
| NIT (sin DV, solo dígitos) | `TIFA_NIT` varchar(20) |
| Factura | `TIFA_NUMERO` varchar(40) |
| Categoría | `TIFA_CATEGORIA` varchar(100) (`'No es de TI'` = ignorar) |
| Concepto | `TIFA_CONCEPTO` varchar(200) |
| Subtotal, IVA, Total | `TIFA_SUBTOTAL`, `TIFA_IVA`, `TIFA_TOTAL` numeric(16,2) (nota crédito en negativo) |
| Estado (`Procesada, Por revisar, Por clasificar, Ignorada`) | `TIFA_ESTADO` varchar(15) |
| Origen (`https://mail.google.com/mail/u/0/#all/<id>[ · XML\| · PDF (OCR)]`) | `TIFA_ORIGEN` varchar(300) |
| Mensaje (id de Gmail) | `TIFA_MENSAJEID` varchar(40) |
| — | `TIFA_ID`, `TIFA_ARCHIVO` (XML/PDF guardado), trazas |

**Índices:**
- único parcial (`TIFA_NIT`, `TIFA_NUMERO`) where `NUMERO <> ''` (deduplicación dura, gs:7230);
- índice (`TIFA_NIT`, mes, `round(TOTAL)`) para la deduplicación suave;
- `TIFA_MENSAJEID`.

### 1.19 Proveedores → `TIC_PROVEEDORES` (TIPV) ❌

- Origen: `NIT, Nombre, Categoria, Actualizado` (gs:45), clave NIT. Es la memoria "este NIT va a esta categoría del presupuesto" (`facRecordar_` gs:7191).
- Columnas: `TIPV_ID`, `TIPV_NIT` varchar(20) único, `TIPV_NOMBRE`, `TIPV_CATEGORIA`, trazas.
- Existe `PROVEEDORES` (PK `PROV_ID`, usado por Activos y Compras) con columnas por revisar (D13).

### 1.20 Encuestas → `TIC_ENCUESTAS` (TIEN) + `TIC_ENCUESTAS_RESPUESTAS` (TIER) ❌

**EncRondas** (gs:46, prefijo `ER`) → `TIC_ENCUESTAS`:

| Columna | Tipo |
|---|---|
| `TIEN_ID` | PK |
| `TIEN_CODIGOPTI` | |
| `TIEN_PERIODO` | varchar(10) (`T4 2026`) |
| `TIEN_YM` | char(7) (primer mes del trimestre) |
| `TIEN_NOMBRE` | varchar(100) |
| `TIEN_TIPO` | varchar(10) (`Normal`/`Prueba`) |
| `TIEN_ESTADO` | varchar(12) (`Programada, Abierta, Cerrada, Cancelada, Omitida`) |
| `TIEN_CREADA` | timestamp |
| `TIEN_CIERRA` | date |
| `TIEN_SISTEMAS` | jsonb (lista) |
| `TIEN_CREADOR` | varchar(150) (`Automático`) |
| `TIEN_AUTO` | boolean |
| `TIEN_RECORDADA` | timestamp |
| `TIEN_ENVIO` | date |
| `TIEN_REPETIR` | boolean |
| trazas | |

**EncRespuestas** (gs:46, prefijo `ES`) → `TIC_ENCUESTAS_RESPUESTAS`:

| Columna | Tipo |
|---|---|
| `TIER_ID` | PK |
| `TIEN_ID` | FK cascade |
| `TIER_CODIGOPTI` | |
| `TIER_CORREO` | varchar(150) |
| `TIER_NOMBRE` | varchar |
| `EMPL_ID` / `TIER_EMPRESA` | |
| `TIER_ENVIADA` | timestamp |
| `TIER_RESPONDIO` | timestamp |
| `TIER_CALIFICACIONES` | jsonb `{"<sistema>": 1..5 \| "NA"}` |
| `TIER_COMENTARIOS` | jsonb `{"<sistema>": "texto"}` |
| `TIER_TOKEN` | varchar(64) único: firma del enlace |

### 1.21 Documentos → `TIC_DOCUMENTOS` (TIDO) ❌

- Origen: `SCHEMA.Documentos` (gs:48-49), prefijo `DOC`.
- Listas:
  - `DOC_TIPOS` (gs:4437): Política, Procedimiento, Instructivo, Formato, Manual, Plan, Acta, Informe, Auditoría, Contrato, Requerimientos, Caracterización, Anexo, Perfil de cargo, Documento general, Otro.
  - `DOC_ESTADOS`: Vigente, En revisión, Borrador, Obsoleto.

| Hoja | PostgreSQL |
|---|---|
| ID | `TIDO_ID` + `TIDO_CODIGOPTI` |
| Codigo (≤ 40, p. ej. `POL-TI-001`) | `TIDO_CODIGO` |
| Nombre (≤ 200, obligatorio) | `TIDO_NOMBRE` |
| Tipo | `TIDO_TIPO` varchar(30) |
| Empresa (o `Todas`) | `EMPL_ID` nullable + `TIDO_TODAS` boolean |
| Proceso (≤ 80) | `TIDO_PROCESO` |
| Version (≤ 20) | `TIDO_VERSION` |
| Estado | `TIDO_ESTADO` varchar(12) |
| Responsable (Admin o Equipo) | `TIDO_RESPONSABLE` users.id |
| Fecha (d) | `TIDO_FECHA` |
| Revision (d, próxima revisión) | `TIDO_REVISION` |
| Enlace (https://, ≤ 500) | `TIDO_ENLACE` |
| Descripcion (500), Etiquetas (200), Entidad (100), Alcance (300) | `TIDO_DESCRIPCION`, `TIDO_ETIQUETAS`, `TIDO_ENTIDAD`, `TIDO_ALCANCE` |
| Creado, Actualizado | trazas |
| DriveID | `TIDO_DRIVEID` varchar(80) único nullable |
| Ruta (≤ 300) | `TIDO_RUTA` |
| Origen (`Drive` o vacío = manual) | `TIDO_ORIGEN` varchar(10) |
| Modificado (dt Drive) | `TIDO_MODIFICADODRIVE` |
| Encabezado (`'', SI, SIN, ERROR, NO`) | `TIDO_ENCABEZADO` varchar(6) |
| Leido (= Modificado con que se leyó el encabezado) | `TIDO_LEIDOMODIFICADO` timestamp |
| — | `TIDO_ARCHIVO`, `TIDO_ARCHIVONOMBRE` (si se sube el archivo a OpForce en vez de enlazar a Drive) |

**Unicidad:** (`lower(CODIGO)`, `EMPL_ID`/`TODAS`, `VERSION`) cuando hay código: "Ya existe <Codigo> versión <V> para <Empresa>. Cambia la versión o el código." (gs:4444-4465).

### 1.22 CORREOS CORPORATIVOS → `TIC_DIRECTORIO` (TIDI) ❌

- Origen: archivo externo `correos_sheet_id`, pestaña `CORREOS CORPORATIVOS` (o nombre que coincida con `/correos?corporativos?/`).
- Columnas fila 1: `NOMBRES`/`NOMBRE` (obligatoria), `CORREO` (obligatoria), `ESTADO` (si existe, solo filas `active`), `EMPRESA`.
- Se ignoran nombres `libre`, `na`, `n/a` y correos inválidos (`dirLeer_` gs:6690-6710).
- Clave de búsqueda `dirClave_` (gs:6684): sin tildes, minúsculas, sin partículas `de, del, la, las, los, y`, palabras **ordenadas**.
- Se usa para:
  - destinatarios de la encuesta (filtrados por `encuesta_empresas`);
  - correo del usuario de un equipo (`correoDeNombre_` gs:6726). Si hay varios correos para el mismo nombre, se queda con el del dominio de la compañía, y solo si queda uno.
- Columnas: `TIDI_ID`, `TIDI_NOMBRE` varchar(150), `TIDI_CLAVE` varchar(150) indexada, `TIDI_CORREO` varchar(150) único, `TIDI_EMPRESA` varchar(80), `EMPL_ID` nullable, `TIDI_ACTIVO` boolean, trazas.
- Se recarga subiendo el .xlsx, o se reemplaza por los correos de empleados activos de Personal (D12).

### 1.23 Archivos (Drive) → disco `local`

| Origen | Destino OpForce |
|---|---|
| Adjuntos de casos: carpeta `Plataforma TI - Adjuntos` (`carpetaAdjuntos_` gs:2170), archivo `<CasoID>_<nombre>`, compartido "cualquiera con enlace" | `TIC_ADJUNTOS` + `storage/app/tic/solicitudes/{TISO_ID}/` |
| Actas: carpeta `Plataforma TI - Actas de mantenimiento` y subcarpeta `Firmadas` (gs:6116-6122, 6366) | `INFRA_MANT_ARCHIVOS` + `storage/app/infraestructura/actas/{INMA_ID}/` |
| Documentos de calidad (carpetas "Publicados <compañía>") | `TIC_DOCUMENTOS.TIDO_ENLACE` (sigue en Drive) o `TIDO_ARCHIVO` (D11) |

**`TIC_ADJUNTOS` (TIAJ)** ❌:

| Columna | Tipo |
|---|---|
| `TIAJ_ID` | PK |
| `TISO_ID` | FK cascade |
| `TIAJ_NOMBRE` | varchar(120) |
| `TIAJ_ARCHIVO` | ruta, nullable |
| `TIAJ_URLEXTERNA` | varchar(500), nullable (enlace de Drive importado) |
| `TIAJ_MIME` | varchar(100) |
| `TIAJ_TAMANO` | integer |
| `USER_ID` | nullable |
| trazas | |

**Reglas** (`api_adjuntar` gs:2195-2226):
- extensiones `png, jpg, jpeg, gif, webp, pdf, txt, log, csv, doc, docx, xls, xlsx, ppt, pptx, zip`;
- 4 MB por archivo, 3 por envío, 10 por caso;
- Gerencia no adjunta: "Tu rol es de solo lectura.";
- el solicitante solo adjunta en sus casos.

### 1.24 Plan de importación desde el .xlsx

**Comando:** `php artisan tic:importar-plataforma {archivo.xlsx} {--solo=Casos,Proyectos…} {--dry-run} {--presupuesto=ruta.xlsx} {--inventario=ruta.xlsx} {--directorio=ruta.xlsx}`.
- Ubicación: `app/Modulos/Tic/Backend/Comandos/ImportarPlataformaTiComando.php`, con servicio `Backend/Servicios/Importacion/ImportadorPlataformaTiServicio.php`.
- Usa PhpSpreadsheet (ya está en OpForce).
- Es idempotente: hace upsert por `*_CODIGOPTI`, así que puede correrse varias veces durante el paralelo.

**Entradas:**
1. `.xlsx` del Sheet principal (Archivo → Descargar → Microsoft Excel). Una pestaña por hoja de `SCHEMA` (gs:23-50): Casos, Proyectos, Tareas, Comentarios, Usuarios, Catalogos, Config, Notificaciones, Inventario (solo si no se usa FOR-TI-004), InvHistorial, Mantenimientos, Cobertura, IndHistorial, Proveedores, EncRondas, EncRespuestas, Requerimientos, Documentos.
2. `.xlsx` del Sheet de presupuesto: pestañas por compañía + `FACTURAS`.
3. `.xlsx` del inventario FOR-TI-004, si `inv_sheet_id` estaba configurado.
4. `.xlsx` del directorio CORREOS CORPORATIVOS.

**Orden y conversión:**

| Paso | Pestaña | Notas |
|---|---|---|
| 0 | — | Validar que existan los encabezados de `SCHEMA` (orden libre; buscar por nombre de columna) y la tabla de equivalencias de compañías. Reporte en `--dry-run`: filas por pestaña, correos sin usuario OpForce, compañías sin `EMPL_ID`, fechas no reconocidas. |
| 1 | Config, Catalogos | Upsert por clave. Se omiten `acceso_clave*`, `presupuesto_sheet_id`, `inv_sheet_id`, `mant_acta_*`. |
| 2 | Usuarios | Resolver `users` por email (minúsculas). Si no existe, D4: crear usuario sin contraseña o dejar solo el texto. Asignar rol spatie. Llenar `TIC_PERFILES`. |
| 3 | Inventario (local o FOR-TI-004) | **FOR-TI-004:** reutilizar las reglas de normalización de `invDeFila_` (gs:3228-3245): alias de encabezados `INV_COLS` (gs:3145-3152); compañías `INV_EMP`; tipos `INV_TIPO`; estados `INV_EST`; `invSO_`, `invOffice_`, `invGb_` (TB × 1000), `invDinero_`, `invFecha_` (Date, año suelto → `YYYY-01-01`, número serial de Excel con época 1899-12-30, `d/m/yyyy`); "DISCO DURO" `"256 GB - SOLIDO"` → DiscoGB + TipoDisco. **Filas sin ID** → asignar `EQ-` max+1, como `invAsegurarIdsExterno_`. Crear `ACTIVOS_FICHAS` (grupo TI, `ACFI_CODIGO` TI-####) + `INFRA_ESPECIFICACIONES`. |
| 4 | Casos | 1.ª pasada sin `CasoRelacionado`. Estados y prioridades con el mapeo de §1.2. `EquipoID` → `ACFI_ID` por `INES_CODIGOPTI`. **Las fechas se copian tal cual, sin recalcular límites.** |
| 5 | Casos (2.ª pasada) | `CasoRelacionado` → `TISO_RELACIONADO`. |
| 6 | Casos.Adjuntos | Cada línea `nombre\|url` → `TIC_ADJUNTOS` con `TIAJ_URLEXTERNA`. Opcional `--descargar-adjuntos`, que necesita credencial de Drive (D11). |
| 7 | Proyectos → Tareas → Requerimientos | `Tareas.ProyectoID` y `Requerimientos.TareaID` por código. |
| 8 | Comentarios | Por `Tipo`: Caso → TISN, Proyecto/Tarea → TIPN, Indicador → TIKN (parsear `Ref` `id\|ym\|empresa`). Llenar `TISN_EVENTO` por prefijo de texto. |
| 9 | InvHistorial, Mantenimientos | `Fotos` JSON y `Acta`/`ActaFirmada` (URLs de Drive) → `INFRA_MANT_ARCHIVOS` con `INMR_URLEXTERNA`. `ActaDatos` → jsonb. |
| 10 | Cobertura, IndHistorial, Proveedores, EncRondas, EncRespuestas, Documentos | `EncRespuestas`: generar `TIER_TOKEN` nuevo; los enlaces viejos `?s=` dejan de servir (D19). |
| 11 | Presupuesto (pestañas por compañía) | Parser `readCompanyExt_` (§1.17) → TPNO/TPGA del `anio_presupuesto`. |
| 12 | FACTURAS | Por posición de columna (§1.18). Upsert por `MensajeID` + NIT + Factura. |
| 13 | Notificaciones | Opcional (histórico de 30 días para el panel de automatizaciones). |
| 14 | Directorio | Upsert por correo. |
| 15 | Marcas `TIC_AVISOS` | No vienen en el .xlsx (son propiedades del script). Para que no se reenvíen avisos viejos el primer día, sembrar: `cierre` con contador = `recordatorio_cierre_max + 1` para casos `Resuelto` con más de `dias × max` días; `sin-asignar`, `escala-*` para casos con más de 30 días; `informe-mensual` del mes anterior. |

**Conversión de fechas en el importador:**
- Celda Date de Excel → Carbon en America/Bogota.
- Texto `yyyy-MM-dd[THH:mm[:ss]]` → igual que `parse_` (gs:124).
- Texto `dd/MM/yyyy[ HH:mm]` → formato colombiano.
- Número entre 1990 y 2100 → 1 de enero de ese año (solo en inventario).
- Vacío → null.

**Conversión de números:** `"1.234,5"` → 1234.5 (como `num` en `plataforma-ti-v2/scripts/import-sheets.js`).

**Verificación posterior** (`--verificar`). Recalcula en OpForce y compara contra el original, por mes y compañía:
- los 14 KPI y `api_indicadores` de los últimos 12 meses;
- conteos por estado;
- suma de `Costo`.

Tolerancia 0,1. Es la prueba de aceptación de la fase 1.

---

## 2. Roles y permisos

### 2.1 Cómo decide el original

**Identidad, `ctx_()` (gs:362-378).** El correo sale de una de cuatro vías:
- la sesión de Google;
- un token con prefijo de vía: `c` = contraseña de Admin, `e` = EcoGestion, vacío = código al correo.

Con ese correo:
- Se busca en `Usuarios` activos (`Activo !== 'No'`, gs:344). **Quien no está = `Solicitante`.**
- Token de código (vía vacía): el rol debe estar en `acceso_codigo_roles`. Si no: "SESION: tu acceso por código no incluye este rol."
- Vía `c`: solo Admin.
- Si `acceso_clave_exigir = SI`, un Admin con sesión de Google recibe `NO_AUTH`.

**Permiso por tabla, `PERM` (gs:62-73), aplicado con `need_` (gs:380):**

| Tabla | Leer | Escribir | Borrar |
|---|---|---|---|
| Proyectos, Tareas, Inventario, Mantenimientos, Requerimientos, Documentos | Admin, Equipo, Gerencia | Admin, Equipo | Admin |
| Usuarios | Admin | Admin | Admin |
| Proveedores, EncRondas, EncRespuestas | Admin, Gerencia | Admin | Admin |
| Casos | por reglas propias (abajo) | | Admin (`api_delete` exige Admin para todo, gs:922) |

**Casos (`saveCaso_` gs:611-733, `casosVisibles_` gs:525):**
- **Solicitante:**
  - crea casos (prioridad máxima `Alta`: "Crítica" se baja a Alta, gs:621);
  - ve **solo** los suyos (`EmailSolicitante = su correo`), sin `Responsable`, sin costos y sin notas internas;
  - solo puede cerrar o reabrir un caso `Resuelto` y calificar (`solicitanteActualiza_` gs:742).
- **Equipo:**
  - crea, edita, toma y comenta;
  - **no puede pasar a `Cerrado`**: "El cierre lo confirma quien pidió el caso o un administrador. Marca el caso como Resuelto." (gs:681);
  - no puede fijar la fecha de cierre manual;
  - no ve costos.
- **Gerencia:** solo lectura, con costos. No comenta ni adjunta: "Tu rol es de solo lectura." (gs:806).
- **Admin:** todo, incluida la fecha de cierre manual y el borrado.

**Visibilidad de campos:**
- Costos (`CostoHora`, `Costo`, `CostoDirecto`, `CostoMensual`, `ValorCompra`, `FormaCompra`, `Proveedor`, `Factura`, `FechaFactura`): solo Admin y Gerencia (gs:542, 558, 3007).
- Sensibles del inventario (`Cuenta`, `AnyDesk`, `Celular`): solo Admin y Equipo (gs:3007).
- KPI restringidos (`retorno`, `presupuesto`): solo Admin y Gerencia (`kpiVisibles_` gs:4261).

**Vistas por rol (`vistas()` html:5284-5297):**
- **Admin:** Resumen, Resumen ejecutivo, Indicadores, Encuesta, Casos, Costos por caso, Proyectos, Desarrollo, Inventario, Documentos, Presupuesto, Facturas, Administración.
- **Gerencia:** igual sin Administración. Entra por Resumen ejecutivo.
- **Equipo:** Resumen, Indicadores, Casos, Proyectos, Desarrollo, Inventario, Documentos.
- **Solicitante:** solo Mis solicitudes.

### 2.2 Propuesta en OpForce (spatie)

**Permisos.** Se reutilizan los que ya creó `Tic` (migración `2026_10_28_100001`, L217-225) y se agrega uno.

| Permiso | Existe | Significado | Equivale a |
|---|---|---|---|
| `tic-solicitar` | ✅ (todos los roles) | crear y ver sus casos, comentar, calificar, reabrir | Solicitante |
| `tic-gestionar` | ✅ | atender casos, proyectos, tareas, documentos (escritura), ver sensibles de inventario | Equipo |
| `tic-gerencia` | ❌ nuevo | lectura de todo el módulo **con costos**, presupuesto, facturas, ejecutivo, encuesta, ROI | Gerencia |
| `tic-admin` | ✅ | todo: cerrar casos, borrar, configuración, usuarios, metas, costos ROI, facturas, encuesta | Admin |
| `infra-ver` | ✅ | leer inventario, mantenimientos y actas | Admin, Equipo, Gerencia |
| `infra-gestionar` | ✅ | editar equipos, programar y ejecutar mantenimientos, actas, fotos | Admin, Equipo |

**Roles.** Se crean con `crearPermisos` en la migración de la fase 1:

| Rol | Permisos |
|---|---|
| `ti-admin` | `tic-admin`, `tic-gestionar`, `tic-gerencia`, `infra-ver`, `infra-gestionar` |
| `ti-equipo` | `tic-gestionar`, `infra-ver`, `infra-gestionar` |
| `ti-gerencia` | `tic-gerencia`, `infra-ver` |

Los roles `admin` y `owner` de OpForce siguen pasando todo (`MesaServiciosServicio::puede`, L41-60). Hay que decidir si eso debe darles acceso a costos y nómina (D20).

**Capacidades derivadas** (métodos de `PlataformaTiPermisos`, uno solo para todo el módulo; reemplaza `puede()` de Tic):

| Método | Regla |
|---|---|
| `verCostos()` | `tic-admin` ∨ `tic-gerencia` |
| `verSensiblesInventario()` | `tic-admin` ∨ `tic-gestionar` |
| `esEquipo()` | `tic-admin` ∨ `tic-gestionar` |
| `soloLectura()` | `tic-gerencia` ∧ ¬`tic-gestionar` |
| `puedeCerrarCaso()` | `tic-admin` o el propio solicitante |
| `editaCostosRoi()` | `tic-admin` |
| `verKpiRestringido()` | `verCostos()` |

**Matriz de acciones (resumen):**

| Acción | Solicitante | Equipo | Gerencia | Admin |
|---|---|---|---|---|
| Crear caso | sí (sin Crítica) | sí | no | sí |
| Ver casos | propios | todos | todos | todos |
| Editar / tomar / asignar / resolver | no | sí | no | sí |
| Cerrar caso | si está Resuelto | no | no | sí |
| Fecha de cierre manual | no | no | no | sí |
| Comentario interno | no | sí | no | sí |
| Borrar (caso, proyecto, tarea, equipo, documento, mantenimiento, usuario) | no | no | no | sí |
| Proyectos y tareas: editar | no | sí | no | sí |
| ROI: CostoDirecto / CostoMensual | no | no (no los ve) | ver | editar |
| Indicadores | no | 12 de 14 | 14 | 14 + metas + "no aplica" |
| Notas de análisis de KPI | no | sí | no | sí |
| Resumen ejecutivo, presupuesto, facturas (ver), encuesta (ver), costos por caso | no | no | sí | sí |
| Facturas y encuesta (operar) | no | no | no | sí |
| Inventario: ver / editar / borrar | no | sí / sí / no | sí (sin sensibles) / no / no | sí |
| QR de equipo: ver | básico | completo | completo | completo |
| Administración y configuración | no | no | no | sí |

**Asignación inicial.** El importador lee la hoja Usuarios y asigna `ti-admin`/`ti-equipo`/`ti-gerencia`. `TIPF_ACTIVO = false` quita a la persona de "equipo asignable" sin quitarle el rol. La pantalla de Usuarios de la Plataforma TI se reemplaza por la administración de usuarios y roles de OpForce, más una pestaña "Perfil TI" (línea, costo hora, activo).

**Ingreso:**
- Desaparecen la contraseña propia de Admin (`api_loginClave`, `api_claveDefinir`, `api_claveExigir` gs:6600-6669; hash SHA-256 × 100 en propiedades) y el SSO `?eco=`.
- El acceso por código para externos queda sujeto a D4.

---

## 3. Pantallas y reglas de negocio

### 3.0 Motor común (servicios compartidos)

Estos servicios van en `app/Modulos/Tic/Backend/Servicios/Motor/`. Todo lo demás los usa. Cada uno lleva pruebas unitarias con los casos del original.

#### 3.0.1 Calendario laboral: `CalendarioLaboralServicio`

- **Jornada:** `jor_m_ini`, `jor_m_fin`, `jor_t_ini`, `jor_t_fin` en horas decimales (7.5 = 7:30). Por defecto 7:30-12:30 y 13:30-17:30. Lunes a viernes.
- **`horasLaborales(ini, fin)`** = `horasLab_` (gs:414-430):
  - 0 si alguna fecha es inválida o `fin ≤ ini`;
  - si no, suma por día (solo lunes a viernes) el solape de `[ini, fin]` con cada bloque;
  - resultado en horas con **2 decimales**;
  - tope de 800 días.
- **`sumarHorasLaborales(desde, n)`** = `sumaLab_` (gs:433-451): avanza por bloques hábiles hasta consumir `round(n × 60)` minutos. Tope de 2 000 días; si no alcanza, `desde + n h`.
- **`esHabil(d)`** = lunes a viernes (`esHabil_` gs:1602).
- **`enHorarioLaboral(d)`** = día hábil y `jor_m_ini ≤ hora < jor_t_fin`. El almuerzo cuenta como horario (gs:2812).
- **`sumaHabiles(fecha, n)`** (gs:2239): días hábiles lunes a viernes.
- **`diaHabilMantenimiento(fecha)`** = mismo día o siguiente que no sea sábado, domingo ni festivo (`diaHabil_` gs:3355). **Solo mantenimiento usa festivos.**
- **Festivos (D3):** el SLA del original no los descuenta. Propuesta: bandera `sla_festivos` (por defecto `NO`, para que los números coincidan durante el paralelo). Los festivos salen de `esFestivoColombia()` (`app/Nucleo/Helpers/fechas.php`) más la lista `mant_festivos`.

#### 3.0.2 Límites (SLA) de un caso: `limites(prioridad, desde)`

Implementa `limites_` (gs:335-340):
- `resp = sumarHorasLaborales(desde, kpi_horas_respuesta > 0 ? kpi_horas_respuesta : 2)`
- `res = sumarHorasLaborales(desde, kpi_horas_solucion > 0 ? kpi_horas_solucion : 2)`

La prioridad **no** cambia el tiempo (D3). Cuándo se recalcula:

| Momento | Base | Qué cambia |
|---|---|---|
| Crear | `creado` = `Inicio` si es anterior a ahora, si no ahora (gs:624) | ambos límites |
| Cambio de prioridad | **`Creado`** original (gs:713-717) | ambos límites; se borran las 4 marcas de alerta |
| Reapertura por el equipo (estado sale de Resuelto o Cerrado con `Resuelto` lleno) | ahora (gs:704-708) | solo `LimiteResolucion`; se borran `Resuelto`, `Cerrado`, `AlertaSLA`, `AlertaPrevSLA` |
| Reapertura por el solicitante | ahora (gs:766) | igual, y además `Reaperturas + 1` y comentario público `Reabierto: <motivo>` |

#### 3.0.3 Costo de un caso: `aplicaCosto_` (gs:462-470)

- Si hay `Resuelto` y `Responsable`:
  - `Horas = horasLaborales(Inicio || Asignado || Creado, Resuelto)`;
  - `CostoHora = TIPF_COSTOHORA` del responsable (0 si no tiene);
  - `Costo = round(Horas × CostoHora, 2)`.
- Si no hay `Resuelto`: los tres en 0.
- Se recalcula en cada guardado del caso y en cada reapertura. El valor queda **congelado** en la fila: si cambia el costo hora, los casos viejos no cambian.

#### 3.0.4 Costo hora desde el presupuesto: `actualizarCostoHora_` (gs:1078-1095)

- Solo Admin. Botón "Costo/hora desde el presupuesto".
- Si no hay presupuesto: "Primero conecta tu hoja de presupuesto en Administración > Configuración."
- Para cada usuario `Admin`/`Equipo` se buscan colaboradores de **todas** las compañías del presupuesto con el mismo nombre (`mismoNombre_` gs:1067-1075):
  - tokens en minúsculas, sin tildes, solo letras, de más de 1 carácter;
  - la lista corta debe tener **≥ 2 tokens** y todos deben estar en la larga.
- `CostoHora = round(Σ costoMensual de los que coinciden / horas_mes, 2)`.
- Devuelve `{actualizados[{nombre, costoHora}], sinCoincidencia[], horasMes}`.
- En OpForce se puede enlazar `TPNO.USER_ID` una vez y evitar la comparación por nombre.

#### 3.0.5 Horas automáticas: `horasAuto_` (gs:2254-2294)

Es la base de Desarrollo, del KPI 7 y del costo real del ROI. Algoritmo:
1. `dia = horas_mes / 21.7`; `pct = clamp(pct_actividades, 0, 60) / 100`.
2. **Soporte por día y técnico:** cada caso con `Responsable`, `Horas > 0`, `Inicio` y `Resuelto` reparte `Horas` por igual entre los días hábiles de `Inicio` a `Resuelto`.
3. **Tareas activas por día:** tareas con responsable que no están en `Por hacer` ni `Bloqueada`.
   - Intervalo = [`Inicio` || fecha de `Creada` || hoy, (`Hecha` ? `Cierre` || hoy : hoy)].
   - Peso `w = HorasEst` si > 0, si no **8**.
4. Para cada técnico y día hábil, desde el primer inicio de sus tareas hasta hoy:
   - `libre = dia × (1 − pct) − soporte del día`;
   - si `libre ≤ 0.05` el día se salta;
   - si no, `libre` se reparte entre sus tareas activas ese día en proporción a `w`.
5. Filas `{TareaID, ProyectoID, Email, Fecha, Horas (2 dec.), CostoHora (del usuario), Costo = Horas × CostoHora}`.

En OpForce:
- Se calcula en memoria con caché de 7 minutos (como `CACHE_SEG = 420`), invalidada al guardar casos, tareas o perfiles.
- Opcional: tabla materializada `TIC_HORAS_CALCULADAS`, recalculada por la noche, si el volumen lo pide.

#### 3.0.6 Periodos de KPI: `kpiPeriodo_(ym, step)` (gs:3869-3877)

- `ini = floor((m−1)/step)·step + 1`, `fin = ini + step − 1`.
- Rango [primer día de `ini`, último día de `fin`].
- Etiqueta:
  - step 1: "octubre 2026";
  - step 3: "T<q> <año>";
  - step 6: "S1|S2 <año>".
- `dentro_` compara los primeros 10 caracteres de la fecha.

#### 3.0.7 Formato de números (gs:3880-3894)

- Punto de miles y coma decimal.
- 1 decimal por defecto, quitando `,0`.
- Dinero: `$` + entero.
- Sufijos `' %'`, `' meses'`, `' h'`.
- Signo `+` en KPI con `signo`.
- Vacío: `'—'`.

#### 3.0.8 Caché

- Original: 7 minutos con clave de versión `kpi_ver` que se borra en cada escritura (gs:191, 224).
- En OpForce: clave de versión en caché, borrada por un observer de los modelos TIC/INFRA, por "no aplica" y al cerrar una encuesta.

### 3.1 Resumen (`resumen`)

- Vista `vResumen` (html:2825-2888). Roles: Admin, Equipo, Gerencia.
- Filtros globales: compañía (Consolidado + 3) y año (actual + 1 hasta 2024).
- **Datos:** `api_indicadores(anio)` (gs:1121-1278) y `api_kpisTodo(ym actual)` (gs:4306).

**`api_indicadores(anio)`**, por alcance (consolidado y cada compañía) → `{soporte, proyectos, tareas, responsables}`:

- **`sopMetrics_`** (gs:1157-1176). `delAnio` = casos con `Creado` en el año:
  - `total` = #delAnio.
  - `resueltos` = delAnio con `Resuelto`.
  - `tResolucion` = promedio de (Resuelto − Creado) en **horas calendario**, 1 decimal.
  - `enSLA` = `Resuelto ≤ LimiteResolucion`; **sin límite cuenta fuera**.
  - `pctSLA = enSLA / resueltos × 100`, 1 decimal; null si el denominador es 0 (`pct_` gs:1119).
  - `nResp` = con `PrimeraRespuesta`; `tRespuesta` en horas calendario; `pctRespSLA = PrimeraRespuesta ≤ LimiteRespuesta / nResp`.
  - `pctReinc = Reincidente / total`.
  - Sobre **todos** los casos: `abiertos` (sin `Resuelto`), `vencidos` (abiertos con `LimiteResolucion < ahora`), `sinAsignar`.
- **`soporte_`** (gs:1178-1205): lo anterior más:
  - `porMes`;
  - `porLinea`;
  - `porPrioridad {total del año, abiertos}`;
  - `backlog` por antigüedad de abiertos en días calendario: `0-2 días`, `3-7 días`, `8-14 días`, `Más de 14 días`;
  - `porOrigen {formulario, manual}`.
- **`proyectos_`** (gs:1207-1236):
  - `avance` = 100 si Completado; si no, `round(hechas / tareas × 100)` si hay tareas; si no, `AvanceManual`;
  - `activo` = Planeado, En curso o En pausa;
  - `atrasado` = activo y `Compromiso < hoy`;
  - `{total, activos, enCurso, completados, atrasados, avanceProm}`;
  - `lista` de 40 (atrasados primero, luego activos, luego por compromiso).
- **`tareas_`** (gs:1238-1260):
  - delAnio = Creada, Cierre o Compromiso en el año → `total`, `hechas`;
  - sobre todas: `enCurso`, `bloqueadas`, `abiertas`, `vencidas` (≠ Hecha y Compromiso < hoy);
  - `pctATiempo` = hechas con ambas fechas y `Cierre ≤ Compromiso` / hechas con ambas fechas;
  - `porMes`, `porLinea`.
- **`responsables_`** (gs:1262-1278): por responsable de casos o tareas → `casosAsignados, casosResueltos, casosAbiertos, casosVencidos, pctSLA, tResolucion, tareasTotal, tareasHechas, tareasVencidas, pctATiempo`. **Equipo ve solo su fila** (gs:1142).

**Bloques de la pantalla:**
1. **"Qué atender hoy".** Chips si > 0, cada uno con su destino:
   - casos vencidos → Casos;
   - sin responsable → Casos filtrado `resp=_sin`;
   - proyectos atrasados, tareas vencidas, tareas bloqueadas → Proyectos;
   - indicadores en rojo → Indicadores.

   Si no hay nada: "✓ Todo al día: no hay casos vencidos, proyectos atrasados ni indicadores en rojo."
2. **"Soporte":**
   - tarjetas: Casos abiertos (N sin responsable), Vencidos, Solución a tiempo (`pctSLA`), Tiempo de solución;
   - barra de antigüedad;
   - columnas de creados y resueltos de los últimos 6 meses;
   - tabla por línea: Línea, Casos, Abiertos, A tiempo.
3. **"Indicadores del mes":**
   - barra Cumplen / Cerca / No cumplen / Sin meta o datos;
   - "Para revisar": hasta 6 en rojo o amarillo.
4. **"Proyectos y tareas":** activos, atrasados, % de tareas a tiempo, tareas vencidas; 5 proyectos activos con barra de avance.
5. **"Equipo"** (Admin y Gerencia) o **"Mis resultados"** (Equipo): Integrante, Casos abiertos, Vencidos, Resueltos, % a tiempo, Tareas hechas, Tareas vencidas.
6. Pie: "Los tiempos de respuesta y solución del resumen se miden en horas calendario desde que se crea el caso; los indicadores usan la jornada laboral."

**`api_call` usadas:** `api_indicadores`, `api_kpisTodo`.

### 3.2 Casos de soporte (`soporte`) y Mis solicitudes (`solicitudes`)

**Lista** (`vSoporte` html:2891-2932). Roles: Admin, Equipo, Gerencia.
- Datos: `api_list('Casos'[, true])` (gs:547 → `casosVisibles_` gs:525-545):
  - sin `Descripcion` ni marcas de alerta;
  - por defecto, abiertos + `Actualizado || Creado ≥` primer día de (mes actual − `lista_casos_meses`);
  - "Cargar todo el histórico" pide `todo=true`.
- `api_casosResumen` → aviso "La lista trae los abiertos y los movidos en los últimos N meses (x de y)."
- **Filtros:**
  - Estado: "Abiertos" (por defecto), "Resueltos/Cerrados", "Todos" y cada estado.
  - Prioridad.
  - Responsable ("Sin responsable").
  - Texto sobre `ID + Asunto + Solicitante`.
  - Orden Creado desc, páginas de 50.
- **Columnas:** ID, Creado, Compañía, Asunto (+ "Línea · Solicitante"), Prioridad, Estado, Responsable (o botón **Tomar**), Tiempo.
- **Semáforo `slaTxt`** (html:2935-2944):
  - Resuelto o Cerrado: "Resuelto tarde" si `Resuelto > LimiteResolucion`, si no "Resuelto a tiempo".
  - Abierto: `dh = (LimiteResolucion − ahora)` en horas **de reloj**. Si `dh < 0`: "Vencido hace X" (rojo). Si no: "Faltan X" (amarillo si `dh < 4`).
  - Formato `fmtH`: ≥ 48 h → días; ≥ 1 → horas; si no, minutos.
- **Botones:** "Problemas recurrentes" (§3.2.4) y "+ Registrar caso" (equipo).

**Crear caso** (`nuevoCaso` html:2947-2981; `saveCaso_` gs:615-662):
- Campos:
  - Compañía*, "Tipo de soporte"* (línea), Asunto*, Descripción;
  - Prioridad: el equipo ve todas, el solicitante solo Alta/Media/Baja; por defecto Media;
  - Archivos (máx. 3 de 4 MB).
- Solo para el equipo:
  - Responsable, Solicitante, Correo del solicitante, ¿Reincidente?, Caso relacionado, Cliente / Negocio / Tipo;
  - Inicio de la atención;
  - Caída desde / hasta;
  - **Admin:** Fecha de cierre.
- Desde QR se precarga `EquipoID`, Compañía y Asunto `'Equipo <etq>: '`.
- **Reglas al crear:**
  - Errores: "Selecciona una compañía válida.", "Selecciona la línea de soporte.", "Escribe el asunto del caso."
  - `Origen` = `Formulario` (solicitante) o `Manual` (equipo).
  - `Inicio` futuro → ahora; `creado = Inicio` si es anterior.
  - Con `Responsable`: `Estado = Asignado`, `Asignado = creado`, `PrimeraRespuesta = Inicio || ahora`.
  - Con fecha de cierre (solo Admin): `Estado = Cerrado`, `Resuelto = Cerrado = fin` y costo. Error si es anterior al inicio.
  - Sin responsable y abierto: **asignación automática** (§4.4). Fija `Responsable`, `Asignado = ahora`, `Estado = Asignado`, **`PrimeraRespuesta = ahora`** y deja nota privada `Asignación automática a <Nombre> (<motivo>).`
  - Correos: `notifNuevoCaso_` y, si quedó asignado, `notifCasoAsignado_` (§4.1).
  - Luego `api_adjuntar(ID, archivos, alCrear = true)` (sin aviso de adjunto).

**Detalle** (`abrirCaso` html:2983-3102):
- Cabecera: Asunto; "ID · Empresa · Línea · Creado · Origen".
- Descripción: `api_caso(ID)` (gs:572).
- Datos: Solicitante, "Límite de solución" + semáforo, Equipo, Cerrado el, Resuelto el, "Horas laborales [y costo]".
- **"Casos parecidos ya resueltos (solo lo ve el equipo)"** (§3.2.5).
- **Edición del equipo:**
  - Estado (Admin, todos; Equipo, sin `Cerrado`).
  - Prioridad, Responsable, Reincidente, Cliente, Negocio, Tipo, Inicio, Caída desde y hasta (solo si Tipo = "Caída de servicio").
  - Admin: "Fecha de cierre", autollenada con ahora al pasar a Resuelto o Cerrado.
- **Reglas al editar** (`saveCaso_` gs:664-732):
  - Cambio de responsable → `Asignado = ahora`; si estaba `Nuevo` → `Asignado`. Quitar responsable de un `Asignado` → `Nuevo`.
  - Estado ≠ `Nuevo` sin `PrimeraRespuesta` → `PrimeraRespuesta = Inicio || ahora`.
  - Pasar a Resuelto o Cerrado → `Resuelto` = fecha manual (Admin) o ahora. Error si es anterior a `Inicio || Creado`.
  - `Cerrado` = ahora al entrar a Cerrado; vacío si no.
  - Costo §3.0.3; límites §3.0.2.
  - Correos según el cambio:
    - asignación → `notifCasoAsignado_`;
    - → Resuelto → `notifCasoResuelto_`;
    - Resuelto → Cerrado → `notifCasoCerrado_`;
    - otro → Cerrado → `notifCasoResuelto_`;
    - otro cambio → `notifCambioEstado_` (salvo Nuevo → Asignado por asignación).
- **Adjuntos:** lista y botón "Adjuntar" (oculto para Gerencia).
- **Seguimiento (comentarios):**
  - `api_getComentarios('Caso', ID)`: el solicitante solo ve los públicos.
  - Casilla "Visible para el solicitante (y le llega por correo)", marcada por defecto.
  - `api_addComentario` (gs:789-818): "Escribe el comentario."; Gerencia no comenta.
  - **El primer comentario del equipo fija `PrimeraRespuesta`** (gs:811-814).
  - Aviso `notifComentarioCaso_` solo si es público.
- **Botones:**
  - "Eliminar" (Admin): "¿Eliminar el caso <ID> y sus comentarios?"
  - "Tomar este caso" (`api_tomarCaso` gs:1103-1115). Errores: "ya está a tu cargo"; "ya lo tomó X (fecha). Si hace falta cambiarlo, reasígnalo desde la plataforma."
  - Solicitante con caso `Resuelto`: aviso "El equipo marcó tu caso como resuelto…" y dos botones:
    - "No quedó resuelto (reabrir)": Motivo* "¿Qué sigue fallando?" → `{Estado:'En proceso', Motivo}`;
    - "Confirmar y cerrar el caso": calificación 1 · Mala, 2 · Regular, 3 · Aceptable, 4 · Buena, 5 · Excelente, o "Cerrar sin calificar".
  - Cerrado sin calificar: "Calificar la atención".
  - Regla `solicitanteActualiza_` (gs:742-774): "Solo puedes cerrar o reabrir un caso que esté en estado Resuelto."; una sola calificación ("Ya calificaste este caso. ¡Gracias!"), de 1 a 5.

**Mis solicitudes** (`vSolicitante` html:3105-3115):
- "Mis solicitudes de soporte": ID, Fecha, Asunto, Compañía, Estado.
- Botón "+ Nueva solicitud".
- Vacío: "Aún no has enviado solicitudes. Usa "Nueva solicitud" para pedir ayuda al equipo de TI."

**`api_call` usadas:** `api_list`, `api_casosResumen`, `api_caso`, `api_casoFila`, `api_save('Casos')`, `api_saveCaso`, `api_tomarCaso`, `api_adjuntar`, `api_getComentarios`, `api_addComentario`, `api_delete('Casos')`, `api_casosParecidos`, `api_recurrentes`, `api_save('Proyectos')`.

**Rutas OpForce:** se reutilizan `tic.solicitudes.*` y se agregan `tic.solicitudes.tomar`, `.reabrir`, `.cerrar`, `.adjuntar`, `.parecidos` y `tic.mesa.recurrentes`. `tic.mesa` pasa a ser esta lista.

#### 3.2.4 Problemas recurrentes (`recurrentes` html:4852-4885; `ejRecurrentes_` gs:5777-5805)

- Ventana: 30, 60, 90 o 180 días. Por defecto `recurrente_dias` = 90, tope 365. Mínimo `recurrente_min_casos` = 3.
- **Agrupación** (`ejProblemas_` gs:5707-5775):
  - Palabras (`ejPalabras_` gs:5693):
    - Asunto con peso 2 y 300 caracteres de la descripción con peso 1;
    - sin tildes, solo `[a-z0-9ñ ]`;
    - fuera palabras de menos de 4 letras, números y vacías `EJ_PARASITAS` (gs:5655);
    - sin `s` final si la palabra tiene más de 5 letras;
    - raíz = 6 primeras letras.
  - Máximo los 1 500 casos más nuevos. IDF `ln((n+1)/(df+1)) + 1`.
  - **Unión** si se citan por `CasoRelacionado` (vínculo fuerte), o si comparten un token con `df ≤ max(6, 0,35n)` y, con `sim = Σmin(pesos)·idf / min(peso)`, cumplen alguno:
    - comunes ≥ 2 y sim ≥ 0,45;
    - token "fuerte" en ambos asuntos con 2 ≤ df ≤ max(4, 0,15n) y misma línea;
    - comunes ≥ 1, misma línea y sim ≥ 0,6;
    - comunes ≥ 1, mismo equipo o (mismo solicitante y línea), y sim ≥ 0,25.
  - Si uno de los dos es reincidente, el vínculo cuenta como fuerte.
  - Se conserva el grupo con ≥ `minimo` casos, o ≥ 2 con vínculo fuerte.
  - **Tendencia** (recientes = segunda mitad de la ventana):
    - `nuevo` si recientes ≥ 2 y anteriores = 0;
    - `sube` si recientes > anteriores × 1,3 + 0,5;
    - `baja` si recientes < anteriores × 0,7 − 0,5;
    - si no, `estable`.
  - `activo` = tiene abiertos o el último fue hace ≤ 30 días.
  - **Tipo:**
    - "Equipo" (equipo principal con ≥ 60 % y ≥ 2 casos);
    - "Sistema o proceso" (≥ 3 usuarios y el principal < 50 %);
    - "Usuario" (principal ≥ 60 %);
    - si no, "Mixto".
  - **Puntaje** = `casos·2 + abiertos·3 + horas·0,5 + (activo ? 5 : 0) + (sube|nuevo ? 3 : 0)`. Top 10 con 12 casos de ejemplo.
- **Equipos con más casos** (`ejCasosPorEquipo_` gs:5668):
  - por `EquipoID`, o por el nombre del solicitante si tiene **un solo** portátil o equipo de mesa activo;
  - `anual = ΣCosto × 365 / dias`;
  - recomendación:
    - "Reemplazar" si edad ≥ vida útil ("Ya cumplió su vida útil (X años) y sigue dando casos.");
    - "Reemplazar" si `anual ≥ 50 %` de `inv_costo_reposicion` ("Atenderlo cuesta al año $X, más de la mitad de reponerlo ($Y).");
    - si no, "Vigilar" ("<n> casos en <dias> días: revisar si es el equipo o el uso.").
- **Usuarios que más piden ayuda:** top 8.
- "Crear proyecto para corregirlo" → `{Nombre: 'Corregir: ' + título[0..80], Linea: Desarrollo, Estado: Planeado, Prioridad: activo ? Alta : Media}` (html:4887-4892).
- Roles: Admin, Equipo, Gerencia; costos solo Admin y Gerencia.

#### 3.2.5 Casos parecidos (`api_casosParecidos` gs:5912-5937)

- Solo Admin y Equipo.
- Tokens de Asunto + 400 caracteres de la descripción; se necesitan ≥ 2.
- Candidatos: resueltos en los últimos 24 meses.
- `sim = comunes / √(|q|·|t|)`. Se acepta si (comunes ≥ 2 y sim ≥ 0,3) o (comunes = 1, |q| ≤ 3 y sim ≥ 0,5).
- Debe tener "solución" (`solucionDeCaso_` gs:5893): último comentario del equipo, que no sea del sistema, del solicitante ni una reapertura, de ≥ 15 caracteres.
- Orden: misma compañía, similitud, fecha. Top 3 con solución ≤ 700 caracteres.

### 3.3 Indicadores (`indicadores`)

- Vista `vIndicadores` (html:3805-3844). Roles: Admin, Equipo (sin retorno ni presupuesto), Gerencia.
- **Barra:** ‹ mes ›, "Tarjetas" / "Comparar compañías", "Descargar CSV del mes".

**Catálogo de 14 KPI** (arreglo `KPI` gs:3778-3863). `#` es el número visible; `n` es la clave `kpi_meta_<n>`.

| # | id (n) | Nombre | Grupo / área | Frec. | Sentido / tol. | Numerador / denominador (función, línea) | Meta |
|---|---|---|---|---|---|---|---|
| 1 | `respuesta` (1) | Cumplimiento del tiempo de respuesta | SGD / Soporte | mes | ≥ / 5 | Casos con `Creado` en el periodo **y** `PrimeraRespuesta`: num = `PrimeraRespuesta ≤ LimiteRespuesta` (sin límite = a tiempo); den = el conjunto. Pendientes: sin primera respuesta y límite < ahora (`kpi1_` 3935) | 90 |
| 2 | `solucion` (23) | Cumplimiento del tiempo de solución | SGD / Soporte | mes | ≥ / 5 | Resueltos en el periodo. Por caso: `real = max(kpi_min_solucion/60, horasLab(Inicio\|\|Asignado\|\|Creado, Resuelto))`, `pct = kpi_horas_solucion / real × 100` (**sin tope**), cumple si ≥ 100. Valor = **promedio de pct**. `extra.tecnicos` (`kpi2_` 3944) | 95 |
| 3 | `satisfaccion` (3) | Satisfacción del usuario | SGD / Soporte | mes | ≥ / 0,3 | Promedio de `Calificacion > 0` con `Cerrado\|\|Resuelto` en el periodo. Participación = calificados / Cerrados; nota si < 50 % (`kpi3_` 3967) | 4,2 |
| 4 | `reincidencia` (4) | Reincidencia de casos | SGD / Soporte | mes | ≤ / 3 | Resueltos del periodo: reincidente si `Reincidente = Sí` o si su relacionado se resolvió 0..`kpi_reinc_dias` días antes de su creación. Avisa posibles repetidos no marcados (`kpi4_` 3977) | 8 |
| 5 | `sistemas` (22) | Satisfacción con los sistemas | SGD / Infraestructura | trimestre | ≥ / 0,5 | Rondas Normal con `Ym = primer mes del trimestre`. Promedio ponderado de calificaciones numéricas (`encResumen_` 6910; `kpi5_` 3999) | 4,5 |
| 6 | `proyectos_fecha` (24) | Proyectos entregados en fecha | SGD / Proyectos | trimestre | ≥ / 10 | Completados con `Cierre` en el periodo y compromiso: `Cierre ≤ CompromisoOrig \|\| Compromiso` (**fecha original**) (`kpi6_` 4012) | 100 |
| 7 | `desviacion` (7) | Desviación de horas y costo de proyectos | SGD / Proyectos | trimestre | rango / 5 | Completados en el periodo con `ΣHorasEst > 0`: `(Σreal − Σest) / Σest × 100`; real = horas automáticas (`kpi7_` 4022) | ±15 |
| 8 | `reapertura` (10) | Tasa de reapertura | Interno / Soporte | mes | ≤ / 3 | Resueltos del periodo con `max(Reaperturas, #'Reabierto:') > 0` / resueltos (`kpi10_` 4037) | 5 |
| 9 | `tareas` (25) | Tareas entregadas por mes y a tiempo | Interno / Proyectos | mes | ≥ / 10 | Tareas Hecha con `Cierre` en el periodo y compromiso: `Cierre ≤ Compromiso` (`kpi12_` 4043) | 100 |
| 10 | `retorno` (14) | Retorno y recuperación de la inversión | Interno / Proyectos | por proyecto | retorno, **restringido** | `Σinversión / Σneto mensual` de proyectos no obligatorios, con beneficio, costo y meses ≠ null (§3.5) (`kpi14_` 4067) | 12 / 24 |
| 11 | `horas_ahorradas` (26) | Horas ahorradas al mes | Interno / Automatización | mes | ≥ **estricto** | Σ `MinutosTarea × VecesMes / 60` de Completados con `Cierre ≤ fin del periodo` (**acumulado**) (`kpi15_` 4086) | 0 |
| 12 | `mantenimiento` (27) | Mantenimiento preventivo cumplido | Interno / Infraestructura | mes | ≥ / 10 | Mantenimientos con `Programada` en el periodo: cumple si `Hecha ≤ fin del periodo` (`kpi16_` 4097) | 100 |
| 13 | `vida_util` (28) | Equipos con vida útil vencida | Interno / Infraestructura | semestre, **foto** | ≤ / 5 | Activos Portátil o Equipo de mesa con fecha: edad = días/365,25 ≥ vida útil / los que tienen fecha (`kpi17_` 4110). Periodo pasado = foto | 30 |
| 14 | `presupuesto` (19) | Ejecución presupuestal | Interno / Gestión | mes | presupuesto, **restringido** | Ejecutado acumulado / presupuesto anual × 100. Nómina: ejecutado = presupuestado. Gastos: antes del primer mes con factura = presupuesto; después = facturas Procesada (`kpi19_` 4127-4171) | ≤ avance |

**Tarifa promedio** (`kpiDatos_` gs:3912): promedio de `CostoHora > 0` de usuarios activos; si no hay, `kpi_costo_hora_default`.

**Semáforo** (`kpiEstado_` gs:4187-4198):

| Sentido | Verde | Amarillo | Rojo |
|---|---|---|---|
| ≥ | v ≥ m | v ≥ m − tol | resto |
| ≥ estricto | v > m | — | v ≤ m |
| ≤ | v ≤ m | v ≤ m + tol | resto |
| rango | \|v\| ≤ m | \|v\| ≤ m + tol | resto |
| retorno | v ≤ m | v ≤ m2 | resto |
| presupuesto | v ≤ avance (= mes/12 × 100) | v ≤ avance + 5 | resto |

Null o informativo → `none`. "No aplica" → `na`.

**Textos de regla** (`kpiRegla_` gs:4199-4209):
- ≥: "Verde: X o más. Amarillo: entre X−t y X. Rojo: menos de X−t."
- ≤: "Verde: X o menos. Amarillo: hasta X+t. Rojo: más de X+t."
- presupuesto: "Verde: el gasto acumulado no supera el avance del año. Amarillo: hasta 5 puntos por encima. Rojo: más."

**Textos de meta** (`kpiMeta_` gs:4176): `'≥ X'`, `'> X'`, `'≤ X'`, `'Entre −m % y +m %'`, `'≤ m meses se implementa · hasta m2 se evalúa'`, `'No superar el avance del año; ≤ m % al cierre'`.

**No aplica** (`kpiNoAplica_` gs:4267): `kpi_noaplica` = `id:Empresa;…`; nunca en consolidado. Motivo: "El administrador lo marcó como no aplicable a esta compañía."

**Pantalla:**
- **Tarjetas:**
  - resumen por estado;
  - grupos "Indicadores del sistema de gestión documental" e "Indicadores internos del área";
  - tarjeta: número, área, frecuencia, estado, valor, delta, línea de 6 periodos con la meta, medidor, chips "No cumplieron (N)", "Meta".
- **Comparar compañías:** matriz KPI × Meta × compañías × Consolidado.
- **Ficha** `api_kpiDetalle` (gs:4336-4357):
  - valor, periodo, meta;
  - serie de 12 periodos;
  - "Qué no cumplió (N)" (hasta 150; enlace al caso);
  - "Qué mide", "Para qué sirve", "Fórmula", "Con los números de <periodo>", "Cómo se interpreta el semáforo", "De dónde salen los datos", "Calidad del dato";
  - barras por compañía;
  - "Por técnico" (solo `solucion`);
  - balance anual y mensual (presupuesto);
  - "Análisis y plan de acción": `kpiAnalisisAuto_` (gs:6064-6088) con causas y borrador "Plan de acción: <acción> Responsable: ___ · Fecha: ___", más notas (`api_kpiNota`, Admin y Equipo, ≤ 600);
  - "Administración" (Admin): "Cambiar meta" (`api_kpiMeta`) y "No aplica a <empresa>" (`api_kpiAplica`).
  - Las notas se guardan con mes y compañía, pero se muestran **todas** las del KPI (gs:4359) (D21).
- **CSV** (`kpiCsv_` gs:4391-4404):
  - `Indicadores_TI_<ym>.csv`, BOM, `;`, CRLF;
  - columnas `N°; Indicador; Grupo; Compañía; Periodo; Frecuencia; Resultado; Meta; Estado; Cálculo con los números del periodo; Fórmula; Registros que no cumplieron (hasta 30)`;
  - estados "Cumple", "Cerca de la meta", "No cumple", "Sin meta o sin datos".

**`api_call` usadas:** `api_kpisTodo`, `api_kpis`, `api_kpiDetalle`, `api_kpiNota`, `api_kpiMeta`, `api_kpiAplica`, `api_kpiExportar`, `api_casoFila`.

**OpForce:**
- `KpiServicio` con una clase por KPI (`Backend/Servicios/Indicadores/Kpi/*Kpi.php`).
- Definiciones en `Backend/Catalogos/KpiCatalogo.php`, copiadas literal de gs:3778-3863.
- Acciones sugeridas `KPI_ACCION_` (gs:5964-5979).

### 3.4 Costos por caso (sección nueva: `costos`)

- No está en `config/plataforma_ti.php`. Roles: Admin, Gerencia.
- Original: iframe `COST_B64` (html:184) → `api_dashboardCostos` (gs:1014-1062).
- **Datos:**
  - todos los casos, más los mantenimientos con `Hecha` y `Minutos > 0` como pseudo-casos (Tipo "Mantenimiento preventivo", Horas = Minutos/60, Costo = `INMA_COSTO`);
  - por fila: cliente = `Cliente || Empresa || 'Sin cliente'`; negocio = `Negocio || 'Sin negocio'`; técnico o "Sin técnico"; tipo = `Tipo || Linea || 'Sin tipo'`; semana `yyyy-Snn`.
- **Pantalla "Dashboard — Área de Tecnología":**
  - filtros Año, Mes, Negocio, Técnico, Cliente;
  - KPI: Solicitudes, Horas laborales, Costo total, Costo promedio, Horas promedio por ticket;
  - gráficos: tendencia semanal, costo por cliente (top 10), horas por técnico, tipo, por solicitante (top 10), técnico vs promedio, por estado, evolución mensual;
  - tabla "Detalle de casos".

### 3.5 Proyectos (`proyectos`)

- Vista `vProyectos` (html:3142-3169). Roles: Admin, Equipo, Gerencia (solo lectura).
- **Lista:** ID, Proyecto, Responsable, Estado (+ "Atrasado"), Prioridad, Compromiso, Avance. Orden: atrasados primero, luego compromiso.
- **Formulario** (`editarProyecto` html:3171-3201; reglas §1.4):
  - Nombre*, Compañía, Línea, Responsable, Estado, Prioridad, Inicio, Compromiso, Avance manual, Descripción;
  - al editar: "Si cambias la fecha compromiso, ¿por qué?…".
  - Sección ROI:
    - "Ahorro o ingreso mensual en pesos";
    - "¿Es obligatorio (normativo o contractual)?";
    - "Si automatiza algo: minutos que toma hacerlo a mano";
    - "Veces que se hace al mes";
    - **Admin:** "Costo directo único…" y "Costo recurrente mensual…";
    - Horizonte 12, 24 o 36.
  - Admin: panel ROI en vivo (`api_roiProyecto`, retardo 350 ms).
- **ROI** (`roiProyecto_` gs:5270-5294):
  - `costoHoras` (`kpiCostoProyecto_` gs:4056):
    - borrador = 0;
    - `cReal` = Σ costo de horas automáticas;
    - `cEst` = Σ `HorasEst × tarifa(responsable de la tarea || del proyecto)`;
    - Completado con cReal > 0 → cReal; si no, `cEst || cReal`.
  - `inversion = costoHoras + CostoDirecto`.
  - `horasAhorradas = MinutosTarea × VecesMes / 60`; `beneficioMensual = BeneficioMensual + horasAhorradas × tarifaProm`.
  - `neto = beneficio − CostoMensual`.
  - `meses = round1(inversion / neto)` si ambos > 0.
  - `ROI(h) = round1((beneficio·h − (inversion + CostoMensual·h)) / (inversion + CostoMensual·h) × 100)`, h ∈ {12, 24, 36}, solo si beneficio > 0.
  - **Decisión**, en orden:

    | Condición | Decisión | Texto |
    |---|---|---|
    | Obligatorio | "Obligatorio" | "Obligatorio: no se juzga por retorno." |
    | beneficio ≤ 0 | "Falta el beneficio mensual" | "Llena el ahorro mensual o los minutos y las veces al mes." |
    | inversión ≤ 0 | "Falta el costo" | "Aún no hay horas del equipo ni costo directo: no se puede medir el retorno." |
    | neto ≤ 0 | "No se implementa" | "El costo mensual ($X) es igual o mayor que el beneficio mensual ($Y): nunca se recupera." |
    | meses ≤ `kpi_meta_14` | "Se implementa" | |
    | meses ≤ `kpi_meta_14_max` | "Se evalúa" | |
    | resto | "No se implementa" | |

    Texto de los tres últimos: "Se recupera en X meses[, más allá del horizonte de H meses]. ROI a H meses: Y %."
- **Portafolio** (`api_roiPortafolio` gs:5308, Admin y Gerencia):
  - resumen sobre medibles: Σinversión, Σbeneficio, Σrecurrente, neto, ROI 12/24/36, meses = Σinv/Σneto;
  - orden: Se implementa, Se evalúa, No se implementa, no medibles; luego ROI.
- **Tablero de tareas** (html:3203-3228): filtros Proyecto y Responsable; una columna por estado (sin arrastrar); rojo si vencida.
- **Cargar requerimientos** (html:4643-4694; gs:4500-4655):
  - Metadatos opcionales arriba (`proyecto:`, `empresa:`, `linea:`, `prioridad:`, `responsable:`, `compromiso:`, `descripcion:`, `enlace:`) y tabla con encabezado.
  - Separador: tab, `;` o `,`.
  - Columnas: tipo, código, requerimiento*, descripción, criterio, prioridad, categoría, horas.
  - Reglas `reqParse_`:
    - no funcional si el tipo es `no…/nf/rnf/no func` o el código empieza por `RNF`;
    - horas 0..500;
    - códigos faltantes o repetidos → `RF-NN`/`RNF-NN`;
    - se ignoran filas `ejemplo…`;
    - máximo 150: "Son N requerimientos; el máximo por carga es 150. Divídelos en dos cargas."
  - Tareas (`reqTareas_`):
    - `[<Código>] ` + ("Cumplir y validar: " si es NF) + título;
    - fase Desarrollo, o según categoría NF (seguridad, rendimiento, disponibilidad, compatibilidad, integración → Pruebas; usabilidad, accesibilidad → Diseño; documentación, mantenibilidad, capacitación → Documentación);
    - tareas estándar opcionales: Análisis 8 h, Diseño 8 h, Pruebas 8 h, Implementación 4 h, Documentación 6 h (`REQ_ESTANDAR` gs:4492-4498).
  - `api_reqCrear`: proyecto `Planeado` + tareas `Por hacer` + requerimientos + documento `Requerimientos · <nombre>` si hay enlace.
  - "Ver requerimientos" (`api_reqList`): "x de y cumplidos".
  - Plantilla `Plantilla_requerimientos.csv`.
  - Texto fijo `REQ_INSTRUCCIONES` (html:4709-4726).

**`api_call` usadas:** `api_list('Proyectos'|'Tareas')`, `api_save`, `api_delete`, `api_roiPortafolio`, `api_roiProyecto`, `api_reqPrevia`, `api_reqCrear`, `api_reqPlantilla`, `api_reqList`, `api_addComentario`, `api_getComentarios`.

### 3.6 Desarrollo (`desarrollo`)

- Original: `api_desarrollo` (gs:2300-2420); vista html:3255-3379. Roles: Admin, Equipo, Gerencia; costos solo Admin y Gerencia.
- **Por técnico:**
  - `prom` = horas de soporte promedio de los 3 meses anteriores;
  - `otras = horas_mes × pct_actividades`;
  - `disponibles = max(0, horas_mes − prom − otras)`;
  - `ritmo = disponibles / 21,7`;
  - tareas abiertas ordenadas por prioridad del proyecto, compromisos e ID;
  - pendiente acumulado `Σmax(0, HorasEst − real)`;
  - **fin pronosticado** = `sumaHabiles(hoy, acumulado / ritmo)`;
  - `mesesParaTerminar = acumulado / disponibles`.
- **Por proyecto:**
  - horas estimadas y reales, `pctHoras`, costos, `desviacion = (real − est) / est × 100`;
  - fin = máximo fin pronosticado, o Cierre si está Completado;
  - **Riesgo** (solo activos):

    | Condición | Riesgo |
    |---|---|
    | fin > compromiso | "Atrasado" |
    | real > est | "Sobre presupuesto" |
    | real/est ≥ 0,8 | "Cerca del límite" |
    | sin fin y est > 0 | "Sin capacidad" |
    | ninguna | "En camino" |

- Horas por mes de los últimos 6 meses. Aviso `sinTarifa`.
- **Pantalla:**
  - tarjetas: Proyectos activos, Horas reales/estimadas, Costo real, Presupuesto consumido;
  - gráficos por proyecto, técnico y fase;
  - "Capacidad por técnico";
  - tabla de proyectos con barra de consumo (rojo > 100, amarillo ≥ 80);
  - **Gantt automático**.

### 3.7 Inventario y mantenimiento (`inventario`)

- Vista `vInventario` (html:3439-3720) y Mantenimientos (html:4025-4458).
- Roles: ver Admin, Equipo, Gerencia; editar Admin y Equipo; borrar Admin.

**Familias** (`INV_FAM` html:3406-3411):

| Familia | Tipos | Alertas |
|---|---|---|
| usuario | Portátil, Equipo de mesa | so, av, ant, ram, hdd, mant, datos, dup |
| alquilado | Alquilado | so, av, mant, datos, dup |
| host | Servidor | so, ant, apag, rev, mant, datos, dup |
| vm | Servidor virtual | so, rev, apag, datos |
| red | Router | apag, rev, mant, datos, dup |

- Filtros: texto, Estado (por defecto Activos), Tipo, Ciudad, Alerta. Orden por puntaje.

**Alertas** (`invFlags_` gs:2977-3005). Solo Activo, En reparación o Inactivo. `infra` = Servidor, Servidor virtual o Router.

| Alerta | Regla |
|---|---|
| `so` "Sistema sin soporte" | fin de soporte del SO (`INV.soFin` gs:2931: Windows XP 2014-04-08, Vista 2017-04-11, 7 2020-01-14, 8 2023-01-10, **10 2025-10-14**, Server 2008 2020-01-14, 2012 2023-10-10, 2003 2015-07-14, CentOS 4-6 2017-03-31, CentOS 7 2024-06-30, RHEL 3-5 2017-03-31, RHEL 6 2020-11-30, Oracle Linux 4-5 2017-06-30, vSphere 5 2018-09-19, 6 2022-10-15, SUSE 12 2024-10-31, Debian 9 2022-06-30) ≤ hoy, no Inactivo |
| `av` "Sin antivirus" | Antivirus = No, no infra, no Inactivo |
| `ant` "Equipo antiguo" | (no infra o Servidor) y edad ≥ vida útil |
| `ram` "Poca memoria" | no infra, 0 < RAM < `inv_ram_min_gb` |
| `hdd` "Disco mecánico" | no infra, TipoDisco = Mecánico |
| `mant` "Sin mantenimiento" | no virtual, Activo, sin `UltMantenimiento` o de hace más de `inv_mant_meses` |
| `datos` "Datos incompletos" | Activo; infra sin nombre; otros sin Etiqueta, Usuario o Serial |
| `dup` "Etiqueta repetida" | misma etiqueta en más de un equipo no dado de baja |
| `rev` "Por revisar (uso o licencia)" | infra, observaciones con `/no se tiene claro\|sin activar\|no se (estan\|están) usando\|sin uso\|obsolet\|por confirmar/i` |
| `apag` "Apagado o inactivo" | infra e Inactivo |

- Puntaje = Σ `{so:3, av:3, ant:2, ram:1, hdd:1, mant:1, datos:1, dup:1, rev:2, apag:1}`.
- `paraRenovar` = activos con ant, hdd o ram; `inversionEstimada = paraRenovar × inv_costo_reposicion`.

**Pestañas:** "Salud" (tarjetas por alerta, "Prioridad de renovación" top 25, sistemas operativos), "Capacidad y sistemas", "Por compañía y tipo", "Mantenimientos".

**Ficha** (`invFicha` html:3648-3675):
- "Hoja de vida" (`api_invHistorial`).
- Botones:
  - Traspasar: Usuario nuevo*, Correo, Cargo, Proceso, Ciudad, Motivo;
  - Registrar mantenimiento: Fecha*, Qué se hizo;
  - Cambiar estado: Nuevo estado*, Motivo*;
  - Editar, Código QR.

**Formulario** (`invEditar` html:3692-3720):
- Secciones Usuario, Equipo, Compra. Validaciones de §1.12.
- **Efecto lateral:** cambiar `UltMantenimiento` cierra el mantenimiento abierto más antiguo y programa el siguiente (gs:3095).

**Exportar FOR-TI-004** (`api_invExportar` gs:3108-3130):
- CSV `;` con BOM, `FOR-TI-004_Inventario_<fecha>.csv`.
- 35 columnas: RESPONSABLE DE INGRESO, FECHA INGRESO, EMPRESA, CIUDAD, DIMENSION 5 (0PROCESO), CARGO, USUARIO ACTUAL, USUARIO ANTERIOR, TIPO DE EQUIPO, ETIQUETA DE EQUIPO, ESTADO, SISTEMA OPERATIVO, MARCA, SERIAL, MODELO, NOMBRE DEL EQUIPO, PROCESADOR, RAM, DISCO DURO, ANTIVIRUS, OFFICE, CUENTA REGISTRADA, ANYDESK, OBSERVACIONES, MODELO CARGADOR, SERIAL CARGADOR, CELULAR ASIGNADO, FORMA DE COMPRA, VALOR COMPRA DE FACTURA, PROVEEDOR A QUIEN SE COMPRA, NUMERO DE FACTURA, FECHA DE FACTURA, ULTIMO MANTENIMIENTO, CORREO DEL USUARIO, ID PLATAFORMA.

**QR:**
- `invQR` (html:4904): SVG de `<url>?eq=ID`.
- "Etiquetas QR" (html:4922): 4 por fila, "Escanea para reportar un problema".
- `api_equipoQR` (gs:5940-5952): todos ven datos básicos; Admin, Equipo y Gerencia ven además usuario y casos abiertos. "Reportar un problema con este equipo".
- Error: "No encontré ese equipo. Revisa que el código QR sea de esta plataforma."
- **OpForce:**
  - la ruta `tecnologia/equipo/{codigo}` acepta `EQ-0001` (QR ya impresos) y el ID nuevo;
  - exige sesión y permiso `tic-solicitar`, lo que corrige la falta de control de rol del original;
  - la exportación FOR-TI-004 sale también en .xlsx (PhpSpreadsheet).

#### 3.7.1 Mantenimientos

- **Elegibles** (`mantEquipos_` gs:3367): Activo y Portátil, Equipo de mesa, Servidor o Router.
- **Estado** (`mantEstado_` gs:3371): `Hecho` si tiene `Hecha`; `Vencido` si `Programada < hoy`; `Próximo` si `≤ hoy + 7`; si no, `Pendiente`. Equipo sin fila abierta: "Sin programar" o "Vencido".
- **Lista** (`api_mantList` gs:3378): abiertos + hechos de los últimos 90 días.
- **Programar equipos** (`api_mantAgendar` gs:3711-3751):
  - hasta 200 equipos, con día, hora de inicio, "Un equipo cada" (misma hora, 20, 30, 45, 60 o 90 min), responsable, avisos y correo del jefe;
  - franjas `mantSlots_` (gs:3697-3709): desde `ini`, una cada `cada` min; salta el almuerzo; cuenta "fuera de jornada" si `t + (cada||30) > fin`;
  - validaciones: "Selecciona al menos un equipo.", "Escribe el día del mantenimiento.", "El día no puede ser anterior a hoy.", "El <fecha> es festivo|fin de semana. Elige un día hábil o confirma que quieres programarlo igual.", "La hora de inicio no es válida.", "Los equipos elegidos no están activos."
- **Desprogramar:** borra filas abiertas.
- **Planificador automático** (`mantPlanificar_` gs:3408-3464, **sin pantalla**, D15):
  - `perDia = min(porDia, max(1, ceil(vencidos / días hábiles)))`;
  - vencidos ordenados por compañía | ciudad | usuario;
  - "al ciclo" a `diaHabil(Ult + inv_mant_meses)`;
  - técnico por menor carga.
- **Programados:** filtros; lote (`api_mantLote` gs:3577): "Asignar a…", "Mover a otra fecha", "Avisar a los usuarios", "Marcar como hechos".
- **Calendario.** **CSV del cronograma.**
- **Ejecutar** (`api_mantHecho` gs:3547):
  - fecha ≤ hoy; minutos (45 por defecto);
  - lista de chequeo (12 del acta o `MANT_LISTA` html:4011-4016).
  - Efectos:
    1. `Notas += ' | Hecho <fecha>: <nota>'`;
    2. `UltMantenimiento = fecha` + historial;
    3. cierre;
    4. **costo** (`mantCosto_` gs:3565): `min` entre 5 y 600; `Costo = round(min/60 × CostoHora, 2)`;
    5. **siguiente** (`mantCerrar_` gs:3595): `Programada = diaHabil(sumaMeses(fecha, inv_mant_meses))`.
  - **Corregir el doble cierre** (gs:3095 + 3557).
- **Acta FOR-TI-002** (solo Portátil y Equipo de mesa):
  - Datos editables antes de generar (`api_mantDatosActa`).
  - Datos que se pueden corregir antes de generar: Correo, Cargo, Proceso, Activo (etiqueta), Modelo, SO, Office, Antivirus (Instalado/No instalado), WinRAR. Los campos vacíos del equipo se completan con lo escrito (gs:6251-6276).
  - Si falta el correo: "El correo del usuario no es válido."
  - **Contenido** (equivalente a las celdas de `actaCeldas_` gs:6132-6163; la plantilla es la hoja `FOR-TI-002` en orientación horizontal, tamaño carta):
    - O7/P7/Q7: "DIA: dd", "MES: mm", "AÑO: yyyy" (fecha en que se hizo).
    - B12 usuario, E12 cargo, G12 proceso, I12 correo, L12 ciudad, P12 ciudad en mayúsculas.
    - N12 compañía legal: contiene "proservis" → "PROSERVIS TEMPORALES SAS"; contiene "affine" → "AFFINE SAS"; las demás se dejan como están.
    - Fila del equipo:
      - portátil, fila 22: E22 marcado, F22 marca, I22 modelo, L22 serial, O22 etiqueta;
      - cargador, fila 23, solo si hay datos del cargador;
      - equipo de mesa, fila 17.
    - D29/G29 SO y D30/G30 Office, partidos en el texto antes del primer dígito y el resto (`actaVersion_` gs:6166). Ejemplo: "Windows 11 Pro" → "Windows" / "11 Pro".
    - D31 antivirus y D32 WinRAR: "Instalado" / "No instalado".
    - 12 ítems Sí/No (`ACTA_CHEQUEO` gs:6095-6099):

      | Ítem | Celda |
      |---|---|
      | Serial Equipo | D35 |
      | Borrar Historial Nav. | G35 |
      | Validar Periféricos | L35 |
      | Revisión de Antivirus | Q35 |
      | Activo Equipo | D36 |
      | Limpieza externa del equipo | G36 |
      | Revisión batería (portátil) | L36 |
      | Realización Backup | Q36 |
      | Borrar archivos temporales | D37 |
      | Limpieza interna del equipo | G37 |
      | Limpieza apps indebidas | L37 |
      | Revisar espacio del disco duro | Q37 |

      Corregir el error del original: en equipos de mesa la batería debe quedar "No aplica" (gs:6149).
    - D41-D44 y H41-H44 = "Si" cuando se revisó la cuenta de Google.
    - B53 OBSERVACIONES, en este orden:
      1. lo que escribió el técnico;
      2. `'Equipo: nombre <X>, <CPU>, <RAM> GB de RAM, disco <N> GB <tipo>.'`;
      3. `'Quedó pendiente: <ítems no hechos>.'`;
      4. recomendaciones (`actaRecomienda_` gs:6183): `'Ampliar la memoria RAM (tiene X GB).'` y `'El equipo superó su vida útil (N años); evaluar reposición.'`
    - D59/I59: nombre y cargo del usuario en el bloque de firmas. Las firmas quedan en blanco.
    - Nombre del archivo: `FOR-TI-002 <Etiqueta|ID> <fecha> <usuario[0..40]>`.
  - **Ciclo** `ActaEstado`: sin acta → "Por revisar" → "Enviada" → "Firmada".
    - "Cambiar lista de chequeo o datos" regenera el acta y borra el PDF anterior, **salvo si ya se envió**.
    - Un acta firmada no se rehace: "El acta ya está firmada. Si necesitas rehacerla, sube la nueva firmada."
    - Etiqueta en la lista: "Enviada hace N d", roja si N ≥ 5 (html:4351).
  - **Enviar** (`api_mantActaEnviar` gs:6305):
    - a usuario y técnico, con respuesta dirigida al técnico;
    - adjunta "Acta mantenimiento <Etiqueta> <fecha>.pdf" y, si se pide, las fotos;
    - asunto "Acta de mantenimiento preventivo de tu equipo <Etiqueta>" (texto en §4.6);
    - si no hay correo: "No conozco el correo de <Usuario>. Escríbelo para enviarle el acta."
  - **Fotos** (`api_mantFotos` gs:6330):
    - PDF, JPG, PNG, DOC o DOCX ("Sube el documento de fotos como Word, PDF, JPG o PNG.");
    - máximo 5 archivos ("Ya hay 5 archivos de fotos en este mantenimiento. Quita alguno para subir otro.");
    - máximo 12 MB por archivo ("El archivo pesa más de 12 MB. Redúcelo (por ejemplo, exporta el Word a PDF) e inténtalo de nuevo.");
    - nombre `FOTOS <Etiqueta> <fecha> <usuario>`.
  - **Firmada** (`api_mantActaFirmada` gs:6358):
    - PDF, JPG o PNG de hasta 12 MB;
    - nombre `FIRMADA FOR-TI-002 …`;
    - estado pasa a Firmada.
  - "Editar en Drive" (`api_mantActaActualizar`) desaparece: en OpForce se corrige y se vuelve a generar.
  - Pestaña "Actas": Sin acta, Por revisar, Enviadas sin firma, Firmadas.
- **Ajustes** (Admin, html:4216): avisar al usuario, enviar el acta al usuario, anticipación, festivos, minutos.

**`api_call` usadas:** `api_inventario`, `api_invRefrescar`, `api_invHistorial`, `api_invExportar`, `api_save/delete('Inventario')`, `api_equipoQR`, `api_mantList`, `api_mantSave`, `api_mantBorrar`, `api_mantHecho`, `api_mantLote`, `api_mantAvisar`, `api_mantAgendar`, `api_mantDesprogramar`, `api_mantDatosActa`, `api_mantActa`, `api_mantActaInfo`, `api_mantActaEnviar`, `api_mantActaActualizar`, `api_mantFotos`, `api_mantFotosQuitar`, `api_mantActaFirmada`, `api_saveConfig`. Sin pantalla: `api_mantPlanVista`, `api_mantPlan`.

**Cobertura** (`api_cobertura` gs:3675-3691, **sin pantalla**):
- Matriz sistema × persona:
  - sistemas = las 3 líneas de soporte + Desarrollo y Automatización;
  - personas = Admin y Equipo (el original no filtra inactivos, gs:3659).
- Una celda está marcada si es manual o tiene evidencia automática.
- Evidencia automática: casos resueltos y tareas hechas en los últimos `kpi_cobertura_meses` (6), por `Linea|Responsable`.
- La marca manual se activa y desactiva (Admin, "Sistema no válido.").
- Un sistema está cubierto si ≥ 2 personas pueden atenderlo. Los críticos (las 3 líneas de soporte) se cuentan aparte.
- No alimenta ningún KPI.


### 3.8 Resumen ejecutivo (`ejecutivo`)

- Original: `api_ejecutivo(ym)` (gs:5479, caché de 7 min); HTML del servidor `ejHtml_` (gs:5640). Roles: Admin, Gerencia.
- Selector: los últimos 12 meses.
- Botones:
  - "Enviármelo por correo" (`api_ejecutivoEnviar`): **solo al usuario que lo pide**;
  - "Descargar PDF" (`api_ejecutivoPdf`): `Resumen-ejecutivo-TI-<ym>.pdf`.
- Cabecera: "Proservis Temporales · Siamo Servicios · Affine", "Resumen ejecutivo del área de TI" y el periodo.

**Secciones, en orden:**

1. **"Cómo estamos hoy"** (salud, `ejSaludAlcance_` gs:5358-5384, `ejSalud_` gs:5386):
   - Componentes `EJ_COMPONENTES` (gs:5345-5350):

     | Componente | Peso | KPI |
     |---|---|---|
     | Soporte a usuarios | 30 | respuesta, solucion, satisfaccion, reincidencia, reapertura |
     | Proyectos | 20 | proyectos_fecha, desviacion, tareas |
     | Infraestructura | 30 | sistemas, mantenimiento, vida_util |
     | Gestión y presupuesto | 20 | presupuesto |

   - Cada KPI se mide con su propio periodo (mes, trimestre o semestre que contiene `ym`).
   - Puntos `EJ_PUNTOS`: ok 100, warn 65, bad 25. No cuentan na, none, sin datos ni sin meta. Textos: "Sin dato en el periodo: no cuenta" y "Es de referencia, sin meta: no cuenta".
   - Índice del componente = promedio redondeado. Índice general = round(Σ índice × peso / Σ peso) de los componentes que tienen índice.
   - Nivel (`ejNivel_` gs:5355):

     | Índice | Nivel |
     |---|---|
     | ≥ 80 | "Saludable" |
     | ≥ 60 | "Requiere atención" |
     | menor | "Crítico" |
     | null | "Sin datos suficientes" |

   - Delta contra el consolidado de `ym − 1`.
   - "Bajan": los 6 KPI no verdes, primero los rojos y luego por peso del componente.
   - Se muestra el consolidado y cada compañía.
2. **"Valor que TI le ha devuelto a las compañías"** (`ejValor_` gs:5406-5438):
   - Entran los proyectos Completados con beneficio mensual > 0. Los que no tienen `Cierre` se cuentan en `sinCierre`.
   - `m` = días desde el cierre / 30,4375.
   - `acum = beneficio × m`; `rec = CostoMensual × m`.
   - Acumulado = Σacum − Σrec. Resultado = acumulado − Σinversión.
   - YTD = (beneficio − recurrente) × meses desde max(Cierre, 1 de enero).
   - Horas acumuladas = Σ horasAhorradas × m.
   - Top 8 y por compañía.
   - Bloque de soporte (sin demo): resueltos en los últimos 12 meses, % en SLA con `leq_` (sin límite = cumple), Σhoras.
3. **"Casos de soporte mes a mes"** (solo con gráficas): nuevos y resueltos de los 6 meses que terminan en `ym`.
4. **"Qué tan conformes están los usuarios"** (`ejAtencion_` gs:5441):
   - casos con `Cerrado || Resuelto` en los últimos 3 meses;
   - por técnico: promedio (2 decimales) y % de calificaciones ≥ 4. Colores: ≥ 4 verde, ≥ 3,5 ámbar, menor rojo;
   - participación = calificados / cerrados;
   - las 5 primeras calificaciones ≤ 2;
   - con menos de 10 calificaciones: "Con menos de 10 calificaciones, el promedio por técnico dice poco."
5. **"Qué se repite"**: problemas, equipos y usuarios recurrentes (§3.2.4), más `ahorroPosible` = Σ costo anual de los equipos "Reemplazar".
6. **"Renovación de equipos"** (`ejRenovacion_` gs:5814-5840):
   - Activos Portátil y Equipo de mesa.
   - Costo unitario = `inv_costo_reposicion` ("configuración") o el promedio de `ValorCompra` del tipo ("promedio de compra").
   - "Débil" = 0 < RAM < mínima, o disco mecánico.
   - Sin fecha y no débil → `sinFecha`.
   - Débil y no vencido → año actual, motivo 'Poca memoria (X GB)' o 'Disco mecánico'.
   - Los demás → año de compra + vida útil, motivo 'Cumplió su vida útil (X años)' o 'Cumple <vida> años en <año>'.
   - Buckets del año actual al actual + 3: cantidad, costo, atrasados y por compañía. Lista de los 10 más urgentes.

- Pie con la explicación del sistema de puntos. Las ventanas de "cómo se calculó" (`ejPop_`) solo salen en pantalla.
- **Correo** (`ejCorreo_` gs:5503):
  - asunto y título "Resumen ejecutivo de TI · <periodo>";
  - cuerpo "X / 100 (nivel)", "±d frente al mes anterior", "Valor entregado en <año>: $ytd (estimado con los beneficios registrados en cada proyecto)";
  - PDF adjunto;
  - si falla: "No pude enviar el correo. Revisa el último error en "Últimas notificaciones"."
- **OpForce:**
  - `EjecutivoServicio` calcula los datos (con caché);
  - una sola Blade `tic::ejecutivo.hoja` sirve para la pantalla, el PDF (dompdf; las gráficas en SVG en línea o PNG del servidor, porque el original dibuja PNG a mano en `gr*` gs:6382-6533) y el correo;
  - `informe_pdf_graficos = NO` → PDF sin gráficas.

**`api_call` usadas:** `api_ejecutivo`, `api_ejecutivoPdf`, `api_ejecutivoEnviar`, `api_recurrentes`.

### 3.9 Documentos (`documentos`)

- Original: `api_docList` (gs:4473) y `api_docsDriveEstado` (gs:4814); vista html:4492-4637.
- Roles: ver Admin, Equipo, Gerencia; editar Admin y Equipo; borrar Admin (borra la fila, no el archivo de Drive).
- **Indicadores** (sin obsoletos): Documentos vigentes ("de N registrados"), "Revisión vencida", "Por vencer (30 días)", "Sin enlace".
- **Estado de revisión** (`docEstadoRev_` gs:4467):

  | Condición | Estado |
  |---|---|
  | Obsoleto o sin fecha de revisión | '' |
  | `Revision < hoy` | "Vencida" |
  | `Revision ≤ hoy + 30` | "Por vencer" |

- **Panel "Carpetas de calidad en Drive":**
  - "Sincronizar ahora" (Admin y Equipo);
  - "Conexión con Drive" (Admin): un campo por compañía "Carpeta "Publicados" de <empresa>" y "Sincronizar sola cada mañana hábil";
  - última sincronización: creados, actualizados, obsoletos, leídos, pendientes, parcial, errores.
- **Matriz Compañía × Tipo** con totales; un clic filtra.
- **Búsqueda:** sin tildes, deben coincidir todas las palabras. Busca en nombre, código, tipo, compañía, proceso, ruta, etiquetas, descripción, entidad, alcance, estado y versión.
- **Filtros:** Tipo, Compañía (solo en consolidado) y Estado (por defecto "Sin obsoletos").
- **Tabla** (hasta 300): Código, Documento (enlace; "Drive · Ruta"), Tipo, Compañía, Proceso, Versión, Estado, Revisión, Responsable.
- **Formulario** (validaciones en §1.21): Nombre*, Tipo*, Compañía* ("Todas (aplica a las tres)"), Código "(ej. POL-TI-001)", Versión, Proceso, Estado, Responsable, Fecha, Próxima revisión, Enlace, Etiquetas, Entidad auditora, Alcance, Descripción. En los de Drive, nota de que los datos vienen de Drive.
- **Versiones:** no hay historial. Cada versión es otra fila (código + compañía + versión únicos). Un archivo de Drive es **una** fila cuya versión se sobrescribe al leer su encabezado.
- **Sincronización con Drive:** §4.8 (D11).
- **Confirmación de lectura:** no existe (hallazgo 5). Si se quiere, es alcance nuevo (D22).

**`api_call` usadas:** `api_docList`, `api_docsDriveEstado`, `api_docsSincronizar`, `api_save('Documentos')`, `api_delete('Documentos')`, `api_saveConfig`.

### 3.10 Presupuesto (`presupuesto`)

- Original: `api_presupuesto` (gs:1282) → tablero embebido "Centro de mando del presupuesto" (`DASH_B64` html:183). Roles: Admin, Gerencia.
- Sin datos: "Conecta tu hoja de presupuesto…". Con datos: "Datos leídos de tu hoja de presupuesto (solo lectura). Edítalos allá y pulsa Actualizar."
- **Vista por alcance** (consolidado o una compañía; `buildView`):
  - nómina por rubro (salarios, auxilios, bonificaciones, seguridad social, prestaciones) por mes = suma de los componentes de los colaboradores activos ese mes;
  - gastos por categoría (sin distinguir mayúsculas);
  - `totMes = nómina + gastos`.
- **Indicadores:**

  | Indicador | Cálculo |
  |---|---|
  | Presupuesto anual | total, con promedio mensual |
  | Peso de la nómina | nómina / total |
  | Costo por colaborador | nómina / Σ meses-persona (/mes y ×12) |
  | Mes más costoso | mes con mayor total y % sobre el promedio |
  | Gasto operativo | total de gastos y rubro mayor con su % |

- **Gráficos:** "Evolución mes a mes" (apilado), "¿En qué se va el presupuesto?", "Ranking de gastos operativos", "Mapa de calor por rubro", "Comparativo entre compañías".
- **"Costo real del equipo":** Colaborador, Vigencia (MesIni–MesFin), Devengado/mes (salario + auxilios + bonificaciones), Costo empresa/mes, Costo anual, Carga (= (seguridad social + prestaciones) / devengado). Texto: "Carga" = lo que la compañía paga por encima del devengado.
- **"🎯 Hallazgos del análisis"** (automáticos):
  - peso de la nómina y de los gastos;
  - "Por cada $100 pagados en salarios, auxilios y bonificaciones, la compañía asume $X adicionales en seguridad social y prestaciones";
  - mes pico: si su gasto supera 1,5 × el promedio, se nombra el concepto que lo empuja; si no, "El costo mensual es bastante estable";
  - concepto con ≥ 40 % del gasto: "alta dependencia de un solo rubro; conviene negociar o tener alternativa.";
  - meses sin gastos ("Si son costos recurrentes (nube, licencias, IA), revisa que no falten.");
  - en consolidado, compañía con más peso y compañía con más gasto operativo;
  - colaborador con mayor costo anual.
- **Ejecución contra facturas:** es el KPI 14 (§3.3), con balance anual y mensual por compañía.
- **OpForce:** pantalla Blade con los mismos bloques, más la carga anual por .xlsx o la edición en pantalla (D18). Pantalla "Cargar presupuesto <año>" con vista previa y los errores del parser.

### 3.11 Facturas (`facturas`)

- Original: `api_facturas` (gs:7279); vista html:5053-5095. Ver Admin y Gerencia; operar Admin.
- Tarjeta explicativa que termina en "Lectura automática: activa./apagada. Última revisión …".
- **Botones:**
  - "Buscar facturas ahora" (`api_facturasProcesar`) → `{nuevas, porClasificar, porRevisar, duplicadas}`;
  - "Descartar los que no son factura" (`api_facturasLimpiar`): las "Por revisar" sin NIT ni número pasan a Ignorada con categoría "No es de TI";
  - "Apagar/Activar lectura automática" (`facturas_activo`).
- **Tablas:**
  - "Por revisar o clasificar (N)": Fecha, Proveedor, Compañía, Categoría, Total, Estado ("Por revisar" en rojo);
  - "Gasto leído por mes": solo Procesadas;
  - "Facturas recientes": las 150 Procesadas más nuevas.
- **"Revisar factura"** (`api_facturaGuardar` gs:7304-7321):
  - Campos: proveedor, NIT, fecha, compañía, categoría del presupuesto (lista = categorías de gastos del presupuesto + las ya usadas; placeholder "Ej: Repuestos"), "Qué se compró", "Total con IVA".
  - Estado recalculado:

    | Condición | Estado |
    |---|---|
    | categoría "No es de TI" | Ignorada |
    | fecha, total, compañía y categoría | Procesada |
    | solo fecha y total | Por clasificar |
    | el resto | Por revisar |

  - **Aprende la categoría por NIT** (`TIC_PROVEEDORES`) y la propaga a las facturas del mismo NIT sin categoría que no estén Procesadas ni Por revisar. Con "No es de TI" la propaga a todas.
  - Nota en pantalla: "La categoría se aprende por proveedor: la próxima factura de este NIT entra sola."
  - Control de concurrencia: "La lista cambió: actualiza la pantalla y vuelve a intentarlo."
- **Lectura del correo:** §4.9.

**`api_call` usadas:** `api_facturas`, `api_facturasProcesar`, `api_facturasLimpiar`, `api_facturaGuardar`, `api_saveConfig`.

### 3.12 Encuesta de sistemas (`encuesta`)

- Original: `api_encuesta` (gs:6933); vista html:4980-5050. Ver Admin y Gerencia; operar Admin.

**Tarjeta 1, "Encuesta de sistemas · <T>":**
- Texto: "Cada trimestre los usuarios califican de 1 a 5 (o «No aplica») <sistemas>. Meta: promedio ponderado de 4,5 o más. Alimenta el indicador 5."
- Estado de los destinatarios, uno de:
  - "Falta enlazar la lista de correos corporativos…";
  - el error de lectura;
  - "Se enviaría a N personas activas de <empresas>."
- "Revisar destinatarios y enviar":
  - muestra el total, el conteo por compañía y la lista (`api_encuestaDestinatarios`);
  - luego "Enviar a N personas" (`api_encuestaEnviar({modo:'todos'})`);
  - deshabilitado si ya se envió este trimestre ("Ya se envió este trimestre");
  - regla del servidor: una sola ronda Normal por trimestre ("Ya se envió la encuesta de <T> (ID). Usa «Recordar a quienes faltan» en esa encuesta.").
- "Enviar a una persona (prueba)": ronda `Prueba`, que no cuenta en el KPI.

**Tarjeta 2, "Envíos programados"** (`api_encuestaProgramar` gs:7013):
- Fecha de envío ≥ hoy; cierre > envío, con máximo 90 días entre ambos.
- "Repetir cada 3 meses" (Sí / "No, solo esta vez").
- Necesita el directorio. No puede haber otra programada el mismo día.
- "Quitar" → Cancelada.

**Tarjeta 3, "Encuestas enviadas":** Encuesta, Envío (Automático/Manual), Estado, Cierra, Respondieron (x de y), Promedio.

**Resultados** (`api_encuestaResultados` gs:6949):
- Por sistema: promedio (verde si ≥ meta), n, distribución 1-5, NA, comentarios.
- Detalle por persona: nota verde si ≥ meta, amarilla si ≥ 3, roja si menor.
- Pendientes (25).
- Con la ronda abierta (Admin): "Recordar a quienes faltan" y "Cerrar la encuesta".

**Fórmula** (`encResumen_` gs:6910):
- promedio por sistema = suma / n de calificaciones numéricas (2 decimales);
- promedio general = Σ de todas las numéricas / cantidad (ponderado; NA no cuenta);
- `participacion = round(respondieron / invitados × 100)`, donde respondieron = al menos una calificación numérica.

**Página pública y ciclo automático:** §4.10.

**Configuración:** `encuesta_sistemas`, `encuesta_empresas`, `encuesta_dias_cierre` y `encuesta_recordar_dias` no tienen editor en el original (D16). En OpForce se agregan a Configuración.

**`api_call` usadas:** `api_encuesta`, `api_encuestaDestinatarios`, `api_encuestaEnviar`, `api_encuestaProgramar`, `api_encuestaQuitarProgramada`, `api_encuestaResultados`, `api_encuestaRecordar`, `api_encuestaCerrar`.

### 3.13 Administración (sección nueva: `admin`)

Original `vAdmin` (html:5127-5282), solo Admin. Tarjetas:

1. **"Usuarios y roles":**
   - columnas Correo, Nombre, Rol, Línea, Costo/hora, Activo;
   - botón "Costo/hora desde el presupuesto" (§3.0.4);
   - texto: "Admin: todo. Equipo: soporte, proyectos y tareas. Gerencia: solo lectura con presupuesto. Quien no esté aquí entra como Solicitante (solo ve sus propios casos).";
   - no se puede borrar el propio usuario: "No puedes eliminar tu propio usuario.";
   - **OpForce:** roles en la administración de usuarios + `TIC_PERFILES`.
2. **"Diagnóstico de velocidad"** (`api_ping`): desaparece.
3. **"Ingreso de administradores"** (contraseñas propias): desaparece.
4. **"Configuración"** (`editarConfig` html:5238-5282):
   - grupos: Correos; Tiempos de atención; Alertas de soporte (0 = apagado); Automatizaciones; Inventario de equipos; Jornada laboral; Horas y presupuesto; Acceso de clientes por código;
   - claves y validación en §1.9;
   - "Enviar correo de prueba": asunto "Correo de prueba", título "Las notificaciones funcionan".
5. **"Automatizaciones"** (`api_automatizaciones` gs:5213-5240):
   - por automatización (asignación, sin asignar, escalamiento, tareas, informe, resumen): Activa/Apagada, uso de 30 días contado en `TIC_NOTIFICACIONES` (sin Omitido ni Error), errores, último aviso y "En cola" (`escalaCandidatos_`, `tareasVencidas_`);
   - última corrida horaria, diaria y semanal (en OpForce: `TIC_AVISOS` tipo `corrida`);
   - "Enviarme el informe del mes anterior" (`api_informeMensual`).
6. **"Datos de demostración"** (`api_demoCargar/Borrar` gs:2448-2562): **se elimina**, junto con los filtros `[DEMO]` y `@demo.invalid` de todos los procesos.
7. **"Últimas notificaciones":** las últimas 30 de `TIC_NOTIFICACIONES` (Error en rojo, Enviado en verde).

**Se agrega en OpForce:**
- pantalla de catálogos (Cliente, Negocio, Tipo, Fase, líneas);
- lista de `TIC_PROVEEDORES` (NIT → categoría) dentro de Facturas.

**`api_call` usadas:** `api_list/save/delete('Usuarios')`, `api_getConfig`, `api_saveConfig`, `api_logNotificaciones`, `api_automatizaciones`, `api_probarCorreo`, `api_informeMensual`, `api_actualizarCostoHora`, `api_claveEstado`, `api_claveDefinir`, `api_claveExigir`, `api_ping`, `api_demoEstado`, `api_demoCargar`, `api_demoBorrar`, `api_refrescarDatos`, `api_init`.

### 3.14 Ingreso y cabecera

- **Cabecera:**
  - chips de compañía (Proservis `#2FBF71`, Siamo `#3E8EF7`, Affine `#E8457A`);
  - año (actual + 1 hasta 2024);
  - tema;
  - "nombre · rol";
  - "↻ Actualizar" desaparece (los datos se leen directo de la base);
  - salir.
- **Ingreso** (`vLogin` html:5385-5446): pestaña "Administradores" (contraseña) y pestaña "Clientes" (código de 6 dígitos al correo).
  - Reglas del código (gs:2063-2106):
    - vence a los 10 minutos;
    - espera de `codigo_espera_min` entre envíos ("Ya te enviamos un código…");
    - 5 solicitudes por hora por correo;
    - 150 al día en total;
    - 5 intentos ("Código incorrecto.", "Demasiados intentos. Pide un código nuevo.");
    - sesión de `sesion_horas`.
  - Mensaje neutro: "Si tu correo está autorizado, te enviamos un código de 6 dígitos. Vence en 10 minutos."
  - Un correo entra por código si está en Usuarios, activo y con rol permitido, o si su dominio está en `dominios_clientes` y Solicitante está permitido (`rolPorCodigo_` gs:2046).
  - **OpForce:** login normal más el portal por código si se aprueba D4.
- **Compañía y año** pasan a ser filtros de cada pantalla (`?empresa=&anio=`), recordados en `localStorage`.

---

## 4. Procesos automáticos

### 4.0 Disparadores del original → scheduler de Laravel

`instalarTriggers` (gs:1763-1772) instala cuatro disparadores. Cada uno se protege con `espacio_` (gs:2034) para no correr dos veces seguidas. En OpForce se registran en `app/Console/Kernel.php::schedule()`, con `timezone('America/Bogota')`, `withoutOverlapping()` y `onOneServer()`. Cada comando registra su corrida en `TIC_AVISOS` (`corrida`) para el panel de automatizaciones.

| Disparador | Horario original | Qué corre (orden) | Comando OpForce |
|---|---|---|---|
| `trigCalentar` | cada 5 min, de 6 a 20 h | precarga la caché (sin correos) | **se elimina** |
| `trigHorario` | cada hora; como máximo una vez cada 30 min | alertas de SLA (§4.2) → `alertaSinAsignar_` (§4.3) → `escalaCasos_` (§4.5) | `tic:alertas-horarias` → `hourlyAt(5)` |
| `trigDiario` | todos los días a las 7:00; máximo una vez cada 6 h | 1. `docsSincAuto_` (**también fines de semana**). Solo días hábiles: 2. `facturasAuto_`; 3. `encuestaAuto_` + `encuestaMantenimiento_`; 4. resumen diario; 5. `recordatoriosCierre_`; 6. `alertasDiarias_` (+ reincidencia); 7. `mantAvisos_`; 8. `kpiFoto_`; 9. `recordatoriosTareas_`; 10. `informeMensualAuto_` | `tic:documentos-sincronizar` `dailyAt('06:30')`; `tic:diario` `weekdays()->dailyAt('07:00')` con los pasos 2-10, cada uno en try/catch y con error a `TIC_NOTIFICACIONES` |
| `trigSemanal` | lunes 8:00; máximo una vez por día | resumen semanal | `tic:resumen-semanal` `weeklyOn(1, '08:00')` |

**Cuidados:**
- **Días hábiles:** el original solo excluye sábados y domingos (`esHabil_`). Si se activa `sla_festivos` (D3), los comandos diarios también deben saltar festivos.
- **Colas:** los correos se envían con `Mail::queue` (cola `database`, ya configurada), para que un error de SMTP no corte el comando.

### 4.1 Correos: plantilla, envío y registro

**Plantilla** (`plantilla_` gs:1305-1322). Se reproduce en `tic::correos.layout`:
- encabezado oscuro con barra de tres colores (#2FBF71 / #3E8EF7 / #E8457A);
- antetítulo "Plataforma TI" y título h2;
- botón verde "Abrir la plataforma" con la URL de OpForce;
- pie "Mensaje automático. Proservis Temporales · Siamo Servicios · Affine";
- ancho de 560 px (hasta 900 px si el cuerpo empieza con `<!--ancho:NNN-->`).

**Envío** (`enviar_` gs:1373-1395; `enviarCorreo_` gs:1348-1367):
- **Asunto siempre `[Plataforma TI] ` + asunto.**
- Remitente con nombre `correo_nombre`.
- Responder a `correo_responder_a`, salvo que el correo traiga su propio responder-a.
- Copia **oculta** a `correo_copia` si no es ya destinatario.
- Destinatarios en minúsculas, sin duplicados y válidos.
- Si `notificaciones ≠ SI` y el correo no es forzado, se registra "Omitido: notificaciones desactivadas". Sin destinatarios: "Omitido: sin destinatario".
- Errores: "Error: <msg>".
- Todo queda registrado en `TIC_NOTIFICACIONES`.

**OpForce:**
- Un servicio `CorreoTiServicio::enviar(tipo, para[], asunto, titulo, vista, datos, forzar=false, adjuntos=[], responderA=null)` con un Mailable genérico `CorreoPlataformaTi`.
- SMTP de OpForce (`MAIL_MAILER=smtp`). El remitente alterno `correo_desde` solo aplica si el SMTP lo permite (D14).

**Plantillas** (§A del análisis; gs:1397-1544, 2584-2806). Todas usan el bloque de detalle del caso (`detalleCaso_` gs:1397):
- filas Caso, Asunto, Compañía, Línea, Prioridad, Estado, Solicitante, Técnico a cargo ("Sin asignar"), "Respuesta antes de", "Solución antes de";
- bloque de tiempos (`bloqueTiempos_` gs:2791):
  - para el solicitante: "Tiempos para atender tu caso (prioridad X)", con "• Primera respuesta: máximo …" y "• Solución: máximo …";
  - para el técnico: "Con qué tiempo cuentas", con lo que queda, "ya respondido" o "vencida desde el …";
  - siempre: "Las horas se cuentan solo en la jornada laboral (lunes a viernes, 7:30 a 12:30 y 13:30 a 17:30)." (texto generado con la jornada configurada).

| Evento (función, línea) | Destinatarios | Asunto (sin prefijo) | Botones |
|---|---|---|---|
| Caso nuevo sin responsable (`notifNuevoCaso_` 1406) | **uno por persona**: Admin+Equipo si `caso_tomar ≠ NO`; si no, solo Admin | "Nuevo caso <ID> · <Prioridad> · <Empresa>"; título "Nuevo caso de soporte"; "Se registró un caso (<Origen>)." | "Tomar caso" (si `caso_tomar`) o "Asignar a <Nombre>" (hasta 10 técnicos) |
| Confirmación al solicitante | solicitante | "Recibimos tu solicitud <ID>"; "Hola X, registramos tu caso y el equipo de TI lo atenderá según su prioridad." | — |
| Asignado (`notifCasoAsignado_` 1435) | técnico (siempre); solicitante; copia al equipo (tipo `Movimiento`) | técnico: "Te asignaron el caso <ID> · <Prioridad>" (título "Tienes un caso asignado"); solicitante: "Tu caso <ID> ya tiene responsable"; equipo: "Caso <ID> asignado a <Nombre>" (+ " automáticamente (<motivo>)") | técnico: "Marcar como resuelto" |
| Resuelto (`notifCasoResuelto_` 1451) | solicitante; equipo del caso (Admins + responsable) | "Tu caso <ID> fue resuelto: confirma el cierre"; equipo: "Caso <ID> resuelto, pendiente de confirmación" | 1 a 5 (colores #E8457A, #F5A623, #F5D423, #8BD35A, #2FBF71), "Confirmar cierre", "No quedó resuelto" |
| Cerrado (`notifCasoCerrado_` 1464) | equipo del caso | "Caso <ID> cerrado"; "El caso fue cerrado por <quien>." | — |
| Reabierto (`notifCasoReabierto_` 1471) | cada Admin; el técnico | Admin: "Caso <ID> reabierto: no quedó resuelto", o "…reabierto por segunda vez" desde la 2.ª vez (título "El solicitante rechazó la solución", con el motivo citado); técnico: "Caso <ID> reabierto por el solicitante" | desde la 2.ª vez: "Reasignar a <Nombre>" |
| Cambio de estado (`notifCambioEstado_` 1494) | solicitante; equipo | "Tu caso <ID> ahora está <Estado>"; equipo: "Caso <ID>: <antes> → <Estado>" | — |
| Adjunto (`notifAdjuntos_` 1505) | equipo del caso + solicitante si quien sube no es él | "Nuevo adjunto en <ID>" | — |
| Comentario público (`notifComentarioCaso_` 1514) | del solicitante → equipo ("Respuesta del solicitante en <ID>"); del equipo → solicitante ("Novedad en tu caso <ID>") y Admins menos el autor ("Comentario en <ID> de <Autor>") | | — |
| Tarea asignada (`notifTarea_` 1530) | nuevo responsable (si no es quien asigna) | "Tarea asignada <ID> · <Titulo>" | — |
| Proyecto asignado (`notifProyecto_` 1538) | ídem | "Proyecto asignado <ID> · <Nombre>" | — |
| Resumen diario (trigDiario 1612-1648) | cada Admin y Equipo activo con algo pendiente | "Tu resumen del día": "Hola X, este es tu resumen de hoy."; "Casos abiertos a tu cargo: N (k fuera de tiempo)"; "Tareas: a vencidas · b para hoy"; "Proyectos atrasados:"; Admin: "Casos sin responsable: N". Listas de máximo 10. | — |
| Resumen semanal (trigSemanal 1713-1750) | Admin + Gerencia (un correo) | "Resumen semanal de TI": tabla por compañía y consolidado de los últimos 7 días (casos nuevos, resueltos, abiertos, proyectos activos, atrasados, tareas hechas, % de solución a tiempo o "Sin casos resueltos") | — |
| Informe mensual (§4.7) | Admin + Gerencia | "Informe mensual de TI · <Mes Año>" | — |

### 4.2 Alertas de SLA (`trigHorario` gs:1559-1600)

- Toma los casos abiertos (no demo). Umbral `pct = clamp(alerta_pct, 10, 95) / 100`.
- Cada alerta **se envía una vez por caso**: se marca la columna correspondiente. Las marcas se borran al cambiar la prioridad y al reabrir.

| Alerta | Condición | Marca |
|---|---|---|
| Respuesta vencida | sin primera respuesta y ahora > `LimiteRespuesta` | `AlertaResp` |
| Respuesta por vencer (solo si no venció) | sin primera respuesta y `horasLab(Creado, ahora) / horasLab(Creado, LimiteRespuesta) ≥ pct` | `AlertaPrevResp` |
| Solución vencida | ahora > `LimiteResolucion` | `AlertaSLA` |
| Solución por vencer (solo si no venció) | la misma proporción contra `LimiteResolucion` | `AlertaPrevSLA` |

- Destinatarios: Admins + responsable.
- Vencida: tipo `Alerta SLA`, asunto "VENCIDO el tiempo de <respuesta|solución> · <ID>", texto "Este caso superó el límite de <tipo> y sigue abierto[ <b>sin responsable</b>]."
- Por vencer: tipo `Alerta preventiva`, asunto "Por vencer: <tipo> · <ID> (faltan X,Y h laborales)", texto "Ya pasó el 75 % del tiempo de <tipo> y faltan unas X horas laborales. Atiéndelo para no incumplir el compromiso…"

### 4.3 Casos sin asignar, olvidados y reincidencia

**`alertaSinAsignar_`** (gs:2819-2838), cada hora, solo en horario laboral:
- Toma casos `Nuevo` sin responsable con `ahora − Creado ≥ alerta_sin_asignar_horas` (horas **calendario**) y ≤ 7 días.
- Una vez por caso (`TIC_AVISOS` `sin-asignar`).
- Un correo a cada Admin: "Sin responsable: <ID> · <Prioridad>", título "Caso sin asignar", con botones "Asignar a…".

**`alertasDiarias_`** (gs:2854-2886), diaria:
- Tipos: "en espera" (`En espera`, umbral `alerta_espera_dias` = 3) y "sin movimiento" (`Asignado`/`En proceso`, umbral `alerta_sin_mov_dias` = 2).
- Base = el mayor entre Actualizado, último comentario, último aviso y Creado. Avisa si `ahora − base ≥ umbral días − 1 h`.
- Máximo 3 avisos por caso (`TIC_AVISOS` `olvidado`).
- Agrupado por destinatario (responsable, o Admins si no hay).
- Asunto "Casos que necesitan atención (N)". Secciones:
  - "En espera desde hace varios días — pide la información pendiente o cambia el estado:"
  - "Sin movimiento — agrega un comentario con el avance o cambia el estado:"
- Hasta 15 por sección; con más de 30: "…y más."

**`alertaReincidencia_`** (gs:2889-2910):
- Casos creados en los últimos 30 días, agrupados por correo del solicitante ("Solicitante <nombre>") y por `Empresa|Tipo` ("Tipo «X» en <Empresa>").
- Avisa si el grupo tiene ≥ `alerta_reincidencia` (3).
- Una vez cada 30 días por grupo (`TIC_AVISOS` `reincidencia`, clave = sha256 del grupo).
- A Admins: "Casos repetidos: <label> (N en 30 días)", texto "<label> tiene N casos en los últimos 30 días. Puede haber un problema de fondo."

### 4.4 Asignación automática (`elegirTecnico_` gs:4997-5020)

- Modo `asigna_modo`:
  - `NO`: no asigna;
  - `CARGA`: técnico con menos carga;
  - `LINEA`: técnicos cuya línea coincide (`lineaCoincide_` gs:4985).
- **Coincidencia de línea:** ambas sin tildes y en minúsculas; igualdad, o algún fragmento de la línea del técnico (separado por `, ; / |` o " y ") de ≥ 3 letras, distinto de "soporte", contenido en la línea del caso. Si nadie coincide, se usan todos y el motivo es "ningún técnico de la línea, menor carga".
- **Candidatos:** Equipo activos, más Admin si `asigna_admin = SI`.
- **Carga** = Σ pesos de sus casos abiertos (`PESO_PRIO_`: Crítica 4, Alta 3, Media 2, Baja 1).
- **Desempate:** menor carga → asignado hace más tiempo (nunca asignado primero) → correo.
- **Efectos:** responsable, `Asignado = ahora`, `Estado = Asignado`, `PrimeraRespuesta = ahora`. Nota interna "Asignación automática a <Nombre> (<motivo>)." y registro tipo `Asignación automática`.
- **OpForce:** se llama dentro del servicio de creación del caso, en la misma transacción.

### 4.5 Escalamiento y tareas vencidas

**`escalaCasos_`** (gs:5025-5073), cada hora en horario laboral:
- **Sin tomar:** sin responsable, creado hace ≤ 30 días y `horasLab(Creado, ahora) ≥ escala_sin_tomar_horas` (4).
- **Vencido:** límite de solución pasado hace ≤ 30 días y `horasLab(Límite, ahora) ≥ escala_vencido_horas` (8).
- Cada caso se avisa **una sola vez** por tipo (`TIC_AVISOS` `escala-sin-tomar` / `escala-vencido`).
- Un correo por tipo a Admin + Gerencia, hasta 15 casos y luego "…y N más en la plataforma.":
  - "ESCALADO: N caso(s) lleva(n) más de <h> h laborales sin responsable" (título "Casos sin nadie a cargo");
  - "ESCALADO: N caso(s) sigue(n) abierto(s) tras vencer su tiempo de solución" (título "Casos vencidos sin resolver").

**`recordatoriosTareas_`** (gs:5081-5122), diaria:
- Tareas no Hechas con compromiso y `días de atraso ≥ tarea_vencida_dias` (1).
- Cada `tarea_recordar_cada` (3) días (con 1 h de holgura), hasta `tarea_recordar_max` (3) recordatorios. Luego se escala una vez. Sin responsable se escala directo.
- Recordatorio por responsable (hasta 15): "Tienes N tarea(s) vencida(s)" — "Hola X, estas tareas tienen el compromiso vencido. Termínalas, o mueve la fecha si cambió el plan: … Si no se cierran, después de <max> recordatorios se avisa a los administradores."
- Escalamiento a Admins (hasta 20): "ESCALADO: N tarea(s) vencida(s) sin avance".

### 4.6 Cierre por confirmación, cierre automático y mantenimientos

**`recordatoriosCierre_`** (gs:1663-1704), diaria, para casos `Resuelto`:
- **Cierre automático** si `cierre_auto_dias > 0` y pasaron esos días calendario desde `Resuelto`:
  - `Estado = Cerrado`, `Cerrado = ahora`;
  - comentario público del Sistema "Cierre automático: el solicitante no confirmó en <dias> días.";
  - correo al solicitante "Cerramos tu caso <ID>", texto "El caso se cerró automáticamente porque pasaron <dias> días desde que se resolvió y no hubo respuesta. Si el problema continúa, responde este correo o crea un caso nuevo indicando este número.";
  - correo al equipo "Caso <ID> cerrado automáticamente".
- **Si no:** cada `recordatorio_cierre_dias` (2) días (−1 h de holgura), hasta `recordatorio_cierre_max` (3) recordatorios al solicitante: "Recordatorio: confirma el cierre de tu caso <ID>", con botones de cierre y calificación.
- Al llegar al máximo, un aviso a Admins + responsable: "Sin confirmar: <ID> lleva N días resuelto" — "El solicitante no respondió a <max> recordatorios…"
- Con los valores por defecto: recordatorios hacia los días 2, 4 y 6, aviso al día 8, cierre al día 10.

**Mantenimientos** (§3.7.1, gs:3479-3643, 3754):
- **Agenda del técnico** (forzado): "Tu cronograma de mantenimientos preventivos (N)" — "Se programaron N mantenimientos preventivos a tu cargo, del <d1> al <d2>. El día anterior se avisa a cada usuario. Al terminar cada uno, regístralo en Inventario → Mantenimiento con su lista de chequeo y se programa el siguiente solo." Lista de hasta 40.
- **Aviso al usuario del equipo:**
  - diario, `mant_aviso_dias` días hábiles antes (0 = el mismo día), si `mant_aviso_usuario ≠ NO`; una vez por mantenimiento y fecha (`TIC_AVISOS` `mant-usuario`);
  - asunto "Mantenimiento preventivo de tu equipo: dd/MM/yyyy[ HH:MM]";
  - texto "Hola <nombre>, el <fecha>[ a las HH:MM] <técnico|el área de TI> hará el mantenimiento preventivo de tu equipo <Etiqueta · Tipo · Marca>. Para que sea rápido: guarda tu trabajo, deja el equipo disponible ese día y, si no estarás, avísanos para reprogramarlo. Dura cerca de 30 a 45 minutos."
  - **Correo del usuario**, en este orden (`mantEmailUsuario_` gs:3493):
    1. `INES_USUARIOCORREO`;
    2. directorio por nombre y compañía;
    3. usuario de la plataforma con el mismo nombre;
    4. último caso del mismo solicitante.
- **Aviso al jefe** (forzado): "Cronograma de mantenimiento preventivo de tu equipo de trabajo (N equipos)", con tabla Día, Hora, Usuario, Equipo y Ciudad.
- **Recordatorio a técnicos** (diario, **sin control de repetición**: se envía todos los días):
  - abiertos con `Programada ≤ hoy + 7`, agrupados por responsable (sin responsable → Admins);
  - asunto "Mantenimientos preventivos: N por hacer[ (V vencidos)]";
  - recomendación: enviarlo solo en días hábiles y no repetir el mismo listado dos días seguidos (D17).
- **Acta al usuario** (forzado): "Acta de mantenimiento preventivo de tu equipo <Etiqueta>":
  - "Hola <nombre>, el <fecha> se hizo el mantenimiento preventivo de tu equipo <…>. Adjuntamos el acta de mantenimiento (FOR-TI-002). Por favor revísala, fírmala (a mano y escaneada, o con firma digital) y respóndenos este correo con el PDF firmado.";
  - con fotos: "También va el documento con las fotos del mantenimiento.";
  - cierre: "Si algo no corresponde, cuéntanos en la respuesta y la corregimos. Gracias."

### 4.7 Informe mensual y fotos de KPI

**`informeMensualAuto_`** (gs:5191-5200):
- Corre si `informe_mensual ≠ NO`, en los días 1 a 7 del mes y en el primer día hábil (por el filtro de trigDiario).
- Informa el mes anterior, una sola vez (`TIC_AVISOS` `informe-mensual`, clave `yyyy-MM`).
- Destinatarios: Admin + Gerencia activos.
- Cuerpo (`informeHtml_` gs:5148-5178, ancho 760):
  1. "Resultados de <mes año>" (cumplen / cerca de la meta / no cumplen / sin meta);
  2. "Requieren atención";
  3. "Análisis automático" (`kpiHallazgos_` gs:5998: "Frente al periodo anterior, X indicadores mejoraron, Y empeoraron y Z se mantuvieron.", brecha, racha "Lleva N meses seguidos sin cumplir.", compañía peor y acción sugerida);
  4. "Qué no nos permitió cumplir" (6 registros por KPI);
  5. "Indicadores por compañía" (✓ / ! / ✕ / N/A);
  6. "Casos de soporte del mes" (Nuevos, Resueltos, Abiertos hoy).
- Adjuntos: el CSV de KPI y, si `informe_resumen_pdf ≠ NO`, el PDF del resumen ejecutivo. Si el PDF falla, se registra el error y el correo sale igual.
- Botón Admin: "Enviarme el informe del mes anterior" (forzado, solo a quien lo pide).

**`kpiFoto_`** (gs:4419), diaria:
- Guarda en `TIC_KPI_HISTORIAL` el valor del **mes actual** de los KPI marcados como foto (hoy solo `vida_util`), para el consolidado y cada compañía (upsert).
- Recomendación: guardar también los 14 KPI del mes que cierra, el día 1. Así el histórico no cambia si se corrigen datos viejos (D23).

### 4.8 Documentos desde Drive (`docsSincronizar_` gs:4759-4805; `leerEncabezados_` gs:4829-4906)

**Recorrido:**
- Para cada compañía con carpeta configurada se recorre la carpeta "Publicados" de forma recursiva (Drive API `files.list`, `supportsAllDrives`), con límites de 3 000 archivos y 200 s.
- Estructura esperada: `Publicados <compañía> / <proceso> / <tipo> / archivos`. Se ignoran `~$…` y accesos directos.

**Clasificación** (`docsClasifica_` gs:4690):
- código `^([A-Za-z]{2,4}-[A-Za-z]{1,5}-\d{1,4})`;
- versión `vN(.N)`;
- tipo por prefijo: POL Política; PRO/PRC Procedimiento; INS/INT Instructivo; FOR Formato; MAN Manual; PLA Plan; DCP/CAR Caracterización; ACT Acta; INF Informe;
- si no, por nombre de carpeta (formato, instructivo, procedimiento, política, manual, plan, caracterización/descripción de proceso, documento general → Otro);
- si no, por las primeras palabras del archivo;
- proceso = primera carpeta que no es de tipo, sin número inicial.

**Escritura:**
- La fila se busca por `DriveID`.
  - **Nueva:** Vigente, Fecha = modificado, Origen Drive.
  - **Existente:** se actualizan los campos derivados. Si el encabezado ya se leyó (`SI`), manda el encabezado en nombre, tipo, código y versión. Un Obsoleto de Drive que reaparece vuelve a Vigente.
  - Los campos manuales nunca se tocan.
- **Desaparecidos:** solo si el recorrido fue completo y sin errores, las filas de Drive no vistas pasan a Obsoleto.

**Lectura de encabezados** (hasta 285 s):
- se lee si `Leido ≠ Modificado` o el encabezado está en `NO`/`ERROR`;
- primeros 2 500 caracteres:
  - Google Docs: encabezado + cuerpo;
  - Google Sheets: 12 filas × 10 columnas;
  - docx: `word/header*.xml` + `document.xml`;
  - xlsx: sharedStrings + sheet1, filas ≤ 12;
  - PDF o doc: **OCR** convirtiendo a Google Doc;
- se extrae "Código:", "Versión:", "Fecha de (actualización|emisión|vigencia):", la etiqueta de tipo y el título (texto en mayúsculas → tipo oración, conservando TI, TIC, SGSI, HSEQ, ISO).

**OpForce (D11).** Tres opciones:
- **(a)** Mantener la sincronización con Drive: requiere cliente de Drive con **cuenta de servicio** (plantilla `app/Integraciones/Firebase/Credenciales.php` con scope `drive.readonly`), carpetas compartidas con esa cuenta, y extracción de texto con PhpWord / PhpSpreadsheet / `pdftotext`. El OCR de PDF escaneados no tendría equivalente sin Google o Tesseract.
- **(b)** Dejar Documentos como registro manual con enlace.
- **(c)** Subir los archivos a OpForce.

Recomendación: **(a) sin OCR** en la fase 3, comando `tic:documentos-sincronizar` diario.

### 4.9 Facturas desde Gmail (`facturasProcesar_` gs:7214-7266)

**Hoy:**
- Corre a diario en días hábiles si `facturas_activo = SI`, sobre el **buzón de la cuenta que publica el script**.
- Búsqueda: `(label:"Facturas" OR filename:zip OR filename:xml) -label:"Facturas-procesadas" -label:"Facturas-omitidas" has:attachment newer_than:120d`, primeros 50 hilos.
- **Deduplicación:**
  - por id de mensaje;
  - dura `NIT|Factura`;
  - suave `NIT|yyyy-MM|round(Total)` (sin contar las "Por revisar").
- **Asunto DIAN** `NIT;Nombre;Número;Tipo;…` (≥ 4 partes y NIT de ≥ 5 dígitos):
  - si el proveedor está marcado "No es de TI" → ignorado;
  - si `NIT|número` ya existe → duplicado.
- **Adjuntos:**
  - `.zip` → cada `.xml` adentro; `.xml` directo;
  - parser UBL 2.1 (`facParseXml_` gs:7125): AttachedDocument con CDATA; Invoice, CreditNote o DebitNote; número `ID`; `IssueDate`; proveedor y NIT de `AccountingSupplierParty`; cliente de `AccountingCustomerParty`; subtotal `TaxExclusiveAmount || LineExtensionAmount`; total `PayableAmount` o subtotal + IVA; IVA = primer `TaxAmount`; concepto = primer `Item/Description|Name` (90 caracteres); **nota crédito en negativo** con prefijo "Nota crédito";
  - PDF sin XML: OCR + expresiones regulares (NIT, fecha, total, número, cliente).
- **Compañía:** por la cuenta destinataria (`facturas_cuentas`, To y Cc), si no por el nombre del cliente (proservis, siamo, affine), si no por el NIT del cliente.
- **Categoría:** de `TIC_PROVEEDORES`.
- **Estado:** Por revisar si faltan datos; Ignorada si "No es de TI"; Por clasificar si falta compañía o categoría; si no, Procesada.
- Sin datos pero con asunto DIAN: fila "Por revisar" con lo que tenga el asunto.
- **Etiquetas:** el hilo queda `Facturas-procesadas` si algo se procesó, si no `Facturas-omitidas`.
- **Alerta** (forzada) a Admins si hay pendientes: "Facturas por clasificar o revisar: N" — "Se leyeron facturas del correo y N necesitan una mirada: proveedor sin categoría o datos que no se pudieron leer. Entra a Área → Facturas; la categoría de cada proveedor solo se asigna una vez."

**OpForce:**
- **Se reutiliza `app/Integraciones/Google/Gmail`**: `listar($consulta)`, `adjunto($mensajeId, $adjuntoId)`, `etiqueta($nombre)` y `organizar($ids, $poner)`, con scope `gmail.modify`.
- Necesita un `CorreoAsistente` (token OAuth) del **buzón que recibe las facturas**. Hoy esos tokens son por usuario (`CORREO_ASISTENTES`). Hay que elegir qué usuario de OpForce conecta ese buzón (por ejemplo el Admin TI) y guardar su `USER_ID` en `TIC_CONFIGURACION.facturas_buzon_user_id` (D14).
- Ajuste necesario: `Gmail::etiqueta()` crea las etiquetas bajo `Mi Asistente/`. Hay que permitir un nombre absoluto, `Facturas-procesadas`.
- El parser XML se porta a PHP (`SimpleXML`). El OCR de PDF queda fuera (se marcan "Por revisar").
- El XML o PDF se guarda en `TIFA_ARCHIVO`.
- Comando `tic:facturas-leer` en `tic:diario`, más el botón manual.

### 4.10 Encuesta trimestral (gs:6767-7076)

**Destinatarios** (`encDestinatarios_` gs:6798):
- directorio activo (§1.22) cuya compañía contiene alguno de `encuesta_empresas`;
- sin repetir correo;
- compañía asignada por la primera palabra.

**Crear ronda** (`encCrearRonda_` gs:6820):
- `Cierra = hoy + encuesta_dias_cierre` (21);
- nombre "Encuesta de sistemas <T>[ (prueba)]";
- una respuesta por persona, con enlace personal.
- Correo **forzado**: "Encuesta de sistemas <T>: tu opinión cuenta" — "Cada tres meses el área de TI le pregunta a los usuarios cómo les va con los sistemas que usan en la compañía. Son N sistemas en una sola lista y toma unos 2 minutos: califica de 1 a 5, o marca «No aplica» en los que no uses." Botón "Responder la encuesta". "Está abierta hasta el <fecha>. El enlace es personal. Tus comentarios los lee el equipo de TI para mejorar."

**Página pública** (`pantallaEncuesta_` gs:6853; `api_encuestaResponder` gs:6885):
- "Hola <Nombre>, ¿cómo te va con los sistemas?";
- por sistema, 1-5 o "No aplica", más un comentario opcional (500) en "Cuéntanos por qué (opcional)";
- validaciones:
  - en el navegador, todos obligatorios: "Te falta responder N sistema(s) (si no lo usas, marca No aplica).";
  - en el servidor, al menos un número: "Califica al menos un sistema: si no usas ninguno, no necesitas responder.";
- estados: "Ya respondiste esta encuesta" y "La encuesta ya cerró … en tres meses habrá otra.";
- confirmación: "Tus respuestas llegaron al área de TI. Ya puedes cerrar esta pestaña."

**Token** (`encToken_` gs:6782): `ES-id + '.' + HMAC('enc|'+id)[0..24]`. **No vence**: depende de que la ronda esté abierta y no se haya respondido.

**Automático diario:**
- `encuestaAuto_` (gs:7042-7065):
  - las rondas `Programada` con `Envio ≤ hoy` se envían;
  - si ya hay una Normal en el trimestre → Omitida;
  - sin destinatarios, se reintenta al día siguiente;
  - si el cierre ya pasó, se recorre;
  - si `Repetir`, se crea la siguiente a +3 meses;
  - aviso forzado a Admins "Se envió la encuesta de sistemas <T>".
- `encuestaMantenimiento_` (gs:7068):
  - cierra las abiertas vencidas;
  - **un** recordatorio a los que no respondieron, a los `encuesta_recordar_dias` (7) de creada: "Recordatorio: encuesta de sistemas <Periodo>" — "Te recordamos la encuesta de sistemas, que todavía no has respondido."

**OpForce:**
- Ruta pública sin sesión `GET/POST encuesta-ti/{token}` con `throttle`. El token es `TIER_TOKEN` aleatorio de 40 caracteres (o firmado con `URL::signedRoute` sin vencimiento).
- Vistas Blade `tic::publico.encuesta`.
- Comando `tic:encuestas` en `tic:diario`.

### 4.11 Acciones desde el correo (gs:2561-2760)

- **Enlaces:** `<url>?a=<token>`, válidos **14 días** (`MAIL_DIAS`). Token = `[vence|accion|caso|extra|actor]` + HMAC-SHA256.
- **Página** (`pantallaAccion_` gs:2702):
  - las acciones automáticas (asignar, tomar, reasignar, calificar, cerrar) **se ejecutan por JavaScript al cargar**, para que los analizadores de enlaces del correo no las disparen;
  - "resolver" pide una nota opcional ("Qué hiciste para resolverlo…"), que se guarda como comentario público "Solución: …";
  - "reabrir" pide el motivo ("¿Qué sigue pasando?").
- **Validación** (`validaAccion_` gs:2635-2691):
  - actor activo Admin o Equipo para asignar, tomar, reasignar y resolver; resolver además exige que **siga siendo el responsable**;
  - calificar, cerrar y reabrir exigen que el actor sea el solicitante y que el caso esté Resuelto (calificar también acepta Cerrado; una sola vez);
  - mensajes: "El enlace no es válido.", "El enlace venció. Entra a la plataforma para hacerlo desde allí.", "…ya lo tomó X (fecha). No hace falta que hagas nada.", "Ya calificaste el caso X. ¡Gracias!", "Este enlace no corresponde a tu caso."
- **Respuestas:**
  - "Listo: el caso X quedó a tu cargo. Le avisamos a quien lo pidió y al resto del equipo.";
  - "Listo: el caso X quedó asignado a <Nombre>…";
  - "Listo: el caso X quedó como resuelto y se le avisó a quien lo pidió para que confirme el cierre.";
  - "Gracias por calificar con n de 5. El caso X quedó cerrado.";
  - "Reabrimos el caso X y avisamos al equipo. Te contactarán pronto."
- **OpForce:**
  - `URL::temporarySignedRoute('tic.correo.accion', now()->addDays(14), [...])`;
  - controlador público `AccionCorreoControlador` (GET muestra la página, POST ejecuta, con `throttle`);
  - la identidad sale del token y se ejecuta con los mismos servicios que la pantalla.

### 4.12 Adjuntos y almacenamiento

Lo que en el original va a Drive y se comparte por enlace (adjuntos de casos, actas, fotos, firmadas) pasa al disco `local` de OpForce (o `s3`, ya configurado), servido por un controlador con permisos. Convención del proyecto: `*_ARCHIVO` + `*_ARCHIVONOMBRE`.
- `tic/solicitudes/{TISO_ID}/`
- `infraestructura/actas/{INMA_ID}/`
- `tic/facturas/{año}/`
- `tic/documentos/`

Lo importado conserva su URL de Drive en `*_URLEXTERNA` hasta que se decida descargarlo (D11).

---

## 5. Integraciones externas y qué se elimina

| Integración original | Uso | Decisión en OpForce |
|---|---|---|
| **SpreadsheetApp** (Sheet principal, 18 pestañas) | base de datos | **eliminar** → PostgreSQL |
| SpreadsheetApp (presupuesto externo por compañía + FACTURAS) | presupuesto y facturas | **eliminar**: importación .xlsx anual y `TIC_FACTURAS` (D18) |
| SpreadsheetApp (FOR-TI-004, lectura y escritura en vivo) | inventario | **eliminar** después de la importación única; se deja la exportación FOR-TI-004 |
| SpreadsheetApp (CORREOS CORPORATIVOS) | directorio | **eliminar**: `TIC_DIRECTORIO` cargado por .xlsx o fuente de Personal (D12) |
| SpreadsheetApp + Drive `Files.copy` + `UrlFetchApp` (export PDF de `docs.google.com/spreadsheets/d/<id>/export?format=pdf…`, gs:6194) | acta FOR-TI-002 | **eliminar** → Blade + dompdf |
| DriveApp (carpetas de adjuntos y actas, compartir por enlace) | archivos | **eliminar** → disco `local` |
| Drive API (`Files.list`) + DocumentApp + OCR (`Files.create` con `ocrLanguage`) | sincronizar Documentos y leer encabezados | **decidir** (D11). Si se mantiene: cuenta de servicio con `drive.readonly` |
| GmailApp `search` / labels / adjuntos | facturas | **mantener**, reutilizando `Integraciones/Google/Gmail` con OAuth (D14) |
| GmailApp `sendEmail(from: alias)` / MailApp | envío | **reemplazar** por SMTP de OpForce |
| CacheService | caché y códigos de ingreso | caché de Laravel |
| PropertiesService | contadores y marcas | `TIC_AVISOS` y secuencias de PostgreSQL |
| LockService | concurrencia | transacciones + `lockForUpdate` (tomar caso, consecutivos) + `Cache::lock` en comandos |
| ScriptApp triggers | automatismos | scheduler de Laravel |
| HtmlService (Index, páginas públicas, HTML → PDF) | interfaz | Blade + dompdf |
| Utilities (HMAC, SHA-256, zip, base64) | tokens, contraseñas, XML de facturas | `hash_hmac`, `URL::signedRoute`, `ZipArchive` |
| SSO `?eco=` (`ECO_SSO_SECRETO`, `PlataformaTiControlador::token`) | iframe | **eliminar** en la fase 4 |
| Contraseña propia de administradores (hash × 100 en propiedades) | ingreso | **eliminar** (login OpForce) |
| Código de 6 dígitos al correo para externos | ingreso de clientes | D4 |
| Datos de demostración | pruebas | **eliminar** |
| Librería QR (Kazuhiko Arase, html:516-2807) | QR | reutilizar la librería JS que tenga OpForce o una por CDN (`qrcode-generator`) |
| `COST_B64` / `DASH_B64` / `LOGOS` incrustados | tableros y logos | rehacer en Blade; logos desde `EMPLEADORES` o `public/` |

---

## 6. Plan de construcción por fases

**Tamaños:** S ≈ 1-2 días, M ≈ 3-5, L ≈ 6-10, XL ≈ 11-15 días de una persona. Incluyen pruebas (Pest/PHPUnit) y la actualización del LEEME.

### Fase 0: decisiones (S)

Resolver las dudas D1-D9 y D18 (§7). Sin ellas, la fase 1 no puede cerrar el modelo.

### Fase 1: base de datos, motor e importador (XL, ≈ 12-15 días; una o dos personas, secuencial)

1. **Migraciones** (Tic e Infraestructura):
   - `ampliar_tic_solicitudes_plataforma_ti`, `ampliar_tic_solicitudes_notas`, `ampliar_tic_proyectos`, `ampliar_tic_proyectos_tareas`, `ampliar_infra_especificaciones`;
   - las 22 tablas nuevas;
   - permisos y roles (`crearPermisos`: `tic-gerencia`, roles `ti-*`);
   - semillas de `TIC_CATALOGOS` y valores por defecto en `config/plataforma_ti.php`.
2. **Modelos** (`ModelWithSoftDeletes`), relaciones y accesores de código (`C-0001`…).
3. **Motor común** (§3.0):
   - `CalendarioLaboralServicio`, `LimitesSlaServicio`, `CostoCasoServicio`, `HorasAutomaticasServicio`, `ConfiguracionTiServicio`, `PlataformaTiPermisos`, `CorreoTiServicio` (solo el envío);
   - pruebas unitarias con valores calculados a mano desde las funciones del original.
4. **Importador** `tic:importar-plataforma` (§1.24) con `--dry-run` y `--verificar`.
5. **Prueba de aceptación:** importar la copia real y conciliar conteos.

**Archivos:** solo `BaseDeDatos/`, `Backend/Modelos/`, `Backend/Servicios/Motor/`, `Backend/Servicios/Importacion/`, `Backend/Comandos/`.

### Fase 2: pantallas, en 5 frentes paralelos

Cada frente tiene sus propias carpetas de controladores, servicios, vistas y rutas, para no tocar los mismos archivos.
- Las rutas van en archivos separados que `Rutas/web.php` incluye: `Rutas/pti-soporte.php`, `pti-proyectos.php`, etc. `Rutas/web.php` se edita una sola vez en la fase 1 con los `require`.
- El menú `config/areas.php` y `config/guias.php` los edita **un solo frente** (E) al final.

| Frente | Alcance | Carpetas que toca | Tamaño |
|---|---|---|---|
| **A. Mesa de ayuda** | Casos (lista, detalle, crear, editar, tomar, comentarios, adjuntos), Mis solicitudes, reabrir y calificar, problemas recurrentes, casos parecidos, Costos por caso | `Tic/Backend/{Controladores,Servicios}/Soporte/`, `Tic/Frontend/Vistas/soporte/`, `Rutas/pti-soporte.php` | XL (≈ 12 d) |
| **B. Proyectos** | Proyectos, tablero de tareas, ROI y portafolio, requerimientos, Desarrollo (capacidad, riesgo, Gantt) | `…/Proyectos/`, `Frontend/Vistas/proyectos/`, `Rutas/pti-proyectos.php` | L (≈ 9 d) |
| **C. Inventario** | Inventario (lista, familias, alertas, salud, ficha, historial, formulario, exportación), QR y etiquetas, mantenimientos (programar por franjas, lista, lote, calendario, ejecutar, costo), actas PDF, fotos, firmada | `Infraestructura/Backend/{Controladores,Servicios}/Plataforma/`, `Infraestructura/Frontend/Vistas/plataforma/`, `Infraestructura/Rutas/pti-inventario.php` | XL (≈ 14 d) |
| **D. Indicadores** | 14 KPI + semáforo + no aplica + notas + metas + CSV, Resumen, Resumen ejecutivo (pantalla y PDF) | `Tic/Backend/Servicios/Indicadores/`, `…/Ejecutivo/`, `Frontend/Vistas/{indicadores,resumen,ejecutivo}/`, `Rutas/pti-indicadores.php` | XL (≈ 13 d) |
| **E. Área y administración** | Documentos (manual), Presupuesto (pantalla + carga .xlsx), Facturas (pantalla + revisar + proveedores), Encuesta (pantalla de administración), Administración (perfiles TI, configuración, catálogos, notificaciones, panel de automatizaciones), menú y guías | `…/{Documentos,Presupuesto,Facturas,Encuesta,Administracion}/`, `Rutas/pti-area.php`, `config/areas.php`, `config/guias.php` | XL (≈ 12 d) |

**Dependencias entre frentes:**
- D lee las tablas de A, B y C, pero **no su código**: los KPI se calculan con consultas propias sobre los modelos. Puede trabajar con datos importados desde el primer día.
- A dispara los correos con `CorreoTiServicio` (fase 1) y deja los eventos de dominio (`CasoCreado`, `CasoAsignado`, `CasoResuelto`…) para que la fase 3 cuelgue los avisos.
- Todos usan un componente Blade común de cabecera (compañía y año) que se crea en la fase 1: `Tic/Frontend/Componentes/filtro-plataforma.blade.php`.

### Fase 3: automatismos (L, ≈ 10 días; dos personas en paralelo)

- **Persona 1, avisos de mesa y proyectos:**
  - plantillas y Mailables de §4.1;
  - escuchas de eventos;
  - `tic:alertas-horarias` (SLA, sin asignar, escalamiento);
  - `tic:diario` (resumen diario, cierre y recordatorios, olvidados, reincidencia, tareas, informe mensual, fotos de KPI);
  - `tic:resumen-semanal`;
  - acciones firmadas desde el correo (§4.11).
- **Persona 2, procesos externos:**
  - `tic:facturas-leer` (Gmail + parser UBL);
  - `tic:encuestas` + página pública (§4.10);
  - avisos de mantenimiento (agenda, usuario, jefe, técnicos);
  - `tic:documentos-sincronizar` (si D11 = Drive).
- Registro en Kernel, `TIC_NOTIFICACIONES`, `TIC_AVISOS` y panel de automatizaciones.

### Fase 4: paralelo, conciliación y retiro del iframe (M, ≈ 4-5 días + 2-4 semanas de paralelo)

1. **Paralelo:**
   - importar cada noche con `--verificar`;
   - comparar KPI y conteos contra el original;
   - **dejar los automatismos de OpForce con `notificaciones = NO`** (los forzados también apagados por bandera) para no duplicar correos.
2. **Día de corte:**
   - congelar el Sheet (solo lectura);
   - importación final;
   - activar notificaciones y comandos;
   - desactivar los disparadores del Apps Script (`quitarTriggers`);
   - quitar `facturas_activo`.
3. **Retiro:**
   - `PlataformaTi`: el controlador redirige `plataforma-ti/{vista}` a la nueva ruta durante un tiempo y luego se borra;
   - `config/plataforma_ti.php` queda solo con la tabla de compañías y los valores por defecto;
   - menú `plataforma-ti` → nuevas opciones;
   - borrar `PLATAFORMA_TI_URL` y `PLATAFORMA_TI_SECRETO`;
   - actualizar `docs/modulos/plataforma-ti.md`, `tecnologia.md` y los LEEME.
4. **Retirar o fusionar las pantallas nativas viejas de `Tic`** que queden duplicadas: `tic.mesa`, el kanban de fases y las categorías (D1, D7).

**Total estimado:** ≈ 12-15 (F1) + 12-14 (F2 en paralelo, el frente más largo) + 10 (F3) + 5 (F4) ≈ **40-45 días hábiles de calendario** con 5 personas en la fase 2, o ≈ 85-95 días-persona en total.

---

## 7. Dudas que solo el usuario puede resolver

| # | Duda | Propuesta por defecto |
|---|---|---|
| **D1** | ¿Las reglas de la Plataforma TI **reemplazan** las de la mesa nativa de `Tic` (categorías con horas por tipo, factores por prioridad, jornada 7-17)? ¿Hay datos reales en `TIC_SOLICITUDES` que conservar? | Sí: una sola mesa con las reglas de la Plataforma TI. `TIC_CATEGORIAS` queda sin uso (o se usa como "Tipo"). |
| **D2** | Las dos definiciones de "a tiempo" (Resumen en horas calendario, con "sin límite = fuera"; KPI en horas laborales, con "sin límite = dentro"). ¿Se conservan ambas o se unifican? | Conservarlas en el paralelo y unificar a horas laborales después. |
| **D3** | SLA: ¿se activan tiempos por prioridad (`sla_*`, hoy sin uso) o se sigue con 2 h / 2 h para todo? ¿Se descuentan **festivos** en el SLA? | Mismo comportamiento (2/2, sin festivos), con las banderas listas para activarlas. |
| **D4** | Solicitantes **externos** (clientes con `dominios_clientes`) y empleados que no son usuarios de OpForce: ¿se les crea usuario en `users` (login por código sin contraseña), se hace un portal público con enlace firmado, o solo los atiende el equipo registrando el caso? ¿Qué pasa con `cedula`/`username` obligatorios en `users`? | Crear usuario liviano con rol `ti-solicitante` y acceso por código de un solo uso. |
| **D5** | Compañías: ¿cuál es el `EMPL_ID` de Proservis Temporales, Siamo Servicios y Affine? ¿Y Misuper, Mendiola, Anfibia Transportes y La Camelia del inventario, que no son de la Plataforma TI? | Tabla de equivalencias en config; las que no existan → `EMPL_ID` null + texto en `INES_EMPRESATEXTO`. |
| **D6** | ¿Se siguen mostrando los códigos `C-0001`, `P-0001`, `EQ-0001` para lo nuevo, o se adopta el formato OpForce (`TIC-#####`, `TI-####`)? | Conservar los códigos viejos en lo importado y usar los de OpForce en lo nuevo, buscando por ambos. |
| **D7** | Proyectos: ¿estado de la Plataforma TI (Planeado / En curso / En pausa / Completado / Cancelado) o fase de Tic (idea → cerrado)? ¿Se conserva el kanban por fase? | Estado de la Plataforma TI y fase derivada. Se retira el kanban de fases. |
| **D8** | Inventario: ¿OpForce pasa a ser la única fuente y el archivo FOR-TI-004 se congela? ¿Los estados Inactivo y Donación se modelan sobre `ACFI_ESTADO`/`INES_ESTADOTECNICO` o con columna propia? | Sí, OpForce como única fuente, con `INES_ESTADOPTI` para no perder valores. |
| **D9** | Mantenimientos de TI: ¿tabla propia `INFRA_MANTENIMIENTOS` (propuesta) o integrarlos en el módulo `Mantenimiento` (`ORDENES_TRABAJOS` / `MTTO_PROGRAMACION`)? ¿Se quita del menú el enlace actual "Mantenimiento de equipos TI" del módulo Mantenimiento? | Tabla propia y retirar el enlace duplicado. |
| **D10** | Acta FOR-TI-002: ¿basta un PDF Blade que reproduzca el formato (celdas y textos), o el sistema de gestión exige el archivo oficial de la plantilla (código, versión y logo controlados)? ¿Quién entrega la plantilla vigente? | PDF Blade fiel al formato, con código y versión en configuración. |
| **D11** | Documentos: ¿se mantiene la sincronización con las carpetas "Publicados" de Drive (necesita cuenta de servicio de Google Workspace con acceso a esas carpetas) o se pasa a registro manual o archivos en OpForce? ¿Se descargan a OpForce los adjuntos y actas que hoy están en Drive? | Drive con cuenta de servicio, sin OCR. Los adjuntos viejos quedan como enlace. |
| **D12** | Directorio de correos: ¿se sigue usando el archivo CORREOS CORPORATIVOS (cargado por .xlsx) o hay una fuente en OpForce (Personal / Terceros) con correo corporativo y estado? | Cargar .xlsx en `TIC_DIRECTORIO` y evaluar Personal después. |
| **D13** | Proveedores de facturas: ¿se usa la tabla `PROVEEDORES` existente (PK `PROV_ID`) o una propia `TIC_PROVEEDORES` (NIT → categoría)? | Propia. |
| **D14** | Correo: ¿qué buzón recibe las facturas y qué usuario de OpForce lo conecta por OAuth? ¿El remitente alterno (`correo_desde`) es posible con el SMTP de OpForce? | El buzón del Admin TI; el remitente lo define el SMTP. |
| **D15** | ¿Se construyen la matriz de **cobertura** y el **planificador automático** de mantenimientos, que existen en el backend pero no en la pantalla del original? | No en esta migración (solo se importan las tablas). |
| **D16** | Encuesta: ¿qué sistemas, compañías y días van por defecto? ¿Se agrega su editor? ¿Los enlaces de encuestas abiertas al momento del corte deben seguir funcionando? | Editor sí. Cortar después de cerrar la ronda en curso. |
| **D17** | Corregir los comportamientos raros del original: contador de recordatorio de cierre que no se reinicia al reabrir; recordatorio diario de mantenimientos sin control de repetición; doble cierre de mantenimientos; batería en equipos de mesa; `TipoDisco` no guardado; QR sin control de rol; CSV de KPI que ignora "no aplica". | Corregir todos y anotarlos en el LEEME. |
| **D18** | Presupuesto: ¿OpForce pasa a ser la fuente (carga .xlsx anual con el mismo formato, o edición en pantalla) o se sigue leyendo el Google Sheet (necesita la API de Sheets con cuenta de servicio)? | Carga .xlsx con el mismo formato. |
| **D19** | ¿Se aceptan que los enlaces de los correos ya enviados (acciones de 14 días y encuestas) dejen de funcionar después del corte? | Sí, con una página que diga "Este enlace es de la plataforma anterior; entra a OpForce". |
| **D20** | Los roles `admin` y `owner` de OpForce pasan todos los permisos: ¿deben ver nómina, costos y facturas de TI? | Sí, por regla de OpForce, salvo que se pida lo contrario. |
| **D21** | Notas de análisis de KPI: ¿mostrar todas las del indicador (como hoy) o solo las del mes y compañía? | Por compañía, con el mes visible. |
| **D22** | ¿Se necesita confirmación de lectura de documentos por persona? No existe hoy. | Fuera de alcance. |
| **D23** | ¿Se guarda el histórico mensual de los 14 KPI (foto al cierre del mes) para que no cambien al corregir datos viejos? | Sí, el día 1 de cada mes. |
| **D24** | Retiro: ¿se pueden borrar los módulos o pantallas nativos duplicados de `Tic` (mesa, categorías, kanban) y el iframe, o deben convivir un tiempo? | Convivir hasta el fin del paralelo y luego borrar. |

## 8. Decisiones tomadas (27-nov-2026)

| Duda | Decisión | Quién |
|---|---|---|
| D1 | Una sola mesa con las reglas de la Plataforma TI (las tablas `TIC_*` e `INFRA_ESPECIFICACIONES` están vacías en producción). | Datos de producción |
| D3 | Mismo comportamiento (2 h / 2 h laborales, sin festivos), con las banderas por prioridad listas para activarse. | Por defecto |
| D4 | Usuario liviano con rol `ti-solicitante` (solo ve sus casos) y entrada por código de un solo uso al correo. | Usuario |
| D5 | En `EMPLEADORES` solo existen Siamo (1) y Anfibia (3). Las demás compañías (Proservis Temporales, Affine, Misuper, Mendiola, La Camelia) van por tabla de equivalencias; si no existen, `EMPL_ID` null + texto. | Datos de producción |
| D7 | Estado de la Plataforma TI y fase derivada. | Por defecto |
| D9 | Mantenimientos dentro de Infraestructura (tabla propia); se retira el enlace duplicado del módulo Mantenimiento. | Usuario |
| D11 | **Sin Google Drive.** Documentos, actas, fotos y adjuntos se importan una sola vez (desde la descarga .zip de Drive) y desde entonces se suben y versionan en OpForce. Nada se sincroniza con Drive. | Usuario |
| D18 | Presupuesto: carga del .xlsx anual en OpForce, con el mismo formato. | Usuario |
| Gmail / facturas | Consecuente con D11: la meta es no depender de Google. Las facturas se cargan en OpForce; la lectura desde Gmail queda opcional (desactivada) hasta que el usuario la pida. | Por defecto |

## 9. Estado de la fase 1 (27-nov-2026)

**Hecho:** base de datos, motor de cálculo, importador del .xlsx, importador de archivos de Drive y pruebas. Aplicado en `zafora_nueva` (migraciones `2026_12_01_100000` a `100003`); las tablas quedan vacías hasta que se importe el .xlsx real.

### 9.1 Base de datos

| Módulo | Ampliadas | Nuevas |
|---|---|---|
| Tic | `TIC_SOLICITUDES`, `TIC_SOLICITUDES_NOTAS`, `TIC_PROYECTOS`, `TIC_PROYECTOS_TAREAS` | `TIC_PROYECTOS_NOTAS`, `TIC_KPI_NOTAS`, `TIC_ADJUNTOS`, `TIC_REQUERIMIENTOS`, `TIC_PERFILES`, `TIC_CATALOGOS`, `TIC_CONFIGURACION`, `TIC_NOTIFICACIONES`, `TIC_AVISOS`, `TIC_COBERTURA`, `TIC_KPI_HISTORIAL`, `TIC_PROVEEDORES`, `TIC_ENCUESTAS`, `TIC_ENCUESTAS_RESPUESTAS`, `TIC_DOCUMENTOS`, `TIC_PRESUPUESTO_NOMINA`, `TIC_PRESUPUESTO_GASTOS`, `TIC_FACTURAS`, `TIC_DIRECTORIO` |
| Infraestructura | `INFRA_ESPECIFICACIONES`, `ACTIVOS_FICHAS` (solo `EMPL_ID` nullable y observaciones a 1000) | `INFRA_HISTORIAL`, `INFRA_MANTENIMIENTOS`, `INFRA_MANT_ARCHIVOS` |

Roles `ti-admin`, `ti-equipo`, `ti-gerencia`, `ti-solicitante` y permiso `tic-gerencia` (migración idempotente, §2.2). Valores por defecto de la configuración en `Tic/Backend/Catalogos/ConfiguracionPorDefecto` (expuestos en `config/plataforma_ti.php → defaults`) y equivalencias de compañías en `config/plataforma_ti.php → empresas`.

**Decisiones tomadas en la fase 1** (complementan §1 y §8):
1. **Compañía en texto en todas las tablas** (`TISO_EMPRESA`, `TIPR_EMPRESA`, `TIPT_EMPRESA`, `INMA_EMPRESA`, `TIDO_EMPRESA`, `TPNO/TPGA_EMPRESA`, `TIFA_EMPRESA`, `TIER_EMPRESA`, `TIKN_EMPRESA`, `INES_EMPRESATEXTO`) además de `EMPL_ID`: Proservis Temporales y Affine no son empleadores (D5) y sin el texto los KPI por compañía no se podrían calcular. `TIC_KPI_HISTORIAL` usa `TIKH_ALCANCE` (`consolidado` o compañía) en lugar de `EMPL_ID` para la unicidad.
2. **Correo original del responsable** (`*_RESPONSABLECORREO`) cuando la persona no es usuario de OpForce (exempleados): conserva el técnico en KPI, costos y horas.
3. **Usuarios (D4):** las personas de la hoja `Usuarios` que no existen en `users` se crean como usuario liviano (usuario = correo, cédula `PTI-<hash>`, contraseña aleatoria inutilizable; entrarán por código al correo en la fase 2) con `ti-solicitante` más su rol TI. Los solicitantes de los casos **no** se crean: quedan en `TISO_SOLICITANTECORREO` / `TISO_SOLICITANTENOMBRE` y el ingreso por código (fase 2) creará el usuario y verá sus casos por ese correo (§1.2).
4. `ACTIVOS_FICHAS.EMPL_ID` pasa a nullable (la tabla estaba vacía). Ojo: la lista de Activos une con `EMPLEADORES` por `join`, así que allí no salen los equipos sin empleador; en Infraestructura sí.
5. Los festivos del SLA quedan detrás de `sla_festivos` (NO por defecto) y los tiempos por prioridad detrás de `sla_por_prioridad` (NO), listos para D3.
6. Números escritos como texto: `"1.234,5"` → 1234,5 y `"35.000"` → 35000 (punto de miles colombiano).

### 9.2 Motor (`app/Modulos/Tic/Backend/Servicios/Motor/`)

Servicios puros (sin request ni base de datos), con los nombres de campo del original para que la conciliación sea directa: `CalendarioLaboralServicio`, `LimitesSlaServicio`, `CostoCasoServicio`, `ReincidenciaServicio`, `HorasAutomaticasServicio`, `RoiServicio`, `PresupuestoServicio`, `EncuestaServicio`, `KpiMotorServicio` (los 14 KPI con meta, semáforo y «no aplica»), `Fecha`, `Texto`. Con base de datos: `ConfiguracionTiServicio` (caché 10 min) y `DatosPlataformaServicio` (tablas → motor; `DatosPlataformaServicio::motorKpi()` da el motor listo). `PlataformaTiPermisos` resume §2.2. No se hizo `CorreoTiServicio`: queda para el frente A / fase 3.

Errores del original que **no** se copiaron: KPI «sistemas» solo con `Ym` = primer mes del trimestre (ahora cualquier ronda Normal del trimestre); `TipoDisco` sin guardar (ahora `INES_TIPODISCO`). Los demás (batería del acta, doble cierre, QR sin rol, notas de KPI sin filtro, CSV sin «no aplica», `encuesta_auto`) son de pantallas o procesos de las fases 2 y 3; `encuesta_auto` ya no está en la configuración.

Pruebas: `docker exec -w /tmp/zt app-web-1 php vendor/bin/phpunit app/Modulos/Tic/Pruebas` → 22 pruebas, 153 aserciones, en verde.

### 9.3 Cómo importar

1. Descargar el Sheet principal: Archivo → Descargar → Microsoft Excel (.xlsx). Igual el de presupuesto (pestañas por compañía + FACTURAS), el FOR-TI-004 si el inventario vivía allá y CORREOS CORPORATIVOS.
2. Copiar los archivos al servidor (por ejemplo `storage/app/importacion/`) y simular:
   ```
   docker exec app-web-1 php artisan tic:importar-plataforma storage/app/importacion/plataforma.xlsx \
       --presupuesto=storage/app/importacion/presupuesto.xlsx --inventario=storage/app/importacion/FOR-TI-004.xlsx \
       --directorio=storage/app/importacion/correos.xlsx --dry-run
   ```
   El reporte muestra filas por pestaña (leídas, creadas, actualizadas, omitidas), avisos (columnas faltantes, referencias rotas), correos sin usuario, usuarios livianos que se crearían, compañías sin `EMPL_ID` y fechas no reconocidas. `--dry-run` corre todo en una transacción y la deshace.
3. Importar de verdad con `--verificar`: recalcula los 14 KPI de los últimos 12 meses (consolidado y las 3 compañías) sobre el .xlsx y sobre lo guardado, más los conteos por estado y la suma de `Costo`; tolerancia 0,1. Es la prueba de aceptación. Se puede repetir cuantas veces se quiera (upsert por `*_CODIGOPTI`); el presupuesto del año se reemplaza completo.
4. Archivos de Drive (una sola vez, D11): descargar las carpetas «Plataforma TI - Adjuntos», «Plataforma TI - Actas de mantenimiento» (con «Firmadas») y las «Publicados <compañía>» como .zip, descomprimir y correr
   ```
   docker exec app-web-1 php artisan tic:importar-archivos storage/app/importacion/drive --dry-run
   docker exec app-web-1 php artisan tic:importar-archivos storage/app/importacion/drive
   ```
   Asocia por manifiesto opcional (`manifiesto*.csv` con `idDrive;ruta`), por ID de Drive en el nombre, por el nombre que tenía en Drive (`<CasoID>_<nombre>`, el nombre de las fotos) y por el patrón de la Plataforma TI (`FOR-TI-002 <Etiqueta> <fecha> …`, `FIRMADA FOR-TI-002 …`, `FOTOS …`; documentos por nombre o código). Copia a `tic/solicitudes/{id}/`, `infraestructura/actas/{id}/` y `tic/documentos/{id}/` del disco local. Reporta los registros sin archivo (siguen con su enlace) y los archivos sobrantes.

**Ensayo hecho:** copia de `zafora_nueva` en `zafora_ensayo_ti` → migraciones (y su reversa) → importación del ejemplo `app/Modulos/Tic/Pruebas/fixtures/plataforma-ti-ejemplo.xlsx` (+ presupuesto, directorio y FOR-TI-004) en simulación, real dos veces (sin duplicar) y `--verificar` con 676 comparaciones sin diferencias → `tic:importar-archivos` asoció los 7 archivos del ejemplo. Luego se aplicaron solo las migraciones en `zafora_nueva` (sin datos de ejemplo) y se borró la base de ensayo.

**Pendiente para fases siguientes:** importar el .xlsx real y conciliar; pantallas (fase 2), avisos y procesos automáticos (fase 3), `CorreoTiServicio`.
