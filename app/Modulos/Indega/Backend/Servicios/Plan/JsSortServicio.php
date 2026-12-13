<?php

namespace App\Modulos\Indega\Backend\Servicios\Plan;

/**
 * Ordenamiento igual al de Array.prototype.sort de los navegadores (TimSort de V8): para listas
 * cortas busca la primera corrida y completa con inserción binaria. Se usa en el plan por capas
 * porque sus comparadores (peso «parecido» ±15 %) no son transitivos: con otro algoritmo el
 * resultado podría salir distinto al de la app original.
 */
class JsSortServicio
{
    public static function sort(array $a, callable $cmp): array
    {
        $a = array_values($a);
        $n = count($a);
        if ($n < 2) {
            return $a;
        }
        $c = function ($x, $y) use ($cmp) {
            $o = $cmp($x, $y);

            return is_float($o) && is_nan($o) ? 0 : $o;
        };
        // Primera corrida (ascendente, o estrictamente descendente que se invierte).
        $run = 2;
        $desc = $c($a[1], $a[0]) < 0;
        $prev = $a[1];
        for ($i = 2; $i < $n; $i++) {
            $o = $c($a[$i], $prev);
            if ($desc ? $o >= 0 : $o < 0) {
                break;
            }
            $prev = $a[$i];
            $run++;
        }
        if ($desc) {
            $a = array_merge(array_reverse(array_slice($a, 0, $run)), array_slice($a, $run));
        }
        // Inserción binaria del resto.
        for ($s = $run; $s < $n; $s++) {
            $pivot = $a[$s];
            $l = 0;
            $r = $s;
            while ($l < $r) {
                $m = $l + (($r - $l) >> 1);
                if ($c($pivot, $a[$m]) < 0) {
                    $r = $m;
                } else {
                    $l = $m + 1;
                }
            }
            for ($k = $s; $k > $l; $k--) {
                $a[$k] = $a[$k - 1];
            }
            $a[$l] = $pivot;
        }

        return $a;
    }
}
