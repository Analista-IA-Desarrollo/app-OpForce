<?php

namespace App\Modulos\ControlFluvial\Backend\Middleware;

use App\Modulos\ControlFluvial\Backend\Servicios\CampoDispositivosServicio;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * API de la app de campo: autentica con el token del dispositivo (Authorization: Bearer …),
 * no con la sesión web. El usuario del dispositivo queda como usuario de ESTA petición
 * (sin tocar la sesión), así la traza (CREADOPOR) sale con su nombre.
 *
 * Respuestas 401 con {codigo, mensaje, hora_servidor}: la app decide qué mostrar
 * (vencido / revocado → «Entra de nuevo cuando tengas señal»), sin modales de error.
 */
class TokenDispositivoCampo
{
    public function handle(Request $request, Closure $next)
    {
        $r = CampoDispositivosServicio::verificar($request->bearerToken());
        if (is_string($r)) {
            $mensajes = [
                CampoDispositivosServicio::VENCIDO => 'Tu sesión de campo venció. Entra de nuevo con tu usuario.',
                CampoDispositivosServicio::REVOCADO => 'El acceso de este celular fue retirado. Entra de nuevo con tu usuario.',
                CampoDispositivosServicio::SIN_PERMISO => 'Tu usuario ya no tiene permiso para la app de campo. Habla con tu supervisor.',
            ];

            return response()->json([
                'codigo' => $r,
                'mensaje' => $mensajes[$r] ?? 'Entra con tu usuario para usar la app de campo.',
                'hora_servidor' => (int) floor(microtime(true) * 1000),
            ], 401);
        }
        Auth::setUser($r->usuario);
        $request->attributes->set('cf_dispositivo', $r);

        return $next($request);
    }
}
