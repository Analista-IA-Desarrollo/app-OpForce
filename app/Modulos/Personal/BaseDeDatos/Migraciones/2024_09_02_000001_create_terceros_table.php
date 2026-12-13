<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateTercerosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TERCEROS';

    private $commentTabla = 'Contiene los posibles terceros existentes de la operación (empleados).';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('TERC_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->string('TERC_IDENTIFICACION', 50)->unique()
                ->comment('tipo de identificación del tercero.');

            $table->string('TERC_NOMBRE', 100)
                ->comment('nombre del tercero');

            $table->string('TERC_CODIGOEXTERNO', 50)->nullable()
                ->comment('nombre del tercero');

            $this->setTraza($table, 'TERC');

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
