<?php

namespace App\Modulos\Inventario\Backend\Trabajos;

use App\Models\User;
use App\Modulos\Inventario\Backend\Correos\InventarioBatchMail;
use App\Modulos\Inventario\Backend\Modelos\Inventario;
use App\Modulos\Inventario\Backend\Servicios\InventarioBatchExcelServicio;
use App\Nucleo\Bases\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Log;
use Mail;

class SendEmailInventarioBatch extends Job implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct()
    {
        Log::info('SendEmailInventarioBatch: Iniciando...');
        $this->onQueue('emails');
    }

    public function handle(): void
    {

        // Construcción de Excel
        $excelService = new InventarioBatchExcelServicio;
        $excelPath = $excelService->build();

        // Si no hay archivo, salir
        if ($excelPath === null) {
            Log::info('SendEmailInventarioBatch: No hay datos.');

            return;
        }

        $inventarios = $excelService->getData();
        $emails = $this->getEmails($inventarios);

        try {
            // Enviar email con el archivo adjunto
            Mail::to($emails)
                ->send(new InventarioBatchMail($inventarios, $excelPath));

            // Marcar registros como notificados
            Inventario::withoutEvents(function () use ($inventarios) {
                $inventarios->pluck('INVE_ID')
                    ->chunk(500) // Procesar de 500 en 500
                    ->each(function ($chunkedIds) {
                        Inventario::whereIn('INVE_ID', $chunkedIds)
                            ->update(['INVE_FECHANOTIFICACION' => now()]);
                    });
            });

            Log::info('SendEmailInventarioBatch: Finalizado ('.$inventarios->count().')');
        } catch (\Exception $e) {
            $this->logError('Error enviando correos ('.implode(',', $emails).') para entrada de inventario por lotes. Error: '.$e->getMessage());
            Log::error($e);
        }

        // Limpiar archivo temporal
        $excelService->delete();
    }

    private function getEmails($model)
    {
        $emails = User::role(['compras', 'compras-admin'])->pluck('email')->toArray();
        // $cedulas = explode(',', $model->bodega->BODE_OBSERVACIONES);
        // $mailUsers = User::whereIn('cedula', $cedulas)->select('email')->get()->toArray();
        // $mailUserEmails = array_column($mailUsers, 'email');
        // $emailsCompras = array_merge($emailsCompras, $mailUserEmails);

        return $emails;
    }
}
