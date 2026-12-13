<?php

namespace App\Modulos\Indega\Backend\Servicios\Planeacion;

use App\Modulos\Indega\Backend\Servicios\Analisis\EstandarTiempoServicio;

/**
 * Planeación que se ajusta sola (lógica pura, se prueba sin base de datos).
 *
 *  1. resumir(): con los marbetes terminados de un periodo mide cada zona (familia) y cada armador:
 *     und/h, rendimiento (tiempo esperado ÷ tiempo real), horas por día y personas que pide cada zona
 *     (en promedio y por hora del día).
 *  2. factor(): qué tan rápido es un armador frente al estándar (1 = justo el estándar); si la zona no
 *     tiene ritmo configurado, frente a las und/h de todos en esa zona. Con pocas muestras se acerca
 *     a 1, para que un marbete con suerte no lo vuelva «el mejor».
 *  3. asignar(): reparte a los armadores entre las zonas con carga para que todas terminen lo antes
 *     posible (cada paso pone a la persona donde más baja el tiempo de su zona) y prefiere no mover
 *     a quien ya está bien puesto. Quien está armando también entra: se pasa al terminar su marbete
 *     (la zona solo decide el siguiente marbete que toma).
 *  4. ruta(): con la cola ya ordenada (prioridad del camión, Cargue T2, prioritarios), le dice a cada
 *     armador qué marbetes arma y a qué hora empieza cada uno (el siguiente marbete va al primero que se libera).
 *  5. comparar(): dos periodos lado a lado, con el cambio en %.
 */
final class AsignacionArmadores
{
    /** Muestras con las que el factor de una persona ya pesa la mitad (encogimiento hacia 1). */
    const MUESTRAS_MEDIA = 5;

    /** Un marbete más corto que esto no cuenta (pruebas, tomar y terminar sin armar). */
    const MIN_MINUTOS = 1.0;

    /** Para no mover a alguien por una diferencia mínima: su zona actual gana si está dentro de este margen. */
    const MARGEN_QUEDARSE = 0.1;

    public static function factor(float $esperadoMin, float $realMin, int $n): ?float
    {
        if ($esperadoMin <= 0 || $realMin <= 0 || $n <= 0) {
            return null;
        }
        $f = max(0.3, min(3.0, $esperadoMin / $realMin));

        return round(($n * $f + self::MUESTRAS_MEDIA) / ($n + self::MUESTRAS_MEDIA), 3);
    }

    /** Cambio de $antes a $ahora en % (null si no hay con qué comparar). */
    public static function cambio(?float $ahora, ?float $antes): ?float
    {
        if ($ahora === null || $antes === null || abs($antes) < 1e-9) {
            return null;
        }

        return round(($ahora - $antes) / abs($antes) * 100, 1);
    }

    /**
     * @param  array<int,array{pers:int,nombre:string,fam:string,famId?:int,und:float,minReal:float,minEsp:?float,dia:string,hora:int}>  $filas  marbetes terminados
     * @param  float  $horasPersona  horas efectivas de una persona en el turno
     */
    public static function resumir(array $filas, float $horasPersona): array
    {
        $hp = max(0.25, $horasPersona);
        $fam = [];
        $arm = [];
        $dias = [];
        $nuevo = ['marbetes' => 0, 'unidades' => 0.0, 'min' => 0.0, 'minEsp' => 0.0, 'minReal' => 0.0, 'nEsp' => 0];
        $tot = $nuevo;
        $sumar = function (array &$x, array $r) {
            $x['marbetes']++;
            $x['unidades'] += $r['und'];
            $x['min'] += $r['minReal'];
            if ($r['minEsp'] !== null && $r['minEsp'] > 0) {
                $x['minEsp'] += $r['minEsp'];
                $x['minReal'] += $r['minReal'];
                $x['nEsp']++;
            }
        };
        foreach ($filas as $r) {
            if ($r['minReal'] < self::MIN_MINUTOS || $r['und'] <= 0) {
                continue;
            }
            $f = (string) $r['fam'];
            $p = (int) $r['pers'];
            $h = (int) $r['hora'];
            $dias[$r['dia']] = true;
            $fam[$f] ??= $nuevo + ['famId' => $r['famId'] ?? null, 'pers' => [], 'dias' => [], 'hora' => [], 'ritmos' => []];
            $arm[$p] ??= $nuevo + ['id' => $p, 'nombre' => $r['nombre'], 'dias' => [], 'fam' => []];
            $arm[$p]['fam'][$f] ??= $nuevo;
            $sumar($fam[$f], $r);
            $sumar($arm[$p], $r);
            $sumar($arm[$p]['fam'][$f], $r);
            $sumar($tot, $r);
            $fam[$f]['pers'][$p] = true;
            $fam[$f]['dias'][$r['dia']] = true;
            $fam[$f]['hora'][$h] = ($fam[$f]['hora'][$h] ?? 0) + $r['minReal'];
            $fam[$f]['ritmos'][] = $r['und'] / ($r['minReal'] / 60);
            $arm[$p]['dias'][$r['dia']] = true;
        }

        $nDias = max(1, count($dias));
        $rend = fn ($x) => $x['nEsp'] ? (int) round($x['minEsp'] / $x['minReal'] * 100) : null;
        $undH = fn ($x) => $x['min'] > 0 ? round($x['unidades'] / ($x['min'] / 60), 1) : null;

        $familias = [];
        foreach ($fam as $f => $x) {
            $horasDia = $x['min'] / 60 / $nDias;
            $porHora = [];
            foreach ($x['hora'] as $h => $m) {
                $porHora[$h] = round($m / 60 / $nDias, 2);   // personas trabajando en promedio en esa hora
            }
            ksort($porHora);
            $med = EstandarTiempoServicio::medirMuestras($x['ritmos']);
            $familias[] = ['code' => (string) $f, 'famId' => $x['famId'], 'marbetes' => $x['marbetes'], 'unidades' => (int) round($x['unidades']),
                'horas' => round($x['min'] / 60, 2), 'undHora' => $undH($x), 'rendimiento' => $rend($x), 'armadores' => count($x['pers']),
                'diasConCarga' => count($x['dias']), 'horasDia' => round($horasDia, 2), 'personasDia' => round($horasDia / $hp, 1),
                'picoHora' => $porHora ? array_search(max($porHora), $porHora) : null, 'picoPersonas' => $porHora ? max($porHora) : null, 'porHora' => $porHora,
                'ritmoSugerido' => $med['sugerido'] ?? null, 'ritmoConfiable' => (bool) ($med['confiable'] ?? false)];
        }
        usort($familias, fn ($a, $b) => $b['horasDia'] <=> $a['horasDia'] ?: strcmp($a['code'], $b['code']));

        $undZona = array_column($familias, 'undHora', 'code');
        $armadores = [];
        foreach ($arm as $x) {
            $porFam = [];
            $sumVs = 0.0;
            $nVs = 0;
            foreach ($x['fam'] as $f => $y) {
                // Contra la zona: sus und/h frente a las de todos en esa zona (sirve aunque la zona no tenga ritmo configurado).
                $vs = $undH($y) && ($undZona[(string) $f] ?? 0) > 0 ? $undH($y) / $undZona[(string) $f] : null;
                $factor = self::factor($y['minEsp'], $y['minReal'], $y['nEsp']) ?? ($vs ? self::factor($vs, 1, $y['marbetes']) : null);
                if ($vs) {
                    $sumVs += $vs * $y['marbetes'];
                    $nVs += $y['marbetes'];
                }
                $porFam[(string) $f] = ['marbetes' => $y['marbetes'], 'unidades' => (int) round($y['unidades']), 'horas' => round($y['min'] / 60, 2), 'undHora' => $undH($y),
                    'rendimiento' => $rend($y), 'vsZona' => $vs ? (int) round($vs * 100) : null, 'factor' => $factor];
            }
            uasort($porFam, fn ($a, $b) => ($b['factor'] ?? 0) <=> ($a['factor'] ?? 0) ?: $b['marbetes'] <=> $a['marbetes']);
            $conFactor = array_filter($porFam, fn ($y) => $y['factor'] !== null);
            $mejor = $conFactor ? array_key_first($conFactor) : array_key_first($porFam);
            $horasDia = $x['min'] / 60 / max(1, count($x['dias']));
            $armadores[] = ['id' => $x['id'], 'nombre' => $x['nombre'], 'marbetes' => $x['marbetes'], 'unidades' => (int) round($x['unidades']),
                'horas' => round($x['min'] / 60, 2), 'undHora' => $undH($x), 'rendimiento' => $rend($x), 'vsZona' => $nVs ? (int) round($sumVs / $nVs * 100) : null,
                'factor' => self::factor($x['minEsp'], $x['minReal'], $x['nEsp']) ?? ($nVs ? self::factor($sumVs / $nVs, 1, $nVs) : null),
                'dias' => count($x['dias']), 'horasDia' => round($horasDia, 2), 'aprovechamiento' => (int) round($horasDia / $hp * 100),
                'mejorFamilia' => $mejor === null ? null : (string) $mejor, 'porFamilia' => $porFam];
        }
        usort($armadores, fn ($a, $b) => ($b['factor'] ?? -1) <=> ($a['factor'] ?? -1) ?: $b['unidades'] <=> $a['unidades']);

        return [
            'dias' => count($dias),
            'total' => ['marbetes' => $tot['marbetes'], 'unidades' => (int) round($tot['unidades']), 'horas' => round($tot['min'] / 60, 2),
                'undHora' => $undH($tot), 'rendimiento' => $rend($tot), 'armadores' => count($arm), 'horasDia' => round($tot['min'] / 60 / $nDias, 2),
                'personasDia' => round($tot['min'] / 60 / $nDias / $hp, 1)],
            'familias' => $familias,
            'armadores' => $armadores,
        ];
    }

    /**
     * Reparte a los armadores entre las zonas con carga.
     *
     * @param  array<string,float>  $horas  horas estándar pendientes por zona (código → horas)
     * @param  array<int,array{id:int,nombre:string,actual:?string,factor:?float,factores:array<string,?float>,ocupado?:bool}>  $armadores
     */
    public static function asignar(array $horas, array $armadores): array
    {
        $horas = array_filter($horas, fn ($h) => $h > 0);
        $cap = array_fill_keys(array_keys($horas), 0.0);
        $gente = array_fill_keys(array_keys($horas), 0);
        $fa = fn ($a, $f) => max(0.3, (float) (($a['factores'][$f] ?? null) ?: ($a['factor'] ?: 1.0)));
        $t = fn ($f, $c) => $c > 0 ? $horas[$f] / $c : $horas[$f] * 1000;   // sin nadie, la zona no termina nunca
        $out = [];
        $libres = array_column($armadores, null, 'id');

        while ($libres && $horas) {
            $mejor = null;
            foreach ($libres as $a) {
                foreach ($horas as $f => $h) {
                    $f = (string) $f;
                    $k = $fa($a, $f);
                    $g = ($t($f, $cap[$f]) - $t($f, $cap[$f] + $k)) * ($a['actual'] === $f ? 1 + self::MARGEN_QUEDARSE : 1);
                    if (! $mejor || $g > $mejor[0] + 1e-9 || (abs($g - $mejor[0]) <= 1e-9 && $k > $mejor[3])) {
                        $mejor = [$g, $a, $f, $k];
                    }
                }
            }
            [, $a, $f, $k] = $mejor;
            $cap[$f] += $k;
            $gente[$f]++;
            $motivo = ($a['factores'][$f] ?? null) !== null ? 'rinde '.round($k * 100).' % del estándar en '.$f
                : ($a['factor'] ? 'sin historial en '.$f.': se usa su ritmo general ('.round($k * 100).' %)' : 'sin historial: ritmo estándar');
            if (! empty($a['ocupado']) && $f !== $a['actual']) {
                $motivo .= '; se pasa al terminar el marbete que está armando';
            }
            $out[$a['id']] = self::fila($a, $f, $k, $motivo);
            unset($libres[$a['id']]);
        }
        foreach ($libres as $a) {
            $out[$a['id']] = self::fila($a, $a['actual'], $a['actual'] ? $fa($a, $a['actual']) : 1.0, 'no hay carga pendiente');
        }

        $zonas = [];
        foreach ($horas as $f => $h) {
            $zonas[] = ['code' => (string) $f, 'horas' => round($h, 2), 'personas' => $gente[$f], 'capacidad' => round($cap[$f], 2),
                'horasParaTerminar' => $cap[$f] > 0 ? round($h / $cap[$f], 2) : null];
        }
        usort($zonas, fn ($a, $b) => ($b['horasParaTerminar'] ?? INF) <=> ($a['horasParaTerminar'] ?? INF));
        $fin = $zonas ? max(array_map(fn ($z) => $z['horasParaTerminar'] ?? INF, $zonas)) : 0;

        return ['asignaciones' => array_values($out), 'zonas' => $zonas, 'horasParaTerminar' => is_finite($fin) ? round($fin, 2) : null,
            'movimientos' => count(array_filter($out, fn ($x) => $x['cambia']))];
    }

    private static function fila(array $a, ?string $f, float $k, string $motivo): array
    {
        return ['id' => $a['id'], 'nombre' => $a['nombre'], 'actual' => $a['actual'], 'sugerida' => $f, 'cambia' => $f !== null && $f !== $a['actual'],
            'factor' => round($k, 2), 'motivo' => $motivo];
    }

    /**
     * Ruta de cada armador: el siguiente marbete de la cola de su zona va al primero que se libera.
     *
     * @param  array<int,array{id:int,codigo:string,fam:string,minEsp:float,ruta?:?string,camion?:?string}>  $cola  ya ordenada
     * @param  array<int,array{id:int,fam:?string,factor:float,libreEnMin?:float}>  $armadores  con su zona sugerida
     */
    public static function ruta(array $cola, array $armadores): array
    {
        $por = [];
        $libre = [];
        $k = [];
        $rutas = [];
        foreach ($armadores as $a) {
            if ($a['fam'] !== null) {
                $por[$a['fam']][] = $a['id'];
            }
            $libre[$a['id']] = (float) ($a['libreEnMin'] ?? 0);
            $k[$a['id']] = max(0.3, (float) $a['factor']);
            $rutas[$a['id']] = [];
        }
        $sin = [];
        foreach ($cola as $m) {
            $ids = $por[$m['fam']] ?? [];
            if (! $ids) {
                $sin[$m['fam']] = ($sin[$m['fam']] ?? 0) + 1;

                continue;
            }
            usort($ids, fn ($x, $y) => $libre[$x] <=> $libre[$y] ?: $x <=> $y);
            $id = $ids[0];
            $dur = max(1.0, $m['minEsp'] / $k[$id]);
            $rutas[$id][] = ['id' => $m['id'], 'codigo' => $m['codigo'], 'ruta' => $m['ruta'] ?? null, 'camion' => $m['camion'] ?? null,
                'inicioMin' => round($libre[$id], 1), 'finMin' => round($libre[$id] + $dur, 1)];
            $libre[$id] += $dur;
        }

        return ['porArmador' => array_map(fn ($id) => ['id' => $id, 'marbetes' => $rutas[$id], 'finMin' => round($libre[$id], 1)], array_keys($rutas)),
            'sinArmador' => $sin];
    }

    /** Dos mediciones (resumir) lado a lado: zonas y armadores con el cambio en %. */
    public static function comparar(array $a, array $b): array
    {
        $campos = ['undHora', 'rendimiento', 'vsZona', 'factor', 'horasDia', 'personasDia', 'marbetes', 'unidades'];
        $par = fn ($va, $vb) => ['a' => $va, 'b' => $vb, 'cambio' => self::cambio($va === null ? null : (float) $va, $vb === null ? null : (float) $vb)];
        $unir = function (array $xa, array $xb, string $k) use ($campos, $par) {
            $ia = array_column($xa, null, $k);
            $ib = array_column($xb, null, $k);
            $out = [];
            foreach (array_unique(array_merge(array_keys($ia), array_keys($ib))) as $key) {
                $fila = [$k => $key, 'nombre' => $ia[$key]['nombre'] ?? $ib[$key]['nombre'] ?? null];
                foreach ($campos as $c) {
                    $fila[$c] = $par($ia[$key][$c] ?? null, $ib[$key][$c] ?? null);
                }
                $out[] = $fila;
            }

            return $out;
        };
        $total = [];
        foreach ($campos as $c) {
            $total[$c] = $par($a['total'][$c] ?? null, $b['total'][$c] ?? null);
        }

        return ['total' => $total, 'familias' => $unir($a['familias'], $b['familias'], 'code'), 'armadores' => $unir($a['armadores'], $b['armadores'], 'id')];
    }
}
