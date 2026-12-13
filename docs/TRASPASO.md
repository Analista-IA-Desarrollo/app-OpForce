# Traspaso — OpForce (estado al 28-nov-2026)

> **Para la próxima sesión o cuenta.** Léelo completo antes de tocar nada. Lo que está aquí ya está hecho y verificado, salvo lo marcado como pendiente.
>
> - **Repositorio:** `C:\Users\administrator\Downloads\app\app` · rama **`orden-arquitectura`** · sin push (unos 70 commits desde `024bf6b «Estado antes de ordenar la arquitectura»`). Árbol limpio.
> - **App local (Docker):**
>   - **Para encender todo:** doble clic en «Iniciar OpForce» del escritorio, que llama a `scripts/windows/iniciar-opforce.bat` → `iniciar-opforce.ps1`. El script:
>     1. Abre Docker Desktop si está cerrado.
>     2. Levanta los contenedores sin reconstruir.
>     3. Si la IP del equipo cambió, actualiza `APP_URL` y `GOOGLE_REDIRECT_URI` en `.env`, con respaldo en `Downloads\respaldos-zafora`.
>     4. Espera la página (1 a 3 minutos después de encender) y la abre.
>
>     Docker Desktop arranca solo al iniciar sesión (`AutoStart` activo desde el 30-nov-2026, más la entrada «Docker Desktop» en el inicio de Windows). Los contenedores vuelven solos (`restart: unless-stopped`).
>   - `app-web-1` responde en `https://localhost:8443` y en `https://<ip-con-guiones>.sslip.io:8443` (hoy `192-168-1-49`), que es la de `APP_URL` y Mi correo (§7). Cada vez que cambia la IP hay que registrar la nueva URI de regreso de Mi correo en Google Cloud.
>   - `app-queue-1` (cola) y `app-scheduler-1` (programador).
>   - `app-db-1`: PostgreSQL 17, esquema `siamotools`. **Base en uso: `zafora_nueva` = datos REALES de producción** (§4).
> - **Qué monta el contenedor:** `app/`, `resources/`, `routes/`, `config/`, `database/`, `storage/` y `.env`. **`public/` NO está montado**: lo que se agregue ahí necesita `docker compose build` o `docker cp`.
> - **Usuario para probar:** `cgarcia` (id **304** en la base real), con roles `admin` y `owner`. El usuario 133 era de la base de prueba y ya no aplica.
> - **Documentos clave:**
>   - [ARQUITECTURA.md](ARQUITECTURA.md): el estándar de módulos.
>   - [ORDEN-MAPA.md](ORDEN-MAPA.md): mapa del traslado y respaldos.
>   - `docs/plantilla-modulo/`: plantilla de módulo nuevo.
>   - Especificaciones: `docs/modulos/indega-pantallas-nativas-especificacion.md` y `docs/modulos/plataforma-ti-especificacion.md`.

---

## 1. Cómo trabajar en este proyecto (lecciones aprendidas)

- **Monolito modular.** Cada módulo vive en `app/Modulos/{Modulo}/` con:
  - `Backend/{Controladores,Validaciones,Servicios,Modelos,Catalogos,Eventos,Comandos}`
  - `Api/`, `Frontend/{Vistas,Componentes,Scripts,Estilos}`
  - `Rutas/{web,api}.php`, `BaseDeDatos/{Migraciones,Semillas}`
  - `Configuracion/`, `Pruebas/`, `Proveedor/{Modulo}Proveedor.php` y `LEEME.md`

  `app/Providers/ModulosServiceProvider.php` descubre solo las rutas, proveedores, comandos, migraciones y vistas (espacio `clave::`, donde la clave es el nombre del módulo en kebab-case). Lo compartido va en `app/Nucleo`.
- **Nombres:** `…Controlador`, `…Servicio`, `{Accion}{Cosa}Validacion`, modelos en singular. Las tablas van en MAYÚSCULAS y cada columna lleva un prefijo de 4 letras (p. ej. `TIC_SOLICITUDES.TISO_ID`), con auditoría `*_CREADOPOR / *_FECHACREADO / *_MODIFICADOPOR / …`.
- **Estilo visual:**
  - Clases `eg-card`, `eg-btn`, `eg-form`… de `resources/css/plataforma/ecogestion.css` y `proservis.css`, que se cargan en línea desde `resources/views/nucleo/layouts/plane.blade.php`.
  - El layout de pantallas es `nucleo.layouts.menu`.
  - JS plano, sin build. Gráficas en SVG hecho a mano (ver `app/Modulos/Indega/Frontend/Scripts/panel-analisis-comun.js`).
  - **Todo debe verse bien en el celular.** Ya hay una regla general en `proservis.css` (§8).
- **Menú:** lo manda la tabla **`NAVEGACION`** (editor en `/app/navegacion`), aplicada por `app/Nucleo/Backend/Servicios/Navegacion/MenuNavegacionServicio.php`. `config/areas.php` es el respaldo y la semilla. Las opciones nuevas se agregan con una migración idempotente que escribe en `NAVEGACION` y en `config/areas.php`. Ejemplo: `app/Modulos/Tic/BaseDeDatos/Migraciones/2026_12_02_e00001_menu_plataforma_ti_nativa.php` (otro anterior: `Inventario/…/2026_11_26_000001_stock_permisos_y_menu.php`). Los permisos son de spatie (`permissions`, `roles`, `role_has_permissions`).
- **Base real: nunca dejes datos de prueba en `zafora_nueva`.** Para probar, usa una base de ensayo:
  ```
  docker exec app-db-1 pg_dump -U postgres -Fc zafora_nueva -f /tmp/e.dump
  docker exec app-db-1 createdb -U postgres zafora_ensayo_x
  docker exec app-db-1 pg_restore -U postgres -d zafora_ensayo_x --no-owner /tmp/e.dump
  ```
  Con eso, `docker exec -e DB_DATABASE=zafora_ensayo_x app-web-1 php artisan …` corre contra la copia. Al terminar, `dropdb`. (`createdb -T` suele fallar porque hay sesiones abiertas.)
- **Verificar pantallas:** `scripts/orden/apoyo/verificar.php` recorre las rutas GET con un usuario dentro de una transacción que se deshace al final:
  ```
  docker cp scripts/orden/apoyo/verificar.php app-web-1:/tmp/verificar.php
  docker exec app-web-1 php -d memory_limit=3G /tmp/verificar.php '' 304      # todo: 473 rutas, 3 fallos heredados
  docker exec app-web-1 php -d memory_limit=3G /tmp/verificar.php tic/pti 304  # solo un filtro
  ```
  Los 3 fallos que vienen de OpForce son normales: `cnfg-dotacion/tallasdotaciones/getByProductBodega`, `gestion-negocio/ordenesplaneaciones/trash` y `gestion-negocio/ordenesrecursos/trash`.
- **PHPUnit:** el contenedor no lo trae. Hay un arnés en `/tmp/zt` del contenedor:
  ```
  docker exec -w /tmp/zt app-web-1 php vendor/bin/phpunit /var/www/html/app/Modulos/Tic/Pruebas
  ```
  Algunas pruebas usan `Tests\TestCase`, y `tests/` no está montado: se copió a `/var/www/html/tests` (`docker cp tests app-web-1:/var/www/html/tests`). Si se recrea el contenedor hay que rehacerlo: `docker cp vendor app-web-1:/tmp/zt/vendor`, enlaces a `/var/www/html/{app,bootstrap,config,database,resources,routes,storage,tests,artisan,.env,composer.json,composer.lock}`, `phpunit.xml` y `composer dump-autoload -o --no-scripts` como root.
- **Otros comandos útiles:**
  ```
  docker exec -u root app-web-1 composer dump-autoload -q     # tras crear o mover clases
  docker exec app-web-1 php artisan optimize:clear
  docker restart app-queue-1 app-scheduler-1                  # tras cambiar .env
  ```
  En Git Bash usa `export MSYS_NO_PATHCONV=1` para que no se cambien las rutas `/tmp/...` del contenedor.
- **Trabajo grande = especificación primero y después frentes en paralelo** (como Indega y la Plataforma TI):
  1. Un agente lee el sistema viejo y escribe `docs/modulos/<x>-especificacion.md`: modelo de datos con mapeo a tablas, reglas exactas, automatismos, fases y dudas para el usuario.
  2. Fase 1: base de datos, motor de cálculo puro con pruebas e importador con `--dry-run` y `--verificar`.
  3. Fase 2: pantallas en frentes que no comparten archivos; cada uno tiene su `Rutas/<x>-*.php` y solo un frente toca el menú.
  4. Cada agente hace commit solo de sus archivos (`git add` por archivo, nunca `-A`).
- **Límite de uso:** con varios agentes a la vez se agota el límite de 5 horas. Cuando pasa, los agentes conservan su trabajo y se reanudan con SendMessage.
- **No importar datos reales sin confirmarlo con el usuario.** Un agente importó `Plataforma TI - Datos.xlsx` solo, sin preguntar. Salió bien, pero no debe repetirse.
- El repositorio tiene un gancho «Fact-Forcing Gate» que, antes de editar o de correr comandos que borran, pide decir quién llama al archivo, qué cambia y la instrucción del usuario. Se responde y se reintenta.

## 2. Encargo original: orden de la arquitectura (hecho)

- 23 módulos trasladados a `app/Modulos/*`, más el Núcleo (Seguridad, Configuración, Organización, Navegación y Reportes). Mapa completo en `docs/ORDEN-MAPA.md`.
- Compatibilidad de nombres viejos: `app/Nucleo/Compatibilidad/clases-reubicadas.php`.
- Herramientas en `scripts/orden/`: `mover-modulo.php`, `migrar-modulo.ps1`, `generar-leeme.php`, `generar-mapa.php` y `apoyo/verificar.php`.
- Lo que sobró está en `C:\Users\administrator\Downloads\respaldos-zafora\` (listado en ORDEN-MAPA §5).

## 3. Arreglos y funciones hechas

| Tema | Estado |
|---|---|
| Menú editable (`NAVEGACION`, `/app/navegacion`) | Hecho. El menú tarda unos 2 ms por página. |
| Stock y Lotes de prefactura en el menú | Hecho (migraciones). |
| Indega 100 % PostgreSQL | Hecho. Se retiró la versión React + Firebase. Ver `docs/modulos/indega-pantallas-nativas-especificacion.md`. |
| Indega: cola ordenada por el Cargue T2 y prioridad CRÍTICO/URGENTE | Hecho (`app/Nucleo/Backend/Servicios/CargueT2/OrdenT2Servicio.php`, `ColaT2Servicio`). |
| Cargue T2: lógica, tablas e historial (429 días reales) | Hecho. |
| Cargue T2: pantalla «Control de rutas» como la de Indega (tablero por andén, toque rápido con deshacer, Monitor, editor, SAP ↔ T2, indicadores, historial, opciones) | Hecho (dic-2026). Ver el LEEME de Transporte. Se quitó el truco de 14:00 a 18:01; la pantalla de antes queda en `…/transportessecundarios/control-anterior`. |
| Mi correo (asistente Gmail por usuario) | Arreglado: los scripts daban 404 tras la reorganización. |
| Botón «Sí» blanco en los mensajes emergentes | Arreglado en `proservis.css`. |
| Íconos que no salían en el celular | Arreglado: el CSS compilado tenía `https://localhost:8443` dentro; ahora `ASSET_URL=` va vacío. |
| Responsive en celular y tableta | Regla general en `proservis.css` (§8); medidas 39 pantallas a 375 px. |

## 4. Base de datos: producción real

- **`zafora_nueva`** (`DB_DATABASE` en `.env`) se armó así:
  1. Se partió del respaldo completo de producción `siamoTools-2026-11-27-105530.backup` (27-nov, 5:55 a. m.).
  2. Se le aplicaron todas las migraciones de OpForce.
  3. Se trajeron los datos que solo existían en OpForce: Indega (bodega, 6 familias, la carga y 175 marbetes de prueba), la configuración de Compras, 2 parámetros, el Mi correo de `cgarcia` y el rol `owner` para `cgarcia`.
- Trae, entre otros: 32 416 transportes secundarios, 1 258 entregas de dotación, 5 887 trámites, 16 490 tiempos de servicio, 265 usuarios y 287 terceros.
- Otras bases en el contenedor:
  - `zafora_prod`: la anterior, para volver atrás.
  - `siamo_27nov`: solo el respaldo.
  - `siamo_respaldo_24nov` y `prod24`: viejas.

  Todas tienen datos personales reales; hay que borrarlas cuando ya no sirvan (§11).
- **Volver atrás:** `DB_DATABASE=zafora_prod` y `docker restart app-queue-1 app-scheduler-1`. Hay copias en `respaldos-zafora/` (`zafora_prod-antes-backup27.dump`, `.env.antes-*`).
- **Para cargar un respaldo nuevo de producción, se repite el mismo proceso:**
  1. Restaurarlo en una base aparte.
  2. `migrate` con `DB_DATABASE=<nueva>`.
  3. Pasar los datos que solo existan en OpForce: las tablas de la Plataforma TI (`TIC_*` e `INFRA_*`), `NAVEGACION`, Indega, etc.
  4. Verificar con el usuario 304.
  5. Cambiar `.env`.

## 5. Plataforma TI (antes Google Apps Script) — reconstruida en OpForce

Origen: `C:\Users\administrator\Desktop\plataforma ti\codigo.gs` e `index.html`. La carpeta `plataforma-ti-v2` es una reescritura en React que quedó a medias; no es la fuente. Especificación completa y decisiones (§8 de ese documento): **`docs/modulos/plataforma-ti-especificacion.md`**.

**Decisiones del usuario:**
- Sin Google Drive: todo se guarda en OpForce.
- Externos: usuario liviano con rol `ti-solicitante` y código de acceso por correo.
- Presupuesto: se carga desde .xlsx.
- Mantenimientos: dentro de Infraestructura.
- Facturas: se cargan en OpForce (la lectura desde Gmail queda apagada).

**Fase 1 (hecha, `20fe6bd`):**
- 23 tablas nuevas y 6 ampliadas (`TIC_*`, `INFRA_*`).
- Roles `ti-admin`, `ti-equipo`, `ti-gerencia` y `ti-solicitante`.
- Motor de cálculo puro en `app/Modulos/Tic/Backend/Servicios/Motor/`: SLA en horas laborales, costos, ROI, los 14 indicadores, presupuesto y encuestas.
- Importadores `tic:importar-plataforma` (.xlsx, con `--dry-run` y `--verificar`) y `tic:importar-archivos` (carpeta descargada de Drive).

**Fase 2 (hecha), pantallas con prefijo `/tic/pti` y rutas `tic.pti.*`:**

| Frente | Commit | Pantallas |
|---|---|---|
| A. Mesa de ayuda | `0ca0ae1` | `/tic/pti/casos`, `casos/nuevo`, `mis-solicitudes`, `recurrentes`, `costos`, `acceso` (código para externos, **apagado**: `acceso_codigo=NO`) |
| B. Proyectos | `a2c3db2` | `/tic/pti/proyectos`, `tareas` (tablero), `desarrollo` (capacidad y Gantt), `requerimientos/cargar` |
| C. Inventario | `eaa2146` | `/tecnologia/inventario`, `/tecnologia/inventario/mantenimientos`, `/tecnologia/equipo/{codigo}` (QR); actas FOR-TI-002 en PDF (dompdf) |
| D. Indicadores | `d1f4440` | `/tic/pti/resumen`, `indicadores`, `ejecutivo` (pantalla y PDF) |
| E. Área y administración | `b36f0c6` | `/tic/pti/documentos`, `presupuesto`, `facturas`, `encuesta` (pública en `/encuesta-ti/{token}`), `administracion/*` + menú «Plataforma TI» (14 opciones) |

- **Normalización del área (28-nov-2026, commits `5ded2fc`, `202c4d0`, `1aee2fa`, `96b1505`, `7ee0851`):**
  - El menú del dominio Tecnología está ordenado por proceso: **Panel TI · Mesa de servicios · Proyectos · Infraestructura · Gestión del área · Administración TI** (migración `Tic/…/2026_12_06_a00001_menu_tecnologia_ordenado.php`, con el mismo contenido en `config/areas.php`).
  - Las pantallas viejas se borraron: `SolicitudesControlador`, `MesaControlador`, `ProyectosControlador`, `MesaServiciosServicio`, `Categoria`, `EquiposControlador` y sus vistas. Sus URL redirigen con 301 a las nuevas, con los mismos números (`tic/solicitudes*`, `tic/mesa`, `tic/categorias`, `tic/proyectos*`, `infraestructura/equipos*`).
  - El módulo `PlataformaTi` (iframe) se eliminó: `/tecnologia/plataforma-ti/{vista}` redirige desde Tic. Las variables `PLATAFORMA_TI_*` salieron de `.env.example`; del `.env` se pueden borrar.
  - **Infraestructura:**
    - Hay un solo inventario (`/tecnologia/inventario`), que ahora incluye IP, MAC, IMEI y licencias.
    - Firmar un acta actualiza el responsable (`TERC_ID` + usuario + historial).
    - Los tipos y estados salen de `ReglasInventario`.
    - El código visible es EQ-0001.
  - **Mantenimiento** ya no maneja equipos de TI (migración `2026_12_06_c00001`).
  - Las solicitudes de usuario de Gestión Humana son casos de la mesa, en la línea «Gestión de usuarios» (§12).
  - `TIC_CATEGORIAS` sigue en la base solo como histórico.
  - Pendientes de la limpieza:
    - `CorreoTiServicio` no envía adjuntos, así que las actas de mantenimiento todavía usan `Mail::html` sin registrar el envío.
    - Los avisos de la mesa ya están activos: `AvisosMesaEscucha` se registra en `Tic/Proveedor/TicProveedor.php` (caso nuevo, asignado, resuelto, cerrado, reabierto, cambio de estado, adjuntos y comentarios). Respetan `notificaciones` de `TIC_CONFIGURACION` y quedan en `TIC_NOTIFICACIONES`. Con `MAIL_MAILER=log` (§7) se escriben en el log y no salen.
- **Datos importados y verificados** desde `C:\Users\administrator\Downloads\Plataforma TI - Datos.xlsx` (copia en el contenedor: `/tmp/pti-datos.xlsx`):
  - 92 casos, 10 proyectos, 491 tareas, 433 requerimientos, 32 documentos, 87 registros del histórico de indicadores y 10 perfiles.
  - `--verificar`: 676 comparaciones sin diferencias.
- **Pendiente:**
  1. **Datos que faltan:**
     - inventario: la hoja FOR-TI-004; en el .xlsx principal la pestaña viene vacía;
     - el presupuesto (.xlsx con las pestañas por compañía y FACTURAS);
     - el directorio CORREOS CORPORATIVOS;
     - el .zip de Drive: «Plataforma TI - Adjuntos», «Plataforma TI - Actas de mantenimiento/Firmadas» y «Publicados <compañía>».

     El usuario ofreció revisarlos con Claude in Chrome, pero la extensión no estaba conectada.
  2. **Fase 3, automatismos** (spec §4): alertas de SLA, escalamiento, asignación, resúmenes diario y semanal, recordatorios, cierre automático, foto e informe mensual de indicadores, avisos de mantenimiento y envíos de la encuesta.
     - Todo queda como comandos del scheduler de Laravel.
     - Los eventos ya existen (`app/Modulos/Tic/Backend/Eventos/*`, `…/Proyectos/Eventos/*`, `Infraestructura/…/Plataforma/Eventos/*`).
     - Avisos de la mesa: activos desde el 28-nov-2026 (`Tic/Proveedor/TicProveedor.php`).
  3. **Fase 4:** operar en paralelo con el original, conciliar y quitar `PLATAFORMA_TI_URL` y `PLATAFORMA_TI_SECRETO` del `.env`.
  4. **Revisión visual del usuario** con datos reales. Nadie la ha hecho: el navegador integrado no acepta el certificado autofirmado.
  5. **Confirmar la plantilla oficial del acta FOR-TI-002** (textos fijos, código y versión).

## 6. Indega

- Todo nativo sobre PostgreSQL: panel, piso del armador, supervisor y patinador, Operación en vivo 3D, Analítica, Indicadores, Desempeño, Historial y Reportes.
- El usuario registra el personal a mano en Indega › Usuarios. Eso crea el tercero y el usuario de OpForce con usuario = cédula y rol `indega-piso`, y ese usuario entra por `/indega/piso`. **El armador PRUEBA se perdió al pasar a la base real: hay que registrarlo de nuevo.**
- Sin servicio: las notificaciones push al celular, que iban por Firebase, y los botones «Reconocer» y «Registrar picking», que no tienen tabla.
- Falta la revisión visual de Operación en vivo.

## 7. Correo

- `MAIL_MAILER=log`: **ningún correo sale**; todos quedan escritos en `storage/logs/laravel.log`.
- Para enviar de verdad:
  - `MAIL_MAILER=smtp` y `MAIL_ENCRYPTION=tls`;
  - `MAIL_PASSWORD` = contraseña de aplicación de Google para `notificaciones@proservis.com.co`. La pone el usuario, no el asistente.
  - Reiniciar la cola.
- **Mi correo** (`/mi-correo`):
  - Cada persona conecta su Gmail por OAuth y Gemini hace el chat y los borradores.
  - Solo acepta cuentas `@proservis.com.co`.
  - La URI de regreso en `.env` es `https://192-168-1-43.sslip.io:8443/mi-correo/google/callback`, y **el usuario debe registrarla en Google Cloud** (APIs y servicios → Credenciales → ID de cliente OAuth → URIs de redireccionamiento). Para que funcione hay que entrar por esa dirección.

## 8. Celular, red local y responsive

- **Firewall de Windows** (hecho por el usuario):
  - Regla «OpForce 8443».
  - Desactivó las reglas de bloqueo de Docker en el perfil Dominio («Docker Desktop Backend» y «com.docker.backend.exe»).
  - Al terminar las pruebas hay que volver a activarlas.
- `.env`:
  - `ASSET_URL=` vacío, para que los recursos se pidan al host con el que se entra.
  - `APP_URL=https://192-168-1-43.sslip.io:8443`.
  - Copias en `respaldos-zafora/.env.antes-celular` y `.env.antes-sslip`.
- Se parchó en el contenedor y en el host el CSS compilado `public/build/assets/app-DsY8BZ4W.css`, que traía `https://localhost:8443/build/` → `/build/`. Al reconstruir la imagen ya sale bien, porque `ASSET_URL` va vacío.
- La regla responsive está al final de `resources/css/plataforma/proservis.css` (≤ 1100 px): `min-width:0` en grid y flex, campos al 100 %, tablas con desplazamiento horizontal propio y botones que pasan a la siguiente línea. Todo con `:where()`, así que cualquier regla propia de una pantalla gana.
- El tiempo real (Reverb) apunta a `localhost:8080`, que no está publicado: no funciona en ningún equipo. Las pantallas se refrescan por consulta periódica.

## 9. Paso a AWS (servidor privado) — por decidir

Ya se analizó y está pendiente de decisiones del usuario: dominio, abierto o con VPN, RDS o Postgres en contenedor, y cómo se llega a SAP.

**Entrega al equipo de AWS (OpForce sobre la base viva `siamo`): [04-operacion/entrega-aws.md](04-operacion/entrega-aws.md).**
Las migraciones no traen los datos que solo existen en `zafora_nueva` (Plataforma TI, usuarios `PTI-…`, menú editado,
Mi correo, Indega, Compras, parámetros, `owner` de `cgarcia`). Se llevan con dos comandos del Núcleo:
`opforce:exportar-datos-propios <zip>` (en la base del equipo) y `opforce:importar-datos-propios <zip> [--dry-run]
[--sin-indega] [--conservar-menu]` (en el destino, después de migrar; idempotente, una transacción). Qué tablas y
con qué clave natural: `app/Nucleo/Backend/Servicios/DatosPropios/CatalogoDatosPropios.php`. Ensayo completo con la
imagen de producción hecho el 11-dic-2026; paquete en `respaldos-zafora/opforce-datos-propios-2026-12-11.zip` (no va a git).

**Antes de salir a producción:**
- `APP_DEBUG=false` (hoy está en `true`) y `APP_ENV=production`.
- Revisar la prueba CSRF que falló en `php artisan seguridad:revisar`: un POST sin token dio 302 en vez de 419.
- Proteger `app/logs` (el visor de logs) y `app/createFromAjax/{model}`, que hoy no piden sesión.
- **Borrar del `.env` las variables `INDEGA_FIREBASE_*`**, que traen una llave privada de cuenta de servicio, y revocar esa llave en Firebase.
- Rotar todas las claves: DB, Google, Gemini, Reverb y correo. **`APP_KEY` no se rota**, porque con ella están cifrados los tokens de Mi correo.
- Certificado real y dominio propio, que también hay que registrar en Google OAuth.
- Configurar Reverb (wss) detrás del dominio.
- Respaldos automáticos y una prueba de restauración.
- Solo los puertos 443/80 abiertos; la base nunca expuesta.

## 10. Pendientes generales

1. ~~**Pantalla Cargue T2 en Transporte.**~~ **Hecho (dic-2026).** `CargueT2Controlador` + `Frontend/Vistas/cargue-t2/pantalla.blade.php` + `Frontend/Scripts/cargue-t2.js` + `Frontend/Estilos/cargue-t2.css`, en la misma URL y nombre de ruta (`gestion-operativa.transportessecundarios.control`); lo nuevo va en `…/transportessecundarios/t2/*`. Truco de 14:00–18:01 quitado; vista vieja en `control-anterior`. Pruebas: `app/Modulos/Transporte/Pruebas/CargueT2PantallaTest.php` (escribe: base de ensayo). Detalle en el LEEME de Transporte.
   - Queda para el usuario: limpiar los códigos que no parecen rutas. La pantalla los avisa (tablero, editor y Opciones) con botones «Quitar» y «Cambiar a…»; no se borran solos. La base de hoy está limpia; los avisos salen sobre todo en días viejos (p. ej. 30-nov trae una columna «CÓDIGO» con números).
2. Plataforma TI: fases 3 y 4 y los datos que faltan (§5).
3. Correo real (§7) y URI de Mi correo en Google Cloud.
4. Respaldos de producción: el primero (24-nov) no traía la dotación; el del 27-nov sí. La dotación ya está en `zafora_nueva`.
5. Núcleo sin trasladar: `app/Models`, `app/Integraciones`, layout y componentes, `Tercero`. Además, las dependencias entre módulos marcadas ⚠️ en cada LEEME.
6. Reconstruir la imagen Docker (`docker compose build` y `up -d`) para que `public/` quede completo.
7. Push o PR de la rama solo cuando el usuario lo pida.

## 11. Limpieza de datos personales (cuando termine la migración)

Este equipo tiene datos reales de personas (Ley 1581):
- Las bases `siamo_27nov`, `siamo_respaldo_24nov`, `prod24` y `zafora_prod`, cuando ya no se necesite volver atrás.
- Los respaldos en `Downloads` (`siamoTools-2026-11-27-105530.backup`, `BACKUP 24 NOV`, `Plataforma TI - Datos.xlsx`).
- `/tmp/siamo27.backup` en `app-db-1` y `/tmp/pti-datos.xlsx` en `app-web-1`.

---

## 12. Gestión Humana: integración del desarrollo `Gestion-Humana-TI`

**Estado (28-nov-2026):**
- El desarrollo es `C:\Users\administrator\Documents\GitHub\Gestion-Humana-TI` (React + Firebase + Apps Script). Especificación y decisiones del usuario: [modulos/gestion-humana-especificacion.md](modulos/gestion-humana-especificacion.md).
- **Hecho, parte A: solicitudes de usuario a TI.** Módulo nuevo `app/Modulos/GestionHumana` (lee su [LEEME](../app/Modulos/GestionHumana/LEEME.md)):
  - GH pide a TI crear el usuario de quien ingresa (reemplazo o cargo nuevo) o inactivar a quien se retira (`/gestion-humana/solicitudes-ti`, `…/ingreso`, `…/retiro`).
  - **Desde `202c4d0` no tienen tablas propias:** cada solicitud es un caso de la mesa de TI (`TIC_SOLICITUDES`) en la línea «Gestión de usuarios», con `TERC_ID` y los datos del formulario en `TISO_DATOS`.
    - TI la atiende en «Casos de soporte»: completa con el correo creado y la plantilla de credenciales (decisión D4), o rechaza.
    - El efecto en la persona (activar o inactivar el tercero, el correo y `TIC_DIRECTORIO.TERC_ID`) lo aplica `CasosUsuarioEscucha` cuando el caso se resuelve.
    - Estos casos no entran en los 14 indicadores ni en el SLA.
    - La GH-0001 de prueba pasó a ser un caso.
  - Permiso `gh-solicitudes-ti-crear` (gesthum, gesthum-admin, admin); área de menú «Solicitudes a TI».
  - 10 pruebas (`Pruebas/SolicitudesTiFlujoTest.php`).
  - Pendiente: GH ya no puede anular una solicitud (lo hace TI rechazándola). Si TI cambia la prioridad, la fecha límite vuelve al SLA normal.
- **Pendiente a futuro (el usuario lo pidió así):** usuarios activos y cupos (B), presupuesto de personal (C), consulta de equipos (D), importar los datos de Firebase y crear las 4 empresas que faltan en `EMPLEADORES` (necesitan NIT: D1).

**Lo que ya existía y no se debe duplicar:**

- **Módulo `Personal`** (`app/Modulos/Personal`, 34 pantallas): empleados, cargos, grupos, turnos, periodos y periodos de nómina, documentos del personal, tarifas de terceros y asistencias.
  - Tablas: `TERCEROS` (la persona; ojo, `Tercero` todavía está en `app/Modulos/Personal/Backend/Modelos`), `CARGOS`, `GRUPOS`, `TURNOS`, `PERIODOS`, `PERIODOSNOMINAS`, `DOCUMENTOS`, `ASISTENCIASEMPLEADOS`, `TARIFASTERCEROS*`, `EMPLEADORES` (hoy solo Siamo = 1 y Anfibia = 3), `USUARIOS_EMPLEADORES`.
  - Lee su `LEEME.md`.
- **Usuarios:** al crear un tercero, `TerceroObserver` crea su usuario de OpForce (usuario = cédula). Así lo hace Indega en `app/Modulos/Indega/Backend/Servicios/Operacion/PersonalPisoServicio.php`: buscar el tercero por cédula y reutilizarlo; si no existe, crearlo; agregar el rol; nunca duplicar.
- **Roles que ya existen en producción:** `gesthum`, `gesthum-admin`, `seleccion`, `sst`, `empleado` (107 usuarios), `admin` y `owner`.
- **Menú:** ya existe el área «Gestión Humana» en `config/areas.php` (proceso Personas, color rosa `#B0687E`) y en `NAVEGACION`. Las opciones nuevas van ahí, con una migración como la del §1.
- **Hay un repositorio en `C:\Users\administrator\Documents\GitHub\Gestion-Humana-TI`** (React + Vite). Su README trae un conflicto de merge sin resolver. Hay que confirmar con el usuario si ese es el desarrollo que va a pasar.

**Cómo hacerlo** (el mismo método que dio resultado con Indega y la Plataforma TI):
1. Leer el desarrollo del usuario y escribir `docs/modulos/gestion-humana-especificacion.md`, que cubra:
   - pantallas, reglas exactas, modelo de datos y su mapeo a tablas de OpForce: qué se reutiliza de `Personal` y `TERCEROS` y qué es nuevo;
   - roles, procesos automáticos e integraciones externas (eliminar las que no hagan falta: el usuario prefiere todo dentro de OpForce y sin Google ni Firebase);
   - fases y dudas para el usuario.
2. Preguntarle al usuario las dudas que bloquean.
3. Fase 1: migraciones, modelos, permisos y roles, servicios de cálculo puros con PHPUnit, e importador con `--dry-run` y `--verificar` si hay datos que traer. Probar en una base de ensayo y aplicar a `zafora_nueva` solo cuando esté limpio.
4. Fase 2: pantallas por frentes que no compartan archivos. Un solo frente toca el menú. Diseño de OpForce y responsive.
5. Verificar con el usuario 304 y dejar un commit por frente. Actualizar los LEEME y este TRASPASO.
