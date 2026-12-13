<?php

namespace App\Modulos\Mantenimiento\Backend\Correos;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Correo diario de mantenimiento: vencidos, próximos, OT creadas hoy y documentos por vencer. */
class ResumenDiarioMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array  $resumen  Alertas::resumen()
     * @param  array  $otsNuevas  Programador::generarOts()['creadas'] de este destinatario
     */
    public function __construct(public array $resumen, public array $otsNuevas = [], public ?string $nombre = null) {}

    public function build()
    {
        $v = $this->resumen['conteos']['VENCIDO'] ?? 0;
        $p = $this->resumen['conteos']['PROXIMO'] ?? 0;
        $asunto = 'Mantenimiento: '.$v.' vencido'.($v === 1 ? '' : 's').', '.$p.' próximo'.($p === 1 ? '' : 's')
            .($this->otsNuevas ? ' · '.count($this->otsNuevas).' OT nueva'.(count($this->otsNuevas) === 1 ? '' : 's') : '');

        return $this->subject($asunto)->view('mantenimiento::correos.resumen-diario', [
            'r' => $this->resumen, 'nuevas' => $this->otsNuevas, 'nombre' => $this->nombre,
            'url' => url('mantenimiento'), 'urlOt' => fn ($id) => url('mantenimiento/ordenes/'.$id),
        ]);
    }
}
