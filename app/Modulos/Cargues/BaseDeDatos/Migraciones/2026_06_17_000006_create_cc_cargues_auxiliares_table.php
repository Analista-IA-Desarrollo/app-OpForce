<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcCarguesAuxiliaresTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_CARGUES_AUXILIARES';

    private $commentTabla = 'CC_CARGUES_AUXILIARES:Contiene la información de los cargues de los auxiliares';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('CAUX_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla cargues auxiliares.');

            $table->foreignId('CARG_ID')
                ->constrained('CC_CARGUES', 'CARG_ID')
                ->comment('Cargue asociado.');

            $table->foreignId('TERC_ID')
                ->constrained('TERCEROS', 'TERC_ID')
                ->comment('Auxiliar asociado (tabla TERCEROS)');

            $table->string('CAUX_ESTADO', 20)
                ->default('ACTIVO')
                ->comment('Estado del auxiliar en el cargue.');

            $table->string('CAUX_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones del auxiliar en el cargue.');

            $this->setTraza($table, 'CAUX');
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
