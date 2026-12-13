<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateZonasTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'ZONAS';

    private $commentTabla = 'Definición de espacios físicos por cada zona donde se prestan los servicios.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('ZONA_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla ZONAS.');
            $table->string('ZONA_DESCRIPCION', 100)
                ->comment('Descripción de la zona.');

            $table->foreignId('CIUD_ID')
                ->comment('FK Ciudad donde se encuentra la zona.')
                ->constrained('CIUDADES', 'CIUD_ID');

            $table->foreignId('CLIE_ID')
                ->comment('FK Cliente al que pertenece la zona.')
                ->constrained('CLIENTES', 'CLIE_ID');

            $table->string('ZONA_TIPO', 50)
                ->comment('Tipo de zona (HACIENDA, FINCA, LOTE, SUERTE). Se controla por parámetro general.');

            $table->string('ZONA_COLOR', 50)
                ->nullable()
                ->comment('Color utilizado para gráficos.');

            $table->string('ZONA_UBICACION', 50)
                ->comment('Ubicación especifica de la zona (Ejemplo: Zona bajo anchicaya uno)');

            $table->string('ZONA_LUGARTRABAJO', 50)
                ->comment('Lugar de trabajo especifico de la zona (Ejemplo: Cuartos de Máquinas)');

            $table->string('ZONA_LUGARESPECIFICO', 50)
                ->comment('Lugar especifico puntual de trabajo de la zona (Ejemplo: Cuarto de Máquinas Principal)');

            $table->string('ZONA_AREA', 50)
                ->comment('Medida de la zona');

            $table->string('ZONA_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones generales.');

            $this->setTraza($table, 'ZONA');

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
