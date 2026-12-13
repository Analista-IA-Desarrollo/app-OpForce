<?php

namespace App\Modulos\ControlFluvial\Backend\Controladores;

use App\Modulos\ControlFluvial\Backend\Servicios\MapaDatosServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Recursos del mapa compartido (oficina y app de campo):
 *  - fluvial-mapa/lib/{archivo}: Leaflet 1.9.4 vendorizado + mapa.js/mapa.css (lista cerrada, caché inmutable con ?v=)
 *  - control-fluvial/mapa/datos: el JSON único (zonas, rutas, capas, parámetros, version) con ETag.
 */
class MapaControlador extends Controller
{
    /** publicado => [ruta en resources/, tipo] */
    public const RECURSOS = [
        'leaflet.js' => ['resources/js/libs/leaflet/leaflet.js', 'text/javascript; charset=utf-8'],
        'leaflet.css' => ['resources/js/libs/leaflet/leaflet.css', 'text/css; charset=utf-8'],
        'images/layers.png' => ['resources/js/libs/leaflet/images/layers.png', 'image/png'],
        'images/layers-2x.png' => ['resources/js/libs/leaflet/images/layers-2x.png', 'image/png'],
        'images/marker-icon.png' => ['resources/js/libs/leaflet/images/marker-icon.png', 'image/png'],
        'images/marker-icon-2x.png' => ['resources/js/libs/leaflet/images/marker-icon-2x.png', 'image/png'],
        'images/marker-shadow.png' => ['resources/js/libs/leaflet/images/marker-shadow.png', 'image/png'],
        'mapa.js' => ['app/Modulos/ControlFluvial/Frontend/Scripts/mapa.js', 'text/javascript; charset=utf-8'],
        'mapa.css' => ['app/Modulos/ControlFluvial/Frontend/Estilos/mapa.css', 'text/css; charset=utf-8'],
        'oficina.js' => ['app/Modulos/ControlFluvial/Frontend/Scripts/oficina.js', 'text/javascript; charset=utf-8'],
        'oficina-zonas.js' => ['app/Modulos/ControlFluvial/Frontend/Scripts/oficina-zonas.js', 'text/javascript; charset=utf-8'],
        'oficina-rutas.js' => ['app/Modulos/ControlFluvial/Frontend/Scripts/oficina-rutas.js', 'text/javascript; charset=utf-8'],
        'oficina-pendientes.js' => ['app/Modulos/ControlFluvial/Frontend/Scripts/oficina-pendientes.js', 'text/javascript; charset=utf-8'],
        'oficina-jornadas.js' => ['app/Modulos/ControlFluvial/Frontend/Scripts/oficina-jornadas.js', 'text/javascript; charset=utf-8'],
        'oficina.css' => ['app/Modulos/ControlFluvial/Frontend/Estilos/oficina.css', 'text/css; charset=utf-8'],
    ];

    public function recurso(string $archivo)
    {
        abort_unless(isset(self::RECURSOS[$archivo]), 404);
        [$rel, $tipo] = self::RECURSOS[$archivo];
        $ruta = base_path($rel);
        abort_unless(is_file($ruta), 404);

        return response()->file($ruta, [
            'Content-Type' => $tipo,
            'Cache-Control' => request()->has('v') ? 'public, max-age=31536000, immutable' : 'public, max-age=300',
        ]);
    }

    /** URL versionada de un recurso (la versión cambia con el archivo: caché inmutable segura). */
    public static function url(string $archivo): string
    {
        $ruta = base_path(self::RECURSOS[$archivo][0] ?? '');
        $v = is_file($ruta) ? substr(md5(filemtime($ruta).'-'.filesize($ruta)), 0, 8) : '0';

        return route('cf.mapa.lib', ['archivo' => $archivo]).'?v='.$v;
    }

    public function datos(Request $request)
    {
        $u = $request->user();
        $alcance = $request->boolean('todas') && $u->canAny(['cf-admin', 'cf-supervisar']) ? 'todas' : 'activas';
        $version = MapaDatosServicio::version($alcance);
        $etag = '"cf-'.$version.'"';
        $cabeceras = ['ETag' => $etag, 'Cache-Control' => 'private, no-cache', 'X-CF-Version' => $version];
        if (trim((string) $request->header('If-None-Match')) === $etag) {
            return response('', 304, $cabeceras);
        }

        return response()->json(MapaDatosServicio::paquete($alcance, $version), 200, $cabeceras, JSON_UNESCAPED_UNICODE);
    }
}
