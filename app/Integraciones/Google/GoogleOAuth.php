<?php

namespace App\Integraciones\Google;

use App\Modulos\Correo\Backend\Modelos\CorreoAsistente;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Conexión directa con Google (OAuth 2.0 para aplicaciones web), sin intermediarios.
 *
 *  1. urlAutorizacion(): lleva a la persona a la pantalla de permisos de Google.
 *  2. canjear(): Google devuelve un código; se cambia por tokens y se confirma de qué cuenta son.
 *  3. tokenAcceso(): entrega un token vigente; lo renueva solo con el token de refresco.
 *
 * Los tokens se guardan cifrados en CORREO_ASISTENTES y nunca llegan al navegador.
 */
class GoogleOAuth
{
    const AUTH = 'https://accounts.google.com/o/oauth2/v2/auth';

    const TOKEN = 'https://oauth2.googleapis.com/token';

    const REVOCAR = 'https://oauth2.googleapis.com/revoke';

    const USUARIO = 'https://openidconnect.googleapis.com/v1/userinfo';

    public static function configurado(): bool
    {
        return (bool) (config('correo.google.client_id') && config('correo.google.client_secret'));
    }

    /** URL de consentimiento. $estado protege contra falsificación (se guarda en la sesión). */
    public static function urlAutorizacion(string $estado, ?string $correoSugerido = null): string
    {
        $q = [
            'client_id' => config('correo.google.client_id'),
            'redirect_uri' => config('correo.google.redirect'),
            'response_type' => 'code',
            'scope' => implode(' ', config('correo.google.scopes')),
            'access_type' => 'offline',          // para recibir token de refresco
            'prompt' => 'consent',               // asegura el token de refresco aunque ya hubiera aceptado
            'include_granted_scopes' => 'true',
            'state' => $estado,
        ];
        if ($correoSugerido) {
            $q['login_hint'] = $correoSugerido;
        }

        return self::AUTH.'?'.http_build_query($q);
    }

    /** Cambia el código por tokens y dice de qué cuenta son. */
    public static function canjear(string $codigo): array
    {
        $r = Http::asForm()->timeout(20)->post(self::TOKEN, [
            'code' => $codigo,
            'client_id' => config('correo.google.client_id'),
            'client_secret' => config('correo.google.client_secret'),
            'redirect_uri' => config('correo.google.redirect'),
            'grant_type' => 'authorization_code',
        ]);
        if (! $r->ok()) {
            throw new GoogleException('Google no aceptó la autorización: '.($r->json('error_description') ?? $r->json('error') ?? $r->status()));
        }
        $t = $r->json();
        $u = Http::withToken($t['access_token'])->timeout(15)->get(self::USUARIO);
        if (! $u->ok() || ! $u->json('email')) {
            throw new GoogleException('No se pudo confirmar la cuenta de Google.');
        }
        if ($u->json('email_verified') === false) {
            throw new GoogleException('La cuenta de Google no tiene el correo verificado.');
        }

        return [
            'access_token' => $t['access_token'],
            'refresh_token' => $t['refresh_token'] ?? null,
            'expires_in' => (int) ($t['expires_in'] ?? 3600),
            'scope' => $t['scope'] ?? '',
            'email' => Str::lower($u->json('email')),
            'nombre' => (string) $u->json('name'),
        ];
    }

    /** Token de acceso vigente para el asistente (lo renueva si vence en menos de 2 minutos). */
    public static function tokenAcceso(CorreoAsistente $a): string
    {
        if ($a->CRAS_TOKENACCESO && $a->CRAS_TOKENVENCE && $a->CRAS_TOKENVENCE->gt(now()->addMinutes(2))) {
            return $a->CRAS_TOKENACCESO;
        }
        if (! $a->CRAS_TOKENREFRESCO) {
            throw new GoogleException('Tu Gmail no está conectado.', 401);
        }
        $r = Http::asForm()->timeout(20)->post(self::TOKEN, [
            'client_id' => config('correo.google.client_id'),
            'client_secret' => config('correo.google.client_secret'),
            'refresh_token' => $a->CRAS_TOKENREFRESCO,
            'grant_type' => 'refresh_token',
        ]);
        if (! $r->ok()) {
            // invalid_grant: la persona quitó el permiso o cambió la contraseña → hay que reconectar.
            if ($r->json('error') === 'invalid_grant') {
                $a->forceFill(['CRAS_TOKENREFRESCO' => null, 'CRAS_TOKENACCESO' => null, 'CRAS_TOKENVENCE' => null])->save();
                throw new GoogleException('Google retiró el permiso de tu Gmail. Vuelve a conectarlo.', 401);
            }
            throw new GoogleException('No se pudo renovar el acceso a Gmail ('.$r->status().').');
        }
        $a->forceFill([
            'CRAS_TOKENACCESO' => $r->json('access_token'),
            'CRAS_TOKENVENCE' => now()->addSeconds((int) $r->json('expires_in', 3600)),
        ])->save();

        return $a->CRAS_TOKENACCESO;
    }

    /** Desconectar: revoca el permiso en Google y borra los tokens. */
    public static function revocar(CorreoAsistente $a): void
    {
        $token = $a->CRAS_TOKENREFRESCO ?: $a->CRAS_TOKENACCESO;
        if ($token) {
            try {
                Http::asForm()->timeout(10)->post(self::REVOCAR, ['token' => $token]);
            } catch (\Throwable $e) {
                // Si Google no responde, igual se borran los tokens de EcoGestion.
            }
        }
        $a->forceFill(['CRAS_TOKENREFRESCO' => null, 'CRAS_TOKENACCESO' => null, 'CRAS_TOKENVENCE' => null, 'CRAS_CONECTADO' => null])->save();
    }
}
