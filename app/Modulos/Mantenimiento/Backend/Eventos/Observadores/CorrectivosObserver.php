<?php

namespace App\Modulos\Mantenimiento\Backend\Eventos\Observadores;

use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvialIndisponibilidad;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Fuentes;
use App\Modulos\Transporte\Backend\Modelos\Incidente;
use Illuminate\Database\Eloquent\Model;

/**
 * Crea la OT del equipo cuando la operación reporta un daño:
 *  - Incidente de transporte mecánico (DAÑO MECANICO, FALLA DE FRENOS, PINCHAZO) o choque/colisión/
 *    volcamiento/incendio no LEVE → OT CORRECTIVO del vehículo (ORTR_ORIGEN INCIDENTE).
 *  - Indisponibilidad fluvial MTTO_CORR/MTTO_PREV → OT CORRECTIVO/PREVENTIVO de la embarcación
 *    (ORTR_ORIGEN INDISPONIBILIDAD) y estado EN MANTENIMIENTO.
 * Una sola OT por registro de origen (idempotente). Nunca interrumpe el guardado.
 */
class CorrectivosObserver
{
    public function saved(Model $m): void
    {
        if ($m instanceof Incidente) {
            Fuentes::incidente($m);
        } elseif ($m instanceof TiempoFluvialIndisponibilidad) {
            Fuentes::indisponibilidad($m);
        }
    }
}
