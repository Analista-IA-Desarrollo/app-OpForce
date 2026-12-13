<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Gestión Financiera · Tesorería · Constructor de reportes (tabla FIN_REPORTES).
| Cada fila es un reporte que arma Tesorería (tabla dinámica + gráficas + filtros) sobre los movimientos
| cargados (FIN_MOVIMIENTOS). Usa los permisos fin-reportes (crear/editar) y fin-ver (ver los compartidos),
| que crea la migración de financiera-tesoreria; aquí se vuelven a asegurar por si el orden cambia.
*/
return new class extends Migration
{
    use MigrationTrait;

    private string $tabla = 'FIN_REPORTES';

    public function up(): void
    {
        Schema::create($this->tabla, function (Blueprint $table) {
            $table->increments('FIRE_ID')->comment('Llave primaria.');
            $table->string('FIRE_NOMBRE', 120)->comment('Nombre del reporte.');
            $table->string('FIRE_DESCRIPCION', 500)->nullable()->comment('Para qué sirve el reporte.');
            $table->unsignedInteger('FIFU_ID')->nullable()->comment('Fuente de datos (FIN_FUENTES) sobre la que se arma.');
            $table->text('FIRE_CONFIG')->comment('JSON: carga, filtros, filas, columnas, valores, cálculos, orden, top N, formato, colores y gráficas.');
            $table->string('FIRE_VISIBILIDAD', 12)->default('privado')->comment('Quién lo ve: privado, tesoreria, todos o roles.');
            $table->text('FIRE_ROLES')->nullable()->comment('JSON: roles que lo ven cuando la visibilidad es «roles».');
            $table->boolean('FIRE_FIJADO')->default(false)->comment('Si se muestra en el inicio de Tesorería.');
            $table->string('FIRE_PLANTILLA', 40)->nullable()->comment('Clave de la plantilla de la que salió (si salió de una).');
            $table->unsignedInteger('USER_ID')->nullable()->comment('Dueño del reporte.');
            $this->setTraza($table, 'FIRE');
            $table->index(['USER_ID', 'FIRE_VISIBILIDAD']);
            $table->foreign('USER_ID')->references('id')->on('users')->nullOnDelete();
            if (Schema::hasTable('FIN_FUENTES')) {
                $table->foreign('FIFU_ID')->references('FIFU_ID')->on('FIN_FUENTES')->nullOnDelete();
            }
        });
        $this->setComment($this->tabla, 'Reportes del constructor de Tesorería: tabla dinámica, gráficas y a quién se comparten');
        $todos = ['fin-ver', 'fin-reportes'];
        $this->crearPermisos([
            'fin-ver' => 'Tesorería: ver el tablero ejecutivo y los reportes compartidos',
            'fin-reportes' => 'Tesorería: crear, editar y compartir reportes propios',
        ], ['owner' => $todos, 'admin' => $todos]);
    }

    public function down(): void
    {
        Schema::dropIfExists($this->tabla);
    }
};
