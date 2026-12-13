<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateActivosFichasDocumentosTable extends Migration
{
    use MigrationTrait;

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {

        Schema::create('ACTIVOSFICHAS_DOCUMENTOS', function (Blueprint $table) {
            $table->increments('ACFD_ID')->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->foreignId('ACFI_ID')
                ->comment('Relación con tabla ACTIVOS_FICHAS.')
                ->constrained('ACTIVOS_FICHAS', 'ACFI_ID');

            $table->foreignId('DOCU_ID')
                ->comment('Relación con tabla DOCUMENTOS. Tipo de documento cargado.')
                ->constrained('DOCUMENTOS', 'DOCU_ID');

            $table->date('ACFD_FECHAEXPEDICION')
                ->comment('fecha expedición del documento');

            $table->date('ACFD_FECHAVENCIMIENTO')->nullable()
                ->comment('fecha vencimiento');

            $table->string('ACFD_FILENAME', 50)
                ->comment('Nombre del archivo almacenado.');

            $this->setTraza($table, 'ACFD');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('ACTIVOSFICHAS_DOCUMENTOS');
    }
}
