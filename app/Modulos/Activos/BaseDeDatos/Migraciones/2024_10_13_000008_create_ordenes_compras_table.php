<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateOrdenesComprasTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'ORDENES_COMPRAS';

    private $commentTabla = 'Contiene las ordenes de compra relacionadas a una orden de trabajo (ActivoMantenimiento).';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('ORCO_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->datetime('ORCO_FECHAAUTORIZADO')->nullable()
                ->comment('fecha de creación de la OC');

            $table->unsignedInteger('ORCO_VALOR')
                ->comment('Valor autorizado para el proveedor.');

            $table->foreignId('USER_ID')
                ->comment('Usuario que autoriza la OC')->nullable()
                ->constrained('users', 'id');

            $table->foreignId('ORTR_ID')->nullable()
                ->comment('Relación con tabla ORDENES_TRABAJOS.')
                ->constrained('ORDENES_TRABAJOS', 'ORTR_ID');

            $table->foreignId('EMPL_ID')->nullable()
                ->comment('Llave foranea con Empleadores para cuando son órdenes de compra directas.')
                ->constrained('EMPLEADORES', 'EMPL_ID');

            $table->foreignId('PROV_ID')
                ->comment('Relación con tabla PROVEEDORES.')
                ->constrained('PROVEEDORES', 'PROV_ID');

            $table->string('ORCO_OBSERVACIONES', 300)
                ->comment('Observaciones del registro')->nullable();

            $this->setTraza($table, 'ORCO');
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
