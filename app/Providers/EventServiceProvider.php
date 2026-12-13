<?php

namespace App\Providers;

use App\Modulos\Facturacion\Backend\Eventos\Escuchas\PrefacturaCheckApuntamientos;
use App\Modulos\Facturacion\Backend\Eventos\Escuchas\PrefacturarApuntamientos;
use App\Modulos\Facturacion\Backend\Eventos\Escuchas\PrefacturaSendEmailCliente;
use App\Modulos\Facturacion\Backend\Eventos\PrefacturaCreated;
use App\Modulos\Facturacion\Backend\Eventos\PrefacturaCreating;
use App\Modulos\Facturacion\Backend\Eventos\PrefacturaEnabled;
use App\Modulos\Tramites\Backend\Eventos\Escuchas\TramiteRadicadoFinishSendEmail;
use App\Modulos\Tramites\Backend\Eventos\TramiteRadicadoFinish;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        PrefacturaCreating::class => [
            PrefacturaCheckApuntamientos::class,
        ],
        PrefacturaCreated::class => [
            PrefacturarApuntamientos::class,
        ],
        PrefacturaEnabled::class => [
            PrefacturaSendEmailCliente::class,
        ],
        TramiteRadicadoFinish::class => [
            TramiteRadicadoFinishSendEmail::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();
    }
}
