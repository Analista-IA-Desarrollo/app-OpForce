<?php

namespace App\Modulos\Activos\Proveedor;

use App\Modulos\Activos\Backend\Servicios\AvisosOrdenesFuente;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\ServiceProvider;

/**
 * Proveedor de Activos. Lo registra solo App\Providers\ModulosServiceProvider.
 * Campana de la barra superior: órdenes de trabajo por autorizar para compras.
 */
class ActivosProveedor extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(AvisosOrdenesFuente::class, FuenteAvisos::ETIQUETA);
    }
}
