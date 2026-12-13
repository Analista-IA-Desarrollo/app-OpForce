<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateUnidadesMedidaTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'UNIDADES_MEDIDA';

    private $commentTabla = 'Tipologías de medida existentes respecto a los servicios de la compañía.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('UNME_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla UNIDADES_MEDIDA.');

            $table->string('UNME_DESCRIPCION', 100)
                ->comment('Descripción de la unidad de medida.');

            $table->string('UNME_SIGLA', 10)
                ->comment('Abreviatura o sigla de la unidad de medida.');

            $table->string('UNME_TIPO', 50)
                ->comment('Tipo de medida (ÁREA, VOLUMEN, etc). Se controla por parámetro general.');

            $table->string('UNME_COLOR', 50)
                ->nullable()
                ->comment('Color utilizado para gráficos.');

            $table->string('UNME_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones generales.');

            $this->setTraza($table, 'UNME');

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
