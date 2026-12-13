<?php

namespace App\Http\Middleware;

use App\Nucleo\Backend\Controladores\Configuracion\MenuControlador;
use Closure;
use Illuminate\Http\Request;

class MenuRefresh
{
    /**
     * Se crea arreglo en session con los items del menú disponibles
     *
     * @param  Request  $request
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        if (auth()->check() && is_null(session()->get('menusLeft'))) {
            MenuControlador::refreshMenu();
        }

        return $next($request);
    }
}
