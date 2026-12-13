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
        Schema::table('PREFACTURAS', function (Blueprint $table) {
            $table->foreignId('CLCO_ID')
                ->nullable()
                ->comment('Prefactura por contrato.')
                ->constrained('CLIENTESCONTRATOS', 'CLCO_ID');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('PREFACTURAS', function (Blueprint $table) {
            $table->dropColumn('CLCO_ID');
        });
    }
};
