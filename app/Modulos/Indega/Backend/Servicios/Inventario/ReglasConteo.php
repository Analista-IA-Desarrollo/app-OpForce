<?php

namespace App\Modulos\Indega\Backend\Servicios\Inventario;

/**
 * Reglas de los conteos cíclicos del WMS. Lógica PURA (no toca la base): ConteoServicio lee los saldos, el
 * consumo y los conteos anteriores, y usa esto para decidir qué contar cada día y cómo queda un conteo.
 *
 *  - Clase ABC por rotación (Pareto de unidades despachadas): A = el primer 80 %, B = hasta el 95 %, C = el resto
 *    y lo que no se mueve.
 *  - Cada clase se cuenta cada N días (A 7, B 15, C 30 por defecto). Primero lo imposible (saldo físico esperado
 *    negativo), luego lo que nunca se ha contado (A antes que B y C) y luego lo más vencido.
 *  - Conteo ciego: si el primer conteo no cuadra, se pide un segundo; si el segundo tampoco, espera aprobación.
 */
final class ReglasConteo
{
    const POR_DIA = 20;

    const DIAS = ['A' => 7, 'B' => 15, 'C' => 30];

    const CORTE_A = 0.80;

    const CORTE_B = 0.95;

    /** Abiertos (no se crea otro conteo de la misma línea) y los que se cuentan en el celular. */
    const ABIERTOS = ['pendiente', 'recontar', 'por_aprobar'];

    const POR_CONTAR = ['pendiente', 'recontar'];

    /** Cerrados con un número válido (cuentan como «ya contado» para la frecuencia). */
    const CONTADOS = ['cuadrado', 'ajustado'];

    /** Por qué se pidió el conteo. */
    const ORIGENES = ['negativo', 'nunca', 'vencido', 'manual', 'hallazgo', 'recuento', 'reubicado'];

    /**
     * Clase ABC de cada SKU según lo que salió. $consumo: [sku => unidades]. Los SKU sin consumo no salen aquí
     * (son C). El de mayor rotación siempre es A aunque él solo pase del 80 %.
     *
     * @return array<string,string>
     */
    public static function abc(array $consumo): array
    {
        $c = array_filter($consumo, fn ($n) => $n > 0);
        arsort($c);
        $total = array_sum($c);
        $acum = 0;
        $out = [];
        foreach ($c as $sku => $n) {
            $antes = $acum / $total;
            $acum += $n;
            $out[(string) $sku] = $antes < self::CORTE_A ? 'A' : ($antes < self::CORTE_B ? 'B' : 'C');
        }

        return $out;
    }

    /**
     * Elige qué contar hoy. Cada candidato: ['clase' => A|B|C, 'dias' => días desde el último conteo (null = nunca),
     * 'imposible' => bool (saldo físico esperado < 0), …]. Devuelve como mucho $cupo candidatos, cada uno con su
     * 'origen' (negativo | nunca | vencido), en orden de prioridad.
     */
    public static function elegir(array $candidatos, int $cupo, array $frecuencia = self::DIAS): array
    {
        if ($cupo <= 0) {
            return [];
        }
        $peso = ['A' => 0, 'B' => 1, 'C' => 2];
        $listos = [];
        foreach ($candidatos as $c) {
            $clase = $c['clase'] ?? 'C';
            $f = max(1, (int) ($frecuencia[$clase] ?? self::DIAS['C']));
            if (! empty($c['imposible'])) {
                $c['origen'] = 'negativo';
                $orden = [0, $peso[$clase] ?? 2, 0];
            } elseif (($c['dias'] ?? null) === null) {
                $c['origen'] = 'nunca';
                $orden = [1, $peso[$clase] ?? 2, 0];
            } elseif ($c['dias'] >= $f) {
                $c['origen'] = 'vencido';
                $orden = [2, 0, -$c['dias'] / $f];
            } else {
                continue;
            }
            $c['_orden'] = $orden;
            $listos[] = $c;
        }
        usort($listos, fn ($a, $b) => $a['_orden'] <=> $b['_orden']);

        return array_map(function ($c) {
            unset($c['_orden']);

            return $c;
        }, array_slice($listos, 0, $cupo));
    }

    /** Estado después de un conteo: cuadra → cerrado; no cuadra → segundo conteo; el segundo no cuadra → aprobación. */
    public static function evaluar(int $diferencia, bool $esRecuento): string
    {
        if ($diferencia === 0) {
            return 'cuadrado';
        }

        return $esRecuento ? 'por_aprobar' : 'recontar';
    }

    /** Movimiento del kardex que corrige una diferencia (contado − esperado), o null si no hay nada que ajustar. */
    public static function ajuste(int $diferencia): ?array
    {
        return $diferencia === 0 ? null : ['tipo' => $diferencia > 0 ? 'ajuste_entrada' : 'ajuste_salida', 'cantidad' => abs($diferencia)];
    }

    /** Exactitud del inventario: % de líneas que cuadraron en el primer conteo. null si no hay conteos. */
    public static function exactitud(array $diferenciasPrimerConteo): ?float
    {
        $n = count($diferenciasPrimerConteo);
        if (! $n) {
            return null;
        }

        return round(100 * count(array_filter($diferenciasPrimerConteo, fn ($d) => (int) $d === 0)) / $n, 1);
    }

    /** Mensaje de error del plan, o null si está bien. */
    public static function validarPlan(int $porDia, array $dias): ?string
    {
        if ($porDia < 1 || $porDia > 500) {
            return 'Las líneas por día van de 1 a 500.';
        }
        foreach (['A', 'B', 'C'] as $k) {
            $d = $dias[$k] ?? null;
            if (! is_int($d) || $d < 1 || $d > 365) {
                return "Los días de la clase {$k} van de 1 a 365.";
            }
        }
        if ($dias['A'] > $dias['B'] || $dias['B'] > $dias['C']) {
            return 'La clase A se cuenta más seguido que la B, y la B más que la C (días A ≤ B ≤ C).';
        }

        return null;
    }
}
