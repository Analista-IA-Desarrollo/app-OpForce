<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class AddFieldsGrupos extends Migration
{
    private $nomTabla = 'GRUPOS';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table($this->nomTabla, function (Blueprint $table) {
            $table->string('GRUP_ESTADO', 10)->nullable()
                ->comment('estado que identifica si el grupo se encuentra activo o inactivo');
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
            $table->dropColumn('GRUP_ESTADO');
        });
    }
}
