<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcMuestrasTemperaturasTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_MUESTRAS_TEMPERATURAS';

    private $commentTabla = 'CC_MUESTRAS_TEMPERATURAS:  Contiene la información de las muestras de temperatura';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->increments('MTEM_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla MUESTRAS DE TEMPERATURA.');

            $table->foreignId('PETE_ID')
                ->constrained('CC_PERFILES_TEMPERATURAS', 'PETE_ID')
                ->comment('Perfil de temperatura asociado');

            $table->integer('MTEM_NUMERO')
                ->comment('Numero de muestra temperatura.');

            $table->decimal('MTEM_TEMPERATURA', 5, 2)
                ->comment('Temperatura muestra.');

            $table->string('MTEM_DESCRIPCION', 300)
                ->nullable()
                ->comment('Descripción de la muestra de temperatura.');

            $this->setTraza($table, 'MTEM');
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
