<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateActivosTrasladosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'ACTIVOS_TRASLADOS';

    private $commentTabla = 'Contiene el detalle de los traslados de activos a otras ubicaciones.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('ACTR_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->date('ACTR_FECHADESDE')
                ->comment('Fecha inicial del traslado');

            $table->date('ACTR_FECHAHASTA')
                ->comment('Fecha final del traslado');

            $table->foreignId('ACFI_ID')
                ->comment('Relación con tabla ACTIVOS_FICHAS.')
                ->constrained('ACTIVOS_FICHAS', 'ACFI_ID');

            $table->foreignId('ACLO_ID')
                ->comment('Relación con tabla ACTIVOS_LOCACIONES que será el destino del activo.')
                ->constrained('ACTIVOS_LOCACIONES', 'ACLO_ID');

            $table->foreignId('USER_ID')
                ->comment('Usuario que se encarga de autorizar el traslado')
                ->constrained('users', 'id');

            $table->date('ACTR_FECHADECISION')->nullable()
                ->comment('Indica la fecha en que se decidió aprobar o rechazar la solicitud');

            $table->string('ACTR_ESTADO', 30)->default('EN PROCESO')
                ->comment('Indica si la solicitud de traslado se encuentra en proceso, aprobada o rechazada');

            $table->string('ACTR_OBSERVACIONES', 300)
                ->comment('Observaciones del traslado')->nullable();

            $this->setTraza($table, 'ACTR');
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
