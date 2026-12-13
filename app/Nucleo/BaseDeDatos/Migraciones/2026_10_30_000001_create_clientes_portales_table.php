<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Sistema · Seguridad y configuración: portales de clientes (tabla CLIENTES_PORTALES, permiso clientes-portales).
| Cada portal corresponde a un cliente (CLIE_ID) y define qué ve: áreas de la operación, módulos
| (prefacturas, facturas, contratos, tarifas…) y qué roles entran. Se administra en app/portales-clientes.
*/
return new class extends Migration
{
    use MigrationTrait;

    private string $tabla = 'CLIENTES_PORTALES';

    public function up(): void
    {
        Schema::create($this->tabla, function (Blueprint $table) {
            $table->increments('CLPO_ID')->comment('Llave primaria.');
            $table->string('CLPO_CLAVE', 40)->unique()->comment('Clave del portal en la URL: clientes/<clave>.');
            $table->string('CLPO_NOMBRE', 100)->comment('Nombre que se muestra del portal.');
            $table->string('CLPO_SIGLA', 4)->comment('Sigla del logo del portal (2 a 4 letras).');
            $table->string('CLPO_COLOR', 9)->default('#be222a')->comment('Color del portal (hexadecimal).');
            $table->string('CLPO_ICONO', 60)->default('fas fa-handshake')->comment('Ícono Font Awesome del portal.');
            $table->string('CLPO_DESCRIPCION', 300)->nullable()->comment('Qué se le presta al cliente.');
            $table->unsignedInteger('CLIE_ID')->nullable()->comment('Cliente al que corresponde el portal: sus datos son los únicos que muestra.');
            $table->text('CLPO_AREAS')->nullable()->comment('JSON: áreas de la operación que muestra el portal.');
            $table->text('CLPO_MODULOS')->nullable()->comment('JSON: módulos activos (config/portal_modulos.php).');
            $table->text('CLPO_ROLES')->nullable()->comment('JSON: roles que entran al portal (además de admin y owner).');
            $table->boolean('CLPO_ACTIVO')->default(true)->comment('Si el portal se muestra.');
            $this->setTraza($table, 'CLPO');
            $table->foreign('CLIE_ID')->references('CLIE_ID')->on('CLIENTES')->nullOnDelete();
        });
        $this->setComment($this->tabla, 'Portales de clientes: cliente, áreas, módulos y roles de cada portal');
        $this->crearPermisos(['clientes-portales' => 'Sistema · Portales de clientes: crear y configurar'], ['owner' => ['clientes-portales'], 'admin' => ['clientes-portales']]);

        // Portales que ya existían en config/clientes.php, con lo que se haya configurado antes.
        $ahora = now();
        foreach (config('clientes', []) as $clave => $cfg) {
            $area = config("areas.areas.$clave", []);
            $previo = json_decode((string) DB::table('PARAMETROSGENERALES')->where('PAGE_DESCRIPCION', 'PORTAL_MODULOS_'.strtoupper($clave))->value('PAGE_VALOR'), true) ?: [];
            DB::table($this->tabla)->insert([
                'CLPO_CLAVE' => $clave,
                'CLPO_NOMBRE' => $cfg['nombre'] ?? strtoupper($clave),
                'CLPO_SIGLA' => $cfg['sigla'] ?? strtoupper(substr($clave, 0, 2)),
                'CLPO_COLOR' => $area['color'] ?? '#be222a',
                'CLPO_ICONO' => $area['icon'] ?? 'fas fa-handshake',
                'CLPO_DESCRIPCION' => $area['description'] ?? null,
                'CLIE_ID' => $previo['clientes'][0] ?? null,
                'CLPO_AREAS' => json_encode($cfg['areas'] ?? []),
                'CLPO_MODULOS' => json_encode($previo['modulos'] ?? []),
                'CLPO_ROLES' => json_encode($cfg['roles'] ?? []),
                'CLPO_ACTIVO' => true,
                'CLPO_CREADOPOR' => 'SYSTEM',
                'CLPO_FECHACREADO' => $ahora,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists($this->tabla);
    }
};
