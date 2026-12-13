<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class AlterTercerosAddCargoTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('TERCEROS', function (Blueprint $table) {
            $table->foreignId('CARG_ID')->nullable()
                ->constrained('CARGOS', 'CARG_ID');

            $table->foreignId('JEFE_ID')->nullable()
                ->comment('Relación recursiva a un mismo tercero para indicar si tiene un jefe.')
                ->constrained('TERCEROS', 'TERC_ID');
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
            $table->dropColumn('CARG_ID');
            $table->dropColumn('JEFE_ID');
        });
    }
}
