<?php
/**
 * Mide las acciones del armador contra la base de ensayo (DB_DATABASE=zafora_ensayo_armador).
 * Cada petición arranca una aplicación nueva (como Apache por petición) y pasa por todos los middleware.
 * Uso (crea un armador de prueba SOLO en la base de ensayo; nunca en zafora_nueva):
 *   docker cp scripts/orden/apoyo/medir-armador.php app-web-1:/tmp/medir-armador.php
 *   docker exec -e DB_DATABASE=zafora_ensayo_armador app-web-1 php /tmp/medir-armador.php [rondas] [etiqueta]
 */
if (getenv('DB_DATABASE') !== 'zafora_ensayo_armador') {
    fwrite(STDERR, "Solo contra zafora_ensayo_armador\n");
    exit(1);
}
chdir('/var/www/html');
require '/var/www/html/vendor/autoload.php';

$rondas = (int) ($argv[1] ?? 3);
$etiqueta = $argv[2] ?? 'medicion';
$jar = [];
$res = [];

function app_nueva()
{
    $app = require '/var/www/html/bootstrap/app.php';

    return $app;
}

function pedir(string $metodo, string $uri, array $datos = [], bool $json = true): array
{
    global $jar;
    $app = app_nueva();
    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $q = 0;
    $sqlMs = 0.0;
    $app->booted(function ($app) use (&$q, &$sqlMs) {
        $app['db']->listen(function ($e) use (&$q, &$sqlMs) { $q++; $sqlMs += $e->time; });
    });
    $server = ['HTTP_HOST' => 'localhost:8443', 'HTTPS' => 'on', 'REMOTE_ADDR' => '10.9.9.9'];
    if ($json) {
        $server['HTTP_ACCEPT'] = 'application/json';
        $server['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
    }
    if (isset($jar['XSRF-TOKEN'])) {
        $server['HTTP_X_XSRF_TOKEN'] = urldecode($jar['XSRF-TOKEN']);
    }
    $content = $metodo === 'GET' ? null : json_encode($datos);
    if ($content !== null) {
        $server['CONTENT_TYPE'] = 'application/json';
    }
    $req = Illuminate\Http\Request::create('https://localhost:8443'.$uri, $metodo, $metodo === 'GET' ? $datos : [], $jar, [], $server, $content);
    $t = microtime(true);
    $r = $kernel->handle($req);
    $ms = (microtime(true) - $t) * 1000;
    $kernel->terminate($req, $r);
    foreach ($r->headers->getCookies() as $c) {
        $jar[$c->getName()] = $c->getValue();
    }
    $body = $r->getContent();
    $app->flush();

    return ['ms' => $ms, 'q' => $q, 'sql' => $sqlMs, 'status' => $r->getStatusCode(), 'bytes' => strlen($body), 'json' => json_decode($body, true), 'body' => $body];
}

function anotar(string $accion, array $r)
{
    global $res;
    $res[$accion][] = $r;
    if ($r["status"] >= 500) { echo substr(json_encode($r["json"]["message"] ?? substr(strip_tags($r["body"]),0,600)),0,800), "\n"; }
    printf("  %-22s %4d  %7.1f ms  %4d consultas (%6.1f ms SQL)  %8.1f KB\n", $accion, $r['status'], $r['ms'], $r['q'], $r['sql'], $r['bytes'] / 1024);
}

// ─── Armador de prueba (solo en la base de ensayo) ──────────────────────────
$app = app_nueva();
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$DB = $app['db'];
$bodega = App\Modulos\Indega\Backend\Modelos\Bodega::first();
$fam = $DB->table('IDG_MARBETES')->where('BODE_ID', $bodega->BODE_ID)->where('MARB_ARCHIVADO', false)->where('MARB_ESTADO', 'pending')->whereNull('PERS_ID')
    ->selectRaw('"FAMI_ID", count(*) n')->groupBy('FAMI_ID')->orderByDesc('n')->first();
$cedula = '9990001001';
$p = App\Modulos\Indega\Backend\Modelos\Personal::whereHas('tercero', fn ($q) => $q->where('TERC_IDENTIFICACION', $cedula))->first();
if (! $p) {
    $p = app(App\Modulos\Indega\Backend\Servicios\Operacion\PersonalPisoServicio::class)->registrar($bodega, ['cedula' => $cedula, 'nombre' => 'ARMADOR PRUEBA RENDIMIENTO', 'rol' => 'armador']);
}
$p->FAMI_ID = $fam->FAMI_ID;
$p->save();
$bodega->BODE_JORNADAACTIVA = true;
$bodega->BODE_JORNADAPAUSA = null;
$bodega->save();
// Si quedó un marbete en curso de una corrida anterior, vuelve a la cola.
foreach (App\Modulos\Indega\Backend\Modelos\Marbete::where('PERS_ID', $p->PERS_ID)->where('MARB_ESTADO', 'active')->get() as $m) {
    app(App\Modulos\Indega\Backend\Servicios\Operacion\MarbetesServicio::class)->reabrir($m);
}
$motivo = ($bodega->motivosPausa()[0]['id'] ?? null);
echo "Bodega {$bodega->BODE_ID}, familia {$fam->FAMI_ID} ({$fam->n} en cola), armador {$p->PERS_ID}, motivo de pausa: ".($motivo ?? '—')."\n";
$app->flush();

// ─── Entrar con la cédula (como el celular) ─────────────────────────────────
pedir('GET', '/indega/piso', [], false);
$r = pedir('POST', '/indega/piso', ['cedula' => $cedula], false);
echo "Entrar: {$r['status']}\n";

$B = '/indega/piso/armador';
for ($i = 0; $i < $rondas; $i++) {
    echo "Ronda ".($i + 1)."\n";
    anotar("ping (solo Laravel)", pedir("GET", "/indega/piso/ping"));
    $r = pedir("GET", $B, [], false);
    anotar('cargar app (HTML)', $r);
    anotar('estado / refresco', pedir('GET', $B.'/estado'));
    $r = pedir('POST', $B.'/tomar', ['marbete' => null, 'pref' => ['cola' => 'normal', 'productos' => 'normal', 'prioritarios' => true]]);
    anotar('tomar marbete', $r);
    $est = $r['json']['estado'] ?? null;
    $act = collect($est['marbetes'] ?? [])->firstWhere('id', $est['activoId'] ?? 0);
    if (! $act) {
        echo "  (no tomó: ".($r['json']['motivo'] ?? $r['status']).")\n";
        break;
    }
    $ps = $act['products'];
    anotar('marcar producto', pedir('POST', $B.'/productos/'.$ps[0]['id'].'/marcar', ['estado' => 'completed']));
    if (isset($ps[1])) {
        anotar('parte (capa)', pedir('POST', $B.'/productos/'.$ps[1]['id'].'/parte', ['cantidad' => 1, 'capa' => 1]));
    }
    if (isset($ps[2])) {
        anotar('incidencia', pedir('POST', $B.'/productos/'.$ps[2]['id'].'/marcar', ['estado' => 'incident', 'nota' => 'Faltante (prueba)']));
        anotar('deshacer', pedir('POST', $B.'/productos/'.$ps[2]['id'].'/marcar', ['estado' => 'pending']));
    }
    anotar('pausar', pedir('POST', $B.'/marbetes/'.$act['id'].'/pausar', ['motivo' => $motivo]));
    anotar('reanudar', pedir('POST', $B.'/marbetes/'.$act['id'].'/reanudar', []));
    foreach (array_slice($ps, 1) as $x) {
        $rr = pedir('POST', $B.'/productos/'.$x['id'].'/marcar', ['estado' => 'completed']);
    }
    anotar('marcar (último)', $rr ?? pedir('GET', $B.'/estado'));
    anotar('terminar', pedir('POST', $B.'/marbetes/'.$act['id'].'/terminar', []));
}

echo "\nResumen ({$etiqueta}) — mediana por acción\n";
$med = function ($xs) { sort($xs); $n = count($xs); return $n ? ($n % 2 ? $xs[intdiv($n, 2)] : ($xs[$n / 2 - 1] + $xs[$n / 2]) / 2) : 0; };
$out = [];
foreach ($res as $acc => $rs) {
    $out[$acc] = ['ms' => round($med(array_column($rs, 'ms')), 1), 'q' => $med(array_column($rs, 'q')), 'sql' => round($med(array_column($rs, 'sql')), 1), 'kb' => round($med(array_column($rs, 'bytes')) / 1024, 1)];
    printf("%-22s %7.1f ms  %4d consultas  %6.1f ms SQL  %7.1f KB\n", $acc, $out[$acc]['ms'], $out[$acc]['q'], $out[$acc]['sql'], $out[$acc]['kb']);
}
file_put_contents('/tmp/bench_'.$etiqueta.'.json', json_encode($out, JSON_PRETTY_PRINT));
