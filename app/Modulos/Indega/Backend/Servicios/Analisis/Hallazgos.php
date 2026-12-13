<?php

namespace App\Modulos\Indega\Backend\Servicios\Analisis;

/**
 * Variaciones frente al periodo anterior (`delta`) y hallazgos automáticos (`hallazgos`) de
 * analitica-core.ts. Lógica pura: mismas reglas, mismo orden y mismos textos que la app original.
 */
final class Hallazgos
{
    /** KPI → true si «más alto es mejor», false si «más bajo es mejor». Los demás no tienen sentido bueno/malo. */
    const MAYOR_MEJOR = [
        'terminados' => true, 'unidades' => true, 'productos' => true, 'cumplimiento' => true, 'undHora' => true, 'enMeta' => true,
        'rendimiento' => true, 'indice' => true, 'fTiempo' => true, 'fCalidad' => true, 'fRitmo' => true,
        'incidencias' => false, 'tasaIncidencia' => false, 'minProm' => false, 'esperaProm' => false, 'transicionProm' => false,
        'recogidaProm' => false, 'resolucionProm' => false, 'pendientes' => false, 'costoPorUnidad' => false,
    ];

    const ORDEN = ['riesgo' => 0, 'atencion' => 1, 'bien' => 2, 'info' => 3];

    const DIAS = ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];

    /** {valor, anterior, dif, pct, bueno} de un KPI. */
    public static function delta(string $k, array $cur, ?array $prev): array
    {
        $v = $cur[$k] ?? null;
        $a = $prev ? ($prev[$k] ?? null) : null;
        if ($v === null || $a === null) {
            return ['valor' => $v, 'anterior' => $a, 'dif' => null, 'pct' => null, 'bueno' => null];
        }
        $dif = Motor::redondear(($v - $a) * 10) / 10;
        $pct = $a != 0 ? Motor::redondear(($v - $a) / abs($a) * 1000) / 10 : null;
        $mm = self::MAYOR_MEJOR[$k] ?? null;

        return ['valor' => $v, 'anterior' => $a, 'dif' => $dif, 'pct' => $pct, 'bueno' => $mm === null || $dif == 0 ? null : ($mm ? $dif > 0 : $dif < 0)];
    }

    /**
     * Hallazgos en orden de reglas, luego riesgo → atención → bien → info.
     *
     * @param  array  $a  resultado de Motor::analizar
     * @param  array|null  $prev  análisis del periodo anterior (reglas de comparación)
     * @param  array  $cfg  {metaMin, metaUnd}
     */
    public static function calcular(array $a, ?array $prev, array $cfg): array
    {
        $k = $a['kpis'];
        $t = [Motor::class, 'txt'];
        if (! $k['terminados'] && ! $k['creados']) {
            return [['tono' => 'info', 'titulo' => 'Sin actividad en el período', 'detalle' => 'No hay marbetes creados ni terminados en estas fechas. Prueba otro período.']];
        }
        $out = [];
        if ($k['cumplimiento'] >= 90) {
            $out[] = ['tono' => 'bien', 'titulo' => "Cumplimiento sólido: {$k['cumplimiento']}%", 'detalle' => "{$k['terminados']} marbetes terminados de {$k['creados']} recibidos."];
        } elseif ($k['cumplimiento'] < 70) {
            $out[] = ['tono' => 'riesgo', 'titulo' => "Cumplimiento bajo: {$k['cumplimiento']}%", 'detalle' => "Quedaron {$k['pendientes']} marbetes sin terminar.",
                'accion' => 'Revisa las familias con más cola y reasigna armadores en Operación en vivo.'];
        } else {
            $out[] = ['tono' => 'atencion', 'titulo' => "Cumplimiento de {$k['cumplimiento']}%", 'detalle' => "{$k['pendientes']} marbetes pendientes al cierre del período."];
        }

        if ($k['enMeta'] !== null) {
            // Con und/h (regla de 3) cada marbete tiene su propio tiempo esperado; sin ella, la meta fija.
            $porCant = ! empty($cfg['metaUnd']) || (bool) array_filter(array_column($a['porFamilia'], 'metaUndHora'));
            $ref = $porCant ? 'de su tiempo esperado' : 'de la meta de '.$t($cfg['metaMin'] ?? null).' min';
            $rend = $k['rendimiento'] !== null ? " Rendimiento {$k['rendimiento']}% (100% = al ritmo esperado)." : '';
            $min = $t($k['minProm']);
            if ($k['enMeta'] >= 80) {
                $out[] = ['tono' => 'bien', 'titulo' => "{$k['enMeta']}% de marbetes dentro {$ref}",
                    'detalle' => "Promedio de {$min} min por marbete".($porCant && $k['esperadoProm'] ? ' (esperado '.$t($k['esperadoProm']).' min según su cantidad)' : '').".{$rend}"];
            } else {
                $out[] = ['tono' => $k['enMeta'] < 50 ? 'riesgo' : 'atencion', 'titulo' => "Solo {$k['enMeta']}% dentro {$ref}",
                    'detalle' => "El promedio es {$min} min por marbete".($porCant && $k['esperadoProm'] ? ' y el esperado según su cantidad es '.$t($k['esperadoProm']).' min' : '').".{$rend}",
                    'accion' => 'Revisa ubicaciones y reposición en las familias más lentas.'];
            }
        }
        // Rendimiento absurdo = el ritmo esperado (und/h) está mal puesto, no la gente.
        if ($k['rendimiento'] !== null && $k['terminados'] >= 5 && ($k['rendimiento'] > 200 || $k['rendimiento'] < 40)) {
            $out[] = ['tono' => 'atencion', 'titulo' => "El ritmo esperado parece mal configurado (rendimiento {$k['rendimiento']}%)",
                'detalle' => $k['rendimiento'] > 200
                    ? 'La gente arma mucho más rápido de lo esperado: con esa meta todos salen por encima y el rendimiento, el % en meta y el XP dejan de servir para comparar.'
                    : 'La gente arma mucho más lento de lo esperado: revisa si la meta es realista.',
                'accion' => 'Ajústalo en Configuración → Ritmo por familia con el ritmo medido.'];
        }
        $tasa = $t($k['tasaIncidencia']);
        if ($k['tasaIncidencia'] >= 5) {
            $out[] = ['tono' => $k['tasaIncidencia'] >= 10 ? 'riesgo' : 'atencion', 'titulo' => "Incidencias en {$tasa}% de los productos",
                'detalle' => "{$k['incidencias']} reportes".($k['incidenciasAbiertas'] ? ", {$k['incidenciasAbiertas']} todavía abiertos" : '').'.',
                'accion' => 'Prioriza los SKUs con más faltantes y confirma inventario en rack.'];
        } elseif ($k['productos'] > 0) {
            $out[] = ['tono' => 'bien', 'titulo' => 'Calidad alta', 'detalle' => "Solo {$tasa}% de productos con incidencia."];
        }

        foreach ($a['porFamilia'] as $f) {
            if ($f['presion'] >= 60 && ($f['pendientes'] > 0 || ($f['minProm'] ?: 0) > 0)) {
                $out[] = ['tono' => 'atencion', 'titulo' => "Cuello de botella: {$f['name']}",
                    'detalle' => "{$f['pendientes']} pendientes".($f['esperaProm'] !== null ? ', '.$t($f['esperaProm']).' min de espera en cola' : '')
                        .($f['minProm'] !== null ? ', '.$t($f['minProm']).' min por marbete' : '').'.',
                    'accion' => "Refuerza {$f['name']} con un armador más en las horas pico."];
                break;
            }
        }

        $top = $a['porArmador'][0] ?? null;
        if ($top && $top['marbetes'] > 0) {
            $out[] = ['tono' => 'bien', 'titulo' => "Destacado: {$top['armador']['name']}",
                'detalle' => "{$top['marbetes']} marbetes, ".$t($top['unidades'])." unidades, {$top['undHora']} und/h y ".$t($top['tasaIncidencia']).'% de incidencias.',
                'accion' => 'Reconócelo en Desempeño.'];
        }

        if ($k['esperaProm'] !== null && $k['esperaProm'] > 30) {
            $out[] = ['tono' => 'atencion', 'titulo' => 'Los marbetes esperan '.$t($k['esperaProm']).' min en cola',
                'detalle' => 'Mucho tiempo entre que llega el marbete y alguien lo empieza.',
                'accion' => 'Asigna personal antes de que se acumule la cola (alertas de Operación en vivo).'];
        }
        if ($k['recogidaProm'] !== null && $k['recogidaProm'] > 20) {
            $out[] = ['tono' => 'atencion', 'titulo' => 'El patinador tarda '.$t($k['recogidaProm']).' min en recoger',
                'detalle' => 'Los pallets terminados quedan esperando en la familia.',
                'accion' => 'Revisa la ruta del patinador o suma un segundo patinador en picos.'];
        }

        $best = -1;
        $d = $h = 0;
        foreach ($a['calor'] as $di => $fila) {
            foreach ($fila as $hi => $v) {
                if ($v > $best) {
                    [$best, $d, $h] = [$v, $di, $hi];
                }
            }
        }
        if ($best > 0 && ! $a['porHora']) {
            $out[] = ['tono' => 'info', 'titulo' => 'Hora pico: '.self::DIAS[$d]." {$h}:00", 'detalle' => "{$best} marbetes terminados en esa franja."];
        }

        if ($prev) {
            $d1 = self::delta('undHora', $k, $prev['kpis']);
            if ($d1['pct'] !== null && abs($d1['pct']) >= 5 && $prev['kpis']['terminados'] >= 10) {
                $out[] = ['tono' => $d1['bueno'] ? 'bien' : 'atencion', 'titulo' => 'Productividad '.($d1['bueno'] ? 'subió' : 'bajó').' '.$t(abs($d1['pct'])).'%',
                    'detalle' => $t($d1['anterior']).' → '.$t($d1['valor']).' und/h frente al período anterior.'];
            }
            $d2 = self::delta('terminados', $k, $prev['kpis']);
            if ($d2['pct'] !== null && abs($d2['pct']) >= 10 && ($d2['anterior'] ?: 0) >= 10) {
                $out[] = ['tono' => $d2['bueno'] ? 'bien' : 'info', 'titulo' => 'Volumen '.($d2['bueno'] ? '+' : '').$t($d2['pct']).'%',
                    'detalle' => $t($d2['anterior']).' → '.$t($d2['valor']).' marbetes terminados.'];
            }
        }

        return self::ordenar($out);
    }

    /** Orden estable: riesgo, atención, bien, info. */
    public static function ordenar(array $hs): array
    {
        $i = 0;
        $con = array_map(function ($h) use (&$i) {
            return [self::ORDEN[$h['tono']] ?? 9, $i++, $h];
        }, $hs);
        usort($con, fn ($x, $y) => [$x[0], $x[1]] <=> [$y[0], $y[1]]);

        return array_column($con, 2);
    }
}
