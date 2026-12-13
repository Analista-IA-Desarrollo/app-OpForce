<?php

namespace App\Modulos\Mantenimiento\Backend\Middleware;

use App\Modulos\Mantenimiento\Backend\Servicios\RequerimientosServicio;
use Closure;
use Illuminate\Http\Request;

/**
 * Entrar al módulo de Mantenimiento: quien tenga un permiso de mantenimiento, el área de compras
 * (gestionar/admin) o quien sea responsable de algún equipo (MTTO_RESPONSABLES o la ficha del activo).
 */
class AccesoMantenimiento
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        abort_unless($u && RequerimientosServicio::puedeVer($u), 403, 'No tienes acceso a Mantenimiento.');

        return $next($request);
    }
}
