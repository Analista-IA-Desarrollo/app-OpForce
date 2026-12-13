<?php

namespace App\Nucleo\Backend\Controladores\Navegacion;

use App\Nucleo\Backend\Servicios\Navegacion\AreaMenuServicio;
use Illuminate\Routing\Controller;

/**
 * Mapa de procesos: la empresa de lo macro a lo micro, en dos vistas.
 *   · Ciudad 3D: cada proceso es un edificio y cada subproceso una sala.
 *   · Cadena de valor: estratégicos, misionales, de apoyo y plataforma.
 * Niveles: macroproceso → proceso (dominio) → subproceso (área) → actividad (opción del menú).
 */
class MapaProcesosControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $ui = AreaMenuServicio::build();
        $cfg = config('areas');
        $arbol = [
            'id' => 'raiz', 'nivel' => 0, 'nombre' => config('areas.brand.company'), 'color' => '#17243D',
            'descripcion' => 'Todos los procesos de la empresa en una sola plataforma.', 'hijos' => [],
        ];
        foreach ($ui['macros'] as $m) {
            $macro = ['id' => 'm-'.$m['key'], 'nivel' => 1, 'nombre' => $m['name'], 'color' => $m['color'], 'icono' => $m['icon'],
                'descripcion' => $m['description'], 'tipo' => 'Macroproceso', 'hijos' => []];
            foreach ($m['domains'] as $d) {
                $dom = ['id' => 'd-'.$d['key'], 'nivel' => 2, 'nombre' => $d['name'], 'corto' => $d['short'] ?? $d['name'], 'color' => $d['color'],
                    'icono' => $d['icon'], 'descripcion' => $d['description'] ?? '', 'tipo' => 'Proceso', 'hijos' => []];
                foreach ($d['areas'] as $a) {
                    $area = ['id' => 'a-'.$a['key'], 'nivel' => 3, 'nombre' => $a['name'], 'color' => $a['color'], 'icono' => $a['icon'],
                        'descripcion' => $a['description'] ?? '', 'tipo' => 'Subproceso', 'url' => $a['hub'] ?: ($a['first'] ?? null),
                        'pronto' => (bool) $a['soon'], 'hijos' => []];
                    foreach ($a['items'] ?? [] as $it) {
                        if ($it['section'] === 'hub') {
                            continue;
                        }
                        $area['hijos'][] = ['id' => 'i-'.md5($a['key'].$it['url']), 'nivel' => 4, 'nombre' => $it['label'], 'color' => $a['color'],
                            'icono' => $it['icon'], 'descripcion' => $it['description'] ?? '', 'tipo' => 'Actividad', 'url' => $it['href'],
                            'seccion' => $cfg['sections'][$it['section']] ?? ''];
                    }
                    $dom['hijos'][] = $area;
                }
                $macro['hijos'][] = $dom;
            }
            $arbol['hijos'][] = $macro;
        }

        return view('nucleo::navegacion.mapa-procesos', ['arbol' => $arbol, 'ui' => $ui]);
    }

    /** Archivos JS de la ciudad 3D (lista cerrada). */
    private const RECURSOS = [
        'three.module.min.js' => 'resources/js/libs/three/three.module.min.js',
        'OrbitControls.js' => 'resources/js/libs/three/OrbitControls.js',
        'MapControls.js' => 'resources/js/libs/three/MapControls.js',
        'RoundedBoxGeometry.js' => 'resources/js/libs/three/RoundedBoxGeometry.js',
        'ciudad3d.js' => 'app/Nucleo/Frontend/Scripts/ciudad3d.js',
    ];

    public function recurso(string $archivo)
    {
        abort_unless(isset(self::RECURSOS[$archivo]), 404);
        $ruta = base_path(self::RECURSOS[$archivo]);
        abort_unless(is_file($ruta), 404);

        return response()->file($ruta, [
            'Content-Type' => 'text/javascript; charset=utf-8',
            'Cache-Control' => request()->has('v') ? 'public, max-age=31536000, immutable' : 'public, max-age=3600',
        ]);
    }

    /** Versión para refrescar la caché del navegador cuando cambia el archivo. */
    public static function version(string $archivo): string
    {
        $ruta = base_path(self::RECURSOS[$archivo] ?? '');

        return is_file($ruta) ? substr(md5((string) filemtime($ruta).filesize($ruta)), 0, 8) : '0';
    }
}
