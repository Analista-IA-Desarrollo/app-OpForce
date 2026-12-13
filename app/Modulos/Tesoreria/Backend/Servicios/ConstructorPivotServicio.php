<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use InvalidArgumentException;

/**
 * Constructor de reportes · arma la tabla dinámica a partir de lo que devuelve ConstructorConsulta::agrupar().
 *
 * No suma nada: los subtotales y totales ya vienen calculados por SQL (GROUPING SETS). Aquí solo se
 * ordena, se aplica el «Top N», se aplanan los niveles para mostrarlos y se evalúan las filas y columnas
 * calculadas con ConstructorFormula.
 *
 * Resultado (lo que reciben la pantalla, el Excel y el PDF):
 *   columnas[]: {clave, etiqueta, tipo: dato|total|calculo, col (valor crudo de la columna o null), valor (índice), formato, semaforo}
 *   filas[]:    {tipo: grupo|hoja|encabezado|subtotal|total|calculo, nivel, etiqueta, ruta[], celdas[], formato?, semaforo?}
 */
class ConstructorPivotServicio
{
    public function __construct(private ConstructorConsultaServicio $consulta) {}

    public function construir(Carga $carga, array $config): array
    {
        $crudas = $this->consulta->agrupar($carga, $config);
        $res = $this->armar($crudas, $config);
        $res['carga'] = ['id' => $carga->FICA_ID, 'etiqueta' => $carga->etiqueta, 'anio' => $carga->FICA_ANIO, 'compania' => $carga->FICA_COMPANIA];

        return $res;
    }

    /** Arma la tabla a partir de las filas crudas (separado de la consulta para poder probarlo sin base de datos). */
    public function armar(array $crudas, array $config): array
    {
        $fuente = $config['fuente'];
        $nf = count($config['filas']);
        $conCol = (bool) $config['columnas'];
        $D = $nf + ($conCol ? 1 : 0);
        $nv = count($config['valores']);
        $avisos = [];

        // 1. Nodos del árbol de filas y claves de columna.
        $nodos = ['[]' => $this->nodo([], '', 0)];
        $colsVistas = [];
        foreach ($crudas as $r) {
            $nivel = 0;
            for ($i = 0; $i < $nf; $i++) {
                if (($r['g'] >> ($D - 1 - $i)) & 1) {
                    break;
                }
                $nivel++;
            }
            $colAgregada = ! $conCol || ($r['g'] & 1);
            $ruta = array_slice($r['d'], 0, $nivel);
            $k = json_encode($ruta);
            if (! isset($nodos[$k])) {
                $et = $nivel ? $this->consulta->etiqueta($config['filas'][$nivel - 1], $ruta[$nivel - 1], $fuente) : 'Total general';
                $nodos[$k] = $this->nodo($ruta, $et, $nivel);
            }
            if ($colAgregada) {
                $nodos[$k]['total'] = $r['v'];
            } else {
                $c = (string) $r['c'];
                $colsVistas[$c] = true;
                $nodos[$k]['celdas'][$c] = $r['v'];
            }
        }
        if (count($nodos) > ConstructorConsultaServicio::MAX_GRUPOS) {
            throw new InvalidArgumentException('El reporte tiene '.number_format(count($nodos), 0, ',', '.').' grupos: son demasiados para mostrarlos. Agregue filtros, quite un nivel de filas o use «Mostrar solo los primeros N».');
        }

        // 2. Hijos de cada nodo.
        foreach ($nodos as $k => $n) {
            if ($n['nivel'] > 0) {
                $padre = json_encode(array_slice($n['ruta'], 0, -1));
                $nodos[$padre]['hijos'][] = $k;
            }
        }

        // 3. Columnas en orden (mes en orden calendario; lo demás en orden natural).
        $claves = array_map('strval', array_keys($colsVistas));
        $tipoCol = $conCol ? ($this->consulta->campos($fuente)[$config['columnas']]['tipo'] ?? 'texto') : null;
        usort($claves, fn ($a, $b) => $this->comparar($a, $b, $tipoCol));
        if (! $conCol) {
            $claves = [];
        }

        $columnas = [];
        $formatoValor = fn ($i) => $config['valores'][$i]['formato'] ?? $config['formato']['tipo'];
        foreach ($claves as $c) {
            foreach ($config['valores'] as $i => $v) {
                $et = $this->consulta->etiqueta($config['columnas'], $c, $fuente);
                $columnas[] = ['clave' => "c:$c|$i", 'etiqueta' => $nv > 1 ? "$et · {$v['etiqueta']}" : $et, 'grupo' => $et, 'tipo' => 'dato', 'col' => $c, 'valor' => $i, 'formato' => $formatoValor($i)];
            }
        }
        if (! $conCol || $config['totales']['columnas']) {
            foreach ($config['valores'] as $i => $v) {
                $et = $conCol ? ($nv > 1 ? 'Total · '.$v['etiqueta'] : 'Total') : $v['etiqueta'];
                $columnas[] = ['clave' => "t|$i", 'etiqueta' => $et, 'grupo' => $conCol ? 'Total' : $v['etiqueta'], 'tipo' => 'total', 'col' => null, 'valor' => $i, 'formato' => $formatoValor($i)];
            }
        }

        // 4. Ocultar grupos en cero y ordenar.
        $valorDe = function (array $n, array $col) {
            return $col['tipo'] === 'total' ? ($n['total'][$col['valor']] ?? null) : ($n['celdas'][$col['col']][$col['valor']] ?? null);
        };
        $celdasDe = fn (array $n) => array_map(fn ($col) => $valorDe($n, $col), $columnas);
        $esCero = fn (array $n) => ! array_filter($celdasDe($n), fn ($x) => $x !== null && abs($x) >= 0.005);

        $ordenar = function (string $k) use (&$ordenar, &$nodos, $config, $esCero, $fuente) {
            $hijos = $nodos[$k]['hijos'];
            if ($config['ocultarCeros']) {
                $hijos = array_values(array_filter($hijos, fn ($h) => ! $esCero($nodos[$h])));
            }
            if ($hijos) {
                $nivel = $nodos[$hijos[0]]['nivel'];
                $tipo = $this->consulta->campos($fuente)[$config['filas'][$nivel - 1]]['tipo'] ?? 'texto';
                $dir = $config['orden']['dir'] === 'desc' ? -1 : 1;
                usort($hijos, function ($a, $b) use ($nodos, $config, $tipo, $dir) {
                    $A = $nodos[$a];
                    $B = $nodos[$b];
                    // «Otros» y «(Sin dato)» siempre al final.
                    $fa = $this->alFinal($A['ruta'][count($A['ruta']) - 1]);
                    $fb = $this->alFinal($B['ruta'][count($B['ruta']) - 1]);
                    if ($fa !== $fb) {
                        return $fa <=> $fb;
                    }
                    if ($config['orden']['por'] === 'valor') {
                        return $dir * (($A['total'][0] ?? 0) <=> ($B['total'][0] ?? 0));
                    }

                    return $dir * $this->comparar((string) end($A['ruta']), (string) end($B['ruta']), $tipo);
                });
            }
            $nodos[$k]['hijos'] = $hijos;
            foreach ($hijos as $h) {
                $ordenar($h);
            }
        };
        $ordenar('[]');

        // 5. Aplanar.
        $filas = [];
        $modo = $config['subtotales'];
        $aplanar = function (string $k) use (&$aplanar, &$filas, &$nodos, $celdasDe, $modo) {
            foreach ($nodos[$k]['hijos'] as $h) {
                $n = $nodos[$h];
                $base = ['nivel' => $n['nivel'], 'etiqueta' => $n['etiqueta'], 'ruta' => $n['ruta']];
                if (! $n['hijos']) {
                    $filas[] = $base + ['tipo' => 'hoja', 'celdas' => $celdasDe($n)];

                    continue;
                }
                if ($modo === 'arriba') {
                    $filas[] = $base + ['tipo' => 'grupo', 'celdas' => $celdasDe($n)];
                    $aplanar($h);
                } else {
                    $filas[] = $base + ['tipo' => 'encabezado', 'celdas' => null];
                    $aplanar($h);
                    if ($modo === 'abajo') {
                        $filas[] = ['tipo' => 'subtotal', 'nivel' => $n['nivel'], 'etiqueta' => 'Total '.$n['etiqueta'], 'ruta' => $n['ruta'], 'celdas' => $celdasDe($n)];
                    }
                }
            }
        };
        $aplanar('[]');
        $raiz = $nodos['[]'];
        if ($config['totales']['filas'] || ! $nf) {
            $filas[] = ['tipo' => 'total', 'nivel' => 0, 'etiqueta' => 'Total general', 'ruta' => [], 'celdas' => $celdasDe($raiz)];
        }

        // 6. Filas calculadas (evaluadas por columna).
        $porEtiqueta = [];
        foreach ($nodos as $k => $n) {
            if ($n['nivel'] === 0) {
                continue;
            }
            $et = ConstructorFormulaServicio::normalizarReferencia($n['etiqueta']);
            $porEtiqueta[$et][] = $k;
            $ruta = ConstructorFormulaServicio::normalizarReferencia(implode(' > ', array_map(fn ($i) => $nodos[json_encode(array_slice($n['ruta'], 0, $i + 1))]['etiqueta'], range(0, $n['nivel'] - 1))));
            $porEtiqueta[$ruta][] = $k;
            if (ConstructorFormulaServicio::normalizarReferencia((string) end($n['ruta'])) !== $et) {
                $porEtiqueta[ConstructorFormulaServicio::normalizarReferencia((string) end($n['ruta']))][] = $k;
            }
        }
        foreach ($porEtiqueta as $et => $ks) {
            // Si el mismo nombre aparece en varios niveles, gana el nivel más alto (el subtotal).
            usort($ks, fn ($a, $b) => $nodos[$a]['nivel'] <=> $nodos[$b]['nivel']);
            $porEtiqueta[$et] = $ks[0];
        }
        $calcFila = [];
        foreach ($config['calculos'] as $ci => $calc) {
            if ($calc['tipo'] !== 'fila') {
                continue;
            }
            try {
                $arbol = ConstructorFormulaServicio::analizar($calc['formula']);
            } catch (InvalidArgumentException $e) {
                $avisos[] = '«'.$calc['nombre'].'»: '.$e->getMessage();

                continue;
            }
            foreach (ConstructorFormulaServicio::referencias($arbol) as $ref) {
                if (! isset($porEtiqueta[$ref]) && ! isset($calcFila[$ref])) {
                    $avisos[] = '«'.$calc['nombre'].'»: no encontré el grupo «'.$ref.'» en las filas del reporte (revise los filtros o el nombre).';
                }
            }
            $celdas = [];
            foreach ($columnas as $j => $col) {
                $celdas[] = ConstructorFormulaServicio::evaluar($arbol, function ($ref) use ($porEtiqueta, $nodos, $raiz, $col, $valorDe, $calcFila, $j) {
                    if ($ref === 'total') {
                        return $valorDe($raiz, $col) ?? 0.0;
                    }
                    if (isset($calcFila[$ref])) {
                        return $calcFila[$ref][$j];
                    }
                    if (! isset($porEtiqueta[$ref])) {
                        return null;
                    }

                    return $valorDe($nodos[$porEtiqueta[$ref]], $col) ?? 0.0;
                });
            }
            $calcFila[ConstructorFormulaServicio::normalizarReferencia($calc['nombre'])] = $celdas;
            $filas[] = ['tipo' => 'calculo', 'nivel' => 0, 'etiqueta' => $calc['nombre'], 'ruta' => null, 'celdas' => $celdas, 'formato' => $calc['formato'], 'semaforo' => $calc['semaforo'], 'grafica' => $calc['grafica'], 'calculo' => $ci];
        }

        // 7. Columnas calculadas (evaluadas por fila).
        $porColumna = [];
        foreach ($columnas as $j => $col) {
            $porColumna[ConstructorFormulaServicio::normalizarReferencia($col['etiqueta'])] = $j;
            if ($col['tipo'] === 'total' && $nv > 1) {
                $porColumna[ConstructorFormulaServicio::normalizarReferencia($config['valores'][$col['valor']]['etiqueta'])] = $j;
            }
        }
        $totalJ = null;
        foreach ($columnas as $j => $col) {
            if ($col['tipo'] === 'total') {
                $totalJ = $j;
                break;
            }
        }
        foreach ($config['calculos'] as $ci => $calc) {
            if ($calc['tipo'] !== 'columna') {
                continue;
            }
            try {
                $arbol = ConstructorFormulaServicio::analizar($calc['formula']);
            } catch (InvalidArgumentException $e) {
                $avisos[] = '«'.$calc['nombre'].'»: '.$e->getMessage();

                continue;
            }
            foreach (ConstructorFormulaServicio::referencias($arbol) as $ref) {
                if (! isset($porColumna[$ref])) {
                    $avisos[] = '«'.$calc['nombre'].'»: no encontré la columna «'.$ref.'» (revise el nombre o los filtros).';
                }
            }
            $j = count($columnas);
            foreach ($filas as &$f) {
                if ($f['celdas'] === null) {
                    continue;
                }
                $celdas = $f['celdas'];
                $f['celdas'][] = ConstructorFormulaServicio::evaluar($arbol, function ($ref) use ($porColumna, $celdas, $totalJ) {
                    if ($ref === 'total') {
                        return $totalJ === null ? null : ($celdas[$totalJ] ?? 0.0);
                    }

                    return isset($porColumna[$ref]) ? ($celdas[$porColumna[$ref]] ?? 0.0) : null;
                });
            }
            unset($f);
            $columnas[] = ['clave' => "k|$ci", 'etiqueta' => $calc['nombre'], 'grupo' => $calc['nombre'], 'tipo' => 'calculo', 'col' => null, 'valor' => null, 'formato' => $calc['formato'], 'semaforo' => $calc['semaforo']];
            $porColumna[ConstructorFormulaServicio::normalizarReferencia($calc['nombre'])] = $j;
        }

        $campos = $this->consulta->campos($fuente);

        return [
            'columnas' => $columnas,
            'filas' => $filas,
            'encabezados' => [
                'filas' => array_map(fn ($c) => $campos[$c]['etiqueta'] ?? $c, $config['filas']),
                'columna' => $conCol ? ($campos[$config['columnas']]['etiqueta'] ?? $config['columnas']) : null,
                'valores' => array_map(fn ($v) => $v['etiqueta'], $config['valores']),
            ],
            // Sin datos (filtros que no dejan nada) los avisos de «no encontré» solo confunden.
            'avisos' => count($nodos) > 1 ? array_values(array_unique($avisos)) : array_values(array_filter(array_unique($avisos), fn ($a) => ! str_contains($a, 'no encontré'))),
            'grupos' => count($nodos) - 1,
        ];
    }

    private function nodo(array $ruta, string $etiqueta, int $nivel): array
    {
        return ['ruta' => $ruta, 'etiqueta' => $etiqueta, 'nivel' => $nivel, 'celdas' => [], 'total' => [], 'hijos' => []];
    }

    private function alFinal(?string $v): int
    {
        return in_array($v, [ConstructorConsultaServicio::OTROS, MovimientosServicio::SIN_DATO], true) ? 1 : 0;
    }

    private function comparar(string $a, string $b, ?string $tipo): int
    {
        if (in_array($tipo, ['mes', 'numero'], true) && is_numeric($a) && is_numeric($b)) {
            // El mes 0 («sin mes») va al final.
            if ($tipo === 'mes' && ((int) $a === 0 || (int) $b === 0)) {
                return ((int) $a === 0) <=> ((int) $b === 0);
            }

            return (float) $a <=> (float) $b;
        }

        return strnatcasecmp($a, $b);
    }
}
