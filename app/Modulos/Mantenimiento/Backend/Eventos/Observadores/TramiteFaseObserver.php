<?php

namespace App\Modulos\Mantenimiento\Backend\Eventos\Observadores;

use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Fuentes;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicadoHistoricoFase;

/**
 * Checklist de montacargas: cada vez que se guarda una fase del trámite (registro en
 * TRAMITESRADICADOS_HISTORICOFASES, después del commit de los datos) se leen los horómetros
 * (HOROMETROINICIO / PREO_HOROMETROFIN) y los ítems con X. Ver Fuentes::checklistMontacargas.
 */
class TramiteFaseObserver
{
    public function created(TramiteRadicadoHistoricoFase $h): void
    {
        if ($h->TRRA_ID) {
            Fuentes::checklistMontacargas((int) $h->TRRA_ID);
        }
    }
}
