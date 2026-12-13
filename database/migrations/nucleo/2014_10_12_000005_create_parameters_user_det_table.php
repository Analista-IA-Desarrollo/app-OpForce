<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateParametersUserDetTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'parameters_user_det';

    private $commentTabla = 'DETALLE PARAMETROS USUARIOS: contiene los parametros definidos por el usuario';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('PAUS_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->string('PAUS_DESCRIPCION', 100)
                ->comment('descripcion del parametro');

            $table->string('PAUS_VALOR', 100)
                ->comment('valor del parametro');

            $table->string('PAUS_OBSERVACIONES', 300)
                ->comment('observaciones del parametro')->nullable();

            $table->unsignedInteger('USER_ID')
                ->nullable()
                ->comment('relacion a la tabla usuarios');

            $this->setTraza($table, 'PAUS');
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
