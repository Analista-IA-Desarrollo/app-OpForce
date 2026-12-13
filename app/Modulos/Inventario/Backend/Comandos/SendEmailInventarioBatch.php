<?php

namespace App\Modulos\Inventario\Backend\Comandos;

use App\Modulos\Inventario\Backend\Trabajos\SendEmailInventarioBatch as SendEmailInventarioBatchJob;
use Illuminate\Console\Command;

class SendEmailInventarioBatch extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventario:send-batch-emails';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Envía correo a compras con reporte en Excel de Inventarios cargados por lotes.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Ejecutar el job directamente para el comando programado
        $job = new SendEmailInventarioBatchJob;
        $job->handle();
        $this->info('Batch email processed successfully');
    }
}
