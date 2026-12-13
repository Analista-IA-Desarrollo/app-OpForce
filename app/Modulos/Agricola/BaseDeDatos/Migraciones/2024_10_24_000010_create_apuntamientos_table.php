<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateApuntamientosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'APUNTAMIENTOS';

    private $commentTabla = 'Apuntamientos que se toman en función del servicio y tarifas acordadas a un cliente';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('APUN_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->foreignId('ORRE_ID')
                ->comment('Recurso en Orden de Servicio al que está asociada la prestación del servicio.')
                ->constrained('ORDENESRECURSOS', 'ORRE_ID');

            $table->boolean('APUN_ESPROVEEDOR')->default(0)
                ->comment('Define si el apuntamiento es realizado por un proveedor.');

            $table->foreignId('TERC_ID')->nullable()
                ->comment('Tercero al que está asociado la prestación del servicio. Solo si ORRE_ESPROVEEDOR=false.')
                ->constrained('TERCEROS', 'TERC_ID');

            $table->foreignId('PROV_ID')->nullable()
                ->comment('Proveedor al que está asociada la prestación del servicio. Solo si ORRE_ESPROVEEDOR=true.')
                ->constrained('PROVEEDORES', 'PROV_ID');

            $table->date('APUN_FECHA')
                ->comment('Fecha de prestación del servicio');

            $table->datetime('APUN_FECHADESDE')
                ->comment('Fecha desde la prestación del servicio');

            $table->datetime('APUN_FECHAHASTA')
                ->comment('Fecha hasta la prestación del servicio');

            $table->double('APUN_CANTIDAD', 4, 3)
                ->comment('Cantidad de servicios.');

            $table->double('APUN_VALORUNIEMPLEADO', 10, 2)
                ->comment('Valor unitario para efectos de histórico al momento del apuntamiento (empleado).');

            $table->double('APUN_VALORUNICOSTO', 10, 2)
                ->comment('Valor unitario para efectos de histórico al momento del apuntamiento (costo).');

            $table->double('APUN_VALORUNIVENTA', 10, 2)
                ->comment('Valor unitario para efectos de histórico al momento del apuntamiento (ventas).');

            $table->double('APUN_VALOREMPLEADO', 10, 2)
                ->comment('Valor a pagar al empleado en la tarifa para este cliente (cuanto le paga al empleado).');

            $table->double('APUN_VALORCOSTO', 10, 2)->nullable()
                ->comment('Valor del costo de la tarifa para este cliente (cuanto le cuesta a la empresa).');

            $table->double('APUN_VALORVENTA', 10, 2)->nullable()
                ->comment('Valor del precio de venta de la tarifa para este cliente (cuanto lo vende al cliente).');

            $table->double('APUN_METRICAANTERIOR', 10, 2)->default(0)->nullable()
                ->comment('Valor del horometro u odometro anterior al momento del apuntamiento.');

            $table->double('APUN_METRICAACTUAL', 10, 2)->nullable()
                ->comment('Valor del horometro u odometro al momento del apuntamiento.');

            $table->string('APUN_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones generales.');

            $this->setTraza($table, 'APUN');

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
