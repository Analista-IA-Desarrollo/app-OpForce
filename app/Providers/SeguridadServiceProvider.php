<?php

namespace App\Providers;

use App\Http\Middleware\RegistroSeguridad;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

/**
 * Seguridad de la plataforma (config/seguridad.php):
 *  - Producción: nunca modo debug y siempre HTTPS en los enlaces que genera la app.
 *  - Límites de peticiones: general por usuario/IP y estrictos para entrar y recuperar contraseña.
 *  - Contraseñas nuevas: mínimo 10 caracteres con letras y números, que no estén filtradas.
 *  - Registro de entradas, salidas, intentos fallidos, bloqueos y cambios de contraseña;
 *    muchos fallos desde una IP o contra un usuario → alerta.
 */
class SeguridadServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->produccion();
        $this->limites();
        $this->contrasenas();
        $this->eventosAutenticacion();
    }

    private function produccion(): void
    {
        if ($this->app->environment('production', 'prod')) {
            if (config('app.debug')) {
                // El modo debug muestra código, variables y claves a cualquiera que provoque un error.
                config(['app.debug' => false]);
                Log::channel('seguridad')->critical('APP_DEBUG estaba activo en producción: se apagó para esta petición. Corrige el .env / docker-compose.');
            }
        }
        if (config('seguridad.forzar_https')) {
            URL::forceScheme('https');
        }

        // Auditoría 2026-12: los enlaces de los correos (recuperar contraseña, verificar correo) salen
        // siempre con APP_URL. Antes tomaban el Host de la petición, y un atacante podía pedir la
        // recuperación de otra persona con «Host: sitio-del-atacante» y quedarse con el token.
        $raiz = rtrim((string) config('app.url'), '/');
        if ($this->app->environment('production', 'prod') && str_starts_with($raiz, 'https://')) {
            $conRaiz = function (callable $armar) use ($raiz) {
                URL::forceRootUrl($raiz);
                try {
                    return $armar();
                } finally {
                    URL::forceRootUrl(null);
                }
            };
            ResetPassword::createUrlUsing(fn ($user, string $token) => $conRaiz(
                fn () => url(route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()], false))
            ));
            VerifyEmail::createUrlUsing(fn ($user) => $conRaiz(
                fn () => URL::temporarySignedRoute(
                    'verification.verify',
                    now()->addMinutes((int) config('auth.verification.expire', 60)),
                    ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
                )
            ));
        }
    }

    private function limites(): void
    {
        $quien = fn (Request $r) => $r->user() ? 'u:'.$r->user()->getAuthIdentifier() : 'ip:'.$r->ip();

        // General (grupo web): holgado para pantallas en vivo y la app de campo; corta abusos y robots.
        RateLimiter::for('web', function (Request $r) use ($quien) {
            $lim = [Limit::perMinute((int) config('seguridad.limites.web_por_minuto', 600))->by($quien($r))];
            // Entrar y recuperar contraseña: por IP y por usuario escrito (fuerza bruta / abuso de correos)
            if ($r->isMethod('POST') && $r->is('login', 'password/email', 'password/reset')) {
                // Por IP, holgado: en la oficina muchos entran desde la misma IP a la misma hora
                $lim[] = Limit::perMinute(30)->by('auth-ip:'.$r->ip());
                $lim[] = Limit::perHour(300)->by('auth-ip-h:'.$r->ip());
                // Por cuenta: corta adivinar la contraseña de alguien aunque cambien de IP
                if ($u = mb_strtolower((string) ($r->input('username') ?: $r->input('email')))) {
                    $lim[] = Limit::perHour(20)->by('auth-u:'.sha1($u));
                }
            }

            return $lim;
        });
        // Exportaciones / reportes pesados (si una ruta usa throttle:pesadas)
        RateLimiter::for('pesadas', fn (Request $r) => Limit::perMinute(20)->by($quien($r)));
    }

    private function contrasenas(): void
    {
        Password::defaults(function () {
            // Auditoría 2026-12: misma exigencia que tenía el restablecimiento (mayúsculas, minúsculas, números y símbolos), ahora con 10 caracteres
            $regla = Password::min(10)->mixedCase()->numbers()->symbols();

            return $this->app->environment('production', 'prod') ? $regla->uncompromised() : $regla;
        });
    }

    private function eventosAutenticacion(): void
    {
        $req = fn () => request();
        $base = fn () => ['ip' => request()->ip(), 'agente' => mb_substr((string) request()->userAgent(), 0, 160)];

        Event::listen(Login::class, function (Login $e) use ($base) {
            Log::channel('seguridad')->info('Entrada', $base() + ['usuario' => $e->user->username ?? $e->user->getAuthIdentifier()]);
        });
        Event::listen(Logout::class, function (Logout $e) use ($base) {
            Log::channel('seguridad')->info('Salida', $base() + ['usuario' => optional($e->user)->username]);
        });
        Event::listen(PasswordReset::class, function (PasswordReset $e) use ($base) {
            Log::channel('seguridad')->notice('Contraseña restablecida', $base() + ['usuario' => $e->user->username ?? $e->user->getAuthIdentifier()]);
        });
        Event::listen(Lockout::class, function (Lockout $e) {
            RegistroSeguridad::registrar($e->request, 'bloqueo por intentos fallidos de entrada', 429, true);
        });
        Event::listen(Failed::class, function (Failed $e) use ($base, $req) {
            $usuario = mb_strtolower((string) ($e->credentials['username'] ?? $e->credentials['email'] ?? ''));
            Log::channel('seguridad')->notice('Intento de entrada fallido', $base() + ['usuario_escrito' => mb_substr($usuario, 0, 60), 'existe' => (bool) $e->user]);
            // Muchos fallos contra la misma cuenta (desde varias IP) → alerta una vez por hora
            try {
                $k = 'seg:fallos:'.sha1($usuario);
                $n = Cache::increment($k);
                if ($n === 1) {
                    Cache::put($k, 1, now()->addMinutes(30));
                }
                if ($n >= 15 && Cache::add('seg:fallos:alerta:'.sha1($usuario), 1, now()->addHour())) {
                    Log::channel('seguridad')->critical('ALERTA: muchos intentos fallidos contra una cuenta', ['usuario_escrito' => $usuario, 'intentos_30min' => $n]);
                    RegistroSeguridad::avisar("Hubo {$n} intentos fallidos de entrada contra la cuenta «{$usuario}» en 30 minutos.");
                }
            } catch (\Throwable) {
            }
            RegistroSeguridad::registrar($req(), 'intento de entrada fallido', 401);
        });
    }
}
