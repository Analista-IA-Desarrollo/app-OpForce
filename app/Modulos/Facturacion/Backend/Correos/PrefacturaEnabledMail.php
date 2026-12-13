<?php

namespace App\Modulos\Facturacion\Backend\Correos;

use App\Modulos\Facturacion\Backend\Modelos\Prefactura;
use App\Modulos\Portal\Backend\Modelos\ClienteToken;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PrefacturaEnabledMail extends Mailable
{
    use SerializesModels;

    public $token;

    /**
     * Create a new message instance.
     */
    public function __construct(public Prefactura $prefact, protected $pdfPath, protected $excelPath)
    {
        // Auditoría 2026-12: el token queda ligado a esta prefactura (antes, a cualquiera del cliente).
        $this->token = ClienteToken::generateToken($prefact->CLIE_ID, $prefact->PRFA_ID);
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Prefactura '.$this->prefact->PRFA_CODIGO.(isset($this->prefact->CLCO_ID) ? ' Contrato: '.$this->prefact->contrato->CLCO_CODIGO : '').' lista para aprobar',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'nucleo.correos.info_prefactura_aceptar',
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
            Attachment::fromPath($this->excelPath)
                ->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
        ];
    }
}
