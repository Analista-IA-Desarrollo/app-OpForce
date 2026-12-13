<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateTanqueosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TANQUEOS';

    private $commentTabla = 'Contiene la informacion del los tanqueos';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('TANQ_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla TANQUEOS.');

            $table->foreignId('VEHI_ID')
                ->constrained('VEHICULOS', 'VEHI_ID')
                ->comment('Orden de servicio a la que está asociada la planeación.');

            $table->datetime('TANQ_FECHAHORA')
                ->comment('Fecha y hora  del tanqueo.');

            $table->decimal('TANQ_KMACTUAL', 10, 2)
                ->comment('Kilómetraje al momento del tanqueo.');

            $table->decimal('TANQ_KMANTERIOR', 10, 2)->nullable()
                ->comment('Kilómetraje al momento del tanqueo.');

            $table->decimal('TANQ_VALOR', 10, 2)->nullable()
                ->comment('Valor del tanqueo.');

            $table->decimal('TANQ_GALONES', 10, 2)->nullable()
                ->comment('Galones abastecidos.');

            $table->decimal('TANQ_GALONESPROMEDIO', 10, 2)->nullable()
                ->comment('Galones abastecidos.');

            $table->string('TANQ_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones generales.');

            $this->setTraza($table, 'TANQ');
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
