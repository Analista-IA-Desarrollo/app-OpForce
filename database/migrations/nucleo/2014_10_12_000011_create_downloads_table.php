<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class CreateDownloadsTable extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'downloads';

    private $commentTabla = 'Tabla para administrar las descargas programas, su progreso y el enlace de descarga.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('DOWN_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla DOWNLOADS_PERCEPCION_EST.');

            $table->unsignedBigInteger('DOWN_JOB_ID')->nullable()
                ->comment('Id del job en la tabla jobs.');

            $table->string('DOWN_NAME', 100)
                ->comment('Descripción corta sobre la descarga.');

            $table->unsignedMediumInteger('DOWN_COUNT_PROCESS')->default(0)
                ->comment('Cantidad de documentos que ya fueron procesados.');

            $table->unsignedMediumInteger('DOWN_COUNT_ERRORS')->default(0)
                ->comment('Cantidad de documentos que presentaron error en el proceso.');

            $table->unsignedMediumInteger('DOWN_TOTAL_PROCESS')->nullable()
                ->comment('Total de archivos que serán procesados y cargados en el ZIP. Utilizado para obtener porcentaje del progreso.');

            $table->string('DOWN_PATHNAME_ZIP', 300)->nullable()
                ->comment('Ruta de zip para descarga.');

            $table->string('DOWN_STATE', 20)
                ->comment('Estado de la descarga.');

            $table->string('DOWN_LOG', 4000)->nullable()
                ->comment('Log del proceso.');

            $this->setTraza($table, 'DOWN');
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
