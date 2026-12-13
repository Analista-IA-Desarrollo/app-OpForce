<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

use App\Modulos\ControlFluvial\Backend\Controladores\MapaControlador;
use Illuminate\Support\Facades\Cache;

/**
 * Piezas de la PWA de campo: lista cerrada de archivos, versión del cascarón, service worker
 * (con la lista de precarga incrustada), manifiesto e íconos generados con GD.
 *
 * La versión del cascarón es una firma de todos los archivos que lo forman (vista, JS, CSS, Leaflet
 * y mapa compartido): al cambiar cualquiera cambia el sw.js, el navegador instala el nuevo y la app
 * se actualiza sola la próxima vez que se abra.
 */
class CampoPwaServicio
{
    public const COLOR = '#0071b4';

    public const FONDO = '#0b2236';

    public const CARPETA_JS = 'app/Modulos/ControlFluvial/Frontend/Scripts/campo/';

    /** publicado => [ruta desde la raíz del proyecto, tipo] */
    public const RECURSOS = [
        'almacen.js' => [self::CARPETA_JS.'almacen.js', 'text/javascript; charset=utf-8'],
        'cola.js' => [self::CARPETA_JS.'cola.js', 'text/javascript; charset=utf-8'],
        'captura.js' => [self::CARPETA_JS.'captura.js', 'text/javascript; charset=utf-8'],
        'teselas.js' => [self::CARPETA_JS.'teselas.js', 'text/javascript; charset=utf-8'],
        'geocerca.js' => [self::CARPETA_JS.'geocerca.js', 'text/javascript; charset=utf-8'],
        'jornada.js' => [self::CARPETA_JS.'jornada.js', 'text/javascript; charset=utf-8'],
        'app.js' => [self::CARPETA_JS.'app.js', 'text/javascript; charset=utf-8'],
        'app.css' => ['app/Modulos/ControlFluvial/Frontend/Estilos/campo/app.css', 'text/css; charset=utf-8'],
    ];

    /** Del mapa compartido (P1) que la app necesita sin red. */
    public const DEL_MAPA = ['leaflet.css', 'mapa.css', 'leaflet.js', 'mapa.js'];

    public const IMAGENES_LEAFLET = ['images/layers.png', 'images/layers-2x.png', 'images/marker-icon.png', 'images/marker-icon-2x.png', 'images/marker-shadow.png'];

    public static function url(string $archivo): string
    {
        $ruta = base_path(self::RECURSOS[$archivo][0]);
        $v = is_file($ruta) ? substr(md5(filemtime($ruta).'-'.filesize($ruta)), 0, 8) : '0';

        return route('cf.campo.recurso', ['archivo' => $archivo]).'?v='.$v;
    }

    protected static function existeDelMapa(string $archivo): bool
    {
        $def = MapaControlador::RECURSOS[$archivo] ?? null;

        return $def && is_file(base_path($def[0]));
    }

    /** URLs de la app y del mapa compartido (solo las que existen). */
    public static function urls(): array
    {
        $mapa = [];
        foreach (self::DEL_MAPA as $a) {
            if (self::existeDelMapa($a)) {
                $mapa[$a] = MapaControlador::url($a);
            }
        }
        $propias = [];
        foreach (array_keys(self::RECURSOS) as $a) {
            $propias[$a] = self::url($a);
        }

        return ['mapa' => $mapa, 'propias' => $propias];
    }

    public static function version(): string
    {
        $firmas = [];
        $archivos = array_map(fn ($d) => base_path($d[0]), self::RECURSOS);
        foreach (self::DEL_MAPA as $a) {
            if (self::existeDelMapa($a)) {
                $archivos[] = base_path(MapaControlador::RECURSOS[$a][0]);
            }
        }
        $archivos[] = base_path('app/Modulos/ControlFluvial/Frontend/Vistas/campo/app.blade.php');
        $archivos[] = base_path(self::CARPETA_JS.'sw.js');
        $archivos[] = __FILE__;
        foreach ($archivos as $f) {
            $firmas[] = is_file($f) ? filemtime($f).':'.filesize($f) : '-';
        }

        return substr(md5(implode('|', $firmas)), 0, 10);
    }

    public static function datosVista(): array
    {
        return [
            'urls' => self::urls(),
            'version' => self::version(),
            'color' => self::COLOR,
            'config' => [
                'base' => url('campo-fluvial').'/',
                'version' => self::version(),
                'sw' => route('cf.campo.sw'),
                'alcance' => '/campo-fluvial/',
                'entrar' => route('cf.campo.entrar'),
                'login' => route('login'),
            ],
        ];
    }

    /** sw.js con la versión y la lista de precarga al inicio. */
    public static function serviceWorker(): string
    {
        $u = self::urls();
        $precarga = array_values(array_merge(
            [route('cf.campo.inicio'), route('cf.campo.manifest'), route('cf.campo.icono', '192').'?v=2', route('cf.campo.icono', '512').'?v=2'],
            $u['propias'],
            $u['mapa'],
        ));
        if (isset($u['mapa']['leaflet.css'])) {
            foreach (self::IMAGENES_LEAFLET as $img) {
                if (is_file(base_path('resources/js/libs/leaflet/'.$img))) {
                    $precarga[] = route('cf.mapa.lib', ['archivo' => $img]);
                }
            }
        }
        $cabeza = '/* Generado por CampoPwa::serviceWorker() */'."\n"
            .'var CF_VERSION = '.json_encode(self::version()).";\n"
            .'var CF_PRECARGA = '.json_encode(array_map(fn ($x) => parse_url($x, PHP_URL_PATH).(parse_url($x, PHP_URL_QUERY) ? '?'.parse_url($x, PHP_URL_QUERY) : ''), $precarga), JSON_UNESCAPED_SLASHES).";\n"
            .'var CF_INICIO = '.json_encode(parse_url(route('cf.campo.inicio'), PHP_URL_PATH)).";\n";

        return $cabeza.file_get_contents(base_path(self::CARPETA_JS.'sw.js'));
    }

    public static function manifiesto(): array
    {
        return [
            'id' => '/campo-fluvial/',
            'name' => 'Control Fluvial · Campo',
            'short_name' => 'Control Fluvial',
            'description' => 'Registro de campo del embalse de Salvajina: jornada, paradas y conteos sin señal.',
            'lang' => 'es-CO',
            'dir' => 'ltr',
            'start_url' => '/campo-fluvial/inicio?origen=pwa',
            'scope' => '/campo-fluvial/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => self::FONDO,
            'theme_color' => self::COLOR,
            'categories' => ['productivity', 'navigation'],
            'icons' => [
                ['src' => route('cf.campo.icono', '192', false).'?v=2', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => route('cf.campo.icono', '512', false).'?v=2', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => route('cf.campo.icono', 'maskable', false).'?v=2', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ];
    }

    /** Ícono: lancha sobre olas en blanco, fondo azul de Transporte Fluvial. Generado con GD (sin archivos en public/). */
    public static function icono(string $tam): string
    {
        return Cache::rememberForever('cf.campo.icono.v2.'.$tam, function () use ($tam) {
            $n = $tam === '192' ? 192 : 512;
            $maskable = $tam === 'maskable';
            $k = 4; // sobremuestreo para bordes suaves
            $N = $n * $k;
            $im = imagecreatetruecolor($N, $N);
            imagesavealpha($im, true);
            imagealphablending($im, true);
            imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
            [$r, $g, $b] = sscanf(self::COLOR, '#%02x%02x%02x');
            $azul = imagecolorallocate($im, $r, $g, $b);
            $blanco = imagecolorallocate($im, 255, 255, 255);
            $claro = imagecolorallocate($im, 120, 200, 240);
            if ($maskable) {
                imagefilledrectangle($im, 0, 0, $N, $N, $azul);
            } else {
                $rad = (int) ($N * 0.22);
                imagefilledrectangle($im, $rad, 0, $N - $rad, $N, $azul);
                imagefilledrectangle($im, 0, $rad, $N, $N - $rad, $azul);
                foreach ([[$rad, $rad], [$N - $rad, $rad], [$rad, $N - $rad], [$N - $rad, $N - $rad]] as [$cx, $cy]) {
                    imagefilledellipse($im, $cx, $cy, 2 * $rad, 2 * $rad, $azul);
                }
            }
            // Zona segura del ícono enmascarable: 80 % central.
            $s = $maskable ? 0.72 : 0.86;
            $o = ($N - $N * $s) / 2;
            $p = fn ($x, $y) => [(int) ($o + $x * $N * $s), (int) ($o + $y * $N * $s)];
            // Pin de ubicación (la zona) arriba
            [$px, $py] = $p(0.5, 0.30);
            $pr = (int) ($N * $s * 0.17);
            imagefilledellipse($im, $px, $py, 2 * $pr, 2 * $pr, $blanco);
            [$ax, $ay] = $p(0.5, 0.56);
            imagefilledpolygon($im, [$px - (int) ($pr * 0.86), $py + (int) ($pr * 0.5), $px + (int) ($pr * 0.86), $py + (int) ($pr * 0.5), $ax, $ay], $blanco);
            imagefilledellipse($im, $px, $py, (int) ($pr * 0.9), (int) ($pr * 0.9), $azul);
            // Casco de la lancha
            $casco = [];
            foreach ([[0.16, 0.62], [0.84, 0.62], [0.72, 0.74], [0.28, 0.74]] as [$x, $y]) {
                array_push($casco, ...$p($x, $y));
            }
            imagefilledpolygon($im, $casco, $blanco);
            // Olas
            imagesetthickness($im, (int) ($N * $s * 0.035));
            foreach ([0.83, 0.93] as $i => $yy) {
                $prev = null;
                for ($t = 0; $t <= 60; $t++) {
                    $x = 0.12 + 0.76 * $t / 60;
                    $y = $yy + 0.025 * sin($t / 60 * 4 * M_PI);
                    $pt = $p($x, $y);
                    if ($prev) {
                        imageline($im, $prev[0], $prev[1], $pt[0], $pt[1], $i ? $claro : $blanco);
                    }
                    $prev = $pt;
                }
            }
            $out = imagecreatetruecolor($n, $n);
            imagesavealpha($out, true);
            imagealphablending($out, false);
            imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
            imagecopyresampled($out, $im, 0, 0, 0, 0, $n, $n, $N, $N);
            ob_start();
            imagepng($out, null, 9);
            imagedestroy($im);
            imagedestroy($out);

            return ob_get_clean();
        });
    }
}
