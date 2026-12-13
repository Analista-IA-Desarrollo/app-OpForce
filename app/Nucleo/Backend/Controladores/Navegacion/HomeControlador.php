<?php

namespace App\Nucleo\Backend\Controladores\Navegacion;

use Illuminate\Routing\Controller as BaseController;

class HomeControlador extends BaseController
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Página principal del sistema
     *
     * @return Response
     */
    public function index($trash = false)
    {
        // Nueva interfaz: portal del ecosistema (config/areas.php -> 'home' => 'portal' | 'legacy')
        if (config('areas.enabled') && config('areas.home', 'portal') === 'portal') {
            return view('nucleo::navegacion.inicio', ['page_heading' => false]);
        }

        $user = request()->user();

        if ($user->can('app-dashboard') || $user->hasRole('admin')) {
            return to_route('dashboard.fluvial');
        } elseif ($user->can('app-dashboard-fluvial')) {
            return to_route('dashboard.fluvial');
        } elseif ($user->can('app-dashboard-agricola')) {
            return to_route('dashboard.agricola');
        } elseif ($user->can('app-dashboard-logistico')) {
            return to_route('dashboard.logistico');
        } elseif ($user->can('app-dashboard-employee')) {
            return view('nucleo::navegacion.bienvenida.usuarios');
        }

        return view('nucleo::navegacion.bienvenida.usuarios');
    }
}
