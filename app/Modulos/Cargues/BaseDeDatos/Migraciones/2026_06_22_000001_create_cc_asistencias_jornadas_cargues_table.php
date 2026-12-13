<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcAsistenciasJornadasCarguesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_ASISTENCIAS_JORNADAS_CARGUES';

    private $commentTabla = 'CC_ASISTENCIAS_JORNADAS_CARGUES:Contiene la información de las asistencias de la jornada del cargue';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('CASI_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla asistencia de jornada de cargue.');

            $table->foreignId('TERC_ID')
                ->constrained('TERCEROS', 'TERC_ID')
                ->comment('Auxiliar asociado (tabla TERCEROS)');

            $table->foreignId('CARG_ID')
                ->nullable()
                ->constrained('CC_CARGUES', 'CARG_ID')
                ->comment('Cargue asociado, opcional para asistencias independientes');

            $table->foreignId('PLNT_ID')
                ->nullable()
                ->constrained('CC_PLANTAS', 'PLNT_ID')
                ->comment('Planta donde se registra la asistencia');

            $table->date('CASI_FECHA')
                ->comment('Fecha de la asistencia');

            $table->time('CASI_HORAENTRADA')
                ->nullable()
                ->comment('Hora de entrada');

            $table->time('CASI_HORASALIDA')
                ->nullable()
                ->comment('Hora de salida');

            $table->decimal('CASI_HORASTRABAJADAS', 5, 2)
                ->nullable()
                ->comment('Cantidad de horas trabajadas');

            $table->decimal('CASI_HORASEXTRAS', 5, 2)
                ->nullable()
                ->comment('Cantidad de horas extras');

            $table->string('CASI_ESTADO', 20)
                ->default('ACTIVO')
                ->comment('Estado de la asistencia');

            $table->string('CASI_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones de la asistencia');

            $this->setTraza($table, 'CASI');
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
