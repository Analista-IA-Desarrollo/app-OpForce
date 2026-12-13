<?php

/*
|--------------------------------------------------------------------------
| Índice de módulos (docs/modulos/README.md, sección automática)
|--------------------------------------------------------------------------
|   php scripts/docs/generar-indice-modulos.php
|   (en Docker: docker cp al contenedor; BASE=/var/www/html SALIDA=/tmp/README.md php generar-indice-modulos.php)
|
| Lee el LEEME.md de cada módulo (app/Modulos/<Modulo>/LEEME.md, generado con scripts/orden/generar-leeme.php)
| y arma la tabla entre <!-- auto:inicio --> y <!-- auto:fin -->. Lo que está fuera de las marcas se conserva.
| Reemplaza al índice de scripts/docs/generar-readmes.php, que es de la estructura anterior
| (app/Modulos/<Proceso>/<Modulo>/README.md).
*/

$base = getenv('BASE') ?: realpath(__DIR__.'/../..');
$salida = getenv('SALIDA') ?: $base.'/docs/modulos/README.md';
$entrada = getenv('ENTRADA') ?: $salida;

$filas = [];
foreach (glob($base.'/app/Modulos/*', GLOB_ONLYDIR) as $dir) {
    $modulo = basename($dir);
    $leeme = "$dir/LEEME.md";
    if (! is_file($leeme)) {
        $filas[] = ['—', $modulo, "app/Modulos/$modulo", null, null, null, false];

        continue;
    }
    $t = file_get_contents($leeme);
    $titulo = preg_match('/^# (.+)$/m', $t, $m) ? trim($m[1]) : $modulo;
    [$proceso, $nombre] = str_contains($titulo, ' · ') ? explode(' · ', $titulo, 2) : ['—', $titulo];

    $seccion = function (string $nombreSeccion) use ($t): string {
        return preg_match('/^## '.preg_quote($nombreSeccion, '/').'\s*\n(.*?)(?=^## |\z)/ms', $t, $m) ? $m[1] : '';
    };
    // Filas de tabla (sin encabezado ni separador)
    $contarFilas = function (string $texto): int {
        $n = 0;
        foreach (preg_split('/\R/', $texto) as $linea) {
            if (str_starts_with($linea, '| `')) {
                $n++;
            }
        }

        return $n;
    };
    $rutas = preg_match('/\((\d+) rutas en total/', $t, $m) ? (int) $m[1] : null;
    $filas[] = [$proceso, $nombre, "app/Modulos/$modulo", $contarFilas($seccion('Pantallas')), $rutas, $contarFilas($seccion('Tablas')), true];
}
usort($filas, fn ($a, $b) => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

$md = "<!-- auto:inicio -->\n";
$md .= "| Proceso | Módulo | Código | Pantallas GET | Rutas | Tablas |\n|---|---|---|---|---|---|\n";
foreach ($filas as [$p, $n, $c, $g, $r, $tb, $tieneLeeme]) {
    $enlace = $tieneLeeme ? "[{$n}](../../{$c}/LEEME.md)" : "{$n} (sin LEEME)";
    $md .= "| {$p} | {$enlace} | `{$c}` | ".($g ?? '—').' | '.($r ?? '—').' | '.($tb ?? '—')." |\n";
}
$md .= "\n_Generado con `php scripts/docs/generar-indice-modulos.php` a partir del LEEME.md de cada módulo._\n<!-- auto:fin -->\n";

$previo = is_file($entrada) ? file_get_contents($entrada) : "# Módulos\n\n";
$nuevo = preg_match('/<!-- auto:inicio -->.*?<!-- auto:fin -->\n?/s', $previo)
    ? preg_replace('/<!-- auto:inicio -->.*?<!-- auto:fin -->\n?/s', addcslashes($md, '\\$'), $previo)
    : rtrim($previo)."\n\n".$md;
file_put_contents($salida, $nuevo);
echo 'Índice: '.count($filas)." módulos → {$salida}\n";
