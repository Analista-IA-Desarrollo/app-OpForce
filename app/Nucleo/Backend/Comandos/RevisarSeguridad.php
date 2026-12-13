<?php

namespace App\Nucleo\Backend\Comandos;

use App\Http\Middleware\ValidarArchivosSubidos;
use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Laravel\Dusk\DuskServiceProvider;

/**
 * php artisan seguridad:revisar
 * Prueba las protecciones de la plataforma DENTRO del contenedor (sin red): configuración, cabeceras,
 * CSRF, límites, subidas peligrosas, rutas sin autenticación y archivos expuestos. Sale con código 1
 * si algo crítico falla, para usarlo en el despliegue.
 */
class RevisarSeguridad extends Command
{
    protected $signature = 'seguridad:revisar {--rutas : Lista todas las rutas que no piden haber entrado}';

    protected $description = 'Prueba las protecciones de seguridad y muestra lo que falta';

    private int $fallas = 0;

    private int $avisos = 0;

    public function handle(): int
    {
        $prod = app()->environment('production', 'prod');
        $this->info('EcoGestion · revisión de seguridad ('.app()->environment().')');

        $this->titulo('Configuración');
        $this->ver(! config('app.debug') || ! $prod, 'Modo debug apagado en producción', 'APP_DEBUG=true en producción: muestra código y claves al fallar', true);
        if (! $prod && config('app.debug')) {
            $this->aviso('Modo debug activo (normal en desarrollo; en producción debe ser false)');
        }
        $this->ver(strlen((string) config('app.key')) >= 32, 'APP_KEY definida', 'Falta APP_KEY', true);
        $this->ver((bool) config('session.http_only'), 'Cookie de sesión HttpOnly', 'La cookie de sesión es legible desde JavaScript', true);
        $https = str_starts_with((string) config('app.url'), 'https://');
        $this->ver(! $https || config('session.secure'), 'Cookie de sesión solo por HTTPS', 'SESSION_SECURE_COOKIE debería ser true (el sitio es https)');
        $this->ver(in_array(config('session.same_site'), ['lax', 'strict'], true), 'Cookie de sesión SameSite='.config('session.same_site'), 'SameSite de la cookie de sesión sin definir');
        $this->ver((int) config('session.lifetime') <= 720, 'Sesión expira en '.config('session.lifetime').' min', 'La sesión dura '.config('session.lifetime').' min (recomendado ≤ 480)');
        $this->ver((int) config('hashing.bcrypt.rounds') >= 12 || config('hashing.driver') === 'argon2id', 'Contraseñas con '.config('hashing.driver').' ('.config('hashing.bcrypt.rounds').' rondas)', 'BCRYPT_ROUNDS menor a 12');
        $this->ver(Hash::needsRehash(Hash::make('x')) === false, 'Hash de contraseñas consistente', 'Configuración de hash inconsistente');
        $this->ver((int) config('auth.passwords.users.expire') <= 60, 'Enlaces de recuperación caducan en '.config('auth.passwords.users.expire').' min', 'Los enlaces de recuperación duran demasiado');
        $origenes = (array) config('cors.allowed_origins');
        $this->ver(! in_array('*', $origenes, true), 'CORS restringido a: '.implode(', ', $origenes), 'CORS acepta cualquier origen (*)');
        $this->ver(! $prod || config('app.env') === 'production', 'APP_ENV=production', 'APP_ENV debería ser «production» (hay protecciones que miran ese nombre exacto)');
        $this->ver(! $prod || ! class_exists(DuskServiceProvider::class), 'Sin paquetes de desarrollo en producción', 'Hay paquetes de desarrollo instalados (composer install --no-dev)');

        $this->titulo('Peticiones de prueba (sin red, dentro de la app)');
        $kernel = app(HttpKernel::class);
        $r = $kernel->handle(Request::create('/login', 'GET', [], [], [], ['HTTPS' => 'on', 'REMOTE_ADDR' => '10.255.255.1']));
        foreach (['X-Content-Type-Options' => 'nosniff', 'X-Frame-Options' => null, 'Referrer-Policy' => null, 'Permissions-Policy' => null, 'Strict-Transport-Security' => null, 'Content-Security-Policy' => 'frame-ancestors'] as $h => $debe) {
            $v = (string) $r->headers->get($h);
            $this->ver($v !== '' && (! $debe || str_contains($v, $debe)), "Cabecera {$h}", "Falta la cabecera {$h}", true);
        }
        $this->ver(! $r->headers->has('X-Powered-By'), 'Sin cabecera X-Powered-By', 'La respuesta dice la versión de PHP (X-Powered-By)');

        // Auditoría 2026-12: antes se esperaba un 419, pero el Handler convierte el TokenMismatch en una
        // redirección al login (302), igual que un intento con clave errada: daba un falso «crítico».
        // Ahora se prueba el middleware directamente y que esté en el grupo «web».
        $enGrupo = in_array(VerifyCsrfToken::class, $kernel->getMiddlewareGroups()['web'] ?? [], true);
        $sinToken = Request::create('/login', 'POST', ['username' => 'prueba-seguridad', 'password' => 'x'], [], [], ['REMOTE_ADDR' => '10.255.255.2']);
        $sinToken->setLaravelSession(app('session')->driver());
        try {
            app(VerifyCsrfToken::class)->handle($sinToken, fn () => response('pasó'));
            $rechazado = false;
        } catch (TokenMismatchException) {
            $rechazado = true;
        }
        $this->ver($enGrupo && $rechazado, 'Formulario sin token CSRF rechazado', $enGrupo ? 'Un POST sin token CSRF no fue rechazado' : 'VerifyCsrfToken no está en el grupo «web»', true);

        $interna = Route::has('app.home') ? (parse_url(route('app.home'), PHP_URL_PATH) ?: '/app') : '/app';
        $r = $kernel->handle(Request::create($interna, 'GET', [], [], [], ['REMOTE_ADDR' => '10.255.255.3']));
        $this->ver(in_array($r->getStatusCode(), [302, 401], true), 'Página interna sin sesión → al login', 'Una página interna respondió '.$r->getStatusCode().' sin haber entrado', true);

        foreach (['/.env', '/.git/config', '/composer.json', '/storage/logs/laravel.log', '/../.env'] as $p) {
            $r = $kernel->handle(Request::create($p, 'GET', [], [], [], ['REMOTE_ADDR' => '10.255.255.4', 'HTTP_ACCEPT' => 'text/plain']));
            $this->ver($r->getStatusCode() >= 400 && ! str_contains((string) $r->getContent(), 'APP_KEY'), "{$p} no se sirve", "{$p} respondió {$r->getStatusCode()}", true);
        }

        $this->titulo('Límites de peticiones');
        $this->ver(RateLimiter::limiter('web') !== null, 'Límite general del grupo web definido', 'No hay límite general de peticiones', true);
        $muestra = Request::create('/login', 'POST', ['username' => 'alguien'], [], [], ['REMOTE_ADDR' => '10.255.255.5']);
        $lims = (array) call_user_func(RateLimiter::limiter('web'), $muestra);
        $this->ver(count($lims) >= 3, 'Entrar: límites por IP y por cuenta ('.count($lims).' reglas)', 'El login no tiene límites propios');
        $grupoWeb = app('router')->getMiddlewareGroups()['web'] ?? [];
        $this->ver((bool) collect($grupoWeb)->first(fn ($m) => is_string($m) && str_contains($m, 'ThrottleRequests') && str_contains($m, ':web')), 'Límite aplicado a todo el grupo web', 'El grupo web no usa throttle:web', true);

        $this->titulo('Subidas de archivos');
        $v = new ValidarArchivosSubidos;
        $max = (int) config('seguridad.subidas.max_mb', 32) * 1048576;
        $casos = [
            ['acta.php', "<?php system(\$_GET['c']); ?>", true],
            ['foto.php.jpg', 'xx', true],
            ['imagen.jpg', "\xFF\xD8\xFF\xE0 <?php echo 1; ?>", true],
            ['pagina.html', '<html><script>alert(1)</script>', true],
            ['logo.svg', '<svg onload="alert(1)"/>', true],
            ['.htaccess', 'AddType application/x-httpd-php .jpg', true],
            ['factura.pdf', "%PDF-1.4\n1 0 obj", false],
            ['datos.csv', "a;b\n1;2", false],
        ];
        foreach ($casos as [$nombre, $contenido, $bloquear]) {
            $tmp = tempnam(sys_get_temp_dir(), 'seg');
            file_put_contents($tmp, $contenido);
            $f = new UploadedFile($tmp, $nombre, null, null, true);
            $motivo = $v->motivoRechazo($f, $max);
            $this->ver($bloquear ? $motivo !== null : $motivo === null, ($bloquear ? 'Bloquea ' : 'Permite ').$nombre.($motivo ? " ({$motivo})" : ''), ($bloquear ? 'NO bloquea ' : 'Bloquea por error ').$nombre, $bloquear);
            @unlink($tmp);
        }
        $ht = public_path('fotos/.htaccess');
        $this->ver(is_file($ht) && str_contains((string) file_get_contents($ht), 'php'), 'public/fotos no ejecuta PHP', 'Falta public/fotos/.htaccess que impide ejecutar PHP', true);
        foreach (glob(public_path('fotos/*/*.{php,phtml,phar,php5,html,svg}'), GLOB_BRACE) ?: [] as $peligroso) {
            $this->falla('Archivo peligroso en public: '.str_replace(public_path(), 'public', $peligroso).' (bórralo)', true);
        }

        $this->titulo('Rutas que se pueden abrir sin haber entrado');
        $publicas = collect(Route::getRoutes()->getRoutes())->filter(function ($ruta) {
            $mw = $ruta->gatherMiddleware();
            $conAuth = collect($mw)->contains(fn ($m) => is_string($m) && (str_starts_with($m, 'auth') || str_contains($m, 'Authenticate') || str_contains($m, 'TokenDispositivo') || $m === 'signed'));

            return ! $conAuth;
        })->map(fn ($r) => implode('|', $r->methods()).' '.$r->uri())->values();
        $esperadas = '#^(GET\|HEAD (login|password/reset(/\{token\})?|password/email|fluvial-mapa/lib/|campo-fluvial/|indega|sanimax-sw|up$|livewire|log-viewer|app/logs|pulse|\{fallback\}|mapa-procesos/js/)|POST (login|logout|password/(email|reset)|seguridad/csp-reporte|indega/api/|campo-fluvial/|broadcasting/auth)|.*indega/api/)#';
        $raras = $publicas->reject(fn ($r) => preg_match($esperadas, $r));
        $this->line('  '.$publicas->count().' rutas públicas; '.$raras->count().' fuera de la lista esperada (las protege el controlador o hay que revisarlas).');
        if ($this->option('rutas')) {
            $publicas->each(fn ($r) => $this->line('    · '.$r));
        } else {
            $raras->take(40)->each(fn ($r) => $this->line('    · '.$r));
        }
        if ($raras->count()) {
            $this->aviso('Revisa que las rutas de la lista anterior validen la sesión en su controlador (php artisan seguridad:revisar --rutas)');
        }

        $this->newLine();
        $this->line("Resultado: {$this->fallas} crítico(s), {$this->avisos} aviso(s).");

        return $this->fallas ? self::FAILURE : self::SUCCESS;
    }

    private function titulo(string $t): void
    {
        $this->newLine();
        $this->line("<options=bold>{$t}</>");
    }

    private function ver(bool $ok, string $bien, string $mal, bool $critico = false): void
    {
        if ($ok) {
            $this->line("  <fg=green>✔</> {$bien}");
        } elseif ($critico) {
            $this->falla($mal, true);
        } else {
            $this->aviso($mal);
        }
    }

    private function falla(string $t, bool $critico): void
    {
        $this->fallas++;
        $this->line("  <fg=red>✘ {$t}</>");
    }

    private function aviso(string $t): void
    {
        $this->avisos++;
        $this->line("  <fg=yellow>!</> {$t}");
    }
}
