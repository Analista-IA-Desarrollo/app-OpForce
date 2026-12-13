<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreatePreoperacionalesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'PREOPERACIONALES';

    private $commentTabla = 'Contiene la informacion del los preoperacionales';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->increments('PREO_ID')
                ->comment('Llave primaria del preoperacional');

            $table->string('PREO_RUTA')
                ->comment('Número de ruta');

            $table->foreignId('VEHI_ID')
                ->constrained('VEHICULOS', 'VEHI_ID')
                ->comment('Vehículo asociado');

            $table->foreignId('TERC_ID')
                ->constrained('TERCEROS', 'TERC_ID')
                ->comment('Conductor asociado (tabla TERCEROS)');

            $table->date('PREO_FECHA')
                ->comment('Fecha del preoperacional');

            $table->time('PREO_HORAINICIORUTA')
                ->comment('Hora de inicio de la ruta');

            $table->time('PREO_HORAFINRUTA')->nullable()
                ->comment('Hora de finalización de la ruta');

            $table->decimal('PREO_KMINICIAL', 10, 2)
                ->comment('Kilometraje inicial');

            $table->decimal('PREO_KMFINAL', 10, 2)->nullable()
                ->comment('Kilometraje final');

            $table->decimal('PREO_KMRECORRIDO', 10, 2)->nullable()
                ->comment('Kilómetros recorridos (KMFINAL - KMINICIAL)');

            $table->integer('PREO_CANTIDADOCUPANTES')
                ->comment('Cantidad de ocupantes del vehículo');

            $table->decimal('PREO_PORCENTAJEOCUPACION', 5, 2)->nullable()
                ->comment('Porcentaje de ocupación (calculado automáticamente)');

            $table->string('PREO_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones generales');

            $this->setTraza($table, 'PREO');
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
