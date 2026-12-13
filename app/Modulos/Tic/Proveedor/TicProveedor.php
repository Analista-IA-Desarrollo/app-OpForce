<?php

namespace App\Modulos\Tic\Proveedor;

use App\Modulos\Tic\Backend\Eventos\Escuchas\AvisosMesaEscucha;
use App\Modulos\Tic\Backend\Servicios\Soporte\AvisosCasosFuente;
use App\Modulos\Tic\Backend\Servicios\Soporte\AvisosMisCasosFuente;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Proveedor de Tic. Lo registra solo App\Providers\ModulosServiceProvider.
 * Rutas, vistas (tic::), migraciones y comandos ya se cargan sin hacer nada aquí.
 * Activa los correos de la mesa de ayuda (fase 3, §4.1): caso nuevo, asignado, resuelto, cerrado, reabierto, cambio de
 * estado, adjuntos y comentarios. Respetan la configuración «notificaciones» (TIC_CONFIGURACION) y salen por la cola.
 */
class TicProveedor extends ServiceProvider
{
    public function register(): void
    {
        // Campana de la barra superior: casos nuevos para el equipo y casos asignados a cada técnico.
        $this->app->tag(AvisosCasosFuente::class, FuenteAvisos::ETIQUETA);
        // Y a quien pidió el soporte: «TI respondió tu caso» y «Tu caso quedó resuelto».
        $this->app->tag(AvisosMisCasosFuente::class, FuenteAvisos::ETIQUETA);
    }

    public function boot(): void
    {
        Event::subscribe(AvisosMesaEscucha::class);
    }
}
