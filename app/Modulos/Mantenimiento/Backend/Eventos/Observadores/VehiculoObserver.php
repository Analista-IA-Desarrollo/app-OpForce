<?php

namespace App\Modulos\Mantenimiento\Backend\Eventos\Observadores;

use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Fuentes;
use App\Modulos\Transporte\Backend\Modelos\Preoperacional;
use App\Modulos\Transporte\Backend\Modelos\Tanqueo;
use App\Modulos\Transporte\Backend\Modelos\Vehiculo;
use Illuminate\Support\Facades\DB;

/**
 * VEHICULOS.ACFI_ID ↔ MTTO_ALIAS (VEHICULO, VEHI_ID): al enlazar un vehículo con su equipo
 * se guarda el alias y se cargan sus lecturas de tanqueos y reportes de ruta.
 */
class VehiculoObserver
{
    public function saved(Vehiculo $v): void
    {
        if (! $v->wasChanged('ACFI_ID') && ! $v->wasRecentlyCreated) {
            return;
        }
        Fuentes::seguro('enlace vehículo #'.$v->VEHI_ID, function () use ($v) {
            if ($v->ACFI_ID) {
                EquiposServicio::enlazar('VEHICULO', (string) $v->VEHI_ID, (int) $v->ACFI_ID);
            } else {
                DB::table('MTTO_ALIAS')->where('MTAL_ORIGEN', 'VEHICULO')->where('MTAL_VALOR', (string) $v->VEHI_ID)->delete();
            }
        });
        // Lecturas del vehículo con el (nuevo) equipo; las del equipo anterior se mueven.
        foreach (Tanqueo::where('VEHI_ID', $v->VEHI_ID)->get() as $t) {
            Fuentes::tanqueo($t);
        }
        foreach (Preoperacional::where('VEHI_ID', $v->VEHI_ID)->get() as $p) {
            Fuentes::preoperacional($p);
        }
    }
}
