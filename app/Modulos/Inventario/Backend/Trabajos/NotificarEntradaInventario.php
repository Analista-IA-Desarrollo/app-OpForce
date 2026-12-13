<?php

namespace App\Modulos\Inventario\Backend\Trabajos;

use App\Nucleo\Bases\Job;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Log;
use Mail;

/**
 * Correo de una entrada de inventario (por autorizar, confirmada o rechazada).
 * Cada aviso solo define su plantilla y sus textos.
 */
abstract class NotificarEntradaInventario extends Job implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    protected $entradaInventario;

    protected $emails;

    protected $msg;

    public function __construct($entradaInventario, $emails)
    {
        $this->entradaInventario = $entradaInventario;
        $this->emails = $emails;
        $this->onQueue('emails');
    }

    /** Estado que muestra la plantilla nucleo.correos.info_entradainventario: por_autorizar | confirmada | rechazada. */
    abstract protected function estado(): string;

    /** Asunto del correo. */
    abstract protected function asunto(int|string $id): string;

    /** Texto que queda en el log al enviarlo. */
    abstract protected function registro(int|string $id): string;

    public function handle()
    {
        $entradaInventario = $this->entradaInventario;
        $emails = array_unique($this->emails ?? []);

        try {
            Mail::send('nucleo.correos.info_entradainventario', ['entradaInventario' => $entradaInventario, 'estado' => $this->estado()], function ($message) use ($entradaInventario, $emails) {
                $message->subject($this->asunto($entradaInventario->INVE_ID));
                $message->to($emails);
                $this->msg = $this->registro($entradaInventario->INVE_ID).': Correo enviado a '.implode(',', $emails).'.';
            });

            Log::info($this->msg);
        } catch (\Exception $e) {
            $this->logError('Error enviando correos ('.implode(',', $emails).') para entrada de inventario '.$entradaInventario->INVE_ID.'. Error: '.$e->getMessage());
            Log::error($e);
        }
    }
}
