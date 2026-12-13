<?php

namespace App\Modulos\Mantenimiento\Backend\Eventos\Escuchas;

use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Fuentes;
use App\Modulos\Tramites\Backend\Eventos\TramiteRadicadoFinish;

/**
 * Al finalizar un trámite radicado de checklist de montacargas: horómetro final y OT por ítems con X
 * (idempotente con TramiteFaseObserver; nunca lanza excepciones).
 */
class ChecklistMontacargasFinalizado
{
    public function handle(TramiteRadicadoFinish $event): void
    {
        if ($event->model?->TRRA_ID) {
            Fuentes::checklistMontacargas((int) $event->model->TRRA_ID);
        }
    }
}
