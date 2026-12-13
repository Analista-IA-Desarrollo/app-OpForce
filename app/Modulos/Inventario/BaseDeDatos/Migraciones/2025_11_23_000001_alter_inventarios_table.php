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
        Schema::table('INVENTARIOS', function (Blueprint $table) {
            $table->timestamp('INVE_BATCHDATETIME')->nullable()
                ->comment('Para cargas masivas desde Excel. Dia y hora de la carga.');
            $table->integer('INVE_BATCHROW')->nullable()
                ->comment('Para cargas masivas desde Excel. Número de fila del registro.');
            $table->integer('INVE_BATCHTOTALROWS')->nullable()
                ->comment('Para cargas masivas desde Excel. Total de filas del archivo.');
            $table->timestamp('INVE_FECHANOTIFICACION')->nullable()
                ->comment('Para cargas masivas desde Excel. Dia y hora de la carga.');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('INVENTARIOS', function (Blueprint $table) {
            $table->dropColumn('INVE_BATCHDATETIME');
            $table->dropColumn('INVE_BATCHROW');
            $table->dropColumn('INVE_BATCHTOTALROWS');
            $table->dropColumn('INVE_FECHANOTIFICACION');
        });
    }
};
