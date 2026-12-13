<?php

namespace App\Modulos\Activos\Backend\Trabajos;

use App\Nucleo\Bases\Job;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Log;
use Mail;

class SendEmailOrdenTrabajoConfirmada extends Job implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    private $ordentrabajo;

    private $user;

    private $usersCompras;

    private $msg;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($ordentrabajo, $user, $usersCompras)
    {
        $this->ordentrabajo = $ordentrabajo;
        $this->user = $user;
        $this->usersCompras = $usersCompras;
        $this->onQueue('emails');
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $ordentrabajo = $this->ordentrabajo;
        $user = $this->user;
        $usersCompras = $this->usersCompras;
        $view = 'nucleo.correos.info_ordentrabajo';
        $estado = 'confirmada';

        try {
            Mail::send($view, compact('ordentrabajo', 'estado'), function ($message) use ($ordentrabajo, $user, $usersCompras) {
                // Asunto
                $message->subject('Orden de Trabajo '.$ordentrabajo->id_mask.' Confirmada');

                $to[] = $user->email;

                $cc = $usersCompras;
                $cco = [];

                $to = array_unique($to);
                $cc = array_unique($cc);
                $cco = array_unique($cco);

                if (! empty($to)) {
                    $message->to($to);
                }
                if (! empty($cc)) {
                    $message->cc($cc);
                }
                if (! empty($cco)) {
                    $message->bcc($cco);
                }

                $this->msg = 'Orden de Trabajo '.$ordentrabajo->id_mask.' confirmada: Correo enviado a '.implode(',', $to).', cc a '.implode(',', $cc).' y cco a '.implode(',', $cco);
            });

            Log::info($this->msg);
        } catch (\Exception $e) {
            $this->logError('Error enviando correo para orden de trabajo '.$ordentrabajo->ORTR_ID.'. Error: '.$e->getMessage());
            Log::error($e);
        }
    }
}
