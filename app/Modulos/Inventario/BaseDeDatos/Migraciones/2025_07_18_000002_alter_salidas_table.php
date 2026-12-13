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
        Schema::table('SALIDAS', function (Blueprint $table) {
            $table->foreignId('SUBB_ID')->nullable()
                ->comment('Referencia a la subbodega.')
                ->constrained('SUBBODEGAS', 'SUBB_ID');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('SALIDAS', function (Blueprint $table) {
            $table->dropColumn('SUBB_ID');
        });
    }
};
