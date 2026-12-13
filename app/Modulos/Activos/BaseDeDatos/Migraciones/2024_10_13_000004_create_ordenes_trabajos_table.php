<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateOrdenesTrabajosTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'ORDENES_TRABAJOS';

    private $commentTabla = 'Contiene las ordenes de trabajo sobre los activos fijos.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('ORTR_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->string('ORTR_DESCRIPCION', 1000)
                ->comment('Descripción del activo.');

            $table->date('ORTR_FECHAESTIMADA')
                ->comment('fecha estimada en que se realizará el proceso');

            $table->date('ORTR_FECHAEJECUCION')
                ->comment('fecha real en que se realizó el proceso');

            $table->string('ORTR_ESTADO', 30)->default('EN PROCESO')
                ->comment('Indica si la OT se encuentra En Proceso o Confirmada para compras');

            $table->string('ORTR_ACTA', 100)->nullable()
                ->comment('Acta de mantenimiento.');

            $table->string('ORTR_OBSERVACIONES', 300)
                ->comment('Observaciones del registro')->nullable();

            $table->foreignId('ACFI_ID')
                ->comment('Llave foranea con ActivosFichas.')
                ->constrained('ACTIVOS_FICHAS', 'ACFI_ID');

            $table->boolean('ORTR_INSUMOSCHECK')->default(false)
                ->comment('Permite indicar si los insumos de la órden de trabajo ya fueron recibidos');

            $table->date('ORTR_FECHARECIBIDO')->nullable()
                ->comment('fecha en que se recibieron los insumos para la órden de trabajo');

            $table->boolean('ORTR_EXTERNOCHECK')->default(false)
                ->comment('Permite indicar si la órden de trabajo va hacía un externo (proveedor)');

            $table->foreignId('PROV_ID')->nullable()
                ->comment('Llave foranea con Proveedores.')
                ->constrained('PROVEEDORES', 'PROV_ID');

            $table->date('ORTR_FECHATENTATIVA')->nullable()
                ->comment('fecha tentativa en que va a cumplir el proveedor');

            $table->date('ORTR_FECHAREAL')->nullable()
                ->comment('fecha real en que cumple el proveedor');

            $table->string('ORTR_NOMBRERECIBE', 50)->nullable()
                ->comment('Nombre de la persona del externo (proveedor) que recibe');

            $table->string('ORTR_CORREORECIBE', 50)->nullable()
                ->comment('Correo de la persona del externo (proveedor) que recibe');

            $this->setTraza($table, 'ORTR');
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
