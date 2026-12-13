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
            $table->string('APUN_FOTOANTES', 50)->nullable()
                ->comment('Para cargar fichero de antes de la intervención.');
            $table->string('APUN_FOTODESPUES', 50)->nullable()
                ->comment('Para cargar fichero después de la intervención.');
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
            $table->dropColumn('APUN_FOTOANTES');
            $table->dropColumn('APUN_FOTODESPUES');
        });
    }
};
