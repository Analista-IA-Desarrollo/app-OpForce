<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateServiciosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'SERVICIOS';

    private $commentTabla = 'Servicios que presta la compañía para efectos tarifarios.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('SERV_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla SERVNTES.');

            $table->string('SERV_DESCRIPCION', 100)
                ->comment('Descripción del servicio');

            $table->string('SERV_NOMBRECORTO', 50)
                ->nullable()
                ->comment('Nombre corto del servicio para efectos de resumen y/o informes.');

            $table->string('SERV_COLOR', 50)
                ->nullable()
                ->comment('Color utilizado para gráficos.');

            $table->foreignId('UNNE_ID')
                ->comment('Unidad de negocio a la que está asociado el servicio.')
                ->constrained('UNIDADESNEGOCIOS', 'UNNE_ID');

            $table->string('SERV_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones generales.');

            $this->setTraza($table, 'SERV');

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
