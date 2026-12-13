<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class AlterParametrosGeneralesTableDescUnique extends Migration
{
    private $nomTabla = 'PARAMETROSGENERALES';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table($this->nomTabla, function (Blueprint $table) {
            $table->unique('PAGE_DESCRIPCION');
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
            $table->dropUnique('parametrosgenerales_page_descripcion_unique');
        });
    }
}
