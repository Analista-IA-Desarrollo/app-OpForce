<?php

namespace App\Modulos\Indega\Backend\Servicios\Apoyo;

use App\Modulos\Indega\Backend\Eventos\OperacionActualizada;
use Illuminate\Support\Facades\Log;

/**
 * Avisa a las pantallas que algo cambió. Si Reverb no está disponible no rompe nada:
 * las pantallas además refrescan solas cada pocos segundos.
 */
final class TiempoReal
{
    public static function avisar(int $bodega, string $tipo, array $datos = []): void
    {
        if (config('broadcasting.default') === 'null') {
            return;
        }
        try {
            event(new OperacionActualizada($bodega, $tipo, $datos));
        } catch (\Throwable $e) {
            Log::info('INDEGA tiempo real no disponible: '.$e->getMessage());
        }
    }
}
