<?php

/*
 * Manuales · publica (o actualiza) cada manual en TIC › Manuales y guías como artículo tipo «manual» con su PDF adjunto.
 * Lo llama publicar.mjs:  docker exec -i <contenedor> php /tmp/publicar.php < lista.json
 * Cada elemento: {slug, titulo, resumen, proceso, contenido}. El PDF ya debe estar en storage/app/tic/conocimiento/manuales/<slug>.pdf
 * Si el artículo existe (mismo título) se actualiza; no se duplica.
 */

use App\Modulos\Tic\Backend\Modelos\Articulo;
use Illuminate\Support\Facades\Storage;

$raiz = is_dir(__DIR__.'/../../vendor') ? __DIR__.'/../..' : '/var/www/html';
require $raiz.'/vendor/autoload.php';
$app = require $raiz.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

auth()->login(App\Models\User::findOrFail(304)); // autor: quien pidió los manuales
$lista = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
foreach ($lista as $m) {
    $ruta = 'tic/conocimiento/manuales/'.$m['slug'].'.pdf';
    if (! Storage::disk('local')->exists($ruta)) {
        echo "✗ {$m['titulo']}: falta $ruta\n";

        continue;
    }
    $titulo = 'Manual de '.$m['titulo'];
    $a = Articulo::withTrashed()->firstOrNew(['TIAR_TITULO' => $titulo]);
    $nuevo = ! $a->exists;
    $a->fill([
        'USER_ID' => $a->USER_ID ?: auth()->id(),
        'TIAR_TIPO' => 'manual', 'TIAR_ESTADO' => 'publicado', 'TIAR_PROCESO' => $m['proceso'],
        'TIAR_RESUMEN' => mb_substr($m['resumen'], 0, 400), 'TIAR_CONTENIDO' => $m['contenido'],
        'TIAR_ARCHIVO' => $ruta, 'TIAR_ARCHIVONOMBRE' => 'Manual - '.$m['titulo'].'.pdf',
    ]);
    if ($a->trashed()) {
        $a->restore();
    }
    $a->save();
    echo ($nuevo ? '＋ ' : '↻ ').$titulo.' (#'.$a->TIAR_ID.")\n";
}
