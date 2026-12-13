<?php

namespace App\Modulos\Portal\Backend\Servicios;

/**
 * Módulos de los portales de clientes (config/portal_modulos.php). Qué módulos tiene cada portal y a qué
 * cliente corresponde se configura en Sistema → Seguridad y configuración → Portales de clientes.
 */
class PortalModulosServicio
{
    public static function catalogo(): array
    {
        return config('portal_modulos', []);
    }

    /** ['clientes' => [CLIE_ID], 'modulos' => [clave…]] */
    public static function ajustes(string $portal): array
    {
        $p = PortalesServicio::get($portal);

        return [
            'clientes' => ! empty($p['clie_id']) ? [(int) $p['clie_id']] : [],
            'modulos' => array_values(array_intersect($p['modulos'] ?? [], array_keys(static::catalogo()))),
        ];
    }

    /** Módulos activos del portal, con su definición: [clave => def]. */
    public static function activos(string $portal): array
    {
        $cat = static::catalogo();
        $out = [];
        foreach (static::ajustes($portal)['modulos'] as $k) {
            $out[$k] = $cat[$k] + ['key' => $k, 'url' => 'clientes/'.$portal.'/portal/'.$k];
        }

        return $out;
    }

    /** Opciones para el menú del área del cliente (las usa AreaMenu). */
    public static function itemsMenu(string $portal, bool $admin = false): array
    {
        try {
            return array_values(array_map(fn ($m) => [
                'url' => $m['url'], 'label' => $m['label'], 'icon' => $m['icon'], 'section' => 'documentos', 'description' => $m['description'],
            ], static::activos($portal)));
        } catch (\Throwable $e) {
            return [];
        }
    }
}
