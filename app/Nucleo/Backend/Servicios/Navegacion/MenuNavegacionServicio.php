<?php

namespace App\Nucleo\Backend\Servicios\Navegacion;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Menú de OpForce guardado en la base (tabla NAVEGACION) y editable desde Sistema › Menú.
 *
 * Árbol: macro (macroproceso) › proceso (dominio de la barra superior) › area › opcion.
 * Las secciones (tipo «seccion») agrupan las opciones dentro de un área.
 *
 * Al arrancar, aplicar() reemplaza en memoria config('areas.sections|macroprocesos|domains|areas')
 * con lo guardado en la tabla, en el mismo formato que config/areas.php: todo lo que lee esa
 * configuración (menú, mapa de procesos, roles, conexiones…) ve lo que edita el administrador.
 * Si la tabla está vacía o no existe, se usa config/areas.php como siempre.
 *
 * Cada opción lleva su permiso: la ve quien tenga ese permiso (sin permiso: cualquier usuario con sesión).
 */
class MenuNavegacionServicio
{
    public const TABLA = 'NAVEGACION';

    private const CACHE = 'navegacion.estructura.v1';

    /** Columnas propias; el resto de propiedades de config/areas.php van en NAVE_DATOS (json). */
    private const PROPIAS = ['name', 'label', 'icon', 'color', 'description', 'url', 'section', 'items', 'areas', 'macro', 'perm'];

    /** config('areas') tal como venía del archivo, antes de aplicar la tabla. */
    public static ?array $original = null;

    protected static bool $activo = false;

    /** true si el menú sale de la tabla. */
    public static function activo(): bool
    {
        return static::$activo;
    }

    /** Reemplaza la estructura del menú en config('areas') con la de la tabla (si tiene datos). */
    public static function aplicar(): void
    {
        static::$original ??= config('areas');
        $estructura = static::estructura();
        static::$activo = $estructura !== null;
        if ($estructura) {
            config([
                'areas.sections' => $estructura['sections'],
                'areas.macroprocesos' => $estructura['macroprocesos'],
                'areas.domains' => $estructura['domains'],
                'areas.areas' => $estructura['areas'],
            ]);
        }
    }

    /** Estructura en formato config/areas.php, o null si la tabla no existe o está vacía. */
    public static function estructura(): ?array
    {
        try {
            $guardada = Cache::get(static::CACHE);
            if (is_array($guardada)) {
                return $guardada ?: null;
            }
            if (! Schema::hasTable(static::TABLA)) {
                return null;
            }
            $estructura = static::construir();
            Cache::forever(static::CACHE, $estructura ?? []);

            return $estructura;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    public static function limpiarCache(): void
    {
        Cache::forget(static::CACHE);
    }

    protected static function construir(): ?array
    {
        $nodos = DB::table(static::TABLA)->orderBy('NAVE_ORDEN')->orderBy('NAVE_ID')->get();
        if ($nodos->isEmpty()) {
            return null;
        }
        $permisos = DB::table('permissions')->pluck('name', 'id');
        $hijos = $nodos->groupBy(fn ($n) => (int) $n->NAVE_PADRE);
        $datos = fn ($n) => json_decode($n->NAVE_DATOS ?? '[]', true) ?: [];
        $limpio = fn (array $a) => array_filter($a, fn ($v) => $v !== null && $v !== '');
        $activos = fn ($lista, string $tipo) => $lista->where('NAVE_TIPO', $tipo)->filter(fn ($n) => (bool) $n->NAVE_ACTIVO);

        $out = ['sections' => [], 'macroprocesos' => [], 'domains' => [], 'areas' => []];

        foreach ($activos($nodos, 'seccion') as $s) {
            $out['sections'][$s->NAVE_CLAVE] = $s->NAVE_NOMBRE;
        }

        $area = function ($a) use ($hijos, $datos, $limpio, $permisos, $activos) {
            $items = [];
            foreach ($activos($hijos->get($a->NAVE_ID, collect()), 'opcion') as $o) {
                $items[] = $limpio([
                    'url' => $o->NAVE_URL,
                    'label' => $o->NAVE_NOMBRE,
                    'icon' => $o->NAVE_ICONO,
                    'section' => $o->NAVE_SECCION ?: 'otros',
                    'description' => $o->NAVE_DESCRIPCION,
                ]) + ['perm' => $o->PERM_ID ? ($permisos[$o->PERM_ID] ?? null) : null] + $datos($o);
            }

            return $limpio(['name' => $a->NAVE_NOMBRE, 'icon' => $a->NAVE_ICONO, 'color' => $a->NAVE_COLOR, 'description' => $a->NAVE_DESCRIPCION])
                + $datos($a) + ['items' => $items];
        };

        foreach ($activos($nodos, 'macro') as $m) {
            $out['macroprocesos'][$m->NAVE_CLAVE] = $limpio(['name' => $m->NAVE_NOMBRE, 'description' => $m->NAVE_DESCRIPCION, 'icon' => $m->NAVE_ICONO, 'color' => $m->NAVE_COLOR]) + $datos($m);
            foreach ($activos($hijos->get($m->NAVE_ID, collect()), 'proceso') as $p) {
                $claves = [];
                foreach ($activos($hijos->get($p->NAVE_ID, collect()), 'area') as $a) {
                    $out['areas'][$a->NAVE_CLAVE] = $area($a);
                    $claves[] = $a->NAVE_CLAVE;
                }
                $out['domains'][$p->NAVE_CLAVE] = $limpio(['name' => $p->NAVE_NOMBRE, 'icon' => $p->NAVE_ICONO, 'color' => $p->NAVE_COLOR, 'description' => $p->NAVE_DESCRIPCION])
                    + $datos($p) + ['macro' => $m->NAVE_CLAVE, 'areas' => $claves];
            }
        }
        // Áreas sin proceso: el menú las muestra en «Otros».
        foreach ($activos($nodos, 'area')->filter(fn ($a) => ! $a->NAVE_PADRE) as $a) {
            $out['areas'][$a->NAVE_CLAVE] = $area($a);
        }

        return $out;
    }

    /** Opción visible para el usuario según su permiso (y las reglas «extra» de config/areas.php). */
    /** Permisos del usuario (nombre => true) o true si lo puede todo; se calcula una vez por petición. */
    protected static array $permisosDe = [];

    protected static ?array $todosLosPermisos = null;

    /**
     * Igual que $user->can($permiso) pero sin pasar por el Gate en cada opción del menú (~250 por página):
     * el rol «owner» lo puede todo (Gate::before) y el resto se resuelve con sus permisos de spatie.
     * Si el nombre no es un permiso (una habilidad definida con Gate::define), se pregunta al Gate.
     */
    protected static function puede($user, string $permiso): bool
    {
        try {
            $clave = $user->getKey();
            if (! array_key_exists($clave, static::$permisosDe)) {
                static::$permisosDe[$clave] = $user->hasRole('owner') ? true : $user->getAllPermissions()->pluck('name')->flip()->all();
            }
            $suyos = static::$permisosDe[$clave];
            if ($suyos === true || isset($suyos[$permiso])) {
                return true;
            }
            static::$todosLosPermisos ??= DB::table('permissions')->pluck('name')->flip()->all();

            return isset(static::$todosLosPermisos[$permiso]) ? false : $user->can($permiso);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function permitido(array $def, $user, bool $esAdmin): bool
    {
        if (! $user) {
            return false;
        }
        $puede = fn (?string $p) => $p !== null && $p !== '' && static::puede($user, $p);
        $perm = $def['perm'] ?? null;
        if (empty($def['extra'])) {
            return $perm === null ? true : $puede($perm);
        }
        // Opciones «extra»: admin, permiso propio, todos, roles o cualquiera de 'can'.
        if ($esAdmin || $puede($perm) || ! empty($def['todos'])) {
            return true;
        }
        if (! empty($def['roles']) && method_exists($user, 'hasAnyRole') && $user->hasAnyRole($def['roles'])) {
            return true;
        }
        foreach ($def['can'] ?? [] as $p) {
            if ($puede($p)) {
                return true;
            }
        }

        return false;
    }

    // ── Importación desde config/areas.php ─────────────────────────────────

    /**
     * Llena la tabla con la estructura de config/areas.php. Conserva quién ve cada opción:
     * el permiso y si está activa salen de la tabla «menus» (lo que hoy decide qué se ve);
     * las opciones que solo estaban en «menus» se ubican en su área por prefijo de URL.
     * Devuelve el número de opciones importadas.
     */
    public static function importar(?array $cfg = null, string $usuario = 'SYSTEM'): int
    {
        $cfg ??= static::$original ?? config('areas');
        $ahora = now();

        $menus = [];
        foreach (DB::table('menus')->whereNull('MENU_FECHAELIMINADO')->whereNotNull('MENU_URL')->orderByDesc('MENU_ENABLED')->get() as $m) {
            $u = trim((string) $m->MENU_URL, '/');
            if ($u !== '' && ! isset($menus[$u])) {
                $menus[$u] = $m;
            }
        }
        $permRuta = static::permisosDeRutas();
        $insertar = function (array $fila) use ($usuario, $ahora) {
            return (int) DB::table(static::TABLA)->insertGetId($fila + [
                'NAVE_ACTIVO' => true, 'NAVE_CREADOPOR' => $usuario, 'NAVE_FECHACREADO' => $ahora,
            ], 'NAVE_ID');
        };
        $extra = fn (array $def) => ($x = array_diff_key($def, array_flip(static::PROPIAS))) ? json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;

        $cuantos = DB::transaction(function () use ($cfg, $menus, $permRuta, $insertar, $extra) {
            DB::table(static::TABLA)->delete();
            $cuantos = 0;

            $o = 0;
            foreach ($cfg['sections'] ?? [] as $clave => $nombre) {
                $insertar(['NAVE_TIPO' => 'seccion', 'NAVE_CLAVE' => $clave, 'NAVE_NOMBRE' => $nombre, 'NAVE_ORDEN' => $o++]);
            }

            $areaId = [];
            $crearArea = function (string $clave, array $a, ?int $padre, int $ord) use ($insertar, $extra, $menus, $permRuta, &$areaId, &$cuantos) {
                $id = $insertar(['NAVE_TIPO' => 'area', 'NAVE_CLAVE' => $clave, 'NAVE_PADRE' => $padre, 'NAVE_ORDEN' => $ord,
                    'NAVE_NOMBRE' => $a['name'] ?? $clave, 'NAVE_ICONO' => $a['icon'] ?? null, 'NAVE_COLOR' => $a['color'] ?? null,
                    'NAVE_DESCRIPCION' => $a['description'] ?? null, 'NAVE_DATOS' => $extra($a)]);
                $areaId[$clave] = $id;
                foreach (array_values($a['items'] ?? []) as $i => $it) {
                    $u = trim($it['url'], '/');
                    $fila = $menus[$u] ?? null;
                    if (! empty($it['extra'])) {
                        // Se ve por admin/roles/can/todos; o, como antes, si su fila de «menus» le da permiso.
                        $perm = ($fila && $fila->MENU_ENABLED) ? $fila->PERM_ID : null;
                        if ($fila && $fila->MENU_ENABLED && ! $fila->PERM_ID) {
                            $it['todos'] = true; // fila de «menus» sin permiso: la veía cualquier usuario
                        }
                        $activo = true;
                    } elseif ($fila) {
                        $perm = $fila->PERM_ID;
                        $activo = (bool) $fila->MENU_ENABLED;
                    } else {
                        // No estaba en «menus»: hoy no se ve. Queda oculta, con el permiso de su ruta.
                        $perm = $permRuta[$u] ?? null;
                        $activo = false;
                    }
                    if ($u === 'app/menu') {
                        $u = 'app/navegacion'; // la pantalla Menú ahora edita esta tabla
                    }
                    $insertar(['NAVE_TIPO' => 'opcion', 'NAVE_PADRE' => $id, 'NAVE_ORDEN' => $i, 'NAVE_URL' => $u,
                        'NAVE_NOMBRE' => $it['label'] ?? $u, 'NAVE_ICONO' => $it['icon'] ?? null, 'NAVE_SECCION' => $it['section'] ?? 'otros',
                        'NAVE_DESCRIPCION' => $it['description'] ?? null, 'PERM_ID' => $perm, 'NAVE_ACTIVO' => $activo, 'NAVE_DATOS' => $extra($it)]);
                    $cuantos++;
                }
            };

            $ubicadas = [];
            $om = 0;
            foreach ($cfg['macroprocesos'] ?? [] as $mClave => $m) {
                $mId = $insertar(['NAVE_TIPO' => 'macro', 'NAVE_CLAVE' => $mClave, 'NAVE_ORDEN' => $om++, 'NAVE_NOMBRE' => $m['name'] ?? $mClave,
                    'NAVE_ICONO' => $m['icon'] ?? null, 'NAVE_COLOR' => $m['color'] ?? null, 'NAVE_DESCRIPCION' => $m['description'] ?? null, 'NAVE_DATOS' => $extra($m)]);
                $op = 0;
                foreach ($cfg['domains'] ?? [] as $dClave => $d) {
                    if (($d['macro'] ?? null) !== $mClave) {
                        continue;
                    }
                    $dId = $insertar(['NAVE_TIPO' => 'proceso', 'NAVE_CLAVE' => $dClave, 'NAVE_PADRE' => $mId, 'NAVE_ORDEN' => $op++,
                        'NAVE_NOMBRE' => $d['name'] ?? $dClave, 'NAVE_ICONO' => $d['icon'] ?? null, 'NAVE_COLOR' => $d['color'] ?? null,
                        'NAVE_DESCRIPCION' => $d['description'] ?? null, 'NAVE_DATOS' => $extra($d)]);
                    foreach (array_values($d['areas'] ?? []) as $i => $aClave) {
                        if (isset($cfg['areas'][$aClave]) && ! isset($ubicadas[$aClave])) {
                            $crearArea($aClave, $cfg['areas'][$aClave], $dId, $i);
                            $ubicadas[$aClave] = true;
                        }
                    }
                }
            }
            // Áreas sin proceso (o de un proceso sin macroproceso): sin padre, el menú las pone en «Otros».
            foreach ($cfg['areas'] ?? [] as $aClave => $a) {
                if (! isset($ubicadas[$aClave])) {
                    $crearArea($aClave, $a, null, 900);
                }
            }

            // Opciones que solo estaban en «menus»: a su área por el prefijo más largo; si no, a «Otros».
            $declaradas = [];
            foreach ($cfg['areas'] ?? [] as $a) {
                foreach ($a['items'] ?? [] as $it) {
                    $declaradas[trim($it['url'], '/')] = true;
                }
            }
            $siguiente = [];
            foreach ($menus as $u => $m) {
                if (isset($declaradas[$u]) || $u === 'app/menu') {
                    continue;
                }
                $destino = null;
                $mejor = -1;
                foreach ($cfg['areas'] ?? [] as $aClave => $a) {
                    foreach ($a['prefixes'] ?? [] as $p) {
                        $p = trim($p, '/');
                        if (($u === $p || Str::startsWith($u, $p.'/')) && strlen($p) > $mejor) {
                            $mejor = strlen($p);
                            $destino = $aClave;
                        }
                    }
                }
                if (! $destino) {
                    $destino = 'otros';
                    if (! isset($areaId['otros'])) {
                        $crearArea('otros', ($cfg['fallback'] ?? ['name' => 'Otros']) + ['items' => []], null, 999);
                    }
                }
                $siguiente[$destino] = ($siguiente[$destino] ?? 100) + 1;
                $insertar(['NAVE_TIPO' => 'opcion', 'NAVE_PADRE' => $areaId[$destino], 'NAVE_ORDEN' => $siguiente[$destino], 'NAVE_URL' => $u,
                    'NAVE_NOMBRE' => $m->MENU_LABEL ?: $u, 'NAVE_ICONO' => trim((string) $m->MENU_ICON) ?: null, 'NAVE_SECCION' => 'otros',
                    'PERM_ID' => $m->PERM_ID, 'NAVE_ACTIVO' => (bool) $m->MENU_ENABLED]);
                $cuantos++;
            }

            return $cuantos;
        });

        static::limpiarCache();

        return $cuantos;
    }

    /** URL de cada ruta GET => id del primer permiso que exige (para opciones que no estaban en «menus»). */
    public static function permisosDeRutas(): array
    {
        $ids = DB::table('permissions')->pluck('id', 'name');
        $out = [];
        foreach (Route::getRoutes() as $r) {
            if (! in_array('GET', $r->methods(), true)) {
                continue;
            }
            foreach ($r->gatherMiddleware() as $mw) {
                if (is_string($mw) && preg_match('/^permission:([^,|]+)/', $mw, $m) && isset($ids[$m[1]])) {
                    $out[trim($r->uri(), '/')] = $ids[$m[1]];
                    break;
                }
            }
        }

        return $out;
    }
}
