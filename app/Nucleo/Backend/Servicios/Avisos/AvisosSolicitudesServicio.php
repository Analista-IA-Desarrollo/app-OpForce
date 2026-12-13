<?php

namespace App\Nucleo\Backend\Servicios\Avisos;

use App\Models\User;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Junta lo que cada bandeja de solicitudes (FuenteAvisos) le tiene a la persona para la campana de la barra superior.
 * Si una fuente falla, se registra y se sigue con las demás. Se guarda unos segundos en caché por persona.
 */
class AvisosSolicitudesServicio
{
    public const MAXIMO = 40;

    public static function clave(int $userId): string
    {
        return "avisos:solicitudes:$userId";
    }

    public static function olvidar(int $userId): void
    {
        Cache::forget(self::clave($userId));
    }

    /** @return array<int, array> los avisos de todas las bandejas, los más recientes primero */
    public static function para(?User $u): array
    {
        if (! $u) {
            return [];
        }

        return Cache::remember(self::clave($u->id), 45, function () use ($u) {
            $out = [];
            foreach (app()->tagged(FuenteAvisos::ETIQUETA) as $fuente) {
                try {
                    foreach ($fuente->avisos($u) as $a) {
                        $out[] = $a + ['nivel' => 'normal', 'fecha' => null, 'origen' => 'solicitud'];
                    }
                } catch (\Throwable $e) {
                    Log::warning('Avisos de solicitudes', ['fuente' => $fuente::class, 'usuario' => $u->id, 'error' => $e->getMessage()]);
                }
            }
            usort($out, fn ($a, $b) => [($b['nivel'] === 'alto'), (string) $b['fecha']] <=> [($a['nivel'] === 'alto'), (string) $a['fecha']]);

            return array_slice($out, 0, self::MAXIMO);
        });
    }
}
