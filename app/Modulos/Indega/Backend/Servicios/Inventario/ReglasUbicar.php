<?php

namespace App\Modulos\Indega\Backend\Servicios\Inventario;

/**
 * Ubicación sugerida (putaway): a dónde llevar lo que llegó. Lógica pura, sin base de datos.
 *
 * Cada candidata es una ubicación activa de reserva, piso o picking con:
 *   ['codigo', 'tipo', 'nivel', 'area', 'pasillo', 'capacidad' (pallets o null), 'skuFijo', 'familiaId',
 *    'ocupados' (pallets que ya tiene, contando las tareas que van hacia ella), 'skus' (SKUs que tiene)]
 *
 * Orden de preferencia (rotación, tamaño y espacio libre):
 *   1. su lugar fijo (SKU fijo de la ubicación), si cabe;
 *   2. juntar con el mismo SKU donde todavía hay espacio;
 *   3. una ubicación de su familia (o del mismo pasillo que las de su familia);
 *   4. una reserva vacía: lo que más sale (clase A) abajo, lo que menos sale (C) arriba.
 * Sin capacidad cargada no se sabe si cabe: se sugiere, pero después de las que sí se sabe.
 * No se mezclan productos distintos en un rack (en el piso sí).
 */
class ReglasUbicar
{
    /** Cuántas opciones se muestran. */
    const OPCIONES = 3;

    /** Tipos de ubicación a los que se lleva lo recibido. */
    const TIPOS_DESTINO = ['reserva', 'piso', 'picking'];

    /** Pallets que ocupa una cantidad (redondeado hacia arriba; sin tamaño de pallet, 1 por línea). */
    public static function pallets(int $unidades, ?int $porPallet): int
    {
        if ($unidades <= 0) {
            return 0;
        }

        return $porPallet && $porPallet > 0 ? (int) ceil($unidades / $porPallet) : 1;
    }

    /** Espacio libre en pallets (null = no se sabe: la ubicación no tiene capacidad). */
    public static function libre(?int $capacidad, int $ocupados): ?int
    {
        return $capacidad === null || $capacidad <= 0 ? null : max(0, $capacidad - $ocupados);
    }

    /** Nivel como número (N1 → 1, «02» → 2; sin número → 0). */
    public static function nivel(?string $nivel): int
    {
        return preg_match('/(\d+)/', (string) $nivel, $m) ? (int) $m[1] : 0;
    }

    /**
     * Ordena las candidatas para un SKU. Devuelve como mucho $max opciones: cada una es la candidata más
     * 'razon' (texto corto), 'libre' (pallets o null) y 'cabe' (true, o null si no se sabe).
     *
     * @param  array{sku:string,familiaId:?int,clase:string,pallets:int,pasillosFamilia?:array}  $p
     */
    public static function sugerir(array $p, array $candidatas, int $max = self::OPCIONES): array
    {
        $sku = $p['sku'];
        $necesita = max(1, (int) $p['pallets']);
        $pasillos = $p['pasillosFamilia'] ?? [];
        $out = [];
        foreach ($candidatas as $c) {
            if (! in_array($c['tipo'], self::TIPOS_DESTINO, true)) {
                continue;
            }
            $fijo = $c['skuFijo'] ?? null;
            if ($fijo && $fijo !== $sku) {
                continue; // es el lugar de otro producto
            }
            $skus = $c['skus'] ?? [];
            $libre = self::libre($c['capacidad'] ?? null, (int) ($c['ocupados'] ?? 0));
            $cabe = $libre === null ? null : $libre >= $necesita;
            if ($cabe === false) {
                continue;
            }
            $mismo = in_array($sku, $skus, true);
            $otros = array_values(array_diff($skus, [$sku]));
            if ($c['tipo'] === 'picking' && ! $fijo && ! $mismo) {
                continue; // al picking solo va lo que es de esa posición
            }
            if ($otros && $c['tipo'] !== 'piso' && ! $fijo) {
                continue; // no se mezclan productos en un rack
            }
            $nivel = self::nivel($c['nivel'] ?? null);
            if ($fijo) {
                [$grupo, $razon] = [1, 'Su lugar fijo'];
            } elseif ($mismo) {
                [$grupo, $razon] = [2, 'Ya hay de este producto: se junta'];
            } elseif ($p['familiaId'] && ($c['familiaId'] ?? null) === $p['familiaId']) {
                [$grupo, $razon] = [3, 'Ubicación de su familia'];
            } elseif ($pasillos && ! $skus && in_array(($c['area'] ?? '').'-'.($c['pasillo'] ?? ''), $pasillos, true)) {
                [$grupo, $razon] = [3, 'En el pasillo de su familia'];
            } elseif (! $skus && $c['tipo'] !== 'picking') {
                [$grupo, $razon] = [4, 'Vacía'];
            } else {
                continue;
            }
            // Rotación: A abajo (nivel bajo primero), C arriba (nivel alto primero), B en medio.
            $porNivel = match ($p['clase']) {
                'A' => $nivel,
                'C' => -$nivel,
                default => abs($nivel - 2),
            };
            if ($grupo >= 3) {
                $razon .= match ($p['clase']) {
                    'A' => ' · sale mucho: abajo',
                    'C' => ' · sale poco: arriba',
                    default => '',
                };
            }
            $out[] = $c + ['razon' => $razon, 'libre' => $libre, 'cabe' => $cabe,
                '_orden' => [$grupo, $cabe === null ? 1 : 0, $porNivel, $libre === null ? 0 : $libre - $necesita, $c['codigo']]];
        }
        // Lo que se sabe que cabe antes que lo que no se sabe; con espacio justo antes que con mucho espacio.
        usort($out, fn ($a, $b) => $a['_orden'] <=> $b['_orden']);

        return array_map(function ($x) {
            unset($x['_orden']);

            return $x;
        }, array_slice($out, 0, $max));
    }
}
