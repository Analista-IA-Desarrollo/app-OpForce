<?php

namespace App\Modulos\{Modulo}\Proveedor;

use Illuminate\Support\ServiceProvider;

/**
 * Proveedor de {Modulo}. Lo registra solo App\Providers\ModulosServiceProvider.
 * Rutas, vistas ({modulo}::), migraciones y comandos ya se cargan sin hacer nada aquí.
 * Úselo para canales de broadcast, observers, listeners o middleware propios.
 */
class {Modulo}Proveedor extends ServiceProvider
{
    public function boot(): void
    {
        //
    }
}
