<?php

/*
|--------------------------------------------------------------------------
| LEEME.md de un módulo a partir del código real
|--------------------------------------------------------------------------
|   php scripts/orden/generar-leeme.php <Modulo> [spec.json]
|   (en Docker: docker cp al contenedor y ejecutar ahí, necesita las rutas cargadas)
|
| Escribe app/Modulos/<Modulo>/LEEME.md con: qué hace, pantallas (rutas GET y permisos),
| tablas, de qué depende (Núcleo / otros módulos), quién lo usa y estructura.
| Conserva del LEEME anterior la descripción, la tabla de pantallas del menú y las
| «Notas del equipo».
*/

$base = getenv('ZAFORA_BASE') ?: realpath(__DIR__.'/../..');
require $base.'/vendor/autoload.php';
$app = require $base.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Str;

$M = $argv[1] ?? exit("Uso: generar-leeme.php <Modulo> [spec.json]\n");
$spec = isset($argv[2]) && is_file($argv[2]) ? json_decode(file_get_contents($argv[2]), true) : [];
if (isset($spec['modulos'])) {
    $spec = $spec['modulos'][$M] ?? [];
}
$destino = $spec['destino'] ?? "app/Modulos/$M";
$M = $spec['modulo'] ?? $M;
$dir = base_path($destino);
$ns = 'App\\'.str_replace('/', '\\', substr($destino, 4)).'\\';
$clave = $spec['clave'] ?? Str::kebab($M);
$archivoLeeme = "$dir/LEEME.md";
$anterior = is_file($archivoLeeme) ? file_get_contents($archivoLeeme) : '';

$archivos = [];
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
    $archivos[] = str_replace('\\', '/', $f->getPathname());
}
sort($archivos);
$rel = fn ($p) => substr($p, strlen($dir) + 1);

// ── Descripción y notas del LEEME anterior ─────────────────────────────────
$titulo = $M;
$descripcion = '';
if (preg_match('/^# (.+)$/m', $anterior, $m)) {
    $titulo = trim($m[1]);
    $resto = substr($anterior, strpos($anterior, $m[0]) + strlen($m[0]));
    if (preg_match('/^\s*\n((?:(?!\||#|<!--).+\n?)+)/', $resto, $d)) {
        $descripcion = trim($d[1]);
    }
}
if (preg_match('/## Qué hace\s*\n(.+?)(?=\n## |\z)/s', $anterior, $q)) {
    $descripcion = trim($q[1]);
}
if (! empty($spec['descripcion'])) {
    $descripcion = $spec['descripcion'];
    $titulo = $spec['titulo'] ?? $titulo;
}
$pantallasMenu = '';
if (preg_match('/## Pantallas(?: del menú)?\s*\n\s*(\| Pantalla \|.+?)(?=\n\s*\n|\n## |\z)/s', $anterior, $p)) {
    $pantallasMenu = trim($p[1]);
}
$notas = '';
if (preg_match('/## Notas del equipo\s*\n(.+)$/s', $anterior, $n)) {
    // El módulo pasó de app/Modulos/<Proceso>/<Sub>/ a app/Modulos/<Modulo>/: un nivel menos.
    $notas = str_replace('](../../../../', '](../../../', trim($n[1]));
    foreach ($spec['notas'] ?? [] as [$a, $b]) {
        $notas = str_replace($a, $b, $notas);
    }
}

// ── Rutas del módulo ───────────────────────────────────────────────────────
$rutas = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($r) => str_starts_with(ltrim($r->getActionName(), '\\'), $ns));
$permisosDe = function ($r) {
    $p = [];
    foreach ($r->gatherMiddleware() as $mw) {
        if (is_string($mw) && preg_match('/^(permission|role|can|role_or_permission):(.+)$/', $mw, $m)) {
            foreach (preg_split('/[|,]/', $m[2]) as $x) {
                $p[] = $x;
            }
        }
        if (is_string($mw) && str_contains($mw, 'PersonalDePiso:')) {
            $p[] = 'piso:'.substr($mw, strrpos($mw, ':') + 1);
        }
        if ($mw === 'auth' || $mw === 'Illuminate\Auth\Middleware\Authenticate' || $mw === 'App\Http\Middleware\Authenticate') {
            $p[] = 'sesión';
        }
    }

    return array_values(array_unique($p));
};
$filas = [];
$permisos = [];
foreach ($rutas as $r) {
    $per = $permisosDe($r);
    foreach ($per as $x) {
        if ($x !== 'sesión' && ! str_starts_with($x, 'piso:')) {
            $permisos[$x] = true;
        }
    }
    if (! in_array('GET', $r->methods(), true)) {
        continue;
    }
    $accion = Str::after(ltrim($r->getActionName(), '\\'), $ns);
    $filas[] = sprintf('| `/%s` | %s | `%s` | %s |', ltrim($r->uri(), '/'), $r->getName() ? '`'.$r->getName().'`' : '—', $accion, $per ? '`'.implode('`, `', $per).'`' : 'pública');
}
$totalRutas = $rutas->count();

// ── Tablas ─────────────────────────────────────────────────────────────────
$tablas = [];
foreach ($archivos as $a) {
    if (str_contains($a, '/Backend/Modelos/') && str_ends_with($a, '.php')) {
        $c = file_get_contents($a);
        $clase = basename($a, '.php');
        if (preg_match('/protected\s+\$table\s*=\s*[\'"]([^\'"]+)/', $c, $t)) {
            $tablas[$t[1]] = "`Backend/Modelos/$clase`";
        } elseif (preg_match('/\bclass\s+\w+\s+extends\s+\w*Model\b/', $c) && ! preg_match('/\babstract\s+class/', $c)) {
            $tablas[Str::snake(Str::pluralStudly($clase))] = "`Backend/Modelos/$clase` (tabla por convención)";
        }
    }
    if (str_contains($a, '/BaseDeDatos/Migraciones/')) {
        preg_match_all('/Schema::create\(\s*[\'"]([^\'"]+)/', file_get_contents($a), $t);
        foreach ($t[1] as $x) {
            $tablas[$x] ??= 'migración `'.basename($a).'`';
        }
    }
}
ksort($tablas);

// ── Dependencias ───────────────────────────────────────────────────────────
$usa = []; // grupo => [clase => true]
foreach ($archivos as $a) {
    if (! str_ends_with($a, '.php')) {
        continue;
    }
    $c = file_get_contents($a);
    preg_match_all('/\\\\?(App\\\\[A-Za-z0-9_\\\\]+)/', $c, $mm);
    foreach (array_unique($mm[1]) as $fq) {
        $fq = rtrim($fq, '\\');
        if (str_starts_with($fq.'\\', $ns)) {
            continue;
        }
        $grupo = match (true) {
            str_starts_with($fq, 'App\\Nucleo\\') => 'Núcleo',
            str_starts_with($fq, 'App\\Models\\'), str_starts_with($fq, 'App\\Http\\'), str_starts_with($fq, 'App\\Integraciones\\'),
            str_starts_with($fq, 'App\\Providers\\'), str_starts_with($fq, 'App\\Events\\'), str_starts_with($fq, 'App\\Console\\'),
            str_starts_with($fq, 'App\\View\\'), str_starts_with($fq, 'App\\Exceptions\\'), str_starts_with($fq, 'App\\Notifications\\') => 'Compartido (aún fuera de app/Nucleo)',
            str_starts_with($fq, 'App\\Modulos\\') => 'Otro módulo: '.implode('/', array_slice(explode('\\', $fq), 2, preg_match('/^App\\\\Modulos\\\\[A-Z]\w+\\\\(Backend|Api|Proveedor|Rutas|Frontend|Pruebas)\\\\/', $fq) ? 1 : 2)),
            default => 'Otro',
        };
        $usa[$grupo][$fq] = true;
    }
    if (str_ends_with($a, '.blade.php')) {
        preg_match_all('/[\'"]((?:modulos|nucleo)\.[a-z0-9_.-]+|[a-z-]+::[a-z0-9_.-]+)[\'"]/', $c, $vv);
        foreach ($vv[1] as $v) {
            if (str_starts_with($v, $clave.'::')) {
                continue;
            }
            $g = str_starts_with($v, 'nucleo') ? 'Núcleo' : (str_starts_with($v, 'modulos.') ? 'Otro módulo: vistas' : 'Vistas de otro espacio');
            $usa[$g]['vista '.$v] = true;
        }
    }
}
ksort($usa);

// ── Quién lo usa (fuera del módulo) ────────────────────────────────────────
$usadoPor = [];
$buscar = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(app_path(), FilesystemIterator::SKIP_DOTS));
foreach ($buscar as $f) {
    $p = str_replace('\\', '/', $f->getPathname());
    if (! str_ends_with($p, '.php') || str_starts_with($p, $dir.'/') || str_contains($p, 'Nucleo/Compatibilidad/')) {
        continue;
    }
    $c = file_get_contents($p);
    if (str_contains($c, str_replace('\\', '\\\\', $ns)) || str_contains($c, $ns) || str_contains($c, "'$clave::")) {
        $usadoPor[] = substr($p, strlen(base_path()) + 1);
    }
}
foreach (['routes', 'config', 'database'] as $d) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path($d), FilesystemIterator::SKIP_DOTS)) as $f) {
        $p = str_replace('\\', '/', $f->getPathname());
        if (str_ends_with($p, '.php') && str_contains(file_get_contents($p), $ns)) {
            $usadoPor[] = substr($p, strlen(base_path()) + 1);
        }
    }
}
sort($usadoPor);

// ── Estructura ─────────────────────────────────────────────────────────────
$carpetas = [];
foreach ($archivos as $a) {
    $r = $rel($a);
    if ($r === 'LEEME.md') {
        continue;
    }
    $d = str_contains($r, '/') ? dirname($r) : '.';
    $carpetas[$d] = ($carpetas[$d] ?? 0) + 1;
}
ksort($carpetas);

// ── Escribir ───────────────────────────────────────────────────────────────
$o = "# $titulo\n\n";
$o .= "> Módulo `$M` · clave `$clave` · estándar en [docs/ARQUITECTURA.md](".str_repeat('../', substr_count($destino, '/') + 1)."docs/ARQUITECTURA.md).\n";
$o .= "> Secciones «Pantallas», «Tablas», «Depende de», «Quién lo usa» y «Estructura» generadas con `scripts/orden/generar-leeme.php`.\n\n";
$o .= "## Qué hace\n\n".($descripcion ?: '_Pendiente de describir._')."\n\n";

$o .= "## Pantallas\n\n";
if ($pantallasMenu) {
    $o .= "Del menú:\n\n$pantallasMenu\n\n";
}
$o .= "Rutas GET del módulo ($totalRutas rutas en total en `Rutas/`):\n\n";
$o .= $filas ? "| URL | Nombre | Acción | Acceso |\n|---|---|---|---|\n".implode("\n", $filas)."\n\n" : "_Sin rutas GET._\n\n";

$o .= "## Tablas\n\n";
if ($tablas) {
    $o .= "| Tabla | Dónde |\n|---|---|\n";
    foreach ($tablas as $t => $d) {
        $o .= "| `$t` | $d |\n";
    }
    $o .= "\n";
} else {
    $o .= "_No define tablas propias._\n\n";
}

$o .= "## Depende de\n\n";
if (! $usa) {
    $o .= "_Solo del framework._\n\n";
}
foreach ($usa as $g => $cl) {
    $lista = array_keys($cl);
    sort($lista);
    $aviso = str_starts_with($g, 'Otro módulo') ? ' ⚠️ rompe la regla de dependencia (pendiente: subir al Núcleo o usar eventos)' : '';
    $corto = function ($x) {
        if (! str_starts_with($x, 'App\\')) {
            return $x;
        }
        $x = preg_replace('/^App\\\\(Modulos\\\\[A-Za-z]+\\\\|Nucleo\\\\)?/', '', $x);

        return str_replace('\\', '/', $x);
    };
    $o .= "- **$g**$aviso: ".implode(', ', array_map(fn ($x) => '`'.$corto($x).'`', $lista))."\n";
}
$o .= "\n";

$o .= "## Quién lo usa\n\n";
$o .= '- **Permisos**: '.($permisos ? '`'.implode('`, `', array_keys($permisos)).'`' : 'ninguno en rutas')."\n";
$o .= '- **Código fuera del módulo**: '.($usadoPor ? implode(', ', array_map(fn ($x) => "`$x`", $usadoPor)) : 'ninguno')."\n\n";

$extras = $spec['fuera'] ?? [];
if (is_file(config_path("$clave.php"))) {
    array_unshift($extras, "Configuración: `config/$clave.php` (config/ no se mueve)");
}
if ($extras) {
    $o .= "## Fuera de la carpeta del módulo\n\n- ".implode("\n- ", $extras)."\n\n";
}

$o .= "## Estructura\n\n```\n";
foreach ($carpetas as $d => $n) {
    $o .= str_pad($d === '.' ? '(raíz)' : $d.'/', 52)."$n archivo".($n === 1 ? '' : 's')."\n";
}
$o .= "```\n";

if ($notas) {
    $o .= "\n## Notas del equipo\n\n$notas\n";
}

file_put_contents($archivoLeeme, $o);
echo "LEEME.md de $M: ".count($filas).' pantallas GET, '.count($tablas).' tablas, '.count($usadoPor)." usos externos\n";
