<?php

namespace App\Modulos\ControlFluvial\Proveedor;

use App\Modulos\ControlFluvial\Backend\Servicios\AvisosZonasFuente;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\ServiceProvider;

/**
 * Proveedor de Control fluvial. Lo registra solo App\Providers\ModulosServiceProvider.
 * Campana de la barra superior: zonas capturadas en campo que esperan aprobación.
 */
class ControlFluvialProveedor extends ServiceProvider
{
    public function register(): void
    {
        $this->app->tag(AvisosZonasFuente::class, FuenteAvisos::ETIQUETA);
    }
}
