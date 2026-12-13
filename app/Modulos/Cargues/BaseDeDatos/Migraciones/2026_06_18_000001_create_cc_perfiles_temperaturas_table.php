<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcPerfilesTemperaturasTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_PERFILES_TEMPERATURAS';

    private $commentTabla = 'CC_PERFILES_TEMPERATURAS:  Contiene la información de los perfiles de temperatura asociados a los lotes';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->increments('PETE_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla PERFILES DE TEMPERATURAS.');

            $table->foreignId('LOTE_ID')
                ->constrained('CC_LOTES', 'LOTE_ID')
                ->comment('Lote asociado.');

            $table->integer('PETE_CANTIDAD_MUESTRAS')
                ->comment('Cantidad de muestras definidas para el perfil.');

            $table->decimal('PETE_TEMP_OBJETIVO', 5, 2)
                ->comment('Temperatura objetivo del perfil.');

            $table->string('PETE_DESCRIPCION', 300)
                ->nullable()
                ->comment('Descripción del perfil de temperatura.');

            $this->setTraza($table, 'PETE');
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
