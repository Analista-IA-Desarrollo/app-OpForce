<?php

namespace App\Nucleo\Backend\Servicios\Navegacion;

use App\Modulos\Portal\Backend\Servicios\PortalesServicio;
use App\Modulos\Portal\Backend\Servicios\PortalModulosServicio;
use Illuminate\Support\Str;

/**
 * Construye la navegación por áreas de la nueva interfaz.
 *
 * Toma las opciones que el menú actual ya entrega al usuario (session
 * "menusLeft" y "menusTop", filtradas por permisos) y las reorganiza según
 * config/areas.php. Así no cambia la base de datos ni los permisos.
 */
class AreaMenuServicio
{
    protected static ?array $cache = null;

    public static function build(): array
    {
        if (static::$cache !== null) {
            return static::$cache;
        }

        // Portales de clientes creados en Sistema → Portales de clientes se suman al proceso «Clientes».
        $cfg = PortalesServicio::aplicarAreas(config('areas'));
        $user = auth()->user();
        $isAdmin = $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['admin', 'owner']);

        // Menú guardado en la tabla NAVEGACION (Sistema › Menú): cada opción trae su permiso.
        $desdeTabla = MenuNavegacionServicio::activo();

        // 1. Todas las opciones con URL que el usuario puede ver hoy (tabla «menus» anterior).
        $leaves = [];
        if (! $desdeTabla) {
            foreach ([session('menusLeft', []), session('menusTop', [])] as $tree) {
                static::flatten(is_array($tree) ? $tree : [], $leaves);
            }
        }

        // 2. Opciones declaradas explícitamente en cada área.
        $areas = [];
        $used = [];
        foreach ($cfg['areas'] ?? [] as $key => $area) {
            $items = [];
            foreach ($area['items'] ?? [] as $def) {
                $url = trim($def['url'], '/');
                $inMenu = isset($leaves[$url]);

                if ($desdeTabla) {
                    if (! MenuNavegacionServicio::permitido($def, $user, $isAdmin)) {
                        continue;
                    }
                } elseif (! empty($def['extra'])) {
                    // 'todos' => true: herramienta personal que ve cualquier usuario con sesión.
                    $allowed = $isAdmin || $inMenu || (! empty($def['todos']) && $user);
                    if (! $allowed && ! empty($def['roles']) && $user && method_exists($user, 'hasAnyRole')) {
                        $allowed = $user->hasAnyRole($def['roles']);
                    }
                    foreach ($def['can'] ?? [] as $perm) {
                        if ($allowed) {
                            break;
                        }
                        try {
                            $allowed = $user && $user->can($perm);
                        } catch (\Throwable $e) {
                            $allowed = false;
                        }
                    }
                    if (! $allowed) {
                        continue;
                    }
                } elseif (! $inMenu) {
                    continue;
                }

                $used[$url] = true;
                $items[] = static::item($url, $def, $leaves[$url] ?? null);
            }
            // Portales de clientes: módulos que agregó el administrador (Clientes → Configurar portal).
            // Solo si el usuario ya puede ver el portal (tiene alguna opción del área).
            if ($items && PortalesServicio::get($key)) {
                foreach (PortalModulosServicio::itemsMenu($key, $isAdmin) as $def) {
                    $url = trim($def['url'], '/');
                    $used[$url] = true;
                    $items[] = static::item($url, $def, null);
                }
            }
            $areas[$key] = array_merge($area, ['key' => $key, 'items' => $items]);
        }

        // 3. El resto del menú se asigna por prefijo de URL; lo que sobre va a "Otros".
        $others = [];
        foreach ($leaves as $url => $leaf) {
            if (isset($used[$url])) {
                continue;
            }
            $target = null;
            $best = -1;
            foreach ($cfg['areas'] ?? [] as $key => $area) {
                foreach ($area['prefixes'] ?? [] as $prefix) {
                    $prefix = trim($prefix, '/');
                    if (($url === $prefix || Str::startsWith($url, $prefix.'/')) && strlen($prefix) > $best) {
                        $best = strlen($prefix);
                        $target = $key;
                    }
                }
            }
            $item = static::item($url, ['section' => 'otros'], $leaf);
            if ($target) {
                $areas[$target]['items'][] = $item;
            } else {
                $others[] = $item;
            }
        }
        if ($others) {
            $areas['otros'] = array_merge($cfg['fallback'] ?? [], ['key' => 'otros', 'items' => $others]);
        }

        // 3b. Espacio (página de inicio) de cada área: resumen con indicadores y accesos.
        foreach ($areas as $key => &$area) {
            if (empty($area['items']) || ! empty($area['soon']) || ($area['hub'] ?? true) === false || $key === 'otros') {
                continue;
            }
            array_unshift($area['items'], static::item('espacio/'.$key, [
                'label' => 'Resumen',
                'icon' => 'fas fa-house',
                'section' => 'hub',
                'description' => 'Indicadores y accesos de '.$area['name'].'.',
            ], null));
            $area['hub'] = url('espacio/'.$key);
        }
        unset($area);

        // 4. Quita áreas vacías, agrupa por sección y marca la opción activa.
        $path = trim(request()->path(), '/');
        $current = null;
        $currentItem = null;
        $bestLen = -1;
        $sectionOrder = array_merge(['hub'], array_keys($cfg['sections'] ?? []));

        foreach ($areas as $key => &$area) {
            if (empty($area['items']) && empty($area['soon'])) {
                unset($areas[$key]);

                continue;
            }
            foreach ($area['items'] as &$it) {
                if ($it['external']) {
                    continue;
                }
                $u = $it['url'];
                if (($path === $u || Str::startsWith($path, $u.'/')) && strlen($u) > $bestLen) {
                    $bestLen = strlen($u);
                    $current = $key;
                    $currentItem = $it;
                }
            }
            unset($it);
        }
        unset($area);

        // Páginas internas que no son una opción del menú (detalle, edición…): se asignan al área por prefijo.
        if (! $current) {
            $best = -1;
            foreach ($cfg['areas'] ?? [] as $key => $def) {
                if (! isset($areas[$key])) {
                    continue;
                }
                foreach (array_merge($def['prefixes'] ?? [], ['espacio/'.$key]) as $prefix) {
                    $prefix = trim($prefix, '/');
                    if (($path === $prefix || Str::startsWith($path, $prefix.'/')) && strlen($prefix) > $best) {
                        $best = strlen($prefix);
                        $current = $key;
                    }
                }
            }
        }

        foreach ($areas as $key => &$area) {
            $area['active'] = $key === $current;
            $sections = [];
            foreach ($area['items'] as &$it) {
                $it['active'] = $currentItem && $it['url'] === $currentItem['url'] && $key === $current;
                $sections[$it['section']][] = $it;
            }
            unset($it);
            uksort($sections, function ($a, $b) use ($sectionOrder) {
                return array_search($a, $sectionOrder) <=> array_search($b, $sectionOrder);
            });
            $area['sections'] = $sections;
            $area['count'] = count(array_filter($area['items'], fn ($i) => $i['section'] !== 'hub'));
            $area['first'] = $area['items'][0]['href'] ?? '#';
            $area['hub'] = is_string($area['hub'] ?? null) ? $area['hub'] : null;
            $area['primary'] = collect($area['items'])->firstWhere('primary', true);
            $area['soon'] = ! empty($area['soon']);
        }
        unset($area);

        // 5. Dominios (bloques de empresa) con sus áreas visibles.
        $domains = [];
        $placed = [];
        foreach ($cfg['domains'] ?? [] as $dKey => $dom) {
            $list = [];
            foreach ($dom['areas'] ?? [] as $aKey) {
                if (isset($areas[$aKey])) {
                    $areas[$aKey]['domain'] = $dKey;
                    $list[] = &$areas[$aKey];
                    $placed[$aKey] = true;
                }
            }
            $active = array_filter($list, fn ($a) => empty($a['soon']));
            if ($active) {
                $domains[$dKey] = array_merge($dom, ['key' => $dKey, 'areas' => $list, 'active' => false]);
            }
            unset($list);
        }
        $rest = array_filter(array_keys($areas), fn ($k) => ! isset($placed[$k]) && empty($areas[$k]['soon']));
        if ($rest) {
            $list = [];
            foreach ($rest as $aKey) {
                $areas[$aKey]['domain'] = 'otros';
                $list[] = &$areas[$aKey];
            }
            $domains['otros'] = array_merge($cfg['fallback'] ?? [], ['key' => 'otros', 'areas' => $list, 'active' => false]);
            unset($list);
        }
        if ($current && isset($areas[$current]['domain'], $domains[$areas[$current]['domain']])) {
            $domains[$areas[$current]['domain']]['active'] = true;
        }

        // 6. Anillo 1: macroprocesos (estratégicos, misionales, de apoyo) con sus procesos visibles.
        $macros = [];
        foreach ($cfg['macroprocesos'] ?? [] as $mKey => $macro) {
            $lista = array_values(array_filter($domains, fn ($d) => ($d['macro'] ?? null) === $mKey));
            if ($lista) {
                $macros[] = array_merge($macro, ['key' => $mKey, 'domains' => $lista]);
            }
        }

        return static::$cache = [
            'macros' => $macros,
            'domains' => array_values($domains),
            'currentDomain' => $current && isset($areas[$current]['domain']) ? ($domains[$areas[$current]['domain']] ?? null) : null,
            'areas' => array_values(array_filter($areas, fn ($a) => empty($a['soon']))),
            'current' => $current ? $areas[$current] : null,
            'currentItem' => $currentItem,
            'sections' => $cfg['sections'] ?? [],
        ];
    }

    /** Opciones del menú que más se parecen a una ruta que no existe. */
    public static function sugerencias(string $ruta, int $max = 6): array
    {
        $palabras = collect(preg_split('/[\/\-_.?=&]+/', Str::lower($ruta)))->filter(fn ($p) => mb_strlen($p) > 2 && ! is_numeric($p))->values();
        $items = collect(static::searchIndex())->map(function ($it) use ($palabras, $ruta) {
            $texto = Str::lower(Str::ascii($it['label'].' '.$it['area'].' '.$it['href']));
            $score = $palabras->sum(fn ($p) => Str::contains($texto, Str::ascii($p)) ? 3 : 0);
            similar_text(Str::lower($ruta), Str::lower(parse_url($it['href'], PHP_URL_PATH) ?? ''), $pct);

            return $it + ['score' => $score + $pct / 25];
        });

        return $items->sortByDesc('score')->take($max)->values()->all();
    }

    /** Datos compactos para el buscador (Ctrl + K). */
    public static function searchIndex(): array
    {
        $out = [];
        foreach (static::build()['areas'] as $area) {
            if ($area['soon']) {
                continue;
            }
            foreach ($area['items'] as $it) {
                $out[] = [
                    'label' => $it['section'] === 'hub' ? 'Espacio · '.$area['name'] : $it['label'],
                    'area' => $area['name'],
                    'areaKey' => $area['key'],
                    'color' => $area['color'],
                    'icon' => $it['icon'],
                    'description' => $it['description'],
                    'href' => $it['href'],
                    'external' => $it['external'],
                ];
            }
        }

        return $out;
    }

    protected static function item(string $url, array $def, ?array $leaf): array
    {
        $external = Str::startsWith($url, ['http://', 'https://']);

        return [
            'url' => $url,
            'href' => $external ? $url : url($url),
            'external' => $external,
            'label' => $def['label'] ?? ($leaf['label'] ?? $url),
            'icon' => ($def['icon'] ?? null) ?: (($leaf['icon'] ?? null) ?: 'fas fa-circle'),
            'description' => $def['description'] ?? null,
            'section' => $def['section'] ?? 'otros',
            'primary' => ! empty($def['primary']),
        ];
    }

    protected static function flatten(array $tree, array &$leaves): void
    {
        foreach ($tree as $node) {
            $url = isset($node['MENU_URL']) ? trim((string) $node['MENU_URL'], '/') : '';
            if ($url !== '' && ! isset($leaves[$url])) {
                $leaves[$url] = [
                    'label' => $node['MENU_LABEL'] ?? $url,
                    'icon' => trim((string) ($node['MENU_ICON'] ?? '')),
                ];
            }
            if (! empty($node['submenu']) && is_array($node['submenu'])) {
                static::flatten($node['submenu'], $leaves);
            }
        }
    }
}
