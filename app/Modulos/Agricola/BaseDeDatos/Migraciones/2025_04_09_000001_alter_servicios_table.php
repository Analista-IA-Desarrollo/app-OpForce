<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    use MigrationTrait;

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('SERVICIOS', function (Blueprint $table) {
            $table->double('SERV_UNIDADRENDIMIENTO', 4, 3)->nullable()
                ->comment('Unidad de rendimiento estándar.');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('SERVICIOS', function (Blueprint $table) {
            $table->dropColumn('SERV_UNIDADRENDIMIENTO');
        });
    }
};
