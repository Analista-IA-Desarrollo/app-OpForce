<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcPausasCarguesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_PAUSAS_CARGUES';

    private $commentTabla = 'CC_PAUSAS_CARGUES:Contiene la información de las pausas del cargue';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('CPAU_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla pausas de cargue.');

            $table->foreignId('CARG_ID')
                ->constrained('CC_CARGUES', 'CARG_ID')
                ->comment('Cargue asociado.');

            $table->dateTime('CPAU_FECHAHORAINICIO')
                ->comment('Fecha y hora de inicio de la pausa');

            $table->dateTime('CPAU_FECHAHORAFIN')
                ->nullable()
                ->comment('Fecha y hora de finalización de la pausa');

            $table->integer('CPAU_MINUTOS')
                ->nullable()
                ->comment('Cantidad de minutos que duró la pausa');

            $table->string('CPAU_CAUSA', 100)
                ->comment('Causa de la pausa');

            $table->string('CPAU_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones del cargue');

            $table->string('CPAU_ERRORCARGUE', 300)
                ->nullable()
                ->comment('Detalle del error de cargue asociado a la pausa');

            $this->setTraza($table, 'CPAU');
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
