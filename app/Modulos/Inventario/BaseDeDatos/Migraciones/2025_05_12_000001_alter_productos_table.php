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
        Schema::table('PRODUCTOS', function (Blueprint $table) {
            $table->string('PROD_CODIGOSAP', 50)->nullable()
                ->comment('Código de SAP del item.');

            $table->string('PROD_DESCRIPCION', 300)->change();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('PRODUCTOS', function (Blueprint $table) {
            $table->dropColumn('PROD_CODIGOSAP');
        });
    }
};
