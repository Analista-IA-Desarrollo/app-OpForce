<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateParametrosGeneralesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'PARAMETROSGENERALES';

    private $commentTabla = 'PARAMETROS GENERALES: contiene los parametros generales de la aplicación';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('PAGE_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->string('PAGE_DESCRIPCION', 100)
                ->comment('descripcion del parametro');

            $table->string('PAGE_VALOR', 1000)
                ->comment('valor del parametro');

            $table->string('PAGE_OBSERVACIONES', 300)
                ->comment('observaciones del parametro')->nullable();

            $this->setTraza($table, 'PAGE');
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
