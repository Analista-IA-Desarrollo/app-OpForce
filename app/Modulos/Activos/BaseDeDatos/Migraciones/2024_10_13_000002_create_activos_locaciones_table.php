<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateActivosLocacionesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'ACTIVOS_LOCACIONES';

    private $commentTabla = 'Contiene las ubicaciones de los activos existentes (generalmente obras).';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('ACLO_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->string('ACLO_CODIGO', 10)->unique()
                ->comment('Código único de la ubicación.');

            $table->string('ACLO_DESCRIPCION', 100)->unique()
                ->comment('Descripción de la ubicación (nombre de la obra).');

            $table->foreignId('CIUD_ID')
                ->comment('Llave foranea con Ciudades.')
                ->constrained('CIUDADES', 'CIUD_ID');

            $table->string('ACLO_OBSERVACIONES', 300)
                ->comment('Observaciones del registro')->nullable();

            $this->setTraza($table, 'ACLO');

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
