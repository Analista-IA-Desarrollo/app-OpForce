<?php

namespace App\Modulos\Indega\Backend\Servicios\Analisis;

/**
 * Jornadas del Historial (port de `agruparJornadas` y de la fila de jornada de mod-historial.tsx).
 * No hay tabla de jornadas con números: una jornada son los marbetes TERMINADOS que se archivaron
 * juntos (misma fecha de archivado); los del turno en curso forman la jornada «actual».
 * Lógica pura sobre filas livianas.
 *
 * Fila liviana: {id, clave, archived, startedAt, finishedAt, durationMs, pauseMs, unidades, incidencias, armadorName, zonaCode}
 */
final class Historial
{
    const TRAMOS = 12;

    /** Clave de jornada de un marbete terminado: archivedAt (ms) o, sin él, el día local de finishedAt. */
    public static function clave(array $m, string $zona = Periodo::ZONA): string
    {
        if (empty($m['archived'])) {
            return 'actual';
        }

        return ! empty($m['archivedAt']) ? (string) $m['archivedAt'] : 'dia:'.Periodo::fecha((int) $m['finishedAt'], $zona)->format('Y-m-d');
    }

    /** Agrupa y resume; orden por fin descendente. */
    public static function agrupar(array $filas, string $zona = Periodo::ZONA): array
    {
        $grupos = [];
        foreach ($filas as $m) {
            if (empty($m['finishedAt'])) {
                continue;
            }
            $grupos[$m['clave'] ?? self::clave($m, $zona)][] = $m;
        }
        $out = [];
        foreach ($grupos as $clave => $ms) {
            $out[] = self::resumir((string) $clave, $ms, $zona);
        }
        usort($out, fn ($x, $y) => $y['fin'] <=> $x['fin']);

        return $out;
    }

    /** Números de una jornada (los mismos de la fila del Historial). */
    public static function resumir(string $clave, array $ms, string $zona = Periodo::ZONA): array
    {
        $inicio = min(array_map(fn ($m) => ($m['startedAt'] ?? null) ?: $m['finishedAt'], $ms));
        $fin = max(array_column($ms, 'finishedAt'));
        $mins = [];
        $und = $inc = 0;
        $arms = $fams = [];
        $serie = array_fill(0, self::TRAMOS, 0);
        foreach ($ms as $m) {
            $x = Motor::efectivoMs($m) / 60000;
            if ($x > 0) {
                $mins[] = $x;
            }
            $u = $m['unidades'] ?? 0;
            $und += $u;
            $inc += $m['incidencias'] ?? 0;
            $n = ($m['armadorName'] ?? null) ?: '—';
            $arms[$n] ??= ['nombre' => $n, 'marbetes' => 0, 'unidades' => 0];
            $arms[$n]['marbetes']++;
            $arms[$n]['unidades'] += $u;
            $fams[(string) ($m['zonaCode'] ?? '')] = true;
            $serie[min(self::TRAMOS - 1, (int) floor(($m['finishedAt'] - $inicio) / max(1, $fin - $inicio) * self::TRAMOS))]++;
        }
        $h = array_sum($mins) / 60;
        $equipo = array_values($arms);
        usort($equipo, fn ($x, $y) => $y['unidades'] <=> $x['unidades']);

        return [
            'clave' => $clave,
            'enCurso' => $clave === 'actual',
            'etiqueta' => $clave === 'actual' ? 'Jornada en curso' : Periodo::fmtDiaSemana($inicio, $zona),
            'horario' => Periodo::fmtHoraMinuto($inicio, $zona).' – '.Periodo::fmtHoraMinuto($fin, $zona),
            'inicio' => $inicio,
            'fin' => $fin,
            'marbetes' => count($ms),
            'unidades' => $und,
            'undHora' => $h > 0.05 ? Motor::redondear($und / $h) : null,
            'minProm' => $mins ? Motor::r1(array_sum($mins) / count($mins)) : null,
            'horasEfectivas' => Motor::redondear($h * 10) / 10,
            'incidencias' => $inc,
            'serie' => $serie,
            'equipo' => $equipo,
            'duracionMin' => ($fin - $inicio) / 60000,
            'familias' => count($fams),
        ];
    }
}
