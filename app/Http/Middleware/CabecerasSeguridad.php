<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad en todas las respuestas.
 *
 *  - HSTS (solo por HTTPS): el navegador no vuelve a entrar por HTTP.
 *  - nosniff, marco solo del mismo sitio, referer recortado, permisos del navegador acotados
 *    (cámara y ubicación solo para este sitio: las usa la app de campo).
 *  - CSP: se APLICAN las directivas que no rompen nada (frame-ancestors, object-src, base-uri,
 *    form-action) y la política completa va en modo «solo reportar» a /seguridad/csp-reporte para
 *    ver qué bloquearía antes de exigirla (las pantallas usan scripts en línea y CDNs).
 *    SEGURIDAD_CSP=exigir la aplica completa cuando el reporte quede limpio.
 */
class CabecerasSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);
        $h = $respuesta->headers;

        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Micrófono solo en la app de piso de Indega (comandos de voz del armador) y solo para este sitio.
        $microfono = $request->is('indega/piso', 'indega/piso/*') ? '(self)' : '()';
        $h->set('Permissions-Policy', "camera=(self), geolocation=(self), microphone={$microfono}, payment=(), usb=(), interest-cohort=()");
        $h->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $h->set('X-Permitted-Cross-Domain-Policies', 'none');
        $h->remove('X-Powered-By');
        if (function_exists('header_remove')) {
            @header_remove('X-Powered-By');
        }

        if ($request->isSecure()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Páginas con datos de la sesión: que no queden en cachés compartidas
        if ($request->user() && ! $h->has('Cache-Control')) {
            $h->set('Cache-Control', 'private, no-store');
        }

        $siempre = "frame-ancestors 'self'; object-src 'none'; base-uri 'self'; form-action 'self' https://accounts.google.com";
        $completa = "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://www.gstatic.com https://apis.google.com; "
            ."style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; "
            ."font-src 'self' data: https://fonts.gstatic.com https://cdnjs.cloudflare.com; img-src 'self' data: blob: https:; "
            ."connect-src 'self' wss: https:; worker-src 'self' blob:; frame-src 'self' https:; media-src 'self' blob: data:; ".$siempre;

        if (! $h->has('Content-Security-Policy')) {
            if (config('seguridad.csp') === 'exigir') {
                $h->set('Content-Security-Policy', $completa);
            } else {
                $h->set('Content-Security-Policy', $siempre);
                $h->set('Content-Security-Policy-Report-Only', $completa.'; report-uri '.url('seguridad/csp-reporte'));
            }
        }

        return $respuesta;
    }
}
