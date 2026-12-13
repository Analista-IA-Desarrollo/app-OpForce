<?php

namespace App\Modulos\Inventario\Proveedor;

use App\Modulos\Inventario\Backend\Servicios\AvisosInventarioFuente;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\ServiceProvider;

/**
 * Proveedor de Inventario. Lo registra solo App\Providers\ModulosServiceProvider.
 * Campana de la barra superior: entradas por confirmar para el responsable de cada bodega.
 */
class InventarioProveedor extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(AvisosInventarioFuente::class, FuenteAvisos::ETIQUETA);
    }
}
