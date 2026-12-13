<?php

namespace App\Nucleo\Backend\Servicios\Navegacion;

/**
 * Arma la red de conexiones entre áreas: nombre, color, glifo y enlace de cada nodo
 * salen de config/areas.php; lo que viaja entre ellas, de config/conexiones.php.
 */
class ConexionesServicio
{
    private const GLIFO_EMPRESA = 'M12 1a5.5 5.5 0 1 1 0 11a5.5 5.5 0 1 1 0-11zM1 24a11 11 0 0 1 22 0z';

    public static function red(): array
    {
        $cfg = config('conexiones');
        $areas = config('areas.areas', []);
        $dominios = config('areas.domains', []);

        // Dominio de cada área (para el glifo y el nombre del proceso)
        $dominioDe = [];
        foreach ($dominios as $dk => $d) {
            foreach ($d['areas'] ?? [] as $a) {
                $dominioDe[$a] = $dk;
            }
        }

        $nodos = [];
        foreach ($cfg['nodos'] as $id => $n) {
            $nodo = ['id' => $id, 'nombre' => $n['nombre'] ?? $id, 've' => $n['ve'] ?? '', 'color' => $n['color'] ?? '#17243D',
                'glifo' => self::GLIFO_EMPRESA, 'dominio' => 'Toda la empresa', 'url' => null, 'pronto' => false];

            if (! empty($n['area']) && isset($areas[$n['area']])) {
                $a = $areas[$n['area']];
                $d = $dominios[$dominioDe[$n['area']] ?? ''] ?? [];
                $nodo['nombre'] = $n['nombre'] ?? $a['name'];
                $nodo['color'] = $a['color'] ?? ($d['color'] ?? '#4F5E64');
                $nodo['glifo'] = $d['glyph'] ?? self::GLIFO_EMPRESA;
                $nodo['dominio'] = $d['short'] ?? ($d['name'] ?? '');
                $nodo['pronto'] = ! empty($a['soon']);
                if (! $nodo['pronto'] && ($a['hub'] ?? true) !== false && \Route::has('eco.espacio')) {
                    $nodo['url'] = route('eco.espacio', $n['area']);
                }
            } elseif (! empty($n['dominio']) && isset($dominios[$n['dominio']])) {
                $d = $dominios[$n['dominio']];
                $nodo['nombre'] = $n['nombre'] ?? $d['name'];
                $nodo['color'] = $d['color'] ?? '#4F5E64';
                $nodo['glifo'] = $d['glyph'] ?? self::GLIFO_EMPRESA;
                $nodo['dominio'] = $d['short'] ?? $d['name'];
                $primera = collect($d['areas'] ?? [])->first(fn ($k) => isset($areas[$k]) && empty($areas[$k]['soon']));
                if ($primera && \Route::has('eco.espacio')) {
                    $nodo['url'] = route('eco.espacio', $primera);
                }
            }
            $nodos[] = $nodo;
        }

        $ids = array_column($nodos, 'id');
        $flujos = [];
        foreach ($cfg['flujos'] as $i => $f) {
            if (in_array($f[0], $ids, true) && in_array($f[1], $ids, true)) {
                $flujos[] = ['id' => 'f'.($i + 1), 'desde' => $f[0], 'hacia' => $f[1], 'que' => $f[2]];
            }
        }

        $procesos = [];
        foreach ($cfg['procesos'] as $i => $p) {
            $procesos[] = ['id' => 'p'.($i + 1), 'nombre' => $p['nombre'], 'texto' => $p['texto'],
                'flujos' => array_map(fn ($n) => 'f'.$n, $p['flujos']), 'pasos' => $p['pasos']];
        }

        return ['nodos' => $nodos, 'flujos' => $flujos, 'procesos' => $procesos];
    }
}
