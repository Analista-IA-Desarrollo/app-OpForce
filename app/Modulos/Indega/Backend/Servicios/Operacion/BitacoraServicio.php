<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Bitacora as Registro;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use Illuminate\Support\Facades\Log;

/**
 * Registra lo que pasa en la operación (port de logActivity). Nunca hace fallar la acción
 * principal: si no se puede escribir, solo queda en el log.
 */
final class BitacoraServicio
{
    public static function registrar(int $bodega, string $tipo, string $mensaje, array $extra = [], ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        try {
            Registro::create([
                'BODE_ID' => $bodega,
                'BITA_TIPO' => $tipo,
                'BITA_MENSAJE' => mb_substr($mensaje, 0, 500),
                'BITA_FAMILIA' => $extra['familia'] ?? null,
                'PERS_ID' => $extra['persona'] ?? null,
                'BITA_PERSONA' => $extra['personaNombre'] ?? null,
                'BITA_CANTIDAD' => isset($extra['cantidad']) ? (int) round($extra['cantidad']) : null,
                'BITA_ACTOR' => $actor->usuario,
                'BITA_ACTORNOMBRE' => $actor->nombre,
                'BITA_FECHA' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('INDEGA bitácora: '.$e->getMessage());
        }
    }
}
