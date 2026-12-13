<?php

namespace App\Modulos\Compras\Proveedor;

use App\Modulos\Compras\Backend\Servicios\AvisosComprasFuente;
use App\Modulos\Compras\Backend\Servicios\AvisosMisComprasFuente;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\ServiceProvider;

/**
 * Proveedor de Compras. Lo registra solo App\Providers\ModulosServiceProvider.
 * Campana de la barra superior: solicitudes de compra por atender para quien gestiona compras.
 */
class ComprasProveedor extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(AvisosComprasFuente::class, FuenteAvisos::ETIQUETA);
        // Y a quien pidió la compra: respuestas de compras, «va con el proveedor» y cuándo quedó completada o cancelada.
        $this->app->tag(AvisosMisComprasFuente::class, FuenteAvisos::ETIQUETA);
    }
}
