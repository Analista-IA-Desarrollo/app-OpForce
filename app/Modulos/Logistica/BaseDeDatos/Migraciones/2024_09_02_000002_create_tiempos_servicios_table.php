<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateTiemposServiciosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TIEMPOSSERVICIOS';

    private $commentTabla = 'Contiene los registros de tiempos de servicios en la operación logística.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('TISE_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->unsignedInteger('EMPL_ID')
                ->comment('Relación con tabla EMPLEADORES.');

            $table->unsignedInteger('TERC_ID')
                ->comment('Relación con tabla TERCEROS.');

            $table->string('TISE_TURNO', 50)
                ->comment('código del turno');

            $table->date('TISE_FECHAMEDICION')
                ->comment('fecha de medición');

            $table->time('TISE_INICIOTURNO')
                ->comment('hora de inicio del turno de trabajo');

            $table->time('TISE_INICIOJORNADA')
                ->comment('hora de inicio del turno de trabajo');

            $table->string('TISE_ANDEN', 50)
                ->comment('descripción del andén donde se encuentra el vehículo');

            $table->string('TISE_VEHICULO', 50)
                ->comment('identificador del vehículo');

            $table->string('TISE_PROCESO', 50)
                ->comment('proceso que se va a medir (CARGUE, DESCARGUE)');

            $table->string('TISE_ORIGEN', 50)
                ->comment('lugar desde donde sale el vehículo');

            $table->string('TISE_DESTINO', 50)
                ->comment('lugar hacía donde va el vehículo');

            $table->time('TISE_FINJORNADA')->nullable()
                ->comment('hora de finalización del turno de trabajo');

            $table->double('TISE_METRICA', 4, 3)->nullable()
                ->comment('resultado entre hora finalización e inicio de jornada en factor de minutos');

            $table->double('TISE_PROGRESO', 8, 2)->nullable()
                ->comment('porcentaje de progreso respecto a la meta fijada');

            $table->string('TISE_CALIFICACION')->nullable()
                ->comment('calificación respecto a la meta fijada');

            $this->setTraza($table, 'TISE');

            // Relaciones
            $table->foreign('EMPL_ID')
                ->references('EMPL_ID')
                ->on('EMPLEADORES');

            $table->foreign('TERC_ID')
                ->references('TERC_ID')
                ->on('TERCEROS');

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
