<?php

namespace App\Nucleo\Proveedor;

use App\Nucleo\Backend\Servicios\Navegacion\MenuNavegacionServicio;
use Illuminate\Support\ServiceProvider;

/**
 * Menú editable: si la tabla NAVEGACION tiene datos, su estructura reemplaza la de
 * config/areas.php (ver MenuNavegacion). Lo registra ModulosServiceProvider.
 */
class NavegacionProveedor extends ServiceProvider
{
    public function boot(): void
    {
        MenuNavegacionServicio::aplicar();
    }
}
