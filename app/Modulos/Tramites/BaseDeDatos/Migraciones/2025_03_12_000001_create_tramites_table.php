<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TRAMITES';

    private $commentTabla = 'Definición de trámites internos de la empresa.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('TRAM_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla trámites.');

            $table->string('TRAM_NOMBRE', 100)
                ->comment('Nombre del tramite');

            $table->string('TRAM_DESCRIPCION', 300)
                ->comment('Descripción del trámite');

            $table->string('TRAM_AREA', 100)
                ->comment('Nombre del área asociada');

            $table->string('TRAM_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones del proceso');

            $this->setTraza($table, 'TRAM');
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
};
