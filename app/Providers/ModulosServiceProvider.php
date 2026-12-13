<?php

namespace App\Providers;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Carga los módulos de OpForce (ver docs/ARQUITECTURA.md).
 *
 * Estructura estándar (app/Modulos/<Modulo>/ y app/Nucleo/):
 *   Rutas/web.php, Rutas/api.php        rutas (las registra RouteServiceProvider)
 *   Proveedor/<Modulo>Proveedor.php     proveedor propio (canales, observers, middleware)
 *   Backend/Comandos/*.php              comandos de consola
 *   BaseDeDatos/Migraciones/            migraciones
 *   Frontend/Vistas/                    vistas => view('<clave>::...'), clave = nombre en kebab-case
 *
 * Mientras termina el traslado convive con la estructura anterior
 * (app/Modulos/<Proceso>/<Subproceso>/{rutas.php,Commands,Providers} y database/migrations/<carpeta>).
 * Además mantiene la compatibilidad con los nombres de clase anteriores.
 */
class ModulosServiceProvider extends ServiceProvider
{
    /** Nombre anterior => clase actual (ver app/Nucleo/Compatibilidad/clases-reubicadas.php). */
    public static array $reubicadas = [];

    public function register(): void
    {
        static::$reubicadas = require app_path('Nucleo/Compatibilidad/clases-reubicadas.php');

        // Si algo (datos guardados, trabajos en cola, código viejo) pide una clase con su
        // nombre anterior, se entrega la clase nueva con ese alias.
        spl_autoload_register(function (string $clase) {
            $nueva = static::$reubicadas[$clase] ?? null;
            if ($nueva && class_exists($nueva)) {
                class_alias($nueva, $clase);
            }
        });

        // Proveedores propios de cada módulo: registran observers, listeners, canales o
        // middleware que el módulo engancha (p. ej. Mantenimiento escucha la operación).
        foreach (static::descubrir()['proveedores'] as $archivo) {
            $clase = static::claseDe($archivo);
            if (class_exists($clase)) {
                $this->app->register($clase);
            }
        }
    }

    public function boot(): void
    {
        // Las auditorías y los roles guardan el nombre de la clase del modelo: se sigue
        // guardando el nombre con el que se guardó primero para no partir el historial
        // (App\Models\... y, para los modelos que nacieron después, el de octubre 2026).
        Relation::morphMap(static::mapaMorph());

        $d = static::descubrir();
        // Migraciones: database/migrations/<carpeta>/ (anterior) y <Modulo>/BaseDeDatos/Migraciones/
        $this->loadMigrationsFrom($d['migraciones']);

        // Vistas de cada módulo: view('<clave>::carpeta.vista')
        foreach ($d['vistas'] as $carpeta) {
            $this->loadViewsFrom($carpeta, static::clave(basename(dirname($carpeta, 2))));
        }

        // Comandos de cada módulo
        if ($this->app->runningInConsole()) {
            // «route:cache» / «route:clear» (y optimize) rehacen o borran el índice de módulos.
            $this->app['events']->listen(CommandStarting::class, function (CommandStarting $e) {
                if (in_array($e->command, ['route:cache', 'route:clear', 'optimize', 'optimize:clear'], true)) {
                    static::olvidarIndice();
                }
            });
            $comandos = [];
            foreach ($d['comandos'] as $archivo) {
                $clase = static::claseDe($archivo);
                if (class_exists($clase)) {
                    $comandos[] = $clase;
                }
            }
            $this->commands($comandos);
        }
    }

    /** Archivos de rutas web de los módulos; los registra RouteServiceProvider (después de los patrones globales). */
    public static function archivosDeRutas(): array
    {
        return static::descubrir()['rutas'];
    }

    /** Archivos Rutas/api.php de los módulos (grupo «api», prefijo /api). */
    public static function archivosDeRutasApi(): array
    {
        return static::descubrir()['rutasApi'];
    }

    // ─── Índice de módulos (rendimiento) ──────────────────────────────────────
    //
    // Buscar los archivos de cada módulo con glob() en cada petición costaba ~1 s en Docker sobre
    // Windows (las carpetas montadas son lentas para listar). Con las rutas en caché
    // («php artisan route:cache», el contenedor lo hace al arrancar) la estructura se da por fija:
    // el índice se guarda en bootstrap/cache/opforce-modulos.php y se rehace con route:cache /
    // route:clear / optimize / optimize:clear. Sin rutas en caché (desarrollo) se busca siempre.

    protected static ?array $indice = null;

    protected static function rutaIndice(): string
    {
        return app()->bootstrapPath('cache/opforce-modulos.php');
    }

    public static function olvidarIndice(): void
    {
        static::$indice = null;
        @unlink(static::rutaIndice());
    }

    /** Archivos y carpetas de los módulos: proveedores, rutas, migraciones, vistas y comandos. */
    public static function descubrir(): array
    {
        if (static::$indice !== null) {
            return static::$indice;
        }
        $fijo = app()->routesAreCached();
        if ($fijo && is_file($f = static::rutaIndice())) {
            $i = require $f;
            if (is_array($i) && isset($i['proveedores'], $i['rutas'], $i['vistas'])) {
                if (static::rutasVigentes($i)) {
                    return static::$indice = $i;
                }
                $fijo = false;
            }
        }
        $i = [
            'proveedores' => array_merge(static::buscar('Providers/*ServiceProvider.php'), static::buscarEstandar('Proveedor/*Proveedor.php')),
            'rutas' => array_merge(static::buscar('rutas.php'), static::buscarEstandar('Rutas/web.php')),
            'rutasApi' => static::buscarEstandar('Rutas/api.php'),
            'migraciones' => array_merge(glob(database_path('migrations/*'), GLOB_ONLYDIR) ?: [], static::buscarEstandar('BaseDeDatos/Migraciones', GLOB_ONLYDIR)),
            'vistas' => static::buscarEstandar('Frontend/Vistas', GLOB_ONLYDIR),
            'comandos' => array_merge(static::buscar('Commands/*.php'), static::buscarEstandar('Backend/Comandos/*.php')),
        ];
        if ($fijo) {
            static::guardar(static::rutaIndice(), $i);
        }

        return static::$indice = $i;
    }

    /**
     * ¿La caché de rutas sigue al día? Si alguien editó un archivo de rutas después de «route:cache»,
     * la caché se borra (y el índice) para que la ruta nueva funcione ya; queda en modo lento hasta el
     * próximo «php artisan route:cache» (o al reiniciar el contenedor, que lo corre solo).
     */
    protected static function rutasVigentes(array $i): bool
    {
        $cache = app()->getCachedRoutesPath();
        $hecha = @filemtime($cache);
        if (! $hecha) {
            return false;
        }
        foreach (array_merge($i['rutas'], $i['rutasApi'] ?? [], [base_path('routes/web.php'), base_path('routes/api.php')]) as $archivo) {
            if ((int) @filemtime($archivo) > $hecha) {
                @unlink($cache);
                static::olvidarIndice();
                Log::notice('OpForce: se cambió '.basename(dirname($archivo, 2)).'/'.basename($archivo).' después de route:cache; caché de rutas borrada. Corre «php artisan route:cache» para volver a la versión rápida.');

                return false;
            }
        }

        return true;
    }

    /**
     * Mapa morph (nombre anterior => clase del modelo). Saber si cada clase es un modelo obliga a cargar
     * cientos de archivos: se calcula una vez y se guarda; se rehace solo si cambia clases-reubicadas.php.
     */
    protected static function mapaMorph(): array
    {
        $fuente = app_path('Nucleo/Compatibilidad/clases-reubicadas.php');
        $firma = (string) @filemtime($fuente).'-'.count(static::$reubicadas);
        $f = app()->bootstrapPath('cache/opforce-morph.php');
        if (is_file($f)) {
            $c = require $f;
            if (is_array($c) && ($c['firma'] ?? null) === $firma) {
                return $c['mapa'];
            }
        }
        $mapa = [];
        foreach (static::$reubicadas as $viejo => $nuevo) {
            if ((str_starts_with($viejo, 'App\\Models\\') || str_starts_with($viejo, 'App\\Modulos\\')) && ! in_array($nuevo, $mapa, true) && is_subclass_of($nuevo, Model::class)) {
                $mapa[$viejo] = $nuevo;
            }
        }
        static::guardar($f, ['firma' => $firma, 'mapa' => $mapa]);

        return $mapa;
    }

    /** Escribe un archivo PHP de caché de forma atómica (si no se puede, no pasa nada). */
    protected static function guardar(string $archivo, array $datos): void
    {
        try {
            $tmp = $archivo.'.'.getmypid().'.tmp';
            if (@file_put_contents($tmp, '<?php return '.var_export($datos, true).';'.PHP_EOL) !== false) {
                @rename($tmp, $archivo);
            }
        } catch (\Throwable) {
            // Sin permiso de escritura: se sigue sin caché.
        }
    }

    /** Clave del módulo para vistas: Indega => indega, ControlFluvial => control-fluvial. */
    public static function clave(string $modulo): string
    {
        return Str::kebab($modulo);
    }

    protected static function claseDe(string $archivo): string
    {
        return 'App\\'.str_replace(['/', '.php'], ['\\', ''], str_replace('\\', '/', substr($archivo, strlen(app_path()) + 1)));
    }

    /** Estructura estándar: app/Nucleo/<patron> y app/Modulos/<Modulo>/<patron>. */
    protected static function buscarEstandar(string $patron, int $flags = 0): array
    {
        $archivos = array_merge(glob(app_path('Nucleo/'.$patron), $flags) ?: [], glob(app_path('Modulos/*/'.$patron), $flags) ?: []);
        sort($archivos);

        return $archivos;
    }

    /** Estructura anterior: app/Modulos/<Proceso>/ y app/Modulos/<Proceso>/<Subproceso>/. */
    protected static function buscar(string $patron): array
    {
        $archivos = array_merge(glob(app_path('Modulos/*/'.$patron)) ?: [], glob(app_path('Modulos/*/*/'.$patron)) ?: []);
        sort($archivos);

        return $archivos;
    }

    /** Clase actual de un modelo a partir de su nombre corto o de su nombre anterior. */
    public static function modelo(string $nombre): ?string
    {
        $nombre = ltrim($nombre, '\\');
        if (isset(static::$reubicadas[$nombre])) {
            return static::$reubicadas[$nombre];
        }
        if (class_exists($nombre, false) || (str_contains($nombre, '\\') && class_exists($nombre))) {
            return $nombre;
        }
        $corto = class_basename($nombre);
        foreach (['App\\Models\\'.$corto] as $viejo) {
            if (isset(static::$reubicadas[$viejo])) {
                return static::$reubicadas[$viejo];
            }
        }

        return null;
    }
}
