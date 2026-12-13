<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateOrdenesAnotacionesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'ORDENESANOTACIONES';

    private $commentTabla = 'Ordenes Anotaciones contiene las anotaciones, observaciones para las diferentes ordenes de servicios.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('ORAN_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->foreignId('ORSE_ID')
                ->constrained('ORDENESSERVICIOS', 'ORSE_ID')
                ->comment('Orden de servicio a la que está asociada la anotación.');

            $table->string('ORAN_TIPO', 100)
                ->comment('Tipo de anotación');

            $table->date('ORAN_FECHA')
                ->comment('Fecha de la anotación');

            $table->string('ORAN_DESCRIPCION', 300)
                ->comment('Descripción de la anotación');

            $table->string('ORAN_ARCHIVO', 100)->nullable()
                ->comment('Nombre del archivo cargado');

            $table->string('ORAN_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones generales');

            $this->setTraza($table, 'ORAN');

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
