<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CheckPasswordExpiration
{
    private $routeExclude = [
        'password.reset',
        'password.update',
        'logout.employees',
        'logout',
        'verify',
    ];

    /**
     * Verifica que la contraseña del usuario autenticado no esté caducada
     *
     * @param  Request  $request
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        // \Log::info('CheckPasswordExpiration: '.\Route::currentRouteName());
        if (! in_array(\Route::currentRouteName(), $this->routeExclude) && auth()->check()) {
            $user = auth()->user();

            // Auditoría 2026-12: además de «nunca la cambió», caduca a los N días (config seguridad.contrasena_dias; 0 = no caduca).
            $dias = (int) config('seguridad.contrasena_dias', 0);
            $vencida = $dias > 0 && isset($user->password_changed_at)
                && Carbon::parse($user->password_changed_at)->addDays($dias)->isPast();

            if (! isset($user->password_changed_at) || $vencida) {
                flash_modal('Su contraseña ha caducado, por favor ingrese una nueva contraseña.', 'warning');

                return redirect()->route('password.reset', ['token' => 'token']);
            }
        }

        return $next($request);
    }
}
