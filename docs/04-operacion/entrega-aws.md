# Entrega a AWS: OpForce sobre la base de producción actual

> Para el equipo que sube **OpForce** (nombre oficial del sistema) apuntando a la base **viva** de
> producción (`DB_DATABASE=siamo`, esquema `siamotools`). Ensayado de punta a punta el 11-dic-2026 sobre una
> copia del respaldo de producción del 27-nov (ver «Tiempos medidos»).
> La infraestructura (ECR, EC2, S3, Bitbucket) está en [aws.md](aws.md); este documento es el **orden de la primera subida**.

## 1. Qué reciben

| Pieza | Dónde | Notas |
|---|---|---|
| Código | Rama `aws` (el commit que indique el equipo de desarrollo) | Sin push automático: lo publica quien administra Bitbucket. |
| Imagen | La construye `bitbucket-pipelines.yml` al hacer push a `aws` (`docker/Dockerfile.aws`) y la sube a ECR | La imagen no trae `.env` ni datos. |
| Plantilla de variables | `deploy/aws/env.ejemplo` → `/opt/opforce/.env` en el servidor | Las rutas del servidor (`/opt/opforce`) y el nombre de la imagen siguen igual por ahora. |
| **Paquete de datos propios** | `opforce-datos-propios-<fecha>.zip`, generado por desarrollo (sección 3) | **Datos personales y tokens cifrados**: se entrega por un medio privado (no git, no correo, no chat) y se borra del servidor al terminar. |
| `APP_KEY` | La entrega en privado quien administra el `.env` del equipo de desarrollo | Ver sección 2. |

### Por qué hace falta el paquete

`desplegar.sh` corre `php artisan migrate --force`: las migraciones crean las tablas nuevas, permisos, roles y
el menú, **pero no traen los datos que solo existen en OpForce** (se cargaron o se trabajaron en la base del
equipo, `zafora_nueva`). Inventario hecho comparando esa base contra el respaldo de producción y contra lo que
dejan las migraciones solas:

| Dato propio | Tabla(s) | Filas | Cómo entra |
|---|---|---|---|
| Plataforma TI: casos, notas y adjunto | `TIC_SOLICITUDES`, `TIC_SOLICITUDES_NOTAS`, `TIC_ADJUNTOS` | 99 · 18 · 1 | crea/actualiza; conserva el número del caso |
| Proyectos, tareas, notas, requerimientos | `TIC_PROYECTOS`, `TIC_PROYECTOS_TAREAS`, `TIC_PROYECTOS_NOTAS`, `TIC_REQUERIMIENTOS` | 10 · 491 · 1 · 433 | crea/actualiza |
| Documentos del área, histórico de indicadores | `TIC_DOCUMENTOS`, `TIC_KPI_HISTORIAL` | 32 · 9 | crea/actualiza |
| Perfiles del equipo TI, configuración, catálogos, categorías, proveedores | `TIC_PERFILES`, `TIC_CONFIGURACION`, `TIC_CATALOGOS`, `TIC_CATEGORIAS`, `TIC_PROVEEDORES` | 10 · 105 · 34 · 6 · 4 | crea/actualiza |
| Registro de avisos enviados y control de repetición | `TIC_NOTIFICACIONES`, `TIC_AVISOS` | 342 · 253 | crea/actualiza (evita reenviar avisos ya dados) |
| Manuales y guías (con sus PDF, 17 archivos, ~26 MB) | `TIC_ARTICULOS` + `storage/app/tic/conocimiento/` | 17 | crea/actualiza; los PDF van al disco de archivos (`ARCHIVOS_DISCO`) |
| Infraestructura TI, encuestas, facturas, presupuesto, directorio, cobertura | `INFRA_*`, `TIC_ENCUESTAS*`, `TIC_FACTURAS`, `TIC_PRESUPUESTO_*`, `TIC_DIRECTORIO`, `TIC_COBERTURA` | 0 hoy | quedan listas: si el paquete trae filas, entran igual |
| Usuarios livianos de la Plataforma TI (cédula `PTI-…`) | `users` | 8 | solo se crean; nunca se modifica un usuario de producción |
| Roles de la Plataforma TI (`ti-*`) y `owner` de `cgarcia` | `model_has_roles` | 18 | solo se agregan |
| Permiso `app-dashboard` | `permissions` | 1 | solo se crea |
| Parámetros `HORAS_LABORALES_DIARIAS_MAX`, `TIPOS_ANOTACIONES` | `PARAMETROSGENERALES` | 2 | solo se crean; los de producción no se tocan |
| Menú editado (orden, colores, Inventario bajo Compras, Cargas masivas activas…) | `NAVEGACION` | 231 | **se reemplaza** (ver abajo) |
| Mi correo (asistente Gmail) | `CORREO_ASISTENTES` | 2 | solo se crea; tokens cifrados con `APP_KEY` |
| Ventana de solicitudes de Compras | `CMP_CONFIGURACION` | 2 | crea/actualiza |
| Indega: bodega, 6 familias, 1 carga, 1 jornada | `IDG_BODEGAS`, `IDG_FAMILIAS`, `IDG_CARGAS`, `IDG_JORNADAS` | 1 · 6 · 1 · 1 | crea/actualiza (`--sin-indega` lo omite) |
| Indega: 175 marbetes y 1 065 productos | `IDG_MARBETES`, `IDG_MARBETES_PRODUCTOS` | 175 · 1 065 | **son una carga SAP de prueba**; se llevan para que Indega no arranque vacío. Si no se quieren, importar con `--sin-indega` |

**Lo que NO se lleva (es prueba o ya lo hacen las migraciones):** solicitudes, órdenes, cuadros, notas y centros
de Compras de prueba (`CMP_*`), 107 rutas de transporte secundario cargadas en prueba el 30-nov, el celular de
prueba de Control fluvial, los cambios de roles del usuario `pruebas`, tipos y planes de mantenimiento de TI
(la migración `retirar_ti_de_mantenimiento` ya los quitó), `audits`, `pulse_*`, `failed_jobs`, `password_resets`.
El armador de prueba de Indega no existe en la base (hay que registrar el personal real en Indega › Usuarios).

**Menú (`NAVEGACION`).** Es una tabla de OpForce (no existe en OpForce): la crea la migración a partir de
`config/areas.php`. El paquete trae el menú tal como lo dejó el usuario en el editor (`/app/navegacion`), así que
el importador lo deja **idéntico al del paquete** (mismos ids). No hay datos de producción que se pierdan. Si en
algún momento ya se editó el menú en AWS y se quiere conservar: `--conservar-menu`.

**Nombre del producto.** Al importar, los valores del sistema que todavía tengan el nombre anterior del producto (línea de soporte
de los casos y su catálogo, configuración de TI, líneas de los perfiles y textos del menú) quedan como «OpForce»,
igual que la migración `2026_12_11_000001_renombrar_producto_opforce_en_datos`. Lo que escribieron las personas
(títulos de casos, manuales) no se toca.

## 2. `APP_KEY`: la misma, nunca una nueva

Los tokens de Mi correo (`CORREO_ASISTENTES`) están cifrados con la `APP_KEY` del `.env` del equipo de desarrollo.
- En `/opt/opforce/.env` va **esa misma** `APP_KEY` (la entrega en privado quien administra ese `.env`; no se escribe
  en ningún documento, ticket ni chat).
- Si se usa otra, todo funciona igual salvo Mi correo: cada persona tendrá que volver a conectar su Gmail. El
  importador lo avisa («APP_KEY del destino distinta a la del origen…») porque el paquete guarda una huella corta
  de la llave (no la llave).
- Cambiar la `APP_KEY` cierra las sesiones abiertas de OpForce: es normal, la gente vuelve a entrar.
- **No ejecutar `php artisan key:generate`** en el servidor.

## 3. Generar el paquete (equipo de desarrollo, justo antes de la subida)

Con la base del equipo encendida (`zafora_nueva` hoy):

```powershell
docker exec app-web-1 php artisan opforce:exportar-datos-propios /tmp/opforce-datos-propios-2026-12-11.zip
docker cp app-web-1:/tmp/opforce-datos-propios-2026-12-11.zip C:\Users\administrator\Downloads\respaldos-zafora\
docker exec -u root app-web-1 rm /tmp/opforce-datos-propios-2026-12-11.zip
```

- Solo lee la base. Tarda unos 15 s y pesa unos 27 MB (casi todo son los PDF de los manuales).
- `--owner=<usuario>` (se puede repetir) elige a quién se le lleva el rol `owner`; por defecto `cgarcia`.
- Si alguien sigue trabajando en la Plataforma TI de la base del equipo, generar el paquete **el mismo día** de la
  subida: lo que se haga después no viaja (o se vuelve a exportar e importar; el importador no duplica).
- Ya hay uno generado el 11-dic en `C:\Users\administrator\Downloads\respaldos-zafora\opforce-datos-propios-2026-12-11.zip`.

## 4. Orden exacto de la subida

**Ventana sugerida:** fuera del horario de operación (unos 30 minutos con holgura). Durante el paso 4 OpForce y
OpForce no deben estar recibiendo cambios.

1. **Respaldar la base de producción** (obligatorio, y probar que el archivo existe y no pesa 0):
   ```bash
   pg_dump -h <DB_HOST> -U <usuario> -Fc -n siamotools siamo -f siamo-antes-opforce-$(date +%F-%H%M).dump
   ```
   Si es RDS, además una *snapshot* manual desde la consola. Guardar el `.dump` fuera del servidor de la app.
2. **Preparar el servidor** según [aws.md](aws.md) §1–§3 (una sola vez): `/opt/opforce/.env` desde
   `deploy/aws/env.ejemplo` con `APP_KEY` de la sección 2, `DB_*` de producción, `APP_URL` del dominio,
   `ARCHIVOS_DISCO`, correo; `servidor.conf`; `chmod 600 .env servidor.conf`.
3. **Subir el paquete** al servidor por un canal privado (scp/SSM) a `/opt/opforce/datos/storage/opforce-datos-propios-<fecha>.zip`
   (esa carpeta es el volumen `storage` del contenedor: dentro se ve como `/var/www/html/storage/…`).
4. **Desplegar = migrar + encender:** `cd /opt/opforce && ./desplegar.sh <commit>` (o el botón *Run* del pipeline).
   Corre `php artisan migrate --force` y enciende `web`, `queue` y `scheduler`.
   Si una migración falla, `desplegar.sh` se detiene **antes** de encender: no seguir; restaurar el respaldo del
   paso 1 solo si quedó algo a medias (las migraciones de PostgreSQL corren cada una en su transacción) y avisar
   a desarrollo con el log.
5. **Importar los datos propios, primero en simulación:**
   ```bash
   cd /opt/opforce
   docker compose exec web php artisan opforce:importar-datos-propios storage/opforce-datos-propios-<fecha>.zip --dry-run
   ```
   Revisar la tabla: «Creadas» debe parecerse a la tabla de la sección 1 y no debe salir «No se importó nada».
   Los avisos esperados están en la sección 6.
6. **Importar de verdad** (mismo comando sin `--dry-run`). Opciones: `--sin-indega` (no lleva Indega),
   `--conservar-menu` (no reemplaza el menú). Todo va en una transacción: si falla, no queda nada a medias.
7. **Borrar el paquete del servidor:** `rm /opt/opforce/datos/storage/opforce-datos-propios-*.zip`.
8. **Verificar** (sección 5).

Repetir el paso 6 es seguro: la segunda vez no crea nada (solo actualiza lo que haya cambiado en el paquete).

## 5. Cómo verificar que quedó bien

```bash
cd /opt/opforce
docker compose ps                                  # web «healthy»; queue y scheduler «running»
docker compose logs --tail=50 web
docker compose exec web php artisan migrate:status | grep -c Pending      # 0
docker compose exec web php artisan opforce:importar-datos-propios storage/<paquete>.zip --dry-run   # (si aún está) todo «Iguales»
docker compose exec web php artisan seguridad:revisar
```

Conteos en la base (deben coincidir con la tabla de la sección 1):

```sql
set search_path = siamotools;
select (select count(*) from "TIC_SOLICITUDES") casos, (select count(*) from "TIC_PROYECTOS") proyectos,
       (select count(*) from "TIC_PROYECTOS_TAREAS") tareas, (select count(*) from "TIC_REQUERIMIENTOS") reqs,
       (select count(*) from "TIC_DOCUMENTOS") docs, (select count(*) from "TIC_ARTICULOS") manuales,
       (select count(*) from "IDG_MARBETES") marbetes, (select count(*) from "NAVEGACION") menu;
```

En el navegador, con un usuario administrador: inicio de sesión; el menú con sus seis grupos de Tecnología;
`/tic/pti/casos` (99 casos), `/tic/pti/proyectos`, `/tic/pti/resumen`, Manuales y guías (abrir un PDF);
`/indega` (si se llevó); una pantalla de cada área antigua (Transporte, Dotación, Agrícola, Trámites).
En el ensayo, el recorrido automático de las 481 rutas GET (`scripts/orden/apoyo/verificar.php`, usuario `cgarcia`)
**dentro de la imagen de producción** (`APP_DEBUG=false`) dejó solo los 3 fallos que ya traía OpForce
(`cnfg-dotacion/tallasdotaciones/getByProductBodega`, `gestion-negocio/ordenesplaneaciones/trash`,
`gestion-negocio/ordenesrecursos/trash`). Otros dos (`prefacturacion/lotes/getData` y
`workflows/tramitesdatos/getData`) solo aparecían con `APP_DEBUG=false` —en desarrollo las tablas devolvían el
error con 200— y se corrigieron en el mismo commit que esta guía. `mi-correo/api/correos` responde bien cuando el
contenedor tiene `GOOGLE_CLIENT_ID/SECRET` y la misma `APP_KEY` (los tokens importados se leen y Gmail contesta).

## 6. Avisos esperados al importar

- `users: «auxiliar.ti@proservis.com.co»: email … ya lo tiene otro registro del destino; se crea con «auxiliar.ti+opforce@proservis.com.co»`.
  En producción el correo `auxiliar.ti@proservis.com.co` lo tiene el usuario `cgarcia` (en la base del equipo ya se
  le cambió a `analista.desarrollo2@proservis.com.co`). El usuario liviano de Yeferson Herrera se crea con
  `+opforce` (Gmail lo entrega al mismo buzón). **Arreglo a mano después:** en Seguridad › Usuarios, poner a
  `cgarcia` su correo real y luego a Yeferson `auxiliar.ti@proservis.com.co`.
- Con una imagen anterior a la migración de cambio de nombre, `TIC_CATALOGOS` muestra 1 fila creada
  («Soporte aplicativo OpForce») y queda también la de «OpForce». Con la imagen actual no aparece.
- Si la `APP_KEY` no es la misma: el aviso de la sección 2.
- `IDG_BODEGAS_USUARIOS: no existe en esta base` puede salir al **exportar** desde una base del equipo que aún no
  corrió esa migración; no afecta.

## 7. Tiempos medidos en el ensayo

Ensayo del 11-dic-2026 en el equipo de desarrollo (PostgreSQL 17 en Docker), con la **imagen de producción**
(`opforce-aws:prueba`) y una copia del respaldo de producción del 27-nov:

| Paso | Tiempo |
|---|---|
| Restaurar la copia (solo para el ensayo) | ~35 s |
| `migrate --force` (46 migraciones; la más lenta: `create_cargue_t2_tables`, ~21 s) | 40 s a 80 s |
| Importar `--dry-run` | 27 s (65 s con la máquina ocupada) |
| Importar (real, incluye escribir los 17 PDF) | 27 s (72 s con la máquina ocupada) |
| Importar otra vez (no crea ni cambia nada) | 8 s a 21 s |
| Arranque del contenedor web hasta «healthy» (y `/login` 200) | 19 s |

En AWS la base está en otra máquina: contar con algo más. Total con verificación: menos de 30 minutos.

## 8. Cómo volver atrás

- **Antes de importar o si falla la importación:** no hace falta nada (la importación es una transacción).
- **Volver a OpForce:** apagar OpForce (`docker compose down` en `/opt/opforce`), restaurar el respaldo del paso 1
  y volver a encender la aplicación anterior:
  ```bash
  pg_restore -h <DB_HOST> -U <usuario> -d siamo --clean --if-exists -n siamotools siamo-antes-opforce-<fecha>.dump
  ```
  (las migraciones no se revierten solas; restaurar es lo seguro). Todo lo que se haya registrado en OpForce
  después de la subida se pierde con la restauración: decidirlo pronto.
- **Volver a una versión anterior de OpForce** (sin tocar la base): `./desplegar.sh <commit anterior>`.

## 9. Pendientes de seguridad que no dependen del código

Los hace quien administra cada servicio; ninguno se resuelve con un commit.

1. **Dominio y certificado real** (ALB + ACM, [aws.md](aws.md) §7) y `APP_URL` con ese dominio.
2. **Google OAuth (Mi correo):** registrar `https://<dominio>/mi-correo/google/callback` en Google Cloud
   (APIs y servicios → Credenciales → ID de cliente OAuth → URIs de redireccionamiento).
3. **Correo saliente:** `MAIL_MAILER=smtp` y la contraseña de aplicación de Google de la cuenta de notificaciones
   (la pone su administrador). Hoy en desarrollo ningún correo sale (`MAIL_MAILER=log`).
4. **Credenciales nuevas** para producción: ID de cliente y secreto de Google y llave de Gemini (no reutilizar
   las de desarrollo), base de datos y Reverb si se activa.
5. **Revocar llaves viejas:** la cuenta de servicio de Firebase de Indega (`INDEGA_FIREBASE_*`, ya no se usa) y las
   credenciales de Google/Gemini del equipo de desarrollo una vez estén las nuevas.
6. `APP_DEBUG=false`, solo 443/80 abiertos, la base sin exposición pública, respaldos automáticos con una prueba
   de restauración ([aws.md](aws.md) §6).
7. Borrar los paquetes y respaldos con datos personales cuando ya no sirvan (Ley 1581): el `.zip` de datos propios
   del servidor (paso 7) y del equipo (`respaldos-zafora`).

## 10. Pendientes que esperan el dominio de AWS

Quedan para cuando OpForce esté en AWS con su dominio y certificado válido. La parte web ya está lista.

1. **App Android del armador (voz con la pantalla apagada).** Se empaqueta la app de piso con Capacitor, igual que
   «Siamo Armador» de Indega, apuntando a `https://<dominio>/indega/piso` y **sin Firebase**. `piso-voz.js` ya
   detecta el plugin nativo `SiamoVoz` y usa el mismo contrato que la app Indega
   ([indega-dia-completo.md](../modulos/indega-dia-completo.md), «Qué haría falta para tenerlo como en Indega»).
   Se necesita el dominio porque el WebView no acepta el certificado propio de `sslip.io` del equipo local.
   Del APK 1.0.10 de Indega solo se tiene el instalable, no el código fuente: el proyecto Android se arma de nuevo.
2. **Avisos push (Web Push) para el armador:** claves VAPID propias en `.env`, tabla de suscripciones por armador,
   un service worker solo para `/indega/piso` y la librería `minishlink/web-push`. Necesita certificado válido.
3. **Correo repetido:** `cgarcia` y Yeferson comparten `auxiliar.ti@…`; el importador crea `auxiliar.ti+opforce@…`
   y avisa. Dejar a cada uno con su correo real después de importar.
4. **Marbetes de prueba de Indega:** decidir si se suben (175 marbetes) o se importa con `--sin-indega`.
5. **Paquetes del día de la subida:** volver a generar el bundle de la rama `aws` y el `.zip` de datos propios
   (§3); los de `entrega-opforce` quedan viejos con cada commit.
6. **Rama en Bitbucket:** subir la rama `aws` cuando el administrador de `dihekesoft` dé permiso de escritura.
