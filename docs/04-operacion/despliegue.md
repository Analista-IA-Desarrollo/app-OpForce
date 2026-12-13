# Despliegue de EcoGestion

## Requisitos

| Componente | Versión |
|---|---|
| PHP | 8.2 o superior, con `pdo_pgsql`, `zip`, `gd`, `mbstring`, `xml`, `bcmath`, `intl` y `openssl` |
| PostgreSQL | 14 o superior. Esquema `siamotools` |
| Composer | 2.x |
| Node.js | 20 o superior (solo para compilar con Vite) |
| Docker (opcional) | `docker compose`: servicios `web`, `queue`, `scheduler` y `db` |

## Instalación nueva

```bash
composer install --no-dev --optimize-autoloader
cp .env.example .env            # y completar las variables (ver abajo)
php artisan key:generate
php artisan migrate --force
php artisan storage:link
npm install && npm run build    # compila el front (public/build)
php artisan optimize            # config, rutas y vistas en caché
```

Con Docker, `scripts/windows/iniciar.bat` hace todo esto. El `Dockerfile` ya ejecuta `npm run build`.

## Actualizar a la versión reorganizada (octubre de 2026)

Esta versión **ordenó el código** (ver [estructura del proyecto](../ARQUITECTURA.md)): `app/Nucleo`, todos los módulos en proceso/módulo (`Compras/Abastecimiento`, `Plataforma/Navegacion`), vistas del cascarón en `resources/views/nucleo`, archivos propios en `public/assets/ecogestion` y funciones globales repartidas por tema. **No cambian URL, permisos ni tablas.**

Como cambió la lista de archivos de funciones globales (`composer.json`) y hay archivos nuevos en `public/`, hay que **reconstruir la imagen**:

```bash
docker compose up -d --build
docker compose exec web composer dump-autoload -o
docker compose exec web php artisan optimize:clear
docker compose exec web php artisan route:list | tail -1     # ~900 rutas, sin errores
```

Sin Docker: `composer dump-autoload -o && php artisan optimize:clear`.

Los nombres viejos de las clases siguen funcionando (`app/Nucleo/Compatibilidad/clases-reubicadas.php`), así que los trabajos en cola pendientes y la auditoría no se rompen.

## Actualizar una instalación existente (reorganización por módulos)

Esta versión **reorganizó el código por módulos**: las clases cambiaron de carpeta y de nombre interno. Los nombres antiguos siguen funcionando gracias a `app/Nucleo/Compatibilidad/clases-reubicadas.php`. Siga este orden:

1. **Vaciar la cola antes de actualizar.** Los trabajos pendientes guardan el nombre de la clase. Espere a que `jobs` quede vacía o detenga los envíos y deje terminar al worker:
   ```bash
   php artisan queue:work --stop-when-empty
   ```
   Luego detenga el worker y el scheduler (`docker compose stop queue scheduler`).
2. Haga un respaldo de la base de datos (`pg_dump -n siamotools …`).
3. Copie el código nuevo. Borre los archivos que ya no existen: las carpetas antiguas `app/Http/Controllers/*` (salvo `Auth/` y `Controller.php`) y las vistas movidas a `resources/views/modulos/`.
4. Ejecute:
   ```bash
   composer dump-autoload -o
   php artisan migrate --force          # tablas de TIC, Infraestructura, SAP, índices de relación
   npm install && npm run build
   php artisan optimize:clear && php artisan optimize
   ```
   La migración `tecnologia/2026_10_28_400001_fusion_version_paralela` revisa si existen datos de la versión paralela de TIC, Infraestructura y SAP (tablas `TIC_TICKETS`, `TIC_ACCESOS`, `TIC_MANUALES`, `INF_EQUIPOS`, `INF_ACTAS`, `SAP_ENVIOS`). Si los hay, los copia a la estructura de EcoGestion; la tabla `TIC_PROYECTOS` anterior queda como `TIC_PROYECTOS_V1`. Las tablas originales no se borran.
5. Arranque de nuevo el worker y el scheduler (`docker compose up -d`).
6. Verifique:
   * `php artisan route:list` carga sin errores;
   * se puede entrar al inicio;
   * `php artisan eco:bd-diagnostico` funciona.

### Reversa

Restaure el respaldo del código y de la base de datos. Las migraciones nuevas solo **agregan** tablas, columnas, índices y llaves, así que también se pueden revertir con `php artisan migrate:rollback --step=N`.

## Variables de entorno

Solo se listan las nuevas o las que cambiaron en esta versión. Las demás siguen como estaban en el `.env`.

### Plataforma

| Variable | Para qué |
|---|---|
| `APP_NEW_UI` | `true` (por defecto) para la interfaz EcoGestion |
| `ECO_BRAND`, `ECO_COMPANY` | Nombre de la marca y de la empresa (opcional) |

### Compras · SAP

Ver [integraciones/sap.md](../integraciones/sap.md): `SAP_DRIVER`, `SAP_SL_URL`, `SAP_SL_COMPANY_DB`, `SAP_SL_USUARIO`, `SAP_SL_CLAVE`, `SAP_SL_EMPRESAS`, `SAP_COLA`, etc. Sin configurarlas, el envío funciona en **modo simulado**.

### Indega

Ver [modulos/indega-nativo.md](../modulos/indega-nativo.md). Corre sobre PostgreSQL (tablas `IDG_*`) y no necesita variables propias; el portal de clientes usa `INDEGA_COMPANY_ID` (`config/clientes.php`).

## Procesos en segundo plano

| Proceso | Comando | Qué hace |
|---|---|---|
| Cola | `php artisan queue:work --tries=3 --timeout=300` | Correos de compras e inventario, reportes y envíos a SAP (con `SAP_COLA=true`) |
| Programador | `php artisan schedule:work` (o cron con `schedule:run`) | Tareas programadas en `app/Console/Kernel.php` |

Tareas que se pueden programar:

* `php artisan compras:sap-reintentar`, cada hora: reintenta los envíos a SAP con error.
* `php artisan eco:bd-diagnostico --json=storage/app/diagnostico-bd.json`, semanal: deja el estado de la BD.

## Compilación del front

* **App (Vite)**: `resources/css/app.css` y `resources/js/app.js` se compilan a `public/build`. El diseño EcoGestion (`resources/css/plataforma/ecogestion.css`, `resources/js/plataforma/*.js`) **se incrusta** en la página. Los cambios en esos archivos se ven al recargar, sin compilar.
* **Ciudad 3D del mapa de procesos**: `resources/js/plataforma/ciudad3d.js` y three.js (`resources/js/libs/three/`) se sirven desde la ruta `mapa-procesos/js/{archivo}`. No requieren compilar: se ven al recargar.

## Comprobaciones después de publicar

| Qué | Cómo |
|---|---|
| Rutas | `php artisan route:list` (~900 rutas, sin errores) |
| Páginas | Abrir el inicio, el mapa de procesos (ciudad 3D y cadena de valor) y el inicio de 2 o 3 áreas |
| Compras | Crear una solicitud de prueba, armar una orden y abrir «Envíos a SAP» |
| TIC | Pedir ayuda, verla en el tablero de la mesa y cerrarla |
| Infraestructura | Crear un equipo y un acta, firmarla y descargar el PDF |
| Indega | Abrir *Clientes → INDEGA → Operación en vivo* y la app de piso (`/indega/campo/login`) en un celular |
| BD | `php artisan eco:bd-diagnostico` |
