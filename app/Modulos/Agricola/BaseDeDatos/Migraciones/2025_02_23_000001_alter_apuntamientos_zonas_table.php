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
        // 1. Agregar la columna como nullable
        Schema::table('APUNTAMIENTOS', function (Blueprint $table) {
            $table->foreignId('ZONA_ID')
                ->nullable()
                ->comment('FK Zona seleccionada por el usuario. Dependiente de la ZONA a la que se encuentra asociada la Orden de Servicio.')
                ->constrained('ZONAS', 'ZONA_ID');
        });

        // 2. Actualizar los registros existentes
        DB::statement('
            UPDATE "APUNTAMIENTOS" a
            SET "ZONA_ID" = os."ZONA_ID"
            FROM "ORDENESRECURSOS" o
            INNER JOIN "ORDENESSERVICIOS" os ON os."ORSE_ID" = o."ORSE_ID"
            WHERE o."ORRE_ID" = a."ORRE_ID"
        ');

        // 3. Hacer la columna obligatoria (nullable(false))
        Schema::table('APUNTAMIENTOS', function (Blueprint $table) {
            $table->unsignedBigInteger('ZONA_ID')
                ->nullable(false)
                ->change();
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
            $table->dropColumn('ZONA_ID');
        });
    }
};
