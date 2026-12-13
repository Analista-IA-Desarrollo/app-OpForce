<?php

namespace App\Modulos\Tesoreria\Backend\Trabajos;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use App\Modulos\Tesoreria\Backend\Servicios\ImportadorServicio;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/** Importa en segundo plano un archivo grande de Tesorería. La pantalla de cargas muestra el avance (FICA_PROGRESO). */
class ProcesarCarga implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 900;

    public int $tries = 1;

    public function __construct(public int $cargaId) {}

    public function handle(ImportadorServicio $importador): void
    {
        $carga = Carga::find($this->cargaId);
        if (! $carga) {
            return;
        }
        try {
            $importador->importar($carga);
        } catch (Throwable $e) {
            // El importador ya dejó la carga en «error» con el mensaje para el usuario.
        }
    }
}
