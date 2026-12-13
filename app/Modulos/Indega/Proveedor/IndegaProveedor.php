<?php

namespace App\Modulos\Indega\Proveedor;

use App\Modulos\Indega\Backend\Middleware\PersonalDePiso;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Facturacion\ServiciosBodegaServicio;
use App\Nucleo\Backend\Contratos\ServiciosFacturables;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

/**
 * INDEGA nativo: canal de tiempo real y middleware de la app de piso.
 * Lo registra ModulosServiceProvider (Providers/*ServiceProvider.php de cada módulo).
 */
class IndegaProveedor extends ServiceProvider
{
    public function register(): void
    {
        // Servicios de bodega con tarifa: entran a la prefactura de OpForce (Facturación › Lotes de prefactura).
        $this->app->tag(ServiciosBodegaServicio::class, ServiciosFacturables::ETIQUETA);
    }

    public function boot(): void
    {
        $this->app['router']->aliasMiddleware('indega.piso', PersonalDePiso::class);

        // Cambios de la operación de una bodega: el panel (indega-operar / clientes-indega) y su personal de piso.
        Broadcast::channel('indega.bodega.{bodega}', function ($user, $bodega) {
            // Auditoría 2026-12 (M17): el panel solo escucha las bodegas que tiene asignadas.
            if (($user->can('indega-operar') || $user->can('clientes-indega')) && Contexto::puedeVer($user, (int) $bodega)) {
                return true;
            }

            return Personal::where('USER_ID', $user->id)->where('BODE_ID', (int) $bodega)->where('PERS_ACTIVO', true)->exists();
        });
    }
}
