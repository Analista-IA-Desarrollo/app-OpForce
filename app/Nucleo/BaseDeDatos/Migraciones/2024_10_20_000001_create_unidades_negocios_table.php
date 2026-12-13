<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateUnidadesNegociosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'UNIDADESNEGOCIOS';

    private $commentTabla = 'Unidades de negocio existentes en la compañía.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('UNNE_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->string('UNNE_DESCRIPCION', 100)
                ->comment('Descripción de la entidad');

            $table->string('UNNE_COLOR', 50)
                ->nullable()
                ->comment('Color utilizado para gráficos.');

            $table->string('UNNE_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones generales.');

            $this->setTraza($table, 'UNNE');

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
