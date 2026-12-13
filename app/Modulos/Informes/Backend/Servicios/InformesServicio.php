<?php

namespace App\Modulos\Informes\Backend\Servicios;

use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\LectorArchivo;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Lee el Excel del informe gerencial y calcula lo que mostraban los dos dashboards de Apps Script:
 * KPIs (ingresos, EBITDA / margen operacional, utilidad neta, margen neto), puente de utilidad, crecimientos,
 * márgenes frente al gremio, estructura de capital y liquidez, y una lectura automática con alertas.
 */
class InformesServicio
{
    /** Excel → datos del informe (solo ERI es obligatoria). */
    public static function leer(string $ruta, string $ext): array
    {
        $lector = new LectorArchivo($ruta, $ext);
        $hojas = [];
        foreach ($lector->hojas() as $h) {
            $hojas[static::norma($h)] = $h;
        }
        $filas = function (string $nombre, array $alias = []) use ($lector, $hojas) {
            foreach (array_merge([$nombre], $alias) as $n) {
                if (isset($hojas[static::norma($n)])) {
                    $out = [];
                    foreach ($lector->filas($hojas[static::norma($n)], 1) as $i => $c) {
                        $out[$i] = array_values($c + array_fill(0, max(array_keys($c ?: [0])) + 1, null));
                    }
                    ksort($out);

                    return array_values($out);
                }
            }

            return [];
        };

        $eri = static::estado($filas('ERI', ['Estado de resultados']));
        if (! $eri) {
            throw new RuntimeException('El archivo no trae la hoja «ERI» con conceptos y valores (Concepto | Actual | Anterior | Tipo).');
        }
        $men = $filas('MENSUAL', ['ERI 2026', 'ERI MENSUAL']);
        $mensual = ['labels' => [], 'filas' => []];
        if ($men) {
            $mensual['labels'] = array_values(array_filter(array_map(fn ($v) => trim((string) $v), array_slice($men[0], 1)), fn ($v) => $v !== ''));
            foreach (array_slice($men, 1) as $r) {
                if (trim((string) ($r[0] ?? '')) === '') {
                    continue;
                }
                $mensual['filas'][] = ['c' => trim((string) $r[0]), 'v' => array_map(fn ($i) => static::num($r[$i + 1] ?? null), array_keys($mensual['labels']))];
            }
        }
        $detalle = [];
        foreach (array_slice($filas('DETALLE'), 1) as $r) {
            if (trim((string) ($r[0] ?? '')) !== '' && trim((string) ($r[1] ?? '')) !== '') {
                $detalle[trim((string) $r[0])][] = [trim((string) $r[1]), abs(static::num($r[2] ?? null))];
            }
        }

        return [
            'eri' => $eri,
            'esf' => static::estado($filas('ESF', ['BALANCE', 'Situación financiera'])),
            'indicadores' => array_values(array_filter(array_map(fn ($r) => trim((string) ($r[0] ?? '')) === '' ? null : [
                'n' => trim((string) $r[0]), 'a' => static::numONulo($r[1] ?? null), 'p' => static::numONulo($r[2] ?? null), 'g' => trim((string) ($r[3] ?? '')) ?: null,
            ], array_slice($filas('INDICADORES'), 1)))),
            'mensual' => $mensual,
            'detalle' => $detalle,
            'unidades' => array_values(array_filter(array_map(fn ($r) => trim((string) ($r[0] ?? '')) === '' ? null : [
                'u' => trim((string) $r[0]), 'ing' => static::num($r[1] ?? null), 'mb' => static::num($r[2] ?? null), 'uai' => static::num($r[3] ?? null),
            ], array_slice($filas('UNIDADES'), 1)))),
            'clientes' => array_values(array_filter(array_map(fn ($r) => trim((string) ($r[0] ?? '')) === '' ? null : ['n' => trim((string) $r[0]), 'v' => static::num($r[1] ?? null)], array_slice($filas('CLIENTES'), 1)))),
            'recomendaciones' => array_values(array_filter(array_map(fn ($r) => trim((string) ($r[0] ?? '')) === '' ? null : [
                'tema' => trim((string) $r[0]), 'sit' => trim((string) ($r[1] ?? '')), 'ref' => trim((string) ($r[2] ?? '')), 'rec' => trim((string) ($r[3] ?? '')),
            ], array_slice($filas('RECOMENDACIONES'), 1)))),
        ];
    }

    protected static function estado(array $rows): array
    {
        $out = [];
        foreach ($rows as $i => $r) {
            $c = trim((string) ($r[0] ?? ''));
            if ($c === '' || ($i === 0 && ! is_numeric($r[1] ?? null))) {
                continue;
            }
            $tipo = strtolower(trim((string) ($r[3] ?? '')));
            $out[] = ['c' => $c, 'a' => static::num($r[1] ?? null), 'p' => static::numONulo($r[2] ?? null), 'tipo' => in_array($tipo, ['subtotal', 'total'], true) ? $tipo : 'normal'];
        }

        return $out;
    }

    /** Todo lo calculado para el dashboard. */
    public static function calcular(array $d): array
    {
        $eri = $d['eri'];
        $buscar = function (array $lista, array $nombres) {
            foreach ($nombres as $n) {
                foreach ($lista as $r) {
                    if (static::clave($r['c']) === static::clave($n)) {
                        return $r;
                    }
                }
            }
            foreach ($nombres as $n) {
                foreach ($lista as $r) {
                    if (str_contains(static::clave($r['c']), static::clave($n))) {
                        return $r;
                    }
                }
            }

            return null;
        };
        $v = fn ($nombres, $k = 'a') => ($r = $buscar($eri, (array) $nombres)) ? ($r[$k] ?? null) : null;

        $ing = ['a' => $v(['Ingresos de actividades ordinarias', 'Ingresos operacionales', 'Ingresos']), 'p' => $v(['Ingresos de actividades ordinarias', 'Ingresos operacionales', 'Ingresos'], 'p')];
        $neto = ['a' => $v(['Resultado del ejercicio', 'Utilidad neta', 'Resultado del ejercicio (Utilidad Neta)', 'Excedente del ejercicio']), 'p' => $v(['Resultado del ejercicio', 'Utilidad neta', 'Resultado del ejercicio (Utilidad Neta)', 'Excedente del ejercicio'], 'p')];
        $mb = ['a' => $v(['Margen bruto', 'Utilidad bruta']), 'p' => $v(['Margen bruto', 'Utilidad bruta'], 'p')];
        $ebitda = ['a' => $v(['EBITDA', 'Margen operacional', 'Utilidad operacional']), 'p' => $v(['EBITDA', 'Margen operacional', 'Utilidad operacional'], 'p')];
        if ($ebitda['a'] === null && $mb['a'] !== null) {
            // Affine: EBITDA = Margen bruto + Otros ingresos operacionales + Gastos de administración + Gastos de ventas
            foreach (['a', 'p'] as $k) {
                $ebitda[$k] = ($mb[$k] ?? 0) + ($v(['Otros ingresos operacionales', 'Otros ingresos'], $k) ?? 0) + ($v(['Gastos de administración'], $k) ?? 0) + ($v(['Gastos de ventas', 'Gastos de venta'], $k) ?? 0);
            }
        }
        $pct = fn ($n, $den) => $den ? $n / $den * 100 : null;
        $chg = fn ($a, $p) => $p ? ($a - $p) / abs($p) * 100 : null;

        // Indicadores del Excel, con respaldo en ESF/ERI
        $ind = fn ($nombres) => ($r = $buscar(array_map(fn ($x) => ['c' => $x['n']] + $x, $d['indicadores'] ?? []), (array) $nombres)) ? $r : null;
        $medio = function ($txt) {
            if ($txt === null || ! preg_match_all('/-?\d+(?:[.,]\d+)?/', (string) $txt, $m)) {
                return null;
            }
            $n = array_map(fn ($s) => (float) str_replace(',', '.', $s), $m[0]);

            return count($n) === 1 ? $n[0] : ($n[0] + end($n)) / 2;
        };
        $esf = $d['esf'] ?? [];
        $b = fn ($nombres, $k = 'a') => ($r = $buscar($esf, (array) $nombres)) ? ($r[$k] ?? null) : null;
        $act = ['a' => $b(['Total activo', 'TOTAL ACTIVOS', 'Activo total']), 'p' => $b(['Total activo', 'TOTAL ACTIVOS', 'Activo total'], 'p')];
        $pas = ['a' => $b(['Total pasivo', 'TOTAL PASIVOS', 'Pasivo total']), 'p' => $b(['Total pasivo', 'TOTAL PASIVOS', 'Pasivo total'], 'p')];
        $pat = ['a' => $b(['Total patrimonio', 'TOTAL PATRIMONIO', 'Patrimonio']), 'p' => $b(['Total patrimonio', 'TOTAL PATRIMONIO', 'Patrimonio'], 'p')];
        $actC = ['a' => $b(['Activo corriente', 'Total Activo Corriente']), 'p' => $b(['Activo corriente', 'Total Activo Corriente'], 'p')];
        $pasC = ['a' => $b(['Pasivo corriente', 'Total pasivo corriente']) ?? $pas['a'], 'p' => $b(['Pasivo corriente', 'Total pasivo corriente'], 'p') ?? $pas['p']];

        $r = function ($nombres, $calcA, $calcP) use ($ind, $medio) {
            $x = $ind($nombres);

            return ['a' => $x['a'] ?? $calcA, 'p' => $x['p'] ?? $calcP, 'g' => $x ? $medio($x['g'] ?? null) : null, 'gTxt' => $x['g'] ?? null];
        };
        $ratios = [
            'margenBruto' => $r(['Margen bruto (%)', 'Margen bruto'], $pct($mb['a'], $ing['a']), $pct($mb['p'], $ing['p'])),
            'margenOper' => $r(['Margen operacional (%)', 'Margen operacional', 'Margen EBITDA'], $pct($ebitda['a'], $ing['a']), $pct($ebitda['p'], $ing['p'])),
            'margenNeto' => $r(['Margen neto (%)', 'Margen neto'], $pct($neto['a'], $ing['a']), $pct($neto['p'], $ing['p'])),
            'roe' => $r(['ROE'], $pct($neto['a'], $pat['a']), $pct($neto['p'], $pat['p'])),
            'roa' => $r(['ROA'], $pct($neto['a'], $act['a']), $pct($neto['p'], $act['p'])),
            'endeudamiento' => $r(['Nivel de endeudamiento', 'Endeudamiento'], $pct($pas['a'], $act['a']), $pct($pas['p'], $act['p'])),
            'liquidez' => $r(['Liquidez', 'Razón corriente'], $pasC['a'] ? ($actC['a'] ?? 0) / $pasC['a'] : null, $pasC['p'] ? ($actC['p'] ?? 0) / $pasC['p'] : null),
        ];

        $puente = [];
        foreach ($eri as $f) {
            if ($f['tipo'] === 'normal' || $f['tipo'] === 'total') {
                $puente[] = ['c' => $f['c'], 'v' => $f['a'] - ($f['p'] ?? 0), 'pct' => $chg($f['a'], $f['p'])];
            }
        }

        $k = [
            'ingresos' => $ing + ['chg' => $chg($ing['a'], $ing['p'])],
            'ebitda' => $ebitda + ['chg' => $chg($ebitda['a'], $ebitda['p'])],
            'neto' => $neto + ['chg' => $chg($neto['a'], $neto['p'])],
            'margenNeto' => ['a' => $ratios['margenNeto']['a'], 'p' => $ratios['margenNeto']['p'], 'pbs' => $ratios['margenNeto']['a'] !== null && $ratios['margenNeto']['p'] !== null ? ($ratios['margenNeto']['a'] - $ratios['margenNeto']['p']) * 100 : null],
        ];

        return ['kpis' => $k, 'ratios' => $ratios, 'puente' => $puente, 'balance' => ['activo' => $act, 'pasivo' => $pas, 'patrimonio' => $pat],
            'detalleTot' => array_map(fn ($rows) => array_sum(array_column($rows, 1)), $d['detalle'] ?? []), 'lectura' => static::lectura($eri, $k, $ratios, $chg, $v)];
    }

    /** Lectura automática (en el Apps Script de Proservis era texto fijo de junio). */
    protected static function lectura(array $eri, array $k, array $ratios, callable $chg, callable $v): array
    {
        $out = [];
        $f = fn ($n) => number_format((float) $n, 1, ',', '.');
        $ci = $k['ingresos']['chg'];
        if ($ci !== null) {
            $out[] = ['tipo' => $ci >= 0 ? 'bien' : 'critico', 'etiqueta' => $ci >= 0 ? 'Fortaleza' : 'Atención', 'titulo' => ($ci >= 0 ? 'Crecimiento en ingresos: +' : 'Caída en ingresos: ').$f($ci).'%',
                'texto' => 'Los ingresos pasan de '.$f($k['ingresos']['p']).' a '.$f($k['ingresos']['a']).' frente al periodo anterior.'];
        }
        $abs = fn ($x) => $x === null ? null : abs((float) $x);
        $cc = $chg($abs($v(['Costo de ventas'])), $abs($v(['Costo de ventas'], 'p')));
        if ($cc !== null && $ci !== null && $cc > $ci) {
            $out[] = ['tipo' => 'critico', 'etiqueta' => 'Prioridad alta', 'titulo' => 'El costo de ventas crece más rápido que el ingreso',
                'texto' => 'Costo de ventas +'.$f($cc).'% frente a ingresos '.($ci >= 0 ? '+' : '').$f($ci).'%. Con un margen bruto de '.$f($ratios['margenBruto']['a']).'%, cualquier presión adicional en costo sin traslado a tarifa erosiona la utilidad.'];
        }
        foreach ([['Gastos de administración', 'Gastos administrativos'], ['Gastos de ventas', 'Gastos de venta'], ['Gastos financieros', 'Gastos financieros']] as [$n, $t]) {
            $g = $chg($abs($v([$n, $t])), $abs($v([$n, $t], 'p')));
            if ($g !== null && $ci !== null && $g > max(2 * $ci, 10)) {
                $out[] = ['tipo' => $g > 30 ? 'critico' : 'vigilar', 'etiqueta' => $g > 30 ? 'Prioridad alta' : 'Vigilar', 'titulo' => "$t crecen por encima del ingreso: +".$f($g).'%',
                    'texto' => "$t pasan de ".$f(abs((float) $v([$n, $t], 'p'))).' a '.$f(abs((float) $v([$n, $t]))).'. Conviene revisarlos línea por línea antes de que el aumento se vuelva estructural.'];
            }
        }
        $mo = $ratios['margenOper'];
        if ($mo['a'] !== null && $mo['p'] !== null) {
            $d = ($mo['a'] - $mo['p']) * 100;
            $out[] = ['tipo' => $d >= 0 ? 'bien' : 'vigilar', 'etiqueta' => $d >= 0 ? 'Fortaleza' : 'Vigilar', 'titulo' => 'Margen operacional '.($d >= 0 ? 'mejora ' : 'se comprime ').number_format(abs($d), 0, ',', '.').' pbs',
                'texto' => 'Pasa de '.$f($mo['p']).'% a '.$f($mo['a']).'%'.($mo['g'] !== null ? ' (referencia del gremio ≈ '.$f($mo['g']).'%)' : '').'.'];
        }
        $e = $ratios['endeudamiento'];
        if ($e['a'] !== null) {
            $out[] = ['tipo' => ($e['a'] > 70 || ($e['p'] !== null && $e['a'] > $e['p'] + 2)) ? 'vigilar' : 'bien', 'etiqueta' => ($e['a'] > 70 || ($e['p'] !== null && $e['a'] > $e['p'] + 2)) ? 'Vigilar' : 'Fortaleza',
                'titulo' => 'Nivel de endeudamiento: '.$f($e['a']).'%', 'texto' => ($e['p'] !== null ? 'Frente a '.$f($e['p']).'% el periodo anterior. ' : '').'Evaluar el costo de las fuentes de financiación del capital de trabajo.'];
        }
        $l = $ratios['liquidez'];
        if ($l['a'] !== null) {
            $out[] = ['tipo' => $l['a'] >= 1.2 ? 'bien' : 'critico', 'etiqueta' => $l['a'] >= 1.2 ? 'Fortaleza' : 'Atención', 'titulo' => 'Liquidez (razón corriente): '.number_format($l['a'], 2, ',', '.').'x',
                'texto' => ($l['p'] !== null ? 'Frente a '.number_format($l['p'], 2, ',', '.').'x el periodo anterior. ' : '').($l['a'] >= 1.2 ? 'No hay restricción de caja de corto plazo.' : 'Por debajo del mínimo saludable (1,2x): revisar flujo de caja y cartera.')];
        }

        return $out;
    }

    public static function num($v): float
    {
        if ($v === null || $v === '') {
            return 0.0;
        }
        if (is_numeric($v)) {
            return (float) $v;
        }
        $s = trim((string) $v);
        $neg = (bool) preg_match('/^\(.*\)$/', $s) || str_starts_with($s, '-');
        $s = preg_replace('/[()$%\s-]/', '', $s);
        if (str_contains($s, ',')) {
            $s = str_replace(['.', ','], ['', '.'], $s);
        }

        return is_numeric($s) ? ($neg ? -1 : 1) * (float) $s : 0.0;
    }

    protected static function numONulo($v): ?float
    {
        return ($v === null || $v === '') ? null : static::num($v);
    }

    public static function clave(string $s): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower(Str::ascii($s)));
    }

    protected static function norma(string $s): string
    {
        return static::clave($s);
    }
}
