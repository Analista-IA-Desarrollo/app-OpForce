<?php

namespace App\Modulos\Mantenimiento\Proveedor;

use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvialIndisponibilidad;
use App\Modulos\Mantenimiento\Backend\Eventos\Escuchas\ChecklistMontacargasFinalizado;
use App\Modulos\Mantenimiento\Backend\Eventos\Observadores\CorrectivosObserver;
use App\Modulos\Mantenimiento\Backend\Eventos\Observadores\LecturasObserver;
use App\Modulos\Mantenimiento\Backend\Eventos\Observadores\TramiteFaseObserver;
use App\Modulos\Mantenimiento\Backend\Eventos\Observadores\VehiculoObserver;
use App\Modulos\Mantenimiento\Backend\Servicios\AvisosMantenimientoFuente;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Commands\ImportarEquipos;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Commands\SincronizarLecturas;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\EquiposOperacion;
use App\Modulos\Tramites\Backend\Eventos\TramiteRadicadoFinish;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicadoHistoricoFase;
use App\Modulos\Transporte\Backend\Modelos\Incidente;
use App\Modulos\Transporte\Backend\Modelos\Vehiculo;
use App\Nucleo\Backend\Contratos\EquiposMantenimiento;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

/**
 * Mantenimiento · fuentes de uso (M2). Lo carga ModulosServiceProvider (Providers/*ServiceProvider.php).
 * Engancha la operación (Fluvial, Transporte, Agrícola, Trámites) al maestro de mantenimiento
 * y registra los comandos mantenimiento:importar-equipos y mantenimiento:sincronizar-lecturas.
 * También entrega sus equipos a la operación por el contrato del Núcleo EquiposMantenimiento.
 */
class MantenimientoProveedor extends ServiceProvider
{
    public function register(): void
    {
        // Campana: mantenimientos por pedir a compras (responsables, compras y mantenimiento)
        $this->app->tag(AvisosMantenimientoFuente::class, FuenteAvisos::ETIQUETA);
        // Equipos de la operación (Indega › Gestión de equipos) frente al maestro de mantenimiento.
        $this->app->singleton(EquiposMantenimiento::class, EquiposOperacion::class);
    }

    public function boot(): void
    {
        foreach (array_keys(LecturasObserver::FUENTES) as $modelo) {
            $modelo::observe(LecturasObserver::class);
        }
        Incidente::observe(CorrectivosObserver::class);
        TiempoFluvialIndisponibilidad::observe(CorrectivosObserver::class);
        Vehiculo::observe(VehiculoObserver::class);
        TramiteRadicadoHistoricoFase::observe(TramiteFaseObserver::class);
        Event::listen(TramiteRadicadoFinish::class, ChecklistMontacargasFinalizado::class);

        if ($this->app->runningInConsole()) {
            $this->commands([ImportarEquipos::class, SincronizarLecturas::class]);
        }
    }
}
