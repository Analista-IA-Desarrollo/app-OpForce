<?php

/*
| Genera el catálogo de requerimientos funcionales (docs/01-producto/requerimientos.md, sección automática)
| a partir del mapa de procesos (config/areas.php) y de la mini guía de cada pantalla (config/guias.php).
| Así el documento siempre coincide con lo que el sistema hace.
|
|   php scripts/docs/generar-requerimientos.php
*/

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$cfg = config('areas');
$guias = config('guias');
$rutas = collect(app('router')->getRoutes()->getRoutes())->map(fn ($r) => $r->uri())->unique();
// Una URL del menú coincide con una ruta si encaja con su patrón ({id}, {modulo?}…) o es su prefijo.
$encaja = function (string $uri, string $url): bool {
    if ($uri === $url || str_starts_with($uri, $url.'/')) {
        return true;
    }
    $patron = '';
    foreach (explode('/', $uri) as $seg) {
        $patron .= match (true) {
            (bool) preg_match('/^\{.+\?\}$/', $seg) => '(?:/[^/]+)?',
            (bool) preg_match('/^\{.+\}$/', $seg) => '/[^/]+',
            default => '/'.preg_quote($seg, '#'),
        };
    }

    return (bool) preg_match('#^'.$patron.'$#', '/'.$url);
};

$md = "<!-- auto:inicio · generado por scripts/docs/generar-requerimientos.php; no editar dentro de estas marcas -->\n";
$total = 0;
$sinRuta = [];
foreach ($cfg['macroprocesos'] as $mk => $macro) {
    $doms = collect($cfg['domains'])->filter(fn ($d) => ($d['macro'] ?? null) === $mk);
    if ($doms->isEmpty()) {
        continue;
    }
    $md .= "\n## ".($macro['name'] ?? $mk)."\n\n".(($macro['description'] ?? '') ? $macro['description']."\n" : '');
    foreach ($doms as $dk => $d) {
        $md .= "\n### ".$d['name']."\n\n".(($d['description'] ?? '') ? $d['description']."\n" : '');
        foreach ($d['areas'] ?? [] as $ak) {
            $a = $cfg['areas'][$ak] ?? null;
            if (! $a) {
                continue;
            }
            $codigo = strtoupper(substr(preg_replace('/[^a-z]/', '', $ak), 0, 4));
            $md .= "\n#### ".$a['name'].(($a['soon'] ?? false) ? ' · *pronto*' : '')."\n\n".(($a['description'] ?? '') ? $a['description']."\n\n" : '');
            if (empty($a['items'])) {
                $md .= "_Sin pantallas todavía: está en el mapa de procesos para construirse._\n";
                continue;
            }
            $md .= "| ID | Requerimiento | Regla / impacto | Pantalla | Permiso |\n|---|---|---|---|---|\n";
            $n = 0;
            foreach ($a['items'] as $it) {
                $n++;
                $total++;
                $url = trim(parse_url($it['url'] ?? '', PHP_URL_PATH) ?? '', '/');
                $g = $guias[$url] ?? null;
                $req = $g['para'] ?? ($it['description'] ?? $it['label']);
                $regla = $g['impacta'] ?? '';
                if ($url !== '' && ! $rutas->contains(fn ($x) => $encaja($x, $url))) {
                    $sinRuta[] = $url;
                }
                $md .= sprintf("| RF-%s-%02d | **%s.** %s | %s | `/%s` | %s |\n", $codigo, $n, $it['label'], str_replace('|', '/', $req), str_replace('|', '/', $regla), $url, implode(', ', array_map(fn ($p) => "`{$p}`", (array) ($it['can'] ?? []))) ?: '—');
            }
        }
    }
}
$md .= "\n_Total: {$total} requerimientos funcionales con pantalla._\n<!-- auto:fin -->\n";

$f = base_path('docs/01-producto/requerimientos.md');
$previo = file_get_contents($f);
file_put_contents($f, preg_replace('/<!-- auto:inicio.*?<!-- auto:fin -->\n?/s', addcslashes($md, '\\$'), $previo));
echo "{$total} requerimientos".($sinRuta ? ' · sin ruta: '.implode(', ', $sinRuta) : '')."\n";
