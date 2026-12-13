<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreatePrefacturasTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'PREFACTURAS';

    private $commentTabla = 'Prefacturas generadas por cliente en un rango de fecha.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('PRFA_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->foreignId('PFLO_ID')
                ->constrained('PREFACTURAS_LOTES', 'PFLO_ID')
                ->comment('Lote de facturación.');

            $table->foreignId('CLIE_ID')
                ->constrained('CLIENTES', 'CLIE_ID')
                ->comment('Cliente a facturar.');

            $table->double('PRFA_COUNTAPUNTAMIENTOS', 10, 2)
                ->comment('Cantidad de APUNTAMIENTOS que fueron asociados al lote para cada prefactura.');

            $table->double('PRFA_SUMVALORVENTA', 10, 2)
                ->comment('Sumatoria del campo APUN_VALORVENTA en APUNTAMIENTOS que se encuentran en el rango de fecha y Cliente seleccionado.');

            $table->datetime('PRFA_FECHAPREFACTURADO')->nullable()
                ->comment('Fecha de prefactura. En esta fase se genera PRFA_CODIGO.');

            $table->string('PRFA_CODIGO', 50)->nullable()
                ->comment('Código asignado a la prefactura');

            $table->datetime('PRFA_FECHAACEPTACION')->nullable()
                ->comment('Fecha de aceptación por parte del cliente.');

            $table->string('PRFA_CODIGO_DIAN', 50)->nullable()
                ->comment('Código o número de de factura generado por la DIAN.');

            $table->string('PRFA_OBSERVACIONES', 300)->nullable();

            $this->setTraza($table, 'PRFA');
        });
        $this->setComment($this->nomTabla, $this->commentTabla);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists($this->nomTabla);
    }
}
