<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateTiemposFluvialesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TIEMPOS_FLUVIALES';

    private $commentTabla = 'Tiempos de servicios en la operación fluvial.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('TIFL_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->datetime('TIFL_FECHA_INICIO')
                ->comment('Fecha y hora de inicio para la medición');

            $table->string('TIFL_EMBARCACION', 20)
                ->comment('Nombre embarcación (Selector)');

            $table->foreignId('EMPL_ID')
                ->constrained('EMPLEADORES', 'EMPL_ID')
                ->comment('Relación con tabla EMPLEADORES.');

            $table->string('TIFL_RUTA', 20)
                ->comment('Ruta de la embarcación (Selector)');

            $table->integer('TIFL_PERSONAS')
                ->comment('Cantidad de personas transportadas.');
            $table->integer('TIFL_SEMOVIENTES')
                ->comment('Cantidad de Semovientes (animales) transportados.');
            $table->integer('TIFL_MOTOS')
                ->comment('Cantidad de motos transportadas.');
            $table->integer('TIFL_REMESAS')
                ->comment('Cantidad de remesas transportadas.');
            $table->integer('TIFL_AGRICOLAS')
                ->comment('Cantidad de productos agricolas transportados.');
            $table->integer('TIFL_CONSTRUCCION')
                ->comment('Cantidad de productos de contrucción transportados.');

            $table->string('TIFL_METRICA_ANTERIOR')
                ->comment('Valor del horómetro del registro anterior.');
            $table->string('TIFL_METRICA_ACTUAL')
                ->comment('Valor del horómetro en el momento del registro.');

            $this->setTraza($table, 'TIFL');

        });
        $this->setComment($this->nomTabla, $this->commentTabla);

        Schema::create($this->nomTabla.'_INDISPO', function (Blueprint $table) {
            $table->increments('TIFL_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->datetime('TIFL_FECHA_INICIO')
                ->comment('Fecha y hora de inicio para la medición');

            $table->datetime('TIFL_FECHA_FIN')
                ->comment('Fecha y hora de fin para la indisponibilidad');

            $table->string('TIFL_EMBARCACION', 20)
                ->comment('Nombre embarcación (Parámetro general FLUVIAL_EMBARCACIONES)');

            $table->string('TIFL_CAUSAL_INDISPONIBILIDAD', 20)
                ->comment('Causal Indisponibilidades (Parámetro general FLUVIAL_CAUSALES_INDISP)');

            $table->string('TIFL_CAUSAL_MANTENIMIENTO', 20)->nullable()
                ->comment('Causal Indisponibilidades (Parámetro general FLUVIAL_CAUSALES_MTTO)');

            $table->string('TIFL_MTTO_DOCUMENTO', 100)->nullable()
                ->comment('Archivo pdf con la información del mantenimiento.');

            $table->string('TIFL_OBSERVACIONES', 300)->nullable()
                ->comment('Observaciones');

            $this->setTraza($table, 'TIFL');

        });
        $this->setComment($this->nomTabla.'_INDISPO', 'Indisponibilidades presentadas en los transportes fluviales.');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists($this->nomTabla.'_INDISPO');
        Schema::dropIfExists($this->nomTabla);
    }
}
