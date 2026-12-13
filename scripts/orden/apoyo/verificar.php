<?php
/*
 * Verifica las pantallas GET de un módulo dentro del contenedor.
 * Uso: php verificar.php <filtro-namespace-o-uri> [usuario_id] [uris extra...]
 * Recorre las rutas GET sin parámetros obligatorios cuyo controlador o URI contenga el filtro,
 * las despacha por el kernel HTTP con un usuario autenticado y muestra el código de respuesta.
 * Solo GET: no modifica datos.
 */
chdir(getenv('BASE') ?: '/var/www/html'); // BASE=/ruta/al/proyecto fuera del contenedor
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$filtro = $argv[1] ?? '';
$usuarioId = ($argv[2] ?? '') ?: null;
$extra = array_slice($argv, 3);

if (! $usuarioId) {
    $usuarioId = DB::table('model_has_roles')->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
        ->whereIn('roles.name', ['Super Admin', 'super-admin', 'Administrador', 'admin', 'Admin', 'SuperAdmin'])
        ->value('model_has_roles.model_id') ?? DB::table('users')->min('id');
}
$usuario = App\Models\User::find($usuarioId);
// Solo en memoria (no se guarda): evita la redirección a «cambiar contraseña».
if ($usuario && ! $usuario->password_changed_at) $usuario->password_changed_at = now();

// MIGRAR=ruta1,ruta2 : corre esas migraciones pendientes dentro de una transacción
// (PostgreSQL permite DDL transaccional) y al final hace rollback: la base queda igual.
$migrar = array_filter(explode(',', getenv('MIGRAR') ?: ''));
// Todo el recorrido va en una transacción con rollback: la base queda igual aunque algún GET escriba.
DB::beginTransaction();
if ($migrar) {
    $migrator = app('migrator');
    $migrator->setConnection(config('database.default'));
    foreach ($migrar as $ruta) {
        $migrator->run([base_path($ruta)], ['pretend' => false]);
    }
    echo "(migraciones de prueba aplicadas en transacción)\n";
}

$uris = [];
foreach (Route::getRoutes() as $r) {
    if (! in_array('GET', $r->methods())) continue;
    $accion = $r->getActionName();
    if ($filtro !== '' && ! str_contains($accion, $filtro) && ! str_contains($r->uri(), $filtro)) continue;
    if (preg_match('/\{[^}?]+\}/u', $r->uri())) continue;
    $uris[] = preg_replace('/\{[^}]+\?\}/u', '', $r->uri());
}
$uris = array_values(array_unique(array_merge($uris, $extra)));
sort($uris);

$fallos = 0;
foreach ($uris as $uri) {
    $req = Illuminate\Http\Request::create('/'.trim($uri, '/'), 'GET');
    $req->headers->set('Accept', 'text/html');
    app('auth')->forgetGuards();
    if ($usuario) app('auth')->guard('web')->setUser($usuario);
    DB::beginTransaction(); // savepoint por pantalla: un error SQL no contamina las siguientes
    try {
        $res = $kernel->handle($req);
        $code = $res->getStatusCode();
        $nota = $res->isRedirect() ? ' -> '.$res->headers->get('Location') : '';
        if ($code >= 500 && property_exists($res, 'exception') && $res->exception) {
            $nota = ' '.get_class($res->exception).': '.mb_substr($res->exception->getMessage(), 0, 220);
        }
    } catch (Throwable $e) {
        $code = 'EXC';
        $nota = ' '.get_class($e).': '.mb_substr($e->getMessage(), 0, 220);
    }
    while (DB::transactionLevel() > 1) DB::rollBack();
    $ok = is_int($code) && $code < 500;
    if (! $ok) $fallos++;
    echo ($ok ? 'ok    ' : 'FALLA ')."$code  /$uri$nota\n";
}
while (DB::transactionLevel() > 0) DB::rollBack();
echo "(rollback hecho)\n";
echo "usuario=$usuarioId rutas=".count($uris)." fallos=$fallos\n";
exit($fallos ? 1 : 0);
