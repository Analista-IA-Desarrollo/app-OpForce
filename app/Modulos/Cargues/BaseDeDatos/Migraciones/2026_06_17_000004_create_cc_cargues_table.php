<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcCarguesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_CARGUES';

    private $commentTabla = 'CC_CARGUES:Contiene la información de los cargues';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('CARG_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla cargues.');

            $table->foreignId('VEHI_ID')
                ->constrained('CC_VEHICULOS', 'VEHI_ID')
                ->comment('Vehículo asociado.');

            $table->foreignId('TERC_ID')
                ->constrained('TERCEROS', 'TERC_ID')
                ->comment('Responsable principal del cargue');

            $table->foreignId('MUEL_ID')
                ->constrained('CC_MUELLES', 'MUEL_ID')
                ->comment('Muelle asociado.');

            $table->integer('CARG_BULTOS_PACTADOS')
                ->nullable()
                ->comment('Cantidad de bultos programados para el cargue');

            $table->integer('CARG_BULTOS_REALES')
                ->nullable()
                ->comment('Cantidad de bultos cargados');

            $table->integer('CARG_BULTOS_FALTANTES')
                ->default(0)
                ->comment('Cantidad de bultos faltantes');

            $table->integer('CARG_BULTOS_SOBRANTES')
                ->default(0)
                ->comment('Cantidad de bultos sobrantes');

            $table->date('CARG_FECHA')
                ->comment('Fecha del cargue');

            $table->dateTime('CARG_HORAINICIOCARGUE')
                ->comment('Fecha y hora de inicio del cargue');

            $table->dateTime('CARG_HORAFINCARGUE')
                ->nullable()
                ->comment('Fecha y hora de finalización del cargue');

            $table->string('CARG_ESTADO', 50)
                ->default('ACTIVO')
                ->comment('Estado del cargue.');

            $table->string('CARG_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones del cargue');

            $this->setTraza($table, 'CARG');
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
