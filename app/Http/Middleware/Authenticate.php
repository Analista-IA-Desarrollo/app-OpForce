<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * @param  Request  $request
     * @return string|null
     */
    protected function redirectTo($request)
    {
        if (! $request->expectsJson()) {
            $path = basename($request->getPathInfo());
            $isEmployee = $request->has('employee') || $request->get('isemployee') || $path == 'employee';
            // Si es empleado, redirigir a home de empleados.
            $route = $isEmployee
                        ? 'login.employees'
                        : 'login';

            return route($route);
        }
    }
}
