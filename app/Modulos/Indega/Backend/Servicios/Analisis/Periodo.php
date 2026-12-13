<?php

namespace App\Modulos\Indega\Backend\Servicios\Analisis;

/**
 * Periodos de análisis y cortes de día/hora en la hora de la bodega (port de `resolverPeriodo`,
 * `periodoAnterior` y `fmtFecha` de analitica-core.ts). Lógica pura: no toca la base de datos.
 *
 * Un periodo es un arreglo {id, etiqueta, desde (ms), hasta (ms), soloTurno, porHora}.
 *  - «turno» filtra por marbetes NO archivados (la jornada en curso), no por fechas.
 *  - Todos los cortes («hoy», inicio de día, hora en punto) se calculan en America/Bogota, como
 *    hacía el navegador en la app original.
 */
final class Periodo
{
    const DIA = 86400000;

    const ZONA = 'America/Bogota';

    const IDS = ['turno', 'hoy', 'ayer', '7d', '30d', '90d', 'rango'];

    const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sept', 'oct', 'nov', 'dic'];

    const DIAS_CORTOS = ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'];

    /**
     * @param  int|null  $jornadaInicio  BODE_JORNADAINICIO en ms (para «turno»)
     * @param  array{0:?int,1:?int}|null  $rango  [desde, hasta] en ms (cualquier hora del día) para «rango»
     */
    public static function resolver(string $id, int $ahora, ?int $jornadaInicio = null, ?array $rango = null, string $zona = self::ZONA): array
    {
        $hoy = self::inicioDia($ahora, $zona);
        $f = fn (int $t) => self::fmtFecha($t, $zona);
        $p = match ($id) {
            'turno' => ['id' => 'turno', 'etiqueta' => 'Turno actual', 'desde' => $jornadaInicio ?: $hoy, 'hasta' => $ahora, 'soloTurno' => true],
            'hoy' => ['id' => 'hoy', 'etiqueta' => 'Hoy · '.$f($ahora), 'desde' => $hoy, 'hasta' => $ahora],
            'ayer' => ['id' => 'ayer', 'etiqueta' => 'Ayer · '.$f($hoy - self::DIA), 'desde' => $hoy - self::DIA, 'hasta' => $hoy - 1],
            '7d' => ['id' => '7d', 'etiqueta' => $f($hoy - 6 * self::DIA).' – '.$f($ahora), 'desde' => $hoy - 6 * self::DIA, 'hasta' => $ahora],
            '30d' => ['id' => '30d', 'etiqueta' => $f($hoy - 29 * self::DIA).' – '.$f($ahora), 'desde' => $hoy - 29 * self::DIA, 'hasta' => $ahora],
            '90d' => ['id' => '90d', 'etiqueta' => $f($hoy - 89 * self::DIA).' – '.$f($ahora), 'desde' => $hoy - 89 * self::DIA, 'hasta' => $ahora],
            'rango' => (function () use ($rango, $hoy, $ahora, $zona, $f) {
                $d = $rango[0] ?? null;
                $h = $rango[1] ?? null;
                if ($d === null || $h === null) {
                    // Por defecto, los últimos 7 días.
                    [$d, $h] = [$hoy - 6 * self::DIA, $ahora];
                }
                if ($d > $h) {
                    [$d, $h] = [$h, $d];
                }
                $desde = self::inicioDia($d, $zona);
                $hasta = self::inicioDia($h, $zona) + self::DIA - 1;

                return ['id' => 'rango', 'etiqueta' => $f($desde).' – '.$f($hasta), 'desde' => $desde, 'hasta' => min($hasta, $ahora)];
            })(),
            default => throw new \InvalidArgumentException("Periodo no válido: {$id}"),
        };

        return self::completar($p);
    }

    /** El periodo inmediatamente anterior y de la misma duración (para comparar). */
    public static function anterior(array $p, string $zona = self::ZONA): array
    {
        if ($p['id'] === 'turno' || $p['id'] === 'hoy') {
            // Mismo tramo de horas, un día antes (un día a medias contra el día anterior completo no sería justo).
            return self::completar(['id' => 'rango', 'etiqueta' => $p['id'] === 'turno' ? 'Mismo horario, ayer' : 'Ayer a esta misma hora',
                'desde' => $p['desde'] - self::DIA, 'hasta' => $p['hasta'] - self::DIA]);
        }
        $len = $p['hasta'] - $p['desde'] + 1;

        return self::completar(['id' => 'rango', 'etiqueta' => self::fmtFecha($p['desde'] - $len, $zona).' – '.self::fmtFecha($p['desde'] - 1, $zona),
            'desde' => $p['desde'] - $len, 'hasta' => $p['desde'] - 1]);
    }

    /** Agrega soloTurno y porHora (la serie va por hora si el periodo dura 1,5 días o menos). */
    public static function completar(array $p): array
    {
        $p['soloTurno'] = (bool) ($p['soloTurno'] ?? false);
        $p['porHora'] = ($p['hasta'] - $p['desde']) <= 1.5 * self::DIA;

        return $p;
    }

    // ─── Cortes en la hora de la bodega ─────────────────────────────────────

    private static array $zonas = [];

    private static function tz(string $zona): \DateTimeZone
    {
        return self::$zonas[$zona] ??= new \DateTimeZone($zona);
    }

    public static function fecha(int $ms, string $zona = self::ZONA): \DateTimeImmutable
    {
        return (new \DateTimeImmutable('@'.intdiv($ms - (($ms % 1000 + 1000) % 1000), 1000)))->setTimezone(self::tz($zona));
    }

    /** Medianoche local del día de $ms. */
    public static function inicioDia(int $ms, string $zona = self::ZONA): int
    {
        return self::fecha($ms, $zona)->setTime(0, 0)->getTimestamp() * 1000;
    }

    /** Hora en punto local de $ms. */
    public static function inicioHora(int $ms, string $zona = self::ZONA): int
    {
        $d = self::fecha($ms, $zona);

        return $d->setTime((int) $d->format('G'), 0)->getTimestamp() * 1000;
    }

    /** 0 = lunes … 6 = domingo (como `(getDay()+6)%7`). */
    public static function diaSemana(int $ms, string $zona = self::ZONA): int
    {
        return ((int) self::fecha($ms, $zona)->format('w') + 6) % 7;
    }

    public static function hora(int $ms, string $zona = self::ZONA): int
    {
        return (int) self::fecha($ms, $zona)->format('G');
    }

    /** «27 nov» (toLocaleDateString es-CO, day 2-digit, month short). */
    public static function fmtFecha(int $ms, string $zona = self::ZONA): string
    {
        $d = self::fecha($ms, $zona);

        return $d->format('d').' '.self::MESES[(int) $d->format('n') - 1];
    }

    /** «8 p. m.» (toLocaleTimeString es-CO, hour numeric). */
    public static function fmtHora(int $ms, string $zona = self::ZONA): string
    {
        $d = self::fecha($ms, $zona);

        return $d->format('g').' '.((int) $d->format('G') < 12 ? 'a. m.' : 'p. m.');
    }

    /** «27 nov, 08:15 p. m.» (es-CO con día, mes corto, hora y minutos). */
    public static function fmtFechaHora(?int $ms, string $zona = self::ZONA): string
    {
        if (! $ms) {
            return '—';
        }
        $d = self::fecha($ms, $zona);

        return self::fmtFecha($ms, $zona).', '.$d->format('h:i').' '.((int) $d->format('G') < 12 ? 'a. m.' : 'p. m.');
    }

    /** «jue, 26 nov» (weekday short, dd mmm). */
    public static function fmtDiaSemana(int $ms, string $zona = self::ZONA): string
    {
        return self::DIAS_CORTOS[(int) self::fecha($ms, $zona)->format('w')].', '.self::fmtFecha($ms, $zona);
    }

    /** «08:15 p. m.» (hour 2-digit, minute 2-digit). */
    public static function fmtHoraMinuto(int $ms, string $zona = self::ZONA): string
    {
        $d = self::fecha($ms, $zona);

        return $d->format('h:i').' '.((int) $d->format('G') < 12 ? 'a. m.' : 'p. m.');
    }

    /** «YYYY-MM-DD» local → ms de su medianoche (null si no es una fecha válida). */
    public static function msDeFecha(?string $ymd, string $zona = self::ZONA): ?int
    {
        if (! $ymd || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) {
            return null;
        }
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $ymd, self::tz($zona));

        return $d ? $d->getTimestamp() * 1000 : null;
    }
}
