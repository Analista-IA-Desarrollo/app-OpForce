<?php

namespace App\Modulos\Transporte\Proveedor;

use App\Modulos\Transporte\Backend\Servicios\CargueT2\PlanCargueT2Transporte;
use App\Nucleo\Backend\Contratos\PlanCargueT2;
use Illuminate\Support\ServiceProvider;

/** Transporte entrega el plan del Cargue T2 al Núcleo (lo usa Indega para ordenar la cola). */
class TransporteProveedor extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PlanCargueT2::class, PlanCargueT2Transporte::class);
    }
}
