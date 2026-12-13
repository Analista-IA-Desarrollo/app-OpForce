<?php

namespace App\Modulos\Tramites\Backend\Correos;

use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TramiteRadicadoFinishedMail extends Mailable
{
    use SerializesModels;

    public $datosAlert;

    /**
     * Create a new message instance.
     */
    public function __construct(public TramiteRadicado $tramRadicado, protected $pdfPath)
    {
        // Datos con alerta
        $this->datosAlert = $this->tramRadicado->tramitesdatos
            ->whereIn('TRDA_VALOR', ['X', 'No Cumple', 'Se evidencian fugas']);
        // Si se encuentran datos, se carga la relación.
        if ($this->datosAlert->isNotEmpty()) {
            $this->datosAlert->load('tramitecampo');
        }
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tramite Radicado finalizado: '.$this->tramRadicado->getKey().$this->tramRadicado->tercero->TERC_IDENTIFICACION,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'nucleo.correos.info_tramite_radicado_finalizado',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromPath($this->pdfPath)
                ->withMime('application/pdf'),
        ];
    }
}
