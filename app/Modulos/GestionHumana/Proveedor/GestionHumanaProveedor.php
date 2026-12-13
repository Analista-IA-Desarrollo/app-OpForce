<?php

namespace App\Modulos\GestionHumana\Proveedor;

use App\Modulos\GestionHumana\Backend\Eventos\Escuchas\CasosUsuarioEscucha;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Proveedor de Gestión Humana. Lo registra solo App\Providers\ModulosServiceProvider.
 * Rutas, vistas (gestion-humana::), migraciones y comandos ya se cargan sin hacer nada aquí.
 * Escucha los eventos de la mesa de ayuda de TI (CasoResuelto, CasoCerrado) para aplicar en la persona el efecto de
 * sus solicitudes de usuario (ingreso o retiro).
 */
class GestionHumanaProveedor extends ServiceProvider
{
    public function boot(): void
    {
        Event::subscribe(CasosUsuarioEscucha::class);
    }
}
