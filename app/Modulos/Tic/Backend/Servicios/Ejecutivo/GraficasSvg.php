<?php

namespace App\Modulos\Tic\Backend\Servicios\Ejecutivo;

/**
 * Gráficas del resumen ejecutivo en SVG hecho a mano (el original dibujaba PNG en el servidor, gr* gs:6382-6533).
 * Sirven igual en pantalla (SVG en línea) y en el PDF de dompdf (como imagen data:image/svg+xml). Sin texto dentro
 * del SVG: las etiquetas van en HTML para que el PDF no dependa de las fuentes del SVG.
 */
final class GraficasSvg
{
    public const COLORES = ['ok' => '#17894c', 'warn' => '#c77d00', 'bad' => '#c93a3a', 'none' => '#6b7685', 'tx' => '#1c2430', 'mu' => '#5d6877', 'bd' => '#dfe4ea', 'fondo' => '#f4f6f9', 'riel' => '#e6eaf0'];

    /** Anillo de 0 a 100 (índice de salud). */
    public static function anillo(int $tam, ?int $valor, string $color, float $grosor = 14, string $riel = '#e6eaf0'): string
    {
        $r = ($tam - $grosor) / 2;
        $c = $tam / 2;
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$tam.'" height="'.$tam.'" viewBox="0 0 '.$tam.' '.$tam.'">'.
            '<circle cx="'.$c.'" cy="'.$c.'" r="'.$r.'" fill="none" stroke="'.$riel.'" stroke-width="'.$grosor.'"/>';
        $v = max(0, min(100, (int) $valor));
        if ($valor !== null && $v > 0) {
            if ($v >= 100) {
                $svg .= '<circle cx="'.$c.'" cy="'.$c.'" r="'.$r.'" fill="none" stroke="'.$color.'" stroke-width="'.$grosor.'"/>';
            } else {
                $ang = $v / 100 * 2 * M_PI;
                $x = round($c + $r * sin($ang), 2);
                $y = round($c - $r * cos($ang), 2);
                $svg .= '<path d="M '.$c.' '.round($c - $r, 2).' A '.round($r, 2).' '.round($r, 2).' 0 '.($v > 50 ? 1 : 0).' 1 '.$x.' '.$y.'" fill="none" stroke="'.$color.'" stroke-width="'.$grosor.'" stroke-linecap="round"/>';
            }
        }

        return $svg.'</svg>';
    }

    /** Barra horizontal de 0 a 100. */
    public static function barra(int $ancho, int $alto, float $pct, string $color, string $riel = '#e6eaf0'): string
    {
        $w = round(max(0, min(100, $pct)) / 100 * $ancho, 2);
        $rx = $alto / 2;

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$ancho.'" height="'.$alto.'" viewBox="0 0 '.$ancho.' '.$alto.'" preserveAspectRatio="none">'.
            '<rect x="0" y="0" width="'.$ancho.'" height="'.$alto.'" rx="'.$rx.'" fill="'.$riel.'"/>'.
            ($w > 0 ? '<rect x="0" y="0" width="'.max($w, $alto).'" height="'.$alto.'" rx="'.$rx.'" fill="'.$color.'"/>' : '').'</svg>';
    }

    /**
     * Columnas agrupadas (dos series) con líneas guía.
     *
     * @param  list<array{a:int|float, b:int|float}>  $datos
     */
    public static function columnas(int $ancho, int $alto, array $datos, string $colorA, string $colorB): string
    {
        $n = max(1, count($datos));
        $max = max(1, ...array_map(fn ($d) => max($d['a'], $d['b']), $datos ?: [['a' => 1, 'b' => 1]]));
        $pad = 6;
        $h = $alto - $pad;
        $grupo = $ancho / $n;
        $bw = min(34, $grupo * 0.32);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$ancho.'" height="'.$alto.'" viewBox="0 0 '.$ancho.' '.$alto.'">';
        foreach ([0.25, 0.5, 0.75, 1] as $g) {
            $y = round($alto - $h * $g, 2);
            $svg .= '<line x1="0" y1="'.$y.'" x2="'.$ancho.'" y2="'.$y.'" stroke="#e6eaf0" stroke-width="1"/>';
        }
        foreach ($datos as $i => $d) {
            $cx = $grupo * $i + $grupo / 2;
            foreach ([[$d['a'], $colorA, $cx - $bw - 1], [$d['b'], $colorB, $cx + 1]] as [$v, $col, $x]) {
                $bh = round($v / $max * $h, 2);
                if ($bh > 0) {
                    $svg .= '<rect x="'.round($x, 2).'" y="'.round($alto - $bh, 2).'" width="'.round($bw, 2).'" height="'.$bh.'" rx="2" fill="'.$col.'"/>';
                }
            }
        }
        $svg .= '<line x1="0" y1="'.$alto.'" x2="'.$ancho.'" y2="'.$alto.'" stroke="#c3ccda" stroke-width="1.5"/>';

        return $svg.'</svg>';
    }

    /**
     * Línea de una serie (null = hueco) con la meta como raya punteada. La usan las tarjetas de indicadores.
     *
     * @param  list<float|int|null>  $valores
     */
    public static function linea(int $ancho, int $alto, array $valores, ?float $meta, string $color): string
    {
        $vals = array_values(array_filter($valores, fn ($v) => $v !== null));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$ancho.'" height="'.$alto.'" viewBox="0 0 '.$ancho.' '.$alto.'" preserveAspectRatio="none" aria-hidden="true">';
        if (! $vals) {
            return $svg.'<line x1="0" y1="'.($alto - 1).'" x2="'.$ancho.'" y2="'.($alto - 1).'" stroke="#dfe4ea" stroke-width="1"/></svg>';
        }
        $todos = $meta !== null ? array_merge($vals, [$meta]) : $vals;
        $min = min($todos);
        $max = max($todos);
        if ($max - $min < 1e-9) {
            $min -= 1;
            $max += 1;
        }
        $pad = 4;
        $n = max(1, count($valores) - 1);
        $y = fn ($v) => round($alto - $pad - ($v - $min) / ($max - $min) * ($alto - 2 * $pad), 2);
        $x = fn ($i) => round($pad + $i / $n * ($ancho - 2 * $pad), 2);
        if ($meta !== null) {
            $svg .= '<line x1="0" y1="'.$y($meta).'" x2="'.$ancho.'" y2="'.$y($meta).'" stroke="#8a96a8" stroke-width="1" stroke-dasharray="3 3"/>';
        }
        $tramo = [];
        $flush = function () use (&$tramo, &$svg, $color) {
            if (count($tramo) > 1) {
                $svg .= '<polyline points="'.implode(' ', $tramo).'" fill="none" stroke="'.$color.'" stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>';
            }
            $tramo = [];
        };
        foreach (array_values($valores) as $i => $v) {
            if ($v === null) {
                $flush();

                continue;
            }
            $tramo[] = $x($i).','.$y($v);
            $svg .= '<circle cx="'.$x($i).'" cy="'.$y($v).'" r="2.2" fill="'.$color.'"/>';
        }
        $flush();

        return $svg.'</svg>';
    }

    /**
     * Columnas de una serie, cada una con su color (estado), y la meta como raya punteada. Ficha del indicador.
     *
     * @param  list<array{valor:float|int|null, color:string}>  $datos
     */
    public static function serie(int $ancho, int $alto, array $datos, ?float $meta): string
    {
        $vals = array_values(array_filter(array_column($datos, 'valor'), fn ($v) => $v !== null));
        $todos = $meta !== null ? array_merge($vals, [$meta]) : $vals;
        $max = $todos ? max(array_map('abs', $todos)) : 1;
        $max = $max > 0 ? $max * 1.1 : 1;
        $neg = $vals && min($vals) < 0;
        $base = $neg ? $alto / 2 : $alto;
        $h = $neg ? $alto / 2 : $alto;
        $n = max(1, count($datos));
        $g = $ancho / $n;
        $bw = min(30, $g * 0.6);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$ancho.'" height="'.$alto.'" viewBox="0 0 '.$ancho.' '.$alto.'" preserveAspectRatio="none" aria-hidden="true">';
        foreach ($datos as $i => $d) {
            if ($d['valor'] === null) {
                continue;
            }
            $bh = round(abs($d['valor']) / $max * $h, 2);
            $y = $d['valor'] >= 0 ? $base - $bh : $base;
            $svg .= '<rect x="'.round($g * $i + ($g - $bw) / 2, 2).'" y="'.round($y, 2).'" width="'.round($bw, 2).'" height="'.max($bh, 1).'" rx="2" fill="'.$d['color'].'"/>';
        }
        if ($meta !== null) {
            foreach ($neg ? [$meta, -$meta] : [$meta] as $m) {
                $ym = round($base - $m / $max * $h, 2);
                $svg .= '<line x1="0" y1="'.$ym.'" x2="'.$ancho.'" y2="'.$ym.'" stroke="#5d6877" stroke-width="1" stroke-dasharray="4 3"/>';
            }
        }
        $svg .= '<line x1="0" y1="'.$base.'" x2="'.$ancho.'" y2="'.$base.'" stroke="#c3ccda" stroke-width="1"/>';

        return $svg.'</svg>';
    }

    /** En pantalla va en línea; en el PDF, como imagen. */
    public static function html(string $svg, bool $pdf): string
    {
        if (! $pdf) {
            return $svg;
        }
        preg_match('/width="([\d.]+)" height="([\d.]+)"/', $svg, $m);

        return '<img src="data:image/svg+xml;base64,'.base64_encode($svg).'" width="'.($m[1] ?? 100).'" height="'.($m[2] ?? 20).'" alt="">';
    }
}
