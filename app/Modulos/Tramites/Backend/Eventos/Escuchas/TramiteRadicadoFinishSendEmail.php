<?php

namespace App\Modulos\Tramites\Backend\Eventos\Escuchas;

use App\Modulos\Tramites\Backend\Correos\TramiteRadicadoFinishedMail;
use App\Modulos\Tramites\Backend\Eventos\TramiteRadicadoFinish;
use App\Modulos\Tramites\Backend\Servicios\TramiteRadicadoPdfServicio;
use Exception;
use Log;
use Mail;

class TramiteRadicadoFinishSendEmail
{
    /**
     * @return void
     */
    public function handle(TramiteRadicadoFinish $event)
    {
        $tramRadicado = $event->model;
        $tramite = $tramRadicado->tramite;
        $existRisks = $tramRadicado
            ->tramitesdatos()
            ->whereIn('TRDA_VALOR', ['X', 'No Cumple', 'Se evidencian fugas'])
            ->exists();

        $correos = explode(',', str_replace(' ', '', $tramite->TRAM_CORREOSNOTIFICACION));

        if (! isset($tramite->TRAM_CORREOSNOTIFICACION) && $correos[0] === '') {
            Log::notice('No hay correos de notificación definidos para el trámite '.$tramite->getKey().'.');

            return;
        }

        if ($existRisks) {
            try {
                Log::info('Gestionando cierre de trámite radicado '.$tramRadicado->getKey().'.');

                $pdfService = new TramiteRadicadoPdfServicio;
                $pdfPath = $pdfService->save($tramRadicado);

                // Enviar correo
                Mail::to($correos)
                    ->send(new TramiteRadicadoFinishedMail($tramRadicado, $pdfPath));

            } catch (Exception $e) {
                Log::error('Error en TramiteRadicadoFinishSendEmail: '.$e->getMessage());
                throw $e;
            }
        }
    }
}
