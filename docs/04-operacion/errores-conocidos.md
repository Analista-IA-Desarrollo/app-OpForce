# Errores conocidos y soluciones

Problemas que ya aparecieron, con su causa y su solución. Antes de abrir un caso, busque aquí el mensaje que ve. Los errores **de ambiente** (E-xx) se resuelven configurando; los **corregidos** (C-xx) quedan como historial.

## Errores de ambiente

### E-01 · Indega: «Token inválido o expirado» al entrar

> **Obsoleto (diciembre de 2026):** Indega ya no usa Firebase; corre sobre PostgreSQL (ver [wms-indega.md](../modulos/wms-indega.md)). Se deja como historia.

* **Se ve**: en la consola del navegador, `POST …/indega/api/claim-invite 401` y el mensaje *«Token inválido o expirado. Cierra sesión y vuelve a entrar»*, o, desde esta versión, *«La hora del servidor está atrasada unos N minutos…»*.
* **Causa**: el reloj del servidor (la máquina Linux de Docker Desktop) está atrasado. Firebase emite la sesión con la hora real, y el servidor cree que todavía no es válida. Pasa sobre todo después de suspender el equipo. Firebase tolera 5 minutos de diferencia.
* **Diagnóstico**: `docker compose exec web php artisan indega:diagnostico` → línea «Hora del servidor».
* **Solución**:
  1. Sincronice la hora de Windows (PowerShell como administrador):
     ```
     w32tm /resync /force
     ```
     Si falla, use *Configuración → Hora e idioma → Sincronizar ahora*.
  2. Cierre Docker Desktop por completo (clic derecho en la ballena → *Quit*), ejecute `wsl --shutdown` y vuelva a abrir Docker.
  3. Corra el diagnóstico otra vez y entre de nuevo a Indega.

### E-02 · Docker Desktop no arranca: «device /dev/sdX is not usable: device or resource busy»

* **Causa**: se ejecutó `wsl --shutdown` mientras Docker Desktop seguía abierto o reiniciándose, y el disco de datos quedó tomado.
* **Solución**: reinicie Windows (lo más seguro). Si no puede, salga de Docker Desktop (*Quit*), ejecute `wsl --shutdown`, espere a que `wsl -l -v` muestre todo **Stopped** y vuelva a abrir Docker.
* **Nunca** use *Reset to factory defaults* ni *Clean / Purge data*: borran la base de datos.

### E-03 · «no configuration file provided: not found» al usar `docker compose`

* **Causa**: el comando se ejecutó fuera de la carpeta del proyecto.
* **Solución**: `cd` a la carpeta donde está `docker-compose.yml` (la raíz del proyecto) y repita el comando.

### E-04 · Los cambios no se ven (pantallas viejas, formularios viejos)

* **Causa**: Docker guarda en caché rutas y vistas al arrancar (`route:cache`, `view:cache`), y `.env` y `public/` van dentro de la imagen.
* **Solución**:
  * Cambios en vistas o en PHP: `docker compose exec web php artisan optimize:clear`.
  * Cambios en `.env`, `public/` o `composer.json`: `docker compose up -d --build`.
  * En el navegador: Ctrl+F5.

### E-05 · «Target class [...] does not exist» o «Class not found» después de actualizar

* **Causa**: el autoload de Composer no conoce las clases movidas.
* **Solución**: `docker compose exec web composer dump-autoload -o && docker compose exec web php artisan optimize:clear`. Si el nombre es antiguo y no está en `app/Nucleo/Compatibilidad/clases-reubicadas.php`, agréguelo allí.

### E-06 · Mapa de procesos: «No se pudo mostrar la ciudad 3D»

* **Causa**: el navegador o el equipo no tiene gráficos 3D (WebGL) activos, por ejemplo con la aceleración por hardware desactivada o en un escritorio remoto.
* **Solución**: active la aceleración por hardware en el navegador o use el botón «Ver la cadena de valor».

### E-07 · Compras: el envío a SAP queda en «error»

* **Causa frecuente**: reglas de SAP, no fallas de conexión. Por ejemplo: un ítem sin cuenta contable en una orden de servicio, o un proveedor sin NIT, con el que no se puede saber su código en SAP. El mensaje exacto está en *Compras → Envíos a SAP*.
* **Solución**: complete el dato en el catálogo o en el proveedor y use «Reintentar» (o `php artisan compras:sap-reintentar`).

### E-08 · Indega: «The query requires an index» en los indicadores del portal

> **Obsoleto (diciembre de 2026):** Indega ya no usa Firebase; corre sobre PostgreSQL (ver [wms-indega.md](../modulos/wms-indega.md)). Se deja como historia.

* **Causa**: el resumen de armado consulta los marbetes por empresa y fecha (`companyId` + `createdAt`), y esa consulta necesita un índice compuesto en Firestore que el proyecto `siamo-indicador` no tenía.
* **Mientras tanto**: EcoGestion usa una consulta alterna (solo por fecha) y filtra la empresa, así que el portal funciona igual, solo que un poco más lento.
* **Solución definitiva**: abra el enlace que trae el mensaje (consola de Firebase → *Firestore → Índices*) y pulse **Crear índice**. Tarda unos minutos. O agréguelo a `firestore.indexes.json` de Indega (colección `membretes`, campos `companyId` ascendente y `createdAt` ascendente) y despliegue con `firebase deploy --only firestore:indexes`.

## Corregidos en esta versión

| ID | Problema | Causa | Corrección |
|---|---|---|---|
| C-01 | El botón «SÍ» para **borrar** registros no hacía nada en ninguna tabla | El botón tenía `type="button"` y `type="submit"` a la vez; el navegador usa el primero | `nucleo/ui/modals/modal-delete.blade.php` |
| C-02 | «Guardar» en *Parámetros* y «Cargar» en *Carga de datos* no enviaban | El mismo atributo `type` duplicado | Sus vistas en `modulos/sistema/configuracion` |
| C-03 | Al guardar un formulario con obligatorios vacíos, la pantalla quedaba bloqueada con «Procesando…» | El aviso de carga se mostraba aunque otro paso hubiera cancelado el envío | `nucleo/ui/modals/modal-loading.blade.php` espera y respeta la cancelación |
| C-04 | Formularios con la etiqueta montada sobre el campo y los complementos («x25Kg») | Etiquetas flotantes heredadas | Diseño de formularios v3 (etiqueta arriba, misma altura) |
| C-05 | Indega rechazaba sesiones si Google rotaba sus llaves | Los certificados se guardaban una hora sin revalidar | Se descargan de nuevo si llega una llave desconocida |
| C-06 | Las pruebas automáticas fallaban con `TypeError` | Las rutas de los módulos guardan el middleware como texto y la prueba esperaba una lista | `tests/BaseRouteTest.php`; y el usuario de pruebas se busca por rol si no existe `admin` |
| C-07 | PDF de actas: «Permission denied on data:image» | dompdf no permitía imágenes `data:` | `config/dompdf.php` |
| C-08 | Error 500 en *Tiempos de servicio → nuevo* | Un selector inexistente | `App\Models\Selector` devuelve una lista vacía |
