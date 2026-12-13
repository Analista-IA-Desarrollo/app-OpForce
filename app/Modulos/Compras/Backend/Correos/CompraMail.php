<?php

namespace App\Modulos\Compras\Backend\Correos;

use App\Modulos\Compras\Backend\Modelos\Solicitud;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Correos del módulo de compras: nueva solicitud (a analistas) y respuestas al solicitante. */
class CompraMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Solicitud $s, public string $tipo, public ?string $estado, public ?string $texto, public string $asunto) {}

    public function build()
    {
        return $this->subject($this->asunto)->view('compras::mail.compra', [
            's' => $this->s, 'tipo' => $this->tipo, 'estado' => $this->estado, 'texto' => $this->texto,
            'url' => route('compras.solicitudes.show', $this->s->SOLI_ID),
        ]);
    }
}
