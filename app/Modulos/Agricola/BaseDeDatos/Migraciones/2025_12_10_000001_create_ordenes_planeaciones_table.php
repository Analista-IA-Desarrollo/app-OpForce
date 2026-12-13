<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateOrdenesPlaneacionesTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'ORDENESPLANEACIONES';

    private $commentTabla = 'Ordenes Planeaciones contiene el detalle de planeaciones necesarios para las diferentes ordenes de servicios.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('ORPL_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->foreignId('ORSE_ID')
                ->constrained('ORDENESSERVICIOS', 'ORSE_ID')
                ->comment('Orden de servicio a la que está asociada la planeación.');

            $table->foreignId('TERC_ID')->nullable()
                ->constrained('TERCEROS', 'TERC_ID')
                ->comment('Tercero empleado al que está asociada la planeación.');

            $table->foreignId('PROV_ID')->nullable()
                ->constrained('PROVEEDORES', 'PROV_ID')
                ->comment('Proveedor al que está asociada la planeación.');

            $table->date('ORPL_FECHADESDE')
                ->comment('Fecha inicial a ejecutar en la planeación');

            $table->date('ORPL_FECHAHASTA')
                ->comment('Fecha inicial a ejecutar en la planeación');

            $table->string('ORPL_SUBACTIVIDAD', 100)->nullable()
                ->comment('Subactividad a ejecutar de acuerdo con la planeación');

            $table->double('ORPL_CANTIDAD', 10, 3)->nullable()
                ->comment('Cantidad a ejecutar en la planeación');

            $table->string('ORPL_NOTAS', 300)->nullable()
                ->comment('Notas acuerdo con la planeación');

            $this->setTraza($table, 'ORPL');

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
