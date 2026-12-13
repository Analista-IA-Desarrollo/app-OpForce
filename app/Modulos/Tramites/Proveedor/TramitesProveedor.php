<?php

namespace App\Modulos\Tramites\Proveedor;

use App\Modulos\Tramites\Backend\Servicios\AvisosTramitesFuente;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\ServiceProvider;

/**
 * Proveedor de Trámites. Lo registra solo App\Providers\ModulosServiceProvider.
 * Campana de la barra superior: trámites cuya fase actual le toca a la persona (por rol o autorización).
 */
class TramitesProveedor extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(AvisosTramitesFuente::class, FuenteAvisos::ETIQUETA);
    }
}
