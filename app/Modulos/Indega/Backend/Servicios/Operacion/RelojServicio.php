<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use Illuminate\Support\Carbon;

/**
 * Cronómetro del marbete (port de armador-stats.ts). Todo en milisegundos y CALCULADO desde datos
 * fijos (inicio, pausas), nunca sumando de a segundo: no se desfasa al recargar ni va a negativo.
 *
 *   tiempo efectivo = (fin − inicio) − almuerzo que cayó dentro − pausas descontadas
 *
 * Una pausa con motivo descuenta como máximo los minutos permitidos; lo que se pase cuenta como
 * tiempo de trabajo del marbete (exceso).
 *
 * $alm = ['inicio' => 'HH:MM'|null, 'duracionMin' => int]
 */
final class RelojServicio
{
    /** Ventanas de almuerzo [ini, fin] (ms) de cada día entre $a y $b (máx. 4 días). */
    public static function ventanasAlmuerzo(int $a, int $b, array $alm): array
    {
        if (empty($alm['inicio']) || empty($alm['duracionMin']) || ! preg_match('/^(\d{1,2}):(\d{2})$/', $alm['inicio'], $m)) {
            return [];
        }
        $out = [];
        $d = self::fecha($a)->startOfDay();
        for ($i = 0; $i < 4 && $d->getTimestampMs() <= $b; $i++) {
            $ini = $d->copy()->setTime((int) $m[1], (int) $m[2]);
            $out[] = [$ini->getTimestampMs(), $ini->getTimestampMs() + (int) $alm['duracionMin'] * 60000];
            $d->addDay();
        }

        return $out;
    }

    /** Cuántos ms del intervalo [a, b] caen dentro del almuerzo. */
    public static function almuerzoSolapadoMs(int $a, int $b, array $alm): int
    {
        if ($b <= $a) {
            return 0;
        }
        $total = 0;
        foreach (self::ventanasAlmuerzo($a, $b, $alm) as [$ini, $fin]) {
            $total += max(0, min($b, $fin) - max($a, $ini));
        }

        return $total;
    }

    public static function enAlmuerzo(int $t, array $alm): bool
    {
        foreach (self::ventanasAlmuerzo($t, $t, $alm) as [$ini, $fin]) {
            if ($t >= $ini && $t < $fin) {
                return true;
            }
        }

        return false;
    }

    /** Duración "limpia" de una pausa: sin el almuerzo (para no restarlo dos veces). */
    public static function duracionPausaMs(int $desde, int $hasta, array $alm): int
    {
        return max(0, $hasta - $desde - self::almuerzoSolapadoMs($desde, $hasta, $alm));
    }

    /** Cierra una pausa: [ms, descontadaMs, excesoMs]. */
    public static function cerrarPausa(int $desde, int $hasta, array $alm, ?int $limiteMin): array
    {
        $ms = self::duracionPausaMs($desde, $hasta, $alm);
        $descontada = $limiteMin ? min($ms, $limiteMin * 60000) : $ms;

        return ['ms' => $ms, 'descontadaMs' => $descontada, 'excesoMs' => $ms - $descontada];
    }

    /**
     * Tiempo efectivo hasta $now.
     * $r = ['startedAt' => ms, 'pauseMs' => ms cerradas, 'pausedAt' => ms|null, 'pausaLimiteMin' => int|null]
     */
    public static function tiempoEfectivoMs(array $r, int $now, array $alm): int
    {
        if (empty($r['startedAt'])) {
            return 0;
        }
        $bruto = max(0, $now - $r['startedAt']);
        $almuerzo = self::almuerzoSolapadoMs($r['startedAt'], $now, $alm);
        $abierta = 0;
        if (! empty($r['pausedAt'])) {
            $dur = self::duracionPausaMs($r['pausedAt'], $now, $alm);
            $abierta = ! empty($r['pausaLimiteMin']) ? min($dur, $r['pausaLimiteMin'] * 60000) : $dur;
        }

        return max(0, $bruto - $almuerzo - (int) ($r['pauseMs'] ?? 0) - $abierta);
    }

    /** Tiempo NO productivo total al cerrar (pausas + almuerzo): se guarda en MARB_PAUSAMS. */
    public static function tiempoNoProductivoMs(array $r, int $fin, array $alm): int
    {
        return max(0, $fin - $r['startedAt']) - self::tiempoEfectivoMs($r, $fin, $alm);
    }

    /** Epoch ms → fecha en la zona horaria de la aplicación (así se guarda bien en la base). */
    public static function fecha(int $ms): Carbon
    {
        return Carbon::createFromTimestampMs($ms, config('app.timezone'));
    }

    public static function ahoraMs(): int
    {
        return (int) floor(microtime(true) * 1000);
    }
}
