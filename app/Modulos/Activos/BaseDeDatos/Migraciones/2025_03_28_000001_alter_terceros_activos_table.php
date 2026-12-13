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
        Schema::table('TERCEROS', function (Blueprint $table) {
            $table->boolean('TERC_ACTIVO')->default(true)
                ->comment('Estado del tercero. true: ACTIVO, false: INACTIVO.');
            $table->foreignId('UNNE_ID')->nullable()
                ->comment('Unidad de negocio a la que está asociado el tercero.')
                ->constrained('UNIDADESNEGOCIOS', 'UNNE_ID');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('TERCEROS', function (Blueprint $table) {
            $table->dropColumn('TERC_ACTIVO');
            $table->dropColumn('UNNE_ID');
        });
    }
};
