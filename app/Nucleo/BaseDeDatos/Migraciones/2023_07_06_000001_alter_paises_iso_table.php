<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class AlterPaisesIsoTable extends Migration
{
    private $nomTabla = 'PAISES';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table($this->nomTabla, function (Blueprint $table) {
            $table->string('PAIS_ISO2', 2)->nullable()->comment('Código ISO2');
            $table->string('PAIS_ISO3', 3)->nullable()->comment('Código ISO3');
            $table->boolean('PAIS_ENABLED', 3)->default(true)->comment('Permite habilitar el uso del pais y sus ciudades en los selectores.');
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
            $table->dropColumn('PAIS_ISO2');
            $table->dropColumn('PAIS_ISO3');
            $table->dropColumn('PAIS_ENABLED');
        });
    }
}
