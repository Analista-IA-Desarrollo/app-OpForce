<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;
use Illuminate\Support\Collection;

/**
 * En qué orden arma cada armador (port de orden-armado.ts). La preferencia la elige el armador en su
 * celular (cola: normal | mayor | menor; prioritarios primero). Los marbetes con productos
 * prioritarios (Configuración → Productos prioritarios) suben en la cola.
 */
final class OrdenArmadoServicio
{
    const DEFECTO = ['cola' => 'normal', 'productos' => 'normal', 'prioritarios' => true];

    public static function normSku(?string $s): string
    {
        return strtoupper(preg_replace('/^0+(?=\d)/', '', trim((string) $s)));
    }

    /** "56705, 160052\n135662" → lista limpia sin repetidos. */
    public static function parsearSkus(string $texto): array
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', $texto) as $t) {
            $s = self::normSku($t);
            if ($s !== '' && ! in_array($s, $out, true)) {
                $out[] = $s;
            }
        }

        return $out;
    }

    public static function pref(?array $p): array
    {
        $ok = fn ($v) => in_array($v, ['normal', 'mayor', 'menor'], true);

        return [
            'cola' => $ok($p['cola'] ?? null) ? $p['cola'] : 'normal',
            'productos' => $ok($p['productos'] ?? null) ? $p['productos'] : 'normal',
            'prioritarios' => isset($p['prioritarios']) ? (bool) $p['prioritarios'] : true,
        ];
    }

    /**
     * Ordena la cola de una familia: prioritarios (si aplica) → preferencia de cantidad → antigüedad → código.
     *
     * @param  Collection<int,Marbete>  $cola  con productos cargados
     */
    public static function ordenarCola(Collection $cola, array $pref, array $skusPrio, ?array $ctxT2 = null, ?array $prioridades = null): Collection
    {
        $set = array_flip(array_map([self::class, 'normSku'], $skusPrio));
        $tienePrio = fn ($m) => $set && $m->productos->contains(fn ($p) => isset($set[self::normSku($p->MAPR_CODIGO)]));

        // Preferencia del armador (prioritarios y cajas): desempate después de la prioridad del camión y del Cargue T2.
        $desempate = function ($x, $y) use ($pref, $set, $tienePrio) {
            [$a, $b] = [$x['m'], $y['m']];
            if ($pref['prioritarios'] && $set) {
                $d = (int) $tienePrio($b) - (int) $tienePrio($a);
                if ($d) {
                    return $d;
                }
            }
            if ($pref['cola'] !== 'normal') {
                $d = (int) $a->MARB_TOTALUNIDADES - (int) $b->MARB_TOTALUNIDADES;
                if ($d) {
                    return $pref['cola'] === 'mayor' ? -$d : $d;
                }
            }

            return 0;
        };
        $ctxT2 ??= ColaT2Servicio::contexto();
        $bodega = (int) ($cola->first()->BODE_ID ?? 0);
        $prioridades ??= $bodega ? ColaT2Servicio::prioridades($bodega) : [];
        $items = $cola->map(fn ($m) => ['m' => $m, 'ruta' => $m->MARB_RUTA, 'rutaNombre' => $m->MARB_RUTANOMBRE, 'camion' => $m->MARB_CAMION,
            'codigo' => $m->MARB_CODIGO, 'llegada' => $m->ms('MARB_FECHACREADO')])->values()->all();

        // Orden de Indega (prioridad.ts): CRÍTICO/URGENTE → Cargue T2 → preferencia → código → llegada.
        return collect(T2::ordenarCola($items, $prioridades, $ctxT2, $desempate))->pluck('m')->values();
    }
}
