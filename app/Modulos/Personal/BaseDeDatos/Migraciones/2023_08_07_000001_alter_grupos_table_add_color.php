<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class AlterGruposTableAddColor extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('GRUPOS', function (Blueprint $table) {
            $table->string('GRUP_COLOR')->nullable()
                ->comment('color para identificar al grupo en los graficos de indicadores y reportes');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('GRUPOS', function (Blueprint $table) {
            $table->dropColumn('GRUP_COLOR');
        });
    }
}
