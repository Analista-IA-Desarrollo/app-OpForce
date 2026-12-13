<?php

use App\Nucleo\Backend\Servicios\Navegacion\MenuNavegacionServicio;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menú editable desde Sistema › Menú (tabla NAVEGACION).
 * Árbol: macro › proceso › area › opcion, más las secciones. Se llena una vez con
 * config/areas.php conservando quién ve cada opción (permisos de la tabla «menus»).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('NAVEGACION', function (Blueprint $table) {
            $table->increments('NAVE_ID');
            $table->unsignedInteger('NAVE_PADRE')->nullable()->index();
            $table->string('NAVE_TIPO', 10)->comment('macro | proceso | area | opcion | seccion');
            $table->string('NAVE_CLAVE', 60)->nullable()->comment('clave estable (procesos, áreas, secciones)');
            $table->string('NAVE_NOMBRE', 150);
            $table->string('NAVE_ICONO', 80)->nullable();
            $table->string('NAVE_COLOR', 20)->nullable();
            $table->text('NAVE_DESCRIPCION')->nullable();
            $table->string('NAVE_URL', 255)->nullable();
            $table->string('NAVE_SECCION', 40)->nullable();
            $table->unsignedBigInteger('PERM_ID')->nullable()->comment('permiso para ver la opción (vacío: todos)');
            $table->integer('NAVE_ORDEN')->default(0);
            $table->boolean('NAVE_ACTIVO')->default(true);
            $table->json('NAVE_DATOS')->nullable()->comment('resto de propiedades de config/areas.php');
            $table->string('NAVE_CREADOPOR', 50)->nullable();
            $table->timestamp('NAVE_FECHACREADO')->nullable();
            $table->string('NAVE_MODIFICADOPOR', 50)->nullable();
            $table->timestamp('NAVE_FECHAMODIFICADO')->nullable();
            $table->index(['NAVE_TIPO', 'NAVE_CLAVE']);
        });

        MenuNavegacionServicio::importar();
    }

    public function down(): void
    {
        Schema::dropIfExists('NAVEGACION');
        MenuNavegacionServicio::limpiarCache();
    }
};
