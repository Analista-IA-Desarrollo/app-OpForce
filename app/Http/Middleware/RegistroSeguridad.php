<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Response;

/**
 * Registro y vigilancia de actividad sospechosa (storage/logs/seguridad-AAAA-MM-DD.log):
 *  - Accesos negados (401/403), sesión vencida o petición falsificada (419) y exceso de peticiones (429).
 *  - Sondeos típicos de escáneres: /.env, /.git, wp-admin, phpmyadmin, rutas con ../, inyección SQL o <script>.
 *  - Si una misma IP acumula muchos eventos en 10 minutos se registra una ALERTA y, si hay correo
 *    configurado en SEGURIDAD_ALERTA_CORREO, se avisa (una vez por IP cada hora).
 */
class RegistroSeguridad
{
    private const SONDEOS = '#(^|/)(\.env|\.git|\.svn|\.htaccess|\.DS_Store|wp-admin|wp-login|xmlrpc\.php|phpmyadmin|pma|adminer|vendor/phpunit|cgi-bin|server-status|actuator|\.aws|id_rsa|backup\.(sql|zip|tar)|config\.php\.bak|composer\.(json|lock)|artisan)(/|$|\.)#i';

    private const ATAQUES = '#(\.\./|%2e%2e%2f|\bunion\b.{0,20}\bselect\b|\bselect\b.{0,40}\bfrom\b.{0,40}\binformation_schema\b|\bsleep\s*\(\s*\d|\bor\s+1\s*=\s*1\b|<script\b|javascript:|onerror\s*=|%3cscript)#i';

    public function handle(Request $request, Closure $next): Response
    {
        $sospecha = $this->sospecha($request);
        $respuesta = $next($request);
        $estado = $respuesta->getStatusCode();

        $evento = $sospecha ?? match (true) {
            $estado === 401 => 'no autenticado',
            $estado === 403 => 'acceso negado',
            $estado === 419 => 'token CSRF inválido o sesión vencida',
            $estado === 429 => 'exceso de peticiones',
            default => null,
        };
        if ($evento) {
            $this->registrar($request, $evento, $estado, $sospecha !== null);
        }

        return $respuesta;
    }

    private function sospecha(Request $request): ?string
    {
        $ruta = '/'.ltrim(rawurldecode($request->getPathInfo()), '/');
        if (preg_match(self::SONDEOS, $ruta)) {
            return 'sondeo de archivos sensibles';
        }
        $texto = rawurldecode($request->getRequestUri());
        if (preg_match(self::ATAQUES, $texto)) {
            return 'posible ataque en la URL';
        }

        return null;
    }

    public static function registrar(Request $request, string $evento, ?int $estado = null, bool $grave = false): void
    {
        $ip = $request->ip();
        $datos = ['evento' => $evento, 'estado' => $estado, 'ip' => $ip, 'metodo' => $request->method(),
            'ruta' => mb_substr($request->getRequestUri(), 0, 300), 'usuario' => optional($request->user())->username,
            'agente' => mb_substr((string) $request->userAgent(), 0, 200)];
        $grave ? Log::channel('seguridad')->warning('Actividad sospechosa', $datos) : Log::channel('seguridad')->notice('Evento de seguridad', $datos);

        // Vigilancia: muchos eventos de la misma IP en 10 minutos → alerta
        try {
            $clave = 'seg:ip:'.sha1((string) $ip);
            $n = Cache::increment($clave);
            if ($n === 1) {
                Cache::put($clave, 1, now()->addMinutes(10));
            }
            $umbral = (int) config('seguridad.alerta_umbral', 25);
            if ($n >= $umbral && Cache::add('seg:alerta:'.sha1((string) $ip), 1, now()->addHour())) {
                Log::channel('seguridad')->critical('ALERTA: actividad sospechosa repetida', $datos + ['eventos_10min' => $n]);
                static::avisar("Actividad sospechosa repetida desde {$ip}: {$n} eventos en 10 minutos (último: {$evento} en {$datos['ruta']}).");
            }
        } catch (\Throwable) {
            // Sin caché disponible: solo queda el registro
        }
    }

    public static function avisar(string $texto): void
    {
        $para = config('seguridad.alerta_correo');
        if (! $para) {
            return;
        }
        try {
            Mail::raw($texto."\n\nRevisa storage/logs/seguridad-*.log o el visor de registros (app/logs).", function ($m) use ($para) {
                $m->to(array_map('trim', explode(',', $para)))->subject('[EcoGestion] Alerta de seguridad');
            });
        } catch (\Throwable $e) {
            Log::channel('seguridad')->error('No se pudo enviar la alerta por correo', ['error' => $e->getMessage()]);
        }
    }
}
