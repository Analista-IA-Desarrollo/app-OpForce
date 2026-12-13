<?php

namespace App\Modulos\Cartera\Backend\Correos;

use App\Modulos\Cartera\Backend\Servicios\EstadoCuentaServicio;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Estado de cuenta de cartera enviado al cliente, con el PDF (y opcionalmente el Excel) adjunto. */
class EstadoCuentaCorreo extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public array $e, public string $mensaje, public string $pdf, public ?string $xlsx = null, public ?string $responderA = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Estado de cuenta '.$this->e['empresa']['razonSocial'].' · corte '.$this->e['kpis']['fechaCorteCorta'],
            replyTo: $this->responderA ? [$this->responderA] : [],
        );
    }

    public function content(): Content
    {
        return new Content(view: 'cartera::correo.estado-cuenta');
    }

    public function attachments(): array
    {
        $n = EstadoCuentaServicio::nombreArchivo($this->e, 'pdf');
        $a = [Attachment::fromData(fn () => $this->pdf, $n)->withMime('application/pdf')];
        if ($this->xlsx) {
            $a[] = Attachment::fromData(fn () => $this->xlsx, substr($n, 0, -3).'xlsx')->withMime('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        }

        return $a;
    }
}
