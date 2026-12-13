<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class AlterPeriodosNominaEnabled extends Migration
{
    private $nomTabla = 'PERIODOSNOMINAS';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table($this->nomTabla, function (Blueprint $table) {
            $table->boolean('PENO_ENABLED')->default(true)->comment('Permite habilitar el periodo para generar comprobantes');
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
            $table->dropColumn('PENO_ENABLED');
        });
    }
}
