<?php

/*
 * Manuales · abre una sesión de OpForce para el usuario indicado SIN contraseña, solo para tomar las capturas
 * de los manuales en el equipo local. Se ejecuta dentro del contenedor:
 *   docker cp scripts/manuales/sesion.php app-web-1:/tmp/ && docker exec app-web-1 php /tmp/sesion.php 304
 * Imprime JSON {nombre, valor} de la cookie de sesión (cifrada como la espera Laravel).
 */

use App\Models\User;
use Illuminate\Cookie\CookieValuePrefix;

// Se copia al contenedor (docker cp) y corre contra la app de /var/www/html
$raiz = is_dir(__DIR__.'/../../vendor') ? __DIR__.'/../..' : '/var/www/html';
require $raiz.'/vendor/autoload.php';
$app = require $raiz.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$quien = $argv[1] ?? '304'; // id o nombre de usuario (p. ej. manual.empleado)
$u = ctype_digit($quien) ? User::findOrFail((int) $quien) : User::where('username', $quien)->firstOrFail();
$guard = auth()->guard('web');
$sesion = app('session')->driver();
$sesion->start();
$sesion->put($guard->getName(), $u->getAuthIdentifier());
$sesion->put('password_hash_web', $u->getAuthPassword());
$sesion->put('_token', Illuminate\Support\Str::random(40));
$sesion->save();

$nombre = config('session.cookie');
$valor = encrypt(CookieValuePrefix::create($nombre, app('encrypter')->getKey()).$sesion->getId(), false);
echo json_encode(['nombre' => $nombre, 'valor' => $valor]);
