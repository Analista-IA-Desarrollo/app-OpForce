<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateOrdenesRecursosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'ORDENESRECURSOS';

    private $commentTabla = 'Ordenes Recursos contiene los recursos necesarios para las diferentes ordenes de servicios.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('ORRE_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->foreignId('ORSE_ID')
                ->constrained('ORDENESSERVICIOS', 'ORSE_ID')
                ->comment('Orden de servicio a la que está asociada el recurso.');

            $table->foreignId('TARI_ID')
                ->constrained('TARIFAS', 'TARI_ID')
                ->comment('Tarifa al que está asociado el registro.');

            $table->unique(['ORSE_ID', 'TARI_ID']);

            $table->foreignId('UNME_ID')->nullable()
                ->constrained('UNIDADES_MEDIDA', 'UNME_ID')
                ->comment('Unidad de medida histórica a la que está asociada la orden (al momento de crearla la asigna).');

            $table->double('ORRE_CANTIDAD', 10, 3)
                ->comment('Cantidad tope asociada del recurso en esta orden de servicio.');

            $this->setTraza($table, 'ORRE');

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
