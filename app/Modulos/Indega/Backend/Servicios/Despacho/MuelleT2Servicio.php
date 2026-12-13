<?php

namespace App\Modulos\Indega\Backend\Servicios\Despacho;

use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Operacion\ColaT2Servicio;
use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;
use Illuminate\Support\Collection;

/**
 * El muelle de despacho según el tablero de Cargue T2 del día (port de muelle-t2.ts de la app original):
 *  - una columna (bahía) por andén, en el orden del tablero;
 *  - en el muelle: la primera ruta del andén que NO está despachada (con ingreso = «cargando»);
 *  - en cola: las rutas siguientes del andén, en el orden del tablero; las despachadas solo se cuentan;
 *  - cada camión = una ruta del tablero con sus marbetes; los marbetes cuya ruta no está en el tablero
 *    van aparte, «Sin T2», agrupados por camión.
 * Sin tablero devuelve hayTablero = false y Operación en vivo sigue con el despacho por camión de siempre.
 */
class MuelleT2Servicio
{
    /** @param  Collection<int,Marbete>  $marbetes  marbetes del turno */
    public static function calcular(?array $plan, Collection $marbetes, array $prioridades = []): array
    {
        if (! $plan || empty($plan['rutas'])) {
            return ['hayTablero' => false, 'andenes' => [], 'sinT2' => [], 'despachados' => 0];
        }
        $vivos = $marbetes->filter(fn ($m) => ! $m->MARB_ARCHIVADO && $m->MARB_ESTADO !== 'cancelled');
        $porRuta = $sinRuta = [];
        foreach ($vivos as $m) {
            $r = T2::buscarRuta($plan, $m->MARB_RUTA, $m->MARB_RUTANOMBRE);
            if ($r) {
                $porRuta[$r['codigo']][] = $m;
            } else {
                $sinRuta[ColaT2Servicio::claveCamion($m) ?? 'sin-camion'][] = $m;
            }
        }
        $despachados = 0;
        $andenes = [];
        foreach ($plan['andenes'] ?? [] as $nombre) {
            $rutas = array_values(array_filter($plan['rutas'], fn ($r) => $r['anden'] === $nombre));
            usort($rutas, fn ($a, $b) => $a['orden'] <=> $b['orden']);
            $pend = array_values(array_filter($rutas, fn ($r) => $r['estado'] !== T2::DESPACHADA));
            $desp = count($rutas) - count($pend);
            $despachados += $desp;
            $lista = array_map(fn ($r, $i) => self::camion(['key' => 't2:'.$r['codigo'], 'codigo' => $r['codigo'], 'anden' => $nombre, 'orden' => $r['orden'],
                'posCola' => $i, 'estado' => $r['estado'], 'cargando' => $r['estado'] === T2::EN_PROCESO], $porRuta[$r['codigo']] ?? [], $prioridades), $pend, array_keys($pend));
            $andenes[] = ['anden' => $nombre, 'enMuelle' => $lista[0] ?? null, 'cola' => array_slice($lista, 1), 'despachados' => $desp];
        }
        $sinT2 = [];
        foreach ($sinRuta as $k => $ms) {
            $sinT2[] = self::camion(['key' => $k === 'sin-camion' ? 'sinT2:sin-camion' : $k, 'codigo' => null, 'label' => $k === 'sin-camion' ? 'Sin camión ni ruta' : T2::etiquetaCamion($k),
                'anden' => null, 'orden' => null, 'posCola' => 0, 'estado' => T2::PENDIENTE, 'cargando' => false], $ms, $prioridades);
        }
        usort($sinT2, fn ($a, $b) => $b['total'] <=> $a['total'] ?: strcmp($a['label'], $b['label']));

        return ['hayTablero' => true, 'andenes' => $andenes, 'sinT2' => $sinT2, 'despachados' => $despachados];
    }

    /** @param  Marbete[]  $ms */
    protected static function camion(array $base, array $ms, array $prioridades): array
    {
        $camiones = array_values(array_unique(array_filter(array_map(fn ($m) => trim((string) $m->MARB_CAMION), $ms))));
        sort($camiones);
        $claves = array_values(array_unique(array_filter(array_map(fn ($m) => ColaT2Servicio::claveCamion($m), $ms))));
        // Prioridad más fuerte entre sus marbetes (CRÍTICO / URGENTE; a igual nivel, la marcada antes).
        $prio = null;
        foreach ($claves as $k) {
            $p = $prioridades[$k] ?? null;
            $o = $p ? (T2::NIVELES[$p['nivel']]['orden'] ?? 9) : 9;
            if ($p && (! $prio || $o < $prio['orden'] || ($o === $prio['orden'] && $p['at'] < $prio['at']))) {
                $prio = ['nivel' => $p['nivel'], 'at' => $p['at'], 'orden' => $o, 'razon' => $p['razon'] ?? null] + (T2::NIVELES[$p['nivel']] ?? []);
            }
        }
        $label = $base['label'] ?? $base['codigo'].(count($camiones) === 1 ? ' · cam. '.$camiones[0] : (count($camiones) > 1 ? ' · '.count($camiones).' cam.' : ''));

        return ['label' => $label] + $base + [
            'total' => count($ms),
            'listos' => count(array_filter($ms, fn ($m) => $m->MARB_ESTADO === 'completed')),
            'enCurso' => count(array_filter($ms, fn ($m) => $m->MARB_ESTADO === 'active')),
            'camiones' => $camiones,
            'placas' => array_values(array_unique(array_filter(array_map(fn ($m) => $m->MARB_PLACA, $ms)))),
            'prioridad' => $prio,
            'truckKey' => count($claves) === 1 ? $claves[0] : null,
        ];
    }
}
