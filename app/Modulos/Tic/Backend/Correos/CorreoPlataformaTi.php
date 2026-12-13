<?php

namespace App\Modulos\Tic\Backend\Correos;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Correo genérico de la Plataforma TI (§4.1): asunto «[Plataforma TI] …», plantilla oscura con barra de tres colores
 * (tic::soporte.correos.layout), cuerpo en HTML ya armado y botón opcional. Lo envía CorreoTiServicio.
 */
class CorreoPlataformaTi extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $asuntoTi,
        public string $titulo,
        public string $cuerpo,
        public ?string $enlace = null,
        public string $enlaceTexto = 'Abrir la plataforma',
        public ?string $responderA = null,
        public ?string $nombreRemitente = null,
    ) {}

    public function envelope(): Envelope
    {
        $from = config('mail.from.address');

        return new Envelope(
            from: $from && $this->nombreRemitente ? new Address($from, $this->nombreRemitente) : null,
            subject: '[Plataforma TI] '.$this->asuntoTi,
            replyTo: $this->responderA ? [$this->responderA] : [],
        );
    }

    public function content(): Content
    {
        $ancho = 560;
        $cuerpo = $this->cuerpo;
        if (preg_match('/^<!--ancho:(\d+)-->/', $cuerpo, $m)) { // un cuerpo puede pedir un correo más ancho (informes con tablas)
            $ancho = min(900, (int) $m[1] ?: 560);
            $cuerpo = substr($cuerpo, strlen($m[0]));
        }

        return new Content(view: 'tic::soporte.correos.layout', with: [
            'titulo' => $this->titulo, 'cuerpo' => $cuerpo, 'ancho' => $ancho, 'enlace' => $this->enlace, 'enlaceTexto' => $this->enlaceTexto,
        ]);
    }
}
