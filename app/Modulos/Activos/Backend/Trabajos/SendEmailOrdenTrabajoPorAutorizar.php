<?php

namespace App\Modulos\Activos\Backend\Trabajos;

use App\Nucleo\Bases\Job;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Log;
use Mail;

class SendEmailOrdenTrabajoPorAutorizar extends Job implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    private $ordentrabajo;

    private $emails;

    private $msg;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($ordentrabajo, $emails)
    {
        $this->ordentrabajo = $ordentrabajo;
        $this->emails = $emails;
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
        $emails = array_unique($this->emails ?? []);
        $view = 'nucleo.correos.info_ordentrabajo';
        $estado = 'por_autorizar';

        try {
            Mail::send($view, compact('ordentrabajo', 'estado'), function ($message) use ($ordentrabajo, $emails) {
                $message->subject('Orden de Trabajo '.$ordentrabajo->id_mask.' lista para autorizar');
                $message->to($emails);
                $this->msg = 'Orden de Trabajo '.$ordentrabajo->id_mask.' lista para autorizar: Correo enviado a '.implode(',', $emails).'.';
            });

            Log::info($this->msg);
        } catch (\Exception $e) {
            $this->logError('Error enviando correos ('.implode(',', $emails).') para orden de trabajo '.$ordentrabajo->ORTR_ID.'. Error: '.$e->getMessage());
            Log::error($e);
        }
    }
}
