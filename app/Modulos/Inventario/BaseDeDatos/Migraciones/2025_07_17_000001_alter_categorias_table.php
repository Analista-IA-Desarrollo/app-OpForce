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
        Schema::table('PRODUCTOS_CATEGORIAS', function (Blueprint $table) {
            $table->boolean('PRCA_PERMITESALIDAS')->default(false)
                ->comment('Indica si permite realizar salidas en esta categoría.');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('PRODUCTOS_CATEGORIAS', function (Blueprint $table) {
            $table->dropColumn('PRCA_PERMITESALIDAS');
        });
    }
};
