<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateTarifasTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TARIFAS';

    private $commentTabla = 'Tarifas definidas por cada cargo y tipo de tarifa (puede ser por hora, destajo, etc.)';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('TARI_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla TARIFAS.');

            $table->foreignId('CARG_ID')->nullable()
                ->comment('Cargo al que está asociada la tarifa.')
                ->constrained('CARGOS', 'CARG_ID');

            $table->foreignId('RECU_ID')
                ->comment('Recurso al que está asociada la tarifa.')
                ->constrained('RECURSOS', 'RECU_ID');

            $table->foreignId('UNME_ID')
                ->comment('Unidad de medida a la que está asociada la tarifa.')
                ->constrained('UNIDADES_MEDIDA', 'UNME_ID');

            $table->foreignId('CLIE_ID')
                ->comment('Cliente al que está asociada la tarifa.')
                ->constrained('CLIENTES', 'CLIE_ID');

            $table->foreignId('ZONA_ID')
                ->nullable()
                ->comment('Zona a la que está asociada la tarifa.')
                ->constrained('ZONAS', 'ZONA_ID');

            $table->foreignId('SERV_ID')
                ->comment('Servicio al que está asociado la tarifa.')
                ->constrained('SERVICIOS', 'SERV_ID');

            $table->double('TARI_UNIDAD', 4, 3)
                ->comment('Unidad asociada a la tarifa.');

            $table->double('TARI_VALOREMPLEADO', 10, 2)
                ->comment('Valor del pago al empleado de la tarifa para este cliente (cuanto le paga al empleado la empresa).');

            $table->double('TARI_VALORCOSTO', 10, 2)
                ->comment('Valor del costo de la tarifa para este cliente (cuanto le cuesta a la empresa).');

            $table->double('TARI_VALORVENTA', 10, 2)
                ->comment('Valor del precio de venta de la tarifa para este cliente (cuanto lo vende al cliente).');

            $table->double('TARI_VALORPROVEEDOR', 10, 2)->nullable()
                ->comment('Valor del precio de pago de la tarifa para el proveedor (cuanto le paga al proveedor).');

            $table->string('TARI_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones generales.');

            $this->setTraza($table, 'TARI');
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
