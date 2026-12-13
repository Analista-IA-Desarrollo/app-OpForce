<?php

namespace App\Modulos\Compras\Backend\Trabajos;

use App\Modulos\Compras\Backend\Modelos\EnvioSap;
use App\Modulos\Compras\Backend\Servicios\EnviosSapServicio;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Envía una orden de compra a SAP en segundo plano, con reintentos si SAP no responde. */
class EnviarOrdenSap implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries;

    public function __construct(public int $envioId)
    {
        $this->tries = max(1, config('sap.intentos', 3));
    }

    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(): void
    {
        $envio = EnvioSap::find($this->envioId);
        if ($envio && $envio->SAPE_ESTADO !== 'enviado') {
            EnviosSapServicio::enviar($envio, relanzar: $this->attempts() < $this->tries);
        }
    }
}
