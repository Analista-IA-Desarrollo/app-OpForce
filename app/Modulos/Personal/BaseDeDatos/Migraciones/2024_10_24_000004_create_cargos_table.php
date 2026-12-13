<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateCargosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CARGOS';

    private $commentTabla = 'Cargos que desempeñan los trabajadores y/o contratistas de la compañía.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('CARG_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla CARGOS.');

            $table->string('CARG_DESCRIPCION', 100)
                ->comment('Descripción de la zona.');

            $table->boolean('CARG_MANEJAPERSONAL', 50)
                ->comment('Define si el cargo tiene personal a cargo.');

            $table->string('CARG_COLOR', 50)->nullable()
                ->comment('Color utilizado para gráficos.');

            $table->string('CARG_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones generales.');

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
