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
        Schema::table('BODEGAS', function (Blueprint $table) {
            $table->boolean('BODE_PERMITESALIDAS')->default(true)
                ->comment('Indica si permite realizar salidas.');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('BODEGAS', function (Blueprint $table) {
            $table->dropColumn('BODE_PERMITESALIDAS');
        });
    }
};
