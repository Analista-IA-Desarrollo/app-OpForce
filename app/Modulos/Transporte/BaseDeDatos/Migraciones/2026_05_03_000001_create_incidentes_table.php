<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateIncidentesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'INCIDENTES';

    private $commentTabla = 'Contiene la informacion del los incidentes';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {

            $table->increments('INCI_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla INCIDENTES.');

            $table->foreignId('VEHI_ID')
                ->constrained('VEHICULOS', 'VEHI_ID')
                ->comment('Vehículo asociado');

            $table->foreignId('TERC_ID')
                ->constrained('TERCEROS', 'TERC_ID')
                ->comment('Conductor asociado');

            $table->string('INCI_TIPO', 100)
                ->comment('Tipo de incidente');

            $table->string('INCI_GRAVEDAD', 50)
                ->comment('Gravedad del incidente');

            $table->string('INCI_LUGAR', 100)
                ->comment('Lugar del incidente');

            $table->string('INCI_REFERENCIA', 100)->nullable()
                ->comment('Referencia del lugar');

            $table->string('INCI_DESCRIPCION', 300)
                ->comment('Descripción del incidente');

            $table->date('INCI_FECHA')
                ->comment('Fecha del incidente');

            $table->time('INCI_HORA')
                ->comment('Hora del incidente');

            $this->setTraza($table, 'INCI');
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
