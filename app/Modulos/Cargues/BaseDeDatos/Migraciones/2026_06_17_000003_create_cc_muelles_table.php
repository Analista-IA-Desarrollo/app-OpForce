<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCcMuellesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CC_MUELLES';

    private $commentTabla = 'CC_MUELLES:Contiene la información de los muelles de cargue';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('MUEL_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla muelles.');

            $table->string('MUEL_CODIGO', 50)
                ->comment('Código identificador del muelle.');

            $table->string('MUEL_NOMBRE', 100)->unique()
                ->comment('Nombre del muelle.');

            $table->string('MUEL_ESTADO', 50)
                ->default('ACTIVO')
                ->comment('Estado del muelle.');

            $this->setTraza($table, 'MUEL');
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
