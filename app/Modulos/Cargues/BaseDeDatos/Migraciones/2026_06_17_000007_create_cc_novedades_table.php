<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcNovedadesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_NOVEDADES';

    private $commentTabla = 'CC_NOVEDADES: Contiene la información de las novedades asociadas a los cargues';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->increments('NOVE_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla NOVEDADES.');

            $table->foreignId('CARG_ID')
                ->nullable()
                ->constrained('CC_CARGUES', 'CARG_ID')
                ->comment('Cargue asociado; puede ser NULL para novedades de standby');

            $table->string('NOVE_TIPO', 100)
                ->comment('Tipo de novedad');

            $table->string('NOVE_DESCRIPCION', 300)
                ->comment('Descripción de la novedad');

            $table->date('NOVE_FECHA')
                ->comment('Fecha de novedad');

            $table->time('NOVE_HORAINICIO')
                ->nullable()
                ->comment('Hora de inicio de la novedad o standby');

            $table->time('NOVE_HORAFIN')
                ->nullable()
                ->comment('Hora de finalización de la novedad o standby');

            $this->setTraza($table, 'NOVE');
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
