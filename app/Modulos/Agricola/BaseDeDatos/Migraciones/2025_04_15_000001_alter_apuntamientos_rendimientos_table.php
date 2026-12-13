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
        Schema::table('APUNTAMIENTOS', function (Blueprint $table) {
            $table->double('APUN_UNIDADRENDIMIENTOHIST', 4, 3)->nullable()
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
        Schema::table('APUNTAMIENTOS', function (Blueprint $table) {
            $table->dropColumn('APUN_UNIDADRENDIMIENTOHIST');
        });
    }
};
