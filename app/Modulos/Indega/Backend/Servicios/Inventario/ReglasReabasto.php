<?php

namespace App\Modulos\Indega\Backend\Servicios\Inventario;

/**
 * Reglas del reabastecimiento (lógica pura, sin base de datos; las prueba ReabastoReglasTest).
 *
 *  - Una posición de picking se reabastece cuando su saldo, más lo que ya va en camino (tareas pendientes),
 *    llega a su mínimo o menos. El saldo ya tiene descontado lo que van a sacar los marbetes del turno.
 *  - Se pide lo que falta para llegar al máximo, redondeado hacia arriba a cajas completas.
 *  - Se baja primero lo que vence antes (FEFO); a igual vencimiento, del saldo más pequeño (libera posiciones).
 *  - Urgente: la posición ya está en 0 o menos (el armador se va a parar).
 */
final class ReglasReabasto
{
    /** Días de consumo que cubren el mínimo y el máximo sugeridos (se cambian en la pantalla). */
    const DIAS_MINIMO = 0.5;

    const DIAS_MAXIMO = 1.5;

    /** Redondea hacia arriba a cajas completas (sin unidades por caja, queda igual). */
    public static function aCajas(int $unidades, ?int $porCaja): int
    {
        if ($unidades <= 0) {
            return 0;
        }

        return $porCaja && $porCaja > 1 ? (int) (ceil($unidades / $porCaja) * $porCaja) : $unidades;
    }

    /**
     * Unidades a bajar a la posición (0 si no hace falta).
     *
     * @param  int  $saldo  saldo de la posición (puede ser negativo: comprometido por marbetes)
     * @param  int  $enCamino  unidades de tareas pendientes hacia esa posición
     */
    public static function necesidad(int $saldo, int $enCamino, int $minimo, int $maximo, ?int $porCaja = null): int
    {
        $efectivo = $saldo + $enCamino;
        if ($maximo <= 0 || $efectivo > $minimo) {
            return 0;
        }

        return self::aCajas($maximo - $efectivo, $porCaja);
    }

    public static function prioridad(int $saldo): string
    {
        return $saldo <= 0 ? 'urgente' : 'normal';
    }

    /**
     * Reparte lo que hace falta entre los saldos de reserva, FEFO.
     *
     * @param  array<int,array{ubicacion:string,lote:?string,vence:?string,disponible:int}>  $origenes
     * @return array{tareas:array<int,array{ubicacion:string,lote:?string,vence:?string,cantidad:int}>,faltante:int}
     */
    public static function repartir(int $necesidad, array $origenes): array
    {
        usort($origenes, fn ($a, $b) => [$a['vence'] === null, $a['vence'] ?? '', $a['disponible'], $a['ubicacion'], $a['lote'] ?? '']
            <=> [$b['vence'] === null, $b['vence'] ?? '', $b['disponible'], $b['ubicacion'], $b['lote'] ?? '']);
        $resta = $necesidad;
        $tareas = [];
        foreach ($origenes as $o) {
            if ($resta <= 0) {
                break;
            }
            if ($o['disponible'] <= 0) {
                continue;
            }
            $n = min($resta, $o['disponible']);
            $tareas[] = ['ubicacion' => $o['ubicacion'], 'lote' => $o['lote'], 'vence' => $o['vence'], 'cantidad' => $n];
            $resta -= $n;
        }

        return ['tareas' => $tareas, 'faltante' => max(0, $resta)];
    }

    /**
     * Mínimo y máximo sugeridos con la rotación: consumo diario × días, en cajas completas, y el máximo al
     * menos una caja por encima del mínimo.
     *
     * @return array{minimo:int,maximo:int}
     */
    public static function sugerir(float $consumoDiario, ?int $porCaja, float $diasMin = self::DIAS_MINIMO, float $diasMax = self::DIAS_MAXIMO): array
    {
        $caja = $porCaja && $porCaja > 1 ? $porCaja : 1;
        $min = self::aCajas((int) ceil($consumoDiario * $diasMin), $caja);
        $max = max(self::aCajas((int) ceil($consumoDiario * $diasMax), $caja), $min + $caja);

        return ['minimo' => $min, 'maximo' => $max];
    }

    /** Valida un punto: mínimo ≥ 0 y máximo mayor que el mínimo. Devuelve el mensaje de error o null. */
    public static function validarPunto(int $minimo, int $maximo): ?string
    {
        if ($minimo < 0 || $maximo < 0) {
            return 'El mínimo y el máximo no pueden ser negativos.';
        }
        if ($maximo <= $minimo) {
            return 'El máximo debe ser mayor que el mínimo.';
        }

        return null;
    }
}
