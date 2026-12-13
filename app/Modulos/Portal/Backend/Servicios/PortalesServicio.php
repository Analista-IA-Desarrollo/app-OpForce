<?php

namespace App\Modulos\Portal\Backend\Servicios;

use App\Nucleo\Backend\Modelos\ClientePortal;
use Illuminate\Support\Facades\Cache;

/**
 * Portales de clientes: lo que se configura en Sistema → Seguridad y configuración → Portales de clientes
 * (tabla CLIENTES_PORTALES), sobre lo que trae el código en config/clientes.php (aplicaciones de Indega,
 * chips…). Si la tabla aún no existe (falta migrar), se usa solo config/clientes.php.
 */
class PortalesServicio
{
    const CACHE = 'clientes_portales';

    /** Copia en memoria durante la petición: el menú la consulta una vez por área (~30 veces por página). */
    protected static ?array $filas = null;

    /** Todos los portales configurados: [clave => fila como arreglo]. */
    public static function filas(): array
    {
        if (static::$filas !== null) {
            return static::$filas;
        }
        try {
            return static::$filas = Cache::rememberForever(static::CACHE, fn () => ClientePortal::orderBy('CLPO_NOMBRE')->get()
                ->mapWithKeys(fn ($p) => [$p->CLPO_CLAVE => $p->toArray()])->all());
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function olvidar(): void
    {
        static::$filas = null;
        Cache::forget(static::CACHE);
    }

    /**
     * Definición completa de un portal (la que usan el portal y sus módulos), o null si no existe
     * o está inactivo.
     */
    public static function get(string $clave): ?array
    {
        $base = config("clientes.$clave");
        $fila = static::filas()[$clave] ?? null;
        if (! $base && ! $fila) {
            return null;
        }
        if ($fila && empty($fila['CLPO_ACTIVO'])) {
            return null;
        }
        $base = $base ?: ['chips' => [], 'areas' => [], 'roles' => [], 'app' => null, 'apps' => []];
        if (! $fila) {
            return $base + ['clie_id' => null, 'modulos' => []];
        }

        return array_merge($base, [
            'nombre' => $fila['CLPO_NOMBRE'],
            'sigla' => $fila['CLPO_SIGLA'],
            'areas' => is_array($fila['CLPO_AREAS']) ? $fila['CLPO_AREAS'] : ($base['areas'] ?? []),
            'roles' => is_array($fila['CLPO_ROLES']) ? $fila['CLPO_ROLES'] : ($base['roles'] ?? []),
            'clie_id' => $fila['CLIE_ID'] ? (int) $fila['CLIE_ID'] : null,
            'modulos' => is_array($fila['CLPO_MODULOS']) ? $fila['CLPO_MODULOS'] : [],
        ]);
    }

    /**
     * Ajusta config/areas.php con los portales de la base: agrega los portales nuevos como áreas del
     * proceso «Clientes», actualiza nombre, color e ícono de los existentes y oculta los inactivos.
     */
    public static function aplicarAreas(array $cfg): array
    {
        foreach (static::filas() as $clave => $f) {
            $enDominio = in_array($clave, $cfg['domains']['clientes']['areas'] ?? [], true);
            if (empty($f['CLPO_ACTIVO'])) {
                unset($cfg['areas'][$clave]);
                if ($enDominio) {
                    $cfg['domains']['clientes']['areas'] = array_values(array_diff($cfg['domains']['clientes']['areas'], [$clave]));
                }

                continue;
            }
            $roles = is_array($f['CLPO_ROLES']) ? $f['CLPO_ROLES'] : [];
            $area = $cfg['areas'][$clave] ?? [
                'hub' => false,
                'items' => [[
                    'url' => 'clientes/'.$clave, 'label' => 'Portal '.$f['CLPO_SIGLA'], 'icon' => 'fas fa-house-flag', 'section' => 'panel',
                    'description' => 'Todo lo del cliente en un solo lugar.', 'extra' => true, 'can' => ['clientes-'.$clave],
                ]],
            ];
            $area['name'] = $f['CLPO_NOMBRE'];
            $area['color'] = $f['CLPO_COLOR'] ?: ($area['color'] ?? '#be222a');
            $area['icon'] = $f['CLPO_ICONO'] ?: ($area['icon'] ?? 'fas fa-handshake');
            $area['description'] = $f['CLPO_DESCRIPCION'] ?: ($area['description'] ?? '');
            // Los roles del portal también ven su opción principal.
            if ($roles && isset($area['items'][0]) && trim($area['items'][0]['url'], '/') === 'clientes/'.$clave) {
                $area['items'][0]['roles'] = array_values(array_unique(array_merge($area['items'][0]['roles'] ?? [], $roles)));
            }
            $cfg['areas'][$clave] = $area;
            if (! $enDominio && isset($cfg['domains']['clientes'])) {
                $cfg['domains']['clientes']['areas'][] = $clave;
            }
        }

        return $cfg;
    }

    /** Áreas de la operación que un portal puede mostrar (proceso Operaciones). */
    public static function areasOperacion(): array
    {
        $out = [];
        foreach (config('areas.domains.operaciones.areas', []) as $k) {
            if ($a = config("areas.areas.$k")) {
                $out[$k] = $a['name'];
            }
        }

        return $out;
    }
}
