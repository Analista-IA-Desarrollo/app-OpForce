<?php

/*
 * Manuales · datos de ejemplo para las capturas. SOLO corre contra la copia zafora_manuales
 * (contenedor zafora-manuales, ver crear-copia.sh); si la base no es esa, no hace nada.
 * Ejecuta cada archivo de scripts/manuales/semillas/*.php (copiados a /tmp/semillas) como el usuario 304.
 */

$raiz = is_dir(__DIR__.'/../../vendor') ? __DIR__.'/../..' : '/var/www/html';
require $raiz.'/vendor/autoload.php';
$app = require $raiz.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$base = config('database.connections.'.config('database.default').'.database');
if ($base !== 'zafora_manuales') {
    fwrite(STDERR, "semilla: la base es «{$base}», no zafora_manuales. No hago nada.\n");
    exit(1);
}

auth()->login(App\Models\User::findOrFail(304));
$dir = is_dir('/tmp/semillas') ? '/tmp/semillas' : __DIR__.'/semillas';
$solo = $argv[1] ?? null;
foreach (glob($dir.'/*.php') as $f) {
    if ($solo && basename($f, '.php') !== $solo) {
        continue;
    }
    try {
        Illuminate\Support\Facades\DB::transaction(fn () => require $f);
        echo '✓ '.basename($f)."\n";
    } catch (Throwable $e) {
        echo '✗ '.basename($f).': '.$e->getMessage().' ('.basename($e->getFile()).':'.$e->getLine().")\n";
    }
}
