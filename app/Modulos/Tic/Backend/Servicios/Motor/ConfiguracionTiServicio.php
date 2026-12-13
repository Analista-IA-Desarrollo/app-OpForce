<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

use App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Configuración de la Plataforma TI: TIC_CONFIGURACION + valores por defecto (§1.9). Caché de 10 minutos,
 * invalidada al guardar. También resuelve las equivalencias de compañías (D5) y los festivos.
 */
class ConfiguracionTiServicio
{
    public const CACHE = 'tic:configuracion';

    public static function todo(): array
    {
        return Cache::remember(self::CACHE, 600, function () {
            $guardados = DB::table('TIC_CONFIGURACION')->whereNull('TICF_FECHAELIMINADO')->pluck('TICF_VALOR', 'TICF_CLAVE')->all();

            return ConfiguracionPorDefecto::combinar($guardados);
        });
    }

    public static function get(string $clave, mixed $defecto = null): mixed
    {
        return self::todo()[$clave] ?? $defecto;
    }

    public static function guardar(string $clave, mixed $valor, string $usuario = 'SYSTEM'): void
    {
        $existe = DB::table('TIC_CONFIGURACION')->where('TICF_CLAVE', $clave)->exists();
        $v = $valor === null ? null : mb_substr((string) $valor, 0, 1000);
        if ($existe) {
            DB::table('TIC_CONFIGURACION')->where('TICF_CLAVE', $clave)->update(['TICF_VALOR' => $v, 'TICF_MODIFICADOPOR' => $usuario, 'TICF_FECHAMODIFICADO' => now(), 'TICF_FECHAELIMINADO' => null]);
        } else {
            DB::table('TIC_CONFIGURACION')->insert(['TICF_CLAVE' => $clave, 'TICF_VALOR' => $v, 'TICF_CREADOPOR' => $usuario, 'TICF_FECHACREADO' => now()]);
        }
        Cache::forget(self::CACHE);
    }

    /** Equivalencias compañía → EMPL_ID (config/plataforma_ti.php → empresas, o el catálogo). */
    public static function equivalencias(): array
    {
        $c = function_exists('config') ? config('plataforma_ti.empresas') : null;

        return is_array($c) && $c ? $c : PlataformaTiCatalogo::EQUIVALENCIAS;
    }

    /** Nombre canónico de una compañía a partir del texto de la hoja (sin distinguir mayúsculas ni tildes). */
    public static function empresaCanonica(?string $texto): string
    {
        $t = trim((string) $texto);
        if ($t === '') {
            return '';
        }
        $k = Texto::encabezado($t);
        foreach (array_keys(self::equivalencias()) as $nombre) {
            if (Texto::encabezado($nombre) === $k) {
                return $nombre;
            }
        }
        foreach (PlataformaTiCatalogo::INV_EMP as $clave => $nombre) {
            if (Texto::encabezado($clave) === $k) {
                return $nombre;
            }
        }

        return $t;
    }

    public static function emplId(?string $empresa): ?int
    {
        $v = self::equivalencias()[self::empresaCanonica($empresa)] ?? null;

        return $v ? (int) $v : null;
    }

    /** Festivos de Colombia de los años dados más la lista extra mant_festivos. */
    public static function festivos(array $anios, ?array $cfg = null): array
    {
        $cfg ??= self::todo();
        $f = [];
        foreach ($anios as $a) {
            if (function_exists('getFestivosColombia')) {
                foreach (array_keys((array) getFestivosColombia((int) $a)) as $d) {
                    $f[] = substr((string) $d, 0, 10);
                }
            }
        }
        foreach (explode(',', (string) ($cfg['mant_festivos'] ?? '')) as $d) {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($d))) {
                $f[] = trim($d);
            }
        }

        return array_values(array_unique($f));
    }
}
