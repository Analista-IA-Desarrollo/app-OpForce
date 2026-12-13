<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TIEMPOSSERVICIOS';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table($this->nomTabla, function (Blueprint $table) {
            $table->string('TISE_TIPO_PROCESO', 10)->nullable()
                ->comment('Tipo de proceso (Selector)');
            $table->string('TISE_TIPO_TRANSPORTE', 10)->nullable()
                ->comment('Tipo de transporte utilizado (Selector)');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table($this->nomTabla, function (Blueprint $table) {
            $table->dropColumn('TISE_TIPO_PROCESO');
            $table->dropColumn('TISE_TIPO_TRANSPORTE');
        });
    }
};
