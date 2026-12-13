<?php

namespace App\Modulos\Indega\Backend\Servicios\Plan;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;

/**
 * Plan de armado CAPA POR CAPA (port de frontend/services/plan-armado.ts). Le dice al armador qué
 * poner en cada cama de la estiba, de abajo hacia arriba:
 *
 *  1. Camas completas abajo (el marbete MBT trae «Camas» y «Sobra»); lo más pesado más abajo.
 *  2. Camas parejas de altura (±3 cm); si hay que juntar alturas distintas, lleva cartón.
 *  3. Lo pesado abajo, lo liviano arriba. 4. Menos capas y menos productos partidos.
 *  5. Alto y peso de la estiba: se avisa si pasan el máximo; y si un producto queda con más camas
 *     encima de las que aguanta (Altura del maestro).
 *
 * Cajas por cama, en este orden: el marbete ((cajas − sobra) ÷ camas), el tendido del maestro, lo
 * aprendido por SKU, lo aprendido por formato, las medidas de la caja, una estimación por volumen.
 *
 * Es una guía. Lógica pura: recibe los productos como los ve la app (codigo, descripcion,
 * cantidad, camas, sobra, grupo) y devuelve el plan con la misma forma que el original.
 */
class PlanArmadoServicio
{
    /** Tolerancia de altura para que una capa quede pareja, cm. */
    public const TOL_ALTO = 3;

    /** Desnivel máximo que se compensa con un cartón, cm. */
    public const MAX_DESNIVEL = 8;

    protected const EPS = 1e-6;

    /**
     * Opciones del plan sacadas de la bodega: lo aprendido de las cargas MBT, las medidas por
     * formato, la estiba y, del maestro de productos, solo los SKU que se van a armar.
     */
    public static function opciones(Bodega $b, array $skus = []): array
    {
        $norm = array_values(array_unique(array_filter(array_map(fn ($s) => MaestroServicio::normSku($s), $skus))));
        $items = [];
        if ($norm) {
            foreach (MaestroProducto::where('BODE_ID', $b->BODE_ID)->whereIn('MAPM_SKU', $norm)->get() as $m) {
                $items[$m->MAPM_SKU] = $m->item();
            }
        }

        return [
            'aprendidoSku' => (array) $b->cfg('cajasPorCama', []),
            'aprendidoFormato' => (array) $b->cfg('cajasPorCamaFormato', []),
            'formatos' => (array) $b->cfg('formatos', []),
            'estiba' => (array) $b->cfg('estiba', []),
            'maestro' => ['items' => $items],
        ];
    }

    public static function descripcionBase(?string $d): string
    {
        return preg_replace('/\s*\(\+\d+\s*und\)\s*$/i', '', (string) $d);
    }

    protected static function tiene(array $p, string $k): bool
    {
        return array_key_exists($k, $p) && $p[$k] !== null;
    }

    public static function calcular(array $products, array $op = []): array
    {
        $EPS = self::EPS;
        $estiba = array_merge(FormatosServicio::ESTIBA_DEFECTO, array_filter((array) ($op['estiba'] ?? []), fn ($v) => $v !== null));
        $porCama = [];
        $datos = [];
        foreach (array_values($products) as $idx => $p) {
            $cantidad = (int) max(0, FormatosServicio::round((float) ($p['cantidad'] ?? 0)));
            $f = FormatosServicio::formatoDe(self::descripcionBase($p['descripcion'] ?? ''));
            $med = (array) ($op['formatos'][$f['clave']] ?? []);
            $cpc = null;
            $fuente = 'estimado';
            $mae = MaestroServicio::item($op['maestro'] ?? null, (string) ($p['codigo'] ?? ''));
            $sobra = (int) ($p['sobra'] ?? 0);
            $codigo = (string) ($p['codigo'] ?? '');
            if (! empty($p['camas']) && $p['camas'] > 0 && $cantidad > $sobra) {
                $cpc = (int) FormatosServicio::round(($cantidad - $sobra) / $p['camas']);
                $fuente = 'marbete';
            } elseif (! empty($mae['t'])) {
                $cpc = (int) $mae['t'];
                $fuente = 'maestro';
            } elseif (($op['aprendidoSku'][$codigo] ?? 0) > 0) {
                $cpc = (int) $op['aprendidoSku'][$codigo];
                $fuente = 'aprendido';
            } elseif (($op['aprendidoFormato'][$f['clave']] ?? 0) > 0) {
                $cpc = (int) $op['aprendidoFormato'][$f['clave']];
                $fuente = 'formato';
            } elseif ($porMed = FormatosServicio::cajasPorCamaPorMedidas($med, $estiba)) {
                $cpc = $porMed;
                $fuente = 'medidas';
            }
            if (! $cpc) {
                $cpc = FormatosServicio::cajasPorCamaEstimadas($f);
            }
            $cpc = max(1, $cpc);
            $porCama[$codigo] = ['cajas' => $cpc, 'fuente' => $fuente];
            if ($cantidad <= 0) {
                continue;
            }
            $datos[] = (object) [
                'idx' => $idx, 'p' => $p, 'cantidad' => $cantidad, 'cpc' => $cpc,
                'alto' => ! empty($med['alto']) ? (float) $med['alto'] : FormatosServicio::altoEstimado($f, $mae['a'] ?? null),
                'peso' => ! empty($med['peso']) ? (float) $med['peso'] : FormatosServicio::pesoSugerido($f),
                'grupo' => (int) ($p['grupo'] ?? 0), 'maxCamas' => ! empty($mae['a']) ? (int) $mae['a'] : null,
                'largo' => ! empty($med['largo']) ? (float) $med['largo'] : null, 'ancho' => ! empty($med['ancho']) ? (float) $med['ancho'] : null,
            ];
        }

        // Abajo lo más pesado; pesos parecidos (±15 %): lo que aguanta menos camas, lo más alto, el grupo del PDF.
        $orden = JsSortServicio::sort($datos, function ($a, $b) use ($EPS) {
            $rel = abs($a->peso - $b->peso) / max($a->peso, $b->peso, $EPS);
            if ($rel > 0.15) {
                return $b->peso - $a->peso;
            }
            if (($a->maxCamas ?: 99) !== ($b->maxCamas ?: 99)) {
                return ($a->maxCamas ?: 99) - ($b->maxCamas ?: 99);
            }
            if (abs($a->alto - $b->alto) > self::TOL_ALTO) {
                return $b->alto - $a->alto;
            }
            if ($a->grupo !== $b->grupo) {
                return $a->grupo - $b->grupo;
            }

            return ($b->cantidad - $a->cantidad) ?: ($a->idx - $b->idx);
        });

        $llenar = function ($b, $d, $cajas) {
            $b->items[] = (object) ['d' => $d, 'cajas' => $cajas];
            $b->llenado = min(1, $b->llenado + $cajas / $d->cpc);
        };
        $altoDe = fn ($b) => max(array_map(fn ($i) => $i->d->alto, $b->items));
        $bajoDe = fn ($b) => min(array_map(fn ($i) => $i->d->alto, $b->items));
        $pesoDe = fn ($b) => array_sum(array_map(fn ($i) => $i->cajas * $i->d->peso, $b->items));
        $nuevo = fn ($tipo) => (object) ['tipo' => $tipo, 'items' => [], 'llenado' => 0];
        $borradores = [];

        // 1) Camas completas. Si el marbete trae camas (MBT), manda SAP; si no, cuando alcanza para una cama.
        $conDatoSap = false;
        foreach ($products as $p) {
            if (self::tiene($p, 'camas')) {
                $conDatoSap = true;
                break;
            }
        }
        $resto = [];
        foreach ($orden as $d) {
            $camas = $conDatoSap ? (int) ($d->p['camas'] ?? 0) : (int) floor($d->cantidad / $d->cpc);
            $quedan = $d->cantidad;
            for ($c = 0; $c < $camas && $quedan >= $d->cpc; $c++) {
                $b = $nuevo('completa');
                $llenar($b, $d, $d->cpc);
                $borradores[] = $b;
                $quedan -= $d->cpc;
            }
            $resto[$d->idx] = $quedan;
        }

        // 2) Sobras por clase de altura (±3 cm), en capas parejas con «mejor ajuste».
        $piezas = [];
        foreach ($orden as $d) {
            if (($resto[$d->idx] ?? 0) > 0) {
                $piezas[] = (object) ['d' => $d, 'q' => $resto[$d->idx]];
            }
        }
        $porAlto = JsSortServicio::sort($piezas, fn ($a, $b) => $b->d->alto - $a->d->alto);
        $clases = [];
        foreach ($porAlto as $x) {
            $u = count($clases) - 1;
            if ($u >= 0 && $clases[$u][0]->d->alto - $x->d->alto <= self::TOL_ALTO) {
                $clases[$u][] = $x;
            } else {
                $clases[] = [$x];
            }
        }
        $frac = fn ($x) => $x->q / $x->d->cpc;
        $reparto0 = fn ($x) => ((int) ($x->d->p['camas'] ?? 0)) > 0 ? 1 : 0;
        $incompletas = [];
        foreach ($clases as $clase) {
            $lista = JsSortServicio::sort($clase, fn ($a, $b) => ($b->d->peso - $a->d->peso) ?: ($reparto0($b) - $reparto0($a)));
            $vivo = fn () => array_filter($lista, fn ($x) => $x->q > 0);
            while ($vivo()) {
                $b = $nuevo('mixta');
                $espacio = 1;
                $poner = function ($x) use (&$espacio, $b, $llenar, $EPS) {
                    $n = min($x->q, (int) floor($espacio * $x->d->cpc + $EPS));
                    if ($n < 1) {
                        return false;
                    }
                    $llenar($b, $x->d, $n);
                    $x->q -= $n;
                    $espacio = max(0, $espacio - $n / $x->d->cpc);

                    return true;
                };
                $poner(array_values($vivo())[0]);
                while ($espacio > $EPS) {
                    $vivas = array_values(array_filter($lista, fn ($x) => $x->q > 0 && floor($espacio * $x->d->cpc + $EPS) >= 1));
                    if (! $vivas) {
                        break;
                    }
                    $enteras = array_values(array_filter($vivas, fn ($x) => $frac($x) <= $espacio + $EPS));
                    $x = $enteras ? JsSortServicio::sort($enteras, fn ($a, $c) => ($frac($c) - $frac($a)) ?: ($c->d->peso - $a->d->peso))[0] : $vivas[0];
                    if (! $poner($x)) {
                        break;
                    }
                }
                if ($b->llenado >= 1 - $EPS) {
                    $borradores[] = $b;
                } else {
                    $incompletas[] = $b;
                }
            }
        }

        // 3) Como un armador: las sobras no se apilan en varias capas a medias; se juntan y se
        //    llenan camas completas una tras otra (alto parecido); solo la última puede quedar a medias.
        $sobras = [];
        foreach ($incompletas as $b) {
            foreach ($b->items as $it) {
                if (isset($sobras[$it->d->idx])) {
                    $sobras[$it->d->idx]->q += $it->cajas;
                } else {
                    $sobras[$it->d->idx] = (object) ['d' => $it->d, 'q' => $it->cajas];
                }
            }
        }
        // Map de JS: orden de inserción.
        $pendientes = JsSortServicio::sort(array_values($sobras), fn ($a, $b) => ($b->d->alto - $a->d->alto) ?: ($b->d->peso - $a->d->peso));
        $verter = function (array $piezas, bool $parejas) use ($nuevo, $llenar, $altoDe, $bajoDe, $EPS) {
            $out = [];
            while (array_filter($piezas, fn ($x) => $x->q > 0)) {
                $b = $nuevo('mixta');
                $espacio = 1;
                while ($espacio > $EPS) {
                    $vivas = array_values(array_filter($piezas, fn ($x) => $x->q > 0 && floor($espacio * $x->d->cpc + $EPS) >= 1));
                    if (! $vivas) {
                        break;
                    }
                    $alto0 = $b->items ? $altoDe($b) : $vivas[0]->d->alto;
                    $bajo0 = $b->items ? $bajoDe($b) : $vivas[0]->d->alto;
                    $cerca = array_values(array_filter($vivas, fn ($x) => max($alto0, $x->d->alto) - min($bajo0, $x->d->alto) <= self::MAX_DESNIVEL));
                    if ($parejas && ! $cerca) {
                        break;
                    }
                    $pool = $cerca ?: $vivas;
                    $enteras = JsSortServicio::sort(array_values(array_filter($pool, fn ($x) => $x->q / $x->d->cpc <= $espacio + $EPS)), fn ($a, $c) => $c->q / $c->d->cpc - $a->q / $a->d->cpc);
                    $x = $enteras[0] ?? $pool[0];
                    $n = min($x->q, (int) floor($espacio * $x->d->cpc + $EPS));
                    $llenar($b, $x->d, $n);
                    $x->q -= $n;
                    $espacio = max(0, $espacio - $n / $x->d->cpc);
                }
                if (! $b->items) {
                    break;
                }
                $out[] = $b;
            }

            return $out;
        };
        $parejas = $verter(array_map(fn ($x) => clone $x, $pendientes), true);
        $llenasP = array_values(array_filter($parejas, fn ($b) => $b->llenado >= 0.9));
        $restantes = array_values(array_filter($parejas, fn ($b) => $b->llenado < 0.9));
        // Capas a medias de distinto alto: se juntan de a dos (las de alto más parecido) mientras quepan.
        for (; ;) {
            $mejor = null;
            for ($i = 0; $i < count($restantes); $i++) {
                for ($j = $i + 1; $j < count($restantes); $j++) {
                    $A = $restantes[$i];
                    $B = $restantes[$j];
                    if ($A->llenado + $B->llenado > 1 + $EPS) {
                        continue;
                    }
                    $gap = max($altoDe($A), $altoDe($B)) - min($bajoDe($A), $bajoDe($B));
                    if (! $mejor || $gap < $mejor['gap']) {
                        $mejor = ['i' => $i, 'j' => $j, 'gap' => $gap];
                    }
                }
            }
            if (! $mejor) {
                break;
            }
            $A = $restantes[$mejor['i']];
            $B = $restantes[$mejor['j']];
            array_push($A->items, ...$B->items);
            $A->llenado = min(1, $A->llenado + $B->llenado);
            array_splice($restantes, $mejor['j'], 1);
        }
        array_push($borradores, ...$llenasP, ...$restantes);

        // 4) Orden de abajo hacia arriba: llenas (≥ 90 %) de la más densa a la más liviana; arriba las incompletas.
        $llena = fn ($b) => $b->llenado >= 0.9;
        $aguanta = fn ($b) => min(array_map(fn ($i) => $i->d->maxCamas ?: 99, $b->items));
        $densidad = fn ($b) => $pesoDe($b) / max($b->llenado, $EPS);
        $borradores = JsSortServicio::sort($borradores, function ($a, $b) use ($llena, $aguanta, $densidad, $altoDe, $EPS) {
            if ($llena($a) !== $llena($b)) {
                return $llena($a) ? -1 : 1;
            }
            if (! $llena($a)) {
                $r = abs($densidad($a) - $densidad($b)) / max($densidad($a), $densidad($b), $EPS);

                return $r > 0.25 ? $densidad($b) - $densidad($a) : $b->llenado - $a->llenado;
            }
            $rel = abs($densidad($a) - $densidad($b)) / max($densidad($a), $densidad($b), $EPS);
            if ($rel > 0.1) {
                return $densidad($b) - $densidad($a);
            }
            if ($aguanta($a) !== $aguanta($b)) {
                return $aguanta($a) - $aguanta($b);
            }
            if ($a->tipo !== $b->tipo) {
                return $a->tipo === 'completa' ? -1 : 1;
            }

            return $altoDe($b) - $altoDe($a);
        });

        $capas = [];
        $reparto = [];
        $total = count($borradores);
        foreach ($borradores as $i => $b) {
            $n = $i + 1;
            $items = JsSortServicio::sort($b->items, fn ($x, $y) => $y->d->peso - $x->d->peso);
            $alto = $altoDe($b);
            $capas[] = [
                'n' => $n, 'tipo' => $b->tipo,
                'items' => array_map(fn ($x) => array_merge(
                    ['idx' => $x->d->idx, 'codigo' => (string) $x->d->p['codigo'], 'descripcion' => $x->d->p['descripcion'] ?? '', 'cajas' => $x->cajas, 'alto' => $x->d->alto, 'porCama' => $x->d->cpc],
                    $x->d->largo && $x->d->ancho ? ['largo' => $x->d->largo, 'ancho' => $x->d->ancho] : []
                ), $items),
                'llenado' => $b->llenado, 'alto' => $alto, 'desnivel' => $alto - $bajoDe($b),
                // Cartón encima de toda capa que lleve otra encima.
                'carton' => $i < $total - 1, 'peso' => $pesoDe($b),
            ];
            foreach ($items as $x) {
                $reparto[$x->d->idx][] = ['capa' => $n, 'cajas' => $x->cajas];
            }
        }
        foreach ($reparto as &$r) {
            usort($r, fn ($a, $b) => $a['capa'] <=> $b['capa']);
        }
        unset($r);
        ksort($reparto);

        $altoTotal = array_sum(array_column($capas, 'alto'));
        $pesoTotal = (int) FormatosServicio::round(array_sum(array_column($capas, 'peso')));
        $avisos = [];
        if ($estiba['altoMax'] > 0 && $altoTotal > $estiba['altoMax']) {
            $avisos[] = 'La carga queda de unos '.FormatosServicio::num($altoTotal)." cm y pasa el máximo de {$estiba['altoMax']} cm: habla con tu supervisor para partirla en dos estibas.";
        }
        if ($estiba['pesoMax'] > 0 && $pesoTotal > $estiba['pesoMax']) {
            $avisos[] = "La estiba pesa unos {$pesoTotal} kg y pasa el máximo de {$estiba['pesoMax']} kg.";
        }
        // Altura del maestro: un producto no debe quedar en una pila más alta de lo que aguanta.
        $yaAvisado = [];
        $porIdx = [];
        foreach ($datos as $d) {
            $porIdx[$d->idx] = $d;
        }
        foreach ($capas as $c) {
            $pila = count($capas) - $c['n'] + 1;
            foreach ($c['items'] as $it) {
                $d = $porIdx[$it['idx']] ?? null;
                $mx = $d?->maxCamas;
                if (! $d || ! $mx || $pila <= $mx || isset($yaAvisado[$it['idx']])) {
                    continue;
                }
                $yaAvisado[$it['idx']] = true;
                $avisos[] = self::descripcionBase($d->p['descripcion'] ?? '')." aguanta máximo {$mx} camas apiladas y en este plan queda en la capa {$c['n']} con ".($pila - 1).' encima: refuerza con cartón y revisa que no se aplaste, o lleva las capas de arriba a otra estiba.';
            }
        }
        // Partido = la sobra quedó repartida en dos o más capas mixtas.
        $partidos = count(array_filter($reparto, fn ($r) => count(array_filter($r, fn ($x) => ($capas[$x['capa'] - 1]['tipo'] ?? null) === 'mixta')) > 1));

        return ['capas' => $capas, 'reparto' => $reparto, 'porCama' => $porCama, 'altoTotal' => $altoTotal, 'pesoTotal' => $pesoTotal,
            'avisos' => $avisos, 'partidos' => $partidos, 'estiba' => $estiba];
    }

    /** El plan listo para JSON (reparto y porCama siempre como objeto). */
    public static function paraVista(array $products, array $op = []): array
    {
        $p = self::calcular($products, $op);
        $p['reparto'] = (object) $p['reparto'];
        $p['porCama'] = (object) $p['porCama'];

        return $p;
    }

    // ─── Aprendizaje desde las cargas MBT ─────────────────────────────────

    protected static function moda(array $acc): array
    {
        $out = [];
        foreach ($acc as $k => $vs) {
            $cuenta = [];
            foreach ($vs as $v) {
                $cuenta[$v] = ($cuenta[$v] ?? 0) + 1;
            }
            $pares = [];
            foreach ($cuenta as $v => $n) {
                $pares[] = [$v, $n];
            }
            usort($pares, fn ($a, $b) => ($b[1] <=> $a[1]) ?: ($b[0] <=> $a[0]));
            $out[(string) $k] = (int) $pares[0][0];
        }

        return $out;
    }

    protected static function valoresCama(array $rows, callable $clave): array
    {
        $acc = [];
        foreach ($rows as $r) {
            if (empty($r['camas']) || $r['camas'] < 1) {
                continue;
            }
            $v = ($r['cantidad'] - ($r['sobra'] ?? 0)) / $r['camas'];
            if (! is_finite($v) || $v < 1 || round($v) != $v) {
                continue;
            }
            $k = $clave($r);
            if ($k === null || $k === '') {
                continue;
            }
            $acc[$k][] = (int) $v;
        }

        return $acc;
    }

    /** Cajas por cama que enseña una carga MBT, por SKU (el valor más repetido). */
    public static function aprenderCajasPorCama(array $rows): array
    {
        return self::moda(self::valoresCama($rows, fn ($r) => (string) $r['codigo']));
    }

    /** Cajas por cama que enseña una carga MBT, por formato de caja. */
    public static function aprenderCajasPorCamaFormato(array $rows): array
    {
        return self::moda(self::valoresCama($rows, fn ($r) => ! empty($r['descripcion']) ? FormatosServicio::formatoDe(self::descripcionBase($r['descripcion']))['clave'] : null));
    }
}
