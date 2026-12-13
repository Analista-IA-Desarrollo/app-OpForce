# Arquitectura de OpForce — monolito modular

OpForce es **una sola aplicación Laravel** (un despliegue, una base de datos) dividida en
**módulos** con límites claros. Cada módulo vive completo en su carpeta: backend, API,
frontend, rutas, base de datos, pruebas y documentación.

> Mapa del traslado (archivo anterior → nuevo, duplicados, sin uso, pendientes): en el historial de git (`git show 21ad12cc:docs/ORDEN-MAPA.md`)
> Plantilla para crear un módulo nuevo: [plantilla-modulo/](plantilla-modulo/)

## 1. Estructura de un módulo

```
app/Modulos/{Modulo}/
  Backend/
    Controladores/{Tema}/      {Cosa}Controlador.php        (atienden pantallas web)
    Validaciones/{Tema}/       {Accion}{Cosa}Validacion.php (FormRequest)
      Reglas/                  reglas de validación propias (Rule)
    Servicios/{Tema}/          {Cosa}Servicio.php           (lógica de negocio)
      Apoyo/                   piezas internas de los servicios (contexto, actor…)
    Modelos/                   modelos Eloquent, en singular
    Catalogos/                 enums y listas fijas
    Eventos/                   eventos del módulo
      Escuchas/                listeners
      Observadores/            observers de modelos
    Comandos/                  comandos de consola (se registran solos)
    Trabajos/                  jobs en cola
    Correos/                   mailables y notificaciones
    Middleware/                middleware propio del módulo
    Excepciones/               excepciones propias
  Api/
    Controladores/             {Cosa}Controlador.php (solo si el módulo expone API)
  Frontend/
    Vistas/{tema}/             Blade  => view('{clave}::{tema}.{vista}')
    Componentes/               componentes Blade del módulo
    Scripts/                   JS del módulo
    Estilos/                   CSS del módulo
  Rutas/
    web.php                    grupo «web» (sesión, CSRF)
    api.php                    grupo «api», prefijo /api
  BaseDeDatos/
    Migraciones/               se cargan solas
    Semillas/
  Configuracion/{modulo}.php   (ver §6: la config vigente sigue en config/)
  Pruebas/                     *Test.php
  Proveedor/{Modulo}Proveedor.php   canales, observers, middleware, enganches
  LEEME.md                     qué hace, pantallas, tablas, de qué depende, quién lo usa
```

Las carpetas vacías no se crean: la plantilla muestra la forma completa y cada módulo usa lo que necesita.
`Trabajos/`, `Correos/`, `Middleware/`, `Excepciones/`, `Reglas/`, `Escuchas/`, `Observadores/` y `Apoyo/`
amplían la lista base para ubicar piezas de Laravel que ya existían.

**Clave del módulo**: el nombre en kebab-case (`Indega` → `indega`, `ControlFluvial` → `control-fluvial`).
Es el espacio de nombres de sus vistas: `view('indega::nativo.panel.carga')`, `@extends('indega::nativo.panel.base')`.

**Namespace = carpeta**: `App\Modulos\Indega\Backend\Servicios\Operacion\JornadasServicio`.

## 2. Núcleo

`app/Nucleo/` tiene **la misma estructura** que un módulo y contiene **lo compartido**:

| Tema | Ejemplos |
|---|---|
| Usuarios y terceros | `User`, `Tercero`, empleadores |
| Roles y permisos | spatie/permission, roles por modelo |
| Menú y navegación | áreas, menú lateral, inicio |
| Auditoría | owen-it/auditing, historial |
| Administrar reportes | definición y ejecución de reportes |
| Parámetros | parámetros generales, listas |
| PDF y Excel | dompdf, PhpSpreadsheet, exportaciones |
| Integraciones | Firebase (push), SAP Business One |
| Utilidades | `Nucleo/Helpers`, `Nucleo/Bases`, `Nucleo/Concerns` |
| Layout y componentes base | plantilla principal, componentes Blade comunes, JS/CSS de la plataforma |

## 3. Reglas de dependencia

1. Un módulo **usa el Núcleo**; **nunca** usa lo interno de otro módulo (sus modelos, servicios, vistas).
2. Lo que usan **2 o más módulos sube al Núcleo**.
3. El Núcleo **no depende** de ningún módulo.
4. Si un módulo necesita reaccionar a otro, se hace por **eventos** (quien publica no conoce a quien escucha)
   o por un servicio del Núcleo.
5. Las dependencias que hoy rompen la regla están en el `LEEME.md` de cada módulo («Depende de») y
   en el mapa del traslado como pendientes.

## 4. Nombres

| Qué | Regla | Ejemplo |
|---|---|---|
| Controlador | `{Cosa}Controlador` | `JornadaControlador` |
| Servicio | `{Cosa}Servicio` | `PlanArmadoServicio` |
| Validación | `{Accion}{Cosa}Validacion` | `GuardarJornadaValidacion` |
| Modelo | singular | `Marbete`, `Jornada` |
| Proveedor | `{Modulo}Proveedor` | `IndegaProveedor` |
| Ruta (nombre) | `modulo.pantalla.accion` | `indega.jornada.iniciar` |
| Vista | `{clave}::{tema}.{vista}` | `indega::nativo.panel.carga` |
| Tabla | prefijo del módulo, como ya está en la base | `IDG_MARBETES` |

Las clases se renombraron al trasladarlas; los nombres anteriores siguen funcionando por alias (§7).
**Los nombres de ruta y las URL no se cambiaron**: hay enlaces, apps de celular y JS que dependen de
ellos (ver pendientes en el mapa del traslado).

## 5. Cómo se cargan los módulos

`App\Providers\ModulosServiceProvider` descubre todo solo, sin registrar nada a mano:

| Archivo | Qué hace |
|---|---|
| `Rutas/web.php` | rutas con grupo `web` (desde `RouteServiceProvider`) |
| `Rutas/api.php` | rutas con grupo `api` y prefijo `/api` |
| `Proveedor/*Proveedor.php` | se registra como service provider |
| `Backend/Comandos/*.php` | se registran como comandos de Artisan |
| `BaseDeDatos/Migraciones/` | se cargan como migraciones |
| `Frontend/Vistas/` | espacio de vistas `{clave}::` |

Lo mismo aplica a `app/Nucleo/` (clave `nucleo`). Las pruebas de `app/Modulos/*/Pruebas` están en `phpunit.xml`.

## 6. Lo que no se toca

`config/`, `public/`, `storage/`, `bootstrap/` y `vendor/` se respetan. Por eso la configuración de
cada módulo **sigue en `config/{modulo}.php`** (por ejemplo `config/indega.php`) y los compilados
siguen en `public/` (por ejemplo `public/indega/`). El `LEEME.md` de cada módulo dice cuál usa.

## 7. Compatibilidad con nombres anteriores

`app/Nucleo/Compatibilidad/clases-reubicadas.php` lista **nombre anterior → clase actual**. Si algo
pide una clase con su nombre viejo (un trabajo en cola, una auditoría, un rol por modelo, código
viejo), recibe la clase nueva con ese alias. Las auditorías conservan el nombre con el que se
guardaron. No se borra una entrada mientras pueda haber datos con ese nombre.

## 8. Crear un módulo

1. Copiar `docs/plantilla-modulo/` a `app/Modulos/{Modulo}/` y reemplazar `{Modulo}` / `{modulo}`.
2. Borrar las carpetas que no use.
3. Escribir `Rutas/web.php`, controladores, servicios y vistas.
4. `composer dump-autoload` · `php artisan optimize:clear` · `php artisan route:list --path=...`
5. Completar `LEEME.md`.

## 9. Trasladar un módulo de la estructura anterior

Todos los módulos ya están en esta estructura (traslado terminado en noviembre de 2026; cada paso está en
su commit «orden: módulo X»). El mapa archivo anterior → nuevo quedó en el historial de git (`git show 21ad12cc:docs/ORDEN-MAPA.md`); las
herramientas de un solo uso del traslado se retiraron y siguen en el historial de git.

## 10. Verificar un cambio

```
composer dump-autoload
php artisan optimize:clear
php artisan route:list
php artisan test app/Modulos/{Modulo}/Pruebas
```
