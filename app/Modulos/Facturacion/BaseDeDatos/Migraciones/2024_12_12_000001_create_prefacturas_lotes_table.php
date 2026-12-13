<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreatePrefacturasLotesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'PREFACTURAS_LOTES';

    private $commentTabla = 'Lote de facturas generadas por rangos de fecha.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('PFLO_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->date('PFLO_FECHADESDE')
                ->comment('Fecha de factura');

            $table->date('PFLO_FECHAHASTA')
                ->comment('Fecha de factura');

            $this->setTraza($table, 'PFLO');
        });
        $this->setComment($this->nomTabla, $this->commentTabla);

        // Relacion de Apuntamientos
        Schema::table('APUNTAMIENTOS', function (Blueprint $table) {
            $table->foreignId('PFLO_ID')->nullable()
                ->constrained('PREFACTURAS_LOTES', 'PFLO_ID')
                ->comment('Lote de facturación al que pertenece el apuntamiento.');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Relacion de Apuntamientos
        Schema::table('APUNTAMIENTOS', function (Blueprint $table) {
            $table->dropColumn('PFLO_ID');
        });
        Schema::dropIfExists($this->nomTabla);
    }
}
