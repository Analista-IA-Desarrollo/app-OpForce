<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateOrdenesServiciosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'ORDENESSERVICIOS';

    private $commentTabla = 'Ordenes Servicios contiene las ordenes de trabajo de los diferentes servicios.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('ORSE_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla ORSENTES.');

            $table->string('ORSE_DESCRIPCION', 300)
                ->comment('Descripción de la orden de servicio');

            $table->foreignId('CLIE_ID')
                ->constrained('CLIENTES', 'CLIE_ID')
                ->comment('Cliente al que está asociada la orden.');

            $table->foreignId('ZONA_ID')
                ->comment('Zona a la que está asociada la orden.')
                ->constrained('ZONAS', 'ZONA_ID');

            $table->foreignId('SERV_ID')
                ->comment('Servicio al que está asociado la orden.')
                ->constrained('SERVICIOS', 'SERV_ID');

            $table->foreignId('TERC_ID')
                ->constrained('TERCEROS', 'TERC_ID')
                ->comment('Tercero responsable de la orden de servicio.');

            $table->date('ORSE_FECHASOLICITUD')
                ->comment('Fecha de solicitud de la orden de servicio.');

            $table->date('ORSE_FECHACUMPLIMIENTO')
                ->comment('Fecha de cumplimiento de la orden de servicio.');

            $table->datetime('ORSE_FECHACIERRE')->nullable()
                ->comment('Fecha de cumplimiento real de la orden de servicio.');

            $table->string('ORSE_OBSERVACIONES', 300)
                ->nullable()
                ->comment('Observaciones generales.');

            $this->setTraza($table, 'ORSE');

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
