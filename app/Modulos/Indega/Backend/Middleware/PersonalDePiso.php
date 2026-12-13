<?php

namespace App\Modulos\Indega\Backend\Middleware;

use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use Closure;
use Illuminate\Http\Request;

/**
 * App de piso: exige sesión de alguien registrado en el personal de una bodega.
 * Deja la persona en $request->attributes('indega.personal'). Uso: middleware('indega.piso:armador').
 */
class PersonalDePiso
{
    public function handle(Request $request, Closure $next, ?string $rol = null)
    {
        $p = auth()->check() ? Contexto::personal() : null;
        if (! $p) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Tu sesión terminó. Vuelve a entrar con tu cédula.'], 401);
            }

            return redirect()->route('indega.piso.entrar');
        }
        if ($rol && ($p->PERS_ROL ?: 'armador') !== $rol) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Esta pantalla no es para tu rol.'], 403)
                : redirect()->route('indega.piso.inicio');
        }
        $request->attributes->set('indega.personal', $p);

        return $next($request);
    }
}
