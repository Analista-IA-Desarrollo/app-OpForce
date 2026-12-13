<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('roles', function (Blueprint $table) {

            // Planta SANIMAX a la que queda restringido este rol. Si
            // queda en NULL, el rol NO tiene ninguna restriccion por
            // planta (ve todo, como hasta ahora). Se usa para que,
            // por ejemplo, un usuario con el rol "Sibate" solo vea
            // la informacion de Control Cargues de la planta Sibate,
            // y uno con el rol "Amaga" solo la de Amaga.
            $table->unsignedInteger('PLNT_ID')->nullable()->after('description');

            $table->foreign('PLNT_ID')
                ->references('PLNT_ID')
                ->on('CC_PLANTAS')
                ->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropForeign(['PLNT_ID']);
            $table->dropColumn('PLNT_ID');
        });
    }
};
