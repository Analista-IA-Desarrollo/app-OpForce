<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateVehiculosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'VEHICULOS';

    private $commentTabla = 'Contiene la informacion del Vehiculo';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('VEHI_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla VEHICULO.');

            $table->string('VEHI_TIPO', 50)
                ->comment('Tipo del vehiculo.');

            $table->string('VEHI_PLACA', 6)->unique()
                ->comment('Numero de placa.');

            $table->string('VEHI_DESCRIPCION', 100)
                ->comment('Descripción del vehiculo.');

            $table->integer('VEHI_CAPACIDAD')
                ->comment('Capacidad de personas que puede transportar el vehiculo.');

            $table->string('VEHI_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones generales.');

            $this->setTraza($table, 'VEHI');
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
