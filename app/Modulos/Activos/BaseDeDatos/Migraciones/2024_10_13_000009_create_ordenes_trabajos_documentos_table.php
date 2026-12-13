<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateOrdenesTrabajosDocumentosTable extends Migration
{
    use MigrationTrait;

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        Schema::create('ORDENESTRABAJOS_DOCUMENTOS', function (Blueprint $table) {
            $table->increments('ORTD_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->foreignId('ORTR_ID')
                ->comment('Relación con tabla ORDENES_TRABAJOS.')
                ->constrained('ORDENES_TRABAJOS', 'ORTR_ID');

            $table->foreignId('DOCU_ID')
                ->comment('Relación con tabla DOCUMENTOS. Tipo de documento cargado.')
                ->constrained('DOCUMENTOS', 'DOCU_ID');

            $table->date('ORTD_FECHAEXPEDICION')
                ->comment('fecha expedición del documento');

            $table->date('ORTD_FECHAVENCIMIENTO')->nullable()
                ->comment('fecha vencimiento');

            $table->string('ORTD_FILENAME', 50)
                ->comment('Nombre del archivo almacenado.');

            $this->setTraza($table, 'ORTD');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ORDENESTRABAJOS_DOCUMENTOS');
    }
}
