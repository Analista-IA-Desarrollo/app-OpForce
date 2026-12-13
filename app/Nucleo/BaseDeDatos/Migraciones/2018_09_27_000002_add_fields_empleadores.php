<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class AddFieldsEmpleadores extends Migration
{
    private $nomTabla = 'EMPLEADORES';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table($this->nomTabla, function (Blueprint $table) {
            $table->string('EMPL_COLOR')->nullable()
                ->comment('color para identificar al empleador en los graficos de indicadores y/o graficos de reportes');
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
            $table->dropColumn('EMPL_COLOR');
        });
    }
}
