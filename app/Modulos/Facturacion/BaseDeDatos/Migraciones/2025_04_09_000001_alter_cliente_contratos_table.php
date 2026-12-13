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
        Schema::table('CLIENTESCONTRATOS', function (Blueprint $table) {
            $table->string('CLCO_EMAILNOTIFICACION', 100)->nullable()
                ->comment('Correo del interventor.');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('CLIENTESCONTRATOS', function (Blueprint $table) {
            $table->dropColumn('CLCO_EMAILNOTIFICACION');
        });
    }
};
